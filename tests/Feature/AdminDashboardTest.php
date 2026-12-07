<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Services\users as UserManagementService;
use App\Support\AdminDashboardAccess;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_root_renders_the_public_homepage_for_guests_and_regular_users(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('User management and access control')
            ->assertSee('Sign in');

        $user = User::factory()->create();
        $this->actingAs($user)->get('/')->assertOk()->assertSee('My profile');
        $this->get(route('dashboard'))->assertForbidden();
    }

    public function test_dashboard_renders_database_backed_totals_and_the_recent_registration_panel(): void
    {
        $user = $this->createAdminUser();
        Role::create(['name' => 'editor', 'guard_name' => 'web']);
        Permission::create(['name' => 'content.edit', 'guard_name' => 'web']);
        $registeredUser = User::factory()->create();

        $this->actingAs($user)
            ->get(route('role.dashboard', ['roleSlug' => 'super-admin']))
            ->assertOk()
            ->assertSee('Total users')
            ->assertSee('Verified accounts')
            ->assertSee('Roles')
            ->assertSee('Permissions')
            ->assertSee('Recent registrations')
            ->assertSee('Administrative activity')
            ->assertSee($registeredUser->email);
    }

    public function test_estate_luxe_dashboard_design_is_limited_to_supported_admin_role_names(): void
    {
        $adminPermissions = collect([
            'manage users',
            'manage roles',
            'manage permissions',
            AdminDashboardAccess::SYSTEM_ADMIN_PERMISSION,
        ])->map(fn (string $name) => Permission::create([
            'name' => $name,
            'guard_name' => 'web',
        ]));

        foreach (['ADMIN', 'SUPER-ADMIN'] as $roleName) {
            $role = new Role;
            $role->name = $roleName;

            $this->assertTrue(AdminDashboardAccess::isAdminDashboardRole($role));
        }

        foreach (['Admin', 'super-admin'] as $roleName) {
            $adminRole = Role::create(['name' => $roleName, 'guard_name' => 'web']);
            $adminRole->syncPermissions($adminPermissions);
            $admin = User::factory()->create();
            $admin->assignRole($adminRole);

            $this->actingAs($admin)
                ->get(route('role.dashboard', ['roleSlug' => AdminDashboardAccess::slugFor($adminRole)]))
                ->assertOk()
                ->assertViewIs('admin.admin_dashboard')
                ->assertSee('Executive Suite')
                ->assertSee('Recent Property Submissions')
                ->assertSee('Recent Registrations')
                ->assertSee('Notifications are not available in this workspace.');
        }

        $agentRole = Role::create(['name' => 'Agent', 'guard_name' => 'web']);
        $agentRole->givePermissionTo($adminPermissions->firstWhere('name', 'manage users'));
        $agent = User::factory()->create();
        $agent->assignRole($agentRole);

        $this->actingAs($agent)
            ->get(route('role.dashboard', ['roleSlug' => 'agent']))
            ->assertOk()
            ->assertViewIs('dashboard')
            ->assertSee('My Properties')
            ->assertSee('Recent Properties')
            ->assertDontSee('Executive Suite')
            ->assertDontSee('Recent Property Submissions')
            ->assertDontSee('Notifications are not available in this workspace.');
    }

    public function test_dashboard_only_shows_statistics_allowed_by_the_users_permissions(): void
    {
        $permission = Permission::create(['name' => 'manage roles', 'guard_name' => 'web']);
        $role = Role::create(['name' => 'role-administrator', 'guard_name' => 'web']);
        $role->givePermissionTo($permission);
        $user = User::factory()->create();
        $user->assignRole($role);

        $this->actingAs($user)
            ->get(route('role.dashboard', ['roleSlug' => 'role-administrator']))
            ->assertOk()
            ->assertSee('Roles')
            ->assertDontSee('Total users')
            ->assertDontSee('Recent registrations');
    }

    public function test_dashboard_property_visibility_uses_the_active_role_permission(): void
    {
        $manageSystem = Permission::create([
            'name' => AdminDashboardAccess::SYSTEM_ADMIN_PERMISSION,
            'guard_name' => 'web',
        ]);
        $adminRole = Role::create(['name' => 'super-admin', 'guard_name' => 'web']);
        $adminRole->givePermissionTo($manageSystem);
        $limitedRole = Role::create(['name' => 'limited-access', 'guard_name' => 'web']);
        $user = User::factory()->create();
        $user->assignRole($adminRole, $limitedRole);

        $propertyQueries = 0;
        DB::listen(function (QueryExecuted $query) use (&$propertyQueries): void {
            if (preg_match('/\bfrom\s+[`"]?properties[`"]?/i', $query->sql) === 1) {
                $propertyQueries++;
            }
        });

        $this->actingAs($user)
            ->withSession(['active_role_id' => $limitedRole->id])
            ->get(route('role.dashboard', ['roleSlug' => 'limited-access']))
            ->assertOk()
            ->assertViewHas('showRecentProperties', false)
            ->assertViewHas('recentProperties', fn ($properties) => $properties->isEmpty())
            ->assertDontSee('Recent Properties');

        $this->assertSame(0, $propertyQueries);

        $this->withSession(['active_role_id' => $adminRole->id])
            ->get(route('role.dashboard', ['roleSlug' => 'super-admin']))
            ->assertOk()
            ->assertViewHas('showRecentProperties', true);

        $this->assertGreaterThan(0, $propertyQueries);
    }

    public function test_user_management_requires_its_permission_and_assigns_roles(): void
    {
        $manager = $this->createUserManager();
        Role::create(['name' => 'super-admin', 'guard_name' => 'web']);
        $role = Role::create(['name' => 'editor', 'guard_name' => 'web']);

        $this->actingAs(User::factory()->create())
            ->get('/super-admin/users')
            ->assertForbidden();

        $this->actingAs($manager)
            ->get($this->roleRoute('role.users.create', 'user-manager'))
            ->assertOk()
            ->assertSee('Role assignment');

        $this->actingAs($manager)
            ->post($this->roleRoute('role.users.store', 'user-manager'), [
                'name' => 'Riley Taylor',
                'email' => 'riley@example.com',
                'password' => 'password-123',
                'password_confirmation' => 'password-123',
                'roles_present' => '1',
                'roles' => [$role->id],
            ])
            ->assertRedirect($this->roleRoute('role.users.index', 'user-manager'))
            ->assertSessionHasNoErrors();

        $created = User::query()->where('email', 'riley@example.com')->firstOrFail();
        $this->assertTrue($created->hasRole($role));

        $this->actingAs($manager)
            ->get($this->roleRoute('role.users.show', 'user-manager', ['user' => $created]))
            ->assertOk()
            ->assertSee('Effective permissions')
            ->assertSee('Assigned roles');

        $this->get($this->roleRoute('role.users.edit', 'user-manager', ['user' => $created]))
            ->assertOk()
            ->assertSee('Save changes');
    }

    public function test_user_role_assignments_can_be_cleared(): void
    {
        $manager = $this->createUserManager();
        $role = Role::create(['name' => 'editor', 'guard_name' => 'web']);
        $user = User::factory()->create();
        $user->assignRole($role);

        $this->actingAs($manager)
            ->put($this->roleRoute('role.users.update', 'user-manager', ['user' => $user]), [
                'name' => $user->name,
                'email' => $user->email,
                'password' => '',
                'password_confirmation' => '',
                'roles_present' => '1',
            ])
            ->assertRedirect($this->roleRoute('role.users.show', 'user-manager', ['user' => $user]))
            ->assertSessionHasNoErrors();

        $this->assertSame([], $user->fresh()->roles()->pluck('id')->all());
    }

    public function test_deactivating_a_user_revokes_access_and_refresh_tokens_only_on_status_change(): void
    {
        $actor = User::factory()->create();
        $user = User::factory()->create();
        $accessToken = $user->tokens()->create([
            'id' => 'access-token-one',
            'client_id' => 1,
            'name' => 'test token',
            'scopes' => [],
            'revoked' => false,
            'expires_at' => now()->addHour(),
        ]);
        $refreshToken = $accessToken->refreshToken()->create([
            'id' => 'refresh-token-one',
            'revoked' => false,
            'expires_at' => now()->addDays(30),
        ]);

        $service = app(UserManagementService::class);
        $service->changeStatusForAdministration($user, $actor, false);

        $this->assertTrue($accessToken->fresh()->revoked);
        $this->assertTrue($refreshToken->fresh()->revoked);
        $this->assertDatabaseCount('user_status_history', 1);

        $service->changeStatusForAdministration($user->fresh(), $actor, true);
        $this->assertTrue($accessToken->fresh()->revoked);
        $this->assertTrue($refreshToken->fresh()->revoked);

        $newAccessToken = $user->tokens()->create([
            'id' => 'access-token-two',
            'client_id' => 1,
            'name' => 'test token',
            'scopes' => [],
            'revoked' => false,
            'expires_at' => now()->addHour(),
        ]);
        $newRefreshToken = $newAccessToken->refreshToken()->create([
            'id' => 'refresh-token-two',
            'revoked' => false,
            'expires_at' => now()->addDays(30),
        ]);

        $service->changeStatusForAdministration($user->fresh(), $actor, true);
        $this->assertFalse($newAccessToken->fresh()->revoked);
        $this->assertFalse($newRefreshToken->fresh()->revoked);
        $this->assertDatabaseCount('user_status_history', 2);
    }

    public function test_role_dashboard_requires_the_matching_assigned_role_and_selects_roles_explicitly(): void
    {
        $user = $this->createAdminUser();
        $secondRole = Role::create(['name' => 'user-administrator', 'guard_name' => 'web']);
        $user->assignRole($secondRole);

        $this->actingAs($user)
            ->get('/super-admin/dashboard')
            ->assertOk()
            ->assertSee('Active role');

        $this->get('/user-administrator/dashboard')->assertForbidden();
        $this->post(route('active-role.update'), ['role_id' => $secondRole->id])
            ->assertRedirect('/user-administrator/dashboard');
        $this->get('/user-administrator/dashboard')->assertOk();
        Role::create(['name' => 'restricted-role', 'guard_name' => 'web']);
        $this->get('/restricted-role/dashboard')->assertForbidden();
        $duplicateRoleA = Role::create(['name' => 'duplicate slug', 'guard_name' => 'web']);
        $duplicateRoleB = Role::create(['name' => 'duplicate-slug', 'guard_name' => 'web']);
        $user->assignRole([$duplicateRoleA, $duplicateRoleB]);
        $slugA = AdminDashboardAccess::slugFor($duplicateRoleA);
        $slugB = AdminDashboardAccess::slugFor($duplicateRoleB);
        $this->assertNotSame($slugA, $slugB);
        $this->get(route('role.dashboard', ['roleSlug' => $slugA]))->assertForbidden();
        $this->post(route('active-role.update'), ['role_id' => $duplicateRoleA->id])
            ->assertRedirect(route('role.dashboard', ['roleSlug' => $slugA]));
        $this->get(route('role.dashboard', ['roleSlug' => $slugA]))->assertOk();
        $this->post(route('active-role.update'), ['role_id' => $duplicateRoleB->id])
            ->assertRedirect(route('role.dashboard', ['roleSlug' => $slugB]));
        $this->get(route('role.dashboard', ['roleSlug' => $slugB]))->assertOk();
        $this->get('/unknown-role/dashboard')->assertNotFound();

        $this->get(route('dashboard'))
            ->assertRedirect(route('role.dashboard', ['roleSlug' => $slugB]));
    }

    public function test_role_profile_routes_are_assignment_bound_and_use_the_role_dashboard_layout(): void
    {
        $role = Role::create(['name' => 'profile-administrator', 'guard_name' => 'web']);
        $user = User::factory()->create();
        $user->assignRole($role);
        $otherRole = Role::create(['name' => 'other-administrator', 'guard_name' => 'web']);

        $this->actingAs($user)
            ->get('/profile-administrator/profile')
            ->assertOk()
            ->assertSee('Workspace')
            ->assertSee('Account')
            ->assertSee($user->email)
            ->assertSee('href="'.route('role.twofactor.setup', ['roleSlug' => 'profile-administrator']).'"', false);

        $this->get('/profile')
            ->assertStatus(307)
            ->assertRedirect('/profile-administrator/profile');

        $this->patch('/profile-administrator/profile', [
            'name' => 'Updated Role Profile',
            'email' => $user->email,
        ])->assertRedirect('/profile-administrator/profile');
        $this->assertSame('Updated Role Profile', $user->fresh()->name);

        $this->get('/other-administrator/profile')->assertForbidden();
    }

    public function test_super_admin_and_staff_management_pages_use_their_role_prefixes(): void
    {
        $superAdmin = $this->createAdminUser();
        $superAdminRoute = fn (string $name, array $parameters = []): string => $this->roleRoute(
            "role.{$name}",
            'super-admin',
            $parameters
        );

        $this->actingAs($superAdmin)
            ->get('/super-admin/dashboard')
            ->assertOk()
            ->assertSee('href="'.$superAdminRoute('users.index').'"', false)
            ->assertSee('href="'.$superAdminRoute('roles.index').'"', false)
            ->assertSee('href="'.$superAdminRoute('permissions.index').'"', false);

        $this->get($superAdminRoute('users.index'))->assertOk();
        $this->get($superAdminRoute('roles.index'))->assertOk();
        $this->get($superAdminRoute('permissions.index'))->assertOk();
        $this->get('/roles')->assertStatus(307)->assertRedirect('/super-admin/roles');

        $manageUsers = Permission::query()
            ->where('name', 'manage users')
            ->where('guard_name', 'web')
            ->firstOrFail();
        $staffRole = Role::create(['name' => 'staff', 'guard_name' => 'web']);
        $staffRole->givePermissionTo($manageUsers);
        $staff = User::factory()->create();
        $staff->assignRole($staffRole);
        Role::create(['name' => 'another-role', 'guard_name' => 'web']);

        $this->actingAs($staff)
            ->get('/staff/users')
            ->assertOk()
            ->assertSee('href="'.$this->roleRoute('role.users.index', 'staff').'"', false);

        $this->get('/another-role/users')->assertForbidden();
    }

    public function test_live_tables_search_and_combine_the_supported_filters(): void
    {
        $manager = $this->createUserManager();
        $role = Role::create(['name' => 'support-operator', 'guard_name' => 'web']);
        $matched = User::factory()->create([
            'name' => 'Jordan Searchable',
            'email' => 'jordan.searchable@example.com',
            'email_verified_at' => now(),
        ]);
        $matched->assignRole($role);
        $alsoMatched = User::factory()->create([
            'name' => 'Avery Searchable',
            'email' => 'aaron.searchable@example.com',
            'email_verified_at' => now(),
        ]);
        $alsoMatched->assignRole($role);
        User::factory()->create([
            'name' => 'Jordan Unverified',
            'email' => 'jordan.unverified@example.com',
            'email_verified_at' => null,
        ]);

        $this->actingAs($manager)
            ->get($this->roleRoute('role.users.index', 'user-manager', [
                'search' => 'support',
                'role' => $role->id,
                'verified' => 'verified',
                'sort' => 'email',
                'direction' => 'asc',
            ]), ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk()
            ->assertSeeInOrder(['aaron.searchable@example.com', 'jordan.searchable@example.com'])
            ->assertSee('jordan.searchable@example.com')
            ->assertDontSee('jordan.unverified@example.com')
            ->assertSee('Showing 1–2 of 2');
    }

    public function test_role_and_permission_tables_support_ajax_search_and_sorting(): void
    {
        $roleAdmin = $this->createRoleManager();
        Role::create(['name' => 'editor-role', 'guard_name' => 'web']);
        Role::create(['name' => 'editor-alpha', 'guard_name' => 'web']);
        Permission::create(['name' => 'users.export', 'guard_name' => 'web']);
        Permission::create(['name' => 'users.import', 'guard_name' => 'web']);

        $this->actingAs($roleAdmin)
            ->get($this->roleRoute('role.roles.index', 'role-manager', ['search' => 'editor', 'sort' => 'name', 'direction' => 'desc']), [
                'X-Requested-With' => 'XMLHttpRequest',
            ])
            ->assertOk()
            ->assertSeeInOrder(['editor-role', 'editor-alpha'])
            ->assertDontSee('user-manager');

        $permissionAdmin = $this->createPermissionManager();
        $this->actingAs($permissionAdmin)
            ->get($this->roleRoute('role.permissions.index', 'permission-manager', ['search' => 'users.', 'sort' => 'name', 'direction' => 'desc']), [
                'X-Requested-With' => 'XMLHttpRequest',
            ])
            ->assertOk()
            ->assertSeeInOrder(['users.import', 'users.export'])
            ->assertDontSee('roles.manage');
    }

    public function test_user_listing_query_count_does_not_grow_with_result_count(): void
    {
        $manager = $this->createUserManager();
        User::factory()->create(['email' => 'one.result@example.com']);
        foreach (range(1, 18) as $index) {
            User::factory()->create(['email' => "batch{$index}@example.com"]);
        }

        $this->actingAs($manager)
            ->get($this->roleRoute('role.users.index', 'user-manager', ['search' => 'warmup']), ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk();

        $selectCount = 0;
        DB::listen(function (QueryExecuted $query) use (&$selectCount): void {
            if (str_starts_with(strtolower(ltrim($query->sql)), 'select')) {
                $selectCount++;
            }
        });

        $this->actingAs($manager)
            ->get($this->roleRoute('role.users.index', 'user-manager', ['search' => 'one.result']), ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk();
        $singleResultQueryCount = $selectCount;

        $selectCount = 0;
        $this->get($this->roleRoute('role.users.index', 'user-manager', ['search' => 'batch']), ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk();

        $this->assertLessThanOrEqual(1, abs($singleResultQueryCount - $selectCount));

        $this->get($this->roleRoute('role.users.index', 'user-manager', ['search' => 'batch', 'page' => 2]), [
            'X-Requested-With' => 'XMLHttpRequest',
        ])
            ->assertOk()
            ->assertSee('Showing 16–18 of 18');
    }

    private function createUserManager(): User
    {
        $permission = Permission::create([
            'name' => 'manage users',
            'guard_name' => 'web',
        ]);
        $role = Role::create([
            'name' => 'user-manager',
            'guard_name' => 'web',
        ]);
        $role->givePermissionTo($permission);

        $manager = User::factory()->create();
        $manager->assignRole($role);

        return $manager;
    }

    private function createRoleManager(): User
    {
        $permission = Permission::create(['name' => 'manage roles', 'guard_name' => 'web']);
        $role = Role::create(['name' => 'role-manager', 'guard_name' => 'web']);
        $role->givePermissionTo($permission);
        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }

    private function createPermissionManager(): User
    {
        $permission = Permission::create(['name' => 'manage permissions', 'guard_name' => 'web']);
        $role = Role::create(['name' => 'permission-manager', 'guard_name' => 'web']);
        $role->givePermissionTo($permission);
        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }

    private function createAdminUser(): User
    {
        $permissions = collect([
            'manage users',
            'manage roles',
            'manage permissions',
        ])->map(fn (string $name) => Permission::create([
            'name' => $name,
            'guard_name' => 'web',
        ]));
        $role = Role::create(['name' => 'super-admin', 'guard_name' => 'web']);
        $role->syncPermissions($permissions);
        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }
}
