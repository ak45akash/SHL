<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\OrderResource;
use App\Http\Resources\ProductResource;
use App\Models\Category;
use App\Models\CmsPage;
use App\Models\Collection;
use App\Models\HomepageSection;
use App\Models\KittyPlan;
use App\Models\MetalRate;
use App\Models\CartItem;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentWebhook;
use App\Support\Customization;
use App\Models\Product;
use App\Models\Role;
use App\Models\User;
use App\Services\CartService;
use App\Services\CheckoutService;
use App\Services\CouponService;
use App\Services\KittyService;
use App\Services\PricingService;
use App\Services\RateService;
use App\Services\WalletService;
use App\Services\WishlistService;
use App\Support\Settings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\Rules\Password as PasswordRule;

class ApiController extends Controller
{
    public function register(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'unique:users,email'],
            'password' => ['required', 'confirmed', PasswordRule::min(8)],
            'phone' => ['nullable', 'string', 'max:30'],
        ]);
        $user = User::query()->create([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'password' => $data['password'],
            'role_id' => Role::query()->where('slug', 'customer')->value('id'),
            'status' => 'active',
        ]);

        return response()->json(['token' => $user->createToken('mobile')->plainTextToken, 'user' => $this->userPayload($user)], 201);
    }

    public function login(Request $request)
    {
        $data = $request->validate(['email' => ['required', 'email'], 'password' => ['required', 'string']]);
        $user = User::query()->where('email', $data['email'])->first();
        if (! $user || ! Hash::check($data['password'], $user->password) || ! $user->isActive()) {
            return response()->json(['message' => 'Invalid credentials.'], 422);
        }

        return response()->json(['token' => $user->createToken('mobile')->plainTextToken, 'user' => $this->userPayload($user)]);
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()?->delete();

        return response()->json(['message' => 'Signed out.']);
    }

    public function updateUser(Request $request)
    {
        $user = $request->user();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['required', 'email', 'max:160', \Illuminate\Validation\Rule::unique('users', 'email')->ignore($user->id)],
            'password' => ['nullable', 'confirmed', PasswordRule::min(8)],
        ]);
        $user->fill(['name' => $data['name'], 'phone' => $data['phone'] ?? null, 'email' => $data['email']]);
        if (! empty($data['password'])) {
            $user->password = $data['password'];
        }
        $user->save();

        return response()->json(['data' => $this->userPayload($user)]);
    }

    public function user(Request $request)
    {
        return response()->json(['data' => $this->userPayload($request->user())]);
    }

    public function forgot(Request $request)
    {
        $request->validate(['email' => ['required', 'email']]);
        Password::sendResetLink($request->only('email'));

        return response()->json(['message' => 'If that email is registered, a reset link has been sent.']);
    }

    public function reset(Request $request)
    {
        $request->validate([
            'email' => ['required', 'email'],
            'token' => ['required'],
            'password' => ['required', 'confirmed', PasswordRule::min(8)],
        ]);
        $status = Password::reset($request->only('email', 'password', 'password_confirmation', 'token'), function (User $user, string $password) {
            $user->forceFill(['password' => $password])->save();
        });

        return $status === Password::PASSWORD_RESET
            ? response()->json(['message' => 'Password updated.'])
            : response()->json(['message' => __($status)], 422);
    }

    public function categories()
    {
        return response()->json(['data' => Category::query()->where('is_active', true)->orderBy('sort')->get(['id', 'parent_id', 'name', 'slug', 'description'])]);
    }

    public function collections()
    {
        return response()->json(['data' => Collection::query()->where('is_active', true)->orderBy('sort')->get(['id', 'name', 'slug', 'description'])]);
    }

    public function products(Request $request)
    {
        $products = Product::query()->where('is_active', true)->with('media', 'metal', 'purity', 'category')
            ->when($request->q, fn ($query, $q) => $query->where('name', 'like', "%{$q}%"))
            ->latest()->paginate(12);

        return ProductResource::collection($products);
    }

    public function product(Product $product, PricingService $pricing)
    {
        abort_unless($product->is_active, 404);
        $product->load('media', 'metal', 'purity', 'category', 'diamondSpecs', 'gemstoneSpecs');

        return (new ProductResource($product))->additional(['quote' => $pricing->quote($product)->toArray()]);
    }

    public function rates(RateService $rates)
    {
        return response()->json(['data' => $rates->current()->map(fn ($rate) => [
            'metal' => $rate->metal?->name,
            'purity' => $rate->purity?->name,
            'rate_per_gram' => $rate->rate_per_gram,
            'effective_at' => $rate->effective_at->toIso8601String(),
        ])]);
    }

    public function rateHistory()
    {
        abort_unless(Settings::bool('rate_history_enabled', true), 404);

        return response()->json(['data' => MetalRate::query()->with('metal', 'purity')->latest('effective_at')->paginate(30)]);
    }

    public function calculator(Request $request, PricingService $pricing)
    {
        $data = $request->validate([
            'metal_id' => ['required', 'exists:metals,id'],
            'purity_option_id' => ['required', 'exists:purity_options,id'],
            'net_weight' => ['required', 'numeric', 'min:0.001'],
            'diamond_carat' => ['nullable', 'numeric', 'min:0'],
            'diamond_rate' => ['nullable', 'numeric', 'min:0'],
            'gemstone_value' => ['nullable', 'numeric', 'min:0'],
        ]);

        return response()->json(['data' => $pricing->estimate($data)->toArray()]);
    }

    public function plans()
    {
        return response()->json(['data' => KittyPlan::query()->where('is_active', true)->get()->map(fn ($plan) => [
            'id' => $plan->id,
            'name' => $plan->name,
            'slug' => $plan->slug,
            'installment_amount' => $plan->installment_amount,
            'frequency' => $plan->frequency,
            'duration_count' => $plan->duration_count,
            'benefit' => $plan->benefitSummary(),
            'terms' => $plan->terms,
            'eligibility' => $plan->eligibility,
        ])]);
    }

    public function pages()
    {
        return response()->json(['data' => CmsPage::query()->where('is_published', true)->get(['title', 'slug', 'meta_description'])]);
    }

    public function page(CmsPage $page)
    {
        abort_unless($page->is_published, 404);

        return response()->json(['data' => $page->only(['title', 'slug', 'body', 'meta_title', 'meta_description'])]);
    }

    public function homepage()
    {
        return response()->json(['data' => HomepageSection::query()->where('is_active', true)->with('slides')->orderBy('sort')->get()]);
    }

    public function settings()
    {
        return response()->json(['data' => [
            'business_name' => Settings::get('business_name'),
            'phone' => Settings::get('phone'),
            'email' => Settings::get('email'),
            'address' => Settings::get('address'),
            'currency_code' => Settings::get('currency_code', 'INR'),
            'currency_symbol' => Settings::get('currency_symbol', '₹'),
        ]]);
    }

    public function wishlist(WishlistService $wishlists)
    {
        $items = $wishlists->current()->items()->with('product.media')->get();

        return response()->json(['data' => ProductResource::collection($items->pluck('product')->filter())]);
    }

    public function toggleWishlist(Product $product, WishlistService $wishlists)
    {
        return response()->json(['saved' => $wishlists->toggle($product)]);
    }

    public function cart(CartService $carts, PricingService $pricing)
    {
        $cart = $carts->current()->load('items.product');

        return response()->json(['data' => [
            'coupon_code' => $cart->coupon_code,
            'items' => $cart->items->map(fn ($item) => [
                'id' => $item->id,
                'quantity' => $item->quantity,
                'product' => $item->product ? new ProductResource($item->product->loadMissing('media')) : null,
                'quote' => $item->product ? $pricing->quote($item->product, ['variant_id' => $item->product_variant_id])->multiply($item->quantity)->toArray() : null,
            ]),
        ]]);
    }

    public function addCart(Request $request, CartService $carts)
    {
        $data = $request->validate([
            'product_id' => ['required', 'exists:products,id'],
            'quantity' => ['nullable', 'integer', 'min:1', 'max:10'],
            'variant_id' => ['nullable', 'integer'],
            'options' => ['nullable', 'array'],
        ]);
        $product = Product::query()->where('is_active', true)->findOrFail($data['product_id']);
        $variantId = $data['variant_id'] ?? null;
        if ($variantId && ! $product->variants()->whereKey($variantId)->where('is_active', true)->exists()) {
            return response()->json(['message' => 'Choose an available option.'], 422);
        }
        $carts->add($product, (int) ($data['quantity'] ?? 1), $variantId, Customization::sanitize($product, $data['options'] ?? []));

        return response()->json(['message' => 'Added to cart.']);
    }

    public function updateCart(Request $request, CartItem $item, CartService $carts)
    {
        abort_unless($item->cart_id === $carts->current()->id, 403);
        $data = $request->validate(['quantity' => ['required', 'integer', 'min:1', 'max:10']]);
        $item->update(['quantity' => $data['quantity']]);

        return response()->json(['data' => ['id' => $item->id, 'quantity' => $item->quantity]]);
    }

    public function removeCart(CartItem $item, CartService $carts)
    {
        abort_unless($item->cart_id === $carts->current()->id, 403);
        $item->delete();

        return response()->json(['message' => 'Removed.']);
    }

    public function validateCoupon(Request $request, CouponService $coupons, CartService $carts, PricingService $pricing)
    {
        $data = $request->validate(['code' => ['required', 'string']]);
        $cart = $carts->current()->load('items.product');
        $lines = [];
        foreach ($cart->items as $item) {
            if ($item->product) {
                $lines[] = ['product' => $item->product, 'quote' => $pricing->quote($item->product)->multiply($item->quantity), 'quantity' => $item->quantity];
            }
        }
        $result = $coupons->evaluate($coupons->findCode($data['code']), $lines, $request->user());

        return response()->json(['data' => ['ok' => $result['ok'], 'reason' => $result['reason'], 'discount' => $result['discount']]], $result['ok'] ? 200 : 422);
    }

    public function checkout(Request $request, CheckoutService $checkout)
    {
        $data = $request->validate([
            'name' => ['required', 'string'],
            'phone' => ['nullable', 'string'],
            'line1' => ['required', 'string'],
            'line2' => ['nullable', 'string'],
            'city' => ['required', 'string'],
            'state' => ['required', 'string'],
            'postal_code' => ['required', 'string'],
            'payment_method' => ['required', 'in:sandbox,pay_at_store'],
            'use_wallet' => ['nullable', 'boolean'],
        ]);
        $order = $checkout->place($request->user(), $data);

        return (new OrderResource($order->load('items')))->response()->setStatusCode(201);
    }

    public function orders(Request $request)
    {
        return OrderResource::collection($request->user()->orders()->latest()->paginate(12));
    }

    public function order(Request $request, Order $order)
    {
        abort_unless($order->user_id === $request->user()->id || $request->user()->hasPermission('orders.view'), 403);

        return new OrderResource($order->load('items'));
    }

    public function addresses(Request $request)
    {
        return response()->json(['data' => $request->user()->addresses]);
    }

    public function storeAddress(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string'],
            'line1' => ['required', 'string'],
            'city' => ['required', 'string'],
            'state' => ['required', 'string'],
            'postal_code' => ['required', 'string'],
            'phone' => ['nullable', 'string'],
        ]);

        return response()->json(['data' => $request->user()->addresses()->create($data)], 201);
    }

    public function wallet(Request $request, WalletService $wallets)
    {
        abort_unless(Settings::bool('wallet_enabled', true), 404);
        $wallet = $wallets->for($request->user());

        return response()->json([
            'data' => [
                'balance' => $wallet->balance,
                'entries' => $wallet->entries()->limit(50)->get(['direction', 'amount', 'balance_after', 'source', 'description', 'created_at']),
            ],
        ]);
    }

    public function memberships(Request $request)
    {
        return response()->json(['data' => $request->user()->kittyMemberships()->with('plan', 'installments')->get()]);
    }

    public function enroll(KittyPlan $plan, KittyService $kitty, Request $request)
    {
        return response()->json(['data' => $kitty->enroll($request->user(), $plan)->load('installments', 'plan')], 201);
    }

    public function notifications(Request $request)
    {
        return response()->json(['data' => $request->user()->notifications()->latest()->limit(30)->get()]);
    }

    public function updatePreferences(Request $request)
    {
        $request->validate([
            'order_email' => ['nullable', 'boolean'],
            'kitty_email' => ['nullable', 'boolean'],
        ]);
        foreach (['order' => 'order_email', 'kitty' => 'kitty_email'] as $type => $field) {
            $request->user()->notificationPreferences()->updateOrCreate(
                ['channel' => 'mail', 'notification_type' => $type],
                ['enabled' => $request->boolean($field)],
            );
        }

        return response()->json(['message' => 'Preferences saved.']);
    }

    public function payment(Request $request, Payment $payment)
    {
        $payment->load('order');
        abort_unless($payment->order && ($payment->order->user_id === $request->user()->id || $request->user()->hasPermission('orders.view')), 403);

        return response()->json(['data' => [
            'id' => $payment->id,
            'status' => $payment->status,
            'amount' => $payment->amount,
            'provider' => $payment->provider,
            'order_number' => $payment->order->number,
        ]]);
    }

    public function webhook(Request $request, string $provider)
    {
        $secret = (string) Settings::get('payment_webhook_secret', '');
        if ($secret === '' || ! hash_equals($secret, (string) $request->header('X-Webhook-Secret'))) {
            return response()->json(['message' => 'Webhook secret is not configured or does not match.'], 401);
        }
        $eventId = (string) $request->input('event_id', '');
        if ($eventId === '') {
            return response()->json(['message' => 'event_id is required.'], 422);
        }
        $hook = PaymentWebhook::query()->firstOrCreate(
            ['provider' => $provider, 'event_id' => $eventId],
            ['payload' => $request->all()],
        );
        if ($hook->processed_at) {
            return response()->json(['message' => 'Already processed.']);
        }
        if ($request->input('status') === 'paid' && $request->filled('order_number')) {
            $order = Order::query()->where('number', $request->input('order_number'))->first();
            $payment = $order?->payments()->where('provider', $provider)->where('status', 'pending')->latest()->first();
            if ($order && $payment && $order->payment_status !== 'paid') {
                $payment->update(['status' => 'paid', 'paid_at' => now(), 'reference' => $request->input('reference')]);
                $from = $order->status;
                $order->update(['payment_status' => 'paid', 'status' => $order->status === 'pending' ? 'confirmed' : $order->status]);
                if ($from !== $order->status) {
                    $order->histories()->create(['from_status' => $from, 'to_status' => $order->status, 'note' => 'Payment webhook']);
                }
            }
        }
        $hook->update(['processed_at' => now(), 'payload' => $request->all()]);

        return response()->json(['message' => 'Accepted.']);
    }

    public function adminOrders()
    {
        return OrderResource::collection(Order::query()->latest()->paginate(20));
    }

    public function adminProducts()
    {
        return ProductResource::collection(Product::query()->with('media', 'category')->latest()->paginate(20));
    }

    public function adminStoreRate(Request $request, RateService $rates)
    {
        $data = $request->validate([
            'metal_id' => ['required', 'exists:metals,id'],
            'purity_option_id' => ['required', 'exists:purity_options,id'],
            'rate_per_gram' => ['required', 'numeric', 'min:0'],
            'effective_at' => ['required', 'date'],
            'source_note' => ['nullable', 'string'],
        ]);
        $rate = $rates->record((int) $data['metal_id'], (int) $data['purity_option_id'], (string) $data['rate_per_gram'], $data['effective_at'], $data['source_note'] ?? null, $request->user());

        return response()->json(['data' => $rate], 201);
    }

    public function adminSales()
    {
        return response()->json(['data' => [
            'orders' => Order::query()->count(),
            'paid_total' => Order::query()->where('payment_status', 'paid')->sum('total'),
        ]]);
    }

    private function userPayload(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $user->phone,
            'role' => $user->role?->slug,
        ];
    }
}
