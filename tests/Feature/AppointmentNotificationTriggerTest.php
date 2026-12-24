<?php

namespace Tests\Feature;

use App\Models\Address;
use App\Models\AppNotification;
use App\Models\Appointment;
use App\Models\AppointmentAssignment;
use App\Models\AuditLog;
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
use App\Support\CustomerRole;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Tests\TestCase;

class AppointmentNotificationTriggerTest extends TestCase
{
    use RefreshDatabase;

    public function test_creation_notifies_the_customer_and_assigned_agent(): void
    {
        [$admin, $customer, $agent] = $this->makeActors();
        $inquiry = $this->createInquiry($customer);
        $this->assignPropertyAgent($inquiry, $agent, $admin);
        $this->asRole($admin);

        $appointment = app(AppointmentService::class)->createAppointment(
            $this->appointmentPayload($inquiry),
            $admin
        );

        $this->assertDatabaseCount('notifications', 2);
        $this->assertNotificationRecipientIds('appointment.created', [$customer->id, $agent->id]);
        $this->assertDatabaseHas('notifications', [
            'type' => 'appointment.created',
            'user_id' => $customer->id,
        ]);
        $this->assertSame($appointment->id, AppNotification::query()
            ->where('type', 'appointment.created')
            ->firstOrFail()
            ->data['appointment_id']);
        $auditLog = AuditLog::query()
            ->where('action', 'appointment.created')
            ->where('auditable_type', $appointment->getMorphClass())
            ->where('auditable_id', $appointment->getKey())
            ->firstOrFail();
        $this->assertSame($admin->getKey(), $auditLog->user_id);
        $this->assertSame(Appointment::STATUS_ASSIGNED, $auditLog->new_values['status']);
        $this->assertSame(1, AuditLog::query()
            ->where('auditable_type', $appointment->getMorphClass())
            ->where('auditable_id', $appointment->getKey())
            ->count());
    }

    public function test_inactive_recipients_are_excluded(): void
    {
        [$admin, $customer, $agent] = $this->makeActors();
        $inactiveCustomer = $this->makeUser('Inactive Customer', CustomerRole::NAME, false);
        $inactiveAgent = $this->makeUser('Inactive Agent', 'Agent', false);
        $this->asRole($admin);

        $inquiry = $this->createInquiry($inactiveCustomer);
        $this->assignPropertyAgent($inquiry, $agent, $admin);
        app(AppointmentService::class)->createAppointment(
            $this->appointmentPayload($inquiry),
            $admin
        );

        $this->assertDatabaseCount('notifications', 1);
        $this->assertDatabaseHas('notifications', [
            'type' => 'appointment.created',
            'user_id' => $agent->id,
        ]);
        $this->assertDatabaseMissing('notifications', [
            'type' => 'appointment.created',
            'user_id' => $inactiveCustomer->id,
        ]);

        $activeInquiry = $this->createInquiry($customer);
        $this->assignPropertyAgent($activeInquiry, $inactiveAgent, $admin);
        $appointment = app(AppointmentService::class)->createAppointment(
            $this->appointmentPayload($activeInquiry),
            $admin
        );

        $this->assertNull($appointment->activeAssignment);
        $this->assertDatabaseHas('notifications', [
            'type' => 'appointment.requested',
            'user_id' => $admin->id,
        ]);
        $this->assertDatabaseMissing('notifications', [
            'type' => 'appointment.created',
            'user_id' => $customer->id,
        ]);
        $this->assertDatabaseMissing('notifications', [
            'type' => 'appointment.created',
            'user_id' => $inactiveAgent->id,
        ]);
    }

    public function test_creation_uses_the_property_agent_and_ignores_inquiry_or_submitted_agents(): void
    {
        [$admin, $customer, $agent] = $this->makeActors();
        $otherAgent = $this->makeUser('Submitted Agent', 'Agent', true);
        $inquiry = $this->createInquiry($customer);
        $assignment = $this->assignPropertyAgent($inquiry, $agent, $admin);
        $this->createInquiryAssignment($inquiry, $otherAgent, $admin);
        $this->asRole($admin);

        $appointment = app(AppointmentService::class)->createAppointment(
            array_merge($this->appointmentPayload($inquiry), ['agent_id' => $otherAgent->id]),
            $admin
        );

        $persisted = $appointment->activeAssignment()->firstOrFail();
        $this->assertSame($assignment->agent_id, $persisted->agent_id);
        $this->assertDatabaseHas('notifications', [
            'type' => 'appointment.created',
            'user_id' => $agent->id,
        ]);
        $this->assertDatabaseMissing('notifications', [
            'type' => 'appointment.created',
            'user_id' => $otherAgent->id,
        ]);
    }

    public function test_admin_update_cannot_override_the_current_appointment_agent(): void
    {
        [$admin, $customer, $oldAgent] = $this->makeActors();
        $newAgent = $this->makeUser('New Agent', 'Agent', true);
        $appointment = $this->createAppointment($customer, $oldAgent, $admin);
        $this->asRole($admin);

        app(AppointmentService::class)->updateAppointment(
            $appointment->id,
            $this->updatePayload($appointment, [
                'agent_id' => $newAgent->id,
                'location' => 'Updated location',
            ]),
            $admin
        );

        $this->assertNotificationRecipientIds('appointment.updated', [$customer->id, $oldAgent->id]);
        $this->assertDatabaseMissing('notifications', [
            'type' => 'appointment.reassigned',
            'user_id' => $newAgent->id,
        ]);
        $this->assertSame($oldAgent->id, $appointment->fresh()->activeAssignment->agent_id);
        $this->assertDatabaseCount('appointment_assignments', 1);
    }

    public function test_identical_update_creates_no_duplicate_notification(): void
    {
        [$admin, $customer, $agent] = $this->makeActors();
        $appointment = $this->createAppointment($customer, $agent, $admin);
        $this->asRole($admin);

        app(AppointmentService::class)->updateAppointment(
            $appointment->id,
            $this->updatePayload($appointment),
            $admin
        );

        $this->assertDatabaseCount('notifications', 0);
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_meaningful_schedule_details_update_notifies_customer_and_current_agent(): void
    {
        [$admin, $customer, $agent] = $this->makeActors();
        $appointment = $this->createAppointment($customer, $agent, $admin);
        $this->asRole($admin);

        app(AppointmentService::class)->updateAppointment(
            $appointment->id,
            $this->updatePayload($appointment, [
                'scheduled_at' => now()->next(Carbon::MONDAY)->setTime(10, 0)->format('Y-m-d\TH:i'),
                'location' => 'New location',
                'notes' => 'Updated notes',
            ]),
            $admin
        );

        $this->assertNotificationRecipientIds('appointment.updated', [$customer->id, $agent->id]);
        $this->assertDatabaseCount('notifications', 2);
    }

    public function test_identical_update_creates_no_notification(): void
    {
        [$admin, $customer, $agent] = $this->makeActors();
        $appointment = $this->createAppointment($customer, $agent, $admin);
        $this->asRole($admin);
        $payload = $this->updatePayload($appointment);

        app(AppointmentService::class)->updateAppointment($appointment->id, $payload, $admin);

        $this->assertDatabaseCount('notifications', 0);
    }

    public function test_schedule_update_with_a_forged_agent_notifies_the_current_agent_only(): void
    {
        [$admin, $customer, $oldAgent] = $this->makeActors();
        $newAgent = $this->makeUser('Combined Agent', 'Agent', true);
        $appointment = $this->createAppointment($customer, $oldAgent, $admin);
        $this->asRole($admin);

        app(AppointmentService::class)->updateAppointment(
            $appointment->id,
            $this->updatePayload($appointment, [
                'agent_id' => $newAgent->id,
                'location' => 'Combined location',
                'scheduled_at' => now()->next(Carbon::MONDAY)->addWeek()->setTime(10, 0)->format('Y-m-d\TH:i'),
            ]),
            $admin
        );

        $this->assertDatabaseCount('notifications', 2);
        $this->assertNotificationRecipientIds('appointment.updated', [$customer->id, $oldAgent->id]);
        $this->assertDatabaseMissing('notifications', ['type' => 'appointment.reassigned']);
        $this->assertSame($oldAgent->id, $appointment->fresh()->activeAssignment->agent_id);
    }

    public function test_agent_confirmation_notifies_customer_and_excludes_agent_actor(): void
    {
        [$admin, $customer, $agent] = $this->makeActors();
        $appointment = $this->createAppointment($customer, $agent, $admin);
        $this->asRole($agent);

        app(AppointmentService::class)->updateAgentAppointmentStatus(
            $agent,
            $appointment->id,
            Appointment::STATUS_CONFIRMED
        );

        $this->assertNotificationRecipientIds('appointment.status_changed', [$customer->id]);
        $this->assertDatabaseMissing('notifications', [
            'type' => 'appointment.status_changed',
            'user_id' => $agent->id,
        ]);
        $auditLog = AuditLog::query()
            ->where('action', 'appointment.status_changed')
            ->where('auditable_type', $appointment->getMorphClass())
            ->where('auditable_id', $appointment->getKey())
            ->firstOrFail();
        $this->assertSame($agent->getKey(), $auditLog->user_id);
        $this->assertSame(Appointment::STATUS_LEGACY_PENDING, $auditLog->old_values['status']);
        $this->assertSame(Appointment::STATUS_CONFIRMED, $auditLog->new_values['status']);
    }

    public function test_agent_completion_notifies_customer(): void
    {
        [$admin, $customer, $agent] = $this->makeActors();
        $appointment = $this->createAppointment($customer, $agent, $admin, [
            'status' => Appointment::STATUS_CONFIRMED,
            'scheduled_at' => now()->subHour(),
        ]);
        $this->asRole($agent);

        app(AppointmentService::class)->updateAgentAppointmentStatus(
            $agent,
            $appointment->id,
            Appointment::STATUS_IN_PROGRESS
        );

        app(AppointmentService::class)->updateAgentAppointmentStatus(
            $agent,
            $appointment->id,
            Appointment::STATUS_COMPLETED
        );

        $this->assertSame(
            2,
            AppNotification::query()
                ->where('type', 'appointment.status_changed')
                ->where('user_id', $customer->id)
                ->count()
        );
    }

    public function test_admin_cancellation_notifies_customer_and_current_agent(): void
    {
        [$admin, $customer, $agent] = $this->makeActors();
        $appointment = $this->createAppointment($customer, $agent, $admin, [
            'status' => Appointment::STATUS_CONFIRMED,
        ]);
        $this->asRole($admin);

        app(AppointmentService::class)->cancelAppointment(
            $appointment->id,
            'The customer no longer needs the viewing.',
            $admin
        );

        $this->assertNotificationRecipientIds('appointment.cancelled', [$customer->id, $agent->id]);
        $auditLog = AuditLog::query()
            ->where('action', 'appointment.cancelled')
            ->where('auditable_type', $appointment->getMorphClass())
            ->where('auditable_id', $appointment->getKey())
            ->firstOrFail();
        $this->assertSame($admin->getKey(), $auditLog->user_id);
        $this->assertSame(Appointment::STATUS_CONFIRMED, $auditLog->old_values['status']);
        $this->assertSame(Appointment::STATUS_CANCELLED, $auditLog->new_values['status']);
    }

    public function test_repeated_or_rejected_cancellation_creates_no_notification(): void
    {
        [$admin, $customer, $agent] = $this->makeActors();
        $appointment = $this->createAppointment($customer, $agent, $admin, [
            'status' => Appointment::STATUS_CANCELLED,
        ]);
        $this->asRole($admin);

        try {
            app(AppointmentService::class)->cancelAppointment(
                $appointment->id,
                'Attempting a second cancellation.',
                $admin
            );
            $this->fail('Repeated cancellation should be rejected.');
        } catch (ValidationException) {
        }

        $this->assertDatabaseCount('notifications', 0);
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_notification_writes_roll_back_with_the_appointment_transaction(): void
    {
        [$admin, $customer, $agent] = $this->makeActors();
        $inquiry = $this->createInquiry($customer);
        $this->assignPropertyAgent($inquiry, $agent, $admin);
        $this->asRole($admin);

        Event::listen('eloquent.creating: '.AppNotification::class, static function (): void {
            throw new RuntimeException('Force notification write rollback.');
        });

        try {
            app(AppointmentService::class)->createAppointment(
                $this->appointmentPayload($inquiry),
                $admin
            );
            $this->fail('Notification write failure should bubble up.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Force notification write rollback.', $exception->getMessage());
        }

        $this->assertDatabaseCount('appointments', 0);
        $this->assertDatabaseCount('appointment_assignments', 0);
        $this->assertDatabaseCount('appointment_history', 0);
        $this->assertDatabaseCount('notifications', 0);
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_existing_customer_ownership_and_agent_assignment_authorization_remain_unchanged(): void
    {
        [$admin, $customer, $agent] = $this->makeActors();
        $otherAgent = $this->makeUser('Other Agent', 'Agent', true);
        $appointment = $this->createAppointment($customer, $agent, $admin);

        $this->asRole($otherAgent);
        try {
            app(AppointmentService::class)->updateAgentAppointmentStatus(
                $otherAgent,
                $appointment->id,
                Appointment::STATUS_CONFIRMED
            );
            $this->fail('An unassigned Agent must not update the Appointment.');
        } catch (ModelNotFoundException) {
        }

        $this->assertDatabaseCount('notifications', 0);
        $this->assertSame($customer->id, $appointment->inquiry->customer_id);
        $this->assertSame($agent->id, $appointment->activeAssignment->agent_id);
    }

    private function assertNotificationRecipientIds(string $type, array $expectedIds): void
    {
        $actualIds = AppNotification::query()
            ->where('type', $type)
            ->pluck('user_id')
            ->map(static fn ($id): int => (int) $id)
            ->sort()
            ->values()
            ->all();
        sort($expectedIds);

        $this->assertSame($expectedIds, $actualIds);
    }

    private function makeActors(): array
    {
        $admin = $this->makeUser('Notification Admin', 'Admin', true);
        $customer = $this->makeUser('Notification Customer', CustomerRole::NAME, true);
        $agent = $this->makeUser('Notification Agent', 'Agent', true);

        $admin->givePermissionTo(Permission::query()->firstOrCreate([
            'name' => 'manage appointments',
            'guard_name' => 'web',
        ]));

        return [$admin, $customer, $agent];
    }

    private function makeUser(string $name, string $roleName, bool $active): User
    {
        $role = Role::query()->firstOrCreate([
            'name' => $roleName,
            'guard_name' => 'web',
        ]);
        $user = User::factory()->create(['name' => $name]);
        $user->forceFill(['is_active' => $active])->save();
        $user->assignRole($role);

        return $user;
    }

    private function asRole(User $user): void
    {
        $role = $user->roles()->where('guard_name', 'web')->firstOrFail();
        $this->actingAs($user)->withSession(['active_role_id' => $role->id]);
        request()->attributes->remove('activeRole');
        request()->attributes->remove('availableRoles');
    }

    private function createAppointment(
        User $customer,
        User $agent,
        User $admin,
        array $attributes = []
    ): Appointment {
        $inquiry = $this->createInquiry($customer);
        $appointment = Appointment::query()->create(array_replace([
            'inquiry_id' => $inquiry->id,
            'appointment_type' => 'property_viewing',
            'scheduled_at' => now()->addDays(3)->setTime(10, 0),
            'duration_minutes' => 60,
            'status' => Appointment::STATUS_LEGACY_PENDING,
            'location' => 'Main entrance',
            'notes' => 'Original notes',
            'created_by' => $admin->id,
        ], $attributes));
        AppointmentAssignment::query()->create([
            'appointment_id' => $appointment->id,
            'agent_id' => $agent->id,
            'assigned_by' => $admin->id,
            'assigned_at' => now(),
            'unassigned_at' => null,
        ]);

        return $appointment->fresh(['inquiry.customer', 'activeAssignment.agent']);
    }

    private function appointmentPayload(Inquiry $inquiry): array
    {
        return [
            'inquiry_id' => $inquiry->id,
            'appointment_type' => 'property_viewing',
            'scheduled_at' => now()->addDay()->setTime(14, 30)->format('Y-m-d\TH:i'),
            'duration_minutes' => 60,
            'location' => 'Main entrance',
            'notes' => 'Customer instructions.',
        ];
    }

    private function updatePayload(Appointment $appointment, array $overrides = []): array
    {
        return array_replace([
            'appointment_type' => $appointment->appointment_type,
            'scheduled_at' => $appointment->scheduled_at?->format('Y-m-d\TH:i'),
            'duration_minutes' => $appointment->duration_minutes,
            'location' => $appointment->location,
            'notes' => $appointment->notes,
        ], $overrides);
    }

    private function createInquiryAssignment(Inquiry $inquiry, User $agent, User $admin): void
    {
        $inquiry->assignments()->create([
            'agent_id' => $agent->id,
            'assigned_by' => $admin->id,
            'assigned_at' => now(),
            'unassigned_at' => null,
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

    private function createInquiry(User $customer): Inquiry
    {
        $suffix = Str::lower(Str::random(8));
        $category = PropertyCategory::query()->create([
            'name' => 'Residence '.$suffix,
            'slug' => 'residence-'.$suffix,
            'is_active' => true,
        ]);
        $owner = PropertyOwner::query()->create(['name' => 'Owner '.$suffix]);
        $property = Property::query()->create([
            'category_id' => $category->id,
            'owner_id' => $owner->id,
            'created_by' => User::factory()->create()->id,
            'property_code' => 'ANT-'.Str::upper($suffix),
            'title' => 'Appointment Notification Residence '.$suffix,
            'slug' => 'appointment-notification-'.$suffix,
            'description' => 'An appointment notification test residence.',
            'bedrooms' => 3,
            'bathrooms' => 2,
            'garage_spaces' => 1,
            'address_id' => $this->createAddress()->id,
            'approval_status' => 'approved',
            'reviewed_at' => now(),
        ]);
        $listing = PropertyListing::query()->create([
            'property_id' => $property->id,
            'purpose' => 'sale',
            'price' => 250000,
            'currency' => 'MMK',
            'listing_status' => 'available',
        ]);

        return Inquiry::query()->create([
            'property_listing_id' => $listing->id,
            'customer_id' => $customer->id,
            'subject' => 'Appointment notification inquiry '.$suffix,
            'status' => 'new',
            'source' => 'test',
        ]);
    }

    private function createAddress(): Address
    {
        $suffix = Str::lower(Str::random(8));
        $country = Country::query()->create(['name' => 'Country '.$suffix]);
        $state = State::query()->create([
            'country_id' => $country->id,
            'name' => 'State '.$suffix,
        ]);
        $district = District::query()->create([
            'state_region_id' => $state->id,
            'name' => 'District '.$suffix,
        ]);
        $township = Township::query()->create([
            'district_id' => $district->id,
            'name' => 'Township '.$suffix,
        ]);
        $ward = Ward::query()->create([
            'township_id' => $township->id,
            'name' => 'Ward '.$suffix,
        ]);

        return Address::query()->create([
            'ward_id' => $ward->id,
            'address_line' => 'Appointment Notification Avenue '.$suffix,
        ]);
    }
}
