<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;

class Country extends BaseModel
{
    protected $fillable = ['name', 'iso_code', 'phone_code'];

    public function stateRegions(): HasMany
    {
        return $this->hasMany(State::class);
    }

    public function states(): HasMany
    {
        return $this->stateRegions();
    }
}
