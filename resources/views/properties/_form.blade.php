@php
    $property = $data ?? null;
@endphp

<div class="grid gap-5 sm:grid-cols-2">

    @if ($property)
        <section class="surface-card p-5 sm:col-span-2 sm:p-6" aria-labelledby="property-information-heading">
            <div class="border-b border-semantic-border pb-4">
                <h2 id="property-information-heading" class="font-heading text-base font-semibold text-semantic-text-primary">Property Information</h2>
                <p class="mt-1 text-sm text-semantic-text-muted">Classification, ownership, address, and title.</p>
            </div>
            <div class="mt-5 grid gap-5 sm:grid-cols-2">
    @endif

    {{-- Property Category --}}
    <div class="space-y-1.5">
        <label for="category_id" class="field-label">
            Property Category <span class="text-rose-600">*</span>
        </label>

        <select
            id="category_id"
            name="category_id"
            @class(['input-control', 'border-status-danger-border bg-status-danger-background focus:border-status-danger-foreground focus:ring-status-danger-foreground' => $property && $errors->has('category_id')])
            @if ($property && $errors->has('category_id')) aria-invalid="true" aria-describedby="category_id-error" @endif
            required
        >
            <option value="">Select category</option>
            @foreach ($categoryDropdown ?? [] as $id => $name)
                <option value="{{ $id }}"
                    @selected((string) old('category_id', $property?->category_id) === (string) $id)>
                    {{ $name }}
                </option>
            @endforeach
        </select>

        <x-input-error :messages="$errors->get('category_id')" :id="$property && $errors->has('category_id') ? 'category_id-error' : null" />
    </div>

    {{-- Property Type --}}
    <div class="space-y-1.5">
        <label for="property_type_id" class="field-label">
            Property Type <span class="text-semantic-text-muted">(optional)</span>
        </label>

        <select
            id="property_type_id"
            name="property_type_id"
            @class(['input-control', 'border-status-danger-border bg-status-danger-background focus:border-status-danger-foreground focus:ring-status-danger-foreground' => $errors->has('property_type_id')])
            @if ($errors->has('property_type_id')) aria-invalid="true" aria-describedby="property_type_id-error" @endif
        >
            <option value="">Select property type</option>
            @foreach ($propertyTypeDropdown ?? [] as $propertyType)
                <option
                    value="{{ $propertyType->id }}"
                    data-category-id="{{ $propertyType->property_category_id }}"
                    @selected((string) old('property_type_id', $property?->property_type_id) === (string) $propertyType->id)
                >
                    {{ $propertyType->name }}
                </option>
            @endforeach
        </select>

        <x-input-error :messages="$errors->get('property_type_id')" :id="$errors->has('property_type_id') ? 'property_type_id-error' : null" />
    </div>

    <script>
        (() => {
            const categorySelect = document.getElementById("category_id");
            const typeSelect = document.getElementById("property_type_id");
            if (!categorySelect || !typeSelect) return;

            const filterPropertyTypes = () => {
                Array.from(typeSelect.options).forEach((option) => {
                    if (!option.value) return;
                    const matchesCategory = option.dataset.categoryId === categorySelect.value;
                    option.hidden = !matchesCategory;
                    option.disabled = !matchesCategory;
                    if (!matchesCategory && option.selected) typeSelect.value = "";
                });
            };

            categorySelect.addEventListener("change", filterPropertyTypes);
            filterPropertyTypes();
        })();
    </script>

    {{-- Property Owner --}}
    <div class="space-y-1.5">
        <label for="owner_id" class="field-label">
            Property Owner <span class="text-rose-600">*</span>
        </label>

        <select
            id="owner_id"
            name="owner_id"
            @class(['input-control', 'border-status-danger-border bg-status-danger-background focus:border-status-danger-foreground focus:ring-status-danger-foreground' => $property && $errors->has('owner_id')])
            @if ($property && $errors->has('owner_id')) aria-invalid="true" aria-describedby="owner_id-error" @endif
            required
        >
            <option value="">Select owner</option>
            @foreach ($ownerDropdown ?? [] as $id => $name)
                <option value="{{ $id }}"
                    @selected((string) old('owner_id', $property?->owner_id) === (string) $id)>
                    {{ $name }}
                </option>
            @endforeach
        </select>

        <x-input-error :messages="$errors->get('owner_id')" :id="$property && $errors->has('owner_id') ? 'owner_id-error' : null" />
    </div>

    {{-- Current address details --}}
    @if ($property)
        @php
            $currentAddressLocation = collect([
                $currentAddress?->ward?->township?->district?->stateRegion?->country?->name,
                $currentAddress?->ward?->township?->district?->stateRegion?->name,
                $currentAddress?->ward?->township?->district?->name,
                $currentAddress?->ward?->township?->name,
                $currentAddress?->ward?->name,
            ])->filter()->implode(', ');
        @endphp

        <section class="surface-card p-5 sm:col-span-2" aria-labelledby="current-address-heading">
            <h3 id="current-address-heading" class="font-heading text-base font-semibold text-semantic-text-primary">
                Current Address
            </h3>
            @if ($currentAddress)
                <dl class="mt-4 grid gap-3 text-sm sm:grid-cols-2">
                    @foreach ([
                        'Location' => $currentAddressLocation,
                        'Block' => $currentAddress->block,
                        'Building Name' => $currentAddress->building_name,
                        'House Number' => $currentAddress->house_number,
                        'Street Name' => $currentAddress->street_name,
                        'Unit' => $currentAddress->unit,
                        'Additional Address' => $currentAddress->address_line,
                        'Postal Code' => $currentAddress->postal_code,
                    ] as $label => $value)
                        <div>
                            <dt class="text-semantic-text-muted">{{ $label }}</dt>
                            <dd class="mt-0.5 font-medium text-semantic-text-primary">
                                {{ filled($value) ? $value : 'Not provided' }}
                            </dd>
                        </div>
                    @endforeach
                </dl>
            @else
                <p class="mt-2 text-sm text-semantic-text-muted">Current address details are unavailable.</p>
            @endif
        </section>
    @endif

    @if ($property && ($canAddInlineAddress ?? false))
        <fieldset class="surface-card min-w-0 p-5 sm:col-span-2">
            <legend class="px-1 font-heading text-base font-semibold text-semantic-text-primary">
                Property Address
            </legend>
            <div class="mt-2 flex flex-col gap-3 sm:flex-row sm:gap-6">
                <label class="inline-flex items-center gap-2 text-sm font-medium text-semantic-text-primary">
                    <input
                        type="radio"
                        name="address_mode"
                        value="existing"
                        @checked(old('address_mode', 'existing') === 'existing')
                        required
                    >
                    Use Existing Address
                </label>
                <label class="inline-flex items-center gap-2 text-sm font-medium text-semantic-text-primary">
                    <input
                        type="radio"
                        name="address_mode"
                        value="new"
                        @checked(old('address_mode') === 'new')
                        required
                    >
                    Add New Address
                </label>
            </div>
        </fieldset>
    @endif

    @if ($property && ($canAddInlineAddress ?? false))
        <fieldset id="existing-address-fields" class="min-w-0 border-0 p-0 sm:col-span-2">
            <legend class="sr-only">Use Existing Address</legend>
    @endif
        <div class="space-y-1.5 sm:col-span-2">
            @if ($property)
                <input type="hidden" name="address_id" value="{{ $property->address_id }}">
            @else
            <label for="address_id" class="field-label">
                Existing Address <span class="text-rose-600">*</span>
            </label>

            <select
                id="address_id"
                name="address_id"
                @class(['input-control', 'border-status-danger-border bg-status-danger-background focus:border-status-danger-foreground focus:ring-status-danger-foreground' => $property && $errors->has('address_id')])
                @if ($property && $errors->has('address_id')) aria-invalid="true" aria-describedby="address_id-error" @endif
                required
            >
                <option value="">Select address</option>
                @foreach ($addressDropdown ?? [] as $id => $address)
                    <option value="{{ $id }}"
                        @selected((string) old('address_id', $property?->address_id) === (string) $id)>
                        {{ $address }}
                    </option>
                @endforeach
            </select>

            <x-input-error :messages="$errors->get('address_id')" :id="$property && $errors->has('address_id') ? 'address_id-error' : null" />
            @endif
        </div>
    @if ($property && ($canAddInlineAddress ?? false))
        @include('properties._location_picker', [
            'pickerId' => 'existing-address-location',
            'initialLatitude' => old('latitude', $currentAddress?->latitude),
            'initialLongitude' => old('longitude', $currentAddress?->longitude),
        ])
        </fieldset>

        <fieldset id="new-address-fields" class="surface-card min-w-0 p-5 sm:col-span-2" disabled hidden>
            <legend class="px-1 font-heading text-base font-semibold text-semantic-text-primary">
                New Address Details
            </legend>
            <p class="mt-1 text-sm text-semantic-text-muted">
                Choose a location from Country through Ward, then enter any available address details.
            </p>

            <div class="mt-5">
                <h4 class="text-sm font-semibold text-semantic-text-primary">Geographic Location</h4>
                <div class="mt-3 grid gap-5 sm:grid-cols-2">
                    <div class="space-y-1.5">
                        <label for="country_id" class="field-label">Country <span class="text-rose-600">*</span></label>
                        <select
                            id="country_id"
                            name="country_id"
                            class="input-control"
                            aria-describedby="country_id-error"
                            required
                        >
                            @if (($countries ?? collect())->isEmpty())
                                <option value="" selected disabled>No countries are available.</option>
                            @else
                                <option value="">Select country</option>
                                @foreach ($countries as $country)
                                    <option value="{{ $country->id }}" @selected((string) old('country_id') === (string) $country->id)>
                                        {{ $country->name }}
                                    </option>
                                @endforeach
                            @endif
                        </select>
                        <x-input-error :messages="$errors->get('country_id')" />
                    </div>

                    @foreach ([
                        'state_id' => ['State / Region', 'Select a country first.'],
                        'district_id' => ['District', 'Select a state / region first.'],
                        'township_id' => ['Township', 'Select a district first.'],
                        'ward_id' => ['Ward', 'Select a township first.'],
                    ] as $field => [$label, $initialStatus])
                        <div class="space-y-1.5">
                            <label for="{{ $field }}" class="field-label">
                                {{ $label }} <span class="text-rose-600">*</span>
                            </label>
                            <select
                                id="{{ $field }}"
                                name="{{ $field }}"
                                class="input-control"
                                aria-describedby="{{ $field }}-status"
                                required
                                disabled
                            >
                                <option value="">Select {{ strtolower($label) }}</option>
                            </select>
                            <p id="{{ $field }}-status" class="text-xs text-semantic-text-muted" aria-live="polite">
                                {{ $initialStatus }}
                            </p>
                            <x-input-error :messages="$errors->get($field)" />
                        </div>
                    @endforeach
                </div>
            </div>

            @include('properties._location_picker', [
                'pickerId' => 'new-address-location',
                'initialLatitude' => old('latitude'),
                'initialLongitude' => old('longitude'),
            ])

            <div class="mt-6 border-t border-semantic-border pt-5">
                <h4 class="text-sm font-semibold text-semantic-text-primary">Address Details</h4>
                <p class="mt-1 text-xs text-semantic-text-muted">Enter the available street and building details. Fields are optional.</p>
                <div class="mt-4 grid gap-5 sm:grid-cols-2 xl:grid-cols-3">
                    @foreach ([
                        'block' => ['Block', 100, 'Enter block, if known'],
                        'building_name' => ['Building Name', 150, 'Enter building name, if known'],
                        'house_number' => ['House Number', 50, 'Enter house number, if known'],
                        'street_name' => ['Street Name', 150, 'Enter street name, if known'],
                        'unit' => ['Unit', 50, 'Enter unit, if applicable'],
                        'address_line' => ['Additional Address', 255, 'Enter other address details, if needed'],
                        'postal_code' => ['Postal Code', 20, 'Enter postal code, if known'],
                    ] as $field => [$label, $maxLength, $placeholder])
                        <div class="space-y-1.5">
                            <label for="{{ $field }}" class="field-label">
                                {{ $label }}
                                <span class="ml-1 text-xs font-medium text-semantic-text-muted">Optional</span>
                            </label>
                            <input
                                type="text"
                                id="{{ $field }}"
                                name="{{ $field }}"
                                maxlength="{{ $maxLength }}"
                                placeholder="{{ $placeholder }}"
                                value="{{ old($field) }}"
                                class="input-control"
                            >
                            <x-input-error :messages="$errors->get($field)" />
                        </div>
                    @endforeach
                </div>
            </div>
        </fieldset>
        <p id="new-address-phase-notice" class="hidden rounded-lg border border-amber-200 bg-amber-50 p-3 text-sm text-amber-900 sm:col-span-2" role="status" aria-live="polite">
            Enter the full location and address details for the new property address.
        </p>
    @endif

    @if ($property && ! ($canAddInlineAddress ?? false))
        @include('properties._location_picker', [
            'pickerId' => 'existing-address-location',
            'initialLatitude' => old('latitude', $currentAddress?->latitude),
            'initialLongitude' => old('longitude', $currentAddress?->longitude),
        ])
    @endif

    {{-- Title --}}
    <x-crud.field
        name="title"
        label="Property Title"
        :value="$property?->title"
        placeholder="Modern Apartment in Yangon"
        maxlength="255"
        is-required
        :accessible-errors="$property !== null"
    />

    @include('properties._featured_control', ['featuredProperty' => $property])

    @if ($property)
            </div>
        </section>

        <section class="surface-card p-5 sm:col-span-2 sm:p-6" aria-labelledby="property-details-heading">
            <div class="border-b border-semantic-border pb-4">
                <h2 id="property-details-heading" class="font-heading text-base font-semibold text-semantic-text-primary">Property Details</h2>
                <p class="mt-1 text-sm text-semantic-text-muted">Dimensions and descriptive information.</p>
            </div>
            <div class="mt-5 grid gap-5 sm:grid-cols-2">
    @endif

    {{-- Land Area --}}
    <x-crud.field
        name="land_area"
        label="Land Area"
        type="number"
        :value="$property?->land_area"
        min="0.01"
        max="99999999.99"
        step="0.01"
        :accessible-errors="$property !== null"
    />

    <div class="space-y-1.5">
        <label for="land_area_unit" class="field-label">Land Area Unit</label>
        <select
            id="land_area_unit"
            name="land_area_unit"
            @class(['input-control', 'border-status-danger-border bg-status-danger-background focus:border-status-danger-foreground focus:ring-status-danger-foreground' => $property && $errors->has('land_area_unit')])
            @if ($property && $errors->has('land_area_unit')) aria-invalid="true" aria-describedby="land_area_unit-error" @endif
        >
            <option value="">Select unit</option>
            <option value="sqft" @selected(old('land_area_unit', $property?->land_area_unit) === 'sqft')>sq ft</option>
            <option value="sqm" @selected(old('land_area_unit', $property?->land_area_unit) === 'sqm')>sq m</option>
            <option value="acre" @selected(old('land_area_unit', $property?->land_area_unit) === 'acre')>acre</option>
            <option value="hectare" @selected(old('land_area_unit', $property?->land_area_unit) === 'hectare')>hectare</option>
        </select>
        <x-input-error :messages="$errors->get('land_area_unit')" :id="$property && $errors->has('land_area_unit') ? 'land_area_unit-error' : null" />
    </div>

    {{-- Floor Area --}}
    <x-crud.field
        name="floor_area"
        label="Floor Area"
        type="number"
        :value="$property?->floor_area"
        min="0.01"
        max="99999999.99"
        step="0.01"
        :accessible-errors="$property !== null"
    />

    <div class="space-y-1.5">
        <label for="floor_area_unit" class="field-label">Floor Area Unit</label>
        <select
            id="floor_area_unit"
            name="floor_area_unit"
            @class(['input-control', 'border-status-danger-border bg-status-danger-background focus:border-status-danger-foreground focus:ring-status-danger-foreground' => $property && $errors->has('floor_area_unit')])
            @if ($property && $errors->has('floor_area_unit')) aria-invalid="true" aria-describedby="floor_area_unit-error" @endif
        >
            <option value="">Select unit</option>
            <option value="sqft" @selected(old('floor_area_unit', $property?->floor_area_unit) === 'sqft')>sq ft</option>
            <option value="sqm" @selected(old('floor_area_unit', $property?->floor_area_unit) === 'sqm')>sq m</option>
        </select>
        <x-input-error :messages="$errors->get('floor_area_unit')" :id="$property && $errors->has('floor_area_unit') ? 'floor_area_unit-error' : null" />
    </div>

    {{-- Bedrooms --}}
    <x-crud.field
        name="bedrooms"
        label="Bedrooms"
        type="number"
        :value="$property?->bedrooms"
        min="0"
        :accessible-errors="$property !== null"
    />

    {{-- Bathrooms --}}
    <x-crud.field
        name="bathrooms"
        label="Bathrooms"
        type="number"
        :value="$property?->bathrooms"
        min="0"
        step="0.5"
        :accessible-errors="$property !== null"
    />

    {{-- Garage Spaces --}}
    <x-crud.field
        name="garage_spaces"
        label="Garage Spaces"
        type="number"
        :value="$property?->garage_spaces ?? 0"
        min="0"
        :accessible-errors="$property !== null"
    />

    {{-- Description --}}
    <x-crud.field
        name="description"
        label="Description"
        type="textarea"
        :value="$property?->description"
        placeholder="Describe the property..."
        maxlength="5000"
        rows="5"
        class="sm:col-span-2"
        :accessible-errors="$property !== null"
    />

    @if ($property)
            </div>
        </section>
    @endif

    @if ($property)
        @php
            $selectedFeatureIds = array_map('strval', (array) old('features', $selectedFeatureIds ?? []));
        @endphp

        <fieldset id="property-features" class="surface-card min-w-0 p-5 sm:col-span-2 sm:p-6">
            <legend class="sr-only">Property Features</legend>
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-semantic-border pb-4">
                <div>
                    <h2 class="font-heading text-base font-semibold text-semantic-text-primary">Property Features</h2>
                    <p class="mt-1 text-sm text-semantic-text-muted">
                        Select all amenities and building features available with this property.
                    </p>
                </div>
                <span
                    id="selected-property-features-count"
                    class="rounded-md bg-slate-100 px-2.5 py-1 text-xs font-medium text-semantic-text-muted"
                    aria-live="polite"
                >{{ count($selectedFeatureIds) }} selected</span>
            </div>

            <input type="hidden" name="features[]" value="">
            <div class="mt-5 grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3">
                @forelse ($features ?? [] as $feature)
                    <label class="flex cursor-pointer items-center gap-3 rounded-lg border border-semantic-border p-3.5 transition-colors hover:border-slate-300">
                        <input
                            type="checkbox"
                            name="features[]"
                            value="{{ $feature->id }}"
                            @checked(in_array((string) $feature->id, $selectedFeatureIds, true))
                            class="h-4 w-4 shrink-0 rounded border-slate-300 text-[#C6A15B] focus:ring-[#C6A15B]"
                            data-property-feature
                        >
                        <span class="text-sm font-medium text-semantic-text-primary">{{ $feature->name }}</span>
                    </label>
                @empty
                    <p class="text-sm text-semantic-text-muted sm:col-span-2 lg:col-span-3">
                        No active property features are available.
                    </p>
                @endforelse
            </div>
            <x-input-error :messages="$errors->get('features.*')" />
        </fieldset>

        <script>
            (() => {
                const section = document.getElementById('property-features');
                const count = document.getElementById('selected-property-features-count');
                if (!section || !count) return;

                const updateCount = () => {
                    count.textContent = `${section.querySelectorAll('[data-property-feature]:checked').length} selected`;
                };

                section.addEventListener('change', updateCount);
                updateCount();
            })();
        </script>
    @endif

    @if (! $property)
        @php
            $isAgentCreation = isset($activeRole) && $activeRole?->name === 'Agent';
        @endphp

        <div class="space-y-1.5">
            <label for="purpose" class="field-label">
                Listing Purpose <span class="text-rose-600" aria-hidden="true">*</span>
            </label>
            <select id="purpose" name="purpose" class="input-control" required>
                <option value="sale" @selected(old('purpose', 'sale') === 'sale')>For sale</option>
                <option value="rent" @selected(old('purpose') === 'rent')>For rent</option>
            </select>
            <x-input-error :messages="$errors->get('purpose')" />
        </div>

        <div class="space-y-1.5">
            <label for="price" class="field-label">
                Price <span class="text-rose-600" aria-hidden="true">*</span>
            </label>
            <input
                id="price"
                name="price"
                type="number"
                class="input-control"
                value="{{ old('price') }}"
                min="0.01"
                step="0.01"
                placeholder="Enter a price greater than zero"
                required
            >
            <x-input-error :messages="$errors->get('price')" />
        </div>

        <div class="space-y-1.5">
            <label for="currency" class="field-label">
                Currency <span class="text-rose-600" aria-hidden="true">*</span>
            </label>
            @php
                $selectedCurrency = old('currency', $defaultCurrency ?? 'MMK');
            @endphp
            <select id="currency" name="currency" class="input-control" required>
                <option value="MMK" @selected($selectedCurrency === 'MMK')>MMK (Ks)</option>
                <option value="USD" @selected($selectedCurrency === 'USD')>USD ($)</option>
                <option value="SGD" @selected($selectedCurrency === 'SGD')>SGD (S$)</option>
                <option value="THB" @selected($selectedCurrency === 'THB')>THB</option>
            </select>
            <x-input-error :messages="$errors->get('currency')" />
        </div>

        <div class="space-y-1.5">
            <label for="listing_status" class="field-label">
                Availability <span class="text-rose-600" aria-hidden="true">*</span>
            </label>
            @if ($isAgentCreation)
                <input type="hidden" name="listing_status" value="available">
                <p class="input-control bg-slate-50 text-slate-600" aria-describedby="agent-listing-status-note">
                    Available
                </p>
                <p id="agent-listing-status-note" class="text-xs text-slate-500">
                    New Agent listings start as available and cannot be changed during creation.
                </p>
            @else
                <select id="listing_status" name="listing_status" class="input-control" required>
                    <option value="available" @selected(old('listing_status', 'available') === 'available')>Available</option>
                    <option value="reserved" @selected(old('listing_status') === 'reserved')>Reserved</option>
                    <option value="sold" @selected(old('listing_status') === 'sold')>Sold</option>
                    <option value="rented" @selected(old('listing_status') === 'rented')>Rented</option>
                </select>
            @endif
            <x-input-error :messages="$errors->get('listing_status')" />
        </div>
    @endif

    {{-- Property Image --}}
    @if ($property)
        <section class="surface-card p-5 sm:col-span-2 sm:p-6" aria-labelledby="property-image-section-heading">
            <div class="border-b border-semantic-border pb-4">
                <h2 id="property-image-section-heading" class="font-heading text-base font-semibold text-semantic-text-primary">Image Management</h2>
                <p class="mt-1 text-sm text-semantic-text-muted">Add supported images to the existing property gallery.</p>
            </div>
            <div class="mt-5 space-y-3">
            @php
                $galleryUploadErrors = collect($errors->getMessages())
                    ->filter(fn ($messages, $field) => $field === 'image' || $field === 'images' || str_starts_with($field, 'images.'))
                    ->flatten()
                    ->all();
                $galleryUploadHasErrors = $galleryUploadErrors !== [];
                $galleryRemainingSlots = max(0, 12 - ($propertyImages ?? collect())->count());
            @endphp

                <div
                    id="property-image-dropzone"
                    @class([
                        'rounded-xl border-2 border-dashed p-6 text-center transition-colors sm:p-8',
                        'border-slate-300 bg-slate-50/60 hover:border-slate-400 hover:bg-slate-50 focus-within:border-slate-400 focus-within:ring-2 focus-within:ring-slate-300' => ! $galleryUploadHasErrors && $galleryRemainingSlots > 0,
                        'border-status-danger-border bg-status-danger-background' => $galleryUploadHasErrors,
                        'border-slate-200 bg-slate-50 opacity-60' => $galleryRemainingSlots === 0 && ! $galleryUploadHasErrors,
                    ])
                >
                    <input
                        type="file"
                        id="additional-property-images"
                        name="images[]"
                        accept=".jpg,.jpeg,.png,.webp"
                        multiple
                        data-remaining-slots="{{ $galleryRemainingSlots }}"
                        class="sr-only"
                        @if ($galleryRemainingSlots === 0) disabled @endif
                        @if ($galleryUploadHasErrors) aria-invalid="true" @endif
                        aria-describedby="additional-property-images-help additional-property-images-errors"
                    />

                    <div class="mx-auto mb-4 flex h-14 w-14 items-center justify-center rounded-xl border border-semantic-border bg-white text-semantic-text-primary">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
                        </svg>
                    </div>
                    <p class="text-sm font-medium text-semantic-text-primary">Drag and drop property images here</p>
                    <p class="mt-1 text-xs text-semantic-text-muted">
                        JPG, PNG, or WebP &middot; Up to 5 MB per file &middot; Recommended 1600 &times; 1000 px
                    </p>
                    <button
                        type="button"
                        id="browse-property-images"
                        class="mt-5 inline-flex items-center gap-2 rounded-lg bg-semantic-text-primary px-4 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-slate-700 focus:outline-none focus:ring-2 focus:ring-slate-400 focus:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-60"
                        @if ($galleryRemainingSlots === 0) disabled @endif
                    >
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                        </svg>
                        Browse Files
                    </button>
                </div>
                <div
                    id="additional-property-image-previews"
                    class="hidden grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4"
                    role="list"
                    aria-label="Selected property image previews"
                ></div>
                <p id="additional-property-images-help" class="text-xs text-semantic-text-muted" role="status" aria-live="polite">
                    Add up to {{ $galleryRemainingSlots }} additional JPG, PNG, or WebP images, up to 5 MB each. Previews appear here; click Save changes below to add them. Existing gallery images will be kept.
                </p>
                <div id="additional-property-images-errors" @class(['space-y-1 text-sm text-rose-600', 'hidden' => ! $galleryUploadHasErrors]) role="alert">
                    @foreach ($errors->getMessages() as $field => $messages)
                        @if ($field === 'image' || $field === 'images' || str_starts_with($field, 'images.'))
                            @foreach ($messages as $message)
                                <p>{{ $message }}</p>
                            @endforeach
                        @endif
                    @endforeach
                </div>
            </div>
        </section>
    @else
        <div class="space-y-3 sm:col-span-2">
            <label for="image" class="field-label">
                Property Image
            </label>
            <input
                type="file"
                id="image"
                name="image"
                accept=".jpg,.jpeg,.png,.webp"
                class="input-control"
            />
            <p class="text-xs text-slate-500">
                JPG, PNG, or WEBP. Maximum size: 5 MB.
            </p>
            <x-input-error :messages="$errors->get('image')" />
        </div>
    @endif

</div>
