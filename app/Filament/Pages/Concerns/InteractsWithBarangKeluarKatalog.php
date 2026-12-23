<?php

namespace App\Filament\Pages\Concerns;

use App\Models\Barang;
use App\Models\BarangKeluar as BarangKeluarModel;
use Filament\Notifications\Notification;
use Illuminate\Support\Collection;

trait InteractsWithBarangKeluarKatalog
{
    public string $input_kategori = '';
    public string $input_status_racikan = '';

    // Filter status racikan pada modal List Barang
    public string $filterStatusModal = '';

    // Modal Opsi B: Input Cepat Per Kategori (Checklist dari Kelola Barang Admin Gudang Pusat)
    public bool $showModalChecklist = false;
    public string $checklistKategori = '';
    public string $checklistStatus = '';
    public string $checklistSearch = '';
    public array $checklistQty = [];
    public array $checklistExp = [];

    public function getKatalogStokProperty(): array
    {
        return BarangKeluarModel::getKatalogKelolaBarangGudangPusat();
    }

    public function getKategoriListProperty(): array
    {
        return $this->katalogStok['kategoris'] ?? [];
    }

    public function getProdukKatalogProperty(): array
    {
        return $this->katalogStok['produk'] ?? [];
    }

    /**
     * Daftar keranjang $this->items yang dikelompokkan & diurutkan sesuai urutan kategori Stok Gudang Pusat
     * sambil mempertahankan index asli di $this->items untuk tombol Edit / Hapus.
     */
    public function getItemsGroupedProperty(): Collection
    {
        $indexed = collect($this->items)->map(function ($item, $idx) {
            $item['_index'] = $idx;
            $item['kategori'] = ! empty($item['kategori']) ? $item['kategori'] : 'Lainnya';

            return $item;
        });

        return $indexed
            ->groupBy('kategori')
            ->sortBy(fn ($group, $kategori) => sprintf('%04d_%s', BarangKeluarModel::getKategoriRank($kategori), strtolower((string) $kategori)));
    }

    /**
     * Daftar katalog Kelola Barang Gudang Pusat dikelompokkan per kategori untuk Modal Opsi B
     */
    public function getChecklistGroupsProperty(): Collection
    {
        $produk = collect($this->produkKatalog);

        if ($this->checklistKategori !== '') {
            $produk = $produk->filter(fn ($p) => $p['kategori'] === $this->checklistKategori);
        }

        if ($this->checklistStatus !== '') {
            $produk = $produk->filter(fn ($p) => ($p['status_racikan'] ?? 'Non Racikan') === $this->checklistStatus);
        }

        if (trim($this->checklistSearch) !== '') {
            $term = strtolower(trim($this->checklistSearch));
            $produk = $produk->filter(fn ($p) => str_contains(strtolower($p['nama_barang']), $term)
                || str_contains(strtolower($p['kategori']), $term)
                || str_contains(strtolower((string) $p['no']), $term)
                || str_contains(strtolower((string) ($p['status_racikan'] ?? '')), $term));
        }

        return $produk->groupBy('kategori');
    }

    public function pilihProdukKatalog(string $key): void
    {
        $found = collect($this->produkKatalog)->firstWhere('key', $key);
        if (! $found) {
            return;
        }

        $this->input_kategori = (string) $found['kategori'];
        $this->input_status_racikan = (string) ($found['status_racikan'] ?? 'Non Racikan');
        $this->selected_barang_id = $found['barang_id'] ? (int) $found['barang_id'] : null;
        $this->input_no_barang = (string) ($found['no'] ?: '-');
        $this->input_nama_barang = (string) $found['nama_barang'];
        $this->input_expired = (string) ($found['tanggal_expired'] ?? '');
        $this->stok_tersedia = (int) ($found['stok_tersedia'] ?? 0);

        if ($this->input_jumlah === '' || (int) $this->input_jumlah <= 0) {
            $this->input_jumlah = 1;
        }
    }

    public function bukaModalChecklist(): void
    {
        $this->checklistKategori = '';
        $this->checklistStatus = '';
        $this->checklistSearch = '';
        $this->checklistQty = [];
        $this->checklistExp = [];

        // Pre-fill berdasarkan barang_id agar Belum Diracik & Sudah Diracik pada produk sama tidak tertukar
        $existingById = collect($this->items)
            ->filter(fn ($it) => ! empty($it['barang_id']))
            ->keyBy(fn ($it) => (int) $it['barang_id']);

        foreach ($this->produkKatalog as $prod) {
            $key = $prod['key'];
            $bId = $prod['barang_id'] ? (int) $prod['barang_id'] : null;
            $ex = $bId ? $existingById->get($bId) : null;
            $this->checklistQty[$key] = $ex ? (string) $ex['jumlah'] : '';
            $this->checklistExp[$key] = $ex && ! empty($ex['tanggal_expired'])
                ? $ex['tanggal_expired']
                : ($prod['tanggal_expired'] ?? '');
        }

        $this->showModalChecklist = true;
    }

    public function tutupModalChecklist(): void
    {
        $this->showModalChecklist = false;
    }

    /**
     * Jumlah stok yang sedang terpakai oleh transaksi ini di database (0 pada Tambah, >0 pada Edit)
     */
    protected function getOldQtyForBarangId(?int $barangId): int
    {
        return 0;
    }

    public function terapkanChecklist(): void
    {
        $addedCount = 0;
        $updatedCount = 0;
        $removedCount = 0;

        // Index keranjang berdasarkan barang_id (fallback nama_barang) agar Belum Diracik & Sudah Diracik tetap terpisah
        $currentMap = [];
        foreach ($this->items as $idx => $it) {
            $itemKey = ! empty($it['barang_id'])
                ? ('id_' . (int) $it['barang_id'])
                : ('name_' . strtolower(trim((string) $it['nama_barang'])));
            $currentMap[$itemKey] = $idx;
        }

        $indicesToRemove = [];

        foreach ($this->produkKatalog as $prod) {
            $key = $prod['key'];
            $itemKey = ! empty($prod['barang_id'])
                ? ('id_' . (int) $prod['barang_id'])
                : ('name_' . strtolower(trim($prod['nama_barang'])));

            $rawQty = trim((string) ($this->checklistQty[$key] ?? ''));
            if ($rawQty === '' || (int) $rawQty <= 0) {
                // Jika sebelumnya ada di tabel keranjang lalu dikosongkan / diisi 0 di checklist, hapus dari keranjang
                if (isset($currentMap[$itemKey])) {
                    $indicesToRemove[$currentMap[$itemKey]] = true;
                    $removedCount++;
                }
                continue;
            }

            $qty = (int) $rawQty;
            $exp = trim((string) ($this->checklistExp[$key] ?? '')) ?: ($prod['tanggal_expired'] ?: null);
            $status = (string) ($prod['status_racikan'] ?? 'Non Racikan');

            if (! empty($prod['barang_id'])) {
                $bId = (int) $prod['barang_id'];
                $barang = Barang::find($bId);
                $maxStok = ($barang ? (int) $barang->jumlah : (int) $prod['stok_tersedia']) + $this->getOldQtyForBarangId($bId);
                if ($barang && $qty > $maxStok) {
                    Notification::make()
                        ->title("Stok '{$prod['nama_barang']}' ({$status}) tidak mencukupi (Tersedia: {$maxStok}, diminta: {$qty}).")
                        ->danger()
                        ->send();
                    return;
                }
            }

            $payload = [
                'barang_id' => $prod['barang_id'] ? (int) $prod['barang_id'] : null,
                'no_barang' => $prod['no'] ?: '-',
                'nama_barang' => $prod['nama_barang'],
                'kategori' => $prod['kategori'] ?: 'Lainnya',
                'status_racikan' => $status,
                'tanggal_expired' => $exp,
                'jumlah' => $qty,
            ];

            if (isset($currentMap[$itemKey])) {
                $this->items[$currentMap[$itemKey]] = array_merge($this->items[$currentMap[$itemKey]], $payload);
                $updatedCount++;
            } else {
                $this->items[] = $payload;
                $currentMap[$itemKey] = count($this->items) - 1;
                $addedCount++;
            }
        }

        if (! empty($indicesToRemove)) {
            foreach (array_keys($indicesToRemove) as $rmIdx) {
                unset($this->items[$rmIdx]);
            }
            $this->items = array_values($this->items);
        }

        if ($addedCount === 0 && $updatedCount === 0 && $removedCount === 0) {
            Notification::make()
                ->title('Belum ada jumlah barang yang diisi pada daftar checklist.')
                ->warning()
                ->send();
            return;
        }

        $this->items = BarangKeluarModel::sortItemsByKategori($this->items);
        $this->showModalChecklist = false;

        Notification::make()
            ->title('Daftar barang keluar diperbarui & diurutkan sesuai kategori!')
            ->body(($addedCount + $updatedCount) . ' item aktif' . ($removedCount > 0 ? " ({$removedCount} item dihapus)" : '') . '.')
            ->success()
            ->send();
    }
}
