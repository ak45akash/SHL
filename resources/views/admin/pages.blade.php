@extends('layouts.admin')
@section('content')
<h1 class="display text-4xl text-maroon">Pages</h1>
@foreach ($pages as $page)
<form method="post" action="{{ route('admin.pages.update', $page) }}" class="card mt-4 grid gap-2 p-4">@csrf @method('put')
    <input class="field" name="title" value="{{ $page->title }}">
    <textarea class="field" name="body" rows="6">{{ $page->body }}</textarea>
    <input class="field" name="meta_title" value="{{ $page->meta_title }}" placeholder="Meta title">
    <input class="field" name="meta_description" value="{{ $page->meta_description }}" placeholder="Meta description">
    <label class="text-sm"><input type="checkbox" name="is_published" value="1" @checked($page->is_published)> Published</label>
    <button class="btn btn-gold" type="submit">Save {{ $page->slug }}</button>
</form>
@endforeach
@endsection
