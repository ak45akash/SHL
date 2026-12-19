@extends('layouts.admin')
@section('content')
<h1 class="display text-4xl text-maroon">{{ $product->exists ? 'Edit product' : 'New product' }}</h1>
<form method="post" action="{{ $product->exists ? route('admin.products.update', $product) : route('admin.products.store') }}" enctype="multipart/form-data" class="mt-6 grid gap-3 md:grid-cols-2">
    @csrf
    @if ($product->exists) @method('put') @endif
    <label class="text-sm">Name<input class="field mt-1" name="name" value="{{ old('name', $product->name) }}" required></label>
    <label class="text-sm">SKU<input class="field mt-1" name="sku" value="{{ old('sku', $product->sku) }}" required></label>
    <label class="text-sm">Category<select class="field mt-1" name="category_id"><option value="">None</option>@foreach ($categories as $category)<option value="{{ $category->id }}" @selected(old('category_id', $product->category_id) == $category->id)>{{ $category->name }}</option>@endforeach</select></label>
    <label class="text-sm">Type<input class="field mt-1" name="jewellery_type" value="{{ old('jewellery_type', $product->jewellery_type ?: 'ring') }}" required></label>
    <label class="text-sm md:col-span-2">Summary<input class="field mt-1" name="summary" value="{{ old('summary', $product->summary) }}"></label>
    <label class="text-sm md:col-span-2">Description<textarea class="field mt-1" name="description" rows="4">{{ old('description', $product->description) }}</textarea></label>
    <label class="text-sm md:col-span-2">Staff notes (never shown to customers)<textarea class="field mt-1" name="staff_notes" rows="3">{{ old('staff_notes', $product->staff_notes) }}</textarea></label>
    <label class="text-sm">Metal<select class="field mt-1" name="metal_id"><option value="">None</option>@foreach ($metals as $metal)<option value="{{ $metal->id }}" @selected(old('metal_id', $product->metal_id) == $metal->id)>{{ $metal->name }}</option>@endforeach</select></label>
    <label class="text-sm">Purity<select class="field mt-1" name="purity_option_id"><option value="">None</option>@foreach ($metals as $metal)@foreach ($metal->purities as $purity)<option value="{{ $purity->id }}" @selected(old('purity_option_id', $product->purity_option_id) == $purity->id)>{{ $metal->name }} {{ $purity->name }}</option>@endforeach @endforeach</select></label>
    <label class="text-sm">Gross weight<input class="field mt-1" name="gross_weight" value="{{ old('gross_weight', $product->gross_weight) }}"></label>
    <label class="text-sm">Net weight<input class="field mt-1" name="net_weight" value="{{ old('net_weight', $product->net_weight) }}"></label>
    <label class="text-sm">Size<input class="field mt-1" name="size" value="{{ old('size', $product->size) }}"></label>
    <label class="text-sm">Dimensions<input class="field mt-1" name="dimensions" value="{{ old('dimensions', $product->dimensions) }}"></label>
    <label class="text-sm">Price mode<select class="field mt-1" name="price_mode"><option value="calculated" @selected(old('price_mode', $product->price_mode) === 'calculated')>Calculated</option><option value="manual" @selected(old('price_mode', $product->price_mode) === 'manual')>Manual</option></select></label>
    <label class="text-sm">Manual price<input class="field mt-1" name="manual_price" value="{{ old('manual_price', $product->manual_price) }}"></label>
    <label class="text-sm">Making type<select class="field mt-1" name="making_type"><option value="">Inherit</option><option value="percent" @selected($product->making_type === 'percent')>Percent</option><option value="fixed" @selected($product->making_type === 'fixed')>Fixed</option></select></label>
    <label class="text-sm">Making value<input class="field mt-1" name="making_value" value="{{ old('making_value', $product->making_value) }}"></label>
    <label class="text-sm">Wastage type<select class="field mt-1" name="wastage_type"><option value="">Inherit</option><option value="percent" @selected($product->wastage_type === 'percent')>Percent</option><option value="fixed" @selected($product->wastage_type === 'fixed')>Fixed</option></select></label>
    <label class="text-sm">Wastage value<input class="field mt-1" name="wastage_value" value="{{ old('wastage_value', $product->wastage_value) }}"></label>
    <label class="text-sm">Other charges<input class="field mt-1" name="additional_charges" value="{{ old('additional_charges', $product->additional_charges) }}"></label>
    <label class="text-sm">Availability<select class="field mt-1" name="stock_status"><option value="made_to_order">Made to order</option><option value="in_stock" @selected($product->stock_status === 'in_stock')>In stock</option><option value="out_of_stock" @selected($product->stock_status === 'out_of_stock')>Out of stock</option></select></label>
    <label class="text-sm">Quantity<input class="field mt-1" name="quantity" value="{{ old('quantity', $product->quantity) }}"></label>
    <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="track_inventory" value="1" @checked(old('track_inventory', $product->track_inventory))> Track inventory</label>
    <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $product->exists ? $product->is_active : true))> Visible</label>
    <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_featured" value="1" @checked($product->is_featured)> Featured</label>
    <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_new" value="1" @checked($product->is_new)> New arrival</label>
    <label class="text-sm md:col-span-2">Delivery note<textarea class="field mt-1" name="delivery_note">{{ old('delivery_note', $product->delivery_note) }}</textarea></label>
    <label class="text-sm">SEO title<input class="field mt-1" name="meta_title" value="{{ old('meta_title', $product->meta_title) }}"></label>
    <label class="text-sm">SEO description<input class="field mt-1" name="meta_description" value="{{ old('meta_description', $product->meta_description) }}"></label>
    <label class="text-sm md:col-span-2">Customization JSON<textarea class="field mt-1" name="customization_schema" rows="4">{{ old('customization_schema', $product->customization_schema ? json_encode($product->customization_schema, JSON_PRETTY_PRINT) : '') }}</textarea></label>
    <div class="md:col-span-2">
        <p class="text-sm">Tags</p>
        @foreach ($tags as $tag)
            <label class="mr-4 text-sm"><input type="checkbox" name="tag_ids[]" value="{{ $tag->id }}" @checked($product->exists && $product->relationLoaded('tags') && $product->tags->contains($tag->id))> {{ $tag->name }}</label>
        @endforeach
    </div>
    <label class="text-sm">Photos<input class="field mt-1" type="file" name="images[]" accept="image/*" multiple></label>
    <label class="text-sm">Customer video<input class="field mt-1" type="file" name="video" accept="video/mp4,video/webm"></label>
    <label class="text-sm md:col-span-2">Private CAD file<input class="field mt-1" type="file" name="cad"></label>
    <div class="md:col-span-2">
        <p class="text-sm">Collections</p>
        @foreach ($collections as $collection)
            <label class="mr-4 text-sm"><input type="checkbox" name="collection_ids[]" value="{{ $collection->id }}" @checked($product->exists && $product->collections->contains($collection->id))> {{ $collection->name }}</label>
        @endforeach
    </div>
    <fieldset class="md:col-span-2 grid gap-3 border border-line p-4 md:grid-cols-3">
        <legend class="px-2 text-sm">Diamond</legend>
        @php $diamond = $product->diamondSpecs->first(); @endphp
        <label class="text-sm">Carat<input class="field mt-1" name="diamond_carat" value="{{ $diamond?->carat }}"></label>
        <label class="text-sm">Count<input class="field mt-1" name="diamond_count" value="{{ $diamond?->count }}"></label>
        <label class="text-sm">Price / ct or fixed<input class="field mt-1" name="diamond_price" value="{{ $diamond?->price_value }}"></label>
        <label class="text-sm">Basis<select class="field mt-1" name="diamond_basis"><option value="per_carat">Per carat</option><option value="fixed" @selected($diamond?->price_basis === 'fixed')>Fixed</option></select></label>
        <label class="text-sm">Colour<input class="field mt-1" name="diamond_color" value="{{ $diamond?->color }}"></label>
        <label class="text-sm">Clarity<input class="field mt-1" name="diamond_clarity" value="{{ $diamond?->clarity }}"></label>
    </fieldset>
    <fieldset class="md:col-span-2 grid gap-3 border border-line p-4 md:grid-cols-3">
        <legend class="px-2 text-sm">Gemstone</legend>
        @php $stone = $product->gemstoneSpecs->first(); @endphp
        <label class="text-sm">Stone<input class="field mt-1" name="gemstone_type" value="{{ $stone?->stone_type }}"></label>
        <label class="text-sm">Carat<input class="field mt-1" name="gemstone_carat" value="{{ $stone?->carat }}"></label>
        <label class="text-sm">Value<input class="field mt-1" name="gemstone_price" value="{{ $stone?->price_value }}"></label>
    </fieldset>
    <label class="text-sm">Option name<input class="field mt-1" name="variant_name" value="{{ $product->variants->first()?->name }}"></label>
    <label class="text-sm">Option SKU<input class="field mt-1" name="variant_sku" value="{{ $product->variants->first()?->sku }}"></label>
    <label class="text-sm">Option price adjustment<input class="field mt-1" name="variant_price" value="{{ $product->variants->first()?->price_adjustment }}"></label>
    <div class="md:col-span-2"><button class="btn btn-primary" type="submit">Save product</button></div>
</form>
@if ($product->exists)
    <div class="mt-8">
        <h2 class="display text-2xl">Media</h2>
        <ul class="mt-3 space-y-2 text-sm">
            @foreach ($product->media as $media)
                <li class="flex flex-wrap items-center justify-between gap-3">
                    <span>{{ $media->type }} · {{ $media->is_cover ? 'Cover · ' : '' }}{{ $media->path }}</span>
                    <span class="flex gap-3">
                        @if ($media->type === 'image' && ! $media->is_cover)
                            <form method="post" action="{{ route('admin.media.cover', $media) }}">@csrf<button type="submit">Make cover</button></form>
                        @endif
                        <form method="post" action="{{ route('admin.media.move', $media) }}">@csrf<input type="hidden" name="direction" value="up"><button type="submit">Up</button></form>
                        <form method="post" action="{{ route('admin.media.move', $media) }}">@csrf<input type="hidden" name="direction" value="down"><button type="submit">Down</button></form>
                        <form method="post" action="{{ route('admin.media.destroy', $media) }}">@csrf @method('delete')<button type="submit">Remove</button></form>
                    </span>
                </li>
            @endforeach
        </ul>
        <h2 class="display mt-6 text-2xl">CAD files</h2>
        <ul class="mt-3 text-sm">
            @foreach ($product->cadFiles as $cad)
                <li><a href="{{ route('admin.cad.download', $cad) }}">{{ $cad->original_name }}</a></li>
            @endforeach
        </ul>
        <p class="mt-2 text-sm">Cached price {{ $product->cached_price ? \App\Support\Money::format($product->cached_price) : 'not calculated' }}</p>
        <form class="mt-4" method="post" action="{{ route('admin.products.destroy', $product) }}">@csrf @method('delete')<button class="text-sm text-maroon" type="submit">Archive product</button></form>
    </div>
@endif
@endsection
