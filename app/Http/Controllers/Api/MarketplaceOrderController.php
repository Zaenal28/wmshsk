<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Barang;
use App\Models\MarketplaceDailyVerification;
use App\Models\MarketplaceOrder;
use App\Models\MarketplaceOrderItem;
use App\Models\PerencanaanStok;
use Barryvdh\DomPDF\Facade\Pdf;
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
     * Ambil verifikasi petugas harian (Nama Packer, Nama Penginput Data, Foto Selfie Nuansa Gudang)
     * Default tanggal hari ini — otomatis kosong/reset saat berganti hari besok.
     */
    public function getDailyVerification(Request $request): JsonResponse
    {
        if ($denied = $this->authorizeMarketplace()) {
            return $denied;
        }

        $tanggal = $request->query('tanggal')
            ? Carbon::parse($request->query('tanggal'))->toDateString()
            : now()->toDateString();

        $verification = MarketplaceDailyVerification::whereDate('tanggal', $tanggal)->first();

        return response()->json([
            'success' => true,
            'tanggal' => $tanggal,
            'verified' => (bool) ($verification && $verification->nama_packer && $verification->nama_penginput && $verification->foto_selfie),
            'data' => $verification,
        ]);
    }

    /**
     * Simpan / perbarui verifikasi petugas packing harian (khusus tanggal hari ini / tanggal yang dipilih)
     */
    public function saveDailyVerification(Request $request): JsonResponse
    {
        if ($denied = $this->authorizeMarketplace()) {
            return $denied;
        }

        $validated = $request->validate([
            'tanggal' => 'nullable|date',
            'nama_packer' => 'required|string|max:150',
            'nama_penginput' => 'required|string|max:150',
            'foto_selfie' => 'nullable|image|mimes:jpeg,jpg,png,webp|max:8192',
        ], [
            'nama_packer.required' => 'Nama Packer wajib diisi.',
            'nama_penginput.required' => 'Nama Penginput Data wajib diisi.',
            'foto_selfie.image' => 'File foto selfie harus berupa gambar (JPG/PNG/WEBP).',
        ]);

        $tanggal = ! empty($validated['tanggal'])
            ? Carbon::parse($validated['tanggal'])->toDateString()
            : now()->toDateString();

        $existing = MarketplaceDailyVerification::whereDate('tanggal', $tanggal)->first();

        if (! $request->hasFile('foto_selfie') && ! $existing?->foto_selfie) {
            return response()->json([
                'success' => false,
                'message' => 'Foto selfie nuansa gudang wajib diambil untuk verifikasi petugas hari ini.',
            ], 422);
        }

        $fotoSelfiePath = $existing?->foto_selfie;
        if ($request->hasFile('foto_selfie')) {
            if ($fotoSelfiePath && Storage::disk('public')->exists($fotoSelfiePath)) {
                Storage::disk('public')->delete($fotoSelfiePath);
            }
            $folder = 'marketplace/verifikasi/' . Carbon::parse($tanggal)->format('Y/m');
            $ext = $request->file('foto_selfie')->getClientOriginalExtension() ?: 'jpg';
            $filename = 'selfie-' . $tanggal . '-' . time() . '-' . Str::random(4) . '.' . $ext;
            $fotoSelfiePath = $request->file('foto_selfie')->storeAs($folder, $filename, 'public');
        }

        $user = Auth::guard('api')->user();
        $namaPacker = trim($validated['nama_packer']);
        $namaPenginput = trim($validated['nama_penginput']);

        $verification = MarketplaceDailyVerification::updateOrCreate(
            ['tanggal' => $tanggal],
            [
                'nama_packer' => $namaPacker,
                'nama_penginput' => $namaPenginput,
                'foto_selfie' => $fotoSelfiePath,
                'waktu_verifikasi' => now(),
                'user_id' => $user?->id,
            ]
        );

        // Lengkapi data order pada tanggal yang sama yang belum memiliki nama packer/penginput
        MarketplaceOrder::whereDate('tanggal', $tanggal)
            ->where(function ($q) {
                $q->whereNull('nama_packer')->orWhere('nama_packer', '');
            })
            ->update([
                'nama_packer' => $namaPacker,
                'nama_penginput' => $namaPenginput,
            ]);

        return response()->json([
            'success' => true,
            'message' => 'Verifikasi petugas packing hari ini berhasil disimpan!',
            'tanggal' => $tanggal,
            'verified' => true,
            'data' => $verification,
        ]);
    }

    /**
     * Pencarian Kota/Kabupaten dan Kecamatan seluruh Indonesia (sumber: emsifa/api-wilayah-indonesia)
     */
    public function wilayah(Request $request): JsonResponse
    {
        if ($denied = $this->authorizeMarketplace()) {
            return $denied;
        }

        static $wilayahData = null;
        if ($wilayahData === null) {
            $path = database_path('data/wilayah_kota_kecamatan.json');
            $wilayahData = file_exists($path)
                ? (json_decode((string) file_get_contents($path), true) ?: [])
                : [];
        }

        $q = mb_strtolower(trim((string) $request->query('q', '')), 'UTF-8');
        $limit = min(max((int) $request->query('limit', 35), 5), 60);

        // Jika belum mengetik keyword, tampilkan daftar kota/kabupaten populer terlebih dahulu
        if ($q === '') {
            $defaults = [
                'cianjur', 'purwakarta', 'bandung', 'bandung barat', 'cimahi', 'sukabumi',
                'bogor', 'bekasi', 'depok', 'karawang', 'subang', 'garut', 'tasikmalaya',
                'jakarta selatan', 'jakarta pusat', 'jakarta barat', 'jakarta timur', 'jakarta utara',
                'tangerang', 'tangerang selatan', 'semarang', 'surabaya', 'yogyakarta',
            ];
            $results = [];
            foreach ($wilayahData as $row) {
                if (($row['t'] ?? '') !== 'k') {
                    continue;
                }
                $nameLower = mb_strtolower((string) ($row['n'] ?? ''), 'UTF-8');
                if (in_array($nameLower, $defaults, true)) {
                    $results[] = [
                        'type' => 'kota',
                        'nama' => $row['n'],
                        'label' => $row['l'],
                        'kota' => $row['l'],
                    ];
                }
            }

            return response()->json([
                'success' => true,
                'data' => array_slice($results, 0, $limit),
            ]);
        }

        $tokens = array_values(array_filter(preg_split('/[\s,]+/', $q)));
        $scored = [];

        foreach ($wilayahData as $row) {
            $haystack = (string) ($row['s'] ?? '');
            $allMatch = true;
            foreach ($tokens as $tok) {
                if (! str_contains($haystack, $tok)) {
                    $allMatch = false;
                    break;
                }
            }
            if (! $allMatch) {
                continue;
            }

            $nameLower = mb_strtolower((string) ($row['n'] ?? ''), 'UTF-8');
            $isKota = ($row['t'] ?? '') === 'k';

            // Urutan relevansi: exact nama > prefix nama > Kota/Kab > Kecamatan
            $score = 100;
            if ($nameLower === $q) {
                $score = $isKota ? 1 : 2;
            } elseif (str_starts_with($nameLower, $q)) {
                $score = $isKota ? 10 : 15;
            } elseif ($isKota) {
                $score = 30;
            } else {
                $score = 50;
            }

            $scored[] = [
                'score' => $score,
                'type' => $isKota ? 'kota' : 'kecamatan',
                'nama' => $row['n'],
                'label' => $row['l'],
                'kota' => $isKota ? $row['l'] : ($row['k'] ?? ''),
            ];
        }

        usort($scored, fn ($a, $b) => ($a['score'] <=> $b['score']) ?: strcasecmp($a['label'], $b['label']));

        $final = array_map(fn ($r) => [
            'type' => $r['type'],
            'nama' => $r['nama'],
            'label' => $r['label'],
            'kota' => $r['kota'],
        ], array_slice($scored, 0, $limit));

        return response()->json([
            'success' => true,
            'data' => $final,
        ]);
    }

    /**
     * Autocomplete Nama Penerima dari riwayat data pengiriman yang sudah pernah diinput sebelumnya
     */
    public function recipients(Request $request): JsonResponse
    {
        if ($denied = $this->authorizeMarketplace()) {
            return $denied;
        }

        $q = trim((string) $request->query('q', ''));
        $limit = min(max((int) $request->query('limit', 20), 5), 50);

        if ($q === '') {
            return response()->json([
                'success' => true,
                'data' => [],
            ]);
        }

        $rows = MarketplaceOrder::query()
            ->select(['nama_penerima', 'kota', 'alamat', 'id'])
            ->whereNotNull('nama_penerima')
            ->where('nama_penerima', '!=', '')
            ->where('nama_penerima', 'like', '%' . $q . '%')
            ->orderBy('id', 'desc')
            ->limit(250)
            ->get();

        $qLower = mb_strtolower($q, 'UTF-8');
        $grouped = [];

        foreach ($rows as $row) {
            $nama = trim((string) $row->nama_penerima);
            if ($nama === '') {
                continue;
            }
            $key = mb_strtolower($nama, 'UTF-8');

            if (! isset($grouped[$key])) {
                $starts = str_starts_with($key, $qLower);
                $exact = $key === $qLower;
                $grouped[$key] = [
                    'nama_penerima' => $nama,
                    'kota' => trim((string) ($row->kota ?? '')),
                    'alamat' => trim((string) ($row->alamat ?? '')),
                    'order_count' => 0,
                    'score' => $exact ? 1 : ($starts ? 2 : 3),
                ];
            } else {
                if ($grouped[$key]['kota'] === '' && ! empty($row->kota)) {
                    $grouped[$key]['kota'] = trim((string) $row->kota);
                }
                if ($grouped[$key]['alamat'] === '' && ! empty($row->alamat)) {
                    $grouped[$key]['alamat'] = trim((string) $row->alamat);
                }
            }
            $grouped[$key]['order_count']++;
        }

        $list = array_values($grouped);
        usort($list, fn ($a, $b) => ($a['score'] <=> $b['score']) ?: ($b['order_count'] <=> $a['order_count']) ?: strcasecmp($a['nama_penerima'], $b['nama_penerima']));

        $final = array_map(fn ($r) => [
            'nama_penerima' => $r['nama_penerima'],
            'kota' => $r['kota'],
            'alamat' => $r['alamat'],
            'order_count' => $r['order_count'],
        ], array_slice($list, 0, $limit));

        return response()->json([
            'success' => true,
            'data' => $final,
        ]);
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

        // Sertakan data verifikasi harian untuk tanggal-tanggal yang tampil di halaman + hari ini
        $pageDates = collect($paginated->items())
            ->map(fn ($o) => $o->tanggal ? $o->tanggal->toDateString() : null)
            ->filter()
            ->push($today)
            ->unique()
            ->values();

        $verificationsByDate = MarketplaceDailyVerification::whereIn('tanggal', $pageDates)
            ->get()
            ->keyBy(fn ($v) => $v->tanggal->toDateString());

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
            'verifications_by_date' => $verificationsByDate,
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
            'nama_packer' => 'nullable|string|max:150',
            'nama_penginput' => 'nullable|string|max:150',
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
        $tanggalStr = Carbon::parse($validated['tanggal'])->toDateString();
        $dailyVerification = MarketplaceDailyVerification::whereDate('tanggal', $tanggalStr)->first();

        $namaPacker = trim((string) ($validated['nama_packer'] ?? '')) ?: ($dailyVerification?->nama_packer);
        $namaPenginput = trim((string) ($validated['nama_penginput'] ?? '')) ?: ($dailyVerification?->nama_penginput ?: ($user?->name ?? 'Admin Marketplace'));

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

        $order = DB::transaction(function () use ($validated, $items, $noResi, $fotoResiPath, $fotoBarangPath, $user, $namaPacker, $namaPenginput) {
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
                'pic' => $namaPenginput,
                'nama_packer' => $namaPacker,
                'nama_penginput' => $namaPenginput,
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
            'nama_packer' => 'nullable|string|max:150',
            'nama_penginput' => 'nullable|string|max:150',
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

        $namaPacker = trim((string) ($validated['nama_packer'] ?? '')) ?: $order->nama_packer;
        $namaPenginput = trim((string) ($validated['nama_penginput'] ?? '')) ?: $order->nama_penginput;

        DB::transaction(function () use ($order, $validated, $items, $noResi, $fotoResiPath, $fotoBarangPath, $namaPacker, $namaPenginput) {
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
                'nama_packer' => $namaPacker,
                'nama_penginput' => $namaPenginput,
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

        $verifByDate = MarketplaceDailyVerification::whereIn(
            'tanggal',
            $orders->map(fn ($o) => $o->tanggal?->toDateString())->filter()->unique()->values()
        )->get()->keyBy(fn ($v) => $v->tanggal->toDateString());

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
                . '<td style="text-align:left;">' . e($o->nama_packer ?: ($verifByDate[$o->tanggal?->toDateString()]->nama_packer ?? '-')) . '</td>'
                . '<td style="text-align:left;">' . e($o->nama_penginput ?: ($verifByDate[$o->tanggal?->toDateString()]->nama_penginput ?? ($o->pic ?: '-'))) . '</td>'
                . '<td style="text-align:left;">' . e($o->catatan ?: '-') . '</td>'
                . '</tr>';
        }

        $html = '<!DOCTYPE html><html><head><meta charset="utf-8"><style>'
            . 'table{border-collapse:collapse;font-family:Calibri,Arial,sans-serif;font-size:11pt;}'
            . 'th,td{border:1px solid #000;padding:5px 7px;text-align:center;vertical-align:middle;}'
            . 'th{background-color:#E2EFDA;font-weight:bold;}'
            . '</style></head><body><table>'
            . '<tr><td colspan="15" style="font-size:14pt;font-weight:bold;border:none;padding:10px;">DATA PENGIRIMAN MARKETPLACE</td></tr>'
            . '<thead><tr>'
            . '<th>No</th><th>Tanggal</th><th>No. Resi</th><th>Marketplace</th><th>Ekspedisi</th>'
            . '<th>Nama Penerima</th><th>Kota</th><th>Alamat</th><th>Daftar Barang</th><th>Total Qty</th>'
            . '<th>Foto Resi</th><th>Foto Resi &amp; Barang</th><th>Packer</th><th>Input</th><th>Catatan</th>'
            . '</tr></thead><tbody>' . $rowsHtml . '</tbody></table></body></html>';

        $filename = 'Data-Marketplace-' . now()->format('Y-m-d') . '.xls';

        return response($html, 200, [
            'Content-Type' => 'application/vnd.ms-excel; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Cache-Control' => 'max-age=0',
        ]);
    }

    /**
     * Download PDF Rekap Barang Keluar Marketplace (default: hari ini, atau sesuai filter tanggal di Riwayat)
     * Format tabel: No | Nama Barang | Jumlah | Marketplace
     * - 1 marketplace: "Shopee"
     * - >1 marketplace untuk barang yang sama: "Shopee (1), TikTok Shop (1)"
     */
    public function exportPdf(Request $request)
    {
        if ($denied = $this->authorizeMarketplace()) {
            return $denied;
        }

        $singleTanggal = trim((string) $request->query('tanggal', ''));
        $dari = trim((string) $request->query('tanggal_dari', ''));
        $sampai = trim((string) $request->query('tanggal_sampai', ''));

        // Default ke hari ini apabila user tidak memilih rentang tanggal
        if ($singleTanggal !== '') {
            $dari = Carbon::parse($singleTanggal)->toDateString();
            $sampai = $dari;
        } elseif ($dari === '' && $sampai === '') {
            $dari = now()->toDateString();
            $sampai = $dari;
        } elseif ($dari !== '' && $sampai === '') {
            $dari = Carbon::parse($dari)->toDateString();
            $sampai = $dari;
        } elseif ($dari === '' && $sampai !== '') {
            $sampai = Carbon::parse($sampai)->toDateString();
            $dari = $sampai;
        } else {
            $dari = Carbon::parse($dari)->toDateString();
            $sampai = Carbon::parse($sampai)->toDateString();
        }

        $query = MarketplaceOrder::query()
            ->with('items')
            ->whereDate('tanggal', '>=', $dari)
            ->whereDate('tanggal', '<=', $sampai)
            ->orderBy('tanggal', 'asc')
            ->orderBy('id', 'asc');

        $filterParts = [];
        if ($search = trim((string) $request->query('search', ''))) {
            $term = "%{$search}%";
            $query->where(function ($q) use ($term) {
                $q->where('no_resi', 'like', $term)
                    ->orWhere('nama_penerima', 'like', $term)
                    ->orWhere('kota', 'like', $term)
                    ->orWhere('marketplace', 'like', $term)
                    ->orWhere('ekspedisi', 'like', $term)
                    ->orWhereHas('items', fn ($sub) => $sub->where('nama_barang', 'like', $term));
            });
            $filterParts[] = "Cari: {$search}";
        }
        if ($mp = trim((string) $request->query('marketplace', ''))) {
            $query->where('marketplace', $mp);
            $filterParts[] = "Marketplace: {$mp}";
        }
        if ($eksp = trim((string) $request->query('ekspedisi', ''))) {
            $query->where('ekspedisi', $eksp);
            $filterParts[] = "Ekspedisi: {$eksp}";
        }

        $orders = $query->get();

        // Agregasi per nama barang + rincian per marketplace
        $agg = [];
        foreach ($orders as $order) {
            $mpName = trim((string) ($order->marketplace ?: '-'));
            $mpKey = strtolower($mpName);

            foreach ($order->items as $it) {
                $nama = trim((string) $it->nama_barang);
                $qty = (int) $it->jumlah;
                if ($nama === '' || $qty <= 0) {
                    continue;
                }

                $itemKey = strtolower($nama);
                if (! isset($agg[$itemKey])) {
                    $agg[$itemKey] = [
                        'nama_barang' => $nama,
                        'jumlah' => 0,
                        'marketplaces' => [],
                    ];
                }

                $agg[$itemKey]['jumlah'] += $qty;
                if (! isset($agg[$itemKey]['marketplaces'][$mpKey])) {
                    $agg[$itemKey]['marketplaces'][$mpKey] = [
                        'label' => $mpName,
                        'qty' => 0,
                    ];
                }
                $agg[$itemKey]['marketplaces'][$mpKey]['qty'] += $qty;
            }
        }

        $items = [];
        foreach ($agg as $row) {
            $mps = array_values($row['marketplaces']);
            // Jika hanya 1 marketplace -> tampilkan nama marketplace saja (contoh: Shopee)
            // Jika beda-beda marketplace -> tampilkan dengan jumlah masing-masing (contoh: Shopee (1), TikTok Shop (1))
            if (count($mps) === 1) {
                $mpLabel = $mps[0]['label'];
            } else {
                usort($mps, fn ($a, $b) => ($b['qty'] <=> $a['qty']) ?: strcasecmp($a['label'], $b['label']));
                $mpLabel = implode(', ', array_map(fn ($m) => "{$m['label']} ({$m['qty']})", $mps));
            }

            $items[] = [
                'nama_barang' => $row['nama_barang'],
                'jumlah' => (int) $row['jumlah'],
                'marketplace_label' => $mpLabel,
            ];
        }

        usort($items, fn ($a, $b) => strnatcasecmp(
            PerencanaanStok::getSortKeyNama($a['nama_barang']),
            PerencanaanStok::getSortKeyNama($b['nama_barang'])
        ));

        // Ambil data verifikasi harian untuk tanggal target
        $verification = ($dari === $sampai)
            ? MarketplaceDailyVerification::whereDate('tanggal', $dari)->first()
            : MarketplaceDailyVerification::whereDate('tanggal', '>=', $dari)
                ->whereDate('tanggal', '<=', $sampai)
                ->latest('tanggal')
                ->first();

        $packers = $orders->pluck('nama_packer')->filter()->unique()->values();
        if ($verification?->nama_packer && ! $packers->contains($verification->nama_packer)) {
            $packers->prepend($verification->nama_packer);
        }
        $penginputs = $orders->pluck('nama_penginput')->filter()->unique()->values();
        if ($verification?->nama_penginput && ! $penginputs->contains($verification->nama_penginput)) {
            $penginputs->prepend($verification->nama_penginput);
        }

        $bulanIndo = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];
        $fmtIndo = function (string $d) use ($bulanIndo): string {
            $c = Carbon::parse($d);
            return $c->format('d') . ' ' . ($bulanIndo[(int) $c->format('n')] ?? $c->format('M')) . ' ' . $c->format('Y');
        };

        $periodeLabel = ($dari === $sampai)
            ? $fmtIndo($dari)
            : ($fmtIndo($dari) . ' s/d ' . $fmtIndo($sampai));

        $totalPaket = $orders->count();
        $totalPcs = (int) collect($items)->sum('jumlah');

        // Rincian per pesanan (siapa packer & penginput tiap resi)
        $orderDetails = $orders->map(fn ($o) => [
            'tanggal' => $o->tanggal ? $o->tanggal->format('d/m/Y') : '-',
            'no_resi' => $o->no_resi,
            'marketplace' => $o->marketplace,
            'nama_penerima' => $o->nama_penerima,
            'barang' => $o->items->map(fn ($it) => $it->nama_barang . ' (' . (int) $it->jumlah . ')')->implode(', '),
            'nama_packer' => $o->nama_packer ?: ($verification?->nama_packer ?: '-'),
            'nama_penginput' => $o->nama_penginput ?: ($o->pic ?: '-'),
        ])->values()->all();

        $pdf = Pdf::loadView('pdf.rekap-barang-keluar-marketplace', [
            'periodeLabel' => $periodeLabel,
            'items' => $items,
            'orderDetails' => $orderDetails,
            'totalPaket' => $totalPaket,
            'totalPcs' => $totalPcs,
            'verification' => $verification,
            'packerLabel' => $packers->isNotEmpty() ? $packers->implode(', ') : '-',
            'penginputLabel' => $penginputs->isNotEmpty() ? $penginputs->implode(', ') : '-',
            'filterInfo' => implode(' | ', $filterParts),
        ])->setPaper('a4', 'portrait');

        $filename = ($dari === $sampai)
            ? "Rekap-Barang-Keluar-MP-{$dari}.pdf"
            : "Rekap-Barang-Keluar-MP-{$dari}-sd-{$sampai}.pdf";

        return response($pdf->output(), 200, [
            'Content-Type' => 'application/pdf',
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
