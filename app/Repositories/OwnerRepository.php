<?php

namespace App\Repositories;

use App\Contracts\OwnerInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class OwnerRepository extends BaseRepository implements OwnerInterface
{
    public function __construct()
    {
        parent::__construct('PropertyOwner');
    }

    public function getPaginatedOwners(): LengthAwarePaginator
    {
        return $this->query()
            ->withCount(['properties' => static fn ($query) => $query->withTrashed()])
            ->orderBy('name')
            ->paginate(15);
    }
}
