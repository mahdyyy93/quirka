<?php

namespace Tests\Feature\Referrals;

use App\Models\Customer;
use App\Models\ListingVariant;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PricingSetting;
use App\Models\User;
use App\Models\Wallet;
use App\Models\WalletTransaction;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\Support\CreatesListings;
use Tests\TestCase;

class ReferralTierTest extends TestCase
{
    use CreatesListings;
    use RefreshDatabase;

    private User $artist;

    private ListingVariant $variant;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);
        // Create the settings up front so their creation does not reprice the listing between purchases.
        PricingSetting::current();

        config(['shop.referrals.tiers' => [
            ['delivered_orders' => 2, 'waive' => 0.5],
            ['delivered_orders' => 4, 'waive' => 1.0],
        ]]);

        $this->artist = User::factory()->create(['role' => 'artist']);
        [, [$this->variant]] = $this->makeLiveListing(artist: $this->artist);
    }

    /**
     * Delivered orders this artist referred, delivered `$daysAgo` days ago.
     *
     * @param  array<string, mixed>  $attributes
     */
    private function referredOrders(int $count, int $daysAgo = 1, array $attributes = []): void
    {
        Order::factory()->count($count)->createQuietly(array_merge([
            'referred_by_user_id' => $this->artist->id,
            'status' => 'delivered',
            'delivered_at' => now()->subDays($daysAgo),
        ], $attributes));
    }

    private function buyArtistItem(): OrderItem
    {
        $user = User::factory()->create(['role' => 'customer']);
        Customer::factory()->create(['user_id' => $user->id, 'email' => $user->email, 'name' => $user->name]);

        $this->actingAs($user)->postJson(route('cart.add'), ['quantity' => 1, 'listing_variant_id' => $this->variant->id])->assertOk();
        $this->post(route('checkout.store'), [
            'payment_method' => 'instapay',
            'submit_token' => (string) Str::uuid(),
            'phone' => '01012345678',
            'address_line_1' => 'Zamalek',
            'city_id' => 'city_cairo',
        ])->assertRedirect();

        return OrderItem::latest('id')->firstOrFail();
    }

    private function expectedBonus(OrderItem $baseline, float $waive): float
    {
        $percent = (float) PricingSetting::current()->platform_percent;

        return round(round(((float) $baseline->print_cost + (float) $baseline->artist_profit) * 100 * $percent) * $waive) / 100;
    }

    public function test_below_the_first_tier_the_split_is_unchanged(): void
    {
        $this->referredOrders(1);

        $item = $this->buyArtistItem();

        $this->assertEquals(0.00, (float) $item->referral_bonus);
    }

    public function test_a_tier_moves_part_of_the_platform_cut_to_the_artist_without_changing_the_price(): void
    {
        $baseline = $this->buyArtistItem();
        $this->referredOrders(2);

        $item = $this->buyArtistItem();

        $bonus = $this->expectedBonus($baseline, 0.5);
        $this->assertGreaterThan(0, $bonus);
        $this->assertEquals($bonus, (float) $item->referral_bonus);
        $this->assertEquals((float) $baseline->unit_price, (float) $item->unit_price);
        $this->assertEquals(round((float) $baseline->artist_profit + $bonus, 2), (float) $item->artist_profit);
        $this->assertEquals(round((float) $baseline->platform_cut - $bonus, 2), (float) $item->platform_cut);
        $this->assertEquals(
            (float) $baseline->print_cost + (float) $baseline->artist_profit + (float) $baseline->platform_cut,
            (float) $item->print_cost + (float) $item->artist_profit + (float) $item->platform_cut,
        );
    }

    public function test_the_top_tier_waives_the_whole_percentage_cut_but_not_the_fixed_fee(): void
    {
        $baseline = $this->buyArtistItem();
        $this->referredOrders(4);

        $item = $this->buyArtistItem();

        $this->assertEquals($this->expectedBonus($baseline, 1.0), (float) $item->referral_bonus);
        $this->assertGreaterThanOrEqual((float) $item->platform_fixed_fee, (float) $item->platform_cut);
    }

    public function test_only_delivered_referred_orders_inside_the_window_count(): void
    {
        $this->referredOrders(1, daysAgo: 91);
        $this->referredOrders(1, attributes: ['status' => 'cancelled']);
        $this->referredOrders(1, attributes: ['status' => 'shipped', 'delivered_at' => null]);
        $this->referredOrders(1, daysAgo: 89);

        $this->assertEquals(0.00, (float) $this->buyArtistItem()->referral_bonus);

        $this->referredOrders(1, daysAgo: 10);

        $this->assertGreaterThan(0, (float) $this->buyArtistItem()->referral_bonus);
    }

    public function test_delivering_a_tier_boosted_order_holds_the_boosted_profit_in_escrow(): void
    {
        $this->referredOrders(2);
        $item = $this->buyArtistItem();
        $order = $item->order;

        $order->update(['payment_status' => 'paid']);
        $order->update(['status' => 'delivered']);

        $wallet = Wallet::forUser($this->artist);
        $hold = WalletTransaction::where('wallet_id', $wallet->id)->where('category', 'order_escrow_hold')->sole();

        $this->assertEquals((float) $item->artist_profit, (float) $hold->amount);
        $this->assertEquals(0.00, (float) $hold->pending_balance_before);
        $this->assertEquals((float) $item->artist_profit, (float) $hold->pending_balance_after);
        $this->assertEquals((float) $item->artist_profit, (float) $wallet->pending_balance);
    }

    public function test_the_wallet_page_shows_the_referral_link_and_tier_progress(): void
    {
        $this->referredOrders(1);
        $this->referredOrders(1, attributes: ['status' => 'cancelled']);

        $this->actingAs($this->artist)->get(route('artist.wallet'))
            ->assertOk()
            ->assertSee('?ref='.$this->artist->fresh()->referralCode(), false)
            ->assertSee('1 / 2 delivered referred orders');
    }
}
