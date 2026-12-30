<x-filament-panels::page>
    <div class="mb-2 flex items-center justify-between">
        <a href="{{ \App\Filament\Pages\BarangKeluar::getUrl() }}" wire:navigate
           class="inline-flex items-center gap-2 text-sm font-medium text-gray-600 hover:text-blue-600 dark:text-gray-400 dark:hover:text-blue-400">
            <x-filament::icon icon="heroicon-m-arrow-left" class="w-4 h-4" />
            Kembali ke Tabel Barang Keluar
        </a>
    </div>

    <div class="space-y-6 antialiased">
        {{-- BAGIAN 1: FORM INPUT HEADER BARANG KELUAR --}}
        <div class="relative z-30 rounded-xl bg-white dark:bg-gray-900 shadow-sm ring-1 ring-gray-950/5 dark:ring-white/10 overflow-visible">
            <div class="px-6 py-4 border-b border-gray-200 dark:border-gray-800 bg-slate-50/60 dark:bg-gray-800/40 rounded-t-xl">
                <h3 class="text-base font-bold text-gray-900 dark:text-white">Form Informasi Surat Jalan / Barang Keluar</h3>
                <p class="text-xs text-gray-500 dark:text-gray-400">Lengkapi informasi dokumen pengeluaran barang di bawah ini.</p>
            </div>

            <div class="p-6 grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
                <div>
                    <label class="block text-sm font-semibold text-gray-700 dark:text-gray-200 mb-1.5">
                        Tanggal Keluar <span class="text-rose-600">*</span>
                    </label>
                    <input type="date" wire:model="tanggal_keluar"
                           class="w-full rounded-lg border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-800 px-3.5 py-2 text-sm text-gray-900 dark:text-white focus:border-blue-600 focus:ring-2 focus:ring-blue-600/20 outline-none" />
                    @error('tanggal_keluar') <span class="text-xs text-rose-600 mt-1 block">{{ $message }}</span> @enderror
                </div>

                <div>
                    <label class="block text-sm font-semibold text-gray-700 dark:text-gray-200 mb-1.5">
                        No Surat <span class="text-rose-600">*</span>
                    </label>
                    <input type="text" wire:model="no_surat" placeholder="Contoh: 2710 /HSKBIO/ X /2026"
                           class="w-full rounded-lg border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-800 px-3.5 py-2 text-sm font-mono text-gray-900 dark:text-white focus:border-blue-600 focus:ring-2 focus:ring-blue-600/20 outline-none" />
                    @error('no_surat') <span class="text-xs text-rose-600 mt-1 block">{{ $message }}</span> @enderror
                </div>

                <div>
                    <label class="block text-sm font-semibold text-gray-700 dark:text-gray-200 mb-1.5">
                        PIC (Admin Gudang Pusat) <span class="text-rose-600">*</span>
                    </label>
                    <input type="text" wire:model="pic" placeholder="Contoh: RAHMA"
                           class="w-full rounded-lg border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-800 px-3.5 py-2 text-sm text-gray-900 dark:text-white focus:border-blue-600 focus:ring-2 focus:ring-blue-600/20 outline-none" />
                    @error('pic') <span class="text-xs text-rose-600 mt-1 block">{{ $message }}</span> @enderror
                </div>

                <div x-data="{
                        openTujuan: false,
                        filterQuery: '',
                        tujuanVal: @entangle('tujuan').live,
                        options: @js(\App\Models\BarangKeluar::getTujuanList()),
                        get filteredOptions() {
                            if (!this.filterQuery || this.filterQuery.trim() === '') {
                                return this.options;
                            }
                            const q = this.filterQuery.toLowerCase();
                            return this.options.filter(o => o.toLowerCase().includes(q));
                        },
                        get canAddNew() {
                            const text = (this.tujuanVal || '').trim();
                            if (!text) return false;
                            const q = text.toLowerCase();
                            return !this.options.some(o => o.toLowerCase() === q);
                        },
                        selectTujuan(val) {
                            this.tujuanVal = val;
                            this.filterQuery = '';
                            this.openTujuan = false;
                        },
                        addNewTujuan() {
                            const newVal = (this.tujuanVal || '').trim();
                            if (newVal && !this.options.includes(newVal)) {
                                this.options.push(newVal);
                            }
                            this.tujuanVal = newVal;
                            this.filterQuery = '';
                            this.openTujuan = false;
                        }
                    }"
                    @click.outside="openTujuan = false">
                    <label class="block text-sm font-semibold text-gray-700 dark:text-gray-200 mb-1.5">
                        Tujuan <span class="text-rose-600">*</span>
                    </label>
                    <div class="relative">
                        <input type="text"
                               x-model="tujuanVal"
                               @focus="filterQuery = ''; openTujuan = true"
                               @click="filterQuery = ''; openTujuan = true"
                               @input="filterQuery = $event.target.value; openTujuan = true"
                               @keydown.escape.window="openTujuan = false"
                               placeholder="--Pilih atau ketik tujuan baru--"
                               autocomplete="off"
                               class="w-full rounded-lg border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-800 pl-3.5 pr-9 py-2 text-sm text-gray-900 dark:text-white focus:border-blue-600 focus:ring-2 focus:ring-blue-600/20 outline-none" />

                        <button type="button"
                                @click="filterQuery = ''; openTujuan = !openTujuan"
                                class="absolute inset-y-0 right-0 flex items-center pr-3 text-gray-400 hover:text-gray-600">
                            <x-filament::icon icon="heroicon-m-chevron-up-down" class="w-4 h-4" />
                        </button>

                        <div x-show="openTujuan"
                             x-transition
                             style="display: none;"
                             class="absolute z-50 mt-1 w-full max-h-60 overflow-y-auto rounded-lg bg-white dark:bg-gray-800 shadow-xl border border-gray-200 dark:border-gray-700 py-1 text-sm">
                            <template x-for="opt in filteredOptions" :key="opt">
                                <button type="button"
                                        @click="selectTujuan(opt)"
                                        class="w-full text-left px-3.5 py-2 hover:bg-blue-50 dark:hover:bg-gray-700 flex items-center justify-between text-gray-900 dark:text-white font-medium transition-colors">
                                    <span x-text="opt"></span>
                                </button>
                            </template>

                            <template x-if="canAddNew">
                                <button type="button"
                                        @click="addNewTujuan()"
                                        class="w-full text-left px-3.5 py-2 bg-blue-50/70 hover:bg-blue-100 dark:bg-blue-900/30 dark:hover:bg-blue-900/50 text-blue-700 dark:text-blue-300 font-semibold flex items-center gap-1.5 border-t border-gray-100 dark:border-gray-700">
                                    <span>+ Tambah tujuan baru:</span>
                                    <span class="underline" x-text="tujuanVal"></span>
                                </button>
                            </template>
                        </div>
                    </div>
                    @error('tujuan') <span class="text-xs text-rose-600 mt-1 block">{{ $message }}</span> @enderror
                </div>

                <div class="md:col-span-2">
                    <label class="block text-sm font-semibold text-gray-700 dark:text-gray-200 mb-1.5">
                        Nama Penerima (Admin Cabang / Penerima) <span class="text-rose-600">*</span>
                    </label>
                    <input type="text" wire:model="nama_penerima" placeholder="Contoh: AYU"
                           class="w-full rounded-lg border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-800 px-3.5 py-2 text-sm text-gray-900 dark:text-white focus:border-blue-600 focus:ring-2 focus:ring-blue-600/20 outline-none" />
                    @error('nama_penerima') <span class="text-xs text-rose-600 mt-1 block">{{ $message }}</span> @enderror
                </div>
            </div>
        </div>

        {{-- BAGIAN 2: FORM INPUT BARANG KELUAR (OPSI A + TOMBOL CEPAT OPSI B, SUMBER STOK GUDANG PUSAT) --}}
        <div class="relative z-20 rounded-xl bg-white dark:bg-gray-900 shadow-sm ring-1 ring-gray-950/5 dark:ring-white/10 overflow-visible">
            <div class="px-6 py-4 border-b border-gray-200 dark:border-gray-800 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div>
                    <h3 class="text-base font-bold text-gray-800 dark:text-white">
                        Barang Keluar (Sesuai Urutan Kategori Stok Gudang Pusat)
                    </h3>
                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                        Pilih kategori lalu nama barang, atau gunakan <b>Input Cepat Per Kategori</b>. Daftar &amp; Surat Jalan PDF otomatis terurut rapi sesuai kategori (kategori kosong dilewati).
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
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-x-10 gap-y-5">
                    {{-- Kategori Barang (Dari Stok Gudang Pusat, Terurut Baku) --}}
                    <div class="grid grid-cols-1 sm:grid-cols-12 items-center gap-3">
                        <label class="sm:col-span-4 text-sm font-bold text-gray-800 dark:text-gray-200">
                            Kategori Barang
                        </label>
                        <div class="sm:col-span-8">
                            <select wire:model.live="input_kategori"
                                    class="w-full rounded-lg border border-purple-300 dark:border-gray-700 bg-white dark:bg-gray-800 px-3.5 py-2 text-sm font-semibold text-gray-900 dark:text-white focus:border-purple-600 focus:ring-2 focus:ring-purple-600/20 outline-none">
                                <option value="">-- Semua Kategori (Urut Stok Gudang Pusat) --</option>
                                @foreach ($this->kategoriList as $katIdx => $kat)
                                    <option value="{{ $kat }}">{{ $katIdx + 1 }}. {{ $kat }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    {{-- Nama Barang (Diambil dari Stok Gudang Pusat, otomatis terfilter mengikuti Kategori) --}}
                    <div class="grid grid-cols-1 sm:grid-cols-12 items-center gap-3">
                        <label class="sm:col-span-4 text-sm font-bold text-gray-800 dark:text-gray-200">
                            Nama Barang
                        </label>
                        <div class="sm:col-span-8"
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
                                         String(i.no).toLowerCase().includes(q) ||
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
                            <div class="relative">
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
                                            <div class="min-w-0">
                                                <div class="font-semibold text-gray-900 dark:text-white truncate" x-text="item.nama_barang"></div>
                                                <div class="flex flex-wrap items-center gap-1.5 mt-0.5">
                                                    <span class="text-[10px] font-bold px-1.5 py-0.5 rounded bg-purple-50 text-purple-700 border border-purple-200"
                                                          x-text="item.kategori"></span>
                                                    <span class="text-[10px] font-bold px-1.5 py-0.5 rounded border"
                                                          :class="{
                                                              'bg-emerald-50 text-emerald-700 border-emerald-200': item.status_racikan === 'Sudah Diracik',
                                                              'bg-amber-50 text-amber-700 border-amber-200': item.status_racikan === 'Belum Diracik',
                                                              'bg-purple-50 text-purple-700 border-purple-200': item.status_racikan === 'Bahan Racik',
                                                              'bg-slate-50 text-slate-600 border-slate-200': item.status_racikan !== 'Sudah Diracik' && item.status_racikan !== 'Belum Diracik' && item.status_racikan !== 'Bahan Racik'
                                                          }"
                                                          x-text="item.status_racikan"></span>
                                                    <span class="text-[10px] font-mono text-gray-400" x-text="'ED: ' + item.expired_label"></span>
                                                </div>
                                            </div>
                                            <span class="text-xs font-bold px-2 py-0.5 rounded bg-slate-100 dark:bg-gray-900 text-slate-700 dark:text-slate-300 shrink-0"
                                                  x-text="'Stok: ' + item.stok_tersedia"></span>
                                        </button>
                                    </template>

                                    <div x-show="filteredItems.length === 0"
                                         class="px-3.5 py-2.5 text-xs text-gray-500 dark:text-gray-400 text-center">
                                        Barang tidak ditemukan pada kategori ini.
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- No Barang / SKU + Tombol Search Pop-up --}}
                    <div class="grid grid-cols-1 sm:grid-cols-12 items-center gap-3">
                        <label class="sm:col-span-4 text-sm font-bold text-gray-800 dark:text-gray-200">
                            No Barang / SKU
                        </label>
                        <div class="sm:col-span-8 flex items-center gap-2">
                            <input type="text"
                                   wire:model="input_no_barang"
                                   wire:keydown.enter.prevent="cariByNoBarang"
                                   placeholder="Ketik No Barang lalu klik cari..."
                                   class="w-full rounded-lg border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-800 px-3.5 py-2 text-sm font-mono text-gray-900 dark:text-white focus:border-blue-600 focus:ring-2 focus:ring-blue-600/20 outline-none" />
                            <button type="button"
                                    wire:click="bukaModalBarang"
                                    title="Cari & Pilih dari Tabel Barang"
                                    class="inline-flex items-center justify-center rounded-lg bg-blue-600 hover:bg-blue-700 text-white px-3.5 py-2.5 shadow-sm transition shrink-0">
                                <x-filament::icon icon="heroicon-m-magnifying-glass" class="w-4 h-4" />
                            </button>
                        </div>
                    </div>

                    {{-- Expired Date --}}
                    <div class="grid grid-cols-1 sm:grid-cols-12 items-center gap-3">
                        <label class="sm:col-span-4 text-sm font-bold text-gray-800 dark:text-gray-200">
                            Expired Date
                        </label>
                        <div class="sm:col-span-8">
                            <input type="date"
                                   wire:model="input_expired"
                                   class="w-full rounded-lg border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-800 px-3.5 py-2 text-sm text-gray-900 dark:text-white focus:border-blue-600 focus:ring-2 focus:ring-blue-600/20 outline-none" />
                        </div>
                    </div>

                    {{-- Jumlah Barang --}}
                    <div class="grid grid-cols-1 sm:grid-cols-12 items-center gap-3">
                        <label class="sm:col-span-4 text-sm font-bold text-gray-800 dark:text-gray-200">
                            Jumlah Barang
                        </label>
                        <div class="sm:col-span-8">
                            <input type="number"
                                   min="1"
                                   wire:model="input_jumlah"
                                   placeholder="Masukkan jumlah..."
                                   class="w-full rounded-lg border border-gray-300 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 px-3.5 py-2 text-sm font-semibold text-gray-900 dark:text-white focus:bg-white focus:border-blue-600 focus:ring-2 focus:ring-blue-600/20 outline-none" />
                            @if ($stok_tersedia > 0)
                                <span class="text-xs text-emerald-600 font-medium mt-1 block">
                                    Stok tersedia di gudang: {{ number_format($stok_tersedia, 0, ',', '.') }}
                                </span>
                            @endif
                        </div>
                    </div>
                </div>

                {{-- Tombol Batal & Tambah ke daftar bawah --}}
                <div class="flex items-center justify-end gap-2 pt-2">
                    <button type="button"
                            wire:click="resetItemInput"
                            class="rounded-md bg-gray-600 hover:bg-gray-700 px-4 py-2 text-xs font-semibold text-white shadow-xs transition cursor-pointer">
                        Batal
                    </button>
                    <button type="button"
                            wire:click="tambahItemKeTabel"
                            class="rounded-md {{ $editingIndex >= 0 ? 'bg-amber-600 hover:bg-amber-700' : 'bg-blue-600 hover:bg-blue-700' }} px-4 py-2 text-xs font-semibold text-white shadow-xs transition cursor-pointer">
                        {{ $editingIndex >= 0 ? 'Update Item' : '+ Tambah ke Daftar' }}
                    </button>
                </div>

                {{-- Tabel Daftar Item Barang yang akan dikeluarkan (OTOMATIS TERURUT & BERKELOMPOK PER KATEGORI) --}}
                <div class="overflow-x-auto border border-gray-200 dark:border-gray-700 rounded-lg">
                    <table class="w-full text-left border-collapse text-sm">
                        <thead>
                            <tr class="bg-slate-50 dark:bg-gray-800 border-b border-gray-200 dark:border-gray-700 text-xs font-bold uppercase text-gray-700 dark:text-gray-300">
                                <th class="py-2.5 px-4 border-r border-gray-200 dark:border-gray-700 w-16">No</th>
                                <th class="py-2.5 px-4 border-r border-gray-200 dark:border-gray-700">Nama Barang</th>
                                <th class="py-2.5 px-4 border-r border-gray-200 dark:border-gray-700">No Barang / SKU</th>
                                <th class="py-2.5 px-4 border-r border-gray-200 dark:border-gray-700">ED (Expired)</th>
                                <th class="py-2.5 px-4 border-r border-gray-200 dark:border-gray-700 text-right">Jumlah</th>
                                <th class="py-2.5 px-4 text-center w-36">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                            @php $rowNum = 0; @endphp
                            @forelse ($this->itemsGrouped as $kategoriName => $groupItems)
                                {{-- Baris Sub-Judul Kategori (hanya tampil untuk kategori yang ada barangnya) --}}
                                <tr class="bg-purple-50/90 dark:bg-purple-950/40 border-y border-purple-200 dark:border-purple-800">
                                    <td colspan="6" class="py-2 px-4 text-xs font-extrabold uppercase tracking-wide text-purple-900 dark:text-purple-200">
                                        ✦ {{ $kategoriName }} ({{ $groupItems->count() }} Barang)
                                    </td>
                                </tr>
                                @foreach ($groupItems as $item)
                                    @php
                                        $rowNum++;
                                        $idx = $item['_index'];
                                    @endphp
                                    <tr class="{{ $editingIndex === $idx ? 'bg-amber-50 dark:bg-amber-950/30 ring-1 ring-amber-400' : 'hover:bg-slate-50/80 dark:hover:bg-gray-800/50' }}">
                                        <td class="py-2.5 px-4 border-r border-gray-200 dark:border-gray-700 font-mono text-xs font-bold">
                                            {{ $rowNum }}
                                        </td>
                                        <td class="py-2.5 px-4 border-r border-gray-200 dark:border-gray-700 font-semibold text-gray-900 dark:text-white">
                                            <div class="flex flex-wrap items-center gap-1.5">
                                                <span>{{ $item['nama_barang'] }}</span>
                                                @php $stRow = $item['status_racikan'] ?? ''; @endphp
                                                @if ($stRow === 'Sudah Diracik')
                                                    <span class="text-[10px] font-bold px-1.5 py-0.5 rounded bg-emerald-50 text-emerald-700 border border-emerald-200">Sudah Diracik</span>
                                                @elseif ($stRow === 'Belum Diracik')
                                                    <span class="text-[10px] font-bold px-1.5 py-0.5 rounded bg-amber-50 text-amber-700 border border-amber-200">Belum Diracik</span>
                                                @elseif ($stRow === 'Bahan Racik')
                                                    <span class="text-[10px] font-bold px-1.5 py-0.5 rounded bg-purple-50 text-purple-700 border border-purple-200">Bahan Racik</span>
                                                @endif
                                            </div>
                                        </td>
                                        <td class="py-2.5 px-4 border-r border-gray-200 dark:border-gray-700 font-mono text-xs">
                                            {{ $item['no_barang'] }}
                                        </td>
                                        <td class="py-2.5 px-4 border-r border-gray-200 dark:border-gray-700 tabular-nums">
                                            @if (!empty($item['tanggal_expired']))
                                                <span class="font-bold text-gray-800 dark:text-gray-200">{{ \Carbon\Carbon::parse($item['tanggal_expired'])->format('n/Y') }}</span>
                                                <span class="text-[11px] text-gray-400 ml-1">({{ \Carbon\Carbon::parse($item['tanggal_expired'])->format('d/m/Y') }})</span>
                                            @else
                                                -
                                            @endif
                                        </td>
                                        <td class="py-2.5 px-4 border-r border-gray-200 dark:border-gray-700 text-right font-bold tabular-nums">
                                            {{ number_format((int) $item['jumlah'], 0, ',', '.') }}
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
                                    <td colspan="6" class="py-6 text-center text-gray-400 text-xs">
                                        Belum ada barang yang ditambahkan ke daftar pengeluaran. Pilih kategori &amp; barang di atas atau klik <b>⚡ Input Cepat Per Kategori</b>.
                                    </td>
                                </tr>
                            @endforelse
                            @if (count($items) > 0)
                                <tr class="bg-slate-100/80 dark:bg-gray-800/80 font-extrabold text-xs">
                                    <td colspan="4" class="py-2.5 px-4 text-right uppercase text-gray-700 dark:text-gray-300 border-r border-gray-200 dark:border-gray-700">
                                        Total Barang Keluar ({{ count($items) }} Item)
                                    </td>
                                    <td class="py-2.5 px-4 text-right tabular-nums text-blue-700 dark:text-blue-400 border-r border-gray-200 dark:border-gray-700">
                                        {{ number_format(collect($items)->sum('jumlah'), 0, ',', '.') }}
                                    </td>
                                    <td></td>
                                </tr>
                            @endif
                        </tbody>
                    </table>
                </div>

                {{-- Tombol Simpan Transaksi Utama --}}
                <div class="flex items-center justify-end gap-3 pt-4 border-t border-gray-200 dark:border-gray-800">
                    <a href="{{ \App\Filament\Pages\BarangKeluar::getUrl() }}"
                       wire:navigate
                       class="rounded-lg border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-800 hover:bg-gray-50 px-5 py-2.5 text-sm font-semibold text-gray-700 dark:text-gray-200 transition">
                        Kembali
                    </a>
                    <button type="button"
                            wire:click="simpanTransaksi"
                            class="inline-flex items-center gap-2 rounded-lg bg-blue-600 hover:bg-blue-700 px-6 py-2.5 text-sm font-bold text-white shadow-sm transition">
                        <x-filament::icon icon="heroicon-m-check" class="w-4 h-4" />
                        <span>Simpan Barang Keluar</span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    {{-- MODAL POP-UP LIST BARANG (SESUAI REFERENSI GAMBAR KE-2) --}}
    @if ($showModalBarang)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4 overflow-y-auto">
            <div class="relative w-full max-w-4xl rounded-xl bg-white dark:bg-gray-900 shadow-2xl border border-gray-200 dark:border-gray-700 overflow-hidden my-8">
                {{-- Header Modal --}}
                <div class="px-6 py-4 border-b border-gray-200 dark:border-gray-800 flex items-center justify-between">
                    <div>
                        <h3 class="text-base font-semibold text-gray-800 dark:text-white">List Barang (Kelola Barang Gudang Pusat)</h3>
                        <span class="text-xs text-gray-500 dark:text-gray-400">Pilih barang Non Racikan, Belum Diracik, Sudah Diracik, atau Bahan Racik</span>
                    </div>
                    <button type="button" wire:click="tutupModalBarang" class="text-gray-400 hover:text-gray-600 text-base cursor-pointer">✕</button>
                </div>

                {{-- Input Filter Pencarian Cepat & Filter Status di dalam Modal --}}
                <div class="px-6 pt-4 pb-2 flex flex-wrap items-center justify-between gap-3">
                    <input type="text"
                           wire:model.live.debounce.250ms="searchModal"
                           placeholder="Cari No Barang / SKU, Nama Barang, atau Status..."
                           class="w-full max-w-sm rounded-lg border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-800 px-3.5 py-2 text-sm text-gray-900 dark:text-white focus:border-blue-600 outline-none" />

                    <div class="flex flex-wrap items-center gap-1.5 text-xs">
                        @foreach (['' => 'Semua', 'Sudah Diracik' => 'Sudah Diracik', 'Belum Diracik' => 'Belum Diracik', 'Non Racikan' => 'Non Racikan', 'Bahan Racik' => 'Bahan Racik'] as $stVal => $stLbl)
                            <button type="button"
                                    wire:click="$set('filterStatusModal', '{{ $stVal }}')"
                                    class="px-3 py-1.5 rounded-lg font-bold border transition cursor-pointer {{ $filterStatusModal === $stVal ? 'bg-blue-600 text-white border-blue-600' : 'bg-white dark:bg-gray-800 text-gray-700 dark:text-gray-300 border-gray-300 dark:border-gray-700 hover:bg-blue-50' }}">
                                {{ $stLbl }}
                            </button>
                        @endforeach
                    </div>
                </div>

                {{-- Tabel Pop-up Barang --}}
                <div class="p-6 max-h-[60vh] overflow-y-auto">
                    <table class="w-full text-left border-collapse border border-gray-200 dark:border-gray-700 text-sm">
                        <thead>
                            <tr class="bg-gray-50 dark:bg-gray-800 text-gray-800 dark:text-gray-200 font-bold border-b border-gray-200 dark:border-gray-700">
                                <th class="py-3 px-4 border-r border-gray-200 dark:border-gray-700 w-14">No</th>
                                <th class="py-3 px-4 border-r border-gray-200 dark:border-gray-700">
                                    <div>SKU / No Barang</div>
                                    <div class="text-xs font-semibold text-gray-600 dark:text-gray-400">Nama Barang</div>
                                </th>
                                <th class="py-3 px-4 border-r border-gray-200 dark:border-gray-700">Tanggal Expire</th>
                                <th class="py-3 px-4 border-r border-gray-200 dark:border-gray-700">Satuan</th>
                                <th class="py-3 px-4 border-r border-gray-200 dark:border-gray-700">Kategori</th>
                                <th class="py-3 px-4 border-r border-gray-200 dark:border-gray-700 text-right">Sisa</th>
                                <th class="py-3 px-4 text-center w-24">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                            @forelse ($this->daftarBarang as $idx => $brg)
                                <tr class="hover:bg-gray-50 dark:hover:bg-gray-800/60">
                                    <td class="py-3 px-4 border-r border-gray-200 dark:border-gray-700 align-top">
                                        {{ $idx + 1 }}
                                    </td>
                                    <td class="py-3 px-4 border-r border-gray-200 dark:border-gray-700">
                                        <div class="text-xs font-mono font-semibold text-gray-600 dark:text-gray-400">{{ $brg->no }}</div>
                                        <div class="font-medium text-gray-900 dark:text-white mt-0.5 flex flex-wrap items-center gap-1.5">
                                            <span>{{ $brg->nama_barang }}</span>
                                            @php $rb = $brg->status_racikan_badge; @endphp
                                            <span style="background-color: {{ $rb['bg'] }}; color: {{ $rb['text'] }}; border: 1px solid {{ $rb['border'] }};"
                                                  class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-bold">
                                                {{ $rb['label'] }}
                                            </span>
                                        </div>
                                    </td>
                                    <td class="py-3 px-4 border-r border-gray-200 dark:border-gray-700 tabular-nums">
                                        {{ $brg->tanggal_expired ? $brg->tanggal_expired->format('Y-m-d') : '-' }}
                                    </td>
                                    <td class="py-3 px-4 border-r border-gray-200 dark:border-gray-700">
                                        {{ strtolower($brg->satuan ?? 'pcs') }}
                                    </td>
                                    <td class="py-3 px-4 border-r border-gray-200 dark:border-gray-700">
                                        {{ $brg->kategori ?? '-' }}
                                    </td>
                                    <td class="py-3 px-4 border-r border-gray-200 dark:border-gray-700 text-right font-semibold tabular-nums">
                                        {{ number_format($brg->jumlah, 0, ',', ',') }}
                                    </td>
                                    <td class="py-3 px-4 text-center">
                                        <button type="button"
                                                wire:click="pilihBarangDariModal({{ $brg->id }})"
                                                class="rounded-md bg-blue-600 hover:bg-blue-700 px-3.5 py-1.5 text-xs font-bold text-white shadow-xs transition">
                                            Pilih
                                        </button>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="py-6 text-center text-gray-400 text-xs">
                                        Tidak ada barang yang ditemukan.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                {{-- Footer Modal --}}
                <div class="px-6 py-4 border-t border-gray-200 dark:border-gray-800 flex items-center justify-start">
                    <button type="button"
                            wire:click="tutupModalBarang"
                            class="rounded-md border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-800 hover:bg-gray-50 px-4 py-2 text-sm font-medium text-gray-700 dark:text-gray-200">
                        Tutup
                    </button>
                </div>
            </div>
        </div>
    @endif

    {{-- MODAL OPSI B: INPUT CEPAT BARANG KELUAR PER KATEGORI (CHECKLIST STOK GUDANG PUSAT) --}}
    @if ($showModalChecklist)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/55 backdrop-blur-xs p-4">
            <div class="relative w-full max-w-5xl max-h-[88vh] flex flex-col rounded-2xl bg-white dark:bg-gray-900 shadow-2xl border border-gray-200 dark:border-gray-700 overflow-hidden">
                {{-- Header Modal --}}
                <div class="px-6 py-4 border-b border-gray-200 dark:border-gray-800 flex items-center justify-between bg-purple-50/70 dark:bg-purple-950/30 shrink-0">
                    <div>
                        <h3 class="text-sm font-extrabold text-purple-900 dark:text-purple-200">
                            ⚡ Input Cepat Barang Keluar Per Kategori (Kelola Barang Gudang Pusat)
                        </h3>
                        <p class="text-xs text-purple-700/80 dark:text-purple-300/80 mt-0.5">
                            Data langsung dari <b>Kelola Barang Admin Gudang Pusat</b> (termasuk pilihan <b>Sudah Diracik</b>, <b>Belum Diracik</b>, &amp; <b>Bahan Racik</b>). Isi <b>Jumlah Keluar</b> hanya pada barang yang keluar.
                        </p>
                    </div>
                    <button type="button" wire:click="tutupModalChecklist" class="text-gray-400 hover:text-gray-600 text-base cursor-pointer">✕</button>
                </div>

                {{-- Filter Bar --}}
                <div class="px-6 py-3 border-b border-gray-200 dark:border-gray-800 bg-slate-50 dark:bg-gray-800/60 flex flex-wrap items-center gap-3 shrink-0 text-xs">
                    <select wire:model.live="checklistKategori"
                            class="rounded-xl border border-purple-300 dark:border-gray-700 bg-white dark:bg-gray-800 px-3 py-2 text-xs font-bold text-gray-800 dark:text-white outline-none">
                        <option value="">Semua Kategori (Urut dari Pembersih → ...)</option>
                        @foreach ($this->kategoriList as $katIdx => $kat)
                            <option value="{{ $kat }}">{{ $katIdx + 1 }}. {{ $kat }}</option>
                        @endforeach
                    </select>

                    <select wire:model.live="checklistStatus"
                            class="rounded-xl border border-blue-300 dark:border-gray-700 bg-white dark:bg-gray-800 px-3 py-2 text-xs font-bold text-gray-800 dark:text-white outline-none">
                        <option value="">Semua Status (Non / Belum / Sudah / Bahan Racik)</option>
                        <option value="Sudah Diracik">Sudah Diracik</option>
                        <option value="Belum Diracik">Belum Diracik</option>
                        <option value="Non Racikan">Non Racikan</option>
                        <option value="Bahan Racik">Bahan Racik</option>
                    </select>

                    <input type="text"
                           wire:model.live.debounce.250ms="checklistSearch"
                           placeholder="Cari nama barang..."
                           class="flex-1 min-w-[200px] rounded-xl border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-800 px-3.5 py-2 text-xs text-gray-900 dark:text-white outline-none" />
                </div>

                {{-- Daftar Produk Per Kategori --}}
                <div class="overflow-y-auto flex-1">
                    <table class="w-full text-xs border-collapse">
                        <thead class="sticky top-0 bg-slate-100 dark:bg-gray-800 z-10 border-b border-gray-200 dark:border-gray-700">
                            <tr class="text-center font-bold text-slate-700 dark:text-slate-200 uppercase text-[11px]">
                                <th class="py-2.5 px-3 text-left min-w-[240px]">Nama Barang</th>
                                <th class="py-2.5 px-2.5 w-24">Stok Tersedia</th>
                                <th class="py-2.5 px-2.5 w-40">Expired (ED)</th>
                                <th class="py-2.5 px-3 w-36 bg-purple-100/70 dark:bg-purple-950/40 text-purple-900 dark:text-purple-200">Jumlah Keluar</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                            @forelse ($this->checklistGroups as $katName => $katProducts)
                                <tr class="bg-purple-50/90 dark:bg-purple-950/40 border-y border-purple-200 dark:border-purple-800">
                                    <td colspan="4" class="py-2 px-4 text-left font-extrabold uppercase tracking-wide text-purple-900 dark:text-purple-200 text-xs">
                                        ✦ {{ $katName }} ({{ $katProducts->count() }} Produk)
                                    </td>
                                </tr>
                                @foreach ($katProducts as $prod)
                                    @php
                                        $pKey = $prod['key'];
                                        $filled = !empty($checklistQty[$pKey]) && (int) $checklistQty[$pKey] > 0;
                                    @endphp
                                    <tr class="text-center transition {{ $filled ? 'bg-emerald-50/60 dark:bg-emerald-950/20' : 'hover:bg-slate-50/70 dark:hover:bg-gray-800/50' }}"
                                        wire:key="chk-{{ $pKey }}">
                                        <td class="py-2 px-3 text-left">
                                            <div class="font-bold text-gray-900 dark:text-white flex flex-wrap items-center gap-1.5">
                                                <span>{{ $prod['nama_barang'] }}</span>
                                                @php $stChk = $prod['status_racikan'] ?? 'Non Racikan'; @endphp
                                                @if ($stChk === 'Sudah Diracik')
                                                    <span class="text-[10px] font-bold px-1.5 py-0.5 rounded bg-emerald-50 text-emerald-700 border border-emerald-200">Sudah Diracik</span>
                                                @elseif ($stChk === 'Belum Diracik')
                                                    <span class="text-[10px] font-bold px-1.5 py-0.5 rounded bg-amber-50 text-amber-700 border border-amber-200">Belum Diracik</span>
                                                @elseif ($stChk === 'Bahan Racik')
                                                    <span class="text-[10px] font-bold px-1.5 py-0.5 rounded bg-purple-50 text-purple-700 border border-purple-200">Bahan Racik</span>
                                                @else
                                                    <span class="text-[10px] font-bold px-1.5 py-0.5 rounded bg-slate-100 text-slate-600 border border-slate-200">Non Racikan</span>
                                                @endif
                                            </div>
                                            <div class="text-[10px] font-mono text-gray-400">SKU: {{ $prod['no'] }}</div>
                                        </td>
                                        <td class="py-2 px-2.5 tabular-nums font-bold {{ $prod['stok_tersedia'] > 0 ? 'text-emerald-700 dark:text-emerald-400' : 'text-rose-500' }}">
                                            {{ number_format($prod['stok_tersedia']) }}
                                        </td>
                                        <td class="py-1.5 px-2.5">
                                            <input type="date"
                                                   wire:model="checklistExp.{{ $pKey }}"
                                                   class="w-full text-[11px] rounded-lg border border-gray-300 dark:border-gray-700 dark:bg-gray-800 dark:text-white py-1 px-2" />
                                        </td>
                                        <td class="py-1.5 px-3 bg-purple-50/30 dark:bg-purple-950/10">
                                            <input type="number"
                                                   min="0"
                                                   wire:model.live.debounce.300ms="checklistQty.{{ $pKey }}"
                                                   placeholder="0"
                                                   class="w-full text-xs text-center font-extrabold rounded-lg border border-purple-300 dark:border-gray-700 dark:bg-gray-800 dark:text-white py-1.5 px-2 focus:ring-purple-500" />
                                        </td>
                                    </tr>
                                @endforeach
                            @empty
                                <tr>
                                    <td colspan="4" class="py-8 text-center text-gray-500">
                                        Tidak ada produk ditemukan.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                {{-- Footer Modal --}}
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
                            <span>Masukkan ke Daftar Barang Keluar</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endif
</x-filament-panels::page>
