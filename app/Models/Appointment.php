<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Appointment extends BaseModel
{
    public const STATUS_REQUESTED = 'requested';
    public const STATUS_ASSIGNED = 'assigned';
    public const STATUS_PENDING_CONFIRMATION = 'pending_confirmation';
    public const STATUS_CONFIRMED = 'confirmed';
    public const STATUS_CANCELLATION_PENDING = 'cancellation_pending';
    public const STATUS_IN_PROGRESS = 'in_progress';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_REJECTED = 'rejected';
    public const STATUS_CANCELLED = 'cancelled';
    public const STATUS_RESCHEDULED = 'rescheduled';
    public const STATUS_NO_SHOW = 'no_show';

    public const STATUSES = [
        self::STATUS_REQUESTED,
        self::STATUS_ASSIGNED,
        self::STATUS_PENDING_CONFIRMATION,
        self::STATUS_CONFIRMED,
        self::STATUS_CANCELLATION_PENDING,
        self::STATUS_IN_PROGRESS,
        self::STATUS_COMPLETED,
        self::STATUS_REJECTED,
        self::STATUS_CANCELLED,
        self::STATUS_RESCHEDULED,
        self::STATUS_NO_SHOW,
    ];

    // Backward-compatible aliases for older code paths.
    public const STATUS_PENDING = self::STATUS_REQUESTED;
    public const STATUS_LEGACY_PENDING = 'pending';

    public const AGENT_VIEWING_START_GRACE_MINUTES = 15;

    public const ACTIVE_STATUSES = [
        self::STATUS_LEGACY_PENDING,
        self::STATUS_REQUESTED,
        self::STATUS_ASSIGNED,
        self::STATUS_PENDING_CONFIRMATION,
        self::STATUS_CONFIRMED,
        self::STATUS_CANCELLATION_PENDING,
        self::STATUS_RESCHEDULED,
        self::STATUS_IN_PROGRESS,
    ];

    public const CANCELLABLE_STATUSES = [
        self::STATUS_CONFIRMED,
        self::STATUS_RESCHEDULED,
    ];

    public const SCHEDULE_EDITABLE_STATUSES = [
        self::STATUS_LEGACY_PENDING,
        self::STATUS_REQUESTED,
        self::STATUS_ASSIGNED,
        self::STATUS_PENDING_CONFIRMATION,
        self::STATUS_CONFIRMED,
        self::STATUS_RESCHEDULED,
    ];

    /**
     * Status transitions an assigned Agent is allowed to perform.
     */
    public const AGENT_STATUS_TRANSITIONS = [
        self::STATUS_LEGACY_PENDING => self::STATUS_CONFIRMED,
        self::STATUS_ASSIGNED => self::STATUS_CONFIRMED,
        self::STATUS_PENDING_CONFIRMATION => self::STATUS_CONFIRMED,
        self::STATUS_CONFIRMED => self::STATUS_IN_PROGRESS,
        self::STATUS_RESCHEDULED => self::STATUS_IN_PROGRESS,
        self::STATUS_IN_PROGRESS => self::STATUS_COMPLETED,
    ];

    protected $fillable = [
        'inquiry_id',
        'customer_id',
        'property_id',
        'appointment_type',
        'scheduled_at',
        'started_at',
        'duration_minutes',
        'status',
        'cancellation_previous_status',
        'cancellation_reason',
        'cancellation_requested_by',
        'cancelled_by',
        'cancelled_at',
        'location',
        'notes',
        'customer_message',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'scheduled_at' => 'datetime',
            'started_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public function inquiry(): BelongsTo
    {
        return $this->belongsTo(Inquiry::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class, 'property_id');
    }

    /**
     * Resolve the customer from the standalone column or the legacy inquiry.
     */
    public function customerForDisplay(): ?User
    {
        return $this->customer ?? $this->inquiry?->customer;
    }

    /**
     * Resolve the property from the standalone column or the legacy inquiry.
     */
    public function propertyForDisplay(): ?Property
    {
        return $this->property ?? $this->inquiry?->propertyListing?->property;
    }

    public function currentAgentAssignment(): AppointmentAssignment|PropertyAssignment|null
    {
        if ($this->property_id !== null) {
            return $this->property?->activeAssignment;
        }

        return $this->activeAssignment;
    }

    public function assignedAgent(): ?User
    {
        return $this->currentAgentAssignment()?->agent;
    }

    public function assignedAgentId(): ?int
    {
        $agentId = $this->currentAgentAssignment()?->agent_id;

        return $agentId !== null ? (int) $agentId : null;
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

    public function pendingCustomerRescheduleRequest(): HasOne
    {
        return $this->hasOne(AppointmentProposal::class)
            ->where('direction', AppointmentProposal::DIRECTION_CUSTOMER)
            ->where('status', AppointmentProposal::STATUS_PENDING)
            ->orderByDesc('id');
    }

    public function hasPendingCustomerRescheduleRequest(): bool
    {
        return in_array($this->status, [
            self::STATUS_CONFIRMED,
            self::STATUS_RESCHEDULED,
        ], true) && $this->pendingCustomerRescheduleRequest !== null;
    }

    public function displayStatusLabel(): string
    {
        return $this->hasPendingCustomerRescheduleRequest()
            ? 'Request Reschedule'
            : \Illuminate\Support\Str::headline($this->status ?: 'Unknown');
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

