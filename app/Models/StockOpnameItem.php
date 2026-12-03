<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockOpnameItem extends Model
{
    use HasFactory;

    protected $table = 'stock_opname_items';

    protected $fillable = [
        'stock_opname_id',
        'barang_id',
        'perencanaan_stok_id',
        'no_urut',
        'kategori',
        'nama_barang',
        'rata_3_bulan',
        'rata_1_bulan',
        'stok_akhir',
        'ed_1',
        'ed_2',
        'stok_fisik',
        'selisih',
        'keterangan',
    ];

    protected function casts(): array
    {
        return [
            'rata_3_bulan' => 'integer',
            'rata_1_bulan' => 'integer',
            'stok_akhir' => 'integer',
            'stok_fisik' => 'integer',
            'selisih' => 'integer',
        ];
    }

    public function stockOpname(): BelongsTo
    {
        return $this->belongsTo(StockOpname::class, 'stock_opname_id');
    }

    public function barang(): BelongsTo
    {
        return $this->belongsTo(Barang::class, 'barang_id');
    }

    public function perencanaanStok(): BelongsTo
    {
        return $this->belongsTo(PerencanaanStok::class, 'perencanaan_stok_id');
    }
}
