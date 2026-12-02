<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pesanan_barangs', function (Blueprint $table) {
            $table->id();
            $table->string('no_pesanan')->unique();
            $table->date('tanggal_pesan');
            $table->string('periode_stok', 20)->nullable()->comment('Periode PerencanaanStok, misal 2026-12');
            $table->string('pic')->nullable();
            $table->string('status', 30)->default('Masih Dipesan')->comment('Masih Dipesan atau Selesai');
            $table->text('catatan')->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('pesanan_barang_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pesanan_barang_id')->constrained('pesanan_barangs')->cascadeOnDelete();
            $table->foreignId('perencanaan_stok_id')->nullable()->constrained('perencanaan_stoks')->nullOnDelete();
            $table->foreignId('barang_id')->nullable()->constrained('barangs')->nullOnDelete();
            $table->string('nama_barang');
            $table->string('kategori')->nullable();
            $table->integer('rata_3_bulan')->default(0);
            $table->integer('rata_2_bulan')->default(0);
            $table->integer('rata_1_bulan')->default(0);
            $table->integer('stok_saat_pesan')->default(0);
            $table->string('jumlah_pesan', 50);
            $table->date('tanggal_pesan')->nullable();
            $table->string('status', 30)->default('Masih Dipesan')->comment('Masih Dipesan atau Selesai');
            $table->text('keterangan')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pesanan_barang_items');
        Schema::dropIfExists('pesanan_barangs');
    }
};
