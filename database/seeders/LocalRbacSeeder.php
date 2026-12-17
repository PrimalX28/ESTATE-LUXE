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
    public const ADMIN_PASSWORD = 'AdminLocal!2026';
    public const AGENT_PASSWORD = 'AgentLocal!2026';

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
            'Agent' => [],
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
            ['admin.rbac1331@gmail.com', 'Local Administrator', 'super-admin', self::PASSWORD],
            ['users.rbac1331@gmail.com', 'User Administrator', 'user-administrator', self::PASSWORD],
            ['roles.rbac1331@gmail.com', 'Role Administrator', 'role-administrator', self::PASSWORD],
            ['permissions.rbac1331@gmail.com', 'Permission Administrator', 'permission-administrator', self::PASSWORD],
            ['member.rbac1331@gmail.com', 'Sample Member', 'Customer', self::PASSWORD],
            ['admin@estateluxe.local', 'Local Admin', 'Admin', self::ADMIN_PASSWORD],
            ['agent1@estateluxe.local', 'Local Agent 1', 'Agent', self::AGENT_PASSWORD],
            ['agent2@estateluxe.local', 'Local Agent 2', 'Agent', self::AGENT_PASSWORD],
            ['agent3@estateluxe.local', 'Local Agent 3', 'Agent', self::AGENT_PASSWORD],
            ['agent4@estateluxe.local', 'Local Agent 4', 'Agent', self::AGENT_PASSWORD],
            ['agent5@estateluxe.local', 'Local Agent 5', 'Agent', self::AGENT_PASSWORD],
        ];

        foreach ($accounts as [$email, $name, $roleName, $password]) {
            $user = User::query()->firstOrCreate(
                ['email' => $email],
                [
                    'name' => $name,
                    'password' => Hash::make($password),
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
