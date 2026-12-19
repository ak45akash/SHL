@extends('layouts.store')
@section('content')
<div class="container-page py-12">
    <h1 class="display text-5xl text-maroon">Wallet</h1>
    <p class="display mt-3 text-4xl">{{ \App\Support\Money::format($wallet->balance) }}</p>
    <table class="mt-6 w-full text-left text-sm">
        <thead><tr class="border-b border-line"><th class="py-2">When</th><th>Entry</th><th>Amount</th><th>Balance</th></tr></thead>
        <tbody>
        @foreach ($entries as $entry)
            <tr class="border-b border-line/70"><td class="py-2">{{ $entry->created_at->format('d M Y') }}</td><td>{{ $entry->description }}</td><td>{{ $entry->direction === 'debit' ? '-' : '' }}{{ \App\Support\Money::format($entry->amount) }}</td><td>{{ \App\Support\Money::format($entry->balance_after) }}</td></tr>
        @endforeach
        </tbody>
    </table>
    <div class="mt-4">{{ $entries->links() }}</div>
</div>
@endsection
