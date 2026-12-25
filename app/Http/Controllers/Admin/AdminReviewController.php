<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Review;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;

class AdminReviewController extends Controller
{
    private const PAGE = 'Admin/ReviewPage';

    public function index()
    {
        return Inertia::render(self::PAGE, [
            'reviews' => $this->paginatedReviews(),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'user_id' => 'nullable|exists:users,id',
            'product_id' => 'required|exists:products,id',
            'rating' => 'required|integer|min:1|max:5',
            'comment' => 'required|string|max:2000',
        ]);

        $review = Review::create([
            ...$validated,
            'user_id' => $validated['user_id'] ?? Auth::id(),
        ]);

        return Inertia::render(self::PAGE, [
            'reviews' => $this->paginatedReviews(),
            'review' => $review->load('product:id,name', 'user:id,name'),
            'success' => 'Review added.',
        ]);
    }

    public function show(Review $review)
    {
        return response()->json($review->load('product:id,name', 'user:id,name'));
    }

    public function update(Request $request, Review $review)
    {
        $validated = $request->validate([
            'rating' => 'sometimes|integer|min:1|max:5',
            'comment' => 'sometimes|string|max:2000',
            'isDeleted' => 'sometimes|boolean',
        ]);

        $review->update($validated);

        return Inertia::render(self::PAGE, [
            'reviews' => $this->paginatedReviews(),
            'review' => $review->load('product:id,name', 'user:id,name'),
            'success' => 'Review updated.',
        ]);
    }

    public function destroy(Review $review)
    {
        $review->delete();

        return Inertia::render(self::PAGE, [
            'reviews' => $this->paginatedReviews(),
            'message' => 'Review deleted successfully.',
        ]);
    }

    private function paginatedReviews()
    {
        return Review::with('product:id,name', 'user:id,name')->latest()->paginate(50);
    }
}
