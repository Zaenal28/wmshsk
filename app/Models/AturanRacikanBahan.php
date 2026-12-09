<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AturanRacikanBahan extends Model
{
    use HasFactory;

    protected $table = 'aturan_racikan_bahans';

    protected $fillable = [
        'aturan_racikan_id',
        'bahan_barang_id',
        'nama_bahan',
        'jumlah_per_minimal',
        'satuan',
        'catatan',
    ];

    protected function casts(): array
    {
        return [
            'jumlah_per_minimal' => 'integer',
        ];
    }

    public function aturanRacikan(): BelongsTo
    {
        return $this->belongsTo(AturanRacikan::class, 'aturan_racikan_id');
    }

    public function bahanBarang(): BelongsTo
    {
        return $this->belongsTo(Barang::class, 'bahan_barang_id');
    }
}
