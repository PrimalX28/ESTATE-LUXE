<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InquiryStatusHistory extends BaseModel
{
    public const UPDATED_AT = null;

    protected $table = 'inquiry_status_history';

    protected $fillable = [
        'inquiry_id',
        'changed_by',
        'previous_status',
        'new_status',
        'reason',
    ];

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }

    public function inquiry(): BelongsTo
    {
        return $this->belongsTo(Inquiry::class);
    }

    public function changedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}
