@extends('layouts.store')
@section('content')
<div class="container-page max-w-3xl py-12">
    <p class="eyebrow">Order received</p>
    <h1 class="display text-5xl text-maroon">{{ $order->number }}</h1>
    <p class="mt-3">Payment: {{ $order->payment_status }} · Status: {{ $order->status }}</p>
    <p class="display mt-4 text-3xl">{{ \App\Support\Money::format($order->total) }}</p>
    <ul class="mt-6 space-y-2 text-sm">
        @foreach ($order->items as $item)
            <li class="flex justify-between"><span>{{ $item->name }} × {{ $item->quantity }}</span><span>{{ \App\Support\Money::format($item->line_total) }}</span></li>
        @endforeach
    </ul>
    <a class="btn btn-gold mt-8" href="{{ route('account.order', $order) }}">View in your account</a>
</div>
@endsection
