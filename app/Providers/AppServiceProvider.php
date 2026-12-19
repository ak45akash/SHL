<?php

namespace App\Providers;

use App\Models\Category;
use App\Services\CartService;
use App\Services\WishlistService;
use Illuminate\Auth\Events\Login;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Event::listen(Login::class, function (Login $event) {
            $sessionId = request()->attributes->get('pre_auth_session');
            app(CartService::class)->mergeSession($event->user, is_string($sessionId) ? $sessionId : null);
            app(WishlistService::class)->mergeSession($event->user, is_string($sessionId) ? $sessionId : null);
        });

        View::composer('layouts.store', function ($view) {
            $categories = [];
            try {
                $categories = Category::query()
                    ->whereNull('parent_id')
                    ->where('is_active', true)
                    ->orderBy('sort')
                    ->get();
            } catch (\Throwable) {
                $categories = collect();
            }

            $view->with([
                'navCategories' => $categories,
                'cartCount' => app(CartService::class)->count(),
                'wishlistCount' => app(WishlistService::class)->count(),
            ]);
        });
    }
}
