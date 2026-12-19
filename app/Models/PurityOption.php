<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['metal_id', 'name', 'slug', 'fineness', 'sort', 'is_active'])]
class PurityOption extends Model
{
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'fineness' => 'decimal:4',
        ];
    }

    public function metal(): BelongsTo
    {
        return $this->belongsTo(Metal::class);
    }

    public function rates(): HasMany
    {
        return $this->hasMany(MetalRate::class);
    }
}
