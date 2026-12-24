<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\AppointmentProposal;
use App\Models\Inquiry;
use App\Models\User;
use App\Repositories\Interfaces\AppointmentRepositoryInterface;
use App\Repositories\PropertyRepository;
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
    private const APPOINTMENT_START_HOUR = 9;

    private const APPOINTMENT_END_HOUR = 17;

    private const CUSTOMER_VIEWING_DURATION_MINUTES = 60;

    protected AppointmentRepositoryInterface $appointmentRepository;

    protected AppNotificationService $appNotificationService;

    protected PropertyRepository $propertyRepository;

    protected AuditLogService $auditLogService;

    public function __construct(
        AppointmentRepositoryInterface $appointmentRepository,
        AppNotificationService $appNotificationService,
        PropertyRepository $propertyRepository,
        AuditLogService $auditLogService
    ) {
        $this->appointmentRepository = $appointmentRepository;
        $this->appNotificationService = $appNotificationService;
        $this->propertyRepository = $propertyRepository;
        $this->auditLogService = $auditLogService;
    }

    /**
     * @return array{
     *     appointments: LengthAwarePaginator,
     *     statuses: Collection,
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
     * @return Collection<int, User>
     */
    public function getAssignableAgents(): Collection
    {
        return $this->appointmentRepository->getActiveAgents();
    }

    /**
     * @return array{
     *     appointments: LengthAwarePaginator,
     *     statuses: Collection
     * }
     */
    public function getAgentListing(User $agent, array $filters): array
    {
        $agentId = (int) $agent->getKey();

        return [
            'appointments' => $this->appointmentRepository->getPaginatedAgentAppointments($agentId, $filters),
            'statuses' => $this->appointmentRepository->getAgentAppointmentStatuses(),
        ];
    }

    public function getAgentAppointmentDetails(User $agent, int $id): Appointment
    {
        return $this->appointmentRepository->findAgentAppointment((int) $agent->getKey(), $id);
    }

    /**
     * @return array{total: int, assigned: int, confirmed: int, completed: int, upcoming: int}
     */
    public function getAgentAppointmentSummary(User $agent): array
    {
        return $this->appointmentRepository->getAgentAppointmentSummary(
            (int) $agent->getKey()
        );
    }

    /**
     * @return array{
     *     window_start: Carbon,
     *     window_end: Carbon,
     *     business_hours: string,
     *     days: list<array{
     *         date: Carbon,
     *         appointments: Collection,
     *         slots: list<array{
     *             start: Carbon,
     *             end: Carbon,
     *             status: string,
     *             appointments: Collection
     *         }>
     *     }>,
     *     summary: array{
     *         total_appointments: int,
     *         confirmed_appointments: int,
     *         booked_time_slots: int,
     *         available_time_slots: int
     *     }
     * }
     */
    public function getAgentSchedule(User $agent): array
    {
        $windowStart = Carbon::today();
        $windowEnd = $windowStart->copy()->addDays(7);
        $appointments = $this->appointmentRepository->getAgentScheduleAppointments(
            (int) $agent->getKey(),
            $windowStart,
            $windowEnd
        );
        $visibleAppointments = $appointments->filter(
            static fn (Appointment $appointment): bool => $appointment->scheduled_at !== null
                && $appointment->scheduled_at->greaterThanOrEqualTo($windowStart)
        )->values();
        $days = [];

        for ($offset = 0; $offset < 7; $offset++) {
            $date = $windowStart->copy()->addDays($offset);
            if ($date->isSunday()) {
                continue;
            }

            $dayAppointments = $visibleAppointments
                ->filter(static fn (Appointment $appointment): bool => $appointment->scheduled_at !== null
                    && $appointment->scheduled_at->isSameDay($date))
                ->values();
            $slots = [];

            for ($hour = self::APPOINTMENT_START_HOUR; $hour < self::APPOINTMENT_END_HOUR; $hour++) {
                $slotStart = $date->copy()->setTime($hour, 0);
                $slotEnd = $slotStart->copy()->addHour();
                $slotAppointments = $this->appointmentRepository->getOverlappingAppointments(
                    $dayAppointments,
                    $slotStart,
                    60
                );
                $status = $slotAppointments->isNotEmpty()
                    ? 'booked'
                    : ($slotStart->isFuture() ? 'available' : 'unavailable');

                $slots[] = [
                    'start' => $slotStart,
                    'end' => $slotEnd,
                    'status' => $status,
                    'appointments' => $slotAppointments,
                ];
            }

            $days[] = [
                'date' => $date,
                'appointments' => $dayAppointments,
                'slots' => $slots,
            ];
        }

        $scheduledAppointments = collect($days)->flatMap(
            static fn (array $day): Collection => $day['appointments']
        );
        $scheduledSlots = collect($days)->flatMap(
            static fn (array $day): array => $day['slots']
        );

        return [
            'window_start' => $windowStart,
            'window_end' => $windowEnd->copy()->subDay(),
            'business_hours' => Carbon::createFromTime(self::APPOINTMENT_START_HOUR, 0, 0)
                ->format('g:i A')
                .'–'
                .Carbon::createFromTime(self::APPOINTMENT_END_HOUR, 0, 0)->format('g:i A'),
            'days' => $days,
            'summary' => [
                'total_appointments' => $scheduledAppointments->count(),
                'confirmed_appointments' => $scheduledAppointments
                    ->where('status', Appointment::STATUS_CONFIRMED)
                    ->count(),
                'booked_time_slots' => $scheduledSlots
                    ->where('status', 'booked')
                    ->count(),
                'available_time_slots' => $scheduledSlots
                    ->where('status', 'available')
                    ->count(),
            ],
        ];
    }

    public function getAgentPendingCustomerRescheduleRequestCount(User $agent): int
    {
        return $this->appointmentRepository->getAgentPendingCustomerRescheduleRequestCount(
            (int) $agent->getKey()
        );
    }

    /**
     * @return array{
     *     appointments: LengthAwarePaginator,
     *     statuses: Collection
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
        ];
    }

    public function getCustomerAppointmentDetails(User $customer, int $id): Appointment
    {
        return $this->appointmentRepository->findCustomerAppointment(
            (int) $customer->getKey(),
            $id
        );
    }

    public function getEditFormData(int $id): array
    {
        return [
            'appointment' => $this->appointmentRepository->findWithAdminRelations($id),
        ];
    }

    /**
     * @return array{
     *     slots: list<array{time: string, label: string, available: bool, reason: string|null}>,
     *     message: string|null
     * }
     */
    public function getAdminAppointmentSlots(
        Appointment $appointment,
        string $date,
        int $durationMinutes
    ): array {
        $day = Carbon::parse($date)->startOfDay();
        $agentId = $appointment->assignedAgentId();
        $slots = [];

        if (! $day->isSunday()) {
            for ($hour = self::APPOINTMENT_START_HOUR; $hour < self::APPOINTMENT_END_HOUR; $hour++) {
                $scheduledAt = $day->copy()->setTime($hour, 0);
                if (! $this->isValidAgentAppointmentSlot($scheduledAt, $durationMinutes)) {
                    continue;
                }

                $reason = null;
                if (! $scheduledAt->isFuture()) {
                    $reason = 'past';
                } elseif ($agentId !== null && $this->appointmentRepository->hasScheduleConflict(
                    $agentId,
                    $scheduledAt,
                    $durationMinutes,
                    (int) $appointment->getKey()
                )) {
                    $reason = 'booked';
                }

                $slots[] = [
                    'time' => $scheduledAt->format('H:i'),
                    'label' => $scheduledAt->format('g:i A').' - '
                        .$scheduledAt->copy()->addMinutes($durationMinutes)->format('g:i A'),
                    'available' => $reason === null,
                    'reason' => $reason,
                ];
            }
        }

        $currentScheduledAt = $appointment->scheduled_at;
        if (
            $currentScheduledAt !== null
            && $currentScheduledAt->isSameDay($day)
            && $currentScheduledAt->isFuture()
            && (int) ($appointment->duration_minutes ?? 60) === $durationMinutes
            && ! collect($slots)->contains(
                static fn (array $slot): bool => $slot['time'] === $currentScheduledAt->format('H:i')
            )
        ) {
            $isBooked = $agentId !== null && $this->appointmentRepository->hasScheduleConflict(
                $agentId,
                $currentScheduledAt,
                $durationMinutes,
                (int) $appointment->getKey()
            );
            $slots[] = [
                'time' => $currentScheduledAt->format('H:i'),
                'label' => $currentScheduledAt->format('g:i A').' - '
                    .$currentScheduledAt->copy()->addMinutes($durationMinutes)->format('g:i A'),
                'available' => ! $isBooked,
                'reason' => $isBooked ? 'booked' : null,
            ];
            usort(
                $slots,
                static fn (array $left, array $right): int => strcmp($left['time'], $right['time'])
            );
        }

        return [
            'slots' => $slots,
            'message' => collect($slots)->contains(
                static fn (array $slot): bool => $slot['available']
            ) ? null : 'No available time slots for this date and duration. Choose another date or duration.',
        ];
    }

    public function updateAppointment(int $id, array $data, User $admin): Appointment
    {
        $this->authorizeAdminContext($admin);

        return DB::transaction(function () use ($id, $data, $admin): Appointment {
            $appointment = $this->appointmentRepository->findAppointmentForUpdate($id);
            if (! in_array($appointment->status, Appointment::SCHEDULE_EDITABLE_STATUSES, true)) {
                throw ValidationException::withMessages([
                    'status' => 'The appointment schedule cannot be edited in its current status.',
                ]);
            }

            $currentAgentAssignment = $appointment->currentAgentAssignment();
            $agentId = $currentAgentAssignment?->agent_id !== null
                ? (int) $currentAgentAssignment->agent_id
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

            $scheduleUnchanged = $appointment->scheduled_at?->format('Y-m-d\TH:i')
                === $scheduledAt->format('Y-m-d\TH:i');
            $durationUnchanged = (int) ($appointment->duration_minutes ?? 60) === $durationMinutes;
            if (
                (! $scheduleUnchanged || ! $durationUnchanged)
                && ! $this->isValidAgentAppointmentSlot($scheduledAt, $durationMinutes)
            ) {
                throw ValidationException::withMessages([
                    'scheduled_at' => 'Choose a Monday–Saturday time slot between 9:00 AM and 4:00 PM that fits the appointment duration.',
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
                'appointment_type' => $data['appointment_type'] ?? $appointment->appointment_type,
                'scheduled_at' => $scheduledAt,
                'duration_minutes' => $durationMinutes,
                'location' => $data['location'],
                'notes' => $data['notes'] ?? null,
            ]);
            $remarks = $this->buildUpdateRemarks(
                $appointment,
                $previousScheduledAt,
                $previousType,
                $previousDuration,
                $previousLocation,
                $previousNotes,
            );
            $reason = trim((string) ($data['reason'] ?? ''));
            if ($reason !== '') {
                $remarks .= ' Admin reason: '.$reason;
            }

            $this->appointmentRepository->createAppointmentHistory([
                'appointment_id' => $appointment->id,
                'changed_by' => $admin->id,
                'previous_status' => $previousStatus,
                'new_status' => (string) $appointment->status,
                'previous_scheduled_at' => $previousScheduledAt,
                'new_scheduled_at' => $appointment->scheduled_at,
                'remarks' => $remarks,
            ]);

            $detailsChanged = $previousType !== (string) $appointment->appointment_type
                || $this->timestampChanged($previousScheduledAt, $appointment->scheduled_at)
                || $previousDuration !== (int) $appointment->duration_minutes
                || $previousLocation !== $appointment->location
                || $previousNotes !== $appointment->notes;

            if ($detailsChanged) {
                $oldValues = [];
                $newValues = [];
                if ($previousType !== (string) $appointment->appointment_type) {
                    $oldValues['appointment_type'] = $previousType;
                    $newValues['appointment_type'] = (string) $appointment->appointment_type;
                }
                if ($this->timestampChanged($previousScheduledAt, $appointment->scheduled_at)) {
                    $oldValues['scheduled_at'] = $previousScheduledAt;
                    $newValues['scheduled_at'] = $appointment->scheduled_at;
                }
                if ($previousDuration !== (int) $appointment->duration_minutes) {
                    $oldValues['duration_minutes'] = $previousDuration;
                    $newValues['duration_minutes'] = (int) $appointment->duration_minutes;
                }
                if ($previousLocation !== $appointment->location) {
                    $oldValues['location'] = $previousLocation;
                    $newValues['location'] = $appointment->location;
                }
                if ($previousNotes !== $appointment->notes) {
                    $oldValues['notes'] = $previousNotes;
                    $newValues['notes'] = $appointment->notes;
                }
                $this->auditLogService->record(
                    action: 'appointment.updated',
                    auditable: $appointment,
                    oldValues: $oldValues,
                    newValues: $newValues,
                    actor: $admin
                );

                $this->notifyCustomerAndAgent(
                    $appointment,
                    $currentAgentAssignment?->agent,
                    $admin,
                    'appointment.updated',
                    'Appointment updated',
                    'Your appointment details or schedule have been updated.',
                    array_filter([
                        'appointment_id' => (int) $appointment->getKey(),
                        'inquiry_id' => (int) $appointment->inquiry_id,
                        'previous_scheduled_at' => $previousScheduledAt?->toIso8601String(),
                        'scheduled_at' => $appointment->scheduled_at?->toIso8601String(),
                        'reason' => $reason !== '' ? $reason : null,
                    ], static fn ($value): bool => $value !== null)
                );
            }

            return $this->getAppointmentDetails((int) $appointment->id);
        });
    }

    public function cancelCustomerAppointment(
        User $customer,
        int $appointmentId,
        string $reason
    ): Appointment {
        abort_unless(
            AdminDashboardAccess::hasActiveRole($customer, CustomerRole::NAME),
            403
        );

        return DB::transaction(function () use ($customer, $appointmentId, $reason): Appointment {
            $appointment = $this->appointmentRepository->findCustomerAppointmentForUpdate(
                (int) $customer->getKey(),
                $appointmentId
            );
            abort_if($appointment === null, 404);
            $this->ensureCustomerAppointmentPropertyAvailable($appointment);

            if (! in_array($appointment->status, [
                Appointment::STATUS_CONFIRMED,
                Appointment::STATUS_RESCHEDULED,
            ], true)) {
                throw ValidationException::withMessages([
                    'status' => 'Only confirmed or rescheduled appointments can have a cancellation request.',
                ]);
            }

            $reason = trim($reason);
            if ($reason === '') {
                throw ValidationException::withMessages([
                    'reason' => 'A cancellation reason is required.',
                ]);
            }

            $previousStatus = (string) $appointment->status;
            $scheduledAt = $appointment->scheduled_at?->copy();
            $assignedAgentId = $appointment->assignedAgentId();
            $agent = $assignedAgentId === null
                ? null
                : $this->appointmentRepository->findActiveAgentForAppointment($assignedAgentId);

            $appointment = $this->appointmentRepository->updateAppointment($appointment, [
                'status' => Appointment::STATUS_CANCELLATION_PENDING,
                'cancellation_previous_status' => $previousStatus,
                'cancellation_reason' => $reason,
                'cancellation_requested_by' => (int) $customer->getKey(),
                'cancelled_by' => null,
                'cancelled_at' => null,
            ]);

            $this->appointmentRepository->createAppointmentHistory([
                'appointment_id' => (int) $appointment->getKey(),
                'changed_by' => (int) $customer->getKey(),
                'previous_status' => $previousStatus,
                'new_status' => Appointment::STATUS_CANCELLATION_PENDING,
                'previous_scheduled_at' => $scheduledAt,
                'new_scheduled_at' => $scheduledAt,
                'remarks' => 'Customer requested cancellation. Reason: '.$reason,
            ]);

            $this->auditLogService->record(
                action: 'appointment.cancellation_requested',
                auditable: $appointment,
                oldValues: ['status' => $previousStatus],
                newValues: [
                    'status' => Appointment::STATUS_CANCELLATION_PENDING,
                    'cancellation_reason' => $reason,
                ],
                actor: $customer
            );

            $this->notifyCancellationRequest(
                $appointment,
                $customer,
                $agent,
                $previousStatus,
                $reason
            );

            return $this->getCustomerAppointmentDetails(
                $customer,
                (int) $appointment->getKey()
            );
        });
    }

    public function createCustomerRescheduleRequest(
        User $customer,
        int $appointmentId,
        array $data
    ): Appointment {
        abort_unless(
            AdminDashboardAccess::hasActiveRole($customer, CustomerRole::NAME),
            403
        );

        return DB::transaction(function () use ($customer, $appointmentId, $data): Appointment {
            $appointment = $this->appointmentRepository->findCustomerAppointmentForUpdate(
                (int) $customer->getKey(),
                $appointmentId
            );
            abort_if($appointment === null, 404);
            $this->ensureCustomerAppointmentPropertyAvailable($appointment);

            if (! in_array($appointment->status, [
                Appointment::STATUS_CONFIRMED,
                Appointment::STATUS_RESCHEDULED,
            ], true)) {
                throw ValidationException::withMessages([
                    'status' => 'Only confirmed or rescheduled appointments can be rescheduled.',
                ]);
            }

            $scheduledAt = $appointment->scheduled_at?->copy();
            if ($scheduledAt === null || ! $scheduledAt->isFuture()) {
                throw ValidationException::withMessages([
                    'status' => 'The appointment must still be scheduled for a future time.',
                ]);
            }

            if ($this->appointmentRepository->findPendingCustomerRescheduleRequestForUpdate(
                $appointmentId
            ) !== null) {
                throw ValidationException::withMessages([
                    'requested_datetime' => 'A reschedule request is already awaiting Agent review.',
                ]);
            }

            $agentId = $appointment->assignedAgentId();
            if ($agentId === null) {
                throw ValidationException::withMessages([
                    'status' => 'This appointment has no active assigned Agent.',
                ]);
            }

            $agent = $this->appointmentRepository->findActiveAgentForAppointment((int) $agentId);
            if ($agent === null) {
                throw ValidationException::withMessages([
                    'status' => 'The assigned Agent is no longer active.',
                ]);
            }

            $pendingAgentProposals = $this->appointmentRepository
                ->findPendingAgentCounterProposalsForUpdate($appointmentId);
            $hasCurrentAgentCounterProposal = $pendingAgentProposals->contains(
                static fn (AppointmentProposal $proposal): bool => (int) $proposal->proposed_by === (int) $agentId
            );
            if ($hasCurrentAgentCounterProposal) {
                throw ValidationException::withMessages([
                    'requested_datetime' => 'An Agent counter-proposal is already awaiting your response.',
                ]);
            }

            foreach ($pendingAgentProposals as $pendingAgentProposal) {
                $this->invalidatePendingAgentCounterProposal(
                    $appointment,
                    $pendingAgentProposal,
                    $customer,
                    (int) $agentId,
                    'The proposal author is no longer the assigned Agent.'
                );
            }

            $requestedAt = Carbon::parse($data['requested_datetime']);
            if (! $requestedAt->isFuture()) {
                throw ValidationException::withMessages([
                    'requested_datetime' => 'The requested date and time must be in the future.',
                ]);
            }

            $reason = trim((string) $data['reason']);
            if ($reason === '') {
                throw ValidationException::withMessages([
                    'reason' => 'A reason for the reschedule request is required.',
                ]);
            }

            $durationMinutes = max(1, (int) ($appointment->duration_minutes ?? 60));
            if (! $this->isValidAgentAppointmentSlot($requestedAt, $durationMinutes)) {
                throw ValidationException::withMessages([
                    'requested_datetime' => 'Choose an hourly appointment slot from Monday through Saturday that ends by 5:00 PM.',
                ]);
            }

            if ($this->appointmentRepository->hasScheduleConflict(
                (int) $agent->getKey(),
                $requestedAt,
                $durationMinutes,
                (int) $appointment->getKey()
            )) {
                throw ValidationException::withMessages([
                    'requested_datetime' => 'The assigned Agent already has an appointment during this time.',
                ]);
            }

            $proposal = $this->appointmentRepository->createAppointmentProposal([
                'appointment_id' => (int) $appointment->getKey(),
                'direction' => AppointmentProposal::DIRECTION_CUSTOMER,
                'proposed_by' => (int) $customer->getKey(),
                'proposed_datetime' => $requestedAt,
                'message' => $reason,
                'status' => AppointmentProposal::STATUS_PENDING,
            ]);

            $this->appointmentRepository->createAppointmentHistory([
                'appointment_id' => (int) $appointment->getKey(),
                'changed_by' => (int) $customer->getKey(),
                'previous_status' => (string) $appointment->status,
                'new_status' => (string) $appointment->status,
                'previous_scheduled_at' => $scheduledAt,
                'new_scheduled_at' => $scheduledAt,
                'remarks' => 'Customer requested a reschedule from '
                    .$this->formatDateTime($scheduledAt)
                    .' to '.$this->formatDateTime($requestedAt)
                    .'. Reason: '.$reason,
            ]);

            $this->auditLogService->record(
                action: 'appointment.reschedule_requested',
                auditable: $appointment,
                oldValues: [
                    'status' => (string) $appointment->status,
                    'scheduled_at' => $scheduledAt,
                ],
                newValues: [
                    'status' => (string) $appointment->status,
                    'scheduled_at' => $scheduledAt,
                    'requested_scheduled_at' => $requestedAt,
                ],
                actor: $customer
            );

            $this->notifyCustomerAndAgent(
                $appointment,
                $agent,
                $customer,
                'appointment.reschedule_requested',
                'Customer requested an appointment reschedule',
                'A Customer requested a new appointment time: '
                    .$this->formatDateTime($requestedAt)
                    .'. Reason: '.$reason,
                [
                    'appointment_id' => (int) $appointment->getKey(),
                    'inquiry_id' => (int) $appointment->inquiry_id,
                    'proposal_id' => (int) $proposal->getKey(),
                    'direction' => AppointmentProposal::DIRECTION_CUSTOMER,
                    'requested_datetime' => $requestedAt->toIso8601String(),
                ]
            );

            return $this->getCustomerAppointmentDetails(
                $customer,
                (int) $appointment->getKey()
            );
        });
    }

    public function invalidatePendingAgentCounterProposalsForReassignment(
        Appointment $appointment,
        array $outgoingAgentIds,
        int $newAgentId,
        User $actor
    ): void {
        if (! in_array($appointment->status, [
            Appointment::STATUS_CONFIRMED,
            Appointment::STATUS_RESCHEDULED,
        ], true)) {
            return;
        }

        $outgoingAgentIds = array_map('intval', $outgoingAgentIds);
        foreach ($this->appointmentRepository->findPendingAgentCounterProposalsForUpdate(
            (int) $appointment->getKey()
        ) as $proposal) {
            $proposalAgentId = (int) $proposal->proposed_by;
            if (
                $proposalAgentId === $newAgentId
                || ! in_array($proposalAgentId, $outgoingAgentIds, true)
            ) {
                continue;
            }

            $this->invalidatePendingAgentCounterProposal(
                $appointment,
                $proposal,
                $actor,
                $newAgentId,
                'The Property was reassigned.'
            );
        }
    }

    public function cancelAppointment(int $id, string $reason, User $actor): Appointment
    {
        $activeRole = AdminDashboardAccess::activeRole($actor);
        if ($activeRole?->name === 'Admin') {
            $this->authorizeAdminContext($actor);
        } elseif ($activeRole?->name !== 'Agent') {
            abort(403);
        }

        return DB::transaction(function () use ($id, $reason, $actor, $activeRole): Appointment {
            $appointment = $activeRole?->name === 'Agent'
                ? $this->appointmentRepository->findAgentAppointmentForUpdate(
                    (int) $actor->getKey(),
                    $id
                )
                : $this->appointmentRepository->findAppointmentForUpdate($id);
            $previousStatus = (string) $appointment->status;

            if ($previousStatus === Appointment::STATUS_CANCELLED) {
                throw ValidationException::withMessages([
                    'status' => 'This appointment has already been cancelled.',
                ]);
            }

            $allowedStatuses = Appointment::CANCELLABLE_STATUSES;
            if ($activeRole?->name === 'Admin') {
                $allowedStatuses[] = Appointment::STATUS_IN_PROGRESS;
            }

            if (! in_array($previousStatus, $allowedStatuses, true)) {
                throw ValidationException::withMessages([
                    'status' => $activeRole?->name === 'Admin'
                        ? 'Only confirmed or rescheduled appointments can be cancelled. An Admin may also force-cancel a viewing in progress.'
                        : 'Only confirmed or rescheduled appointments can be cancelled.',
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
                'cancellation_previous_status' => $previousStatus,
                'cancellation_reason' => $reason,
                'cancellation_requested_by' => (int) $actor->getKey(),
                'cancelled_by' => (int) $actor->getKey(),
                'cancelled_at' => now(),
            ]);

            $this->appointmentRepository->createAppointmentHistory([
                'appointment_id' => $appointment->id,
                'changed_by' => $actor->id,
                'previous_status' => $previousStatus,
                'new_status' => Appointment::STATUS_CANCELLED,
                'previous_scheduled_at' => $scheduledAt,
                'new_scheduled_at' => $scheduledAt,
                'remarks' => $reason,
            ]);

            $this->auditLogService->record(
                action: 'appointment.cancelled',
                auditable: $appointment,
                oldValues: [
                    'status' => $previousStatus,
                    'scheduled_at' => $scheduledAt,
                ],
                newValues: [
                    'status' => Appointment::STATUS_CANCELLED,
                    'cancellation_reason' => $reason,
                    'scheduled_at' => $scheduledAt,
                ],
                actor: $actor
            );

            $currentAgent = $appointment->assignedAgent();
            $this->notifyCustomerAndAgent(
                $appointment,
                $currentAgent,
                $actor,
                'appointment.cancelled',
                'Appointment cancelled',
                'The appointment has been cancelled.',
                [
                    'appointment_id' => (int) $appointment->getKey(),
                    'inquiry_id' => (int) $appointment->inquiry_id,
                    'previous_status' => $previousStatus,
                    'status' => Appointment::STATUS_CANCELLED,
                    'reason' => $reason,
                ]
            );

            return $activeRole?->name === 'Agent'
                ? $this->getAgentAppointmentDetails($actor, (int) $appointment->id)
                : $this->getAppointmentDetails((int) $appointment->id);
        });
    }

    public function respondToCustomerCancellationRequest(
        User $actor,
        int $appointmentId,
        string $decision,
        string $reason
    ): Appointment {
        $activeRole = AdminDashboardAccess::activeRole($actor);
        if ($activeRole?->name === 'Admin') {
            $this->authorizeAdminContext($actor);
        } elseif ($activeRole?->name !== 'Agent') {
            abort(403);
        }

        $decision = trim($decision);
        $reason = trim($reason);
        if (! in_array($decision, ['approved', 'rejected'], true)) {
            throw ValidationException::withMessages([
                'decision' => 'Choose whether to approve or reject the cancellation request.',
            ]);
        }
        if ($reason === '') {
            throw ValidationException::withMessages([
                'reason' => 'A decision reason is required.',
            ]);
        }

        return DB::transaction(function () use ($actor, $appointmentId, $decision, $reason, $activeRole): Appointment {
            $appointment = $activeRole?->name === 'Agent'
                ? $this->appointmentRepository->findAgentAppointmentForUpdate(
                    (int) $actor->getKey(),
                    $appointmentId
                )
                : $this->appointmentRepository->findAppointmentForUpdate($appointmentId);

            if ($activeRole?->name === 'Agent') {
                abort_if(
                    $this->appointmentRepository->findActiveAgentForAppointment((int) $actor->getKey()) === null,
                    403
                );
            }

            if ($appointment->status !== Appointment::STATUS_CANCELLATION_PENDING) {
                throw ValidationException::withMessages([
                    'status' => 'This appointment has no cancellation request awaiting review.',
                ]);
            }

            if (
                $activeRole?->name === 'Admin'
                && $appointment->assignedAgentId() !== null
                && $this->appointmentRepository->findActiveAgentForAppointment(
                    $appointment->assignedAgentId()
                ) !== null
            ) {
                throw ValidationException::withMessages([
                    'status' => 'The assigned Agent must resolve this cancellation request.',
                ]);
            }

            $previousStatus = (string) $appointment->cancellation_previous_status;
            if (! in_array($previousStatus, [
                Appointment::STATUS_CONFIRMED,
                Appointment::STATUS_RESCHEDULED,
            ], true)) {
                throw ValidationException::withMessages([
                    'status' => 'The original appointment status cannot be restored.',
                ]);
            }

            $scheduledAt = $appointment->scheduled_at?->copy();
            $requestReason = (string) $appointment->cancellation_reason;
            $approved = $decision === 'approved';
            $newStatus = $approved ? Appointment::STATUS_CANCELLED : $previousStatus;
            $updates = ['status' => $newStatus];
            if ($approved) {
                $updates['cancelled_by'] = (int) $actor->getKey();
                $updates['cancelled_at'] = now();
            } else {
                $updates['cancellation_previous_status'] = null;
                $updates['cancellation_reason'] = null;
                $updates['cancellation_requested_by'] = null;
                $updates['cancelled_by'] = null;
                $updates['cancelled_at'] = null;
            }

            $appointment = $this->appointmentRepository->updateAppointment($appointment, $updates);
            $decisionLabel = $approved ? 'approved' : 'rejected';

            $this->appointmentRepository->createAppointmentHistory([
                'appointment_id' => (int) $appointment->getKey(),
                'changed_by' => (int) $actor->getKey(),
                'previous_status' => Appointment::STATUS_CANCELLATION_PENDING,
                'new_status' => $newStatus,
                'previous_scheduled_at' => $scheduledAt,
                'new_scheduled_at' => $scheduledAt,
                'remarks' => 'Customer cancellation request '.$decisionLabel
                    .'. Customer reason: '.$requestReason
                    .' Decision reason: '.$reason,
            ]);

            $this->auditLogService->record(
                action: 'appointment.cancellation_'.$decision,
                auditable: $appointment,
                oldValues: [
                    'status' => Appointment::STATUS_CANCELLATION_PENDING,
                    'cancellation_reason' => $requestReason,
                ],
                newValues: [
                    'status' => $newStatus,
                    'decision_reason' => $reason,
                ],
                actor: $actor
            );

            $this->notifyCustomerAndAgent(
                $appointment,
                $appointment->assignedAgent(),
                $actor,
                'appointment.cancellation_'.$decision,
                'Appointment cancellation '.$decisionLabel,
                $approved
                    ? 'The Customer cancellation request was approved.'
                    : 'The Customer cancellation request was rejected. The appointment is active again.',
                [
                    'appointment_id' => (int) $appointment->getKey(),
                    'inquiry_id' => (int) $appointment->inquiry_id,
                    'previous_status' => Appointment::STATUS_CANCELLATION_PENDING,
                    'status' => $newStatus,
                    'customer_reason' => $requestReason,
                    'decision_reason' => $reason,
                ]
            );

            return $activeRole?->name === 'Agent'
                ? $this->getAgentAppointmentDetails($actor, (int) $appointment->getKey())
                : $this->getAppointmentDetails((int) $appointment->getKey());
        });
    }

    private function notifyCancellationRequest(
        Appointment $appointment,
        User $customer,
        ?User $agent,
        string $previousStatus,
        string $reason
    ): void {
        $data = array_filter([
            'appointment_id' => (int) $appointment->getKey(),
            'inquiry_id' => (int) $appointment->inquiry_id,
            'previous_status' => $previousStatus,
            'status' => Appointment::STATUS_CANCELLATION_PENDING,
            'scheduled_at' => $appointment->scheduled_at?->toIso8601String(),
            'reason' => $reason,
        ], static fn ($value): bool => $value !== null);

        $recipients = $agent === null
            ? User::query()
                ->where('is_active', true)
                ->whereHas('roles', static fn ($roles) => $roles
                    ->where('roles.name', 'Admin')
                    ->where('roles.guard_name', 'web'))
                ->get()
            : collect([$agent]);

        $recipients
            ->filter(static fn ($recipient): bool => $recipient instanceof User)
            ->reject(fn (User $recipient): bool => (int) $recipient->getKey() === (int) $customer->getKey())
            ->unique(static fn (User $recipient): int => (int) $recipient->getKey())
            ->each(function (User $recipient) use ($data): void {
                $this->appNotificationService->createForRecipient($recipient, [
                    'type' => 'appointment.cancellation_requested',
                    'title' => 'Appointment cancellation requested',
                    'message' => 'A Customer is requesting to cancel an appointment.',
                    'data' => $data,
                ]);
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

            $scheduledAt = $appointment->scheduled_at?->copy();
            $latestStartAt = $scheduledAt?->copy()->addMinutes(
                max(1, (int) ($appointment->duration_minutes ?? 60))
                + Appointment::AGENT_VIEWING_START_GRACE_MINUTES
            );
            $currentTime = now();
            if ($newStatus === Appointment::STATUS_NO_SHOW) {
                if (
                    ! in_array($previousStatus, [
                        Appointment::STATUS_CONFIRMED,
                        Appointment::STATUS_IN_PROGRESS,
                    ], true)
                    || $latestStartAt === null
                    || ! $currentTime->greaterThan($latestStartAt)
                ) {
                    throw ValidationException::withMessages([
                        'status' => 'An appointment can be marked No Show only after its viewing window has ended.',
                    ]);
                }

                $expectedStatus = Appointment::STATUS_NO_SHOW;
            } elseif ($newStatus !== $expectedStatus) {
                throw ValidationException::withMessages([
                    'status' => 'The requested status change is not allowed.',
                ]);
            }

            if ($this->appointmentRepository->findPendingAppointmentProposalForUpdate($id) !== null) {
                throw ValidationException::withMessages([
                    'status' => 'This appointment has a pending proposal awaiting the Customer.',
                ]);
            }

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

            if (
                $expectedStatus === Appointment::STATUS_IN_PROGRESS
                && (
                    $scheduledAt === null
                    || $scheduledAt->greaterThan($currentTime)
                    || $latestStartAt === null
                    || $currentTime->greaterThan($latestStartAt)
                )
            ) {
                throw ValidationException::withMessages([
                    'status' => 'A viewing can start only during its scheduled time and 15-minute grace period.',
                ]);
            }

            $updates = ['status' => $expectedStatus];
            if (
                $expectedStatus === Appointment::STATUS_IN_PROGRESS
                && $appointment->started_at === null
            ) {
                $updates['started_at'] = now();
            }

            $appointment = $this->appointmentRepository->updateAppointment($appointment, $updates);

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

            $this->auditLogService->record(
                action: 'appointment.status_changed',
                auditable: $appointment,
                oldValues: ['status' => $previousStatus],
                newValues: ['status' => $expectedStatus],
                actor: $agent
            );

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

            if (! in_array($appointment->status, [
                Appointment::STATUS_REQUESTED,
                Appointment::STATUS_ASSIGNED,
            ], true)) {
                throw ValidationException::withMessages([
                    'status' => 'Only requested or assigned appointments can be rejected.',
                ]);
            }

            abort_if(
                $this->appointmentRepository->findActiveAgentForAppointment((int) $agent->getKey()) === null,
                403
            );

            $scheduledAt = $appointment->scheduled_at?->copy();
            $previousStatus = (string) $appointment->status;
            $appointment = $this->appointmentRepository->updateAppointment($appointment, [
                'status' => Appointment::STATUS_REJECTED,
            ]);

            $this->appointmentRepository->createAppointmentHistory([
                'appointment_id' => (int) $appointment->getKey(),
                'changed_by' => (int) $agent->getKey(),
                'previous_status' => $previousStatus,
                'new_status' => Appointment::STATUS_REJECTED,
                'previous_scheduled_at' => $scheduledAt,
                'new_scheduled_at' => $scheduledAt,
                'remarks' => $reason,
            ]);

            $this->auditLogService->record(
                action: 'appointment.rejected',
                auditable: $appointment,
                oldValues: ['status' => $previousStatus],
                newValues: [
                    'status' => Appointment::STATUS_REJECTED,
                    'rejection_reason' => $reason,
                ],
                actor: $agent
            );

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

    public function assignAgentToAppointment(int $appointmentId, int $agentId, User $admin): Appointment
    {
        $this->authorizeAdminContext($admin);

        return DB::transaction(function () use ($appointmentId, $agentId, $admin): Appointment {
            $appointment = $this->appointmentRepository->findAppointmentForUpdate($appointmentId);
            if ($appointment->property_id !== null) {
                throw ValidationException::withMessages([
                    'agent_id' => 'Assign an Agent to the property instead of the appointment.',
                ]);
            }

            if (in_array($appointment->status, [
                Appointment::STATUS_CANCELLED,
                Appointment::STATUS_COMPLETED,
                Appointment::STATUS_REJECTED,
                Appointment::STATUS_NO_SHOW,
            ], true)) {
                throw ValidationException::withMessages(['agent_id' => 'This appointment can no longer be assigned.']);
            }

            $agent = $this->appointmentRepository->findActiveAgentForAppointment($agentId);
            if ($agent === null) {
                throw ValidationException::withMessages(['agent_id' => 'Select an active Agent.']);
            }

            $activeAssignment = $appointment->activeAssignment;
            if ($activeAssignment !== null && (int) $activeAssignment->agent_id === (int) $agent->getKey()) {
                return $this->getAppointmentDetails((int) $appointment->getKey());
            }

            $scheduledAt = $appointment->scheduled_at?->copy();
            if ($scheduledAt !== null && $this->appointmentRepository->hasScheduleConflict((int) $agent->getKey(), $scheduledAt, max(1, (int) ($appointment->duration_minutes ?? 60)), (int) $appointment->getKey())) {
                throw ValidationException::withMessages(['agent_id' => 'The selected Agent already has an appointment during this time.']);
            }

            $previousStatus = (string) $appointment->status;
            $previousAgentId = $activeAssignment !== null
                ? (int) $activeAssignment->agent_id
                : null;
            if ($activeAssignment !== null) {
                $this->appointmentRepository->endAppointmentAssignment($activeAssignment, now());
            }

            $this->appointmentRepository->createAppointmentAssignment([
                'appointment_id' => (int) $appointment->getKey(),
                'agent_id' => (int) $agent->getKey(),
                'assigned_by' => (int) $admin->getKey(),
                'assigned_at' => now(),
                'unassigned_at' => null,
            ]);

            $newStatus = in_array($previousStatus, [Appointment::STATUS_LEGACY_PENDING, Appointment::STATUS_REQUESTED, Appointment::STATUS_ASSIGNED], true)
                ? Appointment::STATUS_ASSIGNED
                : $previousStatus;

            $appointment = $this->appointmentRepository->updateAppointment($appointment, ['status' => $newStatus]);
            $this->appointmentRepository->createAppointmentHistory([
                'appointment_id' => (int) $appointment->getKey(),
                'changed_by' => (int) $admin->getKey(),
                'previous_status' => $previousStatus,
                'new_status' => $newStatus,
                'previous_scheduled_at' => $scheduledAt,
                'new_scheduled_at' => $scheduledAt,
                'remarks' => 'Admin assigned Agent '.$agent->name.' to the appointment.',
            ]);

            $this->auditLogService->record(
                action: $previousAgentId === null
                    ? 'appointment.assigned'
                    : 'appointment.reassigned',
                auditable: $appointment,
                oldValues: $previousAgentId === null
                    ? ['status' => $previousStatus]
                    : [
                        'status' => $previousStatus,
                        'assigned_agent_id' => $previousAgentId,
                    ],
                newValues: [
                    'status' => $newStatus,
                    'assigned_agent_id' => (int) $agent->getKey(),
                ],
                actor: $admin
            );

            $this->notifyCustomerAndAgent(
                $appointment,
                $agent,
                $admin,
                'appointment.assigned',
                'Agent assigned to appointment',
                'An Agent has been assigned to your appointment request.',
                [
                    'appointment_id' => (int) $appointment->getKey(),
                    'inquiry_id' => (int) $appointment->inquiry_id,
                    'agent_id' => (int) $agent->getKey(),
                    'status' => $newStatus,
                ]
            );

            return $this->getAppointmentDetails((int) $appointment->getKey());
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

            if (! in_array($appointment->status, [Appointment::STATUS_LEGACY_PENDING, Appointment::STATUS_ASSIGNED, Appointment::STATUS_PENDING_CONFIRMATION, Appointment::STATUS_REQUESTED], true)) {
                throw ValidationException::withMessages([
                    'proposed_datetime' => 'Only assigned or pending appointment requests can receive an alternative time.',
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
            if (! $this->isValidAgentAppointmentSlot($proposedAt, $durationMinutes)) {
                throw ValidationException::withMessages([
                    'proposed_datetime' => 'Choose an hourly appointment slot from Monday through Saturday that ends by 5:00 PM.',
                ]);
            }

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
            $previousStatus = (string) $appointment->status;
            $appointment = $this->appointmentRepository->updateAppointment($appointment, [
                'status' => Appointment::STATUS_PENDING_CONFIRMATION,
            ]);
            $this->appointmentRepository->createAppointmentHistory([
                'appointment_id' => (int) $appointment->getKey(),
                'changed_by' => (int) $agent->getKey(),
                'previous_status' => $previousStatus,
                'new_status' => Appointment::STATUS_PENDING_CONFIRMATION,
                'previous_scheduled_at' => $scheduledAt,
                'new_scheduled_at' => $scheduledAt,
                'remarks' => 'Agent proposed an alternative schedule (proposal #'
                    .$proposal->getKey().').',
            ]);

            $this->auditLogService->record(
                action: 'appointment.reschedule_proposed',
                auditable: $appointment,
                oldValues: [
                    'status' => $previousStatus,
                    'scheduled_at' => $scheduledAt,
                ],
                newValues: [
                    'status' => Appointment::STATUS_PENDING_CONFIRMATION,
                    'scheduled_at' => $scheduledAt,
                    'proposed_scheduled_at' => $proposedAt,
                ],
                actor: $agent
            );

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
                    'status' => Appointment::STATUS_PENDING_CONFIRMATION,
                ]
            );

            return $this->getAgentAppointmentDetails($agent, (int) $appointment->getKey());
        });
    }

    public function respondToCustomerRescheduleRequest(
        User $agent,
        int $appointmentId,
        int $proposalId,
        array $data
    ): Appointment {
        abort_unless(
            AdminDashboardAccess::hasActiveRole($agent, 'Agent')
            && (bool) $agent->is_active,
            403
        );
        if (! in_array($data['decision'] ?? null, ['accepted', 'declined', 'countered'], true)) {
            throw ValidationException::withMessages([
                'decision' => 'Choose whether to accept, decline, or counter-propose.',
            ]);
        }

        return DB::transaction(function () use (
            $agent,
            $appointmentId,
            $proposalId,
            $data
        ): Appointment {
            $appointment = $this->appointmentRepository->findAgentAppointmentForUpdate(
                (int) $agent->getKey(),
                $appointmentId
            );

            if (! in_array($appointment->status, [
                Appointment::STATUS_CONFIRMED,
                Appointment::STATUS_RESCHEDULED,
            ], true)) {
                throw ValidationException::withMessages([
                    'decision' => 'This appointment is no longer eligible for rescheduling.',
                ]);
            }

            $scheduledAt = $appointment->scheduled_at?->copy();
            $previousStatus = (string) $appointment->status;
            if ($scheduledAt === null || ! $scheduledAt->isFuture()) {
                throw ValidationException::withMessages([
                    'decision' => 'The current appointment time has passed and can no longer be changed.',
                ]);
            }

            if ($appointment->assignedAgentId() !== (int) $agent->getKey()) {
                abort(403);
            }

            $proposal = $this->appointmentRepository->findCustomerRescheduleProposalForUpdate(
                $appointmentId,
                $proposalId
            );
            abort_if($proposal === null, 404);

            if ($proposal->status !== AppointmentProposal::STATUS_PENDING) {
                throw ValidationException::withMessages([
                    'decision' => 'This Customer reschedule request has already been answered.',
                ]);
            }

            $pendingCustomerRequest = $this->appointmentRepository
                ->findPendingCustomerRescheduleRequestForUpdate($appointmentId);
            if (
                $pendingCustomerRequest === null
                || (int) $pendingCustomerRequest->getKey() !== (int) $proposal->getKey()
            ) {
                throw ValidationException::withMessages([
                    'decision' => 'This Customer reschedule request is no longer the active request.',
                ]);
            }

            if ($this->appointmentRepository->findPendingAppointmentProposalForUpdate(
                $appointmentId
            ) !== null) {
                throw ValidationException::withMessages([
                    'decision' => 'An Agent counter-proposal is already awaiting the Customer.',
                ]);
            }

            if ($this->appointmentRepository->findActiveAgentForAppointment(
                (int) $agent->getKey()
            ) === null) {
                abort(403);
            }

            $decision = (string) $data['decision'];
            $customerRequestedAt = $proposal->proposed_datetime;
            $customerReason = trim((string) $proposal->message);
            $reason = trim((string) ($data['reason'] ?? ''));
            if (in_array($decision, ['declined', 'countered'], true) && $reason === '') {
                throw ValidationException::withMessages([
                    'reason' => 'A reason is required for declining or counter-proposing.',
                ]);
            }

            if ($decision === 'accepted') {
                if (! $customerRequestedAt->isFuture()) {
                    throw ValidationException::withMessages([
                        'decision' => 'The requested time has passed and can no longer be accepted.',
                    ]);
                }

                $durationMinutes = max(1, (int) ($appointment->duration_minutes ?? 60));
                if ($this->appointmentRepository->hasScheduleConflict(
                    (int) $agent->getKey(),
                    $customerRequestedAt,
                    $durationMinutes,
                    (int) $appointment->getKey()
                )) {
                    throw ValidationException::withMessages([
                        'decision' => 'The requested time is no longer available for the assigned Agent.',
                    ]);
                }

                $appointment = $this->appointmentRepository->updateAppointment($appointment, [
                    'scheduled_at' => $customerRequestedAt,
                    'status' => Appointment::STATUS_RESCHEDULED,
                ]);
                $proposal = $this->appointmentRepository->updateAppointmentProposal($proposal, [
                    'status' => AppointmentProposal::STATUS_APPROVED,
                    'response_reason' => null,
                ]);

                $this->appointmentRepository->createAppointmentHistory([
                    'appointment_id' => (int) $appointment->getKey(),
                    'changed_by' => (int) $agent->getKey(),
                    'previous_status' => $previousStatus,
                    'new_status' => Appointment::STATUS_RESCHEDULED,
                    'previous_scheduled_at' => $scheduledAt,
                    'new_scheduled_at' => $customerRequestedAt,
                    'remarks' => 'Assigned Agent accepted Customer reschedule request #'
                        .$proposal->getKey().' from '
                        .$this->formatDateTime($scheduledAt).' to '
                        .$this->formatDateTime($customerRequestedAt).'. Customer reason: '
                        .$customerReason,
                ]);

                $this->auditLogService->record(
                    action: 'appointment.reschedule_accepted',
                    auditable: $appointment,
                    oldValues: [
                        'status' => $previousStatus,
                        'scheduled_at' => $scheduledAt,
                    ],
                    newValues: [
                        'status' => Appointment::STATUS_RESCHEDULED,
                        'scheduled_at' => $customerRequestedAt,
                    ],
                    actor: $agent
                );

                $this->notifyCustomerAndAgent(
                    $appointment,
                    null,
                    $agent,
                    'appointment.reschedule_accepted',
                    'Reschedule request approved',
                    'Your Agent approved your requested appointment time: '
                        .$this->formatDateTime($customerRequestedAt).'.',
                    [
                        'appointment_id' => (int) $appointment->getKey(),
                        'inquiry_id' => (int) $appointment->inquiry_id,
                        'proposal_id' => (int) $proposal->getKey(),
                        'request_status' => AppointmentProposal::STATUS_APPROVED,
                        'scheduled_at' => $customerRequestedAt->toIso8601String(),
                        'status' => Appointment::STATUS_RESCHEDULED,
                    ]
                );
            } elseif ($decision === 'declined') {
                $this->appointmentRepository->updateAppointmentProposal($proposal, [
                    'status' => AppointmentProposal::STATUS_REJECTED,
                    'response_reason' => $reason,
                ]);

                $this->appointmentRepository->createAppointmentHistory([
                    'appointment_id' => (int) $appointment->getKey(),
                    'changed_by' => (int) $agent->getKey(),
                    'previous_status' => (string) $appointment->status,
                    'new_status' => (string) $appointment->status,
                    'previous_scheduled_at' => $scheduledAt,
                    'new_scheduled_at' => $scheduledAt,
                    'remarks' => 'Assigned Agent declined Customer reschedule request #'
                        .$proposal->getKey().' for '
                        .$this->formatDateTime($customerRequestedAt).'. Customer reason: '
                        .$customerReason.'. Decline reason: '.$reason,
                ]);

                $this->auditLogService->record(
                    action: 'appointment.reschedule_declined',
                    auditable: $appointment,
                    oldValues: ['status' => (string) $appointment->status],
                    newValues: [
                        'status' => (string) $appointment->status,
                        'requested_scheduled_at' => $customerRequestedAt,
                        'decline_reason' => $reason,
                    ],
                    actor: $agent
                );

                $this->notifyCustomerAndAgent(
                    $appointment,
                    null,
                    $agent,
                    'appointment.reschedule_declined',
                    'Reschedule request rejected',
                    'Your Agent rejected your requested appointment time. Reason: '.$reason,
                    [
                        'appointment_id' => (int) $appointment->getKey(),
                        'inquiry_id' => (int) $appointment->inquiry_id,
                        'proposal_id' => (int) $proposal->getKey(),
                        'requested_datetime' => $customerRequestedAt->toIso8601String(),
                        'request_status' => AppointmentProposal::STATUS_REJECTED,
                        'reason' => $reason,
                    ]
                );
            } else {
                $counterAt = Carbon::parse($data['counter_datetime']);
                if (! $counterAt->isFuture()) {
                    throw ValidationException::withMessages([
                        'counter_datetime' => 'The counter-proposed date and time must be in the future.',
                    ]);
                }

                $durationMinutes = max(1, (int) ($appointment->duration_minutes ?? 60));
                if (! $this->isValidAgentAppointmentSlot($counterAt, $durationMinutes)) {
                    throw ValidationException::withMessages([
                        'counter_datetime' => 'Choose an hourly appointment slot from Monday through Saturday that ends by 5:00 PM.',
                    ]);
                }

                if ($this->appointmentRepository->hasScheduleConflict(
                    (int) $agent->getKey(),
                    $counterAt,
                    $durationMinutes,
                    (int) $appointment->getKey()
                )) {
                    throw ValidationException::withMessages([
                        'counter_datetime' => 'The counter-proposed time is not available for the assigned Agent.',
                    ]);
                }

                $proposal = $this->appointmentRepository->updateAppointmentProposal($proposal, [
                    'status' => AppointmentProposal::STATUS_REJECTED,
                    'response_reason' => $reason,
                ]);
                $counterProposal = $this->appointmentRepository->createAppointmentProposal([
                    'appointment_id' => (int) $appointment->getKey(),
                    'direction' => AppointmentProposal::DIRECTION_AGENT,
                    'proposed_by' => (int) $agent->getKey(),
                    'proposed_datetime' => $counterAt,
                    'message' => $reason,
                    'status' => AppointmentProposal::STATUS_PENDING,
                ]);

                $this->appointmentRepository->createAppointmentHistory([
                    'appointment_id' => (int) $appointment->getKey(),
                    'changed_by' => (int) $agent->getKey(),
                    'previous_status' => (string) $appointment->status,
                    'new_status' => (string) $appointment->status,
                    'previous_scheduled_at' => $scheduledAt,
                    'new_scheduled_at' => $scheduledAt,
                    'remarks' => 'Assigned Agent counter-proposed for Customer reschedule request #'
                        .$proposal->getKey().' (proposal #'.$counterProposal->getKey().'): Customer requested '
                        .$this->formatDateTime($customerRequestedAt).'; Agent proposed '
                        .$this->formatDateTime($counterAt).'. Customer reason: '
                        .$customerReason.'. Agent reason: '.$reason,
                ]);

                $this->auditLogService->record(
                    action: 'appointment.reschedule_counter_proposed',
                    auditable: $appointment,
                    oldValues: [
                        'status' => (string) $appointment->status,
                        'scheduled_at' => $scheduledAt,
                    ],
                    newValues: [
                        'status' => (string) $appointment->status,
                        'scheduled_at' => $scheduledAt,
                        'counter_proposed_scheduled_at' => $counterAt,
                    ],
                    actor: $agent
                );

                $this->notifyCustomerAndAgent(
                    $appointment,
                    null,
                    $agent,
                    'appointment.reschedule_counter_proposed',
                    'New appointment time proposed',
                    'Your Agent proposed another appointment time: '
                        .$this->formatDateTime($counterAt).'. Reason: '.$reason,
                    [
                        'appointment_id' => (int) $appointment->getKey(),
                        'inquiry_id' => (int) $appointment->inquiry_id,
                        'customer_proposal_id' => (int) $proposal->getKey(),
                        'proposal_id' => (int) $counterProposal->getKey(),
                        'request_status' => AppointmentProposal::STATUS_REJECTED,
                        'direction' => AppointmentProposal::DIRECTION_AGENT,
                        'requested_datetime' => $customerRequestedAt->toIso8601String(),
                        'proposed_datetime' => $counterAt->toIso8601String(),
                    ]
                );
            }

            return $this->getAgentAppointmentDetails(
                $agent,
                (int) $appointment->getKey()
            );
        });
    }

    /**
     * @return array{
     *     slots: list<array{time: string, label: string, available: bool, reason: string|null}>,
     *     message: string|null
     * }
     */
    public function getAgentRescheduleSlots(
        User $agent,
        int $appointmentId,
        string $date,
        ?int $customerProposalId = null
    ): array {
        abort_unless(
            AdminDashboardAccess::hasActiveRole($agent, 'Agent')
            && (bool) $agent->is_active,
            403
        );

        $appointment = $this->appointmentRepository->findAgentAppointment(
            (int) $agent->getKey(),
            $appointmentId
        );
        $durationMinutes = max(1, (int) ($appointment->duration_minutes ?? 60));

        if ($customerProposalId === null) {
            if (! in_array($appointment->status, [
                Appointment::STATUS_LEGACY_PENDING,
                Appointment::STATUS_ASSIGNED,
                Appointment::STATUS_PENDING_CONFIRMATION,
                Appointment::STATUS_REQUESTED,
            ], true)) {
                throw ValidationException::withMessages([
                    'status' => 'Only assigned or pending appointment requests can receive an alternative time.',
                ]);
            }

            if ($appointment->proposals->contains(
                static fn (AppointmentProposal $proposal): bool => $proposal->direction === AppointmentProposal::DIRECTION_AGENT
                    && $proposal->status === AppointmentProposal::STATUS_PENDING
            )) {
                throw ValidationException::withMessages([
                    'proposed_datetime' => 'This appointment already has a proposal awaiting the Customer.',
                ]);
            }
        } else {
            if (! in_array($appointment->status, [
                Appointment::STATUS_CONFIRMED,
                Appointment::STATUS_RESCHEDULED,
            ], true) || $appointment->scheduled_at === null || ! $appointment->scheduled_at->isFuture()) {
                throw ValidationException::withMessages([
                    'status' => 'This appointment is no longer eligible for rescheduling.',
                ]);
            }

            if ($appointment->assignedAgentId() !== (int) $agent->getKey()) {
                abort(403);
            }

            $customerRequest = $appointment->proposals->first(
                static fn (AppointmentProposal $proposal): bool => (int) $proposal->getKey() === $customerProposalId
                    && $proposal->direction === AppointmentProposal::DIRECTION_CUSTOMER
                    && $proposal->status === AppointmentProposal::STATUS_PENDING
            );
            if ($customerRequest === null) {
                throw ValidationException::withMessages([
                    'proposal_id' => 'This Customer reschedule request is no longer active.',
                ]);
            }

            if ($appointment->proposals->contains(
                static fn (AppointmentProposal $proposal): bool => $proposal->direction === AppointmentProposal::DIRECTION_AGENT
                    && $proposal->status === AppointmentProposal::STATUS_PENDING
            )) {
                throw ValidationException::withMessages([
                    'counter_datetime' => 'An Agent counter-proposal is already awaiting the Customer.',
                ]);
            }
        }

        $day = Carbon::parse($date)->startOfDay();
        if ($day->isSunday()) {
            return [
                'slots' => [],
                'message' => 'Appointment times are available Monday through Saturday.',
            ];
        }

        $slots = [];
        for ($hour = self::APPOINTMENT_START_HOUR; $hour < self::APPOINTMENT_END_HOUR; $hour++) {
            $scheduledAt = $day->copy()->setTime($hour, 0);
            if (! $this->isValidAgentAppointmentSlot($scheduledAt, $durationMinutes)) {
                continue;
            }

            $reason = null;
            if (! $scheduledAt->isFuture()) {
                $reason = 'past';
            } elseif ($this->appointmentRepository->hasScheduleConflict(
                (int) $agent->getKey(),
                $scheduledAt,
                $durationMinutes,
                $appointmentId
            )) {
                $reason = 'booked';
            }

            $slots[] = [
                'time' => $scheduledAt->format('H:i'),
                'label' => $scheduledAt->format('g:i A').' - '
                    .$scheduledAt->copy()->addMinutes($durationMinutes)->format('g:i A'),
                'available' => $reason === null,
                'reason' => $reason,
            ];
        }

        return [
            'slots' => $slots,
            'message' => collect($slots)->contains(
                static fn (array $slot): bool => $slot['available']
            ) ? null : 'No available appointment times for this date. Please choose another date.',
        ];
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

            $scheduledAt = Carbon::parse($data['scheduled_at']);
            if (! $scheduledAt->isFuture()) {
                throw ValidationException::withMessages([
                    'scheduled_at' => 'The appointment must be scheduled for a future date and time.',
                ]);
            }

            $durationMinutes = (int) $data['duration_minutes'];
            $propertyAssignment = $this->appointmentRepository
                ->findCurrentPropertyAssignmentForInquiry($inquiry);
            $assignedAgent = $propertyAssignment === null
                ? null
                : $this->appointmentRepository->findActiveAgentForAppointment(
                    (int) $propertyAssignment->agent_id
                );

            $appointment = $this->appointmentRepository->createAppointment([
                'inquiry_id' => $inquiry->id,
                'appointment_type' => $data['appointment_type'] ?? 'property_viewing',
                'scheduled_at' => $scheduledAt,
                'duration_minutes' => $durationMinutes,
                'status' => $assignedAgent !== null
                    ? Appointment::STATUS_ASSIGNED
                    : Appointment::STATUS_REQUESTED,
                'location' => $data['location'] ?? null,
                'notes' => $data['notes'] ?? null,
                'created_by' => $creator->id,
            ]);

            if ($assignedAgent !== null && $propertyAssignment !== null) {
                $this->appointmentRepository->createAppointmentAssignment([
                    'appointment_id' => (int) $appointment->getKey(),
                    'agent_id' => (int) $assignedAgent->getKey(),
                    'assigned_by' => (int) $propertyAssignment->assigned_by,
                    'assigned_at' => now(),
                    'unassigned_at' => null,
                ]);
            }

            $this->appointmentRepository->createAppointmentHistory([
                'appointment_id' => $appointment->id,
                'changed_by' => $creator->id,
                'previous_status' => null,
                'new_status' => (string) $appointment->status,
                'previous_scheduled_at' => null,
                'new_scheduled_at' => $scheduledAt,
                'remarks' => $assignedAgent !== null
                    ? 'Appointment created by admin and assigned to the property Agent.'
                    : 'Appointment created by admin (requested).',
            ]);

            $this->auditLogService->record(
                action: 'appointment.created',
                auditable: $appointment,
                newValues: [
                    'status' => (string) $appointment->status,
                    'scheduled_at' => $scheduledAt,
                    'appointment_type' => (string) $appointment->appointment_type,
                    'duration_minutes' => (int) $appointment->duration_minutes,
                    'assigned_agent_id' => $appointment->assignedAgentId(),
                ],
                actor: $creator
            );

            if ($assignedAgent !== null) {
                $this->notifyCustomerAndAgent(
                    $appointment,
                    $assignedAgent,
                    $creator,
                    'appointment.created',
                    'Appointment created',
                    'A new appointment has been created and assigned to the property Agent.',
                    [
                        'appointment_id' => (int) $appointment->getKey(),
                        'inquiry_id' => (int) $appointment->inquiry_id,
                        'agent_id' => (int) $assignedAgent->getKey(),
                        'status' => (string) $appointment->status,
                        'scheduled_at' => $appointment->scheduled_at?->toIso8601String(),
                    ]
                );
            } else {
                $this->notifyActiveAdminsOfUnassignedAppointmentRequest($appointment);
            }

            return $appointment;
        });
    }

    public function getAgentAppointmentCreateInquiry(User $agent, int $inquiryId): Inquiry
    {
        $this->authorizeAgentAppointmentCreation($agent);

        $inquiry = $this->appointmentRepository
            ->findEligibleInquiryAssignedToAgentForAppointment(
                $inquiryId,
                (int) $agent->getKey()
            );

        abort_if(
            $inquiry === null
                || $this->appointmentRepository->hasActiveAppointmentForInquiry($inquiryId),
            404
        );

        return $inquiry;
    }

    /**
     * Create an appointment for an inquiry assigned to the acting Agent.
     *
     * @param  array{appointment_type?: string, scheduled_at: string, duration_minutes: int|string, location?: string|null, notes?: string|null}  $data
     */
    public function createAgentAppointment(
        User $agent,
        int $inquiryId,
        array $data
    ): Appointment {
        $this->authorizeAgentAppointmentCreation($agent);

        return DB::transaction(function () use ($agent, $inquiryId, $data): Appointment {
            $inquiry = $this->appointmentRepository
                ->findEligibleInquiryAssignedToAgentForAppointment(
                    $inquiryId,
                    (int) $agent->getKey()
                );

            abort_if($inquiry === null, 404);

            if ($this->appointmentRepository->hasActiveAppointmentForInquiry($inquiryId)) {
                throw ValidationException::withMessages([
                    'inquiry_id' => 'This inquiry already has an active appointment.',
                ]);
            }

            $scheduledAt = Carbon::parse($data['scheduled_at']);
            if (! $scheduledAt->isFuture()) {
                throw ValidationException::withMessages([
                    'scheduled_at' => 'The appointment must be scheduled for a future date and time.',
                ]);
            }

            $durationMinutes = (int) $data['duration_minutes'];
            if (! $this->isValidAgentAppointmentSlot($scheduledAt, $durationMinutes)) {
                throw ValidationException::withMessages([
                    'scheduled_at' => 'Choose an hourly appointment slot from Monday through Saturday that ends by 5:00 PM.',
                ]);
            }

            if ($this->appointmentRepository->hasScheduleConflict(
                (int) $agent->getKey(),
                $scheduledAt,
                $durationMinutes
            )) {
                throw ValidationException::withMessages([
                    'scheduled_at' => 'You already have an appointment during this time.',
                ]);
            }

            $appointment = $this->appointmentRepository->createAppointment([
                'inquiry_id' => (int) $inquiry->getKey(),
                'customer_id' => (int) $inquiry->customer_id,
                'appointment_type' => $data['appointment_type'] ?? 'property_viewing',
                'scheduled_at' => $scheduledAt,
                'duration_minutes' => $durationMinutes,
                'status' => Appointment::STATUS_CONFIRMED,
                'location' => isset($data['location']) && trim((string) $data['location']) !== ''
                    ? trim((string) $data['location'])
                    : null,
                'notes' => isset($data['notes']) && trim((string) $data['notes']) !== ''
                    ? trim((string) $data['notes'])
                    : null,
                'created_by' => (int) $agent->getKey(),
            ]);

            $this->appointmentRepository->createAppointmentAssignment([
                'appointment_id' => (int) $appointment->getKey(),
                'agent_id' => (int) $agent->getKey(),
                'assigned_by' => (int) $agent->getKey(),
                'assigned_at' => now(),
                'unassigned_at' => null,
            ]);

            $this->appointmentRepository->createAppointmentHistory([
                'appointment_id' => (int) $appointment->getKey(),
                'changed_by' => (int) $agent->getKey(),
                'previous_status' => null,
                'new_status' => Appointment::STATUS_CONFIRMED,
                'previous_scheduled_at' => null,
                'new_scheduled_at' => $scheduledAt,
                'remarks' => 'Appointment created by the assigned Agent.',
            ]);

            $this->auditLogService->record(
                action: 'appointment.created',
                auditable: $appointment,
                newValues: [
                    'status' => Appointment::STATUS_CONFIRMED,
                    'scheduled_at' => $scheduledAt,
                    'appointment_type' => (string) $appointment->appointment_type,
                    'duration_minutes' => (int) $appointment->duration_minutes,
                    'assigned_agent_id' => (int) $agent->getKey(),
                ],
                actor: $agent
            );

            $this->notifyCustomerAndAgent(
                $appointment,
                $agent,
                $agent,
                'appointment.assigned',
                'Appointment scheduled',
                'Your Agent scheduled an appointment for your inquiry.',
                [
                    'appointment_id' => (int) $appointment->getKey(),
                    'inquiry_id' => (int) $inquiry->getKey(),
                    'agent_id' => (int) $agent->getKey(),
                    'status' => Appointment::STATUS_CONFIRMED,
                    'appointment_type' => $appointment->appointment_type,
                    'scheduled_at' => $appointment->scheduled_at?->format('l, M j, Y \a\t g:i A'),
                    'duration_minutes' => (int) $appointment->duration_minutes,
                    'location' => $appointment->location ?? 'To be confirmed',
                ]
            );

            return $appointment;
        });
    }

    /**
     * @return array{
     *     slots: list<array{time: string, label: string, available: bool, reason: string|null}>,
     *     message: string|null
     * }
     */
    public function getAgentAppointmentSlots(
        User $agent,
        int $inquiryId,
        string $date,
        int $durationMinutes
    ): array {
        $this->getAgentAppointmentCreateInquiry($agent, $inquiryId);

        $day = Carbon::parse($date)->startOfDay();
        if ($day->isSunday()) {
            return [
                'slots' => [],
                'message' => 'Appointment slots are available Monday through Saturday.',
            ];
        }

        $slots = [];
        for ($hour = self::APPOINTMENT_START_HOUR; $hour < self::APPOINTMENT_END_HOUR; $hour++) {
            $scheduledAt = $day->copy()->setTime($hour, 0);
            if (! $this->isValidAgentAppointmentSlot($scheduledAt, $durationMinutes)) {
                continue;
            }

            $reason = null;
            if (! $scheduledAt->isFuture()) {
                $reason = 'past';
            } elseif ($this->appointmentRepository->hasScheduleConflict(
                (int) $agent->getKey(),
                $scheduledAt,
                $durationMinutes
            )) {
                $reason = 'booked';
            }

            $slots[] = [
                'time' => $scheduledAt->format('H:i'),
                'label' => $scheduledAt->format('g:i A').' - '
                    .$scheduledAt->copy()->addMinutes($durationMinutes)->format('g:i A'),
                'available' => $reason === null,
                'reason' => $reason,
            ];
        }

        return [
            'slots' => $slots,
            'message' => collect($slots)->contains(
                static fn (array $slot): bool => $slot['available']
            ) ? null : 'No available time slots for this date and duration. Choose another date or duration.',
        ];
    }

    /**
     * @return array{
     *     slots: list<array{time: string, label: string, available: bool, reason: string|null}>,
     *     message: string|null
     * }
     */
    public function getCustomerViewingSlots(
        User $customer,
        int $propertyId,
        string $date
    ): array
    {
        $property = $this->propertyRepository->findPubliclyEligibleProperty($propertyId);
        abort_if($property === null, 404);

        $day = Carbon::parse($date)->startOfDay();
        if ($day->isSunday()) {
            return [
                'slots' => [],
                'message' => 'Viewing appointments are available Monday through Saturday.',
            ];
        }

        $propertyAssignment = $this->appointmentRepository
            ->findCurrentPropertyAssignmentForProperty($propertyId);
        $agent = $propertyAssignment === null
            ? null
            : $this->appointmentRepository->findActiveAgentForAppointment(
                (int) $propertyAssignment->agent_id
            );
        $slots = [];

        for ($hour = self::APPOINTMENT_START_HOUR; $hour < self::APPOINTMENT_END_HOUR; $hour++) {
            $scheduledAt = $day->copy()->setTime($hour, 0);
            $reason = null;

            if (! $scheduledAt->isFuture()) {
                $reason = 'past';
            } elseif ($this->appointmentRepository->hasCustomerScheduleConflict(
                (int) $customer->getKey(),
                $scheduledAt,
                self::CUSTOMER_VIEWING_DURATION_MINUTES
            )) {
                $reason = 'booked';
            } elseif ($agent !== null && $this->appointmentRepository->hasScheduleConflict(
                (int) $agent->getKey(),
                $scheduledAt,
                self::CUSTOMER_VIEWING_DURATION_MINUTES
            )) {
                $reason = 'booked';
            } elseif ($agent === null && $this->appointmentRepository->hasPropertyScheduleConflict(
                $propertyId,
                $scheduledAt,
                self::CUSTOMER_VIEWING_DURATION_MINUTES
            )) {
                $reason = 'booked';
            }

            $slots[] = [
                'time' => $scheduledAt->format('H:i'),
                'label' => $scheduledAt->format('g:i A').' - '
                    .$scheduledAt->copy()
                        ->addMinutes(self::CUSTOMER_VIEWING_DURATION_MINUTES)
                        ->format('g:i A'),
                'available' => $reason === null,
                'reason' => $reason,
            ];
        }

        return [
            'slots' => $slots,
            'message' => collect($slots)->contains(
                static fn (array $slot): bool => $slot['available']
            ) ? null : 'No available time slots for this date. Please choose another date.',
        ];
    }

    /**
     * @return array{
     *     slots: list<array{time: string, label: string, available: bool, reason: string|null}>,
     *     message: string|null
     * }
     */
    public function getCustomerRescheduleSlots(
        User $customer,
        int $appointmentId,
        string $date
    ): array {
        abort_unless(
            AdminDashboardAccess::hasActiveRole($customer, CustomerRole::NAME),
            403
        );

        $appointment = $this->appointmentRepository->findCustomerAppointment(
            (int) $customer->getKey(),
            $appointmentId
        );
        $this->ensureCustomerAppointmentPropertyAvailable($appointment);

        if (! in_array($appointment->status, [
            Appointment::STATUS_CONFIRMED,
            Appointment::STATUS_RESCHEDULED,
        ], true)) {
            throw ValidationException::withMessages([
                'status' => 'Only confirmed or rescheduled appointments can be rescheduled.',
            ]);
        }

        if ($appointment->scheduled_at === null || ! $appointment->scheduled_at->isFuture()) {
            throw ValidationException::withMessages([
                'status' => 'The appointment must still be scheduled for a future time.',
            ]);
        }

        if ($appointment->proposals->contains(
            static fn (AppointmentProposal $proposal): bool => $proposal->direction === AppointmentProposal::DIRECTION_CUSTOMER
                && $proposal->status === AppointmentProposal::STATUS_PENDING
        )) {
            throw ValidationException::withMessages([
                'requested_datetime' => 'A reschedule request is already awaiting Agent review.',
            ]);
        }

        $agentId = $appointment->assignedAgentId();
        $agent = $agentId === null
            ? null
            : $this->appointmentRepository->findActiveAgentForAppointment((int) $agentId);

        if ($agent === null) {
            return [
                'slots' => [],
                'message' => 'An active Agent must be assigned before you can request a new time.',
            ];
        }

        if ($appointment->proposals->contains(
            static fn (AppointmentProposal $proposal): bool => $proposal->direction === AppointmentProposal::DIRECTION_AGENT
                && (int) $proposal->proposed_by === (int) $agentId
                && $proposal->status === AppointmentProposal::STATUS_PENDING
        )) {
            throw ValidationException::withMessages([
                'requested_datetime' => 'An Agent counter-proposal is already awaiting your response.',
            ]);
        }

        $day = Carbon::parse($date)->startOfDay();
        if ($day->isSunday()) {
            return [
                'slots' => [],
                'message' => 'Reschedule times are available Monday through Saturday.',
            ];
        }

        $durationMinutes = max(1, (int) ($appointment->duration_minutes ?? 60));
        $slots = [];

        for ($hour = self::APPOINTMENT_START_HOUR; $hour < self::APPOINTMENT_END_HOUR; $hour++) {
            $scheduledAt = $day->copy()->setTime($hour, 0);
            if (! $this->isValidAgentAppointmentSlot($scheduledAt, $durationMinutes)) {
                continue;
            }

            $reason = null;
            if (! $scheduledAt->isFuture()) {
                $reason = 'past';
            } elseif ($this->appointmentRepository->hasScheduleConflict(
                (int) $agent->getKey(),
                $scheduledAt,
                $durationMinutes,
                $appointmentId
            )) {
                $reason = 'booked';
            }

            $slots[] = [
                'time' => $scheduledAt->format('H:i'),
                'label' => $scheduledAt->format('g:i A').' - '
                    .$scheduledAt->copy()->addMinutes($durationMinutes)->format('g:i A'),
                'available' => $reason === null,
                'reason' => $reason,
            ];
        }

        return [
            'slots' => $slots,
            'message' => collect($slots)->contains(
                static fn (array $slot): bool => $slot['available']
            ) ? null : 'No available appointment times for this date. Please choose another date.',
        ];
    }

    /**
     * Create a standalone property-viewing request and assign the property's
     * current active Agent when available. Inquiries remain a separate contact
     * channel and are not required to request a viewing.
     *
     * @param  array{property_id: int, preferred_date: string, preferred_time: string, location: string, customer_message?: string}  $data
     */
    public function createStandaloneViewingRequest(User $customer, array $data): Appointment
    {
        abort_unless(
            AdminDashboardAccess::hasActiveRole($customer, CustomerRole::NAME),
            403
        );

        $property = $this->propertyRepository->findPubliclyEligibleProperty(
            (int) $data['property_id']
        );

        if ($property === null) {
            throw ValidationException::withMessages([
                'property_id' => 'Select an available property for the viewing.',
            ]);
        }

        $scheduledAt = Carbon::parse(
            $data['preferred_date'].' '.$data['preferred_time']
        );

        if (! $scheduledAt->isFuture()) {
            throw ValidationException::withMessages([
                'preferred_date' => 'The requested viewing date and time must be in the future.',
            ]);
        }

        if ($scheduledAt->isSunday()) {
            throw ValidationException::withMessages([
                'preferred_date' => 'Choose a viewing date from Monday through Saturday.',
            ]);
        }

        if (
            $scheduledAt->minute !== 0
            || $scheduledAt->second !== 0
            || $scheduledAt->hour < self::APPOINTMENT_START_HOUR
            || $scheduledAt->hour >= self::APPOINTMENT_END_HOUR
        ) {
            throw ValidationException::withMessages([
                'preferred_time' => 'Choose an available one-hour time slot between 9:00 AM and 4:00 PM.',
            ]);
        }

        return DB::transaction(function () use ($customer, $property, $scheduledAt, $data): Appointment {
            $this->appointmentRepository->lockCustomerSchedule((int) $customer->getKey());

            $propertyAssignment = $this->appointmentRepository
                ->findCurrentPropertyAssignmentForProperty((int) $property->getKey());

            if ($this->appointmentRepository->hasCustomerScheduleConflict(
                (int) $customer->getKey(),
                $scheduledAt,
                self::CUSTOMER_VIEWING_DURATION_MINUTES
            )) {
                throw ValidationException::withMessages([
                    'preferred_time' => 'You already have another appointment at this time. Please choose a different time.',
                ]);
            }

            if ($this->appointmentRepository->hasActiveAppointmentForCustomerAndProperty(
                (int) $customer->getKey(),
                (int) $property->getKey()
            )) {
                throw ValidationException::withMessages([
                    'property_id' => 'You already have an active appointment for this property. Please complete or cancel your existing appointment before booking again.',
                ]);
            }

            $agent = $propertyAssignment === null
                ? null
                : $this->appointmentRepository->findActiveAgentForAppointment(
                    (int) $propertyAssignment->agent_id
                );

            $hasScheduleConflict = $agent !== null
                ? $this->appointmentRepository->hasScheduleConflict(
                    (int) $agent->getKey(),
                    $scheduledAt,
                    self::CUSTOMER_VIEWING_DURATION_MINUTES
                )
                : $this->appointmentRepository->hasPropertyScheduleConflict(
                    (int) $property->getKey(),
                    $scheduledAt,
                    self::CUSTOMER_VIEWING_DURATION_MINUTES
                );

            if ($hasScheduleConflict) {
                throw ValidationException::withMessages([
                    'preferred_time' => 'That time slot is no longer available. Please choose another time.',
                ]);
            }

            $customerMessage = trim((string) ($data['customer_message'] ?? ''));

            $appointment = $this->appointmentRepository->createAppointment([
                'inquiry_id' => null,
                'customer_id' => (int) $customer->getKey(),
                'property_id' => (int) $property->getKey(),
                'appointment_type' => 'property_viewing',
                'scheduled_at' => $scheduledAt,
                'duration_minutes' => self::CUSTOMER_VIEWING_DURATION_MINUTES,
                'status' => Appointment::STATUS_REQUESTED,
                'location' => $data['location'],
                'notes' => null,
                'customer_message' => $customerMessage !== '' ? $customerMessage : null,
                'created_by' => (int) $customer->getKey(),
            ]);

            $this->appointmentRepository->createAppointmentHistory([
                'appointment_id' => (int) $appointment->getKey(),
                'changed_by' => (int) $customer->getKey(),
                'previous_status' => null,
                'new_status' => Appointment::STATUS_REQUESTED,
                'previous_scheduled_at' => null,
                'new_scheduled_at' => $scheduledAt,
                'remarks' => 'Customer submitted a standalone property viewing request.',
            ]);

            $this->auditLogService->record(
                action: 'appointment.created',
                auditable: $appointment,
                newValues: [
                    'status' => Appointment::STATUS_REQUESTED,
                    'scheduled_at' => $scheduledAt,
                    'appointment_type' => 'property_viewing',
                    'duration_minutes' => self::CUSTOMER_VIEWING_DURATION_MINUTES,
                    'property_id' => (int) $property->getKey(),
                    'assigned_agent_id' => $agent?->getKey(),
                ],
                actor: $customer
            );

            if ($agent !== null && $propertyAssignment !== null) {
                $appointment = $this->appointmentRepository->updateAppointment($appointment, [
                    'status' => Appointment::STATUS_ASSIGNED,
                ]);

                $this->appointmentRepository->createAppointmentHistory([
                    'appointment_id' => (int) $appointment->getKey(),
                    'changed_by' => (int) $propertyAssignment->assigned_by,
                    'previous_status' => Appointment::STATUS_REQUESTED,
                    'new_status' => Appointment::STATUS_ASSIGNED,
                    'previous_scheduled_at' => $scheduledAt,
                    'new_scheduled_at' => $scheduledAt,
                    'remarks' => "Appointment automatically assigned to the property's current Agent, "
                        .$agent->name.'.',
                ]);

                $this->auditLogService->record(
                    action: 'appointment.assigned',
                    auditable: $appointment,
                    oldValues: ['status' => Appointment::STATUS_REQUESTED],
                    newValues: [
                        'status' => Appointment::STATUS_ASSIGNED,
                        'assigned_agent_id' => (int) $agent->getKey(),
                    ],
                    actor: $propertyAssignment->assigner instanceof User
                        ? $propertyAssignment->assigner
                        : $customer
                );

                $this->notifyCustomerAndAgent(
                    $appointment,
                    $agent,
                    $propertyAssignment->assigner ?? $customer,
                    'appointment.assigned',
                    'Property viewing request assigned',
                    "The viewing request was assigned to the property's current Agent.",
                    [
                        'appointment_id' => (int) $appointment->getKey(),
                        'customer_id' => (int) $customer->getKey(),
                        'property_id' => (int) $property->getKey(),
                        'agent_id' => (int) $agent->getKey(),
                        'status' => Appointment::STATUS_ASSIGNED,
                    ]
                );
            } else {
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

            if (! (in_array((string) $inquiry->status, ['new', 'assigned', 'contacted'], true))) {
                throw ValidationException::withMessages([
                    'inquiry_id' => 'This inquiry is no longer eligible for an appointment request.',
                ]);
            }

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

            $customerMessage = trim((string) ($data['customer_message'] ?? ''));
            $appointment = $this->appointmentRepository->createAppointment([
                'inquiry_id' => (int) $inquiry->getKey(),
                'appointment_type' => 'property_viewing',
                'scheduled_at' => $scheduledAt,
                'duration_minutes' => 60,
                'status' => Appointment::STATUS_REQUESTED,
                'location' => null,
                'notes' => null,
                'customer_message' => $customerMessage !== '' ? $customerMessage : null,
                'created_by' => (int) $customer->getKey(),
            ]);

            $this->appointmentRepository->createAppointmentHistory([
                'appointment_id' => (int) $appointment->getKey(),
                'changed_by' => (int) $customer->getKey(),
                'previous_status' => null,
                'new_status' => Appointment::STATUS_REQUESTED,
                'previous_scheduled_at' => null,
                'new_scheduled_at' => $scheduledAt,
                'remarks' => 'Customer submitted an appointment request.',
            ]);

            $this->auditLogService->record(
                action: 'appointment.created',
                auditable: $appointment,
                newValues: [
                    'status' => Appointment::STATUS_REQUESTED,
                    'scheduled_at' => $scheduledAt,
                    'appointment_type' => 'property_viewing',
                    'duration_minutes' => 60,
                    'assigned_agent_id' => $appointment->assignedAgentId(),
                ],
                actor: $customer
            );

            $this->notifyActiveAdminsOfUnassignedAppointmentRequest($appointment);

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
            $this->ensureCustomerAppointmentPropertyAvailable($appointment);

            if (! in_array($appointment->status, [Appointment::STATUS_LEGACY_PENDING, Appointment::STATUS_PENDING_CONFIRMATION, Appointment::STATUS_ASSIGNED, Appointment::STATUS_REQUESTED], true)) {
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
            $previousStatus = (string) $appointment->status;
            $proposedAt = $proposal->proposed_datetime;
            $assignedAgentId = $appointment->assignedAgentId();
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
                    'previous_status' => $previousStatus,
                    'new_status' => Appointment::STATUS_CONFIRMED,
                    'previous_scheduled_at' => $previousScheduledAt,
                    'new_scheduled_at' => $proposedAt,
                    'remarks' => 'Customer accepted appointment proposal #'
                        .$proposal->getKey().'.',
                ]);

                $this->auditLogService->record(
                    action: 'appointment.proposal_accepted',
                    auditable: $appointment,
                    oldValues: [
                        'status' => $previousStatus,
                        'scheduled_at' => $previousScheduledAt,
                    ],
                    newValues: [
                        'status' => Appointment::STATUS_CONFIRMED,
                        'scheduled_at' => $proposedAt,
                    ],
                    actor: $customer
                );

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
                $appointment = $this->appointmentRepository->updateAppointment($appointment, [
                    'status' => Appointment::STATUS_ASSIGNED,
                ]);

                $this->appointmentRepository->createAppointmentHistory([
                    'appointment_id' => (int) $appointment->getKey(),
                    'changed_by' => (int) $customer->getKey(),
                    'previous_status' => $previousStatus,
                    'new_status' => Appointment::STATUS_ASSIGNED,
                    'previous_scheduled_at' => $previousScheduledAt,
                    'new_scheduled_at' => $previousScheduledAt,
                    'remarks' => 'Customer declined appointment proposal #'
                        .$proposal->getKey().'; the appointment returned to Assigned for Agent review.',
                ]);

                $this->auditLogService->record(
                    action: 'appointment.proposal_declined',
                    auditable: $appointment,
                    oldValues: [
                        'status' => $previousStatus,
                        'scheduled_at' => $previousScheduledAt,
                    ],
                    newValues: [
                        'status' => Appointment::STATUS_ASSIGNED,
                        'scheduled_at' => $previousScheduledAt,
                    ],
                    actor: $customer
                );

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
                        'status' => Appointment::STATUS_ASSIGNED,
                    ]
                );
            }

            return $this->appointmentRepository->findCustomerAppointment(
                (int) $customer->getKey(),
                $appointmentId
            );
        });
    }

    public function respondToAgentRescheduleCounterProposal(
        User $customer,
        int $appointmentId,
        int $proposalId,
        array $data
    ): Appointment {
        abort_unless(
            AdminDashboardAccess::hasActiveRole($customer, CustomerRole::NAME),
            403
        );

        $decision = $data['decision'] ?? null;
        if (! in_array($decision, ['accepted', 'declined'], true)) {
            throw ValidationException::withMessages([
                'decision' => 'Choose whether to accept or decline the counter-proposal.',
            ]);
        }

        return DB::transaction(function () use (
            $customer,
            $appointmentId,
            $proposalId,
            $decision,
            $data
        ): Appointment {
            $appointment = $this->appointmentRepository->findCustomerAppointmentForUpdate(
                (int) $customer->getKey(),
                $appointmentId
            );
            abort_if($appointment === null, 404);
            $this->ensureCustomerAppointmentPropertyAvailable($appointment);

            if (! in_array($appointment->status, [
                Appointment::STATUS_CONFIRMED,
                Appointment::STATUS_RESCHEDULED,
            ], true)) {
                throw ValidationException::withMessages([
                    'decision' => 'This appointment is no longer eligible for rescheduling.',
                ]);
            }

            $previousScheduledAt = $appointment->scheduled_at?->copy();
            $previousStatus = (string) $appointment->status;
            if ($previousScheduledAt === null || ! $previousScheduledAt->isFuture()) {
                throw ValidationException::withMessages([
                    'decision' => 'The current appointment time has passed and can no longer be changed.',
                ]);
            }

            $proposal = $this->appointmentRepository->findAppointmentProposalForUpdate(
                $appointmentId,
                $proposalId
            );
            abort_if($proposal === null, 404);

            if ($proposal->status !== AppointmentProposal::STATUS_PENDING) {
                throw ValidationException::withMessages([
                    'decision' => 'This counter-proposal has already been answered.',
                ]);
            }

            $pendingProposal = $this->appointmentRepository
                ->findPendingAppointmentProposalForUpdate($appointmentId);
            if (
                $pendingProposal === null
                || (int) $pendingProposal->getKey() !== (int) $proposal->getKey()
            ) {
                throw ValidationException::withMessages([
                    'decision' => 'This counter-proposal is no longer the active proposal.',
                ]);
            }

            $assignedAgentId = $appointment->assignedAgentId();
            if (
                $assignedAgentId === null
                || (int) $proposal->proposed_by !== (int) $assignedAgentId
            ) {
                throw ValidationException::withMessages([
                    'decision' => 'This counter-proposal is no longer associated with the assigned Agent.',
                ]);
            }

            $assignedAgent = $this->appointmentRepository->findActiveAgentForAppointment(
                (int) $assignedAgentId
            );
            if ($assignedAgent === null) {
                throw ValidationException::withMessages([
                    'decision' => 'The assigned Agent is no longer active.',
                ]);
            }

            $proposedAt = $proposal->proposed_datetime;
            $agentReason = trim((string) $proposal->message);
            $reason = trim((string) ($data['reason'] ?? ''));
            if ($decision === 'declined' && ($reason === '' || mb_strlen($reason) > 2000)) {
                throw ValidationException::withMessages([
                    'reason' => 'A decline reason of at most 2,000 characters is required.',
                ]);
            }

            if ($decision === 'accepted') {
                if (! $proposedAt->isFuture()) {
                    throw ValidationException::withMessages([
                        'decision' => 'The counter-proposed time has passed and can no longer be accepted.',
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
                        'decision' => 'The counter-proposed time is no longer available.',
                    ]);
                }

                $appointment = $this->appointmentRepository->updateAppointment($appointment, [
                    'scheduled_at' => $proposedAt,
                    'status' => Appointment::STATUS_RESCHEDULED,
                ]);
                $proposal = $this->appointmentRepository->updateAppointmentProposal($proposal, [
                    'status' => AppointmentProposal::STATUS_ACCEPTED,
                ]);

                $this->appointmentRepository->createAppointmentHistory([
                    'appointment_id' => (int) $appointment->getKey(),
                    'changed_by' => (int) $customer->getKey(),
                    'previous_status' => $previousStatus,
                    'new_status' => Appointment::STATUS_RESCHEDULED,
                    'previous_scheduled_at' => $previousScheduledAt,
                    'new_scheduled_at' => $proposedAt,
                    'remarks' => 'Customer accepted Agent counter-proposal #'
                        .$proposal->getKey().' from '
                        .$this->formatDateTime($previousScheduledAt).' to '
                        .$this->formatDateTime($proposedAt).'. Agent reason: '
                        .$agentReason,
                ]);

                $this->auditLogService->record(
                    action: 'appointment.reschedule_counter_accepted',
                    auditable: $appointment,
                    oldValues: [
                        'status' => $previousStatus,
                        'scheduled_at' => $previousScheduledAt,
                    ],
                    newValues: [
                        'status' => Appointment::STATUS_RESCHEDULED,
                        'scheduled_at' => $proposedAt,
                    ],
                    actor: $customer
                );

                $this->notifyCustomerAndAgent(
                    $appointment,
                    $assignedAgent,
                    $customer,
                    'appointment.reschedule_counter_accepted',
                    'Counter-proposed appointment time accepted',
                    'The Customer accepted your counter-proposed appointment time: '
                        .$this->formatDateTime($proposedAt).'.',
                    [
                        'appointment_id' => (int) $appointment->getKey(),
                        'inquiry_id' => (int) $appointment->inquiry_id,
                        'proposal_id' => (int) $proposal->getKey(),
                        'scheduled_at' => $proposedAt->toIso8601String(),
                        'status' => Appointment::STATUS_RESCHEDULED,
                    ]
                );
            } else {
                $this->appointmentRepository->updateAppointmentProposal($proposal, [
                    'status' => AppointmentProposal::STATUS_DECLINED,
                ]);

                $this->appointmentRepository->createAppointmentHistory([
                    'appointment_id' => (int) $appointment->getKey(),
                    'changed_by' => (int) $customer->getKey(),
                    'previous_status' => $previousStatus,
                    'new_status' => $previousStatus,
                    'previous_scheduled_at' => $previousScheduledAt,
                    'new_scheduled_at' => $previousScheduledAt,
                    'remarks' => 'Customer declined Agent counter-proposal #'
                        .$proposal->getKey().' for '
                        .$this->formatDateTime($proposedAt).'. Agent reason: '
                        .$agentReason.'. Customer reason: '.$reason,
                ]);

                $this->auditLogService->record(
                    action: 'appointment.reschedule_counter_declined',
                    auditable: $appointment,
                    oldValues: [
                        'status' => $previousStatus,
                        'scheduled_at' => $previousScheduledAt,
                    ],
                    newValues: [
                        'status' => $previousStatus,
                        'scheduled_at' => $previousScheduledAt,
                        'decline_reason' => $reason,
                    ],
                    actor: $customer
                );

                $this->notifyCustomerAndAgent(
                    $appointment,
                    $assignedAgent,
                    $customer,
                    'appointment.reschedule_counter_declined',
                    'Counter-proposal declined',
                    'The Customer declined your counter-proposed appointment time. Reason: '.$reason,
                    [
                        'appointment_id' => (int) $appointment->getKey(),
                        'inquiry_id' => (int) $appointment->inquiry_id,
                        'proposal_id' => (int) $proposal->getKey(),
                        'proposed_datetime' => $proposedAt->toIso8601String(),
                        'reason' => $reason,
                    ]
                );
            }

            return $this->getCustomerAppointmentDetails(
                $customer,
                (int) $appointment->getKey()
            );
        });
    }

    private function isValidAgentAppointmentSlot(Carbon $scheduledAt, int $durationMinutes): bool
    {
        if (
            $durationMinutes < 1
            || $scheduledAt->isSunday()
            || $scheduledAt->minute !== 0
            || $scheduledAt->second !== 0
            || $scheduledAt->hour < self::APPOINTMENT_START_HOUR
            || $scheduledAt->hour >= self::APPOINTMENT_END_HOUR
        ) {
            return false;
        }

        $endOfBusinessDay = $scheduledAt->copy()
            ->startOfDay()
            ->setTime(self::APPOINTMENT_END_HOUR, 0);

        return $scheduledAt->copy()
            ->addMinutes($durationMinutes)
            ->lessThanOrEqualTo($endOfBusinessDay);
    }

    private function notifyActiveAdminsOfUnassignedAppointmentRequest(Appointment $appointment): void
    {
        $data = array_filter([
            'appointment_id' => (int) $appointment->getKey(),
            'inquiry_id' => $appointment->inquiry_id !== null
                ? (int) $appointment->inquiry_id
                : null,
            'customer_id' => $appointment->customer_id !== null
                ? (int) $appointment->customer_id
                : null,
            'property_id' => $appointment->property_id !== null
                ? (int) $appointment->property_id
                : null,
            'scheduled_at' => $appointment->scheduled_at?->toIso8601String(),
            'assignment_required' => true,
        ], static fn ($value): bool => $value !== null);

        User::query()
            ->where('is_active', true)
            ->whereHas('roles', static fn ($roles) => $roles
                ->where('roles.name', 'Admin')
                ->where('roles.guard_name', 'web'))
            ->get()
            ->each(function (User $admin) use ($data): void {
                $this->appNotificationService->createForRecipient($admin, [
                    'type' => 'appointment.requested',
                    'title' => 'Property Agent needed for viewing request',
                    'message' => 'A viewing request is waiting for an Agent to be assigned to its property.',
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

    private function ensureCustomerAppointmentPropertyAvailable(Appointment $appointment): void
    {
        $hasLinkedProperty = $appointment->property_id !== null
            || $appointment->inquiry?->propertyListing?->property_id !== null;

        if ($hasLinkedProperty && $appointment->propertyForDisplay() === null) {
            throw ValidationException::withMessages([
                'status' => 'This appointment cannot be changed because its property is no longer available.',
            ]);
        }
    }

    private function authorizeAgentAppointmentCreation(User $agent): void
    {
        abort_unless(
            (bool) $agent->is_active
                && AdminDashboardAccess::hasActiveRole($agent, 'Agent'),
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
        $customer = $appointment->customerForDisplay();

        $agent = $appointment->assignedAgent() ?? $agent;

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

    private function invalidatePendingAgentCounterProposal(
        Appointment $appointment,
        AppointmentProposal $proposal,
        User $actor,
        int $currentAgentId,
        string $reason
    ): void {
        $scheduledAt = $appointment->scheduled_at?->copy();
        $proposalAgentId = (int) $proposal->proposed_by;
        $this->appointmentRepository->updateAppointmentProposal($proposal, [
            'status' => AppointmentProposal::STATUS_DECLINED,
        ]);
        $this->appointmentRepository->createAppointmentHistory([
            'appointment_id' => (int) $appointment->getKey(),
            'changed_by' => (int) $actor->getKey(),
            'previous_status' => (string) $appointment->status,
            'new_status' => (string) $appointment->status,
            'previous_scheduled_at' => $scheduledAt,
            'new_scheduled_at' => $scheduledAt,
            'remarks' => 'Agent counter-proposal invalidated: proposal #'
                .$proposal->getKey().' from Agent #'.$proposalAgentId
                .' to current Agent #'.$currentAgentId
                .' is no longer valid. '.$reason
                .' The Customer may submit a new rescheduling request.',
        ]);

        $this->notifyCustomerAndAgent(
            $appointment,
            null,
            $actor,
            'appointment.reschedule_counter_invalidated',
            'Agent counter-proposal no longer valid',
            'The Agent assignment changed, so the previous counter-proposal is no longer valid. '
                .'You can submit a new rescheduling request.',
            [
                'appointment_id' => (int) $appointment->getKey(),
                'inquiry_id' => (int) $appointment->inquiry_id,
                'proposal_id' => (int) $proposal->getKey(),
                'status' => AppointmentProposal::STATUS_DECLINED,
            ]
        );
    }
}
