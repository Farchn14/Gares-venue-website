@extends('layouts.admin')

@section('title', 'Audit Log Sistem — Admin Garés')
@section('page_title', 'Audit Log & Rekam Jejak Sistem')
@section('page_subtitle', 'Pencatatan riwayat aktivitas pengguna, perubahan data, dan transaksi.')

@section('content')
<div class="glass-card rounded-3xl overflow-hidden border border-slate-200/90 shadow-sm">
    <div class="p-6 border-b border-slate-100 flex items-center justify-between">
        <div>
            <h2 class="font-bold text-base text-slate-800">Catatan Aktivitas Terpusat</h2>
            <p class="text-xs text-slate-400">Total catatan: {{ $logs->total() }} log (Dipaginasi 20 per halaman)</p>
        </div>
        <div class="flex items-center gap-2">
            <span class="px-3 py-1 rounded-full bg-emerald-100 text-emerald-700 text-xs font-bold flex items-center gap-1.5">
                <i class="ri-shield-check-fill"></i>
                <span>Tercatat Aman di TiDB</span>
            </span>
        </div>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse text-xs sm:text-sm">
            <thead>
                <tr class="bg-slate-50/80 text-slate-500 font-bold uppercase text-[11px] tracking-wider border-b border-slate-200/60">
                    <th class="p-4 pl-6">ID & Waktu</th>
                    <th class="p-4">Pengguna</th>
                    <th class="p-4">Peran (Role)</th>
                    <th class="p-4">Aksi</th>
                    <th class="p-4">Keterangan Aktivitas</th>
                    <th class="p-4 pr-6">IP Address</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 text-slate-700">
                @forelse($logs as $log)
                    <tr class="hover:bg-slate-50/60 transition-colors">
                        <td class="p-4 pl-6 font-mono text-xs text-slate-500">
                            <span class="font-bold text-slate-800 block">#{{ $log->id }}</span>
                            <span class="text-[11px] text-slate-400">{{ $log->created_at ? $log->created_at->format('d/m/Y H:i:s') : '-' }}</span>
                        </td>
                        <td class="p-4">
                            @if($log->user)
                                <span class="font-bold text-slate-900 block">{{ $log->user->nama }}</span>
                                <span class="text-[11px] text-slate-400 font-mono">&#64;{{ $log->user->username }}</span>
                            @else
                                <span class="text-slate-400 italic">Sistem / Tamu</span>
                            @endif
                        </td>
                        <td class="p-4">
                            <span class="inline-block px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase
                                {{ $log->role === 'admin' ? 'bg-red-100 text-[#EB2F33]' : '' }}
                                {{ $log->role === 'petugas' ? 'bg-sky-100 text-[#2C99D6]' : '' }}
                                {{ $log->role === 'penyewa' ? 'bg-emerald-100 text-emerald-700' : '' }}
                            ">
                                {{ $log->role ?? 'SISTEM' }}
                            </span>
                        </td>
                        <td class="p-4">
                            <span class="px-2 py-0.5 rounded bg-slate-100 font-mono text-xs font-bold text-slate-700">
                                {{ $log->aksi }}
                            </span>
                        </td>
                        <td class="p-4 max-w-md">
                            <p class="text-xs text-slate-700 leading-relaxed">{{ $log->keterangan }}</p>
                        </td>
                        <td class="p-4 pr-6 font-mono text-xs text-slate-400">
                            {{ $log->ip_address ?? '127.0.0.1' }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="p-8 text-center text-slate-400 text-xs">
                            Belum ada riwayat audit log.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="p-4 border-t border-slate-100">
        {{ $logs->links() }}
    </div>
</div>
@endsection
