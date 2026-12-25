<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Product;
use App\Models\Review;
use App\Models\User;
use Illuminate\Support\Collection;
use Inertia\Inertia;

class Dashboard extends Controller
{
    public function index()
    {
        $since = now()->startOfMonth()->subMonths(11);

        return Inertia::render('Admin/DashboardPage', [
            'totalUsers' => User::count(),
            'totalProducts' => Product::count(),
            'totalOrders' => Order::count(),
            'totalRevenue' => (float) Order::whereNotNull('paid_at')->sum('total_amount'),
            // Counts per month number (1-12) for the last 12 months.
            'productData' => $this->countByMonth(Product::where('created_at', '>=', $since)->pluck('created_at')),
            'orderData' => $this->countByMonth(Order::where('created_at', '>=', $since)->pluck('created_at')),
            'reviewData' => [
                'positive' => Review::where('rating', '>=', 4)->count(),
                'negative' => Review::where('rating', '<=', 2)->count(),
                'neutral' => Review::where('rating', 3)->count(),
            ],
        ]);
    }

    /**
     * Group dates by month in PHP so this works on MySQL and SQLite alike.
     */
    private function countByMonth(Collection $dates): array
    {
        return $dates
            ->filter()
            ->groupBy(fn ($date) => (int) $date->format('n'))
            ->map->count()
            ->sortKeys()
            ->all();
    }
}
