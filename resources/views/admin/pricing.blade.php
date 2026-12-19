@extends('layouts.admin')
@section('content')
<h1 class="display text-4xl text-maroon">Pricing rules</h1>
<form method="post" action="{{ route('admin.pricing.store') }}" class="mt-6 grid gap-3 md:grid-cols-3">@csrf
    <input class="field" name="name" placeholder="Name" required>
    <select class="field" name="component"><option>making</option><option>wastage</option><option>tax</option><option>additional</option></select>
    <select class="field" name="calc_type"><option value="percent">Percent</option><option value="fixed">Fixed</option></select>
    <input class="field" name="value" placeholder="Value" required>
    <select class="field" name="scope"><option value="global">Global</option><option value="category">Category</option><option value="product">Product</option></select>
    <input class="field" name="scope_id" placeholder="Scope id">
    <button class="btn btn-primary" type="submit">Save rule</button>
</form>
<ul class="mt-6 text-sm">@foreach ($rules as $rule)<li>{{ $rule->name }} · {{ $rule->scope }} · {{ $rule->component }} {{ $rule->calc_type }} {{ $rule->value }}</li>@endforeach</ul>
@endsection
