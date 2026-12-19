@extends('layouts.store')
@section('content')
<form method="post" action="{{ route('login') }}" class="container-page max-w-md py-16">
    @csrf
    <h1 class="display text-5xl text-maroon">Sign in</h1>
    <label class="mt-6 block text-sm">Email<input class="field mt-1" type="email" name="email" value="{{ old('email') }}" required autocomplete="username"></label>
    <label class="mt-3 block text-sm">Password<input class="field mt-1" type="password" name="password" required autocomplete="current-password"></label>
    <label class="mt-3 flex gap-2 text-sm"><input type="checkbox" name="remember" value="1"> Remember me</label>
    <button class="btn btn-primary mt-6" type="submit">Sign in</button>
    <p class="mt-4 text-sm"><a href="{{ route('password.request') }}">Forgot password</a> · <a href="{{ route('register') }}">Create an account</a></p>
</form>
@endsection
