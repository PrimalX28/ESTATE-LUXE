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