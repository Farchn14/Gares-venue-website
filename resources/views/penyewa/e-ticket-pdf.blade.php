<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>E-Ticket Garés — {{ $booking->kode_e_ticket ?? $booking->kode_booking }}</title>
    <style>
        @page {
            margin: 24px;
        }
        body {
            font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
            color: #1e293b;
            background: #ffffff;
            margin: 0;
            padding: 24px;
            font-size: 13px;
            line-height: 1.5;
        }
        .ticket-box {
            border: 2px dashed #2C99D6;
            border-radius: 18px;
            padding: 28px;
            background: #ffffff;
            position: relative;
        }
        .header-table {
            width: 100%;
            border-bottom: 2px solid #e2e8f0;
            padding-bottom: 18px;
            margin-bottom: 22px;
        }
        .brand-title {
            font-size: 24px;
            font-weight: 800;
            color: #2C99D6;
            letter-spacing: -0.5px;
            margin: 0;
        }
        .brand-subtitle {
            font-size: 11px;
            color: #64748b;
            margin: 2px 0 0 0;
        }
        .ticket-badge {
            display: inline-block;
            background: #e0f2fe;
            color: #0284c7;
            font-weight: bold;
            font-size: 11px;
            padding: 4px 12px;
            border-radius: 999px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .qr-placeholder {
            width: 110px;
            height: 110px;
            border: 2px solid #cbd5e1;
            border-radius: 12px;
            text-align: center;
            background: #f8fafc;
            margin: 0 auto;
            padding-top: 15px;
            box-sizing: border-box;
        }
        .code-box {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 14px 18px;
            margin-bottom: 20px;
        }
        .code-label {
            font-size: 10px;
            text-transform: uppercase;
            color: #64748b;
            font-weight: bold;
            letter-spacing: 0.5px;
        }
        .code-val {
            font-size: 16px;
            font-weight: bold;
            color: #0f172a;
            font-family: monospace;
            letter-spacing: 1px;
        }
        .info-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }
        .info-table td {
            padding: 8px 12px;
            vertical-align: top;
            border-bottom: 1px solid #f1f5f9;
        }
        .info-table td.label {
            width: 32%;
            color: #64748b;
            font-weight: 600;
            font-size: 12px;
        }
        .info-table td.value {
            color: #0f172a;
            font-weight: 700;
            font-size: 12px;
        }
        .price-box {
            background: #f0fdf4;
            border: 1px solid #bbf7d0;
            border-radius: 12px;
            padding: 14px 18px;
            margin-top: 10px;
            margin-bottom: 20px;
        }
        .footer-notice {
            font-size: 10px;
            color: #64748b;
            border-top: 1px solid #e2e8f0;
            padding-top: 14px;
            margin-top: 15px;
            line-height: 1.6;
        }
        .footer-notice strong {
            color: #334155;
        }
    </style>
</head>
<body>

    <div class="ticket-box">
        <!-- Header -->
        <table class="header-table">
            <tr>
                <td style="vertical-align: middle;">
                    <h1 class="brand-title">Garés</h1>
                    <p class="brand-subtitle">Platform Reservasi Lapangan Olahraga Terpercaya</p>
                </td>
                <td style="text-align: right; vertical-align: middle;">
                    <span class="ticket-badge">E-Ticket Resmi</span>
                    <div style="font-size: 10px; color: #64748b; margin-top: 4px;">Status: <strong>Terkonfirmasi</strong></div>
                </td>
            </tr>
        </table>

        <!-- Barcode & QR Box Sesuai E-Ticket Resmi -->
        <table style="width: 100%; margin-bottom: 18px; background: #f8fafc; border: 1.5px dashed #2C99D6; border-radius: 14px; padding: 14px; text-align: center;">
            <tr>
                <td style="width: 40%; text-align: center; vertical-align: middle; padding-right: 12px; border-right: 1px dashed #cbd5e1;">
                    @if(!empty($qrCodeUrl))
                        <div style="background: #ffffff; padding: 6px; border: 1px solid #cbd5e1; border-radius: 10px; display: inline-block;">
                            <img src="{{ $qrCodeUrl }}" alt="QR Code" width="120" height="120" style="display: block;" />
                        </div>
                    @endif
                    <div style="font-size: 9px; font-weight: bold; color: #64748b; margin-top: 5px; text-transform: uppercase; letter-spacing: 0.5px;">
                        Pindai QR saat Check-in
                    </div>
                </td>
                <td style="width: 60%; text-align: center; vertical-align: middle; padding-left: 12px;">
                    <div style="font-size: 10px; text-transform: uppercase; color: #64748b; font-weight: bold; letter-spacing: 0.5px; margin-bottom: 2px;">
                        KODE E-TICKET
                    </div>
                    <div style="font-family: monospace; font-size: 18px; font-weight: 800; color: #2C99D6; letter-spacing: 1.5px; margin-bottom: 8px;">
                        {{ $booking->kode_e_ticket ?? $booking->kode_booking }}
                    </div>
                    @if(!empty($barcodeSvg))
                        <div style="margin: 0 auto; display: inline-block; max-width: 250px; overflow: hidden;">
                            {!! $barcodeSvg !!}
                        </div>
                    @endif
                    <div style="font-size: 9px; color: #94a3b8; margin-top: 4px;">
                        Tunjukkan barcode / QR ini kepada petugas venue
                    </div>
                </td>
            </tr>
        </table>

        <!-- Kode Tiket & Booking Box -->
        <table style="width: 100%; margin-bottom: 15px;">
            <tr>
                <td style="width: 50%; padding-right: 10px;">
                    <div class="code-box">
                        <div class="code-label">Kode E-Ticket</div>
                        <div class="code-val" style="color: #2C99D6;">{{ $booking->kode_e_ticket ?? 'ETK-PENDING' }}</div>
                    </div>
                </td>
                <td style="width: 50%; padding-left: 10px;">
                    <div class="code-box">
                        <div class="code-label">Kode Booking</div>
                        <div class="code-val">{{ $booking->kode_booking }}</div>
                    </div>
                </td>
            </tr>
        </table>

        <!-- Detail Data Reservasi -->
        <table class="info-table">
            <tr>
                <td class="label">Nama Pemesan</td>
                <td class="value">{{ $booking->nama_pemesan }} (@{{ $booking->user->username ?? 'user' }})</td>
            </tr>
            <tr>
                <td class="label">Email Pemesan</td>
                <td class="value">{{ $booking->email_pemesan }}</td>
            </tr>
            <tr>
                <td class="label">Nomor Kontak / WhatsApp</td>
                <td class="value">{{ $booking->no_hp_pemesan ?: ($booking->user->no_hp ?: '-') }}</td>
            </tr>
            <tr>
                <td class="label">Waktu Pemesanan</td>
                <td class="value">{{ $booking->created_at ? $booking->created_at->format('H:i, d-m-Y') : date('H:i, d-m-Y') }} WIB</td>
            </tr>
            <tr>
                <td class="label">Nama GOR / Venue</td>
                <td class="value">{{ $booking->lapangan->nama_gor ?? 'GOR Olahraga' }} ({{ $booking->lapangan->kota ?? 'Indonesia' }})</td>
            </tr>
            <tr>
                <td class="label">Court / Line yang Dipesan</td>
                <td class="value">{{ $booking->lapangan->nama_court ?? 'Court 1' }} &bull; {{ $booking->lapangan->jenisLapangan->nama ?? 'Olahraga' }}</td>
            </tr>
            <tr>
                <td class="label">Tanggal & Sesi Jadwal</td>
                <td class="value" style="color: #2C99D6;">
                    {{ $booking->tanggal ? $booking->tanggal->format('d-m-Y') : '-' }} &bull;
                    {{ substr($booking->jam_mulai, 0, 5) }} - {{ substr($booking->jam_selesai, 0, 5) }} WIB
                </td>
            </tr>
            <tr>
                <td class="label">Metode Pembayaran</td>
                <td class="value">{{ $booking->metode_pembayaran ?: 'Pembayaran Digital Garés' }} (Status: LUNAS)</td>
            </tr>
        </table>

        <!-- Rincian Total Pembayaran -->
        <div class="price-box">
            <table style="width: 100%;">
                <tr>
                    <td style="font-size: 13px; font-weight: bold; color: #166534;">Total Pembayaran Lunas</td>
                    <td style="text-align: right; font-size: 18px; font-weight: 800; color: #166534;">
                        Rp {{ number_format($booking->total_harga, 0, ',', '.') }}
                    </td>
                </tr>
            </table>
        </div>

        <!-- Ketentuan & Check-In -->
        <div class="footer-notice">
            <strong>Petunjuk Check-In & Ketentuan Venue:</strong><br>
            1. Tunjukkan E-Ticket ini (dalam bentuk file PDF digital pada HP atau cetak fisik) kepada petugas saat tiba di venue.<br>
            2. Petugas akan memindai barcode / kode E-Ticket untuk melakukan check-in resmi sebelum pemakaian lapangan.<br>
            3. Harap hadir 10-15 menit sebelum sesi dimulai dan gunakan sepatu olahraga yang sesuai (non-marking untuk indoor).<br>
            4. Bantuan & Kontak CS Darurat: Email: <strong>cs@gares.id</strong> | Telepon / WA: <strong>0811-2233-4455</strong>.
        </div>
    </div>

</body>
</html>
