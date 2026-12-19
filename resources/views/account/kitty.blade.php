@extends('layouts.store')
@section('content')
<div class="container-page py-12">
    <h1 class="display text-5xl text-maroon">Your kitty plans</h1>
    @forelse ($memberships as $membership)
        <article class="card mt-6 p-5">
            <h2 class="display text-3xl">{{ $membership->plan->name }}</h2>
            <p class="text-sm text-muted">{{ $membership->status }} · matures {{ optional($membership->matures_at)->format('d M Y') }}</p>
            <p class="mt-2 text-sm">{{ $membership->plan->benefitSummary() }}</p>
            <ul class="mt-4 space-y-2 text-sm">
                @foreach ($membership->installments as $installment)
                    <li class="flex flex-wrap items-center justify-between gap-2 border-b border-line py-2">
                        <span>#{{ $installment->sequence }} · due {{ $installment->due_on->format('d M Y') }} · {{ \App\Support\Money::format($installment->amount) }} · {{ $installment->status }}</span>
                        @if ($sandbox && $installment->status !== 'paid')
                            <form method="post" action="{{ route('account.kitty.pay', $installment) }}">@csrf<button class="btn btn-gold" type="submit">Simulate payment</button></form>
                        @endif
                    </li>
                @endforeach
            </ul>
        </article>
    @empty
        <p class="mt-4">You have not enrolled in a plan. <a class="text-maroon" href="{{ route('kitty') }}">See plans</a></p>
    @endforelse
</div>
@endsection
