<?php

namespace App\Mail;

use App\Models\Booking;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class TerimaKasihOfflineMail extends Mailable
{
    use Queueable, SerializesModels;

    public Booking $booking;
    public string $reviewUrl;

    public function __construct(Booking $booking)
    {
        $this->booking = $booking;
        $this->reviewUrl = url("/lapangan/{$booking->lapangan_id}/ulasan");
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            from: new Address(config('mail.from.address', 'garesvenue@gmail.com'), 'Garés'),
            subject: "Terima Kasih Telah Bermain di {$this->booking->lapangan->nama_gor} — Garés",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.terima-kasih-offline',
        );
    }

    public function attachments(): array
    {
        return [];
    }
}
