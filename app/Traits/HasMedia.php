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
     * @param array<int, UploadedFile> $mediaFiles
     * @return array<int, string>
     */
    protected function saveMediaBatch($model, array $mediaFiles, int $primaryIndex): array
    {
        $mediaFiles = array_values($mediaFiles);

        if ($mediaFiles === [] || $primaryIndex < 0 || $primaryIndex >= count($mediaFiles)) {
            throw new \InvalidArgumentException('The primary image index must reference an uploaded image.');
        }

        $storedPaths = [];

        try {
            foreach ($mediaFiles as $sortOrder => $file) {
                if (! $file instanceof UploadedFile) {
                    throw new \InvalidArgumentException('Every property image must be an uploaded file.');
                }

                $path = $file->store('uploads', 'private');
                if (! is_string($path) || $path === '') {
                    throw new \RuntimeException('Unable to store an uploaded property image.');
                }

                $storedPaths[] = $path;

                $model->media()->create([
                    'file_path' => $path,
                    'disk' => 'private',
                    'original_name' => $file->getClientOriginalName(),
                    'mime_type' => $file->getMimeType() ?? 'application/octet-stream',
                    'file_size' => $file->getSize() ?? 0,
                    'uploaded_by' => Auth::id(),
                    'is_primary' => $sortOrder === $primaryIndex,
                    'sort_order' => $sortOrder,
                ]);
            }
        } catch (Throwable $exception) {
            try {
                $this->deleteStoredMediaFiles($storedPaths);
            } catch (Throwable $cleanupException) {
                throw new \RuntimeException(
                    'Property image persistence failed: ' . $exception->getMessage()
                    . '; file cleanup failed: ' . $cleanupException->getMessage(),
                    0,
                    $cleanupException
                );
            }

            throw $exception;
        }

        return $storedPaths;
    }

    /**
     * Append property gallery images without changing existing media records.
     *
     * @param array<int, UploadedFile> $mediaFiles
     * @return array<int, string>
     */
    protected function appendMediaBatch(
        $model,
        array $mediaFiles,
        int $sortOrderOffset,
        bool $makeFirstPrimary
    ): array {
        $storedPaths = [];

        try {
            foreach (array_values($mediaFiles) as $index => $file) {
                if (! $file instanceof UploadedFile) {
                    throw new \InvalidArgumentException('Every property image must be an uploaded file.');
                }

                $path = $file->store('uploads', 'private');
                if (! is_string($path) || $path === '') {
                    throw new \RuntimeException('Unable to store an uploaded property image.');
                }

                $storedPaths[] = $path;

                $model->media()->create([
                    'file_path' => $path,
                    'disk' => 'private',
                    'original_name' => $file->getClientOriginalName(),
                    'mime_type' => $file->getMimeType() ?? 'application/octet-stream',
                    'file_size' => $file->getSize() ?? 0,
                    'uploaded_by' => Auth::id(),
                    'is_primary' => $index === 0 && $makeFirstPrimary,
                    'sort_order' => $sortOrderOffset + $index,
                ]);
            }
        } catch (Throwable $exception) {
            try {
                $this->deleteStoredMediaFiles($storedPaths);
            } catch (Throwable $cleanupException) {
                throw new \RuntimeException(
                    'Property image persistence failed: '.$exception->getMessage()
                    .'; file cleanup failed: '.$cleanupException->getMessage(),
                    0,
                    $cleanupException
                );
            }

            throw $exception;
        }

        return $storedPaths;
    }

    /**
     * @param array<int, string> $paths
     */
    protected function deleteStoredMediaFiles(array $paths): void
    {
        $disk = Storage::disk('private');
        $failedPaths = [];
        $cleanupException = null;

        foreach ($paths as $path) {
            try {
                if ($disk->exists($path) && ! $disk->delete($path)) {
                    $failedPaths[] = $path;
                }
            } catch (Throwable $exception) {
                $failedPaths[] = $path;
                $cleanupException ??= $exception;
            }
        }

        if ($failedPaths !== []) {
            throw new \RuntimeException(
                'Unable to clean up property image files: ' . implode(', ', $failedPaths),
                0,
                $cleanupException
            );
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
