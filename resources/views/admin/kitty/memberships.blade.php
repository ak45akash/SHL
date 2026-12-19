@extends('layouts.admin')
@section('content')
<h1 class="display text-4xl text-maroon">Memberships</h1>
@foreach ($memberships as $membership)
    <article class="card mt-4 p-4 text-sm">
        <p>{{ $membership->user->name }} · {{ $membership->plan->name }} · {{ $membership->status }}</p>
        @foreach ($membership->installments as $installment)
            <div class="mt-2 flex justify-between">
                <span>#{{ $installment->sequence }} {{ $installment->due_on->format('d M Y') }} {{ $installment->status }}</span>
                @if ($installment->status !== 'paid')
                    <form method="post" action="{{ route('admin.kitty.pay', $installment) }}">@csrf<button type="submit">Mark paid</button></form>
                @endif
            </div>
        @endforeach
        @if (in_array($membership->status, ['active','completed']))
            <form class="mt-3" method="post" action="{{ route('admin.kitty.redeem', $membership) }}">@csrf<button class="btn btn-gold" type="submit">Redeem</button></form>
        @endif
    </article>
@endforeach
<div class="mt-4">{{ $memberships->links() }}</div>
@endsection
