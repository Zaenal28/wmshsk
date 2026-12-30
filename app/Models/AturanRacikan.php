<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AturanRacikan extends Model
{
    use HasFactory;

    protected $table = 'aturan_racikans';

    protected $fillable = [
        'barang_id',
        'nama_produk',
        'minimal_racik',
        'satuan_hasil',
        'catatan',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'minimal_racik' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public static function getSatuanOptions(): array
    {
        return [
            'pcs' => 'pcs',
            'pot' => 'pot',
            'botol' => 'botol',
            'caps' => 'caps',
            'tube' => 'tube',
            'box' => 'box',
            'gram' => 'gram',
            'tetes' => 'tetes',
        ];
    }

    public function barang(): BelongsTo
    {
        return $this->belongsTo(Barang::class, 'barang_id');
    }

    public function bahans(): HasMany
    {
        return $this->hasMany(AturanRacikanBahan::class, 'aturan_racikan_id');
    }
}
