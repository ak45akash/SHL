<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\CmsPage;
use App\Models\Collection;
use App\Models\Coupon;
use App\Models\HomepageSection;
use App\Models\KittyPlan;
use App\Models\Metal;
use App\Models\MetalRate;
use App\Models\Permission;
use App\Models\PricingRule;
use App\Models\Product;
use App\Models\PurityOption;
use App\Models\Role;
use App\Models\User;
use App\Services\PricingService;
use App\Support\Settings;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = [
            'admin.access' => 'Admin',
            'products.view' => 'Products',
            'products.manage' => 'Products',
            'pricing.manage' => 'Pricing',
            'rates.manage' => 'Pricing',
            'cad.view' => 'Products',
            'cad.download' => 'Products',
            'orders.view' => 'Orders',
            'orders.manage' => 'Orders',
            'customers.view' => 'Customers',
            'customers.manage' => 'Customers',
            'payments.manage' => 'Orders',
            'wallet.manage' => 'Wallet',
            'kitty.manage' => 'Kitty',
            'coupons.manage' => 'Promotions',
            'cms.manage' => 'Content',
            'reports.view' => 'Reports',
            'users.manage' => 'Staff',
            'settings.manage' => 'Settings',
            'inventory.manage' => 'Inventory',
        ];

        foreach ($permissions as $slug => $group) {
            Permission::query()->updateOrCreate(['slug' => $slug], ['name' => str($slug)->replace('.', ' ')->title()->toString(), 'group' => $group]);
        }

        $all = Permission::query()->pluck('id', 'slug');
        $grant = function (string $slug, string $name, array $slugs) use ($all) {
            $role = Role::query()->updateOrCreate(['slug' => $slug], ['name' => $name]);
            $role->permissions()->sync($all->only($slugs)->values());

            return $role;
        };

        $super = $grant('super_admin', 'Super Admin', $all->keys()->all());
        $grant('owner', 'Jeweller / Owner', $all->keys()->all());
        $grant('manager', 'Manager', ['admin.access', 'products.view', 'products.manage', 'orders.view', 'orders.manage', 'customers.view', 'customers.manage', 'inventory.manage', 'coupons.manage', 'kitty.manage', 'reports.view', 'cms.manage', 'cad.view', 'cad.download']);
        $grant('accountant', 'Accountant', ['admin.access', 'orders.view', 'payments.manage', 'wallet.manage', 'reports.view', 'rates.manage']);
        $grant('inventory', 'Inventory Staff', ['admin.access', 'products.view', 'products.manage', 'inventory.manage', 'cad.view', 'cad.download']);
        $grant('orders', 'Order Staff', ['admin.access', 'orders.view', 'orders.manage', 'customers.view', 'cad.view', 'cad.download']);
        $grant('content', 'Content Editor', ['admin.access', 'cms.manage', 'products.view']);
        $customerRole = $grant('customer', 'Customer', []);

        User::query()->updateOrCreate(['email' => 'owner@shlhjewellers.test'], [
            'name' => 'Store owner',
            'password' => 'password',
            'role_id' => $super->id,
            'status' => 'active',
        ]);
        User::query()->updateOrCreate(['email' => 'customer@example.com'], [
            'name' => 'Sample customer',
            'password' => 'password',
            'role_id' => $customerRole->id,
            'status' => 'active',
        ]);

        Settings::putMany([
            'business_name' => 'Shri Harbans Lal Saraf Jewellers',
            'tagline' => 'Gold and silver, finished in Kathua.',
            'phone' => '',
            'email' => 'hello@shriharbanslal.example',
            'address' => 'Kathua, Jammu & Kashmir',
            'hours' => 'Monday to Saturday, 10:30–19:30',
            'currency_code' => 'INR',
            'currency_symbol' => '₹',
            'tax_label' => 'GST',
            'shipping_flat_rate' => '0',
            'shipping_free_over' => '0',
            'wallet_enabled' => '1',
            'wallet_checkout_enabled' => '1',
            'payment_sandbox_enabled' => '1',
            'payment_store_enabled' => '1',
            'rate_history_enabled' => '1',
            'kitty_checkout_enabled' => '1',
            'low_stock_threshold' => '2',
            'diamond_default_per_carat' => '45000',
            'seo_title' => 'Shri Harbans Lal Saraf Jewellers · Kathua',
            'seo_description' => 'Gold, silver, diamond and gemstone jewellery from Shri Harbans Lal Saraf Jewellers in Kathua.',
        ], 'business');

        $gold = Metal::query()->updateOrCreate(['slug' => 'gold'], ['name' => 'Gold', 'is_active' => true]);
        $silver = Metal::query()->updateOrCreate(['slug' => 'silver'], ['name' => 'Silver', 'is_active' => true]);
        $purities = [
            [$gold, '24K', '24k', '99.9000', 1, '9800.00'],
            [$gold, '22K', '22k', '91.6000', 2, '8980.00'],
            [$gold, '18K', '18k', '75.0000', 3, '7350.00'],
            [$silver, '999', '999', '99.9000', 1, '115.00'],
            [$silver, '925', '925', '92.5000', 2, '106.00'],
        ];
        $purityModels = [];
        foreach ($purities as [$metal, $name, $slug, $fineness, $sort, $rate]) {
            $purity = PurityOption::query()->updateOrCreate(
                ['metal_id' => $metal->id, 'slug' => $slug],
                ['name' => $name, 'fineness' => $fineness, 'sort' => $sort, 'is_active' => true],
            );
            $purityModels[$slug] = $purity;
            MetalRate::query()->updateOrCreate(
                ['metal_id' => $metal->id, 'purity_option_id' => $purity->id, 'effective_at' => now()->startOfDay()],
                ['rate_per_gram' => $rate, 'source_note' => 'Sample opening rate. Replace from Admin → Rates.'],
            );
        }

        PricingRule::query()->updateOrCreate(['name' => 'Standard making'], ['scope' => 'global', 'component' => 'making', 'calc_type' => 'percent', 'value' => 8, 'is_active' => true]);
        PricingRule::query()->updateOrCreate(['name' => 'Standard wastage'], ['scope' => 'global', 'component' => 'wastage', 'calc_type' => 'percent', 'value' => 0, 'is_active' => true]);
        PricingRule::query()->updateOrCreate(['name' => 'GST'], ['scope' => 'global', 'component' => 'tax', 'calc_type' => 'percent', 'value' => 3, 'is_active' => true]);

        $categories = [];
        foreach ([
            ['Gold', 'gold', 'Yellow gold pieces in 22K and 18K.'],
            ['Silver', 'silver', 'Silver for the home and for gifting.'],
            ['Diamond', 'diamond', 'Diamond-set rings and earrings.'],
            ['Gemstone', 'gemstone', 'Coloured stone jewellery.'],
        ] as $index => [$name, $slug, $description]) {
            $categories[$slug] = Category::query()->updateOrCreate(['slug' => $slug], [
                'name' => $name, 'description' => $description, 'sort' => $index + 1, 'is_active' => true,
            ]);
        }
        $rings = Category::query()->updateOrCreate(['slug' => 'rings'], ['parent_id' => $categories['gold']->id, 'name' => 'Rings', 'description' => 'Gold rings.', 'sort' => 1, 'is_active' => true]);

        $bridal = Collection::query()->updateOrCreate(['slug' => 'bridal'], ['name' => 'Bridal edit', 'description' => 'Pieces chosen for weddings.', 'is_active' => true, 'sort' => 1]);
        $everyday = Collection::query()->updateOrCreate(['slug' => 'everyday'], ['name' => 'Everyday gold', 'description' => 'Light pieces for daily wear.', 'is_active' => true, 'sort' => 2]);

        $catalogue = [
            ['Kundan necklace', 'SHL-NK-01', 'necklace', $categories['gold'], $gold, $purityModels['22k'], 42, 38, 'brand/pieces/necklace.svg', 'A 22K necklace with kundan-style setting. Weight is indicative until the piece is finished.', true, true, $bridal],
            ['Gold bangle pair', 'SHL-BG-02', 'bangle', $categories['gold'], $gold, $purityModels['22k'], 28, 26, 'brand/pieces/bangle.svg', 'A pair of 22K bangles. Size can be adjusted to order.', true, false, $everyday],
            ['Diamond ring', 'SHL-RG-03', 'ring', $rings, $gold, $purityModels['18k'], 4.2, 3.6, 'brand/pieces/ring.svg', 'An 18K ring with a round diamond. The stone price uses the rate saved on the product.', true, true, $bridal],
            ['Temple pendant', 'SHL-PD-04', 'pendant', $categories['gold'], $gold, $purityModels['22k'], 8.5, 7.8, 'brand/pieces/pendant.svg', 'A 22K pendant on a light chain weight.', false, true, $everyday],
            ['Gold earrings', 'SHL-ER-05', 'earring', $categories['gold'], $gold, $purityModels['22k'], 6.4, 5.9, 'brand/pieces/earring.svg', 'A pair of 22K earrings.', true, false, $everyday],
            ['Polki jhumkas', 'SHL-ER-06', 'earring', $categories['diamond'], $gold, $purityModels['22k'], 18, 16.5, 'brand/pieces/jhumka.svg', 'Jhumkas set with uncut diamonds. Final look depends on the stones selected.', true, true, $bridal],
            ['Silver anklets', 'SHL-SV-07', 'anklet', $categories['silver'], $silver, $purityModels['925'], 50, 48, 'brand/pieces/anklet.svg', 'A pair of 925 silver anklets.', false, true, null],
            ['Ruby ring', 'SHL-GS-08', 'ring', $categories['gemstone'], $gold, $purityModels['18k'], 5, 4.2, 'brand/pieces/gem.svg', 'An 18K ring with a ruby. Stone value is a fixed component until inspected.', false, true, null],
        ];

        foreach ($catalogue as [$name, $sku, $type, $category, $metal, $purity, $gross, $net, $image, $summary, $featured, $isNew, $collection]) {
            $product = Product::query()->updateOrCreate(['sku' => $sku], [
                'category_id' => $category->id,
                'name' => $name,
                'slug' => str($name)->slug().'-'.str($sku)->lower(),
                'jewellery_type' => $type,
                'summary' => $summary,
                'description' => $summary.' Made to order unless marked in stock. The estimate uses the current store rate and the making and tax rules.',
                'staff_notes' => 'Internal finish note for the workshop. Not for the website or the public API.',
                'metal_id' => $metal->id,
                'purity_option_id' => $purity->id,
                'gross_weight' => $gross,
                'net_weight' => $net,
                'price_mode' => 'calculated',
                'stock_status' => 'made_to_order',
                'track_inventory' => false,
                'is_active' => true,
                'is_featured' => $featured,
                'is_new' => $isNew,
                'delivery_note' => 'Made-to-order pieces are typically ready for collection in 10 to 15 working days. Confirm before you pay.',
            ]);
            $product->media()->updateOrCreate(['path' => $image], ['type' => 'image', 'alt' => $name, 'sort' => 1, 'is_cover' => true]);
            if ($collection) {
                $product->collections()->syncWithoutDetaching([$collection->id]);
            }
        }

        $diamond = Product::query()->where('sku', 'SHL-RG-03')->first();
        $diamond?->update(['customization_schema' => [
            ['name' => 'size', 'label' => 'Ring size', 'type' => 'select', 'required' => true, 'options' => ['12', '14', '16', '18', '20']],
            ['name' => 'engraving', 'label' => 'Engraving', 'type' => 'text', 'max' => 16],
        ]]);
        $diamond?->diamondSpecs()->updateOrCreate(['product_id' => $diamond->id], [
            'shape' => 'Round', 'carat' => 0.35, 'color' => 'G', 'clarity' => 'VS', 'cut' => 'Excellent', 'count' => 1,
            'price_basis' => 'per_carat', 'price_value' => 45000, 'certification' => 'In-house',
        ]);
        $jhumka = Product::query()->where('sku', 'SHL-ER-06')->first();
        $jhumka?->diamondSpecs()->updateOrCreate(['product_id' => $jhumka->id], [
            'shape' => 'Uncut', 'carat' => 1.20, 'count' => 1, 'price_basis' => 'fixed', 'price_value' => 28000,
        ]);
        $ruby = Product::query()->where('sku', 'SHL-GS-08')->first();
        $ruby?->gemstoneSpecs()->updateOrCreate(['product_id' => $ruby->id], [
            'stone_type' => 'Ruby', 'shape' => 'Oval', 'carat' => 0.80, 'count' => 1, 'price_basis' => 'fixed', 'price_value' => 12000,
        ]);

        app(PricingService::class)->refreshAll();

        Coupon::query()->updateOrCreate(['code' => 'WELCOME10'], [
            'description' => '10% off making charges for a first order.',
            'type' => 'percent',
            'value' => 10,
            'is_active' => true,
            'min_cart' => 0,
            'max_discount' => 2000,
            'per_customer_limit' => 1,
            'applies_to' => 'all',
            'audience' => 'new',
            'discount_components' => ['making'],
        ]);

        KittyPlan::query()->updateOrCreate(['slug' => 'monthly-gold'], [
            'name' => 'Monthly gold kitty',
            'description' => 'A 12-month plan. The amount you pay is recorded installment by installment.',
            'eligibility' => 'Open to customers with an account at the store.',
            'terms' => "Sample plan for the website. Confirm the written terms at the store before you enrol.\nNo bonus is configured on this plan.",
            'installment_amount' => 2000,
            'frequency' => 'monthly',
            'duration_count' => 12,
            'benefit_type' => 'none',
            'benefit_value' => 0,
            'is_active' => true,
        ]);
        KittyPlan::query()->updateOrCreate(['slug' => 'making-waiver'], [
            'name' => 'Making-charge plan',
            'description' => 'Eleven monthly installments. After they are all paid, checkout can waive the configured share of making charges.',
            'eligibility' => 'One active enrollment per customer.',
            'terms' => "Sample plan. The waiver applies only to making charges, and only at the percentage saved on this plan.\nIt does not change the metal rate.",
            'installment_amount' => 5000,
            'frequency' => 'monthly',
            'duration_count' => 11,
            'benefit_type' => 'making_charge_waiver',
            'benefit_value' => 100,
            'is_active' => true,
        ]);

        $pages = [
            'about' => ['About us', "Shri Harbans Lal Saraf Jewellers works in gold and silver in Kathua, Jammu & Kashmir.\n\nPieces on this website can be made to order. Rates, making charges, wastage and tax are the figures saved by the store, and every estimate should be confirmed at the counter before you pay.\n\nReplace this page from Admin → Pages with the story you want customers to read."],
            'privacy' => ['Privacy policy', "We keep your account, orders, addresses and kitty records so we can make and deliver jewellery and run your plans.\n\nWe do not sell customer lists. Payment card numbers are not stored; a payment provider would handle those if you connect one.\n\nCAD files and staff notes stay in the admin and are not part of the public website or the public API.\n\nAsk the store if you want a copy of your information or want an account closed. Replace this text after legal review."],
            'terms' => ['Terms and conditions', "Orders are offers until the store confirms them. Made-to-order jewellery is prepared against the specification and weight agreed at the time.\n\nPrices on the website are estimates. The amount on your order confirmation is the amount locked for that order.\n\nKitty benefits are only those configured on the plan. If a benefit says none, none is offered.\n\nReplace this text after legal review."],
            'refunds' => ['Refund and cancellation', "You can cancel an order that has not been delivered. A paid sandbox or store payment is marked refunded in the ledger; a connected payment provider would send the money back once credentials are added.\n\nCustom jewellery that has already been made may be refused if the metal has been drawn. The store will say so on the order.\n\nReplace this text after legal review."],
            'shipping' => ['Shipping and delivery', "Collection from the Kathua store is the default. If a delivery charge is configured in settings, it is added at checkout and waived above the free-delivery amount.\n\nNo courier account is connected yet. Add one only when the store chooses a carrier.\n\nReplace this text with the delivery promise you actually offer."],
        ];
        foreach ($pages as $slug => [$title, $body]) {
            CmsPage::query()->updateOrCreate(['slug' => $slug], [
                'title' => $title,
                'body' => $body,
                'meta_title' => $title.' · Shri Harbans Lal Saraf Jewellers',
                'meta_description' => str($body)->limit(150)->toString(),
                'is_published' => true,
            ]);
        }

        $hero = HomepageSection::query()->updateOrCreate(['type' => 'hero', 'title' => 'Gold and silver, finished in Kathua'], [
            'subtitle' => 'Wedding sets, everyday gold, and silver gifts. Estimates follow the rates the store enters.',
            'payload' => [
                'variant' => 'carousel',
                'autoplay' => true,
                'duration' => 6500,
                'cta_label' => 'Shop jewellery',
                'cta_url' => '/jewellery',
            ],
            'sort' => 1,
            'is_active' => true,
        ]);
        $hero->slides()->updateOrCreate(['title' => 'For the wedding and the week after'], [
            'description' => 'Bridal gold and diamond pieces, made to the weight you agree.',
            'cta_label' => 'Shop jewellery',
            'cta_url' => '/jewellery',
            'sort' => 1,
            'is_active' => true,
            'alt' => 'Shri Harbans Lal Saraf Jewellers',
        ]);
        $hero->slides()->updateOrCreate(['title' => 'Today’s rates, written by the store'], [
            'description' => 'Gold and silver prices change when the jeweller updates them. Your order keeps the rate it was placed with.',
            'cta_label' => 'See rates',
            'cta_url' => '/rates',
            'sort' => 2,
            'is_active' => true,
        ]);

        HomepageSection::query()->updateOrCreate(['type' => 'categories', 'title' => 'Shop by metal'], ['sort' => 2, 'is_active' => true]);
        HomepageSection::query()->updateOrCreate(['type' => 'products', 'title' => 'New arrivals'], ['payload' => ['source' => 'new'], 'sort' => 3, 'is_active' => true]);
        HomepageSection::query()->updateOrCreate(['type' => 'collections', 'title' => 'Edits'], ['sort' => 4, 'is_active' => true]);
        HomepageSection::query()->updateOrCreate(['type' => 'rates', 'title' => 'Rates today'], ['sort' => 5, 'is_active' => true]);
        HomepageSection::query()->updateOrCreate(['type' => 'kitty', 'title' => 'Kitty plans'], [
            'subtitle' => 'Pay a fixed installment. Any benefit is only what the plan itself states.',
            'sort' => 6,
            'is_active' => true,
        ]);
        HomepageSection::query()->updateOrCreate(['type' => 'story', 'title' => 'A Kathua jeweller'], [
            'body' => 'Shri Harbans Lal Saraf Jewellers is a Kathua house working in gold and silver. Pieces are finished for weddings, gifts, and daily wear. The figures on this website are the ones the store has entered, and they can be confirmed at the counter before you pay.',
            'sort' => 7,
            'is_active' => true,
        ]);
        HomepageSection::query()->updateOrCreate(['type' => 'contact', 'title' => 'Visit the store'], ['sort' => 8, 'is_active' => true]);

        $this->call(DemoDataSeeder::class);
    }
}
