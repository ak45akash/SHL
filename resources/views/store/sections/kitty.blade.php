<section class="bg-maroon text-ivory">
    <div class="container-page grid gap-8 py-16 md:grid-cols-2 md:py-20">
        <div>
            <p class="eyebrow text-gold-bright">Saving plans</p>
            <h2 class="display text-4xl md:text-5xl">{{ $section->title ?: 'Kitty plans' }}</h2>
            <p class="mt-4 max-w-md text-ivory/80">{{ $section->subtitle }}</p>
            <a class="btn btn-gold mt-6 border-gold-bright text-ivory" href="{{ route('kitty') }}">See plans</a>
        </div>
        <div class="space-y-4">
            @foreach ($plans as $plan)
                <article data-reveal class="border border-white/15 p-5">
                    <h3 class="display text-3xl">{{ $plan->name }}</h3>
                    <p class="mt-2">{{ \App\Support\Money::format($plan->installment_amount) }} · {{ $plan->frequency }} · {{ $plan->duration_count }} installments</p>
                    <p class="mt-2 text-sm text-ivory/75">{{ $plan->benefitSummary() }}</p>
                </article>
            @endforeach
        </div>
    </div>
</section>
