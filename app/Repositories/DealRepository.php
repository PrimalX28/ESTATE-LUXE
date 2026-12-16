<?php

namespace App\Repositories;

use App\Contracts\DealInterface;
use Closure;
use App\Models\Appointment;
use App\Models\Deal;
use App\Models\Inquiry;
use App\Models\InquiryAssignment;
use App\Models\Property;
use App\Models\PropertyAssignment;
use App\Models\PropertyListing;
use App\Models\User;
use App\Support\AdminDashboardAccess;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DealRepository extends BaseRepository implements DealInterface
{
    private const ALLOWED_STATUSES = [
        'pending',
        'completed',
        'cancelled',
    ];

    private const ALLOWED_CURRENCIES = [
        'USD',
        'MMK',
        'SGD',
        'THB',
    ];

    public function __construct()
    {
        parent::__construct('Deal');
    }

    public function findById(int $id): ?Deal
    {
        return $this->model->newQuery()
            ->with($this->dealRelations())
            ->find($id);
    }

    public function findByInquiryId(int $inquiryId): ?Deal
    {
        return $this->model->newQuery()
            ->with($this->dealRelations())
            ->where('inquiry_id', $inquiryId)
            ->first();
    }

    public function getEligibleInquiriesForDealCreation(int $agentId): Collection
    {
        return Inquiry::query()
            ->whereNotNull('customer_agreed_at')
            ->whereNotNull('agent_agreed_at')
            ->whereNotNull('agent_agreed_assignment_id')
            ->where('agreed_amount', '>', 0)
            ->where('agreed_amount', '<=', '9999999999999.99')
            ->whereIn('agreed_currency', self::ALLOWED_CURRENCIES)
            ->whereDoesntHave('deal')
            ->whereHas('appointments', static function (Builder $appointmentQuery): void {
                $appointmentQuery->where('status', Appointment::STATUS_COMPLETED);
            })
            ->whereHas('propertyListing.property.assignments', function (Builder $propertyAssignmentQuery) use ($agentId): void {
                $propertyAssignmentQuery
                    ->whereNull('unassigned_at')
                    ->where('agent_id', $agentId)
                    ->whereHas('agent', function (Builder $agentQuery): void {
                        $agentQuery
                            ->where('is_active', true)
                            ->whereHas('roles', static function ($roles): void {
                                $roles
                                    ->where('name', 'Agent')
                                    ->where('guard_name', 'web');
                            });
                    });
            })
            ->whereHas('currentAssignment', function (Builder $assignmentQuery) use ($agentId): void {
                $assignmentQuery
                    ->whereColumn('inquiry_assignments.id', 'inquiries.agent_agreed_assignment_id')
                    ->where('agent_id', $agentId)
                    ->whereHas('agent', function (Builder $agentQuery): void {
                        $agentQuery
                            ->where('is_active', true)
                            ->whereHas('roles', static function ($roles): void {
                                $roles
                                    ->where('name', 'Agent')
                                    ->where('guard_name', 'web');
                            });
                    });
            })
            ->with([
                'customer:id,name',
                'propertyListing:id,property_id',
                'propertyListing.property:id,title',
                'currentAssignment:id,inquiry_id,agent_id',
                'currentAssignment.agent:id,name',
            ])
            ->orderByDesc('id')
            ->get();
    }

    public function create(array $data, ?Closure $afterCreate = null): Deal
    {
        $actor = Auth::user();
        if (! $actor instanceof User || ! (bool) $actor->is_active) {
            abort(403);
        }

        $actorRole = AdminDashboardAccess::activeRole($actor)?->name;

        if ($actorRole !== 'Agent' || ! $actor->hasRole('Agent', 'web')) {
            abort(403);
        }

        $actorId = (int) $actor->getKey();

        return DB::transaction(function () use ($data, $actorId, $actorRole, $afterCreate): Deal {
            $actorIsActiveWithRole = User::query()
                ->whereKey($actorId)
                ->where('is_active', true)
                ->whereHas('roles', static function ($roles) use ($actorRole): void {
                    $roles
                        ->where('name', $actorRole)
                        ->where('guard_name', 'web');
                })
                ->lockForUpdate()
                ->first(['users.id']) !== null;

            if (! $actorIsActiveWithRole) {
                abort(403);
            }

            $inquiryId = $this->positiveInteger($data['inquiry_id'] ?? null);

            if ($inquiryId === null) {
                throw ValidationException::withMessages([
                    'inquiry_id' => 'Select a valid inquiry.',
                ]);
            }

            $inquiryReference = Inquiry::query()
                ->join('property_listings', 'property_listings.id', '=', 'inquiries.property_listing_id')
                ->where('inquiries.id', $inquiryId)
                ->first([
                    'inquiries.property_listing_id',
                    'property_listings.property_id',
                ]);

            if ($inquiryReference === null) {
                throw ValidationException::withMessages([
                    'inquiry_id' => 'The selected inquiry is no longer available.',
                ]);
            }

            $property = Property::query()
                ->lockForUpdate()
                ->find((int) $inquiryReference->property_id);

            if ($property === null) {
                throw ValidationException::withMessages([
                    'inquiry_id' => 'The Inquiry Property is no longer available.',
                ]);
            }

            $propertyAssignment = $this->currentActivePropertyAgentAssignment($property);

            if ((int) $propertyAssignment->agent_id !== $actorId) {
                throw ValidationException::withMessages([
                    'inquiry_id' => 'You can create a Deal only for an Inquiry Property currently assigned to you.',
                ]);
            }

            $inquiry = Inquiry::query()
                ->lockForUpdate()
                ->find($inquiryId);

            if ($inquiry === null) {
                throw ValidationException::withMessages([
                    'inquiry_id' => 'The selected inquiry is no longer available.',
                ]);
            }

            $propertyListing = PropertyListing::query()
                ->lockForUpdate()
                ->find((int) $inquiry->property_listing_id);

            if (
                $propertyListing === null
                || (int) $propertyListing->property_id !== (int) $property->getKey()
            ) {
                throw ValidationException::withMessages([
                    'inquiry_id' => 'The Inquiry no longer belongs to the currently assigned Property.',
                ]);
            }

            $existingDeal = $this->model->newQuery()
                ->where('inquiry_id', $inquiryId)
                ->lockForUpdate()
                ->first();

            if ($existingDeal !== null) {
                throw ValidationException::withMessages([
                    'inquiry_id' => 'The selected inquiry already has a Deal.',
                ]);
            }

            $assignment = $this->currentActiveAgentAssignment($inquiry);

            if ((int) $assignment->agent_id !== $actorId) {
                throw ValidationException::withMessages([
                    'inquiry_id' => 'You can create a Deal only for an inquiry currently assigned to you.',
                ]);
            }

            if ((int) $assignment->agent_id !== (int) $propertyAssignment->agent_id) {
                throw ValidationException::withMessages([
                    'inquiry_id' => 'The Inquiry Agent must match the Property\'s current active Agent.',
                ]);
            }

            $completedAppointment = Appointment::query()
                ->where('inquiry_id', $inquiryId)
                ->where('status', Appointment::STATUS_COMPLETED)
                ->orderBy('id')
                ->lockForUpdate()
                ->first(['id']);

            if ($completedAppointment === null) {
                throw ValidationException::withMessages([
                    'inquiry_id' => 'The Inquiry must have at least one completed Appointment before a Deal can be created.',
                ]);
            }

            $this->validateAgreementConfirmation(
                $inquiry,
                (int) $assignment->agent_id,
                $inquiry->agreed_amount,
                $inquiry->agreed_currency,
                $assignment
            );

            $agreedAmount = $this->normalizeAmount($inquiry->agreed_amount);
            $agreedCurrency = $inquiry->agreed_currency;

            if ($agreedAmount === null || ! is_string($agreedCurrency)) {
                throw ValidationException::withMessages([
                    'inquiry_id' => 'The inquiry does not have valid confirmed transaction terms.',
                ]);
            }

            $deal = $this->model->newInstance();
            $deal->fill([
                'inquiry_id' => $inquiryId,
                'agent_id' => (int) $assignment->agent_id,
                'agreed_amount' => $agreedAmount,
                'currency' => $agreedCurrency,
                'status' => 'pending',
                'completed_at' => null,
                'notes' => $data['notes'] ?? null,
            ]);
            try {
                $deal->save();
            } catch (UniqueConstraintViolationException) {
                throw ValidationException::withMessages([
                    'inquiry_id' => 'The selected inquiry already has a Deal.',
                ]);
            }

            $deal = $deal->fresh($this->dealRelations()) ?? $deal;
            if ($afterCreate !== null) {
                $afterCreate($deal);
            }

            return $deal;
        });
    }

    private function currentActivePropertyAgentAssignment(Property $property): PropertyAssignment
    {
        $assignment = PropertyAssignment::query()
            ->where('property_id', $property->getKey())
            ->whereNull('unassigned_at')
            ->lockForUpdate()
            ->first();

        if ($assignment === null) {
            throw ValidationException::withMessages([
                'inquiry_id' => 'The Inquiry Property has no current active Agent assignment.',
            ]);
        }

        $assignedAgentIsActive = $assignment->agent()
            ->where('is_active', true)
            ->whereHas('roles', static function ($roles): void {
                $roles
                    ->where('name', 'Agent')
                    ->where('guard_name', 'web');
            })
            ->exists();

        if (! $assignedAgentIsActive) {
            throw ValidationException::withMessages([
                'inquiry_id' => 'The Inquiry Property\'s current Agent must be active and have the Agent role.',
            ]);
        }

        return $assignment;
    }

    public function update(int $id, array $data, ?Closure $afterUpdate = null): Deal
    {
        return DB::transaction(function () use ($id, $data, $afterUpdate): Deal {
            foreach (['inquiry_id', 'agent_id', 'agreed_amount', 'currency', 'completed_at'] as $protectedField) {
                if (array_key_exists($protectedField, $data)) {
                    throw ValidationException::withMessages([
                        $protectedField => 'Protected Deal fields cannot be changed directly.',
                    ]);
                }
            }

            $deal = $this->model->newQuery()
                ->lockForUpdate()
                ->findOrFail($id);

            $inquiry = Inquiry::query()
                ->lockForUpdate()
                ->findOrFail((int) $deal->inquiry_id);

            $previousStatus = (string) $deal->status;

            $this->validateAgreementConfirmation(
                $inquiry,
                (int) $deal->agent_id,
                $deal->agreed_amount,
                $deal->currency
            );

            $allowedFields = ['status', 'notes'];

            $updates = array_intersect_key($data, array_flip($allowedFields));
            if (
                array_key_exists('status', $updates)
                && ! in_array($updates['status'], self::ALLOWED_STATUSES, true)
            ) {
                throw ValidationException::withMessages([
                    'status' => 'The selected Deal status is invalid.',
                ]);
            }

            $nextStatus = $updates['status'] ?? $deal->status;
            if ($nextStatus === 'completed' && $deal->status !== 'completed') {
                throw ValidationException::withMessages([
                    'status' => 'A Deal can be completed only after both parties sign its Initial Contract.',
                ]);
            }

            if ($deal->status === 'completed' && $nextStatus !== 'completed') {
                $updates['completed_at'] = null;
            }

            $deal->fill($updates);
            $deal->save();

            $deal = $deal->fresh($this->dealRelations()) ?? $deal;
            if ($afterUpdate !== null) {
                $afterUpdate($deal, $previousStatus);
            }

            return $deal;
        });
    }

    public function getPaginatedDealsForAdmin(
        array $filters = [],
        int $perPage = 10
    ): LengthAwarePaginator {
        $query = $this->model->newQuery()
            ->with($this->dealRelations());

        return $this->applyDealFilters($query, $filters)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function getPaginatedDealsForAgent(
        int $agentId,
        array $filters = [],
        int $perPage = 10
    ): LengthAwarePaginator {
        $query = $this->model->newQuery()
            ->with($this->dealRelations())
            ->where('agent_id', $agentId);

        return $this->applyDealFilters($query, $filters)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function getAgentDashboardData(int $agentId): array
    {
        $query = $this->model->newQuery()
            ->where('agent_id', $agentId);

        $statistics = (clone $query)
            ->selectRaw('COUNT(*) AS total_deals')
            ->selectRaw(
                'COUNT(CASE WHEN status = ? THEN 1 END) AS pending_deals',
                ['pending']
            )
            ->selectRaw(
                'COUNT(CASE WHEN status = ? THEN 1 END) AS completed_deals',
                ['completed']
            )
            ->selectRaw(
                'COUNT(CASE WHEN status = ? THEN 1 END) AS cancelled_deals',
                ['cancelled']
            )
            ->first();

        $recentDeals = (clone $query)
            ->with([
                'inquiry:id,customer_id,property_listing_id',
                'inquiry.customer:id,name',
                'inquiry.propertyListing:id,property_id',
                'inquiry.propertyListing.property:id,title',
            ])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(5)
            ->get();

        return [
            'statistics' => [
                'total_deals' => (int) ($statistics?->total_deals ?? 0),
                'pending_deals' => (int) ($statistics?->pending_deals ?? 0),
                'completed_deals' => (int) ($statistics?->completed_deals ?? 0),
                'cancelled_deals' => (int) ($statistics?->cancelled_deals ?? 0),
            ],
            'recent_deals' => $recentDeals,
        ];
    }

    public function getPaginatedDealsForCustomer(
        int $customerId,
        array $filters = [],
        int $perPage = 10
    ): LengthAwarePaginator {
        $query = $this->model->newQuery()
            ->with($this->dealRelations())
            ->whereHas('inquiry', function (Builder $inquiryQuery) use ($customerId): void {
                $inquiryQuery->where('customer_id', $customerId);
            });

        return $this->applyDealFilters($query, $filters)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    private function applyDealFilters(Builder $query, array $filters): Builder
    {
        if (! empty($filters['search'])) {
            $search = trim((string) $filters['search']);
            $searchTerm = '%'.$search.'%';

            $query->where(function (Builder $dealQuery) use ($search, $searchTerm): void {
                $dealQuery
                    ->whereHas('agent', function (Builder $agentQuery) use ($searchTerm): void {
                        $agentQuery
                            ->where('name', 'like', $searchTerm)
                            ->orWhere('email', 'like', $searchTerm);
                    })
                    ->orWhereHas('inquiry.customer', function (Builder $customerQuery) use ($searchTerm): void {
                        $customerQuery
                            ->where('name', 'like', $searchTerm)
                            ->orWhere('email', 'like', $searchTerm);
                    })
                    ->orWhereHas('inquiry', function (Builder $inquiryQuery) use ($searchTerm): void {
                        $inquiryQuery
                            ->where('subject', 'like', $searchTerm)
                            ->orWhereHas('propertyListing.property', function (Builder $propertyQuery) use ($searchTerm): void {
                                $propertyQuery->where('title', 'like', $searchTerm);
                            });
                    });

                if (ctype_digit($search)) {
                    $dealQuery->orWhere('id', (int) $search);
                }
            });
        }

        if (! empty($filters['status']) && in_array($filters['status'], self::ALLOWED_STATUSES, true)) {
            $query->where('status', $filters['status']);
        }

        if (! empty($filters['currency']) && in_array($filters['currency'], self::ALLOWED_CURRENCIES, true)) {
            $query->where('currency', $filters['currency']);
        }

        if (! empty($filters['agent_id']) && $filters['agent_id'] !== 'ALL') {
            $query->where('agent_id', (int) $filters['agent_id']);
        }

        if (! empty($filters['inquiry_id'])) {
            $query->where('inquiry_id', (int) $filters['inquiry_id']);
        }

        if (! empty($filters['date_from'])) {
            $query->whereDate('created_at', '>=', $filters['date_from']);
        }

        if (! empty($filters['date_to'])) {
            $query->whereDate('created_at', '<=', $filters['date_to']);
        }

        return $query;
    }

    private function validateAgreementConfirmation(
        Inquiry $inquiry,
        int $agentId,
        mixed $agreedAmount,
        mixed $currency,
        ?InquiryAssignment $assignment = null
    ): void {
        $errors = [];

        if ($inquiry->customer_agreed_at === null) {
            $errors['inquiry_id'] = 'The Customer has not confirmed the agreed transaction terms.';
        }

        if ($inquiry->agent_agreed_at === null) {
            $errors['agent_id'] = 'The currently assigned Agent has not confirmed the agreed transaction terms.';
        }

        $assignment = $assignment ?? $this->currentActiveAgentAssignment($inquiry);

        if ((int) $assignment->agent_id !== $agentId) {
            $errors['agent_id'] = 'The Deal Agent must be the Inquiry\'s currently assigned Agent.';
        }

        if (
            $inquiry->agent_agreed_assignment_id === null
            || (int) $inquiry->agent_agreed_assignment_id !== (int) $assignment->getKey()
        ) {
            $errors['agent_id'] = 'The Agent confirmation does not belong to the current active assignment.';
        }

        $submittedAmount = $this->normalizeAmount($agreedAmount);
        $confirmedAmount = $this->normalizeAmount($inquiry->agreed_amount);

        if ($inquiry->agreed_amount === null || $submittedAmount === null) {
            $errors['agreed_amount'] = 'The Inquiry has no valid confirmed agreed amount.';
        } elseif ($submittedAmount === '0.00') {
            $errors['agreed_amount'] = 'The agreed amount must be greater than zero.';
        } elseif ($this->exceedsDecimalMaximum($submittedAmount)) {
            $errors['agreed_amount'] = 'The agreed amount must not exceed 9999999999999.99.';
        } elseif ($submittedAmount !== $confirmedAmount) {
            $errors['agreed_amount'] = 'The Deal amount must match the confirmed Inquiry amount.';
        }

        if (! is_string($currency) || ! in_array($currency, self::ALLOWED_CURRENCIES, true)) {
            $errors['currency'] = 'The Deal currency must be one of the supported currencies.';
        } elseif (
            $inquiry->agreed_currency === null
            || $currency !== $inquiry->agreed_currency
        ) {
            $errors['currency'] = 'The Deal currency must match the confirmed Inquiry currency.';
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }

    private function currentActiveAgentAssignment(Inquiry $inquiry): InquiryAssignment
    {
        $assignment = InquiryAssignment::query()
            ->where('inquiry_id', $inquiry->getKey())
            ->whereNull('unassigned_at')
            ->lockForUpdate()
            ->first();

        if ($assignment === null) {
            throw ValidationException::withMessages([
                'agent_id' => 'The inquiry has no valid current active Agent assignment.',
            ]);
        }

        $assignedAgentIsActive = $assignment->agent()
            ->where('is_active', true)
            ->whereHas('roles', static function ($roles): void {
                $roles
                    ->where('name', 'Agent')
                    ->where('guard_name', 'web');
            })
            ->exists();

        if (! $assignedAgentIsActive) {
            throw ValidationException::withMessages([
                'agent_id' => 'The currently assigned Agent must be active and have the Agent role.',
            ]);
        }

        return $assignment;
    }

    private function normalizeAmount(mixed $amount): ?string
    {
        if (! is_string($amount) && ! is_int($amount) && ! is_float($amount)) {
            return null;
        }

        if (preg_match('/\A([0-9]+)(?:\.([0-9]{1,2}))?\z/', (string) $amount, $matches) !== 1) {
            return null;
        }

        $wholeAmount = ltrim($matches[1], '0');
        $wholeAmount = $wholeAmount === '' ? '0' : $wholeAmount;

        return $wholeAmount.'.'.str_pad($matches[2] ?? '', 2, '0');
    }

    private function exceedsDecimalMaximum(string $amount): bool
    {
        [$wholeAmount, $fractionalAmount] = explode('.', $amount, 2);

        if (strlen($wholeAmount) > 13) {
            return true;
        }

        if (strlen($wholeAmount) < 13) {
            return false;
        }

        if (strcmp($wholeAmount, '9999999999999') > 0) {
            return true;
        }

        if (strcmp($wholeAmount, '9999999999999') < 0) {
            return false;
        }

        return strcmp($fractionalAmount, '99') > 0;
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

    private function dealRelations(): array
    {
        return [
            'agent:id,name,email,is_active',
            'inquiry.customer:id,name,email,is_active',
            'inquiry.propertyListing.property:id,title',
            'inquiry.currentAssignment:id,inquiry_id,agent_id,unassigned_at',
        ];
    }
}
