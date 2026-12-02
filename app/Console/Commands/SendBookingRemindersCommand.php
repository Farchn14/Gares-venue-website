<?php

namespace App\Console\Commands;

use App\Models\AuditLog;
use App\Models\Booking;
use App\Services\BarcodeService;
use App\Services\BrevoMailService;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

class SendBookingRemindersCommand extends Command
{
    protected $signature = 'booking:send-reminders';
    protected $description = 'Kirim email pengingat jadwal (H-1 dan 60-90 menit sebelum jam sesi) untuk booking terkonfirmasi';

    public function handle(): int
    {
        $now = Carbon::now('Asia/Jakarta');
        $today = $now->toDateString();
        $tomorrow = $now->copy()->addDay()->toDateString();
        $currentTime = $now->format('H:i:s');
        $in60Min = $now->copy()->addMinutes(60)->format('H:i:s');
        $in90Min = $now->copy()->addMinutes(90)->format('H:i:s');

        $sentH1 = 0;
        $sentHariH = 0;

        // 1. Pengingat H-1 (Booking besok yang belum dikirimi pengingat H-1)
        $h1Bookings = Booking::with('lapangan')
            ->where('status_booking', Booking::STATUS_TERKONFIRMASI)
            ->where('status_bayar', Booking::STATUS_BAYAR_LUNAS)
            ->where('tanggal', $tomorrow)
            ->whereNull('reminder_h1_sent_at')
            ->whereNotNull('email_pemesan')
            ->get();

        foreach ($h1Bookings as $booking) {
            if (!Cache::add('eticket_reminder_sent_' . $booking->id, true, now()->addDays(7))) {
                continue;
            }

            if (app(BrevoMailService::class)->sendView(
                $booking->email_pemesan,
                "Pengingat jadwal bermain besok — {$booking->lapangan->nama_court}",
                'emails.pengingat-jadwal',
                [
                    'booking' => $booking,
                    'tipePengingat' => 'h1',
                    'qrCodeUrl' => BarcodeService::getQrCodeUrl($booking->kode_e_ticket ?: $booking->kode_booking, 220),
                ],
            )) {
                $sentH1++;

                AuditLog::catat(
                    $booking->user_id,
                    'sistem',
                    'EMAIL_PENGINGAT_H1',
                    "Email pengingat H-1 berhasil dikirimkan ke {$booking->email_pemesan} untuk booking {$booking->kode_booking}"
                );
            } else {
                Cache::forget('eticket_reminder_sent_' . $booking->id);
            }
        }

        // 2. Pengingat Sesi Hari H (~60-90 menit sebelum jam sesi dimulai)
        $hariHBookings = Booking::with('lapangan')
            ->where('status_booking', Booking::STATUS_TERKONFIRMASI)
            ->where('status_bayar', Booking::STATUS_BAYAR_LUNAS)
            ->where('tanggal', $today)
            ->whereNull('reminder_session_sent_at')
            ->where('jam_mulai', '>=', $currentTime)
            ->where('jam_mulai', '<=', $in90Min)
            ->whereNotNull('email_pemesan')
            ->get();

        foreach ($hariHBookings as $booking) {
            if (!Cache::add('eticket_reminder_sent_' . $booking->id, true, now()->addDays(7))) {
                continue;
            }

            if (app(BrevoMailService::class)->sendView(
                $booking->email_pemesan,
                "Pengingat jadwal bermain Anda — {$booking->lapangan->nama_court}",
                'emails.pengingat-jadwal',
                [
                    'booking' => $booking,
                    'tipePengingat' => 'hari_h',
                    'qrCodeUrl' => BarcodeService::getQrCodeUrl($booking->kode_e_ticket ?: $booking->kode_booking, 220),
                ],
            )) {
                $sentHariH++;

                AuditLog::catat(
                    $booking->user_id,
                    'sistem',
                    'EMAIL_PENGINGAT_SESI',
                    "Email pengingat sesi (~60-90 menit sebelum main) berhasil dikirim ke {$booking->email_pemesan} untuk booking {$booking->kode_booking}"
                );
            } else {
                Cache::forget('eticket_reminder_sent_' . $booking->id);
            }
        }

        $this->info("Pengingat terkirim: H-1 ({$sentH1}), Sesi Hari-H ({$sentHariH})");
        return Command::SUCCESS;
    }
}
