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

class PetugasModuleTest extends TestCase
{
    protected User $petugas;
    protected User $penyewa;
    protected Lapangan $court;

    protected function setUp(): void
    {
        parent::setUp();

        // Cari atau buat petugas
        $this->petugas = User::where('role', User::ROLE_PETUGAS)->first() ?? User::factory()->create([
            'role' => User::ROLE_PETUGAS,
            'nama' => 'Petugas Test Garés',
            'username' => 'petugas_test_' . strtolower(Str::random(5)),
            'email' => 'petugas.test.' . Str::random(5) . '@example.com',
            'password' => bcrypt('password'),
            'gor_kode' => 'GOR-BLG',
        ]);

        if (empty($this->petugas->gor_kode)) {
            $this->petugas->gor_kode = 'GOR-BLG';
            $this->petugas->save();
        }

        $this->penyewa = User::where('role', User::ROLE_PENYEWA)->first() ?? User::factory()->create([
            'role' => User::ROLE_PENYEWA,
            'nama' => 'Penyewa Test Garés',
            'username' => 'penyewa_test_' . strtolower(Str::random(5)),
            'email' => 'penyewa.test.' . Str::random(5) . '@example.com',
            'password' => bcrypt('password'),
        ]);

        $this->court = Lapangan::where('gor_kode', $this->petugas->gor_kode)->first() ?? Lapangan::first();
        if (!$this->court) {
            $jenis = JenisLapangan::first() ?? JenisLapangan::create([
                'nama' => 'Badminton',
                'ikon' => 'ri-shuttlecock-line',
                'deskripsi' => 'Badminton test',
            ]);
            $this->court = Lapangan::create([
                'gor_kode' => $this->petugas->gor_kode ?: 'GOR-BLG',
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
                'lapangan_id' => $this->court->id,
                'jenis_hari' => 'weekday',
                'jenis_waktu' => 'siang',
                'harga' => 50000,
            ]);
        }

        // Pastikan gor_kode petugas selalu sinkron dengan court pengujian
        $this->petugas->gor_kode = $this->court->gor_kode;
        $this->petugas->save();
    }

    /**
     * 1. Hak akses modul petugas: guest dan penyewa ditolak, petugas diizinkan.
     */
    public function test_petugas_access_control(): void
    {
        // Guest diarahkan ke login
        $this->get(route('petugas.kalender'))->assertRedirect(route('login'));

        // Penyewa dilarang (redirect ke beranda atau 403)
        $responsePenyewa = $this->actingAs($this->penyewa)->get(route('petugas.kalender'));
        $this->assertTrue(in_array($responsePenyewa->status(), [302, 403]));

        // Petugas berhasil mengakses
        $this->actingAs($this->petugas)->get(route('petugas.kalender'))->assertStatus(200);
        $this->actingAs($this->petugas)->get(route('petugas.booking'))->assertStatus(200);
        $this->actingAs($this->petugas)->get(route('petugas.scan'))->assertStatus(200);
    }

    /**
     * 2. Halaman Kalender Petugas: render tampilan kalender & date strip mingguan.
     */
    public function test_kalender_page_renders_with_court_slots_and_week_strip(): void
    {
        $response = $this->actingAs($this->petugas)->get(route('petugas.kalender'));

        $response->assertStatus(200);
        $response->assertSee('Kalender Petugas');
        $response->assertSeeText('Klik slot Ready untuk booking offline, atau klik slot Booked untuk detail penyewa.');
        $response->assertSee('Semua Court');
        $response->assertSee('Sen');
        $response->assertSee('Min');
    }

    /**
     * 3. Endpoint JSON Kalender: memperbarui jadwal & date strip secara real-time.
     */
    public function test_kalender_slots_json_endpoint(): void
    {
        $today = Carbon::today()->toDateString();
        $response = $this->actingAs($this->petugas)->getJson(route('petugas.kalender.slots.json', [
            'tanggal' => $today,
        ]));

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'success',
            'gor_kode',
            'tanggal',
            'tanggal_formatted',
            'week_days',
            'courts' => [
                '*' => [
                    'id',
                    'nama_court',
                    'ready_count',
                    'is_penuh',
                    'slots' => [
                        '*' => [
                            'duration',
                            'jam_mulai',
                            'jam_selesai',
                            'time_str',
                            'is_booked',
                            'status_label',
                        ],
                    ],
                ],
            ],
        ]);
    }

    /**
     * 4. Booking Offline oleh Petugas: berhasil menyimpan & mencatat audit_log.
     */
    public function test_petugas_can_store_offline_booking_and_records_audit_log(): void
    {
        $targetDate = Carbon::now()->addDays(rand(15, 90))->toDateString();
        // Bersihkan data tanggal jika sudah ada dari run sebelumnya agar idempoten
        Booking::where('lapangan_id', $this->court->id)->where('tanggal', $targetDate)->delete();

        $uniqueEmail = 'offline.' . Str::random(6) . '@example.com';

        $response = $this->actingAs($this->petugas)->post(route('petugas.booking.offline'), [
            'lapangan_id' => $this->court->id,
            'tanggal' => $targetDate,
            'jam_mulai' => '09:00',
            'jam_selesai' => '10:00',
            'nama_pemesan' => 'Budi Offline',
            'email_pemesan' => $uniqueEmail,
            'no_hp_pemesan' => '081299887766',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        // Pastikan booking tersimpan di database
        $this->assertDatabaseHas('booking', [
            'lapangan_id' => $this->court->id,
            'email_pemesan' => $uniqueEmail,
            'tipe_booking' => Booking::TIPE_OFFLINE,
            'status_bayar' => Booking::STATUS_BAYAR_LUNAS,
            'status_booking' => Booking::STATUS_TERKONFIRMASI,
        ]);

        // Pastikan tercatat di audit_log
        $this->assertDatabaseHas('audit_log', [
            'user_id' => $this->petugas->id,
            'aksi' => 'BOOKING_OFFLINE',
        ]);

        // Uji pencegahan bentrok jadwal (double booking offline di slot yang sama)
        $responseCollide = $this->actingAs($this->petugas)->post(route('petugas.booking.offline'), [
            'lapangan_id' => $this->court->id,
            'tanggal' => $targetDate,
            'jam_mulai' => '09:00',
            'jam_selesai' => '10:00',
            'nama_pemesan' => 'Penyewa Lain',
            'email_pemesan' => 'lain@example.com',
        ]);

        $responseCollide->assertSessionHas('error');
    }

    /**
     * 5. Halaman Daftar Booking: pencarian, filter status, dan aksi cepat.
     */
    public function test_daftar_booking_filtering_and_quick_actions(): void
    {
        // Buat booking dummy untuk testing aksi
        $booking = Booking::create([
            'kode_booking' => 'GRS-TEST-' . strtoupper(Str::random(5)),
            'kode_e_ticket' => 'ETK-TEST-' . strtoupper(Str::random(5)),
            'user_id' => $this->penyewa->id,
            'lapangan_id' => $this->court->id,
            'tipe_booking' => Booking::TIPE_ONLINE,
            'nama_pemesan' => 'Ahmad Test Action',
            'email_pemesan' => 'ahmad.action@example.com',
            'no_hp_pemesan' => '081234567890',
            'tanggal' => Carbon::now()->addDays(2)->toDateString(),
            'jam_mulai' => '14:00:00',
            'jam_selesai' => '15:00:00',
            'total_harga' => 85000,
            'status_bayar' => Booking::STATUS_BAYAR_BELUM,
            'status_booking' => Booking::STATUS_MENUNGGU,
        ]);

        // 1. Tampilan daftar booking
        $response = $this->actingAs($this->petugas)->get(route('petugas.booking'));
        $response->assertStatus(200);
        $response->assertSee('Daftar Booking');
        $response->assertSee('Semua Status');
        $response->assertSee('Pending');
        $response->assertSee('Terkonfirmasi');
        $response->assertSee('Reject');
        $response->assertSee('Selesai');

        // 2. Filter Status Pending
        $responsePending = $this->actingAs($this->petugas)->get(route('petugas.booking', ['status' => 'pending']));
        $responsePending->assertStatus(200);

        // 3. Konfirmasi Booking oleh Petugas
        $resKonfirmasi = $this->actingAs($this->petugas)->post(route('petugas.booking.konfirmasi', $booking));
        $resKonfirmasi->assertRedirect();
        $booking->refresh();
        $this->assertEquals(Booking::STATUS_TERKONFIRMASI, $booking->status_booking);
        $this->assertEquals(Booking::STATUS_BAYAR_LUNAS, $booking->status_bayar);
        $this->assertDatabaseHas('audit_log', ['aksi' => 'KONFIRMASI_BOOKING']);

        // 4. Tandai Selesai oleh Petugas
        $resSelesai = $this->actingAs($this->petugas)->post(route('petugas.booking.selesai', $booking));
        $resSelesai->assertRedirect();
        $booking->refresh();
        $this->assertEquals(Booking::STATUS_SELESAI, $booking->status_booking);
        $this->assertDatabaseHas('audit_log', ['aksi' => 'SELESAIKAN_BOOKING']);

        // 5. Pembatalan Booking oleh Petugas
        $resBatal = $this->actingAs($this->petugas)->post(route('petugas.booking.batalkan', $booking), [
            'alasan' => 'Dibatalkan karena renovasi venue mendadak.',
        ]);
        $resBatal->assertRedirect();
        $booking->refresh();
        $this->assertEquals(Booking::STATUS_DIBATALKAN, $booking->status_booking);
        $this->assertDatabaseHas('audit_log', ['aksi' => 'BATALKAN_BOOKING']);
    }

    /**
     * 6. Halaman Scan E-Ticket & Validasi Tiket (QR/Barcode/Manual).
     */
    public function test_scan_and_verifikasi_ticket_flow(): void
    {
        $uniqueTicketCode = 'ETK-VERIF-' . strtoupper(Str::random(6));

        $booking = Booking::create([
            'kode_booking' => 'GRS-VERIF-' . strtoupper(Str::random(5)),
            'kode_e_ticket' => $uniqueTicketCode,
            'user_id' => $this->penyewa->id,
            'lapangan_id' => $this->court->id,
            'tipe_booking' => Booking::TIPE_ONLINE,
            'nama_pemesan' => 'Raka Verifikasi',
            'email_pemesan' => 'raka.verif@example.com',
            'no_hp_pemesan' => '081234567890',
            'tanggal' => Carbon::today()->toDateString(),
            'jam_mulai' => '10:00:00',
            'jam_selesai' => '11:00:00',
            'total_harga' => 90000,
            'status_bayar' => Booking::STATUS_BAYAR_LUNAS,
            'status_booking' => Booking::STATUS_TERKONFIRMASI,
        ]);

        // Akses halaman scan
        $responseScan = $this->actingAs($this->petugas)->get(route('petugas.scan'));
        $responseScan->assertStatus(200);
        $responseScan->assertSee('Scan E-Ticket');
        $responseScan->assertSee('Aktifkan Kamera');
        $responseScan->assertSee('Ganti Kamera');
        $responseScan->assertSee('Input Kode Manual');
        $responseScan->assertSee('Hasil Verifikasi');

        // Verifikasi Sukses
        $responseVerif = $this->actingAs($this->petugas)->postJson(route('petugas.scan.verifikasi'), [
            'kode' => $uniqueTicketCode,
        ]);

        $responseVerif->assertStatus(200);
        $responseVerif->assertJson([
            'success' => true,
            'status' => 'valid',
            'badge_text' => 'Terkonfirmasi · Sudah Check-in',
            'penyewa' => 'Raka Verifikasi',
        ]);

        $booking->refresh();
        $this->assertNotNull($booking->scanned_at);
        $this->assertDatabaseHas('audit_log', ['aksi' => 'SCAN_E_TICKET']);

        // Verifikasi Tiket yang Sudah Pernah Di-Scan
        $responseDuplicate = $this->actingAs($this->petugas)->postJson(route('petugas.scan.verifikasi'), [
            'kode' => $uniqueTicketCode,
        ]);
        $responseDuplicate->assertStatus(200);
        $responseDuplicate->assertJson([
            'success' => false,
            'status' => 'sudah_digunakan',
            'badge_text' => 'Sudah Check-in',
        ]);

        // Verifikasi Kode Tiket Tidak Ditemukan
        $responseNotFound = $this->actingAs($this->petugas)->postJson(route('petugas.scan.verifikasi'), [
            'kode' => 'KODE-PALSU-999',
        ]);
        $responseNotFound->assertStatus(404);
        $responseNotFound->assertJson([
            'success' => false,
            'status' => 'tidak_ditemukan',
        ]);
    }
}
