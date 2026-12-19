<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Services\WishlistService;

class WishlistController extends Controller
{
    public function index(WishlistService $wishlists)
    {
        $wishlist = $wishlists->current()->load('items.product.media');

        return view('store.wishlist', ['wishlist' => $wishlist]);
    }

    public function toggle(Product $product, WishlistService $wishlists)
    {
        $added = $wishlists->toggle($product);

        return back()->with('status', $added ? 'Saved to your wishlist.' : 'Removed from your wishlist.');
    }
}
