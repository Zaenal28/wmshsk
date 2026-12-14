<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

class PermintaanBarang extends Model
{
    use HasFactory;

    protected $fillable = [
        'no_surat',
        'tanggal_permintaan',
        'cabang',
        'pic',
        'jumlah_barang',
        'status',
        'catatan',
        'user_id',
    ];

    protected $casts = [
        'tanggal_permintaan' => 'date',
        'jumlah_barang' => 'integer',
    ];

    public function items(): HasMany
    {
        return $this->hasMany(PermintaanBarangItem::class, 'permintaan_barang_id');
    }

    /**
     * Generate format No Surat: HSK/001/tanggal-bulan-tahun
     * Contoh: HSK/001/11-11-2026
     */
    public static function generateNoSurat(?string $tanggal = null): string
    {
        $date = $tanggal ? Carbon::parse($tanggal) : now();
        $dateFormatted = $date->format('d-m-Y'); // tanggal-bulan-tahun

        // Hitung total data permintaan untuk nomor urut
        $nextNumber = static::count() + 1;
        $padded = str_pad((string) $nextNumber, 3, '0', STR_PAD_LEFT);

        return "HSK/{$padded}/{$dateFormatted}";
    }

    /**
     * Daftar preset cabang pilihan:
     * Ruang Facial, Apotek Cianjur, Marketplace, Gudang Bandung, Gudang PWK
     */
    public static function getCabangList(): array
    {
        return [
            'Ruang Facial',
            'Apotek Cianjur',
            'Marketplace',
            'Gudang Bandung',
            'Gudang PWK',
        ];
    }

    /**
     * Kelompokkan item permintaan berdasarkan urutan kategori baku Stok Gudang Pusat
     * (kategori yang tidak diminta otomatis dilewati)
     */
    public function getItemsGroupedByKategoriAttribute(): Collection
    {
        $items = $this->relationLoaded('items')
            ? $this->items
            : $this->items()->with('barang')->get();

        $resolved = $items->map(function (PermintaanBarangItem $it) {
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
            ->sortBy(fn ($group, $kategori) => sprintf('%04d_%s', BarangKeluar::getKategoriRank($kategori), strtolower((string) $kategori)))
            ->map(fn ($group) => $group->sortBy(fn ($it) => PerencanaanStok::getSortKeyNama($it->nama_barang), SORT_NATURAL | SORT_FLAG_CASE)->values());
    }
}
