<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    private const PERMISSION_NAME = 'view audit logs';
    private const GUARD_NAME = 'web';
    private const STATE_TABLE = 'audit_log_permission_migration_state';

    public function up(): void
    {
        if (! Schema::hasTable(self::STATE_TABLE)) {
            Schema::create(self::STATE_TABLE, function (Blueprint $table): void {
                $table->string('key')->primary();
                $table->text('value');
            });
        }

        DB::transaction(function (): void {
            $now = now();
            $permission = DB::table('permissions')
                ->where('name', self::PERMISSION_NAME)
                ->where('guard_name', self::GUARD_NAME)
                ->first();

            $permissionCreated = $permission === null;

            if ($permissionCreated) {
                $permissionId = DB::table('permissions')->insertGetId([
                    'name' => self::PERMISSION_NAME,
                    'guard_name' => self::GUARD_NAME,
                    'description' => null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            } else {
                $permissionId = (int) $permission->id;
            }

            $introducedRoleIds = [];

            foreach (['Admin', 'super-admin'] as $roleName) {
                $role = DB::table('roles')
                    ->where('name', $roleName)
                    ->where('guard_name', self::GUARD_NAME)
                    ->first();

                if ($role === null) {
                    continue;
                }

                $assigned = DB::table('role_has_permissions')
                    ->where('permission_id', $permissionId)
                    ->where('role_id', $role->id)
                    ->exists();

                if (! $assigned) {
                    DB::table('role_has_permissions')->insert([
                        'permission_id' => $permissionId,
                        'role_id' => $role->id,
                    ]);
                    $introducedRoleIds[] = (int) $role->id;
                }
            }

            DB::table(self::STATE_TABLE)->upsert([
                ['key' => 'permission_created', 'value' => $permissionCreated ? '1' : '0'],
                ['key' => 'permission_id', 'value' => (string) $permissionId],
                ['key' => 'introduced_role_ids', 'value' => json_encode($introducedRoleIds, JSON_THROW_ON_ERROR)],
            ], ['key'], ['value']);
        });

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        if (! Schema::hasTable(self::STATE_TABLE)) {
            app(PermissionRegistrar::class)->forgetCachedPermissions();

            return;
        }

        $permissionCreated = DB::table(self::STATE_TABLE)
            ->where('key', 'permission_created')
            ->value('value') === '1';

        $permissionId = (int) DB::table(self::STATE_TABLE)
            ->where('key', 'permission_id')
            ->value('value');

        $introducedRoleIds = json_decode(
            (string) DB::table(self::STATE_TABLE)
                ->where('key', 'introduced_role_ids')
                ->value('value'),
            true,
            512,
            JSON_THROW_ON_ERROR
        );

        DB::transaction(function () use ($permissionCreated, $permissionId, $introducedRoleIds): void {
            if ($permissionCreated) {
                DB::table('permissions')->where('id', $permissionId)->delete();
            } else {
                foreach ($introducedRoleIds as $roleId) {
                    DB::table('role_has_permissions')
                        ->where('permission_id', $permissionId)
                        ->where('role_id', $roleId)
                        ->delete();
                }
            }
        });

        Schema::dropIfExists(self::STATE_TABLE);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
