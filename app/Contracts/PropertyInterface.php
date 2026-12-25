<?php

namespace App\Contracts;

use App\Models\Property;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface PropertyInterface extends BaseInterface
{
    public function getPaginatedProperties(array $filters = []): LengthAwarePaginator;

    public function getBySlug(string $slug): ?Property;

    public function getByPropertyCode(string $propertyCode): ?Property;

    public function getApprovedProperties(): LengthAwarePaginator;

    /**
     * Public Home Page properties and available listing entries.
     *
     * @return array{
     *     featured: array<int, array{
     *         _property_id: int,
     *         _image_references: array<int, array{id: int, alt_text: ?string}>,
     *         title: string,
     *         category: ?string,
     *         township: ?string,
     *         district: ?string,
     *         land_area: string|null,
     *         land_area_unit: ?string,
     *         floor_area: string|null,
     *         floor_area_unit: ?string,
     *         bedrooms: int|null,
     *         bathrooms: string|null,
     *         is_featured: bool,
     *         listings: array<int, array{purpose: string, price: string, currency: string}>
     *     }>,
     *     catalog: array<int, array{
     *         _property_id: int,
     *         _image_references: array<int, array{id: int, alt_text: ?string}>,
     *         title: string,
     *         category: ?string,
     *         township: ?string,
     *         district: ?string,
     *         land_area: string|null,
     *         land_area_unit: ?string,
     *         floor_area: string|null,
     *         floor_area_unit: ?string,
     *         bedrooms: int|null,
     *         bathrooms: string|null,
     *         is_featured: bool,
     *         purpose: string,
     *         price: string,
     *         currency: string
     *     }>
     * }
     */
    public function getPublicHomePageProperties(array $filters = []): array;

    /**
     * @return array{
     *     listing_value_by_currency: array<int, array{currency: string, total: string}>,
     *     featured_listings: int,
     *     property_types: int,
     *     available_listings: int
     * }
     */
    public function getPublicAboutMetrics(): array;

    /**
     * Approved properties that have at least one available listing.
     */
    public function getAvailableCatalog(array $filters = [], int $perPage = 9): LengthAwarePaginator;

    /**
     * Publicly visible properties that have coordinates for map display.
     *
     * @return \Illuminate\Database\Eloquent\Collection<int, Property>
     */
    public function getMapProperties(array $filters = []): \Illuminate\Database\Eloquent\Collection;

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

    /**
     * Find a currently approved property with an available listing, without
     * loading its private related data.
     */
    public function findPubliclyEligibleProperty(int $id): ?Property;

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

    /** @return EloquentCollection<int, \App\Models\Media> */
    public function lockEligibleGalleryMedia(Property $property): EloquentCollection;
}
