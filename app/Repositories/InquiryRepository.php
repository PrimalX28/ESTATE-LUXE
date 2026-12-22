<?php

namespace App\Repositories;

use App\Contracts\InquiryInterface;
use App\Models\Inquiry;
use App\Models\InquiryAssignment;
use App\Models\InquiryMessage;
use App\Models\InquiryStatusHistory;
use App\Models\Property;
use App\Models\User;
use App\Support\AdminDashboardAccess;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class InquiryRepository extends BaseRepository implements InquiryInterface
{
    private const ALLOWED_STATUSES = [
        'new',
        'contacted',
        'in_progress',
        'waiting_for_customer',
        'closed',
    ];

    public function __construct()
    {
        parent::__construct('Inquiry');
    }

    public function getPaginatedInquiriesByRole(
        string $role,
        array $filters = [],
        int $perPage = 10
    ): LengthAwarePaginator {
        $query = $this->model->newQuery();
        $this->applyRoleVisibilityScope($query, $role);

        $query->with([
            'customer:' . (in_array($role, ['Admin', 'Agent'], true) ? 'id,name,email,phone' : 'id,name,email'),
            'propertyListing.property:' . (in_array($role, ['Admin', 'Agent'], true)
                ? 'id,title,address_id,category_id,property_type_id,bedrooms,bathrooms,land_area,land_area_unit,floor_area,floor_area_unit'
                : 'id,title'),
            'currentAssignment.agent:id,name,email,phone',
        ]);

        if (in_array($role, ['Admin', 'Agent'], true)) {
            $query->with([
                'propertyListing.property.address:id,ward_id,block,building_name,house_number,street_name,unit,address_line,postal_code',
                'propertyListing.property.address.ward:id,township_id,name',
                'propertyListing.property.address.ward.township:id,district_id,name',
                'propertyListing.property.address.ward.township.district:id,state_region_id,name',
                'propertyListing.property.address.ward.township.district.stateRegion:id,country_id,name',
                'propertyListing.property.address.ward.township.district.stateRegion.country:id,name',
                'propertyListing.property.category:id,name',
                'propertyListing.property.propertyType:id,name',
                'propertyListing.property.media',
                'messages' => function ($messageQuery): void {
                    $messageQuery
                        ->select(['id', 'inquiry_id', 'sender_id', 'message', 'created_at'])
                        ->oldest('created_at')
                        ->oldest('id')
                        ->limit(1);
                },
                'statusHistory' => function ($historyQuery): void {
                    $historyQuery
                        ->with('changedBy:id,name,email')
                        ->latest('created_at');
                },
            ]);
        }

        if (! empty($filters['search'])) {
            $search = trim((string) $filters['search']);
            $reference = null;
            if (preg_match('/^INQ-(\d{4})-(\d{3,})$/i', $search, $matches) === 1) {
                $referenceId = (int) $matches[2];
                if (str_pad((string) $referenceId, 3, '0', STR_PAD_LEFT) === $matches[2]) {
                    $reference = ['year' => (int) $matches[1], 'id' => $referenceId];
                }
            }

            $query->where(function (Builder $searchQuery) use ($search, $reference): void {
                $searchQuery
                    ->where('subject', 'like', '%' . $search . '%')
                    ->orWhereHas('customer', function (Builder $customerQuery) use ($search): void {
                        $customerQuery
                            ->where('name', 'like', '%' . $search . '%')
                            ->orWhere('email', 'like', '%' . $search . '%');
                    })
                    ->orWhereHas('propertyListing.property', function (Builder $propertyQuery) use ($search): void {
                        $propertyQuery->where('title', 'like', '%' . $search . '%');
                    });

                if ($reference !== null) {
                    $searchQuery->orWhere(function (Builder $referenceQuery) use ($reference): void {
                        $referenceQuery
                            ->whereKey($reference['id'])
                            ->whereYear('created_at', $reference['year']);
                    });
                }
            });
        }

        if (! empty($filters['status']) && in_array($filters['status'], self::ALLOWED_STATUSES, true)) {
            $query->where('status', $filters['status']);
        }

        if (! empty($filters['date_from'])) {
            $query->whereDate('created_at', '>=', $filters['date_from']);
        }

        if (! empty($filters['date_to'])) {
            $query->whereDate('created_at', '<=', $filters['date_to']);
        }

        if (! empty($filters['agent_id']) && $filters['agent_id'] !== 'ALL') {
            if ($filters['agent_id'] === 'UNASSIGNED') {
                $query->whereDoesntHave('assignments', function (Builder $assignmentQuery): void {
                    $assignmentQuery->whereNull('unassigned_at');
                });
            } else {
                $query->whereHas('currentAssignment', function (Builder $assignmentQuery) use ($filters): void {
                    $assignmentQuery->where('agent_id', (int) $filters['agent_id']);
                });
            }
        }

        return $query
            ->latest('created_at')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function findByIdForRole(int $id, string $role): ?Inquiry
    {
        $query = $this->model->newQuery();
        $this->applyRoleVisibilityScope($query, $role);

        $query->with([
            'customer:id,name,email',
            'propertyListing.property:' . ($role === 'Admin' ? 'id,title,address_id' : 'id,title'),
            'currentAssignment.agent:id,name,email',
            'messages' => function ($messageQuery): void {
                $messageQuery
                    ->with('sender:id,name,email')
                    ->oldest('created_at');
            },
            'statusHistory' => function ($historyQuery): void {
                $historyQuery
                    ->with('changedBy:id,name,email')
                    ->latest('created_at');
            },
        ]);

        if ($role === 'Admin') {
            $query->with([
                'propertyListing.property.address:id,address_line',
                'propertyListing.property.media',
            ]);
        }

        return $query->find($id);
    }

    public function createForCustomer(
        int $propertyId,
        int $propertyListingId,
        int $customerId,
        ?string $subject,
        string $message
    ): Inquiry {
        return DB::transaction(function () use ($propertyId, $propertyListingId, $customerId, $subject, $message): Inquiry {
            $property = Property::query()
                ->whereKey($propertyId)
                ->where('approval_status', 'approved')
                ->lockForUpdate()
                ->firstOrFail();

            $listing = $property->listings()
                ->whereKey($propertyListingId)
                ->whereRaw('LOWER(listing_status) = ?', ['available'])
                ->lockForUpdate()
                ->first();

            if ($listing === null) {
                throw ValidationException::withMessages([
                    'property_listing_id' => 'The selected listing is no longer available for this property.',
                ]);
            }

            $inquiry = $this->model->newQuery()->create([
                'property_listing_id' => $listing->id,
                'customer_id' => $customerId,
                'subject' => $subject,
                'status' => 'new',
            ]);

            $inquiry->messages()->create([
                'sender_id' => $customerId,
                'message' => $message,
            ]);

            return $inquiry;
        });
    }

    public function getAvailableAgents(): Collection
    {
        return User::role('Agent')
            ->orderBy('name')
            ->get(['id', 'name', 'email']);
    }

    public function getManagementStatisticsByRole(string $role): array
    {
        $zeroStatistics = [
            'total_inquiries' => 0,
            'new_inquiries' => 0,
            'contacted_inquiries' => 0,
            'in_progress_inquiries' => 0,
            'waiting_for_customer_inquiries' => 0,
            'closed_inquiries' => 0,
            'unassigned_inquiries' => 0,
        ];

        if (! in_array($role, ['Admin', 'Agent', 'Customer'], true)) {
            return $zeroStatistics;
        }

        $query = $this->model->newQuery();
        $this->applyRoleVisibilityScope($query, $role);

        $statistics = (clone $query)
            ->selectRaw(
                'COUNT(*) AS total_inquiries,
                COUNT(CASE WHEN status = ? THEN 1 END) AS new_inquiries,
                COUNT(CASE WHEN status = ? THEN 1 END) AS contacted_inquiries,
                COUNT(CASE WHEN status = ? THEN 1 END) AS in_progress_inquiries,
                COUNT(CASE WHEN status = ? THEN 1 END) AS waiting_for_customer_inquiries,
                COUNT(CASE WHEN status = ? THEN 1 END) AS closed_inquiries',
                ['new', 'contacted', 'in_progress', 'waiting_for_customer', 'closed']
            )
            ->first();

        $unassignedQuery = (clone $query)
            ->whereDoesntHave('assignments', function (Builder $assignmentQuery): void {
                $assignmentQuery->whereNull('unassigned_at');
            });

        return [
            'total_inquiries' => (int) ($statistics->total_inquiries ?? 0),
            'new_inquiries' => (int) ($statistics->new_inquiries ?? 0),
            'contacted_inquiries' => (int) ($statistics->contacted_inquiries ?? 0),
            'in_progress_inquiries' => (int) ($statistics->in_progress_inquiries ?? 0),
            'waiting_for_customer_inquiries' => (int) ($statistics->waiting_for_customer_inquiries ?? 0),
            'closed_inquiries' => (int) ($statistics->closed_inquiries ?? 0),
            'unassigned_inquiries' => (int) $unassignedQuery->count(),
        ];
    }

    public function assignAgent(int $inquiryId, int $agentId): Inquiry
    {
        $admin = Auth::user();

        if (! $admin instanceof User || ! AdminDashboardAccess::hasActiveRole($admin, 'Admin')) {
            abort(403, 'Only Admin can assign or reassign inquiries.');
        }

        $agent = User::role('Agent')->findOrFail($agentId);

        return DB::transaction(function () use ($inquiryId, $agent, $admin): Inquiry {
            $inquiry = $this->model->newQuery()
                ->lockForUpdate()
                ->findOrFail($inquiryId);

            $activeAssignment = InquiryAssignment::query()
                ->where('inquiry_id', $inquiry->id)
                ->whereNull('unassigned_at')
                ->lockForUpdate()
                ->first();

            if ($activeAssignment && (int) $activeAssignment->agent_id === (int) $agent->id) {
                return $this->refreshInquiry($inquiry);
            }

            if ($activeAssignment) {
                $activeAssignment->update([
                    'unassigned_at' => now(),
                ]);
            }

            $this->clearAgentAgreementConfirmation($inquiry);

            InquiryAssignment::create([
                'inquiry_id' => $inquiry->id,
                'agent_id' => $agent->id,
                'assigned_by' => $admin->id,
                'assigned_at' => now(),
                'unassigned_at' => null,
            ]);

            return $this->refreshInquiry($inquiry);
        });
    }

    public function unassignAgent(int $inquiryId): Inquiry
    {
        $admin = Auth::user();

        if (! $admin instanceof User || ! AdminDashboardAccess::hasActiveRole($admin, 'Admin')) {
            abort(403, 'Only Admin can unassign inquiries.');
        }

        return DB::transaction(function () use ($inquiryId): Inquiry {
            $inquiry = $this->model->newQuery()
                ->lockForUpdate()
                ->findOrFail($inquiryId);

            $activeAssignment = InquiryAssignment::query()
                ->where('inquiry_id', $inquiry->id)
                ->whereNull('unassigned_at')
                ->lockForUpdate()
                ->first();

            if ($activeAssignment) {
                $activeAssignment->update([
                    'unassigned_at' => now(),
                ]);
            }

            $this->clearAgentAgreementConfirmation($inquiry);

            return $this->refreshInquiry($inquiry);
        });
    }

    public function updateStatus(
        int $inquiryId,
        string $status,
        ?string $reason = null
    ): Inquiry {
        if (! in_array($status, self::ALLOWED_STATUSES, true)) {
            throw ValidationException::withMessages([
                'status' => 'The selected inquiry status is invalid.',
            ]);
        }

        $actor = Auth::user();

        if (! $actor instanceof User) {
            abort(403);
        }

        return DB::transaction(function () use ($inquiryId, $status, $reason, $actor): Inquiry {
            $inquiry = $this->model->newQuery()
                ->lockForUpdate()
                ->findOrFail($inquiryId);

            $isAdmin = AdminDashboardAccess::hasActiveRole($actor, 'Admin');
            $isAgent = AdminDashboardAccess::hasActiveRole($actor, 'Agent');
            $activeAssignment = $isAgent
                ? InquiryAssignment::query()
                    ->where('inquiry_id', $inquiry->id)
                    ->where('agent_id', $actor->id)
                    ->whereNull('unassigned_at')
                    ->lockForUpdate()
                    ->first()
                : null;
            $isAssignedAgent = $activeAssignment !== null;

            if (! $isAdmin && ! $isAssignedAgent) {
                abort(403, 'You cannot update this inquiry status.');
            }

            $previousStatus = $inquiry->status;

            if ($previousStatus === $status) {
                return $this->refreshInquiry($inquiry);
            }

            $inquiry->update([
                'status' => $status,
            ]);

            InquiryStatusHistory::create([
                'inquiry_id' => $inquiry->id,
                'changed_by' => $actor->id,
                'previous_status' => $previousStatus,
                'new_status' => $status,
                'reason' => $reason !== null ? trim($reason) ?: null : null,
            ]);

            return $this->refreshInquiry($inquiry);
        });
    }

    public function confirmAgreementAsCustomer(
        int $inquiryId,
        int $customerId,
        string $agreedAmount,
        string $agreedCurrency
    ): Inquiry {
        return $this->recordAgreementConfirmation(
            $inquiryId,
            'customer',
            $customerId,
            null,
            $agreedAmount,
            $agreedCurrency
        );
    }

    public function confirmAgreementAsAgent(
        int $inquiryId,
        int $agentId,
        int $assignmentId,
        string $agreedAmount,
        string $agreedCurrency
    ): Inquiry {
        return $this->recordAgreementConfirmation(
            $inquiryId,
            'agent',
            $agentId,
            $assignmentId,
            $agreedAmount,
            $agreedCurrency
        );
    }

    public function getMessages(int $inquiryId): Collection
    {
        return InquiryMessage::query()
            ->where('inquiry_id', $inquiryId)
            ->with('sender:id,name,email')
            ->oldest('created_at')
            ->get();
    }

    public function sendMessage(int $inquiryId, string $message): InquiryMessage
    {
        $message = trim($message);

        if ($message === '') {
            throw ValidationException::withMessages([
                'message' => 'The message cannot be empty.',
            ]);
        }

        $sender = Auth::user();

        if (! $sender instanceof User) {
            abort(403);
        }

        $inquiry = $this->model->newQuery()->findOrFail($inquiryId);
        Gate::authorize('sendMessage', $inquiry);

        $createdMessage = InquiryMessage::create([
            'inquiry_id' => $inquiry->id,
            'sender_id' => $sender->id,
            'message' => $message,
        ]);

        return $createdMessage->load('sender:id,name,email');
    }

    private function recordAgreementConfirmation(
        int $inquiryId,
        string $party,
        int $actorId,
        ?int $assignmentId,
        string $agreedAmount,
        string $agreedCurrency
    ): Inquiry {
        return DB::transaction(function () use (
            $inquiryId,
            $party,
            $actorId,
            $assignmentId,
            $agreedAmount,
            $agreedCurrency
        ): Inquiry {
            $inquiry = $this->model->newQuery()
                ->lockForUpdate()
                ->findOrFail($inquiryId);

            $activeAssignment = null;

            if ($party === 'customer') {
                if ((int) $inquiry->customer_id !== $actorId) {
                    abort(403);
                }
            } else {
                $activeAssignment = InquiryAssignment::query()
                    ->whereKey($assignmentId)
                    ->where('inquiry_id', $inquiry->id)
                    ->where('agent_id', $actorId)
                    ->whereNull('unassigned_at')
                    ->lockForUpdate()
                    ->first();

                if ($activeAssignment === null) {
                    abort(403);
                }
            }

            $normalizedAmount = $this->normalizeAgreedAmount($agreedAmount);
            $partyConfirmationField = $party === 'customer'
                ? 'customer_agreed_at'
                : 'agent_agreed_at';
            $partyHasConfirmed = $inquiry->{$partyConfirmationField} !== null;
            $hasAnyConfirmation = $inquiry->customer_agreed_at !== null
                || $inquiry->agent_agreed_at !== null;
            $storedAmount = $inquiry->agreed_amount;
            $storedCurrency = $inquiry->agreed_currency;

            if ($hasAnyConfirmation && ($storedAmount === null || $storedCurrency === null)) {
                throw ValidationException::withMessages([
                    'agreed_amount' => 'The recorded agreement terms are incomplete.',
                    'agreed_currency' => 'The recorded agreement terms are incomplete.',
                ]);
            }

            $sameAmount = $storedAmount !== null
                && $this->normalizeAgreedAmount((string) $storedAmount) === $normalizedAmount;
            $sameTerms = $sameAmount && $storedCurrency === $agreedCurrency;

            if ($hasAnyConfirmation && ! $sameTerms && ! $partyHasConfirmed) {
                $errors = [];

                if (! $sameAmount) {
                    $errors['agreed_amount'] = 'The agreed amount must match the other party\'s confirmation.';
                }

                if ($storedCurrency !== $agreedCurrency) {
                    $errors['agreed_currency'] = 'The agreed currency must match the other party\'s confirmation.';
                }

                throw ValidationException::withMessages($errors);
            }

            if ($hasAnyConfirmation && ! $sameTerms) {
                $inquiry->customer_agreed_at = null;
                $inquiry->agent_agreed_at = null;
                $inquiry->agent_agreed_assignment_id = null;
            }

            $inquiry->agreed_amount = $normalizedAmount;
            $inquiry->agreed_currency = $agreedCurrency;

            if ($party === 'customer') {
                $inquiry->customer_agreed_at = now();
            } else {
                $inquiry->agent_agreed_at = now();
                $inquiry->agent_agreed_assignment_id = $activeAssignment->getKey();
            }

            $inquiry->save();

            return $this->refreshInquiry($inquiry);
        });
    }

    private function normalizeAgreedAmount(string $amount): string
    {
        if (preg_match('/\A([0-9]+)(?:\.([0-9]{1,2}))?\z/', $amount, $matches) !== 1) {
            throw ValidationException::withMessages([
                'agreed_amount' => 'The agreed amount must be greater than zero and fit DECIMAL(15,2).',
            ]);
        }

        $wholeAmount = ltrim($matches[1], '0');
        $wholeAmount = $wholeAmount === '' ? '0' : $wholeAmount;

        if (
            strlen($wholeAmount) > 13
            || (strlen($wholeAmount) === 13 && strcmp($wholeAmount, '9999999999999') > 0)
        ) {
            throw ValidationException::withMessages([
                'agreed_amount' => 'The agreed amount must be greater than zero and fit DECIMAL(15,2).',
            ]);
        }

        $fractionalAmount = str_pad($matches[2] ?? '', 2, '0');

        if ($wholeAmount === '0' && $fractionalAmount === '00') {
            throw ValidationException::withMessages([
                'agreed_amount' => 'The agreed amount must be greater than zero and fit DECIMAL(15,2).',
            ]);
        }

        return $wholeAmount.'.'.$fractionalAmount;
    }

    private function clearAgentAgreementConfirmation(Inquiry $inquiry): void
    {
        if ($inquiry->agent_agreed_at === null && $inquiry->agent_agreed_assignment_id === null) {
            return;
        }

        $inquiry->update([
            'agent_agreed_at' => null,
            'agent_agreed_assignment_id' => null,
        ]);
    }

    private function applyRoleVisibilityScope(Builder $query, string $role): void
    {
        $actorId = Auth::id();

        if ($role === 'Admin') {
            return;
        }

        if ($role === 'Agent' && $actorId !== null) {
            $query->whereHas('currentAssignment', function (Builder $assignmentQuery) use ($actorId): void {
                $assignmentQuery->where('agent_id', $actorId);
            });

            return;
        }

        if ($role === 'Customer' && $actorId !== null) {
            $query->where('customer_id', $actorId);

            return;
        }

        $query->whereRaw('1 = 0');
    }

    private function refreshInquiry(Inquiry $inquiry): Inquiry
    {
        return $inquiry->fresh([
            'customer:id,name,email',
            'propertyListing.property:id,title',
            'currentAssignment.agent:id,name,email',
        ]) ?? $inquiry;
    }
}
