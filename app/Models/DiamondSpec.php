<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['product_id', 'shape', 'carat', 'color', 'clarity', 'cut', 'count', 'price_basis', 'price_value', 'certification', 'notes'])]
class DiamondSpec extends Model
{
    protected function casts(): array
    {
        return [
            'carat' => 'decimal:3',
            'price_value' => 'decimal:2',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
