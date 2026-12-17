<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Tymon\JWTAuth\Facades\JWTAuth;

class AuthController extends Controller
{
    /**
     * Tentukan masa aktif token JWT (menit) berdasarkan role user:
     * - Super Admin: 480 menit (8 jam)
     * - User cabang & Marketplace lainnya: 60 menit (1 jam)
     */
    protected function resolveTtlMinutes(?string $role): int
    {
        return $role === 'superadmin' ? 480 : 60;
    }

    /**
     * Login user & return JWT token (murni stateless JWT, tidak menimpa session web Filament /admin)
     */
    public function login(Request $request): JsonResponse
    {
        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        // Tentukan TTL token berdasarkan role sebelum menerbitkan token JWT
        $candidate = \App\Models\User::where('email', $credentials['email'])->first();
        $ttlMinutes = $this->resolveTtlMinutes($candidate?->role);

        if (! $token = Auth::guard('api')->setTTL($ttlMinutes)->attempt($credentials)) {
            return response()->json([
                'success' => false,
                'message' => 'Email atau kata sandi tidak cocok.',
            ], 401);
        }

        $user = Auth::guard('api')->user();

        if (! $user->is_active) {
            Auth::guard('api')->logout();
            return response()->json([
                'success' => false,
                'message' => 'Akun Anda dinonaktifkan. Silakan hubungi Super Admin.',
            ], 403);
        }

        // Pastikan TTL final sesuai role user yang terautentikasi
        $expectedTtl = $this->resolveTtlMinutes($user->role);
        if ($expectedTtl !== $ttlMinutes) {
            $token = Auth::guard('api')->setTTL($expectedTtl)->login($user);
        }

        return $this->respondWithToken($token, $user);
    }

    /**
     * Get authenticated user profile
     */
    public function me(): JsonResponse
    {
        $user = Auth::guard('api')->user();
        return response()->json([
            'success' => true,
            'user' => $user,
        ]);
    }

    /**
     * Refresh JWT token
     */
    public function refresh(): JsonResponse
    {
        $currentUser = Auth::guard('api')->user();
        $ttlMinutes = $this->resolveTtlMinutes($currentUser?->role);
        $newToken = Auth::guard('api')->setTTL($ttlMinutes)->refresh();
        $user = Auth::guard('api')->user();
        return $this->respondWithToken($newToken, $user);
    }

    /**
     * Logout user & invalidate token (hanya untuk token tab/perangkat ini, tidak menyentuh session web /admin)
     */
    public function logout(Request $request): JsonResponse
    {
        Auth::guard('api')->logout();

        return response()->json([
            'success' => true,
            'message' => 'Berhasil logout.',
        ]);
    }

    /**
     * Format response token
     */
    protected function respondWithToken(string $token, $user): JsonResponse
    {
        return response()->json([
            'success' => true,
            'access_token' => $token,
            'token_type' => 'bearer',
            'expires_in' => Auth::guard('api')->factory()->getTTL() * 60,
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
                'cabang' => $user->cabang,
                'pic' => $user->pic,
            ],
        ]);
    }
}
