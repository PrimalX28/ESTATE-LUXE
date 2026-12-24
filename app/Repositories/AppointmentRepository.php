<?php

namespace App\Repositories;

use App\Models\Appointment;
use App\Models\AppointmentAssignment;
use App\Models\AppointmentHistory;
use App\Models\AppointmentProposal;
use App\Models\Inquiry;
use App\Models\Property;
use App\Models\PropertyAssignment;
use App\Models\User;
use App\Repositories\Interfaces\AppointmentRepositoryInterface;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

class AppointmentRepository extends BaseRepository implements AppointmentRepositoryInterface
{
    public function __construct()
    {
        parent::__construct('Appointment');
    }

    public function getPaginatedAppointments(
        array $filters,
        int $perPage = 10
    ): LengthAwarePaginator {
        $query = $this->model->newQuery()
            ->with($this->adminRelations());

        if (($filters['search'] ?? '') !== '') {
            $search = trim((string) $filters['search']);
            $searchTerm = '%'.$search.'%';

            $query->where(function (Builder $appointments) use ($search, $searchTerm): void {
                $appointments
                    ->where('location', 'like', $searchTerm)
                    ->orWhere('notes', 'like', $searchTerm)
                    ->orWhereHas('customer', function (Builder $customers) use ($searchTerm): void {
                        $customers
                            ->where('name', 'like', $searchTerm)
                            ->orWhere('email', 'like', $searchTerm);
                    })
                    ->orWhereHas('property', function (Builder $properties) use ($searchTerm): void {
                        $properties->where('title', 'like', $searchTerm);
                    })
                    ->orWhereHas('inquiry', function (Builder $inquiries) use ($searchTerm): void {
                        $inquiries->where('subject', 'like', $searchTerm);
                    })
                    ->orWhereHas('inquiry.customer', function (Builder $customers) use ($searchTerm): void {
                        $customers
                            ->where('name', 'like', $searchTerm)
                            ->orWhere('email', 'like', $searchTerm);
                    })
                    ->orWhereHas('inquiry.propertyListing.property', function (Builder $properties) use ($searchTerm): void {
                        $properties->where('title', 'like', $searchTerm);
                    })
                    ->orWhere(static function (Builder $legacyAppointments) use ($searchTerm): void {
                        $legacyAppointments
                            ->whereNull('property_id')
                            ->whereHas('activeAssignment.agent', static function (Builder $agents) use ($searchTerm): void {
                                $agents
                                    ->where('name', 'like', $searchTerm)
                                    ->orWhere('email', 'like', $searchTerm);
                            });
                    })
                    ->orWhere(static function (Builder $propertyAppointments) use ($searchTerm): void {
                        $propertyAppointments
                            ->whereNotNull('property_id')
                            ->whereHas('property.activeAssignment.agent', static function (Builder $agents) use ($searchTerm): void {
                                $agents
                                    ->where('name', 'like', $searchTerm)
                                    ->orWhere('email', 'like', $searchTerm);
                            });
                    });

                if (ctype_digit($search)) {
                    $appointments->orWhere('id', (int) $search);
                }
            });
        }

        if (($filters['status'] ?? '') !== '') {
            $query->where('status', $filters['status']);
        }

        if (($filters['agent_id'] ?? '') !== '') {
            $this->scopeAssignedToAgent($query, (int) $filters['agent_id']);
        }

        if (($filters['date'] ?? '') !== '') {
            $query->whereDate('scheduled_at', $filters['date']);
        }

        return $query
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function getPaginatedAgentAppointments(
        int $agentId,
        array $filters,
        int $perPage = 10
    ): LengthAwarePaginator {
        $query = $this->agentAppointmentsQuery($agentId)
            ->with($this->agentRelations());

        if (($filters['search'] ?? '') !== '') {
            $search = trim((string) $filters['search']);
            $searchTerm = '%'.$search.'%';

            $query->where(function (Builder $appointments) use ($search, $searchTerm): void {
                $appointments
                    ->where('location', 'like', $searchTerm)
                    ->orWhereHas('customer', function (Builder $customers) use ($searchTerm): void {
                        $customers
                            ->where('name', 'like', $searchTerm)
                            ->orWhere('email', 'like', $searchTerm);
                    })
                    ->orWhereHas('property', function (Builder $properties) use ($searchTerm): void {
                        $properties->where('title', 'like', $searchTerm);
                    })
                    ->orWhereHas('inquiry', function (Builder $inquiries) use ($searchTerm): void {
                        $inquiries->where('subject', 'like', $searchTerm);
                    })
                    ->orWhereHas('inquiry.customer', function (Builder $customers) use ($searchTerm): void {
                        $customers
                            ->where('name', 'like', $searchTerm)
                            ->orWhere('email', 'like', $searchTerm);
                    })
                    ->orWhereHas('inquiry.propertyListing.property', function (Builder $properties) use ($searchTerm): void {
                        $properties->where('title', 'like', $searchTerm);
                    });

                if (ctype_digit($search)) {
                    $appointments->orWhere('id', (int) $search);
                }
            });
        }

        if (($filters['status'] ?? '') !== '') {
            $query->where('status', $filters['status']);
        }

        if (! empty($filters['reschedule_requests'])) {
            $query
                ->whereIn('status', [
                    Appointment::STATUS_CONFIRMED,
                    Appointment::STATUS_RESCHEDULED,
                ])
                ->whereHas('pendingCustomerRescheduleRequest');
        }

        if (($filters['date'] ?? '') !== '') {
            $query->whereDate('scheduled_at', $filters['date']);
        }

        return $query
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function getAgentAppointmentStatuses(): Collection
    {
        return collect(Appointment::STATUSES)->sort()->values();
    }

    /**
     * Summarise an Agent's active property and appointment assignments in one query.
     *
     * Upcoming appointments are future-dated and still open (not completed or
     * cancelled). Using COUNT(DISTINCT ...) keeps the totals correct even if a
     * historical data set contains duplicate active assignments.
     *
     * @return array{total: int, assigned: int, confirmed: int, completed: int, upcoming: int}
     */
    public function getAgentAppointmentSummary(int $agentId): array
    {
        $query = Appointment::query();
        $this->scopeAssignedToAgent($query, $agentId);
        $summary = $query
            ->selectRaw('COUNT(DISTINCT appointments.id) AS total')
            ->selectRaw(
                'COUNT(DISTINCT CASE WHEN appointments.status = ? THEN appointments.id END) AS assigned',
                [Appointment::STATUS_ASSIGNED]
            )
            ->selectRaw(
                'COUNT(DISTINCT CASE WHEN appointments.status = ? THEN appointments.id END) AS confirmed',
                [Appointment::STATUS_CONFIRMED]
            )
            ->selectRaw(
                'COUNT(DISTINCT CASE WHEN appointments.status = ? THEN appointments.id END) AS completed',
                [Appointment::STATUS_COMPLETED]
            )
            ->selectRaw(
                "COUNT(DISTINCT CASE WHEN appointments.scheduled_at > ? AND appointments.status NOT IN ('completed', 'cancelled', 'rejected', 'no_show') THEN appointments.id END) AS upcoming",
                [now()]
            )
            ->first();

        return [
            'total' => (int) ($summary?->total ?? 0),
            'assigned' => (int) ($summary?->assigned ?? 0),
            'confirmed' => (int) ($summary?->confirmed ?? 0),
            'completed' => (int) ($summary?->completed ?? 0),
            'upcoming' => (int) ($summary?->upcoming ?? 0),
        ];
    }

    public function getAgentPendingCustomerRescheduleRequestCount(int $agentId): int
    {
        return $this->agentAppointmentsQuery($agentId)
            ->whereIn('status', [
                Appointment::STATUS_CONFIRMED,
                Appointment::STATUS_RESCHEDULED,
            ])
            ->whereHas('pendingCustomerRescheduleRequest')
            ->count();
    }

    public function findAgentAppointment(int $agentId, int $id): Appointment
    {
        return $this->agentAppointmentsQuery($agentId)
            ->with([
                ...$this->agentRelations(),
                ...$this->agentHistoryRelations(),
                ...$this->agentProposalRelations(),
            ])
            ->findOrFail($id);
    }

    public function findAgentAppointmentForUpdate(int $agentId, int $id): Appointment
    {
        return $this->agentAppointmentsQuery($agentId)
            ->with([
                ...$this->agentRelations(),
                ...$this->agentHistoryRelations(),
                ...$this->agentProposalRelations(),
            ])
            ->lockForUpdate()
            ->findOrFail($id);
    }

    public function getPaginatedCustomerAppointments(
        int $customerId,
        array $filters,
        int $perPage = 10
    ): LengthAwarePaginator {
        $query = $this->customerAppointmentsQuery($customerId)
            ->with($this->customerRelations());

        if (($filters['search'] ?? '') !== '') {
            $search = trim((string) $filters['search']);
            $searchTerm = '%'.$search.'%';

            $query->where(function (Builder $appointments) use ($searchTerm): void {
                $appointments
                    ->whereHas('property', function (Builder $properties) use ($searchTerm): void {
                        $properties->where('title', 'like', $searchTerm);
                    })
                    ->orWhereHas('inquiry.propertyListing.property', function (Builder $properties) use ($searchTerm): void {
                        $properties->where('title', 'like', $searchTerm);
                    })
                    ->orWhere(static function (Builder $legacyAppointments) use ($searchTerm): void {
                        $legacyAppointments
                            ->whereNull('property_id')
                            ->whereHas('activeAssignment.agent', static function (Builder $agents) use ($searchTerm): void {
                                $agents->where('name', 'like', $searchTerm);
                            });
                    })
                    ->orWhere(static function (Builder $propertyAppointments) use ($searchTerm): void {
                        $propertyAppointments
                            ->whereNotNull('property_id')
                            ->whereHas('property.activeAssignment.agent', static function (Builder $agents) use ($searchTerm): void {
                                $agents->where('name', 'like', $searchTerm);
                            });
                    });
            });
        }

        if (($filters['status'] ?? '') !== '') {
            $query->where('status', $filters['status']);
        }

        if (($filters['date'] ?? '') !== '') {
            $query->whereDate('scheduled_at', $filters['date']);
        }

        return $query
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function getCustomerAppointmentStatuses(int $customerId): Collection
    {
        return $this->customerAppointmentsQuery($customerId)
            ->select('status')
            ->distinct()
            ->orderBy('status')
            ->pluck('status');
    }

    public function findCustomerAppointment(int $customerId, int $id): Appointment
    {
        return $this->customerAppointmentsQuery($customerId)
            ->with([
                ...$this->customerRelations(),
                ...$this->customerDetailRelations(),
            ])
            ->findOrFail($id);
    }

    public function findCustomerAppointmentForUpdate(int $customerId, int $id): ?Appointment
    {
        return $this->customerAppointmentsQuery($customerId)
            ->with($this->customerRelations())
            ->lockForUpdate()
            ->find($id);
    }

    public function findAppointmentProposalForUpdate(
        int $appointmentId,
        int $proposalId
    ): ?AppointmentProposal {
        return AppointmentProposal::query()
            ->where('appointment_id', $appointmentId)
            ->where('direction', AppointmentProposal::DIRECTION_AGENT)
            ->whereKey($proposalId)
            ->lockForUpdate()
            ->first();
    }

    public function findPendingAppointmentProposalForUpdate(int $appointmentId): ?AppointmentProposal
    {
        return AppointmentProposal::query()
            ->where('appointment_id', $appointmentId)
            ->where('direction', AppointmentProposal::DIRECTION_AGENT)
            ->where('status', AppointmentProposal::STATUS_PENDING)
            ->orderByDesc('id')
            ->lockForUpdate()
            ->first();
    }

    public function findPendingAgentCounterProposalsForUpdate(int $appointmentId): Collection
    {
        return AppointmentProposal::query()
            ->where('appointment_id', $appointmentId)
            ->where('direction', AppointmentProposal::DIRECTION_AGENT)
            ->where('status', AppointmentProposal::STATUS_PENDING)
            ->orderBy('id')
            ->lockForUpdate()
            ->get();
    }

    public function findPendingCustomerRescheduleRequestForUpdate(
        int $appointmentId
    ): ?AppointmentProposal {
        return AppointmentProposal::query()
            ->where('appointment_id', $appointmentId)
            ->where('direction', AppointmentProposal::DIRECTION_CUSTOMER)
            ->where('status', AppointmentProposal::STATUS_PENDING)
            ->orderByDesc('id')
            ->lockForUpdate()
            ->first();
    }

    public function findCustomerRescheduleProposalForUpdate(
        int $appointmentId,
        int $proposalId
    ): ?AppointmentProposal {
        return AppointmentProposal::query()
            ->where('appointment_id', $appointmentId)
            ->where('direction', AppointmentProposal::DIRECTION_CUSTOMER)
            ->whereKey($proposalId)
            ->lockForUpdate()
            ->first();
    }

    public function createAppointmentProposal(array $data): AppointmentProposal
    {
        return AppointmentProposal::query()->create($data);
    }

    public function updateAppointmentProposal(
        AppointmentProposal $proposal,
        array $data
    ): AppointmentProposal {
        $proposal->update($data);

        return $proposal;
    }

    public function getStatuses(): Collection
    {
        return collect(Appointment::STATUSES);
    }

    public function getAgents(): Collection
    {
        $agentIds = AppointmentAssignment::query()
            ->whereNull('unassigned_at')
            ->pluck('agent_id')
            ->merge(PropertyAssignment::query()
                ->whereNull('unassigned_at')
                ->pluck('agent_id'))
            ->unique()
            ->values();

        return User::query()
            ->whereIn('id', $agentIds)
            ->orderBy('name')
            ->get(['id', 'name', 'email']);
    }

    public function getEligibleInquiriesForAppointment(): Collection
    {
        return Inquiry::query()
            ->whereIn('status', ['new', 'assigned', 'contacted'])
            ->whereDoesntHave('appointments', static function (Builder $appointments): void {
                $appointments->whereIn('status', Appointment::ACTIVE_STATUSES);
            })
            ->with([
                'customer:id,name,email',
                'propertyListing.property:id,title',
            ])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();
    }

    public function findEligibleInquiryForAppointment(int $inquiryId): ?Inquiry
    {
        return Inquiry::query()
            ->whereIn('status', ['new', 'assigned', 'contacted'])
            ->with([
                'customer:id,name,email',
                'propertyListing.property:id,title',
            ])
            ->lockForUpdate()
            ->find($inquiryId);
    }

    public function findEligibleInquiryAssignedToAgentForAppointment(
        int $inquiryId,
        int $agentId
    ): ?Inquiry {
        return Inquiry::query()
            ->whereKey($inquiryId)
            ->whereIn('status', ['new', 'assigned', 'contacted'])
            ->whereHas('currentAssignment', static function (Builder $assignments) use ($agentId): void {
                $assignments->where('agent_id', $agentId);
            })
            ->with([
                'customer:id,name,email,phone,is_active',
                'propertyListing.property:id,title,address_id',
                'propertyListing.property.address:id,address_line',
            ])
            ->lockForUpdate()
            ->first();
    }

    public function findCurrentPropertyAssignmentForInquiry(Inquiry $inquiry): ?PropertyAssignment
    {
        $propertyId = (int) $inquiry->propertyListing?->property_id;

        if ($propertyId < 1) {
            return null;
        }

        return $this->findCurrentPropertyAssignmentForProperty($propertyId);
    }

    public function findCurrentPropertyAssignmentForProperty(int $propertyId): ?PropertyAssignment
    {
        $property = Property::withTrashed()
            ->whereKey($propertyId)
            ->lockForUpdate()
            ->first();

        if ($property === null) {
            return null;
        }

        return PropertyAssignment::query()
            ->with('assigner:id,name')
            ->where('property_id', $propertyId)
            ->whereNull('unassigned_at')
            ->lockForUpdate()
            ->first();
    }

    public function findCustomerInquiryForAppointmentRequest(
        int $customerId,
        int $inquiryId
    ): ?Inquiry {
        return Inquiry::query()
            ->whereKey($inquiryId)
            ->where('customer_id', $customerId)
            ->with('propertyListing')
            ->lockForUpdate()
            ->first();
    }

    public function hasActiveAppointmentForInquiry(int $inquiryId): bool
    {
        return Appointment::query()
            ->where('inquiry_id', $inquiryId)
            ->whereIn('status', Appointment::ACTIVE_STATUSES)
            ->exists();
    }

    public function hasActiveAppointmentForCustomerAndProperty(
        int $customerId,
        int $propertyId
    ): bool {
        return Appointment::query()
            ->where('customer_id', $customerId)
            ->where('property_id', $propertyId)
            ->whereIn('status', Appointment::ACTIVE_STATUSES)
            ->exists();
    }

    public function lockCustomerSchedule(int $customerId): void
    {
        User::query()
            ->whereKey($customerId)
            ->lockForUpdate()
            ->firstOrFail();
    }

    public function hasCustomerScheduleConflict(
        int $customerId,
        CarbonInterface $scheduledAt,
        int $durationMinutes,
        ?int $excludeAppointmentId = null
    ): bool {
        $requestedStart = CarbonImmutable::instance($scheduledAt);
        $requestedEnd = $requestedStart->addMinutes($durationMinutes);

        $appointments = Appointment::query()
            ->where('customer_id', $customerId)
            ->when(
                $excludeAppointmentId !== null,
                static fn (Builder $query): Builder => $query->whereKeyNot($excludeAppointmentId)
            )
            ->whereNotIn('status', ['cancelled', 'completed', 'rejected', 'no_show'])
            ->whereNotNull('scheduled_at')
            ->where('scheduled_at', '<', $requestedEnd)
            ->lockForUpdate()
            ->get(['id', 'scheduled_at', 'duration_minutes']);

        return $this->scheduleOverlapsAny($appointments, $requestedStart, $durationMinutes);
    }

    /**
     * @return Collection<int, User>
     */
    public function getActiveAgents(): Collection
    {
        return User::query()
            ->where('is_active', true)
            ->whereHas('roles', static function (Builder $roles): void {
                $roles
                    ->where('name', 'Agent')
                    ->where('guard_name', 'web');
            })
            ->orderBy('name')
            ->get(['id', 'name', 'email']);
    }

    public function findActiveAgentForAppointment(int $agentId): ?User
    {
        return User::query()
            ->whereKey($agentId)
            ->where('is_active', true)
            ->whereHas('roles', static function (Builder $roles): void {
                $roles
                    ->where('name', 'Agent')
                    ->where('guard_name', 'web');
            })
            ->lockForUpdate()
            ->first();
    }

    public function hasScheduleConflict(
        int $agentId,
        CarbonInterface $scheduledAt,
        int $durationMinutes,
        ?int $excludeAppointmentId = null
    ): bool {
        $requestedStart = CarbonImmutable::instance($scheduledAt);
        $requestedEnd = $requestedStart->addMinutes($durationMinutes);

        $this->lockAgentSchedule($agentId);

        $appointments = Appointment::query()
            ->when(
                $excludeAppointmentId !== null,
                static fn (Builder $query): Builder => $query->whereKeyNot($excludeAppointmentId)
            )
            ->whereNotIn('status', ['cancelled', 'completed', 'rejected', 'no_show'])
            ->whereNotNull('scheduled_at')
            ->where('scheduled_at', '<', $requestedEnd)
            ->lockForUpdate();
        $this->scopeAssignedToAgent($appointments, $agentId);
        $appointments = $appointments->get(['id', 'scheduled_at', 'duration_minutes']);

        return $this->scheduleOverlapsAny($appointments, $requestedStart, $durationMinutes);
    }

    public function getAgentScheduleAppointments(
        int $agentId,
        CarbonInterface $scheduledAfter,
        CarbonInterface $scheduledBefore
    ): Collection {
        $appointments = Appointment::query()
            ->with([
                'customer:id,name',
                'inquiry:id,customer_id,property_listing_id',
                'inquiry.customer:id,name',
                'inquiry.propertyListing:id,property_id',
                'inquiry.propertyListing.property:id,title',
                'property:id,title',
            ])
            ->whereNotIn('status', ['cancelled', 'completed', 'rejected', 'no_show'])
            ->whereNotNull('scheduled_at')
            ->where('scheduled_at', '>=', $scheduledAfter)
            ->where('scheduled_at', '<', $scheduledBefore)
            ->orderBy('scheduled_at');
        $this->scopeAssignedToAgent($appointments, $agentId);

        return $appointments->get([
            'id',
            'inquiry_id',
            'customer_id',
            'property_id',
            'scheduled_at',
            'duration_minutes',
            'status',
        ]);
    }

    public function getOverlappingAppointments(
        Collection $appointments,
        CarbonInterface $scheduledAt,
        int $durationMinutes
    ): Collection {
        $requestedStart = CarbonImmutable::instance($scheduledAt);

        return $appointments
            ->filter(function (Appointment $appointment) use (
                $requestedStart,
                $durationMinutes
            ): bool {
                return $appointment->scheduled_at !== null
                    && $appointment->duration_minutes !== null
                    && $this->schedulesOverlap(
                        $requestedStart,
                        $durationMinutes,
                        CarbonImmutable::instance($appointment->scheduled_at),
                        (int) $appointment->duration_minutes
                    );
            })
            ->values();
    }

    public function hasScheduleConflictWithAppointments(
        Collection $appointments,
        CarbonInterface $scheduledAt,
        int $durationMinutes
    ): bool {
        return $this->getOverlappingAppointments(
            $appointments,
            $scheduledAt,
            $durationMinutes
        )->isNotEmpty();
    }

    public function hasPropertyScheduleConflict(
        int $propertyId,
        CarbonInterface $scheduledAt,
        int $durationMinutes,
        ?int $excludeAppointmentId = null
    ): bool {
        $requestedStart = CarbonImmutable::instance($scheduledAt);
        $requestedEnd = $requestedStart->addMinutes($durationMinutes);

        $appointments = Appointment::query()
            ->where(static function (Builder $appointments) use ($propertyId): void {
                $appointments
                    ->where('property_id', $propertyId)
                    ->orWhereHas(
                        'inquiry.propertyListing',
                        static fn (Builder $listings): Builder => $listings->where(
                            'property_id',
                            $propertyId
                        )
                    );
            })
            ->when(
                $excludeAppointmentId !== null,
                static fn (Builder $query): Builder => $query->whereKeyNot($excludeAppointmentId)
            )
            ->whereNotIn('status', ['cancelled', 'completed', 'rejected', 'no_show'])
            ->whereNotNull('scheduled_at')
            ->where('scheduled_at', '<', $requestedEnd)
            ->lockForUpdate()
            ->get(['id', 'scheduled_at', 'duration_minutes']);

        return $this->scheduleOverlapsAny($appointments, $requestedStart, $durationMinutes);
    }

    public function hasScheduleConflictsForAppointments(
        int $agentId,
        Collection $appointments
    ): bool {
        $appointmentIds = $appointments
            ->map(static fn (Appointment $appointment): int => (int) $appointment->getKey())
            ->all();
        $incomingSchedules = $appointments
            ->filter(static fn (Appointment $appointment): bool => $appointment->scheduled_at !== null
                && $appointment->duration_minutes !== null)
            ->map(static function (Appointment $appointment): array {
                $start = CarbonImmutable::instance($appointment->scheduled_at);

                return [
                    'start' => $start,
                    'end' => $start->addMinutes((int) $appointment->duration_minutes),
                    'duration' => (int) $appointment->duration_minutes,
                ];
            })
            ->values();

        if ($incomingSchedules->isEmpty()) {
            return false;
        }

        $this->lockAgentSchedule($agentId);

        $latestIncomingEnd = $incomingSchedules->reduce(
            static function (?CarbonImmutable $latestEnd, array $schedule): CarbonImmutable {
                if ($latestEnd === null || $schedule['end']->greaterThan($latestEnd)) {
                    return $schedule['end'];
                }

                return $latestEnd;
            },
            null
        );

        $existingAppointments = Appointment::query()
            ->whereNotIn('id', $appointmentIds)
            ->whereNotIn('status', ['cancelled', 'completed', 'rejected', 'no_show'])
            ->whereNotNull('scheduled_at')
            ->where('scheduled_at', '<', $latestIncomingEnd)
            ->lockForUpdate();
        $this->scopeAssignedToAgent($existingAppointments, $agentId);
        $existingAppointments = $existingAppointments->get(['id', 'scheduled_at', 'duration_minutes']);

        foreach ($incomingSchedules as $index => $schedule) {
            foreach ($existingAppointments as $existingAppointment) {
                if (
                    $existingAppointment->scheduled_at !== null
                    && $existingAppointment->duration_minutes !== null
                    && $this->schedulesOverlap(
                        $schedule['start'],
                        $schedule['duration'],
                        CarbonImmutable::instance($existingAppointment->scheduled_at),
                        (int) $existingAppointment->duration_minutes
                    )
                ) {
                    return true;
                }
            }

            for ($otherIndex = $index + 1; $otherIndex < $incomingSchedules->count(); $otherIndex++) {
                $otherSchedule = $incomingSchedules->get($otherIndex);

                if ($this->schedulesOverlap(
                    $schedule['start'],
                    $schedule['duration'],
                    $otherSchedule['start'],
                    $otherSchedule['duration']
                )) {
                    return true;
                }
            }
        }

        return false;
    }

    private function lockAgentSchedule(int $agentId): void
    {
        User::query()
            ->whereKey($agentId)
            ->lockForUpdate()
            ->firstOrFail();
    }

    private function scheduleOverlapsAny(
        Collection $appointments,
        CarbonImmutable $requestedStart,
        int $durationMinutes
    ): bool {
        return $this->getOverlappingAppointments(
            $appointments,
            $requestedStart,
            $durationMinutes
        )->isNotEmpty();
    }

    private function schedulesOverlap(
        CarbonInterface $firstStart,
        int $firstDuration,
        CarbonInterface $secondStart,
        int $secondDuration
    ): bool {
        $firstStart = CarbonImmutable::instance($firstStart);
        $secondStart = CarbonImmutable::instance($secondStart);

        return $firstStart->lessThan($secondStart->addMinutes($secondDuration))
            && $secondStart->lessThan($firstStart->addMinutes($firstDuration));
    }

    public function createAppointment(array $data): Appointment
    {
        return Appointment::query()->create($data);
    }

    public function findAppointmentForUpdate(int $id): Appointment
    {
        return Appointment::query()
            ->with([
                'customer:id,name,email,phone,is_active',
                'property:id,title,address_id',
                'property.address:id,address_line',
                'property.activeAssignment.agent:id,name,email,is_active',
                'property.activeAssignment.assigner:id,name',
                'inquiry.customer:id,name,email,phone,is_active',
                'inquiry.propertyListing.property:id,title,address_id',
                'inquiry.propertyListing.property.activeAssignment.agent:id,name,email,is_active',
                'inquiry.propertyListing.property.activeAssignment.assigner:id,name',
                'activeAssignment.agent:id,name,email,is_active',
            ])
            ->lockForUpdate()
            ->findOrFail($id);
    }

    public function updateAppointment(Appointment $appointment, array $data): Appointment
    {
        $appointment->update($data);

        return $appointment;
    }

    public function createAppointmentAssignment(array $data): AppointmentAssignment
    {
        return AppointmentAssignment::query()->create($data);
    }

    public function endAppointmentAssignment(
        AppointmentAssignment $assignment,
        CarbonInterface $unassignedAt
    ): AppointmentAssignment {
        $assignment->update(['unassigned_at' => $unassignedAt]);

        return $assignment;
    }

    public function createAppointmentHistory(array $data): AppointmentHistory
    {
        return AppointmentHistory::query()->create($data);
    }

    public function getStatistics(): array
    {
        $byStatus = Appointment::query()
            ->selectRaw('status, COUNT(*) AS aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        return [
            'total' => (int) Appointment::query()->count(),
            'by_status' => $byStatus,
        ];
    }

    public function findWithAdminRelations(int $id): Appointment
    {
        return Appointment::query()
            ->with($this->adminRelations())
            ->findOrFail($id);
    }

    /**
     * @return array<string, string>
     */
    private function adminRelations(): array
    {
        return [
            'customer:id,name,email,phone,is_active',
            'property:id,title,address_id',
            'property.address:id,address_line',
            'inquiry.customer:id,name,email,phone,is_active',
            'inquiry.messages.sender:id,name',
            'inquiry.propertyListing.property:id,title,address_id',
            'inquiry.propertyListing.property.address:id,address_line',
            'property.activeAssignment.agent:id,name,email,is_active',
            'property.activeAssignment.assigner:id,name',
            'inquiry.propertyListing.property.activeAssignment.agent:id,name,email,is_active',
            'inquiry.propertyListing.property.activeAssignment.assigner:id,name',
            'activeAssignment.agent:id,name,email,is_active',
            'activeAssignment.assigner:id,name',
            'pendingCustomerRescheduleRequest:id,appointment_id',
            'proposals',
            'statusHistories.changedBy:id,name',
        ];
    }

    private function scopeAssignedToAgent(Builder $query, int $agentId): void
    {
        $query->where(static function (Builder $appointments) use ($agentId): void {
            $appointments
                ->where(static function (Builder $propertyAppointments) use ($agentId): void {
                    $propertyAppointments
                        ->whereNotNull('property_id')
                        ->whereHas('property.activeAssignment', static function (Builder $assignments) use ($agentId): void {
                            $assignments->where('agent_id', $agentId);
                        });
                })
                ->orWhere(static function (Builder $otherAppointments) use ($agentId): void {
                    $otherAppointments
                        ->whereNull('property_id')
                        ->whereHas('activeAssignment', static function (Builder $assignments) use ($agentId): void {
                            $assignments->where('agent_id', $agentId);
                        });
                });
        });
    }

    /**
     * Scope appointments to the Agent currently assigned to the property or appointment.
     */
    private function agentAppointmentsQuery(int $agentId): Builder
    {
        $query = $this->model->newQuery()
            ->select([
                'id',
                'inquiry_id',
                'customer_id',
                'property_id',
                'appointment_type',
                'scheduled_at',
                'duration_minutes',
                'status',
                'started_at',
                'cancellation_previous_status',
                'cancellation_reason',
                'cancellation_requested_by',
                'cancelled_by',
                'cancelled_at',
                'location',
                'customer_message',
                'created_at',
            ]);
        $this->scopeAssignedToAgent($query, $agentId);

        return $query;
    }

    /**
     * @return array<int, string>
     */
    private function agentRelations(): array
    {
        return [
            'customer:id,name,email,phone,is_active',
            'property:id,title,address_id',
            'property.address:id,address_line',
            'inquiry.customer:id,name,email,phone,is_active',
            'inquiry.propertyListing.property:id,title,address_id',
            'inquiry.propertyListing.property.address:id,address_line',
            'activeAssignment.agent:id,name,email,is_active',
            'property.activeAssignment.agent:id,name,email,is_active',
            'inquiry.propertyListing.property.activeAssignment.agent:id,name,email,is_active',
            'pendingCustomerRescheduleRequest:id,appointment_id',
        ];
    }

    /**
     * Load only non-private fields for Agent-visible appointment history.
     *
     * @return array<int, string>
     */
    private function agentHistoryRelations(): array
    {
        return [
            'statusHistories' => static function (HasMany $history): void {
                $history
                    ->select([
                        'id',
                        'appointment_id',
                        'changed_by',
                        'previous_status',
                        'new_status',
                        'previous_scheduled_at',
                        'new_scheduled_at',
                        'created_at',
                    ])
                    ->selectRaw(
                        'CASE WHEN (new_status = ? AND previous_status IN (?, ?, ?)) OR remarks LIKE ? THEN remarks ELSE NULL END AS customer_visible_reason',
                        [
                            Appointment::STATUS_REJECTED,
                            Appointment::STATUS_LEGACY_PENDING,
                            Appointment::STATUS_REQUESTED,
                            Appointment::STATUS_ASSIGNED,
                            'Agent counter-proposal invalidated:%',
                        ]
                    )
                    ->selectRaw(
                        'CASE WHEN remarks LIKE ? THEN remarks ELSE NULL END AS counter_proposal_invalidation_reference',
                        ['Agent counter-proposal invalidated:%']
                    );
            },
            'statusHistories.changedBy:id,name',
        ];
    }

    /**
     * @return array<int|string, mixed>
     */
    private function agentProposalRelations(): array
    {
        return [
            'proposals.proposedBy:id,name',
            'pendingProposal',
            'activeAssignment.agent:id,name',
            'property.activeAssignment.agent:id,name',
            'inquiry.propertyListing.property.activeAssignment.agent:id,name',
        ];
    }

    /**
     * Scope appointments to standalone customer records or legacy owned inquiries.
     */
    private function customerAppointmentsQuery(int $customerId): Builder
    {
        return $this->model->newQuery()
            ->where(static function (Builder $appointments) use ($customerId): void {
                $appointments
                    ->where('customer_id', $customerId)
                    ->orWhereHas('inquiry', static function (Builder $inquiries) use ($customerId): void {
                        $inquiries->where('customer_id', $customerId);
                    });
            });
    }

    /**
     * Read-only customer relations. Internal notes, assignment attribution, and
     * appointment history are intentionally excluded.
     *
     * @return array<int, string>
     */
    private function customerRelations(): array
    {
        return [
            'customer:id,name,email,phone',
            'property:id,title,address_id',
            'property.address:id,ward_id,block,building_name,house_number,street_name,unit,address_line,postal_code',
            'property.address.ward:id,township_id,name',
            'property.address.ward.township:id,district_id,name',
            'property.address.ward.township.district:id,state_region_id,name',
            'property.address.ward.township.district.stateRegion:id,country_id,name',
            'property.address.ward.township.district.stateRegion.country:id,name',
            'inquiry:id,subject,property_listing_id,customer_id',
            'inquiry.propertyListing:id,property_id',
            'inquiry.propertyListing.property:id,title,address_id',
            'inquiry.propertyListing.property.address:id,ward_id,block,building_name,house_number,street_name,unit,address_line,postal_code',
            'inquiry.propertyListing.property.address.ward:id,township_id,name',
            'inquiry.propertyListing.property.address.ward.township:id,district_id,name',
            'inquiry.propertyListing.property.address.ward.township.district:id,state_region_id,name',
            'inquiry.propertyListing.property.address.ward.township.district.stateRegion:id,country_id,name',
            'inquiry.propertyListing.property.address.ward.township.district.stateRegion.country:id,name',
            'property.activeAssignment.agent:id,name,email,phone,is_active',
            'inquiry.propertyListing.property.activeAssignment.agent:id,name,email,phone,is_active',
            'activeAssignment.agent:id,name,email,phone,is_active',
            'pendingCustomerRescheduleRequest:id,appointment_id',
        ];
    }

    /**
     * Only rejection reasons and explicit proposal invalidations are customer-visible.
     *
     * @return array<int|string, mixed>
     */
    private function customerDetailRelations(): array
    {
        return [
            'proposals.proposedBy:id,name',
            'pendingProposal',
            'statusHistories' => static function (HasMany $history): void {
                $history
                    ->select([
                        'id',
                        'appointment_id',
                        'changed_by',
                        'previous_status',
                        'new_status',
                        'previous_scheduled_at',
                        'new_scheduled_at',
                        'created_at',
                    ])
                    ->selectRaw(
                        'CASE WHEN new_status = ? AND previous_status IN (?, ?, ?) THEN remarks WHEN remarks LIKE ? THEN ? ELSE NULL END AS customer_visible_reason',
                        [
                            Appointment::STATUS_REJECTED,
                            Appointment::STATUS_LEGACY_PENDING,
                            Appointment::STATUS_REQUESTED,
                            Appointment::STATUS_ASSIGNED,
                            'Agent counter-proposal invalidated:%',
                            'The Agent assignment changed, so the previous counter-proposal is no longer valid. You can submit a new rescheduling request.',
                        ]
                    )
                    ->selectRaw(
                        'CASE WHEN remarks LIKE ? THEN remarks ELSE NULL END AS counter_proposal_invalidation_reference',
                        ['Agent counter-proposal invalidated:%']
                    );
            },
            'statusHistories.changedBy:id,name',
        ];
    }
}
