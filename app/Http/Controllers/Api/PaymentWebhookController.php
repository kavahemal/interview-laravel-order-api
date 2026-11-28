<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\PaymentWebhookRequest;
use App\Services\PaymentService;
use Illuminate\Http\JsonResponse;

class PaymentWebhookController extends Controller
{
    public function __construct(private PaymentService $paymentService)
    {
    }

    public function __invoke(PaymentWebhookRequest $request): JsonResponse
    {
        $processed = $this->paymentService->handleWebhook($request->validated(), $request->all());

        return response()->json([
            'message' => $processed ? 'Payment processed.' : 'Payment already processed.',
        ]);
    }
}
