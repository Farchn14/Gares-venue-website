<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class SambutanLoginMail extends Mailable
{
    use Queueable, SerializesModels;

    public User $user;
    public string $waktuLogin;
    public string $ipAddress;

    public function __construct(User $user, string $ipAddress = '')
    {
        $this->user = $user;
        $this->waktuLogin = \Carbon\Carbon::now('Asia/Jakarta')->locale('id')->isoFormat('dddd, D MMMM Y - HH:mm') . ' WIB';
        $this->ipAddress = $ipAddress ?: '127.0.0.1';
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            from: new Address(config('mail.from.address', 'garesvenue@gmail.com'), 'Garés'),
            subject: "Pemberitahuan Masuk Akun Garés — {$this->user->nama}",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.sambutan-login',
        );
    }

    public function attachments(): array
    {
        return [];
    }
}
