<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Barang;
use App\Models\BarangKeluar;
use App\Models\PerencanaanStok;
use App\Models\PermintaanBarang;
use App\Models\PermintaanBarangItem;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class PermintaanBarangController extends Controller
{
    /**
     * Katalog kategori & produk terurut baku sesuai Stok Gudang Pusat (sama dengan /admin/kelola-permintaan/tambah)
     */
    public function katalog(Request $request): JsonResponse
    {
        $tanggal = $request->query('tanggal');
        $katalog = BarangKeluar::getKatalogStokGudangPusat($tanggal ?: null);

        $produkRingkas = array_map(fn ($p) => [
            'key' => $p['key'],
            'barang_id' => $p['barang_id'],
            'no' => $p['no'],
            'nama_barang' => $p['nama_barang'],
            'kategori' => PerencanaanStok::standardizeKategori($p['kategori'], 'Lainnya'),
        ], $katalog['produk']);

        return response()->json([
            'success' => true,
            'kategoris' => $katalog['kategoris'],
            'urutan_kategori' => BarangKeluar::getUrutanKategori(),
            'produk' => $produkRingkas,
        ]);
    }

    /**
     * List Permintaan Barang
     */
    public function index(Request $request): JsonResponse
    {
        $user = Auth::guard('api')->user();

        $query = PermintaanBarang::with('items.barang');

        // Jika cabang, hanya lihat permintaan dari cabangnya
        // (Apotek Cianjur mencakup Apotek Cianjur & Ruang Facial; Gudang Bandung mencakup Gudang Bandung & HSK BANDUNG)
        if ($user && $user->role !== 'superadmin' && $user->role !== 'gudang_pusat') {
            if (strcasecmp((string) $user->cabang, 'Apotek Cianjur') === 0) {
                $query->where(function ($q) use ($user) {
                    $q->whereIn('cabang', ['Apotek Cianjur', 'Ruang Facial'])
                        ->orWhere('user_id', $user->id);
                });
            } elseif (strcasecmp((string) $user->cabang, 'Gudang Bandung') === 0 || strcasecmp((string) $user->email, 'gudangbandung@wms.com') === 0) {
                $query->where(function ($q) use ($user) {
                    $q->whereIn('cabang', ['Gudang Bandung', 'HSK BANDUNG'])
                        ->orWhere('user_id', $user->id);
                });
            } else {
                $query->where(function ($q) use ($user) {
                    $q->where('cabang', $user->cabang)
                        ->orWhere('user_id', $user->id);
                });
            }
        }

        if ($request->search) {
            $term = "%{$request->search}%";
            $query->where(function ($q) use ($term) {
                $q->where('no_surat', 'like', $term)
                    ->orWhere('cabang', 'like', $term)
                    ->orWhere('pic', 'like', $term);
            });
        }

        $list = $query->orderBy('tanggal_permintaan', 'desc')->orderBy('id', 'desc')->get();

        // Pastikan tiap item membawa kategori yang sudah terstandarisasi
        $list->each(function (PermintaanBarang $p) {
            $p->items->each(function (PermintaanBarangItem $it) {
                $it->kategori = PerencanaanStok::standardizeKategori($it->kategori ?: $it->barang?->kategori, 'Lainnya');
            });
        });

        return response()->json([
            'success' => true,
            'data' => $list,
        ]);
    }

    /**
     * Generate Next No Surat Permintaan
     */
    public function nextNoSurat(Request $request): JsonResponse
    {
        $tanggal = $request->query('tanggal', now()->format('Y-m-d'));
        $noSurat = PermintaanBarang::generateNoSurat($tanggal);

        return response()->json([
            'success' => true,
            'no_surat' => $noSurat,
        ]);
    }

    /**
     * Siapkan & urutkan item berdasarkan urutan kategori Stok Gudang Pusat (TIDAK mengurangi stok barang)
     */
    protected function prepareSortedItems(array $rawItems): array
    {
        $barangIds = collect($rawItems)->pluck('barang_id')->filter()->unique()->values();
        $barangsById = $barangIds->isNotEmpty()
            ? Barang::whereIn('id', $barangIds)->get()->keyBy('id')
            : collect();

        $normalized = [];
        foreach ($rawItems as $it) {
            $bId = ! empty($it['barang_id']) ? (int) $it['barang_id'] : null;
            $kat = trim((string) ($it['kategori'] ?? ''));
            if ($kat === '' && $bId && $barangsById->has($bId)) {
                $kat = (string) ($barangsById->get($bId)->kategori ?? '');
            }
            if ($kat === '') {
                $stdName = PerencanaanStok::standardizeProductName((string) $it['nama_barang']);
                $kat = (string) (PerencanaanStok::where('nama_barang', $stdName)
                    ->orWhere('nama_barang', $it['nama_barang'])
                    ->value('kategori') ?? '');
            }

            $normalized[] = [
                'barang_id' => $bId,
                'nama_barang' => trim((string) $it['nama_barang']),
                'kategori' => PerencanaanStok::standardizeKategori($kat, 'Lainnya'),
                'jumlah' => (int) $it['jumlah'],
                'keterangan' => isset($it['keterangan']) ? trim((string) $it['keterangan']) : null,
            ];
        }

        return BarangKeluar::sortItemsByKategori($normalized);
    }

    /**
     * Store Permintaan Barang (tidak mengurangi stok barang)
     */
    public function store(Request $request): JsonResponse
    {
        $user = Auth::guard('api')->user();

        $validated = $request->validate([
            'tanggal_permintaan' => 'required|date',
            'no_surat' => 'required|string|max:100|unique:permintaan_barangs,no_surat',
            'cabang' => 'required|string|max:150',
            'pic' => 'required|string|max:100',
            'items' => 'required|array|min:1',
            'items.*.barang_id' => 'nullable|integer',
            'items.*.nama_barang' => 'required|string|max:150',
            'items.*.kategori' => 'nullable|string|max:100',
            'items.*.jumlah' => 'required|integer|min:1',
            'items.*.keterangan' => 'nullable|string|max:255',
        ]);

        $sortedItems = $this->prepareSortedItems($validated['items']);

        return DB::transaction(function () use ($validated, $sortedItems, $user) {
            $totalQty = collect($sortedItems)->sum('jumlah');

            $permintaan = PermintaanBarang::create([
                'tanggal_permintaan' => $validated['tanggal_permintaan'],
                'no_surat' => $validated['no_surat'],
                'cabang' => $validated['cabang'],
                'pic' => $validated['pic'],
                'jumlah_barang' => $totalQty,
                'status' => 'Menunggu',
                'user_id' => $user?->id,
            ]);

            foreach ($sortedItems as $it) {
                PermintaanBarangItem::create([
                    'permintaan_barang_id' => $permintaan->id,
                    'barang_id' => $it['barang_id'],
                    'nama_barang' => $it['nama_barang'],
                    'kategori' => $it['kategori'],
                    'jumlah' => (int) $it['jumlah'],
                    'satuan' => 'pcs',
                    'catatan' => $it['keterangan'] ?: null,
                ]);
            }

            return response()->json([
                'success' => true,
                'message' => 'Surat Permintaan Barang berhasil disimpan (terurut kategori & tidak mengurangi stok).',
                'data' => $permintaan->load('items.barang'),
            ], 201);
        });
    }

    /**
     * Update Permintaan Barang (tidak mengurangi stok barang)
     */
    public function update(Request $request, int $id): JsonResponse
    {
        $permintaan = PermintaanBarang::findOrFail($id);

        $validated = $request->validate([
            'tanggal_permintaan' => 'required|date',
            'no_surat' => 'required|string|max:100|unique:permintaan_barangs,no_surat,' . $id,
            'cabang' => 'required|string|max:150',
            'pic' => 'required|string|max:100',
            'items' => 'required|array|min:1',
            'items.*.barang_id' => 'nullable|integer',
            'items.*.nama_barang' => 'required|string|max:150',
            'items.*.kategori' => 'nullable|string|max:100',
            'items.*.jumlah' => 'required|integer|min:1',
            'items.*.keterangan' => 'nullable|string|max:255',
        ]);

        $sortedItems = $this->prepareSortedItems($validated['items']);

        return DB::transaction(function () use ($permintaan, $validated, $sortedItems) {
            $totalQty = collect($sortedItems)->sum('jumlah');

            $permintaan->update([
                'tanggal_permintaan' => $validated['tanggal_permintaan'],
                'no_surat' => $validated['no_surat'],
                'cabang' => $validated['cabang'],
                'pic' => $validated['pic'],
                'jumlah_barang' => $totalQty,
            ]);

            // Replace items
            $permintaan->items()->delete();

            foreach ($sortedItems as $it) {
                PermintaanBarangItem::create([
                    'permintaan_barang_id' => $permintaan->id,
                    'barang_id' => $it['barang_id'],
                    'nama_barang' => $it['nama_barang'],
                    'kategori' => $it['kategori'],
                    'jumlah' => (int) $it['jumlah'],
                    'satuan' => 'pcs',
                    'catatan' => $it['keterangan'] ?: null,
                ]);
            }

            return response()->json([
                'success' => true,
                'message' => 'Surat Permintaan Barang berhasil diperbarui.',
                'data' => $permintaan->load('items.barang'),
            ]);
        });
    }

    /**
     * Show single record
     */
    public function show(int $id): JsonResponse
    {
        $data = PermintaanBarang::with('items.barang')->findOrFail($id);

        return response()->json([
            'success' => true,
            'data' => $data,
        ]);
    }

    /**
     * Delete record
     */
    public function destroy(int $id): JsonResponse
    {
        $record = PermintaanBarang::findOrFail($id);
        $record->delete();

        return response()->json([
            'success' => true,
            'message' => 'Surat Permintaan Barang berhasil dihapus.',
        ]);
    }
}
