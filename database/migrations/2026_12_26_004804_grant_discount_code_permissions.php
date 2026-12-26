<?php

use App\Support\PermissionRegistry;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\PermissionRegistrar;

/**
 * Discount code permissions for existing installs (fresh installs get them from the seeder): admins get
 * all three, managers may view codes, artists manage their own.
 */
return new class extends Migration
{
    public function up(): void
    {
        $grants = [
            'admin' => ['discount-codes.view', 'discount-codes.manage', 'artist.discount-codes'],
            'manager' => ['discount-codes.view'],
            'artist' => ['artist.discount-codes'],
        ];

        foreach ($grants as $roleName => $permissionNames) {
            $roleId = DB::table('roles')->where('name', $roleName)->where('guard_name', 'web')->value('id');

            if (! $roleId) {
                continue;
            }

            foreach ($permissionNames as $permissionName) {
                $permissionId = DB::table('permissions')->where('name', $permissionName)->where('guard_name', 'web')->value('id')
                    ?? DB::table('permissions')->insertGetId([
                        'name' => $permissionName,
                        'guard_name' => 'web',
                        'group_name' => PermissionRegistry::groupOf($permissionName),
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);

                DB::table('role_has_permissions')->insertOrIgnore(['permission_id' => $permissionId, 'role_id' => $roleId]);
            }
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        // Left in place: an admin may have granted them on purpose.
    }
};
