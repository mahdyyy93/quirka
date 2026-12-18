<?php

namespace Tests\Feature;

use App\Contracts\WhatsAppClient;
use App\Mail\OrderStatusUpdated;
use App\Models\Customer;
use App\Models\Order;
use App\Models\User;
use App\Services\Checkout\CheckoutFlow;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Tests\Support\CreatesListings;
use Tests\Support\RecordingWhatsAppClient;
use Tests\TestCase;

class OrderNowTest extends TestCase
{
    use CreatesListings;
    use RefreshDatabase;

    private const PHONE = '+201012345678';

    private RecordingWhatsAppClient $whatsApp;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);
        Mail::fake();
        $this->whatsApp = new RecordingWhatsAppClient;
        $this->app->instance(WhatsAppClient::class, $this->whatsApp);
    }

    private function startOrderNow(int $quantity = 2): int
    {
        [, [$variant]] = $this->makeLiveListing();

        $this->post(route('order-now.start'), ['listing_variant_id' => $variant->id, 'quantity' => $quantity])
            ->assertRedirect(route('order-now.show'));

        return $variant->id;
    }

    /**
     * @return array<string, mixed>
     */
    private function guestDetails(array $extra = []): array
    {
        return array_merge([
            'name' => 'Salma Guest',
            'email' => 'Salma@Example.com',
            'payment_method' => 'cod',
            'submit_token' => (string) Str::uuid(),
            'phone' => '01012345678',
            'address_line_1' => 'Maadi, Road 9',
            'city_id' => 'city_cairo',
        ], $extra);
    }

    public function test_the_listing_page_offers_order_now(): void
    {
        [$listing] = $this->makeLiveListing();

        $this->get(route('shop.listing', $listing))->assertOk()->assertSee(route('order-now.start'), false);
    }

    public function test_a_guest_orders_after_verifying_their_phone_and_gets_an_account(): void
    {
        $variantId = $this->startOrderNow();

        $this->get(route('order-now.show'))->assertOk()->assertSee('name="email"', false)->assertDontSee('value="instapay"', false);

        $this->post(route('order-now.store'), $this->guestDetails())->assertRedirect(route('checkout.verify-phone'));

        $this->assertFalse(User::where('email', 'salma@example.com')->exists());
        $this->assertSame(0, Order::count());
        $this->assertGuest();

        $this->post(route('checkout.verify-phone'), ['code' => $this->whatsApp->lastCodeFor(self::PHONE)])->assertRedirect();

        $user = User::where('email', 'salma@example.com')->sole();
        $this->assertAuthenticatedAs($user);
        $this->assertNull($user->password);
        $this->assertFalse($user->hasVerifiedEmail());
        $this->assertTrue($user->hasRole('customer'));
        $this->assertTrue($user->customer->hasVerifiedPhone(self::PHONE));

        $order = Order::sole();
        $this->assertSame($user->customer->id, $order->customer_id);
        $this->assertSame('cod', $order->payment_method);
        $this->assertNotNull($order->phone_verified_at);
        $this->assertSame($variantId, $order->items->sole()->listing_variant_id);
        $this->assertSame(2, $order->items->sole()->quantity);
        $this->assertNull(session(CheckoutFlow::ORDER_NOW_LINE_KEY));

        Mail::assertQueued(OrderStatusUpdated::class, fn (OrderStatusUpdated $mail) => $mail->statusKey === 'confirmed'
            && $mail->hasTo('salma@example.com')
            && str_contains((string) $mail->loginUrl, '/login/link/'.$user->id));
    }

    public function test_the_emailed_link_signs_the_new_customer_in(): void
    {
        $this->startOrderNow();
        $this->post(route('order-now.store'), $this->guestDetails());
        $this->post(route('checkout.verify-phone'), ['code' => $this->whatsApp->lastCodeFor(self::PHONE)]);
        $this->post('/logout');

        $loginUrl = null;
        Mail::assertQueued(OrderStatusUpdated::class, function (OrderStatusUpdated $mail) use (&$loginUrl) {
            $loginUrl = $mail->loginUrl;

            return true;
        });

        $this->get($loginUrl)->assertRedirect();

        $this->assertAuthenticatedAs(User::where('email', 'salma@example.com')->sole());
    }

    public function test_a_guest_cannot_order_with_an_email_that_already_has_an_account(): void
    {
        User::factory()->create(['email' => 'salma@example.com']);
        $this->startOrderNow();

        $this->post(route('order-now.store'), $this->guestDetails())->assertSessionHasErrors('email');

        $this->assertSame([], $this->whatsApp->sent);
        $this->assertSame(0, Order::count());
    }

    public function test_guests_cannot_choose_instapay(): void
    {
        $this->startOrderNow();

        $this->post(route('order-now.store'), $this->guestDetails(['payment_method' => 'instapay']))->assertSessionHasErrors('payment_method');
    }

    public function test_a_signed_in_customer_with_a_verified_phone_orders_now_without_a_code_and_keeps_their_cart(): void
    {
        $user = User::factory()->create(['role' => 'customer']);
        Customer::factory()->withVerifiedPhone(self::PHONE)->create(['user_id' => $user->id, 'email' => $user->email]);
        [, [$cartVariant]] = $this->makeLiveListing();
        $this->actingAs($user)->postJson(route('cart.add'), ['quantity' => 1, 'listing_variant_id' => $cartVariant->id])->assertOk();

        $this->startOrderNow(1);
        $this->post(route('order-now.store'), $this->guestDetails(['name' => null, 'email' => null]))->assertRedirect();

        $this->assertSame([], $this->whatsApp->sent);
        $this->assertSame(1, Order::sole()->items->count());
        $this->assertDatabaseCount('cart_items', 1);
        Mail::assertQueued(OrderStatusUpdated::class, fn (OrderStatusUpdated $mail) => $mail->loginUrl === null);
    }

    public function test_an_unavailable_item_cannot_be_ordered_now(): void
    {
        [$listing, [$variant]] = $this->makeLiveListing();
        $listing->design->update(['status' => 'rejected']);

        $this->post(route('order-now.start'), ['listing_variant_id' => $variant->id, 'quantity' => 1])->assertSessionHas('error');
        $this->get(route('order-now.show'))->assertRedirect(route('shop.index'));
    }
}
