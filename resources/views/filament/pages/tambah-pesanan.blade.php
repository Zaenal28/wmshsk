<x-filament-panels::page>
    <div class="space-y-5 antialiased">

        <!-- Breadcrumb / Header Aksi Kembali -->
        <div class="flex flex-wrap items-center justify-between gap-3">
            <a href="{{ \App\Filament\Pages\KelolaPesanan::getUrl() }}"
               wire:navigate
               class="inline-flex items-center gap-1.5 text-xs font-bold text-gray-600 dark:text-gray-300 hover:text-blue-600 transition">
                <x-filament::icon icon="heroicon-m-arrow-left" class="w-4 h-4" />
                <span>Kembali ke Kelola Pesanan Barang</span>
            </a>

            <div class="text-xs text-gray-500">
                Sumber data barang: <span class="font-bold text-purple-600 dark:text-purple-400">Stok Gudang Pusat ({{ $this->periode_label }})</span>
            </div>
        </div>

        <!-- Card 1: Informasi Transaksi Pesanan -->
        <div class="rounded-2xl bg-white dark:bg-gray-900 shadow-sm ring-1 ring-gray-950/5 dark:ring-white/10 p-5">
            <h3 class="text-sm font-extrabold text-gray-900 dark:text-white mb-4 flex items-center gap-2">
                <span class="w-2 h-2 rounded-full bg-blue-600"></span>
                <span>Informasi Transaksi Pesanan</span>
            </h3>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-4 text-xs">
                <div>
                    <label class="block font-bold text-gray-700 dark:text-gray-300 mb-1">No. Pesanan <span class="text-rose-500">*</span></label>
                    <input type="text"
                           wire:model="no_pesanan"
                           class="w-full text-xs font-mono font-bold rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-800 dark:text-white py-2 px-3 focus:ring-blue-500" />
                </div>

                <div>
                    <label class="block font-bold text-gray-700 dark:text-gray-300 mb-1">Tanggal Pengajuan Pesanan <span class="text-rose-500">*</span></label>
                    <input type="date"
                           wire:model.live="tanggal_pesan"
                           class="w-full text-xs rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-800 dark:text-white py-2 px-3 focus:ring-blue-500" />
                </div>

                <div>
                    <label class="block font-bold text-gray-700 dark:text-gray-300 mb-1">Periode Data Stok (Bulan)</label>
                    <select wire:model.live="selectedMonth"
                            class="w-full text-xs rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-800 dark:text-white py-2 px-3 focus:ring-purple-500">
                        @foreach ([1=>'Januari',2=>'Februari',3=>'Maret',4=>'April',5=>'Mei',6=>'Juni',7=>'Juli',8=>'Agustus',9=>'September',10=>'Oktober',11=>'November',12=>'Desember'] as $mNum => $mName)
                            <option value="{{ $mNum }}">{{ $mName }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block font-bold text-gray-700 dark:text-gray-300 mb-1">Periode Data Stok (Tahun)</label>
                    <select wire:model.live="selectedYear"
                            class="w-full text-xs rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-800 dark:text-white py-2 px-3 focus:ring-purple-500">
                        @for ($y = 2024; $y <= 2030; $y++)
                            <option value="{{ $y }}">{{ $y }}</option>
                        @endfor
                    </select>
                </div>

                <div>
                    <label class="block font-bold text-gray-700 dark:text-gray-300 mb-1">PIC</label>
                    <input type="text"
                           wire:model="pic"
                           placeholder="Nama PIC"
                           class="w-full text-xs rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-800 dark:text-white py-2 px-3 focus:ring-blue-500" />
                </div>
            </div>

            <div class="mt-3 text-xs">
                <label class="block font-bold text-gray-700 dark:text-gray-300 mb-1">Catatan Umum Pesanan <span class="text-gray-400 font-normal">(opsional)</span></label>
                <input type="text"
                       wire:model="catatan"
                       placeholder="Misal: Pesanan stok rutin bulan ini / ke pabrik Genero..."
                       class="w-full text-xs rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-800 dark:text-white py-2 px-3 focus:ring-blue-500" />
            </div>
        </div>

        <!-- Card 2: List Barang yang Dipesan -->
        <div class="rounded-2xl bg-white dark:bg-gray-900 shadow-sm ring-1 ring-gray-950/5 dark:ring-white/10 overflow-hidden">
            <div class="px-5 py-4 border-b border-gray-200 dark:border-gray-800 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div>
                    <h3 class="text-sm font-extrabold text-gray-900 dark:text-white">
                        List Barang yang Akan Dipesan ({{ count($items) }} Barang)
                    </h3>
                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                        Ambil barang dari data Stok Gudang Pusat ({{ $this->periode_label }}), lalu masukkan jumlah pesanan dan keterangan (opsional).
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2 shrink-0">
                    <button type="button"
                            wire:click="muatSemuaStatusPesan"
                            class="inline-flex items-center gap-1.5 rounded-xl bg-amber-100 hover:bg-amber-200 text-amber-900 border border-amber-300 font-bold px-3.5 py-2 text-xs transition cursor-pointer">
                        <span>⚡ Muat Barang Status 'Pesan' ({{ $this->jumlahStatusPesan }})</span>
                    </button>

                    <button type="button"
                            wire:click="bukaModalStok('all')"
                            class="inline-flex items-center gap-1.5 rounded-xl bg-purple-600 hover:bg-purple-700 text-white font-bold px-3.5 py-2 text-xs shadow-sm transition cursor-pointer">
                        <x-filament::icon icon="heroicon-m-plus" class="w-4 h-4" />
                        <span>Pilih Barang dari Stok Gudang Pusat</span>
                    </button>
                </div>
            </div>

            <div class="overflow-x-auto w-full">
                <table class="w-full text-xs border-collapse">
                    <thead>
                        <tr class="bg-emerald-100/70 dark:bg-emerald-950/50 text-slate-800 dark:text-slate-100 font-extrabold text-center border-b border-slate-300 dark:border-slate-700">
                            <th class="py-2.5 px-2.5 border-r border-slate-200 dark:border-slate-700 w-10">No.</th>
                            <th class="py-2.5 px-3 border-r border-slate-200 dark:border-slate-700 text-left min-w-[200px]">Nama Barang</th>
                            <th class="py-2.5 px-2 border-r border-slate-200 dark:border-slate-700 w-20">Rata 3<br>Bulan</th>
                            <th class="py-2.5 px-2 border-r border-slate-200 dark:border-slate-700 w-20">Rata 2<br>Bulan</th>
                            <th class="py-2.5 px-2 border-r border-slate-200 dark:border-slate-700 w-20">Rata 1<br>Bulan</th>
                            <th class="py-2.5 px-2 border-r border-slate-200 dark:border-slate-700 w-16">Stok</th>
                            <th class="py-2.5 px-3 border-r border-slate-200 dark:border-slate-700 w-36">Jumlah Pesan <span class="text-rose-600">*</span></th>
                            <th class="py-2.5 px-3 border-r border-slate-200 dark:border-slate-700 min-w-[220px]">Keterangan (Opsional)</th>
                            <th class="py-2.5 px-2 w-14">Hapus</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                        @php $rowNo = 0; @endphp
                        @forelse ($this->itemsGrouped as $group)
                            <tr class="bg-blue-50/90 dark:bg-blue-950/40 border-y border-blue-200 dark:border-blue-800">
                                <td colspan="9" class="py-2 px-3.5 text-left font-extrabold text-blue-900 dark:text-blue-200 text-xs">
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
                                @endphp
                                <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40 text-center" wire:key="tambah-item-{{ $idx }}-{{ $item['perencanaan_stok_id'] }}">
                                    <td class="py-2.5 px-2.5 border-r border-slate-200 dark:border-slate-800 font-bold text-slate-500">
                                        {{ $rowNo }}
                                    </td>
                                    <td class="py-2.5 px-3 border-r border-slate-200 dark:border-slate-800 text-left">
                                        <div class="font-bold text-slate-900 dark:text-white">{{ $item['nama_barang'] }}</div>
                                        @if (!empty($item['kategori']))
                                            <div class="text-[10px] text-purple-600 dark:text-purple-400 font-semibold">{{ $item['kategori'] }}</div>
                                        @endif
                                    </td>
                                    <td class="py-2.5 px-2 border-r border-slate-200 dark:border-slate-800 tabular-nums font-medium">
                                        {{ $item['rata_3_bulan'] }}
                                    </td>
                                    <td class="py-2.5 px-2 border-r border-slate-200 dark:border-slate-800 tabular-nums font-medium">
                                        {{ $item['rata_2_bulan'] }}
                                    </td>
                                    <td class="py-2.5 px-2 border-r border-slate-200 dark:border-slate-800 tabular-nums font-medium">
                                        {{ $item['rata_1_bulan'] }}
                                    </td>
                                    <td class="py-2.5 px-2 border-r border-slate-200 dark:border-slate-800 tabular-nums font-bold">
                                        {{ $item['stok_saat_pesan'] }}
                                    </td>
                                    <td class="py-2 px-2.5 border-r border-slate-200 dark:border-slate-800">
                                        <input type="text"
                                               wire:model="items.{{ $idx }}.jumlah_pesan"
                                               placeholder="misal: 200 / 10 box"
                                               class="w-full text-xs text-center font-bold rounded-lg border-blue-300 dark:border-gray-700 dark:bg-gray-800 dark:text-white py-1.5 px-2 focus:ring-blue-500" />
                                    </td>
                                    <td class="py-2 px-2.5 border-r border-slate-200 dark:border-slate-800">
                                        <input type="text"
                                               wire:model="items.{{ $idx }}.keterangan"
                                               placeholder="Boleh dikosongkan..."
                                               class="w-full text-xs rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 dark:text-white py-1.5 px-2.5 focus:ring-blue-500" />
                                    </td>
                                    <td class="py-2 px-2">
                                        <button type="button"
                                                wire:click="hapusItem({{ $idx }})"
                                                title="Hapus dari daftar"
                                                class="inline-flex items-center justify-center w-7 h-7 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-600 transition cursor-pointer">
                                            <x-filament::icon icon="heroicon-m-trash" class="w-4 h-4" />
                                        </button>
                                    </td>
                                </tr>
                            @endforeach
                        @empty
                            <tr>
                                <td colspan="9" class="py-12 text-center text-gray-500">
                                    <div class="max-w-md mx-auto space-y-2">
                                        <div class="text-2xl">📦</div>
                                        <div class="font-bold text-sm text-gray-700 dark:text-gray-200">
                                            Belum ada barang dipilih.
                                        </div>
                                        <p class="text-xs text-gray-500">
                                            Klik <b>"⚡ Muat Barang Status 'Pesan'"</b> untuk menarik otomatis barang yang perlu dipesan dari Stok Gudang Pusat, atau klik <b>"+ Pilih Barang dari Stok Gudang Pusat"</b> untuk memilih manual.
                                        </p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- Footer Simpan -->
            <div class="px-5 py-4 bg-slate-50 dark:bg-gray-800/60 border-t border-gray-200 dark:border-gray-800 flex flex-wrap items-center justify-between gap-3">
                <div class="text-xs text-gray-500">
                    Semua barang yang disimpan akan otomatis berstatus <span class="font-bold text-amber-700">Masih Dipesan</span> dan bisa di-update per barang kapan saja.
                </div>

                <div class="flex items-center gap-2">
                    <a href="{{ \App\Filament\Pages\KelolaPesanan::getUrl() }}"
                       wire:navigate
                       class="px-4 py-2.5 rounded-xl border border-gray-300 dark:border-gray-700 text-xs font-bold text-gray-700 dark:text-gray-300 hover:bg-white dark:hover:bg-gray-800 transition">
                        Batal
                    </a>
                    <button type="button"
                            wire:click="simpanPesanan"
                            class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold shadow-sm transition cursor-pointer">
                        <x-filament::icon icon="heroicon-m-check" class="w-4 h-4" />
                        <span>Simpan Pesanan ({{ count($items) }} Barang)</span>
                    </button>
                </div>
            </div>
        </div>

        <!-- Modal Pilih Barang dari Stok Gudang Pusat -->
        @if ($showModalStok)
            @php
                $selectedStokIds = collect($items)->pluck('perencanaan_stok_id')->map(fn ($id) => (int) $id)->all();
            @endphp
            <div class="fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4">
                <div class="bg-white dark:bg-gray-900 rounded-2xl shadow-2xl border border-gray-100 dark:border-gray-800 w-full max-w-4xl max-h-[85vh] flex flex-col overflow-hidden">
                    <div class="px-6 py-4 border-b border-gray-100 dark:border-gray-800 flex items-center justify-between shrink-0">
                        <div>
                            <h3 class="text-sm font-extrabold text-gray-900 dark:text-white">
                                Pilih Barang dari Stok Gudang Pusat ({{ $this->periode_label }})
                            </h3>
                            <p class="text-xs text-gray-500 mt-0.5">
                                Klik <b>+ Tambah</b> pada produk yang ingin dimasukkan ke daftar pesanan.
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
                                        <td class="py-2.5 px-3 text-left font-bold text-gray-900 dark:text-white">
                                            <div>{{ $stok->nama_barang }}</div>
                                            @if (!empty($stok->distributor_name))
                                                <div class="text-[10px] font-semibold text-blue-600 dark:text-blue-400">
                                                    🏢 {{ $stok->distributor_name }}
                                                </div>
                                            @endif
                                        </td>
                                        <td class="py-2.5 px-2 text-gray-500">
                                            {{ $stok->kategori ?: '-' }}
                                        </td>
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
                                            Tidak ada data produk ditemukan pada periode {{ $this->periode_label }}.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div class="px-6 py-3 border-t border-gray-100 dark:border-gray-800 flex items-center justify-between shrink-0 bg-slate-50 dark:bg-gray-800/50">
                        <span class="text-xs font-bold text-gray-600 dark:text-gray-300">
                            Total dipilih: {{ count($items) }} barang
                        </span>
                        <button type="button"
                                wire:click="tutupModalStok"
                                class="px-4 py-2 rounded-xl bg-purple-600 hover:bg-purple-700 text-white font-bold text-xs cursor-pointer">
                            Selesai Memilih
                        </button>
                    </div>
                </div>
            </div>
        @endif

    </div>
</x-filament-panels::page>
