<?php

use App\Support\PermissionRegistry;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\PermissionRegistrar;

/**
 * Artists may now delete their own designs. Fresh installs get this from the seeder.
 */
return new class extends Migration
{
    public function up(): void
    {
        $roleId = DB::table('roles')->where('name', 'artist')->where('guard_name', 'web')->value('id');

        if (! $roleId) {
            return;
        }

        $permissionId = DB::table('permissions')->where('name', 'designs.delete')->where('guard_name', 'web')->value('id')
            ?? DB::table('permissions')->insertGetId([
                'name' => 'designs.delete',
                'guard_name' => 'web',
                'group_name' => PermissionRegistry::groupOf('designs.delete'),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

        DB::table('role_has_permissions')->insertOrIgnore(['permission_id' => $permissionId, 'role_id' => $roleId]);

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        // Left in place: an admin may have granted it on purpose.
    }
};
