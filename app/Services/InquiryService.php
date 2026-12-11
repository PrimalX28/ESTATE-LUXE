<?php

namespace App\Services;

use App\Models\Inquiry;
use App\Models\InquiryMessage;
use App\Models\Property;
use App\Models\User;
use App\Repositories\InquiryRepository;
use App\Support\AdminDashboardAccess;
use App\Support\CustomerRole;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

class InquiryService extends Common
{
    protected InquiryRepository $inquiryRepository;

    public function __construct(InquiryRepository $inquiryRepository)
    {
        parent::__construct($inquiryRepository);
        $this->inquiryRepository = $inquiryRepository;
    }

    public function getPaginatedInquiriesByRole(
        string $role,
        array $filters = [],
        int $perPage = 10
    ): LengthAwarePaginator {
        $trustedRole = $this->resolveActiveRole();

        Gate::authorize('viewAny', Inquiry::class);

        return $this->inquiryRepository->getPaginatedInquiriesByRole(
            $trustedRole,
            $filters,
            $perPage
        );
    }

    public function findByIdForRole(int $id, string $role): ?Inquiry
    {
        $trustedRole = $this->resolveActiveRole();
        $inquiry = $this->inquiryRepository->findByIdForRole($id, $trustedRole);

        if (! $inquiry instanceof Inquiry) {
            abort(404);
        }

        Gate::authorize('view', $inquiry);

        return $inquiry;
    }

    public function createForCustomer(
        Property $property,
        ?string $subject,
        string $message
    ): Inquiry {
        if ($this->resolveActiveRole() !== CustomerRole::NAME) {
            abort(403);
        }

        $customer = Auth::user();
        if (! $customer instanceof User) {
            abort(403);
        }

        Gate::authorize('create', Inquiry::class);

        return $this->inquiryRepository->createForCustomer(
            (int) $property->getKey(),
            (int) $customer->getKey(),
            $subject,
            $message
        );
    }

    public function getAvailableAgents(): Collection
    {
        $trustedRole = $this->resolveActiveRole();

        if ($trustedRole !== 'Admin') {
            abort(403, 'Only Admin may retrieve inquiry agents.');
        }

        return $this->inquiryRepository->getAvailableAgents();
    }

    public function getManagementStatisticsByRole(string $role): array
    {
        $trustedRole = $this->resolveActiveRole();

        Gate::authorize('viewAny', Inquiry::class);

        return $this->inquiryRepository->getManagementStatisticsByRole($trustedRole);
    }

    public function assignAgent(int $inquiryId, int $agentId): Inquiry
    {
        $this->resolveActiveRole();
        $inquiry = $this->loadInquiryForAuthorization($inquiryId);

        Gate::authorize('assign', $inquiry);

        return $this->inquiryRepository->assignAgent($inquiryId, $agentId);
    }

    public function unassignAgent(int $inquiryId): Inquiry
    {
        $this->resolveActiveRole();
        $inquiry = $this->loadInquiryForAuthorization($inquiryId);

        Gate::authorize('assign', $inquiry);

        return $this->inquiryRepository->unassignAgent($inquiryId);
    }

    public function updateStatus(
        int $inquiryId,
        string $status,
        ?string $reason = null
    ): Inquiry {
        $activeRole = $this->resolveActiveRole();
        if (! in_array($activeRole, ['Admin', 'Agent'], true)) {
            abort(403);
        }

        $inquiry = $this->loadInquiryForAuthorization($inquiryId);

        Gate::authorize('updateStatus', $inquiry);

        return $this->inquiryRepository->updateStatus($inquiryId, $status, $reason);
    }

    public function confirmAgreementAsCustomer(
        int $inquiryId,
        string $agreedAmount,
        string $agreedCurrency
    ): Inquiry {
        if ($this->resolveActiveRole() !== CustomerRole::NAME) {
            abort(403);
        }

        $customer = Auth::user();

        if (! $customer instanceof User) {
            abort(403);
        }

        $inquiry = $this->loadInquiryForAuthorization($inquiryId);
        Gate::authorize('confirmAgreementAsCustomer', $inquiry);

        return $this->inquiryRepository->confirmAgreementAsCustomer(
            $inquiryId,
            (int) $customer->getKey(),
            $agreedAmount,
            $agreedCurrency
        );
    }

    public function confirmAgreementAsAgent(
        int $inquiryId,
        string $agreedAmount,
        string $agreedCurrency
    ): Inquiry {
        if ($this->resolveActiveRole() !== 'Agent') {
            abort(403);
        }

        $agent = Auth::user();

        if (! $agent instanceof User) {
            abort(403);
        }

        $inquiry = $this->loadInquiryForAuthorization($inquiryId);
        Gate::authorize('confirmAgreementAsAgent', $inquiry);

        $assignment = $inquiry->currentAssignment()->first();

        if ($assignment === null || (int) $assignment->agent_id !== (int) $agent->getKey()) {
            abort(403);
        }

        return $this->inquiryRepository->confirmAgreementAsAgent(
            $inquiryId,
            (int) $agent->getKey(),
            (int) $assignment->getKey(),
            $agreedAmount,
            $agreedCurrency
        );
    }

    public function getMessages(int $inquiryId): Collection
    {
        $this->resolveActiveRole();
        $inquiry = $this->loadInquiryForAuthorization($inquiryId);

        Gate::authorize('view', $inquiry);

        return $this->inquiryRepository->getMessages($inquiryId);
    }

    public function sendMessage(int $inquiryId, string $message): InquiryMessage
    {
        $this->resolveActiveRole();
        $inquiry = $this->loadInquiryForAuthorization($inquiryId);

        Gate::authorize('sendMessage', $inquiry);

        return $this->inquiryRepository->sendMessage($inquiryId, $message);
    }

    private function resolveActiveRole(): string
    {
        $user = Auth::user();

        if (! $user instanceof User || ! (bool) $user->is_active) {
            abort(403);
        }

        $role = AdminDashboardAccess::activeRole($user);
        $roleName = $role?->name;

        if (! in_array($roleName, ['Admin', 'Agent', 'Customer'], true)) {
            abort(403);
        }

        return $roleName;
    }

    private function loadInquiryForAuthorization(int $inquiryId): Inquiry
    {
        $trustedRole = $this->resolveActiveRole();
        $inquiry = $this->inquiryRepository->findByIdForRole($inquiryId, $trustedRole);

        if (! $inquiry instanceof Inquiry) {
            abort(404);
        }

        return $inquiry;
    }
}
