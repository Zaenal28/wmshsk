<x-filament-panels::page>
    @include('filament.components.datatables-assets')

    <div class="rounded-xl bg-white dark:bg-gray-900 shadow-sm ring-1 ring-gray-950/5 dark:ring-white/10 overflow-hidden antialiased">
        <div class="px-6 py-5 border-b border-gray-200 dark:border-gray-800 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div class="space-y-1.5">
                <h3 class="text-base font-bold tracking-tight text-gray-900 dark:text-white">
                    Daftar Master Barang & Monitoring Expired
                </h3>
                <div class="flex flex-wrap items-center gap-2 text-xs text-gray-600 dark:text-gray-400">
                    <span class="font-medium text-gray-500">Ketentuan Status:</span>
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full font-semibold bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-600/20">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-600"></span> Safe (&ge; 2 Tahun)
                    </span>
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full font-semibold bg-amber-50 text-amber-700 ring-1 ring-inset ring-amber-600/20">
                        <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span> Warning (Menuju 1 Tahun)
                    </span>
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full font-semibold bg-rose-50 text-rose-700 ring-1 ring-inset ring-rose-600/20">
                        <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span> Danger (Beberapa Bulan Lagi)
                    </span>
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full font-semibold bg-red-900 text-white">
                        <span class="w-1.5 h-1.5 rounded-full bg-red-300"></span> Expired (Melebihi Tgl Expired)
                    </span>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                <button type="button"
                        wire:click="bukaModalImport"
                        class="inline-flex items-center gap-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 active:bg-emerald-800 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition-all duration-150">
                    <x-filament::icon icon="heroicon-m-arrow-up-tray" class="w-4 h-4" />
                    <span>Import Excel / CSV</span>
                </button>

                <a href="{{ \App\Filament\Pages\KelolaRacikan::getUrl() }}"
                   wire:navigate
                   class="inline-flex items-center gap-2 rounded-lg bg-purple-600 hover:bg-purple-700 active:bg-purple-800 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition-all duration-150">
                    <x-filament::icon icon="heroicon-m-beaker" class="w-4 h-4" />
                    <span>Kelola Racikan</span>
                </a>

                <a href="{{ \App\Filament\Pages\TambahBarang::getUrl() }}"
                   wire:navigate
                   class="inline-flex items-center gap-2 rounded-lg bg-blue-600 hover:bg-blue-700 active:bg-blue-800 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition-all duration-150">
                    <x-filament::icon icon="heroicon-m-plus" class="w-4 h-4" />
                    <span>Tambah Barang</span>
                </a>
            </div>
        </div>

        <div class="w-full" wire:ignore>
            <table id="table-kelola-barang" class="display w-full text-left align-middle">
                <thead>
                    <tr>
                        <th style="width: 56px;">No</th>
                        <th>Nama Barang</th>
                        <th class="text-right" style="width: 96px;">Jumlah</th>
                        <th class="text-center" style="width: 118px;">Tanggal Masuk</th>
                        <th class="text-center" style="width: 110px;">Expired</th>
                        <th style="width: 120px;">Masa Berlaku</th>
                        <th class="text-center" style="width: 115px;">Status Expired</th>
                        <th class="text-center" style="width: 265px;">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                    @foreach ($this->barangs as $item)
                        @php
                            $status = $item->status_expired_info;
                            $racikBadge = $item->status_racikan_badge;
                        @endphp
                        <tr>
                            <td class="font-mono text-xs font-bold text-slate-700 dark:text-slate-300 tracking-wider">
                                {{ $item->no }}
                            </td>
                            <td class="font-semibold text-slate-900 dark:text-white tracking-tight">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span>{{ $item->nama_barang }}</span>
                                    <span style="background-color: {{ $racikBadge['bg'] }}; color: {{ $racikBadge['text'] }}; border: 1px solid {{ $racikBadge['border'] }};"
                                          class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-bold">
                                        {{ $racikBadge['label'] }}
                                    </span>
                                </div>
                            </td>
                            <td class="text-right font-semibold tabular-nums text-slate-800 dark:text-slate-200">
                                <div>{{ number_format($item->jumlah, 0, ',', '.') }}</div>
                                @if ($item->info_sisa_eceran)
                                    <div class="mt-0.5">
                                        <span class="inline-block px-1.5 py-0.5 rounded bg-indigo-50 text-indigo-700 border border-indigo-200 text-[10px] font-bold">
                                            💧 {{ $item->info_sisa_eceran }}
                                        </span>
                                    </div>
                                @endif
                            </td>
                            <td class="text-center tabular-nums text-slate-600 dark:text-slate-300 whitespace-nowrap">
                                {{ $item->tanggal_masuk ? $item->tanggal_masuk->format('j/n/y') : '-' }}
                            </td>
                            <td class="text-center tabular-nums text-slate-600 dark:text-slate-300 whitespace-nowrap">
                                <div>{{ $item->tanggal_expired ? $item->tanggal_expired->format('j/n/y') : '-' }}</div>
                                @php $batchLain = $item->expired_batch_lain; @endphp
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
                            <td class="text-slate-700 dark:text-slate-300 font-medium whitespace-nowrap">
                                {{ $item->masa_berlaku }}
                            </td>
                            <td class="text-center whitespace-nowrap">
                                <span style="background-color: {{ $status['bg'] }}; color: {{ $status['text'] }}; border: 1px solid {{ $status['border'] }};"
                                      class="inline-flex items-center justify-center min-w-[78px] px-2.5 py-1 rounded-full text-xs font-bold tracking-wide shadow-2xs">
                                    {{ $status['label'] }}
                                </span>
                            </td>
                            <td class="text-center whitespace-nowrap">
                                <div class="inline-flex items-center justify-center gap-1.5">
                                    <button type="button"
                                            onclick="@this.call('bukaModalMasuk', {{ $item->id }})"
                                            title="Input Barang Masuk Baru (Tambah Stok & Expired Baru)"
                                            class="inline-flex items-center gap-1 rounded-lg bg-teal-50 hover:bg-teal-100 text-teal-700 border border-teal-200 px-2.5 py-1.5 text-xs font-bold transition-colors cursor-pointer">
                                        <x-filament::icon icon="heroicon-m-plus-circle" class="w-3.5 h-3.5" />
                                        <span>Masuk</span>
                                    </button>

                                    <a href="{{ \App\Filament\Pages\DetailBarang::getUrl(['record' => $item->id]) }}"
                                       wire:navigate
                                       class="inline-flex items-center gap-1 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200 px-2.5 py-1.5 text-xs font-semibold transition-colors">
                                        <x-filament::icon icon="heroicon-m-eye" class="w-3.5 h-3.5" />
                                        <span>Detail</span>
                                    </a>

                                    <a href="{{ \App\Filament\Pages\EditBarang::getUrl(['record' => $item->id]) }}"
                                       wire:navigate
                                       class="inline-flex items-center gap-1 rounded-lg bg-blue-50 hover:bg-blue-100 text-blue-700 border border-blue-200 px-2.5 py-1.5 text-xs font-semibold transition-colors">
                                        <x-filament::icon icon="heroicon-m-pencil-square" class="w-3.5 h-3.5" />
                                        <span>Edit</span>
                                    </a>

                                    <button type="button"
                                            onclick="if(confirm('Yakin ingin menghapus barang {{ addslashes($item->nama_barang) }}?')) { @this.call('hapusBarang', {{ $item->id }}); }"
                                            class="inline-flex items-center gap-1 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 px-2.5 py-1.5 text-xs font-semibold transition-colors cursor-pointer">
                                        <x-filament::icon icon="heroicon-m-trash" class="w-3.5 h-3.5" />
                                        <span>Hapus</span>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <script>
        (function () {
            function initTable() {
                if (typeof jQuery === 'undefined' || typeof DataTable === 'undefined') {
                    setTimeout(initTable, 100);
                    return;
                }
                const el = document.getElementById('table-kelola-barang');
                if (!el) return;
                if (DataTable.isDataTable(el)) {
                    new DataTable(el).destroy();
                }
                new DataTable(el, {
                    pageLength: 10,
                    autoWidth: false,
                    order: [[0, 'asc']],
                    columnDefs: [
                        { orderable: false, targets: [7] }
                    ],
                    language: {
                        search: 'Cari Barang:',
                        lengthMenu: 'Tampilkan _MENU_ data',
                        info: 'Menampilkan _START_ - _END_ dari _TOTAL_ barang',
                        emptyTable: 'Belum ada data barang',
                        paginate: {
                            first: 'Awal',
                            last: 'Akhir',
                            next: 'Berikutnya',
                            previous: 'Sebelumnya'
                        }
                    }
                });
            }
            document.addEventListener('DOMContentLoaded', initTable);
            document.addEventListener('livewire:navigated', initTable);
            initTable();
        })();
    </script>

    {{-- MODAL IMPORT EXCEL / CSV --}}
    @if ($showImportModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
            <div class="w-full max-w-lg rounded-xl bg-white dark:bg-gray-900 shadow-2xl border border-gray-200 dark:border-gray-700 overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-200 dark:border-gray-800 flex items-center justify-between">
                    <h3 class="text-base font-bold text-gray-900 dark:text-white">Import Data Barang (Excel / CSV)</h3>
                    <button type="button" wire:click="tutupModalImport" class="text-gray-400 hover:text-gray-600">
                        <x-filament::icon icon="heroicon-m-x-mark" class="w-5 h-5" />
                    </button>
                </div>

                <div class="p-6 space-y-4">
                    <div class="text-xs text-gray-600 dark:text-gray-400 bg-slate-50 dark:bg-gray-800 p-3.5 rounded-lg border border-slate-200 dark:border-gray-700 leading-relaxed">
                        <strong>Format Urutan Kolom:</strong><br />
                        <code>No | Nama Barang | Tanggal masuk | Jenis atau Kategori Barang | alokasi penyimpanan | supplier | jumlah | tanngal expired | satuan | harga barang</code>
                    </div>

                    <div>
                        <label class="block text-sm font-semibold text-gray-700 dark:text-gray-200 mb-1.5">
                            Pilih File (.csv atau .xlsx)
                        </label>
                        <input type="file"
                               wire:model="fileImport"
                               accept=".csv,.xlsx"
                               class="w-full rounded-lg border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-800 px-3.5 py-2 text-sm text-gray-900 dark:text-white" />
                        @error('fileImport') <span class="text-xs text-rose-600 mt-1 block">{{ $message }}</span> @enderror
                    </div>
                </div>

                <div class="px-6 py-4 border-t border-gray-200 dark:border-gray-800 flex items-center justify-end gap-2">
                    <button type="button"
                            wire:click="tutupModalImport"
                            class="rounded-lg border border-gray-300 dark:border-gray-700 px-4 py-2 text-xs font-semibold text-gray-700 dark:text-gray-200">
                        Batal
                    </button>
                    <button type="button"
                            wire:click="prosesImportFile"
                            class="rounded-lg bg-emerald-600 hover:bg-emerald-700 px-5 py-2 text-xs font-bold text-white shadow-sm">
                        Upload & Import Sekarang
                    </button>
                </div>
            </div>
        </div>
    @endif

    {{-- MODAL INPUT BARANG MASUK BARU (TAMBAH STOK & EXPIRED BARU PADA 1 RAK YANG SAMA) --}}
    @if ($showMasukModal)
        @php
            $previewTotal = $masukStokSaatIni + max(0, (int) $masukJumlahBaru);
        @endphp
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 backdrop-blur-xs p-4">
            <div class="w-full max-w-lg rounded-2xl bg-white dark:bg-gray-900 shadow-2xl border border-gray-200 dark:border-gray-700 overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-200 dark:border-gray-800 flex items-center justify-between bg-teal-50/70 dark:bg-teal-950/30">
                    <div>
                        <h3 class="text-sm font-extrabold text-gray-900 dark:text-white">
                            Input Barang Masuk Baru (Tambah Stok)
                        </h3>
                        <p class="text-xs font-bold text-teal-700 dark:text-teal-400 mt-0.5">
                            {{ $masukNamaBarang }} <span class="font-normal text-gray-500">• Rak: {{ $masukAlokasi }}</span>
                        </p>
                    </div>
                    <button type="button" wire:click="tutupModalMasuk" class="text-gray-400 hover:text-gray-600 cursor-pointer">
                        <x-filament::icon icon="heroicon-m-x-mark" class="w-5 h-5" />
                    </button>
                </div>

                <form wire:submit.prevent="simpanBarangMasuk" class="p-6 space-y-4 text-xs">
                    <!-- Ringkasan Stok & Expired Sebelumnya -->
                    <div class="grid grid-cols-3 gap-2.5 p-3 rounded-xl bg-slate-50 dark:bg-gray-800/70 border border-slate-200 dark:border-gray-700 text-center">
                        <div>
                            <div class="text-[10px] font-bold text-gray-500 uppercase">Stok Sekarang</div>
                            <div class="text-base font-black text-slate-800 dark:text-white tabular-nums mt-0.5">
                                {{ number_format($masukStokSaatIni) }}
                            </div>
                        </div>
                        <div>
                            <div class="text-[10px] font-bold text-gray-500 uppercase">Expired Lama</div>
                            <div class="text-xs font-bold text-amber-700 dark:text-amber-400 mt-1.5">
                                {{ $masukExpiredLama }}
                            </div>
                        </div>
                        <div>
                            <div class="text-[10px] font-bold text-teal-700 dark:text-teal-400 uppercase">Stok Setelah Masuk</div>
                            <div class="text-base font-black text-teal-700 dark:text-teal-400 tabular-nums mt-0.5">
                                {{ number_format($previewTotal) }} {{ $masukSatuan }}
                            </div>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block font-bold text-gray-700 dark:text-gray-300 mb-1">
                                Jumlah Masuk Baru <span class="text-rose-500">*</span>
                            </label>
                            <input type="number"
                                   min="1"
                                   wire:model.live="masukJumlahBaru"
                                   placeholder="Contoh: 100"
                                   class="w-full text-xs font-bold rounded-xl border-teal-300 dark:border-gray-700 dark:bg-gray-800 dark:text-white py-2 px-3 focus:ring-teal-500" />
                        </div>

                        <div>
                            <label class="block font-bold text-gray-700 dark:text-gray-300 mb-1">
                                Tanggal Masuk <span class="text-rose-500">*</span>
                            </label>
                            <input type="date"
                                   wire:model="masukTanggalMasuk"
                                   class="w-full text-xs rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-800 dark:text-white py-2 px-3 focus:ring-teal-500" />
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block font-bold text-gray-700 dark:text-gray-300 mb-1">
                                Expired Batch Baru <span class="text-rose-500">*</span>
                            </label>
                            <input type="date"
                                   wire:model="masukTanggalExpired"
                                   class="w-full text-xs rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-800 dark:text-white py-2 px-3 focus:ring-teal-500" />
                            <p class="text-[10px] text-gray-400 mt-1">Batch lama tetap terjaga; batch baru tercatat di riwayat &amp; Expired 2.</p>
                        </div>

                        <div>
                            <label class="block font-bold text-gray-700 dark:text-gray-300 mb-1">
                                Sumber Masuk <span class="text-rose-500">*</span>
                            </label>
                            <select wire:model="masukSumber"
                                    class="w-full text-xs rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-800 dark:text-white py-2 px-3 focus:ring-teal-500">
                                <option value="Pabrik">Pabrik / Supplier</option>
                                <option value="Cabang">Cabang</option>
                            </select>
                        </div>
                    </div>

                    <div>
                        <label class="block font-bold text-gray-700 dark:text-gray-300 mb-1">Supplier / Asal Pengirim</label>
                        <input type="text"
                               wire:model="masukSupplier"
                               placeholder="Nama pabrik / supplier / cabang..."
                               class="w-full text-xs rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-800 dark:text-white py-2 px-3 focus:ring-teal-500" />
                    </div>

                    <div>
                        <label class="block font-bold text-gray-700 dark:text-gray-300 mb-1">Keterangan <span class="text-gray-400 font-normal">(opsional)</span></label>
                        <input type="text"
                               wire:model="masukKeterangan"
                               placeholder="Misal: Batch baru label exp 12/2029 di rak sama..."
                               class="w-full text-xs rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-800 dark:text-white py-2 px-3 focus:ring-teal-500" />
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-3 border-t border-gray-100 dark:border-gray-800">
                        <button type="button"
                                wire:click="tutupModalMasuk"
                                class="px-4 py-2 rounded-xl border border-gray-300 dark:border-gray-700 font-bold text-gray-600 dark:text-gray-300 hover:bg-gray-50 cursor-pointer">
                            Batal
                        </button>
                        <button type="submit"
                                class="px-4 py-2 rounded-xl bg-teal-600 hover:bg-teal-700 text-white font-bold shadow-sm cursor-pointer">
                            + Simpan Barang Masuk
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</x-filament-panels::page>
