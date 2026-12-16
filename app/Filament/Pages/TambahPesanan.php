<?php

namespace App\Filament\Pages;

use App\Models\PerencanaanStok;
use App\Models\PesananBarang;
use App\Models\PesananBarangItem;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class TambahPesanan extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-plus-circle';
    protected static ?string $title = 'Buat Pesanan Barang';
    protected static ?string $slug = 'kelola-pesanan/tambah';
    protected static bool $shouldRegisterNavigation = false;

    protected static string $view = 'filament.pages.tambah-pesanan';

    // Header Pesanan
    public string $no_pesanan = '';
    public string $tanggal_pesan = '';
    public string $pic = '';
    public string $catatan = '';

    // Sumber Periode Data Stok Gudang Pusat
    public int $selectedMonth;
    public int $selectedYear;

    // List barang yang akan dipesan
    public array $items = [];

    // Modal pilih barang dari Stok Gudang Pusat
    public bool $showModalStok = false;
    public string $searchModal = '';
    public string $filterModalStatus = 'all'; // 'all' | 'pesan'

    public static function canAccess(): bool
    {
        $user = auth()->user();
        if (! $user) {
            return false;
        }

        return $user->role === 'gudang_pusat' || $user->email === 'gudangpusat@wms.com';
    }

    public function mount(): void
    {
        $this->tanggal_pesan = now()->format('Y-m-d');
        $this->no_pesanan = PesananBarang::generateNoPesanan($this->tanggal_pesan);
        $this->pic = auth()->user()->name ?? 'Admin Gudang Pusat';

        // Default ke bulan saat ini jika datanya ada di Stok Gudang Pusat, jika belum ambil periode terbaru yang ada
        $currentPeriode = now()->format('Y-m');
        $hasCurrent = PerencanaanStok::where('periode', $currentPeriode)->where('tipe_periode', 'bulanan')->exists();

        if ($hasCurrent) {
            $this->selectedYear = (int) now()->format('Y');
            $this->selectedMonth = (int) now()->format('n');
        } else {
            $latest = PerencanaanStok::where('tipe_periode', 'bulanan')
                ->orderBy('periode', 'desc')
                ->value('periode');

            if ($latest && str_contains($latest, '-')) {
                [$y, $m] = explode('-', $latest);
                $this->selectedYear = (int) $y;
                $this->selectedMonth = (int) $m;
            } else {
                $this->selectedYear = (int) now()->format('Y');
                $this->selectedMonth = (int) now()->format('n');
            }
        }

        // Sinkronkan stok terbaru dari Kelola Barang (Gudang Pusat) ke Stok Gudang Pusat sebelum memuat daftar pesanan
        if ($this->getPeriodeKey() >= $currentPeriode) {
            PerencanaanStok::syncStokFromKelolaBarang(null, $this->getPeriodeKey());
        }
    }

    public function updatedTanggalPesan($value): void
    {
        if ($value) {
            $this->no_pesanan = PesananBarang::generateNoPesanan($value);
        }
    }

    public function getPeriodeKey(): string
    {
        return sprintf('%04d-%02d', $this->selectedYear, $this->selectedMonth);
    }

    public function getPeriodeLabelProperty(): string
    {
        $namaBulan = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];

        return ($namaBulan[$this->selectedMonth] ?? 'Bulan') . ' ' . $this->selectedYear;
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

    public function getDaftarStokModalProperty(): Collection
    {
        $periode = $this->getPeriodeKey();
        if ($periode >= now()->format('Y-m')) {
            PerencanaanStok::syncStokFromKelolaBarang(null, $periode);
        }
        $lookup = PesananBarang::buildDistributorLookup();

        $records = PerencanaanStok::query()
            ->where('periode', $periode)
            ->where('tipe_periode', 'bulanan')
            ->orderBy('id', 'asc')
            ->get()
            ->map(function (PerencanaanStok $r) use ($lookup) {
                $info = PesananBarang::resolveDistributorInfo(
                    $r->barang_id ? (int) $r->barang_id : null,
                    (string) $r->nama_barang,
                    $lookup
                );
                $r->distributor_name = $info['distributor'];
                $r->distributor_kontak = $info['kontak'];

                return $r;
            });

        if (trim($this->searchModal) !== '') {
            $term = strtolower(trim($this->searchModal));
            $records = $records->filter(fn ($r) => str_contains(strtolower((string) $r->nama_barang), $term)
                || str_contains(strtolower((string) $r->kategori), $term)
                || str_contains(strtolower((string) $r->no_urut), $term)
                || str_contains(strtolower((string) $r->distributor_name), $term));
        }

        if ($this->filterModalStatus === 'pesan') {
            $records = $records->filter(fn ($r) => strtolower($r->status_pesan_otomatis) === 'pesan');
        }

        return $records
            ->sortBy(fn ($r) => PesananBarang::getDistributorSortKey($r->distributor_name) . '|' . PerencanaanStok::getSortKeyNama($r->nama_barang), SORT_NATURAL | SORT_FLAG_CASE)
            ->values();
    }

    public function getJumlahStatusPesanProperty(): int
    {
        $periode = $this->getPeriodeKey();
        if ($periode >= now()->format('Y-m')) {
            PerencanaanStok::syncStokFromKelolaBarang(null, $periode);
        }

        return PerencanaanStok::query()
            ->where('periode', $periode)
            ->where('tipe_periode', 'bulanan')
            ->get()
            ->filter(fn ($r) => strtolower($r->status_pesan_otomatis) === 'pesan')
            ->count();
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
        // Cek duplikat di list
        foreach ($this->items as $existing) {
            if ((int) ($existing['perencanaan_stok_id'] ?? 0) === $perencanaanStokId) {
                Notification::make()
                    ->title('Barang sudah ada di daftar pesanan.')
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
            'keterangan' => '',
        ];

        $this->items = PesananBarang::sortItemsByDistributor($this->items);
    }

    public function muatSemuaStatusPesan(): void
    {
        $periode = $this->getPeriodeKey();
        if ($periode >= now()->format('Y-m')) {
            PerencanaanStok::syncStokFromKelolaBarang(null, $periode);
        }
        $lookup = PesananBarang::buildDistributorLookup();
        $records = PerencanaanStok::query()
            ->where('periode', $periode)
            ->where('tipe_periode', 'bulanan')
            ->orderBy('id', 'asc')
            ->get()
            ->filter(fn ($r) => strtolower($r->status_pesan_otomatis) === 'pesan');

        if ($records->isEmpty()) {
            Notification::make()
                ->title("Tidak ada barang berstatus 'Pesan' pada periode {$this->periode_label}.")
                ->warning()
                ->send();
            return;
        }

        $existingIds = collect($this->items)->pluck('perencanaan_stok_id')->map(fn ($id) => (int) $id)->all();
        $added = 0;

        foreach ($records as $stok) {
            if (in_array($stok->id, $existingIds, true)) {
                continue;
            }

            $distInfo = PesananBarang::resolveDistributorInfo(
                $stok->barang_id ? (int) $stok->barang_id : null,
                (string) $stok->nama_barang,
                $lookup
            );

            $this->items[] = [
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
                'keterangan' => '',
            ];
            $added++;
        }

        $this->items = PesananBarang::sortItemsByDistributor($this->items);

        if ($added > 0) {
            Notification::make()
                ->title("{$added} barang berstatus 'Pesan' dimuat dari Stok Gudang Pusat!")
                ->body('Silakan masukkan jumlah pesan untuk tiap barang lalu klik Simpan.')
                ->success()
                ->send();
        } else {
            Notification::make()
                ->title("Semua barang berstatus 'Pesan' sudah ada di daftar.")
                ->info()
                ->send();
        }
    }

    public function hapusItem(int $index): void
    {
        if (isset($this->items[$index])) {
            unset($this->items[$index]);
            $this->items = array_values($this->items);
        }
    }

    public function simpanPesanan(): void
    {
        $this->no_pesanan = trim($this->no_pesanan);
        if ($this->no_pesanan === '') {
            $this->no_pesanan = PesananBarang::generateNoPesanan($this->tanggal_pesan);
        }

        if ($this->tanggal_pesan === '') {
            Notification::make()
                ->title('Tanggal Pesan wajib diisi.')
                ->danger()
                ->send();
            return;
        }

        if (PesananBarang::where('no_pesanan', $this->no_pesanan)->exists()) {
            Notification::make()
                ->title("Nomor Pesanan '{$this->no_pesanan}' sudah digunakan. Silakan ubah nomor pesanan.")
                ->danger()
                ->send();
            return;
        }

        if (count($this->items) === 0) {
            Notification::make()
                ->title('Minimal pilih 1 barang dari Stok Gudang Pusat terlebih dahulu.')
                ->danger()
                ->send();
            return;
        }

        // Validasi jumlah pesan tiap barang wajib diisi
        foreach ($this->items as $idx => $item) {
            if (trim((string) ($item['jumlah_pesan'] ?? '')) === '') {
                $no = $idx + 1;
                Notification::make()
                    ->title("Jumlah pesan pada baris #{$no} ({$item['nama_barang']}) belum diisi!")
                    ->danger()
                    ->send();
                return;
            }
        }

        $this->items = PesananBarang::sortItemsByDistributor($this->items);
        $periodeKey = $this->getPeriodeKey();

        DB::transaction(function () use ($periodeKey) {
            $pesanan = PesananBarang::create([
                'no_pesanan' => $this->no_pesanan,
                'tanggal_pesan' => $this->tanggal_pesan,
                'periode_stok' => $periodeKey,
                'pic' => trim($this->pic) ?: (auth()->user()->name ?? 'Admin Gudang Pusat'),
                'status' => PesananBarang::STATUS_MASIH_DIPESAN,
                'catatan' => trim($this->catatan) !== '' ? trim($this->catatan) : null,
                'user_id' => auth()->id(),
            ]);

            foreach ($this->items as $item) {
                $keterangan = trim((string) ($item['keterangan'] ?? ''));

                PesananBarangItem::create([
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
                    // Kosongkan dulu saat pengajuan awal ke dokter; diisi nanti saat barang resmi dipesan di Update Pesanan
                    'tanggal_pesan' => null,
                    'status' => PesananBarang::STATUS_MASIH_DIPESAN,
                    'keterangan' => $keterangan !== '' ? $keterangan : null,
                ]);
            }
        });

        Notification::make()
            ->title("Pengajuan pesanan '{$this->no_pesanan}' berhasil dibuat!")
            ->body(count($this->items) . ' barang tersimpan. Silakan Cetak PDF untuk pengajuan ke dokter, lalu isi Tanggal Pesan per barang di halaman Update Pesanan setelah disetujui.')
            ->success()
            ->send();

        $this->redirect(KelolaPesanan::getUrl(), navigate: true);
    }
}
