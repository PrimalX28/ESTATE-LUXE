<?php

namespace Tests\Feature;

use App\Models\Address;
use App\Models\Appointment;
use App\Models\AppointmentAssignment;
use App\Models\AppointmentHistory;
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
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class CustomerAppointmentManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_listing_only_contains_appointments_for_their_own_inquiries(): void
    {
        $admin = $this->createUserWithRole('Admin');
        $customer = $this->createUserWithRole('Customer', ['name' => 'Owner Customer']);
        $otherCustomer = $this->createUserWithRole('Customer', ['name' => 'Other Customer']);
        $agent = $this->createActiveAgent('Morgan Agent');

        $ownInquiry = $this->createInquiry($customer, 'Harbor View');
        $assignedAppointment = $this->createAppointment($ownInquiry, [
            'appointment_type' => 'viewing',
            'status' => 'confirmed',
            'location' => 'Lobby entrance',
            'duration_minutes' => 45,
        ]);
        $this->assignAgent($assignedAppointment, $agent, $admin);

        $unassignedAppointment = $this->createAppointment($ownInquiry, [
            'appointment_type' => 'virtual_tour',
            'status' => 'pending',
        ]);

        $otherInquiry = $this->createInquiry($otherCustomer, 'Mountain Lodge');
        $this->createAppointment($otherInquiry, [
            'appointment_type' => 'viewing',
            'status' => 'pending',
        ]);

        $response = $this->actingAs($customer)
            ->get(route('role.customer-appointments.index', ['roleSlug' => 'customer']))
            ->assertOk()
            ->assertViewIs('customer.appointments.index')
            ->assertSee('Harbor View')
            ->assertSee('Morgan Agent')
            ->assertSee('Lobby entrance')
            ->assertSee('Not yet assigned')
            ->assertDontSee('Mountain Lodge');

        $listedIds = $response->viewData('appointments')->pluck('id')->sort()->values()->all();

        $this->assertSame(
            collect([$assignedAppointment->id, $unassignedAppointment->id])->sort()->values()->all(),
            $listedIds
        );
    }

    public function test_customer_appointment_search_and_filters_are_scoped_to_owned_appointments(): void
    {
        $admin = $this->createUserWithRole('Admin');
        $customer = $this->createUserWithRole('Customer');
        $morgan = $this->createActiveAgent('Morgan Agent');
        $taylor = $this->createActiveAgent('Taylor Agent');

        $cedarInquiry = $this->createInquiry($customer, 'Cedar Point');
        $cedarAppointment = $this->createAppointment($cedarInquiry, [
            'appointment_type' => 'viewing',
            'status' => 'confirmed',
            'scheduled_at' => now()->addDays(3)->setTime(10, 0),
        ]);
        $this->assignAgent($cedarAppointment, $morgan, $admin);

        $mapleInquiry = $this->createInquiry($customer, 'Maple Grove');
        $mapleAppointment = $this->createAppointment($mapleInquiry, [
            'appointment_type' => 'virtual_tour',
            'status' => 'pending',
            'scheduled_at' => now()->addDays(4)->setTime(11, 0),
        ]);
        $this->assignAgent($mapleAppointment, $taylor, $admin);

        $cedarRidgeInquiry = $this->createInquiry($customer, 'Cedar Ridge');
        $cedarRidgeAppointment = $this->createAppointment($cedarRidgeInquiry, [
            'appointment_type' => 'viewing',
            'status' => 'pending',
            'scheduled_at' => now()->addDays(5)->setTime(12, 0),
        ]);
        $this->assignAgent($cedarRidgeAppointment, $taylor, $admin);

        // Another customer's matching appointment must never appear in the results.
        $otherCustomer = $this->createUserWithRole('Customer');
        $otherInquiry = $this->createInquiry($otherCustomer, 'Cedar Intruder');
        $this->createAppointment($otherInquiry, ['status' => 'confirmed']);

        $byProperty = $this->actingAs($customer)->get(route('role.customer-appointments.index', [
            'roleSlug' => 'customer',
            'search' => 'Cedar',
        ]))->assertOk();

        $this->assertEqualsCanonicalizing(
            [$cedarAppointment->id, $cedarRidgeAppointment->id],
            $byProperty->viewData('appointments')->pluck('id')->all()
        );

        $byAgent = $this->actingAs($customer)->get(route('role.customer-appointments.index', [
            'roleSlug' => 'customer',
            'search' => 'Morgan',
        ]))->assertOk();

        $this->assertSame(
            [$cedarAppointment->id],
            $byAgent->viewData('appointments')->pluck('id')->all()
        );

        $byStatus = $this->actingAs($customer)->get(route('role.customer-appointments.index', [
            'roleSlug' => 'customer',
            'status' => 'confirmed',
        ]))->assertOk();

        $this->assertSame(
            [$cedarAppointment->id],
            $byStatus->viewData('appointments')->pluck('id')->all()
        );

        $byType = $this->actingAs($customer)->get(route('role.customer-appointments.index', [
            'roleSlug' => 'customer',
            'type' => 'virtual_tour',
        ]))->assertOk();

        $this->assertSame(
            [$mapleAppointment->id],
            $byType->viewData('appointments')->pluck('id')->all()
        );

        $byDate = $this->actingAs($customer)->get(route('role.customer-appointments.index', [
            'roleSlug' => 'customer',
            'date' => $mapleAppointment->scheduled_at->format('Y-m-d'),
        ]))->assertOk();

        $this->assertSame(
            [$mapleAppointment->id],
            $byDate->viewData('appointments')->pluck('id')->all()
        );
    }

    public function test_customer_appointment_pagination_preserves_filters(): void
    {
        $customer = $this->createUserWithRole('Customer');
        $inquiry = $this->createInquiry($customer, 'Pagination Residence');
        $scheduledAt = now()->addDays(3)->setTime(9, 0);

        foreach (range(1, 12) as $index) {
            $this->createAppointment($inquiry, [
                'appointment_type' => 'viewing',
                'status' => 'pending',
                'scheduled_at' => $scheduledAt->copy()->addMinutes($index),
            ]);
        }

        $date = $scheduledAt->format('Y-m-d');

        $response = $this->actingAs($customer)->get(route('role.customer-appointments.index', [
            'roleSlug' => 'customer',
            'search' => 'Pagination',
            'status' => 'pending',
            'type' => 'viewing',
            'date' => $date,
            'page' => 2,
        ]))->assertOk();

        $appointments = $response->viewData('appointments');

        $this->assertSame(12, $appointments->total());
        $this->assertSame(2, $appointments->currentPage());
        $this->assertCount(2, $appointments->items());

        parse_str((string) parse_url($appointments->url(1), PHP_URL_QUERY), $paginationQuery);

        $this->assertSame('Pagination', $paginationQuery['search'] ?? null);
        $this->assertSame('pending', $paginationQuery['status'] ?? null);
        $this->assertSame('viewing', $paginationQuery['type'] ?? null);
        $this->assertSame($date, $paginationQuery['date'] ?? null);
        $this->assertStringContainsString(
            route('role.customer-appointments.index', ['roleSlug' => 'customer']),
            $appointments->url(1)
        );
    }

    public function test_customer_can_view_own_appointment_details_without_internal_fields(): void
    {
        $admin = $this->createUserWithRole('Admin', ['name' => 'Jordan Admin']);
        $customer = $this->createUserWithRole('Customer');
        $agent = $this->createActiveAgent('Morgan Agent');
        $agent->forceFill([
            'email' => 'morgan.agent@example.com',
            'phone' => '555-0199',
        ])->save();

        $inquiry = $this->createInquiry($customer, 'Harbor View');
        $inquiry->propertyListing->property->address->update(['address_line' => '12 Marina Road']);

        $appointment = $this->createAppointment($inquiry, [
            'appointment_type' => 'property_viewing',
            'status' => 'confirmed',
            'scheduled_at' => now()->addDays(2)->setTime(14, 30),
            'duration_minutes' => 60,
            'location' => 'Main entrance',
            'notes' => 'INTERNAL-SECRET-NOTE',
        ]);
        $this->assignAgent($appointment, $agent, $admin);

        AppointmentHistory::create([
            'appointment_id' => $appointment->id,
            'changed_by' => $admin->id,
            'previous_status' => 'pending',
            'new_status' => 'confirmed',
            'remarks' => 'INTERNAL-HISTORY-REMARK',
        ]);

        $response = $this->actingAs($customer)
            ->get(route('role.customer-appointments.show', [
                'roleSlug' => 'customer',
                'appointment' => $appointment->id,
            ]))
            ->assertOk()
            ->assertViewIs('customer.appointments.show')
            ->assertSee('Appointment #'.$appointment->id)
            ->assertSee('Property Viewing')
            ->assertSee('Harbor View')
            ->assertSee('12 Marina Road')
            ->assertSee('Main entrance')
            ->assertSee('Morgan Agent')
            ->assertSee('morgan.agent@example.com')
            ->assertSee('555-0199')
            ->assertSee('60 minutes')
            ->assertSee('Confirmed')
            ->assertDontSee('INTERNAL-SECRET-NOTE')
            ->assertDontSee('INTERNAL-HISTORY-REMARK')
            ->assertDontSee('Jordan Admin')
            ->assertDontSee('Cancel appointment')
            ->assertDontSee('Reschedule');

        $this->assertSame($appointment->id, $response->viewData('appointment')->id);
    }

    public function test_customer_appointment_details_returns_404_for_another_customers_appointment(): void
    {
        $customer = $this->createUserWithRole('Customer');
        $otherCustomer = $this->createUserWithRole('Customer');
        $otherInquiry = $this->createInquiry($otherCustomer, 'Private Villa');
        $otherAppointment = $this->createAppointment($otherInquiry);

        $this->actingAs($customer)
            ->get(route('role.customer-appointments.show', [
                'roleSlug' => 'customer',
                'appointment' => $otherAppointment->id,
            ]))
            ->assertNotFound();

        $this->actingAs($customer)
            ->get(route('role.customer-appointments.show', [
                'roleSlug' => 'customer',
                'appointment' => 999999,
            ]))
            ->assertNotFound();
    }

    public function test_customer_appointment_listing_empty_state_handles_no_appointments_and_no_matches(): void
    {
        $customer = $this->createUserWithRole('Customer');

        $empty = $this->actingAs($customer)
            ->get(route('role.customer-appointments.index', ['roleSlug' => 'customer']))
            ->assertOk()
            ->assertSee('No appointments yet')
            ->assertDontSee('Appointment schedule');

        $this->assertSame(0, $empty->viewData('appointments')->total());

        $this->actingAs($customer)
            ->get(route('role.customer-appointments.index', [
                'roleSlug' => 'customer',
                'search' => 'Nothing matches',
            ]))
            ->assertOk()
            ->assertSee('No appointments match your filters')
            ->assertDontSee('No appointments yet');
    }

    public function test_customer_appointment_pages_are_limited_to_customers(): void
    {
        $admin = $this->createUserWithRole('Admin');
        $agent = $this->createActiveAgent();
        $customer = $this->createUserWithRole('Customer');

        $this->get(route('role.customer-appointments.index', ['roleSlug' => 'customer']))
            ->assertRedirect(route('login'));

        $this->actingAs($admin)
            ->get(route('role.customer-appointments.index', ['roleSlug' => 'admin']))
            ->assertForbidden();

        $this->actingAs($agent)
            ->get(route('role.customer-appointments.index', ['roleSlug' => 'agent']))
            ->assertForbidden();

        $this->actingAs($customer)
            ->get(route('role.customer-appointments.index', ['roleSlug' => 'customer']))
            ->assertOk();
    }

    private function createAppointment(Inquiry $inquiry, array $attributes = []): Appointment
    {
        return Appointment::create(array_replace([
            'inquiry_id' => $inquiry->id,
            'appointment_type' => 'viewing',
            'scheduled_at' => now()->addDays(2)->setTime(10, 0),
            'duration_minutes' => 45,
            'status' => 'pending',
            'location' => 'Main entrance',
            'created_by' => $inquiry->customer_id,
        ], $attributes));
    }

    private function assignAgent(Appointment $appointment, User $agent, User $admin): AppointmentAssignment
    {
        return AppointmentAssignment::create([
            'appointment_id' => $appointment->id,
            'agent_id' => $agent->id,
            'assigned_by' => $admin->id,
            'assigned_at' => now(),
        ]);
    }

    private function createUserWithRole(string $roleName, array $attributes = []): User
    {
        $role = Role::query()->firstOrCreate([
            'name' => $roleName,
            'guard_name' => 'web',
        ]);

        $user = User::factory()->create($attributes);
        $user->assignRole($role);

        return $user;
    }

    private function createActiveAgent(string $name = 'Active Agent'): User
    {
        $agent = $this->createUserWithRole('Agent', ['name' => $name]);
        $agent->forceFill(['is_active' => true])->save();

        return $agent;
    }

    private function createInquiry(User $customer, string $title = 'Appointment Residence'): Inquiry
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
            'created_by' => User::factory()->create()->id,
            'property_code' => 'CAP-'.Str::upper($suffix),
            'title' => $title.' '.$suffix,
            'slug' => 'customer-appointment-'.$suffix,
            'description' => 'A customer appointment test residence.',
            'area' => 1800,
            'area_unit' => 'sqft',
            'bedrooms' => 3,
            'bathrooms' => 2.5,
            'garage_spaces' => 1,
            'address_id' => $this->createAddress()->id,
            'approval_status' => 'approved',
            'reviewed_at' => now(),
        ]);

        $listing = PropertyListing::create([
            'property_id' => $property->id,
            'purpose' => 'sale',
            'price' => 250000,
            'currency' => 'MMK',
            'listing_status' => 'available',
        ]);

        return Inquiry::create([
            'property_listing_id' => $listing->id,
            'customer_id' => $customer->id,
            'subject' => 'Customer appointment inquiry '.$suffix,
            'status' => 'new',
            'source' => 'test',
        ]);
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
            'address_line' => 'Customer Appointment Avenue '.$suffix,
        ]);
    }
}
