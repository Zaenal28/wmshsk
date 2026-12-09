<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Tambah kolom pelacakan sisa eceran (tetes / gram) pada master barangs
        Schema::table('barangs', function (Blueprint $table) {
            if (! Schema::hasColumn('barangs', 'isi_per_kemasan')) {
                $table->integer('isi_per_kemasan')->nullable()->after('satuan');
            }
            if (! Schema::hasColumn('barangs', 'satuan_eceran')) {
                $table->string('satuan_eceran', 30)->nullable()->after('isi_per_kemasan');
            }
            if (! Schema::hasColumn('barangs', 'sisa_eceran')) {
                $table->integer('sisa_eceran')->default(0)->after('satuan_eceran');
            }
        });

        // 2. Master Aturan / Resep Racikan
        Schema::create('aturan_racikans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('barang_id')->nullable()->constrained('barangs')->nullOnDelete();
            $table->string('nama_produk', 200)->index();
            $table->integer('minimal_racik')->default(10);
            $table->string('satuan_hasil', 30)->default('pot');
            $table->string('catatan', 255)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // 3. Detail Bahan dalam Master Aturan Racikan
        Schema::create('aturan_racikan_bahans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('aturan_racikan_id')->constrained('aturan_racikans')->cascadeOnDelete();
            $table->foreignId('bahan_barang_id')->nullable()->constrained('barangs')->nullOnDelete();
            $table->string('nama_bahan', 200);
            $table->integer('jumlah_per_minimal')->default(1);
            $table->string('satuan', 30)->default('tube');
            $table->string('catatan', 255)->nullable();
            $table->timestamps();
        });

        // 4. Upgrade tabel racikans agar mendukung multi-produk dalam 1 transaksi
        Schema::table('racikans', function (Blueprint $table) {
            if (! Schema::hasColumn('racikans', 'total_produk')) {
                $table->integer('total_produk')->default(1)->after('nama_barang');
            }
            if (! Schema::hasColumn('racikans', 'total_qty_racik')) {
                $table->integer('total_qty_racik')->default(0)->after('jumlah_racik');
            }
        });

        // 5. Detail tiap produk yang diracik dalam 1 transaksi racikan (multi-produk)
        Schema::create('racikan_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('racikan_id')->constrained('racikans')->cascadeOnDelete();
            $table->foreignId('aturan_racikan_id')->nullable()->constrained('aturan_racikans')->nullOnDelete();
            $table->foreignId('barang_hasil_id')->nullable()->constrained('barangs')->nullOnDelete();
            $table->string('nama_barang', 200);
            $table->integer('minimal_racik')->default(1);
            $table->integer('kelipatan')->default(1);
            $table->integer('jumlah_racik')->default(0);
            $table->string('satuan_hasil', 30)->default('pot');
            $table->date('tanggal_expired_hasil')->nullable();
            $table->timestamps();
        });

        // 6. Upgrade tabel racikan_bahans untuk relasi per item & pelacakan sisa botol terbuka (tetes/gram)
        Schema::table('racikan_bahans', function (Blueprint $table) {
            if (! Schema::hasColumn('racikan_bahans', 'racikan_item_id')) {
                $table->foreignId('racikan_item_id')->nullable()->after('racikan_id')->constrained('racikan_items')->cascadeOnDelete();
            }
            if (! Schema::hasColumn('racikan_bahans', 'stok_utuh_dikurangi')) {
                $table->integer('stok_utuh_dikurangi')->default(0)->after('satuan');
            }
            if (! Schema::hasColumn('racikan_bahans', 'sisa_eceran_sebelum')) {
                $table->integer('sisa_eceran_sebelum')->nullable()->after('stok_utuh_dikurangi');
            }
            if (! Schema::hasColumn('racikan_bahans', 'sisa_eceran_sesudah')) {
                $table->integer('sisa_eceran_sesudah')->nullable()->after('sisa_eceran_sebelum');
            }
            if (! Schema::hasColumn('racikan_bahans', 'catatan_penggunaan')) {
                $table->string('catatan_penggunaan', 255)->nullable()->after('sisa_eceran_sesudah');
            }
        });
    }

    public function down(): void
    {
        Schema::table('racikan_bahans', function (Blueprint $table) {
            if (Schema::hasColumn('racikan_bahans', 'racikan_item_id')) {
                $table->dropConstrainedForeignId('racikan_item_id');
            }
            foreach (['stok_utuh_dikurangi', 'sisa_eceran_sebelum', 'sisa_eceran_sesudah', 'catatan_penggunaan'] as $col) {
                if (Schema::hasColumn('racikan_bahans', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        Schema::dropIfExists('racikan_items');

        Schema::table('racikans', function (Blueprint $table) {
            foreach (['total_produk', 'total_qty_racik'] as $col) {
                if (Schema::hasColumn('racikans', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        Schema::dropIfExists('aturan_racikan_bahans');
        Schema::dropIfExists('aturan_racikans');

        Schema::table('barangs', function (Blueprint $table) {
            foreach (['isi_per_kemasan', 'satuan_eceran', 'sisa_eceran'] as $col) {
                if (Schema::hasColumn('barangs', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
