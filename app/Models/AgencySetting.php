<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AgencySetting extends BaseModel
{
    protected $primaryKey = 'id';

    public $incrementing = false;

    protected $fillable = [
        'agency_name',
        'profile_image_path',
        'home_background_image_path',
        'email',
        'phone',
        'address_id',
        'currency',
        'timezone',
    ];

    public function address(): BelongsTo
    {
        return $this->belongsTo(Address::class);
    }

    public static function singleton(): ?self
    {
        return static::query()->find(1);
    }
}
