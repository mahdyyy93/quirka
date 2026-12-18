<?php

namespace Tests\Feature;

use App\Jobs\Printlet\SubmitOrderToPrintletJob;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use App\Services\Printlet\PrintletConfig;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Tests\Support\CreatesListings;
use Tests\TestCase;

class CheckoutTest extends TestCase
{
    use CreatesListings;
    use RefreshDatabase;

    /**
     * @return array{0: User, 1: Customer}
     */
    protected function makeCustomer(): array
    {
        $user = User::factory()->create(['role' => 'customer']);
        $customer = Customer::create([
            'user_id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'address' => '123 Nile Corniche, Cairo, Egypt',
            'phone' => '+201012345678',
            'phone_verified_at' => now(),
        ]);

        return [$user, $customer];
    }

    /**
     * @param  array<string, mixed>  $extra
     * @return array<string, mixed>
     */
    protected function payload(array $extra = []): array
    {
        return array_merge([
            'payment_method' => 'cod',
            'submit_token' => (string) Str::uuid(),
            'phone' => '01012345678',
            'address_line_1' => 'Zamalek, Cairo',
            'city_id' => 'city_cairo',
        ], $extra);
    }

    public function test_checkout_page_renders_with_instapay_and_cod_options(): void
    {
        [, [$variant]] = $this->makeLiveListing();
        [$user] = $this->makeCustomer();

        $this->actingAs($user)->postJson(route('cart.add'), ['quantity' => 1, 'listing_variant_id' => $variant->id])->assertOk();

        $this->get(route('checkout.show'))
            ->assertOk()
            ->assertSee('Cash on Delivery')
            ->assertSee('Instapay Direct Transfer')
            ->assertSee('Your order will be saved first');
    }

    public function test_checkout_creates_a_local_order_without_calling_printlet(): void
    {
        Http::preventStrayRequests();
        [, [$variant]] = $this->makeLiveListing();
        [$user, $customer] = $this->makeCustomer();

        $this->actingAs($user)->postJson(route('cart.add'), ['quantity' => 2, 'listing_variant_id' => $variant->id])->assertOk();

        $this->post(route('checkout.store'), $this->payload())->assertRedirect();

        $order = Order::where('customer_id', $customer->id)->firstOrFail();
        $this->assertTrue($order->isPendingSubmission());
        $this->assertNotNull($order->merchant_order_id);
        $this->assertSame('city_cairo', $order->recipient['city']);
        $this->assertSame('+201012345678', $order->recipient['phone']);
        $this->assertEquals(310.00, (float) $order->total_price);

        $item = $order->items->first();
        $this->assertSame($variant->id, $item->listing_variant_id);
        $this->assertSame($variant->listing->design_id, $item->design_id);
        $this->assertSame($variant->listing->design->user_id, $item->artist_id);
        $this->assertSame($variant->catalogVariant->printlet_id, $item->printlet_configuration['variant']['id']);
        $this->assertSame('center', $item->printlet_configuration['print_areas'][0]['placement_preset']);
    }

    public function test_cod_orders_are_queued_for_printlet_only_when_the_integration_is_configured(): void
    {
        Queue::fake([SubmitOrderToPrintletJob::class]);
        [, [$variant]] = $this->makeLiveListing();
        [$user] = $this->makeCustomer();
        $this->actingAs($user)->postJson(route('cart.add'), ['quantity' => 1, 'listing_variant_id' => $variant->id])->assertOk();

        $this->post(route('checkout.store'), $this->payload())->assertRedirect();
        Queue::assertNothingPushed();

        $this->app->instance(PrintletConfig::class, new PrintletConfig('https://x.test', 'prnt_test_k'));
        $this->actingAs($user)->postJson(route('cart.add'), ['quantity' => 1, 'listing_variant_id' => $variant->id])->assertOk();
        $this->post(route('checkout.store'), $this->payload())->assertRedirect();

        Queue::assertPushed(SubmitOrderToPrintletJob::class, 1);
    }

    public function test_double_submit_with_same_token_creates_a_single_order(): void
    {
        [, [$variant]] = $this->makeLiveListing();
        [$user] = $this->makeCustomer();
        $payload = $this->payload();

        $this->actingAs($user)->postJson(route('cart.add'), ['quantity' => 1, 'listing_variant_id' => $variant->id])->assertOk();

        $first = $this->post(route('checkout.store'), $payload);
        $second = $this->post(route('checkout.store'), $payload);

        $this->assertSame(1, Order::count());
        $this->assertSame(1, OrderItem::count());
        $second->assertRedirect($first->headers->get('Location'));
    }

    public function test_checkout_rejects_missing_phone_and_unknown_city(): void
    {
        [, [$variant]] = $this->makeLiveListing();
        [$user] = $this->makeCustomer();
        $this->actingAs($user)->postJson(route('cart.add'), ['quantity' => 1, 'listing_variant_id' => $variant->id])->assertOk();

        $this->post(route('checkout.store'), $this->payload(['phone' => '']))->assertSessionHasErrors('phone');
        $this->post(route('checkout.store'), $this->payload(['city_id' => 'city_atlantis']))->assertSessionHasErrors('city_id');

        $this->assertSame(0, Order::count());
    }

    public function test_instapay_order_is_placed_first_without_losing_info(): void
    {
        [, [$variant]] = $this->makeLiveListing();
        [$user, $customer] = $this->makeCustomer();

        $this->actingAs($user)->postJson(route('cart.add'), ['quantity' => 1, 'listing_variant_id' => $variant->id])->assertOk();

        $response = $this->post(route('checkout.store'), $this->payload(['payment_method' => 'instapay']));

        $order = Order::where('customer_id', $customer->id)->latest()->firstOrFail();

        $this->assertEquals('instapay', $order->payment_method);
        $this->assertEquals('unpaid', $order->payment_status);
        $this->assertEquals('pending_payment', $order->status->value);
        $this->assertNull($order->payment_reference);

        $response->assertRedirect(route('order.confirmation', $order));

        $this->get(route('order.confirmation', $order))
            ->assertOk()
            ->assertSee('Complete Your Transfer for Order #'.$order->id)
            ->assertSee(config('services.instapay.handle'))
            ->assertSee('For Mobile Users')
            ->assertSee('Desktop Users')
            ->assertSee('I Have Paid — Submit Reference');

        $this->post(route('order.instapay-reference', $order), ['payment_reference' => 'INSTA-REF-998877'])
            ->assertRedirect(route('order.confirmation', $order));

        $this->assertEquals('INSTA-REF-998877', $order->fresh()->payment_reference);
    }

    public function test_admin_can_verify_instapay_order_payment(): void
    {
        [, $customer] = $this->makeCustomer();
        $admin = User::factory()->create(['role' => 'admin']);

        $order = Order::create([
            'customer_id' => $customer->id,
            'status' => 'pending_payment',
            'payment_method' => 'instapay',
            'payment_status' => 'unpaid',
            'payment_reference' => 'INSTA-REF-998877',
            'total_price' => 295.00,
            'shipping_amount' => 45.00,
        ]);

        $this->actingAs($admin)
            ->postJson(route('orders.verify-instapay', $order))
            ->assertOk()
            ->assertJson(['message' => 'Instapay payment verified successfully.']);

        $order->refresh();
        $this->assertEquals('paid', $order->payment_status);
        $this->assertEquals('processing', $order->status->value);
    }
}
