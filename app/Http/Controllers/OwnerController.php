<?php

namespace App\Http\Controllers;

use App\Http\Requests\OwnerManagementRequest;
use App\Models\Media;
use App\Models\PropertyOwner;
use App\Services\OwnerService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Controller as BaseController;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Illuminate\View\View;

class OwnerController extends BaseController
{
    use AuthorizesRequests;

    public function __construct(private OwnerService $ownerService)
    {
    }

    public function index(string $roleSlug): View
    {
        $this->authorize('viewAny', PropertyOwner::class);

        return view('owners.index', [
            'owners' => $this->ownerService->getPaginatedOwners(),
        ]);
    }

    public function image(string $roleSlug, PropertyOwner $owner): StreamedResponse
    {
        $this->authorize('viewAny', PropertyOwner::class);

        $media = $owner->media()
            ->where('disk', 'private')
            ->whereIn('mime_type', Media::IMAGE_MIME_TYPES)
            ->orderByDesc('is_primary')
            ->orderBy('id')
            ->first();

        abort_unless($media !== null, 404);

        $disk = Storage::disk('private');
        abort_unless($disk->exists($media->file_path), 404);

        $stream = $disk->readStream($media->file_path);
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
            'Content-Type' => $media->mime_type,
            'Cache-Control' => 'no-store, private',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function create(string $roleSlug): View
    {
        $this->authorize('create', PropertyOwner::class);

        return view('owners.create');
    }

    public function store(OwnerManagementRequest $request): RedirectResponse
    {
        $this->ownerService->create($request->validated());

        return redirect()
            ->route('role.owners.index')
            ->with('success', 'Owner created successfully.');
    }

    public function edit(string $roleSlug, PropertyOwner $owner): View
    {
        $this->authorize('update', $owner);

        return view('owners.edit', compact('owner'));
    }

    public function update(
        OwnerManagementRequest $request,
        string $roleSlug,
        PropertyOwner $owner
    ): RedirectResponse {
        $this->ownerService->update($owner->getKey(), $request->validated());

        return redirect()
            ->route('role.owners.index')
            ->with('success', 'Owner updated successfully.');
    }

    public function destroy(string $roleSlug, PropertyOwner $owner): RedirectResponse
    {
        $this->authorize('delete', $owner);
        $this->ownerService->deleteOwner($owner);

        return redirect()
            ->route('role.owners.index')
            ->with('success', 'Owner deleted successfully.');
    }
}
