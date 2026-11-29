<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $table = 'users';

    public const ROLE_PENYEWA = 'penyewa';
    public const ROLE_PETUGAS = 'petugas';
    public const ROLE_ADMIN = 'admin';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'nama',
        'username',
        'email',
        'email_verified_at',
        'email_otp',
        'phone_otp',
        'otp_expires_at',
        'phone_verified_at',
        'no_hp',
        'password',
        'role',
        'gor_kode',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'email_otp',
        'phone_otp',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'phone_verified_at' => 'datetime',
            'otp_expires_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /**
     * Cek apakah akun penyewa telah menyelesaikan verifikasi 2-langkah.
     */
    public function isFullyVerified(): bool
    {
        // Admin & Petugas otomatis terverifikasi
        if ($this->isAdmin() || $this->isPetugas()) {
            return true;
        }

        // Penyewa harus memiliki email_verified_at dan phone_verified_at
        return !is_null($this->email_verified_at) && !is_null($this->phone_verified_at);
    }

    /**
     * Alias agar $user->name kompatibel dengan bawaan Laravel.
     */
    public function getNameAttribute(): string
    {
        return $this->nama ?? '';
    }

    public function setNameAttribute(string $value): void
    {
        $this->attributes['nama'] = $value;
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    public function isPetugas(): bool
    {
        return $this->role === self::ROLE_PETUGAS;
    }

    public function isPenyewa(): bool
    {
        return $this->role === self::ROLE_PENYEWA;
    }

    /**
     * Relasi ke booking yang dibuat sebagai penyewa.
     */
    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class, 'user_id');
    }

    /**
     * Relasi ke booking yang ditangani petugas (booking offline / scan).
     */
    public function petugasBookings(): HasMany
    {
        return $this->hasMany(Booking::class, 'petugas_id');
    }

    /**
     * Relasi ke lapangan/court berdasarkan gor_kode untuk petugas.
     */
    public function lapanganGor(): HasMany
    {
        return $this->hasMany(Lapangan::class, 'gor_kode', 'gor_kode');
    }

    /**
     * Relasi ke audit log yang dilakukan user ini.
     */
    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class, 'user_id');
    }
}
