<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['product_id', 'sku', 'name', 'attributes', 'price_adjustment', 'weight_adjustment', 'quantity', 'is_active'])]
class ProductVariant extends Model
{
    protected function casts(): array
    {
        return [
            'attributes' => 'array',
            'price_adjustment' => 'decimal:2',
            'weight_adjustment' => 'decimal:3',
            'is_active' => 'boolean',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
