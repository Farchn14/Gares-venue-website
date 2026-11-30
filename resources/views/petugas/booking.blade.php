@extends('layouts.petugas')

@section('title', 'Daftar Booking — Petugas Garés')
@section('page_title', 'Daftar Booking Venue')
@section('page_subtitle', 'Kelola data pemesanan, verifikasi pembayaran, dan pantau status penyewaan.')

@section('content')
<div class="space-y-6">

    <!-- Top Filter Bar: Kontrol Horizontal Rata Kiri yang Rapi (Sesuai image_a0c31f.png) -->
    <div class="bg-white rounded-2xl border border-slate-200/90 p-4 shadow-2xs">
        <form method="GET" action="{{ route('petugas.booking') }}" id="filter-booking-form" class="flex flex-wrap items-center gap-3">
            <!-- 1. Input Pencarian Multi-Kriteria (Nama Penyewa, Court, ID/Kode Booking, Kode Tiket) -->
            <div class="relative flex-1 min-w-[240px] sm:max-w-xs">
                <input type="text" name="cari" value="{{ request('cari') }}" placeholder="Cari penyewa, court, atau kode..."
                       class="w-full pl-9 pr-8 py-2.5 rounded-xl border border-slate-200 bg-white text-xs font-medium text-slate-800 placeholder-slate-400 focus:outline-none focus:border-[#2C99D6] focus:ring-2 focus:ring-sky-100 shadow-2xs transition-all">
                <i class="ri-search-line absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-sm"></i>
                @if(request('cari'))
                    <a href="{{ route('petugas.booking', array_merge(request()->except('cari'), ['page' => 1])) }}" class="absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600" title="Hapus pencarian">
                        <i class="ri-close-circle-fill text-sm"></i>
                    </a>
                @endif
            </div>

            <!-- 2. Filter Tanggal Kalender (dilengkapi tombol reset tanggal) -->
            <div class="flex items-center gap-1.5">
                <div class="relative">
                    <input type="date" name="tanggal" value="{{ $tanggalFilter }}" onchange="document.getElementById('filter-booking-form').submit()"
                           class="pl-9 pr-4 py-2.5 rounded-xl border border-slate-200 bg-white text-xs font-semibold text-slate-700 focus:outline-none focus:border-[#2C99D6] focus:ring-2 focus:ring-sky-100 shadow-2xs cursor-pointer">
                    <i class="ri-calendar-line absolute left-3 top-1/2 -translate-y-1/2 text-[#2C99D6] text-sm pointer-events-none"></i>
                </div>
                @if($tanggalFilter)
                    <a href="{{ route('petugas.booking', array_merge(request()->except('tanggal'), ['page' => 1])) }}"
                       title="Reset Filter Tanggal"
                       class="px-2.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 hover:bg-slate-100 text-slate-500 hover:text-slate-800 text-xs font-bold transition-colors flex items-center gap-1 shadow-2xs">
                        <i class="ri-close-line text-sm text-[#EB2F33]"></i>
                        <span class="hidden sm:inline">Reset Tanggal</span>
                    </a>
                @endif
            </div>

            <!-- 3. Dropdown Filter Status (5 Kategori Sesuai Wireframe & Instruksi) -->
            <div class="relative">
                <select name="status" onchange="document.getElementById('filter-booking-form').submit()"
                        class="pl-4 pr-9 py-2.5 rounded-xl border border-slate-200 bg-white text-xs font-bold text-slate-700 focus:outline-none focus:border-[#2C99D6] focus:ring-2 focus:ring-sky-100 appearance-none cursor-pointer shadow-2xs">
                    <option value="semua" {{ $statusFilter === 'semua' ? 'selected' : '' }}>Semua Status</option>
                    <option value="pending" {{ $statusFilter === 'pending' ? 'selected' : '' }}>Pending</option>
                    <option value="terkonfirmasi" {{ $statusFilter === 'terkonfirmasi' ? 'selected' : '' }}>Terkonfirmasi</option>
                    <option value="reject" {{ $statusFilter === 'reject' ? 'selected' : '' }}>Reject</option>
                    <option value="selesai" {{ $statusFilter === 'selesai' ? 'selected' : '' }}>Selesai</option>
                </select>
                <i class="ri-arrow-down-s-line absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 text-sm pointer-events-none"></i>
            </div>

            <!-- Tombol Submit Pencarian -->
            <button type="submit" class="px-4 py-2.5 rounded-xl bg-[#2C99D6] hover:bg-[#2380b5] text-white text-xs font-bold transition-colors shadow-2xs cursor-pointer">
                Cari
            </button>

            <!-- Reset Semua Filter jika aktif -->
            @if(request()->hasAny(['cari', 'tanggal']) || (request('status') && request('status') !== 'semua'))
                <a href="{{ route('petugas.booking') }}" class="text-xs font-semibold text-slate-500 hover:text-[#EB2F33] transition-colors ml-auto flex items-center gap-1">
                    <i class="ri-refresh-line"></i>
                    <span>Reset Semua</span>
                </a>
            @endif
        </form>
    </div>

    <!-- Table Container Bersih (Sesuai Wireframe Garés — Daftar Booking.png) -->
    <div class="space-y-3">
        <!-- Header Kolom -->
        <div class="hidden md:grid grid-cols-12 gap-4 px-6 py-3 text-xs font-bold text-slate-400 uppercase tracking-wider">
            <div class="col-span-4">Lapangan</div>
            <div class="col-span-3">Detail</div>
            <div class="col-span-2">Status</div>
            <div class="col-span-3 text-right">Aksi</div>
        </div>

        <!-- List Baris Booking -->
        @forelse($bookings as $item)
            @php
                $courtName = $item->lapangan->nama_court ?? 'Court Lapangan';
                $hariTanggal = $item->tanggal ? \Carbon\Carbon::parse($item->tanggal)->locale('id')->isoFormat('ddd, D MMM') : '-';
                $jamSesi = substr($item->jam_mulai, 0, 5) . ' – ' . substr($item->jam_selesai, 0, 5);

                // Label & Badge Status
                $isPending = in_array($item->status_booking, [\App\Models\Booking::STATUS_MENUNGGU]) || $item->status_bayar === \App\Models\Booking::STATUS_BAYAR_BELUM;
                $isTerkonfirmasi = $item->status_booking === \App\Models\Booking::STATUS_TERKONFIRMASI;
                $isReject = in_array($item->status_booking, [\App\Models\Booking::STATUS_DIBATALKAN, \App\Models\Booking::STATUS_HANGUS]) || $item->status_bayar === \App\Models\Booking::STATUS_BAYAR_REFUND;
                $isSelesai = $item->status_booking === \App\Models\Booking::STATUS_SELESAI;
            @endphp

            <div onclick="handleRowClick(event, {{ $item->id }})"
                 class="booking-row bg-white rounded-3xl border border-slate-200/90 p-4 sm:p-5 shadow-2xs hover:border-slate-300 transition-all cursor-pointer flex flex-col md:grid md:grid-cols-12 gap-4 items-start md:items-center justify-between">

                <!-- Kolom 1: Lapangan (Icon + Nama Court + Kode Booking) -->
                <div class="col-span-4 flex items-center gap-3.5">
                    <div class="w-11 h-11 rounded-2xl bg-sky-50 text-[#2C99D6] flex items-center justify-center text-xl shrink-0">
                        <i class="ri-football-line"></i>
                    </div>
                    <div>
                        <h3 class="text-sm font-bold text-slate-900">{{ $courtName }}</h3>
                        <p class="font-mono text-xs font-semibold text-[#0F5B85] mt-0.5">{{ $item->kode_booking }}</p>
                    </div>
                </div>

                <!-- Kolom 2: Detail (Nama Penyewa + Tanggal & Jam) -->
                <div class="col-span-3">
                    <h4 class="text-sm font-bold text-slate-800">{{ $item->nama_pemesan }}</h4>
                    <p class="text-xs text-slate-500 mt-0.5">{{ $hariTanggal }} • {{ $jamSesi }}</p>
                </div>

                <!-- Kolom 3: Status Badge -->
                <div class="col-span-2">
                    @if($item->status_booking === \App\Models\Booking::STATUS_MENUNGGU)
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-amber-50 text-amber-700 border border-amber-100">
                            <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                            <span>Pending</span>
                        </span>
                    @elseif($isTerkonfirmasi)
                        @if($item->scanned_at)
                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                <span>Terkonfirmasi · Sudah Check-in</span>
                            </span>
                        @else
                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-sky-50 text-[#0F5B85] border border-sky-100">
                                <span class="w-1.5 h-1.5 rounded-full bg-[#2C99D6]"></span>
                                <span>Terkonfirmasi</span>
                            </span>
                        @endif
                    @elseif($isReject)
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-red-50 text-[#EB2F33] border border-red-100">
                            <span class="w-1.5 h-1.5 rounded-full bg-[#EB2F33]"></span>
                            <span>Dibatalkan</span>
                        </span>
                    @elseif($isSelesai)
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-100">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                            <span>Selesai</span>
                        </span>
                    @else
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-slate-100 text-slate-600">
                            <span>{{ $item->status_booking }}</span>
                        </span>
                    @endif
                </div>

                <!-- Kolom 4: Aksi Cepat (Sesuai Wireframe) -->
                <div class="col-span-3 flex items-center justify-start md:justify-end gap-2 w-full md:w-auto" onclick="event.stopPropagation()">
                    @if($isPending)
                        <!-- Konfirmasi Bayar & Batalkan -->
                        <form method="POST" action="{{ route('petugas.booking.konfirmasi', $item) }}" class="inline">
                            @csrf
                            <button type="submit" class="px-4 py-2 rounded-xl bg-[#0F5B85] hover:bg-[#0c4b6e] text-white font-bold text-xs tracking-wide shadow-2xs transition-all">
                                Konfirmasi Bayar
                            </button>
                        </form>
                        <form method="POST" action="{{ route('petugas.booking.batalkan', $item) }}" class="inline" onsubmit="return confirm('Batalkan pesanan ini?')">
                            @csrf
                            <button type="submit" class="px-3.5 py-2 rounded-xl bg-red-50 hover:bg-red-100 text-[#EB2F33] border border-red-100 font-semibold text-xs transition-colors">
                                Batalkan
                            </button>
                        </form>
                    @elseif($isTerkonfirmasi)
                        <!-- E-Ticket PDF, Unduh Barcode, Tandai Selesai, & Batalkan -->
                        <a href="{{ route('petugas.booking.cetak_bukti', $item) }}" target="_blank"
                           class="px-3 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 font-semibold text-xs transition-colors flex items-center gap-1.5"
                           title="Unduh E-Ticket format PDF">
                            <i class="ri-file-pdf-2-line text-red-500"></i>
                            <span>E-Ticket PDF</span>
                        </a>
                        <a href="{{ route('petugas.booking.barcode.download', $item) }}"
                           class="px-3 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 font-semibold text-xs transition-colors flex items-center gap-1.5"
                           title="Unduh Berkas Barcode (SVG)">
                            <i class="ri-barcode-line text-[#2C99D6]"></i>
                            <span>Unduh Barcode</span>
                        </a>
                        <form method="POST" action="{{ route('petugas.booking.selesai', $item) }}" class="inline">
                            @csrf
                            <button type="submit" class="px-3.5 py-2 rounded-xl bg-emerald-100 hover:bg-emerald-200 text-emerald-800 font-bold text-xs transition-colors">
                                Tandai Selesai
                            </button>
                        </form>
                        <form method="POST" action="{{ route('petugas.booking.batalkan', $item) }}" class="inline" onsubmit="return confirm('Batalkan pesanan ini?')">
                            @csrf
                            <button type="submit" class="px-3 py-2 rounded-xl bg-red-50 hover:bg-red-100 text-[#EB2F33] border border-red-100 font-semibold text-xs transition-colors">
                                Batalkan
                            </button>
                        </form>
                    @elseif($isSelesai)
                        <!-- Selesai: E-Ticket PDF & Unduh Barcode -->
                        <a href="{{ route('petugas.booking.cetak_bukti', $item) }}" target="_blank"
                           class="px-3.5 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 font-semibold text-xs transition-colors flex items-center gap-1.5">
                            <i class="ri-file-pdf-2-line text-red-500"></i>
                            <span>E-Ticket PDF</span>
                        </a>
                        <a href="{{ route('petugas.booking.barcode.download', $item) }}"
                           class="px-3.5 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 font-semibold text-xs transition-colors flex items-center gap-1.5"
                           title="Unduh Berkas Barcode (SVG)">
                            <i class="ri-barcode-line text-[#2C99D6]"></i>
                            <span>Unduh Barcode</span>
                        </a>
                    @else
                        <a href="{{ route('petugas.booking.cetak_bukti', $item) }}" target="_blank"
                           class="px-3 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 font-semibold text-xs transition-colors flex items-center gap-1.5">
                            <i class="ri-file-pdf-2-line text-red-500"></i>
                            <span>E-Ticket PDF</span>
                        </a>
                    @endif
                </div>

            </div>
        @empty
            <div class="bg-white rounded-3xl border border-slate-200 p-12 text-center">
                <i class="ri-file-search-line text-4xl text-slate-300"></i>
                <h3 class="text-base font-bold text-slate-700 mt-2">Tidak Ada Data Booking</h3>
                <p class="text-xs text-slate-400 mt-1">Coba sesuaikan kata kunci pencarian atau filter status di atas.</p>
                <a href="{{ route('petugas.booking') }}" class="inline-block mt-4 px-4 py-2 rounded-xl bg-sky-50 text-[#2C99D6] font-bold text-xs hover:bg-[#2C99D6] hover:text-white transition-colors">
                    Reset Filter
                </a>
            </div>
        @endforelse
    </div>

    <!-- Paginasi -->
    <div class="pt-4 flex justify-center">
        {{ $bookings->links() }}
    </div>

</div>

<!-- ========================================================= -->
<!-- MODAL DETAIL PEMESANAN (Saat Baris Diklik)                -->
<!-- ========================================================= -->
<div id="modal-booking-detail" class="hidden fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/40 backdrop-blur-xs animate-fade-in">
    <div class="bg-white rounded-3xl p-6 sm:p-8 max-w-lg w-full shadow-2xl border border-slate-200 space-y-5">
        <div class="flex items-center justify-between border-b border-slate-100 pb-3">
            <div>
                <h3 class="text-base font-bold text-slate-900">Detail Pemesanan</h3>
                <p class="text-xs text-slate-400 font-mono mt-0.5" id="detail-kode-booking">-</p>
            </div>
            <button type="button" onclick="closeDetailModal()" class="text-slate-400 hover:text-slate-700 p-1">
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
            <!-- Diisi via JS -->
        </div>
    </div>
</div>

@push('scripts')
<script>
    function handleRowClick(event, bookingId) {
        // Jangan buka modal jika mengklik langsung tombol aksi atau form
        if (event.target.closest('button') || event.target.closest('a') || event.target.closest('form')) {
            return;
        }
        openDetailModal(bookingId);
    }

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
            if (b.status_booking === 'terkonfirmasi') {
                if (b.scanned_at) {
                    statusBadge.innerText = 'TERKONFIRMASI (SUDAH CHECK-IN)';
                    statusBadge.className = 'font-bold uppercase px-2 py-0.5 rounded text-[10px] bg-emerald-100 text-emerald-800 border border-emerald-200';
                } else {
                    statusBadge.innerText = 'TERKONFIRMASI';
                    statusBadge.className = 'font-bold uppercase px-2 py-0.5 rounded text-[10px] bg-sky-100 text-[#0F5B85]';
                }
            } else if (b.status_booking === 'selesai') {
                statusBadge.innerText = 'SELESAI';
                statusBadge.className = 'font-bold uppercase px-2 py-0.5 rounded text-[10px] bg-emerald-100 text-emerald-800';
            } else if (b.status_booking === 'menunggu') {
                statusBadge.innerText = 'PENDING';
                statusBadge.className = 'font-bold uppercase px-2 py-0.5 rounded text-[10px] bg-amber-100 text-amber-800';
            } else {
                statusBadge.innerText = b.status_booking;
                statusBadge.className = 'font-bold uppercase px-2 py-0.5 rounded text-[10px] bg-red-100 text-[#EB2F33]';
            }

            const actions = document.getElementById('detail-actions-container');
            let actionsHtml = '';

            if (b.status_booking === 'menunggu') {
                actionsHtml += `
                    <form method="POST" action="/petugas/booking/${b.id}/konfirmasi" class="inline">
                        @csrf
                        <button type="submit" class="px-4 py-2 rounded-xl bg-[#0F5B85] text-white font-bold text-xs hover:bg-[#0c4b6e] transition-colors">
                            Konfirmasi Bayar
                        </button>
                    </form>
                    <form method="POST" action="/petugas/booking/${b.id}/batalkan" class="inline" onsubmit="return confirm('Apakah Anda yakin ingin membatalkan pesanan ini?')">
                        @csrf
                        <button type="submit" class="px-3.5 py-2 rounded-xl bg-red-50 text-[#EB2F33] border border-red-200 font-bold text-xs hover:bg-red-100 transition-colors">
                            Batalkan
                        </button>
                    </form>
                `;
            } else if (b.status_booking === 'terkonfirmasi') {
                actionsHtml += `
                    <a href="/petugas/booking/${b.id}/cetak-bukti" target="_blank"
                       class="px-3.5 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 font-semibold text-xs transition-colors flex items-center gap-1.5"
                       title="Unduh E-Ticket format PDF">
                        <i class="ri-file-pdf-2-line text-red-500"></i> E-Ticket PDF
                    </a>
                    <a href="/petugas/booking/${b.id}/barcode"
                       class="px-3.5 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 font-semibold text-xs transition-colors flex items-center gap-1.5"
                       title="Unduh Barcode (SVG)">
                        <i class="ri-barcode-line text-[#2C99D6]"></i> Unduh Barcode
                    </a>
                    <form method="POST" action="/petugas/booking/${b.id}/selesai" class="inline">
                        <input type="hidden" name="_token" value="${document.querySelector('meta[name="csrf-token"]')?.getAttribute('content')}">
                        <button type="submit" class="px-4 py-2 rounded-xl bg-emerald-100 text-emerald-800 hover:bg-emerald-200 font-bold text-xs transition-colors">
                            Tandai Selesai
                        </button>
                    </form>
                    <form method="POST" action="/petugas/booking/${b.id}/batalkan" class="inline" onsubmit="return confirm('Apakah Anda yakin ingin membatalkan booking ini?')">
                        <input type="hidden" name="_token" value="${document.querySelector('meta[name="csrf-token"]')?.getAttribute('content')}">
                        <button type="submit" class="px-3.5 py-2 rounded-xl bg-red-50 text-[#EB2F33] border border-red-200 font-bold text-xs hover:bg-red-100 transition-colors">
                            Batalkan
                        </button>
                    </form>
                `;
            } else if (b.status_booking === 'selesai') {
                actionsHtml += `
                    <a href="/petugas/booking/${b.id}/cetak-bukti" target="_blank"
                       class="px-3.5 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 font-semibold text-xs transition-colors flex items-center gap-1.5"
                       title="Unduh E-Ticket format PDF">
                        <i class="ri-file-pdf-2-line text-red-500"></i> E-Ticket PDF
                    </a>
                    <a href="/petugas/booking/${b.id}/barcode"
                       class="px-3.5 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 font-semibold text-xs transition-colors flex items-center gap-1.5"
                       title="Unduh Barcode (SVG)">
                        <i class="ri-barcode-line text-[#2C99D6]"></i> Unduh Barcode
                    </a>
                `;
            }

            actionsHtml += `
                <button type="button" onclick="closeDetailModal()" class="px-4 py-2 rounded-xl border border-slate-200 text-xs font-bold text-slate-600 hover:bg-slate-50 transition-colors">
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
</script>
@endpush
@endsection
