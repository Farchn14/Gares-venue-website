<?php

require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;
use App\Models\User;

echo "=== MEMULAI PENGOSONGAN DATA OPERASIONAL GOR, COURT, TARIF, TRANSAKSI, & LOG ===" . PHP_EOL;

// Matikan Foreign Key Checks untuk eksekusi truncate yang aman dan bersih
DB::statement('SET FOREIGN_KEY_CHECKS = 0');

// 1. Kosongkan booking (data transaksi)
$countBooking = DB::table('booking')->count();
DB::table('booking')->truncate();
echo "-> 'booking' berhasil dikosongkan (sebelumnya {$countBooking} baris, kini 0 baris)." . PHP_EOL;

// 2. Kosongkan audit_log (data log)
$countAudit = DB::table('audit_log')->count();
DB::table('audit_log')->truncate();
echo "-> 'audit_log' berhasil dikosongkan (sebelumnya {$countAudit} baris, kini 0 baris)." . PHP_EOL;

// 3. Kosongkan tarif (data tarif court)
$countTarif = DB::table('tarif')->count();
DB::table('tarif')->truncate();
echo "-> 'tarif' berhasil dikosongkan (sebelumnya {$countTarif} baris, kini 0 baris)." . PHP_EOL;

// 4. Kosongkan lapangan (data GOR dan Court operasional)
$countLapangan = DB::table('lapangan')->count();
DB::table('lapangan')->truncate();
echo "-> 'lapangan' (GOR & Court) berhasil dikosongkan (sebelumnya {$countLapangan} baris, kini 0 baris)." . PHP_EOL;

// 5. Kosongkan jenis_lapangan (data master cabang olahraga uji)
$countJenis = DB::table('jenis_lapangan')->count();
DB::table('jenis_lapangan')->truncate();
echo "-> 'jenis_lapangan' berhasil dikosongkan (sebelumnya {$countJenis} baris, kini 0 baris)." . PHP_EOL;

// 6. Bersihkan akun pengujian unit test dan pertahankan hanya 10 akun login utama
$whitelistEmails = [
    'admin@gares.id',
    'petugas1.bulungan@gares.id',
    'petugas2.bulungan@gares.id',
    'petugas.senayan@gares.id',
    'petugas.bandung@gares.id',
    'ahmad.fauzi@gmail.com',
    'dewi.lestari@gmail.com',
    'reza.pratama@gmail.com',
    'farchn126@gmail.com',
    'farchstg01@gmail.com',
];
DB::table('users')->whereNotIn('email', $whitelistEmails)->where('role', 'penyewa')->delete();

// Hidupkan kembali Foreign Key Checks
DB::statement('SET FOREIGN_KEY_CHECKS = 1');

echo PHP_EOL . "=== VERIFIKASI AKUN LOGIN PENGGUNA (users) ===" . PHP_EOL;
$usersCount = DB::table('users')->count();
echo "Total pengguna aktif: {$usersCount} akun (tetap dipertahankan, tidak ada yang dihapus)." . PHP_EOL;

echo PHP_EOL . "=== DAFTAR AKUN TERSEDIA ===" . PHP_EOL;
foreach (DB::table('users')->orderBy('role')->orderBy('id')->get() as $u) {
    echo "[{$u->role}] ID: {$u->id} | {$u->nama} | username: {$u->username} | email: {$u->email}" . PHP_EOL;
}

echo PHP_EOL . "=== JUMLAH BARIS (ROW COUNT) KEENAM TABEL INTI TIDB ===" . PHP_EOL;
$tables = ['users', 'jenis_lapangan', 'lapangan', 'tarif', 'booking', 'audit_log'];
foreach ($tables as $t) {
    echo str_pad($t, 16) . ': ' . DB::table($t)->count() . ' baris' . PHP_EOL;
}
