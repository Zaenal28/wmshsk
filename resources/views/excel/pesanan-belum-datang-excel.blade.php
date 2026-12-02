<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>BARANG SUDAH DIPESAN DAN BELUM DATANG</title>
    <style>
        table {
            border-collapse: collapse;
            width: 100%;
            font-family: Calibri, Arial, sans-serif;
            font-size: 11pt;
        }
        th, td {
            border: 1px solid #000000;
            padding: 5px 8px;
            text-align: center;
            vertical-align: middle;
        }
        .header-title {
            font-size: 13pt;
            font-weight: bold;
            text-align: center;
            border: none;
            padding: 10px;
        }
        .bg-header {
            background-color: #E2EFDA;
            font-weight: bold;
        }
        .text-left { text-align: left; }
        .font-bold { font-weight: bold; }
    </style>
</head>
<body>
    <table>
        <tr>
            <td colspan="9" class="header-title">BARANG SUDAH DIPESAN DAN BELUM DATANG</td>
        </tr>
        <thead>
            <tr>
                <th class="bg-header">No.</th>
                <th class="bg-header">Nama Barang</th>
                <th class="bg-header">rata 3<br>bulan</th>
                <th class="bg-header">rata 2<br>bulan</th>
                <th class="bg-header">rata 1<br>bulan</th>
                <th class="bg-header">stok</th>
                <th class="bg-header">jumlah<br>pesan</th>
                <th class="bg-header">tanggal<br>pesan</th>
                <th class="bg-header">Keterangan</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($items as $idx => $item)
                <tr>
                    <td class="font-bold">{{ $idx + 1 }}</td>
                    <td class="text-left">{{ $item->nama_barang }}</td>
                    <td>{{ $item->rata_3_bulan }}</td>
                    <td>{{ $item->rata_2_bulan }}</td>
                    <td>{{ $item->rata_1_bulan }}</td>
                    <td>{{ $item->stok_saat_pesan }}</td>
                    <td>{{ $item->jumlah_pesan }}</td>
                    <td>{{ $item->tanggal_pesan ? $item->tanggal_pesan->format('d-M') : '' }}</td>
                    <td>{{ $item->keterangan ?? '' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
