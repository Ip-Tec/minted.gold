<?php

use App\Http\Controllers\CartController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\NewsletterController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\WishlistController;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', [HomeController::class, 'index'])->name('home');

// Checkout page (shows an empty cart to guests)
Route::get('/checkout', [CartController::class, 'checkout'])->name('pay.checkout');

// View single product
Route::get('/view/{slug}', [ProductController::class, 'show'])->name('show.product');

// Search
Route::get('/search', [SearchController::class, 'search'])->name('search');

// Newsletter sign-up (footer)
Route::post('/newsletter', [NewsletterController::class, 'store'])
    ->middleware('throttle:10,1')
    ->name('newsletter.subscribe');

// Paystack calls this server-to-server; it is checked by signature, not by login.
Route::post('/payment/webhook', [PaymentController::class, 'webhook'])->name('payment.webhook');

Route::middleware(['auth', 'verified'])->group(function () {
    // Checkout: create the order and go to Paystack, then come back here.
    Route::post('/checkout', [PaymentController::class, 'start'])
        ->middleware('throttle:10,1')
        ->name('checkout.start');
    Route::get('/payment/callback', [PaymentController::class, 'callback'])->name('payment.callback');

    // User settings
    Route::get('/user/settings', [UserController::class, 'showSettings'])->name('user.settings');
    Route::post('/user/settings', [UserController::class, 'updateSettings'])->name('user.settings.update');

    // Dashboard (account, shipping, orders, wishlist)
    Route::get('/dashboard', function (Request $request) {
        return Inertia::render('Dashboard', [
            'orders' => Order::with('items.product')
                ->where('user_id', $request->user()->id)
                ->latest()
                ->get(),
            'wishlists' => $request->user()->wishlist()->with('product')->latest()->get(),
        ]);
    })->name('dashboard');

    Route::get('/user/orders', fn () => redirect('/dashboard?q=orders'))->name('user.orders');

    // Reviews
    Route::post('/reviews', [ReviewController::class, 'store'])->name('reviews.store');
    Route::delete('/reviews/{review}', [ReviewController::class, 'destroy'])->name('reviews.destroy');
});

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Cart. GET fallbacks send a reloaded page back to the shop.
    Route::get('/cart/add', [HomeController::class, 'index'])->name('cart.add.home');
    Route::get('/cart/update-quantity/{id}', [HomeController::class, 'index'])->name('cart.updateQuantity.home');
    Route::get('/cart/{id}', [HomeController::class, 'index'])->whereNumber('id')->name('cart.remove.home');

    Route::get('/cart', [CartController::class, 'index'])->name('cart.index');
    Route::post('/cart/add', [CartController::class, 'add'])->name('cart.add');
    Route::put('/cart/update-quantity/{id}', [CartController::class, 'updateQuantity'])->whereNumber('id')->name('cart.updateQuantity');
    // "clear" must come before {id}, or it is treated as an item id.
    Route::delete('/cart/clear', [CartController::class, 'clear'])->name('cart.clear');
    Route::delete('/cart/{id}', [CartController::class, 'remove'])->whereNumber('id')->name('cart.remove');

    // Wishlist
    Route::get('/wishlist', [WishlistController::class, 'index'])->name('wishlist.index');
    Route::post('/wishlist', [WishlistController::class, 'store'])->name('wishlist.store');
    Route::delete('/wishlist/{id}', [WishlistController::class, 'destroy'])->whereNumber('id')->name('wishlist.destroy');

    // Orders (created by checkout; shoppers can view them and cancel unpaid ones)
    Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
    Route::get('/orders/{id}', [OrderController::class, 'show'])->whereNumber('id')->name('orders.show');
    Route::patch('/orders/{id}/cancel', [OrderController::class, 'cancel'])->whereNumber('id')->name('orders.cancel');
});

require __DIR__ . '/admin.php';
require __DIR__ . '/auth.php';
