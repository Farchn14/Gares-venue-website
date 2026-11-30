<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class VerifikasiDuaLangkahMail extends Mailable
{
    use Queueable, SerializesModels;

    public User $user;
    public string $otp;

    public function __construct(User $user, string $otp)
    {
        $this->user = $user;
        $this->otp = $otp;
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            from: new Address(config('mail.from.address', 'garesvenue@gmail.com'), 'Garés'),
            subject: "Kode Verifikasi Akun Garés — {$this->otp}",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.verifikasi-otp',
        );
    }

    public function attachments(): array
    {
        return [];
    }
}
