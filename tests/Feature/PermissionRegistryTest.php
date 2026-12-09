<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Services\RoutePermissionSynchronizer;
use App\Support\PermissionRegistry;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Tests\TestCase;

class PermissionRegistryTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_route_permission_is_in_the_registry(): void
    {
        $used = [];
        foreach (Route::getRoutes() as $route) {
            foreach ($route->gatherMiddleware() as $middleware) {
                if (is_string($middleware) && Str::startsWith($middleware, ['permission:', 'can:'])) {
                    $used[explode(':', $middleware, 2)[1]] = $route->uri();
                }
            }
        }

        $this->assertNotEmpty($used);
        foreach ($used as $permission => $uri) {
            $this->assertContains($permission, PermissionRegistry::all(), "Route [$uri] uses unregistered permission [$permission]");
        }
    }

    public function test_every_permission_checked_in_code_is_in_the_registry(): void
    {
        $found = [];
        $files = array_merge(
            glob(base_path('app/*/*.php')) ?: [],
            glob(base_path('app/*/*/*.php')) ?: [],
            glob(base_path('resources/views/*.blade.php')) ?: [],
            glob(base_path('resources/views/*/*.blade.php')) ?: [],
        );

        foreach ($files as $file) {
            if (str_ends_with($file, 'PermissionRegistry.php')) {
                continue;
            }
            preg_match_all("/(?:->can\(|@can\(|authorizeAbility\(|hasPermissionTo\()\s*'([a-z-]+\.[a-z.-]+)'/", file_get_contents($file), $m);
            foreach ($m[1] as $permission) {
                $found[$permission] = $file;
            }
        }

        $this->assertNotEmpty($found);
        foreach ($found as $permission => $file) {
            $this->assertContains($permission, PermissionRegistry::all(), "[$permission] checked in ".basename($file).' is not in the registry');
        }
    }

    public function test_seeded_roles_reach_their_pages(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);

        $artist = User::factory()->artist()->create();
        $manager = User::factory()->create(['role' => 'manager']);

        foreach ([$artist, $manager] as $user) {
            $this->actingAs($user)->get(route('products.index'))->assertOk();
            $this->actingAs($user)->getJson(route('products.list'))->assertOk();
            $this->actingAs($user)->get(route('orders.index'))->assertOk();
            $this->actingAs($user)->getJson(route('orders.list'))->assertOk();
        }

        $this->actingAs($artist)->get(route('customers.index'))->assertForbidden();
        $this->actingAs($artist)->get(route('wallets.index'))->assertForbidden();
        $this->actingAs($manager)->get(route('customers.index'))->assertOk();
    }

    public function test_route_sync_creates_nothing_new_once_seeded(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);

        $result = app(RoutePermissionSynchronizer::class)->sync();

        $this->assertSame([], $result['created']);
    }

    public function test_seeder_is_idempotent_and_gives_admin_everything(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->seed(RolesAndPermissionsSeeder::class);

        $this->assertSame(count(PermissionRegistry::all()), Permission::count());
        $this->assertSame(Permission::count(), Role::findByName('admin')->permissions()->count());
    }

    public function test_legacy_route_permissions_are_migrated_without_losing_access(): void
    {
        $role = Role::create(['name' => 'support', 'guard_name' => 'web']);
        $old = Permission::create(['name' => 'orders.list', 'guard_name' => 'web']);
        $role->givePermissionTo($old);
        $direct = User::factory()->create();
        $direct->givePermissionTo(Permission::create(['name' => 'products.store', 'guard_name' => 'web']));

        (require database_path('migrations/2026_12_09_110000_rename_route_permissions_to_canonical_names.php'))->up();
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        $this->assertNull(Permission::where('name', 'orders.list')->first());
        $this->assertTrue($role->fresh()->hasPermissionTo('orders.view'));
        $this->assertTrue($direct->fresh()->can('products.create'));
        $this->assertSame(0, DB::table('role_has_permissions')->where('permission_id', $old->id)->count());
    }
}
