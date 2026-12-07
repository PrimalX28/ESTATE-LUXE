<?php

namespace Tests\Feature;

use App\Models\Address;
use App\Models\Country;
use App\Models\District;
use App\Models\Favorite;
use App\Models\Feature;
use App\Models\Property;
use App\Models\PropertyCategory;
use App\Models\PropertyListing;
use App\Models\PropertyOwner;
use App\Models\Role;
use App\Models\State;
use App\Models\Township;
use App\Models\User;
use App\Models\Ward;
use App\Support\CustomerRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class CustomerPropertyCatalogTest extends TestCase
{
    use RefreshDatabase;

    public function test_catalog_and_detail_routes_are_limited_to_authenticated_customers(): void
    {
        $property = $this->createProperty(['title' => 'Accessible Residence']);

        $this->get(route('role.properties.index', ['roleSlug' => 'customer']))
            ->assertRedirect(route('login'));

        $customer = $this->createUserWithRole(CustomerRole::NAME);

        $this->actingAs($customer)
            ->get(route('role.properties.index', ['roleSlug' => 'customer']))
            ->assertOk();

        $this->actingAs($customer)
            ->get(route('role.properties.show', [
                'roleSlug' => 'customer',
                'property' => $property->id,
            ]))
            ->assertOk();

        $admin = $this->createUserWithRole('super-admin');

        $this->actingAs($admin)
            ->get(route('role.properties.index', ['roleSlug' => 'super-admin']))
            ->assertForbidden();

        $agent = $this->createUserWithRole('Agent');

        $this->actingAs($agent)
            ->get(route('role.properties.index', ['roleSlug' => 'agent']))
            ->assertForbidden();
    }

    public function test_catalog_only_lists_approved_properties_with_an_available_listing(): void
    {
        $customer = $this->createUserWithRole(CustomerRole::NAME);

        $this->createProperty(['title' => 'Approved Available Mansion']);
        $this->createProperty([
            'title' => 'Approved Available With Two Listings',
        ], [
            ['purpose' => 'sale', 'listing_status' => 'available'],
            ['purpose' => 'rent', 'listing_status' => 'reserved'],
        ]);
        $this->createProperty([
            'title' => 'Approved Uppercase Available Villa',
        ], [
            ['purpose' => 'sale', 'listing_status' => 'AVAILABLE'],
        ]);
        $this->createProperty([
            'title' => 'Approved Without Any Listing',
        ], []);

        $this->actingAs($customer)
            ->get(route('role.properties.index', ['roleSlug' => 'customer']))
            ->assertOk()
            ->assertSee('Approved Available Mansion')
            ->assertSee('Approved Available With Two Listings')
            ->assertSee('Approved Uppercase Available Villa')
            ->assertDontSee('Approved Without Any Listing');
    }

    public function test_catalog_excludes_pending_and_rejected_properties(): void
    {
        $customer = $this->createUserWithRole(CustomerRole::NAME);

        $this->createProperty(['title' => 'Visible Approved Residence']);
        $this->createProperty([
            'title' => 'Hidden Pending Residence',
            'approval_status' => 'pending',
            'reviewed_at' => null,
        ]);
        $this->createProperty([
            'title' => 'Hidden Rejected Residence',
            'approval_status' => 'rejected',
            'rejection_reason' => 'Incomplete documentation.',
        ]);

        $this->actingAs($customer)
            ->get(route('role.properties.index', ['roleSlug' => 'customer']))
            ->assertOk()
            ->assertSee('Visible Approved Residence')
            ->assertDontSee('Hidden Pending Residence')
            ->assertDontSee('Hidden Rejected Residence');
    }

    public function test_catalog_excludes_reserved_sold_and_rented_listings(): void
    {
        $customer = $this->createUserWithRole(CustomerRole::NAME);

        $this->createProperty(['title' => 'Available Residence For Customers']);

        foreach ([
            'reserved' => 'Hidden Reserved Residence',
            'sold' => 'Hidden Sold Residence',
            'rented' => 'Hidden Rented Residence',
        ] as $status => $title) {
            $this->createProperty(['title' => $title], [
                ['purpose' => 'sale', 'listing_status' => $status],
            ]);
        }

        $this->actingAs($customer)
            ->get(route('role.properties.index', ['roleSlug' => 'customer']))
            ->assertOk()
            ->assertSee('Available Residence For Customers')
            ->assertDontSee('Hidden Reserved Residence')
            ->assertDontSee('Hidden Sold Residence')
            ->assertDontSee('Hidden Rented Residence');
    }

    public function test_customer_can_view_an_eligible_property_detail_without_private_data(): void
    {
        $customer = $this->createUserWithRole(CustomerRole::NAME);

        $property = $this->createProperty([
            'title' => 'Eligible Detail Residence',
            'description' => 'A calm residence with a private garden.',
        ]);
        $property->owner()->update(['name' => 'Confidential Owner Name']);
        $property->creator()->update([
            'name' => 'Confidential Creator Name',
            'email' => 'confidential.creator@example.test',
        ]);

        $feature = Feature::create([
            'name' => 'Private Garden',
            'description' => 'Landscaped garden.',
            'is_active' => true,
        ]);
        $property->features()->attach($feature->id);

        $this->actingAs($customer)
            ->get(route('role.properties.show', [
                'roleSlug' => 'customer',
                'property' => $property->id,
            ]))
            ->assertOk()
            ->assertSee('Eligible Detail Residence')
            ->assertSee('A calm residence with a private garden.')
            ->assertSee('Private Garden')
            ->assertSee('Available')
            ->assertDontSee('Confidential Owner Name')
            ->assertDontSee('Confidential Creator Name')
            ->assertDontSee('confidential.creator@example.test');
    }

    public function test_ineligible_property_details_return_not_found(): void
    {
        $customer = $this->createUserWithRole(CustomerRole::NAME);

        $pending = $this->createProperty([
            'title' => 'Pending Detail Residence',
            'approval_status' => 'pending',
            'reviewed_at' => null,
        ]);

        $rejected = $this->createProperty([
            'title' => 'Rejected Detail Residence',
            'approval_status' => 'rejected',
            'rejection_reason' => 'Incomplete documentation.',
        ]);

        $reserved = $this->createProperty(['title' => 'Reserved Detail Residence'], [
            ['purpose' => 'sale', 'listing_status' => 'reserved'],
        ]);

        $sold = $this->createProperty(['title' => 'Sold Detail Residence'], [
            ['purpose' => 'sale', 'listing_status' => 'sold'],
        ]);

        $rented = $this->createProperty(['title' => 'Rented Detail Residence'], [
            ['purpose' => 'rent', 'listing_status' => 'rented'],
        ]);

        foreach ([$pending, $rejected, $reserved, $sold, $rented] as $ineligible) {
            $this->actingAs($customer)
                ->get(route('role.properties.show', [
                    'roleSlug' => 'customer',
                    'property' => $ineligible->id,
                ]))
                ->assertNotFound();
        }

        $this->actingAs($customer)
            ->get(route('role.properties.show', [
                'roleSlug' => 'customer',
                'property' => 999999,
            ]))
            ->assertNotFound();
    }

    public function test_customer_cannot_access_property_management_routes(): void
    {
        $customer = $this->createUserWithRole(CustomerRole::NAME);
        $property = $this->createProperty(['title' => 'Management Protected Residence']);

        $this->actingAs($customer)
            ->get(route('properties.index'))
            ->assertForbidden();

        $this->actingAs($customer)
            ->get(route('properties.show', ['id' => $property->id]))
            ->assertForbidden();

        $this->actingAs($customer)
            ->get(route('role.property-management', ['roleSlug' => 'customer']))
            ->assertForbidden();
    }

    public function test_admin_and_agent_property_management_remains_available(): void
    {
        $admin = $this->createUserWithRole('super-admin');
        $agent = $this->createUserWithRole('Agent');

        $this->actingAs($admin)
            ->get(route('role.property-management', ['roleSlug' => 'super-admin']))
            ->assertOk();

        $this->actingAs($agent)
            ->get(route('role.property-management', ['roleSlug' => 'agent']))
            ->assertOk();
    }

    public function test_customer_dashboard_and_profile_remain_functional_with_the_new_catalog_link(): void
    {
        $customer = $this->createUserWithRole(CustomerRole::NAME);
        $this->createProperty(['title' => 'Dashboard Catalog Residence']);

        $this->actingAs($customer)
            ->get(route('role.dashboard', ['roleSlug' => 'customer']))
            ->assertOk()
            ->assertSee('Dashboard Catalog Residence')
            ->assertSee('Explore properties')
            ->assertSee(route('role.properties.index', ['roleSlug' => 'customer']), false);

        $this->actingAs($customer)
            ->get(route('role.profile', ['roleSlug' => 'customer']))
            ->assertOk();

        $this->actingAs($customer)
            ->get(route('home'))
            ->assertOk()
            ->assertSee(route('role.properties.index', ['roleSlug' => 'customer']), false);
    }

    private function createUserWithRole(string $roleName): User
    {
        $role = Role::query()->firstOrCreate([
            'name' => $roleName,
            'guard_name' => 'web',
        ]);

        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }

    /**
     * @param array<string, mixed> $overrides
     * @param array<int, array<string, mixed>> $listings
     */
    private function createProperty(array $overrides = [], array $listings = [
        ['purpose' => 'sale', 'listing_status' => 'available'],
    ]): Property
    {
        $suffix = Str::lower(Str::random(8));

        $category = PropertyCategory::create([
            'name' => 'Residence '.$suffix,
            'slug' => 'residence-'.$suffix,
            'is_active' => true,
        ]);

        $owner = PropertyOwner::create([
            'name' => 'Owner '.$suffix,
        ]);

        $property = Property::create(array_merge([
            'category_id' => $category->id,
            'owner_id' => $owner->id,
            'created_by' => User::factory()->create()->id,
            'property_code' => 'PROP-'.Str::upper($suffix),
            'title' => 'Residence '.$suffix,
            'slug' => 'residence-'.$suffix,
            'description' => 'A residence in the ESTATE LUXE collection.',
            'area' => 1800,
            'area_unit' => 'sqft',
            'bedrooms' => 3,
            'bathrooms' => 2.5,
            'garage_spaces' => 1,
            'address_id' => $this->createAddress()->id,
            'approval_status' => 'approved',
            'reviewed_at' => now(),
        ], $overrides));

        foreach ($listings as $listing) {
            PropertyListing::create(array_merge([
                'property_id' => $property->id,
                'price' => 250000,
                'currency' => 'MMK',
                'listing_status' => 'available',
            ], $listing));
        }

        return $property;
    }

    private function createAddress(): Address
    {
        $suffix = Str::lower(Str::random(8));

        $country = Country::create(['name' => 'Country '.$suffix]);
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
            'address_line' => 'No. 12, Golden Avenue, '.Str::headline($suffix),
        ]);
    }
}
