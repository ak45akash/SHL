@extends('layouts.admin')
@section('content')
<h1 class="display text-4xl text-maroon">Rates</h1>
<form method="post" action="{{ route('admin.rates.store') }}" class="mt-6 grid gap-3 md:grid-cols-2">@csrf
    <label class="text-sm">Metal<select class="field mt-1" name="metal_id">@foreach ($metals as $metal)<option value="{{ $metal->id }}">{{ $metal->name }}</option>@endforeach</select></label>
    <label class="text-sm">Purity<select class="field mt-1" name="purity_option_id">@foreach ($metals as $metal)@foreach ($metal->purities as $purity)<option value="{{ $purity->id }}">{{ $metal->name }} {{ $purity->name }}</option>@endforeach @endforeach</select></label>
    <label class="text-sm">Rate per gram<input class="field mt-1" name="rate_per_gram" required></label>
    <label class="text-sm">Effective<input class="field mt-1" type="datetime-local" name="effective_at" required></label>
    <label class="text-sm md:col-span-2">Note<input class="field mt-1" name="source_note"></label>
    <button class="btn btn-primary" type="submit">Save rate</button>
</form>
<h2 class="display mt-8 text-2xl">Current</h2>
<ul class="text-sm">@foreach ($current as $rate)<li>{{ $rate->metal?->name }} {{ $rate->purity?->name }} · {{ \App\Support\Money::format($rate->rate_per_gram) }}/g</li>@endforeach</ul>
<div class="mt-4">{{ $history->links() }}</div>
@endsection
