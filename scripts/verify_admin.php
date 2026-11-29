<?php

require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\Hash;
use App\Models\User;
use App\Models\Lapangan;

$admin = User::where('role', 'admin')->first();
echo "=== VERIFIKASI AKUN ADMIN ===" . PHP_EOL;
echo "Nama     : " . $admin->nama . PHP_EOL;
echo "Username : " . $admin->username . PHP_EOL;
echo "Email    : " . $admin->email . PHP_EOL;
echo "Role     : " . $admin->role . PHP_EOL;
echo "Password 'password' Valid: " . (Hash::check('password', $admin->password) ? 'YA (Valid)' : 'TIDAK') . PHP_EOL;

echo PHP_EOL . "=== VERIFIKASI KETERHUBUNGAN LAPANGAN & TARIF ===" . PHP_EOL;
foreach (Lapangan::with('tarif', 'jenisLapangan')->get() as $lap) {
    echo "- [Court ID: {$lap->id}] {$lap->nama_gor} ({$lap->gor_kode}) - {$lap->nama_court} | Jenis: {$lap->jenisLapangan->nama} | Total Slot Tarif: " . $lap->tarif->count() . PHP_EOL;
}
