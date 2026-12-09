<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

class Racikan extends Model
{
    use HasFactory;

    protected $table = 'racikans';

    protected $fillable = [
        'kode_racik',
        'tanggal_racik',
        'barang_asal_id',
        'barang_hasil_id',
        'nama_barang',
        'total_produk',
        'jumlah_racik',
        'total_qty_racik',
        'tanggal_expired_hasil',
        'pic',
        'keterangan',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_racik' => 'date',
            'tanggal_expired_hasil' => 'date',
            'total_produk' => 'integer',
            'jumlah_racik' => 'integer',
            'total_qty_racik' => 'integer',
        ];
    }

    public function barangAsal(): BelongsTo
    {
        return $this->belongsTo(Barang::class, 'barang_asal_id');
    }

    public function barangHasil(): BelongsTo
    {
        return $this->belongsTo(Barang::class, 'barang_hasil_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(RacikanItem::class, 'racikan_id');
    }

    public function bahans(): HasMany
    {
        return $this->hasMany(RacikanBahan::class, 'racikan_id');
    }

    /**
     * Rekap gabungan total bahan keluar pada transaksi racikan ini (dikelompokkan berdasarkan nama bahan + satuan)
     */
    public function getRekapBahanAttribute(): Collection
    {
        $bahans = $this->relationLoaded('bahans')
            ? $this->bahans
            : $this->bahans()->with('bahanBarang')->get();

        return $bahans
            ->groupBy(fn (RacikanBahan $b) => strtolower(trim($b->nama_bahan)) . '|' . strtolower(trim((string) $b->satuan)))
            ->map(function (Collection $group) {
                /** @var RacikanBahan $first */
                $first = $group->first();
                /** @var RacikanBahan $last */
                $last = $group->last();

                return (object) [
                    'bahan_barang_id' => $first->bahan_barang_id,
                    'no_bahan' => $first->no_bahan,
                    'nama_bahan' => $first->nama_bahan,
                    'satuan' => $first->satuan,
                    'total_pakai' => (int) $group->sum('jumlah_pakai'),
                    'total_stok_utuh_dikurangi' => (int) $group->sum('stok_utuh_dikurangi'),
                    'sisa_eceran_sesudah' => $last->sisa_eceran_sesudah,
                    'catatan_list' => $group->pluck('catatan_penggunaan')->filter()->unique()->values()->all(),
                    'bahan_barang' => $first->relationLoaded('bahanBarang') ? $first->bahanBarang : null,
                ];
            })
            ->values();
    }
}
