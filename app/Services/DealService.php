<?php

namespace App\Services;

use App\Contracts\DealInterface;
use App\Models\Deal;
use App\Models\User;
use App\Support\AdminDashboardAccess;
use App\Support\CustomerRole;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;

class DealService
{
    protected DealInterface $dealRepository;

    public function __construct(DealInterface $dealRepository)
    {
        $this->dealRepository = $dealRepository;
    }

    public function findById(int $id): ?Deal
    {
        $role = $this->resolveActiveRole();
        $deal = $this->dealRepository->findById($id);

        if (! $deal instanceof Deal) {
            return null;
        }

        if ($role === 'Agent') {
            $this->ensureAuthenticatedAgentCanReadDeals();

            if ((int) $deal->agent_id !== $this->authenticatedUserId()) {
                abort(404);
            }
        }

        if ($role === CustomerRole::NAME
            && (int) $deal->inquiry->customer_id !== $this->authenticatedUserId()) {
            abort(404);
        }

        return $deal;
    }

    public function findByInquiryId(int $inquiryId): ?Deal
    {
        $role = $this->resolveActiveRole();
        $deal = $this->dealRepository->findByInquiryId($inquiryId);

        if (! $deal instanceof Deal) {
            return null;
        }

        if ($role === 'Agent') {
            $this->ensureAuthenticatedAgentCanReadDeals();

            if ((int) $deal->agent_id !== $this->authenticatedUserId()) {
                abort(404);
            }
        }

        if ($role === CustomerRole::NAME
            && (int) $deal->inquiry->customer_id !== $this->authenticatedUserId()) {
            abort(404);
        }

        return $deal;
    }

    public function create(array $data): Deal
    {
        $role = $this->resolveActiveRole();

        if (! in_array($role, ['Admin', 'Agent'], true)) {
            abort(403);
        }

        $actor = Auth::user();
        if (! $actor instanceof User || ! $actor->hasRole($role, 'web')) {
            abort(403);
        }

        if ($role === 'Agent') {
            $this->ensureAuthenticatedAgentCanReadDeals();
        }

        return $this->dealRepository->create($data);
    }

    public function getEligibleInquiriesForDealCreation(?int $agentId = null): Collection
    {
        $role = $this->resolveActiveRole();

        if ($role === 'Admin' && $agentId === null) {
            return $this->dealRepository->getEligibleInquiriesForDealCreation();
        }

        if ($role !== 'Agent') {
            abort(403);
        }

        $this->ensureAuthenticatedAgentCanReadDeals();
        $authenticatedAgentId = $this->authenticatedUserId();

        if ($agentId !== null && $agentId !== $authenticatedAgentId) {
            abort(403);
        }

        return $this->dealRepository->getEligibleInquiriesForDealCreation($authenticatedAgentId);
    }

    public function update(int $id, array $data): Deal
    {
        $role = $this->resolveActiveRole();

        if (! in_array($role, ['Admin', 'Agent'], true)) {
            abort(403);
        }

        foreach (['inquiry_id', 'agent_id', 'agreed_amount', 'currency', 'completed_at'] as $protectedField) {
            if (array_key_exists($protectedField, $data)) {
                abort(403);
            }
        }

        if ($role === 'Agent') {
            $deal = $this->dealRepository->findById($id);

            if (! $deal instanceof Deal
                || (int) $deal->agent_id !== $this->authenticatedUserId()) {
                abort(404);
            }
        }

        return $this->dealRepository->update($id, $data);
    }

    public function getPaginatedDealsForAdmin(
        array $filters = [],
        int $perPage = 10
    ): LengthAwarePaginator {
        if ($this->resolveActiveRole() !== 'Admin') {
            abort(403);
        }

        return $this->dealRepository->getPaginatedDealsForAdmin($filters, $perPage);
    }

    public function getPaginatedDealsForAgent(
        int $agentId,
        array $filters = [],
        int $perPage = 10
    ): LengthAwarePaginator {
        if ($this->resolveActiveRole() !== 'Agent') {
            abort(403);
        }

        $this->ensureAuthenticatedAgentCanReadDeals();

        if ($agentId !== $this->authenticatedUserId()) {
            abort(403);
        }

        return $this->dealRepository->getPaginatedDealsForAgent(
            $agentId,
            $filters,
            $perPage
        );
    }

    public function getPaginatedDealsForCustomer(
        int $customerId,
        array $filters = [],
        int $perPage = 10
    ): LengthAwarePaginator {
        if ($this->resolveActiveRole() !== CustomerRole::NAME
            || $customerId !== $this->authenticatedUserId()) {
            abort(403);
        }

        return $this->dealRepository->getPaginatedDealsForCustomer(
            $customerId,
            $filters,
            $perPage
        );
    }

    private function resolveActiveRole(): string
    {
        $user = Auth::user();

        if (! $user instanceof User || ! (bool) $user->is_active) {
            abort(403);
        }

        $role = AdminDashboardAccess::activeRole($user);
        $roleName = $role?->name;

        if (! in_array($roleName, ['Admin', 'Agent', CustomerRole::NAME], true)) {
            abort(403);
        }

        return $roleName;
    }

    private function authenticatedUserId(): int
    {
        $user = Auth::user();

        if (! $user instanceof User) {
            abort(403);
        }

        return (int) $user->getKey();
    }

    private function ensureAuthenticatedAgentCanReadDeals(): void
    {
        $user = Auth::user();

        if (! $user instanceof User
            || ! (bool) $user->is_active
            || ! $user->hasRole('Agent', 'web')) {
            abort(403);
        }
    }

    private function positiveInteger(mixed $value): ?int
    {
        if (! is_int($value) && ! is_string($value)) {
            return null;
        }

        $integer = filter_var($value, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1],
        ]);

        return $integer === false ? null : $integer;
    }
}
