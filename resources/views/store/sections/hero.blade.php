@php $payload = $section->payload ?? []; $variant = $payload['variant'] ?? 'single'; @endphp
<section class="border-b border-line bg-paper" data-hero>
    @if ($variant === 'carousel' && $section->slides->isNotEmpty())
        <div class="swiper" data-hero-swiper data-autoplay="{{ !empty($payload['autoplay']) ? 'true' : 'false' }}" data-delay="{{ $payload['duration'] ?? 6000 }}">
            <div class="swiper-wrapper">
                @foreach ($section->slides as $slide)
                    <div class="swiper-slide">
                        <div class="container-page grid items-center gap-10 py-16 md:grid-cols-[1.1fr_.9fr] md:py-24">
                            <div>
                                <p class="eyebrow" data-hero-item>Kathua</p>
                                <h1 class="display mt-4 text-5xl text-maroon md:text-7xl" data-hero-item>{{ $slide->title ?: $section->title }}</h1>
                                <p class="mt-5 max-w-xl text-lg text-muted" data-hero-item>{{ $slide->description ?: $section->subtitle }}</p>
                                @if ($slide->cta_label)
                                    <a class="btn btn-primary mt-8" data-hero-item href="{{ $slide->cta_url ?: route('catalogue') }}">{{ $slide->cta_label }}</a>
                                @endif
                            </div>
                            <div class="flex justify-center" data-hero-item>
                                @if ($slide->image_path)
                                    <img src="{{ \App\Support\Media::url($slide->image_path) }}" alt="{{ $slide->alt ?: $slide->title }}" class="max-h-[420px] rounded-full border border-gold/50 object-cover">
                                @else
                                    <img src="{{ asset('brand/logo.png') }}" alt="{{ $slide->alt ?: 'Shri Harbans Lal Saraf Jewellers' }}" class="h-72 w-72 rounded-full border border-gold/40 bg-ivory object-cover shadow-[0_20px_60px_rgba(109,36,50,0.08)]">
                                @endif
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
            <div class="swiper-pagination !bottom-6"></div>
            <button class="swiper-button-prev !text-maroon" type="button" aria-label="Previous slide"></button>
            <button class="swiper-button-next !text-maroon" type="button" aria-label="Next slide"></button>
        </div>
    @elseif ($variant === 'video' && !empty($payload['video']))
        <div class="relative">
            <video class="max-h-[70vh] w-full object-cover" data-hero-video data-autoplay="{{ !empty($payload['autoplay']) ? 'true' : 'false' }}" @if(!empty($payload['loop'])) loop @endif muted playsinline poster="{{ \App\Support\Media::url($payload['poster'] ?? null) }}">
                <source src="{{ \App\Support\Media::url($payload['video']) }}">
            </video>
            <div class="absolute inset-0 flex items-end bg-gradient-to-t from-ink/70 to-transparent">
                <div class="container-page pb-12 text-ivory">
                    <h1 class="display text-5xl">{{ $section->title }}</h1>
                    <p class="mt-3 max-w-xl">{{ $section->subtitle }}</p>
                </div>
            </div>
        </div>
    @else
        <div class="container-page grid items-center gap-10 py-16 md:grid-cols-[1.15fr_.85fr] md:py-24">
            <div>
                <p class="eyebrow" data-hero-item>Shri Harbans Lal Saraf Jewellers</p>
                <h1 class="display mt-4 text-5xl leading-[0.95] text-maroon md:text-7xl" data-hero-item>{{ $section->title }}</h1>
                <p class="mt-6 max-w-xl text-lg text-muted" data-hero-item>{{ $section->subtitle }}</p>
                <div class="mt-8 flex flex-wrap gap-3" data-hero-item>
                    @if (!empty($payload['cta_label']))
                        <a class="btn btn-primary" href="{{ $payload['cta_url'] ?: route('catalogue') }}">{{ $payload['cta_label'] }}</a>
                    @endif
                    @if (!empty($payload['secondary_cta_label']))
                        <a class="btn btn-gold" href="{{ $payload['secondary_cta_url'] ?: route('rates') }}">{{ $payload['secondary_cta_label'] }}</a>
                    @endif
                </div>
            </div>
            <div class="flex justify-center" data-hero-item>
                <img src="{{ \App\Support\Media::url($payload['image'] ?? null) ?: asset('brand/logo.png') }}" alt="{{ $payload['alt'] ?? 'Shri Harbans Lal Saraf Jewellers' }}" class="h-72 w-72 rounded-full border border-gold/50 bg-ivory object-cover md:h-96 md:w-96">
            </div>
        </div>
    @endif
</section>
