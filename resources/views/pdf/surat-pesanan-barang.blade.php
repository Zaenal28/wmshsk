<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Surat Pesanan Barang - {{ $data->no_pesanan }}</title>
    <style>
        @page {
            size: 21cm 29.7cm;
            margin-top: 2.5cm;
            margin-right: 2cm;
            margin-bottom: 2.5cm;
            margin-left: 2cm;
        }
        body {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 11px;
            color: #000000;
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
            font-size: 20px;
            font-weight: bold;
            letter-spacing: 1px;
            margin: 0 0 4px 0;
            text-transform: uppercase;
            text-align: center;
        }
        .company-address {
            font-size: 10px;
            margin: 0;
            text-align: center;
            line-height: 1.4;
        }
        .divider {
            border: 0;
            border-top: 1.5px solid #000000;
            margin: 0 0 16px 0;
        }
        .title-section {
            text-align: center;
            margin-bottom: 16px;
        }
        .doc-title {
            font-size: 15px;
            font-weight: bold;
            text-decoration: underline;
            margin: 0 0 4px 0;
            letter-spacing: 0.5px;
        }
        .doc-number {
            font-size: 11px;
            margin: 0;
        }
        .meta-table {
            width: 100%;
            margin-bottom: 14px;
            border-collapse: collapse;
        }
        .meta-table td {
            font-size: 11px;
            padding: 2.5px 0;
            vertical-align: top;
        }
        .items-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 26px;
        }
        .items-table thead {
            display: table-header-group;
        }
        .items-table tr {
            page-break-inside: avoid;
        }
        .items-table th {
            border: 1px solid #000000;
            background-color: #e2efda;
            padding: 6px 5px;
            font-size: 9.5px;
            font-weight: bold;
            text-align: center;
            text-transform: uppercase;
        }
        .items-table td {
            border: 1px solid #000000;
            padding: 5.5px 6px;
            font-size: 10.5px;
            vertical-align: middle;
        }
        .distributor-row td {
            background-color: #eef2f7;
            font-weight: bold;
            font-size: 10px;
            text-align: left;
            padding: 5px 7px;
            text-transform: uppercase;
        }
        .text-center { text-align: center; }
        .text-left { text-align: left; }
        .text-right { text-align: right; }
        .font-bold { font-weight: bold; }
        .signature-table {
            width: 100%;
            margin-top: 28px;
            border-collapse: collapse;
            page-break-inside: avoid;
        }
        .signature-table td {
            vertical-align: top;
            text-align: center;
            font-size: 11.5px;
        }
        .sign-box {
            width: 38%;
        }
        .sign-gap {
            width: 24%;
        }
        .sign-label {
            font-weight: bold;
            margin-bottom: 0;
        }
        .signature-space {
            height: 62px;
        }
        .signature-name {
            font-weight: bold;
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
            <td style="width: 15%;"></td>
            <td style="width: 70%; text-align: center;">
                <div class="company-name">PT HSK BIODERMA</div>
                <div class="company-address">Jl. Veteran No.211, Ciseureuh, Kec. Purwakarta, Kabupaten Purwakarta, Jawa Barat 41118</div>
            </td>
            <td style="width: 15%; text-align: right;">
                @if ($logoBase64)
                    <img src="{{ $logoBase64 }}" alt="Logo HSK" style="height: 52px; width: auto;" />
                @endif
            </td>
        </tr>
    </table>

    <hr class="divider">

    <div class="title-section">
        <div class="doc-title">SURAT PESANAN BARANG</div>
        <div class="doc-number">No. {{ $data->no_pesanan }}</div>
    </div>

    <table class="meta-table">
        <tr>
            <td style="width: 24%;">Tanggal Pengajuan Pesanan</td>
            <td style="width: 30%;">: {{ $data->tanggal_pesan ? $data->tanggal_pesan->format('d/m/Y') : '-' }}</td>
            <td style="width: 15%;">Periode Stok</td>
            <td style="width: 31%;">: {{ $data->periode_stok_label }}</td>
        </tr>
        <tr>
            <td>Gudang Pemesan</td>
            <td colspan="3">: GUDANG PUSAT</td>
            {{-- Disembunyikan sementara sesuai permintaan:
            <td>Status Pesanan</td>
            <td>: {{ strtoupper($data->status) }}</td>
            --}}
        </tr>
        @if ($data->catatan)
            <tr>
                <td>Catatan</td>
                <td colspan="3">: {{ $data->catatan }}</td>
            </tr>
        @endif
    </table>

    @php
        $isPdf2 = (bool) ($showDistributor ?? true);
        $colCount = $isPdf2 ? 6 : 8;
    @endphp

    <table class="items-table">
        <thead>
            <tr>
                <th style="width: {{ $isPdf2 ? '6%' : '5%' }};">NO</th>
                <th style="width: {{ $isPdf2 ? '38%' : '30%' }};">NAMA BARANG</th>
                @unless ($isPdf2)
                    <th style="width: 8%;">RATA 3 BLN</th>
                    <th style="width: 8%;">RATA 1 BLN</th>
                @endunless
                <th style="width: {{ $isPdf2 ? '10%' : '7%' }};">STOK</th>
                <th style="width: {{ $isPdf2 ? '12%' : '10%' }};">JUMLAH PESAN</th>
                <th style="width: {{ $isPdf2 ? '14%' : '12%' }};">TANGGAL PESAN</th>
                {{-- Kolom STATUS disembunyikan sementara sesuai permintaan --}}
                <th style="width: 20%;">KETERANGAN</th>
            </tr>
        </thead>
        <tbody>
            @php
                $groupedDistributors = $data->items_grouped_by_distributor;
                $noUrut = 0;
            @endphp
            @forelse ($groupedDistributors as $group)
                @if ($isPdf2)
                    <tr class="distributor-row">
                        <td colspan="{{ $colCount }}">
                            DISTRIBUTOR: {{ strtoupper($group->distributor) }}
                            @if (!empty($group->kontak))
                                &nbsp;—&nbsp; {{ $group->kontak }}
                            @endif
                        </td>
                    </tr>
                @endif
                @foreach ($group->items as $item)
                    @php $noUrut++; @endphp
                    <tr>
                        <td class="text-center">{{ $noUrut }}</td>
                        <td class="text-left font-bold">{{ $item->nama_barang }}</td>
                        @unless ($isPdf2)
                            <td class="text-center">{{ $item->rata_3_bulan }}</td>
                            <td class="text-center">{{ $item->rata_1_bulan }}</td>
                        @endunless
                        <td class="text-center">{{ $item->stok_saat_pesan }}</td>
                        <td class="text-center font-bold">{{ $item->jumlah_pesan }}</td>
                        <td class="text-center">{{ $item->tanggal_pesan ? $item->tanggal_pesan->format('d/m/Y') : '' }}</td>
                        {{-- <td class="text-center">{{ $item->status }}</td> --}}
                        <td class="text-left">{{ $item->keterangan ?: '-' }}</td>
                    </tr>
                @endforeach
            @empty
                <tr>
                    <td colspan="{{ $colCount }}" class="text-center">Tidak ada daftar barang pesanan</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <table class="signature-table">
        <tr>
            <td class="sign-box">
                <div class="sign-label">Yang membuat</div>
                <div class="signature-space"></div>
                <div class="signature-name">( Rahma )</div>
            </td>
            <td class="sign-gap"></td>
            <td class="sign-box">
                <div class="sign-label">Yang menyetujui</div>
                <div class="signature-space"></div>
                <div class="signature-name">({{ ($showDistributor ?? true) ? ' Bu Siska ' : ' dr. Susan ' }})</div>
            </td>
        </tr>
    </table>
</body>
</html>
