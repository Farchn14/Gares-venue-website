<?php

namespace App\Mail;

use App\Models\Booking;
use App\Services\BarcodeService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class ETicketConfirmedMail extends Mailable
{
    use Queueable, SerializesModels;

    public Booking $booking;
    public string $qrCodeUrl;
    public string $barcodeSvg;

    public function __construct(Booking $booking)
    {
        $this->booking = $booking;
        $code = $booking->kode_e_ticket ?: $booking->kode_booking;
        $this->qrCodeUrl = BarcodeService::getQrCodeUrl($code, 260);
        $this->barcodeSvg = BarcodeService::getCode128Svg($code, 65, 2);
    }

    public function envelope(): Envelope
    {
        $kode = $this->booking->kode_e_ticket ?: $this->booking->kode_booking;
        return new Envelope(
            from: new Address(config('mail.from.address', 'garesvenue@gmail.com'), 'Garés'),
            subject: "E-Ticket Resmi Garés — {$kode} ({$this->booking->lapangan->nama_gor})",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.e-ticket-confirmed',
        );
    }

    public function attachments(): array
    {
        try {
            $booking = $this->booking;
            $booking->loadMissing(['lapangan.jenisLapangan', 'user']);
            $code = $booking->kode_e_ticket ?: $booking->kode_booking;
            $barcodeSvg = $this->barcodeSvg;
            $qrCodeUrl = $this->qrCodeUrl;

            $pdf = Pdf::loadView('penyewa.e-ticket-pdf', compact('booking', 'barcodeSvg', 'qrCodeUrl'))
                ->setOption(['isRemoteEnabled' => true, 'isHtml5ParserEnabled' => true])
                ->setPaper('a4', 'portrait');

            return [
                Attachment::fromData(
                    fn () => $pdf->output(),
                    'E-Ticket-' . $code . '.pdf'
                )->withMime('application/pdf'),
            ];
        } catch (\Throwable $e) {
            Log::warning("Gagal melampirkan file PDF E-Ticket pada email: " . $e->getMessage());
            return [];
        }
    }
}
