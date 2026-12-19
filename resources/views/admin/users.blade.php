@extends('layouts.admin')
@section('content')
<h1 class="display text-4xl text-maroon">Staff</h1>
<form method="post" action="{{ route('admin.users.store') }}" class="mt-6 grid gap-3 md:grid-cols-2">@csrf
    <input class="field" name="name" placeholder="Name" required>
    <input class="field" type="email" name="email" placeholder="Email" required>
    <input class="field" type="password" name="password" placeholder="Password" required>
    <select class="field" name="role_id">@foreach ($roles as $role)<option value="{{ $role->id }}">{{ $role->name }}</option>@endforeach</select>
    <button class="btn btn-primary" type="submit">Create staff account</button>
</form>
<ul class="mt-6 text-sm">@foreach ($users as $user)<li>{{ $user->name }} · {{ $user->email }} · {{ $user->role?->name }}</li>@endforeach</ul>
<h2 class="display mt-8 text-2xl">Roles</h2>
@foreach ($roles as $role)<p class="mt-2 text-sm"><strong>{{ $role->name }}</strong> — {{ $role->permissions->pluck('slug')->join(', ') }}</p>@endforeach
@endsection
