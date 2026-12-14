<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('racikan_items', function (Blueprint $table) {
            if (! Schema::hasColumn('racikan_items', 'barang_asal_id')) {
                $table->foreignId('barang_asal_id')
                    ->nullable()
                    ->after('aturan_racikan_id')
                    ->constrained('barangs')
                    ->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('racikan_items', function (Blueprint $table) {
            if (Schema::hasColumn('racikan_items', 'barang_asal_id')) {
                $table->dropConstrainedForeignId('barang_asal_id');
            }
        });
    }
};
