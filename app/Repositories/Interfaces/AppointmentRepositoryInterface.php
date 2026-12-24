<?php

namespace App\Repositories\Interfaces;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use App\Models\Appointment;
use App\Models\AppointmentAssignment;
use App\Models\AppointmentHistory;
use App\Models\AppointmentProposal;
use App\Models\Inquiry;
use App\Models\PropertyAssignment;
use App\Models\User;
use Carbon\CarbonInterface;

interface AppointmentRepositoryInterface
{
    public function getPaginatedAppointments(
        array $filters,
        int $perPage = 10
    ): LengthAwarePaginator;

    public function getPaginatedAgentAppointments(
        int $agentId,
        array $filters,
        int $perPage = 10
    ): LengthAwarePaginator;

    public function getAgentAppointmentStatuses(): Collection;

    /**
     * @return array{total: int, pending: int, confirmed: int, completed: int, upcoming: int}
     */
    public function getAgentAppointmentSummary(int $agentId): array;

    public function getAgentPendingCustomerRescheduleRequestCount(int $agentId): int;

    public function findAgentAppointment(int $agentId, int $id): Appointment;

    public function findAgentAppointmentForUpdate(int $agentId, int $id): Appointment;

    public function getPaginatedCustomerAppointments(
        int $customerId,
        array $filters,
        int $perPage = 10
    ): LengthAwarePaginator;

    public function getCustomerAppointmentStatuses(int $customerId): Collection;

    public function findCustomerAppointment(int $customerId, int $id): Appointment;

    public function findCustomerAppointmentForUpdate(int $customerId, int $id): ?Appointment;

    public function findAppointmentProposalForUpdate(
        int $appointmentId,
        int $proposalId
    ): ?AppointmentProposal;

    public function findPendingAppointmentProposalForUpdate(int $appointmentId): ?AppointmentProposal;

    public function findPendingAgentCounterProposalsForUpdate(int $appointmentId): Collection;

    public function findPendingCustomerRescheduleRequestForUpdate(
        int $appointmentId
    ): ?AppointmentProposal;

    public function findCustomerRescheduleProposalForUpdate(
        int $appointmentId,
        int $proposalId
    ): ?AppointmentProposal;

    public function createAppointmentProposal(array $data): AppointmentProposal;

    public function updateAppointmentProposal(
        AppointmentProposal $proposal,
        array $data
    ): AppointmentProposal;

    public function getStatuses(): Collection;

    public function getAgents(): Collection;

    public function getEligibleInquiriesForAppointment(): Collection;

    public function findEligibleInquiryForAppointment(int $inquiryId): ?Inquiry;

    public function findEligibleInquiryAssignedToAgentForAppointment(
        int $inquiryId,
        int $agentId
    ): ?Inquiry;

    public function findCurrentPropertyAssignmentForInquiry(Inquiry $inquiry): ?PropertyAssignment;

    public function findCurrentPropertyAssignmentForProperty(int $propertyId): ?PropertyAssignment;

    public function findCustomerInquiryForAppointmentRequest(
        int $customerId,
        int $inquiryId
    ): ?Inquiry;

    public function hasActiveAppointmentForInquiry(int $inquiryId): bool;

    public function hasActiveAppointmentForCustomerAndProperty(
        int $customerId,
        int $propertyId
    ): bool;

    public function lockCustomerSchedule(int $customerId): void;

    public function hasCustomerScheduleConflict(
        int $customerId,
        CarbonInterface $scheduledAt,
        int $durationMinutes,
        ?int $excludeAppointmentId = null
    ): bool;

    /**
     * @return Collection<int, User>
     */
    public function getActiveAgents(): Collection;

    public function findActiveAgentForAppointment(int $agentId): ?User;

    public function hasScheduleConflict(
        int $agentId,
        CarbonInterface $scheduledAt,
        int $durationMinutes,
        ?int $excludeAppointmentId = null
    ): bool;

    public function getAgentScheduleAppointments(
        int $agentId,
        CarbonInterface $scheduledAfter,
        CarbonInterface $scheduledBefore
    ): Collection;

    public function getOverlappingAppointments(
        Collection $appointments,
        CarbonInterface $scheduledAt,
        int $durationMinutes
    ): Collection;

    public function hasScheduleConflictWithAppointments(
        Collection $appointments,
        CarbonInterface $scheduledAt,
        int $durationMinutes
    ): bool;

    public function hasPropertyScheduleConflict(
        int $propertyId,
        CarbonInterface $scheduledAt,
        int $durationMinutes,
        ?int $excludeAppointmentId = null
    ): bool;

    public function hasScheduleConflictsForAppointments(
        int $agentId,
        Collection $appointments
    ): bool;

    public function createAppointment(array $data): Appointment;

    public function findAppointmentForUpdate(int $id): Appointment;

    public function updateAppointment(Appointment $appointment, array $data): Appointment;

    public function createAppointmentAssignment(array $data): AppointmentAssignment;

    public function endAppointmentAssignment(AppointmentAssignment $assignment, CarbonInterface $unassignedAt): AppointmentAssignment;

    public function createAppointmentHistory(array $data): AppointmentHistory;

    /**
     * @return array{total: int, by_status: Collection}
     */
    public function getStatistics(): array;

    public function findWithAdminRelations(int $id): Appointment;
}
