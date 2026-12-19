<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\CartService;
use App\Services\CheckoutService;
use App\Support\Settings;
use Illuminate\Http\Request;

class CheckoutController extends Controller
{
    public function create(CartService $carts, CheckoutService $checkout)
    {
        $cart = $carts->current();
        if ($cart->items()->doesntExist()) {
            return redirect()->route('cart');
        }
        $user = request()->user();

        return view('store.checkout', [
            'preview' => $checkout->preview($user),
            'addresses' => $user->addresses()->latest()->get(),
            'wallet' => Settings::bool('wallet_enabled') ? $user->wallet : null,
            'memberships' => $user->kittyMemberships()->with('plan')->where('status', 'completed')->get(),
        ]);
    }

    public function store(Request $request, CheckoutService $checkout)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:30'],
            'line1' => ['required', 'string', 'max:180'],
            'line2' => ['nullable', 'string', 'max:180'],
            'city' => ['required', 'string', 'max:80'],
            'state' => ['required', 'string', 'max:80'],
            'postal_code' => ['required', 'string', 'max:12'],
            'country' => ['nullable', 'string', 'max:80'],
            'payment_method' => ['required', 'in:sandbox,pay_at_store'],
            'customer_note' => ['nullable', 'string', 'max:1000'],
            'use_wallet' => ['nullable', 'boolean'],
            'kitty_membership_id' => ['nullable', 'integer'],
        ]);

        $order = $checkout->place($request->user(), $data);

        return redirect()->route('checkout.done', $order)->with('status', 'Order placed.');
    }

    public function done(Order $order)
    {
        abort_unless($order->user_id === request()->user()->id, 403);

        return view('store.confirmation', ['order' => $order->load('items', 'payments')]);
    }
}
