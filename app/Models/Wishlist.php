<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['user_id', 'session_id'])]
class Wishlist extends Model
{
    public function items(): HasMany
    {
        return $this->hasMany(WishlistItem::class);
    }
}
