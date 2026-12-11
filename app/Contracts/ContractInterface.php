<?php

namespace App\Contracts;

use App\Models\Contract;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

interface ContractInterface
{
    public function getPaginatedContractsForAdmin(int $perPage = 10): LengthAwarePaginator;

    public function getContractDetailsForAdmin(int $contractId): Contract;

    public function getContractsForCustomerSigning(int $customerId, int $perPage = 10): LengthAwarePaginator;

    public function getContractsForAgentSigning(int $agentId, int $perPage = 10): LengthAwarePaginator;

    public function getContractForCustomerSigning(int $contractId, int $customerId): Contract;

    public function getContractForAgentSigning(int $contractId, int $agentId): Contract;

    public function recordCustomerSignature(int $contractId, int $signerId): Contract;

    public function recordAgentSignature(int $contractId, int $signerId): Contract;

    public function attachDocumentIfMissing(int $contractId, string $documentPath): bool;

    public function getEligibleDealsForInitialContractCreation(): Collection;

    public function createInitialForDeal(int $dealId): Contract;

    public function createAmendmentForContract(int $contractId): Contract;
}
