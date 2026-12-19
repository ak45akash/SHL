<?php

namespace Database\Seeders;

use App\Models\Address;
use App\Models\AdminActivityLog;
use App\Models\Category;
use App\Models\Collection;
use App\Models\ContactMessage;
use App\Models\Coupon;
use App\Models\HomepageSection;
use App\Models\KittyPlan;
use App\Models\Metal;
use App\Models\MetalRate;
use App\Models\Order;
use App\Models\Product;
use App\Models\PurityOption;
use App\Models\Role;
use App\Models\Tag;
use App\Models\User;
use App\Services\KittyService;
use App\Services\PricingService;
use App\Services\WalletService;
use App\Support\Money;
use Illuminate\Database\Seeder;

class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        $owner = User::query()->where('email', 'owner@shlhjewellers.test')->first();
        $customerRole = Role::query()->where('slug', 'customer')->first();
        if (! $owner || ! $customerRole) {
            return;
        }

        $this->staff();
        $customers = $this->customers($customerRole->id);
        $this->catalogue();
        $this->rateHistory($owner);
        $this->homepage();
        $this->orders($customers, $owner);
        $this->kitty($customers);
        $this->wallets($customers, $owner);
        $this->messages();
        $this->activity($owner);
        $this->coupons();

        app(PricingService::class)->refreshAll();
    }

    private function staff(): void
    {
        foreach ([
            ['Meera manager', 'manager@shlhjewellers.test', 'manager'],
            ['Accounts desk', 'accounts@shlhjewellers.test', 'accountant'],
        ] as [$name, $email, $role]) {
            $roleId = Role::query()->where('slug', $role)->value('id');
            User::query()->updateOrCreate(['email' => $email], [
                'name' => $name,
                'password' => 'password',
                'role_id' => $roleId,
                'status' => 'active',
            ]);
        }
    }

    /**
     * @return array<string, User>
     */
    private function customers(int $roleId): array
    {
        $people = [
            'anaya' => ['Anaya Sharma', 'anaya@example.com'],
            'rohan' => ['Rohan Gupta', 'rohan@example.com'],
            'kavya' => ['Kavya Devi', 'kavya@example.com'],
            'imran' => ['Imran Ali', 'imran@example.com'],
        ];
        $users = [];
        foreach ($people as $key => [$name, $email]) {
            $user = User::query()->updateOrCreate(['email' => $email], [
                'name' => $name,
                'password' => 'password',
                'role_id' => $roleId,
                'status' => 'active',
            ]);
            Address::query()->updateOrCreate(
                ['user_id' => $user->id, 'label' => 'Home'],
                [
                    'name' => $name,
                    'line1' => 'Sample address for demo orders',
                    'city' => 'Kathua',
                    'state' => 'Jammu & Kashmir',
                    'postal_code' => '184101',
                    'country' => 'India',
                    'is_default' => true,
                ],
            );
            $users[$key] = $user;
        }

        return $users;
    }

    private function catalogue(): void
    {
        $gold = Metal::query()->where('slug', 'gold')->first();
        $silver = Metal::query()->where('slug', 'silver')->first();
        $purity = fn (string $slug) => PurityOption::query()->where('slug', $slug)->first();
        $category = fn (string $slug) => Category::query()->where('slug', $slug)->first();
        $everyday = Collection::query()->where('slug', 'everyday')->first();
        $bridal = Collection::query()->where('slug', 'bridal')->first();

        $pieces = [
            ['Gold chain', 'SHL-CH-09', 'chain', $category('gold'), $gold, $purity('22k'), 12, 11.4, 'brand/pieces/necklace.svg', 'A 22K chain sold by finished weight.', true, true, $everyday, true, 3],
            ['Silver kada', 'SHL-SK-10', 'kada', $category('silver'), $silver, $purity('925'), 36, 34, 'brand/pieces/bangle.svg', 'A 925 silver kada for daily wear.', false, true, $everyday, true, 1],
            ['Diamond studs', 'SHL-DS-11', 'earring', $category('diamond'), $gold, $purity('18k'), 3.2, 2.8, 'brand/pieces/earring.svg', '18K studs with a small diamond in each ear.', true, true, $bridal, false, 0],
            ['Emerald pendant', 'SHL-EP-12', 'pendant', $category('gemstone'), $gold, $purity('18k'), 6.1, 5.4, 'brand/pieces/pendant.svg', 'An 18K pendant with an emerald. Stone value is confirmed after inspection.', false, true, null, false, 0],
        ];

        foreach ($pieces as [$name, $sku, $type, $cat, $metal, $purityOption, $gross, $net, $image, $summary, $featured, $isNew, $collection, $tracked, $qty]) {
            if (! $cat || ! $metal || ! $purityOption) {
                continue;
            }
            $product = Product::query()->updateOrCreate(['sku' => $sku], [
                'category_id' => $cat->id,
                'name' => $name,
                'slug' => str($name)->slug().'-'.str($sku)->lower(),
                'jewellery_type' => $type,
                'summary' => $summary,
                'description' => $summary.' The estimate uses the current store rate and the making and tax rules.',
                'staff_notes' => 'Demo workshop note. Not for the website or the public API.',
                'metal_id' => $metal->id,
                'purity_option_id' => $purityOption->id,
                'gross_weight' => $gross,
                'net_weight' => $net,
                'price_mode' => 'calculated',
                'stock_status' => $tracked && $qty < 1 ? 'out_of_stock' : ($tracked ? 'in_stock' : 'made_to_order'),
                'track_inventory' => $tracked,
                'quantity' => $qty,
                'is_active' => true,
                'is_featured' => $featured,
                'is_new' => $isNew,
                'delivery_note' => $tracked ? 'Ready pieces can be collected from the Kathua store after confirmation.' : 'Made to order. Confirm the finished weight before you pay.',
            ]);
            $product->media()->updateOrCreate(['path' => $image], ['type' => 'image', 'alt' => $name, 'sort' => 1, 'is_cover' => true]);
            if ($collection) {
                $product->collections()->syncWithoutDetaching([$collection->id]);
            }
        }

        $studs = Product::query()->where('sku', 'SHL-DS-11')->first();
        $studs?->diamondSpecs()->updateOrCreate(['product_id' => $studs->id], [
            'shape' => 'Round', 'carat' => 0.20, 'color' => 'H', 'clarity' => 'SI', 'count' => 2,
            'price_basis' => 'per_carat', 'price_value' => 45000, 'certification' => 'In-house',
        ]);
        $emerald = Product::query()->where('sku', 'SHL-EP-12')->first();
        $emerald?->gemstoneSpecs()->updateOrCreate(['product_id' => $emerald->id], [
            'stone_type' => 'Emerald', 'shape' => 'Oval', 'carat' => 0.60, 'count' => 1, 'price_basis' => 'fixed', 'price_value' => 9000,
        ]);

        foreach (['Bridal', 'Daily wear', 'Gift'] as $name) {
            $tag = Tag::query()->updateOrCreate(['slug' => str($name)->slug()], ['name' => $name]);
            Product::query()->where('is_featured', $name === 'Bridal')->limit(4)->get()->each(
                fn (Product $product) => $product->tags()->syncWithoutDetaching([$tag->id]),
            );
        }
    }

    private function rateHistory(User $owner): void
    {
        $rows = [
            ['22k', '8910.00'],
            ['18k', '7290.00'],
            ['925', '104.00'],
        ];
        foreach ($rows as [$slug, $rate]) {
            $purity = PurityOption::query()->where('slug', $slug)->first();
            if (! $purity) {
                continue;
            }
            MetalRate::query()->updateOrCreate(
                [
                    'metal_id' => $purity->metal_id,
                    'purity_option_id' => $purity->id,
                    'effective_at' => now()->subDays(10)->startOfDay(),
                ],
                [
                    'rate_per_gram' => $rate,
                    'source_note' => 'Sample history. Not a market feed.',
                    'created_by' => $owner->id,
                ],
            );
        }
    }

    private function homepage(): void
    {
        HomepageSection::query()->updateOrCreate(
            ['type' => 'products', 'title' => 'Featured pieces'],
            ['payload' => ['source' => 'featured'], 'sort' => 4, 'is_active' => true],
        );
        foreach ([
            'collections' => 5,
            'rates' => 6,
            'kitty' => 7,
            'story' => 8,
            'contact' => 9,
        ] as $type => $sort) {
            HomepageSection::query()->where('type', $type)->update(['sort' => $sort]);
        }
    }

    /**
     * @param  array<string, User>  $customers
     */
    private function orders(array $customers, User $owner): void
    {
        $pricing = app(PricingService::class);
        $samples = [
            ['SHL-900001', 'anaya', 'SHL-NK-01', 12, 'delivered', 'paid', 'fulfilled', 'sandbox'],
            ['SHL-900002', 'rohan', 'SHL-BG-02', 9, 'shipped', 'paid', 'shipped', 'sandbox'],
            ['SHL-900003', 'kavya', 'SHL-ER-05', 6, 'in_production', 'paid', 'in_production', 'sandbox'],
            ['SHL-900004', 'imran', 'SHL-PD-04', 3, 'confirmed', 'paid', 'unfulfilled', 'sandbox'],
            ['SHL-900005', 'anaya', 'SHL-SV-07', 1, 'pending', 'pending', 'unfulfilled', 'pay_at_store'],
            ['SHL-900006', 'rohan', 'SHL-GS-08', 0, 'cancelled', 'refunded', 'cancelled', 'sandbox'],
        ];

        foreach ($samples as [$number, $who, $sku, $daysAgo, $status, $paymentStatus, $fulfillment, $provider]) {
            if (Order::query()->where('number', $number)->exists()) {
                continue;
            }
            $user = $customers[$who];
            $product = Product::query()->where('sku', $sku)->first();
            if (! $product) {
                continue;
            }
            $quote = $pricing->quote($product);
            $placed = now()->subDays($daysAgo)->setTime(11, 30);
            $address = [
                'name' => $user->name,
                'phone' => null,
                'line1' => 'Sample address for demo orders',
                'city' => 'Kathua',
                'state' => 'Jammu & Kashmir',
                'postal_code' => '184101',
                'country' => 'India',
            ];
            $order = Order::query()->create([
                'number' => $number,
                'invoice_number' => 'INV-'.substr($number, 4),
                'user_id' => $user->id,
                'email' => $user->email,
                'status' => $status,
                'payment_status' => $paymentStatus,
                'fulfillment_status' => $fulfillment,
                'currency' => 'INR',
                'subtotal' => $quote->subtotal,
                'discount' => '0.00',
                'tax' => $quote->tax,
                'shipping' => '0.00',
                'wallet_applied' => '0.00',
                'total' => $quote->total,
                'shipping_address' => $address,
                'billing_address' => $address,
                'customer_note' => 'Demo order for the admin panel.',
                'internal_note' => 'Seeded sample. Not a live sale.',
                'rate_snapshot' => ['rates' => $quote->rates, 'tax_percent' => $quote->taxPercent],
                'breakdown' => ['estimate' => false, 'demo' => true],
                'shipping_method' => 'collection',
                'placed_at' => $placed,
            ]);
            $order->forceFill(['created_at' => $placed, 'updated_at' => $placed])->save();
            $order->items()->create([
                'product_id' => $product->id,
                'name' => $product->name,
                'sku' => $product->sku,
                'quantity' => 1,
                'unit_price' => $quote->subtotal,
                'discount' => '0.00',
                'line_total' => $quote->subtotal,
                'breakdown' => $quote->toArray(),
            ]);
            $order->histories()->create([
                'user_id' => $user->id,
                'from_status' => null,
                'to_status' => 'pending',
                'note' => 'Demo order placed',
            ]);
            if ($status !== 'pending') {
                $order->histories()->create([
                    'user_id' => $owner->id,
                    'from_status' => 'pending',
                    'to_status' => $status,
                    'note' => 'Demo status',
                ]);
            }
            $payment = $order->payments()->create([
                'provider' => $provider,
                'amount' => $quote->total,
                'status' => $paymentStatus === 'pending' ? 'pending' : ($paymentStatus === 'refunded' ? 'refunded' : 'paid'),
                'reference' => 'demo-'.$number,
                'payload' => ['mode' => 'demo'],
                'paid_at' => $paymentStatus === 'pending' ? null : $placed,
            ]);
            if ($paymentStatus === 'refunded') {
                $order->refunds()->create([
                    'payment_id' => $payment->id,
                    'amount' => $quote->total,
                    'reason' => 'Demo cancellation',
                    'status' => 'recorded',
                    'created_by' => $owner->id,
                ]);
            }
        }
    }

    /**
     * @param  array<string, User>  $customers
     */
    private function kitty(array $customers): void
    {
        $kitty = app(KittyService::class);
        $monthly = KittyPlan::query()->where('slug', 'monthly-gold')->first();
        $waiver = KittyPlan::query()->where('slug', 'making-waiver')->first();
        if ($monthly && ! $monthly->memberships()->where('user_id', $customers['kavya']->id)->exists()) {
            $membership = $kitty->enroll($customers['kavya'], $monthly);
            foreach ($membership->installments()->orderBy('sequence')->take(3)->get() as $installment) {
                $kitty->markInstallmentPaid($installment, 'demo-kitty-'.$installment->sequence);
            }
        }
        if ($waiver && ! $waiver->memberships()->where('user_id', $customers['imran']->id)->exists()) {
            $membership = $kitty->enroll($customers['imran'], $waiver);
            foreach ($membership->installments as $installment) {
                $kitty->markInstallmentPaid($installment, 'demo-waiver-'.$installment->sequence);
            }
        }
    }

    /**
     * @param  array<string, User>  $customers
     */
    private function wallets(array $customers, User $owner): void
    {
        $wallets = app(WalletService::class);
        $wallet = $wallets->for($customers['anaya']);
        if (Money::comp((string) $wallet->balance, '0') === 0 && $wallet->entries()->doesntExist()) {
            $wallets->credit($customers['anaya'], '2500.00', 'adjustment', 'Demo opening credit', 'demo-wallet', $owner->id);
            $wallets->debit($customers['anaya'], '500.00', 'order', 'Demo wallet use', 'demo-wallet-use', $owner->id);
        }
    }

    private function messages(): void
    {
        $rows = [
            ['Anaya Sharma', 'anaya@example.com', 'Necklace weight', 'Please confirm the finished weight of the kundan necklace before billing.', null],
            ['Rohan Gupta', 'rohan@example.com', 'Bangle size', 'Can the bangle pair be finished a size smaller?', null],
            ['Kavya Devi', 'kavya@example.com', 'Store visit', 'We would like to see the bridal pieces on Saturday.', now()->subDay()],
        ];
        foreach ($rows as [$name, $email, $subject, $message, $readAt]) {
            ContactMessage::query()->updateOrCreate(
                ['email' => $email, 'subject' => $subject],
                ['name' => $name, 'message' => $message, 'read_at' => $readAt],
            );
        }
    }

    private function activity(User $owner): void
    {
        $rows = [
            ['rate.updated', 'Sample rate note saved for the demo history.'],
            ['order.status', 'Demo order marked delivered.'],
            ['coupon.created', 'WELCOME10 is available for a first order.'],
            ['wallet.adjusted', 'Demo wallet credit recorded on the ledger.'],
        ];
        foreach ($rows as [$action, $note]) {
            AdminActivityLog::query()->firstOrCreate(
                ['user_id' => $owner->id, 'action' => $action],
                ['properties' => ['note' => $note, 'demo' => true]],
            );
        }
    }

    private function coupons(): void
    {
        Coupon::query()->updateOrCreate(['code' => 'SILVER500'], [
            'description' => '₹500 off silver pieces when the cart is at least ₹4,000.',
            'type' => 'fixed',
            'value' => 500,
            'is_active' => true,
            'min_cart' => 4000,
            'max_discount' => 500,
            'per_customer_limit' => 2,
            'applies_to' => 'categories',
            'include_ids' => [Category::query()->where('slug', 'silver')->value('id')],
            'audience' => 'all',
            'discount_components' => ['metal', 'making'],
        ]);
    }
}
