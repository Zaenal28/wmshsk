<?php

use App\Models\Barang;
use App\Models\BarangKeluarItem;
use App\Models\PerencanaanStok;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('barang_keluar_items', function (Blueprint $table) {
            if (! Schema::hasColumn('barang_keluar_items', 'kategori')) {
                $table->string('kategori', 100)->nullable()->after('nama_barang');
            }
        });

        // Backfill kategori pada item barang keluar yang sudah ada
        $items = BarangKeluarItem::whereNull('kategori')->get();
        foreach ($items as $it) {
            $kategori = null;
            if ($it->barang_id) {
                $barang = Barang::find($it->barang_id);
                $kategori = $barang?->kategori;
            }
            if (! $kategori) {
                $std = PerencanaanStok::standardizeProductName($it->nama_barang);
                $ps = PerencanaanStok::where('nama_barang', $std)
                    ->orWhere('nama_barang', $it->nama_barang)
                    ->latest('periode')
                    ->first();
                $kategori = $ps?->kategori;
            }
            if ($kategori) {
                $it->update(['kategori' => $kategori]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('barang_keluar_items', function (Blueprint $table) {
            if (Schema::hasColumn('barang_keluar_items', 'kategori')) {
                $table->dropColumn('kategori');
            }
        });
    }
};
