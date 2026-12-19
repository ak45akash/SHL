@extends('layouts.store')
@section('content')
<div class="container-page grid gap-10 py-12 lg:grid-cols-[1.1fr_0.9fr]">
    <div>
        <h1 class="display text-5xl text-maroon">Checkout</h1>
        <p class="mt-2 text-sm text-muted">This total uses the rates saved at this moment. The order keeps that snapshot.</p>
        <form method="post" action="{{ route('checkout.store') }}" class="mt-6 grid gap-3" x-data="{
            addresses: @js($addresses),
            fill(id) {
                const address = this.addresses.find((item) => String(item.id) === String(id));
                if (!address) return;
                for (const key of ['name','phone','line1','line2','city','state','postal_code']) {
                    const field = this.$root.querySelector('[name=' + key + ']');
                    if (field) field.value = address[key] || '';
                }
            }
        }">
            @csrf
            @if ($addresses->isNotEmpty())
                <label class="text-sm">Saved address
                    <select class="field mt-1" @change="fill($event.target.value)">
                        <option value="">Enter a new address</option>
                        @foreach ($addresses as $address)
                            <option value="{{ $address->id }}">{{ $address->label ?: $address->name }} · {{ $address->city }}</option>
                        @endforeach
                    </select>
                </label>
            @endif
            <label class="text-sm">Full name<input class="field mt-1" name="name" value="{{ old('name', auth()->user()->name) }}" required></label>
            <label class="text-sm">Phone<input class="field mt-1" name="phone" value="{{ old('phone', auth()->user()->phone) }}"></label>
            <label class="text-sm">Address<input class="field mt-1" name="line1" value="{{ old('line1') }}" required></label>
            <label class="text-sm">Address line 2<input class="field mt-1" name="line2" value="{{ old('line2') }}"></label>
            <div class="grid gap-3 md:grid-cols-3">
                <label class="text-sm">City<input class="field mt-1" name="city" value="{{ old('city', 'Kathua') }}" required></label>
                <label class="text-sm">State<input class="field mt-1" name="state" value="{{ old('state', 'Jammu & Kashmir') }}" required></label>
                <label class="text-sm">PIN<input class="field mt-1" name="postal_code" value="{{ old('postal_code') }}" required></label>
            </div>
            <label class="text-sm">Note<textarea class="field mt-1" name="customer_note">{{ old('customer_note') }}</textarea></label>
            <fieldset>
                <legend class="text-sm">Payment</legend>
                @if (\App\Support\Settings::bool('payment_sandbox_enabled', true))
                    <label class="mt-2 flex gap-2 text-sm"><input type="radio" name="payment_method" value="sandbox" checked> Sandbox payment (no real charge)</label>
                @endif
                @if (\App\Support\Settings::bool('payment_store_enabled', true))
                    <label class="mt-2 flex gap-2 text-sm"><input type="radio" name="payment_method" value="pay_at_store" @checked(!\App\Support\Settings::bool('payment_sandbox_enabled', true))> Pay at the store</label>
                @endif
            </fieldset>
            @if ($wallet && \App\Support\Settings::bool('wallet_checkout_enabled', true))
                <label class="flex gap-2 text-sm"><input type="checkbox" name="use_wallet" value="1"> Use wallet balance ({{ \App\Support\Money::format($wallet->balance) }})</label>
            @endif
            @if ($memberships->isNotEmpty())
                <label class="text-sm">Apply a completed kitty making-charge waiver
                    <select class="field mt-1" name="kitty_membership_id">
                        <option value="">Do not apply</option>
                        @foreach ($memberships as $membership)
                            @if ($membership->plan->benefit_type === 'making_charge_waiver')
                                <option value="{{ $membership->id }}">{{ $membership->plan->name }}</option>
                            @endif
                        @endforeach
                    </select>
                </label>
            @endif
            <button class="btn btn-primary" type="submit">Place order</button>
        </form>
    </div>
    <aside class="card h-fit p-5">
        <h2 class="display text-3xl">Order</h2>
        <ul class="mt-4 space-y-3 text-sm">
            @foreach ($preview['lines'] as $line)
                <li class="flex justify-between gap-3">
                    <span>{{ $line['product']->name }} × {{ $line['item']->quantity }}
                        @if ($line['item']->options)<span class="block text-muted">{{ collect($line['item']->options)->implode(', ') }}</span>@endif
                    </span>
                    <span>{{ \App\Support\Money::format($line['quote']->subtotal) }}</span>
                </li>
            @endforeach
        </ul>
        <dl class="mt-4 space-y-1 text-sm">
            <div class="flex justify-between"><dt>Subtotal</dt><dd>{{ \App\Support\Money::format($preview['subtotal']) }}</dd></div>
            <div class="flex justify-between"><dt>Discount</dt><dd>{{ \App\Support\Money::format($preview['discount']) }}</dd></div>
            <div class="flex justify-between"><dt>Tax</dt><dd>{{ \App\Support\Money::format($preview['tax']) }}</dd></div>
            <div class="flex justify-between"><dt>Shipping</dt><dd>{{ \App\Support\Money::format($preview['shipping']) }}</dd></div>
        </dl>
        <p class="mt-4 display text-3xl">{{ \App\Support\Money::format($preview['total']) }}</p>
        <p class="mt-2 text-xs text-muted">Wallet and a kitty waiver, if you choose them, are applied when the order is placed.</p>
    </aside>
</div>
@endsection
