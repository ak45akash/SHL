@extends('layouts.admin')
@section('content')
<h1 class="display text-4xl text-maroon">{{ $order->number }}</h1>
<p class="mt-2 text-sm">{{ $order->email }} · {{ $order->phone }}</p>
<p class="mt-2">Subtotal {{ \App\Support\Money::format($order->subtotal) }} · Discount {{ \App\Support\Money::format($order->discount) }} · Tax {{ \App\Support\Money::format($order->tax) }} · Shipping {{ \App\Support\Money::format($order->shipping) }} · Wallet {{ \App\Support\Money::format($order->wallet_applied) }} · Total {{ \App\Support\Money::format($order->total) }}</p>
<ul class="mt-4 space-y-2 text-sm">
@foreach ($order->items as $item)
    <li class="card p-3">{{ $item->name }} · {{ $item->sku }} · qty {{ $item->quantity }} · {{ \App\Support\Money::format($item->line_total) }}
        @if ($item->cadFile)<a class="ml-2 text-maroon" href="{{ route('admin.cad.download', $item->cadFile) }}">CAD</a>@endif
    </li>
@endforeach
</ul>
<form method="post" action="{{ route('admin.orders.update', $order) }}" class="mt-6 grid max-w-xl gap-3">
    @csrf @method('put')
    <label class="text-sm">Status<select class="field mt-1" name="status">@foreach (['pending','confirmed','in_production','ready','shipped','delivered','cancelled'] as $status)<option @selected($order->status===$status)>{{ $status }}</option>@endforeach</select></label>
    <label class="text-sm">Fulfilment<input class="field mt-1" name="fulfillment_status" value="{{ $order->fulfillment_status }}"></label>
    <label class="text-sm">Internal note<textarea class="field mt-1" name="internal_note">{{ $order->internal_note }}</textarea></label>
    <button class="btn btn-primary" type="submit">Save</button>
</form>
<a class="mt-4 inline-block text-sm" href="{{ route('admin.orders.invoice', $order) }}">Print invoice</a>
@if (in_array($order->payment_status, ['paid', 'partially_refunded']))
<form method="post" action="{{ route('admin.orders.refund', $order) }}" class="mt-6 grid max-w-xl gap-3">
    @csrf
    <h2 class="display text-2xl">Refund</h2>
    <label class="text-sm">Amount<input class="field mt-1" name="amount" required></label>
    <label class="text-sm">Reason<input class="field mt-1" name="reason" required></label>
    <label class="flex gap-2 text-sm"><input type="checkbox" name="to_wallet" value="1"> Credit the customer's wallet</label>
    <button class="btn btn-gold" type="submit">Record refund</button>
</form>
@endif
@if ($order->refunds->isNotEmpty())
    <ul class="mt-4 text-sm">@foreach ($order->refunds as $refund)<li>{{ \App\Support\Money::format($refund->amount) }} · {{ $refund->reason }} · {{ $refund->status }}</li>@endforeach</ul>
@endif
<h2 class="display mt-8 text-2xl">History</h2>
<ul class="text-sm">@foreach ($order->histories as $history)<li>{{ $history->created_at }} · {{ $history->from_status }} → {{ $history->to_status }} · {{ $history->note }}</li>@endforeach</ul>
@endsection
