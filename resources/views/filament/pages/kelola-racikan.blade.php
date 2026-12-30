<x-filament-panels::page>
    <style>
        .rck-card {
            background: #ffffff;
            border: 1px solid #e5e7eb;
            border-radius: 1rem;
            box-shadow: 0 2px 10px rgba(15, 23, 42, 0.04);
            padding: 1.25rem 1.5rem;
        }
        .dark .rck-card {
            background: #18181b;
            border-color: #27272a;
        }
        .rck-tab-btn {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.65rem 1.15rem;
            border-radius: 0.75rem;
            font-size: 0.875rem;
            font-weight: 700;
            transition: all 0.15s ease;
            border: 1px solid #e5e7eb;
            background: #ffffff;
            color: #475569;
            cursor: pointer;
        }
        .dark .rck-tab-btn {
            background: #18181b;
            border-color: #27272a;
            color: #cbd5e1;
        }
        .rck-tab-btn.active {
            background: linear-gradient(135deg, #2563eb 0%, #1d4ed8 100%);
            border-color: #1d4ed8;
            color: #ffffff;
            box-shadow: 0 4px 12px rgba(37, 99, 235, 0.28);
        }
        .rck-label {
            display: block;
            font-size: 0.78rem;
            font-weight: 700;
            color: #334155;
            margin-bottom: 0.35rem;
        }
        .dark .rck-label { color: #cbd5e1; }
        .rck-input {
            width: 100%;
            border-radius: 0.65rem;
            border: 1px solid #cbd5e1;
            background-color: #ffffff;
            padding: 0.58rem 0.8rem;
            font-size: 0.875rem;
            color: #0f172a;
            transition: border-color 0.15s ease, box-shadow 0.15s ease;
        }
        .dark .rck-input {
            background-color: #09090b;
            border-color: #3f3f46;
            color: #f8fafc;
        }
        select.rck-input {
            appearance: none;
            -webkit-appearance: none;
            -moz-appearance: none;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 20 20'%3E%3Cpath stroke='%2364748b' stroke-linecap='round' stroke-linejoin='round' stroke-width='1.75' d='M6 8l4 4 4-4'/%3E%3C/svg%3E");
            background-repeat: no-repeat !important;
            background-position: right 0.65rem center !important;
            background-size: 1.1rem 1.1rem !important;
            padding-right: 2.25rem !important;
            cursor: pointer;
            text-overflow: ellipsis;
        }
        .dark select.rck-input {
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 20 20'%3E%3Cpath stroke='%2394a3b8' stroke-linecap='round' stroke-linejoin='round' stroke-width='1.75' d='M6 8l4 4 4-4'/%3E%3C/svg%3E");
        }
        .rck-input:focus {
            outline: none;
            border-color: #2563eb;
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.15);
        }
        .rck-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.83rem;
        }
        .rck-table th {
            background: #f8fafc;
            color: #334155;
            font-weight: 700;
            font-size: 0.72rem;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            padding: 0.65rem 0.75rem;
            border-bottom: 1px solid #e2e8f0;
            text-align: left;
        }
        .dark .rck-table th {
            background: #27272a;
            color: #cbd5e1;
            border-bottom-color: #3f3f46;
        }
        .rck-table td {
            padding: 0.65rem 0.75rem;
            border-bottom: 1px solid #f1f5f9;
            color: #1e293b;
            vertical-align: top;
        }
        .dark .rck-table td {
            border-bottom-color: #27272a;
            color: #e2e8f0;
        }
        .rck-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.25rem;
            padding: 0.2rem 0.55rem;
            border-radius: 999px;
            font-size: 0.73rem;
            font-weight: 700;
            line-height: 1.2;
        }
    </style>

    <div class="space-y-5">
        {{-- Banner Shortcut Cetak PDF setelah transaksi berhasil disimpan --}}
        @if ($lastSavedRacikanId)
            <div class="rounded-2xl border border-emerald-300 bg-emerald-50 dark:bg-emerald-950/40 dark:border-emerald-800 px-5 py-4 flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-3">
                    <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-600 text-white font-bold text-lg">✓</div>
                    <div>
                        <div class="font-bold text-emerald-900 dark:text-emerald-200 text-sm">
                            Proses Racikan {{ $lastSavedKodeRacik }} Berhasil Disimpan!
                        </div>
                        <div class="text-xs text-emerald-700 dark:text-emerald-300">
                            Stok bahan racikan sudah dikurangi & stok barang jadi (status <strong>Sudah Diracik</strong>) otomatis bertambah.
                        </div>
                    </div>
                </div>
                <div class="flex items-center gap-2">
                    <a
                        href="{{ route('kelola-racikan.pdf', ['record' => $lastSavedRacikanId]) }}"
                        target="_blank"
                        class="inline-flex items-center gap-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 px-4 py-2 text-xs font-bold text-white shadow-sm transition"
                    >
                        <x-heroicon-o-printer class="w-4 h-4" />
                        Cetak PDF Surat Barang Keluar Bahan Racikan
                    </a>
                    <button
                        type="button"
                        wire:click="setTab('riwayat')"
                        class="inline-flex items-center gap-1.5 rounded-xl border border-emerald-300 bg-white dark:bg-zinc-900 px-3 py-2 text-xs font-bold text-emerald-800 dark:text-emerald-200 hover:bg-emerald-100 transition"
                    >
                        Lihat Riwayat
                    </button>
                </div>
            </div>
        @endif

        {{-- Navigasi 3 Tab Utama --}}
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-2">
                <button type="button" wire:click="setTab('buat')" class="rck-tab-btn {{ $activeTab === 'buat' ? 'active' : '' }}">
                    <x-heroicon-o-beaker class="w-4 h-4" />
                    Buat Proses Racikan
                    @if (count($keranjangProduk) > 0)
                        <span class="rounded-full bg-amber-400 text-slate-900 px-2 py-0.5 text-[11px] font-extrabold">
                            {{ count($keranjangProduk) }}
                        </span>
                    @endif
                </button>
                <button type="button" wire:click="setTab('aturan')" class="rck-tab-btn {{ $activeTab === 'aturan' ? 'active' : '' }}">
                    <x-heroicon-o-clipboard-document-list class="w-4 h-4" />
                    Aturan / Resep Racikan
                    <span class="rounded-full {{ $activeTab === 'aturan' ? 'bg-white/20 text-white' : 'bg-slate-100 dark:bg-zinc-800 text-slate-700 dark:text-slate-300' }} px-2 py-0.5 text-[11px] font-bold">
                        {{ $this->daftarAturan->count() }}
                    </span>
                </button>
                <button type="button" wire:click="setTab('riwayat')" class="rck-tab-btn {{ $activeTab === 'riwayat' ? 'active' : '' }}">
                    <x-heroicon-o-document-text class="w-4 h-4" />
                    Riwayat & Surat Bahan Keluar
                    <span class="rounded-full {{ $activeTab === 'riwayat' ? 'bg-white/20 text-white' : 'bg-slate-100 dark:bg-zinc-800 text-slate-700 dark:text-slate-300' }} px-2 py-0.5 text-[11px] font-bold">
                        {{ $this->riwayatRacikans->count() }}
                    </span>
                </button>
            </div>
        </div>

        {{-- ==================== TAB 1: BUAT PROSES RACIKAN ==================== --}}
        @if ($activeTab === 'buat')
            {{-- Card 1: Header Transaksi --}}
            <div class="rck-card">
                <div class="flex items-center justify-between mb-4">
                    <div>
                        <h3 class="text-base font-extrabold text-slate-800 dark:text-white">
                            1. Informasi Transaksi Racikan
                        </h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400">
                            Dalam 1 proses transaksi ini Anda bisa meracik beberapa produk sekaligus. Stok bahan akan dipotong otomatis & hasil racikan masuk sebagai stok <strong>Sudah Diracik</strong>.
                        </p>
                    </div>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                    <div>
                        <label class="rck-label">Kode Racik</label>
                        <input type="text" wire:model="kode_racik" class="rck-input font-mono font-bold bg-slate-50 dark:bg-zinc-900" readonly />
                    </div>
                    <div>
                        <label class="rck-label">Tanggal Racik <span class="text-red-500">*</span></label>
                        <input type="date" wire:model="tanggal_racik" class="rck-input" />
                    </div>
                    <div>
                        <label class="rck-label">PIC / Peracik <span class="text-red-500">*</span></label>
                        <input type="text" wire:model="pic" placeholder="Nama PIC / Apoteker" class="rck-input" />
                    </div>
                    <div>
                        <label class="rck-label">Keterangan (Opsional)</label>
                        <input type="text" wire:model="keterangan" placeholder="Catatan racikan / batch..." class="rck-input" />
                    </div>
                </div>
            </div>

            {{-- Card 2: Pilih Barang Racikan (Switch Mode Aturan Resep vs Mode Racikan Manual) --}}
            <div class="rck-card space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-3 pb-3 border-b border-slate-100 dark:border-zinc-800">
                    <div>
                        <h3 class="text-base font-extrabold text-slate-800 dark:text-white">
                            2. Input Barang Racikan & Bahan Racikan
                        </h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400">
                            Pilih <strong>Racikan dengan Aturan</strong> (resep otomatis kelipatan) atau <strong>Racikan Manual</strong> (bebas pilih produk, jumlah, & bahan racikan).
                        </p>
                    </div>

                    {{-- Switch Mode Racikan --}}
                    <div class="inline-flex items-center rounded-xl bg-slate-100 dark:bg-zinc-900 p-1 border border-slate-200 dark:border-zinc-800 gap-1">
                        <button
                            type="button"
                            wire:click="setModeRacik('aturan')"
                            class="inline-flex items-center gap-1.5 rounded-lg px-3.5 py-1.5 text-xs font-extrabold transition cursor-pointer {{ $modeRacik === 'aturan' ? 'bg-blue-600 text-white shadow-sm' : 'text-slate-600 dark:text-slate-300 hover:bg-white/70 dark:hover:bg-zinc-800' }}"
                        >
                            <span>📋</span>
                            <span>Racikan dengan Aturan</span>
                        </button>
                        <button
                            type="button"
                            wire:click="setModeRacik('manual')"
                            class="inline-flex items-center gap-1.5 rounded-lg px-3.5 py-1.5 text-xs font-extrabold transition cursor-pointer {{ $modeRacik === 'manual' ? 'bg-purple-600 text-white shadow-sm' : 'text-slate-600 dark:text-slate-300 hover:bg-white/70 dark:hover:bg-zinc-800' }}"
                        >
                            <span>✍️</span>
                            <span>Racikan Manual (Tanpa Aturan)</span>
                        </button>
                    </div>
                </div>

                @if ($modeRacik === 'aturan')
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="text-xs text-slate-500 dark:text-slate-400">
                            Begitu memilih barang racikan & memasukkan jumlah kelipatan minimal, kebutuhan bahan racikan langsung tampil otomatis.
                        </div>
                        <button
                            type="button"
                            wire:click="setTab('aturan')"
                            class="text-xs font-bold text-blue-600 hover:text-blue-800 dark:text-blue-400 underline cursor-pointer"
                        >
                            + Kelola / Tambah Aturan Resep
                        </button>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-12 gap-4 items-end">
                        <div class="md:col-span-5">
                            <label class="rck-label">Barang yang Akan Diracik <span class="text-red-500">*</span></label>
                            <select wire:model.live="selected_aturan_id" class="rck-input">
                                <option value="">-- Pilih Produk Racikan --</option>
                                @foreach ($this->daftarAturan as $at)
                                    <option value="{{ $at->id }}">
                                        {{ $at->nama_produk }} (Min. {{ $at->minimal_racik }} {{ $at->satuan_hasil }} • {{ $at->bahans->count() }} bahan)
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="md:col-span-3">
                            <label class="rck-label">
                                Jumlah Racik
                                @if ($this->selectedAturan)
                                    <span class="text-blue-600 dark:text-blue-400">(Kelipatan {{ $this->selectedAturan->minimal_racik }} {{ $this->selectedAturan->satuan_hasil }})</span>
                                @endif
                            </label>
                            <input
                                type="number"
                                min="{{ $this->selectedAturan?->minimal_racik ?? 1 }}"
                                step="{{ $this->selectedAturan?->minimal_racik ?? 1 }}"
                                wire:model.live.debounce.350ms="jumlah_racik"
                                placeholder="{{ $this->selectedAturan ? 'Contoh: ' . $this->selectedAturan->minimal_racik . ', ' . ($this->selectedAturan->minimal_racik * 2) : 'Pilih barang dulu' }}"
                                class="rck-input font-bold"
                                @disabled(! $this->selectedAturan)
                            />
                        </div>

                        <div class="md:col-span-2">
                            <label class="rck-label">Expired Hasil</label>
                            <input type="date" wire:model="tanggal_expired_hasil" class="rck-input" />
                        </div>

                        <div class="md:col-span-2">
                            <button
                                type="button"
                                wire:click="tambahProdukKeKeranjang"
                                @disabled(! $this->previewAturan || ! $this->previewAturan['valid_kelipatan'])
                                class="w-full inline-flex items-center justify-center gap-1.5 rounded-xl bg-blue-600 hover:bg-blue-700 disabled:opacity-45 disabled:cursor-not-allowed px-4 py-2.5 text-xs font-extrabold text-white shadow-sm transition"
                            >
                                <x-heroicon-o-plus-circle class="w-4 h-4" />
                                Tambah ke Daftar
                            </button>
                        </div>
                    </div>

                    {{-- Tombol Cepat Kelipatan --}}
                    @if ($this->previewAturan)
                        @php $pv = $this->previewAturan; @endphp
                        <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl bg-slate-50 dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 px-4 py-3">
                            <div class="flex flex-wrap items-center gap-2 text-xs">
                                <span class="font-bold text-slate-600 dark:text-slate-300">Pilih Kelipatan Cepat:</span>
                                @foreach ([1, 2, 3, 4, 5, 10] as $mult)
                                    @php $valQty = $pv['minimal_racik'] * $mult; @endphp
                                    <button
                                        type="button"
                                        wire:click="setKelipatanCepat({{ $mult }})"
                                        class="rounded-lg px-2.5 py-1 font-bold transition border {{ (int) $pv['qty'] === $valQty ? 'bg-blue-600 text-white border-blue-600' : 'bg-white dark:bg-zinc-800 text-slate-700 dark:text-slate-200 border-slate-300 dark:border-zinc-700 hover:bg-blue-50' }}"
                                    >
                                        {{ $mult }}× ({{ $valQty }} {{ $pv['satuan_hasil'] }})
                                    </button>
                                @endforeach
                            </div>
                            <div class="text-xs font-bold text-slate-600 dark:text-slate-300">
                                Aturan Dasar: <span class="text-blue-700 dark:text-blue-400">Minimal {{ $pv['minimal_racik'] }} {{ $pv['satuan_hasil'] }}</span>
                            </div>
                        </div>

                        {{-- Peringatan jika bukan kelipatan --}}
                        @if (! $pv['valid_kelipatan'])
                            <div class="rounded-xl border border-rose-300 bg-rose-50 dark:bg-rose-950/40 dark:border-rose-800 px-4 py-3 flex flex-wrap items-center justify-between gap-3">
                                <div class="text-xs font-semibold text-rose-800 dark:text-rose-200">
                                    ⚠️ Jumlah <strong>{{ $pv['qty'] }} {{ $pv['satuan_hasil'] }}</strong> tidak sesuai aturan! Wajib kelipatan <strong>{{ $pv['minimal_racik'] }} {{ $pv['satuan_hasil'] }}</strong> (contoh: {{ $pv['minimal_racik'] }}, {{ $pv['minimal_racik'] * 2 }}, {{ $pv['minimal_racik'] * 3 }} {{ $pv['satuan_hasil'] }}).
                                </div>
                                <button
                                    type="button"
                                    wire:click="sesuaikanKelipatanTerdekat"
                                    class="rounded-lg bg-rose-600 hover:bg-rose-700 px-3 py-1.5 text-xs font-bold text-white"
                                >
                                    Sesuaikan ke Kelipatan Terdekat
                                </button>
                            </div>
                        @endif

                        {{-- Live Tabel Bahan Racikan yang Harus Disiapkan --}}
                        <div class="overflow-x-auto rounded-xl border border-slate-200 dark:border-zinc-800">
                            <div class="bg-blue-50 dark:bg-blue-950/30 px-4 py-2.5 border-b border-blue-100 dark:border-blue-900 flex flex-wrap items-center justify-between gap-2">
                                <div class="text-xs font-extrabold text-blue-900 dark:text-blue-200">
                                    🧪 Bahan Racikan yang Harus Disiapkan untuk {{ $pv['aturan']->nama_produk }}
                                    @if ($pv['valid_kelipatan'])
                                        — <span class="underline">{{ $pv['qty'] }} {{ $pv['satuan_hasil'] }} ({{ $pv['kelipatan'] }}× Aturan)</span>
                                    @endif
                                </div>
                                @if ($pv['aturan']->catatan)
                                    <span class="text-[11px] font-semibold text-blue-700 dark:text-blue-300">
                                        Catatan: {{ $pv['aturan']->catatan }}
                                    </span>
                                @endif
                            </div>
                            <table class="rck-table">
                                <thead>
                                    <tr>
                                        <th style="width: 45px;">No</th>
                                        <th>Nama Bahan Racikan</th>
                                        <th class="text-center">Aturan Dasar<br>(per {{ $pv['minimal_racik'] }} {{ $pv['satuan_hasil'] }})</th>
                                        <th class="text-center">Kebutuhan Disiapkan</th>
                                        <th>Stok Gudang & Sisa Botol Terbuka</th>
                                        <th class="text-center">Status Stok</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($pv['bahans'] as $i => $bh)
                                        <tr>
                                            <td class="text-center font-semibold">{{ $i + 1 }}</td>
                                            <td>
                                                <div class="font-bold text-slate-800 dark:text-white">{{ $bh['nama_bahan'] }}</div>
                                                @if ($bh['catatan_aturan'])
                                                    <div class="text-[11px] text-amber-700 dark:text-amber-300">{{ $bh['catatan_aturan'] }}</div>
                                                @endif
                                            </td>
                                            <td class="text-center font-semibold text-slate-600 dark:text-slate-300">
                                                {{ $bh['jumlah_per_minimal'] }} {{ $bh['satuan'] }}
                                            </td>
                                            <td class="text-center">
                                                <span class="rck-badge bg-blue-100 text-blue-800 dark:bg-blue-900/50 dark:text-blue-200">
                                                    {{ $bh['total_pakai'] }} {{ $bh['satuan'] }}
                                                </span>
                                            </td>
                                            <td>
                                                @if ($bh['stok_gudang'] !== null)
                                                    <div class="font-semibold text-slate-700 dark:text-slate-200">
                                                        Tersedia: {{ number_format($bh['stok_gudang'], 0, ',', '.') }} {{ $bh['satuan_gudang'] }}
                                                    </div>
                                                    @if ($bh['info_sisa_eceran'])
                                                        <div class="text-[11px] font-semibold text-indigo-600 dark:text-indigo-400">
                                                            💧 {{ $bh['info_sisa_eceran'] }}
                                                        </div>
                                                    @endif
                                                    @if ($bh['simulasi'] && $bh['simulasi']['cukup'] && ! empty($bh['simulasi']['is_eceran']))
                                                        <div class="text-[11px] font-bold text-emerald-700 dark:text-emerald-400 mt-0.5">
                                                            ➜ Setelah racik: {{ $bh['simulasi']['catatan'] }}
                                                        </div>
                                                    @endif
                                                @else
                                                    <span class="text-xs text-slate-400">Belum terhubung master barang</span>
                                                @endif
                                            </td>
                                            <td class="text-center">
                                                @if (! $pv['valid_kelipatan'])
                                                    <span class="rck-badge bg-slate-100 text-slate-500">Menunggu Kelipatan</span>
                                                @elseif ($bh['simulasi'] && ! $bh['simulasi']['cukup'])
                                                    <span class="rck-badge bg-rose-100 text-rose-700">Kurang</span>
                                                @else
                                                    <span class="rck-badge bg-emerald-100 text-emerald-700">Cukup</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                @else
                    {{-- ==================== MODE B: RACIKAN MANUAL (TANPA ATURAN) ==================== --}}
                    <div class="rounded-xl border border-purple-200 dark:border-purple-900/60 bg-purple-50/50 dark:bg-purple-950/20 px-4 py-3 text-xs text-purple-900 dark:text-purple-200">
                        <strong>Mode Racikan Manual (Tanpa Aturan):</strong> Pilih atau ketik nama barang racikan (misal: <code>osi sk</code>) beserta jumlah hasilnya, lalu pilih daftar bahan racikan dan jumlah pemakaiannya secara bebas. Saat disimpan, hasil racikan otomatis menambah stok <strong>Sudah Diracik</strong> &amp; tercatat sebagai jumlah masuk di <strong>Kelola Barang</strong> serta <strong>Stok Gudang Pusat</strong>, sedangkan bahan racikan otomatis terpotong.
                    </div>

                    {{-- Bagian A: Pilih Barang Racikan & Jumlah Hasil (100% bebas race-condition tanpa request live saat mengetik angka) --}}
                    @php $katalogHasilJs = $this->katalogHasilManual; @endphp
                    <div class="grid grid-cols-1 md:grid-cols-12 gap-4 items-start"
                         x-data="{
                             open: false,
                             search: @js($manual_nama_produk),
                             selectedId: @js($manual_barang_id),
                             satuanHasil: @js($manual_satuan_hasil ?: 'pcs'),
                             expiredHasil: @js($manual_tanggal_expired_hasil),
                             items: @js($katalogHasilJs),
                             init() {
                                 this.$watch('$wire.manual_nama_produk', val => {
                                     this.search = val || '';
                                     if (!val) this.selectedId = null;
                                 });
                                 this.$watch('$wire.manual_barang_id', val => { this.selectedId = val || null; });
                                 this.$watch('$wire.manual_satuan_hasil', val => { if (val) this.satuanHasil = val; });
                                 this.$watch('$wire.manual_tanggal_expired_hasil', val => { if (val) this.expiredHasil = val; });
                             },
                             get selectedMaster() {
                                 if (!this.selectedId) return null;
                                 return this.items.find(x => Number(x.id) === Number(this.selectedId)) || null;
                             },
                             get filtered() {
                                 const q = (this.search || '').trim().toLowerCase();
                                 if (!q) return this.items;
                                 return this.items.filter(it =>
                                     it.nama_barang.toLowerCase().includes(q) ||
                                     it.no.toLowerCase().includes(q) ||
                                     it.kategori.toLowerCase().includes(q)
                                 );
                             },
                             onType(val) {
                                 this.search = val;
                                 this.open = true;
                                 const clean = (val || '').trim().toLowerCase();
                                 const exact = clean ? this.items.find(x => x.nama_barang.toLowerCase() === clean) : null;
                                 this.selectedId = exact ? exact.id : null;
                                 $wire.$set('manual_nama_produk', val, false);
                                 $wire.$set('manual_barang_id', exact ? exact.id : null, false);
                                 if (exact) {
                                     this.satuanHasil = exact.satuan_opt || 'pcs';
                                     $wire.$set('manual_satuan_hasil', this.satuanHasil, false);
                                     if (exact.expired_default) {
                                         this.expiredHasil = exact.expired_default;
                                         $wire.$set('manual_tanggal_expired_hasil', this.expiredHasil, false);
                                     }
                                 }
                             },
                             choose(it) {
                                 this.search = it.nama_barang;
                                 this.selectedId = it.id;
                                 this.satuanHasil = it.satuan_opt || 'pcs';
                                 this.expiredHasil = it.expired_default || this.expiredHasil;
                                 this.open = false;
                                 $wire.$set('manual_barang_id', it.id, false);
                                 $wire.$set('manual_nama_produk', it.nama_barang, false);
                                 $wire.$set('manual_satuan_hasil', this.satuanHasil, false);
                                 $wire.$set('manual_tanggal_expired_hasil', this.expiredHasil, false);
                             }
                         }">
                        {{-- Searchable Combobox Barang Racikan --}}
                        <div class="md:col-span-5" @click.outside="open = false">
                            <label class="rck-label">Pilih / Ketik Barang Racikan <span class="text-red-500">*</span></label>
                            <div class="relative">
                                <input
                                    type="text"
                                    x-model="search"
                                    @focus="open = true"
                                    @input="onType($event.target.value)"
                                    @keydown.escape.window="open = false"
                                    placeholder="Cari / ketik barang racikan (contoh: osi sk)..."
                                    autocomplete="off"
                                    class="rck-input !pr-9 font-semibold"
                                />
                                <button type="button"
                                        @click="open = !open"
                                        class="absolute inset-y-0 right-0 flex items-center pr-3 text-slate-400 hover:text-slate-600">
                                    <x-filament::icon icon="heroicon-m-chevron-up-down" class="w-4 h-4" />
                                </button>

                                <div x-show="open"
                                     x-transition
                                     style="display: none;"
                                     class="absolute z-50 mt-1 w-full max-h-64 overflow-y-auto rounded-xl bg-white dark:bg-zinc-900 shadow-2xl border border-slate-200 dark:border-zinc-700 py-1 text-xs">
                                    <template x-for="it in filtered" :key="it.id">
                                        <button type="button"
                                                @mousedown.prevent="choose(it)"
                                                class="w-full text-left px-3.5 py-2 hover:bg-purple-50 dark:hover:bg-zinc-800 flex items-center justify-between gap-2 border-b border-slate-100 dark:border-zinc-800 last:border-0">
                                            <div class="min-w-0">
                                                <div class="font-bold text-slate-900 dark:text-white truncate" x-text="it.nama_barang"></div>
                                                <div class="flex flex-wrap items-center gap-1 mt-0.5">
                                                    <span class="text-[10px] font-bold px-1.5 py-0.5 rounded bg-slate-100 dark:bg-zinc-800 text-slate-600 dark:text-slate-300" x-text="it.kategori"></span>
                                                    <span class="text-[10px] font-bold px-1.5 py-0.5 rounded border"
                                                          :class="{
                                                              'bg-emerald-50 text-emerald-700 border-emerald-200': it.status_racikan === 'Sudah Diracik',
                                                              'bg-amber-50 text-amber-700 border-amber-200': it.status_racikan === 'Belum Diracik',
                                                              'bg-slate-50 text-slate-600 border-slate-200': it.status_racikan !== 'Sudah Diracik' && it.status_racikan !== 'Belum Diracik'
                                                          }"
                                                          x-text="it.status_racikan"></span>
                                                </div>
                                            </div>
                                            <span class="text-[11px] font-extrabold px-2 py-0.5 rounded bg-purple-50 dark:bg-purple-950/50 text-purple-700 dark:text-purple-300 shrink-0"
                                                  x-text="'Stok: ' + it.jumlah + ' ' + it.satuan"></span>
                                        </button>
                                    </template>
                                    <div x-show="filtered.length === 0" class="px-3.5 py-2.5 text-slate-500 text-center">
                                        Nama belum ada di master — akan otomatis dibuatkan stok baru (<strong>Sudah Diracik</strong>) saat disimpan.
                                    </div>
                                </div>
                            </div>
                            <template x-if="selectedMaster">
                                <div class="text-[11px] text-emerald-700 dark:text-emerald-400 font-semibold mt-1">
                                    ✓ Terhubung ke Kelola Barang (Stok saat ini: <strong x-text="selectedMaster.jumlah + ' ' + selectedMaster.satuan"></strong>) — akan bertambah sesuai jumlah racik.
                                </div>
                            </template>
                            <template x-if="!selectedMaster && (search || '').trim() !== ''">
                                <div class="text-[11px] text-purple-700 dark:text-purple-300 font-semibold mt-1">
                                    ✦ Produk racikan baru "<strong x-text="(search || '').trim()"></strong>" akan dibuat di Kelola Barang &amp; Stok Gudang Pusat.
                                </div>
                            </template>
                        </div>

                        <div class="md:col-span-2">
                            <label class="rck-label">Jumlah Racik <span class="text-red-500">*</span></label>
                            <input
                                type="number"
                                min="1"
                                step="1"
                                wire:model="manual_jumlah_racik"
                                placeholder="Contoh: 100"
                                class="rck-input font-bold"
                            />
                        </div>

                        <div class="md:col-span-2">
                            <label class="rck-label">Satuan Hasil <span class="text-red-500">*</span></label>
                            <select x-model="satuanHasil"
                                    @change="$wire.$set('manual_satuan_hasil', $event.target.value, false)"
                                    class="rck-input font-semibold">
                                @foreach ($this->satuanOptions as $val => $lbl)
                                    <option value="{{ $val }}">{{ $lbl }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="md:col-span-3">
                            <label class="rck-label">Expired Hasil</label>
                            <input type="date"
                                   x-model="expiredHasil"
                                   @change="$wire.$set('manual_tanggal_expired_hasil', $event.target.value, false)"
                                   class="rck-input" />
                        </div>
                    </div>

                    {{-- Bagian B: Daftar Bahan Racikan Manual --}}
                    @php
                        $katalogBahanJs = $this->katalogBahanManual;
                    @endphp
                    <div class="rounded-xl border border-slate-200 dark:border-zinc-800 bg-slate-50/70 dark:bg-zinc-950/40 p-4 space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <div class="text-xs font-extrabold text-slate-800 dark:text-white">
                                    🧪 Bahan Racikan yang Digunakan (Input Manual)
                                </div>
                                <div class="text-[11px] text-slate-500 dark:text-slate-400">
                                    Daftar menampilkan <strong>Bahan Racik</strong> di paling atas, diikuti seluruh barang di Kelola Barang Gudang Pusat.
                                </div>
                            </div>
                            <button
                                type="button"
                                wire:click="tambahBarisBahanManual"
                                class="inline-flex items-center gap-1 rounded-lg bg-purple-600 hover:bg-purple-700 px-3 py-1.5 text-xs font-extrabold text-white shadow-xs transition cursor-pointer"
                            >
                                <x-heroicon-o-plus class="w-3.5 h-3.5" />
                                Tambah Bahan Racikan
                            </button>
                        </div>

                        <div class="space-y-2.5">
                            @foreach ($manualBahans as $bIdx => $mRow)
                                <div class="grid grid-cols-1 md:grid-cols-12 gap-3 items-start rounded-xl bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 p-3"
                                     wire:key="manual-bahan-{{ $mRow['uid'] ?? $bIdx }}"
                                     x-data="{
                                         open: false,
                                         search: @js($mRow['nama_bahan'] ?? ''),
                                         selectedId: @js($mRow['bahan_barang_id'] ?? null),
                                         qtyPakai: @js($mRow['jumlah_pakai'] ?? ''),
                                         satuanPakai: @js($mRow['satuan'] ?? 'pcs'),
                                         items: @js($katalogBahanJs),
                                         get selectedBahan() {
                                             if (!this.selectedId) return null;
                                             return this.items.find(x => Number(x.id) === Number(this.selectedId)) || null;
                                         },
                                         get filtered() {
                                             const q = (this.search || '').trim().toLowerCase();
                                             if (!q) return this.items;
                                             return this.items.filter(it =>
                                                 it.nama_barang.toLowerCase().includes(q) ||
                                                 it.no.toLowerCase().includes(q) ||
                                                 it.kategori.toLowerCase().includes(q) ||
                                                 it.status_racikan.toLowerCase().includes(q)
                                             );
                                         },
                                         get isCukup() {
                                             const b = this.selectedBahan;
                                             const q = parseInt(this.qtyPakai, 10) || 0;
                                             if (!b || q <= 0) return null;
                                             if (b.isi_per_kemasan > 0 && b.satuan_eceran && (this.satuanPakai || '').toLowerCase() === b.satuan_eceran.toLowerCase()) {
                                                 const totalEcerTersedia = (b.jumlah * b.isi_per_kemasan) + (b.sisa_eceran || 0);
                                                 return totalEcerTersedia >= q;
                                             }
                                             return b.jumlah >= q;
                                         },
                                         choose(it) {
                                             this.search = it.nama_barang;
                                             this.selectedId = it.id;
                                             this.satuanPakai = it.satuan_opt || 'pcs';
                                             if (this.qtyPakai === '' || (parseInt(this.qtyPakai, 10) || 0) <= 0) {
                                                 this.qtyPakai = '1';
                                                 if (this.$refs.qtyBahanInput) {
                                                     this.$refs.qtyBahanInput.value = '1';
                                                 }
                                             }
                                             this.open = false;
                                             $wire.$set('manualBahans.{{ $bIdx }}.bahan_barang_id', it.id, false);
                                             $wire.$set('manualBahans.{{ $bIdx }}.nama_bahan', it.nama_barang, false);
                                             $wire.$set('manualBahans.{{ $bIdx }}.satuan', this.satuanPakai, false);
                                             $wire.$set('manualBahans.{{ $bIdx }}.jumlah_pakai', this.qtyPakai, false);
                                         }
                                     }">
                                    {{-- Pilih Barang Bahan Racikan (Searchable Combobox) --}}
                                    <div class="md:col-span-5" @click.outside="open = false">
                                        <label class="text-[11px] font-bold text-slate-600 dark:text-slate-300 block mb-1">
                                            Pilih Barang Bahan Racikan #{{ $bIdx + 1 }} <span class="text-red-500">*</span>
                                        </label>
                                        <div class="relative">
                                            <input
                                                type="text"
                                                x-model="search"
                                                @focus="open = true"
                                                @input="open = true; if ((search || '').trim() === '') { selectedId = null; $wire.$set('manualBahans.{{ $bIdx }}.bahan_barang_id', null, false); $wire.$set('manualBahans.{{ $bIdx }}.nama_bahan', '', false); }"
                                                @keydown.escape.window="open = false"
                                                placeholder="-- Cari / pilih barang bahan racikan --"
                                                autocomplete="off"
                                                class="rck-input !py-2 !text-xs !pr-8 font-semibold"
                                            />
                                            <button type="button"
                                                    @click="open = !open"
                                                    class="absolute inset-y-0 right-0 flex items-center pr-2.5 text-slate-400 hover:text-slate-600">
                                                <x-filament::icon icon="heroicon-m-chevron-up-down" class="w-4 h-4" />
                                            </button>

                                            <div x-show="open"
                                                 x-transition
                                                 style="display: none;"
                                                 class="absolute z-50 mt-1 w-full max-h-60 overflow-y-auto rounded-xl bg-white dark:bg-zinc-900 shadow-2xl border border-slate-200 dark:border-zinc-700 py-1 text-xs">
                                                <template x-for="it in filtered" :key="it.id">
                                                    <button type="button"
                                                            @mousedown.prevent="choose(it)"
                                                            class="w-full text-left px-3 py-2 hover:bg-purple-50 dark:hover:bg-zinc-800 flex items-center justify-between gap-2 border-b border-slate-100 dark:border-zinc-800 last:border-0">
                                                        <div class="min-w-0">
                                                            <div class="font-bold text-slate-900 dark:text-white truncate" x-text="it.nama_barang"></div>
                                                            <div class="flex flex-wrap items-center gap-1 mt-0.5">
                                                                <span class="text-[10px] font-bold px-1.5 py-0.5 rounded border"
                                                                      :class="{
                                                                          'bg-purple-50 text-purple-700 border-purple-200': it.status_racikan === 'Bahan Racik',
                                                                          'bg-emerald-50 text-emerald-700 border-emerald-200': it.status_racikan === 'Sudah Diracik',
                                                                          'bg-amber-50 text-amber-700 border-amber-200': it.status_racikan === 'Belum Diracik',
                                                                          'bg-slate-50 text-slate-600 border-slate-200': it.status_racikan === 'Non Racikan'
                                                                      }"
                                                                      x-text="it.status_racikan"></span>
                                                                <span class="text-[10px] text-slate-500" x-text="it.kategori"></span>
                                                            </div>
                                                        </div>
                                                        <span class="text-[11px] font-extrabold px-2 py-0.5 rounded bg-slate-100 dark:bg-zinc-800 text-slate-700 dark:text-slate-200 shrink-0"
                                                              x-text="'Stok: ' + it.jumlah + ' ' + it.satuan"></span>
                                                    </button>
                                                </template>
                                                <div x-show="filtered.length === 0" class="px-3 py-2 text-slate-400 text-center">
                                                    Barang bahan tidak ditemukan.
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    {{-- Jumlah Bahan (Deferred wire:model bebas digit-eating) --}}
                                    <div class="md:col-span-2">
                                        <label class="text-[11px] font-bold text-slate-600 dark:text-slate-300 block mb-1">
                                            Jumlah <span class="text-red-500">*</span>
                                        </label>
                                        <input
                                            type="number"
                                            min="1"
                                            step="1"
                                            x-ref="qtyBahanInput"
                                            wire:model="manualBahans.{{ $bIdx }}.jumlah_pakai"
                                            x-on:input="qtyPakai = $event.target.value"
                                            placeholder="Jumlah..."
                                            class="rck-input !py-2 !text-xs font-bold"
                                        />
                                    </div>

                                    {{-- Satuan Bahan --}}
                                    <div class="md:col-span-2">
                                        <label class="text-[11px] font-bold text-slate-600 dark:text-slate-300 block mb-1">
                                            Satuan <span class="text-red-500">*</span>
                                        </label>
                                        <select x-model="satuanPakai"
                                                @change="$wire.$set('manualBahans.{{ $bIdx }}.satuan', $event.target.value, false)"
                                                class="rck-input !py-2 !text-xs font-semibold">
                                            @foreach ($this->satuanOptions as $val => $lbl)
                                                <option value="{{ $val }}">{{ $lbl }}</option>
                                            @endforeach
                                        </select>
                                    </div>

                                    {{-- Info Stok Gudang Instant Alpine & Tombol Hapus Baris --}}
                                    <div class="md:col-span-3 flex items-center justify-between gap-2 pt-0 md:pt-5">
                                        <div class="text-xs min-w-0">
                                            <template x-if="selectedBahan">
                                                <div>
                                                    <div class="font-bold text-slate-700 dark:text-slate-200"
                                                         x-text="'Stok: ' + Number(selectedBahan.jumlah).toLocaleString('id-ID') + ' ' + selectedBahan.satuan">
                                                    </div>
                                                    <template x-if="selectedBahan.info_sisa_eceran">
                                                        <div class="text-[10px] text-indigo-600 font-semibold" x-text="'💧 ' + selectedBahan.info_sisa_eceran"></div>
                                                    </template>
                                                    <template x-if="isCukup === true">
                                                        <span class="rck-badge bg-emerald-100 text-emerald-700 mt-0.5">Cukup ✓</span>
                                                    </template>
                                                    <template x-if="isCukup === false">
                                                        <span class="rck-badge bg-rose-100 text-rose-700 mt-0.5">Stok Kurang</span>
                                                    </template>
                                                </div>
                                            </template>
                                            <template x-if="!selectedBahan">
                                                <span class="text-[11px] text-slate-400">Pilih bahan dulu</span>
                                            </template>
                                        </div>

                                        <button
                                            type="button"
                                            wire:click="hapusBarisBahanManual({{ $bIdx }})"
                                            class="rounded-lg bg-rose-50 hover:bg-rose-100 border border-rose-200 px-2.5 py-1.5 text-xs font-bold text-rose-700 shrink-0 cursor-pointer"
                                            title="Hapus baris bahan"
                                        >
                                            ✕
                                        </button>
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        <div class="flex items-center justify-end pt-2">
                            <button
                                type="button"
                                wire:click="tambahProdukManualKeKeranjang"
                                class="inline-flex items-center gap-2 rounded-xl bg-purple-600 hover:bg-purple-700 px-5 py-2.5 text-xs font-extrabold text-white shadow-sm transition cursor-pointer"
                            >
                                <x-heroicon-o-plus-circle class="w-4 h-4" />
                                Tambah Racikan Manual ke Daftar
                            </button>
                        </div>
                    </div>
                @endif
            </div>

            {{-- Card 3: Daftar Keranjang Multi-Produk & Rekap Total Bahan --}}
            <div class="rck-card space-y-5">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h3 class="text-base font-extrabold text-slate-800 dark:text-white">
                            3. Daftar Produk dalam Transaksi Racikan Ini ({{ count($keranjangProduk) }} Produk)
                        </h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400">
                            Anda dapat menambahkan beberapa produk racikan sekaligus sebelum menyimpan & mencetak Surat Barang Keluar Bahan Racikan.
                        </p>
                    </div>
                    @if (count($keranjangProduk) > 0)
                        <div class="text-xs font-extrabold text-blue-700 dark:text-blue-300 bg-blue-50 dark:bg-blue-950/40 px-3 py-1.5 rounded-lg border border-blue-200 dark:border-blue-800">
                            Total Hasil Racikan: {{ number_format(collect($keranjangProduk)->sum('jumlah_racik'), 0, ',', '.') }} item (Status: Sudah Diracik)
                        </div>
                    @endif
                </div>

                @if (empty($keranjangProduk))
                    <div class="rounded-xl border-2 border-dashed border-slate-200 dark:border-zinc-800 py-8 text-center text-sm text-slate-400">
                        Belum ada produk racikan ditambahkan. Pilih barang racikan di atas, masukkan jumlah kelipatan, lalu klik <strong>Tambah ke Daftar</strong>.
                    </div>
                @else
                    {{-- Tabel Produk di Keranjang --}}
                    <div class="overflow-x-auto rounded-xl border border-slate-200 dark:border-zinc-800">
                        <table class="rck-table">
                            <thead>
                                <tr>
                                    <th style="width: 45px;">No</th>
                                    <th>Produk Racikan</th>
                                    <th class="text-center">Jumlah Racik</th>
                                    <th>Rincian Bahan Racikan</th>
                                    <th class="text-center" style="width: 90px;">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($keranjangProduk as $idx => $item)
                                    <tr>
                                        <td class="text-center font-bold">{{ $idx + 1 }}</td>
                                        <td>
                                            <div class="flex flex-wrap items-center gap-1.5">
                                                <span class="font-extrabold text-slate-900 dark:text-white">{{ $item['nama_produk'] }}</span>
                                                @if (! empty($item['is_manual']) || empty($item['aturan_racikan_id']))
                                                    <span class="rck-badge bg-purple-100 text-purple-800">Manual (Tanpa Aturan)</span>
                                                @endif
                                            </div>
                                            <div class="text-[11px] text-slate-500">
                                                @if (! empty($item['is_manual']) || empty($item['aturan_racikan_id']))
                                                    Input Manual
                                                @else
                                                    Aturan min. {{ $item['minimal_racik'] }} {{ $item['satuan_hasil'] }} ({{ $item['kelipatan'] }}×)
                                                @endif
                                                @if (! empty($item['tanggal_expired_hasil']))
                                                    • Exp: {{ \Carbon\Carbon::parse($item['tanggal_expired_hasil'])->format('d/m/Y') }}
                                                @endif
                                            </div>
                                        </td>
                                        <td class="text-center">
                                            <span class="rck-badge bg-emerald-100 text-emerald-800">
                                                +{{ $item['jumlah_racik'] }} {{ $item['satuan_hasil'] }}
                                            </span>
                                            <div class="text-[10px] text-emerald-700 font-semibold mt-1">Sudah Diracik</div>
                                        </td>
                                        <td>
                                            <div class="flex flex-wrap gap-1.5">
                                                @foreach ($item['bahans'] as $bh)
                                                    <span class="rck-badge bg-slate-100 dark:bg-zinc-800 text-slate-800 dark:text-slate-200 border border-slate-200 dark:border-zinc-700">
                                                        {{ $bh['nama_bahan'] }}: <strong>{{ $bh['jumlah_pakai'] }} {{ $bh['satuan'] }}</strong>
                                                    </span>
                                                @endforeach
                                            </div>
                                        </td>
                                        <td class="text-center">
                                            <button
                                                type="button"
                                                wire:click="hapusProdukDariKeranjang({{ $idx }})"
                                                class="rounded-lg border border-rose-200 bg-rose-50 hover:bg-rose-100 px-2.5 py-1 text-xs font-bold text-rose-700"
                                            >
                                                Hapus
                                            </button>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    {{-- Rekap Total Bahan Gabungan yang Harus Disiapkan --}}
                    @php $rekap = $this->ringkasanBahanKeranjang; @endphp
                    <div class="overflow-x-auto rounded-xl border {{ $rekap['semua_cukup'] ? 'border-indigo-200 dark:border-indigo-900' : 'border-rose-300 dark:border-rose-800' }}">
                        <div class="{{ $rekap['semua_cukup'] ? 'bg-indigo-50 dark:bg-indigo-950/30' : 'bg-rose-50 dark:bg-rose-950/30' }} px-4 py-2.5 border-b border-indigo-100 dark:border-zinc-800 flex flex-wrap items-center justify-between gap-2">
                            <div class="text-xs font-extrabold {{ $rekap['semua_cukup'] ? 'text-indigo-900 dark:text-indigo-200' : 'text-rose-900 dark:text-rose-200' }}">
                                📦 Rekap Total Bahan Racikan yang Harus Disiapkan & Dipotong dari Stok Gudang
                            </div>
                            @if (! $rekap['semua_cukup'])
                                <span class="text-xs font-bold text-rose-700">⚠️ Ada bahan yang stoknya tidak mencukupi!</span>
                            @endif
                        </div>
                        <table class="rck-table">
                            <thead>
                                <tr>
                                    <th style="width: 45px;">No</th>
                                    <th>Nama Bahan</th>
                                    <th class="text-center">Total Kebutuhan</th>
                                    <th>Stok Saat Ini</th>
                                    <th>Keterangan Pengurangan Stok / Sisa Botol Terbuka</th>
                                    <th class="text-center">Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($rekap['items'] as $rIdx => $rb)
                                    <tr>
                                        <td class="text-center font-semibold">{{ $rIdx + 1 }}</td>
                                        <td class="font-bold">{{ $rb['nama_bahan'] }}</td>
                                        <td class="text-center">
                                            <span class="rck-badge bg-indigo-100 text-indigo-800">
                                                {{ $rb['total_pakai'] }} {{ $rb['satuan'] }}
                                            </span>
                                        </td>
                                        <td>
                                            @if ($rb['stok_awal'] !== null)
                                                <div>{{ number_format($rb['stok_awal'], 0, ',', '.') }} {{ $rb['satuan_gudang'] }}</div>
                                                @if (! empty($rb['is_eceran']) && $rb['isi_per_kemasan'] && $rb['sisa_eceran_awal'] > 0)
                                                    <div class="text-[11px] text-indigo-600 font-semibold">
                                                        Sisa terbuka: {{ $rb['sisa_eceran_awal'] }}/{{ $rb['isi_per_kemasan'] }} {{ $rb['satuan_eceran'] }}
                                                    </div>
                                                @endif
                                            @else
                                                <span class="text-xs text-slate-400">-</span>
                                            @endif
                                        </td>
                                        <td>
                                            @if (! $rb['cukup'])
                                                <div class="text-xs font-bold text-rose-700">{{ $rb['error'] }}</div>
                                            @elseif ($rb['sisa_eceran_akhir'] !== null)
                                                <div class="text-xs font-bold text-emerald-700 dark:text-emerald-400">
                                                    Botol dibuka: {{ $rb['stok_utuh_dikurangi'] }} {{ $rb['satuan_gudang'] }} •
                                                    Sisa botol terbuka: <strong>{{ $rb['sisa_eceran_akhir'] }}/{{ $rb['isi_per_kemasan'] }} {{ $rb['satuan_eceran'] }}</strong>
                                                </div>
                                            @else
                                                <div class="text-xs text-slate-600 dark:text-slate-300">
                                                    Kurangi stok gudang: <strong>-{{ $rb['stok_utuh_dikurangi'] }} {{ $rb['satuan_gudang'] }}</strong>
                                                </div>
                                            @endif
                                        </td>
                                        <td class="text-center">
                                            @if ($rb['cukup'])
                                                <span class="rck-badge bg-emerald-100 text-emerald-700">Siap</span>
                                            @else
                                                <span class="rck-badge bg-rose-100 text-rose-700">Kurang</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    {{-- Tombol Simpan Transaksi --}}
                    <div class="flex flex-wrap items-center justify-end gap-3 pt-2">
                        <button
                            type="button"
                            wire:click="prosesSimpanRacikan"
                            wire:loading.attr="disabled"
                            @disabled(! $rekap['semua_cukup'])
                            class="inline-flex items-center gap-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 disabled:opacity-45 disabled:cursor-not-allowed px-6 py-3 text-sm font-extrabold text-white shadow-md transition"
                        >
                            <x-heroicon-o-check-circle class="w-5 h-5" />
                            <span wire:loading.remove wire:target="prosesSimpanRacikan">Simpan Proses Racikan & Buat Surat Bahan Keluar</span>
                            <span wire:loading wire:target="prosesSimpanRacikan">Menyimpan...</span>
                        </button>
                    </div>
                @endif
            </div>
        @endif

        {{-- ==================== TAB 2: MASTER ATURAN / RESEP RACIKAN ==================== --}}
        @if ($activeTab === 'aturan')
            <div class="rck-card space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h3 class="text-base font-extrabold text-slate-800 dark:text-white">
                            Master Aturan / Resep Racikan Produk HSK
                        </h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400">
                            Aturan minimal racik & takaran bahan otomatis dipakai saat membuat transaksi racikan. Satuan tersedia: <code>pot</code>, <code>botol</code>, <code>caps</code>, <code>tube</code>, <code>gram</code>, <code>tetes</code>.
                        </p>
                    </div>
                    <div class="flex items-center gap-2">
                        <input
                            type="text"
                            wire:model.live.debounce.300ms="searchAturan"
                            placeholder="Cari produk atau bahan..."
                            class="rck-input !w-60"
                        />
                        <button
                            type="button"
                            wire:click="bukaModalTambahAturan"
                            class="inline-flex items-center gap-1.5 rounded-xl bg-blue-600 hover:bg-blue-700 px-4 py-2.5 text-xs font-extrabold text-white shadow-sm whitespace-nowrap"
                        >
                            <x-heroicon-o-plus class="w-4 h-4" />
                            Tambah Aturan Baru
                        </button>
                    </div>
                </div>

                <div class="overflow-x-auto rounded-xl border border-slate-200 dark:border-zinc-800">
                    <table class="rck-table">
                        <thead>
                            <tr>
                                <th style="width: 45px;">No</th>
                                <th>Nama Produk Racikan</th>
                                <th class="text-center" style="width: 140px;">Minimal Racik</th>
                                <th>Aturan Bahan Racikan (per Minimal)</th>
                                <th class="text-center" style="width: 140px;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($this->daftarAturanFiltered as $idx => $at)
                                <tr>
                                    <td class="text-center font-semibold">{{ $idx + 1 }}</td>
                                    <td>
                                        <div class="font-extrabold text-slate-900 dark:text-white">{{ $at->nama_produk }}</div>
                                        @if ($at->barang)
                                            <div class="text-[11px] text-slate-500">
                                                Stok saat ini: <strong>{{ number_format($at->barang->jumlah, 0, ',', '.') }}</strong> ({{ $at->barang->status_racikan }})
                                            </div>
                                        @endif
                                        @if ($at->catatan)
                                            <div class="text-[11px] text-amber-700 dark:text-amber-300">{{ $at->catatan }}</div>
                                        @endif
                                    </td>
                                    <td class="text-center">
                                        <span class="rck-badge bg-blue-100 text-blue-800">
                                            {{ $at->minimal_racik }} {{ $at->satuan_hasil }}
                                        </span>
                                    </td>
                                    <td>
                                        <div class="flex flex-wrap gap-1.5">
                                            @foreach ($at->bahans as $bh)
                                                <span class="rck-badge bg-slate-100 dark:bg-zinc-800 text-slate-800 dark:text-slate-200 border border-slate-200 dark:border-zinc-700">
                                                    {{ $bh->nama_bahan }}: <strong>{{ $bh->jumlah_per_minimal }} {{ $bh->satuan }}</strong>
                                                    @if ($bh->bahanBarang && $bh->bahanBarang->isSatuanEceran($bh->satuan) && $bh->bahanBarang->info_sisa_eceran)
                                                        <span class="text-indigo-600 font-semibold">({{ $bh->bahanBarang->info_sisa_eceran }})</span>
                                                    @endif
                                                </span>
                                            @endforeach
                                        </div>
                                    </td>
                                    <td class="text-center">
                                        <div class="inline-flex items-center gap-1.5">
                                            <button
                                                type="button"
                                                wire:click="bukaModalEditAturan({{ $at->id }})"
                                                class="rounded-lg border border-blue-200 bg-blue-50 hover:bg-blue-100 px-2.5 py-1 text-xs font-bold text-blue-700"
                                            >
                                                Edit
                                            </button>
                                            <button
                                                type="button"
                                                wire:click="hapusAturanRacikan({{ $at->id }})"
                                                wire:confirm="Hapus aturan racikan '{{ $at->nama_produk }}'?"
                                                class="rounded-lg border border-rose-200 bg-rose-50 hover:bg-rose-100 px-2.5 py-1 text-xs font-bold text-rose-700"
                                            >
                                                Hapus
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="text-center py-8 text-slate-400">
                                        Tidak ada aturan racikan ditemukan.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        @endif

        {{-- ==================== TAB 3: RIWAYAT & SURAT BAHAN KELUAR ==================== --}}
        @if ($activeTab === 'riwayat')
            <div class="rck-card space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h3 class="text-base font-extrabold text-slate-800 dark:text-white">
                            Riwayat Proses Racikan & Cetak Surat Barang Keluar Bahan Racikan
                        </h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400">
                            Setiap transaksi dapat dicetak menjadi Surat Barang Keluar Bahan Racikan (PDF) lengkap dengan catatan sisa botol terbuka.
                        </p>
                    </div>
                    <input
                        type="text"
                        wire:model.live.debounce.300ms="searchRiwayat"
                        placeholder="Cari kode, produk, bahan, PIC..."
                        class="rck-input !w-64"
                    />
                </div>

                <div class="overflow-x-auto rounded-xl border border-slate-200 dark:border-zinc-800">
                    <table class="rck-table">
                        <thead>
                            <tr>
                                <th style="width: 145px;">Kode & Tanggal</th>
                                <th>Produk yang Diracik (Hasil)</th>
                                <th>Bahan Racikan Keluar & Sisa Botol</th>
                                <th style="width: 110px;">PIC</th>
                                <th class="text-center" style="width: 195px;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($this->riwayatRacikans as $rck)
                                <tr>
                                    <td>
                                        <div class="font-mono font-extrabold text-blue-700 dark:text-blue-400 text-xs">{{ $rck->kode_racik }}</div>
                                        <div class="text-xs text-slate-500">{{ $rck->tanggal_racik?->format('d/m/Y') }}</div>
                                        @if ($rck->keterangan)
                                            <div class="text-[11px] text-slate-400 mt-0.5">{{ $rck->keterangan }}</div>
                                        @endif
                                    </td>
                                    <td>
                                        @if ($rck->items->isNotEmpty())
                                            <div class="space-y-1">
                                                @foreach ($rck->items as $it)
                                                    <div class="text-xs">
                                                        <span class="font-bold text-slate-800 dark:text-white">{{ $it->nama_barang }}</span>
                                                        <span class="rck-badge bg-emerald-100 text-emerald-800 ml-1">
                                                            +{{ $it->jumlah_racik }} {{ $it->satuan_hasil }}
                                                        </span>
                                                        @if ($it->aturan_racikan_id)
                                                            <span class="text-[11px] text-slate-400">({{ $it->kelipatan }}×)</span>
                                                        @else
                                                            <span class="rck-badge bg-purple-100 text-purple-800 ml-1">Manual</span>
                                                        @endif
                                                    </div>
                                                @endforeach
                                            </div>
                                        @else
                                            <div class="text-xs font-bold">{{ $rck->nama_barang }} ({{ $rck->jumlah_racik }})</div>
                                        @endif
                                    </td>
                                    <td>
                                        <div class="space-y-1">
                                            @foreach ($rck->rekap_bahan as $rb)
                                                <div class="text-xs">
                                                    <span class="font-semibold">{{ $rb->nama_bahan }}</span>:
                                                    <strong class="text-indigo-700 dark:text-indigo-300">{{ $rb->total_pakai }} {{ $rb->satuan }}</strong>
                                                    @if (! empty($rb->catatan_list))
                                                        <div class="text-[11px] text-emerald-700 dark:text-emerald-400">
                                                            {{ implode(' | ', $rb->catatan_list) }}
                                                        </div>
                                                    @endif
                                                </div>
                                            @endforeach
                                        </div>
                                    </td>
                                    <td class="text-xs font-semibold">{{ $rck->pic ?: '-' }}</td>
                                    <td class="text-center">
                                        <div class="inline-flex flex-wrap items-center justify-center gap-1.5">
                                            <a
                                                href="{{ route('kelola-racikan.pdf', ['record' => $rck->id]) }}"
                                                target="_blank"
                                                class="inline-flex items-center gap-1 rounded-lg bg-emerald-600 hover:bg-emerald-700 px-2.5 py-1.5 text-xs font-bold text-white"
                                            >
                                                <x-heroicon-o-printer class="w-3.5 h-3.5" />
                                                Cetak PDF
                                            </a>
                                            <button
                                                type="button"
                                                wire:click="hapusRiwayatRacikan({{ $rck->id }})"
                                                wire:confirm="Batalkan transaksi {{ $rck->kode_racik }}? Stok bahan (termasuk sisa botol terbuka) & stok barang jadi akan dikembalikan seperti semula."
                                                class="rounded-lg border border-rose-200 bg-rose-50 hover:bg-rose-100 px-2.5 py-1.5 text-xs font-bold text-rose-700"
                                            >
                                                Batalkan
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="text-center py-8 text-slate-400">
                                        Belum ada riwayat transaksi racikan.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    </div>

    {{-- ==================== MODAL TAMBAH / EDIT ATURAN RACIKAN ==================== --}}
    @if ($showAturanModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 backdrop-blur-xs p-4 overflow-y-auto">
            <div class="w-full max-w-3xl rounded-2xl bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 shadow-2xl overflow-hidden my-auto">
                <div class="flex items-center justify-between px-6 py-4 border-b border-slate-200 dark:border-zinc-800 bg-slate-50 dark:bg-zinc-950">
                    <h3 class="text-base font-extrabold text-slate-900 dark:text-white">
                        {{ $editingAturanId ? 'Edit Aturan Racikan' : 'Tambah Aturan Racikan Baru' }}
                    </h3>
                    <button type="button" wire:click="tutupModalAturan" class="text-slate-400 hover:text-slate-700 font-bold text-lg">✕</button>
                </div>

                <div class="p-6 space-y-5 max-h-[75vh] overflow-y-auto">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="rck-label">Hubungkan ke Master Barang (Kelola Barang)</label>
                            <select wire:model.live="aturanBarangId" class="rck-input">
                                <option value="">-- Otomatis buat di Kelola Barang jika baru --</option>
                                @foreach ($this->daftarMasterBarang as $mb)
                                    <option value="{{ $mb->id }}">{{ $mb->nama_barang }} ({{ $mb->kategori }} • Stok: {{ $mb->jumlah }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="rck-label">Nama Produk Racikan <span class="text-red-500">*</span></label>
                            <input type="text" wire:model="aturanNamaProduk" placeholder="Contoh: HSK Secret LG-1 Night Cream" class="rck-input" />
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div>
                            <label class="rck-label">Minimal Racik (Kelipatan) <span class="text-red-500">*</span></label>
                            <input type="number" min="1" wire:model="aturanMinimalRacik" class="rck-input font-bold" />
                        </div>
                        <div>
                            <label class="rck-label">Satuan Hasil Racikan <span class="text-red-500">*</span></label>
                            <select wire:model="aturanSatuanHasil" class="rck-input">
                                @foreach ($this->satuanOptions as $val => $lbl)
                                    <option value="{{ $val }}">{{ $lbl }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="rck-label">Catatan Aturan (Opsional)</label>
                            <input type="text" wire:model="aturanCatatan" placeholder="Contoh: INS 5 = 100 tetes" class="rck-input" />
                        </div>
                    </div>

                    {{-- Daftar Bahan dalam Aturan --}}
                    <div class="space-y-3">
                        <div class="flex items-center justify-between">
                            <label class="rck-label !mb-0">Daftar Bahan Racikan (Takaran per {{ $aturanMinimalRacik ?: 1 }} {{ $aturanSatuanHasil }})</label>
                            <button
                                type="button"
                                wire:click="tambahBarisBahanAturan"
                                class="inline-flex items-center gap-1 rounded-lg bg-blue-50 hover:bg-blue-100 border border-blue-200 px-3 py-1 text-xs font-bold text-blue-700"
                            >
                                + Tambah Bahan
                            </button>
                        </div>

                        <div class="space-y-2.5">
                            @foreach ($aturanBahansForm as $bIdx => $bRow)
                                <div class="grid grid-cols-12 gap-2 items-end rounded-xl border border-slate-200 dark:border-zinc-800 bg-slate-50/70 dark:bg-zinc-950/50 p-3">
                                    <div class="col-span-12 md:col-span-4">
                                        <label class="text-[11px] font-bold text-slate-500">Pilih Bahan (Master)</label>
                                        <select wire:model.live="aturanBahansForm.{{ $bIdx }}.bahan_barang_id" class="rck-input !py-1.5 !text-xs">
                                            <option value="">-- Pilih / Ketik Nama Bahan --</option>
                                            @foreach ($this->daftarBahanRacikMaster as $bm)
                                                <option value="{{ $bm->id }}">{{ $bm->nama_barang }} (Stok: {{ $bm->jumlah }} {{ $bm->satuan }})</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-span-12 md:col-span-3">
                                        <label class="text-[11px] font-bold text-slate-500">Nama Bahan</label>
                                        <input type="text" wire:model="aturanBahansForm.{{ $bIdx }}.nama_bahan" placeholder="Nama bahan" class="rck-input !py-1.5 !text-xs" />
                                    </div>
                                    <div class="col-span-5 md:col-span-2">
                                        <label class="text-[11px] font-bold text-slate-500">Jumlah</label>
                                        <input type="number" min="1" wire:model="aturanBahansForm.{{ $bIdx }}.jumlah_per_minimal" class="rck-input !py-1.5 !text-xs font-bold" />
                                    </div>
                                    <div class="col-span-5 md:col-span-2">
                                        <label class="text-[11px] font-bold text-slate-500">Satuan</label>
                                        <select wire:model="aturanBahansForm.{{ $bIdx }}.satuan" class="rck-input !py-1.5 !text-xs">
                                            @foreach ($this->satuanOptions as $val => $lbl)
                                                <option value="{{ $val }}">{{ $lbl }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-span-2 md:col-span-1 text-right">
                                        <button
                                            type="button"
                                            wire:click="hapusBarisBahanAturan({{ $bIdx }})"
                                            class="rounded-lg bg-rose-50 hover:bg-rose-100 border border-rose-200 px-2.5 py-1.5 text-xs font-bold text-rose-700"
                                            title="Hapus baris"
                                        >
                                            ✕
                                        </button>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-2 px-6 py-4 border-t border-slate-200 dark:border-zinc-800 bg-slate-50 dark:bg-zinc-950">
                    <button type="button" wire:click="tutupModalAturan" class="rounded-xl border border-slate-300 bg-white dark:bg-zinc-800 px-4 py-2 text-xs font-bold text-slate-700 dark:text-slate-200">
                        Batal
                    </button>
                    <button type="button" wire:click="simpanAturanRacikan" class="rounded-xl bg-blue-600 hover:bg-blue-700 px-5 py-2 text-xs font-extrabold text-white shadow-sm">
                        Simpan Aturan Racikan
                    </button>
                </div>
            </div>
        </div>
    @endif
</x-filament-panels::page>
