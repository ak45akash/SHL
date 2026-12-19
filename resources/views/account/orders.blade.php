@extends('layouts.store')
@section('content')
<div class="container-page py-12">
    <h1 class="display text-5xl text-maroon">Orders</h1>
    <ul class="mt-6 space-y-3">
        @foreach ($orders as $order)
            <li class="card p-4"><a href="{{ route('account.order', $order) }}">{{ $order->number }}</a> · {{ $order->status }} · {{ $order->payment_status }} · {{ \App\Support\Money::format($order->total) }}</li>
        @endforeach
    </ul>
    <div class="mt-6">{{ $orders->links() }}</div>
</div>
@endsection
