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
    class="app-shell min-h-full bg-[#F8FAFC] text-slate-800 font-sans antialiased selection:bg-[#2C99D6] selection:text-white flex">

    <!-- Sidebar Kiri Petugas (Sesuai Desain Acuan image_a0bc17.png) -->
    <aside id="petugas-sidebar"
        class="dashboard-sidebar w-64 bg-white border-r border-slate-200/80 flex flex-col shrink-0 fixed inset-y-0 left-0 z-30 shadow-2xs">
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
    <div class="dashboard-main flex-1 flex flex-col pl-64 min-w-0">
        <!-- Top Header Bar -->
        <header
            class="dashboard-header h-20 bg-white border-b border-slate-200/80 sticky top-0 z-20 px-8 flex items-center justify-between shadow-2xs">
            <div class="min-w-0 flex items-center gap-3">
                <button type="button" class="mobile-sidebar-toggle" onclick="window.toggleDashboardSidebar('petugas-sidebar')" aria-label="Buka navigasi petugas" aria-controls="petugas-sidebar">
                    <i class="ri-menu-line text-xl"></i>
                </button>
                <div class="min-w-0">
                <h1 class="text-base sm:text-lg font-bold text-slate-900 tracking-tight">
                    @yield('page_title', 'Kalender & Jadwal Sesi Venue')
                </h1>
                <p class="text-xs text-slate-400 mt-0.5">
                    @yield('page_subtitle', 'Pantau ketersediaan slot sesi, input booking offline, dan kelola court.')
                </p>
                </div>
            </div>

            <div class="flex items-center gap-4">
                <div class="text-right hidden sm:block">
                    <p class="text-xs font-bold text-slate-700">
                        {{ \Carbon\Carbon::now()->locale('id')->isoFormat('dddd, D MMMM Y') }}
                    </p>
                    <p class="text-[11px] text-slate-400">Garés Sport Management</p>
                </div>

                <!-- Lonceng Notifikasi Petugas (Real-Time Badge & Dropdown) -->
                <div class="relative" id="container-notifikasi-petugas">
                    <button type="button" onclick="toggleDropdownNotifikasi()" id="btn-lonceng-notifikasi"
                            class="relative p-2.5 rounded-xl border border-slate-200/90 text-slate-600 hover:text-[#2C99D6] hover:bg-sky-50 transition-colors cursor-pointer"
                            title="Notifikasi Booking Menunggu Konfirmasi">
                        <i class="ri-notification-3-line text-lg"></i>
                        <span id="badge-notifikasi-count" class="hidden absolute -top-1 -right-1 px-1.5 py-0.2 rounded-full text-[10px] font-bold bg-[#EB2F33] text-white shadow-xs">
                            0
                        </span>
                    </button>

                    <!-- Dropdown List Notifikasi -->
                    <div id="dropdown-notifikasi-petugas" class="hidden absolute right-0 mt-2 w-80 sm:w-96 bg-white rounded-2xl shadow-xl border border-slate-200/90 z-50 p-4 space-y-3 animate-fade-in">
                        <div class="flex items-center justify-between border-b border-slate-100 pb-2.5">
                            <div class="flex items-center gap-2">
                                <span class="font-bold text-xs text-slate-900">Perlu Konfirmasi Petugas</span>
                                <span id="badge-notifikasi-modal" class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800">0 Baru</span>
                            </div>
                            <span class="text-[11px] text-slate-400">Venue Anda</span>
                        </div>

                        <!-- Daftar Item -->
                        <div id="list-notifikasi-items" class="max-h-72 overflow-y-auto space-y-2 text-xs">
                            <div class="text-center py-6 text-slate-400 text-xs">
                                <i class="ri-checkbox-circle-line text-2xl text-emerald-400 block mb-1"></i>
                                Tidak ada booking pending yang perlu dicek.
                            </div>
                        </div>

                        <div class="pt-2 border-t border-slate-100 text-center">
                            <a href="{{ route('petugas.booking') }}" class="text-xs font-bold text-[#2C99D6] hover:underline">
                                Buka Semua di Daftar Booking &rarr;
                            </a>
                        </div>
                    </div>
                </div>

                <div class="w-2.5 h-2.5 rounded-full bg-emerald-500 shrink-0" title="Mode Siaga Lapangan Aktif"></div>
            </div>
        </header>

        <!-- Global Flash Alerts -->
        <div class="dashboard-alerts px-8 pt-4 w-full">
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
        <main class="dashboard-content flex-1 p-6 sm:p-8">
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

        // Dropdown & Fetch Notifikasi Petugas Real-Time
        function toggleDropdownNotifikasi() {
            const dd = document.getElementById('dropdown-notifikasi-petugas');
            if (dd) dd.classList.toggle('hidden');
        }

        async function fetchNotifikasiPetugas() {
            try {
                const res = await fetch("{{ route('petugas.notifikasi.ringan') }}", {
                    headers: { 'Accept': 'application/json' }
                });
                const data = await res.json();
                const badge = document.getElementById('badge-notifikasi-count');
                const badgeModal = document.getElementById('badge-notifikasi-modal');
                const listContainer = document.getElementById('list-notifikasi-items');

                if (badge) {
                    if (data.count > 0) {
                        badge.innerText = data.count;
                        badge.classList.remove('hidden');
                    } else {
                        badge.classList.add('hidden');
                    }
                }

                if (badgeModal) {
                    badgeModal.innerText = data.count + ' Menunggu';
                }

                if (listContainer) {
                    if (data.count === 0) {
                        listContainer.innerHTML = `
                            <div class="text-center py-6 text-slate-400 text-xs">
                                <i class="ri-checkbox-circle-line text-2xl text-emerald-400 block mb-1"></i>
                                Tidak ada booking pending yang perlu dicek.
                            </div>`;
                    } else {
                        let html = '';
                        data.items.forEach(item => {
                            html += `
                                <a href="${item.url}" class="block p-2.5 rounded-xl border border-slate-100 hover:border-sky-200 hover:bg-sky-50/50 transition-colors">
                                    <div class="flex items-center justify-between font-bold text-slate-900">
                                        <span>${item.nama_pemesan}</span>
                                        <span class="text-[#2C99D6] font-mono text-[11px]">${item.kode_booking}</span>
                                    </div>
                                    <div class="text-[11px] text-slate-500 mt-0.5">
                                        ${item.nama_court} &bull; ${item.tanggal} (${item.jam})
                                    </div>
                                    <div class="flex items-center justify-between text-[11px] mt-1 pt-1 border-t border-slate-100/60">
                                        <span class="font-bold text-emerald-700">${item.total_harga} (Lunas)</span>
                                        <span class="font-semibold text-sky-600">Konfirmasi &rarr;</span>
                                    </div>
                                </a>`;
                        });
                        listContainer.innerHTML = html;
                    }
                }
            } catch (e) {
                console.error('Error fetching notifikasi petugas:', e);
            }
        }

        document.addEventListener('DOMContentLoaded', () => {
            fetchNotifikasiPetugas();
            setInterval(fetchNotifikasiPetugas, 30000);
        });

        // Tutup dropdown bila klik di luar
        document.addEventListener('click', (e) => {
            const container = document.getElementById('container-notifikasi-petugas');
            const dropdown = document.getElementById('dropdown-notifikasi-petugas');
            if (container && dropdown && !container.contains(e.target)) {
                dropdown.classList.add('hidden');
            }
        });
    </script>

    @stack('scripts')
</body>

</html>
