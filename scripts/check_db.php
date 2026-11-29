<?php

require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;

$tables = ['users', 'jenis_lapangan', 'lapangan', 'tarif', 'booking', 'audit_log'];
echo "=== JUMLAH BARIS SAAT INI ===" . PHP_EOL;
foreach ($tables as $table) {
    echo str_pad($table, 16) . ': ' . DB::table($table)->count() . PHP_EOL;
}

echo PHP_EOL . "=== USERS BY ROLE ===" . PHP_EOL;
foreach (DB::table('users')->select('role', DB::raw('count(*) as total'))->groupBy('role')->get() as $r) {
    echo $r->role . ': ' . $r->total . PHP_EOL;
}

echo PHP_EOL . "=== DAFTAR USER ADMIN & PETUGAS ===" . PHP_EOL;
foreach (DB::table('users')->whereIn('role', ['admin', 'petugas'])->get() as $u) {
    echo "[{$u->role}] ID: {$u->id} | {$u->nama} | username: {$u->username} | email: {$u->email} | gor: {$u->gor_kode}" . PHP_EOL;
}

echo PHP_EOL . "=== DAFTAR PENYEWA (LIMIT 20) ===" . PHP_EOL;
foreach (DB::table('users')->where('role', 'penyewa')->limit(20)->get() as $u) {
    echo "[penyewa] ID: {$u->id} | {$u->nama} | username: {$u->username} | email: {$u->email}" . PHP_EOL;
}

echo PHP_EOL . "=== RINGKASAN DATA LAPANGAN (GOR) ===" . PHP_EOL;
foreach (DB::table('lapangan')->select('gor_kode', 'nama_gor', DB::raw('count(*) as total_court'))->groupBy('gor_kode', 'nama_gor')->get() as $g) {
    echo "[GOR] {$g->gor_kode} - {$g->nama_gor}: {$g->total_court} court" . PHP_EOL;
}

echo PHP_EOL . "=== RINGKASAN STATUS BOOKING ===" . PHP_EOL;
foreach (DB::table('booking')->select('status_booking', 'status_bayar', DB::raw('count(*) as total'))->groupBy('status_booking', 'status_bayar')->get() as $b) {
    echo "status_booking: {$b->status_booking} | status_bayar: {$b->status_bayar} | total: {$b->total}" . PHP_EOL;
}

echo PHP_EOL . "=== RINGKASAN AUDIT LOG (LIMIT 5 TERBARU) ===" . PHP_EOL;
foreach (DB::table('audit_log')->latest('id')->limit(5)->get() as $l) {
    echo "[{$l->created_at}] [{$l->role}] {$l->aksi} : {$l->keterangan}" . PHP_EOL;
}
