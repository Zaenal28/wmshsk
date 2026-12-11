<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    protected function ensureSuperAdmin(): void
    {
        $authUser = Auth::guard('api')->user();
        abort_unless($authUser && $authUser->role === 'superadmin', 403, 'Hanya Super Admin yang dapat mengelola akun pengguna.');
    }

    /**
     * List all users (Super Admin only)
     */
    public function index(Request $request): JsonResponse
    {
        $this->ensureSuperAdmin();

        $users = User::query()
            ->when($request->search, function ($q, $search) {
                $term = "%{$search}%";
                $q->where('name', 'like', $term)
                    ->orWhere('email', 'like', $term)
                    ->orWhere('cabang', 'like', $term)
                    ->orWhere('role', 'like', $term);
            })
            ->orderBy('id', 'asc')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $users,
        ]);
    }

    /**
     * Store new user
     */
    public function store(Request $request): JsonResponse
    {
        $this->ensureSuperAdmin();

        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:6',
            'role' => ['required', Rule::in(['superadmin', 'gudang_pusat', 'ruang_dokter', 'gudang_cabang', 'apotek', 'marketplace'])],
            'cabang' => 'required|string|max:100',
            'pic' => 'nullable|string|max:100',
            'is_active' => 'boolean',
        ]);

        $plainPassword = $validated['password'];
        $validated['password'] = Hash::make($plainPassword);
        $validated['password_encrypted'] = Crypt::encryptString($plainPassword);
        $validated['is_active'] = $request->boolean('is_active', true);

        $user = User::create($validated);

        return response()->json([
            'success' => true,
            'message' => 'Akun pengguna berhasil dibuat.',
            'data' => $user,
        ], 201);
    }

    /**
     * Show single user detail (khusus Super Admin, termasuk email & password terdekripsi)
     */
    public function show(int $id): JsonResponse
    {
        $this->ensureSuperAdmin();

        $user = User::findOrFail($id);

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'password_plain' => $user->getDecryptedPassword(),
                'role' => $user->role,
                'cabang' => $user->cabang,
                'pic' => $user->pic,
                'is_active' => (bool) $user->is_active,
                'created_at' => $user->created_at?->toIso8601String(),
                'updated_at' => $user->updated_at?->toIso8601String(),
            ],
        ]);
    }

    /**
     * Update existing user
     */
    public function update(Request $request, int $id): JsonResponse
    {
        $this->ensureSuperAdmin();

        $user = User::findOrFail($id);

        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'email' => ['required', 'email', Rule::unique('users', 'email')->ignore($id)],
            'password' => 'nullable|string|min:6',
            'role' => ['required', Rule::in(['superadmin', 'gudang_pusat', 'ruang_dokter', 'gudang_cabang', 'apotek', 'marketplace'])],
            'cabang' => 'required|string|max:100',
            'pic' => 'nullable|string|max:100',
            'is_active' => 'boolean',
        ]);

        if (! empty($validated['password'])) {
            $plainPassword = $validated['password'];
            $validated['password'] = Hash::make($plainPassword);
            $validated['password_encrypted'] = Crypt::encryptString($plainPassword);
        } else {
            unset($validated['password']);
        }

        $user->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Data akun berhasil diperbarui.',
            'data' => $user,
        ]);
    }

    /**
     * Delete user
     */
    public function destroy(int $id): JsonResponse
    {
        $this->ensureSuperAdmin();

        $user = User::findOrFail($id);

        if ($user->email === 'gudangpusat@wms.com' || $user->email === 'superadmin@wms.com') {
            return response()->json([
                'success' => false,
                'message' => 'Akun Super Admin / Gudang Pusat utama tidak boleh dihapus.',
            ], 422);
        }

        $user->delete();

        return response()->json([
            'success' => true,
            'message' => 'Akun berhasil dihapus.',
        ]);
    }
}
