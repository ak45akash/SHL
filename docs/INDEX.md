# Codebase index

Shri Harbans Lal Saraf Jewellers is a Laravel 13 application: a public Blade storefront, a staff admin, and a Sanctum JSON API at `/api/v1`. Business figures live in the database (`site_settings`, `metal_rates`, `pricing_rules`, product overrides), not in code.

This index maps the repository as it stands on `main`. Setup, payments, queues, and hosting notes stay in `README.md`. The API surface is also listed in `docs/openapi.yaml`.

## Stack

| Layer | Choice |
| --- | --- |
| Runtime | PHP 8.3+, Laravel `^13.17`, Sanctum `^4.5` |
| Database | SQLite by default; MySQL/MariaDB for production |
| Storefront | Blade, Tailwind CSS 4, Alpine.js, GSAP, Swiper |
| Assets | Vite (`npm run build`) |
| Auth | Session cookies on the web; Sanctum bearer tokens on the API |
| Money | `bcmath` string decimals via `App\Support\Money` |

## Directory map

```
app/
  Console/Commands/RefreshKittyStatuses.php
  Http/Controllers/          storefront, cart, checkout, account, admin, API
  Http/Middleware/           permission, session capture, security headers
  Http/Resources/            public product and order JSON
  Models/                    43 Eloquent models
  Notifications/             order placed, order status, kitty reminder
  Providers/AppServiceProvider.php
  Services/                  pricing, rates, cart, checkout, coupons, kitty, wallet
  Support/                   Money, PriceQuote, Settings, Media, Customization
bootstrap/app.php            routing, middleware, API JSON errors
config/store.php             CAD/image/video allow-lists and size limits
config/filesystems.php       public disk → public/media; cad disk → storage/app/cad
database/migrations/         users, cache, jobs, store schema, Sanctum tokens
database/seeders/            roles, sample catalogue, demo orders
docs/openapi.yaml            short /api/v1 reference
public/brand/                logo and piece placeholders
resources/views/             store, account, admin, auth layouts
routes/web.php               storefront, account, admin
routes/api.php               /api/v1
routes/console.php           kitty status job and queue drain
tests/Feature/StoreTest.php  catalogue, pricing, checkout, CAD, API, kitty
```

## Surfaces

### Storefront (`routes/web.php`)

| Path | Handler | Notes |
| --- | --- | --- |
| `GET /` | `StorefrontController@home` | Homepage sections; `?preview` for `cms.manage` |
| `GET /jewellery` | `catalogue` | Filters: `q`, metal, purity, collection, gemstone, availability, price, weight, sort |
| `GET /jewellery/{category:slug}` | `category` | Active category, then catalogue |
| `GET /product/{product:slug}` | `product` | Live `PricingService::quote` |
| `GET /rates` | `rates` | Current rates; history if `rate_history_enabled` |
| `GET\|POST /calculator` | `calculator` / `calculate` | Same pricing service as the product page |
| `GET /kitty`, `GET /kitty/{plan:slug}` | `kitty` / `kittyShow` | Active plans |
| `POST /kitty/{plan:slug}/enroll` | `enroll` | Auth required |
| `GET /page/{page:slug}` | `page` | Published CMS pages |
| `GET\|POST /contact` | `contact` / `sendContact` | POST throttled `6,1` |
| `/cart`, `/wishlist` | `CartController`, `WishlistController` | Guest session or signed-in user |
| `/checkout` | `CheckoutController` | Auth required |
| `/account/*` | `AccountController` | Profile, addresses, orders, wallet, kitty, mail prefs |
| `/login`, `/register`, password reset | `Auth\SessionController` | Staff land on `/admin` |

### Admin (`/admin`, `permission:admin.access`)

| Area | Controller | Permission |
| --- | --- | --- |
| Dashboard | `ContentAdminController@dashboard` | `admin.access` |
| Products, media, CAD download | `ProductAdminController` | `products.view` / `products.manage`; CAD needs `cad.download` |
| Categories, collections | `ContentAdminController` | `products.manage` |
| Rates | `ContentAdminController` | `rates.manage` |
| Pricing rules | `ContentAdminController` | `pricing.manage` |
| Homepage, pages | `ContentAdminController` | `cms.manage` |
| Settings, staff users, reports, messages | `ContentAdminController` | `settings.manage`, `users.manage`, `reports.view`, `customers.view` |
| Orders, invoices, refunds | `OpsAdminController` | `orders.view` / `orders.manage` |
| Customers, coupons, kitty, wallet, inventory | `OpsAdminController` | matching `*.manage` / `customers.*` |

CAD files download only through `GET /admin/cad/{id}`. The handler rejects `..` in the stored path and writes an audit row.

### API (`routes/api.php`, prefix `/api/v1`)

Public: register, login, forgot/reset password, categories, collections, products, rates, rate history, calculator, kitty plans, pages, homepage, settings, payment webhook.

Sanctum: profile, wishlist, cart, coupon validate, checkout, orders, addresses, wallet, kitty memberships, notifications, payment status.

Admin API (`admin.access` plus a second permission): orders, products, store a rate, sales report.

`ProductResource` omits `staff_notes` and CAD paths. `docs/openapi.yaml` is a short list; `routes/api.php` is the full route table.

## Request path

1. `bootstrap/app.php` appends `SecurityHeaders` globally, `CaptureSessionId` on web, and throttles the API at `60,1`.
2. Web routes use the session guard. API routes use `auth:sanctum` where marked.
3. Controllers call services. Pricing, cart, checkout, coupons, kitty, and wallet do not live in the views.
4. `AppServiceProvider` merges the guest cart and wishlist on login, and shares nav categories plus cart/wishlist counts with `layouts.store`.

## Domain services

| Class | Role |
| --- | --- |
| `PricingService` | Quote a product or calculator input; refresh `products.cached_price` |
| `RateService` | Latest effective rate per metal and purity; record a new rate and refresh prices |
| `CouponService` | Validate a code, apply component-scoped discounts, pick the best automatic coupon |
| `CartService` | Current cart for user or `session_id`; merge on login |
| `WishlistService` | Same session/user pattern as the cart |
| `CheckoutService` | Preview, place, cancel, refund, status mail |
| `KittyService` | Enrol, mark installment paid, refresh overdue status, redeem |
| `WalletService` | Locked ledger credit and debit |
| `AuditLogger` | `admin_activity_logs` with IP |

Support classes: `Money` (decimal math and Indian grouping), `PriceQuote` (components, tax, snapshots), `Settings` (cached `site_settings`, 5 minutes), `Media` (public URLs), `Customization` (cart option schema).

## Pricing

Calculated products:

1. Metal value = weight × latest `metal_rates.rate_per_gram` for that metal and purity. Weight is `net_weight`, else `gross_weight`, plus any variant `weight_adjustment`.
2. Diamonds and gemstones add per-carat or fixed amounts from the product specs.
3. Making and wastage use the product override when set; otherwise `pricing_rules` scoped product → category → global.
4. Additional charges come from the product plus any matching `additional` rule.
5. GST is the active global `tax` rule (seeded at 3%). The label comes from `tax_label`.

Manual products (`price_mode = manual`) use `manual_price` plus a variant adjustment, then tax.

Catalogue sort and filter use `products.cached_price`. That column is refreshed when a product is saved, a rate is recorded, or a pricing rule is created.

Coupons discount only the listed components. Seeded `WELCOME10` is 10% off making charges for a new customer, capped at ₹2,000. Checkout tax is computed on subtotal minus total discount.

Every quote is marked as an estimate. Placed orders freeze `rate_snapshot` and line `breakdown`. A later rate change does not rewrite an existing order (`StoreTest::test_order_keeps_rate_snapshot_after_rate_change`).

## Checkout and payments

`CheckoutService::place`:

1. Reject an empty cart, inactive products, and `out_of_stock` lines.
2. Apply the cart coupon or the best automatic coupon.
3. If `kitty_checkout_enabled` and the customer has a completed `making_charge_waiver` membership, discount making charges and mark the membership redeemed.
4. Tax on merchandise after discount. Shipping is `shipping_flat_rate`, waived above `shipping_free_over`.
5. Optional wallet debit when wallet flags are on.
6. Decrement `products.quantity` when `track_inventory` is on. Variant quantity is unused.
7. Create order `SHL-######`, payment row, coupon redemption, and `OrderPlaced` mail.
8. `sandbox` marks the payment paid and the order confirmed. `pay_at_store` leaves payment pending.

Cancel restores stock and wallet. A paid sandbox order is marked refunded in the ledger; there is no gateway reversal.

`POST /api/v1/payments/webhook/{provider}` requires `X-Webhook-Secret` to match `payment_webhook_secret`. Duplicate `event_id` values are ignored. There is no live payment gateway in this repository.

## Kitty and wallet

Kitty enrolment creates one installment per period from the enrol date. Customer installment payment on the website is sandbox-only. Staff can mark installments paid and redeem a completed membership. `store_credit` and `bonus_percent` credit the wallet on redeem. Only `making_charge_waiver` applies automatically at checkout.

`kitty:refresh-status` runs daily at 01:10. It marks overdue installments and sends a reminder three days before due, once per installment (`reminded_at`).

Wallet balance is a ledger (`wallet_ledger_entries`) updated under `lockForUpdate`. Sources in code: `order`, `refund`, `kitty`, `adjustment`. Admin can credit or debit at `/admin/wallet`.

## Auth, roles, permissions

Web registration assigns the `customer` role. Inactive users cannot sign in or pass `hasPermission`. `super_admin` passes every permission check.

Seeded roles: `super_admin`, `owner`, `manager`, `accountant`, `inventory`, `orders`, `content`, `customer`.

Permissions: `admin.access`, `products.view`, `products.manage`, `pricing.manage`, `rates.manage`, `cad.view`, `cad.download`, `orders.view`, `orders.manage`, `customers.view`, `customers.manage`, `payments.manage`, `wallet.manage`, `kitty.manage`, `coupons.manage`, `cms.manage`, `reports.view`, `users.manage`, `settings.manage`, `inventory.manage`.

`cad.view` and `payments.manage` are seeded. Routes currently enforce `cad.download` for CAD files; there is no dedicated payments admin screen.

Demo sign-in accounts are listed in `README.md`. Change those passwords before the site is public.

## Data model

Schema: `database/migrations/2026_12_18_100000_create_store_schema.php`, plus Laravel users/cache/jobs and Sanctum tokens.

| Group | Tables |
| --- | --- |
| Access | `roles`, `permissions`, `permission_role`, `users`, `addresses` |
| Catalogue | `categories`, `collections`, `tags`, `collection_product`, `product_tag`, `metals`, `purity_options`, `metal_rates`, `products`, `product_variants`, `product_media`, `product_cad_files`, `diamond_specs`, `gemstone_specs` |
| Pricing | `pricing_rules`, `coupons`, `coupon_redemptions` |
| Commerce | `carts`, `cart_items`, `wishlists`, `wishlist_items`, `orders`, `order_items`, `order_status_histories`, `payments`, `payment_webhooks`, `refunds`, `stock_movements` |
| Kitty / wallet | `kitty_plans`, `kitty_memberships`, `kitty_installments`, `wallets`, `wallet_ledger_entries` |
| Content | `homepage_sections`, `homepage_slides`, `cms_pages`, `site_settings`, `contact_messages` |
| Ops | `admin_activity_logs`, `notification_preferences`, `notifications` |

Indexes already on the store schema include product `(is_active, is_featured)` and `cached_price`, metal rates `(metal_id, purity_option_id, effective_at)`, pricing rules `(scope, scope_id, component, is_active)`, order status fields, and wallet ledger `(wallet_id, created_at)`.

## Media and CAD

| Asset | Disk | Access |
| --- | --- | --- |
| Product images and video | `public` → `public/media` | Direct URL via `Media::url` |
| Brand placeholders | `public/brand` | `asset('brand/...')` |
| CAD | `cad` → `storage/app/cad` | Admin download only |

Upload limits live in `config/store.php`. Settings cannot add executable CAD types.

## Seeded catalogue

Eight made-to-order pieces: kundan necklace, gold bangle pair, diamond ring, temple pendant, gold earrings, polki jhumkas, silver anklets, ruby ring. Categories: Gold, Silver, Diamond, Gemstone, plus Gold → Rings. Collections: Bridal edit, Everyday gold.

Sample rates (replace from Admin → Rates): gold 24K ₹9,800/g, 22K ₹8,980/g, 18K ₹7,350/g; silver 999 ₹115/g, 925 ₹106/g.

Kitty plans: Monthly gold kitty (12 × ₹2,000, no extra benefit) and Making-charge plan (11 × ₹5,000, 100% making waiver after completion).

CMS pages: about, privacy, terms, refunds, shipping. Homepage sections: hero, categories, products, collections, rates, kitty, story, contact.

## Settings keys

Seeded in `DatabaseSeeder`: `business_name`, `tagline`, `phone`, `email`, `address`, `hours`, `currency_code`, `currency_symbol`, `tax_label`, `shipping_flat_rate`, `shipping_free_over`, `wallet_enabled`, `wallet_checkout_enabled`, `payment_sandbox_enabled`, `payment_store_enabled`, `rate_history_enabled`, `kitty_checkout_enabled`, `low_stock_threshold`, `diamond_default_per_carat`, `seo_title`, `seo_description`. Admin settings can also store `payment_webhook_secret`.

## Tests

`php artisan test` runs `tests/Feature/StoreTest.php` plus the Laravel example tests. Store coverage includes homepage render, decimal price breakdown, making-only coupon, frozen rate snapshot, private CAD, API login and wallet ledger, guest cart merge, checkout options and shipping, and kitty installment creation.

## Known gaps

These are observations from the current code, not a change list.

- Catalogue search is SQL `LIKE` on name, SKU, and summary. There is no full-text index.
- There is no `sitemap.xml` route. `public/robots.txt` allows all crawlers.
- Payments are sandbox or pay-at-store. SMS and WhatsApp are not wired. Mail uses the log driver until SMTP is set.
- `reserved_quantity` is never incremented. Variant stock is unused at checkout.
- API cart requires auth. API checkout does not accept `kitty_membership_id` or `customer_note`.
- Kitty reminder mail does not read `notification_preferences`.
- Coupon admin update only toggles `is_active`.
- Contact `read_at` is unused in admin.
- `QUEUE_CONNECTION` in `.env.example` is `database`; `README.md` recommends `sync` on shared hosting.
