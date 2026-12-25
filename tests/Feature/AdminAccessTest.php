<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AdminAccessTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $user = User::factory()->create();
        $user->is_admin = true;
        $user->save();

        return $user;
    }

    public static function adminPages(): array
    {
        return [
            ['/admin-state'],
            ['/admin-state/dashboard'],
            ['/admin-state/orders'],
            ['/admin-state/product'],
            ['/admin-state/users'],
            ['/admin-state/_categories'],
            ['/admin-state/_reviews'],
            ['/admin-state/_settings'],
        ];
    }

    #[DataProvider('adminPages')]
    public function test_guests_are_sent_to_login(string $url): void
    {
        $this->get($url)->assertRedirect('/login');
    }

    #[DataProvider('adminPages')]
    public function test_shoppers_are_refused(string $url): void
    {
        $this->actingAs(User::factory()->create())->get($url)->assertForbidden();
    }

    #[DataProvider('adminPages')]
    public function test_admins_can_open_admin_pages(string $url): void
    {
        Product::factory()->count(2)->create();

        $this->actingAs($this->admin())->get($url)->assertOk();
    }

    public function test_shopper_cannot_delete_products(): void
    {
        $product = Product::factory()->create();

        $this->actingAs(User::factory()->create())
            ->delete("/admin-state/products/{$product->id}")
            ->assertForbidden();

        $this->assertModelExists($product);
    }

    public function test_users_cannot_make_themselves_admin_through_profile_update(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->patch('/profile', [
            'name' => 'Me',
            'email' => $user->email,
            'is_admin' => true,
        ]);

        $this->assertFalse((bool) $user->fresh()->is_admin);
    }

    public function test_admin_can_create_update_and_delete_a_category(): void
    {
        Storage::fake('public');
        $admin = $this->admin();

        $this->actingAs($admin)->post('/admin-state/_categories', [
            'name' => 'Rings',
            'description' => 'Gold rings',
            'image' => UploadedFile::fake()->image('rings.jpg'),
        ])->assertOk();

        $category = Category::where('name', 'Rings')->firstOrFail();
        $this->assertSame($admin->id, $category->created_by);
        Storage::disk('public')->assertExists($category->image);

        $this->actingAs($admin)->post("/admin-state/_categories/{$category->id}", [
            'name' => 'Gold Rings',
        ])->assertOk();
        $this->assertSame('Gold Rings', $category->fresh()->name);

        $this->actingAs($admin)->delete("/admin-state/_categories/{$category->id}")->assertOk();
        $this->assertModelMissing($category);
    }

    public function test_admin_can_create_update_and_delete_a_product(): void
    {
        Storage::fake('public');
        $admin = $this->admin();
        $category = Category::factory()->create();

        $this->actingAs($admin)->post('/admin-state/products', [
            'name' => 'Gold Chain',
            'description' => '18k chain',
            'category_id' => $category->id,
            'price' => 150000,
            'slang_price' => 180000,
            'main_image' => UploadedFile::fake()->image('chain.jpg'),
            'images' => [UploadedFile::fake()->image('a.jpg')],
            'rating' => 4,
            'features' => ['18 karat', '50 cm'],
        ])->assertOk()->assertSessionHasNoErrors();

        $product = Product::where('slug', 'gold-chain')->firstOrFail();
        $this->assertSame(['18 karat', '50 cm'], $product->features);
        $this->assertCount(1, json_decode($product->images, true));
        Storage::disk('public')->assertExists($product->getRawOriginal('main_image'));

        $this->actingAs($admin)->post("/admin-state/products/{$product->id}/update", [
            'name' => 'Gold Chain',
            'category_id' => $category->id,
            'price' => 140000,
            'main_image' => $product->main_image, // unchanged image comes back as its URL
        ])->assertOk()->assertSessionHasNoErrors();

        $this->assertEquals(140000, $product->fresh()->price);

        $this->actingAs($admin)->delete("/admin-state/products/{$product->id}")->assertOk();
        $this->assertModelMissing($product);
    }

    public function test_admin_can_change_order_status(): void
    {
        $admin = $this->admin();
        $order = \App\Models\Order::factory()->create();

        $this->actingAs($admin)
            ->patch("/admin-state/orders/{$order->id}/status", ['status' => 'Delivered'])
            ->assertRedirect();

        $this->assertSame('Delivered', $order->fresh()->status);
        $this->assertNotNull($order->fresh()->delivered_at);
    }
}
