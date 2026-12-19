@extends('layouts.store')

@section('content')
    @if (!empty($preview))
        <p class="bg-maroon px-4 py-2 text-center text-sm text-ivory">Preview includes sections that are not published.</p>
    @endif
    @forelse ($sections as $section)
        @if (view()->exists('store.sections.'.$section->type))
            @include('store.sections.'.$section->type, ['section' => $section])
        @endif
    @empty
        <section class="container-page py-24">
            <h1 class="display text-5xl text-maroon">Shri Harbans Lal Saraf Jewellers</h1>
            <p class="mt-4 text-muted">The homepage has no published sections yet.</p>
        </section>
    @endforelse
@endsection
