<?php

namespace Tests\Feature\Authorization;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Services\users as UserManagementService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class RolePermissionTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_user_can_have_multiple_roles_and_inherit_their_permissions(): void
    {
        $readPermission = Permission::create([
            'name' => 'content.read',
            'guard_name' => 'web',
        ]);
        $writePermission = Permission::create([
            'name' => 'content.write',
            'guard_name' => 'web',
        ]);

        $reader = Role::create(['name' => 'reader', 'guard_name' => 'web']);
        $writer = Role::create(['name' => 'writer', 'guard_name' => 'web']);
        $reader->givePermissionTo($readPermission, $writePermission);
        $writer->givePermissionTo($writePermission);

        $user = User::factory()->create();
        $user->assignRole($reader, $writer);

        $this->assertCount(2, $reader->permissions);
        $this->assertCount(2, $user->roles);
        $this->assertTrue($user->can('content.read'));
        $this->assertTrue($user->can('content.write'));
    }

    public function test_spatie_permission_middleware_allows_granted_access_and_denies_others(): void
    {
        $user = User::factory()->create();
        $role = Role::create(['name' => 'permission-manager', 'guard_name' => 'web']);

        $this->actingAs($user)
            ->get($this->roleRoute('role.permissions.index', 'permission-manager'))
            ->assertForbidden();

        $permission = Permission::create([
            'name' => 'manage permissions',
            'guard_name' => 'web',
        ]);
        $role->givePermissionTo($permission);
        $user->assignRole($role);

        $this->get($this->roleRoute('role.permissions.index', 'permission-manager'))->assertOk();
        $this->get($this->roleRoute('role.permissions.create', 'permission-manager'))->assertOk();

        $permissionToEdit = Permission::create([
            'name' => 'content.review',
            'guard_name' => 'web',
        ]);
        $this->get($this->roleRoute('role.permissions.edit', 'permission-manager', ['permission' => $permissionToEdit]))->assertOk();
    }

    public function test_can_middleware_and_policy_protect_role_management(): void
    {
        $user = User::factory()->create();
        $role = Role::create(['name' => 'role-manager', 'guard_name' => 'web']);

        $this->actingAs($user)
            ->get($this->roleRoute('role.roles.index', 'role-manager'))
            ->assertForbidden();

        $permission = Permission::create([
            'name' => 'manage roles',
            'guard_name' => 'web',
        ]);
        $role->givePermissionTo($permission);
        $user->assignRole($role);

        $this->get($this->roleRoute('role.roles.index', 'role-manager'))->assertOk();
        $this->get($this->roleRoute('role.roles.create', 'role-manager'))->assertOk();
    }

    public function test_role_management_creates_and_syncs_permissions(): void
    {
        $manageRoles = Permission::create([
            'name' => 'manage roles',
            'guard_name' => 'web',
        ]);
        $contentPermission = Permission::create([
            'name' => 'content.publish',
            'guard_name' => 'web',
        ]);
        $managerRole = Role::create(['name' => 'role-manager', 'guard_name' => 'web']);
        $managerRole->givePermissionTo($manageRoles, $contentPermission);
        $user = User::factory()->create();
        $user->assignRole($managerRole);

        $this->actingAs($user)
            ->post($this->roleRoute('role.roles.store', 'role-manager'), [
                'name' => 'publisher',
                'permissions' => [(string) $contentPermission->id],
            ])
            ->assertRedirect($this->roleRoute('role.roles.index', 'role-manager'));

        $role = Role::query()->where('name', 'publisher')->firstOrFail();
        $this->get($this->roleRoute('role.roles.edit', 'role-manager', ['role' => $role]))->assertOk();
        $this->assertTrue($role->hasPermissionTo($contentPermission));

        $this->put($this->roleRoute('role.roles.update', 'role-manager', ['role' => $role]), [
            'name' => 'publisher',
            'permissions' => [],
        ])->assertRedirect($this->roleRoute('role.roles.index', 'role-manager'));

        $this->assertCount(0, $role->fresh()->permissions);
    }

    public function test_role_management_rejects_permission_ids_from_another_guard(): void
    {
        $manageRoles = Permission::create(['name' => 'manage roles', 'guard_name' => 'web']);
        $apiPermission = Permission::create(['name' => 'api.manage', 'guard_name' => 'api']);
        $managerRole = Role::create(['name' => 'role-manager', 'guard_name' => 'web']);
        $managerRole->givePermissionTo($manageRoles);
        $manager = User::factory()->create();
        $manager->assignRole($managerRole);

        $this->actingAs($manager)
            ->post($this->roleRoute('role.roles.store', 'role-manager'), [
                'name' => 'invalid-guard-role',
                'permissions' => [(string) $apiPermission->id],
            ])
            ->assertSessionHasErrors('permissions');

        $this->assertDatabaseMissing('roles', [
            'name' => 'invalid-guard-role',
            'guard_name' => 'web',
        ]);
    }

    public function test_role_manager_cannot_grant_a_permission_they_do_not_have(): void
    {
        $manageRoles = Permission::create(['name' => 'manage roles', 'guard_name' => 'web']);
        $manageUsers = Permission::create(['name' => 'manage users', 'guard_name' => 'web']);
        $managerRole = Role::create(['name' => 'role-manager', 'guard_name' => 'web']);
        $managerRole->givePermissionTo($manageRoles);
        $manager = User::factory()->create();
        $manager->assignRole($managerRole);

        $this->actingAs($manager)
            ->post($this->roleRoute('role.roles.store', 'role-manager'), [
                'name' => 'escalated',
                'permissions' => [$manageUsers->id],
            ])
            ->assertSessionHasErrors('permissions');

        $this->assertDatabaseMissing('roles', ['name' => 'escalated', 'guard_name' => 'web']);
    }

    public function test_role_manager_cannot_edit_or_delete_roles_with_unheld_permissions(): void
    {
        $manageRoles = Permission::create(['name' => 'manage roles', 'guard_name' => 'web']);
        $manageUsers = Permission::create(['name' => 'manage users', 'guard_name' => 'web']);
        $managerRole = Role::create(['name' => 'role-manager', 'guard_name' => 'web']);
        $managerRole->givePermissionTo($manageRoles);
        $manager = User::factory()->create();
        $manager->assignRole($managerRole);
        $protectedRole = Role::create(['name' => 'user-manager', 'guard_name' => 'web']);
        $protectedRole->givePermissionTo($manageUsers);

        $this->actingAs($manager)
            ->get($this->roleRoute('role.roles.edit', 'role-manager', ['role' => $protectedRole]))
            ->assertForbidden();
        $this->delete($this->roleRoute('role.roles.destroy', 'role-manager', ['role' => $protectedRole]))
            ->assertForbidden();
        $this->assertDatabaseHas('roles', ['id' => $protectedRole->id]);
    }

    public function test_user_manager_cannot_assign_roles_with_unheld_permissions(): void
    {
        $manageUsers = Permission::create(['name' => 'manage users', 'guard_name' => 'web']);
        $manageRoles = Permission::create(['name' => 'manage roles', 'guard_name' => 'web']);
        $managerRole = Role::create(['name' => 'user-manager', 'guard_name' => 'web']);
        $managerRole->givePermissionTo($manageUsers);
        $manager = User::factory()->create();
        $manager->assignRole($managerRole);
        $elevatedRole = Role::create(['name' => 'role-manager', 'guard_name' => 'web']);
        $elevatedRole->givePermissionTo($manageRoles);

        $this->actingAs($manager)
            ->post($this->roleRoute('role.users.store', 'user-manager'), [
                'name' => 'New Administrator',
                'email' => 'new-admin@example.test',
                'password' => 'password-123',
                'password_confirmation' => 'password-123',
                'roles_present' => '1',
                'roles' => [$elevatedRole->id],
            ])
            ->assertSessionHasErrors('roles');

        $this->assertDatabaseMissing('users', ['email' => 'new-admin@example.test']);
    }

    public function test_user_manager_cannot_update_an_account_with_unheld_permissions(): void
    {
        $manageUsers = Permission::create(['name' => 'manage users', 'guard_name' => 'web']);
        $manageRoles = Permission::create(['name' => 'manage roles', 'guard_name' => 'web']);
        $managerRole = Role::create(['name' => 'user-manager', 'guard_name' => 'web']);
        $managerRole->givePermissionTo($manageUsers);
        $manager = User::factory()->create();
        $manager->assignRole($managerRole);
        $protectedRole = Role::create(['name' => 'role-manager', 'guard_name' => 'web']);
        $protectedRole->givePermissionTo($manageRoles);
        $target = User::factory()->create();
        $target->assignRole($protectedRole);

        $this->actingAs($manager)
            ->get($this->roleRoute('role.users.edit', 'user-manager', ['user' => $target]))
            ->assertForbidden();
        $this->put($this->roleRoute('role.users.update', 'user-manager', ['user' => $target]), [
            'name' => $target->name,
            'email' => $target->email,
            'password' => '',
            'password_confirmation' => '',
            'roles_present' => '1',
            'roles' => [],
        ])->assertForbidden();
    }

    public function test_user_role_assignment_uses_the_active_role_and_switching_roles_allows_authorized_assignment(): void
    {
        $manageUsers = Permission::create(['name' => 'manage users', 'guard_name' => 'web']);
        $assignReports = Permission::create(['name' => 'reports.assign', 'guard_name' => 'web']);

        $userManagerRole = Role::create(['name' => 'user-manager', 'guard_name' => 'web']);
        $userManagerRole->givePermissionTo($manageUsers);
        $elevatedManagerRole = Role::create(['name' => 'user-manager-plus', 'guard_name' => 'web']);
        $elevatedManagerRole->givePermissionTo($manageUsers, $assignReports);
        $elevatedAssignableRole = Role::create(['name' => 'report-operator', 'guard_name' => 'web']);
        $elevatedAssignableRole->givePermissionTo($assignReports);

        $manager = User::factory()->create(['is_active' => true]);
        $manager->assignRole($userManagerRole, $elevatedManagerRole);

        $response = $this->actingAs($manager)
            ->withSession(['active_role_id' => $userManagerRole->id])
            ->get($this->roleRoute('role.users.create', 'user-manager'))
            ->assertOk();

        $this->assertTrue(request()->routeIs('role.users.create'));
        $this->assertSame(
            $userManagerRole->id,
            request()->attributes->get('activeRole')?->id
        );
        $this->assertFalse($manager->can('reports.assign'));
        $response->assertDontSee('Report Operator');

        $this->post($this->roleRoute('role.users.store', 'user-manager'), [
            'name' => 'Restricted Operator',
            'email' => 'restricted-operator@example.test',
            'password' => 'password-123',
            'password_confirmation' => 'password-123',
            'roles_present' => '1',
            'roles' => [$elevatedAssignableRole->id],
        ])->assertSessionHasErrors('roles');

        $this->assertDatabaseMissing('users', ['email' => 'restricted-operator@example.test']);

        $this->post(route('active-role.update'), [
            'role_id' => $elevatedManagerRole->id,
        ])->assertRedirect('/user-manager-plus/dashboard');

        $this->post($this->roleRoute('role.users.store', 'user-manager-plus'), [
            'name' => 'Authorized Operator',
            'email' => 'authorized-operator@example.test',
            'password' => 'password-123',
            'password_confirmation' => 'password-123',
            'roles_present' => '1',
            'roles' => [$elevatedAssignableRole->id],
        ])->assertRedirect($this->roleRoute('role.users.index', 'user-manager-plus'))
            ->assertSessionHasNoErrors();

        $created = User::query()->where('email', 'authorized-operator@example.test')->firstOrFail();
        $this->assertTrue($created->hasRole($elevatedAssignableRole));
    }

    public function test_manager_cannot_modify_a_higher_privilege_account_from_a_lower_active_role(): void
    {
        $manageUsers = Permission::create(['name' => 'manage users', 'guard_name' => 'web']);
        $manageRoles = Permission::create(['name' => 'manage roles', 'guard_name' => 'web']);

        $userManagerRole = Role::create(['name' => 'user-manager', 'guard_name' => 'web']);
        $userManagerRole->givePermissionTo($manageUsers);
        $higherManagerRole = Role::create(['name' => 'role-administrator', 'guard_name' => 'web']);
        $higherManagerRole->givePermissionTo($manageRoles);
        $manager = User::factory()->create(['is_active' => true]);
        $manager->assignRole($userManagerRole, $higherManagerRole);

        $higherPrivilegeUser = User::factory()->create(['is_active' => true]);
        $higherPrivilegeUser->assignRole($higherManagerRole);

        $this->actingAs($manager)
            ->withSession(['active_role_id' => $userManagerRole->id])
            ->get($this->roleRoute('role.users.edit', 'user-manager', [
                'user' => $higherPrivilegeUser,
            ]))
            ->assertForbidden();

        $this->put($this->roleRoute('role.users.update', 'user-manager', [
            'user' => $higherPrivilegeUser,
        ]), [
            'name' => 'Changed Name',
            'email' => $higherPrivilegeUser->email,
            'password' => '',
            'password_confirmation' => '',
            'roles_present' => '1',
            'roles' => [],
        ])->assertForbidden();

        $this->assertDatabaseHas('users', [
            'id' => $higherPrivilegeUser->id,
            'name' => $higherPrivilegeUser->name,
        ]);
    }

    public function test_direct_admin_permissions_are_available_only_in_admin_context(): void
    {
        $manageUsers = Permission::create(['name' => 'manage users', 'guard_name' => 'web']);
        $directGrant = Permission::create(['name' => 'reports.assign', 'guard_name' => 'web']);
        $adminRole = Role::create(['name' => 'Admin', 'guard_name' => 'web']);
        $agentRole = Role::create(['name' => 'Agent', 'guard_name' => 'web']);
        $customerRole = Role::create(['name' => 'Customer', 'guard_name' => 'web']);
        $assignableRole = Role::create(['name' => 'report-operator', 'guard_name' => 'web']);
        $assignableRole->givePermissionTo($directGrant);

        $manager = User::factory()->create(['is_active' => true]);
        $manager->assignRole($adminRole, $agentRole, $customerRole);
        $manager->givePermissionTo($manageUsers, $directGrant);

        $this->actingAs($manager)
            ->withSession(['active_role_id' => $adminRole->id])
            ->post($this->roleRoute('role.users.store', 'admin'), [
                'name' => 'Directly Authorized Operator',
                'email' => 'directly-authorized@example.test',
                'password' => 'password-123',
                'password_confirmation' => 'password-123',
                'roles_present' => '1',
                'roles' => [$assignableRole->id],
            ])
            ->assertRedirect($this->roleRoute('role.users.index', 'admin'))
            ->assertSessionHasNoErrors();

        $created = User::query()->where('email', 'directly-authorized@example.test')->firstOrFail();
        $this->assertTrue($created->hasRole($assignableRole));

        $this->withSession(['active_role_id' => $agentRole->id])
            ->get($this->roleRoute('role.users.index', 'agent'))
            ->assertForbidden();

        $this->withSession(['active_role_id' => $customerRole->id])
            ->get($this->roleRoute('role.users.index', 'customer'))
            ->assertForbidden();
    }

    public function test_stale_role_dashboard_session_redirects_to_role_recovery(): void
    {
        $adminRole = Role::create(['name' => 'Admin', 'guard_name' => 'web']);
        $agentRole = Role::create(['name' => 'Agent', 'guard_name' => 'web']);
        $user = User::factory()->create();
        $user->assignRole($adminRole, $agentRole);

        $this->actingAs($user)
            ->withSession(['active_role_id' => 999999])
            ->get($this->roleRoute('role.dashboard', 'admin'))
            ->assertRedirect(route('active-role.recovery'))
            ->assertSessionMissing('active_role_id');

        $this->get(route('active-role.recovery'))
            ->assertOk()
            ->assertSee('value="'.$adminRole->id.'"', false)
            ->assertSee('value="'.$agentRole->id.'"', false);
    }

    public function test_generic_dashboard_recovers_stale_role_and_switches_only_to_an_assigned_role(): void
    {
        $agentRole = Role::create(['name' => 'Agent', 'guard_name' => 'web']);
        $customerRole = Role::create(['name' => 'Customer', 'guard_name' => 'web']);
        $unassignedAdminRole = Role::create(['name' => 'Admin', 'guard_name' => 'web']);
        $user = User::factory()->create();
        $user->assignRole($agentRole, $customerRole);

        $this->actingAs($user)
            ->withSession(['active_role_id' => $unassignedAdminRole->id])
            ->get(route('dashboard'))
            ->assertRedirect(route('active-role.recovery'))
            ->assertSessionMissing('active_role_id');

        $this->get(route('active-role.recovery'))
            ->assertOk()
            ->assertSee('value="'.$agentRole->id.'"', false)
            ->assertSee('value="'.$customerRole->id.'"', false)
            ->assertDontSee('value="'.$unassignedAdminRole->id.'"', false);

        $this->post(route('active-role.update'), ['role_id' => $agentRole->id])
            ->assertRedirect('/agent/dashboard');

        $this->get('/agent/dashboard')->assertOk();

        $this->post(route('active-role.update'), ['role_id' => $unassignedAdminRole->id])
            ->assertForbidden();
    }

    public function test_inactive_account_cannot_access_active_role_recovery(): void
    {
        $agentRole = Role::create(['name' => 'Agent', 'guard_name' => 'web']);
        $inactiveUser = User::factory()->create(['is_active' => false]);
        $inactiveUser->assignRole($agentRole);

        $this->actingAs($inactiveUser)
            ->get(route('active-role.recovery'))
            ->assertRedirect(route('login'));
    }

    public function test_user_cannot_select_an_unassigned_role_by_session_or_route_slug(): void
    {
        $adminRole = Role::create(['name' => 'Admin', 'guard_name' => 'web']);
        $agentRole = Role::create(['name' => 'Agent', 'guard_name' => 'web']);
        $agent = User::factory()->create();
        $agent->assignRole($agentRole);

        $this->actingAs($agent)
            ->withSession(['active_role_id' => $adminRole->id])
            ->get($this->roleRoute('role.dashboard', 'admin'))
            ->assertForbidden();
    }

    public function test_inactive_admin_account_remains_blocked_with_direct_permission(): void
    {
        $manageUsers = Permission::create(['name' => 'manage users', 'guard_name' => 'web']);
        $adminRole = Role::create(['name' => 'Admin', 'guard_name' => 'web']);
        $inactiveAdmin = User::factory()->create(['is_active' => false]);
        $inactiveAdmin->assignRole($adminRole);
        $inactiveAdmin->givePermissionTo($manageUsers);

        $this->actingAs($inactiveAdmin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->get($this->roleRoute('role.users.index', 'admin'))
            ->assertRedirect(route('login'));
    }

    public function test_role_management_super_admin_bypass_requires_system_permission_in_the_active_role(): void
    {
        $manageRoles = Permission::create(['name' => 'manage roles', 'guard_name' => 'web']);
        $manageSystem = Permission::create(['name' => 'manage system permissions', 'guard_name' => 'web']);
        $unheldPermission = Permission::create(['name' => 'content.publish', 'guard_name' => 'web']);

        $roleManager = Role::create(['name' => 'role-manager', 'guard_name' => 'web']);
        $roleManager->givePermissionTo($manageRoles);
        $superAdminRole = Role::create(['name' => 'super-admin', 'guard_name' => 'web']);
        $superAdminRole->givePermissionTo($manageRoles, $manageSystem);
        $manager = User::factory()->create(['is_active' => true]);
        $manager->assignRole($roleManager, $superAdminRole);

        $this->actingAs($manager)
            ->withSession(['active_role_id' => $roleManager->id])
            ->post($this->roleRoute('role.roles.store', 'role-manager'), [
                'name' => 'restricted-role',
                'permissions' => [$unheldPermission->id],
            ])
            ->assertSessionHasErrors('permissions');

        $this->assertDatabaseMissing('roles', [
            'name' => 'restricted-role',
            'guard_name' => 'web',
        ]);

        $this->post(route('active-role.update'), [
            'role_id' => $superAdminRole->id,
        ])->assertRedirect('/super-admin/dashboard');

        $this->post($this->roleRoute('role.roles.store', 'super-admin'), [
            'name' => 'authorized-role',
            'permissions' => [$unheldPermission->id],
        ])->assertRedirect($this->roleRoute('role.roles.index', 'super-admin'))
            ->assertSessionHasNoErrors();

        $createdRole = Role::query()->where('name', 'authorized-role')->firstOrFail();
        $this->assertTrue($createdRole->hasPermissionTo($unheldPermission));
    }

    public function test_last_active_super_admin_cannot_be_deactivated(): void
    {
        $manageUsers = Permission::create(['name' => 'manage users', 'guard_name' => 'web']);
        $manageSystem = Permission::create(['name' => 'manage system permissions', 'guard_name' => 'web']);
        $superAdminRole = Role::create(['name' => 'super-admin', 'guard_name' => 'web']);
        $superAdminRole->givePermissionTo($manageUsers, $manageSystem);
        $superAdmin = User::factory()->create(['is_active' => true]);
        $superAdmin->assignRole($superAdminRole);

        try {
            app(UserManagementService::class)
                ->changeStatusForAdministration($superAdmin, User::factory()->create(), false);
            $this->fail('The last active Super Admin should not be deactivated.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('status', $exception->errors());
        }

        $this->assertTrue($superAdmin->fresh()->is_active);
        $this->assertDatabaseCount('user_status_history', 0);
    }

    public function test_last_active_super_admin_capability_cannot_be_removed_or_role_deleted(): void
    {
        $manageRoles = Permission::create(['name' => 'manage roles', 'guard_name' => 'web']);
        $manageSystem = Permission::create(['name' => 'manage system permissions', 'guard_name' => 'web']);
        $adminRole = Role::create(['name' => 'super-admin', 'guard_name' => 'web']);
        $adminRole->givePermissionTo($manageRoles, $manageSystem);
        $admin = User::factory()->create(['is_active' => true]);
        $admin->assignRole($adminRole);

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->put($this->roleRoute('role.roles.update', 'super-admin', ['role' => $adminRole]), [
                'name' => 'super-admin',
                'permissions' => [$manageRoles->id],
            ])
            ->assertSessionHasErrors('permissions');

        $this->assertTrue($adminRole->fresh()->hasPermissionTo($manageSystem));

        $this->delete($this->roleRoute('role.roles.destroy', 'super-admin', ['role' => $adminRole]))
            ->assertSessionHasErrors('role');

        $this->assertDatabaseHas('roles', ['id' => $adminRole->id]);
        $this->assertTrue($admin->fresh()->can('manage system permissions'));
    }

    public function test_role_capability_changes_are_allowed_when_another_active_direct_admin_remains(): void
    {
        $manageRoles = Permission::create(['name' => 'manage roles', 'guard_name' => 'web']);
        $manageSystem = Permission::create(['name' => 'manage system permissions', 'guard_name' => 'web']);
        $actorRole = Role::create(['name' => 'Admin', 'guard_name' => 'web']);
        $actorRole->givePermissionTo($manageRoles);
        $actor = User::factory()->create(['is_active' => true]);
        $actor->assignRole($actorRole);
        $actor->givePermissionTo($manageSystem);

        $targetRole = Role::create(['name' => 'secondary-admin', 'guard_name' => 'web']);
        $targetRole->givePermissionTo($manageSystem);
        $target = User::factory()->create(['is_active' => true]);
        $target->assignRole($targetRole);

        $this->actingAs($actor)
            ->withSession(['active_role_id' => $actorRole->id])
            ->put($this->roleRoute('role.roles.update', 'admin', ['role' => $targetRole]), [
                'name' => 'secondary-admin',
                'permissions' => [],
            ])
            ->assertRedirect($this->roleRoute('role.roles.index', 'admin'))
            ->assertSessionHasNoErrors();

        $this->assertFalse($targetRole->fresh()->hasPermissionTo($manageSystem));
        $this->assertFalse(
            $target->fresh()->roles()
                ->whereHas('permissions', fn ($query) => $query
                    ->where('permissions.id', $manageSystem->id))
                ->exists()
        );
        $this->assertTrue($actor->fresh()->hasDirectPermission($manageSystem));

        $deletableRole = Role::create(['name' => 'additional-admin', 'guard_name' => 'web']);
        $deletableRole->givePermissionTo($manageSystem);
        $roleHolder = User::factory()->create(['is_active' => true]);
        $roleHolder->assignRole($deletableRole);

        $this->delete($this->roleRoute('role.roles.destroy', 'admin', ['role' => $deletableRole]))
            ->assertRedirect($this->roleRoute('role.roles.index', 'admin'))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseMissing('roles', ['id' => $deletableRole->id]);
        $this->assertTrue($actor->fresh()->hasDirectPermission($manageSystem));
    }

    public function test_system_admin_permission_cannot_be_deleted_or_renamed_away(): void
    {
        $managePermissions = Permission::create(['name' => 'manage permissions', 'guard_name' => 'web']);
        $manageSystem = Permission::create(['name' => 'manage system permissions', 'guard_name' => 'web']);
        $adminRole = Role::create(['name' => 'super-admin', 'guard_name' => 'web']);
        $adminRole->givePermissionTo($managePermissions, $manageSystem);
        $admin = User::factory()->create(['is_active' => true]);
        $admin->assignRole($adminRole);

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->delete($this->roleRoute('role.permissions.destroy', 'super-admin', [
                'permission' => $manageSystem,
            ]))
            ->assertSessionHasErrors('permissions');

        $this->assertDatabaseHas('permissions', [
            'id' => $manageSystem->id,
            'name' => 'manage system permissions',
        ]);

        $this->put($this->roleRoute('role.permissions.update', 'super-admin', [
            'permission' => $manageSystem,
        ]), [
            'name' => 'manage system administration',
        ])->assertSessionHasErrors('permissions');

        $this->assertDatabaseHas('permissions', [
            'id' => $manageSystem->id,
            'name' => 'manage system permissions',
        ]);
        $this->assertTrue($admin->fresh()->can('manage system permissions'));
    }

    public function test_permission_manager_cannot_rename_a_permission_to_an_administrative_capability(): void
    {
        $managePermissions = Permission::create(['name' => 'manage permissions', 'guard_name' => 'web']);
        $role = Role::create(['name' => 'permission-manager', 'guard_name' => 'web']);
        $role->givePermissionTo($managePermissions);
        $manager = User::factory()->create();
        $manager->assignRole($role);
        $ordinaryPermission = Permission::create(['name' => 'content.review', 'guard_name' => 'web']);

        $this->actingAs($manager)
            ->put($this->roleRoute('role.permissions.update', 'permission-manager', ['permission' => $ordinaryPermission]), ['name' => 'manage users'])
            ->assertSessionHasErrors('name');

        $this->assertDatabaseHas('permissions', ['id' => $ordinaryPermission->id, 'name' => 'content.review']);
    }

    public function test_permission_changes_refresh_the_permission_registrar_cache(): void
    {
        $registrar = app(PermissionRegistrar::class);
        $registrar->getPermissions();

        $permission = Permission::create([
            'name' => 'cache.refresh',
            'guard_name' => 'web',
        ]);

        $this->assertTrue(
            $registrar->getPermissions()->contains('name', $permission->name)
        );
    }

    public function test_profile_policy_restricts_access_to_the_owner(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();

        $this->assertFalse($otherUser->can('view', $owner));
        $this->assertTrue($owner->can('view', $owner));

        $this->actingAs($otherUser)
            ->get(route('profile.edit'))
            ->assertOk()
            ->assertSee($otherUser->email);
    }
}
