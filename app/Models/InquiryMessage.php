<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InquiryMessage extends BaseModel
{
    protected $fillable = [
        'inquiry_id',
        'sender_id',
        'message',
    ];

    public function inquiry(): BelongsTo
    {
        return $this->belongsTo(Inquiry::class);
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_id');
    }
}
