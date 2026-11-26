<?php

namespace Tests\Feature;

use App\Models\Cart as CartModel;
use App\Models\CartItem;
use App\Models\Customer;
use App\Models\PricingSetting;
use App\Models\Product;
use App\Models\User;
use App\Models\Variant;
use App\Services\Cart;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PersistentCartTest extends TestCase
{
    use RefreshDatabase;

    protected function makeCustomerUser(): User
    {
        $user = User::factory()->create(['role' => 'customer']);
        Customer::create([
            'user_id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'address' => 'Cairo',
        ]);

        return $user;
    }

    /**
     * @return array{0: Product, 1: array<int, Variant>}
     */
    protected function makeProduct(string $sku, array $variantDefs, bool $available = true): array
    {
        $product = Product::factory()->create([
            'sku' => $sku,
            'is_available' => $available,
        ]);

        $variants = [];
        foreach ($variantDefs as $i => [$size, $color, $cost, $price]) {
            $variants[] = Variant::create([
                'product_id' => $product->id,
                'size' => $size,
                'color' => $color,
                'sku' => $sku.'-'.$i,
                'price' => $price,
                'print_cost' => $cost,
                'printlet_variant_id' => 'v_'.$sku.'_'.$i,
            ]);
        }

        return [$product, $variants];
    }

    public function test_authenticated_user_cart_persists_in_database_across_logout_and_relogin(): void
    {
        [$product, [$a4, $a3]] = $this->makeProduct('PERSIST-1', [
            ['A4', 'Black', 100, 155],
            ['A3', 'White', 200, 300],
        ]);
        $user = $this->makeCustomerUser();

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect();

        $this->postJson(route('cart.add', $product), ['quantity' => 2, 'variant_id' => $a4->id])->assertOk();
        $this->postJson(route('cart.add', $product), ['quantity' => 1, 'variant_id' => $a3->id])->assertOk();

        $this->assertEmpty(session('cart'));
        $this->assertDatabaseHas('carts', ['user_id' => $user->id]);
        $this->assertDatabaseCount('cart_items', 2);

        $this->post('/logout')->assertRedirect('/');
        $this->assertGuest();
        $this->assertSame(0, Cart::count());

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ])->assertSessionMissing('cart_merged');

        $items = $this->get(route('cart.index'))->assertOk()->viewData('items');
        $this->assertCount(2, $items);
        $this->assertSame(3, Cart::count());
    }

    public function test_guest_session_cart_moves_to_persistent_cart_on_login_without_merge_toast_when_db_cart_is_empty(): void
    {
        [$product, [$a4]] = $this->makeProduct('MOVE-1', [['A4', 'Black', 100, 155]]);
        $user = $this->makeCustomerUser();

        $this->postJson(route('cart.add', $product), ['quantity' => 2, 'variant_id' => $a4->id])->assertOk();
        $this->assertNotEmpty(session('cart'));
        $this->assertDatabaseCount('carts', 0);

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $response->assertRedirect();
        $response->assertSessionMissing('cart_merged');
        $this->assertEmpty(session('cart'));

        $cart = CartModel::where('user_id', $user->id)->firstOrFail();
        $this->assertDatabaseHas('cart_items', [
            'cart_id' => $cart->id,
            'product_id' => $product->id,
            'variant_id' => $a4->id,
            'quantity' => 2,
        ]);
    }

    public function test_guest_session_cart_merges_additively_with_existing_db_cart_and_flashes_toast(): void
    {
        [$p1, [$a4, $a3]] = $this->makeProduct('MERGE-1', [
            ['A4', 'Black', 100, 155],
            ['A3', 'White', 200, 300],
        ]);
        [$p2, [$b4]] = $this->makeProduct('MERGE-2', [['A4', 'Black', 100, 155]]);
        $user = $this->makeCustomerUser();

        // Seed existing persistent cart for the user
        $existingCart = CartModel::create(['user_id' => $user->id]);
        CartItem::create([
            'cart_id' => $existingCart->id,
            'line_key' => Cart::lineKey($p1->id, $a4->id),
            'product_id' => $p1->id,
            'variant_id' => $a4->id,
            'quantity' => 95,
            'size' => $a4->size,
            'color' => $a4->color,
        ]);
        CartItem::create([
            'cart_id' => $existingCart->id,
            'line_key' => Cart::lineKey($p2->id, $b4->id),
            'product_id' => $p2->id,
            'variant_id' => $b4->id,
            'quantity' => 2,
            'size' => $b4->size,
            'color' => $b4->color,
        ]);

        // Guest adds overlapping ($a4 x10) and distinct ($a3 x3) items
        $this->postJson(route('cart.add', $p1), ['quantity' => 10, 'variant_id' => $a4->id])->assertOk();
        $this->postJson(route('cart.add', $p1), ['quantity' => 3, 'variant_id' => $a3->id])->assertOk();

        $loginResponse = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $loginResponse->assertRedirect();
        $loginResponse->assertSessionHas('cart_merged', 'We found an existing saved cart on your account and merged your items.');
        $this->assertEmpty(session('cart'));

        // Overlapping quantity is summed and capped at 99; distinct items are preserved
        $this->assertDatabaseHas('cart_items', [
            'cart_id' => $existingCart->id,
            'line_key' => Cart::lineKey($p1->id, $a4->id),
            'quantity' => 99,
        ]);
        $this->assertDatabaseHas('cart_items', [
            'cart_id' => $existingCart->id,
            'line_key' => Cart::lineKey($p1->id, $a3->id),
            'quantity' => 3,
        ]);
        $this->assertDatabaseHas('cart_items', [
            'cart_id' => $existingCart->id,
            'line_key' => Cart::lineKey($p2->id, $b4->id),
            'quantity' => 2,
        ]);

        // Rendered page displays the merge toast and accurate cart badge count (99 + 3 + 2 = 104)
        $this->get(route('shop.index'))
            ->assertOk()
            ->assertSee('Cart Merged')
            ->assertSee('We found an existing saved cart on your account and merged your items.')
            ->assertSee('104');
    }

    public function test_guest_session_cart_migrates_on_registration(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        [$product, [$a4]] = $this->makeProduct('REG-1', [['A4', 'Black', 100, 155]]);

        $this->postJson(route('cart.add', $product), ['quantity' => 2, 'variant_id' => $a4->id])->assertOk();

        $response = $this->post('/register', [
            'name' => 'New Shopper',
            'email' => 'new-shopper@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'account_type' => 'customer',
        ]);

        $response->assertRedirect(route('shop.index'));
        $response->assertSessionMissing('cart_merged');
        $this->assertEmpty(session('cart'));

        $user = User::where('email', 'new-shopper@example.com')->firstOrFail();
        $cart = CartModel::where('user_id', $user->id)->firstOrFail();
        $this->assertDatabaseHas('cart_items', [
            'cart_id' => $cart->id,
            'product_id' => $product->id,
            'variant_id' => $a4->id,
            'quantity' => 2,
        ]);
    }

    public function test_checkout_clears_persistent_database_cart(): void
    {
        PricingSetting::current();
        Http::fake([
            '*/quotes' => Http::response(['id' => 'q1', 'totals' => ['shipping' => 45.00]], 200),
            '*/orders' => Http::response(['id' => 'o1', 'status' => 'pending_verification'], 200),
        ]);

        [$product, [$a4]] = $this->makeProduct('CHK-1', [['A4', 'Black', 100, 155]]);
        $user = $this->makeCustomerUser();

        $this->actingAs($user);
        $this->postJson(route('cart.add', $product), ['quantity' => 2, 'variant_id' => $a4->id])->assertOk();
        $this->assertDatabaseCount('cart_items', 1);

        $this->post(route('checkout.store'), [
            'payment_method' => 'cod',
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'phone' => '01012345678',
            'address_line_1' => '123 Nile St',
        ])->assertRedirect();

        $this->assertDatabaseCount('cart_items', 0);
        $this->assertSame(0, Cart::count());
    }

    public function test_deleted_and_unavailable_products_are_safely_handled_on_merge_and_hydration(): void
    {
        [$available, [$availVar]] = $this->makeProduct('AVAIL-1', [['A4', 'Black', 100, 155]], true);
        [$toDelete, [$delVar]] = $this->makeProduct('DEL-1', [['A4', 'Black', 100, 155]], true);
        [$unavailable, [$unavailVar]] = $this->makeProduct('UNAVAIL-1', [['A4', 'Black', 100, 155]], false);
        $user = $this->makeCustomerUser();

        // User already has an unavailable item in DB cart
        $dbCart = CartModel::create(['user_id' => $user->id]);
        CartItem::create([
            'cart_id' => $dbCart->id,
            'line_key' => Cart::lineKey($unavailable->id, $unavailVar->id),
            'product_id' => $unavailable->id,
            'variant_id' => $unavailVar->id,
            'quantity' => 1,
        ]);

        // Guest adds both available and soon-to-be-deleted product
        $this->postJson(route('cart.add', $available), ['quantity' => 1, 'variant_id' => $availVar->id])->assertOk();
        $this->postJson(route('cart.add', $toDelete), ['quantity' => 2, 'variant_id' => $delVar->id])->assertOk();

        $toDelete->delete();

        // Unavailable DB items should not trigger "existing saved cart merged" toast
        $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ])->assertSessionMissing('cart_merged');

        $items = Cart::items();
        $this->assertCount(1, $items);
        $this->assertSame($available->id, $items->first()['product']->id);
    }

    public function test_authenticated_user_can_update_and_remove_persistent_cart_items(): void
    {
        [$product, [$a4, $a3]] = $this->makeProduct('UPD-1', [
            ['A4', 'Black', 100, 155],
            ['A3', 'White', 200, 300],
        ]);
        $user = $this->makeCustomerUser();

        $this->actingAs($user);
        $this->postJson(route('cart.add', $product), ['quantity' => 1, 'variant_id' => $a4->id])->assertOk();
        $this->postJson(route('cart.add', $product), ['quantity' => 1, 'variant_id' => $a3->id])->assertOk();

        $this->patch(route('cart.update', $product), ['quantity' => 4, 'variant_id' => $a3->id])->assertRedirect();
        $this->delete(route('cart.remove', $product), ['variant_id' => $a4->id])->assertRedirect();

        $cart = CartModel::where('user_id', $user->id)->firstOrFail();
        $this->assertDatabaseMissing('cart_items', [
            'cart_id' => $cart->id,
            'variant_id' => $a4->id,
        ]);
        $this->assertDatabaseHas('cart_items', [
            'cart_id' => $cart->id,
            'variant_id' => $a3->id,
            'quantity' => 4,
        ]);
    }
}
