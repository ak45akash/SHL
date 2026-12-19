<?php

use App\Http\Controllers\Api\V1\ApiController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::post('auth/register', [ApiController::class, 'register']);
    Route::post('auth/login', [ApiController::class, 'login']);
    Route::post('auth/forgot-password', [ApiController::class, 'forgot']);
    Route::post('auth/reset-password', [ApiController::class, 'reset']);

    Route::get('categories', [ApiController::class, 'categories']);
    Route::get('collections', [ApiController::class, 'collections']);
    Route::get('products', [ApiController::class, 'products']);
    Route::get('products/{product:slug}', [ApiController::class, 'product']);
    Route::get('rates', [ApiController::class, 'rates']);
    Route::get('rates/history', [ApiController::class, 'rateHistory']);
    Route::post('calculator', [ApiController::class, 'calculator']);
    Route::get('kitty/plans', [ApiController::class, 'plans']);
    Route::get('pages', [ApiController::class, 'pages']);
    Route::get('pages/{page:slug}', [ApiController::class, 'page']);
    Route::get('homepage', [ApiController::class, 'homepage']);
    Route::get('settings', [ApiController::class, 'settings']);
    Route::post('payments/webhook/{provider}', [ApiController::class, 'webhook']);

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('auth/logout', [ApiController::class, 'logout']);
        Route::get('auth/user', [ApiController::class, 'user']);
        Route::put('auth/user', [ApiController::class, 'updateUser']);
        Route::get('wishlist', [ApiController::class, 'wishlist']);
        Route::post('wishlist/{product}', [ApiController::class, 'toggleWishlist']);
        Route::get('cart', [ApiController::class, 'cart']);
        Route::post('cart', [ApiController::class, 'addCart']);
        Route::patch('cart/{item}', [ApiController::class, 'updateCart']);
        Route::delete('cart/{item}', [ApiController::class, 'removeCart']);
        Route::post('coupons/validate', [ApiController::class, 'validateCoupon']);
        Route::post('checkout', [ApiController::class, 'checkout']);
        Route::get('orders', [ApiController::class, 'orders']);
        Route::get('orders/{order}', [ApiController::class, 'order']);
        Route::get('addresses', [ApiController::class, 'addresses']);
        Route::post('addresses', [ApiController::class, 'storeAddress']);
        Route::get('wallet', [ApiController::class, 'wallet']);
        Route::get('kitty/memberships', [ApiController::class, 'memberships']);
        Route::post('kitty/plans/{plan}/enroll', [ApiController::class, 'enroll']);
        Route::get('notifications', [ApiController::class, 'notifications']);
        Route::put('notifications/preferences', [ApiController::class, 'updatePreferences']);
        Route::get('payments/{payment}', [ApiController::class, 'payment']);

        Route::middleware('permission:admin.access')->prefix('admin')->group(function () {
            Route::get('orders', [ApiController::class, 'adminOrders'])->middleware('permission:orders.view');
            Route::get('products', [ApiController::class, 'adminProducts'])->middleware('permission:products.view');
            Route::post('rates', [ApiController::class, 'adminStoreRate'])->middleware('permission:rates.manage');
            Route::get('reports/sales', [ApiController::class, 'adminSales'])->middleware('permission:reports.view');
        });
    });
});
