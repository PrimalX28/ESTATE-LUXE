<?php

namespace Tests\Feature;

use App\Models\Address;
use App\Models\Appointment;
use App\Models\AppointmentAssignment;
use App\Models\AppointmentHistory;
use App\Models\AppointmentProposal;
use App\Models\Country;
use App\Models\District;
use App\Models\Inquiry;
use App\Models\InquiryMessage;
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
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class AppointmentManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_search_filter_and_paginate_appointments_with_customer_and_property_details(): void
    {
        $admin = $this->createUserWithRole('Admin');
        $customer = $this->createUserWithRole('Customer', ['name' => 'Avery Customer']);
        $inquiry = $this->createInquiry($customer);
        $property = $inquiry->propertyListing->property;
        $property->update(['title' => 'Cedar Point Residence']);

        $appointments = collect();
        foreach (range(1, 11) as $index) {
            $appointments->push(Appointment::create([
                'inquiry_id' => $inquiry->id,
                'appointment_type' => 'viewing',
                'status' => 'pending',
                'created_by' => $admin->id,
            ]));
        }

        $response = $this->actingAs($admin)
            ->get(route('role.appointments.index', [
                'roleSlug' => 'admin',
                'search' => 'Cedar Point',
                'status' => 'pending',
            ]))
            ->assertOk()
            ->assertViewIs('admin.appointments.index')
            ->assertSee(
                'href="'.route('role.appointments.index', ['roleSlug' => 'admin']).'"',
                false
            )
            ->assertSee(
                'href="'.route('role.appointments.show', [
                    'roleSlug' => 'admin',
                    'appointment' => $appointments->last()->id,
                ]).'"',
                false
            )
            ->assertSee('aria-current="page"', false)
            ->assertSee('Avery Customer')
            ->assertSee('Cedar Point Residence')
            ->assertSee('viewing')
            ->assertSee('pending')
            ->assertSeeText('of 11 appointments');

        $this->assertSame(11, $response->viewData('appointments')->total());
        $this->assertSame(11, $response->viewData('statistics')['total']);
        $this->assertSame(11, $response->viewData('statistics')['by_status']->get('pending'));
        $this->assertSame('Avery Customer', $response->viewData('appointments')->first()->inquiry->customer->name);
        $this->assertSame('Cedar Point Residence', $response->viewData('appointments')->first()->inquiry->propertyListing->property->title);

        $pageTwo = $this->actingAs($admin)
            ->get(route('role.appointments.index', [
                'roleSlug' => 'admin',
                'search' => 'Cedar Point',
                'status' => 'pending',
                'page' => 2,
            ]))
            ->assertOk()
            ->assertSee('#'.$appointments->first()->id);

        $this->assertSame(2, $pageTwo->viewData('appointments')->currentPage());
        $this->assertSame(11, $pageTwo->viewData('appointments')->firstItem());
        $this->assertSame(11, $pageTwo->viewData('appointments')->lastItem());
        parse_str((string) parse_url($pageTwo->viewData('appointments')->url(1), PHP_URL_QUERY), $paginationQuery);
        $this->assertSame('Cedar Point', $paginationQuery['search']);
        $this->assertSame('pending', $paginationQuery['status']);
    }

    public function test_agent_type_and_date_filters_use_persisted_assignment_and_schedule_data(): void
    {
        $admin = $this->createUserWithRole('Admin');
        $customer = $this->createUserWithRole('Customer');
        $agent = $this->createUserWithRole('Agent', ['name' => 'Morgan Agent']);
        $otherAgent = $this->createUserWithRole('Agent', ['name' => 'Taylor Agent']);
        $inquiry = $this->createInquiry($customer);

        $matchingAppointment = Appointment::create([
            'inquiry_id' => $inquiry->id,
            'appointment_type' => 'virtual_tour',
            'scheduled_at' => '2026-12-10 14:30:00',
            'duration_minutes' => 45,
            'status' => 'pending',
            'created_by' => $admin->id,
        ]);
        AppointmentAssignment::create([
            'appointment_id' => $matchingAppointment->id,
            'agent_id' => $agent->id,
            'assigned_by' => $admin->id,
            'assigned_at' => now(),
        ]);

        $otherAppointment = Appointment::create([
            'inquiry_id' => $inquiry->id,
            'appointment_type' => 'viewing',
            'scheduled_at' => '2026-12-10 14:30:00',
            'status' => 'confirmed',
            'created_by' => $admin->id,
        ]);
        AppointmentAssignment::create([
            'appointment_id' => $otherAppointment->id,
            'agent_id' => $otherAgent->id,
            'assigned_by' => $admin->id,
            'assigned_at' => now(),
        ]);

        $response = $this->actingAs($admin)
            ->get(route('role.appointments.index', [
                'roleSlug' => 'admin',
                'agent_id' => $agent->id,
                'type' => 'virtual_tour',
                'date' => '2026-12-10',
            ]))
            ->assertOk()
            ->assertSee('Morgan Agent');

        $this->assertSame([$matchingAppointment->id], $response->viewData('appointments')->pluck('id')->all());
        $this->assertSame(2, $response->viewData('statistics')['total']);
        $this->assertSame(1, $response->viewData('statistics')['by_status']->get('pending'));
        $this->assertSame(1, $response->viewData('statistics')['by_status']->get('confirmed'));
    }

    public function test_admin_appointment_form_lists_eligible_inquiries_without_agent_selection(): void
    {
        $admin = $this->createUserWithRole('Admin');
        $customer = $this->createUserWithRole('Customer');

        $newInquiry = $this->createInquiry($customer);
        $assignedInquiry = $this->createInquiry($customer);
        $assignedInquiry->update(['status' => 'assigned']);
        $contactedCustomer = $this->createUserWithRole('Customer', ['name' => 'Contacted Inquiry Customer']);
        $contactedInquiry = $this->createInquiry($contactedCustomer);
        $contactedInquiry->update(['status' => 'contacted']);
        $this->createInquiry($customer)->update(['status' => 'closed']);

        $response = $this->actingAs($admin)
            ->get(route('role.appointments.create', ['roleSlug' => 'admin']))
            ->assertOk();

        $eligibleInquiries = $response->viewData('eligibleInquiries');
        $this->assertEqualsCanonicalizing(
            [$newInquiry->id, $assignedInquiry->id, $contactedInquiry->id],
            $eligibleInquiries->pluck('id')->all()
        );

        $contactedFormInquiry = $eligibleInquiries->firstWhere('id', $contactedInquiry->id);
        $this->assertTrue($contactedFormInquiry->relationLoaded('customer'));
        $this->assertTrue($contactedFormInquiry->relationLoaded('propertyListing'));
        $this->assertSame($contactedCustomer->id, $contactedFormInquiry->customer->id);
        $this->assertNotNull($contactedFormInquiry->propertyListing->property);

        $html = $response->getContent();
        $contactedProperty = Property::query()
            ->with('address')
            ->findOrFail($contactedFormInquiry->propertyListing->property->id);

        $this->assertStringContainsString($contactedCustomer->name, $html);
        $this->assertStringContainsString($contactedProperty->title, $html);
        $this->assertStringContainsString($contactedProperty->address->address_line, $html);
        $this->assertStringContainsString(':value="selectedInquiry ? selectedInquiry.customerName : \'\'"', $html);
        $this->assertStringContainsString(':value="selectedInquiry ? selectedInquiry.propertyTitle : \'\'"', $html);
        $this->assertStringContainsString(
            "The Agent is assigned automatically from the Property's current active assignment.",
            $html
        );
        $this->assertStringNotContainsString('name="agent_id"', $html);
        $this->assertStringNotContainsString('appointment_type', $html);
        $this->assertStringNotContainsString('Appointment type', $html);
        $this->assertStringContainsString('this.location = inquiry ? inquiry.propertyAddress', $html);
        $this->assertStringNotContainsString('appointmentType', $html);
    }

    public function test_admin_can_open_the_separate_appointment_creation_page(): void
    {
        $admin = $this->createUserWithRole('Admin');
        $customer = $this->createUserWithRole('Customer');
        $inquiry = $this->createInquiry($customer);

        $this->actingAs($admin)
            ->get(route('role.appointments.index', ['roleSlug' => 'admin']))
            ->assertOk()
            ->assertSee(
                'href="'.route('role.appointments.create', ['roleSlug' => 'admin']).'"',
                false
            )
            ->assertDontSee('id="appointment-inquiry"', false);

        $response = $this->actingAs($admin)
            ->get(route('role.appointments.create', ['roleSlug' => 'admin']))
            ->assertOk()
            ->assertViewIs('admin.appointments.create')
            ->assertSee('Back to Appointments')
            ->assertSee($inquiry->subject)
            ->assertSee('Automatically populated from inquiry')
            ->assertSee('Appointment Avenue')
            ->assertSee('Maximum 2,000 characters')
            ->assertDontSee('name="agent_id"', false)
            ->assertSee('name="_token"', false)
            ->assertSee(
                'action="'.route('role.appointments.store', ['roleSlug' => 'admin']).'"',
                false
            );

        $this->assertSame([$inquiry->id], $response->viewData('eligibleInquiries')->pluck('id')->all());
    }

    public function test_admin_can_create_an_appointment_using_the_property_active_agent(): void
    {
        $admin = $this->createUserWithRole('Admin');
        $customer = $this->createUserWithRole('Customer');
        $agent = $this->createUserWithRole('Agent', ['name' => 'Assigned Agent']);
        $agent->forceFill(['is_active' => true])->save();
        $inquiry = $this->createInquiry($customer);
        $this->assignPropertyAgent($inquiry, $agent, $admin);
        $inquiry->assignments()->create([
            'agent_id' => $this->createActiveAgent()->id,
            'assigned_by' => $admin->id,
            'assigned_at' => now(),
        ]);
        $scheduledAt = now()->addDay()->setTime(14, 30)->format('Y-m-d\TH:i');

        $this->actingAs($admin)
            ->post(
                route('role.appointments.store', ['roleSlug' => 'admin']),
                $this->appointmentPayload($inquiry, ['scheduled_at' => $scheduledAt])
            )
            ->assertRedirect(route('role.appointments.index', ['roleSlug' => 'admin']))
            ->assertSessionHas('status', 'Appointment created successfully.');

        $appointment = Appointment::query()->firstOrFail();
        $this->assertSame($inquiry->id, $appointment->inquiry_id);
        $this->assertSame('property_viewing', $appointment->appointment_type);
        $this->assertSame('pending', $appointment->status);
        $this->assertSame(60, $appointment->duration_minutes);
        $this->assertSame('Main entrance', $appointment->location);
        $this->assertSame('Customer instructions.', $appointment->notes);
        $this->assertSame($admin->id, $appointment->created_by);
        $this->assertDatabaseHas('appointment_assignments', [
            'appointment_id' => $appointment->id,
            'agent_id' => $agent->id,
            'assigned_by' => $admin->id,
            'unassigned_at' => null,
        ]);

        $history = AppointmentHistory::query()->firstOrFail();
        $this->assertSame($appointment->id, $history->appointment_id);
        $this->assertSame($admin->id, $history->changed_by);
        $this->assertNull($history->previous_status);
        $this->assertSame('pending', $history->new_status);
        $this->assertNull($history->previous_scheduled_at);
        $this->assertSame($appointment->scheduled_at->timestamp, $history->new_scheduled_at->timestamp);
    }

    public function test_admin_cannot_create_a_second_active_appointment_for_an_inquiry(): void
    {
        $admin = $this->createUserWithRole('Admin');
        $customer = $this->createUserWithRole('Customer');
        $inquiry = $this->createInquiry($customer);
        Appointment::create([
            'inquiry_id' => $inquiry->id,
            'appointment_type' => 'property_viewing',
            'scheduled_at' => now()->addDays(2),
            'duration_minutes' => 60,
            'status' => 'pending',
            'created_by' => $admin->id,
        ]);

        $this->actingAs($admin)
            ->from(route('role.appointments.create', ['roleSlug' => 'admin']))
            ->post(
                route('role.appointments.store', ['roleSlug' => 'admin']),
                $this->appointmentPayload($inquiry)
            )
            ->assertSessionHasErrors('inquiry_id');

        $this->assertDatabaseCount('appointments', 1);
    }

    public function test_appointment_creation_rejects_an_ineligible_inquiry(): void
    {
        $admin = $this->createUserWithRole('Admin');
        $customer = $this->createUserWithRole('Customer');
        $inquiry = $this->createInquiry($customer);
        $inquiry->update(['status' => 'closed']);

        $this->from(route('role.appointments.create', ['roleSlug' => 'admin']))
            ->actingAs($admin)
            ->post(
                route('role.appointments.store', ['roleSlug' => 'admin']),
                $this->appointmentPayload($inquiry)
            )
            ->assertSessionHasErrors('inquiry_id');

        $this->assertDatabaseCount('appointments', 0);
    }

    public function test_admin_cannot_override_the_property_agent_when_creating_an_appointment(): void
    {
        $admin = $this->createUserWithRole('Admin');
        $customer = $this->createUserWithRole('Customer');
        $propertyAgent = $this->createActiveAgent();
        $forgedAgent = $this->createActiveAgent();
        $inquiry = $this->createInquiry($customer);
        $this->assignPropertyAgent($inquiry, $propertyAgent, $admin);

        $this->from(route('role.appointments.create', ['roleSlug' => 'admin']))
            ->actingAs($admin)
            ->post(
                route('role.appointments.store', ['roleSlug' => 'admin']),
                $this->appointmentPayload($inquiry, ['agent_id' => $forgedAgent->id])
            )
            ->assertSessionHasErrors('agent_id');

        $this->assertDatabaseCount('appointments', 0);
        $this->assertDatabaseCount('appointment_assignments', 0);
    }

    public function test_admin_can_create_an_unassigned_appointment_when_no_eligible_property_agent_exists(): void
    {
        $admin = $this->createUserWithRole('Admin');
        $secondAdmin = $this->createUserWithRole('Admin');
        $inactiveAdmin = $this->createUserWithRole('Admin');
        $inactiveAdmin->forceFill(['is_active' => false])->save();
        $inactiveAgent = $this->createUserWithRole('Agent');
        $inactiveAgent->forceFill(['is_active' => false])->save();
        $customer = $this->createUserWithRole('Customer');
        $inquiry = $this->createInquiry($customer);
        $this->assignPropertyAgent($inquiry, $inactiveAgent, $admin);

        $this->from(route('role.appointments.create', ['roleSlug' => 'admin']))
            ->actingAs($admin)
            ->post(
                route('role.appointments.store', ['roleSlug' => 'admin']),
                $this->appointmentPayload($inquiry)
            )
            ->assertRedirect(route('role.appointments.index', ['roleSlug' => 'admin']))
            ->assertSessionHas('status', 'Appointment created successfully.');

        $appointment = Appointment::query()->sole();
        $this->assertNull($appointment->activeAssignment);
        $this->assertDatabaseCount('appointment_assignments', 0);
        $this->assertDatabaseHas('notifications', [
            'type' => 'appointment.created',
            'user_id' => $customer->id,
        ]);
        foreach ([$admin, $secondAdmin] as $activeAdmin) {
            $this->assertDatabaseHas('notifications', [
                'type' => 'appointment.requested',
                'user_id' => $activeAdmin->id,
            ]);
        }
        $this->assertDatabaseMissing('notifications', [
            'type' => 'appointment.requested',
            'user_id' => $inactiveAdmin->id,
        ]);
    }

    public function test_admin_can_assign_a_property_viewing_request_from_appointment_details(): void
    {
        $admin = $this->createUserWithRole('Admin');
        $customer = $this->createUserWithRole('Customer');
        $agent = $this->createActiveAgent();
        $inquiry = $this->createInquiry($customer);
        $property = $inquiry->propertyListing->property;
        $appointment = Appointment::query()->create([
            'customer_id' => $customer->id,
            'property_id' => $property->id,
            'appointment_type' => 'property_viewing',
            'scheduled_at' => now()->next(Carbon::MONDAY)->setTime(10, 0),
            'duration_minutes' => 60,
            'status' => Appointment::STATUS_REQUESTED,
            'location' => 'At property location',
            'created_by' => $customer->id,
        ]);
        $detailsUrl = route('role.appointments.show', [
            'roleSlug' => 'admin',
            'appointment' => $appointment->id,
        ]);

        $this->actingAs($admin)
            ->get($detailsUrl)
            ->assertOk()
            ->assertSee('Assign one below to route this viewing request.')
            ->assertSee('Assign Agent')
            ->assertSee(
                'action="'.route('role.appointments.property-agent.assign', [
                    'roleSlug' => 'admin',
                    'appointment' => $appointment->id,
                ]).'"',
                false
            );

        $this->actingAs($admin)
            ->post(route('role.appointments.property-agent.assign', [
                'roleSlug' => 'admin',
                'appointment' => $appointment->id,
            ]), [
                'agent_id' => $agent->id,
            ])
            ->assertRedirect($detailsUrl)
            ->assertSessionHas('status', 'Agent assigned to the property and its viewing requests.');

        $appointment->refresh();
        $this->assertSame(Appointment::STATUS_ASSIGNED, $appointment->status);
        $this->assertSame($agent->id, $appointment->assignedAgentId());
        $this->assertDatabaseHas('property_assignments', [
            'property_id' => $property->id,
            'agent_id' => $agent->id,
            'unassigned_at' => null,
        ]);
    }

    public function test_appointment_creation_rejects_a_past_scheduled_datetime(): void
    {
        $admin = $this->createUserWithRole('Admin');
        $customer = $this->createUserWithRole('Customer');
        $inquiry = $this->createInquiry($customer);

        $this->from(route('role.appointments.create', ['roleSlug' => 'admin']))
            ->actingAs($admin)
            ->post(
                route('role.appointments.store', ['roleSlug' => 'admin']),
                $this->appointmentPayload($inquiry, [
                    'scheduled_at' => now()->subDay()->format('Y-m-d\TH:i'),
                ])
            )
            ->assertSessionHasErrors('scheduled_at');

        $this->assertDatabaseCount('appointments', 0);
    }

    public function test_appointment_creation_rejects_an_overlapping_appointment_for_the_agent(): void
    {
        $admin = $this->createUserWithRole('Admin');
        $customer = $this->createUserWithRole('Customer');
        $agent = $this->createActiveAgent();
        $existingInquiry = $this->createInquiry($customer);
        $newInquiry = $this->createInquiry($customer);
        $this->assignPropertyAgent($newInquiry, $agent, $admin);
        $existingStart = now()->addDays(2)->setTime(14, 0);
        $existingAppointment = Appointment::query()->create([
            'inquiry_id' => $existingInquiry->id,
            'appointment_type' => 'consultation',
            'scheduled_at' => $existingStart,
            'duration_minutes' => 60,
            'status' => 'pending',
            'created_by' => $admin->id,
        ]);
        AppointmentAssignment::query()->create([
            'appointment_id' => $existingAppointment->id,
            'agent_id' => $agent->id,
            'assigned_by' => $admin->id,
            'assigned_at' => now(),
        ]);

        $this->from(route('role.appointments.create', ['roleSlug' => 'admin']))
            ->actingAs($admin)
            ->post(
                route('role.appointments.store', ['roleSlug' => 'admin']),
                $this->appointmentPayload($newInquiry, [
                    'scheduled_at' => $existingStart->copy()->addMinutes(30)->format('Y-m-d\TH:i'),
                ])
            )
            ->assertSessionHasErrors('scheduled_at');

        $this->assertDatabaseCount('appointments', 1);
    }

    public function test_appointment_creation_rolls_back_if_history_creation_fails(): void
    {
        $admin = $this->createUserWithRole('Admin');
        $customer = $this->createUserWithRole('Customer');
        $agent = $this->createActiveAgent();
        $inquiry = $this->createInquiry($customer);
        $this->assignPropertyAgent($inquiry, $agent, $admin);

        Event::listen('eloquent.creating: '.AppointmentHistory::class, static function (): void {
            throw new \RuntimeException('Simulated history write failure.');
        });

        $this->withoutExceptionHandling();
        try {
            $this->actingAs($admin)->post(
                route('role.appointments.store', ['roleSlug' => 'admin']),
                $this->appointmentPayload($inquiry)
            );
            $this->fail('The failed history write should bubble up.');
        } catch (\RuntimeException $exception) {
            $this->assertSame('Simulated history write failure.', $exception->getMessage());
        }

        $this->assertDatabaseCount('appointments', 0);
        $this->assertDatabaseCount('appointment_assignments', 0);
        $this->assertDatabaseCount('appointment_history', 0);
    }

    public function test_view_action_loads_selected_appointment_and_persisted_status_history_into_drawer(): void
    {
        $admin = $this->createUserWithRole('Admin');
        $customer = $this->createUserWithRole('Customer', ['name' => 'Riley Customer']);
        $agent = $this->createUserWithRole('Agent', ['name' => 'Casey Agent']);
        $inquiry = $this->createInquiry($customer);
        $appointment = Appointment::create([
            'inquiry_id' => $inquiry->id,
            'appointment_type' => 'viewing',
            'scheduled_at' => '2026-12-12 10:15:00',
            'duration_minutes' => 60,
            'status' => 'confirmed',
            'location' => 'Main entrance',
            'notes' => 'Please call on arrival.',
            'created_by' => $admin->id,
        ]);
        AppointmentAssignment::create([
            'appointment_id' => $appointment->id,
            'agent_id' => $agent->id,
            'assigned_by' => $admin->id,
            'assigned_at' => now(),
        ]);
        DB::table('appointment_history')->insert([
            'appointment_id' => $appointment->id,
            'changed_by' => $admin->id,
            'previous_status' => 'pending',
            'new_status' => 'confirmed',
            'remarks' => 'Confirmed with the customer.',
            'created_at' => now(),
        ]);

        $response = $this->actingAs($admin)
            ->get(route('role.appointments.index', [
                'roleSlug' => 'admin',
                'appointment' => $appointment->id,
            ]))
            ->assertOk()
            ->assertSee('Riley Customer')
            ->assertSee('Casey Agent')
            ->assertSee('Main entrance')
            ->assertSee('Please call on arrival.')
            ->assertSee('Confirmed with the customer.')
            ->assertSee($admin->name);

        $this->assertSame($appointment->id, $response->viewData('selectedAppointment')->id);
        $this->assertSame('Riley Customer', $response->viewData('selectedAppointment')->inquiry->customer->name);
        $this->assertSame('Casey Agent', $response->viewData('selectedAppointment')->activeAssignment->agent->name);
    }

    public function test_admin_can_view_appointment_details_and_history(): void
    {
        $admin = $this->createUserWithRole('Admin', ['name' => 'Jordan Admin']);
        $customer = $this->createUserWithRole('Customer', ['name' => 'Riley Customer']);
        $customer->forceFill(['phone' => '555-0134'])->save();
        $agent = $this->createUserWithRole('Agent', ['name' => 'Casey Agent']);
        $inquiry = $this->createInquiry($customer);
        $inquiry->propertyListing->property->update(['title' => 'Cedar Point Residence']);

        InquiryMessage::create([
            'inquiry_id' => $inquiry->id,
            'sender_id' => $customer->id,
            'message' => 'I would like to view the residence this weekend.',
        ]);

        $appointment = Appointment::create([
            'inquiry_id' => $inquiry->id,
            'appointment_type' => 'property_viewing',
            'scheduled_at' => '2026-12-12 10:15:00',
            'duration_minutes' => 60,
            'status' => 'confirmed',
            'location' => 'Main entrance',
            'notes' => 'Please call on arrival.',
            'created_by' => $admin->id,
        ]);
        AppointmentAssignment::create([
            'appointment_id' => $appointment->id,
            'agent_id' => $agent->id,
            'assigned_by' => $admin->id,
            'assigned_at' => '2026-12-09 08:00:00',
        ]);
        AppointmentHistory::create([
            'appointment_id' => $appointment->id,
            'changed_by' => $admin->id,
            'previous_status' => 'pending',
            'new_status' => 'confirmed',
            'previous_scheduled_at' => '2026-12-11 09:00:00',
            'new_scheduled_at' => '2026-12-12 10:15:00',
            'remarks' => 'Confirmed with the customer.',
            'created_at' => '2026-12-09 08:15:00',
        ]);

        $this->actingAs($admin)
            ->get(route('role.appointments.show', [
                'roleSlug' => 'admin',
                'appointment' => $appointment->id,
            ]))
            ->assertOk()
            ->assertViewIs('admin.appointments.show')
            ->assertSee('#'.$appointment->id)
            ->assertDontSee('Property Viewing')
            ->assertSee('Confirmed')
            ->assertSee('Dec 12, 2026')
            ->assertSee('10:15 AM')
            ->assertSee('60 minutes')
            ->assertSee('Main entrance')
            ->assertSee('Please call on arrival.')
            ->assertSee('Riley Customer')
            ->assertSee($customer->email)
            ->assertSee('555-0134')
            ->assertSee('Cedar Point Residence')
            ->assertSee($inquiry->subject)
            ->assertSee('I would like to view the residence this weekend.')
            ->assertSee('Casey Agent')
            ->assertSee('Jordan Admin')
            ->assertSee('Pending')
            ->assertSee('Confirmed with the customer.')
            ->assertSee('Dec 11, 2026')
            ->assertSee('By Jordan Admin');
    }

    public function test_appointment_details_return_not_found_for_missing_appointment(): void
    {
        $admin = $this->createUserWithRole('Admin');

        $this->actingAs($admin)
            ->get(route('role.appointments.show', [
                'roleSlug' => 'admin',
                'appointment' => 999999,
            ]))
            ->assertNotFound();
    }

    public function test_non_admin_cannot_view_appointment_details(): void
    {
        $agent = $this->createUserWithRole('Agent');
        $customer = $this->createUserWithRole('Customer');
        $inquiry = $this->createInquiry($customer);
        $appointment = Appointment::create([
            'inquiry_id' => $inquiry->id,
            'appointment_type' => 'viewing',
            'status' => 'pending',
            'created_by' => $agent->id,
        ]);

        $this->actingAs($agent)
            ->get(route('role.appointments.show', [
                'roleSlug' => 'agent',
                'appointment' => $appointment->id,
            ]))
            ->assertForbidden();
    }

    public function test_appointment_management_is_admin_only_and_customer_route_remains_unchanged(): void
    {
        $agent = $this->createUserWithRole('Agent');
        $customer = $this->createUserWithRole('Customer');
        $inquiry = $this->createInquiry($customer);
        Appointment::create([
            'inquiry_id' => $inquiry->id,
            'appointment_type' => 'viewing',
            'status' => 'pending',
            'created_by' => $customer->id,
        ]);

        $this->assertFalse(Gate::forUser($agent)->allows('viewAny', Appointment::class));

        $this->asRole($agent, $agent->roles()->where('name', 'Agent')->firstOrFail());
        $this->get(route('role.appointments.index', ['roleSlug' => 'agent']))
            ->assertForbidden();

        $this->asRole($agent, $agent->roles()->where('name', 'Agent')->firstOrFail());
        $this->post(route('role.appointments.store', ['roleSlug' => 'agent']), [])
            ->assertForbidden();

        $this->asRole($customer, $customer->roles()->where('name', 'Customer')->firstOrFail());
        $this->get(route('role.appointments.index', ['roleSlug' => 'customer']))
            ->assertOk()
            ->assertViewIs('customer.appointments.index');
    }

    public function test_admin_appointment_authorization_requires_the_active_admin_role(): void
    {
        $adminRole = Role::query()->firstOrCreate([
            'name' => 'Admin',
            'guard_name' => 'web',
        ]);
        $agentRole = Role::query()->firstOrCreate([
            'name' => 'Agent',
            'guard_name' => 'web',
        ]);
        $customerRole = Role::query()->firstOrCreate([
            'name' => 'Customer',
            'guard_name' => 'web',
        ]);
        $user = User::factory()->create();
        $user->assignRole($adminRole, $agentRole, $customerRole);
        $manageAppointments = Permission::query()->firstOrCreate([
            'name' => 'manage appointments',
            'guard_name' => 'web',
        ]);
        $inquiry = $this->createInquiry($user);
        $appointment = Appointment::create([
            'inquiry_id' => $inquiry->id,
            'appointment_type' => 'viewing',
            'status' => 'pending',
            'created_by' => $user->id,
        ]);

        $this->asRole($user, $agentRole);
        $this->assertFalse(Gate::forUser($user)->allows('viewAny', Appointment::class));
        $this->assertFalse(Gate::forUser($user)->allows('viewAnyAsCustomer', Appointment::class));
        $this->assertFalse(Gate::forUser($user)->allows('viewAsCustomer', $appointment));

        $this->post(route('role.appointments.store', ['roleSlug' => 'agent']), [])
            ->assertForbidden();

        try {
            app(AppointmentService::class)->createAppointment([], $user);
            $this->fail('An Admin role must not authorize appointment creation outside Admin context.');
        } catch (\Symfony\Component\HttpKernel\Exception\HttpExceptionInterface $exception) {
            $this->assertSame(403, $exception->getStatusCode());
        }

        $this->asRole($user, $customerRole);
        $this->get(route('role.appointments.index', ['roleSlug' => 'customer']))
            ->assertOk();
        $this->assertFalse(Gate::forUser($user)->allows('viewAny', Appointment::class));
        $this->assertTrue(Gate::forUser($user)->allows('viewAnyAsCustomer', Appointment::class));
        $this->assertTrue(Gate::forUser($user)->allows('viewAsCustomer', $appointment));

        $this->asRole($user, $adminRole);
        $this->get(route('role.appointments.index', ['roleSlug' => 'admin']))
            ->assertForbidden();
        $this->assertFalse(Gate::forUser($user)->allows('viewAny', Appointment::class));

        $user->givePermissionTo($manageAppointments);
        $this->asRole($user, $agentRole);
        $this->assertFalse(Gate::forUser($user)->allows('viewAny', Appointment::class));
        $this->asRole($user, $customerRole);
        $this->assertFalse(Gate::forUser($user)->allows('viewAny', Appointment::class));
        $this->asRole($user, $adminRole);
        $this->get(route('role.appointments.index', ['roleSlug' => 'admin']))
            ->assertOk();
        $this->assertTrue(Gate::forUser($user)->allows('viewAny', Appointment::class));
    }

    public function test_admin_can_open_the_edit_page_with_existing_appointment_values_prefilled(): void
    {
        $admin = $this->createUserWithRole('Admin', ['name' => 'Jordan Admin']);
        $customer = $this->createUserWithRole('Customer', ['name' => 'Riley Customer']);
        $customer->forceFill(['phone' => '555-0134'])->save();
        $agent = $this->createUserWithRole('Agent', ['name' => 'Casey Agent']);
        $agent->forceFill(['is_active' => true])->save();
        $inquiry = $this->createInquiry($customer);
        $inquiry->propertyListing->property->update(['title' => 'Cedar Point Residence']);
        $scheduledAt = now()->addDays(2)->setTime(10, 15);
        $appointment = $this->createAssignedAppointment(
            $inquiry,
            $agent,
            $admin,
            [
                'appointment_type' => 'property_viewing',
                'scheduled_at' => $scheduledAt,
                'duration_minutes' => 45,
                'location' => 'Main entrance',
                'notes' => 'Please call on arrival.',
            ]
        );

        $response = $this->actingAs($admin)
            ->get(route('role.appointments.edit', [
                'roleSlug' => 'admin',
                'appointment' => $appointment->id,
            ]))
            ->assertOk()
            ->assertViewIs('admin.appointments.edit')
            ->assertSee('Edit Appointment')
            ->assertSee('Cedar Point Residence')
            ->assertSee('Riley Customer')
            ->assertSee('555-0134')
            ->assertSee('Casey Agent')
            ->assertSee('Main entrance')
            ->assertSee('Please call on arrival.')
            ->assertSee('value="'.$scheduledAt->format('Y-m-d\TH:i').'"', false)
            ->assertDontSee('Appointment type')
            ->assertSee('name="_method"', false)
            ->assertSee(
                'action="'.route('role.appointments.update', [
                    'roleSlug' => 'admin',
                    'appointment' => $appointment->id,
                ]).'"',
                false
            );

        $this->assertSame($appointment->id, $response->viewData('appointment')->id);
        $this->assertStringNotContainsString('name="agent_id"', $response->getContent());
    }

    public function test_admin_appointment_availability_excludes_its_own_slot_and_marks_agent_conflicts(): void
    {
        $admin = $this->createUserWithRole('Admin');
        $customer = $this->createUserWithRole('Customer');
        $agent = $this->createActiveAgent();
        $date = now()->next(Carbon::MONDAY);
        $appointment = $this->createAssignedAppointment(
            $this->createInquiry($customer),
            $agent,
            $admin,
            ['scheduled_at' => $date->copy()->setTime(10, 0)]
        );
        $this->createAssignedAppointment(
            $this->createInquiry($customer),
            $agent,
            $admin,
            ['scheduled_at' => $date->copy()->setTime(11, 0)]
        );

        $this->actingAs($admin)
            ->get(route('role.appointments.availability', [
                'roleSlug' => 'admin',
                'appointment' => $appointment->id,
                'date' => $date->toDateString(),
                'duration_minutes' => 60,
            ]))
            ->assertOk()
            ->assertJsonPath('slots.1.time', '10:00')
            ->assertJsonPath('slots.1.available', true)
            ->assertJsonPath('slots.2.time', '11:00')
            ->assertJsonPath('slots.2.available', false);
    }

    public function test_admin_cannot_submit_a_time_outside_the_available_appointment_slots(): void
    {
        $admin = $this->createUserWithRole('Admin');
        $customer = $this->createUserWithRole('Customer');
        $agent = $this->createActiveAgent();
        $scheduledAt = now()->next(Carbon::MONDAY)->setTime(10, 0);
        $appointment = $this->createAssignedAppointment(
            $this->createInquiry($customer),
            $agent,
            $admin,
            ['scheduled_at' => $scheduledAt]
        );

        $this->actingAs($admin)
            ->put(
                route('role.appointments.update', [
                    'roleSlug' => 'admin',
                    'appointment' => $appointment->id,
                ]),
                $this->appointmentUpdatePayload($appointment, [
                    'scheduled_at' => $scheduledAt->copy()->addMinutes(30)->format('Y-m-d\TH:i'),
                ])
            )
            ->assertSessionHasErrors('scheduled_at');

        $this->assertSame($scheduledAt->timestamp, $appointment->fresh()->scheduled_at->timestamp);
        $this->assertDatabaseCount('appointment_history', 0);
    }

    public function test_admin_can_update_appointment_details_and_record_history(): void
    {
        $admin = $this->createUserWithRole('Admin');
        $customer = $this->createUserWithRole('Customer');
        $agent = $this->createActiveAgent();
        $inquiry = $this->createInquiry($customer);
        $oldScheduledAt = now()->addDays(2)->setTime(10, 15);
        $newScheduledAt = now()->next(Carbon::MONDAY)->setTime(15, 0);
        $appointment = $this->createAssignedAppointment(
            $inquiry,
            $agent,
            $admin,
            [
                'appointment_type' => 'property_viewing',
                'scheduled_at' => $oldScheduledAt,
                'duration_minutes' => 60,
                'location' => 'Main entrance',
                'notes' => 'Customer instructions.',
            ]
        );

        $this->actingAs($admin)
            ->put(
                route('role.appointments.update', [
                    'roleSlug' => 'admin',
                    'appointment' => $appointment->id,
                ]),
                $this->appointmentUpdatePayload($appointment, [
                    'appointment_type' => 'consultation',
                    'scheduled_at' => $newScheduledAt->format('Y-m-d\TH:i'),
                    'duration_minutes' => 45,
                    'location' => 'Agency lobby',
                    'notes' => 'Updated customer instructions.',
                ])
            )
            ->assertRedirect(route('role.appointments.show', [
                'roleSlug' => 'admin',
                'appointment' => $appointment->id,
            ]))
            ->assertSessionHas('status', 'Appointment updated successfully.');

        $appointment->refresh();
        $this->assertSame('consultation', $appointment->appointment_type);
        $this->assertSame($newScheduledAt->timestamp, $appointment->scheduled_at->timestamp);
        $this->assertSame(45, $appointment->duration_minutes);
        $this->assertSame('Agency lobby', $appointment->location);
        $this->assertSame('Updated customer instructions.', $appointment->notes);
        $this->assertSame('pending', $appointment->status);

        $history = AppointmentHistory::query()->latest('id')->firstOrFail();
        $this->assertSame($appointment->id, $history->appointment_id);
        $this->assertSame($admin->id, $history->changed_by);
        $this->assertSame('pending', $history->previous_status);
        $this->assertSame('pending', $history->new_status);
        $this->assertSame($oldScheduledAt->timestamp, $history->previous_scheduled_at->timestamp);
        $this->assertSame($newScheduledAt->timestamp, $history->new_scheduled_at->timestamp);
        $this->assertStringContainsString('property_viewing', $history->remarks);
        $this->assertStringContainsString('consultation', $history->remarks);
        $this->assertStringContainsString('60 minutes', $history->remarks);
        $this->assertStringContainsString('45 minutes', $history->remarks);
        $this->assertStringContainsString('Main entrance', $history->remarks);
        $this->assertStringContainsString('Agency lobby', $history->remarks);
        $this->assertStringContainsString('Customer instructions.', $history->remarks);
        $this->assertStringContainsString('Updated customer instructions.', $history->remarks);
    }

    public function test_admin_can_update_an_unassigned_appointment_without_assigning_an_agent(): void
    {
        $admin = $this->createUserWithRole('Admin');
        $customer = $this->createUserWithRole('Customer');
        $inquiry = $this->createInquiry($customer);
        $appointment = Appointment::query()->create([
            'inquiry_id' => $inquiry->id,
            'appointment_type' => 'property_viewing',
            'scheduled_at' => now()->addDays(2),
            'duration_minutes' => 60,
            'status' => Appointment::STATUS_PENDING,
            'location' => 'Main entrance',
            'created_by' => $admin->id,
        ]);

        $this->actingAs($admin)
            ->put(
                route('role.appointments.update', [
                    'roleSlug' => 'admin',
                    'appointment' => $appointment->id,
                ]),
                $this->appointmentUpdatePayload($appointment, ['location' => 'Updated entrance'])
            )
            ->assertRedirect(route('role.appointments.show', [
                'roleSlug' => 'admin',
                'appointment' => $appointment->id,
            ]))
            ->assertSessionHasNoErrors();

        $this->assertSame('Updated entrance', $appointment->fresh()->location);
        $this->assertNull($appointment->fresh()->activeAssignment);
        $this->assertDatabaseCount('appointment_assignments', 0);
        $this->assertDatabaseCount('appointment_history', 1);
    }

    public function test_admin_can_reschedule_an_appointment_and_preserve_the_previous_schedule(): void
    {
        $admin = $this->createUserWithRole('Admin');
        $customer = $this->createUserWithRole('Customer');
        $agent = $this->createActiveAgent();
        $inquiry = $this->createInquiry($customer);
        $oldScheduledAt = now()->addDays(2)->setTime(9, 30);
        $newScheduledAt = now()->next(Carbon::MONDAY)->setTime(16, 0);
        $appointment = $this->createAssignedAppointment(
            $inquiry,
            $agent,
            $admin,
            [
                'appointment_type' => 'property_viewing',
                'scheduled_at' => $oldScheduledAt,
                'duration_minutes' => 60,
                'location' => 'Main entrance',
                'status' => Appointment::STATUS_CONFIRMED,
            ]
        );

        $this->actingAs($admin)
            ->get(route('role.appointments.show', [
                'roleSlug' => 'admin',
                'appointment' => $appointment->id,
            ]))
            ->assertOk()
            ->assertSee('Reschedule')
            ->assertSee(route('role.appointments.edit', [
                'roleSlug' => 'admin',
                'appointment' => $appointment->id,
            ]), false);

        $this->actingAs($admin)
            ->patch(
                route('role.appointments.update', [
                    'roleSlug' => 'admin',
                    'appointment' => $appointment->id,
                ]),
                $this->appointmentUpdatePayload($appointment, [
                    'scheduled_at' => $newScheduledAt->format('Y-m-d\TH:i'),
                    'reason' => 'The Agent has a scheduling conflict.',
                ])
            )
            ->assertRedirect(route('role.appointments.show', [
                'roleSlug' => 'admin',
                'appointment' => $appointment->id,
            ]))
            ->assertSessionHas('status', 'Appointment updated successfully.');

        $appointment->refresh();
        $this->assertSame($newScheduledAt->timestamp, $appointment->scheduled_at->timestamp);
        $this->assertSame(Appointment::STATUS_CONFIRMED, $appointment->status);

        $history = AppointmentHistory::query()->latest('id')->firstOrFail();
        $this->assertSame(Appointment::STATUS_CONFIRMED, $history->previous_status);
        $this->assertSame(Appointment::STATUS_CONFIRMED, $history->new_status);
        $this->assertSame($oldScheduledAt->timestamp, $history->previous_scheduled_at->timestamp);
        $this->assertSame($newScheduledAt->timestamp, $history->new_scheduled_at->timestamp);
        $this->assertStringContainsString('The Agent has a scheduling conflict.', $history->remarks);
        $this->assertStringContainsString('rescheduled', strtolower($history->remarks));
        $this->assertStringContainsString(
            $oldScheduledAt->format('M j, Y g:i A'),
            $history->remarks
        );
        $this->assertStringContainsString(
            $newScheduledAt->format('M j, Y g:i A'),
            $history->remarks
        );
    }

    public function test_schedule_change_requires_a_reason_and_preserves_confirmed_status(): void
    {
        $admin = $this->createUserWithRole('Admin');
        $customer = $this->createUserWithRole('Customer');
        $agent = $this->createActiveAgent();
        $inquiry = $this->createInquiry($customer);
        $oldScheduledAt = now()->addDays(2)->setTime(9, 30);
        $newScheduledAt = now()->next(Carbon::MONDAY)->setTime(16, 0);
        $appointment = $this->createAssignedAppointment(
            $inquiry,
            $agent,
            $admin,
            [
                'scheduled_at' => $oldScheduledAt,
                'status' => Appointment::STATUS_CONFIRMED,
            ]
        );

        $this->actingAs($admin)
            ->put(
                route('role.appointments.update', [
                    'roleSlug' => 'admin',
                    'appointment' => $appointment->id,
                ]),
                $this->appointmentUpdatePayload($appointment, [
                    'scheduled_at' => $newScheduledAt->format('Y-m-d\TH:i'),
                    'reason' => '',
                ])
            )
            ->assertSessionHasErrors('reason');

        $this->assertSame($oldScheduledAt->timestamp, $appointment->fresh()->scheduled_at->timestamp);
        $this->assertSame(Appointment::STATUS_CONFIRMED, $appointment->fresh()->status);
        $this->assertDatabaseCount('appointment_history', 0);
    }

    public function test_admin_can_update_schedule_details_for_each_editable_status(): void
    {
        $admin = $this->createUserWithRole('Admin');
        $customer = $this->createUserWithRole('Customer');

        foreach (Appointment::SCHEDULE_EDITABLE_STATUSES as $index => $status) {
            $inquiry = $this->createInquiry($customer);
            $scheduledAt = now()->addDays(2)->setTime(10, 0)->addMinutes($index);
            $appointment = Appointment::create([
                'inquiry_id' => $inquiry->id,
                'appointment_type' => 'property_viewing',
                'scheduled_at' => $scheduledAt,
                'duration_minutes' => 60,
                'status' => $status,
                'location' => 'Original location',
                'created_by' => $admin->id,
            ]);
            $newScheduledAt = now()->next(Carbon::MONDAY)->addWeek()->setTime(10, 0);

            $this->actingAs($admin)
                ->put(
                    route('role.appointments.update', [
                        'roleSlug' => 'admin',
                        'appointment' => $appointment->id,
                    ]),
                    $this->appointmentUpdatePayload($appointment, [
                        'location' => 'Updated location',
                        'scheduled_at' => $newScheduledAt->format('Y-m-d\TH:i'),
                        'reason' => 'Allowed status schedule edit.',
                    ])
                )
                ->assertRedirect(route('role.appointments.show', [
                    'roleSlug' => 'admin',
                    'appointment' => $appointment->id,
                ]))
                ->assertSessionHasNoErrors();

            $appointment->refresh();
            $this->assertSame('Updated location', $appointment->location);
            $this->assertSame($newScheduledAt->timestamp, $appointment->scheduled_at->timestamp);
            $this->assertSame($status, $appointment->status);
            $this->assertDatabaseHas('appointment_history', [
                'appointment_id' => $appointment->id,
                'previous_status' => $status,
                'new_status' => $status,
            ]);
        }
    }

    public function test_admin_cannot_open_or_update_schedule_for_non_editable_statuses(): void
    {
        $admin = $this->createUserWithRole('Admin');
        $customer = $this->createUserWithRole('Customer');
        $disallowedStatuses = array_values(array_diff(
            Appointment::STATUSES,
            Appointment::SCHEDULE_EDITABLE_STATUSES
        ));

        foreach ($disallowedStatuses as $index => $status) {
            $inquiry = $this->createInquiry($customer);
            $appointment = Appointment::create([
                'inquiry_id' => $inquiry->id,
                'appointment_type' => 'property_viewing',
                'scheduled_at' => now()->addDays(2)->setTime(10, 0)->addMinutes($index),
                'duration_minutes' => 60,
                'status' => $status,
                'location' => 'Original location',
                'created_by' => $admin->id,
            ]);

            $this->actingAs($admin)
                ->get(route('role.appointments.edit', [
                    'roleSlug' => 'admin',
                    'appointment' => $appointment->id,
                ]))
                ->assertForbidden();

            $this->actingAs($admin)
                ->put(
                    route('role.appointments.update', [
                        'roleSlug' => 'admin',
                        'appointment' => $appointment->id,
                    ]),
                    $this->appointmentUpdatePayload($appointment, [
                        'location' => 'Attempted update',
                    ])
                )
                ->assertForbidden();

            $this->assertSame('Original location', $appointment->fresh()->location);
            $this->assertSame($status, $appointment->fresh()->status);
            $this->assertDatabaseMissing('appointment_history', [
                'appointment_id' => $appointment->id,
            ]);
        }
    }

    public function test_patch_updates_editable_appointment_and_rejects_non_editable_status(): void
    {
        $admin = $this->createUserWithRole('Admin');
        $customer = $this->createUserWithRole('Customer');
        $agent = $this->createActiveAgent();
        $scheduledAt = now()->addDays(3)->setTime(10, 0);
        $appointment = $this->createAssignedAppointment(
            $this->createInquiry($customer),
            $agent,
            $admin,
            [
                'scheduled_at' => $scheduledAt,
                'status' => Appointment::STATUS_CONFIRMED,
                'location' => 'Original location',
            ]
        );
        $newScheduledAt = now()->next(Carbon::MONDAY)->addWeek()->setTime(10, 0);

        $this->actingAs($admin)
            ->patch(
                route('role.appointments.update', [
                    'roleSlug' => 'admin',
                    'appointment' => $appointment->id,
                ]),
                $this->appointmentUpdatePayload($appointment, [
                    'location' => 'Updated location',
                    'scheduled_at' => $newScheduledAt->format('Y-m-d\TH:i'),
                    'reason' => 'PATCH schedule update.',
                ])
            )
            ->assertRedirect(route('role.appointments.show', [
                'roleSlug' => 'admin',
                'appointment' => $appointment->id,
            ]))
            ->assertSessionHasNoErrors();

        $appointment->refresh();
        $this->assertSame('Updated location', $appointment->location);
        $this->assertSame($newScheduledAt->timestamp, $appointment->scheduled_at->timestamp);
        $this->assertSame(Appointment::STATUS_CONFIRMED, $appointment->status);

        $history = AppointmentHistory::query()
            ->where('appointment_id', $appointment->id)
            ->sole();
        $this->assertSame($scheduledAt->timestamp, $history->previous_scheduled_at->timestamp);
        $this->assertSame($newScheduledAt->timestamp, $history->new_scheduled_at->timestamp);

        $disallowedScheduledAt = now()->addDays(5)->setTime(10, 0);
        $disallowedAppointment = $this->createAssignedAppointment(
            $this->createInquiry($customer),
            $agent,
            $admin,
            [
                'scheduled_at' => $disallowedScheduledAt,
                'status' => Appointment::STATUS_CANCELLATION_PENDING,
                'location' => 'Cancellation-pending location',
            ]
        );

        $this->actingAs($admin)
            ->patch(
                route('role.appointments.update', [
                    'roleSlug' => 'admin',
                    'appointment' => $disallowedAppointment->id,
                ]),
                $this->appointmentUpdatePayload($disallowedAppointment, [
                    'location' => 'Attempted location',
                    'scheduled_at' => $disallowedScheduledAt->copy()->addDay()->format('Y-m-d\TH:i'),
                    'reason' => 'Attempted PATCH schedule update.',
                ])
            )
            ->assertForbidden();

        $disallowedAppointment->refresh();
        $this->assertSame('Cancellation-pending location', $disallowedAppointment->location);
        $this->assertSame($disallowedScheduledAt->timestamp, $disallowedAppointment->scheduled_at->timestamp);
        $this->assertSame(Appointment::STATUS_CANCELLATION_PENDING, $disallowedAppointment->status);
        $this->assertDatabaseMissing('appointment_history', [
            'appointment_id' => $disallowedAppointment->id,
        ]);
    }

    public function test_service_rejects_schedule_update_for_non_editable_status(): void
    {
        $admin = $this->createUserWithRole('Admin');
        $customer = $this->createUserWithRole('Customer');
        $agent = $this->createActiveAgent();
        $scheduledAt = now()->subDay()->setTime(10, 0);
        $appointment = $this->createAssignedAppointment(
            $this->createInquiry($customer),
            $agent,
            $admin,
            [
                'scheduled_at' => $scheduledAt,
                'status' => Appointment::STATUS_COMPLETED,
                'location' => 'Original location',
            ]
        );

        $this->asRole($admin, $admin->roles()->where('name', 'Admin')->firstOrFail());

        try {
            app(AppointmentService::class)->updateAppointment(
                $appointment->id,
                $this->appointmentUpdatePayload($appointment, [
                    'location' => 'Attempted location',
                    'scheduled_at' => now()->addDay()->setTime(10, 0)->format('Y-m-d\TH:i'),
                    'reason' => 'Direct service guard test.',
                ]),
                $admin
            );
            $this->fail('Expected the service to reject a schedule update for a completed appointment.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('status', $exception->errors());
        }

        $appointment->refresh();
        $this->assertSame('Original location', $appointment->location);
        $this->assertSame($scheduledAt->timestamp, $appointment->scheduled_at->timestamp);
        $this->assertSame(Appointment::STATUS_COMPLETED, $appointment->status);
        $this->assertDatabaseMissing('appointment_history', [
            'appointment_id' => $appointment->id,
        ]);
    }

    public function test_appointment_update_rejects_an_overlapping_appointment_for_the_agent(): void
    {
        $admin = $this->createUserWithRole('Admin');
        $customer = $this->createUserWithRole('Customer');
        $agent = $this->createActiveAgent();
        $existingInquiry = $this->createInquiry($customer);
        $targetInquiry = $this->createInquiry($customer);
        $conflictStart = now()->next(Carbon::MONDAY)->setTime(14, 0);

        $this->createAssignedAppointment(
            $existingInquiry,
            $agent,
            $admin,
            [
                'appointment_type' => 'consultation',
                'scheduled_at' => $conflictStart,
                'duration_minutes' => 60,
            ]
        );

        $targetStart = $conflictStart->copy()->setTime(16, 0);
        $appointment = $this->createAssignedAppointment(
            $targetInquiry,
            $agent,
            $admin,
            [
                'appointment_type' => 'property_viewing',
                'scheduled_at' => $targetStart,
                'duration_minutes' => 60,
                'location' => 'Main entrance',
            ]
        );

        $this->from(route('role.appointments.edit', [
            'roleSlug' => 'admin',
            'appointment' => $appointment->id,
        ]))
            ->actingAs($admin)
            ->put(
                route('role.appointments.update', [
                    'roleSlug' => 'admin',
                    'appointment' => $appointment->id,
                ]),
                $this->appointmentUpdatePayload($appointment, [
                    'scheduled_at' => $conflictStart->format('Y-m-d\TH:i'),
                ])
            )
            ->assertSessionHasErrors('scheduled_at');

        $appointment->refresh();
        $this->assertSame($targetStart->timestamp, $appointment->scheduled_at->timestamp);
        $this->assertDatabaseCount('appointment_history', 0);
    }

    public function test_appointment_update_excludes_the_appointment_from_its_own_overlap_check(): void
    {
        $admin = $this->createUserWithRole('Admin');
        $customer = $this->createUserWithRole('Customer');
        $agent = $this->createActiveAgent();
        $inquiry = $this->createInquiry($customer);
        $scheduledAt = now()->next(Carbon::MONDAY)->setTime(14, 0);
        $appointment = $this->createAssignedAppointment(
            $inquiry,
            $agent,
            $admin,
            [
                'appointment_type' => 'property_viewing',
                'scheduled_at' => $scheduledAt,
                'duration_minutes' => 60,
                'location' => 'Main entrance',
            ]
        );

        $this->actingAs($admin)
            ->put(
                route('role.appointments.update', [
                    'roleSlug' => 'admin',
                    'appointment' => $appointment->id,
                ]),
                $this->appointmentUpdatePayload($appointment, [
                    'location' => 'Side gate',
                    'notes' => 'Use the side entrance.',
                ])
            )
            ->assertRedirect(route('role.appointments.show', [
                'roleSlug' => 'admin',
                'appointment' => $appointment->id,
            ]))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('status', 'Appointment updated successfully.');

        $appointment->refresh();
        $this->assertSame($scheduledAt->timestamp, $appointment->scheduled_at->timestamp);
        $this->assertSame('Side gate', $appointment->location);
        $this->assertSame('Use the side entrance.', $appointment->notes);
    }

    public function test_different_agents_may_have_overlapping_appointments(): void
    {
        $admin = $this->createUserWithRole('Admin');
        $customer = $this->createUserWithRole('Customer');
        $agent = $this->createActiveAgent();
        $otherAgent = $this->createActiveAgent();
        $inquiry = $this->createInquiry($customer);
        $otherInquiry = $this->createInquiry($customer);
        $scheduledAt = now()->addDays(2)->setTime(14, 0);

        $this->createAssignedAppointment(
            $inquiry,
            $agent,
            $admin,
            [
                'appointment_type' => 'consultation',
                'scheduled_at' => $scheduledAt,
                'duration_minutes' => 60,
            ]
        );

        $appointment = $this->createAssignedAppointment(
            $otherInquiry,
            $otherAgent,
            $admin,
            [
                'appointment_type' => 'property_viewing',
                'scheduled_at' => $scheduledAt->copy()->addMinutes(30),
                'duration_minutes' => 60,
                'location' => 'Main entrance',
            ]
        );

        $this->actingAs($admin)
            ->put(
                route('role.appointments.update', [
                    'roleSlug' => 'admin',
                    'appointment' => $appointment->id,
                ]),
                $this->appointmentUpdatePayload($appointment, [
                    'scheduled_at' => $scheduledAt->format('Y-m-d\TH:i'),
                ])
            )
            ->assertRedirect(route('role.appointments.show', [
                'roleSlug' => 'admin',
                'appointment' => $appointment->id,
            ]))
            ->assertSessionHasNoErrors();

        $this->assertSame(
            $scheduledAt->timestamp,
            $appointment->fresh()->scheduled_at->timestamp
        );
    }

    public function test_admin_cannot_reassign_an_appointment_agent_while_editing(): void
    {
        $admin = $this->createUserWithRole('Admin');
        $customer = $this->createUserWithRole('Customer');
        $oldAgent = $this->createActiveAgent();
        $oldAgent->update(['name' => 'Old Agent']);
        $newAgent = $this->createActiveAgent();
        $newAgent->update(['name' => 'New Agent']);
        $inquiry = $this->createInquiry($customer);
        $appointment = $this->createAssignedAppointment(
            $inquiry,
            $oldAgent,
            $admin,
            [
                'appointment_type' => 'property_viewing',
                'scheduled_at' => now()->addDays(2)->setTime(10, 0),
                'duration_minutes' => 60,
                'location' => 'Main entrance',
            ]
        );

        $this->actingAs($admin)
            ->put(
                route('role.appointments.update', [
                    'roleSlug' => 'admin',
                    'appointment' => $appointment->id,
                ]),
                $this->appointmentUpdatePayload($appointment, ['agent_id' => $newAgent->id])
            )
            ->assertSessionHasErrors('agent_id');

        $assignments = AppointmentAssignment::query()
            ->where('appointment_id', $appointment->id)
            ->orderBy('id')
            ->get();

        $this->assertCount(1, $assignments);
        $this->assertSame($oldAgent->id, $assignments[0]->agent_id);
        $this->assertNull($assignments[0]->unassigned_at);

        $this->assertSame(
            $oldAgent->id,
            $appointment->fresh()->activeAssignment->agent_id
        );
        $this->assertDatabaseCount('appointment_history', 0);
    }

    public function test_appointment_update_cannot_change_inquiry_customer_or_property_relationships(): void
    {
        $admin = $this->createUserWithRole('Admin');
        $customer = $this->createUserWithRole('Customer');
        $otherCustomer = $this->createUserWithRole('Customer');
        $agent = $this->createActiveAgent();
        $inquiry = $this->createInquiry($customer);
        $otherInquiry = $this->createInquiry($otherCustomer);
        $appointment = $this->createAssignedAppointment(
            $inquiry,
            $agent,
            $admin,
            [
                'appointment_type' => 'property_viewing',
                'scheduled_at' => now()->addDays(2)->setTime(10, 0),
                'duration_minutes' => 60,
                'location' => 'Main entrance',
            ]
        );

        $this->actingAs($admin)
            ->put(
                route('role.appointments.update', [
                    'roleSlug' => 'admin',
                    'appointment' => $appointment->id,
                ]),
                $this->appointmentUpdatePayload($appointment, [
                    'inquiry_id' => $otherInquiry->id,
                    'customer_id' => $otherCustomer->id,
                    'property_id' => $otherInquiry->propertyListing->property->id,
                ])
            )
            ->assertRedirect(route('role.appointments.show', [
                'roleSlug' => 'admin',
                'appointment' => $appointment->id,
            ]))
            ->assertSessionHasNoErrors();

        $appointment->refresh();
        $this->assertSame($inquiry->id, $appointment->inquiry_id);
        $this->assertSame($customer->id, $appointment->inquiry->customer_id);
        $this->assertSame(
            $inquiry->propertyListing->property->id,
            $appointment->inquiry->propertyListing->property->id
        );
    }

    public function test_unauthorized_users_cannot_open_or_update_appointments(): void
    {
        $admin = $this->createUserWithRole('Admin');
        $agent = $this->createUserWithRole('Agent');
        $customer = $this->createUserWithRole('Customer');
        $inquiry = $this->createInquiry($customer);
        $appointment = $this->createAssignedAppointment(
            $inquiry,
            $agent,
            $admin,
            [
                'appointment_type' => 'property_viewing',
                'scheduled_at' => now()->addDays(2)->setTime(10, 0),
                'duration_minutes' => 60,
                'location' => 'Main entrance',
            ]
        );

        foreach ([[$agent, 'agent'], [$customer, 'customer']] as [$user, $roleSlug]) {
            $role = $user->roles()->where('name', ucfirst($roleSlug))->firstOrFail();
            $this->asRole($user, $role);
            $this->get(route('role.appointments.edit', [
                    'roleSlug' => $roleSlug,
                    'appointment' => $appointment->id,
                ]))
                ->assertForbidden();

            $this->asRole($user, $role);
            $this->put(
                route('role.appointments.update', [
                    'roleSlug' => $roleSlug,
                    'appointment' => $appointment->id,
                ]),
                $this->appointmentUpdatePayload($appointment)
            )
                ->assertForbidden();
        }

        $appointment->refresh();
        $this->assertSame('Main entrance', $appointment->location);
        $this->assertDatabaseCount('appointment_history', 0);
    }

    public function test_appointment_update_requires_a_future_schedule_and_location(): void
    {
        $admin = $this->createUserWithRole('Admin');
        $customer = $this->createUserWithRole('Customer');
        $agent = $this->createActiveAgent();
        $inquiry = $this->createInquiry($customer);
        $appointment = $this->createAssignedAppointment(
            $inquiry,
            $agent,
            $admin,
            [
                'appointment_type' => 'property_viewing',
                'scheduled_at' => now()->addDays(2)->setTime(10, 0),
                'duration_minutes' => 60,
                'location' => 'Main entrance',
            ]
        );

        $this->from(route('role.appointments.edit', [
            'roleSlug' => 'admin',
            'appointment' => $appointment->id,
        ]))
            ->actingAs($admin)
            ->put(
                route('role.appointments.update', [
                    'roleSlug' => 'admin',
                    'appointment' => $appointment->id,
                ]),
                $this->appointmentUpdatePayload($appointment, [
                    'scheduled_at' => now()->subDay()->format('Y-m-d\TH:i'),
                    'location' => '',
                ])
            )
            ->assertSessionHasErrors(['scheduled_at', 'location']);

        $appointment->refresh();
        $this->assertSame('Main entrance', $appointment->location);
        $this->assertDatabaseCount('appointment_history', 0);
    }

    public function test_admin_can_cancel_an_appointment_and_record_history(): void
    {
        $admin = $this->createUserWithRole('Admin', ['name' => 'Morgan Admin']);
        $customer = $this->createUserWithRole('Customer');
        $agent = $this->createActiveAgent();
        $inquiry = $this->createInquiry($customer);
        $scheduledAt = now()->addDays(2)->setTime(10, 0);
        $appointment = $this->createAssignedAppointment(
            $inquiry,
            $agent,
            $admin,
            [
                'appointment_type' => 'property_viewing',
                'scheduled_at' => $scheduledAt,
                'duration_minutes' => 60,
                'location' => 'Main entrance',
                'status' => Appointment::STATUS_CONFIRMED,
            ]
        );

        $detailsResponse = $this->actingAs($admin)
            ->get(route('role.appointments.show', [
                'roleSlug' => 'admin',
                'appointment' => $appointment->id,
            ]))
            ->assertOk()
            ->assertSee('data-open-cancellation-form', false)
            ->assertSee('id="cancel-appointment"', false);
        $this->assertSame(
            0,
            preg_match(
                '/<details\b[^>]*id="cancel-appointment"[^>]*\bopen\b[^>]*>/s',
                $detailsResponse->getContent()
            )
        );

        $this->actingAs($admin)
            ->patch(
                route('role.appointments.cancel', [
                    'roleSlug' => 'admin',
                    'appointment' => $appointment->id,
                ]),
                ['reason' => 'Customer no longer needs the viewing.']
            )
            ->assertRedirect(route('role.appointments.show', [
                'roleSlug' => 'admin',
                'appointment' => $appointment->id,
            ]))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('status', 'Appointment cancelled successfully.');

        $appointment->refresh();
        $this->assertSame('cancelled', $appointment->status);
        $this->assertSame('Main entrance', $appointment->location);
        $this->assertSame($scheduledAt->timestamp, $appointment->scheduled_at->timestamp);

        $history = AppointmentHistory::query()->latest('id')->firstOrFail();
        $this->assertSame($appointment->id, $history->appointment_id);
        $this->assertSame($admin->id, $history->changed_by);
        $this->assertSame(Appointment::STATUS_CONFIRMED, $history->previous_status);
        $this->assertSame('cancelled', $history->new_status);
        $this->assertSame('Customer no longer needs the viewing.', $history->remarks);
        $this->assertNotNull($history->created_at);
        $this->assertSame($admin->id, $appointment->cancellation_requested_by);
        $this->assertSame($admin->id, $appointment->cancelled_by);
        $this->assertSame('Customer no longer needs the viewing.', $appointment->cancellation_reason);
        $this->assertNotNull($appointment->cancelled_at);

        // Assignment history is preserved, not deleted.
        $this->assertSame(1, AppointmentAssignment::query()
            ->where('appointment_id', $appointment->id)
            ->count());
        $this->assertSame(
            $agent->id,
            $appointment->activeAssignment->agent_id
        );
    }

    public function test_admin_can_resolve_unassigned_customer_cancellation_requests(): void
    {
        $admin = $this->createUserWithRole('Admin');
        $customer = $this->createUserWithRole('Customer');

        foreach (['approved', 'rejected'] as $decision) {
            $inquiry = $this->createInquiry($customer);
            $appointment = Appointment::query()->create([
                'inquiry_id' => $inquiry->id,
                'appointment_type' => 'property_viewing',
                'scheduled_at' => now()->addDays(3),
                'duration_minutes' => 60,
                'status' => Appointment::STATUS_CONFIRMED,
                'created_by' => $admin->id,
            ]);
            $customerRole = $customer->roles()->where('name', 'Customer')->firstOrFail();
            $this->asRole($customer, $customerRole);
            $this->actingAs($customer)
                ->patch(route('role.customer-appointments.cancel', [
                    'roleSlug' => 'customer',
                    'appointment' => $appointment->id,
                ]), ['reason' => 'Unable to attend.'])
                ->assertSessionHasNoErrors()
                ->assertSessionHas('status', 'Your cancellation request has been sent for review.');
            $this->assertSame(
                Appointment::STATUS_CANCELLATION_PENDING,
                $appointment->fresh()->status
            );

            $adminRole = $admin->roles()->where('name', 'Admin')->firstOrFail();
            $this->asRole($admin, $adminRole);
            $listingResponse = $this->actingAs($admin)
                ->get(route('role.appointments.index', [
                    'roleSlug' => 'admin',
                    'status' => Appointment::STATUS_CANCELLATION_PENDING,
                ]))
                ->assertOk();
            $this->assertTrue(
                $listingResponse->viewData('appointments')
                    ->getCollection()
                    ->contains(fn (Appointment $listed): bool => (int) $listed->id === (int) $appointment->id)
            );

            $adminShowRoute = route('role.appointments.show', [
                'roleSlug' => 'admin',
                'appointment' => $appointment->id,
            ]);
            $this->actingAs($admin)
                ->get($adminShowRoute)
                ->assertOk()
                ->assertSee('Customer Cancellation Request')
                ->assertSee('No Agent is assigned; Admin review is required.')
                ->assertSee('Approve Cancellation')
                ->assertSee('Reject Cancellation')
                ->assertDontSee('Cancel Appointment');

            $this->actingAs($admin)
                ->post(route('role.appointments.cancellation-response', [
                    'roleSlug' => 'admin',
                    'appointment' => $appointment->id,
                ]), [
                    'decision' => $decision,
                    'reason' => 'Admin decision reason.',
                ])
                ->assertRedirect($adminShowRoute);

            $appointment->refresh();
            $expectedStatus = $decision === 'approved'
                ? Appointment::STATUS_CANCELLED
                : Appointment::STATUS_CONFIRMED;
            $this->assertSame($expectedStatus, $appointment->status);

            if ($decision === 'approved') {
                $this->assertSame($admin->id, $appointment->cancelled_by);
                $this->assertNotNull($appointment->cancelled_at);
                $this->assertSame('Unable to attend.', $appointment->cancellation_reason);
            } else {
                $this->assertNull($appointment->cancellation_reason);
                $this->assertNull($appointment->cancellation_requested_by);
                $this->assertNull($appointment->cancelled_by);
                $this->assertNull($appointment->cancelled_at);
            }

            $this->assertDatabaseHas('appointment_history', [
                'appointment_id' => $appointment->id,
                'changed_by' => $admin->id,
                'previous_status' => Appointment::STATUS_CANCELLATION_PENDING,
                'new_status' => $expectedStatus,
            ]);
            $this->assertDatabaseHas('notifications', [
                'user_id' => $customer->id,
                'type' => 'appointment.cancellation_'.$decision,
            ]);
        }
    }

    public function test_agent_can_cancel_a_confirmed_appointment_but_not_an_unconfirmed_request(): void
    {
        $admin = $this->createUserWithRole('Admin');
        $customer = $this->createUserWithRole('Customer');
        $agent = $this->createActiveAgent();
        $inquiry = $this->createInquiry($customer);
        $requested = $this->createAssignedAppointment($inquiry, $agent, $admin, [
            'status' => Appointment::STATUS_REQUESTED,
        ]);
        $requestedShowRoute = route('role.agent-appointments.show', [
            'roleSlug' => 'agent',
            'appointment' => $requested->id,
        ]);

        $this->actingAs($agent)
            ->get($requestedShowRoute)
            ->assertOk()
            ->assertDontSee('Cancel Appointment');
        $this->actingAs($agent)
            ->from($requestedShowRoute)
            ->patch(route('role.agent-appointments.cancel', [
                'roleSlug' => 'agent',
                'appointment' => $requested->id,
            ]), ['reason' => 'This request is not confirmed.'])
            ->assertSessionHasErrors('status');
        $this->assertSame(Appointment::STATUS_REQUESTED, $requested->fresh()->status);

        $confirmed = $this->createAssignedAppointment($inquiry, $agent, $admin, [
            'status' => Appointment::STATUS_CONFIRMED,
        ]);
        $confirmedShowRoute = route('role.agent-appointments.show', [
            'roleSlug' => 'agent',
            'appointment' => $confirmed->id,
        ]);
        $this->actingAs($agent)
            ->get($confirmedShowRoute)
            ->assertOk()
            ->assertSee('data-cancel-appointment-open', false)
            ->assertSee('id="agent-cancel-appointment-modal"', false)
            ->assertDontSee('Cancel this appointment')
            ->assertSee('Cancel Appointment');
        $this->actingAs($agent)
            ->patch(route('role.agent-appointments.cancel', [
                'roleSlug' => 'agent',
                'appointment' => $confirmed->id,
            ]), ['reason' => 'The Customer needs to cancel.'])
            ->assertRedirect($confirmedShowRoute);

        $this->assertSame(Appointment::STATUS_CANCELLED, $confirmed->fresh()->status);
        $this->assertSame($agent->id, $confirmed->fresh()->cancelled_by);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $customer->id,
            'type' => 'appointment.cancelled',
        ]);
    }

    public function test_agent_cannot_reject_a_confirmed_appointment_request(): void
    {
        $admin = $this->createUserWithRole('Admin');
        $customer = $this->createUserWithRole('Customer');
        $agent = $this->createActiveAgent();
        $appointment = $this->createAssignedAppointment(
            $this->createInquiry($customer),
            $agent,
            $admin,
            ['status' => Appointment::STATUS_CONFIRMED]
        );
        $showRoute = route('role.agent-appointments.show', [
            'roleSlug' => 'agent',
            'appointment' => $appointment->id,
        ]);

        $this->actingAs($agent)
            ->get($showRoute)
            ->assertOk()
            ->assertDontSee('Reject Appointment Request');
        $this->actingAs($agent)
            ->from($showRoute)
            ->post(route('role.agent-appointments.reject', [
                'roleSlug' => 'agent',
                'appointment' => $appointment->id,
            ]), ['reason' => 'This appointment is already confirmed.'])
            ->assertSessionHasErrors('status');

        $this->assertSame(Appointment::STATUS_CONFIRMED, $appointment->fresh()->status);
        $this->assertDatabaseCount('appointment_history', 0);
    }

    public function test_agent_start_time_is_recorded_and_admin_force_cancellation_preserves_it(): void
    {
        $admin = $this->createUserWithRole('Admin');
        $customer = $this->createUserWithRole('Customer');
        $agent = $this->createActiveAgent();
        $appointment = $this->createAssignedAppointment(
            $this->createInquiry($customer),
            $agent,
            $admin,
            [
                'status' => Appointment::STATUS_CONFIRMED,
                'scheduled_at' => now()->subMinutes(30),
            ]
        );
        $agentShowRoute = route('role.agent-appointments.show', [
            'roleSlug' => 'agent',
            'appointment' => $appointment->id,
        ]);
        $adminShowRoute = route('role.appointments.show', [
            'roleSlug' => 'admin',
            'appointment' => $appointment->id,
        ]);

        $this->actingAs($agent)
            ->get($agentShowRoute)
            ->assertOk()
            ->assertSee('Start Viewing')
            ->assertDontSee('Mark No Show');

        $this->actingAs($agent)
            ->from($agentShowRoute)
            ->patch(route('role.agent-appointments.status.update', [
                'roleSlug' => 'agent',
                'appointment' => $appointment->id,
            ]), ['status' => Appointment::STATUS_NO_SHOW])
            ->assertSessionHasErrors('status');

        $this->actingAs($agent)
            ->patch(route('role.agent-appointments.status.update', [
                'roleSlug' => 'agent',
                'appointment' => $appointment->id,
            ]), ['status' => Appointment::STATUS_IN_PROGRESS])
            ->assertRedirect(route('role.agent-appointments.show', [
                'roleSlug' => 'agent',
                'appointment' => $appointment->id,
            ]));

        $startedAt = $appointment->fresh()->started_at;
        $this->assertNotNull($startedAt);

        $this->actingAs($agent)
            ->from(route('role.agent-appointments.show', [
                'roleSlug' => 'agent',
                'appointment' => $appointment->id,
            ]))
            ->patch(route('role.agent-appointments.cancel', [
                'roleSlug' => 'agent',
                'appointment' => $appointment->id,
            ]), ['reason' => 'An Agent cannot force-cancel a viewing.'])
            ->assertSessionHasErrors('status');
        $this->assertSame(Appointment::STATUS_IN_PROGRESS, $appointment->fresh()->status);
        $this->assertSame($startedAt->timestamp, $appointment->fresh()->started_at->timestamp);

        $adminRole = $admin->roles()->where('name', 'Admin')->firstOrFail();
        $this->asRole($admin, $adminRole);
        $this->actingAs($admin)
            ->get($adminShowRoute)
            ->assertOk()
            ->assertSee('Force-cancel Viewing');
        $agentRole = $agent->roles()->where('name', 'Agent')->firstOrFail();
        $this->asRole($agent, $agentRole);
        $this->actingAs($agent)
            ->get(route('role.agent-appointments.show', [
                'roleSlug' => 'agent',
                'appointment' => $appointment->id,
            ]))
            ->assertOk()
            ->assertSee('ask an Admin to intervene')
            ->assertDontSee('Force-cancel Viewing');

        $this->asRole($admin, $adminRole);
        $this->actingAs($admin)
            ->patch(route('role.appointments.cancel', [
                'roleSlug' => 'admin',
                'appointment' => $appointment->id,
            ]), ['reason' => 'Emergency viewing stop.'])
            ->assertRedirect($adminShowRoute);

        $appointment->refresh();
        $this->assertSame(Appointment::STATUS_CANCELLED, $appointment->status);
        $this->assertSame($startedAt->timestamp, $appointment->started_at->timestamp);
        $this->assertSame($admin->id, $appointment->cancelled_by);
        $this->assertSame($admin->id, $appointment->cancellation_requested_by);
        $this->assertSame('Emergency viewing stop.', $appointment->cancellation_reason);
        $this->assertNotNull($appointment->cancelled_at);
        $this->assertDatabaseHas('appointment_history', [
            'appointment_id' => $appointment->id,
            'changed_by' => $admin->id,
            'previous_status' => Appointment::STATUS_IN_PROGRESS,
            'new_status' => Appointment::STATUS_CANCELLED,
            'remarks' => 'Emergency viewing stop.',
        ]);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $customer->id,
            'type' => 'appointment.cancelled',
        ]);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $agent->id,
            'type' => 'appointment.cancelled',
        ]);
    }

    public function test_agent_cannot_start_a_viewing_after_its_start_window_expires(): void
    {
        $admin = $this->createUserWithRole('Admin');
        $customer = $this->createUserWithRole('Customer');
        $agent = $this->createActiveAgent();
        $appointment = $this->createAssignedAppointment(
            $this->createInquiry($customer),
            $agent,
            $admin,
            [
                'status' => Appointment::STATUS_CONFIRMED,
                'scheduled_at' => now()->subDays(2),
            ]
        );
        $showRoute = route('role.agent-appointments.show', [
            'roleSlug' => 'agent',
            'appointment' => $appointment->id,
        ]);
        $statusRoute = route('role.agent-appointments.status.update', [
            'roleSlug' => 'agent',
            'appointment' => $appointment->id,
        ]);

        $this->actingAs($agent)
            ->get($showRoute)
            ->assertOk()
            ->assertDontSee('Start Viewing')
            ->assertSee('Mark No Show');

        $this->actingAs($agent)
            ->from($showRoute)
            ->patch($statusRoute, ['status' => Appointment::STATUS_IN_PROGRESS])
            ->assertSessionHasErrors('status');
        $this->assertSame(Appointment::STATUS_CONFIRMED, $appointment->fresh()->status);

        $this->actingAs($agent)
            ->patch($statusRoute, ['status' => Appointment::STATUS_NO_SHOW])
            ->assertRedirect($showRoute);
        $this->assertSame(Appointment::STATUS_NO_SHOW, $appointment->fresh()->status);
    }

    public function test_cancellation_requires_a_reason(): void
    {
        $admin = $this->createUserWithRole('Admin');
        $customer = $this->createUserWithRole('Customer');
        $agent = $this->createActiveAgent();
        $inquiry = $this->createInquiry($customer);
        $appointment = $this->createAssignedAppointment($inquiry, $agent, $admin, [
            'status' => Appointment::STATUS_CONFIRMED,
        ]);

        $this->from(route('role.appointments.show', [
            'roleSlug' => 'admin',
            'appointment' => $appointment->id,
        ]))
            ->actingAs($admin)
            ->patch(
                route('role.appointments.cancel', [
                    'roleSlug' => 'admin',
                    'appointment' => $appointment->id,
                ]),
                ['reason' => '   ']
            )
            ->assertSessionHasErrors('reason');

        $this->assertSame(Appointment::STATUS_CONFIRMED, $appointment->fresh()->status);
        $this->assertDatabaseCount('appointment_history', 0);
    }

    public function test_an_appointment_cannot_be_cancelled_twice(): void
    {
        $admin = $this->createUserWithRole('Admin');
        $customer = $this->createUserWithRole('Customer');
        $agent = $this->createActiveAgent();
        $inquiry = $this->createInquiry($customer);
        $appointment = $this->createAssignedAppointment($inquiry, $agent, $admin, [
            'status' => 'cancelled',
        ]);

        $historyCountBefore = AppointmentHistory::query()->count();

        $this->from(route('role.appointments.show', [
            'roleSlug' => 'admin',
            'appointment' => $appointment->id,
        ]))
            ->actingAs($admin)
            ->patch(
                route('role.appointments.cancel', [
                    'roleSlug' => 'admin',
                    'appointment' => $appointment->id,
                ]),
                ['reason' => 'Trying to cancel again.']
            )
            ->assertSessionHasErrors('status');

        $this->assertSame('cancelled', $appointment->fresh()->status);
        $this->assertSame($historyCountBefore, AppointmentHistory::query()->count());
    }

    public function test_completed_appointments_cannot_be_cancelled(): void
    {
        $admin = $this->createUserWithRole('Admin');
        $customer = $this->createUserWithRole('Customer');
        $agent = $this->createActiveAgent();
        $inquiry = $this->createInquiry($customer);
        $appointment = $this->createAssignedAppointment($inquiry, $agent, $admin, [
            'status' => 'completed',
        ]);

        $this->from(route('role.appointments.show', [
            'roleSlug' => 'admin',
            'appointment' => $appointment->id,
        ]))
            ->actingAs($admin)
            ->patch(
                route('role.appointments.cancel', [
                    'roleSlug' => 'admin',
                    'appointment' => $appointment->id,
                ]),
                ['reason' => 'Attempting to cancel a completed appointment.']
            )
            ->assertSessionHasErrors('status');

        $this->assertSame('completed', $appointment->fresh()->status);
        $this->assertDatabaseCount('appointment_history', 0);
    }

    public function test_non_admin_users_cannot_cancel_an_appointment(): void
    {
        $admin = $this->createUserWithRole('Admin');
        $agent = $this->createUserWithRole('Agent');
        $agent->forceFill(['is_active' => true])->save();
        $customer = $this->createUserWithRole('Customer');
        $inquiry = $this->createInquiry($customer);
        $appointment = $this->createAssignedAppointment($inquiry, $agent, $admin, [
            'status' => Appointment::STATUS_CONFIRMED,
        ]);

        foreach ([[$agent, 'agent'], [$customer, 'customer']] as [$user, $roleSlug]) {
            $role = $user->roles()->where('name', ucfirst($roleSlug))->firstOrFail();
            $this->asRole($user, $role);
            $this->patch(
                route('role.appointments.cancel', [
                    'roleSlug' => $roleSlug,
                    'appointment' => $appointment->id,
                ]),
                ['reason' => 'Unauthorized cancellation attempt.']
            )
                ->assertForbidden();
        }

        $this->assertSame(Appointment::STATUS_CONFIRMED, $appointment->fresh()->status);
        $this->assertDatabaseCount('appointment_history', 0);
    }

    public function test_cancelling_a_missing_appointment_returns_not_found(): void
    {
        $admin = $this->createUserWithRole('Admin');

        $this->actingAs($admin)
            ->patch(
                route('role.appointments.cancel', [
                    'roleSlug' => 'admin',
                    'appointment' => 999999,
                ]),
                ['reason' => 'This appointment does not exist.']
            )
            ->assertNotFound();

        $this->assertDatabaseCount('appointment_history', 0);
    }

    public function test_agent_sees_only_their_active_assigned_appointments(): void
    {
        $admin = $this->createUserWithRole('Admin');
        $customer = $this->createUserWithRole('Customer', ['name' => 'Own Customer']);
        $otherCustomer = $this->createUserWithRole('Customer', ['name' => 'Other Agent Customer']);
        $agent = $this->createActiveAgent();
        $otherAgent = $this->createActiveAgent();

        $ownInquiry = $this->createInquiry($customer);
        $ownInquiry->propertyListing->property->update(['title' => 'Own Assigned Property']);
        $otherInquiry = $this->createInquiry($otherCustomer);
        $otherInquiry->propertyListing->property->update(['title' => 'Other Agent Property']);
        $unassignedInquiry = $this->createInquiry($customer);

        $ownAppointment = $this->createAssignedAppointment($ownInquiry, $agent, $admin);
        $newerAppointmentWithEarlierSchedule = $this->createAssignedAppointment(
            $ownInquiry,
            $agent,
            $admin,
            ['scheduled_at' => now()->addDay()]
        );
        $otherAppointment = $this->createAssignedAppointment($otherInquiry, $otherAgent, $admin);
        $unassignedAppointment = $this->createAssignedAppointment($unassignedInquiry, $agent, $admin);
        $unassignedAppointment->activeAssignment->update(['unassigned_at' => now()]);

        $noAssignmentAppointment = Appointment::create([
            'inquiry_id' => $unassignedInquiry->id,
            'appointment_type' => 'property_viewing',
            'scheduled_at' => now()->addDays(3)->setTime(11, 0),
            'duration_minutes' => 60,
            'status' => 'pending',
            'location' => 'No assignment location',
            'created_by' => $admin->id,
        ]);

        $response = $this->actingAs($agent)
            ->get(route('role.agent-appointments.index', ['roleSlug' => 'agent']))
            ->assertOk()
            ->assertViewIs('agent.appointments.index')
            ->assertViewHas('appointmentSummary')
            ->assertSee('Own Customer')
            ->assertSee('Own Assigned Property')
            ->assertSee('aria-label="Appointment statistics"', false)
            ->assertSee('Total Assigned')
            ->assertSee('Upcoming')
            ->assertDontSee('Other Agent Customer')
            ->assertDontSee('Other Agent Property')
            ->assertSee('aria-label="View appointment #'.$ownAppointment->id.' details"', false)
            ->assertSee('aria-label="View appointment #'.$newerAppointmentWithEarlierSchedule->id.' details"', false)
            ->assertDontSee('aria-label="View appointment #'.$otherAppointment->id.' details"', false)
            ->assertDontSee('aria-label="View appointment #'.$unassignedAppointment->id.' details"', false)
            ->assertDontSee('aria-label="View appointment #'.$noAssignmentAppointment->id.' details"', false);

        $this->assertSame(
            [$newerAppointmentWithEarlierSchedule->id, $ownAppointment->id],
            $response->viewData('appointments')->pluck('id')->all()
        );
        $this->assertSame(2, $response->viewData('appointmentSummary')['total']);
        $this->assertSame(5, substr_count($response->getContent(), 'data-testid="agent-appointment-kpi"'));
    }

    public function test_agent_reschedule_appointments_shows_only_pending_customer_requests_for_the_agent(): void
    {
        $admin = $this->createUserWithRole('Admin');
        $customer = $this->createUserWithRole('Customer', ['name' => 'Reschedule Customer']);
        $otherCustomer = $this->createUserWithRole('Customer', ['name' => 'Other Reschedule Customer']);
        $agent = $this->createActiveAgent();
        $otherAgent = $this->createActiveAgent();
        $inquiry = $this->createInquiry($customer);
        $otherInquiry = $this->createInquiry($otherCustomer);

        $customerRequestAppointment = $this->createAssignedAppointment(
            $inquiry,
            $agent,
            $admin,
            ['status' => Appointment::STATUS_CONFIRMED]
        );
        $customerRequest = $this->createCustomerRescheduleProposal(
            $customerRequestAppointment,
            $customer,
            now()->addDays(5)->setTime(14, 0),
            'Please change the appointment time.'
        );
        $appointmentWithoutRequest = $this->createAssignedAppointment(
            $inquiry,
            $agent,
            $admin,
            ['status' => Appointment::STATUS_CONFIRMED]
        );
        $agentCounterProposalAppointment = $this->createAssignedAppointment(
            $inquiry,
            $agent,
            $admin,
            ['status' => Appointment::STATUS_PENDING_CONFIRMATION]
        );
        AppointmentProposal::query()->create([
            'appointment_id' => $agentCounterProposalAppointment->id,
            'direction' => AppointmentProposal::DIRECTION_AGENT,
            'proposed_by' => $agent->id,
            'proposed_datetime' => now()->addDays(6)->setTime(14, 0),
            'message' => 'Agent suggested an alternative.',
            'status' => AppointmentProposal::STATUS_PENDING,
        ]);
        $this->createCustomerRescheduleProposal(
            $this->createAssignedAppointment(
                $otherInquiry,
                $otherAgent,
                $admin,
                ['status' => Appointment::STATUS_CONFIRMED]
            ),
            $otherCustomer,
            now()->addDays(7)->setTime(14, 0),
            'This request belongs to another agent.'
        );

        $rescheduleListUrl = route('role.agent-appointments.index', [
            'roleSlug' => 'agent',
            'reschedule_requests' => 1,
        ]);
        $response = $this->actingAs($agent)
            ->get($rescheduleListUrl)
            ->assertOk()
            ->assertViewIs('agent.appointments.index')
            ->assertSee('Reschedule Appointments')
            ->assertSee('Customer-requested schedule changes waiting for your response.')
            ->assertSee('Request Reschedule')
            ->assertSee('data-testid="agent-reschedule-request-count"', false)
            ->assertSee('aria-label="1 pending reschedule request"', false)
            ->assertSee($customer->name)
            ->assertSee('Reschedule Appointments', false)
            ->assertSee('href="'.$rescheduleListUrl.'"', false)
            ->assertDontSee('aria-label="Appointment statistics"', false)
            ->assertDontSee('Other Reschedule Customer')
            ->assertDontSee('Agent suggested an alternative.');

        $this->assertSame(
            [$customerRequestAppointment->id],
            $response->viewData('appointments')->pluck('id')->all()
        );

        $allAppointmentsResponse = $this->actingAs($agent)
            ->get(route('role.agent-appointments.index', ['roleSlug' => 'agent']))
            ->assertOk()
            ->assertViewIs('agent.appointments.index');
        $allAppointmentIds = $allAppointmentsResponse
            ->viewData('appointments')
            ->getCollection()
            ->modelKeys();
        $this->assertCount(3, $allAppointmentIds);
        $this->assertContains($customerRequestAppointment->id, $allAppointmentIds);
        $this->assertContains($appointmentWithoutRequest->id, $allAppointmentIds);
        $this->assertContains($agentCounterProposalAppointment->id, $allAppointmentIds);

        $showUrl = route('role.agent-appointments.show', [
            'roleSlug' => 'agent',
            'appointment' => $customerRequestAppointment->id,
        ]).'?reschedule_requests=1';
        $response->assertSee($showUrl, false);

        $this->actingAs($agent)
            ->get($showUrl)
            ->assertOk()
            ->assertSee('Back to Reschedule Appointments');

        $this->assertSame(AppointmentProposal::STATUS_PENDING, $customerRequest->fresh()->status);
    }

    public function test_agent_appointment_status_filter_shows_all_supported_statuses(): void
    {
        $agent = $this->createActiveAgent();

        $response = $this->actingAs($agent)
            ->get(route('role.agent-appointments.index', ['roleSlug' => 'agent']))
            ->assertOk()
            ->assertViewIs('agent.appointments.index');

        foreach (Appointment::STATUSES as $status) {
            $this->assertStringContainsString(
                '<option value="'.$status.'"',
                $response->getContent()
            );
        }

        $this->assertStringNotContainsString(
            '<option value="'.Appointment::STATUS_LEGACY_PENDING.'"',
            $response->getContent()
        );
    }

    public function test_agent_appointment_list_renders_required_responsive_card_details(): void
    {
        $admin = $this->createUserWithRole('Admin');
        $customer = $this->createUserWithRole('Customer', ['name' => 'Card Customer']);
        $agent = $this->createActiveAgent();
        $inquiry = $this->createInquiry($customer);
        $inquiry->propertyListing->property->update(['title' => 'Card Residence']);
        $appointment = $this->createAssignedAppointment($inquiry, $agent, $admin, [
            'appointment_type' => 'consultation',
            'scheduled_at' => '2026-12-11 13:15:00',
            'duration_minutes' => 90,
            'status' => 'confirmed',
            'location' => 'Private meeting room',
        ]);

        $this->actingAs($agent)
            ->get(route('role.agent-appointments.index', ['roleSlug' => 'agent']))
            ->assertOk()
            ->assertViewIs('agent.appointments.index')
            ->assertSee('data-testid="agent-appointment-table"', false)
            ->assertSee('data-testid="agent-appointment-cards"', false)
            ->assertSee('data-testid="agent-appointment-card"', false)
            ->assertDontSee('Appointment ID')
            ->assertSee('Card Customer')
            ->assertSee('Card Residence')
            ->assertDontSee('Consultation')
            ->assertSee('Dec 11, 2026')
            ->assertSee('1:15 PM')
            ->assertSee('90 minutes')
            ->assertSee('Private meeting room')
            ->assertSee('Confirmed')
            ->assertSee('aria-label="View appointment #'.$appointment->id.' details"', false)
            ->assertSee(route('role.agent-appointments.show', [
                'roleSlug' => 'agent',
                'appointment' => $appointment->id,
            ]), false);
    }

    public function test_agent_details_exclude_private_notes_and_history_remarks_but_admin_retains_them(): void
    {
        $admin = $this->createUserWithRole('Admin', ['name' => 'History Admin']);
        $customer = $this->createUserWithRole('Customer');
        $agent = $this->createActiveAgent();
        $inquiry = $this->createInquiry($customer);
        $privateNote = 'PRIVATE_ADMIN_APPOINTMENT_NOTE_98231';
        $privateRemark = 'PRIVATE_ADMIN_HISTORY_REMARK_76314';
        $appointment = $this->createAssignedAppointment($inquiry, $agent, $admin, [
            'status' => 'confirmed',
            'scheduled_at' => '2026-12-12 10:15:00',
            'notes' => $privateNote,
        ]);
        $history = AppointmentHistory::create([
            'appointment_id' => $appointment->id,
            'changed_by' => $admin->id,
            'previous_status' => Appointment::STATUS_CONFIRMED,
            'new_status' => 'confirmed',
            'previous_scheduled_at' => '2026-12-11 09:00:00',
            'new_scheduled_at' => '2026-12-12 10:15:00',
            'remarks' => $privateRemark,
            'created_at' => '2026-12-10 08:15:00',
        ]);

        $agentRole = $agent->roles()->where('name', 'Agent')->firstOrFail();
        $adminRole = $admin->roles()->where('name', 'Admin')->firstOrFail();
        $this->asRole($agent, $agentRole);
        $agentResponse = $this->get(route('role.agent-appointments.show', [
                'roleSlug' => 'agent',
                'appointment' => $appointment->id,
            ]))
            ->assertOk()
            ->assertDontSee($privateNote)
            ->assertDontSee($privateRemark)
            ->assertSee('Pending')
            ->assertSee('Confirmed')
            ->assertSee('Dec 12, 2026')
            ->assertSee('History Admin');

        $agentAppointment = $agentResponse->viewData('appointment');
        $this->assertArrayNotHasKey('notes', $agentAppointment->getAttributes());
        $agentHistory = $agentAppointment->statusHistories->first();
        $this->assertNotNull($agentHistory);
        $this->assertArrayNotHasKey('remarks', $agentHistory->getAttributes());

        $this->asRole($agent, $agentRole);
        $agentListResponse = $this->get(route('role.agent-appointments.index', ['roleSlug' => 'agent']))
            ->assertOk();
        $listedAppointment = $agentListResponse->viewData('appointments')->first();
        $this->assertNotNull($listedAppointment);
        $this->assertArrayNotHasKey('notes', $listedAppointment->getAttributes());

        $this->asRole($agent, $agentRole);
        $privateNoteSearch = $this->get(route('role.agent-appointments.index', [
                'roleSlug' => 'agent',
                'search' => $privateNote,
            ]))
            ->assertOk()
            ->assertSee('No appointments match your filters');
        $this->assertSame(0, $privateNoteSearch->viewData('appointments')->total());

        $this->asRole($admin, $adminRole);
        $this->get(route('role.appointments.show', [
                'roleSlug' => 'admin',
                'appointment' => $appointment->id,
            ]))
            ->assertOk()
            ->assertViewIs('admin.appointments.show')
            ->assertSee($privateNote)
            ->assertSee($privateRemark);

        $this->assertDatabaseHas('appointments', [
            'id' => $appointment->id,
            'notes' => $privateNote,
        ]);
        $this->assertDatabaseHas('appointment_history', [
            'id' => $history->id,
            'remarks' => $privateRemark,
        ]);
    }

    public function test_agent_history_hides_internal_remarks_on_rejected_appointments(): void
    {
        $admin = $this->createUserWithRole('Admin');
        $customer = $this->createUserWithRole('Customer');
        $agent = $this->createActiveAgent();
        $appointment = $this->createAssignedAppointment(
            $this->createInquiry($customer),
            $agent,
            $admin,
            ['status' => Appointment::STATUS_ASSIGNED]
        );
        $rejectionReason = 'Customer-visible Agent rejection reason.';

        $this->asRole(
            $agent,
            $agent->roles()->where('name', 'Agent')->firstOrFail()
        );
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
            'remarks' => 'PRIVATE-ADMIN-REJECTION-REMARK',
        ]);

        $this->asRole(
            $agent,
            $agent->roles()->where('name', 'Agent')->firstOrFail()
        );
        $agentResponse = $this->get(route('role.agent-appointments.show', [
                'roleSlug' => 'agent',
                'appointment' => $appointment->id,
            ]))
            ->assertOk()
            ->assertSee($rejectionReason)
            ->assertDontSee('PRIVATE-ADMIN-REJECTION-REMARK');

        foreach ($agentResponse->viewData('appointment')->statusHistories as $history) {
            $this->assertArrayNotHasKey('remarks', $history->getAttributes());
        }
    }

    public function test_agent_appointment_search_and_filters_work(): void
    {
        $admin = $this->createUserWithRole('Admin');
        $customer = $this->createUserWithRole('Customer');
        $agent = $this->createActiveAgent();
        $otherAgent = $this->createActiveAgent();
        $inquiry = $this->createInquiry($customer);

        $alpha = $this->createAssignedAppointment($inquiry, $agent, $admin, [
            'appointment_type' => 'property_viewing',
            'scheduled_at' => '2026-12-10 10:00:00',
            'status' => 'pending',
            'location' => 'Alpha Hall',
        ]);
        $beta = $this->createAssignedAppointment($inquiry, $agent, $admin, [
            'appointment_type' => 'consultation',
            'scheduled_at' => '2026-12-11 11:00:00',
            'status' => 'confirmed',
            'location' => 'Beta Hall',
        ]);
        $gamma = $this->createAssignedAppointment($inquiry, $agent, $admin, [
            'appointment_type' => 'consultation',
            'scheduled_at' => '2026-12-10 15:00:00',
            'status' => 'pending',
            'location' => 'Gamma Hall',
        ]);

        // Another Agent's appointment must never leak through filters.
        $this->createAssignedAppointment($inquiry, $otherAgent, $admin, [
            'appointment_type' => 'consultation',
            'scheduled_at' => '2026-12-10 15:00:00',
            'status' => 'pending',
            'location' => 'Gamma Hall',
        ]);

        $searchResponse = $this->actingAs($agent)
            ->get(route('role.agent-appointments.index', [
                'roleSlug' => 'agent',
                'search' => 'Gamma',
            ]))
            ->assertOk();
        $this->assertSame([$gamma->id], $searchResponse->viewData('appointments')->pluck('id')->all());

        $statusResponse = $this->actingAs($agent)
            ->get(route('role.agent-appointments.index', [
                'roleSlug' => 'agent',
                'status' => 'confirmed',
            ]))
            ->assertOk();
        $this->assertSame([$beta->id], $statusResponse->viewData('appointments')->pluck('id')->all());

        $typeResponse = $this->actingAs($agent)
            ->get(route('role.agent-appointments.index', [
                'roleSlug' => 'agent',
                'type' => 'consultation',
            ]))
            ->assertOk();
        $this->assertEqualsCanonicalizing(
            [$beta->id, $gamma->id],
            $typeResponse->viewData('appointments')->pluck('id')->all()
        );

        $dateResponse = $this->actingAs($agent)
            ->get(route('role.agent-appointments.index', [
                'roleSlug' => 'agent',
                'date' => '2026-12-10',
            ]))
            ->assertOk();
        $this->assertEqualsCanonicalizing(
            [$alpha->id, $gamma->id],
            $dateResponse->viewData('appointments')->pluck('id')->all()
        );

        $combinedResponse = $this->actingAs($agent)
            ->get(route('role.agent-appointments.index', [
                'roleSlug' => 'agent',
                'status' => 'pending',
                'type' => 'consultation',
                'date' => '2026-12-10',
            ]))
            ->assertOk();
        $this->assertSame([$gamma->id], $combinedResponse->viewData('appointments')->pluck('id')->all());
    }

    public function test_agent_appointment_pagination_preserves_filters(): void
    {
        $admin = $this->createUserWithRole('Admin');
        $customer = $this->createUserWithRole('Customer');
        $agent = $this->createActiveAgent();
        $inquiry = $this->createInquiry($customer);

        for ($index = 0; $index < 12; $index++) {
            $this->createAssignedAppointment($inquiry, $agent, $admin, [
                'appointment_type' => 'property_viewing',
                'scheduled_at' => '2026-12-15 10:00:00',
                'status' => 'pending',
                'location' => 'Pagination Hall',
            ]);
        }

        $response = $this->actingAs($agent)
            ->get(route('role.agent-appointments.index', [
                'roleSlug' => 'agent',
                'search' => 'Pagination',
                'status' => 'pending',
                'type' => 'property_viewing',
                'date' => '2026-12-15',
                'page' => 2,
            ]))
            ->assertOk();

        $paginator = $response->viewData('appointments');
        $this->assertSame(2, $paginator->currentPage());
        $this->assertSame(12, $paginator->total());
        $this->assertCount(2, $paginator->items());

        parse_str((string) parse_url($paginator->url(1), PHP_URL_QUERY), $paginationQuery);
        $this->assertSame('Pagination', $paginationQuery['search']);
        $this->assertSame('pending', $paginationQuery['status']);
        $this->assertSame('property_viewing', $paginationQuery['type']);
        $this->assertSame('2026-12-15', $paginationQuery['date']);
    }

    public function test_agent_can_view_their_own_appointment_details(): void
    {
        $admin = $this->createUserWithRole('Admin');
        $customer = $this->createUserWithRole('Customer', ['name' => 'Detail Customer']);
        $agent = $this->createActiveAgent();
        $inquiry = $this->createInquiry($customer);
        $inquiry->propertyListing->property->update(['title' => 'Detail Property']);
        $appointment = $this->createAssignedAppointment($inquiry, $agent, $admin, [
            'location' => 'Detail Location',
            'status' => 'confirmed',
        ]);

        $this->actingAs($agent)
            ->get(route('role.agent-appointments.show', [
                'roleSlug' => 'agent',
                'appointment' => $appointment->id,
            ]))
            ->assertOk()
            ->assertViewIs('agent.appointments.show')
            ->assertSee('Appointment Details')
            ->assertSee('Detail Customer')
            ->assertSee('Detail Property')
            ->assertSee('Detail Location')
            ->assertSee('Confirmed');
    }

    public function test_agent_cannot_view_another_agents_appointment_details(): void
    {
        $admin = $this->createUserWithRole('Admin');
        $customer = $this->createUserWithRole('Customer');
        $agent = $this->createActiveAgent();
        $otherAgent = $this->createActiveAgent();
        $inquiry = $this->createInquiry($customer);
        $otherAppointment = $this->createAssignedAppointment($inquiry, $otherAgent, $admin);

        $this->actingAs($agent)
            ->get(route('role.agent-appointments.show', [
                'roleSlug' => 'agent',
                'appointment' => $otherAppointment->id,
            ]))
            ->assertNotFound();
    }

    public function test_agent_cannot_view_an_appointment_without_an_active_assignment_to_them(): void
    {
        $admin = $this->createUserWithRole('Admin');
        $customer = $this->createUserWithRole('Customer');
        $agent = $this->createActiveAgent();
        $inquiry = $this->createInquiry($customer);
        $appointment = $this->createAssignedAppointment($inquiry, $agent, $admin);
        $appointment->activeAssignment->update(['unassigned_at' => now()]);

        $this->actingAs($agent)
            ->get(route('role.agent-appointments.show', [
                'roleSlug' => 'agent',
                'appointment' => $appointment->id,
            ]))
            ->assertNotFound();
    }

    public function test_agent_appointment_empty_state_is_displayed(): void
    {
        $agent = $this->createActiveAgent();

        $this->actingAs($agent)
            ->get(route('role.agent-appointments.index', ['roleSlug' => 'agent']))
            ->assertOk()
            ->assertSee('No assigned appointments yet')
            ->assertDontSee('No appointments match your filters');
    }

    public function test_non_agent_users_cannot_access_agent_appointment_routes(): void
    {
        $admin = $this->createUserWithRole('Admin');
        $customer = $this->createUserWithRole('Customer');
        $agent = $this->createActiveAgent();
        $inquiry = $this->createInquiry($customer);
        $appointment = $this->createAssignedAppointment($inquiry, $agent, $admin);

        $adminRole = $admin->roles()->where('name', 'Admin')->firstOrFail();
        $customerRole = $customer->roles()->where('name', 'Customer')->firstOrFail();
        $this->asRole($admin, $adminRole);
        $this->get(route('role.agent-appointments.index', ['roleSlug' => 'admin']))
            ->assertForbidden();

        $this->asRole($admin, $adminRole);
        $this->get(route('role.agent-appointments.show', [
                'roleSlug' => 'admin',
                'appointment' => $appointment->id,
            ]))
            ->assertForbidden();

        $this->asRole($customer, $customerRole);
        $this->get(route('role.agent-appointments.index', ['roleSlug' => 'customer']))
            ->assertForbidden();
    }

    public function test_agent_can_confirm_a_pending_appointment(): void
    {
        $admin = $this->createUserWithRole('Admin');
        $customer = $this->createUserWithRole('Customer');
        $agent = $this->createActiveAgent();
        $inquiry = $this->createInquiry($customer);
        $appointment = $this->createAssignedAppointment($inquiry, $agent, $admin, [
            'status' => 'pending',
        ]);

        $this->actingAs($agent)
            ->patch(route('role.agent-appointments.status.update', [
                'roleSlug' => 'agent',
                'appointment' => $appointment->id,
            ]), ['status' => 'confirmed'])
            ->assertRedirect(route('role.agent-appointments.show', [
                'roleSlug' => 'agent',
                'appointment' => $appointment->id,
            ]))
            ->assertSessionHas('status', 'Appointment status updated successfully.');

        $this->assertSame('confirmed', $appointment->fresh()->status);
        $this->assertDatabaseHas('appointment_history', [
            'appointment_id' => $appointment->id,
            'changed_by' => $agent->id,
            'previous_status' => Appointment::STATUS_CONFIRMED,
            'new_status' => 'confirmed',
        ]);

        // The active assignment must be preserved.
        $this->assertDatabaseCount('appointment_assignments', 1);
        $this->assertNull($appointment->fresh()->activeAssignment?->unassigned_at);
    }

    public function test_agent_can_complete_a_confirmed_appointment(): void
    {
        $admin = $this->createUserWithRole('Admin');
        $customer = $this->createUserWithRole('Customer');
        $agent = $this->createActiveAgent();
        $inquiry = $this->createInquiry($customer);
        $appointment = $this->createAssignedAppointment($inquiry, $agent, $admin, [
            'status' => 'confirmed',
        ]);

        $this->actingAs($agent)
            ->patch(route('role.agent-appointments.status.update', [
                'roleSlug' => 'agent',
                'appointment' => $appointment->id,
            ]), ['status' => 'completed'])
            ->assertRedirect(route('role.agent-appointments.show', [
                'roleSlug' => 'agent',
                'appointment' => $appointment->id,
            ]))
            ->assertSessionHas('status', 'Appointment status updated successfully.');

        $this->assertSame('completed', $appointment->fresh()->status);
        $this->assertDatabaseHas('appointment_history', [
            'appointment_id' => $appointment->id,
            'changed_by' => $agent->id,
            'previous_status' => 'confirmed',
            'new_status' => 'completed',
        ]);
    }

    public function test_agent_cannot_skip_from_pending_to_completed(): void
    {
        $admin = $this->createUserWithRole('Admin');
        $customer = $this->createUserWithRole('Customer');
        $agent = $this->createActiveAgent();
        $inquiry = $this->createInquiry($customer);
        $appointment = $this->createAssignedAppointment($inquiry, $agent, $admin, [
            'status' => 'pending',
        ]);

        $this->actingAs($agent)
            ->patch(route('role.agent-appointments.status.update', [
                'roleSlug' => 'agent',
                'appointment' => $appointment->id,
            ]), ['status' => 'completed'])
            ->assertSessionHasErrors('status');

        $this->assertSame('pending', $appointment->fresh()->status);
        $this->assertDatabaseCount('appointment_history', 0);
    }

    public function test_completed_appointment_cannot_be_updated(): void
    {
        $admin = $this->createUserWithRole('Admin');
        $customer = $this->createUserWithRole('Customer');
        $agent = $this->createActiveAgent();
        $inquiry = $this->createInquiry($customer);
        $appointment = $this->createAssignedAppointment($inquiry, $agent, $admin, [
            'status' => 'completed',
        ]);

        $this->actingAs($agent)
            ->patch(route('role.agent-appointments.status.update', [
                'roleSlug' => 'agent',
                'appointment' => $appointment->id,
            ]), ['status' => 'confirmed'])
            ->assertSessionHasErrors('status');

        $this->assertSame('completed', $appointment->fresh()->status);
        $this->assertDatabaseCount('appointment_history', 0);
    }

    public function test_cancelled_appointment_cannot_be_updated(): void
    {
        $admin = $this->createUserWithRole('Admin');
        $customer = $this->createUserWithRole('Customer');
        $agent = $this->createActiveAgent();
        $inquiry = $this->createInquiry($customer);
        $appointment = $this->createAssignedAppointment($inquiry, $agent, $admin, [
            'status' => 'cancelled',
        ]);

        $this->actingAs($agent)
            ->patch(route('role.agent-appointments.status.update', [
                'roleSlug' => 'agent',
                'appointment' => $appointment->id,
            ]), ['status' => 'confirmed'])
            ->assertSessionHasErrors('status');

        $this->assertSame('cancelled', $appointment->fresh()->status);
        $this->assertDatabaseCount('appointment_history', 0);
    }

    public function test_agent_cannot_cancel_or_set_unsupported_statuses(): void
    {
        $admin = $this->createUserWithRole('Admin');
        $customer = $this->createUserWithRole('Customer');
        $agent = $this->createActiveAgent();
        $inquiry = $this->createInquiry($customer);
        $appointment = $this->createAssignedAppointment($inquiry, $agent, $admin, [
            'status' => 'pending',
        ]);
        $route = route('role.agent-appointments.status.update', [
            'roleSlug' => 'agent',
            'appointment' => $appointment->id,
        ]);

        foreach (['cancelled', 'rescheduled'] as $status) {
            $this->actingAs($agent)
                ->patch($route, ['status' => $status])
                ->assertSessionHasErrors('status');

            $this->assertSame('pending', $appointment->fresh()->status);
        }

        $this->assertDatabaseCount('appointment_history', 0);
    }

    public function test_another_agent_cannot_update_the_appointment(): void
    {
        $admin = $this->createUserWithRole('Admin');
        $customer = $this->createUserWithRole('Customer');
        $agent = $this->createActiveAgent();
        $otherAgent = $this->createActiveAgent();
        $inquiry = $this->createInquiry($customer);
        $appointment = $this->createAssignedAppointment($inquiry, $otherAgent, $admin, [
            'status' => 'pending',
        ]);

        $this->actingAs($agent)
            ->patch(route('role.agent-appointments.status.update', [
                'roleSlug' => 'agent',
                'appointment' => $appointment->id,
            ]), ['status' => 'confirmed'])
            ->assertForbidden();

        $this->assertSame('pending', $appointment->fresh()->status);
        $this->assertDatabaseCount('appointment_history', 0);
    }

    public function test_agent_with_inactive_assignment_cannot_update_it(): void
    {
        $admin = $this->createUserWithRole('Admin');
        $customer = $this->createUserWithRole('Customer');
        $agent = $this->createActiveAgent();
        $inquiry = $this->createInquiry($customer);
        $appointment = $this->createAssignedAppointment($inquiry, $agent, $admin, [
            'status' => 'pending',
        ]);
        $appointment->activeAssignment->update(['unassigned_at' => now()]);

        $this->actingAs($agent)
            ->patch(route('role.agent-appointments.status.update', [
                'roleSlug' => 'agent',
                'appointment' => $appointment->id,
            ]), ['status' => 'confirmed'])
            ->assertForbidden();

        $this->assertSame('pending', $appointment->fresh()->status);
        $this->assertDatabaseCount('appointment_history', 0);
    }

    public function test_agent_status_update_records_history_with_agent_and_timestamp(): void
    {
        $admin = $this->createUserWithRole('Admin');
        $customer = $this->createUserWithRole('Customer');
        $agent = $this->createActiveAgent();
        $inquiry = $this->createInquiry($customer);
        $appointment = $this->createAssignedAppointment($inquiry, $agent, $admin, [
            'status' => 'pending',
            'scheduled_at' => '2026-12-20 09:30:00',
        ]);

        $this->actingAs($agent)
            ->patch(route('role.agent-appointments.status.update', [
                'roleSlug' => 'agent',
                'appointment' => $appointment->id,
            ]), ['status' => 'confirmed'])
            ->assertSessionHasNoErrors();

        $history = AppointmentHistory::query()
            ->where('appointment_id', $appointment->id)
            ->latest('id')
            ->first();

        $this->assertNotNull($history);
        $this->assertSame('pending', $history->previous_status);
        $this->assertSame('confirmed', $history->new_status);
        $this->assertSame($agent->id, (int) $history->changed_by);
        $this->assertNotNull($history->created_at);
        $this->assertSame(
            $appointment->scheduled_at?->timestamp,
            $history->previous_scheduled_at?->timestamp
        );
        $this->assertSame(
            $appointment->scheduled_at?->timestamp,
            $history->new_scheduled_at?->timestamp
        );
    }

    public function test_agent_details_page_shows_only_the_next_valid_status_action(): void
    {
        $admin = $this->createUserWithRole('Admin');
        $customer = $this->createUserWithRole('Customer');
        $agent = $this->createActiveAgent();
        $inquiry = $this->createInquiry($customer);

        $pending = $this->createAssignedAppointment($inquiry, $agent, $admin, ['status' => 'pending']);
        $confirmed = $this->createAssignedAppointment($inquiry, $agent, $admin, ['status' => 'confirmed']);
        $completed = $this->createAssignedAppointment($inquiry, $agent, $admin, ['status' => 'completed']);
        $cancelled = $this->createAssignedAppointment($inquiry, $agent, $admin, ['status' => 'cancelled']);

        $this->actingAs($agent)
            ->get(route('role.agent-appointments.show', ['roleSlug' => 'agent', 'appointment' => $pending->id]))
            ->assertOk()
            ->assertSee('Confirm Appointment')
            ->assertDontSee('Mark as Completed');

        $this->actingAs($agent)
            ->get(route('role.agent-appointments.show', ['roleSlug' => 'agent', 'appointment' => $confirmed->id]))
            ->assertOk()
            ->assertSee('Mark as Completed')
            ->assertDontSee('Confirm Appointment');

        foreach ([$completed, $cancelled] as $closed) {
            $this->actingAs($agent)
                ->get(route('role.agent-appointments.show', ['roleSlug' => 'agent', 'appointment' => $closed->id]))
                ->assertOk()
                ->assertDontSee('Confirm Appointment')
                ->assertDontSee('Mark as Completed')
                ->assertSee('No status action is available for this appointment.');
        }
    }

    public function test_admin_appointment_behavior_remains_unchanged(): void
    {
        $admin = $this->createUserWithRole('Admin');
        $customer = $this->createUserWithRole('Customer');
        $agent = $this->createActiveAgent();
        $inquiry = $this->createInquiry($customer);
        $appointment = $this->createAssignedAppointment($inquiry, $agent, $admin, [
            'status' => Appointment::STATUS_CONFIRMED,
        ]);

        // Admins still cannot use the Agent-only status action.
        $this->actingAs($admin)
            ->patch(route('role.agent-appointments.status.update', [
                'roleSlug' => 'admin',
                'appointment' => $appointment->id,
            ]), ['status' => 'confirmed'])
            ->assertForbidden();

        // Admin cancellation keeps working exactly as before.
        $this->actingAs($admin)
            ->patch(route('role.appointments.cancel', [
                'roleSlug' => 'admin',
                'appointment' => $appointment->id,
            ]), ['reason' => 'Admin cancellation remains available.'])
            ->assertRedirect(route('role.appointments.show', [
                'roleSlug' => 'admin',
                'appointment' => $appointment->id,
            ]));

        $this->assertSame('cancelled', $appointment->fresh()->status);
        $this->assertDatabaseHas('appointment_history', [
            'appointment_id' => $appointment->id,
            'changed_by' => $admin->id,
            'previous_status' => Appointment::STATUS_CONFIRMED,
            'new_status' => 'cancelled',
        ]);
    }

    public function test_agent_dashboard_appointment_summary_counts_only_own_active_assignments(): void
    {
        $admin = $this->createUserWithRole('Admin');
        $customer = $this->createUserWithRole('Customer');
        $agent = $this->createActiveAgent();
        $otherAgent = $this->createActiveAgent();
        $inquiry = $this->createInquiry($customer);
        $future = now()->addDays(3)->setTime(10, 0);

        $this->createAssignedAppointment($inquiry, $agent, $admin, [
            'status' => 'assigned',
            'scheduled_at' => $future,
        ]);
        $this->createAssignedAppointment($inquiry, $agent, $admin, [
            'status' => 'confirmed',
            'scheduled_at' => $future,
        ]);
        $this->createAssignedAppointment($inquiry, $agent, $admin, [
            'status' => 'completed',
            'scheduled_at' => $future,
        ]);
        $this->createAssignedAppointment($inquiry, $agent, $admin, [
            'status' => 'cancelled',
            'scheduled_at' => $future,
        ]);

        // Another Agent's appointment must not be counted.
        $this->createAssignedAppointment($inquiry, $otherAgent, $admin, [
            'status' => 'assigned',
            'scheduled_at' => $future,
        ]);

        // An appointment without an active assignment must not be counted.
        $unassigned = $this->createAssignedAppointment($inquiry, $agent, $admin, [
            'status' => 'assigned',
            'scheduled_at' => $future,
        ]);
        $unassigned->activeAssignment->update(['unassigned_at' => now()]);

        $this->actingAs($agent)
            ->get(route('role.dashboard', ['roleSlug' => 'agent']))
            ->assertOk()
            ->assertViewIs('dashboard')
            ->assertViewHas('appointmentSummary', function (array $summary): bool {
                return $summary === [
                    'total' => 4,
                    'assigned' => 1,
                    'confirmed' => 1,
                    'completed' => 1,
                    'upcoming' => 2,
                ];
            })
            ->assertSee('Appointment overview')
            ->assertSee('View My Appointments');
    }

    public function test_agent_dashboard_upcoming_excludes_past_completed_and_cancelled_appointments(): void
    {
        $admin = $this->createUserWithRole('Admin');
        $customer = $this->createUserWithRole('Customer');
        $agent = $this->createActiveAgent();
        $inquiry = $this->createInquiry($customer);
        $past = now()->subDays(3)->setTime(9, 0);
        $future = now()->addDays(3)->setTime(9, 0);

        $this->createAssignedAppointment($inquiry, $agent, $admin, [
            'status' => 'assigned',
            'scheduled_at' => $past,
        ]);
        $this->createAssignedAppointment($inquiry, $agent, $admin, [
            'status' => 'confirmed',
            'scheduled_at' => $past,
        ]);
        $this->createAssignedAppointment($inquiry, $agent, $admin, [
            'status' => 'assigned',
            'scheduled_at' => $future,
        ]);
        $this->createAssignedAppointment($inquiry, $agent, $admin, [
            'status' => 'confirmed',
            'scheduled_at' => $future,
        ]);
        $this->createAssignedAppointment($inquiry, $agent, $admin, [
            'status' => 'rescheduled',
            'scheduled_at' => $future,
        ]);
        $this->createAssignedAppointment($inquiry, $agent, $admin, [
            'status' => 'completed',
            'scheduled_at' => $future,
        ]);
        $this->createAssignedAppointment($inquiry, $agent, $admin, [
            'status' => 'cancelled',
            'scheduled_at' => $future,
        ]);

        $this->actingAs($agent)
            ->get(route('role.dashboard', ['roleSlug' => 'agent']))
            ->assertOk()
            ->assertViewHas('appointmentSummary', function (array $summary): bool {
                return $summary === [
                    'total' => 7,
                    'assigned' => 2,
                    'confirmed' => 2,
                    'completed' => 1,
                    'upcoming' => 3,
                ];
            });
    }

    public function test_agent_dashboard_appointment_summary_is_zero_without_appointments(): void
    {
        $agent = $this->createActiveAgent();

        $this->actingAs($agent)
            ->get(route('role.dashboard', ['roleSlug' => 'agent']))
            ->assertOk()
            ->assertViewHas('appointmentSummary', function (array $summary): bool {
                return $summary === [
                    'total' => 0,
                    'assigned' => 0,
                    'confirmed' => 0,
                    'completed' => 0,
                    'upcoming' => 0,
                ];
            })
            ->assertSee('Appointment overview');
    }

    public function test_agent_dashboard_appointment_summary_uses_a_single_appointment_query(): void
    {
        $admin = $this->createUserWithRole('Admin');
        $customer = $this->createUserWithRole('Customer');
        $agent = $this->createActiveAgent();
        $inquiry = $this->createInquiry($customer);

        $this->createAssignedAppointment($inquiry, $agent, $admin, ['status' => 'pending']);
        $this->createAssignedAppointment($inquiry, $agent, $admin, ['status' => 'confirmed']);

        $appointmentQueries = [];
        DB::listen(function (QueryExecuted $query) use (&$appointmentQueries): void {
            if (preg_match('/\bfrom\s+[`"]?appointments[`"]?/i', $query->sql) === 1) {
                $appointmentQueries[] = $query->sql;
            }
        });

        $this->actingAs($agent)
            ->get(route('role.dashboard', ['roleSlug' => 'agent']))
            ->assertOk();

        $this->assertCount(1, $appointmentQueries);
    }

    public function test_admin_dashboard_does_not_receive_agent_appointment_summary(): void
    {
        $admin = $this->createUserWithRole('Admin');

        $this->actingAs($admin)
            ->get(route('role.dashboard', ['roleSlug' => 'admin']))
            ->assertOk()
            ->assertViewIs('admin.admin_dashboard')
            ->assertViewMissing('appointmentSummary')
            ->assertDontSee('Appointment Summary');
    }

    public function test_agent_can_reject_a_request_with_a_customer_visible_reason(): void
    {
        $admin = $this->createUserWithRole('Admin');
        $customer = $this->createUserWithRole('Customer');
        $agent = $this->createActiveAgent();
        $inquiry = $this->createInquiry($customer);
        $appointment = $this->createAssignedAppointment($inquiry, $agent, $admin, [
            'status' => Appointment::STATUS_REQUESTED,
            'notes' => 'PRIVATE-INTERNAL-NOTE',
        ]);
        $reason = 'The Agent is unavailable at the requested time.';

        $this->actingAs($agent)
            ->post(route('role.agent-appointments.reject', [
                'roleSlug' => 'agent',
                'appointment' => $appointment->id,
            ]), ['reason' => $reason])
            ->assertRedirect(route('role.agent-appointments.show', [
                'roleSlug' => 'agent',
                'appointment' => $appointment->id,
            ]))
            ->assertSessionHas('status', 'Appointment request rejected.');

        $this->assertSame(Appointment::STATUS_REJECTED, $appointment->fresh()->status);
        $this->assertDatabaseHas('appointment_history', [
            'appointment_id' => $appointment->id,
            'changed_by' => $agent->id,
            'previous_status' => Appointment::STATUS_PENDING,
            'new_status' => Appointment::STATUS_REJECTED,
            'remarks' => $reason,
        ]);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $customer->id,
            'type' => 'appointment.rejected',
        ]);

        $this->flushSession();
        $this->actingAs($customer)
            ->get(route('role.customer-appointments.show', [
                'roleSlug' => 'customer',
                'appointment' => $appointment->id,
            ]))
            ->assertOk()
            ->assertSee($reason)
            ->assertDontSee('PRIVATE-INTERNAL-NOTE');
    }

    public function test_agent_rejection_requires_a_reason_and_preserves_a_pending_request(): void
    {
        $admin = $this->createUserWithRole('Admin');
        $agent = $this->createActiveAgent();
        $customer = $this->createUserWithRole('Customer');
        $appointment = $this->createAssignedAppointment(
            $this->createInquiry($customer),
            $agent,
            $admin,
            ['status' => Appointment::STATUS_REQUESTED]
        );

        $this->actingAs($agent)
            ->from(route('role.agent-appointments.show', [
                'roleSlug' => 'agent',
                'appointment' => $appointment->id,
            ]))
            ->post(route('role.agent-appointments.reject', [
                'roleSlug' => 'agent',
                'appointment' => $appointment->id,
            ]), ['reason' => ''])
            ->assertSessionHasErrors('reason');

        $this->assertSame(Appointment::STATUS_PENDING_CONFIRMATION, $appointment->fresh()->status);
        $this->assertDatabaseCount('appointment_history', 0);
    }

    public function test_agent_can_propose_one_alternative_time_and_cannot_submit_a_duplicate_pending_proposal(): void
    {
        $admin = $this->createUserWithRole('Admin');
        $customer = $this->createUserWithRole('Customer');
        $agent = $this->createActiveAgent();
        $inquiry = $this->createInquiry($customer);
        $appointment = $this->createAssignedAppointment($inquiry, $agent, $admin, [
            'notes' => 'PRIVATE-INTERNAL-NOTE',
        ]);
        $proposedAt = now()->next(Carbon::MONDAY)->addWeek()->setTime(14, 0)->format('Y-m-d\TH:i');
        $route = route('role.agent-appointments.proposals.store', [
            'roleSlug' => 'agent',
            'appointment' => $appointment->id,
        ]);

        $this->actingAs($agent)
            ->post($route, [
                'proposed_datetime' => $proposedAt,
                'message' => 'Would this time work for you?',
            ])
            ->assertRedirect(route('role.agent-appointments.show', [
                'roleSlug' => 'agent',
                'appointment' => $appointment->id,
            ]))
            ->assertSessionHas('status', 'Alternative appointment time sent to the Customer.');

        $proposal = AppointmentProposal::query()->where('appointment_id', $appointment->id)->firstOrFail();
        $this->assertSame(AppointmentProposal::STATUS_PENDING, $proposal->status);
        $this->assertSame('Would this time work for you?', $proposal->message);
        $this->assertSame(Appointment::STATUS_PENDING_CONFIRMATION, $appointment->fresh()->status);
        $this->assertDatabaseHas('appointment_history', [
            'appointment_id' => $appointment->id,
            'changed_by' => $agent->id,
            'previous_status' => Appointment::STATUS_LEGACY_PENDING,
            'new_status' => Appointment::STATUS_PENDING_CONFIRMATION,
        ]);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $customer->id,
            'type' => 'appointment.proposed',
        ]);

        $this->actingAs($agent)
            ->post($route, [
                'proposed_datetime' => now()->next(Carbon::MONDAY)->addWeek()->setTime(14, 0)->format('Y-m-d\TH:i'),
            ])
            ->assertSessionHasErrors('proposed_datetime');

        $this->assertDatabaseCount('appointment_proposals', 1);
        $this->assertSame($appointment->scheduled_at->timestamp, $appointment->fresh()->scheduled_at->timestamp);

        $this->flushSession();
        $this->actingAs($customer)
            ->get(route('role.customer-appointments.show', [
                'roleSlug' => 'customer',
                'appointment' => $appointment->id,
            ]))
            ->assertOk()
            ->assertSee('Would this time work for you?')
            ->assertSee('Accept Proposal')
            ->assertSee('Decline Proposal')
            ->assertDontSee('PRIVATE-INTERNAL-NOTE');
    }

    public function test_agent_alternative_and_counter_time_forms_offer_only_available_hourly_slots(): void
    {
        $admin = $this->createUserWithRole('Admin');
        $customer = $this->createUserWithRole('Customer');
        $otherCustomer = $this->createUserWithRole('Customer');
        $agent = $this->createActiveAgent();
        $date = now()->next(Carbon::MONDAY)->addWeek();
        $appointment = $this->createAssignedAppointment(
            $this->createInquiry($customer),
            $agent,
            $admin,
            [
                'scheduled_at' => $date->copy()->setTime(9, 0),
                'status' => Appointment::STATUS_ASSIGNED,
            ]
        );
        $this->createAssignedAppointment(
            $this->createInquiry($otherCustomer),
            $agent,
            $admin,
            ['scheduled_at' => $date->copy()->setTime(10, 0)]
        );
        $rescheduleAppointment = $this->createAssignedAppointment(
            $this->createInquiry($this->createUserWithRole('Customer')),
            $agent,
            $admin,
            [
                'scheduled_at' => $date->copy()->setTime(11, 0),
                'status' => Appointment::STATUS_CONFIRMED,
            ]
        );
        $customerRequest = $this->createCustomerRescheduleProposal(
            $rescheduleAppointment,
            $rescheduleAppointment->inquiry->customer,
            $date->copy()->addDay()->setTime(12, 0),
            'Please change my appointment.'
        );
        $this->travelTo($date->copy()->setTime(8, 0));

        $availabilityRoute = route('role.agent-appointments.availability', [
            'roleSlug' => 'agent',
            'appointment' => $appointment->id,
            'date' => $date->toDateString(),
        ]);
        $this->actingAs($agent)
            ->getJson($availabilityRoute)
            ->assertOk()
            ->assertJsonPath('slots.0.time', '09:00')
            ->assertJsonPath('slots.0.available', true)
            ->assertJsonPath('slots.1.time', '10:00')
            ->assertJsonPath('slots.1.available', false)
            ->assertJsonPath('slots.1.reason', 'booked');

        $counterAvailabilityRoute = route('role.agent-appointments.availability', [
            'roleSlug' => 'agent',
            'appointment' => $rescheduleAppointment->id,
            'date' => $date->toDateString(),
            'proposal_id' => $customerRequest->id,
        ]);
        $this->actingAs($agent)
            ->getJson($counterAvailabilityRoute)
            ->assertOk()
            ->assertJsonPath('slots.2.time', '11:00')
            ->assertJsonPath('slots.2.available', true);

        $this->actingAs($agent)
            ->get(route('role.agent-appointments.show', [
                'roleSlug' => 'agent',
                'appointment' => $appointment->id,
            ]))
            ->assertOk()
            ->assertSee('id="appointment-proposed-date"', false)
            ->assertSee('id="appointment-proposed-slots"', false)
            ->assertDontSee('type="datetime-local"', false);

        $this->actingAs($agent)
            ->get(route('role.agent-appointments.show', [
                'roleSlug' => 'agent',
                'appointment' => $rescheduleAppointment->id,
            ]))
            ->assertOk()
            ->assertSee('id="counter-date-'.$customerRequest->id.'"', false)
            ->assertSee('id="counter-slots-'.$customerRequest->id.'"', false)
            ->assertDontSee('type="datetime-local"', false);

        $this->actingAs($agent)
            ->from(route('role.agent-appointments.show', [
                'roleSlug' => 'agent',
                'appointment' => $appointment->id,
            ]))
            ->post(route('role.agent-appointments.proposals.store', [
                'roleSlug' => 'agent',
                'appointment' => $appointment->id,
            ]), [
                'proposed_datetime' => $date->copy()->setTime(9, 30)->format('Y-m-d\TH:i'),
            ])
            ->assertSessionHasErrors('proposed_datetime');

        $this->assertSame(Appointment::STATUS_ASSIGNED, $appointment->fresh()->status);
        $this->assertSame(Appointment::STATUS_CONFIRMED, $rescheduleAppointment->fresh()->status);
    }

    public function test_agent_cannot_propose_a_time_that_conflicts_with_another_assignment(): void
    {
        $admin = $this->createUserWithRole('Admin');
        $customer = $this->createUserWithRole('Customer');
        $agent = $this->createActiveAgent();
        $appointment = $this->createAssignedAppointment(
            $this->createInquiry($customer, 'Requested appointment'),
            $agent,
            $admin
        );
        $conflicting = $this->createAssignedAppointment(
            $this->createInquiry($this->createUserWithRole('Customer'), 'Conflicting appointment'),
            $agent,
            $admin,
            ['scheduled_at' => now()->next(Carbon::MONDAY)->addWeek()->setTime(14, 0)]
        );

        $this->actingAs($agent)
            ->from(route('role.agent-appointments.show', [
                'roleSlug' => 'agent',
                'appointment' => $appointment->id,
            ]))
            ->post(route('role.agent-appointments.proposals.store', [
                'roleSlug' => 'agent',
                'appointment' => $appointment->id,
            ]), [
                'proposed_datetime' => $conflicting->scheduled_at->format('Y-m-d\TH:i'),
            ])
            ->assertSessionHasErrors('proposed_datetime');

        $this->assertDatabaseCount('appointment_proposals', 0);
        $this->assertSame(Appointment::STATUS_PENDING, $appointment->fresh()->status);
    }

    public function test_agent_can_propose_a_time_that_overlaps_a_rejected_appointment(): void
    {
        $admin = $this->createUserWithRole('Admin');
        $customer = $this->createUserWithRole('Customer');
        $agent = $this->createActiveAgent();
        $appointment = $this->createAssignedAppointment(
            $this->createInquiry($customer, 'Requested appointment'),
            $agent,
            $admin
        );
        $rejectedAppointment = $this->createAssignedAppointment(
            $this->createInquiry($this->createUserWithRole('Customer'), 'Rejected appointment'),
            $agent,
            $admin,
            [
                'scheduled_at' => now()->next(Carbon::MONDAY)->addWeek()->setTime(14, 0),
                'status' => Appointment::STATUS_REJECTED,
            ]
        );
        $rejectedAssignment = $rejectedAppointment->activeAssignment;

        $this->actingAs($agent)
            ->post(route('role.agent-appointments.proposals.store', [
                'roleSlug' => 'agent',
                'appointment' => $appointment->id,
            ]), [
                'proposed_datetime' => $rejectedAppointment->scheduled_at->format('Y-m-d\TH:i'),
            ])
            ->assertRedirect(route('role.agent-appointments.show', [
                'roleSlug' => 'agent',
                'appointment' => $appointment->id,
            ]))
            ->assertSessionHas('status', 'Alternative appointment time sent to the Customer.');

        $this->assertDatabaseHas('appointment_proposals', [
            'appointment_id' => $appointment->id,
            'status' => 'pending',
        ]);
        $this->assertSame(Appointment::STATUS_REJECTED, $rejectedAppointment->fresh()->status);
        $this->assertSame(
            $rejectedAppointment->scheduled_at->timestamp,
            $rejectedAppointment->fresh()->scheduled_at->timestamp
        );
        $this->assertSame($agent->id, $rejectedAssignment->fresh()->agent_id);
        $this->assertSame($admin->id, $rejectedAssignment->fresh()->assigned_by);
        $this->assertNull($rejectedAssignment->fresh()->unassigned_at);
    }

    public function test_only_the_currently_assigned_agent_can_reject_or_propose_an_alternative(): void
    {
        $admin = $this->createUserWithRole('Admin');
        $customer = $this->createUserWithRole('Customer');
        $assignedAgent = $this->createActiveAgent();
        $otherAgent = $this->createActiveAgent();
        $appointment = $this->createAssignedAppointment(
            $this->createInquiry($customer),
            $assignedAgent,
            $admin
        );

        $this->actingAs($otherAgent)
            ->post(route('role.agent-appointments.reject', [
                'roleSlug' => 'agent',
                'appointment' => $appointment->id,
            ]), ['reason' => 'Not my appointment.'])
            ->assertForbidden();

        $appointment->activeAssignment->update(['unassigned_at' => now()]);

        $this->actingAs($assignedAgent)
            ->post(route('role.agent-appointments.proposals.store', [
                'roleSlug' => 'agent',
                'appointment' => $appointment->id,
            ]), [
                'proposed_datetime' => now()->next(Carbon::MONDAY)->addWeek()->setTime(14, 0)->format('Y-m-d\TH:i'),
            ])
            ->assertForbidden();

        $this->assertSame(Appointment::STATUS_PENDING, $appointment->fresh()->status);
        $this->assertDatabaseCount('appointment_proposals', 0);
    }

    public function test_assigned_agent_can_accept_a_customer_reschedule_request(): void
    {
        $admin = $this->createUserWithRole('Admin');
        $customer = $this->createUserWithRole('Customer');
        $agent = $this->createActiveAgent();
        $appointment = $this->createAssignedAppointment(
            $this->createInquiry($customer),
            $agent,
            $admin,
            ['status' => Appointment::STATUS_CONFIRMED]
        );
        $assignment = $appointment->activeAssignment;
        $originalSchedule = $appointment->scheduled_at->copy();
        $requestedAt = now()->addDays(7)->setTime(15, 0, 0);
        $proposal = $this->createCustomerRescheduleProposal(
            $appointment,
            $customer,
            $requestedAt,
            'The Customer needs a different day.'
        );
        $adminRole = $admin->roles()->where('name', 'Admin')->firstOrFail();
        $adminResponse = $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->get(route('role.appointments.show', [
                'roleSlug' => 'admin',
                'appointment' => $appointment->id,
            ]))
            ->assertOk()
            ->assertSee('Request Reschedule');
        $this->assertMatchesRegularExpression(
            '/Current Status<\/dt>\s*<dd[^>]*>Request Reschedule<\/dd>/',
            $adminResponse->getContent()
        );
        $agentRole = $agent->roles()->where('name', 'Agent')->firstOrFail();
        $this->get(route('role.appointments.index', ['roleSlug' => 'admin']))
            ->assertOk()
            ->assertSee('Request Reschedule');
        $this->actingAs($agent)
            ->withSession(['active_role_id' => $agentRole->id])
            ->get(route('role.agent-appointments.index', ['roleSlug' => 'agent']))
            ->assertOk()
            ->assertSee('Request Reschedule');
        $customerRole = $customer->roles()->where('name', 'Customer')->firstOrFail();
        $this->actingAs($customer)
            ->withSession(['active_role_id' => $customerRole->id])
            ->get(route('role.customer-appointments.index', ['roleSlug' => 'customer']))
            ->assertOk()
            ->assertSee('Request Reschedule');

        $route = route('role.agent-appointments.customer-reschedule-requests.respond', [
            'roleSlug' => 'agent',
            'appointment' => $appointment->id,
            'proposal' => $proposal->id,
        ]);
        $showRoute = route('role.agent-appointments.show', [
            'roleSlug' => 'agent',
            'appointment' => $appointment->id,
        ]);

        $response = $this->actingAs($agent)
            ->withSession(['active_role_id' => $agentRole->id])
            ->get($showRoute)
            ->assertOk();

        $response
            ->assertSeeInOrder(['Appointment Information', 'Status', 'Request Reschedule'])
            ->assertSee('Approve Requested Time')
            ->assertSee('Reject Request')
            ->assertSee('Send Counter-proposal')
            ->assertSee('aria-haspopup="dialog"', false)
            ->assertSee('agent-decline-request-modal-'.$proposal->id, false)
            ->assertSee('agent-counter-proposal-modal-'.$proposal->id, false)
            ->assertSee('Request Reschedule')
            ->assertDontSee('Current status:');
        $this->assertSame(Appointment::STATUS_CONFIRMED, $appointment->fresh()->status);

        $this->actingAs($agent)
            ->withSession(['active_role_id' => $agentRole->id])
            ->post($route, ['decision' => 'accepted'])
            ->assertRedirect($showRoute)
            ->assertSessionHas('status', 'Customer reschedule request approved.');

        $this->assertSame(Appointment::STATUS_RESCHEDULED, $appointment->fresh()->status);
        $this->assertSame($requestedAt->timestamp, $appointment->fresh()->scheduled_at->timestamp);
        $this->assertSame(1, Appointment::query()->whereKey($appointment->id)->count());
        $this->assertSame(AppointmentProposal::STATUS_APPROVED, $proposal->fresh()->status);
        $this->assertSame($agent->id, $assignment->fresh()->agent_id);
        $this->assertNull($assignment->fresh()->unassigned_at);
        $this->assertDatabaseHas('appointment_history', [
            'appointment_id' => $appointment->id,
            'changed_by' => $agent->id,
            'previous_status' => Appointment::STATUS_CONFIRMED,
            'new_status' => Appointment::STATUS_RESCHEDULED,
            'previous_scheduled_at' => $originalSchedule->format('Y-m-d H:i:s'),
            'new_scheduled_at' => $requestedAt->format('Y-m-d H:i:s'),
        ]);
        $this->assertStringContainsString(
            'The Customer needs a different day.',
            AppointmentHistory::query()->where('appointment_id', $appointment->id)->sole()->remarks
        );
        $this->assertDatabaseHas('notifications', [
            'user_id' => $customer->id,
            'type' => 'appointment.reschedule_accepted',
        ]);

        $this->flushSession();
        $this->asRole(
            $customer,
            $customer->roles()->where('name', 'Customer')->firstOrFail()
        );
        $this->get(route('role.customer-appointments.show', [
                'roleSlug' => 'customer',
                'appointment' => $appointment->id,
            ]))
            ->assertOk()
            ->assertSee('Reschedule Requests')
            ->assertSee('Approved')
            ->assertSee($requestedAt->format('l, M j, Y \a\t g:i A'));
    }

    public function test_assigned_agent_can_decline_a_customer_reschedule_request_with_a_reason(): void
    {
        $admin = $this->createUserWithRole('Admin');
        $customer = $this->createUserWithRole('Customer');
        $agent = $this->createActiveAgent();
        $appointment = $this->createAssignedAppointment(
            $this->createInquiry($customer),
            $agent,
            $admin,
            ['status' => Appointment::STATUS_CONFIRMED]
        );
        $assignment = $appointment->activeAssignment;
        $originalSchedule = $appointment->scheduled_at->copy();
        $proposal = $this->createCustomerRescheduleProposal(
            $appointment,
            $customer,
            now()->addDays(8)->setTime(15, 0, 0),
            'Customer requested this time.'
        );
        $route = route('role.agent-appointments.customer-reschedule-requests.respond', [
            'roleSlug' => 'agent',
            'appointment' => $appointment->id,
            'proposal' => $proposal->id,
        ]);
        $showRoute = route('role.agent-appointments.show', [
            'roleSlug' => 'agent',
            'appointment' => $appointment->id,
        ]);

        $this->actingAs($agent)
            ->from($showRoute)
            ->post($route, [
                'decision' => 'declined',
                'reason' => '   ',
                'proposal_response_form' => 'decline-'.$proposal->id,
            ])
            ->assertRedirect($showRoute)
            ->assertSessionHasErrors('reason');

        $this->actingAs($agent)
            ->get($showRoute)
            ->assertOk()
            ->assertSee('agent-decline-request-modal-'.$proposal->id, false)
            ->assertSee("document.getElementById('agent-decline-request-modal-".$proposal->id."').showModal()", false)
            ->assertSee('Please correct the following errors:');

        $this->actingAs($agent)
            ->post($route, [
                'decision' => 'declined',
                'reason' => 'The requested time is unavailable.',
            ])
            ->assertRedirect($showRoute)
            ->assertSessionHas('status', 'Customer reschedule request rejected.');

        $this->assertSame(AppointmentProposal::STATUS_REJECTED, $proposal->fresh()->status);
        $this->assertSame('The requested time is unavailable.', $proposal->fresh()->response_reason);
        $this->assertSame(Appointment::STATUS_CONFIRMED, $appointment->fresh()->status);
        $this->assertSame($originalSchedule->timestamp, $appointment->fresh()->scheduled_at->timestamp);
        $this->assertSame($agent->id, $assignment->fresh()->agent_id);
        $this->assertNull($assignment->fresh()->unassigned_at);
        $history = AppointmentHistory::query()->where('appointment_id', $appointment->id)->sole();
        $this->assertSame($agent->id, $history->changed_by);
        $this->assertSame($originalSchedule->timestamp, $history->previous_scheduled_at->timestamp);
        $this->assertSame($originalSchedule->timestamp, $history->new_scheduled_at->timestamp);
        $this->assertStringContainsString('Customer requested this time.', $history->remarks);
        $this->assertStringContainsString('The requested time is unavailable.', $history->remarks);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $customer->id,
            'type' => 'appointment.reschedule_declined',
        ]);

        $this->flushSession();
        $this->asRole(
            $customer,
            $customer->roles()->where('name', 'Customer')->firstOrFail()
        );
        $this->get(route('role.customer-appointments.show', [
                'roleSlug' => 'customer',
                'appointment' => $appointment->id,
            ]))
            ->assertOk()
            ->assertSee('Reschedule Requests')
            ->assertSee('Rejected')
            ->assertSee('Agent response reason:')
            ->assertSee('The requested time is unavailable.');

        $this->flushSession();
        $this->asRole($agent, $agent->roles()->where('name', 'Agent')->firstOrFail());
        $this->from($showRoute)
            ->post($route, [
                'decision' => 'declined',
                'reason' => 'Trying to decline again.',
            ])
            ->assertSessionHasErrors('decision');

        $this->assertDatabaseCount('appointment_history', 1);
        $this->assertDatabaseCount('notifications', 1);
    }

    public function test_assigned_agent_can_counter_a_customer_request_without_changing_the_appointment(): void
    {
        $admin = $this->createUserWithRole('Admin');
        $customer = $this->createUserWithRole('Customer');
        $agent = $this->createActiveAgent();
        $appointment = $this->createAssignedAppointment(
            $this->createInquiry($customer),
            $agent,
            $admin,
            ['status' => Appointment::STATUS_CONFIRMED]
        );
        $assignment = $appointment->activeAssignment;
        $originalSchedule = $appointment->scheduled_at->copy();
        $requestedAt = now()->addDays(8)->setTime(15, 0, 0);
        $counterAt = now()->next(Carbon::MONDAY)->addWeek()->setTime(11, 0, 0);
        $customerProposal = $this->createCustomerRescheduleProposal(
            $appointment,
            $customer,
            $requestedAt,
            'Customer original reason.'
        );
        $route = route('role.agent-appointments.customer-reschedule-requests.respond', [
            'roleSlug' => 'agent',
            'appointment' => $appointment->id,
            'proposal' => $customerProposal->id,
        ]);
        $showRoute = route('role.agent-appointments.show', [
            'roleSlug' => 'agent',
            'appointment' => $appointment->id,
        ]);

        $this->actingAs($agent)
            ->post($route, [
                'decision' => 'countered',
                'counter_datetime' => $counterAt->format('Y-m-d\TH:i'),
                'reason' => 'This time works better for the viewing.',
            ])
            ->assertRedirect($showRoute)
            ->assertSessionHas('status', 'Counter-proposal sent to the Customer.');

        $counterProposal = AppointmentProposal::query()
            ->where('appointment_id', $appointment->id)
            ->where('direction', AppointmentProposal::DIRECTION_AGENT)
            ->sole();
        $this->assertSame(AppointmentProposal::STATUS_REJECTED, $customerProposal->fresh()->status);
        $this->assertSame('This time works better for the viewing.', $customerProposal->fresh()->response_reason);
        $this->assertSame(AppointmentProposal::STATUS_PENDING, $counterProposal->status);
        $this->assertSame(AppointmentProposal::DIRECTION_AGENT, $counterProposal->direction);
        $this->assertSame($agent->id, $counterProposal->proposed_by);
        $this->assertSame('Customer original reason.', $customerProposal->fresh()->message);
        $this->assertSame('This time works better for the viewing.', $counterProposal->message);
        $this->assertSame($counterAt->timestamp, $counterProposal->proposed_datetime->timestamp);
        $this->assertSame(Appointment::STATUS_CONFIRMED, $appointment->fresh()->status);
        $this->assertSame($originalSchedule->timestamp, $appointment->fresh()->scheduled_at->timestamp);
        $this->assertSame($agent->id, $assignment->fresh()->agent_id);
        $this->assertNull($assignment->fresh()->unassigned_at);
        $this->assertTrue($appointment->fresh()->pendingProposal->is($counterProposal));
        $history = AppointmentHistory::query()->where('appointment_id', $appointment->id)->sole();
        $this->assertSame($agent->id, $history->changed_by);
        $this->assertStringContainsString($requestedAt->format('M j, Y g:i A'), $history->remarks);
        $this->assertStringContainsString($counterAt->format('M j, Y g:i A'), $history->remarks);
        $this->assertStringContainsString('Customer original reason.', $history->remarks);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $customer->id,
            'type' => 'appointment.reschedule_counter_proposed',
        ]);

        $this->actingAs($agent)
            ->get($showRoute)
            ->assertOk()
            ->assertSee('Requested by the Customer')
            ->assertSee('Proposed by '.$agent->name)
            ->assertDontSee('Approve Requested Time');
    }

    public function test_customer_reschedule_review_rejects_other_agents_wrong_direction_and_stale_requests(): void
    {
        $admin = $this->createUserWithRole('Admin');
        $customer = $this->createUserWithRole('Customer');
        $agent = $this->createActiveAgent();
        $otherAgent = $this->createActiveAgent();
        $appointment = $this->createAssignedAppointment(
            $this->createInquiry($customer),
            $agent,
            $admin,
            ['status' => Appointment::STATUS_CONFIRMED]
        );
        $customerProposal = $this->createCustomerRescheduleProposal(
            $appointment,
            $customer,
            now()->addDays(7),
            'Customer requested time.'
        );
        $route = route('role.agent-appointments.customer-reschedule-requests.respond', [
            'roleSlug' => 'agent',
            'appointment' => $appointment->id,
            'proposal' => $customerProposal->id,
        ]);

        $this->actingAs($otherAgent)
            ->post($route, ['decision' => 'accepted'])
            ->assertNotFound();

        $agentProposal = AppointmentProposal::query()->create([
            'appointment_id' => $appointment->id,
            'direction' => AppointmentProposal::DIRECTION_AGENT,
            'proposed_by' => $agent->id,
            'proposed_datetime' => now()->addDays(8),
            'status' => AppointmentProposal::STATUS_PENDING,
        ]);
        $wrongDirectionRoute = route('role.agent-appointments.customer-reschedule-requests.respond', [
            'roleSlug' => 'agent',
            'appointment' => $appointment->id,
            'proposal' => $agentProposal->id,
        ]);
        $this->actingAs($agent)
            ->post($wrongDirectionRoute, ['decision' => 'accepted'])
            ->assertNotFound();

        $this->actingAs($agent)
            ->from(route('role.agent-appointments.show', [
                'roleSlug' => 'agent',
                'appointment' => $appointment->id,
            ]))
            ->post($route, ['decision' => 'accepted'])
            ->assertSessionHasErrors('decision');

        $this->assertSame(AppointmentProposal::STATUS_PENDING, $customerProposal->fresh()->status);

        $agentProposal->update(['status' => AppointmentProposal::STATUS_DECLINED]);
        foreach ([
            Appointment::STATUS_CANCELLED,
            Appointment::STATUS_COMPLETED,
            Appointment::STATUS_REJECTED,
        ] as $status) {
            $staleAppointment = $this->createAssignedAppointment(
                $this->createInquiry($customer),
                $agent,
                $admin,
                ['status' => $status]
            );
            $staleProposal = $this->createCustomerRescheduleProposal(
                $staleAppointment,
                $customer,
                now()->addDays(9),
                'This request should be stale.'
            );
            $staleRoute = route('role.agent-appointments.customer-reschedule-requests.respond', [
                'roleSlug' => 'agent',
                'appointment' => $staleAppointment->id,
                'proposal' => $staleProposal->id,
            ]);

            $this->actingAs($agent)
                ->from(route('role.agent-appointments.show', [
                    'roleSlug' => 'agent',
                    'appointment' => $staleAppointment->id,
                ]))
                ->post($staleRoute, ['decision' => 'accepted'])
                ->assertSessionHasErrors('decision');

            $this->assertSame(AppointmentProposal::STATUS_PENDING, $staleProposal->fresh()->status);
            $this->assertSame($status, $staleAppointment->fresh()->status);
        }

        $this->assertDatabaseCount('appointment_history', 0);
        $this->assertDatabaseCount('notifications', 0);
    }

    public function test_accepting_or_countering_customer_request_rechecks_agent_schedule_conflicts(): void
    {
        $admin = $this->createUserWithRole('Admin');
        $customer = $this->createUserWithRole('Customer');
        $agent = $this->createActiveAgent();
        $appointment = $this->createAssignedAppointment(
            $this->createInquiry($customer),
            $agent,
            $admin,
            ['status' => Appointment::STATUS_CONFIRMED]
        );
        $conflictingAppointment = $this->createAssignedAppointment(
            $this->createInquiry($this->createUserWithRole('Customer')),
            $agent,
            $admin,
            [
                'status' => Appointment::STATUS_CONFIRMED,
                'scheduled_at' => now()->addDays(7)->setTime(15, 0, 0),
            ]
        );
        $proposal = $this->createCustomerRescheduleProposal(
            $appointment,
            $customer,
            $conflictingAppointment->scheduled_at,
            'Customer requested a conflicted time.'
        );
        $route = route('role.agent-appointments.customer-reschedule-requests.respond', [
            'roleSlug' => 'agent',
            'appointment' => $appointment->id,
            'proposal' => $proposal->id,
        ]);
        $showRoute = route('role.agent-appointments.show', [
            'roleSlug' => 'agent',
            'appointment' => $appointment->id,
        ]);
        $originalSchedule = $appointment->scheduled_at->copy();

        $this->actingAs($agent)
            ->from($showRoute)
            ->post($route, ['decision' => 'accepted'])
            ->assertSessionHasErrors('decision');

        $this->actingAs($agent)
            ->from($showRoute)
            ->post($route, [
                'decision' => 'countered',
                'counter_datetime' => $conflictingAppointment->scheduled_at->format('Y-m-d\TH:i'),
                'reason' => 'Another option.',
            ])
            ->assertSessionHasErrors('counter_datetime');

        $this->assertSame(AppointmentProposal::STATUS_PENDING, $proposal->fresh()->status);
        $this->assertSame(Appointment::STATUS_CONFIRMED, $appointment->fresh()->status);
        $this->assertSame($originalSchedule->timestamp, $appointment->fresh()->scheduled_at->timestamp);
        $this->assertDatabaseCount('appointment_proposals', 1);
        $this->assertDatabaseCount('appointment_history', 0);
        $this->assertDatabaseCount('notifications', 0);
    }

    private function createAssignedAppointment(
        Inquiry $inquiry,
        User $agent,
        User $admin,
        array $attributes = []
    ): Appointment {
        $appointment = Appointment::create(array_replace([
            'inquiry_id' => $inquiry->id,
            'appointment_type' => 'property_viewing',
            'scheduled_at' => now()->addDays(2)->setTime(10, 0),
            'duration_minutes' => 60,
            'status' => 'pending',
            'location' => 'Main entrance',
            'created_by' => $admin->id,
        ], $attributes));

        AppointmentAssignment::create([
            'appointment_id' => $appointment->id,
            'agent_id' => $agent->id,
            'assigned_by' => $admin->id,
            'assigned_at' => now(),
        ]);

        return $appointment;
    }

    private function createCustomerRescheduleProposal(
        Appointment $appointment,
        User $customer,
        \Illuminate\Support\Carbon $requestedAt,
        string $reason
    ): AppointmentProposal {
        return AppointmentProposal::query()->create([
            'appointment_id' => $appointment->id,
            'direction' => AppointmentProposal::DIRECTION_CUSTOMER,
            'proposed_by' => $customer->id,
            'proposed_datetime' => $requestedAt,
            'message' => $reason,
            'status' => AppointmentProposal::STATUS_PENDING,
        ]);
    }

    private function appointmentUpdatePayload(Appointment $appointment, array $overrides = []): array
    {
        $scheduledAt = $overrides['scheduled_at']
            ?? $appointment->scheduled_at?->format('Y-m-d\TH:i');
        $scheduleChanged = $appointment->scheduled_at?->format('Y-m-d\TH:i') !== $scheduledAt;

        return array_replace([
            'appointment_type' => $appointment->appointment_type,
            'scheduled_at' => $appointment->scheduled_at?->format('Y-m-d\TH:i'),
            'duration_minutes' => $appointment->duration_minutes ?? 60,
            'location' => $appointment->location ?? 'Main entrance',
            'notes' => $appointment->notes,
            'reason' => $scheduleChanged ? 'Schedule update test reason.' : '',
        ], $overrides);
    }

    private function createUserWithRole(string $roleName, array $attributes = []): User
    {
        $role = Role::query()->firstOrCreate([
            'name' => $roleName,
            'guard_name' => 'web',
        ]);

        $user = User::factory()->create($attributes);
        $user->assignRole($role);

        if ($roleName === 'Admin') {
            $user->givePermissionTo(Permission::query()->firstOrCreate([
                'name' => 'manage appointments',
                'guard_name' => 'web',
            ]));
        }

        return $user;
    }

    private function asRole(User $user, Role $role): void
    {
        $this->actingAs($user)->withSession(['active_role_id' => $role->id]);
        request()->attributes->remove('activeRole');
        request()->attributes->remove('availableRoles');
    }

    private function createActiveAgent(): User
    {
        $agent = $this->createUserWithRole('Agent');
        $agent->forceFill(['is_active' => true])->save();

        return $agent;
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

    private function appointmentPayload(Inquiry $inquiry, array $overrides = []): array
    {
        return array_replace([
            'inquiry_id' => $inquiry->id,
            'appointment_type' => 'property_viewing',
            'scheduled_at' => now()->addDay()->setTime(14, 30)->format('Y-m-d\TH:i'),
            'duration_minutes' => 60,
            'location' => 'Main entrance',
            'notes' => 'Customer instructions.',
        ], $overrides);
    }

    private function createInquiry(User $customer): Inquiry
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
            'property_code' => 'APT-'.Str::upper($suffix),
            'title' => 'Appointment Residence '.$suffix,
            'slug' => 'appointment-residence-'.$suffix,
            'description' => 'An appointment test residence.',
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
            'subject' => 'Appointment inquiry '.$suffix,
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
            'address_line' => 'Appointment Avenue '.$suffix,
        ]);
    }
}
