<?php

use App\Support\PermissionRegistry;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * products.* permissions become designs.* (the artist now uploads designs, not products).
 * Holders of an old permission are granted the canonical one before the old row is removed.
 */
return new class extends Migration
{
    public function up(): void
    {
        $renames = array_filter(
            PermissionRegistry::legacyRenames(),
            fn (string $old) => str_starts_with($old, 'products.'),
            ARRAY_FILTER_USE_KEY,
        );

        foreach ($renames as $old => $new) {
            $oldRow = DB::table('permissions')->where('name', $old)->where('guard_name', 'web')->first();

            if (! $oldRow) {
                continue;
            }

            $newId = DB::table('permissions')->where('name', $new)->where('guard_name', 'web')->value('id')
                ?? DB::table('permissions')->insertGetId([
                    'name' => $new,
                    'guard_name' => 'web',
                    'group_name' => PermissionRegistry::groupOf($new),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

            foreach (DB::table('role_has_permissions')->where('permission_id', $oldRow->id)->pluck('role_id') as $roleId) {
                DB::table('role_has_permissions')->insertOrIgnore(['permission_id' => $newId, 'role_id' => $roleId]);
            }

            foreach (DB::table('model_has_permissions')->where('permission_id', $oldRow->id)->get() as $row) {
                DB::table('model_has_permissions')->insertOrIgnore([
                    'permission_id' => $newId, 'model_type' => $row->model_type, 'model_id' => $row->model_id,
                ]);
            }

            DB::table('role_has_permissions')->where('permission_id', $oldRow->id)->delete();
            DB::table('model_has_permissions')->where('permission_id', $oldRow->id)->delete();
            DB::table('permissions')->where('id', $oldRow->id)->delete();
        }
    }

    public function down(): void
    {
        // Irreversible: old names were folded into the canonical ones.
    }
};
