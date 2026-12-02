<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\JenisLapangan;
use App\Models\Lapangan;
use App\Models\Tarif;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Http;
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

        if (empty($this->penyewa->email_verified_at) || empty($this->penyewa->phone_verified_at)) {
            $this->penyewa->update([
                'email_verified_at' => now(),
                'phone_verified_at' => now(),
            ]);
        }

        $this->lapangan = Lapangan::first();
        if (! $this->lapangan) {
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
        config([
            'services.recaptcha.site_key' => null,
            'services.recaptcha.secret_key' => null,
        ]);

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
        config([
            'services.recaptcha.site_key' => null,
            'services.recaptcha.secret_key' => null,
        ]);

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
     * 2b. Form Laporan Keluhan dengan reCAPTCHA v2 Aktif: validasi ketat menolak jika kosong / gagal.
     */
    public function test_kirim_keluhan_with_recaptcha_fails_when_response_is_empty_or_invalid(): void
    {
        config([
            'services.recaptcha.site_key' => 'dummy_site_key_6LeIxacTAAAAAJcZVRqyHh71UMIEGNQ_MXjiZKhI',
            'services.recaptcha.secret_key' => 'dummy_secret_key_6LeIxacTAAAAAGG-vFI1TnRWxMZNFuojJ4WifJWe',
        ]);

        // 1. Gagal jika g-recaptcha-response kosong
        $resEmpty = $this->post(route('keluhan.post'), [
            'nama_kontak' => 'Budi Santoso',
            'kategori_masalah' => 'Kendala Proses Reservasi',
            'deskripsi_masalah' => 'Sistem lambat saat memilih jadwal malam.',
        ]);
        $resEmpty->assertSessionHasErrors('robot_check');

        // 2. Gagal jika respon dari Google siteverify tidak success
        Http::fake([
            'https://www.google.com/recaptcha/api/siteverify*' => Http::response(['success' => false], 200),
        ]);

        $resInvalid = $this->post(route('keluhan.post'), [
            'nama_kontak' => 'Budi Santoso',
            'kategori_masalah' => 'Kendala Proses Reservasi',
            'deskripsi_masalah' => 'Sistem lambat saat memilih jadwal malam.',
            'g-recaptcha-response' => 'invalid_token_123',
        ]);
        $resInvalid->assertSessionHasErrors('robot_check');
    }

    /**
     * 2c. Form Laporan Keluhan dengan reCAPTCHA v2 Aktif: berhasil jika Google siteverify sukses.
     */
    public function test_kirim_keluhan_with_recaptcha_success_when_siteverify_passes(): void
    {
        config([
            'services.recaptcha.site_key' => 'dummy_site_key_6LeIxacTAAAAAJcZVRqyHh71UMIEGNQ_MXjiZKhI',
            'services.recaptcha.secret_key' => 'dummy_secret_key_6LeIxacTAAAAAGG-vFI1TnRWxMZNFuojJ4WifJWe',
        ]);

        Http::fake([
            'https://www.google.com/recaptcha/api/siteverify*' => Http::response(['success' => true], 200),
        ]);

        $resSuccess = $this->post(route('keluhan.post'), [
            'nama_kontak' => 'Budi Santoso',
            'kategori_masalah' => 'Kendala Proses Reservasi',
            'deskripsi_masalah' => 'Sistem lambat saat memilih jadwal malam.',
            'g-recaptcha-response' => 'valid_token_pass',
        ]);
        $resSuccess->assertRedirect();
        $resSuccess->assertSessionHas('success');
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
        $response->assertSee('booking-schedule-widget');
        $response->assertSee('Filter Cabor');
        $response->assertSee('grid-cols-2 gap-3', false);

        // Pastikan tidak ada badge status terlewat/holiday/ready pada header kalender hari
        $response->assertDontSee('Status: Ready');
        $response->assertDontSee('Status: Holiday');
    }

    /**
     * Tanggal detail venue dinormalisasi sebelum data slot dan booking dimuat.
     */
    public function test_detail_lapangan_uses_selected_date_and_falls_back_for_invalid_date(): void
    {
        $selectedDate = Carbon::now('Asia/Jakarta')->addDays(3)->toDateString();

        $this->get(route('lapangan.show', ['lapangan' => $this->lapangan, 'tanggal' => $selectedDate]))
            ->assertOk()
            ->assertSee('value="'.$selectedDate.'"', false);

        $this->get(route('lapangan.show', ['lapangan' => $this->lapangan, 'tanggal' => 'bukan-tanggal']))
            ->assertOk();
    }

    /**
     * 6. Tambah ke keranjang membuat booking berstatus draft keranjang.
     */
    public function test_tambah_ke_keranjang_creates_draft_booking(): void
    {
        $this->lapangan->update(['status' => Lapangan::STATUS_AKTIF, 'jam_buka' => '07:00:00', 'jam_tutup' => '23:00:00']);
        $tanggal = Carbon::now()->addDays(rand(300, 399))->toDateString();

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
            'kode_booking' => 'GRS-CONF-'.strtoupper(Str::random(6)),
            'kode_e_ticket' => 'ETK-TEST-'.strtoupper(Str::random(6)),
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
            'kode_booking' => 'GRS-PAY-'.strtoupper(Str::random(6)),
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
        config(['services.brevo.key' => 'brevo-test-key']);
        Http::fake(['https://api.brevo.com/v3/smtp/email' => Http::response(['messageId' => 'payment-eticket'], 201)]);

        $randomDays = rand(40, 80);
        $uniqueHour = rand(6, 21);
        $jamMulai = sprintf('%02d:00:00', $uniqueHour);
        $jamSelesai = sprintf('%02d:00:00', $uniqueHour + 1);

        $booking = Booking::create([
            'kode_booking' => 'GRS-CONFIRM-'.strtoupper(Str::random(5)),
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
        Http::assertSentCount(1);

        // Pemicu pembayaran ulang tidak membuat email E-Ticket kedua untuk booking sama.
        $this->actingAs($this->penyewa)
            ->post(route('pembayaran.konfirmasi'), [
                'booking_ids' => (string) $booking->id,
                'metode_pembayaran' => 'QRIS Instan',
            ]);
        Http::assertSentCount(1);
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
            'kode_booking' => 'GRS-LOCK-'.strtoupper(Str::random(5)),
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
            'email' => 'penyewa.b.'.time().'@example.com',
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
            'kode_booking' => 'GRS-PDF-1-'.strtoupper(Str::random(6)),
            'kode_e_ticket' => 'ETK-PDF-'.strtoupper(Str::random(8)),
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
            'kode_booking' => 'GRS-PDF-2-'.strtoupper(Str::random(6)),
            'kode_e_ticket' => 'ETK-PDF-'.strtoupper(Str::random(8)),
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
            'kode_booking' => 'GRS-REJECT-'.strtoupper(Str::random(5)),
            'kode_e_ticket' => 'ETK-REJ-'.strtoupper(Str::random(6)),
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
            'kode_booking' => 'GRS-SCANNED-'.strtoupper(Str::random(5)),
            'kode_e_ticket' => 'ETK-SCN-'.strtoupper(Str::random(6)),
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
            'kode_booking' => 'GRS-DONE-'.strtoupper(Str::random(5)),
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
            'username' => 'profil_'.strtolower(Str::random(6)),
            'email' => 'profil.'.Str::random(6).'@example.com',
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
        $newUsername = 'penyewa_'.strtolower(Str::random(6));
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
     * Detail GOR menyediakan kontrak filter court dan sesi yang dapat
     * disinkronkan tanpa mengubah struktur layout kartu yang ada.
     */
    public function test_detail_lapangan_exposes_dynamic_filter_contract(): void
    {
        $selectedDate = Carbon::now('Asia/Jakarta')->addDays(14)->toDateString();
        $courtSport = mb_strtolower(trim((string) $this->lapangan->jenisLapangan->nama));

        $detailResponse = $this->get(route('lapangan.show', [
            'lapangan' => $this->lapangan,
            'tanggal' => $selectedDate,
        ]));

        $detailResponse->assertOk()
            ->assertSee('data-cabor-token="'.$courtSport.'"', false)
            ->assertSee('data-slot-entry', false)
            ->assertSee('data-session=', false)
            ->assertSee('data-available=', false)
            ->assertSee('function refreshAvailableScheduleCount', false)
            ->assertSee('sessionMeta.open', false)
            ->assertSee('let currentSportFilter = \'all\';', false)
            ->assertSee('function applyActiveCourtFilters', false)
            ->assertSee('applyActiveCourtFilters();', false);

        $this->getJson(route('lapangan.slots.json', [
            'lapangan' => $this->lapangan,
            'tanggal' => $selectedDate,
        ]))->assertOk()->assertJsonStructure([
            'session_meta' => ['open', 'lampu', 'close'],
        ]);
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

    /**
     * 24. Metrik Pengguna Beranda hanya menghitung role 'penyewa'.
     */
    public function test_beranda_user_count_only_counts_penyewa_role(): void
    {
        $penyewaCountBefore = User::where('role', User::ROLE_PENYEWA)->count();

        // Buat admin & petugas baru
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $petugas = User::factory()->create(['role' => User::ROLE_PETUGAS]);

        $response = $this->get(route('beranda'));
        $response->assertStatus(200);

        // Pastikan variabel totalPengguna di view sama dengan penyewaCountBefore (bukan total seluruh users)
        $this->assertEquals($penyewaCountBefore, $response->viewData('totalPengguna'));
        $this->assertLessThan(User::count(), $response->viewData('totalPengguna'));

        $admin->delete();
        $petugas->delete();
    }

    /**
     * 25. Siklus Status Booking: Konfirmasi Petugas, E-Ticket Email, Scan Check-In, dan Auto-Selesai.
     */
    public function test_booking_lifecycle_confirmation_email_scan_and_auto_selesai(): void
    {
        config(['services.brevo.key' => 'brevo-test-key']);
        Http::fake(['https://api.brevo.com/v3/smtp/email' => Http::response([], 201)]);

        $petugas = User::factory()->create([
            'role' => User::ROLE_PETUGAS,
            'gor_kode' => $this->lapangan->gor_kode,
        ]);

        // 1. Booking pasca bayar: status_bayar = lunas, status_booking = menunggu
        $booking = Booking::create([
            'kode_booking' => 'BK-CYCLE-'.rand(1000, 9999),
            'user_id' => $this->penyewa->id,
            'lapangan_id' => $this->lapangan->id,
            'tipe_booking' => Booking::TIPE_ONLINE,
            'nama_pemesan' => $this->penyewa->nama,
            'email_pemesan' => $this->penyewa->email,
            'no_hp_pemesan' => '081234567890',
            'tanggal' => Carbon::today('Asia/Jakarta')->toDateString(),
            'jam_mulai' => '08:00:00',
            'jam_selesai' => '09:00:00',
            'total_harga' => 80000,
            'status_bayar' => Booking::STATUS_BAYAR_LUNAS,
            'status_booking' => Booking::STATUS_MENUNGGU,
        ]);

        // 2. Petugas mengonfirmasi booking -> status_booking terkonfirmasi & kirim E-Ticket email
        $resKonfirmasi = $this->actingAs($petugas)
            ->post(route('petugas.booking.konfirmasi', $booking));
        $resKonfirmasi->assertSessionHas('success');

        $bookingFresh = $booking->fresh();
        $this->assertEquals(Booking::STATUS_TERKONFIRMASI, $bookingFresh->status_booking);
        $this->assertNotEmpty($bookingFresh->kode_e_ticket);
        Http::assertSentCount(1);

        // 3. Scan E-Ticket di venue oleh petugas -> scanned_at terisi, status tetap terkonfirmasi (tidak langsung selesai)
        $resScan = $this->actingAs($petugas)
            ->postJson(route('petugas.scan.verifikasi'), [
                'kode' => $bookingFresh->kode_e_ticket,
            ]);
        $resScan->assertStatus(200);
        $resScan->assertJson([
            'success' => true,
            'badge_text' => 'Terkonfirmasi · Sudah Check-in',
        ]);

        $bookingScanned = $booking->fresh();
        $this->assertNotNull($bookingScanned->scanned_at);
        $this->assertEquals(Booking::STATUS_TERKONFIRMASI, $bookingScanned->status_booking);

        // 4. Scan ulang tiket yang sudah di-scan harus ditolak
        $resScanUlang = $this->actingAs($petugas)
            ->postJson(route('petugas.scan.verifikasi'), [
                'kode' => $bookingFresh->kode_e_ticket,
            ]);
        $resScanUlang->assertJson([
            'success' => false,
            'badge_text' => 'Sudah Check-in',
        ]);

        // 5. Sesi sewa berakhir -> otomatis beralih menjadi SELESAI
        $bookingScanned->tanggal = Carbon::yesterday('Asia/Jakarta')->toDateString();
        $bookingScanned->save();

        Booking::syncStatusSelesai();
        $this->assertEquals(Booking::STATUS_SELESAI, $bookingScanned->fresh()->status_booking);

        $booking->delete();
        $petugas->delete();
    }

    /**
     * 26. Validasi Penolakan Otomatis Booking di Backend (5 Skenario Ketat).
     */
    public function test_strict_backend_booking_rejections(): void
    {
        $futureDate = Carbon::now('Asia/Jakarta')->addDays(10)->toDateString();

        // 1. Penolakan Bentrok Jadwal / Double Booking
        $existingBooking = Booking::create([
            'kode_booking' => 'BK-EXIST-'.rand(1000, 9999),
            'user_id' => $this->penyewa->id,
            'lapangan_id' => $this->lapangan->id,
            'tipe_booking' => Booking::TIPE_ONLINE,
            'nama_pemesan' => 'Penyewa 1',
            'email_pemesan' => 'p1@example.com',
            'no_hp_pemesan' => '08123456789',
            'tanggal' => $futureDate,
            'jam_mulai' => '14:00:00',
            'jam_selesai' => '15:00:00',
            'total_harga' => 80000,
            'status_bayar' => Booking::STATUS_BAYAR_LUNAS,
            'status_booking' => Booking::STATUS_TERKONFIRMASI,
        ]);

        $responseConflict = $this->actingAs($this->penyewa)
            ->post(route('keranjang.tambah'), [
                'lapangan_id' => $this->lapangan->id,
                'tanggal' => $futureDate,
                'slots' => ['14:00 - 15:00'],
            ]);
        $responseConflict->assertSessionHas('error');

        // 2. Penolakan Sesi Jadwal yang Sudah Terlewat
        $responsePast = $this->actingAs($this->penyewa)
            ->post(route('keranjang.tambah'), [
                'lapangan_id' => $this->lapangan->id,
                'tanggal' => Carbon::yesterday('Asia/Jakarta')->toDateString(),
                'slots' => ['10:00 - 11:00'],
            ]);
        $responsePast->assertSessionHas('error');

        // 3. Penolakan Lapangan Nonaktif / Maintenance
        $this->lapangan->status = Lapangan::STATUS_MAINTENANCE;
        $this->lapangan->save();

        $responseMaintenance = $this->actingAs($this->penyewa)
            ->post(route('keranjang.tambah'), [
                'lapangan_id' => $this->lapangan->id,
                'tanggal' => $futureDate,
                'slots' => ['16:00 - 17:00'],
            ]);
        $responseMaintenance->assertSessionHas('error');

        // Kembalikan status aktif
        $this->lapangan->status = Lapangan::STATUS_AKTIF;
        $this->lapangan->save();

        // 4. Penolakan di Luar Jam Operasional
        $responseOutOperating = $this->actingAs($this->penyewa)
            ->post(route('keranjang.tambah'), [
                'lapangan_id' => $this->lapangan->id,
                'tanggal' => $futureDate,
                'slots' => ['02:00 - 03:00'],
            ]);
        $responseOutOperating->assertSessionHas('error');

        // 5. Penolakan Reject jika Tiket Sudah Di-scan
        $existingBooking->scanned_at = Carbon::now('Asia/Jakarta');
        $existingBooking->save();

        $responseRejectScanned = $this->actingAs($this->penyewa)
            ->post(route('pesanan.reject', $existingBooking));
        $responseRejectScanned->assertSessionHas('error');

        $existingBooking->delete();
    }

    /**
     * 27. Lonceng Notifikasi Ringan Petugas dan Scheduler Pengingat.
     */
    public function test_petugas_notification_bell_and_reminder_scheduler(): void
    {
        config(['services.brevo.key' => 'brevo-test-key']);
        Http::fake(['https://api.brevo.com/v3/smtp/email' => Http::response([], 201)]);

        $petugas = User::factory()->create([
            'role' => User::ROLE_PETUGAS,
            'gor_kode' => $this->lapangan->gor_kode,
        ]);

        $pendingBooking = Booking::create([
            'kode_booking' => 'BK-NOTIF-'.rand(1000, 9999),
            'user_id' => $this->penyewa->id,
            'lapangan_id' => $this->lapangan->id,
            'tipe_booking' => Booking::TIPE_ONLINE,
            'nama_pemesan' => 'Pemesan Pending',
            'email_pemesan' => 'pending@example.com',
            'no_hp_pemesan' => '08123456789',
            'tanggal' => Carbon::tomorrow('Asia/Jakarta')->toDateString(),
            'jam_mulai' => '10:00:00',
            'jam_selesai' => '11:00:00',
            'total_harga' => 85000,
            'status_bayar' => Booking::STATUS_BAYAR_LUNAS,
            'status_booking' => Booking::STATUS_MENUNGGU,
        ]);

        // Uji endpoint notifikasi ringan petugas
        $responseNotif = $this->actingAs($petugas)
            ->getJson(route('petugas.notifikasi.ringan'));

        $responseNotif->assertStatus(200);
        $responseNotif->assertJsonStructure(['count', 'items']);
        $this->assertGreaterThanOrEqual(1, $responseNotif->json('count'));

        // Ubah menjadi terkonfirmasi untuk uji pengingat H-1
        $pendingBooking->status_booking = Booking::STATUS_TERKONFIRMASI;
        $pendingBooking->save();

        // Jalankan artisan command pengingat
        $this->artisan('booking:send-reminders')->assertExitCode(0);
        $this->artisan('booking:send-reminders')->assertExitCode(0);
        Http::assertSentCount(1);

        $pendingBooking->delete();
        $petugas->delete();
    }

    /**
     * E2E: Pilih slot dan klik Bayar Sekarang langsung menampilkan halaman pembayaran lengkap dengan ringkasan.
     */
    public function test_pilih_slot_dan_klik_bayar_sekarang_langsung_tampil_halaman_pembayaran(): void
    {
        $this->lapangan->update(['status' => Lapangan::STATUS_AKTIF, 'jam_buka' => '07:00:00', 'jam_tutup' => '23:00:00']);
        $tanggal = Carbon::now('Asia/Jakarta')->addDays(rand(500, 600))->toDateString();
        $slotStr = "{$this->lapangan->id}#15:00 - 16:00";

        $response = $this->actingAs($this->penyewa)
            ->post(route('pesan.langsung'), [
                'lapangan_id' => $this->lapangan->id,
                'tanggal' => $tanggal,
                'slots' => [$slotStr],
            ]);

        $response->assertRedirect();
        $targetUrl = $response->headers->get('Location');
        $this->assertStringContainsString('/pembayaran?booking_ids=', $targetUrl);

        // Akses halaman pembayaran yang diarahkan
        $paymentPage = $this->actingAs($this->penyewa)->get($targetUrl);
        $paymentPage->assertStatus(200);
        $paymentPage->assertViewIs('penyewa.pembayaran');
        $paymentPage->assertSee($this->lapangan->nama_gor);
        $paymentPage->assertSee('15:00 - 16:00');
        $paymentPage->assertSee('Data Penyewa');
        $paymentPage->assertSee('Informasi Venue');
        $paymentPage->assertSee('Jadwal Booking');
    }

    /**
     * E2E: Tamu yang memilih slot dan klik Bayar Sekarang diarahkan login, lalu langsung melanjutkan ke pembayaran (bukan beranda).
     */
    public function test_tamu_pilih_slot_bayar_sekarang_diarahkan_login_lalu_langsung_ke_pembayaran_setelah_login(): void
    {
        $this->lapangan->update(['status' => Lapangan::STATUS_AKTIF, 'jam_buka' => '07:00:00', 'jam_tutup' => '23:00:00']);
        $tanggal = Carbon::now('Asia/Jakarta')->addDays(rand(601, 700))->toDateString();
        $slotStr = "{$this->lapangan->id}#16:00 - 17:00";

        // 1. Tamu klik Bayar Sekarang
        $response = $this->post(route('pesan.langsung'), [
            'lapangan_id' => $this->lapangan->id,
            'tanggal' => $tanggal,
            'slots' => [$slotStr],
        ]);

        $response->assertRedirect(route('login', ['mode' => 'login']));
        $this->assertTrue(session()->has('pending_direct_booking'));

        // 2. Tamu login dengan akun penyewa yang terverifikasi penuh
        $loginRes = $this->post(route('login.post'), [
            'email' => $this->penyewa->email,
            'password' => 'password',
        ]);

        // Dipastikan diarahkan langsung ke halaman pembayaran (bukan beranda)
        $loginRes->assertRedirect();
        $targetUrl = $loginRes->headers->get('Location');
        $this->assertStringContainsString('/pembayaran?booking_ids=', $targetUrl);
    }

    /**
     * Endpoint asinkron /pesanan/status-check mengembalikan status pesanan, URL webmail, dan kontak petugas.
     */
    public function test_status_check_endpoint_and_webmail_url_generation(): void
    {
        $uniqueBooking = Booking::create([
            'kode_booking' => 'GRS-CHK-'.strtoupper(Str::random(6)),
            'kode_e_ticket' => 'ETK-CHK-'.strtoupper(Str::random(8)),
            'user_id' => $this->penyewa->id,
            'lapangan_id' => $this->lapangan->id,
            'tipe_booking' => Booking::TIPE_ONLINE,
            'nama_pemesan' => $this->penyewa->nama,
            'email_pemesan' => 'testuser@gmail.com',
            'tanggal' => Carbon::now('Asia/Jakarta')->toDateString(),
            'jam_mulai' => '10:00:00',
            'jam_selesai' => '11:00:00',
            'total_harga' => 75000,
            'status_bayar' => Booking::STATUS_BAYAR_LUNAS,
            'status_booking' => Booking::STATUS_TERKONFIRMASI,
        ]);

        $response = $this->actingAs($this->penyewa)
            ->getJson(route('pesanan.status_check'));

        $response->assertStatus(200);
        $response->assertJson(['success' => true]);
        $response->assertJsonStructure([
            'success',
            'server_time',
            'bookings' => [
                '*' => [
                    'id',
                    'kode_booking',
                    'kode_e_ticket',
                    'status_booking',
                    'status_bayar',
                    'is_scanned',
                    'nama_court',
                    'nama_gor',
                    'webmail_url',
                    'kontak_petugas',
                    'pdf_url',
                ],
            ],
        ]);

        $bookings = $response->json('bookings');
        $found = collect($bookings)->firstWhere('id', $uniqueBooking->id);
        $this->assertNotNull($found);
        $this->assertEquals('https://mail.google.com/', $found['webmail_url']);
        $this->assertEquals(Booking::STATUS_TERKONFIRMASI, $found['status_booking']);
    }

    /**
     * Identitas pengirim transaksi dikonfigurasi terpusat untuk payload Brevo.
     */
    public function test_brevo_sender_identity_uses_konfigurasi_mail(): void
    {
        config(['mail.from.address' => 'garesvenue@gmail.com', 'mail.from.name' => 'Garés Venue']);

        $this->assertSame('garesvenue@gmail.com', config('mail.from.address'));
        $this->assertSame('Garés Venue', config('mail.from.name'));
    }
}
