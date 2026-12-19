<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Coupon;
use App\Models\KittyInstallment;
use App\Models\KittyMembership;
use App\Models\KittyPlan;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\CheckoutService;
use App\Services\KittyService;
use App\Services\WalletService;
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class OpsAdminController extends Controller
{
    public function orders(Request $request)
    {
        $orders = Order::query()
            ->with('user')
            ->when($request->status, fn ($query, $status) => $query->where('status', $status))
            ->when($request->payment, fn ($query, $payment) => $query->where('payment_status', $payment))
            ->latest()
            ->paginate(20);

        return view('admin.orders.index', compact('orders'));
    }

    public function order(Order $order)
    {
        $order->load('items.cadFile', 'items.product', 'payments', 'refunds', 'histories.user', 'user');

        return view('admin.orders.show', compact('order'));
    }

    public function updateOrder(Request $request, Order $order, CheckoutService $checkout, AuditLogger $audit)
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(['pending', 'confirmed', 'in_production', 'ready', 'shipped', 'delivered', 'cancelled'])],
            'fulfillment_status' => ['required', 'string', 'max:40'],
            'internal_note' => ['nullable', 'string'],
            'cancel_note' => ['nullable', 'string'],
        ]);

        if ($data['status'] === 'cancelled' && $order->status !== 'cancelled') {
            $checkout->cancel($order, $request->user(), $data['cancel_note'] ?? $data['internal_note'] ?? 'Cancelled by staff');

            return back()->with('status', 'Order cancelled.');
        }

        $from = $order->status;
        $order->update([
            'status' => $data['status'],
            'fulfillment_status' => $data['fulfillment_status'],
            'internal_note' => $data['internal_note'] ?? $order->internal_note,
        ]);
        if ($from !== $order->status) {
            $order->histories()->create([
                'user_id' => $request->user()->id,
                'from_status' => $from,
                'to_status' => $order->status,
                'note' => 'Updated by staff',
            ]);
            $audit->log('order.status', $order, ['from' => $from, 'to' => $order->status]);
            $checkout->notifyStatus($order->fresh(), $from);
        }

        return back()->with('status', 'Order updated.');
    }

    public function refund(Request $request, Order $order, CheckoutService $checkout)
    {
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:0.01'],
            'reason' => ['required', 'string', 'max:240'],
            'to_wallet' => ['nullable', 'boolean'],
        ]);
        $checkout->recordRefund($order, $request->user(), (string) $data['amount'], $data['reason'], $request->boolean('to_wallet'));

        return back()->with('status', 'Refund recorded.');
    }

    public function invoice(Order $order)
    {
        return view('admin.orders.invoice', ['order' => $order->load('items', 'user')]);
    }

    public function customers(Request $request)
    {
        $customers = User::query()->with('role')
            ->when($request->q, fn ($query, $q) => $query->where('name', 'like', "%{$q}%")->orWhere('email', 'like', "%{$q}%"))
            ->latest()
            ->paginate(20);

        return view('admin.customers.index', compact('customers'));
    }

    public function customer(User $customer)
    {
        $customer->load('role', 'addresses', 'orders', 'kittyMemberships.plan', 'wallet.entries');

        return view('admin.customers.show', compact('customer'));
    }

    public function updateCustomer(Request $request, User $customer, AuditLogger $audit)
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(['active', 'suspended'])],
            'staff_note' => ['nullable', 'string', 'max:1000'],
        ]);
        $customer->update(['status' => $data['status']]);
        $audit->log('customer.updated', $customer, $data);

        return back()->with('status', 'Customer updated.');
    }

    public function coupons()
    {
        return view('admin.coupons.index', [
            'coupons' => Coupon::query()->withCount('redemptions')->latest()->get(),
        ]);
    }

    public function storeCoupon(Request $request, AuditLogger $audit)
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:40', 'unique:coupons,code'],
            'description' => ['nullable', 'string', 'max:200'],
            'type' => ['required', Rule::in(['percent', 'fixed'])],
            'value' => ['required', 'numeric', 'min:0'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date'],
            'min_cart' => ['nullable', 'numeric', 'min:0'],
            'max_discount' => ['nullable', 'numeric', 'min:0'],
            'usage_limit' => ['nullable', 'integer', 'min:1'],
            'per_customer_limit' => ['nullable', 'integer', 'min:1'],
            'applies_to' => ['required', Rule::in(['all', 'products', 'categories', 'collections'])],
            'audience' => ['required', Rule::in(['all', 'new', 'selected'])],
            'discount_components' => ['nullable', 'array'],
            'is_automatic' => ['nullable', 'boolean'],
            'audience_ids' => ['nullable', 'string'],
            'include_ids' => ['nullable', 'string'],
            'exclude_product_ids' => ['nullable', 'string'],
            'exclude_category_ids' => ['nullable', 'string'],
        ]);
        $data['code'] = Str::upper($data['code']);
        $data['is_active'] = $request->boolean('is_active', true);
        $data['is_automatic'] = $request->boolean('is_automatic');
        $data['min_cart'] = $data['min_cart'] ?? 0;
        foreach (['audience_ids', 'include_ids', 'exclude_product_ids', 'exclude_category_ids'] as $list) {
            $data[$list] = collect(preg_split('/\s*,\s*/', (string) ($data[$list] ?? ''), -1, PREG_SPLIT_NO_EMPTY))
                ->map(fn ($id) => (int) $id)
                ->filter()
                ->values()
                ->all();
        }
        $coupon = Coupon::query()->create($data);
        $audit->log('coupon.created', $coupon, ['code' => $coupon->code]);

        return back()->with('status', 'Coupon saved.');
    }

    public function updateCoupon(Request $request, Coupon $coupon, AuditLogger $audit)
    {
        $coupon->update(['is_active' => $request->boolean('is_active')]);
        $audit->log('coupon.updated', $coupon, ['is_active' => $coupon->is_active]);

        return back()->with('status', 'Coupon updated.');
    }

    public function kittyPlans()
    {
        return view('admin.kitty.plans', ['plans' => KittyPlan::query()->withCount('memberships')->get()]);
    }

    public function storePlan(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string'],
            'eligibility' => ['nullable', 'string'],
            'terms' => ['nullable', 'string'],
            'installment_amount' => ['required', 'numeric', 'min:1'],
            'frequency' => ['required', Rule::in(['monthly', 'weekly'])],
            'duration_count' => ['required', 'integer', 'min:1', 'max:120'],
            'benefit_type' => ['required', Rule::in(['none', 'bonus_percent', 'making_charge_waiver', 'store_credit'])],
            'benefit_value' => ['nullable', 'numeric', 'min:0'],
            'enrollment_limit' => ['nullable', 'integer', 'min:1'],
        ]);
        $data['slug'] = Str::slug($data['name']);
        $data['is_active'] = $request->boolean('is_active', true);
        $data['benefit_value'] = $data['benefit_value'] ?? 0;
        KittyPlan::query()->create($data);

        return back()->with('status', 'Plan created. Publish it only after the terms are confirmed.');
    }

    public function memberships()
    {
        return view('admin.kitty.memberships', [
            'memberships' => KittyMembership::query()->with('user', 'plan', 'installments')->latest()->paginate(20),
        ]);
    }

    public function payInstallment(KittyInstallment $installment, KittyService $kitty, Request $request)
    {
        $kitty->markInstallmentPaid($installment, $request->input('reference', 'counter'), $request->user()->id);

        return back()->with('status', 'Installment marked paid.');
    }

    public function redeem(KittyMembership $membership, KittyService $kitty, AuditLogger $audit)
    {
        $kitty->redeem($membership);
        if ($membership->plan->benefit_type === 'store_credit' && Money::isPositive((string) $membership->plan->benefit_value)) {
            app(WalletService::class)->credit($membership->user, (string) $membership->plan->benefit_value, 'kitty', 'Kitty redemption '.$membership->plan->name, 'kitty-'.$membership->id, request()->user()->id);
        }
        if ($membership->plan->benefit_type === 'bonus_percent' && Money::isPositive((string) $membership->plan->benefit_value)) {
            $paid = (string) $membership->installments()->where('status', 'paid')->sum('amount');
            $bonus = Money::percent($paid, (string) $membership->plan->benefit_value);
            if (Money::isPositive($bonus)) {
                app(WalletService::class)->credit($membership->user, $bonus, 'kitty', 'Kitty bonus '.$membership->plan->name, 'kitty-'.$membership->id, request()->user()->id);
            }
        }
        $audit->log('kitty.redeemed', $membership);

        return back()->with('status', 'Membership redeemed.');
    }

    public function wallet(Request $request, WalletService $wallets, AuditLogger $audit)
    {
        if ($request->isMethod('post')) {
            $data = $request->validate([
                'user_id' => ['required', 'exists:users,id'],
                'direction' => ['required', Rule::in(['credit', 'debit'])],
                'amount' => ['required', 'numeric', 'min:0.01'],
                'description' => ['required', 'string', 'max:180'],
            ]);
            $user = User::query()->findOrFail($data['user_id']);
            $method = $data['direction'] === 'credit' ? 'credit' : 'debit';
            $wallets->{$method}($user, (string) $data['amount'], 'adjustment', $data['description'], null, $request->user()->id);
            $audit->log('wallet.adjustment', $user, $data);

            return back()->with('status', 'Ledger entry recorded.');
        }

        return view('admin.wallet', [
            'entries' => \App\Models\WalletLedgerEntry::query()->with('wallet.user', 'staff')->latest()->paginate(30),
        ]);
    }

    public function inventory()
    {
        return view('admin.inventory', [
            'products' => Product::query()->orderBy('name')->get(),
            'movements' => \App\Models\StockMovement::query()->with('product')->latest()->take(30)->get(),
        ]);
    }

    public function adjustStock(Request $request, Product $product, AuditLogger $audit)
    {
        $data = $request->validate([
            'quantity' => ['required', 'integer', 'not_in:0'],
            'reason' => ['required', 'string', 'max:80'],
        ]);
        $product->increment('quantity', $data['quantity']);
        $product->stockMovements()->create([
            'quantity' => $data['quantity'],
            'reason' => $data['reason'],
            'user_id' => $request->user()->id,
        ]);
        $audit->log('inventory.adjusted', $product, $data);

        return back()->with('status', 'Stock updated.');
    }
}
