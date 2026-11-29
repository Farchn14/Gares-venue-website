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
        'reminder_h1_sent_at',
        'reminder_session_sent_at',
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
            'reminder_h1_sent_at' => 'datetime',
            'reminder_session_sent_at' => 'datetime',
            'rating' => 'integer',
        ];
    }

    /**
     * Sinkronisasi otomatis: ubah booking terkonfirmasi menjadi selesai jika sesi telah berakhir (Asia/Jakarta),
     * atau hangus jika sesi/hari terlewati tanpa scan.
     */
    public static function syncStatusSelesai(): int
    {
        $now = \Carbon\Carbon::now('Asia/Jakarta');
        $currentDate = $now->toDateString();
        $currentTime = $now->format('H:i:s');

        // 1. Booking terkonfirmasi yang sudah di-scan ATAU tipe booking offline,
        // yang sesi sewanya (tanggal + jam_selesai) telah terlewati -> ubah menjadi SELESAI
        $updatedSelesai = self::where('status_booking', self::STATUS_TERKONFIRMASI)
            ->where(function ($q) use ($currentDate, $currentTime) {
                $q->where('tanggal', '<', $currentDate)
                  ->orWhere(function ($q2) use ($currentDate, $currentTime) {
                      $q2->where('tanggal', $currentDate)
                         ->where('jam_selesai', '<=', $currentTime);
                  });
            })
            ->where(function ($q) {
                $q->whereNotNull('scanned_at')
                  ->orWhere('tipe_booking', self::TIPE_OFFLINE);
            })
            ->update(['status_booking' => self::STATUS_SELESAI]);

        // 2. Booking online terkonfirmasi yang TIDAK di-scan sama sekali sampai hari H / sesi sewa lewat -> HANGUS
        $updatedHangus = self::where('status_booking', self::STATUS_TERKONFIRMASI)
            ->where('tipe_booking', self::TIPE_ONLINE)
            ->whereNull('scanned_at')
            ->where(function ($q) use ($currentDate, $currentTime) {
                $q->where('tanggal', '<', $currentDate)
                  ->orWhere(function ($q2) use ($currentDate, $currentTime) {
                      $q2->where('tanggal', $currentDate)
                         ->where('jam_selesai', '<=', $currentTime);
                  });
            })
            ->update(['status_booking' => self::STATUS_HANGUS]);

        return $updatedSelesai + $updatedHangus;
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
