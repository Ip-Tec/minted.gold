<?php

namespace App\Http\Controllers;

use App\Models\Review;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Shoppers' product reviews: one review per shopper per product.
 * Posting again updates the shopper's earlier review.
 */
class ReviewController extends Controller
{
    public function store(Request $request)
    {
        $validated = $request->validate([
            'product_id' => 'required|exists:products,id',
            'rating' => 'required|integer|min:1|max:5',
            'comment' => 'required|string|min:3|max:2000',
        ]);

        Review::updateOrCreate(
            ['user_id' => Auth::id(), 'product_id' => $validated['product_id']],
            ['rating' => $validated['rating'], 'comment' => $validated['comment'], 'isDeleted' => false]
        );

        return back()->with('success', 'Thanks for your review!');
    }

    public function destroy(Review $review)
    {
        abort_unless($review->user_id === Auth::id(), 403);

        $review->delete();

        return back()->with('success', 'Review removed.');
    }
}
