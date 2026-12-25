@extends('layouts.app')

@section('title', 'Edit Property')
@section('description', 'Update property information.')

@php
    $propertyImages = $propertyImages ?? collect();

    $propertyEditFirstErrorField = collect([
        'category_id',
        'property_type_id',
        'owner_id',
        'address_id',
        'title',
        'land_area',
        'land_area_unit',
        'floor_area',
        'floor_area_unit',
        'bedrooms',
        'bathrooms',
        'garage_spaces',
        'features',
        'description',
        'price',
        'listing_prices',
        'image',
        'images',
        'media_ids',
        'positions',
    ])->first(fn ($field) => $errors->has($field));

    if (in_array($propertyEditFirstErrorField, ['image', 'images'], true)) {
        $propertyEditFirstErrorField = 'additional-property-images';
    }

    if (
        in_array($propertyEditFirstErrorField, ['media_ids', 'positions'], true)
        || collect($errors->getMessages())->keys()->contains(fn ($field) =>
            str_starts_with($field, 'media_ids.') || str_starts_with($field, 'positions.'))
    ) {
        $propertyEditFirstErrorField = 'gallery-order-controls';
    }

    if (collect($errors->getMessages())->keys()->contains(fn ($field) =>
        str_starts_with($field, 'features.'))) {
        $propertyEditFirstErrorField = 'property-features';
    }

    if (collect($errors->getMessages())->keys()->contains(fn ($field) =>
        str_starts_with($field, 'listing_prices.'))) {
        $propertyEditFirstErrorField = 'price';
    }
@endphp

@push('head')
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <style>
        .property-edit-workspace {
            --color-focus: 198 161 91;
        }

        html[data-theme="dark"] .property-edit-workspace {
            --color-focus: 210 183 126;
        }

        .property-edit-workspace > section:first-child h2 {
            color: rgb(var(--color-text-primary));
        }

        .property-edit-workspace > section:first-child h2::after {
            display: block;
            width: 2rem;
            height: 2px;
            margin-top: 0.45rem;
            border-radius: 999px;
            background: #C6A15B;
            content: "";
        }

        .property-edit-workspace .surface-card {
            border-color: rgba(198, 161, 91, 0.26);
            box-shadow: 0 8px 22px rgba(15, 23, 42, 0.035);
        }

        .property-edit-workspace > .surface-card {
            border: 0;
            background: transparent;
            box-shadow: none;
        }

        .property-edit-workspace .surface-card[aria-labelledby],
        .property-edit-workspace #property-features {
            border-top: 2px solid rgba(198, 161, 91, 0.72);
        }

        .property-edit-workspace .surface-card[aria-labelledby] > .border-b {
            border-bottom-color: rgba(198, 161, 91, 0.28);
        }

        .property-edit-workspace .field-label {
            color: rgb(var(--color-text-secondary));
        }

        .property-edit-workspace .input-control {
            border-color: #E7E1D7;
            transition: border-color 160ms ease, box-shadow 160ms ease;
        }

        .property-edit-workspace .input-control:focus {
            border-color: #C6A15B;
            box-shadow: 0 0 0 3px rgba(198, 161, 91, 0.18);
        }

        .property-edit-workspace .input-control[aria-invalid="true"]:focus {
            border-color: rgb(var(--color-status-danger-text));
            box-shadow: 0 0 0 3px rgb(var(--color-status-danger-text) / 0.16);
        }

        .property-edit-workspace input[type="checkbox"],
        .property-edit-workspace input[type="radio"] {
            accent-color: #C6A15B;
        }

        .property-edit-workspace #property-features label {
            border-color: #E7E1D7;
            transition: border-color 160ms ease, background-color 160ms ease;
        }

        .property-edit-workspace #property-features label:hover {
            border-color: rgba(198, 161, 91, 0.72);
            background: rgba(198, 161, 91, 0.1);
        }

        .property-edit-workspace [data-gallery-sort-item] {
            border-color: #E7E1D7;
        }

        .property-edit-workspace [data-gallery-drag-handle]:hover {
            border-color: rgba(198, 161, 91, 0.72);
            background: rgba(198, 161, 91, 0.1);
        }

        .property-edit-workspace details > summary:focus-visible {
            border-radius: 0.35rem;
            outline: 2px solid rgba(198, 161, 91, 0.72);
            outline-offset: 3px;
        }

        html[data-theme="dark"] .property-edit-workspace .input-control,
        html[data-theme="dark"] .property-edit-workspace #property-features label,
        html[data-theme="dark"] .property-edit-workspace [data-gallery-sort-item] {
            border-color: rgba(198, 161, 91, 0.38);
        }
    </style>
@endpush

@section('content')
<div class="property-edit-workspace mx-auto max-w-4xl">
    <x-crud.page-heading
        title="Edit property"
        description="Update the property details."
        :back-url="route('role.property-management', ['roleSlug' => $roleSlugs[$activeRole->id]])"
        back-label="Back to properties"
    />

    <x-crud.panel>
        <form id="property-edit-form" action="{{ route('properties.update', $selectedListingId !== null ? ['id' => $data->id, 'listing_id' => $selectedListingId] : ['id' => $data->id]) }}" method="POST" class="space-y-5" enctype="multipart/form-data">
            @if ($errors->any())
                <div role="alert" aria-labelledby="property-edit-validation-heading" class="rounded-xl border border-status-danger-border bg-status-danger-background p-4">
                    <h2 id="property-edit-validation-heading" class="text-sm font-semibold text-status-danger-foreground">
                        Some details need attention
                    </h2>
                    <p class="mt-1 text-sm text-status-danger-foreground">
                        Review the messages beside the highlighted fields.
                    </p>
                    @if ($propertyEditFirstErrorField)
                        <a href="#{{ $propertyEditFirstErrorField }}" class="mt-2 inline-flex text-sm font-medium text-status-danger-foreground underline underline-offset-2">
                            Go to the first field with an error
                        </a>
                    @endif
                </div>
            @endif

            @csrf
            @method('PUT')

            @include('properties._form')

            @if ($propertyListings->isNotEmpty())
                <section id="price" class="surface-card p-5 sm:col-span-2 sm:p-6" aria-labelledby="property-listings-heading">
                    <div class="border-b border-semantic-border pb-4">
                        <h2 id="property-listings-heading" class="font-heading text-base font-semibold text-semantic-text-primary">Property Listings</h2>
                        <p class="mt-1 text-sm text-semantic-text-muted">Update each listing price as part of these property changes.</p>
                    </div>

                    <div class="mt-5 space-y-4">
                        @foreach ($propertyListings as $listing)
                            <div class="flex flex-col gap-4 rounded-xl border border-semantic-border bg-semantic-page p-4 sm:flex-row sm:items-end sm:justify-between">
                                <div>
                                    <h3 class="text-sm font-semibold text-semantic-text-primary">{{ ucfirst($listing->purpose) }} listing</h3>
                                    <p class="mt-1 text-xs text-semantic-text-muted">{{ $listing->currency }} · {{ ucfirst($listing->listing_status) }}</p>
                                </div>

                                <div class="space-y-1.5">
                                    <label for="listing-price-{{ $listing->id }}" class="field-label">Price ({{ $listing->currency }})</label>
                                    <input
                                        id="listing-price-{{ $listing->id }}"
                                        name="listing_prices[{{ $listing->id }}]"
                                        type="number"
                                        class="input-control w-full sm:w-56"
                                        value="{{ old('listing_prices.'.$listing->id, $listing->price) }}"
                                        min="0.01"
                                        max="9999999999999.99"
                                        step="0.01"
                                        required
                                    >
                                    <x-input-error :messages="$errors->get('listing_prices.'.$listing->id)" />
                                </div>
                            </div>
                        @endforeach
                    </div>
                </section>
            @endif

            <div id="gallery-reorder-hidden-fields"></div>
        </form>

        <section class="surface-card mt-5 p-5 sm:p-6" aria-labelledby="property-gallery-heading">
            <div class="border-b border-semantic-border pb-4">
                <h2 id="property-gallery-heading" class="font-heading text-base font-semibold text-semantic-text-primary">Existing Property Gallery</h2>
                <p class="mt-1 text-sm text-semantic-text-muted">Arrange the gallery order. The Primary Image designation is preserved separately.</p>
            </div>

            @if ($propertyImages->isNotEmpty())
                    <div id="gallery-order-controls" class="mt-5 mb-4 flex flex-col gap-3 rounded-xl border border-semantic-border bg-semantic-page p-4 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <p class="text-sm font-medium text-semantic-text-primary">Drag images to reorder</p>
                            <p class="mt-1 text-xs text-semantic-text-muted">You can also choose a unique position for each image. All changes are saved with the button below.</p>
                        </div>
                    </div>
                    @php
                        $galleryOrderErrors = collect($errors->getMessages())
                            ->filter(fn ($messages, $field) => $field === 'media_ids' || $field === 'positions' || str_starts_with($field, 'media_ids.') || str_starts_with($field, 'positions.'))
                            ->flatten();
                    @endphp
                    @if ($galleryOrderErrors->isNotEmpty())
                        <div class="mb-4 space-y-1 rounded-xl border border-status-danger-border bg-status-danger-background p-3 text-sm text-status-danger-foreground" role="alert">
                            @foreach ($galleryOrderErrors as $message)
                                <p>{{ $message }}</p>
                            @endforeach
                        </div>
                    @endif
                <div id="gallery-sortable-items" class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-4" aria-describedby="gallery-order-controls">
                    @foreach ($propertyImages as $galleryImage)
                        <figure class="min-w-0 overflow-hidden rounded-xl border border-semantic-border bg-semantic-page" data-gallery-sort-item data-media-id="{{ $galleryImage->id }}">
                            <div class="relative overflow-hidden bg-semantic-page" style="aspect-ratio: 4 / 3;">
                                @if (\Illuminate\Support\Facades\Storage::disk('private')->exists($galleryImage->file_path))
                                    <img
                                        src="{{ route('properties.image', ['id' => $data->id, 'media' => $galleryImage->id]) }}"
                                        alt="{{ $galleryImage->alt_text ?: 'Property image ' . $loop->iteration . ' for ' . $data->title }}"
                                        class="h-full w-full object-cover"
                                        loading="lazy"
                                        data-property-gallery-image
                                    />
                                    <span data-property-gallery-fallback class="absolute inset-0 hidden items-center justify-center p-3 text-center text-xs text-semantic-text-muted" role="status">
                                        This image is currently unavailable.
                                    </span>
                                @else
                                    <span class="absolute inset-0 flex items-center justify-center p-3 text-center text-xs text-semantic-text-muted" role="status">
                                        This image file is unavailable.
                                    </span>
                                @endif

                                @if ($galleryImage->is_primary)
                                    <span class="absolute left-2 top-2 rounded-full bg-semantic-text-primary px-2.5 py-1 text-xs font-semibold text-white shadow-sm">
                                        Primary Image
                                    </span>
                                @endif
                            </div>
                            <figcaption class="truncate px-3 py-2 text-xs text-semantic-text-muted" title="{{ $galleryImage->original_name }}">
                                {{ $galleryImage->original_name ?: 'Property image ' . $loop->iteration }}
                            </figcaption>
                            <div class="flex items-center justify-between gap-2 border-t border-semantic-border px-3 py-2">
                                <button
                                    type="button"
                                    class="cursor-grab rounded-md border border-semantic-border bg-white px-2 py-1 text-xs font-medium text-semantic-text-secondary active:cursor-grabbing"
                                    draggable="true"
                                    data-gallery-drag-handle
                                    aria-label="Drag {{ $galleryImage->original_name ?: 'image ' . $loop->iteration }} to reorder"
                                >
                                    ↕ Drag
                                </button>
                                <label for="gallery-position-{{ $galleryImage->id }}" class="text-xs text-semantic-text-muted">Position</label>
                                <select
                                    id="gallery-position-{{ $galleryImage->id }}"
                                    name="positions[{{ $galleryImage->id }}]"
                                    form="property-edit-form"
                                    class="input-control w-20 py-1 text-sm"
                                    data-gallery-position
                                    required
                                >
                                    @foreach (range(1, $propertyImages->count()) as $position)
                                        <option value="{{ $position }}" @selected((int) old('positions.'.$galleryImage->id, $loop->parent->iteration) === $position)>{{ $position }}</option>
                                    @endforeach
                                </select>
                                <span class="sr-only" data-gallery-position-label>Position {{ $loop->iteration }}</span>
                            </div>
                            @unless ($galleryImage->is_primary)
                                <form
                                    action="{{ route('properties.images.primary', ['id' => $data->id, 'media' => $galleryImage->id]) }}"
                                    method="POST"
                                    class="px-3 pb-3"
                                >
                                    @csrf
                                    <button type="submit" class="btn-secondary w-full text-sm">
                                        Set as Primary
                                    </button>
                                </form>
                            @endunless
                            <form
                                action="{{ route('properties.images.destroy', ['id' => $data->id, 'media' => $galleryImage->id]) }}"
                                method="POST"
                                class="px-3 pb-3"
                                onsubmit="return confirm('Delete this image from the property gallery?')"
                            >
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn-secondary w-full text-sm text-rose-700">
                                    Delete Image
                                </button>
                            </form>
                        </figure>
                    @endforeach
                </div>
            @else
                <p class="mt-5 rounded-xl border border-semantic-border bg-semantic-page p-4 text-sm text-semantic-text-muted" role="status">
                    No supported saved images are available for this property.
                </p>
            @endif
        </section>

        <div class="mt-6 flex flex-wrap justify-end gap-3">
            <a href="{{ route('role.property-management', ['roleSlug' => $roleSlugs[$activeRole->id]]) }}" class="btn-secondary">Cancel</a>
            <x-loading-button form="property-edit-form" loading="Saving changes">Save changes</x-loading-button>
        </div>

    </x-crud.panel>
</div>
@endsection

@section('scripts')
@if ($canAddInlineAddress ?? false)
<script>
    (() => {
        const form = document.getElementById('property-edit-form');
        const existingFields = document.getElementById('existing-address-fields');
        const newFields = document.getElementById('new-address-fields');
        const notice = document.getElementById('new-address-phase-notice');
        const modeInputs = document.querySelectorAll('input[name="address_mode"]');
        const nextField = {
            country_id: 'state_id',
            state_id: 'district_id',
            district_id: 'township_id',
            township_id: 'ward_id',
        };
        const dependentFields = {
            country_id: ['state_id', 'district_id', 'township_id', 'ward_id'],
            state_id: ['district_id', 'township_id', 'ward_id'],
            district_id: ['township_id', 'ward_id'],
            township_id: ['ward_id'],
        };
        const labels = {
            state_id: 'State / Region',
            district_id: 'District',
            township_id: 'Township',
            ward_id: 'Ward',
        };
        const parentLabels = {
            state_id: 'country',
            district_id: 'state / region',
            township_id: 'district',
            ward_id: 'township',
        };
        const endpoints = {
            country_id: (id) => `/address-locations/countries/${encodeURIComponent(id)}/states`,
            state_id: (id) => `/address-locations/states/${encodeURIComponent(id)}/districts`,
            district_id: (id) => `/address-locations/districts/${encodeURIComponent(id)}/townships`,
            township_id: (id) => `/address-locations/townships/${encodeURIComponent(id)}/wards`,
        };
        const oldSelections = {
            state_id: @json(old('state_id')),
            district_id: @json(old('district_id')),
            township_id: @json(old('township_id')),
            ward_id: @json(old('ward_id')),
        };
        const requestVersions = {};
        let wasNewAddressSelected = false;

        if (!form || !existingFields || !newFields || !notice || modeInputs.length === 0) {
            return;
        }

        function resetField(field) {
            const select = document.getElementById(field);
            requestVersions[field] = (requestVersions[field] || 0) + 1;
            select.replaceChildren(new Option(`Select ${labels[field].toLowerCase()}`, ''));
            select.disabled = true;
            select.removeAttribute('aria-busy');
            document.getElementById(`${field}-status`).textContent =
                `Select a ${parentLabels[field]} first.`;
        }

        function resetDescendants(parentField) {
            (dependentFields[parentField] || []).forEach(resetField);
        }

        async function loadLocation(parentField, preferredValue = '') {
            const field = nextField[parentField];
            const parent = document.getElementById(parentField);
            const select = document.getElementById(field);
            const status = document.getElementById(`${field}-status`);
            const parentValue = parent.value;
            const version = (requestVersions[field] || 0) + 1;
            requestVersions[field] = version;

            if (!parentValue) {
                return false;
            }

            select.replaceChildren(new Option(`Loading ${labels[field].toLowerCase()} options...`, ''));
            select.disabled = true;
            select.setAttribute('aria-busy', 'true');
            status.textContent = `Loading ${labels[field].toLowerCase()} options...`;

            try {
                const response = await fetch(endpoints[parentField](parentValue), {
                    headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                });
                if (!response.ok) {
                    throw new Error('Location lookup failed.');
                }

                const options = await response.json();
                if (!Array.isArray(options)) {
                    throw new Error('Location lookup returned invalid data.');
                }
                if (requestVersions[field] !== version || parent.value !== parentValue) {
                    return false;
                }

                select.replaceChildren(new Option(
                    options.length ? `Select ${labels[field].toLowerCase()}` : `No ${labels[field].toLowerCase()} options available`,
                    ''
                ));
                options.forEach((option) => select.add(new Option(option.name, option.id)));
                select.disabled = options.length === 0;
                status.textContent = options.length
                    ? `Choose a ${labels[field].toLowerCase()}.`
                    : `No ${labels[field].toLowerCase()} options are available for this selection.`;

                if (preferredValue !== null && preferredValue !== undefined && preferredValue !== '') {
                    const matchingOption = options.find((option) => String(option.id) === String(preferredValue));
                    if (matchingOption) {
                        select.value = String(matchingOption.id);
                    }
                }

                return options.length > 0;
            } catch (error) {
                if (requestVersions[field] !== version) {
                    return false;
                }

                select.replaceChildren(new Option(`Unable to load ${labels[field].toLowerCase()} options`, ''));
                select.disabled = true;
                status.textContent =
                    `Unable to load ${labels[field].toLowerCase()} options. Change the parent selection to try again.`;
                return false;
            } finally {
                if (requestVersions[field] === version) {
                    select.removeAttribute('aria-busy');
                }
            }
        }

        async function restoreOldSelections() {
            for (const parentField of Object.keys(nextField)) {
                const parent = document.getElementById(parentField);
                if (!parent.value) {
                    return;
                }

                const childField = nextField[parentField];
                const loaded = await loadLocation(parentField, oldSelections[childField]);
                if (!loaded || !document.getElementById(childField).value) {
                    return;
                }
            }
        }

        function updateAddressMode() {
            const isNewAddressSelected = document.querySelector(
                'input[name="address_mode"]:checked'
            )?.value === 'new';

            existingFields.disabled = isNewAddressSelected;
            newFields.disabled = !isNewAddressSelected;
            newFields.hidden = !isNewAddressSelected;
            notice.hidden = !isNewAddressSelected;
            notice.classList.toggle('hidden', !isNewAddressSelected);

            if (isNewAddressSelected && !wasNewAddressSelected) {
                restoreOldSelections();
            }
            wasNewAddressSelected = isNewAddressSelected;
        }

        Object.keys(nextField).forEach((parentField) => {
            document.getElementById(parentField).addEventListener('change', () => {
                resetDescendants(parentField);
                loadLocation(parentField);
            });
        });

        modeInputs.forEach((input) => input.addEventListener('change', updateAddressMode));
        updateAddressMode();
    })();
</script>
@endif
<script>
    (() => {
        const additionalImagesInput = document.getElementById('additional-property-images');
        const additionalImagesHelp = document.getElementById('additional-property-images-help');
        const additionalImagePreviews = document.getElementById('additional-property-image-previews');
        const imageDropzone = document.getElementById('property-image-dropzone');
        const browseImagesButton = document.getElementById('browse-property-images');

        if (additionalImagesInput && additionalImagesHelp) {
            const remainingSlots = Number(additionalImagesInput.dataset.remainingSlots || 0);
            let previewUrls = [];

            const renderAdditionalImagePreviews = () => {
                previewUrls.forEach((url) => URL.revokeObjectURL(url));
                previewUrls = [];
                additionalImagePreviews?.replaceChildren();

                const files = Array.from(additionalImagesInput.files || []);
                if (!additionalImagePreviews || files.length === 0) {
                    additionalImagePreviews?.classList.add('hidden');
                    return;
                }

                additionalImagePreviews.classList.remove('hidden');

                files.forEach((file, fileIndex) => {
                    const card = document.createElement('figure');
                    card.className = 'overflow-hidden rounded-lg border border-semantic-border bg-white';
                    card.setAttribute('role', 'listitem');

                    const frame = document.createElement('div');
                    frame.className = 'relative aspect-[4/3] bg-slate-100';

                    const image = document.createElement('img');
                    const fallback = document.createElement('div');
                    const previewUrl = URL.createObjectURL(file);

                    image.src = previewUrl;
                    image.alt = `Preview of ${file.name}`;
                    image.className = 'h-full w-full object-cover';
                    previewUrls.push(previewUrl);

                    fallback.className = 'hidden h-full w-full items-center justify-center p-3 text-center text-xs text-semantic-text-muted';
                    fallback.textContent = 'Preview unavailable';
                    image.addEventListener('error', () => {
                        image.classList.add('hidden');
                        fallback.classList.remove('hidden');
                        fallback.classList.add('flex');
                    }, { once: true });

                    const removeButton = document.createElement('button');
                    removeButton.type = 'button';
                    removeButton.className = 'absolute right-2 top-2 flex h-7 w-7 items-center justify-center rounded-md border border-semantic-border bg-white/95 text-semantic-text-primary shadow-sm transition-colors hover:bg-rose-600 hover:text-white focus:outline-none focus:ring-2 focus:ring-rose-400';
                    removeButton.setAttribute('aria-label', `Remove ${file.name}`);
                    removeButton.textContent = '×';
                    removeButton.addEventListener('click', () => {
                        const transfer = new DataTransfer();
                        Array.from(additionalImagesInput.files || []).forEach((selectedFile, index) => {
                            if (index !== fileIndex) {
                                transfer.items.add(selectedFile);
                            }
                        });

                        additionalImagesInput.files = transfer.files;
                        additionalImagesInput.dispatchEvent(new Event('change', { bubbles: true }));
                    });

                    frame.append(image, fallback, removeButton);

                    const caption = document.createElement('figcaption');
                    caption.className = 'truncate px-3 py-2 text-xs text-semantic-text-muted';
                    caption.textContent = file.name;
                    caption.title = file.name;

                    card.append(frame, caption);
                    additionalImagePreviews.append(card);
                });
            };

            additionalImagesInput.addEventListener('change', () => {
                renderAdditionalImagePreviews();

                const selectedCount = additionalImagesInput.files?.length || 0;

                if (selectedCount > remainingSlots) {
                    additionalImagesHelp.textContent = `You selected ${selectedCount} images, but only ${remainingSlots} gallery slot${remainingSlots === 1 ? '' : 's'} remain. Select fewer images before saving.`;
                    return;
                }

                additionalImagesHelp.textContent = selectedCount > 0
                    ? `${selectedCount} image${selectedCount === 1 ? '' : 's'} selected. Previews appear above; click Save changes below to add them. Existing gallery images will be kept.`
                    : `Add up to ${remainingSlots} additional JPG, PNG, or WebP images, up to 5 MB each. Previews appear here; click Save changes below to add them. Existing gallery images will be kept.`;
            });

            if (imageDropzone && browseImagesButton && !additionalImagesInput.disabled) {
                const clearDropzoneState = () => {
                    imageDropzone.classList.remove('border-slate-500', 'bg-slate-100');
                };

                browseImagesButton.addEventListener('click', () => additionalImagesInput.click());

                imageDropzone.addEventListener('dragover', (event) => {
                    event.preventDefault();
                    if (event.dataTransfer) {
                        event.dataTransfer.dropEffect = 'copy';
                    }
                    imageDropzone.classList.add('border-slate-500', 'bg-slate-100');
                });

                imageDropzone.addEventListener('dragleave', (event) => {
                    if (!event.relatedTarget || !imageDropzone.contains(event.relatedTarget)) {
                        clearDropzoneState();
                    }
                });

                imageDropzone.addEventListener('drop', (event) => {
                    event.preventDefault();
                    clearDropzoneState();

                    const files = event.dataTransfer?.files;
                    if (!files?.length) {
                        return;
                    }

                    const transfer = new DataTransfer();
                    Array.from(files).forEach((file) => transfer.items.add(file));
                    additionalImagesInput.files = transfer.files;
                    additionalImagesInput.dispatchEvent(new Event('change', { bubbles: true }));
                });
            }
        }

        document.querySelectorAll('[data-property-gallery-image]').forEach((image) => {
            image.addEventListener('error', () => {
                image.classList.add('hidden');
                const fallback = image.parentElement?.querySelector('[data-property-gallery-fallback]');
                fallback?.classList.remove('hidden');
                fallback?.classList.add('flex');
            }, { once: true });
        });

        const galleryList = document.getElementById('gallery-sortable-items');
        const propertyEditForm = document.getElementById('property-edit-form');
        const hiddenOrderFields = document.getElementById('gallery-reorder-hidden-fields');

        if (galleryList && propertyEditForm && hiddenOrderFields) {
            let draggedItem = null;

            const syncGalleryOrder = () => {
                const items = [...galleryList.querySelectorAll('[data-gallery-sort-item]')];
                hiddenOrderFields.replaceChildren();

                items.forEach((item, index) => {
                    const position = index + 1;
                    const mediaId = item.dataset.mediaId;
                    const positionSelect = item.querySelector('[data-gallery-position]');
                    const positionLabel = item.querySelector('[data-gallery-position-label]');
                    const hiddenInput = document.createElement('input');

                    hiddenInput.type = 'hidden';
                    hiddenInput.name = 'media_ids[]';
                    hiddenInput.value = mediaId;
                    hiddenOrderFields.append(hiddenInput);

                    if (positionSelect) {
                        positionSelect.value = String(position);
                    }

                    if (positionLabel) {
                        positionLabel.textContent = `Position ${position}`;
                    }
                });
            };

            const moveItemToPosition = (item, requestedPosition) => {
                const remainingItems = [...galleryList.querySelectorAll('[data-gallery-sort-item]')]
                    .filter((candidate) => candidate !== item);
                const targetIndex = Math.max(0, Math.min(requestedPosition - 1, remainingItems.length));
                galleryList.insertBefore(item, remainingItems[targetIndex] ?? null);
                syncGalleryOrder();
            };

            galleryList.querySelectorAll('[data-gallery-drag-handle]').forEach((handle) => {
                handle.addEventListener('dragstart', (event) => {
                    draggedItem = handle.closest('[data-gallery-sort-item]');
                    if (!draggedItem) return;

                    draggedItem.classList.add('opacity-50', 'ring-2', 'ring-amber-500');
                    event.dataTransfer.effectAllowed = 'move';
                    event.dataTransfer.setData('text/plain', draggedItem.dataset.mediaId);
                });

                handle.addEventListener('dragend', () => {
                    draggedItem?.classList.remove('opacity-50', 'ring-2', 'ring-amber-500');
                    draggedItem = null;
                    syncGalleryOrder();
                });
            });

            galleryList.addEventListener('dragover', (event) => {
                if (!draggedItem) return;
                event.preventDefault();

                const targetItem = event.target.closest?.('[data-gallery-sort-item]');
                if (!targetItem || targetItem === draggedItem) return;

                const bounds = targetItem.getBoundingClientRect();
                const sameRow = event.clientY >= bounds.top && event.clientY <= bounds.bottom;
                const insertAfter = sameRow
                    ? event.clientX > bounds.left + bounds.width / 2
                    : event.clientY > bounds.top + bounds.height / 2;
                galleryList.insertBefore(draggedItem, insertAfter ? targetItem.nextSibling : targetItem);
            });

            galleryList.querySelectorAll('[data-gallery-position]').forEach((select) => {
                select.addEventListener('change', () => {
                    const item = select.closest('[data-gallery-sort-item]');
                    if (item) moveItemToPosition(item, Number(select.value));
                });
            });

            syncGalleryOrder();
        }

    })();
</script>
@endsection
