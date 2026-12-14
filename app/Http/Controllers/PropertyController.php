<?php

namespace App\Http\Controllers;

use App\Models\Property;
use App\Models\Role;
use App\Models\PropertyCategory;
use App\Models\AgencySetting;
use App\Models\Media;
use App\Models\User;
use App\Services\PropertyService;
use App\Support\AdminDashboardAccess;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class PropertyController extends Controller
{
    public function __construct(PropertyService $propertyService)
    {
        parent::__construct($propertyService);
    }

    public function approve(Request $request, int $id): RedirectResponse
    {
        $property = $this->service->findById($id);

        $this->authorize('approve', $property);

        $validated = $request->validate([
            'reason' => ['nullable', 'string', 'max:5000'],
        ]);

        $this->service->approveProperty($id, $validated['reason'] ?? null);

        return redirect()
            ->route('role.property-management', ['roleSlug' => 'admin'])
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
            ->route('role.property-management', ['roleSlug' => 'admin'])
            ->with('success', 'Property rejected successfully.');
    }

    public function createPage()
    {
        $this->authorize('create', \App\Models\Property::class);

        return view($this->getBladePath(), [
            'defaultCurrency' => AgencySetting::singleton()?->currency ?? 'MMK',
            'categoryDropdown' => \App\Models\PropertyCategory::where('is_active', true)
                ->orderBy('name')
                ->pluck('name', 'id'),

            'ownerDropdown' => \App\Models\PropertyOwner::orderBy('name')
                ->pluck('name', 'id'),

            'addressDropdown' => \App\Models\Address::orderBy('address_line')
                ->pluck('address_line', 'id'),
        ]);
    }

    public function adminAddPropertyPage(Request $request)
    {
        abort_unless(
            $request->user() instanceof User
            && AdminDashboardAccess::hasActiveRole($request->user(), 'Admin'),
            403
        );

        return view('admin.admin_add_property_page', [
            'defaultCurrency' => AgencySetting::singleton()?->currency ?? 'MMK',
            'categoryDropdown' => \App\Models\PropertyCategory::where('is_active', true)
                ->orderBy('name')
                ->pluck('name', 'id'),

            'ownerDropdown' => \App\Models\PropertyOwner::orderBy('name')
                ->pluck('name', 'id'),

            'addressDropdown' => \App\Models\Address::whereNotNull('ward_id')
                ->orderBy('address_line')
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
        $user = \Illuminate\Support\Facades\Auth::user();
        abort_unless(
            $user instanceof User
            && AdminDashboardAccess::hasActiveRole($user, 'Admin'),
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
        $user = $request->user();
        abort_unless(
            $user instanceof User
            && AdminDashboardAccess::hasActiveRole($user, 'Admin'),
            403
        );

        $validated = $request->validate([
            'agent_id' => ['required', 'integer', 'exists:users,id'],
        ]);

        $this->service->assignAgent($id, (int) $validated['agent_id']);

        return redirect()
            ->route('role.property-management', ['roleSlug' => 'admin'])
            ->with('success', 'Agent assigned successfully.');
    }

    public function unassign(int $id): RedirectResponse
    {
        $user = \Illuminate\Support\Facades\Auth::user();
        abort_unless(
            $user instanceof User
            && AdminDashboardAccess::hasActiveRole($user, 'Admin'),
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
            ->whereIn('mime_type', Media::IMAGE_MIME_TYPES)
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

        $response = parent::store($request);

        if (! $this->isApiRequest() && $response instanceof RedirectResponse) {
            $response->setTargetUrl(route('role.property-management'));
        }

        return $response;
    }

    public function update(Request $request)
    {
        $response = parent::update($request);
        $user = $request->user();

        if (
            ! $this->isApiRequest()
            && $response instanceof RedirectResponse
            && $user instanceof User
            && AdminDashboardAccess::hasActiveRole($user, 'Admin')
        ) {
            $response->setTargetUrl(route('role.property-management', ['roleSlug' => 'admin']));
        }

        return $response;
    }

    public function destroy($id = null)
    {
        $response = parent::destroy($id);
        $user = request()->user();

        if (
            ! $this->isApiRequest()
            && $response instanceof RedirectResponse
            && $user instanceof User
            && AdminDashboardAccess::hasActiveRole($user, 'Admin')
        ) {
            $response->setTargetUrl(route('role.property-management', ['roleSlug' => 'admin']));
        }

        return $response;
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

    public function management(Request $request)
    {
        $this->authorize('viewAny', Property::class);

        $activeRole = $request->attributes->get('activeRole');

        if (! $activeRole instanceof Role) {
            $activeRole = AdminDashboardAccess::activeRole($request->user());
        }

        $role = $activeRole?->name ?? 'guest';
        $statistics = $this->service->getManagementStatisticsByRole($role);

        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'approval_status' => ['nullable', 'string', Rule::in([
                'ALL',
                'Approved',
                'Pending Approval',
                'Rejected',
            ])],
            'listing_status' => ['nullable', 'string', Rule::in([
                'ALL',
                'Available',
                'Reserved',
                'Sold',
                'Rented',
                'SOLD_OR_RENTED',
            ])],
            'category_id' => ['nullable', 'integer', 'exists:property_categories,id'],
            'purpose' => ['nullable', 'string', 'max:30'],
            'agent_id' => ['nullable', 'string', 'max:20'],
            'per_page' => ['nullable', 'integer', Rule::in([8, 12, 20])],
        ]);
        $filters['per_page'] ??= 8;

        $approvalStatus = $filters['approval_status'] ?? 'ALL';
        if ($approvalStatus === 'Pending Approval') {
            $filters['approval_status'] = 'pending';
        } elseif ($approvalStatus !== 'ALL') {
            $filters['approval_status'] = strtolower($approvalStatus);
        }

        $perPage = (int) $filters['per_page'];
        $properties = $this->service->getPaginatedPropertiesByRole(
            $role,
            $filters,
            $perPage
        );

        $properties->getCollection()->load([
            'category:id,name',
            'owner:id,name',
            'address:id,address_line',
            'creator:id,name',
            'listings',
            'approvalHistories.reviewer:id,name',
            'media',
        ]);

        $propertyRecords = $properties->getCollection()->map(function (Property $property) {
            $activeAssignment = $property->assignments->first();
            $latestApprovalHistory = $property->approvalHistories->sortByDesc('id')->first();

            $approvalStatus = match ($property->approval_status) {
                'approved' => 'Approved',
                'rejected' => 'Rejected',
                default => 'Pending Approval',
            };

            $listings = $property->listings
                ->map(fn ($listing) => [
                    'id' => $listing->id,
                    'purpose' => $listing->purpose,
                    'price' => (float) $listing->price,
                    'currency' => $listing->currency,
                    'listing_status' => $listing->listing_status,
                    'published_at' => $listing->published_at?->toDateTimeString(),
                ])
                ->values();

            $auditTrail = $property->approvalHistories
                ->sortByDesc('id')
                ->map(fn ($history) => [
                    'event' => $history->new_status
                        ? 'Property ' . ucfirst($history->new_status)
                        : 'Property Review',
                    'actor' => $history->reviewer?->name ?? '',
                    'time' => optional($history->created_at)->format('Y-m-d H:i'),
                    'note' => $history->remarks,
                ])
                ->values();

            return [
                'id' => $property->id,
                'code' => $property->property_code,
                'title' => $property->title,
                'address' => $property->address?->address_line ?? '',
                'category' => $property->category?->name ?? '',
                'listings' => $listings,
                'beds' => $property->bedrooms,
                'baths' => $property->bathrooms !== null
                    ? (float) $property->bathrooms
                    : null,
                'sqft' => $property->area !== null
                    ? (float) $property->area
                    : null,
                'area_unit' => $property->area_unit,
                'owner' => $property->owner?->name ?? '',
                'assigned_agent' => $activeAssignment?->agent?->name,
                'approval_status' => $approvalStatus,
                'submitted_by' => $property->creator?->name ?? '',
                'approved_by' => $latestApprovalHistory?->reviewer?->name,
                'updated_at' => optional($property->updated_at)->toDateTimeString(),
                'thumbnail' => $property->media->isNotEmpty()
                    ? route('properties.image', $property->id)
                    : null,
                'audit_trail' => $auditTrail,
            ];
        })->values();

        return view('admin.property_management', [
            'propertyRecords' => $propertyRecords,
            'properties' => $properties,
            'statistics' => $statistics,
            'filters' => [
                'search' => $filters['search'] ?? '',
                'approval_status' => $request->input('approval_status', 'ALL'),
                'listing_status' => $filters['listing_status'] ?? 'ALL',
                'category_id' => $filters['category_id'] ?? null,
                'purpose' => $filters['purpose'] ?? 'ALL',
                'agent_id' => $filters['agent_id'] ?? 'ALL',
                'per_page' => $perPage,
            ],
            'categoryDropdown' => PropertyCategory::where('is_active', true)
                ->orderBy('name')
                ->get(['id', 'name']),
            'agentDropdown' => User::role('Agent')
                ->orderBy('name')
                ->get(['id', 'name']),
        ]);
    }

}
