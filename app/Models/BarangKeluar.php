<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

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
     * Sinkronkan langsung mutasi pengeluaran (termasuk IBU, AP, RF, MP, PWK, BDG, RACIK, Retur Pabrik)
     * ke tabel PerencanaanStok (Stok Gudang Pusat) untuk periode bulan tanggal_keluar.
     *
     * @param string|null $tanggalKeluar
     * @param array<int, array{barang_id?: int|null, nama_barang?: string|null}> $itemRefs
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

        $processed = [];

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
            if (isset($processed[$dedupKey])) {
                continue;
            }
            $processed[$dedupKey] = true;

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
            $keluarRacik = $baseItemQuery('%racik%');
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
                $updateData['status_pesan'] = ($stokAkhir < (int) $perencanaan->rata_1_bulan) ? 'Pesan' : 'Tidak';
            }

            $perencanaan->update($updateData);
        }
    }
}
