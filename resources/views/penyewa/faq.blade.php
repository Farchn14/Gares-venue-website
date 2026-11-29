@extends('layouts.penyewa')

@section('title', 'FAQ & Bantuan — Garés')

@section('content')
<div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-8 sm:py-14">
    <!-- Header -->
    <div class="text-center max-w-xl mx-auto mb-10">
        <h1 class="text-3xl sm:text-4xl font-extrabold text-slate-900 tracking-tight">FAQ</h1>
        <p class="text-sm text-slate-500 mt-2">Pertanyaan yang sering diajukan seputar reservasi lapangan di Garés.</p>
    </div>

    <!-- Accordion Card -->
    <div class="bg-white rounded-3xl border border-slate-200/90 shadow-sm overflow-hidden divide-y divide-slate-100 max-w-3xl mx-auto">
        <!-- Item 1 -->
        <div class="faq-item">
            <button type="button" class="faq-trigger w-full px-6 py-5 flex items-center justify-between text-left hover:bg-slate-50/60 transition-colors" onclick="toggleFaq(this)">
                <span class="text-base font-bold text-slate-900 pr-4">Apa itu Garés?</span>
                <span class="faq-icon flex-shrink-0 w-8 h-8 rounded-full bg-slate-100 flex items-center justify-center text-slate-500 text-lg transition-transform duration-200">
                    <i class="ri-close-line text-lg text-slate-700"></i>
                </span>
            </button>
            <div class="faq-content px-6 pb-6 pt-1 text-sm text-slate-600 leading-relaxed">
                Garés adalah aplikasi web reservasi lapangan olahraga yang memudahkan Anda mencari GOR, memeriksa jadwal court secara langsung, dan melakukan pembayaran secara daring dengan E-Ticket instan.
            </div>
        </div>

        <!-- Item 2 -->
        <div class="faq-item">
            <button type="button" class="faq-trigger w-full px-6 py-5 flex items-center justify-between text-left hover:bg-slate-50/60 transition-colors" onclick="toggleFaq(this)">
                <span class="text-base font-bold text-slate-900 pr-4">Bagaimana alur untuk menyewa lapangan?</span>
                <span class="faq-icon flex-shrink-0 w-8 h-8 rounded-full bg-slate-100 flex items-center justify-center text-slate-500 text-lg transition-transform duration-200">
                    <i class="ri-add-line text-lg text-slate-700"></i>
                </span>
            </button>
            <div class="faq-content hidden px-6 pb-6 pt-1 text-sm text-slate-600 leading-relaxed">
                Pilih cabang olahraga dan GOR yang diinginkan pada katalog Lapangan, pilih tanggal dan sesi jam yang tersedia, lalu klik Tambah ke Keranjang atau Bayar. Selesaikan pembayaran sebelum batas waktu berakhir untuk mendapatkan E-Ticket dengan QR code instan.
            </div>
        </div>

        <!-- Item 3 -->
        <div class="faq-item">
            <button type="button" class="faq-trigger w-full px-6 py-5 flex items-center justify-between text-left hover:bg-slate-50/60 transition-colors" onclick="toggleFaq(this)">
                <span class="text-base font-bold text-slate-900 pr-4">Bagaimana ketentuan Reject & hangus E-Ticket pesanan?</span>
                <span class="faq-icon flex-shrink-0 w-8 h-8 rounded-full bg-slate-100 flex items-center justify-center text-slate-500 text-lg transition-transform duration-200">
                    <i class="ri-add-line text-lg text-slate-700"></i>
                </span>
            </button>
            <div class="faq-content hidden px-6 pb-6 pt-1 text-sm text-slate-600 leading-relaxed">
                Pesanan dapat di-reject (dibatalkan) oleh penyewa selama masih dalam batas waktu ketentuan dan kode E-Ticket belum di-scan oleh petugas venue. E-Ticket akan otomatis hangus jika penyewa tidak hadir pada hari H hingga jadwal sesi berakhir tanpa scan check-in.
            </div>
        </div>

        <!-- Item 4 -->
        <div class="faq-item">
            <button type="button" class="faq-trigger w-full px-6 py-5 flex items-center justify-between text-left hover:bg-slate-50/60 transition-colors" onclick="toggleFaq(this)">
                <span class="text-base font-bold text-slate-900 pr-4">Bisakah saya langsung datang ke tempat untuk menyewa lapangan?</span>
                <span class="faq-icon flex-shrink-0 w-8 h-8 rounded-full bg-slate-100 flex items-center justify-center text-slate-500 text-lg transition-transform duration-200">
                    <i class="ri-add-line text-lg text-slate-700"></i>
                </span>
            </button>
            <div class="faq-content hidden px-6 pb-6 pt-1 text-sm text-slate-600 leading-relaxed">
                Bisa, selama court pada jam tersebut masih berstatus Ready. Petugas venue dapat membantu Anda melakukan reservasi langsung di tempat (offline booking) melalui sistem Garés.
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
function toggleFaq(btn) {
    const parent = btn.closest('.faq-item');
    const content = parent.querySelector('.faq-content');
    const icon = btn.querySelector('.faq-icon i');

    const isHidden = content.classList.contains('hidden');

    if (isHidden) {
        content.classList.remove('hidden');
        icon.className = 'ri-close-line text-lg text-slate-700';
    } else {
        content.classList.add('hidden');
        icon.className = 'ri-add-line text-lg text-slate-700';
    }
}
</script>
@endpush
@endsection
