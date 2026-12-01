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
        'foto_gor_galeri',
        'foto_court',
        'foto_court_galeri',
        'cabang_olahraga',
        'deskripsi',
        'aturan_venue',
        'catatan',
        'fasilitas',
        'tipe_area',
        'jenis_lantai',
        'luas_court',
        'jam_buka',
        'jam_tutup',
        'jam_buka_weekday',
        'jam_tutup_weekday',
        'jam_buka_weekend',
        'jam_tutup_weekend',
        'jam_mulai_lampu',
        'durasi_menit',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'fasilitas' => 'array',
            'foto_gor_galeri' => 'array',
            'foto_court_galeri' => 'array',
            'cabang_olahraga' => 'array',
            'durasi_menit' => 'integer',
        ];
    }

    /**
     * Mendapatkan seluruh foto GOR untuk preview galeri (minimal 3, maksimal 5 foto).
     */
    public function getDaftarFotoGorAttribute(): array
    {
        $photos = is_array($this->foto_gor_galeri) ? array_filter($this->foto_gor_galeri) : [];
        if (empty($photos)) {
            if ($this->foto_thumbnail) {
                $photos[] = $this->foto_thumbnail;
            }
            if ($this->foto_court && !in_array($this->foto_court, $photos)) {
                $photos[] = $this->foto_court;
            }
        }
        return array_values($photos);
    }

    /**
     * Mendapatkan seluruh foto spesifik court (minimal 1, maksimal 3 foto).
     */
    public function getDaftarFotoCourtAttribute(): array
    {
        $photos = is_array($this->foto_court_galeri) ? array_filter($this->foto_court_galeri) : [];
        if (empty($photos)) {
            if ($this->foto_court) {
                $photos[] = $this->foto_court;
            } elseif ($this->foto_thumbnail) {
                $photos[] = $this->foto_thumbnail;
            }
        }
        return array_values($photos);
    }

    /**
     * Mendapatkan daftar seluruh cabang olahraga yang tersedia di GOR/court ini.
     * Menggabungkan cabang_olahraga (array) dengan nama dari relasi jenisLapangan.
     */
    public function getDaftarCabangOlahragaAttribute(): array
    {
        $list = is_array($this->cabang_olahraga) ? $this->cabang_olahraga : [];
        if ($this->relationLoaded('jenisLapangan') && $this->jenisLapangan) {
            $list[] = $this->jenisLapangan->nama;
        } elseif ($this->jenis_lapangan_id) {
            $jl = $this->jenisLapangan;
            if ($jl) {
                $list[] = $jl->nama;
            }
        }
        if ($this->relationLoaded('courtsInGor')) {
            foreach ($this->courtsInGor as $court) {
                if ($court->relationLoaded('jenisLapangan') && $court->jenisLapangan) {
                    $list[] = $court->jenisLapangan->nama;
                }
                if (is_array($court->cabang_olahraga)) {
                    $list = array_merge($list, $court->cabang_olahraga);
                }
            }
        }
        return array_values(array_unique(array_filter($list)));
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

    public function courtsInGor(): HasMany
    {
        return $this->hasMany(self::class, 'gor_kode', 'gor_kode');
    }

    /**
     * Mengambil tarif berdasarkan jenis hari dan jenis waktu.
     */
    public function getTarif(string $jenisHari, string $jenisWaktu): ?Tarif
    {
        if ($this->relationLoaded('tarif')) {
            return $this->tarif->first(fn (Tarif $tarif) => $tarif->jenis_hari === $jenisHari && $tarif->jenis_waktu === $jenisWaktu);
        }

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
