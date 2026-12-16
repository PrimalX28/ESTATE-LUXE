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

    {{-- Address --}}
    <div class="space-y-1.5 sm:col-span-2">
        <label for="address_id" class="field-label">
            Address <span class="text-rose-600">*</span>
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
    </div>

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

    {{-- Area --}}
    <x-crud.field
        name="area"
        label="Area"
        type="number"
        :value="$property?->area"
        min="0"
        step="0.01"
        :accessible-errors="$property !== null"
    />

    {{-- Area Unit --}}
    <x-crud.field
        name="area_unit"
        label="Area Unit"
        :value="$property?->area_unit"
        placeholder="sqft"
        maxlength="20"
        :accessible-errors="$property !== null"
    />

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
                Listing Status <span class="text-rose-600" aria-hidden="true">*</span>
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

                <label for="additional-property-images" class="field-label">
                    Add Images to Gallery
                </label>
                <input
                    type="file"
                    id="additional-property-images"
                    name="images[]"
                    accept=".jpg,.jpeg,.png,.webp"
                    multiple
                    data-remaining-slots="{{ $galleryRemainingSlots }}"
                    @if ($galleryRemainingSlots === 0) disabled @endif
                    @class(['input-control', 'border-status-danger-border bg-status-danger-background focus:border-status-danger-foreground focus:ring-status-danger-foreground' => $galleryUploadHasErrors])
                    @if ($galleryUploadHasErrors) aria-invalid="true" @endif
                    aria-describedby="additional-property-images-help additional-property-images-errors"
                />
                <p id="additional-property-images-help" class="text-xs text-semantic-text-muted" role="status" aria-live="polite">
                    Add up to {{ $galleryRemainingSlots }} additional JPG, PNG, or WebP images. Each file may be up to 5 MB. Existing gallery images will be kept.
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
