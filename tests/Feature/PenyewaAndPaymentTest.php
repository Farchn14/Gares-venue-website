<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\JenisLapangan;
use App\Models\Lapangan;
use App\Models\Tarif;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Str;
use Tests\TestCase;

class PenyewaAndPaymentTest extends TestCase
{
    protected User $penyewa;
    protected Lapangan $lapangan;

    protected function setUp(): void
    {
        parent::setUp();

        $this->penyewa = User::where('role', User::ROLE_PENYEWA)->first() ?? User::factory()->create([
            'role' => User::ROLE_PENYEWA,
            'nama' => 'Penyewa Test Garés',
            'email' => 'penyewa.test@example.com',
            'password' => bcrypt('password'),
        ]);

        $this->lapangan = Lapangan::first();
        if (!$this->lapangan) {
            $jenis = JenisLapangan::first() ?? JenisLapangan::create([
                'nama' => 'Badminton',
                'ikon' => 'ri-shuttlecock-line',
                'deskripsi' => 'Badminton test',
            ]);
            $this->lapangan = Lapangan::create([
                'gor_kode' => 'GOR-BLG',
                'nama_gor' => 'GOR Bulungan Arena',
                'nama_court' => 'Court 1 - Badminton A (Vinyl)',
                'jenis_lapangan_id' => $jenis->id,
                'kota' => 'Jakarta Selatan',
                'alamat' => 'Jl. Bulungan No. 1, Kebayoran Baru',
                'jam_buka' => '08:00:00',
                'jam_tutup' => '22:00:00',
                'jam_mulai_lampu' => '17:00:00',
                'durasi_menit' => 60,
                'status' => 'aktif',
            ]);
            Tarif::create([
                'lapangan_id' => $this->lapangan->id,
                'jenis_hari' => 'weekday',
                'jenis_waktu' => 'siang',
                'harga' => 75000,
            ]);
        }
    }

    /**
     * 1. Halaman Beranda Penyewa: hero, dropdown filter, tentang layanan, dan form keluhan.
     */
    public function test_beranda_page_renders_with_hero_and_filters(): void
    {
        $response = $this->get(route('beranda'));

        $response->assertStatus(200);
        $response->assertSee('Reservasi Lapangan Olahraga Tanpa Ribet');
        $response->assertSeeText('Cari & Sewa Lapangan Sekarang Juga');
        $response->assertSee('Kenapa Harus Sewa Lapangan di Garés?');
        $response->assertSee('Laporkan Masalah atau Keluhan');
        $response->assertSee('Saya bukan robot (I am not a robot)');
        $response->assertSee('cs@gares.id');
        $response->assertSee('0811-2233-4455');
        // Verifikasi keberadaan floating bottom navbar tunggal dan dock line handle
        $response->assertSee('floating-bottom-nav');
        $response->assertSee('floating-navbar-dock');
        $response->assertSee('hide-navbar-btn');
    }

    /**
     * 2. Form Laporan Keluhan: wajib centang robot check & validasi tantangan anti-bot.
     */
    public function test_beranda_lapor_keluhan_validates_robot_check_and_records_audit_log(): void
    {
        // Gagal tanpa robot_check
        $responseFail = $this->post(route('keluhan.post'), [
            'nama_kontak' => 'Budi Santoso',
            'kategori_masalah' => 'Kendala Proses Reservasi',
            'deskripsi_masalah' => 'Sistem lambat saat memilih jadwal malam.',
        ]);
        $responseFail->assertSessionHasErrors('robot_check');

        // Gagal jika jawaban captcha tantangan salah
        $responseWrongCaptcha = $this->withSession(['captcha_solution' => 15])
            ->post(route('keluhan.post'), [
                'nama_kontak' => 'Budi Santoso',
                'kategori_masalah' => 'Kendala Proses Reservasi',
                'deskripsi_masalah' => 'Sistem lambat saat memilih jadwal malam.',
                'robot_check' => '1',
                'captcha_answer' => '99',
            ]);
        $responseWrongCaptcha->assertSessionHasErrors('captcha_answer');

        // Berhasil dengan robot_check dan captcha yang valid
        $responseSuccess = $this->withSession(['captcha_solution' => 15])
            ->post(route('keluhan.post'), [
                'nama_kontak' => 'Budi Santoso',
                'kategori_masalah' => 'Kendala Proses Reservasi',
                'deskripsi_masalah' => 'Sistem lambat saat memilih jadwal malam.',
                'robot_check' => '1',
                'captcha_answer' => '15',
            ]);

        $responseSuccess->assertRedirect();
        $responseSuccess->assertSessionHas('success');

        // Pastikan tercatat di audit_log
        $this->assertDatabaseHas('audit_log', [
            'aksi' => 'LAPORAN_MASALAH',
        ]);
    }

    /**
     * 3. Halaman Katalog Lapangan: filter kategori cabang olahraga dan kota.
     */
    public function test_katalog_lapangan_renders_and_filters(): void
    {
        $response = $this->get(route('lapangan.index'));
        $response->assertStatus(200);
        $response->assertSee('Semua Cabang Olahraga');
        $response->assertSee('Semua Lokasi');
        $response->assertSee('Filter');

        // Filter kategori yang ada
        $jenis = JenisLapangan::first();
        if ($jenis) {
            $filterResponse = $this->get(route('lapangan.index', ['kategori' => $jenis->id]));
            $filterResponse->assertStatus(200);
        }
    }

    /**
     * 4. Halaman Katalog: sortir dan rentang harga.
     */
    public function test_katalog_lapangan_sorts_and_price_ranges(): void
    {
        $response = $this->get(route('lapangan.index', [
            'sort' => 'termurah',
            'harga_min' => '10000',
            'harga_max' => '500000',
        ]));

        $response->assertStatus(200);
    }

    /**
     * 5. Halaman Detail Lapangan: jadwal court, fasilitas, jam operasional, ulasan ringkas tanpa bintang.
     */
    public function test_detail_lapangan_renders_court_slots_and_no_status_badges_on_calendar(): void
    {
        $response = $this->get(route('lapangan.show', $this->lapangan));

        $response->assertStatus(200);
        $response->assertSee($this->lapangan->nama_gor);
        $response->assertSee($this->lapangan->nama_court);
        $response->assertSee('Waktu Operasional');
        $response->assertSee('Lokasi Google Maps');
        $response->assertSee('Pilih Lapangan');
        $response->assertSee('Filter Waktu');

        // Pastikan tidak ada badge status terlewat/holiday/ready pada header kalender hari
        $response->assertDontSee('Status: Ready');
        $response->assertDontSee('Status: Holiday');
    }

    /**
     * 6. Tambah ke keranjang membuat booking berstatus draft keranjang.
     */
    public function test_tambah_ke_keranjang_creates_draft_booking(): void
    {
        $tanggal = Carbon::now()->addDays(20)->toDateString();

        $response = $this->actingAs($this->penyewa)
            ->post(route('keranjang.tambah'), [
                'lapangan_id' => $this->lapangan->id,
                'tanggal' => $tanggal,
                'slots' => ['09:00 - 10:00'],
            ]);

        $response->assertRedirect(route('pesanan.index', ['tab' => 'keranjang']));

        $this->assertDatabaseHas('booking', [
            'user_id' => $this->penyewa->id,
            'lapangan_id' => $this->lapangan->id,
            'tanggal' => $tanggal,
            'jam_mulai' => '09:00:00',
            'status_bayar' => Booking::STATUS_BAYAR_KERANJANG,
            'status_booking' => Booking::STATUS_DRAFT,
        ]);
    }

    /**
     * 7. Validasi bentrok jadwal (mencegah double booking).
     */
    public function test_tambah_ke_keranjang_prevents_double_booking(): void
    {
        $tanggal = Carbon::now()->addDays(21)->toDateString();

        // Buat booking terkonfirmasi terlebih dahulu pada slot 10:00 - 11:00
        Booking::create([
            'kode_booking' => 'GRS-CONF-' . strtoupper(Str::random(6)),
            'kode_e_ticket' => 'ETK-TEST-' . strtoupper(Str::random(6)),
            'user_id' => $this->penyewa->id,
            'lapangan_id' => $this->lapangan->id,
            'tipe_booking' => Booking::TIPE_ONLINE,
            'nama_pemesan' => $this->penyewa->nama,
            'email_pemesan' => $this->penyewa->email,
            'tanggal' => $tanggal,
            'jam_mulai' => '10:00:00',
            'jam_selesai' => '11:00:00',
            'total_harga' => 100000,
            'status_bayar' => Booking::STATUS_BAYAR_LUNAS,
            'status_booking' => Booking::STATUS_TERKONFIRMASI,
        ]);

        // Coba pesan slot yang sama
        $response = $this->actingAs($this->penyewa)
            ->post(route('keranjang.tambah'), [
                'lapangan_id' => $this->lapangan->id,
                'tanggal' => $tanggal,
                'slots' => ['10:00 - 11:00'],
            ]);

        $response->assertSessionHas('error');
    }

    /**
     * 8. Halaman Pesanan (3 Tab): Keranjang, Pesanan, Riwayat, dan tanpa footer ($hideFooter = true).
     */
    public function test_pesanan_tabs_render_correctly_with_hide_footer(): void
    {
        $response = $this->actingAs($this->penyewa)->get(route('pesanan.index'));

        $response->assertStatus(200);
        $response->assertSee('Keranjang');
        $response->assertSee('Pesanan');
        $response->assertSee('Riwayat');

        // Pastikan tidak menampilkan footer Garés pada halaman Pesanan sesuai aturan keras
        $response->assertDontSee('Layanan Pelanggan (CS)');
    }

    /**
     * 9. Hapus item keranjang (single & massal).
     */
    public function test_hapus_keranjang_and_mass_delete(): void
    {
        $b1 = Booking::create([
            'kode_booking' => 'GRS-DEL-1',
            'user_id' => $this->penyewa->id,
            'lapangan_id' => $this->lapangan->id,
            'tipe_booking' => Booking::TIPE_ONLINE,
            'nama_pemesan' => $this->penyewa->nama,
            'tanggal' => Carbon::now()->addDays(22)->toDateString(),
            'jam_mulai' => '13:00:00',
            'jam_selesai' => '14:00:00',
            'total_harga' => 80000,
            'status_bayar' => Booking::STATUS_BAYAR_KERANJANG,
            'status_booking' => Booking::STATUS_DRAFT,
        ]);

        $b2 = Booking::create([
            'kode_booking' => 'GRS-DEL-2',
            'user_id' => $this->penyewa->id,
            'lapangan_id' => $this->lapangan->id,
            'tipe_booking' => Booking::TIPE_ONLINE,
            'nama_pemesan' => $this->penyewa->nama,
            'tanggal' => Carbon::now()->addDays(22)->toDateString(),
            'jam_mulai' => '14:00:00',
            'jam_selesai' => '15:00:00',
            'total_harga' => 80000,
            'status_bayar' => Booking::STATUS_BAYAR_KERANJANG,
            'status_booking' => Booking::STATUS_DRAFT,
        ]);

        // Hapus single
        $delResponse = $this->actingAs($this->penyewa)->delete(route('keranjang.hapus', $b1));
        $delResponse->assertRedirect();
        $this->assertDatabaseMissing('booking', ['id' => $b1->id]);

        // Hapus massal
        $massResponse = $this->actingAs($this->penyewa)->post(route('keranjang.hapus_massal'), [
            'selected_ids' => [$b2->id],
        ]);
        $massResponse->assertRedirect();
        $this->assertDatabaseMissing('booking', ['id' => $b2->id]);
    }

    /**
     * 10. Halaman Proses Pembayaran: antarmuka simulasi sandbox & ringkasan rincian harga.
     */
    public function test_pembayaran_proses_renders_simulation_interface(): void
    {
        $booking = Booking::create([
            'kode_booking' => 'GRS-PAY-' . strtoupper(Str::random(6)),
            'user_id' => $this->penyewa->id,
            'lapangan_id' => $this->lapangan->id,
            'tipe_booking' => Booking::TIPE_ONLINE,
            'nama_pemesan' => $this->penyewa->nama,
            'tanggal' => Carbon::now()->addDays(23)->toDateString(),
            'jam_mulai' => '16:00:00',
            'jam_selesai' => '17:00:00',
            'total_harga' => 120000,
            'status_bayar' => Booking::STATUS_BAYAR_BELUM,
            'status_booking' => Booking::STATUS_MENUNGGU,
        ]);

        $response = $this->actingAs($this->penyewa)
            ->get(route('pembayaran.proses', ['booking_ids' => $booking->id]));

        $response->assertStatus(200);
        $response->assertSee('Proses Pembayaran');
        $response->assertSee('Metode Pembayaran');
        $response->assertSee('Simulasikan Pembayaran Berhasil');
        $response->assertSee('Rp 120.000');
    }

    /**
     * 11. Konfirmasi Pembayaran Berhasil: mengubah status jadi lunas & terkonfirmasi, generate E-Ticket, dan audit_log.
     */
    public function test_pembayaran_konfirmasi_marks_booking_paid_and_creates_e_ticket(): void
    {
        $randomDays = rand(40, 80);
        $uniqueHour = rand(6, 21);
        $jamMulai = sprintf('%02d:00:00', $uniqueHour);
        $jamSelesai = sprintf('%02d:00:00', $uniqueHour + 1);

        $booking = Booking::create([
            'kode_booking' => 'GRS-CONFIRM-' . strtoupper(Str::random(5)),
            'user_id' => $this->penyewa->id,
            'lapangan_id' => $this->lapangan->id,
            'tipe_booking' => Booking::TIPE_ONLINE,
            'nama_pemesan' => $this->penyewa->nama,
            'tanggal' => Carbon::now()->addDays($randomDays)->toDateString(),
            'jam_mulai' => $jamMulai,
            'jam_selesai' => $jamSelesai,
            'total_harga' => 110000,
            'status_bayar' => Booking::STATUS_BAYAR_BELUM,
            'status_booking' => Booking::STATUS_MENUNGGU,
        ]);

        $response = $this->actingAs($this->penyewa)
            ->post(route('pembayaran.konfirmasi'), [
                'booking_ids' => (string) $booking->id,
                'metode_pembayaran' => 'QRIS Instan',
            ]);

        $response->assertRedirect(route('pesanan.index', ['tab' => 'pesanan']));
        $response->assertSessionHas('success');

        $booking->refresh();
        $this->assertEquals(Booking::STATUS_BAYAR_LUNAS, $booking->status_bayar);
        $this->assertEquals(Booking::STATUS_MENUNGGU, $booking->status_booking);
        $this->assertNotNull($booking->kode_e_ticket);
        $this->assertNotNull($booking->batas_reject_at);

        // Pastikan tercatat di audit_log
        $this->assertDatabaseHas('audit_log', [
            'user_id' => $this->penyewa->id,
            'aksi' => 'PEMBAYARAN_BERHASIL',
        ]);
    }

    /**
     * 11b. Slot locking: Slot berstatus 'menunggu' (sedang diproses) terkunci dan dicegah dipesan orang lain.
     */
    public function test_slot_locking_prevents_other_user_from_booking_menunggu_slot(): void
    {
        $lockDays = rand(85, 120);
        $tanggal = Carbon::now()->addDays($lockDays)->toDateString();

        // Penyewa A memiliki booking berstatus 'menunggu'
        Booking::create([
            'kode_booking' => 'GRS-LOCK-' . strtoupper(Str::random(5)),
            'user_id' => $this->penyewa->id,
            'lapangan_id' => $this->lapangan->id,
            'tipe_booking' => Booking::TIPE_ONLINE,
            'nama_pemesan' => $this->penyewa->nama,
            'tanggal' => $tanggal,
            'jam_mulai' => '14:00:00',
            'jam_selesai' => '15:00:00',
            'total_harga' => 90000,
            'status_bayar' => Booking::STATUS_BAYAR_LUNAS,
            'status_booking' => Booking::STATUS_MENUNGGU,
        ]);

        // Penyewa B mencoba memilih slot yang sama
        $penyewaB = User::factory()->create([
            'role' => User::ROLE_PENYEWA,
            'email' => 'penyewa.b.' . time() . '@example.com',
            'password' => bcrypt('password'),
        ]);

        $response = $this->actingAs($penyewaB)
            ->post(route('keranjang.tambah'), [
                'lapangan_id' => $this->lapangan->id,
                'tanggal' => $tanggal,
                'slots' => ['14:00 - 15:00'],
            ]);

        $response->assertSessionHas('error');
    }

    /**
     * 11c. Unduh E-Ticket PDF: hanya bisa diunduh setelah status terkonfirmasi petugas.
     */
    public function test_unduh_eticket_pdf_success_when_terkonfirmasi_and_warns_when_menunggu(): void
    {
        $pdfDays = rand(121, 150);
        $tanggal = Carbon::now()->addDays($pdfDays)->toDateString();

        // 1. Status 'menunggu' -> ditolak dengan warning
        $bookingMenunggu = Booking::create([
            'kode_booking' => 'GRS-PDF-1-' . strtoupper(Str::random(6)),
            'kode_e_ticket' => 'ETK-PDF-' . strtoupper(Str::random(8)),
            'user_id' => $this->penyewa->id,
            'lapangan_id' => $this->lapangan->id,
            'tipe_booking' => Booking::TIPE_ONLINE,
            'nama_pemesan' => $this->penyewa->nama,
            'email_pemesan' => $this->penyewa->email,
            'tanggal' => $tanggal,
            'jam_mulai' => '08:00:00',
            'jam_selesai' => '09:00:00',
            'total_harga' => 85000,
            'status_bayar' => Booking::STATUS_BAYAR_LUNAS,
            'status_booking' => Booking::STATUS_MENUNGGU,
        ]);

        $responseMenunggu = $this->actingAs($this->penyewa)
            ->get(route('pesanan.eticket.pdf', $bookingMenunggu));

        $responseMenunggu->assertRedirect();
        $responseMenunggu->assertSessionHas('warning');

        // 2. Status 'terkonfirmasi' -> berhasil mengunduh file PDF
        $bookingTerkonfirmasi = Booking::create([
            'kode_booking' => 'GRS-PDF-2-' . strtoupper(Str::random(6)),
            'kode_e_ticket' => 'ETK-PDF-' . strtoupper(Str::random(8)),
            'user_id' => $this->penyewa->id,
            'lapangan_id' => $this->lapangan->id,
            'tipe_booking' => Booking::TIPE_ONLINE,
            'nama_pemesan' => $this->penyewa->nama,
            'email_pemesan' => $this->penyewa->email,
            'tanggal' => $tanggal,
            'jam_mulai' => '09:00:00',
            'jam_selesai' => '10:00:00',
            'total_harga' => 85000,
            'status_bayar' => Booking::STATUS_BAYAR_LUNAS,
            'status_booking' => Booking::STATUS_TERKONFIRMASI,
        ]);

        $responseTerkonfirmasi = $this->actingAs($this->penyewa)
            ->get(route('pesanan.eticket.pdf', $bookingTerkonfirmasi));

        $responseTerkonfirmasi->assertStatus(200);
        $responseTerkonfirmasi->assertHeader('content-type', 'application/pdf');
    }

    /**
     * 12. Reject pesanan oleh penyewa dalam batas waktu yang sah.
     */
    public function test_reject_pesanan_within_limit_updates_status(): void
    {
        $booking = Booking::create([
            'kode_booking' => 'GRS-REJECT-' . strtoupper(Str::random(5)),
            'kode_e_ticket' => 'ETK-REJ-' . strtoupper(Str::random(6)),
            'user_id' => $this->penyewa->id,
            'lapangan_id' => $this->lapangan->id,
            'tipe_booking' => Booking::TIPE_ONLINE,
            'nama_pemesan' => $this->penyewa->nama,
            'tanggal' => Carbon::now()->addDays(25)->toDateString(),
            'jam_mulai' => '18:00:00',
            'jam_selesai' => '19:00:00',
            'total_harga' => 95000,
            'status_bayar' => Booking::STATUS_BAYAR_LUNAS,
            'status_booking' => Booking::STATUS_TERKONFIRMASI,
            'batas_reject_at' => Carbon::now()->addHours(5),
            'scanned_at' => null,
        ]);

        $response = $this->actingAs($this->penyewa)
            ->post(route('pesanan.reject', $booking));

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $booking->refresh();
        $this->assertEquals(Booking::STATUS_DIBATALKAN, $booking->status_booking);
        $this->assertEquals(Booking::STATUS_BAYAR_REFUND, $booking->status_bayar);

        $this->assertDatabaseHas('audit_log', [
            'user_id' => $this->penyewa->id,
            'aksi' => 'REJECT_PESANAN',
        ]);
    }

    /**
     * 13. Reject pesanan ditolak bila tiket sudah pernah di-scan oleh petugas venue.
     */
    public function test_reject_pesanan_fails_if_already_scanned(): void
    {
        $booking = Booking::create([
            'kode_booking' => 'GRS-SCANNED-' . strtoupper(Str::random(5)),
            'kode_e_ticket' => 'ETK-SCN-' . strtoupper(Str::random(6)),
            'user_id' => $this->penyewa->id,
            'lapangan_id' => $this->lapangan->id,
            'tipe_booking' => Booking::TIPE_ONLINE,
            'nama_pemesan' => $this->penyewa->nama,
            'tanggal' => Carbon::now()->addDays(26)->toDateString(),
            'jam_mulai' => '19:00:00',
            'jam_selesai' => '20:00:00',
            'total_harga' => 95000,
            'status_bayar' => Booking::STATUS_BAYAR_LUNAS,
            'status_booking' => Booking::STATUS_TERKONFIRMASI,
            'scanned_at' => Carbon::now(),
        ]);

        $response = $this->actingAs($this->penyewa)
            ->post(route('pesanan.reject', $booking));

        $response->assertSessionHas('error');
        $booking->refresh();
        $this->assertEquals(Booking::STATUS_TERKONFIRMASI, $booking->status_booking);
    }

    /**
     * 14. Kirim Ulasan & rating untuk pesanan yang telah selesai.
     */
    public function test_kirim_ulasan_for_finished_booking(): void
    {
        $booking = Booking::create([
            'kode_booking' => 'GRS-DONE-' . strtoupper(Str::random(5)),
            'user_id' => $this->penyewa->id,
            'lapangan_id' => $this->lapangan->id,
            'tipe_booking' => Booking::TIPE_ONLINE,
            'nama_pemesan' => $this->penyewa->nama,
            'tanggal' => Carbon::now()->subDays(2)->toDateString(),
            'jam_mulai' => '19:00:00',
            'jam_selesai' => '20:00:00',
            'total_harga' => 85000,
            'status_bayar' => Booking::STATUS_BAYAR_LUNAS,
            'status_booking' => Booking::STATUS_SELESAI,
        ]);

        $response = $this->actingAs($this->penyewa)
            ->post(route('pesanan.ulasan', $booking), [
                'rating' => 5,
                'ulasan' => 'Court sangat terawat dan pencahayaannya nyaman!',
            ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $booking->refresh();
        $this->assertEquals(5, $booking->rating);
        $this->assertEquals('Court sangat terawat dan pencahayaannya nyaman!', $booking->ulasan);
    }

    /**
     * 15. Webhook Midtrans menerima notifikasi settlement.
     */
    public function test_webhook_midtrans_handles_settlement(): void
    {
        $response = $this->postJson(route('payment.webhook.midtrans'), [
            'order_id' => 'ORDER-TEST-123456',
            'status_code' => '200',
            'transaction_status' => 'settlement',
            'gross_amount' => '150000.00',
        ]);

        $response->assertStatus(200);
        $response->assertJson(['status' => 'ok']);
    }

    /**
     * 16. Halaman FAQ: Accordion Pertanyaan yang Sering Diajukan.
     */
    public function test_faq_page_renders_clean_accordion(): void
    {
        $response = $this->get(route('faq'));

        $response->assertStatus(200);
        $response->assertSee('FAQ');
        $response->assertSee('Pertanyaan yang sering diajukan seputar reservasi lapangan di Garés.');
        $response->assertSee('Apa itu Garés?');
        $response->assertSee('Bagaimana alur untuk menyewa lapangan?');
        $response->assertSeeText('Bagaimana ketentuan Reject & hangus E-Ticket pesanan?');
        $response->assertSee('Bisakah saya langsung datang ke tempat untuk menyewa lapangan?');
        $response->assertSee('cs@gares.id');
        $response->assertSee('0811-2233-4455');
    }

    /**
     * 17. Navbar Atas & Floating Bottom Navbar:
     * Header atas berisi logo, keranjang, dropdown profil menuju /profil,
     * serta search bar di katalog; floating bottom navbar hanya berisi menu halaman.
     */
    public function test_top_navbar_and_floating_navbar_structure(): void
    {
        // Akses sebagai pengguna login
        $response = $this->actingAs($this->penyewa)->get(route('lapangan.index'));
        $response->assertStatus(200);

        // Header atas memiliki logo, search bar lapangan, keranjang, dan tombol profil
        $response->assertSee('navbar-top-search');
        $response->assertSee('top-profile-button');
        $response->assertSee(route('profil.index'));
        $response->assertSee('ri-shopping-cart-2-line');

        // Floating navbar memiliki menu Beranda, Lapangan, Pesanan, FAQ, dan dock handle
        $response->assertSee('floating-bottom-nav');
        $response->assertSee('floating-navbar-dock');
        $response->assertSee('hide-navbar-btn');
    }

    /**
     * 18. Halaman Profil & Fitur Ubah Username serta Password.
     */
    public function test_profile_page_and_update_username_and_password(): void
    {
        // Buat user tersendiri khusus untuk pengujian profil agar idempoten
        $testUser = User::factory()->create([
            'role' => User::ROLE_PENYEWA,
            'nama' => 'Penyewa Profil Test',
            'username' => 'profil_' . strtolower(Str::random(6)),
            'email' => 'profil.' . Str::random(6) . '@example.com',
            'password' => bcrypt('password'),
        ]);

        // Guest diarahkan ke login
        $this->get(route('profil.index'))->assertRedirect(route('login'));

        // Pengguna terautentikasi dapat melihat profil
        $response = $this->actingAs($testUser)->get(route('profil.index'));
        $response->assertStatus(200);
        $response->assertSee($testUser->nama);
        $response->assertSee($testUser->username);
        $response->assertSee('Ubah Username');
        $response->assertSee('Ubah Kata Sandi');

        // Ubah Username Sukses
        $newUsername = 'penyewa_' . strtolower(Str::random(6));
        $updateUserRes = $this->actingAs($testUser)->put(route('profil.username'), [
            'username' => $newUsername,
        ]);
        $updateUserRes->assertRedirect();
        $updateUserRes->assertSessionHas('success');

        $testUser->refresh();
        $this->assertEquals($newUsername, $testUser->username);

        // Tercatat di audit_log
        $this->assertDatabaseHas('audit_log', [
            'user_id' => $testUser->id,
            'aksi' => 'UBAH_USERNAME',
        ]);

        // Ubah Password Gagal jika Password Lama Salah
        $updatePassFail = $this->actingAs($testUser)->put(route('profil.password'), [
            'password_lama' => 'salah_password',
            'password_baru' => 'newpassword123',
            'password_baru_confirmation' => 'newpassword123',
        ]);
        $updatePassFail->assertSessionHasErrors('password_lama');

        // Ubah Password Sukses dengan Password Lama yang Benar
        $updatePassSuccess = $this->actingAs($testUser)->put(route('profil.password'), [
            'password_lama' => 'password',
            'password_baru' => 'newpassword123',
            'password_baru_confirmation' => 'newpassword123',
        ]);
        $updatePassSuccess->assertRedirect();
        $updatePassSuccess->assertSessionHas('success');

        // Tercatat di audit_log
        $this->assertDatabaseHas('audit_log', [
            'user_id' => $testUser->id,
            'aksi' => 'UBAH_PASSWORD',
        ]);
    }

    /**
     * 19. Endpoint Asinkron Pemilihan Tanggal & Slot Jadwal Court JSON.
     */
    public function test_async_court_slots_json_endpoint(): void
    {
        $today = Carbon::today()->toDateString();
        $response = $this->getJson(route('lapangan.slots.json', [
            'lapangan' => $this->lapangan->id,
            'tanggal' => $today,
        ]));

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'success',
            'tanggal',
            'tanggal_formatted',
            'courts' => [
                '*' => [
                    'id',
                    'nama_court',
                    'status',
                    'tersedia_count',
                    'slots' => [
                        '*' => [
                            'slot_str',
                            'jam_mulai',
                            'jam_selesai',
                            'is_booked',
                            'is_malam',
                            'harga',
                            'harga_formatted',
                        ],
                    ],
                ],
            ],
        ]);
        $this->assertTrue($response->json('success'));
        $this->assertEquals($today, $response->json('tanggal'));
    }

    /**
     * 20. Halaman Semua Ulasan (/lapangan/{id}/ulasan) & Filter Court serta Bintang.
     */
    public function test_all_reviews_page_and_filtering(): void
    {
        $response = $this->get(route('lapangan.ulasan', $this->lapangan));

        $response->assertStatus(200);
        $response->assertSee('Semua Ulasan Pelanggan');
        $response->assertSee($this->lapangan->nama_gor);
        $response->assertSee('Filter Berdasarkan Court');
        $response->assertSee('Filter Rating Bintang');

        // Filter per bintang
        $responseFilterBintang = $this->get(route('lapangan.ulasan', [
            'lapangan' => $this->lapangan->id,
            'bintang' => 5,
        ]));
        $responseFilterBintang->assertStatus(200);

        // Filter per court
        $responseFilterCourt = $this->get(route('lapangan.ulasan', [
            'lapangan' => $this->lapangan->id,
            'court_id' => $this->lapangan->id,
        ]));
        $responseFilterCourt->assertStatus(200);
    }

    /**
     * 21. Modal Konfirmasi Logout di Penyewa, Petugas, dan Admin.
     */
    public function test_modal_logout_is_rendered_in_all_role_layouts(): void
    {
        // 1. Penyewa
        $responsePenyewa = $this->actingAs($this->penyewa)->get(route('beranda'));
        $responsePenyewa->assertStatus(200);
        $responsePenyewa->assertSee('modal-logout-penyewa');
        $responsePenyewa->assertSee('Konfirmasi Keluar Akun');
        $responsePenyewa->assertSee('bukaModalLogoutPenyewa()');

        // 2. Petugas
        $petugas = User::factory()->create([
            'role' => 'petugas',
            'gor_kode' => $this->lapangan->kode_lapangan,
        ]);
        $responsePetugas = $this->actingAs($petugas)->get(route('petugas.kalender'));
        $responsePetugas->assertStatus(200);
        $responsePetugas->assertSee('modal-logout-petugas');
        $responsePetugas->assertSee('bukaModalLogoutPetugas()');

        // 3. Admin
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);
        $responseAdmin = $this->actingAs($admin)->get(route('admin.lapangan'));
        $responseAdmin->assertStatus(200);
        $responseAdmin->assertSee('modal-logout-admin');
        $responseAdmin->assertSee('bukaModalLogoutAdmin()');
    }

    /**
     * 22. Multi-label Cabang Olahraga pada Lapangan.
     */
    public function test_multi_label_cabang_olahraga_on_lapangan(): void
    {
        $this->lapangan->cabang_olahraga = ['Badminton', 'Futsal', 'Padel'];
        $this->lapangan->save();

        $this->assertEquals(['Badminton', 'Futsal', 'Padel'], $this->lapangan->fresh()->daftar_cabang_olahraga);

        $responseCatalog = $this->get(route('lapangan.index'));
        $responseCatalog->assertStatus(200);
        $responseCatalog->assertSee('Badminton');
        $responseCatalog->assertSee('Futsal');
        $responseCatalog->assertSee('Padel');
    }

    /**
     * 23. Modal Detail Pesanan Menunggu Konfirmasi Petugas.
     */
    public function test_pending_confirmation_order_shows_detail_button_and_modal(): void
    {
        $booking = Booking::create([
            'kode_booking' => 'BK-PENDING-001',
            'user_id' => $this->penyewa->id,
            'lapangan_id' => $this->lapangan->id,
            'tipe_booking' => Booking::TIPE_ONLINE,
            'nama_pemesan' => $this->penyewa->nama,
            'email_pemesan' => $this->penyewa->email,
            'no_hp_pemesan' => '08123456789',
            'tanggal' => Carbon::now('Asia/Jakarta')->addDays(3)->toDateString(),
            'jam_mulai' => '10:00:00',
            'jam_selesai' => '11:00:00',
            'total_harga' => 75000,
            'status_booking' => Booking::STATUS_MENUNGGU,
            'status_bayar' => Booking::STATUS_BAYAR_LUNAS,
            'metode_pembayaran' => 'qris',
        ]);

        $response = $this->actingAs($this->penyewa)->get(route('pesanan.index', ['tab' => 'pesanan']));
        $response->assertStatus(200);
        $response->assertSee('Detail Pesanan');
        $response->assertSee('bukaModalDetailPending');
        $response->assertSee('modal-detail-pending');
        $response->assertSee('Menunggu Konfirmasi Petugas');

        // Bersihkan data booking test
        $booking->delete();
    }
}
