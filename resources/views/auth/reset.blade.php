@extends('layouts.store')
@section('content')
<form method="post" action="{{ route('password.update') }}" class="container-page max-w-md py-16">
    @csrf
    <input type="hidden" name="token" value="{{ $token }}">
    <h1 class="display text-5xl text-maroon">Choose a password</h1>
    <label class="mt-6 block text-sm">Email<input class="field mt-1" type="email" name="email" value="{{ old('email', $email) }}" required></label>
    <label class="mt-3 block text-sm">Password<input class="field mt-1" type="password" name="password" required></label>
    <label class="mt-3 block text-sm">Confirm<input class="field mt-1" type="password" name="password_confirmation" required></label>
    <button class="btn btn-primary mt-6" type="submit">Update password</button>
</form>
@endsection
