<?php

namespace App\Services;

use App\Models\Cart;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

class CartService
{
    public function current(): Cart
    {
        $user = Auth::user();
        if ($user) {
            return Cart::query()->firstOrCreate(['user_id' => $user->id]);
        }

        return Cart::query()->firstOrCreate([
            'session_id' => session()->getId(),
            'user_id' => null,
        ]);
    }

    public function add(Product $product, int $quantity = 1, ?int $variantId = null, array $options = []): void
    {
        $cart = $this->current();
        $options = $options === [] ? null : $options;
        $item = $cart->items()
            ->where('product_id', $product->id)
            ->where('product_variant_id', $variantId)
            ->get()
            ->first(fn ($row) => json_encode($row->options ?? []) === json_encode($options ?? []));

        if ($item) {
            $item->update([
                'quantity' => min(10, $item->quantity + max(1, $quantity)),
            ]);

            return;
        }

        $cart->items()->create([
            'product_id' => $product->id,
            'product_variant_id' => $variantId,
            'quantity' => max(1, $quantity),
            'options' => $options ?: null,
        ]);
    }

    public function mergeSession(User $user, ?string $sessionId = null): void
    {
        $sessionCart = Cart::query()
            ->where('session_id', $sessionId ?: session()->getId())
            ->whereNull('user_id')
            ->with('items')
            ->first();

        if (! $sessionCart) {
            return;
        }

        $userCart = Cart::query()->firstOrCreate(['user_id' => $user->id]);
        foreach ($sessionCart->items as $item) {
            $existing = $userCart->items()
                ->where('product_id', $item->product_id)
                ->where('product_variant_id', $item->product_variant_id)
                ->get()
                ->first(fn ($row) => json_encode($row->options ?? []) === json_encode($item->options ?? []));
            if ($existing) {
                $existing->increment('quantity', $item->quantity);
            } else {
                $item->cart()->associate($userCart);
                $item->save();
            }
        }
        if (! $userCart->coupon_code && $sessionCart->coupon_code) {
            $userCart->update(['coupon_code' => $sessionCart->coupon_code]);
        }
        $sessionCart->items()->where('cart_id', $sessionCart->id)->delete();
        $sessionCart->delete();
    }

    public function count(): int
    {
        if (! session()->isStarted() && ! Auth::check()) {
            return 0;
        }

        try {
            return (int) $this->current()->items()->sum('quantity');
        } catch (\Throwable) {
            return 0;
        }
    }
}
