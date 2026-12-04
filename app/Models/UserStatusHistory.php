<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserStatusHistory extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'user_status_history';

    protected $fillable = [
        'user_id',
        'changed_by',
        'old_status',
        'new_status',
        'change_source',
        'reason',
    ];

    protected function casts(): array
    {
        return [
            'old_status' => 'boolean',
            'new_status' => 'boolean',
            'created_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function changedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}
