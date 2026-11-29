@extends('layouts.penyewa')

@section('title', 'Pembayaran Reservasi — Garés')

@section('content')
@php
    $firstBooking = $bookings->first();
    $venue = $firstBooking?->lapangan;
    $user = Auth::user();
    $venueThumb = $venue?->foto_thumbnail ?: ($venue?->foto_court ?: 'https://images.unsplash.com/photo-1546519638-68e109498ffc?w=400&auto=format&fit=crop&q=80');
@endphp

<div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-8">

    <!-- Header Halaman Checkout / Proses Pembayaran -->
    <div class="mb-6 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <h1 class="text-xl sm:text-2xl font-black text-slate-900 tracking-tight">Proses Pembayaran</h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-0.5">Selesaikan transaksi booking Anda dengan aman dan terverifikasi.</p>
        </div>
        @if($isSimulation)
            <div class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full text-xs font-bold bg-sky-50 text-[#0F5B85] border border-sky-200 shadow-2xs self-start sm:self-auto">
                <i class="ri-shield-flash-line text-[#2C99D6]"></i>
                <span>Simulasikan Pembayaran Berhasil</span>
            </div>
        @endif
    </div>

    <!-- Form Utama Pembayaran Menuju Konfirmasi -->
    <form id="payment-form" method="POST" action="{{ route('pembayaran.konfirmasi') }}">
        @csrf
        <input type="hidden" name="booking_ids" id="booking-ids-input" value="{{ $bookingIdsStr }}">
        <input type="hidden" name="metode_pembayaran" id="input-metode-pembayaran" value="QRIS">
        <input type="hidden" name="injury_protection" id="input-injury-protection" value="1">

        <!-- Grid 2 Kolom Sesuai Desain image_c92d7b.png -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">

            <!-- ========================================================= -->
            <!-- KOLOM KIRI (7 Kolom): DATA PENYEWA, VENUE, JADWAL BOOKING -->
            <!-- ========================================================= -->
            <div class="lg:col-span-7 space-y-6">

                <!-- Card 1: Data Penyewa -->
                <div class="bg-white rounded-3xl p-6 border border-slate-200/90 shadow-2xs space-y-4">
                    <div class="flex items-center gap-2 border-b border-slate-100 pb-3">
                        <i class="ri-play-fill text-[#EB2F33] text-xs"></i>
                        <h2 class="text-sm font-bold text-slate-900 tracking-tight">Data Penyewa</h2>
                    </div>

                    <div class="space-y-4">
                        <div>
                            <label class="block text-xs font-semibold text-slate-500 mb-1.5">Nama Lengkap <span class="text-[#EB2F33]">*</span></label>
                            <input type="text" name="nama_lengkap" value="{{ $user?->nama ?: 'Penyewa Garés' }}" required
                                   class="w-full px-4 py-2.5 rounded-xl border border-slate-200 bg-slate-50/50 text-xs sm:text-sm font-semibold text-slate-800 focus:outline-none focus:border-[#2C99D6] focus:ring-2 focus:ring-sky-100 transition-all">
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-semibold text-slate-500 mb-1.5">Nomor Ponsel <span class="text-[#EB2F33]">*</span></label>
                                <input type="text" name="nomor_ponsel" value="{{ $user?->telepon ?: ($user?->nomor_hp ?: '62895414697722') }}" required
                                       class="w-full px-4 py-2.5 rounded-xl border border-slate-200 bg-slate-50/50 text-xs sm:text-sm font-semibold text-slate-800 focus:outline-none focus:border-[#2C99D6] focus:ring-2 focus:ring-sky-100 transition-all">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-500 mb-1.5">Email <span class="text-[#EB2F33]">*</span></label>
                                <input type="email" name="email" value="{{ $user?->email ?: 'penyewa@example.com' }}" required
                                       class="w-full px-4 py-2.5 rounded-xl border border-slate-200 bg-slate-50/50 text-xs sm:text-sm font-semibold text-slate-800 focus:outline-none focus:border-[#2C99D6] focus:ring-2 focus:ring-sky-100 transition-all">
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Card 2: Informasi Venue -->
                <div class="bg-white rounded-3xl p-6 border border-slate-200/90 shadow-2xs space-y-4">
                    <div class="flex items-center gap-2 border-b border-slate-100 pb-3">
                        <i class="ri-play-fill text-[#EB2F33] text-xs"></i>
                        <h2 class="text-sm font-bold text-slate-900 tracking-tight">Informasi Venue</h2>
                    </div>

                    <div class="flex items-start gap-4">
                        <div class="w-16 h-16 sm:w-20 sm:h-20 rounded-2xl bg-slate-100 overflow-hidden shrink-0 border border-slate-200/80 shadow-2xs">
                            <img src="{{ $venueThumb }}" alt="{{ $venue?->nama_gor }}" class="w-full h-full object-cover">
                        </div>
                        <div class="space-y-1">
                            <h3 class="text-sm sm:text-base font-bold text-slate-900 flex items-center gap-1.5">
                                <i class="ri-star-line text-[#2C99D6] text-sm"></i>
                                <span>{{ $venue?->nama_gor ?: 'GOR Olahraga Garés' }}</span>
                            </h3>
                            <p class="text-xs text-slate-500 leading-relaxed font-normal">
                                {{ $venue?->alamat ?: 'Alamat venue olahraga' }}, {{ $venue?->kota ?: 'Kota' }}
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Card 3: Jadwal Booking -->
                <div class="bg-white rounded-3xl p-6 border border-slate-200/90 shadow-2xs space-y-4">
                    <div class="flex items-center gap-2 border-b border-slate-100 pb-3">
                        <i class="ri-play-fill text-[#EB2F33] text-xs"></i>
                        <h2 class="text-sm font-bold text-slate-900 tracking-tight">Jadwal Booking</h2>
                    </div>

                    <div class="divide-y divide-slate-100">
                        @foreach($bookings as $b)
                            @php
                                $cDate = \Carbon\Carbon::parse($b->tanggal);
                                $dateStr = $cDate->locale('id')->isoFormat('ddd, D MMMM Y');
                                $timeStr = substr($b->jam_mulai, 0, 5) . ' - ' . substr($b->jam_selesai, 0, 5);
                            @endphp
                            <div class="py-4 first:pt-0 last:pb-0 flex items-center justify-between gap-4 group">
                                <div class="space-y-1">
                                    <h4 class="text-sm sm:text-base font-bold text-slate-900">{{ $b->lapangan->nama_court ?? 'Court' }}</h4>
                                    <div class="flex flex-wrap items-center gap-2 text-xs text-slate-500">
                                        <span>{{ $dateStr }} • {{ $timeStr }}</span>
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-sky-50 text-[#2C99D6] border border-sky-100">
                                            <i class="ri-shield-check-line text-xs"></i>
                                            <span>Protection</span>
                                        </span>
                                    </div>
                                    <p class="text-xs sm:text-sm font-extrabold text-slate-800 pt-0.5">
                                        Rp {{ number_format($b->total_harga, 0, ',', '.') }}
                                    </p>
                                </div>

                                <!-- Tombol Hapus (Tong Sampah) Sesuai image_c92d7b.png -->
                                <button type="button" onclick="removeBookingFromCheckout({{ $b->id }})"
                                        class="w-9 h-9 rounded-xl border border-slate-200 hover:border-red-200 hover:bg-red-50 text-slate-400 hover:text-[#EB2F33] flex items-center justify-center transition-colors cursor-pointer shrink-0"
                                        title="Hapus jadwal ini dari checkout">
                                    <i class="ri-delete-bin-line text-base"></i>
                                </button>
                            </div>
                        @endforeach
                    </div>
                </div>

            </div>

            <!-- ========================================================= -->
            <!-- KOLOM KANAN (5 Kolom): INJURY PROTECTION & METODE BAYAR  -->
            <!-- ========================================================= -->
            <div class="lg:col-span-5 space-y-6">

                <!-- Card 1: Injury Protection Sesuai image_c92d7b.png -->
                <div class="bg-white rounded-3xl p-6 border border-slate-200/90 shadow-2xs space-y-3">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-2">
                            <i class="ri-add-circle-line text-lg text-slate-800"></i>
                            <span class="text-xs sm:text-sm font-bold text-slate-900">Injury Protection</span>
                        </div>
                        <div class="flex items-center gap-2">
                            <span class="text-xs sm:text-sm font-extrabold text-slate-900">Rp5.000</span>
                            <input type="checkbox" id="injury-checkbox" checked onchange="toggleInjuryProtection(this)"
                                   class="w-4 h-4 rounded text-[#EB2F33] focus:ring-[#EB2F33] cursor-pointer">
                        </div>
                    </div>
                    <p class="text-xs text-slate-500 leading-relaxed font-normal">
                        Dapatkan perlindungan dari risiko cedera saat berolahraga. Mencakup hingga 4 peserta.
                    </p>
                    <div>
                        <button type="button" onclick="alert('Injury Protection memberikan santunan perlindungan medis dan asuransi risiko cedera selama durasi sesi olahraga Anda di venue.')"
                                class="px-3.5 py-1.5 rounded-xl border border-slate-200 bg-slate-50 hover:bg-slate-100 text-slate-700 text-xs font-semibold transition-colors cursor-pointer">
                            Pelajari selengkapnya
                        </button>
                    </div>
                </div>

                <!-- Card 2: Pilih Metode Pembayaran Sesuai image_c92d7b.png -->
                <div class="bg-white rounded-3xl p-6 border border-slate-200/90 shadow-2xs space-y-4">
                    <div class="space-y-1">
                        <div class="flex items-center gap-2">
                            <i class="ri-play-fill text-[#EB2F33] text-xs"></i>
                            <h2 class="text-sm font-bold text-slate-900 tracking-tight">Pilih Metode Pembayaran</h2>
                        </div>
                        <p class="text-xs text-slate-400">Tersedia berbagai pilihan yang sesuai dengan preferensimu</p>
                    </div>

                    <!-- Opsi Radio Button Pembayaran -->
                    <div class="space-y-2.5">
                        <!-- 1. QRIS -->
                        <label class="metode-card flex items-center justify-between p-3.5 rounded-2xl border-2 border-[#EB2F33] bg-red-50/20 cursor-pointer transition-all">
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-6 bg-slate-100 rounded border border-slate-200 flex items-center justify-center font-bold text-[10px] text-slate-700 font-mono">
                                    QRIS
                                </div>
                                <div>
                                    <span class="text-xs sm:text-sm font-bold text-slate-800 block">QRIS</span>
                                    <span class="text-[11px] text-slate-400 font-normal">+Rp1.825</span>
                                </div>
                            </div>
                            <input type="radio" name="metode_radio" value="QRIS" checked onchange="selectPaymentMethod('QRIS', 1825)"
                                   class="w-4 h-4 text-[#EB2F33] focus:ring-[#EB2F33]">
                        </label>

                        <!-- 2. BCA -->
                        <label class="metode-card flex items-center justify-between p-3.5 rounded-2xl border border-slate-200 hover:border-slate-300 bg-white cursor-pointer transition-all">
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-6 bg-blue-50 rounded border border-blue-200 flex items-center justify-center font-bold text-[10px] text-[#0F5B85] font-sans">
                                    BCA
                                </div>
                                <div>
                                    <span class="text-xs sm:text-sm font-bold text-slate-800 block">BCA</span>
                                    <span class="text-[11px] text-slate-400 font-normal">+Rp6.000</span>
                                </div>
                            </div>
                            <input type="radio" name="metode_radio" value="BCA Virtual Account" onchange="selectPaymentMethod('BCA Virtual Account', 6000)"
                                   class="w-4 h-4 text-[#EB2F33] focus:ring-[#EB2F33]">
                        </label>

                        <!-- 3. Mandiri -->
                        <label class="metode-card flex items-center justify-between p-3.5 rounded-2xl border border-slate-200 hover:border-slate-300 bg-white cursor-pointer transition-all">
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-6 bg-amber-50 rounded border border-amber-200 flex items-center justify-center font-bold text-[9px] text-amber-800 font-sans">
                                    mandiri
                                </div>
                                <div>
                                    <span class="text-xs sm:text-sm font-bold text-slate-800 block">Mandiri</span>
                                    <span class="text-[11px] text-slate-400 font-normal">+Rp6.000</span>
                                </div>
                            </div>
                            <input type="radio" name="metode_radio" value="Mandiri Virtual Account" onchange="selectPaymentMethod('Mandiri Virtual Account', 6000)"
                                   class="w-4 h-4 text-[#EB2F33] focus:ring-[#EB2F33]">
                        </label>
                    </div>

                    <!-- Row Logo Pembayaran & Tombol Pilih Metode Lain -->
                    <div class="pt-2 flex items-center justify-between gap-2 border-t border-slate-100">
                        <div class="flex items-center gap-1.5 text-slate-400 text-xs">
                            <span class="text-[10px] font-bold px-1.5 py-0.5 rounded bg-slate-100 text-slate-600">GOPAY</span>
                            <span class="text-[10px] font-bold px-1.5 py-0.5 rounded bg-orange-50 text-orange-600">ShopeePay</span>
                            <span class="text-[10px] font-bold px-1.5 py-0.5 rounded bg-red-50 text-red-600">Alfamart</span>
                            <span class="text-[10px] font-normal text-slate-400">+more</span>
                        </div>
                        <button type="button" onclick="alert('Metode pembayaran tambahan via kartu kredit dan transfer bank lain tersedia otomatis pada QRIS Instan.')"
                                class="px-3 py-1 rounded-xl border border-slate-200 text-[11px] font-semibold text-slate-700 hover:bg-slate-50 transition-colors cursor-pointer">
                            Pilih Metode Lain
                        </button>
                    </div>
                </div>

                <!-- Legal Agreement & Tombol Besar Bayar Sekarang -->
                <div class="space-y-4">
                    <p class="text-[11px] text-slate-500 leading-relaxed">
                        Dengan mengklik tombol berikut, Anda menyetujui
                        <a href="#" class="text-[#EB2F33] font-semibold hover:underline">Syarat dan Ketentuan</a>
                        serta
                        <a href="#" class="text-[#EB2F33] font-semibold hover:underline">Kebijakan Privasi</a>.
                    </p>

                    <!-- Tombol Merah Scarlet Bayar Sekarang (image_c92d7b.png) -->
                    <button type="submit"
                            class="w-full py-4 rounded-xl bg-[#EB2F33] hover:bg-[#c42528] active:scale-95 text-white font-extrabold text-sm sm:text-base tracking-wide shadow-md shadow-red-200 transition-all flex items-center justify-center gap-2 cursor-pointer">
                        <i class="ri-shield-check-line text-lg"></i>
                        <span>Bayar Sekarang (<span id="total-pay-display">Rp {{ number_format($totalBayar + 5000 + 1825, 0, ',', '.') }}</span>)</span>
                    </button>

                    @if($isSimulation)
                        <div class="p-3.5 rounded-2xl bg-sky-50/70 border border-sky-100 flex items-center gap-2 text-xs text-[#0F5B85]">
                            <i class="ri-shield-flash-line text-base text-[#2C99D6] shrink-0"></i>
                            <span>Mode Simulasi Garés Sandbox aktif: Transaksi akan diverifikasi instan tanpa pemotongan saldo.</span>
                        </div>
                    @endif
                </div>

            </div>

        </div>
    </form>

</div>

<script>
    const BASE_TOTAL = {{ (int) $totalBayar }};
    let currentFee = 1825;
    let injuryFee = 5000;

    function updateTotalDisplay() {
        const grandTotal = BASE_TOTAL + currentFee + injuryFee;
        document.getElementById('total-pay-display').innerText = 'Rp ' + grandTotal.toLocaleString('id-ID');
    }

    function toggleInjuryProtection(checkbox) {
        injuryFee = checkbox.checked ? 5000 : 0;
        document.getElementById('input-injury-protection').value = checkbox.checked ? '1' : '0';
        updateTotalDisplay();
    }

    function selectPaymentMethod(methodName, fee) {
        currentFee = fee;
        document.getElementById('input-metode-pembayaran').value = methodName;
        updateTotalDisplay();

        // Update styling kartu metode
        const cards = document.querySelectorAll('.metode-card');
        cards.forEach(c => {
            const radio = c.querySelector('input[type="radio"]');
            if (radio && radio.checked) {
                c.classList.add('border-2', 'border-[#EB2F33]', 'bg-red-50/20');
                c.classList.remove('border-slate-200', 'bg-white');
            } else {
                c.classList.remove('border-2', 'border-[#EB2F33]', 'bg-red-50/20');
                c.classList.add('border-slate-200', 'bg-white');
            }
        });
    }

    // Fungsi Hapus Item dari Checkout via Tombol Tong Sampah
    function removeBookingFromCheckout(bookingId) {
        if (!confirm('Hapus jadwal sesi ini dari pembayaran?')) return;

        const currentIds = document.getElementById('booking-ids-input').value.split(',').filter(id => id.trim() !== '');
        const remainingIds = currentIds.filter(id => id !== String(bookingId));

        if (remainingIds.length === 0) {
            window.location.href = "{{ route('pesanan.index', ['tab' => 'keranjang']) }}";
        } else {
            window.location.href = "{{ route('pembayaran.proses') }}?booking_ids=" + remainingIds.join(',');
        }
    }
</script>
@endsection