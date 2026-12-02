<?php

namespace App\Services;

use App\Models\Booking;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class ETicketMailService
{
    public function __construct(private readonly BrevoMailService $brevoMail)
    {
    }

    /**
     * Kirim E-Ticket sekali per booking. Marker cache dibatalkan saat Brevo gagal
     * agar pengiriman dapat dicoba kembali tanpa membuat tiket duplikat.
     */
    public function send(Booking $booking): bool
    {
        if (blank($booking->email_pemesan)) {
            return false;
        }

        $cacheKey = 'eticket_paid_sent_' . $booking->id;
        if (!Cache::add($cacheKey, true, now()->addDays(7))) {
            Log::info('Pengiriman E-Ticket dilewati karena sudah terkirim.', ['booking_id' => $booking->id]);

            return false;
        }

        try {
            $booking->loadMissing(['lapangan.jenisLapangan', 'user']);
            $code = $booking->kode_e_ticket ?: $booking->kode_booking;
            $qrCodeUrl = BarcodeService::getQrCodeUrl($code, 260);
            $attachments = $this->buildPdfAttachment($booking, $code, $qrCodeUrl);

            $sent = $this->brevoMail->sendView(
                $booking->email_pemesan,
                "E-Ticket Garés — {$code}",
                'emails.e-ticket-confirmed',
                [
                    'booking' => $booking,
                    'qrCodeUrl' => $qrCodeUrl,
                    'barcodeImageUrl' => BarcodeService::getCode128ImageUrl($code),
                ],
                $attachments,
            );

            if ($sent) {
                return true;
            }
        } catch (\Throwable $e) {
            Log::warning('Gagal menyiapkan E-Ticket untuk Brevo.', [
                'booking_id' => $booking->id,
                'error' => $e->getMessage(),
            ]);
        }

        Cache::forget($cacheKey);

        return false;
    }

    private function buildPdfAttachment(Booking $booking, string $code, string $qrCodeUrl): array
    {
        try {
            $barcodeSvg = BarcodeService::getCode128Svg($code, 65, 2);
            $pdf = Pdf::loadView('penyewa.e-ticket-pdf', compact('booking', 'barcodeSvg', 'qrCodeUrl'))
                ->setOption(['isRemoteEnabled' => true, 'isHtml5ParserEnabled' => true])
                ->setPaper('a4', 'portrait');

            return [[
                'name' => 'E-Ticket-' . $code . '.pdf',
                'content' => base64_encode($pdf->output()),
            ]];
        } catch (\Throwable $e) {
            Log::warning('Gagal membuat lampiran PDF E-Ticket.', [
                'booking_id' => $booking->id,
                'error' => $e->getMessage(),
            ]);

            return [];
        }
    }
}
