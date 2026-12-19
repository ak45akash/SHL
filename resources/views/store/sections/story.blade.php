<section class="container-page grid gap-10 py-16 md:grid-cols-2 md:py-24">
    <div data-reveal>
        <p class="eyebrow">The house</p>
        <h2 class="display text-4xl md:text-5xl">{{ $section->title }}</h2>
    </div>
    <div data-reveal class="text-lg leading-relaxed text-muted">
        {!! nl2br(e($section->body)) !!}
        <div class="gold-rule my-6"></div>
        <a class="text-maroon" href="{{ route('page', 'about') }}">About the store</a>
    </div>
</section>
