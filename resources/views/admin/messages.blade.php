@extends('layouts.admin')
@section('content')
<h1 class="display text-4xl text-maroon">Messages</h1>
@foreach ($messages as $message)
    <article class="card mt-4 p-4 text-sm"><p>{{ $message->name }} · {{ $message->email }} · {{ $message->subject }}</p><p class="mt-2">{{ $message->message }}</p></article>
@endforeach
<div class="mt-4">{{ $messages->links() }}</div>
@endsection
