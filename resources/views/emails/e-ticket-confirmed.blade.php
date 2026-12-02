<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>E-Ticket Resmi Garés</title>
</head>
<body style="margin: 0; padding: 24px; background-color: #F8FAFC; font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif; color: #1e293b;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width: 580px; margin: 0 auto; background-color: #ffffff; border-radius: 20px; overflow: hidden; border: 1px solid #e2e8f0; box-shadow: 0 4px 16px rgba(0,0,0,0.04);">
        <!-- Header Brand -->
        <tr>
            <td style="padding: 28px 32px; background: linear-gradient(135deg, #2C99D6 0%, #1a7bb2 100%); text-align: center;">
                <h1 style="margin: 0; font-size: 26px; font-weight: 800; color: #ffffff; letter-spacing: -0.5px;">Garés</h1>
                <p style="margin: 4px 0 0; font-size: 12px; color: #e0f2fe; letter-spacing: 0.5px; text-transform: uppercase;">Sistem Reservasi Lapangan Olahraga</p>
            </td>
        </tr>

        <!-- Status Lencana -->
        <tr>
            <td style="padding: 24px 32px 12px; text-align: center;">
                <div style="display: inline-block; padding: 6px 16px; background-color: #ecfdf5; color: #047857; font-size: 11px; font-weight: 700; border-radius: 9999px; text-transform: uppercase; letter-spacing: 0.5px; border: 1px solid #a7f3d0;">
                    ✓ E-Ticket Terkonfirmasi &amp; Siap Check-in
                </div>
                <h2 style="margin: 16px 0 6px; font-size: 20px; font-weight: 800; color: #0f172a;">Jadwal Olahraga Anda Telah Disetujui!</h2>
                <p style="margin: 0; font-size: 13px; color: #64748b; line-height: 1.5;">
                    Halo <strong>{{ $booking->nama_pemesan }}</strong>, pembayaran Anda telah diverifikasi dan pesanan Anda telah resmi dikonfirmasi oleh petugas venue.
                </p>
            </td>
        </tr>

        <!-- QR Code & Barcode Box -->
        <tr>
            <td style="padding: 16px 32px; text-align: center;">
                <div style="background-color: #F8FAFC; border: 2px dashed #2C99D6; border-radius: 16px; padding: 24px; display: inline-block; width: 85%;">
                    <p style="margin: 0 0 12px; font-size: 11px; font-weight: 700; color: #64748b; text-transform: uppercase; letter-spacing: 1px;">
                        Pindai Barcode / QR Code Ini di Venue
                    </p>

                    <!-- QR Code Image -->
                    <div style="margin: 0 auto; width: 180px; height: 180px; background-color: #ffffff; padding: 8px; border-radius: 12px; border: 1px solid #cbd5e1;">
                        <img src="{{ $qrCodeUrl }}" alt="QR Code E-Ticket" width="180" height="180" style="display: block; width: 100%; height: auto;" />
                    </div>

                    <!-- Kode Teks -->
                    <div style="margin-top: 14px;">
                        <span style="font-family: monospace; font-size: 18px; font-weight: 800; color: #2C99D6; letter-spacing: 1px;">
                            {{ $booking->kode_e_ticket ?? $booking->kode_booking }}
                        </span>
                    </div>

                    <!-- Barcode PNG via HTTPS agar aman ditampilkan di Gmail -->
                    <div style="margin-top: 14px; max-width: 320px; margin-left: auto; margin-right: auto; overflow: hidden;">
                        <img src="{{ $barcodeImageUrl }}" alt="Barcode E-Ticket" width="320" height="90" style="display: block; width: 100%; height: auto; background-color: #ffffff;" />
                    </div>
                </div>
            </td>
        </tr>

        <!-- Rincian Pesanan -->
        <tr>
            <td style="padding: 12px 32px 24px;">
                <table width="100%" cellspacing="0" cellpadding="10" style="font-size: 13px; border-collapse: collapse; background-color: #ffffff; border-radius: 12px; border: 1px solid #f1f5f9;">
                    <tr style="border-bottom: 1px solid #f1f5f9;">
                        <td style="color: #64748b; font-weight: 500; width: 40%;">Kode Booking</td>
                        <td style="color: #0f172a; font-weight: 700; text-align: right; font-family: monospace;">{{ $booking->kode_booking }}</td>
                    </tr>
                    <tr style="border-bottom: 1px solid #f1f5f9;">
                        <td style="color: #64748b; font-weight: 500;">Venue / GOR</td>
                        <td style="color: #0f172a; font-weight: 700; text-align: right;">{{ $booking->lapangan->nama_gor }}</td>
                    </tr>
                    <tr style="border-bottom: 1px solid #f1f5f9;">
                        <td style="color: #64748b; font-weight: 500;">Court / Lapangan</td>
                        <td style="color: #0f172a; font-weight: 700; text-align: right;">{{ $booking->lapangan->nama_court }}</td>
                    </tr>
                    <tr style="border-bottom: 1px solid #f1f5f9;">
                        <td style="color: #64748b; font-weight: 500;">Tanggal Bermain</td>
                        <td style="color: #0f172a; font-weight: 700; text-align: right;">
                            {{ \Carbon\Carbon::parse($booking->tanggal)->locale('id')->isoFormat('dddd, D MMMM Y') }}
                        </td>
                    </tr>
                    <tr style="border-bottom: 1px solid #f1f5f9;">
                        <td style="color: #64748b; font-weight: 500;">Waktu Sesi</td>
                        <td style="color: #0f172a; font-weight: 700; text-align: right;">
                            {{ substr($booking->jam_mulai, 0, 5) }} - {{ substr($booking->jam_selesai, 0, 5) }} WIB
                        </td>
                    </tr>
                    <tr style="border-bottom: 1px solid #f1f5f9;">
                        <td style="color: #64748b; font-weight: 500;">Total Pembayaran</td>
                        <td style="color: #2C99D6; font-weight: 800; font-size: 15px; text-align: right;">
                            Rp {{ number_format($booking->total_harga, 0, ',', '.') }} (Lunas)
                        </td>
                    </tr>
                    <tr>
                        <td style="color: #64748b; font-weight: 500;">Metode Pembayaran</td>
                        <td style="color: #0f172a; font-weight: 600; text-align: right; text-transform: uppercase;">
                            {{ $booking->metode_pembayaran ?? 'Online' }}
                        </td>
                    </tr>
                </table>
            </td>
        </tr>

        <!-- Panduan & Ketentuan -->
        <tr>
            <td style="padding: 0 32px 28px;">
                <div style="background-color: #f8fafc; border-radius: 12px; padding: 16px; font-size: 12px; color: #475569; line-height: 1.6;">
                    <p style="margin: 0 0 6px; font-weight: 700; color: #1e293b;">Panduan Check-in di Venue:</p>
                    <ul style="margin: 0; padding-left: 18px;">
                        <li>Tunjukkan QR Code atau Barcode pada email ini kepada petugas saat tiba di venue.</li>
                        <li>Petugas akan memindai tiket untuk verifikasi check-in langsung.</li>
                        <li>Tiket otomatis hangus jika tidak hadir di hari H dan belum di-scan petugas.</li>
                        <li>Setelah sesi selesai, Anda dapat memberikan ulasan dan rating di halaman Garés.</li>
                        <li style="color: #2C99D6; font-weight: 600;">File dokumen E-Ticket resmi dalam format PDF juga telah dilampirkan langsung pada email ini untuk kemudahan penyimpanan offline.</li>
                    </ul>
                </div>
            </td>
        </tr>

        <!-- Footer -->
        <tr>
            <td style="padding: 20px 32px; background-color: #f1f5f9; text-align: center; font-size: 11px; color: #64748b; border-top: 1px solid #e2e8f0;">
                <p style="margin: 0 0 4px;">Email ini dibuat otomatis oleh Sistem Reservasi Lapangan Garés.</p>
                <p style="margin: 0;">Butuh bantuan darurat? Hubungi CS Garés: <strong>0811-2233-4455</strong> atau email: <strong>cs@gares.id</strong></p>
            </td>
        </tr>
    </table>
</body>
</html>
