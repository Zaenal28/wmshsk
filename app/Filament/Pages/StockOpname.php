<?php

namespace App\Filament\Pages;

use App\Models\StockOpname as StockOpnameModel;
use Carbon\Carbon;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Collection;

class StockOpname extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-clipboard-document-check';
    protected static ?string $navigationLabel = 'Stock Opname';
    protected static ?string $title = 'Stock Opname';
    protected static ?string $navigationGroup = 'Audit & Penyesuaian';
    protected static ?int $navigationSort = 4;
    protected static ?string $slug = 'stock-opname';

    protected static string $view = 'filament.pages.stock-opname';

    public string $search = '';
    public string $filterStatus = '';

    // Modal Tambah Stock Opname
    public bool $showTambahModal = false;
    public string $kode_opname = '';
    public string $judul = 'STOK OPNAME GUDANG PUSAT CIANJUR';
    public string $tanggal_mulai = '';
    public string $tanggal_selesai = '';
    public string $auditor = '';
    public string $catatan = '';

    public static function getNavigationBadge(): ?string
    {
        $count = StockOpnameModel::count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'success';
    }

    public function getOpnameListProperty(): Collection
    {
        return StockOpnameModel::query()
            ->when($this->filterStatus !== '', fn ($q) => $q->where('status', $this->filterStatus))
            ->when(trim($this->search) !== '', function ($q) {
                $term = '%' . trim($this->search) . '%';
                $q->where(function ($sub) use ($term) {
                    $sub->where('kode_opname', 'like', $term)
                        ->orWhere('judul', 'like', $term)
                        ->orWhere('bulan_label', 'like', $term)
                        ->orWhere('auditor', 'like', $term);
                });
            })
            ->orderBy('tanggal_selesai', 'desc')
            ->orderBy('id', 'desc')
            ->get();
    }

    public function bukaModalTambah(): void
    {
        $now = Carbon::now();
        $this->tanggal_mulai = $now->copy()->startOfMonth()->format('Y-m-d');
        $this->tanggal_selesai = $now->copy()->endOfMonth()->format('Y-m-d');
        $this->kode_opname = StockOpnameModel::generateKodeOpname($this->tanggal_selesai);
        $this->judul = 'STOK OPNAME GUDANG PUSAT CIANJUR';
        $this->auditor = auth()->user()?->name ?? 'Admin Gudang Pusat';
        $this->catatan = '';
        $this->showTambahModal = true;
    }

    public function tutupModalTambah(): void
    {
        $this->showTambahModal = false;
    }

    public function updatedTanggalSelesai($value): void
    {
        if ($value) {
            $this->kode_opname = StockOpnameModel::generateKodeOpname($value);
        }
    }

    public function simpanStockOpname(): void
    {
        if ($this->tanggal_mulai === '' || $this->tanggal_selesai === '') {
            Notification::make()
                ->title('Tanggal Mulai dan Tanggal Selesai wajib diisi.')
                ->danger()
                ->send();
            return;
        }

        $start = Carbon::parse($this->tanggal_mulai);
        $end = Carbon::parse($this->tanggal_selesai);

        if ($end->lessThan($start)) {
            Notification::make()
                ->title('Tanggal Selesai tidak boleh lebih kecil dari Tanggal Mulai.')
                ->danger()
                ->send();
            return;
        }

        $kode = trim($this->kode_opname) ?: StockOpnameModel::generateKodeOpname($this->tanggal_selesai);
        if (StockOpnameModel::where('kode_opname', $kode)->exists()) {
            $kode = StockOpnameModel::generateKodeOpname($this->tanggal_selesai);
        }

        $opname = StockOpnameModel::createFromDateRange($this->tanggal_mulai, $this->tanggal_selesai, [
            'kode_opname' => $kode,
            'judul' => $this->judul,
            'auditor' => $this->auditor,
            'catatan' => $this->catatan,
        ]);

        $this->showTambahModal = false;

        Notification::make()
            ->title("Stock Opname '{$opname->kode_opname}' berhasil dibuat!")
            ->body("{$opname->total_produk} produk berhasil direkap untuk periode {$opname->tanggal_mulai->format('d/m/Y')} s/d {$opname->tanggal_selesai->format('d/m/Y')}. Silakan Cetak PDF atau Cetak Excel.")
            ->success()
            ->send();
    }

    public function hapusOpname(int $id): void
    {
        $record = StockOpnameModel::find($id);
        if ($record) {
            $kode = $record->kode_opname;
            $record->delete();

            Notification::make()
                ->title("Data Stock Opname '{$kode}' berhasil dihapus.")
                ->success()
                ->send();
        }
    }
}
