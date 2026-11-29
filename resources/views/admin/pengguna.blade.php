@extends('layouts.admin')

@section('title', 'Manajemen Pengguna — Admin Garés')
@section('page_title', 'Manajemen Akun Pengguna')
@section('page_subtitle', 'Kelola hak akses dan akun terdaftar (Penyewa, Petugas per GOR, Admin).')

@section('content')
<div class="glass-card rounded-3xl overflow-hidden border border-slate-200/90 shadow-sm">
    <div class="p-6 border-b border-slate-100 flex items-center justify-between">
        <div>
            <h2 class="font-bold text-base text-slate-800">Daftar Semua Pengguna</h2>
            <p class="text-xs text-slate-400">Total pengguna: {{ $users->total() }} akun</p>
        </div>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse text-xs sm:text-sm">
            <thead>
                <tr class="bg-slate-50/80 text-slate-500 font-bold uppercase text-[11px] tracking-wider border-b border-slate-200/60">
                    <th class="p-4 pl-6">Nama & Username</th>
                    <th class="p-4">Email</th>
                    <th class="p-4">Nomor HP</th>
                    <th class="p-4">Peran (Role)</th>
                    <th class="p-4">GOR Terikat</th>
                    <th class="p-4 pr-6">Terdaftar Sejak</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 text-slate-700">
                @forelse($users as $user)
                    <tr class="hover:bg-slate-50/60 transition-colors">
                        <td class="p-4 pl-6">
                            <span class="font-bold text-slate-900 block">{{ $user->nama }}</span>
                            <span class="text-[11px] text-slate-400 font-mono">&#64;{{ $user->username }}</span>
                        </td>
                        <td class="p-4 font-medium">{{ $user->email }}</td>
                        <td class="p-4 text-slate-500">{{ $user->no_hp ?? '-' }}</td>
                        <td class="p-4">
                            <span class="inline-block px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider
                                {{ $user->role === 'admin' ? 'bg-red-100 text-[#EB2F33]' : '' }}
                                {{ $user->role === 'petugas' ? 'bg-sky-100 text-[#2C99D6]' : '' }}
                                {{ $user->role === 'penyewa' ? 'bg-emerald-100 text-emerald-700' : '' }}
                            ">
                                {{ $user->role }}
                            </span>
                        </td>
                        <td class="p-4">
                            @if($user->gor_kode)
                                <span class="px-2 py-0.5 rounded bg-slate-100 font-mono text-xs font-bold text-slate-700">
                                    {{ $user->gor_kode }}
                                </span>
                            @else
                                <span class="text-slate-400 text-xs">-</span>
                            @endif
                        </td>
                        <td class="p-4 pr-6 text-slate-500 text-xs">
                            {{ $user->created_at ? $user->created_at->format('d M Y, H:i') : '-' }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="p-8 text-center text-slate-400 text-xs">
                            Belum ada pengguna terdaftar.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="p-4 border-t border-slate-100">
        {{ $users->links() }}
    </div>
</div>
@endsection
