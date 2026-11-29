@extends('layouts.admin')

@section('title', 'Rekap Pendapatan — Admin Garés')
@section('page_title', 'Rekap & Analitik Pendapatan')
@section('page_subtitle', 'Tinjauan performa reservasi dan rekapitulasi keuangan seluruh venue.')

@section('content')
<div class="space-y-6">
    <!-- Stat Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-6">
        <div class="glass-card p-6 rounded-3xl border border-slate-200/90 flex items-center gap-4">
            <div class="w-12 h-12 rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-2xl">
                <i class="ri-money-dollar-circle-line"></i>
            </div>
            <div>
                <p class="text-xs font-semibold text-slate-400">Total Pendapatan Terverifikasi</p>
                <h3 class="text-xl sm:text-2xl font-extrabold text-slate-900 mt-0.5">
                    Rp {{ number_format($totalPendapatan, 0, ',', '.') }}
                </h3>
            </div>
        </div>

        <div class="glass-card p-6 rounded-3xl border border-slate-200/90 flex items-center gap-4">
            <div class="w-12 h-12 rounded-2xl bg-sky-50 text-[#2C99D6] flex items-center justify-center text-2xl">
                <i class="ri-file-list-3-line"></i>
            </div>
            <div>
                <p class="text-xs font-semibold text-slate-400">Total Transaksi Sesi</p>
                <h3 class="text-xl sm:text-2xl font-extrabold text-slate-900 mt-0.5">
                    {{ $totalBooking }} Reservasi
                </h3>
            </div>
        </div>

        <div class="glass-card p-6 rounded-3xl border border-slate-200/90 flex items-center gap-4">
            <div class="w-12 h-12 rounded-2xl bg-purple-50 text-purple-600 flex items-center justify-center text-2xl">
                <i class="ri-shield-check-line"></i>
            </div>
            <div>
                <p class="text-xs font-semibold text-slate-400">Audit & Integritas Data</p>
                <h3 class="text-xl sm:text-2xl font-extrabold text-slate-900 mt-0.5">
                    TiDB Terhubung
                </h3>
            </div>
        </div>
    </div>

    <!-- Recent Bookings Table -->
    <div class="glass-card rounded-3xl overflow-hidden border border-slate-200/90 shadow-sm">
        <div class="p-6 border-b border-slate-100 flex items-center justify-between">
            <h2 class="font-bold text-base text-slate-800">Transaksi Terbaru Seluruh GOR</h2>
            <span class="text-xs text-slate-400">10 Transaksi Terakhir</span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs sm:text-sm">
                <thead>
                    <tr class="bg-slate-50/80 text-slate-500 font-bold uppercase text-[11px] tracking-wider border-b border-slate-200/60">
                        <th class="p-4 pl-6">Kode Booking</th>
                        <th class="p-4">Venue & Court</th>
                        <th class="p-4">Pemesan</th>
                        <th class="p-4">Tanggal & Waktu</th>
                        <th class="p-4">Total</th>
                        <th class="p-4 pr-6">Status Bayar</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    @forelse($recentBookings as $b)
                        <tr class="hover:bg-slate-50/60 transition-colors">
                            <td class="p-4 pl-6 font-mono font-bold text-slate-800">{{ $b->kode_booking }}</td>
                            <td class="p-4">
                                <span class="font-semibold text-slate-800 block">{{ $b->lapangan->nama_court ?? '-' }}</span>
                                <span class="text-[11px] text-slate-400">{{ $b->lapangan->nama_gor ?? '-' }}</span>
                            </td>
                            <td class="p-4">{{ $b->nama_pemesan }}</td>
                            <td class="p-4">
                                <span class="block">{{ \Carbon\Carbon::parse($b->tanggal)->format('d/m/Y') }}</span>
                                <span class="text-[11px] text-slate-400">{{ substr($b->jam_mulai, 0, 5) }} - {{ substr($b->jam_selesai, 0, 5) }}</span>
                            </td>
                            <td class="p-4 font-bold text-slate-900">Rp {{ number_format($b->total_harga, 0, ',', '.') }}</td>
                            <td class="p-4 pr-6">
                                <span class="inline-block px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase
                                    {{ $b->status_bayar === 'lunas' ? 'bg-emerald-100 text-emerald-700' : '' }}
                                    {{ $b->status_bayar === 'belum_bayar' ? 'bg-amber-100 text-amber-700' : '' }}
                                    {{ $b->status_bayar === 'refund' ? 'bg-red-100 text-[#EB2F33]' : '' }}
                                    {{ $b->status_bayar === 'keranjang' ? 'bg-slate-100 text-slate-700' : '' }}
                                ">
                                    {{ $b->status_bayar }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="p-8 text-center text-slate-400 text-xs">Belum ada transaksi.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
