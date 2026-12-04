<?php

namespace App\Http\Controllers;

use App\Services\PropertyService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class PropertyController extends Controller
{
    public function __construct(PropertyService $propertyService)
    {
        parent::__construct($propertyService);
    }

    public function approve(int $id): RedirectResponse
    {
        $property = $this->service->findById($id);

        $this->authorize('approve', $property);

        $this->service->approveProperty($id);

        return redirect()
            ->back()
            ->with('success', 'Property approved successfully.');
    }

    public function reject(Request $request, int $id): RedirectResponse
    {
        $property = $this->service->findById($id);

        $this->authorize('approve', $property);

        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:5000'],
        ]);

        $this->service->rejectProperty($id, $validated['reason']);

        return redirect()
            ->back()
            ->with('success', 'Property rejected successfully.');
    }

    public function createPage()
    {
        $this->authorize('create', \App\Models\Property::class);

        return view($this->getBladePath(), [
            'categoryDropdown' => \App\Models\PropertyCategory::where('is_active', true)
                ->orderBy('name')
                ->pluck('name', 'id'),

            'ownerDropdown' => \App\Models\PropertyOwner::orderBy('name')
                ->pluck('name', 'id'),

            'addressDropdown' => \App\Models\Address::orderBy('address_line')
                ->pluck('address_line', 'id'),
        ]);
    }


    public function editPage($id = null)
    {
        $id = $id ?? request()->route('id');

        abort_if($id === null, 404);

        $property = $this->fetchResource($id);

        abort_if(!$property, 404);

        $this->authorize('update', $property);

        return view($this->getBladePath(), [
            'data' => $property,

            'categoryDropdown' => \App\Models\PropertyCategory::where('is_active', true)
                ->orderBy('name')
                ->pluck('name', 'id'),

            'ownerDropdown' => \App\Models\PropertyOwner::orderBy('name')
                ->pluck('name', 'id'),

            'addressDropdown' => \App\Models\Address::orderBy('address_line')
                ->pluck('address_line', 'id'),
        ]);
    }


    public function assignPage(int $id)
    {
        abort_unless(
            \Illuminate\Support\Facades\Auth::check()
            && \Illuminate\Support\Facades\Auth::user()->hasRole('super-admin'),
            403
        );

        $property = $this->service->findById($id);

        $activeAssignment = $property->assignments()
            ->whereNull('unassigned_at')
            ->with('agent')
            ->first();

        return view('properties.assign', [
            'property' => $property,
            'agents' => $this->service->getAvailableAgents(),
            'activeAssignment' => $activeAssignment,
        ]);
    }

    public function assign(Request $request, int $id): RedirectResponse
    {
        abort_unless(
            \Illuminate\Support\Facades\Auth::check()
            && \Illuminate\Support\Facades\Auth::user()->hasRole('super-admin'),
            403
        );

        $validated = $request->validate([
            'agent_id' => ['required', 'integer', 'exists:users,id'],
        ]);

        $this->service->assignAgent($id, (int) $validated['agent_id']);

        return redirect()
            ->route('properties.index')
            ->with('success', 'Agent assigned successfully.');
    }

    public function unassign(int $id): RedirectResponse
    {
        abort_unless(
            \Illuminate\Support\Facades\Auth::check()
            && \Illuminate\Support\Facades\Auth::user()->hasRole('super-admin'),
            403
        );

        $this->service->unassignAgent($id);

        return redirect()
            ->route('properties.index')
            ->with('success', 'Agent unassigned successfully.');
    }


    public function image(int $id)
    {
        $property = \App\Models\Property::with('media')->findOrFail($id);

        $this->authorize('view', $property);

        $media = $property->media()
            ->orderByDesc('is_primary')
            ->orderBy('sort_order')
            ->first();

        abort_unless($media, 404);
        abort_unless($media->disk === 'private', 404);

        $disk = Storage::disk('private');

        abort_unless($disk->exists($media->file_path), 404);

        return response()->file(
            $disk->path($media->file_path),
            [
                'Content-Type' => $media->mime_type,
                'X-Content-Type-Options' => 'nosniff',
            ]
        );
    }

    public function store(Request $request)
    {
        $this->authorize('create', \App\Models\Property::class);

        return parent::store($request);
    }

    public function removeImage(int $id): RedirectResponse
    {
        $property = $this->service->findById($id);

        $this->authorize('update', $property);

        $this->service->removeImage($id);

        return redirect()
            ->route('properties.edit', $id)
            ->with('success', 'Property image removed successfully.');
    }

}
