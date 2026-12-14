<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PasswordUpdateTest extends TestCase
{
    use RefreshDatabase;

    public function test_password_can_be_updated(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->from('/profile')
            ->put('/password', [
                'current_password' => 'password',
                'password' => 'new-password',
                'password_confirmation' => 'new-password',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $this->assertTrue(Hash::check('new-password', $user->refresh()->password));
    }

    public function test_correct_password_must_be_provided_to_update_password(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->from('/profile')
            ->put('/password', [
                'current_password' => 'wrong-password',
                'password' => 'new-password',
                'password_confirmation' => 'new-password',
            ]);

        $response
            ->assertSessionHasErrorsIn('updatePassword', 'current_password')
            ->assertRedirect('/profile');
    }

    public function test_api_user_can_change_their_own_password(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user, 'api')
            ->postJson('/api/v1/change-password', [
                'current_password' => 'password',
                'password' => 'new-password-123',
                'password_confirmation' => 'new-password-123',
            ])
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertTrue(Hash::check('new-password-123', $user->refresh()->password));
    }

    public function test_api_incorrect_current_password_is_rejected(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user, 'api')
            ->postJson('/api/v1/change-password', [
                'current_password' => 'wrong-password',
                'password' => 'new-password-123',
                'password_confirmation' => 'new-password-123',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('current_password');

        $this->assertTrue(Hash::check('password', $user->refresh()->password));
    }

    public function test_api_missing_password_confirmation_is_rejected(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user, 'api')
            ->postJson('/api/v1/change-password', [
                'current_password' => 'password',
                'password' => 'new-password-123',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('password_confirmation');

        $this->assertTrue(Hash::check('password', $user->refresh()->password));
    }

    public function test_api_password_update_cannot_target_another_user_by_email_or_id(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $otherPassword = $otherUser->password;

        $this->actingAs($user, 'api')
            ->postJson('/api/v1/change-password', [
                'email' => $otherUser->email,
                'user_id' => $otherUser->id,
                'current_password' => 'password',
                'password' => 'new-password-123',
                'password_confirmation' => 'new-password-123',
            ])
            ->assertOk();

        $this->assertTrue(Hash::check('new-password-123', $user->refresh()->password));
        $this->assertSame($otherPassword, $otherUser->refresh()->password);
    }

    public function test_api_password_update_requires_authentication(): void
    {
        $this->postJson('/api/v1/change-password', [
            'current_password' => 'password',
            'password' => 'new-password-123',
            'password_confirmation' => 'new-password-123',
        ])->assertUnauthorized();
    }

    public function test_existing_api_put_password_endpoint_remains_compatible(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user, 'api')
            ->putJson('/api/v1/password', [
                'current_password' => 'password',
                'password' => 'api-new-password-123',
                'password_confirmation' => 'api-new-password-123',
            ])
            ->assertOk();

        $this->assertTrue(Hash::check('api-new-password-123', $user->refresh()->password));
    }

    public function test_admin_can_update_their_password_from_the_admin_profile(): void
    {
        $admin = User::factory()->create();
        $role = Role::create(['name' => 'Admin', 'guard_name' => 'web']);
        $admin->assignRole($role);

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $role->id])
            ->from(route('role.profile', ['roleSlug' => 'admin']))
            ->put(route('password.update'), [
                'current_password' => 'password',
                'password' => 'admin-new-password-123',
                'password_confirmation' => 'admin-new-password-123',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('role.profile', ['roleSlug' => 'admin']));

        $this->assertTrue(Hash::check('admin-new-password-123', $admin->refresh()->password));
    }

    public function test_admin_password_update_rejects_an_incorrect_current_password(): void
    {
        $admin = User::factory()->create();
        $role = Role::create(['name' => 'Admin', 'guard_name' => 'web']);
        $admin->assignRole($role);

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $role->id])
            ->from(route('role.profile', ['roleSlug' => 'admin']))
            ->put(route('password.update'), [
                'current_password' => 'wrong-password',
                'password' => 'admin-new-password-123',
                'password_confirmation' => 'admin-new-password-123',
            ])
            ->assertSessionHasErrorsIn('updatePassword', 'current_password');

        $this->assertTrue(Hash::check('password', $admin->fresh()->password));
    }

    public function test_admin_password_update_rejects_missing_confirmation(): void
    {
        $admin = User::factory()->create();
        $role = Role::create(['name' => 'Admin', 'guard_name' => 'web']);
        $admin->assignRole($role);

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $role->id])
            ->from(route('role.profile', ['roleSlug' => 'admin']))
            ->put(route('password.update'), [
                'current_password' => 'password',
                'password' => 'admin-new-password-123',
            ])
            ->assertSessionHasErrorsIn('updatePassword', 'password');

        $this->assertTrue(Hash::check('password', $admin->fresh()->password));
    }

    public function test_admin_password_update_rejects_weak_password(): void
    {
        $admin = User::factory()->create();
        $role = Role::create(['name' => 'Admin', 'guard_name' => 'web']);
        $admin->assignRole($role);

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $role->id])
            ->from(route('role.profile', ['roleSlug' => 'admin']))
            ->put(route('password.update'), [
                'current_password' => 'password',
                'password' => 'weak',
                'password_confirmation' => 'weak',
            ])
            ->assertSessionHasErrorsIn('updatePassword', 'password');

        $this->assertTrue(Hash::check('password', $admin->fresh()->password));
    }

    public function test_admin_password_update_never_changes_another_user(): void
    {
        $admin = User::factory()->create();
        $otherUser = User::factory()->create();
        $role = Role::create(['name' => 'Admin', 'guard_name' => 'web']);
        $admin->assignRole($role);
        $otherPassword = $otherUser->password;

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $role->id])
            ->from(route('role.profile', ['roleSlug' => 'admin']))
            ->put(route('password.update'), [
                'email' => $otherUser->email,
                'user_id' => $otherUser->id,
                'current_password' => 'password',
                'password' => 'admin-new-password-123',
                'password_confirmation' => 'admin-new-password-123',
            ])
            ->assertSessionHasNoErrors();

        $this->assertTrue(Hash::check('admin-new-password-123', $admin->fresh()->password));
        $this->assertSame($otherPassword, $otherUser->fresh()->password);
    }

    public function test_agent_and_customer_password_updates_remain_compatible(): void
    {
        foreach (['Agent', 'Customer'] as $roleName) {
            $user = User::factory()->create();
            $role = Role::create(['name' => $roleName, 'guard_name' => 'web']);
            $user->assignRole($role);

            $this->actingAs($user)
                ->withSession(['active_role_id' => $role->id])
                ->from(route('role.profile', ['roleSlug' => strtolower($roleName)]))
                ->put(route('password.update'), [
                    'current_password' => 'password',
                    'password' => strtolower($roleName).'-new-password-123',
                    'password_confirmation' => strtolower($roleName).'-new-password-123',
                ])
                ->assertSessionHasNoErrors();

            $this->assertTrue(Hash::check(strtolower($roleName).'-new-password-123', $user->fresh()->password));
        }
    }
}
