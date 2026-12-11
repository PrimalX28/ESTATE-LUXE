<?php

namespace App\Services;

use App\Contracts\ContractInterface;
use App\Models\Contract;
use App\Models\User;
use App\Support\AdminContractAccess;
use App\Support\AdminDashboardAccess;
use App\Support\CustomerRole;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class ContractService
{
    public function __construct(private ContractInterface $contractRepository) {}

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

    public function getContractsForCurrentSigner(): LengthAwarePaginator
    {
        [$user, $role] = $this->currentSigner();

        return $role === CustomerRole::NAME
            ? $this->contractRepository->getContractsForCustomerSigning((int) $user->getKey())
            : $this->contractRepository->getContractsForAgentSigning((int) $user->getKey());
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

        $attached = false;

        try {
            $attached = $this->contractRepository->attachDocumentIfMissing($contractId, $path);

            if (! $attached) {
                throw ValidationException::withMessages([
                    'document' => 'A document has already been uploaded for this Contract.',
                ]);
            }

            return $this->contractRepository->getContractDetailsForAdmin($contractId);
        } finally {
            if (! $attached) {
                if (! Storage::disk('private')->delete($path)) {
                    throw new RuntimeException('The unlinked Contract document could not be removed.');
                }
            }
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
