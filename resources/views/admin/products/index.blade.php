@extends('layouts.admin')
@section('content')
<div class="flex items-center justify-between gap-4">
    <h1 class="display text-4xl text-maroon">Products</h1>
    <a class="btn btn-primary" href="{{ route('admin.products.create') }}">New product</a>
</div>
<form class="mt-4" method="get"><input class="field max-w-sm" name="q" value="{{ request('q') }}" placeholder="Search name or SKU"></form>
<table class="mt-6 w-full text-left text-sm">
    <thead><tr class="border-b border-line"><th class="py-2">SKU</th><th>Name</th><th>Price</th><th>Stock</th></tr></thead>
    <tbody>
    @foreach ($products as $product)
        <tr class="border-b border-line/70">
            <td class="py-2">{{ $product->sku }}</td>
            <td><a href="{{ route('admin.products.edit', $product) }}">{{ $product->name }}</a></td>
            <td>{{ $product->cached_price ? \App\Support\Money::format($product->cached_price) : '—' }}</td>
            <td>{{ $product->stock_status }} @if($product->track_inventory)({{ $product->quantity }})@endif</td>
        </tr>
    @endforeach
    </tbody>
</table>
<div class="mt-4">{{ $products->links() }}</div>
@endsection
