<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Support\CustomerRole;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\LocalRbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class LocalRbacSeederTest extends TestCase
{
    use RefreshDatabase;

    private const STARTER_PERMISSIONS = [
        'manage master data',
        'manage permissions',
        'manage roles',
        'manage system permissions',
        'manage users',
    ];

    public function test_local_seeder_is_repeatable_and_preserves_existing_account_data(): void
    {
        $this->seed(LocalRbacSeeder::class);

        $admin = User::query()
            ->where('email', 'admin.rbac1331@gmail.com')
            ->firstOrFail();

        $member = User::query()
            ->where('email', 'member.rbac1331@gmail.com')
            ->firstOrFail();

        $admin->forceFill([
            'password' => Hash::make('changed-local-password'),
        ])->save();

        $extraRole = Role::factory()->create([
            'name' => 'extra-local-role',
            'guard_name' => 'web',
        ]);

        $member->assignRole($extraRole);

        $this->seed(LocalRbacSeeder::class);

        $this->assertSame(11, User::query()->count());
        $this->assertSame(8, Role::query()->count());
        $this->assertSame(8, Permission::query()->count());

        $this->assertTrue(
            Hash::check('changed-local-password', $admin->fresh()->password)
        );

        $this->assertTrue($member->fresh()->hasRole($extraRole));
    }

    public function test_contract_management_permission_is_granted_only_to_admin_and_added_idempotently(): void
    {
        $adminRole = Role::factory()->create([
            'name' => 'Admin',
            'guard_name' => 'web',
        ]);
        $agentRole = Role::factory()->create([
            'name' => 'Agent',
            'guard_name' => 'web',
        ]);
        $customerRole = Role::factory()->create([
            'name' => CustomerRole::NAME,
            'guard_name' => 'web',
        ]);
        $existingPermission = Permission::factory()->create([
            'name' => 'existing admin capability',
            'guard_name' => 'web',
        ]);
        $adminRole->givePermissionTo($existingPermission);

        $this->seed(LocalRbacSeeder::class);
        $this->seed(LocalRbacSeeder::class);

        $contractPermission = Permission::query()
            ->where('name', 'manage contracts')
            ->where('guard_name', 'web')
            ->firstOrFail();

        $this->assertSame(
            1,
            Permission::query()
                ->where('name', 'manage contracts')
                ->where('guard_name', 'web')
                ->count()
        );
        $this->assertTrue($adminRole->fresh()->hasPermissionTo($contractPermission));
        $this->assertTrue($adminRole->fresh()->hasPermissionTo($existingPermission));
        $this->assertFalse($agentRole->fresh()->hasPermissionTo($contractPermission));
        $this->assertFalse($customerRole->fresh()->hasPermissionTo($contractPermission));
    }

    public function test_database_seeder_only_provisions_customer_outside_local_or_testing(): void
    {
        $this->app->detectEnvironment(fn () => 'production');

        $this->app->make(DatabaseSeeder::class)->run();

        $this->assertSame(0, User::query()->count());
        $this->assertSame(1, Role::query()->count());
        $this->assertSame(0, Permission::query()->count());
    }

    public function test_customer_role_creation_and_assignment_are_idempotent(): void
    {
        $user = User::factory()->create();

        CustomerRole::assignTo($user);
        CustomerRole::assignTo($user);

        $role = Role::query()
            ->where('name', CustomerRole::NAME)
            ->where('guard_name', 'web')
            ->firstOrFail();

        $this->assertSame(1, Role::query()->where('name', CustomerRole::NAME)->count());
        $this->assertSame(1, $user->roles()->whereKey($role->id)->count());
        $this->assertTrue($user->fresh()->hasRole($role));
        $this->assertTrue($user->fresh()->getAllPermissions()->isEmpty());
    }

    public function test_local_seeder_preserves_existing_user_role_assignment_and_updates_super_admin_permissions(): void
    {
        $manageUsers = Permission::create([
            'name' => 'manage users',
            'guard_name' => 'web',
        ]);

        $existingRole = Role::create([
            'name' => 'super-admin',
            'guard_name' => 'web',
        ]);

        $existingRole->givePermissionTo($manageUsers);

        $existingUser = User::factory()->create([
            'email' => 'admin.rbac1331@gmail.com',
        ]);

        $this->seed(LocalRbacSeeder::class);

        $this->assertFalse($existingUser->fresh()->hasAnyRole());

        $actualPermissions = $existingRole->fresh()
            ->permissions
            ->pluck('name')
            ->sort()
            ->values()
            ->all();

        $this->assertSame(self::STARTER_PERMISSIONS, $actualPermissions);
    }

    public function test_model_factories_create_role_permission_and_user_role_assignments(): void
    {
        $permission = Permission::factory()->create();

        $role = Role::factory()
            ->withPermissions($permission)
            ->create();

        $user = User::factory()
            ->withRoles($role)
            ->create();

        $this->assertTrue($role->hasPermissionTo($permission));
        $this->assertTrue($user->hasRole($role));
    }

    public function test_seeded_accounts_authenticate_and_land_in_their_role_appropriate_area(): void
    {
        $this->seed(LocalRbacSeeder::class);

        $accounts = [
            'admin.rbac1331@gmail.com' => [
                '/super-admin/dashboard',
                ['users.index', 'roles.index', 'permissions.index'],
                [],
            ],
            'users.rbac1331@gmail.com' => [
                '/user-administrator/dashboard',
                ['users.index'],
                ['roles.index', 'permissions.index'],
            ],
            'roles.rbac1331@gmail.com' => [
                '/role-administrator/dashboard',
                ['roles.index'],
                ['users.index', 'permissions.index'],
            ],
            'permissions.rbac1331@gmail.com' => [
                '/permission-administrator/dashboard',
                ['permissions.index'],
                ['users.index', 'roles.index'],
            ],
            'member.rbac1331@gmail.com' => [
                'home',
                [],
                ['dashboard', 'users.index', 'roles.index', 'permissions.index'],
            ],
        ];

        foreach ($accounts as $email => [$destination, $allowedRoutes, $deniedRoutes]) {
            $redirectTo = $destination === 'home'
                ? route('home', absolute: false)
                : $destination;

            $this->post(route('login'), [
                'email' => $email,
                'password' => LocalRbacSeeder::PASSWORD,
            ])->assertRedirect($redirectTo);

            $this->assertAuthenticated();

            foreach ($allowedRoutes as $routeName) {
                $this->get(route($routeName))->assertOk();
            }

            foreach ($deniedRoutes as $routeName) {
                $this->get(route($routeName))->assertForbidden();
            }

            $this->post(route('logout'));

            $this->assertGuest();
        }
    }

    public function test_seeded_admin_logs_in_and_lands_on_the_admin_dashboard(): void
    {
        $this->seed(LocalRbacSeeder::class);

        $admin = User::query()
            ->where('email', 'admin@estateluxe.local')
            ->firstOrFail();

        $this->post(route('login'), [
            'email' => 'admin@estateluxe.local',
            'password' => LocalRbacSeeder::ADMIN_PASSWORD,
        ])->assertRedirect('/admin/dashboard');

        $this->assertAuthenticatedAs($admin);
        $this->get('/admin/dashboard')->assertOk();
    }

    public function test_local_seeder_creates_five_agents_with_the_agent_role_and_password(): void
    {
        $this->seed(LocalRbacSeeder::class);

        $agentRole = Role::query()
            ->where('name', 'Agent')
            ->where('guard_name', 'web')
            ->firstOrFail();

        foreach (range(1, 5) as $number) {
            $agent = User::query()
                ->where('email', "agent{$number}@estateluxe.local")
                ->firstOrFail();

            $this->assertTrue($agent->hasRole($agentRole));
            $this->assertTrue(Hash::check(LocalRbacSeeder::AGENT_PASSWORD, $agent->password));
        }
    }

    public function test_seeded_accounts_have_exact_role_and_permission_assignments(): void
    {
        $this->seed(LocalRbacSeeder::class);

        $expected = [
            'admin.rbac1331@gmail.com' => [
                'super-admin',
                self::STARTER_PERMISSIONS,
            ],
            'admin@estateluxe.local' => [
                'Admin',
                ['manage appointments', 'manage contracts', 'manage settings'],
            ],
            'agent1@estateluxe.local' => ['Agent', []],
            'agent2@estateluxe.local' => ['Agent', []],
            'agent3@estateluxe.local' => ['Agent', []],
            'agent4@estateluxe.local' => ['Agent', []],
            'agent5@estateluxe.local' => ['Agent', []],
            'users.rbac1331@gmail.com' => [
                'user-administrator',
                ['manage users'],
            ],
            'roles.rbac1331@gmail.com' => [
                'role-administrator',
                ['manage roles'],
            ],
            'permissions.rbac1331@gmail.com' => [
                'permission-administrator',
                ['manage permissions'],
            ],
            'member.rbac1331@gmail.com' => [
                'Customer',
                [],
            ],
        ];

        foreach ($expected as $email => [$expectedRole, $expectedPermissions]) {
            $user = User::query()
                ->where('email', $email)
                ->firstOrFail();

            $actualRoles = $user->getRoleNames()
                ->sort()
                ->values()
                ->all();

            $actualPermissions = $user->getAllPermissions()
                ->pluck('name')
                ->sort()
                ->values()
                ->all();

            sort($expectedPermissions);

            $this->assertSame(
                $expectedRole === null ? [] : [$expectedRole],
                $actualRoles,
                "Unexpected roles for {$email}"
            );

            $this->assertSame(
                $expectedPermissions,
                $actualPermissions,
                "Unexpected permissions for {$email}"
            );
        }
    }
}
