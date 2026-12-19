<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['name', 'scope', 'scope_id', 'component', 'calc_type', 'value', 'is_active', 'priority'])]
class PricingRule extends Model
{
    protected function casts(): array
    {
        return [
            'value' => 'decimal:4',
            'is_active' => 'boolean',
        ];
    }
}
