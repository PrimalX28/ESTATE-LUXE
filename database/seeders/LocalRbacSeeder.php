<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Support\CustomerRole;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class LocalRbacSeeder extends Seeder
{
    public const PASSWORD = 'LocalOnly!2026';
    // admin@estateluxe.local
    // public const PASSWORD = 'AdminLocal!2026';

    /**
     * Bootstrap permissions only. New module permissions are created from
     * the Permissions CRUD and must not be added to dashboard access code.
     */
    private const STARTER_PERMISSIONS = [
        'manage users',
        'manage roles',
        'manage permissions',
        'manage master data',
        'manage system permissions',
    ];

    private const SETTINGS_PERMISSION = 'manage settings';
    private const APPOINTMENT_PERMISSION = 'manage appointments';
    private const CONTRACT_PERMISSION = 'manage contracts';

    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            return;
        }

        $permissions = [];

        foreach (self::STARTER_PERMISSIONS as $name) {
            $permissions[$name] = Permission::query()->firstOrCreate([
                'name' => $name,
                'guard_name' => 'web',
            ]);
        }

        $permissions[self::SETTINGS_PERMISSION] = Permission::query()->firstOrCreate([
            'name' => self::SETTINGS_PERMISSION,
            'guard_name' => 'web',
        ]);

        $permissions[self::APPOINTMENT_PERMISSION] = Permission::query()->firstOrCreate([
            'name' => self::APPOINTMENT_PERMISSION,
            'guard_name' => 'web',
        ]);

        $permissions[self::CONTRACT_PERMISSION] = Permission::query()->firstOrCreate([
            'name' => self::CONTRACT_PERMISSION,
            'guard_name' => 'web',
        ]);

        $roleDefinitions = [
            CustomerRole::NAME => [],
            'Admin' => [self::SETTINGS_PERMISSION],
            'super-admin' => self::STARTER_PERMISSIONS,
            'user-administrator' => ['manage users'],
            'role-administrator' => ['manage roles'],
            'permission-administrator' => ['manage permissions'],
        ];
        $roles = [];
        $createdRoles = [];

        foreach ($roleDefinitions as $name => $permissionNames) {
            $role = Role::query()->firstOrCreate([
                'name' => $name,
                'guard_name' => 'web',
            ]);

            $createdRoles[$name] = $role->wasRecentlyCreated;

            if ($createdRoles[$name] || $name === 'super-admin') {
                foreach ($permissionNames as $permissionName) {
                    $role->givePermissionTo($permissions[$permissionName]);
                }
            }

            $roles[$name] = $role;
        }

        $adminRole = Role::query()
            ->where('name', 'Admin')
            ->where('guard_name', 'web')
            ->firstOrFail();

        $adminRole->givePermissionTo($permissions[self::SETTINGS_PERMISSION]);
        $adminRole->givePermissionTo($permissions[self::APPOINTMENT_PERMISSION]);
        $adminRole->givePermissionTo($permissions[self::CONTRACT_PERMISSION]);

        // Keep the project's existing sample accounts and assignment rules.
        $accounts = [
            ['admin.rbac1331@gmail.com', 'Local Administrator', 'super-admin'],
            ['users.rbac1331@gmail.com', 'User Administrator', 'user-administrator'],
            ['roles.rbac1331@gmail.com', 'Role Administrator', 'role-administrator'],
            ['permissions.rbac1331@gmail.com', 'Permission Administrator', 'permission-administrator'],
            ['member.rbac1331@gmail.com', 'Sample Member', 'Customer'],
        ];

        foreach ($accounts as [$email, $name, $roleName]) {
            $user = User::query()->firstOrCreate(
                ['email' => $email],
                [
                    'name' => $name,
                    'password' => Hash::make(self::PASSWORD),
                    'email_verified_at' => now(),
                    'account_source' => 'local',
                ]
            );

            if ($roleName === CustomerRole::NAME) {
                CustomerRole::assignTo($user);
            } elseif ($roleName !== null && $user->wasRecentlyCreated) {
                $user->assignRole($roles[$roleName]);
            }
        }
    }
}
