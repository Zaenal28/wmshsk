<x-filament-panels::page>
    <div class="space-y-5 antialiased">

        <!-- Header & Tombol Tambah Stock Opname -->
        <div class="rounded-2xl bg-white dark:bg-gray-900 shadow-sm ring-1 ring-gray-950/5 dark:ring-white/10 p-5">
            <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
                <div class="space-y-1">
                    <h2 class="text-base font-extrabold tracking-tight text-gray-900 dark:text-white flex items-center gap-2">
                        <span class="inline-flex items-center justify-center w-8 h-8 rounded-xl bg-emerald-50 dark:bg-emerald-900/40 text-emerald-600 dark:text-emerald-400">
                            <x-filament::icon icon="heroicon-o-clipboard-document-check" class="w-5 h-5" />
                        </span>
                        <span>STOCK OPNAME GUDANG PUSAT CIANJUR</span>
                    </h2>
                    <p class="text-xs text-gray-500 dark:text-gray-400">
                        Buat rekap stock opname berdasarkan rentang tanggal (akhir bulan / periode tertentu), cetak formulir PDF atau Excel untuk hitung fisik di gudang, serta input hasil fisik langsung di sistem.
                    </p>
                </div>

                <div class="flex items-center gap-2 shrink-0">
                    <button type="button"
                            wire:click="bukaModalTambah"
                            class="inline-flex items-center gap-2 rounded-xl bg-blue-600 hover:bg-blue-700 active:bg-blue-800 px-4 py-2.5 text-xs font-bold text-white shadow-sm transition cursor-pointer">
                        <x-filament::icon icon="heroicon-m-plus" class="w-4 h-4" />
                        <span>Tambah Stock Opname</span>
                    </button>
                </div>
            </div>
        </div>

        <!-- Daftar Sesi Stock Opname -->
        <div class="rounded-2xl bg-white dark:bg-gray-900 shadow-sm ring-1 ring-gray-950/5 dark:ring-white/10 overflow-hidden">
            <div class="px-5 py-4 border-b border-gray-200 dark:border-gray-800 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div>
                    <h3 class="text-sm font-bold text-gray-900 dark:text-white">
                        Riwayat &amp; Dokumen Stock Opname ({{ $this->opnameList->count() }})
                    </h3>
                    <p class="text-xs text-gray-500 dark:text-gray-400">
                        Klik <b>Cetak PDF</b> atau <b>Cetak Excel</b> untuk mengunduh lembar hitung fisik, atau klik <b>Input Fisik</b> untuk mengisi hasil opname di sistem.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <select wire:model.live="filterStatus"
                            class="text-xs rounded-xl border-gray-200 dark:border-gray-700 dark:bg-gray-800 dark:text-white py-2 px-3 focus:ring-blue-500">
                        <option value="">Semua Status</option>
                        <option value="Draft">Draft (Belum Selesai)</option>
                        <option value="Selesai">Selesai</option>
                    </select>

                    <input type="text"
                           wire:model.live.debounce.300ms="search"
                           placeholder="Cari kode, bulan, auditor..."
                           class="w-full sm:w-56 text-xs rounded-xl border-gray-200 dark:border-gray-700 dark:bg-gray-800 dark:text-white py-2 px-3 focus:ring-blue-500" />
                </div>
            </div>

            <div class="overflow-x-auto w-full">
                <table class="w-full text-xs text-left border-collapse">
                    <thead>
                        <tr class="bg-slate-50 dark:bg-gray-800/70 text-slate-600 dark:text-slate-300 uppercase text-[11px] font-bold border-b border-gray-200 dark:border-gray-800">
                            <th class="py-3 px-4 w-12 text-center">No</th>
                            <th class="py-3 px-4">Kode Opname</th>
                            <th class="py-3 px-4">Periode Tanggal</th>
                            <th class="py-3 px-4">Bulan</th>
                            <th class="py-3 px-4 text-center">Jumlah Produk</th>
                            <th class="py-3 px-4 text-right">Stok Akhir (Sistem)</th>
                            <th class="py-3 px-4 text-right">Stok Fisik &amp; Selisih</th>
                            <th class="py-3 px-4 text-center">Status</th>
                            <th class="py-3 px-4 text-center min-w-[330px]">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                        @forelse ($this->opnameList as $idx => $row)
                            @php
                                $isSelesai = $row->status === \App\Models\StockOpname::STATUS_SELESAI;
                                $selisihTotal = $row->total_stok_fisik !== null
                                    ? ($row->total_stok_fisik - $row->total_stok_sistem)
                                    : null;
                            @endphp
                            <tr class="hover:bg-blue-50/40 dark:hover:bg-gray-800/60 transition">
                                <td class="py-3.5 px-4 text-center font-mono font-bold text-slate-500">
                                    {{ $idx + 1 }}
                                </td>
                                <td class="py-3.5 px-4">
                                    <a href="{{ \App\Filament\Pages\DetailStockOpname::getUrl(['record' => $row->id]) }}"
                                       wire:navigate
                                       class="font-mono font-bold text-blue-600 dark:text-blue-400 hover:underline">
                                        {{ $row->kode_opname }}
                                    </a>
                                    <div class="text-[10px] text-gray-400 mt-0.5">
                                        Auditor: {{ $row->auditor ?: '-' }}
                                    </div>
                                </td>
                                <td class="py-3.5 px-4 font-semibold text-slate-700 dark:text-slate-300 tabular-nums">
                                    {{ $row->tanggal_mulai->format('d/m/Y') }}
                                    <span class="text-gray-400 mx-0.5">s/d</span>
                                    {{ $row->tanggal_selesai->format('d/m/Y') }}
                                </td>
                                <td class="py-3.5 px-4 font-bold text-slate-800 dark:text-slate-200">
                                    {{ $row->bulan_label }}
                                </td>
                                <td class="py-3.5 px-4 text-center font-bold tabular-nums text-slate-700 dark:text-slate-300">
                                    {{ number_format($row->total_produk) }} Item
                                </td>
                                <td class="py-3.5 px-4 text-right font-extrabold tabular-nums text-slate-900 dark:text-white">
                                    {{ number_format($row->total_stok_sistem, 0, ',', '.') }}
                                </td>
                                <td class="py-3.5 px-4 text-right tabular-nums">
                                    @if ($row->total_stok_fisik !== null)
                                        <div class="font-extrabold text-slate-900 dark:text-white">
                                            {{ number_format($row->total_stok_fisik, 0, ',', '.') }}
                                        </div>
                                        <div class="text-[11px] font-bold {{ $selisihTotal < 0 ? 'text-rose-600' : ($selisihTotal > 0 ? 'text-blue-600' : 'text-emerald-600') }}">
                                            Selisih: {{ $selisihTotal > 0 ? '+' . number_format($selisihTotal, 0, ',', '.') : number_format($selisihTotal, 0, ',', '.') }}
                                        </div>
                                    @else
                                        <span class="text-[11px] text-gray-400 italic">Belum diinput fisik</span>
                                    @endif
                                </td>
                                <td class="py-3.5 px-4 text-center">
                                    @if ($isSelesai)
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-bold bg-emerald-100 text-emerald-800 border border-emerald-200">
                                            ✓ Selesai
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-bold bg-amber-100 text-amber-800 border border-amber-300">
                                            ● Draft
                                        </span>
                                    @endif
                                </td>
                                <td class="py-3.5 px-4 text-center">
                                    <div class="inline-flex items-center justify-center gap-1.5 flex-wrap">
                                        <a href="{{ route('stock-opname.pdf', ['record' => $row->id]) }}"
                                           target="_blank"
                                           class="inline-flex items-center gap-1 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 px-2.5 py-1.5 text-[11px] font-bold transition">
                                            <x-filament::icon icon="heroicon-m-printer" class="w-3.5 h-3.5" />
                                            <span>Cetak PDF</span>
                                        </a>

                                        <a href="{{ route('stock-opname.excel', ['record' => $row->id]) }}"
                                           class="inline-flex items-center gap-1 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200 px-2.5 py-1.5 text-[11px] font-bold transition">
                                            <x-filament::icon icon="heroicon-m-document-arrow-down" class="w-3.5 h-3.5" />
                                            <span>Cetak Excel</span>
                                        </a>

                                        <a href="{{ \App\Filament\Pages\DetailStockOpname::getUrl(['record' => $row->id]) }}"
                                           wire:navigate
                                           class="inline-flex items-center gap-1 rounded-lg bg-blue-50 hover:bg-blue-100 text-blue-700 border border-blue-200 px-2.5 py-1.5 text-[11px] font-bold transition">
                                            <x-filament::icon icon="heroicon-m-clipboard-document-list" class="w-3.5 h-3.5" />
                                            <span>Input Fisik</span>
                                        </a>

                                        <button type="button"
                                                onclick="if(confirm('Yakin ingin menghapus sesi Stock Opname {{ addslashes($row->kode_opname) }}?')) { @this.call('hapusOpname', {{ $row->id }}); }"
                                                class="inline-flex items-center gap-1 rounded-lg bg-slate-100 hover:bg-rose-100 text-slate-600 hover:text-rose-700 border border-slate-200 px-2 py-1.5 text-[11px] font-bold transition cursor-pointer">
                                            <x-filament::icon icon="heroicon-m-trash" class="w-3.5 h-3.5" />
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="py-12 text-center text-gray-500">
                                    <div class="max-w-md mx-auto space-y-2.5">
                                        <div class="text-3xl">📋</div>
                                        <div class="font-bold text-sm text-gray-800 dark:text-gray-200">
                                            Belum ada data Stock Opname.
                                        </div>
                                        <p class="text-xs text-gray-500">
                                            Klik <b>"Tambah Stock Opname"</b>, pilih rentang tanggal (misal awal s/d akhir bulan), lalu simpan untuk langsung mencetak PDF atau Excel hitung fisik.
                                        </p>
                                        <button type="button"
                                                wire:click="bukaModalTambah"
                                                class="inline-flex items-center gap-1.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold px-4 py-2 text-xs shadow-sm transition cursor-pointer">
                                            <x-filament::icon icon="heroicon-m-plus" class="w-4 h-4" />
                                            <span>Tambah Stock Opname Sekarang</span>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Modal Tambah Stock Opname (Pilih Dari Tanggal s/d Tanggal Berapa -> Simpan) -->
        @if ($showTambahModal)
            <div class="fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4">
                <div class="bg-white dark:bg-gray-900 rounded-2xl shadow-2xl border border-gray-100 dark:border-gray-800 w-full max-w-lg overflow-hidden">
                    <div class="px-6 py-4 border-b border-gray-100 dark:border-gray-800 flex items-center justify-between bg-blue-50/60 dark:bg-blue-950/30">
                        <div>
                            <h3 class="text-sm font-extrabold text-gray-900 dark:text-white">
                                Tambah Stock Opname Baru
                            </h3>
                            <p class="text-xs text-gray-500 mt-0.5">
                                Pilih rentang tanggal opname, sistem akan otomatis menarik seluruh daftar produk, rata-rata 3 &amp; 1 bulan, stok akhir, serta ED 1 &amp; ED 2.
                            </p>
                        </div>
                        <button type="button" wire:click="tutupModalTambah" class="text-gray-400 hover:text-gray-600 text-base cursor-pointer">✕</button>
                    </div>

                    <form wire:submit.prevent="simpanStockOpname" class="p-6 space-y-4 text-xs">
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block font-bold text-gray-700 dark:text-gray-300 mb-1">
                                    Dari Tanggal <span class="text-rose-500">*</span>
                                </label>
                                <input type="date"
                                       wire:model="tanggal_mulai"
                                       required
                                       class="w-full text-xs font-semibold rounded-xl border-blue-300 dark:border-gray-700 dark:bg-gray-800 dark:text-white py-2 px-3 focus:ring-blue-500" />
                            </div>

                            <div>
                                <label class="block font-bold text-gray-700 dark:text-gray-300 mb-1">
                                    Sampai Tanggal <span class="text-rose-500">*</span>
                                </label>
                                <input type="date"
                                       wire:model.live="tanggal_selesai"
                                       required
                                       class="w-full text-xs font-semibold rounded-xl border-blue-300 dark:border-gray-700 dark:bg-gray-800 dark:text-white py-2 px-3 focus:ring-blue-500" />
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block font-bold text-gray-700 dark:text-gray-300 mb-1">Kode Opname</label>
                                <input type="text"
                                       wire:model="kode_opname"
                                       class="w-full text-xs font-mono font-bold rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-800 dark:text-white py-2 px-3 focus:ring-blue-500" />
                            </div>

                            <div>
                                <label class="block font-bold text-gray-700 dark:text-gray-300 mb-1">Auditor / PIC</label>
                                <input type="text"
                                       wire:model="auditor"
                                       placeholder="Nama Admin / Auditor"
                                       class="w-full text-xs rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-800 dark:text-white py-2 px-3 focus:ring-blue-500" />
                            </div>
                        </div>

                        <div>
                            <label class="block font-bold text-gray-700 dark:text-gray-300 mb-1">Judul Dokumen</label>
                            <input type="text"
                                   wire:model="judul"
                                   class="w-full text-xs font-bold rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-800 dark:text-white py-2 px-3 focus:ring-blue-500" />
                        </div>

                        <div>
                            <label class="block font-bold text-gray-700 dark:text-gray-300 mb-1">Catatan <span class="text-gray-400 font-normal">(opsional)</span></label>
                            <input type="text"
                                   wire:model="catatan"
                                   placeholder="Misal: Stock opname tutup buku akhir bulan..."
                                   class="w-full text-xs rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-800 dark:text-white py-2 px-3 focus:ring-blue-500" />
                        </div>

                        <div class="flex items-center justify-end gap-2 pt-3 border-t border-gray-100 dark:border-gray-800">
                            <button type="button"
                                    wire:click="tutupModalTambah"
                                    class="px-4 py-2 rounded-xl border border-gray-300 dark:border-gray-700 font-bold text-gray-600 dark:text-gray-400 hover:bg-gray-50 cursor-pointer">
                                Batal
                            </button>
                            <button type="submit"
                                    class="inline-flex items-center gap-1.5 px-5 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold shadow-sm cursor-pointer">
                                <x-filament::icon icon="heroicon-m-check" class="w-4 h-4" />
                                <span>Simpan &amp; Buat Daftar Opname</span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        @endif

    </div>
</x-filament-panels::page>
