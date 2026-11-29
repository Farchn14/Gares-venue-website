<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Tarif extends Model
{
    use HasFactory;

    protected $table = 'tarif';

    public const HARI_WEEKDAY = 'weekday';
    public const HARI_WEEKEND = 'weekend';

    public const WAKTU_SIANG = 'siang';
    public const WAKTU_MALAM = 'malam';

    protected $fillable = [
        'lapangan_id',
        'jenis_hari',
        'jenis_waktu',
        'harga',
    ];

    protected function casts(): array
    {
        return [
            'harga' => 'decimal:2',
        ];
    }

    /**
     * Relasi ke lapangan pemilik tarif ini.
     */
    public function lapangan(): BelongsTo
    {
        return $this->belongsTo(Lapangan::class, 'lapangan_id');
    }
}
