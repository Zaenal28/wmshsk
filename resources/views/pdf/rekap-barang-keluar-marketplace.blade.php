<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Rekap Barang Keluar Marketplace - {{ $periodeLabel }}</title>
    <style>
        @page {
            size: 21cm 29.7cm;
            margin-top: 2cm;
            margin-right: 1.8cm;
            margin-bottom: 2cm;
            margin-left: 1.8cm;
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
            font-size: 19px;
            font-weight: bold;
            letter-spacing: 1px;
            margin: 0 0 4px 0;
            text-transform: uppercase;
            text-align: center;
        }
        .company-address {
            font-size: 9.5px;
            margin: 0;
            text-align: center;
            line-height: 1.4;
        }
        .divider {
            border: 0;
            border-top: 1.5px solid #000000;
            margin: 0 0 14px 0;
        }
        .title-section {
            text-align: center;
            margin-bottom: 14px;
        }
        .doc-title {
            font-size: 14px;
            font-weight: bold;
            text-decoration: underline;
            margin: 0 0 4px 0;
            letter-spacing: 0.4px;
        }
        .doc-subtitle {
            font-size: 10.5px;
            margin: 0;
            color: #333333;
        }
        .meta-wrap {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 14px;
        }
        .meta-wrap td {
            vertical-align: top;
        }
        .meta-table {
            width: 100%;
            border-collapse: collapse;
        }
        .meta-table td {
            font-size: 10.5px;
            padding: 2.5px 0;
            vertical-align: top;
        }
        .selfie-box {
            border: 1px solid #cbd5e1;
            padding: 4px;
            text-align: center;
            background-color: #f8fafc;
            width: 112px;
        }
        .selfie-box img {
            width: 104px;
            height: 82px;
            object-fit: cover;
            display: block;
            margin: 0 auto 3px auto;
        }
        .selfie-caption {
            font-size: 8px;
            color: #475569;
            font-weight: bold;
        }
        .items-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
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
            padding: 7px 6px;
            font-size: 10px;
            font-weight: bold;
            text-align: center;
            text-transform: uppercase;
        }
        .items-table td {
            border: 1px solid #000000;
            padding: 6px 7px;
            font-size: 10.5px;
            vertical-align: middle;
        }
        .items-table tfoot td {
            background-color: #f1f5f9;
            font-weight: bold;
            font-size: 10.5px;
        }
        .text-center { text-align: center; }
        .text-left { text-align: left; }
        .text-right { text-align: right; }
        .font-bold { font-weight: bold; }
        .signature-table {
            width: 100%;
            margin-top: 24px;
            border-collapse: collapse;
            page-break-inside: avoid;
        }
        .signature-table td {
            vertical-align: top;
            text-align: center;
            font-size: 11px;
            width: 33.33%;
        }
        .sign-label {
            font-weight: bold;
            margin-bottom: 0;
        }
        .signature-space {
            height: 58px;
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

        $selfieBase64 = '';
        if (!empty($verification?->foto_selfie)) {
            $selfieFullPath = storage_path('app/public/' . ltrim($verification->foto_selfie, '/'));
            if (file_exists($selfieFullPath)) {
                $mime = mime_content_type($selfieFullPath) ?: 'image/jpeg';
                $selfieBase64 = 'data:' . $mime . ';base64,' . base64_encode(file_get_contents($selfieFullPath));
            }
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
                    <img src="{{ $logoBase64 }}" alt="Logo HSK" style="height: 50px; width: auto;" />
                @endif
            </td>
        </tr>
    </table>

    <hr class="divider">

    <div class="title-section">
        <div class="doc-title">REKAP BARANG KELUAR MARKETPLACE (MP)</div>
        <div class="doc-subtitle">Periode: {{ $periodeLabel }}</div>
    </div>

    <table class="meta-wrap">
        <tr>
            <td style="width: {{ $selfieBase64 ? '78%' : '100%' }}; padding-right: 10px;">
                <table class="meta-table">
                    <tr>
                        <td style="width: 28%;">Tanggal</td>
                        <td style="width: 72%;">: <strong>{{ $periodeLabel }}</strong></td>
                    </tr>
                    <tr>
                        <td>Nama Packer</td>
                        <td>: <strong>{{ $packerLabel }}</strong></td>
                    </tr>
                    <tr>
                        <td>Penginput Data</td>
                        <td>: <strong>{{ $penginputLabel }}</strong></td>
                    </tr>
                    <tr>
                        <td>Total Paket / Resi</td>
                        <td>: {{ number_format($totalPaket) }} paket ({{ number_format($totalPcs) }} pcs)</td>
                    </tr>
                    @if (!empty($verification?->waktu_verifikasi))
                        <tr>
                            <td>Waktu Verifikasi</td>
                            <td>: {{ $verification->waktu_verifikasi->format('d/m/Y H:i') }} WIB</td>
                        </tr>
                    @endif
                    @if (!empty($filterInfo))
                        <tr>
                            <td>Filter Aktif</td>
                            <td>: {{ $filterInfo }}</td>
                        </tr>
                    @endif
                </table>
            </td>
            @if ($selfieBase64)
                <td style="width: 22%; text-align: right;">
                    <div class="selfie-box" style="margin-left: auto;">
                        <img src="{{ $selfieBase64 }}" alt="Foto Selfie Verifikasi Gudang" />
                        <div class="selfie-caption">Verifikasi Selfie Gudang</div>
                    </div>
                </td>
            @endif
        </tr>
    </table>

    <table class="items-table">
        <thead>
            <tr>
                <th style="width: 8%;">NO</th>
                <th style="width: 44%;">NAMA BARANG</th>
                <th style="width: 16%;">JUMLAH</th>
                <th style="width: 32%;">MARKETPLACE</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($items as $idx => $item)
                <tr>
                    <td class="text-center">{{ $idx + 1 }}</td>
                    <td class="text-left font-bold">{{ $item['nama_barang'] }}</td>
                    <td class="text-center font-bold">{{ number_format($item['jumlah']) }} pcs</td>
                    <td class="text-left">{{ $item['marketplace_label'] }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="4" class="text-center" style="padding: 16px; color: #64748b;">
                        Tidak ada data barang keluar marketplace pada tanggal ini.
                    </td>
                </tr>
            @endforelse
        </tbody>
        @if (count($items) > 0)
            <tfoot>
                <tr>
                    <td colspan="2" class="text-right">TOTAL BARANG KELUAR</td>
                    <td class="text-center">{{ number_format($totalPcs) }} pcs</td>
                    <td class="text-left">{{ count($items) }} jenis barang • {{ number_format($totalPaket) }} paket</td>
                </tr>
            </tfoot>
        @endif
    </table>

    @if (!empty($orderDetails))
        <div style="font-size: 11.5px; font-weight: bold; margin: 4px 0 6px 0;">RINCIAN PACKING PER PESANAN</div>
        <table class="items-table">
            <thead>
                <tr>
                    <th style="width: 5%;">NO</th>
                    <th style="width: 18%;">NO. RESI</th>
                    <th style="width: 12%;">MARKETPLACE</th>
                    <th style="width: 31%;">BARANG</th>
                    <th style="width: 17%;">PACKER</th>
                    <th style="width: 17%;">INPUT</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($orderDetails as $i => $od)
                    <tr>
                        <td class="text-center">{{ $i + 1 }}</td>
                        <td class="text-left" style="font-family: monospace; font-size: 9.5px;">{{ $od['no_resi'] }}</td>
                        <td class="text-left">{{ $od['marketplace'] }}</td>
                        <td class="text-left" style="font-size: 9.5px;">{{ $od['barang'] }}</td>
                        <td class="text-left font-bold">{{ $od['nama_packer'] }}</td>
                        <td class="text-left font-bold">{{ $od['nama_penginput'] }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <table class="signature-table">
        <tr>
            <td>
                <div class="sign-label">Packer</div>
                <div class="signature-space"></div>
                <div class="signature-name">( {{ $verification?->nama_packer ?: ($packerLabel !== '-' ? $packerLabel : '................') }} )</div>
            </td>
            <td>
                <div class="sign-label">Penginput Data</div>
                <div class="signature-space"></div>
                <div class="signature-name">( {{ $verification?->nama_penginput ?: ($penginputLabel !== '-' ? $penginputLabel : '................') }} )</div>
            </td>
            <td>
                <div class="sign-label">Mengetahui</div>
                <div class="signature-space"></div>
                <div class="signature-name">( Kepala Gudang )</div>
            </td>
        </tr>
    </table>
</body>
</html>
