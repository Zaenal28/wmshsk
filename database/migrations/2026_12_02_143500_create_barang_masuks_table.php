<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('barang_masuks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('barang_id')->constrained('barangs')->cascadeOnDelete();
            $table->integer('jumlah_masuk');
            $table->integer('stok_sebelum')->default(0);
            $table->integer('stok_sesudah')->default(0);
            $table->date('tanggal_masuk');
            $table->date('tanggal_expired')->nullable();
            $table->string('sumber_masuk', 50)->default('Pabrik')->comment('Pabrik, Cabang, atau Stok Awal');
            $table->string('supplier', 150)->nullable();
            $table->text('keterangan')->nullable();
            $table->string('pic', 100)->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['barang_id', 'tanggal_masuk']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('barang_masuks');
    }
};
