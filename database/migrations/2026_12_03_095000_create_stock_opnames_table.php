<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_opnames', function (Blueprint $table) {
            $table->id();
            $table->string('kode_opname')->unique();
            $table->string('judul')->default('STOK OPNAME GUDANG PUSAT CIANJUR');
            $table->date('tanggal_mulai');
            $table->date('tanggal_selesai');
            $table->string('bulan_label', 50)->nullable();
            $table->string('auditor', 100)->nullable();
            $table->string('status', 30)->default('Draft')->comment('Draft atau Selesai');
            $table->integer('total_produk')->default(0);
            $table->integer('total_stok_sistem')->default(0);
            $table->integer('total_stok_fisik')->nullable();
            $table->text('catatan')->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('stock_opname_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stock_opname_id')->constrained('stock_opnames')->cascadeOnDelete();
            $table->foreignId('barang_id')->nullable()->constrained('barangs')->nullOnDelete();
            $table->foreignId('perencanaan_stok_id')->nullable()->constrained('perencanaan_stoks')->nullOnDelete();
            $table->string('no_urut', 30)->nullable();
            $table->string('kategori', 100)->nullable();
            $table->string('nama_barang');
            $table->integer('rata_3_bulan')->default(0);
            $table->integer('rata_1_bulan')->default(0);
            $table->integer('stok_akhir')->default(0);
            $table->string('ed_1', 50)->nullable();
            $table->string('ed_2', 50)->nullable();
            $table->integer('stok_fisik')->nullable();
            $table->integer('selisih')->nullable();
            $table->text('keterangan')->nullable();
            $table->timestamps();

            $table->index(['stock_opname_id', 'kategori']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_opname_items');
        Schema::dropIfExists('stock_opnames');
    }
};
