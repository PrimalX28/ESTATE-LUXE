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

    protected AppNotificationService $appNotificationService;

    public function __construct(
        DealInterface $dealRepository,
        AppNotificationService $appNotificationService
    ) {
        $this->dealRepository = $dealRepository;
        $this->appNotificationService = $appNotificationService;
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

        return $this->dealRepository->create(
            $data,
            function (Deal $deal) use ($actor): void {
                $this->notifyDealParties(
                    $deal,
                    $actor,
                    'deal.created',
                    'Deal created',
                    'A new Deal has been created.',
                    [
                        'deal_id' => (int) $deal->getKey(),
                        'inquiry_id' => (int) $deal->inquiry_id,
                        'status' => (string) $deal->status,
                    ]
                );
            }
        );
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

        $actor = Auth::user();
        if (! $actor instanceof User) {
            abort(403);
        }

        return $this->dealRepository->update(
            $id,
            $data,
            function (Deal $deal, string $previousStatus) use ($actor): void {
                $status = (string) $deal->status;
                if ($previousStatus === $status) {
                    return;
                }

                if ($status === 'completed') {
                    $type = 'deal.completed';
                    $title = 'Deal completed';
                    $message = 'A Deal has been completed.';
                } elseif ($status === 'cancelled') {
                    $type = 'deal.cancelled';
                    $title = 'Deal cancelled';
                    $message = 'A Deal has been cancelled.';
                } elseif (
                    $status === 'pending'
                    && in_array($previousStatus, ['completed', 'cancelled'], true)
                ) {
                    $type = 'deal.reopened';
                    $title = 'Deal reopened';
                    $message = 'A Deal has been reopened.';
                } else {
                    return;
                }

                $this->notifyDealParties(
                    $deal,
                    $actor,
                    $type,
                    $title,
                    $message,
                    [
                        'deal_id' => (int) $deal->getKey(),
                        'inquiry_id' => (int) $deal->inquiry_id,
                        'previous_status' => $previousStatus,
                        'status' => $status,
                    ]
                );
            }
        );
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
        $this->authorizeAgentDataAccess($agentId);

        return $this->dealRepository->getPaginatedDealsForAgent(
            $agentId,
            $filters,
            $perPage
        );
    }

    public function getAgentDashboardData(User $agent): array
    {
        $agentId = (int) $agent->getKey();
        $this->authorizeAgentDataAccess($agentId);

        return $this->dealRepository->getAgentDashboardData($agentId);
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

    private function authorizeAgentDataAccess(int $agentId): void
    {
        if ($this->resolveActiveRole() !== 'Agent') {
            abort(403);
        }

        $this->ensureAuthenticatedAgentCanReadDeals();

        if ($agentId !== $this->authenticatedUserId()) {
            abort(403);
        }
    }

    private function notifyDealParties(
        Deal $deal,
        User $actor,
        string $type,
        string $title,
        string $message,
        array $data
    ): void {
        $deal->loadMissing(['inquiry.customer', 'agent']);

        $customer = $this->activeRecipient($deal->inquiry?->customer, CustomerRole::NAME);
        $agent = $this->activeRecipient($deal->agent, 'Agent');

        collect([$customer, $agent])
            ->filter(static fn ($recipient): bool => $recipient instanceof User)
            ->reject(static fn (User $recipient): bool => (int) $recipient->getKey() === (int) $actor->getKey())
            ->unique(static fn (User $recipient): int => (int) $recipient->getKey())
            ->each(function (User $recipient) use ($type, $title, $message, $data): void {
                $this->appNotificationService->createForRecipient($recipient, [
                    'type' => $type,
                    'title' => $title,
                    'message' => $message,
                    'data' => $data,
                ]);
            });
    }

    private function activeRecipient(?User $user, string $role): ?User
    {
        if (
            ! $user instanceof User
            || ! (bool) $user->is_active
            || ! $user->hasRole($role, 'web')
        ) {
            return null;
        }

        return $user;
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
