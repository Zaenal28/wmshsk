<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

class BarangKeluar extends Model
{
    use HasFactory;

    protected $table = 'barang_keluars';

    protected $fillable = [
        'no_surat',
        'tanggal_keluar',
        'pic',
        'tujuan',
        'nama_penerima',
        'total_jumlah',
        'cabang_asal',
        'user_id',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_keluar' => 'date',
            'total_jumlah' => 'integer',
        ];
    }

    public function items(): HasMany
    {
        return $this->hasMany(BarangKeluarItem::class, 'barang_keluar_id');
    }

    /**
     * Daftar pilihan Tujuan default beserta Tujuan baru yang pernah ditambahkan
     * ('Pasien' diganti menjadi 'Ibu' untuk kebutuhan owner / dokter klinik)
     */
    public static function getTujuanList(): array
    {
        $defaults = [
            'Apotek Cianjur',
            'Ruang Facial Cianjur',
            'Marketplace',
            'Gudang Purwakarta',
            'Gudang Bandung',
            'Retur Pabrik',
            'Ibu',
        ];

        $fromDb = static::query()
            ->whereNotNull('tujuan')
            ->where('tujuan', '!=', '')
            ->distinct()
            ->pluck('tujuan')
            ->filter(fn ($val) => strtolower(trim((string) $val)) !== 'pasien')
            ->toArray();

        $fromSession = array_filter(
            (array) session('custom_tujuan_barang_keluar', []),
            fn ($val) => strtolower(trim((string) $val)) !== 'pasien'
        );

        return array_values(array_unique(array_merge($defaults, $fromDb, $fromSession)));
    }

    /**
     * Temukan master Barang milik Gudang Pusat berdasarkan barang_id atau fallback nama_barang terstandar.
     */
    public static function resolveGudangPusatBarang(?int $barangId, ?string $namaBarang, ?string $statusRacikan = null, bool $forUpdate = false): ?Barang
    {
        $gudangScope = function ($q) {
            $q->where('cabang', 'Gudang Pusat')
                ->orWhereNull('cabang')
                ->orWhere('cabang', '');
        };

        if ($barangId) {
            $q = Barang::where('id', $barangId)->where($gudangScope);
            if ($forUpdate) {
                $q->lockForUpdate();
            }
            $found = $q->first();
            if ($found) {
                return $found;
            }
        }

        $raw = trim((string) $namaBarang);
        if ($raw === '') {
            return null;
        }

        $std = PerencanaanStok::standardizeProductName($raw);
        $q = Barang::query()
            ->where($gudangScope)
            ->where(function ($sub) use ($raw, $std) {
                $sub->whereRaw('LOWER(TRIM(nama_barang)) = ?', [strtolower($raw)])
                    ->orWhereRaw('LOWER(TRIM(nama_barang)) = ?', [strtolower($std)]);
            });

        if ($statusRacikan && trim($statusRacikan) !== '') {
            $withStatus = (clone $q)->where('status_racikan', trim($statusRacikan));
            if ($forUpdate) {
                $withStatus->lockForUpdate();
            }
            $exact = $withStatus->first();
            if ($exact) {
                return $exact;
            }
        }

        $q->orderByRaw("CASE WHEN status_racikan = 'Sudah Diracik' THEN 4 WHEN status_racikan = 'Non Racikan' THEN 3 WHEN status_racikan = 'Bahan Racik' THEN 2 WHEN status_racikan = 'Belum Diracik' THEN 1 ELSE 0 END DESC");
        if ($forUpdate) {
            $q->lockForUpdate();
        }

        return $q->first();
    }

    /**
     * Sinkronkan langsung mutasi pengeluaran (termasuk IBU, AP, RF, MP, PWK, BDG, RACIK, Retur Pabrik)
     * ke tabel PerencanaanStok (Stok Gudang Pusat) untuk periode bulan tanggal_keluar.
     *
     * @param string|null $tanggalKeluar
     * @param array<int, array{barang_id?: int|null, nama_barang?: string|null, delta_bk_racik?: int|null}> $itemRefs
     */
    public static function syncPerencanaanStok(?string $tanggalKeluar, array $itemRefs): void
    {
        if (! $tanggalKeluar || empty($itemRefs)) {
            return;
        }

        $date = Carbon::parse($tanggalKeluar);
        $periode = $date->format('Y-m');
        $startDate = $date->copy()->startOfMonth()->toDateString();
        $endDate = $date->copy()->endOfMonth()->toDateString();

        // Kumpulkan item unik beserta akumulasi delta_bk_racik (jika dikirim) agar keluar_racik dari Kelola Racikan
        // tetap terjaga saat Bahan Racik dikeluarkan melalui Barang Keluar maupun Kelola Racikan.
        $groupedRefs = [];

        foreach ($itemRefs as $ref) {
            $barangId = ! empty($ref['barang_id']) ? (int) $ref['barang_id'] : null;
            $rawName = trim((string) ($ref['nama_barang'] ?? ''));

            $barang = $barangId ? Barang::find($barangId) : ($rawName !== '' ? Barang::where('nama_barang', $rawName)->first() : null);
            $namaBarang = $barang ? $barang->nama_barang : $rawName;
            if ($namaBarang === '') {
                continue;
            }

            $standardName = PerencanaanStok::standardizeProductName($namaBarang);
            $dedupKey = ($barang?->id ?? '0') . '|' . strtolower($standardName);

            if (! isset($groupedRefs[$dedupKey])) {
                $groupedRefs[$dedupKey] = [
                    'barang' => $barang,
                    'nama_barang' => $namaBarang,
                    'standard_name' => $standardName,
                    'has_delta_racik' => array_key_exists('delta_bk_racik', $ref),
                    'delta_bk_racik' => (int) ($ref['delta_bk_racik'] ?? 0),
                ];
            } else {
                if (array_key_exists('delta_bk_racik', $ref)) {
                    $groupedRefs[$dedupKey]['has_delta_racik'] = true;
                    $groupedRefs[$dedupKey]['delta_bk_racik'] += (int) $ref['delta_bk_racik'];
                }
            }
        }

        foreach ($groupedRefs as $entry) {
            /** @var Barang|null $barang */
            $barang = $entry['barang'];
            $namaBarang = $entry['nama_barang'];
            $standardName = $entry['standard_name'];

            $perencanaan = PerencanaanStok::where('periode', $periode)
                ->where('tipe_periode', 'bulanan')
                ->where(function ($q) use ($barang, $namaBarang, $standardName) {
                    if ($barang) {
                        $q->where('barang_id', $barang->id)
                          ->orWhere('nama_barang', $namaBarang)
                          ->orWhere('nama_barang', $standardName);
                    } else {
                        $q->where('nama_barang', $namaBarang)
                          ->orWhere('nama_barang', $standardName);
                    }
                })
                ->first();

            if (! $perencanaan) {
                if ($periode >= now()->format('Y-m')) {
                    PerencanaanStok::syncStokFromKelolaBarang($standardName);
                }
                continue;
            }

            $baseItemQuery = function (string $tujuanPattern) use ($barang, $namaBarang, $standardName, $startDate, $endDate): int {
                return (int) BarangKeluarItem::query()
                    ->where(function ($q) use ($barang, $namaBarang, $standardName) {
                        if ($barang) {
                            $q->where('barang_id', $barang->id)
                              ->orWhere('nama_barang', $namaBarang)
                              ->orWhere('nama_barang', $standardName);
                        } else {
                            $q->where('nama_barang', $namaBarang)
                              ->orWhere('nama_barang', $standardName);
                        }
                    })
                    ->whereHas('barangKeluar', function ($q) use ($startDate, $endDate, $tujuanPattern) {
                        $q->whereBetween('tanggal_keluar', [$startDate, $endDate])
                          ->where('tujuan', 'like', $tujuanPattern);
                    })
                    ->sum('jumlah');
            };

            $keluarIbu = $baseItemQuery('%ibu%');
            $keluarAp = $baseItemQuery('%apotek%');
            $keluarRf = $baseItemQuery('%facial%');
            $keluarMp = $baseItemQuery('%marketplace%');
            $keluarPwk = $baseItemQuery('%purwakarta%');
            $keluarBdg = $baseItemQuery('%bandung%');

            if ($entry['has_delta_racik']) {
                $keluarRacik = max(0, (int) $perencanaan->keluar_racik + (int) $entry['delta_bk_racik']);
            } else {
                $keluarRacik = $baseItemQuery('%racik%');
                if ($keluarRacik === 0 && (int) $perencanaan->keluar_racik > 0) {
                    $keluarRacik = (int) $perencanaan->keluar_racik;
                }
            }

            $returPabrik = $baseItemQuery('%retur%');

            $totalKeluar = $keluarIbu + $keluarAp + $keluarRf + $keluarMp + $keluarPwk + $keluarBdg + $keluarRacik;
            $stokAkhir = ((int) $perencanaan->stok_awal + (int) $perencanaan->masuk_pabrik + (int) $perencanaan->masuk_cabang)
                - $totalKeluar
                - $returPabrik;

            $updateData = [
                'keluar_ibu' => $keluarIbu,
                'keluar_ap' => $keluarAp,
                'keluar_rf' => $keluarRf,
                'keluar_mp' => $keluarMp,
                'keluar_pwk' => $keluarPwk,
                'keluar_bdg' => $keluarBdg,
                'keluar_racik' => $keluarRacik,
                'total_keluar' => $totalKeluar,
                'retur_pabrik' => $returPabrik,
                'stok_akhir' => $stokAkhir,
            ];

            if ($barang && ! $perencanaan->barang_id) {
                $updateData['barang_id'] = $barang->id;
            }

            if (! $perencanaan->is_manual_pesan && $perencanaan->status_pesan !== 'Discontinue') {
                $updateData['status_pesan'] = $perencanaan->hitungStatusPesanOtomatis($stokAkhir);
            }

            $perencanaan->update($updateData);

            // Untuk periode berjalan / mendatang, pastikan stok_akhir, stok_belum_racik, stok_sudah_racik,
            // dan status_pesan selalu 100% sinkron dengan master Kelola Barang (Gudang Pusat)
            if ($periode >= now()->format('Y-m')) {
                PerencanaanStok::syncStokFromKelolaBarang($standardName);
            }
        }
    }

    /**
     * Urutan kategori baku sesuai halaman Stok Gudang Pusat
     */
    public static function getUrutanKategori(): array
    {
        return [
            'pembersih',
            'sabun',
            'sunblock',
            'pelembab',
            'serum',
            'cream malam',
            'toner',
            'masker',
            'bedak',
            'lainnya',
            'obat',
            'vit',
            'treatment equiment',
            'treatment equipment',
            'korean lux',
            'kebutuhan treatment',
            'bahan racik',
            'bahan racik d10/ penggnti lgnc',
            'smo',
            'deepore',
            'injeksi + dokter',
            'lain-lain',
        ];
    }

    public static function getKategoriRank(?string $kategori): int
    {
        $orderMap = array_flip(static::getUrutanKategori());
        $std = PerencanaanStok::standardizeKategori($kategori, 'Lainnya');
        $key = strtolower(trim($std));

        return $orderMap[$key] ?? 999;
    }

    /**
     * Urutkan daftar array item barang keluar secara otomatis berdasarkan urutan kategori Stok Gudang Pusat
     */
    public static function sortItemsByKategori(array $items): array
    {
        foreach ($items as &$item) {
            $item['kategori'] = PerencanaanStok::standardizeKategori($item['kategori'] ?? null, 'Lainnya');
        }
        unset($item);

        usort($items, function (array $a, array $b) {
            $ra = static::getKategoriRank($a['kategori'] ?? 'Lainnya');
            $rb = static::getKategoriRank($b['kategori'] ?? 'Lainnya');
            if ($ra !== $rb) {
                return $ra <=> $rb;
            }

            $katCmp = strcasecmp((string) ($a['kategori'] ?? ''), (string) ($b['kategori'] ?? ''));
            if ($katCmp !== 0) {
                return $katCmp;
            }

            return strnatcasecmp(
                PerencanaanStok::getSortKeyNama($a['nama_barang'] ?? ''),
                PerencanaanStok::getSortKeyNama($b['nama_barang'] ?? '')
            );
        });

        return array_values($items);
    }

    /**
     * Ambil daftar kategori & katalog produk langsung dari halaman Stok Gudang Pusat (PerencanaanStok)
     * diperkaya dengan stok tersedia & tanggal expired dari master Barang.
     */
    public static function getKatalogStokGudangPusat(?string $tanggal = null): array
    {
        $targetPeriode = $tanggal ? Carbon::parse($tanggal)->format('Y-m') : now()->format('Y-m');

        $perencanaanList = PerencanaanStok::where('periode', $targetPeriode)
            ->where('tipe_periode', 'bulanan')
            ->orderBy('id', 'asc')
            ->get();

        // Fallback ke periode terbaru di Stok Gudang Pusat jika bulan target belum terisi
        if ($perencanaanList->isEmpty()) {
            $latestPeriode = PerencanaanStok::where('tipe_periode', 'bulanan')
                ->orderBy('periode', 'desc')
                ->value('periode');

            if ($latestPeriode) {
                $perencanaanList = PerencanaanStok::where('periode', $latestPeriode)
                    ->where('tipe_periode', 'bulanan')
                    ->orderBy('id', 'asc')
                    ->get();
            }
        }

        // Prioritaskan baris Sudah Diracik / Non Racikan (stok siap kirim) di atas Belum Diracik
        $allBarangs = Barang::query()
            ->where(function ($q) {
                $q->where('cabang', 'Gudang Pusat')
                    ->orWhereNull('cabang')
                    ->orWhere('cabang', '');
            })
            ->orderByRaw("CASE WHEN status_racikan = 'Sudah Diracik' THEN 2 WHEN status_racikan = 'Non Racikan' THEN 1 ELSE 0 END ASC")
            ->orderBy('no', 'asc')
            ->get();
        $barangsById = $allBarangs->keyBy('id');
        $barangsByStdName = $allBarangs->keyBy(fn ($b) => strtolower(PerencanaanStok::standardizeProductName($b->nama_barang)));

        $produk = [];
        $seen = [];

        $parseExpToDate = function (?Barang $barang, ?string $exp1): string {
            if ($barang?->tanggal_expired) {
                return $barang->tanggal_expired->format('Y-m-d');
            }
            if ($exp1 && preg_match('/^(\d{1,2})\/(\d{4})$/', trim($exp1), $m)) {
                return sprintf('%04d-%02d-01', (int) $m[2], (int) $m[1]);
            }

            return '';
        };

        foreach ($perencanaanList as $ps) {
            $stdKey = strtolower(PerencanaanStok::standardizeProductName($ps->nama_barang));
            if (isset($seen[$stdKey])) {
                continue;
            }
            $seen[$stdKey] = true;

            $barang = ($ps->barang_id ? $barangsById->get($ps->barang_id) : null) ?? $barangsByStdName->get($stdKey);
            $expDate = $parseExpToDate($barang, $ps->expired_1);

            $produk[] = [
                'key' => 'ps_' . $ps->id,
                'perencanaan_stok_id' => $ps->id,
                'barang_id' => $barang?->id ?? $ps->barang_id,
                'no' => $barang ? (string) $barang->no : ((string) ($ps->no_urut ?: '-')),
                'nama_barang' => $ps->nama_barang,
                'kategori' => PerencanaanStok::standardizeKategori($ps->kategori ?: $barang?->kategori, 'Lainnya'),
                'stok_tersedia' => $barang ? (int) $barang->jumlah : (int) $ps->stok_akhir,
                'tanggal_expired' => $expDate,
                'expired_label' => $expDate ? Carbon::parse($expDate)->format('n/Y') : ($ps->expired_1 ?: '-'),
                'satuan' => $barang?->satuan ?: 'Pcs',
                'status_racikan' => $barang?->status_racikan ?: 'Non Racikan',
            ];
        }

        // Sertakan juga master barang siap kirim yang belum ada di PerencanaanStok
        foreach ($allBarangs as $barang) {
            if (! in_array($barang->status_racikan ?: 'Non Racikan', ['Non Racikan', 'Sudah Diracik'], true)) {
                continue;
            }
            $stdName = PerencanaanStok::standardizeProductName($barang->nama_barang);
            $stdKey = strtolower($stdName);
            if (isset($seen[$stdKey])) {
                continue;
            }
            $seen[$stdKey] = true;

            $expDate = $barang->tanggal_expired ? $barang->tanggal_expired->format('Y-m-d') : '';
            $produk[] = [
                'key' => 'brg_' . $barang->id,
                'perencanaan_stok_id' => null,
                'barang_id' => $barang->id,
                'no' => (string) $barang->no,
                'nama_barang' => $stdName,
                'kategori' => PerencanaanStok::standardizeKategori($barang->kategori, 'Lainnya'),
                'stok_tersedia' => (int) $barang->jumlah,
                'tanggal_expired' => $expDate,
                'expired_label' => $expDate ? Carbon::parse($expDate)->format('n/Y') : '-',
                'satuan' => $barang->satuan ?: 'Pcs',
                'status_racikan' => $barang->status_racikan ?: 'Non Racikan',
            ];
        }

        // Urutkan katalog sesuai urutan kategori Stok Gudang Pusat
        usort($produk, function ($a, $b) {
            $ra = static::getKategoriRank($a['kategori']);
            $rb = static::getKategoriRank($b['kategori']);
            if ($ra !== $rb) {
                return $ra <=> $rb;
            }

            return strnatcasecmp(
                PerencanaanStok::getSortKeyNama($a['nama_barang']),
                PerencanaanStok::getSortKeyNama($b['nama_barang'])
            );
        });

        // Ekstrak daftar kategori unik yang sudah terurut baku
        $kategoris = [];
        foreach ($produk as $p) {
            if (! in_array($p['kategori'], $kategoris, true)) {
                $kategoris[] = $p['kategori'];
            }
        }

        return [
            'kategoris' => $kategoris,
            'produk' => $produk,
        ];
    }

    /**
     * Ambil katalog produk langsung dari Kelola Barang user Admin Gudang Pusat (terurut baku sesuai kategori Stok Gudang Pusat)
     * Menampilkan Non Racikan, Sudah Diracik, Belum Diracik, DAN Bahan Racik secara terpisah agar bisa dipilih pada Barang Keluar.
     */
    public static function getKatalogKelolaBarangGudangPusat(): array
    {
        $barangs = Barang::query()
            ->where(function ($q) {
                $q->where('cabang', 'Gudang Pusat')
                    ->orWhereNull('cabang')
                    ->orWhere('cabang', '');
            })
            ->where(function ($q) {
                $q->whereIn('status_racikan', ['Non Racikan', 'Sudah Diracik', 'Belum Diracik', 'Bahan Racik'])
                    ->orWhereNull('status_racikan')
                    ->orWhere('status_racikan', '');
            })
            ->orderByRaw('CAST(no AS UNSIGNED) ASC')
            ->orderBy('id', 'asc')
            ->get();

        $produk = [];
        foreach ($barangs as $barang) {
            $expDate = $barang->tanggal_expired ? $barang->tanggal_expired->format('Y-m-d') : '';
            $kategori = PerencanaanStok::standardizeKategori($barang->kategori, 'Lainnya');
            $status = $barang->status_racikan ?: 'Non Racikan';

            $produk[] = [
                'key' => 'brg_' . $barang->id,
                'barang_id' => $barang->id,
                'no' => (string) $barang->no,
                'nama_barang' => $barang->nama_barang,
                'kategori' => $kategori,
                'stok_tersedia' => (int) $barang->jumlah,
                'tanggal_expired' => $expDate,
                'expired_label' => $expDate ? Carbon::parse($expDate)->format('n/Y') : '-',
                'satuan' => $barang->satuan ?: 'Pcs',
                'status_racikan' => $status,
            ];
        }

        // Urutkan sesuai urutan kategori baku Stok Gudang Pusat, lalu nama barang, lalu Sudah Diracik di atas Belum Diracik / Bahan Racik
        usort($produk, function ($a, $b) {
            $ra = static::getKategoriRank($a['kategori']);
            $rb = static::getKategoriRank($b['kategori']);
            if ($ra !== $rb) {
                return $ra <=> $rb;
            }
            $nameCmp = strnatcasecmp(
                PerencanaanStok::getSortKeyNama($a['nama_barang']),
                PerencanaanStok::getSortKeyNama($b['nama_barang'])
            );
            if ($nameCmp !== 0) {
                return $nameCmp;
            }
            $rankStatus = ['Sudah Diracik' => 0, 'Belum Diracik' => 1, 'Non Racikan' => 2, 'Bahan Racik' => 3];

            return ($rankStatus[$a['status_racikan']] ?? 9) <=> ($rankStatus[$b['status_racikan']] ?? 9);
        });

        $kategoris = [];
        foreach ($produk as $p) {
            if (! in_array($p['kategori'], $kategoris, true)) {
                $kategoris[] = $p['kategori'];
            }
        }

        return [
            'kategoris' => $kategoris,
            'produk' => $produk,
        ];
    }

    /**
     * Kelompokkan item barang keluar berdasarkan kategori terurut baku Stok Gudang Pusat
     * (untuk Cetak PDF Surat Jalan Format 1: tampil judul kategori & di bawahnya barangnya, kategori kosong dilewati)
     */
    public function getItemsGroupedByKategoriAttribute(): Collection
    {
        $items = $this->relationLoaded('items')
            ? $this->items
            : $this->items()->with('barang')->get();

        $resolved = $items->map(function (BarangKeluarItem $it) {
            $kat = $it->kategori;
            if (! $kat && $it->barang_id) {
                $kat = $it->barang?->kategori;
            }
            if (! $kat) {
                $std = PerencanaanStok::standardizeProductName($it->nama_barang);
                $kat = PerencanaanStok::where('nama_barang', $std)
                    ->orWhere('nama_barang', $it->nama_barang)
                    ->value('kategori');
            }
            $it->resolved_kategori = PerencanaanStok::standardizeKategori($kat, 'Lainnya');

            return $it;
        });

        return $resolved
            ->groupBy('resolved_kategori')
            ->sortBy(fn ($group, $kategori) => sprintf('%04d_%s', static::getKategoriRank($kategori), strtolower((string) $kategori)))
            ->map(fn ($group) => $group->sortBy(fn ($it) => PerencanaanStok::getSortKeyNama($it->nama_barang), SORT_NATURAL | SORT_FLAG_CASE)->values());
    }
}
