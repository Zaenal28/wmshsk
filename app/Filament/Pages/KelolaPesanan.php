<?php

namespace App\Filament\Pages;

use App\Models\PesananBarang;
use App\Models\PesananBarangItem;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Collection;

class KelolaPesanan extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-shopping-cart';
    protected static ?string $navigationLabel = 'Kelola Pesanan Barang';
    protected static ?string $title = 'Kelola Pesanan Barang';
    protected static ?string $navigationGroup = 'Transaksi & Dokumen';
    protected static ?int $navigationSort = 2;
    protected static ?string $slug = 'kelola-pesanan';

    protected static string $view = 'filament.pages.kelola-pesanan';

    public string $activeTab = 'transaksi';
    public string $filterStatus = '';
    public string $search = '';

    // Modal Quick Update Item (khusus dari Tab "Belum Datang")
    public bool $showQuickModal = false;
    public ?int $quickItemId = null;
    public string $quickNamaBarang = '';
    public string $quickNoPesanan = '';
    public string $quickJumlahPesan = '';
    public string $quickStatus = PesananBarang::STATUS_MASIH_DIPESAN;
    public ?string $quickKeterangan = '';

    public static function canAccess(): bool
    {
        $user = auth()->user();
        if (! $user) {
            return false;
        }

        return $user->role === 'gudang_pusat' || $user->email === 'gudangpusat@wms.com';
    }

    public static function getNavigationBadge(): ?string
    {
        if (! static::canAccess()) {
            return null;
        }

        $count = PesananBarangItem::where('status', PesananBarang::STATUS_MASIH_DIPESAN)->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public function setTab(string $tab): void
    {
        $this->activeTab = in_array($tab, ['transaksi', 'belum_datang'], true) ? $tab : 'transaksi';
    }

    public function getPesananListProperty(): Collection
    {
        $query = PesananBarang::query()
            ->with('items')
            ->orderBy('tanggal_pesan', 'desc')
            ->orderBy('id', 'desc');

        if ($this->filterStatus !== '') {
            $query->where('status', $this->filterStatus);
        }

        if (trim($this->search) !== '') {
            $term = '%' . trim($this->search) . '%';
            $query->where(function ($q) use ($term) {
                $q->where('no_pesanan', 'like', $term)
                    ->orWhere('pic', 'like', $term)
                    ->orWhere('catatan', 'like', $term)
                    ->orWhereHas('items', function ($sub) use ($term) {
                        $sub->where('nama_barang', 'like', $term)
                            ->orWhere('keterangan', 'like', $term);
                    });
            });
        }

        return $query->get();
    }

    public function getItemBelumDatangProperty(): Collection
    {
        $query = PesananBarangItem::query()
            ->with('pesananBarang')
            ->where('status', PesananBarang::STATUS_MASIH_DIPESAN)
            ->orderBy('tanggal_pesan', 'desc')
            ->orderBy('id', 'asc');

        if (trim($this->search) !== '') {
            $term = '%' . trim($this->search) . '%';
            $query->where(function ($q) use ($term) {
                $q->where('nama_barang', 'like', $term)
                    ->orWhere('keterangan', 'like', $term)
                    ->orWhereHas('pesananBarang', fn ($sub) => $sub->where('no_pesanan', 'like', $term));
            });
        }

        return $query->get();
    }

    public function getSummaryStatsProperty(): array
    {
        $totalTransaksi = PesananBarang::count();
        $transaksiAktif = PesananBarang::where('status', PesananBarang::STATUS_MASIH_DIPESAN)->count();
        $itemBelumDatang = PesananBarangItem::where('status', PesananBarang::STATUS_MASIH_DIPESAN)->count();
        $itemSelesai = PesananBarangItem::where('status', PesananBarang::STATUS_SELESAI)->count();

        return [
            'total_transaksi' => $totalTransaksi,
            'transaksi_aktif' => $transaksiAktif,
            'item_belum_datang' => $itemBelumDatang,
            'item_selesai' => $itemSelesai,
        ];
    }

    public function bukaQuickModal(int $itemId): void
    {
        $item = PesananBarangItem::with('pesananBarang')->find($itemId);
        if (! $item) {
            return;
        }

        $this->quickItemId = $item->id;
        $this->quickNamaBarang = $item->nama_barang;
        $this->quickNoPesanan = $item->pesananBarang?->no_pesanan ?? '-';
        $this->quickJumlahPesan = (string) $item->jumlah_pesan;
        $this->quickStatus = $item->status;
        $this->quickKeterangan = $item->keterangan ?? '';
        $this->showQuickModal = true;
    }

    public function tutupQuickModal(): void
    {
        $this->showQuickModal = false;
        $this->quickItemId = null;
    }

    public function simpanQuickModal(): void
    {
        if (! $this->quickItemId) {
            return;
        }

        $item = PesananBarangItem::with('pesananBarang')->find($this->quickItemId);
        if (! $item) {
            $this->tutupQuickModal();
            return;
        }

        $status = in_array($this->quickStatus, [PesananBarang::STATUS_MASIH_DIPESAN, PesananBarang::STATUS_SELESAI], true)
            ? $this->quickStatus
            : PesananBarang::STATUS_MASIH_DIPESAN;

        $keterangan = trim((string) $this->quickKeterangan);

        $item->update([
            'status' => $status,
            'keterangan' => $keterangan !== '' ? $keterangan : null,
        ]);

        if ($item->pesananBarang) {
            $item->pesananBarang->syncStatusFromItems();
        }

        Notification::make()
            ->title("Barang '{$item->nama_barang}' diperbarui!")
            ->body("Status: {$status}" . ($keterangan !== '' ? " • Keterangan: {$keterangan}" : ''))
            ->success()
            ->send();

        $this->tutupQuickModal();
    }

    public function hapusPesanan(int $id): void
    {
        $record = PesananBarang::find($id);
        if ($record) {
            $noPesanan = $record->no_pesanan;
            $record->delete();

            Notification::make()
                ->title("Pesanan '{$noPesanan}' berhasil dihapus.")
                ->success()
                ->send();
        }
    }

    public function exportExcelBelumDatang()
    {
        $items = $this->itemBelumDatang;

        $content = view('excel.pesanan-belum-datang-excel', [
            'items' => $items,
        ])->render();

        $filename = 'Barang-Sudah-Dipesan-Belum-Datang-' . now()->format('Y-m-d') . '.xls';

        return response($content, 200, [
            'Content-Type' => 'application/vnd.ms-excel; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Cache-Control' => 'max-age=0',
        ]);
    }
}
