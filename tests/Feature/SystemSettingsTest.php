<?php

namespace Tests\Feature;

use App\Contracts\AgencySettingInterface;
use App\Models\Address;
use App\Models\AgencySetting;
use App\Models\Country;
use App\Models\District;
use App\Models\Permission;
use App\Models\Property;
use App\Models\PropertyCategory;
use App\Models\PropertyListing;
use App\Models\PropertyOwner;
use App\Models\Role;
use App\Models\State;
use App\Models\Township;
use App\Models\User;
use App\Models\Ward;
use App\Services\AgencySettingService;
use App\Support\CustomerRole;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;
use RuntimeException;

class SystemSettingsTest extends TestCase
{
    use DatabaseTransactions;

    private array $permissionNames = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->permissionNames = ['manage settings'];
    }

    public function test_authorized_admin_can_view_settings(): void
    {
        [$admin, $adminRole] = $this->createAdmin();
        $address = $this->createAddress();
        $this->putSettingValues($address);

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->get(route('role.settings.edit', ['roleSlug' => 'admin']))
            ->assertOk()
            ->assertSee('System Settings')
            ->assertSee('Agency Name')
            ->assertSee("@click=\"activeSettingsSection = 'contact-information'\"", false)
            ->assertSee(":class=\"activeSettingsSection === 'contact-information' ? 'bg-luxe-accent' : 'border border-luxe-border'\"", false);
    }

    public function test_missing_settings_uses_estate_luxe_for_the_form_and_document_title(): void
    {
        config(['app.name' => 'Configured Application']);
        [$admin, $adminRole] = $this->createAdmin();
        AgencySetting::query()->whereKey(1)->delete();

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->get(route('role.settings.edit', ['roleSlug' => 'admin']))
            ->assertOk()
            ->assertSee('<title>System Settings - ESTATE LUXE</title>', false)
            ->assertSee('value="ESTATE LUXE"', false)
            ->assertDontSee('Configured Application');
    }

    public function test_saved_agency_name_takes_precedence_over_application_name(): void
    {
        config(['app.name' => 'Configured Application']);
        [$admin, $adminRole] = $this->createAdmin();
        $address = $this->createAddress();
        $this->putSettingValues($address);
        AgencySetting::query()->whereKey(1)->update(['agency_name' => 'Saved Agency']);

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->get(route('role.settings.edit', ['roleSlug' => 'admin']))
            ->assertOk()
            ->assertSee('<title>System Settings - Saved Agency</title>', false)
            ->assertSee('value="Saved Agency"', false)
            ->assertDontSee('value="ESTATE LUXE"', false);
    }

    public function test_authorized_admin_can_update_settings(): void
    {
        [$admin, $adminRole] = $this->createAdmin();
        $address = $this->createAddress();
        $this->putSettingValues($address);
        $newAddress = $this->createAddress();
        $payload = $this->validPayload($newAddress);
        $payload['timezone'] = 'Asia/Bangkok';

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->put(route('role.settings.update', ['roleSlug' => 'admin']), $payload)
            ->assertRedirect(route('role.settings.edit', ['roleSlug' => 'admin']))
            ->assertSessionHas('success');

        $settings = AgencySetting::query()->findOrFail(1);
        $this->assertSame('Updated ESTATE LUXE', $settings->agency_name);
        $this->assertSame('updated@example.com', $settings->email);
        $this->assertSame('+95 9 987654321', $settings->phone);
        $this->assertSame('USD', $settings->currency);
        $this->assertSame('Asia/Bangkok', $settings->timezone);
        $this->assertSame($address->id, $settings->address_id);
        $this->assertSame($payload['address_line'], $address->fresh()->address_line);

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->get(route('role.settings.edit', ['roleSlug' => 'admin']))
            ->assertOk()
            ->assertSee('value="Updated ESTATE LUXE"', false)
            ->assertSee('value="updated@example.com"', false)
            ->assertSee('value="+95 9 987654321"', false)
            ->assertSee('value="'.$payload['house_number'].'"', false)
            ->assertSee('value="'.$payload['address_line'].'"', false)
            ->assertSee('value="'.$payload['ward_id'].'" selected', false)
            ->assertSee('value="USD" selected', false)
            ->assertSee('value="Asia/Bangkok" selected', false);
    }

    public function test_admin_can_upload_and_view_agency_profile_image(): void
    {
        Storage::fake('private');
        [$admin, $adminRole] = $this->createAdmin();
        $address = $this->createAddress();
        $payload = $this->validPayload($address);
        $payload['profile_image'] = UploadedFile::fake()->createWithContent(
            'agency-profile.png',
            file_get_contents(public_path('rbac-logo.png'))
        );

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->get(route('role.settings.edit', ['roleSlug' => 'admin']))
            ->assertOk()
            ->assertSee('enctype="multipart/form-data"', false)
            ->assertSee('name="profile_image"', false)
            ->assertSee('Agency Logo / Profile Photo');

        $this->put(route('role.settings.update', ['roleSlug' => 'admin']), $payload)
            ->assertRedirect(route('role.settings.edit', ['roleSlug' => 'admin']))
            ->assertSessionHas('success');

        $imagePath = AgencySetting::query()->findOrFail(1)->profile_image_path;
        $this->assertIsString($imagePath);
        $this->assertStringStartsWith('agency-profile/', $imagePath);
        Storage::disk('private')->assertExists($imagePath);

        $this->get(route('agency.profile-image'))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/png')
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        $this->get(route('role.settings.edit', ['roleSlug' => 'admin']))
            ->assertOk()
            ->assertSee('src="'.route('agency.profile-image').'"', false)
            ->assertSee('class="h-8 w-8 rounded border border-[#C6A15B]/50 bg-white p-0.5 object-contain"', false)
            ->assertSee('data-agency-information-logo', false)
            ->assertSee('alt="Current agency profile"', false);

        auth()->logout();

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('src="'.route('agency.profile-image').'"', false);
    }

    public function test_non_image_agency_profile_upload_is_rejected(): void
    {
        [$admin, $adminRole] = $this->createAdmin();
        $payload = $this->validPayload();
        $payload['profile_image'] = UploadedFile::fake()->create('agency-profile.pdf', 100, 'application/pdf');

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->from(route('role.settings.edit', ['roleSlug' => 'admin']))
            ->put(route('role.settings.update', ['roleSlug' => 'admin']), $payload)
            ->assertSessionHasErrors(['profile_image']);
    }

    public function test_admin_can_create_and_reopen_a_registered_address(): void
    {
        [$admin, $adminRole] = $this->createAdmin();
        $sourceAddress = $this->createAddress();
        $payload = $this->validPayload($sourceAddress);
        $addressCount = Address::query()->count();

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->put(route('role.settings.update', ['roleSlug' => 'admin']), $payload)
            ->assertRedirect(route('role.settings.edit', ['roleSlug' => 'admin']))
            ->assertSessionHasNoErrors();

        $setting = AgencySetting::query()->with('address')->findOrFail(1);
        $this->assertNotSame($sourceAddress->id, $setting->address_id);
        $this->assertSame($addressCount + 1, Address::query()->count());
        $this->assertSame($payload['address_line'], $setting->address->address_line);
        $this->assertSame((int) $payload['ward_id'], (int) $setting->address->ward_id);

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->get(route('role.settings.edit', ['roleSlug' => 'admin']))
            ->assertOk()
            ->assertSee('value="'.$payload['address_line'].'"', false)
            ->assertSee('value="'.$payload['country_id'].'" selected', false)
            ->assertSee('value="'.$payload['state_id'].'" selected', false)
            ->assertSee('value="'.$payload['district_id'].'" selected', false)
            ->assertSee('value="'.$payload['township_id'].'" selected', false)
            ->assertSee('value="'.$payload['ward_id'].'" selected', false);
    }

    public function test_admin_can_update_registered_address_without_creating_duplicates(): void
    {
        [$admin, $adminRole] = $this->createAdmin();
        $registeredAddress = $this->createAddress();
        $this->putSettingValues($registeredAddress);
        $sourceAddress = $this->createAddress();
        $payload = $this->validPayload($sourceAddress);
        $payload['house_number'] = '44B';
        $payload['address_line'] = 'New Harbor Road';
        $addressCount = Address::query()->count();

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->put(route('role.settings.update', ['roleSlug' => 'admin']), $payload)
            ->assertSessionHasNoErrors();

        $setting = AgencySetting::query()->with('address')->findOrFail(1);
        $this->assertSame($registeredAddress->id, $setting->address_id);
        $this->assertSame($addressCount, Address::query()->count());
        $this->assertSame('44B', $setting->address->house_number);
        $this->assertSame('New Harbor Road', $setting->address->address_line);

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->get(route('role.settings.edit', ['roleSlug' => 'admin']))
            ->assertOk()
            ->assertSee('value="44B"', false)
            ->assertSee('value="New Harbor Road"', false);
    }

    public function test_update_creates_dedicated_address_when_current_address_is_used_by_property(): void
    {
        [$admin, $adminRole] = $this->createAdmin();
        $sharedAddress = $this->createAddress();
        $this->createHistoricalListing($sharedAddress);
        $this->putSettingValues($sharedAddress);
        $originalAddressLine = $sharedAddress->address_line;
        $sourceAddress = $this->createAddress();
        $payload = $this->validPayload($sourceAddress);
        $payload['address_line'] = 'Agency-only address';
        $addressCount = Address::query()->count();

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->put(route('role.settings.update', ['roleSlug' => 'admin']), $payload)
            ->assertSessionHasNoErrors();

        $setting = AgencySetting::query()->findOrFail(1);
        $this->assertNotSame($sharedAddress->id, $setting->address_id);
        $this->assertSame($addressCount + 1, Address::query()->count());
        $this->assertSame($originalAddressLine, $sharedAddress->fresh()->address_line);
        $this->assertSame('Agency-only address', $setting->address->address_line);
    }

    public function test_settings_navigation_is_visible_only_to_authorized_active_admin(): void
    {
        [$admin, $adminRole] = $this->createAdmin();
        $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->get(route('role.dashboard', ['roleSlug' => 'admin']))
            ->assertOk()
            ->assertSee(route('role.settings.edit', ['roleSlug' => 'admin']), false);

        [$unprivilegedAdmin, $unprivilegedAdminRole] = $this->createUserWithRole('Admin');
        $unprivilegedAdminRole->syncPermissions([]);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->actingAs($unprivilegedAdmin)
            ->withSession(['active_role_id' => $unprivilegedAdminRole->id])
            ->get(route('role.dashboard', ['roleSlug' => 'admin']))
            ->assertOk()
            ->assertDontSee(route('role.settings.edit', ['roleSlug' => 'admin']), false);

        [$agent, $agentRole] = $this->createUserWithRole('Agent');
        $permission = Permission::query()->firstOrCreate([
            'name' => 'manage settings',
            'guard_name' => 'web',
        ]);
        $agentRole->givePermissionTo($permission);

        $this->actingAs($agent)
            ->withSession(['active_role_id' => $agentRole->id])
            ->get(route('role.dashboard', ['roleSlug' => 'agent']))
            ->assertOk()
            ->assertDontSee(route('role.settings.edit', ['roleSlug' => 'agent']), false);
    }

    public function test_agent_is_denied(): void
    {
        [$agent, $agentRole] = $this->createUserWithRole('Agent');
        $address = $this->createAddress();
        $this->putSettingValues($address);
        $original = AgencySetting::query()->findOrFail(1)->agency_name;

        $this->actingAs($agent)
            ->withSession(['active_role_id' => $agentRole->id])
            ->get(route('role.settings.edit', ['roleSlug' => 'agent']))
            ->assertForbidden();

        $this->actingAs($agent)
            ->withSession(['active_role_id' => $agentRole->id])
            ->put(route('role.settings.update', ['roleSlug' => 'agent']), $this->validPayload($address))
            ->assertForbidden();

        $this->assertSame($original, AgencySetting::query()->findOrFail(1)->agency_name);
    }

    public function test_customer_is_denied(): void
    {
        [$customer, $customerRole] = $this->createUserWithRole(CustomerRole::NAME);
        $address = $this->createAddress();
        $this->putSettingValues($address);
        $original = AgencySetting::query()->findOrFail(1)->agency_name;

        $this->actingAs($customer)
            ->withSession(['active_role_id' => $customerRole->id])
            ->get(route('role.settings.edit', ['roleSlug' => 'customer']))
            ->assertForbidden();

        $this->actingAs($customer)
            ->withSession(['active_role_id' => $customerRole->id])
            ->put(route('role.settings.update', ['roleSlug' => 'customer']), $this->validPayload($address))
            ->assertForbidden();

        $this->assertSame($original, AgencySetting::query()->findOrFail(1)->agency_name);
    }

    public function test_admin_without_required_permission_is_denied(): void
    {
        [$admin, $adminRole] = $this->createUserWithRole('Admin');
        $address = $this->createAddress();
        $this->putSettingValues($address);
        $original = AgencySetting::query()->findOrFail(1)->toArray();

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->get(route('role.settings.edit', ['roleSlug' => 'admin']))
            ->assertForbidden();

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->put(route('role.settings.update', ['roleSlug' => 'admin']), $this->validPayload($address))
            ->assertForbidden();

        $this->assertSame($original['agency_name'], AgencySetting::query()->findOrFail(1)->agency_name);
    }

    public function test_dual_role_authorization_respects_active_role(): void
    {
        $permission = Permission::query()->firstOrCreate([
            'name' => 'manage settings',
            'guard_name' => 'web',
        ]);
        $adminRole = Role::query()->firstOrCreate(['name' => 'Admin', 'guard_name' => 'web']);
        $customerRole = Role::query()->firstOrCreate(['name' => CustomerRole::NAME, 'guard_name' => 'web']);
        $adminRole->givePermissionTo($permission);
        $user = User::factory()->create();
        $user->assignRole([$adminRole, $customerRole]);

        $this->actingAs($user)
            ->withSession(['active_role_id' => $adminRole->id])
            ->get(route('role.settings.edit', ['roleSlug' => 'admin']))
            ->assertOk();

        $address = $this->createAddress();
        $this->actingAs($user)
            ->withSession(['active_role_id' => $adminRole->id])
            ->put(route('role.settings.update', ['roleSlug' => 'admin']), $this->validPayload($address))
            ->assertSessionHasNoErrors();

        $this->actingAs($user)
            ->withSession(['active_role_id' => $customerRole->id])
            ->get(route('role.settings.edit', ['roleSlug' => 'customer']))
            ->assertForbidden();

        $this->actingAs($user)
            ->withSession(['active_role_id' => $customerRole->id])
            ->put(route('role.settings.update', ['roleSlug' => 'customer']), $this->validPayload($address))
            ->assertForbidden();
    }

    public function test_agent_and_customer_roles_cannot_access_settings(): void
    {
        $agentRole = Role::query()->firstOrCreate(['name' => 'Agent', 'guard_name' => 'web']);
        $customerRole = Role::query()->firstOrCreate(['name' => CustomerRole::NAME, 'guard_name' => 'web']);
        $permission = Permission::query()->firstOrCreate([
            'name' => 'manage settings',
            'guard_name' => 'web',
        ]);
        $agentRole->givePermissionTo($permission);
        $customerRole->givePermissionTo($permission);
        $user = User::factory()->create();
        $user->assignRole([$agentRole, $customerRole]);
        $address = $this->createAddress();
        $this->putSettingValues($address);
        $original = AgencySetting::query()->findOrFail(1)->agency_name;

        $this->actingAs($user)
            ->withSession(['active_role_id' => $agentRole->id])
            ->get(route('role.settings.edit', ['roleSlug' => 'agent']))
            ->assertForbidden();

        $this->actingAs($user)
            ->withSession(['active_role_id' => $agentRole->id])
            ->put(route('role.settings.update', ['roleSlug' => 'agent']), $this->validPayload($address))
            ->assertForbidden();

        $this->actingAs($user)
            ->withSession(['active_role_id' => $customerRole->id])
            ->get(route('role.settings.edit', ['roleSlug' => 'customer']))
            ->assertForbidden();

        $this->actingAs($user)
            ->withSession(['active_role_id' => $customerRole->id])
            ->put(route('role.settings.update', ['roleSlug' => 'customer']), $this->validPayload($address))
            ->assertForbidden();

        $this->assertSame($original, AgencySetting::query()->findOrFail(1)->agency_name);
    }

    public function test_legacy_super_admin_role_cannot_access_settings(): void
    {
        $permission = Permission::query()->firstOrCreate([
            'name' => 'manage settings',
            'guard_name' => 'web',
        ]);
        $role = Role::query()->firstOrCreate(['name' => 'super-admin', 'guard_name' => 'web']);
        $role->givePermissionTo($permission);
        $user = User::factory()->create();
        $user->assignRole($role);
        $address = $this->createAddress();
        $this->putSettingValues($address);
        $original = AgencySetting::query()->findOrFail(1)->agency_name;

        $this->actingAs($user)
            ->withSession(['active_role_id' => $role->id])
            ->get(route('role.settings.edit', ['roleSlug' => 'super-admin']))
            ->assertForbidden();

        $this->actingAs($user)
            ->withSession(['active_role_id' => $role->id])
            ->put(route('role.settings.update', ['roleSlug' => 'super-admin']), $this->validPayload($address))
            ->assertForbidden();

        $this->assertSame($original, AgencySetting::query()->findOrFail(1)->agency_name);
    }

    public function test_invalid_email_is_rejected(): void
    {
        [$admin, $adminRole] = $this->createAdmin();
        $address = $this->createAddress();
        $payload = $this->validPayload($address);
        $payload['email'] = 'not-an-email';

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->from(route('role.settings.edit', ['roleSlug' => 'admin']))
            ->put(route('role.settings.update', ['roleSlug' => 'admin']), $payload)
            ->assertSessionHasErrors(['email']);
    }

    public function test_invalid_phone_is_rejected(): void
    {
        [$admin, $adminRole] = $this->createAdmin();
        $address = $this->createAddress();
        $payload = $this->validPayload($address);
        $payload['phone'] = 'phone-@@@';

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->put(route('role.settings.update', ['roleSlug' => 'admin']), $payload)
            ->assertSessionHasErrors(['phone']);
    }

    public function test_unsupported_currency_is_rejected(): void
    {
        [$admin, $adminRole] = $this->createAdmin();
        $address = $this->createAddress();
        $payload = $this->validPayload($address);
        $payload['currency'] = 'EUR';

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->put(route('role.settings.update', ['roleSlug' => 'admin']), $payload)
            ->assertSessionHasErrors(['currency']);
    }

    public function test_invalid_timezone_is_rejected(): void
    {
        [$admin, $adminRole] = $this->createAdmin();
        $address = $this->createAddress();
        $payload = $this->validPayload($address);
        $payload['timezone'] = 'Invalid/Timezone';

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->put(route('role.settings.update', ['roleSlug' => 'admin']), $payload)
            ->assertSessionHasErrors(['timezone']);
    }

    public function test_invalid_address_is_rejected(): void
    {
        [$admin, $adminRole] = $this->createAdmin();
        $payload = $this->validPayload();
        $payload['ward_id'] = 999999999;

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->put(route('role.settings.update', ['roleSlug' => 'admin']), $payload)
            ->assertSessionHasErrors(['ward_id']);
    }

    public function test_address_hierarchy_must_match_the_selected_parent_locations(): void
    {
        [$admin, $adminRole] = $this->createAdmin();
        $address = $this->createAddress();
        $otherAddress = $this->createAddress();
        $payload = $this->validPayload($address);
        $payload['ward_id'] = $otherAddress->ward_id;

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->put(route('role.settings.update', ['roleSlug' => 'admin']), $payload)
            ->assertSessionHasErrors(['ward_id']);
    }

    public function test_incomplete_address_is_rejected_without_creating_settings_or_address(): void
    {
        [$admin, $adminRole] = $this->createAdmin();
        $payload = $this->validPayload();
        unset($payload['address_line']);
        $addressCount = Address::query()->count();

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->put(route('role.settings.update', ['roleSlug' => 'admin']), $payload)
            ->assertSessionHasErrors(['address_line']);

        $this->assertDatabaseCount('agency_settings', 0);
        $this->assertSame($addressCount, Address::query()->count());
    }

    public function test_singleton_id_remains_one(): void
    {
        [$admin, $adminRole] = $this->createAdmin();
        $address = $this->createAddress();
        $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->put(route('role.settings.update', ['roleSlug' => 'admin']), $this->validPayload($address))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseCount('agency_settings', 1);
        $this->assertSame(1, (int) AgencySetting::query()->firstOrFail()->getKey());
    }

    public function test_settings_timezone_is_applied_on_each_web_request_and_missing_record_is_safe(): void
    {
        $configuredTimezone = config('app.timezone');
        $phpTimezone = date_default_timezone_get();
        AgencySetting::query()->whereKey(1)->delete();

        Route::middleware('web')->get('/_testing/agency-settings-timezone', function () {
            return response()->json([
                'app_timezone' => config('app.timezone'),
                'php_timezone' => date_default_timezone_get(),
            ]);
        });

        $this->get('/_testing/agency-settings-timezone')
            ->assertOk()
            ->assertJsonPath('app_timezone', $configuredTimezone)
            ->assertJsonPath('php_timezone', $configuredTimezone);

        $address = $this->createAddress();
        $this->putSettingValues($address);
        AgencySetting::query()->whereKey(1)->update(['timezone' => 'Asia/Bangkok']);

        $this->get('/_testing/agency-settings-timezone')
            ->assertOk()
            ->assertJsonPath('app_timezone', 'Asia/Bangkok')
            ->assertJsonPath('php_timezone', 'Asia/Bangkok');

        AgencySetting::query()->whereKey(1)->update(['timezone' => 'Asia/Singapore']);

        $this->get('/_testing/agency-settings-timezone')
            ->assertOk()
            ->assertJsonPath('app_timezone', 'Asia/Singapore')
            ->assertJsonPath('php_timezone', 'Asia/Singapore');

        $this->assertSame($configuredTimezone, config('app.timezone'));
        $this->assertSame($phpTimezone, date_default_timezone_get());
    }

    public function test_submitted_id_cannot_create_or_change_the_singleton(): void
    {
        [$admin, $adminRole] = $this->createAdmin();
        $address = $this->createAddress();
        $payload = $this->validPayload($address);
        $payload['id'] = 2;

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->put(route('role.settings.update', ['roleSlug' => 'admin']), $payload)
            ->assertSessionHasNoErrors();

        $this->assertDatabaseCount('agency_settings', 1);
        $this->assertSame(1, (int) AgencySetting::query()->firstOrFail()->getKey());
    }

    public function test_historical_property_listing_currency_remains_unchanged(): void
    {
        [$admin, $adminRole] = $this->createAdmin();
        $address = $this->createAddress();
        $listing = $this->createHistoricalListing($address);
        $payload = $this->validPayload($address);
        $payload['currency'] = 'USD';

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->put(route('role.settings.update', ['roleSlug' => 'admin']), $payload)
            ->assertSessionHasNoErrors();

        $this->assertSame('SGD', $listing->fresh()->currency);
    }

    public function test_failed_update_does_not_partially_persist_data(): void
    {
        [$admin, $adminRole] = $this->createAdmin();
        $address = $this->createAddress();
        $this->putSettingValues($address);
        $payload = $this->validPayload($address);
        $payload['agency_name'] = 'Should Not Persist';
        $payload['timezone'] = 'Invalid/Timezone';

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->put(route('role.settings.update', ['roleSlug' => 'admin']), $payload)
            ->assertSessionHasErrors(['timezone']);

        $this->assertSame('ESTATE LUXE', AgencySetting::query()->findOrFail(1)->agency_name);
    }

    public function test_persistence_failure_rolls_back_the_settings_transaction(): void
    {
        $address = $this->createAddress();
        $this->putSettingValues($address);
        $repository = new class implements AgencySettingInterface {
            public function getSingleton(): ?AgencySetting
            {
                return AgencySetting::query()->find(1);
            }

            public function getTimezone(): ?string
            {
                return AgencySetting::query()->whereKey(1)->value('timezone');
            }

            public function persist(array $attributes): AgencySetting
            {
                AgencySetting::query()
                    ->whereKey(1)
                    ->update(['agency_name' => $attributes['agency_name']]);

                throw new RuntimeException('Simulated settings persistence failure.');
            }
        };
        $this->app->instance(AgencySettingInterface::class, $repository);

        try {
            app(AgencySettingService::class)->update([
                'agency_name' => 'Should Not Persist',
            ]);
            $this->fail('The simulated persistence failure was not thrown.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Simulated settings persistence failure.', $exception->getMessage());
        }

        $this->assertSame('ESTATE LUXE', AgencySetting::query()->findOrFail(1)->agency_name);
    }

    public function test_successful_update_preserves_address_relationship(): void
    {
        [$admin, $adminRole] = $this->createAdmin();
        $address = $this->createAddress();
        $this->putSettingValues($address);

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->put(route('role.settings.update', ['roleSlug' => 'admin']), $this->validPayload($address))
            ->assertSessionHasNoErrors();

        $setting = AgencySetting::query()->with('address.ward.township.district.stateRegion.country')->findOrFail(1);
        $this->assertSame($address->id, $setting->address_id);
        $this->assertNotNull($setting->address);
        $this->assertNotNull($setting->address->ward);
        $this->assertNotNull($setting->address->ward->township);
    }

    private function createAdmin(): array
    {
        $permission = Permission::query()->firstOrCreate([
            'name' => 'manage settings',
            'guard_name' => 'web',
        ]);
        $role = Role::query()->firstOrCreate([
            'name' => 'Admin',
            'guard_name' => 'web',
        ]);
        $role->givePermissionTo($permission);
        $user = User::factory()->create();
        $user->assignRole($role);

        return [$user, $role];
    }

    private function createUserWithRole(string $roleName): array
    {
        $role = Role::query()->firstOrCreate([
            'name' => $roleName,
            'guard_name' => 'web',
        ]);
        $user = User::factory()->create();
        $user->assignRole($role);

        return [$user, $role];
    }

    private function createAddress(): Address
    {
        $suffix = Str::lower(Str::random(8));
        $country = Country::create(['name' => 'Country '.$suffix, 'iso_code' => null]);
        $state = State::create([
            'country_id' => $country->id,
            'name' => 'State '.$suffix,
        ]);
        $district = District::create([
            'state_region_id' => $state->id,
            'name' => 'District '.$suffix,
        ]);
        $township = Township::create([
            'district_id' => $district->id,
            'name' => 'Township '.$suffix,
        ]);
        $ward = Ward::create([
            'township_id' => $township->id,
            'name' => 'Ward '.$suffix,
        ]);

        return Address::create([
            'ward_id' => $ward->id,
            'address_line' => 'No. 12, Golden Avenue, '.$suffix,
        ]);
    }

    private function putSettingValues(Address $address): void
    {
        AgencySetting::query()->updateOrCreate(
            ['id' => 1],
            [
                'agency_name' => 'ESTATE LUXE',
                'email' => 'agency@example.com',
                'phone' => '+95 9 123456789',
                'address_id' => $address->id,
                'currency' => 'MMK',
                'timezone' => 'Asia/Yangon',
            ]
        );
    }

    private function validPayload(?Address $address = null): array
    {
        $address ??= $this->createAddress();
        $address->loadMissing('ward.township.district.stateRegion');
        $ward = $address->ward;
        $township = $ward->township;
        $district = $township->district;
        $state = $district->stateRegion;

        return [
            'agency_name' => 'Updated ESTATE LUXE',
            'email' => 'updated@example.com',
            'phone' => '+95 9 987654321',
            'house_number' => '12',
            'building_name' => $address->building_name,
            'address_line' => $address->address_line,
            'unit' => $address->unit,
            'postal_code' => $address->postal_code,
            'country_id' => $state->country_id,
            'state_id' => $state->id,
            'district_id' => $district->id,
            'township_id' => $township->id,
            'ward_id' => $ward->id,
            'currency' => 'USD',
            'timezone' => 'Asia/Yangon',
        ];
    }

    private function createHistoricalListing(Address $address): PropertyListing
    {
        $suffix = Str::lower(Str::random(8));
        $category = PropertyCategory::create([
            'name' => 'Category '.$suffix,
            'slug' => 'category-'.$suffix,
            'is_active' => true,
        ]);
        $owner = PropertyOwner::create(['name' => 'Owner '.$suffix]);

        $property = Property::create([
            'category_id' => $category->id,
            'owner_id' => $owner->id,
            'created_by' => User::factory()->create()->id,
            'property_code' => 'PROP-'.$suffix,
            'title' => 'Historical Property '.$suffix,
            'slug' => 'historical-property-'.$suffix,
            'description' => 'Historical listing currency test.',
            'garage_spaces' => 0,
            'address_id' => $address->id,
            'approval_status' => 'pending',
        ]);

        return PropertyListing::create([
            'property_id' => $property->id,
            'purpose' => 'sale',
            'price' => 100000,
            'currency' => 'SGD',
            'listing_status' => 'available',
        ]);
    }
}
