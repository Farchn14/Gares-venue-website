<!DOCTYPE html>
<html lang="id" class="h-full scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Garés — Sistem Reservasi Lapangan Olahraga')</title>

    <!-- Favicon & Brand Icons -->
    <link rel="icon" type="image/png" href="{{ asset('images/brand/G_LOGO.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/brand/G_LOGO.png') }}">

    <!-- Google Fonts: Plus Jakarta Sans -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Remix Icon CDN -->
    <link href="https://cdn.jsdelivr.net/npm/remixicon@4.2.0/fonts/remixicon.css" rel="stylesheet">

    <!-- Vite Assets -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
</head>
<body class="app-shell min-h-full flex flex-col bg-[#F8FAFC] text-slate-800 font-sans antialiased selection:bg-[#2C99D6] selection:text-white relative">

    <!-- Header / Navbar Atas Ringkas Garés -->
    <header class="sticky top-0 z-40 bg-white/90 backdrop-blur-md border-b border-slate-200/80 shadow-xs">
        <div class="max-w-7xl mx-auto px-3 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-2 sm:gap-4">
            <!-- Brand Logo Garés di Kiri -->
            <a href="{{ route('beranda') }}" class="flex items-center gap-2 group shrink-0" title="Garés Home">
                <img src="{{ asset('images/brand/Logo Garés.png') }}" alt="Garés Logo" class="h-6 sm:h-9 w-auto object-contain transition-transform group-hover:scale-105 duration-200">
            </a>

            <!-- Input Search Lapangan di Tengah (HANYA Muncul di Halaman Katalog Lapangan & Mengikuti Style Search Bar) -->
            @if(request()->routeIs('lapangan.index'))
                <div class="flex-1 min-w-0 max-w-xl mx-1 sm:mx-6">
                    <form action="{{ route('lapangan.index') }}" method="GET" class="relative w-full" id="header-search-form">
                        @if(request('kategori')) <input type="hidden" name="kategori" value="{{ request('kategori') }}"> @endif
                        @if(request('kota')) <input type="hidden" name="kota" value="{{ request('kota') }}"> @endif
                        @if(request('sort')) <input type="hidden" name="sort" value="{{ request('sort') }}"> @endif
                        @if(request('harga_min')) <input type="hidden" name="harga_min" value="{{ request('harga_min') }}"> @endif
                        @if(request('harga_max')) <input type="hidden" name="harga_max" value="{{ request('harga_max') }}"> @endif

                        <input type="text" name="cari" id="navbar-top-search" value="{{ request('cari') }}" placeholder="Cari nama GOR atau lapangan..."
                               class="w-full pl-5 pr-12 py-2 sm:py-2.5 rounded-full border border-slate-200 bg-white text-xs sm:text-sm text-slate-800 placeholder-slate-400 focus:border-[#2C99D6] focus:ring-2 focus:ring-sky-100 focus:outline-none transition-all shadow-xs">
                        <button type="submit" class="absolute right-1.5 top-1/2 -translate-y-1/2 w-7 h-7 sm:w-8 sm:h-8 rounded-full bg-[#2C99D6] hover:bg-[#2284bc] active:scale-95 text-white flex items-center justify-center shadow-xs transition-all cursor-pointer" title="Cari">
                            <i class="ri-search-2-line text-xs sm:text-sm"></i>
                        </button>
                    </form>
                </div>
            @else
                <div class="flex-1"></div>
            @endif

            <!-- Ikon Keranjang & Ikon Profil di Kanan -->
            <div class="flex items-center gap-2 sm:gap-3 shrink-0">
                <!-- Ikon Keranjang -->
                <a href="{{ route('pesanan.index', ['tab' => 'keranjang']) }}" class="relative p-2 rounded-full text-slate-600 hover:text-[#2C99D6] hover:bg-slate-100 transition-colors" title="Keranjang Belanja">
                    <i class="ri-shopping-cart-2-line text-xl"></i>
                    @auth
                        @php
                            $cartBadgeCount = \App\Models\Booking::where('user_id', Auth::id())
                                ->where('status_bayar', \App\Models\Booking::STATUS_BAYAR_KERANJANG)
                                ->count();
                        @endphp
                        @if($cartBadgeCount > 0)
                            <span class="absolute -top-0.5 -right-0.5 min-w-[18px] h-[18px] flex items-center justify-center px-1 text-[10px] font-bold text-white bg-[#EB2F33] rounded-full shadow-sm animate-pulse">
                                {{ $cartBadgeCount > 9 ? '9+' : $cartBadgeCount }}
                            </span>
                        @endif
                    @endauth
                </a>

                <!-- Ikon Profil dengan Pop-up / Dropdown -->
                <div class="relative" id="top-profile-container">
                    @auth
                        <button type="button" id="top-profile-button" onclick="window.toggleTopProfileDropdown(event)" class="flex items-center gap-1.5 p-1 rounded-full hover:bg-slate-100 transition-colors focus:outline-none" title="Menu Profil ({{ Auth::user()->nama }})">
                            <div class="w-8 h-8 rounded-full bg-gradient-to-tr from-[#2C99D6] to-sky-300 text-white flex items-center justify-center font-bold text-xs uppercase shadow-xs">
                                {{ substr(Auth::user()->nama, 0, 2) }}
                            </div>
                        </button>

                        <!-- Pop-up Profil Dropdown -->
                        <div id="top-profile-dropdown" class="hidden absolute right-0 mt-2 w-56 bg-white rounded-2xl shadow-2xl border border-slate-100 p-2 z-50 animate-fade-in">
                            <div class="px-3 py-2 border-b border-slate-100">
                                <p class="text-[10px] font-semibold text-slate-400 uppercase tracking-wider">Akun Masuk</p>
                                <p class="text-xs font-bold text-slate-800 truncate">{{ Auth::user()->nama }}</p>
                                <p class="text-[11px] text-slate-500 font-mono">@<span>{{ Auth::user()->username }}</span></p>
                                <span class="inline-block px-2 py-0.5 mt-1 text-[9px] font-semibold uppercase rounded-full bg-sky-100 text-[#2C99D6]">
                                    {{ Auth::user()->role }}
                                </span>
                            </div>

                            <!-- Menu Profil (Mengarah ke Halaman Profil Penyewa) -->
                            <a href="{{ route('profil.index') }}" class="flex items-center gap-2 px-3 py-2 text-xs font-medium text-slate-700 hover:bg-sky-50 hover:text-[#2C99D6] rounded-xl transition-colors mt-1">
                                <i class="ri-user-settings-line text-sm"></i> Profil Saya
                            </a>

                            @if(Auth::user()->isAdmin())
                                <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-2 px-3 py-2 text-xs font-medium text-slate-700 hover:bg-sky-50 hover:text-[#2C99D6] rounded-xl transition-colors">
                                    <i class="ri-dashboard-line text-sm"></i> Dashboard Admin
                                </a>
                            @elseif(Auth::user()->isPetugas())
                                <a href="{{ route('petugas.dashboard') }}" class="flex items-center gap-2 px-3 py-2 text-xs font-medium text-slate-700 hover:bg-sky-50 hover:text-[#2C99D6] rounded-xl transition-colors">
                                    <i class="ri-dashboard-line text-sm"></i> Dashboard Petugas
                                </a>
                            @endif

                            <div class="pt-1 mt-1 border-t border-slate-100">
                                <button type="button" onclick="bukaModalLogoutPenyewa()" class="w-full flex items-center gap-2 px-3 py-2 text-xs font-semibold text-[#EB2F33] hover:bg-red-50 rounded-xl transition-colors cursor-pointer">
                                    <i class="ri-logout-box-r-line text-sm"></i> Keluar
                                </button>
                            </div>
                        </div>
                    @else
                        <a href="{{ route('login') }}" class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full text-xs font-semibold text-white bg-[#2C99D6] hover:bg-[#2284bc] active:scale-95 shadow-sm transition-all" title="Masuk / Daftar Akun">
                            <i class="ri-user-3-line text-xs"></i>
                            <span class="hidden sm:inline">Masuk</span>
                        </a>
                    @endauth
                </div>
            </div>
        </div>
    </header>

    <!-- Global Flash Alerts (Ditempatkan di Bagian Atas Halaman) -->
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-4 w-full z-30">
        @if(session('success'))
            <div class="mb-4 flex items-center gap-3 p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm shadow-sm animate-fade-in">
                <i class="ri-checkbox-circle-fill text-emerald-500 text-xl"></i>
                <div class="flex-1 font-medium">{{ session('success') }}</div>
                <button type="button" onclick="this.parentElement.remove()" class="text-emerald-500 hover:text-emerald-700">
                    <i class="ri-close-line text-lg"></i>
                </button>
            </div>
        @endif

        @if(session('error'))
            <div class="mb-4 flex items-center gap-3 p-4 rounded-2xl bg-red-50 border border-red-200 text-[#EB2F33] text-sm shadow-sm animate-fade-in">
                <i class="ri-error-warning-fill text-[#EB2F33] text-xl"></i>
                <div class="flex-1 font-medium">{{ session('error') }}</div>
                <button type="button" onclick="this.parentElement.remove()" class="text-red-400 hover:text-red-700">
                    <i class="ri-close-line text-lg"></i>
                </button>
            </div>
        @endif

        @if(session('info'))
            <div class="mb-4 flex items-center gap-3 p-4 rounded-2xl bg-sky-50 border border-sky-200 text-[#2C99D6] text-sm shadow-sm animate-fade-in">
                <i class="ri-information-fill text-[#2C99D6] text-xl"></i>
                <div class="flex-1 font-medium">{{ session('info') }}</div>
                <button type="button" onclick="this.parentElement.remove()" class="text-sky-400 hover:text-sky-700">
                    <i class="ri-close-line text-lg"></i>
                </button>
            </div>
        @endif

        @if(session('warning'))
            <div class="mb-4 flex items-center gap-3 p-4 rounded-2xl bg-amber-50 border border-amber-200 text-amber-800 text-sm shadow-sm animate-fade-in">
                <i class="ri-alert-fill text-amber-500 text-xl"></i>
                <div class="flex-1 font-medium">{{ session('warning') }}</div>
                <button type="button" onclick="this.parentElement.remove()" class="text-amber-400 hover:text-amber-700">
                    <i class="ri-close-line text-lg"></i>
                </button>
            </div>
        @endif
    </div>

    <!-- Main Content Area -->
    <main class="flex-1 pb-32">
        @yield('content')
    </main>

    <!-- Satu-Satunya Navbar Penyewa: Floating Bottom Navbar Garés dengan Mode Hide Tenggelam -->
    <div id="floating-navbar-wrapper" class="fixed bottom-0 left-0 right-0 z-50 pointer-events-none flex justify-center pb-5">
        <!-- Floating Pill Navbar (Mode Show) -->
        <nav id="floating-bottom-nav" class="floating-navbar-container pointer-events-auto glass-nav rounded-full px-4 sm:px-6 py-2.5 flex items-center gap-4 sm:gap-7 shadow-2xl transition-all duration-300">
            <!-- Brand Mark / Logo Mini -->
            <a href="{{ route('beranda') }}" class="floating-navbar-brand flex items-center gap-2 pr-2 border-r border-slate-200/80 group" title="Garés Home">
                <img src="{{ asset('images/brand/G_LOGO.png') }}" alt="Garés" class="h-6 sm:h-7 w-auto object-contain transition-transform group-hover:scale-110 duration-200">
            </a>

            <!-- Beranda -->
            <a href="{{ route('beranda') }}" class="flex flex-col items-center gap-0.5 group py-1 px-2 rounded-full transition-all {{ request()->routeIs('beranda') ? 'text-[#2C99D6]' : 'text-slate-500 hover:text-[#2C99D6]' }}">
                <i class="{{ request()->routeIs('beranda') ? 'ri-home-5-fill' : 'ri-home-5-line' }} text-lg sm:text-xl transition-transform group-hover:scale-110"></i>
                <span class="text-[10px] sm:text-[11px] font-semibold tracking-tight">Beranda</span>
            </a>

            <!-- Lapangan -->
            <a href="{{ route('lapangan.index') }}" class="flex flex-col items-center gap-0.5 group py-1 px-2 rounded-full transition-all {{ request()->routeIs('lapangan.*') ? 'text-[#2C99D6]' : 'text-slate-500 hover:text-[#2C99D6]' }}">
                <i class="{{ request()->routeIs('lapangan.*') ? 'ri-compass-3-fill' : 'ri-compass-3-line' }} text-lg sm:text-xl transition-transform group-hover:scale-110"></i>
                <span class="text-[10px] sm:text-[11px] font-semibold tracking-tight">Lapangan</span>
            </a>

            <!-- Pesanan -->
            <a href="{{ route('pesanan.index') }}" class="flex flex-col items-center gap-0.5 group py-1 px-2 rounded-full transition-all {{ request()->routeIs('pesanan.*') ? 'text-[#2C99D6]' : 'text-slate-500 hover:text-[#2C99D6]' }}">
                <i class="{{ request()->routeIs('pesanan.*') ? 'ri-calendar-check-fill' : 'ri-calendar-check-line' }} text-lg sm:text-xl transition-transform group-hover:scale-110"></i>
                <span class="text-[10px] sm:text-[11px] font-semibold tracking-tight">Pesanan</span>
            </a>

            <!-- FAQ -->
            <a href="{{ route('faq') }}" class="flex flex-col items-center gap-0.5 group py-1 px-2 rounded-full transition-all {{ request()->routeIs('faq') ? 'text-[#2C99D6]' : 'text-slate-500 hover:text-[#2C99D6]' }}">
                <i class="{{ request()->routeIs('faq') ? 'ri-questionnaire-fill' : 'ri-questionnaire-line' }} text-lg sm:text-xl transition-transform group-hover:scale-110"></i>
                <span class="text-[10px] sm:text-[11px] font-semibold tracking-tight">FAQ</span>
            </a>

            <!-- Head Arrow Down untuk Mode Hide -->
            <button id="hide-navbar-btn" type="button" class="p-1 rounded-full text-slate-400 hover:text-slate-700 hover:bg-slate-100 transition-colors ml-1" title="Sembunyikan Navbar" onclick="window.hideFloatingNavbar()">
                <i class="ri-arrow-down-s-line text-lg"></i>
            </button>
        </nav>

        <!-- Dock Line Tebal + Head Arrow Atas (Saat Mode Hide Tenggelam) -->
        <div id="floating-navbar-dock" class="navbar-dock-handle dock-hidden pointer-events-auto fixed bottom-2 left-1/2 -translate-x-1/2 z-50 flex flex-col items-center cursor-pointer group py-2 px-4" title="Tampilkan Menu Garés" onclick="window.showFloatingNavbar()">
            <!-- Head Arrow Atas -->
            <div class="w-7 h-7 rounded-full bg-white border border-slate-200 shadow-md flex items-center justify-center text-slate-600 group-hover:text-[#2C99D6] group-hover:scale-110 transition-all -mb-1">
                <i class="ri-arrow-up-s-line text-lg font-bold"></i>
            </div>
            <!-- Line Tebal Tengah -->
            <div class="w-24 sm:w-32 h-1.5 rounded-full bg-slate-300 group-hover:bg-[#2C99D6] transition-colors shadow-sm"></div>
        </div>
    </div>

    <!-- Footer Penyewa (Kecuali Halaman Pesanan) -->
    @unless(isset($hideFooter) && $hideFooter)
    <footer class="bg-white border-t border-slate-200/80 pt-10 pb-24 sm:pb-14 text-slate-600 mt-auto">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-8 mb-8 items-start">
                <!-- Brand Info -->
                <div class="space-y-3">
                    <img src="{{ asset('images/brand/Logo Garés.png') }}" alt="Garés Logo" class="h-9 w-auto object-contain">
                    <p class="text-xs sm:text-sm text-slate-500 max-w-sm leading-relaxed">
                        Platform reservasi lapangan olahraga yang cepat, transparan, dan terpercaya.
                    </p>
                </div>

                <!-- Layanan Pelanggan (CS) -->
                <div class="text-xs sm:text-sm space-y-2">
                    <h4 class="font-bold text-slate-800">Layanan Pelanggan (CS)</h4>
                    <p class="text-slate-500">Email CS: <a href="mailto:garesvenue@gmail.com" class="text-slate-800 font-semibold hover:text-[#2C99D6]">garesvenue@gmail.com</a></p>
                    <p class="text-slate-500">Telepon / WA CS Darurat: <a href="https://wa.me/6281122334455" target="_blank" class="text-slate-800 font-semibold hover:text-[#2C99D6]">0811-2233-4455</a></p>
                </div>

                <!-- Navigasi -->
                <div class="text-xs sm:text-sm space-y-2 md:text-right">
                    <h4 class="font-bold text-slate-800">Navigasi</h4>
                    <div class="flex flex-wrap gap-4 md:justify-end text-slate-600">
                        <a href="{{ route('beranda') }}" class="hover:text-[#2C99D6] transition-colors">Beranda</a>
                        <a href="{{ route('lapangan.index') }}" class="hover:text-[#2C99D6] transition-colors">Lapangan</a>
                        <a href="{{ route('pesanan.index') }}" class="hover:text-[#2C99D6] transition-colors">Pesanan</a>
                        <a href="{{ route('faq') }}" class="hover:text-[#2C99D6] transition-colors">FAQ</a>
                    </div>
                </div>
            </div>

            <div class="pt-6 border-t border-slate-100 text-center text-xs text-slate-400">
                <p>&copy; 2026 Garés. Seluruh hak cipta dilindungi.</p>
            </div>
        </div>
    </footer>
    @endunless

    <!-- Banner Accept All Cookies -->
    <div id="gares-cookie-banner" class="hidden fixed bottom-6 left-6 right-6 sm:left-auto sm:right-6 sm:max-w-md z-50 bg-white/95 backdrop-blur-md rounded-2xl border border-slate-200/90 shadow-2xl p-4 sm:p-5 transition-all duration-300 transform translate-y-4 opacity-0">
        <div class="flex items-start gap-3.5">
            <div class="w-10 h-10 rounded-xl bg-sky-50 text-[#2C99D6] flex items-center justify-center text-xl shrink-0">
                <i class="ri-shield-check-line"></i>
            </div>
            <div class="flex-1 space-y-1.5">
                <h4 class="text-xs sm:text-sm font-bold text-slate-900">Persetujuan Cookie & Privasi</h4>
                <p class="text-[11px] sm:text-xs text-slate-500 leading-relaxed">
                    Kami menggunakan cookie untuk memastikan sistem reservasi lapangan berjalan optimal, mengingat sesi akun Anda, dan meningkatkan kenyamanan pemesanan.
                </p>
                <div class="flex items-center gap-2 pt-2">
                    <button type="button" onclick="acceptAllCookies()" class="px-4 py-2 rounded-xl bg-[#2C99D6] hover:bg-[#2380b5] active:scale-95 text-white text-xs font-bold transition shadow-sm shadow-sky-200 cursor-pointer">
                        Accept All Cookies
                    </button>
                    <button type="button" onclick="dismissCookieBanner()" class="px-3 py-2 rounded-xl border border-slate-200 hover:bg-slate-50 text-slate-600 text-xs font-semibold transition cursor-pointer">
                        Hanya Wajib
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script>
        function initCookieBanner() {
            if (!localStorage.getItem('gares_cookies_accepted')) {
                const banner = document.getElementById('gares-cookie-banner');
                if (banner) {
                    setTimeout(() => {
                        banner.classList.remove('hidden');
                        requestAnimationFrame(() => {
                            banner.classList.remove('translate-y-4', 'opacity-0');
                            banner.classList.add('translate-y-0', 'opacity-100');
                        });
                    }, 400);
                }
            }
        }
        function acceptAllCookies() {
            localStorage.setItem('gares_cookies_accepted', 'all');
            closeCookieBannerAnimation();
        }
        function dismissCookieBanner() {
            localStorage.setItem('gares_cookies_accepted', 'essential');
            closeCookieBannerAnimation();
        }
        function closeCookieBannerAnimation() {
            const banner = document.getElementById('gares-cookie-banner');
            if (banner) {
                banner.classList.add('translate-y-4', 'opacity-0');
                banner.classList.remove('translate-y-0', 'opacity-100');
                setTimeout(() => banner.classList.add('hidden'), 300);
            }
        }
        document.addEventListener('DOMContentLoaded', initCookieBanner);
    </script>

    <!-- Modal Konfirmasi Logout Penyewa -->
    <div id="modal-logout-penyewa" class="hidden fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs animate-fade-in">
        <div class="bg-white rounded-3xl p-6 sm:p-7 max-w-sm w-full shadow-2xl border border-slate-200 text-center space-y-4">
            <div class="w-12 h-12 rounded-2xl bg-red-50 text-[#EB2F33] flex items-center justify-center text-2xl mx-auto shadow-inner">
                <i class="ri-logout-box-r-line"></i>
            </div>
            <div class="space-y-1">
                <h3 class="text-base font-bold text-slate-900">Konfirmasi Keluar Akun</h3>
                <p class="text-xs text-slate-500 leading-relaxed">
                    Apakah Anda yakin ingin keluar dari akun Garés Anda saat ini?
                </p>
            </div>
            <form method="POST" action="{{ route('logout') }}" class="flex items-center justify-center gap-3 pt-2">
                @csrf
                <button type="button" onclick="tutupModalLogoutPenyewa()" class="flex-1 py-2.5 rounded-xl border border-slate-200 text-xs font-bold text-slate-600 hover:bg-slate-50 transition-colors cursor-pointer">
                    Batal
                </button>
                <button type="submit" class="flex-1 py-2.5 rounded-xl bg-[#EB2F33] hover:bg-red-700 active:scale-95 text-white text-xs font-bold shadow-md shadow-red-200 transition-all cursor-pointer">
                    Keluar
                </button>
            </form>
        </div>
    </div>

    <script>
        function bukaModalLogoutPenyewa() {
            const modal = document.getElementById('modal-logout-penyewa');
            if (modal) modal.classList.remove('hidden');
        }
        function tutupModalLogoutPenyewa() {
            const modal = document.getElementById('modal-logout-penyewa');
            if (modal) modal.classList.add('hidden');
        }
    </script>

    @stack('scripts')
</body>
</html>
