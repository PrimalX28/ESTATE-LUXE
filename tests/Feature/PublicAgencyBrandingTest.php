<?php

namespace Tests\Feature;

use App\Models\Address;
use App\Models\AgencySetting;
use App\Models\Appointment;
use App\Models\Country;
use App\Models\District;
use App\Models\Inquiry;
use App\Models\Property;
use App\Models\PropertyCategory;
use App\Models\PropertyListing;
use App\Models\PropertyOwner;
use App\Models\Role;
use App\Models\State;
use App\Models\Township;
use App\Models\User;
use App\Models\Ward;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Tests\TestCase;

class PublicAgencyBrandingTest extends TestCase
{
    use DatabaseTransactions;

    public function test_saved_agency_name_is_used_in_public_navigation_and_homepage(): void
    {
        $this->saveAgencySetting('Riverside Realty');

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('<title>Riverside Realty — Contemporary Architectural Real Estate</title>', false)
            ->assertSee('aria-label="Riverside Realty Home"', false)
            ->assertSee('Riverside Realty presents residences')
            ->assertSee('class="home-luxury-footer"', false)
            ->assertSee('ESTATE LUXE NETWORK • Premium Realty')
            ->assertSee('Authorized Member Network • Secure access')
            ->assertSee('aria-label="LinkedIn"', false)
            ->assertSee('aria-label="Instagram"', false)
            ->assertSee('id="footerContactForm"', false)
            ->assertSee('About Us · Curation')
            ->assertSee('daylight—evaluated')
            ->assertSee('→')
            ->assertDontSee('ΓÇ', false)
            ->assertDontSee('┬╖', false)
            ->assertDontSee('ΓåÆ', false);
    }

    public function test_saved_agency_logo_is_used_on_role_recovery_page(): void
    {
        $this->saveAgencySetting('Riverside Realty');
        AgencySetting::query()->whereKey(1)->update([
            'profile_image_path' => 'agency-profile/agency-logo.png',
        ]);
        [$admin] = $this->createUserWithRole('Admin');
        [$agent] = $this->createUserWithRole('Agent');
        $agent->forceFill(['is_active' => true])->save();

        $this->actingAs($admin)
            ->get(route('active-role.recovery'))
            ->assertOk()
            ->assertSee('src="'.route('agency.profile-image').'"', false)
            ->assertSee('Riverside Realty');

        $agentDirectory = $this->get(route('agents.index'))
            ->assertOk()
            ->assertSee('src="'.route('agency.profile-image').'"', false)
            ->assertDontSee('M3 21h18M5 21V8l7-5 7 5v13M9 21v-6h6v6');

        $this->assertSame(
            3,
            substr_count($agentDirectory->getContent(), 'src="'.route('agency.profile-image').'"')
        );
    }

    public function test_public_navigation_uses_a_fresh_url_for_the_current_profile_image(): void
    {
        $customer = User::factory()->create();
        $profileImage = $customer->media()->create([
            'disk' => 'private',
            'file_path' => 'uploads/customer-avatar-old.png',
            'original_name' => 'customer-avatar-old.png',
            'mime_type' => 'image/png',
            'file_size' => 100,
            'uploaded_by' => $customer->id,
        ]);

        $oldVersion = sha1($profileImage->file_path);
        $profileImage->update(['file_path' => 'uploads/customer-avatar-current.png']);
        $profileImage = $profileImage->fresh();
        $this->assertNotSame($oldVersion, sha1($profileImage->file_path));
        $customerRole = Role::query()->firstOrCreate([
            'name' => 'Customer',
            'guard_name' => 'web',
        ]);
        $customer->assignRole($customerRole);

        $this->actingAs($customer)
            ->withSession(['active_role_id' => $customerRole->id])
            ->get(route('agents.index'))
            ->assertOk()
            ->assertSee(
                route('profile.image', ['user' => $customer]).'?v='.sha1($profileImage->file_path),
                false
            )
            ->assertDontSee(
                route('profile.image', ['user' => $customer]).'?v='.$oldVersion,
                false
            );
    }

    public function test_public_branding_falls_back_when_agency_settings_are_missing(): void
    {
        config(['app.name' => 'Configured Application']);
        AgencySetting::query()->whereKey(1)->delete();

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('<title>ESTATE LUXE — Contemporary Architectural Real Estate</title>', false)
            ->assertSee('aria-label="ESTATE LUXE Home"', false)
            ->assertSee('ESTATE LUXE presents residences')
            ->assertSee('ESTATE LUXE. All rights reserved.', false)
            ->assertDontSee('Configured Application')
            ->assertDontSee('mailto:', false)
            ->assertDontSee('tel:', false)
            ->assertDontSee('Registered address');

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('<title>ESTATE LUXE - Account</title>', false)
            ->assertSee('ESTATE LUXE')
            ->assertDontSee('Configured Application');
    }

    public function test_public_branding_falls_back_when_agency_name_is_empty(): void
    {
        config(['app.name' => 'Configured Application']);
        $this->saveAgencySetting('');

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('<title>ESTATE LUXE — Contemporary Architectural Real Estate</title>', false)
            ->assertSee('aria-label="ESTATE LUXE Home"', false)
            ->assertSee('ESTATE LUXE presents residences')
            ->assertSee('ESTATE LUXE. All rights reserved.', false);

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('<title>ESTATE LUXE - Account</title>', false)
            ->assertSee('ESTATE LUXE');
    }

    public function test_document_title_brand_is_shared_by_the_guest_and_customer_agent_layouts(): void
    {
        $this->saveAgencySetting('Riverside Realty');

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('<title>Riverside Realty - Account</title>', false);

        [$agent, $agentRole] = $this->createUserWithRole('Agent');
        $this->actingAs($agent)
            ->withSession(['active_role_id' => $agentRole->id])
            ->get(route('role.profile', ['roleSlug' => 'agent']))
            ->assertOk()
            ->assertSee('<title>My profile - Riverside Realty</title>', false);

        [$customer, $customerRole] = $this->createUserWithRole('Customer');
        $this->actingAs($customer)
            ->withSession(['active_role_id' => $customerRole->id])
            ->get(route('role.profile', ['roleSlug' => 'customer']))
            ->assertOk()
            ->assertSee('<title>My profile - Riverside Realty</title>', false);
    }

    public function test_saved_agency_name_is_used_in_admin_and_agent_workspace_branding(): void
    {
        $this->saveAgencySetting('Riverside Realty');
        [$admin, $adminRole] = $this->createUserWithRole('Admin');
        [$agent, $agentRole] = $this->createUserWithRole('Agent');

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->get(route('role.inquiries.index', ['roleSlug' => 'admin']))
            ->assertOk()
            ->assertSee('<title>Inquiry Management — Riverside Realty Admin</title>', false)
            ->assertSee('>Riverside Realty</span>', false)
            ->assertSee('>Riverside Realty</p>', false)
            ->assertSee('Riverside Realty Administration');

        $this->actingAs($agent)
            ->withSession(['active_role_id' => $agentRole->id])
            ->get(route('role.inquiries.index', ['roleSlug' => 'agent']))
            ->assertOk()
            ->assertSee('<title>My Inquiries — Riverside Realty Agent</title>', false)
            ->assertSee('aria-label="Riverside Realty Agent Dashboard"', false)
            ->assertSee('>Riverside Realty</span>', false)
            ->assertSee('Riverside Realty Agent Workspace');
    }

    public function test_workspace_branding_falls_back_when_agency_settings_are_missing_or_empty(): void
    {
        AgencySetting::query()->whereKey(1)->delete();
        [$admin, $adminRole] = $this->createUserWithRole('Admin');
        [$agent, $agentRole] = $this->createUserWithRole('Agent');

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->get(route('role.inquiries.index', ['roleSlug' => 'admin']))
            ->assertOk()
            ->assertSee('>ESTATE LUXE</span>', false)
            ->assertSee('ESTATE LUXE Administration');

        $this->saveAgencySetting('');

        $this->actingAs($agent)
            ->withSession(['active_role_id' => $agentRole->id])
            ->get(route('role.inquiries.index', ['roleSlug' => 'agent']))
            ->assertOk()
            ->assertSee('aria-label="ESTATE LUXE Agent Dashboard"', false)
            ->assertSee('>ESTATE LUXE</span>', false)
            ->assertSee('ESTATE LUXE Agent Workspace');
    }

    public function test_customer_property_detail_and_catalog_use_saved_agency_name_and_fallbacks(): void
    {
        [$customer, $customerRole] = $this->createUserWithRole('Customer');
        $address = $this->saveAgencySetting('Riverside Realty');
        $property = $this->createCustomerProperty($customer, $address);
        $detailUrl = route('role.properties.show', [
            'roleSlug' => 'customer',
            'property' => $property->id,
        ]);
        $catalogUrl = route('role.properties.index', ['roleSlug' => 'customer']);

        $this->actingAs($customer)->withSession(['active_role_id' => $customerRole->id]);

        $this->get($detailUrl)
            ->assertOk()
            ->assertSee('A private residence offered through the Riverside Realty collection.');

        $this->get($catalogUrl)
            ->assertOk()
            ->assertSee('>Riverside Realty</p>', false)
            ->assertSee('Riverside Realty. All rights reserved.');

        AgencySetting::query()->whereKey(1)->delete();

        $this->get($detailUrl)
            ->assertOk()
            ->assertSee('A private residence offered through the ESTATE LUXE collection.');

        $this->get($catalogUrl)
            ->assertOk()
            ->assertSee('>ESTATE LUXE</p>', false)
            ->assertSee('ESTATE LUXE. All rights reserved.');

        $this->saveAgencySetting('');

        $this->get($detailUrl)
            ->assertOk()
            ->assertSee('A private residence offered through the ESTATE LUXE collection.');

        $this->get($catalogUrl)
            ->assertOk()
            ->assertSee('>ESTATE LUXE</p>', false)
            ->assertSee('ESTATE LUXE. All rights reserved.');
    }

    public function test_customer_property_detail_footer_uses_saved_agency_contact_details(): void
    {
        [$customer, $customerRole] = $this->createUserWithRole('Customer');
        $address = $this->saveAgencySetting(
            'Riverside Realty',
            'contact@riverside.example',
            '+95 (9) 123-456'
        );
        $address->update([
            'address_line' => 'Golden Avenue',
            'house_number' => '12',
            'unit' => '2A',
            'postal_code' => '11220',
        ]);
        AgencySetting::query()->whereKey(1)->update([
            'profile_image_path' => 'agency-profile/agency-logo.png',
        ]);
        $property = $this->createCustomerProperty($customer, $address);

        $response = $this->actingAs($customer)
            ->withSession(['active_role_id' => $customerRole->id])
            ->get(route('role.properties.show', [
                'roleSlug' => 'customer',
                'property' => $property->id,
            ]));

        $response->assertOk()
            ->assertSee('property-detail-footer', false)
        ->assertSee('src="'.route('agency.profile-image').'"', false)
            ->assertSee('Riverside Realty')
            ->assertSee('href="mailto:contact@riverside.example"', false)
            ->assertSee('href="tel:+959123456"', false)
            ->assertSee('Golden Avenue')
            ->assertSee('No. 12')
        ->assertSee('Unit 2A')
        ->assertSee('11220')
            ->assertSee('Back to Top');
    }

    public function test_customer_appointment_copy_uses_saved_agency_name_and_fallbacks(): void
    {
        [$customer, $customerRole] = $this->createUserWithRole('Customer');
        $address = $this->saveAgencySetting('Riverside Realty');
        $property = $this->createCustomerProperty($customer, $address, 'Appointment property');
        $listing = $property->listings()->firstOrFail();
        $inquiry = Inquiry::create([
            'property_listing_id' => $listing->id,
            'customer_id' => $customer->id,
            'subject' => 'Appointment inquiry',
            'status' => 'new',
            'source' => 'test',
        ]);
        $appointment = Appointment::create([
            'inquiry_id' => $inquiry->id,
            'appointment_type' => 'viewing',
            'scheduled_at' => now()->addDays(2),
            'duration_minutes' => 45,
            'status' => 'pending',
            'location' => 'Main entrance',
            'created_by' => $customer->id,
        ]);
        $appointmentUrl = route('role.customer-appointments.show', [
            'roleSlug' => 'customer',
            'appointment' => $appointment->id,
        ]);

        $this->actingAs($customer)->withSession(['active_role_id' => $customerRole->id]);

        $this->get($appointmentUrl)
            ->assertOk()
            ->assertSee('Appointment changes are managed by Riverside Realty. Contact your advisor if you need');

        AgencySetting::query()->whereKey(1)->delete();

        $this->get($appointmentUrl)
            ->assertOk()
            ->assertSee('Appointment changes are managed by ESTATE LUXE. Contact your advisor if you need');

        $this->saveAgencySetting('');

        $this->get($appointmentUrl)
            ->assertOk()
            ->assertSee('Appointment changes are managed by ESTATE LUXE. Contact your advisor if you need');
    }

    public function test_saved_agency_contact_details_render_with_safe_links_and_registered_address(): void
    {
        $address = $this->saveAgencySetting(
            'Riverside Realty',
            'contact@riverside.example',
            '+95 (9) 123-456'
        );
        $address->address_line = 'Golden Avenue';
        $address->house_number = '12';
        $address->save();
        $address->refresh()->load('ward.township.district.stateRegion.country');
        $location = $address->ward->township->district;
        $addressDisplay = implode(', ', [
            $address->address_line,
            'No. '.$address->house_number,
            $address->ward->name,
            $address->ward->township->name,
            $location->name,
            $location->stateRegion->name,
            $location->stateRegion->country->name,
        ]);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('href="mailto:contact@riverside.example"', false)
            ->assertSee('contact@riverside.example')
            ->assertSee('href="tel:+959123456"', false)
            ->assertSee('+95 (9) 123-456')
            ->assertSee('Registered address')
            ->assertSee($addressDisplay);
    }

    public function test_missing_agency_contact_fields_are_omitted_without_errors(): void
    {
        $this->saveAgencySetting('Riverside Realty');

        $this->get(route('home'))
            ->assertOk()
            ->assertDontSee('mailto:', false)
            ->assertDontSee('tel:', false)
            ->assertSee('Registered address');
    }

    private function saveAgencySetting(string $agencyName, ?string $email = null, ?string $phone = null): Address
    {
        $address = $this->createAddress();

        AgencySetting::query()->updateOrCreate(
            ['id' => 1],
            [
                'agency_name' => $agencyName,
                'email' => $email,
                'phone' => $phone,
                'address_id' => $address->id,
                'currency' => 'MMK',
                'timezone' => 'Asia/Yangon',
            ]
        );

        return $address;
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

    private function createCustomerProperty(User $creator, Address $address, ?string $description = null): Property
    {
        $suffix = Str::lower(Str::random(8));
        $category = PropertyCategory::create([
            'name' => 'Residence '.$suffix,
            'slug' => 'residence-'.$suffix,
            'is_active' => true,
        ]);
        $owner = PropertyOwner::create(['name' => 'Owner '.$suffix]);
        $property = Property::create([
            'category_id' => $category->id,
            'owner_id' => $owner->id,
            'created_by' => $creator->id,
            'property_code' => 'PROP-'.Str::upper($suffix),
            'title' => 'Residence '.$suffix,
            'slug' => 'residence-'.$suffix,
            'description' => $description,
            'bedrooms' => 3,
            'bathrooms' => 2.5,
            'garage_spaces' => 1,
            'address_id' => $address->id,
            'approval_status' => 'approved',
            'reviewed_at' => now(),
        ]);

        PropertyListing::create([
            'property_id' => $property->id,
            'purpose' => 'sale',
            'price' => 250000,
            'currency' => 'MMK',
            'listing_status' => 'available',
        ]);

        return $property;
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
}
