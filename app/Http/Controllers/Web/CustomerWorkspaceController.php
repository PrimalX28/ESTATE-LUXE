<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Favorite;
use App\Models\Media;
use App\Support\CustomerRole;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class CustomerWorkspaceController extends Controller
{
    public function favorites(Request $request, string $roleSlug): View
    {
        $this->ensureCustomer($request);

        $favorites = Favorite::query()
            ->where('user_id', $request->user()->getKey())
            ->whereHas('property')
            ->with([
                'property' => function ($query): void {
                    $query->with([
                        'category:id,name',
                        'address:id,ward_id,block,building_name,house_number,street_name,unit,address_line,postal_code',
                        'address.ward:id,township_id,name',
                        'address.ward.township:id,district_id,name',
                        'address.ward.township.district:id,state_region_id,name',
                        'address.ward.township.district.stateRegion:id,country_id,name',
                        'address.ward.township.district.stateRegion.country:id,name',
                        'media' => fn ($mediaQuery) => $mediaQuery
                            ->where('disk', 'private')
                            ->whereIn('mime_type', Media::IMAGE_MIME_TYPES)
                            ->orderByDesc('is_primary')
                            ->orderBy('sort_order')
                            ->orderBy('id'),
                        'listings' => fn ($listingQuery) => $listingQuery->select(
                            'id',
                            'property_id',
                            'purpose',
                            'price',
                            'currency',
                            'listing_status'
                        ),
                    ]);
                },
            ])
            ->latest('created_at')
            ->paginate(9)
            ->through(fn (Favorite $favorite): array => $this->presentFavorite($favorite, $roleSlug));

        return view('customer.favorites.index', [
            'favorites' => $favorites,
        ]);
    }

    public function inquiries(Request $request, string $roleSlug): View
    {
        $this->ensureCustomer($request);

        $inquiries = DB::table('inquiries')
            ->leftJoin('property_listings', 'property_listings.id', '=', 'inquiries.property_listing_id')
            ->leftJoin('properties', 'properties.id', '=', 'property_listings.property_id')
            ->where('inquiries.customer_id', $request->user()->getKey())
            ->select([
                'inquiries.id',
                'inquiries.subject',
                'inquiries.status',
                'inquiries.source',
                'inquiries.created_at',
                'properties.id as property_id',
                'properties.title as property_title',
                'properties.approval_status',
                'property_listings.listing_status',
                'property_listings.purpose',
                'property_listings.price',
                'property_listings.currency',
            ])
            ->orderByDesc('inquiries.created_at')
            ->paginate(10)
            ->through(fn ($inquiry): array => [
                'id' => $inquiry->id,
                'subject' => $inquiry->subject ?: 'Property inquiry',
                'status' => $inquiry->status,
                'source' => $inquiry->source,
                'submitted_at' => $inquiry->created_at
                    ? Carbon::parse($inquiry->created_at)->format('M j, Y')
                    : null,
                'property_title' => $inquiry->property_title,
                'property_url' => $this->propertyUrl(
                    $inquiry->property_id,
                    $inquiry->approval_status,
                    $inquiry->listing_status,
                    $roleSlug
                ),
                'purpose_label' => $this->purposeLabel($inquiry->purpose),
                'price' => $inquiry->price,
                'currency' => $inquiry->currency ?? 'MMK',
            ]);

        return view('customer.inquiries.index', [
            'inquiries' => $inquiries,
        ]);
    }

    public function appointments(Request $request, string $roleSlug): View
    {
        return app(CustomerAppointmentController::class)->listing($request, $roleSlug);
    }

    private function ensureCustomer(Request $request): void
    {
        abort_unless(
            $request->attributes->get('activeRole')?->name === CustomerRole::NAME,
            403
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function presentFavorite(Favorite $favorite, string $roleSlug): array
    {
        $property = $favorite->property;
        $availableListing = $property->listings->first(
            fn ($listing): bool => strtolower((string) $listing->listing_status) === 'available'
        );
        $listing = $availableListing ?? $property->listings->first();
        $isAvailable = $property->approval_status === 'approved' && $availableListing !== null;
        $images = $isAvailable
            ? $property->media
                ->map(fn (Media $media): array => [
                    'id' => (int) $media->getKey(),
                    'url' => route('role.properties.images.show', [
                        'roleSlug' => $roleSlug,
                        'property' => $property->getKey(),
                        'media' => $media->getKey(),
                    ]),
                    'alt' => filled($media->alt_text) ? $media->alt_text : $property->title,
                    'is_primary' => (bool) $media->is_primary,
                ])
                ->values()
            : collect();
        $primaryImage = $images->firstWhere('is_primary', true) ?? $images->first();
        $listings = $property->listings
            ->map(static fn ($listing): array => [
                'purpose' => strtolower((string) $listing->purpose),
                'price' => $listing->price,
                'currency' => $listing->currency,
            ])
            ->values()
            ->all();

        return [
            'id' => $property->id,
            'title' => $property->title,
            'category' => $property->category?->name ?? 'Residence',
            'location' => $property->address?->formattedLocation() ?? 'Location on request',
            'image' => $primaryImage,
            'images' => $images->all(),
            'bedrooms' => $property->bedrooms,
            'bathrooms' => $property->bathrooms,
            'garage_spaces' => $property->garage_spaces,
            'land_area' => $property->land_area,
            'land_area_unit' => $property->land_area_unit,
            'floor_area' => $property->floor_area,
            'floor_area_unit' => $property->floor_area_unit,
            'listings' => $listings,
            'is_featured' => (bool) $property->is_featured,
            'purpose_label' => $this->purposeLabel($listing?->purpose),
            'price' => $listing?->price,
            'currency' => $listing?->currency ?? 'MMK',
            'is_available' => $isAvailable,
            'saved_at' => $favorite->created_at?->format('M j, Y'),
            'favorite_url' => route('role.properties.favorites.store', [
                'roleSlug' => $roleSlug,
                'property' => $property->getKey(),
            ]),
            'unfavorite_url' => route('role.properties.favorites.destroy', [
                'roleSlug' => $roleSlug,
                'property' => $property->getKey(),
            ]),
            'url' => $isAvailable
                ? route('role.properties.show', [
                    'roleSlug' => $roleSlug,
                    'property' => $property->id,
                ])
                : null,
        ];
    }

    private function propertyUrl(
        ?int $propertyId,
        ?string $approvalStatus,
        ?string $listingStatus,
        string $roleSlug
    ): ?string {
        if ($propertyId === null || $approvalStatus !== 'approved') {
            return null;
        }

        if (strtolower((string) $listingStatus) !== 'available') {
            return null;
        }

        return route('role.properties.show', [
            'roleSlug' => $roleSlug,
            'property' => $propertyId,
        ]);
    }

    private function purposeLabel(?string $purpose): ?string
    {
        $purpose = strtolower((string) $purpose);

        if ($purpose === '') {
            return null;
        }

        return str_contains($purpose, 'rent') ? 'For rent' : 'For sale';
    }
}
