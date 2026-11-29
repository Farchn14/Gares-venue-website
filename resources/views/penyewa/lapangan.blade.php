@extends('layouts.penyewa')

@section('title', 'Katalog Lapangan Olahraga — Garés')

@section('content')
<div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-8">

    <!-- Search Input Bar (Sesuai Wireframe Lapangan.png) -->
    <div class="max-w-2xl mx-auto">
        <form action="{{ route('lapangan.index') }}" method="GET" class="relative">
            @if(request('kategori')) <input type="hidden" name="kategori" value="{{ request('kategori') }}"> @endif
            @if(request('kota')) <input type="hidden" name="kota" value="{{ request('kota') }}"> @endif
            @if(request('sort')) <input type="hidden" name="sort" value="{{ request('sort') }}"> @endif
            @if(request('harga_min')) <input type="hidden" name="harga_min" value="{{ request('harga_min') }}"> @endif
            @if(request('harga_max')) <input type="hidden" name="harga_max" value="{{ request('harga_max') }}"> @endif

            <input type="text" name="cari" value="{{ request('cari') }}" placeholder="Cari nama GOR atau lapangan..."
                   class="w-full pl-5 pr-14 py-3.5 rounded-full border border-slate-200 bg-white text-xs sm:text-sm text-slate-800 placeholder-slate-400 focus:border-[#2C99D6] focus:ring-2 focus:ring-sky-100 focus:outline-none shadow-sm transition-all">
            <button type="submit" class="absolute right-1.5 top-1/2 -translate-y-1/2 w-10 h-10 rounded-full bg-[#2C99D6] hover:bg-[#2284bc] text-white flex items-center justify-center shadow transition-all">
                <i class="ri-search-2-line text-lg"></i>
            </button>
        </form>
    </div>

    <!-- Filter Bar Bersih Container -->
    <div class="relative bg-white rounded-2xl border border-slate-200/90 shadow-sm p-3 sm:p-4">
        <form id="filter-form" action="{{ route('lapangan.index') }}" method="GET" class="flex flex-col md:flex-row items-center gap-3">
            @if(request('cari')) <input type="hidden" name="cari" value="{{ request('cari') }}"> @endif

            <!-- Dropdown Cabang Olahraga -->
            <div class="relative flex-1 w-full">
                <select name="kategori" class="w-full pl-4 pr-10 py-2.5 rounded-xl border border-slate-200 bg-slate-50/50 text-xs sm:text-sm font-medium text-slate-700 focus:bg-white focus:border-[#2C99D6] focus:ring-2 focus:ring-sky-100 focus:outline-none appearance-none cursor-pointer">
                    <option value="">Semua Cabang Olahraga</option>
                    @foreach($jenisList as $j)
                        <option value="{{ $j->id }}" {{ request('kategori') == $j->id ? 'selected' : '' }}>{{ $j->nama }}</option>
                    @endforeach
                </select>
                <i class="ri-arrow-down-s-line absolute right-3.5 top-1/2 -translate-y-1/2 text-slate-400 pointer-events-none text-lg"></i>
            </div>

            <!-- Dropdown Lokasi -->
            <div class="relative flex-1 w-full">
                <select name="kota" class="w-full pl-4 pr-10 py-2.5 rounded-xl border border-slate-200 bg-slate-50/50 text-xs sm:text-sm font-medium text-slate-700 focus:bg-white focus:border-[#2C99D6] focus:ring-2 focus:ring-sky-100 focus:outline-none appearance-none cursor-pointer">
                    <option value="">Semua Lokasi</option>
                    @foreach($kotaList as $kota)
                        <option value="{{ $kota }}" {{ request('kota') == $kota ? 'selected' : '' }}>{{ $kota }}</option>
                    @endforeach
                </select>
                <i class="ri-arrow-down-s-line absolute right-3.5 top-1/2 -translate-y-1/2 text-slate-400 pointer-events-none text-lg"></i>
            </div>

            <!-- Tombol Filter Pop-up Trigger -->
            <button type="button" onclick="toggleFilterModal()" class="w-full md:w-auto px-4 py-2.5 rounded-xl border border-slate-200 bg-sky-50/80 hover:bg-sky-100/70 text-[#2C99D6] font-bold text-xs sm:text-sm transition-colors flex items-center justify-center gap-1.5 shrink-0">
                <i class="ri-equalizer-line text-base"></i>
                <span>Filter</span>
            </button>

            <!-- Tombol Cari -->
            <button type="submit" class="w-full md:w-auto px-7 py-2.5 rounded-xl bg-[#2C99D6] hover:bg-[#2284bc] active:scale-95 text-white font-bold text-xs sm:text-sm tracking-wide shadow-md shadow-sky-200 transition-all shrink-0">
                Cari
            </button>

            <!-- Modal / Pop-up "Urutkan & Rentang Harga" (Sesuai Wireframe Lapangan.png) -->
            <div id="filter-modal" class="hidden absolute top-full right-0 mt-3 w-full sm:w-80 sm:max-w-xs z-50 bg-white rounded-3xl shadow-2xl border border-slate-200 p-5 space-y-4">
                <div class="flex items-center justify-between pb-2 border-b border-slate-100">
                    <h3 class="text-sm font-bold text-slate-900">Urutkan & Rentang Harga</h3>
                    <button type="button" onclick="toggleFilterModal()" class="text-slate-400 hover:text-slate-700">
                        <i class="ri-close-line text-xl"></i>
                    </button>
                </div>

                <!-- Opsi Urutkan -->
                <div class="space-y-2">
                    <p class="text-xs font-semibold text-slate-400">Urutkan</p>
                    <label class="flex items-center gap-2.5 p-2.5 rounded-xl border border-slate-200 hover:bg-slate-50 cursor-pointer text-xs font-medium text-slate-700">
                        <input type="radio" name="sort" value="populer" {{ request('sort', 'populer') === 'populer' ? 'checked' : '' }} class="text-[#2C99D6] focus:ring-[#2C99D6]">
                        <span>Populer</span>
                    </label>
                    <label class="flex items-center gap-2.5 p-2.5 rounded-xl border border-slate-200 hover:bg-slate-50 cursor-pointer text-xs font-medium text-slate-700">
                        <input type="radio" name="sort" value="harga_asc" {{ request('sort') === 'harga_asc' ? 'checked' : '' }} class="text-[#2C99D6] focus:ring-[#2C99D6]">
                        <span>Harga Terendah</span>
                    </label>
                    <label class="flex items-center gap-2.5 p-2.5 rounded-xl border border-slate-200 hover:bg-slate-50 cursor-pointer text-xs font-medium text-slate-700">
                        <input type="radio" name="sort" value="harga_desc" {{ request('sort') === 'harga_desc' ? 'checked' : '' }} class="text-[#2C99D6] focus:ring-[#2C99D6]">
                        <span>Harga Tertinggi</span>
                    </label>
                </div>

                <!-- Rentang Harga / Sesi -->
                <div class="space-y-2">
                    <p class="text-xs font-semibold text-slate-400">Rentang Harga / Sesi</p>
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="text-[10px] text-slate-400 block mb-0.5">Harga Min</label>
                            <input type="number" name="harga_min" value="{{ request('harga_min') }}" placeholder="Rp 0"
                                   class="w-full px-2.5 py-1.5 rounded-lg border border-slate-200 text-xs font-medium text-slate-700 focus:outline-none focus:border-[#2C99D6]">
                        </div>
                        <div>
                            <label class="text-[10px] text-slate-400 block mb-0.5">Harga Max</label>
                            <input type="number" name="harga_max" value="{{ request('harga_max') }}" placeholder="Rp 250.000"
                                   class="w-full px-2.5 py-1.5 rounded-lg border border-slate-200 text-xs font-medium text-slate-700 focus:outline-none focus:border-[#2C99D6]">
                        </div>
                    </div>
                </div>

                <!-- Action Buttons: Reset & Terapkan -->
                <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100">
                    <a href="{{ route('lapangan.index') }}" class="px-3.5 py-1.5 rounded-xl border border-slate-200 text-xs font-semibold text-slate-600 hover:bg-slate-50 transition-colors">
                        Reset
                    </a>
                    <button type="submit" class="px-4 py-1.5 rounded-xl bg-[#2C99D6] hover:bg-[#2284bc] text-white text-xs font-bold transition-colors">
                        Terapkan
                    </button>
                </div>
            </div>
        </form>
    </div>

    <!-- Grid Card Lapangan (Tepat Mengacu pada Wireframe Lapangan.png) -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
        @forelse($lapanganList as $lap)
            @php
                $minTarif = $lap->tarif->min('harga') ?? 50000;
                $rating = number_format(4.7 + (($lap->id % 3) * 0.1), 1);
            @endphp
            <a href="{{ route('lapangan.show', $lap->id) }}" class="group bg-white rounded-3xl border border-slate-200/90 overflow-hidden hover:shadow-xl hover:border-[#2C99D6]/40 transition-all duration-300 flex flex-col">
                <!-- Thumbnail Image -->
                <div class="relative h-48 bg-slate-100 overflow-hidden">
                    <img src="{{ $lap->foto_court ?: 'https://images.unsplash.com/photo-1546519638-68e109498ffc?w=600&auto=format&fit=crop&q=80' }}"
                         alt="{{ $lap->nama_court }}"
                         class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500">
                </div>

                <!-- Card Content -->
                <div class="p-5 flex-1 flex flex-col justify-between space-y-3">
                    <!-- Category Pill & Star Rating -->
                    <div class="flex items-center justify-between">
                        <span class="px-3 py-1 rounded-full text-xs font-semibold bg-sky-50 text-[#2C99D6]">
                            {{ $lap->jenisLapangan->nama ?? 'Olahraga' }}
                        </span>
                        <div class="flex items-center gap-1 text-xs font-bold text-amber-500">
                            <i class="ri-star-fill text-amber-400"></i>
                            <span class="text-slate-700">{{ $rating }}</span>
                        </div>
                    </div>

                    <!-- GOR / Court Name -->
                    <div>
                        <h3 class="text-base font-bold text-slate-900 group-hover:text-[#2C99D6] transition-colors line-clamp-1">
                            {{ $lap->nama_gor }}
                        </h3>
                        <p class="text-xs text-slate-500 line-clamp-1 mt-0.5">{{ $lap->nama_court }}</p>
                    </div>

                    <!-- Bottom: Price per Session & Location -->
                    <div class="pt-2 border-t border-slate-100 flex items-center justify-between">
                        <p class="text-sm font-extrabold text-[#2C99D6]">
                            Rp {{ number_format($minTarif, 0, ',', '.') }}<span class="text-xs font-normal text-slate-400"> / sesi</span>
                        </p>
                        <p class="text-xs text-slate-500 flex items-center gap-1">
                            <i class="ri-map-pin-line text-slate-400"></i>
                            <span>{{ $lap->kota }}</span>
                        </p>
                    </div>
                </div>
            </a>
        @empty
            <div class="col-span-full py-16 text-center bg-white rounded-3xl border border-slate-200">
                <i class="ri-search-eye-line text-5xl text-slate-300"></i>
                <h3 class="text-base font-bold text-slate-700 mt-3">Tidak Ada Lapangan Ditemukan</h3>
                <p class="text-xs text-slate-400 mt-1">Coba sesuaikan filter cabang olahraga, kota, atau rentang harga Anda.</p>
                <a href="{{ route('lapangan.index') }}" class="inline-block mt-4 px-5 py-2 rounded-xl bg-sky-50 text-[#2C99D6] font-bold text-xs hover:bg-[#2C99D6] hover:text-white transition-colors">
                    Reset Filter
                </a>
            </div>
        @endforelse
    </div>

    <!-- Pagination -->
    <div class="mt-6 flex justify-center">
        {{ $lapanganList->links() }}
    </div>

</div>

<script>
    function toggleFilterModal() {
        const modal = document.getElementById('filter-modal');
        if (modal) {
            modal.classList.toggle('hidden');
        }
    }

    // Tutup modal jika klik di luar
    document.addEventListener('click', function(event) {
        const modal = document.getElementById('filter-modal');
        const trigger = event.target.closest('button[onclick="toggleFilterModal()"]');
        if (modal && !modal.classList.contains('hidden') && !modal.contains(event.target) && !trigger) {
            modal.classList.add('hidden');
        }
    });
</script>
@endsection
