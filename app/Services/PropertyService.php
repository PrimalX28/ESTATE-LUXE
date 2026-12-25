<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\AppointmentAssignment;
use App\Models\Inquiry;
use App\Models\InquiryAssignment;
use App\Models\Media;
use App\Models\Address;
use App\Models\Property;
use App\Models\PropertyListing;
use App\Models\PropertyApprovalHistory;
use App\Models\PropertyAssignment;
use App\Models\User;
use App\Repositories\InquiryRepository;
use App\Repositories\Interfaces\AppointmentRepositoryInterface;
use App\Repositories\PropertyRepository;
use App\Services\AuditLogService;
use App\Services\AppNotificationService;
use App\Support\AdminDashboardAccess;
use App\Support\CustomerRole;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Throwable;

class PropertyService extends Common
{
    protected PropertyRepository $propertyRepository;

    protected InquiryRepository $inquiryRepository;

    protected AppointmentRepositoryInterface $appointmentRepository;

    protected AppNotificationService $appNotificationService;

    protected AppointmentService $appointmentService;

    protected AuditLogService $auditLogService;

    public function __construct(
        PropertyRepository $propertyRepository,
        AppNotificationService $appNotificationService,
        InquiryRepository $inquiryRepository,
        AppointmentRepositoryInterface $appointmentRepository,
        AppointmentService $appointmentService,
        AuditLogService $auditLogService
    ) {
        parent::__construct($propertyRepository);
        $this->propertyRepository = $propertyRepository;
        $this->appNotificationService = $appNotificationService;
        $this->inquiryRepository = $inquiryRepository;
        $this->appointmentRepository = $appointmentRepository;
        $this->appointmentService = $appointmentService;
        $this->auditLogService = $auditLogService;
    }

    protected function isAdmin(User $user): bool
    {
        return AdminDashboardAccess::hasActiveRole($user, 'Admin');
    }

    public function getPaginatedProperties(array $filters = []): LengthAwarePaginator
    {
        return $this->propertyRepository->getPaginatedProperties($filters);
    }

    public function getPaginatedPropertiesByRole(
        string $role,
        array $filters = [],
        int $perPage = 8
    ): LengthAwarePaginator {
        return $this->propertyRepository->getPaginatedPropertiesByRole(
            $role,
            $filters,
            $perPage
        );
    }

    public function getManagementStatisticsByRole(string $role): array
    {
        return $this->propertyRepository->getManagementStatisticsByRole($role);
    }

    public function getBySlug(string $slug): ?Property
    {
        return $this->propertyRepository->getBySlug($slug);
    }

    public function getByPropertyCode(string $propertyCode): ?Property
    {
        return $this->propertyRepository->getByPropertyCode($propertyCode);
    }

    public function getApprovedProperties(): LengthAwarePaginator
    {
        return $this->propertyRepository->getApprovedProperties();
    }

    /**
     * @param array<string, mixed> $filters
     * @return array{
     *     featured: array<int, array<string, mixed>>,
     *     catalog: array<int, array<string, mixed>>
     * }
     */
    public function getPublicHomePageProperties(array $filters = []): array
    {
        $properties = $this->propertyRepository->getPublicHomePageProperties($filters);

        return [
            'featured' => array_map(
                fn (array $property): array => $this->addPublicImageUrls($property),
                $properties['featured']
            ),
            'catalog' => array_map(
                fn (array $property): array => $this->addPublicImageUrls($property),
                $properties['catalog']
            ),
        ];
    }

    /**
     * @return array{
     *     listing_value_by_currency: array<int, array{currency: string, total: string}>,
     *     featured_listings: int,
     *     property_types: int,
     *     available_listings: int
     * }
     */
    public function getPublicAboutMetrics(): array
    {
        return $this->propertyRepository->getPublicAboutMetrics();
    }

    /**
     * @param array<string, mixed> $property
     * @return array<string, mixed>
     */
    private function addPublicImageUrls(array $property): array
    {
        $propertyId = $property['_property_id'];
        $imageReferences = $property['_image_references'];
        unset($property['_property_id'], $property['_image_references']);

        $property['property_id'] = (int) $propertyId;
        $property['images'] = array_map(
            static fn (array $image): array => [
                'id' => $image['id'],
                'url' => route('public.properties.images.show', [
                    'property' => $propertyId,
                    'media' => $image['id'],
                ]),
                'alt' => filled($image['alt_text'] ?? null)
                    ? $image['alt_text']
                    : $property['title'],
                'is_primary' => $image['is_primary'],
            ],
            $imageReferences
        );
        $property['image'] = collect($property['images'])->firstWhere('is_primary', true)
            ?? ($property['images'][0] ?? null);

        return $property;
    }

    public function getAvailableCatalog(array $filters = [], int $perPage = 9): LengthAwarePaginator
    {
        return $this->propertyRepository->getAvailableCatalog($filters, $perPage);
    }

    public function getMapProperties(array $filters = []): EloquentCollection
    {
        return $this->propertyRepository->getMapProperties($filters);
    }

    /**
     * @return Collection<int, string>
     */
    public function getAvailableCatalogCurrencies(): Collection
    {
        return $this->propertyRepository->getAvailableCatalogCurrencies();
    }

    public function findAvailableProperty(int $id): ?Property
    {
        return $this->propertyRepository->findAvailableProperty($id);
    }

    public function findPubliclyEligibleProperty(int $id): ?Property
    {
        return $this->propertyRepository->findPubliclyEligibleProperty($id);
    }

    public function getAvailableAgents()
    {
        return User::role('Agent')
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'email']);
    }

    public function assignAgent(int $propertyId, int $agentId): Property
    {
        $user = Auth::user();

        if (! $user instanceof User || ! $this->isAdmin($user)) {
            abort(403, 'Only Admin can assign agents.');
        }

        return $this->assignAgentForActor($propertyId, $agentId, $user, true);
    }

    private function assignAgentForActor(
        int $propertyId,
        int $agentId,
        User $user,
        bool $recordAudit
    ): Property {
        return DB::transaction(function () use ($propertyId, $agentId, $user, $recordAudit) {
            $agent = User::query()
                ->whereKey($agentId)
                ->where('is_active', true)
                ->whereHas('roles', static function ($roles): void {
                    $roles
                        ->where('name', 'Agent')
                        ->where('guard_name', 'web');
                })
                ->lockForUpdate()
                ->first();

            if ($agent === null) {
                throw ValidationException::withMessages([
                    'agent_id' => 'Select an active user with the Agent role.',
                ]);
            }

            $property = $this->propertyRepository
                ->query()
                ->lockForUpdate()
                ->findOrFail($propertyId);

            $activeAssignment = PropertyAssignment::where('property_id', $propertyId)
                ->whereNull('unassigned_at')
                ->lockForUpdate()
                ->first();

            if ($activeAssignment && $activeAssignment->agent_id === $agent->id) {
                return $property;
            }

            $previousAgentId = $activeAssignment === null
                ? null
                : (int) $activeAssignment->agent_id;

            $this->assertNoAppointmentScheduleConflicts($property, $agent);

            $previousAgent = $activeAssignment?->agent()->first();

            if ($activeAssignment) {
                $activeAssignment->update([
                    'unassigned_at' => now(),
                ]);
            }

            PropertyAssignment::create([
                'property_id' => $property->id,
                'agent_id' => $agent->id,
                'assigned_by' => $user->id,
                'assigned_at' => now(),
            ]);

            $this->synchronizeRelatedAssignments($property, $agent, $user);

            $event = $activeAssignment === null
                ? 'property.assigned'
                : 'property.reassigned';
            $notificationData = [
                'property_id' => (int) $property->getKey(),
                'agent_id' => (int) $agent->getKey(),
                'previous_agent_id' => $previousAgent instanceof User
                    ? (int) $previousAgent->getKey()
                    : null,
            ];
            $this->notifyActiveRecipient(
                $agent,
                'Agent',
                $user,
                $event,
                $event === 'property.assigned' ? 'Property assigned' : 'Property reassigned',
                $event === 'property.assigned'
                    ? 'A Property has been assigned to you.'
                    : 'A Property has been reassigned to you.',
                $notificationData
            );
            if ($event === 'property.reassigned') {
                $this->notifyActiveRecipient(
                    $previousAgent,
                    'Agent',
                    $user,
                    $event,
                    'Property reassigned',
                    'A Property assigned to you has been reassigned to another Agent.',
                    $notificationData
                );
            }

            if ($recordAudit) {
                $this->auditLogService->record(
                    action: $event,
                    auditable: $property,
                    oldValues: $previousAgentId === null
                        ? null
                        : ['assigned_agent_id' => $previousAgentId],
                    newValues: ['assigned_agent_id' => (int) $agent->getKey()],
                    actor: $user
                );
            }

            return $property->fresh();
        });
    }

    public function unassignAgent(int $propertyId): Property
    {
        $user = Auth::user();

        if (! $user instanceof User || ! $this->isAdmin($user)) {
            abort(403, 'Only Admin can unassign agents.');
        }

        return DB::transaction(function () use ($propertyId, $user) {
            $property = $this->propertyRepository
                ->query()
                ->lockForUpdate()
                ->findOrFail($propertyId);

            $assignments = PropertyAssignment::query()
                ->where('property_id', $propertyId)
                ->whereNull('unassigned_at')
                ->with('agent')
                ->lockForUpdate()
                ->get();

            $formerAgentId = $assignments->isNotEmpty()
                ? (int) $assignments->first()->agent_id
                : null;

            if ($assignments->isNotEmpty()) {
                $assignments->each(static fn (PropertyAssignment $assignment) =>
                    $assignment->update(['unassigned_at' => now()]));

                foreach ($assignments->pluck('agent')
                    ->filter()
                    ->unique(static fn (User $agent): int => (int) $agent->getKey())
                    as $formerAgent
                ) {
                    $this->notifyActiveRecipient(
                        $formerAgent,
                        'Agent',
                        $user,
                        'property.unassigned',
                        'Property unassigned',
                        'You are no longer assigned to this Property.',
                        [
                            'property_id' => (int) $property->getKey(),
                            'former_agent_id' => (int) $formerAgent->getKey(),
                        ]
                    );
                }
            }

            $this->unassignRelatedAssignments($property, $user);

            if ($formerAgentId !== null) {
                $this->auditLogService->record(
                    action: 'property.unassigned',
                    auditable: $property,
                    oldValues: ['assigned_agent_id' => $formerAgentId],
                    newValues: ['assigned_agent_id' => null],
                    actor: $user
                );
            }

            return $property->fresh();
        });
    }

    public function unassignAllActiveAssignmentsForAgent(
        User $agent,
        User $authenticatedUser
    ): int {
        if (! $agent->is($authenticatedUser)) {
            throw new AuthenticationException(
                'The Agent account must match the authenticated account.'
            );
        }

        if (! $agent->hasRole('Agent', 'web')) {
            throw ValidationException::withMessages([
                'account' => 'The authenticated account is not an Agent.',
            ]);
        }

        return DB::transaction(function () use ($agent, $authenticatedUser): int {
            $propertyIds = PropertyAssignment::query()
                ->where('agent_id', $agent->getKey())
                ->whereNull('unassigned_at')
                ->orderBy('property_id')
                ->pluck('property_id')
                ->unique()
                ->values();

            foreach ($propertyIds as $propertyId) {
                $this->propertyRepository
                    ->query()
                    ->lockForUpdate()
                    ->findOrFail($propertyId);
            }

            $assignments = PropertyAssignment::query()
                ->where('agent_id', $agent->getKey())
                ->whereNull('unassigned_at')
                ->whereIn('property_id', $propertyIds)
                ->orderBy('property_id')
                ->lockForUpdate()
                ->get();

            $unassignedCount = 0;
            $unassignedAt = now();

            foreach ($assignments as $assignment) {
                $property = $assignment->property()->firstOrFail();

                $assignment->update([
                    'unassigned_at' => $unassignedAt,
                ]);

                $this->auditLogService->record(
                    action: 'property.unassigned',
                    auditable: $property,
                    oldValues: ['assigned_agent_id' => (int) $agent->getKey()],
                    newValues: ['assigned_agent_id' => null],
                    actor: $authenticatedUser
                );

                $this->notifyActiveRecipient(
                    $agent,
                    'Agent',
                    $authenticatedUser,
                    'property.unassigned',
                    'Property unassigned',
                    'You are no longer assigned to this Property.',
                    [
                        'property_id' => (int) $property->getKey(),
                        'former_agent_id' => (int) $agent->getKey(),
                    ]
                );

                $unassignedCount++;
            }

            return $unassignedCount;
        });
    }

    public function create(array $data): Property
    {
        $user = Auth::user();

        if (! $user instanceof User) {
            throw new AuthenticationException;
        }

        $listingData = Arr::only($data, [
            'purpose',
            'price',
            'currency',
            'listing_status',
        ]);
        $featureIds = Arr::pull($data, 'features', []);
        Arr::pull($data, 'coordinates_cleared');
        unset(
            $data['purpose'],
            $data['price'],
            $data['currency'],
            $data['listing_status']
        );

        $images = Arr::pull($data, 'images', []);
        $images ??= [];
        $primaryImageIndex = Arr::pull($data, 'primary_image_index');

        if (! is_array($images)) {
            throw ValidationException::withMessages([
                'images' => 'The images field must be an array.',
            ]);
        }

        if ($images !== [] && isset($data['image'])) {
            throw ValidationException::withMessages([
                'image' => 'Submit either image or images, not both.',
            ]);
        }

        if ($images === [] && $primaryImageIndex !== null) {
            throw ValidationException::withMessages([
                'primary_image_index' => 'A primary image can only be selected when images are uploaded.',
            ]);
        }

        if ($primaryImageIndex !== null) {
            $isIntegerIndex = is_int($primaryImageIndex)
                || (is_string($primaryImageIndex) && ctype_digit($primaryImageIndex));
            $normalizedPrimaryIndex = $isIntegerIndex ? (int) $primaryImageIndex : -1;

            if (
                ! $isIntegerIndex
                || $normalizedPrimaryIndex < 0
                || $normalizedPrimaryIndex >= count($images)
            ) {
                throw ValidationException::withMessages([
                    'primary_image_index' => 'The primary image index must reference an uploaded image.',
                ]);
            }

            $primaryImageIndex = $normalizedPrimaryIndex;
        }

        $isAdmin = $this->isAdmin($user);
        $requestedAgentId = Arr::pull($data, 'agent_id');
        $isAgent = AdminDashboardAccess::hasActiveRole($user, 'Agent');
        if ($requestedAgentId !== null && ! $isAdmin) {
            throw ValidationException::withMessages([
                'agent_id' => 'Only an Admin can assign an Agent while creating a Property.',
            ]);
        }
        $agentId = $isAdmin ? $requestedAgentId : ($isAgent ? (int) $user->getKey() : null);

        $data['is_featured'] = $isAdmin && (bool) ($data['is_featured'] ?? false);
        if (! $isAdmin) {
            $listingData['listing_status'] = 'available';
        }

        $data['created_by'] = $user->id;

        $data['property_code'] = 'PROP-'.now()->format('ymdHis')
            .strtoupper(Str::random(4));

        $data['slug'] = Str::slug($data['title'])
            .'-'.strtolower(Str::random(6));

        $data['approval_status'] = $isAdmin ? 'approved' : 'pending';
        $data['reviewed_at'] = $isAdmin ? now() : null;
        $data['rejection_reason'] = null;

        $storedImagePaths = [];

        try {
            return DB::transaction(function () use (
                $data,
                $user,
                $isAdmin,
                $isAgent,
                $agentId,
                $images,
                $primaryImageIndex,
                $listingData,
                $featureIds,
                &$storedImagePaths,
            ) {
                $usesInlineAddress = ($isAdmin || $isAgent)
                    && ! array_key_exists('address_id', $data)
                    && array_key_exists('country_id', $data)
                    && array_key_exists('state_id', $data)
                    && array_key_exists('district_id', $data)
                    && array_key_exists('township_id', $data)
                    && array_key_exists('ward_id', $data);

                if ($usesInlineAddress) {
                    $this->persistInlineAddress($data);
                }

                /** @var Property $property */
                $property = $this->propertyRepository->create($data);
                $property->features()->sync($featureIds);

                if ($images !== []) {
                    $storedImagePaths = $this->saveMediaBatch(
                        $property,
                        $images,
                        $primaryImageIndex === null ? 0 : $primaryImageIndex
                    );
                }

                $property->listings()->create($listingData);

                if ($agentId !== null) {
                    if ($isAdmin) {
                        $this->assignAgentForActor(
                            (int) $property->getKey(),
                            (int) $agentId,
                            $user,
                            false
                        );
                    } else {
                        PropertyAssignment::create([
                            'property_id' => $property->getKey(),
                            'agent_id' => $agentId,
                            'assigned_by' => $user->getKey(),
                            'assigned_at' => now(),
                        ]);
                    }
                }

                if ($isAdmin) {
                    PropertyApprovalHistory::create([
                        'property_id' => $property->id,
                        'reviewed_by' => $user->id,
                        'previous_status' => null,
                        'new_status' => 'approved',
                        'remarks' => 'Automatically approved on creation.',
                    ]);
                } else {
                    $this->notifyAdminUsers(
                        $user,
                        'property.submitted_for_approval',
                        'Property submitted for approval',
                        'A new Property is waiting for approval.',
                        [
                            'property_id' => (int) $property->getKey(),
                            'previous_status' => null,
                            'status' => 'pending',
                        ]
                    );
                }

                $this->auditLogService->record(
                    action: 'property.created',
                    auditable: $property,
                    newValues: $this->propertyAuditValues($property),
                    actor: $user
                );

                return $property;
            });
        } catch (Throwable $exception) {
            try {
                $this->deleteStoredMediaFiles($storedImagePaths);
            } catch (Throwable $cleanupException) {
                throw new \RuntimeException(
                    'Property creation failed: '.$exception->getMessage()
                    .'; uploaded image cleanup failed: '.$cleanupException->getMessage(),
                    0,
                    $cleanupException
                );
            }

            throw $exception;
        }
    }

    public function update(int $id, array $data): Property
    {
        $user = Auth::user();

        if (! $user instanceof User) {
            throw new AuthenticationException;
        }

        $images = Arr::pull($data, 'images', []);
        $images ??= [];
        $listingPrices = Arr::pull($data, 'listing_prices', []);
        $submittedMediaIds = Arr::pull($data, 'media_ids');
        $submittedPositions = Arr::pull($data, 'positions', []);
        $featureIds = Arr::pull($data, 'features');
        $coordinatesSubmitted = array_key_exists('latitude', $data) || array_key_exists('longitude', $data);
        $latitude = Arr::pull($data, 'latitude');
        $longitude = Arr::pull($data, 'longitude');
        $coordinatesCleared = (bool) Arr::pull($data, 'coordinates_cleared', false);
        if ($featureIds !== null) {
            $featureIds = array_values(array_filter(
                $featureIds,
                static fn ($featureId): bool => $featureId !== null && $featureId !== ''
            ));
        }

        if (! is_array($images)) {
            throw ValidationException::withMessages([
                'images' => 'The images field must be an array.',
            ]);
        }

        if (! is_array($listingPrices) || ! is_array($submittedPositions)) {
            throw ValidationException::withMessages([
                'listing_prices' => 'The listing prices or gallery positions are invalid.',
            ]);
        }

        if ($submittedMediaIds !== null && ! is_array($submittedMediaIds)) {
            throw ValidationException::withMessages([
                'media_ids' => 'The gallery order is invalid.',
            ]);
        }

        $galleryOrder = $this->resolveGalleryOrder($submittedMediaIds, $submittedPositions);

        if (isset($data['image'])) {
            throw ValidationException::withMessages([
                'image' => 'Single-image replacement is not supported when editing a property. Add images to the gallery instead.',
            ]);
        }

        $storedImagePaths = [];

        try {
            return DB::transaction(function () use (
                $id,
                $data,
                $images,
                $listingPrices,
                $galleryOrder,
                $featureIds,
                $user,
                $latitude,
                $longitude,
                $coordinatesSubmitted,
                $coordinatesCleared,
                &$storedImagePaths
            ) {
                $property = $this->propertyRepository
                    ->query()
                    ->lockForUpdate()
                    ->findOrFail($id);

                Gate::forUser($user)->authorize('update', $property);
                $oldAuditValues = $this->propertyAuditValues($property);

                if ($images !== []) {
                    $existingImageCount = $property->media()
                        ->whereIn('mime_type', Media::IMAGE_MIME_TYPES)
                        ->count();

                    if ($existingImageCount + count($images) > 12) {
                        throw ValidationException::withMessages([
                            'images' => sprintf(
                                'This property can have up to 12 gallery images. You can add %d more image%s.',
                                max(0, 12 - $existingImageCount),
                                max(0, 12 - $existingImageCount) === 1 ? '' : 's'
                            ),
                        ]);
                    }

                    $hasPrimaryImage = $property->media()
                        ->whereIn('mime_type', Media::IMAGE_MIME_TYPES)
                        ->where('is_primary', true)
                        ->exists();
                    $sortOrderOffset = ((int) ($property->media()
                        ->whereIn('mime_type', Media::IMAGE_MIME_TYPES)
                        ->max('sort_order'))) + 1;
                }

                $isAdmin = $this->isAdmin($user);
                if ($isAdmin) {
                    $data['is_featured'] = (bool) ($data['is_featured'] ?? false);
                } else {
                    unset($data['is_featured']);
                }

                $usesInlineAddress = $isAdmin
                    && ! array_key_exists('address_id', $data)
                    && array_key_exists('country_id', $data)
                    && array_key_exists('state_id', $data)
                    && array_key_exists('district_id', $data)
                    && array_key_exists('township_id', $data)
                    && array_key_exists('ward_id', $data);

                if ($usesInlineAddress) {
                    $data['latitude'] = $latitude !== '' ? $latitude : null;
                    $data['longitude'] = $longitude !== '' ? $longitude : null;
                    $this->persistInlineAddress($data);
                } elseif ($coordinatesSubmitted && (
                    ($latitude !== null && $latitude !== '' && $longitude !== null && $longitude !== '')
                    || $coordinatesCleared
                )) {
                    $address = Address::query()->find($property->address_id);
                    if ($address) {
                        $address->update([
                            'latitude' => $coordinatesCleared ? null : $latitude,
                            'longitude' => $coordinatesCleared ? null : $longitude,
                        ]);
                    }
                }

                $significantFields = [
                    'category_id',
                    'property_type_id',
                    'owner_id',
                    'title',
                    'description',
                    'land_area',
                    'land_area_unit',
                    'floor_area',
                    'floor_area_unit',
                    'bedrooms',
                    'bathrooms',
                    'garage_spaces',
                    'address_id',
                ];

                $requiresReapproval = false;

                if (! $isAdmin && $property->approval_status === 'approved') {
                    foreach ($significantFields as $field) {
                        if (
                            array_key_exists($field, $data)
                            && $property->getAttribute($field) != $data[$field]
                        ) {
                            $requiresReapproval = true;
                            break;
                        }
                    }
                }

                // Prevent users from changing system-controlled fields.
                unset(
                    $data['created_by'],
                    $data['property_code'],
                    $data['slug'],
                    $data['approval_status'],
                    $data['reviewed_at'],
                    $data['rejection_reason']
                );

                if ($requiresReapproval) {
                    $data['approval_status'] = 'pending';
                    $data['reviewed_at'] = null;
                    $data['rejection_reason'] = null;
                }

                /** @var Property $updatedProperty */
                $updatedProperty = parent::update($id, $data);
                if ($featureIds !== null) {
                    $updatedProperty->features()->sync($featureIds);
                }
                $this->updateListingPrices($property, $listingPrices);

                if ($galleryOrder !== null) {
                    $this->reorderGalleryImages((int) $property->getKey(), $galleryOrder);
                }

                $updatedProperty = $updatedProperty->fresh() ?? $updatedProperty;

                if ($images !== []) {
                    $storedImagePaths = $this->appendMediaBatch(
                        $updatedProperty,
                        $images,
                        $sortOrderOffset,
                        ! $hasPrimaryImage
                    );
                }

                if ($requiresReapproval) {
                    $this->notifyAdminUsers(
                        $user,
                        'property.submitted_for_approval',
                        'Property submitted for approval',
                        'A Property has been returned to pending approval.',
                        [
                            'property_id' => (int) $updatedProperty->getKey(),
                            'previous_status' => 'approved',
                            'status' => 'pending',
                        ]
                    );
                }

                $newAuditValues = $this->propertyAuditValues($updatedProperty);
                if ($oldAuditValues !== $newAuditValues) {
                    $this->auditLogService->record(
                        action: 'property.updated',
                        auditable: $updatedProperty,
                        oldValues: $oldAuditValues,
                        newValues: $newAuditValues,
                        actor: $user
                    );
                }

                return $updatedProperty;
            });
        } catch (Throwable $exception) {
            try {
                $this->deleteStoredMediaFiles($storedImagePaths);
            } catch (Throwable $cleanupException) {
                throw new \RuntimeException(
                    'Property update failed: '.$exception->getMessage()
                    .'; uploaded image cleanup failed: '.$cleanupException->getMessage(),
                    0,
                    $cleanupException
                );
            }

            throw $exception;
        }
    }

    /**
     * @param array<int|string, mixed> $listingPrices
     */
    private function updateListingPrices(Property $property, array $listingPrices): void
    {
        $pricesByListingId = [];

        foreach ($listingPrices as $listingId => $price) {
            $validatedId = filter_var((string) $listingId, FILTER_VALIDATE_INT, [
                'options' => ['min_range' => 1],
            ]);

            if ($validatedId === false || ! is_numeric($price) || (float) $price <= 0) {
                throw ValidationException::withMessages([
                    'listing_prices' => 'Enter a valid price for each listing.',
                ]);
            }

            $pricesByListingId[$validatedId] = $price;
        }

        if ($pricesByListingId === []) {
            return;
        }

        $listings = PropertyListing::query()
            ->where('property_id', $property->getKey())
            ->whereIn('id', array_keys($pricesByListingId))
            ->lockForUpdate()
            ->get()
            ->keyBy(fn (PropertyListing $listing): int => (int) $listing->getKey());

        if ($listings->count() !== count($pricesByListingId)) {
            throw ValidationException::withMessages([
                'listing_prices' => 'A selected listing does not belong to this property.',
            ]);
        }

        foreach ($pricesByListingId as $listingId => $price) {
            $listings->get($listingId)->update(['price' => $price]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function propertyAuditValues(Property $property): array
    {
        $values = [];

        foreach ([
            'title',
            'approval_status',
            'category_id',
            'property_type_id',
            'land_area',
            'land_area_unit',
            'floor_area',
            'floor_area_unit',
            'bedrooms',
            'bathrooms',
            'garage_spaces',
            'is_featured',
        ] as $field) {
            $values[$field] = $property->getAttribute($field);
        }

        $values['listings'] = $property->listings()
            ->orderBy('id')
            ->get(['id', 'purpose', 'price', 'currency', 'listing_status'])
            ->mapWithKeys(static fn (PropertyListing $listing): array => [
                (string) $listing->getKey() => [
                    'purpose' => $listing->purpose,
                    'price' => $listing->getAttribute('price'),
                    'currency' => $listing->currency,
                    'listing_status' => $listing->listing_status,
                ],
            ])
            ->all();
        $assignedAgentId = $property->activeAssignment()->value('agent_id');
        $values['assigned_agent_id'] = $assignedAgentId === null
            ? null
            : (int) $assignedAgentId;

        return $values;
    }

    /**
     * @param array<int, int|string>|null $mediaIds
     * @param array<int|string, int|string> $positions
     * @return array<int, int>|null
     */
    private function resolveGalleryOrder(?array $mediaIds, array $positions): ?array
    {
        if ($mediaIds === null && $positions === []) {
            return null;
        }

        $orderedMediaIds = null;
        if ($mediaIds !== null) {
            if (! array_is_list($mediaIds)) {
                throw ValidationException::withMessages([
                    'media_ids' => 'The gallery order is invalid.',
                ]);
            }

            $orderedMediaIds = [];
            foreach ($mediaIds as $mediaId) {
                $validatedId = filter_var($mediaId, FILTER_VALIDATE_INT, [
                    'options' => ['min_range' => 1],
                ]);

                if ($validatedId === false) {
                    throw ValidationException::withMessages([
                        'media_ids' => 'The gallery order is invalid.',
                    ]);
                }

                $orderedMediaIds[] = (int) $validatedId;
            }
        }

        if ($positions === []) {
            return $orderedMediaIds;
        }

        $positionsByMediaId = [];
        foreach ($positions as $mediaId => $position) {
            $validatedId = filter_var((string) $mediaId, FILTER_VALIDATE_INT, [
                'options' => ['min_range' => 1],
            ]);
            $validatedPosition = filter_var($position, FILTER_VALIDATE_INT, [
                'options' => ['min_range' => 1],
            ]);

            if ($validatedId === false || $validatedPosition === false) {
                throw ValidationException::withMessages([
                    'positions' => 'Choose a valid position for each gallery image.',
                ]);
            }

            $positionsByMediaId[(int) $validatedId] = (int) $validatedPosition;
        }

        $positionValues = array_values($positionsByMediaId);
        sort($positionValues, SORT_NUMERIC);
        if ($positionValues !== range(1, count($positionsByMediaId))) {
            throw ValidationException::withMessages([
                'positions' => 'Choose each gallery position exactly once.',
            ]);
        }

        asort($positionsByMediaId, SORT_NUMERIC);
        $positionOrder = array_map('intval', array_keys($positionsByMediaId));

        if ($orderedMediaIds !== null && $orderedMediaIds !== $positionOrder) {
            throw ValidationException::withMessages([
                'positions' => 'The selected positions do not match the submitted gallery order.',
            ]);
        }

        return $positionOrder;
    }

    private function persistInlineAddress(array &$data): void
    {
        $address = Address::create(Arr::only($data, [
            'ward_id',
            'block',
            'building_name',
            'house_number',
            'street_name',
            'unit',
            'address_line',
            'postal_code',
            'latitude',
            'longitude',
        ]));
        $data['address_id'] = $address->getKey();

        foreach ([
            'country_id',
            'state_id',
            'district_id',
            'township_id',
            'ward_id',
            'block',
            'building_name',
            'house_number',
            'street_name',
            'unit',
            'address_line',
            'postal_code',
            'latitude',
            'longitude',
        ] as $inlineField) {
            unset($data[$inlineField]);
        }
    }

    public function approveProperty(int $id, ?string $remarks = null): Property
    {
        $user = Auth::user();

        if (! $user instanceof User || ! $this->isAdmin($user)) {
            abort(403, 'Only Admin can approve properties.');
        }

        return DB::transaction(function () use ($id, $user, $remarks) {
            $property = $this->propertyRepository
                ->query()
                ->lockForUpdate()
                ->findOrFail($id);

            $previousStatus = $property->approval_status;

            $property->update([
                'approval_status' => 'approved',
                'reviewed_at' => now(),
                'rejection_reason' => null,
            ]);

            PropertyApprovalHistory::create([
                'property_id' => $property->id,
                'reviewed_by' => $user->id,
                'previous_status' => $previousStatus,
                'new_status' => 'approved',
                'remarks' => $remarks,
            ]);

            if ($previousStatus !== 'approved') {
                $this->auditLogService->record(
                    action: 'property.approved',
                    auditable: $property,
                    oldValues: ['approval_status' => $previousStatus],
                    newValues: ['approval_status' => 'approved'],
                    actor: $user
                );

                $this->notifyPropertyCreatorAndAgent(
                    $property,
                    $user,
                    'property.approved',
                    'Property approved',
                    'The Property has been approved.',
                    [
                        'property_id' => (int) $property->getKey(),
                        'previous_status' => $previousStatus,
                        'status' => 'approved',
                    ]
                );
            }

            return $property->fresh();
        });
    }

    public function rejectProperty(int $id, string $reason): Property
    {
        $user = Auth::user();

        if (! $user instanceof User || ! $this->isAdmin($user)) {
            abort(403, 'Only Admin can reject properties.');
        }

        $reason = trim($reason);

        if ($reason === '') {
            throw new \InvalidArgumentException(
                'A rejection reason is required.'
            );
        }

        return DB::transaction(function () use ($id, $user, $reason) {
            $property = $this->propertyRepository
                ->query()
                ->lockForUpdate()
                ->findOrFail($id);

            $previousStatus = $property->approval_status;

            $property->update([
                'approval_status' => 'rejected',
                'reviewed_at' => now(),
                'rejection_reason' => $reason,
            ]);

            PropertyApprovalHistory::create([
                'property_id' => $property->id,
                'reviewed_by' => $user->id,
                'previous_status' => $previousStatus,
                'new_status' => 'rejected',
                'remarks' => $reason,
            ]);

            if ($previousStatus !== 'rejected') {
                $this->auditLogService->record(
                    action: 'property.rejected',
                    auditable: $property,
                    oldValues: ['approval_status' => $previousStatus],
                    newValues: ['approval_status' => 'rejected'],
                    actor: $user
                );

                $this->notifyPropertyCreatorAndAgent(
                    $property,
                    $user,
                    'property.rejected',
                    'Property rejected',
                    'The Property has been rejected.',
                    [
                        'property_id' => (int) $property->getKey(),
                        'previous_status' => $previousStatus,
                        'status' => 'rejected',
                        'reason' => $reason,
                    ]
                );
            }

            return $property->fresh();
        });
    }

    private function notifyAdminUsers(
        User $actor,
        string $type,
        string $title,
        string $message,
        array $data
    ): void {
        User::query()
            ->where('is_active', true)
            ->whereHas('roles', fn ($query) => $query
                ->where('roles.name', 'Admin')
                ->where('roles.guard_name', 'web'))
            ->get()
            ->reject(fn (User $admin): bool =>
                (int) $admin->getKey() === (int) $actor->getKey())
            ->unique(fn (User $admin): int => (int) $admin->getKey())
            ->each(function (User $admin) use ($type, $title, $message, $data): void {
                $this->appNotificationService->createForRecipient($admin, [
                    'type' => $type,
                    'title' => $title,
                    'message' => $message,
                    'data' => $data,
                ]);
            });
    }

    private function synchronizeRelatedAssignments(
        Property $property,
        User $agent,
        User $admin
    ): void {
        $this->synchronizeStandaloneViewingRequests($property, $agent, $admin);

        $inquiries = $this->getOpenInquiriesForProperty($property);

        foreach ($inquiries as $inquiry) {
            $activeAssignments = InquiryAssignment::query()
                ->where('inquiry_id', $inquiry->getKey())
                ->whereNull('unassigned_at')
                ->with('agent')
                ->lockForUpdate()
                ->get();
            $previousAgentIds = $activeAssignments
                ->pluck('agent_id')
                ->map(static fn ($id): int => (int) $id)
                ->unique()
                ->values()
                ->all();

            if (
                $activeAssignments->count() === 1
                && $previousAgentIds[0] === (int) $agent->getKey()
            ) {
                continue;
            }

            if ($activeAssignments->count() > 1) {
                $unassignedAt = now();
                $activeAssignments->each(static fn (InquiryAssignment $assignment) =>
                    $assignment->update(['unassigned_at' => $unassignedAt]));
            }

            $this->inquiryRepository->assignAgent(
                (int) $inquiry->getKey(),
                (int) $agent->getKey()
            );
            $currentAssignment = InquiryAssignment::query()
                ->where('inquiry_id', $inquiry->getKey())
                ->whereNull('unassigned_at')
                ->lockForUpdate()
                ->firstOrFail();
            $previousAgentId = collect($previousAgentIds)->first(
                static fn (int $previousAgentId): bool =>
                    $previousAgentId !== (int) $agent->getKey()
            );
            $inquiryData = array_filter([
                'inquiry_id' => (int) $inquiry->getKey(),
                'assignment_id' => (int) $currentAssignment->getKey(),
                'previous_agent_id' => $previousAgentId,
                'agent_id' => (int) $agent->getKey(),
                'property_id' => (int) $property->getKey(),
            ], static fn ($value): bool => $value !== null);

            if (! in_array((int) $agent->getKey(), $previousAgentIds, true)) {
                $this->notifyActiveRecipient(
                    $agent,
                    'Agent',
                    $admin,
                    'inquiry.assigned',
                    'Inquiry assigned to you',
                    'You have been assigned an inquiry.',
                    [
                        'inquiry_id' => (int) $inquiry->getKey(),
                        'assignment_id' => (int) $currentAssignment->getKey(),
                    ]
                );
            }

            foreach ($activeAssignments->pluck('agent')
                ->filter()
                ->unique(static fn (User $previousAgent): int => (int) $previousAgent->getKey())
                as $previousAgent
            ) {
                if (
                    $previousAgent instanceof User
                    && (int) $previousAgent->getKey() !== (int) $agent->getKey()
                ) {
                    $this->notifyActiveRecipient(
                        $previousAgent,
                        'Agent',
                        $admin,
                        'inquiry.reassigned',
                        'Inquiry reassigned',
                        'This inquiry has been reassigned to another Agent.',
                        $inquiryData
                    );
                }
            }

            if (
                $previousAgentIds === []
                || $previousAgentId !== null
            ) {
                $this->notifyActiveRecipient(
                    $inquiry->customer,
                    CustomerRole::NAME,
                    $admin,
                    'inquiry.reassigned',
                    'Inquiry Agent updated',
                    'The Agent handling your inquiry has changed.',
                    $inquiryData
                );
            }
        }

        $inquiryIds = $inquiries->modelKeys();
        if ($inquiryIds === []) {
            return;
        }

        $appointments = Appointment::query()
            ->whereIn('inquiry_id', $inquiryIds)
            ->whereIn('status', Appointment::ACTIVE_STATUSES)
            ->with('inquiry.customer')
            ->orderBy('id')
            ->lockForUpdate()
            ->get();

        foreach ($appointments as $appointment) {
            $activeAssignments = AppointmentAssignment::query()
                ->where('appointment_id', $appointment->getKey())
                ->whereNull('unassigned_at')
                ->with('agent')
                ->lockForUpdate()
                ->get();
            $previousAgentIds = $activeAssignments
                ->pluck('agent_id')
                ->map(static fn ($id): int => (int) $id)
                ->unique()
                ->values()
                ->all();

            if (
                $activeAssignments->count() === 1
                && $previousAgentIds[0] === (int) $agent->getKey()
            ) {
                continue;
            }

            $unassignedAt = now();
            $activeAssignments->each(static fn (AppointmentAssignment $assignment) =>
                $assignment->update(['unassigned_at' => $unassignedAt]));
            $currentAssignment = AppointmentAssignment::query()->create([
                'appointment_id' => (int) $appointment->getKey(),
                'agent_id' => (int) $agent->getKey(),
                'assigned_by' => (int) $admin->getKey(),
                'assigned_at' => now(),
                'unassigned_at' => null,
            ]);
            $this->appointmentService->invalidatePendingAgentCounterProposalsForReassignment(
                $appointment,
                $previousAgentIds,
                (int) $agent->getKey(),
                $admin
            );
            $previousAgentId = collect($previousAgentIds)->first(
                static fn (int $previousAgentId): bool =>
                    $previousAgentId !== (int) $agent->getKey()
            );
            $appointmentData = array_filter([
                'appointment_id' => (int) $appointment->getKey(),
                'inquiry_id' => (int) $appointment->inquiry_id,
                'assignment_id' => (int) $currentAssignment->getKey(),
                'previous_agent_id' => $previousAgentId,
                'agent_id' => (int) $agent->getKey(),
                'property_id' => (int) $property->getKey(),
            ], static fn ($value): bool => $value !== null);

            if (! in_array((int) $agent->getKey(), $previousAgentIds, true)) {
                $this->notifyActiveRecipient(
                    $agent,
                    'Agent',
                    $admin,
                    'appointment.reassigned',
                    'Appointment assigned to you',
                    'An appointment has been assigned to you following a Property reassignment.',
                    $appointmentData
                );
            }

            foreach ($activeAssignments->pluck('agent')
                ->filter()
                ->unique(static fn (User $previousAgent): int => (int) $previousAgent->getKey())
                as $previousAgent
            ) {
                if (
                    $previousAgent instanceof User
                    && (int) $previousAgent->getKey() !== (int) $agent->getKey()
                ) {
                    $this->notifyActiveRecipient(
                        $previousAgent,
                        'Agent',
                        $admin,
                        'appointment.reassigned',
                        'Appointment reassigned',
                        'You are no longer assigned to this appointment.',
                        $appointmentData
                    );
                }
            }

            if ($previousAgentIds === [] || $previousAgentId !== null) {
                $this->notifyActiveRecipient(
                    $appointment->inquiry?->customer,
                    CustomerRole::NAME,
                    $admin,
                    'appointment.reassigned',
                    'Appointment Agent updated',
                    'The Agent responsible for your appointment has changed.',
                    $appointmentData
                );
            }
        }
    }

    private function synchronizeStandaloneViewingRequests(
        Property $property,
        User $agent,
        User $admin
    ): void {
        $appointments = Appointment::query()
            ->where('property_id', $property->getKey())
            ->where('status', Appointment::STATUS_REQUESTED)
            ->with('customer')
            ->orderBy('id')
            ->lockForUpdate()
            ->get();

        foreach ($appointments as $appointment) {
            $scheduledAt = $appointment->scheduled_at?->copy();
            $this->appointmentRepository->updateAppointment($appointment, [
                'status' => Appointment::STATUS_ASSIGNED,
            ]);
            $this->appointmentRepository->createAppointmentHistory([
                'appointment_id' => (int) $appointment->getKey(),
                'changed_by' => (int) $admin->getKey(),
                'previous_status' => Appointment::STATUS_REQUESTED,
                'new_status' => Appointment::STATUS_ASSIGNED,
                'previous_scheduled_at' => $scheduledAt,
                'new_scheduled_at' => $scheduledAt,
                'remarks' => 'Property Agent assigned; viewing request moved to Assigned.',
            ]);

            $data = [
                'appointment_id' => (int) $appointment->getKey(),
                'property_id' => (int) $property->getKey(),
                'agent_id' => (int) $agent->getKey(),
                'status' => Appointment::STATUS_ASSIGNED,
            ];
            $this->notifyActiveRecipient(
                $agent,
                'Agent',
                $admin,
                'appointment.assigned',
                'Property viewing request assigned',
                'A viewing request for your assigned property is ready for review.',
                $data
            );
            $this->notifyActiveRecipient(
                $appointment->customer,
                CustomerRole::NAME,
                $admin,
                'appointment.assigned',
                'Agent assigned to appointment',
                'The property Agent will review your viewing request.',
                $data
            );
        }
    }

    private function assertNoAppointmentScheduleConflicts(
        Property $property,
        User $agent
    ): void {
        $inquiryIds = $this->getOpenInquiriesForProperty($property)->modelKeys();

        $appointments = Appointment::query()
            ->whereIn('status', Appointment::ACTIVE_STATUSES)
            ->where(static function ($query) use ($property, $inquiryIds): void {
                $query->where('property_id', $property->getKey());
                if ($inquiryIds !== []) {
                    $query->orWhereIn('inquiry_id', $inquiryIds);
                }
            })
            ->orderBy('id')
            ->lockForUpdate()
            ->get();

        if ($this->appointmentRepository->hasScheduleConflictsForAppointments(
            (int) $agent->getKey(),
            $appointments
        )) {
            throw ValidationException::withMessages([
                'agent_id' => 'The Property cannot be reassigned because the destination Agent has an appointment schedule conflict.',
            ]);
        }
    }

    private function unassignRelatedAssignments(Property $property, User $admin): void
    {
        $inquiries = $this->getOpenInquiriesForProperty($property);
        $inquiriesById = $inquiries->keyBy(
            static fn (Inquiry $inquiry): int => (int) $inquiry->getKey()
        );
        $affectedInquiries = [];

        foreach ($inquiries as $inquiry) {
            $activeAssignments = InquiryAssignment::query()
                ->where('inquiry_id', $inquiry->getKey())
                ->whereNull('unassigned_at')
                ->with('agent')
                ->lockForUpdate()
                ->get();

            if ($activeAssignments->isEmpty()) {
                continue;
            }

            $activeAssignments->each(static fn (InquiryAssignment $assignment) =>
                $assignment->update(['unassigned_at' => now()]));
            $affectedInquiries[(int) $inquiry->getKey()] = [
                'inquiry' => $inquiry,
                'appointment_ids' => [],
            ];

            foreach ($activeAssignments->pluck('agent')
                ->filter()
                ->unique(static fn (User $agent): int => (int) $agent->getKey())
                as $formerAgent
            ) {
                $this->notifyActiveRecipient(
                    $formerAgent,
                    'Agent',
                    $admin,
                    'inquiry.unassigned',
                    'Inquiry unassigned',
                    'This inquiry has been unassigned because its Property Agent was removed.',
                    [
                        'inquiry_id' => (int) $inquiry->getKey(),
                        'property_id' => (int) $property->getKey(),
                        'former_agent_id' => (int) $formerAgent->getKey(),
                    ]
                );
            }
        }

        $inquiryIds = $inquiries->modelKeys();
        if ($inquiryIds !== []) {
            $appointments = Appointment::query()
                ->whereIn('inquiry_id', $inquiryIds)
                ->whereIn('status', Appointment::ACTIVE_STATUSES)
                ->with('inquiry.customer')
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            foreach ($appointments as $appointment) {
                $activeAssignments = AppointmentAssignment::query()
                    ->where('appointment_id', $appointment->getKey())
                    ->whereNull('unassigned_at')
                    ->with('agent')
                    ->lockForUpdate()
                    ->get();

                if ($activeAssignments->isEmpty()) {
                    continue;
                }

                $activeAssignments->each(static fn (AppointmentAssignment $assignment) =>
                    $assignment->update(['unassigned_at' => now()]));
                $inquiryId = (int) $appointment->inquiry_id;
                $affectedInquiries[$inquiryId] ??= [
                    'inquiry' => $inquiriesById->get($inquiryId),
                    'appointment_ids' => [],
                ];
                $affectedInquiries[$inquiryId]['appointment_ids'][] =
                    (int) $appointment->getKey();

                foreach ($activeAssignments->pluck('agent')
                    ->filter()
                    ->unique(static fn (User $agent): int => (int) $agent->getKey())
                    as $formerAgent
                ) {
                    $this->notifyActiveRecipient(
                        $formerAgent,
                        'Agent',
                        $admin,
                        'appointment.unassigned',
                        'Appointment unassigned',
                        'You are no longer assigned to this appointment.',
                        [
                            'appointment_id' => (int) $appointment->getKey(),
                            'inquiry_id' => $inquiryId,
                            'property_id' => (int) $property->getKey(),
                            'former_agent_id' => (int) $formerAgent->getKey(),
                        ]
                    );
                }
            }
        }

        if ($affectedInquiries === []) {
            return;
        }

        $affectedAppointmentIds = [];
        foreach ($affectedInquiries as $inquiryId => $affected) {
            $appointmentIds = array_values(array_unique($affected['appointment_ids']));
            $affectedAppointmentIds = array_merge($affectedAppointmentIds, $appointmentIds);
            $this->notifyActiveRecipient(
                $affected['inquiry']?->customer,
                CustomerRole::NAME,
                $admin,
                'inquiry.agent_unassigned',
                'Inquiry Agent updated',
                'The Agent handling your inquiry has been unassigned. Any active appointments are also awaiting reassignment.',
                [
                    'inquiry_id' => (int) $inquiryId,
                    'property_id' => (int) $property->getKey(),
                    'appointment_ids' => $appointmentIds,
                ]
            );
        }

        $affectedAppointmentIds = array_values(array_unique($affectedAppointmentIds));
        $this->notifyAdminUsers(
            $admin,
            'property.assignments_unassigned',
            'Property assignments unassigned',
            'Open inquiry and active appointment assignments need reassignment.',
            [
                'property_id' => (int) $property->getKey(),
                'affected_inquiry_ids' => array_map('intval', array_keys($affectedInquiries)),
                'affected_appointment_ids' => $affectedAppointmentIds,
            ]
        );
    }

    /**
     * @return \Illuminate\Database\Eloquent\Collection<int, Inquiry>
     */
    private function getOpenInquiriesForProperty(Property $property)
    {
        return Inquiry::query()
            ->where('status', '<>', 'closed')
            ->whereHas('propertyListing', static fn ($listings) => $listings
                ->where('property_id', $property->getKey()))
            ->with('customer')
            ->orderBy('id')
            ->lockForUpdate()
            ->get();
    }

    private function notifyActiveRecipient(
        ?User $recipient,
        string $role,
        ?User $actor,
        string $type,
        string $title,
        string $message,
        array $data
    ): void {
        if (
            ! $recipient instanceof User
            || ! (bool) $recipient->is_active
            || ! $recipient->hasRole($role, 'web')
            || ($actor instanceof User
                && (int) $recipient->getKey() === (int) $actor->getKey())
        ) {
            return;
        }

        $this->appNotificationService->createForRecipient($recipient, [
            'type' => $type,
            'title' => $title,
            'message' => $message,
            'data' => $data,
        ]);
    }

    private function notifyPropertyCreatorAndAgent(
        Property $property,
        User $actor,
        string $type,
        string $title,
        string $message,
        array $data,
        ?User $creator = null,
        ?User $agent = null
    ): void {
        $creator ??= $property->creator()->first();
        $agent ??= PropertyAssignment::query()
            ->where('property_id', $property->getKey())
            ->whereNull('unassigned_at')
            ->with('agent')
            ->first()?->agent;

        if (
            $agent instanceof User
            && (! (bool) $agent->is_active
                || ! $agent->hasRole('Agent', 'web'))
        ) {
            $agent = null;
        }

        collect([$creator, $agent])
            ->filter(fn ($recipient): bool => $recipient instanceof User)
            ->filter(fn (User $recipient): bool => (bool) $recipient->is_active)
            ->reject(fn (User $recipient): bool =>
                (int) $recipient->getKey() === (int) $actor->getKey())
            ->unique(fn (User $recipient): int => (int) $recipient->getKey())
            ->each(function (User $recipient) use ($type, $title, $message, $data): void {
                $this->appNotificationService->createForRecipient($recipient, [
                    'type' => $type,
                    'title' => $title,
                    'message' => $message,
                    'data' => $data,
                ]);
            });
    }

    public function removeImage(int $id): void
    {
        $property = $this->propertyRepository->findById($id);

        $this->deleteMedia($property);
    }

    public function setPrimaryImage(int $propertyId, int $mediaId): bool
    {
        $user = Auth::user();

        if (! $user instanceof User) {
            throw new AuthenticationException;
        }

        $changed = DB::transaction(function () use ($propertyId, $mediaId, $user): bool {
            $property = $this->propertyRepository
                ->query()
                ->lockForUpdate()
                ->findOrFail($propertyId);

            Gate::forUser($user)->authorize('update', $property);

            $selectedImage = $property->media()
                ->whereKey($mediaId)
                ->whereIn('mime_type', Media::IMAGE_MIME_TYPES)
                ->where('disk', 'private')
                ->lockForUpdate()
                ->firstOrFail();

            $collectionPrimaries = $property->media()
                ->where('collection_name', $selectedImage->collection_name)
                ->where('is_primary', true)
                ->lockForUpdate()
                ->get(['id']);

            if ($selectedImage->is_primary) {
                if (
                    $collectionPrimaries->count() !== 1
                    || (int) $collectionPrimaries->first()->id !== (int) $selectedImage->getKey()
                ) {
                    throw new \RuntimeException('The primary image state is inconsistent.');
                }

                return false;
            }

            // Free the collection's unique primary slot before assigning it.
            $property->media()
                ->where('collection_name', $selectedImage->collection_name)
                ->where('is_primary', true)
                ->lockForUpdate()
                ->update(['is_primary' => false]);

            $selectedImage->is_primary = true;
            $selectedImage->save();

            $primaryIds = $property->media()
                ->where('collection_name', $selectedImage->collection_name)
                ->where('is_primary', true)
                ->pluck('id');

            if (
                $primaryIds->count() !== 1
                || (int) $primaryIds->first() !== (int) $selectedImage->getKey()
            ) {
                throw new \RuntimeException('The primary image change could not be verified.');
            }

            return true;
        });

        if (! $changed) {
            return false;
        }

        $persistedPrimary = $this->propertyRepository
            ->findById($propertyId)
            ->media()
            ->whereKey($mediaId)
            ->where('is_primary', true)
            ->where('disk', 'private')
            ->exists();

        if (! $persistedPrimary) {
            throw new \RuntimeException('The primary image change was not persisted.');
        }

        return true;
    }

    public function deleteGalleryImage(int $propertyId, int $mediaId): bool
    {
        $user = Auth::user();

        if (! $user instanceof User) {
            throw new AuthenticationException;
        }

        $disk = \Illuminate\Support\Facades\Storage::disk('private');
        $originalPath = null;
        $stagedPath = null;

        try {
            $deleted = DB::transaction(function () use (
                $propertyId,
                $mediaId,
                $user,
                $disk,
                &$originalPath,
                &$stagedPath
            ): bool {
                $property = $this->propertyRepository
                    ->query()
                    ->lockForUpdate()
                    ->findOrFail($propertyId);

                Gate::forUser($user)->authorize('update', $property);

                $selectedImage = $property->media()
                    ->whereKey($mediaId)
                    ->where('collection_name', 'default')
                    ->where('disk', 'private')
                    ->whereIn('mime_type', Media::IMAGE_MIME_TYPES)
                    ->where('file_path', 'like', 'uploads/%')
                    ->lockForUpdate()
                    ->firstOrFail();

                $wasPrimary = (bool) $selectedImage->is_primary;
                $nextPrimary = null;

                if ($wasPrimary) {
                    $nextPrimary = $property->media()
                        ->where('collection_name', $selectedImage->collection_name)
                        ->where('disk', 'private')
                        ->whereIn('mime_type', Media::IMAGE_MIME_TYPES)
                        ->where('file_path', 'like', 'uploads/%')
                        ->whereKeyNot($selectedImage->getKey())
                        ->orderBy('sort_order')
                        ->orderBy('id')
                        ->lockForUpdate()
                        ->first();
                }

                $sharedPathExists = Media::query()
                    ->where('disk', $selectedImage->disk)
                    ->where('file_path', $selectedImage->file_path)
                    ->whereKeyNot($selectedImage->getKey())
                    ->lockForUpdate()
                    ->exists();

                $originalPath = $selectedImage->file_path;

                if (! $sharedPathExists && $disk->exists($originalPath)) {
                    $stagedPath = 'uploads/.deleting/'.$selectedImage->getKey().'-'.Str::uuid();

                    if (! $disk->move($originalPath, $stagedPath)) {
                        throw new \RuntimeException('Unable to stage the selected image file for deletion.');
                    }
                }

                if (! $selectedImage->delete()) {
                    throw new \RuntimeException('Unable to delete the selected image record.');
                }

                if ($nextPrimary instanceof Media) {
                    $nextPrimary->is_primary = true;

                    if (! $nextPrimary->save()) {
                        throw new \RuntimeException('Unable to promote the next gallery image.');
                    }
                }

                $remainingImages = $property->media()
                    ->where('collection_name', 'default')
                    ->where('disk', 'private')
                    ->whereIn('mime_type', Media::IMAGE_MIME_TYPES)
                    ->where('file_path', 'like', 'uploads/%')
                    ->get(['id', 'is_primary']);

                if (
                    ($nextPrimary instanceof Media && (
                        $remainingImages->where('is_primary', true)->count() !== 1
                        || (int) $remainingImages->firstWhere('is_primary', true)?->id !== (int) $nextPrimary->getKey()
                    ))
                    || ($wasPrimary && ! $nextPrimary && $remainingImages->where('is_primary', true)->isNotEmpty())
                ) {
                    throw new \RuntimeException('The gallery primary state could not be confirmed after deletion.');
                }

                return true;
            });
        } catch (Throwable $exception) {
            if ($stagedPath && $originalPath && $disk->exists($stagedPath)) {
                try {
                    $disk->move($stagedPath, $originalPath);
                } catch (Throwable $restoreException) {
                    throw new \RuntimeException(
                        'Gallery deletion failed and the image file could not be restored.',
                        0,
                        $restoreException
                    );
                }
            }

            throw $exception;
        }

        if ($stagedPath && $disk->exists($stagedPath) && ! $disk->delete($stagedPath)) {
            throw new \RuntimeException('The selected image file could not be permanently removed.');
        }

        return $deleted
            && ! Media::query()
                ->whereKey($mediaId)
                ->where('mediable_type', Property::class)
                ->where('mediable_id', $propertyId)
                ->exists()
            && (! $stagedPath || ! $disk->exists($stagedPath));
    }

    /** @param array<int, int|string> $orderedMediaIds */
    public function reorderGalleryImages(int $propertyId, array $orderedMediaIds): void
    {
        $user = Auth::user();

        if (! $user instanceof User) {
            throw new AuthenticationException;
        }

        DB::transaction(function () use ($propertyId, $orderedMediaIds, $user): void {
            $property = $this->propertyRepository
                ->query()
                ->lockForUpdate()
                ->findOrFail($propertyId);

            Gate::forUser($user)->authorize('update', $property);

            $eligibleMedia = $this->propertyRepository->lockEligibleGalleryMedia($property);
            $eligibleIds = $eligibleMedia->map(fn (Media $media): int => (int) $media->getKey())
                ->values()
                ->all();
            $orderedMediaIds = array_map(static fn ($id): int => (int) $id, $orderedMediaIds);
            $submittedIds = $orderedMediaIds;
            sort($submittedIds, SORT_NUMERIC);
            $eligibleIdsForComparison = $eligibleIds;
            sort($eligibleIdsForComparison, SORT_NUMERIC);

            if (
                ! array_is_list($orderedMediaIds)
                || count($orderedMediaIds) !== count(array_unique($orderedMediaIds))
                || $submittedIds !== $eligibleIdsForComparison
            ) {
                throw ValidationException::withMessages([
                    'media_ids' => 'The order must contain every eligible gallery image exactly once.',
                ]);
            }

            $primaryById = $eligibleMedia->mapWithKeys(fn (Media $media): array => [
                (int) $media->getKey() => (bool) $media->is_primary,
            ])->all();

            foreach ($orderedMediaIds as $sortOrder => $mediaId) {
                DB::table('media')
                    ->where('id', $mediaId)
                    ->where('mediable_type', Property::class)
                    ->where('mediable_id', $propertyId)
                    ->update(['sort_order' => $sortOrder]);
            }

            $persistedMedia = DB::table('media')
                ->where('mediable_type', Property::class)
                ->where('mediable_id', $propertyId)
                ->whereIn('id', $eligibleIds)
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get(['id', 'is_primary']);
            $persistedOrder = $persistedMedia->pluck('id')->map(fn ($id): int => (int) $id)->all();
            $persistedPrimaryById = $persistedMedia->mapWithKeys(fn ($media): array => [
                (int) $media->id => (bool) $media->is_primary,
            ])->all();
            ksort($primaryById);
            ksort($persistedPrimaryById);

            if ($persistedOrder !== $orderedMediaIds || $persistedPrimaryById !== $primaryById) {
                throw new \RuntimeException('The property gallery order could not be confirmed.');
            }
        });
    }

    public function delete(int $id): bool
    {
        $user = Auth::user();

        if (! $user instanceof User) {
            throw new AuthenticationException;
        }

        return DB::transaction(function () use ($id, $user) {
            $property = $this->propertyRepository
                ->query()
                ->lockForUpdate()
                ->findOrFail($id);
            Gate::forUser($user)->authorize('delete', $property);
            $oldAuditValues = $this->propertyAuditValues($property);

            $creator = $property->creator()->first();
            $activeAssignment = PropertyAssignment::where('property_id', $property->id)
                ->whereNull('unassigned_at')
                ->lockForUpdate()
                ->first();
            $agent = $activeAssignment?->agent()->first();

            // Close the active assignment but preserve its history.
            PropertyAssignment::where('property_id', $property->id)
                ->whereNull('unassigned_at')
                ->lockForUpdate()
                ->update([
                    'unassigned_at' => now(),
                ]);

            // Soft-delete the property.
            $deleted = (bool) $this->propertyRepository->delete($id);

            if ($deleted) {
                $this->auditLogService->record(
                    action: 'property.deleted',
                    auditable: $property,
                    oldValues: $oldAuditValues,
                    actor: $user
                );

                $this->notifyPropertyCreatorAndAgent(
                    $property,
                    $user,
                    'property.deleted',
                    'Property deleted',
                    'The Property has been deleted.',
                    [
                        'property_id' => (int) $property->getKey(),
                    ],
                    $creator,
                    $agent
                );
            }

            return $deleted;
        });
    }
}
