<?php

namespace App\Repositories;

use App\Models\Appointment;
use App\Models\AppointmentAssignment;
use App\Models\AppointmentHistory;
use App\Models\Inquiry;
use App\Models\User;
use App\Repositories\Interfaces\AppointmentRepositoryInterface;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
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
                    ->where('appointment_type', 'like', $searchTerm)
                    ->orWhere('location', 'like', $searchTerm)
                    ->orWhere('notes', 'like', $searchTerm)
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
                    ->orWhereHas('activeAssignment.agent', function (Builder $agents) use ($searchTerm): void {
                        $agents
                            ->where('name', 'like', $searchTerm)
                            ->orWhere('email', 'like', $searchTerm);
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
            $query->whereHas('activeAssignment', function (Builder $assignments) use ($filters): void {
                $assignments->where('agent_id', $filters['agent_id']);
            });
        }

        if (($filters['type'] ?? '') !== '') {
            $query->where('appointment_type', $filters['type']);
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
                    ->where('appointment_type', 'like', $searchTerm)
                    ->orWhere('location', 'like', $searchTerm)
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

        if (($filters['type'] ?? '') !== '') {
            $query->where('appointment_type', $filters['type']);
        }

        if (($filters['date'] ?? '') !== '') {
            $query->whereDate('scheduled_at', $filters['date']);
        }

        return $query
            ->orderByDesc('scheduled_at')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function getAgentAppointmentStatuses(int $agentId): Collection
    {
        return $this->agentAppointmentsQuery($agentId)
            ->select('status')
            ->distinct()
            ->orderBy('status')
            ->pluck('status');
    }

    /**
     * Summarise an Agent's active appointments in a single aggregate query.
     *
     * Upcoming appointments are future-dated and still open (not completed or
     * cancelled). Using COUNT(DISTINCT ...) keeps the totals correct even if a
     * historical data set contains duplicate active assignments.
     *
     * @return array{total: int, pending: int, confirmed: int, completed: int, upcoming: int}
     */
    public function getAgentAppointmentSummary(int $agentId): array
    {
        $summary = Appointment::query()
            ->join('appointment_assignments', 'appointment_assignments.appointment_id', '=', 'appointments.id')
            ->where('appointment_assignments.agent_id', $agentId)
            ->whereNull('appointment_assignments.unassigned_at')
            ->selectRaw('COUNT(DISTINCT appointments.id) AS total')
            ->selectRaw(
                'COUNT(DISTINCT CASE WHEN appointments.status = ? THEN appointments.id END) AS pending',
                [Appointment::STATUS_PENDING]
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
                'COUNT(DISTINCT CASE WHEN appointments.scheduled_at > ? AND appointments.status NOT IN (?, ?) THEN appointments.id END) AS upcoming',
                [now(), Appointment::STATUS_COMPLETED, Appointment::STATUS_CANCELLED]
            )
            ->first();

        return [
            'total' => (int) ($summary?->total ?? 0),
            'pending' => (int) ($summary?->pending ?? 0),
            'confirmed' => (int) ($summary?->confirmed ?? 0),
            'completed' => (int) ($summary?->completed ?? 0),
            'upcoming' => (int) ($summary?->upcoming ?? 0),
        ];
    }

    public function getAgentAppointmentTypes(int $agentId): Collection
    {
        return $this->agentAppointmentsQuery($agentId)
            ->select('appointment_type')
            ->distinct()
            ->orderBy('appointment_type')
            ->pluck('appointment_type');
    }

    public function findAgentAppointment(int $agentId, int $id): Appointment
    {
        return $this->agentAppointmentsQuery($agentId)
            ->with([...$this->agentRelations(), ...$this->agentHistoryRelations()])
            ->findOrFail($id);
    }

    public function findAgentAppointmentForUpdate(int $agentId, int $id): Appointment
    {
        return $this->agentAppointmentsQuery($agentId)
            ->with([...$this->agentRelations(), ...$this->agentHistoryRelations()])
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
                    ->whereHas('inquiry.propertyListing.property', function (Builder $properties) use ($searchTerm): void {
                        $properties->where('title', 'like', $searchTerm);
                    })
                    ->orWhereHas('activeAssignment.agent', function (Builder $agents) use ($searchTerm): void {
                        $agents->where('name', 'like', $searchTerm);
                    });
            });
        }

        if (($filters['status'] ?? '') !== '') {
            $query->where('status', $filters['status']);
        }

        if (($filters['type'] ?? '') !== '') {
            $query->where('appointment_type', $filters['type']);
        }

        if (($filters['date'] ?? '') !== '') {
            $query->whereDate('scheduled_at', $filters['date']);
        }

        return $query
            ->orderByDesc('scheduled_at')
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

    public function getCustomerAppointmentTypes(int $customerId): Collection
    {
        return $this->customerAppointmentsQuery($customerId)
            ->select('appointment_type')
            ->distinct()
            ->orderBy('appointment_type')
            ->pluck('appointment_type');
    }

    public function findCustomerAppointment(int $customerId, int $id): Appointment
    {
        return $this->customerAppointmentsQuery($customerId)
            ->with($this->customerRelations())
            ->findOrFail($id);
    }

    public function getStatuses(): Collection
    {
        return Appointment::query()
            ->select('status')
            ->distinct()
            ->orderBy('status')
            ->pluck('status');
    }

    public function getAppointmentTypes(): Collection
    {
        return Appointment::query()
            ->select('appointment_type')
            ->distinct()
            ->orderBy('appointment_type')
            ->pluck('appointment_type');
    }

    public function getAgents(): Collection
    {
        return AppointmentAssignment::query()
            ->whereNull('unassigned_at')
            ->with('agent:id,name,email')
            ->get()
            ->pluck('agent')
            ->filter()
            ->unique('id')
            ->sortBy('name')
            ->values();
    }

    public function getEligibleInquiriesForAppointment(): Collection
    {
        return Inquiry::query()
            ->whereIn('status', ['new', 'assigned', 'contacted'])
            ->with([
                'customer:id,name,email',
                'propertyListing.property:id,title',
                'currentAssignment.agent:id,name,email,is_active',
            ])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get()
            ->each(static function (Inquiry $inquiry): void {
                $currentAgent = $inquiry->currentAssignment?->agent;
                $inquiry->setAttribute(
                    'current_agent_is_inactive',
                    $currentAgent !== null && ! $currentAgent->is_active
                );
            });
    }

    public function getSelectableAgentsForAppointment(): Collection
    {
        return User::query()
            ->whereHas('roles', static function (Builder $roles): void {
                $roles
                    ->where('name', 'Agent')
                    ->where('guard_name', 'web');
            })
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'email']);
    }

    public function findEligibleInquiryForAppointment(int $inquiryId): ?Inquiry
    {
        return Inquiry::query()
            ->whereIn('status', ['new', 'assigned', 'contacted'])
            ->with([
                'customer:id,name,email',
                'propertyListing.property:id,title',
                'currentAssignment.agent:id,name,email,is_active',
            ])
            ->lockForUpdate()
            ->find($inquiryId);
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

        $appointments = Appointment::query()
            ->when(
                $excludeAppointmentId !== null,
                static fn (Builder $query): Builder => $query->whereKeyNot($excludeAppointmentId)
            )
            ->whereNotIn('status', ['cancelled', 'completed'])
            ->whereNotNull('scheduled_at')
            ->where('scheduled_at', '<', $requestedEnd)
            ->whereHas('activeAssignment', static function (Builder $assignments) use ($agentId): void {
                $assignments->where('agent_id', $agentId);
            })
            ->get(['id', 'scheduled_at', 'duration_minutes']);

        return $appointments->contains(static function (Appointment $appointment) use ($requestedStart): bool {
            if ($appointment->scheduled_at === null || $appointment->duration_minutes === null) {
                return false;
            }

            $existingEnd = CarbonImmutable::instance($appointment->scheduled_at)
                ->addMinutes((int) $appointment->duration_minutes);

            return $existingEnd->greaterThan($requestedStart);
        });
    }

    public function createAppointment(array $data): Appointment
    {
        return Appointment::query()->create($data);
    }

    public function findAppointmentForUpdate(int $id): Appointment
    {
        return Appointment::query()
            ->with([
                'inquiry.customer:id,name,email,phone',
                'inquiry.propertyListing.property:id,title',
                'activeAssignment.agent:id,name,email',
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
            'inquiry.customer:id,name,email,phone',
            'inquiry.messages.sender:id,name',
            'inquiry.propertyListing.property:id,title,address_id',
            'inquiry.propertyListing.property.address:id,address_line',
            'activeAssignment.agent:id,name,email',
            'activeAssignment.assigner:id,name',
            'statusHistories.changedBy:id,name',
        ];
    }

    /**
     * Scope appointments to those with an active assignment to the given Agent.
     */
    private function agentAppointmentsQuery(int $agentId): Builder
    {
        return $this->model->newQuery()
            ->select([
                'id',
                'inquiry_id',
                'appointment_type',
                'scheduled_at',
                'duration_minutes',
                'status',
                'location',
                'created_at',
            ])
            ->whereHas('activeAssignment', static function (Builder $assignments) use ($agentId): void {
                $assignments->where('agent_id', $agentId);
            });
    }

    /**
     * @return array<int, string>
     */
    private function agentRelations(): array
    {
        return [
            'inquiry.customer:id,name,email,phone',
            'inquiry.propertyListing.property:id,title,address_id',
            'inquiry.propertyListing.property.address:id,address_line',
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
            'statusHistories:id,appointment_id,changed_by,previous_status,new_status,previous_scheduled_at,new_scheduled_at,created_at',
            'statusHistories.changedBy:id,name',
        ];
    }

    /**
     * Scope appointments to inquiries owned by the given Customer.
     */
    private function customerAppointmentsQuery(int $customerId): Builder
    {
        return $this->model->newQuery()
            ->whereHas('inquiry', static function (Builder $inquiries) use ($customerId): void {
                $inquiries->where('customer_id', $customerId);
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
            'inquiry:id,subject,property_listing_id,customer_id',
            'inquiry.propertyListing:id,property_id',
            'inquiry.propertyListing.property:id,title,address_id',
            'inquiry.propertyListing.property.address:id,address_line',
            'activeAssignment.agent:id,name,email,phone',
        ];
    }
}
