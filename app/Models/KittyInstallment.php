<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['kitty_membership_id', 'sequence', 'due_on', 'amount', 'status', 'paid_at', 'payment_reference', 'reminded_at'])]
class KittyInstallment extends Model
{
    protected function casts(): array
    {
        return [
            'due_on' => 'date',
            'amount' => 'decimal:2',
            'paid_at' => 'datetime',
            'reminded_at' => 'datetime',
        ];
    }

    public function membership(): BelongsTo
    {
        return $this->belongsTo(KittyMembership::class, 'kitty_membership_id');
    }
}
