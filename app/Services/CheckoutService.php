<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\User;
use App\Notifications\OrderPlaced;
use App\Notifications\OrderStatusUpdated;
use App\Support\Money;
use App\Support\Settings;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CheckoutService
{
    public function __construct(
        private CartService $carts,
        private PricingService $pricing,
        private CouponService $coupons,
        private WalletService $wallets,
        private AuditLogger $audit,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    /**
     * @return array{lines: list<array<string, mixed>>, subtotal: string, discount: string, tax: string, shipping: string, total: string, evaluation: array<string, mixed>}
     */
    public function preview(User $user): array
    {
        $cart = $this->carts->current()->load('items.product.diamondSpecs', 'items.product.gemstoneSpecs', 'items.product.collections', 'items.variant');
        $lines = $this->pricedLines($cart);
        $evaluation = $this->evaluation($cart, $lines, $user);
        $figures = $this->figures($lines, $evaluation, '0.00');

        return [
            'lines' => $lines,
            'evaluation' => $evaluation,
            ...$figures,
        ];
    }

    public function place(User $user, array $data): Order
    {
        $cart = $this->carts->current()->load('items.product.diamondSpecs', 'items.product.gemstoneSpecs', 'items.product.collections', 'items.variant');
        if ($cart->items->isEmpty()) {
            throw ValidationException::withMessages(['cart' => 'Your cart is empty.']);
        }

        $lines = [];
        foreach ($cart->items as $item) {
            $product = $item->product;
            if (! $product || ! $product->is_active) {
                throw ValidationException::withMessages(['cart' => 'A product in your cart is no longer available.']);
            }
            if ($product->stock_status === 'out_of_stock') {
                throw ValidationException::withMessages(['cart' => $product->name.' is out of stock.']);
            }
            $quote = $this->pricing->quote($product, ['variant_id' => $item->product_variant_id])->multiply($item->quantity);
            $lines[] = ['item' => $item, 'product' => $product, 'quote' => $quote];
        }

        $coupon = $this->coupons->findCode($cart->coupon_code);
        $evaluation = $coupon
            ? $this->coupons->evaluate($coupon, array_map(fn ($line) => ['product' => $line['product'], 'quote' => $line['quote'], 'quantity' => $line['item']->quantity], $lines), $user)
            : $this->coupons->bestAutomatic(array_map(fn ($line) => ['product' => $line['product'], 'quote' => $line['quote'], 'quantity' => $line['item']->quantity], $lines), $user);

        if ($cart->coupon_code && ! ($evaluation['ok'] ?? false)) {
            throw ValidationException::withMessages(['coupon' => $evaluation['reason'] ?? 'This coupon cannot be applied.']);
        }

        $subtotal = Money::zero();
        $making = Money::zero();
        $rates = [];
        foreach ($lines as $line) {
            $subtotal = Money::add($subtotal, $line['quote']->subtotal);
            $making = Money::add($making, $line['quote']->component('making'));
            foreach ($line['quote']->rates as $rate) {
                $rates[] = $rate;
            }
        }

        $couponDiscount = $evaluation['ok'] ? $evaluation['discount'] : '0.00';
        $kittyDiscount = '0.00';
        $membership = null;
        if (! empty($data['kitty_membership_id']) && Settings::bool('kitty_checkout_enabled', true)) {
            $membership = $user->kittyMemberships()->with('plan')->find($data['kitty_membership_id']);
            if ($membership && $membership->status === 'completed' && $membership->plan->benefit_type === 'making_charge_waiver') {
                $kittyDiscount = Money::percent($making, (string) $membership->plan->benefit_value);
            }
        }

        $discount = Money::min(Money::add($couponDiscount, $kittyDiscount), $subtotal);
        $taxPercent = $lines[0]['quote']->taxPercent;
        $tax = Money::percent(Money::sub($subtotal, $discount), $taxPercent);
        $merchandise = Money::add(Money::sub($subtotal, $discount), $tax);
        $shipping = $this->shippingAmount($merchandise);
        $beforeWallet = Money::add($merchandise, $shipping);

        $walletApplied = '0.00';
        if (! empty($data['use_wallet']) && Settings::bool('wallet_enabled', true) && Settings::bool('wallet_checkout_enabled', true)) {
            $balance = Money::normalize($this->wallets->for($user)->balance);
            $walletApplied = Money::min($balance, $beforeWallet);
        }

        $total = Money::sub($beforeWallet, $walletApplied);
        $provider = $data['payment_method'] ?? 'pay_at_store';
        $allowed = array_filter([
            Settings::bool('payment_sandbox_enabled', true) ? 'sandbox' : null,
            Settings::bool('payment_store_enabled', true) ? 'pay_at_store' : null,
        ]);
        if (! in_array($provider, $allowed, true)) {
            throw ValidationException::withMessages(['payment_method' => 'Choose an available payment method.']);
        }

        $address = [
            'name' => $data['name'],
            'phone' => $data['phone'] ?? null,
            'line1' => $data['line1'],
            'line2' => $data['line2'] ?? null,
            'city' => $data['city'],
            'state' => $data['state'],
            'postal_code' => $data['postal_code'],
            'country' => $data['country'] ?? 'India',
        ];

        return DB::transaction(function () use ($user, $lines, $evaluation, $subtotal, $discount, $tax, $shipping, $walletApplied, $total, $rates, $provider, $address, $data, $membership, $couponDiscount, $kittyDiscount, $taxPercent, $cart) {
            foreach ($lines as $line) {
                $this->takeStock($line['product'], $line['item']->product_variant_id, $line['item']->quantity, $user);
            }

            $order = Order::query()->create([
                'number' => 'TMP-'.(string) str()->uuid(),
                'user_id' => $user->id,
                'email' => $user->email,
                'phone' => $data['phone'] ?? $user->phone,
                'status' => 'pending',
                'payment_status' => 'pending',
                'fulfillment_status' => 'unfulfilled',
                'currency' => Settings::get('currency_code', 'INR'),
                'subtotal' => $subtotal,
                'discount' => $discount,
                'tax' => $tax,
                'shipping' => $shipping,
                'wallet_applied' => $walletApplied,
                'total' => $total,
                'shipping_address' => $address,
                'billing_address' => $address,
                'coupon_id' => $evaluation['coupon']->id ?? null,
                'coupon_code' => $evaluation['coupon']->code ?? null,
                'customer_note' => $data['customer_note'] ?? null,
                'rate_snapshot' => ['rates' => $rates, 'tax_percent' => $taxPercent],
                'breakdown' => [
                    'coupon_discount' => $couponDiscount,
                    'kitty_discount' => $kittyDiscount,
                    'estimate' => true,
                ],
                'shipping_method' => Money::comp($shipping, '0') === 0 ? 'free' : 'flat',
                'kitty_membership_id' => $kittyDiscount !== '0.00' ? $membership?->id : null,
                'placed_at' => now(),
            ]);
            $order->update([
                'number' => 'SHL-'.str_pad((string) $order->id, 6, '0', STR_PAD_LEFT),
                'invoice_number' => 'INV-'.str_pad((string) $order->id, 6, '0', STR_PAD_LEFT),
            ]);

            foreach ($lines as $index => $line) {
                $allocation = $evaluation['allocations'][$index] ?? '0.00';
                $cad = $line['product']->cadFiles()->latest('id')->first();
                $order->items()->create([
                    'product_id' => $line['product']->id,
                    'product_variant_id' => $line['item']->product_variant_id,
                    'name' => $line['product']->name,
                    'sku' => $line['item']->variant->sku ?? $line['product']->sku,
                    'quantity' => $line['item']->quantity,
                    'options' => $line['item']->options,
                    'unit_price' => Money::div($line['quote']->subtotal, (string) $line['item']->quantity),
                    'discount' => $allocation,
                    'line_total' => Money::sub($line['quote']->subtotal, $allocation),
                    'breakdown' => $line['quote']->toArray(),
                    'product_cad_file_id' => $cad?->id,
                ]);
            }

            $order->histories()->create([
                'user_id' => $user->id,
                'from_status' => null,
                'to_status' => 'pending',
                'note' => 'Order placed',
            ]);

            if ($evaluation['ok'] && $evaluation['coupon']) {
                $evaluation['coupon']->redemptions()->create([
                    'order_id' => $order->id,
                    'user_id' => $user->id,
                    'amount' => $couponDiscount,
                ]);
            }

            if (Money::isPositive($walletApplied)) {
                $this->wallets->debit($user, $walletApplied, 'order', 'Applied to '.$order->number, $order->number, null, ['order_id' => $order->id]);
            }

            if ($membership && Money::isPositive($kittyDiscount)) {
                $membership->update(['status' => 'redeemed', 'redeemed_at' => now()]);
            }

            $payment = Payment::query()->create([
                'order_id' => $order->id,
                'provider' => $provider,
                'amount' => $total,
                'status' => $provider === 'sandbox' ? 'paid' : 'pending',
                'reference' => $provider === 'sandbox' ? 'sandbox-'.$order->number : null,
                'payload' => ['mode' => $provider === 'sandbox' ? 'sandbox' : 'offline'],
                'paid_at' => $provider === 'sandbox' ? now() : null,
            ]);

            if ($provider === 'sandbox') {
                $order->update(['payment_status' => 'paid', 'status' => 'confirmed']);
                $order->histories()->create([
                    'user_id' => $user->id,
                    'from_status' => 'pending',
                    'to_status' => 'confirmed',
                    'note' => 'Sandbox payment recorded',
                ]);
            }

            $cart->items()->delete();
            $cart->update(['coupon_code' => null]);

            $user->notify(new OrderPlaced($order));
            $this->audit->log('order.placed', $order, ['payment_id' => $payment->id, 'provider' => $provider]);

            return $order->fresh(['items', 'payments']);
        });
    }

    public function cancel(Order $order, User $actor, ?string $note = null): void
    {
        if (in_array($order->status, ['cancelled', 'delivered'], true)) {
            throw ValidationException::withMessages(['order' => 'This order cannot be cancelled.']);
        }

        DB::transaction(function () use ($order, $actor, $note) {
            foreach ($order->items as $item) {
                if ($item->product) {
                    $this->restoreStock($item->product, $item->product_variant_id, $item->quantity, $actor);
                }
            }
            if (Money::isPositive((string) $order->wallet_applied) && $order->user) {
                $this->wallets->credit($order->user, (string) $order->wallet_applied, 'refund', 'Wallet returned for '.$order->number, $order->number, $actor->id);
            }
            $from = $order->status;
            $order->update(['status' => 'cancelled', 'fulfillment_status' => 'cancelled']);
            if ($order->payment_status === 'paid') {
                $payment = $order->payments()->where('status', 'paid')->latest()->first();
                $order->refunds()->create([
                    'payment_id' => $payment?->id,
                    'amount' => $order->total,
                    'reason' => $note ?: 'Order cancelled',
                    'status' => 'recorded',
                    'created_by' => $actor->id,
                ]);
                $order->update(['payment_status' => 'refunded']);
                $payment?->update(['status' => 'refunded']);
            } else {
                $order->payments()->where('status', 'pending')->update(['status' => 'failed']);
            }
            $order->histories()->create([
                'user_id' => $actor->id,
                'from_status' => $from,
                'to_status' => 'cancelled',
                'note' => $note,
            ]);
            $this->audit->log('order.cancelled', $order, ['note' => $note]);
        });
    }

    public function recordRefund(Order $order, User $actor, string $amount, string $reason, bool $toWallet = false): void
    {
        $amount = Money::normalize($amount);
        if (! in_array($order->payment_status, ['paid', 'partially_refunded'], true)) {
            throw ValidationException::withMessages(['amount' => 'Only a paid order can be refunded.']);
        }
        if (! Money::isPositive($amount)) {
            throw ValidationException::withMessages(['amount' => 'Enter a refund amount.']);
        }
        $already = Money::normalize((string) $order->refunds()->sum('amount'));
        $remaining = Money::sub((string) $order->total, $already);
        if (Money::comp($amount, $remaining) === 1) {
            throw ValidationException::withMessages(['amount' => 'That is more than the amount still available to refund.']);
        }

        DB::transaction(function () use ($order, $actor, $amount, $reason, $toWallet, $remaining) {
            $payment = $order->payments()->whereIn('status', ['paid', 'partially_refunded'])->latest()->first();
            $order->refunds()->create([
                'payment_id' => $payment?->id,
                'amount' => $amount,
                'reason' => $reason,
                'status' => 'recorded',
                'created_by' => $actor->id,
            ]);
            $full = Money::comp($amount, $remaining) === 0;
            $order->update(['payment_status' => $full ? 'refunded' : 'partially_refunded']);
            $payment?->update(['status' => $full ? 'refunded' : 'partially_refunded']);
            if ($toWallet && $order->user) {
                $this->wallets->credit($order->user, $amount, 'refund', 'Refund for '.$order->number, $order->number, $actor->id);
            }
            $this->audit->log('order.refunded', $order, ['amount' => $amount, 'wallet' => $toWallet]);
        });
    }

    public function notifyStatus(Order $order, string $from): void
    {
        if ($from === $order->status || ! $order->user) {
            return;
        }
        $order->user->notify(new OrderStatusUpdated($order, $from));
    }

    /**
     * @param  list<array<string, mixed>>  $lines
     * @return array<string, mixed>
     */
    private function evaluation($cart, array $lines, User $user): array
    {
        $mapped = array_map(fn ($line) => ['product' => $line['product'], 'quote' => $line['quote'], 'quantity' => $line['item']->quantity], $lines);
        $coupon = $this->coupons->findCode($cart->coupon_code);

        return $coupon
            ? $this->coupons->evaluate($coupon, $mapped, $user)
            : $this->coupons->bestAutomatic($mapped, $user);
    }

    /**
     * @return list<array{item: mixed, product: Product, quote: mixed}>
     */
    private function pricedLines($cart): array
    {
        $lines = [];
        foreach ($cart->items as $item) {
            $product = $item->product;
            if (! $product || ! $product->is_active) {
                throw ValidationException::withMessages(['cart' => 'A product in your cart is no longer available.']);
            }
            if ($product->stock_status === 'out_of_stock') {
                throw ValidationException::withMessages(['cart' => $product->name.' is out of stock.']);
            }
            $lines[] = [
                'item' => $item,
                'product' => $product,
                'quote' => $this->pricing->quote($product, ['variant_id' => $item->product_variant_id])->multiply($item->quantity),
            ];
        }

        return $lines;
    }

    /**
     * @param  list<array<string, mixed>>  $lines
     * @param  array<string, mixed>  $evaluation
     * @return array{subtotal: string, discount: string, tax: string, shipping: string, total: string}
     */
    private function figures(array $lines, array $evaluation, string $extraDiscount): array
    {
        $subtotal = Money::zero();
        foreach ($lines as $line) {
            $subtotal = Money::add($subtotal, $line['quote']->subtotal);
        }
        $couponDiscount = ($evaluation['ok'] ?? false) ? $evaluation['discount'] : '0.00';
        $discount = Money::min(Money::add($couponDiscount, $extraDiscount), $subtotal);
        $taxPercent = $lines[0]['quote']->taxPercent ?? '0';
        $tax = Money::percent(Money::sub($subtotal, $discount), $taxPercent);
        $merchandise = Money::add(Money::sub($subtotal, $discount), $tax);
        $shipping = $this->shippingAmount($merchandise);

        return [
            'subtotal' => $subtotal,
            'discount' => $discount,
            'tax' => $tax,
            'shipping' => $shipping,
            'total' => Money::add($merchandise, $shipping),
        ];
    }

    private function shippingAmount(string $merchandise): string
    {
        $freeOver = Money::normalize(Settings::get('shipping_free_over', '0'));
        $flat = Money::normalize(Settings::get('shipping_flat_rate', '0'));
        if (Money::comp($freeOver, '0') === 1 && Money::comp($merchandise, $freeOver) >= 0) {
            return '0.00';
        }

        return $flat;
    }

    private function takeStock(Product $product, ?int $variantId, int $quantity, User $user): void
    {
        if (! $product->track_inventory) {
            return;
        }
        $locked = Product::query()->whereKey($product->id)->lockForUpdate()->first();
        $available = $locked->quantity - $locked->reserved_quantity;
        if ($available < $quantity) {
            throw ValidationException::withMessages(['cart' => $locked->name.' does not have enough stock.']);
        }
        $locked->decrement('quantity', $quantity);
        $locked->stockMovements()->create([
            'product_variant_id' => $variantId,
            'quantity' => -$quantity,
            'reason' => 'order',
            'user_id' => $user->id,
        ]);
    }

    private function restoreStock(Product $product, ?int $variantId, int $quantity, User $user): void
    {
        if (! $product->track_inventory) {
            return;
        }
        $locked = Product::query()->whereKey($product->id)->lockForUpdate()->first();
        $locked?->increment('quantity', $quantity);
        $product->stockMovements()->create([
            'product_variant_id' => $variantId,
            'quantity' => $quantity,
            'reason' => 'cancel',
            'user_id' => $user->id,
        ]);
    }
}
