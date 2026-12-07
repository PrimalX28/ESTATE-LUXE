<?php

namespace App\Repositories;

use App\Contracts\PropertyInterface;
use App\Models\Property;
use App\Models\PropertyListing;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;

class PropertyRepository extends BaseRepository implements PropertyInterface
{
    public function __construct()
    {
        parent::__construct('Property');
    }

    public function getPaginatedProperties(array $filters = []): LengthAwarePaginator
    {
        $query = $this->model->newQuery();
        $this->applyDefaultSelects($query);

        if (!empty($filters['category_id'])) {
            $query->where('category_id', $filters['category_id']);
        }

        if (!empty($filters['approval_status'])) {
            $query->where('approval_status', $filters['approval_status']);
        }

        if (!empty($filters['search'])) {
            $search = $filters['search'];

            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('property_code', 'like', "%{$search}%");
            });
        }

        return $query->latest()->paginate(10);
    }

    public function getBySlug(string $slug): ?Property
    {
        $query = $this->model->newQuery();
        $this->applyDefaultSelects($query);

        return $query->where('slug', $slug)->first();
    }

    public function getByPropertyCode(string $propertyCode): ?Property
    {
        $query = $this->model->newQuery();
        $this->applyDefaultSelects($query);

        return $query->where('property_code', $propertyCode)->first();
    }

    public function getApprovedProperties(): LengthAwarePaginator
    {
        $query = $this->model->newQuery();
        $this->applyDefaultSelects($query);

        return $query->where('approval_status', 'approved')
            ->latest()
            ->paginate(10);
    }

    public function getAvailableCatalog(array $filters = [], int $perPage = 9): LengthAwarePaginator
    {
        $query = $this->availableCatalogQuery();

        if (!empty($filters['search'])) {
            $search = trim((string) $filters['search']);

            $query->where(function (Builder $searchQuery) use ($search): void {
                $searchQuery->where('title', 'like', "%{$search}%")
                    ->orWhere('property_code', 'like', "%{$search}%")
                    ->orWhereHas('address', function (Builder $addressQuery) use ($search): void {
                        $addressQuery->where('address_line', 'like', "%{$search}%");
                    });
            });
        }

        if (!empty($filters['category_id'])) {
            $query->where('category_id', (int) $filters['category_id']);
        }

        return $query->latest()->paginate($perPage)->withQueryString();
    }

    public function findAvailableProperty(int $id): ?Property
    {
        return $this->availableCatalogQuery()
            ->with('features:id,name')
            ->whereKey($id)
            ->first();
    }

    /**
     * Shared customer-facing scope: approved properties only, with at least
     * one listing whose status is "available" (case-insensitive).
     */
    private function availableCatalogQuery(): Builder
    {
        $query = $this->model->newQuery();
        $this->applyDefaultSelects($query);

        return $query
            ->where('approval_status', 'approved')
            ->whereHas('listings', function (Builder $listingQuery): void {
                $listingQuery->whereRaw('LOWER(listing_status) = ?', ['available']);
            })
            ->with([
                'category:id,name',
                'address:id,address_line',
                'listings' => function ($listingQuery): void {
                    $listingQuery
                        ->whereRaw('LOWER(listing_status) = ?', ['available'])
                        ->orderBy('price');
                },
            ]);
    }

    public function getPaginatedPropertiesByRole(
        string $role,
        array $filters = [],
        int $perPage = 8
    ): LengthAwarePaginator {
        $query = $this->model->newQuery();
        $this->applyDefaultSelects($query);

        $query->with([
            'assignments' => function ($assignmentQuery) {
                $assignmentQuery
                    ->whereNull('unassigned_at')
                    ->with('agent:id,name');
            },
        ]);

        $this->applyRoleVisibilityScope($query, $role);

        if (!empty($filters['search'])) {
            $search = trim((string) $filters['search']);

            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('property_code', 'like', "%{$search}%");
            });
        }

        if (!empty($filters['approval_status']) && $filters['approval_status'] !== 'ALL') {
            $query->where(
                'approval_status',
                strtolower((string) $filters['approval_status'])
            );
        }

        if (!empty($filters['category_id'])) {
            $query->where('category_id', (int) $filters['category_id']);
        }

        $hasPurposeFilter = !empty($filters['purpose']) && $filters['purpose'] !== 'ALL';
        $hasListingStatusFilter = !empty($filters['listing_status'])
            && $filters['listing_status'] !== 'ALL';

        if ($hasPurposeFilter || $hasListingStatusFilter) {
            $purpose = $hasPurposeFilter
                ? strtolower((string) $filters['purpose'])
                : null;
            $listingStatus = $hasListingStatusFilter
                ? (string) $filters['listing_status']
                : null;

            $query->whereHas('listings', function ($listingQuery) use ($purpose, $listingStatus) {
                if ($purpose !== null) {
                    $listingQuery->whereRaw('LOWER(purpose) = ?', [$purpose]);
                }

                if ($listingStatus === 'SOLD_OR_RENTED') {
                    $listingQuery->whereRaw(
                        'LOWER(listing_status) IN (?, ?)',
                        ['sold', 'rented']
                    );
                } elseif ($listingStatus !== null) {
                    $listingQuery->whereRaw(
                        'LOWER(listing_status) = ?',
                        [strtolower($listingStatus)]
                    );
                }
            });
        }

        if (!empty($filters['agent_id']) && $filters['agent_id'] !== 'ALL') {
            if ($filters['agent_id'] === 'UNASSIGNED') {
                $query->whereDoesntHave('assignments', function ($assignmentQuery) {
                    $assignmentQuery->whereNull('unassigned_at');
                });
            } else {
                $query->whereHas('assignments', function ($assignmentQuery) use ($filters) {
                    $assignmentQuery
                        ->where('agent_id', (int) $filters['agent_id'])
                        ->whereNull('unassigned_at');
                });
            }
        }

        return $query->latest()->paginate($perPage)->withQueryString();
    }

    public function getManagementStatisticsByRole(string $role): array
    {
        $visibleProperties = $this->model->newQuery();
        $this->applyRoleVisibilityScope($visibleProperties, $role);

        $propertyStatistics = (clone $visibleProperties)
            ->selectRaw(
                'COUNT(*) AS total_properties,
                COUNT(CASE WHEN approval_status = ? THEN 1 END) AS pending_properties,
                COUNT(CASE WHEN approval_status = ? THEN 1 END) AS approved_properties',
                ['pending', 'approved']
            )
            ->first();

        $listingStatistics = PropertyListing::query()
            ->whereIn(
                'property_id',
                (clone $visibleProperties)->select($this->model->getQualifiedKeyName())
            )
            ->selectRaw(
                'COUNT(CASE WHEN LOWER(listing_status) = ? THEN 1 END) AS available_listings,
                COUNT(CASE WHEN LOWER(listing_status) IN (?, ?) THEN 1 END) AS closed_listings,
                COUNT(CASE WHEN LOWER(purpose) = ? THEN 1 END) AS sale_listings',
                ['available', 'sold', 'rented', 'sale']
            )
            ->first();

        return [
            'total_properties' => (int) ($propertyStatistics->total_properties ?? 0),
            'pending_properties' => (int) ($propertyStatistics->pending_properties ?? 0),
            'approved_properties' => (int) ($propertyStatistics->approved_properties ?? 0),
            'available_listings' => (int) ($listingStatistics->available_listings ?? 0),
            'closed_listings' => (int) ($listingStatistics->closed_listings ?? 0),
            'sale_listings' => (int) ($listingStatistics->sale_listings ?? 0),
        ];
    }

    private function applyRoleVisibilityScope(Builder $query, string $role): void
    {
        if ($role !== 'Agent') {
            return;
        }

        $agentId = Auth::id();

        $query->where(function (Builder $propertyQuery) use ($agentId) {
            $propertyQuery->where('created_by', $agentId)
                ->orWhereHas('assignments', function (Builder $assignmentQuery) use ($agentId) {
                    $assignmentQuery
                        ->where('agent_id', $agentId)
                        ->whereNull('unassigned_at');
                });
        });
    }

    
    public function allByRole(string $role)
    {
        $query = $this->model->newQuery();
        $this->applyDefaultSelects($query);

        // Load the currently assigned agent.
        $query->with([
            'assignments' => function ($assignmentQuery) {
                $assignmentQuery
                    ->whereNull('unassigned_at')
                    ->with('agent:id,name');
            },
        ]);

        if ($role === 'Agent') {
            $agentId = Auth::id();

            $query->where(function ($q) use ($agentId) {
                $q->where('created_by', $agentId)
                    ->orWhereHas('assignments', function ($assignmentQuery) use ($agentId) {
                        $assignmentQuery
                            ->where('agent_id', $agentId)
                            ->whereNull('unassigned_at');
                    });
            });
        }

        return $query->latest()->paginate(10);
    }

}
