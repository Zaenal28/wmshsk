<x-filament-panels::page>
    <div class="space-y-5 antialiased">

        <!-- Breadcrumb & Status Transaksi -->
        @php $progres = $this->progresStats; @endphp
        <div class="flex flex-wrap items-center justify-between gap-3">
            <a href="{{ \App\Filament\Pages\KelolaPesanan::getUrl() }}"
               wire:navigate
               class="inline-flex items-center gap-1.5 text-xs font-bold text-gray-600 dark:text-gray-300 hover:text-blue-600 transition">
                <x-filament::icon icon="heroicon-m-arrow-left" class="w-4 h-4" />
                <span>Kembali ke Kelola Pesanan Barang</span>
            </a>

            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('kelola-pesanan.pdf', ['record' => $recordId, 'distributor' => 0]) }}"
                   target="_blank"
                   title="Cetak PDF 1: Tanpa nama distributor (barang tetap urut distributor)"
                   class="inline-flex items-center gap-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold px-3.5 py-1.5 text-xs shadow-sm transition">
                    <x-filament::icon icon="heroicon-m-printer" class="w-3.5 h-3.5" />
                    <span>Cetak PDF 1</span>
                </a>

                <a href="{{ route('kelola-pesanan.pdf', ['record' => $recordId, 'distributor' => 1]) }}"
                   target="_blank"
                   title="Cetak PDF 2: Dengan nama & kontak distributor"
                   class="inline-flex items-center gap-1.5 rounded-xl bg-teal-600 hover:bg-teal-700 text-white font-bold px-3.5 py-1.5 text-xs shadow-sm transition">
                    <x-filament::icon icon="heroicon-m-printer" class="w-3.5 h-3.5" />
                    <span>Cetak PDF 2</span>
                </a>

                <span class="text-xs font-bold text-slate-600 dark:text-slate-300">
                    Progres: {{ $progres['selesai'] }} / {{ $progres['total'] }} Barang Selesai
                </span>
                @if ($progres['status'] === \App\Models\PesananBarang::STATUS_SELESAI)
                    <span class="inline-flex items-center gap-1 px-3 py-1 rounded-full text-xs font-extrabold bg-emerald-100 text-emerald-800 border border-emerald-300">
                        ✓ Status Transaksi: Selesai
                    </span>
                @else
                    <span class="inline-flex items-center gap-1 px-3 py-1 rounded-full text-xs font-extrabold bg-amber-100 text-amber-800 border border-amber-300">
                        ● Status Transaksi: Masih Dipesan
                    </span>
                @endif
            </div>
        </div>

        <!-- Card 1: Informasi Transaksi Pesanan -->
        <div class="rounded-2xl bg-white dark:bg-gray-900 shadow-sm ring-1 ring-gray-950/5 dark:ring-white/10 p-5">
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 text-xs">
                <div>
                    <label class="block font-bold text-gray-500 uppercase text-[10px] mb-1">No. Pesanan</label>
                    <div class="font-mono text-sm font-extrabold text-blue-700 dark:text-blue-400 py-1.5">
                        {{ $no_pesanan }}
                    </div>
                </div>

                <div>
                    <label class="block font-bold text-gray-700 dark:text-gray-300 mb-1">Tanggal Pengajuan Pesanan</label>
                    <input type="date"
                           wire:model="tanggal_pesan"
                           class="w-full text-xs rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-800 dark:text-white py-2 px-3 focus:ring-blue-500" />
                </div>

                <div>
                    <label class="block font-bold text-gray-700 dark:text-gray-300 mb-1">PIC</label>
                    <input type="text"
                           wire:model="pic"
                           class="w-full text-xs rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-800 dark:text-white py-2 px-3 focus:ring-blue-500" />
                </div>

                <div>
                    <label class="block font-bold text-gray-500 uppercase text-[10px] mb-1">Sumber Data Stok</label>
                    <div class="text-xs font-bold text-purple-700 dark:text-purple-400 py-2">
                        Stok Gudang Pusat ({{ $periode_stok_label }})
                    </div>
                </div>
            </div>

            <div class="mt-3 text-xs">
                <label class="block font-bold text-gray-700 dark:text-gray-300 mb-1">Catatan Umum Pesanan <span class="text-gray-400 font-normal">(opsional)</span></label>
                <input type="text"
                       wire:model="catatan"
                       placeholder="Catatan umum transaksi..."
                       class="w-full text-xs rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-800 dark:text-white py-2 px-3 focus:ring-blue-500" />
            </div>
        </div>

        <!-- Card 2: Update Status & Keterangan Per Tiap Barang -->
        <div class="rounded-2xl bg-white dark:bg-gray-900 shadow-sm ring-1 ring-gray-950/5 dark:ring-white/10 overflow-hidden">
            <div class="px-5 py-4 border-b border-gray-200 dark:border-gray-800 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div>
                    <h3 class="text-sm font-extrabold text-gray-900 dark:text-white">
                        Update Status &amp; Keterangan Per Barang ({{ count($items) }} Barang)
                    </h3>
                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                        Ubah <b>Keterangan</b> (boleh dikosongkan / diubah berkali-kali) dan pilih status <b>Masih Dipesan</b> atau <b>Selesai</b> untuk masing-masing barang.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2 shrink-0">
                    @if ($progres['masih_dipesan'] > 0)
                        <button type="button"
                                wire:click="tandaiSemuaSelesai"
                                class="inline-flex items-center gap-1.5 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200 font-bold px-3 py-2 text-xs transition cursor-pointer">
                            <x-filament::icon icon="heroicon-m-check-circle" class="w-4 h-4" />
                            <span>Tandai Semua Selesai</span>
                        </button>
                    @endif

                    <button type="button"
                            wire:click="bukaModalStok('all')"
                            class="inline-flex items-center gap-1.5 rounded-xl bg-purple-600 hover:bg-purple-700 text-white font-bold px-3.5 py-2 text-xs shadow-sm transition cursor-pointer">
                        <x-filament::icon icon="heroicon-m-plus" class="w-4 h-4" />
                        <span>Tambah Barang</span>
                    </button>
                </div>
            </div>

            <div class="overflow-x-auto w-full">
                <table class="w-full text-xs border-collapse">
                    <thead>
                        <tr class="bg-emerald-100/70 dark:bg-emerald-950/50 text-slate-800 dark:text-slate-100 font-extrabold text-center border-b border-slate-300 dark:border-slate-700">
                            <th class="py-2.5 px-2 border-r border-slate-200 dark:border-slate-700 w-10">No.</th>
                            <th class="py-2.5 px-3 border-r border-slate-200 dark:border-slate-700 text-left min-w-[190px]">Nama Barang</th>
                            <th class="py-2.5 px-2 border-r border-slate-200 dark:border-slate-700 w-16">Rata 3</th>
                            <th class="py-2.5 px-2 border-r border-slate-200 dark:border-slate-700 w-16">Rata 2</th>
                            <th class="py-2.5 px-2 border-r border-slate-200 dark:border-slate-700 w-16">Rata 1</th>
                            <th class="py-2.5 px-2 border-r border-slate-200 dark:border-slate-700 w-14">Stok</th>
                            <th class="py-2.5 px-2 border-r border-slate-200 dark:border-slate-700 w-28">Jumlah Pesan</th>
                            <th class="py-2.5 px-2 border-r border-slate-200 dark:border-slate-700 w-32">Tanggal Pesan</th>
                            <th class="py-2.5 px-2.5 border-r border-slate-200 dark:border-slate-700 w-40">Status Barang</th>
                            <th class="py-2.5 px-3 border-r border-slate-200 dark:border-slate-700 min-w-[230px]">Keterangan (Opsional)</th>
                            <th class="py-2.5 px-2 w-12">Hapus</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                        @php $rowNo = 0; @endphp
                        @forelse ($this->itemsGrouped as $group)
                            <tr class="bg-blue-50/90 dark:bg-blue-950/40 border-y border-blue-200 dark:border-blue-800">
                                <td colspan="11" class="py-2 px-3.5 text-left font-extrabold text-blue-900 dark:text-blue-200 text-xs">
                                    <span>🏢 {{ strtoupper($group->distributor) }}</span>
                                    @if (!empty($group->kontak))
                                        <span class="font-semibold text-blue-700 dark:text-blue-300 ml-2">— {{ $group->kontak }}</span>
                                    @endif
                                    <span class="ml-2 text-[11px] font-bold text-blue-600 dark:text-blue-400">({{ $group->items->count() }} Barang)</span>
                                </td>
                            </tr>
                            @foreach ($group->items as $item)
                                @php
                                    $rowNo++;
                                    $idx = $item['_index'];
                                    $isItemSelesai = ($item['status'] ?? '') === \App\Models\PesananBarang::STATUS_SELESAI;
                                @endphp
                                <tr class="text-center transition {{ $isItemSelesai ? 'bg-emerald-50/50 dark:bg-emerald-950/20' : 'hover:bg-amber-50/30 dark:hover:bg-slate-800/40' }}"
                                    wire:key="edit-item-{{ $idx }}-{{ $item['id'] ?? 'new' }}">
                                    <td class="py-2.5 px-2 border-r border-slate-200 dark:border-slate-800 font-bold text-slate-500">
                                        {{ $rowNo }}
                                    </td>
                                    <td class="py-2.5 px-3 border-r border-slate-200 dark:border-slate-800 text-left">
                                        <div class="font-bold text-slate-900 dark:text-white">{{ $item['nama_barang'] }}</div>
                                        @if (!empty($item['kategori']))
                                            <div class="text-[10px] text-purple-600 dark:text-purple-400 font-semibold">{{ $item['kategori'] }}</div>
                                        @endif
                                    </td>
                                    <td class="py-2.5 px-2 border-r border-slate-200 dark:border-slate-800 tabular-nums">{{ $item['rata_3_bulan'] }}</td>
                                    <td class="py-2.5 px-2 border-r border-slate-200 dark:border-slate-800 tabular-nums">{{ $item['rata_2_bulan'] }}</td>
                                    <td class="py-2.5 px-2 border-r border-slate-200 dark:border-slate-800 tabular-nums">{{ $item['rata_1_bulan'] }}</td>
                                    <td class="py-2.5 px-2 border-r border-slate-200 dark:border-slate-800 tabular-nums font-bold">{{ $item['stok_saat_pesan'] }}</td>
                                    <td class="py-2 px-2 border-r border-slate-200 dark:border-slate-800">
                                        <input type="text"
                                               wire:model="items.{{ $idx }}.jumlah_pesan"
                                               class="w-full text-xs text-center font-bold rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 dark:text-white py-1.5 px-2 focus:ring-blue-500" />
                                    </td>
                                    <td class="py-2 px-2 border-r border-slate-200 dark:border-slate-800">
                                        <div class="flex items-center gap-1">
                                            <input type="date"
                                                   wire:model.live="items.{{ $idx }}.tanggal_pesan"
                                                   class="w-full text-[11px] rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 dark:text-white py-1.5 px-2 focus:ring-blue-500" />
                                            @if (!empty($item['tanggal_pesan']))
                                                <button type="button"
                                                        wire:click="kosongkanTanggalPesanItem({{ $idx }})"
                                                        title="Kosongkan tanggal pesan (belum di-ACC)"
                                                        class="shrink-0 inline-flex items-center justify-center w-6 h-6 rounded-md bg-slate-100 hover:bg-rose-100 text-slate-500 hover:text-rose-600 text-[10px] font-bold transition cursor-pointer">
                                                    ✕
                                                </button>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="py-2 px-2 border-r border-slate-200 dark:border-slate-800">
                                        <select wire:model.live="items.{{ $idx }}.status"
                                                class="w-full text-xs font-bold rounded-lg py-1.5 px-2 focus:ring-blue-500 {{ $isItemSelesai ? 'bg-emerald-100 border-emerald-400 text-emerald-900 dark:bg-emerald-900/50 dark:text-emerald-200' : 'bg-amber-100 border-amber-400 text-amber-900 dark:bg-amber-900/50 dark:text-amber-200' }}">
                                            <option value="Masih Dipesan">● Masih Dipesan</option>
                                            <option value="Selesai">✓ Selesai</option>
                                        </select>
                                    </td>
                                    <td class="py-2 px-2.5 border-r border-slate-200 dark:border-slate-800">
                                        <input type="text"
                                               wire:model="items.{{ $idx }}.keterangan"
                                               placeholder="Contoh: baru dikirim 99, sisanya 30 nov..."
                                               class="w-full text-xs rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 dark:text-white py-1.5 px-2.5 focus:ring-blue-500" />
                                    </td>
                                    <td class="py-2 px-2">
                                        <button type="button"
                                                wire:click="hapusItem({{ $idx }})"
                                                title="Hapus barang dari pesanan"
                                                class="inline-flex items-center justify-center w-7 h-7 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-600 transition cursor-pointer">
                                            <x-filament::icon icon="heroicon-m-trash" class="w-4 h-4" />
                                        </button>
                                    </td>
                                </tr>
                            @endforeach
                        @empty
                            <tr>
                                <td colspan="11" class="py-10 text-center text-gray-500">
                                    Belum ada barang di dalam pesanan ini. Klik <b>"+ Tambah Barang"</b>.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- Footer Simpan Perubahan -->
            <div class="px-5 py-4 bg-slate-50 dark:bg-gray-800/60 border-t border-gray-200 dark:border-gray-800 flex flex-wrap items-center justify-between gap-3">
                <div class="text-xs text-gray-500">
                    Tips: Barang berstatus <b class="text-emerald-700">Selesai</b> otomatis keluar dari daftar <i>Barang Belum Datang</i>. Jika semua barang selesai, status transaksi otomatis menjadi <b>Selesai</b>.
                </div>

                <div class="flex items-center gap-2">
                    <a href="{{ \App\Filament\Pages\KelolaPesanan::getUrl() }}"
                       wire:navigate
                       class="px-4 py-2.5 rounded-xl border border-gray-300 dark:border-gray-700 text-xs font-bold text-gray-700 dark:text-gray-300 hover:bg-white dark:hover:bg-gray-800 transition">
                        Batal
                    </a>
                    <button type="button"
                            wire:click="simpanPerubahan"
                            class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold shadow-sm transition cursor-pointer">
                        <x-filament::icon icon="heroicon-m-check" class="w-4 h-4" />
                        <span>Simpan Perubahan</span>
                    </button>
                </div>
            </div>
        </div>

        <!-- Modal Tambah Barang dari Stok Gudang Pusat -->
        @if ($showModalStok)
            @php
                $selectedStokIds = collect($items)->pluck('perencanaan_stok_id')->map(fn ($id) => (int) $id)->all();
            @endphp
            <div class="fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4">
                <div class="bg-white dark:bg-gray-900 rounded-2xl shadow-2xl border border-gray-100 dark:border-gray-800 w-full max-w-4xl max-h-[85vh] flex flex-col overflow-hidden">
                    <div class="px-6 py-4 border-b border-gray-100 dark:border-gray-800 flex items-center justify-between shrink-0">
                        <div>
                            <h3 class="text-sm font-extrabold text-gray-900 dark:text-white">
                                Tambah Barang dari Stok Gudang Pusat ({{ $periode_stok_label }})
                            </h3>
                            <p class="text-xs text-gray-500 mt-0.5">
                                Pilih produk tambahan untuk dimasukkan ke transaksi pesanan <b>{{ $no_pesanan }}</b>.
                            </p>
                        </div>
                        <button type="button" wire:click="tutupModalStok" class="text-gray-400 hover:text-gray-600 text-base cursor-pointer">✕</button>
                    </div>

                    <div class="px-6 py-3 border-b border-gray-100 dark:border-gray-800 flex flex-wrap items-center gap-3 shrink-0 bg-slate-50/70 dark:bg-gray-800/50">
                        <input type="text"
                               wire:model.live.debounce.250ms="searchModal"
                               placeholder="Cari nama produk atau kategori..."
                               class="flex-1 min-w-[200px] text-xs rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-800 dark:text-white py-2 px-3 focus:ring-purple-500" />

                        <div class="inline-flex rounded-xl bg-gray-200/70 dark:bg-gray-800 p-0.5 text-xs">
                            <button type="button"
                                    wire:click="$set('filterModalStatus', 'all')"
                                    class="px-3 py-1.5 rounded-lg font-bold transition cursor-pointer {{ $filterModalStatus === 'all' ? 'bg-white dark:bg-gray-900 text-purple-700 shadow-xs' : 'text-gray-600' }}">
                                Semua Produk
                            </button>
                            <button type="button"
                                    wire:click="$set('filterModalStatus', 'pesan')"
                                    class="px-3 py-1.5 rounded-lg font-bold transition cursor-pointer {{ $filterModalStatus === 'pesan' ? 'bg-white dark:bg-gray-900 text-amber-700 shadow-xs' : 'text-gray-600' }}">
                                Hanya Status 'Pesan'
                            </button>
                        </div>
                    </div>

                    <div class="overflow-y-auto flex-1">
                        <table class="w-full text-xs border-collapse">
                            <thead class="sticky top-0 bg-slate-100 dark:bg-gray-800 z-10">
                                <tr class="text-center font-bold text-slate-700 dark:text-slate-200 border-b border-slate-200 dark:border-slate-700">
                                    <th class="py-2.5 px-3 text-left">Nama Barang</th>
                                    <th class="py-2.5 px-2">Kategori</th>
                                    <th class="py-2.5 px-2">Rata 3</th>
                                    <th class="py-2.5 px-2">Rata 2</th>
                                    <th class="py-2.5 px-2">Rata 1</th>
                                    <th class="py-2.5 px-2">Stok Akhir</th>
                                    <th class="py-2.5 px-2">Status</th>
                                    <th class="py-2.5 px-3 w-28">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                                @forelse ($this->daftarStokModal as $stok)
                                    @php
                                        $sudahAda = in_array($stok->id, $selectedStokIds, true);
                                        $statusAuto = strtolower($stok->status_pesan_otomatis);
                                    @endphp
                                    <tr class="hover:bg-purple-50/40 dark:hover:bg-gray-800/60 text-center">
                                        <td class="py-2.5 px-3 text-left font-bold text-gray-900 dark:text-white">{{ $stok->nama_barang }}</td>
                                        <td class="py-2.5 px-2 text-gray-500">{{ $stok->kategori ?: '-' }}</td>
                                        <td class="py-2.5 px-2 tabular-nums">{{ $stok->rata_3_bulan }}</td>
                                        <td class="py-2.5 px-2 tabular-nums">{{ $stok->rata_2_bulan }}</td>
                                        <td class="py-2.5 px-2 tabular-nums">{{ $stok->rata_1_bulan }}</td>
                                        <td class="py-2.5 px-2 tabular-nums font-bold">{{ $stok->stok_akhir }}</td>
                                        <td class="py-2.5 px-2">
                                            @if ($statusAuto === 'pesan')
                                                <span class="px-2 py-0.5 rounded bg-yellow-200 text-yellow-900 font-extrabold text-[10px]">Pesan</span>
                                            @elseif ($statusAuto === 'discontinue')
                                                <span class="px-2 py-0.5 rounded bg-slate-200 text-slate-600 font-bold text-[10px]">discontinue</span>
                                            @else
                                                <span class="text-slate-400 text-[10px] font-semibold">Tidak</span>
                                            @endif
                                        </td>
                                        <td class="py-2 px-3">
                                            @if ($sudahAda)
                                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-emerald-50 text-emerald-700 font-bold text-[11px] border border-emerald-200">
                                                    ✓ Dipilih
                                                </span>
                                            @else
                                                <button type="button"
                                                        wire:click="tambahDariStok({{ $stok->id }})"
                                                        class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-blue-600 hover:bg-blue-700 text-white font-bold text-[11px] transition cursor-pointer">
                                                    + Tambah
                                                </button>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="8" class="py-8 text-center text-gray-500">
                                            Tidak ada data produk ditemukan pada periode {{ $periode_stok_label }}.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div class="px-6 py-3 border-t border-gray-100 dark:border-gray-800 flex items-center justify-end shrink-0 bg-slate-50 dark:bg-gray-800/50">
                        <button type="button"
                                wire:click="tutupModalStok"
                                class="px-4 py-2 rounded-xl bg-purple-600 hover:bg-purple-700 text-white font-bold text-xs cursor-pointer">
                            Tutup
                        </button>
                    </div>
                </div>
            </div>
        @endif

    </div>
</x-filament-panels::page>
