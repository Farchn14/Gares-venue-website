<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\Lapangan;
use App\Models\User;
use App\Services\BrevoMailService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;

class AuthController extends Controller
{
    /**
     * Tampilkan halaman autentikasi terpadu (Split-Screen Sliding Overlay).
     */
    public function showAuth(Request $request)
    {
        if (Auth::check()) {
            return $this->redirectAfterLogin(Auth::user());
        }

        $mode = $request->query('mode', 'login');
        if (session('auth_mode')) {
            $mode = session('auth_mode');
        } elseif ($request->old('form_type') === 'register' || $request->session()->has('errors')) {
            // Jika ada error pada input register, buka sisi register
            if ($request->old('nama') || $request->old('no_hp') || $request->old('form_type') === 'register') {
                $mode = 'register';
            }
        }

        return view('auth.index', compact('mode'));
    }

    /**
     * Proses Login akun.
     */
    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ], [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'password.required' => 'Kata sandi wajib diisi.',
        ]);

        $remember = $request->boolean('remember');

        if (Auth::attempt($credentials, $remember)) {
            $request->session()->regenerate();

            /** @var User $user */
            $user = Auth::user();

            AuditLog::catat(
                $user->id,
                $user->role,
                'LOGIN',
                "Pengguna {$user->nama} ({$user->role}) berhasil masuk ke sistem.",
                $request->ip()
            );

            // Penyewa lama tidak menerima email login. Login staf diberitahukan ke admin saja.
            if (in_array($user->role, [User::ROLE_ADMIN, User::ROLE_PETUGAS], true)
                && Cache::add('staff_login_mail_' . $user->id, true, now()->addHours(12))) {
                if (app(BrevoMailService::class)->sendView(
                    config('mail.admin_notification_email'),
                    "Notifikasi keamanan login staf Garés — {$user->nama}",
                    'emails.sambutan-login',
                    [
                        'user' => $user,
                        'waktuLogin' => Carbon::now('Asia/Jakarta')->locale('id')->isoFormat('dddd, D MMMM Y - HH:mm') . ' WIB',
                        'ipAddress' => $request->ip(),
                        'isWelcome' => false,
                    ],
                )) {
                    AuditLog::catat(
                        $user->id,
                        $user->role,
                        'EMAIL_KEAMANAN_LOGIN_STAF',
                        'Notifikasi keamanan login staf berhasil dikirim ke email admin.',
                        $request->ip()
                    );
                }
            }

            return $this->redirectAfterLogin($user)
                ->with('success', "Selamat datang kembali, {$user->nama}!");
        }

        return back()
            ->withInput($request->only('email', 'remember'))
            ->withErrors([
                'email' => 'Email atau kata sandi yang Anda masukkan tidak sesuai.',
            ]);
    }

    /**
     * Proses Registrasi akun baru (khusus Penyewa) dengan Verifikasi 2 Langkah.
     */
    public function register(Request $request): RedirectResponse
    {
        // Normalisasi awal nomor HP untuk keperluan pengecekan akun unverified
        $rawNoHp = trim((string) $request->input('no_hp', ''));
        $normalizedHp = $rawNoHp;
        if (str_starts_with($normalizedHp, '+62')) {
            $normalizedHp = '0' . substr($normalizedHp, 3);
        } elseif (str_starts_with($normalizedHp, '62')) {
            $normalizedHp = '0' . substr($normalizedHp, 2);
        }

        $incomingEmail = trim(strtolower((string) $request->input('email', '')));

        // Ketentuan: Jika ada pendaftaran sebelumnya yang belum terverifikasi penuh (belum selesai OTP),
        // bersihkan data unverified tersebut agar nomor HP dan email tidak terkunci/error duplikat.
        if ($normalizedHp !== '') {
            $unverifiedPhoneUsers = User::where(function ($q) use ($normalizedHp, $rawNoHp) {
                $q->where('no_hp', $normalizedHp);
                if ($rawNoHp !== $normalizedHp && $rawNoHp !== '') {
                    $q->orWhere('no_hp', $rawNoHp);
                }
            })->get();

            foreach ($unverifiedPhoneUsers as $oldUser) {
                if ($oldUser->isPenyewa() && !$oldUser->isFullyVerified()) {
                    AuditLog::catat(
                        null,
                        User::ROLE_PENYEWA,
                        'CLEANUP_UNVERIFIED_REGISTRATION',
                        "Data pendaftaran belum terverifikasi nomor {$oldUser->no_hp} ({$oldUser->email}) dibersihkan untuk registrasi baru.",
                        $request->ip()
                    );
                    $oldUser->delete();
                }
            }
        }

        if ($incomingEmail !== '') {
            $unverifiedEmailUsers = User::where('email', $incomingEmail)->get();
            foreach ($unverifiedEmailUsers as $oldEmailUser) {
                if ($oldEmailUser->isPenyewa() && !$oldEmailUser->isFullyVerified()) {
                    AuditLog::catat(
                        null,
                        User::ROLE_PENYEWA,
                        'CLEANUP_UNVERIFIED_REGISTRATION',
                        "Data pendaftaran belum terverifikasi email {$oldEmailUser->email} dibersihkan untuk registrasi baru.",
                        $request->ip()
                    );
                    $oldEmailUser->delete();
                }
            }
        }

        if ($normalizedHp !== '') {
            $request->merge(['no_hp' => $normalizedHp]);
        }

        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'email', 'max:120', 'unique:users,email'],
            'no_hp' => ['required', 'string', 'regex:/^(?:\+62|62|0)8[1-9][0-9]{7,11}$/', 'unique:users,no_hp'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
            'setuju' => ['accepted'],
        ], [
            'nama.required' => 'Nama lengkap wajib diisi.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email ini sudah terdaftar di Garés.',
            'no_hp.required' => 'Nomor HP wajib diisi.',
            'no_hp.regex' => 'Format nomor HP tidak valid (harus nomor Indonesia berawalan 08 / +628 / 628 dengan 10-14 digit).',
            'no_hp.unique' => 'Nomor HP ini sudah terdaftar di Garés.',
            'password.required' => 'Kata sandi wajib diisi.',
            'password.min' => 'Kata sandi minimal 6 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
            'setuju.accepted' => 'Anda wajib menyetujui syarat & ketentuan Garés.',
        ]);

        $noHp = $validated['no_hp'];

        // Generate username unik dari nama / email
        $baseUsername = Str::slug(explode('@', $validated['email'])[0], '_');
        $username = $baseUsername;
        $counter = 1;

        while (User::where('username', $username)->exists()) {
            $username = "{$baseUsername}_{$counter}";
            $counter++;
        }

        // Generate kode OTP 6 digit untuk Email (verifikasi email tanpa OTP telepon berbayar)
        $emailOtp = (string) rand(100000, 999999);
        $otpExpiresAt = Carbon::now()->addMinutes(15);

        $user = User::create([
            'nama' => $validated['nama'],
            'username' => $username,
            'email' => $validated['email'],
            'email_verified_at' => null,
            'email_otp' => $emailOtp,
            'phone_otp' => null,
            'otp_expires_at' => $otpExpiresAt,
            'phone_verified_at' => null,
            'no_hp' => $noHp,
            'password' => Hash::make($validated['password']),
            'role' => User::ROLE_PENYEWA,
            'gor_kode' => null,
        ]);

        AuditLog::catat(
            $user->id,
            User::ROLE_PENYEWA,
            'REGISTER_2_LANGKAH',
            "Penyewa baru {$user->nama} mendaftar. Menunggu verifikasi kode OTP email ({$user->email}).",
            $request->ip()
        );

        // Kirim OTP melalui Brevo tanpa menghentikan pendaftaran ketika layanan email gagal.
        $mailTerkirim = app(BrevoMailService::class)->sendView(
            $user->email,
            'Kode verifikasi akun Garés',
            'emails.verifikasi-otp',
            compact('user') + ['otp' => $emailOtp],
        );
        $mailErrorMsg = null;

        if ($mailTerkirim) {
            AuditLog::catat(
                $user->id,
                User::ROLE_PENYEWA,
                'EMAIL_OTP_TERKIRIM',
                "Kode OTP verifikasi email berhasil dikirim ke {$user->email}",
                $request->ip()
            );
        } else {
            $mailErrorMsg = 'layanan email sedang tidak tersedia';
            Log::warning("Gagal mengirim email OTP verifikasi untuk {$user->email}.");
            AuditLog::catat(
                $user->id,
                User::ROLE_PENYEWA,
                'EMAIL_OTP_GAGAL',
                "Gagal mengirim email OTP ke {$user->email}.",
                $request->ip()
            );
        }

        if ($user->wasRecentlyCreated) {
            app(BrevoMailService::class)->sendView(
                $user->email,
                'Selamat datang di Garés',
                'emails.sambutan-login',
                [
                    'user' => $user,
                    'waktuLogin' => Carbon::now('Asia/Jakarta')->locale('id')->isoFormat('dddd, D MMMM Y - HH:mm') . ' WIB',
                    'ipAddress' => $request->ip(),
                    'isWelcome' => true,
                ],
            );
        }

        // Simpan sesi pending verifikasi
        session([
            'pending_verification_user_id' => $user->id,
        ]);

        if ($mailTerkirim) {
            return redirect()->route('auth.verifikasi')
                ->with('success', "Pendaftaran berhasil! Kode OTP verifikasi telah dikirimkan ke email Anda ({$user->email}).");
        }

        return redirect()->route('auth.verifikasi')
            ->with('warning', "Pendaftaran berhasil disimpan. Namun pengiriman email OTP mengalami kendala ({$mailErrorMsg}). Silakan periksa atau klik 'Kirim Ulang OTP'.");
    }

    /**
     * Tampilkan halaman verifikasi 2 langkah (Email & No. HP).
     */
    public function showVerifikasi(Request $request)
    {
        $userId = session('pending_verification_user_id') ?? Auth::id();
        $user = $userId ? User::find($userId) : null;

        if (!$user) {
            return redirect()->route('login')->with('info', 'Silakan masuk atau daftar akun terlebih dahulu.');
        }

        if ($user->isFullyVerified()) {
            return redirect()->route('beranda')->with('info', 'Akun Anda telah terverifikasi penuh.');
        }

        return view('auth.verifikasi', compact('user'));
    }

    /**
     * Proses verifikasi OTP Email.
     */
    public function verifikasiOtp(Request $request): RedirectResponse
    {
        $request->validate([
            'email_otp' => ['required', 'string', 'size:6'],
        ], [
            'email_otp.required' => 'Kode OTP Email wajib diisi.',
            'email_otp.size' => 'Kode OTP Email harus 6 digit angka.',
        ]);

        $userId = session('pending_verification_user_id') ?? Auth::id();
        $user = $userId ? User::find($userId) : null;

        if (!$user) {
            return redirect()->route('login')->with('error', 'Sesi verifikasi tidak ditemukan. Silakan login kembali.');
        }

        // Cek kedaluwarsa OTP
        if ($user->otp_expires_at && Carbon::now()->greaterThan($user->otp_expires_at)) {
            return back()->withInput()->withErrors([
                'email_otp' => 'Kode OTP telah kedaluwarsa. Silakan klik "Kirim Ulang OTP".',
            ]);
        }

        // Verifikasi Email OTP
        if (trim($request->email_otp) !== (string)$user->email_otp) {
            return back()->withInput()->withErrors([
                'email_otp' => 'Kode OTP Email tidak cocok atau salah.',
            ]);
        }

        // Sukses verifikasi email: aktifkan akun penuh
        $user->update([
            'email_verified_at' => Carbon::now(),
            'phone_verified_at' => Carbon::now(),
            'email_otp' => null,
            'phone_otp' => null,
            'otp_expires_at' => null,
        ]);

        AuditLog::catat(
            $user->id,
            User::ROLE_PENYEWA,
            'VERIFIKASI_2_LANGKAH_SUKSES',
            "Pengguna {$user->nama} ({$user->email}) berhasil menyelesaikan verifikasi kode OTP email.",
            $request->ip()
        );

        // Hapus session pending
        session()->forget('pending_verification_user_id');

        Auth::login($user);
        $request->session()->regenerate();

        // Jika sebelumnya ada pemesanan langsung (Bayar Sekarang) yang tertunda menunggu verifikasi,
        // lanjutkan langsung ke halaman proses pembayaran!
        if (session()->has('pending_direct_booking')) {
            $pending = session()->pull('pending_direct_booking');
            return $this->selesaikanPendingDirectBooking($user, $pending);
        }

        return redirect()->route('beranda')
            ->with('success', "Selamat, {$user->nama}! Akun Garés Anda telah aktif penuh dengan verifikasi email.");
    }

    /**
     * Kirim ulang kode OTP.
     */
    public function resendOtp(Request $request): RedirectResponse
    {
        $userId = session('pending_verification_user_id') ?? Auth::id();
        $user = $userId ? User::find($userId) : null;

        if (!$user) {
            return redirect()->route('login')->with('error', 'Sesi verifikasi tidak ditemukan. Silakan masuk kembali.');
        }

        $emailOtp = (string) rand(100000, 999999);

        $user->update([
            'email_otp' => $emailOtp,
            'phone_otp' => null,
            'otp_expires_at' => Carbon::now()->addMinutes(15),
        ]);

        $mailTerkirim = app(BrevoMailService::class)->sendView(
            $user->email,
            'Kode verifikasi akun Garés',
            'emails.verifikasi-otp',
            compact('user') + ['otp' => $emailOtp],
        );
        $mailErrorMsg = null;

        if ($mailTerkirim) {
            AuditLog::catat(
                $user->id,
                User::ROLE_PENYEWA,
                'RESEND_OTP_SUKSES',
                "Kode OTP baru berhasil dikirimkan ulang ke {$user->email}",
                $request->ip()
            );
        } else {
            $mailErrorMsg = 'layanan email sedang tidak tersedia';
            Log::warning("Gagal kirim ulang OTP email untuk {$user->email}.");
            AuditLog::catat(
                $user->id,
                User::ROLE_PENYEWA,
                'RESEND_OTP_GAGAL',
                "Gagal kirim ulang OTP email ke {$user->email}.",
                $request->ip()
            );
        }

        if ($mailTerkirim) {
            return back()->with('success', "Kode OTP baru telah berhasil dikirimkan ke email ({$user->email}).");
        }

        return back()->with('error', "Gagal mengirim kode OTP ke email ({$mailErrorMsg}). Pastikan server mail aktif.");
    }

    /**
     * Logout dari sistem.
     */
    public function logout(Request $request): RedirectResponse
    {
        if (Auth::check()) {
            /** @var User $user */
            $user = Auth::user();
            AuditLog::catat(
                $user->id,
                $user->role,
                'LOGOUT',
                "Pengguna {$user->nama} ({$user->role}) keluar dari sistem.",
                $request->ip()
            );

            Auth::logout();
        }

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')
            ->with('info', 'Anda telah berhasil keluar dari akun Garés.');
    }

    /**
     * Redirect ke penyedia OAuth (Google / Facebook).
     */
    public function redirectToProvider(string $provider): RedirectResponse
    {
        if (!in_array($provider, ['google', 'facebook'], true)) {
            abort(404, 'Provider autentikasi tidak didukung.');
        }

        $clientId = config("services.{$provider}.client_id");
        if (empty($clientId)) {
            return redirect()->route('login')->with('warning', "Fitur Login with " . ucfirst($provider) . " memerlukan kredensial di file .env. Silakan gunakan form login reguler atau hubungi admin.");
        }

        if ($provider === 'facebook') {
            return Socialite::driver('facebook')
                ->scopes(['public_profile'])
                ->fields(['name', 'first_name', 'last_name', 'email'])
                ->redirect();
        }

        return Socialite::driver($provider)->redirect();
    }

    /**
     * Menangani callback respon OAuth dari provider.
     */
    public function handleProviderCallback(string $provider, Request $request): RedirectResponse
    {
        if (!in_array($provider, ['google', 'facebook'], true)) {
            abort(404, 'Provider tidak didukung.');
        }

        if ($request->has('error') || ! $request->has('code')) {
            return redirect()->route('login')->with('info', 'Login dibatalkan.');
        }

        try {
            $socialUser = Socialite::driver($provider)->user();

            $email = $socialUser->getEmail();

            // Tangani kasus Facebook atau provider yang tidak mengembalikan email secara aman
            if (empty($email)) {
                $providerId = $socialUser->getId();
                $email = "{$provider}_{$providerId}@oauth.gares.id";
            }

            $user = User::where('email', $email)->first();

            if ($user) {
                // Tolak jika email terdaftar sebagai admin atau petugas
                if ($user->role !== User::ROLE_PENYEWA) {
                    return redirect()->route('login')->with('error', "Email ini terdaftar sebagai role '{$user->role}'. Autentikasi sosial hanya diperbolehkan untuk akun Penyewa.");
                }

                Auth::login($user);
                $request->session()->regenerate();

                AuditLog::catat(
                    $user->id,
                    User::ROLE_PENYEWA,
                    'LOGIN_OAUTH',
                    "Penyewa {$user->nama} berhasil masuk melalui " . ucfirst($provider) . ".",
                    $request->ip()
                );

                return redirect()->route('beranda')->with('success', "Selamat datang kembali, {$user->nama}!");
            }

            // Akun belum ada, otomatis buatkan akun Penyewa baru
            $nama = $socialUser->getName() ?? $socialUser->getNickname() ?? 'Pengguna ' . ucfirst($provider);
            $baseUsername = Str::slug($socialUser->getNickname() ?: explode('@', $email)[0], '_');
            $username = $baseUsername ?: 'user_' . Str::random(6);
            $counter = 1;

            while (User::where('username', $username)->exists()) {
                $username = "{$baseUsername}_{$counter}";
                $counter++;
            }

            $newUser = User::create([
                'nama' => $nama,
                'username' => $username,
                'email' => $email,
                'email_verified_at' => now(),
                'no_hp' => null,
                'password' => Hash::make(Str::random(32)),
                'role' => User::ROLE_PENYEWA,
                'gor_kode' => null,
            ]);

            AuditLog::catat(
                $newUser->id,
                User::ROLE_PENYEWA,
                'REGISTER_OAUTH',
                "Penyewa baru {$newUser->nama} mendaftar melalui akun " . ucfirst($provider) . ".",
                $request->ip()
            );

            if ($newUser->wasRecentlyCreated) {
                app(BrevoMailService::class)->sendView(
                    $newUser->email,
                    'Selamat datang di Garés',
                    'emails.sambutan-login',
                    [
                        'user' => $newUser,
                        'waktuLogin' => Carbon::now('Asia/Jakarta')->locale('id')->isoFormat('dddd, D MMMM Y - HH:mm') . ' WIB',
                        'ipAddress' => $request->ip(),
                        'isWelcome' => true,
                    ],
                );
            }

            Auth::login($newUser);
            $request->session()->regenerate();

            return redirect()->route('beranda')->with('success', "Akun Garés Anda berhasil dibuat via " . ucfirst($provider) . "! Selamat berolahraga.");
        } catch (\Exception $e) {
            Log::warning('Gagal memproses autentikasi OAuth.', [
                'provider' => $provider,
                'error' => $e->getMessage(),
            ]);

            return redirect()->route('login')
                ->with('error', 'Login via ' . ucfirst($provider) . ' tidak dapat diproses. Silakan coba lagi.');
        }
    }

    /**
     * Arahkan user otomatis setelah login sesuai role.
     */
    protected function redirectAfterLogin(User $user): RedirectResponse
    {
        if ($user->isAdmin()) {
            return redirect()->intended(route('admin.dashboard'));
        }

        if ($user->isPetugas()) {
            return redirect()->intended(route('petugas.dashboard'));
        }

        // Jika user adalah penyewa dan memiliki pemesanan langsung yang tertunda (klik Bayar Sekarang sebelum login)
        if ($user->isPenyewa() && session()->has('pending_direct_booking')) {
            $pending = session()->pull('pending_direct_booking');
            if ($user->isFullyVerified()) {
                return $this->selesaikanPendingDirectBooking($user, $pending);
            }

            session(['pending_direct_booking' => $pending]);
            return redirect()->route('auth.verifikasi')
                ->with('info', 'Harap selesaikan verifikasi 2 langkah untuk melanjutkan pembayaran pesanan Anda.');
        }

        return redirect()->intended(route('beranda'));
    }

    /**
     * Eksekusi pemesanan langsung yang tertunda ke pembayaran.
     */
    public function selesaikanPendingDirectBooking(User $user, array $pendingBooking): RedirectResponse
    {
        $lapanganId = $pendingBooking['lapangan_id'] ?? null;
        $tanggal = $pendingBooking['tanggal'] ?? null;
        $slots = $pendingBooking['slots'] ?? [];

        if (!$lapanganId || !$tanggal || empty($slots)) {
            return redirect()->route('beranda');
        }

        $lapangan = Lapangan::find($lapanganId);
        if (!$lapangan || $lapangan->status !== Lapangan::STATUS_AKTIF) {
            return redirect()->route('lapangan.index')->with('error', 'Lapangan tidak tersedia atau sedang masa pemeliharaan.');
        }

        $createdBookingIds = [];
        $now = Carbon::now('Asia/Jakarta');

        foreach ($slots as $slotItem) {
            if (str_contains($slotItem, '#')) {
                [$cId, $slotTime] = explode('#', $slotItem, 2);
                $targetCourt = Lapangan::find($cId) ?? $lapangan;
                $slotStr = $slotTime;
            } else {
                $targetCourt = $lapangan;
                $slotStr = $slotItem;
            }

            [$jamMulai, $jamSelesai] = explode('-', $slotStr);
            $jamMulai = trim($jamMulai);
            $jamSelesai = trim($jamSelesai);

            $slotStartCarbon = Carbon::parse($tanggal . ' ' . $jamMulai, 'Asia/Jakarta');
            if ($slotStartCarbon->lessThanOrEqualTo($now)) {
                continue;
            }

            $bentrok = Booking::where('lapangan_id', $targetCourt->id)
                ->where('tanggal', $tanggal)
                ->where('jam_mulai', $jamMulai . ':00')
                ->where('jam_selesai', $jamSelesai . ':00')
                ->whereIn('status_booking', [Booking::STATUS_MENUNGGU, Booking::STATUS_TERKONFIRMASI])
                ->exists();

            if ($bentrok) {
                continue;
            }

            $harga = $targetCourt->hitungTarif($tanggal, $jamMulai) ?? 80000;

            $booking = Booking::create([
                'kode_booking' => 'GRS-' . date('Ymd') . '-' . strtoupper(Str::random(5)),
                'kode_e_ticket' => null,
                'user_id' => $user->id,
                'petugas_id' => null,
                'lapangan_id' => $targetCourt->id,
                'tipe_booking' => Booking::TIPE_ONLINE,
                'nama_pemesan' => $user->nama,
                'email_pemesan' => $user->email,
                'no_hp_pemesan' => $user->no_hp,
                'tanggal' => $tanggal,
                'jam_mulai' => $jamMulai . ':00',
                'jam_selesai' => $jamSelesai . ':00',
                'total_harga' => $harga,
                'status_bayar' => Booking::STATUS_BAYAR_BELUM,
                'status_booking' => Booking::STATUS_MENUNGGU,
                'batas_reject_at' => Carbon::now()->addHours(2),
            ]);

            $createdBookingIds[] = $booking->id;
        }

        if (empty($createdBookingIds)) {
            return redirect()->route('lapangan.show', $lapangan)
                ->with('error', 'Slot yang dipilih tidak lagi tersedia atau telah terlewat.');
        }

        return redirect()->route('pembayaran.proses', ['booking_ids' => implode(',', $createdBookingIds)]);
    }
}
