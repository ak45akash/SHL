<section class="container-page py-16 md:py-24">
    <div class="mb-8 flex items-end justify-between gap-4">
        <div>
            <p class="eyebrow">Collections of form</p>
            <h2 class="display text-4xl md:text-5xl">{{ $section->title ?: 'Jewellery' }}</h2>
        </div>
        <a class="text-sm text-maroon" href="{{ route('catalogue') }}">View all</a>
    </div>
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        @foreach ($categories as $category)
            <a data-reveal href="{{ route('category', $category) }}" class="card p-6 hover:border-gold">
                <p class="display text-3xl text-maroon">{{ $category->name }}</p>
                <p class="mt-3 text-sm text-muted">{{ $category->description }}</p>
            </a>
        @endforeach
    </div>
</section>
