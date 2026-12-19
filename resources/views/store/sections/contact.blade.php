<section class="border-t border-line bg-paper">
    <div class="container-page flex flex-wrap items-center justify-between gap-6 py-12">
        <div>
            <p class="eyebrow">Kathua</p>
            <h2 class="display text-4xl">{{ $section->title ?: 'Visit the store' }}</h2>
            <p class="mt-2 text-muted">{{ \App\Support\Settings::get('address') }} · {{ \App\Support\Settings::get('hours') }}</p>
        </div>
        <a class="btn btn-primary" href="{{ route('contact') }}">Contact</a>
    </div>
</section>
