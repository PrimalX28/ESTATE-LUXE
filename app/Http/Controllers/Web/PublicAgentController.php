<?php

namespace App\Http\Controllers\Web;

use App\Models\Favorite;
use App\Models\Media;
use App\Models\PropertyAssignment;
use App\Models\User;
use App\Support\AdminDashboardAccess;
use App\Support\CustomerRole;
use App\Services\AgencySettingService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class PublicAgentController
{
    public function __invoke(Request $request, AgencySettingService $agencySettingService): View
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
        ]);

        $agencySetting = $agencySettingService->get();
        $request->attributes->set('_public_agency_setting', $agencySetting);

        $search = trim((string) ($validated['search'] ?? ''));
        $user = $request->user();
        $isGuest = ! $user instanceof User;
        $isCustomer = $user instanceof User
            && (bool) $user->is_active
            && AdminDashboardAccess::hasActiveRole($user, CustomerRole::NAME);

        $guestEmailSearchAttempt = $isGuest
            && $search !== ''
            && str_contains($search, '@');

        $agents = User::query()
            ->select(['users.id', 'users.name'])
            ->when($isCustomer, static function ($query): void {
                $query->addSelect(['users.email', 'users.phone']);
            })
            ->where('is_active', true)
            ->whereHas('roles', static function ($roles): void {
                $roles
                    ->where('roles.guard_name', 'web')
                    ->where('roles.name', 'Agent');
            })
            ->whereDoesntHave('roles', static function ($roles): void {
                $roles
                    ->where('roles.guard_name', 'web')
                    ->whereIn('roles.name', ['Admin', CustomerRole::NAME]);
            })
            ->with([
                'media' => static function ($media): void {
                    $media
                        ->select(['id', 'mediable_id', 'mediable_type', 'disk', 'mime_type'])
                        ->where('disk', 'private')
                        ->whereIn('mime_type', Media::IMAGE_MIME_TYPES)
                        ->orderBy('id');
                },
            ])
            ->when(
                $search !== '' && ! $guestEmailSearchAttempt,
                static function ($query) use ($search, $isCustomer): void {
                    $escapedSearch = str_replace(
                        ['\\', '%', '_'],
                        ['\\\\', '\\%', '\\_'],
                        $search
                    );

                    $query->where(static function ($query) use ($escapedSearch, $isCustomer): void {
                        $query->where('users.name', 'like', '%'.$escapedSearch.'%');

                        if ($isCustomer) {
                            $query->orWhere('users.email', 'like', '%'.$escapedSearch.'%');
                        }
                    });
                }
            )
            ->when($guestEmailSearchAttempt, static function ($query): void {
                $query->whereRaw('1 = 0');
            })
            ->withCount([
                'propertyAssignments' => static function ($query): void {
                    $query
                        ->whereNull('unassigned_at')
                        ->whereHas('property', static function ($property): void {
                            $property
                                ->where('approval_status', 'approved')
                                ->whereHas('listings', static function ($listing): void {
                                    $listing->whereRaw('LOWER(listing_status) = ?', ['available']);
                                });
                        });
                },
            ])
            ->orderBy('name')
            ->paginate(12)
            ->withQueryString();

        return view('agents.index', [
            'agents' => $agents,
            'search' => $search,
            'agencySetting' => $agencySetting,
            'isGuest' => $isGuest,
            'isCustomer' => $isCustomer,
            'guestEmailSearchAttempt' => $guestEmailSearchAttempt,
        ]);
    }

    public function show(Request $request, AgencySettingService $agencySettingService, int $agent): View
    {
        $user = $request->user();
        $isCustomer = $user instanceof User
            && (bool) $user->is_active
            && AdminDashboardAccess::hasActiveRole($user, CustomerRole::NAME);

        $agentUser = User::query()
            ->select(['users.id', 'users.name'])
            ->when($isCustomer, static function ($query): void {
                $query->addSelect(['users.email', 'users.phone']);
            })
            ->whereKey($agent)
            ->where('is_active', true)
            ->whereHas('roles', static function ($roles): void {
                $roles
                    ->where('roles.guard_name', 'web')
                    ->where('roles.name', 'Agent');
            })
            ->whereDoesntHave('roles', static function ($roles): void {
                $roles
                    ->where('roles.guard_name', 'web')
                    ->whereIn('roles.name', ['Admin', CustomerRole::NAME]);
            })
            ->with([
                'media' => static function ($media): void {
                    $media
                        ->select(['id', 'mediable_id', 'mediable_type', 'disk', 'mime_type'])
                        ->where('disk', 'private')
                        ->whereIn('mime_type', Media::IMAGE_MIME_TYPES)
                        ->orderBy('id');
                },
            ])
            ->firstOrFail();

        $properties = PropertyAssignment::query()
            ->where('agent_id', $agentUser->id)
            ->whereNull('unassigned_at')
            ->whereHas('property', static function ($property): void {
                $property
                    ->where('approval_status', 'approved')
                    ->whereHas('listings', static function ($listing): void {
                        $listing->whereRaw('LOWER(listing_status) = ?', ['available']);
                    });
            })
            ->with([
                'property.category:id,name',
                'property.address',
                'property.listings' => static function ($listing): void {
                    $listing
                        ->whereRaw('LOWER(listing_status) = ?', ['available'])
                        ->orderByRaw('LOWER(purpose) ASC')
                        ->orderBy('id');
                },
                'property.media' => static function ($media): void {
                    $media
                        ->where('disk', 'private')
                        ->whereIn('mime_type', Media::IMAGE_MIME_TYPES)
                        ->orderByDesc('is_primary')
                        ->orderBy('sort_order')
                        ->orderBy('id');
                },
            ])
            ->orderByDesc('assigned_at')
            ->paginate(12)
            ->withQueryString();

        $propertyIds = $properties->getCollection()
            ->map(static fn (PropertyAssignment $assignment): int => (int) $assignment->property_id);
        $favoritePropertyIds = $isCustomer
            ? Favorite::query()
                ->where('user_id', $user->getKey())
                ->whereIn('property_id', $propertyIds)
                ->pluck('property_id')
                ->map(static fn ($id): int => (int) $id)
                ->all()
            : [];

        $properties->getCollection()->transform(static function (PropertyAssignment $assignment) use (
            $isCustomer,
            $favoritePropertyIds
        ): array {
            $property = $assignment->property;

            $primaryImage = $property->media
                ->first(static fn (Media $media): bool => (bool) $media->is_primary)
                ?? $property->media->first();

            $image = $primaryImage
                ? [
                    'id' => (int) $primaryImage->id,
                    'url' => route('public.properties.images.show', [
                        'property' => $property->id,
                        'media' => $primaryImage->id,
                    ]),
                    'alt' => filled($primaryImage->alt_text)
                        ? $primaryImage->alt_text
                        : $property->title,
                ]
                : null;
            $images = $property->media
                ->map(fn (Media $media): array => [
                    'id' => (int) $media->id,
                    'url' => route('public.properties.images.show', [
                        'property' => $property->id,
                        'media' => $media->id,
                    ]),
                    'alt' => filled($media->alt_text)
                        ? $media->alt_text
                        : $property->title,
                    'is_primary' => (bool) $media->is_primary,
                ])
                ->values()
                ->all();

            return [
                'id' => (int) $property->id,
                'title' => $property->title,
                'category' => $property->category?->name,
                'location' => $property->address?->address_line
                    ?: 'Location available on request',
                'image' => $image,
                'images' => $images,
                'is_favorite' => in_array((int) $property->getKey(), $favoritePropertyIds, true),
                'favorite_url' => $isCustomer
                    ? route('role.properties.favorites.store', [
                        'roleSlug' => 'customer',
                        'property' => $property->id,
                    ])
                    : null,
                'unfavorite_url' => $isCustomer
                    ? route('role.properties.favorites.destroy', [
                        'roleSlug' => 'customer',
                        'property' => $property->id,
                    ])
                    : null,
                'bedrooms' => $property->bedrooms,
                'bathrooms' => $property->bathrooms,
                'garage_spaces' => $property->garage_spaces,
                'land_area' => $property->land_area,
                'land_area_unit' => $property->land_area_unit,
                'floor_area' => $property->floor_area,
                'floor_area_unit' => $property->floor_area_unit,
                'listings' => $property->listings
                    ->map(static fn ($listing): array => [
                        'purpose' => strtolower((string) $listing->purpose),
                        'price' => $listing->price,
                        'currency' => $listing->currency,
                    ])
                    ->values()
                    ->all(),
            ];
        });

        return view('agents.show', [
            'agent' => $agentUser,
            'properties' => $properties,
            'agencySetting' => $agencySettingService->get(),
            'isGuest' => ! $user instanceof User,
            'isCustomer' => $isCustomer,
        ]);
    }
}
