@extends('layouts.admin')
@section('content')
<h1 class="display text-4xl text-maroon">Reports</h1>
<form class="mt-4 flex gap-2" method="get"><input class="field" type="date" name="from" value="{{ $from }}"><input class="field" type="date" name="to" value="{{ $to }}"><button class="btn btn-gold">Run</button></form>
<div class="mt-6 grid gap-4 md:grid-cols-3">
    <article class="card p-4">Orders {{ $orderCount }}</article>
    <article class="card p-4">Paid revenue {{ \App\Support\Money::format($revenue) }}</article>
    <article class="card p-4">Discounts {{ \App\Support\Money::format($discount) }}</article>
</div>
<ul class="mt-6 text-sm">@foreach ($byStatus as $row)<li>{{ $row->status }} · {{ $row->total }}</li>@endforeach</ul>
<h2 class="display mt-8 text-2xl">Coupon redemptions</h2>
<ul class="text-sm">@foreach ($coupons as $row)<li>{{ $row->coupon?->code }} · {{ $row->uses }} · {{ \App\Support\Money::format($row->amount) }}</li>@endforeach</ul>
@endsection
