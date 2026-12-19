<dl class="space-y-2 text-sm">
    @foreach ($quote->components as $component)
        <div class="flex justify-between gap-4">
            <dt>{{ $component['label'] }}</dt>
            <dd>{{ \App\Support\Money::format($component['amount']) }}</dd>
        </div>
    @endforeach
    <div class="flex justify-between gap-4 border-t border-line pt-2">
        <dt>Subtotal</dt><dd>{{ \App\Support\Money::format($quote->subtotal) }}</dd>
    </div>
    @if (\App\Support\Money::comp($quote->discount, '0') === 1)
        <div class="flex justify-between gap-4"><dt>Discount</dt><dd>-{{ \App\Support\Money::format($quote->discount) }}</dd></div>
    @endif
    <div class="flex justify-between gap-4">
        <dt>{{ $quote->taxLabel }} {{ $quote->taxPercent }}%</dt>
        <dd>{{ \App\Support\Money::format($quote->tax) }}</dd>
    </div>
    <div class="flex justify-between gap-4 text-base text-maroon">
        <dt class="display text-2xl">Estimate</dt>
        <dd class="display text-2xl">{{ \App\Support\Money::format($quote->total) }}</dd>
    </div>
</dl>
@foreach ($quote->notes as $note)
    <p class="mt-3 text-xs text-muted">{{ $note }}</p>
@endforeach
