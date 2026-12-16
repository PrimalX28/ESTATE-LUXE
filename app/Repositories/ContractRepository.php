<?php

namespace App\Repositories;

use App\Contracts\ContractInterface;
use App\Models\Contract;
use App\Models\ContractSignature;
use App\Models\Deal;
use App\Models\Inquiry;
use App\Models\Property;
use App\Models\PropertyAssignment;
use App\Models\PropertyListing;
use App\Models\User;
use App\Services\AppNotificationService;
use App\Support\AdminContractAccess;
use App\Support\AdminDashboardAccess;
use App\Support\CustomerRole;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ContractRepository extends BaseRepository implements ContractInterface
{
    public function __construct(private readonly AppNotificationService $appNotificationService)
    {
        parent::__construct('Contract');
    }

    public function getPaginatedContractsForAdmin(int $perPage = 10): LengthAwarePaginator
    {
        return $this->model->newQuery()
            ->with($this->contractRelations())
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($perPage);
    }

    public function getContractDetailsForAdmin(int $contractId): Contract
    {
        return $this->model->newQuery()
            ->with($this->contractDetailRelations())
            ->findOrFail($contractId);
    }

    public function getContractsForCustomerSigning(int $customerId, int $perPage = 10): LengthAwarePaginator
    {
        return $this->model->newQuery()
            ->whereHas('deal.inquiry', fn ($query) => $query->where('customer_id', $customerId))
            ->with($this->contractSigningRelations())
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($perPage);
    }

    public function getContractsForAgentSigning(int $agentId, int $perPage = 10): LengthAwarePaginator
    {
        return $this->model->newQuery()
            ->whereHas('deal.inquiry.propertyListing.property.assignments', fn ($query) => $query
                ->where('agent_id', $agentId)
                ->whereNull('unassigned_at'))
            ->with($this->contractSigningRelations())
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($perPage);
    }

    public function getContractForCustomerSigning(int $contractId, int $customerId): Contract
    {
        return $this->model->newQuery()
            ->whereHas('deal.inquiry', fn ($query) => $query->where('customer_id', $customerId))
            ->with($this->contractSigningRelations())
            ->findOrFail($contractId);
    }

    public function getContractForAgentSigning(int $contractId, int $agentId): Contract
    {
        return $this->model->newQuery()
            ->whereHas('deal.inquiry.propertyListing.property.assignments', fn ($query) => $query
                ->where('agent_id', $agentId)
                ->whereNull('unassigned_at'))
            ->with($this->contractSigningRelations())
            ->findOrFail($contractId);
    }

    public function recordCustomerSignature(int $contractId, int $signerId): Contract
    {
        return $this->recordSignature($contractId, $signerId, CustomerRole::NAME);
    }

    public function recordAgentSignature(int $contractId, int $signerId): Contract
    {
        return $this->recordSignature($contractId, $signerId, 'Agent');
    }

    public function attachDocumentIfMissing(int $contractId, string $documentPath): bool
    {
        return $this->model->newQuery()
            ->whereKey($contractId)
            ->whereDoesntHave('signatures')
            ->where(function ($query): void {
                $query->whereNull('document_path')
                    ->orWhere('document_path', '');
            })
            ->update([
                'document_path' => $documentPath,
                'updated_at' => now(),
            ]) === 1;
    }

    private function recordSignature(int $contractId, int $signerId, string $signerRole): Contract
    {
        return DB::transaction(function () use ($contractId, $signerId, $signerRole): Contract {
            $contract = $this->model->newQuery()
                ->lockForUpdate()
                ->findOrFail($contractId);
            $deal = Deal::query()
                ->lockForUpdate()
                ->findOrFail($contract->deal_id);

            $inquiryReference = Inquiry::query()
                ->whereKey($deal->inquiry_id)
                ->firstOrFail(['id', 'property_listing_id']);
            $listingReference = PropertyListing::query()
                ->findOrFail((int) $inquiryReference->property_listing_id);
            $property = Property::query()
                ->lockForUpdate()
                ->findOrFail((int) $listingReference->property_id);
            $propertyAssignment = PropertyAssignment::query()
                ->where('property_id', $property->getKey())
                ->whereNull('unassigned_at')
                ->lockForUpdate()
                ->first();
            $listing = PropertyListing::query()
                ->lockForUpdate()
                ->findOrFail((int) $listingReference->getKey());

            $inquiry = Inquiry::query()
                ->lockForUpdate()
                ->findOrFail($deal->inquiry_id);

            if (
                (int) $inquiry->property_listing_id !== (int) $listing->getKey()
                || (int) $listing->property_id !== (int) $property->getKey()
            ) {
                throw ValidationException::withMessages([
                    'acknowledgment' => 'The Inquiry Property assignment changed. Please refresh and try again.',
                ]);
            }

            $actor = $this->authenticatedSigner($signerId, $signerRole);

            if ($signerRole === CustomerRole::NAME
                && (int) $inquiry->customer_id !== (int) $actor->getKey()) {
                abort(403);
            }

            if ($signerRole === 'Agent'
                && (! $propertyAssignment
                    || (int) $propertyAssignment->agent_id !== (int) $actor->getKey())) {
                abort(403);
            }

            if ($contract->status !== 'draft' || $contract->signed_at !== null) {
                throw ValidationException::withMessages([
                    'acknowledgment' => 'This Contract is not eligible for signing.',
                ]);
            }

            if (! filled($contract->document_path)
                || ! Storage::disk('private')->exists($contract->document_path)) {
                throw ValidationException::withMessages([
                    'document' => 'A Contract PDF must be uploaded before signing.',
                ]);
            }

            $duplicate = ContractSignature::query()
                ->where('contract_id', $contract->getKey())
                ->where('signer_id', $actor->getKey())
                ->where('signer_role', $signerRole)
                ->exists();

            if ($duplicate) {
                throw ValidationException::withMessages([
                    'acknowledgment' => 'You have already signed this Contract.',
                ]);
            }

            $signedAt = now();

            ContractSignature::query()->create([
                'contract_id' => $contract->getKey(),
                'signer_id' => $actor->getKey(),
                'signer_role' => $signerRole,
                'signed_at' => $signedAt,
            ]);

            $customerSigned = ContractSignature::query()
                ->where('contract_id', $contract->getKey())
                ->where('signer_role', CustomerRole::NAME)
                ->where('signer_id', $inquiry->customer_id)
                ->exists();
            $propertyAgentIsActive = $propertyAssignment !== null
                && User::query()
                    ->whereKey($propertyAssignment->agent_id)
                    ->where('is_active', true)
                    ->whereHas('roles', static fn ($query) => $query
                        ->where('roles.guard_name', 'web')
                        ->where('roles.name', 'Agent'))
                    ->exists();
            $agentSigned = $propertyAgentIsActive
                && ContractSignature::query()
                    ->where('contract_id', $contract->getKey())
                    ->where('signer_role', 'Agent')
                    ->where('signer_id', $propertyAssignment->agent_id)
                    ->exists();

            if ($customerSigned && $agentSigned) {
                $contract->forceFill([
                    'status' => 'signed',
                    'signed_at' => $signedAt,
                ])->save();

                $isInitialContract = (int) $contract->version_number === 1
                    && $contract->amends_contract_id === null;

                if ($isInitialContract) {
                    $previousDealStatus = (string) $deal->status;
                    $dealTransitioned = $previousDealStatus !== 'completed';

                    if ($dealTransitioned || ! filled($deal->completed_at)) {
                        $deal->forceFill([
                            'status' => 'completed',
                            'completed_at' => filled($deal->completed_at)
                                ? $deal->completed_at
                                : $signedAt,
                        ])->save();
                    }

                    if ($dealTransitioned) {
                        $this->notifyDealCompletion(
                            $deal,
                            $inquiry,
                            $propertyAssignment?->agent,
                            $actor,
                            $previousDealStatus
                        );
                    }
                }

                $this->notifyContractParties(
                    $contract,
                    $inquiry,
                    $propertyAssignment?->agent,
                    $actor,
                    'contract.signed',
                    'Contract signed',
                    'Both parties have signed the Contract.',
                    [
                        'contract_id' => (int) $contract->getKey(),
                        'deal_id' => (int) $contract->deal_id,
                        'inquiry_id' => (int) $inquiry->getKey(),
                        'contract_number' => (string) $contract->contract_number,
                        'version_number' => (int) $contract->version_number,
                        'status' => 'signed',
                        'signed_at' => $signedAt->toIso8601String(),
                    ]
                );
            } elseif ($signerRole === CustomerRole::NAME) {
                $this->notifyActiveRecipient(
                    $propertyAssignment?->agent,
                    'Agent',
                    $actor,
                    'contract.customer_signed',
                    'Customer signed the Contract',
                    'The Customer has signed the Contract.',
                    [
                        'contract_id' => (int) $contract->getKey(),
                        'deal_id' => (int) $contract->deal_id,
                        'inquiry_id' => (int) $inquiry->getKey(),
                        'contract_number' => (string) $contract->contract_number,
                        'version_number' => (int) $contract->version_number,
                        'status' => 'draft',
                        'signed_role' => CustomerRole::NAME,
                        'signed_at' => $signedAt->toIso8601String(),
                    ]
                );
            } elseif ($signerRole === 'Agent') {
                $this->notifyActiveRecipient(
                    $inquiry->customer,
                    CustomerRole::NAME,
                    $actor,
                    'contract.agent_signed',
                    'Agent signed the Contract',
                    'The Agent has signed the Contract.',
                    [
                        'contract_id' => (int) $contract->getKey(),
                        'deal_id' => (int) $contract->deal_id,
                        'inquiry_id' => (int) $inquiry->getKey(),
                        'contract_number' => (string) $contract->contract_number,
                        'version_number' => (int) $contract->version_number,
                        'status' => 'draft',
                        'signed_role' => 'Agent',
                        'signed_at' => $signedAt->toIso8601String(),
                    ]
                );
            }

            return $contract->fresh($this->contractSigningRelations()) ?? $contract;
        }, 3);
    }

    private function notifyDealCompletion(
        Deal $deal,
        Inquiry $inquiry,
        ?User $currentAgent,
        User $actor,
        string $previousStatus
    ): void {
        $data = [
            'deal_id' => (int) $deal->getKey(),
            'inquiry_id' => (int) $inquiry->getKey(),
            'previous_status' => $previousStatus,
            'status' => 'completed',
        ];

        $this->notifyActiveRecipient(
            $inquiry->customer()->first(),
            CustomerRole::NAME,
            $actor,
            'deal.completed',
            'Deal completed',
            'A Deal has been completed.',
            $data
        );
        $this->notifyActiveRecipient(
            $currentAgent,
            'Agent',
            $actor,
            'deal.completed',
            'Deal completed',
            'A Deal has been completed.',
            $data
        );
    }

    private function authenticatedSigner(int $signerId, string $signerRole): User
    {
        $authenticatedUser = Auth::user();

        abort_unless(
            $authenticatedUser instanceof User
                && (int) $authenticatedUser->getKey() === $signerId,
            403
        );

        $actor = User::query()
            ->whereKey($signerId)
            ->where('is_active', true)
            ->whereHas('roles', fn ($query) => $query
                ->where('roles.guard_name', 'web')
                ->where('roles.name', $signerRole))
            ->lockForUpdate()
            ->first();

        abort_unless(
            $actor instanceof User
                && AdminDashboardAccess::hasActiveRole($actor, $signerRole),
            403
        );

        return $actor;
    }

    public function getEligibleDealsForInitialContractCreation(): Collection
    {
        return Deal::query()
            ->whereIn('status', ['pending', 'completed'])
            ->whereDoesntHave('contracts', fn ($query) => $query->where('version_number', 1))
            ->with($this->dealRelations())
            ->orderByDesc('id')
            ->get();
    }

    public function createAmendmentForContract(int $contractId): Contract
    {
        AdminContractAccess::authorize(Auth::user());

        for ($attempt = 0; $attempt < 3; $attempt++) {
            try {
                return DB::transaction(function () use ($contractId): Contract {
                    $source = $this->model->newQuery()
                        ->lockForUpdate()
                        ->findOrFail($contractId);
                    $deal = Deal::query()
                        ->lockForUpdate()
                        ->findOrFail($source->deal_id);
                    $nextVersion = ((int) $deal->contracts()->max('version_number')) + 1;

                    $amendment = $this->model->newInstance([
                        'deal_id' => $deal->getKey(),
                        'contract_number' => 'CTR-'.now()->format('Y').'-PENDING-'.Str::uuid(),
                        'contract_type' => $source->contract_type,
                        'document_path' => null,
                        'status' => 'draft',
                        'version_number' => $nextVersion,
                        'amends_contract_id' => $source->getKey(),
                        'cancellation_reason' => null,
                        'start_date' => null,
                        'end_date' => null,
                        'signed_at' => null,
                        'notes' => null,
                    ]);
                    $amendment->save();
                    $amendment->contract_number = sprintf(
                        'CTR-%s-%06d',
                        now()->format('Y'),
                        $amendment->getKey()
                    );
                    $amendment->save();

                    $inquiry = Inquiry::query()
                        ->lockForUpdate()
                        ->findOrFail((int) $deal->inquiry_id);

                    $this->notifyContractParties(
                        $amendment,
                        $inquiry,
                        $this->currentPropertyAgentForInquiry($inquiry),
                        Auth::user(),
                        'contract.amendment_created',
                        'Contract amendment created',
                        'A new Contract amendment is ready for review.',
                        [
                            'contract_id' => (int) $amendment->getKey(),
                            'source_contract_id' => (int) $source->getKey(),
                            'deal_id' => (int) $deal->getKey(),
                            'inquiry_id' => (int) $inquiry->getKey(),
                            'contract_number' => (string) $amendment->contract_number,
                            'version_number' => (int) $amendment->version_number,
                            'status' => 'draft',
                        ]
                    );

                    return $amendment->fresh($this->contractDetailRelations()) ?? $amendment;
                }, 3);
            } catch (UniqueConstraintViolationException) {
                if ($attempt === 2) {
                    throw ValidationException::withMessages([
                        'amendment' => 'A unique Contract version could not be generated. Please try again.',
                    ]);
                }
            }
        }

        throw ValidationException::withMessages([
            'amendment' => 'A unique Contract version could not be generated. Please try again.',
        ]);
    }

    public function createInitialForDeal(int $dealId): Contract
    {
        AdminContractAccess::authorize(Auth::user());

        for ($attempt = 0; $attempt < 3; $attempt++) {
            try {
                return DB::transaction(function () use ($dealId): Contract {
                    $deal = Deal::query()
                        ->with($this->dealRelations())
                        ->lockForUpdate()
                        ->find($dealId);

                    if ($deal === null) {
                        throw ValidationException::withMessages([
                            'deal_id' => 'The selected Deal is no longer available.',
                        ]);
                    }

                    if (! in_array($deal->status, ['pending', 'completed'], true)) {
                        throw ValidationException::withMessages([
                            'deal_id' => 'Only pending or completed Deals can have an initial Contract.',
                        ]);
                    }

                    if ($deal->contracts()->where('version_number', 1)->exists()) {
                        throw ValidationException::withMessages([
                            'deal_id' => 'The selected Deal already has an initial Contract.',
                        ]);
                    }

                    $contractType = $deal->inquiry?->propertyListing?->purpose;

                    if (! in_array($contractType, ['sale', 'rent'], true)) {
                        throw ValidationException::withMessages([
                            'deal_id' => 'The selected Deal does not have a valid sale or rent listing.',
                        ]);
                    }

                    $contract = $this->model->newInstance([
                        'deal_id' => $deal->getKey(),
                        'contract_number' => 'CTR-'.now()->format('Y').'-PENDING-'.Str::uuid(),
                        'contract_type' => $contractType,
                        'document_path' => null,
                        'status' => 'draft',
                        'version_number' => 1,
                        'amends_contract_id' => null,
                        'cancellation_reason' => null,
                        'start_date' => null,
                        'end_date' => null,
                        'signed_at' => null,
                        'notes' => null,
                    ]);
                    $contract->save();
                    $contract->contract_number = sprintf(
                        'CTR-%s-%06d',
                        now()->format('Y'),
                        $contract->getKey()
                    );
                    $contract->save();

                    $inquiry = Inquiry::query()
                        ->with('customer')
                        ->lockForUpdate()
                        ->findOrFail((int) $deal->inquiry_id);

                    $this->notifyContractParties(
                        $contract,
                        $inquiry,
                        $this->currentPropertyAgentForInquiry($inquiry),
                        Auth::user(),
                        'contract.created',
                        'Contract created',
                        'A Contract has been created for this Deal.',
                        [
                            'contract_id' => (int) $contract->getKey(),
                            'deal_id' => (int) $deal->getKey(),
                            'inquiry_id' => (int) $inquiry->getKey(),
                            'contract_number' => (string) $contract->contract_number,
                            'version_number' => (int) $contract->version_number,
                            'status' => 'draft',
                        ]
                    );

                    return $contract->fresh($this->contractRelations()) ?? $contract;
                }, 3);
            } catch (UniqueConstraintViolationException) {
                if ($this->model->newQuery()
                    ->where('deal_id', $dealId)
                    ->where('version_number', 1)
                    ->exists()) {
                    throw ValidationException::withMessages([
                        'deal_id' => 'The selected Deal already has an initial Contract.',
                    ]);
                }

                if ($attempt === 2) {
                    throw ValidationException::withMessages([
                        'deal_id' => 'A unique Contract number could not be generated. Please try again.',
                    ]);
                }
            }
        }

        throw ValidationException::withMessages([
            'deal_id' => 'A unique Contract number could not be generated. Please try again.',
        ]);
    }

    private function notifyContractParties(
        Contract $contract,
        Inquiry $inquiry,
        ?User $currentAgent,
        ?User $actor,
        string $type,
        string $title,
        string $message,
        array $data
    ): void {
        $customer = $this->activeRecipient(
            $inquiry->customer()->first(),
            CustomerRole::NAME
        );
        $agent = $this->activeRecipient(
            $currentAgent,
            'Agent'
        );

        collect([$customer, $agent])
            ->filter(fn ($recipient): bool => $recipient instanceof User)
            ->reject(fn (User $recipient): bool => $actor instanceof User
                && (int) $recipient->getKey() === (int) $actor->getKey())
            ->unique(fn (User $recipient): int => (int) $recipient->getKey())
            ->each(function (User $recipient) use ($type, $title, $message, $data): void {
                $this->appNotificationService->createForRecipient($recipient, [
                    'type' => $type,
                    'title' => $title,
                    'message' => $message,
                    'data' => $data,
                ]);
            });
    }

    private function currentPropertyAgentForInquiry(Inquiry $inquiry): ?User
    {
        $propertyId = PropertyListing::query()
            ->whereKey($inquiry->property_listing_id)
            ->value('property_id');

        if ($propertyId === null) {
            return null;
        }

        $assignment = PropertyAssignment::query()
            ->where('property_id', $propertyId)
            ->whereNull('unassigned_at')
            ->first();

        return $assignment?->agent;
    }

    private function notifyActiveRecipient(
        ?User $recipient,
        string $role,
        ?User $actor,
        string $type,
        string $title,
        string $message,
        array $data
    ): void {
        $recipient = $this->activeRecipient($recipient, $role);

        if (
            $recipient instanceof User
            && (! $actor instanceof User
                || (int) $recipient->getKey() !== (int) $actor->getKey())
        ) {
            $this->appNotificationService->createForRecipient($recipient, [
                'type' => $type,
                'title' => $title,
                'message' => $message,
                'data' => $data,
            ]);
        }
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

    private function contractRelations(): array
    {
        return [
            'deal.inquiry.customer:id,name',
            'deal.inquiry.propertyListing.property:id,title',
        ];
    }

    private function contractDetailRelations(): array
    {
        return [
            'deal:id,inquiry_id,agent_id,agreed_amount,currency,status',
            'amendsContract:id,deal_id,contract_number,version_number,status',
            'amendments:id,amends_contract_id,deal_id,contract_number,version_number,status',
            'deal.agent:id,name,email,phone',
            'deal.inquiry:id,customer_id,property_listing_id',
            'deal.inquiry.customer:id,name,email,phone',
            'deal.inquiry.propertyListing:id,property_id,purpose,price,currency',
            'deal.inquiry.propertyListing.property:id,title,address_id',
            'deal.inquiry.propertyListing.property.address:id,ward_id,address_line,unit,house_number,building_name,street_name,block,postal_code',
            'deal.inquiry.propertyListing.property.address.ward:id,township_id,name',
            'deal.inquiry.propertyListing.property.address.ward.township:id,district_id,name',
            'deal.inquiry.propertyListing.property.address.ward.township.district:id,state_region_id,name',
            'deal.inquiry.propertyListing.property.address.ward.township.district.stateRegion:id,country_id,name',
            'deal.inquiry.propertyListing.property.address.ward.township.district.stateRegion.country:id,name',
            'signatures.signer:id,name,email',
        ];
    }

    private function contractSigningRelations(): array
    {
        return [
            'deal:id,inquiry_id,agent_id,agreed_amount,currency,status',
            'deal.inquiry:id,customer_id,property_listing_id',
            'deal.inquiry.customer:id,name,email',
            'deal.inquiry.propertyListing:id,property_id,purpose,price,currency',
            'deal.inquiry.propertyListing.property:id,title',
            'deal.inquiry.propertyListing.property.assignments' => fn ($query) => $query
                ->whereNull('unassigned_at')
                ->with('agent:id,name,email,phone'),
            'signatures.signer:id,name,email',
        ];
    }

    private function dealRelations(): array
    {
        return [
            'inquiry.customer:id,name',
            'inquiry.propertyListing.property:id,title',
        ];
    }
}
