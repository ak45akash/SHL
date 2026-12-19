@extends('layouts.store')
@section('content')
<div class="container-page py-12">
    <p class="eyebrow">Installment plans</p>
    <h1 class="display text-5xl text-maroon">Kitty plans</h1>
    <p class="mt-3 max-w-2xl text-muted">A plan shows only the benefit that has been configured. If none is set, none is promised.</p>
    <div class="mt-8 grid gap-5 md:grid-cols-2">
        @forelse ($plans as $plan)
            <article class="card p-6" data-reveal>
                <h2 class="display text-3xl">{{ $plan->name }}</h2>
                <p class="mt-3">{{ \App\Support\Money::format($plan->installment_amount) }} every {{ $plan->frequency === 'weekly' ? 'week' : 'month' }} for {{ $plan->duration_count }} installments.</p>
                <p class="mt-3 text-sm text-muted">{{ $plan->benefitSummary() }}</p>
                <a class="btn btn-primary mt-6" href="{{ route('kitty.show', $plan) }}">View terms</a>
            </article>
        @empty
            <p>No plans are open.</p>
        @endforelse
    </div>
</div>
@endsection
