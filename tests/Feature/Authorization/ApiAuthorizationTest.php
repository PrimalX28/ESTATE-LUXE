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
        $managerRole = Role::create(['name' => 'role-manager', 'guard_name' => 'web']);
        $managerRole->givePermissionTo($manageRoles, $viewReports);
        $manager = User::factory()->create(['is_active' => true]);
        $manager->assignRole($managerRole);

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
