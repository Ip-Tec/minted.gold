<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Shoppers' own orders. Orders are created by the checkout (PaymentController)
 * and their status is changed by admins; shoppers can only cancel an order
 * that hasn't been paid yet.
 */
class OrderController extends Controller
{
    public function index(Request $request)
    {
        if ($request->wantsJson()) {
            return Order::with('items.product')->where('user_id', Auth::id())->latest()->get();
        }

        return redirect('/dashboard?q=orders');
    }

    public function show(Request $request, int $id)
    {
        $order = Order::with('items.product')->where('user_id', Auth::id())->findOrFail($id);

        if ($request->wantsJson()) {
            return $order;
        }

        return redirect('/dashboard?q=orders')->with('order', $order);
    }

    public function cancel(int $id)
    {
        $order = Order::where('user_id', Auth::id())->findOrFail($id);

        if ($order->isPaid()) {
            return back()->withErrors(['order' => 'This order has been paid. Please contact us to cancel it.']);
        }

        $order->update(['status' => Order::STATUS_CANCELED]);

        return back()->with('success', 'Order cancelled.');
    }
}
