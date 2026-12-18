<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Models\Customer;
use App\Models\Order;
use App\Models\User;
use App\Models\Wallet;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RecordRetentionTest extends TestCase
{
    use RefreshDatabase;

    private function orderFor(User $user, OrderStatus $status = OrderStatus::DELIVERED): Order
    {
        $customer = Customer::factory()->create(['user_id' => $user->id]);

        return Order::create([
            'customer_id' => $customer->id,
            'status' => $status,
            'total_price' => 100,
            'payment_status' => 'paid',
        ]);
    }

    private function deleteAccount(User $user)
    {
        return $this->actingAs($user)->from('/profile')->delete('/profile', ['confirm_email' => $user->email]);
    }

    public function test_deleting_an_account_keeps_its_orders_and_wallet_history(): void
    {
        $user = User::factory()->artist()->create();
        $order = $this->orderFor($user);
        $wallet = Wallet::forUser($user);

        $this->deleteAccount($user)->assertSessionHasNoErrors()->assertRedirect('/');

        $this->assertSoftDeleted($user);
        $this->assertDatabaseHas('orders', ['id' => $order->id, 'deleted_at' => null]);
        $this->assertDatabaseHas('wallets', ['id' => $wallet->id]);
    }

    public function test_an_account_with_an_open_order_cannot_be_deleted(): void
    {
        $user = User::factory()->create();
        $this->orderFor($user, OrderStatus::IN_PRODUCTION);

        $this->deleteAccount($user)
            ->assertSessionHasErrorsIn('userDeletion', 'confirm_email')
            ->assertRedirect('/profile');

        $this->assertNotSoftDeleted($user);
    }

    public function test_an_account_with_money_in_its_wallet_cannot_be_deleted(): void
    {
        foreach (['pending_balance' => 40, 'balance' => 10, 'owes' => -25] as $column => $amount) {
            $user = User::factory()->artist()->create();
            Wallet::forUser($user)->update([$column === 'owes' ? 'pending_balance' : $column => $amount]);

            $this->deleteAccount($user)->assertSessionHasErrorsIn('userDeletion', 'confirm_email');

            $this->assertNotSoftDeleted($user);
        }
    }

    public function test_hard_deleting_a_user_with_orders_or_a_wallet_is_refused_by_the_database(): void
    {
        $withOrder = User::factory()->create();
        $this->orderFor($withOrder);
        $withWallet = User::factory()->artist()->create();
        Wallet::forUser($withWallet);

        foreach ([$withOrder, $withWallet] as $user) {
            $this->assertThrows(fn () => $user->forceDelete(), QueryException::class);
        }
    }

    public function test_a_printlet_order_maps_to_exactly_one_local_order(): void
    {
        $customer = Customer::factory()->create();
        Order::create(['customer_id' => $customer->id, 'total_price' => 1, 'printlet_order_id' => 'po_1']);

        $this->assertThrows(
            fn () => Order::create(['customer_id' => $customer->id, 'total_price' => 1, 'printlet_order_id' => 'po_1']),
            QueryException::class
        );

        Order::create(['customer_id' => $customer->id, 'total_price' => 1]);
        Order::create(['customer_id' => $customer->id, 'total_price' => 1]);
        $this->assertSame(3, Order::count());
    }
}
