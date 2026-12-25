<?php

namespace App\Http\Controllers;

use Inertia\Inertia;
use App\Models\Cart;
use App\Models\Product;
use Illuminate\Support\Str;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Http\Resources\CartResource;

class ProductController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $products = Product::all();
        return Inertia::render('Products/Index', [
            'products' => $products,
        ]);
    }

    // Admin product management lives in App\Http\Controllers\Admin\ProductController.

    /**
     * Display the specified resource.
     */
    public function show(string $slug)
    {
        // Fetch the product based on the slug
        $product = Product::where('slug', $slug)->firstOrFail();

        // Fetch related products based on the same category, excluding the current product
        $relatedProducts = Product::where('category_id', $product->category_id)
            ->where('id', '!=', $product->id)
            ->limit(4)
            ->get();

        // Fetch wishlist items if the user is authenticated, otherwise, return an empty array
        $wishlist = Auth::check()
            ? Auth::user()->wishlist->pluck('product_id')->toArray()
            : [];

        // Fetch cart items if the user is authenticated, otherwise, return an empty array
        $cartItems = Auth::check()
            ? CartResource::collection(Cart::where('user_id', Auth::id())->get())
            : [];

        $reviews = $product->reviews()
            ->where('isDeleted', false)
            ->with('user:id,name')
            ->latest()
            ->limit(50)
            ->get(['id', 'user_id', 'product_id', 'rating', 'comment', 'created_at']);

        return Inertia::render('ViewPage', [
            'product' => $product,
            'reviews' => $reviews,
            'relatedProducts' => $relatedProducts,
            'wishlist' => $wishlist,
            'CartItems' => $cartItems,
        ]);
    }
}
