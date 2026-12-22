<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BarangController;
use App\Http\Controllers\Api\BarangKeluarController;
use App\Http\Controllers\Api\MarketplaceOrderController;
use App\Http\Controllers\Api\PermintaanBarangController;
use App\Http\Controllers\Api\UserController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public Routes
|--------------------------------------------------------------------------
*/
Route::post('/login', [AuthController::class, 'login']);

/*
|--------------------------------------------------------------------------
| Protected Routes (JWT Guard api)
|--------------------------------------------------------------------------
*/
Route::middleware('auth:api')->group(function () {
    // Auth profile
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/refresh', [AuthController::class, 'refresh']);
    Route::post('/logout', [AuthController::class, 'logout']);

    // Kelola Akun User (Super Admin only)
    Route::apiResource('users', UserController::class);

    // Kelola Barang Masuk
    Route::apiResource('barangs', BarangController::class);

    // Kelola Barang Keluar
    Route::apiResource('barang-keluars', BarangKeluarController::class);

    // Kelola Permintaan Barang
    Route::get('permintaan-barangs/next-no-surat', [PermintaanBarangController::class, 'nextNoSurat']);
    Route::get('permintaan-barangs/katalog', [PermintaanBarangController::class, 'katalog']);
    Route::apiResource('permintaan-barangs', PermintaanBarangController::class);

    // Khusus Akun Marketplace (Packing, Verifikasi Harian Packer, Bukti Foto Resi & Barang, Scan Barcode Resi, PDF Rekap)
    Route::get('marketplace-orders/daily-verification', [MarketplaceOrderController::class, 'getDailyVerification']);
    Route::post('marketplace-orders/daily-verification', [MarketplaceOrderController::class, 'saveDailyVerification']);
    Route::get('marketplace-orders/wilayah', [MarketplaceOrderController::class, 'wilayah']);
    Route::get('marketplace-orders/recipients', [MarketplaceOrderController::class, 'recipients']);
    Route::get('marketplace-orders/products', [MarketplaceOrderController::class, 'products']);
    Route::get('marketplace-orders/check-resi', [MarketplaceOrderController::class, 'checkResi']);
    Route::get('marketplace-orders/export', [MarketplaceOrderController::class, 'export']);
    Route::get('marketplace-orders/export-pdf', [MarketplaceOrderController::class, 'exportPdf']);
    Route::get('marketplace-orders', [MarketplaceOrderController::class, 'index']);
    Route::post('marketplace-orders', [MarketplaceOrderController::class, 'store']);
    Route::post('marketplace-orders/{id}', [MarketplaceOrderController::class, 'update']);
    Route::delete('marketplace-orders/{id}', [MarketplaceOrderController::class, 'destroy']);
});
