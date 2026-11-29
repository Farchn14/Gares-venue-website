<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Booking extends Model
{
    use HasFactory;

    protected $table = 'booking';

    public const TIPE_ONLINE = 'online';
    public const TIPE_OFFLINE = 'offline';

    public const STATUS_BAYAR_KERANJANG = 'keranjang';
    public const STATUS_BAYAR_BELUM = 'belum_bayar';
    public const STATUS_BAYAR_LUNAS = 'lunas';
    public const STATUS_BAYAR_REFUND = 'refund';

    public const STATUS_DRAFT = 'draft';
    public const STATUS_MENUNGGU = 'menunggu';
    public const STATUS_TERKONFIRMASI = 'terkonfirmasi';
    public const STATUS_SELESAI = 'selesai';
    public const STATUS_DIBATALKAN = 'dibatalkan';
    public const STATUS_HANGUS = 'hangus';

    protected $fillable = [
        'kode_booking',
        'kode_e_ticket',
        'user_id',
        'petugas_id',
        'lapangan_id',
        'tipe_booking',
        'nama_pemesan',
        'email_pemesan',
        'no_hp_pemesan',
        'tanggal',
        'jam_mulai',
        'jam_selesai',
        'total_harga',
        'metode_pembayaran',
        'status_bayar',
        'status_booking',
        'batas_reject_at',
        'scanned_at',
        'rating',
        'ulasan',
        'catatan',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'total_harga' => 'decimal:2',
            'batas_reject_at' => 'datetime',
            'scanned_at' => 'datetime',
            'rating' => 'integer',
        ];
    }

    /**
     * Relasi ke pengguna penyewa (jika booking online).
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Relasi ke petugas yang menangani booking / scan tiket.
     */
    public function petugas(): BelongsTo
    {
        return $this->belongsTo(User::class, 'petugas_id');
    }

    /**
     * Relasi ke lapangan/court yang dibooking.
     */
    public function lapangan(): BelongsTo
    {
        return $this->belongsTo(Lapangan::class, 'lapangan_id');
    }
}
