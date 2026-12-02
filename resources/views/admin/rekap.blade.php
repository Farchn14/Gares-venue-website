@extends('layouts.admin')

@section('title', 'Rekap Pendapatan — Admin Garés')
@section('page_title', 'Rekap Pendapatan')
@section('page_subtitle', 'Pantau tren pendapatan tahunan maupun bulanan serta rincian per GOR dan court.')

@section('content')
<div class="space-y-6">

    <!-- Top Action Bar -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-black text-slate-900 tracking-tight">Rekap Pendapatan</h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-1">Pantau tren pendapatan tahunan maupun bulanan serta rincian per GOR dan court.</p>
        </div>

        <div class="flex items-center gap-3">
            <a href="{{ route('admin.rekap.ekspor_pdf', request()->query()) }}" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl border border-slate-200 bg-white text-slate-700 text-xs font-bold hover:bg-slate-50 shadow-sm transition">
                <i class="ri-file-pdf-2-line text-[#EB2F33] text-base"></i>
                <span>Ekspor PDF</span>
            </a>
            <a href="{{ route('admin.rekap.ekspor_excel', request()->query()) }}" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-[#0F5B7A] hover:bg-[#0D4F6A] text-white text-xs font-bold shadow-sm transition">
                <i class="ri-file-excel-2-line text-base"></i>
                <span>Ekspor Excel</span>
            </a>
        </div>
    </div>

    <!-- Filter Bar Card -->
    <div class="bg-white rounded-2xl border border-slate-200/90 p-3 sm:px-6 sm:py-3.5 shadow-sm flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <!-- Segmented Toggle Tahunan vs Bulanan -->
        <div class="inline-flex items-center p-1 bg-slate-100 rounded-xl self-start md:self-auto">
            <a href="{{ route('admin.rekap', array_merge(request()->query(), ['periode' => 'tahunan'])) }}"
               class="px-5 py-1.5 rounded-lg text-xs font-bold transition-all {{ $periode === 'tahunan' ? 'bg-white text-slate-900 shadow-sm' : 'text-slate-500 hover:text-slate-800' }}">
                Tahunan
            </a>
            <a href="{{ route('admin.rekap', array_merge(request()->query(), ['periode' => 'bulanan'])) }}"
               class="px-5 py-1.5 rounded-lg text-xs font-bold transition-all {{ $periode === 'bulanan' ? 'bg-white text-slate-900 shadow-sm' : 'text-slate-500 hover:text-slate-800' }}">
                Bulanan
            </a>
        </div>

        <!-- Filter Dropdown Form -->
        <form method="GET" action="{{ route('admin.rekap') }}" id="filterForm" class="flex items-center gap-2 text-xs">
            <input type="hidden" name="periode" value="{{ $periode }}">

            @if($periode === 'tahunan')
                <span class="text-slate-500 font-semibold">Rentang Tahun</span>
                <select name="tahun_awal" onchange="document.getElementById('filterForm').submit()" class="px-3 py-1.5 rounded-xl border border-slate-200 bg-white text-slate-800 font-semibold focus:outline-none focus:border-[#2C99D6] transition">
                    @foreach($availableYears as $y)
                        <option value="{{ $y }}" {{ $tahunAwal == $y ? 'selected' : '' }}>{{ $y }}</option>
                    @endforeach
                </select>
                <span class="text-slate-400">–</span>
                <select name="tahun_akhir" onchange="document.getElementById('filterForm').submit()" class="px-3 py-1.5 rounded-xl border border-slate-200 bg-white text-slate-800 font-semibold focus:outline-none focus:border-[#2C99D6] transition">
                    @foreach($availableYears as $y)
                        <option value="{{ $y }}" {{ $tahunAkhir == $y ? 'selected' : '' }}>{{ $y }}</option>
                    @endforeach
                </select>
            @else
                <span class="text-slate-500 font-semibold">Pilih Bulan & Tahun</span>
                <select name="bulan" onchange="document.getElementById('filterForm').submit()" class="px-3 py-1.5 rounded-xl border border-slate-200 bg-white text-slate-800 font-semibold focus:outline-none focus:border-[#2C99D6] transition">
                    @for($m = 1; $m <= 12; $m++)
                        <option value="{{ $m }}" {{ $bulan == $m ? 'selected' : '' }}>
                            {{ \Carbon\Carbon::create(2026, $m, 1)->locale('id')->isoFormat('MMMM') }}
                        </option>
                    @endfor
                </select>
                <select name="tahun" onchange="document.getElementById('filterForm').submit()" class="px-3 py-1.5 rounded-xl border border-slate-200 bg-white text-slate-800 font-semibold focus:outline-none focus:border-[#2C99D6] transition">
                    @foreach($availableYears as $y)
                        <option value="{{ $y }}" {{ $tahun == $y ? 'selected' : '' }}>{{ $y }}</option>
                    @endforeach
                </select>
            @endif
        </form>
    </div>

    <!-- Area Chart Card (Tren Pendapatan) -->
    <div class="bg-white rounded-3xl border border-slate-200/90 p-6 sm:p-8 shadow-sm">
        <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-4 mb-6">
            <div>
                <h2 class="text-lg font-bold text-slate-900">Tren Pendapatan</h2>
                <p class="text-xs text-slate-400 mt-0.5">
                    @if($periode === 'tahunan')
                        Mode Tahunan • {{ $tahunAwal }} – {{ $tahunAkhir }}
                    @else
                        Mode Bulanan • {{ \Carbon\Carbon::create($tahun, $bulan)->locale('id')->isoFormat('MMMM Y') }}
                    @endif
                </p>
            </div>
            <div class="sm:text-right">
                <span class="block text-[11px] font-semibold text-slate-400 uppercase tracking-wider">Total Semua Pendapatan</span>
                <span class="text-2xl sm:text-3xl font-black text-[#0F5B7A] tracking-tight">
                    Rp {{ number_format($totalPendapatan, 0, ',', '.') }}
                </span>
            </div>
        </div>

        <!-- Canvas Container -->
        <div class="w-full relative" style="height: 280px;">
            <canvas id="revenueChart"></canvas>
        </div>
    </div>

    <!-- Tabel Rincian Breakdown per GOR & Court -->
    <div class="bg-white rounded-3xl overflow-hidden border border-slate-200/90 shadow-sm">
        <div class="responsive-table overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs sm:text-sm">
                <thead>
                    <tr class="bg-slate-50/70 border-b border-slate-100 text-slate-400 font-bold uppercase text-[11px] tracking-wider">
                        <th class="py-4 px-6">Lapangan / GOR</th>
                        <th class="py-4 px-6">Court</th>
                        <th class="py-4 px-6">Jumlah Booking</th>
                        <th class="py-4 px-6 text-right">Nominal Pendapatan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    @forelse($courtBreakdown as $c)
                        <tr class="hover:bg-slate-50/50 transition-colors">
                            <td class="py-4 px-6 font-bold text-slate-900">{{ $c->nama_gor }}</td>
                            <td class="py-4 px-6 text-slate-600">{{ $c->nama_court }}</td>
                            <td class="py-4 px-6 font-medium text-slate-700">{{ number_format($c->total_booking, 0, ',', '.') }} Booking</td>
                            <td class="py-4 px-6 text-right font-mono font-bold text-slate-900">Rp {{ number_format($c->total_pendapatan, 0, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="p-8 text-center text-slate-400 text-xs">Belum ada rincian data transaksi untuk periode ini.</td>
                        </tr>
                    @endforelse

                    <!-- Grand Total Row -->
                    <tr class="bg-slate-50/80 font-bold border-t-2 border-slate-200">
                        <td class="py-5 px-6 font-black text-slate-900 text-sm">Total Keseluruhan</td>
                        <td class="py-5 px-6"></td>
                        <td class="py-5 px-6 font-bold text-slate-900 text-sm">{{ number_format($totalTransaksi, 0, ',', '.') }} Booking</td>
                        <td class="py-5 px-6 text-right font-black text-[#2C99D6] text-base font-mono">Rp {{ number_format($totalPendapatan, 0, ',', '.') }}</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const ctx = document.getElementById('revenueChart').getContext('2d');

    const labels = @json($chartLabels);
    const dataValues = @json($chartValues);

    // Create subtle gradient under the curve
    const gradient = ctx.createLinearGradient(0, 0, 0, 260);
    gradient.addColorStop(0, 'rgba(44, 153, 214, 0.22)');
    gradient.addColorStop(1, 'rgba(44, 153, 214, 0.00)');

    new Chart(ctx, {
        type: 'line',
        data: {
            labels: labels,
            datasets: [{
                label: 'Pendapatan',
                data: dataValues,
                fill: true,
                backgroundColor: gradient,
                borderColor: '#2C99D6',
                borderWidth: 3.5,
                tension: 0.45,
                pointBackgroundColor: '#ffffff',
                pointBorderColor: '#2C99D6',
                pointBorderWidth: 2.5,
                pointRadius: 5,
                pointHoverRadius: 7,
                pointHoverBackgroundColor: '#2C99D6',
                pointHoverBorderColor: '#ffffff',
                pointHoverBorderWidth: 2,
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: false
                },
                tooltip: {
                    backgroundColor: '#0F172A',
                    titleColor: '#94A3B8',
                    bodyColor: '#FFFFFF',
                    titleFont: { size: 10, weight: 'bold' },
                    bodyFont: { size: 12, weight: 'bold' },
                    padding: { top: 8, bottom: 8, left: 12, right: 12 },
                    cornerRadius: 8,
                    displayColors: false,
                    callbacks: {
                        label: function (context) {
                            return 'Rp ' + Number(context.raw).toLocaleString('id-ID');
                        }
                    }
                }
            },
            scales: {
                x: {
                    grid: {
                        display: false,
                        drawBorder: false,
                    },
                    ticks: {
                        color: '#64748B',
                        font: { size: 11, weight: '600' }
                    }
                },
                y: {
                    beginAtZero: true,
                    grid: {
                        color: '#F1F5F9',
                        drawBorder: false,
                        borderDash: [5, 5]
                    },
                    ticks: {
                        color: '#94A3B8',
                        font: { size: 10 },
                        callback: function (val) {
                            if (val >= 1000000) {
                                return 'Rp ' + (val / 1000000).toFixed(0) + ' Jt';
                            } else if (val >= 1000) {
                                return 'Rp ' + (val / 1000).toFixed(0) + ' Rb';
                            }
                            return 'Rp ' + val;
                        }
                    }
                }
            }
        }
    });
});
</script>
@endpush
