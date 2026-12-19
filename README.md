# Shri Harbans Lal Saraf Jewellers

Laravel storefront, admin, and `/api/v1` for Shri Harbans Lal Saraf Jewellers, Kathua. The public site is Blade, Tailwind CSS, Alpine.js, GSAP, and Swiper. Business figures (rates, tax, making, wastage, shipping, kitty benefits, payment switches) live in the database, not in code.

A map of routes, services, models, pricing, and seed data is in [`docs/INDEX.md`](docs/INDEX.md).

## Local setup

Requirements: PHP 8.3+, Composer, Node.js (build machine only), and SQLite or MySQL.

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
npm install
npm run build
php artisan serve
```

Production should use MySQL or MariaDB. In `.env`:

```
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=shl_jewellers
DB_USERNAME=
DB_PASSWORD=
```

SQLite is the zero-config default so the app runs without a database server. Switch the connection before go-live.

### Sign-in

- Owner: `owner@shlhjewellers.test` / `password`
- Manager: `manager@shlhjewellers.test` / `password`
- Accounts: `accounts@shlhjewellers.test` / `password`
- Customer: `customer@example.com` / `password`
- Demo customers: `anaya@example.com`, `rohan@example.com`, `kavya@example.com`, `imran@example.com` / `password`

The seeder also loads sample orders, kitty enrollments, wallet ledger rows, messages, and earlier rates. Those figures are demo data, not live sales or market rates.

Change both before the site is public. Phone, hours, and the contact email in settings are placeholders.

## What is seeded

Sample rates, eight pieces, two kitty plans, a making-charge coupon `WELCOME10`, and CMS pages. Rates are labelled as sample opening rates. Kitty plans state only the benefit that is actually configured. The monthly gold plan has no bonus.

## Media and CAD

Customer images and videos are stored on the `public` disk, which points at `public/media`, so the site does not need a storage symlink. CAD files use the private `cad` disk at `storage/app/cad`. Downloads go through `/admin/cad/{id}` and are written to the audit log. The public API does not return CAD paths or staff notes.

Allowed CAD extensions are listed in `config/store.php`. Settings cannot add executable types.

## Payments, queues, cron

Checkout supports a sandbox provider (marks the order paid, stores no card data) and pay-at-store. Connect a real gateway later behind `App\Services\CheckoutService` and set `payment_webhook_secret` before accepting webhooks. `POST /api/v1/payments/webhook/{provider}` checks that secret and ignores duplicate `event_id`s.

`QUEUE_CONNECTION=sync` sends mail immediately and is the right default on shared hosting. To use the database queue, set `QUEUE_CONNECTION=database` and run cron every minute:

```
* * * * * php /path/to/artisan schedule:run
```

The scheduler marks overdue kitty installments, sends reminders, and drains the queue with `queue:work --stop-when-empty` when the queue is not `sync`. Mail uses the `log` driver until SMTP credentials are added. SMS and WhatsApp are not wired; do not promise them until a provider is chosen.

## API

`/api/v1` uses Laravel Sanctum bearer tokens. A short reference is in `docs/openapi.yaml`. Send `Authorization: Bearer {token}` and `Accept: application/json`.

## Tests

```bash
php artisan test
```

## Shared hosting

Build assets locally (`npm run build`) and upload the app with `public/build`. Point the document root at `public`. If the host cannot do that, keep `.env`, `storage`, and `storage/app/cad` outside the web root. Do not put the project root on the web.

Back up the database and `storage/app/cad` on the host’s schedule. This app does not claim PCI compliance.
