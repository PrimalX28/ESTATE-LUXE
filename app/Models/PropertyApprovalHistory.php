<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PropertyApprovalHistory extends BaseModel
{
    protected $table = 'property_approval_history';
    public const UPDATED_AT = null;
    protected $fillable = [
        'property_id',
        'reviewed_by',
        'previous_status',
        'new_status',
        'remarks',
    ];

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
