<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class PropertyOwner extends BaseModel
{
    protected $fillable = [
        'name',
        'phone',
        'email',
    ];

    public function properties(): HasMany
    {
        return $this->hasMany(Property::class, 'owner_id');
    }

    public function media(): MorphMany
    {
        return $this->morphMany(Media::class, 'mediable');
    }

    public function profileImage(): ?Media
    {
        if ($this->relationLoaded('media')) {
            return $this->getRelation('media')->first();
        }

        return $this->media()
            ->where('disk', 'private')
            ->whereIn('mime_type', Media::IMAGE_MIME_TYPES)
            ->orderByDesc('is_primary')
            ->orderBy('id')
            ->first();
    }
}
