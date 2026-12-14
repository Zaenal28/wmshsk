<?php

namespace App\Filament\Pages;

use App\Models\Barang;
use App\Models\BarangMasuk;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Grid;
use Filament\Forms\Components\Group;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Pages\Page;

class TambahBarang extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon = 'heroicon-o-plus-circle';
    protected static ?string $title = 'Tambah Data Barang';
    protected static ?string $slug = 'kelola-barang/tambah';

    // Sembunyikan dari sidebar karena diakses melalui tombol "Tambah Barang" di halaman Kelola Barang
    protected static bool $shouldRegisterNavigation = false;

    protected static string $view = 'filament.pages.tambah-barang';

    public ?array $data = [];

    public function mount(): void
    {
        $nextNo = str_pad((string) (Barang::count() + 1), 3, '0', STR_PAD_LEFT);

        $this->form->fill([
            'no' => $nextNo,
            'status_racikan' => 'Non Racikan',
            'tanggal_masuk' => now()->format('Y-m-d'),
            'satuan' => 'Pcs',
            'jumlah' => 100,
        ]);
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Section::make('Form Input Data Barang')
                    ->description('Masukkan detail barang baru yang masuk ke Gudang Pusat.')
                    ->schema([
                        Grid::make(2)->schema([
                            Group::make([
                                TextInput::make('no')
                                    ->label('No')
                                    ->placeholder('Contoh: 001')
                                    ->required()
                                    ->maxLength(50),

                                TextInput::make('nama_barang')
                                    ->label('Nama Barang')
                                    ->placeholder('Contoh: ACNE P - 0')
                                    ->required()
                                    ->maxLength(200),
                            ]),

                            Group::make([
                                TextInput::make('supplier')
                                    ->label('DISTRIBUTOR')
                                    ->placeholder('Contoh: PT. Kimia Farma / Distributor Utama')
                                    ->required()
                                    ->maxLength(150),

                                TextInput::make('no_kontak_distributor')
                                    ->label('No Kontak Distributor')
                                    ->placeholder('Contoh: 0812-3456-7890')
                                    ->tel()
                                    ->maxLength(50),
                            ]),

                            Select::make('status_racikan')
                                ->label('Status / Tipe Racikan')
                                ->options(fn (): array => Barang::getStatusRacikanOptions())
                                ->default('Non Racikan')
                                ->required()
                                ->helperText('Pilih "Sudah Diracik" jika input stok racikan jadi tanpa lewat proses meracik.'),

                            TextInput::make('jumlah')
                                ->label('Jumlah')
                                ->numeric()
                                ->default(0)
                                ->required()
                                ->minValue(0),

                            DatePicker::make('tanggal_masuk')
                                ->label('Tanggal Masuk')
                                ->required()
                                ->native(false)
                                ->displayFormat('d/m/y'),

                            DatePicker::make('tanggal_expired')
                                ->label('Tanggal Expired')
                                ->required()
                                ->native(false)
                                ->displayFormat('d/m/y'),

                            Select::make('kategori')
                                ->label('Jenis atau Kategori Barang')
                                ->options(fn (): array => Barang::getKategoriOptions())
                                ->searchable()
                                ->preload()
                                ->required()
                                ->createOptionForm([
                                    TextInput::make('nama_kategori')
                                        ->label('Tambah Kategori Baru')
                                        ->placeholder('Ketik nama jenis / kategori baru...')
                                        ->required()
                                        ->maxLength(100),
                                ])
                                ->createOptionUsing(function (array $data): string {
                                    $kategoriBaru = trim($data['nama_kategori']);
                                    $custom = session('custom_kategori_barang', []);
                                    $custom[$kategoriBaru] = $kategoriBaru;
                                    session(['custom_kategori_barang' => $custom]);

                                    return $kategoriBaru;
                                }),

                            Select::make('satuan')
                                ->label('Satuan')
                                ->options([
                                    'Pcs' => 'Pcs',
                                    'Box' => 'Box',
                                    'Botol' => 'Botol',
                                    'Tube' => 'Tube',
                                    'Pot' => 'Pot',
                                    'Karton' => 'Karton',
                                    'Roll' => 'Roll',
                                ])
                                ->searchable()
                                ->required(),

                            Select::make('alokasi_penyimpanan')
                                ->label('Alokasi Penyimpanan')
                                ->options(fn (): array => Barang::getAlokasiPenyimpananOptions())
                                ->searchable()
                                ->preload()
                                ->required()
                                ->createOptionForm([
                                    TextInput::make('nama_alokasi')
                                        ->label('Tambah Alokasi Penyimpanan Baru')
                                        ->placeholder('Contoh: Gudang Pusat Lt 2 / Rak A1...')
                                        ->required()
                                        ->maxLength(150),
                                ])
                                ->createOptionUsing(function (array $data): string {
                                    $alokasiBaru = trim($data['nama_alokasi']);
                                    $custom = session('custom_alokasi_penyimpanan', []);
                                    $custom[$alokasiBaru] = $alokasiBaru;
                                    session(['custom_alokasi_penyimpanan' => $custom]);

                                    return $alokasiBaru;
                                }),

                            TextInput::make('harga_barang')
                                ->label('Harga Barang')
                                ->prefix('Rp')
                                ->numeric()
                                ->default(0)
                                ->required()
                                ->minValue(0),
                        ]),
                    ]),
            ])
            ->statePath('data');
    }

    public function simpan(): void
    {
        $validated = $this->form->getState();
        $validated['cabang'] = 'Gudang Pusat';
        $validated['user_id'] = auth()->id();

        $barang = Barang::create($validated);

        // Catat riwayat barang masuk awal agar muncul di Detail Barang
        if ((int) $barang->jumlah > 0) {
            $supplierLower = strtolower((string) $barang->supplier);
            $sumber = str_contains($supplierLower, 'cabang')
                ? BarangMasuk::SUMBER_CABANG
                : BarangMasuk::SUMBER_PABRIK;

            BarangMasuk::create([
                'barang_id' => $barang->id,
                'jumlah_masuk' => (int) $barang->jumlah,
                'stok_sebelum' => 0,
                'stok_sesudah' => (int) $barang->jumlah,
                'tanggal_masuk' => $barang->tanggal_masuk ? $barang->tanggal_masuk->toDateString() : now()->toDateString(),
                'tanggal_expired' => $barang->tanggal_expired ? $barang->tanggal_expired->toDateString() : null,
                'sumber_masuk' => $sumber,
                'supplier' => $barang->supplier ?: $sumber,
                'keterangan' => 'Input barang baru pertama kali',
                'pic' => auth()->user()?->name ?? 'Admin Gudang',
                'user_id' => auth()->id(),
            ]);
        }

        Notification::make()
            ->title('Data barang berhasil ditambahkan!')
            ->success()
            ->send();

        $this->redirect(KelolaBarang::getUrl(), navigate: true);
    }
}
