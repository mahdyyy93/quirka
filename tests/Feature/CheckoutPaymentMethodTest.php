<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\ListingVariant;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\Support\CreatesListings;
use Tests\TestCase;

class CheckoutPaymentMethodTest extends TestCase
{
    use CreatesListings;
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->customer()->create();
        Customer::create(['user_id' => $this->user->id, 'name' => $this->user->name, 'email' => $this->user->email, 'phone' => '+201012345678', 'phone_verified_at' => now()]);

        [, [$variant]] = $this->makeLiveListing([['A3', 150, 300]]);

        $this->actingAs($this->user)->postJson(route('cart.add'), ['quantity' => 1, 'listing_variant_id' => $variant->id])->assertOk();

        Http::fake();
    }

    private function checkout(string $method)
    {
        return $this->actingAs($this->user)->post(route('checkout.store'), [
            'payment_method' => $method,
            'submit_token' => (string) Str::uuid(),
            'phone' => '01012345678',
            'address_line_1' => 'Zamalek, Cairo',
            'city_id' => 'city_cairo',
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

        $this->actingAs($this->user)->postJson(route('cart.add'), ['quantity' => 1, 'listing_variant_id' => ListingVariant::firstOrFail()->id])->assertOk();
        $this->checkout('cash_on_delivery')->assertSessionHasNoErrors();

        $this->actingAs($this->user)->postJson(route('cart.add'), ['quantity' => 1, 'listing_variant_id' => ListingVariant::firstOrFail()->id])->assertOk();
        $this->checkout('instapay')->assertSessionHasNoErrors();

        $orders = Order::all();
        $this->assertCount(3, $orders);
        $this->assertTrue($orders->every(fn (Order $o) => $o->payment_status === 'unpaid'));
        $this->assertEqualsCanonicalizing(['cod', 'cod', 'instapay'], $orders->pluck('payment_method')->all());
        Http::assertNothingSent();
    }
}
