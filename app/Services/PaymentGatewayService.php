<?php

namespace App\Services;

use App\Models\Booking;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class PaymentGatewayService
{
    protected string $mode;
    protected ?string $serverKey;
    protected ?string $clientKey;
    protected bool $isProduction;

    public function __construct()
    {
        $this->mode = config('services.payment.mode', 'simulation');
        $this->serverKey = config('services.midtrans.server_key');
        $this->clientKey = config('services.midtrans.client_key');
        $this->isProduction = (bool) config('services.midtrans.is_production', false);
    }

    public function getMode(): string
    {
        return $this->mode;
    }

    public function isSimulation(): bool
    {
        return $this->mode === 'simulation' || empty($this->serverKey);
    }

    /**
     * Membuat sesi transaksi pembayaran untuk satu atau beberapa booking.
     *
     * @param Collection|array|Booking $bookings
     * @param string $metode
     * @param string|null $customerName
     * @param string|null $customerEmail
     * @return array
     */
    public function createPaymentTransaction($bookings, string $metode = 'qris', ?string $customerName = null, ?string $customerEmail = null): array
    {
        $bookingCollection = $bookings instanceof Collection ? $bookings : collect(is_array($bookings) ? $bookings : [$bookings]);
        $totalAmount = $bookingCollection->sum('total_harga');
        $orderId = 'ORDER-' . strtoupper(Str::random(6)) . '-' . time();
        $bookingIds = $bookingCollection->pluck('id')->filter()->implode(',');

        // 1. Mode Simulasi (Sandbox Garés Interaktif)
        if ($this->isSimulation()) {
            return [
                'mode' => 'simulation',
                'order_id' => $orderId,
                'total_amount' => (float) $totalAmount,
                'metode' => $metode,
                'status' => 'pending',
                'expired_at' => Carbon::now()->addMinutes(30)->toIso8601String(),
                'qr_string' => '00020101021226590014ID.LINKAJA.WWW01189360000000000000000215' . rand(10000000, 99999999) . '5204581253033605802ID5911GARES VENUE6007JAKARTA62070703A016304',
                'va_number' => '8801' . rand(1000000000, 9999999999),
                'snap_token' => 'mock_token_' . Str::random(24),
                'booking_ids' => $bookingIds,
            ];
        }

        // 2. Mode Nyata Midtrans Snap API
        $endpoint = $this->isProduction
            ? 'https://app.midtrans.com/snap/v1/transactions'
            : 'https://app.sandbox.midtrans.com/snap/v1/transactions';

        $items = $bookingCollection->map(function (Booking $b) {
            return [
                'id' => (string) $b->id,
                'price' => (int) $b->total_harga,
                'quantity' => 1,
                'name' => mb_substr($b->lapangan->nama_court ?? 'Sesi Lapangan', 0, 50),
            ];
        })->toArray();

        $payload = [
            'transaction_details' => [
                'order_id' => $orderId,
                'gross_amount' => (int) $totalAmount,
            ],
            // Dikembalikan oleh Midtrans pada webhook untuk menghubungkan pembayaran ke booking.
            'custom_field1' => $bookingIds,
            'item_details' => $items,
            'customer_details' => [
                'first_name' => $customerName ?: 'Penyewa Garés',
                'email' => $customerEmail ?: 'penyewa@gares.id',
            ],
        ];

        try {
            $response = Http::withBasicAuth($this->serverKey, '')
                ->withHeaders(['Content-Type' => 'application/json', 'Accept' => 'application/json'])
                ->post($endpoint, $payload);

            if ($response->successful()) {
                $data = $response->json();
                return [
                    'mode' => 'midtrans',
                    'order_id' => $orderId,
                    'total_amount' => (float) $totalAmount,
                    'snap_token' => $data['token'] ?? null,
                    'redirect_url' => $data['redirect_url'] ?? null,
                    'booking_ids' => $bookingIds,
                ];
            }

            Log::error('Gagal memproses Midtrans Snap: ' . $response->body());
        } catch (\Throwable $e) {
            Log::error('Exception saat menghubungkan ke Midtrans: ' . $e->getMessage());
        }

        // Fallback otomatis ke simulasi jika Midtrans gagal dihubungi
        return [
            'mode' => 'simulation',
            'order_id' => $orderId,
            'total_amount' => (float) $totalAmount,
            'metode' => $metode,
            'status' => 'pending',
            'expired_at' => Carbon::now()->addMinutes(30)->toIso8601String(),
            'qr_string' => 'MOCK_QR_' . Str::random(32),
            'va_number' => '8801' . rand(1000000000, 9999999999),
            'snap_token' => 'mock_token_' . Str::random(24),
            'booking_ids' => $bookingIds,
            'warning' => 'Beralih ke mode simulasi karena Midtrans belum terkonfigurasi secara penuh.',
        ];
    }

    /**
     * Menangani callback webhook dari Midtrans.
     */
    public function handleWebhook(array $payload): array
    {
        $orderId = $payload['order_id'] ?? null;
        $statusCode = $payload['status_code'] ?? null;
        $transactionStatus = $payload['transaction_status'] ?? null;
        $fraudStatus = $payload['fraud_status'] ?? null;

        if (!empty($this->serverKey) && !$this->hasValidWebhookSignature($payload)) {
            Log::warning('Webhook Midtrans ditolak karena signature tidak valid.', ['order_id' => $orderId]);

            return [
                'order_id' => $orderId,
                'status' => $transactionStatus,
                'is_success' => false,
                'status_code' => $statusCode,
                'booking_ids' => [],
            ];
        }

        $isSuccess = false;
        if ($transactionStatus === 'capture') {
            $isSuccess = ($fraudStatus === 'accept');
        } elseif ($transactionStatus === 'settlement') {
            $isSuccess = true;
        }

        return [
            'order_id' => $orderId,
            'status' => $transactionStatus,
            'is_success' => $isSuccess,
            'status_code' => $statusCode,
            'booking_ids' => collect(explode(',', (string) ($payload['custom_field1'] ?? '')))
                ->map(fn ($id) => (int) trim($id))
                ->filter()
                ->values()
                ->all(),
        ];
    }

    private function hasValidWebhookSignature(array $payload): bool
    {
        $signature = (string) ($payload['signature_key'] ?? '');
        $orderId = (string) ($payload['order_id'] ?? '');
        $statusCode = (string) ($payload['status_code'] ?? '');
        $grossAmount = (string) ($payload['gross_amount'] ?? '');

        if ($signature === '' || $orderId === '' || $statusCode === '' || $grossAmount === '') {
            return false;
        }

        $expected = hash('sha512', $orderId . $statusCode . $grossAmount . $this->serverKey);

        return hash_equals($expected, $signature);
    }
}
