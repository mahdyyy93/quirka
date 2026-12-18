<?php

namespace Tests\Feature;

use App\Mail\LoginCode;
use App\Models\Cart as CartModel;
use App\Models\Customer;
use App\Models\PricingSetting;
use App\Models\User;
use App\Services\Cart;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\Support\CreatesListings;
use Tests\TestCase;

class PersistentCartTest extends TestCase
{
    use CreatesListings;
    use RefreshDatabase;

    protected function makeCustomerUser(): User
    {
        $user = User::factory()->create(['role' => 'customer']);
        Customer::create([
            'user_id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'address' => 'Cairo',
            'phone' => '+201012345678',
            'phone_verified_at' => now(),
        ]);

        return $user;
    }

    private function signInWithCode(string $email): TestResponse
    {
        Mail::fake();
        $this->post('/login', ['email' => $email])->assertRedirect(route('login.code'));

        return $this->post('/login/code', ['code' => $this->lastLoginCode()]);
    }

    private function lastLoginCode(): string
    {
        $code = null;
        Mail::assertSent(LoginCode::class, function (LoginCode $mail) use (&$code) {
            $code = $mail->code;

            return true;
        });

        return (string) $code;
    }

    public function test_authenticated_user_cart_persists_in_database_across_logout_and_relogin(): void
    {
        [, [$a4, $a3]] = $this->makeLiveListing([['A4', 100, 155], ['A3', 200, 300]]);
        $user = $this->makeCustomerUser();

        $this->actingAs($user);
        $this->postJson(route('cart.add'), ['quantity' => 2, 'listing_variant_id' => $a4->id])->assertOk();
        $this->postJson(route('cart.add'), ['quantity' => 1, 'listing_variant_id' => $a3->id])->assertOk();

        $this->assertDatabaseCount('cart_items', 2);

        auth()->logout();
        $this->flushSession();
        $this->actingAs($user);

        $this->assertSame(3, Cart::count());
        $this->assertCount(2, Cart::items());
    }

    public function test_guest_session_cart_moves_to_persistent_cart_on_login_without_merge_toast_when_db_cart_is_empty(): void
    {
        [, [$a4]] = $this->makeLiveListing();
        $user = $this->makeCustomerUser();

        $this->postJson(route('cart.add'), ['quantity' => 2, 'listing_variant_id' => $a4->id])->assertOk();
        $this->assertNotEmpty(session('cart'));
        $this->assertDatabaseCount('carts', 0);

        $this->signInWithCode($user->email)
            ->assertRedirect()
            ->assertSessionMissing('cart_merged');

        $this->assertEmpty(session('cart'));

        $cart = CartModel::where('user_id', $user->id)->firstOrFail();
        $this->assertDatabaseHas('cart_items', [
            'cart_id' => $cart->id,
            'listing_variant_id' => $a4->id,
            'quantity' => 2,
        ]);
    }

    public function test_guest_session_cart_merges_additively_with_existing_db_cart_and_flashes_toast(): void
    {
        [, [$a4, $a3]] = $this->makeLiveListing([['A4', 100, 155], ['A3', 200, 300]]);
        [, [$b4]] = $this->makeLiveListing([['A4', 100, 155]]);
        $user = $this->makeCustomerUser();

        $this->actingAs($user);
        $this->postJson(route('cart.add'), ['quantity' => 1, 'listing_variant_id' => $a4->id])->assertOk();
        $this->postJson(route('cart.add'), ['quantity' => 1, 'listing_variant_id' => $b4->id])->assertOk();

        auth()->logout();
        $this->flushSession();

        $this->postJson(route('cart.add'), ['quantity' => 2, 'listing_variant_id' => $a4->id])->assertOk();
        $this->postJson(route('cart.add'), ['quantity' => 1, 'listing_variant_id' => $a3->id])->assertOk();

        $this->signInWithCode($user->email)
            ->assertRedirect()
            ->assertSessionHas('cart_merged');

        $quantities = Cart::items()->mapWithKeys(fn ($i) => [$i['variant']->id => $i['quantity']]);
        $this->assertSame([$a4->id => 3, $b4->id => 1, $a3->id => 1], $quantities->all());
    }

    public function test_guest_session_cart_migrates_on_registration(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        [, [$a4]] = $this->makeLiveListing();

        $this->postJson(route('cart.add'), ['quantity' => 2, 'listing_variant_id' => $a4->id])->assertOk();

        Mail::fake();
        $this->post('/register', [
            'name' => 'New Shopper',
            'email' => 'new-shopper@example.com',
            'account_type' => 'customer',
        ])->assertRedirect(route('login.code'));
        $this->post('/login/code', ['code' => $this->lastLoginCode()])->assertRedirect()->assertSessionMissing('cart_merged');

        $this->assertEmpty(session('cart'));

        $user = User::where('email', 'new-shopper@example.com')->firstOrFail();
        $this->assertDatabaseHas('cart_items', [
            'cart_id' => CartModel::where('user_id', $user->id)->firstOrFail()->id,
            'listing_variant_id' => $a4->id,
            'quantity' => 2,
        ]);
    }

    public function test_checkout_clears_persistent_database_cart(): void
    {
        PricingSetting::current();
        [, [$a4]] = $this->makeLiveListing();
        $user = $this->makeCustomerUser();

        $this->actingAs($user);
        $this->postJson(route('cart.add'), ['quantity' => 2, 'listing_variant_id' => $a4->id])->assertOk();
        $this->assertDatabaseCount('cart_items', 1);

        $this->post(route('checkout.store'), [
            'payment_method' => 'cod',
            'submit_token' => (string) Str::uuid(),
            'phone' => '01012345678',
            'address_line_1' => '123 Nile St',
            'city_id' => 'city_cairo',
        ])->assertRedirect();

        $this->assertDatabaseCount('cart_items', 0);
        $this->assertSame(0, Cart::count());
    }

    public function test_unavailable_listings_are_safely_handled_on_merge_and_hydration(): void
    {
        [, [$available]] = $this->makeLiveListing();
        [$hiddenListing, [$hidden]] = $this->makeLiveListing();
        $user = $this->makeCustomerUser();

        $this->postJson(route('cart.add'), ['quantity' => 1, 'listing_variant_id' => $available->id])->assertOk();
        $this->postJson(route('cart.add'), ['quantity' => 1, 'listing_variant_id' => $hidden->id])->assertOk();
        $hiddenListing->design->update(['status' => 'rejected']);

        $this->signInWithCode($user->email)->assertRedirect();

        $items = Cart::items();
        $this->assertCount(1, $items);
        $this->assertSame($available->id, $items->first()['variant']->id);
    }

    public function test_authenticated_user_can_update_and_remove_persistent_cart_items(): void
    {
        [, [$a4, $a3]] = $this->makeLiveListing([['A4', 100, 155], ['A3', 200, 300]]);
        $this->actingAs($this->makeCustomerUser());

        $this->postJson(route('cart.add'), ['quantity' => 1, 'listing_variant_id' => $a4->id])->assertOk();
        $this->postJson(route('cart.add'), ['quantity' => 1, 'listing_variant_id' => $a3->id])->assertOk();

        $this->patch(route('cart.update', 'lv'.$a4->id), ['quantity' => 4])->assertRedirect();
        $this->delete(route('cart.remove', 'lv'.$a3->id))->assertRedirect();

        $this->assertDatabaseHas('cart_items', ['listing_variant_id' => $a4->id, 'quantity' => 4]);
        $this->assertDatabaseMissing('cart_items', ['listing_variant_id' => $a3->id]);
    }
}
