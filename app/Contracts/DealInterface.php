<?php

namespace App\Contracts;

use App\Models\Deal;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface DealInterface extends BaseInterface
{
    public function findById(int $id): ?Deal;

    public function findByInquiryId(int $inquiryId): ?Deal;

    public function getEligibleInquiriesForDealCreation(?int $agentId = null): Collection;

    public function create(array $data): Deal;

    public function update(int $id, array $data): Deal;

    public function getPaginatedDealsForAdmin(
        array $filters = [],
        int $perPage = 10
    ): LengthAwarePaginator;

    public function getPaginatedDealsForAgent(
        int $agentId,
        array $filters = [],
        int $perPage = 10
    ): LengthAwarePaginator;

    public function getPaginatedDealsForCustomer(
        int $customerId,
        array $filters = [],
        int $perPage = 10
    ): LengthAwarePaginator;
}
