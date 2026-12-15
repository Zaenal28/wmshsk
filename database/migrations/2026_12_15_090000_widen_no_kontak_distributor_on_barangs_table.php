<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('barangs', function (Blueprint $table) {
            if (Schema::hasColumn('barangs', 'no_kontak_distributor')) {
                $table->string('no_kontak_distributor', 150)->nullable()->change();
            }
        });
    }

    public function down(): void
    {
        // Tidak perlu dikecilkan kembali agar data nama + kontak tetap muat
    }
};
