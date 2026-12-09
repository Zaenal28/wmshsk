<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $now = now();

        // Helper mencari barang berdasarkan beberapa kandidat nama (case-insensitive)
        $findBarang = function (array $names) {
            foreach ($names as $name) {
                $row = DB::table('barangs')
                    ->whereRaw('LOWER(TRIM(nama_barang)) = ?', [strtolower(trim($name))])
                    ->first();
                if ($row) {
                    return $row;
                }
            }

            return null;
        };

        $nextNo = function (): string {
            $maxNo = (int) DB::table('barangs')
                ->selectRaw('MAX(CAST(no AS UNSIGNED)) as max_no')
                ->value('max_no');

            return str_pad((string) ($maxNo + 1), 3, '0', STR_PAD_LEFT);
        };

        // 1. Pastikan produk & bahan racikan dari daftar CSV sudah ada di master barangs
        $ensureBarangs = [
            [
                'nama_barang' => 'RX-5 SERUM',
                'kategori' => 'Serum',
                'status_racikan' => 'Sudah Diracik',
                'satuan' => 'botol',
                'jumlah' => 0,
            ],
            [
                'nama_barang' => 'serum LG 23',
                'kategori' => 'Bahan Racik',
                'status_racikan' => 'Bahan Racik',
                'satuan' => 'botol',
                'jumlah' => 0,
            ],
            [
                'nama_barang' => 'eX-3',
                'kategori' => 'Bahan Racik',
                'status_racikan' => 'Bahan Racik',
                'satuan' => 'botol',
                'jumlah' => 0,
            ],
        ];

        foreach ($ensureBarangs as $item) {
            if (! $findBarang([$item['nama_barang']])) {
                DB::table('barangs')->insert([
                    'no' => $nextNo(),
                    'supplier' => 'Gudang Pusat',
                    'nama_barang' => $item['nama_barang'],
                    'status_racikan' => $item['status_racikan'],
                    'jumlah' => $item['jumlah'],
                    'tanggal_masuk' => $now->toDateString(),
                    'tanggal_expired' => $now->copy()->addYear()->toDateString(),
                    'kategori' => $item['kategori'],
                    'alokasi_penyimpanan' => 'Gudang Pusat Lt1',
                    'satuan' => $item['satuan'],
                    'harga_barang' => 0,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        // 2. Rapikan satuan & aturan isi per kemasan (untuk pelacakan sisa botol terbuka: tetes / gram)
        $unitUpdates = [
            'INS5' => ['satuan' => 'botol', 'isi_per_kemasan' => 100, 'satuan_eceran' => 'tetes'],
            'INS1' => ['satuan' => 'botol'],
            'Pology B niacinamide 125 gr' => ['satuan' => 'pot', 'isi_per_kemasan' => 125, 'satuan_eceran' => 'gram'],
            'KSB3' => ['satuan' => 'tube'],
            'KSQ' => ['satuan' => 'tube'],
            'KSA1' => ['satuan' => 'tube'],
            'KSA2' => ['satuan' => 'tube'],
            'KSA3' => ['satuan' => 'tube'],
            'cincort' => ['satuan' => 'tube'],
            'cls' => ['satuan' => 'tube'],
            'AVZ' => ['satuan' => 'tube'],
            'DEMY CREAM' => ['satuan' => 'tube'],
            'Eqinon forte cream 15gr' => ['satuan' => 'tube'],
            'Reticor 0,1 15gr' => ['satuan' => 'tube'],
            'SP1' => ['satuan' => 'botol'],
            'SP2' => ['satuan' => 'botol'],
            'SP3' => ['satuan' => 'botol'],
            'DSR30g' => ['satuan' => 'botol'],
            'Glucy' => ['satuan' => 'botol'],
            'BRU' => ['satuan' => 'botol'],
            'Clindamicin 300' => ['satuan' => 'caps'],
            'Clindamicin 150' => ['satuan' => 'caps'],
        ];

        foreach ($unitUpdates as $nama => $upd) {
            $b = $findBarang([$nama]);
            if ($b) {
                DB::table('barangs')->where('id', $b->id)->update(array_merge($upd, ['updated_at' => $now]));
            }
        }

        // 3. Seed 17 Master Aturan Racikan sesuai daftar RACIKAN PRODUK HSK
        $recipes = [
            [
                'produk' => ['HSK Secret AC-1'],
                'nama_produk' => 'HSK Secret AC-1',
                'minimal_racik' => 10,
                'satuan_hasil' => 'botol',
                'catatan' => 'AC1 SERUM',
                'bahans' => [
                    ['lookup' => ['DSR30g', 'DSR 30gr'], 'nama' => 'DSR30g', 'qty' => 1, 'satuan' => 'botol'],
                    ['lookup' => ['Clindamicin 300', 'Clincin 300 mg'], 'nama' => 'Clindamicin 300', 'qty' => 10, 'satuan' => 'caps'],
                ],
            ],
            [
                'produk' => ['HSK Secret AC-2'],
                'nama_produk' => 'HSK Secret AC-2',
                'minimal_racik' => 10,
                'satuan_hasil' => 'botol',
                'catatan' => 'MOISTURIZER AC2',
                'bahans' => [
                    ['lookup' => ['Glucy', 'Glucy 20gr'], 'nama' => 'Glucy', 'qty' => 1, 'satuan' => 'botol'],
                    ['lookup' => ['Clindamicin 300', 'Clincin 300 mg'], 'nama' => 'Clindamicin 300', 'qty' => 10, 'satuan' => 'caps'],
                ],
            ],
            [
                'produk' => ['HSK Secret AC-3'],
                'nama_produk' => 'HSK Secret AC-3',
                'minimal_racik' => 10,
                'satuan_hasil' => 'botol',
                'catatan' => 'AC3 SERUM',
                'bahans' => [
                    ['lookup' => ['BRU', 'BRU 30gr'], 'nama' => 'BRU', 'qty' => 1, 'satuan' => 'botol'],
                    ['lookup' => ['Clindamicin 300', 'Clincin 300 mg'], 'nama' => 'Clindamicin 300', 'qty' => 10, 'satuan' => 'caps'],
                ],
            ],
            [
                'produk' => ['HSK Secret Ac Expert'],
                'nama_produk' => 'HSK Secret Ac Expert',
                'minimal_racik' => 10,
                'satuan_hasil' => 'pot',
                'catatan' => 'Acne Expert Cream',
                'bahans' => [
                    ['lookup' => ['cincort'], 'nama' => 'cincort', 'qty' => 5, 'satuan' => 'tube'],
                    ['lookup' => ['AVZ'], 'nama' => 'AVZ', 'qty' => 2, 'satuan' => 'tube'],
                    ['lookup' => ['Clindamicin 300', 'clind 300 mg'], 'nama' => 'Clindamicin 300', 'qty' => 10, 'satuan' => 'caps'],
                    ['lookup' => ['INS5', 'INS 5'], 'nama' => 'INS5', 'qty' => 1, 'satuan' => 'botol'],
                ],
            ],
            [
                'produk' => ['HSK Secret Acne Night Cream'],
                'nama_produk' => 'HSK Secret Acne Night Cream',
                'minimal_racik' => 10,
                'satuan_hasil' => 'pot',
                'catatan' => 'INS 5 (5ml) = 100 tetes',
                'bahans' => [
                    ['lookup' => ['INS5', 'INS 5'], 'nama' => 'INS5', 'qty' => 10, 'satuan' => 'tetes', 'catatan' => 'INS 5 (5ml) = 100 tetes'],
                    ['lookup' => ['Clindamicin 300', 'clind 300 mg'], 'nama' => 'Clindamicin 300', 'qty' => 1, 'satuan' => 'caps'],
                ],
            ],
            [
                'produk' => ['HSK Secret P-0 Night Cream'],
                'nama_produk' => 'HSK Secret P-0 Night Cream',
                'minimal_racik' => 10,
                'satuan_hasil' => 'pot',
                'catatan' => 'P0 Night Cream',
                'bahans' => [
                    ['lookup' => ['cincort'], 'nama' => 'cincort', 'qty' => 1, 'satuan' => 'tube'],
                    ['lookup' => ['KSA1', 'KSA-1'], 'nama' => 'KSA1', 'qty' => 5, 'satuan' => 'tube'],
                    ['lookup' => ['Clindamicin 300', 'clind 300 mg'], 'nama' => 'Clindamicin 300', 'qty' => 10, 'satuan' => 'caps'],
                    ['lookup' => ['INS5', 'INS 5'], 'nama' => 'INS5', 'qty' => 1, 'satuan' => 'botol'],
                ],
            ],
            [
                'produk' => ['HSK Secret P-1 Night Cream'],
                'nama_produk' => 'HSK Secret P-1 Night Cream',
                'minimal_racik' => 10,
                'satuan_hasil' => 'pot',
                'catatan' => 'P1 Night Cream',
                'bahans' => [
                    ['lookup' => ['cincort'], 'nama' => 'cincort', 'qty' => 1, 'satuan' => 'tube'],
                    ['lookup' => ['KSA2', 'KS-A2'], 'nama' => 'KSA2', 'qty' => 5, 'satuan' => 'tube'],
                    ['lookup' => ['Clindamicin 300', 'clind 300 mg'], 'nama' => 'Clindamicin 300', 'qty' => 10, 'satuan' => 'caps'],
                    ['lookup' => ['INS5', 'INS 5'], 'nama' => 'INS5', 'qty' => 1, 'satuan' => 'botol'],
                ],
            ],
            [
                'produk' => ['HSK Secret P-2 Night Cream'],
                'nama_produk' => 'HSK Secret P-2 Night Cream',
                'minimal_racik' => 10,
                'satuan_hasil' => 'pot',
                'catatan' => 'P2 Night Cream',
                'bahans' => [
                    ['lookup' => ['cls', 'CLS'], 'nama' => 'cls', 'qty' => 1, 'satuan' => 'tube'],
                    ['lookup' => ['KSA3', 'KS A3'], 'nama' => 'KSA3', 'qty' => 5, 'satuan' => 'tube'],
                    ['lookup' => ['Clindamicin 300', 'clind 300'], 'nama' => 'Clindamicin 300', 'qty' => 10, 'satuan' => 'caps'],
                    ['lookup' => ['INS1', 'INS-1'], 'nama' => 'INS1', 'qty' => 1, 'satuan' => 'botol'],
                ],
            ],
            [
                'produk' => ['HSK Secret LG-1 Night Cream'],
                'nama_produk' => 'HSK Secret LG-1 Night Cream',
                'minimal_racik' => 10,
                'satuan_hasil' => 'pot',
                'catatan' => 'LG-1',
                'bahans' => [
                    ['lookup' => ['KSB3'], 'nama' => 'KSB3', 'qty' => 5, 'satuan' => 'tube'],
                    ['lookup' => ['KSQ', 'KS-Q'], 'nama' => 'KSQ', 'qty' => 1, 'satuan' => 'tube'],
                    ['lookup' => ['SP1', 'SP-1'], 'nama' => 'SP1', 'qty' => 1, 'satuan' => 'botol'],
                ],
            ],
            [
                'produk' => ['HSK Secret LG-2 Night Cream'],
                'nama_produk' => 'HSK Secret LG-2 Night Cream',
                'minimal_racik' => 10,
                'satuan_hasil' => 'pot',
                'catatan' => 'LG-2',
                'bahans' => [
                    ['lookup' => ['KSB3'], 'nama' => 'KSB3', 'qty' => 5, 'satuan' => 'tube'],
                    ['lookup' => ['KSQ', 'KS-Q'], 'nama' => 'KSQ', 'qty' => 1, 'satuan' => 'tube'],
                    ['lookup' => ['SP2', 'SP-2'], 'nama' => 'SP2', 'qty' => 1, 'satuan' => 'botol'],
                ],
            ],
            [
                'produk' => ['HSK Secret LG-3 Night Cream'],
                'nama_produk' => 'HSK Secret LG-3 Night Cream',
                'minimal_racik' => 10,
                'satuan_hasil' => 'pot',
                'catatan' => 'LG-3',
                'bahans' => [
                    ['lookup' => ['KSB3'], 'nama' => 'KSB3', 'qty' => 5, 'satuan' => 'tube'],
                    ['lookup' => ['KSQ', 'KS-Q'], 'nama' => 'KSQ', 'qty' => 1, 'satuan' => 'tube'],
                    ['lookup' => ['SP3', 'SP-3'], 'nama' => 'SP3', 'qty' => 1, 'satuan' => 'botol'],
                ],
            ],
            [
                'produk' => ['HSK Secret AA Sunscreen'],
                'nama_produk' => 'HSK Secret AA Sunscreen',
                'minimal_racik' => 1,
                'satuan_hasil' => 'pot',
                'catatan' => 'SUNSCREEN AA',
                'bahans' => [
                    ['lookup' => ['Clindamicin 150', 'CLIND 150 mg'], 'nama' => 'Clindamicin 150', 'qty' => 1, 'satuan' => 'caps'],
                ],
            ],
            [
                'produk' => ['HSK Secret Linghtening Night Cream', 'HSK Secret Lightening Night Cream'],
                'nama_produk' => 'HSK Secret Linghtening Night Cream (LGNC)',
                'minimal_racik' => 15,
                'satuan_hasil' => 'pot',
                'catatan' => 'HSK Secret LGNC (15 pot)',
                'bahans' => [
                    ['lookup' => ['Eqinon forte cream 15gr'], 'nama' => 'Eqinon forte cream 15gr', 'qty' => 8, 'satuan' => 'tube'],
                    ['lookup' => ['Reticor 0,1 15gr'], 'nama' => 'Reticor 0,1 15gr', 'qty' => 1, 'satuan' => 'tube'],
                    ['lookup' => ['Pology B niacinamide 125 gr'], 'nama' => 'Pology B niacinamide 125 gr', 'qty' => 15, 'satuan' => 'gram', 'catatan' => '1 pot = 125 gram'],
                ],
            ],
            [
                'produk' => ['BMO Lotion'],
                'nama_produk' => 'BMO Lotion',
                'minimal_racik' => 5,
                'satuan_hasil' => 'botol',
                'catatan' => 'BMO LOTION',
                'bahans' => [
                    ['lookup' => ['KSB3'], 'nama' => 'KSB3', 'qty' => 2, 'satuan' => 'tube'],
                    ['lookup' => ['serum LG 23'], 'nama' => 'serum LG 23', 'qty' => 1, 'satuan' => 'botol'],
                ],
            ],
            [
                'produk' => ['RX-5 SERUM'],
                'nama_produk' => 'RX-5 SERUM',
                'minimal_racik' => 1,
                'satuan_hasil' => 'botol',
                'catatan' => 'RX-5 SERUM',
                'bahans' => [
                    ['lookup' => ['Clindamicin 300', 'Clincin 300 mg'], 'nama' => 'Clindamicin 300', 'qty' => 1, 'satuan' => 'caps'],
                ],
            ],
            [
                'produk' => ['BNS'],
                'nama_produk' => 'BNS',
                'minimal_racik' => 10,
                'satuan_hasil' => 'pot',
                'catatan' => 'BNS',
                'bahans' => [
                    ['lookup' => ['DEMY CREAM', 'demy cream'], 'nama' => 'DEMY CREAM', 'qty' => 5, 'satuan' => 'tube'],
                    ['lookup' => ['eX-3'], 'nama' => 'eX-3', 'qty' => 1, 'satuan' => 'botol'],
                ],
            ],
            [
                'produk' => ['Bio Gel (BTMO)', 'BTMO'],
                'nama_produk' => 'Bio Gel (BTMO)',
                'minimal_racik' => 10,
                'satuan_hasil' => 'pot',
                'catatan' => 'BTMO',
                'bahans' => [
                    ['lookup' => ['Clindamicin 150', 'clincin 150mg'], 'nama' => 'Clindamicin 150', 'qty' => 10, 'satuan' => 'caps'],
                    ['lookup' => ['INS1', 'INS-1'], 'nama' => 'INS1', 'qty' => 1, 'satuan' => 'botol'],
                ],
            ],
        ];

        foreach ($recipes as $rec) {
            $exists = DB::table('aturan_racikans')
                ->whereRaw('LOWER(TRIM(nama_produk)) = ?', [strtolower($rec['nama_produk'])])
                ->exists();

            if ($exists) {
                continue;
            }

            $barangProduk = $findBarang($rec['produk']);

            $aturanId = DB::table('aturan_racikans')->insertGetId([
                'barang_id' => $barangProduk?->id,
                'nama_produk' => $barangProduk ? $barangProduk->nama_barang : $rec['nama_produk'],
                'minimal_racik' => $rec['minimal_racik'],
                'satuan_hasil' => $rec['satuan_hasil'],
                'catatan' => $rec['catatan'],
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            foreach ($rec['bahans'] as $bh) {
                $barangBahan = $findBarang($bh['lookup']);
                DB::table('aturan_racikan_bahans')->insert([
                    'aturan_racikan_id' => $aturanId,
                    'bahan_barang_id' => $barangBahan?->id,
                    'nama_bahan' => $barangBahan ? $barangBahan->nama_barang : $bh['nama'],
                    'jumlah_per_minimal' => $bh['qty'],
                    'satuan' => $bh['satuan'],
                    'catatan' => $bh['catatan'] ?? null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }

    public function down(): void
    {
        // Data seed tidak dihapus pada down agar data custom user tetap aman
    }
};
