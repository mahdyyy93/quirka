<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class RoleColumnMigrationTest extends TestCase
{
    use RefreshDatabase;

    private function migration()
    {
        return require database_path('migrations/2026_12_09_100000_drop_role_columns_from_users_table.php');
    }

    private function roleId(string $name): int
    {
        return DB::table('roles')->where('name', $name)->value('id')
            ?? DB::table('roles')->insertGetId(['name' => $name, 'guard_name' => 'web', 'created_at' => now(), 'updated_at' => now()]);
    }

    private function legacyUser(string $email, ?string $role, ?int $roleId): int
    {
        return DB::table('users')->insertGetId([
            'name' => $email, 'email' => $email, 'password' => 'x', 'role' => $role, 'role_id' => $roleId,
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function hasRole(int $userId, string $name): bool
    {
        return DB::table('model_has_roles')->where('model_id', $userId)->where('role_id', $this->roleId($name))->exists();
    }

    public function test_backfill_uses_role_id_and_does_not_grant_admin_from_stale_string(): void
    {
        $migration = $this->migration();
        $migration->down();   // restore the legacy columns on the fresh schema

        $admin = $this->legacyUser('admin@x.test', 'admin', $this->roleId('admin'));
        $artist = $this->legacyUser('artist@x.test', 'artist', $this->roleId('artist'));
        $staleAdmin = $this->legacyUser('stale@x.test', 'admin', null);   // role removed, string left behind
        $custom = $this->legacyUser('ops@x.test', 'operations', null);

        $migration->up();

        $this->assertTrue($this->hasRole($admin, 'admin'));
        $this->assertTrue($this->hasRole($artist, 'artist'));
        $this->assertFalse($this->hasRole($staleAdmin, 'admin'));
        $this->assertTrue($this->hasRole($custom, 'operations'));
        $this->assertFalse(Schema::hasColumn('users', 'role'));
        $this->assertFalse(Schema::hasColumn('users', 'role_id'));
    }

    public function test_backfill_restores_string_only_admins_when_no_admin_would_remain(): void
    {
        $migration = $this->migration();
        $migration->down();

        $only = $this->legacyUser('only@x.test', 'admin', null);

        $migration->up();

        $this->assertTrue($this->hasRole($only, 'admin'));
    }
}
