<?php

namespace App\Services;

use App\Contracts\ContractInterface;
use App\Models\Contract;
use App\Models\Deal;
use App\Models\Inquiry;
use App\Models\User;
use App\Services\AppNotificationService;
use App\Support\AdminContractAccess;
use App\Support\AdminDashboardAccess;
use App\Support\CustomerRole;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class ContractService
{
    public function __construct(
        private ContractInterface $contractRepository,
        private readonly AppNotificationService $appNotificationService
    ) {}

    public function getPaginatedContractsForAdmin(int $perPage = 10): LengthAwarePaginator
    {
        AdminContractAccess::authorize(Auth::user());

        return $this->contractRepository->getPaginatedContractsForAdmin($perPage);
    }

    public function getContractDetailsForAdmin(int $contractId): Contract
    {
        AdminContractAccess::authorize(Auth::user());

        return $this->contractRepository->getContractDetailsForAdmin($contractId);
    }

    public function getContractsForCurrentSigner(int $perPage = 10): LengthAwarePaginator
    {
        [$user, $role] = $this->currentSigner();

        return $role === CustomerRole::NAME
            ? $this->contractRepository->getContractsForCustomerSigning((int) $user->getKey(), $perPage)
            : $this->contractRepository->getContractsForAgentSigning((int) $user->getKey(), $perPage);
    }

    public function getContractForCurrentSigner(int $contractId): Contract
    {
        [$user, $role] = $this->currentSigner();

        return $role === CustomerRole::NAME
            ? $this->contractRepository->getContractForCustomerSigning($contractId, (int) $user->getKey())
            : $this->contractRepository->getContractForAgentSigning($contractId, (int) $user->getKey());
    }

    public function getContractDocumentForCurrentSigner(int $contractId): Contract
    {
        $contract = $this->getContractForCurrentSigner($contractId);

        if (! filled($contract->document_path)
            || ! Storage::disk('private')->exists($contract->document_path)) {
            abort(404);
        }

        return $contract;
    }

    public function signContractForCurrentUser(int $contractId): Contract
    {
        [$user, $role] = $this->currentSigner();

        return $role === CustomerRole::NAME
            ? $this->contractRepository->recordCustomerSignature($contractId, (int) $user->getKey())
            : $this->contractRepository->recordAgentSignature($contractId, (int) $user->getKey());
    }

    public function uploadDocumentForAdmin(int $contractId, UploadedFile $document): Contract
    {
        AdminContractAccess::authorize(Auth::user());

        $contract = $this->contractRepository->getContractDetailsForAdmin($contractId);

        if (filled($contract->document_path)
            || $contract->signatures()->exists()
            || $contract->status === 'signed'
            || $contract->signed_at !== null) {
            throw ValidationException::withMessages([
                'document' => 'A document has already been uploaded for this Contract.',
            ]);
        }

        $path = Storage::disk('private')->putFileAs(
            'contracts/'.$contractId,
            $document,
            Str::uuid().'.pdf',
            ['visibility' => 'private']
        );

        if ($path === false) {
            throw new RuntimeException('The Contract document could not be stored.');
        }

        try {
            return DB::transaction(function () use ($contractId, $path): Contract {
                $attached = $this->contractRepository->attachDocumentIfMissing($contractId, $path);

                if (! $attached) {
                    throw ValidationException::withMessages([
                        'document' => 'A document has already been uploaded for this Contract.',
                    ]);
                }

                $contract = $this->contractRepository->getContractDetailsForAdmin($contractId);
                $deal = Deal::query()
                    ->with('inquiry.customer')
                    ->findOrFail((int) $contract->deal_id);
                $inquiry = Inquiry::query()
                    ->with('customer')
                    ->findOrFail((int) $deal->inquiry_id);
                $currentAssignment = \App\Models\InquiryAssignment::query()
                    ->where('inquiry_id', $inquiry->getKey())
                    ->whereNull('unassigned_at')
                    ->with('agent')
                    ->first();

                $customer = $inquiry?->customer;
                $agent = $currentAssignment?->agent;
                $actor = Auth::user();

                $recipients = collect([
                    $customer instanceof User
                        && (bool) $customer->is_active
                        && $customer->hasRole(CustomerRole::NAME, 'web')
                        ? $customer
                        : null,
                    $agent instanceof User
                        && (bool) $agent->is_active
                        && $agent->hasRole('Agent', 'web')
                        ? $agent
                        : null,
                ])
                    ->filter(fn ($recipient): bool => $recipient instanceof User)
                    ->reject(fn (User $recipient): bool => $actor instanceof User
                        && (int) $recipient->getKey() === (int) $actor->getKey())
                    ->unique(fn (User $recipient): int => (int) $recipient->getKey());

                $recipients->each(function (User $recipient) use ($contract): void {
                    $this->appNotificationService->createForRecipient($recipient, [
                        'type' => 'contract.document_uploaded',
                        'title' => 'Contract PDF uploaded',
                        'message' => 'A PDF has been uploaded for the Contract.',
                        'data' => [
                            'contract_id' => (int) $contract->getKey(),
                            'deal_id' => (int) $contract->deal_id,
                            'contract_number' => (string) $contract->contract_number,
                            'version_number' => (int) $contract->version_number,
                            'document_path' => (string) $contract->document_path,
                            'status' => (string) $contract->status,
                        ],
                    ]);
                });

                return $contract;
            }, 3);
        } catch (\Throwable $exception) {
            if (! Storage::disk('private')->delete($path)) {
                throw new RuntimeException(
                    'The unlinked Contract document could not be removed.',
                    0,
                    $exception
                );
            }

            throw $exception;
        }
    }

    public function getContractDocumentForAdmin(int $contractId): Contract
    {
        AdminContractAccess::authorize(Auth::user());

        $contract = $this->contractRepository->getContractDetailsForAdmin($contractId);

        if (! filled($contract->document_path)
            || ! Storage::disk('private')->exists($contract->document_path)) {
            abort(404);
        }

        return $contract;
    }

    public function getEligibleDealsForInitialContractCreation(): Collection
    {
        AdminContractAccess::authorize(Auth::user());

        return $this->contractRepository->getEligibleDealsForInitialContractCreation();
    }

    public function createInitialForDeal(int $dealId): Contract
    {
        AdminContractAccess::authorize(Auth::user());

        return $this->contractRepository->createInitialForDeal($dealId);
    }

    public function createAmendmentForAdmin(int $contractId): Contract
    {
        AdminContractAccess::authorize(Auth::user());

        return $this->contractRepository->createAmendmentForContract($contractId);
    }

    /**
     * @return array{0: User, 1: string}
     */
    private function currentSigner(): array
    {
        $user = Auth::user();

        abort_unless($user instanceof User && $user->is_active, 403);

        if (AdminDashboardAccess::hasActiveRole($user, CustomerRole::NAME)) {
            return [$user, CustomerRole::NAME];
        }

        if (AdminDashboardAccess::hasActiveRole($user, 'Agent')) {
            return [$user, 'Agent'];
        }

        abort(403);
    }
}
