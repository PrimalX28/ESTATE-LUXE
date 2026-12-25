<?php

namespace App\Http\Controllers\Web;

use App\Models\Media;
use App\Models\Property;
use App\Models\PropertyType;
use App\Services\PropertyService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PublicMapSearchController
{
    public function __invoke(PropertyService $propertyService): View
    {
        return view('public.properties.map', [
            // Yangon is the project's currently seeded administrative focus.
            'mapCenter' => [16.8409, 96.1735],
            'mapZoom' => 12,
            'propertyTypes' => PropertyType::query()
                ->where('is_active', true)
                ->whereHas('category', static fn ($query) => $query->where('is_active', true))
                ->orderBy('name')
                ->pluck('name'),
            'arcgisApiKey' => config('services.arcgis.api_key'),
        ]);
    }

    public function data(Request $request, PropertyService $propertyService): JsonResponse
    {
        $validated = $request->validate([
            'purpose' => ['nullable', Rule::in(['sale', 'rent'])],
            'min_price' => ['nullable', 'numeric', 'min:0', 'max:999999999999999'],
            'max_price' => ['nullable', 'numeric', 'min:0', 'max:999999999999999', 'gte:min_price'],
            'property_types' => ['nullable', 'array', 'max:20'],
            'property_types.*' => [
                'string',
                'max:100',
                Rule::exists('property_types', 'name')->where('is_active', true),
            ],
            'bedrooms' => ['nullable', Rule::in(['studio', '1', '2', '3', '4', '5+'])],
            'bathrooms' => ['nullable', Rule::in(['1', '2', '3', '4', '5'])],
            'location' => ['nullable', 'string', 'max:150'],
            'active_listings' => ['nullable', 'boolean'],
            'north' => ['nullable', 'required_with:south,east,west', 'numeric', 'between:-90,90', 'gte:south'],
            'south' => ['nullable', 'required_with:north,east,west', 'numeric', 'between:-90,90', 'lte:north'],
            'east' => ['nullable', 'required_with:north,south,west', 'numeric', 'between:-180,180'],
            'west' => ['nullable', 'required_with:north,south,east', 'numeric', 'between:-180,180'],
        ]);

        $filters = [
            'purpose' => $validated['purpose'] ?? null,
            'min_price' => $validated['min_price'] ?? null,
            'max_price' => $validated['max_price'] ?? null,
            'property_types' => $validated['property_types'] ?? [],
            'search' => trim((string) ($validated['location'] ?? '')) ?: null,
            'min_bathrooms' => $validated['bathrooms'] ?? null,
            'north' => $validated['north'] ?? null,
            'south' => $validated['south'] ?? null,
            'east' => $validated['east'] ?? null,
            'west' => $validated['west'] ?? null,
        ];
        if (($validated['bedrooms'] ?? null) === 'studio') {
            $filters['bedrooms_exact'] = 0;
        } elseif (($validated['bedrooms'] ?? null) === '5+') {
            $filters['min_bedrooms'] = 5;
        } elseif (isset($validated['bedrooms']) && $validated['bedrooms'] !== '') {
            $filters['min_bedrooms'] = (int) $validated['bedrooms'];
        }

        $properties = $propertyService->getMapProperties($filters)
            ->map(function (Property $property): ?array {
                $address = $property->address;
                $latitude = $address?->latitude;
                $longitude = $address?->longitude;

                if ($latitude === null || $longitude === null) {
                    return null;
                }

                $listing = $property->listings
                    ->filter(fn ($item): bool => strtolower((string) $item->listing_status) === 'available')
                    ->sortBy('price')
                    ->first();
                $image = $property->media
                    ->filter(fn ($item): bool => $item->disk === 'private'
                        && in_array($item->mime_type, Media::IMAGE_MIME_TYPES, true))
                    ->sortBy([['is_primary', 'desc'], ['sort_order', 'asc'], ['id', 'asc']])
                    ->first();

                return [
                    'id' => (int) $property->getKey(),
                    'title' => $property->title,
                    'property_type' => $property->propertyType?->name,
                    'bedrooms' => $property->bedrooms,
                    'bathrooms' => $property->bathrooms,
                    'latitude' => (float) $latitude,
                    'longitude' => (float) $longitude,
                    'location' => $address->formattedLocation(),
                    'price' => $listing ? number_format((float) $listing->price, 2, '.', ',') : null,
                    'currency' => $listing?->currency ?? 'MMK',
                    'purpose' => $listing ? strtolower($listing->purpose) : null,
                    'image_url' => $image
                        ? route('public.properties.images.show', [
                            'property' => $property->getKey(),
                            'media' => $image->getKey(),
                        ])
                        : null,
                    'detail_url' => route('role.properties.show', [
                        'roleSlug' => 'customer',
                        'property' => $property->getKey(),
                    ]),
                ];
            })
            ->filter()
            ->values();

        return response()->json($properties);
    }
}
