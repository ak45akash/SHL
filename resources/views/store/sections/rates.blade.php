<section class="container-page py-16 md:py-20">
    <div class="card p-8 md:p-12">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="eyebrow">Entered by the store</p>
                <h2 class="display text-4xl">{{ $section->title ?: 'Gold & silver rates' }}</h2>
            </div>
            <a class="btn btn-gold" href="{{ route('rates') }}">Full rate card</a>
        </div>
        <div class="mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @forelse ($rates as $rate)
                <div data-reveal class="border border-line p-4">
                    <p class="text-xs uppercase tracking-[0.16em] text-muted">{{ $rate->metal?->name }} · {{ $rate->purity?->name }}</p>
                    <p class="display mt-2 text-3xl">{{ \App\Support\Money::format($rate->rate_per_gram) }}<span class="text-base text-muted"> / g</span></p>
                </div>
            @empty
                <p>Rates have not been published yet.</p>
            @endforelse
        </div>
    </div>
</section>
