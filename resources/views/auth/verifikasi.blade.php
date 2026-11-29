<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Verifikasi 2 Langkah — Garés</title>

    <link rel="icon" type="image/png" href="{{ asset('images/brand/G_LOGO.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/remixicon@4.2.0/fonts/remixicon.css" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-full flex flex-col justify-center items-center bg-[#F8FAFC] text-slate-800 font-sans p-4 antialiased selection:bg-[#2C99D6] selection:text-white">

    <div class="max-w-md w-full bg-white rounded-3xl p-6 sm:p-8 shadow-2xl border border-slate-200/90 space-y-6 animate-fade-in">
        <!-- Logo & Header -->
        <div class="text-center space-y-2">
            <a href="{{ route('beranda') }}" class="inline-block">
                <img src="{{ asset('images/brand/Logo Garés.png') }}" alt="Garés Logo" class="h-9 mx-auto object-contain">
            </a>
            <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-sky-50 text-[#0F5B85] border border-sky-100">
                <i class="ri-shield-keyhole-line"></i>
                <span>Verifikasi 2 Langkah Akun</span>
            </div>
            <h1 class="text-xl sm:text-2xl font-extrabold text-slate-900 tracking-tight">Verifikasi Pendaftaran</h1>
            <p class="text-xs text-slate-500 max-w-sm mx-auto leading-relaxed">
                Demi keamanan reservasi, masukkan kode OTP 6 digit yang dikirimkan ke email dan nomor telepon Anda.
            </p>
        </div>

        <!-- Info Penerima OTP -->
        <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-200/80 text-xs space-y-1.5">
            <div class="flex items-center justify-between">
                <span class="text-slate-400">Email:</span>
                <span class="font-bold text-slate-800">{{ $user->email }}</span>
            </div>
            <div class="flex items-center justify-between">
                <span class="text-slate-400">Nomor HP:</span>
                <span class="font-bold text-slate-800">{{ $user->no_hp }}</span>
            </div>
        </div>

        <!-- Fallback Simulasi SMS OTP saat Gateway Sandbox/Testing -->
        @if(session('simulasi_phone_otp'))
            <div class="p-3.5 rounded-2xl bg-amber-50 border border-amber-200 text-xs text-amber-900 space-y-1">
                <div class="flex items-center gap-1.5 font-bold text-amber-800">
                    <i class="ri-information-line text-sm"></i>
                    <span>Simulasi Gateway SMS / WhatsApp:</span>
                </div>
                <p class="text-[11px] text-amber-700">
                    Kode OTP SMS untuk pengujian Anda adalah: <strong class="font-mono text-sm text-amber-900 tracking-wider">{{ session('simulasi_phone_otp') }}</strong>
                </p>
            </div>
        @endif

        @if(session('success'))
            <div class="p-3.5 rounded-2xl bg-emerald-50 border border-emerald-200 text-xs text-emerald-800 flex items-center gap-2">
                <i class="ri-checkbox-circle-fill text-base text-emerald-600 shrink-0"></i>
                <span class="font-medium">{{ session('success') }}</span>
            </div>
        @endif

        @if(session('warning'))
            <div class="p-3.5 rounded-2xl bg-amber-50 border border-amber-200 text-xs text-amber-900 flex items-center gap-2">
                <i class="ri-alert-fill text-base text-amber-600 shrink-0"></i>
                <span class="font-medium">{{ session('warning') }}</span>
            </div>
        @endif

        @if(session('error'))
            <div class="p-3.5 rounded-2xl bg-red-50 border border-red-200 text-xs text-[#EB2F33] flex items-center gap-2">
                <i class="ri-error-warning-fill text-base shrink-0"></i>
                <span class="font-medium">{{ session('error') }}</span>
            </div>
        @endif

        @if(session('info'))
            <div class="p-3.5 rounded-2xl bg-sky-50 border border-sky-200 text-xs text-[#0F5B85] flex items-center gap-2">
                <i class="ri-information-line text-base shrink-0"></i>
                <span class="font-medium">{{ session('info') }}</span>
            </div>
        @endif

        <!-- Form Input OTP -->
        <form method="POST" action="{{ route('auth.verifikasi.post') }}" class="space-y-4">
            @csrf

            <!-- 1. Kode OTP Email -->
            <div class="space-y-1.5">
                <label for="email_otp" class="block text-xs font-bold text-slate-700">
                    1. Kode OTP Email (6 Digit)
                </label>
                <div class="relative">
                    <input type="text" name="email_otp" id="email_otp" maxlength="6" required autofocus placeholder="Contoh: 123456"
                           value="{{ old('email_otp') }}"
                           class="w-full px-4 py-3 rounded-xl border border-slate-200 font-mono font-bold text-center tracking-widest text-lg text-slate-800 placeholder-slate-300 focus:outline-none focus:border-[#2C99D6] focus:ring-2 focus:ring-sky-100 transition shadow-2xs">
                </div>
                @error('email_otp')
                    <p class="text-[11px] text-[#EB2F33] font-semibold">{{ $message }}</p>
                @enderror
            </div>

            <!-- 2. Kode OTP Nomor Telepon -->
            <div class="space-y-1.5">
                <label for="phone_otp" class="block text-xs font-bold text-slate-700">
                    2. Kode OTP Nomor HP (6 Digit)
                </label>
                <div class="relative">
                    <input type="text" name="phone_otp" id="phone_otp" maxlength="6" required placeholder="Contoh: 654321"
                           value="{{ old('phone_otp', session('simulasi_phone_otp')) }}"
                           class="w-full px-4 py-3 rounded-xl border border-slate-200 font-mono font-bold text-center tracking-widest text-lg text-slate-800 placeholder-slate-300 focus:outline-none focus:border-[#2C99D6] focus:ring-2 focus:ring-sky-100 transition shadow-2xs">
                </div>
                @error('phone_otp')
                    <p class="text-[11px] text-[#EB2F33] font-semibold">{{ $message }}</p>
                @enderror
            </div>

            <button type="submit"
                    class="w-full py-3.5 rounded-xl bg-[#2C99D6] hover:bg-[#2380b5] active:scale-[0.99] text-white font-bold text-xs sm:text-sm tracking-wide shadow-md shadow-sky-200 transition-all flex items-center justify-center gap-2 cursor-pointer">
                <i class="ri-checkbox-circle-line text-base"></i>
                <span>Verifikasi &amp; Aktifkan Akun</span>
            </button>
        </form>

        <!-- Kirim Ulang OTP -->
        <div class="text-center pt-2 border-t border-slate-100">
            <form method="POST" action="{{ route('auth.verifikasi.resend') }}">
                @csrf
                <p class="text-xs text-slate-500">
                    Tidak menerima kode?
                    <button type="submit" class="font-bold text-[#2C99D6] hover:underline cursor-pointer ml-1">
                        Kirim Ulang OTP
                    </button>
                </p>
            </form>
        </div>
    </div>

</body>
</html>
