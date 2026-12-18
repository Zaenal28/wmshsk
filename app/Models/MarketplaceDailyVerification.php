<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MarketplaceDailyVerification extends Model
{
    use HasFactory;

    protected $table = 'marketplace_daily_verifications';

    protected $fillable = [
        'tanggal',
        'nama_packer',
        'nama_penginput',
        'foto_selfie',
        'waktu_verifikasi',
        'user_id',
    ];

    protected $appends = [
        'foto_selfie_url',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'waktu_verifikasi' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function getFotoSelfieUrlAttribute(): ?string
    {
        if (! $this->foto_selfie) {
            return null;
        }

        return '/storage/' . ltrim($this->foto_selfie, '/');
    }
}
