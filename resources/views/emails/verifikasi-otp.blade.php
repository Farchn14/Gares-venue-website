<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verifikasi 2 Langkah Garés</title>
</head>
<body style="margin: 0; padding: 24px; background-color: #F8FAFC; font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif; color: #1e293b;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width: 520px; margin: 0 auto; background-color: #ffffff; border-radius: 20px; overflow: hidden; border: 1px solid #e2e8f0; box-shadow: 0 4px 16px rgba(0,0,0,0.04);">
        <tr>
            <td style="padding: 28px 32px; background: linear-gradient(135deg, #2C99D6 0%, #1a7bb2 100%); text-align: center;">
                <h1 style="margin: 0; font-size: 26px; font-weight: 800; color: #ffffff; letter-spacing: -0.5px;">Garés</h1>
                <p style="margin: 4px 0 0; font-size: 12px; color: #e0f2fe; text-transform: uppercase;">Verifikasi Keamanan Akun</p>
            </td>
        </tr>
        <tr>
            <td style="padding: 28px 32px; text-align: center;">
                <h2 style="margin: 0 0 10px; font-size: 18px; font-weight: 800; color: #0f172a;">Kode OTP Verifikasi Email Anda</h2>
                <p style="margin: 0 0 20px; font-size: 13px; color: #64748b; line-height: 1.5;">
                    Halo <strong>{{ $user->nama }}</strong>, gunakan 6 digit kode OTP berikut untuk menyelesaikan langkah verifikasi pendaftaran akun Garés Anda:
                </p>

                <div style="background-color: #f0f9ff; border: 2px dashed #2C99D6; border-radius: 14px; padding: 18px 24px; display: inline-block; margin-bottom: 20px;">
                    <span style="font-family: monospace; font-size: 32px; font-weight: 800; color: #0F5B85; letter-spacing: 6px;">
                        {{ $otp }}
                    </span>
                </div>

                <p style="margin: 0; font-size: 12px; color: #94a3b8;">
                    Kode ini berlaku selama 15 menit. Jangan bagikan kode ini kepada siapa pun termasuk pihak yang mengatasnamakan Garés.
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
