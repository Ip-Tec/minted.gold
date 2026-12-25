<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Order confirmation</title>
</head>
<body style="font-family: Arial, sans-serif; color: #222; max-width: 600px; margin: 0 auto;">
    <h1 style="color: #c2410c;">Thank you for your order</h1>

    <p>Hi {{ $order->user->name }},</p>
    <p>We have received your payment for order <strong>#{{ $order->id }}</strong> (reference {{ $order->payment_reference }}).</p>

    <table width="100%" cellpadding="6" cellspacing="0" style="border-collapse: collapse;">
        <thead>
            <tr style="background: #f3f4f6; text-align: left;">
                <th>Item</th>
                <th>Qty</th>
                <th style="text-align: right;">Price</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($order->items as $item)
                <tr style="border-bottom: 1px solid #e5e7eb;">
                    <td>{{ $item->product?->name ?? 'Product' }}</td>
                    <td>{{ $item->quantity }}</td>
                    <td style="text-align: right;">&#8358;{{ number_format($item->price * $item->quantity, 2) }}</td>
                </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr>
                <td colspan="2"><strong>Total</strong></td>
                <td style="text-align: right;"><strong>&#8358;{{ number_format($order->total_amount, 2) }}</strong></td>
            </tr>
        </tfoot>
    </table>

    @if ($order->shipping_address)
        <p><strong>Shipping to:</strong><br>
            {{ $order->shipping_address }}<br>
            {{ collect([$order->shipping_city, $order->shipping_state, $order->shipping_country])->filter()->join(', ') }}
        </p>
    @endif

    @if ($relatedProducts && count($relatedProducts))
        <h3>You might also like</h3>
        <ul>
            @foreach ($relatedProducts as $product)
                <li><a href="{{ url('/view/' . $product->slug) }}">{{ $product->name }}</a> &mdash; &#8358;{{ number_format($product->price, 2) }}</li>
            @endforeach
        </ul>
    @endif

    <p>You can follow your order from your <a href="{{ url('/dashboard?q=orders') }}">account</a>.</p>
    <p>{{ config('app.name') }}</p>
</body>
</html>
