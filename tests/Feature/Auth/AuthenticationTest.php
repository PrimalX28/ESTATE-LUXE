<?php

namespace Tests\Feature\Auth;

use App\Models\AgencySetting;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Services\AgencySettingService;
use App\Support\AdminDashboardAccess;
use App\Support\CustomerRole;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use PragmaRX\Google2FAQRCode\Google2FA;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_screen_can_be_rendered(): void
    {
        $response = $this->get('/login');

        $response->assertOk()
            ->assertSee('Primary Navigation')
            ->assertSee('mobileMenuToggle', false)
            ->assertSee('id="openSignInBtn"', false)
            ->assertSee('id="openRegisterBtn"', false)
            ->assertSee('bg-luxe-primary', false)
            ->assertSee('btn-warm-primary', false)
            ->assertSee('Welcome back')
            ->assertSee('data-recaptcha-action="login"', false)
            ->assertSee('href="'.route('google').'"', false)
            ->assertSee('href="'.route('github').'"', false);
    }

    public function test_registration_and_password_reset_buttons_use_warm_brand_colors(): void
    {
        $this->get('/register')
            ->assertOk()
            ->assertSee('btn-warm-primary', false);

        $this->get('/forgot-password')
            ->assertOk()
            ->assertSee('btn-warm-primary', false);
    }

    public function test_users_can_authenticate_using_the_login_screen(): void
    {
        $user = User::factory()->create();

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('home', absolute: false));
    }

    public function test_administrators_are_redirected_to_the_dashboard_after_login(): void
    {
        $permission = Permission::create(['name' => 'manage roles', 'guard_name' => 'web']);
        $role = Role::create(['name' => 'role-administrator', 'guard_name' => 'web']);
        $role->givePermissionTo($permission);
        $user = User::factory()->create();
        $user->assignRole($role);

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect('/role-administrator/dashboard');
    }

    public function test_agents_without_web_permissions_are_redirected_to_the_agent_dashboard_after_login(): void
    {
        $role = Role::create(['name' => 'Agent', 'guard_name' => 'web']);
        $user = User::factory()->create();
        $user->assignRole($role);

        $this->assertSame(0, $role->permissions()->count());

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect(route('role.dashboard', ['roleSlug' => 'agent']));
    }

    public function test_admins_without_web_permissions_are_redirected_to_their_role_specific_dashboard_after_login(): void
    {
        $role = Role::create(['name' => 'Admin', 'guard_name' => 'web']);
        $user = User::factory()->create();
        $user->assignRole($role);

        $this->assertSame(0, $role->permissions()->count());

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect(route('role.dashboard', ['roleSlug' => 'admin']));
    }

    public function test_customers_are_redirected_to_the_public_homepage_after_login(): void
    {
        $role = CustomerRole::ensureExists();
        $user = User::factory()->create();
        $user->assignRole($role);

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect(route('home'));
    }

    public function test_users_with_stale_active_roles_are_redirected_to_role_recovery_after_login(): void
    {
        $agentRole = Role::create(['name' => 'Agent', 'guard_name' => 'web']);
        $unassignedAdminRole = Role::create(['name' => 'Admin', 'guard_name' => 'web']);
        $user = User::factory()->create();
        $user->assignRole($agentRole);

        $this->withSession(['active_role_id' => $unassignedAdminRole->id])
            ->post('/login', [
                'email' => $user->email,
                'password' => 'password',
            ])
            ->assertRedirect(route('active-role.recovery'));
    }

    public function test_authenticated_users_visiting_guest_routes_are_redirected_to_their_role_homepage(): void
    {
        $adminRole = Role::create(['name' => 'Admin', 'guard_name' => 'web']);
        $admin = User::factory()->create();
        $admin->assignRole($adminRole);

        $this->actingAs($admin)
            ->get(route('login'))
            ->assertRedirect(route('role.dashboard', ['roleSlug' => 'admin']));

        $agentRole = Role::create(['name' => 'Agent', 'guard_name' => 'web']);
        $agent = User::factory()->create();
        $agent->assignRole($agentRole);

        $this->actingAs($agent)
            ->get(route('login'))
            ->assertRedirect(route('role.dashboard', ['roleSlug' => 'agent']));

        $this->get(route('register'))
            ->assertRedirect(route('role.dashboard', ['roleSlug' => 'agent']));
        $this->get(route('dashboard'))->assertForbidden();

        $customerRole = CustomerRole::ensureExists();
        $customer = User::factory()->create();
        $customer->assignRole($customerRole);

        $this->actingAs($customer)
            ->get(route('login'))
            ->assertRedirect(route('home'));
    }

    public function test_two_factor_setup_generates_a_qr_code_with_the_configured_renderer(): void
    {
        $user = User::factory()->create();
        config(['app.name' => 'Configured Application']);
        $this->mockAgencySetting(null);

        $response = $this->actingAs($user)
            ->get(route('twofactor.setup'))
            ->assertOk()
            ->assertSee('btn-warm-primary', false)
            ->assertSee('Scan with your authenticator app')
            ->assertSee('<img src="data:image/svg+xml;base64,', false)
            ->assertSee('alt="Authenticator setup QR code"', false);

        $this->assertNotEmpty($user->fresh()->google2fa_secret);
        $this->assertSame(
            (new Google2FA)->getQRCodeInline(
                'Configured Application',
                $user->email,
                $user->fresh()->google2fa_secret
            ),
            $response->viewData('qrCode')
        );
    }

    public function test_two_factor_setup_uses_the_saved_agency_name_as_the_authenticator_issuer(): void
    {
        $user = User::factory()->create();
        $agencySetting = new AgencySetting(['agency_name' => 'Saved Agency']);
        $this->mockAgencySetting($agencySetting);

        $response = $this->actingAs($user)->get(route('twofactor.setup'))->assertOk();

        $this->assertSame(
            (new Google2FA)->getQRCodeInline(
                'Saved Agency',
                $user->email,
                $user->fresh()->google2fa_secret
            ),
            $response->viewData('qrCode')
        );
    }

    public function test_two_factor_setup_falls_back_to_the_official_agency_name_for_an_empty_setting(): void
    {
        $user = User::factory()->create();
        config(['app.name' => 'Configured Application']);
        $this->mockAgencySetting(new AgencySetting(['agency_name' => '  ']));

        $response = $this->actingAs($user)->get(route('twofactor.setup'))->assertOk();

        $this->assertSame(
            (new Google2FA)->getQRCodeInline(
                'ESTATE LUXE',
                $user->email,
                $user->fresh()->google2fa_secret
            ),
            $response->viewData('qrCode')
        );
    }

    public function test_authenticator_code_can_complete_two_factor_enrollment(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->get(route('twofactor.setup'))->assertOk();
        $secret = $user->fresh()->google2fa_secret;
        $code = app('pragmarx.google2fa')->getCurrentOtp($secret);

        $this->post(route('twofactor.enable'), ['code' => $code])
            ->assertRedirect(route('twofactor.setup'))
            ->assertSessionHas('success', 'Two-factor authentication enabled.');

        $this->assertTrue($user->fresh()->two_factor_enabled);
        $recoveryCodes = $user->fresh()->two_factor_recovery_codes;
        $this->assertIsArray($recoveryCodes);
        $this->assertCount(10, $recoveryCodes);
    }

    public function test_two_factor_routes_follow_the_active_role_and_reject_cross_role_requests(): void
    {
        $roles = collect(['quality reviewer', 'content manager'])
            ->map(fn (string $name) => Role::create(['name' => $name, 'guard_name' => 'web']));
        $user = User::factory()->create();
        $user->assignRole($roles);
        $slugs = $roles->mapWithKeys(fn (Role $role) => [
            $role->id => AdminDashboardAccess::slugFor($role),
        ]);
        $firstRole = $roles->first();
        $secondRole = $roles->last();
        $firstSlug = $slugs[$firstRole->id];
        $secondSlug = $slugs[$secondRole->id];

        $this->actingAs($user)
            ->withSession(['active_role_id' => $firstRole->id])
            ->get(route('role.twofactor.setup', ['roleSlug' => $firstSlug]))
            ->assertOk()
            ->assertSee('action="'.route('role.twofactor.enable', ['roleSlug' => $firstSlug]).'"', false);

        $this->get(route('role.twofactor.setup', ['roleSlug' => $secondSlug]))->assertForbidden();
        $this->post(route('role.twofactor.enable', ['roleSlug' => $secondSlug]), ['code' => '000000'])
            ->assertForbidden();
        $this->get(route('twofactor.setup'))
            ->assertStatus(307)
            ->assertRedirect(route('role.twofactor.setup', ['roleSlug' => $firstSlug]));
        $this->post(route('twofactor.enable'), ['code' => '000000'])
            ->assertStatus(307)
            ->assertRedirect(route('role.twofactor.enable', ['roleSlug' => $firstSlug]));
        $this->post(route('twofactor.disable'))
            ->assertStatus(307)
            ->assertRedirect(route('role.twofactor.disable', ['roleSlug' => $firstSlug]));

        foreach ($roles as $role) {
            $slug = $slugs[$role->id];

            $this->post(route('active-role.update'), ['role_id' => $role->id])
                ->assertRedirect(route('role.dashboard', ['roleSlug' => $slug]));
            $this->get(route('role.twofactor.setup', ['roleSlug' => $slug]))
                ->assertOk()
                ->assertSee('action="'.route('role.twofactor.enable', ['roleSlug' => $slug]).'"', false);

            $code = app('pragmarx.google2fa')->getCurrentOtp($user->fresh()->google2fa_secret);
            $this->post(route('role.twofactor.enable', ['roleSlug' => $slug]), ['code' => $code])
                ->assertRedirect(route('role.twofactor.setup', ['roleSlug' => $slug]))
                ->assertSessionHas('success', 'Two-factor authentication enabled.');

            $this->assertTrue($user->fresh()->two_factor_enabled);

            $this->post(route('role.twofactor.disable', ['roleSlug' => $slug]))
                ->assertRedirect(route('role.twofactor.setup', ['roleSlug' => $slug]))
                ->assertSessionHas('success', 'Two-factor authentication disabled.');

            $this->assertFalse($user->fresh()->two_factor_enabled);
        }
    }

    public function test_api_two_factor_actions_are_not_redirected_to_role_web_routes(): void
    {
        $role = Role::create(['name' => 'api access', 'guard_name' => 'web']);
        $user = User::factory()->create();
        $user->forceFill(['two_factor_confirmed_at' => now()])->save();
        $user->assignRole($role);

        $response = $this->actingAs($user, 'api')
            ->post('/api/v1/two-factor/disable');

        $response->assertStatus(302);
        $this->assertStringNotContainsString(
            '/'.AdminDashboardAccess::slugFor($role).'/two-factor/disable',
            $response->headers->get('Location')
        );
        $this->assertFalse($user->fresh()->two_factor_enabled);
    }

    public function test_recovery_code_migration_repairs_a_missing_column_without_dropping_codes_on_rollback(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('two_factor_recovery_codes');
        });

        $migration = require database_path('migrations/2026_11_21_000003_add_two_factor_recovery_codes_to_users_table.php');
        $migration->up();

        $this->assertTrue(Schema::hasColumn('users', 'two_factor_recovery_codes'));
        $recoveryCodesColumn = collect(Schema::getColumns('users'))
            ->firstWhere('name', 'two_factor_recovery_codes');
        $this->assertTrue($recoveryCodesColumn['nullable']);

        $user = User::factory()->create();
        $user->two_factor_recovery_codes = ['hashed-code'];
        $user->save();

        $migration->down();

        $this->assertSame(['hashed-code'], $user->fresh()->two_factor_recovery_codes);
    }

    public function test_users_with_two_factor_enabled_must_verify_before_authentication(): void
    {
        $user = User::factory()->create();
        $user->forceFill([
            'two_factor_confirmed_at' => now(),
            'two_factor_secret' => 'test-secret',
        ])->save();

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect(route('twofactor.verify'));

        $this->assertGuest();
        $this->get(route('twofactor.verify'))
            ->assertOk()
            ->assertSessionHas('2fa:web:user:id', $user->id);
    }

    public function test_successful_two_factor_verification_completes_web_login(): void
    {
        $user = User::factory()->create();
        $user->forceFill([
            'two_factor_confirmed_at' => now(),
            'two_factor_secret' => 'test-secret',
        ])->save();
        $google2fa = \Mockery::mock();
        $google2fa->shouldReceive('verifyKey')->once()->with('test-secret', '123456')->andReturnTrue();
        $this->app->instance('pragmarx.google2fa', $google2fa);

        $response = $this->withSession(['2fa:web:user:id' => $user->id])
            ->post(route('twofactor.verify.post'), ['code' => '123456'])
            ->assertRedirect(route('home'));

        $this->assertAuthenticatedAs($user);
        $response->assertSessionMissing('2fa:web:user:id');
        $this->assertArrayNotHasKey('google2fa_secret', $user->toArray());
        $this->assertArrayNotHasKey('two_factor_secret', $user->toArray());
    }

    public function test_users_can_not_authenticate_with_invalid_password(): void
    {
        $user = User::factory()->create();

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ]);

        $this->assertGuest();
    }

    public function test_inactive_users_cannot_authenticate_through_web_login(): void
    {
        $user = User::factory()->create();
        $user->forceFill(['is_active' => false])->save();

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_inactive_user_cannot_complete_pending_web_two_factor_login(): void
    {
        $user = User::factory()->create();
        $user->forceFill([
            'is_active' => false,
            'two_factor_confirmed_at' => now(),
            'two_factor_secret' => 'test-secret',
        ])->save();

        $response = $this->withSession(['2fa:web:user:id' => $user->id])
            ->post(route('twofactor.verify.post'), ['code' => '123456']);

        $response->assertRedirect(route('login'));
        $response->assertSessionMissing('2fa:web:user:id');
        $this->assertGuest();
    }

    public function test_inactive_user_cannot_view_pending_web_two_factor_form(): void
    {
        $user = User::factory()->create();
        $user->forceFill([
            'is_active' => false,
            'two_factor_confirmed_at' => now(),
            'two_factor_secret' => 'test-secret',
        ])->save();

        $response = $this->withSession(['2fa:web:user:id' => $user->id])
            ->get(route('twofactor.verify'));

        $response->assertRedirect(route('login'));
        $response->assertSessionMissing('2fa:web:user:id');
        $this->assertGuest();
    }

    public function test_inactive_user_cannot_login_through_api(): void
    {
        $user = User::factory()->create();
        $user->forceFill(['is_active' => false])->save();

        $this->postJson('/api/auth/login', [
            'email' => $user->email,
            'password' => 'password',
        ])->assertStatus(401)
            ->assertJson([
                'success' => false,
                'message' => 'Invalid credentials',
            ]);
    }

    public function test_inactive_user_cannot_receive_api_two_factor_challenge(): void
    {
        $user = User::factory()->create();
        $user->forceFill([
            'is_active' => false,
            'two_factor_confirmed_at' => now(),
            'two_factor_secret' => 'test-secret',
        ])->save();

        $this->postJson('/api/auth/login', [
            'email' => $user->email,
            'password' => 'password',
        ])
            ->assertStatus(401)
            ->assertJson([
                'success' => false,
                'message' => 'Invalid credentials',
            ])
            ->assertJsonMissing(['two_factor' => true]);
    }

    public function test_users_can_logout(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/logout');

        $this->assertGuest();
        $response->assertRedirect('/');
    }

    public function test_dashboard_requires_authentication(): void
    {
        $this->get(route('dashboard'))->assertRedirect(route('login'));
    }

    public function test_dashboard_requires_a_verified_email(): void
    {
        $this->actingAs(User::factory()->unverified()->create())
            ->get(route('dashboard'))
            ->assertRedirect(route('verification.notice'));
    }

    public function test_profile_routes_require_authentication(): void
    {
        $this->get(route('profile.edit'))->assertRedirect(route('login'));
    }

    private function mockAgencySetting(?AgencySetting $setting): void
    {
        $this->mock(AgencySettingService::class, function ($mock) use ($setting): void {
            $mock->shouldReceive('applyConfiguredTimezone')->once();
            $mock->shouldReceive('get')->once()->andReturn($setting);
            $mock->shouldReceive('resolveAgencyName')
                ->with($setting)
                ->andReturn(trim((string) ($setting?->agency_name ?? '')) ?: AgencySettingService::DEFAULT_AGENCY_NAME);
        });
    }
}
