@extends('layouts.store')
@section('content')
<div class="container-page grid gap-8 py-12 md:grid-cols-2">
    <div>
        <h1 class="display text-4xl text-maroon">Addresses</h1>
        @foreach ($addresses as $address)
            <article class="card mt-4 p-4 text-sm">
                <p>{{ $address->name }} · {{ $address->line1 }}, {{ $address->city }} {{ $address->postal_code }}</p>
                <form method="post" action="{{ route('account.addresses.destroy', $address) }}">@csrf @method('delete')<button class="text-maroon" type="submit">Remove</button></form>
            </article>
        @endforeach
    </div>
    <form method="post" action="{{ route('account.addresses.store') }}" class="grid gap-3">
        @csrf
        <label class="text-sm">Name<input class="field mt-1" name="name" required></label>
        <label class="text-sm">Phone<input class="field mt-1" name="phone"></label>
        <label class="text-sm">Line 1<input class="field mt-1" name="line1" required></label>
        <label class="text-sm">Line 2<input class="field mt-1" name="line2"></label>
        <label class="text-sm">City<input class="field mt-1" name="city" required></label>
        <label class="text-sm">State<input class="field mt-1" name="state" required></label>
        <label class="text-sm">PIN<input class="field mt-1" name="postal_code" required></label>
        <label class="flex gap-2 text-sm"><input type="checkbox" name="is_default" value="1"> Default</label>
        <button class="btn btn-primary" type="submit">Save address</button>
    </form>
</div>
@endsection
