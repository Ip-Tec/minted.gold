<?php

namespace App\Http\Controllers;

use App\Mail\OrderConfirmation;
use App\Models\Cart;
use App\Models\Order;
use App\Models\Product;
use App\Services\Paystack;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Inertia\Inertia;

/**
 * Checkout with Paystack:
 *  1. POST /checkout builds a Pending order from the cart (prices from the
 *     database, never from the browser) and sends the shopper to Paystack.
 *  2. Paystack sends them back to /payment/callback, where we verify the
 *     payment with Paystack before marking the order paid.
 *  3. Paystack also calls /payment/webhook, which does the same check, so an
 *     order is still marked paid if the shopper closes the tab.
 */
class PaymentController extends Controller
{
    public function __construct(private Paystack $paystack)
    {
    }

    public function start(Request $request)
    {
        $user = $request->user();

        $shipping = $request->validate([
            'shipping_address' => 'nullable|string|max:191',
            'shipping_city' => 'nullable|string|max:100',
            'shipping_state' => 'nullable|string|max:100',
            'shipping_country' => 'nullable|string|max:100',
            'shipping_phone' => 'nullable|string|max:30',
        ]);

        // Fall back to the address saved on the account. Delivery is within Nigeria.
        $shipping = [
            'shipping_address' => $shipping['shipping_address'] ?? $user->address,
            'shipping_city' => $shipping['shipping_city'] ?? $user->city,
            'shipping_state' => $shipping['shipping_state'] ?? $user->state,
            'shipping_country' => 'Nigeria',
            'shipping_phone' => $shipping['shipping_phone'] ?? $user->phone_number,
        ];

        $cartItems = Cart::with('product')->where('user_id', $user->id)->get()
            ->filter(fn (Cart $item) => $item->product && $item->quantity > 0);

        if ($cartItems->isEmpty()) {
            return back()->withErrors(['cart' => 'Your cart is empty.']);
        }

        $missing = collect(['shipping_address', 'shipping_city', 'shipping_state', 'shipping_phone'])
            ->filter(fn ($field) => blank($shipping[$field]));
        if ($missing->isNotEmpty()) {
            return back()->withErrors(['shipping' => 'Please enter your delivery address, city, state and phone number.']);
        }

        if (! $this->paystack->isConfigured()) {
            return back()->withErrors(['payment' => 'Online payment is not set up yet. Please try again later.']);
        }

        $order = DB::transaction(function () use ($user, $cartItems, $shipping) {
            $total = $cartItems->sum(fn (Cart $item) => $item->product->price * $item->quantity);

            $order = Order::create([
                'user_id' => $user->id,
                'status' => Order::STATUS_PENDING,
                'total_amount' => round($total, 2),
                'order_date' => now(),
                'payment_reference' => 'MG-' . Str::upper(Str::random(16)),
                ...$shipping,
            ]);

            foreach ($cartItems as $item) {
                $order->items()->create([
                    'product_id' => $item->product_id,
                    'quantity' => $item->quantity,
                    'price' => $item->product->price,
                ]);
            }

            return $order;
        });

        try {
            $url = $this->paystack->initialize(
                $user->email,
                $order->total_amount,
                $order->payment_reference,
                route('payment.callback'),
                ['order_id' => $order->id]
            );
        } catch (\Throwable $e) {
            Log::error('Paystack initialize failed', ['order' => $order->id, 'error' => $e->getMessage()]);
            $order->update(['status' => Order::STATUS_FAILED]);

            return back()->withErrors(['payment' => 'We could not reach the payment provider. Please try again.']);
        }

        // Full-page redirect to Paystack (works for Inertia and normal requests).
        return Inertia::location($url);
    }

    public function callback(Request $request)
    {
        $reference = (string) $request->query('reference', $request->query('trxref', ''));

        $order = Order::where('payment_reference', $reference)
            ->where('user_id', Auth::id())
            ->first();

        if (! $order) {
            return redirect()->route('pay.checkout')->withErrors(['payment' => 'We could not find that payment.']);
        }

        if ($this->confirmPayment($order)) {
            return redirect()->route('orders.show', $order->id)
                ->with('success', 'Payment received. Thank you for your order!');
        }

        return redirect()->route('pay.checkout')
            ->withErrors(['payment' => 'Your payment was not completed. You have not been charged for this order.']);
    }

    public function webhook(Request $request)
    {
        $payload = $request->getContent();

        if (! $this->paystack->hasValidSignature($payload, $request->header('x-paystack-signature'))) {
            return response()->json(['message' => 'Invalid signature'], 401);
        }

        if ($request->input('event') === 'charge.success') {
            $order = Order::where('payment_reference', (string) $request->input('data.reference'))->first();
            if ($order) {
                $this->confirmPayment($order);
            }
        }

        return response()->json(['received' => true]);
    }

    /**
     * Check the payment with Paystack and mark the order paid once.
     * Returns true when the order is paid.
     */
    private function confirmPayment(Order $order): bool
    {
        if ($order->isPaid()) {
            return true;
        }

        try {
            $data = $this->paystack->verify($order->payment_reference);
        } catch (\Throwable $e) {
            Log::error('Paystack verify failed', ['order' => $order->id, 'error' => $e->getMessage()]);

            return false;
        }

        $paid = $data
            && ($data['status'] ?? null) === 'success'
            && (int) ($data['amount'] ?? 0) === Paystack::toKobo($order->total_amount)
            && strtoupper($data['currency'] ?? '') === strtoupper(config('services.paystack.currency', 'NGN'));

        if (! $paid) {
            if ($data && in_array($data['status'] ?? null, ['failed', 'abandoned', 'reversed'], true)) {
                $order->update(['status' => Order::STATUS_FAILED]);
            }

            return false;
        }

        $justPaid = DB::transaction(function () use ($order) {
            // Lock the row so the callback and the webhook can't both process it.
            $fresh = Order::whereKey($order->id)->lockForUpdate()->first();
            if ($fresh->isPaid()) {
                return false;
            }

            $fresh->update(['status' => Order::STATUS_ONGOING, 'paid_at' => now()]);

            // Take what was bought out of the cart.
            foreach ($fresh->items as $item) {
                Cart::where('user_id', $fresh->user_id)->where('product_id', $item->product_id)->delete();
            }

            return true;
        });

        $order->refresh();

        if ($justPaid) {
            $this->sendConfirmation($order);
        }

        return true;
    }

    private function sendConfirmation(Order $order): void
    {
        try {
            $order->loadMissing('items.product', 'user');
            $first = $order->items->first()?->product;
            $related = $first
                ? Product::where('category_id', $first->category_id)->where('id', '!=', $first->id)->limit(3)->get()
                : collect();

            Mail::to($order->user->email)->send(new OrderConfirmation($order, $related));
        } catch (\Throwable $e) {
            // A mail problem must not undo a successful payment.
            Log::error('Order confirmation email failed', ['order' => $order->id, 'error' => $e->getMessage()]);
        }
    }
}
