<?php

namespace App\Traits;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Auth;
use Throwable;

trait HasMedia
{
    /**
     * Save new media files.
     */
    public function saveMedia($model, $mediaData): void
    {
        $mediaData = is_array($mediaData) ? $mediaData : [$mediaData];

        foreach ($mediaData as $file) {
            if (! ($file instanceof UploadedFile)) {
                continue;
            }

            $originalName = $file->getClientOriginalName();
            $mimeType = $file->getMimeType() ?? 'application/octet-stream';
            $size = $file->getSize() ?? 0;
            $path = $file->store('uploads', 'private');

            try {
                $model->media()->create([
                    'file_path' => $path,
                    'disk' => 'private',
                    'original_name' => $originalName,
                    'mime_type' => $mimeType,
                    'file_size' => $size,
                    'uploaded_by' => Auth::id(),
                ]);
            } catch (Throwable $exception) {
                Storage::disk('private')->delete($path);
                throw $exception;
            }
        }
    }

    /**
     * Replace existing media with a new file.
     */
    public function updateMedia($model, UploadedFile $file): void
    {
        $mediaRecord = $model->media()->first();
        $previousPath = $mediaRecord?->file_path;
        $previousDisk = $mediaRecord?->disk;

        $originalName = $file->getClientOriginalName();
        $mimeType = $file->getMimeType() ?? 'application/octet-stream';
        $size = $file->getSize() ?? 0;
        $path = $file->store('uploads', 'private');

        try {
            $attributes = [
                'file_path' => $path,
                'disk' => 'private',
                'original_name' => $originalName,
                'mime_type' => $mimeType,
                'file_size' => $size,
                'uploaded_by' => Auth::id(),
            ];

            if ($mediaRecord) {
                $mediaRecord->update($attributes);
            } else {
                $model->media()->create($attributes);
            }
        } catch (Throwable $exception) {
            Storage::disk('private')->delete($path);
            throw $exception;
        }

        if ($previousPath && $previousDisk) {
            Storage::disk($previousDisk)->delete($previousPath);
        }
        
    }

    /**
     * Delete all media related to a model.
     */
    public function deleteMedia($model): void
    {
        $mediaRecords = $model->media()->get();

        foreach ($mediaRecords as $media) {
            Storage::disk($media->disk)->delete($media->file_path);
        }

        $model->media()->delete();
    }
}
