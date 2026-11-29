@extends('layouts.penyewa')

@section('title', 'Profil Akun — Garés')

@section('content')
<div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-8">

    <!-- Header Profil -->
    <div class="bg-white rounded-3xl p-6 sm:p-8 border border-slate-200/90 shadow-sm flex flex-col sm:flex-row items-center sm:items-start gap-6">
        <!-- Avatar Initial -->
        <div class="w-20 h-20 sm:w-24 sm:h-24 rounded-3xl bg-gradient-to-tr from-[#2C99D6] to-sky-300 text-white flex items-center justify-center font-extrabold text-2xl sm:text-3xl uppercase shadow-md shadow-sky-100 shrink-0">
            {{ substr($user->nama, 0, 2) }}
        </div>

        <!-- Detail Akun -->
        <div class="flex-1 text-center sm:text-left space-y-2">
            <div class="flex flex-col sm:flex-row sm:items-center gap-2 sm:gap-3">
                <h1 class="text-xl sm:text-2xl font-extrabold text-slate-900 tracking-tight">{{ $user->nama }}</h1>
                <span class="inline-flex items-center justify-center px-2.5 py-0.5 rounded-full text-xs font-bold uppercase tracking-wider bg-sky-50 text-[#2C99D6] border border-sky-100 w-fit mx-auto sm:mx-0">
                    {{ $user->role }}
                </span>
            </div>
            <p class="text-xs sm:text-sm text-slate-500 font-mono">
                <i class="ri-at-line text-slate-400"></i><span class="font-bold text-slate-700">{{ $user->username }}</span>
            </p>
            <div class="flex flex-wrap items-center justify-center sm:justify-start gap-4 pt-1 text-xs text-slate-500">
                <span class="flex items-center gap-1.5">
                    <i class="ri-mail-line text-slate-400"></i> {{ $user->email }}
                </span>
                @if($user->no_hp)
                    <span class="flex items-center gap-1.5">
                        <i class="ri-phone-line text-slate-400"></i> {{ $user->no_hp }}
                    </span>
                @endif
                <span class="flex items-center gap-1.5">
                    <i class="ri-calendar-line text-slate-400"></i> Bergabung {{ $user->created_at ? $user->created_at->format('d M Y') : '2026' }}
                </span>
            </div>
        </div>
    </div>

    <!-- Grid Dua Card Form: Ubah Username & Ubah Password -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 items-start">

        <!-- Card 1: Form Ubah Username -->
        <div class="bg-white rounded-3xl p-6 sm:p-8 border border-slate-200/90 shadow-sm space-y-6">
            <div class="border-b border-slate-100 pb-4">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-xl bg-sky-50 text-[#2C99D6] flex items-center justify-center text-base">
                        <i class="ri-user-settings-line"></i>
                    </div>
                    <div>
                        <h2 class="text-base font-bold text-slate-900">Ubah Username</h2>
                        <p class="text-xs text-slate-400">Ganti ID panggilan unik akun Garés Anda.</p>
                    </div>
                </div>
            </div>

            <form method="POST" action="{{ route('profil.username') }}" class="space-y-4">
                @csrf
                @method('PUT')

                <div>
                    <label for="input-username" class="block text-xs font-bold text-slate-700 mb-1.5">Username Baru</label>
                    <div class="relative">
                        <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 font-mono text-sm font-bold">@</span>
                        <input type="text" id="input-username" name="username" value="{{ old('username', $user->username) }}" required
                               placeholder="username_baru"
                               class="w-full pl-9 pr-4 py-2.5 rounded-xl border {{ $errors->has('username') ? 'border-red-400 ring-2 ring-red-100' : 'border-slate-200' }} text-xs sm:text-sm text-slate-800 focus:outline-none focus:border-[#2C99D6] focus:ring-2 focus:ring-sky-100 transition-all">
                    </div>
                    @if($errors->has('username'))
                        <p class="text-[11px] text-[#EB2F33] font-semibold mt-1">{{ $errors->first('username') }}</p>
                    @endif
                    <p class="text-[11px] text-slate-400 mt-1">Hanya huruf, angka, strip (-), dan garis bawah (_).</p>
                </div>

                <div class="pt-2">
                    <button type="submit" class="w-full py-2.5 rounded-xl bg-[#2C99D6] hover:bg-[#2284bc] active:scale-[0.99] text-white font-bold text-xs sm:text-sm shadow-md shadow-sky-200 transition-all flex items-center justify-center gap-2">
                        <i class="ri-save-line text-sm"></i>
                        <span>Simpan Username</span>
                    </button>
                </div>
            </form>
        </div>

        <!-- Card 2: Form Ubah Kata Sandi -->
        <div class="bg-white rounded-3xl p-6 sm:p-8 border border-slate-200/90 shadow-sm space-y-6">
            <div class="border-b border-slate-100 pb-4">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-xl bg-sky-50 text-[#2C99D6] flex items-center justify-center text-base">
                        <i class="ri-lock-password-line"></i>
                    </div>
                    <div>
                        <h2 class="text-base font-bold text-slate-900">Ubah Kata Sandi</h2>
                        <p class="text-xs text-slate-400">Pastikan gunakan kombinasi sandi yang kuat.</p>
                    </div>
                </div>
            </div>

            <form method="POST" action="{{ route('profil.password') }}" class="space-y-4">
                @csrf
                @method('PUT')

                <!-- Password Lama -->
                <div>
                    <label for="password_lama" class="block text-xs font-bold text-slate-700 mb-1.5">Kata Sandi Saat Ini</label>
                    <div class="relative">
                        <i class="ri-lock-line absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400"></i>
                        <input type="password" id="password_lama" name="password_lama" required placeholder="Masukkan kata sandi lama"
                               class="w-full pl-10 pr-10 py-2.5 rounded-xl border {{ $errors->has('password_lama') ? 'border-red-400 ring-2 ring-red-100' : 'border-slate-200' }} text-xs sm:text-sm text-slate-800 focus:outline-none focus:border-[#2C99D6] focus:ring-2 focus:ring-sky-100 transition-all">
                        <button type="button" onclick="window.togglePasswordVisibility('password_lama', this)" class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 focus:outline-none p-1" title="Lihat/Sembunyikan Kata Sandi">
                            <i class="ri-eye-line text-base"></i>
                        </button>
                    </div>
                    @if($errors->has('password_lama'))
                        <p class="text-[11px] text-[#EB2F33] font-semibold mt-1">{{ $errors->first('password_lama') }}</p>
                    @endif
                </div>

                <!-- Password Baru -->
                <div>
                    <label for="password_baru" class="block text-xs font-bold text-slate-700 mb-1.5">Kata Sandi Baru</label>
                    <div class="relative">
                        <i class="ri-key-2-line absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400"></i>
                        <input type="password" id="password_baru" name="password_baru" required placeholder="Minimal 8 karakter"
                               class="w-full pl-10 pr-10 py-2.5 rounded-xl border {{ $errors->has('password_baru') ? 'border-red-400 ring-2 ring-red-100' : 'border-slate-200' }} text-xs sm:text-sm text-slate-800 focus:outline-none focus:border-[#2C99D6] focus:ring-2 focus:ring-sky-100 transition-all">
                        <button type="button" onclick="window.togglePasswordVisibility('password_baru', this)" class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 focus:outline-none p-1" title="Lihat/Sembunyikan Kata Sandi">
                            <i class="ri-eye-line text-base"></i>
                        </button>
                    </div>
                    @if($errors->has('password_baru'))
                        <p class="text-[11px] text-[#EB2F33] font-semibold mt-1">{{ $errors->first('password_baru') }}</p>
                    @endif
                </div>

                <!-- Konfirmasi Password Baru -->
                <div>
                    <label for="password_baru_confirmation" class="block text-xs font-bold text-slate-700 mb-1.5">Konfirmasi Kata Sandi Baru</label>
                    <div class="relative">
                        <i class="ri-shield-check-line absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400"></i>
                        <input type="password" id="password_baru_confirmation" name="password_baru_confirmation" data-password-match="password_baru" required placeholder="Ulangi kata sandi baru"
                               class="w-full pl-10 pr-10 py-2.5 rounded-xl border border-slate-200 text-xs sm:text-sm text-slate-800 focus:outline-none focus:border-[#2C99D6] focus:ring-2 focus:ring-sky-100 transition-all">
                        <button type="button" onclick="window.togglePasswordVisibility('password_baru_confirmation', this)" class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 focus:outline-none p-1" title="Lihat/Sembunyikan Kata Sandi">
                            <i class="ri-eye-line text-base"></i>
                        </button>
                    </div>
                    <p id="password_baru_confirmation-feedback" class="text-[11px] text-[#EB2F33] font-semibold mt-1 hidden"></p>
                </div>

                <div class="pt-2">
                    <button type="submit" class="w-full py-2.5 rounded-xl bg-[#2C99D6] hover:bg-[#2284bc] active:scale-[0.99] text-white font-bold text-xs sm:text-sm shadow-md shadow-sky-200 transition-all flex items-center justify-center gap-2">
                        <i class="ri-lock-unlock-line text-sm"></i>
                        <span>Simpan Kata Sandi</span>
                    </button>
                </div>
            </form>
        </div>

    </div>

</div>
@endsection
