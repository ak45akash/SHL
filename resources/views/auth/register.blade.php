@extends('layouts.store')
@section('content')
<form method="post" action="{{ route('register') }}" class="container-page max-w-md py-16">
    @csrf
    <h1 class="display text-5xl text-maroon">Create account</h1>
    <label class="mt-6 block text-sm">Name<input class="field mt-1" name="name" value="{{ old('name') }}" required></label>
    <label class="mt-3 block text-sm">Email<input class="field mt-1" type="email" name="email" value="{{ old('email') }}" required></label>
    <label class="mt-3 block text-sm">Phone<input class="field mt-1" name="phone" value="{{ old('phone') }}"></label>
    <label class="mt-3 block text-sm">Password<input class="field mt-1" type="password" name="password" required autocomplete="new-password"></label>
    <label class="mt-3 block text-sm">Confirm<input class="field mt-1" type="password" name="password_confirmation" required></label>
    <button class="btn btn-primary mt-6" type="submit">Register</button>
</form>
@endsection
