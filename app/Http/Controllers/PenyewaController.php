<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\JenisLapangan;
use App\Models\Lapangan;
use App\Models\User;
use App\Services\BarcodeService;
use App\Services\BrevoMailService;
use App\Services\ETicketMailService;
use App\Services\PaymentGatewayService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class PenyewaController extends Controller
{
    protected PaymentGatewayService $paymentService;

    protected ETicketMailService $eTicketMailService;

    public function __construct(PaymentGatewayService $paymentService, ETicketMailService $eTicketMailService)
    {
        $this->paymentService = $paymentService;
        $this->eTicketMailService = $eTicketMailService;
    }

    /**
     * Halaman Beranda Penyewa.
     */
    public function beranda()
    {
        $jenisList = JenisLapangan::withCount('lapangan')->get();
        $kotaList = Lapangan::where('status', Lapangan::STATUS_AKTIF)
            ->distinct()
            ->pluck('kota')
            ->filter();

        // Hitung metrik dinamis langsung dari database TiDB (hanya role penyewa yang dihitung)
        $totalPengguna = User::where('role', User::ROLE_PENYEWA)->count();
        $totalKota = Lapangan::whereNotNull('kota')->distinct()->count('kota');
        $totalLapangan = Lapangan::where('status', Lapangan::STATUS_AKTIF)->count();

        // Konfigurasi reCAPTCHA & Fallback Challenge Anti-Bot
        $recaptchaSiteKey = config('services.recaptcha.site_key');
        $recaptchaSecret = config('services.recaptcha.secret_key');
        $useRecaptcha = ! empty($recaptchaSiteKey) && ! empty($recaptchaSecret);

        // Fallback server-side verification: challenge matematika sederhana
        $num1 = rand(3, 9);
        $num2 = rand(2, 8);
        $captchaChallenge = "{$num1} + {$num2}";
        session(['captcha_solution' => ($num1 + $num2)]);

        return view('penyewa.beranda', compact(
            'jenisList',
            'kotaList',
            'totalPengguna',
            'totalKota',
            'totalLapangan',
            'useRecaptcha',
            'recaptchaSiteKey',
            'captchaChallenge'
        ));
    }

    /**
     * Form Pengaduan / Keluhan pada Beranda dengan Verifikasi Anti-Bot.
     */
    public function kirimKeluhan(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nama_kontak' => ['nullable', 'string', 'max:120'],
            'kategori_masalah' => ['required', 'string', 'max:100'],
            'deskripsi_masalah' => ['required', 'string', 'max:1000'],
        ], [
            'kategori_masalah.required' => 'Kategori masalah wajib dipilih.',
            'deskripsi_masalah.required' => 'Deskripsi masalah wajib diisi.',
        ]);

        $recaptchaSecret = config('services.recaptcha.secret_key');
        $useRecaptcha = ! empty(config('services.recaptcha.site_key')) && ! empty($recaptchaSecret);

        if ($useRecaptcha) {
            $recaptchaResponse = $request->input('g-recaptcha-response');
            if (empty($recaptchaResponse)) {
                return back()->withInput()->withErrors(['robot_check' => 'Harap selesaikan verifikasi reCAPTCHA "Saya bukan robot".']);
            }

            try {
                $verify = Http::asForm()->post('https://www.google.com/recaptcha/api/siteverify', [
                    'secret' => $recaptchaSecret,
                    'response' => $recaptchaResponse,
                    'remoteip' => $request->ip(),
                ]);

                if (! $verify->json('success')) {
                    return back()->withInput()->withErrors(['robot_check' => 'Verifikasi reCAPTCHA tidak valid. Silakan coba kembali.']);
                }
            } catch (\Throwable $e) {
                Log::warning('reCAPTCHA verification exception: '.$e->getMessage());

                return back()->withInput()->withErrors(['robot_check' => 'Gagal memverifikasi respon reCAPTCHA dengan server Google. Silakan coba beberapa saat lagi.']);
            }
        } else {
            // Fallback server-side anti-bot verification
            $robotCheck = $request->input('robot_check');
            if (! $robotCheck) {
                return back()->withInput()->withErrors(['robot_check' => 'Harap centang verifikasi "Saya bukan robot" untuk keamanan.']);
            }

            $userAnswer = $request->input('captcha_answer');
            $expectedAnswer = session('captcha_solution');
            if ($expectedAnswer !== null && (int) $userAnswer !== (int) $expectedAnswer) {
                return back()->withInput()->withErrors(['captcha_answer' => 'Jawaban verifikasi anti-bot tidak tepat. Silakan coba hitung kembali.']);
            }
        }

        $userId = Auth::id();
        $userRole = Auth::user()?->role ?? 'penyewa';
        $kontak = $validated['nama_kontak'] ?: (Auth::user()?->nama ?? 'Pengguna Anonim');

        // Catat pengaduan ke audit_log
        AuditLog::catat(
            $userId,
            $userRole,
            'LAPORAN_MASALAH',
            "Pengaduan [{$validated['kategori_masalah']}]: {$validated['deskripsi_masalah']} (Kontak: {$kontak})",
            $request->ip()
        );

        try {
            $pelapor = Auth::user();
            app(BrevoMailService::class)->sendHtml(
                config('mail.admin_notification_email'),
                'Laporan masalah Garés',
                '<p><strong>Laporan Garés</strong></p><p>Nama: '.e($kontak).'</p><p>Kategori: '
                    .e($validated['kategori_masalah']).'</p><p>'.nl2br(e($validated['deskripsi_masalah'])).'</p>',
                [],
                filter_var($pelapor?->email, FILTER_VALIDATE_EMAIL)
                    ? ['email' => $pelapor->email, 'name' => $pelapor->nama]
                    : null,
            );
        } catch (\Throwable $e) {
            Log::warning('Gagal mengirim email laporan masalah ke admin.', [
                'error' => $e->getMessage(),
                'user_id' => $userId,
            ]);
        }

        return back()->with('success', 'Laporan atau keluhan Anda berhasil terkirim. Tim Garés akan segera menindaklanjutinya!');
    }

    /**
     * Katalog Lapangan dengan Filter & Pop-up Urutkan/Harga.
     */
    public function katalog(Request $request)
    {
        $query = Lapangan::with(['jenisLapangan', 'tarif'])
            ->where('status', Lapangan::STATUS_AKTIF);

        // Filter Cabang Olahraga
        if ($request->filled('kategori')) {
            $query->where('jenis_lapangan_id', $request->kategori);
        }

        // Filter Kota
        if ($request->filled('kota')) {
            $query->where('kota', $request->kota);
        }

        // Pencarian Nama GOR, Court, atau Kota
        if ($request->filled('cari')) {
            $cari = $request->cari;
            $query->where(function ($q) use ($cari) {
                $q->where('nama_gor', 'like', "%{$cari}%")
                    ->orWhere('nama_court', 'like', "%{$cari}%")
                    ->orWhere('kota', 'like', "%{$cari}%");
            });
        }

        // Filter Rentang Harga Min / Max
        if ($request->filled('harga_min') || $request->filled('harga_max')) {
            $hargaMin = (float) ($request->harga_min ?: 0);
            $hargaMax = (float) ($request->harga_max ?: 999999999);

            $query->whereHas('tarif', function ($t) use ($hargaMin, $hargaMax) {
                $t->whereBetween('harga', [$hargaMin, $hargaMax]);
            });
        }

        $venueRepresentativeIds = (clone $query)
            ->reorder()
            ->selectRaw('MIN(lapangan.id)')
            ->groupBy('lapangan.gor_kode');
        $query->whereIn('lapangan.id', $venueRepresentativeIds)
            ->with(['courtsInGor.jenisLapangan', 'courtsInGor.tarif']);

        // Urutkan (Sorting)
        $sort = $request->input('sort', 'populer');
        if ($sort === 'harga_asc') {
            // Sortir harga termurah
            $query->withMin('tarif', 'harga')->orderBy('tarif_min_harga', 'asc');
        } elseif ($sort === 'harga_desc') {
            // Sortir harga tertinggi
            $query->withMax('tarif', 'harga')->orderBy('tarif_max_harga', 'desc');
        } else {
            // Default populer / terbaru
            $query->latest('id');
        }

        $lapanganList = $query->paginate(9)->withQueryString();
        $jenisList = JenisLapangan::all();
        $kotaList = Lapangan::where('status', Lapangan::STATUS_AKTIF)
            ->distinct()
            ->pluck('kota')
            ->filter();

        return view('penyewa.lapangan', compact('lapanganList', 'jenisList', 'kotaList', 'sort'));
    }

    /**
     * Detail Lapangan & Pilihan Jadwal Slot.
     */
    public function detail(Request $request, Lapangan $lapangan)
    {
        $timezone = config('app.timezone', 'Asia/Jakarta');
        $selectedDate = $request->query('tanggal', Carbon::today($timezone)->toDateString());
        try {
            $carbonDate = Carbon::parse($selectedDate, $timezone)->startOfDay();
        } catch (\Throwable) {
            $carbonDate = Carbon::today($timezone);
            $selectedDate = $carbonDate->toDateString();
        }

        $lapangan->load(['jenisLapangan', 'tarif']);

        // Ambil court lain yang berada dalam satu GOR yang sama (Multi-Court per GOR)
        $gorCourts = Lapangan::with(['jenisLapangan', 'tarif'])
            ->where('gor_kode', $lapangan->gor_kode)
            ->get();
        $availableSports = $this->availableSportsForCourts($gorCourts);
        $sessionMeta = $this->sessionMetaForCourt($lapangan, $carbonDate);
        $bookedByCourt = Booking::whereIn('lapangan_id', $gorCourts->pluck('id'))
            ->where('tanggal', $carbonDate->toDateString())
            ->whereIn('status_booking', [Booking::STATUS_TERKONFIRMASI, Booking::STATUS_SELESAI, Booking::STATUS_MENUNGGU])
            ->get(['lapangan_id', 'jam_mulai', 'jam_selesai'])->groupBy('lapangan_id');

        // Ambil ulasan dari booking yang selesai pada court/GOR ini
        $gorCourtIds = $gorCourts->pluck('id');
        $ulasanQuery = Booking::whereIn('lapangan_id', $gorCourtIds)
            ->whereNotNull('rating')->whereNotNull('ulasan')->where('ulasan', '<>', '');
        $totalUlasan = (clone $ulasanQuery)->count();
        $avgRating = $totalUlasan > 0 ? round((float) (clone $ulasanQuery)->avg('rating'), 1) : 0.0;
        $ulasanList = (clone $ulasanQuery)->with('lapangan')->latest('scanned_at')->take(8)->get();

        // Generate deretan 8 hari untuk selector tanggal
        $dateDays = [];
        $startDate = Carbon::today($timezone);
        for ($i = 0; $i < 8; $i++) {
            $dateDays[] = $startDate->copy()->addDays($i);
        }

        // Hitung slot ketersediaan untuk masing-masing court di GOR ini pada tanggal tersebut
        $courtSlotsData = [];
        foreach ($gorCourts as $court) {
            $courtSlotsData[$court->id] = $this->generateSlotsForCourt($court, $carbonDate, $bookedByCourt->get($court->id, collect()));
        }

        return view('penyewa.detail-lapangan', compact(
            'lapangan',
            'gorCourts',
            'availableSports',
            'sessionMeta',
            'selectedDate',
            'carbonDate',
            'dateDays',
            'courtSlotsData',
            'ulasanList',
            'avgRating',
            'totalUlasan'
        ));
    }

    /**
     * Endpoint API JSON untuk Memperbarui Slot Court Secara Asinkron (Tanpa Reload Halaman).
     */
    public function getSlotsJson(Request $request, Lapangan $lapangan)
    {
        $timezone = config('app.timezone', 'Asia/Jakarta');
        $selectedDate = $request->query('tanggal', Carbon::today($timezone)->toDateString());
        try {
            $carbonDate = Carbon::parse($selectedDate, $timezone)->startOfDay();
        } catch (\Throwable) {
            $carbonDate = Carbon::today($timezone);
            $selectedDate = $carbonDate->toDateString();
        }

        $gorCourts = Lapangan::with(['jenisLapangan', 'tarif'])
            ->where('gor_kode', $lapangan->gor_kode)
            ->get();
        $bookedByCourt = Booking::whereIn('lapangan_id', $gorCourts->pluck('id'))
            ->where('tanggal', $carbonDate->toDateString())
            ->whereIn('status_booking', [Booking::STATUS_TERKONFIRMASI, Booking::STATUS_SELESAI, Booking::STATUS_MENUNGGU])
            ->get(['lapangan_id', 'jam_mulai', 'jam_selesai'])->groupBy('lapangan_id');

        $courtsData = [];
        foreach ($gorCourts as $court) {
            $slotsData = $this->generateSlotsForCourt($court, $carbonDate, $bookedByCourt->get($court->id, collect()));
            $courtsData[] = [
                'id' => $court->id,
                'nama_court' => $court->nama_court,
                'jenis_nama' => $court->jenisLapangan->nama ?? 'Olahraga',
                'tipe_area' => $court->tipe_area,
                'jenis_lantai' => $court->jenis_lantai ?? 'Standar',
                'luas_court' => $court->luas_court ?? '18m x 36m',
                'foto_court' => $court->foto_court ?: ($court->foto_thumbnail ?: 'https://images.unsplash.com/photo-1546519638-68e109498ffc?w=600&auto=format&fit=crop&q=80'),
                'daftar_foto_court' => $court->daftar_foto_court,
                'status' => $court->status,
                'is_maintenance' => ($court->status === Lapangan::STATUS_MAINTENANCE),
                'is_nonaktif' => ($court->status === Lapangan::STATUS_NONAKTIF),
                'tersedia_count' => $slotsData['tersedia_count'],
                'total_count' => $slotsData['total_count'],
                'slots' => array_map(function ($s) {
                    return [
                        'slot_str' => $s['slot_str'],
                        'jam_mulai' => $s['jam_mulai'],
                        'jam_selesai' => $s['jam_selesai'],
                        'is_booked' => $s['is_booked'],
                        'is_terlewat' => $s['is_terlewat'] ?? false,
                        'is_available' => $s['is_available'] ?? true,
                        'is_malam' => $s['is_malam'],
                        'harga' => $s['harga'],
                        'harga_formatted' => number_format($s['harga'], 0, ',', '.'),
                    ];
                }, $slotsData['slots']),
            ];
        }

        return response()->json([
            'success' => true,
            'tanggal' => $selectedDate,
            'tanggal_formatted' => $carbonDate->locale('id')->isoFormat('dddd, D MMMM Y'),
            'session_meta' => $this->sessionMetaForCourt($lapangan, $carbonDate),
            'courts' => $courtsData,
        ]);
    }

    /**
     * Halaman Semua Ulasan Pengguna untuk Lapangan / GOR Tertentu.
     */
    public function semuaUlasan(Request $request, Lapangan $lapangan)
    {
        $lapangan->load(['jenisLapangan']);

        $gorCourts = Lapangan::where('gor_kode', $lapangan->gor_kode)->get();
        $gorCourtIds = $gorCourts->pluck('id');

        $baseQuery = Booking::whereIn('lapangan_id', $gorCourtIds)
            ->whereNotNull('rating')->whereNotNull('ulasan')->where('ulasan', '<>', '');

        // Statistik Rating Keseluruhan
        $totalUlasan = (clone $baseQuery)->count();
        $avgRating = $totalUlasan > 0 ? round((float) (clone $baseQuery)->avg('rating'), 1) : 0.0;

        // Distribusi Bintang 1-5
        $starCounts = [];
        for ($i = 5; $i >= 1; $i--) {
            $starCounts[$i] = (clone $baseQuery)->whereRaw('ROUND(rating) = ?', [$i])->count();
        }

        // Filter Spesifik Court
        $query = (clone $baseQuery)->with('lapangan');
        if ($request->filled('court_id')) {
            $query->where('lapangan_id', $request->court_id);
        }

        // Filter Spesifik Rating Bintang (1 - 5)
        if ($request->filled('bintang')) {
            $bintang = (int) $request->bintang;
            if ($bintang >= 1 && $bintang <= 5) {
                $query->whereRaw('ROUND(rating) = ?', [$bintang]);
            }
        }

        $ulasanList = $query->latest('scanned_at')->paginate(10)->withQueryString();

        return view('penyewa.ulasan', compact(
            'lapangan',
            'gorCourts',
            'totalUlasan',
            'avgRating',
            'starCounts',
            'ulasanList'
        ));
    }

    /**
     * Tambah sesi slot ke Keranjang.
     */
    public function tambahKeranjang(Request $request): RedirectResponse
    {
        if (! Auth::check()) {
            return redirect()->route('login')->with('info', 'Silakan masuk terlebih dahulu untuk menambahkan jadwal ke keranjang.');
        }

        $request->validate([
            'lapangan_id' => ['required', 'exists:lapangan,id'],
            'tanggal' => ['required', 'date'],
            'slots' => ['required', 'array', 'min:1'],
        ]);

        $lapangan = Lapangan::findOrFail($request->lapangan_id);
        $user = Auth::user();

        // 1. Validasi Akun: Wajib verifikasi 2-langkah sebelum memesan
        if ($user->isPenyewa() && ! $user->isFullyVerified()) {
            return redirect()->route('auth.verifikasi')->with('info', 'Harap selesaikan verifikasi 2 langkah akun Anda sebelum memesan lapangan.');
        }

        // 2. Validasi Court / GOR: Wajib berstatus AKTIF
        if ($lapangan->status !== Lapangan::STATUS_AKTIF) {
            return back()->with('error', "Lapangan {$lapangan->nama_court} saat ini sedang tidak aktif atau dalam masa pemeliharaan.");
        }

        $now = Carbon::now('Asia/Jakarta');
        $bukaStr = substr($lapangan->jam_buka, 0, 5);
        $tutupStr = substr($lapangan->jam_tutup, 0, 5);

        // Cek anti-bentrok, jam operasional, dan sesi terlewat untuk tiap slot
        foreach ($request->slots as $slotItem) {
            if (str_contains($slotItem, '#')) {
                [$cId, $slotTime] = explode('#', $slotItem, 2);
                $targetCourt = Lapangan::find($cId) ?? $lapangan;
                $slotStr = $slotTime;
            } else {
                $targetCourt = $lapangan;
                $slotStr = $slotItem;
            }

            [$jamMulai, $jamSelesai] = explode('-', $slotStr);
            $jamMulai = trim($jamMulai);
            $jamSelesai = trim($jamSelesai);

            $bukaStr = substr($targetCourt->jam_buka, 0, 5);
            $tutupStr = substr($targetCourt->jam_tutup, 0, 5);

            // 3. Validasi di luar jam operasional
            if ($jamMulai < $bukaStr || $jamSelesai > $tutupStr) {
                return back()->with('error', "Jadwal sesi {$jamMulai} - {$jamSelesai} berada di luar jam operasional lapangan ({$bukaStr} - {$tutupStr} WIB).");
            }

            // 4. Validasi sesi yang telah terlewat dibanding waktu Asia/Jakarta
            $slotStartCarbon = Carbon::parse($request->tanggal.' '.$jamMulai, 'Asia/Jakarta');
            if ($slotStartCarbon->lessThanOrEqualTo($now)) {
                return back()->with('error', "Sesi jadwal {$jamMulai} - {$jamSelesai} telah terlewat dibanding waktu sekarang dan tidak dapat dipesan.");
            }

            // 5. Validasi anti-bentrok jadwal (double booking)
            if ($this->isSlotBooked($targetCourt->id, $request->tanggal, $jamMulai, $jamSelesai)) {
                return back()->with('error', "Maaf, slot {$jamMulai} - {$jamSelesai} pada {$targetCourt->nama_court} sudah terisi atau dipesan orang lain.");
            }

            $harga = $targetCourt->hitungTarif($request->tanggal, $jamMulai) ?? 80000;

            Booking::create([
                'kode_booking' => 'GRS-CRT-'.strtoupper(Str::random(8)),
                'kode_e_ticket' => null,
                'user_id' => $user->id,
                'petugas_id' => null,
                'lapangan_id' => $targetCourt->id,
                'tipe_booking' => Booking::TIPE_ONLINE,
                'nama_pemesan' => $user->nama,
                'email_pemesan' => $user->email,
                'no_hp_pemesan' => $user->no_hp,
                'tanggal' => $request->tanggal,
                'jam_mulai' => $jamMulai.':00',
                'jam_selesai' => $jamSelesai.':00',
                'total_harga' => $harga,
                'status_bayar' => Booking::STATUS_BAYAR_KERANJANG,
                'status_booking' => Booking::STATUS_DRAFT,
            ]);
        }

        return redirect()->route('pesanan.index', ['tab' => 'keranjang'])
            ->with('success', 'Jadwal lapangan berhasil dimasukkan ke keranjang!');
    }

    /**
     * Pesan Langsung (langsung ke halaman proses payment).
     */
    public function pesanLangsung(Request $request): RedirectResponse
    {
        $request->validate([
            'lapangan_id' => ['required', 'exists:lapangan,id'],
            'tanggal' => ['required', 'date'],
            'slots' => ['required', 'array', 'min:1'],
        ], [
            'lapangan_id.required' => 'Lapangan wajib dipilih.',
            'tanggal.required' => 'Tanggal pemesanan wajib dipilih.',
            'slots.required' => 'Silakan pilih minimal satu jadwal sesi bermain.',
            'slots.min' => 'Silakan pilih minimal satu jadwal sesi bermain.',
        ]);

        // Jika belum login, simpan payload pemesanan dan arahkan ke login dengan guest intended
        if (! Auth::check()) {
            session([
                'pending_direct_booking' => [
                    'lapangan_id' => $request->lapangan_id,
                    'tanggal' => $request->tanggal,
                    'slots' => $request->slots,
                ],
            ]);

            return redirect()->guest(route('login', ['mode' => 'login']))
                ->with('info', 'Silakan masuk atau daftar terlebih dahulu untuk melanjutkan pembayaran pesanan Anda.');
        }

        $user = Auth::user();

        // 1. Validasi Akun: Wajib verifikasi 2-langkah sebelum memesan
        if ($user->isPenyewa() && ! $user->isFullyVerified()) {
            session([
                'pending_direct_booking' => [
                    'lapangan_id' => $request->lapangan_id,
                    'tanggal' => $request->tanggal,
                    'slots' => $request->slots,
                ],
            ]);

            return redirect()->route('auth.verifikasi')
                ->with('info', 'Harap selesaikan verifikasi 2 langkah akun Anda sebelum melanjutkan pembayaran lapangan.');
        }

        $lapangan = Lapangan::findOrFail($request->lapangan_id);

        // 2. Validasi Court / GOR: Wajib berstatus AKTIF
        if ($lapangan->status !== Lapangan::STATUS_AKTIF) {
            return back()->with('error', "Lapangan {$lapangan->nama_court} saat ini sedang tidak aktif atau dalam masa pemeliharaan.");
        }

        $now = Carbon::now('Asia/Jakarta');
        $createdBookingIds = [];

        foreach ($request->slots as $slotItem) {
            if (str_contains($slotItem, '#')) {
                [$cId, $slotTime] = explode('#', $slotItem, 2);
                $targetCourt = Lapangan::find($cId) ?? $lapangan;
                $slotStr = $slotTime;
            } else {
                $targetCourt = $lapangan;
                $slotStr = $slotItem;
            }

            [$jamMulai, $jamSelesai] = explode('-', $slotStr);
            $jamMulai = trim($jamMulai);
            $jamSelesai = trim($jamSelesai);

            $bukaStr = substr($targetCourt->jam_buka, 0, 5);
            $tutupStr = substr($targetCourt->jam_tutup, 0, 5);

            // 3. Validasi di luar jam operasional
            if ($jamMulai < $bukaStr || $jamSelesai > $tutupStr) {
                return back()->with('error', "Jadwal sesi {$jamMulai} - {$jamSelesai} berada di luar jam operasional lapangan ({$bukaStr} - {$tutupStr} WIB).");
            }

            // 4. Validasi sesi yang telah terlewat dibanding waktu Asia/Jakarta
            $slotStartCarbon = Carbon::parse($request->tanggal.' '.$jamMulai, 'Asia/Jakarta');
            if ($slotStartCarbon->lessThanOrEqualTo($now)) {
                return back()->with('error', "Sesi jadwal {$jamMulai} - {$jamSelesai} telah terlewat dibanding waktu sekarang dan tidak dapat dipesan.");
            }

            // 5. Validasi anti-bentrok jadwal (double booking)
            if ($this->isSlotBooked($targetCourt->id, $request->tanggal, $jamMulai, $jamSelesai)) {
                return back()->with('error', "Slot {$jamMulai} - {$jamSelesai} pada {$targetCourt->nama_court} sudah dipesan orang lain. Silakan pilih slot lainnya.");
            }

            $harga = $targetCourt->hitungTarif($request->tanggal, $jamMulai) ?? 80000;

            $booking = Booking::create([
                'kode_booking' => 'GRS-'.date('Ymd').'-'.strtoupper(Str::random(5)),
                'kode_e_ticket' => null,
                'user_id' => $user->id,
                'petugas_id' => null,
                'lapangan_id' => $targetCourt->id,
                'tipe_booking' => Booking::TIPE_ONLINE,
                'nama_pemesan' => $user->nama,
                'email_pemesan' => $user->email,
                'no_hp_pemesan' => $user->no_hp,
                'tanggal' => $request->tanggal,
                'jam_mulai' => $jamMulai.':00',
                'jam_selesai' => $jamSelesai.':00',
                'total_harga' => $harga,
                'status_bayar' => Booking::STATUS_BAYAR_BELUM,
                'status_booking' => Booking::STATUS_MENUNGGU,
                'batas_reject_at' => Carbon::now()->addHours(2),
            ]);

            $createdBookingIds[] = $booking->id;
        }

        if (empty($createdBookingIds)) {
            return back()->with('error', 'Tidak ada jadwal sesi yang berhasil dipesan.');
        }

        return redirect()->route('pembayaran.proses', ['booking_ids' => implode(',', $createdBookingIds)]);
    }

    /**
     * Halaman Pesanan (3 Tab: Keranjang, Pesanan, Riwayat) - Tanpa Footer ($hideFooter = true).
     */
    public function pesanan(Request $request)
    {
        $userId = Auth::id();
        $activeTab = $request->query('tab', 'keranjang');

        // Otomatis sinkronisasi sesi sewa yang telah selesai maupun tiket hangus
        Booking::syncStatusSelesai();

        // 1. Data Tab Keranjang
        $keranjangItems = $userId ? Booking::with('lapangan')
            ->where('user_id', $userId)
            ->where('status_bayar', Booking::STATUS_BAYAR_KERANJANG)
            ->latest('id')
            ->get() : collect();

        // 2. Data Tab Pesanan Aktif (Menunggu Bayar & Terkonfirmasi)
        $pesananItems = $userId ? Booking::with(['lapangan', 'petugas'])
            ->where('user_id', $userId)
            ->whereIn('status_booking', [Booking::STATUS_MENUNGGU, Booking::STATUS_TERKONFIRMASI])
            ->latest('tanggal')
            ->get() : collect();

        // 3. Data Tab Riwayat (Selesai, Dibatalkan, Hangus)
        $riwayatItems = $userId ? Booking::with('lapangan')
            ->where('user_id', $userId)
            ->whereIn('status_booking', [Booking::STATUS_SELESAI, Booking::STATUS_DIBATALKAN, Booking::STATUS_HANGUS])
            ->latest('tanggal')
            ->simplePaginate(10, ['*'], 'riwayat_page')
            ->withQueryString() : collect();

        $hideFooter = true; // Sesuai aturan keras AGENTS.md: halaman pesanan tidak menampilkan footer

        return view('penyewa.pesanan', compact(
            'activeTab',
            'keranjangItems',
            'pesananItems',
            'riwayatItems',
            'hideFooter'
        ));
    }

    /**
     * Endpoint asinkron untuk pembaruan status ringan pesanan tanpa reload halaman.
     */
    public function cekStatusPesananJson(Request $request): JsonResponse
    {
        $userId = Auth::id();
        if (! $userId) {
            return response()->json(['success' => false, 'bookings' => []]);
        }

        // Jalankan sinkronisasi sesi selesai/hangus otomatis
        Booking::syncStatusSelesai();

        $activeBookings = Booking::with(['lapangan', 'petugas'])
            ->where('user_id', $userId)
            ->whereIn('status_booking', [
                Booking::STATUS_MENUNGGU,
                Booking::STATUS_TERKONFIRMASI,
                Booking::STATUS_SELESAI,
                Booking::STATUS_DIBATALKAN,
                Booking::STATUS_HANGUS,
            ])
            ->whereDate('tanggal', '>=', Carbon::now('Asia/Jakarta')->subDays(2)->toDateString())
            ->latest('id')
            ->get();

        $data = $activeBookings->map(function (Booking $b) {
            $email = $b->email_pemesan ?? $b->user?->email ?? '';
            $webmailUrl = 'https://mail.google.com/';
            if (str_contains(strtolower($email), '@yahoo.')) {
                $webmailUrl = 'https://mail.yahoo.com/';
            } elseif (str_contains(strtolower($email), '@outlook.') || str_contains(strtolower($email), '@hotmail.')) {
                $webmailUrl = 'https://outlook.live.com/';
            }

            $kontakPetugas = $b->petugas?->no_hp ?? '0811-2233-4455';

            return [
                'id' => $b->id,
                'kode_booking' => $b->kode_booking,
                'kode_e_ticket' => $b->kode_e_ticket,
                'status_booking' => $b->status_booking,
                'status_bayar' => $b->status_bayar,
                'scanned_at' => $b->scanned_at ? $b->scanned_at->format('Y-m-d H:i:s') : null,
                'is_scanned' => ! is_null($b->scanned_at),
                'nama_court' => $b->lapangan->nama_court ?? 'Court',
                'nama_gor' => $b->lapangan->nama_gor ?? 'GOR Garés',
                'tanggal_formatted' => $b->tanggal ? Carbon::parse($b->tanggal)->locale('id')->isoFormat('dddd, D MMMM Y') : '',
                'jam_sesi' => substr($b->jam_mulai, 0, 5).' – '.substr($b->jam_selesai, 0, 5).' WIB',
                'total_harga_formatted' => 'Rp '.number_format($b->total_harga, 0, ',', '.'),
                'email_pemesan' => $email,
                'webmail_url' => $webmailUrl,
                'kontak_petugas' => $kontakPetugas,
                'pdf_url' => route('pesanan.eticket.pdf', $b->id),
                'barcode_url' => route('pesanan.barcode.download', $b->id),
            ];
        });

        return response()->json([
            'success' => true,
            'server_time' => Carbon::now('Asia/Jakarta')->format('Y-m-d H:i:s'),
            'bookings' => $data,
        ]);
    }

    /**
     * Hapus satu item di Keranjang.
     */
    public function hapusKeranjang(Booking $booking): RedirectResponse
    {
        if ($booking->user_id === Auth::id() && $booking->status_bayar === Booking::STATUS_BAYAR_KERANJANG) {
            $booking->delete();

            return back()->with('success', 'Item berhasil dihapus dari keranjang.');
        }

        return back()->with('error', 'Item tidak valid untuk dihapus.');
    }

    /**
     * Hapus item terpilih di Keranjang secara massal.
     */
    public function hapusKeranjangMassal(Request $request): RedirectResponse
    {
        $ids = $request->input('selected_ids', []);
        if (! empty($ids)) {
            Booking::where('user_id', Auth::id())
                ->where('status_bayar', Booking::STATUS_BAYAR_KERANJANG)
                ->whereIn('id', $ids)
                ->delete();

            return back()->with('success', count($ids).' item berhasil dihapus dari keranjang.');
        }

        return back()->with('warning', 'Tidak ada item terpilih.');
    }

    /**
     * Hapus item terpilih di Riwayat secara massal.
     */
    public function hapusRiwayatMassal(Request $request): RedirectResponse
    {
        $ids = $request->input('selected_ids', []);
        if (! empty($ids)) {
            Booking::where('user_id', Auth::id())
                ->whereIn('status_booking', [Booking::STATUS_SELESAI, Booking::STATUS_DIBATALKAN, Booking::STATUS_HANGUS])
                ->whereIn('id', $ids)
                ->delete();

            return back()->with('success', count($ids).' data riwayat berhasil dihapus.');
        }

        return back()->with('warning', 'Tidak ada riwayat terpilih.');
    }

    /**
     * Reject / Batalkan Pesanan oleh Penyewa.
     */
    public function rejectPesanan(Booking $booking, Request $request): RedirectResponse
    {
        if ($booking->user_id !== Auth::id()) {
            return back()->with('error', 'Anda tidak memiliki hak atas pesanan ini.');
        }

        // Cek status booking yang valid untuk di-reject
        if (! in_array($booking->status_booking, [Booking::STATUS_TERKONFIRMASI, Booking::STATUS_MENUNGGU])) {
            return back()->with('error', 'Pesanan dengan status ini tidak dapat dibatalkan.');
        }

        // Cek syarat reject: belum pernah di-scan, dan dalam batas waktu
        if ($booking->scanned_at !== null) {
            return back()->with('error', 'Tiket sudah pernah di-scan di venue dan tidak dapat dibatalkan.');
        }

        if ($booking->batas_reject_at && Carbon::now('Asia/Jakarta')->greaterThan($booking->batas_reject_at)) {
            return back()->with('error', 'Batas waktu pembatalan pesanan telah berakhir.');
        }

        $booking->update([
            'status_booking' => Booking::STATUS_DIBATALKAN,
            'status_bayar' => Booking::STATUS_BAYAR_REFUND,
            'catatan' => 'Dibatalkan oleh penyewa sebelum batas waktu berakhir.',
        ]);

        AuditLog::catat(
            Auth::id(),
            User::ROLE_PENYEWA,
            'REJECT_PESANAN',
            "Penyewa membatalkan pesanan kode {$booking->kode_booking} (Refund diproses).",
            $request->ip()
        );

        return back()->with('success', 'Pesanan berhasil dibatalkan. Pengembalian dana akan diproses.');
    }

    /**
     * Berikan Ulasan & Rating untuk Booking Selesai.
     */
    public function kirimUlasan(Booking $booking, Request $request): RedirectResponse
    {
        if ($booking->user_id !== Auth::id() || $booking->status_booking !== Booking::STATUS_SELESAI) {
            return back()->with('error', 'Ulasan hanya dapat diberikan untuk pesanan yang telah selesai.');
        }

        $validated = $request->validate([
            'rating' => ['required', 'integer', 'between:1,5'],
            'ulasan' => ['required', 'string', 'max:500'],
        ]);

        $booking->update($validated);

        return back()->with('success', 'Terima kasih atas ulasan dan rating yang Anda berikan!');
    }

    /**
     * Halaman Proses Payment (Simulasi Sandbox & Siap Midtrans).
     */
    public function prosesPayment(Request $request)
    {
        if (! Auth::check()) {
            return redirect()->guest(route('login', ['mode' => 'login']))
                ->with('info', 'Silakan masuk terlebih dahulu untuk melanjutkan pembayaran.');
        }

        // Ambil booking_ids dari query parameter atau form
        $bookingIdsStr = $request->input('booking_ids');
        if (! $bookingIdsStr) {
            return redirect()->route('pesanan.index', ['tab' => 'keranjang'])
                ->with('warning', 'Pilih item jadwal yang ingin dibayar.');
        }

        $bookingIds = is_array($bookingIdsStr) ? $bookingIdsStr : explode(',', $bookingIdsStr);

        $bookings = Booking::with('lapangan')
            ->where('user_id', Auth::id())
            ->whereIn('id', $bookingIds)
            ->whereIn('status_bayar', [Booking::STATUS_BAYAR_KERANJANG, Booking::STATUS_BAYAR_BELUM])
            ->get();

        if ($bookings->isEmpty()) {
            return redirect()->route('pesanan.index', ['tab' => 'keranjang'])
                ->with('error', 'Jadwal yang dipilih sudah tidak valid atau sudah dibayar.');
        }

        $totalBayar = $bookings->sum('total_harga');
        $metodeTerpilih = $request->query('metode', 'qris');

        // Panggil service pembayaran
        $transaction = $this->paymentService->createPaymentTransaction(
            $bookings,
            $metodeTerpilih,
            Auth::user()->nama,
            Auth::user()->email
        );

        $isSimulation = $this->paymentService->isSimulation();

        return view('penyewa.pembayaran', compact(
            'bookings',
            'totalBayar',
            'metodeTerpilih',
            'transaction',
            'isSimulation',
            'bookingIdsStr'
        ));
    }

    /**
     * Konfirmasi Pembayaran Berhasil (Simulasi atau Real).
     */
    public function konfirmasiPayment(Request $request): RedirectResponse
    {
        if (! Auth::check()) {
            return redirect()->route('login');
        }

        $request->validate([
            'booking_ids' => ['required'],
            'metode_pembayaran' => ['required', 'string'],
        ]);

        $bookingIds = is_array($request->booking_ids) ? $request->booking_ids : explode(',', $request->booking_ids);

        $bookings = Booking::with('lapangan')
            ->where('user_id', Auth::id())
            ->whereIn('id', $bookingIds)
            ->get();

        if ($bookings->isEmpty()) {
            return redirect()->route('pesanan.index')->with('error', 'Pesanan tidak ditemukan.');
        }

        // Cek validasi anti-bentrok jadwal sebelum mengonfirmasi lunas
        foreach ($bookings as $b) {
            $isConflict = Booking::where('lapangan_id', $b->lapangan_id)
                ->where('tanggal', $b->tanggal)
                ->whereNotIn('id', $bookingIds)
                ->whereIn('status_booking', [Booking::STATUS_MENUNGGU, Booking::STATUS_TERKONFIRMASI, Booking::STATUS_SELESAI])
                ->where(function ($q) use ($b) {
                    $q->where('jam_mulai', '<', $b->jam_selesai)
                        ->where('jam_selesai', '>', $b->jam_mulai);
                })
                ->exists();

            if ($isConflict) {
                return redirect()->route('pesanan.index', ['tab' => 'keranjang'])
                    ->with('error', "Terjadi bentrok jadwal pada court {$b->lapangan->nama_court} di jam {$b->jam_mulai}. Jadwal telah terisi.");
            }
        }

        // Konfirmasi lunas & set status menunggu konfirmasi petugas
        DB::transaction(function () use ($bookings, $request) {
            foreach ($bookings as $booking) {
                if ($booking->status_bayar === Booking::STATUS_BAYAR_LUNAS) {
                    continue;
                }

                $gorKode = $booking->lapangan->gor_kode ?? 'GOR';
                $eTicketCode = 'ETK-'.$gorKode.'-'.date('Ymd').'-'.strtoupper(Str::random(6));

                // Batas reject: 2 jam sebelum jam sesi dimulai pada hari H
                $sesiStart = Carbon::parse($booking->tanggal->format('Y-m-d').' '.$booking->jam_mulai);
                $batasReject = $sesiStart->copy()->subHours(2);
                if ($batasReject->isPast()) {
                    $batasReject = Carbon::now()->addHours(2);
                }

                $booking->update([
                    'status_bayar' => Booking::STATUS_BAYAR_LUNAS,
                    'status_booking' => Booking::STATUS_MENUNGGU,
                    'metode_pembayaran' => $request->metode_pembayaran,
                    'kode_e_ticket' => $eTicketCode,
                    'batas_reject_at' => $batasReject,
                ]);

                AuditLog::catat(
                    Auth::id(),
                    User::ROLE_PENYEWA,
                    'PEMBAYARAN_BERHASIL',
                    "Pembayaran reservasi {$booking->kode_booking} (Rp ".number_format($booking->total_harga, 0, ',', '.').") via {$request->metode_pembayaran} berhasil. Menunggu konfirmasi petugas.",
                    $request->ip()
                );
            }
        });

        foreach ($bookings as $booking) {
            $booking->refresh()->load('lapangan');
            $this->sendETicketJikaSiap($booking, Auth::id(), User::ROLE_PENYEWA, $request->ip());
        }

        return redirect()->route('pesanan.index', ['tab' => 'pesanan'])
            ->with('success', 'Pembayaran berhasil dikonfirmasi! Pesanan Anda sedang diproses dan menunggu konfirmasi petugas venue.');
    }

    /**
     * Cetak / Unduh E-Ticket dalam format PDF resmi.
     */
    public function unduhETicketPdf(Booking $booking)
    {
        if (! Auth::check()) {
            return redirect()->route('login');
        }

        // Validasi hak akses: pemilik booking, atau admin/petugas
        $user = Auth::user();
        if ($booking->user_id !== $user->id && ! $user->isAdmin() && ! $user->isPetugas()) {
            abort(403, 'Anda tidak memiliki hak akses atas E-Ticket ini.');
        }

        // E-Ticket hanya tersedia bila pesanan telah dikonfirmasi petugas atau selesai
        if ($booking->status_booking !== Booking::STATUS_TERKONFIRMASI && $booking->status_booking !== Booking::STATUS_SELESAI) {
            return back()->with('warning', 'E-Ticket resmi baru tersedia dan dapat diunduh setelah pesanan dikonfirmasi oleh petugas venue.');
        }

        $booking->load(['lapangan.jenisLapangan', 'user', 'petugas']);

        $code = $booking->kode_e_ticket ?: $booking->kode_booking;
        $barcodeSvg = BarcodeService::getCode128Svg($code, 55, 2);
        $qrCodeUrl = BarcodeService::getQrCodeUrl($code, 220);

        $pdf = Pdf::loadView('penyewa.e-ticket-pdf', compact('booking', 'barcodeSvg', 'qrCodeUrl'))
            ->setOption(['isRemoteEnabled' => true, 'isHtml5ParserEnabled' => true])
            ->setPaper('a4', 'portrait');

        $fileName = 'E-Ticket-'.$code.'.pdf';

        if (request()->query('stream') == '1') {
            return $pdf->stream($fileName);
        }

        return $pdf->download($fileName);
    }

    /**
     * Unduh Barcode E-Ticket dalam format SVG resmi.
     */
    public function unduhBarcode(Booking $booking)
    {
        if (! Auth::check()) {
            return redirect()->route('login');
        }

        // Validasi hak akses: pemilik booking, atau admin/petugas
        $user = Auth::user();
        if ($booking->user_id !== $user->id && ! $user->isAdmin() && ! $user->isPetugas()) {
            abort(403, 'Anda tidak memiliki hak akses atas Barcode ini.');
        }

        // Barcode tersedia bila pesanan telah dikonfirmasi petugas atau selesai
        if ($booking->status_booking !== Booking::STATUS_TERKONFIRMASI && $booking->status_booking !== Booking::STATUS_SELESAI) {
            return back()->with('warning', 'Barcode E-Ticket baru tersedia setelah pesanan dikonfirmasi oleh petugas venue.');
        }

        $code = $booking->kode_e_ticket ?: $booking->kode_booking;
        $svg = BarcodeService::getCode128Svg($code, 80, 2);

        return response($svg, 200, [
            'Content-Type' => 'image/svg+xml',
            'Content-Disposition' => 'attachment; filename="Barcode-'.$code.'.svg"',
        ]);
    }

    /**
     * Endpoint Webhook Midtrans HTTP POST.
     */
    public function webhookMidtrans(Request $request)
    {
        $payload = $request->all();
        $result = $this->paymentService->handleWebhook($payload);

        if ($result['is_success']) {
            $bookingIds = $result['booking_ids'];
            $bookings = DB::transaction(function () use ($bookingIds, $payload, $request) {
                return Booking::with('lapangan')
                    ->whereIn('id', $bookingIds)
                    ->get()
                    ->each(function (Booking $booking) use ($payload, $request) {
                        if ($booking->status_bayar === Booking::STATUS_BAYAR_LUNAS) {
                            return;
                        }

                        $booking->update([
                            'status_bayar' => Booking::STATUS_BAYAR_LUNAS,
                            'status_booking' => Booking::STATUS_MENUNGGU,
                            'metode_pembayaran' => $payload['payment_type'] ?? 'Midtrans',
                            'kode_e_ticket' => $booking->kode_e_ticket ?: 'ETK-'.strtoupper(Str::random(8)),
                        ]);

                        AuditLog::catat(
                            $booking->user_id,
                            'sistem',
                            'PEMBAYARAN_MIDTRANS_BERHASIL',
                            "Webhook Midtrans mengonfirmasi pembayaran booking {$booking->kode_booking}.",
                            $request->ip(),
                        );
                    });
            });

            foreach ($bookings as $booking) {
                $booking->refresh()->load('lapangan');
                $this->sendETicketJikaSiap($booking, $booking->user_id, 'sistem', $request->ip());
            }

            Log::info('Webhook Midtrans sukses diproses.', [
                'order_id' => $result['order_id'],
                'booking_ids' => $bookingIds,
            ]);
        }

        return response()->json(['status' => 'ok']);
    }

    private function sendETicketJikaSiap(Booking $booking, ?int $actorId, string $role, ?string $ipAddress): void
    {
        if ($booking->status_bayar !== Booking::STATUS_BAYAR_LUNAS || blank($booking->email_pemesan)) {
            return;
        }

        if ($this->eTicketMailService->send($booking)) {
            AuditLog::catat(
                $actorId,
                $role,
                'EMAIL_ETICKET_TERKIRIM',
                "E-Ticket booking {$booking->kode_booking} berhasil dikirim ke {$booking->email_pemesan}.",
                $ipAddress,
            );
        }
    }

    /**
     * Halaman FAQ.
     */
    public function faq()
    {
        return view('penyewa.faq');
    }

    /**
     * Halaman Profil Pengguna.
     */
    public function profil()
    {
        $user = Auth::user();

        return view('penyewa.profil', compact('user'));
    }

    /**
     * Ubah Username Pengguna.
     */
    public function updateUsername(Request $request): RedirectResponse
    {
        $user = Auth::user();

        $request->validate([
            'username' => [
                'required',
                'string',
                'min:3',
                'max:50',
                'alpha_dash',
                Rule::unique('users', 'username')->ignore($user->id),
            ],
        ], [
            'username.required' => 'Username wajib diisi.',
            'username.min' => 'Username minimal 3 karakter.',
            'username.max' => 'Username maksimal 50 karakter.',
            'username.alpha_dash' => 'Username hanya boleh berupa huruf, angka, tanda strip, dan underscore.',
            'username.unique' => 'Username sudah digunakan oleh akun lain.',
        ]);

        $oldUsername = $user->username;
        $user->username = $request->username;
        $user->save();

        AuditLog::catat(
            $user->id,
            $user->role,
            'UBAH_USERNAME',
            "Pengguna {$user->nama} mengubah username dari @{$oldUsername} menjadi @{$user->username}",
            $request->ip()
        );

        return back()->with('success', 'Username berhasil diperbarui!');
    }

    /**
     * Ubah Password Pengguna.
     */
    public function updatePassword(Request $request): RedirectResponse
    {
        $user = Auth::user();

        $request->validate([
            'password_lama' => ['required', 'string'],
            'password_baru' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'password_lama.required' => 'Password lama wajib diisi.',
            'password_baru.required' => 'Password baru wajib diisi.',
            'password_baru.min' => 'Password baru minimal 8 karakter.',
            'password_baru.confirmed' => 'Konfirmasi password baru tidak cocok.',
        ]);

        if (! Hash::check($request->password_lama, $user->password)) {
            return back()->withErrors(['password_lama' => 'Password lama Anda tidak sesuai.'])->withInput();
        }

        $user->password = Hash::make($request->password_baru);
        $user->save();

        AuditLog::catat(
            $user->id,
            $user->role,
            'UBAH_PASSWORD',
            "Pengguna {$user->nama} berhasil memperbarui password",
            $request->ip()
        );

        return back()->with('success', 'Kata sandi Anda berhasil diperbarui!');
    }

    // -----------------------------------------------------------------
    // Helper Methods
    // -----------------------------------------------------------------

    /**
     * Cek apakah slot jam tertentu pada tanggal tertentu sudah terisi.
     */
    protected function isSlotBooked(int $lapanganId, string $tanggal, string $jamMulai, string $jamSelesai): bool
    {
        $jamMulaiFormatted = strlen($jamMulai) === 5 ? $jamMulai.':00' : $jamMulai;
        $jamSelesaiFormatted = strlen($jamSelesai) === 5 ? $jamSelesai.':00' : $jamSelesai;

        return Booking::where('lapangan_id', $lapanganId)
            ->where('tanggal', $tanggal)
            ->whereIn('status_booking', [Booking::STATUS_TERKONFIRMASI, Booking::STATUS_SELESAI, Booking::STATUS_MENUNGGU])
            ->where(function ($q) use ($jamMulaiFormatted, $jamSelesaiFormatted) {
                $q->where('jam_mulai', $jamMulaiFormatted)
                    ->orWhere(function ($sub) use ($jamMulaiFormatted, $jamSelesaiFormatted) {
                        $sub->where('jam_mulai', '<', $jamSelesaiFormatted)
                            ->where('jam_selesai', '>', $jamMulaiFormatted);
                    });
            })
            ->exists();
    }

    /**
     * Generate slot jam 1 jam-an untuk satu court pada tanggal tertentu.
     */
    protected function generateSlotsForCourt(Lapangan $court, Carbon $carbonDate, ?Collection $bookedBookings = null): array
    {
        $sessionMeta = $this->sessionMetaForCourt($court, $carbonDate);
        $bukaHour = (int) explode(':', $sessionMeta['open'])[0];
        $tutupHour = (int) explode(':', $sessionMeta['close'])[0];
        $lampuHour = (int) explode(':', $sessionMeta['lampu'])[0];
        $slots = [];
        $tersediaCount = 0;

        $now = Carbon::now('Asia/Jakarta');
        $tzDate = $carbonDate->copy()->setTimezone('Asia/Jakarta');
        $isToday = $tzDate->isToday();
        $isPastDate = $tzDate->isPast() && ! $isToday;

        for ($hour = $bukaHour; $hour < $tutupHour; $hour++) {
            $startStr = sprintf('%02d:00', $hour);
            $endStr = sprintf('%02d:00', $hour + 1);

            // Sesi terlewat jika tanggal di masa lalu atau jam mulai sudah terlewati pada hari ini (WIB / Asia/Jakarta)
            $slotStartTime = $tzDate->copy()->setTime($hour, 0, 0);
            $isTerlewat = $isPastDate || ($isToday && $slotStartTime->lessThanOrEqualTo($now));

            // Sesi yang jamnya sudah terlewat tidak ditampilkan pada daftar sesi
            if ($isTerlewat) {
                continue;
            }

            $isBooked = $bookedBookings !== null
                ? $bookedBookings->contains(fn (Booking $booking) => substr($booking->jam_mulai, 0, 5) === $startStr || (substr($booking->jam_mulai, 0, 5) < $endStr && substr($booking->jam_selesai, 0, 5) > $startStr))
                : $this->isSlotBooked($court->id, $carbonDate->toDateString(), $startStr, $endStr);
            $isMalam = ($hour >= $lampuHour);
            $harga = $court->hitungTarif($carbonDate, $startStr) ?? 80000;

            // Tersedia HANYA jika belum dibooking dan court aktif
            $isAvailable = (! $isBooked && $court->status === Lapangan::STATUS_AKTIF);

            if ($isAvailable) {
                $tersediaCount++;
            }

            $slots[] = [
                'jam_mulai' => $startStr,
                'jam_selesai' => $endStr,
                'slot_str' => "{$startStr} - {$endStr}",
                'is_booked' => $isBooked,
                'is_terlewat' => false,
                'is_available' => $isAvailable,
                'is_malam' => $isMalam,
                'harga' => $harga,
            ];
        }

        return [
            'slots' => $slots,
            'tersedia_count' => $tersediaCount,
            'total_count' => count($slots),
        ];
    }

    /**
     * Ambil cabor unik dari court yang benar-benar berada di GOR aktif.
     */
    protected function availableSportsForCourts(Collection $courts): array
    {
        return $courts
            ->map(fn (Lapangan $court) => trim((string) $court->jenisLapangan?->nama))
            ->filter()
            ->unique(fn (string $sport) => mb_strtolower($sport))
            ->values()
            ->all();
    }

    /**
     * Rentang sesi yang dipakai filter mengikuti jam operasional pada tanggal terpilih.
     */
    protected function sessionMetaForCourt(Lapangan $court, Carbon $carbonDate): array
    {
        $isWeekend = $carbonDate->isWeekend();
        $open = $this->normalizeScheduleTime(
            $isWeekend ? ($court->jam_buka_weekend ?: $court->jam_buka) : ($court->jam_buka_weekday ?: $court->jam_buka),
            '08:00'
        );
        $close = $this->normalizeScheduleTime(
            $isWeekend ? ($court->jam_tutup_weekend ?: $court->jam_tutup) : ($court->jam_tutup_weekday ?: $court->jam_tutup),
            '22:00'
        );

        if ($close <= $open) {
            $open = '08:00';
            $close = '22:00';
        }

        $lampu = $this->normalizeScheduleTime($court->jam_mulai_lampu, '17:00');
        if ($lampu < $open) {
            $lampu = $open;
        } elseif ($lampu > $close) {
            $lampu = $close;
        }

        return compact('open', 'lampu', 'close');
    }

    /**
     * Normalisasi TIME TiDB ke format yang aman untuk label dan perbandingan slot.
     */
    protected function normalizeScheduleTime(?string $time, string $fallback): string
    {
        if (! preg_match('/^(\d{1,2}):(\d{2})/', (string) $time, $matches)) {
            return $fallback;
        }

        $hour = (int) $matches[1];
        $minute = (int) $matches[2];
        if ($hour > 24 || $minute > 59 || ($hour === 24 && $minute !== 0)) {
            return $fallback;
        }

        return sprintf('%02d:%02d', $hour, $minute);
    }
}
