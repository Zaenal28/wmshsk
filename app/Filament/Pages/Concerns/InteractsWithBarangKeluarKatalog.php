<?php

namespace App\Filament\Pages\Concerns;

use App\Models\Barang;
use App\Models\BarangKeluar as BarangKeluarModel;
use Filament\Notifications\Notification;
use Illuminate\Support\Collection;

trait InteractsWithBarangKeluarKatalog
{
    public string $input_kategori = '';

    // Modal Opsi B: Input Cepat Per Kategori (Checklist)
    public bool $showModalChecklist = false;
    public string $checklistKategori = '';
    public string $checklistSearch = '';
    public array $checklistQty = [];
    public array $checklistExp = [];

    public function getKatalogStokProperty(): array
    {
        return BarangKeluarModel::getKatalogStokGudangPusat($this->tanggal_keluar ?: null);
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
     * Daftar katalog dikelompokkan per kategori untuk Modal Opsi B (Input Cepat Per Kategori)
     */
    public function getChecklistGroupsProperty(): Collection
    {
        $produk = collect($this->produkKatalog);

        if ($this->checklistKategori !== '') {
            $produk = $produk->filter(fn ($p) => $p['kategori'] === $this->checklistKategori);
        }

        if (trim($this->checklistSearch) !== '') {
            $term = strtolower(trim($this->checklistSearch));
            $produk = $produk->filter(fn ($p) => str_contains(strtolower($p['nama_barang']), $term)
                || str_contains(strtolower($p['kategori']), $term)
                || str_contains(strtolower((string) $p['no']), $term));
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
        $this->checklistSearch = '';
        $this->checklistQty = [];
        $this->checklistExp = [];

        // Pre-fill expired default dari katalog (dan jumlah jika sudah ada di keranjang)
        $existingByName = collect($this->items)->keyBy(fn ($it) => strtolower(trim((string) $it['nama_barang'])));

        foreach ($this->produkKatalog as $prod) {
            $key = $prod['key'];
            $ex = $existingByName->get(strtolower(trim($prod['nama_barang'])));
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

    public function terapkanChecklist(): void
    {
        $addedCount = 0;
        $updatedCount = 0;

        // Index item keranjang saat ini berdasarkan nama produk (lowercase)
        $currentMap = [];
        foreach ($this->items as $idx => $it) {
            $currentMap[strtolower(trim((string) $it['nama_barang']))] = $idx;
        }

        foreach ($this->produkKatalog as $prod) {
            $key = $prod['key'];
            $rawQty = trim((string) ($this->checklistQty[$key] ?? ''));
            if ($rawQty === '' || (int) $rawQty <= 0) {
                continue;
            }

            $qty = (int) $rawQty;
            $exp = trim((string) ($this->checklistExp[$key] ?? '')) ?: ($prod['tanggal_expired'] ?: null);

            // Validasi stok master jika terhubung dengan Barang
            if (! empty($prod['barang_id'])) {
                $barang = Barang::find($prod['barang_id']);
                $maxStok = $barang ? (int) $barang->jumlah : (int) $prod['stok_tersedia'];
                if ($barang && $qty > $maxStok) {
                    Notification::make()
                        ->title("Stok '{$prod['nama_barang']}' tidak mencukupi (Sisa: {$maxStok}, diminta: {$qty}).")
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
                'tanggal_expired' => $exp,
                'jumlah' => $qty,
            ];

            $nameKey = strtolower(trim($prod['nama_barang']));
            if (isset($currentMap[$nameKey])) {
                $this->items[$currentMap[$nameKey]] = array_merge($this->items[$currentMap[$nameKey]], $payload);
                $updatedCount++;
            } else {
                $this->items[] = $payload;
                $currentMap[$nameKey] = count($this->items) - 1;
                $addedCount++;
            }
        }

        if ($addedCount === 0 && $updatedCount === 0) {
            Notification::make()
                ->title('Belum ada jumlah barang yang diisi pada daftar checklist.')
                ->warning()
                ->send();
            return;
        }

        // Otomatis urutkan seluruh daftar sesuai urutan kategori Stok Gudang Pusat
        $this->items = BarangKeluarModel::sortItemsByKategori($this->items);
        $this->showModalChecklist = false;

        Notification::make()
            ->title('Daftar barang keluar diperbarui & diurutkan sesuai kategori!')
            ->body(($addedCount + $updatedCount) . ' item berhasil dimasukkan dari Input Cepat Per Kategori.')
            ->success()
            ->send();
    }
}
