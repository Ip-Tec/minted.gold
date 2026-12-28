<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class OrderController extends Controller
{
    public function index()
    {
        $orders = Order::with(['user:id,name,email', 'items.product'])
            ->latest()
            ->get()
            ->map(function (Order $order) {
                // The admin page shows one product name per order; give it the first item.
                $order->setAttribute('product', $order->items->first()?->product);

                return $order;
            });

        return Inertia::render('Admin/Order', [
            'orders' => $orders,
        ]);
    }

    public function updateStatus(Request $request, Order $order)
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(Order::STATUSES)],
        ]);

        $order->status = $validated['status'];
        if ($validated['status'] === Order::STATUS_DELIVERED && ! $order->delivered_at) {
            $order->delivered_at = now();
        }
        $order->save();

        return back()->with('success', 'Order status updated.');
    }
}
