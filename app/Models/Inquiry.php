<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Inquiry extends BaseModel
{
    protected $fillable = [
        'property_listing_id',
        'customer_id',
        'subject',
        'status',
        'source',
        'agreed_amount',
        'agreed_currency',
        'customer_agreed_at',
        'agent_agreed_at',
        'agent_agreed_assignment_id',
    ];

    protected function casts(): array
    {
        return [
            'agreed_amount' => 'decimal:2',
            'customer_agreed_at' => 'datetime',
            'agent_agreed_at' => 'datetime',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    public function propertyListing(): BelongsTo
    {
        return $this->belongsTo(PropertyListing::class, 'property_listing_id');
    }

    public function deal(): HasOne
    {
        return $this->hasOne(Deal::class);
    }

    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class);
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(InquiryAssignment::class);
    }

    public function currentAssignment(): HasOne
    {
        return $this->hasOne(InquiryAssignment::class)
            ->whereNull('unassigned_at');
    }

    public function agentAgreedAssignment(): BelongsTo
    {
        return $this->belongsTo(InquiryAssignment::class, 'agent_agreed_assignment_id');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(InquiryMessage::class);
    }

    public function statusHistory(): HasMany
    {
        return $this->hasMany(InquiryStatusHistory::class);
    }
}
