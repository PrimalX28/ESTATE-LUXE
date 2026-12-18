<?php

namespace App\Services;

use App\Contracts\PropertyListingInterface;
use App\Models\Property;
use App\Models\PropertyListing;
use App\Models\PropertyAssignment;
use App\Models\User;
use App\Services\AppNotificationService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class PropertyListingService extends Common
{
    protected PropertyListingInterface $propertyListingRepository;
    private readonly AppNotificationService $appNotificationService;

    public function __construct(
        PropertyListingInterface $propertyListingRepository,
        AppNotificationService $appNotificationService
    )
    {
        parent::__construct($propertyListingRepository);
        $this->propertyListingRepository = $propertyListingRepository;
        $this->appNotificationService = $appNotificationService;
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
        $actor = Auth::user();

        if (! $actor instanceof User) {
            abort(403);
        }

        return DB::transaction(function () use (
            $propertyId,
            $listingId,
            $data,
            $actor
        ): PropertyListing {
            $property = Property::query()
                ->lockForUpdate()
                ->findOrFail($propertyId);
            Gate::forUser($actor)->authorize('update', $property);

            $listing = PropertyListing::query()
                ->where('property_id', $propertyId)
                ->whereKey($listingId)
                ->lockForUpdate()
                ->firstOrFail();
            $previousStatus = (string) $listing->listing_status;

            $updated = $this->propertyListingRepository->updateForProperty(
                $propertyId,
                $listingId,
                $data
            );

            $nextStatus = (string) $updated->listing_status;
            if (
                array_key_exists('listing_status', $data)
                && $previousStatus !== $nextStatus
            ) {
                $creator = $property->creator()->first();
                $agent = PropertyAssignment::query()
                    ->where('property_id', $propertyId)
                    ->whereNull('unassigned_at')
                    ->with('agent')
                    ->lockForUpdate()
                    ->first()?->agent;

                collect([$creator, $agent])
                    ->filter(fn ($recipient): bool => $recipient instanceof User)
                    ->filter(fn (User $recipient): bool => (bool) $recipient->is_active)
                    ->reject(fn (User $recipient): bool =>
                        (int) $recipient->getKey() === (int) $actor->getKey())
                    ->unique(fn (User $recipient): int => (int) $recipient->getKey())
                    ->filter(function (User $recipient) use ($creator, $agent): bool {
                        if ($agent instanceof User
                            && (int) $recipient->getKey() === (int) $agent->getKey()) {
                            return $agent->hasRole('Agent', 'web');
                        }

                        return true;
                    })
                    ->each(function (User $recipient) use (
                        $propertyId,
                        $listingId,
                        $previousStatus,
                        $nextStatus
                    ): void {
                        $this->appNotificationService->createForRecipient($recipient, [
                            'type' => 'property.listing_status_changed',
                            'title' => 'Property listing status changed',
                            'message' => 'A Property listing status has changed.',
                            'data' => [
                                'property_id' => (int) $propertyId,
                                'listing_id' => (int) $listingId,
                                'previous_status' => $previousStatus,
                                'status' => $nextStatus,
                            ],
                        ]);
                    });
            }

            return $updated;
        });
    }
}
