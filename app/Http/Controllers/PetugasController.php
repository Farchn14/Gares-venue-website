<?php

namespace App\Http\Controllers;

use App\Mail\ETicketConfirmedMail;
use App\Mail\TerimaKasihOfflineMail;
use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\Lapangan;
use App\Models\Tarif;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class PetugasController extends Controller
{
    /**
     * Dapatkan kode GOR aktif untuk petugas yang sedang login.
     */
    protected function getActiveGorKode(?string $requestedGorKode = null): string
    {
        $user = Auth::user();

        // Jika petugas sudah terikat GOR tertentu, gunakan gor_kode tersebut
        if (!empty($user->gor_kode)) {
            return $user->gor_kode;
        }

        // Jika ada request ganti GOR dan valid
        if (!empty($requestedGorKode) && Lapangan::where('gor_kode', $requestedGorKode)->exists()) {
            return $requestedGorKode;
        }

        // Fallback ke GOR pertama yang tersedia
        return Lapangan::value('gor_kode') ?? 'GOR-BLG';
    }

    /**
     * 1. Halaman Kalender Petugas (Garés — Kalender Petugas.png).
     */
    public function kalender(Request $request)
    {
        // Sinkronisasi status selesai otomatis sebelum kalender dimuat
        Booking::syncStatusSelesai();

        $gorKode = $this->getActiveGorKode($request->query('gor_kode'));

        // Daftar seluruh venue untuk dropdown
        $venueList = Lapangan::select('gor_kode', 'nama_gor')->distinct()->get();
        $currentVenue = Lapangan::where('gor_kode', $gorKode)->first();
        $currentVenueName = $currentVenue?->nama_gor ?? 'GOR Olahraga Garés';

        // Daftar court di GOR ini
        $allCourts = Lapangan::with(['jenisLapangan', 'tarif'])
            ->where('gor_kode', $gorKode)
            ->get();

        // Filter spesifik court jika dipilih
        $selectedCourtId = $request->query('court_id');
        $courtsQuery = Lapangan::with(['jenisLapangan', 'tarif'])->where('gor_kode', $gorKode);
        if (!empty($selectedCourtId)) {
            $courtsQuery->where('id', $selectedCourtId);
        }
        $courts = $courtsQuery->get();

        // Tanggal yang dipilih (default hari ini)
        $selectedDate = $request->query('tanggal', Carbon::today()->toDateString());
        try {
            $carbonDate = Carbon::parse($selectedDate);
        } catch (\Exception $e) {
            $carbonDate = Carbon::today();
            $selectedDate = $carbonDate->toDateString();
        }

        // Susun 7 hari (Senin s/d Minggu) untuk date strip mingguan
        $weekDays = $this->generateWeekDays($carbonDate, $selectedDate);

        // Susun data slot tiap court pada tanggal yang dipilih
        $courtsData = [];
        foreach ($courts as $court) {
            $courtsData[] = $this->buildCourtScheduleData($court, $carbonDate);
        }

        return view('petugas.kalender', compact(
            'venueList',
            'gorKode',
            'currentVenueName',
            'allCourts',
            'selectedCourtId',
            'selectedDate',
            'weekDays',
            'courtsData'
        ));
    }

    /**
     * API JSON untuk memperbarui kalender & slot secara real-time tanpa reload penuh halaman.
     */
    public function getKalenderSlotsJson(Request $request): JsonResponse
    {
        $gorKode = $this->getActiveGorKode($request->query('gor_kode'));
        $selectedDate = $request->query('tanggal', Carbon::today()->toDateString());
        try {
            $carbonDate = Carbon::parse($selectedDate);
        } catch (\Exception $e) {
            $carbonDate = Carbon::today();
            $selectedDate = $carbonDate->toDateString();
        }

        $selectedCourtId = $request->query('court_id');
        $courtsQuery = Lapangan::with(['jenisLapangan', 'tarif'])->where('gor_kode', $gorKode);
        if (!empty($selectedCourtId)) {
            $courtsQuery->where('id', $selectedCourtId);
        }
        $courts = $courtsQuery->get();

        $weekDays = $this->generateWeekDays($carbonDate, $selectedDate);

        $courtsData = [];
        foreach ($courts as $court) {
            $courtsData[] = $this->buildCourtScheduleData($court, $carbonDate);
        }

        return response()->json([
            'success' => true,
            'gor_kode' => $gorKode,
            'tanggal' => $selectedDate,
            'tanggal_formatted' => $carbonDate->locale('id')->isoFormat('dddd, D MMMM Y'),
            'week_days' => $weekDays,
            'courts' => $courtsData,
        ]);
    }

    /**
     * Simpan Booking Offline (Input Petugas Langsung di Tempat).
     */
    public function storeOfflineBooking(Request $request)
    {
        $validated = $request->validate([
            'lapangan_id' => ['required', 'exists:lapangan,id'],
            'tanggal' => ['required', 'date'],
            'jam_mulai' => ['required', 'string'],
            'jam_selesai' => ['required', 'string'],
            'nama_pemesan' => ['required', 'string', 'max:120'],
            'email_pemesan' => ['required', 'email', 'max:150'],
            'no_hp_pemesan' => ['nullable', 'string', 'max:30'],
            'catatan' => ['nullable', 'string', 'max:255'],
        ], [
            'lapangan_id.required' => 'Court lapangan wajib dipilih.',
            'tanggal.required' => 'Tanggal sesi wajib ditentukan.',
            'jam_mulai.required' => 'Jam mulai wajib diisi.',
            'jam_selesai.required' => 'Jam selesai wajib diisi.',
            'nama_pemesan.required' => 'Nama penyewa wajib diisi.',
            'email_pemesan.required' => 'Email penyewa wajib diisi untuk link ulasan & e-ticket.',
            'email_pemesan.email' => 'Format email penyewa tidak valid.',
        ]);

        $court = Lapangan::findOrFail($validated['lapangan_id']);

        // Verifikasi kepemilikan GOR petugas
        $user = Auth::user();
        if ($user->gor_kode && $court->gor_kode !== $user->gor_kode) {
            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'message' => 'Anda tidak memiliki hak akses pada GOR ini.'], 403);
            }
            return back()->with('error', 'Anda tidak memiliki hak akses pada GOR ini.');
        }

        $jamMulai = strlen($validated['jam_mulai']) === 5 ? $validated['jam_mulai'] . ':00' : $validated['jam_mulai'];
        $jamSelesai = strlen($validated['jam_selesai']) === 5 ? $validated['jam_selesai'] . ':00' : $validated['jam_selesai'];

        // Cek anti bentrok jadwal
        if ($this->isSlotBooked($court->id, $validated['tanggal'], $jamMulai, $jamSelesai)) {
            $msg = "Maaf, slot {$validated['jam_mulai']} - {$validated['jam_selesai']} pada tanggal tersebut sudah terisi.";
            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'message' => $msg], 422);
            }
            return back()->with('error', $msg);
        }

        // Hitung tarif
        $harga = $court->hitungTarif($validated['tanggal'], substr($jamMulai, 0, 5)) ?? 80000;

        $kodeBooking = 'GRS-OFF-' . date('ymd') . '-' . strtoupper(Str::random(4));
        $kodeETicket = 'ETK-OFF-' . strtoupper(Str::random(8));

        $booking = Booking::create([
            'kode_booking' => $kodeBooking,
            'kode_e_ticket' => $kodeETicket,
            'user_id' => null, // Offline tanpa akun login
            'petugas_id' => $user->id,
            'lapangan_id' => $court->id,
            'tipe_booking' => Booking::TIPE_OFFLINE,
            'nama_pemesan' => $validated['nama_pemesan'],
            'email_pemesan' => $validated['email_pemesan'],
            'no_hp_pemesan' => $validated['no_hp_pemesan'] ?? null,
            'tanggal' => $validated['tanggal'],
            'jam_mulai' => $jamMulai,
            'jam_selesai' => $jamSelesai,
            'total_harga' => $harga,
            'metode_pembayaran' => 'Tunai / Kasir Venue',
            'status_bayar' => Booking::STATUS_BAYAR_LUNAS,
            'status_booking' => Booking::STATUS_TERKONFIRMASI,
            'batas_reject_at' => null,
            'catatan' => $validated['catatan'] ?? 'Booking offline langsung di venue.',
        ]);

        // Catat ke audit_log
        AuditLog::catat(
            $user->id,
            'petugas',
            'BOOKING_OFFLINE',
            "Petugas {$user->nama} membuat booking offline {$booking->kode_booking} untuk penyewa {$booking->nama_pemesan} di {$court->nama_court}",
            $request->ip()
        );

        // Kirim email ucapan terima kasih dan link ulasan jika email penyewa diisi
        if (!empty($booking->email_pemesan)) {
            try {
                Mail::to($booking->email_pemesan)->send(new TerimaKasihOfflineMail($booking));
                AuditLog::catat(
                    $user->id,
                    'petugas',
                    'EMAIL_TERIMA_KASIH_OFFLINE',
                    "Email ucapan terima kasih dan tautan ulasan court berhasil dikirim ke {$booking->email_pemesan} untuk booking offline {$booking->kode_booking}",
                    $request->ip()
                );
            } catch (\Throwable $e) {
                Log::warning("Gagal mengirim email terima kasih offline {$booking->kode_booking}: " . $e->getMessage());
            }
        }

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => "Booking offline berhasil dibuat untuk {$booking->nama_pemesan}!",
                'booking' => $booking,
            ]);
        }

        return back()->with('success', "Booking offline berhasil disimpan untuk {$booking->nama_pemesan}!");
    }

    /**
     * 2. Halaman Daftar Booking (Garés — Daftar Booking.png).
     */
    public function booking(Request $request)
    {
        // Sinkronisasi status selesai otomatis sebelum daftar booking dimuat
        Booking::syncStatusSelesai();

        $gorKode = $this->getActiveGorKode($request->query('gor_kode'));
        $gorCourtIds = Lapangan::where('gor_kode', $gorKode)->pluck('id');

        $query = Booking::with(['lapangan', 'user'])
            ->whereIn('lapangan_id', $gorCourtIds);

        // Filter Pencarian Multi-Kriteria: Nama Penyewa, Court, ID / Kode Booking, Kode Tiket
        if ($request->filled('cari')) {
            $cari = trim($request->cari);
            $query->where(function ($q) use ($cari) {
                $q->where('nama_pemesan', 'like', "%{$cari}%")
                  ->orWhere('kode_booking', 'like', "%{$cari}%")
                  ->orWhere('kode_e_ticket', 'like', "%{$cari}%")
                  ->orWhere('id', $cari)
                  ->orWhereHas('lapangan', function ($lq) use ($cari) {
                      $lq->where('nama_court', 'like', "%{$cari}%");
                  });
            });
        }

        // Filter Tanggal Kalender (dengan opsi reset tanggal)
        $tanggalFilter = $request->query('tanggal');
        if ($request->filled('tanggal')) {
            $query->where('tanggal', $tanggalFilter);
        }

        // Filter Status sesuai 5 kategori di instruksi & wireframe
        $statusFilter = $request->query('status', 'semua');
        if ($statusFilter === 'pending') {
            // Pending: menunggu tindakan / konfirmasi
            $query->where(function ($q) {
                $q->where('status_booking', Booking::STATUS_MENUNGGU)
                  ->orWhere('status_bayar', Booking::STATUS_BAYAR_BELUM);
            });
        } elseif ($statusFilter === 'terkonfirmasi') {
            // Terkonfirmasi: disetujui petugas
            $query->where('status_booking', Booking::STATUS_TERKONFIRMASI);
        } elseif ($statusFilter === 'reject') {
            // Reject: ditolak petugas maupun dibatalkan / refund
            $query->where(function ($q) {
                $q->whereIn('status_booking', [Booking::STATUS_DIBATALKAN, Booking::STATUS_HANGUS])
                  ->orWhere('status_bayar', Booking::STATUS_BAYAR_REFUND);
            });
        } elseif ($statusFilter === 'selesai') {
            // Selesai: penyewaan selesai
            $query->where('status_booking', Booking::STATUS_SELESAI);
        }

        $bookings = $query->latest('id')->paginate(15)->withQueryString();

        return view('petugas.booking', compact('bookings', 'statusFilter', 'tanggalFilter'));
    }

    /**
     * Detail Booking dalam format JSON untuk modal pop-up.
     */
    public function detailBookingJson(Booking $booking): JsonResponse
    {
        $booking->load(['lapangan', 'user']);

        return response()->json([
            'success' => true,
            'booking' => [
                'id' => $booking->id,
                'kode_booking' => $booking->kode_booking,
                'kode_e_ticket' => $booking->kode_e_ticket ?? '-',
                'nama_pemesan' => $booking->nama_pemesan,
                'email_pemesan' => $booking->email_pemesan ?? '-',
                'no_hp_pemesan' => $booking->no_hp_pemesan ?? '-',
                'court_nama' => $booking->lapangan->nama_court ?? '-',
                'gor_nama' => $booking->lapangan->nama_gor ?? '-',
                'tipe_area' => $booking->lapangan->tipe_area ?? 'Indoor',
                'tanggal' => $booking->tanggal ? $booking->tanggal->locale('id')->isoFormat('dddd, D MMMM Y') : '-',
                'jam_sesi' => substr($booking->jam_mulai, 0, 5) . ' – ' . substr($booking->jam_selesai, 0, 5) . ' WIB',
                'total_harga' => $booking->total_harga,
                'total_harga_formatted' => 'Rp ' . number_format($booking->total_harga, 0, ',', '.'),
                'status_bayar' => $booking->status_bayar,
                'status_booking' => $booking->status_booking,
                'tipe_booking' => $booking->tipe_booking,
                'metode_pembayaran' => $booking->metode_pembayaran ?? 'Online / Simulasi',
                'scanned_at' => $booking->scanned_at ? $booking->scanned_at->format('d/m/Y H:i') . ' WIB' : null,
                'catatan' => $booking->catatan,
            ],
        ]);
    }

    /**
     * Konfirmasi Booking / Bayar oleh Petugas.
     */
    public function konfirmasiBooking(Request $request, Booking $booking): RedirectResponse|JsonResponse
    {
        $user = Auth::user();

        $booking->status_booking = Booking::STATUS_TERKONFIRMASI;
        $booking->status_bayar = Booking::STATUS_BAYAR_LUNAS;
        if (empty($booking->kode_e_ticket)) {
            $booking->kode_e_ticket = 'ETK-' . strtoupper(Str::random(8));
        }
        $booking->petugas_id = $user->id;
        $booking->save();

        // Catat ke audit log
        AuditLog::catat(
            $user->id,
            'petugas',
            'KONFIRMASI_BOOKING',
            "Petugas {$user->nama} mengonfirmasi pesanan {$booking->kode_booking} (Penyewa: {$booking->nama_pemesan})",
            $request->ip()
        );

        // Kirim E-Ticket via Email lengkap dengan Barcode & QR Code
        if (!empty($booking->email_pemesan)) {
            try {
                $booking->loadMissing('lapangan');
                Mail::to($booking->email_pemesan)->send(new ETicketConfirmedMail($booking));
                AuditLog::catat(
                    $booking->user_id,
                    'petugas',
                    'EMAIL_ETICKET_TERKIRIM',
                    "E-Ticket resmi dan Barcode untuk booking {$booking->kode_booking} ({$booking->kode_e_ticket}) berhasil dikirim ke email {$booking->email_pemesan}",
                    $request->ip()
                );
            } catch (\Throwable $e) {
                Log::warning("Gagal mengirim email E-Ticket {$booking->kode_booking}: " . $e->getMessage());
            }
        }

        if ($request->wantsJson()) {
            return response()->json(['success' => true, 'message' => "Booking {$booking->kode_booking} berhasil dikonfirmasi!"]);
        }

        return back()->with('success', "Pesanan {$booking->kode_booking} berhasil dikonfirmasi!");
    }

    /**
     * Batalkan / Reject Booking oleh Petugas.
     */
    public function batalkanBooking(Request $request, Booking $booking): RedirectResponse|JsonResponse
    {
        $user = Auth::user();
        $alasan = $request->input('alasan', 'Dibatalkan / di-reject oleh petugas venue.');

        $booking->status_booking = Booking::STATUS_DIBATALKAN;
        $booking->status_bayar = Booking::STATUS_BAYAR_REFUND;
        $booking->catatan = $alasan;
        $booking->petugas_id = $user->id;
        $booking->save();

        AuditLog::catat(
            $user->id,
            'petugas',
            'BATALKAN_BOOKING',
            "Petugas {$user->nama} membatalkan booking {$booking->kode_booking}. Alasan: {$alasan}",
            $request->ip()
        );

        if ($request->wantsJson()) {
            return response()->json(['success' => true, 'message' => "Pesanan {$booking->kode_booking} berhasil dibatalkan."]);
        }

        return back()->with('success', "Pesanan {$booking->kode_booking} telah dibatalkan.");
    }

    /**
     * Tandai Selesai Booking oleh Petugas.
     */
    public function selesaikanBooking(Request $request, Booking $booking): RedirectResponse|JsonResponse
    {
        $user = Auth::user();

        $booking->status_booking = Booking::STATUS_SELESAI;
        $booking->petugas_id = $user->id;
        $booking->save();

        AuditLog::catat(
            $user->id,
            'petugas',
            'SELESAIKAN_BOOKING',
            "Petugas {$user->nama} menandai sesi booking {$booking->kode_booking} selesai",
            $request->ip()
        );

        if ($request->wantsJson()) {
            return response()->json(['success' => true, 'message' => "Sesi booking {$booking->kode_booking} berhasil ditandai selesai!"]);
        }

        return back()->with('success', "Sesi booking {$booking->kode_booking} telah ditandai selesai!");
    }

    /**
     * Cetak Bukti Pemesanan / E-Ticket PDF.
     */
    public function cetakBukti(Booking $booking)
    {
        $booking->load(['lapangan.jenisLapangan', 'user', 'petugas']);

        $code = $booking->kode_e_ticket ?: $booking->kode_booking;
        $barcodeSvg = \App\Services\BarcodeService::getCode128Svg($code, 55, 2);
        $qrCodeUrl = \App\Services\BarcodeService::getQrCodeUrl($code, 220);

        $pdf = Pdf::loadView('penyewa.e-ticket-pdf', compact('booking', 'barcodeSvg', 'qrCodeUrl'))
            ->setOption(['isRemoteEnabled' => true, 'isHtml5ParserEnabled' => true])
            ->setPaper('a4', 'portrait');

        return $pdf->stream('Bukti-Booking-' . $code . '.pdf');
    }

    /**
     * Unduh Barcode E-Ticket (SVG) untuk Petugas.
     */
    public function unduhBarcode(Booking $booking)
    {
        $code = $booking->kode_e_ticket ?: $booking->kode_booking;
        $svg = \App\Services\BarcodeService::getCode128Svg($code, 80, 2);

        return response($svg, 200, [
            'Content-Type' => 'image/svg+xml',
            'Content-Disposition' => 'attachment; filename="Barcode-' . $code . '.svg"',
        ]);
    }

    /**
     * 3. Halaman Scan E-Ticket (Garés — Scan E-Ticket.png).
     */
    public function scan()
    {
        return view('petugas.scan');
    }

    /**
     * Verifikasi E-Ticket (dari Scan Kamera, Input Manual, maupun Unggah Gambar QR/Barcode).
     */
    public function verifikasiTiket(Request $request): JsonResponse
    {
        $kode = trim((string) $request->input('kode'));

        // Jika kode kosong, periksa apakah ada berkas gambar_tiket / file yang diunggah
        if ($kode === '' && ($request->hasFile('gambar_tiket') || $request->hasFile('file') || $request->hasFile('gambar'))) {
            $file = $request->file('gambar_tiket') ?? $request->file('file') ?? $request->file('gambar');

            $mime = $file->getMimeType();
            $ext = strtolower($file->getClientOriginalExtension());
            $realPath = $file->getRealPath();

            // 1. Periksa jika berkas adalah SVG (baca isi text-nya)
            if ($ext === 'svg' || str_contains($mime, 'svg') || str_contains($mime, 'xml')) {
                $content = @file_get_contents($realPath);
                if ($content && preg_match('/(ETK-[A-Za-z0-9-]+|GRS-[A-Za-z0-9-]+)/i', $content, $matches)) {
                    $kode = strtoupper(trim($matches[1]));
                }
            }

            // 2. Jika belum ditemukan, periksa nama file asli
            if ($kode === '') {
                $origName = $file->getClientOriginalName();
                if (preg_match('/(ETK-[A-Za-z0-9-]+|GRS-[A-Za-z0-9-]+)/i', $origName, $matches)) {
                    $kode = strtoupper(trim($matches[1]));
                }
            }

            // 3. Jika berkas gambar raster dan belum dapat didekode di server
            if ($kode === '') {
                return response()->json([
                    'success' => false,
                    'status' => 'gambar_tidak_terbaca',
                    'badge_text' => 'Gagal Baca Gambar',
                    'badge_color' => 'red',
                    'message' => 'Kode E-Ticket tidak terdeteksi dari berkas gambar yang diunggah. Pastikan gambar QR atau Barcode tajam, jelas, atau gunakan input manual.',
                ], 422);
            }
        }

        if ($kode === '') {
            return response()->json([
                'success' => false,
                'status' => 'kode_kosong',
                'badge_text' => 'Data Kosong',
                'badge_color' => 'red',
                'message' => 'Kode tiket atau unggahan gambar QR/Barcode wajib disediakan.',
            ], 422);
        }
        $user = Auth::user();

        // Cari booking berdasarkan kode e-ticket ATAU kode booking
        $booking = Booking::with(['lapangan', 'user'])
            ->where('kode_e_ticket', $kode)
            ->orWhere('kode_booking', $kode)
            ->first();

        if (!$booking) {
            return response()->json([
                'success' => false,
                'status' => 'tidak_ditemukan',
                'badge_text' => 'Tidak Valid',
                'badge_color' => 'red',
                'message' => "Kode tiket '{$kode}' tidak ditemukan di sistem Garés.",
            ], 404);
        }

        // Cek kepemilikan venue GOR petugas
        if ($user->gor_kode && $booking->lapangan->gor_kode !== $user->gor_kode) {
            return response()->json([
                'success' => false,
                'status' => 'gor_berbeda',
                'badge_text' => 'Venue Berbeda',
                'badge_color' => 'red',
                'message' => "Tiket ini terdaftar untuk {$booking->lapangan->nama_gor}, bukan venue tugas Anda ({$user->gor_kode}).",
                'penyewa' => $booking->nama_pemesan,
                'court_jadwal' => "{$booking->lapangan->nama_court} • " . substr($booking->jam_mulai, 0, 5) . ' - ' . substr($booking->jam_selesai, 0, 5),
                'kode_tiket' => $booking->kode_e_ticket ?? $booking->kode_booking,
            ], 403);
        }

        // Cek apakah tiket sudah pernah di-scan sebelumnya
        if (!empty($booking->scanned_at)) {
            $waktuScan = $booking->scanned_at->format('d/m/Y H:i');
            return response()->json([
                'success' => false,
                'status' => 'sudah_digunakan',
                'badge_text' => 'Sudah Check-in',
                'badge_color' => 'amber',
                'message' => "Tiket ini sudah pernah di-scan sebelumnya pada {$waktuScan} WIB.",
                'penyewa' => $booking->nama_pemesan,
                'court_jadwal' => "{$booking->lapangan->nama_court} • " . substr($booking->jam_mulai, 0, 5) . ' - ' . substr($booking->jam_selesai, 0, 5),
                'kode_tiket' => $booking->kode_e_ticket ?? $booking->kode_booking,
            ]);
        }

        // Cek status booking (jika dibatalkan/hangus)
        if (in_array($booking->status_booking, [Booking::STATUS_DIBATALKAN, Booking::STATUS_HANGUS])) {
            return response()->json([
                'success' => false,
                'status' => 'dibatalkan',
                'badge_text' => 'Dibatalkan',
                'badge_color' => 'red',
                'message' => "Tiket tidak dapat digunakan karena status pesanan telah dibatalkan/hangus.",
                'penyewa' => $booking->nama_pemesan,
                'court_jadwal' => "{$booking->lapangan->nama_court} • " . substr($booking->jam_mulai, 0, 5) . ' - ' . substr($booking->jam_selesai, 0, 5),
                'kode_tiket' => $booking->kode_e_ticket ?? $booking->kode_booking,
            ]);
        }

        // Verifikasi Sukses: Update scanned_at & pastikan status tetap TERKONFIRMASI (belum selesai)
        $booking->scanned_at = Carbon::now('Asia/Jakarta');
        $booking->status_booking = Booking::STATUS_TERKONFIRMASI;
        $booking->petugas_id = $user->id;
        $booking->save();

        // Catat ke audit_log
        AuditLog::catat(
            $user->id,
            'petugas',
            'SCAN_E_TICKET',
            "Petugas {$user->nama} berhasil memverifikasi scan tiket {$booking->kode_e_ticket} untuk {$booking->nama_pemesan} di {$booking->lapangan->nama_court}",
            $request->ip()
        );

        return response()->json([
            'success' => true,
            'status' => 'valid',
            'badge_text' => 'Terkonfirmasi · Sudah Check-in',
            'badge_color' => 'emerald',
            'message' => "Tiket berhasil diverifikasi! Lencana: Terkonfirmasi · Sudah Check-in.",
            'penyewa' => $booking->nama_pemesan,
            'court_jadwal' => "{$booking->lapangan->nama_court} • " . substr($booking->jam_mulai, 0, 5) . ' - ' . substr($booking->jam_selesai, 0, 5),
            'kode_tiket' => $booking->kode_e_ticket ?? $booking->kode_booking,
        ]);
    }

    // -----------------------------------------------------------------
    // Helper Methods
    // -----------------------------------------------------------------

    /**
     * Generate deretan 7 hari (Senin - Minggu) untuk date strip.
     */
    protected function generateWeekDays(Carbon $carbonDate, string $selectedDate): array
    {
        $startOfWeek = $carbonDate->copy()->startOfWeek(); // Senin
        $weekDays = [];
        $dayNames = ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'];

        for ($i = 0; $i < 7; $i++) {
            $day = $startOfWeek->copy()->addDays($i);
            $dayStr = $day->toDateString();
            $weekDays[] = [
                'day_name' => $dayNames[$i],
                'date_str' => $dayStr,
                'day_num' => $day->locale('id')->isoFormat('D MMM'),
                'is_selected' => ($dayStr === $selectedDate),
                'is_sunday' => ($i === 6),
            ];
        }

        return $weekDays;
    }

    /**
     * Susun jadwal dan slot sesi untuk satu court pada tanggal tertentu.
     */
    protected function buildCourtScheduleData(Lapangan $court, Carbon $carbonDate): array
    {
        $dateStr = $carbonDate->toDateString();
        $bukaHour = (int) explode(':', $court->jam_buka)[0];
        $tutupHour = (int) explode(':', $court->jam_tutup)[0];
        if ($tutupHour <= $bukaHour) {
            $tutupHour = 23;
        }

        // Ambil seluruh booking aktif pada court & tanggal ini
        $activeBookings = Booking::where('lapangan_id', $court->id)
            ->where('tanggal', $dateStr)
            ->whereIn('status_booking', [Booking::STATUS_TERKONFIRMASI, Booking::STATUS_SELESAI, Booking::STATUS_MENUNGGU])
            ->get();

        $slots = [];
        $readyCount = 0;

        $now = Carbon::now('Asia/Jakarta');
        $tzDate = $carbonDate->copy()->setTimezone('Asia/Jakarta');
        $isToday = $tzDate->isToday();
        $isPastDate = $tzDate->isPast() && !$isToday;

        for ($hour = $bukaHour; $hour < $tutupHour; $hour++) {
            $jamMulai = sprintf('%02d:00', $hour);
            $jamSelesai = sprintf('%02d:00', $hour + 1);
            $slotStr = "{$jamMulai} - {$jamSelesai}";

            // Sesi terlewat jika tanggal di masa lalu atau jam mulai sudah terlewati pada hari ini (WIB / Asia/Jakarta)
            $slotStartTime = $tzDate->copy()->setTime($hour, 0, 0);
            $isTerlewat = $isPastDate || ($isToday && $slotStartTime->lessThanOrEqualTo($now));

            // Sesi yang jamnya sudah terlewat tidak ditampilkan pada daftar sesi (baik kosong maupun booked)
            if ($isTerlewat) {
                continue;
            }

            // Cek apakah slot ini beririsan dengan booking aktif
            $matchingBooking = $activeBookings->first(function ($b) use ($jamMulai, $jamSelesai) {
                $bMulai = substr($b->jam_mulai, 0, 5);
                $bSelesai = substr($b->jam_selesai, 0, 5);
                return ($bMulai === $jamMulai) || ($bMulai < $jamSelesai && $bSelesai > $jamMulai);
            });

            if ($matchingBooking) {
                // Sesi Terisi (Booked)
                $namaShort = $this->truncateRenterName($matchingBooking->nama_pemesan);
                $slots[] = [
                    'duration' => '60 Menit',
                    'jam_mulai' => $jamMulai,
                    'jam_selesai' => $jamSelesai,
                    'time_str' => $slotStr,
                    'is_booked' => true,
                    'is_terlewat' => false,
                    'booking_id' => $matchingBooking->id,
                    'renter_name' => $namaShort,
                    'full_name' => $matchingBooking->nama_pemesan,
                    'status_label' => "Booked • {$namaShort}",
                    'harga' => $matchingBooking->total_harga,
                ];
            } else {
                // Sesi Siap / Kosong (Ready) & Belum Terlewat
                $readyCount++;
                $harga = $court->hitungTarif($carbonDate, $jamMulai) ?? 80000;
                $slots[] = [
                    'duration' => '60 Menit',
                    'jam_mulai' => $jamMulai,
                    'jam_selesai' => $jamSelesai,
                    'time_str' => $slotStr,
                    'is_booked' => false,
                    'is_terlewat' => false,
                    'booking_id' => null,
                    'renter_name' => null,
                    'full_name' => null,
                    'status_label' => 'Ready',
                    'harga' => $harga,
                ];
            }
        }

        return [
            'id' => $court->id,
            'nama_court' => $court->nama_court,
            'gor_kode' => $court->gor_kode,
            'nama_gor' => $court->nama_gor,
            'foto_court' => $court->foto_court ?: ($court->foto_thumbnail ?: 'https://images.unsplash.com/photo-1546519638-68e109498ffc?w=600&auto=format&fit=crop&q=80'),
            'daftar_foto_court' => $court->daftar_foto_court,
            'jenis_nama' => $court->jenisLapangan->nama ?? 'Olahraga',
            'tipe_area' => $court->tipe_area,
            'jenis_lantai' => $court->jenis_lantai ?? 'Karpet Vinyl',
            'sport_specs' => ($court->jenisLapangan->nama ?? 'Olahraga') . ' • ' . $court->tipe_area . ' • ' . ($court->jenis_lantai ?? 'Karpet Vinyl'),
            'ready_count' => $readyCount,
            'is_penuh' => ($readyCount === 0),
            'slots' => $slots,
        ];
    }

    /**
     * Potong nama penyewa untuk tampilan slot rapi e.g. "Andi Pratama" -> "Andi P.".
     */
    protected function truncateRenterName(string $name): string
    {
        $parts = explode(' ', trim($name));
        if (count($parts) > 1) {
            return $parts[0] . ' ' . strtoupper(substr($parts[1], 0, 1)) . '.';
        }
        return $parts[0];
    }

    /**
     * Cek apakah slot jam tertentu pada tanggal tertentu sudah terisi.
     */
    protected function isSlotBooked(int $courtId, string $tanggal, string $jamMulai, string $jamSelesai): bool
    {
        return Booking::where('lapangan_id', $courtId)
            ->where('tanggal', $tanggal)
            ->whereIn('status_booking', [Booking::STATUS_TERKONFIRMASI, Booking::STATUS_SELESAI, Booking::STATUS_MENUNGGU])
            ->where(function ($q) use ($jamMulai, $jamSelesai) {
                $q->where('jam_mulai', $jamMulai)
                  ->orWhere(function ($sub) use ($jamMulai, $jamSelesai) {
                      $sub->where('jam_mulai', '<', $jamSelesai)
                          ->where('jam_selesai', '>', $jamMulai);
                  });
            })
            ->exists();
    }

    /**
     * Endpoint API JSON untuk pembaruan lonceng notifikasi petugas (booking pending pada GOR miliknya).
     */
    public function getNotifikasiRingan(Request $request): JsonResponse
    {
        $gorKode = $this->getActiveGorKode($request->query('gor_kode'));
        $gorCourtIds = Lapangan::where('gor_kode', $gorKode)->pluck('id');

        $pendingBookings = Booking::with('lapangan')
            ->whereIn('lapangan_id', $gorCourtIds)
            ->where('status_booking', Booking::STATUS_MENUNGGU)
            ->where('status_bayar', Booking::STATUS_BAYAR_LUNAS)
            ->latest('id')
            ->take(10)
            ->get();

        $items = $pendingBookings->map(function ($b) {
            return [
                'id' => $b->id,
                'kode_booking' => $b->kode_booking,
                'nama_pemesan' => $b->nama_pemesan,
                'nama_court' => $b->lapangan->nama_court ?? 'Court',
                'tanggal' => $b->tanggal->format('d/m/Y'),
                'jam' => substr($b->jam_mulai, 0, 5) . ' - ' . substr($b->jam_selesai, 0, 5),
                'total_harga' => 'Rp ' . number_format($b->total_harga, 0, ',', '.'),
                'url' => route('petugas.booking', ['cari' => $b->kode_booking]),
            ];
        });

        return response()->json([
            'count' => $pendingBookings->count(),
            'items' => $items,
        ]);
    }
}
