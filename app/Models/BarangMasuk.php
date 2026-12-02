<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BarangMasuk extends Model
{
    use HasFactory;

    public const SUMBER_PABRIK = 'Pabrik';
    public const SUMBER_CABANG = 'Cabang';
    public const SUMBER_STOK_AWAL = 'Stok Awal';

    protected $table = 'barang_masuks';

    protected $fillable = [
        'barang_id',
        'jumlah_masuk',
        'stok_sebelum',
        'stok_sesudah',
        'tanggal_masuk',
        'tanggal_expired',
        'sumber_masuk',
        'supplier',
        'keterangan',
        'pic',
        'user_id',
    ];

    protected function casts(): array
    {
        return [
            'jumlah_masuk' => 'integer',
            'stok_sebelum' => 'integer',
            'stok_sesudah' => 'integer',
            'tanggal_masuk' => 'date',
            'tanggal_expired' => 'date',
        ];
    }

    public function barang(): BelongsTo
    {
        return $this->belongsTo(Barang::class, 'barang_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Status Expired untuk batch barang masuk ini (mengikuti aturan yang sama dengan master Barang)
     */
    public function getStatusExpiredInfoAttribute(): array
    {
        if (! $this->tanggal_expired) {
            return [
                'label' => '-',
                'bg' => '#f3f4f6',
                'text' => '#374151',
                'border' => '#d1d5db',
            ];
        }

        $today = Carbon::now()->startOfDay();
        $expired = Carbon::parse($this->tanggal_expired)->startOfDay();

        if ($expired->lessThanOrEqualTo($today)) {
            return [
                'label' => 'Expired',
                'bg' => '#7f1d1d',
                'text' => '#ffffff',
                'border' => '#991b1b',
            ];
        }

        $diff = $today->diff($expired);
        $totalMonths = ($diff->y * 12) + $diff->m;

        if ($totalMonths >= 24) {
            return [
                'label' => 'Safe',
                'bg' => '#ecfdf5',
                'text' => '#059669',
                'border' => '#a7f3d0',
            ];
        }

        if ($totalMonths >= 12) {
            return [
                'label' => 'Warning',
                'bg' => '#fffbeb',
                'text' => '#d97706',
                'border' => '#fde68a',
            ];
        }

        return [
            'label' => 'Danger',
            'bg' => '#fef2f2',
            'text' => '#e11d48',
            'border' => '#fecdd3',
        ];
    }
}
