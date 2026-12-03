<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class StockOpname extends Model
{
    use HasFactory;

    public const STATUS_DRAFT = 'Draft';
    public const STATUS_SELESAI = 'Selesai';

    protected $table = 'stock_opnames';

    protected $fillable = [
        'kode_opname',
        'judul',
        'tanggal_mulai',
        'tanggal_selesai',
        'bulan_label',
        'auditor',
        'status',
        'total_produk',
        'total_stok_sistem',
        'total_stok_fisik',
        'catatan',
        'user_id',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_mulai' => 'date',
            'tanggal_selesai' => 'date',
            'total_produk' => 'integer',
            'total_stok_sistem' => 'integer',
            'total_stok_fisik' => 'integer',
        ];
    }

    public function items(): HasMany
    {
        return $this->hasMany(StockOpnameItem::class, 'stock_opname_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Urutan kategori standar sesuai template Excel Stock Opname Gudang Pusat Cianjur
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
            'lgnc',
            'smo',
            'deepore',
            'injeksi + dokter',
            'lain-lain',
        ];
    }

    public static function formatBulanIndonesia(Carbon $date): string
    {
        $namaBulan = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];

        return ($namaBulan[(int) $date->format('n')] ?? $date->format('F')) . ' ' . $date->format('Y');
    }

    public static function generateKodeOpname(?string $tanggalSelesai = null): string
    {
        $date = $tanggalSelesai ? Carbon::parse($tanggalSelesai) : now();
        $ym = $date->format('m-Y');

        $nextNumber = (int) (static::max('id') ?? 0) + 1;
        do {
            $padded = str_pad((string) $nextNumber, 3, '0', STR_PAD_LEFT);
            $candidate = "SO/{$padded}/{$ym}";
            $exists = static::where('kode_opname', $candidate)->exists();
            if ($exists) {
                $nextNumber++;
            }
        } while ($exists);

        return $candidate;
    }

    /**
     * Kelompokkan item berdasarkan kategori dengan urutan sesuai spreadsheet
     */
    public function getItemsGroupedAttribute(): Collection
    {
        $items = $this->relationLoaded('items')
            ? $this->items
            : $this->items()->orderBy('id', 'asc')->get();

        $orderMap = array_flip(self::getUrutanKategori());

        return $items
            ->groupBy(fn ($item) => $item->kategori ?: 'Lainnya')
            ->sortBy(function ($group, $kategori) use ($orderMap) {
                $key = strtolower(trim((string) $kategori));
                return $orderMap[$key] ?? 999;
            });
    }

    /**
     * Hitung ulang ringkasan total produk, total stok sistem, dan total stok fisik
     */
    public function syncTotals(): void
    {
        $items = $this->items()->get();
        $hasFisik = $items->contains(fn ($it) => $it->stok_fisik !== null);

        $this->update([
            'total_produk' => $items->count(),
            'total_stok_sistem' => (int) $items->sum('stok_akhir'),
            'total_stok_fisik' => $hasFisik ? (int) $items->whereNotNull('stok_fisik')->sum('stok_fisik') : null,
        ]);
    }

    /**
     * Buat sesi Stock Opname baru dari rentang tanggal (tanggal_mulai s/d tanggal_selesai)
     * dengan menarik seluruh data produk dari Stok Gudang Pusat & Master Barang secara otomatis.
     */
    public static function createFromDateRange(string $tanggalMulai, string $tanggalSelesai, array $meta = []): self
    {
        $startDate = Carbon::parse($tanggalMulai)->startOfDay();
        $endDate = Carbon::parse($tanggalSelesai)->endOfDay();
        $periode = $endDate->format('Y-m');
        $prevPeriode = $endDate->copy()->subMonthNoOverflow()->format('Y-m');

        $isFullMonth = $startDate->isSameDay($startDate->copy()->startOfMonth())
            && $endDate->isSameDay($endDate->copy()->endOfMonth())
            && $startDate->format('Y-m') === $endDate->format('Y-m');

        return DB::transaction(function () use ($startDate, $endDate, $periode, $prevPeriode, $isFullMonth, $meta) {
            $kodeOpname = trim((string) ($meta['kode_opname'] ?? '')) ?: static::generateKodeOpname($endDate->toDateString());
            $judul = trim((string) ($meta['judul'] ?? '')) ?: 'STOK OPNAME GUDANG PUSAT CIANJUR';
            $auditor = trim((string) ($meta['auditor'] ?? '')) ?: (auth()->user()?->name ?? 'Admin Gudang Pusat');
            $catatan = trim((string) ($meta['catatan'] ?? '')) ?: null;

            $opname = static::create([
                'kode_opname' => $kodeOpname,
                'judul' => $judul,
                'tanggal_mulai' => $startDate->toDateString(),
                'tanggal_selesai' => $endDate->toDateString(),
                'bulan_label' => static::formatBulanIndonesia($endDate),
                'auditor' => $auditor,
                'status' => self::STATUS_DRAFT,
                'catatan' => $catatan,
                'user_id' => auth()->id(),
            ]);

            // 1. Ambil data PerencanaanStok periode target (jika belum ada, fallback ke periode sebelumnya)
            $perencanaanList = PerencanaanStok::where('periode', $periode)
                ->where('tipe_periode', 'bulanan')
                ->orderBy('id', 'asc')
                ->get();

            $prevPerencanaanMap = PerencanaanStok::where('periode', $prevPeriode)
                ->where('tipe_periode', 'bulanan')
                ->get()
                ->keyBy(fn ($r) => strtolower(PerencanaanStok::standardizeProductName($r->nama_barang)));

            $allBarangs = Barang::with('barangMasuks')->orderBy('no', 'asc')->get();
            $barangsById = $allBarangs->keyBy('id');
            $barangsByStdName = $allBarangs->keyBy(fn ($b) => strtolower(PerencanaanStok::standardizeProductName($b->nama_barang)));

            // Gabungkan produk dari PerencanaanStok periode ini + master Barang (tanpa duplikat)
            $rowsToInsert = [];
            $seenKeys = [];

            $buildRow = function (?PerencanaanStok $ps, ?Barang $barang) use ($startDate, $endDate, $isFullMonth, $prevPerencanaanMap) {
                $nama = $ps ? $ps->nama_barang : ($barang ? PerencanaanStok::standardizeProductName($barang->nama_barang) : '');
                $stdKey = strtolower(PerencanaanStok::standardizeProductName($nama));
                $prev = $prevPerencanaanMap->get($stdKey);

                $kategori = $ps?->kategori ?: ($barang?->kategori ?: ($prev?->kategori ?: 'Lainnya'));
                $noUrut = $ps?->no_urut ?: ($barang ? (string) $barang->no : null);
                $rata3 = (int) ($ps?->rata_3_bulan ?? $prev?->rata_3_bulan ?? 0);
                $rata1 = (int) ($ps?->rata_1_bulan ?? $prev?->rata_1_bulan ?? 0);

                // Hitung stok akhir sesuai rentang tanggal yang dipilih
                if ($ps) {
                    if ($isFullMonth) {
                        $stokAkhir = (int) $ps->stok_akhir;
                    } else {
                        // Untuk rentang parsial (misal tgl 1 s/d 15), hitung dari stok_awal + mutasi pada rentang tanggal
                        $masuk = 0;
                        $keluar = 0;
                        if ($barang) {
                            $masuk = (int) BarangMasuk::where('barang_id', $barang->id)
                                ->where('sumber_masuk', '!=', BarangMasuk::SUMBER_STOK_AWAL)
                                ->whereBetween('tanggal_masuk', [$startDate->toDateString(), $endDate->toDateString()])
                                ->sum('jumlah_masuk');

                            $keluar = (int) BarangKeluarItem::where(function ($q) use ($barang, $nama) {
                                    $q->where('barang_id', $barang->id)
                                      ->orWhere('nama_barang', $barang->nama_barang)
                                      ->orWhere('nama_barang', $nama);
                                })
                                ->whereHas('barangKeluar', fn ($q) => $q->whereBetween('tanggal_keluar', [$startDate->toDateString(), $endDate->toDateString()]))
                                ->sum('jumlah');
                        }

                        // Jika ada transaksi aktual dalam rentang tanggal, pakai hasil hitungan rentang; jika tidak pakai stok_akhir periode
                        $stokAkhir = ($masuk > 0 || $keluar > 0)
                            ? ((int) $ps->stok_awal + $masuk - $keluar)
                            : (int) $ps->stok_akhir;
                    }
                } elseif ($barang) {
                    $stokAkhir = (int) $barang->jumlah;
                } else {
                    $stokAkhir = 0;
                }

                // Ambil ED 1 & ED 2
                $ed1 = $ps?->expired_1 ?: ($barang?->tanggal_expired ? $barang->tanggal_expired->format('n/Y') : ($prev?->expired_1 ?: null));
                $ed2 = $ps?->expired_2 ?: $prev?->expired_2;
                if (empty($ed2) && $barang) {
                    $batchLain = $barang->expired_batch_lain;
                    if (! empty($batchLain)) {
                        $ed2 = end($batchLain);
                    }
                }

                return [
                    'barang_id' => $barang?->id ?? $ps?->barang_id,
                    'perencanaan_stok_id' => $ps?->id,
                    'no_urut' => $noUrut,
                    'kategori' => $kategori,
                    'nama_barang' => $nama,
                    'rata_3_bulan' => $rata3,
                    'rata_1_bulan' => $rata1,
                    'stok_akhir' => $stokAkhir,
                    'ed_1' => $ed1,
                    'ed_2' => $ed2,
                ];
            };

            foreach ($perencanaanList as $ps) {
                $stdKey = strtolower(PerencanaanStok::standardizeProductName($ps->nama_barang));
                if (isset($seenKeys[$stdKey])) {
                    continue;
                }
                $seenKeys[$stdKey] = true;

                $barang = ($ps->barang_id ? $barangsById->get($ps->barang_id) : null) ?? $barangsByStdName->get($stdKey);
                $rowsToInsert[] = $buildRow($ps, $barang);
            }

            foreach ($allBarangs as $barang) {
                $stdKey = strtolower(PerencanaanStok::standardizeProductName($barang->nama_barang));
                if (isset($seenKeys[$stdKey])) {
                    continue;
                }
                $seenKeys[$stdKey] = true;

                $rowsToInsert[] = $buildRow(null, $barang);
            }

            // Urutkan sesuai urutan kategori spreadsheet, lalu no_urut / nama
            $orderMap = array_flip(self::getUrutanKategori());
            usort($rowsToInsert, function ($a, $b) use ($orderMap) {
                $ka = $orderMap[strtolower(trim((string) $a['kategori']))] ?? 999;
                $kb = $orderMap[strtolower(trim((string) $b['kategori']))] ?? 999;
                if ($ka !== $kb) {
                    return $ka <=> $kb;
                }

                return strcmp((string) $a['nama_barang'], (string) $b['nama_barang']);
            });

            // Simpan semua baris dengan penomoran urut rapi 1..N
            $noCounter = 1;
            $now = now();
            $insertPayload = [];
            $totalStokSistem = 0;

            foreach ($rowsToInsert as $row) {
                $totalStokSistem += (int) $row['stok_akhir'];
                $insertPayload[] = [
                    'stock_opname_id' => $opname->id,
                    'barang_id' => $row['barang_id'],
                    'perencanaan_stok_id' => $row['perencanaan_stok_id'],
                    'no_urut' => (string) $noCounter++,
                    'kategori' => $row['kategori'],
                    'nama_barang' => $row['nama_barang'],
                    'rata_3_bulan' => $row['rata_3_bulan'],
                    'rata_1_bulan' => $row['rata_1_bulan'],
                    'stok_akhir' => $row['stok_akhir'],
                    'ed_1' => $row['ed_1'],
                    'ed_2' => $row['ed_2'],
                    'stok_fisik' => null,
                    'selisih' => null,
                    'keterangan' => null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            foreach (array_chunk($insertPayload, 100) as $chunk) {
                StockOpnameItem::insert($chunk);
            }

            $opname->update([
                'total_produk' => count($insertPayload),
                'total_stok_sistem' => $totalStokSistem,
                'total_stok_fisik' => null,
            ]);

            return $opname;
        });
    }
}
