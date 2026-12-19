@extends('layouts.store')
@section('content')
<div class="container-page grid gap-10 py-12 md:grid-cols-2">
    <div>
        <p class="eyebrow">Write to the store</p>
        <h1 class="display text-5xl text-maroon">Contact</h1>
        <p class="mt-4 text-muted">{{ \App\Support\Settings::get('address') }}</p>
        <p class="text-muted">{{ \App\Support\Settings::get('hours') }}</p>
        @if (\App\Support\Settings::get('phone'))<p class="mt-2"><a href="tel:{{ \App\Support\Settings::get('phone') }}">{{ \App\Support\Settings::get('phone') }}</a></p>@endif
        @if (\App\Support\Settings::get('email'))<p><a href="mailto:{{ \App\Support\Settings::get('email') }}">{{ \App\Support\Settings::get('email') }}</a></p>@endif
    </div>
    <form method="post" action="{{ route('contact.send') }}" class="card grid gap-3 p-6">
        @csrf
        <label class="text-sm">Name<input class="field mt-1" name="name" value="{{ old('name') }}" required></label>
        <label class="text-sm">Email<input class="field mt-1" type="email" name="email" value="{{ old('email') }}" required></label>
        <label class="text-sm">Phone<input class="field mt-1" name="phone" value="{{ old('phone') }}"></label>
        <label class="text-sm">Subject<input class="field mt-1" name="subject" value="{{ old('subject') }}" required></label>
        <label class="text-sm">Message<textarea class="field mt-1" name="message" rows="5" required>{{ old('message') }}</textarea></label>
        <button class="btn btn-primary" type="submit">Send</button>
    </form>
</div>
@endsection
