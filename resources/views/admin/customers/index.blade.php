@extends('layouts.admin')
@section('content')
<h1 class="display text-4xl text-maroon">Customers</h1>
<form class="mt-4" method="get"><input class="field max-w-sm" name="q" value="{{ request('q') }}" placeholder="Name or email"></form>
<ul class="mt-6 space-y-2 text-sm">@foreach ($customers as $customer)<li><a href="{{ route('admin.customers.show', $customer) }}">{{ $customer->name }}</a> · {{ $customer->email }} · {{ $customer->role?->name }} · {{ $customer->status }}</li>@endforeach</ul>
<div class="mt-4">{{ $customers->links() }}</div>
@endsection
