<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Surat Barang Keluar Bahan Racikan - {{ $data->kode_racik }}</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 1.8cm 1.6cm 1.8cm 1.6cm;
        }
        * {
            box-sizing: border-box;
        }
        body {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 11px;
            color: #111111;
            margin: 0;
            padding: 0;
        }
        .header-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 6px;
        }
        .header-table td {
            vertical-align: middle;
        }
        .company-name {
            font-size: 18px;
            font-weight: bold;
            letter-spacing: 0.5px;
            margin-bottom: 3px;
        }
        .company-address {
            font-size: 10px;
            color: #333333;
        }
        .divider {
            border: none;
            border-top: 2px solid #111111;
            margin: 6px 0 14px 0;
        }
        .title-section {
            text-align: center;
            margin-bottom: 14px;
        }
        .doc-title {
            font-size: 14px;
            font-weight: bold;
            text-decoration: underline;
            letter-spacing: 0.4px;
            margin-bottom: 3px;
        }
        .doc-number {
            font-size: 11px;
            font-weight: bold;
            color: #222222;
        }
        .meta-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 14px;
            font-size: 11px;
        }
        .meta-table td {
            padding: 2.5px 4px;
            vertical-align: top;
        }
        .section-title {
            font-size: 11px;
            font-weight: bold;
            text-transform: uppercase;
            background-color: #eef2f7;
            border: 1px solid #333333;
            border-bottom: none;
            padding: 5px 8px;
            margin-top: 12px;
        }
        .items-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
            font-size: 10.5px;
        }
        .items-table th,
        .items-table td {
            border: 1px solid #333333;
            padding: 5px 7px;
            vertical-align: top;
        }
        .items-table th {
            background-color: #e6efe6;
            font-weight: bold;
            text-align: center;
            font-size: 10px;
        }
        .category-row td {
            background-color: #f3f4f6;
            font-weight: bold;
            font-size: 10.5px;
            padding: 5px 8px;
        }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .font-bold { font-weight: bold; }
        .note-small {
            font-size: 9.5px;
            color: #333333;
            margin-top: 2px;
        }
        .signature-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 26px;
            page-break-inside: avoid;
        }
        .signature-table td {
            width: 50%;
            text-align: center;
            vertical-align: top;
            font-size: 11px;
        }
        .signature-space {
            height: 60px;
        }
        .signature-name {
            font-weight: bold;
            text-decoration: underline;
        }
    </style>
</head>
<body>
    @php
        $logoPath = public_path('images/logo-hsk.png');
        $logoBase64 = '';
        if (file_exists($logoPath)) {
            $logoBase64 = 'data:image/png;base64,' . base64_encode(file_get_contents($logoPath));
        }
    @endphp

    <table class="header-table">
        <tr>
            <td style="width: 16%;"></td>
            <td style="width: 68%; text-align: center;">
                <div class="company-name">PT HSK BIODERMA</div>
                <div class="company-address">Jl. Veteran No.211, Ciseureuh, Kec. Purwakarta, Kabupaten Purwakarta, Jawa Barat 41118</div>
            </td>
            <td style="width: 16%; text-align: right;">
                @if ($logoBase64)
                    <img src="{{ $logoBase64 }}" alt="Logo HSK" style="height: 50px; width: auto;" />
                @endif
            </td>
        </tr>
    </table>

    <hr class="divider">

    <div class="title-section">
        <div class="doc-title">SURAT BARANG KELUAR BAHAN RACIKAN</div>
        <div class="doc-number">No. {{ $data->kode_racik }}</div>
    </div>

    <table class="meta-table">
        <tr>
            <td style="width: 18%;">Tanggal Racik</td>
            <td style="width: 32%;">: {{ $data->tanggal_racik ? $data->tanggal_racik->format('d/m/Y') : '-' }}</td>
            <td style="width: 18%;">PIC / Peracik</td>
            <td style="width: 32%;">: {{ strtoupper($data->pic ?: '-') }}</td>
        </tr>
        <tr>
            <td>Asal Gudang</td>
            <td>: GUDANG PUSAT (BAHAN RACIK)</td>
            <td>Keterangan</td>
            <td>: {{ $data->keterangan ?: '-' }}</td>
        </tr>
    </table>

    {{-- TABEL 1: DAFTAR PRODUK YANG DIRACIK --}}
    <div class="section-title">A. Daftar Produk yang Diracik (Masuk Stok Status: Sudah Diracik)</div>
    <table class="items-table">
        <thead>
            <tr>
                <th style="width: 7%;">NO</th>
                <th style="width: 43%;">NAMA PRODUK RACIKAN</th>
                <th style="width: 16%;">ATURAN MINIMAL</th>
                <th style="width: 10%;">KELIPATAN</th>
                <th style="width: 12%;">JUMLAH RACIK</th>
                <th style="width: 12%;">EXPIRED HASIL</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($data->items as $idx => $it)
                <tr>
                    <td class="text-center">{{ $idx + 1 }}</td>
                    <td class="font-bold">{{ strtoupper($it->nama_barang) }}</td>
                    <td class="text-center">
                        @if ($it->aturan_racikan_id)
                            {{ $it->minimal_racik }} {{ $it->satuan_hasil }}
                        @else
                            Manual (Tanpa Aturan)
                        @endif
                    </td>
                    <td class="text-center">
                        @if ($it->aturan_racikan_id)
                            {{ $it->kelipatan }}x
                        @else
                            -
                        @endif
                    </td>
                    <td class="text-center font-bold">{{ number_format($it->jumlah_racik, 0, ',', '.') }} {{ $it->satuan_hasil }}</td>
                    <td class="text-center">{{ $it->tanggal_expired_hasil ? $it->tanggal_expired_hasil->format('d/m/Y') : '-' }}</td>
                </tr>
            @empty
                <tr>
                    <td class="text-center">1</td>
                    <td class="font-bold">{{ strtoupper($data->nama_barang) }}</td>
                    <td class="text-center">-</td>
                    <td class="text-center">-</td>
                    <td class="text-center font-bold">{{ number_format($data->jumlah_racik, 0, ',', '.') }}</td>
                    <td class="text-center">{{ $data->tanggal_expired_hasil ? $data->tanggal_expired_hasil->format('d/m/Y') : '-' }}</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    {{-- TABEL 2: RINCIAN BAHAN RACIKAN PER PRODUK --}}
    @if ($data->items->isNotEmpty())
        <div class="section-title">B. Rincian Bahan Racikan per Produk</div>
        <table class="items-table">
            <thead>
                <tr>
                    <th style="width: 7%;">NO</th>
                    <th style="width: 37%;">NAMA BAHAN RACIKAN</th>
                    <th style="width: 14%;">JUMLAH KELUAR</th>
                    <th style="width: 12%;">SATUAN</th>
                    <th style="width: 30%;">KETERANGAN / SISA BOTOL TERBUKA</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($data->items as $it)
                    <tr class="category-row">
                        <td colspan="5">
                            {{ strtoupper($it->nama_barang) }} — {{ number_format($it->jumlah_racik, 0, ',', '.') }} {{ $it->satuan_hasil }} ({{ $it->aturan_racikan_id ? $it->kelipatan . 'x Aturan' : 'Racikan Manual' }})
                        </td>
                    </tr>
                    @foreach ($it->bahans as $bIdx => $bh)
                        <tr>
                            <td class="text-center">{{ $bIdx + 1 }}</td>
                            <td class="font-bold">{{ $bh->nama_bahan }}</td>
                            <td class="text-center font-bold">{{ number_format($bh->jumlah_pakai, 0, ',', '.') }}</td>
                            <td class="text-center">{{ $bh->satuan }}</td>
                            <td>{{ $bh->catatan_penggunaan ?: '-' }}</td>
                        </tr>
                    @endforeach
                @endforeach
            </tbody>
        </table>
    @endif

    {{-- TABEL 3: REKAP TOTAL BAHAN KELUAR YANG HARUS DISIAPKAN --}}
    <div class="section-title">C. Rekap Total Bahan Racikan yang Dikeluarkan dari Gudang</div>
    <table class="items-table">
        <thead>
            <tr>
                <th style="width: 7%;">NO</th>
                <th style="width: 37%;">NAMA BAHAN</th>
                <th style="width: 14%;">TOTAL KELUAR</th>
                <th style="width: 12%;">SATUAN</th>
                <th style="width: 30%;">POTONG STOK & SISA BOTOL TERBUKA</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($data->rekap_bahan as $rIdx => $rb)
                <tr>
                    <td class="text-center">{{ $rIdx + 1 }}</td>
                    <td class="font-bold">{{ $rb->nama_bahan }}</td>
                    <td class="text-center font-bold">{{ number_format($rb->total_pakai, 0, ',', '.') }}</td>
                    <td class="text-center">{{ $rb->satuan }}</td>
                    <td>
                        @if (! empty($rb->catatan_list))
                            {{ implode('; ', $rb->catatan_list) }}
                        @else
                            -{{ number_format($rb->total_stok_utuh_dikurangi ?: $rb->total_pakai, 0, ',', '.') }} {{ $rb->satuan }}
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" class="text-center">Tidak ada data bahan racikan.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <table class="signature-table">
        <tr>
            <td>
                <div>Yang Menyerahkan (Admin Gudang),</div>
                <div class="signature-space"></div>
                <div>( &nbsp;&nbsp;&nbsp;&nbsp;&nbsp; <span class="signature-name">RAHMA</span> &nbsp;&nbsp;&nbsp;&nbsp;&nbsp; )</div>
                <div>Gudang Pusat</div>
            </td>
            <td>
                <div>Yang Menerima / Peracik,</div>
                <div class="signature-space"></div>
                <div>( &nbsp;&nbsp;&nbsp;&nbsp;&nbsp; <span class="signature-name">{{ strtoupper($data->pic ?: '................') }}</span> &nbsp;&nbsp;&nbsp;&nbsp;&nbsp; )</div>
                <div>Tim Racikan</div>
            </td>
        </tr>
    </table>
</body>
</html>
