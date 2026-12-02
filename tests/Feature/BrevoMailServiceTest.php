<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Lapangan;
use App\Services\BrevoMailService;
use App\Services\ETicketMailService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class BrevoMailServiceTest extends TestCase
{
    public function test_mengirim_template_blade_dengan_payload_brevo_yang_lengkap(): void
    {
        config([
            'services.brevo.key' => 'brevo-test-key',
            'mail.from.address' => 'garesvenue@gmail.com',
            'mail.from.name' => 'Garés Venue',
        ]);

        Http::fake([
            'https://api.brevo.com/v3/smtp/email' => Http::response([], 201),
        ]);

        $user = (object) ['nama' => 'Penyewa Uji'];

        $terkirim = app(BrevoMailService::class)->sendView(
            'penyewa@example.test',
            'Kode verifikasi akun Garés',
            'emails.verifikasi-otp',
            compact('user') + ['otp' => '123456'],
        );

        $this->assertTrue($terkirim);

        Http::assertSent(function ($request): bool {
            $payload = $request->data();

            return $request->url() === 'https://api.brevo.com/v3/smtp/email'
                && $request->hasHeader('api-key', 'brevo-test-key')
                && data_get($payload, 'sender.email') === 'garesvenue@gmail.com'
                && data_get($payload, 'sender.name') === 'Garés Venue'
                && data_get($payload, 'replyTo.email') === 'garesvenue@gmail.com'
                && data_get($payload, 'to.0.email') === 'penyewa@example.test'
                && filled(data_get($payload, 'htmlContent'))
                && filled(data_get($payload, 'textContent'));
        });
    }

    public function test_kegagalan_brevo_tidak_melempar_error_ke_alur_aplikasi(): void
    {
        config(['services.brevo.key' => 'brevo-test-key']);
        Http::fake(fn () => throw new \RuntimeException('Jaringan tidak tersedia'));

        $service = app(BrevoMailService::class);
        $terkirim = $service->sendHtml(
            'penyewa@example.test',
            'Pesan Garés',
            '<p>Pesan pengujian</p>',
        );

        $this->assertFalse($terkirim);
    }

    public function test_merekam_message_id_brevo_dan_menerima_reply_to_khusus(): void
    {
        config([
            'services.brevo.key' => 'brevo-test-key',
            'mail.from.address' => 'garesvenue@gmail.com',
            'mail.from.name' => 'Garés Venue',
        ]);
        Http::fake(['https://api.brevo.com/v3/smtp/email' => Http::response(['messageId' => 'brevo-123'], 201)]);

        $service = app(BrevoMailService::class);
        $terkirim = $service->sendHtml(
            'admin@example.test',
            'Laporan masalah Garés',
            '<p>Laporan pengujian</p>',
            [],
            ['email' => 'pelapor@example.test', 'name' => 'Pelapor Garés'],
        );

        $this->assertTrue($terkirim);
        $this->assertSame('brevo-123', $service->lastDelivery()['message_id']);
        Http::assertSent(fn ($request) => data_get($request->data(), 'sender.email') === 'garesvenue@gmail.com'
            && data_get($request->data(), 'sender.name') === 'Garés Venue'
            && data_get($request->data(), 'replyTo.email') === 'pelapor@example.test'
            && data_get($request->data(), 'replyTo.name') === 'Pelapor Garés');
    }

    public function test_reply_to_without_name_uses_official_display_name_without_changing_sender(): void
    {
        config([
            'services.brevo.key' => 'brevo-test-key',
            'mail.from.address' => 'garesvenue@gmail.com',
            'mail.from.name' => 'Garés Venue',
        ]);
        Http::fake(['https://api.brevo.com/v3/smtp/email' => Http::response(['messageId' => 'brevo-456'], 201)]);

        $terkirim = app(BrevoMailService::class)->sendHtml(
            'admin@example.test',
            'Laporan masalah Garés',
            '<p>Laporan pengujian</p>',
            [],
            ['email' => 'pelapor@example.test'],
        );

        $this->assertTrue($terkirim);
        Http::assertSent(fn ($request) => data_get($request->data(), 'sender.email') === 'garesvenue@gmail.com'
            && data_get($request->data(), 'sender.name') === 'Garés Venue'
            && data_get($request->data(), 'replyTo.email') === 'pelapor@example.test'
            && data_get($request->data(), 'replyTo.name') === 'Garés Venue');
    }

    public function test_command_pengujian_brevo_melaporkan_message_id(): void
    {
        config(['services.brevo.key' => 'brevo-test-key']);
        Http::fake(['https://api.brevo.com/v3/smtp/email' => Http::response(['messageId' => 'brevo-command-123'], 201)]);

        $this->artisan('gares:test-email', ['email' => 'penerima@example.test'])
            ->expectsOutputToContain('brevo-command-123')
            ->assertExitCode(0);
    }

    public function test_e_ticket_hanya_dikirim_sekali_untuk_booking_yang_sama(): void
    {
        config(['services.brevo.key' => 'brevo-test-key']);
        Http::fake(['https://api.brevo.com/v3/smtp/email' => Http::response(['messageId' => 'eticket-123'], 201)]);
        Cache::forget('eticket_paid_sent_987');

        $lapangan = new Lapangan(['nama_gor' => 'GOR Uji', 'nama_court' => 'Court 1']);
        $booking = new Booking([
            'id' => 987,
            'kode_booking' => 'GRS-UJI-001',
            'kode_e_ticket' => 'ETK-UJI-001',
            'nama_pemesan' => 'Penyewa Uji',
            'email_pemesan' => 'penyewa@example.test',
            'tanggal' => '2026-12-05',
            'jam_mulai' => '10:00:00',
            'jam_selesai' => '11:00:00',
            'total_harga' => 100000,
        ]);
        $booking->id = 987;
        $booking->setRelation('lapangan', $lapangan);

        $service = app(ETicketMailService::class);
        $this->assertTrue($service->send($booking));
        $this->assertFalse($service->send($booking));

        Http::assertSentCount(1);
    }
}
