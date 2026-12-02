@extends('layouts.penyewa')

@section('title', $lapangan->nama_gor . ' — ' . $lapangan->nama_court)

@section('content')
@php
    $gorPhotos = $lapangan->daftar_foto_gor;
    $defaultFallbacks = [
        'https://images.unsplash.com/photo-1546519638-68e109498ffc?w=1200&auto=format&fit=crop&q=80',
        'https://images.unsplash.com/photo-1574629810360-7efbbe195018?w=800&auto=format&fit=crop&q=80',
        'https://images.unsplash.com/photo-1526676037777-05a232554f77?w=800&auto=format&fit=crop&q=80',
    ];
    if (empty($gorPhotos)) {
        $gorPhotos = $defaultFallbacks;
    } elseif (count($gorPhotos) < 3) {
        foreach ($defaultFallbacks as $df) {
            if (!in_array($df, $gorPhotos)) {
                $gorPhotos[] = $df;
            }
            if (count($gorPhotos) >= 3) break;
        }
    }
    // Maksimal 5 foto untuk preview GOR
    $gorPhotos = array_slice($gorPhotos, 0, 5);
    $totalGorPhotos = count($gorPhotos);
    $extraGorCount = $totalGorPhotos > 3 ? ($totalGorPhotos - 3) : 0;
@endphp

<div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-8">

    <!-- Top Breadcrumb / Kembali -->
    <div>
        <a href="{{ route('lapangan.index') }}" class="inline-flex items-center gap-2 text-xs sm:text-sm font-semibold text-slate-500 hover:text-[#2C99D6] transition-colors group">
            <i class="ri-arrow-left-line transition-transform group-hover:-translate-x-1"></i>
            <span>Kembali ke Daftar Lapangan</span>
        </a>
    </div>

    <!-- ========================================================= -->
    <!-- VISUAL GALLERY (Hero Kiri + 2 Stack Kanan)                -->
    <!-- Sesuai Aturan: Min 3, Max 5 Foto                          -->
    <!-- Tepat 3 Foto: TANPA OVERLAY                               -->
    <!-- > 3 Foto: Overlay +N di thumbnail kanan bawah             -->
    <!-- Klik sembarang foto membuka Lightbox Modal (image_c925ba)  -->
    <!-- ========================================================= -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4 h-[320px] sm:h-[420px] rounded-3xl overflow-hidden shadow-sm">
        <!-- Foto Utama Kiri (Index 0) -->
        <div onclick="openLightboxFromGor(0)"
             class="lg:col-span-2 h-full bg-slate-100 overflow-hidden relative cursor-pointer group">
            <img src="{{ $gorPhotos[0] }}"
                 alt="{{ $lapangan->nama_court }}"
                 class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-105">
            <div class="absolute inset-0 bg-black/10 opacity-0 group-hover:opacity-100 transition-opacity flex items-center justify-center">
                <span class="px-4 py-2 rounded-full bg-black/60 text-white text-xs font-bold backdrop-blur-xs flex items-center gap-1.5 shadow-lg">
                    <i class="ri-zoom-in-line"></i> Lihat Galeri
                </span>
            </div>
        </div>

        <!-- 2 Foto Kanan (Index 1 & Index 2) -->
        <div class="hidden lg:grid grid-rows-2 gap-4 h-full">
            <!-- Foto Atas (Index 1) -->
            <div onclick="openLightboxFromGor(1)"
                 class="bg-slate-100 overflow-hidden rounded-2xl relative cursor-pointer group">
                <img src="{{ $gorPhotos[1] ?? $gorPhotos[0] }}"
                     alt="{{ $lapangan->nama_gor }}"
                     loading="lazy" decoding="async"
                     class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-105">
                <div class="absolute inset-0 bg-black/10 opacity-0 group-hover:opacity-100 transition-opacity"></div>
            </div>

            <!-- Foto Bawah (Index 2): Dengan Overlay +N HANYA jika > 3 Foto -->
            <div onclick="openLightboxFromGor(2)"
                 class="bg-slate-100 overflow-hidden rounded-2xl relative cursor-pointer group">
                <img src="{{ $gorPhotos[2] ?? $gorPhotos[0] }}"
                     alt="Area Venue"
                     loading="lazy" decoding="async"
                     class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-105">

                @if($extraGorCount > 0)
                    <!-- Overlay +N jika foto lebih dari 3 (image_c7dbdb.png) -->
                    <div class="absolute inset-0 bg-slate-900/60 backdrop-blur-[2px] flex flex-col items-center justify-center transition-all group-hover:bg-slate-900/70">
                        <span class="text-white text-3xl font-extrabold tracking-wide">+{{ $extraGorCount }}</span>
                        <span class="text-slate-200 text-xs font-semibold mt-1">Foto Lainnya</span>
                    </div>
                @else
                    <div class="absolute inset-0 bg-black/10 opacity-0 group-hover:opacity-100 transition-opacity"></div>
                @endif
            </div>
        </div>
    </div>

    <!-- Title & Category Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-4 border-b border-slate-200/80">
        <div>
            <div class="flex flex-wrap items-center gap-2.5">
                <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">
                    {{ $lapangan->nama_gor }} — {{ $lapangan->nama_court }}
                </h1>
                <div class="flex flex-wrap items-center gap-1.5">
                    @foreach($lapangan->daftar_cabang_olahraga as $cabang)
                        <span class="px-3 py-1 rounded-full text-xs font-bold bg-sky-50 text-[#2C99D6]">
                            {{ $cabang }}
                        </span>
                    @endforeach
                </div>
            </div>
            <p class="text-xs sm:text-sm text-slate-500 mt-1 flex items-center gap-1.5">
                <span>Rating {{ number_format($avgRating, 1) }}</span>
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

            <!-- Card Catatan Pengelola GOR (Jika Ada) -->
            @if(!empty($lapangan->catatan))
                <div class="bg-amber-50/70 rounded-3xl p-6 border border-amber-200/80 shadow-2xs space-y-2">
                    <div class="flex items-center gap-2 text-xs font-bold text-amber-800 uppercase tracking-wider">
                        <i class="ri-information-line text-amber-600 text-base"></i>
                        <span>Catatan Pengelola GOR</span>
                    </div>
                    <p class="text-xs sm:text-sm text-amber-950 leading-relaxed font-medium whitespace-pre-line">
                        {{ $lapangan->catatan }}
                    </p>
                </div>
            @endif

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
                    <p><span class="font-semibold text-slate-700">Senin – Jumat:</span> {{ substr($lapangan->jam_buka_weekday ?? $lapangan->jam_buka, 0, 5) }} – {{ substr($lapangan->jam_tutup_weekday ?? $lapangan->jam_tutup, 0, 5) }} WIB</p>
                    <p><span class="font-semibold text-slate-700">Sabtu – Minggu:</span> {{ substr($lapangan->jam_buka_weekend ?? $lapangan->jam_buka, 0, 5) }} – {{ substr($lapangan->jam_tutup_weekend ?? $lapangan->jam_tutup, 0, 5) }} WIB</p>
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
    <!-- SECTION PILIH LAPANGAN & JADWAL (image_c848a0 -> c93c61)   -->
    <!-- ========================================================= -->
    <section id="pilih-lapangan-section" class="pt-6 space-y-6">
        <div>
            <h2 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight">Pilih Lapangan</h2>
        </div>

        <!-- ========================================================= -->
        <!-- KOMPONEN PILIH TANGGAL BERSAMA (image_a120f8.png)         -->
        <!-- ========================================================= -->
        <div id="booking-schedule-widget" class="bg-white rounded-2xl border border-slate-200/90 p-3 sm:p-4 shadow-2xs flex flex-wrap items-center gap-3 md:flex-nowrap md:gap-4 overflow-hidden">
            <!-- Tombol "Hari ini" -->
            <button type="button" onclick="clickHariIni()"
                    class="hidden md:inline-flex md:order-1 px-3.5 sm:px-4 py-2 rounded-xl text-xs font-extrabold border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 transition-colors shrink-0 items-center gap-1.5 cursor-pointer shadow-2xs">
                <i class="ri-calendar-check-line text-sm text-[#2C99D6]"></i>
                <span>Hari ini</span>
            </button>

            <!-- Container Deretan Tanggal & Head Arrows -->
            <div class="order-1 flex min-w-0 flex-1 items-center gap-1.5 sm:gap-2 py-1 md:order-2">
                <!-- Head Arrow Kiri (Kondisi Awal Sembunyi) -->
                <button id="date-nav-prev" type="button" onclick="shiftDateWindow('prev')"
                        class="hidden w-8 h-8 rounded-full border border-slate-200 bg-white hover:bg-slate-50 text-slate-600 flex items-center justify-center shrink-0 transition-all cursor-pointer shadow-2xs"
                        title="Tanggal Sebelumnya">
                    <i class="ri-arrow-left-s-line text-base font-bold"></i>
                </button>

                <!-- Window Strip Tanggal -->
                <div id="week-strip-container" class="date-strip-scroll flex min-w-0 flex-1 items-center gap-1.5 sm:gap-2.5 md:gap-1 lg:gap-2.5 overflow-x-auto py-0.5 snap-x snap-mandatory">
                    <!-- Di-render dinamis via JavaScript (renderDateStripWindow) -->
                </div>

                <!-- Head Arrow Kanan (Selalu Muncul di Kondisi Awal) -->
                <button id="date-nav-next" type="button" onclick="shiftDateWindow('next')"
                        class="w-8 h-8 rounded-full border border-slate-200 bg-white hover:bg-slate-50 text-slate-600 flex items-center justify-center shrink-0 transition-all cursor-pointer shadow-2xs"
                        title="Tanggal Berikutnya">
                    <i class="ri-arrow-right-s-line text-base font-bold"></i>
                </button>
            </div>

            <!-- Kalender terpisah garis vertikal dari deretan tanggal. -->
            <div class="order-1 flex items-center pl-2 border-l border-slate-200 shrink-0 md:order-4">
                <input type="date" id="calendar-picker" value="{{ $selectedDate }}" onchange="onCalendarPickerChange(this.value)" class="sr-only">
                <button type="button" onclick="openCalendarPicker()"
                        class="w-10 h-10 text-slate-600 hover:text-[#2C99D6] flex items-center justify-center transition-colors cursor-pointer"
                        title="Pilih Tanggal Kalender Bebas">
                    <i class="ri-calendar-2-line text-lg text-[#2C99D6]"></i>
                </button>
            </div>

            <div class="order-2 basis-full h-px bg-slate-200 md:hidden"></div>
            <div class="order-3 basis-full grid grid-cols-2 gap-3 md:order-5 md:basis-auto md:flex md:items-center">
                <!-- Filter Waktu Pop-up Trigger -->
                <button type="button" onclick="toggleTimeFilterModal()"
                        class="min-w-0 px-3 py-3 rounded-xl border border-slate-200 bg-sky-50 text-[#2C99D6] hover:bg-sky-100 text-xs font-bold transition-colors flex items-center justify-center gap-1.5 cursor-pointer shadow-2xs md:whitespace-nowrap md:px-4 md:py-3">
                    <i class="ri-time-line text-base"></i>
                    <span class="truncate">Filter Waktu</span>
                </button>
                <button type="button" onclick="toggleSportFilterModal()"
                        class="min-w-0 px-3 py-3 rounded-xl border border-slate-200 bg-white text-slate-700 hover:bg-slate-50 text-xs font-bold transition-colors flex items-center justify-center gap-1.5 cursor-pointer shadow-2xs md:hidden">
                    <i class="ri-basketball-line text-base text-[#2C99D6]"></i>
                    <span class="truncate">Filter Cabor</span>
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
                    <button type="button" onclick="applyTimeSlotFilter('all')" id="time-filter-all" class="w-full text-left p-3 rounded-xl border border-slate-200 hover:bg-slate-50 font-semibold text-slate-700">Semua Sesi ({{ $sessionMeta['open'] }} - {{ $sessionMeta['close'] }})</button>
                    <button type="button" onclick="applyTimeSlotFilter('siang')" id="time-filter-siang" class="w-full text-left p-3 rounded-xl border border-slate-200 hover:bg-slate-50 font-semibold text-slate-700">Sesi Siang ({{ $sessionMeta['open'] }} - {{ $sessionMeta['lampu'] }})</button>
                    <button type="button" onclick="applyTimeSlotFilter('malam')" id="time-filter-malam" class="w-full text-left p-3 rounded-xl border border-slate-200 hover:bg-slate-50 font-semibold text-slate-700">Sesi Malam / Berlampu ({{ $sessionMeta['lampu'] }} - {{ $sessionMeta['close'] }})</button>
                    <button type="button" onclick="toggleTimeFilterModal(); toggleSportFilterModal()" class="hidden md:flex w-full items-center gap-2 text-left p-3 rounded-xl border border-slate-200 hover:bg-sky-50 hover:border-sky-200 font-semibold text-slate-700">
                        <i class="ri-basketball-line text-[#2C99D6]"></i>
                        Filter Cabor
                    </button>
                </div>
            </div>
        </div>

        <!-- Pop-up Filter Cabor / Jenis Lapangan -->
        <div id="sport-filter-modal" class="hidden fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/40 backdrop-blur-sm">
            <div class="bg-white rounded-3xl p-6 max-w-sm w-full shadow-2xl border border-slate-200 space-y-4">
                <div class="flex items-center justify-between pb-2 border-b border-slate-100">
                    <h3 class="text-sm font-bold text-slate-900">Filter Cabor / Jenis Lapangan</h3>
                    <button type="button" onclick="toggleSportFilterModal()" class="text-slate-400 hover:text-slate-700" aria-label="Tutup filter cabor">
                        <i class="ri-close-line text-xl"></i>
                    </button>
                </div>
                <div class="space-y-2 text-xs">
                    <button type="button" onclick="applySportFilter('all')" class="w-full text-left p-3 rounded-xl border border-slate-200 hover:bg-sky-50 hover:border-sky-200 font-semibold text-slate-700">Semua Cabor</button>
                    @foreach($availableSports as $cabang)
                        <button type="button" onclick="applySportFilter(@js(strtolower($cabang)))" class="w-full text-left p-3 rounded-xl border border-slate-200 hover:bg-sky-50 hover:border-sky-200 font-semibold text-slate-700">{{ $cabang }}</button>
                    @endforeach
                </div>
            </div>
        </div>

        <!-- ========================================================= -->
        <!-- DAFTAR COURT & SLOT PICKER (image_c93c61.jpg)              -->
        <!-- Kolom Kiri: Foto Court + Arrows + Lihat semua foto        -->
        <!-- Kolom Kanan: Nama Court >, Sport, 3 Spek Icon, Tombol     -->
        <!-- Bawah: 60 Menit Grid (Booked, Terlewat, Rp 50.000)        -->
        <!-- ========================================================= -->
        <form id="booking-form" method="POST" action="{{ route('keranjang.tambah') }}">
            @csrf
            <input type="hidden" id="booking-tanggal" name="tanggal" value="{{ $selectedDate }}">

            <div id="slot-loading-skeleton" class="hidden space-y-4" aria-live="polite" aria-label="Memuat jadwal lapangan">
                <div class="skeleton-loading h-40 rounded-3xl"></div>
                <div class="skeleton-loading h-40 rounded-3xl"></div>
            </div>
            <div id="courts-container" class="space-y-6 transition-opacity duration-200" aria-busy="false">
                @foreach($gorCourts as $court)
                    @php
                        $courtData = $courtSlotsData[$court->id] ?? ['slots' => [], 'tersedia_count' => 0];
                        $tersedia = $courtData['tersedia_count'];
                        $isMaintenance = ($court->status === \App\Models\Lapangan::STATUS_MAINTENANCE);
                        $isNonaktif = ($court->status === \App\Models\Lapangan::STATUS_NONAKTIF);
                        $courtSportToken = mb_strtolower(trim((string) ($court->jenisLapangan?->nama ?? '')));

                        $cPhotos = $court->daftar_foto_court;
                        if (empty($cPhotos)) {
                            $cPhotos = [$court->foto_court ?: 'https://images.unsplash.com/photo-1546519638-68e109498ffc?w=800&auto=format&fit=crop&q=80'];
                        }
                    @endphp

                    <div id="court-card-{{ $court->id }}" data-cabor-token="{{ $courtSportToken }}" class="court-card bg-white rounded-3xl border border-slate-200/90 shadow-sm overflow-hidden p-5 sm:p-6 space-y-5">
                        <!-- Bagian Atas: 2 Kolom (Foto Court Kiri + Spek Kanan) -->
                        <div class="flex flex-col md:flex-row items-start gap-6">
                            <!-- Kolom Kiri: Foto Court Card dengan Navigasi Foto + Tombol "Lihat semua foto" -->
                            <div class="w-full md:w-80 h-44 sm:h-48 rounded-2xl overflow-hidden relative group shrink-0 bg-slate-100 border border-slate-200/80">
                                <img id="court-img-{{ $court->id }}"
                                     src="{{ $cPhotos[0] }}"
                                     alt="{{ $court->nama_court }}"
                                     loading="lazy" decoding="async"
                                     class="w-full h-full object-cover transition-transform duration-300">

                                @if(count($cPhotos) > 1)
                                    <!-- Arrow Kiri -->
                                    <button type="button" onclick="slideCourtPhoto({{ $court->id }}, 'prev')"
                                            class="absolute left-2.5 top-1/2 -translate-y-1/2 w-8 h-8 rounded-full bg-black/50 hover:bg-black/75 text-white flex items-center justify-center transition-all opacity-80 group-hover:opacity-100 cursor-pointer shadow-md">
                                        <i class="ri-arrow-left-s-line font-bold text-base"></i>
                                    </button>
                                    <!-- Arrow Kanan -->
                                    <button type="button" onclick="slideCourtPhoto({{ $court->id }}, 'next')"
                                            class="absolute right-2.5 top-1/2 -translate-y-1/2 w-8 h-8 rounded-full bg-black/50 hover:bg-black/75 text-white flex items-center justify-center transition-all opacity-80 group-hover:opacity-100 cursor-pointer shadow-md">
                                        <i class="ri-arrow-right-s-line font-bold text-base"></i>
                                    </button>
                                @endif

                                <!-- Badge Overlay: "Lihat semua foto" (Membuka Lightbox Modal image_c925ba) -->
                                <button type="button" onclick="openLightboxFromCourt({{ $court->id }})"
                                        class="absolute right-2.5 bottom-2.5 px-3 py-1 rounded-full bg-black/60 hover:bg-black/80 text-white text-[11px] font-bold backdrop-blur-xs flex items-center gap-1 transition-all shadow-md cursor-pointer">
                                    <i class="ri-image-line text-xs"></i>
                                    <span>Lihat semua foto</span>
                                </button>
                            </div>

                            <!-- Kolom Kanan: Judul, Spek Icon, dan Tombol Toggle Jadwal -->
                            <div class="flex-1 space-y-3 w-full">
                                <div>
                                    <h3 class="text-base sm:text-lg font-extrabold text-slate-900 inline-flex items-center gap-1.5 cursor-pointer" onclick="toggleCourtSlots('court-slots-{{ $court->id }}')">
                                        <span>{{ $court->nama_court }}</span>
                                        <i class="ri-arrow-right-s-line text-slate-400"></i>
                                    </h3>
                                    <p class="text-xs text-slate-500 font-medium mt-0.5">
                                        {{ $court->jenisLapangan->nama ?? 'Olahraga' }}
                                    </p>
                                </div>

                                <!-- 3 Spek Icon sesuai image_c93c61.jpg -->
                                <div class="flex flex-col gap-1.5 text-xs text-slate-600 font-medium">
                                    <div class="flex items-center gap-2">
                                        <i class="ri-ping-pong-line text-slate-400 text-sm w-4"></i>
                                        <span>{{ $court->jenisLapangan->nama ?? 'Olahraga' }}</span>
                                    </div>
                                    <div class="flex items-center gap-2">
                                        <i class="ri-community-line text-slate-400 text-sm w-4"></i>
                                        <span>{{ $court->tipe_area }}</span>
                                    </div>
                                    <div class="flex items-center gap-2">
                                        <i class="ri-layout-grid-line text-slate-400 text-sm w-4"></i>
                                        <span>{{ $court->jenis_lantai ?? 'Karpet Vinyl' }}</span>
                                    </div>
                                </div>

                                <!-- Tombol Toggle Jadwal Tersedia (Warna Merah Scarlet #EB2F33 sesuai image_c93c61) -->
                                <div id="trigger-container-{{ $court->id }}" class="pt-1">
                                    @if($isMaintenance)
                                        <button type="button" disabled class="px-5 py-2.5 rounded-xl bg-amber-50 text-amber-700 border border-amber-200 font-bold text-xs cursor-not-allowed">
                                            Sedang Dalam Perbaikan
                                        </button>
                                    @elseif($isNonaktif)
                                        <button type="button" disabled class="px-5 py-2.5 rounded-xl bg-slate-100 text-slate-400 font-bold text-xs cursor-not-allowed">
                                            Tidak Tersedia
                                        </button>
                                    @elseif($tersedia === 0)
                                        <button type="button" onclick="toggleCourtSlots('court-slots-{{ $court->id }}')"
                                                class="court-trigger-btn px-4 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-500 font-bold text-xs transition-all flex items-center gap-2 border border-slate-200 cursor-pointer">
                                            <span id="label-tersedia-{{ $court->id }}">0 Jadwal Tersedia</span>
                                            <i class="ri-arrow-down-s-line text-base transition-transform" id="icon-{{ $court->id }}"></i>
                                        </button>
                                    @else
                                        <button type="button" onclick="toggleCourtSlots('court-slots-{{ $court->id }}')"
                                                class="court-trigger-btn px-5 py-2.5 rounded-xl bg-[#EB2F33] hover:bg-[#d6262a] active:scale-95 text-white font-bold text-xs transition-all flex items-center gap-2 shadow-sm cursor-pointer">
                                            <span id="label-tersedia-{{ $court->id }}">{{ $tersedia }} Jadwal Tersedia</span>
                                            <i class="ri-arrow-down-s-line text-base transition-transform" id="icon-{{ $court->id }}"></i>
                                        </button>
                                    @endif
                                </div>
                            </div>
                        </div>

                        <!-- Bagian Bawah: Grid Slot Sesi 60 Menit (image_c93c61.jpg & image_c9a921.png) -->
                        <div id="court-slots-{{ $court->id }}" class="court-slots-panel pt-4 border-t border-slate-100 hidden">
                            <p class="text-xs font-semibold text-slate-400 mb-3">Pilih satu atau beberapa sesi jam untuk dipesan:</p>
                            <div class="slots-grid grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-3">
                                @forelse($courtData['slots'] as $slot)
                                    @if($slot['is_booked'])
                                        <!-- Slot Terisi / Booked -->
                                        <div data-slot-entry data-session="{{ $slot['is_malam'] ? 'malam' : 'siang' }}" data-available="false" class="p-3.5 rounded-2xl bg-slate-50 border border-slate-200/80 text-center text-slate-400 cursor-not-allowed select-none">
                                            <p class="text-[10px] text-slate-400 font-medium">60 Menit</p>
                                            <p class="text-xs font-bold text-slate-500 my-0.5">{{ $slot['slot_str'] }}</p>
                                            <p class="text-xs font-bold mt-1 text-slate-400">Booked</p>
                                        </div>
                                    @else
                                        <!-- Slot Tersedia (Rp 50.000 / Selected State sesuai image_c9a921.png) -->
                                        <label data-slot-entry data-session="{{ $slot['is_malam'] ? 'malam' : 'siang' }}" data-available="{{ $slot['is_available'] ? 'true' : 'false' }}" class="slot-checkbox-label p-3.5 rounded-2xl border border-slate-200 hover:border-[#2C99D6] bg-white cursor-pointer text-center transition-all flex flex-col justify-between hover:shadow-xs group">
                                            <input type="checkbox" name="slots[]" value="{{ $court->id }}#{{ $slot['slot_str'] }}"
                                                   data-court-id="{{ $court->id }}"
                                                   data-harga="{{ $slot['harga'] }}"
                                                   data-slot="{{ $slot['slot_str'] }}"
                                                   onchange="handleSlotSelection(this, {{ $court->id }})"
                                                   class="sr-only">
                                            <p class="text-[10px] text-slate-400 font-medium">60 Menit</p>
                                            <p class="text-xs font-bold text-slate-800 slot-time my-0.5">{{ $slot['slot_str'] }}</p>
                                            <p class="text-xs font-extrabold text-[#2C99D6] mt-1 slot-price">
                                                 Rp {{ number_format($slot['harga'], 0, ',', '.') }}
                                            </p>
                                        </label>
                                    @endif
                                @empty
                                    <div class="col-span-full py-6 text-center text-slate-400 text-xs bg-slate-50/60 rounded-2xl border border-dashed border-slate-200">
                                        <i class="ri-time-line text-lg block mb-1 text-slate-300"></i>
                                        <span>Tidak ada jadwal sesi tersisa untuk tanggal ini.</span>
                                    </div>
                                @endforelse
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            <input type="hidden" id="selected-court-id" name="lapangan_id" value="{{ $lapangan->id }}">
        </form>
    </section>

    <!-- ========================================================= -->
    <!-- TOMBOL AKSI DINAMIS DENGAN TOMBOL BATAL (image_c9a921.png) -->
    <!-- ========================================================= -->
    <div id="dynamic-action-bar" class="hidden fixed bottom-6 left-1/2 -translate-x-1/2 z-50 w-full max-w-2xl px-4">
        <div class="bg-slate-900/90 text-white backdrop-blur-md p-4 rounded-3xl shadow-2xl border border-white/20 flex flex-wrap items-center justify-between gap-4 animate-fade-in">
            <div>
                <p class="text-xs text-sky-200 font-semibold"><span id="selected-count">0</span> Sesi Terpilih</p>
                <p class="text-lg font-extrabold text-white" id="selected-total">Rp 0</p>
            </div>
            <div class="flex items-center gap-2">
                <!-- Tombol Batal Sesuai Instruksi (Membatalkan seluruh pilihan slot seketika) -->
                <button type="button" onclick="cancelAllSelectedSlots()"
                        class="px-4 py-2.5 rounded-xl border border-red-300/40 bg-red-500/20 hover:bg-red-500/30 text-white font-bold text-xs transition-colors flex items-center gap-1.5 cursor-pointer">
                    <i class="ri-close-circle-line text-sm text-red-300"></i>
                    <span>Batal</span>
                </button>
                <button type="button" onclick="submitToCart()" class="px-4 sm:px-5 py-2.5 rounded-xl border border-white/30 hover:bg-white/10 text-white font-bold text-xs transition-colors cursor-pointer">
                    + Keranjang
                </button>
                <button type="button" onclick="submitToDirectPay()" class="px-5 sm:px-6 py-2.5 rounded-xl bg-[#2C99D6] hover:bg-[#2284bc] active:scale-95 text-white font-bold text-xs tracking-wide shadow-md shadow-sky-600 transition-all cursor-pointer">
                    Bayar Sekarang
                </button>
            </div>
        </div>
    </div>

    <!-- ========================================================= -->
    <!-- SECTION ULASAN PELANGGAN                                  -->
    <!-- ========================================================= -->
    <section class="pt-6 space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <div class="flex items-center gap-3">
                    <h2 class="text-lg sm:text-xl font-bold text-slate-900 tracking-tight">Ulasan Pelanggan</h2>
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
                    <span class="text-xs text-slate-400 font-normal">({{ $totalUlasan }} ulasan terverifikasi)</span>
                </div>
            </div>

            <!-- Navigasi Panah Kiri / Kanan Carousel -->
            <div class="flex items-center gap-2 shrink-0">
                <button id="ulasan-prev-btn" type="button" onclick="scrollUlasan('prev')" class="hidden w-9 h-9 rounded-full border border-slate-200 bg-white hover:bg-slate-50 text-slate-600 flex items-center justify-center shadow-xs transition-all" title="Ulasan Sebelumnya">
                    <i class="ri-arrow-left-s-line text-lg font-bold"></i>
                </button>
                <button id="ulasan-next-btn" type="button" onclick="scrollUlasan('next')" class="w-9 h-9 rounded-full border border-slate-200 bg-white hover:bg-slate-50 text-slate-600 flex items-center justify-center shadow-xs transition-all" title="Ulasan Berikutnya">
                    <i class="ri-arrow-right-s-line text-lg font-bold"></i>
                </button>
            </div>
        </div>

        <!-- Carousel Ulasan -->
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
                <div class="w-full rounded-2xl border border-dashed border-slate-200 bg-white p-8 text-center text-sm text-slate-500">Belum ada ulasan untuk GOR ini.</div>
            @endforelse
        </div>
    </section>

</div>

<!-- ========================================================= -->
<!-- FULLSCREEN LIGHTBOX MODAL (image_c925ba.jpg)              -->
<!-- Backdrop gelap, tombol close (X), counter 1 / N,          -->
<!-- Panah navigasi kiri / kanan, strip thumbnail di bawah     -->
<!-- ========================================================= -->
<div id="lightbox-modal" class="hidden fixed inset-0 z-[100] bg-black/95 flex flex-col justify-between p-4 sm:p-6 select-none" onclick="handleLightboxBackdropClick(event)">
    <!-- Top Bar: Tombol Close (X) di kiri + Counter di kanan -->
    <div class="flex items-center justify-between text-white z-10 w-full max-w-7xl mx-auto">
        <button type="button" onclick="closeLightbox()"
                class="w-10 h-10 rounded-full bg-white/10 hover:bg-white/20 text-white flex items-center justify-center transition-colors cursor-pointer"
                title="Tutup (Esc)">
            <i class="ri-close-line text-2xl"></i>
        </button>

        <span id="lightbox-counter" class="text-xs sm:text-sm font-mono font-bold tracking-wider text-slate-300">
            1 / 1
        </span>
    </div>

    <!-- Center Stage: Prev Button + Main Image + Next Button -->
    <div class="relative flex-1 flex items-center justify-center max-w-7xl w-full mx-auto my-2 overflow-hidden">
        <!-- Tombol Prev (<) -->
        <button type="button" onclick="slideLightbox('prev')"
                class="absolute left-2 sm:left-4 z-20 w-12 h-12 rounded-full bg-black/50 hover:bg-black/80 text-white flex items-center justify-center transition-all cursor-pointer shadow-lg backdrop-blur-xs">
            <i class="ri-arrow-left-s-line text-2xl font-bold"></i>
        </button>

        <!-- Gambar Utama -->
        <img id="lightbox-main-img" src="" alt="Preview Foto Lapangan"
             class="max-h-[75vh] max-w-full object-contain rounded-xl shadow-2xl transition-all duration-200">

        <!-- Tombol Next (>) -->
        <button type="button" onclick="slideLightbox('next')"
                class="absolute right-2 sm:right-4 z-20 w-12 h-12 rounded-full bg-black/50 hover:bg-black/80 text-white flex items-center justify-center transition-all cursor-pointer shadow-lg backdrop-blur-xs">
            <i class="ri-arrow-right-s-line text-2xl font-bold"></i>
        </button>
    </div>

    <!-- Bottom Thumbnail Strip -->
    <div id="lightbox-thumbnails-container" class="flex items-center justify-center gap-2 overflow-x-auto py-2 z-10 max-w-full">
        <!-- Render dinamis via JS -->
    </div>
</div>

<script>
    let abortController = null;
    let currentTimeFilter = 'all';
    let currentSportFilter = 'all';
    let sessionMeta = @json($sessionMeta);

    // Data Galeri GOR & Court untuk Modal Lightbox
    const GOR_PHOTOS = @json($gorPhotos);
    const COURTS_PHOTOS_MAP = {
        @foreach($gorCourts as $c)
            {{ $c->id }}: @json(!empty($c->daftar_foto_court) ? $c->daftar_foto_court : [$c->foto_court ?: 'https://images.unsplash.com/photo-1546519638-68e109498ffc?w=800&auto=format&fit=crop&q=80']),
        @endforeach
    };

    // State Lightbox Modal
    let activeLightboxPhotos = [];
    let activeLightboxIndex = 0;

    function openLightboxFromGor(index = 0) {
        activeLightboxPhotos = GOR_PHOTOS;
        activeLightboxIndex = Math.min(Math.max(0, index), activeLightboxPhotos.length - 1);
        renderLightbox();
        document.getElementById('lightbox-modal').classList.remove('hidden');
        document.body.classList.add('overflow-hidden');
    }

    function openLightboxFromCourt(courtId, index = 0) {
        const photos = COURTS_PHOTOS_MAP[courtId] || GOR_PHOTOS;
        activeLightboxPhotos = photos;
        activeLightboxIndex = Math.min(Math.max(0, index), activeLightboxPhotos.length - 1);
        renderLightbox();
        document.getElementById('lightbox-modal').classList.remove('hidden');
        document.body.classList.add('overflow-hidden');
    }

    function closeLightbox() {
        document.getElementById('lightbox-modal').classList.add('hidden');
        document.body.classList.remove('overflow-hidden');
    }

    function slideLightbox(direction) {
        if (!activeLightboxPhotos.length) return;
        if (direction === 'next') {
            activeLightboxIndex = (activeLightboxIndex + 1) % activeLightboxPhotos.length;
        } else {
            activeLightboxIndex = (activeLightboxIndex - 1 + activeLightboxPhotos.length) % activeLightboxPhotos.length;
        }
        renderLightbox();
    }

    function selectLightboxIndex(index) {
        activeLightboxIndex = index;
        renderLightbox();
    }

    function renderLightbox() {
        if (!activeLightboxPhotos.length) return;
        const mainImg = document.getElementById('lightbox-main-img');
        const counter = document.getElementById('lightbox-counter');
        const thumbsContainer = document.getElementById('lightbox-thumbnails-container');

        mainImg.src = activeLightboxPhotos[activeLightboxIndex];
        counter.innerText = `${activeLightboxIndex + 1} / ${activeLightboxPhotos.length}`;

        // Render thumbnails di bawah
        let thumbsHtml = '';
        activeLightboxPhotos.forEach((src, idx) => {
            const isActive = idx === activeLightboxIndex;
            thumbsHtml += `
                <button type="button" onclick="selectLightboxIndex(${idx})"
                        class="w-14 h-10 sm:w-16 sm:h-12 rounded-lg overflow-hidden shrink-0 transition-all cursor-pointer ${isActive ? 'border-2 border-[#2C99D6] ring-2 ring-sky-400 scale-105' : 'opacity-50 hover:opacity-100 border border-white/20'}">
                    <img src="${src}" loading="lazy" decoding="async" class="w-full h-full object-cover">
                </button>
            `;
        });
        thumbsContainer.innerHTML = thumbsHtml;
    }

    function handleLightboxBackdropClick(e) {
        if (e.target.id === 'lightbox-modal') {
            closeLightbox();
        }
    }

    // Keyboard navigation untuk Lightbox
    window.addEventListener('keydown', function(e) {
        const modal = document.getElementById('lightbox-modal');
        if (!modal || modal.classList.contains('hidden')) return;

        if (e.key === 'Escape') {
            closeLightbox();
        } else if (e.key === 'ArrowRight') {
            slideLightbox('next');
        } else if (e.key === 'ArrowLeft') {
            slideLightbox('prev');
        }
    });

    // -------------------------------------------------------------
    // Navigasi Mini Slide Foto Pada Kartu Court
    // -------------------------------------------------------------
    const courtPhotoIndices = {};

    function slideCourtPhoto(courtId, direction) {
        const photos = COURTS_PHOTOS_MAP[courtId];
        if (!photos || photos.length <= 1) return;

        if (courtPhotoIndices[courtId] === undefined) {
            courtPhotoIndices[courtId] = 0;
        }

        if (direction === 'next') {
            courtPhotoIndices[courtId] = (courtPhotoIndices[courtId] + 1) % photos.length;
        } else {
            courtPhotoIndices[courtId] = (courtPhotoIndices[courtId] - 1 + photos.length) % photos.length;
        }

        const imgEl = document.getElementById('court-img-' + courtId);
        if (imgEl) {
            imgEl.src = photos[courtPhotoIndices[courtId]];
        }
    }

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

    function toggleSportFilterModal() {
        const modal = document.getElementById('sport-filter-modal');
        if (modal) modal.classList.toggle('hidden');
    }

    function applySportFilter(category) {
        const normalizedCategory = (category || 'all').trim().toLowerCase();
        currentSportFilter = normalizedCategory;
        applyActiveCourtFilters();
        const modal = document.getElementById('sport-filter-modal');
        if (modal) modal.classList.add('hidden');
    }

    function applyActiveCourtFilters() {
        document.querySelectorAll('.court-card').forEach(card => {
            const matchesSport = currentSportFilter === 'all' || card.dataset.caborToken === currentSportFilter;
            card.classList.toggle('hidden', !matchesSport);
            card.querySelectorAll('[data-slot-entry]').forEach(slot => {
                slot.style.display = currentTimeFilter === 'all' || slot.dataset.session === currentTimeFilter ? '' : 'none';
            });
            refreshAvailableScheduleCount(card);
        });
    }

    function updateTimeFilterLabels() {
        document.getElementById('time-filter-all').textContent = `Semua Sesi (${sessionMeta.open} - ${sessionMeta.close})`;
        document.getElementById('time-filter-siang').textContent = `Sesi Siang (${sessionMeta.open} - ${sessionMeta.lampu})`;
        document.getElementById('time-filter-malam').textContent = `Sesi Malam / Berlampu (${sessionMeta.lampu} - ${sessionMeta.close})`;
    }

    function refreshAvailableScheduleCount(card) {
        const availableCount = [...card.querySelectorAll('[data-slot-entry][data-available="true"]')]
            .filter(slot => slot.style.display !== 'none')
            .length;
        const label = card.querySelector('[id^="label-tersedia-"]');
        if (label) label.textContent = `${availableCount} Jadwal Tersedia`;
    }

    function applyTimeSlotFilter(category, closeModal = true) {
        currentTimeFilter = category;
        applyActiveCourtFilters();
        if (closeModal) {
            const modal = document.getElementById('time-filter-modal');
            if (modal && !modal.classList.contains('hidden')) modal.classList.add('hidden');
        }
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

        if (currentOffsetWeeks !== 0) {
            prevBtn.classList.remove('hidden');
        } else {
            prevBtn.classList.add('hidden');
        }

        let html = '';
        const tempDate = new Date(windowStartDate);

        const visibleDateCount = window.matchMedia('(max-width: 767px)').matches ? 3 : 7;
        for (let i = 0; i < visibleDateCount; i++) {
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
                        class="week-day-btn min-w-[4.25rem] sm:min-w-0 px-2 sm:px-5 md:px-2 lg:px-5 py-2 rounded-2xl text-center transition-all shrink-0 snap-start cursor-pointer ${activeClass}">
                    <span class="block text-[11px] uppercase tracking-wider ${dayNameColor}">${dayName}</span>
                    <span class="block text-xs sm:text-sm font-bold mt-0.5 ${dayNumColor}">${dayNum}</span>
                </button>
            `;

            tempDate.setDate(tempDate.getDate() + 1);
        }

        container.innerHTML = html;
    }

    function clickHariIni() {
        const todayStr = formatYMD(todayObj);
        currentSelectedDate = todayStr;
        currentOffsetWeeks = 0;
        windowStartDate = new Date(todayObj);

        renderDateStripWindow();
        selectDateAsync(todayStr);
    }

    function openCalendarPicker() {
        const picker = document.getElementById('calendar-picker');
        if (!picker) return;
        if (typeof picker.showPicker === 'function') {
            picker.showPicker();
        } else {
            picker.focus();
            picker.click();
        }
    }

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

    function onCalendarPickerChange(pickedDateStr) {
        if (!pickedDateStr) return;
        currentSelectedDate = pickedDateStr;

        const pickedDateObj = new Date(pickedDateStr + 'T00:00:00');
        const diffDays = Math.floor((pickedDateObj - todayObj) / 86400000);

        currentOffsetWeeks = Math.floor(diffDays / 7);
        windowStartDate = new Date(todayObj);
        windowStartDate.setDate(windowStartDate.getDate() + (currentOffsetWeeks * 7));

        renderDateStripWindow();
        selectDateAsync(pickedDateStr);
    }

    // -------------------------------------------------------------
    // Pemilihan Tanggal Asinkron (AJAX / Fetch)
    // -------------------------------------------------------------
    async function selectDateAsync(dateString, triggerBtn) {
        if (!dateString) return;
        currentSelectedDate = dateString;

        if (abortController) {
            abortController.abort();
        }
        abortController = new AbortController();

        const hiddenTanggal = document.getElementById('booking-tanggal');
        if (hiddenTanggal) hiddenTanggal.value = dateString;

        const calPicker = document.getElementById('calendar-picker');
        if (calPicker) calPicker.value = dateString;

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

        try {
            const currentUrl = new URL(window.location.href);
            currentUrl.searchParams.set('tanggal', dateString);
            window.history.pushState({ tanggal: dateString }, '', currentUrl.toString());
        } catch (e) {}

        const container = document.getElementById('courts-container');
        const skeleton = document.getElementById('slot-loading-skeleton');
        if (container) {
            container.classList.add('opacity-40', 'pointer-events-none');
            container.setAttribute('aria-busy', 'true');
        }
        if (skeleton) skeleton.classList.remove('hidden');

        cancelAllSelectedSlots();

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
                if (data.session_meta) {
                    sessionMeta = data.session_meta;
                    updateTimeFilterLabels();
                }
                renderCourtSlots(data.courts);
            }
        } catch (err) {
            if (err.name === 'AbortError') return;
            console.error('Error fetching court slots:', err);
        } finally {
            if (container) {
                container.classList.remove('opacity-40', 'pointer-events-none');
                container.setAttribute('aria-busy', 'false');
            }
            if (skeleton) skeleton.classList.add('hidden');
        }
    }

    function renderCourtSlots(courts) {
        courts.forEach(court => {
            const triggerContainer = document.getElementById('trigger-container-' + court.id);
            const slotsPanel = document.getElementById('court-slots-' + court.id);

            // Update photos map if court has photos
            if (court.daftar_foto_court && court.daftar_foto_court.length) {
                COURTS_PHOTOS_MAP[court.id] = court.daftar_foto_court;
            }

            if (triggerContainer) {
                if (court.is_maintenance) {
                    triggerContainer.innerHTML = `
                        <button type="button" disabled class="px-5 py-2.5 rounded-xl bg-amber-50 text-amber-700 border border-amber-200 font-bold text-xs cursor-not-allowed">
                            Sedang Dalam Perbaikan
                        </button>
                    `;
                } else if (court.is_nonaktif) {
                    triggerContainer.innerHTML = `
                        <button type="button" disabled class="px-5 py-2.5 rounded-xl bg-slate-100 text-slate-400 font-bold text-xs cursor-not-allowed">
                            Tidak Tersedia
                        </button>
                    `;
                } else if (court.tersedia_count === 0) {
                    const isPanelOpen = slotsPanel && !slotsPanel.classList.contains('hidden');
                    triggerContainer.innerHTML = `
                        <button type="button" onclick="toggleCourtSlots('court-slots-${court.id}')"
                                class="court-trigger-btn px-4 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-500 font-bold text-xs transition-all flex items-center gap-2 border border-slate-200 cursor-pointer">
                            <span id="label-tersedia-${court.id}">0 Jadwal Tersedia</span>
                            <i class="ri-arrow-down-s-line text-base transition-transform ${isPanelOpen ? 'rotate-180' : ''}" id="icon-${court.id}"></i>
                        </button>
                    `;
                } else {
                    const isPanelOpen = slotsPanel && !slotsPanel.classList.contains('hidden');
                    triggerContainer.innerHTML = `
                        <button type="button" onclick="toggleCourtSlots('court-slots-${court.id}')"
                                class="court-trigger-btn px-5 py-2.5 rounded-xl bg-[#EB2F33] hover:bg-[#d6262a] active:scale-95 text-white font-bold text-xs transition-all flex items-center gap-2 shadow-sm cursor-pointer">
                            <span id="label-tersedia-${court.id}">${court.tersedia_count} Jadwal Tersedia</span>
                            <i class="ri-arrow-down-s-line text-base transition-transform ${isPanelOpen ? 'rotate-180' : ''}" id="icon-${court.id}"></i>
                        </button>
                    `;
                }
            }

            if (slotsPanel) {
                if (court.is_maintenance || court.is_nonaktif) {
                    slotsPanel.classList.add('hidden');
                }

                const grid = slotsPanel.querySelector('.slots-grid');
                if (grid) {
                    let slotsHtml = '';
                    court.slots.forEach(slot => {
                        if (slot.is_terlewat) return;
                        if (slot.is_booked) {
                            slotsHtml += `
                                <div data-slot-entry data-session="${slot.is_malam ? 'malam' : 'siang'}" data-available="false" class="p-3.5 rounded-2xl bg-slate-50 border border-slate-200/80 text-center text-slate-400 cursor-not-allowed select-none">
                                    <p class="text-[10px] text-slate-400 font-medium">60 Menit</p>
                                    <p class="text-xs font-bold text-slate-500 my-0.5">${slot.slot_str}</p>
                                    <p class="text-xs font-bold mt-1 text-slate-400">Booked</p>
                                </div>
                            `;
                        } else {
                            slotsHtml += `
                                <label data-slot-entry data-session="${slot.is_malam ? 'malam' : 'siang'}" data-available="${slot.is_available ? 'true' : 'false'}" class="slot-checkbox-label p-3.5 rounded-2xl border border-slate-200 hover:border-[#2C99D6] bg-white cursor-pointer text-center transition-all flex flex-col justify-between hover:shadow-xs group">
                                    <input type="checkbox" name="slots[]" value="${court.id}#${slot.slot_str}"
                                           data-court-id="${court.id}"
                                           data-harga="${slot.harga}"
                                           data-slot="${slot.slot_str}"
                                           onchange="handleSlotSelection(this, ${court.id})"
                                           class="sr-only">
                                    <p class="text-[10px] text-slate-400 font-medium">60 Menit</p>
                                    <p class="text-xs font-bold text-slate-800 slot-time my-0.5">${slot.slot_str}</p>
                                    <p class="text-xs font-extrabold text-[#2C99D6] mt-1 slot-price">
                                        Rp ${slot.harga_formatted}
                                    </p>
                                </label>
                            `;
                        }
                    });
                    if (!slotsHtml) {
                        slotsHtml = `
                            <div class="col-span-full py-6 text-center text-slate-400 text-xs bg-slate-50/60 rounded-2xl border border-dashed border-slate-200">
                                <i class="ri-time-line text-lg block mb-1 text-slate-300"></i>
                                <span>Tidak ada jadwal sesi tersisa untuk tanggal ini.</span>
                            </div>
                        `;
                    }
                    grid.innerHTML = slotsHtml;
                }
            }
        });

        applyActiveCourtFilters();
    }

    // -------------------------------------------------------------
    // Pemilihan Slot & State (image_c9a921.png)
    // -------------------------------------------------------------
    function handleSlotSelection(checkbox, courtId) {
        document.getElementById('selected-court-id').value = courtId;
        const parent = checkbox.closest('.slot-checkbox-label');

        if (checkbox.checked) {
            parent.classList.add('border-2', 'border-[#2C99D6]', 'bg-sky-50', 'ring-2', 'ring-[#2C99D6]/20');
            parent.classList.remove('border-slate-200', 'bg-white');
        } else {
            parent.classList.remove('border-2', 'border-[#2C99D6]', 'bg-sky-50', 'ring-2', 'ring-[#2C99D6]/20');
            parent.classList.add('border', 'border-slate-200', 'bg-white');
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

    // Tombol Batal Sesuai Instruksi (Membatalkan seluruh pilihan slot seketika)
    function cancelAllSelectedSlots() {
        const checkedBoxes = document.querySelectorAll('input[name="slots[]"]:checked');
        checkedBoxes.forEach(cb => {
            cb.checked = false;
            const parent = cb.closest('.slot-checkbox-label');
            if (parent) {
                parent.classList.remove('border-2', 'border-[#2C99D6]', 'bg-sky-50', 'ring-2', 'ring-[#2C99D6]/20');
                parent.classList.add('border', 'border-slate-200', 'bg-white');
            }
        });

        const actionBar = document.getElementById('dynamic-action-bar');
        if (actionBar) {
            actionBar.classList.add('hidden');
        }

        const countSpan = document.getElementById('selected-count');
        if (countSpan) countSpan.innerText = '0';

        const totalSpan = document.getElementById('selected-total');
        if (totalSpan) totalSpan.innerText = 'Rp 0';

        if (typeof window.showFloatingNavbar === 'function') {
            window.showFloatingNavbar();
        }
    }

    function submitToCart() {
        const checkedBoxes = document.querySelectorAll('input[name="slots[]"]:checked');
        if (checkedBoxes.length === 0) {
            alert('Silakan pilih minimal satu jadwal sesi bermain.');
            return;
        }
        const form = document.getElementById('booking-form');
        form.action = "{{ route('keranjang.tambah') }}";
        form.submit();
    }

    function submitToDirectPay() {
        const checkedBoxes = document.querySelectorAll('input[name="slots[]"]:checked');
        if (checkedBoxes.length === 0) {
            alert('Silakan pilih minimal satu jadwal sesi bermain.');
            return;
        }
        const form = document.getElementById('booking-form');
        form.action = "{{ route('pesan.langsung') }}";
        form.submit();
    }

    // -------------------------------------------------------------
    // Navigasi Carousel Ulasan 3 Kartu
    // -------------------------------------------------------------
    const ulasanCarousel = document.getElementById('ulasan-carousel');
    const ulasanPrevBtn = document.getElementById('ulasan-prev-btn');
    const ulasanNextBtn = document.getElementById('ulasan-next-btn');

    function updateUlasanNavButtons() {
        if (!ulasanCarousel || !ulasanPrevBtn || !ulasanNextBtn) return;

        if (ulasanCarousel.scrollLeft > 15) {
            ulasanPrevBtn.classList.remove('hidden');
        } else {
            ulasanPrevBtn.classList.add('hidden');
        }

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
        setTimeout(updateUlasanNavButtons, 200);
    }

    document.addEventListener('DOMContentLoaded', function() {
        initDateStrip();
    });
</script>
@endsection
