<?php

require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\Auth;
use App\Models\User;
use Illuminate\Http\Request;

echo "=== MEMVERIFIKASI EMPTY STATE SELURUH HALAMAN (PENYEWA, PETUGAS, ADMIN) ===" . PHP_EOL;

$routesToTest = [
    // [Role, Route, Deskripsi]
    ['guest', '/', 'Beranda Penyewa (Guest)'],
    ['guest', '/lapangan', 'Katalog Lapangan (Guest)'],
    ['guest', '/faq', 'FAQ Penyewa (Guest)'],
    ['penyewa', '/pesanan', 'Riwayat Pesanan Penyewa (Auth)'],
    ['petugas', '/petugas/kalender', 'Kalender Petugas (Auth)'],
    ['petugas', '/petugas/booking', 'Daftar Booking Petugas (Auth)'],
    ['petugas', '/petugas/scan', 'Scan E-Ticket Petugas (Auth)'],
    ['admin', '/admin/lapangan', 'Manajemen Lapangan Admin (Auth)'],
    ['admin', '/admin/rekap', 'Rekap Pendapatan Admin (Auth)'],
    ['admin', '/admin/audit', 'Audit Log Admin (Auth)'],
    ['admin', '/admin/pengguna', 'Manajemen Pengguna Admin (Auth)'],
];

$adminUser = User::where('role', 'admin')->first();
$petugasUser = User::where('role', 'petugas')->first();
$penyewaUser = User::where('role', 'penyewa')->first();

foreach ($routesToTest as [$role, $uri, $desc]) {
    if ($role === 'admin') {
        Auth::login($adminUser);
    } elseif ($role === 'petugas') {
        Auth::login($petugasUser);
    } elseif ($role === 'penyewa') {
        Auth::login($penyewaUser);
    } else {
        Auth::logout();
    }

    $request = Request::create($uri, 'GET');
    $response = $app->handle($request);
    $status = $response->getStatusCode();

    if ($status === 200) {
        echo "[OK 200] {$desc} -> Normal & Aman." . PHP_EOL;
    } elseif (in_array($status, [301, 302])) {
        echo "[REDIRECT {$status}] {$desc} -> Diarahkan ke: " . $response->headers->get('Location') . PHP_EOL;
    } else {
        echo "[ERROR {$status}] {$desc} -> GAGAL!" . PHP_EOL;
    }
}

echo PHP_EOL . "=== VERIFIKASI SELESAI ===" . PHP_EOL;
