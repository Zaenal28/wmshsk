<x-filament-panels::page>
    <div class="mb-2 flex flex-wrap items-center justify-between gap-3">
        <a href="{{ \App\Filament\Pages\KelolaBarang::getUrl() }}" wire:navigate
           class="inline-flex items-center gap-2 text-sm font-semibold text-gray-600 hover:text-blue-600 dark:text-gray-400 dark:hover:text-blue-400">
            <x-filament::icon icon="heroicon-m-arrow-left" class="w-4 h-4" />
            Kembali ke Tabel Kelola Barang
        </a>

        <a href="{{ \App\Filament\Pages\DetailBarang::getUrl(['record' => $barang->id]) }}" wire:navigate
           class="inline-flex items-center gap-1.5 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200 px-3.5 py-2 text-xs font-bold transition">
            <x-filament::icon icon="heroicon-m-eye" class="w-4 h-4" />
            <span>Lihat Detail &amp; Riwayat Barang Masuk</span>
        </a>
    </div>

    @php
        $stokSaatIni = (int) $barang->jumlah;
        $tambahPreview = max(0, (int) $masuk_jumlah);
        $stokSesudahPreview = $stokSaatIni + $tambahPreview;
    @endphp

    <!-- BAGIAN 1: INPUT BARANG MASUK BARU (TAMBAH JUMLAH & EXPIRED BARU PADA 1 RAK YANG SAMA) -->
    <div x-data="{ stokAwal: {{ (int) $stokSaatIni }}, satuan: @js($barang->satuan ?: 'Pcs'), qty: @js($masuk_jumlah) }"
         class="rounded-2xl bg-white dark:bg-gray-900 shadow-sm ring-1 ring-teal-200 dark:ring-teal-800/60 overflow-hidden mb-6 antialiased">
        <div class="px-6 py-4 bg-teal-50/80 dark:bg-teal-950/30 border-b border-teal-200/80 dark:border-teal-800/50 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h3 class="text-sm font-extrabold text-teal-900 dark:text-teal-200 flex items-center gap-2">
                    <span>📦 Input Barang Masuk Baru (Tambah Stok &amp; Expired Batch Baru)</span>
                </h3>
                <p class="text-xs text-teal-700/80 dark:text-teal-300/80 mt-0.5">
                    Gunakan form ini jika datang stok baru untuk <b>{{ $barang->nama_barang }}</b> dengan tanggal expired berbeda pada rak yang sama (<b>{{ $barang->alokasi_penyimpanan ?: 'Gudang Pusat' }}</b>). Jumlah stok otomatis bertambah &amp; tercatat di Riwayat Masuk.
                </p>
            </div>

            <div class="inline-flex items-center gap-3 px-4 py-2 rounded-xl bg-white dark:bg-gray-900 border border-teal-200 dark:border-teal-800 shrink-0 text-xs">
                <div>
                    <span class="text-gray-500">Stok Sekarang:</span>
                    <span class="font-black text-slate-900 dark:text-white ml-1 tabular-nums">{{ number_format($stokSaatIni) }}</span>
                </div>
                <span class="text-teal-500 font-bold">→</span>
                <div>
                    <span class="text-teal-700 dark:text-teal-400 font-semibold">Menjadi:</span>
                    <span class="font-black text-teal-700 dark:text-teal-400 ml-1 tabular-nums"
                          x-text="(stokAwal + Math.max(0, parseInt(qty, 10) || 0)).toLocaleString('id-ID') + ' ' + satuan">
                        {{ number_format($stokSesudahPreview) }} {{ $barang->satuan ?: 'Pcs' }}
                    </span>
                </div>
            </div>
        </div>

        <form wire:submit.prevent="simpanBarangMasukBaru" class="p-6 space-y-4 text-xs">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
                <div>
                    <label class="block font-bold text-gray-700 dark:text-gray-300 mb-1">
                        Jumlah Masuk Baru <span class="text-rose-500">*</span>
                    </label>
                    <input type="number"
                           min="1"
                           step="1"
                           wire:model="masuk_jumlah"
                           x-on:input="qty = $event.target.value"
                           placeholder="Contoh: 100"
                           class="w-full text-xs font-bold rounded-xl border-teal-300 dark:border-gray-700 dark:bg-gray-800 dark:text-white py-2 px-3 focus:ring-teal-500" />
                </div>

                <div>
                    <label class="block font-bold text-gray-700 dark:text-gray-300 mb-1">
                        Tanggal Masuk <span class="text-rose-500">*</span>
                    </label>
                    <input type="date"
                           wire:model="masuk_tanggal"
                           class="w-full text-xs rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-800 dark:text-white py-2 px-3 focus:ring-teal-500" />
                </div>

                <div>
                    <label class="block font-bold text-gray-700 dark:text-gray-300 mb-1">
                        Tanggal Expired Baru <span class="text-rose-500">*</span>
                    </label>
                    <input type="date"
                           wire:model="masuk_expired"
                           class="w-full text-xs rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-800 dark:text-white py-2 px-3 focus:ring-teal-500" />
                </div>

                <div>
                    <label class="block font-bold text-gray-700 dark:text-gray-300 mb-1">
                        Sumber Masuk <span class="text-rose-500">*</span>
                    </label>
                    <select wire:model="masuk_sumber"
                            class="w-full text-xs rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-800 dark:text-white py-2 px-3 focus:ring-teal-500">
                        <option value="Pabrik">Pabrik / Supplier</option>
                        <option value="Cabang">Cabang</option>
                    </select>
                </div>

                <div>
                    <label class="block font-bold text-gray-700 dark:text-gray-300 mb-1">Supplier / Asal</label>
                    <input type="text"
                           wire:model="masuk_supplier"
                           placeholder="Nama supplier / cabang"
                           class="w-full text-xs rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-800 dark:text-white py-2 px-3 focus:ring-teal-500" />
                </div>
            </div>

            <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-3">
                <div class="flex-1">
                    <label class="block font-bold text-gray-700 dark:text-gray-300 mb-1">
                        Keterangan Batch Masuk <span class="text-gray-400 font-normal">(opsional)</span>
                    </label>
                    <input type="text"
                           wire:model="masuk_keterangan"
                           placeholder="Contoh: Batch baru dilabeli exp 12/2029 di rak sama..."
                           class="w-full text-xs rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-800 dark:text-white py-2 px-3 focus:ring-teal-500" />
                </div>

                <button type="submit"
                        class="inline-flex items-center justify-center gap-2 rounded-xl bg-teal-600 hover:bg-teal-700 px-5 py-2.5 text-xs font-bold text-white shadow-sm transition cursor-pointer shrink-0">
                    <x-filament::icon icon="heroicon-m-plus-circle" class="w-4 h-4" />
                    <span>Simpan Barang Masuk (+ Tambah Stok)</span>
                </button>
            </div>
        </form>
    </div>

    <!-- BAGIAN 2: FORM EDIT MASTER DATA BARANG -->
    <form wire:submit="update" class="space-y-6">
        {{ $this->form }}

        <div class="flex items-center justify-end gap-3">
            <x-filament::button
                color="gray"
                tag="a"
                href="{{ \App\Filament\Pages\KelolaBarang::getUrl() }}"
                wire:navigate
            >
                Batal
            </x-filament::button>

            <x-filament::button type="submit" icon="heroicon-m-check">
                Simpan Perubahan Master
            </x-filament::button>
        </div>
    </form>
</x-filament-panels::page>
