<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\AppointmentProposal;
use App\Models\Inquiry;
use App\Models\User;
use App\Repositories\Interfaces\AppointmentRepositoryInterface;
use App\Repositories\PropertyRepository;
use App\Services\AppNotificationService;
use App\Support\AdminDashboardAccess;
use App\Support\CustomerRole;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AppointmentService
{
    protected AppointmentRepositoryInterface $appointmentRepository;

    protected AppNotificationService $appNotificationService;

    protected PropertyRepository $propertyRepository;

    public function __construct(
        AppointmentRepositoryInterface $appointmentRepository,
        AppNotificationService $appNotificationService,
        PropertyRepository $propertyRepository
    ) {
        $this->appointmentRepository = $appointmentRepository;
        $this->appNotificationService = $appNotificationService;
        $this->propertyRepository = $propertyRepository;
    }

    /**
     * @return array{
     *     appointments: LengthAwarePaginator,
     *     statuses: Collection,
     *     appointmentTypes: Collection,
     *     agents: Collection,
     *     statistics: array{total: int, by_status: Collection},
     *     selectedAppointment: Appointment|null
     * }
     */
    public function getAdminListing(array $filters, ?int $appointmentId = null): array
    {
        return [
            'appointments' => $this->appointmentRepository->getPaginatedAppointments($filters),
            'statuses' => $this->appointmentRepository->getStatuses(),
            'appointmentTypes' => $this->appointmentRepository->getAppointmentTypes(),
            'agents' => $this->appointmentRepository->getAgents(),
            'statistics' => $this->appointmentRepository->getStatistics(),
            'selectedAppointment' => $appointmentId === null
                ? null
                : $this->appointmentRepository->findWithAdminRelations($appointmentId),
        ];
    }

    /**
     * @return array{
     *     eligibleInquiries: Collection
     * }
     */
    public function getCreateFormData(): array
    {
        return [
            'eligibleInquiries' => $this->appointmentRepository->getEligibleInquiriesForAppointment(),
        ];
    }

    public function getAppointmentDetails(int $id): Appointment
    {
        return $this->appointmentRepository->findWithAdminRelations($id);
    }

    /**
     * @return array{
     *     appointments: LengthAwarePaginator,
     *     statuses: Collection,
     *     appointmentTypes: Collection
     * }
     */
    public function getAgentListing(User $agent, array $filters): array
    {
        $agentId = (int) $agent->getKey();

        return [
            'appointments' => $this->appointmentRepository->getPaginatedAgentAppointments($agentId, $filters),
            'statuses' => $this->appointmentRepository->getAgentAppointmentStatuses($agentId),
            'appointmentTypes' => $this->appointmentRepository->getAgentAppointmentTypes($agentId),
        ];
    }

    public function getAgentAppointmentDetails(User $agent, int $id): Appointment
    {
        return $this->appointmentRepository->findAgentAppointment((int) $agent->getKey(), $id);
    }

    /**
     * @return array{total: int, pending: int, confirmed: int, completed: int, upcoming: int}
     */
    public function getAgentAppointmentSummary(User $agent): array
    {
        return $this->appointmentRepository->getAgentAppointmentSummary(
            (int) $agent->getKey()
        );
    }

    /**
     * @return array{
     *     appointments: LengthAwarePaginator,
     *     statuses: Collection,
     *     appointmentTypes: Collection
     * }
     */
    public function getCustomerListing(User $customer, array $filters, int $perPage = 10): array
    {
        $customerId = (int) $customer->getKey();

        return [
            'appointments' => $this->appointmentRepository->getPaginatedCustomerAppointments(
                $customerId,
                $filters,
                $perPage
            ),
            'statuses' => $this->appointmentRepository->getCustomerAppointmentStatuses($customerId),
            'appointmentTypes' => $this->appointmentRepository->getCustomerAppointmentTypes($customerId),
        ];
    }

    public function getCustomerAppointmentDetails(User $customer, int $id): Appointment
    {
        return $this->appointmentRepository->findCustomerAppointment(
            (int) $customer->getKey(),
            $id
        );
    }

    /**
     * @return array{
     *     appointment: Appointment,
     *     appointmentTypes: Collection
     * }
     */
    public function getEditFormData(int $id): array
    {
        $appointment = $this->appointmentRepository->findWithAdminRelations($id);

        return [
            'appointment' => $appointment,
            'appointmentTypes' => collect(['property_viewing', 'consultation', 'follow_up', 'other'])
                ->merge($this->appointmentRepository->getAppointmentTypes())
                ->push($appointment->appointment_type)
                ->filter()
                ->unique()
                ->values(),
        ];
    }

    public function updateAppointment(int $id, array $data, User $admin): Appointment
    {
        $this->authorizeAdminContext($admin);

        return DB::transaction(function () use ($id, $data, $admin): Appointment {
            $appointment = $this->appointmentRepository->findAppointmentForUpdate($id);
            $activeAssignment = $appointment->activeAssignment;
            $agentId = $activeAssignment?->agent_id !== null
                ? (int) $activeAssignment->agent_id
                : null;

            $scheduledAt = Carbon::parse($data['scheduled_at']);
            if (! $scheduledAt->isFuture()) {
                throw ValidationException::withMessages([
                    'scheduled_at' => 'The appointment must be scheduled for a future date and time.',
                ]);
            }

            $durationMinutes = (int) $data['duration_minutes'];
            if ($durationMinutes < 1) {
                throw ValidationException::withMessages([
                    'duration_minutes' => 'The appointment duration must be at least one minute.',
                ]);
            }

            if ($agentId !== null && $this->appointmentRepository->hasScheduleConflict(
                $agentId,
                $scheduledAt,
                $durationMinutes,
                (int) $appointment->id
            )) {
                throw ValidationException::withMessages([
                    'scheduled_at' => 'The selected Agent already has an appointment during this time.',
                ]);
            }

            $previousStatus = (string) $appointment->status;
            $previousScheduledAt = $appointment->scheduled_at?->copy();
            $previousType = (string) $appointment->appointment_type;
            $previousDuration = $appointment->duration_minutes !== null
                ? (int) $appointment->duration_minutes
                : null;
            $previousLocation = $appointment->location;
            $previousNotes = $appointment->notes;

            $appointment = $this->appointmentRepository->updateAppointment($appointment, [
                'appointment_type' => $data['appointment_type'],
                'scheduled_at' => $scheduledAt,
                'duration_minutes' => $durationMinutes,
                'location' => $data['location'],
                'notes' => $data['notes'] ?? null,
            ]);

            $this->appointmentRepository->createAppointmentHistory([
                'appointment_id' => $appointment->id,
                'changed_by' => $admin->id,
                'previous_status' => $previousStatus,
                'new_status' => (string) $appointment->status,
                'previous_scheduled_at' => $previousScheduledAt,
                'new_scheduled_at' => $appointment->scheduled_at,
                'remarks' => $this->buildUpdateRemarks(
                    $appointment,
                    $previousScheduledAt,
                    $previousType,
                    $previousDuration,
                    $previousLocation,
                    $previousNotes,
                ),
            ]);

            $detailsChanged = $previousType !== (string) $appointment->appointment_type
                || $this->timestampChanged($previousScheduledAt, $appointment->scheduled_at)
                || $previousDuration !== (int) $appointment->duration_minutes
                || $previousLocation !== $appointment->location
                || $previousNotes !== $appointment->notes;

            if ($detailsChanged) {
                $this->notifyCustomerAndAgent(
                    $appointment,
                    $activeAssignment?->agent,
                    $admin,
                    'appointment.updated',
                    'Appointment updated',
                    'Your appointment details or schedule have been updated.',
                    array_filter([
                        'appointment_id' => (int) $appointment->getKey(),
                        'inquiry_id' => (int) $appointment->inquiry_id,
                        'previous_scheduled_at' => $previousScheduledAt?->toIso8601String(),
                        'scheduled_at' => $appointment->scheduled_at?->toIso8601String(),
                    ], static fn ($value): bool => $value !== null)
                );
            }

            return $this->getAppointmentDetails((int) $appointment->id);
        });
    }

    public function cancelAppointment(int $id, string $reason, User $admin): Appointment
    {
        $this->authorizeAdminContext($admin);

        return DB::transaction(function () use ($id, $reason, $admin): Appointment {
            $appointment = $this->appointmentRepository->findAppointmentForUpdate($id);
            $previousStatus = (string) $appointment->status;

            if ($previousStatus === Appointment::STATUS_CANCELLED) {
                throw ValidationException::withMessages([
                    'status' => 'This appointment has already been cancelled.',
                ]);
            }

            if (! $appointment->isCancellable()) {
                throw ValidationException::withMessages([
                    'status' => 'Only pending, confirmed, or rescheduled appointments can be cancelled.',
                ]);
            }

            $reason = trim($reason);
            if ($reason === '') {
                throw ValidationException::withMessages([
                    'reason' => 'A cancellation reason is required.',
                ]);
            }

            $scheduledAt = $appointment->scheduled_at?->copy();

            $appointment = $this->appointmentRepository->updateAppointment($appointment, [
                'status' => Appointment::STATUS_CANCELLED,
            ]);

            $this->appointmentRepository->createAppointmentHistory([
                'appointment_id' => $appointment->id,
                'changed_by' => $admin->id,
                'previous_status' => $previousStatus,
                'new_status' => Appointment::STATUS_CANCELLED,
                'previous_scheduled_at' => $scheduledAt,
                'new_scheduled_at' => $scheduledAt,
                'remarks' => $reason,
            ]);

            $currentAgent = $appointment->activeAssignment?->agent;
            $this->notifyCustomerAndAgent(
                $appointment,
                $currentAgent,
                $admin,
                'appointment.cancelled',
                'Appointment cancelled',
                'The appointment has been cancelled.',
                [
                    'appointment_id' => (int) $appointment->getKey(),
                    'inquiry_id' => (int) $appointment->inquiry_id,
                    'previous_status' => $previousStatus,
                    'status' => Appointment::STATUS_CANCELLED,
                ]
            );

            return $this->getAppointmentDetails((int) $appointment->id);
        });
    }

    /**
     * Move an appointment through the Agent-controlled status transitions.
     *
     * The lookup is scoped to an active assignment for the authenticated Agent,
     * so another Agent (or an inactive assignment) receives a 404. The allowed
     * transition is derived from the locked record, never from submitted input.
     */
    public function updateAgentAppointmentStatus(
        User $agent,
        int $id,
        string $newStatus
    ): Appointment {
        abort_unless(AdminDashboardAccess::hasActiveRole($agent, 'Agent'), 403);

        return DB::transaction(function () use ($agent, $id, $newStatus): Appointment {
            $appointment = $this->appointmentRepository->findAgentAppointmentForUpdate(
                (int) $agent->getKey(),
                $id
            );

            $previousStatus = (string) $appointment->status;
            $expectedStatus = Appointment::AGENT_STATUS_TRANSITIONS[$previousStatus] ?? null;

            if ($expectedStatus === null) {
                throw ValidationException::withMessages([
                    'status' => 'This appointment can no longer be updated.',
                ]);
            }

            if ($newStatus !== $expectedStatus) {
                throw ValidationException::withMessages([
                    'status' => 'The requested status change is not allowed.',
                ]);
            }

            if ($this->appointmentRepository->findPendingAppointmentProposalForUpdate($id) !== null) {
                throw ValidationException::withMessages([
                    'status' => 'This appointment has a pending proposal awaiting the Customer.',
                ]);
            }

            $scheduledAt = $appointment->scheduled_at?->copy();
            if ($expectedStatus === Appointment::STATUS_CONFIRMED) {
                if ($scheduledAt === null || ! $scheduledAt->isFuture()) {
                    throw ValidationException::withMessages([
                        'status' => 'The requested appointment time must still be in the future.',
                    ]);
                }

                $activeAgent = $this->appointmentRepository->findActiveAgentForAppointment(
                    (int) $agent->getKey()
                );
                abort_if($activeAgent === null, 403);

                $durationMinutes = max(1, (int) ($appointment->duration_minutes ?? 60));
                if ($this->appointmentRepository->hasScheduleConflict(
                    (int) $activeAgent->getKey(),
                    $scheduledAt,
                    $durationMinutes,
                    (int) $appointment->getKey()
                )) {
                    throw ValidationException::withMessages([
                        'status' => 'The requested time is no longer available for the Agent.',
                    ]);
                }
            }

            $appointment = $this->appointmentRepository->updateAppointment($appointment, [
                'status' => $expectedStatus,
            ]);

            $this->appointmentRepository->createAppointmentHistory([
                'appointment_id' => $appointment->id,
                'changed_by' => $agent->id,
                'previous_status' => $previousStatus,
                'new_status' => $expectedStatus,
                'previous_scheduled_at' => $scheduledAt,
                'new_scheduled_at' => $scheduledAt,
                'remarks' => 'Appointment status changed from '
                    .Str::headline($previousStatus)
                    .' to '.Str::headline($expectedStatus)
                    .' by the assigned Agent.',
            ]);

            $this->notifyCustomerAndAgent(
                $appointment,
                null,
                $agent,
                'appointment.status_changed',
                'Appointment status updated',
                "Appointment status changed from {$previousStatus} to {$expectedStatus}.",
                [
                    'appointment_id' => (int) $appointment->getKey(),
                    'inquiry_id' => (int) $appointment->inquiry_id,
                    'previous_status' => $previousStatus,
                    'status' => $expectedStatus,
                ]
            );

            return $this->getAgentAppointmentDetails($agent, (int) $appointment->id);
        });
    }

    public function rejectAgentAppointmentRequest(
        User $agent,
        int $id,
        string $reason
    ): Appointment {
        abort_unless(AdminDashboardAccess::hasActiveRole($agent, 'Agent'), 403);

        $reason = trim($reason);
        if ($reason === '') {
            throw ValidationException::withMessages([
                'reason' => 'A rejection reason is required.',
            ]);
        }

        return DB::transaction(function () use ($agent, $id, $reason): Appointment {
            $appointment = $this->appointmentRepository->findAgentAppointmentForUpdate(
                (int) $agent->getKey(),
                $id
            );

            if ($appointment->status !== Appointment::STATUS_PENDING) {
                throw ValidationException::withMessages([
                    'status' => 'Only pending appointment requests can be rejected.',
                ]);
            }

            if ($this->appointmentRepository->findPendingAppointmentProposalForUpdate($id) !== null) {
                throw ValidationException::withMessages([
                    'status' => 'This appointment has a pending proposal awaiting the Customer.',
                ]);
            }

            abort_if(
                $this->appointmentRepository->findActiveAgentForAppointment((int) $agent->getKey()) === null,
                403
            );

            $scheduledAt = $appointment->scheduled_at?->copy();
            $appointment = $this->appointmentRepository->updateAppointment($appointment, [
                'status' => Appointment::STATUS_REJECTED,
            ]);

            $this->appointmentRepository->createAppointmentHistory([
                'appointment_id' => (int) $appointment->getKey(),
                'changed_by' => (int) $agent->getKey(),
                'previous_status' => Appointment::STATUS_PENDING,
                'new_status' => Appointment::STATUS_REJECTED,
                'previous_scheduled_at' => $scheduledAt,
                'new_scheduled_at' => $scheduledAt,
                'remarks' => $reason,
            ]);

            $this->notifyCustomerAndAgent(
                $appointment,
                null,
                $agent,
                'appointment.rejected',
                'Appointment request rejected',
                'Your appointment request was rejected. Reason: '.$reason,
                [
                    'appointment_id' => (int) $appointment->getKey(),
                    'inquiry_id' => (int) $appointment->inquiry_id,
                    'status' => Appointment::STATUS_REJECTED,
                    'reason' => $reason,
                ]
            );

            return $this->getAgentAppointmentDetails($agent, (int) $appointment->getKey());
        });
    }

    public function proposeAlternativeAppointmentTime(
        User $agent,
        int $id,
        array $data
    ): Appointment {
        abort_unless(AdminDashboardAccess::hasActiveRole($agent, 'Agent'), 403);

        return DB::transaction(function () use ($agent, $id, $data): Appointment {
            $appointment = $this->appointmentRepository->findAgentAppointmentForUpdate(
                (int) $agent->getKey(),
                $id
            );

            if ($appointment->status !== Appointment::STATUS_PENDING) {
                throw ValidationException::withMessages([
                    'proposed_datetime' => 'Only pending appointment requests can receive an alternative time.',
                ]);
            }

            if ($this->appointmentRepository->findPendingAppointmentProposalForUpdate($id) !== null) {
                throw ValidationException::withMessages([
                    'proposed_datetime' => 'This appointment already has a proposal awaiting the Customer.',
                ]);
            }

            $activeAgent = $this->appointmentRepository->findActiveAgentForAppointment(
                (int) $agent->getKey()
            );
            abort_if($activeAgent === null, 403);

            $proposedAt = Carbon::parse($data['proposed_datetime']);
            if (! $proposedAt->isFuture()) {
                throw ValidationException::withMessages([
                    'proposed_datetime' => 'The proposed date and time must be in the future.',
                ]);
            }

            $durationMinutes = max(1, (int) ($appointment->duration_minutes ?? 60));
            if ($this->appointmentRepository->hasScheduleConflict(
                (int) $activeAgent->getKey(),
                $proposedAt,
                $durationMinutes,
                (int) $appointment->getKey()
            )) {
                throw ValidationException::withMessages([
                    'proposed_datetime' => 'The Agent already has an appointment during this time.',
                ]);
            }

            $message = trim((string) ($data['message'] ?? ''));
            $proposal = $this->appointmentRepository->createAppointmentProposal([
                'appointment_id' => (int) $appointment->getKey(),
                'proposed_by' => (int) $agent->getKey(),
                'proposed_datetime' => $proposedAt,
                'message' => $message !== '' ? $message : null,
                'status' => AppointmentProposal::STATUS_PENDING,
            ]);

            $scheduledAt = $appointment->scheduled_at?->copy();
            $this->appointmentRepository->createAppointmentHistory([
                'appointment_id' => (int) $appointment->getKey(),
                'changed_by' => (int) $agent->getKey(),
                'previous_status' => (string) $appointment->status,
                'new_status' => (string) $appointment->status,
                'previous_scheduled_at' => $scheduledAt,
                'new_scheduled_at' => $scheduledAt,
                'remarks' => 'Agent proposed an alternative schedule (proposal #'
                    .$proposal->getKey().').',
            ]);

            $notificationMessage = 'Your Agent proposed an alternative appointment time: '
                .$this->formatDateTime($proposedAt).'.';
            if ($message !== '') {
                $notificationMessage .= ' Message: '.$message;
            }

            $this->notifyCustomerAndAgent(
                $appointment,
                null,
                $agent,
                'appointment.proposed',
                'Alternative appointment time proposed',
                $notificationMessage,
                [
                    'appointment_id' => (int) $appointment->getKey(),
                    'inquiry_id' => (int) $appointment->inquiry_id,
                    'proposal_id' => (int) $proposal->getKey(),
                    'proposed_datetime' => $proposedAt->toIso8601String(),
                ]
            );

            return $this->getAgentAppointmentDetails($agent, (int) $appointment->getKey());
        });
    }

    private function buildUpdateRemarks(
        Appointment $appointment,
        ?CarbonInterface $previousScheduledAt,
        string $previousType,
        ?int $previousDuration,
        ?string $previousLocation,
        ?string $previousNotes
    ): string {
        $changes = [];

        $scheduleChanged = $previousScheduledAt?->getTimestamp()
            !== $appointment->scheduled_at?->getTimestamp();

        if ($scheduleChanged) {
            $changes[] = 'Scheduled time rescheduled from '
                .$this->formatDateTime($previousScheduledAt)
                .' to '.$this->formatDateTime($appointment->scheduled_at).'.';
        }

        if ($previousType !== (string) $appointment->appointment_type) {
            $changes[] = 'Appointment type changed from "'.$previousType
                .'" to "'.$appointment->appointment_type.'".';
        }

        if ($previousDuration !== (int) $appointment->duration_minutes) {
            $changes[] = 'Duration changed from '
                .($previousDuration !== null ? $previousDuration.' minutes' : 'not specified')
                .' to '.$appointment->duration_minutes.' minutes.';
        }

        if ($previousLocation !== $appointment->location) {
            $changes[] = 'Location changed from "'.($previousLocation ?? 'not specified')
                .'" to "'.($appointment->location ?? 'not specified').'".';
        }

        if ($previousNotes !== $appointment->notes) {
            $changes[] = 'Notes changed from "'.($previousNotes ?? 'not specified')
                .'" to "'.($appointment->notes ?? 'not specified').'".';
        }

        if ($changes === []) {
            $changes[] = 'No appointment fields were changed.';
        }

        return trim(($scheduleChanged ? 'Appointment rescheduled.' : 'Appointment updated.')
            .' '.implode(' ', $changes));
    }

    private function formatDateTime(?CarbonInterface $dateTime): string
    {
        return $dateTime?->format('M j, Y g:i A') ?? 'Not scheduled';
    }

    public function createAppointment(array $data, User $creator): Appointment
    {
        $this->authorizeAdminContext($creator);

        return DB::transaction(function () use ($data, $creator): Appointment {
            $inquiry = $this->appointmentRepository->findEligibleInquiryForAppointment(
                (int) $data['inquiry_id']
            );

            if ($inquiry === null) {
                throw ValidationException::withMessages([
                    'inquiry_id' => 'Select an inquiry that is new, assigned, or contacted.',
                ]);
            }

            if ($this->appointmentRepository->hasActiveAppointmentForInquiry((int) $inquiry->id)) {
                throw ValidationException::withMessages([
                    'inquiry_id' => 'This inquiry already has an active appointment.',
                ]);
            }

            $propertyAssignment = $this->appointmentRepository
                ->findCurrentPropertyAssignmentForInquiry($inquiry);
            $agent = $propertyAssignment === null
                ? null
                : $this->appointmentRepository->findActiveAgentForAppointment(
                    (int) $propertyAssignment->agent_id
                );

            $scheduledAt = Carbon::parse($data['scheduled_at']);
            if (! $scheduledAt->isFuture()) {
                throw ValidationException::withMessages([
                    'scheduled_at' => 'The appointment must be scheduled for a future date and time.',
                ]);
            }

            $durationMinutes = (int) $data['duration_minutes'];
            if ($agent !== null && $this->appointmentRepository->hasScheduleConflict(
                (int) $agent->id,
                $scheduledAt,
                $durationMinutes
            )) {
                throw ValidationException::withMessages([
                    'scheduled_at' => 'The selected Agent already has an appointment during this time.',
                ]);
            }

            $appointment = $this->appointmentRepository->createAppointment([
                'inquiry_id' => $inquiry->id,
                'appointment_type' => $data['appointment_type'],
                'scheduled_at' => $scheduledAt,
                'duration_minutes' => $durationMinutes,
                'status' => 'pending',
                'location' => $data['location'] ?? null,
                'notes' => $data['notes'] ?? null,
                'created_by' => $creator->id,
            ]);

            $persistedAssignment = $agent === null
                ? null
                : $this->appointmentRepository->createAppointmentAssignment([
                    'appointment_id' => $appointment->id,
                    'agent_id' => $agent->id,
                    'assigned_by' => $creator->id,
                    'assigned_at' => now(),
                    'unassigned_at' => null,
                ]);

            $this->appointmentRepository->createAppointmentHistory([
                'appointment_id' => $appointment->id,
                'changed_by' => $creator->id,
                'previous_status' => null,
                'new_status' => 'pending',
                'previous_scheduled_at' => null,
                'new_scheduled_at' => $scheduledAt,
                'remarks' => 'Appointment created.',
            ]);

            $this->notifyCustomerAndAgent(
                $appointment,
                $persistedAssignment?->agent,
                $creator,
                'appointment.created',
                'Appointment created',
                'A new appointment has been scheduled.',
                array_filter([
                    'appointment_id' => (int) $appointment->getKey(),
                    'inquiry_id' => (int) $appointment->inquiry_id,
                    'assignment_id' => $persistedAssignment !== null
                        ? (int) $persistedAssignment->getKey()
                        : null,
                    'agent_id' => $agent !== null ? (int) $agent->getKey() : null,
                ], static fn ($value): bool => $value !== null)
            );

            if ($agent === null) {
                $this->notifyActiveAdminsOfUnassignedAppointmentRequest($appointment);
            }

            return $appointment;
        });
    }

    public function createCustomerAppointmentRequest(
        User $customer,
        int $inquiryId,
        array $data
    ): Appointment {
        abort_unless(
            AdminDashboardAccess::hasActiveRole($customer, CustomerRole::NAME),
            403
        );

        return DB::transaction(function () use ($customer, $inquiryId, $data): Appointment {
            $inquiry = $this->appointmentRepository->findCustomerInquiryForAppointmentRequest(
                (int) $customer->getKey(),
                $inquiryId
            );

            abort_if($inquiry === null, 404);

            $listing = $inquiry->propertyListing;
            $publicProperty = $listing === null
                ? null
                : $this->propertyRepository->findPubliclyEligibleProperty(
                    (int) $listing->property_id
                );

            if (
                $publicProperty === null
                || strtolower((string) $listing->listing_status) !== 'available'
            ) {
                throw ValidationException::withMessages([
                    'inquiry_id' => 'This inquiry is no longer eligible for an appointment request.',
                ]);
            }

            if ($this->appointmentRepository->hasActiveAppointmentForInquiry($inquiryId)) {
                throw ValidationException::withMessages([
                    'inquiry_id' => 'This inquiry already has an active appointment.',
                ]);
            }

            $scheduledAt = Carbon::parse($data['scheduled_at']);
            if (! $scheduledAt->isFuture()) {
                throw ValidationException::withMessages([
                    'scheduled_at' => 'The requested appointment date and time must be in the future.',
                ]);
            }

            $propertyAssignment = $this->appointmentRepository
                ->findCurrentPropertyAssignmentForInquiry($inquiry);
            $agent = $propertyAssignment !== null
                ? $this->appointmentRepository->findActiveAgentForAppointment(
                    (int) $propertyAssignment->agent_id
                )
                : null;

            $customerMessage = trim((string) ($data['customer_message'] ?? ''));
            $appointment = $this->appointmentRepository->createAppointment([
                'inquiry_id' => (int) $inquiry->getKey(),
                'appointment_type' => 'property_viewing',
                'scheduled_at' => $scheduledAt,
                'duration_minutes' => 60,
                'status' => Appointment::STATUS_PENDING,
                'location' => null,
                'notes' => null,
                'customer_message' => $customerMessage !== '' ? $customerMessage : null,
                'created_by' => (int) $customer->getKey(),
            ]);

            if ($agent !== null && $propertyAssignment !== null) {
                $this->appointmentRepository->createAppointmentAssignment([
                    'appointment_id' => (int) $appointment->getKey(),
                    'agent_id' => (int) $agent->getKey(),
                    'assigned_by' => (int) $propertyAssignment->assigned_by,
                    'assigned_at' => now(),
                    'unassigned_at' => null,
                ]);
            }

            $this->appointmentRepository->createAppointmentHistory([
                'appointment_id' => (int) $appointment->getKey(),
                'changed_by' => (int) $customer->getKey(),
                'previous_status' => null,
                'new_status' => Appointment::STATUS_PENDING,
                'previous_scheduled_at' => null,
                'new_scheduled_at' => $scheduledAt,
                'remarks' => 'Customer appointment request submitted.',
            ]);

            if ($agent !== null) {
                $this->notifyCustomerAndAgent(
                    $appointment,
                    $agent,
                    $customer,
                    'appointment.requested',
                    'New appointment request',
                    'A Customer has requested a property viewing.',
                    [
                        'appointment_id' => (int) $appointment->getKey(),
                        'inquiry_id' => (int) $inquiry->getKey(),
                    ]
                );
            } else {
                $this->notifyActiveAdminsOfUnassignedAppointmentRequest($appointment);
            }

            return $appointment;
        });
    }

    public function respondToAppointmentProposal(
        User $customer,
        int $appointmentId,
        int $proposalId,
        string $decision
    ): Appointment {
        abort_unless(
            AdminDashboardAccess::hasActiveRole($customer, CustomerRole::NAME),
            403
        );

        if (! in_array($decision, ['accepted', 'declined'], true)) {
            throw ValidationException::withMessages([
                'decision' => 'Choose whether to accept or decline the proposal.',
            ]);
        }

        return DB::transaction(function () use (
            $customer,
            $appointmentId,
            $proposalId,
            $decision
        ): Appointment {
            $appointment = $this->appointmentRepository->findCustomerAppointmentForUpdate(
                (int) $customer->getKey(),
                $appointmentId
            );
            abort_if($appointment === null, 404);

            if ($appointment->status !== Appointment::STATUS_PENDING) {
                throw ValidationException::withMessages([
                    'decision' => 'This appointment is no longer awaiting a proposal response.',
                ]);
            }

            $proposal = $this->appointmentRepository->findAppointmentProposalForUpdate(
                $appointmentId,
                $proposalId
            );
            abort_if($proposal === null, 404);

            if ($proposal->status !== AppointmentProposal::STATUS_PENDING) {
                throw ValidationException::withMessages([
                    'decision' => 'This proposal has already been answered.',
                ]);
            }

            $pendingProposal = $this->appointmentRepository
                ->findPendingAppointmentProposalForUpdate($appointmentId);
            if (
                $pendingProposal === null
                || (int) $pendingProposal->getKey() !== (int) $proposal->getKey()
            ) {
                throw ValidationException::withMessages([
                    'decision' => 'This proposal is no longer the active proposal.',
                ]);
            }

            $previousScheduledAt = $appointment->scheduled_at?->copy();
            $proposedAt = $proposal->proposed_datetime;
            $assignedAgentId = $appointment->activeAssignment?->agent_id;
            $assignedAgent = $assignedAgentId !== null
                ? $this->appointmentRepository->findActiveAgentForAppointment(
                    (int) $assignedAgentId
                )
                : null;

            if ($decision === 'accepted') {
                if (! $proposedAt->isFuture()) {
                    throw ValidationException::withMessages([
                        'decision' => 'This proposed time has passed and can no longer be accepted.',
                    ]);
                }

                if ($assignedAgent === null) {
                    throw ValidationException::withMessages([
                        'decision' => 'The assigned Agent is no longer available for this appointment.',
                    ]);
                }

                $durationMinutes = max(1, (int) ($appointment->duration_minutes ?? 60));
                if ($this->appointmentRepository->hasScheduleConflict(
                    (int) $assignedAgent->getKey(),
                    $proposedAt,
                    $durationMinutes,
                    (int) $appointment->getKey()
                )) {
                    throw ValidationException::withMessages([
                        'decision' => 'The proposed time is no longer available.',
                    ]);
                }

                $appointment = $this->appointmentRepository->updateAppointment($appointment, [
                    'scheduled_at' => $proposedAt,
                    'status' => Appointment::STATUS_CONFIRMED,
                ]);
                $proposal = $this->appointmentRepository->updateAppointmentProposal($proposal, [
                    'status' => AppointmentProposal::STATUS_ACCEPTED,
                ]);

                $this->appointmentRepository->createAppointmentHistory([
                    'appointment_id' => (int) $appointment->getKey(),
                    'changed_by' => (int) $customer->getKey(),
                    'previous_status' => Appointment::STATUS_PENDING,
                    'new_status' => Appointment::STATUS_CONFIRMED,
                    'previous_scheduled_at' => $previousScheduledAt,
                    'new_scheduled_at' => $proposedAt,
                    'remarks' => 'Customer accepted appointment proposal #'
                        .$proposal->getKey().'.',
                ]);

                $this->notifyCustomerAndAgent(
                    $appointment,
                    $assignedAgent,
                    $customer,
                    'appointment.proposal_accepted',
                    'Appointment proposal accepted',
                    'The Customer accepted the proposed appointment time.',
                    [
                        'appointment_id' => (int) $appointment->getKey(),
                        'inquiry_id' => (int) $appointment->inquiry_id,
                        'proposal_id' => (int) $proposal->getKey(),
                        'scheduled_at' => $proposedAt->toIso8601String(),
                        'status' => Appointment::STATUS_CONFIRMED,
                    ]
                );
            } else {
                $proposal = $this->appointmentRepository->updateAppointmentProposal($proposal, [
                    'status' => AppointmentProposal::STATUS_DECLINED,
                ]);

                $this->appointmentRepository->createAppointmentHistory([
                    'appointment_id' => (int) $appointment->getKey(),
                    'changed_by' => (int) $customer->getKey(),
                    'previous_status' => Appointment::STATUS_PENDING,
                    'new_status' => Appointment::STATUS_PENDING,
                    'previous_scheduled_at' => $previousScheduledAt,
                    'new_scheduled_at' => $previousScheduledAt,
                    'remarks' => 'Customer declined appointment proposal #'
                        .$proposal->getKey().'.',
                ]);

                $this->notifyCustomerAndAgent(
                    $appointment,
                    $assignedAgent,
                    $customer,
                    'appointment.proposal_declined',
                    'Appointment proposal declined',
                    'The Customer declined the proposed appointment time.',
                    [
                        'appointment_id' => (int) $appointment->getKey(),
                        'inquiry_id' => (int) $appointment->inquiry_id,
                        'proposal_id' => (int) $proposal->getKey(),
                        'status' => Appointment::STATUS_PENDING,
                    ]
                );
            }

            return $this->appointmentRepository->findCustomerAppointment(
                (int) $customer->getKey(),
                $appointmentId
            );
        });
    }

    private function notifyActiveAdminsOfUnassignedAppointmentRequest(Appointment $appointment): void
    {
        $data = [
            'appointment_id' => (int) $appointment->getKey(),
            'inquiry_id' => (int) $appointment->inquiry_id,
            'scheduled_at' => $appointment->scheduled_at?->toIso8601String(),
            'assignment_required' => true,
        ];

        User::query()
            ->where('is_active', true)
            ->whereHas('roles', static fn ($roles) => $roles
                ->where('roles.name', 'Admin')
                ->where('roles.guard_name', 'web'))
            ->get()
            ->each(function (User $admin) use ($data): void {
                $this->appNotificationService->createForRecipient($admin, [
                    'type' => 'appointment.requested',
                    'title' => 'Unassigned appointment requires assignment',
                    'message' => 'An appointment has no eligible active Agent and needs assignment.',
                    'data' => $data,
                ]);
            });
    }

    private function authorizeAdminContext(User $user): void
    {
        abort_unless(
            AdminDashboardAccess::hasActiveRole($user, 'Admin')
            && $user->can('manage appointments'),
            403
        );
    }

    private function timestampChanged(?CarbonInterface $previous, ?CarbonInterface $current): bool
    {
        return $previous?->getTimestamp() !== $current?->getTimestamp();
    }

    private function notifyCustomerAndAgent(
        Appointment $appointment,
        ?User $agent,
        User $actor,
        string $type,
        string $title,
        string $message,
        array $data
    ): void {
        $customer = Inquiry::query()
            ->whereKey($appointment->inquiry_id)
            ->with('customer')
            ->first()?->customer;

        if ($agent !== null) {
            $agent = $appointment->activeAssignment()
                ->with('agent')
                ->first()?->agent ?? $agent;
        }

        $recipients = collect([$customer, $agent])
            ->filter(static fn ($recipient): bool => $recipient instanceof User)
            ->filter(static fn (User $recipient): bool => (bool) $recipient->is_active)
            ->reject(static fn (User $recipient) => (int) $recipient->getKey() === (int) $actor->getKey())
            ->unique(static fn (User $recipient): int => (int) $recipient->getKey());

        $recipients->each(function (User $recipient) use (
            $agent,
            $type,
            $title,
            $message,
            $data
        ): void {
            if (
                $agent !== null
                && (int) $recipient->getKey() === (int) $agent->getKey()
                && ! $recipient->hasRole('Agent')
            ) {
                return;
            }

            $this->appNotificationService->createForRecipient($recipient, [
                'type' => $type,
                'title' => $title,
                'message' => $message,
                'data' => $data,
            ]);
        });
    }
}
