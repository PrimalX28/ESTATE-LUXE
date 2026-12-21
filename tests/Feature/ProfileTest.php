<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_page_is_displayed(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->get('/profile');

        $response->assertOk();
    }

    public function test_flash_feedback_is_serialized_for_the_global_toast_host(): void
    {
        $role = Role::create(['name' => 'Customer', 'guard_name' => 'web']);
        $customer = User::factory()->create();
        $customer->assignRole($role);

        $response = $this->actingAs($customer)
            ->withSession([
                'active_role_id' => $role->id,
                'success' => 'Profile changes saved.',
                'error' => 'The upload failed.',
                'status' => 'profile-updated',
            ])
            ->get($this->roleRoute('role.profile', 'customer'))
            ->assertOk()
            ->assertSee('id="estate-luxe-toasts"', false);

        preg_match('/data-initial-toasts="([^"]*)"/', $response->getContent(), $match);
        $this->assertArrayHasKey(1, $match);

        $toasts = json_decode(
            html_entity_decode($match[1], ENT_QUOTES | ENT_HTML5),
            true,
            512,
            JSON_THROW_ON_ERROR
        );

        $this->assertSame([
            [
                'type' => 'success',
                'title' => 'Success',
                'message' => 'Profile changes saved.',
            ],
            [
                'type' => 'error',
                'title' => 'Error',
                'message' => 'The upload failed.',
            ],
            [
                'type' => 'success',
                'title' => 'Profile updated',
                'message' => 'Your profile was updated.',
            ],
        ], $toasts);
    }

    public function test_agent_role_profile_renders_deactivation_form_and_assignment_notice(): void
    {
        $role = Role::create(['name' => 'Agent', 'guard_name' => 'web']);
        $agent = User::factory()->create();
        $agent->assignRole($role);

        $deactivationUrl = $this->roleRoute('role.profile.deactivation', 'agent');

        $response = $this->actingAs($agent)
            ->withSession(['active_role_id' => $role->id])
            ->get($this->roleRoute('role.profile', 'agent'))
            ->assertOk()
            ->assertSee('Update Password')
            ->assertSee('Deactivate account')
            ->assertSee('does not permanently delete it')
            ->assertSee('An Admin can reactivate your account')
            ->assertSee('All active property assignments will be released')
            ->assertSee('preserved as history')
            ->assertSee($deactivationUrl, false)
            ->assertSee('name="_method" value="DELETE"', false)
            ->assertSee('name="current_password"', false)
            ->assertSee('name="confirmation"', false)
            ->assertSee('pattern="DEACTIVATE"', false);

        preg_match_all('/<details\b([^>]*)>/i', $response->getContent(), $details);
        $this->assertCount(2, $details[0]);
        $this->assertSame([], array_filter($details[1], static fn (string $attributes): bool => str_contains($attributes, 'open')));
    }

    public function test_agent_can_update_phone_number_from_profile_information(): void
    {
        $role = Role::create(['name' => 'Agent', 'guard_name' => 'web']);
        $agent = User::factory()->create([
            'name' => 'Profile Agent',
            'phone' => '+95 9 111 222 333',
        ]);
        $agent->assignRole($role);

        $profileUrl = $this->roleRoute('role.profile', 'agent');

        $this->actingAs($agent)
            ->withSession(['active_role_id' => $role->id])
            ->get($profileUrl)
            ->assertOk()
            ->assertSee('for="phone"', false)
            ->assertSee('name="phone"', false)
            ->assertSee('value="+95 9 111 222 333"', false);

        $this->patch($this->roleRoute('role.profile.update', 'agent'), [
            'name' => $agent->name,
            'email' => $agent->email,
            'phone' => '+95 9 444 555 666',
        ])
            ->assertSessionHasNoErrors()
            ->assertRedirect($profileUrl)
            ->assertSessionHas('status', 'profile-updated');

        $this->assertSame('+95 9 444 555 666', $agent->fresh()->phone);
    }

    public function test_customer_role_profile_renders_deactivation_form_without_agent_details(): void
    {
        $role = Role::create(['name' => 'Customer', 'guard_name' => 'web']);
        $customer = User::factory()->create();
        $customer->assignRole($role);

        $deactivationUrl = $this->roleRoute('role.profile.deactivation', 'customer');

        $response = $this->actingAs($customer)
            ->withSession(['active_role_id' => $role->id])
            ->get($this->roleRoute('role.profile', 'customer'))
            ->assertOk()
            ->assertSee('Deactivate account')
            ->assertSee('does not permanently delete it')
            ->assertSee('An Admin can reactivate your account')
            ->assertDontSee('All active property assignments will be released')
            ->assertDontSee('preserved as history')
            ->assertSee($deactivationUrl, false)
            ->assertSee('name="_method" value="DELETE"', false)
            ->assertSee('name="current_password"', false)
            ->assertSee('name="confirmation"', false);

        preg_match_all('/<details\b([^>]*)>(.*?)<\/details>/is', $response->getContent(), $details, PREG_SET_ORDER);
        $securityDetails = array_values(array_filter(
            $details,
            static fn (array $detail): bool => str_contains(strip_tags($detail[2]), 'Update Password')
                || str_contains(strip_tags($detail[2]), 'Deactivate account')
        ));

        $this->assertCount(2, $securityDetails);
        $this->assertSame([], array_filter(
            $securityDetails,
            static fn (array $detail): bool => preg_match('/(?:^|\s)open(?:\s|$)/i', $detail[1]) === 1
        ));
    }

    public function test_deactivation_validation_errors_render_on_the_role_profile(): void
    {
        $role = Role::create(['name' => 'Customer', 'guard_name' => 'web']);
        $customer = User::factory()->create();
        $customer->assignRole($role);
        $profileUrl = $this->roleRoute('role.profile', 'customer');

        $this->actingAs($customer)
            ->withSession(['active_role_id' => $role->id])
            ->from($profileUrl)
            ->delete($this->roleRoute('role.profile.deactivation', 'customer'), [
                'current_password' => 'incorrect-password',
                'confirmation' => 'deactivate',
            ])
            ->assertRedirect($profileUrl)
            ->assertSessionHasErrors(['confirmation']);

        $this->get($profileUrl)
            ->assertOk()
            ->assertSee('Type DEACTIVATE to confirm account deactivation.');

        $this->from($profileUrl)
            ->delete($this->roleRoute('role.profile.deactivation', 'customer'), [
                'current_password' => 'incorrect-password',
                'confirmation' => 'DEACTIVATE',
            ])
            ->assertRedirect($profileUrl)
            ->assertSessionHasErrors(['current_password']);

        $this->get($profileUrl)
            ->assertOk()
            ->assertSee('The provided password does not match your current password.');
        $this->assertTrue((bool) $customer->fresh()->is_active);
    }

    public function test_saved_address_profile_feature_is_deferred(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/profile')
            ->assertOk()
            ->assertDontSee('My addresses');

        $this->assertFalse(Route::has('addresses.index'));
    }

    public function test_profile_information_can_be_updated(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->patch('/profile', [
                'name' => 'Test User',
                'email' => 'test@example.com',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $user->refresh();

        $this->assertSame('Test User', $user->name);
        $this->assertSame('test@example.com', $user->email);
        $this->assertNull($user->email_verified_at);
    }

    public function test_email_verification_status_is_unchanged_when_the_email_address_is_unchanged(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->patch('/profile', [
                'name' => 'Test User',
                'email' => $user->email,
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $this->assertNotNull($user->refresh()->email_verified_at);
    }

    public function test_user_can_delete_their_account(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->delete('/profile', [
                'password' => 'password',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/');

        $this->assertGuest();
        $this->assertNull($user->fresh());
    }

    public function test_correct_password_must_be_provided_to_delete_account(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->from('/profile')
            ->delete('/profile', [
                'password' => 'wrong-password',
            ]);

        $response
            ->assertSessionHasErrorsIn('userDeletion', 'password')
            ->assertRedirect('/profile');

        $this->assertNotNull($user->fresh());
    }

    public function test_profile_image_can_be_uploaded_replaced_and_removed(): void
    {
        Storage::fake('private');
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        $this->actingAs($user)
            ->post(route('profile.image.update'), [
                'image' => UploadedFile::fake()->image('avatar.jpg', 300, 300),
            ])
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHas('status', 'profile-image-updated');

        $firstPath = $user->fresh()->profileImage()->url;
        Storage::disk('private')->assertExists($firstPath);
        $this->get(route('profile.image', $user))->assertOk();
        $this->get(route('profile.image', $otherUser))->assertForbidden();

        $this->post(route('profile.image.update'), [
            'image' => UploadedFile::fake()->image('replacement.jpg', 300, 300),
        ])->assertRedirect(route('profile.edit'));

        $replacementPath = $user->fresh()->profileImage()->url;
        $this->assertNotSame($firstPath, $replacementPath);
        Storage::disk('private')->assertMissing($firstPath);
        Storage::disk('private')->assertExists($replacementPath);

        $this->actingAs($user)
            ->delete(route('profile.image.delete'))
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHas('status', 'profile-image-removed');

        $this->assertNull($user->fresh()->profileImage());
        Storage::disk('private')->assertMissing($replacementPath);
    }

    public function test_profile_image_upload_rejects_files_over_the_product_limit(): void
    {
        Storage::fake('private');
        $user = User::factory()->create();

        $this->actingAs($user)
            ->from(route('profile.edit'))
            ->post(route('profile.image.update'), [
                'image' => UploadedFile::fake()->image('oversized.jpg')->size(2049),
            ])
            ->assertSessionHasErrors('image');

        $this->assertNull($user->fresh()->profileImage());
    }

    public function test_regular_users_cannot_edit_another_users_administrative_record(): void
    {
        $actor = User::factory()->create();
        $otherUser = User::factory()->create();
        Role::create(['name' => 'super-admin', 'guard_name' => 'web']);

        $this->actingAs($actor)
            ->get($this->roleRoute('role.users.edit', 'super-admin', ['user' => $otherUser]))
            ->assertForbidden();

        $this->put($this->roleRoute('role.users.update', 'super-admin', ['user' => $otherUser]), [
            'name' => 'Changed Without Access',
            'email' => $otherUser->email,
        ])->assertForbidden();

        $this->assertDatabaseHas('users', [
            'id' => $otherUser->id,
            'name' => $otherUser->name,
        ]);
    }

    public function test_profile_update_ignores_attempts_to_change_roles_permissions_or_another_user(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $manageUsers = Permission::create(['name' => 'manage users', 'guard_name' => 'web']);
        $adminRole = Role::create(['name' => 'user-administrator', 'guard_name' => 'web']);
        $adminRole->givePermissionTo($manageUsers);

        $this->actingAs($user)
            ->patch(route('profile.update'), [
                'name' => 'Updated Profile',
                'email' => $user->email,
                'user_id' => $otherUser->id,
                'roles' => [$adminRole->id],
                'permissions' => [$manageUsers->id],
            ])
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHasNoErrors();

        $this->assertSame('Updated Profile', $user->fresh()->name);
        $this->assertFalse($user->fresh()->hasRole($adminRole));
        $this->assertFalse($user->fresh()->hasPermissionTo($manageUsers));
        $this->assertNotSame('Updated Profile', $otherUser->fresh()->name);
    }

    public function test_admin_can_update_their_own_profile_name_email_and_phone(): void
    {
        $admin = User::factory()->create();
        $adminRole = Role::create(['name' => 'Admin', 'guard_name' => 'web']);
        $admin->assignRole($adminRole);

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->patch($this->roleRoute('role.profile.update', 'admin'), [
                'name' => 'Updated Administrator',
                'email' => 'updated-admin@example.com',
                'phone' => '+95 9 123 456 789',
            ])
            ->assertRedirect($this->roleRoute('role.profile', 'admin'))
            ->assertSessionHas('status', 'profile-updated')
            ->assertSessionHasNoErrors();

        $admin->refresh();
        $this->assertSame('Updated Administrator', $admin->name);
        $this->assertSame('updated-admin@example.com', $admin->email);
        $this->assertSame('+95 9 123 456 789', $admin->phone);
        $this->assertNull($admin->email_verified_at);
    }

    public function test_admin_profile_duplicate_email_is_rejected(): void
    {
        $admin = User::factory()->create();
        $otherUser = User::factory()->create(['email' => 'taken@example.com']);
        $adminRole = Role::create(['name' => 'Admin', 'guard_name' => 'web']);
        $admin->assignRole($adminRole);

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->patch($this->roleRoute('role.profile.update', 'admin'), [
                'name' => 'Changed Admin',
                'email' => $otherUser->email,
                'phone' => '+95 912345678',
            ])
            ->assertSessionHasErrors('email');

        $this->assertNotSame('Changed Admin', $admin->fresh()->name);
        $this->assertNotSame('+95 912345678', $admin->fresh()->phone);
    }

    public function test_admin_profile_invalid_input_is_rejected(): void
    {
        $admin = User::factory()->create();
        $adminRole = Role::create(['name' => 'Admin', 'guard_name' => 'web']);
        $admin->assignRole($adminRole);

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->patch($this->roleRoute('role.profile.update', 'admin'), [
                'name' => '',
                'email' => 'not-an-email',
                'phone' => '12',
            ])
            ->assertSessionHasErrors(['name', 'email', 'phone']);

        $this->assertNotSame('', $admin->fresh()->name);
    }

    public function test_admin_profile_request_cannot_modify_another_user(): void
    {
        $admin = User::factory()->create();
        $otherUser = User::factory()->create();
        $adminRole = Role::create(['name' => 'Admin', 'guard_name' => 'web']);
        $admin->assignRole($adminRole);

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->patch($this->roleRoute('role.profile.update', 'admin'), [
                'name' => 'Admin Updated Name',
                'email' => 'admin-updated@example.com',
                'phone' => '+95 912345678',
                'user_id' => $otherUser->id,
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame('Admin Updated Name', $admin->fresh()->name);
        $this->assertNotSame('Admin Updated Name', $otherUser->fresh()->name);
    }

    public function test_admin_profile_renders_deactivation_form_with_role_route_and_preserves_existing_forms(): void
    {
        $admin = User::factory()->create();
        $adminRole = Role::create(['name' => 'Admin', 'guard_name' => 'web']);
        $admin->assignRole($adminRole);
        $deactivationUrl = $this->roleRoute('role.profile.deactivation', 'admin');

        $response = $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->get($this->roleRoute('role.profile', 'admin'))
            ->assertOk()
            ->assertSee('Personal Information')
            ->assertSee('Change Password')
            ->assertSee('id="profile-edit-form"', false)
            ->assertSee('id="password-form"', false)
            ->assertSee('Another active Admin must remain in the system.')
            ->assertSee('You cannot deactivate your own account if you are the last active Admin.')
            ->assertSee('Another authorized Admin can reactivate your account through account management.');

        $deactivationForm = $this->extractAdminDeactivationForm($response->getContent());

        $this->assertStringContainsString('method="POST"', $deactivationForm);
        $this->assertStringContainsString('action="' . $deactivationUrl . '"', $deactivationForm);
        $this->assertStringContainsString('name="_token"', $deactivationForm);
        $this->assertStringContainsString('name="_method" value="DELETE"', $deactivationForm);
        $this->assertStringContainsString('name="current_password"', $deactivationForm);
        $this->assertStringContainsString('type="password"', $deactivationForm);
        $this->assertStringContainsString('name="confirmation"', $deactivationForm);
        $this->assertStringContainsString('pattern="DEACTIVATE"', $deactivationForm);
        $this->assertStringNotContainsString('name="user_id"', $deactivationForm);
        $this->assertStringNotContainsString('name="email"', $deactivationForm);
    }

    public function test_admin_deactivation_validation_errors_render_without_deactivating_the_admin(): void
    {
        $admin = User::factory()->create();
        $adminRole = Role::create(['name' => 'Admin', 'guard_name' => 'web']);
        $admin->assignRole($adminRole);
        $profileUrl = $this->roleRoute('role.profile', 'admin');
        $deactivationUrl = $this->roleRoute('role.profile.deactivation', 'admin');

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->from($profileUrl)
            ->delete($deactivationUrl, [
                'current_password' => 'incorrect-password',
                'confirmation' => 'deactivate',
            ])
            ->assertRedirect($profileUrl)
            ->assertSessionHasErrors(['confirmation']);

        $this->get($profileUrl)
            ->assertOk()
            ->assertSee('Type DEACTIVATE to confirm account deactivation.');

        $this->from($profileUrl)
            ->delete($deactivationUrl, [
                'current_password' => 'incorrect-password',
                'confirmation' => 'DEACTIVATE',
            ])
            ->assertRedirect($profileUrl)
            ->assertSessionHasErrors(['current_password']);

        $this->get($profileUrl)
            ->assertOk()
            ->assertSee('The provided password does not match your current password.')
            ->assertSee('id="profile-edit-form"', false)
            ->assertSee('id="password-form"', false);

        $this->assertTrue((bool) $admin->fresh()->is_active);
    }

    public function test_admin_profile_photo_uses_existing_private_photo_routes_and_fallback(): void
    {
        $admin = User::factory()->create(['name' => 'Alex Admin']);
        $adminRole = Role::create(['name' => 'Admin', 'guard_name' => 'web']);
        $admin->assignRole($adminRole);
        $profileUrl = $this->roleRoute('role.profile', 'admin');
        $uploadUrl = $this->roleRoute('role.profile.image.update', 'admin');
        $removeUrl = $this->roleRoute('role.profile.image.delete', 'admin');

        $response = $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->get($profileUrl)
            ->assertOk()
            ->assertSee('Profile Photo')
            ->assertSee('id="admin-profile-photo-fallback"', false)
            ->assertSee('AA')
            ->assertSee('id="profile-edit-form"', false)
            ->assertSee('id="password-form"', false);

        $uploadForm = $this->extractAdminProfilePhotoForm(
            $response->getContent(),
            'admin-profile-photo-upload-form'
        );
        $this->assertStringContainsString('method="POST"', $uploadForm);
        $this->assertStringContainsString('action="' . $uploadUrl . '"', $uploadForm);
        $this->assertStringContainsString('enctype="multipart/form-data"', $uploadForm);
        $this->assertStringContainsString('name="_token"', $uploadForm);
        $this->assertStringContainsString('name="image"', $uploadForm);
        $this->assertStringContainsString('accept="image/jpeg,image/png,image/webp"', $uploadForm);

        $admin->media()->create([
            'disk' => 'private',
            'file_path' => 'uploads/admin-avatar.png',
            'original_name' => 'admin-avatar.png',
            'mime_type' => 'image/png',
            'file_size' => 100,
            'uploaded_by' => $admin->id,
        ]);

        $response = $this->get($profileUrl)
            ->assertOk()
            ->assertSee(route('profile.image', ['user' => $admin]), false)
            ->assertDontSee('id="admin-profile-photo-fallback"', false)
            ->assertSee('Replace Photo')
            ->assertSee('Remove current photo');

        $removalForm = $this->extractAdminProfilePhotoForm(
            $response->getContent(),
            'admin-profile-photo-removal-form'
        );
        $this->assertStringContainsString('method="POST"', $removalForm);
        $this->assertStringContainsString('action="' . $removeUrl . '"', $removalForm);
        $this->assertStringContainsString('name="_token"', $removalForm);
        $this->assertStringContainsString('name="_method" value="DELETE"', $removalForm);
    }

    private function extractAdminDeactivationForm(string $html): string
    {
        $matched = preg_match(
            '/<form\b(?=[^>]*\bid="admin-account-deactivation-form")[^>]*>.*?<\/form>/s',
            $html,
            $matches
        );

        $this->assertSame(1, $matched, 'The Admin deactivation form should render exactly once.');

        return $matches[0];
    }

    private function extractAdminProfilePhotoForm(string $html, string $formId): string
    {
        $pattern = '/<form\b(?=[^>]*\bid="' . preg_quote($formId, '/') . '")[^>]*>.*?<\/form>/s';
        $matched = preg_match($pattern, $html, $matches);

        $this->assertSame(1, $matched, "The Admin profile photo form [{$formId}] should render exactly once.");

        return $matches[0];
    }
}
