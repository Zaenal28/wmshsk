<x-filament-panels::page>
    <div class="mb-2 flex items-center justify-between">
        <a href="{{ \App\Filament\Pages\KelolaPermintaan::getUrl() }}" wire:navigate
           class="inline-flex items-center gap-2 text-sm font-medium text-gray-600 hover:text-blue-600 dark:text-gray-400 dark:hover:text-blue-400">
            <x-filament::icon icon="heroicon-m-arrow-left" class="w-4 h-4" />
            Kembali ke Data Permintaan Barang
        </a>
    </div>

    <div class="space-y-6 antialiased">
        {{-- BAGIAN 1: FORM HEADER PERMINTAAN --}}
        <div class="relative z-30 rounded-xl bg-white dark:bg-gray-900 shadow-sm ring-1 ring-gray-950/5 dark:ring-white/10 overflow-visible">
            <div class="px-6 py-4 border-b border-gray-200 dark:border-gray-800 bg-slate-50/60 dark:bg-gray-800/40 rounded-t-xl">
                <h3 class="text-base font-bold text-gray-900 dark:text-white">Form Input Surat Permintaan Barang (Manual)</h3>
                <p class="text-xs text-gray-500 dark:text-gray-400">Lengkapi data surat permintaan barang dari cabang.</p>
            </div>

            <div class="p-6 grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-5">
                {{-- Tanggal Permintaan --}}
                <div>
                    <label class="block text-sm font-semibold text-gray-700 dark:text-gray-200 mb-1.5">
                        Tanggal Permintaan <span class="text-rose-600">*</span>
                    </label>
                    <input type="date" wire:model.live="tanggal_permintaan"
                           class="w-full rounded-lg border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-800 px-3.5 py-2 text-sm text-gray-900 dark:text-white focus:border-blue-600 focus:ring-2 focus:ring-blue-600/20 outline-none" />
                    @error('tanggal_permintaan') <span class="text-xs text-rose-600 mt-1 block">{{ $message }}</span> @enderror
                </div>

                {{-- No Surat (Otomatis: HSK/001/tanggal-bulan-tahun) --}}
                <div>
                    <label class="block text-sm font-semibold text-gray-700 dark:text-gray-200 mb-1.5">
                        No Surat <span class="text-rose-600">*</span>
                        <span class="text-[11px] font-normal text-gray-400">(Otomatis)</span>
                    </label>
                    <input type="text" wire:model="no_surat" placeholder="HSK/001/{{ now()->format('d-m-Y') }}"
                           class="w-full rounded-lg border border-gray-300 dark:border-gray-700 bg-gray-50 dark:bg-gray-800/60 px-3.5 py-2 text-sm font-mono font-bold text-gray-900 dark:text-white focus:border-blue-600 focus:ring-2 focus:ring-blue-600/20 outline-none" />
                    @error('no_surat') <span class="text-xs text-rose-600 mt-1 block">{{ $message }}</span> @enderror
                </div>

                {{-- Cabang (Custom-addable Dropdown) --}}
                <div x-data="{
                        openCabang: false,
                        filterQuery: '',
                        cabangVal: @entangle('cabang').live,
                        options: @js(\App\Models\PermintaanBarang::getCabangList()),
                        get filteredOptions() {
                            if (!this.filterQuery || this.filterQuery.trim() === '') {
                                return this.options;
                            }
                            const q = this.filterQuery.toLowerCase();
                            return this.options.filter(o => o.toLowerCase().includes(q));
                        },
                        get canAddNew() {
                            const text = (this.cabangVal || '').trim();
                            if (!text) return false;
                            const q = text.toLowerCase();
                            return !this.options.some(o => o.toLowerCase() === q);
                        },
                        selectCabang(val) {
                            this.cabangVal = val;
                            this.filterQuery = '';
                            this.openCabang = false;
                        },
                        addNewCabang() {
                            const newVal = (this.cabangVal || '').trim();
                            if (newVal && !this.options.includes(newVal)) {
                                this.options.push(newVal);
                            }
                            this.cabangVal = newVal;
                            this.filterQuery = '';
                            this.openCabang = false;
                        }
                    }"
                    @click.outside="openCabang = false">
                    <label class="block text-sm font-semibold text-gray-700 dark:text-gray-200 mb-1.5">
                        Cabang <span class="text-rose-600">*</span>
                    </label>
                    <div class="relative">
                        <input type="text"
                               x-model="cabangVal"
                               @focus="filterQuery = ''; openCabang = true"
                               @click="filterQuery = ''; openCabang = true"
                               @input="filterQuery = $event.target.value; openCabang = true"
                               @keydown.escape.window="openCabang = false"
                               placeholder="--Pilih atau ketik cabang--"
                               autocomplete="off"
                               class="w-full rounded-lg border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-800 pl-3.5 pr-9 py-2 text-sm text-gray-900 dark:text-white focus:border-blue-600 focus:ring-2 focus:ring-blue-600/20 outline-none" />

                        <button type="button"
                                @click="filterQuery = ''; openCabang = !openCabang"
                                class="absolute inset-y-0 right-0 flex items-center pr-3 text-gray-400 hover:text-gray-600">
                            <x-filament::icon icon="heroicon-m-chevron-up-down" class="w-4 h-4" />
                        </button>

                        <div x-show="openCabang"
                             x-transition
                             style="display: none;"
                             class="absolute z-50 mt-1 w-full max-h-60 overflow-y-auto rounded-lg bg-white dark:bg-gray-800 shadow-xl border border-gray-200 dark:border-gray-700 py-1 text-sm">
                            <template x-for="opt in filteredOptions" :key="opt">
                                <button type="button"
                                        @click="selectCabang(opt)"
                                        class="w-full text-left px-3.5 py-2 hover:bg-blue-50 dark:hover:bg-gray-700 flex items-center justify-between text-gray-900 dark:text-white font-medium transition-colors">
                                    <span x-text="opt"></span>
                                </button>
                            </template>

                            <template x-if="canAddNew">
                                <button type="button"
                                        @click="addNewCabang()"
                                        class="w-full text-left px-3.5 py-2 bg-blue-50/70 hover:bg-blue-100 dark:bg-blue-900/30 dark:hover:bg-blue-900/50 text-blue-700 dark:text-blue-300 font-semibold flex items-center gap-1.5 border-t border-gray-100 dark:border-gray-700">
                                    <span>+ Tambah cabang baru:</span>
                                    <span class="underline" x-text="cabangVal"></span>
                                </button>
                            </template>
                        </div>
                    </div>
                    @error('cabang') <span class="text-xs text-rose-600 mt-1 block">{{ $message }}</span> @enderror
                </div>

                {{-- PIC --}}
                <div>
                    <label class="block text-sm font-semibold text-gray-700 dark:text-gray-200 mb-1.5">
                        PIC <span class="text-rose-600">*</span>
                    </label>
                    <input type="text" wire:model="pic" placeholder="Nama PIC"
                           class="w-full rounded-lg border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-800 px-3.5 py-2 text-sm text-gray-900 dark:text-white focus:border-blue-600 focus:ring-2 focus:ring-blue-600/20 outline-none" />
                    @error('pic') <span class="text-xs text-rose-600 mt-1 block">{{ $message }}</span> @enderror
                </div>
            </div>
        </div>

        {{-- BAGIAN 2 & 3: FORM INPUT BARANG + TABEL TERURUT KATEGORI + MODAL CHECKLIST --}}
        @include('filament.pages.partials.permintaan-barang-items', [
            'submitAction' => 'simpanPermintaan',
            'submitLabel' => 'Simpan',
        ])
    </div>

    {{-- MODAL POP-UP LIST BARANG --}}
    @if ($showModalBarang)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4 overflow-y-auto">
            <div class="relative w-full max-w-4xl rounded-xl bg-white dark:bg-gray-900 shadow-2xl border border-gray-200 dark:border-gray-700 overflow-hidden my-8">
                <div class="px-6 py-4 border-b border-gray-200 dark:border-gray-800 flex items-center justify-between">
                    <div>
                        <h3 class="text-base font-semibold text-gray-800 dark:text-white">Daftar Master Barang</h3>
                        <span class="text-xs text-gray-500 dark:text-gray-400">Pilih salah satu barang untuk dimasukkan ke form permintaan</span>
                    </div>
                    <button type="button" wire:click="tutupModalBarang" class="text-gray-400 hover:text-gray-600">
                        <x-filament::icon icon="heroicon-m-x-mark" class="w-5 h-5" />
                    </button>
                </div>

                <div class="px-6 pt-4 pb-2">
                    <input type="text"
                           wire:model.live.debounce.250ms="searchModal"
                           placeholder="Cari SKU atau Nama Barang..."
                           class="w-full max-w-sm rounded-lg border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-800 px-3.5 py-2 text-sm text-gray-900 dark:text-white focus:border-blue-600 outline-none" />
                </div>

                <div class="p-6 max-h-[60vh] overflow-y-auto">
                    <table class="w-full text-left border-collapse border border-gray-200 dark:border-gray-700 text-sm">
                        <thead>
                            <tr class="bg-gray-100 dark:bg-gray-800 text-xs font-bold uppercase text-gray-700 dark:text-gray-300">
                                <th class="p-3 border border-gray-200 dark:border-gray-700 w-16">No</th>
                                <th class="p-3 border border-gray-200 dark:border-gray-700">Nama Barang</th>
                                <th class="p-3 border border-gray-200 dark:border-gray-700">Kategori</th>
                                <th class="p-3 border border-gray-200 dark:border-gray-700 text-center w-24">Pilih</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($this->daftarBarang as $b)
                                <tr class="hover:bg-blue-50/50 dark:hover:bg-gray-800/60">
                                    <td class="p-3 border border-gray-200 dark:border-gray-700 font-mono text-xs">{{ $b->no }}</td>
                                    <td class="p-3 border border-gray-200 dark:border-gray-700 font-semibold">{{ $b->nama_barang }}</td>
                                    <td class="p-3 border border-gray-200 dark:border-gray-700 text-xs text-gray-500">{{ $b->kategori ?: '-' }}</td>
                                    <td class="p-3 border border-gray-200 dark:border-gray-700 text-center">
                                        <button type="button"
                                                wire:click="pilihBarangDariModal({{ $b->id }})"
                                                class="rounded bg-blue-600 hover:bg-blue-700 text-white px-3 py-1 text-xs font-bold transition">
                                            Pilih
                                        </button>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="p-6 text-center text-xs text-gray-400">Tidak ada barang yang cocok.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="px-6 py-3 border-t border-gray-200 dark:border-gray-800 bg-gray-50 dark:bg-gray-800/40 flex justify-end">
                    <button type="button" wire:click="tutupModalBarang"
                            class="rounded-lg bg-gray-200 dark:bg-gray-700 px-4 py-2 text-xs font-semibold text-gray-700 dark:text-gray-300">
                        Tutup
                    </button>
                </div>
            </div>
        </div>
    @endif
</x-filament-panels::page>
