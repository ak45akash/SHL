@extends('layouts.admin')
@section('content')
<h1 class="display text-4xl text-maroon">{{ $customer->name }}</h1>
<p>{{ $customer->email }} · {{ $customer->phone }}</p>
<form method="post" action="{{ route('admin.customers.update', $customer) }}" class="mt-4 flex gap-3">@csrf @method('put')
    <select class="field" name="status"><option value="active" @selected($customer->status==='active')>Active</option><option value="suspended" @selected($customer->status==='suspended')>Suspended</option></select>
    <button class="btn btn-gold" type="submit">Save</button>
</form>
<h2 class="display mt-8 text-2xl">Orders</h2>
<ul class="text-sm">@foreach ($customer->orders as $order)<li><a href="{{ route('admin.orders.show', $order) }}">{{ $order->number }}</a> {{ \App\Support\Money::format($order->total) }}</li>@endforeach</ul>
<h2 class="display mt-8 text-2xl">Kitty</h2>
<ul class="text-sm">@foreach ($customer->kittyMemberships as $membership)<li>{{ $membership->plan->name }} · {{ $membership->status }}</li>@endforeach</ul>
<h2 class="display mt-8 text-2xl">Wallet</h2>
<p>{{ $customer->wallet ? \App\Support\Money::format($customer->wallet->balance) : 'No wallet yet' }}</p>
@endsection
