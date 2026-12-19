<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'code', 'description', 'type', 'value', 'starts_at', 'ends_at', 'is_active', 'is_automatic',
    'min_cart', 'max_discount', 'usage_limit', 'per_customer_limit', 'applies_to', 'include_ids',
    'exclude_product_ids', 'exclude_category_ids', 'audience', 'audience_ids', 'discount_components',
])]
class Coupon extends Model
{
    protected function casts(): array
    {
        return [
            'value' => 'decimal:2',
            'min_cart' => 'decimal:2',
            'max_discount' => 'decimal:2',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'is_active' => 'boolean',
            'is_automatic' => 'boolean',
            'include_ids' => 'array',
            'exclude_product_ids' => 'array',
            'exclude_category_ids' => 'array',
            'audience_ids' => 'array',
            'discount_components' => 'array',
        ];
    }

    public function redemptions(): HasMany
    {
        return $this->hasMany(CouponRedemption::class);
    }
}
