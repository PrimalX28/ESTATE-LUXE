<?php

namespace App\Repositories;

use App\Contracts\OwnerInterface;
use App\Models\Media;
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
            ->with(['media' => static fn ($query) => $query
                ->where('disk', 'private')
                ->whereIn('mime_type', Media::IMAGE_MIME_TYPES)
                ->orderByDesc('is_primary')
                ->orderBy('id')])
            ->withCount(['properties' => static fn ($query) => $query->withTrashed()])
            ->orderBy('name')
            ->paginate(15);
    }
}
