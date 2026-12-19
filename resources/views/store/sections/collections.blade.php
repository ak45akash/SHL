<section class="container-page py-16">
    <h2 class="display text-4xl">{{ $section->title ?: 'Curated edits' }}</h2>
    <div class="mt-8 grid gap-4 md:grid-cols-3">
        @foreach ($collections as $collection)
            <a data-reveal class="card p-6" href="{{ route('catalogue', ['collection' => $collection->id]) }}">
                <p class="eyebrow">Edit</p>
                <p class="display mt-2 text-3xl text-maroon">{{ $collection->name }}</p>
                <p class="mt-3 text-sm text-muted">{{ $collection->description }}</p>
            </a>
        @endforeach
    </div>
</section>
