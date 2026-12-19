@extends('layouts.store')
@section('content')
<div class="container-page py-12">
    <h1 class="display text-5xl text-maroon">Cart</h1>
    <div class="mt-8 space-y-4">
        @forelse ($lines as $line)
            <div class="card flex flex-wrap items-center justify-between gap-4 p-4">
                <div>
                    <a class="display text-2xl" href="{{ route('product', $line['item']->product) }}">{{ $line['item']->product->name }}</a>
                    @if ($line['item']->variant)<p class="text-sm">{{ $line['item']->variant->name }}</p>@endif
                    @if ($line['item']->options)
                        <p class="text-sm text-muted">{{ collect($line['item']->options)->map(fn ($value, $key) => ucfirst($key).': '.$value)->implode(' · ') }}</p>
                    @endif
                    <p class="text-sm text-muted">{{ \App\Support\Money::format($line['quote']->total) }} · estimate incl. tax</p>
                </div>
                <form method="post" action="{{ route('cart.update', $line['item']) }}" class="flex items-center gap-2">
                    @csrf @method('patch')
                    <label class="sr-only" for="qty-{{ $line['item']->id }}">Quantity</label>
                    <input id="qty-{{ $line['item']->id }}" class="field w-20" type="number" min="1" max="10" name="quantity" value="{{ $line['item']->quantity }}">
                    <button class="btn btn-gold" type="submit">Update</button>
                </form>
                <form method="post" action="{{ route('cart.destroy', $line['item']) }}">@csrf @method('delete')<button class="text-sm text-maroon" type="submit">Remove</button></form>
            </div>
        @empty
            <p>Your cart is empty.</p>
        @endforelse
    </div>
    @if ($lines)
        <p class="mt-6">Subtotal before discount {{ \App\Support\Money::format($subtotal) }}</p>
        <form method="post" action="{{ route('cart.coupon') }}" class="mt-4 flex flex-wrap gap-2">
            @csrf
            <label class="sr-only" for="code">Coupon</label>
            <input id="code" class="field max-w-xs" name="code" placeholder="Coupon code" value="{{ $cart->coupon_code }}">
            <button class="btn btn-gold" type="submit">Apply</button>
        </form>
        @if ($cart->coupon_code)
            <form method="post" action="{{ route('cart.coupon.remove') }}">@csrf @method('delete')<button class="mt-2 text-sm" type="submit">Remove coupon</button></form>
            @if ($couponResult && $couponResult['ok'])
                <p class="mt-2 text-sm">Discount {{ \App\Support\Money::format($couponResult['discount']) }}</p>
            @endif
        @endif
        @auth
            <a class="btn btn-primary mt-6" href="{{ route('checkout') }}">Checkout</a>
        @else
            <a class="btn btn-primary mt-6" href="{{ route('login') }}">Sign in to checkout</a>
        @endauth
    @endif
</div>
@endsection
