<?php

namespace App\Http\Controllers;

use App\Models\CartItem;
use App\Models\Product;
use App\Services\CartService;
use App\Support\Customization;
use App\Services\CouponService;
use App\Services\PricingService;
use Illuminate\Http\Request;

class CartController extends Controller
{
    public function index(CartService $carts, PricingService $pricing, CouponService $coupons)
    {
        $cart = $carts->current()->load('items.product.media', 'items.variant');
        $lines = [];
        $subtotal = '0.00';
        foreach ($cart->items as $item) {
            if (! $item->product) {
                continue;
            }
            $quote = $pricing->quote($item->product, ['variant_id' => $item->product_variant_id])->multiply($item->quantity);
            $lines[] = ['item' => $item, 'quote' => $quote];
            $subtotal = \App\Support\Money::add($subtotal, $quote->subtotal);
        }
        $couponResult = null;
        if ($cart->coupon_code) {
            $couponResult = $coupons->evaluate(
                $coupons->findCode($cart->coupon_code),
                array_map(fn ($line) => ['product' => $line['item']->product, 'quote' => $line['quote'], 'quantity' => $line['item']->quantity], $lines),
                $requestUser = request()->user(),
            );
        }

        return view('store.cart', compact('cart', 'lines', 'subtotal', 'couponResult'));
    }

    public function store(Request $request, CartService $carts)
    {
        $data = $request->validate([
            'product_id' => ['required', 'exists:products,id'],
            'quantity' => ['nullable', 'integer', 'min:1', 'max:10'],
            'variant_id' => ['nullable', 'integer'],
        ]);
        $product = Product::query()->where('is_active', true)->findOrFail($data['product_id']);
        $variantId = $data['variant_id'] ?? null;
        if ($variantId && ! $product->variants()->whereKey($variantId)->where('is_active', true)->exists()) {
            return back()->withErrors(['variant_id' => 'Choose an available option.']);
        }
        $options = Customization::sanitize($product, $request->input('options', []));
        $carts->add($product, (int) ($data['quantity'] ?? 1), $variantId, $options);

        return back()->with('status', $product->name.' added to your cart.');
    }

    public function update(Request $request, CartItem $item, CartService $carts)
    {
        abort_unless($item->cart_id === $carts->current()->id, 403);
        $data = $request->validate(['quantity' => ['required', 'integer', 'min:1', 'max:10']]);
        $item->update(['quantity' => $data['quantity']]);

        return back();
    }

    public function destroy(CartItem $item, CartService $carts)
    {
        abort_unless($item->cart_id === $carts->current()->id, 403);
        $item->delete();

        return back()->with('status', 'Item removed.');
    }

    public function coupon(Request $request, CartService $carts, CouponService $coupons, PricingService $pricing)
    {
        $data = $request->validate(['code' => ['required', 'string', 'max:40']]);
        $cart = $carts->current()->load('items.product');
        $lines = [];
        foreach ($cart->items as $item) {
            if ($item->product) {
                $lines[] = [
                    'product' => $item->product,
                    'quote' => $pricing->quote($item->product, ['variant_id' => $item->product_variant_id])->multiply($item->quantity),
                    'quantity' => $item->quantity,
                ];
            }
        }
        $coupon = $coupons->findCode($data['code']);
        $result = $coupons->evaluate($coupon, $lines, $request->user());
        if (! $result['ok']) {
            return back()->withErrors(['code' => $result['reason'] ?? 'Coupon not found.']);
        }
        $cart->update(['coupon_code' => $coupon->code]);

        return back()->with('status', 'Coupon applied.');
    }

    public function removeCoupon(CartService $carts)
    {
        $carts->current()->update(['coupon_code' => null]);

        return back();
    }
}
