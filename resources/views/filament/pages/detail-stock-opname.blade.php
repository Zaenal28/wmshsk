<x-filament-panels::page>
    <div class="space-y-5 antialiased">

        <!-- Navigasi Kembali & Tombol Cetak / Simpan -->
        <div class="flex flex-wrap items-center justify-between gap-3">
            <a href="{{ \App\Filament\Pages\StockOpname::getUrl() }}"
               wire:navigate
               class="inline-flex items-center gap-1.5 text-xs font-bold text-gray-600 dark:text-gray-300 hover:text-blue-600 transition">
                <x-filament::icon icon="heroicon-m-arrow-left" class="w-4 h-4" />
                <span>Kembali ke Daftar Stock Opname</span>
            </a>

            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('stock-opname.pdf', ['record' => $opname->id]) }}"
                   target="_blank"
                   class="inline-flex items-center gap-1.5 rounded-xl bg-rose-600 hover:bg-rose-700 text-white font-bold px-3.5 py-2 text-xs shadow-sm transition">
                    <x-filament::icon icon="heroicon-m-printer" class="w-4 h-4" />
                    <span>Cetak PDF</span>
                </a>

                <a href="{{ route('stock-opname.excel', ['record' => $opname->id]) }}"
                   class="inline-flex items-center gap-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold px-3.5 py-2 text-xs shadow-sm transition">
                    <x-filament::icon icon="heroicon-m-document-arrow-down" class="w-4 h-4" />
                    <span>Cetak Excel (.xls)</span>
                </a>

                <button type="button"
                        wire:click="simpanHasilFisik(false)"
                        class="inline-flex items-center gap-1.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold px-4 py-2 text-xs shadow-sm transition cursor-pointer">
                    <x-filament::icon icon="heroicon-m-check" class="w-4 h-4" />
                    <span>Simpan Hasil Fisik</span>
                </button>

                @if ($opname->status !== \App\Models\StockOpname::STATUS_SELESAI)
                    <button type="button"
                            wire:click="simpanHasilFisik(true)"
                            class="inline-flex items-center gap-1.5 rounded-xl bg-purple-600 hover:bg-purple-700 text-white font-bold px-4 py-2 text-xs shadow-sm transition cursor-pointer">
                        <x-filament::icon icon="heroicon-m-check-badge" class="w-4 h-4" />
                        <span>Simpan &amp; Tandai Selesai</span>
                    </button>
                @endif
            </div>
        </div>

        <!-- Info Header Dokumen Opname -->
        <div class="rounded-2xl bg-white dark:bg-gray-900 shadow-sm ring-1 ring-gray-950/5 dark:ring-white/10 p-5">
            <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
                <div>
                    <div class="text-sm font-black uppercase tracking-wide text-slate-900 dark:text-white">
                        {{ $opname->judul }}
                    </div>
                    <div class="mt-1 flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-slate-600 dark:text-slate-300">
                        <span><b>Kode:</b> <span class="font-mono text-blue-600">{{ $opname->kode_opname }}</span></span>
                        <span><b>Tanggal:</b> {{ $opname->tanggal_mulai->format('d/m/Y') }} s/d {{ $opname->tanggal_selesai->format('d/m/Y') }}</span>
                        <span><b>Bulan:</b> {{ $opname->bulan_label }}</span>
                        <span><b>Auditor:</b> {{ $opname->auditor ?: '-' }}</span>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <select wire:model.live="filterKategori"
                            class="text-xs rounded-xl border-gray-200 dark:border-gray-700 dark:bg-gray-800 dark:text-white py-2 px-3 focus:ring-blue-500">
                        <option value="">Semua Kategori</option>
                        @foreach ($this->kategoriList as $kat)
                            <option value="{{ $kat }}">{{ $kat }}</option>
                        @endforeach
                    </select>

                    <input type="text"
                           wire:model.live.debounce.250ms="search"
                           placeholder="Cari nama produk..."
                           class="w-52 text-xs rounded-xl border-gray-200 dark:border-gray-700 dark:bg-gray-800 dark:text-white py-2 px-3 focus:ring-blue-500" />
                </div>
            </div>
        </div>

        <!-- Tabel Spreadsheet Stock Opname (Format Persis Template + Kolom Input Fisik) -->
        <div class="rounded-2xl bg-white dark:bg-gray-900 shadow-sm ring-1 ring-gray-950/5 dark:ring-white/10 overflow-hidden">
            <div class="overflow-x-auto w-full">
                <table class="w-full text-xs border-collapse">
                    <thead>
                        <tr class="bg-emerald-100/80 dark:bg-emerald-950/60 text-slate-900 dark:text-slate-100 font-extrabold text-center border-b border-slate-300 dark:border-slate-700">
                            <th class="py-2.5 px-2 border-r border-slate-300 dark:border-slate-700 w-12">no.</th>
                            <th class="py-2.5 px-3 border-r border-slate-300 dark:border-slate-700 text-left min-w-[220px]">Nama Produk</th>
                            <th class="py-2.5 px-2 border-r border-slate-300 dark:border-slate-700 w-24">Rata Rata<br>3 bulan</th>
                            <th class="py-2.5 px-2 border-r border-slate-300 dark:border-slate-700 w-24">Rata Rata<br>1 bulan</th>
                            <th class="py-2.5 px-2 border-r border-slate-300 dark:border-slate-700 w-20">Stok<br>akhir</th>
                            <th class="py-2.5 px-2 border-r border-slate-300 dark:border-slate-700 w-20">ED 1</th>
                            <th class="py-2.5 px-2 border-r border-slate-300 dark:border-slate-700 w-20">ED 2</th>
                            <th class="py-2.5 px-2.5 border-r border-slate-300 dark:border-slate-700 w-28 bg-amber-100/80 dark:bg-amber-950/50">Stok Fisik</th>
                            <th class="py-2.5 px-2 border-r border-slate-300 dark:border-slate-700 w-20 bg-amber-100/80 dark:bg-amber-950/50">Selisih</th>
                            <th class="py-2.5 px-3 min-w-[180px] bg-amber-100/80 dark:bg-amber-950/50">Keterangan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                        @forelse ($this->filteredGroups as $kategori => $items)
                            <tr class="bg-slate-100 dark:bg-gray-800/80 font-extrabold border-y border-slate-300 dark:border-slate-700">
                                <td colspan="10" class="py-2 px-4 text-left uppercase tracking-wide text-slate-800 dark:text-slate-200 text-xs">
                                    {{ $kategori }} ({{ $items->count() }} Produk)
                                </td>
                            </tr>
                            @foreach ($items as $item)
                                @php
                                    $rawFisik = trim((string) ($inputs[$item->id]['stok_fisik'] ?? ''));
                                    $liveSelisih = ($rawFisik !== '' && is_numeric($rawFisik))
                                        ? ((int) $rawFisik - (int) $item->stok_akhir)
                                        : null;
                                @endphp
                                <tr class="hover:bg-slate-50/80 dark:hover:bg-slate-800/40 text-center text-slate-800 dark:text-slate-200"
                                    wire:key="opname-row-{{ $item->id }}">
                                    <td class="py-2 px-2 border-r border-slate-200 dark:border-slate-800 font-mono text-[11px] font-bold text-slate-500">
                                        {{ $item->no_urut }}
                                    </td>
                                    <td class="py-2 px-3 border-r border-slate-200 dark:border-slate-800 text-left font-bold text-slate-900 dark:text-white">
                                        {{ $item->nama_barang }}
                                    </td>
                                    <td class="py-2 px-2 border-r border-slate-200 dark:border-slate-800 tabular-nums">
                                        {{ $item->rata_3_bulan ?: '-' }}
                                    </td>
                                    <td class="py-2 px-2 border-r border-slate-200 dark:border-slate-800 tabular-nums">
                                        {{ $item->rata_1_bulan ?: '-' }}
                                    </td>
                                    <td class="py-2 px-2 border-r border-slate-200 dark:border-slate-800 font-black tabular-nums bg-slate-50/70 dark:bg-slate-800/40">
                                        {{ $item->stok_akhir }}
                                    </td>
                                    <td class="py-2 px-2 border-r border-slate-200 dark:border-slate-800 text-[11px]">
                                        {{ $item->ed_1 ?: '-' }}
                                    </td>
                                    <td class="py-2 px-2 border-r border-slate-200 dark:border-slate-800 text-[11px]">
                                        {{ $item->ed_2 ?: '-' }}
                                    </td>
                                    <td class="py-1.5 px-2 border-r border-slate-200 dark:border-slate-800 bg-amber-50/30 dark:bg-amber-950/10">
                                        <input type="number"
                                               min="0"
                                               wire:model.live.debounce.300ms="inputs.{{ $item->id }}.stok_fisik"
                                               placeholder="..."
                                               class="w-full text-xs text-center font-bold rounded-lg border-amber-300 dark:border-gray-700 dark:bg-gray-800 dark:text-white py-1 px-2 focus:ring-blue-500" />
                                    </td>
                                    <td class="py-2 px-2 border-r border-slate-200 dark:border-slate-800 font-extrabold tabular-nums">
                                        @if ($liveSelisih !== null)
                                            <span class="{{ $liveSelisih < 0 ? 'text-rose-600' : ($liveSelisih > 0 ? 'text-blue-600' : 'text-emerald-600') }}">
                                                {{ $liveSelisih > 0 ? '+' . $liveSelisih : $liveSelisih }}
                                            </span>
                                        @else
                                            <span class="text-slate-300">-</span>
                                        @endif
                                    </td>
                                    <td class="py-1.5 px-2">
                                        <input type="text"
                                               wire:model="inputs.{{ $item->id }}.keterangan"
                                               placeholder="Catatan..."
                                               class="w-full text-xs rounded-lg border-gray-200 dark:border-gray-700 dark:bg-gray-800 dark:text-white py-1 px-2 focus:ring-blue-500" />
                                    </td>
                                </tr>
                            @endforeach
                        @empty
                            <tr>
                                <td colspan="10" class="py-10 text-center text-gray-500">
                                    Tidak ada produk yang cocok dengan filter pencarian.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- Footer Simpan -->
            <div class="px-5 py-4 bg-slate-50 dark:bg-gray-800/60 border-t border-gray-200 dark:border-gray-800 flex flex-wrap items-center justify-between gap-3">
                <div class="text-xs text-gray-500">
                    Total <b>{{ number_format($opname->total_produk) }} Produk</b> • Total Stok Akhir Sistem: <b>{{ number_format($opname->total_stok_sistem, 0, ',', '.') }}</b>
                </div>

                <div class="flex items-center gap-2">
                    <button type="button"
                            wire:click="simpanHasilFisik(false)"
                            class="inline-flex items-center gap-1.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold px-4 py-2 text-xs shadow-sm transition cursor-pointer">
                        <x-filament::icon icon="heroicon-m-check" class="w-4 h-4" />
                        <span>Simpan Hasil Fisik</span>
                    </button>
                </div>
            </div>
        </div>

    </div>
</x-filament-panels::page>
