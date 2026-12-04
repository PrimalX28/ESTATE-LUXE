<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Ward extends BaseModel
{
    protected $fillable = ['township_id', 'name'];

    public function township(): BelongsTo
    {
        return $this->belongsTo(Township::class);
    }

    public function addresses(): HasMany
    {
        return $this->hasMany(Address::class);
    }
}
