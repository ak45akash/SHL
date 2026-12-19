@extends('layouts.store')
@section('content')
<div class="container-page py-12">
    <h1 class="display text-5xl text-maroon">Wishlist</h1>
    <div class="mt-8 grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
        @forelse ($wishlist->items as $item)
            @if ($item->product)
                @include('partials.product-card', ['product' => $item->product])
            @endif
        @empty
            <p>Nothing saved yet.</p>
        @endforelse
    </div>
</div>
@endsection
