<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Rekap Pendapatan Garés - {{ $periodeText }}</title>
    <style>
        @page {
            margin: 28px 32px;
            size: A4 portrait;
        }
        body {
            font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
            font-size: 11px;
            line-height: 1.4;
            color: #1e293b;
            background-color: #ffffff;
            margin: 0;
            padding: 0;
        }
        .header-table {
            width: 100%;
            border-bottom: 2px solid #2C99D6;
            padding-bottom: 12px;
            margin-bottom: 16px;
        }
        .logo-text {
            font-size: 24px;
            font-weight: 800;
            color: #2C99D6;
            letter-spacing: -0.5px;
        }
        .logo-sub {
            font-size: 9px;
            color: #64748b;
            text-transform: uppercase;
            letter-spacing: 1px;
            font-weight: 600;
        }
        .doc-title {
            text-align: right;
        }
        .doc-title h1 {
            font-size: 15px;
            font-weight: 800;
            color: #0f172a;
            margin: 0 0 4px 0;
            text-transform: uppercase;
        }
        .doc-title p {
            margin: 0;
            font-size: 10px;
            color: #64748b;
        }
        .info-card {
            background-color: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 6px;
            padding: 10px 14px;
            margin-bottom: 16px;
        }
        .info-table {
            width: 100%;
        }
        .stat-label {
            font-size: 9px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #64748b;
            font-weight: 700;
        }
        .stat-val {
            font-size: 14px;
            font-weight: 800;
            color: #0f172a;
            margin-top: 2px;
        }
        .stat-val-highlight {
            color: #2C99D6;
        }
        .content-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }
        .content-table th {
            background-color: #0f172a;
            color: #ffffff;
            font-size: 9.5px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            padding: 7px 10px;
            text-align: left;
            border: 1px solid #0f172a;
        }
        .content-table td {
            padding: 7px 10px;
            border-bottom: 1px solid #e2e8f0;
            font-size: 10px;
        }
        .content-table tbody tr:nth-child(even) {
            background-color: #f8fafc;
        }
        .content-table td.text-right, .content-table th.text-right {
            text-align: right;
        }
        .content-table td.text-center, .content-table th.text-center {
            text-align: center;
        }
        .row-total {
            background-color: #e0f2fe !important;
            font-weight: 800;
            border-top: 2px solid #2C99D6;
            border-bottom: 2px solid #2C99D6;
        }
        .row-total td {
            font-size: 11px;
            color: #0369a1;
        }
        .footer-note {
            margin-top: 28px;
            width: 100%;
        }
        .sign-box {
            text-align: right;
            font-size: 10px;
            color: #334155;
        }
    </style>
</head>
<body>

    <!-- Header Dokumen Resmi -->
    <table class="header-table">
        <tr>
            <td style="width: 50%; vertical-align: middle;">
                <div class="logo-text">Garés</div>
                <div class="logo-sub">Sport Management & Venue Reservation</div>
            </td>
            <td style="width: 50%; vertical-align: middle;" class="doc-title">
                <h1>Rekapitulasi Pendapatan</h1>
                <p>Periode Laporan: <strong>{{ $periodeText }}</strong></p>
                <p>Waktu Cetak: {{ \Carbon\Carbon::now()->locale('id')->isoFormat('D MMMM Y, HH:mm') }} WIB</p>
            </td>
        </tr>
    </table>

    <!-- Ringkasan Metrik -->
    <div class="info-card">
        <table class="info-table">
            <tr>
                <td style="width: 50%;">
                    <div class="stat-label">Total Semua Pendapatan Lunas</div>
                    <div class="stat-val stat-val-highlight">Rp {{ number_format($totalPendapatan, 0, ',', '.') }}</div>
                </td>
                <td style="width: 50%;">
                    <div class="stat-label">Total Transaksi Reservasi</div>
                    <div class="stat-val">{{ number_format($totalTransaksi, 0, ',', '.') }} Reservasi</div>
                </td>
            </tr>
        </table>
    </div>

    <!-- Tabel Rincian Breakdown per GOR & Court -->
    <table class="content-table">
        <thead>
            <tr>
                <th class="text-center" style="width: 5%;">No</th>
                <th style="width: 35%;">Lapangan / GOR</th>
                <th style="width: 25%;">Court</th>
                <th class="text-center" style="width: 15%;">Jumlah Booking</th>
                <th class="text-right" style="width: 20%;">Nominal Pendapatan</th>
            </tr>
        </thead>
        <tbody>
            @php $no = 1; @endphp
            @forelse($courtBreakdown as $c)
                <tr>
                    <td class="text-center">{{ $no++ }}</td>
                    <td><strong>{{ $c->nama_gor }}</strong></td>
                    <td>{{ $c->nama_court }}</td>
                    <td class="text-center">{{ number_format($c->total_booking, 0, ',', '.') }} Booking</td>
                    <td class="text-right font-mono">Rp {{ number_format($c->total_pendapatan, 0, ',', '.') }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" class="text-center" style="padding: 16px; color: #94a3b8;">Tidak ada data transaksi lunas pada periode ini.</td>
                </tr>
            @endforelse
            <!-- Total Row -->
            <tr class="row-total">
                <td colspan="3" style="text-align: left; padding-left: 14px;">TOTAL KESELURUHAN</td>
                <td class="text-center">{{ number_format($totalTransaksi, 0, ',', '.') }} Booking</td>
                <td class="text-right">Rp {{ number_format($totalPendapatan, 0, ',', '.') }}</td>
            </tr>
        </tbody>
    </table>

    <!-- Catatan & Pengesahan Dokumen -->
    <table class="footer-note">
        <tr>
            <td style="width: 60%; vertical-align: top; font-size: 9px; color: #64748b;">
                * Laporan ini dihasilkan secara otomatis oleh sistem administrasi Garés.<br>
                * Data terverifikasi dan tercatat pada TiDB Audit Log Garés Sport Management.
            </td>
            <td style="width: 40%; vertical-align: top;" class="sign-box">
                <p>Jakarta, {{ \Carbon\Carbon::now()->locale('id')->isoFormat('D MMMM Y') }}</p>
                <p style="margin-top: 4px; font-weight: 700;">Administrasi Keuangan Garés</p>
                <div style="height: 40px;"></div>
                <p style="font-size: 9px; color: #94a3b8;">( Dokumen Resmi Digital )</p>
            </td>
        </tr>
    </table>

</body>
</html>