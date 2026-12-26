<?php

namespace Tests\Feature\Discounts;

use App\Contracts\WhatsAppClient;
use App\Enums\OrderStatus;
use App\Models\Customer;
use App\Models\DiscountCode;
use App\Models\ListingVariant;
use App\Models\Order;
use App\Models\User;
use App\Services\Discounts\DiscountCodes;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\CreatesListings;
use Tests\Support\RecordingWhatsAppClient;
use Tests\TestCase;

class DiscountCheckoutTest extends TestCase
{
    use CreatesListings;
    use RefreshDatabase;

    private const PHONE = '+201012345678';

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);
        Mail::fake();
    }

    private function signedInCustomer(string $phone = self::PHONE): User
    {
        $user = User::factory()->create(['role' => 'customer']);
        Customer::create([
            'user_id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $phone,
            'phone_verified_at' => now(),
        ]);

        return $user;
    }

    private function addToCart(User $user, ListingVariant $variant, int $quantity = 1): void
    {
        $this->actingAs($user)->postJson(route('cart.add'), ['quantity' => $quantity, 'listing_variant_id' => $variant->id])->assertOk();
    }

    /**
     * @param  array<string, mixed>  $extra
     * @return array<string, mixed>
     */
    private function payload(array $extra = []): array
    {
        return array_merge([
            'payment_method' => 'cod',
            'submit_token' => (string) Str::uuid(),
            'phone' => '01012345678',
            'address_line_1' => 'Zamalek, Cairo',
            'city_id' => 'city_cairo',
        ], $extra);
    }

    public function test_an_artist_code_discounts_only_that_artists_items_out_of_their_profit(): void
    {
        $artist = User::factory()->artist()->create();
        [, [$own]] = $this->makeLiveListing([['A4', 100.0, 155.0]], $artist);
        [, [$other]] = $this->makeLiveListing([['A4', 100.0, 155.0]]);
        DiscountCode::factory()->forArtist($artist)->fixed(10)->create(['code' => 'SARA10']);
        $user = $this->signedInCustomer();
        $this->addToCart($user, $own);
        $this->addToCart($user, $other);

        $this->post(route('checkout.store'), $this->payload(['discount_code' => ' sara10 ']))->assertRedirect();

        $order = Order::with('items')->firstOrFail();
        $this->assertSame('SARA10', $order->discount_code);
        $this->assertNotNull($order->discount_code_id);
        $this->assertEquals(10.00, (float) $order->discount_amount);
        $this->assertEquals((float) $order->items->sum(fn ($item) => $item->unit_price * $item->quantity) - 10, (float) $order->total_price);

        $ownItem = $order->items->firstWhere('artist_id', $artist->id);
        $otherItem = $order->items->firstWhere('artist_id', '!=', $artist->id);
        $this->assertEquals(10.00, (float) $ownItem->artist_discount);
        $this->assertEquals(0.00, (float) $ownItem->platform_discount);
        $this->assertEquals(0.00, (float) $otherItem->artist_discount + (float) $otherItem->platform_discount);
    }

    public function test_an_artist_code_never_takes_more_than_the_artists_profit(): void
    {
        $artist = User::factory()->artist()->create();
        [, [$variant]] = $this->makeLiveListing([['A4', 100.0, 155.0]], $artist);
        DiscountCode::factory()->forArtist($artist)->percent(50)->create(['code' => 'HALF']);
        $user = $this->signedInCustomer();
        $this->addToCart($user, $variant, 2);

        $this->post(route('checkout.store'), $this->payload(['discount_code' => 'HALF']))->assertRedirect();

        $item = Order::firstOrFail()->items()->firstOrFail();
        $this->assertGreaterThan(0, (float) $item->artist_profit);
        $this->assertEquals((float) $item->artist_profit * 2, (float) $item->artist_discount);
    }

    public function test_a_platform_code_comes_out_of_quirkas_cut(): void
    {
        [, [$variant]] = $this->makeLiveListing([['A4', 100.0, 155.0]]);
        DiscountCode::factory()->fixed(5)->create(['code' => 'LAUNCH']);
        $user = $this->signedInCustomer();
        $this->addToCart($user, $variant);

        $this->post(route('checkout.store'), $this->payload(['discount_code' => 'LAUNCH']))->assertRedirect();

        $item = Order::firstOrFail()->items()->firstOrFail();
        $this->assertEquals(5.00, (float) $item->platform_discount);
        $this->assertEquals(0.00, (float) $item->artist_discount);
    }

    public function test_a_customer_can_use_a_code_once_and_a_cancelled_order_gives_the_use_back(): void
    {
        [, [$variant]] = $this->makeLiveListing();
        DiscountCode::factory()->fixed(5)->create(['code' => 'ONCE']);
        $user = $this->signedInCustomer();

        $this->addToCart($user, $variant);
        $this->post(route('checkout.store'), $this->payload(['discount_code' => 'ONCE']))->assertRedirect();

        $this->addToCart($user, $variant);
        $this->post(route('checkout.store'), $this->payload(['discount_code' => 'ONCE']))
            ->assertSessionHasErrors(['discount_code' => 'You have already used the code ONCE.']);
        $this->assertSame(1, Order::count());

        Order::firstOrFail()->update(['status' => OrderStatus::CANCELLED]);

        $this->post(route('checkout.store'), $this->payload(['discount_code' => 'ONCE']))->assertSessionHasNoErrors();
        $this->assertSame(2, Order::count());
    }

    public function test_the_per_customer_limit_also_counts_orders_from_the_same_phone(): void
    {
        [, [$variant]] = $this->makeLiveListing();
        DiscountCode::factory()->fixed(5)->create(['code' => 'ONCE']);

        $first = $this->signedInCustomer();
        $this->addToCart($first, $variant);
        $this->post(route('checkout.store'), $this->payload(['discount_code' => 'ONCE']))->assertRedirect();

        $second = $this->signedInCustomer();
        $this->addToCart($second, $variant);
        $this->post(route('checkout.store'), $this->payload(['discount_code' => 'ONCE']))
            ->assertSessionHasErrors('discount_code');
    }

    public function test_a_fully_used_code_is_refused(): void
    {
        [, [$variant]] = $this->makeLiveListing();
        $code = DiscountCode::factory()->fixed(5)->create(['code' => 'FIRST1', 'max_redemptions' => 1]);
        Order::factory()->create(['discount_code_id' => $code->id, 'status' => OrderStatus::PROCESSING]);
        $user = $this->signedInCustomer();
        $this->addToCart($user, $variant);

        $this->post(route('checkout.store'), $this->payload(['discount_code' => 'FIRST1']))
            ->assertSessionHasErrors(['discount_code' => 'The code FIRST1 has been fully used.']);
    }

    /**
     * @return array<string, array{0: array<string, mixed>, 1: string}>
     */
    public static function unusableCodes(): array
    {
        return [
            'turned off' => [['is_active' => false], 'The code NOPE is not valid.'],
            'expired' => [['ends_at' => '2020-01-01 00:00:00'], 'The code NOPE is not active right now.'],
            'not started' => [['starts_at' => '2099-01-01 00:00:00'], 'The code NOPE is not active right now.'],
            'order too small' => [['min_order_amount' => 1000], 'The code NOPE needs an order of at least EGP 1,000.00.'],
        ];
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    #[DataProvider('unusableCodes')]
    public function test_an_unusable_code_is_refused_with_its_reason(array $attributes, string $message): void
    {
        [, [$variant]] = $this->makeLiveListing();
        DiscountCode::factory()->create(array_merge(['code' => 'NOPE'], $attributes));
        $user = $this->signedInCustomer();
        $this->addToCart($user, $variant);

        $this->post(route('checkout.store'), $this->payload(['discount_code' => 'NOPE']))
            ->assertSessionHasErrors(['discount_code' => $message]);
        $this->assertSame(0, Order::count());
    }

    public function test_an_artist_code_on_a_cart_without_their_designs_is_refused(): void
    {
        $artist = User::factory()->artist()->create(['name' => 'Sara']);
        [, [$variant]] = $this->makeLiveListing();
        DiscountCode::factory()->forArtist($artist)->create(['code' => 'SARA10']);
        $user = $this->signedInCustomer();
        $this->addToCart($user, $variant);

        $this->post(route('checkout.store'), $this->payload(['discount_code' => 'SARA10']))
            ->assertSessionHasErrors(['discount_code' => 'The code SARA10 only applies to designs by Sara.']);
    }

    public function test_applying_a_code_shows_the_discount_in_the_checkout_summary(): void
    {
        [, [$variant]] = $this->makeLiveListing([['A4', 100.0, 155.0]]);
        DiscountCode::factory()->fixed(5)->create(['code' => 'LAUNCH']);
        $user = $this->signedInCustomer();
        $this->addToCart($user, $variant);

        $this->post(route('checkout.discount.apply'), ['discount_code' => 'launch', 'checkout_source' => 'cart', 'address_line_1' => 'Typed address'])
            ->assertRedirect(route('checkout.show'))
            ->assertSessionHasInput('address_line_1', 'Typed address');

        $this->get(route('checkout.show'))
            ->assertOk()
            ->assertSee('Discount (LAUNCH)')
            ->assertSee('EGP '.number_format((float) $variant->fresh()->price - 5, 2));

        $this->post(route('checkout.discount.remove'), ['checkout_source' => 'cart'])->assertRedirect(route('checkout.show'));
        $this->get(route('checkout.show'))->assertDontSee('Discount (LAUNCH)');
    }

    public function test_applying_an_invalid_code_shows_why(): void
    {
        [, [$variant]] = $this->makeLiveListing();
        $user = $this->signedInCustomer();
        $this->addToCart($user, $variant);

        $this->post(route('checkout.discount.apply'), ['discount_code' => 'MISSING', 'checkout_source' => 'cart'])
            ->assertRedirect(route('checkout.show'))
            ->assertSessionHasErrors(['discount_code' => 'The code MISSING is not valid.']);
    }

    public function test_a_shared_link_fills_the_code_in_at_checkout(): void
    {
        $artist = User::factory()->artist()->create();
        [, [$variant]] = $this->makeLiveListing([['A4', 100.0, 155.0]], $artist);
        DiscountCode::factory()->forArtist($artist)->fixed(5)->create(['code' => 'SARA10']);

        $this->get(route('shop.artist', $artist).'?code=sara10')->assertOk();
        $this->assertSame('SARA10', session(DiscountCodes::SESSION_KEY));

        $user = $this->signedInCustomer();
        $this->addToCart($user, $variant);

        $this->get(route('checkout.show'))->assertSee('Discount (SARA10)');
    }

    public function test_if_a_code_stops_applying_during_phone_verification_no_order_is_placed(): void
    {
        $whatsApp = new RecordingWhatsAppClient;
        $this->app->instance(WhatsAppClient::class, $whatsApp);
        [, [$variant]] = $this->makeLiveListing();
        $code = DiscountCode::factory()->fixed(5)->create(['code' => 'LAUNCH']);

        $this->post(route('order-now.start'), ['listing_variant_id' => $variant->id, 'quantity' => 1])->assertRedirect(route('order-now.show'));
        $this->post(route('order-now.store'), $this->payload([
            'name' => 'Salma Guest',
            'email' => 'salma@example.com',
            'discount_code' => 'LAUNCH',
        ]))->assertRedirect(route('checkout.verify-phone'));

        $code->update(['is_active' => false]);

        $this->post(route('checkout.verify-phone'), ['code' => $whatsApp->lastCodeFor(self::PHONE)])
            ->assertRedirect(route('order-now.show'))
            ->assertSessionHas('error');

        $this->assertSame(0, Order::count());
        $this->assertNotNull(Customer::where('phone', self::PHONE)->value('phone_verified_at'));

        // The phone is proven now, so placing it again without the code needs no second WhatsApp code.
        $this->post(route('order-now.store'), $this->payload())->assertRedirect();
        $this->assertSame(1, Order::count());
        $this->assertEquals(0.00, (float) Order::firstOrFail()->discount_amount);
    }

    public function test_a_double_submit_uses_the_code_once(): void
    {
        [, [$variant]] = $this->makeLiveListing();
        DiscountCode::factory()->fixed(5)->create(['code' => 'ONCE']);
        $user = $this->signedInCustomer();
        $this->addToCart($user, $variant);
        $payload = $this->payload(['discount_code' => 'ONCE']);

        $this->post(route('checkout.store'), $payload)->assertRedirect();
        $this->addToCart($user, $variant);
        $this->post(route('checkout.store'), $payload)->assertRedirect()->assertSessionHasNoErrors();

        $this->assertSame(1, Order::count());
    }
}
