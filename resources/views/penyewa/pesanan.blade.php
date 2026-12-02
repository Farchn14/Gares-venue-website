@extends('layouts.penyewa')

@section('title', 'Pesanan & Riwayat Booking — Garés')

@section('content')
<div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-6">

    <!-- Top 3-Tab Switcher (Sesuai Wireframe: Keranjang, Pesanan, Riwayat) -->
    <div class="flex justify-center">
        <div class="inline-flex items-center p-1 rounded-full bg-slate-200/80 border border-slate-300/50 shadow-inner">
            <a href="{{ route('pesanan.index', ['tab' => 'keranjang']) }}"
               class="px-6 py-2 rounded-full text-xs sm:text-sm font-bold transition-all {{ ($activeTab ?? 'keranjang') === 'keranjang' ? 'bg-[#2C99D6] text-white shadow-md' : 'text-slate-600 hover:text-slate-900' }}">
                Keranjang
            </a>
            <a href="{{ route('pesanan.index', ['tab' => 'pesanan']) }}"
               class="px-6 py-2 rounded-full text-xs sm:text-sm font-bold transition-all {{ ($activeTab ?? 'keranjang') === 'pesanan' ? 'bg-[#2C99D6] text-white shadow-md' : 'text-slate-600 hover:text-slate-900' }}">
                Pesanan
            </a>
            <a href="{{ route('pesanan.index', ['tab' => 'riwayat']) }}"
               class="px-6 py-2 rounded-full text-xs sm:text-sm font-bold transition-all {{ ($activeTab ?? 'keranjang') === 'riwayat' ? 'bg-[#2C99D6] text-white shadow-md' : 'text-slate-600 hover:text-slate-900' }}">
                Riwayat
            </a>
        </div>
    </div>

    <!-- ========================================================= -->
    <!-- TAB 1: KERANJANG BOOKING                                  -->
    <!-- ========================================================= -->
    @if(($activeTab ?? 'keranjang') === 'keranjang')
        <div class="space-y-4">
            <!-- Header Tab -->
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-xl sm:text-2xl font-extrabold text-slate-900 tracking-tight">Keranjang Booking</h1>
                    <p class="text-xs text-slate-500 mt-0.5">Pilih jadwal yang ingin dibayar atau hapus item yang tidak diperlukan.</p>
                </div>

                <!-- Tombol Hapus Terpilih (#EB2F33) -->
                <button type="button" id="btn-hapus-keranjang" onclick="submitHapusKeranjangMassal()"
                        class="hidden items-center gap-1.5 px-4 py-2 rounded-xl bg-red-50 hover:bg-red-100 text-[#EB2F33] border border-red-200 font-bold text-xs transition-colors">
                    <i class="ri-delete-bin-line"></i>
                    <span>Hapus Terpilih</span>
                </button>
            </div>

            <!-- Form Massal Keranjang -->
            <form id="form-keranjang-massal" method="POST" action="{{ route('keranjang.hapus_massal') }}">
                @csrf
                <div class="bg-white rounded-3xl border border-slate-200/90 shadow-sm overflow-hidden">
                    <div class="responsive-table overflow-x-auto">
                        <table class="w-full text-left border-collapse text-xs sm:text-sm">
                            <thead>
                                <tr class="bg-slate-50/80 text-slate-500 font-bold uppercase text-[11px] tracking-wider border-b border-slate-200/80">
                                    <th class="p-4 pl-6 w-12 text-center">
                                        <input type="checkbox" id="check-all-keranjang" onchange="toggleSelectAllKeranjang(this)"
                                               class="w-4 h-4 rounded text-[#2C99D6] border-slate-300 focus:ring-[#2C99D6] cursor-pointer">
                                    </th>
                                    <th class="p-4">LAPANGAN & COURT</th>
                                    <th class="p-4">TANGGAL & SLOT WAKTU</th>
                                    <th class="p-4">DURASI / TARIF</th>
                                    <th class="p-4">SUBTOTAL</th>
                                    <th class="p-4 pr-6 text-center">AKSI</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 text-slate-700">
                                @forelse($keranjangItems as $item)
                                    <tr class="hover:bg-slate-50/60 transition-colors">
                                        <td class="p-4 pl-6 text-center">
                                            <input type="checkbox" name="selected_ids[]" value="{{ $item->id }}"
                                                   data-harga="{{ $item->total_harga }}"
                                                   onchange="recalculateKeranjang()"
                                                   class="item-keranjang-checkbox w-4 h-4 rounded text-[#2C99D6] border-slate-300 focus:ring-[#2C99D6] cursor-pointer">
                                        </td>
                                        <td class="p-4">
                                            <div class="flex items-center gap-3">
                                                <div class="w-12 h-12 rounded-xl bg-slate-100 overflow-hidden shrink-0 border border-slate-200">
                                                    <img src="{{ $item->lapangan->foto_court ?: 'https://images.unsplash.com/photo-1546519638-68e109498ffc?w=100&auto=format&fit=crop&q=80' }}"
                                                         alt="{{ $item->lapangan->nama_court }}" loading="lazy" decoding="async" class="w-full h-full object-cover">
                                                </div>
                                                <div>
                                                    <h4 class="font-bold text-slate-900 text-sm">{{ $item->lapangan->nama_court ?? 'Court' }}</h4>
                                                    <p class="text-[11px] text-slate-400">{{ $item->lapangan->nama_gor ?? 'GOR' }}</p>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="p-4">
                                            <p class="font-medium text-slate-800">{{ \Carbon\Carbon::parse($item->tanggal)->locale('id')->isoFormat('ddd, D MMM Y') }}</p>
                                            <p class="text-[11px] font-mono text-slate-500">{{ substr($item->jam_mulai, 0, 5) }} – {{ substr($item->jam_selesai, 0, 5) }}</p>
                                        </td>
                                        <td class="p-4 text-xs text-slate-500">
                                            60 Menit • {{ substr($item->jam_mulai, 0, 2) >= 17 ? 'Malam' : 'Siang' }}
                                        </td>
                                        <td class="p-4 font-bold text-[#2C99D6] text-sm">
                                            Rp {{ number_format($item->total_harga, 0, ',', '.') }}
                                        </td>
                                        <td class="p-4 pr-6 text-center">
                                            <button type="button" onclick="hapusSatuItem({{ $item->id }})" class="p-2 rounded-xl bg-red-50 text-[#EB2F33] hover:bg-red-100 transition-colors" title="Hapus item">
                                                <i class="ri-delete-bin-line"></i>
                                            </button>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="p-12 text-center text-slate-400">
                                            <i class="ri-shopping-cart-2-line text-4xl text-slate-300 block mb-2"></i>
                                            <span>Keranjang Anda masih kosong.</span>
                                            <a href="{{ route('lapangan.index') }}" class="block text-xs font-bold text-[#2C99D6] hover:underline mt-2">
                                                Cari Lapangan Sekarang
                                            </a>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </form>

            <!-- Bottom Summary Bar (Sesuai Wireframe Keranjang.png) -->
            @if($keranjangItems->isNotEmpty())
                <div class="bg-white rounded-3xl p-6 border border-slate-200/90 shadow-sm flex flex-col sm:flex-row items-center justify-between gap-4">
                    <div>
                        <p class="text-xs text-slate-400">Total Pembayaran (<span id="total-sesi-count">0</span> sesi)</p>
                        <p class="text-2xl font-extrabold text-[#2C99D6]" id="total-bayar-keranjang">Rp 0</p>
                    </div>
                    <button type="button" onclick="bayarKeranjangTerpilih()"
                            class="w-full sm:w-auto px-8 py-3.5 rounded-xl bg-[#2C99D6] hover:bg-[#2284bc] active:scale-95 text-white font-bold text-sm tracking-wide shadow-md shadow-sky-200 transition-all flex items-center justify-center gap-2">
                        <span>Bayar Sekarang</span>
                        <i class="ri-arrow-right-line"></i>
                    </button>
                </div>
            @endif
        </div>
    @endif

    <!-- ========================================================= -->
    <!-- TAB 2: PESANAN AKTIF (Menunggu Bayar & Terkonfirmasi)      -->
    <!-- ========================================================= -->
    @if(($activeTab ?? 'keranjang') === 'pesanan')
        <div class="space-y-4">
            <div class="bg-white rounded-3xl border border-slate-200/90 shadow-sm overflow-hidden">
                <div class="responsive-table overflow-x-auto">
                    <table class="w-full text-left border-collapse text-xs sm:text-sm">
                        <thead>
                            <tr class="bg-slate-50/80 text-slate-500 font-bold uppercase text-[11px] tracking-wider border-b border-slate-200/80">
                                <th class="p-4 pl-6">LAPANGAN & JADWAL</th>
                                <th class="p-4">STATUS</th>
                                <th class="p-4 pr-6 text-right">AKSI & KETENTUAN</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-slate-700">
                            @forelse($pesananItems as $pesanan)
                                @php
                                    $pemesanEmail = $pesanan->email_pemesan ?? $pesanan->user?->email ?? '';
                                    $webmailUrl = 'https://mail.google.com/';
                                    if (str_contains(strtolower($pemesanEmail), '@yahoo.')) {
                                        $webmailUrl = 'https://mail.yahoo.com/';
                                    } elseif (str_contains(strtolower($pemesanEmail), '@outlook.') || str_contains(strtolower($pemesanEmail), '@hotmail.')) {
                                        $webmailUrl = 'https://outlook.live.com/';
                                    }
                                    $kontakPetugasHp = $pesanan->petugas?->no_hp ?? '0811-2233-4455';
                                    $kontakPetugasClean = preg_replace('/[^0-9]/', '', $kontakPetugasHp);
                                    if (str_starts_with($kontakPetugasClean, '0')) {
                                        $kontakPetugasClean = '62' . substr($kontakPetugasClean, 1);
                                    }
                                    $isRejectable = ($pesanan->scanned_at === null && (!$pesanan->batas_reject_at || \Carbon\Carbon::now()->lessThan($pesanan->batas_reject_at)));
                                @endphp
                                <tr id="pesanan-row-{{ $pesanan->id }}" class="hover:bg-slate-50/60 transition-colors">
                                    <!-- Lapangan & Jadwal -->
                                    <td class="p-4 pl-6">
                                        <div class="flex items-center gap-3">
                                            <div class="w-14 h-14 rounded-2xl bg-slate-100 overflow-hidden shrink-0 border border-slate-200">
                                                <img src="{{ $pesanan->lapangan->foto_court ?: 'https://images.unsplash.com/photo-1546519638-68e109498ffc?w=100&auto=format&fit=crop&q=80' }}"
                                                     alt="{{ $pesanan->lapangan->nama_court }}" loading="lazy" decoding="async" class="w-full h-full object-cover">
                                            </div>
                                            <div>
                                                <h4 class="font-bold text-slate-900 text-sm">
                                                    {{ $pesanan->lapangan->nama_court ?? 'Court' }} — {{ $pesanan->lapangan->nama_gor ?? 'GOR' }}
                                                </h4>
                                                <p class="text-xs text-slate-500 mt-0.5">
                                                    {{ \Carbon\Carbon::parse($pesanan->tanggal)->locale('id')->isoFormat('ddd, D MMM') }} • {{ substr($pesanan->jam_mulai, 0, 5) }}–{{ substr($pesanan->jam_selesai, 0, 5) }} WIB
                                                </p>
                                            </div>
                                        </div>
                                    </td>

                                    <!-- Status -->
                                    <td class="p-4" id="status-cell-{{ $pesanan->id }}">
                                        @if($pesanan->status_booking === 'terkonfirmasi')
                                            @if($pesanan->scanned_at)
                                                <span class="inline-block px-3 py-1 rounded-full text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                                    Terkonfirmasi · Sudah Check-in
                                                </span>
                                                <p class="text-[11px] text-emerald-600 mt-1">Sudah check-in di venue &bull; Selamat bermain!</p>
                                            @else
                                                <span class="inline-block px-3 py-1 rounded-full text-xs font-bold bg-emerald-50 text-emerald-700">
                                                    Terkonfirmasi
                                                </span>
                                                <p class="text-[11px] text-slate-500 mt-1">Lihat dan cek email anda untuk mendapatkan e-ticket</p>
                                            @endif
                                        @elseif($pesanan->status_booking === 'menunggu' && $pesanan->status_bayar === 'lunas')
                                            <span class="inline-block px-3 py-1 rounded-full text-xs font-bold bg-sky-50 text-[#2C99D6] border border-sky-200">
                                                Menunggu Konfirmasi
                                            </span>
                                            <p class="text-[11px] text-slate-400 mt-1">menunggu konfirmasi dari petugas</p>
                                        @elseif($pesanan->status_booking === 'menunggu')
                                            <span class="inline-block px-3 py-1 rounded-full text-xs font-bold bg-amber-50 text-amber-700">
                                                Menunggu Bayar
                                            </span>
                                            <p class="text-[11px] text-slate-400 mt-1">Selesaikan sebelum waktu habis</p>
                                        @else
                                            <span class="inline-block px-3 py-1 rounded-full text-xs font-bold bg-slate-100 text-slate-700">
                                                {{ ucfirst($pesanan->status_booking) }}
                                            </span>
                                        @endif
                                    </td>

                                    <!-- Aksi & Ketentuan -->
                                    <td class="p-4 pr-6 text-right" id="action-cell-{{ $pesanan->id }}">
                                        @if($pesanan->status_booking === 'terkonfirmasi')
                                            <div class="flex flex-col sm:flex-row items-end sm:items-center justify-end gap-2 flex-wrap">
                                                <!-- Tombol Cek Email E-Ticket -->
                                                <a href="{{ $webmailUrl }}" target="_blank" rel="noopener noreferrer"
                                                   class="px-3.5 py-1.5 rounded-xl bg-sky-50 hover:bg-sky-100 text-[#0F5B85] border border-sky-200 font-bold text-xs flex items-center gap-1.5 shadow-2xs transition-colors cursor-pointer"
                                                   title="Buka kotak masuk email untuk melihat E-Ticket resmi">
                                                    <i class="ri-mail-check-line text-sm text-[#2C99D6]"></i>
                                                    <span>Cek Email E-Ticket</span>
                                                </a>

                                                <!-- Tombol Unduh PDF -->
                                                <a href="{{ route('pesanan.eticket.pdf', $pesanan->id) }}"
                                                   class="px-3.5 py-1.5 rounded-xl bg-white hover:bg-slate-50 text-slate-700 border border-slate-200 font-bold text-xs flex items-center gap-1.5 shadow-2xs transition-colors cursor-pointer"
                                                   title="Unduh E-Ticket format PDF">
                                                    <i class="ri-file-pdf-2-line text-sm text-red-500"></i>
                                                    <span>Unduh PDF</span>
                                                </a>

                                                <!-- Tombol Unduh Barcode -->
                                                <a href="{{ route('pesanan.barcode.download', $pesanan->id) }}"
                                                   class="px-3.5 py-1.5 rounded-xl bg-white hover:bg-slate-50 text-slate-700 border border-slate-200 font-bold text-xs flex items-center gap-1.5 shadow-2xs transition-colors cursor-pointer"
                                                   title="Unduh Berkas Barcode E-Ticket (SVG)">
                                                    <i class="ri-barcode-line text-sm text-[#2C99D6]"></i>
                                                    <span>Unduh Barcode</span>
                                                </a>

                                                <!-- Tombol Detail Pesanan -->
                                                <button type="button" onclick="bukaModalDetailTerkonfirmasi('{{ addslashes($pesanan->lapangan->nama_gor) }}', '{{ addslashes($pesanan->nama_pemesan) }}', '{{ addslashes($pemesanEmail ?: '-') }}', '{{ addslashes($pesanan->no_hp_pemesan ?? $pesanan->user?->no_hp ?? '-') }}', '{{ addslashes($pesanan->lapangan->nama_court) }}', '{{ \Carbon\Carbon::parse($pesanan->tanggal)->locale('id')->isoFormat('D MMMM Y') }}', '{{ substr($pesanan->jam_mulai, 0, 5) }}–{{ substr($pesanan->jam_selesai, 0, 5) }} WIB', 'Rp {{ number_format($pesanan->total_harga, 0, ',', '.') }}', '{{ $pesanan->kode_booking }}', '{{ $pesanan->kode_e_ticket }}', '{{ route('pesanan.eticket.pdf', $pesanan->id) }}', '{{ $webmailUrl }}', '{{ $kontakPetugasHp }}', '{{ route('pesanan.barcode.download', $pesanan->id) }}')"
                                                        class="px-3.5 py-1.5 rounded-xl bg-[#2C99D6] hover:bg-[#2284bc] text-white font-bold text-xs flex items-center gap-1.5 shadow-2xs transition-all cursor-pointer">
                                                    <i class="ri-file-list-3-line text-sm"></i>
                                                    <span>Detail</span>
                                                </button>

                                                <!-- Tombol WA Petugas -->
                                                <a href="https://wa.me/{{ $kontakPetugasClean }}?text=Halo%20Petugas%20Garés,%20saya%20pemesan%20tiket%20{{ $pesanan->kode_e_ticket }}" target="_blank"
                                                   class="px-3.5 py-1.5 rounded-xl bg-emerald-50 text-emerald-700 hover:bg-emerald-100 font-bold text-xs flex items-center gap-1.5 transition-colors">
                                                    <i class="ri-whatsapp-line"></i>
                                                    <span>WA Petugas</span>
                                                </a>

                                                <!-- Tombol Reject -->
                                                @if($isRejectable)
                                                    <form method="POST" action="{{ route('pesanan.reject', $pesanan->id) }}" onsubmit="return confirm('Apakah Anda yakin ingin membatalkan pesanan ini? Dana akan diproses refund.')">
                                                        @csrf
                                                        <button type="submit" class="px-3 py-1.5 rounded-xl border border-red-200 bg-red-50 text-[#EB2F33] hover:bg-red-100 font-bold text-xs transition-colors cursor-pointer">
                                                            Reject
                                                        </button>
                                                    </form>
                                                @endif
                                            </div>

                                            @if($pesanan->batas_reject_at && \Carbon\Carbon::now()->lessThan($pesanan->batas_reject_at))
                                                <p class="text-[11px] font-mono text-slate-500 mt-1.5">
                                                    Masa Reject Tersisa: {{ \Carbon\Carbon::now()->diff($pesanan->batas_reject_at)->format('%H:%I') }}
                                                </p>
                                            @endif

                                        @elseif($pesanan->status_booking === 'menunggu' && $pesanan->status_bayar === 'lunas')
                                            <!-- Menunggu Konfirmasi Petugas (Sudah Dibayar) -->
                                            <div class="flex flex-col sm:flex-row items-end sm:items-center justify-end gap-2 flex-wrap">
                                                <button type="button" onclick="bukaModalDetailPending('{{ addslashes($pesanan->lapangan->nama_gor) }}', '{{ addslashes($pesanan->nama_pemesan) }}', '{{ addslashes($pemesanEmail ?: '-') }}', '{{ addslashes($pesanan->telepon_pemesan ?? $pesanan->user?->no_hp ?? '-') }}', '{{ addslashes($pesanan->lapangan->nama_court) }}', '{{ \Carbon\Carbon::parse($pesanan->tanggal)->locale('id')->isoFormat('D MMMM Y') }}', '{{ substr($pesanan->jam_mulai, 0, 5) }}–{{ substr($pesanan->jam_selesai, 0, 5) }} WIB', 'Rp {{ number_format($pesanan->total_harga, 0, ',', '.') }}', '{{ $pesanan->kode_booking }}', '{{ $kontakPetugasHp }}')"
                                                        class="px-3.5 py-1.5 rounded-xl bg-sky-50 hover:bg-sky-100 text-[#0F5B85] border border-sky-200 font-bold text-xs flex items-center gap-1.5 shadow-2xs transition-all cursor-pointer">
                                                    <i class="ri-file-list-3-line text-sm text-[#2C99D6]"></i>
                                                    <span>Detail Pesanan</span>
                                                </button>

                                                <a href="https://wa.me/{{ $kontakPetugasClean }}?text=Halo%20Petugas%20Garés,%20saya%20telah%20membayar%20booking%20{{ $pesanan->kode_booking }}" target="_blank"
                                                   class="px-3.5 py-1.5 rounded-xl bg-emerald-50 text-emerald-700 hover:bg-emerald-100 font-bold text-xs flex items-center gap-1.5 transition-colors">
                                                    <i class="ri-whatsapp-line"></i>
                                                    <span>WA Petugas</span>
                                                </a>

                                                @if($isRejectable)
                                                    <form method="POST" action="{{ route('pesanan.reject', $pesanan->id) }}" onsubmit="return confirm('Apakah Anda yakin ingin membatalkan pesanan ini sebelum dikonfirmasi? Dana akan diproses refund.')">
                                                        @csrf
                                                        <button type="submit" class="px-3 py-1.5 rounded-xl border border-red-200 bg-red-50 text-[#EB2F33] hover:bg-red-100 font-bold text-xs transition-colors cursor-pointer">
                                                            Reject
                                                        </button>
                                                    </form>
                                                @endif
                                            </div>

                                            @if($pesanan->batas_reject_at && \Carbon\Carbon::now()->lessThan($pesanan->batas_reject_at))
                                                <p class="text-[11px] font-mono text-slate-500 mt-1.5">
                                                    Masa Reject Tersisa: {{ \Carbon\Carbon::now()->diff($pesanan->batas_reject_at)->format('%H:%I') }}
                                                </p>
                                            @endif

                                        @elseif($pesanan->status_booking === 'menunggu')
                                            <!-- Belum Bayar -->
                                            <a href="{{ route('pembayaran.proses', ['booking_ids' => $pesanan->id]) }}"
                                               class="px-5 py-2 rounded-xl bg-[#2C99D6] hover:bg-[#2284bc] text-white font-bold text-xs shadow-sm inline-block">
                                                Bayar Sekarang
                                            </a>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" class="p-12 text-center text-slate-400">
                                        <i class="ri-calendar-check-line text-4xl text-slate-300 block mb-2"></i>
                                        <span>Tidak ada pesanan aktif saat ini.</span>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <p class="text-xs text-slate-400">
                Catatan: Reject pesanan hanya berlaku selama masa countdown aktif dan barcode E-Ticket belum di-scan. Tiket hangus otomatis bila tidak datang di hari H tanpa konfirmasi ke petugas.
            </p>
        </div>
    @endif

    <!-- ========================================================= -->
    <!-- TAB 3: RIWAYAT BOOKING                                    -->
    <!-- ========================================================= -->
    @if(($activeTab ?? 'keranjang') === 'riwayat')
        <div class="space-y-4">
            <!-- Header Tab -->
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-xl sm:text-2xl font-extrabold text-slate-900 tracking-tight">Riwayat Booking</h1>
                    <p class="text-xs text-slate-500 mt-0.5">Lihat sesi yang telah selesai, pesan ulang, atau berikan ulasan.</p>
                </div>

                <!-- Tombol Hapus Terpilih (#EB2F33) -->
                <button type="button" id="btn-hapus-riwayat" onclick="submitHapusRiwayatMassal()"
                        class="hidden items-center gap-1.5 px-4 py-2 rounded-xl bg-red-50 hover:bg-red-100 text-[#EB2F33] border border-red-200 font-bold text-xs transition-colors">
                    <i class="ri-delete-bin-line"></i>
                    <span>Hapus Terpilih</span>
                </button>
            </div>

            <!-- Form Massal Riwayat -->
            <form id="form-riwayat-massal" method="POST" action="{{ route('riwayat.hapus_massal') }}">
                @csrf
                <div class="bg-white rounded-3xl border border-slate-200/90 shadow-sm overflow-hidden">
                    <div class="responsive-table overflow-x-auto">
                        <table class="w-full text-left border-collapse text-xs sm:text-sm">
                            <thead>
                                <tr class="bg-slate-50/80 text-slate-500 font-bold uppercase text-[11px] tracking-wider border-b border-slate-200/80">
                                    <th class="p-4 pl-6 w-12 text-center">
                                        <input type="checkbox" id="check-all-riwayat" onchange="toggleSelectAllRiwayat(this)"
                                               class="w-4 h-4 rounded text-[#2C99D6] border-slate-300 focus:ring-[#2C99D6] cursor-pointer">
                                    </th>
                                    <th class="p-4">LAPANGAN & COURT</th>
                                    <th class="p-4">TANGGAL & JAM</th>
                                    <th class="p-4">STATUS</th>
                                    <th class="p-4">NOMINAL</th>
                                    <th class="p-4 pr-6 text-right">AKSI</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 text-slate-700">
                                @forelse($riwayatItems as $riwayat)
                                    <tr class="hover:bg-slate-50/60 transition-colors">
                                        <td class="p-4 pl-6 text-center">
                                            <input type="checkbox" name="selected_ids[]" value="{{ $riwayat->id }}"
                                                   onchange="toggleHapusRiwayatButton()"
                                                   class="item-riwayat-checkbox w-4 h-4 rounded text-[#2C99D6] border-slate-300 focus:ring-[#2C99D6] cursor-pointer">
                                        </td>
                                        <td class="p-4">
                                            <div class="flex items-center gap-3">
                                                <div class="w-12 h-12 rounded-xl bg-slate-100 overflow-hidden shrink-0 border border-slate-200">
                                                    <img src="{{ $riwayat->lapangan->foto_court ?: 'https://images.unsplash.com/photo-1546519638-68e109498ffc?w=100&auto=format&fit=crop&q=80' }}"
                                                         alt="{{ $riwayat->lapangan->nama_court }}" loading="lazy" decoding="async" class="w-full h-full object-cover">
                                                </div>
                                                <div>
                                                    <h4 class="font-bold text-slate-900 text-sm">{{ $riwayat->lapangan->nama_court ?? 'Court' }}</h4>
                                                    <p class="text-[11px] text-slate-400">{{ $riwayat->lapangan->nama_gor ?? 'GOR' }}</p>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="p-4">
                                            <p class="font-medium text-slate-800">{{ \Carbon\Carbon::parse($riwayat->tanggal)->format('d M Y') }}</p>
                                            <p class="text-[11px] font-mono text-slate-500">{{ substr($riwayat->jam_mulai, 0, 5) }} – {{ substr($riwayat->jam_selesai, 0, 5) }}</p>
                                        </td>
                                        <td class="p-4">
                                            <span class="inline-block px-3 py-1 rounded-full text-xs font-bold
                                                {{ $riwayat->status_booking === 'selesai' ? 'bg-emerald-50 text-emerald-700' : '' }}
                                                {{ $riwayat->status_booking === 'dibatalkan' ? 'bg-red-50 text-[#EB2F33]' : '' }}
                                                {{ $riwayat->status_booking === 'hangus' ? 'bg-slate-100 text-slate-500' : '' }}
                                            ">
                                                {{ ucfirst($riwayat->status_booking) }}
                                            </span>
                                        </td>
                                        <td class="p-4 font-bold text-slate-800 text-sm">
                                            Rp {{ number_format($riwayat->total_harga, 0, ',', '.') }}
                                        </td>
                                        <td class="p-4 pr-6 text-right space-x-1.5">
                                            @if(in_array($riwayat->status_booking, ['selesai', 'terkonfirmasi']))
                                                <!-- Unduh PDF E-Ticket -->
                                                <a href="{{ route('pesanan.eticket.pdf', $riwayat->id) }}"
                                                   class="px-3.5 py-1.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 font-bold text-xs inline-flex items-center gap-1.5 shadow-2xs transition-colors"
                                                   title="Unduh Dokumen E-Ticket PDF">
                                                    <i class="ri-file-pdf-2-line text-sm text-red-500"></i>
                                                    <span>Unduh PDF</span>
                                                </a>

                                                <!-- Unduh Barcode E-Ticket -->
                                                <a href="{{ route('pesanan.barcode.download', $riwayat->id) }}"
                                                   class="px-3.5 py-1.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 font-bold text-xs inline-flex items-center gap-1.5 shadow-2xs transition-colors"
                                                   title="Unduh Berkas Barcode E-Ticket (SVG)">
                                                    <i class="ri-barcode-line text-sm text-[#2C99D6]"></i>
                                                    <span>Unduh Barcode</span>
                                                </a>
                                            @endif

                                            <!-- Tombol Pesan Lagi -->
                                            <a href="{{ route('lapangan.show', $riwayat->lapangan_id) }}"
                                               class="px-3.5 py-1.5 rounded-xl bg-[#2C99D6] hover:bg-[#2284bc] text-white font-bold text-xs inline-block shadow-sm">
                                                Pesan Lagi
                                            </a>

                                            <!-- Tombol Ulasan (Hanya jika Selesai) -->
                                            @if($riwayat->status_booking === 'selesai')
                                                <button type="button" onclick="bukaModalUlasan({{ $riwayat->id }}, '{{ $riwayat->lapangan->nama_court }}', {{ $riwayat->rating ?? 5 }}, '{{ addslashes($riwayat->ulasan ?? '') }}')"
                                                        class="px-3.5 py-1.5 rounded-xl border border-sky-200 bg-sky-50 text-[#2C99D6] hover:bg-sky-100 font-bold text-xs transition-colors">
                                                    {{ $riwayat->rating ? 'Edit Ulasan' : 'Ulasan' }}
                                                </button>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="p-12 text-center text-slate-400">
                                            <i class="ri-history-line text-4xl text-slate-300 block mb-2"></i>
                                            <span>Belum ada riwayat pesanan.</span>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
                @if($riwayatItems instanceof \Illuminate\Pagination\Paginator && $riwayatItems->hasPages())
                    <nav class="mt-4 flex justify-center" aria-label="Halaman riwayat booking">
                        {{ $riwayatItems->onEachSide(0)->links() }}
                    </nav>
                @endif
            </form>
        </div>
    @endif

</div>

<!-- ========================================================= -->
<!-- MODAL DETAIL PESANAN TERKONFIRMASI (Tanpa Barcode di Web) -->
<!-- ========================================================= -->
<div id="modal-detail-terkonfirmasi" class="hidden fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs animate-fade-in">
    <div class="bg-white rounded-3xl p-6 sm:p-7 max-w-md w-full shadow-2xl border border-slate-200 space-y-4 max-h-[90vh] overflow-y-auto">
        <div class="flex items-center justify-between pb-3 border-b border-slate-100">
            <div class="flex items-center gap-2">
                <div class="w-8 h-8 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-lg">
                    <i class="ri-checkbox-circle-fill"></i>
                </div>
                <div>
                    <h3 class="text-sm font-extrabold text-slate-900">Detail Pesanan Terkonfirmasi</h3>
                    <p class="text-[11px] text-slate-400">Kode Booking: <span id="conf-kode-booking" class="font-mono font-bold text-slate-700">-</span></p>
                </div>
            </div>
            <button type="button" onclick="tutupModalDetailTerkonfirmasi()" class="text-slate-400 hover:text-slate-700 p-1 rounded-lg">
                <i class="ri-close-line text-xl"></i>
            </button>
        </div>

        <!-- Banner Info E-Ticket via Email -->
        <div class="p-3.5 rounded-2xl bg-emerald-50/80 border border-emerald-200 flex items-start gap-2.5 text-xs text-emerald-900">
            <i class="ri-mail-check-line text-lg text-emerald-600 shrink-0 mt-0.5"></i>
            <div>
                <span class="font-bold block text-emerald-800">E-Ticket &amp; Barcode Terkirim ke Email</span>
                <p class="text-[11px] text-emerald-700 leading-relaxed mt-0.5">
                    Barcode / QR Code resmi untuk pemindaian telah dikirimkan ke email Anda. Silakan tunjukkan barcode dari email kepada petugas venue saat check-in.
                </p>
            </div>
        </div>

        <!-- Rincian Pemesan & Venue -->
        <div class="text-xs text-slate-600 space-y-2.5 bg-slate-50/70 p-4 rounded-2xl border border-slate-100">
            <div class="flex justify-between border-b border-slate-200/60 pb-1.5">
                <span class="text-slate-400 font-medium">Kode E-Ticket:</span>
                <span class="font-mono font-bold text-[#2C99D6]" id="conf-kode-eticket">-</span>
            </div>
            <div class="flex justify-between border-b border-slate-200/60 pb-1.5">
                <span class="text-slate-400 font-medium">Nama GOR / Venue:</span>
                <span class="font-bold text-slate-900 text-right" id="conf-venue-name">-</span>
            </div>
            <div class="flex justify-between border-b border-slate-200/60 pb-1.5">
                <span class="text-slate-400 font-medium">Court / Lapangan:</span>
                <span class="font-bold text-[#0F5B85]" id="conf-court-name">-</span>
            </div>
            <div class="flex justify-between border-b border-slate-200/60 pb-1.5">
                <span class="text-slate-400 font-medium">Nama Pemesan:</span>
                <span class="font-bold text-slate-800" id="conf-nama-pemesan">-</span>
            </div>
            <div class="flex justify-between border-b border-slate-200/60 pb-1.5">
                <span class="text-slate-400 font-medium">Email Pemesan:</span>
                <span class="font-bold text-slate-800" id="conf-email-pemesan">-</span>
            </div>
            <div class="flex justify-between border-b border-slate-200/60 pb-1.5">
                <span class="text-slate-400 font-medium">No. Telepon:</span>
                <span class="font-bold text-slate-800" id="conf-telepon-pemesan">-</span>
            </div>
            <div class="flex justify-between border-b border-slate-200/60 pb-1.5">
                <span class="text-slate-400 font-medium">Jadwal Sesi:</span>
                <span class="font-bold text-slate-800 text-right" id="conf-jadwal-sesi">-</span>
            </div>
            <div class="flex justify-between pt-0.5">
                <span class="text-slate-400 font-medium">Total Pembayaran:</span>
                <span class="font-extrabold text-[#2C99D6] text-sm" id="conf-total-bayar">-</span>
            </div>
        </div>

        <!-- Kontak Petugas & CS Garés -->
        <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-200 text-xs text-slate-600 flex items-center justify-between">
            <div>
                <span class="text-[10px] text-slate-400 block font-medium uppercase tracking-wider">Bantuan Venue / Darurat</span>
                <span class="font-bold text-slate-800">Petugas: <span id="conf-kontak-petugas">0811-2233-4455</span></span>
                <span class="text-[11px] text-slate-500 block">CS Garés: 0811-2233-4455 &bull; cs@gares.id</span>
            </div>
            <a id="conf-link-wa-petugas" href="https://wa.me/6281122334455" target="_blank"
               class="px-3 py-1.5 rounded-xl bg-emerald-500 hover:bg-emerald-600 text-white font-bold text-xs inline-flex items-center gap-1 shadow-2xs transition-colors">
                <i class="ri-whatsapp-line"></i> Hubungi
            </a>
        </div>

        <!-- Tombol Aksi Cepat Cek Email, Unduh PDF, & Unduh Barcode -->
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-2 pt-1">
            <a id="conf-btn-webmail" href="https://mail.google.com/" target="_blank" rel="noopener noreferrer"
               class="py-2.5 px-3 rounded-xl bg-[#2C99D6] hover:bg-[#2284bc] text-white text-xs font-bold flex items-center justify-center gap-1.5 shadow-2xs transition-colors">
                <i class="ri-mail-open-line text-sm"></i>
                <span>Cek Email</span>
            </a>
            <a id="conf-btn-pdf" href="#"
               class="py-2.5 px-3 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-bold flex items-center justify-center gap-1.5 transition-colors">
                <i class="ri-file-pdf-2-line text-sm text-red-500"></i>
                <span>Unduh PDF</span>
            </a>
            <a id="conf-btn-barcode" href="#"
               class="py-2.5 px-3 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-bold flex items-center justify-center gap-1.5 transition-colors">
                <i class="ri-barcode-line text-sm text-[#2C99D6]"></i>
                <span>Unduh Barcode</span>
            </a>
        </div>

        <div class="flex items-center justify-end gap-2 pt-1">
            <button type="button" onclick="tutupModalDetailTerkonfirmasi()" class="w-full py-2.5 rounded-xl border border-slate-200 text-xs font-bold text-slate-600 hover:bg-slate-50 transition-colors cursor-pointer">
                Tutup
            </button>
        </div>
    </div>
</div>

<!-- ========================================================= -->
<!-- MODAL NOTIFIKASI REALTIME BOOKING DIKONFIRMASI           -->
<!-- ========================================================= -->
<div id="modal-notif-konfirmasi" class="hidden fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs animate-fade-in">
    <div class="bg-white rounded-3xl p-6 sm:p-7 max-w-md w-full shadow-2xl border border-slate-200 space-y-4 max-h-[90vh] overflow-y-auto">
        <div class="flex items-center justify-between pb-3 border-b border-slate-100">
            <div class="flex items-center gap-2.5">
                <div class="w-10 h-10 rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-xl shrink-0">
                    <i class="ri-checkbox-circle-fill"></i>
                </div>
                <div>
                    <h3 class="text-sm font-extrabold text-slate-900">Pesanan Telah Dikonfirmasi! 🎉</h3>
                    <p class="text-[11px] text-slate-400">Petugas telah memvalidasi jadwal booking Anda</p>
                </div>
            </div>
            <button type="button" onclick="tutupModalNotifKonfirmasi()" class="text-slate-400 hover:text-slate-700 p-1 rounded-lg cursor-pointer">
                <i class="ri-close-line text-xl"></i>
            </button>
        </div>

        <!-- Banner Info E-Ticket -->
        <div class="p-4 rounded-2xl bg-sky-50/80 border border-sky-200/80 space-y-2 text-xs">
            <div class="flex items-start gap-2.5 text-sky-900">
                <i class="ri-mail-send-line text-xl text-[#2C99D6] shrink-0 mt-0.5"></i>
                <div>
                    <span class="font-bold block text-slate-900">E-Ticket &amp; Barcode Terkirim ke Email</span>
                    <p class="text-[11px] text-slate-600 leading-relaxed mt-1">
                        E-Ticket beserta Barcode/QR Code resmi dan lampiran PDF telah otomatis dikirimkan ke email <span id="notif-user-email" class="font-bold text-[#0F5B85]">-</span>. Silakan buka email Anda untuk memeriksa tiket.
                    </p>
                </div>
            </div>
        </div>

        <!-- Rincian Pesanan Singkat -->
        <div class="text-xs text-slate-600 space-y-2 bg-slate-50/70 p-4 rounded-2xl border border-slate-100">
            <div class="flex justify-between border-b border-slate-200/60 pb-1.5">
                <span class="text-slate-400 font-medium">Venue:</span>
                <span class="font-bold text-slate-900 text-right" id="notif-venue-name">-</span>
            </div>
            <div class="flex justify-between border-b border-slate-200/60 pb-1.5">
                <span class="text-slate-400 font-medium">Court:</span>
                <span class="font-bold text-[#0F5B85]" id="notif-court-name">-</span>
            </div>
            <div class="flex justify-between border-b border-slate-200/60 pb-1.5">
                <span class="text-slate-400 font-medium">Jadwal:</span>
                <span class="font-bold text-slate-800 text-right" id="notif-jadwal-sesi">-</span>
            </div>
            <div class="flex justify-between border-b border-slate-200/60 pb-1.5">
                <span class="text-slate-400 font-medium">Kode E-Ticket:</span>
                <span class="font-mono font-bold text-[#2C99D6]" id="notif-kode-eticket">-</span>
            </div>
            <div class="flex justify-between pt-0.5">
                <span class="text-slate-400 font-medium">Kontak Petugas:</span>
                <span class="font-bold text-emerald-700" id="notif-kontak-petugas">0811-2233-4455</span>
            </div>
        </div>

        <!-- Action Buttons -->
        <div class="space-y-2 pt-1">
            <a id="notif-link-webmail" href="https://mail.google.com/" target="_blank" rel="noopener noreferrer"
               class="w-full py-3 px-4 rounded-2xl bg-[#2C99D6] hover:bg-[#2284bc] text-white text-xs font-bold flex items-center justify-center gap-2 shadow-sm transition-all cursor-pointer">
                <i class="ri-mail-open-line text-base"></i>
                <span>Cek &amp; Lihat E-Ticket Mu Sekarang</span>
            </a>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                <a id="notif-link-pdf" href="#"
                   class="py-2.5 px-3 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-bold flex items-center justify-center gap-1.5 transition-colors">
                    <i class="ri-file-pdf-2-line text-sm text-red-500"></i>
                    <span>Unduh PDF</span>
                </a>
                <a id="notif-link-barcode" href="#"
                   class="py-2.5 px-3 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-bold flex items-center justify-center gap-1.5 transition-colors">
                    <i class="ri-barcode-line text-sm text-[#2C99D6]"></i>
                    <span>Unduh Barcode</span>
                </a>
                <a id="notif-link-wa" href="https://wa.me/6281122334455" target="_blank"
                   class="py-2.5 px-3 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-emerald-700 text-xs font-bold flex items-center justify-center gap-1.5 transition-colors">
                    <i class="ri-whatsapp-line text-sm"></i>
                    <span>WA Petugas</span>
                </a>
            </div>

            <p class="text-[11px] text-center text-slate-400 pt-1">
                Kendala tiket? Hubungi CS Garés: <strong>0811-2233-4455</strong> / <strong>cs@gares.id</strong>
            </p>

            <button type="button" onclick="tutupModalNotifKonfirmasi()"
                    class="w-full py-2 rounded-xl text-xs font-semibold text-slate-500 hover:text-slate-700 transition-colors cursor-pointer">
                Nanti Saja
            </button>
        </div>
    </div>
</div>

<!-- ========================================================= -->
<!-- MODAL DETAIL PESANAN (Menunggu Approval, Tanpa Barcode)   -->
<!-- ========================================================= -->
<div id="modal-detail-pending" class="hidden fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs animate-fade-in">
    <div class="bg-white rounded-3xl p-6 sm:p-7 max-w-md w-full shadow-2xl border border-slate-200 space-y-4 max-h-[90vh] overflow-y-auto">
        <div class="flex items-center justify-between pb-3 border-b border-slate-100">
            <div class="flex items-center gap-2">
                <div class="w-8 h-8 rounded-xl bg-sky-50 text-[#2C99D6] flex items-center justify-center text-lg">
                    <i class="ri-file-list-3-line"></i>
                </div>
                <div>
                    <h3 class="text-sm font-bold text-slate-900">Detail Pesanan</h3>
                    <p class="text-[10px] text-slate-400 font-mono" id="pending-kode-booking">GRS-XXXXX</p>
                </div>
            </div>
            <button type="button" onclick="tutupModalDetailPending()" class="w-8 h-8 rounded-full hover:bg-slate-100 text-slate-400 hover:text-slate-700 flex items-center justify-center transition-colors cursor-pointer">
                <i class="ri-close-line text-xl"></i>
            </button>
        </div>

        <!-- Banner Info Menunggu Konfirmasi -->
        <div class="p-3.5 rounded-2xl bg-amber-50/70 border border-amber-200/80 flex items-start gap-2.5 text-xs text-amber-900">
            <i class="ri-time-line text-base text-amber-600 shrink-0 mt-0.5"></i>
            <div>
                <span class="font-bold block text-amber-800">Menunggu Konfirmasi Petugas</span>
                <p class="text-[11px] text-amber-700 leading-relaxed mt-0.5">
                    Pembayaran Anda telah lunas dan sedang menunggu persetujuan petugas venue. E-Ticket & kode QR resmi akan otomatis terbit setelah disetujui.
                </p>
            </div>
        </div>

        <!-- Rincian Pemesan & Venue -->
        <div class="text-xs text-slate-600 space-y-2.5 bg-slate-50/70 p-4 rounded-2xl border border-slate-100">
            <div class="flex justify-between border-b border-slate-200/60 pb-1.5">
                <span class="text-slate-400 font-medium">Nama GOR / Venue:</span>
                <span class="font-bold text-slate-900 text-right" id="pending-venue-name">-</span>
            </div>
            <div class="flex justify-between border-b border-slate-200/60 pb-1.5">
                <span class="text-slate-400 font-medium">Nama Pemesan:</span>
                <span class="font-bold text-slate-800" id="pending-nama-pemesan">-</span>
            </div>
            <div class="flex justify-between border-b border-slate-200/60 pb-1.5">
                <span class="text-slate-400 font-medium">Email:</span>
                <span class="font-bold text-slate-800" id="pending-email-pemesan">-</span>
            </div>
            <div class="flex justify-between border-b border-slate-200/60 pb-1.5">
                <span class="text-slate-400 font-medium">No. Telepon:</span>
                <span class="font-bold text-slate-800" id="pending-telepon-pemesan">-</span>
            </div>
            <div class="flex justify-between border-b border-slate-200/60 pb-1.5">
                <span class="text-slate-400 font-medium">Court / Lapangan:</span>
                <span class="font-bold text-[#0F5B85]" id="pending-court-name">-</span>
            </div>
            <div class="flex justify-between border-b border-slate-200/60 pb-1.5">
                <span class="text-slate-400 font-medium">Jadwal Sesi:</span>
                <span class="font-bold text-slate-800 text-right" id="pending-jadwal-sesi">-</span>
            </div>
            <div class="flex justify-between pt-0.5">
                <span class="text-slate-400 font-medium">Total Pembayaran:</span>
                <span class="font-extrabold text-[#2C99D6] text-sm" id="pending-total-bayar">-</span>
            </div>
        </div>

        <!-- Kontak Petugas & CS Garés -->
        <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-200 text-xs text-slate-600 flex items-center justify-between">
            <div>
                <span class="text-[10px] text-slate-400 block font-medium uppercase tracking-wider">Bantuan Venue / Darurat</span>
                <span class="font-bold text-slate-800">Petugas: <span id="pending-kontak-petugas">0811-2233-4455</span></span>
                <span class="text-[11px] text-slate-500 block">CS Garés: 0811-2233-4455 &bull; cs@gares.id</span>
            </div>
            <a id="pending-link-wa-petugas" href="https://wa.me/6281122334455" target="_blank"
               class="px-3 py-1.5 rounded-xl bg-emerald-500 hover:bg-emerald-600 text-white font-bold text-xs inline-flex items-center gap-1 shadow-2xs transition-colors">
                <i class="ri-whatsapp-line"></i> Hubungi
            </a>
        </div>

        <div class="flex items-center justify-end gap-2 pt-2">
            <button type="button" onclick="tutupModalDetailPending()" class="w-full py-2.5 rounded-xl border border-slate-200 text-xs font-bold text-slate-600 hover:bg-slate-50 transition-colors cursor-pointer">
                Tutup
            </button>
        </div>
    </div>
</div>

<!-- ========================================================= -->
<!-- MODAL ULASAN (Form Rating & Komentar)                    -->
<!-- ========================================================= -->
<div id="modal-ulasan" class="hidden fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm animate-fade-in">
    <div class="bg-white rounded-3xl p-6 sm:p-8 max-w-md w-full shadow-2xl border border-slate-200 space-y-4">
        <div class="flex items-center justify-between pb-2 border-b border-slate-100">
            <h3 class="text-base font-bold text-slate-900">Berikan Ulasan & Rating</h3>
            <button type="button" onclick="tutupModalUlasan()" class="text-slate-400 hover:text-slate-700">
                <i class="ri-close-line text-2xl"></i>
            </button>
        </div>

        <form id="form-ulasan-action" method="POST" class="space-y-4">
            @csrf
            <div>
                <p class="text-xs text-slate-500 mb-1">Lapangan: <span id="ulasan-court-name" class="font-bold text-slate-800"></span></p>
                <label class="block text-xs font-bold text-slate-700 mb-2">Nilai Kepuasan (1 s.d. 5)</label>
                <div class="flex items-center gap-2">
                    <select name="rating" id="ulasan-rating-input" class="w-full px-3 py-2.5 rounded-xl border border-slate-200 text-sm font-bold text-slate-800 focus:outline-none focus:border-[#2C99D6]">
                        <option value="5">5.0 — Sangat Bagus & Bersih</option>
                        <option value="4">4.0 — Bagus</option>
                        <option value="3">3.0 — Cukup</option>
                        <option value="2">2.0 — Kurang Memuaskan</option>
                        <option value="1">1.0 — Buruk</option>
                    </select>
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1.5">Komentar & Pengalaman Bermain</label>
                <textarea name="ulasan" id="ulasan-text-input" rows="3" required placeholder="Bagaimana kondisi lantai court, lampu, dan pelayanan petugas venue?"
                          class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-xs sm:text-sm text-slate-800 placeholder-slate-400 focus:outline-none focus:border-[#2C99D6] resize-none"></textarea>
            </div>

            <div class="flex items-center justify-end gap-2 pt-2">
                <button type="button" onclick="tutupModalUlasan()" class="px-4 py-2 rounded-xl border border-slate-200 text-xs font-semibold text-slate-600 hover:bg-slate-50">
                    Batal
                </button>
                <button type="submit" class="px-5 py-2 rounded-xl bg-[#2C99D6] hover:bg-[#2284bc] text-white text-xs font-bold shadow-md shadow-sky-200">
                    Kirim Ulasan
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Form Helper Hapus Satu Item Keranjang -->
<form id="form-hapus-satu" method="POST" class="hidden">
    @csrf
    @method('DELETE')
</form>

<script>
    function toggleSelectAllKeranjang(mainCheckbox) {
        const checkboxes = document.querySelectorAll('.item-keranjang-checkbox');
        checkboxes.forEach(cb => cb.checked = mainCheckbox.checked);
        recalculateKeranjang();
    }

    function recalculateKeranjang() {
        const checked = document.querySelectorAll('.item-keranjang-checkbox:checked');
        const btnHapus = document.getElementById('btn-hapus-keranjang');
        const countSpan = document.getElementById('total-sesi-count');
        const totalSpan = document.getElementById('total-bayar-keranjang');

        let total = 0;
        checked.forEach(cb => {
            total += parseFloat(cb.getAttribute('data-harga') || 0);
        });

        if (countSpan) countSpan.innerText = checked.length;
        if (totalSpan) totalSpan.innerText = 'Rp ' + total.toLocaleString('id-ID');

        if (btnHapus) {
            if (checked.length > 0) {
                btnHapus.classList.remove('hidden');
                btnHapus.classList.add('inline-flex');
            } else {
                btnHapus.classList.add('hidden');
                btnHapus.classList.remove('inline-flex');
            }
        }
    }

    function hapusSatuItem(bookingId) {
        if (confirm('Hapus item ini dari keranjang?')) {
            const form = document.getElementById('form-hapus-satu');
            form.action = '/keranjang/' + bookingId;
            form.submit();
        }
    }

    function submitHapusKeranjangMassal() {
        if (confirm('Hapus seluruh item terpilih dari keranjang?')) {
            document.getElementById('form-keranjang-massal').submit();
        }
    }

    function bayarKeranjangTerpilih() {
        const checked = document.querySelectorAll('.item-keranjang-checkbox:checked');
        if (checked.length === 0) {
            alert('Silakan centang minimal satu jadwal di keranjang untuk dibayar.');
            return;
        }
        const ids = Array.from(checked).map(cb => cb.value).join(',');
        window.location.href = "{{ route('pembayaran.proses') }}?booking_ids=" + ids;
    }

    // Riwayat Helper
    function toggleSelectAllRiwayat(mainCheckbox) {
        const checkboxes = document.querySelectorAll('.item-riwayat-checkbox');
        checkboxes.forEach(cb => cb.checked = mainCheckbox.checked);
        toggleHapusRiwayatButton();
    }

    function toggleHapusRiwayatButton() {
        const checked = document.querySelectorAll('.item-riwayat-checkbox:checked');
        const btn = document.getElementById('btn-hapus-riwayat');
        if (btn) {
            if (checked.length > 0) {
                btn.classList.remove('hidden');
                btn.classList.add('inline-flex');
            } else {
                btn.classList.add('hidden');
                btn.classList.remove('inline-flex');
            }
        }
    }

    function submitHapusRiwayatMassal() {
        if (confirm('Hapus data riwayat terpilih?')) {
            document.getElementById('form-riwayat-massal').submit();
        }
    }

    // Modal Detail Pesanan Pending
    function bukaModalDetailPending(gor, pemesan, email, telepon, court, tanggal, jam, total, kodeBooking, kontakPetugas) {
        document.getElementById('pending-venue-name').innerText = gor;
        document.getElementById('pending-nama-pemesan').innerText = pemesan;
        document.getElementById('pending-email-pemesan').innerText = email;
        document.getElementById('pending-telepon-pemesan').innerText = telepon;
        document.getElementById('pending-court-name').innerText = court;
        document.getElementById('pending-jadwal-sesi').innerText = tanggal + ' • ' + jam;
        document.getElementById('pending-total-bayar').innerText = total;
        document.getElementById('pending-kode-booking').innerText = kodeBooking;

        if (kontakPetugas) {
            const span = document.getElementById('pending-kontak-petugas');
            if (span) span.innerText = kontakPetugas;
            let cleanHp = kontakPetugas.replace(/[^0-9]/g, '');
            if (cleanHp.startsWith('0')) cleanHp = '62' + cleanHp.substring(1);
            const linkWa = document.getElementById('pending-link-wa-petugas');
            if (linkWa) linkWa.href = 'https://wa.me/' + cleanHp + '?text=Halo%20Petugas%20Garés,%20booking%20' + kodeBooking;
        }

        const modal = document.getElementById('modal-detail-pending');
        if (modal) modal.classList.remove('hidden');
    }

    function tutupModalDetailPending() {
        const modal = document.getElementById('modal-detail-pending');
        if (modal) modal.classList.add('hidden');
    }

    // Modal Detail Pesanan Terkonfirmasi (Tanpa Barcode di Web)
    function bukaModalDetailTerkonfirmasi(gor, pemesan, email, telepon, court, tanggal, jam, total, kodeBooking, kodeEticket, pdfUrl, webmailUrl, kontakPetugas, barcodeUrl) {
        document.getElementById('conf-venue-name').innerText = gor;
        document.getElementById('conf-nama-pemesan').innerText = pemesan;
        document.getElementById('conf-email-pemesan').innerText = email;
        document.getElementById('conf-telepon-pemesan').innerText = telepon;
        document.getElementById('conf-court-name').innerText = court;
        document.getElementById('conf-jadwal-sesi').innerText = tanggal + ' • ' + jam;
        document.getElementById('conf-total-bayar').innerText = total;
        document.getElementById('conf-kode-booking').innerText = kodeBooking;
        document.getElementById('conf-kode-eticket').innerText = kodeEticket || kodeBooking;

        if (pdfUrl) {
            const btnPdf = document.getElementById('conf-btn-pdf');
            if (btnPdf) btnPdf.href = pdfUrl;
        }
        const btnBarcode = document.getElementById('conf-btn-barcode');
        if (btnBarcode) {
            btnBarcode.href = barcodeUrl || (pdfUrl ? pdfUrl.replace('/e-ticket/pdf', '/barcode') : '#');
        }
        if (webmailUrl) {
            const btnMail = document.getElementById('conf-btn-webmail');
            if (btnMail) btnMail.href = webmailUrl;
        }
        if (kontakPetugas) {
            const spanPetugas = document.getElementById('conf-kontak-petugas');
            if (spanPetugas) spanPetugas.innerText = kontakPetugas;
            let cleanHp = kontakPetugas.replace(/[^0-9]/g, '');
            if (cleanHp.startsWith('0')) cleanHp = '62' + cleanHp.substring(1);
            const waPetugas = document.getElementById('conf-link-wa-petugas');
            if (waPetugas) waPetugas.href = 'https://wa.me/' + cleanHp + '?text=Halo%20Petugas%20Garés,%20tiket%20' + (kodeEticket || kodeBooking);
        }

        const modal = document.getElementById('modal-detail-terkonfirmasi');
        if (modal) modal.classList.remove('hidden');
    }

    function tutupModalDetailTerkonfirmasi() {
        const modal = document.getElementById('modal-detail-terkonfirmasi');
        if (modal) modal.classList.add('hidden');
    }

    // Modal Realtime Notifikasi Konfirmasi
    function tampilkanModalNotifKonfirmasi(b) {
        document.getElementById('notif-venue-name').innerText = b.nama_gor;
        document.getElementById('notif-court-name').innerText = b.nama_court;
        document.getElementById('notif-jadwal-sesi').innerText = b.tanggal_formatted + ' • ' + b.jam_sesi;
        document.getElementById('notif-kode-eticket').innerText = b.kode_e_ticket || b.kode_booking;
        document.getElementById('notif-user-email').innerText = b.email_pemesan || 'Email Anda';
        document.getElementById('notif-kontak-petugas').innerText = b.kontak_petugas;

        document.getElementById('notif-link-webmail').href = b.webmail_url;
        document.getElementById('notif-link-pdf').href = b.pdf_url;
        const notifBarcode = document.getElementById('notif-link-barcode');
        if (notifBarcode) {
            notifBarcode.href = b.barcode_url || (b.pdf_url ? b.pdf_url.replace('/e-ticket/pdf', '/barcode') : '#');
        }
        let cleanHp = (b.kontak_petugas || '6281122334455').replace(/[^0-9]/g, '');
        if (cleanHp.startsWith('0')) cleanHp = '62' + cleanHp.substring(1);
        document.getElementById('notif-link-wa').href = 'https://wa.me/' + cleanHp + '?text=Halo%20Petugas%20Garés,%20saya%20pemesan%20tiket%20' + (b.kode_e_ticket || b.kode_booking);

        const modal = document.getElementById('modal-notif-konfirmasi');
        if (modal) modal.classList.remove('hidden');
    }

    function tutupModalNotifKonfirmasi() {
        const modal = document.getElementById('modal-notif-konfirmasi');
        if (modal) modal.classList.add('hidden');
    }

    // State pesanan aktif untuk deteksi transisi realtime
    window.knownBookingStates = {
        @foreach($pesananItems as $p)
            {{ $p->id }}: '{{ $p->status_booking }}',
        @endforeach
    };

    function perbaruiBarisPesananDOM(b) {
        const statusCell = document.getElementById('status-cell-' + b.id);
        const actionCell = document.getElementById('action-cell-' + b.id);
        if (!statusCell || !actionCell) return;

        if (b.status_booking === 'terkonfirmasi') {
            if (b.is_scanned) {
                statusCell.innerHTML = `
                    <span class="inline-block px-3 py-1 rounded-full text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                        Terkonfirmasi · Sudah Check-in
                    </span>
                    <p class="text-[11px] text-emerald-600 mt-1">Sudah check-in di venue &bull; Selamat bermain!</p>
                `;
            } else {
                statusCell.innerHTML = `
                    <span class="inline-block px-3 py-1 rounded-full text-xs font-bold bg-emerald-50 text-emerald-700">
                        Terkonfirmasi
                    </span>
                    <p class="text-[11px] text-slate-500 mt-1">Lihat dan cek email anda untuk mendapatkan e-ticket</p>
                `;
            }

            let cleanHp = (b.kontak_petugas || '6281122334455').replace(/[^0-9]/g, '');
            if (cleanHp.startsWith('0')) cleanHp = '62' + cleanHp.substring(1);

            actionCell.innerHTML = `
                <div class="flex flex-col sm:flex-row items-end sm:items-center justify-end gap-2 flex-wrap">
                    <a href="${b.webmail_url}" target="_blank" rel="noopener noreferrer"
                       class="px-3.5 py-1.5 rounded-xl bg-sky-50 hover:bg-sky-100 text-[#0F5B85] border border-sky-200 font-bold text-xs flex items-center gap-1.5 shadow-2xs transition-colors cursor-pointer"
                       title="Buka kotak masuk email untuk melihat E-Ticket resmi">
                        <i class="ri-mail-check-line text-sm text-[#2C99D6]"></i>
                        <span>Cek Email E-Ticket</span>
                    </a>
                    <a href="${b.pdf_url}"
                       class="px-3.5 py-1.5 rounded-xl bg-white hover:bg-slate-50 text-slate-700 border border-slate-200 font-bold text-xs flex items-center gap-1.5 shadow-2xs transition-colors cursor-pointer"
                       title="Unduh E-Ticket format PDF">
                        <i class="ri-file-pdf-2-line text-sm text-red-500"></i>
                        <span>Unduh PDF</span>
                    </a>
                    <a href="${b.barcode_url || (b.pdf_url ? b.pdf_url.replace('/e-ticket/pdf', '/barcode') : '#')}"
                       class="px-3.5 py-1.5 rounded-xl bg-white hover:bg-slate-50 text-slate-700 border border-slate-200 font-bold text-xs flex items-center gap-1.5 shadow-2xs transition-colors cursor-pointer"
                       title="Unduh Berkas Barcode E-Ticket (SVG)">
                        <i class="ri-barcode-line text-sm text-[#2C99D6]"></i>
                        <span>Unduh Barcode</span>
                    </a>
                    <button type="button" onclick="bukaModalDetailTerkonfirmasi('${b.nama_gor.replace(/'/g, "\\'")}', 'Nama Pemesan', '${b.email_pemesan.replace(/'/g, "\\'")}', '-', '${b.nama_court.replace(/'/g, "\\'")}', '${b.tanggal_formatted}', '${b.jam_sesi}', '${b.total_harga_formatted}', '${b.kode_booking}', '${b.kode_e_ticket}', '${b.pdf_url}', '${b.webmail_url}', '${b.kontak_petugas}', '${b.barcode_url || ''}')"
                            class="px-3.5 py-1.5 rounded-xl bg-[#2C99D6] hover:bg-[#2284bc] text-white font-bold text-xs flex items-center gap-1.5 shadow-2xs transition-all cursor-pointer">
                        <i class="ri-file-list-3-line text-sm"></i>
                        <span>Detail</span>
                    </button>
                    <a href="https://wa.me/${cleanHp}?text=Halo%20Petugas%20Garés,%20saya%20pemesan%20tiket%20${b.kode_e_ticket || b.kode_booking}" target="_blank"
                       class="px-3.5 py-1.5 rounded-xl bg-emerald-50 text-emerald-700 hover:bg-emerald-100 font-bold text-xs flex items-center gap-1.5 transition-colors">
                        <i class="ri-whatsapp-line"></i>
                        <span>WA Petugas</span>
                    </a>
                </div>
            `;
        } else if (b.status_booking === 'selesai') {
            statusCell.innerHTML = `
                <span class="inline-block px-3 py-1 rounded-full text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                    Selesai
                </span>
                <p class="text-[11px] text-slate-500 mt-1">Sesi bermain telah usai</p>
            `;
        }
    }

    async function periksaStatusPesananAsinkron() {
        try {
            const response = await fetch("{{ route('pesanan.status_check') }}", {
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json',
                }
            });
            if (!response.ok) return;
            const res = await response.json();
            if (!res.success || !Array.isArray(res.bookings)) return;

            res.bookings.forEach(booking => {
                const prevStatus = window.knownBookingStates[booking.id];

                // Jika sebelumnya menunggu dan kini beralih menjadi terkonfirmasi: munculkan modal dan update DOM
                if (prevStatus === 'menunggu' && booking.status_booking === 'terkonfirmasi') {
                    window.knownBookingStates[booking.id] = 'terkonfirmasi';
                    tampilkanModalNotifKonfirmasi(booking);
                    perbaruiBarisPesananDOM(booking);
                } else if (booking.status_booking !== prevStatus) {
                    window.knownBookingStates[booking.id] = booking.status_booking;
                    perbaruiBarisPesananDOM(booking);
                }
            });
        } catch (e) {
            // Abaikan gangguan koneksi sementara
        }
    }

    // Polling ringan status pesanan setiap 6 detik
    setInterval(periksaStatusPesananAsinkron, 6000);

    // Modal E-Ticket Lengkap (Fallback kompatibilitas)
    function bukaModalETicket(code, booking, court, gor, pemesan, email, waktuPesan, jadwal, total, pdfUrl) {
        bukaModalDetailTerkonfirmasi(gor, pemesan, email, '-', court, jadwal, '', total, booking, code);
    }

    function tutupModalETicket() {
        tutupModalDetailTerkonfirmasi();
    }

    // Modal Ulasan
    function bukaModalUlasan(bookingId, courtName, rating, ulasan) {
        document.getElementById('form-ulasan-action').action = '/pesanan/' + bookingId + '/ulasan';
        document.getElementById('ulasan-court-name').innerText = courtName;
        document.getElementById('ulasan-rating-input').value = rating;
        document.getElementById('ulasan-text-input').value = ulasan;
        document.getElementById('modal-ulasan').classList.remove('hidden');
    }

    function tutupModalUlasan() {
        document.getElementById('modal-ulasan').classList.add('hidden');
    }
</script>
@endsection
