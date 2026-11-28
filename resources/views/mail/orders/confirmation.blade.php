<p>Hi {{ $order->user->name }},</p>

<p>Your order #{{ $order->id }} has been placed.</p>

<table border="1" cellpadding="5">
    <tr>
        <th>Product</th>
        <th>Qty</th>
        <th>Price</th>
        <th>Total</th>
    </tr>
    @foreach ($order->items as $item)
        <tr>
            <td>{{ $item->product->name }}</td>
            <td>{{ $item->quantity }}</td>
            <td>{{ $item->unit_price }}</td>
            <td>{{ $item->line_total }}</td>
        </tr>
    @endforeach
</table>

<p>Order total: {{ $order->total }}</p>
<p>Status: {{ $order->status->value }}</p>

<p>Thanks,<br>{{ config('app.name') }}</p>
