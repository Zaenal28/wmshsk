<?php

namespace App\Filament\Pages;

use App\Models\AturanRacikan;
use App\Models\AturanRacikanBahan;
use App\Models\Barang;
use App\Models\PerencanaanStok;
use App\Models\Racikan;
use App\Models\RacikanBahan;
use App\Models\RacikanItem;
use Carbon\Carbon;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class KelolaRacikan extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-beaker';
    protected static ?string $navigationLabel = 'Kelola Racikan';
    protected static ?string $title = 'Proses & Kelola Racikan Barang';
    protected static ?string $navigationGroup = 'Gudang & Inventori';
    protected static ?int $navigationSort = 2;
    protected static ?string $slug = 'kelola-racikan';

    protected static string $view = 'filament.pages.kelola-racikan';

    // Tab aktif: 'buat' | 'aturan' | 'riwayat'
    public string $activeTab = 'buat';

    // Banner shortcut Cetak PDF setelah transaksi berhasil disimpan
    public ?int $lastSavedRacikanId = null;
    public string $lastSavedKodeRacik = '';

    // ===== TAB 1: FORM TRANSAKSI RACIKAN (MULTI-PRODUK) =====
    public string $kode_racik = '';
    public string $tanggal_racik = '';
    public string $pic = '';
    public string $keterangan = '';

    public ?int $selected_aturan_id = null;
    public int|string $jumlah_racik = '';
    public string $tanggal_expired_hasil = '';

    /**
     * Keranjang multi-produk dalam 1 transaksi racikan.
     * Tiap elemen: ['aturan_racikan_id', 'barang_id', 'nama_produk', 'minimal_racik', 'kelipatan', 'jumlah_racik', 'satuan_hasil', 'tanggal_expired_hasil', 'bahans' => [...]]
     */
    public array $keranjangProduk = [];

    // ===== TAB 2: MASTER ATURAN RACIKAN (CRUD) =====
    public string $searchAturan = '';
    public bool $showAturanModal = false;
    public ?int $editingAturanId = null;
    public ?int $aturanBarangId = null;
    public string $aturanNamaProduk = '';
    public int|string $aturanMinimalRacik = 10;
    public string $aturanSatuanHasil = 'pot';
    public string $aturanCatatan = '';
    public array $aturanBahansForm = [];

    // ===== TAB 3: RIWAYAT RACIKAN =====
    public string $searchRiwayat = '';

    public static function getNavigationBadge(): ?string
    {
        return (string) Racikan::count();
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public function mount(): void
    {
        $this->resetFormTransaksi();
    }

    public function setTab(string $tab): void
    {
        if (in_array($tab, ['buat', 'aturan', 'riwayat'], true)) {
            $this->activeTab = $tab;
        }
    }

    protected function resetFormTransaksi(): void
    {
        $urut = str_pad((string) (Racikan::count() + 1), 3, '0', STR_PAD_LEFT);
        $this->kode_racik = 'RCK-' . now()->format('Ym') . '-' . $urut;
        $this->tanggal_racik = now()->format('Y-m-d');
        $this->pic = auth()->user()?->name ?: 'RAHMA';
        $this->keterangan = '';
        $this->selected_aturan_id = null;
        $this->jumlah_racik = '';
        $this->tanggal_expired_hasil = now()->addYear()->format('Y-m-d');
        $this->keranjangProduk = [];
    }

    public function getSatuanOptionsProperty(): array
    {
        return AturanRacikan::getSatuanOptions();
    }

    public function getDaftarAturanProperty(): Collection
    {
        return AturanRacikan::query()
            ->with(['barang', 'bahans.bahanBarang'])
            ->where('is_active', true)
            ->orderBy('nama_produk', 'asc')
            ->get();
    }

    public function getDaftarAturanFilteredProperty(): Collection
    {
        $term = strtolower(trim($this->searchAturan));
        if ($term === '') {
            return $this->daftarAturan;
        }

        return $this->daftarAturan->filter(function (AturanRacikan $a) use ($term) {
            if (str_contains(strtolower($a->nama_produk), $term) || str_contains(strtolower((string) $a->catatan), $term)) {
                return true;
            }
            foreach ($a->bahans as $b) {
                if (str_contains(strtolower($b->nama_bahan), $term)) {
                    return true;
                }
            }

            return false;
        })->values();
    }

    public function getDaftarMasterBarangProperty(): Collection
    {
        return Barang::query()
            ->orderBy('nama_barang', 'asc')
            ->get(['id', 'no', 'nama_barang', 'kategori', 'status_racikan', 'jumlah', 'satuan', 'isi_per_kemasan', 'satuan_eceran', 'sisa_eceran']);
    }

    public function getDaftarBahanRacikMasterProperty(): Collection
    {
        return Barang::query()
            ->orderByRaw("CASE WHEN status_racikan = 'Bahan Racik' OR kategori = 'Bahan Racik' THEN 0 ELSE 1 END")
            ->orderBy('nama_barang', 'asc')
            ->get(['id', 'no', 'nama_barang', 'kategori', 'status_racikan', 'jumlah', 'satuan', 'isi_per_kemasan', 'satuan_eceran', 'sisa_eceran']);
    }

    public function getSelectedAturanProperty(): ?AturanRacikan
    {
        if (! $this->selected_aturan_id) {
            return null;
        }

        return AturanRacikan::with(['barang', 'bahans.bahanBarang'])->find($this->selected_aturan_id);
    }

    public function updatedSelectedAturanId($value): void
    {
        if (! $value) {
            $this->jumlah_racik = '';
            return;
        }

        $aturan = AturanRacikan::with('barang')->find($value);
        if ($aturan) {
            // Isi otomatis jumlah racik dengan minimal_racik (1x kelipatan)
            $this->jumlah_racik = (int) $aturan->minimal_racik;
            $this->tanggal_expired_hasil = $aturan->barang?->tanggal_expired
                ? $aturan->barang->tanggal_expired->format('Y-m-d')
                : now()->addYear()->format('Y-m-d');
        }
    }

    public function setKelipatanCepat(int $multiplier): void
    {
        $aturan = $this->selectedAturan;
        if (! $aturan || $multiplier < 1) {
            return;
        }
        $this->jumlah_racik = $aturan->minimal_racik * $multiplier;
    }

    public function sesuaikanKelipatanTerdekat(): void
    {
        $aturan = $this->selectedAturan;
        if (! $aturan) {
            return;
        }
        $min = max(1, (int) $aturan->minimal_racik);
        $current = max($min, (int) $this->jumlah_racik);
        $kelipatan = (int) ceil($current / $min);
        $this->jumlah_racik = $kelipatan * $min;
    }

    /**
     * Preview real-time aturan bahan yang harus disiapkan untuk produk & jumlah racik yang sedang dipilih
     */
    public function getPreviewAturanProperty(): ?array
    {
        $aturan = $this->selectedAturan;
        if (! $aturan) {
            return null;
        }

        $min = max(1, (int) $aturan->minimal_racik);
        $qty = (int) $this->jumlah_racik;
        $validKelipatan = ($qty >= $min) && ($qty % $min === 0);
        $kelipatan = $validKelipatan ? intdiv($qty, $min) : 0;

        $bahansPreview = [];
        $semuaCukup = true;

        foreach ($aturan->bahans as $b) {
            $totalPakai = $validKelipatan ? ($b->jumlah_per_minimal * $kelipatan) : $b->jumlah_per_minimal;
            $masterBahan = $b->bahanBarang;
            $simulasi = null;

            if ($masterBahan && $validKelipatan) {
                $simulasi = $masterBahan->hitungPemakaianBahan($totalPakai, $b->satuan);
                if (! $simulasi['cukup']) {
                    $semuaCukup = false;
                }
            }

            $isEceranLine = $masterBahan ? $masterBahan->isSatuanEceran((string) $b->satuan) : false;

            $bahansPreview[] = [
                'bahan_barang_id' => $b->bahan_barang_id,
                'no_bahan' => $masterBahan?->no,
                'nama_bahan' => $b->nama_bahan,
                'jumlah_per_minimal' => (int) $b->jumlah_per_minimal,
                'total_pakai' => (int) $totalPakai,
                'satuan' => $b->satuan,
                'catatan_aturan' => $b->catatan,
                'stok_gudang' => $masterBahan ? (int) $masterBahan->jumlah : null,
                'satuan_gudang' => $masterBahan?->satuan ?: $b->satuan,
                'is_eceran' => $isEceranLine,
                'info_sisa_eceran' => $isEceranLine ? $masterBahan?->info_sisa_eceran : null,
                'isi_per_kemasan' => $isEceranLine ? $masterBahan?->isi_per_kemasan : null,
                'satuan_eceran' => $isEceranLine ? $masterBahan?->satuan_eceran : null,
                'simulasi' => $simulasi,
            ];
        }

        return [
            'aturan' => $aturan,
            'minimal_racik' => $min,
            'satuan_hasil' => $aturan->satuan_hasil,
            'qty' => $qty,
            'valid_kelipatan' => $validKelipatan,
            'kelipatan' => $kelipatan,
            'semua_cukup' => $semuaCukup,
            'bahans' => $bahansPreview,
        ];
    }

    public function tambahProdukKeKeranjang(): void
    {
        $preview = $this->previewAturan;
        if (! $preview) {
            Notification::make()
                ->title('Pilih produk racikan terlebih dahulu.')
                ->warning()
                ->send();
            return;
        }

        /** @var AturanRacikan $aturan */
        $aturan = $preview['aturan'];
        $min = $preview['minimal_racik'];
        $qty = $preview['qty'];

        if (! $preview['valid_kelipatan']) {
            Notification::make()
                ->title("Jumlah racik wajib kelipatan {$min} {$aturan->satuan_hasil}!")
                ->body("Contoh jumlah yang valid: {$min}, " . ($min * 2) . ", " . ($min * 3) . " {$aturan->satuan_hasil}.")
                ->danger()
                ->send();
            return;
        }

        if ($aturan->bahans->isEmpty()) {
            Notification::make()
                ->title("Aturan bahan untuk '{$aturan->nama_produk}' belum diisi.")
                ->warning()
                ->send();
            return;
        }

        // Cek apakah produk yang sama sudah ada di keranjang -> gabungkan jumlah raciknya agar rapi
        $existingIdx = null;
        foreach ($this->keranjangProduk as $idx => $item) {
            if ((int) $item['aturan_racikan_id'] === (int) $aturan->id) {
                $existingIdx = $idx;
                break;
            }
        }

        $finalQty = $existingIdx !== null
            ? ((int) $this->keranjangProduk[$existingIdx]['jumlah_racik'] + $qty)
            : $qty;
        $finalKelipatan = intdiv($finalQty, $min);

        $bahansPayload = [];
        foreach ($aturan->bahans as $b) {
            $bahansPayload[] = [
                'bahan_barang_id' => $b->bahan_barang_id,
                'no_bahan' => $b->bahanBarang?->no,
                'nama_bahan' => $b->nama_bahan,
                'jumlah_per_minimal' => (int) $b->jumlah_per_minimal,
                'jumlah_pakai' => (int) ($b->jumlah_per_minimal * $finalKelipatan),
                'satuan' => $b->satuan,
                'catatan_aturan' => $b->catatan,
            ];
        }

        $rowPayload = [
            'aturan_racikan_id' => $aturan->id,
            'barang_id' => $aturan->barang_id,
            'nama_produk' => $aturan->nama_produk,
            'minimal_racik' => $min,
            'kelipatan' => $finalKelipatan,
            'jumlah_racik' => $finalQty,
            'satuan_hasil' => $aturan->satuan_hasil,
            'tanggal_expired_hasil' => $this->tanggal_expired_hasil ?: now()->addYear()->format('Y-m-d'),
            'bahans' => $bahansPayload,
        ];

        if ($existingIdx !== null) {
            $this->keranjangProduk[$existingIdx] = $rowPayload;
            Notification::make()
                ->title("Jumlah racik '{$aturan->nama_produk}' diperbarui menjadi {$finalQty} {$aturan->satuan_hasil} ({$finalKelipatan}× aturan).")
                ->success()
                ->send();
        } else {
            $this->keranjangProduk[] = $rowPayload;
            Notification::make()
                ->title("'{$aturan->nama_produk}' ({$finalQty} {$aturan->satuan_hasil}) ditambahkan ke daftar racikan.")
                ->success()
                ->send();
        }

        // Reset pilihan input agar siap menambah produk racikan lain dalam 1 proses
        $this->selected_aturan_id = null;
        $this->jumlah_racik = '';
        $this->tanggal_expired_hasil = now()->addYear()->format('Y-m-d');
    }

    public function hapusProdukDariKeranjang(int $index): void
    {
        if (isset($this->keranjangProduk[$index])) {
            unset($this->keranjangProduk[$index]);
            $this->keranjangProduk = array_values($this->keranjangProduk);
        }
    }

    /**
     * Simulasi kumulatif seluruh bahan yang harus disiapkan dari keranjang multi-produk,
     * termasuk pelacakan buka botol & sisa tetes/gram yang akurat jika bahan sama dipakai di beberapa produk!
     */
    public function getRingkasanBahanKeranjangProperty(): array
    {
        if (empty($this->keranjangProduk)) {
            return ['items' => [], 'semua_cukup' => true, 'errors' => []];
        }

        $bahanIds = collect($this->keranjangProduk)
            ->flatMap(fn ($p) => collect($p['bahans'])->pluck('bahan_barang_id'))
            ->filter()
            ->unique()
            ->values();

        // Clone state stok untuk simulasi kumulatif in-memory tanpa menyentuh DB
        $stateMap = Barang::whereIn('id', $bahanIds)->get()->keyBy('id')->map(function (Barang $b) {
            return clone $b;
        });

        $grouped = [];
        $errors = [];

        foreach ($this->keranjangProduk as $prod) {
            foreach ($prod['bahans'] as $bh) {
                $bId = $bh['bahan_barang_id'] ? (int) $bh['bahan_barang_id'] : null;
                $satuan = (string) $bh['satuan'];
                $qty = (int) $bh['jumlah_pakai'];
                $groupKey = ($bId ? "id_{$bId}" : 'name_' . strtolower(trim($bh['nama_bahan']))) . '|' . strtolower(trim($satuan));

                if (! isset($grouped[$groupKey])) {
                    /** @var Barang|null $bModel */
                    $bModel = $bId ? $stateMap->get($bId) : null;
                    $isEceranLine = $bModel ? $bModel->isSatuanEceran($satuan) : false;
                    $grouped[$groupKey] = [
                        'bahan_barang_id' => $bId,
                        'nama_bahan' => $bh['nama_bahan'],
                        'satuan' => $satuan,
                        'is_eceran' => $isEceranLine,
                        'total_pakai' => 0,
                        'stok_awal' => $bModel ? (int) $bModel->jumlah : null,
                        'satuan_gudang' => $bModel?->satuan ?: $satuan,
                        'sisa_eceran_awal' => ($isEceranLine && $bModel) ? (int) $bModel->sisa_eceran : 0,
                        'isi_per_kemasan' => $isEceranLine ? $bModel?->isi_per_kemasan : null,
                        'satuan_eceran' => $isEceranLine ? $bModel?->satuan_eceran : null,
                        'stok_utuh_dikurangi' => 0,
                        'sisa_eceran_akhir' => null,
                        'catatan_list' => [],
                        'cukup' => true,
                        'error' => null,
                    ];
                }

                $grouped[$groupKey]['total_pakai'] += $qty;

                if ($bId && $stateMap->has($bId)) {
                    /** @var Barang $simBarang */
                    $simBarang = $stateMap->get($bId);
                    $res = $simBarang->hitungPemakaianBahan($qty, $satuan);

                    if (! $res['cukup']) {
                        $grouped[$groupKey]['cukup'] = false;
                        $grouped[$groupKey]['error'] = $res['error'];
                        $errors[] = $res['error'];
                    } else {
                        $grouped[$groupKey]['stok_utuh_dikurangi'] += (int) $res['stok_utuh_dikurangi'];
                        if ($res['is_eceran']) {
                            $grouped[$groupKey]['sisa_eceran_akhir'] = $res['sisa_sesudah'];
                        }
                        if (! empty($res['catatan'])) {
                            $grouped[$groupKey]['catatan_list'][] = $res['catatan'];
                        }

                        // Update in-memory clone untuk item berikutnya
                        if ($res['stok_utuh_dikurangi'] > 0) {
                            $simBarang->jumlah = max(0, (int) $simBarang->jumlah - (int) $res['stok_utuh_dikurangi']);
                        }
                        if ($res['is_eceran']) {
                            $simBarang->sisa_eceran = (int) $res['sisa_sesudah'];
                        }
                    }
                }
            }
        }

        return [
            'items' => array_values($grouped),
            'semua_cukup' => empty($errors),
            'errors' => array_values(array_unique($errors)),
        ];
    }

    public function prosesSimpanRacikan(): void
    {
        if (empty($this->keranjangProduk)) {
            Notification::make()
                ->title('Tambahkan minimal 1 produk racikan ke daftar terlebih dahulu.')
                ->warning()
                ->send();
            return;
        }

        $ringkasan = $this->ringkasanBahanKeranjang;
        if (! $ringkasan['semua_cukup']) {
            Notification::make()
                ->title('Stok bahan racikan tidak mencukupi!')
                ->body(implode(' ', array_slice($ringkasan['errors'], 0, 2)))
                ->danger()
                ->send();
            return;
        }

        $savedRacikan = null;

        try {
            $savedRacikan = DB::transaction(function () {
                $totalProduk = count($this->keranjangProduk);
                $totalQtyRacik = (int) collect($this->keranjangProduk)->sum('jumlah_racik');
                $firstProd = $this->keranjangProduk[0];
                $ringkasanNama = $totalProduk === 1
                    ? $firstProd['nama_produk']
                    : $firstProd['nama_produk'] . ' (+' . ($totalProduk - 1) . ' produk lainnya)';

                $racikan = Racikan::create([
                    'kode_racik' => $this->kode_racik ?: ('RCK-' . now()->format('Ym') . '-' . str_pad((string) (Racikan::count() + 1), 3, '0', STR_PAD_LEFT)),
                    'tanggal_racik' => $this->tanggal_racik ?: now()->format('Y-m-d'),
                    'barang_asal_id' => null,
                    'barang_hasil_id' => $firstProd['barang_id'] ?? null,
                    'nama_barang' => $ringkasanNama,
                    'total_produk' => $totalProduk,
                    'jumlah_racik' => $totalQtyRacik,
                    'total_qty_racik' => $totalQtyRacik,
                    'tanggal_expired_hasil' => $firstProd['tanggal_expired_hasil'] ?: null,
                    'pic' => $this->pic ?: (auth()->user()?->name ?: 'Admin Gudang'),
                    'keterangan' => $this->keterangan ?: null,
                ]);

                foreach ($this->keranjangProduk as $prod) {
                    $qtyRacik = (int) $prod['jumlah_racik'];
                    $expiredHasil = $prod['tanggal_expired_hasil'] ?: now()->addYear()->format('Y-m-d');

                    // 1a. Cek apakah produk ini memiliki baris stok dasar "Belum Diracik" -> kurangi otomatis!
                    $barangAsal = Barang::whereRaw('LOWER(TRIM(nama_barang)) = ?', [strtolower(trim($prod['nama_produk']))])
                        ->where('status_racikan', 'Belum Diracik')
                        ->lockForUpdate()
                        ->first();

                    if ($barangAsal) {
                        if ((int) $barangAsal->jumlah < $qtyRacik) {
                            throw new \RuntimeException("Stok 'Belum Diracik' untuk {$barangAsal->nama_barang} tidak mencukupi (butuh {$qtyRacik}, tersedia {$barangAsal->jumlah}).");
                        }
                        $barangAsal->decrement('jumlah', $qtyRacik);
                    }

                    // 1b. Tambah stok barang hasil racikan dengan status_racikan = 'Sudah Diracik' (agar siap untuk Barang Keluar)
                    $barangHasil = null;
                    if (! empty($prod['barang_id'])) {
                        $candidate = Barang::whereKey($prod['barang_id'])->lockForUpdate()->first();
                        if ($candidate && $candidate->status_racikan === 'Sudah Diracik') {
                            $barangHasil = $candidate;
                        }
                    }
                    if (! $barangHasil) {
                        $barangHasil = Barang::whereRaw('LOWER(TRIM(nama_barang)) = ?', [strtolower(trim($prod['nama_produk']))])
                            ->where('status_racikan', 'Sudah Diracik')
                            ->lockForUpdate()
                            ->first();
                    }

                    if ($barangHasil) {
                        $barangHasil->increment('jumlah', $qtyRacik);
                        $barangHasil->update([
                            'tanggal_expired' => $expiredHasil ?: $barangHasil->tanggal_expired,
                        ]);
                    } else {
                        $maxNo = (int) DB::table('barangs')->selectRaw('MAX(CAST(no AS UNSIGNED)) as m')->value('m');
                        $barangHasil = Barang::create([
                            'no' => str_pad((string) ($maxNo + 1), 3, '0', STR_PAD_LEFT),
                            'supplier' => $barangAsal?->supplier ?: 'Gudang Pusat (Racikan)',
                            'no_kontak_distributor' => $barangAsal?->no_kontak_distributor,
                            'nama_barang' => $prod['nama_produk'],
                            'status_racikan' => 'Sudah Diracik',
                            'jumlah' => $qtyRacik,
                            'tanggal_masuk' => $this->tanggal_racik ?: now()->format('Y-m-d'),
                            'tanggal_expired' => $expiredHasil,
                            'kategori' => $barangAsal?->kategori ?: 'Cream Malam',
                            'alokasi_penyimpanan' => $barangAsal?->alokasi_penyimpanan ?: 'Gudang Pusat Lt1',
                            'satuan' => $barangAsal?->satuan ?: ($prod['satuan_hasil'] ?: 'pot'),
                            'harga_barang' => $barangAsal?->harga_barang ?? 0,
                            'cabang' => 'Gudang Pusat',
                        ]);
                    }

                    // 2. Simpan detail item produk yang diracik
                    $racikanItem = RacikanItem::create([
                        'racikan_id' => $racikan->id,
                        'aturan_racikan_id' => $prod['aturan_racikan_id'] ?? null,
                        'barang_asal_id' => $barangAsal?->id,
                        'barang_hasil_id' => $barangHasil->id,
                        'nama_barang' => $barangHasil->nama_barang,
                        'minimal_racik' => (int) $prod['minimal_racik'],
                        'kelipatan' => (int) $prod['kelipatan'],
                        'jumlah_racik' => $qtyRacik,
                        'satuan_hasil' => $prod['satuan_hasil'] ?: 'pot',
                        'tanggal_expired_hasil' => $expiredHasil,
                    ]);

                    // 3. Kurangi stok masing-masing bahan racikan (Opsi B + pelacakan sisa botol terbuka untuk tetes/gram)
                    foreach ($prod['bahans'] as $bh) {
                        $qtyPakai = (int) $bh['jumlah_pakai'];
                        $satuanPakai = (string) $bh['satuan'];
                        $bahanBarang = null;

                        if (! empty($bh['bahan_barang_id'])) {
                            $bahanBarang = Barang::whereKey($bh['bahan_barang_id'])->lockForUpdate()->first();
                        }

                        $stokUtuhDikurangi = $qtyPakai;
                        $sisaSebelum = null;
                        $sisaSesudah = null;
                        $catatanPenggunaan = null;

                        if ($bahanBarang) {
                            $hasilPakai = $bahanBarang->terapkanPemakaianBahan($qtyPakai, $satuanPakai);
                            $stokUtuhDikurangi = (int) $hasilPakai['stok_utuh_dikurangi'];
                            $sisaSebelum = $hasilPakai['sisa_sebelum'];
                            $sisaSesudah = $hasilPakai['sisa_sesudah'];
                            $catatanPenggunaan = $hasilPakai['catatan'];
                        }

                        RacikanBahan::create([
                            'racikan_id' => $racikan->id,
                            'racikan_item_id' => $racikanItem->id,
                            'bahan_barang_id' => $bahanBarang?->id,
                            'no_bahan' => $bahanBarang?->no ?? ($bh['no_bahan'] ?? null),
                            'nama_bahan' => $bahanBarang ? $bahanBarang->nama_barang : $bh['nama_bahan'],
                            'jumlah_pakai' => $qtyPakai,
                            'satuan' => $satuanPakai,
                            'stok_utuh_dikurangi' => $stokUtuhDikurangi,
                            'sisa_eceran_sebelum' => $sisaSebelum,
                            'sisa_eceran_sesudah' => $sisaSesudah,
                            'catatan_penggunaan' => $catatanPenggunaan,
                        ]);
                    }
                }

                // 4. Sinkronkan stok hasil racikan & bahan racikan ke Stok Gudang Pusat (perencanaan_stoks)
                $racikanPeriode = Carbon::parse($racikan->tanggal_racik)->format('Y-m');
                $affectedNames = [];

                foreach ($this->keranjangProduk as $prod) {
                    if (! empty($prod['nama_produk'])) {
                        $affectedNames[] = (string) $prod['nama_produk'];
                    }
                }

                $savedBahans = RacikanBahan::where('racikan_id', $racikan->id)->get();
                foreach ($savedBahans as $rb) {
                    $affectedNames[] = (string) $rb->nama_bahan;

                    // Catat mutasi keluar_racik pada periode berjalan untuk bahan yang stok utuhnya berkurang
                    if ((int) $rb->stok_utuh_dikurangi > 0) {
                        $stdBahan = \App\Models\PerencanaanStok::standardizeProductName((string) $rb->nama_bahan);
                        $psBahan = \App\Models\PerencanaanStok::where('periode', $racikanPeriode)
                            ->where('tipe_periode', 'bulanan')
                            ->where(function ($q) use ($rb, $stdBahan) {
                                if ($rb->bahan_barang_id) {
                                    $q->where('barang_id', $rb->bahan_barang_id)
                                        ->orWhere('nama_barang', $rb->nama_bahan)
                                        ->orWhere('nama_barang', $stdBahan);
                                } else {
                                    $q->where('nama_barang', $rb->nama_bahan)
                                        ->orWhere('nama_barang', $stdBahan);
                                }
                            })
                            ->first();

                        if ($psBahan) {
                            $newKeluarRacik = (int) $psBahan->keluar_racik + (int) $rb->stok_utuh_dikurangi;
                            $newTotalKeluar = (int) $psBahan->keluar_ibu
                                + (int) $psBahan->keluar_ap
                                + (int) $psBahan->keluar_rf
                                + (int) $psBahan->keluar_mp
                                + (int) $psBahan->keluar_pwk
                                + (int) $psBahan->keluar_bdg
                                + $newKeluarRacik;

                            $psBahan->update([
                                'keluar_racik' => $newKeluarRacik,
                                'total_keluar' => $newTotalKeluar,
                            ]);
                        }
                    }
                }

                foreach (array_unique(array_filter($affectedNames)) as $namaSync) {
                    \App\Models\PerencanaanStok::syncStokFromKelolaBarang($namaSync);
                }

                return $racikan;
            });
        } catch (\Throwable $e) {
            Notification::make()
                ->title('Gagal menyimpan proses racikan')
                ->body($e->getMessage())
                ->danger()
                ->send();
            return;
        }

        $this->lastSavedRacikanId = $savedRacikan->id;
        $this->lastSavedKodeRacik = $savedRacikan->kode_racik;
        $this->resetFormTransaksi();

        Notification::make()
            ->title("Proses racikan {$savedRacikan->kode_racik} berhasil disimpan!")
            ->body('Stok bahan racikan telah dikurangi, stok barang hasil (Sudah Diracik) bertambah, dan Surat Barang Keluar Bahan Racikan siap dicetak.')
            ->success()
            ->send();
    }

    // ===== TAB 2: CRUD MASTER ATURAN RACIKAN =====

    public function bukaModalTambahAturan(): void
    {
        $this->editingAturanId = null;
        $this->aturanBarangId = null;
        $this->aturanNamaProduk = '';
        $this->aturanMinimalRacik = 10;
        $this->aturanSatuanHasil = 'pot';
        $this->aturanCatatan = '';
        $this->aturanBahansForm = [
            ['bahan_barang_id' => null, 'nama_bahan' => '', 'jumlah_per_minimal' => 1, 'satuan' => 'tube', 'catatan' => ''],
        ];
        $this->showAturanModal = true;
    }

    public function bukaModalEditAturan(int $id): void
    {
        $aturan = AturanRacikan::with('bahans')->find($id);
        if (! $aturan) {
            return;
        }

        $this->editingAturanId = $aturan->id;
        $this->aturanBarangId = $aturan->barang_id;
        $this->aturanNamaProduk = $aturan->nama_produk;
        $this->aturanMinimalRacik = $aturan->minimal_racik;
        $this->aturanSatuanHasil = $aturan->satuan_hasil ?: 'pot';
        $this->aturanCatatan = (string) ($aturan->catatan ?? '');
        $this->aturanBahansForm = $aturan->bahans->map(fn (AturanRacikanBahan $b) => [
            'bahan_barang_id' => $b->bahan_barang_id,
            'nama_bahan' => $b->nama_bahan,
            'jumlah_per_minimal' => $b->jumlah_per_minimal,
            'satuan' => $b->satuan,
            'catatan' => (string) ($b->catatan ?? ''),
        ])->toArray();

        if (empty($this->aturanBahansForm)) {
            $this->aturanBahansForm = [
                ['bahan_barang_id' => null, 'nama_bahan' => '', 'jumlah_per_minimal' => 1, 'satuan' => 'tube', 'catatan' => ''],
            ];
        }

        $this->showAturanModal = true;
    }

    public function tutupModalAturan(): void
    {
        $this->showAturanModal = false;
        $this->editingAturanId = null;
    }

    public function updatedAturanBarangId($value): void
    {
        if (! $value) {
            return;
        }
        $barang = Barang::find($value);
        if ($barang) {
            $this->aturanNamaProduk = $barang->nama_barang;
        }
    }

    public function updatedAturanBahansForm($value, $name): void
    {
        // Ketika bahan_barang_id berubah pada baris ke-i, otomatis isi nama_bahan & satuan default
        if (preg_match('/^(\d+)\.bahan_barang_id$/', (string) $name, $m)) {
            $idx = (int) $m[1];
            if ($value && isset($this->aturanBahansForm[$idx])) {
                $barang = Barang::find((int) $value);
                if ($barang) {
                    $this->aturanBahansForm[$idx]['nama_bahan'] = $barang->nama_barang;
                    $sat = strtolower(trim((string) $barang->satuan));
                    if (array_key_exists($sat, AturanRacikan::getSatuanOptions())) {
                        $this->aturanBahansForm[$idx]['satuan'] = $sat;
                    }
                }
            }
        }
    }

    public function tambahBarisBahanAturan(): void
    {
        $this->aturanBahansForm[] = [
            'bahan_barang_id' => null,
            'nama_bahan' => '',
            'jumlah_per_minimal' => 1,
            'satuan' => 'tube',
            'catatan' => '',
        ];
    }

    public function hapusBarisBahanAturan(int $index): void
    {
        if (isset($this->aturanBahansForm[$index])) {
            unset($this->aturanBahansForm[$index]);
            $this->aturanBahansForm = array_values($this->aturanBahansForm);
        }
    }

    public function simpanAturanRacikan(): void
    {
        $namaProduk = trim($this->aturanNamaProduk);
        $minRacik = (int) $this->aturanMinimalRacik;

        if ($namaProduk === '') {
            Notification::make()->title('Nama produk racikan wajib diisi.')->warning()->send();
            return;
        }

        if ($minRacik <= 0) {
            Notification::make()->title('Minimal racik harus minimal 1.')->warning()->send();
            return;
        }

        $validBahans = [];
        foreach ($this->aturanBahansForm as $row) {
            $namaBahan = trim((string) ($row['nama_bahan'] ?? ''));
            $bId = ! empty($row['bahan_barang_id']) ? (int) $row['bahan_barang_id'] : null;
            if ($bId && $namaBahan === '') {
                $bModel = Barang::find($bId);
                $namaBahan = $bModel?->nama_barang ?? '';
            }
            $qty = (int) ($row['jumlah_per_minimal'] ?? 0);
            if ($namaBahan === '' || $qty <= 0) {
                continue;
            }
            $validBahans[] = [
                'bahan_barang_id' => $bId,
                'nama_bahan' => $namaBahan,
                'jumlah_per_minimal' => $qty,
                'satuan' => $row['satuan'] ?: 'tube',
                'catatan' => trim((string) ($row['catatan'] ?? '')) ?: null,
            ];
        }

        if (empty($validBahans)) {
            Notification::make()->title('Tambahkan minimal 1 bahan racikan beserta jumlahnya.')->warning()->send();
            return;
        }

        DB::transaction(function () use ($namaProduk, $minRacik, $validBahans) {
            $barangId = $this->aturanBarangId;
            if (! $barangId) {
                $existingBarang = Barang::whereRaw('LOWER(TRIM(nama_barang)) = ?', [strtolower($namaProduk)])->first();
                if ($existingBarang) {
                    $barangId = $existingBarang->id;
                } else {
                    $maxNo = (int) DB::table('barangs')->selectRaw('MAX(CAST(no AS UNSIGNED)) as m')->value('m');
                    $created = Barang::create([
                        'no' => str_pad((string) ($maxNo + 1), 3, '0', STR_PAD_LEFT),
                        'supplier' => 'Gudang Pusat',
                        'nama_barang' => $namaProduk,
                        'status_racikan' => 'Sudah Diracik',
                        'jumlah' => 0,
                        'tanggal_masuk' => now()->toDateString(),
                        'tanggal_expired' => now()->addYear()->toDateString(),
                        'kategori' => 'Cream Malam',
                        'alokasi_penyimpanan' => 'Gudang Pusat Lt1',
                        'satuan' => $this->aturanSatuanHasil ?: 'pot',
                        'harga_barang' => 0,
                    ]);
                    $barangId = $created->id;
                }
            }

            if ($this->editingAturanId) {
                $aturan = AturanRacikan::findOrFail($this->editingAturanId);
                $aturan->update([
                    'barang_id' => $barangId,
                    'nama_produk' => $namaProduk,
                    'minimal_racik' => $minRacik,
                    'satuan_hasil' => $this->aturanSatuanHasil ?: 'pot',
                    'catatan' => trim($this->aturanCatatan) ?: null,
                ]);
                $aturan->bahans()->delete();
            } else {
                $aturan = AturanRacikan::create([
                    'barang_id' => $barangId,
                    'nama_produk' => $namaProduk,
                    'minimal_racik' => $minRacik,
                    'satuan_hasil' => $this->aturanSatuanHasil ?: 'pot',
                    'catatan' => trim($this->aturanCatatan) ?: null,
                    'is_active' => true,
                ]);
            }

            foreach ($validBahans as $bh) {
                $bahanBarangId = $bh['bahan_barang_id'];
                if (! $bahanBarangId) {
                    $foundBahan = Barang::whereRaw('LOWER(TRIM(nama_barang)) = ?', [strtolower($bh['nama_bahan'])])->first();
                    if ($foundBahan) {
                        $bahanBarangId = $foundBahan->id;
                    } else {
                        $maxNo = (int) DB::table('barangs')->selectRaw('MAX(CAST(no AS UNSIGNED)) as m')->value('m');
                        $newBahan = Barang::create([
                            'no' => str_pad((string) ($maxNo + 1), 3, '0', STR_PAD_LEFT),
                            'supplier' => 'Gudang Pusat',
                            'nama_barang' => $bh['nama_bahan'],
                            'status_racikan' => 'Bahan Racik',
                            'jumlah' => 0,
                            'tanggal_masuk' => now()->toDateString(),
                            'tanggal_expired' => now()->addYear()->toDateString(),
                            'kategori' => 'Bahan Racik',
                            'alokasi_penyimpanan' => 'Gudang Pusat Lt1',
                            'satuan' => $bh['satuan'],
                            'harga_barang' => 0,
                        ]);
                        $bahanBarangId = $newBahan->id;
                    }
                }

                AturanRacikanBahan::create([
                    'aturan_racikan_id' => $aturan->id,
                    'bahan_barang_id' => $bahanBarangId,
                    'nama_bahan' => $bh['nama_bahan'],
                    'jumlah_per_minimal' => $bh['jumlah_per_minimal'],
                    'satuan' => $bh['satuan'],
                    'catatan' => $bh['catatan'],
                ]);
            }
        });

        $this->showAturanModal = false;
        $this->editingAturanId = null;

        Notification::make()
            ->title("Aturan racikan '{$namaProduk}' berhasil disimpan!")
            ->success()
            ->send();
    }

    public function hapusAturanRacikan(int $id): void
    {
        $aturan = AturanRacikan::find($id);
        if ($aturan) {
            $nama = $aturan->nama_produk;
            $aturan->delete();
            Notification::make()
                ->title("Aturan racikan '{$nama}' dihapus.")
                ->success()
                ->send();
        }
    }

    // ===== TAB 3: RIWAYAT RACIKAN =====

    public function getRiwayatRacikansProperty(): Collection
    {
        $query = Racikan::query()
            ->with(['items.bahans.bahanBarang', 'bahans.bahanBarang'])
            ->orderBy('tanggal_racik', 'desc')
            ->orderBy('id', 'desc');

        $term = strtolower(trim($this->searchRiwayat));
        if ($term !== '') {
            $query->where(function ($q) use ($term) {
                $like = '%' . $term . '%';
                $q->where('kode_racik', 'like', $like)
                    ->orWhere('nama_barang', 'like', $like)
                    ->orWhere('pic', 'like', $like)
                    ->orWhereHas('items', fn ($iq) => $iq->where('nama_barang', 'like', $like))
                    ->orWhereHas('bahans', fn ($bq) => $bq->where('nama_bahan', 'like', $like));
            });
        }

        return $query->get();
    }

    public function hapusRiwayatRacikan(int $id): void
    {
        $racikan = Racikan::with(['items', 'bahans'])->find($id);

        if ($racikan) {
            DB::transaction(function () use ($racikan) {
                $racikanPeriode = $racikan->tanggal_racik ? Carbon::parse($racikan->tanggal_racik)->format('Y-m') : now()->format('Y-m');
                $affectedNames = [];

                // 1. Rollback stok hasil racikan & stok dasar Belum Diracik
                if ($racikan->items->isNotEmpty()) {
                    foreach ($racikan->items as $it) {
                        if (! empty($it->nama_barang)) {
                            $affectedNames[] = (string) $it->nama_barang;
                        }
                        if ($it->barang_asal_id) {
                            Barang::whereKey($it->barang_asal_id)->increment('jumlah', (int) $it->jumlah_racik);
                        }
                        if ($it->barang_hasil_id) {
                            $brg = Barang::whereKey($it->barang_hasil_id)->lockForUpdate()->first();
                            if ($brg) {
                                $affectedNames[] = (string) $brg->nama_barang;
                                $brg->update(['jumlah' => max(0, (int) $brg->jumlah - (int) $it->jumlah_racik)]);
                            }
                        }
                    }
                } else {
                    // Backward-compatible untuk data racikan lama sebelum upgrade multi-produk
                    if ($racikan->barang_asal_id) {
                        Barang::where('id', $racikan->barang_asal_id)->increment('jumlah', $racikan->jumlah_racik);
                    }
                    if ($racikan->barang_hasil_id) {
                        $brg = Barang::whereKey($racikan->barang_hasil_id)->lockForUpdate()->first();
                        if ($brg) {
                            $affectedNames[] = (string) $brg->nama_barang;
                            $brg->update(['jumlah' => max(0, (int) $brg->jumlah - (int) $racikan->jumlah_racik)]);
                        }
                    }
                }

                // 2. Rollback stok bahan racikan (termasuk pengembalian sisa eceran tetes/gram secara eksak)
                foreach ($racikan->bahans as $b) {
                    if (! empty($b->nama_bahan)) {
                        $affectedNames[] = (string) $b->nama_bahan;
                    }
                    if ($b->bahan_barang_id) {
                        $bahanBrg = Barang::whereKey($b->bahan_barang_id)->lockForUpdate()->first();
                        if ($bahanBrg) {
                            $affectedNames[] = (string) $bahanBrg->nama_barang;
                            $bahanBrg->kembalikanPemakaianBahan(
                                (int) $b->jumlah_pakai,
                                (string) $b->satuan,
                                (int) $b->stok_utuh_dikurangi
                            );
                        }
                    }

                    // Rollback keluar_racik pada PerencanaanStok periode racikan
                    if ((int) $b->stok_utuh_dikurangi > 0) {
                        $stdBahan = \App\Models\PerencanaanStok::standardizeProductName((string) $b->nama_bahan);
                        $psBahan = \App\Models\PerencanaanStok::where('periode', $racikanPeriode)
                            ->where('tipe_periode', 'bulanan')
                            ->where(function ($q) use ($b, $stdBahan) {
                                if ($b->bahan_barang_id) {
                                    $q->where('barang_id', $b->bahan_barang_id)
                                        ->orWhere('nama_barang', $b->nama_bahan)
                                        ->orWhere('nama_barang', $stdBahan);
                                } else {
                                    $q->where('nama_barang', $b->nama_bahan)
                                        ->orWhere('nama_barang', $stdBahan);
                                }
                            })
                            ->first();

                        if ($psBahan) {
                            $newKeluarRacik = max(0, (int) $psBahan->keluar_racik - (int) $b->stok_utuh_dikurangi);
                            $newTotalKeluar = (int) $psBahan->keluar_ibu
                                + (int) $psBahan->keluar_ap
                                + (int) $psBahan->keluar_rf
                                + (int) $psBahan->keluar_mp
                                + (int) $psBahan->keluar_pwk
                                + (int) $psBahan->keluar_bdg
                                + $newKeluarRacik;

                            $psBahan->update([
                                'keluar_racik' => $newKeluarRacik,
                                'total_keluar' => $newTotalKeluar,
                            ]);
                        }
                    }
                }

                $racikan->delete();

                // 3. Sinkronkan ulang Stok Gudang Pusat setelah rollback
                foreach (array_unique(array_filter($affectedNames)) as $namaSync) {
                    \App\Models\PerencanaanStok::syncStokFromKelolaBarang($namaSync);
                }
            });

            if ($this->lastSavedRacikanId === $id) {
                $this->lastSavedRacikanId = null;
                $this->lastSavedKodeRacik = '';
            }

            Notification::make()
                ->title('Transaksi racikan dibatalkan & seluruh stok bahan / sisa eceran / hasil dikembalikan.')
                ->success()
                ->send();
        }
    }
}
