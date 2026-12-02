<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ ($isWelcome ?? false) ? 'Selamat Datang di Garés' : 'Pemberitahuan Masuk Akun Garés' }}</title>
</head>
<body style="margin: 0; padding: 24px; background-color: #F8FAFC; font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif; color: #1e293b;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width: 520px; margin: 0 auto; background-color: #ffffff; border-radius: 20px; overflow: hidden; border: 1px solid #e2e8f0; box-shadow: 0 4px 16px rgba(0,0,0,0.04);">
        <tr>
            <td style="padding: 24px 32px; background: linear-gradient(135deg, #2C99D6 0%, #1a7bb2 100%); text-align: center;">
                <h1 style="margin: 0; font-size: 24px; font-weight: 800; color: #ffffff;">Garés</h1>
                <p style="margin: 4px 0 0; font-size: 11px; color: #e0f2fe; text-transform: uppercase;">{{ ($isWelcome ?? false) ? 'Selamat Datang di Garés' : 'Notifikasi Keamanan Akun' }}</p>
            </td>
        </tr>
        <tr>
            <td style="padding: 28px 32px;">
                <h2 style="margin: 0 0 12px; font-size: 18px; font-weight: 800; color: #0f172a;">Halo, {{ $user->nama }}!</h2>
                <p style="margin: 0 0 16px; font-size: 13px; color: #64748b; line-height: 1.5;">
                    {{ ($isWelcome ?? false) ? 'Akun Garés Anda telah dibuat. Simpan informasi akun Anda dengan aman dan selesaikan verifikasi email untuk mulai melakukan reservasi.' : 'Kami mendeteksi aktivitas masuk (login) ke akun Garés.' }}
                </p>

                <div style="background-color: #F8FAFC; border-radius: 12px; padding: 16px; font-size: 12px; color: #334155; border: 1px solid #e2e8f0;">
                    <p style="margin: 0 0 8px;"><strong>{{ ($isWelcome ?? false) ? 'Waktu Pendaftaran' : 'Waktu Masuk' }}:</strong> {{ $waktuLogin }}</p>
                    <p style="margin: 0 0 8px;"><strong>Alamat IP:</strong> {{ $ipAddress }}</p>
                    <p style="margin: 0;"><strong>Role:</strong> {{ ucfirst($user->role) }}</p>
                </div>

                <p style="margin: 18px 0 0; font-size: 12px; color: #94a3b8; line-height: 1.5;">
                    {{ ($isWelcome ?? false) ? 'Jika Anda tidak membuat akun ini, abaikan email ini atau hubungi tim bantuan Garés.' : 'Jika Anda tidak merasa melakukan aktivitas ini, segera ganti kata sandi atau hubungi tim bantuan Garés.' }}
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
