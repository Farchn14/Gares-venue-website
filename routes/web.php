<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\PenyewaController;
use App\Http\Controllers\PetugasController;
use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\Lapangan;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes — Garés Sistem Reservasi Lapangan Olahraga
|--------------------------------------------------------------------------
*/

// =========================================================
// 1. RUTE AUTENTIKASI & OAUTH (Google & Facebook)
// =========================================================
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showAuth'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.post');
    Route::get('/register', fn() => redirect()->route('login', ['mode' => 'register']))->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.post');

    // Social Login (Khusus Penyewa)
    Route::get('/auth/{provider}/redirect', [AuthController::class, 'redirectToProvider'])->name('oauth.redirect');
    Route::get('/auth/{provider}/callback', [AuthController::class, 'handleProviderCallback'])->name('oauth.callback');
});

// Verifikasi 2-Langkah (Email & No. HP) — Dapat diakses saat registrasi baru maupun saat penyewa login yang belum terverifikasi penuh
Route::get('/verifikasi', [AuthController::class, 'showVerifikasi'])->name('auth.verifikasi');
Route::post('/verifikasi', [AuthController::class, 'verifikasiOtp'])->name('auth.verifikasi.post');
Route::post('/verifikasi/resend', [AuthController::class, 'resendOtp'])->name('auth.verifikasi.resend');

Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');

// =========================================================
// 2. RUTE MODUL PENYEWA (Publik & Pengguna)
// =========================================================
Route::get('/', [PenyewaController::class, 'beranda'])->name('beranda');
Route::post('/keluhan', [PenyewaController::class, 'kirimKeluhan'])->name('keluhan.post');

Route::get('/lapangan', [PenyewaController::class, 'katalog'])->name('lapangan.index');
Route::get('/lapangan/{lapangan}', [PenyewaController::class, 'detail'])->name('lapangan.show');
Route::get('/lapangan/{lapangan}/slots', [PenyewaController::class, 'getSlotsJson'])->name('lapangan.slots.json');
Route::get('/lapangan/{lapangan}/ulasan', [PenyewaController::class, 'semuaUlasan'])->name('lapangan.ulasan');

Route::post('/keranjang/tambah', [PenyewaController::class, 'tambahKeranjang'])->name('keranjang.tambah');
Route::post('/pesan/langsung', [PenyewaController::class, 'pesanLangsung'])->name('pesan.langsung');

Route::get('/pesanan', [PenyewaController::class, 'pesanan'])->name('pesanan.index');
Route::get('/pesanan/status-check', [PenyewaController::class, 'cekStatusPesananJson'])->name('pesanan.status_check')->middleware('auth');
Route::delete('/keranjang/{booking}', [PenyewaController::class, 'hapusKeranjang'])->name('keranjang.hapus')->middleware('auth');
Route::post('/keranjang/hapus-massal', [PenyewaController::class, 'hapusKeranjangMassal'])->name('keranjang.hapus_massal')->middleware('auth');
Route::post('/riwayat/hapus-massal', [PenyewaController::class, 'hapusRiwayatMassal'])->name('riwayat.hapus_massal')->middleware('auth');

Route::post('/pesanan/{booking}/reject', [PenyewaController::class, 'rejectPesanan'])->name('pesanan.reject')->middleware('auth');
Route::post('/pesanan/{booking}/ulasan', [PenyewaController::class, 'kirimUlasan'])->name('pesanan.ulasan')->middleware('auth');
Route::get('/pesanan/{booking}/e-ticket/pdf', [PenyewaController::class, 'unduhETicketPdf'])->name('pesanan.eticket.pdf')->middleware('auth');
Route::get('/pesanan/{booking}/barcode', [PenyewaController::class, 'unduhBarcode'])->name('pesanan.barcode.download')->middleware('auth');

// Proses Pembayaran (Simulasi Sandbox & Siap Midtrans)
Route::get('/pembayaran', [PenyewaController::class, 'prosesPayment'])->name('pembayaran.proses');
Route::post('/pembayaran/konfirmasi', [PenyewaController::class, 'konfirmasiPayment'])->name('pembayaran.konfirmasi')->middleware('auth');
Route::post('/payment/webhook/midtrans', [PenyewaController::class, 'webhookMidtrans'])->name('payment.webhook.midtrans');

Route::get('/faq', [PenyewaController::class, 'faq'])->name('faq');

// =========================================================
// 2.1 RUTE PROFIL PENGGUNA (Ubah Username & Password)
// =========================================================
Route::middleware('auth')->group(function () {
    Route::get('/profil', [PenyewaController::class, 'profil'])->name('profil.index');
    Route::put('/profil/username', [PenyewaController::class, 'updateUsername'])->name('profil.username');
    Route::put('/profil/password', [PenyewaController::class, 'updatePassword'])->name('profil.password');
});

// =========================================================
// 3. RUTE KHUSUS PETUGAS GOR
// =========================================================
Route::prefix('petugas')->name('petugas.')->middleware(['auth', 'role:petugas'])->group(function () {
    Route::get('/', fn() => redirect()->route('petugas.kalender'))->name('dashboard');

    // 3.1 Kalender Petugas & Slot Real-Time & Booking Offline
    Route::get('/kalender', [PetugasController::class, 'kalender'])->name('kalender');
    Route::get('/kalender/slots', [PetugasController::class, 'getKalenderSlotsJson'])->name('kalender.slots.json');
    Route::post('/booking/offline', [PetugasController::class, 'storeOfflineBooking'])->name('booking.offline');

    // 3.2 Daftar Booking & Manajemen Aksi Cepat
    Route::get('/booking', [PetugasController::class, 'booking'])->name('booking');
    Route::get('/booking/{booking}/detail', [PetugasController::class, 'detailBookingJson'])->name('booking.detail.json');
    Route::post('/booking/{booking}/konfirmasi', [PetugasController::class, 'konfirmasiBooking'])->name('booking.konfirmasi');
    Route::post('/booking/{booking}/batalkan', [PetugasController::class, 'batalkanBooking'])->name('booking.batalkan');
    Route::post('/booking/{booking}/selesai', [PetugasController::class, 'selesaikanBooking'])->name('booking.selesai');
    Route::get('/booking/{booking}/cetak-bukti', [PetugasController::class, 'cetakBukti'])->name('booking.cetak_bukti');
    Route::get('/booking/{booking}/e-ticket/pdf', [PetugasController::class, 'cetakBukti'])->name('booking.eticket.pdf');
    Route::get('/booking/{booking}/barcode', [PetugasController::class, 'unduhBarcode'])->name('booking.barcode.download');

    // 3.3 Scan E-Ticket & Validasi Kamera / Manual
    Route::get('/scan', [PetugasController::class, 'scan'])->name('scan');
    Route::post('/scan/verifikasi', [PetugasController::class, 'verifikasiTiket'])->name('scan.verifikasi');

    // 3.4 Notifikasi Ringan Real-Time Petugas
    Route::get('/notifikasi/ringan', [PetugasController::class, 'getNotifikasiRingan'])->name('notifikasi.ringan');
});

// =========================================================
// 4. RUTE KHUSUS SUPER ADMIN
// =========================================================
Route::prefix('admin')->name('admin.')->middleware(['auth', 'role:admin'])->group(function () {
    Route::get('/', fn() => redirect()->route('admin.lapangan'))->name('dashboard');

    // 1. Lapangan & Tarif (Katalog GOR & Form 3-Bagian)
    Route::get('/lapangan', [AdminController::class, 'lapangan'])->name('lapangan');
    Route::get('/lapangan/tambah', [AdminController::class, 'createLapangan'])->name('lapangan.create');
    Route::post('/lapangan', [AdminController::class, 'storeLapangan'])->name('lapangan.store');
    Route::delete('/lapangan/massal', [AdminController::class, 'destroyMassalLapangan'])->name('lapangan.destroy_massal');
    Route::get('/lapangan/{gor_kode}/edit', [AdminController::class, 'editLapangan'])->name('lapangan.edit');
    Route::put('/lapangan/{gor_kode}', [AdminController::class, 'updateLapangan'])->name('lapangan.update');
    Route::delete('/lapangan/{gor_kode}', [AdminController::class, 'destroyLapangan'])->name('lapangan.destroy');

    // 2. Pengguna (Split Petugas per GOR, Penyewa, Admin)
    Route::get('/pengguna', [AdminController::class, 'pengguna'])->name('pengguna');
    Route::post('/pengguna', [AdminController::class, 'storePengguna'])->name('pengguna.store');
    Route::delete('/pengguna/massal', [AdminController::class, 'destroyMassalPengguna'])->name('pengguna.destroy_massal');
    Route::put('/pengguna/{user}', [AdminController::class, 'updatePengguna'])->name('pengguna.update');
    Route::delete('/pengguna/{user}', [AdminController::class, 'destroyPengguna'])->name('pengguna.destroy');

    // 3. Rekap Pendapatan & Ekspor PDF / Excel
    Route::get('/rekap', [AdminController::class, 'rekap'])->name('rekap');
    Route::get('/rekap/ekspor/pdf', [AdminController::class, 'eksporPdf'])->name('rekap.ekspor_pdf');
    Route::get('/rekap/ekspor/excel', [AdminController::class, 'eksporExcel'])->name('rekap.ekspor_excel');

    // 4. Audit Log (LIMIT / Pagination Wajib)
    Route::get('/audit', [AdminController::class, 'audit'])->name('audit');
    Route::delete('/audit/massal', [AdminController::class, 'destroyMassalAudit'])->name('audit.destroy_massal');
});
