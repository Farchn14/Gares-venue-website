@extends('layouts.petugas')

@section('title', 'Kalender Petugas — Garés')
@section('page_title', 'Kalender & Jadwal Sesi Venue')
@section('page_subtitle', 'Pantau ketersediaan slot sesi, input booking offline, dan kelola court.')

@section('content')
<div class="space-y-6">

    <!-- Top Bar: Judul Ringkas & Filter Court (Tanpa Dropdown GOR sesuai Instruksi) -->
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

    <!-- Container Daftar Court & Jadwal Sesi -->
    <div id="courts-container" class="space-y-5 transition-opacity duration-200">
        @forelse($courtsData as $court)
            <div id="court-card-{{ $court['id'] }}" class="bg-white rounded-3xl border border-slate-200/90 p-5 sm:p-6 shadow-2xs space-y-4">
                <!-- Court Card Header -->
                <div class="flex items-start justify-between gap-4">
                    <div class="flex items-center gap-3.5">
                        <div class="w-11 h-11 rounded-2xl bg-sky-50 text-[#2C99D6] flex items-center justify-center text-xl shrink-0">
                            <i class="ri-football-line"></i>
                        </div>
                        <div>
                            <h3 class="text-base font-bold text-slate-900">{{ $court['nama_court'] }}</h3>
                            <p class="text-xs text-slate-400 mt-0.5">{{ $court['sport_specs'] }}</p>
                        </div>
                    </div>

                    <!-- Badge Status Ready / Penuh -->
                    <div>
                        @if(!$court['is_penuh'])
                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-100">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                <span>{{ $court['ready_count'] }} Slot Ready</span>
                            </span>
                        @else
                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-slate-100 text-slate-500">
                                <span class="w-1.5 h-1.5 rounded-full bg-slate-400"></span>
                                <span>Penuh</span>
                            </span>
                        @endif
                    </div>
                </div>

                <!-- Grid Sesi Jam (Durasi 60 Menit) -->
                <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6 gap-3 pt-2">
                    @foreach($court['slots'] as $slot)
                        @if($slot['is_booked'])
                            <!-- Slot Booked: Klik untuk Lihat Detail Pemesanan -->
                            <div onclick="openDetailModal({{ $slot['booking_id'] }})"
                                 class="p-3.5 rounded-2xl border border-sky-200 bg-sky-50/70 hover:bg-sky-100/80 cursor-pointer text-center transition-all shadow-2xs group"
                                 title="Klik untuk detail pemesanan ({{ $slot['full_name'] }})">
                                <p class="text-[11px] text-slate-400 font-medium">{{ $slot['duration'] }}</p>
                                <p class="text-xs font-bold text-slate-800 my-0.5">{{ $slot['time_str'] }}</p>
                                <p class="text-xs font-bold text-[#0F5B85] truncate mt-1">
                                    {{ $slot['status_label'] }}
                                </p>
                            </div>
                        @else
                            <!-- Slot Ready: Klik untuk Booking Offline -->
                            <div onclick="openBookingOfflineModal({{ $court['id'] }}, '{{ addslashes($court['nama_court']) }}', '{{ $slot['jam_mulai'] }}', '{{ $slot['jam_selesai'] }}', {{ $slot['harga'] }})"
                                 class="p-3.5 rounded-2xl border border-slate-200 bg-white hover:border-[#2C99D6] hover:bg-sky-50/30 hover:shadow-2xs cursor-pointer text-center transition-all group"
                                 title="Klik untuk booking offline di slot ini">
                                <p class="text-[11px] text-slate-400 font-medium">{{ $slot['duration'] }}</p>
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
<!-- MODAL 1: FORM BOOKING OFFLINE (Klik Slot Ready)           -->
<!-- ========================================================= -->
<div id="modal-booking-offline" class="hidden fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/40 backdrop-blur-xs animate-fade-in">
    <div class="bg-white rounded-3xl p-6 sm:p-8 max-w-lg w-full shadow-2xl border border-slate-200 space-y-6">
        <div class="flex items-center justify-between border-b border-slate-100 pb-4">
            <div>
                <h3 class="text-base font-bold text-slate-900">Booking Offline Lapangan</h3>
                <p class="text-xs text-slate-400 mt-0.5" id="offline-court-subtitle">Pemesanan langsung di venue</p>
            </div>
            <button type="button" onclick="closeBookingOfflineModal()" class="text-slate-400 hover:text-slate-700 p-1 cursor-pointer">
                <i class="ri-close-line text-xl"></i>
            </button>
        </div>

        <!-- Info Sesi & Tarif -->
        <div class="p-4 rounded-2xl bg-sky-50 border border-sky-100 flex items-center justify-between text-xs">
            <div>
                <p class="text-slate-500 font-medium">Jadwal Sesi</p>
                <p class="font-bold text-slate-800" id="offline-jadwal-text">-</p>
            </div>
            <div class="text-right">
                <p class="text-slate-500 font-medium">Estimasi Tarif</p>
                <p class="font-extrabold text-[#2C99D6] text-sm" id="offline-harga-text">Rp 0</p>
            </div>
        </div>

        <form id="form-booking-offline" method="POST" action="{{ route('petugas.booking.offline') }}" class="space-y-4">
            @csrf
            <input type="hidden" name="lapangan_id" id="offline-lapangan-id">
            <input type="hidden" name="tanggal" id="offline-tanggal" value="{{ $selectedDate }}">
            <input type="hidden" name="jam_mulai" id="offline-jam-mulai">
            <input type="hidden" name="jam_selesai" id="offline-jam-selesai">

            <!-- Nama Penyewa (Wajib) -->
            <div>
                <label for="offline-nama" class="block text-xs font-bold text-slate-700 mb-1.5">Nama Penyewa <span class="text-red-500">*</span></label>
                <input type="text" id="offline-nama" name="nama_pemesan" required placeholder="Contoh: Andi Pratama"
                       class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs sm:text-sm text-slate-800 focus:outline-none focus:border-[#2C99D6] focus:ring-2 focus:ring-sky-100 transition-all">
            </div>

            <!-- Email Penyewa (Wajib untuk link ulasan & e-ticket) -->
            <div>
                <label for="offline-email" class="block text-xs font-bold text-slate-700 mb-1">
                    Email Penyewa <span class="text-red-500">*</span>
                </label>
                <input type="email" id="offline-email" name="email_pemesan" required placeholder="nama@email.com"
                       class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs sm:text-sm text-slate-800 focus:outline-none focus:border-[#2C99D6] focus:ring-2 focus:ring-sky-100 transition-all">
                <p class="text-[11px] text-slate-400 mt-1">Wajib diisi untuk pengiriman link formulir ulasan setelah sesi selesai.</p>
            </div>

            <!-- No Telepon / WA (Opsional) -->
            <div>
                <label for="offline-hp" class="block text-xs font-bold text-slate-700 mb-1.5">No. Telepon / WhatsApp <span class="text-slate-400 font-normal">(Opsional)</span></label>
                <input type="tel" id="offline-hp" name="no_hp_pemesan" placeholder="081234567890"
                       class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs sm:text-sm text-slate-800 focus:outline-none focus:border-[#2C99D6] focus:ring-2 focus:ring-sky-100 transition-all">
            </div>

            <!-- Tombol Aksi -->
            <div class="flex items-center justify-end gap-3 pt-3 border-t border-slate-100">
                <button type="button" onclick="closeBookingOfflineModal()"
                        class="px-4 py-2.5 rounded-xl border border-slate-200 text-xs font-bold text-slate-600 hover:bg-slate-50 transition-colors cursor-pointer">
                    Batal
                </button>
                <button type="submit"
                        class="px-5 py-2.5 rounded-xl bg-[#0F5B85] hover:bg-[#0c4b6e] text-white font-bold text-xs tracking-wide shadow-xs transition-all flex items-center gap-1.5 cursor-pointer">
                    <i class="ri-check-line text-sm"></i>
                    <span>Simpan Booking Offline</span>
                </button>
            </div>
        </form>
    </div>
</div>

<!-- ========================================================= -->
<!-- MODAL 2: DETAIL PEMESANAN (Klik Slot Booked)              -->
<!-- ========================================================= -->
<div id="modal-booking-detail" class="hidden fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/40 backdrop-blur-xs animate-fade-in">
    <div class="bg-white rounded-3xl p-6 sm:p-8 max-w-lg w-full shadow-2xl border border-slate-200 space-y-5">
        <div class="flex items-center justify-between border-b border-slate-100 pb-3">
            <div>
                <h3 class="text-base font-bold text-slate-900">Detail Pemesanan</h3>
                <p class="text-xs text-slate-400 font-mono mt-0.5" id="detail-kode-booking">-</p>
            </div>
            <button type="button" onclick="closeDetailModal()" class="text-slate-400 hover:text-slate-700 p-1 cursor-pointer">
                <i class="ri-close-line text-xl"></i>
            </button>
        </div>

        <div class="space-y-3 text-xs">
            <!-- Renter Info -->
            <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-100 space-y-1.5">
                <div class="flex items-center justify-between">
                    <span class="text-slate-400 font-medium">Penyewa:</span>
                    <span class="font-bold text-slate-900 text-sm" id="detail-nama">-</span>
                </div>
                <div class="flex items-center justify-between text-slate-600">
                    <span class="text-slate-400">Email:</span>
                    <span id="detail-email">-</span>
                </div>
                <div class="flex items-center justify-between text-slate-600">
                    <span class="text-slate-400">No. HP:</span>
                    <span id="detail-hp">-</span>
                </div>
            </div>

            <!-- Court & Schedule Info -->
            <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-100 space-y-1.5">
                <div class="flex items-center justify-between">
                    <span class="text-slate-400 font-medium">Lapangan:</span>
                    <span class="font-bold text-slate-800" id="detail-court">-</span>
                </div>
                <div class="flex items-center justify-between">
                    <span class="text-slate-400 font-medium">Jadwal Sesi:</span>
                    <span class="font-bold text-[#0F5B85]" id="detail-sesi">-</span>
                </div>
                <div class="flex items-center justify-between">
                    <span class="text-slate-400 font-medium">Total Tarif:</span>
                    <span class="font-extrabold text-slate-900 text-sm" id="detail-harga">-</span>
                </div>
                <div class="flex items-center justify-between pt-1 border-t border-slate-200/60">
                    <span class="text-slate-400 font-medium">Status Booking:</span>
                    <span id="detail-status-badge" class="font-bold uppercase px-2 py-0.5 rounded text-[10px]">-</span>
                </div>
            </div>
        </div>

        <!-- Tombol Aksi Kontekstual -->
        <div id="detail-actions-container" class="flex flex-wrap items-center justify-end gap-2 pt-3 border-t border-slate-100">
            <!-- Diisi dinamis via JS -->
        </div>
    </div>
</div>

@push('scripts')
<script>
    // -------------------------------------------------------------
    // Komponen Pilih Tanggal Bersama (Hari ini & Head Arrows)
    // -------------------------------------------------------------
    const todayObj = new Date();
    todayObj.setHours(0, 0, 0, 0);

    let windowStartDate = new Date(todayObj);
    let currentSelectedDate = '{{ $selectedDate }}';
    let currentOffsetWeeks = 0; // 0 = periode hari ini
    let abortController = null;

    const DAY_NAMES_ID = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
    const MONTH_NAMES_SHORT = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

    function formatYMD(d) {
        const year = d.getFullYear();
        const month = String(d.getMonth() + 1).padStart(2, '0');
        const day = String(d.getDate()).padStart(2, '0');
        return `${year}-${month}-${day}`;
    }

    // Inisialisasi awal deretan tanggal
    function initDateStrip() {
        if (currentSelectedDate) {
            const selDateObj = new Date(currentSelectedDate + 'T00:00:00');
            const diffDays = Math.floor((selDateObj - todayObj) / 86400000);
            if (diffDays > 6) {
                currentOffsetWeeks = Math.floor(diffDays / 7);
                windowStartDate = new Date(todayObj);
                windowStartDate.setDate(windowStartDate.getDate() + (currentOffsetWeeks * 7));
            } else if (diffDays < 0) {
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

    // Tombol "Hari ini": otomatis pilih tanggal hari ini & geser window agar tampil
    function clickHariIni() {
        const todayStr = formatYMD(todayObj);
        currentSelectedDate = todayStr;
        currentOffsetWeeks = 0;
        windowStartDate = new Date(todayObj);

        renderDateStripWindow();
        selectPetugasDate(todayStr);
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
        selectPetugasDate(pickedDateStr);
    }

    // Filter Court
    function filterCourt(courtId) {
        const url = new URL(window.location.href);
        if (courtId) {
            url.searchParams.set('court_id', courtId);
        } else {
            url.searchParams.delete('court_id');
        }
        window.location.href = url.toString();
    }

    // -------------------------------------------------------------
    // Pemilihan Tanggal Asinkron (Real-Time Tanpa Reload Penuh)
    // -------------------------------------------------------------
    async function selectPetugasDate(dateStr, triggerBtn) {
        if (!dateStr) return;
        currentSelectedDate = dateStr;

        if (abortController) abortController.abort();
        abortController = new AbortController();

        // Update active class pada tombol date strip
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

        // Update URL tanpa reload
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
            const badgeHtml = !court.is_penuh
                ? `<span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-100">
                       <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                       <span>${court.ready_count} Slot Ready</span>
                   </span>`
                : `<span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-slate-100 text-slate-500">
                       <span class="w-1.5 h-1.5 rounded-full bg-slate-400"></span>
                       <span>Penuh</span>
                   </span>`;

            let slotsHtml = '';
            court.slots.forEach(slot => {
                if (slot.is_booked) {
                    slotsHtml += `
                        <div onclick="openDetailModal(${slot.booking_id})"
                             class="p-3.5 rounded-2xl border border-sky-200 bg-sky-50/70 hover:bg-sky-100/80 cursor-pointer text-center transition-all shadow-2xs group"
                             title="Klik untuk detail pemesanan (${slot.full_name})">
                            <p class="text-[11px] text-slate-400 font-medium">${slot.duration}</p>
                            <p class="text-xs font-bold text-slate-800 my-0.5">${slot.time_str}</p>
                            <p class="text-xs font-bold text-[#0F5B85] truncate mt-1">
                                ${slot.status_label}
                            </p>
                        </div>
                    `;
                } else {
                    slotsHtml += `
                        <div onclick="openBookingOfflineModal(${court.id}, '${escapeJs(court.nama_court)}', '${slot.jam_mulai}', '${slot.jam_selesai}', ${slot.harga})"
                             class="p-3.5 rounded-2xl border border-slate-200 bg-white hover:border-[#2C99D6] hover:bg-sky-50/30 hover:shadow-2xs cursor-pointer text-center transition-all group"
                             title="Klik untuk booking offline di slot ini">
                            <p class="text-[11px] text-slate-400 font-medium">${slot.duration}</p>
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
                <div id="court-card-${court.id}" class="bg-white rounded-3xl border border-slate-200/90 p-5 sm:p-6 shadow-2xs space-y-4">
                    <div class="flex items-start justify-between gap-4">
                        <div class="flex items-center gap-3.5">
                            <div class="w-11 h-11 rounded-2xl bg-sky-50 text-[#2C99D6] flex items-center justify-center text-xl shrink-0">
                                <i class="ri-football-line"></i>
                            </div>
                            <div>
                                <h3 class="text-base font-bold text-slate-900">${court.nama_court}</h3>
                                <p class="text-xs text-slate-400 mt-0.5">${court.sport_specs}</p>
                            </div>
                        </div>
                        <div>${badgeHtml}</div>
                    </div>
                    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6 gap-3 pt-2">
                        ${slotsHtml}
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

    // Inisialisasi strip saat halaman dimuat
    document.addEventListener('DOMContentLoaded', () => {
        initDateStrip();
    });
</script>
@endpush
@endsection
