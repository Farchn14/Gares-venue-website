<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Terima Kasih — Garés</title>
</head>
<body style="margin: 0; padding: 24px; background-color: #F8FAFC; font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif; color: #1e293b;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width: 520px; margin: 0 auto; background-color: #ffffff; border-radius: 20px; overflow: hidden; border: 1px solid #e2e8f0; box-shadow: 0 4px 16px rgba(0,0,0,0.04);">
        <tr>
            <td style="padding: 24px 32px; background: linear-gradient(135deg, #2C99D6 0%, #1a7bb2 100%); text-align: center;">
                <h1 style="margin: 0; font-size: 24px; font-weight: 800; color: #ffffff;">Garés</h1>
                <p style="margin: 4px 0 0; font-size: 11px; color: #e0f2fe; text-transform: uppercase;">Terima Kasih Atas Kunjungan Anda</p>
            </td>
        </tr>
        <tr>
            <td style="padding: 28px 32px;">
                <h2 style="margin: 0 0 12px; font-size: 18px; font-weight: 800; color: #0f172a;">Halo, {{ $booking->nama_pemesan }}!</h2>
                <p style="margin: 0 0 16px; font-size: 13px; color: #64748b; line-height: 1.5;">
                    Terima kasih telah berolahraga di <strong>{{ $booking->lapangan->nama_gor }}</strong> ({{ $booking->lapangan->nama_court }}) pada sesi <strong>{{ substr($booking->jam_mulai, 0, 5) }} - {{ substr($booking->jam_selesai, 0, 5) }} WIB</strong>.
                </p>

                <div style="background-color: #f0fdf4; border: 1px solid #bbf7d0; border-radius: 12px; padding: 18px; text-align: center; margin: 20px 0;">
                    <p style="margin: 0 0 12px; font-size: 13px; font-weight: 700; color: #166534;">Bagaimana pengalaman bermain Anda di court ini?</p>
                    <a href="{{ $reviewUrl }}" style="display: inline-block; padding: 10px 24px; background-color: #2C99D6; color: #ffffff; font-size: 12px; font-weight: 700; text-decoration: none; border-radius: 12px; box-shadow: 0 2px 6px rgba(44,153,214,0.3);">
                        Tulis Ulasan &amp; Rating Lapangan
                    </a>
                </div>

                <p style="margin: 0; font-size: 12px; color: #94a3b8; line-height: 1.5;">
                    Ulasan Anda sangat berharga bagi pengelola venue dan komunitas pecinta olahraga lainnya di Garés.
                </p>
            </td>
        </tr>
        <tr>
            <td style="padding: 16px 32px; background-color: #f8fafc; text-align: center; font-size: 11px; color: #64748b; border-top: 1px solid #e2e8f0;">
                <p style="margin: 0;">Garés — Reservasi Lapangan Olahraga Tanpa Ribet</p>
            </td>
        </tr>
    </table>
</body>
</html>
