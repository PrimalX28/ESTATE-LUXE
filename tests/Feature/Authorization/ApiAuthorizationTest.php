<?php

namespace Tests\Feature\Authorization;

use App\Models\Organization;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ApiAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_organization_endpoints_require_an_authenticated_api_user(): void
    {
        $this->getJson('/api/v1/organizations')->assertUnauthorized();
        $this->getJson('/api/v1/organizations/1')->assertUnauthorized();
    }

    public function test_regular_api_user_cannot_list_or_view_another_organization(): void
    {
        Schema::create('organizations', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->timestamps();
        });
        Schema::create('client_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id');
            $table->foreignId('organization_id');
            $table->timestamps();
        });
        $organization = Organization::create(['name' => 'Private organization']);
        $user = User::factory()->create();

        $this->actingAs($user, 'api')
            ->getJson('/api/v1/organizations')
            ->assertForbidden();

        $this->getJson('/api/v1/organizations/'.$organization->id)->assertForbidden();
    }

    public function test_api_permissions_do_not_inherit_from_an_unrelated_web_role(): void
    {
        Schema::create('organizations', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->timestamps();
        });

        $manageOrganizations = Permission::create([
            'name' => 'manage organizations',
            'guard_name' => 'web',
        ]);
        $agentRole = Role::create(['name' => 'Agent', 'guard_name' => 'web']);
        $agentRole->givePermissionTo($manageOrganizations);
        $customerRole = Role::create(['name' => 'Customer', 'guard_name' => 'web']);
        $customerRole->givePermissionTo($manageOrganizations);
        $adminRole = Role::create(['name' => 'Admin', 'guard_name' => 'web']);
        $user = User::factory()->create();
        $user->assignRole($adminRole, $agentRole, $customerRole);

        $this->actingAs($user, 'api')
            ->withSession(['active_role_id' => $agentRole->id])
            ->getJson('/api/v1/organizations')
            ->assertForbidden();

        $this->withSession(['active_role_id' => $customerRole->id])
            ->getJson('/api/v1/organizations')
            ->assertForbidden();

        $agentOnlyUser = User::factory()->create();
        $agentOnlyUser->assignRole($agentRole);
        $agentOnlyUser->givePermissionTo($manageOrganizations);

        $this->actingAs($agentOnlyUser, 'api')
            ->getJson('/api/v1/organizations')
            ->assertForbidden();
    }

    public function test_api_permission_accepts_a_direct_grant_only_with_the_admin_role(): void
    {
        Schema::create('organizations', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->timestamps();
        });

        $manageOrganizations = Permission::create([
            'name' => 'manage organizations',
            'guard_name' => 'web',
        ]);
        $adminRole = Role::create(['name' => 'Admin', 'guard_name' => 'web']);
        $agentRole = Role::create(['name' => 'Agent', 'guard_name' => 'web']);
        $admin = User::factory()->create();
        $admin->assignRole($adminRole, $agentRole);
        $admin->givePermissionTo($manageOrganizations);

        $this->actingAs($admin, 'api')
            ->withSession(['active_role_id' => $agentRole->id])
            ->getJson('/api/v1/organizations')
            ->assertOk()
            ->assertJsonPath('data.organizations', []);
    }

    public function test_inactive_admin_cannot_access_protected_api_endpoints(): void
    {
        Schema::create('organizations', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->timestamps();
        });

        $manageOrganizations = Permission::create([
            'name' => 'manage organizations',
            'guard_name' => 'web',
        ]);
        $adminRole = Role::create(['name' => 'Admin', 'guard_name' => 'web']);
        $adminRole->givePermissionTo($manageOrganizations);
        $inactiveAdmin = User::factory()->create(['is_active' => false]);
        $inactiveAdmin->assignRole($adminRole);

        $this->actingAs($inactiveAdmin, 'api')
            ->getJson('/api/v1/organizations')
            ->assertForbidden()
            ->assertJsonPath('success', false);
    }

    public function test_client_profile_creation_requires_the_management_permission(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user, 'api')
            ->postJson('/api/v1/client-profiles', [
                'user_id' => $user->id,
                'organization_id' => 1,
            ])
            ->assertForbidden();
    }

    public function test_api_role_update_preserves_omitted_permissions_and_clears_explicit_empty_permissions(): void
    {
        config([
            'eager.models.'.Role::class.'.eager_load' => [
                'permissions:id,name,guard_name',
            ],
        ]);

        $manageRoles = Permission::create(['name' => 'manage roles', 'guard_name' => 'web']);
        $viewReports = Permission::create(['name' => 'reports.view', 'guard_name' => 'web']);
        $adminRole = Role::create(['name' => 'Admin', 'guard_name' => 'web']);
        $adminRole->givePermissionTo($manageRoles, $viewReports);
        $manager = User::factory()->create(['is_active' => true]);
        $manager->assignRole($adminRole);

        $targetRole = Role::create(['name' => 'report-viewer', 'guard_name' => 'web']);
        $targetRole->givePermissionTo($viewReports);

        $this->actingAs($manager, 'api')
            ->putJson('/api/v1/roles/'.$targetRole->id, [
                'name' => 'renamed-report-viewer',
            ])
            ->assertOk();

        $this->assertTrue($targetRole->fresh()->hasPermissionTo($viewReports));

        $this->putJson('/api/v1/roles/'.$targetRole->id, [
            'name' => 'renamed-report-viewer',
            'permissions' => [],
        ])->assertOk();

        $this->assertCount(0, $targetRole->fresh()->permissions);
    }
}
