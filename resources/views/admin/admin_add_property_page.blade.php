<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Add New Property — ESTATE LUXE Admin</title>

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
              accent: '#B49155',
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
  @vite('resources/js/app.js')

  <style>
    /* Typography & Base Rules */
    body {
      font-family: 'Inter', sans-serif;
      background-color: #F8F9FA;
      color: #0F172A;
      -webkit-font-smoothing: antialiased;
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
      box-shadow: 0 0 0 3px rgba(180, 145, 85, 0.28);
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
</head>
<body class="min-h-screen bg-luxe-bg text-luxe-text overflow-x-hidden">
  <!-- ======================================================================= -->
  <!-- BLADE LAYOUT SHELL: @@extends('layouts.admin')                           -->
  <!-- Preserves existing ESTATE LUXE Admin Sidebar & Top Navigation           -->
  <!-- ======================================================================= -->
  <div class="min-h-screen flex" x-data="{ sidebarOpen: false, sidebarCollapsed: false }">
    <x-admin.sidebar />

    <!-- Main Content Wrapper -->
    <div class="flex-1 flex flex-col min-w-0">
      <!-- Existing Top Navigation Bar -->
      <header class="sticky top-0 z-30 h-16 bg-white border-b border-luxe-border px-4 sm:px-6 lg:px-8 flex items-center justify-between gap-4">
        <div class="flex items-center gap-3 min-w-0">
          <button
            type="button"
            onclick="toggleSidebar(true)"
            class="lg:hidden p-2 rounded-lg border border-luxe-border text-luxe-text hover:bg-slate-50"
            aria-label="Open navigation"
          >
            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
              <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
            </svg>
          </button>
          <span class="text-xs font-medium text-luxe-muted hidden sm:inline">
            Admin Console &middot; Property Registry
          </span>
        </div>

        <!-- Blade / Validation Preview Helper Toolbar (for UI inspection) -->
        <div class="flex items-center gap-2 sm:gap-3">
          <button
            type="button"
            id="toggle-validation-preview"
            onclick="toggleValidationPreview()"
            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-luxe-border bg-white text-xs font-medium text-luxe-muted hover:text-luxe-text hover:bg-slate-50 transition-colors"
            title="Preview Laravel @@error validation states"
          >
            <svg class="w-3.5 h-3.5 text-amber-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
              <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
            </svg>
            <span id="validation-toggle-label">Preview Validation Errors</span>
          </button>

          <div class="h-5 w-px bg-luxe-border hidden sm:block"></div>

          <div class="flex items-center gap-2 text-xs text-luxe-muted">
            <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
            <span class="hidden sm:inline">Role: <strong class="font-medium text-luxe-text">Admin</strong></span>
          </div>
        </div>
      </header>

      <!-- =================================================================== -->
      <!-- @@section('content') — ADMIN ADD PROPERTY PAGE                       -->
      <!-- =================================================================== -->
      <main class="flex-1 py-6 sm:py-8 px-4 sm:px-6 lg:px-8">
        <div class="max-w-5xl mx-auto">
          <!-- A. Page Header -->
          <div class="mb-6 sm:mb-8">
            <!-- Breadcrumb -->
            <nav aria-label="Breadcrumb" class="mb-3">
              <ol class="flex flex-wrap items-center gap-1.5 text-xs text-luxe-muted">
                <li>
                  <a href="#dashboard" class="hover:text-luxe-text transition-colors">Dashboard</a>
                </li>
                <li aria-hidden="true" class="text-slate-300">/</li>
                <li>
                  <a href="#properties" class="hover:text-luxe-text transition-colors">Property Management</a>
                </li>
                <li aria-hidden="true" class="text-slate-300">/</li>
                <li class="font-medium text-luxe-text" aria-current="page">Add Property</li>
              </ol>
            </nav>

            <!-- Title, Description & Back Action -->
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
              <div>
                <h1 class="font-heading text-2xl sm:text-[26px] font-bold tracking-tight text-luxe-text">
                  Add New Property
                </h1>
                <p class="mt-1 text-sm text-luxe-muted">
                  Register a new property in the ESTATE LUXE system.
                </p>
              </div>

              <div class="shrink-0">
                <a
                  href="#properties"
                  onclick="handleBackToProperties(event)"
                  class="inline-flex items-center justify-center gap-2 px-3.5 py-2.5 rounded-lg border border-luxe-border bg-white text-sm font-medium text-luxe-text hover:bg-slate-50 transition-colors w-full sm:w-auto"
                >
                  <svg class="w-4 h-4 text-luxe-muted" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                  </svg>
                  <span>Back to Properties</span>
                </a>
              </div>
            </div>
          </div>

          <!-- Success Confirmation Banner (Hidden until valid submission) -->
          <div
            id="submission-success-banner"
            role="status"
            class="hidden mb-6 rounded-xl border border-emerald-200 bg-emerald-50/90 p-4 sm:p-5"
          >
            <div class="flex items-start gap-3.5">
              <div class="w-9 h-9 rounded-lg bg-emerald-100 text-emerald-700 flex items-center justify-center shrink-0 mt-0.5">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                </svg>
              </div>
              <div class="flex-1 min-w-0">
                <h2 id="success-banner-title" class="text-sm font-semibold text-emerald-950">
                  Property Registered Successfully
                </h2>
                <p id="success-banner-message" class="mt-1 text-xs sm:text-sm text-emerald-800 leading-relaxed">
                  The property record has been created and assigned the default Admin approval status according to system rules.
                </p>
                <div class="mt-3 flex flex-wrap items-center gap-3">
                  <button
                    type="button"
                    onclick="resetFormForNewEntry()"
                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-emerald-800 text-white text-xs font-medium hover:bg-emerald-900 transition-colors"
                  >
                    Register Another Property
                  </button>
                  <a
                    href="#properties"
                    onclick="handleBackToProperties(event)"
                    class="text-xs font-medium text-emerald-900 underline underline-offset-2 hover:text-emerald-700"
                  >
                    Return to Property List
                  </a>
                </div>
              </div>
            </div>
          </div>

          <!-- Laravel Validation Summary Alert (@@if ($errors->any())) -->
          <div
            id="validation-summary-alert"
            role="alert"
            class="hidden mb-6 rounded-xl border border-red-200 bg-red-50 p-4"
          >
            <div class="flex items-start gap-3">
              <svg class="w-5 h-5 text-red-600 shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
              </svg>
              <div class="text-xs sm:text-sm text-red-800">
                <p class="font-semibold text-red-900">Please review the highlighted fields before submitting.</p>
                <ul id="validation-summary-list" class="mt-1.5 list-disc list-inside space-y-0.5 text-red-700"></ul>
              </div>
            </div>
          </div>

          <!-- =============================================================== -->
          <!-- B. PROPERTY INFORMATION FORM                                    -->
          <!-- Laravel Blade: <form action="@{{ route('admin.properties.store') }}" method="POST" enctype="multipart/form-data"> -->
          <!-- @@csrf                                                           -->
          <!-- =============================================================== -->
          <form
            id="add-property-form"
            action="/admin/properties"
            method="POST"
            enctype="multipart/form-data"
            novalidate
            class="space-y-6"
          >
            <!-- Laravel CSRF Token Placeholder -->
            <input type="hidden" name="_token" value="{{ csrf_token() }}" />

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
                    <label for="property_category_id" class="block text-sm font-medium text-luxe-text mb-1.5">
                      Property Category <span class="text-red-600">*</span>
                    </label>
                    <select id="property_category_id" name="property_category_id" required class="luxe-input">
                      <option value="">Select category</option>
                      <option value="1">Residential</option>
                      <option value="2">Commercial</option>
                      <option value="3">Land &amp; Plots</option>
                      <option value="4">Industrial</option>
                    </select>
                    <p id="error-property_category_id" class="hidden mt-1.5 text-xs text-red-600 font-medium">
                      Please select a property category.
                    </p>
                  </div>

                  <!-- Property Type (Filtered by Category if supported in schema) -->
                  <div>
                    <label for="property_type_id" class="block text-sm font-medium text-luxe-text mb-1.5">
                      Property Type <span class="text-red-600">*</span>
                    </label>
                    <select id="property_type_id" name="property_type_id" required class="luxe-input">
                      <option value="">Select property type</option>
                      <option value="1" data-category="1">Detached Villa</option>
                      <option value="2" data-category="1">Condominium</option>
                      <option value="3" data-category="1">Penthouse</option>
                      <option value="4" data-category="1">Townhouse</option>
                      <option value="5" data-category="2">Office Suite</option>
                      <option value="6" data-category="2">Retail Shophouse</option>
                      <option value="7" data-category="3">Residential Land</option>
                      <option value="8" data-category="4">Warehouse</option>
                    </select>
                    <p id="error-property_type_id" class="hidden mt-1.5 text-xs text-red-600 font-medium">
                      Please select a property type.
                    </p>
                  </div>

                  <!-- Listing Purpose (Sale / Rental) -->
                  <div>
                    <label for="listing_purpose" class="block text-sm font-medium text-luxe-text mb-1.5">
                      Listing Purpose <span class="text-red-600">*</span>
                    </label>
                    <select id="listing_purpose" name="listing_purpose" required class="luxe-input">
                      <option value="">Select purpose</option>
                      <option value="sale">For Sale</option>
                      <option value="rental">For Rental</option>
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
                      Property Description <span class="text-red-600">*</span>
                    </label>
                    <span id="description-char-count" class="text-xs text-luxe-muted">0 / 2,000</span>
                  </div>
                  <textarea
                    id="description"
                    name="description"
                    rows="5"
                    maxlength="2000"
                    required
                    placeholder="Describe architectural highlights, layout configuration, surroundings, and key condition notes..."
                    class="luxe-input"
                  ></textarea>
                  <p id="error-description" class="hidden mt-1.5 text-xs text-red-600 font-medium">
                    Please enter a property description.
                  </p>
                </div>
              </div>
            </section>

            <!-- ============================================================= -->
            <!-- SECTION 2: PROPERTY LOCATION                                  -->
            <!-- Organized logically into Administrative Hierarchy vs Street   -->
            <!-- ============================================================= -->
            <section class="bg-white rounded-xl border border-luxe-border shadow-xs">
              <div class="px-5 sm:px-6 py-4 border-b border-luxe-border">
                <div class="flex items-center gap-2">
                  <span class="text-xs font-semibold uppercase tracking-wider text-luxe-accent">02</span>
                  <h2 class="font-heading text-base font-semibold text-luxe-text">Property Location</h2>
                </div>
                <p class="mt-0.5 text-xs text-luxe-muted">
                  Administrative jurisdiction and street-level address details.
                </p>
              </div>

              <div class="p-5 sm:p-6 space-y-6">
                <!-- Group A: Primary Administrative Hierarchy (Dependent Dropdowns) -->
                <div>
                  <h3 class="text-xs font-semibold uppercase tracking-wider text-luxe-muted mb-3.5">
                    Administrative Area
                  </h3>
                  <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    <!-- Country -->
                    <div>
                      <label for="country_id" class="block text-sm font-medium text-luxe-text mb-1.5">
                        Country <span class="text-red-600">*</span>
                      </label>
                      <select id="country_id" name="country_id" required class="luxe-input">
                        <option value="MM" selected>Myanmar</option>
                        <option value="SG">Singapore</option>
                        <option value="TH">Thailand</option>
                      </select>
                    </div>

                    <!-- State / Region -->
                    <div>
                      <label for="state_region_id" class="block text-sm font-medium text-luxe-text mb-1.5">
                        State / Region <span class="text-red-600">*</span>
                      </label>
                      <select id="state_region_id" name="state_region_id" required class="luxe-input">
                        <option value="">Select state / region</option>
                      </select>
                      <p id="error-state_region_id" class="hidden mt-1.5 text-xs text-red-600 font-medium">
                        State or region is required.
                      </p>
                    </div>

                    <!-- District -->
                    <div>
                      <label for="district_id" class="block text-sm font-medium text-luxe-text mb-1.5">
                        District <span class="text-red-600">*</span>
                      </label>
                      <select id="district_id" name="district_id" required disabled class="luxe-input">
                        <option value="">Select district</option>
                      </select>
                      <p id="error-district_id" class="hidden mt-1.5 text-xs text-red-600 font-medium">
                        District is required.
                      </p>
                    </div>

                    <!-- Township -->
                    <div>
                      <label for="township_id" class="block text-sm font-medium text-luxe-text mb-1.5">
                        Township <span class="text-red-600">*</span>
                      </label>
                      <select id="township_id" name="township_id" required disabled class="luxe-input">
                        <option value="">Select township</option>
                      </select>
                      <p id="error-township_id" class="hidden mt-1.5 text-xs text-red-600 font-medium">
                        Township is required.
                      </p>
                    </div>
                  </div>
                </div>

                <!-- Group B: Local Subdivision & Building Identifiers -->
                <div class="pt-5 border-t border-luxe-border">
                  <div class="flex flex-wrap items-center justify-between gap-2 mb-3.5">
                    <h3 class="text-xs font-semibold uppercase tracking-wider text-luxe-muted">
                      Street &amp; Building Details
                    </h3>
                    <span class="text-xs text-luxe-muted">Optional fields can be left blank if not applicable</span>
                  </div>

                  <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    <!-- Ward -->
                    <div>
                      <label for="ward" class="block text-sm font-medium text-luxe-text mb-1.5">
                        Ward
                      </label>
                      <input
                        type="text"
                        id="ward"
                        name="ward"
                        placeholder="e.g., Shwe Taung Gyar Ward 1"
                        class="luxe-input"
                      />
                    </div>

                    <!-- Block -->
                    <div>
                      <label for="block" class="block text-sm font-medium text-luxe-text mb-1.5">
                        Block
                      </label>
                      <input
                        type="text"
                        id="block"
                        name="block"
                        placeholder="e.g., Block B"
                        class="luxe-input"
                      />
                    </div>

                    <!-- Street Name -->
                    <div>
                      <label for="street_name" class="block text-sm font-medium text-luxe-text mb-1.5">
                        Street Name
                      </label>
                      <input
                        type="text"
                        id="street_name"
                        name="street_name"
                        placeholder="e.g., Inya Myaing Road"
                        class="luxe-input"
                      />
                    </div>

                    <!-- Postal Code -->
                    <div>
                      <label for="postal_code" class="block text-sm font-medium text-luxe-text mb-1.5">
                        Postal Code
                      </label>
                      <input
                        type="text"
                        id="postal_code"
                        name="postal_code"
                        placeholder="e.g., 11201"
                        class="luxe-input"
                      />
                    </div>

                    <!-- Building Name -->
                    <div class="sm:col-span-2">
                      <label for="building_name" class="block text-sm font-medium text-luxe-text mb-1.5">
                        Building / Residence Name
                      </label>
                      <input
                        type="text"
                        id="building_name"
                        name="building_name"
                        placeholder="e.g., The Residences at Golden Valley"
                        class="luxe-input"
                      />
                    </div>

                    <!-- House Number -->
                    <div>
                      <label for="house_number" class="block text-sm font-medium text-luxe-text mb-1.5">
                        House / Plot No.
                      </label>
                      <input
                        type="text"
                        id="house_number"
                        name="house_number"
                        placeholder="e.g., No. 42-A"
                        class="luxe-input"
                      />
                    </div>

                    <!-- Unit -->
                    <div>
                      <label for="unit" class="block text-sm font-medium text-luxe-text mb-1.5">
                        Unit / Floor No.
                      </label>
                      <input
                        type="text"
                        id="unit"
                        name="unit"
                        placeholder="e.g., Unit 12-04"
                        class="luxe-input"
                      />
                    </div>

                    <!-- Full Address Line -->
                    <div class="sm:col-span-2 lg:col-span-4">
                      <label for="address_line" class="block text-sm font-medium text-luxe-text mb-1.5">
                        Full Address Line <span class="text-red-600">*</span>
                      </label>
                      <input
                        type="text"
                        id="address_line"
                        name="address_line"
                        required
                        placeholder="e.g., No. 42-A, Inya Myaing Road, Shwe Taung Gyar Ward 1, Bahan Township"
                        class="luxe-input"
                      />
                      <p class="mt-1.5 text-xs text-luxe-muted">
                        Complete street address used on official property sheets and contracts.
                      </p>
                      <p id="error-address_line" class="hidden mt-1.5 text-xs text-red-600 font-medium">
                        Please provide the full street address line.
                      </p>
                    </div>
                  </div>
                </div>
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
                      max="50"
                      step="1"
                      placeholder="e.g., 5"
                      class="luxe-input"
                    />
                  </div>

                  <!-- Floors -->
                  <div>
                    <label for="floors" class="block text-sm font-medium text-luxe-text mb-1.5">
                      Floors / Storeys
                    </label>
                    <input
                      type="number"
                      id="floors"
                      name="floors"
                      min="1"
                      max="150"
                      step="1"
                      placeholder="e.g., 2"
                      class="luxe-input"
                    />
                  </div>

                  <!-- Floor Area -->
                  <div>
                    <label for="floor_area" class="block text-sm font-medium text-luxe-text mb-1.5">
                      Floor Area <span class="text-red-600">*</span>
                    </label>
                    <div class="relative">
                      <input
                        type="number"
                        id="floor_area"
                        name="floor_area"
                        min="0"
                        step="0.01"
                        required
                        placeholder="e.g., 3850"
                        class="luxe-input pr-16"
                      />
                      <span class="pointer-events-none absolute inset-y-0 right-3 flex items-center text-xs font-medium text-luxe-muted">
                        sq ft
                      </span>
                    </div>
                    <p id="error-floor_area" class="hidden mt-1.5 text-xs text-red-600 font-medium">
                      Please enter a valid floor area.
                    </p>
                  </div>

                  <!-- Land Area -->
                  <div>
                    <label for="land_area" class="block text-sm font-medium text-luxe-text mb-1.5">
                      Land Area
                    </label>
                    <div class="relative">
                      <input
                        type="number"
                        id="land_area"
                        name="land_area"
                        min="0"
                        step="0.01"
                        placeholder="e.g., 5400"
                        class="luxe-input pr-16"
                      />
                      <span class="pointer-events-none absolute inset-y-0 right-3 flex items-center text-xs font-medium text-luxe-muted">
                        sq ft
                      </span>
                    </div>
                  </div>

                  <!-- Year Built -->
                  <div>
                    <label for="year_built" class="block text-sm font-medium text-luxe-text mb-1.5">
                      Year Built
                    </label>
                    <input
                      type="number"
                      id="year_built"
                      name="year_built"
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
                    <input type="checkbox" name="features[]" value="1" class="sr-only feature-checkbox" />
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
                    <input type="checkbox" name="features[]" value="2" class="sr-only feature-checkbox" />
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
                    <input type="checkbox" name="features[]" value="3" class="sr-only feature-checkbox" />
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
                    <input type="checkbox" name="features[]" value="4" class="sr-only feature-checkbox" />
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
                    <input type="checkbox" name="features[]" value="5" class="sr-only feature-checkbox" />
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
                    <input type="checkbox" name="features[]" value="6" class="sr-only feature-checkbox" />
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
                    <input type="checkbox" name="features[]" value="7" class="sr-only feature-checkbox" />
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
                    <input type="checkbox" name="features[]" value="8" class="sr-only feature-checkbox" />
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
                    <input type="checkbox" name="features[]" value="9" class="sr-only feature-checkbox" />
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
                <input type="hidden" id="primary_image_index" name="primary_image_index" value="0" />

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

                    <button
                      type="button"
                      onclick="addSamplePreviewPhotos(event)"
                      class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg border border-luxe-border bg-white text-xs font-medium text-luxe-muted hover:text-luxe-text hover:bg-slate-50 transition-colors"
                    >
                      <span>Load Sample Previews</span>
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
                    <input type="hidden" id="owner_id" name="owner_id" required />
                    <div class="relative">
                      <input
                        type="text"
                        id="owner_search"
                        autocomplete="off"
                        placeholder="Search owner by name, email, or phone..."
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
                    <p class="mt-1.5 text-xs text-luxe-muted">
                      Select an existing owner record from the system.
                    </p>
                    <p id="error-owner_id" class="hidden mt-1.5 text-xs text-red-600 font-medium">
                      Please select a registered property owner.
                    </p>
                  </div>

                  <!-- Searchable Assigned Agent Selector -->
                  <div class="relative" id="agent-combobox">
                    <label for="agent_search" class="block text-sm font-medium text-luxe-text mb-1.5">
                      Assigned Agent
                    </label>
                    <input type="hidden" id="agent_id" name="agent_id" />
                    <div class="relative">
                      <input
                        type="text"
                        id="agent_search"
                        autocomplete="off"
                        placeholder="Search agent by name or specialist area..."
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
                </div>
              </div>
            </section>

            <!-- ============================================================= -->
            <!-- SECTION 7: LISTING INFORMATION                                -->
            <!-- Pricing, Currency & Listing Availability (Separate from Approval) -->
            <!-- ============================================================= -->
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
                    <select id="currency" name="currency" required class="luxe-input">
                      <option value="USD" selected>USD ($)</option>
                      <option value="MMK">MMK (Ks)</option>
                      <option value="SGD">SGD (S$)</option>
                      <option value="THB">THB (&#3647;)</option>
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
                        class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-xs font-semibold text-luxe-muted"
                      >
                        $
                      </span>
                      <input
                        type="number"
                        id="price"
                        name="price"
                        min="0"
                        step="0.01"
                        required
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

                  <!-- Listing Status (Availability only — separate from Approval Status) -->
                  <div>
                    <label for="listing_status" class="block text-sm font-medium text-luxe-text mb-1.5">
                      Listing Status <span class="text-red-600">*</span>
                    </label>
                    <select id="listing_status" name="listing_status" required class="luxe-input">
                      <option value="available" selected>Available</option>
                      <option value="reserved">Reserved</option>
                      <option value="sold">Sold</option>
                      <option value="rented">Rented</option>
                      <option value="off_market">Off Market</option>
                    </select>
                    <p class="mt-1.5 text-xs text-luxe-muted">
                      Indicates market availability status only.
                    </p>
                  </div>
                </div>

                <!-- Clear Separation Notice: System-Controlled Approval Status -->
                <div class="rounded-lg border border-slate-200 bg-slate-50 px-4 py-3 flex items-start gap-3">
                  <svg class="w-4 h-4 text-luxe-accent shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                  </svg>
                  <div class="text-xs text-luxe-muted leading-relaxed">
                    <span class="font-semibold text-luxe-text">Approval Status Policy:</span>
                    Property approval status is managed separately from listing availability. Properties created by an <strong class="font-medium text-luxe-text">Admin</strong> automatically receive the system's default Admin approval status upon submission.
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
                  name="action"
                  value="draft"
                  onclick="setSubmitMode('draft')"
                  class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-lg border border-luxe-border bg-white text-sm font-medium text-luxe-text hover:bg-slate-50 transition-colors w-full sm:w-auto"
                >
                  Save as Draft
                </button>

                <button
                  type="submit"
                  name="action"
                  value="create"
                  onclick="setSubmitMode('create')"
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
        </div>
      </main>
    </div>
  </div>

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

  <!-- ======================================================================= -->
  <!-- LIGHTWEIGHT VANILLA JS (Blade-compatible, zero framework dependencies)  -->
  <!-- ======================================================================= -->
  <script>
    // -------------------------------------------------------------------------
    // 1. Mobile Sidebar Drawer Toggle
    // -------------------------------------------------------------------------
    function toggleSidebar(open) {
      const sidebar = document.getElementById('sidebar');
      const backdrop = document.getElementById('sidebar-backdrop');
      const closeButton = document.getElementById('close-sidebar');
      if (!sidebar || !backdrop || !closeButton || !window.Alpine) {
        throw new Error('The Admin sidebar is not available.');
      }

      window.Alpine.$data(sidebar).sidebarOpen = open;
    }

    // -------------------------------------------------------------------------
    // 2. Dependent Location Hierarchy (Country -> State/Region -> District -> Township)
    // In Laravel Blade, these options can be hydrated via JSON endpoints or Blade @@json($locations)
    // -------------------------------------------------------------------------
    const LOCATION_DATA = {
      MM: {
        'Yangon Region': {
          'Western District': ['Bahan', 'Kamayut', 'Sanchaung', 'Hlaing', 'Dagon', 'Ahlone', 'Kyimyindaing'],
          'Eastern District': ['Yankin', 'Thingangyun', 'Tamwe', 'South Okkalapa', 'North Okkalapa', 'Thaketa'],
          'Northern District': ['Mayangone', 'Insein', 'Mingaladon', 'Shwepyithar'],
          'Southern District': ['Thanlyin', 'Kyauktan', 'Dala']
        },
        'Mandalay Region': {
          'Mandalay District': ['Chanayethazan', 'Mahaaungmye', 'Aungmyethazan', 'Chanmyathazi', 'Pyigyidagun'],
          'Pyin Oo Lwin District': ['Pyin Oo Lwin', 'Madaya', 'Singu']
        },
        'Shan State': {
          'Taunggyi District': ['Taunggyi', 'Kalaw', 'Nyaungshwe'],
          'Lashio District': ['Lashio', 'Hseni']
        }
      },
      SG: {
        'Central Region': {
          'Central Area': ['Orchard', 'Marina Bay', 'River Valley', 'Newton', 'Tanglin'],
          'Bukit Timah': ['Bukit Timah', 'Holland Village']
        },
        'East Region': {
          'Bedok & Tampines': ['Bedok', 'Tampines', 'Katong']
        }
      },
      TH: {
        'Bangkok': {
          'Watthana & Khlong Toei': ['Thong Lo', 'Ekkamai', 'Phrom Phong', 'Asok'],
          'Pathum Wan': ['Lumphini', 'Siam', 'Chit Lom']
        },
        'Phuket': {
          'Thalang': ['Cherngtalay', 'Bang Tao', 'Layan']
        }
      }
    };

    const countrySelect = document.getElementById('country_id');
    const stateSelect = document.getElementById('state_region_id');
    const districtSelect = document.getElementById('district_id');
    const townshipSelect = document.getElementById('township_id');

    function populateStates(countryCode) {
      stateSelect.innerHTML = '<option value="">Select state / region</option>';
      districtSelect.innerHTML = '<option value="">Select district</option>';
      townshipSelect.innerHTML = '<option value="">Select township</option>';
      districtSelect.disabled = true;
      townshipSelect.disabled = true;

      const states = LOCATION_DATA[countryCode] || {};
      Object.keys(states).forEach((stateName) => {
        const opt = document.createElement('option');
        opt.value = stateName;
        opt.textContent = stateName;
        stateSelect.appendChild(opt);
      });
    }

    countrySelect.addEventListener('change', (e) => {
      populateStates(e.target.value);
    });

    stateSelect.addEventListener('change', (e) => {
      const countryCode = countrySelect.value;
      const stateName = e.target.value;
      districtSelect.innerHTML = '<option value="">Select district</option>';
      townshipSelect.innerHTML = '<option value="">Select township</option>';
      townshipSelect.disabled = true;

      if (!stateName || !LOCATION_DATA[countryCode]?.[stateName]) {
        districtSelect.disabled = true;
        return;
      }

      const districts = LOCATION_DATA[countryCode][stateName];
      Object.keys(districts).forEach((districtName) => {
        const opt = document.createElement('option');
        opt.value = districtName;
        opt.textContent = districtName;
        districtSelect.appendChild(opt);
      });
      districtSelect.disabled = false;
    });

    districtSelect.addEventListener('change', (e) => {
      const countryCode = countrySelect.value;
      const stateName = stateSelect.value;
      const districtName = e.target.value;
      townshipSelect.innerHTML = '<option value="">Select township</option>';

      const townships = LOCATION_DATA[countryCode]?.[stateName]?.[districtName];
      if (!townships) {
        townshipSelect.disabled = true;
        return;
      }

      townships.forEach((townshipName) => {
        const opt = document.createElement('option');
        opt.value = townshipName;
        opt.textContent = townshipName;
        townshipSelect.appendChild(opt);
      });
      townshipSelect.disabled = false;
    });

    // Initialize default country states on load
    populateStates(countrySelect.value);

    // -------------------------------------------------------------------------
    // 3. Category -> Property Type Filtering & Listing Purpose Price Hint
    // -------------------------------------------------------------------------
    const categorySelect = document.getElementById('property_category_id');
    const typeSelect = document.getElementById('property_type_id');
    const allTypeOptions = Array.from(typeSelect.querySelectorAll('option[data-category]'));

    categorySelect.addEventListener('change', (e) => {
      const selectedCat = e.target.value;
      typeSelect.value = '';
      allTypeOptions.forEach((opt) => {
        if (!selectedCat || opt.dataset.category === selectedCat) {
          opt.hidden = false;
        } else {
          opt.hidden = true;
        }
      });
    });

    const listingPurposeSelect = document.getElementById('listing_purpose');
    const pricePeriodHint = document.getElementById('price-period-hint');
    listingPurposeSelect.addEventListener('change', (e) => {
      if (e.target.value === 'rental') {
        pricePeriodHint.textContent = 'Enter monthly rental rate in the selected currency.';
      } else if (e.target.value === 'sale') {
        pricePeriodHint.textContent = 'Enter total asking sale price in the selected currency.';
      } else {
        pricePeriodHint.textContent = 'Enter total asking price (or monthly rate for rentals).';
      }
    });

    // Currency symbol sync
    const currencySelect = document.getElementById('currency');
    const currencyPrefix = document.getElementById('currency-prefix');
    const CURRENCY_SYMBOLS = { USD: '$', MMK: 'Ks', SGD: 'S$', THB: '฿' };
    currencySelect.addEventListener('change', (e) => {
      currencyPrefix.textContent = CURRENCY_SYMBOLS[e.target.value] || e.target.value;
    });

    // Description live character counter
    const descriptionInput = document.getElementById('description');
    const charCountLabel = document.getElementById('description-char-count');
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

    let uploadedImages = []; // { id, name, sizeLabel, url }
    let primaryImageIdx = 0;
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
        fileInput.value = '';
      }
    });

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
          name: file.name,
          sizeLabel: formatBytes(file.size),
          url: objectUrl,
        });
      }

      renderImageGallery();
    }

    function addSamplePreviewPhotos(e) {
      e.stopPropagation();
      const samples = [
        {
          id: 'sample-1',
          name: 'exterior-facade.jpg',
          sizeLabel: '1.8 MB',
          url: 'https://placehold.co/800x520/0F172A/FFFFFF?text=Exterior+Facade',
        },
        {
          id: 'sample-2',
          name: 'living-pavilion.jpg',
          sizeLabel: '2.1 MB',
          url: 'https://placehold.co/800x520/1E293B/FFFFFF?text=Main+Living+Area',
        },
        {
          id: 'sample-3',
          name: 'master-suite.jpg',
          sizeLabel: '1.6 MB',
          url: 'https://placehold.co/800x520/334155/FFFFFF?text=Master+Bedroom',
        },
      ];
      uploadedImages = [...uploadedImages, ...samples].slice(0, MAX_IMAGES);
      renderImageGallery();
      showToast('Sample property image previews loaded.');
    }

    function setPrimaryImage(index) {
      primaryImageIdx = index;
      primaryIndexInput.value = String(index);
      renderImageGallery();
    }

    function removeImage(index) {
      uploadedImages.splice(index, 1);
      if (primaryImageIdx >= uploadedImages.length) {
        primaryImageIdx = Math.max(0, uploadedImages.length - 1);
      }
      primaryIndexInput.value = String(primaryImageIdx);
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
    // Placeholder directory entries to demonstrate searchable dropdown UX
    // -------------------------------------------------------------------------
    const SAMPLE_OWNERS = [
      { id: '101', name: 'U Kyaw Zin Latt', meta: 'kyawzin.owner@example.com · +95 9 512 4401' },
      { id: '102', name: 'Daw Thiri Mon', meta: 'thirmon.holdings@example.com · +95 9 798 2210' },
      { id: '103', name: 'Golden Peak Development Co., Ltd.', meta: 'assets@goldenpeak.example.com' },
      { id: '104', name: 'U Min Thu Ya', meta: 'minthuya@example.com · +95 9 420 8891' },
      { id: '105', name: 'Daw Aye Chan Myae', meta: 'ayechan.myae@example.com · +95 9 250 1194' },
    ];

    const SAMPLE_AGENTS = [
      { id: '201', name: 'Nandar Khin', meta: 'Senior Luxury Advisor · Bahan & Yankin' },
      { id: '202', name: 'Aung Kaung Myat', meta: 'Residential & Land Specialist · Mayangone' },
      { id: '203', name: 'Htet Ei Mon', meta: 'Commercial & Condominiums · Downtown' },
      { id: '204', name: 'Sai Wunna', meta: 'Private Client Advisor · Mandalay & Shan' },
    ];

    function setupSearchableCombobox(type, items) {
      const searchInput = document.getElementById(`${type}_search`);
      const hiddenInput = document.getElementById(`${type}_id`);
      const dropdown = document.getElementById(`${type}_dropdown`);
      const clearBtn = document.getElementById(`clear-${type}-btn`);
      const wrapper = document.getElementById(`${type}-combobox`);

      function renderOptions(query = '') {
        const q = query.trim().toLowerCase();
        const filtered = items.filter(
          (item) => item.name.toLowerCase().includes(q) || item.meta.toLowerCase().includes(q)
        );

        if (filtered.length === 0) {
          dropdown.innerHTML = `<div class="px-3.5 py-2.5 text-xs text-luxe-muted">No matching ${type} records found.</div>`;
        } else {
          dropdown.innerHTML = filtered
            .map(
              (item) => `
              <button
                type="button"
                class="w-full text-left px-3.5 py-2 hover:bg-slate-50 flex flex-col gap-0.5 transition-colors"
                data-id="${item.id}"
                data-label="${item.name}"
              >
                <span class="text-sm font-medium text-luxe-text">${item.name}</span>
                <span class="text-xs text-luxe-muted">${item.meta}</span>
              </button>
            `
            )
            .join('');
        }

        dropdown.querySelectorAll('button[data-id]').forEach((btn) => {
          btn.addEventListener('click', () => {
            hiddenInput.value = btn.dataset.id;
            searchInput.value = btn.dataset.label;
            clearBtn.classList.remove('hidden');
            dropdown.classList.add('hidden');
            clearFieldError(type === 'owner' ? 'owner_id' : 'agent_id');
          });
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

    setupSearchableCombobox('owner', SAMPLE_OWNERS);
    setupSearchableCombobox('agent', SAMPLE_AGENTS);

    // -------------------------------------------------------------------------
    // 7. Validation States & Form Submission Handling
    // -------------------------------------------------------------------------
    let submitMode = 'create';
    let validationPreviewActive = false;

    function setSubmitMode(mode) {
      submitMode = mode;
    }

    const REQUIRED_RULES = [
      { id: 'title', inputId: 'title', message: 'The property title field is required.' },
      { id: 'property_category_id', inputId: 'property_category_id', message: 'Please select a property category.' },
      { id: 'property_type_id', inputId: 'property_type_id', message: 'Please select a property type.' },
      { id: 'listing_purpose', inputId: 'listing_purpose', message: 'Please select a listing purpose (Sale or Rental).' },
      { id: 'description', inputId: 'description', message: 'Please enter a property description.' },
      { id: 'state_region_id', inputId: 'state_region_id', message: 'State or region is required.' },
      { id: 'district_id', inputId: 'district_id', message: 'District is required.' },
      { id: 'township_id', inputId: 'township_id', message: 'Township is required.' },
      { id: 'address_line', inputId: 'address_line', message: 'Please provide the full street address line.' },
      { id: 'floor_area', inputId: 'floor_area', message: 'Please enter a valid floor area.' },
      { id: 'owner_id', inputId: 'owner_search', message: 'Please select a registered property owner.' },
      { id: 'price', inputId: 'price', message: 'Please enter a valid listing price.' },
    ];

    function setFieldError(fieldKey, inputId, message) {
      const input = document.getElementById(inputId);
      const errEl = document.getElementById(`error-${fieldKey}`);
      if (input) input.classList.add('is-invalid');
      if (errEl) {
        errEl.textContent = message;
        errEl.classList.remove('hidden');
      }
    }

    function clearFieldError(fieldKey) {
      const rule = REQUIRED_RULES.find((r) => r.id === fieldKey);
      const input = document.getElementById(rule ? rule.inputId : fieldKey);
      const errEl = document.getElementById(`error-${fieldKey}`);
      if (input) input.classList.remove('is-invalid');
      if (errEl) errEl.classList.add('hidden');
    }

    function clearAllErrors() {
      REQUIRED_RULES.forEach((rule) => clearFieldError(rule.id));
      document.getElementById('validation-summary-alert').classList.add('hidden');
      document.getElementById('validation-summary-list').innerHTML = '';
    }

    // Clear individual field error when user edits field
    REQUIRED_RULES.forEach((rule) => {
      const el = document.getElementById(rule.inputId);
      if (el) {
        el.addEventListener('input', () => clearFieldError(rule.id));
        el.addEventListener('change', () => clearFieldError(rule.id));
      }
    });

    function validateForm() {
      clearAllErrors();
      const errors = [];

      REQUIRED_RULES.forEach((rule) => {
        const valEl = document.getElementById(rule.id);
        const rawVal = valEl ? valEl.value.trim() : '';
        const isNumericInvalid =
          (rule.id === 'floor_area' || rule.id === 'price') &&
          (rawVal === '' || Number.isNaN(Number(rawVal)) || Number(rawVal) <= 0);

        if (!rawVal || isNumericInvalid) {
          setFieldError(rule.id, rule.inputId, rule.message);
          errors.push(rule);
        }
      });

      if (errors.length > 0) {
        const summaryAlert = document.getElementById('validation-summary-alert');
        const summaryList = document.getElementById('validation-summary-list');
        summaryList.innerHTML = errors.map((e) => `<li>${e.message}</li>`).join('');
        summaryAlert.classList.remove('hidden');
        summaryAlert.scrollIntoView({ behavior: 'smooth', block: 'center' });
        return false;
      }

      return true;
    }

    // Header button to demonstrate Laravel @@error states on demand
    function toggleValidationPreview() {
      validationPreviewActive = !validationPreviewActive;
      const label = document.getElementById('validation-toggle-label');

      if (validationPreviewActive) {
        label.textContent = 'Clear Validation Preview';
        const sampleKeys = ['title', 'property_category_id', 'state_region_id', 'owner_id', 'price'];
        const sampleErrors = REQUIRED_RULES.filter((r) => sampleKeys.includes(r.id));
        sampleErrors.forEach((rule) => setFieldError(rule.id, rule.inputId, rule.message));

        const summaryAlert = document.getElementById('validation-summary-alert');
        const summaryList = document.getElementById('validation-summary-list');
        summaryList.innerHTML = sampleErrors.map((e) => `<li>${e.message}</li>`).join('');
        summaryAlert.classList.remove('hidden');
        summaryAlert.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
      } else {
        label.textContent = 'Preview Validation Errors';
        clearAllErrors();
      }
    }

    document.getElementById('add-property-form').addEventListener('submit', (e) => {
      e.preventDefault();
      document.getElementById('submission-success-banner').classList.add('hidden');

      if (!validateForm()) {
        return;
      }

      const propertyTitle = document.getElementById('title').value.trim();
      const banner = document.getElementById('submission-success-banner');
      const bannerTitle = document.getElementById('success-banner-title');
      const bannerMsg = document.getElementById('success-banner-message');

      if (submitMode === 'draft') {
        bannerTitle.textContent = 'Property Saved as Draft';
        bannerMsg.textContent = `"${propertyTitle}" has been saved as a draft record. You can complete or publish it anytime from Property Management.`;
      } else {
        bannerTitle.textContent = 'Property Registered Successfully';
        bannerMsg.textContent = `"${propertyTitle}" has been registered in ESTATE LUXE with the default Admin approval status.`;
      }

      banner.classList.remove('hidden');
      banner.scrollIntoView({ behavior: 'smooth', block: 'center' });
      showToast(submitMode === 'draft' ? 'Draft saved successfully.' : 'Property created successfully.');
    });

    function resetFormForNewEntry() {
      const form = document.getElementById('add-property-form');
      form.reset();
      clearAllErrors();
      clearCombobox('owner');
      clearCombobox('agent');
      populateStates(countrySelect.value);
      uploadedImages = [];
      primaryImageIdx = 0;
      renderImageGallery();
      updateFeatureCount();
      charCountLabel.textContent = '0 / 2,000';
      document.getElementById('submission-success-banner').classList.add('hidden');
      window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    function handleBackToProperties(e) {
      e.preventDefault();
      showToast('Navigating back to Admin Property Management index.');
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
</body>
</html>