<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['kitty_plan_id', 'user_id', 'status', 'enrolled_at', 'matures_at', 'redeemed_at', 'notes'])]
class KittyMembership extends Model
{
    protected function casts(): array
    {
        return [
            'enrolled_at' => 'datetime',
            'matures_at' => 'datetime',
            'redeemed_at' => 'datetime',
        ];
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(KittyPlan::class, 'kitty_plan_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function installments(): HasMany
    {
        return $this->hasMany(KittyInstallment::class)->orderBy('sequence');
    }
}
