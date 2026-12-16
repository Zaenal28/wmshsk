<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PerencanaanStok extends Model
{
    use HasFactory;

    protected $table = 'perencanaan_stoks';

    protected $fillable = [
        'periode',
        'tipe_periode',
        'tanggal_mulai',
        'tanggal_selesai',
        'barang_id',
        'no_urut',
        'nama_barang',
        'kategori',
        'rata_3_bulan',
        'rata_2_bulan',
        'rata_1_bulan',
        'stok_awal',
        'stok_belum_racik',
        'stok_sudah_racik',
        'masuk_pabrik',
        'masuk_cabang',
        'keluar_ibu',
        'keluar_ap',
        'keluar_rf',
        'keluar_mp',
        'keluar_pwk',
        'keluar_bdg',
        'keluar_racik',
        'total_keluar',
        'retur_pabrik',
        'stok_akhir',
        'status_pesan',
        'is_manual_pesan',
        'tanggal_pesan',
        'stok_pabrik',
        'expired_1',
        'expired_2',
        'catatan',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_mulai' => 'date',
            'tanggal_selesai' => 'date',
            'tanggal_pesan' => 'date',
            'rata_3_bulan' => 'integer',
            'rata_2_bulan' => 'integer',
            'rata_1_bulan' => 'integer',
            'stok_awal' => 'integer',
            'stok_belum_racik' => 'integer',
            'stok_sudah_racik' => 'integer',
            'masuk_pabrik' => 'integer',
            'masuk_cabang' => 'integer',
            'keluar_ibu' => 'integer',
            'keluar_ap' => 'integer',
            'keluar_rf' => 'integer',
            'keluar_mp' => 'integer',
            'keluar_pwk' => 'integer',
            'keluar_bdg' => 'integer',
            'keluar_racik' => 'integer',
            'total_keluar' => 'integer',
            'retur_pabrik' => 'integer',
            'stok_akhir' => 'integer',
            'stok_pabrik' => 'integer',
            'is_manual_pesan' => 'boolean',
        ];
    }

    public static function standardizeProductName(string $name): string
    {
        $name = trim($name);
        $nameMap = [
            'Cleasing Oil' => 'HSK Secret Cleasing Oil',
            'Eye Make Up Remover' => 'HSK Secret Eye Make Up Remover',
            'Micellar Milk' => 'HSK Secret Micellar Milk',
            'Micellar Water' => 'HSK Secret Micellar Water',
            'Milky Micellar' => 'HSK Secret Milky Micellar',
            'Fw. Dry & sensitive' => 'HSK Secret Fw. Dry & sensitive',
            'Fw. Oily' => 'HSK Secret Fw. Oily',
            'Fw. Foam' => 'HSK Secret Fw. Foam',
            'AA Sunscreen' => 'HSK Secret AA Sunscreen',
            'Acne Sun Protector' => 'HSK Secret Acne Sun Protector',
            'Flawless Skin' => 'HSK Secret Flawless Skin',
            'Glow Sunscreen' => 'HSK Secret Glow Sunscreen',
            'SS Sunscreen' => 'HSK Secret SS Sunscreen',
            'Sunshield' => 'HSK Secret Sunshield',
            'WL Sunscreen' => 'HSK Secret WL Sunscreen',
            'WN Sunscreen' => 'HSK Secret WN Sunscreen',
            'AC-2' => 'HSK Secret AC-2',
            'ASCSB' => 'HSK Secret Acne Skin Barier',
            'ACSB' => 'HSK Secret Acne Skin Barier',
            'AH-1' => 'HSK Secret AH-1',
            'Essential Moist' => 'HSK Secret Essential Moist',
            'Glowing Gel' => 'HSK Secret Glowing Gel',
            'Intensive Moist' => 'HSK Secret Intensive Moist',
            'WP Moist' => 'HSK Secret WP Moist',
            'AA Skin Booster' => 'HSK Secret Anti-Aging Skin Booster',
            'AC-1' => 'HSK Secret AC-1',
            'AC-3' => 'HSK Secret AC-3',
            'LUMINOUS GOLD' => 'HSK Secret LUMINOUS GOLD',
            'MS 2' => 'HSK Secret MS 2',
            'Radiant White' => 'HSK Secret Radiant White',
            'SS Serum' => 'HSK Secret SS Serum',
            'Wm Serum' => 'HSK Secret Wm Serum',
            'Acne Night Cream' => 'HSK Secret Acne Night Cream',
            'Acne Reducer' => 'HSK Secret Acne Reducer',
            'Brightening Complex' => 'HSK Secret Brightening Complex',
            'LG-1 Night Cream' => 'HSK Secret LG-1 Night Cream',
            'LG-2 Night Cream' => 'HSK Secret LG-2 Night Cream',
            'LG-3 Night Cream' => 'HSK Secret LG-3 Night Cream',
            'P-0 Night Cream' => 'HSK Secret P-0 Night Cream',
            'P-1 Night Cream' => 'HSK Secret P-1 Night Cream',
            'P-2 Night Cream' => 'HSK Secret P-2 Night Cream',
            'Shine & Bright' => 'HSK Secret Shine & Bright',
            'Brightening Toner' => 'HSK Secret Brightening Toner',
            'Toner For Oily Skin' => 'HSK Secret Toner For Oily Skin',
            'Masker Acne' => 'HSK Secret Masker Acne',
            'Masker Acne Oles' => 'HSK Secret Masker Acne',
            'Masker Vit C' => 'Hsk Secret Masker Vit C',
            'Hand Body Lotion' => 'HSK Secret Hand Body Lotion',
            'Ac Expert' => 'HSK Secret Ac Expert',
        ];

        return $nameMap[$name] ?? $name;
    }

    /**
     * Standarisasi nama kategori produk agar konsisten (mis. LGNC -> Cream Malam)
     */
    public static function standardizeKategori(?string $kategori, string $default = 'Lainnya'): string
    {
        $trimmed = trim((string) $kategori);
        if ($trimmed === '') {
            return $default;
        }

        if (strcasecmp($trimmed, 'LGNC') === 0) {
            return 'Cream Malam';
        }

        return $trimmed;
    }

    /**
     * Kunci pengurutan abjad A-Z dengan mengabaikan awalan "HSK Secret "
     * Contoh: "HSK Secret AA Sunscreen" -> "aa sunscreen", "SB Skin MTX" -> "sb skin mtx", "HSK Secret SS Sunscreen" -> "ss sunscreen"
     */
    public static function getSortKeyNama(?string $nama): string
    {
        $clean = trim((string) $nama);
        $withoutPrefix = preg_replace('/^hsk\s+secret\s+/i', '', $clean);
        $base = trim((string) $withoutPrefix);

        return strtolower($base !== '' ? $base : $clean);
    }

    protected static ?array $generoLookupCache = null;

    public static function clearGeneroCache(): void
    {
        static::$generoLookupCache = null;
    }

    public static function isDistributorGenero(?string $supplier): bool
    {
        $s = strtolower(trim((string) $supplier));

        return $s !== '' && str_contains($s, 'genero');
    }

    /**
     * Peta cache produk (by barang_id dan nama terstandar lowercase) yang distributornya PT. Genero Pharmaceuticals.
     */
    protected static function getGeneroProductLookup(): array
    {
        if (static::$generoLookupCache === null) {
            $byId = [];
            $byName = [];

            $rows = Barang::query()
                ->where(function ($q) {
                    $q->where('cabang', 'Gudang Pusat')
                        ->orWhereNull('cabang')
                        ->orWhere('cabang', '');
                })
                ->where('supplier', 'like', '%genero%')
                ->get(['id', 'nama_barang', 'supplier']);

            foreach ($rows as $b) {
                $byId[(int) $b->id] = true;
                $byName[strtolower(static::standardizeProductName((string) $b->nama_barang))] = true;
                $byName[strtolower(trim((string) $b->nama_barang))] = true;
            }

            static::$generoLookupCache = [
                'by_id' => $byId,
                'by_name' => $byName,
            ];
        }

        return static::$generoLookupCache;
    }

    /**
     * Cek apakah produk ini milik distributor PT. Genero Pharmaceuticals
     * (khusus PT. Genero Pharmaceuticals, rumus Pesan menggunakan stok_akhir < rata_3_bulan).
     */
    public function usesRata3BulanRule(): bool
    {
        $lookup = static::getGeneroProductLookup();

        if ($this->barang_id && isset($lookup['by_id'][(int) $this->barang_id])) {
            return true;
        }

        $stdKey = strtolower(static::standardizeProductName((string) $this->nama_barang));

        return isset($lookup['by_name'][$stdKey]) || isset($lookup['by_name'][strtolower(trim((string) $this->nama_barang))]);
    }

    /**
     * Hitung status pesan otomatis berdasarkan aturan distributor:
     * - Distributor PT. Genero Pharmaceuticals: =IF(stok_akhir < rata_3_bulan; "Pesan"; "Tidak")
     * - Distributor lainnya:                    =IF(stok_akhir < rata_1_bulan; "Pesan"; "Tidak")
     */
    public function hitungStatusPesanOtomatis(?int $stokAkhir = null, ?int $rata1 = null, ?int $rata3 = null): string
    {
        $stok = $stokAkhir ?? (int) $this->stok_akhir;
        $batas = $this->usesRata3BulanRule()
            ? ($rata3 ?? (int) $this->rata_3_bulan)
            : ($rata1 ?? (int) $this->rata_1_bulan);

        return ($stok < $batas) ? 'Pesan' : 'Tidak';
    }

    public function barang(): BelongsTo
    {
        return $this->belongsTo(Barang::class, 'barang_id');
    }

    /**
     * Sinkronkan stok_akhir, stok_belum_racik, stok_sudah_racik, barang_id, dan status_pesan otomatis
     * pada tabel perencanaan_stoks langsung dari master Kelola Barang (Gudang Pusat).
     *
     * Hanya menyentuh periode berjalan & mendatang (>= bulan saat ini) agar histori bulan lalu tetap utuh.
     * Hanya mengeksekusi UPDATE jika ada nilai yang benar-benar berubah sehingga aman & sangat cepat dipanggil live.
     *
     * @param  string|null  $namaBarang  Jika diisi, hanya sinkronkan 1 produk tersebut (nama mentah atau standar).
     * @param  string|null  $periode     Format YYYY-MM. Jika null, sinkronkan semua periode >= bulan berjalan yang sudah ada.
     * @return int Jumlah baris perencanaan_stoks yang diperbarui.
     */
    public static function syncStokFromKelolaBarang(?string $namaBarang = null, ?string $periode = null): int
    {
        static::clearGeneroCache();
        $currentPeriode = now()->format('Y-m');

        if ($periode !== null) {
            // Jangan menimpa data historis bulan-bulan sebelumnya dengan stok live saat ini
            if ($periode < $currentPeriode) {
                return 0;
            }
            $targetPeriodes = [$periode];
        } else {
            $targetPeriodes = static::query()
                ->where('tipe_periode', 'bulanan')
                ->where('periode', '>=', $currentPeriode)
                ->distinct()
                ->pluck('periode')
                ->all();

            if (empty($targetPeriodes)) {
                return 0;
            }
        }

        $targetStdKey = null;
        if ($namaBarang !== null && trim($namaBarang) !== '') {
            $targetStdKey = strtolower(static::standardizeProductName($namaBarang));
        }

        // 1. Ambil seluruh stok master Barang milik Gudang Pusat
        $gudangBarangs = Barang::query()
            ->where(function ($q) {
                $q->where('cabang', 'Gudang Pusat')
                    ->orWhereNull('cabang')
                    ->orWhere('cabang', '');
            })
            ->get(['id', 'no', 'nama_barang', 'kategori', 'status_racikan', 'jumlah', 'tanggal_expired']);

        $statusPriority = [
            'Sudah Diracik' => 4,
            'Non Racikan' => 3,
            'Bahan Racik' => 2,
            'Belum Diracik' => 1,
        ];

        $stockMap = [];
        foreach ($gudangBarangs as $b) {
            $stdName = static::standardizeProductName((string) $b->nama_barang);
            $key = strtolower($stdName);

            if ($targetStdKey !== null && $key !== $targetStdKey) {
                continue;
            }

            $status = (string) ($b->status_racikan ?: 'Non Racikan');
            $prio = $statusPriority[$status] ?? 0;

            if (! isset($stockMap[$key])) {
                $stockMap[$key] = [
                    'total_stok' => 0,
                    'has_racik_split' => false,
                    'stok_belum_racik' => 0,
                    'stok_sudah_racik' => 0,
                    'primary_barang_id' => $b->id,
                    'primary_prio' => $prio,
                    'no_urut' => (string) $b->no,
                    'kategori' => static::standardizeKategori($b->kategori, 'Lain-lain'),
                ];
            }

            $stockMap[$key]['total_stok'] += (int) $b->jumlah;

            if ($status === 'Belum Diracik') {
                $stockMap[$key]['has_racik_split'] = true;
                $stockMap[$key]['stok_belum_racik'] += (int) $b->jumlah;
            } elseif ($status === 'Sudah Diracik') {
                $stockMap[$key]['has_racik_split'] = true;
                $stockMap[$key]['stok_sudah_racik'] += (int) $b->jumlah;
            }

            if ($prio > $stockMap[$key]['primary_prio']) {
                $stockMap[$key]['primary_prio'] = $prio;
                $stockMap[$key]['primary_barang_id'] = $b->id;
                $stockMap[$key]['no_urut'] = (string) $b->no;
                $stockMap[$key]['kategori'] = static::standardizeKategori($b->kategori, 'Lain-lain');
            }
        }

        if (empty($stockMap)) {
            return 0;
        }

        // 2. Ambil baris PerencanaanStok untuk periode target
        $rows = static::query()
            ->where('tipe_periode', 'bulanan')
            ->whereIn('periode', $targetPeriodes)
            ->get();

        $updatedCount = 0;

        foreach ($rows as $ps) {
            $key = strtolower(static::standardizeProductName((string) $ps->nama_barang));
            if ($targetStdKey !== null && $key !== $targetStdKey) {
                continue;
            }
            if (! isset($stockMap[$key])) {
                continue;
            }

            $info = $stockMap[$key];
            $newStokAkhir = (int) $info['total_stok'];
            $newBelum = $info['has_racik_split'] ? (int) $info['stok_belum_racik'] : null;
            $newSudah = $info['has_racik_split'] ? (int) $info['stok_sudah_racik'] : null;
            $newBarangId = (int) $info['primary_barang_id'];

            $newStatusPesan = $ps->status_pesan;
            if (! $ps->is_manual_pesan && strcasecmp(trim((string) $ps->status_pesan), 'Discontinue') !== 0) {
                $newStatusPesan = $ps->hitungStatusPesanOtomatis($newStokAkhir);
            }

            $changes = [];
            if ((int) $ps->stok_akhir !== $newStokAkhir) {
                $changes['stok_akhir'] = $newStokAkhir;
            }
            if ($ps->stok_belum_racik !== $newBelum) {
                $changes['stok_belum_racik'] = $newBelum;
            }
            if ($ps->stok_sudah_racik !== $newSudah) {
                $changes['stok_sudah_racik'] = $newSudah;
            }
            if ((int) ($ps->barang_id ?? 0) !== $newBarangId) {
                $changes['barang_id'] = $newBarangId;
            }
            if ((string) $ps->status_pesan !== (string) $newStatusPesan) {
                $changes['status_pesan'] = $newStatusPesan;
            }

            // Untuk bulan mendatang (strictly > bulan berjalan), stok_awal mengikuti stok berjalan juga
            if ($ps->periode > $currentPeriode && (int) $ps->stok_awal !== $newStokAkhir && (int) $ps->total_keluar === 0 && (int) $ps->masuk_pabrik === 0 && (int) $ps->masuk_cabang === 0) {
                $changes['stok_awal'] = $newStokAkhir;
            }

            if (! empty($changes)) {
                $ps->update($changes);
                $updatedCount++;
            }
        }

        return $updatedCount;
    }

    /**
     * Hitung kekurangan (-) / kelebihan (+) 3 bulan = Stok Akhir - Rata 3 bulan
     */
    public function getSelisih3BulanAttribute(): int
    {
        return (int) $this->stok_akhir - (int) $this->rata_3_bulan;
    }

    /**
     * Hitung kekurangan (-) / kelebihan (+) 2 bulan = Stok Akhir - Rata 2 bulan
     */
    public function getSelisih2BulanAttribute(): int
    {
        return (int) $this->stok_akhir - (int) $this->rata_2_bulan;
    }

    /**
     * Hitung status pesan otomatis sesuai rumus spreadsheet:
     * =IF(stok_akhir < rata_1_bulan; "Pesan"; "Tidak")
     * Jika manual atau discontinue, gunakan pilihan pengguna.
     */
    public function getStatusPesanOtomatisAttribute(): string
    {
        $status = trim((string) $this->status_pesan);

        if (strtolower($status) === 'discontinue') {
            return 'Discontinue';
        }

        if ($this->is_manual_pesan) {
            return in_array($status, ['Pesan', 'Tidak', 'Discontinue']) ? $status : 'Tidak';
        }

        // Rumus otomatis:
        // - Khusus distributor PT. Genero Pharmaceuticals: =IF(stok_akhir < rata_3_bulan; "Pesan"; "Tidak")
        // - Distributor lainnya:                           =IF(stok_akhir < rata_1_bulan; "Pesan"; "Tidak")
        return $this->hitungStatusPesanOtomatis();
    }

    /**
     * Badge visual status pesan sesuai logika spreadsheet
     */
    public function getBadgeStatusPesanAttribute(): array
    {
        $status = strtolower(trim((string) $this->status_pesan_otomatis));

        if ($status === 'discontinue') {
            return [
                'label' => 'discontinue',
                'bg' => '#f1f5f9',
                'text' => '#475569',
                'border' => '#cbd5e1',
            ];
        }

        if ($status === 'pesan') {
            return [
                'label' => 'Pesan',
                'bg' => '#fef08a',
                'text' => '#854d0e',
                'border' => '#facc15',
            ];
        }

        return [
            'label' => 'Tidak',
            'bg' => '#f8fafc',
            'text' => '#334155',
            'border' => '#e2e8f0',
        ];
    }
}
