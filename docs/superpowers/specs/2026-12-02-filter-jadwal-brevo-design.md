# Perbaikan Filter Jadwal Penyewa dan Payload Brevo

## Tujuan

Memperbaiki pilihan cabor dan sesi pada halaman detail GOR tanpa mengubah struktur atau kelas layout kartu yang ada. Menjaga payload pengirim Brevo konsisten dengan konfigurasi resmi, sambil tetap mengizinkan balasan email keluhan diarahkan kepada pelapor secara eksplisit.

## Batasan

- Tidak ada tabel, kolom, migrasi, seeder, atau data dummy baru.
- Tampilan mobile dan desktop, termasuk struktur kartu court dan modal, dipertahankan.
- Tidak mengubah alur keranjang, pembayaran, E-Ticket, maupun template email.
- Seluruh teks baru tetap berbahasa Indonesia.

## Desain

### Data cabor venue

Controller detail halaman membangun daftar cabor unik dari seluruh court pada `gor_kode` aktif, dengan data jenis lapangan dan label tambahan per-court yang telah dimuat. Blade menggunakan daftar ini untuk modal cabor. Setiap kartu menyimpan token cabor ter-normalisasi yang dipisahkan dengan aman, sehingga filter membandingkan token tepat, bukan pencocokan substring. Saat memilih `Semua Cabor`, semua kartu court GOR ditampilkan lagi.

### Data sesi dan jumlah tersedia

Slot backend tetap dibuat berdasarkan jam operasional weekday/weekend per court serta `jam_mulai_lampu`. Endpoint slot mengirim metadata rentang sesi efektif untuk tanggal yang dipilih: buka, mulai lampu, dan tutup, dengan fallback aman 08:00–22:00 dan 17:00 untuk lampu bila nilai tidak ada atau tidak valid.

Blade memakai metadata yang sama untuk label modal tanpa mengubah layout. Setiap representasi slot—tersedia dan booked—menerima penanda sesi siang/malam. Ketika filter berubah, JavaScript menyembunyikan/menampilkan seluruh slot terkait, menghitung ulang slot yang tersedia pada setiap kartu yang masih relevan, dan mengganti label `X Jadwal Tersedia`. Pembaruan tanggal asinkron merender ulang slot serta metadata, lalu menerapkan ulang filter aktif tanpa membuka modal secara tidak sengaja.

### Brevo

Payload selalu membentuk `sender.email` dan `sender.name` dari `mail.from.address` dan `mail.from.name`. `replyTo` default memakai nilai resmi yang sama. Untuk keluhan, `replyTo` boleh memakai email pelapor yang tervalidasi; pilihan ini hanya mengubah header balasan dan tidak mengubah `sender`. Pengujian memastikan kedua kondisi tersebut.

## Pengujian

1. Tambahkan pengujian endpoint/detail GOR dengan court lintas cabor agar daftar cabor hanya berisi cabor venue dan token kartu dapat difilter tepat.
2. Tambahkan pengujian API slot untuk jam weekday/weekend, mulai lampu, dan metadata sesi efektif.
3. Tambahkan kontrak tampilan/JavaScript yang memverifikasi penanda slot dan sinkronisasi hitungan tersedia.
4. Perketat pengujian Brevo: sender resmi tetap ada saat `replyTo` pelapor digunakan; reply-to default memakai konfigurasi resmi.
5. Jalankan test feature terkait, formatter Laravel Pint, lalu suite yang relevan.
