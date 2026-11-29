<!DOCTYPE html>
<html lang="id" class="h-full">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Garés Petugas — Kelola Venue & Booking')</title>

    <link rel="icon" type="image/png" href="{{ asset('images/brand/G_LOGO.png') }}">

    <!-- Google Fonts & Remix Icon -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap"
        rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/remixicon@4.2.0/fonts/remixicon.css" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
</head>

<body
    class="min-h-full bg-[#F8FAFC] text-slate-800 font-sans antialiased selection:bg-[#2C99D6] selection:text-white flex">

    <!-- Sidebar Kiri Petugas (Sesuai Desain Acuan image_a0bc17.png) -->
    <aside
        class="w-64 bg-white border-r border-slate-200/80 flex flex-col shrink-0 fixed inset-y-0 left-0 z-30 shadow-2xs">
        <!-- Brand Header: Logo Garés + Lencana PETUGAS -->
        <div class="h-20 flex items-center justify-between px-6 border-b border-slate-100">
            <a href="{{ route('petugas.kalender') }}" class="inline-block group">
                <img src="{{ asset('images/brand/Logo Garés.png') }}" alt="Garés Logo"
                    class="h-7 w-auto object-contain transition-transform group-hover:scale-105 duration-200">
            </a>
            <span
                class="inline-block text-[11px] uppercase font-extrabold tracking-wider px-2.5 py-0.5 rounded-full bg-sky-100 text-[#0284C7]">
                PETUGAS
            </span>
        </div>

        <!-- Venue / GOR Info Card (Venue Terikat & Mode Siaga Lapangan) -->
        @php
            $currentGorKode = Auth::user()->gor_kode;
            $venueName = $currentGorKode ? (\App\Models\Lapangan::where('gor_kode', $currentGorKode)->value('nama_gor') ?? $currentGorKode) : 'GOR Bulungan Arena';
            $userInitials = strtoupper(substr(Auth::user()->nama ?? 'PE', 0, 2));
        @endphp
        <div class="p-4 mx-4 mt-4 rounded-2xl bg-sky-50/50 border border-sky-100/90 shadow-2xs">
            <div class="flex items-center gap-1.5 text-xs font-semibold text-[#2C99D6]">
                <i class="ri-map-pin-2-fill text-sm"></i>
                <span>Venue Terikat</span>
            </div>
            <p class="font-extrabold text-slate-900 text-sm mt-1 truncate" title="{{ $venueName }}">
                {{ $venueName }}
            </p>
            <div class="flex items-center gap-1.5 mt-2 text-[11px] text-emerald-600 font-semibold">
                <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                <span>Mode Siaga Lapangan</span>
            </div>
        </div>

        <!-- Navigation Menu Petugas -->
        <nav class="flex-1 px-4 py-4 space-y-1.5 overflow-y-auto">
            <p class="px-3 pb-2 text-[11px] font-bold text-slate-400 uppercase tracking-wider">MENU PETUGAS</p>

            <!-- 1. Kalender -->
            <a href="{{ route('petugas.kalender') }}"
                class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm transition-all {{ request()->routeIs('petugas.kalender') || request()->routeIs('petugas.dashboard') ? 'bg-[#2C99D6] text-white font-bold shadow-sm shadow-sky-200' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900 font-semibold' }}">
                <i class="ri-calendar-event-line text-lg"></i>
                <span>Kalender</span>
            </a>

            <!-- 2. Daftar Booking -->
            <a href="{{ route('petugas.booking') }}"
                class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm transition-all {{ request()->routeIs('petugas.booking*') ? 'bg-[#2C99D6] text-white font-bold shadow-sm shadow-sky-200' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900 font-semibold' }}">
                <i class="ri-file-list-3-line text-lg"></i>
                <span>Daftar Booking</span>
            </a>

            <!-- 3. Scan E-Ticket -->
            <a href="{{ route('petugas.scan') }}"
                class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm transition-all {{ request()->routeIs('petugas.scan*') ? 'bg-[#2C99D6] text-white font-bold shadow-sm shadow-sky-200' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900 font-semibold' }}">
                <i class="ri-qr-scan-2-line text-lg"></i>
                <span>Scan E-Ticket</span>
            </a>
        </nav>

        <!-- Bagian Bawah: Profil Petugas & Tombol Keluar (image_a0bc17.png) -->
        <div class="p-5 border-t border-slate-100 bg-white">
            <div class="flex items-center gap-3 mb-3">
                <div
                    class="w-10 h-10 rounded-full bg-[#38BDF8] text-white flex items-center justify-center font-extrabold text-sm uppercase shadow-xs shrink-0">
                    {{ $userInitials }}
                </div>
                <div class="overflow-hidden">
                    <p class="text-sm font-extrabold text-slate-900 truncate">{{ Auth::user()->nama }}</p>
                    <p class="text-xs text-slate-400 truncate">{{ Auth::user()->email }}</p>
                </div>
            </div>

            <div class="pt-2">
                <button type="button" onclick="bukaModalLogoutPetugas()"
                    class="w-full flex items-center justify-center gap-2 text-sm font-bold text-[#EB2F33] hover:text-red-700 transition-colors cursor-pointer">
                    <i class="ri-logout-box-r-line text-base"></i>
                    <span>Keluar</span>
                </button>
            </div>
        </div>
    </aside>

    <!-- Main Content Container & Top Header (Sesuai image_a0bc72.png) -->
    <div class="flex-1 flex flex-col pl-64 min-w-0">
        <!-- Top Header Bar -->
        <header
            class="h-20 bg-white border-b border-slate-200/80 sticky top-0 z-20 px-8 flex items-center justify-between shadow-2xs">
            <div>
                <h1 class="text-base sm:text-lg font-bold text-slate-900 tracking-tight">
                    @yield('page_title', 'Kalender & Jadwal Sesi Venue')
                </h1>
                <p class="text-xs text-slate-400 mt-0.5">
                    @yield('page_subtitle', 'Pantau ketersediaan slot sesi, input booking offline, dan kelola court.')
                </p>
            </div>

            <div class="flex items-center gap-3">
                <div class="text-right hidden sm:block">
                    <p class="text-xs font-bold text-slate-700">
                        {{ \Carbon\Carbon::now()->locale('id')->isoFormat('dddd, D MMMM Y') }}
                    </p>
                    <p class="text-[11px] text-slate-400">Garés Sport Management</p>
                </div>
                <div class="w-2.5 h-2.5 rounded-full bg-emerald-500 shrink-0"></div>
            </div>
        </header>

        <!-- Global Flash Alerts -->
        <div class="px-8 pt-4 w-full">
            @if(session('success'))
                <div
                    class="mb-4 flex items-center gap-3 p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm shadow-xs animate-fade-in">
                    <i class="ri-checkbox-circle-fill text-emerald-500 text-xl"></i>
                    <div class="flex-1 font-medium">{{ session('success') }}</div>
                    <button type="button" onclick="this.parentElement.remove()"
                        class="text-emerald-500 hover:text-emerald-700">
                        <i class="ri-close-line text-lg"></i>
                    </button>
                </div>
            @endif

            @if(session('error'))
                <div
                    class="mb-4 flex items-center gap-3 p-4 rounded-2xl bg-red-50 border border-red-200 text-[#EB2F33] text-sm shadow-xs animate-fade-in">
                    <i class="ri-error-warning-fill text-[#EB2F33] text-xl"></i>
                    <div class="flex-1 font-medium">{{ session('error') }}</div>
                    <button type="button" onclick="this.parentElement.remove()" class="text-red-400 hover:text-red-700">
                        <i class="ri-close-line text-lg"></i>
                    </button>
                </div>
            @endif
        </div>

        <!-- Halaman Konten Petugas -->
        <main class="flex-1 p-6 sm:p-8">
            @yield('content')
        </main>
    </div>

    <!-- Modal Konfirmasi Logout Petugas -->
    <div id="modal-logout-petugas" class="hidden fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs animate-fade-in">
        <div class="bg-white rounded-3xl p-6 sm:p-7 max-w-sm w-full shadow-2xl border border-slate-200 text-center space-y-4">
            <div class="w-12 h-12 rounded-2xl bg-red-50 text-[#EB2F33] flex items-center justify-center text-2xl mx-auto shadow-inner">
                <i class="ri-logout-box-r-line"></i>
            </div>
            <div class="space-y-1">
                <h3 class="text-base font-bold text-slate-900">Konfirmasi Keluar Akun</h3>
                <p class="text-xs text-slate-500 leading-relaxed">
                    Apakah Anda yakin ingin keluar dari akun Petugas Garés saat ini?
                </p>
            </div>
            <form method="POST" action="{{ route('logout') }}" class="flex items-center justify-center gap-3 pt-2">
                @csrf
                <button type="button" onclick="tutupModalLogoutPetugas()" class="flex-1 py-2.5 rounded-xl border border-slate-200 text-xs font-bold text-slate-600 hover:bg-slate-50 transition-colors cursor-pointer">
                    Batal
                </button>
                <button type="submit" class="flex-1 py-2.5 rounded-xl bg-[#EB2F33] hover:bg-red-700 active:scale-95 text-white text-xs font-bold shadow-md shadow-red-200 transition-all cursor-pointer">
                    Keluar
                </button>
            </form>
        </div>
    </div>

    <script>
        function bukaModalLogoutPetugas() {
            const modal = document.getElementById('modal-logout-petugas');
            if (modal) modal.classList.remove('hidden');
        }
        function tutupModalLogoutPetugas() {
            const modal = document.getElementById('modal-logout-petugas');
            if (modal) modal.classList.add('hidden');
        }
    </script>

    @stack('scripts')
</body>

</html>