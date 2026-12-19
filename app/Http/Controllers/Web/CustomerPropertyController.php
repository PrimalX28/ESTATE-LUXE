<?php

namespace App\Http\Controllers\Web;

use App\Http\Requests\StoreCustomerInquiryRequest;
use App\Models\Favorite;
use App\Models\Media;
use App\Models\Property;
use App\Models\PropertyCategory;
use App\Models\PropertyListing;
use App\Models\PropertyAssignment;
use App\Models\User;
use App\Services\InquiryService;
use App\Services\PropertyService;
use App\Support\CustomerRole;
use App\Support\ReCaptcha;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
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

        $catalog = $this->propertyService->getAvailableCatalog($filters, 9);
        $favoritePropertyIds = Favorite::query()
            ->where('user_id', $request->user()->getKey())
            ->whereIn('property_id', collect($catalog->items())->pluck('id'))
            ->pluck('property_id')
            ->map(static fn ($id): int => (int) $id)
            ->all();
        $properties = $catalog->through(fn (Property $property): array => $this->present(
            $property,
            $roleSlug,
            false,
            in_array((int) $property->getKey(), $favoritePropertyIds, true)
        ));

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

    public function storeFavorite(
        Request $request,
        string $roleSlug,
        string $property
    ): RedirectResponse|JsonResponse
    {
        $this->ensureCustomer($request);

        $record = $this->propertyService->findAvailableProperty((int) $property);
        abort_if($record === null, 404);

        Favorite::query()->firstOrCreate([
            'user_id' => $request->user()->getKey(),
            'property_id' => $record->getKey(),
        ]);

        if ($request->expectsJson()) {
            return response()->json(['is_favorite' => true]);
        }

        return redirect()->back();
    }

    public function destroyFavorite(
        Request $request,
        string $roleSlug,
        string $property
    ): RedirectResponse|JsonResponse
    {
        $this->ensureCustomer($request);

        Favorite::query()
            ->where('user_id', $request->user()->getKey())
            ->where('property_id', (int) $property)
            ->delete();

        if ($request->expectsJson()) {
            return response()->json(['is_favorite' => false]);
        }

        return redirect()->back();
    }

    public function image(string $roleSlug, string $property, string $media)
    {
        $record = $this->propertyService->findAvailableProperty((int) $property);

        abort_if($record === null, 404);

        $image = $record->media()
            ->whereKey((int) $media)
            ->where('disk', 'private')
            ->whereIn('mime_type', Media::IMAGE_MIME_TYPES)
            ->first();

        abort_if($image === null, 404);

        $disk = Storage::disk($image->disk);

        abort_unless($disk->exists($image->file_path), 404);

        return response()->file($disk->path($image->file_path), [
            'Content-Type' => $image->mime_type,
            'Content-Disposition' => 'inline; filename="'.addslashes((string) $image->original_name).'"',
            'Cache-Control' => 'private, max-age=3600',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function storeInquiry(
        StoreCustomerInquiryRequest $request,
        string $roleSlug,
        string $property
    ): RedirectResponse {
        if (! ReCaptcha::verifySubmission(
            $request->input('recaptcha_token'),
            'customer_inquiry'
        )) {
            throw ValidationException::withMessages([
                'recaptcha_token' => 'Security verification failed. Please try again.',
            ]);
        }

        $record = $this->propertyService->findAvailableProperty((int) $property);
        abort_if($record === null, 404);

        $validated = $request->validated();
        $this->inquiryService->createForCustomer(
            $record,
            (int) $validated['property_listing_id'],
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
     * Owner, creator, agent assignments and audit history are omitted. Only
     * image media belonging to this eligible property is exposed.
     *
     * @return array<string, mixed>
     */
    private function present(
        Property $property,
        string $roleSlug,
        bool $withDetail = false,
        bool $isFavorite = false
    ): array
    {
        $listing = $property->listings->first();
        $purpose = strtolower((string) $listing?->purpose);
        $images = $property->media
            ->map(fn (Media $media): array => [
                'id' => $media->id,
                'url' => route('role.properties.images.show', [
                    'roleSlug' => $roleSlug,
                    'property' => $property->id,
                    'media' => $media->id,
                ]),
                'alt' => $media->alt_text ?: $property->title,
            ])
            ->values()
            ->all();
        $primaryImageId = $property->media->firstWhere('is_primary', true)?->getKey();
        $coverImage = collect($images)->firstWhere('id', $primaryImageId) ?? ($images[0] ?? null);
        $assignedAgents = [];

        if ($withDetail) {
            $assignments = PropertyAssignment::query()
                ->where('property_id', $property->getKey())
                ->whereNull('unassigned_at')
                ->with([
                    'agent.roles',
                    'agent.media' => static function ($media): void {
                        $media
                            ->where('disk', 'private')
                            ->whereIn('mime_type', Media::IMAGE_MIME_TYPES)
                            ->orderBy('id');
                    },
                ])
                ->orderBy('assigned_at')
                ->get();

            foreach ($assignments as $assignment) {
                $agent = $assignment->agent;

                if (
                    $agent instanceof User
                    && (bool) $agent->is_active
                    && $agent->hasRole('Agent', 'web')
                ) {
                    $profileImage = $agent->media->first();

                    $assignedAgents[] = [
                        'id' => (int) $agent->getKey(),
                        'name' => $agent->name,
                        'email' => $agent->email,
                        'phone' => $agent->phone,
                        'image_url' => $profileImage
                            ? route('public.agents.images.show', [
                                'agent' => $agent->getKey(),
                                'media' => $profileImage->getKey(),
                            ])
                            : null,
                    ];
                }
            }
        }

        $data = [
            'id' => $property->id,
            'title' => $property->title,
            'category' => $property->category?->name ?? 'Residence',
            'location' => $withDetail
                ? $this->formatAddressLocation($property)
                : ($property->address?->address_line ?: 'Location on request'),
            'bedrooms' => $property->bedrooms,
            'bathrooms' => $property->bathrooms,
            'garage_spaces' => $property->garage_spaces,
            'land_area' => $property->land_area,
            'land_area_unit' => $property->land_area_unit,
            'floor_area' => $property->floor_area,
            'floor_area_unit' => $property->floor_area_unit,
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
            'image' => $coverImage,
            'images' => $images,
            'is_favorite' => $isFavorite,
            'favorite_url' => route('role.properties.favorites.store', [
                'roleSlug' => $roleSlug,
                'property' => $property->id,
            ]),
            'unfavorite_url' => route('role.properties.favorites.destroy', [
                'roleSlug' => $roleSlug,
                'property' => $property->id,
            ]),
            'assigned_agents' => $assignedAgents,
        ];

        if ($withDetail) {
            $data['description'] = $property->description;
            $data['features'] = $property->features->pluck('name')->values()->all();
            $data['listings'] = $property->listings
                ->map(static function (PropertyListing $listing): array {
                    $purpose = strtolower((string) $listing->purpose);

                    return [
                        'id' => $listing->id,
                        'purpose' => $purpose,
                        'purpose_label' => match ($purpose) {
                            'rent' => 'Rental',
                            'sale' => 'Sale',
                            default => ucfirst($purpose),
                        },
                        'price' => $listing->price,
                        'currency' => $listing->currency,
                        'listing_status' => $listing->listing_status,
                    ];
                })
                ->values()
                ->all();
        }

        return $data;
    }

    private function ensureCustomer(Request $request): void
    {
        abort_unless(
            $request->attributes->get('activeRole')?->name === CustomerRole::NAME,
            403
        );
    }

    private function formatAddressLocation(Property $property): string
    {
        $address = $property->address;
        $streetAddress = collect([
            $address?->house_number,
            $address?->street_name,
        ])->filter(fn ($part) => filled($part))->implode(' ');

        $parts = collect([
            $streetAddress,
            $address?->building_name,
            filled($address?->unit) ? 'Unit '.$address->unit : null,
            filled($address?->block) ? 'Block '.$address->block : null,
            $address?->address_line,
            $address?->ward?->name,
            $address?->ward?->township?->name,
            $address?->ward?->township?->district?->name,
            $address?->ward?->township?->district?->stateRegion?->name,
            $address?->ward?->township?->district?->stateRegion?->country?->name,
            $address?->postal_code,
        ])->filter(fn ($part) => filled($part))->unique()->values();

        return $parts->isNotEmpty()
            ? $parts->implode(', ')
            : 'Location on request';
    }
}
