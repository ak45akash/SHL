@php $source = ($section->payload['source'] ?? 'new') === 'featured' ? $featuredProducts : $newProducts; @endphp
<section class="bg-paper py-16 md:py-24">
    <div class="container-page">
        <p class="eyebrow">Selected pieces</p>
        <h2 class="display mt-2 text-4xl md:text-5xl">{{ $section->title }}</h2>
        <div class="mt-8 grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
            @forelse ($source as $product)
                @include('partials.product-card', ['product' => $product])
            @empty
                <p class="text-muted">Pieces will appear here once they are published.</p>
            @endforelse
        </div>
    </div>
</section>
