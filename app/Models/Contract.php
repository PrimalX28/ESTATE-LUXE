<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Contract extends BaseModel
{
    protected $fillable = [
        'deal_id',
        'contract_number',
        'contract_type',
        'document_path',
        'status',
        'version_number',
        'amends_contract_id',
        'cancellation_reason',
        'start_date',
        'end_date',
        'signed_at',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'signed_at' => 'datetime',
        ];
    }

    public function deal(): BelongsTo
    {
        return $this->belongsTo(Deal::class);
    }
}
