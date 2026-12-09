<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Favorite;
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
                        'address:id,address_line',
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
        $this->ensureCustomer($request);

        $appointments = DB::table('appointments')
            ->join('inquiries', 'inquiries.id', '=', 'appointments.inquiry_id')
            ->leftJoin('property_listings', 'property_listings.id', '=', 'inquiries.property_listing_id')
            ->leftJoin('properties', 'properties.id', '=', 'property_listings.property_id')
            ->where('inquiries.customer_id', $request->user()->getKey())
            ->select([
                'appointments.id',
                'appointments.appointment_type',
                'appointments.scheduled_at',
                'appointments.duration_minutes',
                'appointments.status',
                'appointments.location',
                'appointments.notes',
                'appointments.created_at',
                'inquiries.subject as inquiry_subject',
                'properties.id as property_id',
                'properties.title as property_title',
                'properties.approval_status',
                'property_listings.listing_status',
            ])
            ->orderByDesc('appointments.scheduled_at')
            ->orderByDesc('appointments.created_at')
            ->paginate(10)
            ->through(fn ($appointment): array => [
                'id' => $appointment->id,
                'type' => $appointment->appointment_type,
                'status' => $appointment->status,
                'scheduled_at' => $appointment->scheduled_at
                    ? Carbon::parse($appointment->scheduled_at)->format('M j, Y g:i A')
                    : null,
                'duration_minutes' => $appointment->duration_minutes,
                'location' => $appointment->location,
                'notes' => $appointment->notes,
                'inquiry_subject' => $appointment->inquiry_subject ?: 'Property inquiry',
                'property_title' => $appointment->property_title,
                'property_url' => $this->propertyUrl(
                    $appointment->property_id,
                    $appointment->approval_status,
                    $appointment->listing_status,
                    $roleSlug
                ),
            ]);

        return view('customer.appointments.index', [
            'appointments' => $appointments,
        ]);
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

        return [
            'id' => $property->id,
            'title' => $property->title,
            'category' => $property->category?->name ?? 'Residence',
            'location' => $property->address?->address_line ?: 'Location on request',
            'bedrooms' => $property->bedrooms,
            'bathrooms' => $property->bathrooms,
            'area' => $property->area,
            'area_unit' => $property->area_unit,
            'purpose_label' => $this->purposeLabel($listing?->purpose),
            'price' => $listing?->price,
            'currency' => $listing?->currency ?? 'MMK',
            'is_available' => $isAvailable,
            'saved_at' => $favorite->created_at?->format('M j, Y'),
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
