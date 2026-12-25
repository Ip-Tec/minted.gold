<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\Request;
use Inertia\Inertia;

class SearchController extends Controller
{
    public function search(Request $request)
    {
        $validated = $request->validate([
            'query' => 'nullable|string|max:100',
        ]);

        $query = trim($validated['query'] ?? '');

        $products = Product::query()
            ->when(mb_strlen($query) >= 2, function ($q) use ($query) {
                // Escape LIKE wildcards so a search for "%" doesn't match everything.
                $like = '%' . addcslashes($query, '%_\\') . '%';
                $q->where(fn ($w) => $w->where('name', 'like', $like)->orWhere('description', 'like', $like));
            }, fn ($q) => $q->whereRaw('1 = 0'))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('Search', [
            'products' => $products,
            'query' => $query,
        ]);
    }
}
