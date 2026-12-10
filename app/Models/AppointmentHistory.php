<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AppointmentHistory extends BaseModel
{
    protected $table = 'appointment_history';

    public $timestamps = false;

    protected $fillable = [
        'appointment_id',
        'changed_by',
        'previous_status',
        'new_status',
        'previous_scheduled_at',
        'new_scheduled_at',
        'remarks',
    ];

    protected function casts(): array
    {
        return [
            'previous_scheduled_at' => 'datetime',
            'new_scheduled_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    public function appointment(): BelongsTo
    {
        return $this->belongsTo(Appointment::class);
    }

    public function changedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}
