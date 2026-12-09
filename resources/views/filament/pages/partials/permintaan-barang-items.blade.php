{{-- BAGIAN 2: FORM INPUT BARANG PERMINTAAN (OPSI A + TOMBOL CEPAT OPSI B, TIDAK MENGURANGI STOK) --}}
<div class="relative z-20 rounded-xl bg-white dark:bg-gray-900 shadow-sm ring-1 ring-gray-950/5 dark:ring-white/10 overflow-visible">
    <div class="px-6 py-4 border-b border-gray-200 dark:border-gray-800 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h3 class="text-base font-bold text-gray-800 dark:text-white">
                Form Input Barang Permintaan (Terurut Kategori Stok Gudang Pusat)
            </h3>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                Pilih kategori &amp; nama barang serta jumlah yang diminta (<b>tidak mengurangi stok barang</b>), atau gunakan <b>Input Cepat Per Kategori</b>.
            </p>
        </div>

        <button type="button"
                wire:click="bukaModalChecklist"
                class="inline-flex items-center gap-2 rounded-xl bg-purple-600 hover:bg-purple-700 active:bg-purple-800 px-4 py-2.5 text-xs font-bold text-white shadow-sm transition shrink-0 cursor-pointer">
            <x-filament::icon icon="heroicon-m-list-bullet" class="w-4 h-4" />
            <span>⚡ Input Cepat Per Kategori</span>
        </button>
    </div>

    <div class="p-6 space-y-6">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 items-end">
            {{-- Kategori Barang (Dari Stok Gudang Pusat, Terurut Baku) --}}
            <div class="lg:col-span-3">
                <label class="block text-sm font-semibold text-gray-700 dark:text-gray-200 mb-1.5">
                    Kategori Barang
                </label>
                <select wire:model.live="input_kategori"
                        class="w-full rounded-lg border border-purple-300 dark:border-gray-700 bg-white dark:bg-gray-800 px-3 py-2 text-sm font-semibold text-gray-900 dark:text-white focus:border-purple-600 focus:ring-2 focus:ring-purple-600/20 outline-none">
                    <option value="">-- Semua Kategori --</option>
                    @foreach ($this->kategoriList as $katIdx => $kat)
                        <option value="{{ $kat }}">{{ $katIdx + 1 }}. {{ $kat }}</option>
                    @endforeach
                </select>
            </div>

            {{-- Nama Barang (Dropdown Searchable terfilter Kategori + Bisa Ketik Langsung) --}}
            <div class="lg:col-span-4"
                 x-data="{
                     open: false,
                     search: @entangle('input_nama_barang').live,
                     activeKat: @entangle('input_kategori').live,
                     items: @js($this->produkKatalog),
                     get filteredItems() {
                         let list = this.items;
                         if (this.activeKat && this.activeKat.trim() !== '') {
                             const k = this.activeKat.toLowerCase();
                             list = list.filter(i => (i.kategori || '').toLowerCase() === k);
                         }
                         if (!this.search || this.search.trim() === '') {
                             return list;
                         }
                         const q = this.search.toLowerCase();
                         return list.filter(i =>
                             i.nama_barang.toLowerCase().includes(q) ||
                             (i.kategori || '').toLowerCase().includes(q)
                         );
                     },
                     selectItem(item) {
                         this.search = item.nama_barang;
                         this.open = false;
                         $wire.pilihProdukKatalog(item.key);
                     }
                 }"
                 @click.outside="open = false">
                <label class="block text-sm font-semibold text-gray-700 dark:text-gray-200 mb-1.5">
                    Nama Barang <span class="text-rose-600">*</span>
                </label>
                <div class="relative flex items-center gap-1.5">
                    <div class="relative w-full">
                        <input type="text"
                               x-model="search"
                               @focus="open = true"
                               @input="open = true"
                               @keydown.escape.window="open = false"
                               placeholder="--Pilih atau ketik nama barang--"
                               autocomplete="off"
                               class="w-full rounded-lg border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-800 pl-3.5 pr-9 py-2 text-sm text-gray-900 dark:text-white focus:border-blue-600 focus:ring-2 focus:ring-blue-600/20 outline-none" />

                        <button type="button"
                                @click="open = !open"
                                class="absolute inset-y-0 right-0 flex items-center pr-3 text-gray-400 hover:text-gray-600">
                            <x-filament::icon icon="heroicon-m-chevron-up-down" class="w-4 h-4" />
                        </button>

                        <div x-show="open"
                             x-transition
                             style="display: none;"
                             class="absolute z-50 mt-1 w-full max-h-72 overflow-y-auto rounded-lg bg-white dark:bg-gray-800 shadow-2xl border border-gray-200 dark:border-gray-700 py-1 text-sm">
                            <template x-for="item in filteredItems" :key="item.key">
                                <button type="button"
                                        @click="selectItem(item)"
                                        class="w-full text-left px-3.5 py-2 hover:bg-blue-50 dark:hover:bg-gray-700 flex items-center justify-between gap-2 transition-colors border-b border-gray-100/80 dark:border-gray-700/50 last:border-0">
                                    <span class="font-semibold text-gray-900 dark:text-white truncate" x-text="item.nama_barang"></span>
                                    <span class="text-[10px] font-bold px-1.5 py-0.5 rounded bg-purple-50 text-purple-700 border border-purple-200 shrink-0"
                                          x-text="item.kategori"></span>
                                </button>
                            </template>

                            <div x-show="filteredItems.length === 0"
                                 class="px-3.5 py-2.5 text-xs text-gray-500 dark:text-gray-400 text-center">
                                Gunakan nama yang Anda ketik jika barang tidak ada di daftar.
                            </div>
                        </div>
                    </div>

                    <button type="button"
                            wire:click="bukaModalBarang"
                            title="Pilih dari daftar Master Barang"
                            class="inline-flex items-center justify-center rounded-lg bg-blue-600 hover:bg-blue-700 text-white px-3 py-2.5 shadow-sm transition shrink-0">
                        <x-filament::icon icon="heroicon-m-magnifying-glass" class="w-4 h-4" />
                    </button>
                </div>
            </div>

            {{-- Jumlah --}}
            <div class="lg:col-span-2">
                <label class="block text-sm font-semibold text-gray-700 dark:text-gray-200 mb-1.5">
                    Jumlah <span class="text-rose-600">*</span>
                </label>
                <input type="number"
                       min="1"
                       wire:model="input_jumlah"
                       wire:keydown.enter.prevent="tambahItemKeTabel"
                       placeholder="Jumlah..."
                       class="w-full rounded-lg border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-800 px-3.5 py-2 text-sm font-semibold text-gray-900 dark:text-white focus:border-blue-600 focus:ring-2 focus:ring-blue-600/20 outline-none" />
            </div>

            {{-- Keterangan (Opsional) --}}
            <div class="lg:col-span-3">
                <label class="block text-sm font-semibold text-gray-700 dark:text-gray-200 mb-1.5">
                    Keterangan <span class="text-[11px] font-normal text-gray-400">(opsional)</span>
                </label>
                <input type="text"
                       wire:model="input_keterangan"
                       wire:keydown.enter.prevent="tambahItemKeTabel"
                       placeholder="Contoh: Stok menipis / Emergency"
                       class="w-full rounded-lg border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-800 px-3.5 py-2 text-sm text-gray-900 dark:text-white focus:border-blue-600 focus:ring-2 focus:ring-blue-600/20 outline-none" />
            </div>
        </div>

        {{-- Tombol Reset & Tambah --}}
        <div class="flex items-center justify-end gap-2">
            <button type="button"
                    wire:click="resetItemInput"
                    class="rounded-lg bg-gray-200 hover:bg-gray-300 dark:bg-gray-700 dark:hover:bg-gray-600 px-4 py-2 text-xs font-semibold text-gray-700 dark:text-gray-200 transition cursor-pointer">
                Reset
            </button>
            <button type="button"
                    wire:click="tambahItemKeTabel"
                    class="rounded-lg {{ $editingIndex >= 0 ? 'bg-amber-600 hover:bg-amber-700' : 'bg-blue-600 hover:bg-blue-700' }} px-5 py-2 text-xs font-bold text-white shadow-sm transition cursor-pointer">
                {{ $editingIndex >= 0 ? 'Update Item' : '+ Tambah ke Tabel' }}
            </button>
        </div>

        {{-- BAGIAN 3: TABEL BARANG (TERURUT & BERKELOMPOK PER KATEGORI STOK GUDANG PUSAT) --}}
        <div class="mt-4">
            <h4 class="text-sm font-bold text-gray-800 dark:text-gray-200 mb-2">
                Tabel Barang Permintaan ({{ count($items) }} Item)
            </h4>
            <div class="overflow-x-auto border border-gray-200 dark:border-gray-700 rounded-lg">
                <table class="w-full text-left border-collapse text-sm">
                    <thead>
                        <tr class="bg-slate-50 dark:bg-gray-800 border-b border-gray-200 dark:border-gray-700 text-xs font-bold uppercase text-gray-700 dark:text-gray-300">
                            <th class="py-2.5 px-4 border-r border-gray-200 dark:border-gray-700 w-16 text-center">No</th>
                            <th class="py-2.5 px-4 border-r border-gray-200 dark:border-gray-700">Nama Barang</th>
                            <th class="py-2.5 px-4 border-r border-gray-200 dark:border-gray-700 text-right w-28">Jumlah</th>
                            <th class="py-2.5 px-4 border-r border-gray-200 dark:border-gray-700">Keterangan</th>
                            <th class="py-2.5 px-4 text-center w-36">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                        @php $rowNum = 0; @endphp
                        @forelse ($this->itemsGrouped as $kategoriName => $groupItems)
                            <tr class="bg-purple-50/90 dark:bg-purple-950/40 border-y border-purple-200 dark:border-purple-800">
                                <td colspan="5" class="py-2 px-4 text-xs font-extrabold uppercase tracking-wide text-purple-900 dark:text-purple-200">
                                    ✦ {{ $kategoriName }} ({{ $groupItems->count() }} Barang)
                                </td>
                            </tr>
                            @foreach ($groupItems as $item)
                                @php
                                    $rowNum++;
                                    $idx = $item['_index'];
                                @endphp
                                <tr class="{{ $editingIndex === $idx ? 'bg-amber-50 dark:bg-amber-950/30 ring-1 ring-amber-400' : 'hover:bg-slate-50/80 dark:hover:bg-gray-800/50' }}">
                                    <td class="py-2.5 px-4 border-r border-gray-200 dark:border-gray-700 font-mono text-xs font-bold text-center">
                                        {{ $rowNum }}
                                    </td>
                                    <td class="py-2.5 px-4 border-r border-gray-200 dark:border-gray-700 font-semibold text-gray-900 dark:text-white">
                                        {{ $item['nama_barang'] }}
                                    </td>
                                    <td class="py-2.5 px-4 border-r border-gray-200 dark:border-gray-700 text-right font-bold tabular-nums">
                                        {{ number_format((int) $item['jumlah'], 0, ',', '.') }}
                                    </td>
                                    <td class="py-2.5 px-4 border-r border-gray-200 dark:border-gray-700 text-gray-600 dark:text-gray-300 text-xs">
                                        {{ !empty($item['keterangan']) ? $item['keterangan'] : '-' }}
                                    </td>
                                    <td class="py-2.5 px-4 text-center">
                                        <div class="inline-flex items-center gap-1.5 justify-center">
                                            <button type="button"
                                                    wire:click="editItemDariTabel({{ $idx }})"
                                                    class="inline-flex items-center gap-1 rounded bg-amber-50 hover:bg-amber-100 text-amber-700 border border-amber-200 px-2.5 py-1 text-xs font-semibold transition cursor-pointer">
                                                Edit
                                            </button>
                                            <button type="button"
                                                    wire:click="hapusItemDariTabel({{ $idx }})"
                                                    class="inline-flex items-center gap-1 rounded bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 px-2.5 py-1 text-xs font-semibold transition cursor-pointer">
                                                Hapus
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        @empty
                            <tr>
                                <td colspan="5" class="py-6 text-center text-gray-400 text-xs">
                                    Belum ada barang yang ditambahkan. Pilih kategori &amp; barang di atas atau klik <b>⚡ Input Cepat Per Kategori</b>.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                    @if (!empty($items))
                        <tfoot>
                            <tr class="bg-slate-100 dark:bg-gray-800 font-bold">
                                <td colspan="2" class="py-2.5 px-4 text-right uppercase text-xs">Total Jumlah Barang:</td>
                                <td class="py-2.5 px-4 text-right tabular-nums text-blue-600 dark:text-blue-400">
                                    {{ number_format(collect($items)->sum('jumlah'), 0, ',', '.') }}
                                </td>
                                <td colspan="2"></td>
                            </tr>
                        </tfoot>
                    @endif
                </table>
            </div>
        </div>

        {{-- Tombol Simpan Utama --}}
        <div class="flex items-center justify-end gap-3 pt-4 border-t border-gray-200 dark:border-gray-800">
            <a href="{{ \App\Filament\Pages\KelolaPermintaan::getUrl() }}"
               wire:navigate
               class="rounded-lg border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-800 hover:bg-gray-50 px-5 py-2.5 text-sm font-semibold text-gray-700 dark:text-gray-200 transition">
                Batal
            </a>
            <button type="button"
                    wire:click="{{ $submitAction }}"
                    class="inline-flex items-center gap-2 rounded-lg bg-blue-600 hover:bg-blue-700 px-6 py-2.5 text-sm font-bold text-white shadow-sm transition cursor-pointer">
                <x-filament::icon icon="heroicon-m-check" class="w-4 h-4" />
                <span>{{ $submitLabel }}</span>
            </button>
        </div>
    </div>
</div>

{{-- MODAL OPSI B: INPUT CEPAT PERMINTAAN PER KATEGORI (HANYA NAMA BARANG & JUMLAH, TIDAK MENGURANGI STOK) --}}
@if ($showModalChecklist)
    <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/55 backdrop-blur-xs p-4">
        <div class="relative w-full max-w-4xl max-h-[88vh] flex flex-col rounded-2xl bg-white dark:bg-gray-900 shadow-2xl border border-gray-200 dark:border-gray-700 overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-200 dark:border-gray-800 flex items-center justify-between bg-purple-50/70 dark:bg-purple-950/30 shrink-0">
                <div>
                    <h3 class="text-sm font-extrabold text-purple-900 dark:text-purple-200">
                        ⚡ Input Cepat Permintaan Barang Per Kategori (Stok Gudang Pusat)
                    </h3>
                    <p class="text-xs text-purple-700/80 dark:text-purple-300/80 mt-0.5">
                        Isi <b>Jumlah Diminta</b> hanya pada barang yang diminta (tidak mengurangi stok gudang; kategori kosong otomatis dilewati).
                    </p>
                </div>
                <button type="button" wire:click="tutupModalChecklist" class="text-gray-400 hover:text-gray-600 text-base cursor-pointer">✕</button>
            </div>

            <div class="px-6 py-3 border-b border-gray-200 dark:border-gray-800 bg-slate-50 dark:bg-gray-800/60 flex flex-wrap items-center gap-3 shrink-0 text-xs">
                <select wire:model.live="checklistKategori"
                        class="rounded-xl border border-purple-300 dark:border-gray-700 bg-white dark:bg-gray-800 px-3 py-2 text-xs font-bold text-gray-800 dark:text-white outline-none">
                    <option value="">Semua Kategori (Urut dari Pembersih → ...)</option>
                    @foreach ($this->kategoriList as $katIdx => $kat)
                        <option value="{{ $kat }}">{{ $katIdx + 1 }}. {{ $kat }}</option>
                    @endforeach
                </select>

                <input type="text"
                       wire:model.live.debounce.250ms="checklistSearch"
                       placeholder="Cari nama barang..."
                       class="flex-1 min-w-[200px] rounded-xl border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-800 px-3.5 py-2 text-xs text-gray-900 dark:text-white outline-none" />
            </div>

            <div class="overflow-y-auto flex-1">
                <table class="w-full text-xs border-collapse">
                    <thead class="sticky top-0 bg-slate-100 dark:bg-gray-800 z-10 border-b border-gray-200 dark:border-gray-700">
                        <tr class="text-center font-bold text-slate-700 dark:text-slate-200 uppercase text-[11px]">
                            <th class="py-2.5 px-3 text-left min-w-[260px]">Nama Barang</th>
                            <th class="py-2.5 px-3 w-36 bg-purple-100/70 dark:bg-purple-950/40 text-purple-900 dark:text-purple-200">Jumlah Diminta</th>
                            <th class="py-2.5 px-3 min-w-[180px]">Keterangan (Opsional)</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                        @forelse ($this->checklistGroups as $katName => $katProducts)
                            <tr class="bg-purple-50/90 dark:bg-purple-950/40 border-y border-purple-200 dark:border-purple-800">
                                <td colspan="3" class="py-2 px-4 text-left font-extrabold uppercase tracking-wide text-purple-900 dark:text-purple-200 text-xs">
                                    ✦ {{ $katName }} ({{ $katProducts->count() }} Produk)
                                </td>
                            </tr>
                            @foreach ($katProducts as $prod)
                                @php
                                    $pKey = $prod['key'];
                                    $filled = !empty($checklistQty[$pKey]) && (int) $checklistQty[$pKey] > 0;
                                @endphp
                                <tr class="text-center transition {{ $filled ? 'bg-emerald-50/60 dark:bg-emerald-950/20' : 'hover:bg-slate-50/70 dark:hover:bg-gray-800/50' }}"
                                    wire:key="pm-chk-{{ $pKey }}">
                                    <td class="py-2 px-3 text-left font-bold text-gray-900 dark:text-white">
                                        {{ $prod['nama_barang'] }}
                                    </td>
                                    <td class="py-1.5 px-3 bg-purple-50/30 dark:bg-purple-950/10">
                                        <input type="number"
                                               min="0"
                                               wire:model.live.debounce.300ms="checklistQty.{{ $pKey }}"
                                               placeholder="0"
                                               class="w-full text-xs text-center font-extrabold rounded-lg border border-purple-300 dark:border-gray-700 dark:bg-gray-800 dark:text-white py-1.5 px-2 focus:ring-purple-500" />
                                    </td>
                                    <td class="py-1.5 px-3">
                                        <input type="text"
                                               wire:model="checklistKet.{{ $pKey }}"
                                               placeholder="Opsional..."
                                               class="w-full text-xs rounded-lg border border-gray-300 dark:border-gray-700 dark:bg-gray-800 dark:text-white py-1.5 px-2.5" />
                                    </td>
                                </tr>
                            @endforeach
                        @empty
                            <tr>
                                <td colspan="3" class="py-8 text-center text-gray-500">
                                    Tidak ada produk ditemukan.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="px-6 py-4 border-t border-gray-200 dark:border-gray-800 bg-slate-50 dark:bg-gray-800/60 flex flex-wrap items-center justify-between gap-3 shrink-0">
                @php
                    $filledCount = collect($checklistQty)->filter(fn ($v) => trim((string) $v) !== '' && (int) $v > 0)->count();
                @endphp
                <span class="text-xs font-bold text-gray-600 dark:text-gray-300">
                    Barang diisi: <span class="text-purple-700 dark:text-purple-400">{{ $filledCount }} produk</span>
                </span>

                <div class="flex items-center gap-2">
                    <button type="button"
                            wire:click="tutupModalChecklist"
                            class="rounded-xl border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-800 hover:bg-gray-50 px-4 py-2 text-xs font-bold text-gray-700 dark:text-gray-200 cursor-pointer">
                        Batal
                    </button>
                    <button type="button"
                            wire:click="terapkanChecklist"
                            class="inline-flex items-center gap-1.5 rounded-xl bg-purple-600 hover:bg-purple-700 px-5 py-2 text-xs font-bold text-white shadow-sm transition cursor-pointer">
                        <x-filament::icon icon="heroicon-m-check" class="w-4 h-4" />
                        <span>Masukkan ke Daftar Permintaan</span>
                    </button>
                </div>
            </div>
        </div>
    </div>
@endif
