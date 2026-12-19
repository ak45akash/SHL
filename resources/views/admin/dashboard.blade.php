@extends('layouts.admin')
@section('content')
<h1 class="display text-4xl text-maroon">Dashboard</h1>
<div class="mt-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
    @foreach ([
        'Orders' => $orders,
        'Paid sales' => \App\Support\Money::format($sales),
        'Pending payments' => $pendingPayments,
        'Customers' => $customers,
        'Low stock' => $lowStock,
        'Active kitty plans' => $kittyCount,
        'Kitty paid this month' => \App\Support\Money::format($kittyPaid),
    ] as $label => $value)
        <article class="card p-4"><p class="text-xs uppercase tracking-[0.14em] text-muted">{{ $label }}</p><p class="display mt-2 text-3xl">{{ $value }}</p></article>
    @endforeach
</div>
<h2 class="display mt-10 text-2xl">Sales, last 14 days</h2>
<div class="mt-4 space-y-2">
    @php $max = max(1, $chart->max('total')); @endphp
    @forelse ($chart as $row)
        <div class="grid grid-cols-[110px_1fr_auto] items-center gap-3 text-sm">
            <span>{{ $row->day }}</span>
            <span class="h-2 bg-ivory-deep"><span class="block h-2 bg-maroon" style="width: {{ min(100, ($row->total / $max) * 100) }}%"></span></span>
            <span>{{ \App\Support\Money::format($row->total) }}</span>
        </div>
    @empty
        <p class="text-sm text-muted">No orders in this window.</p>
    @endforelse
</div>
<h2 class="display mt-10 text-2xl">Recent orders</h2>
<ul class="mt-3 text-sm">@foreach ($recentOrders as $order)<li><a href="{{ route('admin.orders.show', $order) }}">{{ $order->number }}</a> · {{ $order->status }} · {{ \App\Support\Money::format($order->total) }}</li>@endforeach</ul>
<h2 class="display mt-10 text-2xl">Activity</h2>
<ul class="mt-3 text-sm">@foreach ($activity as $log)<li>{{ $log->created_at->format('d M H:i') }} · {{ $log->action }} · {{ $log->user?->name }}</li>@endforeach</ul>
@endsection
