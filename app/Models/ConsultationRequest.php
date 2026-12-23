<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;

class ConsultationRequest extends BaseModel
{
    use HasFactory;

    public const INTEREST_BUY = 'buy';
    public const INTEREST_RENT = 'rent';
    public const INTEREST_LIST_PROPERTY = 'list_property';
    public const INTEREST_GENERAL = 'general';

    public const STATUS_NEW = 'new';

    protected $fillable = [
        'name',
        'contact',
        'interest_type',
        'message',
        'status',
        'handled_by',
        'contacted_at',
    ];

    protected function casts(): array
    {
        return [
            'contacted_at' => 'datetime',
        ];
    }

    /**
     * @return array<int, string>
     */
    public static function interestTypes(): array
    {
        return [
            self::INTEREST_BUY,
            self::INTEREST_RENT,
            self::INTEREST_LIST_PROPERTY,
            self::INTEREST_GENERAL,
        ];
    }
}