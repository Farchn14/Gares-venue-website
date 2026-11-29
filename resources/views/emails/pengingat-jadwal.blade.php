<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pengingat Jadwal Bermain — Garés</title>
</head>
<body style="margin: 0; padding: 24px; background-color: #F8FAFC; font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif; color: #1e293b;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width: 540px; margin: 0 auto; background-color: #ffffff; border-radius: 20px; overflow: hidden; border: 1px solid #e2e8f0; box-shadow: 0 4px 16px rgba(0,0,0,0.04);">
        <tr>
            <td style="padding: 24px 32px; background: linear-gradient(135deg, #2C99D6 0%, #1a7bb2 100%); text-align: center;">
                <h1 style="margin: 0; font-size: 24px; font-weight: 800; color: #ffffff;">Garés</h1>
                <p style="margin: 4px 0 0; font-size: 11px; color: #e0f2fe; text-transform: uppercase;">Pengingat Jadwal Reservasi</p>
            </td>
        </tr>
        <tr>
            <td style="padding: 28px 32px;">
                <div style="display: inline-block; padding: 4px 14px; background-color: #f0f9ff; color: #0284c7; font-size: 11px; font-weight: 700; border-radius: 9999px; margin-bottom: 12px; border: 1px solid #bae6fd;">
                    ⏰ {{ $tipePengingat === 'h1' ? 'Jadwal Bermain Besok' : 'Sesi Bermain Segera Dimulai (~60-90 Menit)' }}
                </div>
                <h2 style="margin: 0 0 12px; font-size: 18px; font-weight: 800; color: #0f172a;">Halo, {{ $booking->nama_pemesan }}!</h2>
                <p style="margin: 0 0 16px; font-size: 13px; color: #64748b; line-height: 1.5;">
                    Jangan lupa, Anda memiliki jadwal sewa lapangan di <strong>{{ $booking->lapangan->nama_gor }}</strong>:
                </p>

                <div style="background-color: #F8FAFC; border-radius: 14px; padding: 18px; font-size: 13px; color: #334155; border: 1px solid #e2e8f0; margin-bottom: 20px;">
                    <p style="margin: 0 0 8px;"><strong>Court:</strong> {{ $booking->lapangan->nama_court }}</p>
                    <p style="margin: 0 0 8px;"><strong>Tanggal:</strong> {{ \Carbon\Carbon::parse($booking->tanggal)->locale('id')->isoFormat('dddd, D MMMM Y') }}</p>
                    <p style="margin: 0 0 8px;"><strong>Jam Sesi:</strong> {{ substr($booking->jam_mulai, 0, 5) }} - {{ substr($booking->jam_selesai, 0, 5) }} WIB</p>
                    <p style="margin: 0;"><strong>Kode Tiket:</strong> <span style="font-family: monospace; font-weight: 700; color: #2C99D6;">{{ $booking->kode_e_ticket ?? $booking->kode_booking }}</span></p>
                </div>

                <div style="text-align: center; margin: 16px 0;">
                    <p style="margin: 0 0 8px; font-size: 11px; font-weight: 700; color: #64748b; text-transform: uppercase;">Barcode Check-in Anda</p>
                    <img src="{{ $qrCodeUrl }}" alt="QR Code" width="160" height="160" style="display: inline-block; border-radius: 10px; border: 1px solid #cbd5e1; padding: 4px;" />
                </div>

                <p style="margin: 16px 0 0; font-size: 12px; color: #64748b; line-height: 1.5;">
                    Harap tiba di venue 10-15 menit sebelum sesi dimulai dan tunjukkan barcode kepada petugas untuk pemindaian check-in.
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
