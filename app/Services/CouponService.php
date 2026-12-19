<?php

namespace App\Services;

use App\Models\Coupon;
use App\Models\Product;
use App\Models\User;
use App\Support\Money;
use App\Support\PriceQuote;
use Illuminate\Support\Carbon;

class CouponService
{
    /**
     * @param  list<array{product: Product, quote: PriceQuote, quantity: int}>  $lines
     * @return array{ok: bool, reason: ?string, discount: string, coupon: ?Coupon, allocations: list<string>}
     */
    public function evaluate(?Coupon $coupon, array $lines, ?User $user): array
    {
        $empty = ['ok' => false, 'reason' => null, 'discount' => '0.00', 'coupon' => null, 'allocations' => []];
        if (! $coupon) {
            return $empty;
        }

        if (! $coupon->is_active) {
            return [...$empty, 'reason' => 'This coupon is not active.'];
        }
        if ($coupon->starts_at && Carbon::parse($coupon->starts_at)->isFuture()) {
            return [...$empty, 'reason' => 'This coupon is not active yet.'];
        }
        if ($coupon->ends_at && Carbon::parse($coupon->ends_at)->isPast()) {
            return [...$empty, 'reason' => 'This coupon has expired.'];
        }

        $subtotal = Money::zero();
        foreach ($lines as $line) {
            $subtotal = Money::add($subtotal, $line['quote']->subtotal);
        }
        if (Money::comp($subtotal, (string) $coupon->min_cart) < 0) {
            return [...$empty, 'reason' => 'The cart is below the minimum for this coupon.'];
        }

        if ($coupon->usage_limit !== null && $coupon->redemptions()->count() >= $coupon->usage_limit) {
            return [...$empty, 'reason' => 'This coupon has reached its use limit.'];
        }
        if ($user && $coupon->per_customer_limit !== null) {
            $used = $coupon->redemptions()->where('user_id', $user->id)->count();
            if ($used >= $coupon->per_customer_limit) {
                return [...$empty, 'reason' => 'You have already used this coupon.'];
            }
        }

        if ($coupon->audience === 'new') {
            $prior = $user ? $user->orders()->where('status', '!=', 'cancelled')->count() : 1;
            if (! $user || $prior > 0) {
                return [...$empty, 'reason' => 'This coupon is only for a first order.'];
            }
        }
        if ($coupon->audience === 'selected') {
            $ids = collect($coupon->audience_ids ?? []);
            if (! $user || ! $ids->contains($user->id)) {
                return [...$empty, 'reason' => 'This coupon is not available for your account.'];
            }
        }

        $eligible = [];
        foreach ($lines as $line) {
            $eligible[] = $this->lineEligible($coupon, $line['product'], $line['quote']);
        }
        $base = Money::zero();
        foreach ($eligible as $amount) {
            $base = Money::add($base, $amount);
        }
        if (Money::comp($base, '0') !== 1) {
            return [...$empty, 'reason' => 'This coupon does not apply to the items in your cart.'];
        }

        $discount = $coupon->type === 'fixed'
            ? Money::min(Money::normalize($coupon->value), $base)
            : Money::percent($base, (string) $coupon->value);

        if ($coupon->max_discount !== null) {
            $discount = Money::min($discount, Money::normalize($coupon->max_discount));
        }
        $discount = Money::min($discount, $subtotal);

        $allocations = $this->allocate($discount, $eligible);

        return [
            'ok' => true,
            'reason' => null,
            'discount' => $discount,
            'coupon' => $coupon,
            'allocations' => $allocations,
        ];
    }

    public function findCode(?string $code): ?Coupon
    {
        if (! $code) {
            return null;
        }

        return Coupon::query()->whereRaw('lower(code) = ?', [mb_strtolower(trim($code))])->first();
    }

    /**
     * @param  list<array{product: Product, quote: PriceQuote, quantity: int}>  $lines
     */
    public function bestAutomatic(array $lines, ?User $user): array
    {
        $best = ['ok' => false, 'reason' => null, 'discount' => '0.00', 'coupon' => null, 'allocations' => []];
        $coupons = Coupon::query()->where('is_active', true)->where('is_automatic', true)->get();
        foreach ($coupons as $coupon) {
            $result = $this->evaluate($coupon, $lines, $user);
            if ($result['ok'] && Money::comp($result['discount'], $best['discount']) === 1) {
                $best = $result;
            }
        }

        return $best;
    }

    private function lineEligible(Coupon $coupon, Product $product, PriceQuote $quote): string
    {
        $include = collect($coupon->include_ids ?? []);
        $excludedProducts = collect($coupon->exclude_product_ids ?? []);
        $excludedCategories = collect($coupon->exclude_category_ids ?? []);

        if ($excludedProducts->contains($product->id) || ($product->category_id && $excludedCategories->contains($product->category_id))) {
            return '0.00';
        }

        $matches = match ($coupon->applies_to) {
            'products' => $include->contains($product->id),
            'categories' => $product->category_id && $include->contains($product->category_id),
            'collections' => $product->collections()->whereIn('collections.id', $include->all())->exists(),
            default => true,
        };
        if (! $matches) {
            return '0.00';
        }

        $components = $coupon->discount_components ?: ['metal', 'diamond', 'gemstone', 'making', 'wastage', 'additional', 'manual', 'variant'];
        $sum = Money::zero();
        foreach ($components as $key) {
            $sum = Money::add($sum, $quote->component($key));
        }

        return $sum;
    }

    /**
     * @param  list<string>  $bases
     * @return list<string>
     */
    private function allocate(string $discount, array $bases): array
    {
        $totalBase = Money::zero();
        foreach ($bases as $base) {
            $totalBase = Money::add($totalBase, $base);
        }
        $allocations = [];
        $assigned = '0.00';
        $lastPositive = null;
        foreach ($bases as $index => $base) {
            if (Money::comp($base, '0') !== 1) {
                $allocations[$index] = '0.00';
                continue;
            }
            $lastPositive = $index;
            $share = Money::div(Money::mul($discount, $base, 6), $totalBase);
            $allocations[$index] = $share;
            $assigned = Money::add($assigned, $share);
        }
        if ($lastPositive !== null) {
            $remainder = Money::sub($discount, $assigned);
            $allocations[$lastPositive] = Money::add($allocations[$lastPositive], $remainder);
        }

        return $allocations;
    }
}
