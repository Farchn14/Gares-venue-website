<?php

namespace App\Console\Commands;

use App\Services\BrevoMailService;
use Illuminate\Console\Command;

class TestBrevoEmail extends Command
{
    protected $signature = 'gares:test-email {email : Alamat email tujuan pengujian}';
    protected $description = 'Kirim email pengujian melalui Brevo Transactional API';

    public function handle(BrevoMailService $brevoMail): int
    {
        $email = (string) $this->argument('email');

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->error('Alamat email tujuan tidak valid.');

            return self::FAILURE;
        }

        $terkirim = $brevoMail->sendHtml(
            $email,
            'Pengujian email Garés',
            '<p>Ini adalah email pengujian koneksi Brevo untuk Garés.</p><p>Jika email ini diterima, konfigurasi pengiriman HTTPS telah aktif.</p>',
        );
        $hasil = $brevoMail->lastDelivery();

        if ($terkirim) {
            $this->info('Email Brevo berhasil dikirim. HTTP ' . $hasil['status'] . '; messageId: ' . ($hasil['message_id'] ?? '-'));
            $this->line('Respons Brevo: ' . json_encode($hasil['response'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

            return self::SUCCESS;
        }

        $this->error('Email Brevo gagal dikirim. HTTP ' . ($hasil['status'] ?? '-') . '; error: ' . ($hasil['error'] ?? '-'));
        $this->line('Respons Brevo: ' . json_encode($hasil['response'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

        return self::FAILURE;
    }
}
