<?php

namespace App\Filament\Pages;

use App\Models\BarangKeluar as BarangKeluarModel;
use Filament\Notifications\Notification;
use Filament\Pages\Page;

class BarangKeluar extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-arrow-up-tray';
    protected static ?string $navigationLabel = 'Barang Keluar';
    protected static ?string $title = 'Barang Keluar';
    protected static ?string $navigationGroup = 'Gudang & Inventori';
    protected static ?int $navigationSort = 2;
    protected static ?string $slug = 'barang-keluar';

    protected static string $view = 'filament.pages.barang-keluar';

    public static function getNavigationBadge(): ?string
    {
        return (string) BarangKeluarModel::count();
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'info';
    }

    public function getBarangKeluarsProperty()
    {
        return BarangKeluarModel::query()
            ->with('items')
            ->orderBy('tanggal_keluar', 'desc')
            ->orderBy('id', 'desc')
            ->get();
    }

    public function hapusBarangKeluar(int $id): void
    {
        $record = BarangKeluarModel::with('items')->find($id);

        if ($record) {
            $tanggalKeluar = $record->tanggal_keluar?->format('Y-m-d');
            $noSurat = $record->no_surat;
            $itemRefs = [];

            \Illuminate\Support\Facades\DB::transaction(function () use ($record, &$itemRefs) {
                // Kembalikan seluruh stok barang ke master Kelola Barang (Gudang Pusat) saat data barang keluar dihapus
                foreach ($record->items as $item) {
                    $barang = BarangKeluarModel::resolveGudangPusatBarang(
                        $item->barang_id ? (int) $item->barang_id : null,
                        $item->nama_barang,
                        forUpdate: true
                    );

                    if ($barang) {
                        $barang->increment('jumlah', (int) $item->jumlah);
                    }

                    $itemRefs[] = [
                        'barang_id' => $barang?->id ?? $item->barang_id,
                        'nama_barang' => $barang?->nama_barang ?: $item->nama_barang,
                        'delta_bk_racik' => stripos((string) $record->tujuan, 'racik') !== false ? -((int) $item->jumlah) : 0,
                    ];
                }

                $record->items()->delete();
                $record->delete();
            });

            // Sinkronkan kembali Stok Gudang Pusat setelah data barang keluar dihapus
            BarangKeluarModel::syncPerencanaanStok($tanggalKeluar, $itemRefs);

            Notification::make()
                ->title("Data Barang Keluar '{$noSurat}' berhasil dihapus & stok dikembalikan.")
                ->success()
                ->send();
        }

        $this->redirect(static::getUrl(), navigate: true);
    }
}
