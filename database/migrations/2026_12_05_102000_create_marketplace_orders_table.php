<?php

use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('marketplace_orders', function (Blueprint $table) {
            $table->id();
            $table->date('tanggal')->index();
            $table->string('nama_penerima', 150)->index();
            $table->string('kota', 120)->index();
            $table->text('alamat')->nullable();
            $table->string('marketplace', 80)->index();
            $table->string('ekspedisi', 80)->index();
            $table->string('no_resi', 120)->index();
            $table->string('foto_resi', 255)->nullable();
            $table->string('foto_barang', 255)->nullable();
            $table->integer('total_jumlah')->default(0);
            $table->text('catatan')->nullable();
            $table->string('pic', 100)->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('marketplace_order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('marketplace_order_id')->constrained('marketplace_orders')->cascadeOnDelete();
            $table->foreignId('barang_id')->nullable()->constrained('barangs')->nullOnDelete();
            $table->string('nama_barang', 200);
            $table->integer('jumlah')->default(1);
            $table->timestamps();

            $table->index('marketplace_order_id');
        });

        // Buat akun default khusus Marketplace (marketplace@wms.com / password123)
        if (! User::where('email', 'marketplace@wms.com')->exists()) {
            User::create([
                'name' => 'Admin Marketplace',
                'email' => 'marketplace@wms.com',
                'password' => Hash::make('password123'),
                'role' => 'marketplace',
                'cabang' => 'Marketplace',
                'pic' => 'Admin Marketplace',
                'is_active' => true,
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('marketplace_order_items');
        Schema::dropIfExists('marketplace_orders');
    }
};
