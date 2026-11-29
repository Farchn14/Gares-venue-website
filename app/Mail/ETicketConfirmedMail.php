<?php

namespace App\Mail;

use App\Models\Booking;
use App\Services\BarcodeService;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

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
        return [];
    }
}
