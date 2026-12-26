<?php

namespace Tests\Feature\Referrals;

use App\Contracts\WhatsAppClient;
use App\Models\Customer;
use App\Models\Order;
use App\Models\User;
use App\Services\Referrals\ReferralAttribution;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\Support\CreatesListings;
use Tests\Support\RecordingWhatsAppClient;
use Tests\TestCase;

class ReferralAttributionTest extends TestCase
{
    use CreatesListings;
    use RefreshDatabase;

    private const PHONE = '+201012345678';

    private function shopperWithCart(): User
    {
        [, [$variant]] = $this->makeLiveListing();
        $user = User::factory()->create(['role' => 'customer']);
        Customer::factory()->create(['user_id' => $user->id, 'email' => $user->email, 'name' => $user->name]);

        $this->actingAs($user)->postJson(route('cart.add'), ['quantity' => 1, 'listing_variant_id' => $variant->id])->assertOk();

        return $user;
    }

    /**
     * @param  array<string, mixed>  $extra
     * @return array<string, mixed>
     */
    private function payload(array $extra = []): array
    {
        return array_merge([
            'payment_method' => 'instapay',
            'submit_token' => (string) Str::uuid(),
            'phone' => '01012345678',
            'address_line_1' => 'Zamalek',
            'city_id' => 'city_cairo',
        ], $extra);
    }

    public function test_an_artist_referral_link_remembers_the_artist(): void
    {
        $artist = User::factory()->create(['role' => 'artist']);

        $this->get(route('shop.artist', $artist).'?ref='.$artist->referralCode())
            ->assertOk()
            ->assertCookie(ReferralAttribution::COOKIE, (string) $artist->id);
    }

    public function test_unknown_and_non_artist_codes_are_ignored(): void
    {
        $artist = User::factory()->create(['role' => 'artist']);
        $customer = User::factory()->create(['role' => 'customer']);

        $this->get(route('shop.artist', $artist).'?ref=nobody1234')
            ->assertCookieMissing(ReferralAttribution::COOKIE);

        $this->get(route('shop.artist', $artist).'?ref='.$customer->referralCode())
            ->assertCookieMissing(ReferralAttribution::COOKIE);
    }

    public function test_an_order_placed_with_the_cookie_is_credited_to_the_artist(): void
    {
        $referrer = User::factory()->create(['role' => 'artist']);
        $this->shopperWithCart();

        $this->withCookie(ReferralAttribution::COOKIE, (string) $referrer->id)
            ->post(route('checkout.store'), $this->payload())
            ->assertRedirect();

        $this->assertSame($referrer->id, Order::sole()->referred_by_user_id);
    }

    public function test_an_order_without_the_cookie_has_no_referrer(): void
    {
        $this->shopperWithCart();

        $this->post(route('checkout.store'), $this->payload())->assertRedirect();

        $this->assertNull(Order::sole()->referred_by_user_id);
    }

    public function test_a_cod_order_keeps_its_referrer_through_phone_verification(): void
    {
        $whatsApp = new RecordingWhatsAppClient;
        $this->app->instance(WhatsAppClient::class, $whatsApp);
        $referrer = User::factory()->create(['role' => 'artist']);
        $this->shopperWithCart();

        $this->withCookie(ReferralAttribution::COOKIE, (string) $referrer->id)
            ->post(route('checkout.store'), $this->payload(['payment_method' => 'cod']))
            ->assertRedirect(route('checkout.verify-phone'));

        $this->withCookie(ReferralAttribution::COOKIE, (string) $referrer->id)
            ->post(route('checkout.verify-phone'), ['code' => $whatsApp->lastCodeFor(self::PHONE)])
            ->assertRedirect();

        $this->assertSame($referrer->id, Order::sole()->referred_by_user_id);
    }

    public function test_an_artist_is_not_credited_for_their_own_order(): void
    {
        $user = $this->shopperWithCart();
        $user->assignRole('artist');

        $this->withCookie(ReferralAttribution::COOKIE, (string) $user->id)
            ->post(route('checkout.store'), $this->payload())
            ->assertRedirect();

        $this->assertNull(Order::sole()->referred_by_user_id);
    }

    public function test_a_referrer_who_is_no_longer_an_artist_is_not_credited(): void
    {
        $referrer = User::factory()->create(['role' => 'artist']);
        $referrer->removeRole('artist');
        $this->shopperWithCart();

        $this->withCookie(ReferralAttribution::COOKIE, (string) $referrer->id)
            ->post(route('checkout.store'), $this->payload())
            ->assertRedirect();

        $this->assertNull(Order::sole()->referred_by_user_id);
    }

    public function test_a_referral_code_is_stable_and_unique(): void
    {
        $first = User::factory()->create(['name' => 'Sara Adel']);
        $second = User::factory()->create(['name' => 'Sara Mahmoud']);

        $code = $first->referralCode();

        $this->assertStringStartsWith('sara', $code);
        $this->assertSame($code, $first->fresh()->referralCode());
        $this->assertNotSame($code, $second->referralCode());
    }
}
