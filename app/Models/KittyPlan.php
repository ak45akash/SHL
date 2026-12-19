<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use App\Support\Money;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'name', 'slug', 'description', 'eligibility', 'terms', 'installment_amount', 'frequency',
    'duration_count', 'benefit_type', 'benefit_value', 'benefit_label', 'enrollment_limit',
    'starts_at', 'ends_at', 'is_active',
])]
class KittyPlan extends Model
{
    protected function casts(): array
    {
        return [
            'installment_amount' => 'decimal:2',
            'benefit_value' => 'decimal:2',
            'is_active' => 'boolean',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
        ];
    }

    public function memberships(): HasMany
    {
        return $this->hasMany(KittyMembership::class);
    }

    public function benefitSummary(): string
    {
        $value = rtrim(rtrim((string) $this->benefit_value, '0'), '.');

        return match ($this->benefit_type) {
            'making_charge_waiver' => $value === '' || $value === '0'
                ? 'No making-charge waiver is configured yet.'
                : "Making-charge waiver of {$value}% after every installment is paid.",
            'bonus_percent' => $value === '' || $value === '0'
                ? 'No bonus percentage is configured yet.'
                : "Wallet credit of {$value}% of the amount paid, posted by the store at redemption.",
            'store_credit' => Money::comp((string) $this->benefit_value, '0') === 1
                ? 'Store credit of '.Money::format($this->benefit_value).' at redemption.'
                : 'No extra store credit is configured. The balance paid is held on this plan until the store redeems it.',
            default => 'No extra benefit is configured. Maturity follows the terms written for this plan.',
        };
    }
}
