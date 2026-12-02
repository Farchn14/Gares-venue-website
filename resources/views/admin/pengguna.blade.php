@extends('layouts.admin')

@section('title', 'Manajemen Pengguna — Admin Garés')
@section('page_title', 'Pengguna')
@section('page_subtitle', 'Kelola hak akses dan akun Petugas per Lapangan/GOR, Penyewa, dan Administrator.')

@section('content')
<div class="space-y-8 pb-12">

    <!-- Top Action Bar: Search & Tombol + Tambah User (Sesuai Wireframe Garés Admin — Pengguna.jpg) -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <!-- Kolom Pencarian -->
        <form method="GET" action="{{ route('admin.pengguna') }}" class="relative flex-1 max-w-md">
            @if(!empty($selectedGorKode))
                <input type="hidden" name="gor_kode" value="{{ $selectedGorKode }}">
            @endif
            <input type="text" name="cari" value="{{ $cari }}" placeholder="Cari nama, username, atau email..."
                   class="w-full pl-10 pr-9 py-2.5 rounded-2xl border border-slate-200 bg-white text-xs sm:text-sm font-medium text-slate-800 placeholder-slate-400 focus:outline-none focus:border-[#2C99D6] focus:ring-2 focus:ring-sky-100 shadow-2xs transition-all">
            <i class="ri-search-line absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-base"></i>
            @if(!empty($cari))
                <a href="{{ route('admin.pengguna', array_filter(['gor_kode' => $selectedGorKode])) }}" class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600">
                    <i class="ri-close-circle-fill text-base"></i>
                </a>
            @endif
        </form>

        <!-- Tombol + Tambah User -->
        <button type="button" onclick="openAddUserModal()"
                class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-2xl bg-[#2C99D6] hover:bg-[#2380b5] active:scale-95 text-white font-bold text-xs sm:text-sm tracking-wide shadow-md shadow-sky-200 transition-all shrink-0 cursor-pointer">
            <i class="ri-user-add-line text-base"></i>
            <span>Tambah User</span>
        </button>
    </div>

    <!-- ========================================================= -->
    <!-- BAGIAN 1: PETUGAS PER LAPANGAN / GOR (DUA KOLOM SPLIT)    -->
    <!-- ========================================================= -->
    <div class="bg-white rounded-3xl border border-slate-200/90 p-6 sm:p-7 shadow-2xs space-y-5">
        <div class="border-b border-slate-100 pb-3 flex items-center justify-between">
            <div>
                <h2 class="text-base sm:text-lg font-extrabold text-slate-900 tracking-tight">Petugas per Lapangan / GOR</h2>
                <p class="text-xs text-slate-400 mt-0.5">Pilih GOR di sebelah kiri untuk melihat dan mengelola petugas yang bertugas.</p>
            </div>
            <span class="px-3 py-1 rounded-full text-xs font-bold bg-sky-50 text-[#2C99D6] border border-sky-100">
                Mode Penugasan Venue
            </span>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            <!-- Kolom Kiri: Daftar GOR & Jumlah Petugas (lg:col-span-4) -->
            <div class="lg:col-span-4 space-y-2.5">
                <p class="text-xs font-bold text-slate-400 uppercase tracking-wider px-1">Daftar Venue / GOR</p>

                <div class="space-y-2 max-h-[380px] overflow-y-auto pr-1">
                    @forelse($gorList as $gor)
                        @php
                            $isSelected = ($gor->gor_kode === $selectedGorKode);
                            $count = $petugasCounts[$gor->gor_kode] ?? 0;
                        @endphp
                        <a href="{{ route('admin.pengguna', array_filter(['gor_kode' => $gor->gor_kode, 'cari' => $cari])) }}"
                           class="block p-3.5 rounded-2xl border transition-all cursor-pointer {{ $isSelected ? 'border-[#2C99D6] bg-sky-50/70 shadow-2xs ring-1 ring-[#2C99D6]/20' : 'border-slate-200/80 bg-white hover:bg-slate-50' }}">
                            <div class="flex items-center justify-between gap-2">
                                <h3 class="text-xs sm:text-sm font-extrabold text-slate-900 line-clamp-1 {{ $isSelected ? 'text-[#0F5B85]' : '' }}">
                                    {{ $gor->nama_gor }}
                                </h3>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold shrink-0 {{ $count > 0 ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-500' }}">
                                    {{ $count }} Petugas
                                </span>
                            </div>
                            <p class="text-[11px] text-slate-400 mt-1 flex items-center gap-1 font-mono">
                                <span>{{ $gor->gor_kode }}</span>
                                <span>•</span>
                                <span class="truncate">{{ $gor->kota }}</span>
                            </p>
                        </a>
                    @empty
                        <div class="p-6 rounded-2xl border border-dashed border-slate-200 text-center text-slate-400 text-xs">
                            <i class="ri-building-line text-2xl mb-1 block text-slate-300"></i>
                            Belum ada GOR yang terdaftar.
                        </div>
                    @endforelse
                </div>
            </div>

            <!-- Kolom Kanan: Daftar Petugas GOR Terpilih (lg:col-span-8) -->
            <div class="lg:col-span-8 bg-slate-50/70 rounded-2xl border border-slate-200/90 p-5 space-y-4">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-slate-200/80 pb-3">
                    <div>
                        <h3 class="text-sm sm:text-base font-extrabold text-slate-900">
                            {{ $selectedGorModel?->nama_gor ?? ($selectedGorKode ?: 'Seluruh Petugas') }}
                        </h3>
                        <p class="text-xs text-slate-500 mt-0.5">
                            Total: <span class="font-bold text-slate-800">{{ $petugasList->count() }} Petugas Terdaftar</span>
                        </p>
                    </div>

                    @if(!empty($selectedGorKode))
                        <button type="button" onclick="openAddPetugasGorModal('{{ $selectedGorKode }}', '{{ addslashes($selectedGorModel?->nama_gor ?? $selectedGorKode) }}')"
                                class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-[#2C99D6] hover:bg-[#2380b5] text-white text-xs font-bold transition-all shadow-2xs shrink-0 cursor-pointer">
                            <i class="ri-user-add-line"></i>
                            <span>Tambah Petugas GOR Ini</span>
                        </button>
                    @endif
                </div>

                <!-- List Card / Baris Petugas GOR Terpilih -->
                <div class="space-y-3">
                    @forelse($petugasList as $p)
                        <div class="bg-white rounded-2xl border border-slate-200/90 p-4 shadow-2xs flex flex-col sm:flex-row sm:items-center justify-between gap-3 hover:border-slate-300 transition-colors">
                            <div class="flex items-center gap-3">
                                <input type="checkbox" value="{{ $p->id }}" onchange="updateSelectedUsersBar()"
                                       class="user-cb w-4 h-4 rounded text-[#2C99D6] focus:ring-[#2C99D6] cursor-pointer">
                                <div class="w-10 h-10 rounded-full bg-sky-100 text-[#0F5B85] flex items-center justify-center font-extrabold text-xs shrink-0 shadow-2xs">
                                    {{ strtoupper(substr($p->nama, 0, 2)) }}
                                </div>
                                <div>
                                    <h4 class="text-xs sm:text-sm font-bold text-slate-900">{{ $p->nama }}</h4>
                                    <p class="text-[11px] text-slate-400 font-mono mt-0.5">&#64;{{ $p->username }} • {{ $p->email }}</p>
                                    @if($p->no_hp)
                                        <p class="text-[11px] text-slate-500 mt-0.5 flex items-center gap-1">
                                            <i class="ri-phone-line text-slate-400"></i>
                                            <span>{{ $p->no_hp }}</span>
                                        </p>
                                    @endif
                                </div>
                            </div>

                            <div class="flex items-center gap-2 self-end sm:self-auto shrink-0">
                                <button type="button" onclick="openEditUserModal({{ json_encode($p) }})"
                                        class="px-3 py-1.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-bold transition-colors">
                                    <i class="ri-edit-line text-sm text-[#2C99D6]"></i> Edit
                                </button>
                                <button type="button" onclick="confirmDeleteUser({{ $p->id }}, '{{ addslashes($p->nama) }}', 'Petugas')"
                                        class="px-3 py-1.5 rounded-xl bg-red-50 hover:bg-red-100 text-[#EB2F33] text-xs font-bold border border-red-100 transition-colors">
                                    <i class="ri-delete-bin-line text-sm"></i> Hapus
                                </button>
                            </div>
                        </div>
                    @empty
                        <div class="bg-white rounded-2xl border border-dashed border-slate-200 p-8 text-center text-slate-400">
                            <i class="ri-user-unfollow-line text-3xl mb-1 text-slate-300 block"></i>
                            <p class="text-xs font-bold text-slate-700">Belum Ada Petugas Terdaftar di GOR Ini</p>
                            <p class="text-[11px] text-slate-400 mt-0.5">Tambahkan petugas agar dapat mengelola kalender dan memindai e-ticket.</p>
                            @if(!empty($selectedGorKode))
                                <button type="button" onclick="openAddPetugasGorModal('{{ $selectedGorKode }}', '{{ addslashes($selectedGorModel?->nama_gor ?? $selectedGorKode) }}')"
                                        class="mt-3 px-4 py-1.5 rounded-xl bg-sky-50 text-[#2C99D6] hover:bg-sky-100 text-xs font-bold transition-colors cursor-pointer inline-flex items-center gap-1">
                                    <i class="ri-add-line"></i> Tambah Petugas
                                </button>
                            @endif
                        </div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    <!-- ========================================================= -->
    <!-- BAGIAN 2: DAFTAR AKUN PENYEWA                            -->
    <!-- ========================================================= -->
    <div class="bg-white rounded-3xl border border-slate-200/90 p-6 sm:p-7 shadow-2xs space-y-4">
        <div class="border-b border-slate-100 pb-3 flex items-center justify-between">
            <div>
                <h2 class="text-base sm:text-lg font-extrabold text-slate-900 tracking-tight">Akun Penyewa</h2>
                <p class="text-xs text-slate-400 mt-0.5">Total terdaftar: <span class="font-bold text-slate-700">{{ $penyewaList->total() }} Penyewa</span></p>
            </div>
            <span class="px-3 py-1 rounded-full text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-100">
                Penyewa Lapangan
            </span>
        </div>

        <div class="responsive-table overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs sm:text-sm">
                <thead>
                    <tr class="bg-slate-50 text-slate-500 font-bold uppercase text-[10px] sm:text-[11px] tracking-wider border-b border-slate-200/60">
                        <th class="p-3.5 pl-4 w-10">
                            <input type="checkbox" id="check-all-penyewa" onchange="toggleSelectAllUsers(this)"
                                   class="w-4 h-4 rounded text-[#2C99D6] focus:ring-[#2C99D6] cursor-pointer">
                        </th>
                        <th class="p-3.5">Penyewa</th>
                        <th class="p-3.5">Email & Kontak</th>
                        <th class="p-3.5">Status Akun</th>
                        <th class="p-3.5">Terdaftar</th>
                        <th class="p-3.5 pr-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    @forelse($penyewaList as $u)
                        <tr class="hover:bg-slate-50/70 transition-colors">
                            <td class="p-3.5 pl-4 w-10">
                                <input type="checkbox" value="{{ $u->id }}" onchange="updateSelectedUsersBar()"
                                       class="user-cb w-4 h-4 rounded text-[#2C99D6] focus:ring-[#2C99D6] cursor-pointer">
                            </td>
                            <td class="p-3.5">
                                <div class="flex items-center gap-3">
                                    <div class="w-9 h-9 rounded-full bg-emerald-100 text-emerald-800 flex items-center justify-center font-bold text-xs shrink-0">
                                        {{ strtoupper(substr($u->nama, 0, 2)) }}
                                    </div>
                                    <div>
                                        <span class="font-bold text-slate-900 block">{{ $u->nama }}</span>
                                        <span class="text-[11px] text-slate-400 font-mono">&#64;{{ $u->username }}</span>
                                    </div>
                                </div>
                            </td>
                            <td class="p-3.5">
                                <span class="block text-slate-800 font-medium">{{ $u->email }}</span>
                                <span class="text-[11px] text-slate-400">{{ $u->no_hp ?: '-' }}</span>
                            </td>
                            <td class="p-3.5">
                                <span class="inline-block px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase bg-emerald-100 text-emerald-700">
                                    Aktif
                                </span>
                            </td>
                            <td class="p-3.5 text-slate-500 text-xs">
                                {{ $u->created_at ? $u->created_at->format('d M Y') : '-' }}
                            </td>
                            <td class="p-3.5 pr-4 text-right">
                                <div class="flex items-center justify-end gap-1.5">
                                    <button type="button" onclick="openEditUserModal({{ json_encode($u) }})"
                                            class="p-1.5 rounded-lg border border-slate-200 text-slate-600 hover:bg-slate-100 hover:text-[#2C99D6] transition-colors" title="Edit Profil">
                                        <i class="ri-edit-line text-sm"></i>
                                    </button>
                                    <button type="button" onclick="confirmDeleteUser({{ $u->id }}, '{{ addslashes($u->nama) }}', 'Penyewa')"
                                            class="p-1.5 rounded-lg bg-red-50 text-[#EB2F33] hover:bg-red-100 transition-colors" title="Hapus Akun">
                                        <i class="ri-delete-bin-line text-sm"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="p-8 text-center text-slate-400 text-xs">
                                Tidak ada akun penyewa yang ditemukan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="pt-2 flex justify-center">
            {{ $penyewaList->links() }}
        </div>
    </div>

    <!-- ========================================================= -->
    <!-- BAGIAN 3: DAFTAR AKUN ADMINISTRATOR                       -->
    <!-- ========================================================= -->
    <div class="bg-white rounded-3xl border border-slate-200/90 p-6 sm:p-7 shadow-2xs space-y-4">
        <div class="border-b border-slate-100 pb-3 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h2 class="text-base sm:text-lg font-extrabold text-slate-900 tracking-tight">Administrator Sistem</h2>
                <p class="text-xs text-slate-400 mt-0.5">Memiliki hak akses penuh pada master data, tarif, rekapitulasi, dan audit log.</p>
            </div>
            <div class="flex items-center gap-2.5">
                <span class="px-3 py-1 rounded-full text-xs font-bold bg-red-100 text-[#EB2F33] border border-red-200">
                    Super Admin
                </span>
                <!-- Tombol Hapus Admin Terpilih -->
                <button type="button" id="btn-batch-delete-admins" onclick="openBatchDeleteAdminsModal()"
                        class="hidden px-3.5 py-1.5 rounded-xl bg-red-50 hover:bg-red-100 text-[#EB2F33] border border-red-200 font-bold text-xs flex items-center gap-1.5 transition-colors cursor-pointer">
                    <i class="ri-delete-bin-line"></i>
                    <span>Hapus (<span id="count-selected-admins">0</span>) Terpilih</span>
                </button>
            </div>
        </div>

        <!-- Master Checkbox Pilih Semua Admin -->
        @if($adminList->where('id', '!=', Auth::id())->count() > 0)
            <div class="flex items-center justify-between bg-slate-50/80 px-4 py-2.5 rounded-xl border border-slate-200/80 text-xs">
                <label class="flex items-center gap-2.5 cursor-pointer font-semibold text-slate-700 select-none">
                    <input type="checkbox" id="check-all-admins" onchange="toggleSelectAllAdmins(this)"
                           class="w-4 h-4 rounded text-[#EB2F33] focus:ring-[#EB2F33] cursor-pointer">
                    <span>Pilih Semua Admin (Kecuali Akun Anda Sendiri)</span>
                </label>
                <span class="text-[11px] text-slate-400 font-medium">Total: {{ $adminList->count() }} Admin</span>
            </div>
        @endif

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
            @forelse($adminList as $adm)
                @php $isSelf = ($adm->id === Auth::id()); @endphp
                <div class="p-4 rounded-2xl border border-slate-200/90 {{ $isSelf ? 'bg-sky-50/20 ring-2 ring-sky-200' : 'bg-slate-50/50' }} flex items-center justify-between gap-3 relative transition-all">
                    <div class="flex items-center gap-3">
                        @if($isSelf)
                            <span class="w-4 h-4 flex items-center justify-center text-slate-300" title="Akun Anda yang sedang aktif (Terkunci &amp; Dilindungi)">
                                <i class="ri-lock-line text-xs"></i>
                            </span>
                        @else
                            <input type="checkbox" value="{{ $adm->id }}" onchange="updateSelectedAdminsBar()"
                                   class="admin-cb w-4 h-4 rounded text-[#EB2F33] focus:ring-[#EB2F33] cursor-pointer">
                        @endif

                        <div class="w-11 h-11 rounded-2xl bg-gradient-to-tr from-[#EB2F33] to-red-400 text-white flex items-center justify-center font-bold text-xs uppercase shadow-sm shrink-0">
                            {{ strtoupper(substr($adm->nama, 0, 2)) }}
                        </div>
                        <div>
                            <div class="flex items-center gap-1.5 flex-wrap">
                                <h4 class="text-sm font-bold text-slate-900">{{ $adm->nama }}</h4>
                                @if($isSelf)
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-sky-100 text-[#0F5B85] border border-sky-200">
                                        Akun Anda
                                    </span>
                                @endif
                            </div>
                            <p class="text-[11px] font-mono text-slate-400">&#64;{{ $adm->username }}</p>
                            <p class="text-xs text-slate-600 mt-0.5 truncate max-w-[170px]">{{ $adm->email }}</p>
                        </div>
                    </div>

                    <div class="flex items-center gap-1.5">
                        <button type="button" onclick="openEditUserModal({{ json_encode($adm) }})"
                                class="p-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-600 hover:text-[#2C99D6] transition-colors cursor-pointer" title="Edit Akun Admin">
                            <i class="ri-edit-line text-sm"></i>
                        </button>
                        @if(!$isSelf)
                            <button type="button" onclick="confirmDeleteUser({{ $adm->id }}, '{{ addslashes($adm->nama) }}', 'Admin')"
                                    class="p-2 rounded-xl border border-red-200 bg-red-50 hover:bg-red-100 text-[#EB2F33] transition-colors cursor-pointer" title="Hapus Akun Admin">
                                <i class="ri-delete-bin-line text-sm"></i>
                            </button>
                        @endif
                    </div>
                </div>
            @empty
                <div class="col-span-full p-6 text-center text-slate-400 text-xs">
                    Belum ada akun admin terdaftar.
                </div>
            @endforelse
        </div>
    </div>

</div>

<!-- ========================================================= -->
<!-- MODAL TAMBAH USER BARU (ADMIN / PETUGAS / PENYEWA)        -->
<!-- ========================================================= -->
<div id="modal-add-user" class="hidden fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/40 backdrop-blur-xs animate-fade-in">
    <div class="bg-white rounded-3xl p-6 sm:p-8 max-w-lg w-full shadow-2xl border border-slate-200 space-y-5">
        <div class="flex items-center justify-between border-b border-slate-100 pb-3">
            <div>
                <h3 class="text-base font-bold text-slate-900" id="add-user-modal-title">Tambah Pengguna Baru</h3>
                <p class="text-xs text-slate-400 mt-0.5">Lengkapi profil dan hak akses akun baru.</p>
            </div>
            <button type="button" onclick="closeAddUserModal()" class="text-slate-400 hover:text-slate-700 p-1">
                <i class="ri-close-line text-xl"></i>
            </button>
        </div>

        <form method="POST" action="{{ route('admin.pengguna.store') }}" class="space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Peran Akun (Role) <span class="text-[#EB2F33]">*</span></label>
                <select name="role" id="add-user-role" onchange="toggleGorField(this.value, 'add-gor-container')" required
                        class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-xs sm:text-sm font-bold text-slate-800 focus:outline-none focus:border-[#2C99D6] cursor-pointer">
                    <option value="penyewa">Penyewa (Pengguna Umum)</option>
                    <option value="petugas">Petugas Lapangan (Terikat GOR)</option>
                    <option value="admin">Administrator (Super Admin)</option>
                </select>
            </div>

            <!-- Field Pilihan GOR khusus Petugas -->
            <div id="add-gor-container" class="hidden">
                <label class="block text-xs font-bold text-slate-700 mb-1">Venue / GOR Terikat</label>
                @if($gorList->isNotEmpty())
                    <select name="gor_kode" id="add-gor-select"
                            class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-xs sm:text-sm font-bold text-slate-800 focus:outline-none focus:border-[#2C99D6] cursor-pointer">
                        @foreach($gorList as $g)
                            <option value="{{ $g->gor_kode }}">{{ $g->nama_gor }} ({{ $g->gor_kode }})</option>
                        @endforeach
                    </select>
                @else
                    <p class="text-[11px] text-amber-700 bg-amber-50 p-2.5 rounded-xl border border-amber-200">
                        Belum ada data GOR / Venue di sistem. Petugas dapat ditautkan ke GOR nanti setelah GOR ditambahkan.
                    </p>
                @endif
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Nama Lengkap <span class="text-[#EB2F33]">*</span></label>
                    <input type="text" name="nama" required placeholder="Contoh: Budi Santoso"
                           class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-xs sm:text-sm text-slate-800 focus:outline-none focus:border-[#2C99D6]">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Username Unik <span class="text-[#EB2F33]">*</span></label>
                    <input type="text" name="username" required placeholder="contoh: budi_santoso"
                           class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-xs sm:text-sm text-slate-800 focus:outline-none focus:border-[#2C99D6]">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Email <span class="text-[#EB2F33]">*</span></label>
                    <input type="email" name="email" required placeholder="budi@example.com"
                           class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-xs sm:text-sm text-slate-800 focus:outline-none focus:border-[#2C99D6]">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Nomor HP</label>
                    <input type="text" name="no_hp" placeholder="081234567890"
                           class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-xs sm:text-sm text-slate-800 focus:outline-none focus:border-[#2C99D6]">
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Password Baru <span class="text-[#EB2F33]">*</span></label>
                <div class="relative">
                    <input type="password" id="add-user-pass" name="password" required placeholder="Minimal 6 karakter"
                           class="w-full pl-4 pr-10 py-2.5 rounded-xl border border-slate-200 text-xs sm:text-sm text-slate-800 focus:outline-none focus:border-[#2C99D6]">
                    <button type="button" onclick="togglePasswordVisibility('add-user-pass', this)" class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600">
                        <i class="ri-eye-line"></i>
                    </button>
                </div>
            </div>

            <div class="flex items-center justify-end gap-3 pt-3 border-t border-slate-100">
                <button type="button" onclick="closeAddUserModal()"
                        class="px-5 py-2.5 rounded-xl border border-slate-200 text-xs font-bold text-slate-600 hover:bg-slate-50 transition-colors">
                    Batal
                </button>
                <button type="submit"
                        class="px-6 py-2.5 rounded-xl bg-[#2C99D6] hover:bg-[#2380b5] text-white text-xs font-bold shadow-md shadow-sky-200 transition-colors">
                    Simpan Pengguna
                </button>
            </div>
        </form>
    </div>
</div>

<!-- ========================================================= -->
<!-- MODAL EDIT PENGGUNA                                       -->
<!-- ========================================================= -->
<div id="modal-edit-user" class="hidden fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/40 backdrop-blur-xs animate-fade-in">
    <div class="bg-white rounded-3xl p-6 sm:p-8 max-w-lg w-full shadow-2xl border border-slate-200 space-y-5">
        <div class="flex items-center justify-between border-b border-slate-100 pb-3">
            <div>
                <h3 class="text-base font-bold text-slate-900">Edit Profil Pengguna</h3>
                <p class="text-xs text-slate-400 mt-0.5" id="edit-user-subtitle">-</p>
            </div>
            <button type="button" onclick="closeEditUserModal()" class="text-slate-400 hover:text-slate-700 p-1">
                <i class="ri-close-line text-xl"></i>
            </button>
        </div>

        <form id="form-edit-user" method="POST" action="" class="space-y-4">
            @csrf
            @method('PUT')

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Peran Akun (Role) <span class="text-[#EB2F33]">*</span></label>
                <select name="role" id="edit-user-role" onchange="toggleGorField(this.value, 'edit-gor-container')" required
                        class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-xs sm:text-sm font-bold text-slate-800 focus:outline-none focus:border-[#2C99D6] cursor-pointer">
                    <option value="penyewa">Penyewa</option>
                    <option value="petugas">Petugas Lapangan (Terikat GOR)</option>
                    <option value="admin">Administrator</option>
                </select>
            </div>

            <!-- Field Pilihan GOR jika role Petugas -->
            <div id="edit-gor-container" class="hidden">
                <label class="block text-xs font-bold text-slate-700 mb-1">Venue / GOR Terikat</label>
                @if($gorList->isNotEmpty())
                    <select name="gor_kode" id="edit-gor-select"
                            class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-xs sm:text-sm font-bold text-slate-800 focus:outline-none focus:border-[#2C99D6] cursor-pointer">
                        @foreach($gorList as $g)
                            <option value="{{ $g->gor_kode }}">{{ $g->nama_gor }} ({{ $g->gor_kode }})</option>
                        @endforeach
                    </select>
                @else
                    <p class="text-[11px] text-amber-700 bg-amber-50 p-2.5 rounded-xl border border-amber-200">
                        Belum ada data GOR / Venue di sistem. Petugas dapat ditautkan ke GOR nanti setelah GOR ditambahkan.
                    </p>
                @endif
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Nama Lengkap <span class="text-[#EB2F33]">*</span></label>
                    <input type="text" id="edit-nama" name="nama" required
                           class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-xs sm:text-sm text-slate-800 focus:outline-none focus:border-[#2C99D6]">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Username Unik <span class="text-[#EB2F33]">*</span></label>
                    <input type="text" id="edit-username" name="username" required
                           class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-xs sm:text-sm text-slate-800 focus:outline-none focus:border-[#2C99D6]">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Email <span class="text-[#EB2F33]">*</span></label>
                    <input type="email" id="edit-email" name="email" required
                           class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-xs sm:text-sm text-slate-800 focus:outline-none focus:border-[#2C99D6]">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Nomor HP</label>
                    <input type="text" id="edit-nohp" name="no_hp"
                           class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-xs sm:text-sm text-slate-800 focus:outline-none focus:border-[#2C99D6]">
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Password Baru (Kosongkan bila tidak diubah)</label>
                <div class="relative">
                    <input type="password" id="edit-user-pass" name="password" placeholder="Kosongkan jika tetap"
                           class="w-full pl-4 pr-10 py-2.5 rounded-xl border border-slate-200 text-xs sm:text-sm text-slate-800 focus:outline-none focus:border-[#2C99D6]">
                    <button type="button" onclick="togglePasswordVisibility('edit-user-pass', this)" class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600">
                        <i class="ri-eye-line"></i>
                    </button>
                </div>
            </div>

            <div class="flex items-center justify-end gap-3 pt-3 border-t border-slate-100">
                <button type="button" onclick="closeEditUserModal()"
                        class="px-5 py-2.5 rounded-xl border border-slate-200 text-xs font-bold text-slate-600 hover:bg-slate-50 transition-colors">
                    Batal
                </button>
                <button type="submit"
                        class="px-6 py-2.5 rounded-xl bg-[#2C99D6] hover:bg-[#2380b5] text-white text-xs font-bold shadow-md shadow-sky-200 transition-colors">
                    Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
</div>

<!-- ========================================================= -->
<!-- MODAL KONFIRMASI HAPUS PENGGUNA                           -->
<!-- ========================================================= -->
<div id="modal-delete-user" class="hidden fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/40 backdrop-blur-xs animate-fade-in">
    <div class="bg-white rounded-3xl p-6 sm:p-8 max-w-md w-full shadow-2xl border border-slate-200 space-y-5">
        <div class="w-12 h-12 rounded-2xl bg-red-50 text-[#EB2F33] flex items-center justify-center text-2xl mx-auto">
            <i class="ri-user-unfollow-line"></i>
        </div>

        <div class="text-center space-y-1.5">
            <h3 class="text-base font-bold text-slate-900">Konfirmasi Hapus Akun</h3>
            <p class="text-xs text-slate-500 leading-relaxed">
                Apakah Anda yakin ingin menghapus akun <span id="del-user-role" class="font-bold"></span>:
                <br>
                <span id="del-user-name" class="font-extrabold text-slate-800 text-sm"></span>?
            </p>
        </div>

        <form id="form-delete-user" method="POST" action="" class="flex items-center justify-center gap-3 pt-2">
            @csrf
            @method('DELETE')
            <button type="button" onclick="closeDeleteUserModal()"
                    class="px-5 py-2.5 rounded-xl border border-slate-200 text-xs font-bold text-slate-600 hover:bg-slate-50 transition-colors">
                Batal
            </button>
            <button type="submit"
                    class="px-5 py-2.5 rounded-xl bg-[#EB2F33] hover:bg-red-700 text-white text-xs font-bold shadow-md shadow-red-200 transition-colors">
                Ya, Hapus Akun
            </button>
        </form>
    </div>
</div>

<!-- Floating Bar Hapus Massal Pengguna -->
<div id="floating-batch-users-bar" class="hidden fixed bottom-6 left-1/2 -translate-x-1/2 z-50 w-full max-w-lg px-4">
    <div class="bg-slate-900/90 text-white backdrop-blur-md p-4 rounded-3xl shadow-2xl border border-white/20 flex items-center justify-between gap-4 animate-fade-in">
        <div>
            <p class="text-xs text-sky-200 font-semibold"><span id="selected-users-count">0</span> Pengguna Terpilih</p>
            <p class="text-[11px] text-slate-300">Siap dihapus secara bersamaan</p>
        </div>
        <div class="flex items-center gap-2">
            <button type="button" onclick="cancelBatchUsers()" class="px-3.5 py-2 rounded-xl border border-white/30 hover:bg-white/10 text-white font-bold text-xs transition-colors cursor-pointer">
                Batal
            </button>
            <button type="button" onclick="openBatchDeleteUsersModal()" class="px-4 py-2 rounded-xl bg-[#EB2F33] hover:bg-red-700 active:scale-95 text-white font-bold text-xs tracking-wide shadow-md shadow-red-600 transition-all cursor-pointer">
                Hapus Terpilih
            </button>
        </div>
    </div>
</div>

<!-- Modal Konfirmasi Hapus Massal Pengguna -->
<div id="modal-batch-delete-users" class="hidden fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/40 backdrop-blur-xs animate-fade-in">
    <div class="bg-white rounded-3xl p-6 sm:p-8 max-w-md w-full shadow-2xl border border-slate-200 space-y-5">
        <div class="w-12 h-12 rounded-2xl bg-red-50 text-[#EB2F33] flex items-center justify-center text-2xl mx-auto">
            <i class="ri-delete-bin-2-line"></i>
        </div>

        <div class="text-center space-y-1.5">
            <h3 class="text-base font-bold text-slate-900">Konfirmasi Hapus Massal Pengguna</h3>
            <p class="text-xs text-slate-500 leading-relaxed">
                Anda memilih <span id="batch-del-user-count" class="font-bold text-[#EB2F33]">0</span> akun pengguna untuk dihapus.
                <br>
                <span class="text-[#EB2F33] font-medium">Tindakan ini tidak dapat dibatalkan. Akun admin Anda sendiri tidak akan ikut terhapus.</span>
            </p>
        </div>

        <form id="form-batch-delete-users" method="POST" action="{{ route('admin.pengguna.destroy_massal') }}" class="space-y-4">
            @csrf
            @method('DELETE')
            <div id="batch-user-hidden-inputs"></div>

            <div class="flex items-center justify-center gap-3 pt-2">
                <button type="button" onclick="closeBatchDeleteUsersModal()"
                        class="px-5 py-2.5 rounded-xl border border-slate-200 text-xs font-bold text-slate-600 hover:bg-slate-50 transition-colors cursor-pointer">
                    Batal
                </button>
                <button type="submit"
                        class="px-5 py-2.5 rounded-xl bg-[#EB2F33] hover:bg-red-700 text-white text-xs font-bold shadow-md shadow-red-200 transition-colors cursor-pointer">
                    Ya, Hapus Semua Terpilih
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Konfirmasi Hapus Massal Akun Admin -->
<div id="modal-batch-delete-admins" class="hidden fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/40 backdrop-blur-xs animate-fade-in">
    <div class="bg-white rounded-3xl p-6 sm:p-8 max-w-md w-full shadow-2xl border border-slate-200 space-y-5">
        <div class="w-12 h-12 rounded-2xl bg-red-50 text-[#EB2F33] flex items-center justify-center text-2xl mx-auto">
            <i class="ri-delete-bin-2-line"></i>
        </div>

        <div class="text-center space-y-1.5">
            <h3 class="text-base font-bold text-slate-900">Konfirmasi Hapus Massal Akun Admin</h3>
            <p class="text-xs text-slate-500 leading-relaxed">
                Anda memilih <span id="batch-del-admin-count" class="font-bold text-[#EB2F33]">0</span> akun administrator untuk dihapus.
                <br>
                <span class="text-[#EB2F33] font-medium">Tindakan ini permanen. Akun admin Anda sendiri tidak akan ikut terhapus.</span>
            </p>
        </div>

        <form id="form-batch-delete-admins" method="POST" action="{{ route('admin.pengguna.destroy_massal') }}" class="space-y-4">
            @csrf
            @method('DELETE')
            <div id="batch-admin-hidden-inputs"></div>

            <div class="flex items-center justify-center gap-3 pt-2">
                <button type="button" onclick="closeBatchDeleteAdminsModal()"
                        class="px-5 py-2.5 rounded-xl border border-slate-200 text-xs font-bold text-slate-600 hover:bg-slate-50 transition-colors cursor-pointer">
                    Batal
                </button>
                <button type="submit"
                        class="px-5 py-2.5 rounded-xl bg-[#EB2F33] hover:bg-red-700 text-white text-xs font-bold shadow-md shadow-red-200 transition-colors cursor-pointer">
                    Ya, Hapus Admin Terpilih
                </button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
    function toggleGorField(role, containerId) {
        const container = document.getElementById(containerId);
        if (container) {
            container.classList.toggle('hidden', role !== 'petugas');
        }
    }

    function togglePasswordVisibility(inputId, btn) {
        const input = document.getElementById(inputId);
        if (!input) return;
        const icon = btn.querySelector('i');
        if (input.type === 'password') {
            input.type = 'text';
            icon.className = 'ri-eye-off-line';
        } else {
            input.type = 'password';
            icon.className = 'ri-eye-line';
        }
    }

    function openAddUserModal() {
        document.getElementById('add-user-modal-title').innerText = 'Tambah Pengguna Baru';
        document.getElementById('add-user-role').value = 'penyewa';
        toggleGorField('penyewa', 'add-gor-container');
        document.getElementById('modal-add-user').classList.remove('hidden');
    }

    function openAddPetugasGorModal(gorKode, namaGor) {
        document.getElementById('add-user-modal-title').innerText = `Tambah Petugas: ${namaGor}`;
        const roleSelect = document.getElementById('add-user-role');
        roleSelect.value = 'petugas';
        toggleGorField('petugas', 'add-gor-container');

        const gorSelect = document.getElementById('add-gor-select');
        if (gorSelect) gorSelect.value = gorKode;

        document.getElementById('modal-add-user').classList.remove('hidden');
    }

    function closeAddUserModal() {
        document.getElementById('modal-add-user').classList.add('hidden');
    }

    function openEditUserModal(user) {
        document.getElementById('edit-user-subtitle').innerText = `ID #${user.id} • Terdaftar sejak ${user.created_at ? new Date(user.created_at).toLocaleDateString('id-ID') : '-'}`;
        document.getElementById('form-edit-user').action = `/admin/pengguna/${user.id}`;

        document.getElementById('edit-nama').value = user.nama || '';
        document.getElementById('edit-username').value = user.username || '';
        document.getElementById('edit-email').value = user.email || '';
        document.getElementById('edit-nohp').value = user.no_hp || '';
        document.getElementById('edit-user-pass').value = '';

        const roleSelect = document.getElementById('edit-user-role');
        roleSelect.value = user.role || 'penyewa';
        toggleGorField(user.role, 'edit-gor-container');

        const gorSelect = document.getElementById('edit-gor-select');
        if (gorSelect) {
            if (user.gor_kode) {
                gorSelect.value = user.gor_kode;
            } else if (gorSelect.options.length > 0) {
                gorSelect.selectedIndex = 0;
            }
        }

        document.getElementById('modal-edit-user').classList.remove('hidden');
    }

    function closeEditUserModal() {
        document.getElementById('modal-edit-user').classList.add('hidden');
    }

    function confirmDeleteUser(id, nama, role) {
        const modal = document.getElementById('modal-delete-user');
        const form = document.getElementById('form-delete-user');
        form.action = `/admin/pengguna/${id}`;
        document.getElementById('del-user-name').innerText = nama;
        document.getElementById('del-user-role').innerText = role;
        modal.classList.remove('hidden');
    }

    function closeDeleteUserModal() {
        document.getElementById('modal-delete-user').classList.add('hidden');
    }

    function toggleSelectAllUsers(master) {
        const checkboxes = document.querySelectorAll('.user-cb');
        checkboxes.forEach(cb => {
            cb.checked = master.checked;
        });
        updateSelectedUsersBar();
    }

    function updateSelectedUsersBar() {
        const selected = document.querySelectorAll('.user-cb:checked');
        const bar = document.getElementById('floating-batch-users-bar');
        const countSpan = document.getElementById('selected-users-count');
        const master = document.getElementById('check-all-penyewa');
        const all = document.querySelectorAll('.user-cb');

        if (countSpan) countSpan.innerText = selected.length;
        if (bar) {
            if (selected.length > 0) {
                bar.classList.remove('hidden');
            } else {
                bar.classList.add('hidden');
            }
        }
        if (master && all.length > 0) {
            master.checked = (selected.length === all.length);
        }
    }

    function cancelBatchUsers() {
        const checkboxes = document.querySelectorAll('.user-cb');
        checkboxes.forEach(cb => cb.checked = false);
        const master = document.getElementById('check-all-penyewa');
        if (master) master.checked = false;
        updateSelectedUsersBar();
    }

    function openBatchDeleteUsersModal() {
        const selected = document.querySelectorAll('.user-cb:checked');
        if (selected.length === 0) return;

        const modal = document.getElementById('modal-batch-delete-users');
        const countSpan = document.getElementById('batch-del-user-count');
        const container = document.getElementById('batch-user-hidden-inputs');

        if (countSpan) countSpan.innerText = selected.length;
        if (container) {
            container.innerHTML = '';
            selected.forEach(cb => {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'selected_user_ids[]';
                input.value = cb.value;
                container.appendChild(input);
            });
        }

        if (modal) modal.classList.remove('hidden');
    }

    function closeBatchDeleteUsersModal() {
        const modal = document.getElementById('modal-batch-delete-users');
        if (modal) modal.classList.add('hidden');
    }

    // -------------------------------------------------------------
    // Fungsi Hapus Massal Akun Administrator
    // -------------------------------------------------------------
    function toggleSelectAllAdmins(master) {
        const checkboxes = document.querySelectorAll('.admin-cb');
        checkboxes.forEach(cb => {
            cb.checked = master.checked;
        });
        updateSelectedAdminsBar();
    }

    function updateSelectedAdminsBar() {
        const selected = document.querySelectorAll('.admin-cb:checked');
        const all = document.querySelectorAll('.admin-cb');
        const master = document.getElementById('check-all-admins');
        const btnBatch = document.getElementById('btn-batch-delete-admins');
        const countSpan = document.getElementById('count-selected-admins');

        if (countSpan) countSpan.innerText = selected.length;
        if (btnBatch) {
            if (selected.length > 0) {
                btnBatch.classList.remove('hidden');
            } else {
                btnBatch.classList.add('hidden');
            }
        }
        if (master && all.length > 0) {
            master.checked = (selected.length === all.length);
        }
    }

    function openBatchDeleteAdminsModal() {
        const selected = document.querySelectorAll('.admin-cb:checked');
        if (selected.length === 0) return;

        const modal = document.getElementById('modal-batch-delete-admins');
        const countSpan = document.getElementById('batch-del-admin-count');
        const container = document.getElementById('batch-admin-hidden-inputs');

        if (countSpan) countSpan.innerText = selected.length;
        if (container) {
            container.innerHTML = '';
            selected.forEach(cb => {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'selected_user_ids[]';
                input.value = cb.value;
                container.appendChild(input);
            });
        }

        if (modal) modal.classList.remove('hidden');
    }

    function closeBatchDeleteAdminsModal() {
        const modal = document.getElementById('modal-batch-delete-admins');
        if (modal) modal.classList.add('hidden');
    }
</script>
@endpush
@endsection
