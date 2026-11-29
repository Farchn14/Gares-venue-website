<?php

namespace Database\Seeders;

use App\Models\JenisLapangan;
use Illuminate\Database\Seeder;

class JenisLapanganSeeder extends Seeder
{
    public function run(): void
    {
        $kategoriList = [
            [
                'nama' => 'Badminton',
                'ikon' => 'ri-shuttlecock-line',
                'deskripsi' => 'Lapangan bulu tangkis standar BWF dengan karpet vinyl atau lantai kayu parket interlock.',
            ],
            [
                'nama' => 'Futsal',
                'ikon' => 'ri-football-line',
                'deskripsi' => 'Lapangan futsal standar nasional dengan rumput sintetis berkualitas atau vinyl lentur.',
            ],
            [
                'nama' => 'Basket',
                'ikon' => 'ri-basketball-line',
                'deskripsi' => 'Lapangan basket full-court atau 3x3 dengan lantai maple parquet dan ring hidrolik.',
            ],
            [
                'nama' => 'Tenis Lapangan',
                'ikon' => 'ri-tennis-line',
                'deskripsi' => 'Lapangan tenis outdoor hard court atau indoor berstandar turnamen ITF.',
            ],
            [
                'nama' => 'Mini Soccer',
                'ikon' => 'ri-football-fill',
                'deskripsi' => 'Lapangan mini soccer 7 vs 7 dengan rumput sintetis monofilamen dan sistem drainase prima.',
            ],
            [
                'nama' => 'Padel Tenis',
                'ikon' => 'ri-ping-pong-line',
                'deskripsi' => 'Lapangan padel panoramik modern dengan kaca tempered dan karpet monofilamen.',
            ],
        ];

        foreach ($kategoriList as $kat) {
            JenisLapangan::firstOrCreate(['nama' => $kat['nama']], $kat);
        }
    }
}
