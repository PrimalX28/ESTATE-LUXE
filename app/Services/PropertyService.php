<?php

namespace App\Services;

use App\Models\Property;
use App\Models\PropertyApprovalHistory;
use App\Models\PropertyAssignment;
use App\Models\User;
use App\Repositories\PropertyRepository;
use App\Services\AppNotificationService;
use App\Support\AdminDashboardAccess;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class PropertyService extends Common
{
    protected PropertyRepository $propertyRepository;
    protected AppNotificationService $appNotificationService;

    public function __construct(
        PropertyRepository $propertyRepository,
        AppNotificationService $appNotificationService
    )
    {
        parent::__construct($propertyRepository);
        $this->propertyRepository = $propertyRepository;
        $this->appNotificationService = $appNotificationService;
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
     * @return array{
     *     featured: array<int, array<string, mixed>>,
     *     catalog: array<int, array<string, mixed>>
     * }
     */
    public function getPublicHomePageProperties(): array
    {
        $properties = $this->propertyRepository->getPublicHomePageProperties();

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
     * @param array<string, mixed> $property
     * @return array<string, mixed>
     */
    private function addPublicImageUrls(array $property): array
    {
        $propertyId = $property['_property_id'];
        $imageReferences = $property['_image_references'];
        unset($property['_property_id'], $property['_image_references']);

        $property['images'] = array_map(
            static fn (array $image): array => [
                'url' => route('public.properties.images.show', [
                    'property' => $propertyId,
                    'media' => $image['id'],
                ]),
                'alt' => filled($image['alt_text'] ?? null)
                    ? $image['alt_text']
                    : $property['title'],
            ],
            $imageReferences
        );

        return $property;
    }

    public function getAvailableCatalog(array $filters = [], int $perPage = 9): LengthAwarePaginator
    {
        return $this->propertyRepository->getAvailableCatalog($filters, $perPage);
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
            ->orderBy('name')
            ->get(['id', 'name', 'email']);
    }

    public function assignAgent(int $propertyId, int $agentId): Property
    {
        $user = Auth::user();

        if (! $user instanceof User || ! $this->isAdmin($user)) {
            abort(403, 'Only Admin can assign agents.');
        }

        return DB::transaction(function () use ($propertyId, $agentId, $user) {
            $property = $this->propertyRepository
                ->query()
                ->lockForUpdate()
                ->findOrFail($propertyId);

            $agent = User::role('Agent')->findOrFail($agentId);

            $activeAssignment = PropertyAssignment::where('property_id', $propertyId)
                ->whereNull('unassigned_at')
                ->lockForUpdate()
                ->first();

            if ($activeAssignment && $activeAssignment->agent_id === $agent->id) {
                return $property;
            }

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

            $event = $activeAssignment === null
                ? 'property.assigned'
                : 'property.reassigned';
            $this->notifyActiveRecipient(
                $agent,
                'Agent',
                $user,
                $event,
                $event === 'property.assigned'
                    ? 'Property assigned'
                    : 'Property reassigned',
                $event === 'property.assigned'
                    ? 'A Property has been assigned to you.'
                    : 'A Property has been reassigned to you.',
                [
                    'property_id' => (int) $property->getKey(),
                    'agent_id' => (int) $agent->getKey(),
                    'previous_agent_id' => $previousAgent instanceof User
                        ? (int) $previousAgent->getKey()
                        : null,
                ]
            );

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

            $assignment = PropertyAssignment::where('property_id', $propertyId)
                ->whereNull('unassigned_at')
                ->lockForUpdate()
                ->first();

            if ($assignment) {
                $formerAgent = $assignment->agent()->first();
                $assignment->update([
                    'unassigned_at' => now(),
                ]);
                $this->notifyActiveRecipient(
                    $formerAgent,
                    'Agent',
                    $user,
                    'property.unassigned',
                    'Property unassigned',
                    'You are no longer assigned to this Property.',
                    [
                        'property_id' => (int) $property->getKey(),
                        'former_agent_id' => $formerAgent instanceof User
                            ? (int) $formerAgent->getKey()
                            : null,
                    ]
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
                $images,
                $primaryImageIndex,
                $listingData,
                &$storedImagePaths,
            ) {
                /** @var Property $property */
                $property = parent::create($data);

                if ($images !== []) {
                    $storedImagePaths = $this->saveMediaBatch(
                        $property,
                        $images,
                        $primaryImageIndex === null ? 0 : $primaryImageIndex
                    );
                }

                $property->listings()->create($listingData);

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

        return DB::transaction(function () use ($id, $data, $user) {
            $property = $this->propertyRepository
                ->query()
                ->lockForUpdate()
                ->findOrFail($id);

            $isAdmin = $this->isAdmin($user);

            $significantFields = [
                'category_id',
                'owner_id',
                'title',
                'description',
                'area',
                'area_unit',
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
            $updatedProperty = $updatedProperty->fresh() ?? $updatedProperty;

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

            return $updatedProperty;
        });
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
