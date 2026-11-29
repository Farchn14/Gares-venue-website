<?php

require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use App\Models\User;

echo "=== MEMULAI PEMBERSIHAN DATA DUMMY TIDB ===" . PHP_EOL;

// 1. Matikan Foreign Key Checks sementara untuk pembersihan bersih & aman
DB::statement('SET FOREIGN_KEY_CHECKS = 0');

// 2. Kosongkan tabel transaksi booking
$bookingCountBefore = DB::table('booking')->count();
DB::table('booking')->truncate();
echo "-> Tabel 'booking': {$bookingCountBefore} baris berhasil dikosongkan (0 baris tersisa)." . PHP_EOL;

// 3. Kosongkan tabel audit_log
$auditCountBefore = DB::table('audit_log')->count();
DB::table('audit_log')->truncate();
echo "-> Tabel 'audit_log': {$auditCountBefore} baris berhasil dikosongkan (0 baris tersisa)." . PHP_EOL;

// 4. Bersihkan user dummy pengujian, pertahankan akun Admin, Petugas, Penyewa Seeder Inti, dan Akun Pribadi OAuth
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

$deletedUsers = DB::table('users')
    ->whereNotIn('email', $whitelistEmails)
    ->where('role', 'penyewa')
    ->delete();

echo "-> Tabel 'users': {$deletedUsers} akun penyewa dummy/pengujian otomatis berhasil dibersihkan." . PHP_EOL;

// 5. Pastikan Akun Admin Aktif & Password Valid
$admin = User::where('role', User::ROLE_ADMIN)->first();
if (!$admin) {
    $admin = User::create([
        'nama' => 'Admin Utama Garés',
        'username' => 'admin',
        'email' => 'admin@gares.id',
        'email_verified_at' => now(),
        'no_hp' => '081122334455',
        'password' => Hash::make('password'),
        'role' => User::ROLE_ADMIN,
    ]);
    echo "-> Akun Admin baru berhasil dibuat (username: admin, email: admin@gares.id, password: password)." . PHP_EOL;
} else {
    // Pastikan username, role, dan password terstandarisasi
    $admin->password = Hash::make('password');
    $admin->save();
    echo "-> Akun Admin siap digunakan (username: {$admin->username}, email: {$admin->email}, password: password)." . PHP_EOL;
}

// 6. Hidupkan kembali Foreign Key Checks
DB::statement('SET FOREIGN_KEY_CHECKS = 1');

echo PHP_EOL . "=== STATUS TERKINI 6 TABEL INTI TIDB ===" . PHP_EOL;
$tables = ['users', 'jenis_lapangan', 'lapangan', 'tarif', 'booking', 'audit_log'];
foreach ($tables as $t) {
    echo str_pad($t, 16) . ': ' . DB::table($t)->count() . ' baris' . PHP_EOL;
}

echo PHP_EOL . "=== DAFTAR USER AKTIF TERSEDIA ===" . PHP_EOL;
foreach (DB::table('users')->orderBy('role')->orderBy('id')->get() as $u) {
    echo "[{$u->role}] ID: {$u->id} | {$u->nama} | username: {$u->username} | email: {$u->email} | gor: " . ($u->gor_kode ?: '-') . PHP_EOL;
}

echo PHP_EOL . "=== PEMBERSIHAN SELESAI DENGAN SUKSES ===" . PHP_EOL;
