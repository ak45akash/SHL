@extends('layouts.admin')
@section('content')
<h1 class="display text-4xl text-maroon">Wallet ledger</h1>
<form method="post" class="mt-6 grid max-w-xl gap-3">@csrf
    <label class="text-sm">Customer user id<input class="field mt-1" name="user_id" required></label>
    <label class="text-sm">Direction<select class="field mt-1" name="direction"><option value="credit">Credit</option><option value="debit">Debit</option></select></label>
    <label class="text-sm">Amount<input class="field mt-1" name="amount" required></label>
    <label class="text-sm">Reason<input class="field mt-1" name="description" required></label>
    <button class="btn btn-primary" type="submit">Post entry</button>
</form>
<table class="mt-8 w-full text-left text-sm"><tbody>
@foreach ($entries as $entry)<tr class="border-b border-line"><td class="py-2">{{ $entry->created_at->format('d M Y') }}</td><td>{{ $entry->wallet?->user?->email }}</td><td>{{ $entry->direction }} {{ \App\Support\Money::format($entry->amount) }}</td><td>{{ $entry->description }}</td><td>{{ $entry->staff?->name }}</td></tr>@endforeach
</tbody></table>
<div class="mt-4">{{ $entries->links() }}</div>
@endsection
