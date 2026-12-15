<x-filament-panels::page>
    <div class="space-y-5 antialiased">

        <!-- Header & Tombol Buat Pesanan -->
        <div class="rounded-2xl bg-white dark:bg-gray-900 shadow-sm ring-1 ring-gray-950/5 dark:ring-white/10 p-5">
            <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
                <div class="space-y-1">
                    <h2 class="text-base font-extrabold tracking-tight text-gray-900 dark:text-white flex items-center gap-2">
                        <span class="inline-flex items-center justify-center w-8 h-8 rounded-xl bg-blue-50 dark:bg-blue-900/40 text-blue-600 dark:text-blue-400">
                            <x-filament::icon icon="heroicon-o-shopping-cart" class="w-5 h-5" />
                        </span>
                        <span>KELOLA PESANAN BARANG GUDANG PUSAT</span>
                    </h2>
                    <p class="text-xs text-gray-500 dark:text-gray-400">
                        Buat pesanan barang dari data Stok Gudang Pusat serta pantau dan update status &amp; keterangan per tiap barang dalam 1 transaksi pesanan.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2 shrink-0">
                    @if ($activeTab === 'belum_datang' && $this->itemBelumDatang->count() > 0)
                        <button type="button"
                                wire:click="exportExcelBelumDatang"
                                class="inline-flex items-center gap-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold px-3.5 py-2.5 text-xs shadow-sm transition cursor-pointer">
                            <x-filament::icon icon="heroicon-m-document-arrow-down" class="w-4 h-4" />
                            <span>Download Excel (.xls)</span>
                        </button>
                    @endif

                    <a href="{{ \App\Filament\Pages\TambahPesanan::getUrl() }}"
                       wire:navigate
                       class="inline-flex items-center gap-2 rounded-xl bg-blue-600 hover:bg-blue-700 active:bg-blue-800 px-4 py-2.5 text-xs font-bold text-white shadow-sm transition">
                        <x-filament::icon icon="heroicon-m-plus" class="w-4 h-4" />
                        <span>Buat Pesanan</span>
                    </a>
                </div>
            </div>
        </div>

        <!-- KPI Ringkasan -->
        @php $stats = $this->summaryStats; @endphp
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div class="rounded-2xl bg-white dark:bg-gray-900 p-4 border border-gray-200/80 dark:border-gray-800 shadow-xs flex items-center justify-between">
                <div>
                    <div class="text-[11px] font-bold text-gray-500 uppercase">Total Transaksi Pesanan</div>
                    <div class="text-xl font-black text-gray-900 dark:text-white mt-1">{{ number_format($stats['total_transaksi']) }}</div>
                    <div class="text-[11px] text-gray-400 mt-0.5">{{ $stats['transaksi_aktif'] }} transaksi masih berjalan</div>
                </div>
                <div class="w-10 h-10 rounded-xl bg-blue-50 dark:bg-blue-900/40 text-blue-600 flex items-center justify-center text-lg">
                    📋
                </div>
            </div>

            <div class="rounded-2xl bg-amber-50/70 dark:bg-amber-950/30 p-4 border border-amber-200 dark:border-amber-800/50 shadow-xs flex items-center justify-between">
                <div>
                    <div class="text-[11px] font-bold text-amber-700 dark:text-amber-400 uppercase">Barang Masih Dipesan (Belum Datang)</div>
                    <div class="text-xl font-black text-amber-900 dark:text-amber-300 mt-1">{{ number_format($stats['item_belum_datang']) }} Barang</div>
                    <div class="text-[11px] text-amber-600/80 dark:text-amber-400/80 mt-0.5">Menunggu kedatangan lengkap</div>
                </div>
                <div class="w-10 h-10 rounded-xl bg-amber-200/80 dark:bg-amber-900/60 text-amber-800 flex items-center justify-center text-lg">
                    🚚
                </div>
            </div>

            <div class="rounded-2xl bg-emerald-50/70 dark:bg-emerald-950/30 p-4 border border-emerald-200 dark:border-emerald-800/50 shadow-xs flex items-center justify-between">
                <div>
                    <div class="text-[11px] font-bold text-emerald-700 dark:text-emerald-400 uppercase">Barang Sudah Selesai</div>
                    <div class="text-xl font-black text-emerald-900 dark:text-emerald-300 mt-1">{{ number_format($stats['item_selesai']) }} Barang</div>
                    <div class="text-[11px] text-emerald-600/80 dark:text-emerald-400/80 mt-0.5">Sudah datang sesuai jumlah pesan</div>
                </div>
                <div class="w-10 h-10 rounded-xl bg-emerald-200/80 dark:bg-emerald-900/60 text-emerald-800 flex items-center justify-center text-lg">
                    ✅
                </div>
            </div>
        </div>

        <!-- Tabs & Filter -->
        <div class="rounded-2xl bg-white dark:bg-gray-900 shadow-sm ring-1 ring-gray-950/5 dark:ring-white/10 overflow-hidden">
            <div class="px-5 pt-4 pb-3 border-b border-gray-200 dark:border-gray-800 flex flex-col md:flex-row md:items-center md:justify-between gap-3">
                <!-- Tab Switcher -->
                <div class="inline-flex rounded-xl bg-gray-100 dark:bg-gray-800 p-1 gap-1 self-start">
                    <button type="button"
                            wire:click="setTab('transaksi')"
                            class="px-3.5 py-2 rounded-lg text-xs font-bold transition cursor-pointer {{ $activeTab === 'transaksi' ? 'bg-white dark:bg-gray-900 text-blue-600 dark:text-blue-400 shadow-xs' : 'text-gray-600 dark:text-gray-400 hover:text-gray-900' }}">
                        Daftar Transaksi Pesanan ({{ $stats['total_transaksi'] }})
                    </button>
                    <button type="button"
                            wire:click="setTab('belum_datang')"
                            class="px-3.5 py-2 rounded-lg text-xs font-bold transition cursor-pointer flex items-center gap-1.5 {{ $activeTab === 'belum_datang' ? 'bg-white dark:bg-gray-900 text-amber-700 dark:text-amber-400 shadow-xs' : 'text-gray-600 dark:text-gray-400 hover:text-gray-900' }}">
                        <span>Barang Belum Datang</span>
                        @if ($stats['item_belum_datang'] > 0)
                            <span class="px-1.5 py-0.5 rounded-full text-[10px] font-black bg-amber-200 text-amber-900">
                                {{ $stats['item_belum_datang'] }}
                            </span>
                        @endif
                    </button>
                </div>

                <!-- Filter & Search -->
                <div class="flex flex-wrap items-center gap-2">
                    @if ($activeTab === 'transaksi')
                        <select wire:model.live="filterStatus"
                                class="text-xs rounded-xl border-gray-200 dark:border-gray-700 dark:bg-gray-800 dark:text-white py-2 px-3 focus:ring-blue-500">
                            <option value="">Semua Status</option>
                            <option value="Masih Dipesan">Masih Dipesan</option>
                            <option value="Selesai">Selesai</option>
                        </select>
                    @endif

                    <input type="text"
                           wire:model.live.debounce.300ms="search"
                           placeholder="Cari no. pesanan, nama barang, keterangan..."
                           class="w-full sm:w-64 text-xs rounded-xl border-gray-200 dark:border-gray-700 dark:bg-gray-800 dark:text-white py-2 px-3 focus:ring-blue-500" />
                </div>
            </div>

            @if ($activeTab === 'transaksi')
                <!-- TAB 1: DAFTAR TRANSAKSI PESANAN -->
                <div class="overflow-x-auto w-full">
                    <table class="w-full text-xs text-left border-collapse">
                        <thead>
                            <tr class="bg-slate-50 dark:bg-gray-800/70 text-slate-600 dark:text-slate-300 uppercase text-[11px] font-bold border-b border-gray-200 dark:border-gray-800">
                                <th class="py-3 px-4 w-12 text-center">No</th>
                                <th class="py-3 px-4">No. Pesanan</th>
                                <th class="py-3 px-4">Tanggal Pesan</th>
                                <th class="py-3 px-4">Periode Stok</th>
                                <th class="py-3 px-4">Ringkasan Barang</th>
                                <th class="py-3 px-4 text-center">Progres</th>
                                <th class="py-3 px-4 text-center">Status</th>
                                <th class="py-3 px-4 text-center min-w-[300px]">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                            @forelse ($this->pesananList as $index => $row)
                                @php
                                    $totalItem = $row->items->count();
                                    $selesaiItem = $row->items->where('status', \App\Models\PesananBarang::STATUS_SELESAI)->count();
                                    $masihItem = $totalItem - $selesaiItem;
                                    $isSelesai = $row->status === \App\Models\PesananBarang::STATUS_SELESAI;
                                    $previewNames = $row->items->take(3)->pluck('nama_barang')->implode(', ');
                                    $sisaPreview = $totalItem > 3 ? ' +' . ($totalItem - 3) . ' lainnya' : '';
                                @endphp
                                <tr class="hover:bg-blue-50/40 dark:hover:bg-gray-800/60 transition">
                                    <td class="py-3.5 px-4 text-center font-mono font-bold text-slate-500">
                                        {{ $index + 1 }}
                                    </td>
                                    <td class="py-3.5 px-4">
                                        <a href="{{ \App\Filament\Pages\EditPesanan::getUrl(['record' => $row->id]) }}"
                                           wire:navigate
                                           class="font-mono font-bold text-blue-600 dark:text-blue-400 hover:underline">
                                            {{ $row->no_pesanan }}
                                        </a>
                                        @if ($row->pic)
                                            <div class="text-[10px] text-gray-400 mt-0.5">PIC: {{ $row->pic }}</div>
                                        @endif
                                    </td>
                                    <td class="py-3.5 px-4 font-semibold text-slate-700 dark:text-slate-300 tabular-nums">
                                        {{ $row->tanggal_pesan ? $row->tanggal_pesan->format('d M Y') : '-' }}
                                    </td>
                                    <td class="py-3.5 px-4 text-slate-600 dark:text-slate-300 font-medium">
                                        {{ $row->periode_stok_label }}
                                    </td>
                                    <td class="py-3.5 px-4 max-w-xs">
                                        <div class="font-semibold text-slate-800 dark:text-slate-200 truncate" title="{{ $row->items->pluck('nama_barang')->implode(', ') }}">
                                            {{ $previewNames ?: '-' }}<span class="text-blue-600 font-bold">{{ $sisaPreview }}</span>
                                        </div>
                                        @if ($row->catatan)
                                            <div class="text-[11px] text-gray-400 truncate mt-0.5">{{ $row->catatan }}</div>
                                        @endif
                                    </td>
                                    <td class="py-3.5 px-4 text-center">
                                        <div class="inline-flex flex-col items-center">
                                            <span class="font-bold text-slate-800 dark:text-slate-200 tabular-nums">
                                                {{ $selesaiItem }} / {{ $totalItem }} Selesai
                                            </span>
                                            @if ($masihItem > 0)
                                                <span class="text-[10px] text-amber-600 font-semibold">{{ $masihItem }} belum datang</span>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="py-3.5 px-4 text-center">
                                        @if ($isSelesai)
                                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-bold bg-emerald-100 text-emerald-800 border border-emerald-200">
                                                ✓ Selesai
                                            </span>
                                        @else
                                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-bold bg-amber-100 text-amber-800 border border-amber-300">
                                                ● Masih Dipesan
                                            </span>
                                        @endif
                                    </td>
                                    <td class="py-3.5 px-4 text-center">
                                        <div class="inline-flex items-center justify-center gap-2 flex-wrap">
                                            <a href="{{ route('kelola-pesanan.pdf', ['record' => $row->id, 'distributor' => 0]) }}"
                                               target="_blank"
                                               title="Cetak PDF 1: Tanpa nama distributor (barang tetap tersusun sesuai urutan distributor)"
                                               class="inline-flex items-center gap-1 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200 px-2.5 py-1.5 text-xs font-bold transition">
                                                <x-filament::icon icon="heroicon-m-printer" class="w-3.5 h-3.5" />
                                                <span>Cetak PDF 1</span>
                                            </a>

                                            <a href="{{ route('kelola-pesanan.pdf', ['record' => $row->id, 'distributor' => 1]) }}"
                                               target="_blank"
                                               title="Cetak PDF 2: Dengan nama & kontak distributor"
                                               class="inline-flex items-center gap-1 rounded-lg bg-teal-50 hover:bg-teal-100 text-teal-700 border border-teal-200 px-2.5 py-1.5 text-xs font-bold transition">
                                                <x-filament::icon icon="heroicon-m-printer" class="w-3.5 h-3.5" />
                                                <span>Cetak PDF 2</span>
                                            </a>

                                            <a href="{{ \App\Filament\Pages\EditPesanan::getUrl(['record' => $row->id]) }}"
                                               wire:navigate
                                               class="inline-flex items-center gap-1.5 rounded-lg bg-blue-50 hover:bg-blue-100 text-blue-700 border border-blue-200 px-3 py-1.5 text-xs font-bold transition">
                                                <x-filament::icon icon="heroicon-m-pencil-square" class="w-3.5 h-3.5" />
                                                <span>Update Pesanan</span>
                                            </a>

                                            <button type="button"
                                                    onclick="if(confirm('Yakin ingin menghapus Pesanan {{ addslashes($row->no_pesanan) }} beserta semua daftar barangnya?')) { @this.call('hapusPesanan', {{ $row->id }}); }"
                                                    class="inline-flex items-center gap-1 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 px-2.5 py-1.5 text-xs font-bold transition cursor-pointer">
                                                <x-filament::icon icon="heroicon-m-trash" class="w-3.5 h-3.5" />
                                                <span>Hapus</span>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="py-12 text-center text-gray-500">
                                        <div class="max-w-md mx-auto space-y-2.5">
                                            <div class="text-3xl">🛒</div>
                                            <div class="font-bold text-sm text-gray-800 dark:text-gray-200">
                                                Belum ada transaksi pesanan barang.
                                            </div>
                                            <p class="text-xs text-gray-500">
                                                Klik tombol <b>"Buat Pesanan"</b> untuk memilih barang dari Stok Gudang Pusat dan mencatat pesanan baru.
                                            </p>
                                            <a href="{{ \App\Filament\Pages\TambahPesanan::getUrl() }}"
                                               wire:navigate
                                               class="inline-flex items-center gap-1.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold px-4 py-2 text-xs shadow-sm transition">
                                                <x-filament::icon icon="heroicon-m-plus" class="w-4 h-4" />
                                                <span>Buat Pesanan Pertama</span>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            @else
                <!-- TAB 2: BARANG SUDAH DIPESAN DAN BELUM DATANG (PERSIS FORMAT SPREADSHEET) -->
                <div class="p-4">
                    <div class="text-center font-extrabold text-sm tracking-wide uppercase text-slate-900 dark:text-white mb-3">
                        BARANG SUDAH DIPESAN DAN BELUM DATANG
                    </div>

                    <div class="overflow-x-auto w-full rounded-xl border border-slate-300 dark:border-slate-700">
                        <table class="w-full text-xs border-collapse">
                            <thead>
                                <tr class="bg-emerald-100/80 dark:bg-emerald-950/60 text-slate-900 dark:text-slate-100 font-extrabold text-center border-b border-slate-300 dark:border-slate-700">
                                    <th class="py-2.5 px-2.5 border-r border-slate-300 dark:border-slate-700 w-10">No.</th>
                                    <th class="py-2.5 px-3 border-r border-slate-300 dark:border-slate-700 text-left min-w-[200px]">Nama Barang</th>
                                    <th class="py-2.5 px-2 border-r border-slate-300 dark:border-slate-700 w-20">rata 3<br>bulan</th>
                                    <th class="py-2.5 px-2 border-r border-slate-300 dark:border-slate-700 w-20">rata 2<br>bulan</th>
                                    <th class="py-2.5 px-2 border-r border-slate-300 dark:border-slate-700 w-20">rata 1<br>bulan</th>
                                    <th class="py-2.5 px-2 border-r border-slate-300 dark:border-slate-700 w-16">stok</th>
                                    <th class="py-2.5 px-2.5 border-r border-slate-300 dark:border-slate-700 w-24">jumlah<br>pesan</th>
                                    <th class="py-2.5 px-2.5 border-r border-slate-300 dark:border-slate-700 w-24">tanggal<br>pesan</th>
                                    <th class="py-2.5 px-3 border-r border-slate-300 dark:border-slate-700 min-w-[220px]">Keterangan</th>
                                    <th class="py-2.5 px-3 w-36">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                                @forelse ($this->itemBelumDatang as $idx => $item)
                                    <tr class="hover:bg-amber-50/40 dark:hover:bg-slate-800/50 text-center text-slate-800 dark:text-slate-200 transition">
                                        <td class="py-2.5 px-2.5 border-r border-slate-200 dark:border-slate-800 font-bold">
                                            {{ $idx + 1 }}
                                        </td>
                                        <td class="py-2.5 px-3 border-r border-slate-200 dark:border-slate-800 text-left">
                                            <div class="font-bold text-slate-900 dark:text-white">{{ $item->nama_barang }}</div>
                                            @if ($item->pesananBarang)
                                                <a href="{{ \App\Filament\Pages\EditPesanan::getUrl(['record' => $item->pesananBarang->id]) }}"
                                                   wire:navigate
                                                   class="text-[10px] font-mono font-semibold text-blue-600 dark:text-blue-400 hover:underline">
                                                    {{ $item->pesananBarang->no_pesanan }}
                                                </a>
                                            @endif
                                        </td>
                                        <td class="py-2.5 px-2 border-r border-slate-200 dark:border-slate-800 tabular-nums font-medium">
                                            {{ $item->rata_3_bulan }}
                                        </td>
                                        <td class="py-2.5 px-2 border-r border-slate-200 dark:border-slate-800 tabular-nums font-medium">
                                            {{ $item->rata_2_bulan }}
                                        </td>
                                        <td class="py-2.5 px-2 border-r border-slate-200 dark:border-slate-800 tabular-nums font-medium">
                                            {{ $item->rata_1_bulan }}
                                        </td>
                                        <td class="py-2.5 px-2 border-r border-slate-200 dark:border-slate-800 tabular-nums font-bold">
                                            {{ $item->stok_saat_pesan }}
                                        </td>
                                        <td class="py-2.5 px-2.5 border-r border-slate-200 dark:border-slate-800 font-extrabold text-blue-700 dark:text-blue-400">
                                            {{ $item->jumlah_pesan }}
                                        </td>
                                        <td class="py-2.5 px-2.5 border-r border-slate-200 dark:border-slate-800 font-semibold tabular-nums">
                                            {{ $item->tanggal_pesan ? $item->tanggal_pesan->format('d-M') : '-' }}
                                        </td>
                                        <td class="py-2.5 px-3 border-r border-slate-200 dark:border-slate-800 text-left text-slate-700 dark:text-slate-300">
                                            {{ $item->keterangan ?: '-' }}
                                        </td>
                                        <td class="py-2 px-2">
                                            <button type="button"
                                                    wire:click="bukaQuickModal({{ $item->id }})"
                                                    class="inline-flex items-center gap-1 rounded-lg bg-amber-100 hover:bg-amber-200 text-amber-900 border border-amber-300 px-2.5 py-1.5 text-[11px] font-bold transition cursor-pointer">
                                                <x-filament::icon icon="heroicon-m-pencil-square" class="w-3.5 h-3.5" />
                                                <span>Update</span>
                                            </button>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="10" class="py-10 text-center text-slate-500">
                                            <div class="font-bold text-sm text-emerald-700 dark:text-emerald-400">
                                                🎉 Tidak ada barang yang belum datang!
                                            </div>
                                            <p class="text-xs text-slate-500 mt-1">
                                                Semua pesanan barang sudah berstatus Selesai atau belum ada pesanan yang dibuat.
                                            </p>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif
        </div>

        <!-- Modal Quick Update Status & Keterangan Per Barang -->
        @if ($showQuickModal)
            <div class="fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4">
                <div class="bg-white dark:bg-gray-900 rounded-2xl shadow-2xl border border-gray-100 dark:border-gray-800 w-full max-w-md overflow-hidden">
                    <div class="px-6 py-4 border-b border-gray-100 dark:border-gray-800 flex items-center justify-between">
                        <div>
                            <h3 class="text-sm font-bold text-gray-900 dark:text-white">Update Barang Pesanan</h3>
                            <p class="text-xs text-blue-600 dark:text-blue-400 font-bold mt-0.5">
                                {{ $quickNamaBarang }}
                                <span class="text-gray-400 font-normal">({{ $quickNoPesanan }} • Pesan: {{ $quickJumlahPesan }})</span>
                            </p>
                        </div>
                        <button type="button" wire:click="tutupQuickModal" class="text-gray-400 hover:text-gray-600 text-base cursor-pointer">✕</button>
                    </div>

                    <form wire:submit.prevent="simpanQuickModal" class="p-6 space-y-4 text-xs">
                        <div>
                            <label class="block font-bold text-gray-700 dark:text-gray-300 mb-1.5">Status Barang</label>
                            <select wire:model="quickStatus"
                                    class="w-full text-xs rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-800 dark:text-white py-2.5 px-3 font-bold focus:ring-blue-500">
                                <option value="Masih Dipesan">● Masih Dipesan (Belum datang / baru sebagian)</option>
                                <option value="Selesai">✓ Selesai (Sudah datang lengkap sesuai jumlah)</option>
                            </select>
                        </div>

                        <div>
                            <label class="block font-bold text-gray-700 dark:text-gray-300 mb-1.5">
                                Keterangan <span class="text-gray-400 font-normal">(opsional, bisa diubah kapan saja)</span>
                            </label>
                            <textarea wire:model="quickKeterangan"
                                      rows="3"
                                      placeholder="Contoh: baru dikirim 99, sisanya kirim 30 nov / proses dokumen di genero..."
                                      class="w-full text-xs rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-800 dark:text-white py-2 px-3 focus:ring-blue-500"></textarea>
                        </div>

                        <div class="flex items-center justify-end gap-2 pt-3 border-t border-gray-100 dark:border-gray-800">
                            <button type="button"
                                    wire:click="tutupQuickModal"
                                    class="px-4 py-2 rounded-xl border border-gray-300 dark:border-gray-700 font-bold text-gray-600 dark:text-gray-400 hover:bg-gray-50 dark:hover:bg-gray-800 cursor-pointer">
                                Batal
                            </button>
                            <button type="submit"
                                    class="px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold shadow-sm cursor-pointer">
                                Simpan Perubahan
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        @endif

    </div>
</x-filament-panels::page>
