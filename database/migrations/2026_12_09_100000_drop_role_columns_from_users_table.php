<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * Spatie roles become the single source of truth for authorization.
 * The legacy users.role / users.role_id columns drifted from the Spatie roles (a user could keep
 * admin access through users.role after their role was removed), so they are backfilled and dropped.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('roles') && Schema::hasColumn('users', 'role')) {
            $this->backfillSpatieRoles();
        }

        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'role_id')) {
                $table->dropForeign(['role_id']);
                $table->dropColumn('role_id');
            }
        });

        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'role')) {
                $table->dropColumn('role');
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role')->default('customer')->after('email');
            $table->foreignId('role_id')->nullable()->after('role')->constrained('roles')->nullOnDelete();
        });

        if (Schema::hasTable('model_has_roles')) {
            $rows = DB::table('model_has_roles')
                ->join('roles', 'roles.id', '=', 'model_has_roles.role_id')
                ->where('model_type', 'App\\Models\\User')
                ->get(['model_id', 'roles.id as role_id', 'roles.name']);

            foreach ($rows as $row) {
                DB::table('users')->where('id', $row->model_id)->update(['role' => $row->name, 'role_id' => $row->role_id]);
            }
        }
    }

    private function backfillSpatieRoles(): void
    {
        $roleIdByName = fn (string $name) => DB::table('roles')->where('name', $name)->where('guard_name', 'web')->value('id')
            ?? DB::table('roles')->insertGetId(['name' => $name, 'guard_name' => 'web', 'created_at' => now(), 'updated_at' => now()]);

        $hasSpatieRole = fn (int $userId) => DB::table('model_has_roles')
            ->where('model_type', 'App\\Models\\User')->where('model_id', $userId)->exists();

        $assign = fn (int $userId, int $roleId) => DB::table('model_has_roles')->insert([
            'role_id' => $roleId, 'model_type' => 'App\\Models\\User', 'model_id' => $userId,
        ]);

        $adminRoleId = $roleIdByName('admin');
        $staleAdmins = [];

        foreach (DB::table('users')->get(['id', 'role', 'role_id']) as $user) {
            if ($hasSpatieRole($user->id)) {
                continue;
            }

            // The authoritative legacy link is role_id. A bare `role = admin` string without a
            // matching role_id is exactly the stale state that kept revoked admins in; do not grant it.
            if ($user->role_id) {
                $assign($user->id, $user->role_id);
            } elseif ($user->role === 'admin') {
                $staleAdmins[] = $user->id;
            } elseif ($user->role) {
                $assign($user->id, $roleIdByName($user->role));
            }
        }

        // Never lock everyone out: if no admin would remain, restore the string-only admins.
        $adminExists = DB::table('model_has_roles')->where('role_id', $adminRoleId)->exists();
        if (! $adminExists) {
            foreach ($staleAdmins as $id) {
                $assign($id, $adminRoleId);
            }
            $staleAdmins = [];
        }

        if ($staleAdmins) {
            Log::warning('Role migration: users with users.role=admin but no admin role were NOT granted admin. Review manually.', ['user_ids' => $staleAdmins]);
        }
    }
};
