<?php

namespace Tests\Feature;

use App\Livewire\Admin\RoleManager;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use Tests\TestCase;

class RoleManagerAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
        Permission::firstOrCreate(['name' => 'roles.view', 'guard_name' => 'web']);
    }

    private function staff(array $permissions): User
    {
        // No Spatie role: the manager role already carries roles.view, which these tests must grant explicitly.
        $user = User::factory()->create();
        foreach ($permissions as $name) {
            $user->givePermissionTo(Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']));
        }

        return $user;
    }

    public function test_viewer_cannot_use_any_mutating_action(): void
    {
        $viewer = $this->staff(['roles.view']);
        $target = User::factory()->customer()->create();
        $customerRole = Role::findByName('customer');

        $calls = [
            ['openCreateRoleModal', []],
            ['openEditRoleModal', [$customerRole->id]],
            ['deleteRole', [$customerRole->id]],
            ['togglePermission', ['roles.view']],
            ['updateUserRole', [$target->id, Role::findByName('admin')->id]],
            ['savePermission', []],
            ['deletePermission', [Permission::first()->id]],
        ];

        foreach ($calls as [$method, $args]) {
            Livewire::actingAs($viewer)->test(RoleManager::class)->call($method, ...$args)->assertForbidden();
        }

        $this->assertFalse($target->fresh()->hasRole('admin'));
    }

    public function test_user_without_roles_index_cannot_even_mount(): void
    {
        Livewire::actingAs($this->staff(['roles.create']))->test(RoleManager::class)->assertForbidden();
    }

    public function test_assign_role_permission_alone_cannot_grant_admin(): void
    {
        $operator = $this->staff(['roles.view', 'users.assign-role']);
        $target = User::factory()->customer()->create();

        Livewire::actingAs($operator)->test(RoleManager::class)
            ->call('updateUserRole', $target->id, Role::findByName('admin')->id)
            ->assertForbidden();

        $this->assertFalse($target->fresh()->hasRole('admin'));
    }

    public function test_assign_role_permission_cannot_change_an_admin(): void
    {
        $operator = $this->staff(['roles.view', 'users.assign-role']);
        $admin = User::factory()->admin()->create();

        Livewire::actingAs($operator)->test(RoleManager::class)
            ->call('updateUserRole', $admin->id, Role::findByName('customer')->id)
            ->assertForbidden();

        $this->assertTrue($admin->fresh()->hasRole('admin'));
    }

    public function test_assign_role_permission_can_assign_non_admin_roles(): void
    {
        $operator = $this->staff(['roles.view', 'users.assign-role']);
        $target = User::factory()->customer()->create();

        Livewire::actingAs($operator)->test(RoleManager::class)
            ->call('updateUserRole', $target->id, Role::findByName('manager')->id);

        $this->assertTrue($target->fresh()->hasRole('manager'));
    }

    public function test_only_admin_can_change_the_admin_roles_permissions(): void
    {
        $operator = $this->staff(['roles.view', 'roles.assign-permissions']);
        $adminRole = Role::findByName('admin');
        $before = $adminRole->permissions()->count();

        Livewire::actingAs($operator)->test(RoleManager::class)
            ->call('selectRoleForMatrix', $adminRole->id)
            ->call('togglePermission', 'roles.view')
            ->assertForbidden();

        $this->assertSame($before, $adminRole->fresh()->permissions()->count());
    }

    public function test_core_roles_cannot_be_renamed_or_deleted(): void
    {
        $admin = User::factory()->admin()->create();

        foreach (RoleManager::PROTECTED_ROLES as $name) {
            $role = Role::findByName($name);

            Livewire::actingAs($admin)->test(RoleManager::class)
                ->call('openEditRoleModal', $role->id)
                ->set('roleName', 'renamed-'.$name)
                ->call('saveRole')
                ->call('deleteRole', $role->id);

            $this->assertNotNull(Role::where('name', $name)->first(), "$name must still exist");
            $this->assertNull(Role::where('name', 'renamed-'.$name)->first());
        }
    }

    public function test_custom_roles_can_still_be_renamed_and_deleted(): void
    {
        $admin = User::factory()->admin()->create();
        $role = Role::create(['name' => 'support', 'guard_name' => 'web']);

        Livewire::actingAs($admin)->test(RoleManager::class)
            ->call('openEditRoleModal', $role->id)
            ->set('roleName', 'helpdesk')
            ->call('saveRole')
            ->call('deleteRole', $role->id);

        $this->assertNull(Role::where('name', 'support')->first());
        $this->assertNull(Role::where('name', 'helpdesk')->first());
    }

    public function test_nobody_changes_their_own_role_and_admins_can_demote_other_admins(): void
    {
        $actor = User::factory()->admin()->create();
        $other = User::factory()->admin()->create();
        $customerRole = Role::findByName('customer');

        Livewire::actingAs($actor)->test(RoleManager::class)->call('updateUserRole', $actor->id, $customerRole->id);
        $this->assertTrue($actor->fresh()->hasRole('admin'));

        Livewire::actingAs($actor)->test(RoleManager::class)->call('updateUserRole', $other->id, $customerRole->id);
        $this->assertFalse($other->fresh()->hasRole('admin'));
        $this->assertTrue($actor->fresh()->hasRole('admin'));
    }

    public function test_client_cannot_overwrite_locked_state(): void
    {
        $admin = User::factory()->admin()->create();
        $component = Livewire::actingAs($admin)->test(RoleManager::class);

        foreach (['roleIdBeingEdited' => 1, 'selectedRoleId' => 1, 'selectedPermissions' => ['x']] as $prop => $value) {
            try {
                $component->set($prop, $value);
                $this->fail("$prop must be locked");
            } catch (CannotUpdateLockedPropertyException) {
                $this->assertTrue(true);
            }
        }
    }
}
