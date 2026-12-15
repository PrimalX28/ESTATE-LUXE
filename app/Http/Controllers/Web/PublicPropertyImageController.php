<?php

namespace App\Http\Controllers\Web;

use App\Models\Media;
use App\Services\PropertyService;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PublicPropertyImageController
{
    public function __construct(
        private readonly PropertyService $propertyService
    ) {
    }

    public function show(int $property, int $media): StreamedResponse
    {
        $record = $this->propertyService->findPubliclyEligibleProperty($property);

        abort_if($record === null, 404);

        $image = $record->media()
            ->whereKey($media)
            ->where('disk', 'private')
            ->whereIn('mime_type', Media::IMAGE_MIME_TYPES)
            ->first(['id', 'disk', 'file_path', 'mime_type']);

        abort_if($image === null, 404);

        $disk = Storage::disk('private');

        abort_unless($disk->exists($image->file_path), 404);

        $stream = $disk->readStream($image->file_path);

        abort_unless(is_resource($stream), 404);

        return response()->stream(function () use ($stream): void {
            try {
                fpassthru($stream);
            } finally {
                if (is_resource($stream)) {
                    fclose($stream);
                }
            }
        }, 200, [
            'Content-Type' => $image->mime_type,
            'Cache-Control' => 'no-store, private',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
