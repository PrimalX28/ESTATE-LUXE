<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AppointmentProposal extends BaseModel
{
    public const DIRECTION_CUSTOMER = 'customer';

    public const DIRECTION_AGENT = 'agent';

    public const STATUS_PENDING = 'pending';

    public const STATUS_ACCEPTED = 'accepted';

    public const STATUS_DECLINED = 'declined';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_REJECTED = 'rejected';

    protected $attributes = [
        'direction' => self::DIRECTION_AGENT,
    ];

    protected $fillable = [
        'appointment_id',
        'direction',
        'proposed_by',
        'proposed_datetime',
        'message',
        'response_reason',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'proposed_datetime' => 'datetime',
        ];
    }

    public function appointment(): BelongsTo
    {
        return $this->belongsTo(Appointment::class);
    }

    public function proposedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'proposed_by');
    }
}
