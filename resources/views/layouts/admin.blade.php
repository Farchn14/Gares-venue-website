<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Garés Admin — Pusat Kendali & Pengaturan Venue')</title>

    <link rel="icon" type="image/png" href="{{ asset('images/brand/G_LOGO.png') }}">

    <!-- Google Fonts & Remix Icon -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/remixicon@4.2.0/fonts/remixicon.css" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
</head>
<body class="app-shell min-h-full bg-[#F8FAFC] text-slate-800 font-sans flex antialiased">

    <!-- Sidebar Kiri Admin -->
    <aside id="admin-sidebar" class="dashboard-sidebar w-64 bg-white border-r border-slate-200/80 flex flex-col shrink-0 fixed inset-y-0 left-0 z-30 shadow-sm">
        <!-- Brand Header -->
        <div class="h-20 flex items-center px-6 border-b border-slate-100 gap-3">
            <img src="{{ asset('images/brand/Logo Garés.png') }}" alt="Garés Logo" class="h-9 w-auto object-contain">
            <span class="inline-block text-[10px] uppercase font-bold tracking-wider px-2 py-0.5 rounded-full bg-red-100 text-[#EB2F33]">Admin</span>
        </div>

        <!-- Navigation Menu -->
        <nav class="flex-1 px-4 py-4 space-y-1.5 overflow-y-auto">
            <p class="px-3 pb-2 text-[11px] font-bold text-slate-400 uppercase tracking-wider">Manajemen Sistem</p>

            <a href="{{ route('admin.lapangan') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl font-semibold text-sm transition-all {{ request()->routeIs('admin.lapangan*') || request()->routeIs('admin.dashboard') ? 'bg-[#2C99D6] text-white shadow-sm shadow-sky-200' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                <i class="ri-building-line text-lg"></i>
                <span>Lapangan & Tarif</span>
            </a>

            <a href="{{ route('admin.pengguna') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl font-semibold text-sm transition-all {{ request()->routeIs('admin.pengguna*') ? 'bg-[#2C99D6] text-white shadow-sm shadow-sky-200' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                <i class="ri-group-line text-lg"></i>
                <span>Pengguna</span>
            </a>

            <a href="{{ route('admin.rekap') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl font-semibold text-sm transition-all {{ request()->routeIs('admin.rekap*') ? 'bg-[#2C99D6] text-white shadow-sm shadow-sky-200' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                <i class="ri-bar-chart-box-line text-lg"></i>
                <span>Rekap Pendapatan</span>
            </a>

            <a href="{{ route('admin.audit') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl font-semibold text-sm transition-all {{ request()->routeIs('admin.audit*') ? 'bg-[#2C99D6] text-white shadow-sm shadow-sky-200' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                <i class="ri-shield-check-line text-lg"></i>
                <span>Audit Log</span>
            </a>
        </nav>

        <!-- User Info & Logout -->
        <div class="p-4 border-t border-slate-100">
            <div class="flex items-center gap-3 mb-3">
                <div class="w-9 h-9 rounded-full bg-gradient-to-tr from-[#EB2F33] to-red-400 text-white flex items-center justify-center font-bold text-xs uppercase shadow-sm shrink-0">
                    AD
                </div>
                <div class="overflow-hidden">
                    <p class="text-sm font-bold text-slate-800 truncate">{{ Auth::user()->nama }}</p>
                    <p class="text-xs text-slate-400 truncate">{{ Auth::user()->email }}</p>
                </div>
            </div>

            <div>
                <button type="button" onclick="bukaModalLogoutAdmin()" class="w-full flex items-center justify-center gap-2 px-3 py-2 rounded-xl text-sm font-semibold text-[#EB2F33] hover:bg-red-50 transition-colors cursor-pointer">
                    <i class="ri-logout-box-r-line"></i> Keluar
                </button>
            </div>
        </div>
    </aside>

    <!-- Main Content Container -->
    <div class="dashboard-main flex-1 flex flex-col pl-64 min-w-0">
        <!-- Topbar -->
        <header class="dashboard-header h-20 glass-header sticky top-0 z-20 px-8 flex items-center justify-between">
            <div class="min-w-0 flex items-center gap-3">
                <button type="button" class="mobile-sidebar-toggle" onclick="window.toggleDashboardSidebar('admin-sidebar')" aria-label="Buka navigasi admin" aria-controls="admin-sidebar">
                    <i class="ri-menu-line text-xl"></i>
                </button>
                <div class="min-w-0">
                <h1 class="text-lg font-bold text-slate-800">@yield('page_title', 'Garés Admin Console')</h1>
                <p class="text-xs text-slate-500">@yield('page_subtitle', 'Pusat pengelolaan master data GOR, pengguna, keuangan, dan audit.')</p>
                </div>
            </div>

            <div class="flex items-center gap-4">
                <div class="text-right hidden sm:block">
                    <p class="text-xs font-semibold text-slate-700">{{ \Carbon\Carbon::now()->locale('id')->isoFormat('dddd, D MMMM Y') }}</p>
                    <p class="text-[11px] text-slate-400">Garés Administrator</p>
                </div>
                <div class="px-2.5 py-1 rounded-full bg-emerald-100 text-emerald-700 text-xs font-bold flex items-center gap-1.5">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                    <span>TiDB Cloud Online</span>
                </div>
            </div>
        </header>

        <!-- Flash Alerts -->
        <div class="dashboard-alerts px-8 mt-4">
            @if(session('success'))
                <div class="mb-4 flex items-center gap-3 p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm shadow-sm">
                    <i class="ri-checkbox-circle-fill text-emerald-500 text-xl"></i>
                    <div class="flex-1 font-medium">{{ session('success') }}</div>
                    <button type="button" onclick="this.parentElement.remove()" class="text-emerald-500 hover:text-emerald-700">
                        <i class="ri-close-line text-lg"></i>
                    </button>
                </div>
            @endif

            @if(session('error'))
                <div class="mb-4 flex items-center gap-3 p-4 rounded-2xl bg-red-50 border border-red-200 text-[#EB2F33] text-sm shadow-sm">
                    <i class="ri-error-warning-fill text-[#EB2F33] text-xl"></i>
                    <div class="flex-1 font-medium">{{ session('error') }}</div>
                    <button type="button" onclick="this.parentElement.remove()" class="text-red-400 hover:text-red-700">
                        <i class="ri-close-line text-lg"></i>
                    </button>
                </div>
            @endif
            @if($errors->any())
                <div class="mb-4 flex items-start gap-3 p-4 rounded-2xl bg-red-50 border border-red-200 text-[#EB2F33] text-sm shadow-sm" role="alert">
                    <i class="ri-error-warning-fill text-[#EB2F33] text-xl"></i>
                    <div class="flex-1">
                        <p class="font-bold">Periksa kembali data yang dimasukkan.</p>
                        <ul class="mt-1 list-disc list-inside">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            @endif
        </div>

        <!-- Page Body -->
        <main class="dashboard-content flex-1 p-8">
            @yield('content')
        </main>
    </div>

    <!-- Modal Konfirmasi Logout Admin -->
    <div id="modal-logout-admin" class="hidden fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs animate-fade-in">
        <div class="bg-white rounded-3xl p-6 sm:p-7 max-w-sm w-full shadow-2xl border border-slate-200 text-center space-y-4">
            <div class="w-12 h-12 rounded-2xl bg-red-50 text-[#EB2F33] flex items-center justify-center text-2xl mx-auto shadow-inner">
                <i class="ri-logout-box-r-line"></i>
            </div>
            <div class="space-y-1">
                <h3 class="text-base font-bold text-slate-900">Konfirmasi Keluar Akun</h3>
                <p class="text-xs text-slate-500 leading-relaxed">
                    Apakah Anda yakin ingin keluar dari akun Administrator Garés saat ini?
                </p>
            </div>
            <form method="POST" action="{{ route('logout') }}" class="flex items-center justify-center gap-3 pt-2">
                @csrf
                <button type="button" onclick="tutupModalLogoutAdmin()" class="flex-1 py-2.5 rounded-xl border border-slate-200 text-xs font-bold text-slate-600 hover:bg-slate-50 transition-colors cursor-pointer">
                    Batal
                </button>
                <button type="submit" class="flex-1 py-2.5 rounded-xl bg-[#EB2F33] hover:bg-red-700 active:scale-95 text-white text-xs font-bold shadow-md shadow-red-200 transition-all cursor-pointer">
                    Keluar
                </button>
            </form>
        </div>
    </div>

    <script>
        function bukaModalLogoutAdmin() {
            const modal = document.getElementById('modal-logout-admin');
            if (modal) modal.classList.remove('hidden');
        }
        function tutupModalLogoutAdmin() {
            const modal = document.getElementById('modal-logout-admin');
            if (modal) modal.classList.add('hidden');
        }
    </script>

    @stack('scripts')
</body>
</html>
