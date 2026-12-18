<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('marketplace_daily_verifications')) {
            Schema::create('marketplace_daily_verifications', function (Blueprint $table) {
                $table->id();
                $table->date('tanggal')->unique();
                $table->string('nama_packer', 150);
                $table->string('nama_penginput', 150);
                $table->string('foto_selfie', 255)->nullable();
                $table->timestamp('waktu_verifikasi')->nullable();
                $table->unsignedBigInteger('user_id')->nullable();
                $table->timestamps();
            });
        }

        if (Schema::hasTable('marketplace_orders')) {
            Schema::table('marketplace_orders', function (Blueprint $table) {
                if (! Schema::hasColumn('marketplace_orders', 'nama_packer')) {
                    $table->string('nama_packer', 150)->nullable()->after('pic');
                }
                if (! Schema::hasColumn('marketplace_orders', 'nama_penginput')) {
                    $table->string('nama_penginput', 150)->nullable()->after('nama_packer');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('marketplace_orders')) {
            Schema::table('marketplace_orders', function (Blueprint $table) {
                if (Schema::hasColumn('marketplace_orders', 'nama_penginput')) {
                    $table->dropColumn('nama_penginput');
                }
                if (Schema::hasColumn('marketplace_orders', 'nama_packer')) {
                    $table->dropColumn('nama_packer');
                }
            });
        }

        Schema::dropIfExists('marketplace_daily_verifications');
    }
};
