<?php

namespace App\Services;

use App\Contracts\PropertyListingInterface;
use App\Models\Property;
use App\Models\PropertyListing;

class PropertyListingService extends Common
{
    protected PropertyListingInterface $propertyListingRepository;

    public function __construct(PropertyListingInterface $propertyListingRepository)
    {
        parent::__construct($propertyListingRepository);
        $this->propertyListingRepository = $propertyListingRepository;
    }

    public function createForProperty(Property $property, array $data): PropertyListing
    {
        unset($data['property_id']);

        return $property->listings()->create($data);
    }

    public function updateForProperty(
        int $propertyId,
        int $listingId,
        array $data
    ): PropertyListing {
        unset($data['property_id']);

        return $this->propertyListingRepository->updateForProperty(
            $propertyId,
            $listingId,
            $data
        );
    }
}
