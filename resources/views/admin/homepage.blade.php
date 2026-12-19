@extends('layouts.admin')
@section('content')
<div class="flex items-center justify-between"><h1 class="display text-4xl text-maroon">Homepage</h1><a class="btn btn-gold" href="{{ route('home', ['preview' => 1]) }}">Preview</a></div>
<form method="post" action="{{ route('admin.homepage.store') }}" class="mt-6 grid gap-3 md:grid-cols-2">@csrf
    <select class="field" name="type"><option>hero</option><option>categories</option><option>products</option><option>collections</option><option>rates</option><option>kitty</option><option>story</option><option>contact</option><option>banner</option></select>
    <select class="field" name="variant"><option value="single">Single image hero</option><option value="carousel">Carousel hero</option><option value="video">Video hero</option></select>
    <input class="field" name="title" placeholder="Title">
    <input class="field" name="subtitle" placeholder="Subtitle">
    <textarea class="field md:col-span-2" name="body" placeholder="Body"></textarea>
    <input class="field" name="cta_label" placeholder="CTA label">
    <input class="field" name="cta_url" placeholder="CTA url">
    <input class="field" name="slide_title" placeholder="First slide title">
    <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="autoplay" value="1"> Autoplay</label>
    <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_active" value="1" checked> Published</label>
    <button class="btn btn-primary" type="submit">Add section</button>
</form>
@foreach ($sections as $section)
    <article class="card mt-4 p-4 text-sm">
        <p>{{ $section->sort }} · {{ $section->type }} · {{ $section->is_active ? 'Live' : 'Hidden' }}</p>
        <form class="mt-3 grid gap-2 md:grid-cols-2" method="post" action="{{ route('admin.homepage.update', $section) }}">@csrf @method('put')
            <input class="field" name="title" value="{{ $section->title }}">
            <input class="field" name="subtitle" value="{{ $section->subtitle }}">
            <textarea class="field md:col-span-2" name="body" rows="3">{{ $section->body }}</textarea>
            <input class="field" name="cta_label" value="{{ $section->payload['cta_label'] ?? '' }}" placeholder="CTA label">
            <input class="field" name="cta_url" value="{{ $section->payload['cta_url'] ?? '' }}" placeholder="CTA url">
            <input class="field w-24" name="sort" value="{{ $section->sort }}">
            <input class="field w-32" name="duration" value="{{ $section->payload['duration'] ?? 6000 }}">
            <label class="text-sm"><input type="checkbox" name="autoplay" value="1" @checked($section->payload['autoplay'] ?? false)> Autoplay</label>
            <label class="text-sm"><input type="checkbox" name="is_active" value="1" @checked($section->is_active)> Live</label>
            <button class="btn btn-gold" type="submit">Update section</button>
        </form>
        <ul class="mt-3">@foreach ($section->slides as $slide)<li>{{ $slide->title ?: 'Untitled slide' }} <form class="inline" method="post" action="{{ route('admin.slides.destroy', $slide) }}">@csrf @method('delete')<button type="submit">Remove slide</button></form></li>@endforeach</ul>
        <form class="mt-3 grid gap-2 md:grid-cols-2" method="post" action="{{ route('admin.slides.store', $section) }}" enctype="multipart/form-data">@csrf
            <input class="field" name="title" placeholder="Slide title">
            <input class="field" name="description" placeholder="Slide description">
            <input class="field" name="cta_label" placeholder="Slide CTA">
            <input class="field" name="cta_url" placeholder="Slide link">
            <input class="field" type="file" name="image" accept="image/*">
            <button class="btn btn-gold" type="submit">Add slide</button>
        </form>
        <form class="mt-3" method="post" action="{{ route('admin.homepage.destroy', $section) }}">@csrf @method('delete')<button class="text-maroon" type="submit">Delete section</button></form>
    </article>
@endforeach
@endsection
