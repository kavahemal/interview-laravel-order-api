<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\ProductStatus;
use App\Jobs\SendOrderConfirmationEmail;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderService
{
    public function listForUser(User $user): LengthAwarePaginator
    {
        return $user->orders()
            ->with('items.product')
            ->latest('id')
            ->paginate(15);
    }

    public function place(User $user, array $items): Order
    {
        return DB::transaction(function () use ($user, $items) {
            $quantities = collect($items)->pluck('quantity', 'product_id');

            $products = Product::query()
                ->whereIn('id', $quantities->keys())
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            foreach ($quantities as $productId => $quantity) {
                $product = $products->get($productId);

                if (! $product || $product->status !== ProductStatus::ACTIVE) {
                    throw ValidationException::withMessages([
                        'items' => ["Product {$productId} is not available."],
                    ]);
                }

                if ($product->stock_quantity < $quantity) {
                    throw ValidationException::withMessages([
                        'items' => ["Not enough stock for {$product->name}. Available: {$product->stock_quantity}."],
                    ]);
                }
            }

            $order = $user->orders()->create([
                'status' => OrderStatus::PENDING,
                'total' => '0.00',
            ]);

            $total = '0.00';

            foreach ($quantities as $productId => $quantity) {
                $product = $products->get($productId);
                $lineTotal = bcmul($product->price, (string) $quantity, 2);

                $order->items()->create([
                    'product_id' => $product->id,
                    'quantity' => $quantity,
                    'unit_price' => $product->price,
                    'line_total' => $lineTotal,
                ]);

                $product->decrement('stock_quantity', $quantity);

                $total = bcadd($total, $lineTotal, 2);
            }

            $order->update(['total' => $total]);

            SendOrderConfirmationEmail::dispatch($order)->afterCommit();

            return $order->load('items.product');
        });
    }
}
