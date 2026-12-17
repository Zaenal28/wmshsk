<?php

use App\Models\BarangKeluar;
use App\Models\Invoice;
use App\Models\PermintaanBarang;
use App\Models\PesananBarang;
use App\Models\Racikan;
use App\Models\StockOpname;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
*/

// PDF Print Routes (Dapat diakses langsung oleh Vue SPA dengan window.open)
Route::get('/print/barang-keluar/{record}', function (int|string $record) {
    $data = BarangKeluar::with('items.barang')->findOrFail($record);

    $safeFilename = 'Surat-Jalan-' . str_replace(['/', '\\', ' '], '-', $data->no_surat) . '.pdf';

    $pdf = Pdf::loadView('pdf.surat-jalan-barang-keluar', [
        'data' => $data,
    ])->setPaper('a4', 'portrait');

    return $pdf->stream($safeFilename);
})->name('print.barang-keluar');

Route::get('/print/permintaan-barang/{record}', function (int|string $record) {
    $data = PermintaanBarang::with('items.barang')->findOrFail($record);

    $safeFilename = 'Surat-Permintaan-' . str_replace(['/', '\\', ' '], '-', $data->no_surat) . '.pdf';

    $pdf = Pdf::loadView('pdf.surat-permintaan-barang', [
        'data' => $data,
    ])->setPaper('a4', 'portrait');

    return $pdf->stream($safeFilename);
})->name('print.permintaan-barang');

Route::get('/print/invoice/{record}', function (int|string $record) {
    $invoice = Invoice::with('items')->findOrFail($record);

    $safeFilename = 'Sales-Invoice-' . str_replace(['/', '\\', ' '], '-', $invoice->no_invoice) . '.pdf';

    $pdf = Pdf::loadView('pdf.sales-invoice', [
        'invoice' => $invoice,
    ])->setPaper('a4', 'portrait');

    return $pdf->stream($safeFilename);
})->name('print.invoice');

// Rute PDF & Excel bawaan Filament Admin (tetap berjalan normal)
Route::middleware(['web', 'auth'])->group(function () {
    Route::get('/admin/barang-keluar/{record}/pdf', function (int|string $record) {
        $data = BarangKeluar::with('items.barang')->findOrFail($record);
        $safeFilename = 'Surat-Jalan-' . str_replace(['/', '\\', ' '], '-', $data->no_surat) . '.pdf';
        $pdf = Pdf::loadView('pdf.surat-jalan-barang-keluar', ['data' => $data])->setPaper('a4', 'portrait');
        return $pdf->stream($safeFilename);
    })->name('barang-keluar.pdf');

    Route::get('/admin/kelola-invoice/{record}/pdf', function (int|string $record) {
        $invoice = Invoice::with('items')->findOrFail($record);
        $safeFilename = 'Sales-Invoice-' . str_replace(['/', '\\', ' '], '-', $invoice->no_invoice) . '.pdf';
        $pdf = Pdf::loadView('pdf.sales-invoice', ['invoice' => $invoice])->setPaper('a4', 'portrait');
        return $pdf->stream($safeFilename);
    })->name('kelola-invoice.pdf');

    Route::get('/admin/kelola-invoice/{record}/excel', function (int|string $record) {
        $invoice = Invoice::with('items')->findOrFail($record);
        $safeFilename = 'Sales-Invoice-' . str_replace(['/', '\\', ' '], '-', $invoice->no_invoice) . '.xls';
        $content = view('excel.sales-invoice-excel', ['invoice' => $invoice])->render();
        return response($content, 200, [
            'Content-Type' => 'application/vnd.ms-excel; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $safeFilename . '"',
            'Cache-Control' => 'max-age=0',
        ]);
    })->name('kelola-invoice.excel');

    Route::get('/admin/kelola-permintaan/{record}/pdf', function (int|string $record) {
        $data = PermintaanBarang::with('items.barang')->findOrFail($record);
        $safeFilename = 'Surat-Permintaan-' . str_replace(['/', '\\', ' '], '-', $data->no_surat) . '.pdf';
        $pdf = Pdf::loadView('pdf.surat-permintaan-barang', ['data' => $data])->setPaper('a4', 'portrait');
        return $pdf->stream($safeFilename);
    })->name('permintaan-barang.pdf');

    Route::get('/admin/kelola-pesanan/{record}/pdf', function (\Illuminate\Http\Request $request, int|string $record) {
        abort_unless(\App\Filament\Pages\KelolaPesanan::canAccess(), 403);
        $data = PesananBarang::with('items.barang')->findOrFail($record);
        $showDistributor = $request->boolean('distributor', true);
        $suffix = $showDistributor ? '-Dengan-Distributor' : '-Tanpa-Distributor';
        $safeFilename = 'Surat-Pesanan-' . str_replace(['/', '\\', ' '], '-', $data->no_pesanan) . $suffix . '.pdf';
        $pdf = Pdf::loadView('pdf.surat-pesanan-barang', [
            'data' => $data,
            'showDistributor' => $showDistributor,
        ])->setPaper('a4', 'portrait');
        return $pdf->stream($safeFilename);
    })->name('kelola-pesanan.pdf');

    Route::get('/admin/kelola-racikan/{record}/pdf', function (int|string $record) {
        $data = Racikan::with(['items.bahans.bahanBarang', 'bahans.bahanBarang'])->findOrFail($record);
        $safeFilename = 'Surat-Bahan-Racikan-' . str_replace(['/', '\\', ' '], '-', $data->kode_racik) . '.pdf';
        $pdf = Pdf::loadView('pdf.surat-barang-keluar-racikan', ['data' => $data])->setPaper('a4', 'portrait');
        return $pdf->stream($safeFilename);
    })->name('kelola-racikan.pdf');

    Route::get('/admin/stock-opname/{record}/pdf', function (int|string $record) {
        $opname = StockOpname::with('items')->findOrFail($record);
        $safeFilename = 'Stock-Opname-' . str_replace(['/', '\\', ' '], '-', $opname->kode_opname) . '.pdf';
        $pdf = Pdf::loadView('pdf.stock-opname-pdf', [
            'opname' => $opname,
            'groups' => $opname->items_grouped,
        ])->setPaper('a4', 'portrait');
        return $pdf->stream($safeFilename);
    })->name('stock-opname.pdf');

    Route::get('/admin/stock-opname/{record}/excel', function (int|string $record) {
        $opname = StockOpname::with('items')->findOrFail($record);
        $safeFilename = 'Stock-Opname-' . str_replace(['/', '\\', ' '], '-', $opname->kode_opname) . '.xls';
        $content = view('excel.stock-opname-excel', [
            'opname' => $opname,
            'groups' => $opname->items_grouped,
        ])->render();
        return response($content, 200, [
            'Content-Type' => 'application/vnd.ms-excel; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $safeFilename . '"',
            'Cache-Control' => 'max-age=0',
        ]);
    })->name('stock-opname.excel');
});

// Alias /login/admin agar langsung menuju halaman login Admin Gudang Pusat (/admin/login)
Route::redirect('/login/admin', '/admin/login');

// SPA Login route (juga sebagai named route 'login' untuk fallback auth guard)
Route::get('/login', function () {
    return view('app');
})->name('login');

// Single Page Application (Vue 3) Fallback:
// Menangani semua rute front-end (misal /, /users, /barang-masuk, dll) kecuali /admin dan /api
Route::get('/{any}', function () {
    return view('app');
})->where('any', '^(?!admin|api|print).*$');
