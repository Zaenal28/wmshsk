<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class MarketplaceOrder extends Model
{
    use HasFactory;

    protected $table = 'marketplace_orders';

    protected $fillable = [
        'tanggal',
        'nama_penerima',
        'kota',
        'alamat',
        'marketplace',
        'ekspedisi',
        'no_resi',
        'foto_resi',
        'foto_barang',
        'total_jumlah',
        'catatan',
        'pic',
        'nama_packer',
        'nama_penginput',
        'user_id',
    ];

    protected $appends = [
        'foto_resi_url',
        'foto_barang_url',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'total_jumlah' => 'integer',
        ];
    }

    public function items(): HasMany
    {
        return $this->hasMany(MarketplaceOrderItem::class, 'marketplace_order_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function getFotoResiUrlAttribute(): ?string
    {
        if (! $this->foto_resi) {
            return null;
        }

        return '/storage/' . ltrim($this->foto_resi, '/');
    }

    public function getFotoBarangUrlAttribute(): ?string
    {
        if (! $this->foto_barang) {
            return null;
        }

        return '/storage/' . ltrim($this->foto_barang, '/');
    }
}
