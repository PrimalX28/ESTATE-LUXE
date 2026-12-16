<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Appointment extends BaseModel
{
    public const STATUS_PENDING = 'pending';

    public const STATUS_CONFIRMED = 'confirmed';

    public const STATUS_COMPLETED = 'completed';

    public const STATUS_CANCELLED = 'cancelled';

    public const STATUS_RESCHEDULED = 'rescheduled';

    public const STATUS_REJECTED = 'rejected';

    public const ACTIVE_STATUSES = [
        self::STATUS_PENDING,
        self::STATUS_CONFIRMED,
        self::STATUS_RESCHEDULED,
    ];

    public const CANCELLABLE_STATUSES = [
        self::STATUS_PENDING,
        self::STATUS_CONFIRMED,
        self::STATUS_RESCHEDULED,
    ];

    /**
     * Status transitions an assigned Agent is allowed to perform.
     *
     * Agents may only move an appointment forward along this map; they cannot
     * cancel, reschedule, reassign, or skip a step.
     */
    public const AGENT_STATUS_TRANSITIONS = [
        self::STATUS_PENDING => self::STATUS_CONFIRMED,
        self::STATUS_CONFIRMED => self::STATUS_COMPLETED,
        self::STATUS_RESCHEDULED => self::STATUS_COMPLETED,
    ];

    protected $fillable = [
        'inquiry_id',
        'appointment_type',
        'scheduled_at',
        'duration_minutes',
        'status',
        'location',
        'notes',
        'customer_message',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'scheduled_at' => 'datetime',
        ];
    }

    public function inquiry(): BelongsTo
    {
        return $this->belongsTo(Inquiry::class);
    }

    public function activeAssignment(): HasOne
    {
        return $this->hasOne(AppointmentAssignment::class)
            ->whereNull('unassigned_at');
    }

    public function proposals(): HasMany
    {
        return $this->hasMany(AppointmentProposal::class)->orderByDesc('id');
    }

    public function pendingProposal(): HasOne
    {
        return $this->hasOne(AppointmentProposal::class)
            ->where('direction', AppointmentProposal::DIRECTION_AGENT)
            ->where('status', AppointmentProposal::STATUS_PENDING)
            ->orderByDesc('id');
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(AppointmentAssignment::class);
    }

    public function statusHistories(): HasMany
    {
        return $this->hasMany(AppointmentHistory::class)->latest('created_at');
    }

    public function isCancellable(): bool
    {
        return in_array((string) $this->status, self::CANCELLABLE_STATUSES, true);
    }

    /**
     * The next status an assigned Agent may move this appointment to, if any.
     */
    public function nextAgentStatus(): ?string
    {
        return self::AGENT_STATUS_TRANSITIONS[(string) $this->status] ?? null;
    }
}
