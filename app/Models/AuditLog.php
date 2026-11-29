<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AuditLog extends Model
{
    use HasFactory;

    protected $table = 'audit_log';

    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'role',
        'aksi',
        'keterangan',
        'ip_address',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }

    /**
     * Relasi ke pengguna yang melakukan aksi (jika ada).
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Helper praktis untuk mencatat audit log.
     */
    public static function catat(?int $userId, ?string $role, string $aksi, string $keterangan, ?string $ipAddress = null): self
    {
        return static::create([
            'user_id' => $userId,
            'role' => $role,
            'aksi' => $aksi,
            'keterangan' => $keterangan,
            'ip_address' => $ipAddress,
            'created_at' => now(),
        ]);
    }
}
