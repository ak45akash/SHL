@extends('layouts.store')
@section('content')
<form method="post" action="{{ route('password.email') }}" class="container-page max-w-md py-16">
    @csrf
    <h1 class="display text-5xl text-maroon">Reset password</h1>
    <label class="mt-6 block text-sm">Email<input class="field mt-1" type="email" name="email" required></label>
    <button class="btn btn-primary mt-6" type="submit">Send link</button>
</form>
@endsection
