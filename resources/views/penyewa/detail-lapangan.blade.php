@extends('layouts.penyewa')

@section('title', $lapangan->nama_gor . ' — ' . $lapangan->nama_court)

@section('content')
<div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-8">

    <!-- Top Breadcrumb / Kembali -->
    <div>
        <a href="{{ route('lapangan.index') }}" class="inline-flex items-center gap-2 text-xs sm:text-sm font-semibold text-slate-500 hover:text-[#2C99D6] transition-colors group">
            <i class="ri-arrow-left-line transition-transform group-hover:-translate-x-1"></i>
            <span>Kembali ke Daftar Lapangan</span>
        </a>
    </div>

    <!-- Visual Gallery (Hero Image Kiri + 2 Stack Kanan) -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4 h-[320px] sm:h-[420px] rounded-3xl overflow-hidden shadow-sm">
        <!-- Foto Utama Kiri -->
        <div class="lg:col-span-2 h-full bg-slate-100 overflow-hidden relative">
            <img src="{{ $lapangan->foto_court ?: 'https://images.unsplash.com/photo-1546519638-68e109498ffc?w=1200&auto=format&fit=crop&q=80' }}"
                 alt="{{ $lapangan->nama_court }}"
                 class="w-full h-full object-cover">
        </div>

        <!-- 2 Foto Kanan -->
        <div class="hidden lg:grid grid-rows-2 gap-4 h-full">
            <div class="bg-slate-100 overflow-hidden rounded-2xl relative">
                <img src="{{ $lapangan->foto_thumbnail ?: 'https://images.unsplash.com/photo-1574629810360-7efbbe195018?w=600&auto=format&fit=crop&q=80' }}"
                     alt="{{ $lapangan->nama_gor }}" class="w-full h-full object-cover">
            </div>
            <div class="bg-slate-100 overflow-hidden rounded-2xl relative">
                <img src="https://images.unsplash.com/photo-1526676037777-05a232554f77?w=600&auto=format&fit=crop&q=80"
                     alt="Area Venue" class="w-full h-full object-cover">
            </div>
        </div>
    </div>

    <!-- Title & Category Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-4 border-b border-slate-200/80">
        <div>
            <div class="flex items-center gap-3">
                <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">
                    {{ $lapangan->nama_gor }} — {{ $lapangan->nama_court }}
                </h1>
                <span class="px-3 py-1 rounded-full text-xs font-bold bg-sky-50 text-[#2C99D6]">
                    {{ $lapangan->jenisLapangan->nama ?? 'Olahraga' }}
                </span>
            </div>
            <p class="text-xs sm:text-sm text-slate-500 mt-1 flex items-center gap-1.5">
                <span>Rating 4.9</span>
                <span>•</span>
                <span>{{ $lapangan->kota }}, Indonesia</span>
            </p>
        </div>
    </div>

    <!-- 2-Column Info Section -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Kolom Kiri: Deskripsi, Aturan Venue, Fasilitas -->
        <div class="lg:col-span-2 space-y-4">
            <!-- Card Deskripsi -->
            <div class="bg-white rounded-3xl p-6 border border-slate-200/90 shadow-sm space-y-2">
                <h2 class="text-sm font-bold text-slate-900 uppercase tracking-wider">Deskripsi</h2>
                <p class="text-xs sm:text-sm text-slate-600 leading-relaxed font-normal">
                    {{ $lapangan->deskripsi ?: 'Lapangan berstandar resmi dengan fasilitas pencahayaan LED merata untuk kenyamanan sesi siang maupun malam.' }}
                </p>
            </div>

            <!-- Card Aturan Venue -->
            <div class="bg-white rounded-3xl p-6 border border-slate-200/90 shadow-sm space-y-2">
                <h2 class="text-sm font-bold text-slate-900 uppercase tracking-wider">Aturan Venue</h2>
                <p class="text-xs sm:text-sm text-slate-600 leading-relaxed font-normal whitespace-pre-line">
                    {{ $lapangan->aturan_venue ?: "1. Wajib mengenakan sepatu olahraga khusus lapangan.\n2. Dilarang merokok dan membawa minuman manis ke dalam court.\n3. Waktu bermain terhitung tepat sesuai sesi yang dipesan." }}
                </p>
            </div>

            <!-- Card Fasilitas -->
            <div class="bg-white rounded-3xl p-6 border border-slate-200/90 shadow-sm space-y-3">
                <h2 class="text-sm font-bold text-slate-900 uppercase tracking-wider">Fasilitas</h2>
                <div class="flex flex-wrap gap-2">
                    @if(!empty($lapangan->fasilitas))
                        @foreach($lapangan->fasilitas as $fas)
                            <span class="px-3.5 py-1.5 rounded-full bg-slate-100 text-slate-700 text-xs font-semibold">
                                {{ $fas }}
                            </span>
                        @endforeach
                    @else
                        <span class="px-3.5 py-1.5 rounded-full bg-slate-100 text-slate-700 text-xs font-semibold">Hot Shower</span>
                        <span class="px-3.5 py-1.5 rounded-full bg-slate-100 text-slate-700 text-xs font-semibold">Cafe & Resto</span>
                        <span class="px-3.5 py-1.5 rounded-full bg-slate-100 text-slate-700 text-xs font-semibold">Musholla</span>
                        <span class="px-3.5 py-1.5 rounded-full bg-slate-100 text-slate-700 text-xs font-semibold">Parkir Luas</span>
                    @endif
                </div>
            </div>
        </div>

        <!-- Kolom Kanan: Mulai Dari, Waktu Operasional, Lokasi Google Maps -->
        <div class="space-y-4">
            <!-- Card Mulai Dari + Tombol Cek Ketersediaan -->
            <div class="bg-white rounded-3xl p-6 border border-slate-200/90 shadow-sm space-y-4">
                <div>
                    <p class="text-xs text-slate-400 font-medium">Mulai dari</p>
                    <p class="text-2xl font-extrabold text-[#2C99D6]">
                        Rp {{ number_format($lapangan->tarif->min('harga') ?? 45000, 0, ',', '.') }}<span class="text-xs font-normal text-slate-400"> / sesi</span>
                    </p>
                </div>
                <a href="#pilih-lapangan-section" class="w-full py-3 rounded-xl bg-[#2C99D6] hover:bg-[#2284bc] active:scale-95 text-white font-bold text-xs sm:text-sm tracking-wide shadow-md shadow-sky-200 transition-all flex items-center justify-center gap-1.5">
                    <span>Cek Ketersediaan</span>
                </a>
            </div>

            <!-- Card Waktu Operasional -->
            <div class="bg-white rounded-3xl p-6 border border-slate-200/90 shadow-sm space-y-3">
                <div class="flex items-center gap-2 text-xs font-bold text-slate-800 uppercase tracking-wider">
                    <i class="ri-time-line text-[#2C99D6] text-base"></i>
                    <span>Waktu Operasional</span>
                </div>
                <div class="text-xs text-slate-600 space-y-1">
                    <p><span class="font-semibold text-slate-700">Senin – Jumat:</span> {{ substr($lapangan->jam_buka, 0, 5) }} – {{ substr($lapangan->jam_tutup, 0, 5) }} WIB</p>
                    <p><span class="font-semibold text-slate-700">Sabtu – Minggu:</span> {{ substr($lapangan->jam_buka, 0, 5) }} – {{ substr($lapangan->jam_tutup, 0, 5) }} WIB</p>
                    <p class="text-[#2C99D6] font-semibold pt-1">
                        Mulai Lampu Malam: {{ substr($lapangan->jam_mulai_lampu, 0, 5) }} WIB
                    </p>
                </div>
            </div>

            <!-- Card Lokasi Google Maps -->
            <div class="bg-white rounded-3xl p-6 border border-slate-200/90 shadow-sm space-y-3">
                <div class="flex items-center gap-2 text-xs font-bold text-slate-800 uppercase tracking-wider">
                    <i class="ri-map-pin-2-line text-[#2C99D6] text-base"></i>
                    <span>Lokasi Google Maps</span>
                </div>
                <p class="text-xs text-slate-600 leading-relaxed">
                    {{ $lapangan->alamat }}, {{ $lapangan->kota }}
                </p>
                @if($lapangan->link_maps)
                    <a href="{{ $lapangan->link_maps }}" target="_blank" class="inline-flex items-center gap-1 text-xs font-bold text-[#2C99D6] hover:underline">
                        <span>Buka di Google Maps</span>
                        <i class="ri-external-link-line"></i>
                    </a>
                @endif
            </div>
        </div>
    </div>

    <!-- ========================================================= -->
    <!-- SECTION PILIH LAPANGAN & JADWAL                          -->
    <!-- ========================================================= -->
    <section id="pilih-lapangan-section" class="pt-6 space-y-6">
        <div>
            <h2 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight">Pilih Lapangan</h2>
        </div>

        <!-- ========================================================= -->
        <!-- KOMPONEN PILIH TANGGAL BERSAMA (image_a120f8.png)         -->
        <!-- Tombol Hari Ini + Head Arrows (< & >) + Date Strip + Kalender -->
        <!-- ========================================================= -->
        <div class="bg-white rounded-2xl border border-slate-200/90 p-3 sm:p-4 shadow-2xs flex items-center justify-between gap-2.5 sm:gap-4 overflow-x-auto">
            <!-- Tombol "Hari ini" -->
            <button type="button" onclick="clickHariIni()"
                    class="px-3.5 sm:px-4 py-2 rounded-xl text-xs font-extrabold border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 transition-colors shrink-0 flex items-center gap-1.5 cursor-pointer shadow-2xs">
                <i class="ri-calendar-check-line text-sm text-[#2C99D6]"></i>
                <span>Hari ini</span>
            </button>

            <!-- Container Deretan Tanggal & Head Arrows -->
            <div class="flex items-center gap-2 overflow-x-auto flex-1 justify-center py-1">
                <!-- Head Arrow Kiri (Kondisi Awal Sembunyi, Muncul Setelah Digeser) -->
                <button id="date-nav-prev" type="button" onclick="shiftDateWindow('prev')"
                        class="hidden w-8 h-8 rounded-full border border-slate-200 bg-white hover:bg-slate-50 text-slate-600 flex items-center justify-center shrink-0 transition-all cursor-pointer shadow-2xs"
                        title="Tanggal Sebelumnya">
                    <i class="ri-arrow-left-s-line text-base font-bold"></i>
                </button>

                <!-- Window Strip Tanggal -->
                <div id="week-strip-container" class="flex items-center gap-2 sm:gap-2.5 overflow-x-auto py-0.5">
                    <!-- Di-render dinamis via JavaScript (renderDateStripWindow) -->
                </div>

                <!-- Head Arrow Kanan (Selalu Muncul di Kondisi Awal) -->
                <button id="date-nav-next" type="button" onclick="shiftDateWindow('next')"
                        class="w-8 h-8 rounded-full border border-slate-200 bg-white hover:bg-slate-50 text-slate-600 flex items-center justify-center shrink-0 transition-all cursor-pointer shadow-2xs"
                        title="Tanggal Berikutnya">
                    <i class="ri-arrow-right-s-line text-base font-bold"></i>
                </button>
            </div>

            <!-- Custom Calendar Picker Trigger di Ujung Kanan + Filter Waktu -->
            <div class="flex items-center gap-2 pl-2 border-l border-slate-100 shrink-0">
                <input type="date" id="calendar-picker" value="{{ $selectedDate }}" onchange="onCalendarPickerChange(this.value)" class="sr-only">
                <button type="button" onclick="document.getElementById('calendar-picker').showPicker()"
                        class="w-10 h-10 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-600 flex items-center justify-center transition-colors cursor-pointer shadow-2xs"
                        title="Pilih Tanggal Kalender Bebas">
                    <i class="ri-calendar-2-line text-lg text-[#2C99D6]"></i>
                </button>

                <!-- Filter Waktu Pop-up Trigger -->
                <button type="button" onclick="toggleTimeFilterModal()"
                        class="px-3.5 py-2 rounded-xl border border-slate-200 bg-sky-50 text-[#2C99D6] hover:bg-sky-100 text-xs font-bold transition-colors flex items-center gap-1.5 cursor-pointer shadow-2xs">
                    <i class="ri-time-line text-base"></i>
                    <span class="hidden sm:inline">Filter Waktu</span>
                </button>
            </div>
        </div>

        <!-- Pop-up Filter Waktu (Modal Jam Operasional) -->
        <div id="time-filter-modal" class="hidden fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/40 backdrop-blur-sm">
            <div class="bg-white rounded-3xl p-6 max-w-sm w-full shadow-2xl border border-slate-200 space-y-4">
                <div class="flex items-center justify-between pb-2 border-b border-slate-100">
                    <h3 class="text-sm font-bold text-slate-900">Filter Sesi Waktu</h3>
                    <button type="button" onclick="toggleTimeFilterModal()" class="text-slate-400 hover:text-slate-700">
                        <i class="ri-close-line text-xl"></i>
                    </button>
                </div>

                <div class="space-y-2 text-xs">
                    <button type="button" onclick="applyTimeSlotFilter('all')" class="w-full text-left p-3 rounded-xl border border-slate-200 hover:bg-slate-50 font-semibold text-slate-700">Semua Sesi (06:00 - 24:00)</button>
                    <button type="button" onclick="applyTimeSlotFilter('siang')" class="w-full text-left p-3 rounded-xl border border-slate-200 hover:bg-slate-50 font-semibold text-slate-700">Sesi Siang (06:00 - 17:00)</button>
                    <button type="button" onclick="applyTimeSlotFilter('malam')" class="w-full text-left p-3 rounded-xl border border-slate-200 hover:bg-slate-50 font-semibold text-slate-700">Sesi Malam / Berlampu (17:00 - 24:00)</button>
                </div>
            </div>
        </div>

        <!-- Daftar Court di GOR ini (Accordion / Jadwal Slot) -->
        <form id="booking-form" method="POST" action="{{ route('keranjang.tambah') }}">
            @csrf
            <input type="hidden" id="booking-tanggal" name="tanggal" value="{{ $selectedDate }}">

            <div id="courts-container" class="space-y-4 transition-opacity duration-200">
                @foreach($gorCourts as $court)
                    @php
                        $courtData = $courtSlotsData[$court->id] ?? ['slots' => [], 'tersedia_count' => 0];
                        $tersedia = $courtData['tersedia_count'];
                        $isMaintenance = ($court->status === \App\Models\Lapangan::STATUS_MAINTENANCE);
                        $isNonaktif = ($court->status === \App\Models\Lapangan::STATUS_NONAKTIF);
                    @endphp

                    <div id="court-card-{{ $court->id }}" class="court-card bg-white rounded-3xl border border-slate-200/90 shadow-sm overflow-hidden">
                        <!-- Court Header Bar -->
                        <div class="p-5 sm:p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                            <div class="flex items-center gap-4">
                                <!-- Mini Thumb / Thumbnail -->
                                <div class="w-14 h-14 rounded-2xl bg-slate-100 overflow-hidden shrink-0 border border-slate-200">
                                    <img src="{{ $court->foto_court ?: 'https://images.unsplash.com/photo-1546519638-68e109498ffc?w=100&auto=format&fit=crop&q=80' }}"
                                         alt="{{ $court->nama_court }}" class="w-full h-full object-cover">
                                </div>
                                <div>
                                    <h3 class="text-base font-bold text-slate-900">{{ $court->nama_court }}</h3>
                                    <p class="text-xs text-slate-500 mt-0.5">
                                        {{ $court->jenisLapangan->nama ?? 'Olahraga' }} • {{ $court->tipe_area }} • {{ $court->jenis_lantai ?? 'Standar' }} • {{ $court->luas_court ?? '18m x 36m' }}
                                    </p>
                                </div>
                            </div>

                            <!-- Pemicu Jadwal -->
                            <div id="trigger-container-{{ $court->id }}">
                                @if($isMaintenance)
                                    <button type="button" disabled class="px-5 py-2.5 rounded-xl bg-amber-50 text-amber-700 border border-amber-200 font-bold text-xs cursor-not-allowed">
                                        Sedang Dalam Perbaikan
                                    </button>
                                @elseif($isNonaktif || $tersedia === 0)
                                    <button type="button" disabled class="px-5 py-2.5 rounded-xl bg-slate-100 text-slate-400 font-bold text-xs cursor-not-allowed">
                                        Tidak Tersedia
                                    </button>
                                @else
                                    <button type="button" onclick="toggleCourtSlots('court-slots-{{ $court->id }}')"
                                            class="court-trigger-btn px-5 py-2.5 rounded-xl bg-sky-50 text-[#2C99D6] hover:bg-sky-100 active:scale-95 border border-sky-200 font-bold text-xs transition-all flex items-center gap-2">
                                        <span id="label-tersedia-{{ $court->id }}">{{ $tersedia }} Jadwal Tersedia</span>
                                        <i class="ri-arrow-down-s-line text-base transition-transform" id="icon-{{ $court->id }}"></i>
                                    </button>
                                @endif
                            </div>
                        </div>

                        <!-- Slot Grid (Muncul Saat Pemicu Diklik) -->
                        <div id="court-slots-{{ $court->id }}" class="court-slots-panel p-5 sm:p-6 pt-0 border-t border-slate-100 {{ (!$isMaintenance && !$isNonaktif && $tersedia > 0) ? 'hidden' : 'hidden' }}">
                            <p class="text-xs font-semibold text-slate-400 mb-3">Pilih satu atau beberapa sesi jam untuk dipesan:</p>
                            <div class="slots-grid grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-3">
                                @foreach($courtData['slots'] as $slot)
                                    @if($slot['is_booked'])
                                        <!-- Slot Terisi -->
                                        <div class="p-3 rounded-2xl bg-slate-50 border border-slate-200/80 text-center text-slate-400 cursor-not-allowed select-none">
                                            <p class="text-xs font-semibold">{{ $slot['slot_str'] }}</p>
                                            <p class="text-[11px] font-bold mt-1 text-slate-400">Terisi</p>
                                        </div>
                                    @else
                                        <!-- Slot Tersedia -->
                                        <label class="slot-checkbox-label p-3 rounded-2xl border border-slate-200 hover:border-[#2C99D6] bg-white cursor-pointer text-center transition-all flex flex-col justify-between hover:shadow-sm">
                                            <input type="checkbox" name="slots[]" value="{{ $slot['slot_str'] }}"
                                                   data-court-id="{{ $court->id }}"
                                                   data-harga="{{ $slot['harga'] }}"
                                                   data-slot="{{ $slot['slot_str'] }}"
                                                   onchange="handleSlotSelection(this, {{ $court->id }})"
                                                   class="sr-only">
                                            <p class="text-xs font-bold text-slate-800 slot-time">{{ $slot['slot_str'] }}</p>
                                            <p class="text-[11px] font-extrabold text-[#2C99D6] mt-1">
                                                Rp {{ number_format($slot['harga'], 0, ',', '.') }}
                                                <span class="text-[10px] font-normal text-slate-400 block">{{ $slot['is_malam'] ? 'Lampu' : 'Siang' }}</span>
                                            </p>
                                        </label>
                                    @endif
                                @endforeach
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            <input type="hidden" id="selected-court-id" name="lapangan_id" value="{{ $lapangan->id }}">
        </form>
    </section>

    <!-- Tombol Aksi Dinamis (Muncul Setelah Ada Slot Dipilih) -->
    <div id="dynamic-action-bar" class="hidden fixed bottom-6 left-1/2 -translate-x-1/2 z-50 w-full max-w-2xl px-4">
        <div class="bg-slate-900/90 text-white backdrop-blur-md p-4 rounded-3xl shadow-2xl border border-white/20 flex items-center justify-between gap-4 animate-fade-in">
            <div>
                <p class="text-xs text-sky-200 font-semibold"><span id="selected-count">0</span> Sesi Terpilih</p>
                <p class="text-lg font-extrabold text-white" id="selected-total">Rp 0</p>
            </div>
            <div class="flex items-center gap-2">
                <button type="button" onclick="submitToCart()" class="px-4 sm:px-5 py-2.5 rounded-xl border border-white/30 hover:bg-white/10 text-white font-bold text-xs transition-colors">
                    + Keranjang
                </button>
                <button type="button" onclick="submitToDirectPay()" class="px-5 sm:px-6 py-2.5 rounded-xl bg-[#2C99D6] hover:bg-[#2284bc] active:scale-95 text-white font-bold text-xs tracking-wide shadow-md shadow-sky-600 transition-all">
                    Bayar Sekarang
                </button>
            </div>
        </div>
    </div>

    <!-- ========================================================= -->
    <!-- SECTION ULASAN PELANGGAN (Rating Bintang Otomatis,        -->
    <!-- Navigasi Kanan/Kiri, Tombol "Lihat Semua Ulasan")        -->
    <!-- ========================================================= -->
    <section class="pt-6 space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <div class="flex items-center gap-3">
                    <h2 class="text-lg sm:text-xl font-bold text-slate-900 tracking-tight">Ulasan Pelanggan</h2>
                    <!-- Tombol Semi-Transparan Sky Blue "Lihat semua ulasan" dengan Ikon Panah Kanan Inline -->
                    <a href="{{ route('lapangan.ulasan', $lapangan) }}" class="inline-flex items-center gap-1.5 text-xs font-bold text-[#2C99D6] hover:text-[#2284bc] bg-sky-50/80 hover:bg-sky-100 px-3 py-1 rounded-full transition-all">
                        <span>Lihat semua ulasan</span>
                        <i class="ri-arrow-right-line text-xs"></i>
                    </a>
                </div>

                <!-- Bintang Rating Otomatis & Nilai Rata-Rata -->
                <div class="flex items-center gap-2 mt-1.5">
                    <div class="flex items-center gap-0.5 text-amber-400 text-sm">
                        @for($i = 1; $i <= 5; $i++)
                            @if($avgRating >= $i)
                                <i class="ri-star-fill text-amber-400"></i>
                            @elseif($avgRating >= ($i - 0.5))
                                <i class="ri-star-half-fill text-amber-400"></i>
                            @else
                                <i class="ri-star-line text-slate-300"></i>
                            @endif
                        @endfor
                    </div>
                    <span class="text-xs font-extrabold text-slate-800">{{ number_format($avgRating, 1) }}</span>
                    <span class="text-xs text-slate-400 font-normal">({{ $totalUlasan > 0 ? $totalUlasan : 24 }} ulasan terverifikasi)</span>
                </div>
            </div>

            <!-- Navigasi Panah Kiri / Kanan Carousel (Panah Kiri Awalnya Tersembunyi Sesuai Aturan) -->
            <div class="flex items-center gap-2 shrink-0">
                <button id="ulasan-prev-btn" type="button" onclick="scrollUlasan('prev')" class="hidden w-9 h-9 rounded-full border border-slate-200 bg-white hover:bg-slate-50 text-slate-600 flex items-center justify-center shadow-xs transition-all" title="Ulasan Sebelumnya">
                    <i class="ri-arrow-left-s-line text-lg font-bold"></i>
                </button>
                <button id="ulasan-next-btn" type="button" onclick="scrollUlasan('next')" class="w-9 h-9 rounded-full border border-slate-200 bg-white hover:bg-slate-50 text-slate-600 flex items-center justify-center shadow-xs transition-all" title="Ulasan Berikutnya">
                    <i class="ri-arrow-right-s-line text-lg font-bold"></i>
                </button>
            </div>
        </div>

        <!-- Carousel Ulasan 3 Kartu (Scroll Smooth & Responsif) -->
        <div id="ulasan-carousel" class="flex gap-4 overflow-x-auto scroll-smooth scrollbar-none pb-2 pt-1 -mx-1 px-1">
            @forelse($ulasanList as $ul)
                @php
                    $ratingVal = (float) $ul->rating;
                    $courtLabel = $ul->lapangan->nama_court ?? $lapangan->nama_court;
                @endphp
                <div class="ulasan-card w-72 sm:w-80 shrink-0 bg-white rounded-3xl p-5 border border-slate-200/90 shadow-sm flex flex-col justify-between space-y-3">
                    <div>
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-xs font-bold text-slate-900 truncate">{{ $ul->nama_pemesan }}</span>
                            <span class="px-2 py-0.5 rounded-full bg-sky-50 text-[#2C99D6] font-semibold text-[10px] shrink-0">
                                {{ $courtLabel }}
                            </span>
                        </div>
                        <div class="flex items-center gap-1.5 mt-1.5">
                            <div class="flex items-center gap-0.5 text-xs text-amber-400">
                                @for($i = 1; $i <= 5; $i++)
                                    @if($ratingVal >= $i)
                                        <i class="ri-star-fill text-amber-400"></i>
                                    @elseif($ratingVal >= ($i - 0.5))
                                        <i class="ri-star-half-fill text-amber-400"></i>
                                    @else
                                        <i class="ri-star-line text-slate-300"></i>
                                    @endif
                                @endfor
                            </div>
                            <span class="text-xs font-bold text-slate-700">{{ number_format($ratingVal, 1) }}</span>
                        </div>
                    </div>
                    <p class="text-xs text-slate-600 leading-relaxed font-normal italic">
                        "{{ $ul->ulasan }}"
                    </p>
                </div>
            @empty
                <!-- Fallback Contoh Ulasan Realistis -->
                <div class="ulasan-card w-72 sm:w-80 shrink-0 bg-white rounded-3xl p-5 border border-slate-200/90 shadow-sm flex flex-col justify-between space-y-3">
                    <div>
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-xs font-bold text-slate-900">Hari Subekti</span>
                            <span class="px-2 py-0.5 rounded-full bg-sky-50 text-[#2C99D6] font-semibold text-[10px]">{{ $lapangan->nama_court }}</span>
                        </div>
                        <div class="flex items-center gap-1.5 mt-1.5">
                            <div class="flex items-center gap-0.5 text-xs text-amber-400">
                                <i class="ri-star-fill"></i><i class="ri-star-fill"></i><i class="ri-star-fill"></i><i class="ri-star-fill"></i><i class="ri-star-fill"></i>
                            </div>
                            <span class="text-xs font-bold text-slate-700">5.0</span>
                        </div>
                    </div>
                    <p class="text-xs text-slate-600 leading-relaxed font-normal italic">
                        "Lapangan bersih, pencahayaan malam terang, dan petugas venue sangat ramah membantu."
                    </p>
                </div>

                <div class="ulasan-card w-72 sm:w-80 shrink-0 bg-white rounded-3xl p-5 border border-slate-200/90 shadow-sm flex flex-col justify-between space-y-3">
                    <div>
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-xs font-bold text-slate-900">Nadia Putri</span>
                            <span class="px-2 py-0.5 rounded-full bg-sky-50 text-[#2C99D6] font-semibold text-[10px]">{{ $lapangan->nama_court }}</span>
                        </div>
                        <div class="flex items-center gap-1.5 mt-1.5">
                            <div class="flex items-center gap-0.5 text-xs text-amber-400">
                                <i class="ri-star-fill"></i><i class="ri-star-fill"></i><i class="ri-star-fill"></i><i class="ri-star-fill"></i><i class="ri-star-half-fill"></i>
                            </div>
                            <span class="text-xs font-bold text-slate-700">4.8</span>
                        </div>
                    </div>
                    <p class="text-xs text-slate-600 leading-relaxed font-normal italic">
                        "Check-in pakai E-Ticket cepat sekali, fasilitas ruang bilas nyaman."
                    </p>
                </div>

                <div class="ulasan-card w-72 sm:w-80 shrink-0 bg-white rounded-3xl p-5 border border-slate-200/90 shadow-sm flex flex-col justify-between space-y-3">
                    <div>
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-xs font-bold text-slate-900">Bima Sakti</span>
                            <span class="px-2 py-0.5 rounded-full bg-sky-50 text-[#2C99D6] font-semibold text-[10px]">{{ $lapangan->nama_court }}</span>
                        </div>
                        <div class="flex items-center gap-1.5 mt-1.5">
                            <div class="flex items-center gap-0.5 text-xs text-amber-400">
                                <i class="ri-star-fill"></i><i class="ri-star-fill"></i><i class="ri-star-fill"></i><i class="ri-star-fill"></i><i class="ri-star-fill"></i>
                            </div>
                            <span class="text-xs font-bold text-slate-700">5.0</span>
                        </div>
                    </div>
                    <p class="text-xs text-slate-600 leading-relaxed font-normal italic">
                        "Permukaan court terawat baik, parkir luas untuk mobil maupun motor."
                    </p>
                </div>

                <div class="ulasan-card w-72 sm:w-80 shrink-0 bg-white rounded-3xl p-5 border border-slate-200/90 shadow-sm flex flex-col justify-between space-y-3">
                    <div>
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-xs font-bold text-slate-900">Rizki Ramadhan</span>
                            <span class="px-2 py-0.5 rounded-full bg-sky-50 text-[#2C99D6] font-semibold text-[10px]">{{ $lapangan->nama_court }}</span>
                        </div>
                        <div class="flex items-center gap-1.5 mt-1.5">
                            <div class="flex items-center gap-0.5 text-xs text-amber-400">
                                <i class="ri-star-fill"></i><i class="ri-star-fill"></i><i class="ri-star-fill"></i><i class="ri-star-fill"></i><i class="ri-star-fill"></i>
                            </div>
                            <span class="text-xs font-bold text-slate-700">5.0</span>
                        </div>
                    </div>
                    <p class="text-xs text-slate-600 leading-relaxed font-normal italic">
                        "Pemesanan online sangat praktis dan konfirmasi cepat."
                    </p>
                </div>
            @endforelse
        </div>
    </section>

</div>

<script>
    let abortController = null;
    let currentTimeFilter = 'all';

    function toggleCourtSlots(elementId) {
        const el = document.getElementById(elementId);
        if (el) {
            el.classList.toggle('hidden');
            const courtId = elementId.replace('court-slots-', '');
            const icon = document.getElementById('icon-' + courtId);
            if (icon) {
                if (el.classList.contains('hidden')) {
                    icon.classList.remove('rotate-180');
                } else {
                    icon.classList.add('rotate-180');
                }
            }
        }
    }

    function toggleTimeFilterModal() {
        const modal = document.getElementById('time-filter-modal');
        if (modal) {
            modal.classList.toggle('hidden');
        }
    }

    function applyTimeSlotFilter(category) {
        currentTimeFilter = category;
        toggleTimeFilterModal();
        const slotLabels = document.querySelectorAll('.slot-checkbox-label');
        slotLabels.forEach(label => {
            const timeEl = label.querySelector('.slot-time');
            if (!timeEl) return;
            const hour = parseInt(timeEl.innerText.split(':')[0]);
            if (category === 'all') {
                label.style.display = '';
            } else if (category === 'siang') {
                label.style.display = (hour < 17) ? '' : 'none';
            } else if (category === 'malam') {
                label.style.display = (hour >= 17) ? '' : 'none';
            }
        });
    }

    // -------------------------------------------------------------
    // Komponen Pilih Tanggal Bersama (image_a120f8.png)
    // -------------------------------------------------------------
    const DAY_NAMES_ID = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
    const MONTH_NAMES_SHORT = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

    let todayObj = new Date();
    todayObj.setHours(0, 0, 0, 0);

    let currentSelectedDate = '{{ $selectedDate }}';
    let currentOffsetWeeks = 0;
    let windowStartDate = new Date(todayObj);

    function formatYMD(date) {
        const y = date.getFullYear();
        const m = String(date.getMonth() + 1).padStart(2, '0');
        const d = String(date.getDate()).padStart(2, '0');
        return `${y}-${m}-${d}`;
    }

    function initDateStrip() {
        if (currentSelectedDate) {
            const pickedDateObj = new Date(currentSelectedDate + 'T00:00:00');
            const diffDays = Math.floor((pickedDateObj - todayObj) / 86400000);
            if (diffDays > 0) {
                currentOffsetWeeks = Math.floor(diffDays / 7);
                windowStartDate = new Date(todayObj);
                windowStartDate.setDate(windowStartDate.getDate() + (currentOffsetWeeks * 7));
            } else {
                currentOffsetWeeks = 0;
                windowStartDate = new Date(todayObj);
            }
        }
        renderDateStripWindow();
    }

    function renderDateStripWindow() {
        const container = document.getElementById('week-strip-container');
        const prevBtn = document.getElementById('date-nav-prev');
        const nextBtn = document.getElementById('date-nav-next');
        if (!container) return;

        // Kontrol Head Arrow Kiri: HANYA tampil jika sudah digeser ke depan/belakang (bukan window awal 0)
        if (currentOffsetWeeks !== 0) {
            prevBtn.classList.remove('hidden');
        } else {
            prevBtn.classList.add('hidden');
        }

        let html = '';
        const tempDate = new Date(windowStartDate);

        // Tampilkan 7 hari di strip
        for (let i = 0; i < 7; i++) {
            const dateStr = formatYMD(tempDate);
            const isSunday = tempDate.getDay() === 0;
            const dayName = DAY_NAMES_ID[tempDate.getDay()];
            const dayNum = tempDate.getDate() + ' ' + MONTH_NAMES_SHORT[tempDate.getMonth()];
            const isSelected = (dateStr === currentSelectedDate);

            const activeClass = isSelected
                ? 'border-2 border-[#2C99D6] bg-sky-50/70 text-[#2C99D6] font-bold shadow-2xs'
                : 'border border-transparent hover:bg-slate-50 text-slate-600';

            const dayNameColor = isSunday
                ? 'text-red-500 font-bold'
                : (isSelected ? 'text-[#2C99D6] font-bold' : 'text-slate-500 font-semibold');

            const dayNumColor = isSunday
                ? 'text-red-500 font-bold'
                : (isSelected ? 'text-[#2C99D6] font-bold' : 'text-slate-800');

            html += `
                <button type="button" data-date="${dateStr}" onclick="selectDateAsync('${dateStr}', this)"
                        class="week-day-btn px-4 sm:px-5 py-2 rounded-2xl text-center transition-all shrink-0 cursor-pointer ${activeClass}">
                    <span class="block text-[11px] uppercase tracking-wider ${dayNameColor}">${dayName}</span>
                    <span class="block text-xs sm:text-sm font-bold mt-0.5 ${dayNumColor}">${dayNum}</span>
                </button>
            `;

            tempDate.setDate(tempDate.getDate() + 1);
        }

        container.innerHTML = html;
    }

    // Tombol "Hari ini": otomatis pilih tanggal hari ini & geser window agar tampil
    function clickHariIni() {
        const todayStr = formatYMD(todayObj);
        currentSelectedDate = todayStr;
        currentOffsetWeeks = 0;
        windowStartDate = new Date(todayObj);

        renderDateStripWindow();
        selectDateAsync(todayStr);
    }

    // Geser window tanggal via Head Arrows (< atau >)
    function shiftDateWindow(direction) {
        if (direction === 'next') {
            currentOffsetWeeks++;
        } else {
            currentOffsetWeeks--;
        }

        windowStartDate = new Date(todayObj);
        windowStartDate.setDate(windowStartDate.getDate() + (currentOffsetWeeks * 7));

        renderDateStripWindow();
    }

    // Handler saat user memilih tanggal bebas via Calendar Picker
    function onCalendarPickerChange(pickedDateStr) {
        if (!pickedDateStr) return;
        currentSelectedDate = pickedDateStr;

        const pickedDateObj = new Date(pickedDateStr + 'T00:00:00');
        const diffDays = Math.floor((pickedDateObj - todayObj) / 86400000);

        // Hitung offset agar tanggal terpilih langsung masuk ke dalam tampilan strip
        currentOffsetWeeks = Math.floor(diffDays / 7);
        windowStartDate = new Date(todayObj);
        windowStartDate.setDate(windowStartDate.getDate() + (currentOffsetWeeks * 7));

        renderDateStripWindow();
        selectDateAsync(pickedDateStr);
    }

    // -------------------------------------------------------------
    // Pemilihan Tanggal Asinkron (AJAX / Fetch Tanpa Reload Halaman)
    // -------------------------------------------------------------
    async function selectDateAsync(dateString, triggerBtn) {
        if (!dateString) return;
        currentSelectedDate = dateString;

        // Batalan request yang sedang berjalan (Cegah Race Condition)
        if (abortController) {
            abortController.abort();
        }
        abortController = new AbortController();

        // 1. Update Input Form Hidden & Datepicker
        const hiddenTanggal = document.getElementById('booking-tanggal');
        if (hiddenTanggal) hiddenTanggal.value = dateString;

        const calPicker = document.getElementById('calendar-picker');
        if (calPicker) calPicker.value = dateString;

        // 2. Update Tombol Date Strip Visual Active State
        const allDateBtns = document.querySelectorAll('.week-day-btn');
        allDateBtns.forEach(btn => {
            btn.classList.remove('border-2', 'border-[#2C99D6]', 'bg-sky-50/70', 'text-[#2C99D6]', 'font-bold', 'shadow-2xs');
            btn.classList.add('border', 'border-transparent', 'text-slate-600');
        });

        const targetBtn = triggerBtn || document.querySelector(`.week-day-btn[data-date="${dateString}"]`);
        if (targetBtn) {
            targetBtn.classList.remove('border-transparent', 'text-slate-600');
            targetBtn.classList.add('border-2', 'border-[#2C99D6]', 'bg-sky-50/70', 'text-[#2C99D6]', 'font-bold', 'shadow-2xs');
        }

        // 3. Update URL browser secara halus tanpa reload
        try {
            const currentUrl = new URL(window.location.href);
            currentUrl.searchParams.set('tanggal', dateString);
            window.history.pushState({ tanggal: dateString }, '', currentUrl.toString());
        } catch (e) {
            // fallback
        }

        // 4. Loading State pada Courts Container
        const container = document.getElementById('courts-container');
        if (container) {
            container.classList.add('opacity-40', 'pointer-events-none');
        }

        // 5. Reset Pilihan Slot & Sembunyikan Action Bar
        const actionBar = document.getElementById('dynamic-action-bar');
        if (actionBar) actionBar.classList.add('hidden');
        if (typeof window.showFloatingNavbar === 'function') {
            window.showFloatingNavbar();
        }

        try {
            const response = await fetch(`{{ route('lapangan.slots.json', $lapangan) }}?tanggal=${encodeURIComponent(dateString)}`, {
                signal: abortController.signal,
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });

            if (!response.ok) throw new Error('Gagal memuat jadwal lapangan');
            const data = await response.json();

            if (data.success && data.courts) {
                renderCourtSlots(data.courts);
            }
        } catch (err) {
            if (err.name === 'AbortError') {
                return; // Diabaikan karena dibatalkan oleh request baru
            }
            console.error('Error fetching court slots:', err);
        } finally {
            if (container) {
                container.classList.remove('opacity-40', 'pointer-events-none');
            }
        }
    }

    function renderCourtSlots(courts) {
        courts.forEach(court => {
            const triggerContainer = document.getElementById('trigger-container-' + court.id);
            const slotsPanel = document.getElementById('court-slots-' + court.id);

            // Update Trigger Container
            if (triggerContainer) {
                if (court.is_maintenance) {
                    triggerContainer.innerHTML = `
                        <button type="button" disabled class="px-5 py-2.5 rounded-xl bg-amber-50 text-amber-700 border border-amber-200 font-bold text-xs cursor-not-allowed">
                            Sedang Dalam Perbaikan
                        </button>
                    `;
                } else if (court.is_nonaktif || court.tersedia_count === 0) {
                    triggerContainer.innerHTML = `
                        <button type="button" disabled class="px-5 py-2.5 rounded-xl bg-slate-100 text-slate-400 font-bold text-xs cursor-not-allowed">
                            Tidak Tersedia
                        </button>
                    `;
                } else {
                    const isPanelOpen = slotsPanel && !slotsPanel.classList.contains('hidden');
                    triggerContainer.innerHTML = `
                        <button type="button" onclick="toggleCourtSlots('court-slots-${court.id}')"
                                class="court-trigger-btn px-5 py-2.5 rounded-xl bg-sky-50 text-[#2C99D6] hover:bg-sky-100 active:scale-95 border border-sky-200 font-bold text-xs transition-all flex items-center gap-2">
                            <span id="label-tersedia-${court.id}">${court.tersedia_count} Jadwal Tersedia</span>
                            <i class="ri-arrow-down-s-line text-base transition-transform ${isPanelOpen ? 'rotate-180' : ''}" id="icon-${court.id}"></i>
                        </button>
                    `;
                }
            }

            // Update Slot Panel
            if (slotsPanel) {
                if (court.is_maintenance || court.is_nonaktif || court.tersedia_count === 0) {
                    slotsPanel.classList.add('hidden');
                }

                const grid = slotsPanel.querySelector('.slots-grid');
                if (grid) {
                    let slotsHtml = '';
                    court.slots.forEach(slot => {
                        if (slot.is_booked) {
                            slotsHtml += `
                                <div class="p-3 rounded-2xl bg-slate-50 border border-slate-200/80 text-center text-slate-400 cursor-not-allowed select-none">
                                    <p class="text-xs font-semibold">${slot.slot_str}</p>
                                    <p class="text-[11px] font-bold mt-1 text-slate-400">Terisi</p>
                                </div>
                            `;
                        } else {
                            slotsHtml += `
                                <label class="slot-checkbox-label p-3 rounded-2xl border border-slate-200 hover:border-[#2C99D6] bg-white cursor-pointer text-center transition-all flex flex-col justify-between hover:shadow-xs">
                                    <input type="checkbox" name="slots[]" value="${slot.slot_str}"
                                           data-court-id="${court.id}"
                                           data-harga="${slot.harga}"
                                           data-slot="${slot.slot_str}"
                                           onchange="handleSlotSelection(this, ${court.id})"
                                           class="sr-only">
                                    <p class="text-xs font-bold text-slate-800 slot-time">${slot.slot_str}</p>
                                    <p class="text-[11px] font-extrabold text-[#2C99D6] mt-1">
                                        Rp ${slot.harga_formatted}
                                        <span class="text-[10px] font-normal text-slate-400 block">${slot.is_malam ? 'Lampu' : 'Siang'}</span>
                                    </p>
                                </label>
                            `;
                        }
                    });
                    grid.innerHTML = slotsHtml;
                }
            }
        });

        // Terapkan filter jam jika sedang aktif
        if (currentTimeFilter !== 'all') {
            applyTimeSlotFilter(currentTimeFilter);
        }
    }

    function handleSlotSelection(checkbox, courtId) {
        document.getElementById('selected-court-id').value = courtId;
        const parent = checkbox.closest('.slot-checkbox-label');

        if (checkbox.checked) {
            parent.classList.add('border-[#2C99D6]', 'bg-sky-50/60', 'ring-2', 'ring-[#2C99D6]/20');
        } else {
            parent.classList.remove('border-[#2C99D6]', 'bg-sky-50/60', 'ring-2', 'ring-[#2C99D6]/20');
        }

        const checkedBoxes = document.querySelectorAll('input[name="slots[]"]:checked');
        const actionBar = document.getElementById('dynamic-action-bar');
        const countSpan = document.getElementById('selected-count');
        const totalSpan = document.getElementById('selected-total');

        if (checkedBoxes.length > 0) {
            let total = 0;
            checkedBoxes.forEach(cb => {
                total += parseFloat(cb.getAttribute('data-harga') || 0);
            });
            countSpan.innerText = checkedBoxes.length;
            totalSpan.innerText = 'Rp ' + total.toLocaleString('id-ID');
            actionBar.classList.remove('hidden');
            if (typeof window.hideFloatingNavbar === 'function') {
                window.hideFloatingNavbar();
            }
        } else {
            actionBar.classList.add('hidden');
            if (typeof window.showFloatingNavbar === 'function') {
                window.showFloatingNavbar();
            }
        }
    }

    function submitToCart() {
        const form = document.getElementById('booking-form');
        form.action = "{{ route('keranjang.tambah') }}";
        form.submit();
    }

    function submitToDirectPay() {
        const form = document.getElementById('booking-form');
        form.action = "{{ route('pesan.langsung') }}";
        form.submit();
    }

    // -------------------------------------------------------------
    // Navigasi Carousel Ulasan 3 Kartu (Panah Kiri/Kanan)
    // -------------------------------------------------------------
    const ulasanCarousel = document.getElementById('ulasan-carousel');
    const ulasanPrevBtn = document.getElementById('ulasan-prev-btn');
    const ulasanNextBtn = document.getElementById('ulasan-next-btn');

    function updateUlasanNavButtons() {
        if (!ulasanCarousel || !ulasanPrevBtn || !ulasanNextBtn) return;

        // Panah kiri tampil HANYA jika sudah discroll ke kanan
        if (ulasanCarousel.scrollLeft > 15) {
            ulasanPrevBtn.classList.remove('hidden');
        } else {
            ulasanPrevBtn.classList.add('hidden');
        }

        // Panah kanan sembunyi jika sudah sampai di ujung kanan
        const isEnd = (ulasanCarousel.scrollLeft + ulasanCarousel.clientWidth) >= (ulasanCarousel.scrollWidth - 15);
        if (isEnd) {
            ulasanNextBtn.classList.add('hidden');
        } else {
            ulasanNextBtn.classList.remove('hidden');
        }
    }

    function scrollUlasan(direction) {
        if (!ulasanCarousel) return;
        const scrollAmount = 320;
        if (direction === 'next') {
            ulasanCarousel.scrollBy({ left: scrollAmount, behavior: 'smooth' });
        } else {
            ulasanCarousel.scrollBy({ left: -scrollAmount, behavior: 'smooth' });
        }
        setTimeout(updateUlasanNavButtons, 350);
    }

    if (ulasanCarousel) {
        ulasanCarousel.addEventListener('scroll', updateUlasanNavButtons, { passive: true });
        // Inisialisasi awal
        setTimeout(updateUlasanNavButtons, 200);
    }

    // Inisialisasi Date Strip Bersama
    document.addEventListener('DOMContentLoaded', function() {
        initDateStrip();
    });
</script>
@endsection
