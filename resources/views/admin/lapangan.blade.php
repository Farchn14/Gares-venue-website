@extends('layouts.admin')

@section('title', 'Manajemen Lapangan & Tarif — Admin Garés')
@section('page_title', 'Kelola GOR, Court & Tarif')
@section('page_subtitle', 'Pengaturan master venue, detail court, fasilitas, dan slot harga weekday/weekend.')

@section('content')
<div class="space-y-6">
    <!-- Top Action Bar -->
    <div class="glass-card p-5 rounded-3xl flex flex-col sm:flex-row items-center justify-between gap-4">
        <div>
            <h2 class="text-base font-bold text-slate-800">Daftar Lapangan & Court Aktif</h2>
            <p class="text-xs text-slate-400">Total terdaftar: {{ $lapanganList->total() }} Court</p>
        </div>

        <button type="button" class="px-5 py-2.5 rounded-xl bg-[#2C99D6] hover:bg-[#2284bc] active:scale-95 text-white font-bold text-xs tracking-wide shadow-md shadow-sky-200 transition-all flex items-center gap-2">
            <i class="ri-add-line text-base"></i>
            <span>Tambah Court Baru</span>
        </button>
    </div>

    <!-- Table -->
    <div class="glass-card rounded-3xl overflow-hidden border border-slate-200/90 shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs sm:text-sm">
                <thead>
                    <tr class="bg-slate-50/80 text-slate-500 font-bold uppercase text-[11px] tracking-wider border-b border-slate-200/60">
                        <th class="p-4 pl-6">Venue & Court</th>
                        <th class="p-4">Cabang Olahraga</th>
                        <th class="p-4">Kota & Alamat</th>
                        <th class="p-4">Tipe & Lantai</th>
                        <th class="p-4">Jam Operasional</th>
                        <th class="p-4">Status</th>
                        <th class="p-4 pr-6 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    @forelse($lapanganList as $item)
                        <tr class="hover:bg-slate-50/60 transition-colors">
                            <td class="p-4 pl-6">
                                <span class="font-bold text-slate-900 block">{{ $item->nama_court }}</span>
                                <span class="text-[11px] text-[#2C99D6] font-semibold">{{ $item->nama_gor }} ({{ $item->gor_kode }})</span>
                            </td>
                            <td class="p-4">
                                <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-sky-50 text-[#2C99D6]">
                                    {{ $item->jenisLapangan->nama ?? '-' }}
                                </span>
                            </td>
                            <td class="p-4">
                                <span class="font-medium text-slate-800 block">{{ $item->kota }}</span>
                                <span class="text-[11px] text-slate-400 truncate max-w-xs block">{{ $item->alamat }}</span>
                            </td>
                            <td class="p-4">
                                <span class="block font-medium">{{ $item->tipe_area }}</span>
                                <span class="text-[11px] text-slate-400">{{ $item->jenis_lantai ?? '-' }}</span>
                            </td>
                            <td class="p-4">
                                <span class="block font-medium">{{ substr($item->jam_buka, 0, 5) }} - {{ substr($item->jam_tutup, 0, 5) }}</span>
                                <span class="text-[11px] text-amber-600">Lampu: {{ substr($item->jam_mulai_lampu, 0, 5) }}</span>
                            </td>
                            <td class="p-4">
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase bg-emerald-100 text-emerald-700">
                                    {{ $item->status }}
                                </span>
                            </td>
                            <td class="p-4 pr-6 text-right">
                                <button type="button" class="p-2 rounded-xl bg-slate-100 hover:bg-[#2C99D6] hover:text-white text-slate-600 transition-colors inline-block" title="Edit Court & Tarif">
                                    <i class="ri-edit-line"></i>
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="p-8 text-center text-slate-400 text-xs">
                                Belum ada court lapangan terdaftar.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="p-4 border-t border-slate-100">
            {{ $lapanganList->links() }}
        </div>
    </div>
</div>
@endsection
