<?php

namespace App\Filament\Pages;

use App\Models\Barang;
use App\Models\BarangKeluarItem;
use App\Models\BarangMasuk;
use App\Models\PerencanaanStok;
use Carbon\Carbon;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\DB;

class DetailBarang extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-eye';
    protected static ?string $title = 'Detail Data Barang';
    protected static ?string $slug = 'kelola-barang/{record}/detail';

    // Sembunyikan dari sidebar karena diakses melalui tombol "Detail" di tabel Kelola Barang
    protected static bool $shouldRegisterNavigation = false;

    protected static string $view = 'filament.pages.detail-barang';

    public Barang $barang;

    // Modal Input Barang Masuk langsung dari Detail Barang
    public bool $showMasukModal = false;
    public int|string $masukJumlahBaru = '';
    public string $masukTanggalMasuk = '';
    public string $masukTanggalExpired = '';
    public string $masukSumber = BarangMasuk::SUMBER_PABRIK;
    public string $masukSupplier = '';
    public string $masukKeterangan = '';

    public function mount(int|string $record): void
    {
        $this->barang = Barang::findOrFail($record);
    }

    public function getTitle(): string
    {
        return 'Detail Barang: ' . $this->barang->nama_barang;
    }

    public function getRiwayatMasukProperty()
    {
        return BarangMasuk::query()
            ->where('barang_id', $this->barang->id)
            ->orderBy('tanggal_masuk', 'desc')
            ->orderBy('id', 'desc')
            ->get();
    }

    public function getRiwayatKeluarProperty()
    {
        return BarangKeluarItem::query()
            ->with('barangKeluar')
            ->where(function ($query) {
                $query->where('barang_id', $this->barang->id)
                    ->orWhere('no_barang', $this->barang->no)
                    ->orWhere('nama_barang', $this->barang->nama_barang);
            })
            ->whereHas('barangKeluar')
            ->latest('id')
            ->get();
    }

    public function bukaModalMasuk(): void
    {
        $this->masukJumlahBaru = '';
        $this->masukTanggalMasuk = now()->format('Y-m-d');
        $this->masukTanggalExpired = '';
        $this->masukSumber = BarangMasuk::SUMBER_PABRIK;
        $this->masukSupplier = (string) ($this->barang->supplier ?? '');
        $this->masukKeterangan = '';
        $this->showMasukModal = true;
    }

    public function tutupModalMasuk(): void
    {
        $this->showMasukModal = false;
    }

    public function simpanBarangMasuk(): void
    {
        $jumlah = (int) $this->masukJumlahBaru;
        if ($jumlah <= 0) {
            Notification::make()
                ->title('Jumlah barang masuk harus lebih dari 0.')
                ->danger()
                ->send();
            return;
        }

        if ($this->masukTanggalMasuk === '') {
            Notification::make()
                ->title('Tanggal masuk wajib diisi.')
                ->danger()
                ->send();
            return;
        }

        if ($this->masukTanggalExpired === '') {
            Notification::make()
                ->title('Tanggal expired batch baru wajib diisi.')
                ->danger()
                ->send();
            return;
        }

        $masuk = $this->barang->catatBarangMasuk([
            'jumlah_masuk' => $jumlah,
            'tanggal_masuk' => $this->masukTanggalMasuk,
            'tanggal_expired' => $this->masukTanggalExpired,
            'sumber_masuk' => $this->masukSumber,
            'supplier' => $this->masukSupplier,
            'keterangan' => $this->masukKeterangan,
        ]);

        $this->barang->refresh();
        $this->showMasukModal = false;

        Notification::make()
            ->title("Barang masuk +{$jumlah} {$this->barang->satuan} berhasil dicatat!")
            ->body("Stok sekarang: {$masuk->stok_sesudah} {$this->barang->satuan}.")
            ->success()
            ->send();
    }

    public function hapusRiwayatMasuk(int $masukId): void
    {
        $masuk = BarangMasuk::where('barang_id', $this->barang->id)->find($masukId);
        if (! $masuk) {
            return;
        }

        DB::transaction(function () use ($masuk) {
            $jumlahKurang = (int) $masuk->jumlah_masuk;
            $tanggalMasuk = $masuk->tanggal_masuk;
            $sumber = $masuk->sumber_masuk;

            $masuk->delete();

            // Kurangi kembali stok di master jika bukan snapshot stok awal
            if ($sumber !== BarangMasuk::SUMBER_STOK_AWAL) {
                $newStok = max(0, (int) $this->barang->jumlah - $jumlahKurang);
                $this->barang->update(['jumlah' => $newStok]);

                // Sinkronkan kembali mutasi masuk pada PerencanaanStok periode bulan tersebut
                if ($tanggalMasuk) {
                    $periode = Carbon::parse($tanggalMasuk)->format('Y-m');
                    $start = Carbon::parse($tanggalMasuk)->startOfMonth()->toDateString();
                    $end = Carbon::parse($tanggalMasuk)->endOfMonth()->toDateString();

                    $perencanaan = PerencanaanStok::where('periode', $periode)
                        ->where('tipe_periode', 'bulanan')
                        ->where('barang_id', $this->barang->id)
                        ->first();

                    if ($perencanaan) {
                        $mp = (int) BarangMasuk::where('barang_id', $this->barang->id)
                            ->whereBetween('tanggal_masuk', [$start, $end])
                            ->where('sumber_masuk', BarangMasuk::SUMBER_PABRIK)
                            ->sum('jumlah_masuk');

                        $mc = (int) BarangMasuk::where('barang_id', $this->barang->id)
                            ->whereBetween('tanggal_masuk', [$start, $end])
                            ->where('sumber_masuk', BarangMasuk::SUMBER_CABANG)
                            ->sum('jumlah_masuk');

                        $stokAkhir = ((int) $perencanaan->stok_awal + $mp + $mc)
                            - (int) $perencanaan->total_keluar
                            - (int) $perencanaan->retur_pabrik;

                        $updateData = [
                            'masuk_pabrik' => $mp,
                            'masuk_cabang' => $mc,
                            'stok_akhir' => $stokAkhir,
                        ];

                        if (! $perencanaan->is_manual_pesan && $perencanaan->status_pesan !== 'Discontinue') {
                            $updateData['status_pesan'] = ($stokAkhir < (int) $perencanaan->rata_1_bulan) ? 'Pesan' : 'Tidak';
                        }

                        $perencanaan->update($updateData);
                    }
                }
            }
        });

        $this->barang->refresh();

        Notification::make()
            ->title('Riwayat barang masuk berhasil dihapus dan stok disesuaikan.')
            ->success()
            ->send();
    }
}
