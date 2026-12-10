<?php

namespace App\Http\Controllers\Web;

use App\Http\Requests\StoreCustomerInquiryRequest;
use App\Models\Property;
use App\Models\PropertyCategory;
use App\Services\InquiryService;
use App\Services\PropertyService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\Rule;

class CustomerPropertyController
{
    public function __construct(
        private readonly PropertyService $propertyService,
        private readonly InquiryService $inquiryService
    ) {
    }

    public function index(Request $request, string $roleSlug): View
    {
        $currencies = $this->propertyService->getAvailableCatalogCurrencies();
        $requiresCurrency = $request->filled('min_price')
            || $request->filled('max_price')
            || in_array($request->input('sort'), ['price-asc', 'price-desc'], true);

        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'category_id' => [
                'nullable',
                'integer',
                Rule::exists('property_categories', 'id')->where('is_active', true),
            ],
            'purpose' => ['nullable', Rule::in(['sale', 'rent'])],
            'currency' => [
                Rule::requiredIf($requiresCurrency),
                'nullable',
                'string',
                'size:3',
                Rule::in($currencies->all()),
            ],
            'min_price' => ['nullable', 'numeric', 'min:0'],
            'max_price' => ['nullable', 'numeric', 'min:0', 'gte:min_price'],
            'min_bedrooms' => ['nullable', 'integer', 'min:0', 'max:20'],
            'min_bathrooms' => ['nullable', 'numeric', 'min:0', 'max:20'],
            'sort' => ['nullable', Rule::in(['newest', 'price-asc', 'price-desc'])],
        ]);

        $search = trim((string) ($validated['search'] ?? ''));
        $filters = [
            'search' => $search !== '' ? $search : null,
            'category_id' => $validated['category_id'] ?? null,
            'purpose' => $validated['purpose'] ?? null,
            'currency' => $validated['currency'] ?? null,
            'min_price' => $validated['min_price'] ?? null,
            'max_price' => $validated['max_price'] ?? null,
            'min_bedrooms' => $validated['min_bedrooms'] ?? null,
            'min_bathrooms' => $validated['min_bathrooms'] ?? null,
            'sort' => $validated['sort'] ?? 'newest',
        ];

        $properties = $this->propertyService
            ->getAvailableCatalog($filters, 9)
            ->through(fn (Property $property): array => $this->present($property, $roleSlug));

        return view('customer.properties.index', [
            'properties' => $properties,
            'search' => $search,
            'filters' => $filters,
            'categories' => PropertyCategory::query()
                ->where('is_active', true)
                ->orderBy('name')
                ->get(['id', 'name']),
            'currencies' => $currencies,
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

    public function storeInquiry(
        StoreCustomerInquiryRequest $request,
        string $roleSlug,
        string $property
    ): RedirectResponse {
        $record = $this->propertyService->findAvailableProperty((int) $property);
        abort_if($record === null, 404);

        $validated = $request->validated();
        $this->inquiryService->createForCustomer(
            $record,
            $validated['subject'] ?? null,
            $validated['message']
        );

        return redirect()
            ->route('role.properties.show', [
                'roleSlug' => $roleSlug,
                'property' => $record->getKey(),
            ])
            ->with('success', 'Your inquiry has been submitted.');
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
