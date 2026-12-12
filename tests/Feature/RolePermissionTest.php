<?php

namespace Tests\Feature;

use App\Livewire\Admin\RoleManager;
use App\Livewire\Artist\Designs\Manage;
use App\Models\Customer;
use App\Models\Design;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Tests\TestCase;

class RolePermissionTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);

        $adminRole = Role::findByName('admin');
        $this->admin = User::factory()->create([
            'role' => 'admin',
        ]);
    }

    public function test_guests_cannot_access_roles_page(): void
    {
        $response = $this->get(route('roles.index'));
        $response->assertRedirect(route('login'));
    }

    public function test_customers_cannot_access_roles_page(): void
    {
        $customerRole = Role::findByName('customer');
        $customer = User::factory()->create([
            'role' => 'customer',
        ]);

        $response = $this->actingAs($customer)->get(route('roles.index'));
        $response->assertStatus(403);
    }

    public function test_admin_can_access_roles_page(): void
    {
        $response = $this->actingAs($this->admin)->get(route('roles.index'));
        $response->assertOk();
        $response->assertSee('Roles & Permissions');
    }

    public function test_admin_can_create_new_role_via_livewire(): void
    {
        Livewire::actingAs($this->admin)
            ->test(RoleManager::class)
            ->set('roleName', 'auditor')
            ->call('saveRole')
            ->assertSet('showRoleModal', false);

        $this->assertDatabaseHas('roles', [
            'name' => 'auditor',
            'guard_name' => 'web',
        ]);
    }

    public function test_admin_can_create_dynamic_permission_via_livewire(): void
    {
        Livewire::actingAs($this->admin)
            ->test(RoleManager::class)
            ->set('permissionName', 'analytics.export')
            ->set('permissionGroup', 'Analytics')
            ->call('savePermission')
            ->assertSet('showPermissionModal', false);

        $this->assertDatabaseHas('permissions', [
            'name' => 'analytics.export',
            'group_name' => 'Analytics',
            'guard_name' => 'web',
        ]);
    }

    public function test_admin_can_toggle_and_assign_permissions_to_role(): void
    {
        $role = Role::create(['name' => 'editor', 'guard_name' => 'web']);

        $permission = Permission::findByName('designs.view');

        Livewire::actingAs($this->admin)
            ->test(RoleManager::class)
            ->call('selectRoleForMatrix', $role->id)
            ->call('togglePermission', 'designs.view');

        $this->assertTrue($role->fresh()->hasPermissionTo('designs.view'));
    }

    public function test_single_role_assignment_to_user_replaces_spatie_role(): void
    {
        $managerRole = Role::findByName('manager');

        $user = User::factory()->create(['role' => 'customer']);

        Livewire::actingAs($this->admin)
            ->test(RoleManager::class)
            ->call('updateUserRole', $user->id, $managerRole->id);

        $user->refresh();

        $this->assertTrue($user->hasRole('manager'));
        $this->assertFalse($user->hasRole('customer'));
        $this->assertTrue($user->can('designs.view'));
    }

    public function test_removing_the_role_revokes_admin_access(): void
    {
        $otherAdmin = User::factory()->create(['role' => 'admin']);
        $this->assertTrue($otherAdmin->can('anything.at.all'));

        Livewire::actingAs($this->admin)
            ->test(RoleManager::class)
            ->call('updateUserRole', $otherAdmin->id, null);

        $otherAdmin = $otherAdmin->fresh();
        $this->assertFalse($otherAdmin->hasRole('admin'));
        $this->assertFalse($otherAdmin->can('anything.at.all'));
        $this->actingAs($otherAdmin)->get(route('roles.index'))->assertStatus(403);
    }

    public function test_users_table_has_no_legacy_role_columns(): void
    {
        $this->assertFalse(Schema::hasColumn('users', 'role'));
        $this->assertFalse(Schema::hasColumn('users', 'role_id'));
    }

    public function test_admin_role_cannot_be_deleted(): void
    {
        $adminRole = Role::findByName('admin');

        Livewire::actingAs($this->admin)
            ->test(RoleManager::class)
            ->call('deleteRole', $adminRole->id)
            ->assertSet('flashType', 'error');

        $this->assertDatabaseHas('roles', ['name' => 'admin']);
    }

    public function test_super_admin_bypass_allows_any_ability(): void
    {
        $this->assertTrue($this->admin->can('designs.view'));
        $this->assertTrue($this->admin->can('any.arbitrary.permission'));
    }

    public function test_customer_with_designs_permission_can_access_the_designs_page(): void
    {
        $customerRole = Role::findByName('customer');
        $customerRole->givePermissionTo('designs.view');

        $customer = User::factory()->create(['role' => 'customer']);

        $this->actingAs($customer)->get(route('designs.index'))->assertOk();
    }

    public function test_artist_only_sees_their_own_designs(): void
    {
        $artistA = User::factory()->create(['role' => 'artist']);
        $artistB = User::factory()->create(['role' => 'artist']);

        Design::factory()->create(['user_id' => $artistA->id, 'title' => 'Artist A Painting']);
        Design::factory()->create(['user_id' => $artistB->id, 'title' => 'Artist B Sculpture']);

        $this->actingAs($artistA)->get(route('designs.index'))
            ->assertOk()
            ->assertSee('Artist A Painting')
            ->assertDontSee('Artist B Sculpture');

        $this->actingAs($this->admin)->get(route('designs.index'))
            ->assertSee('Artist A Painting')
            ->assertSee('Artist B Sculpture');
    }

    public function test_artist_cannot_open_or_modify_another_artists_design(): void
    {
        $artistA = User::factory()->create(['role' => 'artist']);
        $artistB = User::factory()->create(['role' => 'artist']);

        $design = Design::factory()->draft()->create(['user_id' => $artistB->id]);

        $this->actingAs($artistA)->get(route('artist.designs.manage', $design))->assertForbidden();
        $this->actingAs($artistB)->get(route('artist.designs.manage', $design))->assertOk();

        Livewire::actingAs($artistA)
            ->test(Manage::class, ['design' => $design])
            ->assertForbidden();
    }

    public function test_artist_can_only_view_orders_containing_their_products(): void
    {
        $artistRole = Role::findByName('artist');

        $artistA = User::factory()->create(['role' => 'artist']);
        $artistB = User::factory()->create(['role' => 'artist']);
        $customerUser = User::factory()->create(['role' => 'customer']);

        $customer = Customer::create([
            'user_id' => $customerUser->id,
            'name' => 'Jane Buyer',
            'email' => 'jane@example.com',
        ]);

        // Order 1 contains Product A (Artist A)
        $order1 = Order::create([
            'customer_id' => $customer->id,
            'status' => 'pending',
            'total_price' => 100,
            'payment_method' => 'cod',
            'payment_status' => 'unpaid',
        ]);
        OrderItem::create([
            'order_id' => $order1->id,
            'artist_id' => $artistA->id,
            'quantity' => 1,
            'unit_price' => 100,
        ]);

        // Order 2 contains Product B (Artist B)
        $order2 = Order::create([
            'customer_id' => $customer->id,
            'status' => 'processing',
            'total_price' => 200,
            'payment_method' => 'cod',
            'payment_status' => 'unpaid',
        ]);
        OrderItem::create([
            'order_id' => $order2->id,
            'artist_id' => $artistB->id,
            'quantity' => 1,
            'unit_price' => 200,
        ]);

        // Artist A should only see Order 1
        $responseA = $this->actingAs($artistA)->getJson('/admin/orders');
        $responseA->assertOk();
        $responseA->assertJsonCount(1, 'data');
        $this->assertSame([$order1->id], $responseA->json('data.*.id'));

        // Artist B should only see Order 2
        $responseB = $this->actingAs($artistB)->getJson('/admin/orders');
        $responseB->assertOk();
        $responseB->assertJsonCount(1, 'data');
        $this->assertSame([$order2->id], $responseB->json('data.*.id'));

        // Admin sees both orders (orders.view-all)
        $responseAdmin = $this->actingAs($this->admin)->getJson('/admin/orders');
        $responseAdmin->assertOk();
        $responseAdmin->assertJsonCount(2, 'data');
    }

    public function test_artist_cannot_update_order_status_or_verify_orders(): void
    {
        $artistRole = Role::findByName('artist');
        $artist = User::factory()->create(['role' => 'artist']);
        $customerUser = User::factory()->create(['role' => 'customer']);

        $customer = Customer::create([
            'user_id' => $customerUser->id,
            'name' => 'John Buyer',
            'email' => 'john@example.com',
        ]);

        $order = Order::create([
            'customer_id' => $customer->id,
            'status' => 'pending',
            'total_price' => 50,
            'payment_method' => 'cod',
            'payment_status' => 'unpaid',
        ]);

        // Artist cannot update order status
        $statusResponse = $this->actingAs($artist)->patchJson("/admin/orders/{$order->id}/status", [
            'status' => 'shipped',
        ]);
        $statusResponse->assertStatus(403);

        // Artist cannot verify COD order
        $codResponse = $this->actingAs($artist)->postJson("/admin/orders/{$order->id}/verify-cod");
        $codResponse->assertStatus(403);

        // Artist cannot verify Instapay payment
        $instapayResponse = $this->actingAs($artist)->postJson("/admin/orders/{$order->id}/verify-instapay");
        $instapayResponse->assertStatus(403);
    }
}
