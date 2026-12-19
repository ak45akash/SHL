<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['payment_id', 'order_id', 'amount', 'reason', 'status', 'created_by'])]
class Refund extends Model
{
    protected function casts(): array
    {
        return ['amount' => 'decimal:2'];
    }
}
