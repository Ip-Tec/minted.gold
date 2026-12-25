<?php

use App\Http\Controllers\Admin\AdminCategoryController;
use App\Http\Controllers\Admin\AdminReviewController;
use App\Http\Controllers\Admin\Dashboard;
use App\Http\Controllers\Admin\OrderController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\ProfileController;
use App\Http\Middleware\InjectCategories;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

/*
|--------------------------------------------------------------------------
| Admin routes
|--------------------------------------------------------------------------
| Every route here needs a signed-in, verified user with is_admin = true.
| Promote a user with: php artisan app:make-admin someone@example.com
*/

Route::prefix('admin-state')
    ->middleware(['auth', 'verified', 'admin', InjectCategories::class])
    ->group(function () {
        Route::get('/', [Dashboard::class, 'index'])->name('admin.home');
        Route::get('/dashboard', [Dashboard::class, 'index'])->name('admin.dashboard');

        // Orders
        Route::get('/orders', [OrderController::class, 'index'])->name('admin.orders');
        Route::patch('/orders/{order}/status', [OrderController::class, 'updateStatus'])->name('admin.orders.status');

        // Products
        Route::get('/product', [ProductController::class, 'index'])->name('admin.products');
        Route::get('/products', [ProductController::class, 'index'])->name('admin.products.index');
        Route::post('/products', [ProductController::class, 'store'])->name('admin.products.store');
        Route::get('/products/{product}', [ProductController::class, 'show'])->name('admin.products.show');
        // The product form sends files, so updates come in as POST (multipart).
        Route::match(['post', 'put', 'patch'], '/products/{product}/update', [ProductController::class, 'update'])->name('admin.products.update');
        Route::delete('/products/{product}', [ProductController::class, 'destroy'])->name('admin.products.destroy');

        // Categories
        Route::get('/_categories', [AdminCategoryController::class, 'index'])->name('admin.categories.index');
        Route::get('/categories', [AdminCategoryController::class, 'index'])->name('admin.categories');
        Route::post('/_categories', [AdminCategoryController::class, 'store'])->name('admin.categories.store');
        Route::match(['post', 'put', 'patch'], '/_categories/{category}', [AdminCategoryController::class, 'update'])->name('admin.categories.update');
        Route::delete('/_categories/{category}', [AdminCategoryController::class, 'destroy'])->name('admin.categories.destroy');

        // Users
        Route::get('/users', [UserController::class, 'index'])->name('admin.users');
        Route::post('/users/{user}', [UserController::class, 'update'])->name('admin.users.update');

        // Reviews
        Route::get('/_reviews', [AdminReviewController::class, 'index'])->name('admin.review.index');
        Route::post('/_reviews', [AdminReviewController::class, 'store'])->name('admin.reviews.store');
        Route::get('/_reviews/{review}', [AdminReviewController::class, 'show'])->name('admin.review.show');
        Route::match(['post', 'put', 'patch'], '/_reviews/{review}', [AdminReviewController::class, 'update'])->name('admin.reviews.update');
        Route::delete('/_reviews/{review}', [AdminReviewController::class, 'destroy'])->name('admin.review.destroy');

        // Settings
        Route::get('/_settings', function () {
            return Inertia::render('Admin/SettingsPage');
        })->name('admin.settings');

        // Admin's own profile
        Route::get('/profile', [ProfileController::class, 'edit'])->name('admin.profile.edit');
        Route::patch('/profile', [ProfileController::class, 'update'])->name('admin.profile.update');
        Route::delete('/profile', [ProfileController::class, 'destroy'])->name('admin.profile.destroy');
    });
