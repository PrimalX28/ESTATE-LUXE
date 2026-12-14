<?php

namespace Tests\Feature;

use App\Http\Controllers\Auth\OAuthController;
use App\Models\Address;
use App\Models\Country;
use App\Models\District;
use App\Models\Permission;
use App\Models\Property;
use App\Models\PropertyAssignment;
use App\Models\PropertyCategory;
use App\Models\PropertyOwner;
use App\Models\Role;
use App\Models\State;
use App\Models\Township;
use App\Models\User;
use App\Models\Ward;
use App\Services\AccountDeactivationService;
use App\Services\users;
use App\Support\AdminDashboardAccess;
use App\Support\CustomerRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class AccountDeactivationTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_self_deactivate_when_another_admin_exists(): void
    {
        [$admin, $role] = $this->createRoleUser('Admin');
        [$otherAdmin] = $this->createRoleUser('Admin');

        $accessToken = $admin->tokens()->create([
            'id' => 'admin-access-token',
            'client_id' => 1,
            'name' => 'test',
            'scopes' => [],
            'revoked' => false,
            'expires_at' => now()->addHour(),
        ]);
        $refreshToken = $accessToken->refreshToken()->create([
            'id' => 'admin-refresh-token',
            'revoked' => false,
            'expires_at' => now()->addDays(30),
        ]);

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $role->id])
            ->delete($this->roleRoute('role.profile.deactivation', 'admin'), [
                'current_password' => 'password',
                'confirmation' => 'DEACTIVATE',
            ])
            ->assertRedirect(route('home'))
            ->assertSessionHas('status', 'account-deactivated');

        $this->assertGuest();
        $this->get($this->roleRoute('role.dashboard', 'admin'))
            ->assertRedirect(route('login'));
        $this->assertFalse((bool) $admin->fresh()->is_active);
        $this->assertTrue((bool) $otherAdmin->fresh()->is_active);
        $this->assertTrue((bool) $accessToken->fresh()->revoked);
        $this->assertTrue((bool) $refreshToken->fresh()->revoked);
        $this->assertDatabaseHas('user_status_history', [
            'user_id' => $admin->id,
            'old_status' => 1,
            'new_status' => 0,
            'change_source' => 'self-service',
        ]);

        app(users::class)->changeStatusForAdministration(
            $admin->fresh(),
            $otherAdmin,
            true,
            'reactivation test'
        );
        $this->assertTrue((bool) $admin->fresh()->is_active);
    }

    public function test_last_active_admin_cannot_self_deactivate(): void
    {
        [$admin, $role] = $this->createRoleUser('Admin');

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $role->id])
            ->delete($this->roleRoute('role.profile.deactivation', 'admin'), [
                'current_password' => 'password',
                'confirmation' => 'DEACTIVATE',
            ])
            ->assertSessionHasErrors('status');

        $this->assertTrue((bool) $admin->fresh()->is_active);
    }

    public function test_last_super_admin_cannot_self_deactivate(): void
    {
        $permission = Permission::create([
            'name' => AdminDashboardAccess::SYSTEM_ADMIN_PERMISSION,
            'guard_name' => 'web',
        ]);
        $role = Role::create(['name' => 'Super-Admin-Test', 'guard_name' => 'web']);
        $role->givePermissionTo($permission);
        $admin = User::factory()->create();
        $admin->assignRole($role);

        $this->actingAs($admin)
            ->delete($this->roleRoute('role.profile.deactivation', 'super-admin-test'), [
                'current_password' => 'password',
                'confirmation' => 'DEACTIVATE',
            ])
            ->assertSessionHasErrors('status');

        $this->assertTrue((bool) $admin->fresh()->is_active);
    }

    public function test_agent_self_deactivation_closes_all_active_property_assignments(): void
    {
        [$agent, $role] = $this->createRoleUser('Agent');
        $creator = User::factory()->create();
        $propertyA = $this->createProperty($creator);
        $propertyB = $this->createProperty($creator);
        $historicalProperty = $this->createProperty($creator);
        $activeA = $this->assignProperty($propertyA, $agent);
        $activeB = $this->assignProperty($propertyB, $agent);
        $historicalAssignment = $this->assignProperty($historicalProperty, $agent);
        $historicalAssignment->update(['unassigned_at' => now()->subDay()]);

        $this->actingAs($agent)
            ->withSession(['active_role_id' => $role->id])
            ->delete($this->roleRoute('role.profile.deactivation', 'agent'), [
                'current_password' => 'password',
                'confirmation' => 'DEACTIVATE',
            ])
            ->assertRedirect(route('home'));

        $this->assertFalse((bool) $agent->fresh()->is_active);
        $this->assertNotNull($activeA->fresh()->unassigned_at);
        $this->assertNotNull($activeB->fresh()->unassigned_at);
        $this->assertSame(
            $historicalAssignment->unassigned_at->toDateTimeString(),
            $historicalAssignment->fresh()->unassigned_at->toDateTimeString()
        );
        $this->assertDatabaseCount('property_assignments', 3);
        $this->assertDatabaseCount('notifications', 0);

        $replacementAgent = $this->createRoleUser('Agent')[0];
        [$admin, $adminRole] = $this->createRoleUser('Admin');
        request()->attributes->remove('activeRole');
        request()->attributes->remove('availableRoles');
        $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id]);
        session(['active_role_id' => $adminRole->id]);
        app(\App\Services\PropertyService::class)->assignAgent(
            $propertyA->id,
            $replacementAgent->id
        );
        $this->assertDatabaseHas('property_assignments', [
            'property_id' => $propertyA->id,
            'agent_id' => $replacementAgent->id,
            'unassigned_at' => null,
        ]);
    }

    public function test_agent_without_active_assignments_can_self_deactivate(): void
    {
        [$agent, $role] = $this->createRoleUser('Agent');

        $this->actingAs($agent)
            ->withSession(['active_role_id' => $role->id])
            ->delete($this->roleRoute('role.profile.deactivation', 'agent'), [
                'current_password' => 'password',
                'confirmation' => 'DEACTIVATE',
            ])
            ->assertRedirect(route('home'));

        $this->assertFalse((bool) $agent->fresh()->is_active);
    }

    public function test_customer_can_self_deactivate(): void
    {
        $role = CustomerRole::ensureExists();
        $customer = User::factory()->create();
        $customer->assignRole($role);

        $this->actingAs($customer)
            ->withSession(['active_role_id' => $role->id])
            ->delete($this->roleRoute('role.profile.deactivation', 'customer'), [
                'current_password' => 'password',
                'confirmation' => 'DEACTIVATE',
            ])
            ->assertRedirect(route('home'));

        $this->assertFalse((bool) $customer->fresh()->is_active);
    }

    public function test_password_and_confirmation_are_required_and_exact(): void
    {
        [$user, $role] = $this->createRoleUser('Customer');

        $this->actingAs($user)
            ->withSession(['active_role_id' => $role->id])
            ->delete($this->roleRoute('role.profile.deactivation', 'customer'), [
                'current_password' => 'wrong-password',
                'confirmation' => 'DEACTIVATE',
            ])
            ->assertSessionHasErrors('current_password');

        $this->actingAs($user)
            ->withSession(['active_role_id' => $role->id])
            ->delete($this->roleRoute('role.profile.deactivation', 'customer'), [
                'current_password' => 'password',
                'confirmation' => 'wrong',
            ])
            ->assertSessionHasErrors('confirmation');

        $this->assertTrue((bool) $user->fresh()->is_active);
    }

    public function test_request_cannot_target_another_user(): void
    {
        [$user, $role] = $this->createRoleUser('Customer');
        $other = User::factory()->create();

        $this->actingAs($user)
            ->withSession(['active_role_id' => $role->id])
            ->delete($this->roleRoute('role.profile.deactivation', 'customer'), [
                'email' => $other->email,
                'user_id' => $other->id,
                'current_password' => 'password',
                'confirmation' => 'DEACTIVATE',
            ])
            ->assertRedirect(route('home'));

        $this->assertFalse((bool) $user->fresh()->is_active);
        $this->assertTrue((bool) $other->fresh()->is_active);
    }

    public function test_deactivation_route_uses_delete_and_the_approved_uri(): void
    {
        $route = Route::getRoutes()->getByName('role.profile.deactivation');

        $this->assertNotNull($route);
        $this->assertSame(['DELETE'], $route->methods());
        $this->assertSame('{roleSlug}/profile/deactivation', $route->uri());
        $this->assertNull(Route::getRoutes()->getByName('role.profile.deactivate'));
    }

    public function test_last_active_admin_cannot_be_removed_from_admin_role(): void
    {
        [$admin] = $this->createRoleUser('Admin');

        try {
            app(users::class)->updateForAdministration($admin, ['roles' => []]);
            $this->fail('The last active Admin unexpectedly lost Admin role membership.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('roles', $exception->errors());
        }

        $this->assertTrue((bool) $admin->fresh()->is_active);
        $this->assertTrue($admin->fresh()->hasRole('Admin', 'web'));
    }

    public function test_direct_service_authorization_rejects_another_account(): void
    {
        $authenticated = User::factory()->create();
        $target = User::factory()->create();
        $this->actingAs($authenticated);

        try {
            app(AccountDeactivationService::class)->deactivateSelf(
                $target,
                'password'
            );
            $this->fail('Direct service call unexpectedly deactivated another account.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('account', $exception->errors());
        }

        $this->assertTrue((bool) $target->fresh()->is_active);
    }

    public function test_oauth_rejects_inactive_account_before_authentication(): void
    {
        $inactive = User::factory()->create(['is_active' => false]);

        $controller = app(OAuthController::class);
        $method = new \ReflectionMethod($controller, 'loginOrRegister');
        $method->setAccessible(true);

        $providerUser = (object) [
            'email' => $inactive->email,
            'name' => $inactive->name,
            'nickname' => null,
        ];

        $response = $method->invoke($controller, $providerUser, 'google');

        $this->assertGuest();
        $this->assertStringContainsString('login', $response->getTargetUrl());
    }

    public function test_existing_administrative_status_operations_remain_compatible(): void
    {
        $actor = User::factory()->create();
        $target = User::factory()->create();
        $manageUsers = Permission::create([
            'name' => 'manage users',
            'guard_name' => 'web',
        ]);
        $role = Role::create(['name' => 'status-manager', 'guard_name' => 'web']);
        $role->givePermissionTo($manageUsers);
        $actor->assignRole($role);

        app(users::class)->changeStatusForAdministration(
            $target,
            $actor,
            false,
            'administrative test'
        );

        $this->assertFalse((bool) $target->fresh()->is_active);

        app(users::class)->changeStatusForAdministration(
            $target,
            $actor,
            true,
            'administrative test'
        );

        $this->assertTrue((bool) $target->fresh()->is_active);
    }

    private function createRoleUser(string $roleName): array
    {
        $role = Role::firstOrCreate([
            'name' => $roleName,
            'guard_name' => 'web',
        ]);
        $user = User::factory()->create();
        $user->assignRole($role);

        return [$user, $role];
    }

    private function createProperty(User $creator): Property
    {
        $suffix = Str::lower(Str::random(8));
        $category = PropertyCategory::create([
            'name' => 'Deactivation Category '.$suffix,
            'slug' => 'deactivation-category-'.$suffix,
            'is_active' => true,
        ]);
        $owner = PropertyOwner::create([
            'name' => 'Deactivation Owner '.$suffix,
        ]);

        $country = Country::create(['name' => 'Deactivation Country '.$suffix]);
        $state = State::create([
            'country_id' => $country->id,
            'name' => 'Deactivation State '.$suffix,
        ]);
        $district = District::create([
            'state_region_id' => $state->id,
            'name' => 'Deactivation District '.$suffix,
        ]);
        $township = Township::create([
            'district_id' => $district->id,
            'name' => 'Deactivation Township '.$suffix,
        ]);
        $ward = Ward::create([
            'township_id' => $township->id,
            'name' => 'Deactivation Ward '.$suffix,
        ]);
        $address = Address::create([
            'ward_id' => $ward->id,
            'address_line' => 'Deactivation Address '.$suffix,
        ]);

        return Property::create([
            'category_id' => $category->id,
            'owner_id' => $owner->id,
            'created_by' => $creator->id,
            'property_code' => 'DEACT-'.Str::upper($suffix),
            'title' => 'Deactivation Property '.$suffix,
            'slug' => 'deactivation-property-'.$suffix,
            'address_id' => $address->id,
            'approval_status' => 'approved',
            'reviewed_at' => now(),
        ]);
    }

    private function assignProperty(Property $property, User $agent): PropertyAssignment
    {
        return PropertyAssignment::create([
            'property_id' => $property->id,
            'agent_id' => $agent->id,
            'assigned_by' => $agent->id,
            'assigned_at' => now(),
            'unassigned_at' => null,
        ]);
    }
}
