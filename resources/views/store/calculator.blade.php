@extends('layouts.store')
@section('content')
<div class="container-page grid gap-10 py-12 lg:grid-cols-2">
    <div>
        <p class="eyebrow">Same rules as checkout</p>
        <h1 class="display text-5xl text-maroon">Jewellery calculator</h1>
        <p class="mt-3 text-muted">Estimates use the pricing rules and rates saved in the admin. Leave making and wastage blank to use the store defaults.</p>
        <form method="post" action="{{ route('calculator.quote') }}" class="mt-6 grid gap-3">
            @csrf
            <label class="text-sm">Metal<select class="field mt-1" name="metal_id" required>@foreach ($metals as $metal)<option value="{{ $metal->id }}" @selected(old('metal_id', $input['metal_id'] ?? '') == $metal->id)>{{ $metal->name }}</option>@endforeach</select></label>
            <label class="text-sm">Purity<select class="field mt-1" name="purity_option_id" required>@foreach ($metals as $metal)@foreach ($metal->purities as $purity)<option value="{{ $purity->id }}" @selected(old('purity_option_id', $input['purity_option_id'] ?? '') == $purity->id)>{{ $metal->name }} {{ $purity->name }}</option>@endforeach @endforeach</select></label>
            <label class="text-sm">Net weight (grams)<input class="field mt-1" name="net_weight" value="{{ old('net_weight', $input['net_weight'] ?? '') }}" required inputmode="decimal"></label>
            <label class="text-sm">Category for rule overrides<select class="field mt-1" name="category_id"><option value="">Store default</option>@foreach ($categories as $category)<option value="{{ $category->id }}">{{ $category->name }}</option>@endforeach</select></label>
            <div class="grid grid-cols-2 gap-3">
                <label class="text-sm">Making type<select class="field mt-1" name="making_type"><option value="">Store rule</option><option value="percent">Percent</option><option value="fixed">Fixed</option></select></label>
                <label class="text-sm">Making value<input class="field mt-1" name="making_value" inputmode="decimal"></label>
                <label class="text-sm">Wastage type<select class="field mt-1" name="wastage_type"><option value="">Store rule</option><option value="percent">Percent</option><option value="fixed">Fixed</option></select></label>
                <label class="text-sm">Wastage value<input class="field mt-1" name="wastage_value" inputmode="decimal"></label>
            </div>
            <label class="text-sm">Other charges<input class="field mt-1" name="additional_charges" inputmode="decimal"></label>
            <div class="grid grid-cols-2 gap-3">
                <label class="text-sm">Diamond carat<input class="field mt-1" name="diamond_carat" inputmode="decimal"></label>
                <label class="text-sm">Diamond rate / ct<input class="field mt-1" name="diamond_rate" value="{{ \App\Support\Settings::get('diamond_default_per_carat') }}" inputmode="decimal"></label>
                <label class="text-sm">Gemstone value<input class="field mt-1" name="gemstone_value" inputmode="decimal"></label>
                <label class="text-sm">Gemstone<input class="field mt-1" name="gemstone_type"></label>
            </div>
            <button class="btn btn-primary" type="submit">Estimate</button>
        </form>
    </div>
    <div>
        @if ($quote)
            <div class="card p-6" aria-live="polite">@include('partials.quote', ['quote' => $quote])</div>
        @else
            <div class="card p-8 text-muted">Enter a weight and purity to see a breakdown.</div>
        @endif
    </div>
</div>
@endsection
