<?php

namespace Tests\Feature;

use App\Models\Address;
use App\Models\Appointment;
use App\Models\Country;
use App\Models\District;
use App\Models\Favorite;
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
use App\Support\CustomerRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Tests\TestCase;

class CustomerDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_dashboard_shows_only_owned_statistics_and_recent_activity(): void
    {
        [$customer, $role] = $this->createCustomer('Dashboard Owner');
        $otherCustomer = $this->createCustomer('Other Customer')[0];
        $agent = User::factory()->create(['name' => 'Dashboard Agent']);

        $ownerInquiry = $this->createInquiry(
            $customer,
            'Owner Inquiry Residence',
            'Owner Inquiry Residence',
            'in_progress'
        );
        $otherInquiry = $this->createInquiry(
            $otherCustomer,
            'Other Residence',
            'Other Inquiry Residence',
            'closed'
        );
        Favorite::create([
            'user_id' => $customer->id,
            'property_id' => $ownerInquiry->propertyListing->property_id,
        ]);
        Favorite::create([
            'user_id' => $otherCustomer->id,
            'property_id' => $otherInquiry->propertyListing->property_id,
        ]);

        $ownerAppointment = Appointment::create([
            'inquiry_id' => $ownerInquiry->id,
            'appointment_type' => 'property_viewing',
            'scheduled_at' => '2026-12-15 10:30:00',
            'duration_minutes' => 60,
            'status' => Appointment::STATUS_CONFIRMED,
            'location' => 'Owner entrance',
            'created_by' => $agent->id,
        ]);
        Appointment::create([
            'inquiry_id' => $otherInquiry->id,
            'appointment_type' => 'property_viewing',
            'scheduled_at' => '2026-12-16 10:30:00',
            'duration_minutes' => 60,
            'status' => Appointment::STATUS_CANCELLED,
            'location' => 'Other entrance',
            'created_by' => $agent->id,
        ]);

        $ownerInquiry->forceFill([
            'created_at' => Carbon::parse('2026-12-10 09:00:00'),
            'updated_at' => Carbon::parse('2026-12-10 09:00:00'),
        ])->save();
        $ownerAppointment->forceFill([
            'created_at' => Carbon::parse('2026-12-11 09:00:00'),
            'updated_at' => Carbon::parse('2026-12-11 09:00:00'),
        ])->save();
        $response = $this->dashboardAs($customer, $role);

        $response->assertOk()
            ->assertViewIs('customer-dashboard')
            ->assertSee('Owner Inquiry Residence')
            ->assertDontSee('Other Inquiry Residence')
            ->assertSee('Status: <strong>In Progress</strong>', false)
            ->assertSee('Status: <strong>Confirmed</strong>', false)
            ->assertSee('Dec 10, 2026')
            ->assertSee('Dec 11, 2026')
            ->assertSee('Favorites')
            ->assertSee('href="'.route('role.favorites.index', ['roleSlug' => 'customer']).'"', false)
            ->assertViewHas('summary', function (array $summary): bool {
                return collect($summary)->pluck('value')->all() === [1, 1, 1];
            })
            ->assertViewHas('activities', function ($activities): bool {
                return $activities->count() === 2
                    && $activities->contains(fn (array $activity): bool => $activity['status'] === 'In Progress')
                    && $activities->contains(fn (array $activity): bool => $activity['status'] === 'Confirmed');
            });
    }

    public function test_customer_dashboard_shows_empty_states_and_functional_workflow_navigation(): void
    {
        [$customer, $role] = $this->createCustomer('New Dashboard Customer');

        $response = $this->dashboardAs($customer, $role);

        $response->assertOk()
            ->assertSee('No inquiries yet')
            ->assertSee('No appointments yet')
            ->assertSee('No favorites yet')
            ->assertSee('href="'.route('role.inquiries.index', ['roleSlug' => 'customer']).'"', false)
            ->assertSee('href="'.route('role.customer-appointments.index', ['roleSlug' => 'customer']).'"', false)
            ->assertDontSee('href="#"', false)
            ->assertViewHas('summary', function (array $summary): bool {
                return collect($summary)->pluck('value')->all() === [0, 0, 0];
            })
            ->assertViewHas('activities', fn ($activities): bool => $activities->isEmpty());
    }

    public function test_customer_dashboard_property_cards_show_structured_location(): void
    {
        [$customer, $role] = $this->createCustomer('Dashboard Location Customer');
        $suffix = Str::lower(Str::random(8));
        $category = PropertyCategory::create([
            'name' => 'Dashboard Home '.$suffix,
            'slug' => 'dashboard-home-'.$suffix,
            'is_active' => true,
        ]);
        $owner = PropertyOwner::create(['name' => 'Dashboard Home Owner '.$suffix]);
        $address = $this->createAddress();
        $address->update(['address_line' => null]);
        $township = $address->ward->township->name;
        $property = Property::create([
            'category_id' => $category->id,
            'owner_id' => $owner->id,
            'created_by' => $customer->id,
            'property_code' => 'DASH-'.Str::upper($suffix),
            'title' => 'Dashboard Location Residence',
            'slug' => 'dashboard-location-'.$suffix,
            'address_id' => $address->id,
            'approval_status' => 'approved',
            'reviewed_at' => now(),
        ]);
        PropertyListing::create([
            'property_id' => $property->id,
            'purpose' => 'sale',
            'price' => 450000,
            'currency' => 'MMK',
            'listing_status' => 'available',
        ]);

        $this->dashboardAs($customer, $role)
            ->assertOk()
            ->assertSee('elx-dashboard-property-card', false)
            ->assertSee($township)
            ->assertDontSee('Location on request');
    }

    private function dashboardAs(User $customer, Role $role)
    {
        return $this->actingAs($customer)
            ->withSession(['active_role_id' => $role->getKey()])
            ->get(route('role.dashboard', ['roleSlug' => 'customer']));
    }

    /**
     * @return array{User, Role}
     */
    private function createCustomer(string $name): array
    {
        $role = Role::query()->firstOrCreate([
            'name' => CustomerRole::NAME,
            'guard_name' => 'web',
        ]);
        $customer = User::factory()->create(['name' => $name]);
        $customer->assignRole($role);

        return [$customer, $role];
    }

    private function createInquiry(
        User $customer,
        string $propertyTitle,
        string $subject,
        string $status
    ): Inquiry
    {
        $suffix = Str::lower(Str::random(8));
        $category = PropertyCategory::create([
            'name' => 'Dashboard Category '.$suffix,
            'slug' => 'dashboard-category-'.$suffix,
            'is_active' => true,
        ]);
        $owner = PropertyOwner::create(['name' => 'Dashboard Owner '.$suffix]);
        $property = Property::create([
            'category_id' => $category->id,
            'owner_id' => $owner->id,
            'created_by' => $customer->id,
            'property_code' => 'DASH-'.Str::upper($suffix),
            'title' => $propertyTitle,
            'slug' => 'dashboard-'.$suffix,
            'address_id' => $this->createAddress()->id,
            'approval_status' => 'approved',
            'reviewed_at' => now(),
        ]);
        $listing = PropertyListing::create([
            'property_id' => $property->id,
            'purpose' => 'sale',
            'price' => 450000,
            'currency' => 'MMK',
            'listing_status' => 'available',
        ]);

        return Inquiry::create([
            'property_listing_id' => $listing->id,
            'customer_id' => $customer->id,
            'subject' => $subject,
            'status' => $status,
            'source' => 'test',
        ]);
    }

    private function createAddress(): Address
    {
        $suffix = Str::lower(Str::random(8));
        $country = Country::create(['name' => 'Dashboard Country '.$suffix]);
        $state = State::create([
            'country_id' => $country->id,
            'name' => 'Dashboard State '.$suffix,
        ]);
        $district = District::create([
            'state_region_id' => $state->id,
            'name' => 'Dashboard District '.$suffix,
        ]);
        $township = Township::create([
            'district_id' => $district->id,
            'name' => 'Dashboard Township '.$suffix,
        ]);
        $ward = Ward::create([
            'township_id' => $township->id,
            'name' => 'Dashboard Ward '.$suffix,
        ]);

        return Address::create([
            'ward_id' => $ward->id,
            'address_line' => 'Dashboard Avenue '.$suffix,
        ]);
    }
}
