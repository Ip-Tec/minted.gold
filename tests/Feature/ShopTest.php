<?php

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\Newsletter;
use App\Models\Product;
use App\Models\Review;
use App\Models\User;
use App\Models\Wishlist;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShopTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_and_product_pages_load(): void
    {
        $product = Product::factory()->create();

        $this->get('/')->assertOk();
        $this->get("/view/{$product->slug}")->assertOk()
            ->assertInertia(fn ($page) => $page->component('ViewPage')->has('reviews')
                ->where('product.features', fn ($f) => is_array($f) || $f instanceof \Illuminate\Support\Collection));
    }

    public function test_adding_to_cart_creates_then_increments_a_line(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create();

        $this->actingAs($user)->post('/cart/add', ['product_slug' => $product->slug, 'quantity' => 2]);
        $this->actingAs($user)->post('/cart/add', ['product_slug' => $product->slug, 'quantity' => 3]);

        $this->assertSame(5, Cart::where('user_id', $user->id)->sole()->quantity);
    }

    public function test_cart_can_be_cleared(): void
    {
        $user = User::factory()->create();
        Cart::factory()->count(2)->create(['user_id' => $user->id]);

        $this->actingAs($user)->delete('/cart/clear')->assertRedirect();

        $this->assertSame(0, Cart::where('user_id', $user->id)->count());
    }

    public function test_users_cannot_change_someone_elses_cart(): void
    {
        $line = Cart::factory()->create();

        $this->actingAs(User::factory()->create())
            ->put("/cart/update-quantity/{$line->id}", ['quantity' => 9])
            ->assertNotFound();
    }

    public function test_search_finds_products_and_escapes_wildcards(): void
    {
        Product::factory()->create(['name' => 'Gold Bangle']);
        Product::factory()->create(['name' => 'Silver Ring']);

        $this->get('/search?query=bangle')->assertOk()
            ->assertInertia(fn ($page) => $page->component('Search')->has('products.data', 1));

        $this->get('/search?query=%25%25')->assertOk()
            ->assertInertia(fn ($page) => $page->has('products.data', 0));
    }

    public function test_newsletter_signup_is_idempotent(): void
    {
        $this->post('/newsletter', ['email' => 'Fan@Example.com'])->assertRedirect();
        $this->post('/newsletter', ['email' => 'fan@example.com'])->assertRedirect();

        $this->assertSame(1, Newsletter::where('email', 'fan@example.com')->count());
    }

    public function test_wishlist_add_twice_and_remove_by_product_id(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create();

        $this->actingAs($user)->post('/wishlist', ['product_id' => $product->id])->assertRedirect();
        $this->actingAs($user)->post('/wishlist', ['product_id' => $product->id])->assertRedirect();
        $this->assertSame(1, Wishlist::where('user_id', $user->id)->count());

        $this->actingAs($user)->delete("/wishlist/{$product->id}")->assertRedirect();
        $this->assertSame(0, Wishlist::where('user_id', $user->id)->count());
    }

    public function test_shoppers_can_review_a_product_once(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create();

        $this->actingAs($user)->post('/reviews', ['product_id' => $product->id, 'rating' => 4, 'comment' => 'Lovely']);
        $this->actingAs($user)->post('/reviews', ['product_id' => $product->id, 'rating' => 5, 'comment' => 'Even better']);

        $review = Review::where('user_id', $user->id)->sole();
        $this->assertSame(5, (int) $review->rating);
    }

    public function test_dashboard_shows_the_users_orders_and_wishlist(): void
    {
        $user = User::factory()->create();
        \App\Models\Order::factory()->create(['user_id' => $user->id]);
        \App\Models\Order::factory()->create(); // someone else's

        $this->actingAs($user)->get('/dashboard')->assertOk()
            ->assertInertia(fn ($page) => $page->component('Dashboard')->has('orders', 1)->has('wishlists'));
    }

    public function test_account_settings_save_gender_and_date_of_birth(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/user/settings', [
            'gender' => 'female',
            'DOB' => '1995-04-01',
            'city' => 'Awka',
        ])->assertRedirect();

        $user->refresh();
        $this->assertSame('female', $user->gender);
        $this->assertSame('Awka', $user->city);
        $this->assertStringStartsWith('1995-04-01', (string) $user->DOB);
    }
}
