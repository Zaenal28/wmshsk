<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

class Barang extends Model
{
    use HasFactory;

    protected $table = 'barangs';

    protected $fillable = [
        'no',
        'supplier',
        'no_kontak_distributor',
        'nama_barang',
        'status_racikan',
        'jumlah',
        'tanggal_masuk',
        'tanggal_expired',
        'kategori',
        'alokasi_penyimpanan',
        'satuan',
        'isi_per_kemasan',
        'satuan_eceran',
        'sisa_eceran',
        'harga_barang',
        'cabang',
        'user_id',
    ];

    protected $appends = [
        'masa_berlaku',
        'status_expired_info',
    ];

    protected function casts(): array
    {
        return [
            'jumlah' => 'integer',
            'isi_per_kemasan' => 'integer',
            'sisa_eceran' => 'integer',
            'tanggal_masuk' => 'date',
            'tanggal_expired' => 'date',
            'harga_barang' => 'decimal:2',
        ];
    }

    /**
     * Cek apakah satuan pemakaian ini merupakan satuan eceran (mis. tetes / gram) dari kemasan utuh (mis. botol / pot)
     */
    public function isSatuanEceran(string $satuanPakai): bool
    {
        return (int) $this->isi_per_kemasan > 0
            && ! empty($this->satuan_eceran)
            && strcasecmp(trim($satuanPakai), trim((string) $this->satuan_eceran)) === 0;
    }

    /**
     * Simulasi / eksekusi pemakaian bahan racikan (mendukung pelacakan sisa botol terbuka untuk tetes / gram).
     * Mengembalikan array detail: ['cukup', 'stok_utuh_dikurangi', 'sisa_sebelum', 'sisa_sesudah', 'catatan', 'error']
     */
    public function hitungPemakaianBahan(int $qtyPakai, string $satuanPakai): array
    {
        $satuanUtuh = $this->satuan ?: 'pcs';

        if ($this->isSatuanEceran($satuanPakai)) {
            $isi = (int) $this->isi_per_kemasan;
            $sisaSebelum = max(0, (int) $this->sisa_eceran);
            $satuanEcer = $this->satuan_eceran;

            if ($sisaSebelum >= $qtyPakai) {
                $botolDibuka = 0;
                $sisaSesudah = $sisaSebelum - $qtyPakai;
                $catatan = $sisaSesudah > 0
                    ? "Pakai sisa {$satuanUtuh} terbuka (sisa {$sisaSesudah}/{$isi} {$satuanEcer})"
                    : "Habiskan sisa {$satuanUtuh} terbuka (sisa 0/{$isi} {$satuanEcer})";
            } else {
                $kekurangan = $qtyPakai - $sisaSebelum;
                $botolDibuka = (int) ceil($kekurangan / $isi);
                $sisaSesudah = ($botolDibuka * $isi) - $kekurangan;

                if ((int) $this->jumlah < $botolDibuka) {
                    return [
                        'cukup' => false,
                        'stok_utuh_dikurangi' => $botolDibuka,
                        'sisa_sebelum' => $sisaSebelum,
                        'sisa_sesudah' => $sisaSesudah,
                        'catatan' => '',
                        'error' => "Stok '{$this->nama_barang}' tidak mencukupi (butuh buka {$botolDibuka} {$satuanUtuh}, tersedia {$this->jumlah} {$satuanUtuh} + sisa {$sisaSebelum} {$satuanEcer}).",
                    ];
                }

                $catatan = $sisaSesudah > 0
                    ? "Buka {$botolDibuka} {$satuanUtuh} (sisa {$sisaSesudah}/{$isi} {$satuanEcer})"
                    : "Buka {$botolDibuka} {$satuanUtuh} (habis pas)";
            }

            return [
                'cukup' => true,
                'is_eceran' => true,
                'stok_utuh_dikurangi' => $botolDibuka,
                'sisa_sebelum' => $sisaSebelum,
                'sisa_sesudah' => $sisaSesudah,
                'catatan' => $catatan,
                'error' => null,
            ];
        }

        // Bahan satuan utuh (tube, botol, caps, pot)
        if ((int) $this->jumlah < $qtyPakai) {
            return [
                'cukup' => false,
                'is_eceran' => false,
                'stok_utuh_dikurangi' => $qtyPakai,
                'sisa_sebelum' => null,
                'sisa_sesudah' => null,
                'catatan' => '',
                'error' => "Stok bahan '{$this->nama_barang}' tidak mencukupi (butuh {$qtyPakai} {$satuanPakai}, tersedia {$this->jumlah} {$satuanUtuh}).",
            ];
        }

        return [
            'cukup' => true,
            'is_eceran' => false,
            'stok_utuh_dikurangi' => $qtyPakai,
            'sisa_sebelum' => null,
            'sisa_sesudah' => null,
            'catatan' => "-{$qtyPakai} {$satuanPakai}",
            'error' => null,
        ];
    }

    /**
     * Terapkan pemakaian bahan ke database (panggil di dalam DB::transaction dengan lockForUpdate)
     */
    public function terapkanPemakaianBahan(int $qtyPakai, string $satuanPakai): array
    {
        $hasil = $this->hitungPemakaianBahan($qtyPakai, $satuanPakai);
        if (! $hasil['cukup']) {
            throw new \RuntimeException($hasil['error']);
        }

        $update = [];
        if ($hasil['stok_utuh_dikurangi'] > 0) {
            $update['jumlah'] = max(0, (int) $this->jumlah - $hasil['stok_utuh_dikurangi']);
        }
        if ($hasil['is_eceran']) {
            $update['sisa_eceran'] = $hasil['sisa_sesudah'];
        }
        if (! empty($update)) {
            $this->update($update);
        }

        return $hasil;
    }

    /**
     * Rollback / kembalikan pemakaian bahan saat transaksi racikan dibatalkan
     */
    public function kembalikanPemakaianBahan(int $qtyPakai, string $satuanPakai, int $stokUtuhDikurangi = 0): void
    {
        if ($this->isSatuanEceran($satuanPakai)) {
            $isi = (int) $this->isi_per_kemasan;
            $totalEceran = ((int) $this->jumlah * $isi) + max(0, (int) $this->sisa_eceran) + $qtyPakai;
            $this->update([
                'jumlah' => intdiv($totalEceran, $isi),
                'sisa_eceran' => $totalEceran % $isi,
            ]);
            return;
        }

        $kembali = $stokUtuhDikurangi > 0 ? $stokUtuhDikurangi : $qtyPakai;
        $this->increment('jumlah', $kembali);
    }

    public function getInfoSisaEceranAttribute(): ?string
    {
        if ((int) $this->isi_per_kemasan > 0 && ! empty($this->satuan_eceran) && (int) $this->sisa_eceran > 0) {
            return "Sisa terbuka: {$this->sisa_eceran}/{$this->isi_per_kemasan} {$this->satuan_eceran}";
        }

        return null;
    }

    public function barangKeluarItems(): HasMany
    {
        return $this->hasMany(BarangKeluarItem::class, 'barang_id');
    }

    public function barangMasuks(): HasMany
    {
        return $this->hasMany(BarangMasuk::class, 'barang_id');
    }

    /**
     * Catat barang masuk baru (batch/expired baru pada produk & rak yang sama):
     * - Menambahkan jumlah stok otomatis di master barang
     * - Menyimpan riwayat barang masuk beserta tanggal masuk & tanggal expired batch baru
     * - Jika belum ada riwayat sebelumnya dan stok awal > 0, otomatis mencatat batch sebelumnya agar riwayat lengkap
     * - Sinkron otomatis ke Stok Gudang Pusat (masuk_pabrik / masuk_cabang & expired_2)
     */
    public function catatBarangMasuk(array $payload): BarangMasuk
    {
        return DB::transaction(function () use ($payload) {
            $jumlahMasuk = (int) ($payload['jumlah_masuk'] ?? 0);
            $tanggalMasuk = Carbon::parse($payload['tanggal_masuk'] ?? now())->toDateString();
            $tanggalExpiredBaru = ! empty($payload['tanggal_expired'])
                ? Carbon::parse($payload['tanggal_expired'])->toDateString()
                : null;
            $sumberMasuk = in_array($payload['sumber_masuk'] ?? '', [BarangMasuk::SUMBER_PABRIK, BarangMasuk::SUMBER_CABANG], true)
                ? $payload['sumber_masuk']
                : BarangMasuk::SUMBER_PABRIK;
            $supplier = trim((string) ($payload['supplier'] ?? '')) ?: ($this->supplier ?: $sumberMasuk);
            $keterangan = trim((string) ($payload['keterangan'] ?? '')) ?: null;
            $pic = trim((string) ($payload['pic'] ?? '')) ?: (auth()->user()?->name ?? 'Admin Gudang');
            $userId = $payload['user_id'] ?? auth()->id();

            $stokSebelum = (int) $this->jumlah;

            // Jika barang belum pernah punya catatan riwayat masuk tapi sudah punya stok sebelumnya,
            // simpan batch sebelumnya sebagai riwayat awal agar jejak expired lama tidak hilang.
            if ($stokSebelum > 0 && ! $this->barangMasuks()->exists()) {
                BarangMasuk::create([
                    'barang_id' => $this->id,
                    'jumlah_masuk' => $stokSebelum,
                    'stok_sebelum' => 0,
                    'stok_sesudah' => $stokSebelum,
                    'tanggal_masuk' => $this->tanggal_masuk ? $this->tanggal_masuk->toDateString() : $tanggalMasuk,
                    'tanggal_expired' => $this->tanggal_expired ? $this->tanggal_expired->toDateString() : null,
                    'sumber_masuk' => BarangMasuk::SUMBER_STOK_AWAL,
                    'supplier' => $this->supplier ?: '-',
                    'keterangan' => 'Stok batch sebelumnya di rak (' . ($this->alokasi_penyimpanan ?: 'Gudang Pusat') . ')',
                    'pic' => 'Sistem',
                    'user_id' => $userId,
                ]);
            }

            $stokSesudah = $stokSebelum + $jumlahMasuk;

            // Simpan riwayat barang masuk baru
            $masuk = BarangMasuk::create([
                'barang_id' => $this->id,
                'jumlah_masuk' => $jumlahMasuk,
                'stok_sebelum' => $stokSebelum,
                'stok_sesudah' => $stokSesudah,
                'tanggal_masuk' => $tanggalMasuk,
                'tanggal_expired' => $tanggalExpiredBaru,
                'sumber_masuk' => $sumberMasuk,
                'supplier' => $supplier,
                'keterangan' => $keterangan,
                'pic' => $pic,
                'user_id' => $userId,
            ]);

            // Tentukan tanggal expired utama di master (prinsip FEFO: pertahankan expired terdekat yang belum lewat)
            $oldExpired = $this->tanggal_expired ? $this->tanggal_expired->copy()->startOfDay() : null;
            $newExpiredCarbon = $tanggalExpiredBaru ? Carbon::parse($tanggalExpiredBaru)->startOfDay() : null;

            $expiredUtama = $this->tanggal_expired;
            if (! $oldExpired && $newExpiredCarbon) {
                $expiredUtama = $newExpiredCarbon->toDateString();
            } elseif ($oldExpired && $newExpiredCarbon) {
                // Jika stok lama sebelumnya 0 atau expired lama sudah lewat, gunakan expired baru sebagai acuan utama
                if ($stokSebelum <= 0 || $oldExpired->lessThanOrEqualTo(now()->startOfDay())) {
                    $expiredUtama = $newExpiredCarbon->toDateString();
                } elseif ($newExpiredCarbon->lessThan($oldExpired)) {
                    $expiredUtama = $newExpiredCarbon->toDateString();
                }
            }

            $this->update([
                'jumlah' => $stokSesudah,
                'tanggal_masuk' => $tanggalMasuk,
                'tanggal_expired' => $expiredUtama,
            ]);

            // Sinkronkan mutasi masuk & expired_2 ke PerencanaanStok periode bulan tanggal_masuk
            $periode = Carbon::parse($tanggalMasuk)->format('Y-m');
            $startOfMonth = Carbon::parse($tanggalMasuk)->startOfMonth()->toDateString();
            $endOfMonth = Carbon::parse($tanggalMasuk)->endOfMonth()->toDateString();
            $standardName = PerencanaanStok::standardizeProductName($this->nama_barang);

            $perencanaan = PerencanaanStok::where('periode', $periode)
                ->where('tipe_periode', 'bulanan')
                ->where(function ($q) use ($standardName) {
                    $q->where('barang_id', $this->id)
                      ->orWhere('nama_barang', $this->nama_barang)
                      ->orWhere('nama_barang', $standardName);
                })
                ->first();

            if ($perencanaan) {
                $totalMasukPabrik = (int) BarangMasuk::where('barang_id', $this->id)
                    ->whereBetween('tanggal_masuk', [$startOfMonth, $endOfMonth])
                    ->where('sumber_masuk', BarangMasuk::SUMBER_PABRIK)
                    ->sum('jumlah_masuk');

                $totalMasukCabang = (int) BarangMasuk::where('barang_id', $this->id)
                    ->whereBetween('tanggal_masuk', [$startOfMonth, $endOfMonth])
                    ->where('sumber_masuk', BarangMasuk::SUMBER_CABANG)
                    ->sum('jumlah_masuk');

                $newStokAkhir = ((int) $perencanaan->stok_awal + $totalMasukPabrik + $totalMasukCabang)
                    - (int) $perencanaan->total_keluar
                    - (int) $perencanaan->retur_pabrik;

                $updateData = [
                    'barang_id' => $this->id,
                    'masuk_pabrik' => $totalMasukPabrik,
                    'masuk_cabang' => $totalMasukCabang,
                    'stok_akhir' => $newStokAkhir,
                ];

                // Update status_pesan otomatis jika tidak dikunci manual
                if (! $perencanaan->is_manual_pesan && $perencanaan->status_pesan !== 'Discontinue') {
                    $updateData['status_pesan'] = $perencanaan->hitungStatusPesanOtomatis($newStokAkhir);
                }

                // Update expired_2 di Stok Gudang Pusat jika batch baru memiliki expired berbeda dari expired_1
                if ($newExpiredCarbon) {
                    $expFormatted = $newExpiredCarbon->format('n/Y');
                    if (empty($perencanaan->expired_1)) {
                        $updateData['expired_1'] = $expFormatted;
                    } elseif ($perencanaan->expired_1 !== $expFormatted) {
                        $updateData['expired_2'] = $expFormatted;
                    }
                }

                $perencanaan->update($updateData);
            }

            // Sinkronkan stok_akhir, stok_belum_racik, stok_sudah_racik, dan status_pesan otomatis dari Kelola Barang Gudang Pusat
            if ($this->isGudangPusat()) {
                PerencanaanStok::syncStokFromKelolaBarang($standardName);
            }

            // Juga perbarui expired_2 pada periode mendatang jika expired baru berbeda dari expired_1
            if ($newExpiredCarbon) {
                $expFormatted = $newExpiredCarbon->format('n/Y');
                PerencanaanStok::where('barang_id', $this->id)
                    ->where('periode', '>', $periode)
                    ->where(function ($q) use ($expFormatted) {
                        $q->whereNull('expired_1')
                          ->orWhere('expired_1', '!=', $expFormatted);
                    })
                    ->update(['expired_2' => $expFormatted]);
            }

            return $masuk;
        });
    }

    /**
     * Ambil daftar tanggal expired unik dari riwayat barang masuk yang berbeda dari tanggal_expired utama
     * (untuk menampilkan info multi-batch pada 1 rak yang sama)
     */
    public function getExpiredBatchLainAttribute(): array
    {
        $utamaStr = $this->tanggal_expired ? $this->tanggal_expired->format('n/Y') : null;

        $masuks = $this->relationLoaded('barangMasuks')
            ? $this->barangMasuks
            : $this->barangMasuks()->orderBy('tanggal_expired', 'asc')->get();

        return $masuks
            ->filter(fn ($m) => ! empty($m->tanggal_expired))
            ->map(fn ($m) => $m->tanggal_expired->format('n/Y'))
            ->unique()
            ->filter(fn ($exp) => $exp !== $utamaStr)
            ->values()
            ->all();
    }

    public static function getStatusRacikanOptions(): array
    {
        return [
            'Non Racikan' => 'Non Racikan (Barang Biasa Siap Kirim)',
            'Sudah Diracik' => 'Sudah Diracik (Barang Racikan Siap Kirim)',
            'Belum Diracik' => 'Belum Diracik (Barang Dasar / Base)',
            'Bahan Racik' => 'Bahan Racik (Bahan Campuran Meracik)',
        ];
    }

    public function getStatusRacikanBadgeAttribute(): array
    {
        return match ($this->status_racikan) {
            'Sudah Diracik' => [
                'label' => 'Sudah Diracik',
                'bg' => '#dbeafe',
                'text' => '#1d4ed8',
                'border' => '#93c5fd',
            ],
            'Belum Diracik' => [
                'label' => 'Belum Diracik',
                'bg' => '#fef3c7',
                'text' => '#b45309',
                'border' => '#fcd34d',
            ],
            'Bahan Racik' => [
                'label' => 'Bahan Racik',
                'bg' => '#f3e8ff',
                'text' => '#7e22ce',
                'border' => '#d8b4fe',
            ],
            default => [
                'label' => 'Non Racikan',
                'bg' => '#f1f5f9',
                'text' => '#475569',
                'border' => '#cbd5e1',
            ],
        };
    }

    public function isGudangPusat(): bool
    {
        $cabang = trim((string) $this->cabang);

        return $cabang === '' || strcasecmp($cabang, 'Gudang Pusat') === 0;
    }

    protected static function booted(): void
    {
        // Otomatis sinkronkan ke Perencanaan Stok saat barang baru Gudang Pusat ditambahkan
        static::created(function (Barang $barang) {
            if (! $barang->isGudangPusat()) {
                return;
            }

            $standardName = PerencanaanStok::standardizeProductName($barang->nama_barang);
            $standardKategori = PerencanaanStok::standardizeKategori($barang->kategori, 'Lain-lain');
            $currentPeriode = date('Y-m');

            // Ambil periode berjalan dan periode mendatang yang ada di database
            $periodes = PerencanaanStok::select('periode')
                ->where('periode', '>=', $currentPeriode)
                ->distinct()
                ->pluck('periode');

            if ($periodes->isEmpty()) {
                $periodes = collect([$currentPeriode]);
            }

            foreach ($periodes as $p) {
                PerencanaanStok::firstOrCreate(
                    [
                        'periode' => $p,
                        'tipe_periode' => 'bulanan',
                        'nama_barang' => $standardName,
                    ],
                    [
                        'barang_id' => $barang->id,
                        'no_urut' => (string) $barang->no,
                        'kategori' => $standardKategori,
                        'stok_awal' => (int) $barang->jumlah,
                        'stok_akhir' => (int) $barang->jumlah,
                        'expired_1' => $barang->tanggal_expired ? Carbon::parse($barang->tanggal_expired)->format('n/Y') : null,
                        'status_pesan' => 'Tidak',
                        'tanggal_mulai' => Carbon::parse($p . '-01')->startOfMonth()->toDateString(),
                        'tanggal_selesai' => Carbon::parse($p . '-01')->endOfMonth()->toDateString(),
                    ]
                );
            }

            // Hitung ulang total stok (termasuk Belum Diracik + Sudah Diracik) & status_pesan otomatis
            PerencanaanStok::syncStokFromKelolaBarang($standardName);
        });

        // Otomatis perbarui Perencanaan Stok saat barang Gudang Pusat diedit di Kelola Barang
        static::updated(function (Barang $barang) {
            if (! $barang->isGudangPusat()) {
                return;
            }

            $oldName = $barang->getOriginal('nama_barang');
            $standardOldName = $oldName ? PerencanaanStok::standardizeProductName($oldName) : null;
            $standardNewName = PerencanaanStok::standardizeProductName($barang->nama_barang);
            $standardKategori = PerencanaanStok::standardizeKategori($barang->kategori, 'Lain-lain');

            // Perbarui metadata (nama, kategori, no_urut) jika berubah
            if ($barang->wasChanged(['nama_barang', 'kategori', 'no'])) {
                $query = PerencanaanStok::where('barang_id', $barang->id);
                if ($standardOldName) {
                    $query->orWhere('nama_barang', $oldName)
                          ->orWhere('nama_barang', $standardOldName);
                }

                $query->update([
                    'nama_barang' => $standardNewName,
                    'kategori' => $standardKategori,
                    'no_urut' => (string) $barang->no,
                ]);
            }

            // Jika tanggal expired diubah, perbarui expired_1 di periode berjalan & masa depan
            if ($barang->wasChanged('tanggal_expired') && $barang->tanggal_expired) {
                $formattedExp = Carbon::parse($barang->tanggal_expired)->format('n/Y');
                PerencanaanStok::where(function ($q) use ($barang, $standardNewName) {
                    $q->where('barang_id', $barang->id)
                      ->orWhere('nama_barang', $standardNewName);
                })
                    ->where('periode', '>=', date('Y-m'))
                    ->update(['expired_1' => $formattedExp]);
            }

            // Pastikan stok_akhir, stok_belum_racik, stok_sudah_racik, dan status_pesan selalu sinkron dengan Kelola Barang
            PerencanaanStok::syncStokFromKelolaBarang($standardNewName);
            if ($standardOldName && strcasecmp($standardOldName, $standardNewName) !== 0) {
                PerencanaanStok::syncStokFromKelolaBarang($standardOldName);
            }
        });

        // Hapus dari periode aktif & masa depan jika benar-benar tidak ada lagi baris lain dengan nama sama di Gudang Pusat
        static::deleted(function (Barang $barang) {
            if (! $barang->isGudangPusat()) {
                return;
            }

            $standardName = PerencanaanStok::standardizeProductName($barang->nama_barang);

            $sibling = static::where('id', '!=', $barang->id)
                ->where(function ($q) {
                    $q->where('cabang', 'Gudang Pusat')
                        ->orWhereNull('cabang')
                        ->orWhere('cabang', '');
                })
                ->where(function ($q) use ($barang, $standardName) {
                    $q->where('nama_barang', $barang->nama_barang)
                        ->orWhere('nama_barang', $standardName);
                })
                ->first();

            if ($sibling) {
                PerencanaanStok::where('barang_id', $barang->id)
                    ->where('periode', '>=', date('Y-m'))
                    ->update(['barang_id' => $sibling->id]);

                PerencanaanStok::syncStokFromKelolaBarang($standardName);
                return;
            }

            PerencanaanStok::where(function ($q) use ($barang, $standardName) {
                $q->where('barang_id', $barang->id)
                  ->orWhere('nama_barang', $barang->nama_barang)
                  ->orWhere('nama_barang', $standardName);
            })
            ->where('periode', '>=', date('Y-m'))
            ->delete();
        });
    }

    /**
     * Daftar kategori default beserta kategori baru yang pernah diketik/ditambahkan ke database
     */
    public static function getKategoriOptions(): array
    {
        $orderedDefaults = [
            'Pembersih' => 'Pembersih',
            'Sabun' => 'Sabun',
            'Sunblock' => 'Sunblock',
            'Pelembab' => 'Pelembab',
            'Serum' => 'Serum',
            'Cream Malam' => 'Cream Malam',
            'Toner' => 'Toner',
            'Masker' => 'Masker',
            'Bedak' => 'Bedak',
            'Lainnya' => 'Lainnya',
            'Obat' => 'Obat',
            'VIT' => 'VIT',
            'Treatment Equiment' => 'Treatment Equiment',
            'Kebutuhan treatment' => 'Kebutuhan treatment',
            'KOREAN LUX' => 'KOREAN LUX',
            'Bahan Racik' => 'Bahan Racik',
            'bahan racik D10/ Penggnti LGNC' => 'bahan racik D10/ Penggnti LGNC',
            'SMO' => 'SMO',
            'DEEPORE' => 'DEEPORE',
            'Injeksi + dokter' => 'Injeksi + dokter',
        ];

        // Ambil kategori dari master barang
        $fromBarangs = static::query()
            ->whereNotNull('kategori')
            ->where('kategori', '!=', '')
            ->distinct()
            ->pluck('kategori', 'kategori')
            ->toArray();

        // Ambil kategori dari perencanaan stok agar selalu sinkron 100%
        $fromPerencanaan = PerencanaanStok::query()
            ->whereNotNull('kategori')
            ->where('kategori', '!=', '')
            ->distinct()
            ->pluck('kategori', 'kategori')
            ->toArray();

        $fromSession = session('custom_kategori_barang', []);

        // Gabungkan seluruh kategori unik & pastikan LGNC selalu distandarkan menjadi Cream Malam
        $all = array_merge($orderedDefaults, $fromBarangs, $fromPerencanaan, $fromSession);
        foreach (array_keys($all) as $k) {
            if (strcasecmp(trim((string) $k), 'LGNC') === 0) {
                unset($all[$k]);
            }
        }

        return $all;
    }

    /**
     * Daftar Alokasi Penyimpanan default beserta lokasi baru yang pernah ditambahkan
     */
    public static function getAlokasiPenyimpananOptions(): array
    {
        $defaults = [
            'Gudang Pusat Lt1' => 'Gudang Pusat Lt1',
            'Gudang Lt 3' => 'Gudang Lt 3',
            'Gudang Kalimaya' => 'Gudang Kalimaya',
        ];

        $customFromDb = static::query()
            ->whereNotNull('alokasi_penyimpanan')
            ->where('alokasi_penyimpanan', '!=', '')
            ->distinct()
            ->pluck('alokasi_penyimpanan', 'alokasi_penyimpanan')
            ->toArray();

        $customInSession = session('custom_alokasi_penyimpanan', []);

        return array_merge($defaults, $customFromDb, $customInSession);
    }

    /**
     * Hitung masa berlaku (selisih dari Tanggal Masuk atau Hari Ini ke Tanggal Expired)
     * Format contoh: "1 tahun, 1 bulan, 7 hari"
     */
    public function getMasaBerlakuAttribute(): string
    {
        if (! $this->tanggal_expired || ! $this->tanggal_masuk) {
            return '-';
        }

        $start = Carbon::parse($this->tanggal_masuk)->startOfDay();
        $end = Carbon::parse($this->tanggal_expired)->startOfDay();

        if ($end->lessThanOrEqualTo($start)) {
            return '0 hari (Expired)';
        }

        $diff = $start->diff($end);

        $parts = [];
        if ($diff->y > 0) {
            $parts[] = $diff->y . ' tahun';
        }
        if ($diff->m > 0) {
            $parts[] = $diff->m . ' bulan';
        }
        if ($diff->d > 0 || empty($parts)) {
            $parts[] = $diff->d . ' hari';
        }

        return implode(', ', $parts);
    }

    /**
     * Ketentuan Status Expired:
     * - Safe: >= 2 Tahun (>= 24 bulan)
     * - Warning: Menuju 1 Tahun (12 bulan s/d < 24 bulan)
     * - Danger: Beberapa Bulan Lagi (< 12 bulan dan belum melewati tanggal expired)
     * - Expired: Melebihi Tgl Expired (sudah melewati tanggal expired)
     */
    public function getStatusExpiredInfoAttribute(): array
    {
        if (! $this->tanggal_expired || ! $this->tanggal_masuk) {
            return [
                'label' => '-',
                'description' => '-',
                'bg' => '#f3f4f6',
                'text' => '#374151',
                'border' => '#d1d5db',
                'dot' => '#9ca3af',
                'class' => 'bg-slate-100 text-slate-700 border border-slate-300',
            ];
        }

        $acuan = Carbon::parse($this->tanggal_masuk)->startOfDay();
        $today = Carbon::now()->startOfDay();
        // Gunakan acuan tanggal saat ini terhadap tanggal expired
        $baseDate = $today->greaterThan($acuan) ? $today : $acuan;
        $expired = Carbon::parse($this->tanggal_expired)->startOfDay();

        if ($expired->lessThanOrEqualTo($baseDate)) {
            return [
                'label' => 'Expired',
                'description' => 'Expired (Melebihi Tgl Expired)',
                'bg' => '#7f1d1d',
                'text' => '#ffffff',
                'border' => '#991b1b',
                'dot' => '#fca5a5',
                'class' => 'bg-[#7f1d1d] text-white border border-[#991b1b]',
            ];
        }

        $totalMonths = ($baseDate->diff($expired)->y * 12) + $baseDate->diff($expired)->m;

        if ($totalMonths >= 24) {
            return [
                'label' => 'Safe',
                'description' => 'Safe (≥ 2 Tahun)',
                'bg' => '#ecfdf5',
                'text' => '#059669',
                'border' => '#a7f3d0',
                'dot' => '#10b981',
                'class' => 'bg-[#ecfdf5] text-[#059669] border border-[#a7f3d0]',
            ];
        }

        if ($totalMonths >= 12) {
            return [
                'label' => 'Warning',
                'description' => 'Warning (Menuju 1 Tahun)',
                'bg' => '#fffbeb',
                'text' => '#d97706',
                'border' => '#fde68a',
                'dot' => '#f59e0b',
                'class' => 'bg-[#fffbeb] text-[#d97706] border border-[#fde68a]',
            ];
        }

        return [
            'label' => 'Danger',
            'description' => 'Danger (Beberapa Bulan Lagi)',
            'bg' => '#fef2f2',
            'text' => '#e11d48',
            'border' => '#fecdd3',
            'dot' => '#f43f5e',
            'class' => 'bg-[#fef2f2] text-[#e11d48] border border-[#fecdd3]',
        ];
    }
}
