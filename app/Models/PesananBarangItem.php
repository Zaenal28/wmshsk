<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PesananBarangItem extends Model
{
    use HasFactory;

    protected $table = 'pesanan_barang_items';

    protected $fillable = [
        'pesanan_barang_id',
        'perencanaan_stok_id',
        'barang_id',
        'nama_barang',
        'kategori',
        'rata_3_bulan',
        'rata_2_bulan',
        'rata_1_bulan',
        'stok_saat_pesan',
        'jumlah_pesan',
        'tanggal_pesan',
        'status',
        'keterangan',
    ];

    protected $casts = [
        'rata_3_bulan' => 'integer',
        'rata_2_bulan' => 'integer',
        'rata_1_bulan' => 'integer',
        'stok_saat_pesan' => 'integer',
        'tanggal_pesan' => 'date',
    ];

    public function pesananBarang(): BelongsTo
    {
        return $this->belongsTo(PesananBarang::class, 'pesanan_barang_id');
    }

    public function perencanaanStok(): BelongsTo
    {
        return $this->belongsTo(PerencanaanStok::class, 'perencanaan_stok_id');
    }

    public function barang(): BelongsTo
    {
        return $this->belongsTo(Barang::class, 'barang_id');
    }
}
