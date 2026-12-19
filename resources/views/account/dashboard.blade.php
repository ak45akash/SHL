@extends('layouts.store')
@section('content')
<div class="container-page py-12">
    <h1 class="display text-5xl text-maroon">Hello, {{ auth()->user()->name }}</h1>
    <div class="mt-6 flex flex-wrap gap-4 text-sm">
        <a href="{{ route('account.orders') }}">Orders</a>
        <a href="{{ route('account.addresses') }}">Addresses</a>
        <a href="{{ route('account.wallet') }}">Wallet</a>
        <a href="{{ route('account.kitty') }}">Kitty</a>
        <a href="{{ route('account.profile') }}">Profile</a>
    </div>
    <h2 class="display mt-10 text-3xl">Recent orders</h2>
    <ul class="mt-4 space-y-2">
        @forelse ($orders as $order)
            <li><a href="{{ route('account.order', $order) }}">{{ $order->number }}</a> · {{ $order->status }} · {{ \App\Support\Money::format($order->total) }}</li>
        @empty
            <li>No orders yet.</li>
        @endforelse
    </ul>
</div>
@endsection
