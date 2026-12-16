<?php

namespace App\Filament\Pages;

use App\Models\PerencanaanStok;
use App\Models\PesananBarang;
use App\Models\PesananBarangItem;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class EditPesanan extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-pencil-square';
    protected static ?string $title = 'Update Pesanan Barang';
    protected static ?string $slug = 'kelola-pesanan/{record}/edit';
    protected static bool $shouldRegisterNavigation = false;

    protected static string $view = 'filament.pages.edit-pesanan';

    public int $recordId;
    public string $no_pesanan = '';
    public string $tanggal_pesan = '';
    public string $periode_stok = '';
    public string $periode_stok_label = '-';
    public string $pic = '';
    public string $catatan = '';

    // List item di dalam 1 transaksi pesanan ini
    public array $items = [];

    // Modal tambah barang tambahan dari Stok Gudang Pusat
    public bool $showModalStok = false;
    public string $searchModal = '';
    public string $filterModalStatus = 'all';

    public static function canAccess(): bool
    {
        $user = auth()->user();
        if (! $user) {
            return false;
        }

        return $user->role === 'gudang_pusat' || $user->email === 'gudangpusat@wms.com';
    }

    public function mount(int|string $record): void
    {
        $this->recordId = (int) $record;
        $pesanan = PesananBarang::with('items.barang')->findOrFail($this->recordId);
        $lookup = PesananBarang::buildDistributorLookup();

        $this->no_pesanan = (string) $pesanan->no_pesanan;
        $this->tanggal_pesan = $pesanan->tanggal_pesan ? $pesanan->tanggal_pesan->format('Y-m-d') : now()->format('Y-m-d');
        $this->periode_stok = (string) ($pesanan->periode_stok ?: now()->format('Y-m'));
        $this->periode_stok_label = $pesanan->periode_stok_label;

        if ($this->periode_stok >= now()->format('Y-m')) {
            PerencanaanStok::syncStokFromKelolaBarang(null, $this->periode_stok);
        }

        $this->pic = (string) ($pesanan->pic ?? '');
        $this->catatan = (string) ($pesanan->catatan ?? '');

        $mapped = $pesanan->items->map(function ($it) use ($lookup) {
            $distInfo = PesananBarang::resolveDistributorInfo(
                $it->barang_id ? (int) $it->barang_id : null,
                (string) $it->nama_barang,
                $lookup
            );

            return [
                'id' => $it->id,
                'perencanaan_stok_id' => $it->perencanaan_stok_id,
                'barang_id' => $it->barang_id,
                'nama_barang' => $it->nama_barang,
                'kategori' => $it->kategori,
                'distributor' => $distInfo['distributor'],
                'no_kontak_distributor' => $distInfo['kontak'],
                'rata_3_bulan' => (int) $it->rata_3_bulan,
                'rata_2_bulan' => (int) $it->rata_2_bulan,
                'rata_1_bulan' => (int) $it->rata_1_bulan,
                'stok_saat_pesan' => (int) $it->stok_saat_pesan,
                'jumlah_pesan' => (string) $it->jumlah_pesan,
                'tanggal_pesan' => $it->tanggal_pesan ? $it->tanggal_pesan->format('Y-m-d') : '',
                'status' => $it->status ?: PesananBarang::STATUS_MASIH_DIPESAN,
                'keterangan' => (string) ($it->keterangan ?? ''),
            ];
        })->toArray();

        $this->items = PesananBarang::sortItemsByDistributor($mapped);
    }

    public function getItemsGroupedProperty(): Collection
    {
        $indexed = collect($this->items)->map(function ($item, $idx) {
            $item['_index'] = $idx;
            $item['distributor'] = ! empty($item['distributor']) && $item['distributor'] !== '-'
                ? $item['distributor']
                : 'Tanpa Distributor';

            return $item;
        });

        return $indexed
            ->groupBy('distributor')
            ->sortBy(fn ($group, $dist) => PesananBarang::getDistributorSortKey($dist))
            ->map(function (Collection $group, string $dist) {
                $sorted = $group
                    ->sortBy(fn ($it) => PerencanaanStok::getSortKeyNama($it['nama_barang'] ?? ''), SORT_NATURAL | SORT_FLAG_CASE)
                    ->values();
                $kontak = $sorted->pluck('no_kontak_distributor')->filter()->first();

                return (object) [
                    'distributor' => $dist,
                    'kontak' => $kontak,
                    'items' => $sorted,
                ];
            })
            ->values();
    }

    public function getProgresStatsProperty(): array
    {
        $total = count($this->items);
        $selesai = collect($this->items)->where('status', PesananBarang::STATUS_SELESAI)->count();
        $masihDipesan = $total - $selesai;
        $statusKeseluruhan = ($total > 0 && $selesai === $total)
            ? PesananBarang::STATUS_SELESAI
            : PesananBarang::STATUS_MASIH_DIPESAN;

        return [
            'total' => $total,
            'selesai' => $selesai,
            'masih_dipesan' => $masihDipesan,
            'status' => $statusKeseluruhan,
        ];
    }

    public function getDaftarStokModalProperty(): Collection
    {
        $periode = $this->periode_stok ?: now()->format('Y-m');
        if ($periode >= now()->format('Y-m')) {
            PerencanaanStok::syncStokFromKelolaBarang(null, $periode);
        }

        $records = PerencanaanStok::query()
            ->where('periode', $periode)
            ->where('tipe_periode', 'bulanan')
            ->when(trim($this->searchModal) !== '', function ($q) {
                $term = '%' . trim($this->searchModal) . '%';
                $q->where(function ($sub) use ($term) {
                    $sub->where('nama_barang', 'like', $term)
                        ->orWhere('kategori', 'like', $term)
                        ->orWhere('no_urut', 'like', $term);
                });
            })
            ->orderBy('kategori', 'asc')
            ->orderBy('nama_barang', 'asc')
            ->get();

        if ($this->filterModalStatus === 'pesan') {
            return $records->filter(fn ($r) => strtolower($r->status_pesan_otomatis) === 'pesan')->values();
        }

        return $records;
    }

    public function bukaModalStok(string $filter = 'all'): void
    {
        $this->filterModalStatus = $filter;
        $this->searchModal = '';
        $this->showModalStok = true;
    }

    public function tutupModalStok(): void
    {
        $this->showModalStok = false;
    }

    public function tambahDariStok(int $perencanaanStokId): void
    {
        foreach ($this->items as $existing) {
            if ((int) ($existing['perencanaan_stok_id'] ?? 0) === $perencanaanStokId) {
                Notification::make()
                    ->title('Barang sudah ada di daftar pesanan ini.')
                    ->warning()
                    ->send();
                return;
            }
        }

        $stok = PerencanaanStok::find($perencanaanStokId);
        if (! $stok) {
            return;
        }

        $distInfo = PesananBarang::resolveDistributorInfo(
            $stok->barang_id ? (int) $stok->barang_id : null,
            (string) $stok->nama_barang
        );

        $this->items[] = [
            'id' => null,
            'perencanaan_stok_id' => $stok->id,
            'barang_id' => $stok->barang_id,
            'nama_barang' => $stok->nama_barang,
            'kategori' => $stok->kategori,
            'distributor' => $distInfo['distributor'],
            'no_kontak_distributor' => $distInfo['kontak'],
            'rata_3_bulan' => (int) $stok->rata_3_bulan,
            'rata_2_bulan' => (int) $stok->rata_2_bulan,
            'rata_1_bulan' => (int) $stok->rata_1_bulan,
            'stok_saat_pesan' => (int) $stok->stok_akhir,
            'jumlah_pesan' => '',
            'tanggal_pesan' => '',
            'status' => PesananBarang::STATUS_MASIH_DIPESAN,
            'keterangan' => '',
        ];

        $this->items = PesananBarang::sortItemsByDistributor($this->items);
    }

    public function setStatusItem(int $index, string $status): void
    {
        if (! isset($this->items[$index])) {
            return;
        }

        if (in_array($status, [PesananBarang::STATUS_MASIH_DIPESAN, PesananBarang::STATUS_SELESAI], true)) {
            $this->items[$index]['status'] = $status;
        }
    }

    public function tandaiSemuaSelesai(): void
    {
        foreach ($this->items as $idx => $item) {
            $this->items[$idx]['status'] = PesananBarang::STATUS_SELESAI;
        }
    }

    public function kosongkanTanggalPesanItem(int $index): void
    {
        if (isset($this->items[$index])) {
            $this->items[$index]['tanggal_pesan'] = '';
        }
    }

    public function kosongkanSemuaTanggalPesan(): void
    {
        foreach ($this->items as $idx => $item) {
            $this->items[$idx]['tanggal_pesan'] = '';
        }
    }

    public function hapusItem(int $index): void
    {
        if (isset($this->items[$index])) {
            unset($this->items[$index]);
            $this->items = array_values($this->items);
        }
    }

    public function simpanPerubahan(): void
    {
        if (count($this->items) === 0) {
            Notification::make()
                ->title('Minimal harus ada 1 barang di dalam pesanan.')
                ->danger()
                ->send();
            return;
        }

        foreach ($this->items as $idx => $item) {
            if (trim((string) ($item['jumlah_pesan'] ?? '')) === '') {
                $no = $idx + 1;
                Notification::make()
                    ->title("Jumlah pesan pada baris #{$no} ({$item['nama_barang']}) wajib diisi!")
                    ->danger()
                    ->send();
                return;
            }
        }

        $pesanan = PesananBarang::findOrFail($this->recordId);

        DB::transaction(function () use ($pesanan) {
            $pesanan->update([
                'tanggal_pesan' => $this->tanggal_pesan ?: $pesanan->tanggal_pesan,
                'pic' => trim($this->pic) ?: $pesanan->pic,
                'catatan' => trim($this->catatan) !== '' ? trim($this->catatan) : null,
            ]);

            $keptIds = [];

            foreach ($this->items as $item) {
                $status = in_array($item['status'] ?? '', [PesananBarang::STATUS_MASIH_DIPESAN, PesananBarang::STATUS_SELESAI], true)
                    ? $item['status']
                    : PesananBarang::STATUS_MASIH_DIPESAN;

                $keterangan = trim((string) ($item['keterangan'] ?? ''));
                $tglPesanItem = ! empty($item['tanggal_pesan']) ? $item['tanggal_pesan'] : null;

                if (! empty($item['id'])) {
                    $existingItem = PesananBarangItem::where('pesanan_barang_id', $pesanan->id)
                        ->where('id', $item['id'])
                        ->first();

                    if ($existingItem) {
                        $existingItem->update([
                            'jumlah_pesan' => trim((string) $item['jumlah_pesan']),
                            'tanggal_pesan' => $tglPesanItem,
                            'status' => $status,
                            'keterangan' => $keterangan !== '' ? $keterangan : null,
                        ]);
                        $keptIds[] = $existingItem->id;
                    }
                } else {
                    $created = PesananBarangItem::create([
                        'pesanan_barang_id' => $pesanan->id,
                        'perencanaan_stok_id' => $item['perencanaan_stok_id'] ?? null,
                        'barang_id' => $item['barang_id'] ?? null,
                        'nama_barang' => $item['nama_barang'],
                        'kategori' => $item['kategori'] ?? null,
                        'rata_3_bulan' => (int) ($item['rata_3_bulan'] ?? 0),
                        'rata_2_bulan' => (int) ($item['rata_2_bulan'] ?? 0),
                        'rata_1_bulan' => (int) ($item['rata_1_bulan'] ?? 0),
                        'stok_saat_pesan' => (int) ($item['stok_saat_pesan'] ?? 0),
                        'jumlah_pesan' => trim((string) $item['jumlah_pesan']),
                        'tanggal_pesan' => $tglPesanItem,
                        'status' => $status,
                        'keterangan' => $keterangan !== '' ? $keterangan : null,
                    ]);
                    $keptIds[] = $created->id;
                }

                // Sinkronkan tanggal pesan ke PerencanaanStok jika terkait
                if (! empty($item['perencanaan_stok_id']) && $tglPesanItem) {
                    PerencanaanStok::where('id', $item['perencanaan_stok_id'])->update([
                        'tanggal_pesan' => $tglPesanItem,
                    ]);
                }
            }

            // Hapus item yang dibuang user dari list
            PesananBarangItem::where('pesanan_barang_id', $pesanan->id)
                ->when(count($keptIds) > 0, fn ($q) => $q->whereNotIn('id', $keptIds))
                ->delete();

            // Sinkronkan status keseluruhan transaksi pesanan
            $pesanan->syncStatusFromItems();
        });

        $stats = $this->progresStats;

        Notification::make()
            ->title("Pesanan '{$pesanan->no_pesanan}' berhasil diperbarui!")
            ->body("Status Transaksi: {$stats['status']} ({$stats['selesai']}/{$stats['total']} barang selesai).")
            ->success()
            ->send();

        $this->redirect(KelolaPesanan::getUrl(), navigate: true);
    }
}
