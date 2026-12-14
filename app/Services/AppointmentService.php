<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\Inquiry;
use App\Models\User;
use App\Repositories\Interfaces\AppointmentRepositoryInterface;
use App\Services\AppNotificationService;
use App\Support\AdminDashboardAccess;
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

    public function __construct(
        AppointmentRepositoryInterface $appointmentRepository,
        AppNotificationService $appNotificationService
    ) {
        $this->appointmentRepository = $appointmentRepository;
        $this->appNotificationService = $appNotificationService;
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
     *     eligibleInquiries: Collection,
     *     selectableAgents: Collection
     * }
     */
    public function getCreateFormData(): array
    {
        return [
            'eligibleInquiries' => $this->appointmentRepository->getEligibleInquiriesForAppointment(),
            'selectableAgents' => $this->appointmentRepository->getSelectableAgentsForAppointment(),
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
     *     selectableAgents: Collection,
     *     appointmentTypes: Collection
     * }
     */
    public function getEditFormData(int $id): array
    {
        $appointment = $this->appointmentRepository->findWithAdminRelations($id);

        return [
            'appointment' => $appointment,
            'selectableAgents' => $this->appointmentRepository->getSelectableAgentsForAppointment(),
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

            $agent = $this->appointmentRepository->findActiveAgentForAppointment(
                (int) $data['agent_id']
            );

            if ($agent === null) {
                throw ValidationException::withMessages([
                    'agent_id' => 'The selected Agent must be active and have the Agent role.',
                ]);
            }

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

            if ($this->appointmentRepository->hasScheduleConflict(
                (int) $agent->id,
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

            $activeAssignment = $appointment->activeAssignment;
            $previousAgentId = $activeAssignment?->agent_id !== null
                ? (int) $activeAssignment->agent_id
                : null;
            $previousAgentName = $activeAssignment?->agent?->name;

            $appointment = $this->appointmentRepository->updateAppointment($appointment, [
                'appointment_type' => $data['appointment_type'],
                'scheduled_at' => $scheduledAt,
                'duration_minutes' => $durationMinutes,
                'location' => $data['location'],
                'notes' => $data['notes'] ?? null,
            ]);

            $agentChanged = $previousAgentId !== (int) $agent->id;
            $persistedAssignment = $activeAssignment;
            if ($activeAssignment === null || $agentChanged) {
                if ($activeAssignment !== null) {
                    $this->appointmentRepository->endAppointmentAssignment(
                        $activeAssignment,
                        now()
                    );
                }

                $persistedAssignment = $this->appointmentRepository->createAppointmentAssignment([
                    'appointment_id' => $appointment->id,
                    'agent_id' => $agent->id,
                    'assigned_by' => $admin->id,
                    'assigned_at' => now(),
                    'unassigned_at' => null,
                ]);
            }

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
                    $previousAgentId,
                    $previousAgentName,
                    $agent,
                ),
            ]);

            $assignmentChanged = $previousAgentId !== (int) $agent->id;
            $detailsChanged = $previousType !== (string) $appointment->appointment_type
                || $this->timestampChanged($previousScheduledAt, $appointment->scheduled_at)
                || $previousDuration !== (int) $appointment->duration_minutes
                || $previousLocation !== $appointment->location
                || $previousNotes !== $appointment->notes;

            if ($assignmentChanged) {
                $this->notifyCustomerAndAgent(
                    $appointment,
                    $persistedAssignment?->agent()->first(),
                    $admin,
                    'appointment.reassigned',
                    'Appointment agent reassigned',
                    'The assigned Agent for your appointment has changed.',
                    array_filter([
                        'appointment_id' => (int) $appointment->getKey(),
                        'inquiry_id' => (int) $appointment->inquiry_id,
                        'assignment_id' => $persistedAssignment !== null
                            ? (int) $persistedAssignment->getKey()
                            : null,
                        'previous_agent_id' => $previousAgentId,
                        'agent_id' => (int) $agent->getKey(),
                    ], static fn ($value): bool => $value !== null)
                );
            } elseif ($detailsChanged) {
                $this->notifyCustomerAndAgent(
                    $appointment,
                    $persistedAssignment?->agent()->first(),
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

            $scheduledAt = $appointment->scheduled_at?->copy();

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

    private function buildUpdateRemarks(
        Appointment $appointment,
        ?CarbonInterface $previousScheduledAt,
        string $previousType,
        ?int $previousDuration,
        ?string $previousLocation,
        ?string $previousNotes,
        ?int $previousAgentId,
        ?string $previousAgentName,
        User $agent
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

        if ($previousAgentId !== (int) $agent->id) {
            $changes[] = 'Agent changed from "'.($previousAgentName ?? 'Unassigned')
                .'" to "'.$agent->name.'".';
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

            $agentId = $data['agent_id'] ?? $inquiry->currentAssignment?->agent_id;
            if ($agentId === null) {
                throw ValidationException::withMessages([
                    'agent_id' => 'Select an active Agent for this appointment.',
                ]);
            }

            $agent = $this->appointmentRepository->findActiveAgentForAppointment((int) $agentId);
            if ($agent === null) {
                throw ValidationException::withMessages([
                    'agent_id' => 'The selected Agent must be active and have the Agent role.',
                ]);
            }

            $scheduledAt = Carbon::parse($data['scheduled_at']);
            if (! $scheduledAt->isFuture()) {
                throw ValidationException::withMessages([
                    'scheduled_at' => 'The appointment must be scheduled for a future date and time.',
                ]);
            }

            $durationMinutes = (int) $data['duration_minutes'];
            if ($this->appointmentRepository->hasScheduleConflict(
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

            $persistedAssignment = $this->appointmentRepository->createAppointmentAssignment([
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
                $persistedAssignment->agent()->first(),
                $creator,
                'appointment.created',
                'Appointment created',
                'A new appointment has been scheduled.',
                [
                    'appointment_id' => (int) $appointment->getKey(),
                    'inquiry_id' => (int) $appointment->inquiry_id,
                    'assignment_id' => (int) $persistedAssignment->getKey(),
                    'agent_id' => (int) $agent->getKey(),
                ]
            );

            return $appointment;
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
