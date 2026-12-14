<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Media extends BaseModel
{
    use HasFactory;

    /**
     * Raster image types accepted by the property upload workflow and safe to
     * expose through the customer-facing image endpoint.
     *
     * @var array<int, string>
     */
    public const IMAGE_MIME_TYPES = [
        'image/jpeg',
        'image/png',
        'image/webp',
    ];

    protected $table = 'media';

    protected $fillable = [
        'mediable_type',
        'mediable_id',
        'collection_name',
        'disk',
        'file_path',
        'original_name',
        'mime_type',
        'file_size',
        'alt_text',
        'width',
        'height',
        'is_primary',
        'sort_order',
        'uploaded_by',
    ];

    protected function casts(): array
    {
        return [
            'file_size' => 'integer',
            'width' => 'integer',
            'height' => 'integer',
            'is_primary' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function mediable(): MorphTo
    {
        return $this->morphTo();
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
