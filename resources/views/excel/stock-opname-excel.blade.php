<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ $opname->judul }} - {{ $opname->bulan_label }}</title>
    <style>
        table {
            border-collapse: collapse;
            width: 100%;
            font-family: Calibri, Arial, sans-serif;
            font-size: 11pt;
        }
        th, td {
            border: 1px solid #000000;
            padding: 5px 7px;
            text-align: center;
            vertical-align: middle;
        }
        .no-border {
            border: none !important;
        }
        .title-cell {
            font-size: 14pt;
            font-weight: bold;
            text-align: left;
            border: none !important;
            padding: 8px 4px;
        }
        .meta-cell {
            font-size: 11pt;
            font-weight: bold;
            text-align: left;
            border: none !important;
            padding: 4px;
        }
        .th-main {
            background-color: #E2EFDA;
            font-weight: bold;
        }
        .th-fisik {
            background-color: #FFF2CC;
            font-weight: bold;
        }
        .cat-cell {
            background-color: #F2F2F2;
            font-weight: bold;
            text-align: left;
        }
        .text-left { text-align: left; }
        .text-right { text-align: right; }
        .font-bold { font-weight: bold; }
        .total-cell {
            background-color: #D9E1F2;
            font-weight: bold;
        }
    </style>
</head>
<body>
    @php
        // Baris 1: Judul, Baris 2: Kosong, Baris 3: Tanggal & Bulan, Baris 4: Header kolom
        $excelRow = 4;
    @endphp
    <table>
        <tr>
            <td colspan="10" class="title-cell">{{ $opname->judul }}</td>
        </tr>
        <tr>
            <td colspan="10" class="no-border">&nbsp;</td>
        </tr>
        <tr>
            <td class="no-border"></td>
            <td colspan="3" class="meta-cell">Tanggal : {{ $opname->tanggal_mulai->format('d/m/Y') }} s/d {{ $opname->tanggal_selesai->format('d/m/Y') }}</td>
            <td colspan="6" class="meta-cell">Bulan : {{ $opname->bulan_label }} ({{ $opname->kode_opname }})</td>
        </tr>
        <thead>
            <tr>
                <th class="th-main">no.</th>
                <th class="th-main">Nama Produk</th>
                <th class="th-main">Rata Rata<br>3 bulan</th>
                <th class="th-main">Rata Rata<br>1 bulan</th>
                <th class="th-main">Stok akhir</th>
                <th class="th-main">ED 1</th>
                <th class="th-main">ED 2</th>
                <th class="th-fisik">Stok Fisik</th>
                <th class="th-fisik">Selisih</th>
                <th class="th-fisik">Keterangan</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($groups as $kategori => $items)
                @php $excelRow++; @endphp
                <tr>
                    <td colspan="10" class="cat-cell">{{ $kategori }}</td>
                </tr>
                @foreach ($items as $item)
                    @php $excelRow++; @endphp
                    <tr>
                        <td>{{ $item->no_urut }}</td>
                        <td class="text-left">{{ $item->nama_barang }}</td>
                        <td>{{ $item->rata_3_bulan ?: '' }}</td>
                        <td>{{ $item->rata_1_bulan ?: '' }}</td>
                        <td class="font-bold">{{ $item->stok_akhir }}</td>
                        <td>{{ $item->ed_1 ?: '' }}</td>
                        <td>{{ $item->ed_2 ?: '' }}</td>
                        <td class="font-bold">{{ $item->stok_fisik !== null ? $item->stok_fisik : '' }}</td>
                        <td>=IF(H{{ $excelRow }}="","",H{{ $excelRow }}-E{{ $excelRow }})</td>
                        <td class="text-left">{{ $item->keterangan ?: '' }}</td>
                    </tr>
                @endforeach
            @endforeach
            <tr>
                <td colspan="4" class="total-cell text-right">TOTAL KESELURUHAN ({{ $opname->total_produk }} Produk)</td>
                <td class="total-cell">=SUM(E5:E{{ $excelRow }})</td>
                <td colspan="2" class="total-cell"></td>
                <td class="total-cell">=IF(COUNT(H5:H{{ $excelRow }})=0,"",SUM(H5:H{{ $excelRow }}))</td>
                <td class="total-cell">=IF(COUNT(H5:H{{ $excelRow }})=0,"",SUM(I5:I{{ $excelRow }}))</td>
                <td class="total-cell"></td>
            </tr>
        </tbody>
    </table>
</body>
</html>
