<?php

namespace App\Services;

use App\Models\Product;
use App\Models\User;
use App\Models\Wishlist;
use Illuminate\Support\Facades\Auth;

class WishlistService
{
    public function current(): Wishlist
    {
        $user = Auth::user();
        if ($user) {
            return Wishlist::query()->firstOrCreate(['user_id' => $user->id]);
        }

        return Wishlist::query()->firstOrCreate([
            'session_id' => session()->getId(),
            'user_id' => null,
        ]);
    }

    public function toggle(Product $product): bool
    {
        $wishlist = $this->current();
        $existing = $wishlist->items()->where('product_id', $product->id)->first();
        if ($existing) {
            $existing->delete();

            return false;
        }
        $wishlist->items()->create(['product_id' => $product->id]);

        return true;
    }

    public function mergeSession(User $user, ?string $sessionId = null): void
    {
        $sessionList = Wishlist::query()
            ->where('session_id', $sessionId ?: session()->getId())
            ->whereNull('user_id')
            ->with('items')
            ->first();
        if (! $sessionList) {
            return;
        }
        $userList = Wishlist::query()->firstOrCreate(['user_id' => $user->id]);
        foreach ($sessionList->items as $item) {
            $userList->items()->firstOrCreate(['product_id' => $item->product_id]);
        }
        $sessionList->delete();
    }

    public function count(): int
    {
        try {
            return $this->current()->items()->count();
        } catch (\Throwable) {
            return 0;
        }
    }
}
