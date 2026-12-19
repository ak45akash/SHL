@extends('layouts.admin')
@section('content')
<h1 class="display text-4xl text-maroon">Settings</h1>
<form method="post" action="{{ route('admin.settings.update') }}" class="mt-6 grid gap-3 md:grid-cols-2">@csrf @method('put')
    @foreach (['business_name','tagline','phone','email','address','hours','whatsapp','currency_code','currency_symbol','tax_label','shipping_flat_rate','shipping_free_over','low_stock_threshold','diamond_default_per_carat','seo_title','seo_description','payment_webhook_secret'] as $key)
        <label class="text-sm">{{ str_replace('_',' ', $key) }}<input class="field mt-1" name="{{ $key }}" value="{{ $settings[$key] ?? '' }}"></label>
    @endforeach
    @foreach (['wallet_enabled','wallet_checkout_enabled','payment_sandbox_enabled','payment_store_enabled','rate_history_enabled','kitty_checkout_enabled'] as $flag)
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="{{ $flag }}" value="1" @checked(filter_var($settings[$flag] ?? false, FILTER_VALIDATE_BOOL))> {{ str_replace('_',' ', $flag) }}</label>
    @endforeach
    <button class="btn btn-primary" type="submit">Save settings</button>
</form>
<p class="mt-4 text-xs text-muted">Payment gateways stay in sandbox or pay-at-store until you add a provider and its credentials. Card numbers are never stored.</p>
@endsection
