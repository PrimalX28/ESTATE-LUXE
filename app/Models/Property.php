<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Property extends BaseModel
{

    use SoftDeletes;

    protected $fillable = [
        'category_id',
        'property_type_id',
        'owner_id',
        'created_by',
        'property_code',
        'title',
        'slug',
        'description',
        'land_area',
        'land_area_unit',
        'floor_area',
        'floor_area_unit',
        'bedrooms',
        'bathrooms',
        'garage_spaces',
        'address_id',
        'approval_status',
        'is_featured',
        'rejection_reason',
        'reviewed_at',
    ];

    protected function casts(): array
    {
        return [
            'land_area' => 'decimal:2',
            'floor_area' => 'decimal:2',
            'bathrooms' => 'decimal:1',
            'bedrooms' => 'integer',
            'garage_spaces' => 'integer',
            'is_featured' => 'boolean',
            'reviewed_at' => 'datetime',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(PropertyCategory::class);
    }

    public function propertyType(): BelongsTo
    {
        return $this->belongsTo(PropertyType::class);
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(PropertyOwner::class, 'owner_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function address(): BelongsTo
    {
        return $this->belongsTo(Address::class);
    }

    public function listings(): HasMany
    {
        return $this->hasMany(PropertyListing::class);
    }

    public function favorites(): HasMany
    {
        return $this->hasMany(Favorite::class);
    }

    public function features(): BelongsToMany
    {
        return $this->belongsToMany(
            Feature::class,
            'property_features',
            'property_id',
            'feature_id'
        );
    }

    public function approvalHistories(): HasMany
    {
        return $this->hasMany(PropertyApprovalHistory::class);
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(PropertyAssignment::class);
    }

    public function activeAssignment(): HasOne
    {
        return $this->hasOne(PropertyAssignment::class)
            ->whereNull('unassigned_at');
    }

    public function media(): MorphMany
    {
        return $this->morphMany(Media::class, 'mediable');
    }
}
