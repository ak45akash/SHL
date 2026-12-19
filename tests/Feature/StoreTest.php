<?php

namespace Tests\Feature;

use App\Models\MetalRate;
use App\Models\Product;
use App\Models\ProductCadFile;
use App\Models\User;
use App\Services\PricingService;
use App\Support\Money;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class StoreTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_homepage_and_catalogue_render(): void
    {
        $this->get('/')->assertOk()->assertSee('Shri Harbans Lal');
        $this->get('/jewellery')->assertOk()->assertSee('Diamond ring');
        $this->get('/rates')->assertOk()->assertSee('22K');
        $this->get('/calculator')->assertOk();
        $this->get('/kitty')->assertOk()->assertSee('No extra benefit');
    }

    public function test_price_uses_decimal_breakdown(): void
    {
        $product = Product::query()->where('sku', 'SHL-RG-03')->firstOrFail();
        $quote = app(PricingService::class)->quote($product);

        $this->assertSame('26460.00', $quote->component('metal'));
        $this->assertSame('15750.00', $quote->component('diamond'));
        $this->assertSame('2116.80', $quote->component('making'));
        $this->assertSame('1329.80', $quote->tax);
        $this->assertSame('45656.60', $quote->total);
    }

    public function test_coupon_discounts_making_charges_only(): void
    {
        $customer = User::query()->where('email', 'customer@example.com')->firstOrFail();
        $product = Product::query()->where('sku', 'SHL-RG-03')->firstOrFail();

        $this->actingAs($customer)
            ->post('/cart', ['product_id' => $product->id, 'options' => ['size' => '16']])
            ->assertRedirect();

        $this->actingAs($customer)
            ->post('/cart/coupon', ['code' => 'WELCOME10'])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->actingAs($customer)->get('/cart')->assertOk()->assertSee('211.68');
    }

    public function test_order_keeps_rate_snapshot_after_rate_change(): void
    {
        $customer = User::query()->where('email', 'customer@example.com')->firstOrFail();
        $product = Product::query()->where('sku', 'SHL-BG-02')->firstOrFail();

        $this->actingAs($customer)->post('/cart', ['product_id' => $product->id]);
        $response = $this->actingAs($customer)->post('/checkout', [
            'name' => 'Sample customer',
            'phone' => '9000000000',
            'line1' => 'Kathua',
            'city' => 'Kathua',
            'state' => 'Jammu & Kashmir',
            'postal_code' => '184101',
            'payment_method' => 'sandbox',
        ]);
        $response->assertRedirect();
        $order = $customer->orders()->first();
        $this->assertNotNull($order);
        $locked = $order->total;
        $this->assertNotEmpty($order->rate_snapshot['rates']);

        $rate = MetalRate::query()->where('purity_option_id', $product->purity_option_id)->first();
        $rate->update(['rate_per_gram' => '1000.00']);
        app(PricingService::class)->refreshCachedPrice($product->fresh());

        $this->assertSame((string) $locked, (string) $order->fresh()->total);
        $this->assertNotSame('1000.00', $order->fresh()->rate_snapshot['rates'][0]['rate_per_gram']);
    }

    public function test_cad_file_is_private(): void
    {
        Storage::fake('cad');
        $product = Product::query()->first();
        $path = 'products/'.$product->id.'/secret.stl';
        Storage::disk('cad')->put($path, 'solid secret');
        $cad = ProductCadFile::query()->create([
            'product_id' => $product->id,
            'disk' => 'cad',
            'path' => $path,
            'original_name' => 'secret.stl',
            'extension' => 'stl',
            'size' => 12,
        ]);

        $customer = User::query()->where('email', 'customer@example.com')->first();
        $this->actingAs($customer)->get('/admin/cad/'.$cad->id)->assertForbidden();
        $this->get('/api/v1/products/'.$product->slug)->assertOk()->assertDontSee('secret.stl')->assertDontSee('staff_notes');

        $owner = User::query()->where('email', 'owner@shlhjewellers.test')->first();
        $this->actingAs($owner)->get('/admin/cad/'.$cad->id)->assertOk();
    }

    public function test_api_login_and_wallet_ledger(): void
    {
        $login = $this->postJson('/api/v1/auth/login', [
            'email' => 'customer@example.com',
            'password' => 'password',
        ])->assertOk();

        $token = $login->json('token');
        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/v1/products')
            ->assertOk()
            ->assertJsonMissing(['staff_notes' => 'Internal finish note for the workshop. Not for the website or the public API.']);

        $owner = User::query()->where('email', 'owner@shlhjewellers.test')->first();
        $customer = User::query()->where('email', 'customer@example.com')->first();
        $this->actingAs($owner)->post('/admin/wallet', [
            'user_id' => $customer->id,
            'direction' => 'credit',
            'amount' => '500',
            'description' => 'Opening credit',
        ])->assertRedirect();

        $this->assertSame('500.00', Money::normalize($customer->wallet()->first()->balance));
        $this->assertSame(1, $customer->wallet()->first()->entries()->count());
    }

    public function test_guest_cart_merges_into_the_customer_cart(): void
    {
        $product = Product::query()->where('sku', 'SHL-BG-02')->firstOrFail();
        $sessionId = 'guest-session-for-merge';
        $cart = \App\Models\Cart::query()->create(['session_id' => $sessionId]);
        $cart->items()->create(['product_id' => $product->id, 'quantity' => 1]);

        $customer = User::query()->where('email', 'customer@example.com')->firstOrFail();
        app(\App\Services\CartService::class)->mergeSession($customer, $sessionId);

        $this->actingAs($customer)->get('/cart')->assertOk()->assertSee('Gold bangle pair');
    }

    public function test_checkout_lists_shipping_and_keeps_options(): void
    {
        $customer = User::query()->where('email', 'customer@example.com')->firstOrFail();
        $product = Product::query()->where('sku', 'SHL-RG-03')->firstOrFail();

        $this->actingAs($customer)
            ->post('/cart', ['product_id' => $product->id])
            ->assertSessionHasErrors('options.size');

        $this->actingAs($customer)->post('/cart', [
            'product_id' => $product->id,
            'quantity' => 1,
            'options' => ['size' => '14', 'engraving' => 'Asha'],
        ])->assertRedirect();

        $this->actingAs($customer)->get('/checkout')->assertOk()->assertSee('Shipping');

        $this->actingAs($customer)->post('/checkout', [
            'name' => 'Sample customer',
            'line1' => 'Kathua',
            'city' => 'Kathua',
            'state' => 'Jammu & Kashmir',
            'postal_code' => '184101',
            'payment_method' => 'pay_at_store',
        ])->assertRedirect();

        $this->assertSame('14', $customer->orders()->latest('id')->first()->items()->first()->options['size']);
    }

    public function test_kitty_enrollment_creates_installments(): void
    {
        $customer = User::query()->where('email', 'customer@example.com')->first();
        $this->actingAs($customer)->post('/kitty/monthly-gold/enroll')->assertRedirect();
        $membership = $customer->kittyMemberships()->first();
        $this->assertNotNull($membership);
        $this->assertCount(12, $membership->installments);
    }
}
