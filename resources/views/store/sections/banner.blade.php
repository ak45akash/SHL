<section class="container-page py-10">
    <div data-reveal class="card flex flex-wrap items-center justify-between gap-4 p-8">
        <div>
            <h2 class="display text-3xl text-maroon">{{ $section->title }}</h2>
            <p class="mt-2 text-muted">{{ $section->subtitle }}</p>
        </div>
        @if (!empty($section->payload['cta_label']))
            <a class="btn btn-primary" href="{{ $section->payload['cta_url'] ?? route('catalogue') }}">{{ $section->payload['cta_label'] }}</a>
        @endif
    </div>
</section>
