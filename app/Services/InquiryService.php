<?php

namespace App\Services;

use App\Mail\InquiryCustomerReplyMail;
use App\Models\Inquiry;
use App\Models\InquiryAssignment;
use App\Models\InquiryMessage;
use App\Models\Property;
use App\Models\PropertyAssignment;
use App\Models\User;
use App\Repositories\InquiryRepository;
use App\Support\AdminDashboardAccess;
use App\Support\CustomerRole;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;

class InquiryService extends Common
{
    protected InquiryRepository $inquiryRepository;

    protected AppNotificationService $appNotificationService;

    protected AuditLogService $auditLogService;

    public function __construct(
        InquiryRepository $inquiryRepository,
        AppNotificationService $appNotificationService,
        AuditLogService $auditLogService
    ) {
        parent::__construct($inquiryRepository);
        $this->inquiryRepository = $inquiryRepository;
        $this->appNotificationService = $appNotificationService;
        $this->auditLogService = $auditLogService;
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
        int $propertyListingId,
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

        return DB::transaction(function () use ($property, $propertyListingId, $customer, $subject, $message): Inquiry {
            $inquiry = $this->inquiryRepository->createForCustomer(
                (int) $property->getKey(),
                $propertyListingId,
                (int) $customer->getKey(),
                $subject,
                $message
            );

            $propertyId = $inquiry->propertyListing()->value('property_id');
            $propertyAssignment = $propertyId === null
                ? null
                : PropertyAssignment::query()
                    ->where('property_id', (int) $propertyId)
                    ->whereNull('unassigned_at')
                    ->with('agent')
                    ->lockForUpdate()
                    ->first();
            $agent = $propertyAssignment?->agent;
            $assignedAgentId = null;

            if (
                $agent instanceof User
                && (bool) $agent->is_active
                && $agent->hasRole('Agent', 'web')
            ) {
                $assignment = InquiryAssignment::query()->create([
                    'inquiry_id' => (int) $inquiry->getKey(),
                    'agent_id' => (int) $agent->getKey(),
                    'assigned_by' => (int) $propertyAssignment->assigned_by,
                    'assigned_at' => now(),
                    'unassigned_at' => null,
                ]);
                $assignedAgentId = (int) $agent->getKey();

                $this->appNotificationService->createForRecipient($agent, [
                    'type' => 'inquiry.assigned',
                    'title' => 'Inquiry assigned to you',
                    'message' => 'You have been assigned an inquiry.',
                    'data' => [
                        'inquiry_id' => (int) $inquiry->getKey(),
                        'assignment_id' => (int) $assignment->getKey(),
                    ],
                ]);
            } else {
                User::query()
                    ->where('is_active', true)
                    ->whereHas('roles', fn ($query) => $query
                        ->where('roles.name', 'Admin')
                        ->where('roles.guard_name', 'web'))
                    ->get()
                    ->each(function (User $admin) use ($inquiry): void {
                        $this->appNotificationService->createForRecipient($admin, [
                            'type' => 'inquiry.created',
                            'title' => 'New inquiry received',
                            'message' => 'A customer submitted a new inquiry.',
                            'data' => [
                                'inquiry_id' => (int) $inquiry->getKey(),
                            ],
                        ]);
                    });
            }

            $this->auditLogService->record(
                action: 'inquiry.created',
                auditable: $inquiry,
                newValues: [
                    'status' => $inquiry->status,
                    'assigned_agent_id' => $assignedAgentId,
                ],
                actor: $customer
            );

            return $inquiry;
        });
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

        return DB::transaction(function () use ($inquiryId, $agentId): Inquiry {
            $this->loadInquiryForAuthorization($inquiryId);
            $lockedInquiry = Inquiry::query()
                ->lockForUpdate()
                ->findOrFail($inquiryId);
            Gate::authorize('assign', $lockedInquiry);

            $actor = Auth::user();
            if (! $actor instanceof User) {
                abort(403);
            }

            $previousAssignment = InquiryAssignment::query()
                ->where('inquiry_id', $inquiryId)
                ->whereNull('unassigned_at')
                ->lockForUpdate()
                ->first();
            $previousAssignmentId = $previousAssignment?->getKey();
            $previousAgentId = $previousAssignment === null
                ? null
                : (int) $previousAssignment->agent_id;
            $assignedInquiry = $this->inquiryRepository->assignAgent($inquiryId, $agentId);
            $currentAssignment = InquiryAssignment::query()
                ->where('inquiry_id', $inquiryId)
                ->whereNull('unassigned_at')
                ->with('agent')
                ->lockForUpdate()
                ->firstOrFail();

            if ((int) $currentAssignment->getKey() !== (int) $previousAssignmentId) {
                $this->appNotificationService->createForRecipient(
                    $currentAssignment->agent()->firstOrFail(),
                    [
                        'type' => 'inquiry.assigned',
                        'title' => 'Inquiry assigned to you',
                        'message' => 'You have been assigned an inquiry.',
                        'data' => [
                            'inquiry_id' => (int) $inquiryId,
                            'assignment_id' => (int) $currentAssignment->getKey(),
                        ],
                    ]
                );

                $this->auditLogService->record(
                    action: $previousAgentId === null
                        ? 'inquiry.assigned'
                        : 'inquiry.reassigned',
                    auditable: $lockedInquiry,
                    oldValues: $previousAgentId === null
                        ? null
                        : ['assigned_agent_id' => $previousAgentId],
                    newValues: ['assigned_agent_id' => (int) $currentAssignment->agent_id],
                    actor: $actor
                );
            }

            return $assignedInquiry;
        });
    }

    public function unassignAgent(int $inquiryId): Inquiry
    {
        $this->resolveActiveRole();
        $inquiry = $this->loadInquiryForAuthorization($inquiryId);

        Gate::authorize('assign', $inquiry);

        $actor = Auth::user();
        if (! $actor instanceof User) {
            abort(403);
        }

        return DB::transaction(function () use ($inquiryId, $actor): Inquiry {
            $lockedInquiry = Inquiry::query()
                ->lockForUpdate()
                ->findOrFail($inquiryId);

            $activeAssignment = InquiryAssignment::query()
                ->where('inquiry_id', $inquiryId)
                ->whereNull('unassigned_at')
                ->lockForUpdate()
                ->first();

            $unassignedInquiry = $this->inquiryRepository->unassignAgent($inquiryId);

            if ($activeAssignment !== null) {
                $this->auditLogService->record(
                    action: 'inquiry.unassigned',
                    auditable: $lockedInquiry,
                    oldValues: ['assigned_agent_id' => (int) $activeAssignment->agent_id],
                    newValues: ['assigned_agent_id' => null],
                    actor: $actor
                );
            }

            return $unassignedInquiry;
        });
    }

    public function updateStatus(
        int $inquiryId,
        string $status,
        ?string $reason = null,
        ?string $expectedCurrentStatus = null
    ): Inquiry {
        $activeRole = $this->resolveActiveRole();
        if (! in_array($activeRole, ['Admin', 'Agent'], true)) {
            abort(403);
        }

        $actor = Auth::user();
        if (! $actor instanceof User) {
            abort(403);
        }

        return DB::transaction(function () use (
            $inquiryId,
            $status,
            $reason,
            $expectedCurrentStatus,
            $actor
        ): Inquiry {
            $inquiry = $this->loadInquiryForAuthorization($inquiryId);
            Gate::authorize('updateStatus', $inquiry);

            $lockedInquiry = Inquiry::query()
                ->lockForUpdate()
                ->findOrFail($inquiryId);
            $previousStatus = $lockedInquiry->status;

            if ($expectedCurrentStatus !== null && $previousStatus !== $expectedCurrentStatus) {
                return $lockedInquiry;
            }

            $updatedInquiry = $this->inquiryRepository->updateStatus($inquiryId, $status, $reason);

            if ($previousStatus !== $updatedInquiry->status) {
                $currentAssignment = InquiryAssignment::query()
                    ->where('inquiry_id', $inquiryId)
                    ->whereNull('unassigned_at')
                    ->with('agent')
                    ->lockForUpdate()
                    ->first();

                collect([
                    $updatedInquiry->customer,
                    $currentAssignment?->agent,
                ])
                    ->filter(fn ($recipient): bool => $recipient instanceof User)
                    ->reject(fn (User $recipient): bool => (int) $recipient->getKey() === (int) $actor->getKey())
                    ->unique(fn (User $recipient): int => (int) $recipient->getKey())
                    ->each(function (User $recipient) use ($inquiryId, $previousStatus, $updatedInquiry): void {
                        $this->appNotificationService->createForRecipient($recipient, [
                            'type' => 'inquiry.status_changed',
                            'title' => 'Inquiry status updated',
                            'message' => "Inquiry status changed from {$previousStatus} to {$updatedInquiry->status}.",
                            'data' => [
                                'inquiry_id' => (int) $inquiryId,
                                'previous_status' => $previousStatus,
                                'status' => $updatedInquiry->status,
                            ],
                        ]);
                    });

                $this->auditLogService->record(
                    action: 'inquiry.status_changed',
                    auditable: $updatedInquiry,
                    oldValues: ['status' => $previousStatus],
                    newValues: ['status' => $updatedInquiry->status],
                    actor: $actor
                );
            }

            return $updatedInquiry;
        });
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

    public function replyToCustomer(int $inquiryId, string $subject, string $message): void
    {
        $this->resolveActiveRole();
        $inquiry = $this->loadInquiryForAuthorization($inquiryId);

        Gate::authorize('replyToCustomer', $inquiry);

        $customer = $inquiry->customer;
        if (! $customer || blank($customer->email)) {
            throw ValidationException::withMessages([
                'email' => 'The customer does not have an email address.',
            ]);
        }

        $subject = trim($subject);
        $message = trim($message);

        if ($subject === '') {
            throw ValidationException::withMessages([
                'subject' => 'A subject is required.',
            ]);
        }

        if ($message === '') {
            throw ValidationException::withMessages([
                'message' => 'A reply message is required.',
            ]);
        }

        Mail::to($customer->email)->send(new InquiryCustomerReplyMail($subject, $message));
        $this->updateStatus(
            $inquiryId,
            'contacted',
            'Agent emailed the customer.',
            'new'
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
