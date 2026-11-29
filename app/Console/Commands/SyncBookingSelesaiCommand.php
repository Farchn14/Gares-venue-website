<?php

namespace App\Console\Commands;

use App\Models\AuditLog;
use App\Models\Booking;
use Illuminate\Console\Command;

class SyncBookingSelesaiCommand extends Command
{
    protected $signature = 'booking:sync-selesai';
    protected $description = 'Sinkronisasi status booking terkonfirmasi menjadi selesai jika sesi berakhir, atau hangus jika sesi/hari lewat tanpa scan';

    public function handle(): int
    {
        $updatedCount = Booking::syncStatusSelesai();

        if ($updatedCount > 0) {
            AuditLog::catat(
                null,
                'sistem',
                'SYNC_SESI_SELESAI',
                "Sistem memperbarui otomatis {$updatedCount} pesanan menjadi selesai/hangus karena sesi sewa telah berakhir."
            );
        }

        $this->info("Berhasil menyinkronkan {$updatedCount} pesanan selesai/hangus.");
        return Command::SUCCESS;
    }
}
