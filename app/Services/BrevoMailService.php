<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class BrevoMailService
{
    private const ENDPOINT = 'https://api.brevo.com/v3/smtp/email';

    private array $lastDelivery = [
        'successful' => false,
        'status' => null,
        'message_id' => null,
        'error' => null,
        'response' => null,
    ];

    /**
     * Render template email Blade dan kirimkan melalui Brevo Transactional API.
     * Kegagalan pengiriman sengaja tidak boleh menghambat alur aplikasi.
     */
    public function sendView(string $email, string $subject, string $view, array $data = [], array $attachments = []): bool
    {
        try {
            return $this->sendHtml($email, $subject, view($view, $data)->render(), $attachments);
        } catch (\Throwable $e) {
            Log::warning('Gagal merender template email Brevo.', [
                'view' => $view,
                'email' => $email,
                'error' => $e->getMessage(),
            ]);

            return false;
        }
    }

    /**
     * Kirim HTML yang telah disiapkan ke Brevo, termasuk alternatif teks polos.
     */
    public function sendHtml(
        string $email,
        string $subject,
        string $htmlContent,
        array $attachments = [],
        ?array $replyTo = null,
    ): bool {
        return $this->sendHtmlWithReplyTo($email, $subject, $htmlContent, $attachments, $replyTo);
    }

    /**
     * Kirim HTML dengan reply-to opsional, khususnya untuk laporan dari penyewa.
     */
    public function sendHtmlWithReplyTo(
        string $email,
        string $subject,
        string $htmlContent,
        array $attachments = [],
        ?array $replyTo = null,
    ): bool {
        $this->lastDelivery = [
            'successful' => false,
            'status' => null,
            'message_id' => null,
            'error' => null,
            'response' => null,
        ];

        $apiKey = config('services.brevo.key');
        $sender = [
            'email' => config('mail.from.address'),
            'name' => config('mail.from.name'),
        ];

        if (blank($apiKey)) {
            Log::warning('BREVO_API_KEY kosong; email tidak dikirim.', [
                'email' => $email,
                'subject' => $subject,
            ]);
            $this->lastDelivery['error'] = 'BREVO_API_KEY kosong';

            return false;
        }

        try {
            $payload = [
                'sender' => $sender,
                'replyTo' => $this->resolveReplyTo($replyTo, $sender),
                'to' => [['email' => $email]],
                'subject' => $subject,
                'htmlContent' => $htmlContent,
                'textContent' => $this->plainText($htmlContent),
            ];

            if ($attachments !== []) {
                $payload['attachment'] = $attachments;
            }

            $request = Http::timeout(10)
                ->acceptJson()
                ->withHeaders(['api-key' => $apiKey]);

            if (app()->environment('local')) {
                $request = $request->withoutVerifying();
            }

            $response = $request->post(self::ENDPOINT, $payload);
            $this->lastDelivery['status'] = $response->status();
            $this->lastDelivery['response'] = $response->json() ?: $response->body();

            if ($response->successful()) {
                $this->lastDelivery['successful'] = true;
                $this->lastDelivery['message_id'] = $response->json('messageId');
                Log::info('Email Brevo berhasil dikirim.', [
                    'email' => $email,
                    'subject' => $subject,
                    'status' => $response->status(),
                    'message_id' => $this->lastDelivery['message_id'],
                ]);

                return true;
            }

            $this->lastDelivery['error'] = $response->json('message') ?: $response->body();

            Log::warning('Brevo menolak pengiriman email.', [
                'email' => $email,
                'subject' => $subject,
                'status' => $response->status(),
                'response' => $response->body(),
            ]);
        } catch (\Throwable $e) {
            $this->lastDelivery['error'] = $e->getMessage();
            Log::warning('Gagal menghubungi Brevo Transactional API.', [
                'email' => $email,
                'subject' => $subject,
                'error' => $e->getMessage(),
            ]);
        }

        return false;
    }

    /**
     * Metadata hasil request Brevo terakhir untuk command diagnostik dan logging aman.
     */
    public function lastDelivery(): array
    {
        return $this->lastDelivery;
    }

    private function plainText(string $htmlContent): string
    {
        $text = html_entity_decode(strip_tags($htmlContent), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = preg_replace('/[ \t]+/', ' ', $text) ?? '';
        $text = preg_replace('/\s*\R\s*/u', "\n", $text) ?? '';

        return trim($text);
    }

    /**
     * Reply-to boleh diarahkan ke pelapor yang valid tanpa mengubah sender resmi.
     */
    private function resolveReplyTo(?array $replyTo, array $sender): array
    {
        $email = $replyTo['email'] ?? null;
        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return $sender;
        }

        $name = trim((string) ($replyTo['name'] ?? ''));

        return [
            'email' => $email,
            'name' => $name !== '' ? $name : $sender['name'],
        ];
    }
}
