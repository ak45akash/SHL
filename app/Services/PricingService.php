<?php

namespace App\Services;

use App\Models\Category;
use App\Models\DiamondSpec;
use App\Models\GemstoneSpec;
use App\Models\Metal;
use App\Models\MetalRate;
use App\Models\PricingRule;
use App\Models\Product;
use App\Models\PurityOption;
use App\Support\Money;
use App\Support\PriceQuote;
use App\Support\Settings;

class PricingService
{
    /**
     * @param  array{variant_id?: int|null, weight?: string|null}  $options
     */
    public function quote(Product $product, array $options = []): PriceQuote
    {
        $product->loadMissing(['metal', 'purity', 'diamondSpecs', 'gemstoneSpecs', 'category']);

        $variant = null;
        if (! empty($options['variant_id'])) {
            $variant = $product->variants()->whereKey($options['variant_id'])->where('is_active', true)->first();
        }

        $notes = [];
        $estimate = true;
        $notes[] = 'Estimate. The final amount can change after inspection, customisation, or final weight.';

        if ($product->price_mode === 'manual' && $product->manual_price !== null) {
            $components = [
                'manual' => ['label' => 'Agreed price', 'amount' => Money::normalize($product->manual_price)],
            ];
            if ($variant && Money::comp((string) $variant->price_adjustment, '0') !== 0) {
                $components['variant'] = [
                    'label' => 'Option adjustment',
                    'amount' => Money::normalize($variant->price_adjustment),
                ];
            }
            $quote = $this->finish($components, [], $notes, $estimate, $product);

            return $quote;
        }

        $weight = $options['weight'] ?? $product->net_weight ?? $product->gross_weight;
        $weight = Money::normalize($weight, 3);
        if ($variant) {
            $weight = Money::add($weight, Money::normalize($variant->weight_adjustment, 3), 3);
        }

        $components = [];
        $rates = [];

        $metalAmount = Money::zero();
        if ($product->metal_id && $product->purity_option_id && Money::comp($weight, '0', 3) === 1) {
            $rate = $this->currentRate((int) $product->metal_id, (int) $product->purity_option_id);
            if ($rate) {
                $metalAmount = Money::mul($rate->rate_per_gram, $weight);
                $rates[] = [
                    'metal' => $product->metal?->name,
                    'purity' => $product->purity?->name,
                    'rate_per_gram' => Money::normalize($rate->rate_per_gram),
                    'rate_id' => $rate->id,
                    'effective_at' => optional($rate->effective_at)->toIso8601String(),
                    'weight' => $weight,
                ];
            } else {
                $notes[] = 'No effective rate is configured for this metal and purity.';
            }
        } elseif ($product->metal_id) {
            $notes[] = 'Metal weight is missing, so metal value is not included.';
        }

        if (Money::comp($metalAmount, '0') !== 0 || $product->metal_id) {
            $components['metal'] = ['label' => 'Metal value', 'amount' => $metalAmount];
        }

        $diamond = Money::zero();
        foreach ($product->diamondSpecs as $spec) {
            $line = $spec->price_basis === 'fixed'
                ? Money::mul($spec->price_value, (string) max(1, (int) $spec->count))
                : Money::mul(Money::mul($spec->price_value, $spec->carat, 4), (string) max(1, (int) $spec->count));
            $diamond = Money::add($diamond, $line);
        }
        if ($product->diamondSpecs->isNotEmpty()) {
            $components['diamond'] = ['label' => 'Diamonds', 'amount' => $diamond];
        }

        $gem = Money::zero();
        foreach ($product->gemstoneSpecs as $spec) {
            $line = $spec->price_basis === 'per_carat'
                ? Money::mul(Money::mul($spec->price_value, $spec->carat, 4), (string) max(1, (int) $spec->count))
                : Money::mul($spec->price_value, (string) max(1, (int) $spec->count));
            $gem = Money::add($gem, $line);
        }
        if ($product->gemstoneSpecs->isNotEmpty()) {
            $components['gemstone'] = ['label' => 'Gemstones', 'amount' => $gem];
        }

        $makingRule = $this->resolveCharge('making', $product);
        $makingBase = $makingRule['basis'] === 'metal' ? $metalAmount : $metalAmount;
        $components['making'] = [
            'label' => 'Making charges',
            'amount' => $this->applyRule($makingBase, $makingRule),
        ];

        $wastageRule = $this->resolveCharge('wastage', $product);
        $components['wastage'] = [
            'label' => 'Wastage',
            'amount' => $this->applyRule($metalAmount, $wastageRule),
        ];

        $additional = Money::normalize($product->additional_charges);
        $extraRule = $this->resolveCharge('additional', $product);
        if ($extraRule['type'] !== null) {
            $additional = Money::add($additional, $this->applyRule($metalAmount, $extraRule));
        }
        $components['additional'] = ['label' => 'Other charges', 'amount' => $additional];

        if ($variant && Money::comp((string) $variant->price_adjustment, '0') !== 0) {
            $components['variant'] = [
                'label' => 'Option adjustment',
                'amount' => Money::normalize($variant->price_adjustment),
            ];
        }

        return $this->finish($components, $rates, $notes, $estimate, $product);
    }

    /**
     * @param  array<string, mixed>  $input
     */
    public function estimate(array $input): PriceQuote
    {
        $product = new Product([
            'metal_id' => $input['metal_id'] ?? null,
            'purity_option_id' => $input['purity_option_id'] ?? null,
            'net_weight' => $input['net_weight'] ?? null,
            'price_mode' => 'calculated',
            'additional_charges' => $input['additional_charges'] ?? 0,
            'making_type' => ($input['making_type'] ?? null) ?: null,
            'making_value' => ($input['making_value'] ?? null) ?: null,
            'wastage_type' => ($input['wastage_type'] ?? null) ?: null,
            'wastage_value' => ($input['wastage_value'] ?? null) ?: null,
            'category_id' => $input['category_id'] ?? null,
        ]);

        $diamonds = collect();
        if (! empty($input['diamond_carat']) && (float) $input['diamond_carat'] > 0) {
            $diamonds->push(new DiamondSpec([
                'carat' => $input['diamond_carat'],
                'count' => $input['diamond_count'] ?? 1,
                'price_basis' => 'per_carat',
                'price_value' => $input['diamond_rate'] ?? Settings::get('diamond_default_per_carat', '0'),
                'shape' => $input['diamond_shape'] ?? null,
            ]));
        }

        $stones = collect();
        if (! empty($input['gemstone_value']) && Money::comp((string) $input['gemstone_value'], '0') === 1) {
            $stones->push(new GemstoneSpec([
                'stone_type' => $input['gemstone_type'] ?? 'Gemstone',
                'carat' => $input['gemstone_carat'] ?? 0,
                'count' => 1,
                'price_basis' => 'fixed',
                'price_value' => $input['gemstone_value'],
            ]));
        }

        $product->setRelation('diamondSpecs', $diamonds);
        $product->setRelation('gemstoneSpecs', $stones);
        $product->setRelation('metal', Metal::query()->find($product->metal_id));
        $product->setRelation('purity', PurityOption::query()->find($product->purity_option_id));
        $product->setRelation('category', $product->category_id ? Category::query()->find($product->category_id) : null);

        return $this->quote($product);
    }

    public function refreshCachedPrice(Product $product): void
    {
        $quote = $this->quote($product);
        $product->forceFill(['cached_price' => $quote->total])->saveQuietly();
    }

    public function refreshAll(): int
    {
        $count = 0;
        Product::query()->with(['metal', 'purity', 'diamondSpecs', 'gemstoneSpecs', 'category'])->orderBy('id')->each(function (Product $product) use (&$count) {
            $this->refreshCachedPrice($product);
            $count++;
        });

        return $count;
    }

    /**
     * @return array{type: ?string, value: string, basis: string}
     */
    public function resolveCharge(string $component, Product $product): array
    {
        if ($component === 'making' && $product->making_type) {
            return ['type' => $product->making_type, 'value' => Money::normalize($product->making_value, 4), 'basis' => 'metal'];
        }
        if ($component === 'wastage' && $product->wastage_type) {
            return ['type' => $product->wastage_type, 'value' => Money::normalize($product->wastage_value, 4), 'basis' => 'metal'];
        }

        $rule = PricingRule::query()
            ->where('component', $component)
            ->where('is_active', true)
            ->where(function ($query) use ($product) {
                $query->where(function ($inner) use ($product) {
                    $inner->where('scope', 'product')->where('scope_id', $product->id);
                })->orWhere(function ($inner) use ($product) {
                    $inner->where('scope', 'category')->where('scope_id', $product->category_id);
                })->orWhere('scope', 'global');
            })
            ->orderByRaw("case scope when 'product' then 0 when 'category' then 1 else 2 end")
            ->orderByDesc('priority')
            ->first();

        if (! $rule) {
            return ['type' => null, 'value' => '0.0000', 'basis' => 'metal'];
        }

        return [
            'type' => $rule->calc_type,
            'value' => Money::normalize($rule->value, 4),
            'basis' => 'metal',
        ];
    }

    /**
     * @param  array{type: ?string, value: string}  $rule
     */
    private function applyRule(string $base, array $rule): string
    {
        if ($rule['type'] === 'fixed') {
            return Money::normalize($rule['value']);
        }
        if ($rule['type'] === 'percent') {
            return Money::percent($base, $rule['value']);
        }

        return Money::zero();
    }

    private function currentRate(int $metalId, int $purityId): ?MetalRate
    {
        return MetalRate::query()
            ->where('metal_id', $metalId)
            ->where('purity_option_id', $purityId)
            ->where('effective_at', '<=', now())
            ->orderByDesc('effective_at')
            ->orderByDesc('id')
            ->first();
    }

    /**
     * @param  array<string, array{label: string, amount: string}>  $components
     * @param  list<array<string, mixed>>  $rates
     * @param  list<string>  $notes
     */
    private function finish(array $components, array $rates, array $notes, bool $estimate, Product $product): PriceQuote
    {
        $subtotal = Money::zero();
        foreach ($components as $component) {
            $subtotal = Money::add($subtotal, $component['amount']);
        }

        $taxRule = $this->resolveCharge('tax', $product);
        $taxPercent = $taxRule['type'] === 'percent' ? Money::normalize($taxRule['value']) : '0.00';
        $taxLabel = (string) Settings::get('tax_label', 'GST');

        $quote = new PriceQuote(
            components: $components,
            subtotal: $subtotal,
            discount: '0.00',
            tax: '0.00',
            total: $subtotal,
            rates: $rates,
            notes: $notes,
            estimate: $estimate,
            currency: (string) Settings::get('currency_code', 'INR'),
            taxLabel: $taxLabel,
            taxPercent: $taxPercent,
        );

        return $quote->withDiscount('0.00');
    }
}
