<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'slug', 'is_active'])]
class Metal extends Model
{
    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function purities(): HasMany
    {
        return $this->hasMany(PurityOption::class)->orderBy('sort');
    }

    public function rates(): HasMany
    {
        return $this->hasMany(MetalRate::class);
    }
}
