@extends('layouts.admin')
@section('content')
<h1 class="display text-4xl text-maroon">Inventory</h1>
@foreach ($products as $product)
    <form method="post" action="{{ route('admin.inventory.adjust', $product) }}" class="mt-3 flex flex-wrap items-end gap-2 text-sm">@csrf
        <span class="min-w-48">{{ $product->name }} ({{ $product->quantity }})</span>
        <input class="field w-24" name="quantity" placeholder="+/-" required>
        <input class="field w-48" name="reason" placeholder="Reason" required>
        <button class="btn btn-gold" type="submit">Adjust</button>
    </form>
@endforeach
<h2 class="display mt-8 text-2xl">Movements</h2>
<ul class="text-sm">@foreach ($movements as $movement)<li>{{ $movement->created_at }} · {{ $movement->product?->name }} · {{ $movement->quantity }} · {{ $movement->reason }}</li>@endforeach</ul>
@endsection
