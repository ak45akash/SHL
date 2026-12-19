@extends('layouts.store')
@section('content')
<div class="container-page max-w-3xl py-12">
    <p class="eyebrow">Kitty plan</p>
    <h1 class="display text-5xl text-maroon">{{ $plan->name }}</h1>
    <p class="mt-4 text-lg">{{ \App\Support\Money::format($plan->installment_amount) }} · {{ $plan->frequency }} · {{ $plan->duration_count }} installments</p>
    <div class="prose mt-6 max-w-none text-muted">{!! nl2br(e($plan->description)) !!}</div>
    <h2 class="display mt-8 text-2xl">Eligibility</h2>
    <p class="mt-2">{{ $plan->eligibility }}</p>
    <h2 class="display mt-8 text-2xl">Benefit</h2>
    <p class="mt-2">{{ $plan->benefitSummary() }}</p>
    <h2 class="display mt-8 text-2xl">Terms</h2>
    <div class="mt-2 whitespace-pre-line text-sm text-muted">{{ $plan->terms }}</div>
    @auth
        <form class="mt-8" method="post" action="{{ route('kitty.enroll', $plan) }}">@csrf<button class="btn btn-primary" type="submit">Enrol</button></form>
    @else
        <p class="mt-8"><a class="btn btn-primary" href="{{ route('login') }}">Sign in to enrol</a></p>
    @endauth
</div>
@endsection
