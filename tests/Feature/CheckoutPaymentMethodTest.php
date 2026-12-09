<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Models\Variant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CheckoutPaymentMethodTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Variant $variant;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->customer()->create();
        Customer::create(['user_id' => $this->user->id, 'name' => $this->user->name, 'email' => $this->user->email]);

        $product = Product::factory()->create(['is_available' => true]);
        $this->variant = Variant::create([
            'product_id' => $product->id, 'size' => 'A3', 'color' => 'Black', 'price' => 300, 'print_cost' => 150,
            'sku' => 'SKU-1', 'printlet_variant_id' => 'v1',
        ]);

        Http::fake([
            '*/quotes' => Http::response(['id' => 'q1', 'totals' => ['shipping' => 45]]),
            '*/orders' => Http::response(['id' => 'po_1', 'status' => 'accepted']),
        ]);
    }

    private function checkout(string $method)
    {
        return $this->actingAs($this->user)->post(route('checkout.store'), [
            'payment_method' => $method,
            'variant_id' => $this->variant->id,
            'quantity' => 1,
            'name' => 'Test User',
            'email' => 'test@example.com',
            'phone' => '01012345678',
            'address_line_1' => 'Zamalek, Cairo',
        ]);
    }

    public function test_customer_cannot_self_select_prepaid(): void
    {
        $this->checkout('prepaid')->assertSessionHasErrors('payment_method');

        $this->assertSame(0, Order::count());
        Http::assertNothingSent();
    }

    public function test_unknown_payment_methods_are_rejected(): void
    {
        foreach (['paid', 'free', 'card', ''] as $method) {
            $this->checkout($method)->assertSessionHasErrors('payment_method');
        }

        $this->assertSame(0, Order::count());
        Http::assertNothingSent();
    }

    public function test_cod_and_instapay_orders_start_unpaid(): void
    {
        $this->checkout('cod')->assertSessionHasNoErrors();
        $this->checkout('cash_on_delivery')->assertSessionHasNoErrors();
        $this->checkout('instapay')->assertSessionHasNoErrors();

        $orders = Order::all();
        $this->assertCount(3, $orders);
        $this->assertTrue($orders->every(fn (Order $o) => $o->payment_status === 'unpaid'));
        $this->assertEqualsCanonicalizing(['cod', 'cod', 'instapay'], $orders->pluck('payment_method')->all());
    }
}
