<?php

namespace App\Services;

use App\Models\Property;
use App\Models\PropertyApprovalHistory;
use App\Models\PropertyAssignment;
use App\Models\User;
use App\Repositories\PropertyRepository;
use App\Support\AdminDashboardAccess;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class PropertyService extends Common
{
    protected PropertyRepository $propertyRepository;

    public function __construct(PropertyRepository $propertyRepository)
    {
        parent::__construct($propertyRepository);
        $this->propertyRepository = $propertyRepository;
    }

    protected function isAdmin(User $user): bool
    {
        return $user->hasRole('Admin');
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


    public function getAvailableAgents()
    {
        return User::role('Agent')
            ->orderBy('name')
            ->get(['id', 'name', 'email']);
    }

    public function assignAgent(int $propertyId, int $agentId): Property
    {
        $user = Auth::user();

        if (!$user instanceof User || !$user->hasRole('Admin')) {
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

            return $property->fresh();
        });
    }

    public function unassignAgent(int $propertyId): Property
    {
        $user = Auth::user();

        if (!$user instanceof User || !$user->hasRole('Admin')) {
            abort(403, 'Only Admin can unassign agents.');
        }

        return DB::transaction(function () use ($propertyId) {
            $property = $this->propertyRepository
                ->query()
                ->lockForUpdate()
                ->findOrFail($propertyId);

            $assignment = PropertyAssignment::where('property_id', $propertyId)
                ->whereNull('unassigned_at')
                ->lockForUpdate()
                ->first();

            if ($assignment) {
                $assignment->update([
                    'unassigned_at' => now(),
                ]);
            }

            return $property->fresh();
        });
    }


    
    public function create(array $data): Property
    {
        $user = Auth::user();

        if (!$user instanceof User) {
            throw new \Illuminate\Auth\AuthenticationException();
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

        $isAdmin = $this->isAdmin($user)
            && AdminDashboardAccess::activeRole($user)?->name !== 'Agent';
        if (! $isAdmin) {
            $listingData['listing_status'] = 'available';
        }

        $data['created_by'] = $user->id;

        $data['property_code'] = 'PROP-' . now()->format('ymdHis')
            . strtoupper(Str::random(4));

        $data['slug'] = Str::slug($data['title'])
            . '-' . strtolower(Str::random(6));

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
                &$storedImagePaths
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
                }

                return $property;
            });
        } catch (Throwable $exception) {
            try {
                $this->deleteStoredMediaFiles($storedImagePaths);
            } catch (Throwable $cleanupException) {
                throw new \RuntimeException(
                    'Property creation failed: ' . $exception->getMessage()
                    . '; uploaded image cleanup failed: ' . $cleanupException->getMessage(),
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

        if (!$user instanceof User) {
            throw new \Illuminate\Auth\AuthenticationException();
        }

        $property = $this->propertyRepository->findById($id);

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

        if (!$isAdmin && $property->approval_status === 'approved') {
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

        return $updatedProperty;
    }


    public function approveProperty(int $id, ?string $remarks = null): Property
    {
        $user = Auth::user();

        if (!$user instanceof User || !$this->isAdmin($user)) {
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

            return $property->fresh();
        });
    }

    public function rejectProperty(int $id, string $reason): Property
    {
        $user = Auth::user();

        if (!$user instanceof User || !$this->isAdmin($user)) {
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

            return $property->fresh();
        });
    }

    public function removeImage(int $id): void
    {
        $property = $this->propertyRepository->findById($id);

        $this->deleteMedia($property);
    }

    public function delete(int $id): bool
    {
        return DB::transaction(function () use ($id) {
            $property = $this->propertyRepository
                ->query()
                ->lockForUpdate()
                ->findOrFail($id);

            // Close the active assignment but preserve its history.
            PropertyAssignment::where('property_id', $property->id)
                ->whereNull('unassigned_at')
                ->lockForUpdate()
                ->update([
                    'unassigned_at' => now(),
                ]);

            // Soft-delete the property.
            return (bool) $this->propertyRepository->delete($id);
        });
    }

    


}
