<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ $opname->judul }} - {{ $opname->bulan_label }}</title>
    <style>
        @page {
            margin: 12mm 10mm 14mm 10mm;
        }
        body {
            font-family: DejaVu Sans, Arial, sans-serif;
            font-size: 8pt;
            color: #111827;
            margin: 0;
            padding: 0;
        }
        .header-title {
            text-align: center;
            font-size: 13pt;
            font-weight: bold;
            letter-spacing: 0.5px;
            margin-bottom: 6px;
            text-transform: uppercase;
        }
        .meta-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 8px;
            font-size: 8.5pt;
        }
        .meta-table td {
            border: none;
            padding: 2px 4px;
        }
        table.data-table {
            width: 100%;
            border-collapse: collapse;
        }
        table.data-table thead {
            display: table-header-group;
        }
        table.data-table tr {
            page-break-inside: avoid;
        }
        table.data-table th,
        table.data-table td {
            border: 1px solid #334155;
            padding: 3.5px 4px;
            vertical-align: middle;
        }
        table.data-table th {
            background-color: #e2efda;
            color: #0f172a;
            font-weight: bold;
            text-align: center;
            font-size: 7.5pt;
        }
        .cat-row td {
            background-color: #f1f5f9;
            font-weight: bold;
            text-align: left;
            font-size: 8pt;
            color: #1e293b;
            padding: 4px 6px;
            text-transform: uppercase;
        }
        .text-center { text-align: center; }
        .text-left { text-align: left; }
        .text-right { text-align: right; }
        .font-bold { font-weight: bold; }
        .selisih-minus { color: #b91c1c; font-weight: bold; }
        .selisih-plus { color: #1d4ed8; font-weight: bold; }
        .selisih-zero { color: #047857; font-weight: bold; }
        .total-row td {
            background-color: #e2e8f0;
            font-weight: bold;
            font-size: 8.5pt;
            padding: 5px 4px;
        }
        .sign-table {
            width: 100%;
            margin-top: 22px;
            border-collapse: collapse;
            page-break-inside: avoid;
        }
        .sign-table td {
            width: 33.33%;
            text-align: center;
            vertical-align: top;
            font-size: 8.5pt;
            border: none;
            padding: 4px;
        }
        .sign-space {
            height: 48px;
        }
    </style>
</head>
<body>
    <div class="header-title">{{ $opname->judul }}</div>

    <table class="meta-table">
        <tr>
            <td style="width: 55%;">
                <strong>Tanggal :</strong>
                {{ $opname->tanggal_mulai->format('d/m/Y') }} s/d {{ $opname->tanggal_selesai->format('d/m/Y') }}
                &nbsp;|&nbsp;
                <strong>Kode :</strong> {{ $opname->kode_opname }}
            </td>
            <td style="width: 45%; text-align: right;">
                <strong>Bulan :</strong> {{ $opname->bulan_label }}
                &nbsp;|&nbsp;
                <strong>Auditor :</strong> {{ $opname->auditor ?: '-' }}
            </td>
        </tr>
    </table>

    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 5%;">no.</th>
                <th style="width: 28%;">Nama Produk</th>
                <th style="width: 8%;">Rata Rata<br>3 bulan</th>
                <th style="width: 8%;">Rata Rata<br>1 bulan</th>
                <th style="width: 8%;">Stok<br>akhir</th>
                <th style="width: 8%;">ED 1</th>
                <th style="width: 8%;">ED 2</th>
                <th style="width: 8%; background-color: #fef9c3;">Stok<br>Fisik</th>
                <th style="width: 7%; background-color: #fef9c3;">Selisih</th>
                <th style="width: 12%; background-color: #fef9c3;">Keterangan</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($groups as $kategori => $items)
                <tr class="cat-row">
                    <td colspan="10">{{ $kategori }}</td>
                </tr>
                @foreach ($items as $item)
                    @php
                        $selisihClass = '';
                        if ($item->selisih !== null) {
                            $selisihClass = $item->selisih < 0 ? 'selisih-minus' : ($item->selisih > 0 ? 'selisih-plus' : 'selisih-zero');
                        }
                    @endphp
                    <tr>
                        <td class="text-center">{{ $item->no_urut }}</td>
                        <td class="text-left">{{ $item->nama_barang }}</td>
                        <td class="text-center">{{ $item->rata_3_bulan ?: '' }}</td>
                        <td class="text-center">{{ $item->rata_1_bulan ?: '' }}</td>
                        <td class="text-center font-bold">{{ $item->stok_akhir }}</td>
                        <td class="text-center">{{ $item->ed_1 ?: '' }}</td>
                        <td class="text-center">{{ $item->ed_2 ?: '' }}</td>
                        <td class="text-center font-bold">{{ $item->stok_fisik !== null ? $item->stok_fisik : '' }}</td>
                        <td class="text-center {{ $selisihClass }}">
                            @if ($item->selisih !== null)
                                {{ $item->selisih > 0 ? '+' . $item->selisih : $item->selisih }}
                            @endif
                        </td>
                        <td class="text-left">{{ $item->keterangan ?: '' }}</td>
                    </tr>
                @endforeach
            @endforeach

            <tr class="total-row">
                <td colspan="4" class="text-right">TOTAL KESELURUHAN ({{ $opname->total_produk }} Produk)</td>
                <td class="text-center">{{ number_format($opname->total_stok_sistem, 0, ',', '.') }}</td>
                <td colspan="2"></td>
                <td class="text-center">{{ $opname->total_stok_fisik !== null ? number_format($opname->total_stok_fisik, 0, ',', '.') : '' }}</td>
                <td class="text-center">
                    @if ($opname->total_stok_fisik !== null)
                        @php $totSelisih = $opname->total_stok_fisik - $opname->total_stok_sistem; @endphp
                        {{ $totSelisih > 0 ? '+' . $totSelisih : $totSelisih }}
                    @endif
                </td>
                <td></td>
            </tr>
        </tbody>
    </table>

    <table class="sign-table">
        <tr>
            <td>
                <div>Disiapkan Oleh,</div>
                <div class="sign-space"></div>
                <div><strong>( {{ $opname->auditor ?: 'Admin Gudang Pusat' }} )</strong></div>
            </td>
            <td>
                <div>Diperiksa Oleh,</div>
                <div class="sign-space"></div>
                <div><strong>( ........................................ )</strong></div>
            </td>
            <td>
                <div>Mengetahui,</div>
                <div class="sign-space"></div>
                <div><strong>( ........................................ )</strong></div>
            </td>
        </tr>
    </table>
</body>
</html>
