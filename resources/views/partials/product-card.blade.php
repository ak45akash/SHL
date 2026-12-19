<article class="card group" data-reveal>
    <a href="{{ route('product', $product) }}" class="card-media block aspect-square overflow-hidden bg-ivory-deep">
        @if ($product->coverUrl())
            <img src="{{ $product->coverUrl() }}" alt="" class="h-full w-full object-cover">
        @else
            <span class="flex h-full items-center justify-center display text-5xl text-gold">{{ strtoupper(substr($product->name, 0, 1)) }}</span>
        @endif
    </a>
    <div class="space-y-2 p-4">
        <p class="text-xs uppercase tracking-[0.16em] text-muted">{{ $product->metal?->name }} {{ $product->purity?->name }}</p>
        <h3 class="display text-2xl leading-tight"><a href="{{ route('product', $product) }}">{{ $product->name }}</a></h3>
        <p class="text-sm text-maroon">{{ $product->cached_price ? \App\Support\Money::format($product->cached_price) : 'Price on request' }}</p>
        <p class="text-xs text-muted">{{ $product->stock_status === 'made_to_order' ? 'Made to order' : ucfirst(str_replace('_', ' ', $product->stock_status)) }}</p>
    </div>
</article>
