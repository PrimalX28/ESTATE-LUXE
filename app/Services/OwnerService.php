<?php

namespace App\Services;

use App\Contracts\OwnerInterface;
use App\Models\PropertyOwner;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OwnerService extends Common
{
    public function __construct(private OwnerInterface $ownerRepository)
    {
        parent::__construct($ownerRepository);
    }

    public function getPaginatedOwners(): LengthAwarePaginator
    {
        return $this->ownerRepository->getPaginatedOwners();
    }

    public function deleteOwner(PropertyOwner $owner): void
    {
        DB::transaction(function () use ($owner): void {
            $lockedOwner = $this->ownerRepository->query()
                ->lockForUpdate()
                ->findOrFail($owner->getKey());

            if ($lockedOwner->properties()->withTrashed()->exists()) {
                throw ValidationException::withMessages([
                    'owner' => 'This owner cannot be deleted while linked to a property.',
                ]);
            }

            $this->deleteMedia($lockedOwner);
            $lockedOwner->delete();
        });
    }
}
