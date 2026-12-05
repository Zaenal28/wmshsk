<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Barang;
use App\Models\MarketplaceOrder;
use App\Models\MarketplaceOrderItem;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class MarketplaceOrderController extends Controller
{
    /**
     * Pastikan hanya akun role marketplace (marketplace@wms.com) yang bisa mengakses
     */
    protected function authorizeMarketplace(): ?JsonResponse
    {
        $user = Auth::guard('api')->user();
        if (! $user || ($user->role !== 'marketplace' && strtolower($user->email) !== 'marketplace@wms.com')) {
            return response()->json([
                'success' => false,
                'message' => 'Akses ditolak. Halaman ini khusus untuk akun Marketplace.',
            ], 403);
        }

        return null;
    }

    /**
     * Daftar master produk untuk dipilih saat packing (hanya baca, tidak memotong stok gudang)
     */
    public function products(Request $request): JsonResponse
    {
        if ($denied = $this->authorizeMarketplace()) {
            return $denied;
        }

        $products = Barang::query()
            ->select(['id', 'no', 'nama_barang', 'kategori', 'satuan'])
            ->orderBy('nama_barang', 'asc')
            ->get()
            ->unique(fn ($b) => strtolower(trim($b->nama_barang)))
            ->values();

        return response()->json([
            'success' => true,
            'data' => $products,
        ]);
    }

    /**
     * Cek apakah nomor resi sudah pernah dicatat (untuk mencegah dobel scan barcode)
     */
    public function checkResi(Request $request): JsonResponse
    {
        if ($denied = $this->authorizeMarketplace()) {
            return $denied;
        }

        $noResi = trim((string) $request->query('no_resi', ''));
        $ignoreId = $request->query('ignore_id');

        if ($noResi === '') {
            return response()->json(['success' => true, 'exists' => false]);
        }

        $existing = MarketplaceOrder::query()
            ->where('no_resi', $noResi)
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', (int) $ignoreId))
            ->first(['id', 'tanggal', 'nama_penerima', 'kota', 'marketplace', 'ekspedisi', 'no_resi']);

        return response()->json([
            'success' => true,
            'exists' => (bool) $existing,
            'existing' => $existing,
        ]);
    }

    /**
     * List data pengiriman marketplace dengan pagination & filter (ringan untuk jangka panjang)
     */
    public function index(Request $request): JsonResponse
    {
        if ($denied = $this->authorizeMarketplace()) {
            return $denied;
        }

        $query = MarketplaceOrder::query()
            ->with('items')
            ->orderBy('tanggal', 'desc')
            ->orderBy('id', 'desc');

        if ($search = trim((string) $request->query('search', ''))) {
            $term = "%{$search}%";
            $query->where(function ($q) use ($term) {
                $q->where('no_resi', 'like', $term)
                    ->orWhere('nama_penerima', 'like', $term)
                    ->orWhere('kota', 'like', $term)
                    ->orWhere('alamat', 'like', $term)
                    ->orWhere('marketplace', 'like', $term)
                    ->orWhere('ekspedisi', 'like', $term)
                    ->orWhereHas('items', fn ($sub) => $sub->where('nama_barang', 'like', $term));
            });
        }

        if ($mp = trim((string) $request->query('marketplace', ''))) {
            $query->where('marketplace', $mp);
        }

        if ($eksp = trim((string) $request->query('ekspedisi', ''))) {
            $query->where('ekspedisi', $eksp);
        }

        if ($dari = $request->query('tanggal_dari')) {
            $query->whereDate('tanggal', '>=', $dari);
        }

        if ($sampai = $request->query('tanggal_sampai')) {
            $query->whereDate('tanggal', '<=', $sampai);
        }

        $perPage = min(max((int) $request->query('per_page', 20), 5), 100);
        $paginated = $query->paginate($perPage);

        // Ringkasan cepat hari ini & total keseluruhan
        $today = now()->toDateString();
        $stats = [
            'hari_ini_paket' => MarketplaceOrder::whereDate('tanggal', $today)->count(),
            'hari_ini_pcs' => (int) MarketplaceOrder::whereDate('tanggal', $today)->sum('total_jumlah'),
            'total_paket' => MarketplaceOrder::count(),
            'total_pcs' => (int) MarketplaceOrder::sum('total_jumlah'),
        ];

        return response()->json([
            'success' => true,
            'data' => $paginated->items(),
            'meta' => [
                'current_page' => $paginated->currentPage(),
                'last_page' => $paginated->lastPage(),
                'per_page' => $paginated->perPage(),
                'total' => $paginated->total(),
            ],
            'stats' => $stats,
        ]);
    }

    /**
     * Simpan transaksi order marketplace baru (termasuk 2 foto terpisah: foto_resi & foto_barang)
     */
    public function store(Request $request): JsonResponse
    {
        if ($denied = $this->authorizeMarketplace()) {
            return $denied;
        }

        $validated = $request->validate([
            'tanggal' => 'required|date',
            'nama_penerima' => 'required|string|max:150',
            'kota' => 'required|string|max:120',
            'alamat' => 'nullable|string|max:1000',
            'marketplace' => 'required|string|max:80',
            'ekspedisi' => 'required|string|max:80',
            'no_resi' => 'required|string|max:120',
            'catatan' => 'nullable|string|max:1000',
            'foto_resi' => 'nullable|image|mimes:jpeg,jpg,png,webp|max:8192',
            'foto_barang' => 'nullable|image|mimes:jpeg,jpg,png,webp|max:8192',
            'items' => 'required',
        ]);

        $items = $this->parseItems($request->input('items'));
        if (empty($items)) {
            return response()->json([
                'success' => false,
                'message' => 'Minimal masukkan 1 barang pesanan.',
            ], 422);
        }

        $noResi = trim($validated['no_resi']);
        $forceDuplicate = $request->boolean('force_duplicate', false);
        if (! $forceDuplicate && MarketplaceOrder::where('no_resi', $noResi)->exists()) {
            return response()->json([
                'success' => false,
                'code' => 'DUPLICATE_RESI',
                'message' => "Nomor resi '{$noResi}' sudah pernah tercatat sebelumnya.",
            ], 422);
        }

        $user = Auth::guard('api')->user();
        $folder = 'marketplace/' . Carbon::parse($validated['tanggal'])->format('Y/m');

        $fotoResiPath = null;
        if ($request->hasFile('foto_resi')) {
            $ext = $request->file('foto_resi')->getClientOriginalExtension() ?: 'jpg';
            $filename = 'resi-' . Str::slug(Str::limit($noResi, 30, '')) . '-' . time() . '-' . Str::random(4) . '.' . $ext;
            $fotoResiPath = $request->file('foto_resi')->storeAs($folder, $filename, 'public');
        }

        $fotoBarangPath = null;
        if ($request->hasFile('foto_barang')) {
            $ext = $request->file('foto_barang')->getClientOriginalExtension() ?: 'jpg';
            $filename = 'barang-' . Str::slug(Str::limit($noResi, 30, '')) . '-' . time() . '-' . Str::random(4) . '.' . $ext;
            $fotoBarangPath = $request->file('foto_barang')->storeAs($folder, $filename, 'public');
        }

        $order = DB::transaction(function () use ($validated, $items, $noResi, $fotoResiPath, $fotoBarangPath, $user) {
            $totalJumlah = collect($items)->sum('jumlah');

            $created = MarketplaceOrder::create([
                'tanggal' => $validated['tanggal'],
                'nama_penerima' => trim($validated['nama_penerima']),
                'kota' => trim($validated['kota']),
                'alamat' => ! empty($validated['alamat']) ? trim($validated['alamat']) : null,
                'marketplace' => trim($validated['marketplace']),
                'ekspedisi' => trim($validated['ekspedisi']),
                'no_resi' => $noResi,
                'foto_resi' => $fotoResiPath,
                'foto_barang' => $fotoBarangPath,
                'total_jumlah' => $totalJumlah,
                'catatan' => ! empty($validated['catatan']) ? trim($validated['catatan']) : null,
                'pic' => $user?->name ?? 'Admin Marketplace',
                'user_id' => $user?->id,
            ]);

            foreach ($items as $it) {
                MarketplaceOrderItem::create([
                    'marketplace_order_id' => $created->id,
                    'barang_id' => $it['barang_id'] ?? null,
                    'nama_barang' => $it['nama_barang'],
                    'jumlah' => $it['jumlah'],
                ]);
            }

            return $created->load('items');
        });

        return response()->json([
            'success' => true,
            'message' => "Data pengiriman '{$order->nama_penerima}' (Resi: {$order->no_resi}) berhasil disimpan!",
            'data' => $order,
        ], 201);
    }

    /**
     * Perbarui data order marketplace (termasuk ganti foto jika diupload ulang)
     */
    public function update(Request $request, int $id): JsonResponse
    {
        if ($denied = $this->authorizeMarketplace()) {
            return $denied;
        }

        $order = MarketplaceOrder::with('items')->findOrFail($id);

        $validated = $request->validate([
            'tanggal' => 'required|date',
            'nama_penerima' => 'required|string|max:150',
            'kota' => 'required|string|max:120',
            'alamat' => 'nullable|string|max:1000',
            'marketplace' => 'required|string|max:80',
            'ekspedisi' => 'required|string|max:80',
            'no_resi' => 'required|string|max:120',
            'catatan' => 'nullable|string|max:1000',
            'foto_resi' => 'nullable|image|mimes:jpeg,jpg,png,webp|max:8192',
            'foto_barang' => 'nullable|image|mimes:jpeg,jpg,png,webp|max:8192',
            'items' => 'required',
        ]);

        $items = $this->parseItems($request->input('items'));
        if (empty($items)) {
            return response()->json([
                'success' => false,
                'message' => 'Minimal masukkan 1 barang pesanan.',
            ], 422);
        }

        $noResi = trim($validated['no_resi']);
        $folder = 'marketplace/' . Carbon::parse($validated['tanggal'])->format('Y/m');

        $fotoResiPath = $order->foto_resi;
        if ($request->hasFile('foto_resi')) {
            if ($fotoResiPath && Storage::disk('public')->exists($fotoResiPath)) {
                Storage::disk('public')->delete($fotoResiPath);
            }
            $ext = $request->file('foto_resi')->getClientOriginalExtension() ?: 'jpg';
            $filename = 'resi-' . Str::slug(Str::limit($noResi, 30, '')) . '-' . time() . '-' . Str::random(4) . '.' . $ext;
            $fotoResiPath = $request->file('foto_resi')->storeAs($folder, $filename, 'public');
        }

        $fotoBarangPath = $order->foto_barang;
        if ($request->hasFile('foto_barang')) {
            if ($fotoBarangPath && Storage::disk('public')->exists($fotoBarangPath)) {
                Storage::disk('public')->delete($fotoBarangPath);
            }
            $ext = $request->file('foto_barang')->getClientOriginalExtension() ?: 'jpg';
            $filename = 'barang-' . Str::slug(Str::limit($noResi, 30, '')) . '-' . time() . '-' . Str::random(4) . '.' . $ext;
            $fotoBarangPath = $request->file('foto_barang')->storeAs($folder, $filename, 'public');
        }

        DB::transaction(function () use ($order, $validated, $items, $noResi, $fotoResiPath, $fotoBarangPath) {
            $order->update([
                'tanggal' => $validated['tanggal'],
                'nama_penerima' => trim($validated['nama_penerima']),
                'kota' => trim($validated['kota']),
                'alamat' => ! empty($validated['alamat']) ? trim($validated['alamat']) : null,
                'marketplace' => trim($validated['marketplace']),
                'ekspedisi' => trim($validated['ekspedisi']),
                'no_resi' => $noResi,
                'foto_resi' => $fotoResiPath,
                'foto_barang' => $fotoBarangPath,
                'total_jumlah' => collect($items)->sum('jumlah'),
                'catatan' => ! empty($validated['catatan']) ? trim($validated['catatan']) : null,
            ]);

            $order->items()->delete();
            foreach ($items as $it) {
                MarketplaceOrderItem::create([
                    'marketplace_order_id' => $order->id,
                    'barang_id' => $it['barang_id'] ?? null,
                    'nama_barang' => $it['nama_barang'],
                    'jumlah' => $it['jumlah'],
                ]);
            }
        });

        return response()->json([
            'success' => true,
            'message' => "Data pengiriman '{$order->nama_penerima}' berhasil diperbarui.",
            'data' => $order->fresh('items'),
        ]);
    }

    /**
     * Hapus transaksi sekaligus bersihkan file foto dari storage disk
     */
    public function destroy(int $id): JsonResponse
    {
        if ($denied = $this->authorizeMarketplace()) {
            return $denied;
        }

        $order = MarketplaceOrder::findOrFail($id);

        if ($order->foto_resi && Storage::disk('public')->exists($order->foto_resi)) {
            Storage::disk('public')->delete($order->foto_resi);
        }
        if ($order->foto_barang && Storage::disk('public')->exists($order->foto_barang)) {
            Storage::disk('public')->delete($order->foto_barang);
        }

        $resi = $order->no_resi;
        $order->delete();

        return response()->json([
            'success' => true,
            'message' => "Data resi '{$resi}' berhasil dihapus.",
        ]);
    }

    /**
     * Export data pengiriman marketplace (sesuai filter) ke format Excel (.xls)
     */
    public function export(Request $request)
    {
        if ($denied = $this->authorizeMarketplace()) {
            return $denied;
        }

        $query = MarketplaceOrder::query()
            ->with('items')
            ->orderBy('tanggal', 'desc')
            ->orderBy('id', 'desc');

        if ($search = trim((string) $request->query('search', ''))) {
            $term = "%{$search}%";
            $query->where(function ($q) use ($term) {
                $q->where('no_resi', 'like', $term)
                    ->orWhere('nama_penerima', 'like', $term)
                    ->orWhere('kota', 'like', $term)
                    ->orWhere('marketplace', 'like', $term)
                    ->orWhere('ekspedisi', 'like', $term);
            });
        }

        if ($mp = trim((string) $request->query('marketplace', ''))) {
            $query->where('marketplace', $mp);
        }
        if ($eksp = trim((string) $request->query('ekspedisi', ''))) {
            $query->where('ekspedisi', $eksp);
        }
        if ($dari = $request->query('tanggal_dari')) {
            $query->whereDate('tanggal', '>=', $dari);
        }
        if ($sampai = $request->query('tanggal_sampai')) {
            $query->whereDate('tanggal', '<=', $sampai);
        }

        $orders = $query->get();

        $rowsHtml = '';
        foreach ($orders as $idx => $o) {
            $barangStr = $o->items
                ->map(fn ($it) => e($it->nama_barang) . ' (x' . (int) $it->jumlah . ')')
                ->implode('<br>');

            $rowsHtml .= '<tr>'
                . '<td>' . ($idx + 1) . '</td>'
                . '<td>' . e($o->tanggal ? $o->tanggal->format('d/m/Y') : '-') . '</td>'
                . '<td style="mso-number-format:\'@\';">' . e($o->no_resi) . '</td>'
                . '<td>' . e($o->marketplace) . '</td>'
                . '<td>' . e($o->ekspedisi) . '</td>'
                . '<td style="text-align:left;">' . e($o->nama_penerima) . '</td>'
                . '<td style="text-align:left;">' . e($o->kota) . '</td>'
                . '<td style="text-align:left;">' . e($o->alamat ?: '-') . '</td>'
                . '<td style="text-align:left;">' . $barangStr . '</td>'
                . '<td>' . (int) $o->total_jumlah . '</td>'
                . '<td>' . ($o->foto_resi ? 'Ada' : '-') . '</td>'
                . '<td>' . ($o->foto_barang ? 'Ada' : '-') . '</td>'
                . '<td style="text-align:left;">' . e($o->catatan ?: '-') . '</td>'
                . '</tr>';
        }

        $html = '<!DOCTYPE html><html><head><meta charset="utf-8"><style>'
            . 'table{border-collapse:collapse;font-family:Calibri,Arial,sans-serif;font-size:11pt;}'
            . 'th,td{border:1px solid #000;padding:5px 7px;text-align:center;vertical-align:middle;}'
            . 'th{background-color:#E2EFDA;font-weight:bold;}'
            . '</style></head><body><table>'
            . '<tr><td colspan="13" style="font-size:14pt;font-weight:bold;border:none;padding:10px;">DATA PENGIRIMAN MARKETPLACE</td></tr>'
            . '<thead><tr>'
            . '<th>No</th><th>Tanggal</th><th>No. Resi</th><th>Marketplace</th><th>Ekspedisi</th>'
            . '<th>Nama Penerima</th><th>Kota</th><th>Alamat</th><th>Daftar Barang</th><th>Total Qty</th>'
            . '<th>Foto Resi</th><th>Foto Barang</th><th>Catatan</th>'
            . '</tr></thead><tbody>' . $rowsHtml . '</tbody></table></body></html>';

        $filename = 'Data-Marketplace-' . now()->format('Y-m-d') . '.xls';

        return response($html, 200, [
            'Content-Type' => 'application/vnd.ms-excel; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Cache-Control' => 'max-age=0',
        ]);
    }

    /**
     * Parse input items baik dari JSON string (multipart/form-data) maupun array
     */
    protected function parseItems(mixed $raw): array
    {
        $decoded = is_string($raw) ? json_decode($raw, true) : $raw;
        if (! is_array($decoded)) {
            return [];
        }

        $clean = [];
        foreach ($decoded as $row) {
            $nama = trim((string) ($row['nama_barang'] ?? ''));
            $qty = (int) ($row['jumlah'] ?? 0);
            if ($nama === '' || $qty <= 0) {
                continue;
            }
            $clean[] = [
                'barang_id' => ! empty($row['barang_id']) ? (int) $row['barang_id'] : null,
                'nama_barang' => $nama,
                'jumlah' => $qty,
            ];
        }

        return $clean;
    }
}
