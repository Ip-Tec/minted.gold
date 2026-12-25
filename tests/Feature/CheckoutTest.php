<?php

namespace Tests\Feature;

use App\Mail\OrderConfirmation;
use App\Models\Cart;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class CheckoutTest extends TestCase
{
    use RefreshDatabase;

    private const SECRET = 'sk_test_dummy_for_tests';

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.paystack.secret_key' => self::SECRET]);
        Mail::fake();
    }

    private function userWithCart(): array
    {
        $user = User::factory()->create([
            'address' => '12 Zik Avenue',
            'city' => 'Awka',
            'state' => 'Anambra',
            'phone_number' => '08030000000',
        ]);
        $a = Product::factory()->create(['price' => 1000]);
        $b = Product::factory()->create(['price' => 2500.50]);
        Cart::create(['user_id' => $user->id, 'product_id' => $a->id, 'quantity' => 2]);
        Cart::create(['user_id' => $user->id, 'product_id' => $b->id, 'quantity' => 1]);

        return [$user, $a, $b];
    }

    private function fakePaystack(string $verifyStatus = 'success', ?int $verifyAmount = null): void
    {
        Http::fake([
            'api.paystack.co/transaction/initialize' => Http::response([
                'status' => true,
                'data' => ['authorization_url' => 'https://checkout.paystack.com/abc123'],
            ]),
            'api.paystack.co/transaction/verify/*' => function ($request) use ($verifyStatus, $verifyAmount) {
                $ref = basename(parse_url($request->url(), PHP_URL_PATH));
                $order = Order::where('payment_reference', $ref)->first();

                return Http::response(['status' => true, 'data' => [
                    'status' => $verifyStatus,
                    'reference' => $ref,
                    'amount' => $verifyAmount ?? (int) round($order->total_amount * 100),
                    'currency' => 'NGN',
                ]]);
            },
        ]);
    }

    public function test_checkout_builds_the_order_from_database_prices_and_redirects_to_paystack(): void
    {
        [$user] = $this->userWithCart();
        $this->fakePaystack();

        $this->actingAs($user)
            ->post('/checkout', ['total_amount' => 1, 'products' => [['id' => 1, 'price' => 1]]], ['X-Inertia' => 'true'])
            ->assertStatus(409)
            ->assertHeader('X-Inertia-Location', 'https://checkout.paystack.com/abc123');

        $order = Order::sole();
        $this->assertSame(Order::STATUS_PENDING, $order->status);
        $this->assertEquals(4500.50, $order->total_amount); // 2 x 1000 + 2500.50, ignoring the posted total
        $this->assertCount(2, $order->items);

        Http::assertSent(fn ($request) => str_contains($request->url(), 'initialize')
            && $request['amount'] === 450050
            && $request['reference'] === $order->payment_reference
            && $request->hasHeader('Authorization', 'Bearer ' . self::SECRET));
    }

    public function test_successful_payment_marks_order_paid_clears_cart_and_emails(): void
    {
        [$user] = $this->userWithCart();
        $this->fakePaystack();
        $this->actingAs($user)->post('/checkout');
        $order = Order::sole();

        $this->actingAs($user)
            ->get('/payment/callback?reference=' . $order->payment_reference)
            ->assertRedirect(route('orders.show', $order->id));

        $order->refresh();
        $this->assertNotNull($order->paid_at);
        $this->assertSame(Order::STATUS_ONGOING, $order->status);
        $this->assertSame(0, Cart::where('user_id', $user->id)->count());
        Mail::assertSent(OrderConfirmation::class, 1);

        // Coming back again doesn't send a second email.
        $this->actingAs($user)->get('/payment/callback?reference=' . $order->payment_reference);
        Mail::assertSent(OrderConfirmation::class, 1);
    }

    public function test_underpayment_is_not_accepted(): void
    {
        [$user] = $this->userWithCart();
        $this->fakePaystack('success', 100);
        $this->actingAs($user)->post('/checkout');
        $order = Order::sole();

        $this->actingAs($user)
            ->get('/payment/callback?reference=' . $order->payment_reference)
            ->assertRedirect(route('pay.checkout'));

        $this->assertNull($order->fresh()->paid_at);
        $this->assertSame(2, Cart::where('user_id', $user->id)->count());
    }

    public function test_users_cannot_confirm_someone_elses_order(): void
    {
        [$user] = $this->userWithCart();
        $this->fakePaystack();
        $this->actingAs($user)->post('/checkout');
        $order = Order::sole();

        $this->actingAs(User::factory()->create())
            ->get('/payment/callback?reference=' . $order->payment_reference)
            ->assertRedirect(route('pay.checkout'));

        $this->assertNull($order->fresh()->paid_at);
    }

    public function test_webhook_rejects_bad_signatures_and_accepts_good_ones(): void
    {
        [$user] = $this->userWithCart();
        $this->fakePaystack();
        $this->actingAs($user)->post('/checkout');
        $order = Order::sole();
        auth()->logout();

        $body = json_encode(['event' => 'charge.success', 'data' => ['reference' => $order->payment_reference]]);

        $this->call('POST', '/payment/webhook', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_PAYSTACK_SIGNATURE' => 'not-valid',
        ], $body)->assertStatus(401);
        $this->assertNull($order->fresh()->paid_at);

        $this->call('POST', '/payment/webhook', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_PAYSTACK_SIGNATURE' => hash_hmac('sha512', $body, self::SECRET),
        ], $body)->assertOk();
        $this->assertNotNull($order->fresh()->paid_at);
    }

    public function test_checkout_needs_a_delivery_address(): void
    {
        [$user] = $this->userWithCart();
        $user->update(['address' => null]);
        $this->fakePaystack();

        $this->actingAs($user)->post('/checkout')->assertSessionHasErrors('shipping');

        $this->actingAs($user)->post('/checkout', [
            'shipping_address' => '5 Ojuelegba Road',
            'shipping_city' => 'Surulere',
            'shipping_state' => 'Lagos',
            'shipping_phone' => '08031111111',
        ])->assertSessionHasNoErrors();

        $order = Order::sole();
        $this->assertSame('Lagos', $order->shipping_state);
        $this->assertSame('Nigeria', $order->shipping_country);
    }

    public function test_empty_cart_or_missing_keys_do_not_create_orders(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->post('/checkout')->assertSessionHasErrors('cart');

        [$user2] = $this->userWithCart();
        config(['services.paystack.secret_key' => null]);
        $this->actingAs($user2)->post('/checkout')->assertSessionHasErrors('payment');

        $this->assertSame(0, Order::count());
    }

    public function test_unpaid_orders_can_be_cancelled_but_paid_ones_cannot(): void
    {
        $user = User::factory()->create();
        $unpaid = Order::factory()->create(['user_id' => $user->id, 'paid_at' => null, 'status' => Order::STATUS_PENDING]);
        $paid = Order::factory()->create(['user_id' => $user->id]);

        $this->actingAs($user)->patch("/orders/{$unpaid->id}/cancel");
        $this->actingAs($user)->patch("/orders/{$paid->id}/cancel")->assertSessionHasErrors('order');

        $this->assertSame(Order::STATUS_CANCELED, $unpaid->fresh()->status);
        $this->assertSame(Order::STATUS_ONGOING, $paid->fresh()->status);
    }
}
