<?php

namespace App\Contracts;

use Closure;
use App\Models\Deal;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface DealInterface extends BaseInterface
{
    public function findById(int $id): ?Deal;

    public function findByInquiryId(int $inquiryId): ?Deal;

    public function getEligibleInquiriesForDealCreation(?int $agentId = null): Collection;

    public function create(array $data, ?Closure $afterCreate = null): Deal;

    public function update(int $id, array $data, ?Closure $afterUpdate = null): Deal;

    public function getPaginatedDealsForAdmin(
        array $filters = [],
        int $perPage = 10
    ): LengthAwarePaginator;

    public function getPaginatedDealsForAgent(
        int $agentId,
        array $filters = [],
        int $perPage = 10
    ): LengthAwarePaginator;

    /**
     * @return array{
     *     statistics: array{total_deals: int, pending_deals: int, completed_deals: int, cancelled_deals: int},
     *     recent_deals: Collection<int, Deal>
     * }
     */
    public function getAgentDashboardData(int $agentId): array;

    public function getPaginatedDealsForCustomer(
        int $customerId,
        array $filters = [],
        int $perPage = 10
    ): LengthAwarePaginator;
}
