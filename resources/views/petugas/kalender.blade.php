@extends('layouts.petugas')

@section('title', 'Kalender Petugas — Garés')
@section('page_title', 'Kalender & Jadwal Sesi Venue')
@section('page_subtitle', 'Pantau ketersediaan slot sesi, input booking offline, dan kelola court.')

@section('content')
<div class="space-y-6">

    <!-- Top Bar: Judul Ringkas & Filter Court -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h2 class="text-xl sm:text-2xl font-extrabold text-slate-900 tracking-tight">Jadwal Sesi Lapangan</h2>
            <p class="text-xs sm:text-sm text-slate-500 mt-0.5">
                Klik slot <span class="font-bold text-emerald-600">Ready</span> untuk booking offline, atau klik slot <span class="font-bold text-[#2C99D6]">Booked</span> untuk detail penyewa.
            </p>
        </div>

        <!-- Filter Spesifik Court -->
        <div class="relative self-start sm:self-auto">
            <select id="court-select" onchange="filterCourt(this.value)"
                    class="pl-9 pr-9 py-2.5 rounded-xl border border-slate-200 bg-white text-xs font-bold text-slate-700 focus:outline-none focus:border-[#2C99D6] focus:ring-2 focus:ring-sky-100 appearance-none cursor-pointer shadow-2xs">
                <option value="">Semua Court</option>
                @foreach($allCourts as $c)
                    <option value="{{ $c->id }}" {{ $selectedCourtId == $c->id ? 'selected' : '' }}>
                        {{ $c->nama_court }}
                    </option>
                @endforeach
            </select>
            <i class="ri-map-pin-range-line absolute left-3 top-1/2 -translate-y-1/2 text-[#2C99D6] text-sm pointer-events-none"></i>
            <i class="ri-arrow-down-s-line absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400 text-sm pointer-events-none"></i>
        </div>
    </div>

    <!-- ========================================================= -->
    <!-- KOMPONEN PILIH TANGGAL BERSAMA (image_a120f8.png)         -->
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
            <!-- Head Arrow Kiri -->
            <button id="date-nav-prev" type="button" onclick="shiftDateWindow('prev')"
                    class="hidden w-8 h-8 rounded-full border border-slate-200 bg-white hover:bg-slate-50 text-slate-600 flex items-center justify-center shrink-0 transition-all cursor-pointer shadow-2xs"
                    title="Tanggal Sebelumnya">
                <i class="ri-arrow-left-s-line text-base font-bold"></i>
            </button>

            <!-- Window Strip Tanggal -->
            <div id="week-strip-container" class="flex items-center gap-2 sm:gap-2.5 overflow-x-auto py-0.5">
                <!-- Di-render dinamis via JavaScript (renderDateStripWindow) -->
            </div>

            <!-- Head Arrow Kanan -->
            <button id="date-nav-next" type="button" onclick="shiftDateWindow('next')"
                    class="w-8 h-8 rounded-full border border-slate-200 bg-white hover:bg-slate-50 text-slate-600 flex items-center justify-center shrink-0 transition-all cursor-pointer shadow-2xs"
                    title="Tanggal Berikutnya">
                <i class="ri-arrow-right-s-line text-base font-bold"></i>
            </button>
        </div>

        <!-- Custom Calendar Picker Trigger di Ujung Kanan -->
        <div class="pl-2 border-l border-slate-100 shrink-0">
            <input type="date" id="calendar-picker" value="{{ $selectedDate }}" onchange="onCalendarPickerChange(this.value)" class="sr-only">
            <button type="button" onclick="document.getElementById('calendar-picker').showPicker()"
                    class="w-10 h-10 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-600 flex items-center justify-center transition-colors cursor-pointer shadow-2xs"
                    title="Pilih Tanggal Kalender Bebas">
                <i class="ri-calendar-2-line text-lg text-[#2C99D6]"></i>
            </button>
        </div>
    </div>

    <!-- ========================================================= -->
    <!-- CONTAINER DAFTAR COURT (image_c848a0.png -> image_c93c61) -->
    <!-- ========================================================= -->
    <div id="courts-container" class="space-y-6 transition-opacity duration-200">
        @forelse($courtsData as $court)
            @php
                $cPhotos = $court['daftar_foto_court'] ?? [];
                if (empty($cPhotos)) {
                    $cPhotos = [$court['foto_court'] ?: 'https://images.unsplash.com/photo-1546519638-68e109498ffc?w=800&auto=format&fit=crop&q=80'];
                }
            @endphp
            <div id="court-card-{{ $court['id'] }}" class="bg-white rounded-3xl border border-slate-200/90 p-5 sm:p-6 shadow-2xs space-y-5">
                <!-- Bagian Atas: 2 Kolom (Foto Court Kiri + Spek Kanan) -->
                <div class="flex flex-col md:flex-row items-start gap-6">
                    <!-- Kolom Kiri: Foto Court Card dengan Navigasi Foto + Tombol "Lihat semua foto" -->
                    <div class="w-full md:w-80 h-44 sm:h-48 rounded-2xl overflow-hidden relative group shrink-0 bg-slate-100 border border-slate-200/80">
                        <img id="court-img-{{ $court['id'] }}"
                             src="{{ $cPhotos[0] }}"
                             alt="{{ $court['nama_court'] }}"
                             class="w-full h-full object-cover transition-transform duration-300">

                        @if(count($cPhotos) > 1)
                            <!-- Arrow Kiri -->
                            <button type="button" onclick="slideCourtPhotoPetugas({{ $court['id'] }}, 'prev')"
                                    class="absolute left-2.5 top-1/2 -translate-y-1/2 w-8 h-8 rounded-full bg-black/50 hover:bg-black/75 text-white flex items-center justify-center transition-all opacity-80 group-hover:opacity-100 cursor-pointer shadow-md">
                                <i class="ri-arrow-left-s-line font-bold text-base"></i>
                            </button>
                            <!-- Arrow Kanan -->
                            <button type="button" onclick="slideCourtPhotoPetugas({{ $court['id'] }}, 'next')"
                                    class="absolute right-2.5 top-1/2 -translate-y-1/2 w-8 h-8 rounded-full bg-black/50 hover:bg-black/75 text-white flex items-center justify-center transition-all opacity-80 group-hover:opacity-100 cursor-pointer shadow-md">
                                <i class="ri-arrow-right-s-line font-bold text-base"></i>
                            </button>
                        @endif

                        <!-- Badge Overlay: "Lihat semua foto" (Membuka Lightbox Modal image_c925ba) -->
                        <button type="button" onclick="openPetugasLightbox({{ $court['id'] }})"
                                class="absolute right-2.5 bottom-2.5 px-3 py-1 rounded-full bg-black/60 hover:bg-black/80 text-white text-[11px] font-bold backdrop-blur-xs flex items-center gap-1 transition-all shadow-md cursor-pointer">
                            <i class="ri-image-line text-xs"></i>
                            <span>Lihat semua foto</span>
                        </button>
                    </div>

                    <!-- Kolom Kanan: Judul, Spek Icon, dan Status Badge/Button -->
                    <div class="flex-1 space-y-3 w-full">
                        <div>
                            <h3 class="text-base sm:text-lg font-extrabold text-slate-900 inline-flex items-center gap-1.5">
                                <span>{{ $court['nama_court'] }}</span>
                                <i class="ri-arrow-right-s-line text-slate-400"></i>
                            </h3>
                            <p class="text-xs text-slate-500 font-medium mt-0.5">
                                {{ $court['jenis_nama'] }}
                            </p>
                        </div>

                        <!-- 3 Spek Icon sesuai image_c93c61.jpg -->
                        <div class="flex flex-col gap-1.5 text-xs text-slate-600 font-medium">
                            <div class="flex items-center gap-2">
                                <i class="ri-ping-pong-line text-slate-400 text-sm w-4"></i>
                                <span>{{ $court['jenis_nama'] }}</span>
                            </div>
                            <div class="flex items-center gap-2">
                                <i class="ri-community-line text-slate-400 text-sm w-4"></i>
                                <span>{{ $court['tipe_area'] }}</span>
                            </div>
                            <div class="flex items-center gap-2">
                                <i class="ri-layout-grid-line text-slate-400 text-sm w-4"></i>
                                <span>{{ $court['jenis_lantai'] }}</span>
                            </div>
                        </div>

                        <!-- Status Pill Button -->
                        <div class="pt-1">
                            @if(!$court['is_penuh'])
                                <span class="px-5 py-2 rounded-xl bg-[#EB2F33] text-white font-bold text-xs inline-flex items-center gap-2 shadow-sm">
                                    <span>{{ $court['ready_count'] }} Slot Ready</span>
                                </span>
                            @else
                                <span class="px-5 py-2 rounded-xl bg-slate-100 text-slate-500 font-bold text-xs inline-flex items-center gap-2">
                                    <span>Penuh</span>
                                </span>
                            @endif
                        </div>
                    </div>
                </div>

                <!-- Bagian Bawah: Grid Sesi Jam (Durasi 60 Menit) -->
                <div class="pt-4 border-t border-slate-100">
                    <p class="text-xs font-semibold text-slate-400 mb-3">Klik slot Ready untuk booking offline atau Booked untuk rincian:</p>
                    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6 gap-3">
                        @foreach($court['slots'] as $slot)
                            @if($slot['is_booked'])
                                <!-- Slot Booked: Klik untuk Lihat Detail Pemesanan -->
                                <div onclick="openDetailModal({{ $slot['booking_id'] }})"
                                     class="p-3.5 rounded-2xl border border-sky-200 bg-sky-50/70 hover:bg-sky-100/80 cursor-pointer text-center transition-all shadow-2xs group"
                                     title="Klik untuk detail pemesanan ({{ $slot['full_name'] }})">
                                    <p class="text-[10px] text-slate-400 font-medium">{{ $slot['duration'] }}</p>
                                    <p class="text-xs font-bold text-slate-800 my-0.5">{{ $slot['time_str'] }}</p>
                                    <p class="text-xs font-bold text-[#0F5B85] truncate mt-1">
                                        {{ $slot['status_label'] }}
                                    </p>
                                </div>
                            @elseif(!empty($slot['is_terlewat']))
                                <!-- Slot Terlewat: Waktu sudah lewat hari ini, tidak bisa dibooking -->
                                <div class="p-3.5 rounded-2xl border border-slate-200/60 bg-slate-50 text-center text-slate-300 cursor-not-allowed select-none"
                                     title="Sesi ini telah terlewat">
                                    <p class="text-[10px] text-slate-300 font-medium">{{ $slot['duration'] }}</p>
                                    <p class="text-xs font-semibold text-slate-400 my-0.5">{{ $slot['time_str'] }}</p>
                                    <p class="text-xs font-bold text-slate-400 mt-1">
                                        Terlewat
                                    </p>
                                </div>
                            @else
                                <!-- Slot Ready: Klik untuk Booking Offline -->
                                <div onclick="openBookingOfflineModal({{ $court['id'] }}, '{{ addslashes($court['nama_court']) }}', '{{ $slot['jam_mulai'] }}', '{{ $slot['jam_selesai'] }}', {{ $slot['harga'] }})"
                                     class="p-3.5 rounded-2xl border border-slate-200 bg-white hover:border-[#2C99D6] hover:bg-sky-50/30 hover:shadow-2xs cursor-pointer text-center transition-all group"
                                     title="Klik untuk booking offline di slot ini">
                                    <p class="text-[10px] text-slate-400 font-medium">{{ $slot['duration'] }}</p>
                                    <p class="text-xs font-bold text-slate-800 my-0.5">{{ $slot['time_str'] }}</p>
                                    <p class="text-xs font-bold text-emerald-600 mt-1 flex items-center justify-center gap-1">
                                        <i class="ri-add-line text-xs opacity-0 group-hover:opacity-100 transition-opacity"></i>
                                        <span>Ready</span>
                                    </p>
                                </div>
                            @endif
                        @endforeach
                    </div>
                </div>
            </div>
        @empty
            <div class="bg-white rounded-3xl border border-slate-200 p-12 text-center">
                <i class="ri-building-line text-5xl text-slate-300"></i>
                <h3 class="text-base font-bold text-slate-700 mt-3">Tidak Ada Court di Venue Ini</h3>
                <p class="text-xs text-slate-400 mt-1">Belum ada data court lapangan yang terdaftar.</p>
            </div>
        @endforelse
    </div>

</div>

<!-- ========================================================= -->
<!-- FULLSCREEN LIGHTBOX MODAL PETUGAS (image_c925ba.jpg)      -->
<!-- ========================================================= -->
<div id="petugas-lightbox-modal" class="hidden fixed inset-0 z-[100] bg-black/95 flex flex-col justify-between p-4 sm:p-6 select-none" onclick="handlePetugasLightboxBackdrop(event)">
    <div class="flex items-center justify-between text-white z-10 w-full max-w-7xl mx-auto">
        <button type="button" onclick="closePetugasLightbox()"
                class="w-10 h-10 rounded-full bg-white/10 hover:bg-white/20 text-white flex items-center justify-center transition-colors cursor-pointer"
                title="Tutup (Esc)">
            <i class="ri-close-line text-2xl"></i>
        </button>

        <span id="petugas-lightbox-counter" class="text-xs sm:text-sm font-mono font-bold tracking-wider text-slate-300">
            1 / 1
        </span>
    </div>

    <div class="relative flex-1 flex items-center justify-center max-w-7xl w-full mx-auto my-2 overflow-hidden">
        <button type="button" onclick="slidePetugasLightbox('prev')"
                class="absolute left-2 sm:left-4 z-20 w-12 h-12 rounded-full bg-black/50 hover:bg-black/80 text-white flex items-center justify-center transition-all cursor-pointer shadow-lg backdrop-blur-xs">
            <i class="ri-arrow-left-s-line text-2xl font-bold"></i>
        </button>

        <img id="petugas-lightbox-main-img" src="" alt="Preview Foto Court"
             class="max-h-[75vh] max-w-full object-contain rounded-xl shadow-2xl transition-all duration-200">

        <button type="button" onclick="slidePetugasLightbox('next')"
                class="absolute right-2 sm:right-4 z-20 w-12 h-12 rounded-full bg-black/50 hover:bg-black/80 text-white flex items-center justify-center transition-all cursor-pointer shadow-lg backdrop-blur-xs">
            <i class="ri-arrow-right-s-line text-2xl font-bold"></i>
        </button>
    </div>

    <div id="petugas-lightbox-thumbs" class="flex items-center justify-center gap-2 overflow-x-auto py-2 z-10 max-w-full">
    </div>
</div>

<!-- ========================================================= -->
<!-- MODAL 1: FORM BOOKING OFFLINE (Klik Slot Ready)           -->
<!-- ========================================================= -->
<div id="modal-booking-offline" class="hidden fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/40 backdrop-blur-xs animate-fade-in">
    <div class="bg-white rounded-3xl p-6 sm:p-8 max-w-lg w-full shadow-2xl border border-slate-200 space-y-6">
        <div class="flex items-center justify-between border-b border-slate-100 pb-4">
            <div>
                <h3 class="text-base font-bold text-slate-900">Booking Offline Lapangan</h3>
                <p class="text-xs text-slate-400 mt-0.5" id="offline-court-subtitle">Pilih court dan masukkan data penyewa</p>
            </div>
            <button type="button" onclick="closeBookingOfflineModal()" class="w-8 h-8 rounded-full bg-slate-100 text-slate-500 hover:text-slate-800 flex items-center justify-center transition-colors">
                <i class="ri-close-line text-lg"></i>
            </button>
        </div>

        <form method="POST" action="{{ route('petugas.booking.offline') }}" class="space-y-4">
            @csrf
            <input type="hidden" name="lapangan_id" id="offline-lapangan-id">
            <input type="hidden" name="tanggal" id="offline-tanggal" value="{{ $selectedDate }}">
            <input type="hidden" name="jam_mulai" id="offline-jam-mulai">
            <input type="hidden" name="jam_selesai" id="offline-jam-selesai">

            <div class="p-3.5 rounded-2xl bg-sky-50/60 border border-sky-100 text-xs text-slate-700 flex items-center justify-between">
                <div>
                    <span class="text-slate-400 block text-[11px]">Jadwal & Waktu Sesi</span>
                    <span class="font-bold text-[#0F5B85]" id="offline-jadwal-text">-</span>
                </div>
                <div class="text-right">
                    <span class="text-slate-400 block text-[11px]">Tarif Sewa</span>
                    <span class="font-extrabold text-[#0F5B85] text-sm" id="offline-harga-text">Rp 0</span>
                </div>
            </div>

            <div class="space-y-1.5">
                <label class="block text-xs font-bold text-slate-700">Nama Penyewa <span class="text-[#EB2F33]">*</span></label>
                <input type="text" name="nama_pemesan" required placeholder="Contoh: Budi Santoso"
                       class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-xs font-semibold text-slate-800 focus:outline-none focus:border-[#2C99D6] focus:ring-2 focus:ring-sky-100">
            </div>

            <div class="space-y-1.5">
                <label class="block text-xs font-bold text-slate-700">Email Penyewa <span class="text-[#EB2F33]">*</span></label>
                <p class="text-[11px] text-slate-400">Digunakan untuk mengirim link ulasan/rating otomatis setelah sesi selesai.</p>
                <input type="email" name="email_pemesan" required placeholder="budi@example.com"
                       class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-xs font-semibold text-slate-800 focus:outline-none focus:border-[#2C99D6] focus:ring-2 focus:ring-sky-100">
            </div>

            <div class="space-y-1.5">
                <label class="block text-xs font-bold text-slate-700">Nomor WhatsApp / HP <span class="text-slate-400 font-normal">(Opsional)</span></label>
                <input type="text" name="no_hp_pemesan" placeholder="08123456789"
                       class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-xs font-semibold text-slate-800 focus:outline-none focus:border-[#2C99D6] focus:ring-2 focus:ring-sky-100">
            </div>

            <div class="space-y-1.5">
                <label class="block text-xs font-bold text-slate-700">Metode Pembayaran di Venue <span class="text-[#EB2F33]">*</span></label>
                <select name="metode_pembayaran" required class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-xs font-semibold text-slate-800 focus:outline-none focus:border-[#2C99D6] focus:ring-2 focus:ring-sky-100">
                    <option value="Tunai / Cash di Venue">Tunai / Cash di Venue</option>
                    <option value="Transfer Bank Manual">Transfer Bank Manual</option>
                    <option value="QRIS Statis Venue">QRIS Statis Venue</option>
                </select>
            </div>

            <div class="pt-4 flex items-center justify-end gap-3 border-t border-slate-100">
                <button type="button" onclick="closeBookingOfflineModal()" class="px-5 py-2.5 rounded-xl border border-slate-200 text-xs font-bold text-slate-600 hover:bg-slate-50 transition-colors cursor-pointer">
                    Batal
                </button>
                <button type="submit" class="px-6 py-2.5 rounded-xl bg-[#2C99D6] hover:bg-[#2284bc] active:scale-95 text-white font-bold text-xs tracking-wide shadow-md shadow-sky-200 transition-all cursor-pointer">
                    Simpan Booking Offline
                </button>
            </div>
        </form>
    </div>
</div>

<!-- ========================================================= -->
<!-- MODAL 2: DETAIL BOOKING & TINDAKAN (Klik Slot Booked)      -->
<!-- ========================================================= -->
<div id="modal-booking-detail" class="hidden fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/40 backdrop-blur-xs animate-fade-in">
    <div class="bg-white rounded-3xl p-6 sm:p-8 max-w-lg w-full shadow-2xl border border-slate-200 space-y-5">
        <div class="flex items-center justify-between border-b border-slate-100 pb-4">
            <div>
                <span class="text-[11px] font-mono text-[#2C99D6] font-bold" id="detail-kode-booking">GAR-XXXXX</span>
                <h3 class="text-base font-bold text-slate-900 mt-0.5">Detail Reservasi Court</h3>
            </div>
            <button type="button" onclick="closeDetailModal()" class="w-8 h-8 rounded-full bg-slate-100 text-slate-500 hover:text-slate-800 flex items-center justify-center transition-colors">
                <i class="ri-close-line text-lg"></i>
            </button>
        </div>

        <div class="space-y-3 text-xs">
            <div class="flex justify-between py-1.5 border-b border-slate-100">
                <span class="text-slate-400">Nama Penyewa:</span>
                <span class="font-bold text-slate-800" id="detail-nama">-</span>
            </div>
            <div class="flex justify-between py-1.5 border-b border-slate-100">
                <span class="text-slate-400">Email:</span>
                <span class="font-semibold text-slate-800" id="detail-email">-</span>
            </div>
            <div class="flex justify-between py-1.5 border-b border-slate-100">
                <span class="text-slate-400">Nomor HP / WA:</span>
                <span class="font-semibold text-slate-800" id="detail-hp">-</span>
            </div>
            <div class="flex justify-between py-1.5 border-b border-slate-100">
                <span class="text-slate-400">Court / Lapangan:</span>
                <span class="font-bold text-slate-800" id="detail-court">-</span>
            </div>
            <div class="flex justify-between py-1.5 border-b border-slate-100">
                <span class="text-slate-400">Waktu Sesi:</span>
                <span class="font-bold text-[#0F5B85]" id="detail-sesi">-</span>
            </div>
            <div class="flex justify-between py-1.5 border-b border-slate-100">
                <span class="text-slate-400">Biaya / Metode:</span>
                <span class="font-extrabold text-slate-900" id="detail-harga">-</span>
            </div>
            <div class="flex justify-between py-1.5 border-b border-slate-100 items-center">
                <span class="text-slate-400">Status Booking:</span>
                <span id="detail-status-badge" class="font-bold uppercase px-2 py-0.5 rounded text-[10px] bg-slate-100 text-slate-700">-</span>
            </div>
        </div>

        <!-- Tombol Aksi Petugas Dinamis Sesuai Aturan -->
        <div id="detail-actions-container" class="pt-3 flex flex-wrap items-center justify-end gap-2 border-t border-slate-100">
            <!-- Diisi dinamis via JS -->
        </div>
    </div>
</div>

@push('scripts')
<script>
    let abortController = null;

    // Map Foto Tiap Court untuk Lightbox Petugas
    const PETUGAS_COURTS_PHOTOS = {
        @foreach($courtsData as $c)
            {{ $c['id'] }}: @json(!empty($c['daftar_foto_court']) ? $c['daftar_foto_court'] : [$c['foto_court'] ?: 'https://images.unsplash.com/photo-1546519638-68e109498ffc?w=800&auto=format&fit=crop&q=80']),
        @endforeach
    };

    let activePetugasPhotos = [];
    let activePetugasPhotoIndex = 0;

    function openPetugasLightbox(courtId, index = 0) {
        activePetugasPhotos = PETUGAS_COURTS_PHOTOS[courtId] || [];
        if (!activePetugasPhotos.length) return;
        activePetugasPhotoIndex = Math.min(Math.max(0, index), activePetugasPhotos.length - 1);
        renderPetugasLightbox();
        document.getElementById('petugas-lightbox-modal').classList.remove('hidden');
        document.body.classList.add('overflow-hidden');
    }

    function closePetugasLightbox() {
        document.getElementById('petugas-lightbox-modal').classList.add('hidden');
        document.body.classList.remove('overflow-hidden');
    }

    function slidePetugasLightbox(direction) {
        if (!activePetugasPhotos.length) return;
        if (direction === 'next') {
            activePetugasPhotoIndex = (activePetugasPhotoIndex + 1) % activePetugasPhotos.length;
        } else {
            activePetugasPhotoIndex = (activePetugasPhotoIndex - 1 + activePetugasPhotos.length) % activePetugasPhotos.length;
        }
        renderPetugasLightbox();
    }

    function selectPetugasLightboxIndex(index) {
        activePetugasPhotoIndex = index;
        renderPetugasLightbox();
    }

    function renderPetugasLightbox() {
        if (!activePetugasPhotos.length) return;
        const img = document.getElementById('petugas-lightbox-main-img');
        const counter = document.getElementById('petugas-lightbox-counter');
        const thumbs = document.getElementById('petugas-lightbox-thumbs');

        img.src = activePetugasPhotos[activePetugasPhotoIndex];
        counter.innerText = `${activePetugasPhotoIndex + 1} / ${activePetugasPhotos.length}`;

        let thumbsHtml = '';
        activePetugasPhotos.forEach((src, idx) => {
            const isActive = idx === activePetugasPhotoIndex;
            thumbsHtml += `
                <button type="button" onclick="selectPetugasLightboxIndex(${idx})"
                        class="w-14 h-10 sm:w-16 sm:h-12 rounded-lg overflow-hidden shrink-0 transition-all cursor-pointer ${isActive ? 'border-2 border-[#2C99D6] ring-2 ring-sky-400 scale-105' : 'opacity-50 hover:opacity-100 border border-white/20'}">
                    <img src="${src}" class="w-full h-full object-cover">
                </button>
            `;
        });
        thumbs.innerHTML = thumbsHtml;
    }

    function handlePetugasLightboxBackdrop(e) {
        if (e.target.id === 'petugas-lightbox-modal') {
            closePetugasLightbox();
        }
    }

    window.addEventListener('keydown', function(e) {
        const modal = document.getElementById('petugas-lightbox-modal');
        if (!modal || modal.classList.contains('hidden')) return;

        if (e.key === 'Escape') {
            closePetugasLightbox();
        } else if (e.key === 'ArrowRight') {
            slidePetugasLightbox('next');
        } else if (e.key === 'ArrowLeft') {
            slidePetugasLightbox('prev');
        }
    });

    // Navigasi Mini Slide Foto Pada Kartu Court Petugas
    const petugasCourtPhotoIndices = {};

    function slideCourtPhotoPetugas(courtId, direction) {
        const photos = PETUGAS_COURTS_PHOTOS[courtId];
        if (!photos || photos.length <= 1) return;

        if (petugasCourtPhotoIndices[courtId] === undefined) {
            petugasCourtPhotoIndices[courtId] = 0;
        }

        if (direction === 'next') {
            petugasCourtPhotoIndices[courtId] = (petugasCourtPhotoIndices[courtId] + 1) % photos.length;
        } else {
            petugasCourtPhotoIndices[courtId] = (petugasCourtPhotoIndices[courtId] - 1 + photos.length) % photos.length;
        }

        const imgEl = document.getElementById('court-img-' + courtId);
        if (imgEl) {
            imgEl.src = photos[petugasCourtPhotoIndices[courtId]];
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
                <button type="button" data-date="${dateStr}" onclick="selectPetugasDate('${dateStr}', this)"
                        class="week-day-btn px-4 sm:px-5 py-2 rounded-2xl text-center transition-all shrink-0 cursor-pointer ${activeClass}">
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
        selectPetugasDate(todayStr);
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
        selectPetugasDate(pickedDateStr);
    }

    function filterCourt(courtId) {
        const url = new URL(window.location.href);
        if (courtId) {
            url.searchParams.set('court_id', courtId);
        } else {
            url.searchParams.delete('court_id');
        }
        window.location.href = url.toString();
    }

    async function selectPetugasDate(dateStr, triggerBtn) {
        if (!dateStr) return;
        currentSelectedDate = dateStr;

        if (abortController) abortController.abort();
        abortController = new AbortController();

        document.querySelectorAll('.week-day-btn').forEach(b => {
            b.classList.remove('border-2', 'border-[#2C99D6]', 'bg-sky-50/70', 'text-[#2C99D6]', 'font-bold', 'shadow-2xs');
            b.classList.add('border', 'border-transparent', 'text-slate-600');
        });

        const targetBtn = triggerBtn || document.querySelector(`.week-day-btn[data-date="${dateStr}"]`);
        if (targetBtn) {
            targetBtn.classList.remove('border-transparent', 'text-slate-600');
            targetBtn.classList.add('border-2', 'border-[#2C99D6]', 'bg-sky-50/70', 'text-[#2C99D6]', 'font-bold', 'shadow-2xs');
        }

        const calPicker = document.getElementById('calendar-picker');
        if (calPicker) calPicker.value = dateStr;

        const offlineTanggalInput = document.getElementById('offline-tanggal');
        if (offlineTanggalInput) offlineTanggalInput.value = dateStr;

        try {
            const url = new URL(window.location.href);
            url.searchParams.set('tanggal', dateStr);
            window.history.pushState({ tanggal: dateStr }, '', url.toString());
        } catch (e) {}

        const container = document.getElementById('courts-container');
        if (container) container.classList.add('opacity-40', 'pointer-events-none');

        try {
            const courtId = document.getElementById('court-select').value;
            let reqUrl = `{{ route('petugas.kalender.slots.json') }}?tanggal=${encodeURIComponent(dateStr)}`;
            if (courtId) reqUrl += `&court_id=${encodeURIComponent(courtId)}`;

            const res = await fetch(reqUrl, {
                signal: abortController.signal,
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
            });

            if (!res.ok) throw new Error('Gagal mengambil jadwal');
            const data = await res.json();

            if (data.success && data.courts) {
                renderPetugasCourts(data.courts, dateStr);
            }
        } catch (err) {
            if (err.name !== 'AbortError') {
                console.error('Error fetch slots:', err);
            }
        } finally {
            if (container) container.classList.remove('opacity-40', 'pointer-events-none');
        }
    }

    function renderPetugasCourts(courts, dateStr) {
        const container = document.getElementById('courts-container');
        if (!container) return;

        if (courts.length === 0) {
            container.innerHTML = `
                <div class="bg-white rounded-3xl border border-slate-200 p-12 text-center">
                    <i class="ri-building-line text-5xl text-slate-300"></i>
                    <h3 class="text-base font-bold text-slate-700 mt-3">Tidak Ada Court di Venue Ini</h3>
                    <p class="text-xs text-slate-400 mt-1">Belum ada data court lapangan yang terdaftar.</p>
                </div>
            `;
            return;
        }

        let html = '';
        courts.forEach(court => {
            if (court.daftar_foto_court && court.daftar_foto_court.length) {
                PETUGAS_COURTS_PHOTOS[court.id] = court.daftar_foto_court;
            }

            const cPhotos = PETUGAS_COURTS_PHOTOS[court.id] || [court.foto_court];
            const hasMultiplePhotos = cPhotos.length > 1;

            const badgeHtml = !court.is_penuh
                ? `<span class="px-5 py-2 rounded-xl bg-[#EB2F33] text-white font-bold text-xs inline-flex items-center gap-2 shadow-sm">
                       <span>${court.ready_count} Slot Ready</span>
                   </span>`
                : `<span class="px-5 py-2 rounded-xl bg-slate-100 text-slate-500 font-bold text-xs inline-flex items-center gap-2">
                       <span>Penuh</span>
                   </span>`;

            let slotsHtml = '';
            court.slots.forEach(slot => {
                if (slot.is_booked) {
                    slotsHtml += `
                        <div onclick="openDetailModal(${slot.booking_id})"
                             class="p-3.5 rounded-2xl border border-sky-200 bg-sky-50/70 hover:bg-sky-100/80 cursor-pointer text-center transition-all shadow-2xs group"
                             title="Klik untuk detail pemesanan (${slot.full_name})">
                            <p class="text-[10px] text-slate-400 font-medium">${slot.duration}</p>
                            <p class="text-xs font-bold text-slate-800 my-0.5">${slot.time_str}</p>
                            <p class="text-xs font-bold text-[#0F5B85] truncate mt-1">
                                ${slot.status_label}
                            </p>
                        </div>
                    `;
                } else if (slot.is_terlewat) {
                    slotsHtml += `
                        <div class="p-3.5 rounded-2xl border border-slate-200/60 bg-slate-50 text-center text-slate-300 cursor-not-allowed select-none"
                             title="Sesi ini telah terlewat">
                            <p class="text-[10px] text-slate-300 font-medium">${slot.duration}</p>
                            <p class="text-xs font-semibold text-slate-400 my-0.5">${slot.time_str}</p>
                            <p class="text-xs font-bold text-slate-400 mt-1">
                                Terlewat
                            </p>
                        </div>
                    `;
                } else {
                    slotsHtml += `
                        <div onclick="openBookingOfflineModal(${court.id}, '${escapeJs(court.nama_court)}', '${slot.jam_mulai}', '${slot.jam_selesai}', ${slot.harga})"
                             class="p-3.5 rounded-2xl border border-slate-200 bg-white hover:border-[#2C99D6] hover:bg-sky-50/30 hover:shadow-2xs cursor-pointer text-center transition-all group"
                             title="Klik untuk booking offline di slot ini">
                            <p class="text-[10px] text-slate-400 font-medium">${slot.duration}</p>
                            <p class="text-xs font-bold text-slate-800 my-0.5">${slot.time_str}</p>
                            <p class="text-xs font-bold text-emerald-600 mt-1 flex items-center justify-center gap-1">
                                <i class="ri-add-line text-xs opacity-0 group-hover:opacity-100 transition-opacity"></i>
                                <span>Ready</span>
                            </p>
                        </div>
                    `;
                }
            });

            html += `
                <div id="court-card-${court.id}" class="bg-white rounded-3xl border border-slate-200/90 p-5 sm:p-6 shadow-2xs space-y-5">
                    <div class="flex flex-col md:flex-row items-start gap-6">
                        <div class="w-full md:w-80 h-44 sm:h-48 rounded-2xl overflow-hidden relative group shrink-0 bg-slate-100 border border-slate-200/80">
                            <img id="court-img-${court.id}" src="${cPhotos[0]}" alt="${court.nama_court}" class="w-full h-full object-cover transition-transform duration-300">
                            ${hasMultiplePhotos ? `
                                <button type="button" onclick="slideCourtPhotoPetugas(${court.id}, 'prev')" class="absolute left-2.5 top-1/2 -translate-y-1/2 w-8 h-8 rounded-full bg-black/50 hover:bg-black/75 text-white flex items-center justify-center transition-all opacity-80 group-hover:opacity-100 cursor-pointer shadow-md">
                                    <i class="ri-arrow-left-s-line font-bold text-base"></i>
                                </button>
                                <button type="button" onclick="slideCourtPhotoPetugas(${court.id}, 'next')" class="absolute right-2.5 top-1/2 -translate-y-1/2 w-8 h-8 rounded-full bg-black/50 hover:bg-black/75 text-white flex items-center justify-center transition-all opacity-80 group-hover:opacity-100 cursor-pointer shadow-md">
                                    <i class="ri-arrow-right-s-line font-bold text-base"></i>
                                </button>
                            ` : ''}
                            <button type="button" onclick="openPetugasLightbox(${court.id})" class="absolute right-2.5 bottom-2.5 px-3 py-1 rounded-full bg-black/60 hover:bg-black/80 text-white text-[11px] font-bold backdrop-blur-xs flex items-center gap-1 transition-all shadow-md cursor-pointer">
                                <i class="ri-image-line text-xs"></i>
                                <span>Lihat semua foto</span>
                            </button>
                        </div>

                        <div class="flex-1 space-y-3 w-full">
                            <div>
                                <h3 class="text-base sm:text-lg font-extrabold text-slate-900 inline-flex items-center gap-1.5">
                                    <span>${court.nama_court}</span>
                                    <i class="ri-arrow-right-s-line text-slate-400"></i>
                                </h3>
                                <p class="text-xs text-slate-500 font-medium mt-0.5">${court.jenis_nama}</p>
                            </div>

                            <div class="flex flex-col gap-1.5 text-xs text-slate-600 font-medium">
                                <div class="flex items-center gap-2">
                                    <i class="ri-ping-pong-line text-slate-400 text-sm w-4"></i>
                                    <span>${court.jenis_nama}</span>
                                </div>
                                <div class="flex items-center gap-2">
                                    <i class="ri-community-line text-slate-400 text-sm w-4"></i>
                                    <span>${court.tipe_area}</span>
                                </div>
                                <div class="flex items-center gap-2">
                                    <i class="ri-layout-grid-line text-slate-400 text-sm w-4"></i>
                                    <span>${court.jenis_lantai}</span>
                                </div>
                            </div>

                            <div class="pt-1">${badgeHtml}</div>
                        </div>
                    </div>

                    <div class="pt-4 border-t border-slate-100">
                        <p class="text-xs font-semibold text-slate-400 mb-3">Klik slot Ready untuk booking offline atau Booked untuk rincian:</p>
                        <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6 gap-3">
                            ${slotsHtml}
                        </div>
                    </div>
                </div>
            `;
        });

        container.innerHTML = html;
    }

    function escapeJs(str) {
        return str.replace(/'/g, "\\'");
    }

    // Modal Booking Offline Controller
    function openBookingOfflineModal(courtId, courtName, jamMulai, jamSelesai, harga) {
        document.getElementById('offline-lapangan-id').value = courtId;
        document.getElementById('offline-jam-mulai').value = jamMulai;
        document.getElementById('offline-jam-selesai').value = jamSelesai;
        document.getElementById('offline-tanggal').value = currentSelectedDate;

        document.getElementById('offline-court-subtitle').innerText = courtName;
        document.getElementById('offline-jadwal-text').innerText = `${jamMulai} - ${jamSelesai} (${currentSelectedDate})`;
        document.getElementById('offline-harga-text').innerText = 'Rp ' + Number(harga).toLocaleString('id-ID');

        document.getElementById('modal-booking-offline').classList.remove('hidden');
    }

    function closeBookingOfflineModal() {
        document.getElementById('modal-booking-offline').classList.add('hidden');
    }

    // Modal Detail Booking Controller
    async function openDetailModal(bookingId) {
        const modal = document.getElementById('modal-booking-detail');
        if (!modal) return;

        try {
            const res = await fetch(`/petugas/booking/${bookingId}/detail`, {
                headers: { 'Accept': 'application/json' }
            });
            if (!res.ok) throw new Error('Gagal mengambil data booking');
            const data = await res.json();
            const b = data.booking;

            document.getElementById('detail-kode-booking').innerText = b.kode_booking + ' • Tiket: ' + b.kode_e_ticket;
            document.getElementById('detail-nama').innerText = b.nama_pemesan;
            document.getElementById('detail-email').innerText = b.email_pemesan;
            document.getElementById('detail-hp').innerText = b.no_hp_pemesan;
            document.getElementById('detail-court').innerText = b.court_nama + ' (' + b.gor_nama + ')';
            document.getElementById('detail-sesi').innerText = b.tanggal + ' • ' + b.jam_sesi;
            document.getElementById('detail-harga').innerText = b.total_harga_formatted + ' (' + b.metode_pembayaran + ')';

            const statusBadge = document.getElementById('detail-status-badge');
            statusBadge.innerText = b.status_booking;
            if (b.status_booking === 'terkonfirmasi') {
                statusBadge.className = 'font-bold uppercase px-2 py-0.5 rounded text-[10px] bg-sky-100 text-[#0F5B85]';
            } else if (b.status_booking === 'selesai') {
                statusBadge.className = 'font-bold uppercase px-2 py-0.5 rounded text-[10px] bg-emerald-100 text-emerald-800';
            } else if (b.status_booking === 'menunggu') {
                statusBadge.className = 'font-bold uppercase px-2 py-0.5 rounded text-[10px] bg-amber-100 text-amber-800';
            } else {
                statusBadge.className = 'font-bold uppercase px-2 py-0.5 rounded text-[10px] bg-red-100 text-[#EB2F33]';
            }

            const actions = document.getElementById('detail-actions-container');
            let actionsHtml = '';

            if (b.status_booking === 'menunggu') {
                actionsHtml += `
                    <form method="POST" action="/petugas/booking/${b.id}/konfirmasi" class="inline">
                        @csrf
                        <button type="submit" class="px-4 py-2 rounded-xl bg-[#0F5B85] text-white font-bold text-xs hover:bg-[#0c4b6e] transition-colors cursor-pointer">
                            Konfirmasi Bayar
                        </button>
                    </form>
                    <form method="POST" action="/petugas/booking/${b.id}/batalkan" class="inline" onsubmit="return confirm('Apakah Anda yakin ingin membatalkan pesanan ini?')">
                        @csrf
                        <button type="submit" class="px-3.5 py-2 rounded-xl bg-red-50 text-[#EB2F33] border border-red-200 font-bold text-xs hover:bg-red-100 transition-colors cursor-pointer">
                            Batalkan
                        </button>
                    </form>
                `;
            } else if (b.status_booking === 'terkonfirmasi') {
                actionsHtml += `
                    <a href="/petugas/booking/${b.id}/cetak-bukti" target="_blank"
                       class="px-3.5 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 font-semibold text-xs transition-colors flex items-center gap-1.5">
                        <i class="ri-printer-line"></i> Cetak Bukti
                    </a>
                    <form method="POST" action="/petugas/booking/${b.id}/selesai" class="inline">
                        @csrf
                        <button type="submit" class="px-4 py-2 rounded-xl bg-emerald-100 text-emerald-800 hover:bg-emerald-200 font-bold text-xs transition-colors cursor-pointer">
                            Tandai Selesai
                        </button>
                    </form>
                    <form method="POST" action="/petugas/booking/${b.id}/batalkan" class="inline" onsubmit="return confirm('Apakah Anda yakin ingin membatalkan booking ini?')">
                        @csrf
                        <button type="submit" class="px-3.5 py-2 rounded-xl bg-red-50 text-[#EB2F33] border border-red-200 font-bold text-xs hover:bg-red-100 transition-colors cursor-pointer">
                            Batalkan
                        </button>
                    </form>
                `;
            } else if (b.status_booking === 'selesai') {
                actionsHtml += `
                    <a href="/petugas/booking/${b.id}/cetak-bukti" target="_blank"
                       class="px-3.5 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 font-semibold text-xs transition-colors flex items-center gap-1.5">
                        <i class="ri-printer-line"></i> Cetak Bukti
                    </a>
                `;
            }

            actionsHtml += `
                <button type="button" onclick="closeDetailModal()" class="px-4 py-2 rounded-xl border border-slate-200 text-xs font-bold text-slate-600 hover:bg-slate-50 transition-colors cursor-pointer">
                    Tutup
                </button>
            `;

            actions.innerHTML = actionsHtml;
            modal.classList.remove('hidden');
        } catch (err) {
            console.error('Error detail booking:', err);
            alert('Tidak dapat memuat detail booking.');
        }
    }

    function closeDetailModal() {
        document.getElementById('modal-booking-detail').classList.add('hidden');
    }

    document.addEventListener('DOMContentLoaded', () => {
        initDateStrip();
    });
</script>
@endpush
@endsection