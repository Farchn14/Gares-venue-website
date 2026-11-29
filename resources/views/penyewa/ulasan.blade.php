@extends('layouts.penyewa')

@section('title', 'Semua Ulasan — ' . $lapangan->nama_gor . ' — Garés')

@section('content')
<div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-8">

    <!-- Breadcrumb Navigasi -->
    <nav class="flex items-center gap-2 text-xs font-semibold text-slate-500">
        <a href="{{ route('beranda') }}" class="hover:text-[#2C99D6] transition-colors">Beranda</a>
        <i class="ri-arrow-right-s-line text-slate-400"></i>
        <a href="{{ route('lapangan.index') }}" class="hover:text-[#2C99D6] transition-colors">Lapangan</a>
        <i class="ri-arrow-right-s-line text-slate-400"></i>
        <a href="{{ route('lapangan.show', $lapangan) }}" class="hover:text-[#2C99D6] transition-colors">{{ $lapangan->nama_gor }}</a>
        <i class="ri-arrow-right-s-line text-slate-400"></i>
        <span class="text-slate-800 font-bold">Semua Ulasan</span>
    </nav>

    <!-- Header Halaman Semua Ulasan -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">Semua Ulasan Pelanggan</h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-1">
                Ulasan terverifikasi untuk seluruh court di <span class="font-bold text-slate-700">{{ $lapangan->nama_gor }}</span> ({{ $lapangan->kota }})
            </p>
        </div>
        <a href="{{ route('lapangan.show', $lapangan) }}" class="inline-flex items-center gap-2 px-4 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-bold transition-all shadow-2xs self-start sm:self-auto">
            <i class="ri-arrow-left-line"></i>
            <span>Kembali ke Detail</span>
        </a>
    </div>

    <!-- Ringkasan Rating & Breakdown 5 Bintang -->
    <div class="bg-white rounded-3xl p-6 sm:p-8 border border-slate-200/90 shadow-sm grid grid-cols-1 md:grid-cols-3 gap-6 items-center">
        <!-- Nilai Rata-Rata Besar -->
        <div class="flex flex-col items-center justify-center text-center p-4 border-b md:border-b-0 md:border-r border-slate-100">
            <span class="text-5xl sm:text-6xl font-black text-slate-900 tracking-tight">{{ number_format($avgRating, 1) }}</span>
            <div class="flex items-center gap-1 text-amber-400 text-lg mt-2">
                @for($i = 1; $i <= 5; $i++)
                    @if($avgRating >= $i)
                        <i class="ri-star-fill"></i>
                    @elseif($avgRating >= ($i - 0.5))
                        <i class="ri-star-half-fill"></i>
                    @else
                        <i class="ri-star-line text-slate-300"></i>
                    @endif
                @endfor
            </div>
            <p class="text-xs text-slate-500 mt-2 font-medium">Berdasarkan {{ $totalUlasan }} ulasan penyewa</p>
        </div>

        <!-- Progress Bar Breakdown Bintang 5 sampai 1 -->
        <div class="md:col-span-2 space-y-2.5">
            @for($b = 5; $b >= 1; $b--)
                @php
                    $count = $starCounts[$b] ?? 0;
                    $pct = $totalUlasan > 0 ? round(($count / $totalUlasan) * 100) : 0;
                @endphp
                <div class="flex items-center gap-3 text-xs">
                    <span class="w-12 font-bold text-slate-700 flex items-center gap-1 shrink-0">
                        {{ $b }} <i class="ri-star-fill text-amber-400 text-xs"></i>
                    </span>
                    <div class="flex-1 h-2 rounded-full bg-slate-100 overflow-hidden">
                        <div class="h-full bg-gradient-to-r from-amber-400 to-amber-500 rounded-full transition-all" style="width: {{ $pct }}%"></div>
                    </div>
                    <span class="w-16 text-right font-medium text-slate-500 shrink-0">{{ $count }} ulasan</span>
                </div>
            @endfor
        </div>
    </div>

    <!-- Filter Bar (Filter Court & Filter Bintang Rating) -->
    <div class="bg-white rounded-2xl border border-slate-200/90 p-4 shadow-sm space-y-4">
        <form method="GET" action="{{ route('lapangan.ulasan', $lapangan) }}" class="space-y-4">
            <!-- Filter Court / Line -->
            <div>
                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">Filter Berdasarkan Court</label>
                <div class="flex flex-wrap items-center gap-2">
                    <a href="{{ route('lapangan.ulasan', array_merge(['lapangan' => $lapangan->id], request()->except('court_id', 'page'))) }}"
                       class="px-3.5 py-1.5 rounded-full text-xs font-bold transition-all {{ !request('court_id') ? 'bg-[#2C99D6] text-white shadow-xs' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                        Semua Court
                    </a>
                    @foreach($gorCourts as $court)
                        <a href="{{ route('lapangan.ulasan', array_merge(['lapangan' => $lapangan->id, 'court_id' => $court->id], request()->except('page'))) }}"
                           class="px-3.5 py-1.5 rounded-full text-xs font-bold transition-all {{ request('court_id') == $court->id ? 'bg-[#2C99D6] text-white shadow-xs' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                            {{ $court->nama_court }}
                        </a>
                    @endforeach
                </div>
            </div>

            <!-- Filter Rating Bintang (1, 2, 3, 4, 5) -->
            <div class="pt-3 border-t border-slate-100">
                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">Filter Rating Bintang</label>
                <div class="flex flex-wrap items-center gap-2">
                    <a href="{{ route('lapangan.ulasan', array_merge(['lapangan' => $lapangan->id], request()->except('bintang', 'page'))) }}"
                       class="px-3.5 py-1.5 rounded-full text-xs font-bold transition-all {{ !request('bintang') ? 'bg-[#2C99D6] text-white shadow-xs' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                        Semua Bintang
                    </a>
                    @for($star = 5; $star >= 1; $star--)
                        <a href="{{ route('lapangan.ulasan', array_merge(['lapangan' => $lapangan->id, 'bintang' => $star], request()->except('page'))) }}"
                           class="px-3.5 py-1.5 rounded-full text-xs font-bold transition-all flex items-center gap-1 {{ request('bintang') == $star ? 'bg-amber-500 text-white shadow-xs' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                            <span>{{ $star }} Bintang</span>
                            <i class="ri-star-fill text-xs {{ request('bintang') == $star ? 'text-white' : 'text-amber-400' }}"></i>
                        </a>
                    @endfor
                </div>
            </div>
        </form>
    </div>

    <!-- Grid Kartu Ulasan Lengkap -->
    <div class="space-y-4">
        @forelse($ulasanList as $ul)
            @php
                $ratingNum = (float) $ul->rating;
                $courtTarget = $ul->lapangan->nama_court ?? $lapangan->nama_court;
                $courtDetail = ($ul->lapangan->jenis_lantai ?? 'Lantai Standar') . ' • ' . ($ul->lapangan->tipe_area ?? 'Indoor');
            @endphp
            <div class="bg-white rounded-3xl p-6 border border-slate-200/90 shadow-sm space-y-3 hover:shadow-md transition-shadow">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-2xl bg-gradient-to-tr from-sky-400 to-[#2C99D6] text-white flex items-center justify-center font-bold text-xs uppercase shadow-xs">
                            {{ substr($ul->nama_pemesan, 0, 2) }}
                        </div>
                        <div>
                            <h3 class="text-sm font-bold text-slate-900">{{ $ul->nama_pemesan }}</h3>
                            <div class="flex items-center gap-2 mt-0.5">
                                <div class="flex items-center gap-0.5 text-xs text-amber-400">
                                    @for($i = 1; $i <= 5; $i++)
                                        @if($ratingNum >= $i)
                                            <i class="ri-star-fill"></i>
                                        @elseif($ratingNum >= ($i - 0.5))
                                            <i class="ri-star-half-fill"></i>
                                        @else
                                            <i class="ri-star-line text-slate-300"></i>
                                        @endif
                                    @endfor
                                </div>
                                <span class="text-xs font-bold text-slate-700">{{ number_format($ratingNum, 1) }}</span>
                                <span class="text-[11px] text-slate-400">• {{ $ul->scanned_at ? \Carbon\Carbon::parse($ul->scanned_at)->locale('id')->isoFormat('D MMMM Y') : 'Terverifikasi' }}</span>
                            </div>
                        </div>
                    </div>

                    <!-- Keterangan Court / Line Mana yang Diulas Sesuai Aturan -->
                    <div class="flex items-center gap-2 self-start sm:self-auto">
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-sky-50 border border-sky-100 text-[#2C99D6] text-xs font-bold">
                            <i class="ri-map-pin-range-line"></i>
                            <span>{{ $courtTarget }}</span>
                        </span>
                        <span class="hidden sm:inline-block text-[11px] text-slate-400 font-medium">({{ $courtDetail }})</span>
                    </div>
                </div>

                <p class="text-xs sm:text-sm text-slate-600 leading-relaxed font-normal pt-1">
                    "{{ $ul->ulasan }}"
                </p>
            </div>
        @empty
            <div class="bg-white rounded-3xl p-12 text-center border border-slate-200">
                <i class="ri-feedback-line text-4xl text-slate-300"></i>
                <h3 class="text-base font-bold text-slate-700 mt-2">Belum Ada Ulasan Sesuai Filter</h3>
                <p class="text-xs text-slate-400 mt-1">Coba pilih court lain atau hapus filter bintang rating Anda.</p>
                <a href="{{ route('lapangan.ulasan', $lapangan) }}" class="inline-block mt-4 px-5 py-2 rounded-xl bg-sky-50 text-[#2C99D6] font-bold text-xs hover:bg-[#2C99D6] hover:text-white transition-colors">
                    Reset Filter Ulasan
                </a>
            </div>
        @endforelse
    </div>

    <!-- Pagination -->
    <div class="mt-6 flex justify-center">
        {{ $ulasanList->links() }}
    </div>

</div>
@endsection
