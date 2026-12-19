@extends('layouts.admin')
@section('content')
<h1 class="display text-4xl text-maroon">Coupons</h1>
<form method="post" action="{{ route('admin.coupons.store') }}" class="mt-6 grid gap-3 md:grid-cols-3">
    @csrf
    <label class="text-sm">Code<input class="field mt-1" name="code" required></label>
    <label class="text-sm">Type<select class="field mt-1" name="type"><option value="percent">Percent</option><option value="fixed">Fixed</option></select></label>
    <label class="text-sm">Value<input class="field mt-1" name="value" required></label>
    <label class="text-sm">Min cart<input class="field mt-1" name="min_cart"></label>
    <label class="text-sm">Max discount<input class="field mt-1" name="max_discount"></label>
    <label class="text-sm">Audience<select class="field mt-1" name="audience"><option value="all">All</option><option value="new">New customers</option><option value="selected">Selected customers</option></select></label>
    <label class="text-sm">Customer ids<input class="field mt-1" name="audience_ids" placeholder="1, 2"></label>
    <label class="text-sm">Include ids<input class="field mt-1" name="include_ids" placeholder="product, category, or collection ids"></label>
    <label class="text-sm">Exclude product ids<input class="field mt-1" name="exclude_product_ids"></label>
    <label class="text-sm">Exclude category ids<input class="field mt-1" name="exclude_category_ids"></label>
    <label class="text-sm">Starts<input class="field mt-1" type="datetime-local" name="starts_at"></label>
    <label class="text-sm">Ends<input class="field mt-1" type="datetime-local" name="ends_at"></label>
    <label class="text-sm">Use limit<input class="field mt-1" name="usage_limit"></label>
    <label class="text-sm">Per customer<input class="field mt-1" name="per_customer_limit"></label>
    <label class="text-sm">Applies to<select class="field mt-1" name="applies_to"><option value="all">All products</option><option value="categories">Categories</option><option value="products">Products</option><option value="collections">Collections</option></select></label>
    <label class="text-sm md:col-span-2">Description<input class="field mt-1" name="description"></label>
    <label class="text-sm">Components (hold Ctrl)<select class="field mt-1" name="discount_components[]" multiple>
        @foreach (['metal','diamond','gemstone','making','wastage','additional'] as $component)<option value="{{ $component }}" @selected($component==='making')>{{ $component }}</option>@endforeach
    </select></label>
    <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_automatic" value="1"> Automatic</label>
    <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_active" value="1" checked> Active</label>
    <div><button class="btn btn-primary" type="submit">Save coupon</button></div>
</form>
<table class="mt-8 w-full text-left text-sm"><thead><tr class="border-b"><th class="py-2">Code</th><th>Value</th><th>Uses</th><th></th></tr></thead><tbody>
@foreach ($coupons as $coupon)
<tr class="border-b border-line/70"><td class="py-2">{{ $coupon->code }}</td><td>{{ $coupon->type }} {{ $coupon->value }}</td><td>{{ $coupon->redemptions_count }}</td>
<td><form method="post" action="{{ route('admin.coupons.update', $coupon) }}">@csrf @method('put')<input type="hidden" name="is_active" value="{{ $coupon->is_active ? 0 : 1 }}"><button type="submit">{{ $coupon->is_active ? 'Disable' : 'Enable' }}</button></form></td></tr>
@endforeach
</tbody></table>
@endsection
