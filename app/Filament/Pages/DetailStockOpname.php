<?php

namespace App\Filament\Pages;

use App\Models\StockOpname as StockOpnameModel;
use App\Models\StockOpnameItem;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class DetailStockOpname extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-clipboard-document-list';
    protected static ?string $title = 'Detail & Hitung Fisik Stock Opname';
    protected static ?string $slug = 'stock-opname/{record}';
    protected static bool $shouldRegisterNavigation = false;

    protected static string $view = 'filament.pages.detail-stock-opname';

    public StockOpnameModel $opname;
    public string $filterKategori = '';
    public string $search = '';

    // Map input per item id: ['item_id' => ['stok_fisik' => '', 'keterangan' => '']]
    public array $inputs = [];

    public function mount(int|string $record): void
    {
        $this->opname = StockOpnameModel::with('items')->findOrFail($record);
        $this->loadInputs();
    }

    protected function loadInputs(): void
    {
        $this->inputs = [];
        foreach ($this->opname->items as $item) {
            $this->inputs[$item->id] = [
                'stok_fisik' => $item->stok_fisik !== null ? (string) $item->stok_fisik : '',
                'keterangan' => (string) ($item->keterangan ?? ''),
            ];
        }
    }

    public function getTitle(): string
    {
        return 'Stock Opname: ' . $this->opname->kode_opname . ' (' . $this->opname->bulan_label . ')';
    }

    public function getKategoriListProperty(): array
    {
        return $this->opname->items_grouped->keys()->all();
    }

    public function getFilteredGroupsProperty(): Collection
    {
        $groups = $this->opname->items_grouped;

        if ($this->filterKategori !== '') {
            $groups = $groups->only([$this->filterKategori]);
        }

        if (trim($this->search) !== '') {
            $term = strtolower(trim($this->search));
            $groups = $groups->map(function ($items) use ($term) {
                return $items->filter(fn ($it) => str_contains(strtolower($it->nama_barang), $term)
                    || str_contains(strtolower((string) $it->no_urut), $term));
            })->filter(fn ($items) => $items->isNotEmpty());
        }

        return $groups;
    }

    public function simpanHasilFisik(bool $tandaiSelesai = false): void
    {
        DB::transaction(function () use ($tandaiSelesai) {
            $items = StockOpnameItem::where('stock_opname_id', $this->opname->id)->get()->keyBy('id');

            foreach ($this->inputs as $itemId => $val) {
                $item = $items->get((int) $itemId);
                if (! $item) {
                    continue;
                }

                $rawFisik = trim((string) ($val['stok_fisik'] ?? ''));
                $stokFisik = $rawFisik !== '' && is_numeric($rawFisik) ? (int) $rawFisik : null;
                $selisih = $stokFisik !== null ? ($stokFisik - (int) $item->stok_akhir) : null;
                $ket = trim((string) ($val['keterangan'] ?? ''));

                $item->update([
                    'stok_fisik' => $stokFisik,
                    'selisih' => $selisih,
                    'keterangan' => $ket !== '' ? $ket : null,
                ]);
            }

            $this->opname->syncTotals();

            if ($tandaiSelesai) {
                $this->opname->update(['status' => StockOpnameModel::STATUS_SELESAI]);
            }
        });

        $this->opname->refresh()->load('items');
        $this->loadInputs();

        Notification::make()
            ->title($tandaiSelesai ? 'Stock Opname disimpan & ditandai Selesai!' : 'Hasil hitung fisik berhasil disimpan!')
            ->body('Data siap dicetak ke PDF maupun Excel.')
            ->success()
            ->send();
    }
}
