<?php

namespace App\Repositories;

use App\Contracts\PropertyListingInterface;
use App\Models\PropertyListing;

class PropertyListingRepository extends BaseRepository implements PropertyListingInterface
{
    public function __construct()
    {
        parent::__construct('PropertyListing');
    }

    public function findForProperty(int $propertyId, int $listingId): PropertyListing
    {
        return $this->model->newQuery()
            ->where('property_id', $propertyId)
            ->findOrFail($listingId);
    }

    public function updateForProperty(
        int $propertyId,
        int $listingId,
        array $data
    ): PropertyListing {
        $listing = $this->findForProperty($propertyId, $listingId);
        $listing->update($data);

        return $listing;
    }
}
