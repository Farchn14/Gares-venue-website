-- =========================================================
-- SKEMA DATABASE GARÉS (6 TABEL INTI - KOMPATIBEL TiDB & MySQL)
-- =========================================================

SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS audit_log;
DROP TABLE IF EXISTS booking;
DROP TABLE IF EXISTS tarif;
DROP TABLE IF EXISTS lapangan;
DROP TABLE IF EXISTS jenis_lapangan;
DROP TABLE IF EXISTS users;

SET FOREIGN_KEY_CHECKS = 1;

-- 1. TABEL USERS (Penyewa, Petugas GOR, Admin)
CREATE TABLE users (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(100) NOT NULL,
    username VARCHAR(60) NOT NULL UNIQUE,
    email VARCHAR(120) NOT NULL UNIQUE,
    email_verified_at TIMESTAMP NULL,
    email_otp VARCHAR(10) NULL COMMENT 'Kode OTP verifikasi email pendaftar',
    phone_otp VARCHAR(10) NULL COMMENT 'Kode OTP verifikasi nomor HP pendaftar',
    otp_expires_at TIMESTAMP NULL COMMENT 'Waktu kedaluwarsa kode OTP',
    phone_verified_at TIMESTAMP NULL COMMENT 'Waktu verifikasi nomor HP berhasil',
    no_hp VARCHAR(25) NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('penyewa', 'petugas', 'admin') NOT NULL DEFAULT 'penyewa',
    gor_kode VARCHAR(50) NULL COMMENT 'Kode GOR yang dikelola khusus untuk role petugas',
    remember_token VARCHAR(100) NULL,
    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_users_role (role),
    INDEX idx_users_gor (gor_kode)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. TABEL JENIS LAPANGAN (Kategori Cabang Olahraga)
CREATE TABLE jenis_lapangan (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(80) NOT NULL UNIQUE,
    ikon VARCHAR(100) NULL COMMENT 'Nama ikon / class / URL ikon',
    deskripsi TEXT NULL,
    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. TABEL LAPANGAN (GOR dan Court / Lapangan Spesifik)
CREATE TABLE lapangan (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    gor_kode VARCHAR(50) NOT NULL COMMENT 'Pengelompokan beberapa court dalam 1 GOR yang sama',
    nama_gor VARCHAR(120) NOT NULL,
    nama_court VARCHAR(100) NOT NULL,
    jenis_lapangan_id BIGINT UNSIGNED NOT NULL,
    kota VARCHAR(80) NOT NULL,
    alamat TEXT NOT NULL,
    link_maps TEXT NULL,
    foto_thumbnail VARCHAR(255) NULL COMMENT 'URL Cloudinary thumbnail GOR',
    foto_gor_galeri JSON NULL COMMENT 'Galeri foto GOR (min 3, maks 5)',
    foto_court VARCHAR(255) NULL COMMENT 'URL Cloudinary foto spesifik court',
    foto_court_galeri JSON NULL COMMENT 'Galeri foto court spesifik (min 1, maks 3)',
    cabang_olahraga JSON NULL COMMENT 'Daftar multi-cabang olahraga GOR (JSON array)',
    deskripsi TEXT NULL,
    aturan_venue TEXT NULL,
    catatan TEXT NULL COMMENT 'Catatan info venue untuk penyewa',
    fasilitas JSON NULL COMMENT 'Daftar fasilitas default + custom',
    tipe_area ENUM('Indoor', 'Outdoor') NOT NULL DEFAULT 'Indoor',
    jenis_lantai VARCHAR(80) NULL COMMENT 'Contoh: Karpet Vinyl, Parquet Kayu, Rumput Sintetis',
    luas_court VARCHAR(50) NULL COMMENT 'Contoh: 18m x 36m',
    jam_buka TIME NOT NULL DEFAULT '08:00:00',
    jam_tutup TIME NOT NULL DEFAULT '22:00:00',
    jam_buka_weekday TIME NULL,
    jam_tutup_weekday TIME NULL,
    jam_buka_weekend TIME NULL,
    jam_tutup_weekend TIME NULL,
    jam_mulai_lampu TIME NOT NULL DEFAULT '17:00:00',
    durasi_menit INT NOT NULL DEFAULT 60,
    status ENUM('aktif', 'maintenance', 'nonaktif') NOT NULL DEFAULT 'aktif',
    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_lapangan_jenis FOREIGN KEY (jenis_lapangan_id) REFERENCES jenis_lapangan(id) ON DELETE RESTRICT,
    INDEX idx_lapangan_gor (gor_kode),
    INDEX idx_lapangan_kota (kota),
    INDEX idx_lapangan_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. TABEL TARIF (Harga Sesi Weekday/Weekend & Siang/Malam)
CREATE TABLE tarif (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    lapangan_id BIGINT UNSIGNED NOT NULL,
    jenis_hari ENUM('weekday', 'weekend') NOT NULL,
    jenis_waktu ENUM('siang', 'malam') NOT NULL COMMENT 'malam = mulai dari jam_mulai_lampu',
    harga DECIMAL(12, 2) NOT NULL,
    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_tarif_lapangan FOREIGN KEY (lapangan_id) REFERENCES lapangan(id) ON DELETE CASCADE,
    UNIQUE KEY uq_tarif_slot (lapangan_id, jenis_hari, jenis_waktu)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. TABEL BOOKING (Transaksi Online & Offline, Jadwal, E-Ticket, dan Review)
CREATE TABLE booking (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    kode_booking VARCHAR(40) NOT NULL UNIQUE,
    kode_e_ticket VARCHAR(60) NULL UNIQUE,
    user_id BIGINT UNSIGNED NULL COMMENT 'Penyewa terdaftar, NULL jika booking offline oleh petugas',
    petugas_id BIGINT UNSIGNED NULL COMMENT 'Petugas yang input offline atau scan tiket',
    lapangan_id BIGINT UNSIGNED NOT NULL,
    tipe_booking ENUM('online', 'offline') NOT NULL DEFAULT 'online',
    nama_pemesan VARCHAR(100) NOT NULL,
    email_pemesan VARCHAR(120) NULL,
    no_hp_pemesan VARCHAR(25) NULL,
    tanggal DATE NOT NULL,
    jam_mulai TIME NOT NULL,
    jam_selesai TIME NOT NULL,
    total_harga DECIMAL(12, 2) NOT NULL,
    metode_pembayaran VARCHAR(50) NULL,
    status_bayar ENUM('keranjang', 'belum_bayar', 'lunas', 'refund') NOT NULL DEFAULT 'keranjang',
    status_booking ENUM('draft', 'menunggu', 'terkonfirmasi', 'selesai', 'dibatalkan', 'hangus') NOT NULL DEFAULT 'draft',
    batas_reject_at TIMESTAMP NULL,
    scanned_at TIMESTAMP NULL,
    reminder_h1_sent_at TIMESTAMP NULL COMMENT 'Waktu kirim email pengingat H-1',
    reminder_session_sent_at TIMESTAMP NULL COMMENT 'Waktu kirim email pengingat 60-90 menit sebelum sesi',
    rating TINYINT UNSIGNED NULL,
    ulasan TEXT NULL,
    catatan TEXT NULL,
    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_booking_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    CONSTRAINT fk_booking_petugas FOREIGN KEY (petugas_id) REFERENCES users(id) ON DELETE SET NULL,
    CONSTRAINT fk_booking_lapangan FOREIGN KEY (lapangan_id) REFERENCES lapangan(id) ON DELETE RESTRICT,
    INDEX idx_booking_jadwal (lapangan_id, tanggal, jam_mulai, jam_selesai),
    INDEX idx_booking_status (status_booking, status_bayar)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. TABEL AUDIT LOG (Pencatatan Aktivitas Pengguna & Sistem)
CREATE TABLE audit_log (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NULL,
    role VARCHAR(30) NULL,
    aksi VARCHAR(50) NOT NULL,
    keterangan TEXT NOT NULL,
    ip_address VARCHAR(45) NULL,
    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_audit_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_audit_created (created_at),
    INDEX idx_audit_role (role)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
