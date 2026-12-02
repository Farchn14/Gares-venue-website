<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Services\PaymentGatewayService;
use Tests\TestCase;

class PaymentGatewayServiceTest extends TestCase
{
    public function test_simulasi_menyertakan_booking_ids_dan_webhook_mengembalikannya(): void
    {
        config([
            'services.payment.mode' => 'simulation',
            'services.midtrans.server_key' => null,
        ]);

        $first = new Booking(['id' => 41, 'total_harga' => 100000]);
        $first->id = 41;
        $second = new Booking(['id' => 42, 'total_harga' => 125000]);
        $second->id = 42;

        $service = new PaymentGatewayService();
        $transaction = $service->createPaymentTransaction(collect([$first, $second]));
        $result = $service->handleWebhook([
            'order_id' => $transaction['order_id'],
            'status_code' => '200',
            'transaction_status' => 'settlement',
            'custom_field1' => $transaction['booking_ids'],
        ]);

        $this->assertSame('41,42', $transaction['booking_ids']);
        $this->assertTrue($result['is_success']);
        $this->assertSame([41, 42], $result['booking_ids']);
    }
}
