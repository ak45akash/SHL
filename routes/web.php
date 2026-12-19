<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\Admin\ContentAdminController;
use App\Http\Controllers\Admin\OpsAdminController;
use App\Http\Controllers\Admin\ProductAdminController;
use App\Http\Controllers\Auth\SessionController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\StorefrontController;
use App\Http\Controllers\WishlistController;
use Illuminate\Support\Facades\Route;

Route::get('/', [StorefrontController::class, 'home'])->name('home');
Route::get('/jewellery', [StorefrontController::class, 'catalogue'])->name('catalogue');
Route::get('/jewellery/{category:slug}', [StorefrontController::class, 'category'])->name('category');
Route::get('/product/{product:slug}', [StorefrontController::class, 'product'])->name('product');
Route::get('/rates', [StorefrontController::class, 'rates'])->name('rates');
Route::get('/calculator', [StorefrontController::class, 'calculator'])->name('calculator');
Route::post('/calculator', [StorefrontController::class, 'calculate'])->name('calculator.quote');
Route::get('/kitty', [StorefrontController::class, 'kitty'])->name('kitty');
Route::get('/kitty/{plan:slug}', [StorefrontController::class, 'kittyShow'])->name('kitty.show');
Route::get('/contact', [StorefrontController::class, 'contact'])->name('contact');
Route::post('/contact', [StorefrontController::class, 'sendContact'])->middleware('throttle:6,1')->name('contact.send');
Route::get('/page/{page:slug}', [StorefrontController::class, 'page'])->name('page');

Route::get('/cart', [CartController::class, 'index'])->name('cart');
Route::post('/cart', [CartController::class, 'store'])->name('cart.store');
Route::patch('/cart/{item}', [CartController::class, 'update'])->name('cart.update');
Route::delete('/cart/{item}', [CartController::class, 'destroy'])->name('cart.destroy');
Route::post('/cart/coupon', [CartController::class, 'coupon'])->name('cart.coupon');
Route::delete('/cart/coupon', [CartController::class, 'removeCoupon'])->name('cart.coupon.remove');
Route::get('/wishlist', [WishlistController::class, 'index'])->name('wishlist');
Route::post('/wishlist/{product}', [WishlistController::class, 'toggle'])->name('wishlist.toggle');

Route::middleware('guest')->group(function () {
    Route::get('/login', [SessionController::class, 'create'])->name('login');
    Route::post('/login', [SessionController::class, 'store'])->middleware('throttle:10,1');
    Route::get('/register', [SessionController::class, 'registerForm'])->name('register');
    Route::post('/register', [SessionController::class, 'register']);
    Route::get('/forgot-password', [SessionController::class, 'forgotForm'])->name('password.request');
    Route::post('/forgot-password', [SessionController::class, 'forgot'])->name('password.email');
    Route::get('/reset-password/{token}', [SessionController::class, 'resetForm'])->name('password.reset');
    Route::post('/reset-password', [SessionController::class, 'reset'])->name('password.update');
});

Route::post('/logout', [SessionController::class, 'destroy'])->middleware('auth')->name('logout');

Route::middleware('auth')->group(function () {
    Route::post('/kitty/{plan:slug}/enroll', [StorefrontController::class, 'enroll'])->name('kitty.enroll');
    Route::get('/checkout', [CheckoutController::class, 'create'])->name('checkout');
    Route::post('/checkout', [CheckoutController::class, 'store'])->name('checkout.store');
    Route::get('/checkout/complete/{order}', [CheckoutController::class, 'done'])->name('checkout.done');
    Route::get('/account', [AccountController::class, 'index'])->name('account');
    Route::get('/account/profile', [AccountController::class, 'profile'])->name('account.profile');
    Route::put('/account/profile', [AccountController::class, 'updateProfile'])->name('account.profile.update');
    Route::get('/account/addresses', [AccountController::class, 'addresses'])->name('account.addresses');
    Route::post('/account/addresses', [AccountController::class, 'storeAddress'])->name('account.addresses.store');
    Route::delete('/account/addresses/{address}', [AccountController::class, 'destroyAddress'])->name('account.addresses.destroy');
    Route::get('/account/orders', [AccountController::class, 'orders'])->name('account.orders');
    Route::get('/account/orders/{order}', [AccountController::class, 'order'])->name('account.order');
    Route::post('/account/orders/{order}/cancel', [AccountController::class, 'cancel'])->name('account.order.cancel');
    Route::get('/account/wallet', [AccountController::class, 'wallet'])->name('account.wallet');
    Route::get('/account/kitty', [AccountController::class, 'kitty'])->name('account.kitty');
    Route::post('/account/kitty/installments/{installment}/pay', [AccountController::class, 'payInstallment'])->name('account.kitty.pay');
    Route::put('/account/preferences', [AccountController::class, 'preferences'])->name('account.preferences');
});

Route::prefix('admin')->middleware(['auth', 'permission:admin.access'])->name('admin.')->group(function () {
    Route::get('/', [ContentAdminController::class, 'dashboard'])->name('dashboard');
    Route::middleware('permission:products.view')->group(function () {
        Route::get('/products', [ProductAdminController::class, 'index'])->name('products.index');
    });
    Route::middleware('permission:products.manage')->group(function () {
        Route::get('/products/create', [ProductAdminController::class, 'create'])->name('products.create');
        Route::post('/products', [ProductAdminController::class, 'store'])->name('products.store');
        Route::get('/products/{product}/edit', [ProductAdminController::class, 'edit'])->name('products.edit');
        Route::put('/products/{product}', [ProductAdminController::class, 'update'])->name('products.update');
        Route::delete('/products/{product}', [ProductAdminController::class, 'destroy'])->name('products.destroy');
        Route::delete('/media/{media}', [ProductAdminController::class, 'destroyMedia'])->name('media.destroy');
        Route::post('/media/{media}/cover', [ProductAdminController::class, 'cover'])->name('media.cover');
        Route::post('/media/{media}/move', [ProductAdminController::class, 'moveMedia'])->name('media.move');
    });
    Route::get('/cad/{cad}', [ProductAdminController::class, 'downloadCad'])->middleware('permission:cad.download')->name('cad.download');
    Route::match(['get', 'post'], '/categories', [ContentAdminController::class, 'categories'])->middleware('permission:products.manage')->name('categories');
    Route::match(['get', 'post'], '/collections', [ContentAdminController::class, 'collections'])->middleware('permission:products.manage')->name('collections');
    Route::get('/rates', [ContentAdminController::class, 'rates'])->middleware('permission:rates.manage')->name('rates');
    Route::post('/rates', [ContentAdminController::class, 'storeRate'])->middleware('permission:rates.manage')->name('rates.store');
    Route::get('/pricing', [ContentAdminController::class, 'pricing'])->middleware('permission:pricing.manage')->name('pricing');
    Route::post('/pricing', [ContentAdminController::class, 'storePricing'])->middleware('permission:pricing.manage')->name('pricing.store');
    Route::get('/orders', [OpsAdminController::class, 'orders'])->middleware('permission:orders.view')->name('orders.index');
    Route::get('/orders/{order}', [OpsAdminController::class, 'order'])->middleware('permission:orders.view')->name('orders.show');
    Route::put('/orders/{order}', [OpsAdminController::class, 'updateOrder'])->middleware('permission:orders.manage')->name('orders.update');
    Route::post('/orders/{order}/refund', [OpsAdminController::class, 'refund'])->middleware('permission:orders.manage')->name('orders.refund');
    Route::get('/orders/{order}/invoice', [OpsAdminController::class, 'invoice'])->middleware('permission:orders.view')->name('orders.invoice');
    Route::get('/customers', [OpsAdminController::class, 'customers'])->middleware('permission:customers.view')->name('customers.index');
    Route::get('/customers/{customer}', [OpsAdminController::class, 'customer'])->middleware('permission:customers.view')->name('customers.show');
    Route::put('/customers/{customer}', [OpsAdminController::class, 'updateCustomer'])->middleware('permission:customers.manage')->name('customers.update');
    Route::get('/coupons', [OpsAdminController::class, 'coupons'])->middleware('permission:coupons.manage')->name('coupons');
    Route::post('/coupons', [OpsAdminController::class, 'storeCoupon'])->middleware('permission:coupons.manage')->name('coupons.store');
    Route::put('/coupons/{coupon}', [OpsAdminController::class, 'updateCoupon'])->middleware('permission:coupons.manage')->name('coupons.update');
    Route::get('/kitty', [OpsAdminController::class, 'kittyPlans'])->middleware('permission:kitty.manage')->name('kitty');
    Route::post('/kitty', [OpsAdminController::class, 'storePlan'])->middleware('permission:kitty.manage')->name('kitty.store');
    Route::get('/kitty/memberships', [OpsAdminController::class, 'memberships'])->middleware('permission:kitty.manage')->name('kitty.memberships');
    Route::post('/kitty/installments/{installment}/pay', [OpsAdminController::class, 'payInstallment'])->middleware('permission:kitty.manage')->name('kitty.pay');
    Route::post('/kitty/memberships/{membership}/redeem', [OpsAdminController::class, 'redeem'])->middleware('permission:kitty.manage')->name('kitty.redeem');
    Route::match(['get', 'post'], '/wallet', [OpsAdminController::class, 'wallet'])->middleware('permission:wallet.manage')->name('wallet');
    Route::get('/inventory', [OpsAdminController::class, 'inventory'])->middleware('permission:inventory.manage')->name('inventory');
    Route::post('/inventory/{product}', [OpsAdminController::class, 'adjustStock'])->middleware('permission:inventory.manage')->name('inventory.adjust');
    Route::get('/homepage', [ContentAdminController::class, 'homepage'])->middleware('permission:cms.manage')->name('homepage');
    Route::post('/homepage', [ContentAdminController::class, 'storeSection'])->middleware('permission:cms.manage')->name('homepage.store');
    Route::put('/homepage/{section}', [ContentAdminController::class, 'moveSection'])->middleware('permission:cms.manage')->name('homepage.update');
    Route::post('/homepage/{section}/slides', [ContentAdminController::class, 'storeSlide'])->middleware('permission:cms.manage')->name('slides.store');
    Route::delete('/homepage/{section}', [ContentAdminController::class, 'destroySection'])->middleware('permission:cms.manage')->name('homepage.destroy');
    Route::delete('/slides/{slide}', [ContentAdminController::class, 'destroySlide'])->middleware('permission:cms.manage')->name('slides.destroy');
    Route::get('/pages', [ContentAdminController::class, 'pages'])->middleware('permission:cms.manage')->name('pages');
    Route::put('/pages/{page}', [ContentAdminController::class, 'updatePage'])->middleware('permission:cms.manage')->name('pages.update');
    Route::get('/settings', [ContentAdminController::class, 'settings'])->middleware('permission:settings.manage')->name('settings');
    Route::put('/settings', [ContentAdminController::class, 'updateSettings'])->middleware('permission:settings.manage')->name('settings.update');
    Route::get('/users', [ContentAdminController::class, 'users'])->middleware('permission:users.manage')->name('users');
    Route::post('/users', [ContentAdminController::class, 'storeUser'])->middleware('permission:users.manage')->name('users.store');
    Route::get('/reports', [ContentAdminController::class, 'reports'])->middleware('permission:reports.view')->name('reports');
    Route::get('/messages', [ContentAdminController::class, 'messages'])->middleware('permission:customers.view')->name('messages');
});
