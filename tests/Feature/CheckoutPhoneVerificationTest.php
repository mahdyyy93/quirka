<?php

namespace Tests\Feature;

use App\Contracts\WhatsAppClient;
use App\Models\Customer;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\Support\CreatesListings;
use Tests\Support\RecordingWhatsAppClient;
use Tests\TestCase;

class CheckoutPhoneVerificationTest extends TestCase
{
    use CreatesListings;
    use RefreshDatabase;

    private const PHONE = '+201012345678';

    private RecordingWhatsAppClient $whatsApp;

    protected function setUp(): void
    {
        parent::setUp();

        $this->whatsApp = new RecordingWhatsAppClient;
        $this->app->instance(WhatsAppClient::class, $this->whatsApp);
    }

    /**
     * @param  array<string, mixed>  $customerAttributes
     */
    private function shopperWithCart(array $customerAttributes = []): Customer
    {
        [, [$variant]] = $this->makeLiveListing();
        $user = User::factory()->create(['role' => 'customer']);
        $customer = Customer::factory()->create(['user_id' => $user->id, 'email' => $user->email, 'name' => $user->name] + $customerAttributes);

        $this->actingAs($user)->postJson(route('cart.add'), ['quantity' => 1, 'listing_variant_id' => $variant->id])->assertOk();

        return $customer;
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(array $extra = []): array
    {
        return array_merge([
            'payment_method' => 'cod',
            'submit_token' => (string) Str::uuid(),
            'phone' => '010 1234 5678',
            'address_line_1' => 'Zamalek',
            'city_id' => 'city_cairo',
        ], $extra);
    }

    public function test_a_first_cod_order_waits_for_the_whatsapp_code(): void
    {
        $customer = $this->shopperWithCart();

        $this->post(route('checkout.store'), $this->payload())->assertRedirect(route('checkout.verify-phone'));

        $this->assertSame(0, Order::count());
        $this->assertNotNull($this->whatsApp->lastCodeFor(self::PHONE));
        $this->get(route('checkout.verify-phone'))->assertOk()->assertSee('010 1234 5678');

        $this->post(route('checkout.verify-phone'), ['code' => $this->whatsApp->lastCodeFor(self::PHONE) === '000000' ? '111111' : '000000'])
            ->assertSessionHasErrors('code');
        $this->assertSame(0, Order::count());

        $this->post(route('checkout.verify-phone'), ['code' => $this->whatsApp->lastCodeFor(self::PHONE)])->assertRedirect();

        $order = Order::sole();
        $this->assertNotNull($order->phone_verified_at);
        $this->assertSame(self::PHONE, $order->recipient['phone']);
        $this->assertSame('pending_verification', $order->status->value);
        $this->assertTrue($customer->fresh()->hasVerifiedPhone(self::PHONE));
        $this->assertDatabaseCount('cart_items', 0);
    }

    public function test_a_returning_customer_with_the_same_verified_phone_gets_no_code(): void
    {
        $this->shopperWithCart(['phone' => self::PHONE, 'phone_verified_at' => now()]);

        $this->post(route('checkout.store'), $this->payload())->assertRedirect();

        $this->assertSame([], $this->whatsApp->sent);
        $this->assertNotNull(Order::sole()->phone_verified_at);
    }

    public function test_a_different_phone_needs_a_new_code(): void
    {
        $this->shopperWithCart(['phone' => self::PHONE, 'phone_verified_at' => now()]);

        $this->post(route('checkout.store'), $this->payload(['phone' => '01112345678']))->assertRedirect(route('checkout.verify-phone'));

        $this->assertNotNull($this->whatsApp->lastCodeFor('+201112345678'));
        $this->assertSame(0, Order::count());
    }

    public function test_instapay_orders_need_no_code(): void
    {
        $this->shopperWithCart();

        $this->post(route('checkout.store'), $this->payload(['payment_method' => 'instapay']))->assertRedirect();

        $this->assertSame([], $this->whatsApp->sent);
        $this->assertNull(Order::sole()->phone_verified_at);
    }

    public function test_cod_is_refused_rather_than_unverified_when_whatsapp_is_unavailable(): void
    {
        $this->whatsApp->available = false;
        $this->shopperWithCart();

        $this->post(route('checkout.store'), $this->payload())->assertSessionHasErrors('payment_method');

        $this->assertSame(0, Order::count());
    }

    public function test_non_egyptian_mobile_numbers_are_rejected(): void
    {
        $this->shopperWithCart();

        $this->post(route('checkout.store'), $this->payload(['phone' => '0223456789']))->assertSessionHasErrors('phone');

        $this->assertSame([], $this->whatsApp->sent);
    }
}
