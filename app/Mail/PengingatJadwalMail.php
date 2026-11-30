<?php

namespace App\Mail;

use App\Models\Booking;
use App\Services\BarcodeService;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class PengingatJadwalMail extends Mailable
{
    use Queueable, SerializesModels;

    public Booking $booking;
    public string $tipePengingat; // 'h1' atau 'hari_h'
    public string $qrCodeUrl;

    public function __construct(Booking $booking, string $tipePengingat = 'hari_h')
    {
        $this->booking = $booking;
        $this->tipePengingat = $tipePengingat;
        $code = $booking->kode_e_ticket ?: $booking->kode_booking;
        $this->qrCodeUrl = BarcodeService::getQrCodeUrl($code, 220);
    }

    public function envelope(): Envelope
    {
        $label = $this->tipePengingat === 'h1' ? 'Besok (H-1)' : 'Hari Ini (Segera Dimulai)';
        return new Envelope(
            from: new Address(config('mail.from.address', 'garesvenue@gmail.com'), 'Garés'),
            subject: "Pengingat Jadwal Lapangan {$label} — {$this->booking->lapangan->nama_court} ({$this->booking->lapangan->nama_gor})",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.pengingat-jadwal',
        );
    }

    public function attachments(): array
    {
        return [];
    }
}
