@extends('layouts.store')
@section('content')
<div class="container-page max-w-3xl py-12">
    <h1 class="display text-5xl text-maroon">{{ $order->number }}</h1>
    <p class="mt-2">{{ str_replace('_', ' ', $order->status) }} · payment {{ str_replace('_', ' ', $order->payment_status) }} · {{ str_replace('_', ' ', $order->fulfillment_status) }}</p>
    <ol class="mt-6 space-y-2 border-l border-line pl-4 text-sm">
        @foreach ($order->histories as $history)
            <li><span class="text-muted">{{ $history->created_at->timezone(config('app.timezone'))->format('d M Y, H:i') }}</span> · {{ $history->to_status }}@if ($history->note) — {{ $history->note }}@endif</li>
        @endforeach
    </ol>
    <ul class="mt-6 space-y-3">
        @foreach ($order->items as $item)
            <li class="card p-4">
                <p class="display text-2xl">{{ $item->name }}</p>
                <p class="text-sm">{{ $item->quantity }} × {{ \App\Support\Money::format($item->unit_price) }}</p>
                @if ($item->options)<p class="text-sm text-muted">{{ collect($item->options)->map(fn ($value, $key) => ucfirst($key).': '.$value)->implode(' · ') }}</p>@endif
                @if ($item->breakdown)
                    <p class="mt-2 text-xs text-muted">Price locked from the rate snapshot on this order.</p>
                @endif
            </li>
        @endforeach
    </ul>
    <p class="mt-4">Discount {{ \App\Support\Money::format($order->discount) }} · Tax {{ \App\Support\Money::format($order->tax) }} · Shipping {{ \App\Support\Money::format($order->shipping) }} · Wallet {{ \App\Support\Money::format($order->wallet_applied) }}</p>
    <p class="display text-3xl">{{ \App\Support\Money::format($order->total) }}</p>
    @if (!in_array($order->status, ['cancelled', 'delivered']))
        <form method="post" action="{{ route('account.order.cancel', $order) }}" class="mt-6">@csrf<button class="btn btn-gold" type="submit">Cancel order</button></form>
    @endif
</div>
@endsection
