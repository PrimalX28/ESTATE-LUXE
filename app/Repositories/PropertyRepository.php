<?php

namespace App\Repositories;

use App\Contracts\PropertyInterface;
use App\Models\Media;
use App\Models\Property;
use App\Models\PropertyListing;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;

class PropertyRepository extends BaseRepository implements PropertyInterface
{
    public function __construct()
    {
        parent::__construct('Property');
    }

    /** @return EloquentCollection<int, Media> */
    public function lockEligibleGalleryMedia(Property $property): EloquentCollection
    {
        return $property->media()
            ->where('collection_name', 'default')
            ->where('disk', 'private')
            ->whereIn('mime_type', Media::IMAGE_MIME_TYPES)
            ->where('file_path', 'like', 'uploads/%')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->lockForUpdate()
            ->get();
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

    /**
     * @param array<string, mixed> $filters
     * @return array{
     *     featured: array<int, array<string, mixed>>,
     *     catalog: array<int, array<string, mixed>>
     * }
     */
    public function getPublicHomePageProperties(array $filters = []): array
    {
        $query = $this->model->newQuery()
            ->select([
                'id',
                'category_id',
                'address_id',
                'title',
                'property_code',
                'land_area',
                'land_area_unit',
                'floor_area',
                'floor_area_unit',
                'bedrooms',
                'bathrooms',
                'is_featured',
                'created_at',
            ])
            ->where('approval_status', 'approved')
            ->whereHas('listings', function (Builder $listingQuery) use ($filters): void {
                $this->applyPublicListingFilters($listingQuery, $filters);
            });

        $this->applyPublicPropertyFilters($query, $filters);

        $propertiesQuery = $query
            ->with([
                'category:id,name',
                'address:id,ward_id',
                'address.ward:id,township_id,name',
                'address.ward.township:id,district_id,name',
                'address.ward.township.district:id,name',
                'media' => function ($mediaQuery): void {
                    $mediaQuery
                        ->select('id', 'mediable_id', 'mediable_type', 'alt_text', 'is_primary')
                        ->where('disk', 'private')
                        ->whereIn('mime_type', Media::IMAGE_MIME_TYPES)
                        ->orderBy('sort_order')
                        ->orderBy('id');
                },
                'listings' => function ($listingQuery) use ($filters): void {
                    $listingQuery
                        ->select('id', 'property_id', 'purpose', 'price', 'currency');
                    $this->applyPublicListingFilters($listingQuery, $filters);
                    $listingQuery
                        ->orderByRaw('LOWER(purpose) ASC')
                        ->orderBy('id');
                },
            ])
            ->orderByDesc($this->model->getQualifiedCreatedAtColumn())
            ->orderByDesc($this->model->getQualifiedKeyName());

        $hasActiveFilters = collect($filters)->contains(
            static fn ($value): bool => $value !== '' && $value !== null
        );
        if (! $hasActiveFilters) {
            $propertiesQuery->limit(6);
        }
        $properties = $propertiesQuery->get();

        $toPropertyFields = function (Property $property): array {
            $township = $property->address?->ward?->township;

            return [
                'title' => $property->title,
                'category' => $property->category?->name,
                'township' => $township?->name,
                'district' => $township?->district?->name,
                'land_area' => $property->land_area,
                'land_area_unit' => $property->land_area_unit,
                'floor_area' => $property->floor_area,
                'floor_area_unit' => $property->floor_area_unit,
                'bedrooms' => $property->bedrooms,
                'bathrooms' => $property->bathrooms,
                'is_featured' => (bool) $property->is_featured,
                '_property_id' => (int) $property->getKey(),
                '_image_references' => $property->media
                    ->map(fn (Media $media): array => [
                        'id' => (int) $media->getKey(),
                        'alt_text' => $media->alt_text,
                        'is_primary' => (bool) $media->is_primary,
                    ])
                    ->values()
                    ->all(),
            ];
        };

        $toListingFields = static fn (PropertyListing $listing): array => [
            'purpose' => strtolower((string) $listing->purpose),
            'price' => $listing->price,
            'currency' => $listing->currency,
        ];

        return [
            'featured' => $properties
                ->filter(fn (Property $property): bool => (bool) $property->is_featured)
                ->map(fn (Property $property): array => $toPropertyFields($property) + [
                    'listings' => $property->listings
                        ->map($toListingFields)
                        ->values()
                        ->all(),
                ])
                ->values()
                ->all(),
            'catalog' => $properties
                ->flatMap(fn (Property $property) => $property->listings
                    ->map(fn (PropertyListing $listing): array => $toPropertyFields($property)
                        + $toListingFields($listing)))
                ->values()
                ->all(),
        ];
    }

    /**
     * @return array{
     *     listing_value_by_currency: array<int, array{currency: string, total: string}>,
     *     featured_listings: int,
     *     property_types: int,
     *     available_listings: int
     * }
     */
    public function getPublicAboutMetrics(): array
    {
        $availableListings = PropertyListing::query()
            ->whereRaw('LOWER(listing_status) = ?', ['available'])
            ->whereHas('property', static function (Builder $propertyQuery): void {
                $propertyQuery->where('approval_status', 'approved');
            });

        $listingValueByCurrency = (clone $availableListings)
            ->whereNotNull('currency')
            ->selectRaw('UPPER(currency) AS currency, SUM(price) AS total')
            ->groupByRaw('UPPER(currency)')
            ->orderBy('currency')
            ->get()
            ->map(static fn (PropertyListing $listing): array => [
                'currency' => (string) $listing->currency,
                'total' => (string) $listing->total,
            ])
            ->all();

        $featuredListings = (clone $availableListings)
            ->whereHas('property', static function (Builder $propertyQuery): void {
                $propertyQuery
                    ->where('approval_status', 'approved')
                    ->where('is_featured', true);
            })
            ->count();

        $propertyTypes = Property::query()
            ->where('approval_status', 'approved')
            ->whereNotNull('category_id')
            ->whereHas('listings', static function (Builder $listingQuery): void {
                $listingQuery->whereRaw('LOWER(listing_status) = ?', ['available']);
            })
            ->distinct()
            ->count('category_id');

        return [
            'listing_value_by_currency' => $listingValueByCurrency,
            'featured_listings' => (int) $featuredListings,
            'property_types' => (int) $propertyTypes,
            'available_listings' => (int) $availableListings->count(),
        ];
    }

    /**
     * @param array<string, mixed> $filters
     */
    private function applyPublicPropertyFilters(Builder $query, array $filters): void
    {
        if (! empty($filters['search'])) {
            $search = trim((string) $filters['search']);

            $query->where(function (Builder $searchQuery) use ($search): void {
                $searchQuery->where('title', 'like', "%{$search}%")
                    ->orWhere('property_code', 'like', "%{$search}%")
                    ->orWhereHas('address', function (Builder $addressQuery) use ($search): void {
                        $addressQuery->where('address_line', 'like', "%{$search}%");
                    })
                    ->orWhereHas('address.ward', function (Builder $wardQuery) use ($search): void {
                        $wardQuery->where('name', 'like', "%{$search}%");
                    })
                    ->orWhereHas('address.ward.township', function (Builder $townshipQuery) use ($search): void {
                        $townshipQuery->where('name', 'like', "%{$search}%");
                    })
                    ->orWhereHas('address.ward.township.district', function (Builder $districtQuery) use ($search): void {
                        $districtQuery->where('name', 'like', "%{$search}%");
                    });
            });
        }

        if (! empty($filters['category_id'])) {
            $query->where('category_id', (int) $filters['category_id']);
        }

        if (isset($filters['min_bedrooms']) && $filters['min_bedrooms'] !== '') {
            $query->where('bedrooms', '>=', (int) $filters['min_bedrooms']);
        }

        if (isset($filters['min_bathrooms']) && $filters['min_bathrooms'] !== '') {
            $query->where('bathrooms', '>=', (float) $filters['min_bathrooms']);
        }
    }

    /**
     * @param Builder|\Illuminate\Database\Eloquent\Relations\Relation $listingQuery
     * @param array<string, mixed> $filters
     */
    private function applyPublicListingFilters(Builder|\Illuminate\Database\Eloquent\Relations\Relation $listingQuery, array $filters): void
    {
        $listingQuery->whereRaw('LOWER(listing_status) = ?', ['available']);

        $purpose = $filters['purpose'] ?? '';
        if (in_array($purpose, ['sale', 'rent'], true)) {
            $listingQuery->whereRaw('LOWER(purpose) = ?', [$purpose]);
        }

        $currency = trim((string) ($filters['currency'] ?? ''));
        if ($currency !== '') {
            $listingQuery->where('currency', $currency);
        }

        if (isset($filters['min_price']) && $filters['min_price'] !== '') {
            $listingQuery->where('price', '>=', (float) $filters['min_price']);
        }

        if (isset($filters['max_price']) && $filters['max_price'] !== '') {
            $listingQuery->where('price', '<=', (float) $filters['max_price']);
        }
    }

    public function getAvailableCatalog(array $filters = [], int $perPage = 9): LengthAwarePaginator
    {
        $query = $this->availableCatalogQuery($filters);
        $this->applyPublicPropertyFilters($query, $filters);

        if (in_array($filters['sort'] ?? 'newest', ['price-asc', 'price-desc'], true)) {
            $priceQuery = PropertyListing::query()
                ->select('price')
                ->whereColumn('property_id', $this->model->getQualifiedKeyName());
            $this->applyAvailableListingFilters($priceQuery, $filters);
            $priceQuery->orderBy('price')->limit(1);

            $direction = $filters['sort'] === 'price-asc' ? 'asc' : 'desc';

            return $query
                ->orderBy($priceQuery, $direction)
                ->orderByDesc($this->model->getQualifiedCreatedAtColumn())
                ->paginate($perPage)
                ->withQueryString();
        }

        if (($filters['sort'] ?? 'newest') === 'oldest') {
            return $query
                ->orderBy($this->model->getQualifiedCreatedAtColumn())
                ->orderBy($this->model->getQualifiedKeyName())
                ->paginate($perPage)
                ->withQueryString();
        }

        return $query->latest()->paginate($perPage)->withQueryString();
    }

    public function getMapProperties(array $filters = []): EloquentCollection
    {
        $query = $this->availableCatalogQuery($filters);
        $this->applyPublicPropertyFilters($query, $filters);

        $propertyTypes = array_values(array_filter(
            $filters['property_types'] ?? [],
            static fn ($type): bool => is_string($type) && $type !== ''
        ));
        if ($propertyTypes !== []) {
            $query->whereHas('propertyType', function (Builder $typeQuery) use ($propertyTypes): void {
                $typeQuery->whereIn('name', $propertyTypes);
            });
        }

        if (isset($filters['bedrooms_exact'])) {
            $query->where('bedrooms', (int) $filters['bedrooms_exact']);
        }

        return $query
            ->with('propertyType:id,name')
            ->whereHas('address', function (Builder $addressQuery) use ($filters): void {
                $addressQuery
                    ->whereNotNull('latitude')
                    ->whereNotNull('longitude')
                    ->whereBetween('latitude', [-90, 90])
                    ->whereBetween('longitude', [-180, 180]);

                if (
                    isset($filters['north'], $filters['south'], $filters['east'], $filters['west'])
                    && $filters['north'] !== ''
                    && $filters['south'] !== ''
                    && $filters['east'] !== ''
                    && $filters['west'] !== ''
                ) {
                    $addressQuery->whereBetween('latitude', [
                        (float) $filters['south'],
                        (float) $filters['north'],
                    ]);

                    if ((float) $filters['west'] <= (float) $filters['east']) {
                        $addressQuery->whereBetween('longitude', [
                            (float) $filters['west'],
                            (float) $filters['east'],
                        ]);
                    } else {
                        $addressQuery->where(function (Builder $longitudeQuery) use ($filters): void {
                            $longitudeQuery
                                ->where('longitude', '>=', (float) $filters['west'])
                                ->orWhere('longitude', '<=', (float) $filters['east']);
                        });
                    }
                }
            })
            ->latest()
            ->get();
    }

    /**
     * @return Collection<int, string>
     */
    public function getAvailableCatalogCurrencies(): Collection
    {
        return PropertyListing::query()
            ->whereRaw('LOWER(listing_status) = ?', ['available'])
            ->whereHas('property', function (Builder $propertyQuery): void {
                $propertyQuery->where('approval_status', 'approved');
            })
            ->whereNotNull('currency')
            ->distinct()
            ->orderBy('currency')
            ->pluck('currency');
    }

    public function findAvailableProperty(int $id): ?Property
    {
        return $this->availableCatalogQuery()
            ->with([
                'address.ward:id,township_id,name',
                'address.ward.township:id,district_id,name',
                'address.ward.township.district:id,state_region_id,name',
                'address.ward.township.district.stateRegion:id,country_id,name',
                'address.ward.township.district.stateRegion.country:id,name',
                'propertyType:id,name',
                'features:id,name',
            ])
            ->whereKey($id)
            ->first();
    }

    public function findPubliclyEligibleProperty(int $id): ?Property
    {
        return $this->model->newQuery()
            ->select($this->model->getQualifiedKeyName())
            ->whereKey($id)
            ->where('approval_status', 'approved')
            ->whereHas('listings', function (Builder $listingQuery): void {
                $listingQuery->whereRaw('LOWER(listing_status) = ?', ['available']);
            })
            ->first();
    }

    /**
     * Shared customer-facing scope: approved properties only, with at least
     * one listing whose status is "available" (case-insensitive).
     */
    private function availableCatalogQuery(array $filters = []): Builder
    {
        $query = $this->model->newQuery();
        $this->applyDefaultSelects($query);

        $query
            ->where('approval_status', 'approved')
            ->whereHas('listings', function (Builder $listingQuery): void {
                $listingQuery->whereRaw('LOWER(listing_status) = ?', ['available']);
            });

        if (
            !empty($filters['purpose'])
            || !empty($filters['currency'])
            || (isset($filters['min_price']) && $filters['min_price'] !== '')
            || (isset($filters['max_price']) && $filters['max_price'] !== '')
        ) {
            $query->whereHas('listings', function (Builder $listingQuery) use ($filters): void {
                $this->applyAvailableListingFilters($listingQuery, $filters);
            });
        }

        return $query->with([
            'category:id,name',
            'address:id,ward_id,block,building_name,house_number,street_name,unit,address_line,postal_code,latitude,longitude',
            'address.ward:id,township_id,name',
            'address.ward.township:id,district_id,name',
            'address.ward.township.district:id,state_region_id,name',
            'address.ward.township.district.stateRegion:id,country_id,name',
            'address.ward.township.district.stateRegion.country:id,name',
            'listings' => function ($listingQuery) use ($filters): void {
                $this->applyAvailableListingFilters($listingQuery, $filters);
                $listingQuery->orderBy('price');
            },
            'media' => function ($mediaQuery): void {
                $mediaQuery
                    ->whereIn('mime_type', Media::IMAGE_MIME_TYPES)
                    ->orderBy('sort_order')
                    ->orderBy('id');
            },
        ]);
    }

    /**
     * Apply only customer-visible listing criteria to available listings.
     *
     * @param array<string, mixed> $filters
     */
    private function applyAvailableListingFilters($query, array $filters): void
    {
        $query->whereRaw('LOWER(listing_status) = ?', ['available']);

        if (!empty($filters['purpose'])) {
            $query->whereRaw('LOWER(purpose) = ?', [strtolower((string) $filters['purpose'])]);
        }

        if (!empty($filters['currency'])) {
            $query->where('currency', $filters['currency']);
        }

        if (isset($filters['min_price']) && $filters['min_price'] !== '') {
            $query->where('price', '>=', $filters['min_price']);
        }

        if (isset($filters['max_price']) && $filters['max_price'] !== '') {
            $query->where('price', '<=', $filters['max_price']);
        }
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

        if ($agentId === null) {
            $query->whereRaw('1 = 0');

            return;
        }

        $query->whereHas('assignments', function (Builder $assignmentQuery) use ($agentId) {
            $assignmentQuery
                ->where('agent_id', $agentId)
                ->whereNull('unassigned_at');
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

        $this->applyRoleVisibilityScope($query, $role);

        return $query->latest()->paginate(10);
    }

}
