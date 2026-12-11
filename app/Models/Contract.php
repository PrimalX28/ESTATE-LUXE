<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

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

    public function amendsContract(): BelongsTo
    {
        return $this->belongsTo(self::class, 'amends_contract_id');
    }

    public function amendments(): HasMany
    {
        return $this->hasMany(self::class, 'amends_contract_id')
            ->orderBy('version_number')
            ->orderBy('id');
    }

    public function signatures(): HasMany
    {
        return $this->hasMany(ContractSignature::class)
            ->orderBy('signed_at')
            ->orderBy('id');
    }
}
