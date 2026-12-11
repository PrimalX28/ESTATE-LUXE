@php($property = $data ?? null)

<div class="grid gap-5 sm:grid-cols-2">

    {{-- Property Category --}}
    <div class="space-y-1.5">
        <label for="category_id" class="field-label">
            Property Category <span class="text-rose-600">*</span>
        </label>

        <select id="category_id" name="category_id" class="input-control" required>
            <option value="">Select category</option>
            @foreach ($categoryDropdown ?? [] as $id => $name)
                <option value="{{ $id }}"
                    @selected((string) old('category_id', $property?->category_id) === (string) $id)>
                    {{ $name }}
                </option>
            @endforeach
        </select>

        <x-input-error :messages="$errors->get('category_id')" />
    </div>

    {{-- Property Owner --}}
    <div class="space-y-1.5">
        <label for="owner_id" class="field-label">
            Property Owner <span class="text-rose-600">*</span>
        </label>

        <select id="owner_id" name="owner_id" class="input-control" required>
            <option value="">Select owner</option>
            @foreach ($ownerDropdown ?? [] as $id => $name)
                <option value="{{ $id }}"
                    @selected((string) old('owner_id', $property?->owner_id) === (string) $id)>
                    {{ $name }}
                </option>
            @endforeach
        </select>

        <x-input-error :messages="$errors->get('owner_id')" />
    </div>

    {{-- Address --}}
    <div class="space-y-1.5 sm:col-span-2">
        <label for="address_id" class="field-label">
            Address <span class="text-rose-600">*</span>
        </label>

        <select id="address_id" name="address_id" class="input-control" required>
            <option value="">Select address</option>
            @foreach ($addressDropdown ?? [] as $id => $address)
                <option value="{{ $id }}"
                    @selected((string) old('address_id', $property?->address_id) === (string) $id)>
                    {{ $address }}
                </option>
            @endforeach
        </select>

        <x-input-error :messages="$errors->get('address_id')" />
    </div>

    {{-- Title --}}
    <x-crud.field
        name="title"
        label="Property Title"
        :value="$property?->title"
        placeholder="Modern Apartment in Yangon"
        maxlength="255"
        is-required
    />

    {{-- Area --}}
    <x-crud.field
        name="area"
        label="Area"
        type="number"
        :value="$property?->area"
        min="0"
        step="0.01"
    />

    {{-- Area Unit --}}
    <x-crud.field
        name="area_unit"
        label="Area Unit"
        :value="$property?->area_unit"
        placeholder="sqft"
        maxlength="20"
    />

    {{-- Bedrooms --}}
    <x-crud.field
        name="bedrooms"
        label="Bedrooms"
        type="number"
        :value="$property?->bedrooms"
        min="0"
    />

    {{-- Bathrooms --}}
    <x-crud.field
        name="bathrooms"
        label="Bathrooms"
        type="number"
        :value="$property?->bathrooms"
        min="0"
        step="0.5"
    />

    {{-- Garage Spaces --}}
    <x-crud.field
        name="garage_spaces"
        label="Garage Spaces"
        type="number"
        :value="$property?->garage_spaces ?? 0"
        min="0"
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
    />

    @if (! $property)
        @php($isAgentCreation = isset($activeRole) && $activeRole?->name === 'Agent')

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
            @php($selectedCurrency = old('currency', $defaultCurrency ?? 'MMK'))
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
    <div class="space-y-3 sm:col-span-2">
        <label for="image" class="field-label">
            Property Image
        </label>

        @if ($property && $property->media()->exists())
            <img
                src="{{ route('properties.image', $property->id) }}"
                alt="Current property image"
                class="h-48 w-auto rounded-lg border border-slate-200 object-cover"
            />
        @endif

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

</div>