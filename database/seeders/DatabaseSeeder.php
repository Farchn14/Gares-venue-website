<?php

namespace Database\Seeders;

use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\JenisLapangan;
use App\Models\Lapangan;
use App\Models\Tarif;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->command?->info('Mulai melakukan seeding data realistis Garés...');

        // =========================================================
        // 1. DATA PENGGUNA (Admin, Petugas per GOR, Penyewa)
        // =========================================================
        $password = Hash::make('password');

        // Admin Utama
        $admin = User::firstOrCreate(
            ['username' => 'admin'],
            [
                'nama' => 'Admin Utama Garés',
                'email' => 'admin@gares.id',
                'email_verified_at' => now(),
                'no_hp' => '081122334455',
                'password' => $password,
                'role' => User::ROLE_ADMIN,
                'gor_kode' => null,
            ]
        );

        // Petugas GOR Bulungan Arena (2 petugas pada 1 GOR)
        $petugasBulungan1 = User::firstOrCreate(
            ['username' => 'petugas_bulungan1'],
            [
                'nama' => 'Budi Santoso',
                'email' => 'petugas1.bulungan@gares.id',
                'email_verified_at' => now(),
                'no_hp' => '081234567891',
                'password' => $password,
                'role' => User::ROLE_PETUGAS,
                'gor_kode' => 'GOR-BLG',
            ]
        );

        $petugasBulungan2 = User::firstOrCreate(
            ['username' => 'petugas_bulungan2'],
            [
                'nama' => 'Siti Rahmawati',
                'email' => 'petugas2.bulungan@gares.id',
                'email_verified_at' => now(),
                'no_hp' => '081234567892',
                'password' => $password,
                'role' => User::ROLE_PETUGAS,
                'gor_kode' => 'GOR-BLG',
            ]
        );

        // Petugas Sport Hub Senayan
        $petugasSenayan = User::firstOrCreate(
            ['username' => 'petugas_senayan'],
            [
                'nama' => 'Rian Hidayat',
                'email' => 'petugas.senayan@gares.id',
                'email_verified_at' => now(),
                'no_hp' => '081345678901',
                'password' => $password,
                'role' => User::ROLE_PETUGAS,
                'gor_kode' => 'GOR-SNY',
            ]
        );

        // Petugas GOR Bandung Juara
        $petugasBandung = User::firstOrCreate(
            ['username' => 'petugas_bandung'],
            [
                'nama' => 'Dadan Permana',
                'email' => 'petugas.bandung@gares.id',
                'email_verified_at' => now(),
                'no_hp' => '081223344556',
                'password' => $password,
                'role' => User::ROLE_PETUGAS,
                'gor_kode' => 'GOR-BDG',
            ]
        );

        // Akun Penyewa
        $penyewa1 = User::firstOrCreate(
            ['username' => 'ahmad_fauzi'],
            [
                'nama' => 'Ahmad Fauzi',
                'email' => 'ahmad.fauzi@gmail.com',
                'email_verified_at' => now(),
                'no_hp' => '081298765431',
                'password' => $password,
                'role' => User::ROLE_PENYEWA,
                'gor_kode' => null,
            ]
        );

        $penyewa2 = User::firstOrCreate(
            ['username' => 'dewi_lestari'],
            [
                'nama' => 'Dewi Lestari',
                'email' => 'dewi.lestari@gmail.com',
                'email_verified_at' => now(),
                'no_hp' => '081298765432',
                'password' => $password,
                'role' => User::ROLE_PENYEWA,
                'gor_kode' => null,
            ]
        );

        $penyewa3 = User::firstOrCreate(
            ['username' => 'reza_pratama'],
            [
                'nama' => 'Reza Pratama',
                'email' => 'reza.pratama@gmail.com',
                'email_verified_at' => now(),
                'no_hp' => '085612349876',
                'password' => $password,
                'role' => User::ROLE_PENYEWA,
                'gor_kode' => null,
            ]
        );

        // =========================================================
        // 2. KATEGORI CABANG OLAHRAGA (jenis_lapangan)
        // =========================================================
        $kategoriList = [
            [
                'nama' => 'Badminton',
                'ikon' => 'ri-shuttlecock-line',
                'deskripsi' => 'Lapangan bulu tangkis standar BWF dengan karpet vinyl atau lantai kayu parket interlock.',
            ],
            [
                'nama' => 'Futsal',
                'ikon' => 'ri-football-line',
                'deskripsi' => 'Lapangan futsal standar nasional dengan rumput sintetis berkualitas atau vinyl lentur.',
            ],
            [
                'nama' => 'Mini Soccer',
                'ikon' => 'ri-trophy-line',
                'deskripsi' => 'Lapangan mini soccer 7 vs 7 outdoor/semi-indoor dengan rumput sintetis monofilament tebal.',
            ],
            [
                'nama' => 'Basket',
                'ikon' => 'ri-basketball-line',
                'deskripsi' => 'Lapangan bola basket standar FIBA full court dan ring hidrolik fleksibel.',
            ],
            [
                'nama' => 'Tenis Lapangan',
                'ikon' => 'ri-tennis-line',
                'deskripsi' => 'Lapangan tenis hardcourt acrylic berstandar internasional dan pencahayaan malam memadai.',
            ],
            [
                'nama' => 'Padel Tenis',
                'ikon' => 'ri-ping-pong-line',
                'deskripsi' => 'Lapangan padel modern bertaraf pro dengan dinding kaca tempered panoramic dan rumput sintetis biru.',
            ],
        ];

        $kategoriMap = [];
        foreach ($kategoriList as $kat) {
            $model = JenisLapangan::firstOrCreate(['nama' => $kat['nama']], $kat);
            $kategoriMap[$kat['nama']] = $model->id;
        }

        // =========================================================
        // 3. GOR & MULTI-COURT (lapangan)
        // =========================================================
        $daftarCourt = [
            // GOR 1: GOR Bulungan Arena (Jakarta Selatan)
            [
                'gor_kode' => 'GOR-BLG',
                'nama_gor' => 'GOR Bulungan Arena',
                'nama_court' => 'Court 1 - Badminton A (Vinyl)',
                'jenis_lapangan_id' => $kategoriMap['Badminton'],
                'kota' => 'Jakarta Selatan',
                'alamat' => 'Jl. Bulungan No. 1, Kramat Pela, Kebayoran Baru, Jakarta Selatan',
                'link_maps' => 'https://maps.google.com/?q=GOR+Bulungan+Jakarta',
                'foto_thumbnail' => 'https://res.cloudinary.com/gares/image/upload/v1/venues/bulungan-thumb.jpg',
                'foto_court' => 'https://res.cloudinary.com/gares/image/upload/v1/venues/bulungan-badminton-a.jpg',
                'deskripsi' => 'Court badminton premium berstandar BWF dengan karpet vinyl hijau 4.5mm, pencahayaan LED merata bebas silau, dan tribun penonton.',
                'aturan_venue' => "1. Wajib mengenakan sepatu khusus lapangan bulu tangkis non-marking.\n2. Dilarang merokok di seluruh area indoor venue.\n3. Harap menjaga kebersihan dan membuang sampah pada tempatnya.",
                'fasilitas' => ['AC / Exhaust Fan', 'Kantin & Cafe', 'Ruang Ganti & Shower', 'Loker Pribadi', 'Tribun Penonton', 'Parkir Mobil & Motor', 'Musholla'],
                'tipe_area' => Lapangan::AREA_INDOOR,
                'jenis_lantai' => 'Karpet Vinyl BWF Grade',
                'luas_court' => '13.4m x 6.1m',
                'jam_buka' => '07:00:00',
                'jam_tutup' => '23:00:00',
                'jam_mulai_lampu' => '17:00:00',
                'durasi_menit' => 60,
                'status' => Lapangan::STATUS_AKTIF,
                'tarif' => [
                    'weekday_siang' => 80000,
                    'weekday_malam' => 110000,
                    'weekend_siang' => 100000,
                    'weekend_malam' => 130000,
                ],
            ],
            [
                'gor_kode' => 'GOR-BLG',
                'nama_gor' => 'GOR Bulungan Arena',
                'nama_court' => 'Court 2 - Badminton B (Vinyl)',
                'jenis_lapangan_id' => $kategoriMap['Badminton'],
                'kota' => 'Jakarta Selatan',
                'alamat' => 'Jl. Bulungan No. 1, Kramat Pela, Kebayoran Baru, Jakarta Selatan',
                'link_maps' => 'https://maps.google.com/?q=GOR+Bulungan+Jakarta',
                'foto_thumbnail' => 'https://res.cloudinary.com/gares/image/upload/v1/venues/bulungan-thumb.jpg',
                'foto_court' => 'https://res.cloudinary.com/gares/image/upload/v1/venues/bulungan-badminton-b.jpg',
                'deskripsi' => 'Court badminton kedua di GOR Bulungan dengan lantai vinyl baru dan sirkulasi udara optimal.',
                'aturan_venue' => "1. Wajib memakai sepatu olahraga sol karet/non-marking.\n2. Waktu pemakaian terhitung tepat sesuai sesi yang dipesan.",
                'fasilitas' => ['AC / Exhaust Fan', 'Kantin & Cafe', 'Ruang Ganti & Shower', 'Loker Pribadi', 'Parkir Mobil & Motor', 'Musholla'],
                'tipe_area' => Lapangan::AREA_INDOOR,
                'jenis_lantai' => 'Karpet Vinyl BWF Grade',
                'luas_court' => '13.4m x 6.1m',
                'jam_buka' => '07:00:00',
                'jam_tutup' => '23:00:00',
                'jam_mulai_lampu' => '17:00:00',
                'durasi_menit' => 60,
                'status' => Lapangan::STATUS_AKTIF,
                'tarif' => [
                    'weekday_siang' => 80000,
                    'weekday_malam' => 110000,
                    'weekend_siang' => 100000,
                    'weekend_malam' => 130000,
                ],
            ],
            [
                'gor_kode' => 'GOR-BLG',
                'nama_gor' => 'GOR Bulungan Arena',
                'nama_court' => 'Court 3 - Futsal Arena Utama',
                'jenis_lapangan_id' => $kategoriMap['Futsal'],
                'kota' => 'Jakarta Selatan',
                'alamat' => 'Jl. Bulungan No. 1, Kramat Pela, Kebayoran Baru, Jakarta Selatan',
                'link_maps' => 'https://maps.google.com/?q=GOR+Bulungan+Jakarta',
                'foto_thumbnail' => 'https://res.cloudinary.com/gares/image/upload/v1/venues/bulungan-thumb.jpg',
                'foto_court' => 'https://res.cloudinary.com/gares/image/upload/v1/venues/bulungan-futsal.jpg',
                'deskripsi' => 'Lapangan futsal indoor standar nasional menggunakan rumput sintetis premium yang lembut dan aman untuk lutut.',
                'aturan_venue' => "1. Dilarang menggunakan sepatu sepak bola pull besi (hanya sepatu futsal TF/IC).\n2. Dilarang membawa makanan dan minuman manis ke dalam lapangan.",
                'fasilitas' => ['Papan Skor Digital', 'Kantin & Cafe', 'Ruang Ganti & Shower', 'Loker', 'Tribun Penonton', 'Parkir Mobil & Motor'],
                'tipe_area' => Lapangan::AREA_INDOOR,
                'jenis_lantai' => 'Rumput Sintetis Premium',
                'luas_court' => '25m x 15m',
                'jam_buka' => '07:00:00',
                'jam_tutup' => '23:00:00',
                'jam_mulai_lampu' => '17:00:00',
                'durasi_menit' => 60,
                'status' => Lapangan::STATUS_AKTIF,
                'tarif' => [
                    'weekday_siang' => 150000,
                    'weekday_malam' => 200000,
                    'weekend_siang' => 180000,
                    'weekend_malam' => 240000,
                ],
            ],

            // GOR 2: Garés Sport Hub Senayan (Jakarta Pusat)
            [
                'gor_kode' => 'GOR-SNY',
                'nama_gor' => 'Garés Sport Hub Senayan',
                'nama_court' => 'Mini Soccer Court Utama (7 vs 7)',
                'jenis_lapangan_id' => $kategoriMap['Mini Soccer'],
                'kota' => 'Jakarta Pusat',
                'alamat' => 'Komplek Gelora Bung Karno, Jl. Pintu Satu Senayan, Gelora, Jakarta Pusat',
                'link_maps' => 'https://maps.google.com/?q=GBK+Senayan+Jakarta',
                'foto_thumbnail' => 'https://res.cloudinary.com/gares/image/upload/v1/venues/senayan-thumb.jpg',
                'foto_court' => 'https://res.cloudinary.com/gares/image/upload/v1/venues/senayan-minisoccer.jpg',
                'deskripsi' => 'Lapangan mini soccer berstandar internasional dengan rumput monofilament FIFA 2-Star, pencahayaan LED 500 Lux, dan tribun penonton beratap.',
                'aturan_venue' => "1. Wajib mengenakan jersey dan perlengkapan pengaman (shin guard).\n2. Sepatu tipe AG (Artificial Grass) atau TF (Turf) sangat disarankan.",
                'fasilitas' => ['Lampu Sorot LED 500 Lux', 'Papan Skor Digital', 'Tribun Penonton', 'Kamar Mandi Air Hangat', 'Lounge VIP', 'Free Wi-Fi', 'Ambulans Siaga'],
                'tipe_area' => Lapangan::AREA_OUTDOOR,
                'jenis_lantai' => 'Monofilament Synthetic Turf 50mm',
                'luas_court' => '50m x 30m',
                'jam_buka' => '06:00:00',
                'jam_tutup' => '24:00:00',
                'jam_mulai_lampu' => '17:30:00',
                'durasi_menit' => 60,
                'status' => Lapangan::STATUS_AKTIF,
                'tarif' => [
                    'weekday_siang' => 350000,
                    'weekday_malam' => 500000,
                    'weekend_siang' => 450000,
                    'weekend_malam' => 650000,
                ],
            ],
            [
                'gor_kode' => 'GOR-SNY',
                'nama_gor' => 'Garés Sport Hub Senayan',
                'nama_court' => 'Basketball Court Pro (Maple Parquet)',
                'jenis_lapangan_id' => $kategoriMap['Basket'],
                'kota' => 'Jakarta Pusat',
                'alamat' => 'Komplek Gelora Bung Karno, Jl. Pintu Satu Senayan, Gelora, Jakarta Pusat',
                'link_maps' => 'https://maps.google.com/?q=GBK+Senayan+Jakarta',
                'foto_thumbnail' => 'https://res.cloudinary.com/gares/image/upload/v1/venues/senayan-thumb.jpg',
                'foto_court' => 'https://res.cloudinary.com/gares/image/upload/v1/venues/senayan-basketball.jpg',
                'deskripsi' => 'Lapangan basket full-court tertutup dengan lantai kayu Maple berperedam kejut tingkat tinggi dan ring pegas FIBA certified.',
                'aturan_venue' => "1. Wajib menggunakan sepatu basket khusus indoor.\n2. Dilarang menggantung pada jaring ring kecuali saat dunk dalam permainan.",
                'fasilitas' => ['Ring Basket Hidrolik Standar FIBA', 'Ruang Ganti Ber-AC', 'Tribun', 'Papan Skor LED', 'Sound System', 'Parkir VIP'],
                'tipe_area' => Lapangan::AREA_INDOOR,
                'jenis_lantai' => 'Maple Parquet Flooring',
                'luas_court' => '28m x 15m',
                'jam_buka' => '06:00:00',
                'jam_tutup' => '23:00:00',
                'jam_mulai_lampu' => '17:00:00',
                'durasi_menit' => 60,
                'status' => Lapangan::STATUS_AKTIF,
                'tarif' => [
                    'weekday_siang' => 200000,
                    'weekday_malam' => 280000,
                    'weekend_siang' => 250000,
                    'weekend_malam' => 320000,
                ],
            ],
            [
                'gor_kode' => 'GOR-SNY',
                'nama_gor' => 'Garés Sport Hub Senayan',
                'nama_court' => 'Tenis Hardcourt Indoor A',
                'jenis_lapangan_id' => $kategoriMap['Tenis Lapangan'],
                'kota' => 'Jakarta Pusat',
                'alamat' => 'Komplek Gelora Bung Karno, Jl. Pintu Satu Senayan, Gelora, Jakarta Pusat',
                'link_maps' => 'https://maps.google.com/?q=GBK+Senayan+Jakarta',
                'foto_thumbnail' => 'https://res.cloudinary.com/gares/image/upload/v1/venues/senayan-thumb.jpg',
                'foto_court' => 'https://res.cloudinary.com/gares/image/upload/v1/venues/senayan-tennis.jpg',
                'deskripsi' => 'Lapangan tenis indoor berpermukaan akrilik cushion lembut yang ramah sendi dengan jaring pembatas tinggi dan bola sewa.',
                'aturan_venue' => "1. Wajib memakai sepatu tenis ber-sol datar non-marking.\n2. Maksimal 4 pemain aktif di dalam lapangan per sesi reservasi.",
                'fasilitas' => ['Ball Boy Service', 'Shower & Handuk Bersih', 'Locker Room', 'Cafe Lounge', 'Parkir Luas'],
                'tipe_area' => Lapangan::AREA_INDOOR,
                'jenis_lantai' => 'Hardcourt Acrylic Cushion',
                'luas_court' => '23.77m x 10.97m',
                'jam_buka' => '06:00:00',
                'jam_tutup' => '22:00:00',
                'jam_mulai_lampu' => '17:00:00',
                'durasi_menit' => 60,
                'status' => Lapangan::STATUS_AKTIF,
                'tarif' => [
                    'weekday_siang' => 150000,
                    'weekday_malam' => 220000,
                    'weekend_siang' => 190000,
                    'weekend_malam' => 260000,
                ],
            ],

            // GOR 3: GOR Bandung Juara (Bandung)
            [
                'gor_kode' => 'GOR-BDG',
                'nama_gor' => 'GOR Bandung Juara',
                'nama_court' => 'Padel Court Panoramik 1',
                'jenis_lapangan_id' => $kategoriMap['Padel Tenis'],
                'kota' => 'Bandung',
                'alamat' => 'Jl. LLRE Martadinata No. 88, Riau, Cihapit, Bandung',
                'link_maps' => 'https://maps.google.com/?q=Riau+Bandung',
                'foto_thumbnail' => 'https://res.cloudinary.com/gares/image/upload/v1/venues/bandung-thumb.jpg',
                'foto_court' => 'https://res.cloudinary.com/gares/image/upload/v1/venues/bandung-padel.jpg',
                'deskripsi' => 'Lapangan padel tenis terkini di pusat kota Bandung dengan kaca tempered panoramik 12mm tanpa tiang pembatas sudut penglihatan.',
                'aturan_venue' => "1. Wajib mengenakan sepatu padel / tennis court.\n2. Dilarang membenturkan raket secara sengaja ke dinding kaca.",
                'fasilitas' => ['Kaca Tempered Panoramik 12mm', 'Sewa Raket & Bola Pro', 'Cafe Rooftop', 'Ruang Ganti & Water Heater', 'Musholla'],
                'tipe_area' => Lapangan::AREA_OUTDOOR,
                'jenis_lantai' => 'Textured Blue Synthetic Grass',
                'luas_court' => '20m x 10m',
                'jam_buka' => '07:00:00',
                'jam_tutup' => '22:00:00',
                'jam_mulai_lampu' => '17:00:00',
                'durasi_menit' => 60,
                'status' => Lapangan::STATUS_AKTIF,
                'tarif' => [
                    'weekday_siang' => 180000,
                    'weekday_malam' => 240000,
                    'weekend_siang' => 220000,
                    'weekend_malam' => 280000,
                ],
            ],
        ];

        // Simpan Lapangan & Tarif
        $savedLapangan = [];
        foreach ($daftarCourt as $item) {
            $tarifData = $item['tarif'];
            unset($item['tarif']);

            $lapangan = Lapangan::updateOrCreate(
                [
                    'gor_kode' => $item['gor_kode'],
                    'nama_court' => $item['nama_court'],
                ],
                $item
            );

            // Buat 4 slot tarif (weekday/weekend & siang/malam)
            Tarif::updateOrCreate(
                [
                    'lapangan_id' => $lapangan->id,
                    'jenis_hari' => Tarif::HARI_WEEKDAY,
                    'jenis_waktu' => Tarif::WAKTU_SIANG,
                ],
                ['harga' => $tarifData['weekday_siang']]
            );

            Tarif::updateOrCreate(
                [
                    'lapangan_id' => $lapangan->id,
                    'jenis_hari' => Tarif::HARI_WEEKDAY,
                    'jenis_waktu' => Tarif::WAKTU_MALAM,
                ],
                ['harga' => $tarifData['weekday_malam']]
            );

            Tarif::updateOrCreate(
                [
                    'lapangan_id' => $lapangan->id,
                    'jenis_hari' => Tarif::HARI_WEEKEND,
                    'jenis_waktu' => Tarif::WAKTU_SIANG,
                ],
                ['harga' => $tarifData['weekend_siang']]
            );

            Tarif::updateOrCreate(
                [
                    'lapangan_id' => $lapangan->id,
                    'jenis_hari' => Tarif::HARI_WEEKEND,
                    'jenis_waktu' => Tarif::WAKTU_MALAM,
                ],
                ['harga' => $tarifData['weekend_malam']]
            );

            $savedLapangan[] = $lapangan;
        }

        // =========================================================
        // 4. CONTOH TRANSAKSI BOOKING REALISTIS
        // =========================================================
        $courtBadmintonA = $savedLapangan[0];
        $courtBadmintonB = $savedLapangan[1];
        $courtFutsal = $savedLapangan[2];
        $courtMiniSoccer = $savedLapangan[3];
        $courtBasket = $savedLapangan[4];

        $kemarin = Carbon::yesterday()->toDateString();
        $hariIni = Carbon::today()->toDateString();
        $besok = Carbon::tomorrow()->toDateString();
        $tigaHariLagi = Carbon::today()->addDays(3)->toDateString();

        // 1. Selesai + Ulasan & Rating (Online, Ahmad Fauzi)
        Booking::updateOrCreate(
            ['kode_booking' => 'GRS-20261127-001'],
            [
                'kode_e_ticket' => 'ETK-BLG-20261127-001',
                'user_id' => $penyewa1->id,
                'petugas_id' => $petugasBulungan1->id,
                'lapangan_id' => $courtBadmintonA->id,
                'tipe_booking' => Booking::TIPE_ONLINE,
                'nama_pemesan' => $penyewa1->nama,
                'email_pemesan' => $penyewa1->email,
                'no_hp_pemesan' => $penyewa1->no_hp,
                'tanggal' => $kemarin,
                'jam_mulai' => '19:00:00',
                'jam_selesai' => '21:00:00',
                'total_harga' => 220000.00,
                'metode_pembayaran' => 'QRIS BCA',
                'status_bayar' => Booking::STATUS_BAYAR_LUNAS,
                'status_booking' => Booking::STATUS_SELESAI,
                'batas_reject_at' => Carbon::yesterday()->setTime(17, 0, 0),
                'scanned_at' => Carbon::yesterday()->setTime(18, 55, 12),
                'rating' => 5,
                'ulasan' => 'Lantai vinyl sangat kesat, pencahayaan LED terang dan tidak menyilaukan pandangan mata. AC dingin dan petugas sangat ramah membantu!',
                'catatan' => 'Pemesanan sesi ganda bulu tangkis malam.',
            ]
        );

        // 2. Terkonfirmasi - Menunggu Check-in Hari Ini (Online, Dewi Lestari)
        Booking::updateOrCreate(
            ['kode_booking' => 'GRS-20261128-002'],
            [
                'kode_e_ticket' => 'ETK-SNY-20261128-002',
                'user_id' => $penyewa2->id,
                'petugas_id' => null,
                'lapangan_id' => $courtMiniSoccer->id,
                'tipe_booking' => Booking::TIPE_ONLINE,
                'nama_pemesan' => $penyewa2->nama,
                'email_pemesan' => $penyewa2->email,
                'no_hp_pemesan' => $penyewa2->no_hp,
                'tanggal' => $hariIni,
                'jam_mulai' => '19:00:00',
                'jam_selesai' => '21:00:00',
                'total_harga' => 1000000.00,
                'metode_pembayaran' => 'Bank Mandiri Virtual Account',
                'status_bayar' => Booking::STATUS_BAYAR_LUNAS,
                'status_booking' => Booking::STATUS_TERKONFIRMASI,
                'batas_reject_at' => Carbon::today()->setTime(15, 0, 0),
                'scanned_at' => null,
                'rating' => null,
                'ulasan' => null,
                'catatan' => 'Pertandingan persahabatan antar kantor.',
            ]
        );

        // 3. Booking Offline oleh Petugas di Lokasi (Petugas Budi Santoso)
        Booking::updateOrCreate(
            ['kode_booking' => 'GRS-OFFLINE-20261128-003'],
            [
                'kode_e_ticket' => 'ETK-BLG-OFFLINE-003',
                'user_id' => null, // Reservasi langsung on-the-spot tanpa akun aplikasi
                'petugas_id' => $petugasBulungan1->id,
                'lapangan_id' => $courtFutsal->id,
                'tipe_booking' => Booking::TIPE_OFFLINE,
                'nama_pemesan' => 'Komunitas Futsal Kebayoran Baru',
                'email_pemesan' => 'kebayoran.futsal@yahoo.com',
                'no_hp_pemesan' => '087811223344',
                'tanggal' => $hariIni,
                'jam_mulai' => '16:00:00',
                'jam_selesai' => '17:00:00',
                'total_harga' => 150000.00,
                'metode_pembayaran' => 'Tunai / Cash',
                'status_bayar' => Booking::STATUS_BAYAR_LUNAS,
                'status_booking' => Booking::STATUS_TERKONFIRMASI,
                'batas_reject_at' => null,
                'scanned_at' => null,
                'rating' => null,
                'ulasan' => null,
                'catatan' => 'Reservasi offline langsung bayar tunai di meja resepsionis.',
            ]
        );

        // 4. Masih di Keranjang / Belum Bayar (Reza Pratama)
        Booking::updateOrCreate(
            ['kode_booking' => 'GRS-20261129-004'],
            [
                'kode_e_ticket' => null,
                'user_id' => $penyewa3->id,
                'petugas_id' => null,
                'lapangan_id' => $courtBasket->id,
                'tipe_booking' => Booking::TIPE_ONLINE,
                'nama_pemesan' => $penyewa3->nama,
                'email_pemesan' => $penyewa3->email,
                'no_hp_pemesan' => $penyewa3->no_hp,
                'tanggal' => $besok,
                'jam_mulai' => '16:00:00',
                'jam_selesai' => '18:00:00',
                'total_harga' => 400000.00,
                'metode_pembayaran' => null,
                'status_bayar' => Booking::STATUS_BAYAR_BELUM,
                'status_booking' => Booking::STATUS_MENUNGGU,
                'batas_reject_at' => Carbon::now()->addHours(2),
                'scanned_at' => null,
                'rating' => null,
                'ulasan' => null,
                'catatan' => 'Menunggu konfirmasi checkout pembayaran.',
            ]
        );

        // 5. Booking Dibatalkan / Reject oleh Penyewa (Ahmad Fauzi)
        Booking::updateOrCreate(
            ['kode_booking' => 'GRS-20261126-005'],
            [
                'kode_e_ticket' => 'ETK-BLG-20261126-005',
                'user_id' => $penyewa1->id,
                'petugas_id' => null,
                'lapangan_id' => $courtBadmintonB->id,
                'tipe_booking' => Booking::TIPE_ONLINE,
                'nama_pemesan' => $penyewa1->nama,
                'email_pemesan' => $penyewa1->email,
                'no_hp_pemesan' => $penyewa1->no_hp,
                'tanggal' => $tigaHariLagi,
                'jam_mulai' => '10:00:00',
                'jam_selesai' => '12:00:00',
                'total_harga' => 160000.00,
                'metode_pembayaran' => 'GoPay',
                'status_bayar' => Booking::STATUS_BAYAR_REFUND,
                'status_booking' => Booking::STATUS_DIBATALKAN,
                'batas_reject_at' => Carbon::now()->addDays(2),
                'scanned_at' => null,
                'rating' => null,
                'ulasan' => null,
                'catatan' => 'Pengguna membatalkan pesanan sebelum batas waktu reject (H-1). Dana diproses refund.',
            ]
        );

        // =========================================================
        // 5. DATA AUDIT LOG
        // =========================================================
        $auditLogs = [
            [
                'user_id' => $admin->id,
                'role' => User::ROLE_ADMIN,
                'aksi' => 'INISIALISASI_SISTEM',
                'keterangan' => 'Admin Utama melakukan inisialisasi master data GOR, court lapangan, dan konfigurasi tarif default.',
                'ip_address' => '127.0.0.1',
                'created_at' => Carbon::now()->subDays(3),
            ],
            [
                'user_id' => $penyewa1->id,
                'role' => User::ROLE_PENYEWA,
                'aksi' => 'PEMESANAN_BERHASIL',
                'keterangan' => 'Penyewa Ahmad Fauzi berhasil menyelesaikan pembayaran reservasi kode GRS-20261127-001 (Court Badminton A).',
                'ip_address' => '180.252.164.22',
                'created_at' => Carbon::now()->subDays(2),
            ],
            [
                'user_id' => $petugasBulungan1->id,
                'role' => User::ROLE_PETUGAS,
                'aksi' => 'SCAN_E_TICKET',
                'keterangan' => 'Petugas Budi Santoso berhasil memvalidasi scan barcode e-ticket ETK-BLG-20261127-001 di pintu masuk GOR Bulungan.',
                'ip_address' => '192.168.1.101',
                'created_at' => Carbon::now()->subDay(),
            ],
            [
                'user_id' => $petugasBulungan1->id,
                'role' => User::ROLE_PETUGAS,
                'aksi' => 'BOOKING_OFFLINE',
                'keterangan' => 'Petugas Budi Santoso menginput reservasi offline langsung untuk "Komunitas Futsal Kebayoran Baru" kode GRS-OFFLINE-20261128-003.',
                'ip_address' => '192.168.1.101',
                'created_at' => Carbon::now()->subHours(4),
            ],
            [
                'user_id' => $penyewa1->id,
                'role' => User::ROLE_PENYEWA,
                'aksi' => 'REJECT_PESANAN',
                'keterangan' => 'Penyewa Ahmad Fauzi mengajukan pembatalan (reject) pesanan GRS-20261126-005 sebelum batas waktu ketentuan.',
                'ip_address' => '180.252.164.22',
                'created_at' => Carbon::now()->subHours(2),
            ],
            [
                'user_id' => $admin->id,
                'role' => User::ROLE_ADMIN,
                'aksi' => 'PENGATURAN_TARIF',
                'keterangan' => 'Admin memperbarui tarif jam lampu untuk GOR Bulungan Arena dan Garés Sport Hub Senayan.',
                'ip_address' => '127.0.0.1',
                'created_at' => Carbon::now()->subHour(),
            ],
        ];

        foreach ($auditLogs as $log) {
            AuditLog::create($log);
        }

        $this->command?->info('Seeding database Garés selesai dengan sukses!');
    }
}
