<?php

namespace App\Http\Controllers;

use App\Models\Property;
use App\Models\Role;
use App\Models\PropertyCategory;
use App\Models\PropertyType;
use App\Models\AgencySetting;
use App\Models\Address;
use App\Models\Country;
use App\Models\Feature;
use App\Models\Media;
use App\Models\User;
use App\Services\PropertyService;
use App\Support\AdminDashboardAccess;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PropertyController extends Controller
{
    public function __construct(PropertyService $propertyService)
    {
        parent::__construct($propertyService);
    }

    public function show($id)
    {
        if ($this->isApiRequest()) {
            return parent::show($id);
        }

        $property = $this->fetchResource($id);
        $this->authorize('view', $property);
        $property->load([
            'propertyType:id,name',
            'features:id,name',
            'listings' => static fn ($query) => $query->orderByDesc('id'),
            'activeAssignment.agent:id,name,email,phone',
            'media' => static function ($query): void {
                $query
                    ->where('disk', 'private')
                    ->whereIn('mime_type', Media::IMAGE_MIME_TYPES)
                    ->orderByDesc('is_primary')
                    ->orderBy('sort_order')
                    ->orderBy('id');
            },
        ]);

        return view($this->getBladePath(), ['data' => $property]);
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

        $request = request();
        $user = $request->user();
        if ($user instanceof User && AdminDashboardAccess::hasActiveRole($user, 'Agent')) {
            return $this->adminAddPropertyPage($request);
        }

        return view($this->getBladePath(), [
            'defaultCurrency' => AgencySetting::singleton()?->currency ?? 'MMK',
            'categoryDropdown' => \App\Models\PropertyCategory::where('is_active', true)
                ->orderBy('name')
                ->pluck('name', 'id'),
            'propertyTypeDropdown' => PropertyType::query()
                ->where('is_active', true)
                ->whereHas('category', static fn ($query) => $query->where('is_active', true))
                ->orderBy('name')
                ->get(['id', 'property_category_id', 'name']),

            'ownerDropdown' => \App\Models\PropertyOwner::orderBy('name')
                ->pluck('name', 'id'),

            'addressDropdown' => \App\Models\Address::orderBy('address_line')
                ->pluck('address_line', 'id'),
        ]);
    }

    public function adminAddPropertyPage(Request $request)
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);
        $this->authorize('create', Property::class);

        $activeRole = $request->attributes->get('activeRole');
        abort_unless($activeRole instanceof Role, 403);

        $isAdmin = AdminDashboardAccess::hasActiveRole($user, 'Admin');
        $isAgentCreation = AdminDashboardAccess::hasActiveRole($user, 'Agent');

        return view('admin.admin_add_property_page', [
            'roleSlug' => AdminDashboardAccess::slugFor($activeRole),
            'isAgentCreation' => $isAgentCreation,
            'assignedAgent' => $isAgentCreation ? $user : null,
            'defaultCurrency' => AgencySetting::singleton()?->currency ?? 'MMK',
            'categoryDropdown' => \App\Models\PropertyCategory::where('is_active', true)
                ->orderBy('name')
                ->pluck('name', 'id'),
            'propertyTypeDropdown' => PropertyType::query()
                ->where('is_active', true)
                ->whereHas('category', static fn ($query) => $query->where('is_active', true))
                ->orderBy('name')
                ->get(['id', 'property_category_id', 'name']),

            'ownerDropdown' => \App\Models\PropertyOwner::orderBy('name')
                ->pluck('name', 'id'),

            'agentDropdown' => $isAdmin ? $this->service->getAvailableAgents()
                ->map(static fn (User $agent): array => [
                    'id' => (string) $agent->getKey(),
                    'name' => $agent->name,
                    'meta' => $agent->email,
                ])
                ->values()
                ->all() : [],

            'countries' => Country::query()
                ->orderBy('name')
                ->get(['id', 'name']),
            'features' => Feature::query()
                ->where('is_active', true)
                ->orderBy('name')
                ->get(['id', 'name']),
        ]);
    }


    public function editPage($id = null)
    {
        $id = $id ?? request()->route('id');

        abort_if($id === null, 404);

        $property = $this->fetchResource($id);

        abort_if(!$property, 404);

        $this->authorize('update', $property);

        $user = request()->user();
        $canAddInlineAddress = $user instanceof User
            && AdminDashboardAccess::hasActiveRole($user, 'Admin');

        $currentAddress = \App\Models\Address::query()
            ->with('ward.township.district.stateRegion.country')
            ->find($property->address_id);

        $propertyImages = $property->media()
            ->whereIn('mime_type', Media::IMAGE_MIME_TYPES)
            ->where('disk', 'private')
            ->where('collection_name', 'default')
            ->where('file_path', 'like', 'uploads/%')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $propertyListingsQuery = $property->listings()->orderBy('id');
        $selectedListingId = request()->query('listing_id');
        if ($selectedListingId !== null) {
            $selectedListingId = filter_var($selectedListingId, FILTER_VALIDATE_INT, [
                'options' => ['min_range' => 1],
            ]);
            abort_if($selectedListingId === false, 404);
            $propertyListingsQuery->whereKey($selectedListingId);
        }

        $propertyListings = $propertyListingsQuery->get();
        abort_if($selectedListingId !== null && $propertyListings->isEmpty(), 404);

        $addressDropdownQuery = Address::query()->orderBy('address_line');
        if (! $canAddInlineAddress && $user instanceof User) {
            $addressDropdownQuery->whereIn(
                'id',
                Property::query()
                    ->whereHas('assignments', fn ($query) => $query
                        ->where('agent_id', $user->getKey())
                        ->whereNull('unassigned_at'))
                    ->select('address_id')
            );
        }

        return view($this->getBladePath(), [
            'data' => $property,
            'propertyImages' => $propertyImages,
            'propertyListings' => $propertyListings,
            'selectedListingId' => $selectedListingId,
            'currentAddress' => $currentAddress,
            'canAddInlineAddress' => $canAddInlineAddress,
            'countries' => $canAddInlineAddress
                ? Country::query()->orderBy('name')->get(['id', 'name'])
                : collect(),

            'categoryDropdown' => \App\Models\PropertyCategory::where('is_active', true)
                ->orderBy('name')
                ->pluck('name', 'id'),
            'propertyTypeDropdown' => PropertyType::query()
                ->where('is_active', true)
                ->whereHas('category', static fn ($query) => $query->where('is_active', true))
                ->orderBy('name')
                ->get(['id', 'property_category_id', 'name']),
            'features' => Feature::query()
                ->where('is_active', true)
                ->orderBy('name')
                ->get(['id', 'name']),
            'selectedFeatureIds' => $property->features()
                ->pluck('features.id')
                ->map(static fn ($featureId): string => (string) $featureId)
                ->all(),

            'ownerDropdown' => \App\Models\PropertyOwner::orderBy('name')
                ->pluck('name', 'id'),

            'addressDropdown' => $addressDropdownQuery->pluck('address_line', 'id'),
        ]);
    }

    public function storeCategory(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless(
            $user instanceof User
            && AdminDashboardAccess::hasActiveRole($user, 'Admin'),
            403
        );

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:property_categories,name'],
            'description' => ['nullable', 'string', 'max:5000'],
        ]);

        $slug = Str::slug($validated['name']);

        if ($slug === '') {
            throw ValidationException::withMessages([
                'name' => 'Enter a category name containing letters or numbers.',
            ]);
        }

        if (PropertyCategory::query()->where('slug', $slug)->exists()) {
            throw ValidationException::withMessages([
                'name' => 'A property category with a similar name already exists.',
            ]);
        }

        PropertyCategory::query()->create([
            'name' => $validated['name'],
            'slug' => $slug,
            'description' => $validated['description'] ?? null,
            'is_active' => true,
        ]);

        return back()->with('success', 'Property category created.');
    }

    public function categoryManagement(Request $request)
    {
        $user = $request->user();
        abort_unless(
            $user instanceof User
            && AdminDashboardAccess::hasActiveRole($user, 'Admin'),
            403
        );

        $categories = PropertyCategory::query()
            ->withCount(['properties', 'propertyTypes'])
            ->orderBy('name')
            ->get();

        return view('admin.property_categories', compact('categories'));
    }

    public function updateCategory(Request $request, string $roleSlug, string $categoryId): RedirectResponse
    {
        $user = $request->user();
        abort_unless(
            $user instanceof User
            && AdminDashboardAccess::hasActiveRole($user, 'Admin'),
            403
        );

        $category = PropertyCategory::query()->findOrFail($categoryId);
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('property_categories', 'name')->ignore($category->id)],
            'description' => ['nullable', 'string', 'max:5000'],
        ]);

        $slug = Str::slug($validated['name']);
        if ($slug === '') {
            throw ValidationException::withMessages([
                'name' => 'Enter a category name containing letters or numbers.',
            ]);
        }
        if (PropertyCategory::query()->where('slug', $slug)->where('id', '!=', $category->id)->exists()) {
            throw ValidationException::withMessages([
                'name' => 'A property category with a similar name already exists.',
            ]);
        }

        $category->update([
            'name' => $validated['name'],
            'slug' => $slug,
            'description' => $validated['description'] ?? null,
        ]);

        return back()->with('success', 'Property category updated.');
    }

    public function toggleCategory(Request $request, string $roleSlug, string $categoryId): RedirectResponse
    {
        $user = $request->user();
        abort_unless(
            $user instanceof User
            && AdminDashboardAccess::hasActiveRole($user, 'Admin'),
            403
        );

        $category = PropertyCategory::query()->findOrFail($categoryId);
        $category->update(['is_active' => ! $category->is_active]);

        return back()->with('success', $category->is_active
            ? 'Property category activated.'
            : 'Property category deactivated.');
    }

    public function storeFeature(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless(
            $user instanceof User
            && AdminDashboardAccess::hasActiveRole($user, 'Admin'),
            403
        );

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:features,name'],
            'description' => ['nullable', 'string', 'max:5000'],
        ]);

        Feature::query()->create([
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'is_active' => true,
        ]);

        return back()->with('success', 'Property feature created.');
    }

    public function featureManagement(Request $request)
    {
        $user = $request->user();
        abort_unless(
            $user instanceof User
            && AdminDashboardAccess::hasActiveRole($user, 'Admin'),
            403
        );

        $features = Feature::query()
            ->withCount('properties')
            ->orderBy('name')
            ->get();

        return view('admin.property_features', compact('features'));
    }

    public function updateFeature(Request $request, string $roleSlug, string $featureId): RedirectResponse
    {
        $user = $request->user();
        abort_unless(
            $user instanceof User
            && AdminDashboardAccess::hasActiveRole($user, 'Admin'),
            403
        );

        $feature = Feature::query()->findOrFail($featureId);
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('features', 'name')->ignore($feature->id)],
            'description' => ['nullable', 'string', 'max:5000'],
        ]);

        $feature->update($validated);

        return back()->with('success', 'Property feature updated.');
    }

    public function toggleFeature(Request $request, string $roleSlug, string $featureId): RedirectResponse
    {
        $user = $request->user();
        abort_unless(
            $user instanceof User
            && AdminDashboardAccess::hasActiveRole($user, 'Admin'),
            403
        );

        $feature = Feature::query()->findOrFail($featureId);
        $feature->update(['is_active' => ! $feature->is_active]);

        return back()->with('success', $feature->is_active
            ? 'Property feature activated.'
            : 'Property feature deactivated.');
    }

    public function storeType(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless(
            $user instanceof User
            && AdminDashboardAccess::hasActiveRole($user, 'Admin'),
            403
        );

        $validated = $request->validate([
            'property_type_category_id' => [
                'required',
                'integer',
                Rule::exists('property_categories', 'id')->where('is_active', true),
            ],
            'property_type_name' => ['required', 'string', 'max:100'],
            'property_type_description' => ['nullable', 'string', 'max:5000'],
        ]);

        $slug = Str::slug($validated['property_type_name']);

        if ($slug === '') {
            throw ValidationException::withMessages([
                'property_type_name' => 'Enter a property type containing letters or numbers.',
            ]);
        }

        $duplicateType = PropertyType::query()
            ->where('property_category_id', $validated['property_type_category_id'])
            ->where(function ($query) use ($validated, $slug): void {
                $query
                    ->where('slug', $slug)
                    ->orWhere('name', $validated['property_type_name']);
            })
            ->exists();

        if ($duplicateType) {
            throw ValidationException::withMessages([
                'property_type_name' => 'A property type with a similar name already exists in this category.',
            ]);
        }

        PropertyType::query()->create([
            'property_category_id' => $validated['property_type_category_id'],
            'name' => $validated['property_type_name'],
            'slug' => $slug,
            'description' => $validated['property_type_description'] ?? null,
            'is_active' => true,
        ]);

        return back()->with('success', 'Property type created.');
    }

    public function typeManagement(Request $request)
    {
        $user = $request->user();
        abort_unless(
            $user instanceof User
            && AdminDashboardAccess::hasActiveRole($user, 'Admin'),
            403
        );

        $types = PropertyType::query()
            ->with('category:id,name')
            ->withCount('properties')
            ->orderBy('name')
            ->get();
        $categories = PropertyCategory::query()->orderBy('name')->get(['id', 'name', 'is_active']);
        $activeCategories = $categories->where('is_active', true)->values();

        return view('admin.property_types', compact('types', 'categories', 'activeCategories'));
    }

    public function updateType(Request $request, string $roleSlug, string $typeId): RedirectResponse
    {
        $user = $request->user();
        abort_unless(
            $user instanceof User
            && AdminDashboardAccess::hasActiveRole($user, 'Admin'),
            403
        );

        $type = PropertyType::query()->findOrFail($typeId);
        $validated = $request->validate([
            'property_category_id' => [
                'required',
                'integer',
                Rule::exists('property_categories', 'id')->where(function ($query) use ($type): void {
                    $query->where('is_active', true)->orWhere('id', $type->property_category_id);
                }),
            ],
            'name' => [
                'required', 'string', 'max:100',
                Rule::unique('property_types', 'name')
                    ->where('property_category_id', $request->input('property_category_id'))
                    ->ignore($type->id),
            ],
            'description' => ['nullable', 'string', 'max:5000'],
        ]);

        $slug = Str::slug($validated['name']);
        if ($slug === '') {
            throw ValidationException::withMessages([
                'name' => 'Enter a property type containing letters or numbers.',
            ]);
        }
        if (PropertyType::query()
            ->where('property_category_id', $validated['property_category_id'])
            ->where('slug', $slug)
            ->where('id', '!=', $type->id)
            ->exists()) {
            throw ValidationException::withMessages([
                'name' => 'A property type with a similar name already exists in this category.',
            ]);
        }

        $type->update([
            'property_category_id' => $validated['property_category_id'],
            'name' => $validated['name'],
            'slug' => $slug,
            'description' => $validated['description'] ?? null,
        ]);

        return back()->with('success', 'Property type updated.');
    }

    public function toggleType(Request $request, string $roleSlug, string $typeId): RedirectResponse
    {
        $user = $request->user();
        abort_unless(
            $user instanceof User
            && AdminDashboardAccess::hasActiveRole($user, 'Admin'),
            403
        );

        $type = PropertyType::query()->findOrFail($typeId);
        $type->update(['is_active' => ! $type->is_active]);

        return back()->with('success', $type->is_active
            ? 'Property type activated.'
            : 'Property type deactivated.');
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
            ->route('role.property-management', ['roleSlug' => 'admin'])
            ->with('success', 'Agent unassigned successfully.');
    }


    public function image(Request $request, int $id)
    {
        $property = \App\Models\Property::with('media')->findOrFail($id);

        $this->authorize('view', $property);

        $mediaQuery = $property->media()
            ->whereIn('mime_type', Media::IMAGE_MIME_TYPES);

        $requestedMediaId = $request->query('media');

        if ($requestedMediaId !== null) {
            abort_unless(filter_var($requestedMediaId, FILTER_VALIDATE_INT) !== false, 404);
            $mediaQuery->whereKey((int) $requestedMediaId);
        } else {
            $mediaQuery->orderByDesc('is_primary')
                ->orderBy('sort_order')
                ->orderBy('id');
        }

        $media = $mediaQuery->first();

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

    public function setPrimaryImage(int $id, int $media): RedirectResponse
    {
        $property = $this->service->findById($id);

        $this->authorize('update', $property);

        try {
            $changed = $this->service->setPrimaryImage($id, $media);
        } catch (ModelNotFoundException) {
            return redirect()
                ->route('properties.edit', ['id' => $id])
                ->with('error', 'That image is not available in this property gallery.');
        } catch (\RuntimeException) {
            return redirect()
                ->route('properties.edit', ['id' => $id])
                ->with('error', 'The primary image change could not be confirmed. Please try again.');
        }

        if (! $changed) {
            return redirect()
                ->route('properties.edit', ['id' => $id])
                ->with('error', 'That image is already the primary image.');
        }

        $primaryWasPersisted = $property->media()
            ->whereKey($media)
            ->where('is_primary', true)
            ->where('disk', 'private')
            ->exists();

        if (! $primaryWasPersisted) {
            return redirect()
                ->route('properties.edit', ['id' => $id])
                ->with('error', 'The primary image change could not be confirmed. Please try again.');
        }

        return redirect()
            ->route('properties.edit', ['id' => $id])
            ->with('success', 'Primary property image updated.');
    }

    public function destroyGalleryImage(int $id, int $media): RedirectResponse
    {
        $property = $this->service->findById($id);
        $this->authorize('update', $property);

        try {
            $deleted = $this->service->deleteGalleryImage($id, $media);
        } catch (ModelNotFoundException) {
            return redirect()
                ->route('properties.edit', ['id' => $id])
                ->with('error', 'That image is not available in this property gallery.');
        } catch (\Illuminate\Auth\Access\AuthorizationException $exception) {
            throw $exception;
        } catch (\Throwable $exception) {
            report($exception);

            return redirect()
                ->route('properties.edit', ['id' => $id])
                ->with('error', 'The image could not be deleted safely. Please try again.');
        }

        if (! $deleted) {
            return redirect()
                ->route('properties.edit', ['id' => $id])
                ->with('error', 'The image deletion could not be confirmed. Please try again.');
        }

        return redirect()
            ->route('properties.edit', ['id' => $id])
            ->with('success', 'Property gallery image deleted.');
    }

    public function reorderGalleryImages(Request $request, int $id): RedirectResponse
    {
        $property = $this->service->findById($id);
        $this->authorize('update', $property);

        $validated = $request->validate([
            'media_ids' => ['nullable', 'array', 'min:1'],
            'media_ids.*' => ['required', 'integer', 'min:1', 'distinct'],
            'positions' => ['nullable', 'array', 'min:1'],
            'positions.*' => ['required', 'integer', 'min:1', 'distinct'],
        ]);

        if (isset($validated['media_ids'])) {
            $orderedMediaIds = $validated['media_ids'];
        }

        if (isset($validated['positions'])) {
            $positions = $validated['positions'] ?? [];
            $positionValues = array_map('intval', array_values($positions));
            sort($positionValues, SORT_NUMERIC);

            if ($positionValues !== range(1, count($positions))) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'positions' => 'Choose each gallery position exactly once.',
                ]);
            }

            asort($positions, SORT_NUMERIC);
            $positionMediaIds = array_map('intval', array_keys($positions));

            if (isset($orderedMediaIds) && array_map('intval', $orderedMediaIds) !== $positionMediaIds) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'positions' => 'The selected positions do not match the submitted gallery order.',
                ]);
            }

            $orderedMediaIds ??= array_keys($positions);
        }

        $orderedMediaIds ??= [];

        $this->service->reorderGalleryImages($id, $orderedMediaIds);

        return redirect()
            ->route('properties.edit', ['id' => $id])
            ->with('success', 'Property gallery order updated.');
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
            && $request->hasFile('images')
        ) {
            $editParameters = ['id' => $request->route('id')];
            if ($request->query->has('listing_id')) {
                $editParameters['listing_id'] = $request->query('listing_id');
            }
            $response->setTargetUrl(route('properties.edit', $editParameters));

            return $response;
        }

        if (
            ! $this->isApiRequest()
            && $response instanceof RedirectResponse
            && $user instanceof User
            && AdminDashboardAccess::hasActiveRole($user, 'Agent')
        ) {
            $editParameters = ['id' => $request->route('id')];
            if ($request->query->has('listing_id')) {
                $editParameters['listing_id'] = $request->query('listing_id');
            }
            $response->setTargetUrl(route('properties.edit', $editParameters));

            return $response;
        }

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
            'propertyType:id,name',
            'owner:id,name',
            'address:id,address_line,latitude,longitude',
            'creator:id,name',
            'listings',
            'approvalHistories.reviewer:id,name',
            'media' => function ($mediaQuery): void {
                $mediaQuery
                    ->whereIn('mime_type', Media::IMAGE_MIME_TYPES)
                    ->where('disk', 'private')
                    ->orderBy('sort_order')
                    ->orderBy('id');
            },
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
            $thumbnailImage = $property->media->firstWhere('is_primary', true)
                ?? $property->media->first();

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
                'has_coordinates' => $property->address?->latitude !== null
                    && $property->address?->longitude !== null,
                'category' => $property->category?->name ?? '',
                'type' => $property->propertyType?->name ?? '',
                'listings' => $listings,
                'beds' => $property->bedrooms,
                'baths' => $property->bathrooms !== null
                    ? (float) $property->bathrooms
                    : null,
                'land_area' => $property->land_area,
                'land_area_unit' => $property->land_area_unit,
                'floor_area' => $property->floor_area,
                'floor_area_unit' => $property->floor_area_unit,
                'owner' => $property->owner?->name ?? '',
                'assigned_agent' => $activeAssignment?->agent?->name,
                'approval_status' => $approvalStatus,
                'submitted_by' => $property->creator?->name ?? '',
                'approved_by' => $latestApprovalHistory?->reviewer?->name,
                'updated_at' => optional($property->updated_at)->toDateTimeString(),
                'thumbnail' => $thumbnailImage
                    ? route('properties.image', [
                        'id' => $property->id,
                        'media' => $thumbnailImage->id,
                    ])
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
