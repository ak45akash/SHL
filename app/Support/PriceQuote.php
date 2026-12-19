<?php

namespace App\Support;

final class PriceQuote
{
    /**
     * @param  array<string, array{label: string, amount: string}>  $components
     * @param  list<string>  $notes
     * @param  list<array<string, mixed>>  $rates
     */
    public function __construct(
        public array $components,
        public string $subtotal,
        public string $discount,
        public string $tax,
        public string $total,
        public array $rates = [],
        public array $notes = [],
        public bool $estimate = true,
        public string $currency = 'INR',
        public ?string $taxLabel = null,
        public string $taxPercent = '0.00',
    ) {}

    public function component(string $key): string
    {
        return $this->components[$key]['amount'] ?? Money::zero();
    }

    public function withDiscount(string $discount): self
    {
        $discount = Money::min(Money::max($discount, '0'), $this->subtotal);
        $taxable = Money::sub($this->subtotal, $discount);
        $tax = Money::percent($taxable, $this->taxPercent);

        return new self(
            components: $this->components,
            subtotal: $this->subtotal,
            discount: $discount,
            tax: $tax,
            total: Money::add($taxable, $tax),
            rates: $this->rates,
            notes: $this->notes,
            estimate: $this->estimate,
            currency: $this->currency,
            taxLabel: $this->taxLabel,
            taxPercent: $this->taxPercent,
        );
    }

    public function multiply(int $quantity): self
    {
        $quantity = max(1, $quantity);
        $components = [];
        foreach ($this->components as $key => $component) {
            $components[$key] = [
                'label' => $component['label'],
                'amount' => Money::mul($component['amount'], (string) $quantity),
            ];
        }

        $clone = new self(
            components: $components,
            subtotal: Money::mul($this->subtotal, (string) $quantity),
            discount: '0.00',
            tax: '0.00',
            total: '0.00',
            rates: $this->rates,
            notes: $this->notes,
            estimate: $this->estimate,
            currency: $this->currency,
            taxLabel: $this->taxLabel,
            taxPercent: $this->taxPercent,
        );

        return $clone->withDiscount('0.00');
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'components' => $this->components,
            'subtotal' => $this->subtotal,
            'discount' => $this->discount,
            'tax' => $this->tax,
            'tax_label' => $this->taxLabel,
            'tax_percent' => $this->taxPercent,
            'total' => $this->total,
            'rates' => $this->rates,
            'notes' => $this->notes,
            'estimate' => $this->estimate,
            'currency' => $this->currency,
        ];
    }
}
