<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk / Daftar Akun — Garés</title>

    <link rel="icon" type="image/png" href="{{ asset('images/brand/G_LOGO.png') }}">

    <!-- Google Fonts & Remix Icon -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/remixicon@4.2.0/fonts/remixicon.css" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        /* Double Slider Desktop Styles */
        @media (min-width: 768px) {
            .auth-container.register-active .auth-slider-panel {
                transform: translateX(100%);
            }
            .auth-container.register-active .login-form-panel {
                opacity: 0;
                pointer-events: none;
                transform: translateX(30px);
            }
            .auth-container.register-active .register-form-panel {
                opacity: 1;
                pointer-events: auto;
                transform: translateX(0);
                z-index: 20;
            }
            .auth-container:not(.register-active) .register-form-panel {
                opacity: 0;
                pointer-events: none;
                transform: translateX(-30px);
            }
            .auth-container:not(.register-active) .login-form-panel {
                opacity: 1;
                pointer-events: auto;
                transform: translateX(0);
                z-index: 20;
            }
        }
        /* Mobile tab switcher */
        @media (max-width: 767px) {
            .auth-container.register-active .login-form-panel {
                display: none;
            }
            .auth-container.register-active .register-form-panel {
                display: block;
            }
            .auth-container:not(.register-active) .register-form-panel {
                display: none;
            }
            .auth-container:not(.register-active) .login-form-panel {
                display: block;
            }
            .auth-slider-panel {
                display: none;
            }
        }
    </style>
</head>
<body class="min-h-full bg-[#F8FAFC] flex flex-col justify-center items-center p-4 sm:p-6 lg:p-8 font-sans selection:bg-[#2C99D6] selection:text-white">

    <!-- Back to Home Link -->
    <div class="w-full max-w-4xl mb-4 flex items-center justify-between">
        <a href="{{ route('beranda') }}" class="inline-flex items-center gap-2 text-sm font-semibold text-slate-500 hover:text-[#2C99D6] transition-colors group">
            <i class="ri-arrow-left-line transition-transform group-hover:-translate-x-1"></i>
            <span>Kembali ke Beranda</span>
        </a>
        <div class="sm:hidden">
            <img src="{{ asset('images/brand/Logo Garés.png') }}" alt="Garés Logo" class="h-7 w-auto object-contain">
        </div>
    </div>

    <!-- Alert Notifikasi / Error Global -->
    <div class="w-full max-w-4xl mb-4">
        @if(session('success'))
            <div class="flex items-center gap-3 p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm shadow-sm">
                <i class="ri-checkbox-circle-fill text-emerald-500 text-lg"></i>
                <div class="flex-1 font-medium">{{ session('success') }}</div>
            </div>
        @endif

        @if(session('error'))
            <div class="flex items-center gap-3 p-4 rounded-2xl bg-red-50 border border-red-200 text-[#EB2F33] text-sm shadow-sm">
                <i class="ri-error-warning-fill text-[#EB2F33] text-lg"></i>
                <div class="flex-1 font-medium">{{ session('error') }}</div>
            </div>
        @endif

        @if(session('warning'))
            <div class="flex items-center gap-3 p-4 rounded-2xl bg-amber-50 border border-amber-200 text-amber-800 text-sm shadow-sm">
                <i class="ri-alert-fill text-amber-500 text-lg"></i>
                <div class="flex-1 font-medium">{{ session('warning') }}</div>
            </div>
        @endif
    </div>

    <!-- Mobile Segmented Tabs -->
    <div class="w-full max-w-md md:hidden mb-4 p-1 rounded-2xl bg-slate-200/80 flex items-center shadow-inner">
        <button type="button" id="mobile-tab-login" onclick="setAuthMode('login')" class="flex-1 py-2 rounded-xl text-xs font-bold transition-all {{ ($mode ?? 'login') === 'login' ? 'bg-[#2C99D6] text-white shadow-sm' : 'text-slate-600' }}">
            MASUK
        </button>
        <button type="button" id="mobile-tab-register" onclick="setAuthMode('register')" class="flex-1 py-2 rounded-xl text-xs font-bold transition-all {{ ($mode ?? 'login') === 'register' ? 'bg-[#2C99D6] text-white shadow-sm' : 'text-slate-600' }}">
            DAFTAR AKUN
        </button>
    </div>

    <!-- Split-Screen Auth Container -->
    <div id="auth-container" class="auth-container {{ ($mode ?? 'login') === 'register' ? 'register-active' : '' }} relative w-full max-w-4xl min-h-[660px] bg-white rounded-3xl shadow-2xl overflow-hidden border border-slate-200/80 flex flex-col md:flex-row">

        <!-- ========================================================= -->
        <!-- SISI KIRI (Register Form di desktop saat panel bergeser) -->
        <!-- ========================================================= -->
        <div class="register-form-panel auth-form-panel w-full md:w-1/2 p-6 sm:p-10 flex flex-col justify-center bg-white order-2 md:order-1 transition-all duration-500">
            <div class="max-w-sm mx-auto w-full">
                <!-- Header Form -->
                <div class="mb-5 text-center md:text-left">
                    <h2 class="text-2xl font-extrabold text-slate-800 tracking-tight">Daftar Akun Baru</h2>
                    <p class="text-xs text-slate-500 mt-1">Lengkapi data diri untuk memesan lapangan di Garés.</p>
                </div>

                <!-- Form Register -->
                <form method="POST" action="{{ route('register.post') }}" class="space-y-3.5">
                    @csrf
                    <input type="hidden" name="form_type" value="register">

                    <!-- Nama Lengkap -->
                    <div>
                        <label for="reg-nama" class="block text-xs font-bold text-slate-700 mb-1">Nama Lengkap</label>
                        <div class="relative">
                            <i class="ri-user-line absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400"></i>
                            <input type="text" id="reg-nama" name="nama" value="{{ old('form_type') === 'register' ? old('nama') : '' }}" required placeholder="Contoh: Budi Pratama"
                                   class="glass-input w-full pl-10 pr-4 py-2.5 rounded-xl text-sm {{ $errors->has('nama') ? 'border-red-400 ring-2 ring-red-100' : '' }}">
                        </div>
                        @if($errors->has('nama') && old('form_type') === 'register')
                            <p class="text-[11px] text-[#EB2F33] font-medium mt-1">{{ $errors->first('nama') }}</p>
                        @endif
                    </div>

                    <!-- Email -->
                    <div>
                        <label for="reg-email" class="block text-xs font-bold text-slate-700 mb-1">Email</label>
                        <div class="relative">
                            <i class="ri-mail-line absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400"></i>
                            <input type="email" id="reg-email" name="email" value="{{ old('form_type') === 'register' ? old('email') : '' }}" required placeholder="nama@email.com"
                                   class="glass-input w-full pl-10 pr-4 py-2.5 rounded-xl text-sm {{ $errors->has('email') ? 'border-red-400 ring-2 ring-red-100' : '' }}">
                        </div>
                        @if($errors->has('email') && old('form_type') === 'register')
                            <p class="text-[11px] text-[#EB2F33] font-medium mt-1">{{ $errors->first('email') }}</p>
                        @endif
                    </div>

                    <!-- Phone Number -->
                    <div>
                        <label for="reg-hp" class="block text-xs font-bold text-slate-700 mb-1">Nomor Telepon / WhatsApp</label>
                        <div class="relative">
                            <i class="ri-phone-line absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400"></i>
                            <input type="tel" id="reg-hp" name="no_hp" value="{{ old('form_type') === 'register' ? old('no_hp') : '' }}" required placeholder="081234567890"
                                   class="glass-input w-full pl-10 pr-4 py-2.5 rounded-xl text-sm {{ $errors->has('no_hp') ? 'border-red-400 ring-2 ring-red-100' : '' }}">
                        </div>
                        @if($errors->has('no_hp') && old('form_type') === 'register')
                            <p class="text-[11px] text-[#EB2F33] font-medium mt-1">{{ $errors->first('no_hp') }}</p>
                        @endif
                    </div>

                    <!-- Password -->
                    <div>
                        <label for="reg-pass" class="block text-xs font-bold text-slate-700 mb-1">Kata Sandi</label>
                        <div class="relative">
                            <i class="ri-lock-line absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400"></i>
                            <input type="password" id="reg-pass" name="password" required placeholder="Minimal 6 karakter"
                                   class="glass-input w-full pl-10 pr-10 py-2.5 rounded-xl text-sm {{ $errors->has('password') ? 'border-red-400 ring-2 ring-red-100' : '' }}">
                            <button type="button" onclick="window.togglePasswordVisibility('reg-pass', this)" class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 focus:outline-none p-1" title="Lihat/Sembunyikan Kata Sandi">
                                <i class="ri-eye-line text-base"></i>
                            </button>
                        </div>
                        @if($errors->has('password') && old('form_type') === 'register')
                            <p class="text-[11px] text-[#EB2F33] font-medium mt-1">{{ $errors->first('password') }}</p>
                        @endif
                    </div>

                    <!-- Confirm Password -->
                    <div>
                        <label for="reg-pass-confirm" class="block text-xs font-bold text-slate-700 mb-1">Konfirmasi Kata Sandi</label>
                        <div class="relative">
                            <i class="ri-shield-keyhole-line absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400"></i>
                            <input type="password" id="reg-pass-confirm" name="password_confirmation" data-password-match="reg-pass" required placeholder="Ulangi kata sandi"
                                   class="glass-input w-full pl-10 pr-10 py-2.5 rounded-xl text-sm">
                            <button type="button" onclick="window.togglePasswordVisibility('reg-pass-confirm', this)" class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 focus:outline-none p-1" title="Lihat/Sembunyikan Kata Sandi">
                                <i class="ri-eye-line text-base"></i>
                            </button>
                        </div>
                        <p id="reg-pass-confirm-feedback" class="text-[11px] text-[#EB2F33] font-semibold mt-1 hidden"></p>
                    </div>

                    <!-- Checkbox Setuju dan lanjutkan -->
                    <div class="pt-1">
                        <label class="flex items-start gap-2.5 cursor-pointer">
                            <input type="checkbox" name="setuju" value="1" {{ old('setuju') ? 'checked' : '' }} required
                                   class="mt-1 w-4 h-4 rounded text-[#2C99D6] border-slate-300 focus:ring-[#2C99D6]">
                            <span class="text-xs text-slate-600 leading-snug">
                                Saya setuju dan melanjutkan sesuai dengan <a href="{{ route('faq') }}" class="text-[#2C99D6] hover:underline font-semibold" target="_blank">Syarat & Ketentuan</a> Garés.
                            </span>
                        </label>
                        @if($errors->has('setuju'))
                            <p class="text-[11px] text-[#EB2F33] font-medium mt-1">{{ $errors->first('setuju') }}</p>
                        @endif
                    </div>

                    <!-- Submit Button -->
                    <button type="submit" class="w-full py-3 rounded-xl bg-[#2C99D6] hover:bg-[#2284bc] active:scale-[0.99] text-white font-bold text-sm tracking-wide shadow-md shadow-sky-200 transition-all uppercase mt-2">
                        REGISTER
                    </button>
                </form>

                <!-- Link Kembali ke Login -->
                <div class="mt-5 text-center">
                    <p class="text-xs text-slate-600">
                        Sudah punya akun?
                        <button type="button" onclick="setAuthMode('login')" class="text-[#2C99D6] font-bold hover:underline ml-1">
                            Masuk
                        </button>
                    </p>
                </div>
            </div>
        </div>

        <!-- ========================================================= -->
        <!-- SISI KANAN (Login Form di desktop secara default)        -->
        <!-- ========================================================= -->
        <div class="login-form-panel auth-form-panel w-full md:w-1/2 p-6 sm:p-10 flex flex-col justify-center bg-white order-1 md:order-2 transition-all duration-500">
            <div class="max-w-sm mx-auto w-full">
                <!-- Header Form -->
                <div class="mb-6 text-center md:text-left">
                    <div class="hidden md:block mb-3">
                        <img src="{{ asset('images/brand/Logo Garés.png') }}" alt="Garés Logo" class="h-9 w-auto object-contain">
                    </div>
                    <h2 class="text-2xl font-extrabold text-slate-800 tracking-tight">Selamat Datang!</h2>
                    <p class="text-xs text-slate-500 mt-1">Masuk dengan akun Garés Anda untuk reservasi.</p>
                </div>

                <!-- Form Login -->
                <form method="POST" action="{{ route('login.post') }}" class="space-y-4">
                    @csrf
                    <input type="hidden" name="form_type" value="login">

                    <!-- Email -->
                    <div>
                        <label for="login-email" class="block text-xs font-bold text-slate-700 mb-1">Email</label>
                        <div class="relative">
                            <i class="ri-mail-line absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400"></i>
                            <input type="email" id="login-email" name="email" value="{{ old('form_type') === 'login' || !old('form_type') ? old('email') : '' }}" required placeholder="nama@email.com"
                                   class="glass-input w-full pl-10 pr-4 py-2.5 rounded-xl text-sm {{ $errors->has('email') && old('form_type') !== 'register' ? 'border-red-400 ring-2 ring-red-100' : '' }}">
                        </div>
                        @if($errors->has('email') && old('form_type') !== 'register')
                            <p class="text-[11px] text-[#EB2F33] font-medium mt-1">{{ $errors->first('email') }}</p>
                        @endif
                    </div>

                    <!-- Password -->
                    <div>
                        <div class="flex items-center justify-between mb-1">
                            <label for="login-pass" class="block text-xs font-bold text-slate-700">Kata Sandi</label>
                        </div>
                        <div class="relative">
                            <i class="ri-lock-line absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400"></i>
                            <input type="password" id="login-pass" name="password" required placeholder="••••••••"
                                   class="glass-input w-full pl-10 pr-10 py-2.5 rounded-xl text-sm">
                            <button type="button" onclick="window.togglePasswordVisibility('login-pass', this)" class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 focus:outline-none p-1" title="Lihat/Sembunyikan Kata Sandi">
                                <i class="ri-eye-line text-base"></i>
                            </button>
                        </div>
                    </div>

                    <!-- Remember Me -->
                    <div class="flex items-center justify-between text-xs">
                        <label class="flex items-center gap-2 cursor-pointer text-slate-600">
                            <input type="checkbox" name="remember" class="w-4 h-4 rounded text-[#2C99D6] border-slate-300 focus:ring-[#2C99D6]">
                            <span>Ingat saya</span>
                        </label>
                    </div>

                    <!-- Submit Button -->
                    <button type="submit" class="w-full py-3 rounded-xl bg-[#2C99D6] hover:bg-[#2284bc] active:scale-[0.99] text-white font-bold text-sm tracking-wide shadow-md shadow-sky-200 transition-all uppercase">
                        LOGIN
                    </button>
                </form>

                <!-- Garis Pemisah (Divider) -->
                <div class="relative my-5">
                    <div class="absolute inset-0 flex items-center">
                        <div class="w-full border-t border-slate-200"></div>
                    </div>
                    <div class="relative flex justify-center text-xs">
                        <span class="px-3 bg-white text-slate-400 font-medium">atau masuk dengan</span>
                    </div>
                </div>

                <!-- Tombol Social Login (Google & Facebook) -->
                <div class="space-y-2.5">
                    <!-- Login With Google -->
                    <a href="{{ route('oauth.redirect', 'google') }}" class="w-full flex items-center justify-center gap-3 py-2.5 px-4 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs sm:text-sm font-semibold transition-all shadow-sm group">
                        <svg class="w-4 h-4" viewBox="0 0 24 24">
                            <path fill="#EA4335" d="M12 5c1.6 0 3 .6 4.1 1.7l3.1-3.1C17.3 1.8 14.8 1 12 1 7.5 1 3.7 3.6 1.9 7.3l3.7 2.9C6.5 7.4 9 5 12 5z"/>
                            <path fill="#4285F4" d="M23.5 12.3c0-.8-.1-1.7-.2-2.3H12v4.6h6.5c-.3 1.5-1.1 2.8-2.4 3.7l3.7 2.9c2.2-2 3.7-5 3.7-8.9z"/>
                            <path fill="#FBBC05" d="M5.6 14.8c-.2-.7-.4-1.5-.4-2.3s.2-1.6.4-2.3L1.9 7.3C.7 9.7 0 12.3 0 15s.7 5.3 1.9 7.7l3.7-2.9z"/>
                            <path fill="#34A853" d="M12 23c3.2 0 6-1.1 8-3l-3.7-2.9c-1.1.7-2.5 1.2-4.3 1.2-3 0-5.5-2.4-6.4-5.2L1.9 16c1.8 3.7 5.6 7 10.1 7z"/>
                        </svg>
                        <span>Login With Google</span>
                    </a>

                    <!-- Login With Facebook -->
                    <a href="{{ route('oauth.redirect', 'facebook') }}" class="w-full flex items-center justify-center gap-3 py-2.5 px-4 rounded-xl border border-slate-200 bg-[#1877F2] hover:bg-[#166fe5] text-white text-xs sm:text-sm font-semibold transition-all shadow-sm">
                        <i class="ri-facebook-fill text-base"></i>
                        <span>Login With Facebook</span>
                    </a>
                </div>

                <!-- Belum Punya Akun Link -->
                <div class="mt-6 text-center">
                    <p class="text-xs text-slate-600">
                        Belum punya akun?
                        <button type="button" onclick="setAuthMode('register')" class="text-[#2C99D6] font-bold hover:underline ml-1">
                            Daftar
                        </button>
                    </p>
                </div>
            </div>
        </div>

        <!-- ========================================================= -->
        <!-- SLIDING OVERLAY PANEL (Branding Garés di Desktop)         -->
        <!-- ========================================================= -->
        <div id="auth-overlay" class="auth-slider-panel hidden md:flex absolute top-0 left-0 w-1/2 h-full z-30 bg-gradient-to-br from-[#2C99D6] via-[#248ac2] to-[#1a6e9c] text-white p-12 flex-col justify-between shadow-2xl transition-transform duration-700 ease-in-out">
            <!-- Background Decorative Circles & Glass Accents -->
            <div class="absolute -top-16 -left-16 w-56 h-56 rounded-full bg-white/10 blur-2xl pointer-events-none"></div>
            <div class="absolute -bottom-20 -right-20 w-72 h-72 rounded-full bg-sky-300/20 blur-3xl pointer-events-none"></div>

            <!-- Top Brand Logo -->
            <div class="relative z-10 flex items-center gap-3">
                <div class="w-12 h-12 rounded-2xl bg-white/20 backdrop-blur-md border border-white/30 flex items-center justify-center shadow-lg">
                    <img src="{{ asset('images/brand/G_LOGO.png') }}" alt="G Logo" class="h-8 w-auto">
                </div>
                <div>
                    <h3 class="font-extrabold text-xl tracking-tight text-white">Garés</h3>
                    <p class="text-[11px] text-sky-100 font-medium">Sistem Reservasi Olahraga</p>
                </div>
            </div>

            <!-- Middle Sporty Graphic & Headline -->
            <div class="relative z-10 my-auto py-8">
                <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white/15 backdrop-blur-sm border border-white/20 text-xs font-semibold mb-4 text-sky-100">
                    <span class="w-2 h-2 rounded-full bg-emerald-400 animate-ping"></span>
                    <span>Reservasi Mudah & Cepat</span>
                </div>
                <h1 class="text-3xl font-extrabold leading-tight text-white mb-3">
                    Booking Lapangan Favoritmu dalam Hitungan Detik.
                </h1>
                <p class="text-sm text-sky-100/90 leading-relaxed max-w-sm">
                    Akses kalender real-time, nikmati transparansi tarif siang/malam & weekday/weekend, serta dapatkan E-Ticket QR instan.
                </p>

                <!-- Mini Stats / Feature Pills -->
                <div class="grid grid-cols-2 gap-3 mt-6">
                    <div class="p-3 rounded-2xl bg-white/10 backdrop-blur-md border border-white/15">
                        <div class="flex items-center gap-2 text-white font-bold text-sm">
                            <i class="ri-calendar-check-fill text-sky-200"></i>
                            <span>Multi-Court</span>
                        </div>
                        <p class="text-[11px] text-sky-100/80 mt-0.5">Pilih court spesifik per venue</p>
                    </div>
                    <div class="p-3 rounded-2xl bg-white/10 backdrop-blur-md border border-white/15">
                        <div class="flex items-center gap-2 text-white font-bold text-sm">
                            <i class="ri-qr-code-fill text-sky-200"></i>
                            <span>E-Ticket QR</span>
                        </div>
                        <p class="text-[11px] text-sky-100/80 mt-0.5">Scan langsung di lokasi</p>
                    </div>
                </div>
            </div>

            <!-- Bottom Disclaimer -->
            <div class="relative z-10 text-xs text-sky-100/70 border-t border-white/15 pt-4 flex items-center justify-between">
                <span>&copy; {{ date('Y') }} Garés Indonesia</span>
                <span class="flex items-center gap-1">
                    <i class="ri-shield-check-line"></i> Aman & Terverifikasi
                </span>
            </div>
        </div>

    </div>

    <!-- Quick Credentials Helper for Development/Demo -->
    <div class="w-full max-w-4xl mt-6 p-4 rounded-2xl bg-white/80 border border-slate-200 text-xs text-slate-500 shadow-sm flex flex-col sm:flex-row items-center justify-between gap-3">
        <div class="flex items-center gap-2">
            <span class="px-2 py-0.5 rounded font-bold uppercase text-[10px] bg-sky-100 text-[#2C99D6]">Akun Demo</span>
            <span>Password seluruh akun: <code class="font-bold text-slate-700 bg-slate-100 px-1 py-0.5 rounded">password</code></span>
        </div>
        <div class="flex flex-wrap items-center gap-2 text-[11px]">
            <button type="button" onclick="fillDemo('admin@gares.id')" class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 font-medium text-slate-700">Admin</button>
            <button type="button" onclick="fillDemo('petugas1.bulungan@gares.id')" class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 font-medium text-slate-700">Petugas GOR</button>
            <button type="button" onclick="fillDemo('ahmad.fauzi@gmail.com')" class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 font-medium text-slate-700">Penyewa</button>
        </div>
    </div>

    <script>
        function fillDemo(email) {
            setAuthMode('login');
            document.getElementById('login-email').value = email;
            document.getElementById('login-pass').value = 'password';
        }
    </script>
</body>
</html>
