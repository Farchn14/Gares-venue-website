<p align="center">
  <img src="public/images/brand/Logo%20Gar%C3%A9s.png" alt="Logo Garés Venue" width="380" />
</p>

<h1 align="center">Garés Venue</h1>

<p align="center">
  Sistem reservasi lapangan olahraga berbasis web dengan Laravel, TiDB/MySQL, dan deployment produksi di Railway.
</p>

<p align="center">
  <a href="https://gares-venue-website-production.up.railway.app/"><strong>🌐 Buka Aplikasi Produksi (Live Release)</strong></a>
</p>

---

## Ringkasan Proyek

**Garés Venue** adalah aplikasi web reservasi *court* dan jadwal olahraga yang mendukung alur penyewa/pengguna umum, pengelola/admin, serta petugas GOR. Aplikasi ini dirancang dengan fokus pada kejelasan jadwal, penyaringan lapangan yang responsif, notifikasi email transaksional, serta kepatuhan pada batasan arsitektur inti sistem.

* **Website / Rilis Produksi**: [https://gares-venue-website-production.up.railway.app/](https://gares-venue-website-production.up.railway.app/)
* **Tampilan Responsif**: Mendukung akses nyaman di perangkat *mobile* maupun *desktop*, termasuk penyesuaian layout widget tanggal & filter pada halaman **Pilih Lapangan**.
* **Penyaringan Jadwal & Lapangan**: Mendukung pemilihan tanggal, filter cabang olahraga (Cabor) yang menyesuaikan ketersediaan pada venue, serta filter sesi waktu (termasuk pembagian sesi siang/malam sesuai jam operasional GOR dan pembaruan jumlah slot tersedia).
* **Notifikasi & Keamanan**: Terintegrasi dengan Brevo Transactional API untuk pengiriman email (konfirmasi, e-ticket, dan pelaporan keluhan), autentikasi OAuth, serta perlindungan form.

---

## Arsitektur & Stack Teknologi

| Komponen | Teknologi / Konfigurasi |
| :--- | :--- |
| **Backend & Web Framework** | Laravel (PHP) & Blade Templates |
| **Database** | TiDB / MySQL (6 tabel inti: `users`, `jenis_lapangan`, `lapangan`, `tarif`, `booking`, `audit_log`) |
| **Deployment Produksi** | Railway |
| **Layanan Email** | Brevo Transactional API (`https://api.brevo.com/v3/smtp/email`) |
| **Palet Warna Utama** | Sky Blue (`#2C99D6`), Cloud White (`#F8FAFC`), Scarlet Red (`#EB2F33`) |

---

## Panduan Menjalankan Secara Lokal

1. **Clone repositori & masuk ke direktori proyek**
   ```bash
   git clone https://github.com/Farchn14/Gares-venue-website.git
   cd gares-venue-website
