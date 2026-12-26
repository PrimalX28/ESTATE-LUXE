<?php

namespace App\Http\Controllers\Web;

use App\Models\AgencySetting;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AgencyHomeBackgroundImageController
{
    public function __invoke(): StreamedResponse
    {
        $path = AgencySetting::query()->whereKey(1)->value('home_background_image_path');

        abort_unless(
            is_string($path) && str_starts_with($path, 'agency-home-background/'),
            404
        );

        $disk = Storage::disk('private');
        abort_unless($disk->exists($path), 404);

        $mimeType = $disk->mimeType($path);
        abort_unless(in_array($mimeType, ['image/jpeg', 'image/png', 'image/webp'], true), 404);

        $stream = $disk->readStream($path);
        abort_unless(is_resource($stream), 404);

        return response()->stream(static function () use ($stream): void {
            try {
                fpassthru($stream);
            } finally {
                if (is_resource($stream)) {
                    fclose($stream);
                }
            }
        }, 200, [
            'Content-Type' => $mimeType,
            'Cache-Control' => 'no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
