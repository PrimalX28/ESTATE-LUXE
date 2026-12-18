<?php

namespace App\Http\Controllers\Web;

use App\Models\Media;
use App\Models\User;
use App\Support\CustomerRole;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PublicAgentImageController
{
    public function show(int $agent, int $media): StreamedResponse
    {
        $agentUser = User::query()
            ->whereKey($agent)
            ->where('is_active', true)
            ->whereHas('roles', static function ($roles): void {
                $roles
                    ->where('roles.guard_name', 'web')
                    ->where('roles.name', 'Agent');
            })
            ->whereDoesntHave('roles', static function ($roles): void {
                $roles
                    ->where('roles.guard_name', 'web')
                    ->whereIn('roles.name', ['Admin', CustomerRole::NAME]);
            })
            ->first(['users.id']);

        abort_if($agentUser === null, 404);

        $image = $agentUser->media()
            ->where('disk', 'private')
            ->whereIn('mime_type', Media::IMAGE_MIME_TYPES)
            ->orderBy('id')
            ->first(['id', 'disk', 'file_path', 'mime_type']);

        abort_if($image === null || (int) $image->id !== $media, 404);

        $disk = Storage::disk('private');

        abort_unless($disk->exists($image->file_path), 404);

        $stream = $disk->readStream($image->file_path);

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
            'Content-Type' => $image->mime_type,
            'Cache-Control' => 'no-store, private',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
