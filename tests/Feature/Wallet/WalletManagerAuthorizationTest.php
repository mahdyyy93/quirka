<?php

namespace Tests\Feature\Wallet;

use App\Livewire\Admin\WalletManager;
use App\Models\Permission;
use App\Models\User;
use App\Models\Wallet;
use App\Models\WalletTransaction;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use Tests\TestCase;

class WalletManagerAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    private Wallet $targetWallet;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);

        $target = User::factory()->artist()->create();
        $this->targetWallet = Wallet::forUser($target);
        $this->targetWallet->update([
            'pending_balance' => 500,
            'payout_method' => 'bank_transfer',
            'payout_details' => ['iban' => 'EG-SECRET-IBAN', 'bank_name' => 'Bank'],
        ]);

        // The 500 pending is one matured escrow hold, the only thing a payout may settle.
        WalletTransaction::create([
            'wallet_id' => $this->targetWallet->id,
            'type' => 'credit',
            'category' => 'order_escrow_hold',
            'amount' => 500,
            'pending_balance_after' => 500,
            'status' => 'pending',
            'hold_until' => now()->subDay(),
            'description' => 'Matured hold',
        ]);
    }

    private function userWith(string $role, array $permissions = []): User
    {
        $user = User::factory()->create(['role' => $role]);
        $user->givePermissionTo(Permission::whereIn('name', $permissions)->get());

        return $user;
    }

    public function test_artists_and_managers_cannot_open_the_wallets_page(): void
    {
        $this->actingAs($this->userWith('artist'))->get(route('wallets.index'))->assertForbidden();
        $this->actingAs($this->userWith('manager'))->get(route('wallets.index'))->assertForbidden();
    }

    public function test_user_with_only_a_view_permission_can_open_but_not_pay_out(): void
    {
        $viewer = $this->userWith('manager', ['wallets.index']);

        $this->actingAs($viewer)->get(route('wallets.index'))->assertOk();

        Livewire::actingAs($viewer)->test(WalletManager::class)
            ->call('openTransferModal', $this->targetWallet->id)
            ->assertForbidden();
    }

    public function test_user_without_permission_cannot_read_payout_details_or_record_payouts(): void
    {
        $artist = $this->userWith('artist');

        Livewire::actingAs($artist)->test(WalletManager::class)->assertForbidden();

        $this->assertEquals(500, (float) $this->targetWallet->fresh()->pending_balance);
        $this->assertEquals(0, (float) $this->targetWallet->fresh()->total_paid_out);
    }

    public function test_payout_and_remittance_need_their_own_permissions(): void
    {
        $payoutOnly = $this->userWith('manager', ['wallets.index', 'wallets.payout']);

        $component = Livewire::actingAs($payoutOnly)->test(WalletManager::class)
            ->call('openTransferModal', $this->targetWallet->id)
            ->set('transferAmount', 500)
            ->set('transferReference', 'REF-1')
            ->call('submitManualTransfer')
            ->assertHasNoErrors();

        $this->assertEquals(500, (float) $this->targetWallet->fresh()->total_paid_out);

        $component->set('remittanceAmount', 50)
            ->set('remittanceReference', 'R-1')
            ->call('submitPrintletRemittance')
            ->assertForbidden();
    }

    public function test_admin_can_do_everything(): void
    {
        $admin = User::factory()->admin()->create();

        Livewire::actingAs($admin)->test(WalletManager::class)
            ->call('openTransferModal', $this->targetWallet->id)
            ->set('transferAmount', 500)
            ->set('transferReference', 'REF-2')
            ->call('submitManualTransfer')
            ->set('remittanceAmount', 10)
            ->set('remittanceReference', 'R-2')
            ->call('submitPrintletRemittance')
            ->assertHasNoErrors();

        $this->assertEquals(500, (float) $this->targetWallet->fresh()->total_paid_out);
    }

    public function test_selected_wallet_id_cannot_be_set_from_the_client(): void
    {
        $admin = User::factory()->admin()->create();

        $this->expectException(CannotUpdateLockedPropertyException::class);

        Livewire::actingAs($admin)->test(WalletManager::class)->set('selectedWalletId', $this->targetWallet->id);
    }

    public function test_navigation_hides_the_wallet_link_from_users_without_permission(): void
    {
        $manager = $this->userWith('manager', ['orders.view']);

        $this->actingAs($manager)->get(route('orders.index'))
            ->assertOk()
            ->assertSee('href="'.route('orders.index').'"', false)
            ->assertDontSee('href="'.route('wallets.index').'"', false);
    }
}
