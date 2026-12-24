<?php

namespace Tests\Feature;

use App\Models\Address;
use App\Models\AppNotification;
use App\Models\Appointment;
use App\Models\AppointmentAssignment;
use App\Models\AppointmentHistory;
use App\Models\AppointmentProposal;
use App\Models\Country;
use App\Models\District;
use App\Models\Inquiry;
use App\Models\Permission;
use App\Models\Property;
use App\Models\PropertyAssignment;
use App\Models\PropertyCategory;
use App\Models\PropertyListing;
use App\Models\PropertyOwner;
use App\Models\Role;
use App\Models\State;
use App\Models\Township;
use App\Models\User;
use App\Models\Ward;
use App\Services\AppointmentService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class CustomerAppointmentManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();

        config([
            'services.recaptcha.site_key' => 'test-site-key',
            'services.recaptcha.secret_key' => 'test-secret-key',
        ]);

        Http::fake(function ($request) {
            $token = (string) ($request->data()['response'] ?? '');

            return Http::response([
                'success' => ! str_contains($token, 'invalid'),
                'score' => 0.9,
                'action' => 'customer_appointment',
                'challenge_ts' => now()->subSeconds(10)->toIso8601String(),
            ]);
        });
    }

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
            'scheduled_at' => now()->addDays(10),
        ]);
        $this->assignAgent($assignedAppointment, $agent, $admin);

        $unassignedAppointment = $this->createAppointment($ownInquiry, [
            'appointment_type' => 'virtual_tour',
            'status' => 'pending',
            'scheduled_at' => now()->addDays(5),
        ]);
        $completedAppointment = $this->createAppointment($ownInquiry, [
            'appointment_type' => 'viewing',
            'status' => 'completed',
            'scheduled_at' => now()->addDay(),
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

        $response->assertSee('class="cw-badge cw-appointment-status"', false)
            ->assertSee('data-appointment-status="confirmed"', false)
            ->assertSee('data-appointment-status="completed"', false);

        $this->assertSame(
            [$completedAppointment->id, $unassignedAppointment->id, $assignedAppointment->id],
            $response->viewData('appointments')->pluck('id')->all()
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
        $inquiry->propertyListing->property->address->update([
            'address_line' => null,
            'house_number' => '12',
            'street_name' => 'Marina Road',
        ]);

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
            ->assertSee('customer-appointment-workspace', false)
            ->assertSeeInOrder([
                'Current Appointment',
                'The residence this appointment relates to.',
                'Your point of contact for this appointment.',
            ])
            ->assertSee('Appointment #'.$appointment->id)
            ->assertDontSee('Property Viewing')
            ->assertSee('Harbor View')
            ->assertSee('12 Marina Road')
            ->assertSee('Main entrance')
            ->assertSee('Morgan Agent')
            ->assertSee('morgan.agent@example.com')
            ->assertSee('555-0199')
            ->assertSee('60 minutes')
            ->assertSee('Confirmed')
            ->assertDontSee($inquiry->subject)
            ->assertDontSee('INTERNAL-SECRET-NOTE')
            ->assertDontSee('INTERNAL-HISTORY-REMARK')
            ->assertDontSee('Jordan Admin')
            ->assertDontSee('Cancel appointment')
            ->assertDontSee('Request Reschedule');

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

        $this->flushSession();
        $this->actingAs($agent)
            ->get(route('role.customer-appointments.index', ['roleSlug' => 'agent']))
            ->assertForbidden();

        $this->flushSession();
        $this->actingAs($customer)
            ->get(route('role.customer-appointments.index', ['roleSlug' => 'customer']))
            ->assertOk();
    }

    public function test_customer_can_submit_a_request_for_an_owned_eligible_inquiry(): void
    {
        $admin = $this->createUserWithRole('Admin');
        $customer = $this->createUserWithRole('Customer');
        $agent = $this->createActiveAgent('Property Agent');
        $inquiryAgent = $this->createActiveAgent('Inquiry Agent');
        $inquiry = $this->createInquiry($customer);
        $inquiry->propertyListing->update(['listing_status' => 'AvAiLaBlE']);
        $this->assignPropertyAgent($inquiry, $agent, $admin);
        $inquiry->assignments()->create([
            'agent_id' => $inquiryAgent->id,
            'assigned_by' => $admin->id,
            'assigned_at' => now(),
        ]);
        $scheduledAt = now()->addDays(3)->setTime(10, 0)->format('Y-m-d\TH:i');

        $this->actingAs($customer)
            ->post(route('role.inquiries.appointments.store', [
                'roleSlug' => 'customer',
                'inquiry' => $inquiry->id,
            ]), [
                'scheduled_at' => $scheduledAt,
                'customer_message' => 'Please call before arriving.',
                'recaptcha_token' => 'valid-captcha-token',
            ])
            ->assertRedirect(route('role.customer-appointments.index', ['roleSlug' => 'customer']))
            ->assertSessionHas('status', 'Appointment request submitted successfully.');

        $appointment = Appointment::query()->where('inquiry_id', $inquiry->id)->firstOrFail();

        $this->assertSame('pending', $appointment->status);
        $this->assertSame('property_viewing', $appointment->appointment_type);
        $this->assertSame('Please call before arriving.', $appointment->customer_message);
        $this->assertNull($appointment->notes);
        $this->assertSame($customer->id, $appointment->created_by);
        $this->assertSame(
            $scheduledAt,
            $appointment->scheduled_at->format('Y-m-d\TH:i')
        );
        $this->assertDatabaseHas('appointment_assignments', [
            'appointment_id' => $appointment->id,
            'agent_id' => $agent->id,
            'assigned_by' => $admin->id,
            'unassigned_at' => null,
        ]);
        $this->assertDatabaseHas('appointment_history', [
            'appointment_id' => $appointment->id,
            'changed_by' => $customer->id,
            'previous_status' => null,
            'new_status' => 'pending',
        ]);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $agent->id,
            'type' => 'appointment.requested',
        ]);
        $this->assertDatabaseMissing('notifications', [
            'user_id' => $admin->id,
            'type' => 'appointment.requested',
        ]);
        $this->assertDatabaseMissing('notifications', [
            'user_id' => $inquiryAgent->id,
            'type' => 'appointment.requested',
        ]);
    }

    public function test_standalone_viewing_request_is_assigned_to_the_property_agent_and_appears_in_their_dashboard(): void
    {
        $admin = $this->createUserWithRole('Admin');
        $admin->forceFill(['is_active' => true])->save();
        $admin->givePermissionTo(Permission::query()->firstOrCreate([
            'name' => 'manage appointments',
            'guard_name' => 'web',
        ]));
        $customer = $this->createUserWithRole('Customer');
        $agent = $this->createActiveAgent('Property Agent');
        $inquiry = $this->createInquiry($customer);
        $property = $inquiry->propertyListing->property;
        $this->assignPropertyAgent($inquiry, $agent, $admin);
        $scheduledAt = now()->addDays(3)->setTime(10, 0);

        $this->actingAs($customer)
            ->post(route('role.customer-appointments.store', ['roleSlug' => 'customer']), [
                'property_id' => $property->id,
                'preferred_date' => $scheduledAt->format('Y-m-d'),
                'preferred_time' => $scheduledAt->format('H:i'),
                'location' => 'At property location',
                'recaptcha_token' => 'valid-captcha-token',
            ])
            ->assertSessionHasErrors('location');

        $this->actingAs($customer)
            ->post(route('role.customer-appointments.store', ['roleSlug' => 'customer']), [
                'property_id' => $property->id,
                'preferred_date' => $scheduledAt->format('Y-m-d'),
                'preferred_time' => $scheduledAt->format('H:i'),
                'location' => 'At agency office',
                'customer_message' => 'Please contact me before the viewing.',
                'recaptcha_token' => 'valid-captcha-token',
            ])
            ->assertRedirect(route('role.customer-appointments.index', ['roleSlug' => 'customer']))
            ->assertSessionHas(
                'status',
                "Viewing request submitted. The property's assigned Agent will review it."
            );

        $appointment = Appointment::query()
            ->where('property_id', $property->id)
            ->sole();

        $this->assertSame(Appointment::STATUS_ASSIGNED, $appointment->status);
        $this->assertSame(60, $appointment->duration_minutes);
        $this->assertSame($customer->id, $appointment->customer_id);
        $this->assertSame(
            $scheduledAt->timestamp,
            $appointment->scheduled_at->timestamp
        );
        $this->assertSame('At agency office', $appointment->location);
        $this->assertDatabaseCount('appointment_assignments', 0);
        $this->assertDatabaseHas('appointment_history', [
            'appointment_id' => $appointment->id,
            'previous_status' => Appointment::STATUS_REQUESTED,
            'new_status' => Appointment::STATUS_ASSIGNED,
        ]);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $agent->id,
            'type' => 'appointment.assigned',
        ]);

        $this->asRole($agent, 'Agent');
        $this->get(route('role.agent-appointments.index', ['roleSlug' => 'agent']))
            ->assertOk()
            ->assertSee('#'.$appointment->id)
            ->assertSee($customer->name)
            ->assertSee($property->title)
            ->assertSee('Assigned')
            ->assertSee('At agency office');

        $this->get(route('role.agent-appointments.show', [
            'roleSlug' => 'agent',
            'appointment' => $appointment->id,
        ]))
            ->assertOk()
            ->assertSee('Confirm Appointment')
            ->assertSee($customer->name)
            ->assertSee($property->title)
            ->assertSee('Viewing Location')
            ->assertSee('At agency office');

        $this->asRole($admin, 'Admin');
        $this->get(route('role.appointments.show', [
            'roleSlug' => 'admin',
            'appointment' => $appointment->id,
        ]))
            ->assertOk()
            ->assertSee('Property Agent')
            ->assertSee($agent->name)
            ->assertDontSee('name="agent_id"', false);
    }

    public function test_standalone_viewing_request_without_an_active_property_agent_stays_unassigned_for_admin(): void
    {
        $admin = $this->createUserWithRole('Admin');
        $admin->forceFill(['is_active' => true])->save();
        $customer = $this->createUserWithRole('Customer');
        $inquiry = $this->createInquiry($customer);
        $property = $inquiry->propertyListing->property;
        $scheduledAt = now()->addDays(3)->setTime(10, 0);

        $this->actingAs($customer)
            ->post(route('role.customer-appointments.store', ['roleSlug' => 'customer']), [
                'property_id' => $property->id,
                'preferred_date' => $scheduledAt->format('Y-m-d'),
                'preferred_time' => $scheduledAt->format('H:i'),
                'location' => 'At agency office',
                'recaptcha_token' => 'valid-captcha-token',
            ])
            ->assertRedirect(route('role.customer-appointments.index', ['roleSlug' => 'customer']))
            ->assertSessionHas(
                'status',
                'Viewing request submitted. An Admin will assign an Agent to the property before it is reviewed.'
            );

        $appointment = Appointment::query()
            ->where('property_id', $property->id)
            ->sole();

        $this->assertSame(Appointment::STATUS_REQUESTED, $appointment->status);
        $this->assertSame(60, $appointment->duration_minutes);
        $this->assertNull($appointment->activeAssignment);
        $this->assertDatabaseCount('appointment_assignments', 0);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $admin->id,
            'type' => 'appointment.requested',
        ]);
    }

    public function test_customer_availability_disables_past_slots_and_the_assigned_agents_other_property_booking(): void
    {
        $admin = $this->createUserWithRole('Admin');
        $admin->forceFill(['is_active' => true])->save();
        $customer = $this->createUserWithRole('Customer');
        $otherCustomer = $this->createUserWithRole('Customer');
        $agent = $this->createActiveAgent('Availability Agent');
        $inquiry = $this->createInquiry($customer);
        $property = $inquiry->propertyListing->property;
        $this->assignPropertyAgent($inquiry, $agent, $admin);
        $otherInquiry = $this->createInquiry($otherCustomer, 'Other Viewing Residence');
        $otherProperty = $otherInquiry->propertyListing->property;
        $this->assignPropertyAgent($otherInquiry, $agent, $admin);
        $viewingDate = now()->next(Carbon::MONDAY)->setTime(12, 30);
        $existingAppointment = Appointment::query()->create([
            'inquiry_id' => null,
            'customer_id' => $otherCustomer->id,
            'property_id' => $otherProperty->id,
            'appointment_type' => 'property_viewing',
            'scheduled_at' => $viewingDate->copy()->setTime(14, 0),
            'duration_minutes' => 60,
            'status' => Appointment::STATUS_CONFIRMED,
            'created_by' => $otherCustomer->id,
        ]);
        $this->travelTo($viewingDate, function () use ($customer, $property, $viewingDate): void {
            $this->asRole($customer, 'Customer');

            $this->get(route('role.customer-appointments.availability', [
                'roleSlug' => 'customer',
                'property' => $property->id,
                'date' => $viewingDate->toDateString(),
            ]))
                ->assertOk()
                ->assertJsonCount(8, 'slots')
                ->assertJsonPath('slots.0.time', '09:00')
                ->assertJsonPath('slots.0.available', false)
                ->assertJsonPath('slots.0.reason', 'past')
                ->assertJsonPath('slots.5.time', '14:00')
                ->assertJsonPath('slots.5.available', false)
                ->assertJsonPath('slots.5.reason', 'booked')
                ->assertJsonPath('slots.5.label', '2:00 PM - 3:00 PM')
                ->assertJsonPath('slots.7.time', '16:00');

            $this->get(route('role.customer-appointments.availability', [
                'roleSlug' => 'customer',
                'property' => $property->id,
                'date' => $viewingDate->copy()->next(Carbon::SUNDAY)->toDateString(),
            ]))
                ->assertOk()
                ->assertJsonCount(0, 'slots')
                ->assertJsonPath(
                    'message',
                    'Viewing appointments are available Monday through Saturday.'
                );
        });
    }

    public function test_customer_availability_blocks_existing_appointments_when_property_has_no_active_agent(): void
    {
        $customer = $this->createUserWithRole('Customer');
        $inquiry = $this->createInquiry($customer);
        $property = $inquiry->propertyListing->property;
        $viewingDate = now()->next(Carbon::MONDAY)->setTime(8, 0);
        $this->createAppointment($inquiry, [
            'appointment_type' => 'property_viewing',
            'scheduled_at' => $viewingDate->copy()->setTime(10, 0),
            'duration_minutes' => 60,
            'status' => Appointment::STATUS_CONFIRMED,
        ]);

        $this->travelTo($viewingDate, function () use ($customer, $property, $viewingDate): void {
            $this->asRole($customer, 'Customer');

            $this->get(route('role.customer-appointments.availability', [
                'roleSlug' => 'customer',
                'property' => $property->id,
                'date' => $viewingDate->toDateString(),
            ]))
                ->assertOk()
                ->assertJsonPath('slots.0.available', true)
                ->assertJsonPath('slots.1.time', '10:00')
                ->assertJsonPath('slots.1.available', false)
                ->assertJsonPath('slots.1.reason', 'booked');
        });
    }

    public function test_customer_booking_rechecks_conflicts_and_keeps_viewing_duration_at_sixty_minutes(): void
    {
        $admin = $this->createUserWithRole('Admin');
        $admin->forceFill(['is_active' => true])->save();
        $customer = $this->createUserWithRole('Customer');
        $otherCustomer = $this->createUserWithRole('Customer');
        $agent = $this->createActiveAgent('Booking Agent');
        $inquiry = $this->createInquiry($customer);
        $property = $inquiry->propertyListing->property;
        $this->assignPropertyAgent($inquiry, $agent, $admin);
        $otherInquiry = $this->createInquiry($otherCustomer, 'Agent Schedule Residence');
        $otherProperty = $otherInquiry->propertyListing->property;
        $this->assignPropertyAgent($otherInquiry, $agent, $admin);
        $viewingDate = now()->next(Carbon::MONDAY)->setTime(8, 0);
        $existingAppointment = Appointment::query()->create([
            'inquiry_id' => null,
            'customer_id' => $otherCustomer->id,
            'property_id' => $otherProperty->id,
            'appointment_type' => 'property_viewing',
            'scheduled_at' => $viewingDate->copy()->setTime(9, 51),
            'duration_minutes' => 60,
            'status' => Appointment::STATUS_CONFIRMED,
            'created_by' => $otherCustomer->id,
        ]);
        $this->travelTo($viewingDate, function () use ($customer, $property, $viewingDate): void {
            $this->from(route('role.properties.show', [
                'roleSlug' => 'customer',
                'property' => $property->id,
            ]))
                ->actingAs($customer)
                ->post(route('role.customer-appointments.store', ['roleSlug' => 'customer']), [
                    'property_id' => $property->id,
                    'preferred_date' => $viewingDate->toDateString(),
                    'preferred_time' => '10:00',
                    'location' => 'At agency office',
                    'recaptcha_token' => 'valid-captcha-token-'.Str::random(20),
                ])
                ->assertSessionHasErrors('preferred_time');

            $this->from(route('role.properties.show', [
                'roleSlug' => 'customer',
                'property' => $property->id,
            ]))
                ->actingAs($customer)
                ->post(route('role.customer-appointments.store', ['roleSlug' => 'customer']), [
                    'property_id' => $property->id,
                    'preferred_date' => $viewingDate->toDateString(),
                    'preferred_time' => '11:00',
                    'location' => 'At agency office',
                    'recaptcha_token' => 'valid-captcha-token-'.Str::random(20),
                ])
                ->assertRedirect(route('role.customer-appointments.index', ['roleSlug' => 'customer']));
        });

        $appointment = Appointment::query()
            ->where('customer_id', $customer->id)
            ->where('property_id', $property->id)
            ->sole();
        $this->assertSame(60, $appointment->duration_minutes);
    }

    public function test_customer_cannot_book_overlapping_appointments_across_properties(): void
    {
        $admin = $this->createUserWithRole('Admin');
        $customer = $this->createUserWithRole('Customer');
        $agent = $this->createActiveAgent('Second Property Agent');
        $firstProperty = $this->createInquiry($customer)->propertyListing->property;
        $secondInquiry = $this->createInquiry($customer, 'Another Viewing Residence');
        $secondProperty = $secondInquiry->propertyListing->property;
        $this->assignPropertyAgent($secondInquiry, $agent, $admin);

        $viewingDate = now()->next(Carbon::MONDAY)->setTime(8, 0);
        $existingAppointment = $this->createStandaloneAppointment(
            $customer,
            $firstProperty,
            Appointment::STATUS_CONFIRMED
        );
        $existingAppointment->update([
            'scheduled_at' => $viewingDate->copy()->setTime(10, 0),
        ]);

        $this->travelTo($viewingDate, function () use (
            $customer,
            $secondProperty,
            $viewingDate
        ): void {
            $this->asRole($customer, 'Customer');

            $this->get(route('role.customer-appointments.availability', [
                'roleSlug' => 'customer',
                'property' => $secondProperty->id,
                'date' => $viewingDate->toDateString(),
            ]))
                ->assertOk()
                ->assertJsonPath('slots.1.time', '10:00')
                ->assertJsonPath('slots.1.available', false)
                ->assertJsonPath('slots.1.reason', 'booked');

            $this->from(route('role.properties.show', [
                'roleSlug' => 'customer',
                'property' => $secondProperty->id,
            ]))
                ->post(route('role.customer-appointments.store', ['roleSlug' => 'customer']), [
                    'property_id' => $secondProperty->id,
                    'preferred_date' => $viewingDate->toDateString(),
                    'preferred_time' => '10:00',
                    'location' => 'At agency office',
                    'recaptcha_token' => 'valid-captcha-token-'.Str::random(20),
                ])
                ->assertSessionHasErrors('preferred_time');
        });

        $this->assertSame(
            1,
            Appointment::query()->where('customer_id', $customer->id)->count()
        );
    }

    public function test_standalone_viewing_request_is_blocked_for_each_active_appointment_status(): void
    {
        $message = 'You already have an active appointment for this property. Please complete or cancel your existing appointment before booking again.';
        $activeStatuses = [
            Appointment::STATUS_REQUESTED,
            Appointment::STATUS_ASSIGNED,
            Appointment::STATUS_PENDING_CONFIRMATION,
            Appointment::STATUS_CONFIRMED,
            Appointment::STATUS_RESCHEDULED,
            Appointment::STATUS_IN_PROGRESS,
            Appointment::STATUS_CANCELLATION_PENDING,
            Appointment::STATUS_LEGACY_PENDING,
        ];

        foreach ($activeStatuses as $status) {
            $customer = $this->createUserWithRole('Customer');
            $property = $this->createInquiry($customer)->propertyListing->property;
            $existingAppointment = $this->createStandaloneAppointment($customer, $property, $status);
            AppointmentHistory::create([
                'appointment_id' => $existingAppointment->id,
                'changed_by' => $customer->id,
                'new_status' => $status,
                'remarks' => 'Existing appointment history.',
            ]);

            $propertyUrl = route('role.properties.show', [
                'roleSlug' => 'customer',
                'property' => $property->id,
            ]);

            $this->from($propertyUrl)
                ->submitStandaloneViewingRequest($customer, $property)
                ->assertSessionHasErrors(['property_id' => $message]);

            $this->assertSame(
                1,
                Appointment::query()
                    ->where('customer_id', $customer->id)
                    ->where('property_id', $property->id)
                    ->count()
            );
            $this->assertSame($status, $existingAppointment->fresh()->status);
            $this->assertDatabaseHas('appointment_history', [
                'appointment_id' => $existingAppointment->id,
                'remarks' => 'Existing appointment history.',
            ]);
        }
    }

    public function test_standalone_viewing_request_is_allowed_after_each_terminal_appointment_status(): void
    {
        $terminalStatuses = [
            Appointment::STATUS_COMPLETED,
            Appointment::STATUS_REJECTED,
            Appointment::STATUS_CANCELLED,
            Appointment::STATUS_NO_SHOW,
        ];

        foreach ($terminalStatuses as $status) {
            $customer = $this->createUserWithRole('Customer');
            $property = $this->createInquiry($customer)->propertyListing->property;
            $existingAppointment = $this->createStandaloneAppointment($customer, $property, $status);
            AppointmentHistory::create([
                'appointment_id' => $existingAppointment->id,
                'changed_by' => $customer->id,
                'new_status' => $status,
                'remarks' => 'Terminal appointment history.',
            ]);

            $this->submitStandaloneViewingRequest($customer, $property)
                ->assertRedirect(route('role.customer-appointments.index', ['roleSlug' => 'customer']))
                ->assertSessionHas(
                    'status',
                    'Viewing request submitted. An Admin will assign an Agent to the property before it is reviewed.'
                );

            $this->assertSame(
                2,
                Appointment::query()
                    ->where('customer_id', $customer->id)
                    ->where('property_id', $property->id)
                    ->count()
            );
            $this->assertSame($status, $existingAppointment->fresh()->status);
            $this->assertDatabaseHas('appointment_history', [
                'appointment_id' => $existingAppointment->id,
                'remarks' => 'Terminal appointment history.',
            ]);
        }
    }

    public function test_standalone_viewing_request_duplicate_check_is_scoped_to_customer_and_property(): void
    {
        $customer = $this->createUserWithRole('Customer');
        $otherCustomer = $this->createUserWithRole('Customer');
        $property = $this->createInquiry($customer)->propertyListing->property;
        $otherProperty = $this->createInquiry($customer, 'Second Appointment Residence')
            ->propertyListing->property;

        $this->createStandaloneAppointment(
            $customer,
            $property,
            Appointment::STATUS_REQUESTED
        );

        $this->submitStandaloneViewingRequest($otherCustomer, $property)
            ->assertRedirect(route('role.customer-appointments.index', ['roleSlug' => 'customer']));

        $this->submitStandaloneViewingRequest($customer, $otherProperty)
            ->assertRedirect(route('role.customer-appointments.index', ['roleSlug' => 'customer']));

        $this->assertSame(3, Appointment::query()->count());
    }

    public function test_customer_appointment_is_not_created_when_captcha_is_missing_or_invalid(): void
    {
        $customer = $this->createUserWithRole('Customer');
        $inquiry = $this->createInquiry($customer);
        $url = route('role.inquiries.appointments.store', [
            'roleSlug' => 'customer',
            'inquiry' => $inquiry->id,
        ]);
        $payload = $this->customerAppointmentRequestPayload([
            'recaptcha_token' => '',
        ]);

        $this->actingAs($customer)
            ->post($url, $payload)
            ->assertSessionHasErrors('recaptcha_token');

        $this->actingAs($customer)
            ->post($url, $this->customerAppointmentRequestPayload([
                'recaptcha_token' => 'invalid-captcha-token',
            ]))
            ->assertSessionHasErrors('recaptcha_token');

        $this->assertDatabaseCount('appointments', 0);
        $this->assertDatabaseCount('appointment_assignments', 0);
    }

    public function test_customer_cannot_request_another_customers_inquiry(): void
    {
        $customer = $this->createUserWithRole('Customer');
        $otherCustomer = $this->createUserWithRole('Customer');
        $inquiry = $this->createInquiry($otherCustomer);

        $this->actingAs($customer)
            ->post(route('role.inquiries.appointments.store', [
                'roleSlug' => 'customer',
                'inquiry' => $inquiry->id,
            ]), $this->customerAppointmentRequestPayload())
            ->assertNotFound();

        $this->assertDatabaseCount('appointments', 0);
    }

    public function test_customer_request_rejects_an_owned_inquiry_with_an_ineligible_status(): void
    {
        $customer = $this->createUserWithRole('Customer');
        $inquiry = $this->createInquiry($customer);
        $inquiry->update(['status' => 'closed']);

        $this->actingAs($customer)
            ->from(route('role.inquiries.index', ['roleSlug' => 'customer']))
            ->post(route('role.inquiries.appointments.store', [
                'roleSlug' => 'customer',
                'inquiry' => $inquiry->id,
            ]), $this->customerAppointmentRequestPayload())
            ->assertSessionHasErrors('inquiry_id');

        $this->assertDatabaseCount('appointments', 0);
        $this->assertDatabaseCount('appointment_assignments', 0);
        $this->assertDatabaseCount('appointment_history', 0);
    }

    public function test_only_customers_can_submit_appointment_requests(): void
    {
        $admin = $this->createUserWithRole('Admin');
        $agent = $this->createActiveAgent();
        $inquiry = $this->createInquiry($this->createUserWithRole('Customer'));
        $route = route('role.inquiries.appointments.store', [
            'roleSlug' => 'customer',
            'inquiry' => $inquiry->id,
        ]);
        $payload = $this->customerAppointmentRequestPayload();

        $this->post($route, $payload)
            ->assertRedirect(route('login'));

        $this->actingAs($admin)
            ->post($route, $payload)
            ->assertForbidden();

        $this->actingAs($agent)
            ->post($route, $payload)
            ->assertForbidden();

        $this->assertDatabaseCount('appointments', 0);
    }

    public function test_customer_request_rejects_unapproved_deleted_or_unavailable_properties(): void
    {
        $customer = $this->createUserWithRole('Customer');
        $unapprovedInquiry = $this->createInquiry($customer, 'Unapproved');
        $unapprovedInquiry->propertyListing->property->update(['approval_status' => 'pending']);

        $deletedInquiry = $this->createInquiry($customer, 'Deleted');
        $deletedInquiry->propertyListing->property->delete();

        $unavailableInquiry = $this->createInquiry($customer, 'Unavailable');
        $unavailableInquiry->propertyListing->update(['listing_status' => 'unavailable']);

        foreach ([$unapprovedInquiry, $deletedInquiry, $unavailableInquiry] as $inquiry) {
            $this->actingAs($customer)
                ->from(route('role.inquiries.index', ['roleSlug' => 'customer']))
                ->post(route('role.inquiries.appointments.store', [
                    'roleSlug' => 'customer',
                    'inquiry' => $inquiry->id,
                ]), $this->customerAppointmentRequestPayload())
                ->assertSessionHasErrors('inquiry_id');
        }

        $this->assertDatabaseCount('appointments', 0);
    }

    public function test_customer_request_without_an_active_agent_remains_unassigned(): void
    {
        $admin = $this->createUserWithRole('Admin', ['name' => 'First Active Admin']);
        $secondAdmin = $this->createUserWithRole('Admin', ['name' => 'Second Active Admin']);
        $inactiveAdmin = $this->createUserWithRole('Admin', ['name' => 'Inactive Admin']);
        $admin->forceFill(['is_active' => true])->save();
        $secondAdmin->forceFill(['is_active' => true])->save();
        $inactiveAdmin->forceFill(['is_active' => false])->save();
        $admin->givePermissionTo(Permission::query()->firstOrCreate([
            'name' => 'manage appointments',
            'guard_name' => 'web',
        ]));
        $customer = $this->createUserWithRole('Customer');
        $inquiry = $this->createInquiry($customer);

        $this->actingAs($customer)
            ->post(route('role.inquiries.appointments.store', [
                'roleSlug' => 'customer',
                'inquiry' => $inquiry->id,
            ]), $this->customerAppointmentRequestPayload())
            ->assertRedirect(route('role.customer-appointments.index', ['roleSlug' => 'customer']))
            ->assertSessionHas('status', 'Appointment request submitted successfully.');

        $appointment = Appointment::query()->where('inquiry_id', $inquiry->id)->firstOrFail();
        $this->assertSame('pending', $appointment->status);
        $this->assertNull($appointment->activeAssignment);
        $this->assertDatabaseCount('appointment_assignments', 0);
        $this->assertDatabaseHas('appointment_history', [
            'appointment_id' => $appointment->id,
            'changed_by' => $customer->id,
            'new_status' => Appointment::STATUS_PENDING,
        ]);

        foreach ([$admin, $secondAdmin] as $activeAdmin) {
            $notification = AppNotification::query()
                ->where('user_id', $activeAdmin->id)
                ->where('type', 'appointment.requested')
                ->firstOrFail();

            $expectedData = [
                'appointment_id' => $appointment->id,
                'inquiry_id' => $inquiry->id,
                'scheduled_at' => $appointment->scheduled_at->toIso8601String(),
                'assignment_required' => true,
            ];
            $actualData = $notification->data;
            ksort($expectedData);
            ksort($actualData);

            $this->assertSame($expectedData, $actualData);
        }

        $this->assertDatabaseMissing('notifications', [
            'user_id' => $inactiveAdmin->id,
            'type' => 'appointment.requested',
        ]);

        $this->flushSession();
        $this->actingAs($admin)
            ->get(route('role.appointments.index', ['roleSlug' => 'admin']))
            ->assertOk()
            ->assertSee('#'.$appointment->id)
            ->assertSee('Unassigned');

        $this->get(route('role.appointments.edit', [
            'roleSlug' => 'admin',
            'appointment' => $appointment->id,
        ]))
            ->assertOk()
            ->assertSee('Currently Assigned Agent')
            ->assertSee('Unassigned')
            ->assertDontSee('name="agent_id"', false);
    }

    public function test_customer_cannot_submit_a_second_active_appointment_for_an_inquiry(): void
    {
        $customer = $this->createUserWithRole('Customer');
        foreach (Appointment::ACTIVE_STATUSES as $status) {
            $inquiry = $this->createInquiry($customer, ucfirst($status).' appointment');
            $this->createAppointment($inquiry, ['status' => $status]);

            $this->actingAs($customer)
                ->from(route('role.inquiries.index', ['roleSlug' => 'customer']))
                ->post(route('role.inquiries.appointments.store', [
                    'roleSlug' => 'customer',
                    'inquiry' => $inquiry->id,
                ]), $this->customerAppointmentRequestPayload())
                ->assertSessionHasErrors('inquiry_id');
        }

        $this->assertDatabaseCount('appointments', count(Appointment::ACTIVE_STATUSES));
    }

    public function test_completed_and_cancelled_appointments_do_not_block_new_requests(): void
    {
        $customer = $this->createUserWithRole('Customer');

        foreach ([Appointment::STATUS_COMPLETED, Appointment::STATUS_CANCELLED] as $status) {
            $inquiry = $this->createInquiry($customer, ucfirst($status).' appointment');
            $this->createAppointment($inquiry, ['status' => $status]);

            $this->actingAs($customer)
                ->post(route('role.inquiries.appointments.store', [
                    'roleSlug' => 'customer',
                    'inquiry' => $inquiry->id,
                ]), $this->customerAppointmentRequestPayload())
                ->assertRedirect(route('role.customer-appointments.index', ['roleSlug' => 'customer']))
                ->assertSessionHas('status', 'Appointment request submitted successfully.');
        }

        $this->assertDatabaseCount('appointments', 4);
    }

    public function test_customer_request_rejects_a_past_datetime(): void
    {
        $customer = $this->createUserWithRole('Customer');
        $inquiry = $this->createInquiry($customer);

        $this->actingAs($customer)
            ->from(route('role.inquiries.index', ['roleSlug' => 'customer']))
            ->post(route('role.inquiries.appointments.store', [
                'roleSlug' => 'customer',
                'inquiry' => $inquiry->id,
            ]), $this->customerAppointmentRequestPayload([
                'scheduled_at' => now()->subDay()->format('Y-m-d\TH:i'),
            ]))
            ->assertSessionHasErrors('scheduled_at');

        $this->assertDatabaseCount('appointments', 0);
    }

    public function test_customer_cannot_forge_the_agent_assignment(): void
    {
        $admin = $this->createUserWithRole('Admin');
        $customer = $this->createUserWithRole('Customer');
        $assignedAgent = $this->createActiveAgent('Assigned Agent');
        $forgedAgent = $this->createActiveAgent('Forged Agent');
        $inquiry = $this->createInquiry($customer);
        $inquiry->assignments()->create([
            'agent_id' => $assignedAgent->id,
            'assigned_by' => $admin->id,
            'assigned_at' => now(),
        ]);

        $this->actingAs($customer)
            ->from(route('role.inquiries.index', ['roleSlug' => 'customer']))
            ->post(route('role.inquiries.appointments.store', [
                'roleSlug' => 'customer',
                'inquiry' => $inquiry->id,
            ]), $this->customerAppointmentRequestPayload([
                'agent_id' => $forgedAgent->id,
            ]))
            ->assertSessionHasErrors('agent_id');

        $this->assertDatabaseCount('appointments', 0);
        $this->assertDatabaseCount('appointment_assignments', 0);
    }

    public function test_customer_can_accept_a_pending_proposal_and_confirm_the_proposed_schedule(): void
    {
        $admin = $this->createUserWithRole('Admin');
        $customer = $this->createUserWithRole('Customer');
        $agent = $this->createActiveAgent('Assigned Agent');
        $appointment = $this->createAppointment($this->createInquiry($customer), [
            'scheduled_at' => now()->addDays(2)->setTime(10, 0),
            'status' => Appointment::STATUS_PENDING_CONFIRMATION,
        ]);
        $this->assignAgent($appointment, $agent, $admin);
        $proposedAt = now()->addDays(5)->setTime(14, 30);
        $proposal = AppointmentProposal::query()->create([
            'appointment_id' => $appointment->id,
            'proposed_by' => $agent->id,
            'proposed_datetime' => $proposedAt,
            'message' => 'An alternative time for your visit.',
            'status' => AppointmentProposal::STATUS_PENDING,
        ]);
        $originalSchedule = $appointment->scheduled_at->copy();

        $this->actingAs($customer)
            ->get(route('role.customer-appointments.show', [
                'roleSlug' => 'customer',
                'appointment' => $appointment->id,
            ]))
            ->assertOk()
            ->assertSee('Accept Proposal')
            ->assertDontSee('Accept Counter-proposal');

        $this->actingAs($customer)
            ->post(route('role.customer-appointments.proposals.respond', [
                'roleSlug' => 'customer',
                'appointment' => $appointment->id,
                'proposal' => $proposal->id,
            ]), ['decision' => 'accepted'])
            ->assertRedirect(route('role.customer-appointments.show', [
                'roleSlug' => 'customer',
                'appointment' => $appointment->id,
            ]))
            ->assertSessionHas('status', 'Appointment proposal accepted.');

        $this->assertSame(Appointment::STATUS_CONFIRMED, $appointment->fresh()->status);
        $this->assertSame($proposedAt->timestamp, $appointment->fresh()->scheduled_at->timestamp);
        $this->assertSame(AppointmentProposal::STATUS_ACCEPTED, $proposal->fresh()->status);
        $this->assertDatabaseHas('appointment_history', [
            'appointment_id' => $appointment->id,
            'changed_by' => $customer->id,
            'previous_status' => Appointment::STATUS_PENDING_CONFIRMATION,
            'new_status' => Appointment::STATUS_CONFIRMED,
            'previous_scheduled_at' => $originalSchedule->format('Y-m-d H:i:s'),
            'new_scheduled_at' => $proposedAt->format('Y-m-d H:i:s'),
        ]);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $agent->id,
            'type' => 'appointment.proposal_accepted',
        ]);
    }

    public function test_customer_can_decline_a_pending_proposal_without_changing_the_requested_schedule(): void
    {
        $admin = $this->createUserWithRole('Admin');
        $customer = $this->createUserWithRole('Customer');
        $agent = $this->createActiveAgent();
        $appointment = $this->createAppointment($this->createInquiry($customer), [
            'scheduled_at' => now()->addDays(2)->setTime(10, 0),
            'status' => Appointment::STATUS_PENDING_CONFIRMATION,
        ]);
        $this->assignAgent($appointment, $agent, $admin);
        $proposal = AppointmentProposal::query()->create([
            'appointment_id' => $appointment->id,
            'proposed_by' => $agent->id,
            'proposed_datetime' => now()->addDays(5)->setTime(14, 30),
            'status' => AppointmentProposal::STATUS_PENDING,
        ]);
        $originalSchedule = $appointment->scheduled_at->copy();

        $this->actingAs($customer)
            ->post(route('role.customer-appointments.proposals.respond', [
                'roleSlug' => 'customer',
                'appointment' => $appointment->id,
                'proposal' => $proposal->id,
            ]), ['decision' => 'declined'])
            ->assertRedirect(route('role.customer-appointments.show', [
                'roleSlug' => 'customer',
                'appointment' => $appointment->id,
            ]))
            ->assertSessionHas('status', 'Appointment proposal declined.');

        $this->assertSame(Appointment::STATUS_ASSIGNED, $appointment->fresh()->status);
        $this->assertSame($originalSchedule->timestamp, $appointment->fresh()->scheduled_at->timestamp);
        $this->assertSame(AppointmentProposal::STATUS_DECLINED, $proposal->fresh()->status);
        $this->assertDatabaseHas('appointment_history', [
            'appointment_id' => $appointment->id,
            'changed_by' => $customer->id,
            'previous_status' => Appointment::STATUS_PENDING_CONFIRMATION,
            'new_status' => Appointment::STATUS_ASSIGNED,
        ]);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $agent->id,
            'type' => 'appointment.proposal_declined',
        ]);
    }

    public function test_proposal_response_requires_appointment_ownership_and_a_pending_proposal(): void
    {
        $admin = $this->createUserWithRole('Admin');
        $customer = $this->createUserWithRole('Customer');
        $otherCustomer = $this->createUserWithRole('Customer');
        $agent = $this->createActiveAgent();
        $appointment = $this->createAppointment($this->createInquiry($customer), [
            'status' => Appointment::STATUS_PENDING_CONFIRMATION,
        ]);
        $this->assignAgent($appointment, $agent, $admin);
        $proposal = AppointmentProposal::query()->create([
            'appointment_id' => $appointment->id,
            'proposed_by' => $agent->id,
            'proposed_datetime' => now()->addDays(5)->setTime(14, 30),
            'status' => AppointmentProposal::STATUS_PENDING,
        ]);
        $route = route('role.customer-appointments.proposals.respond', [
            'roleSlug' => 'customer',
            'appointment' => $appointment->id,
            'proposal' => $proposal->id,
        ]);

        $this->actingAs($otherCustomer)
            ->post($route, ['decision' => 'accepted'])
            ->assertNotFound();

        $proposal->update(['status' => AppointmentProposal::STATUS_DECLINED]);
        $this->actingAs($customer)
            ->from(route('role.customer-appointments.show', [
                'roleSlug' => 'customer',
                'appointment' => $appointment->id,
            ]))
            ->post($route, ['decision' => 'accepted'])
            ->assertSessionHasErrors('decision');

        $this->assertSame(Appointment::STATUS_PENDING_CONFIRMATION, $appointment->fresh()->status);
        $this->assertSame(AppointmentProposal::STATUS_DECLINED, $proposal->fresh()->status);
        $this->assertDatabaseCount('appointment_history', 0);
    }

    public function test_customer_can_accept_an_agent_counter_proposal_for_a_rescheduled_appointment(): void
    {
        $admin = $this->createUserWithRole('Admin');
        $customer = $this->createUserWithRole('Customer');
        $agent = $this->createActiveAgent();
        $appointment = $this->createAppointment($this->createInquiry($customer), [
            'status' => Appointment::STATUS_RESCHEDULED,
        ]);
        $assignment = $this->assignAgent($appointment, $agent, $admin);
        $previousSchedule = $appointment->scheduled_at->copy();
        $counterTime = now()->addDays(8)->setTime(15, 0, 0);
        $proposal = AppointmentProposal::query()->create([
            'appointment_id' => $appointment->id,
            'direction' => AppointmentProposal::DIRECTION_AGENT,
            'proposed_by' => $agent->id,
            'proposed_datetime' => $counterTime,
            'message' => 'The Agent offered this alternative.',
            'status' => AppointmentProposal::STATUS_PENDING,
        ]);
        $showRoute = route('role.customer-appointments.show', [
            'roleSlug' => 'customer',
            'appointment' => $appointment->id,
        ]);
        $responseRoute = route('role.customer-appointments.reschedule-counter-proposals.respond', [
            'roleSlug' => 'customer',
            'appointment' => $appointment->id,
            'proposal' => $proposal->id,
        ]);

        $this->actingAs($customer)
            ->get($showRoute)
            ->assertOk()
            ->assertSee('Counter-proposed by '.$agent->name)
            ->assertSee('Accept Counter-proposal')
            ->assertDontSee('Accept Proposal')
            ->assertSee('Decline Counter-proposal')
            ->assertSee('cw-button-danger', false);

        $this->actingAs($customer)
            ->post($responseRoute, ['decision' => 'accepted'])
            ->assertRedirect($showRoute)
            ->assertSessionHas('status', 'Counter-proposed appointment time accepted.');

        $this->assertSame(Appointment::STATUS_RESCHEDULED, $appointment->fresh()->status);
        $this->assertSame($counterTime->timestamp, $appointment->fresh()->scheduled_at->timestamp);
        $this->assertSame(1, Appointment::query()->whereKey($appointment->id)->count());
        $this->assertSame(AppointmentProposal::STATUS_ACCEPTED, $proposal->fresh()->status);
        $this->assertSame($agent->id, $assignment->fresh()->agent_id);
        $this->assertNull($assignment->fresh()->unassigned_at);
        $this->assertDatabaseHas('appointment_history', [
            'appointment_id' => $appointment->id,
            'changed_by' => $customer->id,
            'previous_status' => Appointment::STATUS_RESCHEDULED,
            'new_status' => Appointment::STATUS_RESCHEDULED,
            'previous_scheduled_at' => $previousSchedule->format('Y-m-d H:i:s'),
            'new_scheduled_at' => $counterTime->format('Y-m-d H:i:s'),
        ]);
        $this->assertStringContainsString(
            'The Agent offered this alternative.',
            AppointmentHistory::query()->where('appointment_id', $appointment->id)->sole()->remarks
        );
        $this->assertDatabaseHas('notifications', [
            'user_id' => $agent->id,
            'type' => 'appointment.reschedule_counter_accepted',
        ]);
    }

    public function test_customer_cannot_accept_an_agent_counter_proposal_that_conflicts_with_the_agents_schedule(): void
    {
        $admin = $this->createUserWithRole('Admin');
        $customer = $this->createUserWithRole('Customer');
        $otherCustomer = $this->createUserWithRole('Customer');
        $agent = $this->createActiveAgent();
        $appointment = $this->createAppointment($this->createInquiry($customer), [
            'status' => Appointment::STATUS_CONFIRMED,
        ]);
        $this->assignAgent($appointment, $agent, $admin);
        $conflictingTime = now()->addDays(8)->setTime(15, 0, 0);
        $conflictingAppointment = $this->createAppointment(
            $this->createInquiry($otherCustomer),
            [
                'status' => Appointment::STATUS_CONFIRMED,
                'scheduled_at' => $conflictingTime,
            ]
        );
        $this->assignAgent($conflictingAppointment, $agent, $admin);
        $proposal = AppointmentProposal::query()->create([
            'appointment_id' => $appointment->id,
            'direction' => AppointmentProposal::DIRECTION_AGENT,
            'proposed_by' => $agent->id,
            'proposed_datetime' => $conflictingTime,
            'status' => AppointmentProposal::STATUS_PENDING,
        ]);
        $showRoute = route('role.customer-appointments.show', [
            'roleSlug' => 'customer',
            'appointment' => $appointment->id,
        ]);
        $responseRoute = route('role.customer-appointments.reschedule-counter-proposals.respond', [
            'roleSlug' => 'customer',
            'appointment' => $appointment->id,
            'proposal' => $proposal->id,
        ]);
        $originalSchedule = $appointment->scheduled_at->copy();

        $this->actingAs($customer)
            ->from($showRoute)
            ->post($responseRoute, ['decision' => 'accepted'])
            ->assertSessionHasErrors('decision');

        $this->assertSame(AppointmentProposal::STATUS_PENDING, $proposal->fresh()->status);
        $this->assertSame(Appointment::STATUS_CONFIRMED, $appointment->fresh()->status);
        $this->assertSame($originalSchedule->timestamp, $appointment->fresh()->scheduled_at->timestamp);
        $this->assertDatabaseCount('appointment_history', 0);
        $this->assertDatabaseCount('notifications', 0);
    }

    public function test_customer_must_provide_a_reason_to_decline_an_agent_counter_proposal(): void
    {
        $admin = $this->createUserWithRole('Admin');
        $customer = $this->createUserWithRole('Customer');
        $agent = $this->createActiveAgent();
        $appointment = $this->createAppointment($this->createInquiry($customer), [
            'status' => Appointment::STATUS_CONFIRMED,
        ]);
        $assignment = $this->assignAgent($appointment, $agent, $admin);
        $previousSchedule = $appointment->scheduled_at->copy();
        $proposal = AppointmentProposal::query()->create([
            'appointment_id' => $appointment->id,
            'direction' => AppointmentProposal::DIRECTION_AGENT,
            'proposed_by' => $agent->id,
            'proposed_datetime' => now()->addDays(8)->setTime(15, 0, 0),
            'message' => 'Agent counter-proposal reason.',
            'status' => AppointmentProposal::STATUS_PENDING,
        ]);
        $showRoute = route('role.customer-appointments.show', [
            'roleSlug' => 'customer',
            'appointment' => $appointment->id,
        ]);
        $responseRoute = route('role.customer-appointments.reschedule-counter-proposals.respond', [
            'roleSlug' => 'customer',
            'appointment' => $appointment->id,
            'proposal' => $proposal->id,
        ]);

        $this->actingAs($customer)
            ->from($showRoute)
            ->post($responseRoute, [
                'decision' => 'declined',
                'reason' => '   ',
            ])
            ->assertSessionHasErrors('reason');

        $this->actingAs($customer)
            ->post($responseRoute, [
                'decision' => 'declined',
                'reason' => '  This time does not work for me.  ',
            ])
            ->assertRedirect($showRoute)
            ->assertSessionHas('status', 'Counter-proposal declined.');

        $this->assertSame(AppointmentProposal::STATUS_DECLINED, $proposal->fresh()->status);
        $this->assertSame(Appointment::STATUS_CONFIRMED, $appointment->fresh()->status);
        $this->assertSame($previousSchedule->timestamp, $appointment->fresh()->scheduled_at->timestamp);
        $this->assertSame($agent->id, $assignment->fresh()->agent_id);
        $this->assertNull($assignment->fresh()->unassigned_at);
        $history = AppointmentHistory::query()->where('appointment_id', $appointment->id)->sole();
        $this->assertSame($customer->id, $history->changed_by);
        $this->assertSame($previousSchedule->timestamp, $history->previous_scheduled_at->timestamp);
        $this->assertSame($previousSchedule->timestamp, $history->new_scheduled_at->timestamp);
        $this->assertStringContainsString('Agent counter-proposal reason.', $history->remarks);
        $this->assertStringContainsString('This time does not work for me.', $history->remarks);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $agent->id,
            'type' => 'appointment.reschedule_counter_declined',
        ]);

        $this->actingAs($customer)
            ->from($showRoute)
            ->post($responseRoute, [
                'decision' => 'declined',
                'reason' => 'Trying again.',
            ])
            ->assertSessionHasErrors('decision');

        $this->assertDatabaseCount('appointment_history', 1);
        $this->assertDatabaseCount('notifications', 1);
    }

    public function test_customer_counter_proposal_response_requires_ownership_current_assignment_and_pending_agent_direction(): void
    {
        $admin = $this->createUserWithRole('Admin');
        $customer = $this->createUserWithRole('Customer');
        $otherCustomer = $this->createUserWithRole('Customer');
        $agent = $this->createActiveAgent();
        $otherAgent = $this->createActiveAgent();
        $appointment = $this->createAppointment($this->createInquiry($customer), [
            'status' => Appointment::STATUS_CONFIRMED,
        ]);
        $this->assignAgent($appointment, $agent, $admin);
        $proposal = AppointmentProposal::query()->create([
            'appointment_id' => $appointment->id,
            'direction' => AppointmentProposal::DIRECTION_AGENT,
            'proposed_by' => $agent->id,
            'proposed_datetime' => now()->addDays(8),
            'status' => AppointmentProposal::STATUS_PENDING,
        ]);
        $route = route('role.customer-appointments.reschedule-counter-proposals.respond', [
            'roleSlug' => 'customer',
            'appointment' => $appointment->id,
            'proposal' => $proposal->id,
        ]);
        $payload = ['decision' => 'accepted'];

        $this->actingAs($otherCustomer)
            ->post($route, $payload)
            ->assertNotFound();

        $appointment->activeAssignment->update(['unassigned_at' => now()]);
        $this->assignAgent($appointment, $otherAgent, $admin);
        $this->actingAs($customer)
            ->from(route('role.customer-appointments.show', [
                'roleSlug' => 'customer',
                'appointment' => $appointment->id,
            ]))
            ->post($route, $payload)
            ->assertSessionHasErrors('decision');

        $proposal->update([
            'proposed_by' => $agent->id,
            'direction' => AppointmentProposal::DIRECTION_CUSTOMER,
        ]);
        $this->actingAs($customer)
            ->post($route, $payload)
            ->assertNotFound();

        $this->assertSame(Appointment::STATUS_CONFIRMED, $appointment->fresh()->status);
        $this->assertSame(AppointmentProposal::STATUS_PENDING, $proposal->fresh()->status);
        $this->assertDatabaseCount('appointment_history', 0);
        $this->assertDatabaseCount('notifications', 0);
    }

    public function test_customer_cannot_respond_to_stale_or_terminal_counter_proposals(): void
    {
        $admin = $this->createUserWithRole('Admin');
        $customer = $this->createUserWithRole('Customer');
        $agent = $this->createActiveAgent();

        foreach ([
            Appointment::STATUS_PENDING,
            Appointment::STATUS_CANCELLED,
            Appointment::STATUS_COMPLETED,
            Appointment::STATUS_REJECTED,
        ] as $status) {
            $appointment = $this->createAppointment($this->createInquiry($customer), [
                'status' => $status,
            ]);
            $this->assignAgent($appointment, $agent, $admin);
            $proposal = AppointmentProposal::query()->create([
                'appointment_id' => $appointment->id,
                'direction' => AppointmentProposal::DIRECTION_AGENT,
                'proposed_by' => $agent->id,
                'proposed_datetime' => now()->addDays(8),
                'status' => AppointmentProposal::STATUS_PENDING,
            ]);
            $route = route('role.customer-appointments.reschedule-counter-proposals.respond', [
                'roleSlug' => 'customer',
                'appointment' => $appointment->id,
                'proposal' => $proposal->id,
            ]);

            $this->actingAs($customer)
                ->from(route('role.customer-appointments.show', [
                    'roleSlug' => 'customer',
                    'appointment' => $appointment->id,
                ]))
                ->post($route, ['decision' => 'accepted'])
                ->assertSessionHasErrors('decision');

            $this->assertSame($status, $appointment->fresh()->status);
            $this->assertSame(AppointmentProposal::STATUS_PENDING, $proposal->fresh()->status);
        }

        $pastAppointment = $this->createAppointment($this->createInquiry($customer), [
            'scheduled_at' => now()->subMinute(),
            'status' => Appointment::STATUS_CONFIRMED,
        ]);
        $this->assignAgent($pastAppointment, $agent, $admin);
        $pastProposal = AppointmentProposal::query()->create([
            'appointment_id' => $pastAppointment->id,
            'direction' => AppointmentProposal::DIRECTION_AGENT,
            'proposed_by' => $agent->id,
            'proposed_datetime' => now()->addDays(8),
            'status' => AppointmentProposal::STATUS_PENDING,
        ]);
        $pastRoute = route('role.customer-appointments.reschedule-counter-proposals.respond', [
            'roleSlug' => 'customer',
            'appointment' => $pastAppointment->id,
            'proposal' => $pastProposal->id,
        ]);

        $this->actingAs($customer)
            ->from(route('role.customer-appointments.show', [
                'roleSlug' => 'customer',
                'appointment' => $pastAppointment->id,
            ]))
            ->post($pastRoute, ['decision' => 'accepted'])
            ->assertSessionHasErrors('decision');

        $this->assertSame(AppointmentProposal::STATUS_PENDING, $pastProposal->fresh()->status);
        $this->assertDatabaseCount('appointment_history', 0);
        $this->assertDatabaseCount('notifications', 0);
    }

    public function test_customer_acceptance_rechecks_counter_proposal_schedule_conflicts(): void
    {
        $admin = $this->createUserWithRole('Admin');
        $customer = $this->createUserWithRole('Customer');
        $otherCustomer = $this->createUserWithRole('Customer');
        $agent = $this->createActiveAgent();
        $appointment = $this->createAppointment($this->createInquiry($customer), [
            'status' => Appointment::STATUS_CONFIRMED,
        ]);
        $this->assignAgent($appointment, $agent, $admin);
        $conflictingTime = now()->addDays(8)->setTime(15, 0, 0);
        $conflictingAppointment = $this->createAppointment(
            $this->createInquiry($otherCustomer),
            [
                'status' => Appointment::STATUS_CONFIRMED,
                'scheduled_at' => $conflictingTime,
            ]
        );
        $this->assignAgent($conflictingAppointment, $agent, $admin);
        $proposal = AppointmentProposal::query()->create([
            'appointment_id' => $appointment->id,
            'direction' => AppointmentProposal::DIRECTION_AGENT,
            'proposed_by' => $agent->id,
            'proposed_datetime' => $conflictingTime,
            'status' => AppointmentProposal::STATUS_PENDING,
        ]);
        $route = route('role.customer-appointments.reschedule-counter-proposals.respond', [
            'roleSlug' => 'customer',
            'appointment' => $appointment->id,
            'proposal' => $proposal->id,
        ]);
        $showRoute = route('role.customer-appointments.show', [
            'roleSlug' => 'customer',
            'appointment' => $appointment->id,
        ]);
        $originalSchedule = $appointment->scheduled_at->copy();

        $this->actingAs($customer)
            ->from($showRoute)
            ->post($route, ['decision' => 'accepted'])
            ->assertSessionHasErrors('decision');

        $this->assertSame(AppointmentProposal::STATUS_PENDING, $proposal->fresh()->status);
        $this->assertSame(Appointment::STATUS_CONFIRMED, $appointment->fresh()->status);
        $this->assertSame($originalSchedule->timestamp, $appointment->fresh()->scheduled_at->timestamp);
        $this->assertDatabaseCount('appointment_history', 0);
        $this->assertDatabaseCount('notifications', 0);
    }

    public function test_customer_can_request_a_reschedule_without_changing_the_appointment_or_assignment(): void
    {
        $admin = $this->createUserWithRole('Admin');
        $customer = $this->createUserWithRole('Customer');
        $agent = $this->createActiveAgent();
        $originalSchedule = now()->addDays(5)->setTime(10, 0, 0);
        $appointment = $this->createAppointment($this->createInquiry($customer), [
            'scheduled_at' => $originalSchedule,
            'status' => Appointment::STATUS_CONFIRMED,
        ]);
        $assignment = $this->assignAgent($appointment, $agent, $admin);
        $requestedAt = now()->next(Carbon::MONDAY)->addWeek()->setTime(15, 0, 0);
        $showRoute = route('role.customer-appointments.show', [
            'roleSlug' => 'customer',
            'appointment' => $appointment->id,
        ]);

        $this->actingAs($customer)
            ->get($showRoute)
            ->assertOk()
            ->assertSee('grid gap-4 lg:grid-cols-2', false)
            ->assertSee('Request a new appointment time')
            ->assertSee('data-appointment-modal-open="appointment-reschedule-modal"', false)
            ->assertSee('id="appointment-reschedule-modal"', false)
            ->assertSee('id="requested-date"', false)
            ->assertSee('id="reschedule-time-slots"', false)
            ->assertDontSee('type="datetime-local"', false)
            ->assertSee('data-appointment-modal-open="appointment-cancellation-modal"', false)
            ->assertSee('id="appointment-cancellation-modal"', false);

        $this->actingAs($customer)
            ->post(route('role.customer-appointments.reschedule-requests.store', [
                'roleSlug' => 'customer',
                'appointment' => $appointment->id,
            ]), [
                'requested_datetime' => $requestedAt->format('Y-m-d\TH:i'),
                'reason' => '  My schedule has changed.  ',
            ])
            ->assertRedirect($showRoute)
            ->assertSessionHas('status', 'Reschedule request sent to your Agent.');

        $this->actingAs($customer)
            ->get($showRoute)
            ->assertOk()
            ->assertSee('Request Reschedule')
            ->assertSee('data-appointment-status="request_reschedule"', false);

        $proposal = AppointmentProposal::query()
            ->where('appointment_id', $appointment->id)
            ->sole();
        $this->assertSame(AppointmentProposal::DIRECTION_CUSTOMER, $proposal->direction);
        $this->assertSame(AppointmentProposal::STATUS_PENDING, $proposal->status);
        $this->assertSame($customer->id, $proposal->proposed_by);
        $this->assertSame('My schedule has changed.', $proposal->message);
        $this->assertSame($requestedAt->timestamp, $proposal->proposed_datetime->timestamp);
        $this->assertNull($appointment->fresh()->pendingProposal);
        $this->assertSame(Appointment::STATUS_CONFIRMED, $appointment->fresh()->status);
        $this->assertSame($originalSchedule->timestamp, $appointment->fresh()->scheduled_at->timestamp);
        $this->assertSame(1, AppointmentAssignment::query()
            ->where('appointment_id', $appointment->id)
            ->count());
        $this->assertNull($assignment->fresh()->unassigned_at);

        $history = AppointmentHistory::query()
            ->where('appointment_id', $appointment->id)
            ->sole();
        $this->assertSame($customer->id, $history->changed_by);
        $this->assertSame(Appointment::STATUS_CONFIRMED, $history->previous_status);
        $this->assertSame(Appointment::STATUS_CONFIRMED, $history->new_status);
        $this->assertSame($originalSchedule->timestamp, $history->previous_scheduled_at->timestamp);
        $this->assertSame($originalSchedule->timestamp, $history->new_scheduled_at->timestamp);
        $this->assertStringContainsString('My schedule has changed.', $history->remarks);
        $this->assertStringContainsString($requestedAt->format('M j, Y g:i A'), $history->remarks);
        $this->assertSame(1, AppNotification::query()
            ->where('user_id', $agent->id)
            ->where('type', 'appointment.reschedule_requested')
            ->count());
        $this->assertSame(0, AppNotification::query()
            ->where('user_id', $customer->id)
            ->where('type', 'appointment.reschedule_requested')
            ->count());

        $this->actingAs($customer)
            ->get($showRoute)
            ->assertOk()
            ->assertSee('Current Appointment')
            ->assertSee('Appointment Status')
            ->assertSee('Confirmed')
            ->assertSee('Reschedule Requests')
            ->assertSee('Awaiting Agent Approval')
            ->assertSee('Current Appointment Date and Time')
            ->assertSee('Requested New Date and Time')
            ->assertSee($originalSchedule->format('l, M j, Y \a\t g:i A'))
            ->assertSee($requestedAt->format('l, M j, Y \a\t g:i A'))
            ->assertSee('Requested by you')
            ->assertSee('Waiting for your assigned Agent to review this request.')
            ->assertDontSee('Send Reschedule Request');
    }

    public function test_customer_reschedule_availability_uses_hourly_slots_and_hides_other_customers_appointments(): void
    {
        $admin = $this->createUserWithRole('Admin');
        $customer = $this->createUserWithRole('Customer');
        $otherCustomer = $this->createUserWithRole('Customer');
        $agent = $this->createActiveAgent();
        $date = now()->next(Carbon::MONDAY);
        $appointment = $this->createAppointment($this->createInquiry($customer), [
            'duration_minutes' => 60,
            'scheduled_at' => $date->copy()->setTime(9, 0),
            'status' => Appointment::STATUS_CONFIRMED,
        ]);
        $this->assignAgent($appointment, $agent, $admin);
        $bookedAppointment = $this->createAppointment($this->createInquiry($otherCustomer), [
            'duration_minutes' => 60,
            'scheduled_at' => $date->copy()->setTime(10, 0),
            'status' => Appointment::STATUS_ASSIGNED,
        ]);
        $this->assignAgent($bookedAppointment, $agent, $admin);
        $this->travelTo($date->copy()->setTime(8, 0));

        $availabilityRoute = route(
            'role.customer-appointments.reschedule-requests.availability',
            ['roleSlug' => 'customer', 'appointment' => $appointment->id]
        );

        $response = $this->actingAs($customer)
            ->getJson($availabilityRoute.'?date='.$date->toDateString())
            ->assertOk()
            ->assertJsonPath('slots.0.time', '09:00')
            ->assertJsonPath('slots.0.available', true)
            ->assertJsonPath('slots.1.time', '10:00')
            ->assertJsonPath('slots.1.available', false)
            ->assertJsonPath('slots.1.reason', 'booked')
            ->assertJsonPath('slots.7.time', '16:00')
            ->assertJsonPath('slots.7.available', true);

        $this->assertCount(8, $response->json('slots'));

        $sunday = $date->copy()->next(Carbon::SUNDAY);
        $this->actingAs($customer)
            ->getJson($availabilityRoute.'?date='.$sunday->toDateString())
            ->assertOk()
            ->assertJsonPath('slots', [])
            ->assertJsonPath('message', 'Reschedule times are available Monday through Saturday.');

        $otherAppointmentRoute = route(
            'role.customer-appointments.reschedule-requests.availability',
            ['roleSlug' => 'customer', 'appointment' => $bookedAppointment->id]
        );
        $this->actingAs($customer)
            ->getJson($otherAppointmentRoute.'?date='.$date->toDateString())
            ->assertNotFound();

        $this->actingAs($customer)
            ->post(route('role.customer-appointments.reschedule-requests.store', [
                'roleSlug' => 'customer',
                'appointment' => $appointment->id,
            ]), [
                'requested_datetime' => $date->copy()->setTime(9, 30)->format('Y-m-d\TH:i'),
                'reason' => 'I need a different time.',
            ])
            ->assertSessionHasErrors('requested_datetime');
    }

    public function test_customer_cannot_create_a_duplicate_pending_reschedule_request(): void
    {
        $admin = $this->createUserWithRole('Admin');
        $customer = $this->createUserWithRole('Customer');
        $agent = $this->createActiveAgent();
        $appointment = $this->createAppointment($this->createInquiry($customer), [
            'status' => Appointment::STATUS_RESCHEDULED,
        ]);
        $this->assignAgent($appointment, $agent, $admin);
        AppointmentProposal::query()->create([
            'appointment_id' => $appointment->id,
            'direction' => AppointmentProposal::DIRECTION_CUSTOMER,
            'proposed_by' => $customer->id,
            'proposed_datetime' => now()->addDays(6)->setTime(12, 0),
            'message' => 'Existing request.',
            'status' => AppointmentProposal::STATUS_PENDING,
        ]);

        $showRoute = route('role.customer-appointments.show', [
            'roleSlug' => 'customer',
            'appointment' => $appointment->id,
        ]);
        $this->actingAs($customer)
            ->get($showRoute)
            ->assertOk()
            ->assertSee('Awaiting Agent Approval')
            ->assertSee('Request appointment cancellation')
            ->assertDontSee('Send Reschedule Request');

        $this->actingAs($customer)
            ->from($showRoute)
            ->post(route('role.customer-appointments.reschedule-requests.store', [
                'roleSlug' => 'customer',
                'appointment' => $appointment->id,
            ]), [
                'requested_datetime' => now()->addDays(7)->setTime(12, 0)->format('Y-m-d\TH:i'),
                'reason' => 'A second request.',
            ])
            ->assertSessionHasErrors('requested_datetime');

        $this->assertSame(1, AppointmentProposal::query()
            ->where('appointment_id', $appointment->id)
            ->where('direction', AppointmentProposal::DIRECTION_CUSTOMER)
            ->where('status', AppointmentProposal::STATUS_PENDING)
            ->count());
        $this->assertDatabaseCount('appointment_history', 0);
        $this->assertDatabaseCount('notifications', 0);
    }

    public function test_customer_can_request_cancellation_while_a_reschedule_request_is_pending(): void
    {
        $admin = $this->createUserWithRole('Admin');
        $customer = $this->createUserWithRole('Customer');
        $agent = $this->createActiveAgent();
        $appointment = $this->createAppointment($this->createInquiry($customer), [
            'status' => Appointment::STATUS_CONFIRMED,
        ]);
        $this->assignAgent($appointment, $agent, $admin);
        $scheduledAt = $appointment->scheduled_at->copy();
        $proposal = AppointmentProposal::query()->create([
            'appointment_id' => $appointment->id,
            'direction' => AppointmentProposal::DIRECTION_CUSTOMER,
            'proposed_by' => $customer->id,
            'proposed_datetime' => now()->addDays(6)->setTime(12, 0),
            'message' => 'Existing request.',
            'status' => AppointmentProposal::STATUS_PENDING,
        ]);
        $showRoute = route('role.customer-appointments.show', [
            'roleSlug' => 'customer',
            'appointment' => $appointment->id,
        ]);

        $this->actingAs($customer)
            ->get($showRoute)
            ->assertOk()
            ->assertSee('Awaiting Agent Approval')
            ->assertSee('Request appointment cancellation')
            ->assertDontSee('Send Reschedule Request');

        $this->actingAs($customer)
            ->patch(route('role.customer-appointments.cancel', [
                'roleSlug' => 'customer',
                'appointment' => $appointment->id,
            ]), ['reason' => 'I can no longer attend.'])
            ->assertRedirect($showRoute);

        $this->assertSame(Appointment::STATUS_CANCELLATION_PENDING, $appointment->fresh()->status);
        $this->assertSame($scheduledAt->timestamp, $appointment->fresh()->scheduled_at->timestamp);
        $this->assertSame(AppointmentProposal::STATUS_PENDING, $proposal->fresh()->status);
    }

    public function test_removed_property_disables_appointment_actions_and_rejects_customer_cancellation(): void
    {
        $admin = $this->createUserWithRole('Admin');
        $customer = $this->createUserWithRole('Customer');
        $agent = $this->createActiveAgent();
        $inquiry = $this->createInquiry($customer);
        $property = $inquiry->propertyListing->property;
        $appointment = $this->createStandaloneAppointment(
            $customer,
            $property,
            Appointment::STATUS_CONFIRMED
        );
        $this->assignPropertyAgent($inquiry, $agent, $admin);

        $this->asRole($admin, 'Admin');
        app(\App\Services\PropertyService::class)->delete($property->id);

        $showRoute = route('role.customer-appointments.show', [
            'roleSlug' => 'customer',
            'appointment' => $appointment->id,
        ]);
        $this->asRole($customer, 'Customer');
        $this->actingAs($customer)
            ->get($showRoute)
            ->assertOk()
            ->assertSee('Property unavailable')
            ->assertSee('Appointment actions are unavailable because this property is no longer available.')
            ->assertSeeInOrder([
                'Appointment actions are unavailable because this property is no longer available.',
                'Current Appointment',
            ])
            ->assertDontSee('Request appointment cancellation')
            ->assertDontSee('Request Cancellation');

        $this->actingAs($customer)
            ->patch(route('role.customer-appointments.cancel', [
                'roleSlug' => 'customer',
                'appointment' => $appointment->id,
            ]), ['reason' => 'I can no longer attend.'])
            ->assertRedirect($showRoute)
            ->assertSessionHasErrors('status');

        $this->assertSame(Appointment::STATUS_CONFIRMED, $appointment->fresh()->status);
        $this->assertDatabaseCount('appointment_history', 0);
    }

    public function test_customer_can_submit_a_new_reschedule_request_after_agent_rejects_one(): void
    {
        $admin = $this->createUserWithRole('Admin');
        $customer = $this->createUserWithRole('Customer');
        $agent = $this->createActiveAgent();
        $appointment = $this->createAppointment($this->createInquiry($customer), [
            'status' => Appointment::STATUS_CONFIRMED,
        ]);
        $this->assignAgent($appointment, $agent, $admin);
        $scheduledAt = $appointment->scheduled_at->copy();
        $rejectedProposal = AppointmentProposal::query()->create([
            'appointment_id' => $appointment->id,
            'direction' => AppointmentProposal::DIRECTION_CUSTOMER,
            'proposed_by' => $customer->id,
            'proposed_datetime' => now()->addDays(6)->setTime(12, 0),
            'message' => 'First request.',
            'status' => AppointmentProposal::STATUS_PENDING,
        ]);
        $agentShowRoute = route('role.agent-appointments.show', [
            'roleSlug' => 'agent',
            'appointment' => $appointment->id,
        ]);
        $this->asRole($agent, 'Agent');
        $this->actingAs($agent)
            ->post(route('role.agent-appointments.customer-reschedule-requests.respond', [
                'roleSlug' => 'agent',
                'appointment' => $appointment->id,
                'proposal' => $rejectedProposal->id,
            ]), [
                'decision' => 'declined',
                'reason' => 'The requested time is unavailable.',
            ])
            ->assertRedirect($agentShowRoute);

        $this->asRole($customer, 'Customer');
        $customerShowRoute = route('role.customer-appointments.show', [
            'roleSlug' => 'customer',
            'appointment' => $appointment->id,
        ]);
        $this->actingAs($customer)
            ->get($customerShowRoute)
            ->assertOk()
            ->assertSee('Rejected')
            ->assertSee('Send Reschedule Request')
            ->assertSee('Request appointment cancellation');

        $this->actingAs($customer)
            ->from($customerShowRoute)
            ->post(route('role.customer-appointments.reschedule-requests.store', [
                'roleSlug' => 'customer',
                'appointment' => $appointment->id,
            ]), [
                'requested_datetime' => now()->addDays(8)->setTime(12, 0)->format('Y-m-d\TH:i'),
                'reason' => 'A new date works better.',
            ])
            ->assertRedirect($customerShowRoute);

        $this->assertSame(AppointmentProposal::STATUS_REJECTED, $rejectedProposal->fresh()->status);
        $this->assertSame(Appointment::STATUS_CONFIRMED, $appointment->fresh()->status);
        $this->assertSame($scheduledAt->timestamp, $appointment->fresh()->scheduled_at->timestamp);
        $this->assertSame(1, AppointmentProposal::query()
            ->where('appointment_id', $appointment->id)
            ->where('direction', AppointmentProposal::DIRECTION_CUSTOMER)
            ->where('status', AppointmentProposal::STATUS_PENDING)
            ->count());
    }

    public function test_customer_can_request_cancellation_after_agent_rejects_a_reschedule_request(): void
    {
        $admin = $this->createUserWithRole('Admin');
        $customer = $this->createUserWithRole('Customer');
        $agent = $this->createActiveAgent();
        $appointment = $this->createAppointment($this->createInquiry($customer), [
            'status' => Appointment::STATUS_CONFIRMED,
        ]);
        $this->assignAgent($appointment, $agent, $admin);
        $scheduledAt = $appointment->scheduled_at->copy();
        $proposal = AppointmentProposal::query()->create([
            'appointment_id' => $appointment->id,
            'direction' => AppointmentProposal::DIRECTION_CUSTOMER,
            'proposed_by' => $customer->id,
            'proposed_datetime' => now()->addDays(6)->setTime(12, 0),
            'message' => 'Please change the schedule.',
            'status' => AppointmentProposal::STATUS_PENDING,
        ]);
        $agentShowRoute = route('role.agent-appointments.show', [
            'roleSlug' => 'agent',
            'appointment' => $appointment->id,
        ]);
        $this->asRole($agent, 'Agent');
        $this->actingAs($agent)
            ->post(route('role.agent-appointments.customer-reschedule-requests.respond', [
                'roleSlug' => 'agent',
                'appointment' => $appointment->id,
                'proposal' => $proposal->id,
            ]), [
                'decision' => 'declined',
                'reason' => 'The requested time is unavailable.',
            ])
            ->assertRedirect($agentShowRoute);

        $this->asRole($customer, 'Customer');
        $customerShowRoute = route('role.customer-appointments.show', [
            'roleSlug' => 'customer',
            'appointment' => $appointment->id,
        ]);
        $this->actingAs($customer)
            ->get($customerShowRoute)
            ->assertOk()
            ->assertSee('Rejected')
            ->assertSee('Request Cancellation')
            ->assertSee('Send Reschedule Request');

        $this->actingAs($customer)
            ->patch(route('role.customer-appointments.cancel', [
                'roleSlug' => 'customer',
                'appointment' => $appointment->id,
            ]), ['reason' => 'I can no longer attend.'])
            ->assertRedirect($customerShowRoute);

        $this->assertSame(AppointmentProposal::STATUS_REJECTED, $proposal->fresh()->status);
        $this->assertSame(Appointment::STATUS_CANCELLATION_PENDING, $appointment->fresh()->status);
        $this->assertSame($scheduledAt->timestamp, $appointment->fresh()->scheduled_at->timestamp);
    }

    public function test_customer_cannot_create_a_reschedule_request_while_an_agent_counter_proposal_is_pending(): void
    {
        $admin = $this->createUserWithRole('Admin');
        $customer = $this->createUserWithRole('Customer');
        $agent = $this->createActiveAgent();
        $appointment = $this->createAppointment($this->createInquiry($customer), [
            'status' => Appointment::STATUS_CONFIRMED,
        ]);
        $this->assignAgent($appointment, $agent, $admin);
        AppointmentProposal::query()->create([
            'appointment_id' => $appointment->id,
            'direction' => AppointmentProposal::DIRECTION_AGENT,
            'proposed_by' => $agent->id,
            'proposed_datetime' => now()->addDays(6)->setTime(12, 0),
            'message' => 'Agent counter-proposal.',
            'status' => AppointmentProposal::STATUS_PENDING,
        ]);
        $showRoute = route('role.customer-appointments.show', [
            'roleSlug' => 'customer',
            'appointment' => $appointment->id,
        ]);
        $requestRoute = route('role.customer-appointments.reschedule-requests.store', [
            'roleSlug' => 'customer',
            'appointment' => $appointment->id,
        ]);

        $this->actingAs($customer)
            ->get($showRoute)
            ->assertOk()
            ->assertSee('Accept Counter-proposal')
            ->assertDontSee('Request a new appointment time');

        $this->actingAs($customer)
            ->from($showRoute)
            ->post($requestRoute, [
                'requested_datetime' => now()->addDays(8)->setTime(12, 0)->format('Y-m-d\TH:i'),
                'reason' => 'Please move this appointment again.',
            ])
            ->assertSessionHasErrors('requested_datetime');

        $this->assertSame(1, AppointmentProposal::query()
            ->where('appointment_id', $appointment->id)
            ->where('status', AppointmentProposal::STATUS_PENDING)
            ->count());
        $this->assertDatabaseCount('appointment_history', 0);
    }

    public function test_customer_can_request_a_reschedule_when_only_a_stale_agents_counter_proposal_is_pending(): void
    {
        $admin = $this->createUserWithRole('Admin');
        $customer = $this->createUserWithRole('Customer');
        $previousAgent = $this->createActiveAgent('Previous Agent');
        $currentAgent = $this->createActiveAgent('Current Agent');
        $appointment = $this->createAppointment($this->createInquiry($customer), [
            'status' => Appointment::STATUS_CONFIRMED,
        ]);
        $assignment = $this->assignAgent($appointment, $currentAgent, $admin);
        $staleProposal = AppointmentProposal::query()->create([
            'appointment_id' => $appointment->id,
            'direction' => AppointmentProposal::DIRECTION_AGENT,
            'proposed_by' => $previousAgent->id,
            'proposed_datetime' => now()->addDays(6)->setTime(12, 0),
            'message' => 'The previous Agent offered this time.',
            'status' => AppointmentProposal::STATUS_PENDING,
        ]);
        $showRoute = route('role.customer-appointments.show', [
            'roleSlug' => 'customer',
            'appointment' => $appointment->id,
        ]);

        $this->actingAs($customer)
            ->get($showRoute)
            ->assertOk()
            ->assertSee('No longer valid')
            ->assertSee('Request a new appointment time')
            ->assertDontSee('Accept Counter-proposal');

        $requestedAt = now()->addDays(8)->setTime(12, 0);
        $this->actingAs($customer)
            ->post(route('role.customer-appointments.reschedule-requests.store', [
                'roleSlug' => 'customer',
                'appointment' => $appointment->id,
            ]), [
                'requested_datetime' => $requestedAt->format('Y-m-d\TH:i'),
                'reason' => 'I need another available time.',
            ])
            ->assertRedirect($showRoute)
            ->assertSessionHas('status', 'Reschedule request sent to your Agent.');

        $this->assertSame(AppointmentProposal::STATUS_DECLINED, $staleProposal->fresh()->status);
        $this->assertSame(Appointment::STATUS_CONFIRMED, $appointment->fresh()->status);
        $this->assertSame($assignment->id, $appointment->fresh()->activeAssignment->id);
        $this->assertSame($currentAgent->id, $assignment->fresh()->agent_id);
        $this->assertNull($assignment->fresh()->unassigned_at);

        $customerProposal = AppointmentProposal::query()
            ->where('appointment_id', $appointment->id)
            ->where('direction', AppointmentProposal::DIRECTION_CUSTOMER)
            ->where('status', AppointmentProposal::STATUS_PENDING)
            ->sole();
        $this->assertSame($customer->id, $customerProposal->proposed_by);
        $this->assertSame($requestedAt->timestamp, $customerProposal->proposed_datetime->timestamp);

        $this->assertSame(2, AppointmentHistory::query()
            ->where('appointment_id', $appointment->id)
            ->count());
        $this->assertDatabaseHas('appointment_history', [
            'appointment_id' => $appointment->id,
            'changed_by' => $customer->id,
        ]);
        $this->assertStringContainsString(
            'Agent counter-proposal invalidated',
            AppointmentHistory::query()
                ->where('appointment_id', $appointment->id)
                ->where('remarks', 'like', 'Agent counter-proposal invalidated:%')
                ->sole()
                ->remarks
        );
        $this->assertDatabaseHas('notifications', [
            'user_id' => $currentAgent->id,
            'type' => 'appointment.reschedule_requested',
        ]);
        $this->assertDatabaseHas('appointment_history', [
            'appointment_id' => $appointment->id,
            'remarks' => 'Customer requested a reschedule from '
                .$appointment->scheduled_at->format('M j, Y g:i A')
                .' to '.$requestedAt->format('M j, Y g:i A')
                .'. Reason: I need another available time.',
        ]);

        $this->actingAs($customer)
            ->get($showRoute)
            ->assertOk()
            ->assertSee('Invalidated')
            ->assertSee('The Agent assignment changed, so the previous counter-proposal is no longer valid.')
            ->assertDontSee('Agent #'.$previousAgent->id)
            ->assertDontSee('Agent #'.$currentAgent->id);
    }

    public function test_customer_reschedule_requests_require_ownership_and_an_eligible_future_appointment(): void
    {
        $customer = $this->createUserWithRole('Customer');
        $otherCustomer = $this->createUserWithRole('Customer');
        $appointment = $this->createAppointment($this->createInquiry($customer), [
            'status' => Appointment::STATUS_CONFIRMED,
        ]);
        $route = route('role.customer-appointments.reschedule-requests.store', [
            'roleSlug' => 'customer',
            'appointment' => $appointment->id,
        ]);
        $payload = [
            'requested_datetime' => now()->addDays(7)->setTime(12, 0)->format('Y-m-d\TH:i'),
            'reason' => 'Please move my appointment.',
        ];

        $this->actingAs($otherCustomer)
            ->post($route, $payload)
            ->assertNotFound();

        foreach ([
            Appointment::STATUS_PENDING,
            Appointment::STATUS_COMPLETED,
            Appointment::STATUS_IN_PROGRESS,
            Appointment::STATUS_CANCELLED,
            Appointment::STATUS_REJECTED,
        ] as $status) {
            $ineligibleAppointment = $this->createAppointment($this->createInquiry($customer), [
                'status' => $status,
            ]);
            $ineligibleShowRoute = route('role.customer-appointments.show', [
                'roleSlug' => 'customer',
                'appointment' => $ineligibleAppointment->id,
            ]);

            $this->actingAs($customer)
                ->get($ineligibleShowRoute)
                ->assertOk()
                ->assertDontSee('Send Reschedule Request');

            $this->actingAs($customer)
                ->from($ineligibleShowRoute)
                ->post(route('role.customer-appointments.reschedule-requests.store', [
                    'roleSlug' => 'customer',
                    'appointment' => $ineligibleAppointment->id,
                ]), $payload)
                ->assertSessionHasErrors('status');
        }

        $pastAppointment = $this->createAppointment($this->createInquiry($customer), [
            'scheduled_at' => now()->subMinute(),
            'status' => Appointment::STATUS_CONFIRMED,
        ]);
        $this->actingAs($customer)
            ->from(route('role.customer-appointments.show', [
                'roleSlug' => 'customer',
                'appointment' => $pastAppointment->id,
            ]))
            ->post(route('role.customer-appointments.reschedule-requests.store', [
                'roleSlug' => 'customer',
                'appointment' => $pastAppointment->id,
            ]), $payload)
            ->assertSessionHasErrors('status');

        $this->assertDatabaseCount('appointment_proposals', 0);
        $this->assertDatabaseCount('appointment_history', 0);
    }

    public function test_customer_reschedule_request_rejects_agent_schedule_conflicts_and_client_controlled_fields(): void
    {
        $admin = $this->createUserWithRole('Admin');
        $customer = $this->createUserWithRole('Customer');
        $otherCustomer = $this->createUserWithRole('Customer');
        $agent = $this->createActiveAgent();
        $appointment = $this->createAppointment($this->createInquiry($customer), [
            'status' => Appointment::STATUS_CONFIRMED,
        ]);
        $this->assignAgent($appointment, $agent, $admin);
        $conflictingTime = now()->addDays(6)->setTime(10, 0);
        $conflictingAppointment = $this->createAppointment($this->createInquiry($otherCustomer), [
            'scheduled_at' => $conflictingTime,
            'status' => Appointment::STATUS_CONFIRMED,
        ]);
        $this->assignAgent($conflictingAppointment, $agent, $admin);
        $route = route('role.customer-appointments.reschedule-requests.store', [
            'roleSlug' => 'customer',
            'appointment' => $appointment->id,
        ]);

        $this->actingAs($customer)
            ->from(route('role.customer-appointments.show', [
                'roleSlug' => 'customer',
                'appointment' => $appointment->id,
            ]))
            ->post($route, [
                'requested_datetime' => $conflictingTime->format('Y-m-d\TH:i'),
                'reason' => 'Please reschedule.',
            ])
            ->assertSessionHasErrors('requested_datetime');

        $this->actingAs($customer)
            ->from(route('role.customer-appointments.show', [
                'roleSlug' => 'customer',
                'appointment' => $appointment->id,
            ]))
            ->post($route, [
                'requested_datetime' => now()->addDays(8)->setTime(10, 0)->format('Y-m-d\TH:i'),
                'reason' => '   ',
            ])
            ->assertSessionHasErrors('reason');

        $this->actingAs($customer)
            ->from(route('role.customer-appointments.show', [
                'roleSlug' => 'customer',
                'appointment' => $appointment->id,
            ]))
            ->post($route, [
                'requested_datetime' => now()->addDays(8)->setTime(10, 0)->format('Y-m-d\TH:i'),
                'reason' => 'Please reschedule.',
                'customer_id' => $otherCustomer->id,
                'agent_id' => $otherCustomer->id,
                'direction' => AppointmentProposal::DIRECTION_AGENT,
                'proposed_by' => $otherCustomer->id,
                'status' => AppointmentProposal::STATUS_ACCEPTED,
            ])
            ->assertSessionHasErrors([
                'customer_id',
                'agent_id',
                'direction',
                'proposed_by',
                'status',
            ]);

        $this->assertDatabaseCount('appointment_proposals', 0);
        $this->assertDatabaseCount('appointment_history', 0);
        $this->assertDatabaseCount('notifications', 0);
    }

    public function test_customer_cannot_request_cancellation_for_an_unconfirmed_appointment(): void
    {
        $admin = $this->createUserWithRole('Admin');
        $customer = $this->createUserWithRole('Customer');
        $agent = $this->createActiveAgent();
        $appointment = $this->createAppointment($this->createInquiry($customer), [
            'status' => Appointment::STATUS_REQUESTED,
        ]);
        $this->assignAgent($appointment, $agent, $admin);
        $showRoute = route('role.customer-appointments.show', [
            'roleSlug' => 'customer',
            'appointment' => $appointment->id,
        ]);
        $cancelRoute = route('role.customer-appointments.cancel', [
            'roleSlug' => 'customer',
            'appointment' => $appointment->id,
        ]);

        $this->actingAs($customer)
            ->get($showRoute)
            ->assertOk()
            ->assertDontSee('Request Cancellation')
            ->assertDontSee('Cancel Appointment')
            ->assertDontSee('Send Reschedule Request');

        $this->actingAs($customer)
            ->from($showRoute)
            ->patch($cancelRoute, ['reason' => 'My plans have changed.'])
            ->assertSessionHasErrors('status');

        $this->assertSame(Appointment::STATUS_REQUESTED, $appointment->fresh()->status);
        $this->assertSame(1, AppointmentAssignment::query()
            ->where('appointment_id', $appointment->id)
            ->count());
        $this->assertDatabaseCount('appointment_history', 0);
        $this->assertDatabaseCount('notifications', 0);
    }

    public function test_customer_cancellation_requests_for_confirmed_and_rescheduled_appointments_notify_admin_when_unassigned(): void
    {
        $customer = $this->createUserWithRole('Customer');
        $activeAdmin = $this->createUserWithRole('Admin');
        $activeAdmin->forceFill(['is_active' => true])->save();
        $inactiveAdmin = $this->createUserWithRole('Admin');
        $inactiveAdmin->forceFill(['is_active' => false])->save();

        foreach ([
            Appointment::STATUS_CONFIRMED,
            Appointment::STATUS_RESCHEDULED,
        ] as $status) {
            $appointment = $this->createAppointment(
                $this->createInquiry($customer),
                ['status' => $status]
            );
            $showRoute = route('role.customer-appointments.show', [
                'roleSlug' => 'customer',
                'appointment' => $appointment->id,
            ]);

            $this->asRole($customer, 'Customer');
            $this->actingAs($customer)
                ->patch(route('role.customer-appointments.cancel', [
                    'roleSlug' => 'customer',
                    'appointment' => $appointment->id,
                ]), ['reason' => 'Unable to attend.'])
                ->assertRedirect($showRoute);

            $appointment->refresh();
            $this->assertSame(Appointment::STATUS_CANCELLATION_PENDING, $appointment->status);
            $this->assertSame($status, $appointment->cancellation_previous_status);
            $this->assertSame('Unable to attend.', $appointment->cancellation_reason);
            $this->assertSame($customer->id, $appointment->cancellation_requested_by);
            $this->assertNull($appointment->cancelled_by);
            $this->assertNull($appointment->cancelled_at);
            $this->assertSame(0, AppointmentAssignment::query()
                ->where('appointment_id', $appointment->id)
                ->count());

            $this->actingAs($customer)
                ->get($showRoute)
                ->assertOk()
                ->assertSee('Cancellation request pending')
                ->assertDontSee('Request Cancellation');
        }

        $this->assertSame(2, AppNotification::query()
            ->where('user_id', $activeAdmin->id)
            ->where('type', 'appointment.cancellation_requested')
            ->count());
        $this->assertSame(0, AppNotification::query()
            ->where('user_id', $inactiveAdmin->id)
            ->where('type', 'appointment.cancellation_requested')
            ->count());
        $this->assertSame(2, AppointmentHistory::query()
            ->where('new_status', Appointment::STATUS_CANCELLATION_PENDING)
            ->count());
    }

    public function test_assigned_agent_can_approve_or_reject_customer_cancellation_request(): void
    {
        $admin = $this->createUserWithRole('Admin');
        $admin->givePermissionTo(Permission::query()->firstOrCreate([
            'name' => 'manage appointments',
            'guard_name' => 'web',
        ]));
        $customer = $this->createUserWithRole('Customer');
        $agent = $this->createActiveAgent();

        foreach (['approved', 'rejected'] as $decision) {
            $appointment = $this->createAppointment($this->createInquiry($customer), [
                'status' => Appointment::STATUS_CONFIRMED,
                'scheduled_at' => now()->addDays(3),
            ]);
            $this->assignAgent($appointment, $agent, $admin);
            $customerShowRoute = route('role.customer-appointments.show', [
                'roleSlug' => 'customer',
                'appointment' => $appointment->id,
            ]);
            $this->asRole($customer, 'Customer');
            $this->actingAs($customer)
                ->patch(route('role.customer-appointments.cancel', [
                    'roleSlug' => 'customer',
                    'appointment' => $appointment->id,
                ]), ['reason' => 'Customer request reason.'])
                ->assertRedirect($customerShowRoute)
                ->assertSessionHasNoErrors()
                ->assertSessionHas('status', 'Your cancellation request has been sent for review.');
            $this->assertSame(
                Appointment::STATUS_CANCELLATION_PENDING,
                $appointment->fresh()->status
            );

            $adminShowRoute = route('role.appointments.show', [
                'roleSlug' => 'admin',
                'appointment' => $appointment->id,
            ]);
            $this->asRole($admin, 'Admin');
            $this->actingAs($admin)
                ->get($adminShowRoute)
                ->assertOk()
                ->assertSee('The assigned Agent must resolve this cancellation request.')
                ->assertDontSee('Approve Cancellation')
                ->assertDontSee('Reject Cancellation');
            $this->actingAs($admin)
                ->from($adminShowRoute)
                ->post(route('role.appointments.cancellation-response', [
                    'roleSlug' => 'admin',
                    'appointment' => $appointment->id,
                ]), [
                    'decision' => 'approved',
                    'reason' => 'Admin must not preempt the assigned Agent.',
                ])
                ->assertSessionHasErrors('status');
            $this->assertSame(
                Appointment::STATUS_CANCELLATION_PENDING,
                $appointment->fresh()->status
            );

            $agentShowRoute = route('role.agent-appointments.show', [
                'roleSlug' => 'agent',
                'appointment' => $appointment->id,
            ]);
            $this->asRole($agent, 'Agent');
            $this->actingAs($agent)
                ->get($agentShowRoute)
                ->assertOk()
                ->assertSee('Customer Cancellation Request')
                ->assertSee('Approve Cancellation')
                ->assertSee('Reject Cancellation');

            $this->asRole($agent, 'Agent');
            $this->actingAs($agent)
                ->post(route('role.agent-appointments.cancellation-response', [
                    'roleSlug' => 'agent',
                    'appointment' => $appointment->id,
                ]), [
                    'decision' => $decision,
                    'reason' => 'Agent decision reason.',
                ])
                ->assertRedirect($agentShowRoute);

            $appointment->refresh();
            $expectedStatus = $decision === 'approved'
                ? Appointment::STATUS_CANCELLED
                : Appointment::STATUS_CONFIRMED;
            $this->assertSame($expectedStatus, $appointment->status);

            if ($decision === 'approved') {
                $this->assertSame($agent->id, $appointment->cancelled_by);
                $this->assertNotNull($appointment->cancelled_at);
                $this->assertSame('Customer request reason.', $appointment->cancellation_reason);
                $this->assertSame($customer->id, $appointment->cancellation_requested_by);
            } else {
                $this->assertNull($appointment->cancelled_by);
                $this->assertNull($appointment->cancelled_at);
                $this->assertNull($appointment->cancellation_reason);
                $this->assertNull($appointment->cancellation_requested_by);
            }

            $this->assertDatabaseHas('appointment_history', [
                'appointment_id' => $appointment->id,
                'changed_by' => $agent->id,
                'previous_status' => Appointment::STATUS_CANCELLATION_PENDING,
                'new_status' => $expectedStatus,
            ]);
            $this->assertDatabaseHas('appointment_history', [
                'appointment_id' => $appointment->id,
                'remarks' => 'Customer cancellation request '.$decision
                    .'. Customer reason: Customer request reason. Decision reason: Agent decision reason.',
            ]);
            $this->assertDatabaseHas('notifications', [
                'user_id' => $customer->id,
                'type' => 'appointment.cancellation_'.$decision,
            ]);
        }
    }

    public function test_customer_cannot_cancel_another_customers_appointment(): void
    {
        $owner = $this->createUserWithRole('Customer');
        $otherCustomer = $this->createUserWithRole('Customer');
        $appointment = $this->createAppointment($this->createInquiry($owner));

        $this->actingAs($otherCustomer)
            ->patch(route('role.customer-appointments.cancel', [
                'roleSlug' => 'customer',
                'appointment' => $appointment->id,
            ]), ['reason' => 'Not my appointment.'])
            ->assertNotFound();

        $this->assertSame(Appointment::STATUS_LEGACY_PENDING, $appointment->fresh()->status);
        $this->assertDatabaseCount('appointment_history', 0);
        $this->assertDatabaseCount('notifications', 0);
    }

    public function test_customer_cannot_cancel_completed_rejected_or_cancelled_appointments(): void
    {
        $customer = $this->createUserWithRole('Customer');

        foreach ([
            Appointment::STATUS_REQUESTED,
            Appointment::STATUS_ASSIGNED,
            Appointment::STATUS_PENDING_CONFIRMATION,
            Appointment::STATUS_COMPLETED,
            Appointment::STATUS_IN_PROGRESS,
            Appointment::STATUS_CANCELLATION_PENDING,
            Appointment::STATUS_REJECTED,
            Appointment::STATUS_CANCELLED,
        ] as $status) {
            $appointment = $this->createAppointment(
                $this->createInquiry($customer),
                ['status' => $status]
            );
            $showRoute = route('role.customer-appointments.show', [
                'roleSlug' => 'customer',
                'appointment' => $appointment->id,
            ]);

            $this->actingAs($customer)
                ->get($showRoute)
                ->assertOk()
                ->assertDontSee('Request Cancellation')
                ->assertDontSee('Cancel Appointment')
                ->assertDontSee('Send Reschedule Request');

            $this->actingAs($customer)
                ->from($showRoute)
                ->patch(route('role.customer-appointments.cancel', [
                    'roleSlug' => 'customer',
                    'appointment' => $appointment->id,
                ]), ['reason' => 'No longer needed.'])
                ->assertSessionHasErrors('status');

            $this->assertSame($status, $appointment->fresh()->status);
        }

        $this->assertDatabaseCount('appointment_history', 0);
        $this->assertDatabaseCount('notifications', 0);
    }

    public function test_customer_cancellation_requires_a_non_whitespace_reason(): void
    {
        $customer = $this->createUserWithRole('Customer');
        $appointment = $this->createAppointment($this->createInquiry($customer), [
            'status' => Appointment::STATUS_CONFIRMED,
            'scheduled_at' => now()->addDays(3),
        ]);
        $showRoute = route('role.customer-appointments.show', [
            'roleSlug' => 'customer',
            'appointment' => $appointment->id,
        ]);

        $this->actingAs($customer)
            ->from($showRoute)
            ->patch(route('role.customer-appointments.cancel', [
                'roleSlug' => 'customer',
                'appointment' => $appointment->id,
            ]), ['reason' => '   '])
            ->assertSessionHasErrors('reason');

        $this->actingAs($customer)
            ->from($showRoute)
            ->patch(route('role.customer-appointments.cancel', [
                'roleSlug' => 'customer',
                'appointment' => $appointment->id,
            ]), ['reason' => str_repeat('x', 2001)])
            ->assertSessionHasErrors('reason');

        $this->assertSame(Appointment::STATUS_CONFIRMED, $appointment->fresh()->status);
        $this->assertDatabaseCount('appointment_history', 0);
        $this->assertDatabaseCount('notifications', 0);
    }

    public function test_pending_cancellation_blocks_duplicate_cancellation_and_reschedule_requests(): void
    {
        $customer = $this->createUserWithRole('Customer');
        $appointment = $this->createAppointment($this->createInquiry($customer), [
            'status' => Appointment::STATUS_CONFIRMED,
        ]);
        $showRoute = route('role.customer-appointments.show', [
            'roleSlug' => 'customer',
            'appointment' => $appointment->id,
        ]);
        $cancelRoute = route('role.customer-appointments.cancel', [
            'roleSlug' => 'customer',
            'appointment' => $appointment->id,
        ]);

        $this->actingAs($customer)
            ->patch($cancelRoute, ['reason' => 'I can no longer attend.'])
            ->assertRedirect($showRoute);

        $this->actingAs($customer)
            ->get($showRoute)
            ->assertOk()
            ->assertSee('Cancellation request pending')
            ->assertDontSee('Request Cancellation')
            ->assertDontSee('Send Reschedule Request');

        $this->actingAs($customer)
            ->from($showRoute)
            ->patch($cancelRoute, ['reason' => 'A duplicate request.'])
            ->assertSessionHasErrors('status');

        $this->actingAs($customer)
            ->from($showRoute)
            ->post(route('role.customer-appointments.reschedule-requests.store', [
                'roleSlug' => 'customer',
                'appointment' => $appointment->id,
            ]), [
                'requested_datetime' => now()->addDays(8)->setTime(12, 0)->format('Y-m-d\TH:i'),
                'reason' => 'A conflicting request.',
            ])
            ->assertSessionHasErrors('status');

        $this->assertSame(Appointment::STATUS_CANCELLATION_PENDING, $appointment->fresh()->status);
        $this->assertSame(1, AppointmentHistory::query()
            ->where('appointment_id', $appointment->id)
            ->where('new_status', Appointment::STATUS_CANCELLATION_PENDING)
            ->count());
        $this->assertDatabaseCount('appointment_proposals', 0);
    }

    public function test_agent_proposal_cannot_be_accepted_after_customer_cancellation(): void
    {
        $admin = $this->createUserWithRole('Admin');
        $customer = $this->createUserWithRole('Customer');
        $agent = $this->createActiveAgent();
        $appointment = $this->createAppointment($this->createInquiry($customer), [
            'status' => Appointment::STATUS_CONFIRMED,
            'scheduled_at' => now()->addDays(3),
        ]);
        $this->assignAgent($appointment, $agent, $admin);
        $proposal = AppointmentProposal::query()->create([
            'appointment_id' => $appointment->id,
            'proposed_by' => $agent->id,
            'proposed_datetime' => now()->addDays(5)->setTime(14, 30),
            'status' => AppointmentProposal::STATUS_PENDING,
        ]);
        $showRoute = route('role.customer-appointments.show', [
            'roleSlug' => 'customer',
            'appointment' => $appointment->id,
        ]);

        $this->asRole($customer, 'Customer');
        $this->actingAs($customer)
            ->patch(route('role.customer-appointments.cancel', [
                'roleSlug' => 'customer',
                'appointment' => $appointment->id,
            ]), ['reason' => 'I cannot make this appointment.'])
            ->assertRedirect($showRoute);

        $this->actingAs($customer)
            ->from($showRoute)
            ->post(route('role.customer-appointments.proposals.respond', [
                'roleSlug' => 'customer',
                'appointment' => $appointment->id,
                'proposal' => $proposal->id,
            ]), ['decision' => 'accepted'])
            ->assertSessionHasErrors('decision');

        $this->assertSame(Appointment::STATUS_CANCELLATION_PENDING, $appointment->fresh()->status);
        $this->assertSame(AppointmentProposal::STATUS_PENDING, $proposal->fresh()->status);
        $this->assertSame(1, AppointmentHistory::query()
            ->where('appointment_id', $appointment->id)
            ->count());
        $this->assertSame(0, AppNotification::query()
            ->where('type', 'appointment.proposal_accepted')
            ->count());
    }

    public function test_customer_appointment_history_displays_rejection_reason_but_not_internal_remarks(): void
    {
        $admin = $this->createUserWithRole('Admin');
        $customer = $this->createUserWithRole('Customer');
        $agent = $this->createActiveAgent('Rejecting Agent');
        $appointment = $this->createAppointment($this->createInquiry($customer), [
            'status' => Appointment::STATUS_ASSIGNED,
            'notes' => 'PRIVATE-INTERNAL-NOTE',
        ]);
        $this->assignAgent($appointment, $agent, $admin);

        $rejectionReason = 'Customer-visible rejection reason.';
        $this->asRole($agent, 'Agent');
        app(AppointmentService::class)->rejectAgentAppointmentRequest(
            $agent,
            (int) $appointment->getKey(),
            $rejectionReason
        );

        AppointmentHistory::create([
            'appointment_id' => $appointment->id,
            'changed_by' => $admin->id,
            'previous_status' => Appointment::STATUS_REJECTED,
            'new_status' => Appointment::STATUS_REJECTED,
            'remarks' => 'PRIVATE-INTERNAL-HISTORY-REMARK',
        ]);

        $this->asRole($customer, 'Customer');
        $this->get(route('role.customer-appointments.show', [
                'roleSlug' => 'customer',
                'appointment' => $appointment->id,
            ]))
            ->assertOk()
            ->assertSee($rejectionReason)
            ->assertDontSee('PRIVATE-INTERNAL-NOTE')
            ->assertDontSee('PRIVATE-INTERNAL-HISTORY-REMARK');

        $admin->givePermissionTo(Permission::query()->firstOrCreate([
            'name' => 'manage appointments',
            'guard_name' => 'web',
        ]));
        $this->asRole($admin, 'Admin');
        $this->get(route('role.appointments.show', [
                'roleSlug' => 'admin',
                'appointment' => $appointment->id,
            ]))
            ->assertOk()
            ->assertSee($rejectionReason)
            ->assertSee('PRIVATE-INTERNAL-NOTE')
            ->assertSee('PRIVATE-INTERNAL-HISTORY-REMARK');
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

    private function createStandaloneAppointment(
        User $customer,
        Property $property,
        string $status
    ): Appointment {
        return Appointment::query()->create([
            'inquiry_id' => null,
            'customer_id' => $customer->id,
            'property_id' => $property->id,
            'appointment_type' => 'property_viewing',
            'scheduled_at' => now()->addDays(2)->setTime(10, 0),
            'duration_minutes' => 60,
            'status' => $status,
            'created_by' => $customer->id,
        ]);
    }

    private function submitStandaloneViewingRequest(
        User $customer,
        Property $property
    ): TestResponse {
        return $this->actingAs($customer)
            ->post(route('role.customer-appointments.store', ['roleSlug' => 'customer']), [
                'property_id' => $property->id,
                'preferred_date' => now()->addDays(3)->format('Y-m-d'),
                'preferred_time' => '10:00',
                'location' => 'At agency office',
                'recaptcha_token' => 'valid-captcha-token-'.Str::random(20),
            ]);
    }

    private function asRole(User $user, string $roleName): void
    {
        $role = $user->roles()->where('name', $roleName)->where('guard_name', 'web')->firstOrFail();
        $this->actingAs($user)->withSession(['active_role_id' => $role->id]);
        request()->attributes->remove('activeRole');
        request()->attributes->remove('availableRoles');
    }

    private function customerAppointmentRequestPayload(array $overrides = []): array
    {
        return array_replace([
            'scheduled_at' => now()->addDays(3)->setTime(10, 0)->format('Y-m-d\TH:i'),
            'customer_message' => 'Please contact me about the viewing.',
            'recaptcha_token' => 'valid-captcha-token-'.Str::random(20),
        ], $overrides);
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

    private function assignPropertyAgent(Inquiry $inquiry, User $agent, User $admin): PropertyAssignment
    {
        return PropertyAssignment::query()->create([
            'property_id' => $inquiry->propertyListing->property_id,
            'agent_id' => $agent->id,
            'assigned_by' => $admin->id,
            'assigned_at' => now(),
            'unassigned_at' => null,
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
