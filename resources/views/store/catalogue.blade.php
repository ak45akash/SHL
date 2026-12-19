@extends('layouts.store')
@section('content')
<div class="container-page grid gap-8 py-12 lg:grid-cols-[240px_1fr]">
    <form method="get" class="space-y-4" aria-label="Filter jewellery">
        <h1 class="display text-4xl text-maroon">{{ $category->name ?? 'Jewellery' }}</h1>
        <label class="block text-sm">Metal
            <select class="field mt-1" name="metal">
                <option value="">Any</option>
                @foreach ($metals as $metal)
                    <option value="{{ $metal->id }}" @selected(($filters['metal'] ?? '') == $metal->id)>{{ $metal->name }}</option>
                @endforeach
            </select>
        </label>
        <label class="block text-sm">Purity
            <select class="field mt-1" name="purity">
                <option value="">Any</option>
                @foreach ($metals as $metal)
                    @foreach ($metal->purities as $purity)
                        <option value="{{ $purity->id }}" @selected(($filters['purity'] ?? '') == $purity->id)>{{ $metal->name }} {{ $purity->name }}</option>
                    @endforeach
                @endforeach
            </select>
        </label>
        <label class="block text-sm">Collection
            <select class="field mt-1" name="collection">
                <option value="">Any</option>
                @foreach ($collections as $collection)
                    <option value="{{ $collection->id }}" @selected(($filters['collection'] ?? '') == $collection->id)>{{ $collection->name }}</option>
                @endforeach
            </select>
        </label>
        <label class="block text-sm">Stone
            <select class="field mt-1" name="gemstone">
                <option value="">Any</option>
                <option value="diamond" @selected(($filters['gemstone'] ?? '') === 'diamond')>Diamond</option>
                <option value="gemstone" @selected(($filters['gemstone'] ?? '') === 'gemstone')>Gemstone</option>
            </select>
        </label>
        <label class="block text-sm">Availability
            <select class="field mt-1" name="availability">
                <option value="">Any</option>
                <option value="in_stock" @selected(($filters['availability'] ?? '') === 'in_stock')>In stock</option>
                <option value="made_to_order" @selected(($filters['availability'] ?? '') === 'made_to_order')>Made to order</option>
            </select>
        </label>
        <div class="grid grid-cols-2 gap-2">
            <label class="text-sm">Min price<input class="field mt-1" name="min_price" value="{{ $filters['min_price'] ?? '' }}" inputmode="decimal"></label>
            <label class="text-sm">Max price<input class="field mt-1" name="max_price" value="{{ $filters['max_price'] ?? '' }}" inputmode="decimal"></label>
            <label class="text-sm">Min g<input class="field mt-1" name="min_weight" value="{{ $filters['min_weight'] ?? '' }}" inputmode="decimal"></label>
            <label class="text-sm">Max g<input class="field mt-1" name="max_weight" value="{{ $filters['max_weight'] ?? '' }}" inputmode="decimal"></label>
        </div>
        <label class="block text-sm">Sort
            <select class="field mt-1" name="sort">
                <option value="newest">Newest</option>
                <option value="price_asc" @selected(($filters['sort'] ?? '') === 'price_asc')>Price, low to high</option>
                <option value="price_desc" @selected(($filters['sort'] ?? '') === 'price_desc')>Price, high to low</option>
                <option value="name" @selected(($filters['sort'] ?? '') === 'name')>Name</option>
            </select>
        </label>
        @if (request('q'))<input type="hidden" name="q" value="{{ request('q') }}">@endif
        <button class="btn btn-primary w-full" type="submit">Apply filters</button>
    </form>
    <div>
        <div class="grid gap-5 sm:grid-cols-2 xl:grid-cols-3">
            @forelse ($products as $product)
                @include('partials.product-card', ['product' => $product])
            @empty
                <p class="text-muted">No pieces match these filters.</p>
            @endforelse
        </div>
        <div class="mt-8">{{ $products->links() }}</div>
    </div>
</div>
@endsection
