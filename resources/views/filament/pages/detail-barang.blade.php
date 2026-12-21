<x-filament-panels::page>
    @include('filament.components.datatables-assets')

    <div class="mb-2 flex flex-wrap items-center justify-between gap-3">
        <a href="{{ \App\Filament\Pages\KelolaBarang::getUrl() }}" wire:navigate
           class="inline-flex items-center gap-2 text-sm font-semibold text-gray-600 hover:text-blue-600 dark:text-gray-400 dark:hover:text-blue-400">
            <x-filament::icon icon="heroicon-m-arrow-left" class="w-4 h-4" />
            Kembali ke Tabel Kelola Barang
        </a>

        <div class="flex flex-wrap items-center gap-2">
            <button type="button"
                    wire:click="bukaModalMasuk"
                    class="inline-flex items-center gap-1.5 rounded-lg bg-teal-600 hover:bg-teal-700 px-4 py-2 text-xs font-bold text-white shadow-sm transition cursor-pointer">
                <x-filament::icon icon="heroicon-m-plus-circle" class="w-4 h-4" />
                <span>Input Barang Masuk Baru</span>
            </button>

            <a href="{{ \App\Filament\Pages\EditBarang::getUrl(['record' => $barang->id]) }}" wire:navigate
               class="inline-flex items-center gap-1.5 rounded-lg bg-blue-600 hover:bg-blue-700 px-4 py-2 text-xs font-semibold text-white shadow-sm transition">
                <x-filament::icon icon="heroicon-m-pencil-square" class="w-4 h-4" />
                <span>Edit Data Barang</span>
            </a>
        </div>
    </div>

    @php
        $status = $barang->status_expired_info;
        $riwayatMasuk = $this->riwayatMasuk;
        $totalMasuk = $riwayatMasuk->where('sumber_masuk', '!=', \App\Models\BarangMasuk::SUMBER_STOK_AWAL)->sum('jumlah_masuk');
        $totalKeluar = $this->riwayatKeluar->sum('jumlah');
        $batchLain = $barang->expired_batch_lain;
    @endphp

    <div class="space-y-6 antialiased">
        {{-- BAGIAN 1: INFORMASI LENGKAP DATA BARANG --}}
        <div class="rounded-xl bg-white dark:bg-gray-900 shadow-sm ring-1 ring-gray-950/5 dark:ring-white/10 overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-200 dark:border-gray-800 flex flex-wrap items-center justify-between gap-4 bg-slate-50/60 dark:bg-gray-800/40">
                <div>
                    <h3 class="text-base font-bold text-gray-900 dark:text-white">Informasi Lengkap Barang</h3>
                    <p class="text-xs text-gray-500 dark:text-gray-400">Detail master barang, stok gudang pusat, harga, alokasi rak, dan seluruh batch expired.</p>
                </div>

                <div class="flex items-center gap-2">
                    <span class="text-xs font-medium text-gray-500">Status Expired Terdekat:</span>
                    <span style="background-color: {{ $status['bg'] }}; color: {{ $status['text'] }}; border: 1px solid {{ $status['border'] }};"
                          class="inline-flex items-center justify-center min-w-[84px] px-3 py-1 rounded-full text-xs font-bold tracking-wide">
                        {{ $status['label'] }}
                    </span>
                </div>
            </div>

            <div class="p-6 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
                <div class="p-4 rounded-lg bg-slate-50 dark:bg-gray-800/60 border border-slate-200/70 dark:border-gray-700">
                    <div class="text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">No / Kode Barang</div>
                    <div class="mt-1 text-base font-mono font-bold text-gray-900 dark:text-white">{{ $barang->no }}</div>
                </div>

                <div class="p-4 rounded-lg bg-slate-50 dark:bg-gray-800/60 border border-slate-200/70 dark:border-gray-700">
                    <div class="text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Nama Barang & Status Racikan</div>
                    <div class="mt-1 flex flex-wrap items-center gap-2">
                        <span class="text-base font-bold text-gray-900 dark:text-white">{{ $barang->nama_barang }}</span>
                        @php $rb = $barang->status_racikan_badge; @endphp
                        <span style="background-color: {{ $rb['bg'] }}; color: {{ $rb['text'] }}; border: 1px solid {{ $rb['border'] }};"
                              class="inline-flex items-center px-2 py-0.5 rounded-md text-xs font-bold">
                            {{ $rb['label'] }}
                        </span>
                    </div>
                </div>

                <div class="p-4 rounded-lg bg-slate-50 dark:bg-gray-800/60 border border-slate-200/70 dark:border-gray-700">
                    <div class="text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Distributor</div>
                    <div class="mt-1 text-base font-semibold text-gray-900 dark:text-white">{{ $barang->supplier ?: '-' }}</div>
                    @if ($barang->no_kontak_distributor)
                        <div class="mt-1 text-xs font-mono text-gray-600 dark:text-gray-300">
                            Kontak: {{ $barang->no_kontak_distributor }}
                        </div>
                    @endif
                </div>

                <div class="p-4 rounded-lg bg-slate-50 dark:bg-gray-800/60 border border-slate-200/70 dark:border-gray-700">
                    <div class="text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Jenis / Kategori Barang</div>
                    <div class="mt-1 text-base font-semibold text-gray-900 dark:text-white">{{ $barang->kategori ?: '-' }}</div>
                </div>

                <div class="p-4 rounded-lg bg-slate-50 dark:bg-gray-800/60 border border-slate-200/70 dark:border-gray-700">
                    <div class="text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Alokasi Penyimpanan (Rak)</div>
                    <div class="mt-1 text-base font-semibold text-gray-900 dark:text-white">{{ $barang->alokasi_penyimpanan ?: 'Gudang Pusat Lt1' }}</div>
                </div>

                <div class="p-4 rounded-lg bg-slate-50 dark:bg-gray-800/60 border border-slate-200/70 dark:border-gray-700">
                    <div class="text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Total Stok Tersedia & Satuan</div>
                    <div class="mt-1 text-base font-bold text-blue-600 dark:text-blue-400 tabular-nums">
                        {{ number_format($barang->jumlah, 0, ',', '.') }} {{ $barang->satuan ?: 'Pcs' }}
                    </div>
                    @if ($barang->isi_per_kemasan && $barang->satuan_eceran)
                        <div class="mt-1 text-xs text-indigo-700 dark:text-indigo-300 font-semibold">
                            1 {{ $barang->satuan ?: 'kemasan' }} = {{ $barang->isi_per_kemasan }} {{ $barang->satuan_eceran }}
                            @if ($barang->sisa_eceran > 0)
                                • <span class="px-1.5 py-0.5 rounded bg-indigo-100 dark:bg-indigo-900/50">Sisa terbuka: {{ $barang->sisa_eceran }}/{{ $barang->isi_per_kemasan }} {{ $barang->satuan_eceran }}</span>
                            @endif
                        </div>
                    @endif
                </div>

                <div class="p-4 rounded-lg bg-slate-50 dark:bg-gray-800/60 border border-slate-200/70 dark:border-gray-700">
                    <div class="text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Harga Barang</div>
                    <div class="mt-1 text-base font-bold text-emerald-600 dark:text-emerald-400 tabular-nums">
                        Rp {{ number_format((float) $barang->harga_barang, 0, ',', '.') }}
                    </div>
                </div>

                <div class="p-4 rounded-lg bg-slate-50 dark:bg-gray-800/60 border border-slate-200/70 dark:border-gray-700">
                    <div class="text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Tanggal Masuk Terakhir</div>
                    <div class="mt-1 text-base font-semibold text-gray-900 dark:text-white tabular-nums">
                        {{ $barang->tanggal_masuk ? $barang->tanggal_masuk->format('d/m/Y') : '-' }}
                    </div>
                </div>

                <div class="p-4 rounded-lg bg-slate-50 dark:bg-gray-800/60 border border-slate-200/70 dark:border-gray-700">
                    <div class="text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Expired Terdekat &amp; Batch di Rak</div>
                    <div class="mt-1 text-base font-semibold text-gray-900 dark:text-white tabular-nums">
                        {{ $barang->tanggal_expired ? $barang->tanggal_expired->format('d/m/Y') : '-' }}
                    </div>
                    @if (count($batchLain) > 0)
                        <div class="mt-1.5 flex flex-wrap items-center gap-1">
                            <span class="text-[11px] text-gray-500">Batch lain:</span>
                            @foreach ($batchLain as $expLain)
                                <span class="inline-block px-2 py-0.5 rounded bg-purple-50 text-purple-700 border border-purple-200 text-[11px] font-bold">
                                    Exp {{ $expLain }}
                                </span>
                            @endforeach
                        </div>
                    @endif
                </div>

                <div class="p-4 rounded-lg bg-slate-50 dark:bg-gray-800/60 border border-slate-200/70 dark:border-gray-700">
                    <div class="text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Masa Berlaku</div>
                    <div class="mt-1 text-base font-semibold text-gray-900 dark:text-white">
                        {{ $barang->masa_berlaku }}
                    </div>
                </div>
            </div>
        </div>

        {{-- BAGIAN 2: TABEL RIWAYAT DATA BARANG MASUK & TANGGAL MASUK (MULTI-BATCH / EXPIRED) --}}
        <div class="rounded-xl bg-white dark:bg-gray-900 shadow-sm ring-1 ring-gray-950/5 dark:ring-white/10 overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-200 dark:border-gray-800 flex flex-wrap items-center justify-between gap-4 bg-teal-50/40 dark:bg-teal-950/20">
                <div>
                    <h3 class="text-base font-bold text-gray-900 dark:text-white">
                        Riwayat Data Barang Masuk ({{ $barang->nama_barang }})
                    </h3>
                    <p class="text-xs text-gray-500 dark:text-gray-400">
                        Catatan kronologis setiap penambahan stok barang masuk beserta tanggal masuk, sumber/supplier, dan tanggal expired masing-masing batch pada rak yang sama.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <div class="inline-flex items-center gap-2 rounded-lg bg-teal-50 dark:bg-teal-900/40 border border-teal-200 dark:border-teal-800 px-3.5 py-1.5 text-xs font-bold text-teal-700 dark:text-teal-300">
                        <span>Total Penambahan Masuk:</span>
                        <span class="tabular-nums">+{{ number_format($totalMasuk, 0, ',', '.') }} {{ $barang->satuan ?: 'Pcs' }}</span>
                    </div>

                    <button type="button"
                            wire:click="bukaModalMasuk"
                            class="inline-flex items-center gap-1 rounded-lg bg-teal-600 hover:bg-teal-700 text-white px-3 py-1.5 text-xs font-bold shadow-xs transition cursor-pointer">
                        <x-filament::icon icon="heroicon-m-plus" class="w-3.5 h-3.5" />
                        <span>Tambah Masuk</span>
                    </button>
                </div>
            </div>

            <div class="overflow-x-auto w-full">
                <table class="w-full text-xs text-left border-collapse">
                    <thead>
                        <tr class="bg-slate-50 dark:bg-gray-800/70 text-slate-600 dark:text-slate-300 uppercase text-[11px] font-bold border-b border-gray-200 dark:border-gray-800">
                            <th class="py-3 px-4 w-12 text-center">No</th>
                            <th class="py-3 px-4">Tanggal Masuk</th>
                            <th class="py-3 px-4">Sumber &amp; Supplier</th>
                            <th class="py-3 px-4">Expired Batch</th>
                            <th class="py-3 px-4 text-center">Status Expired</th>
                            <th class="py-3 px-4 text-right">Jumlah Masuk</th>
                            <th class="py-3 px-4 text-center">Perubahan Stok</th>
                            <th class="py-3 px-4">PIC &amp; Keterangan</th>
                            <th class="py-3 px-4 text-center w-24">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                        @forelse ($riwayatMasuk as $index => $masuk)
                            @php
                                $expStatus = $masuk->status_expired_info;
                                $isStokAwal = $masuk->sumber_masuk === \App\Models\BarangMasuk::SUMBER_STOK_AWAL;
                            @endphp
                            <tr class="hover:bg-teal-50/30 dark:hover:bg-gray-800/50 transition {{ $isStokAwal ? 'bg-slate-50/70 dark:bg-gray-800/30' : '' }}">
                                <td class="py-3 px-4 text-center font-mono font-bold text-slate-500">
                                    {{ $index + 1 }}
                                </td>
                                <td class="py-3 px-4 font-bold text-slate-800 dark:text-slate-200 tabular-nums">
                                    {{ $masuk->tanggal_masuk ? $masuk->tanggal_masuk->format('d/m/Y') : '-' }}
                                </td>
                                <td class="py-3 px-4">
                                    @if ($isStokAwal)
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-bold bg-slate-200 text-slate-700 border border-slate-300">
                                            Batch Sebelumnya
                                        </span>
                                    @elseif ($masuk->sumber_masuk === \App\Models\BarangMasuk::SUMBER_CABANG)
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-bold bg-indigo-50 text-indigo-700 border border-indigo-200">
                                            Cabang
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-bold bg-teal-50 text-teal-700 border border-teal-200">
                                            Pabrik
                                        </span>
                                    @endif
                                    <div class="text-slate-700 dark:text-slate-300 font-medium mt-0.5">
                                        {{ $masuk->supplier ?: '-' }}
                                    </div>
                                </td>
                                <td class="py-3 px-4 font-bold text-purple-700 dark:text-purple-400 tabular-nums">
                                    {{ $masuk->tanggal_expired ? $masuk->tanggal_expired->format('d/m/Y') : '-' }}
                                    @if ($masuk->tanggal_expired)
                                        <div class="text-[10px] text-gray-400 font-semibold">
                                            ({{ $masuk->tanggal_expired->format('n/Y') }})
                                        </div>
                                    @endif
                                </td>
                                <td class="py-3 px-4 text-center">
                                    <span style="background-color: {{ $expStatus['bg'] }}; color: {{ $expStatus['text'] }}; border: 1px solid {{ $expStatus['border'] }};"
                                          class="inline-flex items-center justify-center px-2.5 py-0.5 rounded-full text-[11px] font-bold">
                                        {{ $expStatus['label'] }}
                                    </span>
                                </td>
                                <td class="py-3 px-4 text-right font-extrabold tabular-nums text-teal-600 dark:text-teal-400">
                                    {{ $isStokAwal ? '' : '+' }}{{ number_format($masuk->jumlah_masuk, 0, ',', '.') }} {{ $barang->satuan ?: 'Pcs' }}
                                </td>
                                <td class="py-3 px-4 text-center font-mono text-[11px] font-semibold text-slate-600 dark:text-slate-300 tabular-nums">
                                    {{ number_format($masuk->stok_sebelum) }} → <span class="font-bold text-slate-900 dark:text-white">{{ number_format($masuk->stok_sesudah) }}</span>
                                </td>
                                <td class="py-3 px-4">
                                    <div class="font-semibold text-slate-800 dark:text-slate-200">{{ $masuk->pic ?: '-' }}</div>
                                    @if ($masuk->keterangan)
                                        <div class="text-[11px] text-gray-500 mt-0.5">{{ $masuk->keterangan }}</div>
                                    @endif
                                </td>
                                <td class="py-3 px-4 text-center">
                                    @if (! $isStokAwal)
                                        <button type="button"
                                                onclick="if(confirm('Hapus riwayat barang masuk +{{ $masuk->jumlah_masuk }} ini? Stok master akan otomatis dikurangi kembali sebanyak {{ $masuk->jumlah_masuk }}.')) { @this.call('hapusRiwayatMasuk', {{ $masuk->id }}); }"
                                                class="inline-flex items-center gap-1 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 px-2.5 py-1 text-[11px] font-semibold transition cursor-pointer">
                                            <x-filament::icon icon="heroicon-m-trash" class="w-3.5 h-3.5" />
                                            <span>Hapus</span>
                                        </button>
                                    @else
                                        <span class="text-[10px] text-gray-400 font-medium">Data Awal</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="py-8 px-6 text-center text-gray-500">
                                    <div class="max-w-md mx-auto space-y-1.5">
                                        <div class="font-bold text-xs text-slate-700 dark:text-slate-300">
                                            Stok awal saat ini: {{ number_format($barang->jumlah) }} {{ $barang->satuan ?: 'Pcs' }}
                                            (Masuk: {{ $barang->tanggal_masuk ? $barang->tanggal_masuk->format('d/m/Y') : '-' }},
                                            Expired: {{ $barang->tanggal_expired ? $barang->tanggal_expired->format('d/m/Y') : '-' }})
                                        </div>
                                        <p class="text-[11px] text-gray-400">
                                            Belum ada penambahan barang masuk batch baru. Klik tombol <b>"Tambah Masuk"</b> jika ada stok baru masuk dengan tanggal masuk &amp; expired baru.
                                        </p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- BAGIAN 3: TABEL RIWAYAT BARANG KELUAR (TUJUAN & PIC) --}}
        <div class="rounded-xl bg-white dark:bg-gray-900 shadow-sm ring-1 ring-gray-950/5 dark:ring-white/10 overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-200 dark:border-gray-800 flex flex-wrap items-center justify-between gap-4">
                <div>
                    <h3 class="text-base font-bold text-gray-900 dark:text-white">
                        Riwayat Pengeluaran Barang ({{ $barang->nama_barang }})
                    </h3>
                    <p class="text-xs text-gray-500 dark:text-gray-400">
                        Daftar distribusi barang keluar ke masing-masing tujuan beserta PIC yang mengeluarkan.
                    </p>
                </div>

                <div class="inline-flex items-center gap-2 rounded-lg bg-blue-50 dark:bg-blue-900/30 border border-blue-200 dark:border-blue-800 px-3.5 py-1.5 text-xs font-bold text-blue-700 dark:text-blue-300">
                    <span>Total Dikeluarkan:</span>
                    <span class="tabular-nums">{{ number_format($totalKeluar, 0, ',', '.') }} {{ $barang->satuan ?: 'Pcs' }}</span>
                </div>
            </div>

            <div class="w-full" wire:ignore>
                <table id="table-detail-barang-keluar" class="display w-full text-left align-middle">
                    <thead>
                        <tr>
                            <th class="w-16">No</th>
                            <th>No Surat Jalan</th>
                            <th>Tanggal Keluar</th>
                            <th>Tujuan</th>
                            <th>PIC (Yang Mengeluarkan)</th>
                            <th>Nama Penerima</th>
                            <th class="text-right">Jumlah Keluar</th>
                            <th class="text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                        @foreach ($this->riwayatKeluar as $index => $row)
                            @php
                                $header = $row->barangKeluar;
                            @endphp
                            <tr>
                                <td class="font-mono text-xs font-bold text-slate-700 dark:text-slate-300">
                                    {{ str_pad((string) ($index + 1), 3, '0', STR_PAD_LEFT) }}
                                </td>
                                <td class="font-mono text-xs font-semibold text-slate-800 dark:text-slate-200">
                                    {{ $header?->no_surat ?? '-' }}
                                </td>
                                <td class="tabular-nums text-slate-700 dark:text-slate-300">
                                    {{ $header?->tanggal_keluar ? $header->tanggal_keluar->format('d/m/Y') : '-' }}
                                </td>
                                <td>
                                    <span class="inline-flex items-center rounded-md bg-amber-50 dark:bg-amber-900/30 px-2.5 py-1 text-xs font-bold text-amber-800 dark:text-amber-300 border border-amber-200 dark:border-amber-700">
                                        {{ $header?->tujuan ?? '-' }}
                                    </span>
                                </td>
                                <td>
                                    <span class="inline-flex items-center gap-1.5 font-semibold text-slate-900 dark:text-white">
                                        <x-filament::icon icon="heroicon-m-user-circle" class="w-4 h-4 text-blue-600" />
                                        {{ $header?->pic ?? '-' }}
                                    </span>
                                </td>
                                <td class="text-slate-700 dark:text-slate-300 font-medium">
                                    {{ $header?->nama_penerima ?: '-' }}
                                </td>
                                <td class="text-right font-bold tabular-nums text-rose-600 dark:text-rose-400">
                                    {{ number_format($row->jumlah, 0, ',', '.') }} {{ $barang->satuan ?: 'Pcs' }}
                                </td>
                                <td class="text-center">
                                    @if ($header)
                                        <a href="{{ route('barang-keluar.pdf', ['record' => $header->id]) }}"
                                           target="_blank"
                                           class="inline-flex items-center gap-1.5 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200 px-3 py-1.5 text-xs font-semibold transition-colors">
                                            <x-filament::icon icon="heroicon-m-printer" class="w-3.5 h-3.5" />
                                            <span>Surat Jalan</span>
                                        </a>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- MODAL INPUT BARANG MASUK BARU --}}
    @if ($showMasukModal)
        @php
            $previewTotal = (int) $barang->jumlah + max(0, (int) $masukJumlahBaru);
        @endphp
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 backdrop-blur-xs p-4">
            <div class="w-full max-w-lg rounded-2xl bg-white dark:bg-gray-900 shadow-2xl border border-gray-200 dark:border-gray-700 overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-200 dark:border-gray-800 flex items-center justify-between bg-teal-50/70 dark:bg-teal-950/30">
                    <div>
                        <h3 class="text-sm font-extrabold text-gray-900 dark:text-white">
                            Input Barang Masuk Baru (Tambah Stok)
                        </h3>
                        <p class="text-xs font-bold text-teal-700 dark:text-teal-400 mt-0.5">
                            {{ $barang->nama_barang }} <span class="font-normal text-gray-500">• Rak: {{ $barang->alokasi_penyimpanan ?: 'Gudang Pusat' }}</span>
                        </p>
                    </div>
                    <button type="button" wire:click="tutupModalMasuk" class="text-gray-400 hover:text-gray-600 cursor-pointer">
                        <x-filament::icon icon="heroicon-m-x-mark" class="w-5 h-5" />
                    </button>
                </div>

                <form wire:submit.prevent="simpanBarangMasuk"
                      x-data="{ stokAwal: {{ (int) $barang->jumlah }}, satuan: @js($barang->satuan ?: 'Pcs'), qty: @js($masukJumlahBaru) }"
                      class="p-6 space-y-4 text-xs">
                    <div class="grid grid-cols-3 gap-2.5 p-3 rounded-xl bg-slate-50 dark:bg-gray-800/70 border border-slate-200 dark:border-gray-700 text-center">
                        <div>
                            <div class="text-[10px] font-bold text-gray-500 uppercase">Stok Sekarang</div>
                            <div class="text-base font-black text-slate-800 dark:text-white tabular-nums mt-0.5">
                                {{ number_format($barang->jumlah) }}
                            </div>
                        </div>
                        <div>
                            <div class="text-[10px] font-bold text-gray-500 uppercase">Expired Lama</div>
                            <div class="text-xs font-bold text-amber-700 dark:text-amber-400 mt-1.5">
                                {{ $barang->tanggal_expired ? $barang->tanggal_expired->format('d/m/Y') : '-' }}
                            </div>
                        </div>
                        <div>
                            <div class="text-[10px] font-bold text-teal-700 dark:text-teal-400 uppercase">Stok Setelah Masuk</div>
                            <div class="text-base font-black text-teal-700 dark:text-teal-400 tabular-nums mt-0.5"
                                 x-text="(stokAwal + Math.max(0, parseInt(qty, 10) || 0)).toLocaleString('id-ID') + ' ' + satuan">
                                {{ number_format($previewTotal) }} {{ $barang->satuan ?: 'Pcs' }}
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
                                   step="1"
                                   wire:model="masukJumlahBaru"
                                   x-on:input="qty = $event.target.value"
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
                               placeholder="Nama supplier / pabrik / cabang..."
                               class="w-full text-xs rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-800 dark:text-white py-2 px-3 focus:ring-teal-500" />
                    </div>

                    <div>
                        <label class="block font-bold text-gray-700 dark:text-gray-300 mb-1">Keterangan <span class="text-gray-400 font-normal">(opsional)</span></label>
                        <input type="text"
                               wire:model="masukKeterangan"
                               placeholder="Contoh: Batch baru dilabeli exp 12/2029 di rak sama..."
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

    <script>
        (function () {
            function initTable() {
                if (typeof jQuery === 'undefined' || typeof DataTable === 'undefined') {
                    setTimeout(initTable, 100);
                    return;
                }
                const el = document.getElementById('table-detail-barang-keluar');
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
                        search: 'Cari Tujuan / PIC:',
                        lengthMenu: 'Tampilkan _MENU_ data',
                        info: 'Menampilkan _START_ - _END_ dari _TOTAL_ riwayat keluar',
                        emptyTable: 'Barang ini belum pernah dikeluarkan (belum ada riwayat barang keluar)',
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
</x-filament-panels::page>
