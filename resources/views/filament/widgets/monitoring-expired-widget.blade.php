<x-filament-widgets::widget>
    @php
        $data = $this->monitoringData;
        $counts = $data['counts'];
        $items = $data['items'];

        $isSafeActive = $selectedFilter === 'Safe';
        $isWarningActive = in_array($selectedFilter, ['Warning', 'warning_danger'], true);
        $isDangerActive = in_array($selectedFilter, ['Danger', 'warning_danger'], true);
        $isExpiredActive = $selectedFilter === 'Expired';

        $activeFilterLabel = match ($selectedFilter) {
            'Safe' => 'Safe (≥ 2 Tahun)',
            'Warning' => 'Warning (Menuju 1 Tahun)',
            'Danger' => 'Danger (Beberapa Bulan Lagi)',
            'Expired' => 'Expired (Melebihi Tgl Expired)',
            'all' => 'Semua Status Expired',
            default => 'Warning (Menuju 1 Tahun) & Danger (Beberapa Bulan Lagi)',
        };
    @endphp

    <div class="rounded-2xl bg-white dark:bg-gray-900 shadow-sm ring-1 ring-gray-950/5 dark:ring-white/10 overflow-hidden antialiased">
        <!-- Header & Filter Status Expired Klik-able -->
        <div class="px-5 sm:px-6 py-5 border-b border-gray-200 dark:border-gray-800 space-y-4">
            <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
                <div>
                    <div class="flex flex-wrap items-center gap-2.5">
                        <h3 class="text-base font-extrabold tracking-tight text-gray-900 dark:text-white">
                            Tabel Barang Monitoring Expired
                        </h3>
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-blue-50 text-blue-700 border border-blue-200">
                            {{ number_format($data['total'], 0, ',', '.') }} Barang
                        </span>
                    </div>
                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">
                        Klik salah satu status di bawah untuk memfilter daftar barang. Menampilkan: <strong class="text-gray-800 dark:text-gray-200">{{ $activeFilterLabel }}</strong>
                    </p>
                </div>

                <!-- Pencarian & Jumlah Tampilan -->
                <div class="flex flex-wrap items-center gap-2">
                    <div class="relative">
                        <input
                            type="text"
                            wire:model.live.debounce.250ms="search"
                            placeholder="Cari nama barang / no / kategori..."
                            class="w-60 sm:w-64 rounded-xl border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-800 px-3.5 py-2 text-xs font-medium text-gray-900 dark:text-white focus:border-blue-600 focus:ring-2 focus:ring-blue-500/20 outline-none"
                        />
                        @if ($search !== '')
                            <button
                                type="button"
                                wire:click="$set('search', '')"
                                class="absolute inset-y-0 right-2.5 flex items-center text-gray-400 hover:text-gray-700 text-xs font-bold cursor-pointer"
                            >
                                ✕
                            </button>
                        @endif
                    </div>

                    <select
                        wire:model.live="perPage"
                        class="rounded-xl border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-800 px-3 py-2 text-xs font-semibold text-gray-700 dark:text-gray-200 outline-none"
                        title="Jumlah baris per halaman"
                    >
                        <option value="15">15 baris</option>
                        <option value="25">25 baris</option>
                        <option value="50">50 baris</option>
                        <option value="0">Semua</option>
                    </select>

                    <a
                        href="{{ \App\Filament\Pages\KelolaBarang::getUrl() }}"
                        wire:navigate
                        class="inline-flex items-center gap-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 dark:bg-gray-800 dark:hover:bg-gray-700 px-3 py-2 text-xs font-bold text-slate-700 dark:text-gray-200 transition"
                    >
                        <span>Buka Kelola Barang →</span>
                    </a>
                </div>
            </div>

            <!-- Tombol Filter Status Expired -->
            <div class="flex flex-wrap items-center gap-2 pt-1">
                <span class="text-xs font-semibold text-gray-500 mr-1">Filter Status:</span>

                <!-- 1. Safe (>= 2 Tahun) -->
                <button
                    type="button"
                    wire:click="pilihFilter('Safe')"
                    class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full text-xs font-bold transition cursor-pointer"
                    style="{{ $isSafeActive
                        ? 'background-color: #059669; color: #ffffff; border: 2px solid #047857; box-shadow: 0 2px 6px rgba(5,150,105,0.28);'
                        : 'background-color: #ecfdf5; color: #059669; border: 1px solid #a7f3d0;' }}"
                >
                    <span class="w-2 h-2 rounded-full" style="background-color: {{ $isSafeActive ? '#ffffff' : '#10b981' }};"></span>
                    <span>Safe (&ge; 2 Tahun)</span>
                    <span class="px-1.5 py-0.2 rounded-full text-[11px] font-extrabold"
                          style="{{ $isSafeActive ? 'background-color: rgba(255,255,255,0.22); color: #ffffff;' : 'background-color: #d1fae5; color: #065f46;' }}">
                        {{ $counts['Safe'] }}
                    </span>
                </button>

                <!-- 2. Warning (Menuju 1 Tahun) -->
                <button
                    type="button"
                    wire:click="pilihFilter('Warning')"
                    class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full text-xs font-bold transition cursor-pointer"
                    style="{{ $isWarningActive
                        ? 'background-color: #d97706; color: #ffffff; border: 2px solid #b45309; box-shadow: 0 2px 6px rgba(217,119,6,0.28);'
                        : 'background-color: #fffbeb; color: #d97706; border: 1px solid #fde68a;' }}"
                >
                    <span class="w-2 h-2 rounded-full" style="background-color: {{ $isWarningActive ? '#ffffff' : '#f59e0b' }};"></span>
                    <span>Warning (Menuju 1 Tahun)</span>
                    <span class="px-1.5 py-0.2 rounded-full text-[11px] font-extrabold"
                          style="{{ $isWarningActive ? 'background-color: rgba(255,255,255,0.22); color: #ffffff;' : 'background-color: #fef3c7; color: #92400e;' }}">
                        {{ $counts['Warning'] }}
                    </span>
                </button>

                <!-- 3. Danger (Beberapa Bulan Lagi) -->
                <button
                    type="button"
                    wire:click="pilihFilter('Danger')"
                    class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full text-xs font-bold transition cursor-pointer"
                    style="{{ $isDangerActive
                        ? 'background-color: #e11d48; color: #ffffff; border: 2px solid #be123c; box-shadow: 0 2px 6px rgba(225,29,72,0.28);'
                        : 'background-color: #fef2f2; color: #e11d48; border: 1px solid #fecdd3;' }}"
                >
                    <span class="w-2 h-2 rounded-full" style="background-color: {{ $isDangerActive ? '#ffffff' : '#f43f5e' }};"></span>
                    <span>Danger (Beberapa Bulan Lagi)</span>
                    <span class="px-1.5 py-0.2 rounded-full text-[11px] font-extrabold"
                          style="{{ $isDangerActive ? 'background-color: rgba(255,255,255,0.22); color: #ffffff;' : 'background-color: #ffe4e6; color: #9f1239;' }}">
                        {{ $counts['Danger'] }}
                    </span>
                </button>

                <!-- 4. Expired (Melebihi Tgl Expired) -->
                <button
                    type="button"
                    wire:click="pilihFilter('Expired')"
                    class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full text-xs font-bold transition cursor-pointer"
                    style="{{ $isExpiredActive
                        ? 'background-color: #450a0a; color: #ffffff; border: 2px solid #7f1d1d; box-shadow: 0 2px 6px rgba(127,29,29,0.35);'
                        : 'background-color: #7f1d1d; color: #ffffff; border: 1px solid #991b1b; opacity: 0.85;' }}"
                >
                    <span class="w-2 h-2 rounded-full" style="background-color: #fca5a5;"></span>
                    <span>Expired (Melebihi Tgl Expired)</span>
                    <span class="px-1.5 py-0.2 rounded-full text-[11px] font-extrabold"
                          style="background-color: rgba(255,255,255,0.2); color: #ffffff;">
                        {{ $counts['Expired'] }}
                    </span>
                </button>

                <!-- Shortcut Reset ke Default (Warning + Danger) bila sedang memilih filter lain -->
                @if ($selectedFilter !== 'warning_danger')
                    <button
                        type="button"
                        wire:click="pilihFilter('warning_danger')"
                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-bold bg-slate-100 hover:bg-slate-200 text-slate-700 border border-slate-300 transition cursor-pointer"
                    >
                        <span>↺ Warning + Danger ({{ $counts['warning_danger'] }})</span>
                    </button>
                @endif

                <button
                    type="button"
                    wire:click="pilihFilter('all')"
                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-bold transition cursor-pointer {{ $selectedFilter === 'all' ? 'bg-slate-800 text-white border border-slate-900' : 'bg-white hover:bg-slate-50 text-slate-600 border border-slate-300' }}"
                >
                    <span>Semua ({{ $counts['all'] }})</span>
                </button>
            </div>
        </div>

        <!-- Tabel Data Barang Terfilter Expired -->
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs sm:text-sm">
                <thead>
                    <tr class="bg-slate-50 dark:bg-gray-800/80 border-b border-gray-200 dark:border-gray-800 text-[11px] font-extrabold uppercase tracking-wider text-slate-600 dark:text-gray-300">
                        <th class="py-3 px-4 w-16">No</th>
                        <th class="py-3 px-4">Nama Barang</th>
                        <th class="py-3 px-4">Kategori</th>
                        <th class="py-3 px-4 text-right w-28">Jumlah</th>
                        <th class="py-3 px-4 text-center w-28">Tgl Masuk</th>
                        <th class="py-3 px-4 text-center w-32">Expired</th>
                        <th class="py-3 px-4 w-40">Masa Berlaku</th>
                        <th class="py-3 px-4 text-center w-36">Status Expired</th>
                        <th class="py-3 px-4 text-center w-32">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                    @forelse ($items as $item)
                        @php
                            $status = $item->status_expired_info;
                            $racikBadge = $item->status_racikan_badge;
                            $batchLain = $item->expired_batch_lain;
                        @endphp
                        <tr class="hover:bg-slate-50/80 dark:hover:bg-gray-800/40 transition-colors">
                            <td class="py-3 px-4 font-mono text-xs font-bold text-slate-600 dark:text-slate-300">
                                {{ $item->no }}
                            </td>
                            <td class="py-3 px-4 font-semibold text-slate-900 dark:text-white">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <span>{{ $item->nama_barang }}</span>
                                    <span style="background-color: {{ $racikBadge['bg'] }}; color: {{ $racikBadge['text'] }}; border: 1px solid {{ $racikBadge['border'] }};"
                                          class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-bold">
                                        {{ $racikBadge['label'] }}
                                    </span>
                                </div>
                            </td>
                            <td class="py-3 px-4 text-xs font-medium text-slate-600 dark:text-slate-300">
                                {{ $item->kategori ?: '-' }}
                            </td>
                            <td class="py-3 px-4 text-right font-bold tabular-nums text-slate-800 dark:text-slate-200 whitespace-nowrap">
                                {{ number_format($item->jumlah, 0, ',', '.') }}
                                <span class="text-[11px] font-normal text-slate-400">{{ $item->satuan ?: 'pcs' }}</span>
                            </td>
                            <td class="py-3 px-4 text-center text-xs tabular-nums text-slate-600 dark:text-slate-300 whitespace-nowrap">
                                {{ $item->tanggal_masuk ? $item->tanggal_masuk->format('j/n/y') : '-' }}
                            </td>
                            <td class="py-3 px-4 text-center text-xs font-bold tabular-nums text-slate-800 dark:text-slate-200 whitespace-nowrap">
                                <div>{{ $item->tanggal_expired ? $item->tanggal_expired->format('j/n/y') : '-' }}</div>
                                @if (count($batchLain) > 0)
                                    <div class="mt-0.5 flex flex-wrap justify-center gap-1">
                                        @foreach ($batchLain as $expLain)
                                            <span class="inline-block px-1.5 py-0.5 rounded bg-purple-50 text-purple-700 border border-purple-200 text-[10px] font-bold">
                                                +Exp {{ $expLain }}
                                            </span>
                                        @endforeach
                                    </div>
                                @endif
                            </td>
                            <td class="py-3 px-4 text-xs font-medium text-slate-700 dark:text-slate-300 whitespace-nowrap">
                                {{ $item->masa_berlaku }}
                            </td>
                            <td class="py-3 px-4 text-center whitespace-nowrap">
                                <span style="background-color: {{ $status['bg'] }}; color: {{ $status['text'] }}; border: 1px solid {{ $status['border'] }};"
                                      class="inline-flex items-center justify-center min-w-[82px] px-2.5 py-1 rounded-full text-xs font-bold tracking-wide shadow-2xs">
                                    {{ $status['label'] }}
                                </span>
                            </td>
                            <td class="py-3 px-4 text-center whitespace-nowrap">
                                <div class="inline-flex items-center justify-center gap-1.5">
                                    <a href="{{ \App\Filament\Pages\DetailBarang::getUrl(['record' => $item->id]) }}"
                                       wire:navigate
                                       class="inline-flex items-center gap-1 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200 px-2.5 py-1 text-xs font-semibold transition-colors">
                                        <span>Detail</span>
                                    </a>
                                    <a href="{{ \App\Filament\Pages\EditBarang::getUrl(['record' => $item->id]) }}"
                                       wire:navigate
                                       class="inline-flex items-center gap-1 rounded-lg bg-blue-50 hover:bg-blue-100 text-blue-700 border border-blue-200 px-2.5 py-1 text-xs font-semibold transition-colors">
                                        <span>Edit</span>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="py-10 px-4 text-center text-xs sm:text-sm text-slate-500">
                                Tidak ada data barang dengan status <strong>{{ $activeFilterLabel }}</strong>{{ $search !== '' ? " untuk pencarian \"{$search}\"" : '' }}.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Footer Pagination -->
        @if ($data['total'] > 0)
            <div class="px-5 sm:px-6 py-3.5 bg-slate-50/70 dark:bg-gray-800/50 border-t border-gray-200 dark:border-gray-800 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 text-xs text-slate-600 dark:text-gray-300">
                <div>
                    Menampilkan <strong>{{ $data['from'] }}–{{ $data['to'] }}</strong> dari <strong>{{ $data['total'] }}</strong> barang
                </div>

                @if ($data['last_page'] > 1)
                    <div class="flex items-center gap-1.5">
                        <button
                            type="button"
                            wire:click="gotoPage({{ $data['current_page'] - 1 }})"
                            @disabled($data['current_page'] <= 1)
                            class="px-3 py-1.5 rounded-lg border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-800 font-bold disabled:opacity-40 cursor-pointer disabled:cursor-not-allowed"
                        >
                            ‹ Sebelumnya
                        </button>
                        <span class="px-2 font-semibold">
                            Hal. {{ $data['current_page'] }} / {{ $data['last_page'] }}
                        </span>
                        <button
                            type="button"
                            wire:click="gotoPage({{ $data['current_page'] + 1 }})"
                            @disabled($data['current_page'] >= $data['last_page'])
                            class="px-3 py-1.5 rounded-lg border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-800 font-bold disabled:opacity-40 cursor-pointer disabled:cursor-not-allowed"
                        >
                            Berikutnya ›
                        </button>
                    </div>
                @endif
            </div>
        @endif
    </div>
</x-filament-widgets::widget>
