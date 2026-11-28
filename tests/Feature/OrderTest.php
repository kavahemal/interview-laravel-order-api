<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class OrderTest extends TestCase
{
    use RefreshDatabase;

    public function test_placing_an_order_reduces_stock(): void
    {
        $product = Product::factory()->create(['stock_quantity' => 10]);
        Sanctum::actingAs(User::factory()->create());

        $response = $this->postJson('/api/orders', [
            'items' => [['product_id' => $product->id, 'quantity' => 3]],
        ]);

        $response->assertCreated();
        $this->assertSame(7, $product->fresh()->stock_quantity);
    }

    public function test_ordering_more_than_stock_fails_with_422(): void
    {
        $product = Product::factory()->create(['stock_quantity' => 2]);
        Sanctum::actingAs(User::factory()->create());

        $response = $this->postJson('/api/orders', [
            'items' => [['product_id' => $product->id, 'quantity' => 5]],
        ]);

        $response->assertStatus(422);
        $this->assertSame(2, $product->fresh()->stock_quantity);
        $this->assertSame(0, Order::count());
    }

    public function test_customer_cannot_view_another_customers_order(): void
    {
        $order = Order::factory()->create();
        Sanctum::actingAs(User::factory()->create());

        $this->getJson("/api/orders/{$order->id}")->assertForbidden();
    }
}
