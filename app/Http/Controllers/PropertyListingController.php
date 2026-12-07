<?php

namespace App\Http\Controllers;

use App\Http\Requests\PropertyListingRequest;
use App\Services\PropertyListingService;
use App\Services\PropertyService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Controller as RoutingController;

class PropertyListingController extends RoutingController
{
    use AuthorizesRequests;

    public function __construct(
        private readonly PropertyService $propertyService,
        private readonly PropertyListingService $propertyListingService
    ) {
    }

    public function store(PropertyListingRequest $request, int $propertyId): RedirectResponse
    {
        $property = $this->propertyService->findById($propertyId);
        $this->authorize('update', $property);

        $this->propertyListingService->createForProperty($property, $request->validated());

        return redirect()
            ->back()
            ->with('success', 'Property listing created successfully.');
    }

    public function update(
        PropertyListingRequest $request,
        int $propertyId,
        int $listingId
    ): RedirectResponse {
        $property = $this->propertyService->findById($propertyId);
        $this->authorize('update', $property);

        $this->propertyListingService->updateForProperty(
            $propertyId,
            $listingId,
            $request->validated()
        );

        return redirect()
            ->back()
            ->with('success', 'Property listing updated successfully.');
    }
}
