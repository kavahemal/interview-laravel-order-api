<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaymentWebhookTest extends TestCase
{
    use RefreshDatabase;

    private string $secret = 'test-secret';

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.payment.webhook_secret' => $this->secret]);
    }

    public function test_webhook_with_wrong_signature_is_rejected(): void
    {
        $order = Order::factory()->create(['total' => '50.00']);
        $body = json_encode(['transaction_id' => 'txn_1', 'order_id' => $order->id, 'amount' => '50.00']);

        $response = $this->call('POST', '/api/webhooks/payment', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ACCEPT' => 'application/json',
            'HTTP_X_SIGNATURE' => 'wrong-signature',
        ], $body);

        $response->assertUnauthorized();
        $this->assertSame(OrderStatus::PENDING, $order->fresh()->status);
    }

    public function test_repeated_webhook_does_not_change_anything(): void
    {
        $order = Order::factory()->create(['total' => '50.00']);
        $body = json_encode(['transaction_id' => 'txn_1', 'order_id' => $order->id, 'amount' => '50.00']);
        $headers = [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ACCEPT' => 'application/json',
            'HTTP_X_SIGNATURE' => hash_hmac('sha256', $body, $this->secret),
        ];

        $this->call('POST', '/api/webhooks/payment', [], [], [], $headers, $body)->assertOk();

        $paidOrder = $order->fresh();
        $payment = Payment::first();

        $this->call('POST', '/api/webhooks/payment', [], [], [], $headers, $body)->assertOk();

        $this->assertSame(1, Payment::count());
        $this->assertSame(OrderStatus::PAID, $order->fresh()->status);
        $this->assertEquals($paidOrder->updated_at, $order->fresh()->updated_at);
        $this->assertEquals($payment->updated_at, Payment::first()->updated_at);
    }
}
