<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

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
}
