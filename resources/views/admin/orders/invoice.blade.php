<!DOCTYPE html>
<html lang="en"><head><meta charset="utf-8"><title>Invoice {{ $order->invoice_number }}</title>
@vite(['resources/css/app.css'])</head>
<body class="bg-paper p-8 text-ink">
    <p class="eyebrow">{{ \App\Support\Settings::get('business_name') }}</p>
    <h1 class="display text-4xl text-maroon">{{ $order->invoice_number }}</h1>
    <p>{{ $order->number }} · {{ optional($order->placed_at)->format('d M Y') }}</p>
    <p class="mt-4">{{ $order->shipping_address['name'] ?? $order->email }}<br>{{ $order->shipping_address['line1'] ?? '' }}, {{ $order->shipping_address['city'] ?? '' }}</p>
    <table class="mt-6 w-full text-left text-sm"><thead><tr><th>Item</th><th>Qty</th><th>Amount</th></tr></thead><tbody>
    @foreach ($order->items as $item)<tr><td>{{ $item->name }}</td><td>{{ $item->quantity }}</td><td>{{ \App\Support\Money::format($item->line_total) }}</td></tr>@endforeach
    </tbody></table>
    <p class="mt-4">Total {{ \App\Support\Money::format($order->total) }} · Payment {{ $order->payment_status }}</p>
    <p class="mt-6 text-xs">This summary uses the price locked when the order was placed.</p>
    <button class="btn btn-gold mt-6" onclick="window.print()">Print</button>
</body></html>
