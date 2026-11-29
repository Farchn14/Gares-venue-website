@extends('layouts.penyewa')

@section('title', 'Proses Pembayaran — Garés')

@section('content')
<div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-6">

    <!-- Back Link -->
    <div>
        <a href="{{ route('pesanan.index', ['tab' => 'keranjang']) }}" class="inline-flex items-center gap-2 text-xs sm:text-sm font-semibold text-slate-500 hover:text-[#2C99D6] transition-colors group">
            <i class="ri-arrow-left-line transition-transform group-hover:-translate-x-1"></i>
            <span>Kembali ke Keranjang</span>
        </a>
    </div>

    <!-- Page Title -->
    <div>
        <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">Proses Pembayaran</h1>
        <p class="text-xs sm:text-sm text-slate-500 mt-1">Pilih metode pembayaran aman untuk mengonfirmasi reservasi court Anda.</p>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Kolom Kiri: Rincian Jadwal & Pilihan Metode -->
        <div class="lg:col-span-2 space-y-6">
            <!-- Rincian Sesi yang Dibayar -->
            <div class="bg-white rounded-3xl p-6 border border-slate-200/90 shadow-sm space-y-4">
                <h2 class="text-sm font-bold text-slate-900 uppercase tracking-wider">Rincian Jadwal Terpilih</h2>
                <div class="divide-y divide-slate-100">
                    @foreach($bookings as $b)
                        <div class="py-3.5 flex items-center justify-between gap-4 first:pt-0 last:pb-0">
                            <div>
                                <h4 class="font-bold text-slate-900 text-sm">{{ $b->lapangan->nama_court ?? 'Court' }}</h4>
                                <p class="text-xs text-slate-500 mt-0.5">
                                    {{ $b->lapangan->nama_gor }} • {{ \Carbon\Carbon::parse($b->tanggal)->locale('id')->isoFormat('ddd, D MMM Y') }}
                                </p>
                                <p class="text-[11px] font-mono text-slate-400">
                                    {{ substr($b->jam_mulai, 0, 5) }} – {{ substr($b->jam_selesai, 0, 5) }} WIB (60 Menit)
                                </p>
                            </div>
                            <span class="font-extrabold text-sm text-slate-900 shrink-0">
                                Rp {{ number_format($b->total_harga, 0, ',', '.') }}
                            </span>
                        </div>
                    @endforeach
                </div>
            </div>

            <!-- Pilihan Metode Pembayaran -->
            <div class="bg-white rounded-3xl p-6 border border-slate-200/90 shadow-sm space-y-4">
                <h2 class="text-sm font-bold text-slate-900 uppercase tracking-wider">Metode Pembayaran</h2>

                <!-- Kategori QRIS -->
                <div class="space-y-2">
                    <p class="text-xs font-semibold text-slate-400">Instan & Terpopuler</p>
                    <label class="metode-option-card flex items-center justify-between p-4 rounded-2xl border-2 border-[#2C99D6] bg-sky-50/50 cursor-pointer transition-all">
                        <div class="flex items-center gap-3">
                            <input type="radio" name="metode" value="QRIS Instan (Semua Bank & E-Wallet)" checked onchange="updateMetode(this.value, 'qris')" class="text-[#2C99D6] focus:ring-[#2C99D6]">
                            <div>
                                <p class="text-xs sm:text-sm font-bold text-slate-800">QRIS Instan</p>
                                <p class="text-[11px] text-slate-500">BCA, Mandiri, GoPay, OVO, DANA, ShopeePay</p>
                            </div>
                        </div>
                        <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-[#2C99D6] text-white">Bebas Biaya</span>
                    </label>
                </div>

                <!-- Kategori E-Wallet -->
                <div class="space-y-2 pt-2">
                    <p class="text-xs font-semibold text-slate-400">E-Wallet</p>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                        <label class="metode-option-card flex items-center gap-2.5 p-3 rounded-2xl border border-slate-200 hover:border-slate-300 bg-white cursor-pointer transition-all">
                            <input type="radio" name="metode" value="GoPay" onchange="updateMetode(this.value, 'ewallet')" class="text-[#2C99D6] focus:ring-[#2C99D6]">
                            <span class="text-xs font-bold text-slate-700">GoPay</span>
                        </label>
                        <label class="metode-option-card flex items-center gap-2.5 p-3 rounded-2xl border border-slate-200 hover:border-slate-300 bg-white cursor-pointer transition-all">
                            <input type="radio" name="metode" value="DANA" onchange="updateMetode(this.value, 'ewallet')" class="text-[#2C99D6] focus:ring-[#2C99D6]">
                            <span class="text-xs font-bold text-slate-700">DANA</span>
                        </label>
                        <label class="metode-option-card flex items-center gap-2.5 p-3 rounded-2xl border border-slate-200 hover:border-slate-300 bg-white cursor-pointer transition-all">
                            <input type="radio" name="metode" value="ShopeePay" onchange="updateMetode(this.value, 'ewallet')" class="text-[#2C99D6] focus:ring-[#2C99D6]">
                            <span class="text-xs font-bold text-slate-700">ShopeePay</span>
                        </label>
                    </div>
                </div>

                <!-- Kategori Virtual Account -->
                <div class="space-y-2 pt-2">
                    <p class="text-xs font-semibold text-slate-400">Virtual Account (Transfer Otomatis)</p>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                        <label class="metode-option-card flex items-center gap-2.5 p-3 rounded-2xl border border-slate-200 hover:border-slate-300 bg-white cursor-pointer transition-all">
                            <input type="radio" name="metode" value="BCA Virtual Account" onchange="updateMetode(this.value, 'va')" class="text-[#2C99D6] focus:ring-[#2C99D6]">
                            <span class="text-xs font-bold text-slate-700">BCA Virtual Account</span>
                        </label>
                        <label class="metode-option-card flex items-center gap-2.5 p-3 rounded-2xl border border-slate-200 hover:border-slate-300 bg-white cursor-pointer transition-all">
                            <input type="radio" name="metode" value="Mandiri Virtual Account" onchange="updateMetode(this.value, 'va')" class="text-[#2C99D6] focus:ring-[#2C99D6]">
                            <span class="text-xs font-bold text-slate-700">Mandiri Virtual Account</span>
                        </label>
                    </div>
                </div>
            </div>
        </div>

        <!-- Kolom Kanan: Rincian Pembayaran & Simulasi / Bayar -->
        <div class="space-y-4">
            <div class="bg-white rounded-3xl p-6 border border-slate-200/90 shadow-sm space-y-5 sticky top-24">
                <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider">Ringkasan Biaya</h3>

                <div class="space-y-2.5 text-xs text-slate-600">
                    <div class="flex justify-between">
                        <span>Total Sesi ({{ $bookings->count() }} sesi)</span>
                        <span class="font-bold text-slate-900">Rp {{ number_format($totalBayar, 0, ',', '.') }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span>Biaya Layanan Platform</span>
                        <span class="text-emerald-600 font-bold">Gratis</span>
                    </div>
                    <div class="pt-3 border-t border-slate-100 flex justify-between items-baseline">
                        <span class="text-sm font-bold text-slate-900">Total Tagihan</span>
                        <span class="text-2xl font-extrabold text-[#2C99D6]">Rp {{ number_format($totalBayar, 0, ',', '.') }}</span>
                    </div>
                </div>

                <!-- Box Tampilan Metode (QRIS / VA / E-Wallet) -->
                <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200 text-center space-y-3">
                    <p class="text-xs font-bold text-slate-700" id="metode-display-name">QRIS Instan</p>

                    <!-- QR Display -->
                    <div id="box-qris" class="space-y-2">
                        <img src="https://api.qrserver.com/v1/create-qr-code/?size=160x160&data=GARES_PAYMENT_SIMULATION"
                             alt="QRIS Pembayaran" class="w-36 h-36 object-contain mx-auto rounded-xl border border-slate-200 bg-white p-1">
                        <p class="text-[11px] text-slate-400">Scan QR Code menggunakan aplikasi m-Banking atau E-Wallet pilihan Anda.</p>
                    </div>

                    <!-- VA Display -->
                    <div id="box-va" class="hidden space-y-2 text-left bg-white p-3 rounded-xl border border-slate-200">
                        <p class="text-[11px] text-slate-400">Nomor Virtual Account:</p>
                        <p class="font-mono font-extrabold text-base text-[#2C99D6] tracking-wider">8801928374659102</p>
                        <p class="text-[10px] text-slate-400">Salin nomor VA dan selesaikan transfer dari m-banking Anda.</p>
                    </div>
                </div>

                <!-- Mode Simulasi Garés Sandbox (Interaktif) -->
                @if($isSimulation)
                    <div class="p-4 rounded-2xl bg-sky-50/80 border border-sky-200 text-xs text-slate-700 space-y-2">
                        <div class="flex items-center gap-1.5 font-bold text-[#2C99D6]">
                            <i class="ri-shield-flash-line text-base"></i>
                            <span>Mode Simulasi Aktif (Sandbox)</span>
                        </div>
                        <p class="text-[11px] text-slate-500 leading-relaxed">
                            Sistem sedang dalam mode simulasi Garés. Anda dapat memverifikasi transaksi secara langsung tanpa memotong saldo asli.
                        </p>
                    </div>

                    <!-- Form Konfirmasi Simulasi -->
                    <form method="POST" action="{{ route('pembayaran.konfirmasi') }}">
                        @csrf
                        <input type="hidden" name="booking_ids" value="{{ $bookingIdsStr }}">
                        <input type="hidden" id="input-metode-pembayaran" name="metode_pembayaran" value="QRIS Instan">

                        <button type="submit" class="w-full py-3.5 rounded-xl bg-[#2C99D6] hover:bg-[#2284bc] active:scale-95 text-white font-bold text-xs sm:text-sm tracking-wide shadow-md shadow-sky-200 transition-all flex items-center justify-center gap-2">
                            <i class="ri-checkbox-circle-line text-lg"></i>
                            <span>Simulasikan Pembayaran Berhasil</span>
                        </button>
                    </form>
                @else
                    <!-- Tombol Midtrans Snap -->
                    <button type="button" onclick="bukaMidtransSnap('{{ $transaction['snap_token'] ?? '' }}')" class="w-full py-3.5 rounded-xl bg-[#2C99D6] hover:bg-[#2284bc] active:scale-95 text-white font-bold text-xs sm:text-sm tracking-wide shadow-md shadow-sky-200 transition-all flex items-center justify-center gap-2">
                        <i class="ri-secure-payment-line text-lg"></i>
                        <span>Bayar Sekarang via Midtrans</span>
                    </button>
                @endif
            </div>
        </div>
    </div>
</div>

<script>
    function updateMetode(name, type) {
        document.getElementById('metode-display-name').innerText = name;
        const inputMetode = document.getElementById('input-metode-pembayaran');
        if (inputMetode) inputMetode.value = name;

        const boxQris = document.getElementById('box-qris');
        const boxVa = document.getElementById('box-va');

        if (type === 'va') {
            boxQris.classList.add('hidden');
            boxVa.classList.remove('hidden');
        } else {
            boxQris.classList.remove('hidden');
            boxVa.classList.add('hidden');
        }

        // Highlight card aktif
        const cards = document.querySelectorAll('.metode-option-card');
        cards.forEach(card => {
            const radio = card.querySelector('input[type="radio"]');
            if (radio && radio.checked) {
                card.classList.add('border-[#2C99D6]', 'bg-sky-50/50', 'border-2');
                card.classList.remove('border-slate-200', 'bg-white');
            } else {
                card.classList.remove('border-[#2C99D6]', 'bg-sky-50/50', 'border-2');
                card.classList.add('border-slate-200', 'bg-white');
            }
        });
    }

    function bukaMidtransSnap(token) {
        if (!token) {
            alert('Snap token Midtrans belum tersedia.');
            return;
        }
        if (window.snap) {
            window.snap.pay(token);
        } else {
            alert('Sistem sedang mengarahkan ke Midtrans...');
        }
    }
</script>
@endsection
