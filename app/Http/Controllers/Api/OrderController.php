<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Order\PlaceOrderRequest;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class OrderController extends Controller
{
    public function __construct(private OrderService $orderService)
    {
    }

    public function index(Request $request): AnonymousResourceCollection
    {
        return OrderResource::collection($this->orderService->listForUser($request->user()));
    }

    public function store(PlaceOrderRequest $request): JsonResponse
    {
        $order = $this->orderService->place($request->user(), $request->validated('items'));

        return (new OrderResource($order))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Request $request, Order $order): JsonResponse|OrderResource
    {
        if ($request->user()->cannot('view', $order)) {
            return response()->json(['message' => 'You are not allowed to view this order.'], 403);
        }

        return new OrderResource($order->load('items.product'));
    }
}
