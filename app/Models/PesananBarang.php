<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

class PesananBarang extends Model
{
    use HasFactory;

    public const STATUS_MASIH_DIPESAN = 'Masih Dipesan';
    public const STATUS_SELESAI = 'Selesai';

    protected $table = 'pesanan_barangs';

    protected $fillable = [
        'no_pesanan',
        'tanggal_pesan',
        'periode_stok',
        'pic',
        'status',
        'catatan',
        'user_id',
    ];

    protected $casts = [
        'tanggal_pesan' => 'date',
    ];

    public function items(): HasMany
    {
        return $this->hasMany(PesananBarangItem::class, 'pesanan_barang_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Generate format No Pesanan unik: PO/001/02-12-2026
     */
    public static function generateNoPesanan(?string $tanggal = null): string
    {
        $date = $tanggal ? Carbon::parse($tanggal) : now();
        $dateFormatted = $date->format('d-m-Y');

        $nextNumber = (int) (static::max('id') ?? 0) + 1;
        do {
            $padded = str_pad((string) $nextNumber, 3, '0', STR_PAD_LEFT);
            $candidate = "PO/{$padded}/{$dateFormatted}";
            $exists = static::where('no_pesanan', $candidate)->exists();
            if ($exists) {
                $nextNumber++;
            }
        } while ($exists);

        return $candidate;
    }

    /**
     * Hitung ulang status transaksi berdasarkan status seluruh item di dalamnya.
     * Selesai hanya jika semua item berstatus 'Selesai'.
     */
    public function syncStatusFromItems(): void
    {
        $items = $this->items()->get();

        if ($items->isEmpty()) {
            $newStatus = self::STATUS_MASIH_DIPESAN;
        } else {
            $allDone = $items->every(fn ($item) => $item->status === self::STATUS_SELESAI);
            $newStatus = $allDone ? self::STATUS_SELESAI : self::STATUS_MASIH_DIPESAN;
        }

        if ($this->status !== $newStatus) {
            $this->update(['status' => $newStatus]);
        }
    }

    public function getPeriodeStokLabelAttribute(): string
    {
        if (! $this->periode_stok || ! str_contains($this->periode_stok, '-')) {
            return '-';
        }

        [$year, $month] = explode('-', $this->periode_stok);
        $namaBulan = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];

        return ($namaBulan[(int) $month] ?? $month) . ' ' . $year;
    }

    /**
     * Peta cepat master Barang Gudang Pusat berdasarkan id & nama terstandarisasi untuk lookup distributor
     */
    public static function buildDistributorLookup(): array
    {
        $barangs = Barang::query()
            ->where(function ($q) {
                $q->where('cabang', 'Gudang Pusat')
                    ->orWhereNull('cabang')
                    ->orWhere('cabang', '');
            })
            ->get(['id', 'nama_barang', 'supplier', 'no_kontak_distributor']);

        $byId = [];
        $byName = [];
        foreach ($barangs as $b) {
            $dist = trim((string) $b->supplier);
            if ($dist === '' || $dist === '-') {
                $dist = 'Tanpa Distributor';
            }
            $info = [
                'distributor' => $dist,
                'kontak' => trim((string) ($b->no_kontak_distributor ?? '')) ?: null,
            ];
            $byId[$b->id] = $info;
            $stdKey = strtolower(PerencanaanStok::standardizeProductName((string) $b->nama_barang));
            if (! isset($byName[$stdKey]) || $byName[$stdKey]['distributor'] === 'Tanpa Distributor') {
                $byName[$stdKey] = $info;
            }
        }

        return ['by_id' => $byId, 'by_name' => $byName];
    }

    public static function resolveDistributorInfo(?int $barangId, string $namaBarang, ?array $lookup = null): array
    {
        $lookup ??= static::buildDistributorLookup();

        if ($barangId && isset($lookup['by_id'][$barangId])) {
            return $lookup['by_id'][$barangId];
        }

        $stdKey = strtolower(PerencanaanStok::standardizeProductName($namaBarang));
        if (isset($lookup['by_name'][$stdKey])) {
            return $lookup['by_name'][$stdKey];
        }

        return ['distributor' => 'Tanpa Distributor', 'kontak' => null];
    }

    public static function getDistributorSortKey(?string $distributor): string
    {
        $clean = trim((string) $distributor);
        if ($clean === '' || $clean === '-' || strcasecmp($clean, 'Tanpa Distributor') === 0) {
            return 'zzzz_tanpa_distributor';
        }

        return '0_' . strtolower($clean);
    }

    /**
     * Urutkan array item pesanan berdasarkan Distributor A-Z (Tanpa Distributor di bawah), lalu nama produk A-Z
     */
    public static function sortItemsByDistributor(array $items): array
    {
        usort($items, function (array $a, array $b) {
            $da = static::getDistributorSortKey($a['distributor'] ?? '');
            $db = static::getDistributorSortKey($b['distributor'] ?? '');
            $dcmp = strcmp($da, $db);
            if ($dcmp !== 0) {
                return $dcmp;
            }

            return strnatcasecmp(
                PerencanaanStok::getSortKeyNama($a['nama_barang'] ?? ''),
                PerencanaanStok::getSortKeyNama($b['nama_barang'] ?? '')
            );
        });

        return array_values($items);
    }

    /**
     * Kelompokkan item pesanan berdasarkan Distributor terurut A-Z (untuk cetak PDF Surat Pesanan Barang)
     */
    public function getItemsGroupedByDistributorAttribute(): Collection
    {
        $items = $this->relationLoaded('items')
            ? $this->items
            : $this->items()->with('barang')->get();

        $lookup = static::buildDistributorLookup();

        $resolved = $items->map(function (PesananBarangItem $it) use ($lookup) {
            $info = static::resolveDistributorInfo(
                $it->barang_id ? (int) $it->barang_id : null,
                (string) $it->nama_barang,
                $lookup
            );

            $it->resolved_distributor = $info['distributor'];
            $it->resolved_kontak = $info['kontak'];

            return $it;
        });

        return $resolved
            ->groupBy('resolved_distributor')
            ->sortBy(fn ($group, $dist) => static::getDistributorSortKey($dist))
            ->map(function (Collection $group, string $dist) {
                $sortedItems = $group
                    ->sortBy(fn ($it) => PerencanaanStok::getSortKeyNama($it->nama_barang), SORT_NATURAL | SORT_FLAG_CASE)
                    ->values();
                $kontak = $sortedItems->pluck('resolved_kontak')->filter()->first();

                return (object) [
                    'distributor' => $dist,
                    'kontak' => $kontak,
                    'items' => $sortedItems,
                ];
            })
            ->values();
    }
}
