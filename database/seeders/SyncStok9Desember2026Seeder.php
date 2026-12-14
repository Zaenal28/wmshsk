<?php

namespace Database\Seeders;

use App\Models\AturanRacikan;
use App\Models\AturanRacikanBahan;
use App\Models\Barang;
use App\Models\BarangMasuk;
use App\Models\PerencanaanStok;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use ZipArchive;

class SyncStok9Desember2026Seeder extends Seeder
{
    public function run(): void
    {
        $xlsxPath = database_path('data/stok_gudang_pusat_9_des_2026.xlsx');
        if (! file_exists($xlsxPath)) {
            throw new \RuntimeException("File Excel tidak ditemukan: {$xlsxPath}");
        }

        $parsedRows = $this->parseXlsx($xlsxPath);

        // 1. Kumpulkan peta Distributor -> No Kontak (untuk auto-isi kontak yang kosong)
        $distributorKontak = [];
        foreach ($parsedRows as $r) {
            $distKey = strtolower(trim($r['distributor']));
            if ($distKey === '' || $distKey === '-') {
                continue;
            }
            $kontak = $this->normalizeKontak($r['kontak']);
            if ($kontak !== '') {
                if (! isset($distributorKontak[$distKey])) {
                    $distributorKontak[$distKey] = $kontak;
                }
                // Simpan juga per kategori jika distributor punya kontak berbeda (mis. PT. Sendang Derma Pesona)
                $catKey = $distKey . '|' . strtolower($r['kategori']);
                if (! isset($distributorKontak[$catKey])) {
                    $distributorKontak[$catKey] = $kontak;
                }
            }
        }

        // Satuan & eceran baku untuk Bahan Racik
        $bahanConfig = [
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
            'serum LG 23' => ['satuan' => 'botol'],
            'eX-3' => ['satuan' => 'botol'],
        ];

        $satuanProdukRacikan = [
            'HSK Secret AC-1' => 'botol',
            'HSK Secret AC-2' => 'botol',
            'HSK Secret AC-3' => 'botol',
            'BMO Lotion' => 'botol',
            'RX-5 SERUM' => 'botol',
            'HSK Secret AA Sunscreen' => 'pot',
            'HSK Secret Acne Night Cream' => 'pot',
            'HSK Secret Linghtening Night Cream' => 'pot',
            'HSK Secret LG-1 Night Cream' => 'pot',
            'HSK Secret LG-2 Night Cream' => 'pot',
            'HSK Secret LG-3 Night Cream' => 'pot',
            'HSK Secret P-0 Night Cream' => 'pot',
            'HSK Secret P-1 Night Cream' => 'pot',
            'HSK Secret P-2 Night Cream' => 'pot',
            'HSK Secret Ac Expert' => 'pot',
            'Bio Gel (BTMO)' => 'pot',
            'BNS' => 'pot',
        ];

        // Simpan nilai stok lama (jika ada) untuk 5 bahan racik tambahan + RX-5 SERUM agar tidak hilang
        $preservedExtraNames = [
            'Eqinon forte cream 15gr' => ['kategori' => 'bahan racik D10/ Penggnti LGNC', 'status_racikan' => 'Bahan Racik', 'satuan' => 'tube', 'supplier' => 'PT. BIO KUSUMA'],
            'Reticor 0,1 15gr' => ['kategori' => 'bahan racik D10/ Penggnti LGNC', 'status_racikan' => 'Bahan Racik', 'satuan' => 'tube', 'supplier' => 'PT. BIO KUSUMA'],
            'Pology B niacinamide 125 gr' => ['kategori' => 'bahan racik D10/ Penggnti LGNC', 'status_racikan' => 'Bahan Racik', 'satuan' => 'pot', 'supplier' => 'PT. BIO KUSUMA'],
            'serum LG 23' => ['kategori' => 'Bahan Racik', 'status_racikan' => 'Bahan Racik', 'satuan' => 'botol', 'supplier' => 'PT. BIO KUSUMA'],
            'eX-3' => ['kategori' => 'Bahan Racik', 'status_racikan' => 'Bahan Racik', 'satuan' => 'botol', 'supplier' => 'PT. BIO KUSUMA'],
            'RX-5 SERUM' => ['kategori' => 'Serum', 'status_racikan' => 'Sudah Diracik', 'satuan' => 'botol', 'supplier' => 'PT. BIO KUSUMA'],
        ];

        $existingExtraSnapshot = [];
        foreach ($preservedExtraNames as $exName => $meta) {
            $old = Barang::whereRaw('LOWER(TRIM(nama_barang)) = ?', [strtolower($exName)])->first();
            $existingExtraSnapshot[$exName] = [
                'jumlah' => $old ? (int) $old->jumlah : 0,
                'tanggal_expired' => $old?->tanggal_expired?->format('Y-m-d') ?: '2028-09-01',
                'harga_barang' => $old ? (float) $old->harga_barang : 0,
                'sisa_eceran' => $old ? (int) $old->sisa_eceran : 0,
            ];
        }

        // Ambil nilai mutasi transaksi bulan Desember 2026 jika ada, agar tetap akurat
        $tglMasukDefault = '2026-12-09';
        $periodeDes = '2026-12';

        DB::transaction(function () use (
            $parsedRows,
            $distributorKontak,
            $bahanConfig,
            $satuanProdukRacikan,
            $preservedExtraNames,
            $existingExtraSnapshot,
            $tglMasukDefault,
            $periodeDes
        ) {
            // Nonaktifkan sementara event created/updated/deleted pada Barang agar tidak menimpa PerencanaanStok secara parsial
            Barang::withoutEvents(function () use (
                $parsedRows,
                $distributorKontak,
                $bahanConfig,
                $satuanProdukRacikan,
                $preservedExtraNames,
                $existingExtraSnapshot,
                $tglMasukDefault,
                $periodeDes
            ) {
                // 1. Hapus seluruh data master Barang Gudang Pusat lama (Opsi B: ganti total; data cabang lain seperti Ruang Dokter tetap aman)
                Barang::where(function ($q) {
                    $q->where('cabang', 'Gudang Pusat')
                        ->orWhereNull('cabang')
                        ->orWhere('cabang', '');
                })->delete();

                // Hapus seluruh data PerencanaanStok bulan Desember 2026 agar 100% bersih (termasuk menghapus 10 barang merah)
                PerencanaanStok::where('periode', $periodeDes)
                    ->where('tipe_periode', 'bulanan')
                    ->delete();

                $urutBarang = 0;
                $urutStok = 0;
                $createdPrimaryByStdName = []; // stdName lower -> Barang (Sudah Diracik / Non Racikan / Bahan Racik)
                $createdBahanByName = [];      // lower name -> Barang (Bahan Racik)

                foreach ($parsedRows as $r) {
                    // Lewati 10 barang berwarna merah (Discontinue / sudah tidak ada)
                    if ($r['is_red']) {
                        continue;
                    }

                    $urutStok++;
                    $stdName = $this->standardizeName($r['nama']);
                    $kategori = $this->standardizeKategori($r['kategori']);
                    $dist = trim($r['distributor']) !== '' ? trim($r['distributor']) : '-';
                    $distKey = strtolower($dist);
                    $kontak = $this->normalizeKontak($r['kontak']);
                    if ($kontak === '' && $distKey !== '' && $distKey !== '-') {
                        $catKey = $distKey . '|' . strtolower($kategori);
                        $kontak = $distributorKontak[$catKey] ?? ($distributorKontak[$distKey] ?? '');
                    }

                    $harga = $this->parsePrice($r['unit_price']);
                    $batches = $this->parseExpiredBatches([$r['exp1'], $r['exp2'], $r['exp3'], $r['exp4']]);
                    $nearestExp = $batches[0]['date'] ?? '2028-12-01';
                    $exp1Label = $batches[0]['label'] ?? null;
                    $exp2Label = $batches[1]['label'] ?? null;

                    $isBahanRacik = (strtolower($kategori) === 'bahan racik');
                    $isRacikanYellow = $r['is_yellow'] && strtolower($kategori) !== 'treatment equiment';

                    $belumQty = $r['belum_racik'] !== '' ? (int) $r['belum_racik'] : null;
                    $racikQty = $r['racik'] !== '' ? (int) $r['racik'] : null;
                    $totalStok = (int) $r['total_stok'];

                    $primaryBarang = null;

                    if ($isBahanRacik) {
                        $urutBarang++;
                        $bCfg = $bahanConfig[$stdName] ?? [];
                        $satuan = $bCfg['satuan'] ?? 'pcs';

                        $primaryBarang = Barang::create([
                            'no' => str_pad((string) $urutBarang, 3, '0', STR_PAD_LEFT),
                            'supplier' => $dist,
                            'no_kontak_distributor' => $kontak ?: null,
                            'nama_barang' => $stdName,
                            'status_racikan' => 'Bahan Racik',
                            'jumlah' => $totalStok,
                            'tanggal_masuk' => $tglMasukDefault,
                            'tanggal_expired' => $nearestExp,
                            'kategori' => 'Bahan Racik',
                            'alokasi_penyimpanan' => 'Gudang Pusat Lt1',
                            'satuan' => $satuan,
                            'isi_per_kemasan' => $bCfg['isi_per_kemasan'] ?? null,
                            'satuan_eceran' => $bCfg['satuan_eceran'] ?? null,
                            'sisa_eceran' => 0,
                            'harga_barang' => $harga,
                            'cabang' => 'Gudang Pusat',
                        ]);

                        $this->seedExpiredBatches($primaryBarang, $batches, $tglMasukDefault);
                        $createdBahanByName[strtolower($stdName)] = $primaryBarang;
                    } elseif ($isRacikanYellow) {
                        $satuanHasil = $satuanProdukRacikan[$stdName] ?? 'pot';

                        // Opsi 2: Jika punya stok Belum Diracik > 0, buat baris Belum Diracik terpisah
                        if ($belumQty !== null && $belumQty > 0) {
                            $urutBarang++;
                            $brgBelum = Barang::create([
                                'no' => str_pad((string) $urutBarang, 3, '0', STR_PAD_LEFT),
                                'supplier' => $dist,
                                'no_kontak_distributor' => $kontak ?: null,
                                'nama_barang' => $stdName,
                                'status_racikan' => 'Belum Diracik',
                                'jumlah' => $belumQty,
                                'tanggal_masuk' => $tglMasukDefault,
                                'tanggal_expired' => $nearestExp,
                                'kategori' => $kategori,
                                'alokasi_penyimpanan' => 'Gudang Pusat Lt1',
                                'satuan' => $satuanHasil,
                                'harga_barang' => $harga,
                                'cabang' => 'Gudang Pusat',
                            ]);
                            $this->seedExpiredBatches($brgBelum, $batches, $tglMasukDefault);
                        }

                        // Buat baris Sudah Diracik (siap dikirim di Barang Keluar & bertambah saat racik di Kelola Racikan)
                        $urutBarang++;
                        $qtySudah = $racikQty !== null ? $racikQty : $totalStok;
                        $primaryBarang = Barang::create([
                            'no' => str_pad((string) $urutBarang, 3, '0', STR_PAD_LEFT),
                            'supplier' => $dist,
                            'no_kontak_distributor' => $kontak ?: null,
                            'nama_barang' => $stdName,
                            'status_racikan' => 'Sudah Diracik',
                            'jumlah' => $qtySudah,
                            'tanggal_masuk' => $tglMasukDefault,
                            'tanggal_expired' => $nearestExp,
                            'kategori' => $kategori,
                            'alokasi_penyimpanan' => 'Gudang Pusat Lt1',
                            'satuan' => $satuanHasil,
                            'harga_barang' => $harga,
                            'cabang' => 'Gudang Pusat',
                        ]);
                        $this->seedExpiredBatches($primaryBarang, $batches, $tglMasukDefault);
                    } else {
                        // Produk Non Racikan
                        $urutBarang++;
                        $primaryBarang = Barang::create([
                            'no' => str_pad((string) $urutBarang, 3, '0', STR_PAD_LEFT),
                            'supplier' => $dist,
                            'no_kontak_distributor' => $kontak ?: null,
                            'nama_barang' => $stdName,
                            'status_racikan' => 'Non Racikan',
                            'jumlah' => $totalStok,
                            'tanggal_masuk' => $tglMasukDefault,
                            'tanggal_expired' => $nearestExp,
                            'kategori' => $kategori,
                            'alokasi_penyimpanan' => 'Gudang Pusat Lt1',
                            'satuan' => 'Pcs',
                            'harga_barang' => $harga,
                            'cabang' => 'Gudang Pusat',
                        ]);
                        $this->seedExpiredBatches($primaryBarang, $batches, $tglMasukDefault);
                    }

                    $createdPrimaryByStdName[strtolower($stdName)] = $primaryBarang;

                    // Sinkronkan ke Stok Gudang Pusat Desember 2026 (1 baris per produk, total_stok persis file 9 Desember)
                    $rata3 = (int) $r['rata3'];
                    $rata2 = (int) $r['rata2'];
                    $rata1 = (int) $r['rata1'];
                    $statusPesan = ($totalStok < $rata1) ? 'Pesan' : 'Tidak';

                    PerencanaanStok::create([
                        'periode' => $periodeDes,
                        'tipe_periode' => 'bulanan',
                        'tanggal_mulai' => '2026-12-01',
                        'tanggal_selesai' => '2026-12-31',
                        'barang_id' => $primaryBarang->id,
                        'no_urut' => (string) $urutStok,
                        'nama_barang' => $stdName,
                        'kategori' => $kategori,
                        'rata_3_bulan' => $rata3,
                        'rata_2_bulan' => $rata2,
                        'rata_1_bulan' => $rata1,
                        'stok_awal' => $totalStok,
                        'masuk_pabrik' => 0,
                        'masuk_cabang' => 0,
                        'keluar_ibu' => 0,
                        'keluar_ap' => 0,
                        'keluar_rf' => 0,
                        'keluar_mp' => 0,
                        'keluar_pwk' => 0,
                        'keluar_bdg' => 0,
                        'keluar_racik' => 0,
                        'total_keluar' => 0,
                        'retur_pabrik' => 0,
                        'stok_akhir' => $totalStok,
                        'status_pesan' => $statusPesan,
                        'is_manual_pesan' => false,
                        'expired_1' => $exp1Label,
                        'expired_2' => $exp2Label,
                    ]);
                }

                // 2. Pertahankan 5 Bahan Racik tambahan + RX-5 SERUM agar seluruh 17 Resep Racikan tetap sinkron & siap pakai
                foreach ($preservedExtraNames as $exName => $meta) {
                    if (isset($createdPrimaryByStdName[strtolower($exName)])) {
                        continue;
                    }

                    $urutBarang++;
                    $urutStok++;
                    $snap = $existingExtraSnapshot[$exName];
                    $bCfg = $bahanConfig[$exName] ?? [];
                    $dist = $meta['supplier'];
                    $kontak = $distributorKontak[strtolower($dist)] ?? null;

                    $extraBarang = Barang::create([
                        'no' => str_pad((string) $urutBarang, 3, '0', STR_PAD_LEFT),
                        'supplier' => $dist,
                        'no_kontak_distributor' => $kontak,
                        'nama_barang' => $exName,
                        'status_racikan' => $meta['status_racikan'],
                        'jumlah' => $snap['jumlah'],
                        'tanggal_masuk' => $tglMasukDefault,
                        'tanggal_expired' => $snap['tanggal_expired'],
                        'kategori' => $meta['kategori'],
                        'alokasi_penyimpanan' => 'Gudang Pusat Lt1',
                        'satuan' => $bCfg['satuan'] ?? $meta['satuan'],
                        'isi_per_kemasan' => $bCfg['isi_per_kemasan'] ?? null,
                        'satuan_eceran' => $bCfg['satuan_eceran'] ?? null,
                        'sisa_eceran' => $snap['sisa_eceran'],
                        'harga_barang' => $snap['harga_barang'],
                        'cabang' => 'Gudang Pusat',
                    ]);

                    $createdPrimaryByStdName[strtolower($exName)] = $extraBarang;
                    if ($meta['status_racikan'] === 'Bahan Racik') {
                        $createdBahanByName[strtolower($exName)] = $extraBarang;
                    }

                    PerencanaanStok::create([
                        'periode' => $periodeDes,
                        'tipe_periode' => 'bulanan',
                        'tanggal_mulai' => '2026-12-01',
                        'tanggal_selesai' => '2026-12-31',
                        'barang_id' => $extraBarang->id,
                        'no_urut' => (string) $urutStok,
                        'nama_barang' => $exName,
                        'kategori' => $meta['kategori'],
                        'rata_3_bulan' => 0,
                        'rata_2_bulan' => 0,
                        'rata_1_bulan' => 0,
                        'stok_awal' => $snap['jumlah'],
                        'stok_akhir' => $snap['jumlah'],
                        'status_pesan' => 'Tidak',
                        'is_manual_pesan' => false,
                        'expired_1' => Carbon::parse($snap['tanggal_expired'])->format('n/Y'),
                    ]);
                }

                // 3. Hubungkan ulang seluruh 17 Aturan Racikan & Bahan Racikannya ke ID master Barang baru
                foreach (AturanRacikan::with('bahans')->get() as $aturan) {
                    $stdProd = $this->standardizeName($aturan->nama_produk);
                    $matchedProd = $createdPrimaryByStdName[strtolower($stdProd)]
                        ?? $createdPrimaryByStdName[strtolower($aturan->nama_produk)]
                        ?? null;
                    if ($matchedProd) {
                        $aturan->update([
                            'barang_id' => $matchedProd->id,
                            'nama_produk' => $matchedProd->nama_barang,
                        ]);
                    }

                    foreach ($aturan->bahans as $bh) {
                        $matchedBahan = $createdBahanByName[strtolower(trim($bh->nama_bahan))]
                            ?? $createdPrimaryByStdName[strtolower(trim($bh->nama_bahan))]
                            ?? null;
                        if ($matchedBahan) {
                            $bh->update([
                                'bahan_barang_id' => $matchedBahan->id,
                                'nama_bahan' => $matchedBahan->nama_barang,
                            ]);
                        }
                    }
                }

                // 4. Hubungkan ulang barang_id pada barang_keluar_items & permintaan_barang_items lama berdasarkan nama produk
                foreach (['barang_keluar_items', 'permintaan_barang_items'] as $tbl) {
                    $rows = DB::table($tbl)->whereNull('barang_id')->get(['id', 'nama_barang']);
                    foreach ($rows as $row) {
                        $std = strtolower($this->standardizeName((string) $row->nama_barang));
                        if (isset($createdPrimaryByStdName[$std])) {
                            DB::table($tbl)->where('id', $row->id)->update([
                                'barang_id' => $createdPrimaryByStdName[$std]->id,
                            ]);
                        }
                    }
                }
            });
        });
    }

    protected function seedExpiredBatches(Barang $barang, array $batches, string $tglMasuk): void
    {
        if (empty($batches)) {
            return;
        }

        // Hanya buat catatan multi-batch di barang_masuks jika ada > 1 batch expired ATAU ada stok awal > 0
        if (count($batches) > 1) {
            $running = 0;
            foreach ($batches as $idx => $b) {
                $qtyBatch = $b['qty'] ?? ($idx === 0 ? (int) $barang->jumlah : 0);
                BarangMasuk::create([
                    'barang_id' => $barang->id,
                    'jumlah_masuk' => $qtyBatch,
                    'stok_sebelum' => $running,
                    'stok_sesudah' => $running + $qtyBatch,
                    'tanggal_masuk' => $tglMasuk,
                    'tanggal_expired' => $b['date'],
                    'sumber_masuk' => BarangMasuk::SUMBER_STOK_AWAL,
                    'supplier' => $barang->supplier ?: 'Gudang Pusat',
                    'keterangan' => 'Import Stok 9 Des 2026 (Batch Exp ' . $b['label'] . ($b['qty'] ? " — {$b['qty']} pcs" : '') . ')',
                    'pic' => 'Admin Gudang Pusat',
                ]);
                $running += $qtyBatch;
            }
        } elseif ((int) $barang->jumlah > 0) {
            BarangMasuk::create([
                'barang_id' => $barang->id,
                'jumlah_masuk' => (int) $barang->jumlah,
                'stok_sebelum' => 0,
                'stok_sesudah' => (int) $barang->jumlah,
                'tanggal_masuk' => $tglMasuk,
                'tanggal_expired' => $batches[0]['date'],
                'sumber_masuk' => BarangMasuk::SUMBER_STOK_AWAL,
                'supplier' => $barang->supplier ?: 'Gudang Pusat',
                'keterangan' => 'Import Stok 9 Des 2026',
                'pic' => 'Admin Gudang Pusat',
            ]);
        }
    }

    protected function standardizeName(string $name): string
    {
        $trimmed = trim($name);
        $extraMap = [
            'LGNC' => 'HSK Secret Linghtening Night Cream',
            'BTMO' => 'Bio Gel (BTMO)',
            'BMO LOTION' => 'BMO Lotion',
        ];
        foreach ($extraMap as $k => $v) {
            if (strcasecmp($trimmed, $k) === 0) {
                return $v;
            }
        }

        return PerencanaanStok::standardizeProductName($trimmed);
    }

    protected function standardizeKategori(string $kat): string
    {
        $trimmed = trim($kat);
        $map = [
            'masker' => 'Masker',
            'bahan racik' => 'Bahan Racik',
            'lgnc' => 'Cream Malam',
        ];

        $lower = strtolower($trimmed);
        if (isset($map[$lower])) {
            return $map[$lower];
        }

        return PerencanaanStok::standardizeKategori($trimmed, 'Lainnya');
    }

    protected function normalizeKontak(string $kontak): string
    {
        $k = trim($kontak);
        if ($k === '' || $k === '-') {
            return '';
        }
        // Tambahkan angka 0 di depan jika nomor HP Excel kehilangan nol depan (mis. 81212348180 -> 081212348180)
        if (preg_match('/^8\d{8,13}$/', $k)) {
            return '0' . $k;
        }

        return $k;
    }

    protected function parsePrice(string $raw): float
    {
        $clean = trim($raw);
        if ($clean === '' || $clean === '-') {
            return 0.0;
        }
        // Format Excel numeric raw (mis. 100000) atau format teks "Rp100.000"
        if (is_numeric($clean)) {
            return (float) $clean;
        }
        $digits = preg_replace('/[^0-9]/', '', $clean);

        return $digits !== '' ? (float) $digits : 0.0;
    }

    protected function parseExpiredBatches(array $rawValues): array
    {
        $batches = [];
        foreach ($rawValues as $raw) {
            $val = trim((string) $raw);
            if ($val === '' || $val === '-') {
                continue;
            }

            // 1. Format "5/2028 (57)" atau "07/2028 (61)" atau "5/2028"
            if (preg_match('/^(\d{1,2})\s*\/\s*(\d{4})(?:\s*\(\s*(\d+)\s*\))?/', $val, $m)) {
                $month = max(1, min(12, (int) $m[1]));
                $year = (int) $m[2];
                $qty = isset($m[3]) && $m[3] !== '' ? (int) $m[3] : null;
                $date = sprintf('%04d-%02d-01', $year, $month);
                $batches[] = [
                    'date' => $date,
                    'label' => "{$month}/{$year}",
                    'qty' => $qty,
                ];
                continue;
            }

            // 2. Format Excel serial date (mis. 46966 -> 2028-08-01)
            if (is_numeric($val) && (float) $val > 30000 && (float) $val < 70000) {
                $dt = Carbon::create(1899, 12, 30)->addDays((int) round((float) $val));
                $batches[] = [
                    'date' => $dt->format('Y-m-d'),
                    'label' => $dt->format('n/Y'),
                    'qty' => null,
                ];
                continue;
            }

            // 3. Format ISO / tanggal teks (mis. 2028-09-01)
            try {
                $dt = Carbon::parse($val);
                $batches[] = [
                    'date' => $dt->format('Y-m-d'),
                    'label' => $dt->format('n/Y'),
                    'qty' => null,
                ];
            } catch (\Throwable) {
                // Abaikan format tidak valid
            }
        }

        // Urutkan FEFO (expired terdekat di posisi pertama)
        usort($batches, fn ($a, $b) => strcmp($a['date'], $b['date']));

        return $batches;
    }

    protected function parseXlsx(string $xlsxPath): array
    {
        $zip = new ZipArchive();
        if ($zip->open($xlsxPath) !== true) {
            throw new \RuntimeException("Gagal membuka file Excel: {$xlsxPath}");
        }

        $sharedStrings = [];
        if (($ssStr = $zip->getFromName('xl/sharedStrings.xml')) !== false) {
            $ssXml = simplexml_load_string($ssStr);
            foreach ($ssXml->si as $si) {
                $text = '';
                if (isset($si->t)) {
                    $text = (string) $si->t;
                } elseif (isset($si->r)) {
                    foreach ($si->r as $r) {
                        $text .= (string) $r->t;
                    }
                }
                $sharedStrings[] = $text;
            }
        }

        $stylesXml = simplexml_load_string($zip->getFromName('xl/styles.xml'));
        $fills = [];
        foreach ($stylesXml->fills->fill as $fill) {
            $rgb = null;
            if (isset($fill->patternFill)) {
                $pt = (string) $fill->patternFill['patternType'];
                if ($pt && $pt !== 'none' && isset($fill->patternFill->fgColor['rgb'])) {
                    $rgb = strtoupper((string) $fill->patternFill->fgColor['rgb']);
                }
            }
            $fills[] = $rgb;
        }

        $xfFill = [];
        foreach ($stylesXml->cellXfs->xf as $xf) {
            $xfFill[] = $fills[(int) $xf['fillId']] ?? null;
        }

        $sheetXml = simplexml_load_string($zip->getFromName('xl/worksheets/sheet1.xml'));
        $currentKategori = 'Pembersih';
        $result = [];

        foreach ($sheetXml->sheetData->row as $row) {
            $rNum = (int) $row['r'];
            if ($rNum <= 4) {
                continue;
            }

            $cols = [];
            $colColors = [];
            foreach ($row->c as $c) {
                $ref = (string) $c['r'];
                preg_match('/^([A-Z]+)/', $ref, $m);
                $col = $m[1];
                $t = (string) $c['t'];
                $s = isset($c['s']) ? (int) $c['s'] : 0;

                if ($t === 's') {
                    $val = $sharedStrings[(int) $c->v] ?? '';
                } elseif ($t === 'inlineStr') {
                    $val = (string) $c->is->t;
                } else {
                    $val = isset($c->v) ? (string) $c->v : '';
                }
                $cols[$col] = trim($val);
                if (! empty($xfFill[$s])) {
                    $colColors[$col] = $xfFill[$s];
                }
            }

            $no = $cols['A'] ?? '';
            $nama = $cols['B'] ?? '';

            // Baris header kategori (mis. "Pembersih" di kolom A atau "Sabun" di kolom B dengan kolom A kosong)
            if ($no !== '' && ! is_numeric($no) && $nama === '') {
                $currentKategori = $no;
                continue;
            }
            if ($no === '' && $nama !== '') {
                $currentKategori = $nama;
                continue;
            }

            if (! is_numeric($no) || $nama === '') {
                continue;
            }

            $colorB = $colColors['B'] ?? ($colColors['A'] ?? '');
            $isRed = false;
            $isYellow = false;

            if ($colorB && preg_match('/^[0-9A-F]{6,8}$/', $colorB)) {
                $hex = substr($colorB, -6);
                $r = hexdec(substr($hex, 0, 2));
                $g = hexdec(substr($hex, 2, 2));
                $b = hexdec(substr($hex, 4, 2));
                if ($r >= 180 && $g <= 130 && $b <= 130) {
                    $isRed = true;
                } elseif ($r >= 220 && $g >= 220 && $b <= 80) {
                    $isYellow = true;
                }
            }

            $result[] = [
                'no' => (int) $no,
                'nama' => $nama,
                'kategori' => $currentKategori,
                'rata3' => $cols['C'] ?? '0',
                'rata2' => $cols['D'] ?? '0',
                'rata1' => $cols['E'] ?? '0',
                'non_racik' => $cols['F'] ?? '',
                'belum_racik' => $cols['G'] ?? '',
                'racik' => $cols['H'] ?? '',
                'total_stok' => ($cols['I'] ?? '') !== '' ? $cols['I'] : (($cols['H'] ?? '') !== '' ? $cols['H'] : '0'),
                'exp1' => $cols['J'] ?? '',
                'exp2' => $cols['K'] ?? '',
                'exp3' => $cols['L'] ?? '',
                'exp4' => $cols['M'] ?? '',
                'distributor' => $cols['N'] ?? '',
                'kontak' => $cols['O'] ?? '',
                'unit_price' => $cols['P'] ?? '',
                'is_red' => $isRed,
                'is_yellow' => $isYellow,
            ];
        }

        $zip->close();

        return $result;
    }
}
