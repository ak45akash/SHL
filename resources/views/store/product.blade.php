@extends('layouts.store')
@section('content')
@php $title = $product->meta_title ?: $product->name; $description = $product->meta_description ?: $product->summary; @endphp
<article class="container-page grid gap-10 py-12 lg:grid-cols-2" x-data="{ image: 0 }">
    <div>
        @php $images = $product->media->where('type', 'image')->sortBy(fn ($media) => sprintf('%d-%04d', $media->is_cover ? 0 : 1, $media->sort))->values(); @endphp
        <div class="card-media aspect-square overflow-hidden bg-ivory-deep">
            @if ($images->isNotEmpty())
                <img :src="@js($images->map->url())[image]" alt="{{ $images->first()->alt ?: $product->name }}" class="h-full w-full object-cover">
            @else
                <div class="flex h-full items-center justify-center"><img src="{{ asset('brand/logo.png') }}" alt="" class="h-40 w-40 rounded-full"></div>
            @endif
        </div>
        @if ($images->count() > 1)
            <div class="mt-3 flex gap-2">
                @foreach ($images as $index => $image)
                    <button type="button" class="h-16 w-16 overflow-hidden border border-line" @click="image = {{ $index }}"><img src="{{ $image->url() }}" alt="" class="h-full w-full object-cover"></button>
                @endforeach
            </div>
        @endif
        @foreach ($product->media->where('type', 'video') as $video)
            <video class="mt-4 w-full" controls preload="metadata" src="{{ $video->url() }}"></video>
        @endforeach
    </div>
    <div>
        <p class="eyebrow">{{ $product->category?->name }} · {{ $product->sku }}</p>
        <h1 class="display mt-2 text-5xl text-maroon">{{ $product->name }}</h1>
        <p class="mt-4 text-lg text-muted">{{ $product->summary }}</p>
        <div class="mt-6">{!! nl2br(e($product->description)) !!}</div>
        <dl class="mt-6 grid grid-cols-2 gap-3 text-sm">
            <div><dt class="text-muted">Metal</dt><dd>{{ $product->metal?->name ?: '—' }} {{ $product->purity?->name }}</dd></div>
            <div><dt class="text-muted">Net weight</dt><dd>{{ $product->net_weight ? $product->net_weight.' g' : '—' }}</dd></div>
            <div><dt class="text-muted">Gross weight</dt><dd>{{ $product->gross_weight ? $product->gross_weight.' g' : '—' }}</dd></div>
            <div><dt class="text-muted">Size</dt><dd>{{ $product->size ?: '—' }}</dd></div>
        </dl>
        @if ($product->diamondSpecs->isNotEmpty())
            <h2 class="mt-6 text-sm uppercase tracking-[0.16em]">Diamonds</h2>
            <ul class="mt-2 text-sm">
                @foreach ($product->diamondSpecs as $spec)
                    <li>{{ $spec->count }} × {{ $spec->carat }} ct {{ $spec->shape }} {{ $spec->color }}/{{ $spec->clarity }} {{ $spec->certification }}</li>
                @endforeach
            </ul>
        @endif
        @if ($product->gemstoneSpecs->isNotEmpty())
            <h2 class="mt-6 text-sm uppercase tracking-[0.16em]">Gemstones</h2>
            <ul class="mt-2 text-sm">
                @foreach ($product->gemstoneSpecs as $spec)
                    <li>{{ $spec->count }} × {{ $spec->stone_type }} {{ $spec->carat }} ct</li>
                @endforeach
            </ul>
        @endif
        <div class="card mt-8 p-5">@include('partials.quote', ['quote' => $quote])</div>
        <p class="mt-3 text-sm text-muted">{{ $product->delivery_note }}</p>
        <p class="mt-4 text-sm">{{ $product->stock_status === 'in_stock' ? 'In stock' : ($product->stock_status === 'out_of_stock' ? 'Out of stock' : 'Made to order') }}</p>
        <div class="mt-6 flex flex-wrap gap-3">
            <form method="post" action="{{ route('cart.store') }}" class="grid gap-3">
                @csrf
                <input type="hidden" name="product_id" value="{{ $product->id }}">
                @if ($product->variants->where('is_active', true)->isNotEmpty())
                    <label class="block text-sm">Option
                        <select class="field mt-1" name="variant_id">
                            @foreach ($product->variants->where('is_active', true) as $variant)
                                <option value="{{ $variant->id }}">{{ $variant->name }}</option>
                            @endforeach
                        </select>
                    </label>
                @endif
                @foreach ($product->customization_schema ?? [] as $field)
                    @continue(! is_array($field) || empty($field['name']))
                    <label class="block text-sm">{{ $field['label'] ?? $field['name'] }}
                        @if (($field['type'] ?? 'text') === 'select')
                            <select class="field mt-1" name="options[{{ $field['name'] }}]" @required(!empty($field['required']))>
                                <option value="">Choose</option>
                                @foreach ($field['options'] ?? [] as $choice)
                                    <option value="{{ $choice }}">{{ $choice }}</option>
                                @endforeach
                            </select>
                        @else
                            <input class="field mt-1" name="options[{{ $field['name'] }}]" maxlength="{{ $field['max'] ?? 80 }}" @required(!empty($field['required']))>
                        @endif
                    </label>
                @endforeach
                <label class="block text-sm">Quantity
                    <input class="field mt-1 w-24" type="number" name="quantity" min="1" max="10" value="1">
                </label>
                <button class="btn btn-primary" type="submit" @disabled($product->stock_status === 'out_of_stock')>Add to cart</button>
            </form>
            <form method="post" action="{{ route('wishlist.toggle', $product) }}">@csrf<button class="btn btn-gold" type="submit">Wishlist</button></form>
        </div>
    </div>
</article>
@if ($related->isNotEmpty())
<section class="container-page pb-16">
    <h2 class="display text-3xl">More in this category</h2>
    <div class="mt-6 grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
        @foreach ($related as $item)
            @include('partials.product-card', ['product' => $item])
        @endforeach
    </div>
</section>
@endif
@endsection
