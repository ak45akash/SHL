<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['metal_id', 'purity_option_id', 'rate_per_gram', 'effective_at', 'source_note', 'created_by'])]
class MetalRate extends Model
{
    protected function casts(): array
    {
        return [
            'rate_per_gram' => 'decimal:2',
            'effective_at' => 'datetime',
        ];
    }

    public function metal(): BelongsTo
    {
        return $this->belongsTo(Metal::class);
    }

    public function purity(): BelongsTo
    {
        return $this->belongsTo(PurityOption::class, 'purity_option_id');
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
