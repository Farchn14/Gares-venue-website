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

class AdminModuleTest extends TestCase
{
    protected User $admin;
    protected User $petugas;
    protected User $penyewa;
    protected JenisLapangan $jenis;

    protected function setUp(): void
    {
        parent::setUp();

        // Admin User
        $this->admin = User::where('role', User::ROLE_ADMIN)->first() ?? User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'nama' => 'Admin Garés Test',
            'username' => 'admin_test_' . strtolower(Str::random(5)),
            'email' => 'admin.test.' . Str::random(5) . '@example.com',
            'password' => bcrypt('password'),
        ]);

        // Petugas User
        $this->petugas = User::where('role', User::ROLE_PETUGAS)->first() ?? User::factory()->create([
            'role' => User::ROLE_PETUGAS,
            'nama' => 'Petugas Test',
            'username' => 'petugas_test_' . strtolower(Str::random(5)),
            'email' => 'petugas.test.' . Str::random(5) . '@example.com',
            'password' => bcrypt('password'),
            'gor_kode' => 'GOR-TEST',
        ]);

        // Penyewa User
        $this->penyewa = User::where('role', User::ROLE_PENYEWA)->first() ?? User::factory()->create([
            'role' => User::ROLE_PENYEWA,
            'nama' => 'Penyewa Test',
            'username' => 'penyewa_test_' . strtolower(Str::random(5)),
            'email' => 'penyewa.test.' . Str::random(5) . '@example.com',
            'password' => bcrypt('password'),
        ]);

        // Jenis Lapangan
        $this->jenis = JenisLapangan::first() ?? JenisLapangan::create([
            'nama' => 'Badminton',
            'deskripsi' => 'Lapangan Bulu Tangkis Standar BWF',
        ]);
    }

    /**
     * Uji proteksi rute admin dari tamu, penyewa, dan petugas.
     */
    public function test_admin_route_protection(): void
    {
        // 1. Tamu (Guest) diarahkan ke login
        $this->get(route('admin.lapangan'))->assertRedirect(route('login'));
        $this->get(route('admin.pengguna'))->assertRedirect(route('login'));
        $this->get(route('admin.rekap'))->assertRedirect(route('login'));
        $this->get(route('admin.audit'))->assertRedirect(route('login'));

        // 2. Penyewa diarahkan ke beranda
        $this->actingAs($this->penyewa)->get(route('admin.lapangan'))->assertRedirect(route('beranda'));
        $this->actingAs($this->penyewa)->get(route('admin.pengguna'))->assertRedirect(route('beranda'));

        // 3. Petugas diarahkan ke petugas.dashboard
        $this->actingAs($this->petugas)->get(route('admin.lapangan'))->assertRedirect(route('petugas.dashboard'));
        $this->actingAs($this->petugas)->get(route('admin.rekap'))->assertRedirect(route('petugas.dashboard'));

        // 4. Admin memiliki akses penuh (HTTP 200)
        $this->actingAs($this->admin)->get(route('admin.lapangan'))->assertOk();
        $this->actingAs($this->admin)->get(route('admin.pengguna'))->assertOk();
        $this->actingAs($this->admin)->get(route('admin.rekap'))->assertOk();
        $this->actingAs($this->admin)->get(route('admin.audit'))->assertOk();
    }

    /**
     * Uji admin dapat melihat katalog lapangan dan form tambah lapangan.
     */
    public function test_admin_can_view_lapangan_and_form(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.lapangan'));
        $response->assertOk();
        $response->assertSee('Lapangan & Tarif');
        $response->assertSee('Tambah Lapangan');

        $formResponse = $this->actingAs($this->admin)->get(route('admin.lapangan.create'));
        $formResponse->assertOk();
        $formResponse->assertSee('Tambah Lapangan');
        $formResponse->assertSee('Informasi Utama GOR');
        $formResponse->assertSee('Pengaturan Sesi');
        $formResponse->assertSee('Detail Per Court');
    }

    /**
     * Uji admin dapat menambahkan GOR baru beserta multi-court dan tarif.
     */
    public function test_admin_can_store_venue_with_multiple_courts_and_tariffs(): void
    {
        $uniqueGorName = 'GOR Senayan Indah ' . strtoupper(Str::random(5));
        $payload = [
            'nama_gor' => $uniqueGorName,
            'status' => 'aktif',
            'jenis_lapangan_id' => $this->jenis->id,
            'kota' => 'Jakarta Pusat',
            'alamat' => 'Jl. Asia Afrika No. 10',
            'link_maps' => 'https://maps.google.com/?q=test',
            'deskripsi' => 'GOR olahraga berstandar internasional',
            'aturan_venue' => 'Wajib sepatu olahraga',
            'catatan' => 'Dilarang merokok di area lapangan',
            'jam_buka' => '07:00',
            'jam_tutup' => '23:00',
            'jam_mulai_lampu' => '18:00',
            'durasi_menit' => 60,
            'tarif_weekday_siang' => 50000,
            'tarif_weekday_malam' => 75000,
            'tarif_weekend_siang' => 85000,
            'tarif_weekend_malam' => 110000,
            'fasilitas' => ['Toilet Bersih', 'Ruang Ganti', 'WiFi'],
            'courts' => [
                [
                    'nama_court' => 'Court 1 (Red)',
                    'jenis_lapangan_id' => $this->jenis->id,
                    'tipe_area' => 'Indoor',
                    'jenis_lantai' => 'karpet',
                    'luas_court' => '13.4 x 6.1 m',
                    'status' => 'aktif',
                    'tarif_weekday_siang' => 50000,
                    'tarif_weekday_malam' => 75000,
                    'tarif_weekend_siang' => 85000,
                    'tarif_weekend_malam' => 110000,
                ],
                [
                    'nama_court' => 'Court 2 (Blue)',
                    'jenis_lapangan_id' => $this->jenis->id,
                    'tipe_area' => 'Indoor',
                    'jenis_lantai' => 'vinyl',
                    'luas_court' => '13.4 x 6.1 m',
                    'status' => 'aktif',
                    'tarif_weekday_siang' => 55000,
                    'tarif_weekday_malam' => 80000,
                    'tarif_weekend_siang' => 90000,
                    'tarif_weekend_malam' => 115000,
                ],
            ],
        ];

        $response = $this->actingAs($this->admin)->post(route('admin.lapangan.store'), $payload);
        $response->assertRedirect(route('admin.lapangan'));
        $response->assertSessionHas('success');

        // Pastikan court tersimpan di tabel lapangan
        $courts = Lapangan::where('nama_gor', $uniqueGorName)->get();
        $this->assertCount(2, $courts);

        $firstCourt = $courts->first();
        $this->assertEquals('Dilarang merokok di area lapangan', $firstCourt->catatan);
        $this->assertNotEmpty($firstCourt->gor_kode);

        // Pastikan tarif tersimpan di tabel tarif
        $tarifs = Tarif::where('lapangan_id', $firstCourt->id)->get();
        $this->assertCount(4, $tarifs);

        // Pastikan audit log tercatat
        $this->assertDatabaseHas('audit_log', [
            'user_id' => $this->admin->id,
            'role' => 'admin',
            'aksi' => 'TAMBAH_LAPANGAN',
        ]);
    }

    /**
     * Uji admin dapat mengedit venue dan court.
     */
    public function test_admin_can_edit_and_update_venue(): void
    {
        // Buat data court awal
        $gorKode = 'GOR-EDIT-' . strtoupper(Str::random(4));
        $court = Lapangan::create([
            'jenis_lapangan_id' => $this->jenis->id,
            'gor_kode' => $gorKode,
            'nama_gor' => 'GOR Bulungan Lama',
            'nama_court' => 'Court A Lama',
            'kota' => 'Jakarta Selatan',
            'alamat' => 'Jl. Bulungan',
            'tipe_area' => 'Indoor',
            'jenis_lantai' => 'kayu',
            'jam_buka' => '07:00:00',
            'jam_tutup' => '22:00:00',
            'jam_mulai_lampu' => '17:00:00',
            'durasi_menit' => 60,
            'catatan' => 'Catatan awal',
            'status' => 'aktif',
        ]);

        Tarif::create([
            'lapangan_id' => $court->id,
            'hari_tipe' => Tarif::HARI_WEEKDAY,
            'waktu_tipe' => Tarif::WAKTU_SIANG,
            'harga' => 50000,
        ]);

        $editPage = $this->actingAs($this->admin)->get(route('admin.lapangan.edit', $gorKode));
        $editPage->assertOk();
        $editPage->assertSee('Edit Lapangan & Court');
        $editPage->assertSee('GOR Bulungan Lama');

        // Update data
        $updatePayload = [
            'nama_gor' => 'GOR Bulungan Baru Terupdate',
            'status' => 'aktif',
            'jenis_lapangan_id' => $this->jenis->id,
            'kota' => 'Jakarta Selatan',
            'alamat' => 'Jl. Bulungan Baru No. 1',
            'catatan' => 'Catatan baru setelah edit',
            'jam_buka' => '07:00',
            'jam_tutup' => '22:00',
            'jam_mulai_lampu' => '17:00',
            'durasi_menit' => 60,
            'tarif_weekday_siang' => 60000,
            'tarif_weekday_malam' => 85000,
            'tarif_weekend_siang' => 95000,
            'tarif_weekend_malam' => 120000,
            'courts' => [
                [
                    'id' => $court->id,
                    'nama_court' => 'Court A Baru',
                    'jenis_lapangan_id' => $this->jenis->id,
                    'tipe_area' => 'Indoor',
                    'jenis_lantai' => 'karpet',
                    'luas_court' => '13.4 x 6.1 m',
                    'status' => 'aktif',
                    'tarif_weekday_siang' => 60000,
                    'tarif_weekday_malam' => 85000,
                    'tarif_weekend_siang' => 95000,
                    'tarif_weekend_malam' => 120000,
                ],
            ],
        ];

        $response = $this->actingAs($this->admin)->put(route('admin.lapangan.update', $gorKode), $updatePayload);
        $response->assertRedirect(route('admin.lapangan'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('lapangan', [
            'id' => $court->id,
            'nama_gor' => 'GOR Bulungan Baru Terupdate',
            'nama_court' => 'Court A Baru',
            'catatan' => 'Catatan baru setelah edit',
        ]);

        $this->assertDatabaseHas('audit_log', [
            'user_id' => $this->admin->id,
            'role' => 'admin',
            'aksi' => 'UBAH_LAPANGAN',
        ]);
    }

    /**
     * Uji admin dapat menghapus venue beserta court.
     */
    public function test_admin_can_delete_venue(): void
    {
        $gorKode = 'GOR-DEL-' . strtoupper(Str::random(4));
        $court = Lapangan::create([
            'jenis_lapangan_id' => $this->jenis->id,
            'gor_kode' => $gorKode,
            'nama_gor' => 'GOR To Be Deleted',
            'nama_court' => 'Court Del 1',
            'kota' => 'Depok',
            'alamat' => 'Jl. Margonda',
            'status' => 'aktif',
        ]);

        $response = $this->actingAs($this->admin)->delete(route('admin.lapangan.destroy', $gorKode));
        $response->assertRedirect(route('admin.lapangan'));
        $response->assertSessionHas('success');

        $this->assertDatabaseMissing('lapangan', ['id' => $court->id]);
        $this->assertDatabaseHas('audit_log', [
            'user_id' => $this->admin->id,
            'role' => 'admin',
            'aksi' => 'HAPUS_LAPANGAN',
        ]);
    }

    /**
     * Uji modul manajemen pengguna (CRUD Petugas, Penyewa, Admin).
     */
    public function test_admin_can_manage_users_crud(): void
    {
        $viewResponse = $this->actingAs($this->admin)->get(route('admin.pengguna'));
        $viewResponse->assertOk();
        $viewResponse->assertSee('Manajemen Pengguna');
        $viewResponse->assertSee('Petugas Lapangan');
        $viewResponse->assertSee('Akun Penyewa');

        // 1. Tambah Petugas baru dengan gor_kode
        $newPetugasPayload = [
            'nama' => 'Budi Santoso Petugas Baru',
            'username' => 'budi_petugas_' . strtolower(Str::random(4)),
            'email' => 'budi.' . Str::random(5) . '@example.com',
            'password' => 'Password123!',
            'role' => User::ROLE_PETUGAS,
            'gor_kode' => 'GOR-TEST',
            'no_hp' => '081234567890',
        ];

        $storeResponse = $this->actingAs($this->admin)->post(route('admin.pengguna.store'), $newPetugasPayload);
        $storeResponse->assertRedirect();
        $storeResponse->assertSessionHas('success');

        $createdUser = User::where('email', $newPetugasPayload['email'])->first();
        $this->assertNotNull($createdUser);
        $this->assertEquals(User::ROLE_PETUGAS, $createdUser->role);
        $this->assertEquals('GOR-TEST', $createdUser->gor_kode);
        $this->assertNotNull(AuditLog::where('aksi', 'TAMBAH_PENGGUNA')
            ->where('user_id', $this->admin->id)
            ->latest('created_at')
            ->first());

        $gorListResponse = $this->actingAs($this->admin)->get(route('admin.pengguna', ['gor_kode' => 'GOR-TEST']));
        $gorListResponse->assertOk();
        $gorListResponse->assertSee($createdUser->nama);

        // 2. Edit Pengguna
        $updatePayload = [
            'nama' => 'Budi Santoso Terupdate',
            'username' => $createdUser->username,
            'email' => $createdUser->email,
            'role' => User::ROLE_PETUGAS,
            'gor_kode' => 'GOR-TEST',
            'no_hp' => '08999999999',
        ];

        $updateResponse = $this->actingAs($this->admin)->put(route('admin.pengguna.update', $createdUser->id), $updatePayload);
        $updateResponse->assertRedirect();
        $updateResponse->assertSessionHas('success');

        $this->assertDatabaseHas('users', [
            'id' => $createdUser->id,
            'nama' => 'Budi Santoso Terupdate',
            'no_hp' => '08999999999',
        ]);

        // 3. Hapus Pengguna
        $deleteResponse = $this->actingAs($this->admin)->delete(route('admin.pengguna.destroy', $createdUser->id));
        $deleteResponse->assertRedirect();
        $deleteResponse->assertSessionHas('success');
        $this->assertDatabaseMissing('users', ['id' => $createdUser->id]);

        // 4. Admin tidak boleh menghapus akunnya sendiri
        $selfDeleteResponse = $this->actingAs($this->admin)->delete(route('admin.pengguna.destroy', $this->admin->id));
        $selfDeleteResponse->assertRedirect();
        $selfDeleteResponse->assertSessionHas('error');
        $this->assertDatabaseHas('users', ['id' => $this->admin->id]);
    }

    /**
     * Uji halaman rekap pendapatan dan ekspor PDF & Excel.
     */
    public function test_admin_rekap_and_export_features(): void
    {
        // View Tahunan
        $rekapTahunan = $this->actingAs($this->admin)->get(route('admin.rekap', [
            'periode' => 'tahunan',
            'tahun_awal' => 2023,
            'tahun_akhir' => 2026,
        ]));
        $rekapTahunan->assertOk();
        $rekapTahunan->assertSee('Rekap Pendapatan');
        $rekapTahunan->assertSee('Tren Pendapatan');
        $rekapTahunan->assertSee('Total Semua Pendapatan');

        // View Bulanan
        $rekapBulanan = $this->actingAs($this->admin)->get(route('admin.rekap', [
            'periode' => 'bulanan',
            'tahun' => 2026,
            'bulan' => 11,
        ]));
        $rekapBulanan->assertOk();
        $rekapBulanan->assertSee('Mode Bulanan');

        // Ekspor PDF
        $pdfResponse = $this->actingAs($this->admin)->get(route('admin.rekap.ekspor_pdf', [
            'periode' => 'tahunan',
            'tahun_awal' => 2023,
            'tahun_akhir' => 2026,
        ]));
        $pdfResponse->assertOk();
        $this->assertStringContainsString('application/pdf', $pdfResponse->headers->get('content-type'));

        // Ekspor Excel/CSV
        $excelResponse = $this->actingAs($this->admin)->get(route('admin.rekap.ekspor_excel', [
            'periode' => 'tahunan',
            'tahun_awal' => 2023,
            'tahun_akhir' => 2026,
        ]));
        $excelResponse->assertOk();
        $this->assertStringContainsString('text/csv', $excelResponse->headers->get('content-type'));

        // Pastikan audit log tercatat untuk kedua ekspor
        $this->assertDatabaseHas('audit_log', ['aksi' => 'EKSPOR_REKAP_PDF']);
        $this->assertDatabaseHas('audit_log', ['aksi' => 'EKSPOR_REKAP_EXCEL']);
    }

    /**
     * Uji halaman audit log dengan filter role, tanggal, sortir, dan paginasi LIMIT.
     */
    public function test_admin_audit_log_filters_and_pagination(): void
    {
        // Buat log contoh
        AuditLog::catat($this->admin->id, 'admin', 'TEST_AUDIT', 'Audit log testing unit feature.', '127.0.0.1');

        $response = $this->actingAs($this->admin)->get(route('admin.audit'));
        $response->assertOk();
        $response->assertSee('Audit Log');
        $response->assertSee('Riwayat aktivitas sistem yang ringkas dan terpaginasi.');
        $response->assertSee('LIMIT 20');

        // Filter berdasarkan role
        $roleFilterResponse = $this->actingAs($this->admin)->get(route('admin.audit', ['role' => 'admin']));
        $roleFilterResponse->assertOk();

        // Filter berdasarkan pencarian
        $searchResponse = $this->actingAs($this->admin)->get(route('admin.audit', ['cari' => 'testing']));
        $searchResponse->assertOk();

        // Filter berdasarkan sortir terlama
        $sortResponse = $this->actingAs($this->admin)->get(route('admin.audit', ['urutan' => 'terlama']));
        $sortResponse->assertOk();
    }
}
