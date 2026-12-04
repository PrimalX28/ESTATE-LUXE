<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class District extends BaseModel
{
    protected $fillable = ['state_region_id', 'name'];

    public function stateRegion(): BelongsTo
    {
        return $this->belongsTo(State::class, 'state_region_id');
    }

    public function state(): BelongsTo
    {
        return $this->stateRegion();
    }

    public function townships(): HasMany
    {
        return $this->hasMany(Township::class);
    }
}
