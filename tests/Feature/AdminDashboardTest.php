<?php

namespace Tests\Feature;

use App\Models\Address;
use App\Models\Appointment;
use App\Models\AppointmentAssignment;
use App\Models\Contract;
use App\Models\Country;
use App\Models\Deal;
use App\Models\District;
use App\Models\Inquiry;
use App\Models\InquiryAssignment;
use App\Models\Permission;
use App\Models\Property;
use App\Models\PropertyAssignment;
use App\Models\PropertyCategory;
use App\Models\PropertyListing;
use App\Models\PropertyOwner;
use App\Models\Role;
use App\Models\State;
use App\Models\Township;
use App\Models\User;
use App\Models\Ward;
use App\Services\users as UserManagementService;
use App\Support\AdminDashboardAccess;
use App\Support\CustomerRole;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_root_renders_the_public_homepage_for_guests_and_regular_users(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertViewIs('home')
            ->assertSee('Contemporary Architectural Real Estate')
            ->assertSee('Sign In');

        $user = User::factory()->create();
        $this->actingAs($user)
            ->get('/')
            ->assertOk()
            ->assertViewIs('home')
            ->assertSee('My Account');
        $this->get(route('dashboard'))->assertForbidden();
    }

    public function test_root_redirects_admins_to_their_role_dashboard(): void
    {
        $role = Role::create(['name' => 'Admin', 'guard_name' => 'web']);
        $user = User::factory()->create();
        $user->assignRole($role);

        $this->actingAs($user)
            ->get('/')
            ->assertRedirect(route('role.dashboard', [
                'roleSlug' => AdminDashboardAccess::slugFor($role),
            ]));
    }

    public function test_root_redirects_agents_to_their_role_dashboard(): void
    {
        $role = Role::create(['name' => 'Agent', 'guard_name' => 'web']);
        $user = User::factory()->create();
        $user->assignRole($role);

        $this->actingAs($user)
            ->get('/')
            ->assertRedirect(route('role.dashboard', [
                'roleSlug' => AdminDashboardAccess::slugFor($role),
            ]));
    }

    public function test_root_keeps_customers_on_the_public_homepage(): void
    {
        $role = CustomerRole::ensureExists();
        $user = User::factory()->create();
        $user->assignRole($role);

        $this->actingAs($user)
            ->get('/')
            ->assertOk()
            ->assertViewIs('home');
    }

    public function test_root_sends_a_stale_active_role_to_recovery(): void
    {
        $agentRole = Role::create(['name' => 'Agent', 'guard_name' => 'web']);
        $staleAdminRole = Role::create(['name' => 'Admin', 'guard_name' => 'web']);
        $user = User::factory()->create();
        $user->assignRole($agentRole);

        $this->actingAs($user)
            ->withSession(['active_role_id' => $staleAdminRole->id])
            ->get('/')
            ->assertRedirect(route('active-role.recovery'));
    }

    public function test_dashboard_renders_database_backed_totals_and_the_recent_registration_panel(): void
    {
        $user = $this->createAdminUser();
        Role::create(['name' => 'editor', 'guard_name' => 'web']);
        Role::create(['name' => 'Agent', 'guard_name' => 'web']);
        Role::create(['name' => CustomerRole::NAME, 'guard_name' => 'web']);
        Role::create(['name' => 'super-admin', 'guard_name' => 'web']);
        Role::create(['name' => 'user-administrator', 'guard_name' => 'web']);
        Role::create(['name' => 'role-administrator', 'guard_name' => 'web']);
        Role::create(['name' => 'permission-administrator', 'guard_name' => 'web']);
        Permission::create(['name' => 'content.edit', 'guard_name' => 'web']);
        $registeredUser = User::factory()->create();

        $this->actingAs($user)
            ->get(route('role.dashboard', ['roleSlug' => 'admin']))
            ->assertOk()
            ->assertSee('Total users')
            ->assertSee('Verified accounts')
            ->assertSee('Roles')
            ->assertViewHas('stats', function (array $stats): bool {
                $statsByLabel = collect($stats)->keyBy('label');

                return ($statsByLabel['Roles']['value'] ?? null) === 3
                    && ! isset($statsByLabel['Permissions']);
            })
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

        foreach (['ADMIN'] as $roleName) {
            $role = new Role;
            $role->name = $roleName;

            $this->assertTrue(AdminDashboardAccess::isAdminDashboardRole($role));
        }

        foreach (['Admin'] as $roleName) {
            $adminRole = Role::create(['name' => $roleName, 'guard_name' => 'web']);
            $adminRole->syncPermissions($adminPermissions);
            $admin = User::factory()->create();
            $admin->assignRole($adminRole);

            $this->actingAs($admin)
                ->get(route('role.dashboard', ['roleSlug' => AdminDashboardAccess::slugFor($adminRole)]))
                ->assertOk()
                ->assertViewIs('admin.admin_dashboard')
                ->assertSee('Welcome back, '.$admin->name)
                ->assertSee('Executive Suite')
                ->assertSee('Agency overview')
                ->assertSee('Property Status')
                ->assertSee('Workflow')
                ->assertSee('Administration')
                ->assertSee('data-kpi-group="admin-primary"', false)
                ->assertSee('data-kpi-group="admin-property-status"', false)
                ->assertSee('data-kpi-group="admin-workflow"', false)
                ->assertSee('data-kpi-group="admin-administration"', false)
                ->assertDontSee('cdn.tailwindcss.com', false)
                ->assertSee('Recent Property Submissions')
                ->assertSee('Recent registrations')
                ->assertSee('Recent Inquiries')
                ->assertDontSee('aria-label="Breadcrumb"', false)
                ->assertSee('No inquiries yet.')
                ->assertDontSee('Pending Customer Inquiry');
        }

        $agentRole = Role::create(['name' => 'Agent', 'guard_name' => 'web']);
        $agentRole->givePermissionTo($adminPermissions->firstWhere('name', 'manage users'));
        $agent = User::factory()->create();
        $agent->assignRole($agentRole);

        $this->actingAs($agent)
            ->withSession(['active_role_id' => $agentRole->id])
            ->get(route('role.dashboard', ['roleSlug' => 'agent']))
            ->assertOk()
            ->assertViewIs('dashboard')
            ->assertSee('My Properties')
            ->assertSee('Total users')
            ->assertSee('Verified accounts')
            ->assertSee('data-kpi-group="agent-administration"', false)
            ->assertDontSee('Roles')
            ->assertDontSee('Permissions')
            ->assertDontSee('aria-label="Breadcrumb"', false)
            ->assertDontSee('Agent Workspace')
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

    public function test_generic_dashboard_is_forbidden_for_agents_and_redirects_admins(): void
    {
        $agentRole = Role::create(['name' => 'Agent', 'guard_name' => 'web']);
        $agent = User::factory()->create();
        $agent->assignRole($agentRole);
        $this->assertSame(0, $agentRole->permissions()->count());

        $this->actingAs($agent)
            ->withSession(['active_role_id' => $agentRole->id])
            ->get(route('dashboard'))
            ->assertForbidden();

        $adminRole = Role::create(['name' => 'Admin', 'guard_name' => 'web']);
        $admin = User::factory()->create();
        $admin->assignRole($adminRole);
        $this->assertSame(0, $adminRole->permissions()->count());

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->get(route('dashboard'))
            ->assertRedirect('/admin/dashboard');
    }

    public function test_dashboard_property_visibility_uses_the_active_role_permission(): void
    {
        $manageSystem = Permission::create([
            'name' => AdminDashboardAccess::SYSTEM_ADMIN_PERMISSION,
            'guard_name' => 'web',
        ]);
        $adminRole = Role::create(['name' => 'Admin', 'guard_name' => 'web']);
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
            ->get(route('role.dashboard', ['roleSlug' => 'admin']))
            ->assertOk()
            ->assertViewHas('showRecentProperties', true);

        $this->assertGreaterThan(0, $propertyQueries);
    }

    public function test_user_management_requires_its_permission_and_assigns_roles(): void
    {
        $manager = $this->createUserManager();
        Role::create(['name' => 'Admin', 'guard_name' => 'web']);
        $role = Role::create(['name' => 'editor', 'guard_name' => 'web']);

        $this->actingAs(User::factory()->create())
            ->get($this->roleRoute('role.users.index', 'admin'))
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

    public function test_user_management_shows_active_agent_property_count_and_account_source_in_details(): void
    {
        $admin = $this->createAdminUser();
        $agent = User::factory()->create(['account_source' => 'google']);
        $agentRole = Role::create(['name' => 'Agent', 'guard_name' => 'web']);
        $agent->assignRole($agentRole);
        $otherAgent = User::factory()->create();
        $otherAgent->assignRole($agentRole);

        foreach (range(1, 2) as $index) {
            $property = $this->createPropertyFixture('approved');
            PropertyAssignment::query()->create([
                'property_id' => $property->id,
                'agent_id' => $agent->id,
                'assigned_by' => $admin->id,
                'assigned_at' => now(),
            ]);
        }

        $transferredProperty = $this->createPropertyFixture('approved');
        PropertyAssignment::query()->create([
            'property_id' => $transferredProperty->id,
            'agent_id' => $agent->id,
            'assigned_by' => $admin->id,
            'assigned_at' => now()->subDay(),
            'unassigned_at' => now(),
        ]);
        PropertyAssignment::query()->create([
            'property_id' => $transferredProperty->id,
            'agent_id' => $otherAgent->id,
            'assigned_by' => $admin->id,
            'assigned_at' => now(),
        ]);

        $response = $this->actingAs($admin)
            ->get(route('role.user-management', ['roleSlug' => 'admin']))
            ->assertOk()
            ->assertSee('Property Count')
            ->assertSee('Account Source');

        $listedAgent = $response->viewData('users')
            ->getCollection()
            ->firstWhere('id', $agent->id);
        $this->assertNotNull($listedAgent);
        $this->assertSame(2, (int) $listedAgent->assigned_properties_count);

        preg_match('/<thead\b.*?<\/thead>/s', $response->getContent(), $tableHeader);
        $this->assertArrayHasKey(0, $tableHeader);
        $this->assertStringNotContainsString('Account Source', $tableHeader[0]);
        $this->assertStringContainsString('>Google</dd>', $response->getContent());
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
        $user = $this->createAdminUser('Admin');
        $agentRole = Role::create(['name' => 'Agent', 'guard_name' => 'web']);
        $user->assignRole($agentRole);

        $this->actingAs($user)
            ->get('/admin/dashboard')
            ->assertOk()
            ->assertSee('Active role');

        $this->get('/agent/dashboard')->assertForbidden();
        $this->post(route('active-role.update'), ['role_id' => $agentRole->id])
            ->assertRedirect('/agent/dashboard');
        $this->get('/agent/dashboard')->assertOk();
        $this->get('/unknown-role/dashboard')->assertNotFound();

        $this->get(route('dashboard'))->assertForbidden();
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

    public function test_admin_sidebar_links_to_role_scoped_user_management(): void
    {
        $admin = $this->createAdminUser('Admin');
        $userManagementRoute = $this->roleRoute('role.user-management', 'admin');

        $this->actingAs($admin)
            ->get('/admin/dashboard')
            ->assertOk()
            ->assertSee('href="'.$userManagementRoute.'"', false);

        $this->get($userManagementRoute)->assertOk();
    }

    public function test_user_management_role_filter_only_lists_admin_agent_and_customer(): void
    {
        $admin = $this->createAdminUser();

        foreach ([
            'Agent',
            CustomerRole::NAME,
            'super-admin',
            'user-administrator',
            'role-administrator',
            'permission-administrator',
        ] as $roleName) {
            Role::create(['name' => $roleName, 'guard_name' => 'web']);
        }

        $content = $this->actingAs($admin)
            ->get(route('role.user-management', ['roleSlug' => 'admin']))
            ->assertOk()
            ->getContent();

        foreach (['gold', 'amber', 'sky', 'violet', 'emerald', 'rose'] as $tone) {
            $this->assertStringContainsString('data-user-kpi-tone="'.$tone.'"', $content);
        }

        preg_match('/<select\b[^>]*\bid="roleFilter"[^>]*>(.*?)<\/select>/s', $content, $roleFilter);
        $this->assertArrayHasKey(1, $roleFilter);

        foreach (['Admin', 'Agent', CustomerRole::NAME] as $roleName) {
            $this->assertStringContainsString('>'.\Illuminate\Support\Str::headline($roleName).'</option>', $roleFilter[1]);
        }

        foreach (['Super Admin', 'User Administrator', 'Role Administrator', 'Permission Administrator'] as $roleName) {
            $this->assertStringNotContainsString($roleName, $roleFilter[1]);
        }
    }

    public function test_customer_can_be_assigned_as_agent_from_user_management(): void
    {
        $admin = $this->createAdminUser('Admin');
        $customerRole = Role::create(['name' => CustomerRole::NAME, 'guard_name' => 'web']);
        $otherRole = Role::create(['name' => 'Other role', 'guard_name' => 'web']);
        Role::create(['name' => 'Agent', 'guard_name' => 'web']);
        $customer = User::factory()->create();
        $customer->syncRoles([$customerRole, $otherRole]);

        $route = $this->roleRoute('role.users.assign-agent', 'admin', ['user' => $customer]);

        $this->actingAs($admin)
            ->get($this->roleRoute('role.user-management', 'admin'))
            ->assertOk()
            ->assertSee('aria-label="Assign as Agent"', false);

        $this->post($route)
            ->assertRedirect();

        $this->assertTrue($customer->fresh()->hasRole('Agent', 'web'));
        $this->assertFalse($customer->fresh()->hasRole(CustomerRole::NAME, 'web'));
        $this->assertTrue($customer->fresh()->hasRole('Other role', 'web'));
    }

    public function test_user_manager_cannot_assign_agent_role_with_unheld_permissions(): void
    {
        $manager = $this->createUserManager();
        $customerRole = Role::create(['name' => CustomerRole::NAME, 'guard_name' => 'web']);
        $agentRole = Role::create(['name' => 'Agent', 'guard_name' => 'web']);
        $agentRole->givePermissionTo(Permission::create([
            'name' => 'manage roles',
            'guard_name' => 'web',
        ]));
        $customer = User::factory()->create();
        $customer->assignRole($customerRole);

        $this->actingAs($manager)
            ->get($this->roleRoute('role.user-management', 'user-manager'))
            ->assertOk()
            ->assertDontSee('aria-label="Assign as Agent"', false);

        $this->post($this->roleRoute('role.users.assign-agent', 'user-manager', ['user' => $customer]))
            ->assertSessionHasErrors('role');

        $this->assertTrue($customer->fresh()->hasRole(CustomerRole::NAME, 'web'));
        $this->assertFalse($customer->fresh()->hasRole('Agent', 'web'));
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
            ->withSession([
                'active_role_id' => $permissionAdmin->roles()->where('guard_name', 'web')->value('roles.id'),
            ])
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

    public function test_admin_dashboard_renders_database_backed_recent_inquiries(): void
    {
        $admin = $this->createAdminUser();
        $agent = User::factory()->create(['name' => 'Assigned Agent Name']);
        $customer = User::factory()->create(['name' => 'Genuine Customer Name']);
        $inquiry = $this->createInquiry($customer, [
            'status' => 'in_progress',
        ], 'Genuine Property Title');

        InquiryAssignment::create([
            'inquiry_id' => $inquiry->id,
            'agent_id' => $agent->id,
            'assigned_by' => $admin->id,
            'assigned_at' => now(),
        ]);

        $response = $this->actingAs($admin)->get('/admin/dashboard');

        $response->assertOk()
            ->assertSee('Genuine Customer Name')
            ->assertSee('Genuine Property Title')
            ->assertSee('Assigned Agent Name')
            ->assertSee('In Progress')
            ->assertSee('Total Inquiries')
            ->assertSee('Open Inquiries')
            ->assertDontSee('Customer #412')
            ->assertDontSee('Oakridge Manor Residence');

        $response->assertViewHas('recentInquiries', function ($inquiries) use ($inquiry): bool {
            return $inquiries->count() === 1
                && $inquiries->first()->is($inquiry);
        })->assertViewHas('inquiryStatistics', function (array $statistics): bool {
            return $statistics['total_inquiries'] === 1
                && $statistics['open_inquiries'] === 1
                && $statistics['closed_inquiries'] === 0;
        });
    }

    public function test_admin_dashboard_renders_database_backed_upcoming_appointments(): void
    {
        $admin = $this->createAdminUser('Admin', ['manage appointments']);
        $agent = User::factory()->create(['name' => 'Appointment Agent Name']);
        $customer = User::factory()->create(['name' => 'Appointment Customer Name']);
        $inquiry = $this->createInquiry($customer, [], 'Appointment Property Title');

        $upcoming = Appointment::create([
            'inquiry_id' => $inquiry->id,
            'appointment_type' => 'property_viewing',
            'scheduled_at' => now()->addDays(2)->setTime(10, 0),
            'duration_minutes' => 60,
            'status' => 'confirmed',
            'location' => 'Main entrance',
            'created_by' => $admin->id,
        ]);

        AppointmentAssignment::create([
            'appointment_id' => $upcoming->id,
            'agent_id' => $agent->id,
            'assigned_by' => $admin->id,
            'assigned_at' => now(),
        ]);

        Appointment::create([
            'inquiry_id' => $inquiry->id,
            'appointment_type' => 'consultation',
            'scheduled_at' => now()->subDay(),
            'duration_minutes' => 30,
            'status' => 'completed',
            'location' => 'Office',
            'created_by' => $admin->id,
        ]);

        $response = $this->actingAs($admin)->get('/admin/dashboard');

        $response->assertOk()
            ->assertSee('Appointment Customer Name')
            ->assertSee('Appointment Property Title')
            ->assertSee('Appointment Agent Name')
            ->assertSee('Confirmed')
            ->assertSee($upcoming->fresh()->scheduled_at->format('M d, Y \a\t g:i A'))
            ->assertDontSee('Harborview Penthouse Suite');

        $response->assertViewHas('upcomingAppointments', function ($appointments) use ($upcoming): bool {
            return $appointments->count() === 1
                && $appointments->first()->is($upcoming);
        })->assertViewHas('appointmentStatistics', function ($statistics): bool {
            return (int) $statistics->total_appointments === 2
                && (int) $statistics->upcoming_appointments === 1;
        });
    }

    public function test_admin_dashboard_property_statistics_are_accurate_for_the_active_admin(): void
    {
        $admin = $this->createAdminUser('Admin', [AdminDashboardAccess::SYSTEM_ADMIN_PERMISSION]);

        $pendingProperty = $this->createPropertyFixture('pending');
        $approvedProperty = $this->createPropertyFixture('approved', [
            ['purpose' => 'sale', 'listing_status' => 'available'],
        ]);
        $this->createPropertyFixture('approved', [
            ['purpose' => 'rent', 'listing_status' => 'sold'],
        ]);

        $response = $this->actingAs($admin)->get('/admin/dashboard');

        $response->assertOk()
            ->assertSee('Total Properties')
            ->assertSee('Pending Properties')
            ->assertSee('Approved Properties')
            ->assertSee('Available Listings')
            ->assertSee('data-kpi-group="admin-primary"', false)
            ->assertSee('data-kpi-group="admin-property-status"', false)
            ->assertSee('aria-label="Review property: '.$pendingProperty->title.'"', false)
            ->assertSee('aria-label="View property: '.$approvedProperty->title.'"', false);

        $response->assertViewHas('propertyStatistics', function (array $statistics): bool {
            return $statistics['total_properties'] === 3
                && $statistics['pending_properties'] === 1
                && $statistics['approved_properties'] === 2
                && $statistics['available_listings'] === 1
                && $statistics['closed_listings'] === 1;
        });
    }

    public function test_admin_dashboard_shows_professional_empty_states_instead_of_fabricated_rows(): void
    {
        $admin = $this->createAdminUser('Admin', [
            'manage appointments',
            AdminDashboardAccess::SYSTEM_ADMIN_PERMISSION,
        ]);

        $this->actingAs($admin)
            ->get('/admin/dashboard')
            ->assertOk()
            ->assertSee('No property submissions yet.')
            ->assertSee('No inquiries yet.')
            ->assertSee('No upcoming appointments.')
            ->assertDontSee('Customer #412')
            ->assertDontSee('Harborview Penthouse Suite')
            ->assertDontSee('Cedar Grove Townhouse');
    }

    public function test_admin_dashboard_shortcuts_target_existing_named_routes(): void
    {
        $admin = $this->createAdminUser('Admin', [
            'manage appointments',
            AdminDashboardAccess::SYSTEM_ADMIN_PERMISSION,
        ]);

        $this->actingAs($admin)
            ->get('/admin/dashboard')
            ->assertOk()
            ->assertSee('href="'.route('role.add-property', ['roleSlug' => 'admin']).'"', false)
            ->assertSee('href="'.route('role.users.create', ['roleSlug' => 'admin']).'"', false)
            ->assertSee('href="'.route('role.property-management', ['roleSlug' => 'admin']).'"', false)
            ->assertSee('href="'.route('role.inquiries.index', ['roleSlug' => 'admin']).'"', false)
            ->assertSee('href="'.route('role.appointments.index', ['roleSlug' => 'admin']).'"', false)
            ->assertDontSee('href="#"', false);
    }

    public function test_admin_can_create_property_category_from_property_management(): void
    {
        $admin = $this->createAdminUser('Admin');
        Role::create(['name' => 'Agent', 'guard_name' => 'web']);

        $this->actingAs($admin)
            ->get($this->roleRoute('role.property-management', 'admin'))
            ->assertOk()
            ->assertDontSee('Admin Operations')
            ->assertSee('Add Property Category')
            ->assertSee('id="confirmDialogModal"', false)
            ->assertSee('!bg-white', false)
            ->assertSee('style="background-color: #fff !important; border-color: #e2e8f0 !important;"', false);

        $this->post(route('property-categories.store'), [
            'name' => 'Country Estate',
            'description' => 'Large residential estates.',
        ])->assertRedirect()->assertSessionHas('success');

        $this->assertDatabaseHas('property_categories', [
            'name' => 'Country Estate',
            'slug' => 'country-estate',
            'description' => 'Large residential estates.',
            'is_active' => true,
        ]);
    }

    public function test_agent_cannot_create_property_category(): void
    {
        $agentRole = Role::create(['name' => 'Agent', 'guard_name' => 'web']);
        $agent = User::factory()->create();
        $agent->assignRole($agentRole);

        $this->actingAs($agent)
            ->withSession(['active_role_id' => $agentRole->id])
            ->post(route('property-categories.store'), [
                'name' => 'Restricted Category',
            ])
            ->assertForbidden();

        $this->assertDatabaseMissing('property_categories', [
            'name' => 'Restricted Category',
        ]);
    }

    public function test_admin_dashboard_hides_modules_the_active_admin_cannot_access(): void
    {
        $admin = $this->createAdminUser();

        $response = $this->actingAs($admin)->get('/admin/dashboard');

        $response->assertOk()
            ->assertDontSee('Total Properties')
            ->assertDontSee('No property submissions yet.')
            ->assertDontSee('No upcoming appointments.')
            ->assertViewHas('canViewAdminProperties', false)
            ->assertViewHas('propertyStatistics', null)
            ->assertViewHas('showRecentProperties', false)
            ->assertViewHas('recentProperties', fn ($properties) => $properties->isEmpty())
            ->assertViewHas('canViewAppointments', false)
            ->assertViewHas('appointmentStatistics', null)
            ->assertViewHas('canViewContracts', false)
            ->assertViewHas('contractStatistics', null);
    }

    public function test_admin_dashboard_displays_database_backed_deal_and_contract_counts(): void
    {
        $admin = $this->createAdminUser('Admin', ['manage contracts']);
        $agent = User::factory()->create();
        $customer = User::factory()->create();
        $inquiry = $this->createInquiry($customer);

        $deal = Deal::create([
            'inquiry_id' => $inquiry->id,
            'agent_id' => $agent->id,
            'agreed_amount' => 500000,
            'currency' => 'MMK',
            'status' => 'pending',
        ]);

        Contract::create([
            'deal_id' => $deal->id,
            'contract_number' => 'DASH-CONTRACT-'.Str::upper(Str::random(6)),
            'contract_type' => 'sale',
            'status' => 'draft',
        ]);

        $response = $this->actingAs($admin)->get('/admin/dashboard');

        $response->assertOk()
            ->assertSee('Deals')
            ->assertSee('Contracts')
            ->assertViewHas('dealStatistics', fn ($statistics): bool => (int) $statistics->total_deals === 1)
            ->assertViewHas('contractStatistics', fn ($statistics): bool => (int) $statistics->total_contracts === 1);
    }

    /**
     * @param array<int, array<string, mixed>> $listings
     */
    private function createPropertyFixture(string $approvalStatus, array $listings = []): Property
    {
        $suffix = Str::lower(Str::random(8));

        $category = PropertyCategory::create([
            'name' => 'Dashboard Category '.$suffix,
            'slug' => 'dashboard-category-'.$suffix,
            'is_active' => true,
        ]);

        $owner = PropertyOwner::create(['name' => 'Dashboard Owner '.$suffix]);

        $property = Property::create([
            'category_id' => $category->id,
            'owner_id' => $owner->id,
            'created_by' => User::factory()->create()->id,
            'property_code' => 'DASH-'.Str::upper($suffix),
            'title' => 'Dashboard Property '.$suffix,
            'slug' => 'dashboard-property-'.$suffix,
            'address_id' => $this->createAddress()->id,
            'approval_status' => $approvalStatus,
            'reviewed_at' => $approvalStatus === 'approved' ? now() : null,
        ]);

        foreach ($listings as $listing) {
            PropertyListing::create(array_merge([
                'property_id' => $property->id,
                'price' => 100000,
                'currency' => 'MMK',
            ], $listing));
        }

        return $property;
    }

    /**
     * @param array<string, mixed> $overrides
     */
    private function createInquiry(
        User $customer,
        array $overrides = [],
        string $propertyTitle = 'Dashboard Test Residence'
    ): Inquiry {
        $suffix = Str::lower(Str::random(8));

        $category = PropertyCategory::create([
            'name' => 'Inquiry Category '.$suffix,
            'slug' => 'inquiry-category-'.$suffix,
            'is_active' => true,
        ]);

        $owner = PropertyOwner::create(['name' => 'Inquiry Owner '.$suffix]);

        $property = Property::create([
            'category_id' => $category->id,
            'owner_id' => $owner->id,
            'created_by' => User::factory()->create()->id,
            'property_code' => 'INQ-'.Str::upper($suffix),
            'title' => $propertyTitle,
            'slug' => 'inquiry-property-'.$suffix,
            'address_id' => $this->createAddress()->id,
            'approval_status' => 'approved',
            'reviewed_at' => now(),
        ]);

        $listing = PropertyListing::create([
            'property_id' => $property->id,
            'purpose' => 'sale',
            'price' => 100000,
            'currency' => 'MMK',
            'listing_status' => 'available',
        ]);

        return Inquiry::create(array_replace([
            'property_listing_id' => $listing->id,
            'customer_id' => $customer->id,
            'subject' => 'Dashboard inquiry '.$suffix,
            'status' => 'new',
            'source' => 'test',
        ], $overrides));
    }

    private function createAddress(): Address
    {
        $suffix = Str::lower(Str::random(8));
        $country = Country::create(['name' => 'Dashboard Country '.$suffix]);
        $state = State::create([
            'country_id' => $country->id,
            'name' => 'Dashboard State '.$suffix,
        ]);
        $district = District::create([
            'state_region_id' => $state->id,
            'name' => 'Dashboard District '.$suffix,
        ]);
        $township = Township::create([
            'district_id' => $district->id,
            'name' => 'Dashboard Township '.$suffix,
        ]);
        $ward = Ward::create([
            'township_id' => $township->id,
            'name' => 'Dashboard Ward '.$suffix,
        ]);

        return Address::create([
            'ward_id' => $ward->id,
            'address_line' => 'Dashboard Avenue '.$suffix,
        ]);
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

    /**
     * @param array<int, string> $extraPermissions
     */
    private function createAdminUser(string $roleName = 'Admin', array $extraPermissions = []): User
    {
        $permissions = collect(array_merge([
            'manage users',
            'manage roles',
            'manage permissions',
        ], $extraPermissions))->unique()->map(fn (string $name) => Permission::create([
            'name' => $name,
            'guard_name' => 'web',
        ]));
        $role = Role::create(['name' => $roleName, 'guard_name' => 'web']);
        $role->syncPermissions($permissions);
        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }
}
