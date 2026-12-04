<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;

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
}
