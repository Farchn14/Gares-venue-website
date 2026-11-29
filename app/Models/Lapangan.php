<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Lapangan extends Model
{
    use HasFactory;

    protected $table = 'lapangan';

    public const STATUS_AKTIF = 'aktif';
    public const STATUS_MAINTENANCE = 'maintenance';
    public const STATUS_NONAKTIF = 'nonaktif';

    public const AREA_INDOOR = 'Indoor';
    public const AREA_OUTDOOR = 'Outdoor';

    protected $fillable = [
        'gor_kode',
        'nama_gor',
        'nama_court',
        'jenis_lapangan_id',
        'kota',
        'alamat',
        'link_maps',
        'foto_thumbnail',
        'foto_court',
        'deskripsi',
        'aturan_venue',
        'fasilitas',
        'tipe_area',
        'jenis_lantai',
        'luas_court',
        'jam_buka',
        'jam_tutup',
        'jam_mulai_lampu',
        'durasi_menit',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'fasilitas' => 'array',
            'durasi_menit' => 'integer',
        ];
    }

    /**
     * Relasi ke jenis cabang olahraga.
     */
    public function jenisLapangan(): BelongsTo
    {
        return $this->belongsTo(JenisLapangan::class, 'jenis_lapangan_id');
    }

    /**
     * Relasi ke daftar tarif (weekday/weekend & siang/malam).
     */
    public function tarif(): HasMany
    {
        return $this->hasMany(Tarif::class, 'lapangan_id');
    }

    /**
     * Relasi ke seluruh data booking pada lapangan ini.
     */
    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class, 'lapangan_id');
    }

    /**
     * Relasi ke petugas yang mengelola GOR ini.
     */
    public function petugas(): HasMany
    {
        return $this->hasMany(User::class, 'gor_kode', 'gor_kode')
            ->where('role', User::ROLE_PETUGAS);
    }

    /**
     * Mengambil tarif berdasarkan jenis hari dan jenis waktu.
     */
    public function getTarif(string $jenisHari, string $jenisWaktu): ?Tarif
    {
        return $this->tarif()
            ->where('jenis_hari', $jenisHari)
            ->where('jenis_waktu', $jenisWaktu)
            ->first();
    }

    /**
     * Hitung tarif otomatis berdasarkan tanggal dan jam mulai.
     */
    public function hitungTarif(string|Carbon $tanggal, string $jamMulai): ?float
    {
        $carbonTanggal = is_string($tanggal) ? Carbon::parse($tanggal) : $tanggal;
        $jenisHari = $carbonTanggal->isWeekend() ? Tarif::HARI_WEEKEND : Tarif::HARI_WEEKDAY;

        $jamMulaiFormatted = strlen($jamMulai) === 5 ? $jamMulai . ':00' : $jamMulai;
        $jamMulaiLampu = strlen($this->jam_mulai_lampu) === 5 ? $this->jam_mulai_lampu . ':00' : $this->jam_mulai_lampu;

        $jenisWaktu = ($jamMulaiFormatted >= $jamMulaiLampu) ? Tarif::WAKTU_MALAM : Tarif::WAKTU_SIANG;

        $tarif = $this->getTarif($jenisHari, $jenisWaktu);

        return $tarif ? (float) $tarif->harga : null;
    }
}
