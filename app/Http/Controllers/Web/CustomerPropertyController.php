<?php

namespace App\Http\Controllers\Web;

use App\Models\Property;
use App\Services\PropertyService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class CustomerPropertyController
{
    public function __construct(
        private readonly PropertyService $propertyService
    ) {
    }

    public function index(Request $request, string $roleSlug): View
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
        ]);

        $search = trim((string) ($validated['search'] ?? ''));

        $properties = $this->propertyService
            ->getAvailableCatalog(['search' => $search !== '' ? $search : null], 9)
            ->through(fn (Property $property): array => $this->present($property, $roleSlug));

        return view('customer.properties.index', [
            'properties' => $properties,
            'search' => $search,
        ]);
    }

    public function show(string $roleSlug, string $property): View
    {
        $record = $this->propertyService->findAvailableProperty((int) $property);

        abort_if($record === null, 404);

        return view('customer.properties.show', [
            'property' => $this->present($record, $roleSlug, true),
        ]);
    }

    /**
     * Map a property to the customer-safe fields rendered by the catalog.
     * Owner, creator, agent assignments, audit history and media are omitted.
     *
     * @return array<string, mixed>
     */
    private function present(Property $property, string $roleSlug, bool $withDetail = false): array
    {
        $listing = $property->listings->first();
        $purpose = strtolower((string) $listing?->purpose);

        $data = [
            'id' => $property->id,
            'title' => $property->title,
            'category' => $property->category?->name ?? 'Residence',
            'location' => $property->address?->address_line ?: 'Location on request',
            'bedrooms' => $property->bedrooms,
            'bathrooms' => $property->bathrooms,
            'garage_spaces' => $property->garage_spaces,
            'area' => $property->area,
            'area_unit' => $property->area_unit,
            'purpose' => $purpose !== '' ? $purpose : null,
            'purpose_label' => $purpose === ''
                ? null
                : (str_contains($purpose, 'rent') ? 'For rent' : 'For sale'),
            'price' => $listing?->price,
            'currency' => $listing?->currency ?? 'MMK',
            'url' => route('role.properties.show', [
                'roleSlug' => $roleSlug,
                'property' => $property->id,
            ]),
        ];

        if ($withDetail) {
            $data['description'] = $property->description;
            $data['features'] = $property->features->pluck('name')->values()->all();
        }

        return $data;
    }
}
