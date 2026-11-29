@extends('layouts.penyewa')

@section('title', 'Garés — Reservasi Lapangan Olahraga Tanpa Ribet')

@section('content')
<!-- Hero Section (Full-Width Sports Image dengan Dark/Contrast Overlay) -->
<section class="relative w-full h-[420px] sm:h-[480px] lg:h-[520px] flex items-center justify-start overflow-hidden">
    <!-- Background Image dengan Overlay -->
    <div class="absolute inset-0 z-0">
        <img src="https://images.unsplash.com/photo-1546519638-68e109498ffc?w=1920&auto=format&fit=crop&q=80" 
             alt="Lapangan Olahraga Garés" 
             class="w-full h-full object-cover object-center brightness-90">
        <!-- Overlay Gelap / Kontras Bersih -->
        <div class="absolute inset-0 bg-gradient-to-r from-slate-950/80 via-slate-900/60 to-slate-900/30"></div>
    </div>

    <!-- Hero Content -->
    <div class="relative z-10 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 w-full">
        <div class="max-w-2xl space-y-4">
            <h1 class="text-3xl sm:text-4xl lg:text-5xl font-extrabold text-white tracking-tight leading-tight">
                Reservasi Lapangan Olahraga Tanpa Ribet
            </h1>
            <p class="text-sm sm:text-base text-slate-200 leading-relaxed font-normal">
                Cek ketersediaan court secara langsung, pilih sesi siang atau malam berlampu, dan dapatkan E-Ticket instan dalam hitungan detik.
            </p>
            <div class="pt-2">
                <a href="{{ route('lapangan.index') }}" 
                   class="inline-flex items-center gap-2 px-6 py-3.5 rounded-xl bg-[#2C99D6] hover:bg-[#2284bc] active:scale-95 text-white font-bold text-sm tracking-wide shadow-lg shadow-sky-900/30 transition-all group">
                    <span>Cari & Sewa Lapangan Sekarang Juga</span>
                    <i class="ri-arrow-right-line text-base transition-transform group-hover:translate-x-1"></i>
                </a>
            </div>
        </div>
    </div>
</section>

<!-- Filter Bar Bersih (Tepat di bawah Hero) -->
<div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 -mt-7 sm:-mt-8 relative z-20">
    <form action="{{ route('lapangan.index') }}" method="GET" class="bg-white rounded-2xl shadow-xl border border-slate-200/80 p-3 sm:p-4 flex flex-col md:flex-row items-center gap-3">
        <!-- Dropdown Cabang Olahraga -->
        <div class="relative flex-1 w-full">
            <select name="kategori" class="w-full pl-4 pr-10 py-3 rounded-xl border border-slate-200 bg-slate-50/50 text-xs sm:text-sm font-medium text-slate-700 focus:bg-white focus:border-[#2C99D6] focus:ring-2 focus:ring-sky-100 focus:outline-none appearance-none cursor-pointer">
                <option value="">Semua Cabang Olahraga</option>
                @foreach($jenisList as $j)
                    <option value="{{ $j->id }}">{{ $j->nama }}</option>
                @endforeach
            </select>
            <i class="ri-arrow-down-s-line absolute right-3.5 top-1/2 -translate-y-1/2 text-slate-400 pointer-events-none text-lg"></i>
        </div>

        <!-- Dropdown Kota -->
        <div class="relative flex-1 w-full">
            <select name="kota" class="w-full pl-4 pr-10 py-3 rounded-xl border border-slate-200 bg-slate-50/50 text-xs sm:text-sm font-medium text-slate-700 focus:bg-white focus:border-[#2C99D6] focus:ring-2 focus:ring-sky-100 focus:outline-none appearance-none cursor-pointer">
                <option value="">Semua Kota</option>
                @foreach($kotaList as $kota)
                    <option value="{{ $kota }}">{{ $kota }}</option>
                @endforeach
            </select>
            <i class="ri-arrow-down-s-line absolute right-3.5 top-1/2 -translate-y-1/2 text-slate-400 pointer-events-none text-lg"></i>
        </div>

        <!-- Tombol Cari Sekarang -->
        <button type="submit" class="w-full md:w-auto px-7 py-3 rounded-xl bg-[#2C99D6] hover:bg-[#2284bc] active:scale-95 text-white font-bold text-xs sm:text-sm tracking-wide shadow-md shadow-sky-200 transition-all flex items-center justify-center gap-2 shrink-0">
            <i class="ri-search-2-line text-base"></i>
            <span>Cari Sekarang</span>
        </button>
    </form>
</div>

<!-- Main Body Sections -->
<div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-10 space-y-10">
    <!-- Card 1: Tentang Layanan Garés (Sesuai Komposisi image_c9295f.jpg) -->
    <div class="bg-white rounded-3xl p-6 sm:p-10 border border-slate-200/80 shadow-sm space-y-8">
        <!-- Top Stats Row -->
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-6 pb-6 border-b border-slate-100">
            <!-- 4 Angka Utama dengan Aksen Garis Merah Garés -->
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 sm:gap-6 flex-1">
                <div class="border-l-2 border-[#EB2F33] pl-3.5 space-y-0.5">
                    <span class="text-xl sm:text-2xl font-black text-slate-900 tracking-tight block">900.000+</span>
                    <span class="text-[11px] sm:text-xs text-slate-500 font-semibold block">Pengguna</span>
                </div>
                <div class="border-l-2 border-[#EB2F33] pl-3.5 space-y-0.5">
                    <span class="text-xl sm:text-2xl font-black text-slate-900 tracking-tight block">100+</span>
                    <span class="text-[11px] sm:text-xs text-slate-500 font-semibold block">Kota</span>
                </div>
                <div class="border-l-2 border-[#EB2F33] pl-3.5 space-y-0.5">
                    <span class="text-xl sm:text-2xl font-black text-slate-900 tracking-tight block">2.000+</span>
                    <span class="text-[11px] sm:text-xs text-slate-500 font-semibold block">Fasilitas Olahraga</span>
                </div>
                <div class="border-l-2 border-[#EB2F33] pl-3.5 space-y-0.5">
                    <span class="text-xl sm:text-2xl font-black text-slate-900 tracking-tight block">6.800+</span>
                    <span class="text-[11px] sm:text-xs text-slate-500 font-semibold block">Lapangan Tersedia</span>
                </div>
            </div>

            <!-- Rincian Kecil Cabang Olahraga di Samping -->
            <div class="grid grid-cols-2 sm:grid-cols-3 gap-x-6 gap-y-1.5 text-[11px] text-slate-500 border-t lg:border-t-0 lg:border-l border-slate-100 pt-4 lg:pt-0 lg:pl-6 shrink-0">
                <span class="font-medium">3.700+ Lapangan Padel</span>
                <span class="font-medium">200+ Lapangan Mini Soccer</span>
                <span class="font-medium">400+ Lapangan Tennis</span>
                <span class="font-medium">1.400+ Lapangan Badminton</span>
                <span class="font-medium">200+ Lapangan Futsal</span>
                <span class="font-medium">100+ Lapangan Pickleball</span>
            </div>
        </div>

        <!-- 2 Kolom: Narasi Layanan & Kolase Foto Lapangan -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-10 items-center">
            <!-- Kolom Kiri: Tab Pill & Copywriting -->
            <div class="lg:col-span-6 space-y-5">
                <div class="inline-flex items-center gap-1 p-1 bg-slate-100 rounded-full">
                    <button type="button" id="tab-pemilik" onclick="switchTentangTab('pemilik')"
                            class="px-4 py-1.5 rounded-full text-xs font-bold bg-[#EB2F33] text-white shadow-xs transition-all cursor-pointer">
                        PEMILIK LAPANGAN
                    </button>
                    <button type="button" id="tab-penyewa" onclick="switchTentangTab('penyewa')"
                            class="px-4 py-1.5 rounded-full text-xs font-bold text-slate-500 hover:text-slate-800 transition-all cursor-pointer">
                        PENYEWA
                    </button>
                </div>

                <h2 id="tentang-title" class="text-2xl sm:text-3xl lg:text-4xl font-extrabold text-slate-900 tracking-tight leading-tight">
                    Kelola venue lebih praktis dan menguntungkan.
                </h2>

                <p id="tentang-desc" class="text-xs sm:text-sm text-slate-600 leading-relaxed font-normal">
                    Waktunya buat venue anda lebih dari sekadar venue. Semuanya dimulai dengan pengelolaan yang simpel, fleksibel, dan profitable lewat Garés Venue Management.
                </p>

                <div class="pt-2">
                    <a id="tentang-link" href="{{ route('lapangan.index') }}"
                       class="inline-flex items-center gap-2 text-xs sm:text-sm font-bold text-slate-900 hover:text-[#2C99D6] transition-colors border-b-2 border-[#EB2F33] pb-0.5 group">
                        <span id="tentang-link-text">Lihat Selengkapnya</span>
                        <i class="ri-arrow-right-line text-base transition-transform group-hover:translate-x-1"></i>
                    </a>
                </div>
            </div>

            <!-- Kolom Kanan: Kolase Foto Court / Venue Modern -->
            <div class="lg:col-span-6 grid grid-cols-2 gap-3 sm:gap-4">
                <!-- Sub-kolom 1 -->
                <div class="space-y-3 sm:space-y-4">
                    <div class="rounded-2xl overflow-hidden shadow-xs h-28 sm:h-36 group">
                        <img src="https://images.unsplash.com/photo-1546519638-68e109498ffc?w=600&auto=format&fit=crop&q=80"
                             alt="Court Tenis Garés"
                             class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
                    </div>
                    <div class="rounded-2xl overflow-hidden shadow-xs h-36 sm:h-48 group">
                        <img src="https://images.unsplash.com/photo-1574629810360-7efbbe195018?w=600&auto=format&fit=crop&q=80"
                             alt="Lapangan Mini Soccer Garés"
                             class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
                    </div>
                    <div class="rounded-2xl overflow-hidden shadow-xs h-28 sm:h-36 group">
                        <img src="https://images.unsplash.com/photo-1511193311914-0346f16efe90?w=600&auto=format&fit=crop&q=80"
                             alt="Court Outdoor Garés"
                             class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
                    </div>
                </div>

                <!-- Sub-kolom 2 -->
                <div class="space-y-3 sm:space-y-4 pt-4 sm:pt-6">
                    <div class="rounded-2xl overflow-hidden shadow-xs h-36 sm:h-44 group">
                        <img src="https://images.unsplash.com/photo-1626224583764-f87db24ac4ea?w=600&auto=format&fit=crop&q=80"
                             alt="Court Padel Garés"
                             class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
                    </div>
                    <div class="rounded-2xl overflow-hidden shadow-xs h-36 sm:h-44 group">
                        <img src="https://images.unsplash.com/photo-1505666287802-931dc83948e9?w=600&auto=format&fit=crop&q=80"
                             alt="Hall Basket Garés"
                             class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
                    </div>
                    <div class="rounded-2xl overflow-hidden shadow-xs h-28 sm:h-36 group">
                        <img src="https://images.unsplash.com/photo-1599586120429-48281b6f0ece?w=600&auto=format&fit=crop&q=80"
                             alt="Court Badminton Garés"
                             class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Card 2: Form Laporkan Masalah atau Keluhan -->
    <div class="bg-white rounded-3xl p-6 sm:p-8 border border-slate-200/80 shadow-sm space-y-6">
        <div>
            <h2 class="text-lg sm:text-xl font-bold text-slate-900 tracking-tight">Laporkan Masalah atau Keluhan</h2>
            <p class="text-xs sm:text-sm text-slate-500 mt-1">Sampaikan kendala reservasi, layanan lapangan, atau bug pada website agar segera kami tindak lanjuti.</p>
        </div>

        <form method="POST" action="{{ route('keluhan.post') }}" class="space-y-4">
            @csrf
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <!-- Nama / Kontak atau Kode Booking -->
                <div>
                    <label for="nama_kontak" class="block text-xs font-bold text-slate-700 mb-1.5">Nama / Kontak atau Kode Booking (Opsional)</label>
                    <input type="text" id="nama_kontak" name="nama_kontak" value="{{ old('nama_kontak', Auth::user()?->nama) }}" placeholder="Contoh: Andi / GRS-2611-018"
                           class="w-full px-4 py-2.5 rounded-xl border border-slate-200 bg-white text-xs sm:text-sm text-slate-800 placeholder-slate-400 focus:border-[#2C99D6] focus:ring-2 focus:ring-sky-100 focus:outline-none transition-all">
                </div>

                <!-- Kategori Masalah -->
                <div>
                    <label for="kategori_masalah" class="block text-xs font-bold text-slate-700 mb-1.5">Kategori Masalah <span class="text-[#EB2F33]">*</span></label>
                    <div class="relative">
                        <select id="kategori_masalah" name="kategori_masalah" required
                                class="w-full pl-4 pr-10 py-2.5 rounded-xl border border-slate-200 bg-white text-xs sm:text-sm font-medium text-slate-700 focus:border-[#2C99D6] focus:ring-2 focus:ring-sky-100 focus:outline-none appearance-none cursor-pointer transition-all">
                            <option value="Kendala Proses Reservasi" {{ old('kategori_masalah') === 'Kendala Proses Reservasi' ? 'selected' : '' }}>Kendala Proses Reservasi</option>
                            <option value="Kendala Pembayaran" {{ old('kategori_masalah') === 'Kendala Pembayaran' ? 'selected' : '' }}>Kendala Pembayaran</option>
                            <option value="Fasilitas atau Petugas Venue" {{ old('kategori_masalah') === 'Fasilitas atau Petugas Venue' ? 'selected' : '' }}>Fasilitas atau Petugas Venue</option>
                            <option value="Kendala E-Ticket & Scan" {{ old('kategori_masalah') === 'Kendala E-Ticket & Scan' ? 'selected' : '' }}>Kendala E-Ticket & Scan</option>
                            <option value="Bug Website & Aplikasi" {{ old('kategori_masalah') === 'Bug Website & Aplikasi' ? 'selected' : '' }}>Bug Website & Aplikasi</option>
                            <option value="Lainnya" {{ old('kategori_masalah') === 'Lainnya' ? 'selected' : '' }}>Lainnya</option>
                        </select>
                        <i class="ri-arrow-down-s-line absolute right-3.5 top-1/2 -translate-y-1/2 text-slate-400 pointer-events-none text-lg"></i>
                    </div>
                </div>
            </div>

            <!-- Deskripsi Masalah -->
            <div>
                <label for="deskripsi_masalah" class="block text-xs font-bold text-slate-700 mb-1.5">Deskripsi Masalah <span class="text-[#EB2F33]">*</span></label>
                <textarea id="deskripsi_masalah" name="deskripsi_masalah" rows="4" required placeholder="Jelaskan kendala yang Anda alami secara singkat..."
                          class="w-full px-4 py-3 rounded-xl border border-slate-200 bg-white text-xs sm:text-sm text-slate-800 placeholder-slate-400 focus:border-[#2C99D6] focus:ring-2 focus:ring-sky-100 focus:outline-none transition-all resize-none">{{ old('deskripsi_masalah') }}</textarea>
                @if($errors->has('deskripsi_masalah'))
                    <p class="text-[11px] text-[#EB2F33] font-medium mt-1">{{ $errors->first('deskripsi_masalah') }}</p>
                @endif
            </div>

            <!-- Bottom Row: Anti-Bot Verification + Kirim Laporan -->
            <div class="pt-2 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                @if(isset($useRecaptcha) && $useRecaptcha)
                    <div>
                        <!-- Google reCAPTCHA v2 Widget -->
                        <div class="g-recaptcha" data-sitekey="{{ $recaptchaSiteKey }}"></div>
                        @if($errors->has('robot_check'))
                            <p class="text-[11px] text-[#EB2F33] font-medium mt-1">{{ $errors->first('robot_check') }}</p>
                        @endif
                    </div>
                @else
                    <!-- Fallback Server-Side Validated Verification -->
                    <div class="space-y-1">
                        <div class="flex flex-col sm:flex-row sm:items-center gap-3">
                            <label class="inline-flex items-center gap-2.5 px-3.5 py-2.5 rounded-2xl bg-slate-50 border border-slate-200 cursor-pointer hover:bg-slate-100 transition-colors">
                                <input type="checkbox" name="robot_check" value="1" required {{ old('robot_check') ? 'checked' : '' }}
                                       class="w-4 h-4 rounded text-[#2C99D6] border-slate-300 focus:ring-[#2C99D6]">
                                <span class="text-xs font-semibold text-slate-700 flex items-center gap-1.5">
                                    <i class="ri-shield-check-line text-[#2C99D6] text-base"></i>
                                    <span>Saya bukan robot (I am not a robot)</span>
                                </span>
                            </label>
                            <div class="flex items-center gap-2 bg-slate-50 border border-slate-200 rounded-2xl px-3.5 py-2">
                                <span class="text-xs font-semibold text-slate-600">Hitung: <strong class="text-slate-800">{{ $captchaChallenge ?? '3 + 5' }} =</strong></span>
                                <input type="number" name="captcha_answer" required placeholder="?"
                                       class="w-14 px-2 py-1 text-center font-bold text-xs rounded-lg border border-slate-300 focus:border-[#2C99D6] focus:outline-none bg-white">
                            </div>
                        </div>
                        @if($errors->has('robot_check'))
                            <p class="text-[11px] text-[#EB2F33] font-medium mt-1">{{ $errors->first('robot_check') }}</p>
                        @endif
                        @if($errors->has('captcha_answer'))
                            <p class="text-[11px] text-[#EB2F33] font-medium mt-1">{{ $errors->first('captcha_answer') }}</p>
                        @endif
                    </div>
                @endif

                <!-- Button Kirim Laporan -->
                <button type="submit" class="w-full sm:w-auto px-7 py-3 rounded-xl bg-[#2C99D6] hover:bg-[#2284bc] active:scale-95 text-white font-bold text-xs sm:text-sm tracking-wide shadow-md shadow-sky-200 transition-all flex items-center justify-center gap-2">
                    <i class="ri-send-plane-fill"></i>
                    <span>Kirim Laporan</span>
                </button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
    function switchTentangTab(tab) {
        const btnPemilik = document.getElementById('tab-pemilik');
        const btnPenyewa = document.getElementById('tab-penyewa');
        const titleEl = document.getElementById('tentang-title');
        const descEl = document.getElementById('tentang-desc');
        const linkEl = document.getElementById('tentang-link');
        const linkTextEl = document.getElementById('tentang-link-text');

        if (!btnPemilik || !btnPenyewa || !titleEl || !descEl) return;

        if (tab === 'pemilik') {
            btnPemilik.className = 'px-4 py-1.5 rounded-full text-xs font-bold bg-[#EB2F33] text-white shadow-xs transition-all cursor-pointer';
            btnPenyewa.className = 'px-4 py-1.5 rounded-full text-xs font-bold text-slate-500 hover:text-slate-800 transition-all cursor-pointer';
            titleEl.innerText = 'Kelola venue lebih praktis dan menguntungkan.';
            descEl.innerText = 'Waktunya buat venue anda lebih dari sekadar venue. Semuanya dimulai dengan pengelolaan yang simpel, fleksibel, dan profitable lewat Garés Venue Management.';
            linkTextEl.innerText = 'Lihat Selengkapnya';
            linkEl.href = '{{ route("lapangan.index") }}';
        } else {
            btnPenyewa.className = 'px-4 py-1.5 rounded-full text-xs font-bold bg-[#2C99D6] text-white shadow-xs transition-all cursor-pointer';
            btnPemilik.className = 'px-4 py-1.5 rounded-full text-xs font-bold text-slate-500 hover:text-slate-800 transition-all cursor-pointer';
            titleEl.innerText = 'Sewa lapangan olahraga favorit tanpa ribet.';
            descEl.innerText = 'Temukan ribuan lapangan olahraga berkualitas di kotamu. Pantau jadwal real-time tiap court, booking instan, transparansi tarif tanpa biaya tersembunyi, dan nikmati E-Ticket resmi.';
            linkTextEl.innerText = 'Cari Lapangan Sekarang';
            linkEl.href = '{{ route("lapangan.index") }}';
        }
    }
</script>
@endpush

@if(isset($useRecaptcha) && $useRecaptcha)
    @push('scripts')
        <script src="https://www.google.com/recaptcha/api.js" async defer></script>
    @endpush
@endif
@endsection
