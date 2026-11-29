<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class JenisLapangan extends Model
{
    use HasFactory;

    protected $table = 'jenis_lapangan';

    protected $fillable = [
        'nama',
        'ikon',
        'deskripsi',
    ];

    /**
     * Relasi ke seluruh lapangan/court dalam jenis cabang olahraga ini.
     */
    public function lapangan(): HasMany
    {
        return $this->hasMany(Lapangan::class, 'jenis_lapangan_id');
    }
}
