@extends('layouts.store')
@section('content')
<form method="post" action="{{ route('account.profile.update') }}" class="container-page max-w-lg py-12">
    @csrf @method('put')
    <h1 class="display text-5xl text-maroon">Profile</h1>
    <label class="mt-6 block text-sm">Name<input class="field mt-1" name="name" value="{{ old('name', auth()->user()->name) }}" required></label>
    <label class="mt-3 block text-sm">Email<input class="field mt-1" type="email" name="email" value="{{ old('email', auth()->user()->email) }}" required></label>
    <label class="mt-3 block text-sm">Phone<input class="field mt-1" name="phone" value="{{ old('phone', auth()->user()->phone) }}"></label>
    <label class="mt-3 block text-sm">New password<input class="field mt-1" type="password" name="password" autocomplete="new-password"></label>
    <label class="mt-3 block text-sm">Confirm<input class="field mt-1" type="password" name="password_confirmation"></label>
    <button class="btn btn-primary mt-6" type="submit">Save</button>
</form>
<form method="post" action="{{ route('account.preferences') }}" class="container-page max-w-lg pb-12 text-sm">
    <h2 class="display text-2xl">Emails</h2>
    <div class="mt-3 space-y-2">
        @csrf @method('put')
        <label class="flex gap-2"><input type="checkbox" name="order_email" value="1" checked> Order updates</label>
        <label class="flex gap-2"><input type="checkbox" name="kitty_email" value="1" checked> Kitty reminders</label>
        <button class="btn btn-gold" type="submit">Save preferences</button>
    </div>
</form>
@endsection
