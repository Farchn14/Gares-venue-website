<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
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
     * Proses Registrasi akun baru (khusus Penyewa).
     */
    public function register(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'email', 'max:120', 'unique:users,email'],
            'no_hp' => ['required', 'string', 'max:25'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
            'setuju' => ['accepted'],
        ], [
            'nama.required' => 'Nama lengkap wajib diisi.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email ini sudah terdaftar di Garés.',
            'no_hp.required' => 'Nomor HP wajib diisi.',
            'password.required' => 'Kata sandi wajib diisi.',
            'password.min' => 'Kata sandi minimal 6 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
            'setuju.accepted' => 'Anda wajib menyetujui syarat & ketentuan Garés.',
        ]);

        // Generate username unik dari nama / email
        $baseUsername = Str::slug(explode('@', $validated['email'])[0], '_');
        $username = $baseUsername;
        $counter = 1;

        while (User::where('username', $username)->exists()) {
            $username = "{$baseUsername}_{$counter}";
            $counter++;
        }

        $user = User::create([
            'nama' => $validated['nama'],
            'username' => $username,
            'email' => $validated['email'],
            'email_verified_at' => now(),
            'no_hp' => $validated['no_hp'],
            'password' => Hash::make($validated['password']),
            'role' => User::ROLE_PENYEWA,
            'gor_kode' => null,
        ]);

        AuditLog::catat(
            $user->id,
            User::ROLE_PENYEWA,
            'REGISTER',
            "Penyewa baru {$user->nama} ({$user->username}) berhasil mendaftar akun.",
            $request->ip()
        );

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('beranda')
            ->with('success', "Selamat datang di Garés, {$user->nama}! Akun Anda telah aktif.");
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

        try {
            $socialUser = Socialite::driver($provider)->user();
        } catch (\Throwable $e) {
            return redirect()->route('login')->with('error', "Gagal masuk via " . ucfirst($provider) . ": " . $e->getMessage());
        }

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

        Auth::login($newUser);
        $request->session()->regenerate();

        return redirect()->route('beranda')->with('success', "Akun Garés Anda berhasil dibuat via " . ucfirst($provider) . "! Selamat berolahraga.");
    }

    /**
     * Arahkan user otomatis setelah login sesuai role.
     */
    protected function redirectAfterLogin(User $user): RedirectResponse
    {
        return match ($user->role) {
            User::ROLE_ADMIN => redirect()->intended(route('admin.dashboard')),
            User::ROLE_PETUGAS => redirect()->intended(route('petugas.dashboard')),
            default => redirect()->intended(route('beranda')),
        };
    }
}
