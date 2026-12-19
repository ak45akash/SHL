@extends('layouts.store')
@section('content')
<article class="container-page max-w-3xl py-12">
    <h1 class="display text-5xl text-maroon">{{ $page->title }}</h1>
    <div class="mt-6 whitespace-pre-line leading-relaxed text-muted">{{ $page->body }}</div>
</article>
@endsection
