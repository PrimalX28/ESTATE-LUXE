<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Address extends BaseModel
{
    protected $fillable = [
        'ward_id', 'block', 'building_name', 'house_number', 'street_name',
        'unit', 'address_line', 'postal_code', 'latitude', 'longitude',
    ];

    protected function casts(): array
    {
        return [
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
        ];
    }

    public function ward(): BelongsTo
    {
        return $this->belongsTo(Ward::class);
    }

    public function formattedLocation(): ?string
    {
        $streetAddress = collect([
            $this->house_number,
            $this->street_name,
        ])->filter(fn ($part) => filled($part))->implode(' ');

        $parts = collect([
            $streetAddress,
            $this->building_name,
            filled($this->unit) ? 'Unit '.$this->unit : null,
            filled($this->block) ? 'Block '.$this->block : null,
            $this->address_line,
            $this->ward?->name,
            $this->ward?->township?->name,
            $this->ward?->township?->district?->name,
            $this->ward?->township?->district?->stateRegion?->name,
            $this->ward?->township?->district?->stateRegion?->country?->name,
            $this->postal_code,
        ])->filter(fn ($part) => filled($part))->unique()->values();

        return $parts->isNotEmpty() ? $parts->implode(', ') : null;
    }
}
