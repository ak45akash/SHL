@extends('layouts.admin')
@section('content')
<h1 class="display text-4xl text-maroon">Categories</h1>
<form method="post" class="mt-6 grid max-w-lg gap-3">@csrf
    <input class="field" name="name" placeholder="Name" required>
    <select class="field" name="parent_id"><option value="">No parent</option>@foreach ($categories as $category)<option value="{{ $category->id }}">{{ $category->name }}</option>@endforeach</select>
    <textarea class="field" name="description" placeholder="Description"></textarea>
    <button class="btn btn-primary" type="submit">Add</button>
</form>
<ul class="mt-6 text-sm">@foreach ($categories as $category)<li>{{ $category->parent ? $category->parent->name.' / ' : '' }}{{ $category->name }}</li>@endforeach</ul>
@endsection
