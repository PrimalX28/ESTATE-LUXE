<?php

namespace Tests\Feature;

use App\Models\Address;
use App\Models\Appointment;
use App\Models\AppointmentAssignment;
use App\Models\Country;
use App\Models\Deal;
use App\Models\District;
use App\Models\Inquiry;
use App\Models\InquiryAssignment;
use App\Models\Media;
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
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class AgentDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_agent_dashboard_shows_only_inquiries_with_its_active_assignment(): void
    {
        $agent = $this->createAgent('Assigned Inquiry Agent');
        $otherAgent = $this->createAgent('Other Inquiry Agent');
        $customer = User::factory()->create();

        $assignedInquiry = $this->createInquiry($customer, 'Assigned Inquiry Residence');
        $otherInquiry = $this->createInquiry($customer, 'Other Agent Inquiry Residence');
        $unassignedInquiry = $this->createInquiry($customer, 'Unassigned Inquiry Residence');

        $this->assignInquiry($assignedInquiry, $agent);
        $this->assignInquiry($otherInquiry, $otherAgent);
        $this->assignInquiry($unassignedInquiry, $agent, false);

        $response = $this->dashboardAs($agent);

        $response->assertOk()
            ->assertSee('Assigned Inquiry Residence')
            ->assertSee($assignedInquiry->created_at->format('M j, Y'))
            ->assertSee('href="'.route('role.inquiries.show', ['roleSlug' => 'agent', 'id' => $assignedInquiry->id]).'"', false)
            ->assertDontSee('Other Agent Inquiry Residence')
            ->assertDontSee('Unassigned Inquiry Residence')
            ->assertViewHas('agentInquiryStatistics', function (array $statistics): bool {
                return $statistics['total_inquiries'] === 1
                    && $statistics['new_inquiries'] === 1
                    && $statistics['closed_inquiries'] === 0;
            })
            ->assertViewHas('recentAgentInquiries', function ($inquiries) use ($assignedInquiry): bool {
                return $inquiries->count() === 1
                    && $inquiries->first()->is($assignedInquiry);
            });

        preg_match(
            '/<section aria-label="Assigned inquiry statistics"[^>]*>(.*?)<\/section>/s',
            $response->getContent(),
            $inquirySummary
        );
        $this->assertArrayHasKey(1, $inquirySummary);
        $this->assertSame(2, substr_count($inquirySummary[1], 'data-kpi-card="metric"'));
        $this->assertStringNotContainsString('In Progress', $inquirySummary[1]);
        $this->assertStringNotContainsString('Closed', $inquirySummary[1]);
    }

    public function test_agent_can_create_appointment_for_an_assigned_inquiry(): void
    {
        $agent = $this->createAgent('Appointment Inquiry Agent');
        $customer = User::factory()->create();
        $inquiry = $this->createInquiry($customer, 'Appointment Inquiry Residence');
        $this->assignInquiry($inquiry, $agent);
        $roleId = $agent->roles()->where('roles.name', 'Agent')->value('roles.id');

        $this->actingAs($agent)->withSession(['active_role_id' => $roleId])
            ->get(route('role.inquiries.index', ['roleSlug' => 'agent']))
            ->assertOk()
            ->assertDontSee('<th scope="col" class="py-3 px-3">Appointment</th>', false)
            ->assertSee('id="drawer-make-appointment-btn"', false)
            ->assertSee('makeAppointmentButton.href = agentAppointmentCreateUrl.replace(', false);

        $this->get(route('role.agent-appointments.inquiries.create', [
            'roleSlug' => 'agent',
            'inquiry' => $inquiry->id,
        ]))
            ->assertOk()
            ->assertSee('Appointment Inquiry Residence')
            ->assertSee('Create Appointment')
            ->assertSee('id="appointment-time-slots"', false)
            ->assertSee('Available appointment times')
            ->assertDontSee('Appointment type');

        $response = $this->post(route('role.agent-appointments.inquiries.store', [
            'roleSlug' => 'agent',
            'inquiry' => $inquiry->id,
        ]), [
            'scheduled_at' => now()->next(Carbon::MONDAY)->setTime(9, 0)->format('Y-m-d\TH:i'),
            'duration_minutes' => 60,
            'location' => 'At agency office',
            'notes' => 'Discuss the property viewing.',
        ]);

        $appointment = Appointment::query()
            ->where('inquiry_id', $inquiry->id)
            ->firstOrFail();

        $response->assertRedirect(route('role.agent-appointments.show', [
            'roleSlug' => 'agent',
            'appointment' => $appointment->id,
        ]));
        $this->assertSame(Appointment::STATUS_CONFIRMED, $appointment->status);
        $this->assertSame('property_viewing', $appointment->appointment_type);
        $this->assertSame($customer->id, $appointment->customer_id);
        $this->assertNull($appointment->property_id);
        $this->assertDatabaseHas('appointment_history', [
            'appointment_id' => $appointment->id,
            'previous_status' => null,
            'new_status' => Appointment::STATUS_CONFIRMED,
        ]);
        $this->assertDatabaseHas('appointment_assignments', [
            'appointment_id' => $appointment->id,
            'agent_id' => $agent->id,
            'unassigned_at' => null,
        ]);
    }

    public function test_agent_appointment_slots_respect_duration_weekdays_and_existing_schedule(): void
    {
        $agent = $this->createAgent('Scheduled Appointment Agent');
        $customer = User::factory()->create();
        $inquiry = $this->createInquiry($customer, 'New Appointment Residence');
        $otherInquiry = $this->createInquiry($customer, 'Existing Appointment Residence');
        $this->assignInquiry($inquiry, $agent);
        $this->assignInquiry($otherInquiry, $agent);
        $existingAppointment = $this->createAppointment($otherInquiry, $agent);
        $viewingDate = now()->next(Carbon::MONDAY)->setTime(10, 30);
        $existingAppointment->update([
            'scheduled_at' => $viewingDate->copy()->setTime(14, 0),
            'duration_minutes' => 60,
        ]);
        $roleId = $agent->roles()->where('roles.name', 'Agent')->value('roles.id');

        $this->travelTo($viewingDate, function () use ($agent, $inquiry, $viewingDate, $roleId): void {
            $this->actingAs($agent)->withSession(['active_role_id' => $roleId])
                ->get(route('role.agent-appointments.inquiries.availability', [
                    'roleSlug' => 'agent',
                    'inquiry' => $inquiry->id,
                    'date' => $viewingDate->toDateString(),
                    'duration_minutes' => 120,
                ]))
                ->assertOk()
                ->assertJsonCount(7, 'slots')
                ->assertJsonPath('slots.0.time', '09:00')
                ->assertJsonPath('slots.0.available', false)
                ->assertJsonPath('slots.0.reason', 'past')
                ->assertJsonPath('slots.5.time', '14:00')
                ->assertJsonPath('slots.5.available', false)
                ->assertJsonPath('slots.5.reason', 'booked')
                ->assertJsonPath('slots.6.time', '15:00')
                ->assertJsonPath('slots.6.available', true)
                ->assertJsonPath('slots.6.label', '3:00 PM - 5:00 PM');

            $this->get(route('role.agent-appointments.inquiries.availability', [
                'roleSlug' => 'agent',
                'inquiry' => $inquiry->id,
                'date' => $viewingDate->copy()->next(Carbon::SUNDAY)->toDateString(),
                'duration_minutes' => 120,
            ]))
                ->assertOk()
                ->assertJsonCount(0, 'slots');

            $this->post(route('role.agent-appointments.inquiries.store', [
                'roleSlug' => 'agent',
                'inquiry' => $inquiry->id,
            ]), [
                'scheduled_at' => $viewingDate->copy()->setTime(14, 0)->format('Y-m-d\TH:i'),
                'duration_minutes' => 60,
                'location' => 'At agency office',
            ])->assertSessionHasErrors('scheduled_at');

            $this->post(route('role.agent-appointments.inquiries.store', [
                'roleSlug' => 'agent',
                'inquiry' => $inquiry->id,
            ]), [
                'scheduled_at' => $viewingDate->copy()->setTime(16, 0)->format('Y-m-d\TH:i'),
                'duration_minutes' => 120,
                'location' => 'At agency office',
            ])->assertSessionHasErrors('scheduled_at');
        });
    }

    public function test_agent_schedule_is_read_only_scoped_and_uses_a_rolling_seven_day_window(): void
    {
        $agent = $this->createAgent('Schedule Owner Agent');
        $otherAgent = $this->createAgent('Other Schedule Agent');
        $customer = User::factory()->create(['name' => 'Schedule Customer']);
        $otherCustomer = User::factory()->create(['name' => 'Private Schedule Customer']);
        $inquiry = $this->createInquiry($customer, 'Schedule Property Residence');
        $otherInquiry = $this->createInquiry($otherCustomer, 'Private Schedule Residence');
        $this->assignInquiry($inquiry, $agent);
        $this->assignInquiry($otherInquiry, $otherAgent);

        $appointment = $this->createAppointment($inquiry, $agent);
        $appointment->update([
            'scheduled_at' => Carbon::parse('2026-12-24 09:51'),
            'duration_minutes' => 60,
            'status' => Appointment::STATUS_CONFIRMED,
        ]);
        $overlappingCustomer = User::factory()->create(['name' => 'Overlapping Schedule Customer']);
        $overlappingInquiry = $this->createInquiry(
            $overlappingCustomer,
            'Overlapping Schedule Property Residence'
        );
        $this->assignInquiry($overlappingInquiry, $agent);
        $overlappingAppointment = $this->createAppointment($overlappingInquiry, $agent);
        $overlappingAppointment->update([
            'scheduled_at' => Carbon::parse('2026-12-24 10:00'),
            'duration_minutes' => 60,
            'status' => Appointment::STATUS_ASSIGNED,
        ]);
        $otherAppointment = $this->createAppointment($otherInquiry, $otherAgent);
        $otherAppointment->update([
            'scheduled_at' => Carbon::parse('2026-12-24 11:00'),
            'duration_minutes' => 60,
        ]);

        $roleId = $agent->roles()->where('roles.name', 'Agent')->value('roles.id');
        $firstWindowDay = Carbon::parse('2026-12-23 10:30');

        $this->travelTo($firstWindowDay, function () use ($agent, $roleId): void {
            $this->actingAs($agent)->withSession(['active_role_id' => $roleId])
                ->get(route('role.agent-schedule', ['roleSlug' => 'agent']))
                ->assertOk()
                ->assertSee('My Schedule')
                ->assertSee('Dec 23, 2026')
                ->assertSee('Dec 29, 2026')
                ->assertDontSee('Sunday, December 27')
                ->assertSee('Schedule Customer')
                ->assertSee('Overlapping Schedule Customer')
                ->assertSee('Schedule Property Residence')
                ->assertSee('Overlapping Schedule Property Residence')
                ->assertSee('9:51 AM–10:51 AM')
                ->assertSee('10:00 AM–11:00 AM')
                ->assertSee('Confirmed')
                ->assertSee('Assigned')
                ->assertSee('Today')
                ->assertSee('data-is-today="true"', false)
                ->assertSee('aria-label="Schedule dates"', false)
                ->assertSee('data-testid="schedule-date-button"', false)
                ->assertSee('data-date="2026-12-23"', false)
                ->assertSee('data-date="2026-12-24"', false)
                ->assertSee('data-summary="total-appointments"', false)
                ->assertSee('data-summary="confirmed-appointments"', false)
                ->assertSee('data-summary="booked-time-slots"', false)
                ->assertSee('data-summary="available-time-slots"', false)
                ->assertSee('data-testid="booked-slot-appointment"', false)
                ->assertSee('data-slot-status="unavailable"', false)
                ->assertSee('data-slot-status="booked"', false)
                ->assertSee('data-slot-status="available"', false)
                ->assertViewHas('schedule', static fn (array $schedule): bool =>
                    $schedule['summary']['total_appointments'] === 2
                    && $schedule['summary']['confirmed_appointments'] === 1
                    && $schedule['summary']['booked_time_slots'] === 2
                    && $schedule['summary']['available_time_slots'] === 44
                )
                ->assertDontSee('Private Schedule Customer')
                ->assertDontSee('Private Schedule Residence')
                ->assertDontSee('Create Appointment')
                ->assertDontSee('name="scheduled_at"', false)
                ->assertSee(
                    'href="'.route('role.agent-schedule', ['roleSlug' => 'agent']).'"',
                    false
                );
        });

        $this->travelTo(Carbon::parse('2026-12-24 08:00'), function () use ($agent, $roleId): void {
            $this->actingAs($agent)->withSession(['active_role_id' => $roleId])
                ->get(route('role.agent-schedule', ['roleSlug' => 'agent']))
                ->assertOk()
                ->assertSee('Dec 24, 2026')
                ->assertSee('Dec 30, 2026')
                ->assertDontSee('Sunday, December 27');
        });
    }

    public function test_agent_cannot_create_appointment_for_another_agents_inquiry(): void
    {
        $agent = $this->createAgent('Unauthorized Appointment Agent');
        $otherAgent = $this->createAgent('Inquiry Owner Agent');
        $customer = User::factory()->create();
        $inquiry = $this->createInquiry($customer, 'Restricted Appointment Residence');
        $this->assignInquiry($inquiry, $otherAgent);
        $roleId = $agent->roles()->where('roles.name', 'Agent')->value('roles.id');

        $this->actingAs($agent)->withSession(['active_role_id' => $roleId])
            ->get(route('role.agent-appointments.inquiries.create', [
                'roleSlug' => 'agent',
                'inquiry' => $inquiry->id,
            ]))
            ->assertNotFound();
    }

    public function test_agent_dashboard_deals_follow_persisted_agent_ownership_after_inquiry_reassignment(): void
    {
        $agent = $this->createAgent('Assigned Deal Agent');
        $otherAgent = $this->createAgent('Other Deal Agent');
        $customer = User::factory()->create();

        $pendingInquiry = $this->createInquiry($customer, 'Assigned Pending Deal Residence');
        $completedInquiry = $this->createInquiry($customer, 'Assigned Completed Deal Residence');
        $otherInquiry = $this->createInquiry($customer, 'Other Agent Deal Residence');
        $unassignedInquiry = $this->createInquiry($customer, 'Unassigned Deal Residence');
        $reassignedInquiry = $this->createInquiry($customer, 'Reassigned Deal Residence');

        $this->assignInquiry($pendingInquiry, $agent);
        $this->assignInquiry($completedInquiry, $agent);
        $this->assignInquiry($otherInquiry, $otherAgent);

        $pendingDeal = $this->createDeal($pendingInquiry, $agent, 'pending');
        $completedDeal = $this->createDeal($completedInquiry, $agent, 'completed');
        $otherAgentDeal = $this->createDeal($otherInquiry, $otherAgent, 'pending');

        $unassignedAssignment = $this->assignInquiry($unassignedInquiry, $agent);
        $unassignedDeal = $this->createDeal($unassignedInquiry, $agent, 'pending');
        $unassignedAssignment->update(['unassigned_at' => now()]);

        $previousAssignment = $this->assignInquiry($reassignedInquiry, $agent);
        $reassignedDeal = $this->createDeal($reassignedInquiry, $agent, 'pending');
        $previousAssignment->update(['unassigned_at' => now()]);
        $this->assignInquiry($reassignedInquiry, $otherAgent);

        $response = $this->dashboardAs($agent);

        $response->assertOk()
            ->assertSee('Assigned Pending Deal Residence')
            ->assertSee('Assigned Completed Deal Residence')
            ->assertSee('250,000.00 MMK')
            ->assertSee($pendingDeal->created_at->format('M j, Y'))
            ->assertSee('href="'.route('role.deals.show', ['roleSlug' => 'agent', 'deal' => $pendingDeal->id]).'"', false)
            ->assertSee('Unassigned Deal Residence')
            ->assertSee('Reassigned Deal Residence')
            ->assertDontSee('Other Agent Deal Residence')
            ->assertViewHas('agentDealStatistics', function (array $statistics): bool {
                return $statistics['total_deals'] === 4
                    && $statistics['pending_deals'] === 3
                    && $statistics['completed_deals'] === 1
                    && $statistics['cancelled_deals'] === 0;
            })
            ->assertViewHas('recentAgentDeals', function ($deals) use (
                $pendingDeal,
                $completedDeal,
                $unassignedDeal,
                $reassignedDeal
            ): bool {
                return $deals->count() === 4
                    && $deals->contains(fn (Deal $deal): bool => $deal->is($pendingDeal))
                    && $deals->contains(fn (Deal $deal): bool => $deal->is($completedDeal))
                    && $deals->contains(fn (Deal $deal): bool => $deal->is($unassignedDeal))
                    && $deals->contains(fn (Deal $deal): bool => $deal->is($reassignedDeal));
            });

        $otherAgentResponse = $this->dashboardAs($otherAgent);

        $otherAgentResponse->assertOk()
            ->assertViewHas('agentDealStatistics', function (array $statistics): bool {
                return $statistics['total_deals'] === 1
                    && $statistics['pending_deals'] === 1;
            })
            ->assertViewHas('recentAgentDeals', function ($deals) use ($otherAgentDeal, $reassignedDeal): bool {
                return $deals->count() === 1
                    && $deals->first()->is($otherAgentDeal)
                    && ! $deals->contains(fn (Deal $deal): bool => $deal->is($reassignedDeal));
            });
    }

    public function test_agent_dashboard_shows_empty_states_and_functional_workflow_links(): void
    {
        $agent = $this->createAgent('New Agent');
        $response = $this->dashboardAs($agent);

        $response->assertOk()
            ->assertSee('No assigned inquiries yet')
            ->assertSee('No assigned deals yet')
            ->assertSee('No properties found')
            ->assertSee('My Properties')
            ->assertSee('Pending Approval')
            ->assertSee('Approved Properties')
            ->assertSee('Rejected Properties')
            ->assertSee('Total Assigned')
            ->assertSee('Awaiting agent confirmation')
            ->assertSee('Confirmed')
            ->assertSee('Completed')
            ->assertSee('Upcoming')
            ->assertSee('Assigned')
            ->assertSee('New')
            ->assertSee('Total Deals')
            ->assertSee('Cancelled')
            ->assertSee('data-kpi-group="agent-property-performance"', false)
            ->assertSee('data-kpi-group="agent-appointments"', false)
            ->assertSee('data-kpi-group="agent-inquiries"', false)
            ->assertSee('data-kpi-group="agent-deals"', false)
            ->assertSee('data-kpi-card="metric"', false)
            ->assertSee('Recent Assigned Inquiries')
            ->assertSee('Recent Assigned Deals')
            ->assertSee('Recent Properties')
            ->assertSee('Quick Actions')
            ->assertSee('View My Appointments')
            ->assertSee('href="'.route('role.inquiries.index', ['roleSlug' => 'agent']).'"', false)
            ->assertSee('href="'.route('role.agent-deals.index', ['roleSlug' => 'agent']).'"', false)
            ->assertSee('href="'.route('role.agent-appointments.index', ['roleSlug' => 'agent']).'"', false)
            ->assertSee('href="'.route('role.property-management').'"', false)
            ->assertSee('href="'.route('properties.create').'"', false)
            ->assertDontSee('href="#"', false)
            ->assertViewHas('agentInquiryStatistics', fn (array $statistics): bool => $statistics['total_inquiries'] === 0)
            ->assertViewHas('agentDealStatistics', fn (array $statistics): bool => $statistics['total_deals'] === 0)
            ->assertViewHas('recentAgentInquiries', fn ($inquiries): bool => $inquiries->isEmpty())
            ->assertViewHas('recentAgentDeals', fn ($deals): bool => $deals->isEmpty())
            ->assertViewHas('appointmentSummary', fn (array $summary): bool => $summary['total'] === 0)
            ->assertViewHas('recentProperties', fn ($properties): bool => $properties->isEmpty());

        $content = $response->getContent();
        $this->assertSame(15, substr_count($content, 'data-kpi-card="metric"'));
        preg_match('/<section aria-label="Assigned inquiry statistics"[^>]*>(.*?)<\/section>/s', $content, $inquirySummary);
        $this->assertArrayHasKey(1, $inquirySummary);
        $this->assertSame(2, substr_count($inquirySummary[1], 'data-kpi-card="metric"'));
        $this->assertStringNotContainsString('Waiting for Customer', $inquirySummary[1]);
        $this->assertStringNotContainsString('In Progress', $inquirySummary[1]);
        $this->assertStringNotContainsString('Closed', $inquirySummary[1]);
    }

    public function test_agent_property_management_renders_a_separate_row_for_each_assigned_listing(): void
    {
        $agent = $this->createAgent('Agent with dual-purpose property');
        $property = $this->createProperty($agent, 'Sale and Rent Property');
        $this->assignProperty($property, $agent);

        $saleListing = PropertyListing::create([
            'property_id' => $property->id,
            'purpose' => 'sale',
            'price' => 250000,
            'currency' => 'MMK',
            'listing_status' => 'available',
        ]);
        $rentListing = PropertyListing::create([
            'property_id' => $property->id,
            'purpose' => 'rent',
            'price' => 1500,
            'currency' => 'MMK',
            'listing_status' => 'rented',
        ]);

        $roleId = $agent->roles()->where('roles.name', 'Agent')->value('roles.id');

        $this->actingAs($agent)
            ->withSession(['active_role_id' => $roleId])
            ->get(route('role.property-management', ['roleSlug' => 'agent']))
            ->assertOk()
            ->assertSee('Sale and Rent Property')
            ->assertSee('class="agent-property-kpi rounded-xl p-4 sm:p-5"', false)
            ->assertSee('data-kpi-tone="emerald"', false)
            ->assertSee('data-kpi-tone="violet"', false)
            ->assertSee('href="'.route('role.add-property', ['roleSlug' => 'agent']).'"', false)
            ->assertSee('data-listing-id="'.$saleListing->id.'"', false)
            ->assertSee('data-listing-id="'.$rentListing->id.'"', false)
            ->assertSee('href="'.route('properties.edit', [
                'id' => $property->id,
                'listing_id' => $saleListing->id,
            ]).'"', false)
            ->assertSee('href="'.route('properties.edit', [
                'id' => $property->id,
                'listing_id' => $rentListing->id,
            ]).'"', false)
            ->assertSee('Sale')
            ->assertSee('Rent')
            ->assertSee('MMK 250,000.00')
            ->assertSee('MMK 1,500.00')
            ->assertSee('Available')
            ->assertSee('Rented');
    }

    public function test_agent_additional_administration_permissions_render_metric_cards(): void
    {
        $agent = $this->createAgent('Agent with Administration Access');
        $permission = Permission::create([
            'name' => 'manage users',
            'guard_name' => 'web',
        ]);
        $agent->roles()->where('roles.name', 'Agent')->firstOrFail()->givePermissionTo($permission);

        $response = $this->dashboardAs($agent);

        $response->assertOk()
            ->assertSee('data-kpi-group="agent-administration"', false)
            ->assertSee('Total users')
            ->assertSee('Verified accounts');

        $this->assertSame(20, substr_count($response->getContent(), 'data-kpi-card="metric"'));
    }

    public function test_agent_property_and_appointment_summaries_remain_scoped_to_active_assignments(): void
    {
        $agent = $this->createAgent('Property Appointment Agent');
        $otherAgent = $this->createAgent('Other Property Appointment Agent');
        $customer = User::factory()->create();

        $assignedProperty = $this->createProperty($agent, 'My Assigned Dashboard Property');
        $otherProperty = $this->createProperty($otherAgent, 'Other Agent Dashboard Property');
        $unassignedProperty = $this->createProperty($agent, 'Unassigned Dashboard Property');
        $this->assignProperty($assignedProperty, $agent);
        $this->assignProperty($otherProperty, $otherAgent);
        $this->assignProperty($unassignedProperty, $agent, false);

        $assignedInquiry = $this->createInquiry($customer, 'My Appointment Residence');
        $otherInquiry = $this->createInquiry($customer, 'Other Agent Appointment Residence');
        $this->assignInquiry($assignedInquiry, $agent);
        $this->assignInquiry($otherInquiry, $otherAgent);
        $this->createAppointment($assignedInquiry, $agent);
        $this->createAppointment($otherInquiry, $otherAgent);
        $unassignedAppointment = $this->createAppointment($assignedInquiry, $agent, false);

        $this->assertNotNull($unassignedAppointment->assignments()->first()->unassigned_at);

        $response = $this->dashboardAs($agent);

        $response->assertOk()
            ->assertSee('My Assigned Dashboard Property')
            ->assertSee('href="'.route('properties.show', ['id' => $assignedProperty->id]).'"', false)
            ->assertDontSee('Other Agent Dashboard Property')
            ->assertDontSee('Unassigned Dashboard Property')
            ->assertViewHas('appointmentSummary', fn (array $summary): bool => $summary['total'] === 1)
            ->assertViewHas('recentProperties', function ($properties) use ($assignedProperty): bool {
                return $properties->count() === 1
                    && $properties->first()->is($assignedProperty);
            })
            ->assertViewHas('stats', function (array $stats): bool {
                return collect($stats)->contains(
                    fn (array $stat): bool => $stat['label'] === 'My Properties' && $stat['value'] === 1
                );
            });
    }

    public function test_agent_dashboard_uses_image_media_only_and_keeps_private_assignment_authorization(): void
    {
        Storage::fake('private');

        $agent = $this->createAgent('Private Image Agent');
        $otherAgent = $this->createAgent('Private Image Other Agent');
        $imageProperty = $this->createProperty($agent, 'Image and PDF Property');
        $documentOnlyProperty = $this->createProperty($agent, 'PDF Only Property');
        $otherProperty = $this->createProperty($otherAgent, 'Other Agent Private Property');

        $this->assignProperty($imageProperty, $agent);
        $this->assignProperty($documentOnlyProperty, $agent);
        $this->assignProperty($otherProperty, $otherAgent);

        $this->attachMedia($imageProperty, 'agent/dashboard-primary.pdf', 'application/pdf', true, 0);
        $this->attachMedia($imageProperty, 'agent/dashboard-photo.jpg', 'image/jpeg', false, 1);
        $this->attachMedia($documentOnlyProperty, 'agent/document-only.pdf', 'application/pdf', true, 0);
        $gifOnlyProperty = $this->createProperty($agent, 'GIF Only Property');
        $this->assignProperty($gifOnlyProperty, $agent);
        $this->attachMedia($gifOnlyProperty, 'agent/gif-only.gif', 'image/gif', true, 0);
        $this->attachMedia($otherProperty, 'agent/other-agent.jpg', 'image/jpeg', true, 0);

        $this->dashboardAs($agent)
            ->assertOk()
            ->assertSee(route('properties.image', ['id' => $imageProperty->id]), false)
            ->assertDontSee(route('properties.image', ['id' => $documentOnlyProperty->id]), false)
            ->assertDontSee(route('properties.image', ['id' => $gifOnlyProperty->id]), false)
            ->assertDontSee('Other Agent Private Property');

        $this->actingAs($agent)
            ->withSession(['active_role_id' => $agent->roles()->where('roles.name', 'Agent')->value('roles.id')])
            ->get(route('properties.image', ['id' => $imageProperty->id]))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/jpeg');

        $this->get(route('properties.image', ['id' => $documentOnlyProperty->id]))
            ->assertNotFound();

        $this->get(route('properties.image', ['id' => $gifOnlyProperty->id]))
            ->assertNotFound();

        $this->get(route('properties.image', ['id' => $otherProperty->id]))
            ->assertForbidden();
    }

    private function createAgent(string $name): User
    {
        $role = Role::query()->firstOrCreate([
            'name' => 'Agent',
            'guard_name' => 'web',
        ]);
        $agent = User::factory()->create(['name' => $name]);
        $agent->assignRole($role);

        return $agent;
    }

    private function dashboardAs(User $agent): TestResponse
    {
        $roleId = $agent->roles()->where('roles.name', 'Agent')->value('roles.id');

        return $this->actingAs($agent)
            ->withSession(['active_role_id' => $roleId])
            ->get(route('role.dashboard', ['roleSlug' => 'agent']));
    }

    private function createInquiry(User $customer, string $propertyTitle): Inquiry
    {
        $property = $this->createProperty($customer, $propertyTitle);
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
            'subject' => 'Inquiry for '.$propertyTitle,
            'status' => 'new',
            'source' => 'test',
        ]);
    }

    private function createProperty(User $creator, string $title): Property
    {
        $suffix = Str::lower(Str::random(8));
        $category = PropertyCategory::create([
            'name' => 'Agent Dashboard Category '.$suffix,
            'slug' => 'agent-dashboard-category-'.$suffix,
            'is_active' => true,
        ]);
        $owner = PropertyOwner::create(['name' => 'Agent Dashboard Owner '.$suffix]);

        return Property::create([
            'category_id' => $category->id,
            'owner_id' => $owner->id,
            'created_by' => $creator->id,
            'property_code' => 'AGENT-'.Str::upper($suffix),
            'title' => $title,
            'slug' => 'agent-dashboard-'.$suffix,
            'address_id' => $this->createAddress()->id,
            'approval_status' => 'approved',
            'reviewed_at' => now(),
        ]);
    }

    private function assignInquiry(Inquiry $inquiry, User $agent, bool $active = true): InquiryAssignment
    {
        return InquiryAssignment::create([
            'inquiry_id' => $inquiry->id,
            'agent_id' => $agent->id,
            'assigned_by' => $agent->id,
            'assigned_at' => now(),
            'unassigned_at' => $active ? null : now(),
        ]);
    }

    private function assignProperty(Property $property, User $agent, bool $active = true): PropertyAssignment
    {
        return PropertyAssignment::create([
            'property_id' => $property->id,
            'agent_id' => $agent->id,
            'assigned_by' => $agent->id,
            'assigned_at' => now(),
            'unassigned_at' => $active ? null : now(),
        ]);
    }

    private function createDeal(Inquiry $inquiry, User $agent, string $status): Deal
    {
        return Deal::create([
            'inquiry_id' => $inquiry->id,
            'agent_id' => $agent->id,
            'agreed_amount' => 250000,
            'currency' => 'MMK',
            'status' => $status,
        ]);
    }

    private function createAppointment(Inquiry $inquiry, User $agent, bool $active = true): Appointment
    {
        $appointment = Appointment::create([
            'inquiry_id' => $inquiry->id,
            'appointment_type' => 'property_viewing',
            'scheduled_at' => now()->addDays(2),
            'duration_minutes' => 60,
            'status' => Appointment::STATUS_CONFIRMED,
            'location' => 'Main entrance',
            'created_by' => $agent->id,
        ]);

        AppointmentAssignment::create([
            'appointment_id' => $appointment->id,
            'agent_id' => $agent->id,
            'assigned_by' => $agent->id,
            'assigned_at' => now(),
            'unassigned_at' => $active ? null : now(),
        ]);

        return $appointment;
    }

    private function attachMedia(
        Property $property,
        string $path,
        string $mimeType,
        bool $primary,
        int $sortOrder
    ): Media {
        Storage::disk('private')->put($path, 'media bytes');

        return $property->media()->create([
            'disk' => 'private',
            'file_path' => $path,
            'original_name' => basename($path),
            'mime_type' => $mimeType,
            'file_size' => 11,
            'is_primary' => $primary,
            'sort_order' => $sortOrder,
        ]);
    }

    private function createAddress(): Address
    {
        $suffix = Str::lower(Str::random(8));
        $country = Country::create(['name' => 'Agent Dashboard Country '.$suffix]);
        $state = State::create([
            'country_id' => $country->id,
            'name' => 'Agent Dashboard State '.$suffix,
        ]);
        $district = District::create([
            'state_region_id' => $state->id,
            'name' => 'Agent Dashboard District '.$suffix,
        ]);
        $township = Township::create([
            'district_id' => $district->id,
            'name' => 'Agent Dashboard Township '.$suffix,
        ]);
        $ward = Ward::create([
            'township_id' => $township->id,
            'name' => 'Agent Dashboard Ward '.$suffix,
        ]);

        return Address::create([
            'ward_id' => $ward->id,
            'address_line' => 'Agent Dashboard Avenue '.$suffix,
        ]);
    }
}
