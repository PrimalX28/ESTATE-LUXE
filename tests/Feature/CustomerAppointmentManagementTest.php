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
            'previous_status' => Appointment::STATUS_PENDING,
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

        $this->assertSame(Appointment::STATUS_PENDING, $appointment->fresh()->status);
        $this->assertSame($originalSchedule->timestamp, $appointment->fresh()->scheduled_at->timestamp);
        $this->assertSame(AppointmentProposal::STATUS_DECLINED, $proposal->fresh()->status);
        $this->assertDatabaseHas('appointment_history', [
            'appointment_id' => $appointment->id,
            'changed_by' => $customer->id,
            'previous_status' => Appointment::STATUS_PENDING,
            'new_status' => Appointment::STATUS_PENDING,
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
        $appointment = $this->createAppointment($this->createInquiry($customer));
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

        $this->assertSame(Appointment::STATUS_PENDING, $appointment->fresh()->status);
        $this->assertSame(AppointmentProposal::STATUS_DECLINED, $proposal->fresh()->status);
        $this->assertDatabaseCount('appointment_history', 0);
    }

    public function test_customer_appointment_history_displays_rejection_reason_but_not_internal_remarks(): void
    {
        $admin = $this->createUserWithRole('Admin');
        $customer = $this->createUserWithRole('Customer');
        $appointment = $this->createAppointment($this->createInquiry($customer), [
            'status' => Appointment::STATUS_REJECTED,
            'notes' => 'PRIVATE-INTERNAL-NOTE',
        ]);
        AppointmentHistory::create([
            'appointment_id' => $appointment->id,
            'changed_by' => $admin->id,
            'previous_status' => Appointment::STATUS_PENDING,
            'new_status' => Appointment::STATUS_REJECTED,
            'remarks' => 'Customer-visible rejection reason.',
        ]);
        AppointmentHistory::create([
            'appointment_id' => $appointment->id,
            'changed_by' => $admin->id,
            'previous_status' => Appointment::STATUS_REJECTED,
            'new_status' => Appointment::STATUS_REJECTED,
            'remarks' => 'PRIVATE-INTERNAL-HISTORY-REMARK',
        ]);

        $this->actingAs($customer)
            ->get(route('role.customer-appointments.show', [
                'roleSlug' => 'customer',
                'appointment' => $appointment->id,
            ]))
            ->assertOk()
            ->assertSee('Customer-visible rejection reason.')
            ->assertDontSee('PRIVATE-INTERNAL-NOTE')
            ->assertDontSee('PRIVATE-INTERNAL-HISTORY-REMARK');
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

    private function customerAppointmentRequestPayload(array $overrides = []): array
    {
        return array_replace([
            'scheduled_at' => now()->addDays(3)->setTime(10, 0)->format('Y-m-d\TH:i'),
            'customer_message' => 'Please contact me about the viewing.',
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
