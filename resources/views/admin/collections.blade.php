@extends('layouts.admin')
@section('content')
<h1 class="display text-4xl text-maroon">Collections</h1>
<form method="post" class="mt-6 grid max-w-lg gap-3">@csrf<input class="field" name="name" required><textarea class="field" name="description"></textarea><button class="btn btn-primary" type="submit">Add</button></form>
<ul class="mt-6 text-sm">@foreach ($collections as $collection)<li>{{ $collection->name }}</li>@endforeach</ul>
@endsection
