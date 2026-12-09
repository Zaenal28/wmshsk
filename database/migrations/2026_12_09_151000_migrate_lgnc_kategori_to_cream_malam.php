<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $tables = [
            'perencanaan_stoks',
            'barangs',
            'barang_keluar_items',
            'permintaan_barang_items',
            'stock_opname_items',
        ];

        foreach ($tables as $table) {
            if (Schema::hasTable($table) && Schema::hasColumn($table, 'kategori')) {
                DB::table($table)
                    ->whereRaw('LOWER(TRIM(kategori)) = ?', ['lgnc'])
                    ->update(['kategori' => 'Cream Malam']);
            }
        }
    }

    public function down(): void
    {
        // Tidak perlu revert kategori LGNC karena seluruh produk LGNC secara resmi masuk kategori Cream Malam
    }
};
