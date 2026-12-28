<?php

namespace App\Http\Controllers;


use Inertia\Inertia;
use App\Models\Wishlist;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class WishlistController extends Controller
{
    public function index()
    {
        // Fetch wishlist items with related products
        $wishlists = Wishlist::where('user_id', Auth::id())
            ->with('product')
            ->get();
            
        return back()->with([
            'wishlists' => $wishlists,
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'product_id' => 'required|exists:products,id',
        ]);

        // Adding something that's already on the list is not an error.
        Wishlist::firstOrCreate([
            'user_id' => Auth::id(),
            'product_id' => $request->product_id,
        ]);

        return back()->with(['success' => true, 'message' => 'Product added to wishlist.']);
    }

    public function destroy($id)
    {
        // The storefront sends the product id; accept the wishlist row id too.
        $wishlist = Wishlist::where('user_id', Auth::id())
            ->where(fn ($q) => $q->where('product_id', $id)->orWhere('id', $id))
            ->orderByRaw('CASE WHEN product_id = ? THEN 0 ELSE 1 END', [$id])
            ->firstOrFail();
        $wishlist->delete();

        return back()->with(['success' => true, 'message' => 'Product removed from wishlist.']);
    }
}
