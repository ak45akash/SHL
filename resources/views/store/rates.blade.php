@extends('layouts.store')
@section('content')
<div class="container-page py-12">
    <p class="eyebrow">Store rates</p>
    <h1 class="display text-5xl text-maroon">Gold & silver</h1>
    <p class="mt-3 max-w-2xl text-muted">These figures are the rates entered by the jeweller. They are not a live market feed. A piece is priced again at billing, and that figure is what your order keeps.</p>
    <div class="mt-8 grid gap-4 md:grid-cols-3">
        @foreach ($rates as $rate)
            <article class="card p-5" data-reveal>
                <p class="text-xs uppercase tracking-[0.16em] text-muted">{{ $rate->metal?->name }}</p>
                <h2 class="display text-3xl">{{ $rate->purity?->name }}</h2>
                <p class="mt-3 display text-4xl text-maroon">{{ \App\Support\Money::format($rate->rate_per_gram) }} <span class="text-base text-muted">/ g</span></p>
                <p class="mt-2 text-xs text-muted">Effective {{ $rate->effective_at->timezone(config('app.timezone'))->format('d M Y, H:i') }}</p>
            </article>
        @endforeach
    </div>
    @if ($history)
        <h2 class="display mt-14 text-3xl">History</h2>
        <div class="mt-4 overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead><tr class="border-b border-line"><th class="py-2">When</th><th>Metal</th><th>Purity</th><th>Rate / g</th><th>Note</th></tr></thead>
                <tbody>
                @foreach ($history as $rate)
                    <tr class="border-b border-line/70"><td class="py-2">{{ $rate->effective_at->format('d M Y H:i') }}</td><td>{{ $rate->metal?->name }}</td><td>{{ $rate->purity?->name }}</td><td>{{ \App\Support\Money::format($rate->rate_per_gram) }}</td><td>{{ $rate->source_note }}</td></tr>
                @endforeach
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $history->links() }}</div>
    @endif
</div>
@endsection
