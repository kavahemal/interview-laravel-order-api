<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PaymentService
{
    public function handleWebhook(array $data, array $payload): bool
    {
        return DB::transaction(function () use ($data, $payload) {
            $order = Order::query()->lockForUpdate()->findOrFail($data['order_id']);

            if (Payment::where('transaction_id', $data['transaction_id'])->exists()) {
                return false;
            }

            if ($order->status !== OrderStatus::PENDING) {
                throw ValidationException::withMessages([
                    'order_id' => ['Only pending orders can be paid.'],
                ]);
            }

            if (bccomp((string) $data['amount'], $order->total, 2) !== 0) {
                throw ValidationException::withMessages([
                    'amount' => ['Amount does not match the order total.'],
                ]);
            }

            $order->payment()->create([
                'transaction_id' => $data['transaction_id'],
                'amount' => $order->total,
                'payload' => $payload,
            ]);

            $order->update(['status' => OrderStatus::PAID]);

            return true;
        });
    }
}
