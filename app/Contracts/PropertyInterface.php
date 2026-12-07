<?php

namespace App\Contracts;

use App\Models\Property;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface PropertyInterface extends BaseInterface
{
    public function getPaginatedProperties(array $filters = []): LengthAwarePaginator;

    public function getBySlug(string $slug): ?Property;

    public function getByPropertyCode(string $propertyCode): ?Property;

    public function getApprovedProperties(): LengthAwarePaginator;

    /**
     * Approved properties that have at least one available listing.
     */
    public function getAvailableCatalog(array $filters = [], int $perPage = 9): LengthAwarePaginator;

    /**
     * Currencies currently used by approved properties with available listings.
     *
     * @return Collection<int, string>
     */
    public function getAvailableCatalogCurrencies(): Collection;

    /**
     * Find an approved property that has at least one available listing.
     */
    public function findAvailableProperty(int $id): ?Property;

    public function getPaginatedPropertiesByRole(
        string $role,
        array $filters = [],
        int $perPage = 8
    ): LengthAwarePaginator;

    /**
     * @return array{
     *     total_properties: int,
     *     pending_properties: int,
     *     approved_properties: int,
     *     available_listings: int,
     *     closed_listings: int,
     *     sale_listings: int
     * }
     */
    public function getManagementStatisticsByRole(string $role): array;
}
