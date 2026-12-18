<?php

namespace Tests\Feature\Pricing;

use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PricingSetting;
use App\Models\User;
use App\Services\Pricing\RepriceListing;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\Support\CreatesListings;
use Tests\TestCase;

class PricingIntegrationTest extends TestCase
{
    use CreatesListings;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        PricingSetting::current();
    }

    protected function checkout(User $customerUser, int $variantId, int $quantity): void
    {
        Customer::factory()->withVerifiedPhone()->create([
            'user_id' => $customerUser->id,
            'name' => $customerUser->name,
            'email' => $customerUser->email,
        ]);

        $this->actingAs($customerUser)->postJson(route('cart.add'), ['quantity' => $quantity, 'listing_variant_id' => $variantId])->assertOk();

        $this->post(route('checkout.store'), [
            'payment_method' => 'cod',
            'submit_token' => (string) Str::uuid(),
            'phone' => '01012345678',
            'address_line_1' => '123 Nile St',
            'city_id' => 'city_cairo',
        ])->assertRedirect();
    }

    public function test_order_checkout_snapshots_pricing_breakdown_into_order_items(): void
    {
        $artist = User::factory()->create(['role' => 'artist']);
        [$listing, [$variant]] = $this->makeLiveListing([['A3', 100.00, 155.00]], $artist, [
            'artist_min_profit' => 30.00,
            'artist_max_profit' => 60.00,
        ]);

        $this->checkout(User::factory()->create(['role' => 'customer']), $variant->id, 2);

        $order = Order::latest()->firstOrFail();
        $item = OrderItem::where('order_id', $order->id)->firstOrFail();

        $this->assertEquals(100.00, (float) $item->print_cost);
        $this->assertEquals(30.00, (float) $item->artist_profit);
        $this->assertEquals(10.00, (float) $item->platform_fixed_fee);
        $this->assertEquals($artist->id, $item->artist_id);
        $this->assertEquals($variant->id, $item->listing_variant_id);
        $this->assertEquals($listing->id, $item->listing_id);

        $breakdownSum = (float) $item->print_cost + (float) $item->artist_profit + (float) $item->platform_cut;
        $this->assertEquals((float) $item->unit_price, round($breakdownSum, 2));

        $expectedTotal = ($item->unit_price * $item->quantity) + $order->shipping_amount;
        $this->assertEquals((float) $order->total_price, round($expectedTotal, 2));
    }

    public function test_order_item_uses_interpolated_artist_profit_for_most_expensive_variant(): void
    {
        $artist = User::factory()->create(['role' => 'artist']);
        [$listing, [, $a3]] = $this->makeLiveListing([['A4', 100.00, 0], ['A3', 200.00, 0]], $artist, [
            'artist_min_profit' => 30.00,
            'artist_max_profit' => 60.00,
        ]);

        app(RepriceListing::class)->reprice($listing);
        $a3 = $a3->fresh();

        $this->checkout(User::factory()->create(['role' => 'customer']), $a3->id, 1);

        $item = OrderItem::firstOrFail();
        $this->assertEquals(60.00, (float) $item->artist_profit);
        $this->assertEquals((float) $a3->price, (float) $item->unit_price);
        $this->assertEquals(
            (float) $item->unit_price,
            round((float) $item->print_cost + (float) $item->artist_profit + (float) $item->platform_cut, 2)
        );
    }

    public function test_reprice_listing_stores_the_breakdown_on_each_variant(): void
    {
        [$listing, [$cheap, $dear]] = $this->makeLiveListing([['A4', 100.00, 0], ['A3', 200.00, 0]], null, [
            'artist_min_profit' => 30.00,
            'artist_max_profit' => 60.00,
        ]);

        $this->assertSame(2, app(RepriceListing::class)->reprice($listing));

        foreach ([$cheap->fresh(), $dear->fresh()] as $variant) {
            $this->assertEquals(
                (float) $variant->price,
                round((float) $variant->print_cost + (float) $variant->artist_profit + (float) $variant->platform_cut, 2)
            );
        }
        $this->assertEquals(30.00, (float) $cheap->fresh()->artist_profit);
        $this->assertEquals(60.00, (float) $dear->fresh()->artist_profit);
    }
}
