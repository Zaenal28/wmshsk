<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('perencanaan_stoks', function (Blueprint $table) {
            if (! Schema::hasColumn('perencanaan_stoks', 'stok_belum_racik')) {
                $table->integer('stok_belum_racik')->nullable()->after('stok_awal');
            }
            if (! Schema::hasColumn('perencanaan_stoks', 'stok_sudah_racik')) {
                $table->integer('stok_sudah_racik')->nullable()->after('stok_belum_racik');
            }
        });

        // Backfill kolom stok_belum_racik & stok_sudah_racik pada periode berjalan (2026-12) dari master barangs Gudang Pusat
        $barangsGp = DB::table('barangs')
            ->where(function ($q) {
                $q->where('cabang', 'Gudang Pusat')
                    ->orWhereNull('cabang')
                    ->orWhere('cabang', '');
            })
            ->whereIn('status_racikan', ['Belum Diracik', 'Sudah Diracik'])
            ->get(['nama_barang', 'status_racikan', 'jumlah']);

        $splitByName = [];
        foreach ($barangsGp as $b) {
            $key = strtolower(trim((string) $b->nama_barang));
            if (! isset($splitByName[$key])) {
                $splitByName[$key] = ['belum' => 0, 'sudah' => 0];
            }
            if ($b->status_racikan === 'Belum Diracik') {
                $splitByName[$key]['belum'] += (int) $b->jumlah;
            } elseif ($b->status_racikan === 'Sudah Diracik') {
                $splitByName[$key]['sudah'] += (int) $b->jumlah;
            }
        }

        $latestPeriode = DB::table('perencanaan_stoks')
            ->where('tipe_periode', 'bulanan')
            ->max('periode');

        if ($latestPeriode) {
            $rows = DB::table('perencanaan_stoks')
                ->where('periode', $latestPeriode)
                ->where('tipe_periode', 'bulanan')
                ->get(['id', 'nama_barang']);

            foreach ($rows as $row) {
                $key = strtolower(trim((string) $row->nama_barang));
                if (isset($splitByName[$key])) {
                    DB::table('perencanaan_stoks')
                        ->where('id', $row->id)
                        ->update([
                            'stok_belum_racik' => $splitByName[$key]['belum'],
                            'stok_sudah_racik' => $splitByName[$key]['sudah'],
                        ]);
                }
            }
        }
    }

    public function down(): void
    {
        Schema::table('perencanaan_stoks', function (Blueprint $table) {
            foreach (['stok_belum_racik', 'stok_sudah_racik'] as $col) {
                if (Schema::hasColumn('perencanaan_stoks', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
