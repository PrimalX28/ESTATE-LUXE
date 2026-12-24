<?php

namespace Tests\Feature;

use App\Models\Address;
use App\Models\AuditLog;
use App\Models\AppNotification;
use App\Models\Appointment;
use App\Models\AppointmentAssignment;
use App\Models\AppointmentHistory;
use App\Models\AppointmentProposal;
use App\Models\Country;
use App\Models\District;
use App\Models\Inquiry;
use App\Models\InquiryAssignment;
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
use App\Policies\AppointmentPolicy;
use App\Policies\InquiryPolicy;
use App\Services\AppNotificationService;
use App\Services\PropertyListingService;
use App\Services\PropertyService;
use App\Support\CustomerRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Mockery;
use RuntimeException;
use Tests\TestCase;

class PropertyNotificationTriggerTest extends TestCase
{
    use RefreshDatabase;

    public function test_agent_creation_notifies_active_admins_and_admin_creation_does_not(): void
    {
        $admin = $this->makeUser('Active Property Admin', ['Admin']);
        $inactiveAdmin = $this->makeUser('Inactive Property Admin', ['Admin'], false);
        $agent = $this->makeUser('Submitting Property Agent', ['Agent']);

        $this->actAsRole($agent, 'Agent');
        $property = app(PropertyService::class)->create($this->payload());

        $this->assertSame('pending', $property->approval_status);
        $createdLog = AuditLog::query()
            ->where('auditable_type', $property->getMorphClass())
            ->where('auditable_id', $property->getKey())
            ->where('action', 'property.created')
            ->firstOrFail();
        $this->assertSame(1, AuditLog::query()
            ->where('auditable_type', $property->getMorphClass())
            ->where('auditable_id', $property->getKey())
            ->count());
        $this->assertSame($property->title, $createdLog->new_values['title']);
        $this->assertSame('pending', $createdLog->new_values['approval_status']);
        $this->assertSame($agent->id, $createdLog->new_values['assigned_agent_id']);
        $this->assertNull($createdLog->old_values);
        $this->assertNotificationRecipients('property.submitted_for_approval', [$admin->id]);
        $this->assertDatabaseMissing('notifications', [
            'type' => 'property.submitted_for_approval',
            'user_id' => $inactiveAdmin->id,
        ]);

        AppNotification::query()->delete();
        $adminActor = $this->makeUser('Creating Property Admin', ['Admin']);
        $this->actAsRole($adminActor, 'Admin');
        $adminProperty = app(PropertyService::class)->create($this->payload());

        $this->assertSame(1, AuditLog::query()
            ->where('auditable_type', $adminProperty->getMorphClass())
            ->where('auditable_id', $adminProperty->getKey())
            ->where('action', 'property.created')
            ->count());
        $this->assertDatabaseCount('notifications', 0);
    }

    public function test_meaningful_agent_update_notifies_admin_but_noop_and_unrelated_updates_do_not(): void
    {
        $admin = $this->makeUser('Update Property Admin', ['Admin']);
        $agent = $this->makeUser('Update Property Agent', ['Agent']);
        $property = $this->createProperty($agent, 'approved');
        PropertyAssignment::create([
            'property_id' => $property->id,
            'agent_id' => $agent->id,
            'assigned_by' => $admin->id,
            'assigned_at' => now(),
        ]);

        $this->actAsRole($agent, 'Agent');
        app(PropertyService::class)->update($property->id, [
            'title' => 'Changed Property Title',
        ]);

        $this->assertSame('pending', $property->fresh()->approval_status);
        $this->assertNotificationRecipients('property.submitted_for_approval', [$admin->id]);

        AppNotification::query()->delete();
        $property->update(['approval_status' => 'approved']);
        app(PropertyService::class)->update($property->id, [
            'garage_spaces' => $property->garage_spaces,
        ]);

        $this->assertDatabaseCount('notifications', 0);
    }

    public function test_property_update_records_meaningful_old_and_new_values(): void
    {
        $admin = $this->makeUser('Audit Property Update Admin', ['Admin']);
        $property = $this->createProperty($admin, 'approved');
        $previousTitle = $property->title;

        $this->actAsRole($admin, 'Admin');
        app(PropertyService::class)->update($property->id, [
            'title' => 'Updated Audit Property Title',
        ]);

        $auditLog = AuditLog::query()
            ->where('auditable_type', $property->getMorphClass())
            ->where('auditable_id', $property->getKey())
            ->where('action', 'property.updated')
            ->firstOrFail();

        $this->assertSame(['title' => $previousTitle], $auditLog->old_values);
        $this->assertSame(['title' => 'Updated Audit Property Title'], $auditLog->new_values);
        $this->assertSame($admin->getKey(), $auditLog->user_id);
    }

    public function test_failed_property_update_does_not_leave_an_audit_record(): void
    {
        $admin = $this->makeUser('Failed Update Property Admin', ['Admin']);
        $property = $this->createProperty($admin, 'approved');
        $listing = $property->listings()->firstOrFail();
        $originalTitle = $property->title;

        $this->actAsRole($admin, 'Admin');
        try {
            app(PropertyService::class)->update($property->id, [
                'title' => 'This update must roll back',
                'listing_prices' => [$listing->id + 1000000 => '1234.00'],
            ]);
            $this->fail('An invalid listing price update should be rejected.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('listing_prices', $exception->errors());
        }

        $this->assertSame($originalTitle, $property->fresh()->title);
        $this->assertDatabaseMissing('audit_logs', [
            'auditable_type' => $property->getMorphClass(),
            'auditable_id' => $property->getKey(),
            'action' => 'property.updated',
        ]);
    }

    public function test_first_assignment_reassignment_same_agent_and_unassignment_notifications(): void
    {
        $admin = $this->makeUser('Assignment Property Admin', ['Admin']);
        $firstAgent = $this->makeUser('First Property Agent', ['Agent']);
        $secondAgent = $this->makeUser('Second Property Agent', ['Agent']);
        $property = $this->createProperty($admin, 'approved');

        $this->actAsRole($admin, 'Admin');
        app(PropertyService::class)->assignAgent($property->id, $firstAgent->id);
        $this->assertNotificationRecipients('property.assigned', [$firstAgent->id]);
        $assignedLog = AuditLog::query()
            ->where('auditable_type', $property->getMorphClass())
            ->where('auditable_id', $property->getKey())
            ->where('action', 'property.assigned')
            ->firstOrFail();
        $this->assertNull($assignedLog->old_values);
        $this->assertSame(['assigned_agent_id' => $firstAgent->id], $assignedLog->new_values);

        AppNotification::query()->delete();
        app(PropertyService::class)->assignAgent($property->id, $secondAgent->id);
        $this->assertNotificationRecipients(
            'property.reassigned',
            [$firstAgent->id, $secondAgent->id]
        );
        $reassignedLog = AuditLog::query()
            ->where('auditable_type', $property->getMorphClass())
            ->where('auditable_id', $property->getKey())
            ->where('action', 'property.reassigned')
            ->firstOrFail();
        $this->assertSame(['assigned_agent_id' => $firstAgent->id], $reassignedLog->old_values);
        $this->assertSame(['assigned_agent_id' => $secondAgent->id], $reassignedLog->new_values);

        AppNotification::query()->delete();
        app(PropertyService::class)->assignAgent($property->id, $secondAgent->id);
        $this->assertDatabaseCount('notifications', 0);
        $this->assertSame(1, AuditLog::query()
            ->where('auditable_type', $property->getMorphClass())
            ->where('auditable_id', $property->getKey())
            ->where('action', 'property.reassigned')
            ->count());

        app(PropertyService::class)->unassignAgent($property->id);
        $this->assertNotificationRecipients('property.unassigned', [$secondAgent->id]);
        $unassignedLog = AuditLog::query()
            ->where('auditable_type', $property->getMorphClass())
            ->where('auditable_id', $property->getKey())
            ->where('action', 'property.unassigned')
            ->firstOrFail();
        $this->assertSame(['assigned_agent_id' => $secondAgent->id], $unassignedLog->old_values);
        $this->assertSame(['assigned_agent_id' => null], $unassignedLog->new_values);
        $notification = AppNotification::query()
            ->where('type', 'property.unassigned')
            ->where('user_id', $secondAgent->id)
            ->firstOrFail();
        $this->assertSame('Property unassigned', $notification->title);
        $this->assertSame(
            'You are no longer assigned to this Property.',
            $notification->message
        );
        $this->assertSame([
            'property_id' => (int) $property->id,
            'former_agent_id' => (int) $secondAgent->id,
        ], $notification->data);

        AppNotification::query()->delete();
        app(PropertyService::class)->unassignAgent($property->id);
        $this->assertDatabaseCount('notifications', 0);
        $this->assertSame(1, AuditLog::query()
            ->where('auditable_type', $property->getMorphClass())
            ->where('auditable_id', $property->getKey())
            ->where('action', 'property.unassigned')
            ->count());
    }

    public function test_property_reassignment_notification_details_show_property_and_agent_names(): void
    {
        $admin = $this->makeUser('Details Property Admin', ['Admin']);
        $previousAgent = $this->makeUser('Previous Details Agent', ['Agent']);
        $newAgent = $this->makeUser('New Details Agent', ['Agent']);
        $property = $this->createProperty($admin, 'approved');

        $this->actAsRole($admin, 'Admin');
        app(PropertyService::class)->assignAgent($property->id, $previousAgent->id);
        app(PropertyService::class)->assignAgent($property->id, $newAgent->id);

        $notification = AppNotification::query()
            ->where('type', 'property.reassigned')
            ->where('user_id', $previousAgent->id)
            ->firstOrFail();

        $this->actingAs($previousAgent)
            ->getJson(route('notifications.index'))
            ->assertOk()
            ->assertJsonPath('data.0.data.property', $property->title)
            ->assertJsonPath('data.0.data.property_reference', $property->property_code)
            ->assertJsonPath('data.0.data.property_address', $property->address->formattedLocation())
            ->assertJsonPath('data.0.data.assigned_agent', $newAgent->name)
            ->assertJsonPath('data.0.data.previous_agent', $previousAgent->name)
            ->assertJsonMissingPath('data.0.data.property_id')
            ->assertJsonMissingPath('data.0.data.agent_id')
            ->assertJsonMissingPath('data.0.data.previous_agent_id');

        $this->actingAs($previousAgent)
            ->postJson(route('notifications.read', $notification->id))
            ->assertOk()
            ->assertJsonPath('notification.data.assigned_agent', $newAgent->name)
            ->assertJsonMissingPath('notification.data.agent_id');
    }

    public function test_inquiry_reassignment_notification_details_show_human_readable_info(): void
    {
        $admin = $this->makeUser('Inquiry Details Admin', ['Admin']);
        $previousAgent = $this->makeUser('Previous Inquiry Details Agent', ['Agent']);
        $newAgent = $this->makeUser('New Inquiry Details Agent', ['Agent']);
        $customer = $this->makeUser('Inquiry Details Customer', [CustomerRole::NAME]);
        $property = $this->createProperty($admin, 'approved');
        PropertyAssignment::create([
            'property_id' => $property->id,
            'agent_id' => $previousAgent->id,
            'assigned_by' => $admin->id,
            'assigned_at' => now(),
        ]);
        $inquiry = $this->createAssignedInquiry(
            $property,
            $customer,
            $previousAgent,
            $admin,
            'new'
        );

        $this->actAsRole($admin, 'Admin');
        app(PropertyService::class)->assignAgent($property->id, $newAgent->id);

        $notification = AppNotification::query()
            ->where('type', 'inquiry.reassigned')
            ->where('user_id', $previousAgent->id)
            ->firstOrFail();

        $response = $this->actingAs($previousAgent)
            ->getJson(route('notifications.index'))
            ->assertOk();
        $inquiryNotification = collect($response->json('data'))
            ->firstWhere('id', $notification->id);
        $this->assertNotNull($inquiryNotification);
        $details = $inquiryNotification['data'];
        $this->assertSame($inquiry->subject, $details['inquiry_subject']);
        $this->assertSame('New', $details['inquiry_status']);
        $this->assertSame($customer->name, $details['customer']);
        $this->assertSame($property->title, $details['property']);
        $this->assertSame($property->property_code, $details['property_reference']);
        $this->assertSame($property->address->formattedLocation(), $details['property_address']);
        $this->assertSame($newAgent->name, $details['assigned_agent']);
        $this->assertSame($previousAgent->name, $details['previous_agent']);
        $this->assertArrayNotHasKey('inquiry_id', $details);
        $this->assertArrayNotHasKey('assignment_id', $details);
        $this->assertArrayNotHasKey('property_id', $details);
        $this->assertArrayNotHasKey('agent_id', $details);
        $this->assertArrayNotHasKey('previous_agent_id', $details);

        $this->actingAs($previousAgent)
            ->postJson(route('notifications.read', $notification->id))
            ->assertOk()
            ->assertJsonPath('notification.data.assigned_agent', $newAgent->name)
            ->assertJsonMissingPath('notification.data.assignment_id');
    }

    public function test_property_reassignment_transfers_open_inquiries_and_active_appointments(): void
    {
        $admin = $this->makeUser('Transfer Property Admin', ['Admin']);
        $previousAgent = $this->makeUser('Previous Property Agent', ['Agent']);
        $newAgent = $this->makeUser('New Property Agent', ['Agent']);
        $firstCustomer = $this->makeUser('First Inquiry Customer', [CustomerRole::NAME]);
        $secondCustomer = $this->makeUser('Second Inquiry Customer', [CustomerRole::NAME]);
        $closedCustomer = $this->makeUser('Closed Inquiry Customer', [CustomerRole::NAME]);
        $property = $this->createProperty($admin, 'approved');
        PropertyAssignment::create([
            'property_id' => $property->id,
            'agent_id' => $previousAgent->id,
            'assigned_by' => $admin->id,
            'assigned_at' => now(),
        ]);

        $firstInquiry = $this->createAssignedInquiry(
            $property,
            $firstCustomer,
            $previousAgent,
            $admin,
            'new'
        );
        $secondInquiry = $this->createAssignedInquiry(
            $property,
            $secondCustomer,
            $previousAgent,
            $admin,
            'in_progress'
        );
        $closedInquiry = $this->createAssignedInquiry(
            $property,
            $closedCustomer,
            $previousAgent,
            $admin,
            'closed'
        );

        $pendingAppointment = $this->createAssignedAppointment(
            $firstInquiry,
            $previousAgent,
            $admin,
            Appointment::STATUS_PENDING
        );
        $confirmedAppointment = $this->createAssignedAppointment(
            $firstInquiry,
            $previousAgent,
            $admin,
            Appointment::STATUS_CONFIRMED
        );
        $rescheduledAppointment = $this->createAssignedAppointment(
            $firstInquiry,
            $previousAgent,
            $admin,
            Appointment::STATUS_RESCHEDULED
        );
        $secondInquiryAppointment = $this->createAssignedAppointment(
            $secondInquiry,
            $previousAgent,
            $admin,
            Appointment::STATUS_PENDING
        );
        $completedAppointment = $this->createAssignedAppointment(
            $firstInquiry,
            $previousAgent,
            $admin,
            Appointment::STATUS_COMPLETED
        );
        $cancelledAppointment = $this->createAssignedAppointment(
            $firstInquiry,
            $previousAgent,
            $admin,
            Appointment::STATUS_CANCELLED
        );
        $rejectedAppointment = $this->createAssignedAppointment(
            $firstInquiry,
            $previousAgent,
            $admin,
            Appointment::STATUS_REJECTED
        );
        $closedInquiryAppointment = $this->createAssignedAppointment(
            $closedInquiry,
            $previousAgent,
            $admin,
            Appointment::STATUS_PENDING
        );
        foreach ([
            $pendingAppointment,
            $confirmedAppointment,
            $rescheduledAppointment,
            $secondInquiryAppointment,
        ] as $index => $appointment) {
            $appointment->update([
                'scheduled_at' => now()->addDays(5)->setTime(8, 0)->addHours($index),
            ]);
        }
        $outgoingCounterProposal = AppointmentProposal::query()->create([
            'appointment_id' => $confirmedAppointment->id,
            'direction' => AppointmentProposal::DIRECTION_AGENT,
            'proposed_by' => $previousAgent->id,
            'proposed_datetime' => now()->addDays(10)->setTime(14, 0),
            'message' => 'The outgoing Agent counter-proposed this time.',
            'status' => AppointmentProposal::STATUS_PENDING,
        ]);
        $newAgentCounterProposal = AppointmentProposal::query()->create([
            'appointment_id' => $rescheduledAppointment->id,
            'direction' => AppointmentProposal::DIRECTION_AGENT,
            'proposed_by' => $newAgent->id,
            'proposed_datetime' => now()->addDays(11)->setTime(14, 0),
            'message' => 'The incoming Agent counter-proposed this time.',
            'status' => AppointmentProposal::STATUS_PENDING,
        ]);

        $originalSchedules = collect([
            $pendingAppointment,
            $confirmedAppointment,
            $rescheduledAppointment,
            $secondInquiryAppointment,
            $completedAppointment,
            $cancelledAppointment,
            $rejectedAppointment,
            $closedInquiryAppointment,
        ])->mapWithKeys(static fn (Appointment $appointment): array => [
            $appointment->id => $appointment->scheduled_at->toDateTimeString(),
        ])->all();

        $this->actAsRole($admin, 'Admin');
        app(PropertyService::class)->assignAgent($property->id, $newAgent->id);

        $this->assertDatabaseCount('property_assignments', 2);
        $this->assertSame(1, PropertyAssignment::query()
            ->where('property_id', $property->id)
            ->whereNull('unassigned_at')
            ->where('agent_id', $newAgent->id)
            ->count());
        $this->assertSame(1, PropertyAssignment::query()
            ->where('property_id', $property->id)
            ->where('agent_id', $previousAgent->id)
            ->whereNotNull('unassigned_at')
            ->count());

        foreach ([
            [$firstInquiry, 'new'],
            [$secondInquiry, 'in_progress'],
        ] as [$openInquiry, $expectedStatus]) {
            $this->assertSame($expectedStatus, $openInquiry->fresh()->status);
            $this->assertSame(1, InquiryAssignment::query()
                ->where('inquiry_id', $openInquiry->id)
                ->where('agent_id', $newAgent->id)
                ->whereNull('unassigned_at')
                ->count());
            $this->assertSame(1, InquiryAssignment::query()
                ->where('inquiry_id', $openInquiry->id)
                ->whereNull('unassigned_at')
                ->count());
            $this->assertSame(1, InquiryAssignment::query()
                ->where('inquiry_id', $openInquiry->id)
                ->where('agent_id', $previousAgent->id)
                ->whereNotNull('unassigned_at')
                ->count());
            $this->assertSame(2, InquiryAssignment::query()
                ->where('inquiry_id', $openInquiry->id)
                ->count());
        }

        $this->assertSame('closed', $closedInquiry->fresh()->status);
        $this->assertSame(1, InquiryAssignment::query()
            ->where('inquiry_id', $closedInquiry->id)
            ->where('agent_id', $previousAgent->id)
            ->whereNull('unassigned_at')
            ->count());

        foreach ([
            $pendingAppointment,
            $confirmedAppointment,
            $rescheduledAppointment,
            $secondInquiryAppointment,
        ] as $transferredAppointment) {
            $this->assertSame(2, AppointmentAssignment::query()
                ->where('appointment_id', $transferredAppointment->id)
                ->count());
            $this->assertSame(1, AppointmentAssignment::query()
                ->where('appointment_id', $transferredAppointment->id)
                ->where('agent_id', $newAgent->id)
                ->whereNull('unassigned_at')
                ->count());
            $this->assertSame(1, AppointmentAssignment::query()
                ->where('appointment_id', $transferredAppointment->id)
                ->whereNull('unassigned_at')
                ->count());
            $this->assertSame(1, AppointmentAssignment::query()
                ->where('appointment_id', $transferredAppointment->id)
                ->where('agent_id', $previousAgent->id)
                ->whereNotNull('unassigned_at')
                ->count());
        }

        foreach ([
            [$completedAppointment, Appointment::STATUS_COMPLETED],
            [$cancelledAppointment, Appointment::STATUS_CANCELLED],
            [$rejectedAppointment, Appointment::STATUS_REJECTED],
            [$closedInquiryAppointment, Appointment::STATUS_PENDING],
        ] as [$unchangedAppointment, $expectedStatus]) {
            $freshAppointment = $unchangedAppointment->fresh();
            $this->assertSame($expectedStatus, $freshAppointment->status);
            $this->assertSame(
                $originalSchedules[$unchangedAppointment->id],
                $freshAppointment->scheduled_at->toDateTimeString()
            );
            $this->assertSame(1, AppointmentAssignment::query()
                ->where('appointment_id', $unchangedAppointment->id)
                ->where('agent_id', $previousAgent->id)
                ->whereNull('unassigned_at')
                ->count());
            $this->assertSame(1, AppointmentAssignment::query()
                ->where('appointment_id', $unchangedAppointment->id)
                ->count());
        }

        foreach ([
            [$pendingAppointment, Appointment::STATUS_PENDING],
            [$confirmedAppointment, Appointment::STATUS_CONFIRMED],
            [$rescheduledAppointment, Appointment::STATUS_RESCHEDULED],
            [$secondInquiryAppointment, Appointment::STATUS_PENDING],
        ] as [$transferredAppointment, $expectedStatus]) {
            $freshAppointment = $transferredAppointment->fresh();
            $this->assertSame($expectedStatus, $freshAppointment->status);
            $this->assertSame(
                $originalSchedules[$transferredAppointment->id],
                $freshAppointment->scheduled_at->toDateTimeString()
            );
        }

        $this->assertSame(
            AppointmentProposal::STATUS_DECLINED,
            $outgoingCounterProposal->fresh()->status
        );
        $this->assertSame(
            AppointmentProposal::STATUS_PENDING,
            $newAgentCounterProposal->fresh()->status
        );
        $invalidationHistory = AppointmentHistory::query()
            ->where('appointment_id', $confirmedAppointment->id)
            ->sole();
        $this->assertSame($admin->id, $invalidationHistory->changed_by);
        $this->assertSame(Appointment::STATUS_CONFIRMED, $invalidationHistory->previous_status);
        $this->assertSame(Appointment::STATUS_CONFIRMED, $invalidationHistory->new_status);
        $this->assertSame(
            $originalSchedules[$confirmedAppointment->id],
            $invalidationHistory->previous_scheduled_at->toDateTimeString()
        );
        $this->assertSame(
            $originalSchedules[$confirmedAppointment->id],
            $invalidationHistory->new_scheduled_at->toDateTimeString()
        );
        $this->assertStringContainsString(
            'Agent counter-proposal invalidated',
            $invalidationHistory->remarks
        );
        $this->assertStringContainsString(
            (string) $outgoingCounterProposal->id,
            $invalidationHistory->remarks
        );
        $this->assertSame(0, AppointmentHistory::query()
            ->where('appointment_id', '!=', $confirmedAppointment->id)
            ->count());
        $this->assertSame(1, AppNotification::query()
            ->where('user_id', $firstCustomer->id)
            ->where('type', 'appointment.reschedule_counter_invalidated')
            ->count());
        $this->assertNotificationRecipients(
            'appointment.reschedule_counter_invalidated',
            [$firstCustomer->id]
        );
        $this->assertNotificationRecipients(
            'property.reassigned',
            [$previousAgent->id, $newAgent->id]
        );
        $this->assertSame(2, AppNotification::query()
            ->where('type', 'inquiry.assigned')
            ->where('user_id', $newAgent->id)
            ->count());
        $this->assertSame(2, AppNotification::query()
            ->where('type', 'inquiry.reassigned')
            ->where('user_id', $previousAgent->id)
            ->count());
        $this->assertSame(2, AppNotification::query()
            ->where('type', 'inquiry.reassigned')
            ->whereIn('user_id', [$firstCustomer->id, $secondCustomer->id])
            ->count());
        $this->assertSame(4, AppNotification::query()
            ->where('type', 'appointment.reassigned')
            ->where('user_id', $newAgent->id)
            ->count());
        $this->assertSame(4, AppNotification::query()
            ->where('type', 'appointment.reassigned')
            ->where('user_id', $previousAgent->id)
            ->count());
        $this->assertSame(4, AppNotification::query()
            ->where('type', 'appointment.reassigned')
            ->whereIn('user_id', [$firstCustomer->id, $secondCustomer->id])
            ->count());
        $this->assertDatabaseMissing('notifications', [
            'type' => 'inquiry.reassigned',
            'user_id' => $closedCustomer->id,
        ]);
        $this->assertDatabaseMissing('notifications', [
            'type' => 'appointment.reassigned',
            'user_id' => $closedCustomer->id,
        ]);
        $notificationCount = AppNotification::query()->count();
        $assignmentCounts = [
            PropertyAssignment::query()->count(),
            InquiryAssignment::query()->count(),
            AppointmentAssignment::query()->count(),
        ];
        app(PropertyService::class)->assignAgent($property->id, $newAgent->id);
        $this->assertSame($notificationCount, AppNotification::query()->count());
        $this->assertSame($assignmentCounts, [
            PropertyAssignment::query()->count(),
            InquiryAssignment::query()->count(),
            AppointmentAssignment::query()->count(),
        ]);

        $this->actAsRole($firstCustomer, CustomerRole::NAME);
        $this->get(route('role.customer-appointments.show', [
            'roleSlug' => 'customer',
            'appointment' => $confirmedAppointment->id,
        ]))
            ->assertOk()
            ->assertSee('Invalidated')
            ->assertSee('Request a new appointment time')
            ->assertSee('You can submit a new rescheduling request.');
    }

    public function test_property_reassignment_succeeds_when_destination_schedule_is_available(): void
    {
        $admin = $this->makeUser('Available Destination Admin', ['Admin']);
        $previousAgent = $this->makeUser('Available Previous Agent', ['Agent']);
        $newAgent = $this->makeUser('Available Destination Agent', ['Agent']);
        $customer = $this->makeUser('Available Schedule Customer', [CustomerRole::NAME]);
        $property = $this->createProperty($admin, 'approved');
        PropertyAssignment::create([
            'property_id' => $property->id,
            'agent_id' => $previousAgent->id,
            'assigned_by' => $admin->id,
            'assigned_at' => now(),
        ]);
        $inquiry = $this->createAssignedInquiry(
            $property,
            $customer,
            $previousAgent,
            $admin,
            'new'
        );
        $appointment = $this->createAssignedAppointment(
            $inquiry,
            $previousAgent,
            $admin,
            Appointment::STATUS_PENDING
        );

        $this->actAsRole($admin, 'Admin');
        app(PropertyService::class)->assignAgent($property->id, $newAgent->id);

        $this->assertSame(1, PropertyAssignment::query()
            ->where('property_id', $property->id)
            ->where('agent_id', $newAgent->id)
            ->whereNull('unassigned_at')
            ->count());
        $this->assertSame(1, AppointmentAssignment::query()
            ->where('appointment_id', $appointment->id)
            ->where('agent_id', $newAgent->id)
            ->whereNull('unassigned_at')
            ->count());
        $this->assertSame(Appointment::STATUS_PENDING, $appointment->fresh()->status);
    }

    public function test_property_reassignment_is_rejected_when_destination_agent_has_a_conflict(): void
    {
        $admin = $this->makeUser('Conflicting Destination Admin', ['Admin']);
        $previousAgent = $this->makeUser('Conflicting Previous Agent', ['Agent']);
        $destinationAgent = $this->makeUser('Conflicting Destination Agent', ['Agent']);
        $customer = $this->makeUser('Conflicting Transfer Customer', [CustomerRole::NAME]);
        $destinationCustomer = $this->makeUser('Existing Schedule Customer', [CustomerRole::NAME]);
        $property = $this->createProperty($admin, 'approved');
        $destinationProperty = $this->createProperty($admin, 'approved');
        PropertyAssignment::create([
            'property_id' => $property->id,
            'agent_id' => $previousAgent->id,
            'assigned_by' => $admin->id,
            'assigned_at' => now(),
        ]);
        PropertyAssignment::create([
            'property_id' => $destinationProperty->id,
            'agent_id' => $destinationAgent->id,
            'assigned_by' => $admin->id,
            'assigned_at' => now(),
        ]);
        $inquiry = $this->createAssignedInquiry(
            $property,
            $customer,
            $previousAgent,
            $admin,
            'new'
        );
        $destinationInquiry = $this->createAssignedInquiry(
            $destinationProperty,
            $destinationCustomer,
            $destinationAgent,
            $admin,
            'new'
        );
        $transferredAppointment = $this->createAssignedAppointment(
            $inquiry,
            $previousAgent,
            $admin,
            Appointment::STATUS_PENDING
        );
        $existingAppointment = $this->createAssignedAppointment(
            $destinationInquiry,
            $destinationAgent,
            $admin,
            Appointment::STATUS_CONFIRMED
        );
        $conflictingSchedule = now()->addDays(8)->setTime(10, 0);
        $transferredAppointment->update(['scheduled_at' => $conflictingSchedule]);
        $existingAppointment->update(['scheduled_at' => $conflictingSchedule]);
        $assignmentCounts = [
            PropertyAssignment::query()->count(),
            InquiryAssignment::query()->count(),
            AppointmentAssignment::query()->count(),
            AppointmentHistory::query()->count(),
            AppNotification::query()->count(),
        ];
        $transferredSchedule = $transferredAppointment->scheduled_at->toDateTimeString();
        $existingSchedule = $existingAppointment->scheduled_at->toDateTimeString();

        $this->actAsRole($admin, 'Admin');
        $this->assertScheduleConflictRejected($property->id, $destinationAgent->id);

        $this->assertSame($assignmentCounts, [
            PropertyAssignment::query()->count(),
            InquiryAssignment::query()->count(),
            AppointmentAssignment::query()->count(),
            AppointmentHistory::query()->count(),
            AppNotification::query()->count(),
        ]);
        $this->assertSame(1, PropertyAssignment::query()
            ->where('property_id', $property->id)
            ->where('agent_id', $previousAgent->id)
            ->whereNull('unassigned_at')
            ->count());
        $this->assertSame(1, PropertyAssignment::query()
            ->where('property_id', $destinationProperty->id)
            ->where('agent_id', $destinationAgent->id)
            ->whereNull('unassigned_at')
            ->count());
        $this->assertSame(1, AppointmentAssignment::query()
            ->where('appointment_id', $transferredAppointment->id)
            ->where('agent_id', $previousAgent->id)
            ->whereNull('unassigned_at')
            ->count());
        $this->assertSame(1, AppointmentAssignment::query()
            ->where('appointment_id', $existingAppointment->id)
            ->where('agent_id', $destinationAgent->id)
            ->whereNull('unassigned_at')
            ->count());
        $this->assertSame(Appointment::STATUS_PENDING, $transferredAppointment->fresh()->status);
        $this->assertSame(
            $transferredSchedule,
            $transferredAppointment->fresh()->scheduled_at->toDateTimeString()
        );
        $this->assertSame(Appointment::STATUS_CONFIRMED, $existingAppointment->fresh()->status);
        $this->assertSame(
            $existingSchedule,
            $existingAppointment->fresh()->scheduled_at->toDateTimeString()
        );
    }

    public function test_property_reassignment_is_rejected_when_transferred_appointments_conflict(): void
    {
        $admin = $this->makeUser('Batch Conflict Admin', ['Admin']);
        $previousAgent = $this->makeUser('Batch Conflict Previous Agent', ['Agent']);
        $destinationAgent = $this->makeUser('Batch Conflict Destination Agent', ['Agent']);
        $firstCustomer = $this->makeUser('First Batch Customer', [CustomerRole::NAME]);
        $secondCustomer = $this->makeUser('Second Batch Customer', [CustomerRole::NAME]);
        $property = $this->createProperty($admin, 'approved');
        PropertyAssignment::create([
            'property_id' => $property->id,
            'agent_id' => $previousAgent->id,
            'assigned_by' => $admin->id,
            'assigned_at' => now(),
        ]);
        $firstInquiry = $this->createAssignedInquiry(
            $property,
            $firstCustomer,
            $previousAgent,
            $admin,
            'new'
        );
        $secondInquiry = $this->createAssignedInquiry(
            $property,
            $secondCustomer,
            $previousAgent,
            $admin,
            'contacted'
        );
        $firstAppointment = $this->createAssignedAppointment(
            $firstInquiry,
            $previousAgent,
            $admin,
            Appointment::STATUS_PENDING
        );
        $secondAppointment = $this->createAssignedAppointment(
            $secondInquiry,
            $previousAgent,
            $admin,
            Appointment::STATUS_RESCHEDULED
        );
        $conflictingSchedule = now()->addDays(8)->setTime(10, 0);
        $firstAppointment->update(['scheduled_at' => $conflictingSchedule]);
        $secondAppointment->update(['scheduled_at' => $conflictingSchedule]);
        $firstSchedule = $firstAppointment->scheduled_at->toDateTimeString();
        $secondSchedule = $secondAppointment->scheduled_at->toDateTimeString();
        $assignmentCounts = [
            PropertyAssignment::query()->count(),
            InquiryAssignment::query()->count(),
            AppointmentAssignment::query()->count(),
            AppointmentHistory::query()->count(),
            AppNotification::query()->count(),
        ];

        $this->actAsRole($admin, 'Admin');
        $this->assertScheduleConflictRejected($property->id, $destinationAgent->id);

        $this->assertSame($assignmentCounts, [
            PropertyAssignment::query()->count(),
            InquiryAssignment::query()->count(),
            AppointmentAssignment::query()->count(),
            AppointmentHistory::query()->count(),
            AppNotification::query()->count(),
        ]);
        $this->assertSame(1, PropertyAssignment::query()
            ->where('property_id', $property->id)
            ->where('agent_id', $previousAgent->id)
            ->whereNull('unassigned_at')
            ->count());

        foreach ([
            [$firstAppointment, Appointment::STATUS_PENDING, $firstSchedule],
            [$secondAppointment, Appointment::STATUS_RESCHEDULED, $secondSchedule],
        ] as [$appointment, $status, $scheduledAt]) {
            $this->assertSame($status, $appointment->fresh()->status);
            $this->assertSame(
                $scheduledAt,
                $appointment->fresh()->scheduled_at->toDateTimeString()
            );
            $this->assertSame(1, AppointmentAssignment::query()
                ->where('appointment_id', $appointment->id)
                ->where('agent_id', $previousAgent->id)
                ->whereNull('unassigned_at')
                ->count());
            $this->assertSame(1, AppointmentAssignment::query()
                ->where('appointment_id', $appointment->id)
                ->count());
        }
    }

    public function test_property_reassignment_rejects_inactive_and_non_agent_users(): void
    {
        $admin = $this->makeUser('Invalid Assignment Admin', ['Admin']);
        $currentAgent = $this->makeUser('Current Assignment Agent', ['Agent']);
        $inactiveAgent = $this->makeUser('Inactive Assignment Agent', ['Agent'], false);
        $customer = $this->makeUser('Invalid Assignment Customer', [CustomerRole::NAME]);
        $property = $this->createProperty($admin, 'approved');
        PropertyAssignment::create([
            'property_id' => $property->id,
            'agent_id' => $currentAgent->id,
            'assigned_by' => $admin->id,
            'assigned_at' => now(),
        ]);

        $this->actAsRole($admin, 'Admin');
        foreach ([$inactiveAgent, $customer] as $invalidAgent) {
            try {
                app(PropertyService::class)->assignAgent($property->id, $invalidAgent->id);
                $this->fail('Invalid or inactive Agent assignment should be rejected.');
            } catch (ValidationException $exception) {
                $this->assertArrayHasKey('agent_id', $exception->errors());
            }
        }

        $this->assertDatabaseCount('property_assignments', 1);
        $this->assertSame(1, PropertyAssignment::query()
            ->where('property_id', $property->id)
            ->where('agent_id', $currentAgent->id)
            ->whereNull('unassigned_at')
            ->count());
        $this->assertDatabaseMissing('audit_logs', [
            'auditable_type' => $property->getMorphClass(),
            'auditable_id' => $property->getKey(),
            'action' => 'property.reassigned',
        ]);
        $this->assertDatabaseCount('notifications', 0);
    }

    public function test_property_unassignment_closes_open_inquiry_and_active_appointment_assignments(): void
    {
        $admin = $this->makeUser('Unassignment Admin', ['Admin']);
        $otherAdmin = $this->makeUser('Other Unassignment Admin', ['Admin']);
        $previousAgent = $this->makeUser('Unassigned Property Agent', ['Agent']);
        $customer = $this->makeUser('Unassignment Customer', [CustomerRole::NAME]);
        $secondCustomer = $this->makeUser('Second Unassignment Customer', [CustomerRole::NAME]);
        $closedCustomer = $this->makeUser('Closed Inquiry Customer', [CustomerRole::NAME]);
        $property = $this->createProperty($admin, 'approved');
        PropertyAssignment::query()->create([
            'property_id' => $property->id,
            'agent_id' => $previousAgent->id,
            'assigned_by' => $admin->id,
            'assigned_at' => now(),
        ]);
        $openInquiry = $this->createAssignedInquiry(
            $property,
            $customer,
            $previousAgent,
            $admin,
            'in_progress'
        );
        $secondOpenInquiry = $this->createAssignedInquiry(
            $property,
            $secondCustomer,
            $previousAgent,
            $admin,
            'new'
        );
        $closedInquiry = $this->createAssignedInquiry(
            $property,
            $closedCustomer,
            $previousAgent,
            $admin,
            'closed'
        );
        $activeAppointments = [
            $this->createAssignedAppointment(
                $openInquiry,
                $previousAgent,
                $admin,
                Appointment::STATUS_PENDING
            ),
            $this->createAssignedAppointment(
                $openInquiry,
                $previousAgent,
                $admin,
                Appointment::STATUS_CONFIRMED
            ),
            $this->createAssignedAppointment(
                $openInquiry,
                $previousAgent,
                $admin,
                Appointment::STATUS_RESCHEDULED
            ),
            $this->createAssignedAppointment(
                $secondOpenInquiry,
                $previousAgent,
                $admin,
                Appointment::STATUS_PENDING
            ),
        ];
        $unchangedAppointments = [
            $this->createAssignedAppointment(
                $openInquiry,
                $previousAgent,
                $admin,
                Appointment::STATUS_COMPLETED
            ),
            $this->createAssignedAppointment(
                $openInquiry,
                $previousAgent,
                $admin,
                Appointment::STATUS_CANCELLED
            ),
            $this->createAssignedAppointment(
                $openInquiry,
                $previousAgent,
                $admin,
                Appointment::STATUS_REJECTED
            ),
            $this->createAssignedAppointment(
                $closedInquiry,
                $previousAgent,
                $admin,
                Appointment::STATUS_PENDING
            ),
        ];
        $appointments = array_merge($activeAppointments, $unchangedAppointments);
        $originalAppointmentValues = collect($appointments)
            ->mapWithKeys(static fn (Appointment $appointment): array => [
                $appointment->id => [
                    'status' => $appointment->status,
                    'scheduled_at' => $appointment->scheduled_at->toDateTimeString(),
                ],
            ])
            ->all();
        foreach ($appointments as $index => $appointment) {
            $customerMessage = 'Customer message '.$index;
            $appointment->update([
                'customer_message' => $customerMessage,
            ]);
            $originalAppointmentValues[$appointment->id]['customer_message'] = $customerMessage;
        }

        $this->actAsRole($admin, 'Admin');
        app(PropertyService::class)->unassignAgent($property->id);

        $this->assertSame(1, PropertyAssignment::query()
            ->where('property_id', $property->id)
            ->where('agent_id', $previousAgent->id)
            ->whereNotNull('unassigned_at')
            ->count());
        $this->assertSame(0, PropertyAssignment::query()
            ->where('property_id', $property->id)
            ->whereNull('unassigned_at')
            ->count());
        $this->assertSame('in_progress', $openInquiry->fresh()->status);
        $this->assertSame(1, InquiryAssignment::query()
            ->where('inquiry_id', $openInquiry->id)
            ->where('agent_id', $previousAgent->id)
            ->whereNotNull('unassigned_at')
            ->count());
        $this->assertSame(0, InquiryAssignment::query()
            ->where('inquiry_id', $openInquiry->id)
            ->whereNull('unassigned_at')
            ->count());
        $this->assertSame('new', $secondOpenInquiry->fresh()->status);
        $this->assertSame(1, InquiryAssignment::query()
            ->where('inquiry_id', $secondOpenInquiry->id)
            ->where('agent_id', $previousAgent->id)
            ->whereNotNull('unassigned_at')
            ->count());
        $this->assertSame(0, InquiryAssignment::query()
            ->where('inquiry_id', $secondOpenInquiry->id)
            ->whereNull('unassigned_at')
            ->count());
        $this->assertSame('closed', $closedInquiry->fresh()->status);
        $this->assertSame(1, InquiryAssignment::query()
            ->where('inquiry_id', $closedInquiry->id)
            ->whereNull('unassigned_at')
            ->count());

        foreach ($activeAppointments as $appointment) {
            $this->assertSame(
                $originalAppointmentValues[$appointment->id]['status'],
                $appointment->fresh()->status
            );
            $this->assertSame(
                $originalAppointmentValues[$appointment->id]['scheduled_at'],
                $appointment->fresh()->scheduled_at->toDateTimeString()
            );
            $this->assertSame(
                $originalAppointmentValues[$appointment->id]['customer_message'],
                $appointment->fresh()->customer_message
            );
            $this->assertSame(1, AppointmentAssignment::query()
                ->where('appointment_id', $appointment->id)
                ->where('agent_id', $previousAgent->id)
                ->whereNotNull('unassigned_at')
                ->count());
            $this->assertSame(0, AppointmentAssignment::query()
                ->where('appointment_id', $appointment->id)
                ->whereNull('unassigned_at')
                ->count());
            $this->assertSame(1, AppointmentAssignment::query()
                ->where('appointment_id', $appointment->id)
                ->count());
        }

        foreach ($unchangedAppointments as $appointment) {
            $this->assertSame(
                $originalAppointmentValues[$appointment->id]['status'],
                $appointment->fresh()->status
            );
            $this->assertSame(
                $originalAppointmentValues[$appointment->id]['scheduled_at'],
                $appointment->fresh()->scheduled_at->toDateTimeString()
            );
            $this->assertSame(
                $originalAppointmentValues[$appointment->id]['customer_message'],
                $appointment->fresh()->customer_message
            );
            $this->assertSame(1, AppointmentAssignment::query()
                ->where('appointment_id', $appointment->id)
                ->where('agent_id', $previousAgent->id)
                ->whereNull('unassigned_at')
                ->count());
            $this->assertSame(1, AppointmentAssignment::query()
                ->where('appointment_id', $appointment->id)
                ->count());
        }

        $this->assertDatabaseCount('inquiry_status_history', 0);
        $this->assertDatabaseCount('appointment_history', 0);
        $this->actAsRole($previousAgent, 'Agent');
        $this->assertFalse(app(InquiryPolicy::class)->view($previousAgent, $openInquiry));
        $this->assertFalse(app(InquiryPolicy::class)->view($previousAgent, $secondOpenInquiry));
        foreach ($activeAppointments as $appointment) {
            $this->assertFalse(
                app(AppointmentPolicy::class)->viewAsAgent($previousAgent, $appointment)
            );
        }

        $this->assertNotificationRecipients('property.unassigned', [$previousAgent->id]);
        $this->assertSame(2, AppNotification::query()
            ->where('type', 'inquiry.unassigned')
            ->where('user_id', $previousAgent->id)
            ->count());
        $this->assertSame(4, AppNotification::query()
            ->where('type', 'appointment.unassigned')
            ->where('user_id', $previousAgent->id)
            ->count());
        $this->assertSame(2, AppNotification::query()
            ->where('type', 'inquiry.agent_unassigned')
            ->whereIn('user_id', [$customer->id, $secondCustomer->id])
            ->count());
        $this->assertDatabaseMissing('notifications', [
            'type' => 'inquiry.agent_unassigned',
            'user_id' => $closedCustomer->id,
        ]);
        $this->assertSame(1, AppNotification::query()
            ->where('type', 'property.assignments_unassigned')
            ->where('user_id', $otherAdmin->id)
            ->count());
        $adminNotification = AppNotification::query()
            ->where('type', 'property.assignments_unassigned')
            ->where('user_id', $otherAdmin->id)
            ->firstOrFail();
        $this->assertSame(2, count($adminNotification->data['affected_inquiry_ids']));
        $this->assertSame(4, count($adminNotification->data['affected_appointment_ids']));
        $this->assertDatabaseMissing('notifications', [
            'type' => 'property.assignments_unassigned',
            'user_id' => $admin->id,
        ]);
    }

    public function test_property_reassignment_rolls_back_all_related_assignments_on_failure(): void
    {
        $admin = $this->makeUser('Rollback Transfer Admin', ['Admin']);
        $previousAgent = $this->makeUser('Rollback Previous Agent', ['Agent']);
        $newAgent = $this->makeUser('Rollback New Agent', ['Agent']);
        $customer = $this->makeUser('Rollback Inquiry Customer', [CustomerRole::NAME]);
        $property = $this->createProperty($admin, 'approved');
        PropertyAssignment::create([
            'property_id' => $property->id,
            'agent_id' => $previousAgent->id,
            'assigned_by' => $admin->id,
            'assigned_at' => now(),
        ]);
        $inquiry = $this->createAssignedInquiry(
            $property,
            $customer,
            $previousAgent,
            $admin,
            'new'
        );
        $appointment = $this->createAssignedAppointment(
            $inquiry,
            $previousAgent,
            $admin,
            Appointment::STATUS_PENDING
        );
        Event::listen(
            'eloquent.creating: '.AppointmentAssignment::class,
            static function (): void {
                throw new RuntimeException('Force appointment assignment rollback.');
            }
        );

        $this->actAsRole($admin, 'Admin');
        try {
            app(PropertyService::class)->assignAgent($property->id, $newAgent->id);
            $this->fail('Assignment failure should roll back Property reassignment.');
        } catch (RuntimeException $exception) {
            $this->assertSame(
                'Force appointment assignment rollback.',
                $exception->getMessage()
            );
        }

        $this->assertSame(1, PropertyAssignment::query()
            ->where('property_id', $property->id)
            ->where('agent_id', $previousAgent->id)
            ->whereNull('unassigned_at')
            ->count());
        $this->assertSame(1, InquiryAssignment::query()
            ->where('inquiry_id', $inquiry->id)
            ->where('agent_id', $previousAgent->id)
            ->whereNull('unassigned_at')
            ->count());
        $this->assertSame(1, AppointmentAssignment::query()
            ->where('appointment_id', $appointment->id)
            ->where('agent_id', $previousAgent->id)
            ->whereNull('unassigned_at')
            ->count());
        $this->assertDatabaseCount('property_assignments', 1);
        $this->assertDatabaseCount('inquiry_assignments', 1);
        $this->assertDatabaseCount('appointment_assignments', 1);
        $this->assertDatabaseCount('notifications', 0);
    }

    public function test_property_unassignment_rolls_back_all_related_changes_on_failure(): void
    {
        $admin = $this->makeUser('Unassignment Rollback Admin', ['Admin']);
        $previousAgent = $this->makeUser('Unassignment Rollback Agent', ['Agent']);
        $customer = $this->makeUser('Unassignment Rollback Customer', [CustomerRole::NAME]);
        $property = $this->createProperty($admin, 'approved');
        PropertyAssignment::query()->create([
            'property_id' => $property->id,
            'agent_id' => $previousAgent->id,
            'assigned_by' => $admin->id,
            'assigned_at' => now(),
        ]);
        $inquiry = $this->createAssignedInquiry(
            $property,
            $customer,
            $previousAgent,
            $admin,
            'new'
        );
        $appointment = $this->createAssignedAppointment(
            $inquiry,
            $previousAgent,
            $admin,
            Appointment::STATUS_PENDING
        );
        Event::listen(
            'eloquent.updated: '.AppointmentAssignment::class,
            static function (): void {
                throw new RuntimeException('Force appointment unassignment rollback.');
            }
        );

        $this->actAsRole($admin, 'Admin');
        try {
            app(PropertyService::class)->unassignAgent($property->id);
            $this->fail('Related assignment failure should roll back Property unassignment.');
        } catch (RuntimeException $exception) {
            $this->assertSame(
                'Force appointment unassignment rollback.',
                $exception->getMessage()
            );
        }

        $this->assertSame(1, PropertyAssignment::query()
            ->where('property_id', $property->id)
            ->where('agent_id', $previousAgent->id)
            ->whereNull('unassigned_at')
            ->count());
        $this->assertSame(1, InquiryAssignment::query()
            ->where('inquiry_id', $inquiry->id)
            ->where('agent_id', $previousAgent->id)
            ->whereNull('unassigned_at')
            ->count());
        $this->assertSame(1, AppointmentAssignment::query()
            ->where('appointment_id', $appointment->id)
            ->where('agent_id', $previousAgent->id)
            ->whereNull('unassigned_at')
            ->count());
        $this->assertDatabaseMissing('audit_logs', [
            'auditable_type' => $property->getMorphClass(),
            'auditable_id' => $property->getKey(),
            'action' => 'property.unassigned',
        ]);
        $this->assertDatabaseCount('notifications', 0);
    }

    public function test_unassignment_notification_failure_rolls_back_the_assignment(): void
    {
        $admin = $this->makeUser('Failing Unassignment Admin', ['Admin']);
        $agent = $this->makeUser('Failing Unassignment Agent', ['Agent']);
        $property = $this->createProperty($admin, 'approved');
        $assignment = PropertyAssignment::create([
            'property_id' => $property->id,
            'agent_id' => $agent->id,
            'assigned_by' => $admin->id,
            'assigned_at' => now(),
        ]);
        $notificationService = Mockery::mock(AppNotificationService::class);
        $notificationService->shouldReceive('createForRecipient')
            ->once()
            ->andThrow(new RuntimeException('Notification write failed'));
        $this->app->instance(AppNotificationService::class, $notificationService);

        $this->actAsRole($admin, 'Admin');

        try {
            app(PropertyService::class)->unassignAgent($property->id);
            $this->fail('Notification failure did not propagate.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Notification write failed', $exception->getMessage());
        }

        $this->assertNull($assignment->fresh()->unassigned_at);
        $this->assertDatabaseMissing('audit_logs', [
            'auditable_type' => $property->getMorphClass(),
            'auditable_id' => $property->getKey(),
            'action' => 'property.unassigned',
        ]);
    }

    public function test_approval_and_rejection_transitions_notify_once_and_exclude_actor(): void
    {
        $admin = $this->makeUser('Review Property Admin', ['Admin']);
        $agent = $this->makeUser('Review Property Agent', ['Agent']);
        $property = $this->createProperty($admin, 'pending');
        PropertyAssignment::create([
            'property_id' => $property->id,
            'agent_id' => $agent->id,
            'assigned_by' => $admin->id,
            'assigned_at' => now(),
        ]);

        $this->actAsRole($admin, 'Admin');
        app(PropertyService::class)->approveProperty($property->id);
        $this->assertSame('approved', $property->fresh()->approval_status);
        $this->assertDatabaseHas('property_approval_history', [
            'property_id' => $property->id,
            'reviewed_by' => $admin->id,
            'previous_status' => 'pending',
            'new_status' => 'approved',
        ]);
        $approvedLog = AuditLog::query()
            ->where('auditable_type', $property->getMorphClass())
            ->where('auditable_id', $property->getKey())
            ->where('action', 'property.approved')
            ->firstOrFail();
        $this->assertSame(['approval_status' => 'pending'], $approvedLog->old_values);
        $this->assertSame(['approval_status' => 'approved'], $approvedLog->new_values);
        $this->assertNotificationRecipients('property.approved', [$agent->id]);

        app(PropertyService::class)->approveProperty($property->id);
        $this->assertDatabaseCount('notifications', 1);
        $this->assertSame(1, AuditLog::query()
            ->where('auditable_type', $property->getMorphClass())
            ->where('auditable_id', $property->getKey())
            ->where('action', 'property.approved')
            ->count());

        AppNotification::query()->delete();
        app(PropertyService::class)->rejectProperty($property->id, 'Incomplete records.');
        $this->assertSame('rejected', $property->fresh()->approval_status);
        $this->assertDatabaseHas('property_approval_history', [
            'property_id' => $property->id,
            'reviewed_by' => $admin->id,
            'previous_status' => 'approved',
            'new_status' => 'rejected',
            'remarks' => 'Incomplete records.',
        ]);
        $rejectedLog = AuditLog::query()
            ->where('auditable_type', $property->getMorphClass())
            ->where('auditable_id', $property->getKey())
            ->where('action', 'property.rejected')
            ->firstOrFail();
        $this->assertSame(['approval_status' => 'approved'], $rejectedLog->old_values);
        $this->assertSame(['approval_status' => 'rejected'], $rejectedLog->new_values);
        $this->assertNotificationRecipients('property.rejected', [$agent->id]);

        app(PropertyService::class)->rejectProperty($property->id, 'Incomplete again.');
        $this->assertDatabaseCount('notifications', 1);
        $this->assertSame(1, AuditLog::query()
            ->where('auditable_type', $property->getMorphClass())
            ->where('auditable_id', $property->getKey())
            ->where('action', 'property.rejected')
            ->count());
    }

    public function test_listing_status_change_notifies_creator_and_agent_but_noop_does_not(): void
    {
        $admin = $this->makeUser('Listing Property Admin', ['Admin']);
        $agent = $this->makeUser('Listing Property Agent', ['Agent']);
        $property = $this->createProperty($admin, 'approved');
        PropertyAssignment::create([
            'property_id' => $property->id,
            'agent_id' => $agent->id,
            'assigned_by' => $admin->id,
            'assigned_at' => now(),
        ]);
        $listing = $property->listings()->firstOrFail();

        $this->actAsRole($agent, 'Agent');
        app(PropertyListingService::class)->updateForProperty(
            $property->id,
            $listing->id,
            ['listing_status' => 'sold']
        );
        $listing->refresh();
        $this->assertSame('sold', $listing->listing_status);
        $auditLog = AuditLog::query()
            ->where('auditable_type', $property->getMorphClass())
            ->where('auditable_id', $property->getKey())
            ->where('action', 'property.updated')
            ->firstOrFail();
        $this->assertSame(
            'available',
            $auditLog->old_values['listings'][$listing->id]['listing_status']
        );
        $this->assertSame(
            'sold',
            $auditLog->new_values['listings'][$listing->id]['listing_status']
        );
        $this->assertNotificationRecipients('property.listing_status_changed', [$admin->id]);

        AppNotification::query()->delete();
        app(PropertyListingService::class)->updateForProperty(
            $property->id,
            $listing->id,
            ['listing_status' => 'sold']
        );
        $this->assertDatabaseCount('notifications', 0);
        $this->assertSame(1, AuditLog::query()
            ->where('auditable_type', $property->getMorphClass())
            ->where('auditable_id', $property->getKey())
            ->where('action', 'property.updated')
            ->count());
    }

    public function test_adding_a_property_listing_is_audited(): void
    {
        $admin = $this->makeUser('Listing Creation Admin', ['Admin']);
        $property = $this->createProperty($admin, 'approved');
        $this->actAsRole($admin, 'Admin');

        $listing = app(PropertyListingService::class)->createForProperty($property, [
            'purpose' => 'rent',
            'price' => 1800,
            'currency' => 'MMK',
            'listing_status' => 'available',
        ]);

        $auditLog = AuditLog::query()
            ->where('auditable_type', $property->getMorphClass())
            ->where('auditable_id', $property->getKey())
            ->where('action', 'property.updated')
            ->firstOrFail();
        $this->assertNull($auditLog->old_values);
        $listingValues = $auditLog->new_values['listings'][$listing->getKey()];
        $this->assertSame('rent', $listingValues['purpose']);
        $this->assertSame('1800.00', $listingValues['price']);
        $this->assertSame('MMK', $listingValues['currency']);
        $this->assertSame('available', $listingValues['listing_status']);
        $this->assertSame($admin->getKey(), $auditLog->user_id);
    }

    public function test_soft_delete_notifies_creator_and_current_agent_and_rolls_back_on_notification_failure(): void
    {
        $admin = $this->makeUser('Delete Property Admin', ['Admin']);
        $agent = $this->makeUser('Delete Property Agent', ['Agent']);
        $property = $this->createProperty($admin, 'approved');
        PropertyAssignment::create([
            'property_id' => $property->id,
            'agent_id' => $agent->id,
            'assigned_by' => $admin->id,
            'assigned_at' => now(),
        ]);

        $this->actAsRole($admin, 'Admin');
        app(PropertyService::class)->delete($property->id);
        $this->assertSoftDeleted('properties', ['id' => $property->id]);
        $deletedLog = AuditLog::query()
            ->where('auditable_type', $property->getMorphClass())
            ->where('auditable_id', $property->getKey())
            ->where('action', 'property.deleted')
            ->firstOrFail();
        $this->assertSame($property->title, $deletedLog->old_values['title']);
        $this->assertNull($deletedLog->new_values);
        $this->assertSame(1, AuditLog::query()
            ->where('auditable_type', $property->getMorphClass())
            ->where('auditable_id', $property->getKey())
            ->count());
        $this->assertNotificationRecipients('property.deleted', [$agent->id]);
        $deletedNotification = AppNotification::query()
            ->where('type', 'property.deleted')
            ->where('user_id', $agent->id)
            ->firstOrFail();

        $this->actingAs($agent)
            ->getJson(route('notifications.index'))
            ->assertOk()
            ->assertJsonPath('data.0.data.property', $property->title)
            ->assertJsonPath('data.0.data.property_reference', $property->property_code)
            ->assertJsonPath('data.0.data.property_address', $property->address->formattedLocation())
            ->assertJsonPath('data.0.data.property_category', $property->category->name)
            ->assertJsonPath('data.0.data.property_owner', $property->owner->name)
            ->assertJsonMissingPath('data.0.data.property_id');

        $this->actingAs($agent)
            ->postJson(route('notifications.read', $deletedNotification->id))
            ->assertOk()
            ->assertJsonPath('notification.data.property', $property->title)
            ->assertJsonMissingPath('notification.data.property_id');

        $this->actAsRole($admin, 'Admin');
        $propertyTwo = $this->createProperty($admin, 'approved');
        PropertyAssignment::create([
            'property_id' => $propertyTwo->id,
            'agent_id' => $agent->id,
            'assigned_by' => $admin->id,
            'assigned_at' => now(),
        ]);
        $notificationCount = AppNotification::query()
            ->where('type', 'property.deleted')
            ->count();
        $this->failNotificationWrites();

        try {
            app(PropertyService::class)->delete($propertyTwo->id);
            $this->fail('Notification failure should roll back property deletion.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Force Property notification rollback.', $exception->getMessage());
        }

        $this->assertNotSoftDeleted('properties', ['id' => $propertyTwo->id]);
        $this->assertDatabaseMissing('audit_logs', [
            'auditable_type' => $propertyTwo->getMorphClass(),
            'auditable_id' => $propertyTwo->getKey(),
            'action' => 'property.deleted',
        ]);
        $this->assertSame(
            $notificationCount,
            AppNotification::query()->where('type', 'property.deleted')->count()
        );
    }

    public function test_duplicate_creator_agent_is_notified_once_and_inactive_recipient_is_skipped(): void
    {
        $agent = $this->makeUser('Same Creator Agent', ['Agent']);
        $inactiveAgent = $this->makeUser('Inactive Listing Agent', ['Agent'], false);
        $property = $this->createProperty($agent, 'pending');
        PropertyAssignment::create([
            'property_id' => $property->id,
            'agent_id' => $agent->id,
            'assigned_by' => $agent->id,
            'assigned_at' => now(),
        ]);

        $this->actAsRole($this->makeUser('Duplicate Admin', ['Admin']), 'Admin');
        app(PropertyService::class)->approveProperty($property->id);
        $this->assertNotificationRecipients('property.approved', [$agent->id]);
        $this->assertDatabaseMissing('notifications', [
            'type' => 'property.approved',
            'user_id' => $inactiveAgent->id,
        ]);
    }

    public function test_approval_notification_failure_rolls_back_state_and_history(): void
    {
        $admin = $this->makeUser('Rollback Property Admin', ['Admin']);
        $agent = $this->makeUser('Rollback Property Agent', ['Agent']);
        $property = $this->createProperty($admin, 'pending');
        PropertyAssignment::create([
            'property_id' => $property->id,
            'agent_id' => $agent->id,
            'assigned_by' => $admin->id,
            'assigned_at' => now(),
        ]);
        $this->actAsRole($admin, 'Admin');
        $this->failNotificationWrites();

        try {
            app(PropertyService::class)->approveProperty($property->id);
            $this->fail('Notification failure should roll back approval.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Force Property notification rollback.', $exception->getMessage());
        }

        $this->assertSame('pending', $property->fresh()->approval_status);
        $this->assertDatabaseCount('property_approval_history', 0);
        $this->assertDatabaseMissing('audit_logs', [
            'auditable_type' => $property->getMorphClass(),
            'auditable_id' => $property->getKey(),
            'action' => 'property.approved',
        ]);
        $this->assertDatabaseCount('notifications', 0);
    }

    private function payload(): array
    {
        $suffix = Str::lower(Str::random(8));
        $category = PropertyCategory::create([
            'name' => 'Property Notification '.$suffix,
            'slug' => 'property-notification-'.$suffix,
            'is_active' => true,
        ]);
        $owner = PropertyOwner::create(['name' => 'Notification Owner '.$suffix]);

        return [
            'category_id' => $category->id,
            'owner_id' => $owner->id,
            'title' => 'Property Notification '.$suffix,
            'description' => 'Property notification test.',
            'bedrooms' => 3,
            'bathrooms' => 2,
            'garage_spaces' => 1,
            'address_id' => $this->createAddress($suffix)->id,
            'purpose' => 'sale',
            'price' => 250000,
            'currency' => 'MMK',
            'listing_status' => 'available',
        ];
    }

    private function createProperty(User $creator, string $approvalStatus): Property
    {
        $payload = $this->payload();
        $suffix = Str::lower(Str::random(8));

        $property = Property::create([
            'category_id' => $payload['category_id'],
            'owner_id' => $payload['owner_id'],
            'created_by' => $creator->id,
            'property_code' => 'NOTIFY-'.$suffix,
            'title' => 'Notification Property '.$suffix,
            'slug' => 'notification-property-'.$suffix,
            'description' => 'Property notification test.',
            'garage_spaces' => 1,
            'address_id' => $payload['address_id'],
            'approval_status' => $approvalStatus,
            'reviewed_at' => $approvalStatus === 'approved' ? now() : null,
        ]);
        $property->listings()->create([
            'purpose' => 'sale',
            'price' => 250000,
            'currency' => 'MMK',
            'listing_status' => 'available',
        ]);
        return $property;
    }

    private function assertScheduleConflictRejected(int $propertyId, int $agentId): void
    {
        try {
            app(PropertyService::class)->assignAgent($propertyId, $agentId);
            $this->fail('Property reassignment should be rejected because of an appointment schedule conflict.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('agent_id', $exception->errors());
            $this->assertStringContainsString(
                'schedule conflict',
                strtolower($exception->errors()['agent_id'][0])
            );
        }
    }

    private function createAssignedInquiry(
        Property $property,
        User $customer,
        User $agent,
        User $admin,
        string $status
    ): Inquiry {
        $inquiry = Inquiry::query()->create([
            'property_listing_id' => $property->listings()->firstOrFail()->id,
            'customer_id' => $customer->id,
            'subject' => 'Property assignment inquiry '.Str::random(8),
            'status' => $status,
            'source' => 'test',
        ]);
        InquiryAssignment::query()->create([
            'inquiry_id' => $inquiry->id,
            'agent_id' => $agent->id,
            'assigned_by' => $admin->id,
            'assigned_at' => now(),
            'unassigned_at' => null,
        ]);

        return $inquiry;
    }

    private function createAssignedAppointment(
        Inquiry $inquiry,
        User $agent,
        User $admin,
        string $status
    ): Appointment {
        $appointment = Appointment::query()->create([
            'inquiry_id' => $inquiry->id,
            'appointment_type' => 'property_viewing',
            'scheduled_at' => now()->addDays(5)->setTime(10, 0),
            'duration_minutes' => 60,
            'status' => $status,
            'location' => 'Main entrance',
            'notes' => 'Original internal notes.',
            'created_by' => $admin->id,
        ]);
        AppointmentAssignment::query()->create([
            'appointment_id' => $appointment->id,
            'agent_id' => $agent->id,
            'assigned_by' => $admin->id,
            'assigned_at' => now(),
            'unassigned_at' => null,
        ]);

        return $appointment;
    }

    private function createAddress(string $suffix): Address
    {
        $country = Country::create(['name' => 'Notification Country '.$suffix]);
        $state = State::create([
            'country_id' => $country->id,
            'name' => 'Notification State '.$suffix,
        ]);
        $district = District::create([
            'state_region_id' => $state->id,
            'name' => 'Notification District '.$suffix,
        ]);
        $township = Township::create([
            'district_id' => $district->id,
            'name' => 'Notification Township '.$suffix,
        ]);
        $ward = Ward::create([
            'township_id' => $township->id,
            'name' => 'Notification Ward '.$suffix,
        ]);
        return Address::create([
            'ward_id' => $ward->id,
            'address_line' => 'Notification Avenue '.$suffix,
        ]);
    }

    private function makeUser(string $name, array $roles, bool $active = true): User
    {
        $user = User::factory()->create(['name' => $name]);
        $user->forceFill(['is_active' => $active])->save();
        foreach ($roles as $roleName) {
            $role = Role::query()->firstOrCreate([
                'name' => $roleName,
                'guard_name' => 'web',
            ]);
            $user->assignRole($role);
        }
        return $user;
    }

    private function actAsRole(User $user, string $roleName): void
    {
        $role = $user->roles()
            ->where('name', $roleName)
            ->where('guard_name', 'web')
            ->firstOrFail();
        $this->actingAs($user)->withSession(['active_role_id' => $role->id]);
    }

    private function failNotificationWrites(): void
    {
        Event::listen('eloquent.creating: '.AppNotification::class, static function (): void {
            throw new RuntimeException('Force Property notification rollback.');
        });
    }

    private function assertNotificationRecipients(string $type, array $recipientIds): void
    {
        $actual = AppNotification::query()
            ->where('type', $type)
            ->pluck('user_id')
            ->map(fn ($id): int => (int) $id)
            ->sort()
            ->values()
            ->all();
        sort($recipientIds);
        $this->assertSame($recipientIds, $actual);
    }
}
