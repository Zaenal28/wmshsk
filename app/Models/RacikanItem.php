<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RacikanItem extends Model
{
    use HasFactory;

    protected $table = 'racikan_items';

    protected $fillable = [
        'racikan_id',
        'aturan_racikan_id',
        'barang_asal_id',
        'barang_hasil_id',
        'nama_barang',
        'minimal_racik',
        'kelipatan',
        'jumlah_racik',
        'satuan_hasil',
        'tanggal_expired_hasil',
    ];

    protected function casts(): array
    {
        return [
            'minimal_racik' => 'integer',
            'kelipatan' => 'integer',
            'jumlah_racik' => 'integer',
            'tanggal_expired_hasil' => 'date',
        ];
    }

    public function racikan(): BelongsTo
    {
        return $this->belongsTo(Racikan::class, 'racikan_id');
    }

    public function aturanRacikan(): BelongsTo
    {
        return $this->belongsTo(AturanRacikan::class, 'aturan_racikan_id');
    }

    public function barangAsal(): BelongsTo
    {
        return $this->belongsTo(Barang::class, 'barang_asal_id');
    }

    public function barangHasil(): BelongsTo
    {
        return $this->belongsTo(Barang::class, 'barang_hasil_id');
    }

    public function bahans(): HasMany
    {
        return $this->hasMany(RacikanBahan::class, 'racikan_item_id');
    }
}
