<?php

namespace Tests\Feature;

use App\Models\Feature;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PropertyFeatureManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_update_and_deactivate_features_available_to_property_forms(): void
    {
        [$admin, $adminRole] = $this->createAdmin();
        Role::query()->firstOrCreate(['name' => 'Agent', 'guard_name' => 'web']);
        $managementUrl = route('role.property-features.index', ['roleSlug' => 'admin']);

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->from($managementUrl)
            ->post(route('property-features.store'), [
                'name' => 'Solar Panels',
                'description' => 'Roof-mounted solar panels.',
            ])
            ->assertRedirect($managementUrl);

        $feature = Feature::query()->where('name', 'Solar Panels')->firstOrFail();
        $this->assertTrue($feature->is_active);

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->get($managementUrl)
            ->assertOk()
            ->assertSee('Manage Property Features')
            ->assertSee('Solar Panels')
            ->assertSee('Roof-mounted solar panels.');

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->put(route('role.property-features.update', [
                'roleSlug' => 'admin',
                'featureId' => $feature->id,
            ]), [
                'name' => 'Solar Power',
                'description' => 'On-site solar power.',
            ])
            ->assertRedirect($managementUrl);

        $feature->refresh();
        $this->assertSame('Solar Power', $feature->name);

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->patch(route('role.property-features.toggle', [
                'roleSlug' => 'admin',
                'featureId' => $feature->id,
            ]))
            ->assertRedirect($managementUrl);

        $this->assertFalse($feature->fresh()->is_active);

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->get(route('role.add-property', ['roleSlug' => 'admin']))
            ->assertOk()
            ->assertDontSee('Solar Power')
            ->assertDontSee('value="'.$feature->id.'"', false);
    }

    public function test_non_admin_cannot_manage_property_features(): void
    {
        $agentRole = Role::query()->create([
            'name' => 'Agent',
            'guard_name' => 'web',
        ]);
        $agent = User::factory()->create();
        $agent->assignRole($agentRole);

        $this->actingAs($agent)
            ->withSession(['active_role_id' => $agentRole->id])
            ->get(route('role.property-features.index', ['roleSlug' => 'agent']))
            ->assertForbidden();
    }

    /**
     * @return array{0: User, 1: Role}
     */
    private function createAdmin(): array
    {
        $role = Role::query()->create([
            'name' => 'Admin',
            'guard_name' => 'web',
        ]);
        $admin = User::factory()->create();
        $admin->assignRole($role);

        return [$admin, $role];
    }
}
