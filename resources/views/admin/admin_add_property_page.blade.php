@extends('layouts.app')

@section('title', 'Add New Property')
@section('description', 'Register a new property in the ESTATE LUXE system.')

@push('head')

  <!-- Google Fonts: Plus Jakarta Sans (Headings) & Inter (Body / Inputs) -->
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link
    href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Plus+Jakarta+Sans:wght@500;600;700&display=swap"
    rel="stylesheet"
  />

  <!-- Tailwind CSS -->
  <script src="https://cdn.tailwindcss.com"></script>
  <script>
    tailwind.config = {
      theme: {
        extend: {
          colors: {
            luxe: {
              primary: '#0F172A',
              secondary: '#1E293B',
              bg: '#F8F9FA',
              accent: '#C6A15B',
              accentHover: '#9D7B43',
              surface: '#FFFFFF',
              text: '#0F172A',
              muted: '#64748B',
              border: '#E2E8F0',
            },
          },
          fontFamily: {
            heading: ['"Plus Jakarta Sans"', 'sans-serif'],
            sans: ['Inter', 'sans-serif'],
          },
        },
      },
    };
  </script>
  <style>
    /* Typography & Base Rules */
    body {
      font-family: 'Inter', sans-serif;
      background-color: #F8F9FA;
      color: #0F172A;
      -webkit-font-smoothing: antialiased;
      overflow-x: hidden;
    }

    h1, h2, h3, h4, .font-heading {
      font-family: 'Plus Jakarta Sans', sans-serif;
    }

    /* Consistent Input & Select Styling matching Tailwind form design tokens */
    .luxe-input {
      height: 2.625rem; /* 42px consistent control height */
      width: 100%;
      border-radius: 0.5rem;
      border: 1px solid #E2E8F0;
      background-color: #FFFFFF;
      padding: 0.5rem 0.75rem;
      font-size: 0.875rem;
      line-height: 1.25rem;
      color: #0F172A;
      transition: border-color 0.15s ease, box-shadow 0.15s ease;
    }

    .luxe-input::placeholder {
      color: #94A3B8;
    }

    .luxe-input:focus {
      outline: none;
      border-color: #0F172A;
      box-shadow: 0 0 0 3px rgba(15, 23, 42, 0.08);
    }

    .luxe-input:disabled {
      background-color: #F8F9FA;
      color: #94A3B8;
      cursor: not-allowed;
    }

    .luxe-input.is-invalid {
      border-color: #DC2626;
      background-color: #FEF2F2;
    }

    .luxe-input.is-invalid:focus {
      box-shadow: 0 0 0 3px rgba(220, 38, 38, 0.12);
    }

    select.luxe-input {
      appearance: none;
      background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 24 24' stroke='%2364748B' stroke-width='1.75'%3E%3Cpath stroke-linecap='round' stroke-linejoin='round' d='M19 9l-7 7-7-7'/%3E%3C/svg%3E");
      background-repeat: no-repeat;
      background-position: right 0.75rem center;
      background-size: 1rem;
      padding-right: 2.25rem;
    }

    textarea.luxe-input {
      height: auto;
      min-height: 7.5rem;
      padding-top: 0.625rem;
      padding-bottom: 0.625rem;
    }

    /* Feature Selection Card */
    .feature-checkbox:checked + .feature-card {
      border-color: #0F172A;
      background-color: #F8FAFC;
    }

    .feature-checkbox:checked + .feature-card .feature-check-box {
      background-color: #0F172A;
      border-color: #0F172A;
      color: #FFFFFF;
    }

    .feature-checkbox:checked + .feature-card .feature-check-box svg {
      opacity: 1;
    }

    .feature-checkbox:focus-visible + .feature-card {
      box-shadow: 0 0 0 3px rgba(198, 161, 91, 0.28);
    }

    /* Custom subtle scrollbar */
    ::-webkit-scrollbar {
      width: 6px;
      height: 6px;
    }
    ::-webkit-scrollbar-track {
      background: transparent;
    }
    ::-webkit-scrollbar-thumb {
      background: #CBD5E1;
      border-radius: 9999px;
    }
  </style>
@endpush

@section('content')
  <div class="mx-auto max-w-5xl py-2 sm:py-2 lg:py-0">
          <!-- A. Page Header -->
          <div class="mb-6 sm:mb-8 flex justify-end">
            <a
              href="{{ route('role.property-management', ['roleSlug' => $roleSlug]) }}"
              class="inline-flex items-center justify-center gap-2 px-3.5 py-2.5 rounded-lg border border-luxe-border bg-white text-sm font-medium text-luxe-text hover:bg-slate-50 transition-colors w-full sm:w-auto"
            >
              <svg class="w-4 h-4 text-luxe-muted" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                <path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
              </svg>
              <span>Back to Properties</span>
            </a>
          </div>

          @if ($errors->any())
            <div role="alert" class="mb-6 rounded-xl border border-red-200 bg-red-50 p-4">
              <div class="flex items-start gap-3">
                <svg class="w-5 h-5 text-red-600 shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <div class="text-xs sm:text-sm text-red-800">
                  <p class="font-semibold text-red-900">Please review the highlighted fields before submitting.</p>
                  <ul class="mt-1.5 list-disc list-inside space-y-0.5 text-red-700">
                    @foreach ($errors->all() as $error)
                      <li>{{ $error }}</li>
                    @endforeach
                  </ul>
                </div>
              </div>
            </div>
          @endif

          <!-- =============================================================== -->
          <!-- B. PROPERTY INFORMATION FORM                                    -->
          <!-- =============================================================== -->
          <form
            id="add-property-form"
            action="{{ route('properties.store') }}"
            method="POST"
            enctype="multipart/form-data"
            novalidate
            class="space-y-6"
          >
            @csrf

            <!-- ============================================================= -->
            <!-- SECTION 1: BASIC INFORMATION                                  -->
            <!-- ============================================================= -->
            <section class="bg-white rounded-xl border border-luxe-border shadow-xs">
              <div class="px-5 sm:px-6 py-4 border-b border-luxe-border flex items-start justify-between gap-4">
                <div>
                  <div class="flex items-center gap-2">
                    <span class="text-xs font-semibold uppercase tracking-wider text-luxe-accent">01</span>
                    <h2 class="font-heading text-base font-semibold text-luxe-text">Basic Information</h2>
                  </div>
                  <p class="mt-0.5 text-xs text-luxe-muted">
                    Core identity, classification, and descriptive summary of the property.
                  </p>
                </div>
                <span class="text-xs text-luxe-muted shrink-0">
                  <span class="text-red-600">*</span> Required
                </span>
              </div>

              <div class="p-5 sm:p-6 space-y-5">
                <!-- Property Title -->
                <div>
                  <label for="title" class="block text-sm font-medium text-luxe-text mb-1.5">
                    Property Title <span class="text-red-600">*</span>
                  </label>
                  <input
                    type="text"
                    id="title"
                    name="title"
                    required
                    maxlength="180"
                    value="{{ old('title') }}"
                    placeholder="e.g., Golden Valley Modern Residence"
                    class="luxe-input"
                  />
                  <p class="mt-1.5 text-xs text-luxe-muted">
                    Use a clear, descriptive name that identifies the property across listings and internal records.
                  </p>
                  <p id="error-title" class="hidden mt-1.5 text-xs text-red-600 font-medium">
                    The property title field is required.
                  </p>
                </div>

                <!-- Category, Property Type & Listing Purpose -->
                <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                  <!-- Property Category -->
                  <div>
                    <label for="category_id" class="block text-sm font-medium text-luxe-text mb-1.5">
                      Property Category <span class="text-red-600">*</span>
                    </label>
                    <select id="category_id" name="category_id" required class="luxe-input">
                      <option value="">Select category</option>
                      @forelse ($categoryDropdown as $id => $name)
                        <option value="{{ $id }}" {{ (string) old('category_id') === (string) $id ? 'selected' : '' }}>
                          {{ $name }}
                        </option>
                      @empty
                        <option value="" selected disabled>No property categories are available.</option>
                      @endforelse
                    </select>
                    <p id="error-category_id" class="hidden mt-1.5 text-xs text-red-600 font-medium">
                      Please select a property category.
                    </p>
                  </div>

                  <!-- Property Type -->
                  <div>
                    <label for="property_type_id" class="block text-sm font-medium text-luxe-text mb-1.5">
                      Property Type <span class="text-luxe-muted">(optional)</span>
                    </label>
                    <select id="property_type_id" name="property_type_id" class="luxe-input">
                      <option value="">Select property type</option>
                      @foreach ($propertyTypeDropdown as $propertyType)
                        <option
                          value="{{ $propertyType->id }}"
                          data-category-id="{{ $propertyType->property_category_id }}"
                          @selected((string) old('property_type_id') === (string) $propertyType->id)
                        >
                          {{ $propertyType->name }}
                        </option>
                      @endforeach
                    </select>
                    <p id="error-property_type_id" @class(['mt-1.5 text-xs text-red-600 font-medium', 'hidden' => ! $errors->has('property_type_id')])>
                      {{ $errors->first('property_type_id') }}
                    </p>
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

                  <!-- Listing Purpose (Sale / Rental) -->
                  <div>
                    <label for="listing_purpose" class="block text-sm font-medium text-luxe-text mb-1.5">
                      Listing Purpose <span class="text-red-600">*</span>
                    </label>
                    <select id="listing_purpose" name="purpose" class="luxe-input">
                      <option value="">Select purpose</option>
                      <option value="sale" {{ old('purpose') === 'sale' ? 'selected' : '' }}>For Sale</option>
                      <option value="rent" {{ old('purpose') === 'rent' ? 'selected' : '' }}>For Rental</option>
                    </select>
                    <p id="error-listing_purpose" class="hidden mt-1.5 text-xs text-red-600 font-medium">
                      Please choose whether this listing is for sale or rental.
                    </p>
                  </div>
                </div>

                <!-- Property Description -->
                <div>
                  <div class="flex items-center justify-between mb-1.5">
                    <label for="description" class="block text-sm font-medium text-luxe-text">
                      Property Description
                    </label>
                    <span id="description-char-count" class="text-xs text-luxe-muted">0 / 2,000</span>
                  </div>
                  <textarea
                    id="description"
                    name="description"
                    rows="5"
                    maxlength="2000"
                    placeholder="Describe architectural highlights, layout configuration, surroundings, and key condition notes..."
                    class="luxe-input"
                  >{{ old('description') }}</textarea>
                  <p id="error-description" class="hidden mt-1.5 text-xs text-red-600 font-medium">
                    Please enter a property description.
                  </p>
                </div>
                @include('properties._featured_control', ['featuredProperty' => null])
              </div>
            </section>

            <!-- ============================================================= -->
            <!-- SECTION 2: PROPERTY LOCATION                                  -->
            <!-- ============================================================= -->
            <section class="bg-white rounded-xl border border-luxe-border shadow-xs">
              <div class="px-5 sm:px-6 py-4 border-b border-luxe-border">
                <div class="flex items-center gap-2">
                  <span class="text-xs font-semibold uppercase tracking-wider text-luxe-accent">02</span>
                  <h2 class="font-heading text-base font-semibold text-luxe-text">Property Location</h2>
                </div>
                <p class="mt-0.5 text-xs text-luxe-muted">
                  Enter the property's geographic location and address details.
                </p>
              </div>

              <div class="p-5 sm:p-6 space-y-8">
                <div>
                  <div class="mb-4">
                    <h3 class="text-sm font-semibold text-luxe-text">Geographic Location</h3>
                    <p class="mt-1 text-xs text-luxe-muted">Choose each area in sequence to load its available locations.</p>
                  </div>

                  <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                    <div>
                      <label for="country_id" class="block text-sm font-medium text-luxe-text mb-1.5">
                        Country <span class="text-red-600" aria-hidden="true">*</span>
                      </label>
                      <select
                        id="country_id"
                        name="country_id"
                        required
                        class="luxe-input @if ($errors->has('country_id')) is-invalid @endif"
                        aria-describedby="error-country_id"
                        @if ($errors->has('country_id')) aria-invalid="true" @endif
                      >
                        @if ($countries->isEmpty())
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
                      <p id="error-country_id" @class(['mt-1.5 text-xs text-red-600 font-medium', 'hidden' => ! $errors->has('country_id')])>
                        {{ $errors->first('country_id') }}
                      </p>
                    </div>

                    @foreach ([
                      'state_id' => ['State / Region', 'Select a country first.'],
                      'district_id' => ['District', 'Select a state / region first.'],
                      'township_id' => ['Township', 'Select a district first.'],
                      'ward_id' => ['Ward', 'Select a township first.'],
                    ] as $field => [$label, $initialStatus])
                      <div>
                        <label for="{{ $field }}" class="block text-sm font-medium text-luxe-text mb-1.5">
                          {{ $label }} <span class="text-red-600" aria-hidden="true">*</span>
                        </label>
                        <select
                          id="{{ $field }}"
                          name="{{ $field }}"
                          required
                          disabled
                          class="luxe-input @if ($errors->has($field)) is-invalid @endif"
                          aria-describedby="{{ $field }}-status error-{{ $field }}"
                          @if ($errors->has($field)) aria-invalid="true" @endif
                        >
                          <option value="">Select {{ strtolower($label) }}</option>
                        </select>
                        <p id="{{ $field }}-status" class="mt-1.5 text-xs text-luxe-muted" aria-live="polite">
                          {{ $initialStatus }}
                        </p>
                        <p id="error-{{ $field }}" @class(['mt-1.5 text-xs text-red-600 font-medium', 'hidden' => ! $errors->has($field)])>
                          {{ $errors->first($field) }}
                        </p>
                      </div>
                    @endforeach
                  </div>
                </div>

                <details
                  class="border-t border-luxe-border pt-6"
                  @if ($errors->hasAny(['block', 'building_name', 'house_number', 'street_name', 'unit', 'address_line', 'postal_code'])) open @endif
                >
                  <summary class="cursor-pointer text-sm font-semibold text-luxe-text">
                    Address Details
                    <span class="ml-1 text-xs font-medium text-luxe-muted">Optional</span>
                    <span class="mt-1 block text-xs font-normal text-luxe-muted">Enter the available street and building details. Fields are optional.</span>
                  </summary>

                  <div class="mt-4 grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-5">
                    @foreach ([
                      'block' => ['Block', 100, 'Enter block, if known'],
                      'building_name' => ['Building Name', 150, 'Enter building name, if known'],
                      'house_number' => ['House Number', 50, 'Enter house number, if known'],
                      'street_name' => ['Street Name', 150, 'Enter street name, if known'],
                      'unit' => ['Unit', 50, 'Enter unit, if applicable'],
                      'address_line' => ['Additional Address', 255, 'Enter other address details, if needed'],
                      'postal_code' => ['Postal Code', 20, 'Enter postal code, if known'],
                    ] as $field => [$label, $maxLength, $placeholder])
                      <div>
                        <label for="{{ $field }}" class="block text-sm font-medium text-luxe-text mb-1.5">
                          {{ $label }}
                          <span class="ml-1 text-xs font-medium text-luxe-muted">Optional</span>
                        </label>
                        <input
                          type="text"
                          id="{{ $field }}"
                          name="{{ $field }}"
                          maxlength="{{ $maxLength }}"
                          placeholder="{{ $placeholder }}"
                          value="{{ old($field) }}"
                          class="luxe-input @if ($errors->has($field)) is-invalid @endif"
                          aria-describedby="error-{{ $field }}"
                          @if ($errors->has($field)) aria-invalid="true" @endif
                        />
                        <p id="error-{{ $field }}" @class(['mt-1.5 text-xs text-red-600 font-medium', 'hidden' => ! $errors->has($field)])>
                          {{ $errors->first($field) }}
                        </p>
                      </div>
                    @endforeach
                  </div>
                </details>
              </div>
            </section>

            <!-- ============================================================= -->
            <!-- SECTION 3: PROPERTY DETAILS                                   -->
            <!-- ============================================================= -->
            <section class="bg-white rounded-xl border border-luxe-border shadow-xs">
              <div class="px-5 sm:px-6 py-4 border-b border-luxe-border">
                <div class="flex items-center gap-2">
                  <span class="text-xs font-semibold uppercase tracking-wider text-luxe-accent">03</span>
                  <h2 class="font-heading text-base font-semibold text-luxe-text">Property Details</h2>
                </div>
                <p class="mt-0.5 text-xs text-luxe-muted">
                  Physical specifications, dimensions, and construction attributes.
                </p>
              </div>

              <div class="p-5 sm:p-6">
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
                  <!-- Bedrooms -->
                  <div>
                    <label for="bedrooms" class="block text-sm font-medium text-luxe-text mb-1.5">
                      Bedrooms
                    </label>
                    <input
                      type="number"
                      id="bedrooms"
                      name="bedrooms"
                      min="0"
                      max="50"
                      step="1"
                      value="{{ old('bedrooms') }}"
                      placeholder="e.g., 4"
                      class="luxe-input"
                    />
                  </div>

                  <!-- Bathrooms -->
                  <div>
                    <label for="bathrooms" class="block text-sm font-medium text-luxe-text mb-1.5">
                      Bathrooms
                    </label>
                    <input
                      type="number"
                      id="bathrooms"
                      name="bathrooms"
                      min="0"
                      max="99.9"
                      step="0.1"
                      value="{{ old('bathrooms') }}"
                      placeholder="e.g., 5"
                      class="luxe-input"
                    />
                  </div>

                  <!-- Garage Spaces -->
                  <div>
                    <label for="garage_spaces" class="block text-sm font-medium text-luxe-text mb-1.5">
                      Garage Spaces
                    </label>
                    <input
                      type="number"
                      id="garage_spaces"
                      name="garage_spaces"
                      min="0"
                      step="1"
                      value="{{ old('garage_spaces', 0) }}"
                      required
                      placeholder="0"
                      class="luxe-input"
                    />
                  </div>

                  <!-- Land Area -->
                  <div>
                    <label for="land_area" class="block text-sm font-medium text-luxe-text mb-1.5">
                      Land Area
                    </label>
                    <input
                      type="number"
                      id="land_area"
                      name="land_area"
                      min="0.01"
                      max="99999999.99"
                      step="0.01"
                      value="{{ old('land_area') }}"
                      placeholder="e.g., 5400"
                      class="luxe-input @if ($errors->has('land_area')) is-invalid @endif"
                      @if ($errors->has('land_area')) aria-invalid="true" aria-describedby="error-land_area" @endif
                    />
                    <p id="error-land_area" @class(['mt-1.5 text-xs text-red-600 font-medium', 'hidden' => ! $errors->has('land_area')])>
                      {{ $errors->first('land_area') }}
                    </p>
                  </div>

                  <div>
                    <label for="land_area_unit" class="block text-sm font-medium text-luxe-text mb-1.5">
                      Land Area Unit
                    </label>
                    <select
                      id="land_area_unit"
                      name="land_area_unit"
                      class="luxe-input @if ($errors->has('land_area_unit')) is-invalid @endif"
                      @if ($errors->has('land_area_unit')) aria-invalid="true" aria-describedby="error-land_area_unit" @endif
                    >
                      <option value="">Select unit</option>
                      <option value="sqft" @selected(old('land_area_unit') === 'sqft')>sq ft</option>
                      <option value="sqm" @selected(old('land_area_unit') === 'sqm')>sq m</option>
                      <option value="acre" @selected(old('land_area_unit') === 'acre')>acre</option>
                      <option value="hectare" @selected(old('land_area_unit') === 'hectare')>hectare</option>
                    </select>
                    <p id="error-land_area_unit" @class(['mt-1.5 text-xs text-red-600 font-medium', 'hidden' => ! $errors->has('land_area_unit')])>
                      {{ $errors->first('land_area_unit') }}
                    </p>
                  </div>

                  <!-- Floor Area -->
                  <div>
                    <label for="floor_area" class="block text-sm font-medium text-luxe-text mb-1.5">
                      Floor Area
                    </label>
                    <input
                      type="number"
                      id="floor_area"
                      name="floor_area"
                      min="0.01"
                      max="99999999.99"
                      step="0.01"
                      value="{{ old('floor_area') }}"
                      placeholder="e.g., 3850"
                      class="luxe-input @if ($errors->has('floor_area')) is-invalid @endif"
                      @if ($errors->has('floor_area')) aria-invalid="true" aria-describedby="error-floor_area" @endif
                    />
                    <p id="error-floor_area" @class(['mt-1.5 text-xs text-red-600 font-medium', 'hidden' => ! $errors->has('floor_area')])>
                      {{ $errors->first('floor_area') }}
                    </p>
                  </div>

                  <div>
                    <label for="floor_area_unit" class="block text-sm font-medium text-luxe-text mb-1.5">
                      Floor Area Unit
                    </label>
                    <select
                      id="floor_area_unit"
                      name="floor_area_unit"
                      class="luxe-input @if ($errors->has('floor_area_unit')) is-invalid @endif"
                      @if ($errors->has('floor_area_unit')) aria-invalid="true" aria-describedby="error-floor_area_unit" @endif
                    >
                      <option value="">Select unit</option>
                      <option value="sqft" @selected(old('floor_area_unit') === 'sqft')>sq ft</option>
                      <option value="sqm" @selected(old('floor_area_unit') === 'sqm')>sq m</option>
                    </select>
                    <p id="error-floor_area_unit" @class(['mt-1.5 text-xs text-red-600 font-medium', 'hidden' => ! $errors->has('floor_area_unit')])>
                      {{ $errors->first('floor_area_unit') }}
                    </p>
                  </div>

                  <!-- Year Built -->
                  <div>
                    <label for="year_built" class="block text-sm font-medium text-luxe-text mb-1.5">
                      Year Built
                    </label>
                    <input
                      type="number"
                      id="year_built"
                      min="1900"
                      max="2030"
                      step="1"
                      placeholder="e.g., 2023"
                      class="luxe-input"
                    />
                  </div>
                </div>
              </div>
            </section>

            <!-- ============================================================= -->
            <!-- SECTION 4: PROPERTY FEATURES                                  -->
            <!-- Populated from existing `property_features` table in Blade    -->
            <!-- ============================================================= -->
            <section class="bg-white rounded-xl border border-luxe-border shadow-xs">
              <div class="px-5 sm:px-6 py-4 border-b border-luxe-border flex flex-wrap items-center justify-between gap-2">
                <div>
                  <div class="flex items-center gap-2">
                    <span class="text-xs font-semibold uppercase tracking-wider text-luxe-accent">04</span>
                    <h2 class="font-heading text-base font-semibold text-luxe-text">Property Features</h2>
                  </div>
                  <p class="mt-0.5 text-xs text-luxe-muted">
                    Select all amenities and building features available with this property.
                  </p>
                </div>
                <span id="selected-features-count" class="text-xs font-medium text-luxe-muted bg-slate-100 px-2.5 py-1 rounded-md">
                  0 selected
                </span>
              </div>

              <div class="p-5 sm:p-6">
                <!-- Blade loop: @@foreach($features as $feature) -->
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                  <label class="cursor-pointer select-none">
                    <input type="checkbox" value="1" class="sr-only feature-checkbox" />
                    <div class="feature-card flex items-center gap-3 p-3.5 rounded-lg border border-luxe-border hover:border-slate-300 transition-colors">
                      <span class="feature-check-box w-4 h-4 rounded border border-slate-300 flex items-center justify-center shrink-0 transition-colors">
                        <svg class="w-3 h-3 opacity-0 transition-opacity" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                          <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                        </svg>
                      </span>
                      <span class="text-sm font-medium text-luxe-text">Air Conditioning</span>
                    </div>
                  </label>

                  <label class="cursor-pointer select-none">
                    <input type="checkbox" value="2" class="sr-only feature-checkbox" />
                    <div class="feature-card flex items-center gap-3 p-3.5 rounded-lg border border-luxe-border hover:border-slate-300 transition-colors">
                      <span class="feature-check-box w-4 h-4 rounded border border-slate-300 flex items-center justify-center shrink-0 transition-colors">
                        <svg class="w-3 h-3 opacity-0 transition-opacity" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                          <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                        </svg>
                      </span>
                      <span class="text-sm font-medium text-luxe-text">Parking</span>
                    </div>
                  </label>

                  <label class="cursor-pointer select-none">
                    <input type="checkbox" value="3" class="sr-only feature-checkbox" />
                    <div class="feature-card flex items-center gap-3 p-3.5 rounded-lg border border-luxe-border hover:border-slate-300 transition-colors">
                      <span class="feature-check-box w-4 h-4 rounded border border-slate-300 flex items-center justify-center shrink-0 transition-colors">
                        <svg class="w-3 h-3 opacity-0 transition-opacity" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                          <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                        </svg>
                      </span>
                      <span class="text-sm font-medium text-luxe-text">Swimming Pool</span>
                    </div>
                  </label>

                  <label class="cursor-pointer select-none">
                    <input type="checkbox" value="4" class="sr-only feature-checkbox" />
                    <div class="feature-card flex items-center gap-3 p-3.5 rounded-lg border border-luxe-border hover:border-slate-300 transition-colors">
                      <span class="feature-check-box w-4 h-4 rounded border border-slate-300 flex items-center justify-center shrink-0 transition-colors">
                        <svg class="w-3 h-3 opacity-0 transition-opacity" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                          <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                        </svg>
                      </span>
                      <span class="text-sm font-medium text-luxe-text">Garden</span>
                    </div>
                  </label>

                  <label class="cursor-pointer select-none">
                    <input type="checkbox" value="5" class="sr-only feature-checkbox" />
                    <div class="feature-card flex items-center gap-3 p-3.5 rounded-lg border border-luxe-border hover:border-slate-300 transition-colors">
                      <span class="feature-check-box w-4 h-4 rounded border border-slate-300 flex items-center justify-center shrink-0 transition-colors">
                        <svg class="w-3 h-3 opacity-0 transition-opacity" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                          <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                        </svg>
                      </span>
                      <span class="text-sm font-medium text-luxe-text">24/7 Security</span>
                    </div>
                  </label>

                  <label class="cursor-pointer select-none">
                    <input type="checkbox" value="6" class="sr-only feature-checkbox" />
                    <div class="feature-card flex items-center gap-3 p-3.5 rounded-lg border border-luxe-border hover:border-slate-300 transition-colors">
                      <span class="feature-check-box w-4 h-4 rounded border border-slate-300 flex items-center justify-center shrink-0 transition-colors">
                        <svg class="w-3 h-3 opacity-0 transition-opacity" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                          <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                        </svg>
                      </span>
                      <span class="text-sm font-medium text-luxe-text">Balcony</span>
                    </div>
                  </label>

                  <label class="cursor-pointer select-none">
                    <input type="checkbox" value="7" class="sr-only feature-checkbox" />
                    <div class="feature-card flex items-center gap-3 p-3.5 rounded-lg border border-luxe-border hover:border-slate-300 transition-colors">
                      <span class="feature-check-box w-4 h-4 rounded border border-slate-300 flex items-center justify-center shrink-0 transition-colors">
                        <svg class="w-3 h-3 opacity-0 transition-opacity" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                          <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                        </svg>
                      </span>
                      <span class="text-sm font-medium text-luxe-text">Elevator</span>
                    </div>
                  </label>

                  <label class="cursor-pointer select-none">
                    <input type="checkbox" value="8" class="sr-only feature-checkbox" />
                    <div class="feature-card flex items-center gap-3 p-3.5 rounded-lg border border-luxe-border hover:border-slate-300 transition-colors">
                      <span class="feature-check-box w-4 h-4 rounded border border-slate-300 flex items-center justify-center shrink-0 transition-colors">
                        <svg class="w-3 h-3 opacity-0 transition-opacity" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                          <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                        </svg>
                      </span>
                      <span class="text-sm font-medium text-luxe-text">Backup Generator</span>
                    </div>
                  </label>

                  <label class="cursor-pointer select-none">
                    <input type="checkbox" value="9" class="sr-only feature-checkbox" />
                    <div class="feature-card flex items-center gap-3 p-3.5 rounded-lg border border-luxe-border hover:border-slate-300 transition-colors">
                      <span class="feature-check-box w-4 h-4 rounded border border-slate-300 flex items-center justify-center shrink-0 transition-colors">
                        <svg class="w-3 h-3 opacity-0 transition-opacity" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                          <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                        </svg>
                      </span>
                      <span class="text-sm font-medium text-luxe-text">Furnished</span>
                    </div>
                  </label>
                </div>
              </div>
            </section>

            <!-- ============================================================= -->
            <!-- SECTION 5: PROPERTY IMAGES                                    -->
            <!-- ============================================================= -->
            <section class="bg-white rounded-xl border border-luxe-border shadow-xs">
              <div class="px-5 sm:px-6 py-4 border-b border-luxe-border flex flex-wrap items-center justify-between gap-2">
                <div>
                  <div class="flex items-center gap-2">
                    <span class="text-xs font-semibold uppercase tracking-wider text-luxe-accent">05</span>
                    <h2 class="font-heading text-base font-semibold text-luxe-text">Property Images</h2>
                  </div>
                  <p class="mt-0.5 text-xs text-luxe-muted">
                    Upload high-resolution property photography. Set one image as the primary cover photo.
                  </p>
                </div>
                <span id="image-count-badge" class="text-xs font-medium text-luxe-muted">
                  0 / 12 images
                </span>
              </div>

              <div class="p-5 sm:p-6 space-y-5">
                <!-- Hidden Primary Image Index Input for Laravel Backend -->
                <input type="hidden" id="primary_image_index" name="primary_image_index" value="" />

                <!-- Drag-and-Drop Upload Zone -->
                <div
                  id="image-dropzone"
                  tabindex="0"
                  role="button"
                  aria-label="Upload property images"
                  class="rounded-xl border-2 border-dashed border-slate-300 bg-slate-50/60 hover:bg-slate-50 hover:border-slate-400 transition-colors p-6 sm:p-8 text-center cursor-pointer focus:outline-none focus:ring-2 focus:ring-luxe-primary/20"
                >
                  <input
                    type="file"
                    id="property_images"
                    name="images[]"
                    accept="image/jpeg,image/png,image/webp"
                    multiple
                    class="sr-only"
                  />

                  <div class="mx-auto w-11 h-11 rounded-lg bg-white border border-luxe-border flex items-center justify-center text-luxe-primary mb-3">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                      <path stroke-linecap="round" stroke-linejoin="round" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
                    </svg>
                  </div>

                  <p class="text-sm font-medium text-luxe-text">
                    Drag and drop property images here
                  </p>
                  <p class="mt-1 text-xs text-luxe-muted">
                    JPG, PNG, or WebP &middot; Up to 5 MB per file &middot; Recommended 1600 &times; 1000 px
                  </p>

                  <div class="mt-4 flex flex-wrap items-center justify-center gap-2.5">
                    <button
                      type="button"
                      id="browse-files-btn"
                      class="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-luxe-primary text-white text-xs font-medium hover:bg-luxe-secondary transition-colors"
                    >
                      <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                      </svg>
                      <span>Browse Files</span>
                    </button>

                  </div>
                </div>

                <!-- Upload Feedback / Error Message -->
                <p id="error-images" class="hidden text-xs text-red-600 font-medium"></p>

                <!-- Image Gallery Preview Grid -->
                <div
                  id="image-preview-grid"
                  class="hidden grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4"
                ></div>
              </div>
            </section>

            <!-- ============================================================= -->
            <!-- SECTION 6: OWNERSHIP AND ASSIGNMENT                           -->
            <!-- ============================================================= -->
            <section class="bg-white rounded-xl border border-luxe-border shadow-xs">
              <div class="px-5 sm:px-6 py-4 border-b border-luxe-border">
                <div class="flex items-center gap-2">
                  <span class="text-xs font-semibold uppercase tracking-wider text-luxe-accent">06</span>
                  <h2 class="font-heading text-base font-semibold text-luxe-text">Ownership &amp; Assignment</h2>
                </div>
                <p class="mt-0.5 text-xs text-luxe-muted">
                  Link the registered property owner and assign a responsible ESTATE LUXE agent.
                </p>
              </div>

              <div class="p-5 sm:p-6">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                  <!-- Searchable Property Owner Selector -->
                  <div class="relative" id="owner-combobox">
                    <label for="owner_search" class="block text-sm font-medium text-luxe-text mb-1.5">
                      Property Owner <span class="text-red-600">*</span>
                    </label>
                    <input type="hidden" id="owner_id" name="owner_id" value="{{ old('owner_id') }}" />
                    <div class="relative">
                      <input
                        type="text"
                        id="owner_search"
                        autocomplete="off"
                        placeholder="Search owner by name, email, or phone..."
                        value="{{ $ownerDropdown[old('owner_id')] ?? '' }}"
                        class="luxe-input pr-9"
                      />
                      <button
                        type="button"
                        id="clear-owner-btn"
                        onclick="clearCombobox('owner')"
                        class="hidden absolute inset-y-0 right-2.5 flex items-center text-slate-400 hover:text-luxe-text"
                        aria-label="Clear selected owner"
                      >
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                          <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                      </button>
                    </div>
                    <div
                      id="owner_dropdown"
                      class="hidden absolute z-20 mt-1 w-full max-h-56 overflow-y-auto rounded-lg border border-luxe-border bg-white shadow-lg py-1 text-sm"
                    ></div>
                    @if ($ownerDropdown->isEmpty())
                      <p class="mt-1.5 text-xs text-amber-700 font-medium">
                        No property owner records are available.
                      </p>
                    @else
                      <p class="mt-1.5 text-xs text-luxe-muted">
                        Select an existing owner record from the system.
                      </p>
                    @endif
                    <p id="error-owner_id" class="hidden mt-1.5 text-xs text-red-600 font-medium">
                      Please select a registered property owner.
                    </p>
                  </div>

                  @if ($isAgentCreation)
                    <div>
                      <label for="assigned-agent-display" class="block text-sm font-medium text-luxe-text mb-1.5">
                        Assigned Agent
                      </label>
                      <input
                        type="text"
                        id="assigned-agent-display"
                        value="{{ $assignedAgent->name }}"
                        readonly
                        class="luxe-input bg-slate-50"
                        aria-readonly="true"
                      />
                      <p class="mt-1.5 text-xs text-luxe-muted">
                        This property will be assigned to your Agent account and cannot be changed.
                      </p>
                    </div>
                  @else
                  <!-- Searchable Assigned Agent Selector -->
                  <div class="relative" id="agent-combobox">
                    <label for="agent_search" class="block text-sm font-medium text-luxe-text mb-1.5">
                      Assigned Agent
                    </label>
                    <input type="hidden" id="agent_id" name="agent_id" value="{{ old('agent_id') }}" />
                    <div class="relative">
                      <input
                        type="text"
                        id="agent_search"
                        autocomplete="off"
                        placeholder="Search agent by name or specialist area..."
                        value="{{ collect($agentDropdown)->firstWhere('id', old('agent_id'))['name'] ?? '' }}"
                        class="luxe-input pr-9"
                      />
                      <button
                        type="button"
                        id="clear-agent-btn"
                        onclick="clearCombobox('agent')"
                        class="hidden absolute inset-y-0 right-2.5 flex items-center text-slate-400 hover:text-luxe-text"
                        aria-label="Clear assigned agent"
                      >
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                          <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                      </button>
                    </div>
                    <div
                      id="agent_dropdown"
                      class="hidden absolute z-20 mt-1 w-full max-h-56 overflow-y-auto rounded-lg border border-luxe-border bg-white shadow-lg py-1 text-sm"
                    ></div>
                    <p class="mt-1.5 text-xs text-luxe-muted">
                      Optional during initial registration; can be assigned or reassigned later.
                    </p>
                  </div>
                  @endif
                </div>
              </div>
            </section>

            <!-- ============================================================= -->
            <!-- SECTION 7: LISTING INFORMATION                                -->
            <!-- Pricing, Currency & Listing Availability (Separate from Approval) -->
            <!-- ============================================================= -->
            @php
              $currencyPrefixes = [
                  'MMK' => 'Ks',
                  'USD' => '$',
                  'SGD' => 'S$',
                  'THB' => '฿',
              ];
              $agencyCurrency = $defaultCurrency ?? 'MMK';
              if (! is_string($agencyCurrency) || ! isset($currencyPrefixes[$agencyCurrency])) {
                  $agencyCurrency = 'MMK';
              }
              $selectedCurrency = old('currency', $agencyCurrency);
              if (! is_string($selectedCurrency) || ! isset($currencyPrefixes[$selectedCurrency])) {
                  $selectedCurrency = $agencyCurrency;
              }
              $selectedCurrencyPrefix = $currencyPrefixes[$selectedCurrency];
            @endphp
            <section class="bg-white rounded-xl border border-luxe-border shadow-xs">
              <div class="px-5 sm:px-6 py-4 border-b border-luxe-border">
                <div class="flex items-center gap-2">
                  <span class="text-xs font-semibold uppercase tracking-wider text-luxe-accent">07</span>
                  <h2 class="font-heading text-base font-semibold text-luxe-text">Listing Information</h2>
                </div>
                <p class="mt-0.5 text-xs text-luxe-muted">
                  Commercial valuation and market availability status.
                </p>
              </div>

              <div class="p-5 sm:p-6 space-y-5">
                <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                  <!-- Currency -->
                  <div>
                    <label for="currency" class="block text-sm font-medium text-luxe-text mb-1.5">
                      Currency <span class="text-red-600">*</span>
                    </label>
                    <select id="currency" name="currency" class="luxe-input">
                      <option value="USD" data-prefix="{{ $currencyPrefixes['USD'] }}" {{ $selectedCurrency === 'USD' ? 'selected' : '' }}>USD ($)</option>
                      <option value="MMK" data-prefix="{{ $currencyPrefixes['MMK'] }}" {{ $selectedCurrency === 'MMK' ? 'selected' : '' }}>MMK (Ks)</option>
                      <option value="SGD" data-prefix="{{ $currencyPrefixes['SGD'] }}" {{ $selectedCurrency === 'SGD' ? 'selected' : '' }}>SGD (S$)</option>
                      <option value="THB" data-prefix="{{ $currencyPrefixes['THB'] }}" {{ $selectedCurrency === 'THB' ? 'selected' : '' }}>THB (&#3647;)</option>
                    </select>
                  </div>

                  <!-- Listing Price -->
                  <div>
                    <label for="price" class="block text-sm font-medium text-luxe-text mb-1.5">
                      Listing Price <span class="text-red-600">*</span>
                    </label>
                    <div class="relative">
                      <span
                        id="currency-prefix"
                        data-prefix="{{ $selectedCurrencyPrefix }}"
                        class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-xs font-semibold text-luxe-muted"
                      >
                        {{ $selectedCurrencyPrefix }}
                      </span>
                      <input
                        type="number"
                        id="price"
                        name="price"
                        min="0"
                        step="0.01"
                        required
                        value="{{ old('price') }}"
                        placeholder="e.g., 1250000"
                        class="luxe-input pl-10"
                      />
                    </div>
                    <p id="price-period-hint" class="mt-1.5 text-xs text-luxe-muted">
                      Enter total asking price (or monthly rate for rentals).
                    </p>
                    <p id="error-price" class="hidden mt-1.5 text-xs text-red-600 font-medium">
                      Please enter a valid listing price greater than zero.
                    </p>
                  </div>

                  <!-- Availability (separate from Approval Status) -->
                  <div>
                    <label for="listing_status" class="block text-sm font-medium text-luxe-text mb-1.5">
                      Availability <span class="text-red-600">*</span>
                    </label>
                    @if ($isAgentCreation)
                      <input type="hidden" name="listing_status" value="available">
                      <p class="luxe-input flex items-center bg-slate-50 text-slate-600" aria-describedby="agent-listing-status-note">
                        Available
                      </p>
                      <p id="agent-listing-status-note" class="mt-1.5 text-xs text-luxe-muted">
                        New Agent listings start as available and cannot be changed during creation.
                      </p>
                    @else
                    <select id="listing_status" name="listing_status" class="luxe-input">
                      <option value="available" {{ old('listing_status', 'available') === 'available' ? 'selected' : '' }}>Available</option>
                      <option value="reserved" {{ old('listing_status') === 'reserved' ? 'selected' : '' }}>Reserved</option>
                      <option value="sold" {{ old('listing_status') === 'sold' ? 'selected' : '' }}>Sold</option>
                      <option value="rented" {{ old('listing_status') === 'rented' ? 'selected' : '' }}>Rented</option>
                    </select>
                    <p class="mt-1.5 text-xs text-luxe-muted">
                      Indicates market availability status only.
                    </p>
                    @endif
                  </div>
                </div>

                <!-- Clear Separation Notice: System-Controlled Approval Status -->
                <div class="rounded-lg border border-slate-200 bg-slate-50 px-4 py-3 flex items-start gap-3">
                  <svg class="w-4 h-4 text-luxe-accent shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                  </svg>
                  <div class="text-xs text-luxe-muted leading-relaxed">
                    <span class="font-semibold text-luxe-text">Approval Status Policy:</span>
                    Property approval status is managed separately from listing availability.                     @if ($isAgentCreation)
                      Properties submitted by Agents are sent to an Admin for approval. New listings start as available.
                    @else
                      Properties created by an <strong class="font-medium text-luxe-text">Admin</strong> automatically receive the system's default Admin approval status upon submission.
                    @endif
                  </div>
                </div>
              </div>
            </section>

            <!-- ============================================================= -->
            <!-- 5. FORM ACTIONS                                               -->
            <!-- ============================================================= -->
            <div class="pt-2 pb-6 flex flex-col-reverse sm:flex-row sm:items-center sm:justify-between gap-3">
              <a
                href="#properties"
                onclick="handleCancelForm(event)"
                class="inline-flex items-center justify-center px-4 py-2.5 rounded-lg border border-luxe-border bg-white text-sm font-medium text-luxe-text hover:bg-slate-50 transition-colors w-full sm:w-auto"
              >
                Cancel
              </a>

              <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3 w-full sm:w-auto">
                <button
                  type="submit"
                  class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-lg bg-luxe-primary text-white text-sm font-medium hover:bg-luxe-secondary focus:outline-none focus:ring-2 focus:ring-luxe-primary/30 transition-colors w-full sm:w-auto"
                >
                  <svg class="w-4 h-4 text-luxe-accent" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                  </svg>
                  <span>Create Property</span>
                </button>
              </div>
            </div>
          </form>
  <!-- Non-intrusive Toast Notification -->
  <div
    id="luxe-toast"
    role="status"
    aria-live="polite"
    class="fixed bottom-5 right-5 z-50 hidden max-w-sm rounded-xl bg-luxe-primary text-white px-4 py-3 shadow-lg border border-slate-700 text-xs sm:text-sm"
  >
    <div class="flex items-center gap-2.5">
      <span class="w-2 h-2 rounded-full bg-luxe-accent shrink-0"></span>
      <span id="luxe-toast-message">Action completed.</span>
    </div>
  </div>
  </div>
@endsection

@section('scripts')
  <!-- ======================================================================= -->
  <!-- LIGHTWEIGHT VANILLA JS (Blade-compatible, zero framework dependencies)  -->
  <!-- ======================================================================= -->
  <script>
    const currencySelect = document.getElementById('currency');
    const currencyPrefix = document.getElementById('currency-prefix');

    function updateCurrencyPrefix() {
      const selectedOption = currencySelect.options[currencySelect.selectedIndex];
      const prefix = selectedOption ? selectedOption.dataset.prefix : currencySelect.value;
      currencyPrefix.textContent = prefix;
      currencyPrefix.dataset.prefix = prefix;
    }

    currencySelect.addEventListener('change', updateCurrencyPrefix);
    updateCurrencyPrefix();

    // Cascading geographic location selectors
    (() => {
      if (!document.getElementById('country_id')) {
        return;
      }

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
          status.textContent = `Unable to load ${labels[field].toLowerCase()} options. Change the parent selection to try again.`;
          return false;
        } finally {
          if (requestVersions[field] === version) {
            select.removeAttribute('aria-busy');
          }
        }
      }

      Object.keys(nextField).forEach((parentField) => {
        document.getElementById(parentField).addEventListener('change', () => {
          resetDescendants(parentField);
          loadLocation(parentField);
        });
      });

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

      restoreOldSelections();
    })();

    // Description live character counter
    const descriptionInput = document.getElementById('description');
    const charCountLabel = document.getElementById('description-char-count');
    charCountLabel.textContent = `${descriptionInput.value.length.toLocaleString()} / 2,000`;
    descriptionInput.addEventListener('input', () => {
      charCountLabel.textContent = `${descriptionInput.value.length.toLocaleString()} / 2,000`;
    });

    // -------------------------------------------------------------------------
    // 4. Property Features Selected Counter
    // -------------------------------------------------------------------------
    const featureCheckboxes = document.querySelectorAll('.feature-checkbox');
    const selectedFeaturesCount = document.getElementById('selected-features-count');
    function updateFeatureCount() {
      const checked = document.querySelectorAll('.feature-checkbox:checked').length;
      selectedFeaturesCount.textContent = `${checked} selected`;
    }
    featureCheckboxes.forEach((cb) => cb.addEventListener('change', updateFeatureCount));

    // -------------------------------------------------------------------------
    // 5. Drag-and-Drop Image Uploader + Primary Cover Selector
    // -------------------------------------------------------------------------
    const dropzone = document.getElementById('image-dropzone');
    const fileInput = document.getElementById('property_images');
    const browseBtn = document.getElementById('browse-files-btn');
    const previewGrid = document.getElementById('image-preview-grid');
    const imageCountBadge = document.getElementById('image-count-badge');
    const primaryIndexInput = document.getElementById('primary_image_index');
    const imageErrorEl = document.getElementById('error-images');

    let uploadedImages = [];
    let primaryImageIdx = -1;
    const MAX_IMAGES = 12;
    const MAX_FILE_BYTES = 5 * 1024 * 1024;

    browseBtn.addEventListener('click', (e) => {
      e.stopPropagation();
      fileInput.click();
    });

    dropzone.addEventListener('click', () => fileInput.click());
    dropzone.addEventListener('keydown', (e) => {
      if (e.key === 'Enter' || e.key === ' ') {
        e.preventDefault();
        fileInput.click();
      }
    });

    ['dragenter', 'dragover'].forEach((evtName) => {
      dropzone.addEventListener(evtName, (e) => {
        e.preventDefault();
        dropzone.classList.add('border-luxe-primary', 'bg-slate-100/80');
      });
    });

    ['dragleave', 'drop'].forEach((evtName) => {
      dropzone.addEventListener(evtName, (e) => {
        e.preventDefault();
        dropzone.classList.remove('border-luxe-primary', 'bg-slate-100/80');
      });
    });

    dropzone.addEventListener('drop', (e) => {
      if (e.dataTransfer?.files?.length) {
        handleIncomingFiles(e.dataTransfer.files);
      }
    });

    fileInput.addEventListener('change', (e) => {
      if (e.target.files?.length) {
        handleIncomingFiles(e.target.files);
      }
    });

    function syncSelectedFiles() {
      const transfer = new DataTransfer();
      uploadedImages.forEach(({ file }) => transfer.items.add(file));
      fileInput.files = transfer.files;
      primaryIndexInput.value = uploadedImages.length ? String(primaryImageIdx) : '';
    }

    function formatBytes(bytes) {
      if (bytes < 1024) return bytes + ' B';
      if (bytes < 1024 * 1024) return (bytes / 1024).toFixed(0) + ' KB';
      return (bytes / (1024 * 1024)).toFixed(1) + ' MB';
    }

    function handleIncomingFiles(fileList) {
      imageErrorEl.classList.add('hidden');
      const files = Array.from(fileList);

      for (const file of files) {
        if (uploadedImages.length >= MAX_IMAGES) {
          imageErrorEl.textContent = `Maximum of ${MAX_IMAGES} images allowed per property.`;
          imageErrorEl.classList.remove('hidden');
          break;
        }
        if (!['image/jpeg', 'image/png', 'image/webp'].includes(file.type)) {
          imageErrorEl.textContent = `"${file.name}" skipped. Only JPG, PNG, and WebP formats are supported.`;
          imageErrorEl.classList.remove('hidden');
          continue;
        }
        if (file.size > MAX_FILE_BYTES) {
          imageErrorEl.textContent = `"${file.name}" exceeds the 5 MB file size limit.`;
          imageErrorEl.classList.remove('hidden');
          continue;
        }

        const objectUrl = URL.createObjectURL(file);
        uploadedImages.push({
          id: crypto.randomUUID ? crypto.randomUUID() : String(Date.now() + Math.random()),
          file,
          name: file.name,
          sizeLabel: formatBytes(file.size),
          url: objectUrl,
        });
      }

      if (uploadedImages.length && primaryImageIdx === -1) {
        primaryImageIdx = 0;
      }

      syncSelectedFiles();
      renderImageGallery();
    }

    function setPrimaryImage(index) {
      if (index < 0 || index >= uploadedImages.length) {
        return;
      }

      primaryImageIdx = index;
      syncSelectedFiles();
      renderImageGallery();
    }

    function removeImage(index) {
      const previousPrimaryIndex = primaryImageIdx;
      const [removedImage] = uploadedImages.splice(index, 1);
      if (removedImage) {
        URL.revokeObjectURL(removedImage.url);
      }

      if (uploadedImages.length === 0) {
        primaryImageIdx = -1;
      } else if (index < previousPrimaryIndex) {
        primaryImageIdx = previousPrimaryIndex - 1;
      } else if (index === previousPrimaryIndex) {
        primaryImageIdx = Math.min(index, uploadedImages.length - 1);
      }

      syncSelectedFiles();
      renderImageGallery();
    }

    function renderImageGallery() {
      imageCountBadge.textContent = `${uploadedImages.length} / ${MAX_IMAGES} images`;

      if (uploadedImages.length === 0) {
        previewGrid.classList.add('hidden');
        previewGrid.innerHTML = '';
        return;
      }

      previewGrid.classList.remove('hidden');
      previewGrid.innerHTML = uploadedImages
        .map((img, idx) => {
          const isPrimary = idx === primaryImageIdx;
          return `
            <div class="group relative rounded-xl border ${
              isPrimary ? 'border-luxe-accent ring-1 ring-luxe-accent/40' : 'border-luxe-border'
            } bg-white overflow-hidden flex flex-col">
              <div class="relative aspect-[16/10] bg-slate-100 overflow-hidden">
                <img
                  src="${img.url}"
                  alt="${img.name}"
                  class="w-full h-full object-cover"
                />
                ${
                  isPrimary
                    ? `<span class="absolute top-2.5 left-2.5 inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-luxe-primary text-white text-[11px] font-medium shadow-xs">
                        <span class="w-1.5 h-1.5 rounded-full bg-luxe-accent"></span>
                        Primary Cover
                      </span>`
                    : `<button
                        type="button"
                        onclick="setPrimaryImage(${idx})"
                        class="absolute top-2.5 left-2.5 px-2 py-0.5 rounded-md bg-white/95 text-luxe-text border border-luxe-border text-[11px] font-medium hover:bg-luxe-primary hover:text-white transition-colors"
                      >
                        Set as Primary
                      </button>`
                }
                <button
                  type="button"
                  onclick="removeImage(${idx})"
                  aria-label="Remove ${img.name}"
                  class="absolute top-2.5 right-2.5 w-7 h-7 rounded-md bg-white/95 text-slate-600 hover:text-red-600 border border-luxe-border flex items-center justify-center transition-colors"
                >
                  <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                  </svg>
                </button>
              </div>
              <div class="px-3 py-2 flex items-center justify-between gap-2 text-xs border-t border-luxe-border">
                <span class="font-medium text-luxe-text truncate" title="${img.name}">${img.name}</span>
                <span class="text-luxe-muted shrink-0">${img.sizeLabel}</span>
              </div>
            </div>
          `;
        })
        .join('');
    }

    // -------------------------------------------------------------------------
    // 6. Searchable Comboboxes for Property Owner & Assigned Agent
    // -------------------------------------------------------------------------
    const OWNER_OPTIONS = Object.entries(@json($ownerDropdown))
      .map(([id, name]) => ({ id, name, meta: '' }));

    const AGENT_OPTIONS = @json($agentDropdown);
    const IS_AGENT_CREATION = @json($isAgentCreation);

    function setupSearchableCombobox(type, items) {
      const searchInput = document.getElementById(`${type}_search`);
      const hiddenInput = document.getElementById(`${type}_id`);
      const dropdown = document.getElementById(`${type}_dropdown`);
      const clearBtn = document.getElementById(`clear-${type}-btn`);
      const wrapper = document.getElementById(`${type}-combobox`);
      clearBtn.classList.toggle('hidden', !hiddenInput.value);

      function renderOptions(query = '') {
        const q = query.trim().toLowerCase();
        const filtered = items.filter(
          (item) => item.name.toLowerCase().includes(q) || item.meta.toLowerCase().includes(q)
        );
        dropdown.innerHTML = '';

        if (filtered.length === 0) {
          const emptyState = document.createElement('div');
          emptyState.className = 'px-3.5 py-2.5 text-xs text-luxe-muted';
          emptyState.textContent = items.length === 0
            ? `No ${type} records are available.`
            : `No matching ${type} records found.`;
          dropdown.appendChild(emptyState);
          return;
        }

        filtered.forEach((item) => {
          const button = document.createElement('button');
          button.type = 'button';
          button.className = 'w-full text-left px-3.5 py-2 hover:bg-slate-50 flex flex-col gap-0.5 transition-colors';
          button.dataset.id = item.id;
          button.dataset.label = item.name;

          const name = document.createElement('span');
          name.className = 'text-sm font-medium text-luxe-text';
          name.textContent = item.name;
          button.appendChild(name);

          if (item.meta) {
            const meta = document.createElement('span');
            meta.className = 'text-xs text-luxe-muted';
            meta.textContent = item.meta;
            button.appendChild(meta);
          }

          button.addEventListener('click', () => {
            hiddenInput.value = item.id;
            searchInput.value = item.name;
            clearBtn.classList.remove('hidden');
            dropdown.classList.add('hidden');
          });
          dropdown.appendChild(button);
        });
      }

      searchInput.addEventListener('focus', () => {
        renderOptions(searchInput.value);
        dropdown.classList.remove('hidden');
      });

      searchInput.addEventListener('input', () => {
        hiddenInput.value = '';
        clearBtn.classList.toggle('hidden', searchInput.value.length === 0);
        renderOptions(searchInput.value);
        dropdown.classList.remove('hidden');
      });

      document.addEventListener('click', (e) => {
        if (!wrapper.contains(e.target)) {
          dropdown.classList.add('hidden');
        }
      });
    }

    function clearCombobox(type) {
      document.getElementById(`${type}_search`).value = '';
      document.getElementById(`${type}_id`).value = '';
      document.getElementById(`clear-${type}-btn`).classList.add('hidden');
    }

    setupSearchableCombobox('owner', OWNER_OPTIONS);
    if (!IS_AGENT_CREATION) {
      setupSearchableCombobox('agent', AGENT_OPTIONS);
    }

    function resetFormForNewEntry() {
      const form = document.getElementById('add-property-form');
      form.reset();
      clearCombobox('owner');
      if (!IS_AGENT_CREATION) {
        clearCombobox('agent');
      }
      uploadedImages.forEach(({ url }) => URL.revokeObjectURL(url));
      uploadedImages = [];
      primaryImageIdx = -1;
      syncSelectedFiles();
      renderImageGallery();
      updateFeatureCount();
      charCountLabel.textContent = `${descriptionInput.value.length.toLocaleString()} / 2,000`;
      window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    function handleCancelForm(e) {
      e.preventDefault();
      resetFormForNewEntry();
      showToast('Form cleared and cancelled.');
    }

    let toastTimer = null;
    function showToast(msg) {
      const toast = document.getElementById('luxe-toast');
      document.getElementById('luxe-toast-message').textContent = msg;
      toast.classList.remove('hidden');
      clearTimeout(toastTimer);
      toastTimer = setTimeout(() => toast.classList.add('hidden'), 3200);
    }
  </script>
@endsection
