<?php

namespace App\Filament\Pages;

use App\Filament\Pages\Concerns\InteractsWithBarangKeluarKatalog;
use App\Models\Barang;
use App\Models\BarangKeluar as BarangKeluarModel;
use App\Models\BarangKeluarItem;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\DB;

class EditBarangKeluar extends Page
{
    use InteractsWithBarangKeluarKatalog;
    protected static ?string $navigationIcon = 'heroicon-o-pencil-square';
    protected static ?string $title = 'Edit Barang Keluar';
    protected static ?string $slug = 'barang-keluar/{record}/edit';
    protected static bool $shouldRegisterNavigation = false;

    protected static string $view = 'filament.pages.tambah-barang-keluar';

    public int $recordId;

    public string $tanggal_keluar = '';
    public string $no_surat = '';
    public string $pic = '';
    public string $tujuan = '';
    public string $nama_penerima = '';

    public ?int $selected_barang_id = null;
    public string $input_no_barang = '';
    public string $input_nama_barang = '';
    public string $input_expired = '';
    public int|string $input_jumlah = '';
    public int $stok_tersedia = 0;

    public bool $showModalBarang = false;
    public string $searchModal = '';
    public int $editingIndex = -1;

    public array $items = [];

    public function mount(int|string $record): void
    {
        $recordModel = BarangKeluarModel::with('items.barang')->findOrFail($record);
        $this->recordId = (int) $recordModel->id;

        $this->tanggal_keluar = $recordModel->tanggal_keluar?->format('Y-m-d') ?? now()->format('Y-m-d');
        $this->no_surat = $recordModel->no_surat;
        $this->pic = $recordModel->pic;
        $this->tujuan = $recordModel->tujuan;
        $this->nama_penerima = (string) $recordModel->nama_penerima;

        $this->items = BarangKeluarModel::sortItemsByKategori(
            $recordModel->items->map(function (BarangKeluarItem $item) {
                $resolved = $item->barang ?: BarangKeluarModel::resolveGudangPusatBarang($item->barang_id, $item->nama_barang);

                return [
                    'barang_id' => $resolved?->id ?? $item->barang_id,
                    'no_barang' => $item->no_barang ?: ($resolved?->no ?: '-'),
                    'nama_barang' => $resolved?->nama_barang ?: $item->nama_barang,
                    'kategori' => \App\Models\PerencanaanStok::standardizeKategori($item->kategori ?: $resolved?->kategori, 'Lainnya'),
                    'status_racikan' => $resolved?->status_racikan ?: 'Non Racikan',
                    'tanggal_expired' => $item->tanggal_expired?->format('Y-m-d'),
                    'jumlah' => (int) $item->jumlah,
                ];
            })->toArray()
        );
    }

    /**
     * Hitung jumlah barang yang saat ini sudah tercatat pada transaksi ini di DB,
     * sehingga saat diedit stok tersedia efektif = stok sisa di DB + jumlah lama pada transaksi ini.
     */
    protected function getOldQtyForBarangId(?int $barangId): int
    {
        if (! $barangId || empty($this->recordId)) {
            return 0;
        }

        $savedItems = BarangKeluarItem::where('barang_keluar_id', $this->recordId)->get();
        $sum = 0;

        foreach ($savedItems as $it) {
            $resolvedId = $it->barang_id
                ? (int) $it->barang_id
                : (BarangKeluarModel::resolveGudangPusatBarang(null, $it->nama_barang)?->id ?? 0);

            if ($resolvedId === (int) $barangId) {
                $sum += (int) $it->jumlah;
            }
        }

        return $sum;
    }

    public function getDaftarBarangProperty()
    {
        return Barang::query()
            ->where(function ($q) {
                $q->where('cabang', 'Gudang Pusat')
                    ->orWhereNull('cabang')
                    ->orWhere('cabang', '');
            })
            ->where(function ($q) {
                $q->whereIn('status_racikan', ['Non Racikan', 'Sudah Diracik', 'Belum Diracik', 'Bahan Racik'])
                    ->orWhereNull('status_racikan')
                    ->orWhere('status_racikan', '');
            })
            ->when($this->filterStatusModal !== '', function ($q) {
                $q->where('status_racikan', $this->filterStatusModal);
            })
            ->when($this->searchModal !== '', function ($q) {
                $term = '%' . trim($this->searchModal) . '%';
                $q->where(function ($sub) use ($term) {
                    $sub->where('no', 'like', $term)
                        ->orWhere('nama_barang', 'like', $term)
                        ->orWhere('kategori', 'like', $term)
                        ->orWhere('status_racikan', 'like', $term);
                });
            })
            ->orderByRaw('CAST(no AS UNSIGNED) ASC')
            ->orderBy('id', 'asc')
            ->limit(250)
            ->get();
    }

    public function updatedSelectedBarangId($value): void
    {
        if (! $value) {
            $this->resetItemInput();
            return;
        }

        $barang = Barang::find($value);
        if ($barang) {
            $this->isiDataBarang($barang);
        }
    }

    public function cariByNoBarang(): void
    {
        $kode = trim($this->input_no_barang);
        if ($kode !== '') {
            $barang = Barang::where('no', $kode)->first();
            if ($barang) {
                $this->isiDataBarang($barang);
                return;
            }
        }

        $this->searchModal = $kode;
        $this->showModalBarang = true;
    }

    public function bukaModalBarang(): void
    {
        $this->searchModal = trim($this->input_no_barang);
        $this->showModalBarang = true;
    }

    public function tutupModalBarang(): void
    {
        $this->showModalBarang = false;
    }

    public function pilihBarangDariModal(int $barangId): void
    {
        $barang = Barang::find($barangId);
        if ($barang) {
            $this->isiDataBarang($barang);
        }
        $this->showModalBarang = false;
    }

    protected function isiDataBarang(Barang $barang): void
    {
        $this->selected_barang_id = $barang->id;
        $this->input_kategori = (string) ($barang->kategori ?: 'Lainnya');
        $this->input_status_racikan = (string) ($barang->status_racikan ?: 'Non Racikan');
        $this->input_no_barang = (string) $barang->no;
        $this->input_nama_barang = (string) $barang->nama_barang;
        $this->input_expired = $barang->tanggal_expired ? $barang->tanggal_expired->format('Y-m-d') : '';
        $this->stok_tersedia = (int) $barang->jumlah + $this->getOldQtyForBarangId($barang->id);
        if ($this->input_jumlah === '' || (int) $this->input_jumlah <= 0) {
            $this->input_jumlah = 1;
        }
    }

    public function resetItemInput(): void
    {
        $this->editingIndex = -1;
        $this->selected_barang_id = null;
        $this->input_status_racikan = '';
        $this->input_no_barang = '';
        $this->input_nama_barang = '';
        $this->input_expired = '';
        $this->input_jumlah = '';
        $this->stok_tersedia = 0;
    }

    public function editItemDariTabel(int $index): void
    {
        if (isset($this->items[$index])) {
            $this->editingIndex = $index;
            $this->selected_barang_id = $this->items[$index]['barang_id'] ?? null;
            $this->input_kategori = (string) ($this->items[$index]['kategori'] ?? '');
            $this->input_status_racikan = (string) ($this->items[$index]['status_racikan'] ?? '');
            $this->input_no_barang = (string) ($this->items[$index]['no_barang'] ?? '');
            $this->input_nama_barang = (string) ($this->items[$index]['nama_barang'] ?? '');
            $this->input_expired = (string) ($this->items[$index]['tanggal_expired'] ?? '');
            $this->input_jumlah = $this->items[$index]['jumlah'] ?? '';

            if ($this->selected_barang_id) {
                $barang = Barang::find($this->selected_barang_id);
                $this->stok_tersedia = ($barang ? (int) $barang->jumlah : 0) + $this->getOldQtyForBarangId((int) $this->selected_barang_id);
            } else {
                $this->stok_tersedia = 0;
            }
        }
    }

    public function tambahItemKeTabel(): void
    {
        if (trim($this->input_nama_barang) === '' && ! $this->selected_barang_id) {
            Notification::make()
                ->title('Pilih barang terlebih dahulu.')
                ->warning()
                ->send();
            return;
        }

        $qty = (int) $this->input_jumlah;
        if ($qty <= 0) {
            Notification::make()
                ->title('Jumlah barang harus lebih dari 0.')
                ->warning()
                ->send();
            return;
        }

        $barang = BarangKeluarModel::resolveGudangPusatBarang(
            $this->selected_barang_id,
            $this->input_nama_barang,
            $this->input_status_racikan ?: null
        );

        if ($barang) {
            $this->selected_barang_id = $barang->id;
            $this->input_no_barang = (string) ($barang->no ?: $this->input_no_barang);
            $this->input_nama_barang = (string) $barang->nama_barang;
            $this->input_status_racikan = (string) ($barang->status_racikan ?: 'Non Racikan');
            if ($this->input_expired === '' && $barang->tanggal_expired) {
                $this->input_expired = $barang->tanggal_expired->format('Y-m-d');
            }

            $existingCartQty = 0;
            foreach ($this->items as $idx => $existingRow) {
                if ($idx === $this->editingIndex) {
                    continue;
                }
                if ((int) ($existingRow['barang_id'] ?? 0) === (int) $barang->id) {
                    $existingCartQty += (int) ($existingRow['jumlah'] ?? 0);
                }
            }

            $maxStok = (int) $barang->jumlah + $this->getOldQtyForBarangId($barang->id);
            if (($existingCartQty + $qty) > $maxStok) {
                Notification::make()
                    ->title("Stok '{$barang->nama_barang}' tidak mencukupi (Tersedia: {$maxStok}, total diminta: " . ($existingCartQty + $qty) . ").")
                    ->danger()
                    ->send();
                return;
            }
        }

        $kategori = trim($this->input_kategori);
        if ($kategori === '' && $barang) {
            $kategori = (string) ($barang->kategori ?: '');
        }
        if ($kategori === '') {
            $matched = collect($this->produkKatalog)->first(fn ($p) => strcasecmp($p['nama_barang'], trim($this->input_nama_barang)) === 0);
            $kategori = $matched['kategori'] ?? 'Lainnya';
        }

        $payload = [
            'barang_id' => $this->selected_barang_id,
            'no_barang' => $this->input_no_barang ?: '-',
            'nama_barang' => $this->input_nama_barang,
            'kategori' => $kategori,
            'status_racikan' => $this->input_status_racikan ?: 'Non Racikan',
            'tanggal_expired' => $this->input_expired ?: null,
            'jumlah' => $qty,
        ];

        if ($this->editingIndex >= 0 && isset($this->items[$this->editingIndex])) {
            $this->items[$this->editingIndex] = array_merge($this->items[$this->editingIndex], $payload);
            Notification::make()
                ->title('Item barang berhasil diperbarui & diurutkan sesuai kategori.')
                ->success()
                ->send();
        } elseif ($this->selected_barang_id) {
            $dupIdx = null;
            foreach ($this->items as $idx => $existingRow) {
                if ((int) ($existingRow['barang_id'] ?? 0) === (int) $this->selected_barang_id) {
                    $dupIdx = $idx;
                    break;
                }
            }
            if ($dupIdx !== null) {
                $this->items[$dupIdx]['jumlah'] = (int) $this->items[$dupIdx]['jumlah'] + $qty;
            } else {
                $this->items[] = $payload;
            }
        } else {
            $this->items[] = $payload;
        }

        $this->items = BarangKeluarModel::sortItemsByKategori($this->items);

        $this->resetItemInput();
    }

    public function hapusItemDariTabel(int $index): void
    {
        if (isset($this->items[$index])) {
            if ($this->editingIndex === $index) {
                $this->resetItemInput();
            } elseif ($this->editingIndex > $index) {
                $this->editingIndex--;
            }
            unset($this->items[$index]);
            $this->items = array_values($this->items);
        }
    }

    public function simpanTransaksi(): void
    {
        $this->validate([
            'tanggal_keluar' => 'required|date',
            'no_surat' => 'required|string|max:100',
            'pic' => 'required|string|max:100',
            'tujuan' => 'required|string|max:150',
            'nama_penerima' => 'required|string|max:100',
        ]);

        if (empty($this->items)) {
            Notification::make()
                ->title('Tambahkan minimal 1 barang ke daftar sebelum menyimpan.')
                ->warning()
                ->send();
            return;
        }

        $this->items = BarangKeluarModel::sortItemsByKategori($this->items);

        $oldDate = null;
        $oldItems = [];
        $syncedNewItems = [];

        try {
            DB::transaction(function () use (&$oldDate, &$oldItems, &$syncedNewItems) {
                $freshRecord = BarangKeluarModel::with('items')->lockForUpdate()->findOrFail($this->recordId);
                $oldDate = $freshRecord->tanggal_keluar?->format('Y-m-d');
                $oldTujuan = (string) $freshRecord->tujuan;

                // 1. Kembalikan seluruh stok barang lama terlebih dahulu ke jumlah semula di Kelola Barang
                foreach ($freshRecord->items as $oldItem) {
                    $oldBarang = BarangKeluarModel::resolveGudangPusatBarang(
                        $oldItem->barang_id ? (int) $oldItem->barang_id : null,
                        $oldItem->nama_barang,
                        forUpdate: true
                    );

                    if ($oldBarang) {
                        $oldBarang->increment('jumlah', (int) $oldItem->jumlah);
                    }

                    $oldItems[] = [
                        'barang_id' => $oldBarang?->id ?? $oldItem->barang_id,
                        'nama_barang' => $oldBarang?->nama_barang ?: $oldItem->nama_barang,
                        'delta_bk_racik' => stripos($oldTujuan, 'racik') !== false ? -((int) $oldItem->jumlah) : 0,
                    ];
                }

                // 2. Hapus rincian item lama & perbarui header transaksi
                $freshRecord->items()->delete();

                $totalQty = collect($this->items)->sum('jumlah');

                $freshRecord->update([
                    'tanggal_keluar' => $this->tanggal_keluar,
                    'no_surat' => $this->no_surat,
                    'pic' => $this->pic,
                    'tujuan' => $this->tujuan,
                    'nama_penerima' => $this->nama_penerima,
                    'total_jumlah' => $totalQty,
                ]);

                // 3. Simpan rincian item baru & kurangi stok barang baru di Kelola Barang
                foreach ($this->items as $row) {
                    $qty = (int) $row['jumlah'];
                    $newBarang = BarangKeluarModel::resolveGudangPusatBarang(
                        ! empty($row['barang_id']) ? (int) $row['barang_id'] : null,
                        $row['nama_barang'] ?? null,
                        $row['status_racikan'] ?? null,
                        forUpdate: true
                    );

                    if ($newBarang) {
                        if ((int) $newBarang->jumlah < $qty) {
                            throw new \RuntimeException("Stok '{$newBarang->nama_barang}' tidak mencukupi (Tersedia: {$newBarang->jumlah}, diminta: {$qty}).");
                        }
                        $newBarang->decrement('jumlah', $qty);
                    }

                    $resolvedBarangId = $newBarang?->id ?? ($row['barang_id'] ?? null);

                    BarangKeluarItem::create([
                        'barang_keluar_id' => $freshRecord->id,
                        'barang_id' => $resolvedBarangId,
                        'no_barang' => $row['no_barang'] ?: ($newBarang?->no ?: '-'),
                        'nama_barang' => $newBarang?->nama_barang ?: $row['nama_barang'],
                        'kategori' => $row['kategori'] ?? ($newBarang?->kategori ?: 'Lainnya'),
                        'tanggal_expired' => $row['tanggal_expired'] ?: null,
                        'jumlah' => $qty,
                    ]);

                    $syncedNewItems[] = [
                        'barang_id' => $resolvedBarangId,
                        'nama_barang' => $newBarang?->nama_barang ?: $row['nama_barang'],
                        'delta_bk_racik' => stripos($this->tujuan, 'racik') !== false ? $qty : 0,
                    ];
                }
            });
        } catch (\Throwable $e) {
            Notification::make()
                ->title('Gagal memperbarui Barang Keluar')
                ->body($e->getMessage())
                ->danger()
                ->send();
            return;
        }

        // 4. Sinkronkan ulang Stok Gudang Pusat untuk barang/tanggal lama (agar stok kembali semula) & barang/tanggal baru
        if ($oldDate && ! empty($oldItems)) {
            BarangKeluarModel::syncPerencanaanStok($oldDate, $oldItems);
        }
        if (! empty($oldItems) && $oldDate !== $this->tanggal_keluar) {
            $oldItemsNoDelta = array_map(fn (array $it) => [
                'barang_id' => $it['barang_id'] ?? null,
                'nama_barang' => $it['nama_barang'] ?? '',
                'delta_bk_racik' => 0,
            ], $oldItems);
            BarangKeluarModel::syncPerencanaanStok($this->tanggal_keluar, $oldItemsNoDelta);
        }
        BarangKeluarModel::syncPerencanaanStok($this->tanggal_keluar, $syncedNewItems);

        Notification::make()
            ->title('Data Barang Keluar berhasil diperbarui!')
            ->success()
            ->send();

        $this->redirect(BarangKeluar::getUrl(), navigate: true);
    }
}
