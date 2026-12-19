@extends('layouts.admin')
@section('content')
<h1 class="display text-4xl text-maroon">Orders</h1>
<form class="mt-4 flex gap-2" method="get">
    <select class="field" name="status"><option value="">Status</option>@foreach (['pending','confirmed','in_production','ready','shipped','delivered','cancelled'] as $status)<option @selected(request('status')===$status)>{{ $status }}</option>@endforeach</select>
    <select class="field" name="payment"><option value="">Payment</option>@foreach (['pending','paid','failed','refunded'] as $status)<option @selected(request('payment')===$status)>{{ $status }}</option>@endforeach</select>
    <button class="btn btn-gold" type="submit">Filter</button>
</form>
<table class="mt-6 w-full text-left text-sm"><thead><tr class="border-b border-line"><th class="py-2">Number</th><th>Customer</th><th>Status</th><th>Total</th></tr></thead><tbody>
@foreach ($orders as $order)<tr class="border-b border-line/70"><td class="py-2"><a href="{{ route('admin.orders.show', $order) }}">{{ $order->number }}</a></td><td>{{ $order->email }}</td><td>{{ $order->status }} / {{ $order->payment_status }}</td><td>{{ \App\Support\Money::format($order->total) }}</td></tr>@endforeach
</tbody></table>
<div class="mt-4">{{ $orders->links() }}</div>
@endsection
