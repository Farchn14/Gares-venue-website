# Aturan Pengembangan Aplikasi "Garés"

## 1. Gambaran Umum & Stack
- **Nama Aplikasi:** Garés (Sistem Reservasi Lapangan Olahraga)
- **Tech Stack:** PHP 8.4+, Laravel, TiDB (MySQL-compatible), Cloudinary (storage gambar upload), Tailwind CSS / Blade.
- **Bahasa Antarmuka:** Seluruh teks UI, label, pesan validasi, notifikasi, dan email menggunakan **Bahasa Indonesia**.

## 2. Desain & Identitas Visual
- **Gaya UI:** Minimalis-sporty dengan efek *glassmorphism* tipis, ruang kosong lega, dan tidak ramai.
- **Palet Warna Wajib:**
  - Utama: Sky Blue `#2C99D6`
  - Latar: Cloud White `#F8FAFC`
  - Aksi Kritis / Batal / Penuh: Scarlet Red `#EB2F33`
- **Aset & Referensi Wireframe:**
  - Logo statis di `public/images/brand/` (`Logo Garés.png` dan `G_LOGO.png`).
  - Seluruh tampilan WAJIB mengacu pada wireframe di `docs/wireframes/user/`, `docs/wireframes/petugas/`, dan `docs/wireframes/admin/`.
  - Pada halaman Penyewa: gunakan *floating bottom navbar* (`Beranda`, `Lapangan`, `Pesanan`, `FAQ`) yang otomatis masuk mode *hide* saat *scroll* ke bawah atau fokus mengisi form, dan muncul kembali saat diklik/di-tap. Halaman `Pesanan` (tab `Keranjang`, `Pesanan`, `Riwayat`) tidak menampilkan *footer*, sedangkan halaman penyewa lainnya menampilkan *footer* beserta email & nomor CS darurat.

## 3. Aturan Keras Database (TiDB / MySQL)
- **DILARANG MENAMBAH TABEL BARU.** Struktur database wajib menggunakan **6 tabel inti** sesuai `database/skema.sql`:
  1. `users`
  2. `jenis_lapangan`
  3. `lapangan`
  4. `tarif`
  5. `booking`
  6. `audit_log`
- Penambahan kolom pada ke-6 tabel tersebut diperbolehkan bila diperlukan untuk mendukung fitur aplikasi.
- Seluruh query pada `audit_log` wajib menggunakan `LIMIT` / pagination.

## 4. Aturan Bisnis & Alur Peran
- **Penyewa:**
  - Dapat melihat kalender/jadwal, memfilter waktu per sesi, memilih beberapa sesi sekaligus, memasukkan ke keranjang atau langsung bayar, serta mendapatkan E-Ticket (QR/barcode) yang juga dikirim ke email.
  - Dapat melakukan `Reject` pesanan selama masih dalam batas waktu ketentuan dan barcode E-Ticket belum di-scan petugas. Tiket otomatis hangus jika tidak datang di hari H dan belum di-scan.
  - Setelah sesi selesai, dapat memberikan ulasan/rating.
- **Petugas:**
  - Terikat pada satu GOR/lapangan tertentu (1 GOR dapat memiliki lebih dari 1 petugas).
  - Mengelola kalender lapangan: klik slot `Ready` untuk booking offline (input nama, email untuk link ulasan, nomor HP opsional); klik slot `Booked` untuk melihat detail, konfirmasi bayar, cetak bukti, batalkan, atau selesaikan; serta melakukan scan kamera / input kode E-Ticket.
- **Admin:**
  - Mengelola seluruh GOR beserta detail *court* (luas court, fasilitas + custom fasilitas, tarif per sesi weekday/weekend & jam lampu), manajemen pengguna terpisah (`Penyewa`, `Petugas` per GOR, `Admin`), Rekap Pendapatan (*Area Chart* tahunan/bulanan + list detail + ekspor PDF/Excel), dan Audit Log.
- **Validasi Jadwal:** Mencegah bentrok jadwal (*double booking*) pada lapangan/court, tanggal, dan jam yang sama.