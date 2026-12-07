<?php

namespace App\Contracts;

use App\Models\PropertyListing;

interface PropertyListingInterface extends BaseInterface
{
    public function findForProperty(int $propertyId, int $listingId): PropertyListing;

    public function updateForProperty(
        int $propertyId,
        int $listingId,
        array $data
    ): PropertyListing;
}
