<!doctype html>
<html lang="en">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>{{ $documentTitleBrand }} — {{ ($activeRole?->name ?? null) === 'Agent' ? 'My Properties' : 'Property Management' }}</title>
    <!-- Google Fonts: Plus Jakarta Sans & Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link
      href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@500;600;700&display=swap"
      rel="stylesheet"
    />
    @if (($activeRole?->name ?? null) === 'Agent')
      @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
      tailwind.config = {
        theme: {
          extend: {
            fontFamily: {
              sans: ['"Inter"', "system-ui", "sans-serif"],
              display: ['"Plus Jakarta Sans"', '"Inter"', "system-ui", "sans-serif"],
            },
            colors: {
              luxe: {
                primary: "#0F172A",
                secondary: "#1E293B",
                bg: "#F8F9FA",
                surface: "#FFFFFF",
                accent: "#B49155",
                accentDark: "#9A7A42",
                textPrimary: "#0F172A",
                textSecondary: "#64748B",
                border: "#E2E8F0",
              },
            },
          },
        },
      };
    </script>
    <style>
      :root {
        --color-primary: #0f172a;
        --color-secondary: #1e293b;
        --color-bg: #f8f9fa;
        --color-surface: #ffffff;
        --color-accent: #b49155;
        --color-text-primary: #0f172a;
        --color-text-secondary: #64748b;
        --color-border: #e2e8f0;
      }

      body {
        font-family: "Inter", system-ui, sans-serif;
        background-color: var(--color-bg);
        color: var(--color-text-primary);
        -webkit-font-smoothing: antialiased;
        -moz-osx-font-smoothing: grayscale;
      }

      h1, h2, h3, h4, .font-heading {
        font-family: "Plus Jakarta Sans", "Inter", system-ui, sans-serif;
      }

      .tabular-nums {
        font-variant-numeric: tabular-nums;
      }

      /* Precision scrollbars */
      ::-webkit-scrollbar {
        width: 5px;
        height: 5px;
      }
      ::-webkit-scrollbar-track {
        background: transparent;
      }
      ::-webkit-scrollbar-thumb {
        background: #cbd5e1;
        border-radius: 3px;
      }
      ::-webkit-scrollbar-thumb:hover {
        background: #94a3b8;
      }

      /* Collapsible Desktop Sidebar Transitions */
      
    </style>
  </head>

  <body class="bg-[#F8F9FA] text-[#0F172A] min-h-screen flex flex-col lg:flex-row overflow-x-hidden">
    @if (($activeRole?->name ?? null) === 'Agent')
      <div x-data="{ sidebarOpen: false, sidebarCollapsed: false }" class="min-h-screen flex w-full bg-[#F8F9FA]">
        <x-agent.sidebar mode="standalone" />

        <div class="flex min-w-0 flex-1 flex-col">
          <header class="sticky top-0 z-30 flex h-16 items-center justify-between border-b border-[#E2E8F0] bg-white px-4 sm:px-6 lg:px-8">
            <div class="flex min-w-0 items-center gap-3">
              <button type="button" @click="sidebarOpen = true" class="-ml-2 rounded-lg p-2 text-[#64748B] hover:bg-[#F8F9FA] hover:text-[#0F172A] lg:hidden" aria-label="Open Agent navigation">
                <x-icon name="panel-left" class="h-5 w-5" />
              </button>
              <div class="min-w-0">
                <p class="truncate text-xs font-medium text-[#64748B]">Agent Workspace</p>
                <p class="truncate text-sm font-semibold text-[#0F172A]">My Properties</p>
              </div>
            </div>
            <span class="hidden text-xs text-[#64748B] sm:block">{{ now()->format('l, F j, Y') }}</span>
          </header>

          <main class="mx-auto w-full max-w-[1520px] flex-1 space-y-6 px-4 py-6 sm:px-6 lg:px-8">
            @php
              $hasAgentPropertyFilters = filled($filters['search'])
                  || $filters['approval_status'] !== 'ALL'
                  || $filters['listing_status'] !== 'ALL'
                  || filled($filters['category_id'])
                  || $filters['purpose'] !== 'ALL';
            @endphp

            @if (session('success'))
              <div role="status" class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('success') }}</div>
            @endif

            @if ($errors->any())
              <div role="alert" class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                <ul class="list-inside list-disc space-y-1">
                  @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                  @endforeach
                </ul>
              </div>
            @endif

            <section class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end" aria-labelledby="agent-properties-heading">
              <div>
                <p class="text-xs font-semibold uppercase tracking-[0.16em] text-[#9A7A40]">Property portfolio</p>
                <h1 id="agent-properties-heading" class="mt-1 font-heading text-2xl font-bold tracking-tight text-[#0F172A] sm:text-3xl">My Properties</h1>
                <p class="mt-2 max-w-2xl text-sm leading-6 text-[#64748B]">Review properties currently assigned to you.</p>
              </div>
              <a href="{{ route('properties.create') }}" class="inline-flex min-h-10 shrink-0 items-center justify-center gap-2 rounded-lg bg-[#0F172A] px-4 text-sm font-semibold text-white transition-colors hover:bg-[#1E293B]">
                <x-icon name="plus" class="h-4 w-4 text-[#D2B77E]" />
                Add Property
              </a>
            </section>

            <section class="grid grid-cols-2 gap-3 sm:grid-cols-3 xl:grid-cols-5" aria-label="Property portfolio statistics">
              @foreach ([
                ['label' => 'My Properties', 'value' => $statistics['total_properties'], 'icon' => 'house', 'tone' => 'text-[#0F172A]', 'iconTone' => 'bg-[#F8F9FA] text-[#64748B]'],
                ['label' => 'Pending Approval', 'value' => $statistics['pending_properties'], 'icon' => 'clock-3', 'tone' => 'text-amber-700', 'iconTone' => 'bg-amber-50 text-amber-700'],
                ['label' => 'Approved', 'value' => $statistics['approved_properties'], 'icon' => 'check-circle', 'tone' => 'text-emerald-700', 'iconTone' => 'bg-emerald-50 text-emerald-700'],
                ['label' => 'Available Listings', 'value' => $statistics['available_listings'], 'icon' => 'key-round', 'tone' => 'text-blue-700', 'iconTone' => 'bg-blue-50 text-blue-700'],
                ['label' => 'Sold / Rented', 'value' => $statistics['closed_listings'], 'icon' => 'check', 'tone' => 'text-[#0F172A]', 'iconTone' => 'bg-[#FBF8F1] text-[#9A7A40]'],
              ] as $metric)
                <article class="rounded-xl border border-[#E2E8F0] bg-white p-4 shadow-[0_1px_2px_rgba(15,23,42,0.03)] sm:p-5">
                  <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                      <p class="text-xs font-medium text-[#64748B]">{{ $metric['label'] }}</p>
                      <p class="mt-2 font-heading text-2xl font-bold tabular-nums {{ $metric['tone'] }}">{{ number_format($metric['value']) }}</p>
                    </div>
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg {{ $metric['iconTone'] }}">
                      <x-icon :name="$metric['icon']" class="h-[18px] w-[18px]" />
                    </span>
                  </div>
                </article>
              @endforeach
            </section>

            <section class="overflow-hidden rounded-xl border border-[#E2E8F0] bg-white shadow-[0_1px_2px_rgba(15,23,42,0.03)]" aria-labelledby="agent-property-list-heading">
              <div class="border-b border-[#E2E8F0] px-4 py-4 sm:px-5">
                <h2 id="agent-property-list-heading" class="font-heading text-base font-semibold text-[#0F172A]">Property portfolio</h2>
                <p class="mt-1 text-xs leading-5 text-[#64748B]">Search and filter your visible property records.</p>
              </div>

              <form method="GET" action="{{ route('role.property-management') }}" class="border-b border-[#E2E8F0] bg-[#F8F9FA]/70 p-4">
                <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-2 lg:grid-cols-5">
                  <label class="relative sm:col-span-2 lg:col-span-2">
                    <span class="sr-only">Search title or property code</span>
                    <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                    <input type="search" name="search" value="{{ $filters['search'] }}" placeholder="Search title or property code" class="w-full rounded-lg border border-[#E2E8F0] bg-white py-2.5 pl-9 pr-3 text-sm text-[#0F172A] placeholder:text-[#94A3B8] focus:border-[#B49155] focus:outline-none focus:ring-2 focus:ring-[#B49155]/20">
                  </label>
                  <label>
                    <span class="sr-only">Approval status</span>
                    <select name="approval_status" onchange="this.form.submit()" class="w-full rounded-lg border border-[#E2E8F0] bg-white px-3 py-2.5 text-sm text-[#0F172A] focus:border-[#B49155] focus:outline-none">
                      <option value="ALL" @selected($filters['approval_status'] === 'ALL')>All approval statuses</option>
                      <option value="Approved" @selected($filters['approval_status'] === 'Approved')>Approved</option>
                      <option value="Pending Approval" @selected($filters['approval_status'] === 'Pending Approval')>Pending approval</option>
                      <option value="Rejected" @selected($filters['approval_status'] === 'Rejected')>Rejected</option>
                    </select>
                  </label>
                  <label>
                    <span class="sr-only">Listing status</span>
                    <select name="listing_status" onchange="this.form.submit()" class="w-full rounded-lg border border-[#E2E8F0] bg-white px-3 py-2.5 text-sm text-[#0F172A] focus:border-[#B49155] focus:outline-none">
                      <option value="ALL" @selected($filters['listing_status'] === 'ALL')>All listing statuses</option>
                      <option value="Available" @selected($filters['listing_status'] === 'Available')>Available</option>
                      <option value="Reserved" @selected($filters['listing_status'] === 'Reserved')>Reserved</option>
                      <option value="Sold" @selected($filters['listing_status'] === 'Sold')>Sold</option>
                      <option value="Rented" @selected($filters['listing_status'] === 'Rented')>Rented</option>
                      <option value="SOLD_OR_RENTED" @selected($filters['listing_status'] === 'SOLD_OR_RENTED')>Sold / rented</option>
                    </select>
                  </label>
                  <label>
                    <span class="sr-only">Property category</span>
                    <select name="category_id" onchange="this.form.submit()" class="w-full rounded-lg border border-[#E2E8F0] bg-white px-3 py-2.5 text-sm text-[#0F172A] focus:border-[#B49155] focus:outline-none">
                      <option value="">All categories</option>
                      @foreach ($categoryDropdown as $category)
                        <option value="{{ $category->id }}" @selected((string) ($filters['category_id'] ?? '') === (string) $category->id)>{{ $category->name }}</option>
                      @endforeach
                    </select>
                  </label>
                  <label>
                    <span class="sr-only">Listing purpose</span>
                    <select name="purpose" onchange="this.form.submit()" class="w-full rounded-lg border border-[#E2E8F0] bg-white px-3 py-2.5 text-sm text-[#0F172A] focus:border-[#B49155] focus:outline-none">
                      <option value="ALL" @selected($filters['purpose'] === 'ALL')>All purposes</option>
                      <option value="Sale" @selected($filters['purpose'] === 'Sale')>Sale</option>
                      <option value="Rental" @selected($filters['purpose'] === 'Rental')>Rental</option>
                    </select>
                  </label>
                  <input type="hidden" name="per_page" value="{{ $filters['per_page'] }}">
                  <div class="flex items-center gap-2 sm:col-span-2 lg:col-span-5">
                    <button type="submit" class="inline-flex min-h-10 items-center justify-center gap-2 rounded-lg bg-[#0F172A] px-4 text-sm font-semibold text-white transition-colors hover:bg-[#1E293B]">
                      <x-icon name="search" class="h-4 w-4" />
                      Search
                    </button>
                    @if ($hasAgentPropertyFilters)
                      <a href="{{ route('role.property-management') }}" class="inline-flex min-h-10 items-center rounded-lg border border-[#E2E8F0] bg-white px-4 text-sm font-medium text-[#475569] transition-colors hover:bg-slate-50">Clear filters</a>
                    @endif
                  </div>
                </div>
              </form>

              @if ($properties->count() > 0)
                <div class="hidden overflow-x-auto lg:block">
                  <table class="w-full min-w-[980px] text-left">
                    <thead>
                      <tr class="border-b border-[#E2E8F0] bg-[#F8F9FA] text-[10px] font-semibold uppercase tracking-[0.12em] text-[#64748B]">
                        <th scope="col" class="px-5 py-3">Property</th>
                        <th scope="col" class="px-4 py-3">Category / Purpose</th>
                        <th scope="col" class="px-4 py-3">Price</th>
                        <th scope="col" class="px-4 py-3">Approval</th>
                        <th scope="col" class="px-4 py-3">Listing</th>
                        <th scope="col" class="px-4 py-3">Assignment</th>
                        <th scope="col" class="px-5 py-3 text-right">Actions</th>
                      </tr>
                    </thead>
                    <tbody class="divide-y divide-[#E2E8F0]">
                      @foreach ($properties as $property)
                        @php
                          $listing = $property->listings->first();
                          $activeAssignment = $property->assignments->first();
                          $approvalStatus = $property->approval_status;
                        @endphp
                        <tr class="transition-colors hover:bg-[#F8F9FA]/70">
                          <td class="px-5 py-4">
                            <div class="flex min-w-0 items-center gap-3">
                              @if ($property->media->isNotEmpty())
                                <img src="{{ route('properties.image', ['id' => $property->id]) }}" alt="{{ $property->title }}" class="h-14 w-[76px] shrink-0 rounded-lg border border-[#E2E8F0] object-cover" loading="lazy">
                              @else
                                <span class="flex h-14 w-[76px] shrink-0 items-center justify-center rounded-lg border border-[#E2E8F0] bg-[#F8F9FA] text-[#94A3B8]"><x-icon name="house" class="h-6 w-6" /></span>
                              @endif
                              <div class="min-w-0">
                                <p class="max-w-[240px] truncate text-sm font-semibold text-[#0F172A]">{{ $property->title }}</p>
                                <p class="mt-1 truncate text-xs text-[#64748B]">{{ $property->property_code ?: 'No property code' }}</p>
                                <p class="mt-1 max-w-[250px] truncate text-xs text-[#64748B]">{{ $property->address?->address_line ?? 'Address not provided' }}</p>
                              </div>
                            </div>
                          </td>
                          <td class="px-4 py-4">
                            <p class="text-sm font-medium text-[#0F172A]">{{ $property->category?->name ?? 'Uncategorised' }}</p>
                            <p class="mt-1 text-xs text-[#64748B]">{{ $listing?->purpose ? ucfirst($listing->purpose) : 'No listing' }}</p>
                          </td>
                          <td class="whitespace-nowrap px-4 py-4 text-sm font-semibold text-[#0F172A]">
                            @if ($listing)
                              {{ $listing->currency }} {{ number_format((float) $listing->price, 2) }}
                            @else
                              <span class="font-normal text-[#94A3B8]">Not listed</span>
                            @endif
                          </td>
                          <td class="whitespace-nowrap px-4 py-4">
                            <span @class([
                              'inline-flex rounded-full border px-2.5 py-1 text-[11px] font-semibold',
                              'border-[#E6D9BC] bg-[#FBF8F1] text-[#8A6A32]' => $approvalStatus === 'pending',
                              'border-emerald-200 bg-emerald-50 text-emerald-700' => $approvalStatus === 'approved',
                              'border-rose-200 bg-rose-50 text-rose-700' => $approvalStatus === 'rejected',
                              'border-[#E2E8F0] bg-[#F8F9FA] text-[#64748B]' => ! in_array($approvalStatus, ['pending', 'approved', 'rejected'], true),
                            ])>{{ ucfirst($approvalStatus) }}</span>
                          </td>
                          <td class="whitespace-nowrap px-4 py-4 text-xs text-[#475569]">{{ $listing?->listing_status ? ucfirst($listing->listing_status) : 'Not listed' }}</td>
                          <td class="px-4 py-4 text-xs text-[#475569]">{{ $activeAssignment?->agent?->name ?? 'Not currently assigned' }}</td>
                          <td class="whitespace-nowrap px-5 py-4 text-right">
                            <div class="inline-flex items-center gap-2">
                              @can('view', $property)
                                <a href="{{ route('properties.show', ['id' => $property->id]) }}" class="inline-flex min-h-9 items-center rounded-lg border border-[#E2E8F0] px-3 text-xs font-semibold text-[#0F172A] transition-colors hover:border-[#B49155] hover:text-[#8A6A32]">View</a>
                              @endcan
                              @can('update', $property)
                                <a href="{{ route('properties.edit', ['id' => $property->id]) }}" class="inline-flex min-h-9 items-center rounded-lg bg-[#0F172A] px-3 text-xs font-semibold text-white transition-colors hover:bg-[#1E293B]">Edit</a>
                              @endcan
                            </div>
                          </td>
                        </tr>
                      @endforeach
                    </tbody>
                  </table>
                </div>

                <div class="divide-y divide-[#E2E8F0] lg:hidden">
                  @foreach ($properties as $property)
                    @php
                      $listing = $property->listings->first();
                      $activeAssignment = $property->assignments->first();
                      $approvalStatus = $property->approval_status;
                    @endphp
                    <article class="p-4 sm:p-5">
                      <div class="flex min-w-0 gap-3 sm:gap-4">
                        @if ($property->media->isNotEmpty())
                          <img src="{{ route('properties.image', ['id' => $property->id]) }}" alt="{{ $property->title }}" class="h-24 w-28 shrink-0 rounded-lg border border-[#E2E8F0] object-cover sm:h-28 sm:w-36" loading="lazy">
                        @else
                          <span class="flex h-24 w-28 shrink-0 items-center justify-center rounded-lg border border-[#E2E8F0] bg-[#F8F9FA] text-[#94A3B8] sm:h-28 sm:w-36"><x-icon name="house" class="h-7 w-7" /></span>
                        @endif
                        <div class="min-w-0 flex-1">
                          <h3 class="truncate text-sm font-semibold text-[#0F172A] sm:text-base">{{ $property->title }}</h3>
                          <p class="mt-1 truncate text-xs text-[#64748B]">{{ $property->property_code ?: 'No property code' }}</p>
                          <span @class([
                            'mt-2 inline-flex rounded-full border px-2.5 py-1 text-[11px] font-semibold',
                            'border-[#E6D9BC] bg-[#FBF8F1] text-[#8A6A32]' => $approvalStatus === 'pending',
                            'border-emerald-200 bg-emerald-50 text-emerald-700' => $approvalStatus === 'approved',
                            'border-rose-200 bg-rose-50 text-rose-700' => $approvalStatus === 'rejected',
                            'border-[#E2E8F0] bg-[#F8F9FA] text-[#64748B]' => ! in_array($approvalStatus, ['pending', 'approved', 'rejected'], true),
                          ])>{{ ucfirst($approvalStatus) }}</span>
                        </div>
                      </div>
                      <dl class="mt-4 grid grid-cols-2 gap-x-4 gap-y-3 rounded-lg bg-[#F8F9FA] p-3 text-xs">
                        <div class="min-w-0">
                          <dt class="text-[#64748B]">Category</dt>
                          <dd class="mt-1 truncate font-medium text-[#0F172A]">{{ $property->category?->name ?? 'Uncategorised' }}</dd>
                        </div>
                        <div class="min-w-0">
                          <dt class="text-[#64748B]">Purpose / Status</dt>
                          <dd class="mt-1 truncate font-medium text-[#0F172A]">{{ $listing ? ucfirst($listing->purpose).' · '.ucfirst($listing->listing_status) : 'Not listed' }}</dd>
                        </div>
                        <div class="min-w-0">
                          <dt class="text-[#64748B]">Address</dt>
                          <dd class="mt-1 truncate font-medium text-[#0F172A]">{{ $property->address?->address_line ?? 'Address not provided' }}</dd>
                        </div>
                        <div class="min-w-0">
                          <dt class="text-[#64748B]">Price</dt>
                          <dd class="mt-1 truncate font-medium text-[#0F172A]">{{ $listing ? $listing->currency.' '.number_format((float) $listing->price, 2) : 'Not listed' }}</dd>
                        </div>
                        <div class="col-span-2 min-w-0">
                          <dt class="text-[#64748B]">Assigned Agent</dt>
                          <dd class="mt-1 truncate font-medium text-[#0F172A]">{{ $activeAssignment?->agent?->name ?? 'Not currently assigned' }}</dd>
                        </div>
                      </dl>
                      <div class="mt-3 flex gap-2">
                        @can('view', $property)
                          <a href="{{ route('properties.show', ['id' => $property->id]) }}" class="inline-flex min-h-10 flex-1 items-center justify-center rounded-lg border border-[#E2E8F0] px-3 text-xs font-semibold text-[#0F172A] transition-colors hover:border-[#B49155] hover:text-[#8A6A32]">View property</a>
                        @endcan
                        @can('update', $property)
                          <a href="{{ route('properties.edit', ['id' => $property->id]) }}" class="inline-flex min-h-10 flex-1 items-center justify-center rounded-lg bg-[#0F172A] px-3 text-xs font-semibold text-white transition-colors hover:bg-[#1E293B]">Edit</a>
                        @endcan
                      </div>
                    </article>
                  @endforeach
                </div>
              @else
                <div class="px-5 py-14 text-center">
                  <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-xl border border-[#E2E8F0] bg-[#F8F9FA] text-[#94A3B8]"><x-icon name="house" class="h-6 w-6" /></span>
                  <h3 class="mt-4 font-heading text-base font-semibold text-[#0F172A]">{{ $hasAgentPropertyFilters ? 'No properties match these filters' : 'Your portfolio is ready to grow' }}</h3>
                  <p class="mx-auto mt-1 max-w-md text-sm leading-6 text-[#64748B]">{{ $hasAgentPropertyFilters ? 'Adjust your search or filters to see more properties.' : 'Properties currently assigned to you will appear here.' }}</p>
                  <div class="mt-4 flex flex-wrap justify-center gap-2">
                    @if ($hasAgentPropertyFilters)
                      <a href="{{ route('role.property-management') }}" class="inline-flex min-h-10 items-center rounded-lg border border-[#E2E8F0] px-4 text-sm font-semibold text-[#0F172A] hover:bg-[#F8F9FA]">Clear filters</a>
                    @endif
                    <a href="{{ route('properties.create') }}" class="inline-flex min-h-10 items-center gap-2 rounded-lg bg-[#0F172A] px-4 text-sm font-semibold text-white transition-colors hover:bg-[#1E293B]"><x-icon name="plus" class="h-4 w-4 text-[#D2B77E]" />Add Property</a>
                  </div>
                </div>
              @endif

              @if ($properties->total() > 0)
                <footer class="flex flex-col items-center justify-between gap-3 border-t border-[#E2E8F0] bg-[#F8F9FA]/70 px-4 py-3 text-xs text-[#64748B] sm:flex-row sm:px-5">
                  <p class="tabular-nums">Showing {{ $properties->firstItem() }}–{{ $properties->lastItem() }} of {{ $properties->total() }} properties</p>
                  @if ($properties->hasPages())
                    <nav class="flex items-center gap-1.5" aria-label="Property pagination">
                      @if ($properties->onFirstPage())
                        <span aria-disabled="true" class="rounded-lg border border-[#E2E8F0] bg-white px-3 py-2 opacity-40">Previous</span>
                      @else
                        <a href="{{ $properties->previousPageUrl() }}" class="rounded-lg border border-[#E2E8F0] bg-white px-3 py-2 text-[#0F172A] hover:bg-slate-50">Previous</a>
                      @endif
                      @php
                        $pageStart = max(1, $properties->currentPage() - 2);
                        $pageEnd = min($properties->lastPage(), $properties->currentPage() + 2);
                      @endphp
                      @foreach ($properties->getUrlRange($pageStart, $pageEnd) as $page => $url)
                        <a href="{{ $url }}" @if ($page === $properties->currentPage()) aria-current="page" @endif @class(['rounded-lg border px-3 py-2', 'border-[#0F172A] bg-[#0F172A] font-semibold text-white' => $page === $properties->currentPage(), 'border-[#E2E8F0] bg-white text-[#0F172A] hover:bg-slate-50' => $page !== $properties->currentPage()])>{{ $page }}</a>
                      @endforeach
                      @if ($properties->hasMorePages())
                        <a href="{{ $properties->nextPageUrl() }}" class="rounded-lg border border-[#E2E8F0] bg-white px-3 py-2 text-[#0F172A] hover:bg-slate-50">Next</a>
                      @else
                        <span aria-disabled="true" class="rounded-lg border border-[#E2E8F0] bg-white px-3 py-2 opacity-40">Next</span>
                      @endif
                    </nav>
                  @endif
                </footer>
              @endif
            </section>
          </main>
        </div>
      </div>
    @else
    @php
      $listingUpdateUrlTemplate = route('properties.listings.update', [
        'propertyId' => '__PROPERTY_ID__',
        'listingId' => '__LISTING_ID__',
      ]);
      $listingFormOldInput = [
        'form' => old('_listingForm'),
        'propertyId' => old('_listingPropertyId'),
        'listingId' => old('_listingId'),
        'purpose' => old('purpose'),
        'price' => old('price'),
        'currency' => old('currency'),
        'listing_status' => old('listing_status'),
        'published_at' => old('published_at'),
      ];
    @endphp

    <!-- Left Navigation Sidebar -->
    <x-admin.sidebar />

    <!-- Main Workspace Shell -->
    <div class="flex-1 flex flex-col min-w-0">
      <!-- Top Navigation Bar -->
      <header class="bg-white border-b border-[#E2E8F0] sticky top-0 z-30 h-16 flex items-center">
        <div class="w-full max-w-[1520px] mx-auto px-4 sm:px-6 lg:px-8 flex items-center justify-between gap-4">
          <!-- Left: Mobile Trigger + Breadcrumb + Page Context -->
          <div class="flex items-center gap-3 min-w-0">
            <button
              type="button"
              onclick="toggleMobileSidebar(true)"
              class="lg:hidden p-2 rounded-[4px] border border-[#E2E8F0] text-slate-700 hover:bg-slate-50"
              aria-label="Open menu"
            >
              <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
              </svg>
            </button>

            <div class="min-w-0">
              <nav class="flex items-center gap-1.5 text-xs text-[#64748B]" aria-label="Breadcrumb">
                <a href="#overview" onclick="handleNavToast(event, 'Overview')" class="hover:text-[#0F172A] transition-colors">Dashboard</a>
                <svg class="w-3.5 h-3.5 text-slate-400 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                </svg>
                <span class="font-medium text-[#0F172A] truncate">Property Management</span>
              </nav>
              <p class="text-[11px] text-[#64748B] hidden sm:block truncate mt-0.5">
                Portfolio Inventory, Approval Queue &amp; Listing Lifecycle
              </p>
            </div>
          </div>

          <!-- Right: Notification Icon & Authenticated Profile Menu -->
          <div class="flex items-center gap-2.5 shrink-0">
            <!-- Notification Bell -->
            <div class="relative" id="notificationWrapper">
              <button
                type="button"
                onclick="togglePopover('notificationPopover')"
                class="relative p-2 rounded-[4px] border border-[#E2E8F0] bg-white text-slate-600 hover:text-[#0F172A] hover:bg-slate-50 transition-colors"
                aria-label="Notifications"
              >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9" />
                  <path stroke-linecap="round" stroke-linejoin="round" d="M13.73 21a2 2 0 0 1-3.46 0" />
                </svg>
                <span id="notifIndicator" class="absolute top-1.5 right-1.5 w-1.5 h-1.5 rounded-full bg-[#B49155]"></span>
              </button>

              <!-- Notifications Popover -->
              <div
                id="notificationPopover"
                class="hidden absolute right-0 mt-2 w-80 bg-white rounded-[6px] border border-[#E2E8F0] shadow-sm z-40 overflow-hidden"
              >
                <div class="px-4 py-2.5 border-b border-[#E2E8F0] bg-[#F8F9FA] flex items-center justify-between">
                  <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-700">Approval &amp; Listing Alerts</span>
                  <button type="button" onclick="markAllRead()" class="text-xs font-medium text-[#9A7A42] hover:underline">Mark read</button>
                </div>
                <div class="divide-y divide-[#E2E8F0] max-h-64 overflow-y-auto text-xs">
                  <div class="p-3.5 hover:bg-slate-50">
                    <div class="flex items-center justify-between">
                      <span class="font-semibold text-[#0F172A]">Submission Awaiting Review</span>
                      <span class="text-[10px] font-medium px-1.5 py-0.5 rounded bg-amber-50 text-amber-700 border border-amber-200">Pending</span>
                    </div>
                    <p class="text-[#64748B] mt-1">EL-2026-014 (Villa Aurelia, Lake Como) submitted by Agent Isabella Rossi.</p>
                    <span class="text-[11px] text-slate-400 mt-1 block tabular-nums">18 mins ago</span>
                  </div>
                  <div class="p-3.5 hover:bg-slate-50">
                    <div class="flex items-center justify-between">
                      <span class="font-semibold text-[#0F172A]">Listing Status Updated</span>
                      <span class="text-[10px] font-medium px-1.5 py-0.5 rounded bg-purple-50 text-purple-700 border border-purple-200">Reserved</span>
                    </div>
                    <p class="text-[#64748B] mt-1">EL-2026-004 moved to Reserved following escrow deposit confirmation.</p>
                    <span class="text-[11px] text-slate-400 mt-1 block tabular-nums">2 hours ago</span>
                  </div>
                </div>
              </div>
            </div>

            <!-- Authenticated User Profile Menu -->
            <div class="relative" id="profileMenuWrapper">
              <button
                type="button"
                onclick="togglePopover('profilePopover')"
                class="flex items-center gap-2.5 pl-2.5 pr-3 py-1.5 rounded-[4px] border border-[#E2E8F0] bg-white hover:bg-slate-50 transition-colors"
                aria-expanded="false"
              >
                <div id="headerAvatar" class="w-7 h-7 rounded-[4px] bg-[#0F172A] text-[#B49155] text-xs font-semibold flex items-center justify-center shrink-0">
                  VS
                </div>
                <div class="hidden sm:block text-left leading-tight">
                  <div id="headerUserName" class="text-xs font-semibold text-[#0F172A]">Victoria Sterling</div>
                  <div id="headerUserRole" class="text-[11px] text-[#64748B]">Super Admin</div>
                </div>
                <svg class="w-3.5 h-3.5 text-slate-400 hidden sm:block" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                </svg>
              </button>

              <!-- Profile Dropdown with Policy Context Switcher & Logout -->
              <div
                id="profilePopover"
                class="hidden absolute right-0 mt-2 w-64 bg-white rounded-[6px] border border-[#E2E8F0] shadow-sm z-40 overflow-hidden"
              >
                <div class="px-4 py-3 border-b border-[#E2E8F0] bg-[#F8F9FA]">
                  <p id="dropdownUserName" class="text-xs font-semibold text-[#0F172A]">Victoria Sterling</p>
                  <p id="dropdownUserEmail" class="text-[11px] text-[#64748B] truncate">v.sterling@estateluxe.com</p>
                  <span id="dropdownRoleBadge" class="inline-flex items-center gap-1 mt-1.5 px-2 py-0.5 rounded text-[10px] font-semibold bg-[#0F172A] text-white">
                    Super Admin · Single Authority
                  </span>
                </div>

                <!-- Session Role Previewer (Demonstrates Laravel Policy Authorization Enforcement) -->
                <div class="p-2 border-b border-[#E2E8F0]">
                  <div class="px-2 py-1 text-[10px] font-semibold uppercase tracking-wider text-[#64748B]">
                    Preview Policy Context
                  </div>
                  <button
                    type="button"
                    onclick="switchAuthenticatedRole('Super Admin')"
                    id="roleOptSuperAdmin"
                    class="w-full text-left px-2.5 py-1.5 rounded-[4px] text-xs flex items-center justify-between hover:bg-slate-100 text-[#0F172A] font-medium"
                  >
                    <span>Super Admin (1 Account)</span>
                    <span class="text-[10px] text-[#9A7A42] font-semibold">Active</span>
                  </button>
                  <button
                    type="button"
                    onclick="switchAuthenticatedRole('Admin')"
                    id="roleOptAdmin"
                    class="w-full text-left px-2.5 py-1.5 rounded-[4px] text-xs flex items-center justify-between hover:bg-slate-100 text-slate-600"
                  >
                    <span>Admin (Operations)</span>
                    <span class="text-[10px] text-slate-400">Switch</span>
                  </button>
                  <button
                    type="button"
                    onclick="switchAuthenticatedRole('Agent')"
                    id="roleOptAgent"
                    class="w-full text-left px-2.5 py-1.5 rounded-[4px] text-xs flex items-center justify-between hover:bg-slate-100 text-slate-600"
                  >
                    <span>Agent (Julian Vance)</span>
                    <span class="text-[10px] text-slate-400">Switch</span>
                  </button>
                </div>

                <div class="p-1.5">
                  <button
                    type="button"
                    onclick="handleNavToast(event, 'Settings')"
                    class="w-full text-left px-3 py-2 rounded-[4px] text-xs text-slate-700 hover:bg-slate-50 flex items-center gap-2"
                  >
                    <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                      <circle cx="12" cy="12" r="3" />
                      <path stroke-linecap="round" stroke-linejoin="round" d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z" />
                    </svg>
                    <span>Account Preferences</span>
                  </button>
                  <button
                    type="button"
                    onclick="handleLogout()"
                    class="w-full text-left px-3 py-2 rounded-[4px] text-xs font-medium text-red-700 hover:bg-red-50 flex items-center gap-2"
                  >
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9" />
                    </svg>
                    <span>Sign Out</span>
                  </button>
                </div>
              </div>
            </div>
          </div>
        </div>
      </header>

      <!-- Main Operational Content -->
      <main class="flex-1 w-full max-w-[1520px] mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-6">
        @if (session('success'))
          <div id="propertySuccessMessage" role="status" class="rounded-[4px] border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
            {{ session('success') }}
          </div>
        @endif

        @if ($errors->any())
          <div role="alert" class="rounded-[4px] border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
            <ul class="list-inside list-disc space-y-1">
              @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
              @endforeach
            </ul>
          </div>
        @endif

        <!-- 5. Page Header -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
          <div>
            <div class="flex items-center gap-2.5">
              <h1 class="font-heading text-xl sm:text-2xl font-bold tracking-tight text-[#0F172A]">
                Property Management
              </h1>
              <span id="policyModePill" class="text-[11px] font-medium px-2 py-0.5 rounded-[4px] bg-slate-100 text-slate-700 border border-[#E2E8F0]">
                Full Governance
              </span>
            </div>
            <p class="text-sm text-[#64748B] mt-1">
              Manage property records, review submissions, and monitor property listings.
            </p>
          </div>

          <div class="flex items-center gap-2.5 shrink-0">
            <button
              type="button"
              onclick="simulateSync()"
              class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-[4px] border border-[#E2E8F0] bg-white text-xs font-medium text-slate-700 hover:bg-slate-50 transition-colors"
              title="Refresh property inventory"
            >
              <svg id="syncIcon" class="w-3.5 h-3.5 text-slate-500" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M23 4v6h-6M1 20v-6h6" />
                <path stroke-linecap="round" stroke-linejoin="round" d="M3.51 9a9 9 0 0 1 14.85-3.36L23 10M1 14l4.64 4.36A9 9 0 0 0 20.49 15" />
              </svg>
              <span>Refresh</span>
            </button>

            <a
              href="{{ route('role.add-property') }}"
              class="inline-flex items-center gap-1.5 px-4 py-2 rounded-[4px] bg-[#0F172A] hover:bg-[#1E293B] text-white text-xs font-semibold tracking-wide transition-colors"
            >
              <svg class="w-3.5 h-3.5 text-[#B49155]" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24">
                <line x1="12" y1="5" x2="12" y2="19" stroke-linecap="round" />
                <line x1="5" y1="12" x2="19" y2="12" stroke-linecap="round" />
              </svg>
              <span>+ Add Property</span>
            </a>
          </div>
        </div>

        <!-- Compact Statistics Overview (5 Informative KPI Strip Cards) -->
        <section aria-label="Property Portfolio Metrics" class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-4">
          <!-- 1. Total Properties -->
          <button
            type="button"
            onclick="quickFilterMetric('ALL', 'ALL')"
            class="text-left bg-white rounded-[6px] border border-[#E2E8F0] hover:border-slate-300 p-4 transition-colors focus:outline-none focus:ring-1 focus:ring-[#0F172A]"
          >
            <div class="flex items-center justify-between">
              <span class="text-[11px] font-semibold uppercase tracking-wider text-[#64748B]">Total Properties</span>
              <span class="w-1.5 h-1.5 rounded-full bg-[#0F172A]"></span>
            </div>
            <div class="mt-2.5 flex items-baseline justify-between">
              <span id="metricTotal" class="font-heading text-2xl font-bold text-[#0F172A] tabular-nums">{{ $statistics['total_properties'] }}</span>
              <span id="metricPortfolioValue" class="text-[11px] text-[#64748B] tabular-nums">{{ $statistics['sale_listings'] }} sale listing{{ $statistics['sale_listings'] === 1 ? '' : 's' }}</span>
            </div>
          </button>

          <!-- 2. Pending Approval -->
          <button
            type="button"
            onclick="quickFilterMetric('Pending Approval', 'ALL')"
            class="text-left bg-white rounded-[6px] border border-[#E2E8F0] hover:border-amber-300 p-4 transition-colors focus:outline-none focus:ring-1 focus:ring-amber-600"
          >
            <div class="flex items-center justify-between">
              <span class="text-[11px] font-semibold uppercase tracking-wider text-[#64748B]">Pending Approval</span>
              <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
            </div>
            <div class="mt-2.5 flex items-baseline justify-between">
              <span id="metricPending" class="font-heading text-2xl font-bold text-amber-700 tabular-nums">{{ $statistics['pending_properties'] }}</span>
              <span class="text-[11px] text-amber-700 font-medium">Review queue</span>
            </div>
          </button>

          <!-- 3. Approved Properties -->
          <button
            type="button"
            onclick="quickFilterMetric('Approved', 'ALL')"
            class="text-left bg-white rounded-[6px] border border-[#E2E8F0] hover:border-emerald-300 p-4 transition-colors focus:outline-none focus:ring-1 focus:ring-emerald-600"
          >
            <div class="flex items-center justify-between">
              <span class="text-[11px] font-semibold uppercase tracking-wider text-[#64748B]">Approved Properties</span>
              <span class="w-1.5 h-1.5 rounded-full bg-emerald-600"></span>
            </div>
            <div class="mt-2.5 flex items-baseline justify-between">
              <span id="metricApproved" class="font-heading text-2xl font-bold text-emerald-700 tabular-nums">{{ $statistics['approved_properties'] }}</span>
              <span class="text-[11px] text-[#64748B]">Verified</span>
            </div>
          </button>

          <!-- 4. Available Listings -->
          <button
            type="button"
            onclick="quickFilterMetric('ALL', 'Available')"
            class="text-left bg-white rounded-[6px] border border-[#E2E8F0] hover:border-blue-300 p-4 transition-colors focus:outline-none focus:ring-1 focus:ring-blue-600"
          >
            <div class="flex items-center justify-between">
              <span class="text-[11px] font-semibold uppercase tracking-wider text-[#64748B]">Available Listings</span>
              <span class="w-1.5 h-1.5 rounded-full bg-blue-600"></span>
            </div>
            <div class="mt-2.5 flex items-baseline justify-between">
              <span id="metricAvailable" class="font-heading text-2xl font-bold text-blue-700 tabular-nums">{{ $statistics['available_listings'] }}</span>
              <span class="text-[11px] text-[#64748B]">Active market</span>
            </div>
          </button>

          <!-- 5. Sold / Rented -->
          <button
            type="button"
            onclick="quickFilterMetric('ALL', 'SOLD_OR_RENTED')"
            class="col-span-2 sm:col-span-1 text-left bg-white rounded-[6px] border border-[#E2E8F0] hover:border-slate-400 p-4 transition-colors focus:outline-none focus:ring-1 focus:ring-[#0F172A]"
          >
            <div class="flex items-center justify-between">
              <span class="text-[11px] font-semibold uppercase tracking-wider text-[#64748B]">Sold / Rented</span>
              <span class="w-1.5 h-1.5 rounded-full bg-slate-800"></span>
            </div>
            <div class="mt-2.5 flex items-baseline justify-between">
              <span id="metricClosed" class="font-heading text-2xl font-bold text-[#0F172A] tabular-nums">{{ $statistics['closed_listings'] }}</span>
              <span class="text-[11px] text-[#64748B]">Closed deals</span>
            </div>
          </button>
        </section>

        <!-- Primary Operational Surface: Filtering Toolbar + Property Table -->
        <section class="bg-white rounded-[6px] border border-[#E2E8F0] overflow-hidden">
          <!-- Search and 6-Dimension Filtering Toolbar -->
          <form id="propertyFiltersForm" method="GET" action="{{ route('role.property-management') }}">
          <div class="p-4 border-b border-[#E2E8F0] bg-[#F8F9FA]/70 space-y-3">
            <div class="grid grid-cols-1 md:grid-cols-12 gap-2.5">
              <!-- 1. Search by property title or property code -->
              <div class="md:col-span-4 relative">
                <div class="pointer-events-none absolute inset-y-0 left-0 pl-3 flex items-center text-slate-400">
                  <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                    <circle cx="11" cy="11" r="8" />
                    <line x1="21" y1="21" x2="16.65" y2="16.65" stroke-linecap="round" />
                  </svg>
                </div>
                <input
                  id="searchInput"
                  name="search"
                  type="text"
                  value="{{ $filters['search'] }}"
                  placeholder="Search title or property code..."
                  aria-label="Search by property title or property code"
                  class="w-full pl-9 pr-3 py-2 text-xs bg-white border border-[#E2E8F0] rounded-[4px] text-[#0F172A] placeholder-[#64748B] focus:outline-none focus:border-[#0F172A] focus:ring-1 focus:ring-[#0F172A]"
                />
              </div>

              <!-- 2. Approval Status -->
              <div class="md:col-span-2">
                <select
                  id="approvalFilter"
                  name="approval_status"
                  onchange="this.form.submit()"
                  aria-label="Approval Status"
                  class="w-full px-2.5 py-2 text-xs bg-white border border-[#E2E8F0] rounded-[4px] text-[#0F172A] font-medium focus:outline-none focus:border-[#0F172A]"
                >
                  <option value="ALL" @selected($filters['approval_status'] === 'ALL')>Approval: All</option>
                  <option value="Approved" @selected($filters['approval_status'] === 'Approved')>Approved</option>
                  <option value="Pending Approval" @selected($filters['approval_status'] === 'Pending Approval')>Pending Approval</option>
                  <option value="Rejected" @selected($filters['approval_status'] === 'Rejected')>Rejected</option>
                </select>
              </div>

              <!-- 3. Listing Status -->
              <div class="md:col-span-2">
                <select
                  id="listingStatusFilter"
                  name="listing_status"
                  onchange="this.form.submit()"
                  aria-label="Listing Status"
                  class="w-full px-2.5 py-2 text-xs bg-white border border-[#E2E8F0] rounded-[4px] text-[#0F172A] font-medium focus:outline-none focus:border-[#0F172A]"
                >
                  <option value="ALL" @selected($filters['listing_status'] === 'ALL')>Listing: All</option>
                  <option value="Available" @selected($filters['listing_status'] === 'Available')>Available</option>
                  <option value="Reserved" @selected($filters['listing_status'] === 'Reserved')>Reserved</option>
                  <option value="Sold" @selected($filters['listing_status'] === 'Sold')>Sold</option>
                  <option value="Rented" @selected($filters['listing_status'] === 'Rented')>Rented</option>
                  <option value="SOLD_OR_RENTED" @selected($filters['listing_status'] === 'SOLD_OR_RENTED')>Sold / Rented</option>
                </select>
              </div>

              <!-- 4. Property Category -->
              <div class="md:col-span-2">
                <select
                  id="categoryFilter"
                  name="category_id"
                  onchange="this.form.submit()"
                  aria-label="Property Category"
                  class="w-full px-2.5 py-2 text-xs bg-white border border-[#E2E8F0] rounded-[4px] text-[#0F172A] font-medium focus:outline-none focus:border-[#0F172A]"
                >
                  <option value="">Category: All</option>
                  @foreach ($categoryDropdown as $category)
                    <option value="{{ $category->id }}" @selected((string) ($filters['category_id'] ?? '') === (string) $category->id)>
                      {{ $category->name }}
                    </option>
                  @endforeach
                </select>
              </div>

              <!-- 5. Listing Purpose: Sale / Rental -->
              <div class="md:col-span-2">
                <select
                  id="purposeFilter"
                  name="purpose"
                  onchange="this.form.submit()"
                  aria-label="Listing Purpose"
                  class="w-full px-2.5 py-2 text-xs bg-white border border-[#E2E8F0] rounded-[4px] text-[#0F172A] font-medium focus:outline-none focus:border-[#0F172A]"
                >
                  <option value="ALL" @selected($filters['purpose'] === 'ALL')>Purpose: All</option>
                  <option value="Sale" @selected($filters['purpose'] === 'Sale')>Sale</option>
                  <option value="Rental" @selected($filters['purpose'] === 'Rental')>Rental</option>
                </select>
              </div>
            </div>
            <input type="hidden" name="per_page" value="{{ $filters['per_page'] }}" />

            <!-- Second Row of Toolbar: Assigned Agent + Active Filter Summary + Reset -->
            <div class="flex flex-wrap items-center justify-between gap-2.5 pt-1">
              <div class="flex flex-wrap items-center gap-2.5">
                <!-- 6. Assigned Agent -->
                <div class="flex items-center gap-2">
                  <label for="agentFilter" class="text-[11px] font-medium text-[#64748B]">Assigned Agent:</label>
                  <select
                    id="agentFilter"
                    name="agent_id"
                    onchange="this.form.submit()"
                    class="px-2.5 py-1.5 text-xs bg-white border border-[#E2E8F0] rounded-[4px] text-[#0F172A] font-medium focus:outline-none focus:border-[#0F172A]"
                  >
                    <option value="ALL" @selected($filters['agent_id'] === 'ALL')>All Agents</option>
                    @foreach ($agentDropdown as $agent)
                      <option value="{{ $agent->id }}" @selected((string) $filters['agent_id'] === (string) $agent->id)>
                        {{ $agent->name }}
                      </option>
                    @endforeach
                    <option value="UNASSIGNED" @selected($filters['agent_id'] === 'UNASSIGNED')>Unassigned</option>
                  </select>
                </div>

                <span id="filterSummaryBadge" class="hidden text-[11px] text-[#64748B] pl-2 border-l border-[#E2E8F0]"></span>
              </div>

              <button
                id="resetFiltersBtn"
                type="button"
                onclick="window.location.href='{{ route('role.property-management') }}'"
                @disabled(!request()->query())
                class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-[4px] text-xs font-medium border border-[#E2E8F0] bg-white text-slate-400 disabled:opacity-50 disabled:cursor-not-allowed enabled:text-[#0F172A] enabled:hover:bg-slate-50 transition-colors"
              >
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                </svg>
                <span>Clear filters</span>
              </button>
            </div>
          </div>
          </form>

          <!-- Precision Data Table -->
          <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse min-w-[1120px]">
              <thead>
                <tr class="border-b border-[#E2E8F0] bg-[#F8F9FA] text-[11px] font-semibold uppercase tracking-wider text-[#64748B]">
                  <th scope="col" class="py-3 pl-4 pr-3 w-[28%]">Property &amp; Code</th>
                  <th scope="col" class="py-3 px-3 w-[13%]">Category / Purpose</th>
                  <th scope="col" class="py-3 px-3 w-[12%]">Valuation / Rate</th>
                  <th scope="col" class="py-3 px-3 w-[12%]">Approval Status</th>
                  <th scope="col" class="py-3 px-3 w-[11%]">Listing Status</th>
                  <th scope="col" class="py-3 px-3 w-[13%]">Assigned Agent</th>
                  <th scope="col" class="py-3 pl-3 pr-4 text-right w-[11%]">Actions</th>
                </tr>
              </thead>
              <tbody id="propertyTableBody" class="divide-y divide-[#E2E8F0] text-xs bg-white">
                <!-- Populated dynamically -->
              </tbody>
            </table>
          </div>

          <!-- Empty Filter State -->
          <div id="emptyState" class="hidden py-14 px-6 text-center bg-white">
            <div class="mx-auto w-10 h-10 rounded-[4px] bg-slate-100 border border-[#E2E8F0] flex items-center justify-center text-slate-500 mb-3">
              <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                <circle cx="11" cy="11" r="8" />
                <line x1="21" y1="21" x2="16.65" y2="16.65" stroke-linecap="round" />
              </svg>
            </div>
            <h3 class="font-heading text-sm font-semibold text-[#0F172A]">No properties match the active criteria</h3>
            <p class="text-xs text-[#64748B] max-w-md mx-auto mt-1">
              Adjust your search query, approval status, listing status, category, or assigned agent filter.
            </p>
            <button
              type="button"
              onclick="resetFilters()"
              class="mt-4 px-3.5 py-2 rounded-[4px] bg-[#0F172A] text-white text-xs font-medium hover:bg-[#1E293B] transition-colors"
            >
              Reset all filters
            </button>
          </div>

          <!-- Pagination Footer -->
          <div id="paginationBar" class="px-4 py-3 border-t border-[#E2E8F0] bg-[#F8F9FA] flex flex-col sm:flex-row items-center justify-between gap-3 text-xs text-[#64748B]">
            <div class="flex items-center gap-3">
              <span id="paginationInfo" class="tabular-nums font-medium text-[#0F172A]">
                @if ($properties->total() > 0)
                  Showing {{ $properties->firstItem() }}–{{ $properties->lastItem() }} of {{ $properties->total() }} properties
                @else
                  Showing 0 properties
                @endif
              </span>
              <form method="GET" action="{{ route('role.property-management') }}" class="flex items-center gap-1.5 border-l border-[#E2E8F0] pl-3">
                @foreach (['search', 'approval_status', 'listing_status', 'category_id', 'purpose', 'agent_id'] as $queryKey)
                  @if (filled(request()->input($queryKey)))
                    <input type="hidden" name="{{ $queryKey }}" value="{{ request()->input($queryKey) }}" />
                  @endif
                @endforeach
                <label for="pageSizeSelect">Rows:</label>
                <select
                  id="pageSizeSelect"
                  name="per_page"
                  onchange="this.form.submit()"
                  class="bg-white border border-[#E2E8F0] rounded-[4px] px-2 py-1 text-xs font-medium text-[#0F172A] focus:outline-none focus:border-[#0F172A]"
                >
                  <option value="8" @selected($filters['per_page'] === 8)>8</option>
                  <option value="12" @selected($filters['per_page'] === 12)>12</option>
                  <option value="20" @selected($filters['per_page'] === 20)>20</option>
                </select>
              </form>
            </div>
            <div id="paginationButtons" class="flex items-center gap-1.5">
              @if ($properties->hasPages())
                @if ($properties->onFirstPage())
                  <span aria-disabled="true" class="px-2.5 py-1 rounded-[4px] border border-[#E2E8F0] bg-white text-[#0F172A] opacity-40 cursor-not-allowed">Prev</span>
                @else
                  <a href="{{ $properties->previousPageUrl() }}" class="px-2.5 py-1 rounded-[4px] border border-[#E2E8F0] bg-white text-[#0F172A] hover:bg-slate-50">Prev</a>
                @endif

                @php($pageStart = max(1, $properties->currentPage() - 2))
                @php($pageEnd = min($properties->lastPage(), $properties->currentPage() + 2))
                @foreach ($properties->getUrlRange($pageStart, $pageEnd) as $page => $url)
                  <a
                    href="{{ $url }}"
                    @if ($page === $properties->currentPage()) aria-current="page" @endif
                    class="w-7 py-1 rounded-[4px] border text-center font-semibold tabular-nums {{ $page === $properties->currentPage() ? 'bg-[#0F172A] text-white border-[#0F172A]' : 'bg-white text-[#0F172A] border-[#E2E8F0] hover:bg-slate-50' }}"
                  >{{ $page }}</a>
                @endforeach

                @if ($properties->hasMorePages())
                  <a href="{{ $properties->nextPageUrl() }}" class="px-2.5 py-1 rounded-[4px] border border-[#E2E8F0] bg-white text-[#0F172A] hover:bg-slate-50">Next</a>
                @else
                  <span aria-disabled="true" class="px-2.5 py-1 rounded-[4px] border border-[#E2E8F0] bg-white text-[#0F172A] opacity-40 cursor-not-allowed">Next</span>
                @endif
              @endif
            </div>
          </div>
        </section>
      </main>
    </div>

    <!-- Slide-Over Drawer: Property Record Details, Policy Actions & Approval Review -->
    <div id="propertyDrawerOverlay" class="fixed inset-0 z-50 hidden" role="dialog" aria-modal="true" aria-labelledby="drawerHeading">
      <div onclick="closePropertyDrawer()" class="fixed inset-0 bg-slate-950/50 transition-opacity"></div>
      <div class="fixed inset-y-0 right-0 max-w-full flex pl-8 sm:pl-16">
        <div class="w-screen max-w-2xl bg-white border-l border-[#E2E8F0] flex flex-col h-full overflow-hidden">
          <!-- Drawer Header -->
          <div class="px-6 py-4 bg-[#0F172A] text-white flex items-center justify-between shrink-0">
            <div class="flex items-center gap-2.5 min-w-0">
              <span id="drawerPropertyCode" class="font-mono text-xs font-semibold px-2 py-0.5 rounded-[4px] bg-[#1E293B] text-[#B49155] border border-slate-700 tabular-nums">
                EL-2026-001
              </span>
              <h2 id="drawerHeading" class="font-heading text-sm font-semibold truncate">Property Record Specification</h2>
            </div>
            <button
              type="button"
              onclick="closePropertyDrawer()"
              class="p-1.5 rounded-[4px] text-slate-400 hover:text-white hover:bg-slate-800 transition-colors"
              aria-label="Close drawer"
            >
              <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
              </svg>
            </button>
          </div>

          <!-- Drawer Body -->
          <div id="propertyDrawerBody" class="flex-1 overflow-y-auto p-6 space-y-6">
            <!-- Populated dynamically -->
          </div>

          <!-- Drawer Policy-Enforced Footer -->
          <div id="propertyDrawerFooter" class="px-6 py-3.5 bg-[#F8F9FA] border-t border-[#E2E8F0] flex flex-wrap items-center justify-between gap-2.5 shrink-0">
            <!-- Populated dynamically -->
          </div>
        </div>
      </div>
    </div>

    <!-- Modal: Create / Edit Property Record -->
    <div id="propertyFormModal" class="fixed inset-0 z-50 hidden items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="formModalTitle">
      <div onclick="closePropertyFormModal()" class="fixed inset-0 bg-slate-950/60 transition-opacity"></div>
      <div class="relative bg-white rounded-[6px] border border-[#E2E8F0] max-w-2xl w-full overflow-hidden z-10 max-h-[92vh] flex flex-col">
        <!-- Modal Header -->
        <div class="px-6 py-4 border-b border-[#E2E8F0] bg-[#F8F9FA] flex items-center justify-between shrink-0">
          <div>
            <h3 id="formModalTitle" class="font-heading text-base font-bold text-[#0F172A]">Create Property Record</h3>
            <p id="formModalSubtitle" class="text-xs text-[#64748B] mt-0.5">
              Register a new property into the ESTATE LUXE portfolio.
            </p>
          </div>
          <button type="button" onclick="closePropertyFormModal()" class="p-1.5 rounded-[4px] text-slate-400 hover:text-[#0F172A]">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
            </svg>
          </button>
        </div>

        <!-- Form Body -->
        <form id="propertyForm" onsubmit="submitPropertyForm(event)" class="p-6 overflow-y-auto space-y-4 text-xs">
          <input type="hidden" id="editPropertyId" value="" />

          <!-- Policy Notice Banner (Adapts dynamically to Super Admin/Admin vs Agent) -->
          <div id="formPolicyNotice" class="p-3 rounded-[4px] bg-slate-50 border border-[#E2E8F0] text-slate-700 leading-relaxed"></div>

          <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div class="sm:col-span-2">
              <label for="propTitle" class="block font-semibold text-[#0F172A] mb-1">Property Title *</label>
              <input
                id="propTitle"
                type="text"
                required
                placeholder="e.g., The Belvedere Sky Penthouse"
                class="w-full px-3 py-2 border border-[#E2E8F0] rounded-[4px] text-[#0F172A] focus:outline-none focus:border-[#0F172A]"
              />
            </div>

            <div>
              <label for="propCode" class="block font-semibold text-[#0F172A] mb-1">Property Code</label>
              <input
                id="propCode"
                type="text"
                readonly
                class="w-full px-3 py-2 border border-[#E2E8F0] rounded-[4px] bg-[#F8F9FA] font-mono text-slate-600 tabular-nums"
              />
            </div>
          </div>

          <div>
            <label for="propAddress" class="block font-semibold text-[#0F172A] mb-1">Full Property Address *</label>
            <input
              id="propAddress"
              type="text"
              required
              placeholder="e.g., 432 Park Avenue, Penthouse 82B, New York, NY 10022"
              class="w-full px-3 py-2 border border-[#E2E8F0] rounded-[4px] text-[#0F172A] focus:outline-none focus:border-[#0F172A]"
            />
          </div>

          <div class="grid grid-cols-1 gap-4">
            <div>
              <label for="propCategory" class="block font-semibold text-[#0F172A] mb-1">Property Category *</label>
              <select id="propCategory" class="w-full px-3 py-2 border border-[#E2E8F0] rounded-[4px] bg-white text-[#0F172A] focus:outline-none focus:border-[#0F172A]">
                <option value="Penthouse">Penthouse</option>
                <option value="Villa">Villa</option>
                <option value="Townhouse">Townhouse</option>
                <option value="Estate">Estate</option>
                <option value="Commercial">Commercial</option>
              </select>
            </div>
          </div>

          <div class="grid grid-cols-3 gap-4">
            <div>
              <label for="propBeds" class="block font-semibold text-[#0F172A] mb-1">Bedrooms</label>
              <input id="propBeds" type="number" min="0" max="30" value="4" class="w-full px-3 py-2 border border-[#E2E8F0] rounded-[4px] tabular-nums focus:outline-none focus:border-[#0F172A]" />
            </div>
            <div>
              <label for="propBaths" class="block font-semibold text-[#0F172A] mb-1">Bathrooms</label>
              <input id="propBaths" type="number" min="1" max="30" step="0.5" value="4.5" class="w-full px-3 py-2 border border-[#E2E8F0] rounded-[4px] tabular-nums focus:outline-none focus:border-[#0F172A]" />
            </div>
            <div>
              <label for="propSqft" class="block font-semibold text-[#0F172A] mb-1">Area (Sq Ft)</label>
              <input id="propSqft" type="number" min="250" step="10" value="4850" class="w-full px-3 py-2 border border-[#E2E8F0] rounded-[4px] tabular-nums focus:outline-none focus:border-[#0F172A]" />
            </div>
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
              <label for="propOwner" class="block font-semibold text-[#0F172A] mb-1">Property Owner *</label>
              <input
                id="propOwner"
                type="text"
                required
                placeholder="e.g., Kensington Holdings LLC"
                class="w-full px-3 py-2 border border-[#E2E8F0] rounded-[4px] text-[#0F172A] focus:outline-none focus:border-[#0F172A]"
              />
            </div>

            <div>
              <label for="propAgent" class="block font-semibold text-[#0F172A] mb-1">Assigned Agent</label>
              <select id="propAgent" class="w-full px-3 py-2 border border-[#E2E8F0] rounded-[4px] bg-white text-[#0F172A] focus:outline-none focus:border-[#0F172A]">
                <option value="Julian Vance">Julian Vance</option>
                <option value="Camille Laurent">Camille Laurent</option>
                <option value="Sophia Al-Mansoor">Sophia Al-Mansoor</option>
                <option value="Isabella Rossi">Isabella Rossi</option>
                <option value="Sebastian Castellanos">Sebastian Castellanos</option>
                <option value="">Unassigned</option>
              </select>
            </div>

          </div>

          <!-- Footer Actions -->
          <div class="pt-4 border-t border-[#E2E8F0] flex items-center justify-end gap-2.5">
            <button
              type="button"
              onclick="closePropertyFormModal()"
              class="px-4 py-2 rounded-[4px] border border-[#E2E8F0] bg-white font-medium text-slate-700 hover:bg-slate-50 transition-colors"
            >
              Cancel
            </button>
            <button
              type="submit"
              id="formSubmitBtn"
              class="px-4 py-2 rounded-[4px] bg-[#0F172A] hover:bg-[#1E293B] text-white font-semibold transition-colors"
            >
              Save Property
            </button>
          </div>
        </form>
      </div>
    </div>

    <!-- Modal: Create / Edit Property Listing -->
    <div id="listingFormModal" class="fixed inset-0 z-[60] hidden items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="listingFormTitle">
      <div onclick="closeListingFormModal()" class="fixed inset-0 bg-slate-950/60 transition-opacity"></div>
      <div class="relative bg-white rounded-[6px] border border-[#E2E8F0] max-w-lg w-full overflow-hidden z-10">
        <div class="px-6 py-4 border-b border-[#E2E8F0] bg-[#F8F9FA] flex items-center justify-between">
          <div>
            <h3 id="listingFormTitle" class="font-heading text-base font-bold text-[#0F172A]">Add Property Listing</h3>
            <p id="listingFormSubtitle" class="text-xs text-[#64748B] mt-0.5"></p>
          </div>
          <button type="button" onclick="closeListingFormModal()" class="p-1.5 rounded-[4px] text-slate-400 hover:text-[#0F172A]" aria-label="Close listing form">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
            </svg>
          </button>
        </div>

        <form id="listingForm" method="POST" action="" onsubmit="submitListingForm(event)" class="p-6 space-y-4 text-xs">
          @csrf
          <input id="listingMethodField" type="hidden" name="_method" value="PUT" disabled />
          <input type="hidden" name="_listingForm" value="1" />
          <input id="listingPropertyIdField" type="hidden" name="_listingPropertyId" value="" />
          <input id="listingIdField" type="hidden" name="_listingId" value="" />

          <div>
            <label for="listingPurposeField" class="block font-semibold text-[#0F172A] mb-1">Purpose *</label>
            <select id="listingPurposeField" name="purpose" required class="w-full px-3 py-2 border border-[#E2E8F0] rounded-[4px] bg-white text-[#0F172A] focus:outline-none focus:border-[#0F172A]">
              <option value="sale">Sale</option>
              <option value="rent">Rent</option>
            </select>
            <p id="listingPurposeNote" class="mt-1 text-[11px] text-[#64748B]"></p>
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
              <label for="listingPriceField" class="block font-semibold text-[#0F172A] mb-1">Price *</label>
              <input id="listingPriceField" name="price" type="number" min="0.01" max="9999999999999.99" step="0.01" required value="{{ old('price') }}" class="w-full px-3 py-2 border border-[#E2E8F0] rounded-[4px] text-[#0F172A] tabular-nums focus:outline-none focus:border-[#0F172A]" />
            </div>
            <div>
              <label for="listingCurrencyField" class="block font-semibold text-[#0F172A] mb-1">Currency *</label>
              <input id="listingCurrencyField" name="currency" type="text" maxlength="10" required value="{{ old('currency', 'MMK') }}" class="w-full px-3 py-2 border border-[#E2E8F0] rounded-[4px] text-[#0F172A] focus:outline-none focus:border-[#0F172A]" />
            </div>
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
              <label for="listingStatusField" class="block font-semibold text-[#0F172A] mb-1">Listing Status *</label>
              <select id="listingStatusField" name="listing_status" required class="w-full px-3 py-2 border border-[#E2E8F0] rounded-[4px] bg-white text-[#0F172A] focus:outline-none focus:border-[#0F172A]">
                <option value="available">Available</option>
                <option value="reserved">Reserved</option>
                <option value="sold">Sold</option>
                <option value="rented">Rented</option>
              </select>
            </div>
            <div>
              <label for="listingPublishedAtField" class="block font-semibold text-[#0F172A] mb-1">Published At</label>
              <input id="listingPublishedAtField" name="published_at" type="datetime-local" value="{{ old('published_at') }}" class="w-full px-3 py-2 border border-[#E2E8F0] rounded-[4px] text-[#0F172A] focus:outline-none focus:border-[#0F172A]" />
            </div>
          </div>

          <div class="pt-4 border-t border-[#E2E8F0] flex items-center justify-end gap-2.5">
            <button type="button" onclick="closeListingFormModal()" class="px-4 py-2 rounded-[4px] border border-[#E2E8F0] bg-white font-medium text-slate-700 hover:bg-slate-50 transition-colors">
              Cancel
            </button>
            <button id="listingSubmitButton" type="submit" class="px-4 py-2 rounded-[4px] bg-[#0F172A] hover:bg-[#1E293B] text-white font-semibold transition-colors">
              Save Listing
            </button>
          </div>
        </form>
      </div>
    </div>

    <!-- Confirmation Dialog: Approve, Reject, or Delete Property -->
    <div id="confirmDialogModal" class="fixed inset-0 z-50 hidden items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="confirmTitle">
      <div onclick="closeConfirmDialog()" class="fixed inset-0 bg-slate-950/60 transition-opacity"></div>
      <div class="relative bg-white rounded-[6px] border border-[#E2E8F0] max-w-md w-full overflow-hidden z-10 p-6">
        <h3 id="confirmTitle" class="font-heading text-base font-bold text-[#0F172A]">Confirm Action</h3>
        <p id="confirmDescription" class="text-xs text-[#64748B] mt-1.5 leading-relaxed"></p>

        <div id="confirmReasonWrap" class="mt-4">
          <label for="confirmReasonInput" class="block text-xs font-semibold text-[#0F172A] mb-1">
            Audit / Review Note
          </label>
          <input
            id="confirmReasonInput"
            type="text"
            placeholder="Record reason for audit trail..."
            class="w-full px-3 py-2 text-xs border border-[#E2E8F0] rounded-[4px] focus:outline-none focus:border-[#0F172A]"
          />
        </div>

        <div class="mt-5 pt-4 border-t border-[#E2E8F0] flex items-center justify-end gap-2.5">
          <button
            type="button"
            onclick="closeConfirmDialog()"
            class="px-3.5 py-2 rounded-[4px] border border-[#E2E8F0] bg-white text-xs font-medium text-slate-700 hover:bg-slate-50"
          >
            Cancel
          </button>
          <button
            id="confirmProceedBtn"
            type="button"
            onclick="executeConfirmedAction()"
            class="px-4 py-2 rounded-[4px] text-xs font-semibold text-white transition-colors"
          >
            Confirm
          </button>
        </div>
      </div>
    </div>

    <!-- Non-Intrusive Toast Container -->
    <div id="toastContainer" class="fixed bottom-5 right-5 z-50 flex flex-col gap-2 pointer-events-none"></div>

    <script>
      /**
       * ESTATE LUXE — Property Management Module
       * Authorization Architecture:
       * - Super Admin: Exactly ONE account in system. Full view, create, edit, approve, assign, delete authority.
       * - Admin: Daily operations. View, create, edit, approve, assign, delete properties. Cannot alter Super Admin privileges.
       * - Agent: Can create properties (enters 'Pending Approval'). Can edit only properties assigned to them (subject to business rules).
       *          Cannot approve or delete properties.
       */
      const AUTH_PROFILES = {
        "Super Admin": {
          name: "Victoria Sterling",
          email: "v.sterling@estateluxe.com",
          initials: "VS",
          role: "Super Admin",
          badgeText: "Super Admin · Single Authority",
          policyCaption: "Role: Super Admin (1/1)",
        },
        Admin: {
          name: "Alexander Beaumont",
          email: "a.beaumont@estateluxe.com",
          initials: "AB",
          role: "Admin",
          badgeText: "Admin · Operations",
          policyCaption: "Role: Admin (Operations)",
        },
        Agent: {
          name: "Julian Vance",
          email: "j.vance@estateluxe.com",
          initials: "JV",
          role: "Agent",
          badgeText: "Agent · Advisory",
          policyCaption: "Role: Agent (Julian Vance)",
        },
      };

      // 16 Required Sidebar Navigation Modules
      const SIDEBAR_MODULES = [
        { section: "Core" },
        { id: "overview", label: "Overview", icon: "grid" },
        { id: "users", label: "User Management", icon: "users" },
        { id: "properties", label: "Property Management", icon: "building", active: true },
        { id: "categories", label: "Property Categories", icon: "tag" },
        { id: "owners", label: "Property Owners", icon: "briefcase" },
        { section: "Client Pipeline" },
        { id: "inquiries", label: "Inquiries", icon: "message" },
        { id: "appointments", label: "Appointments", icon: "calendar" },
        { id: "deals", label: "Deals", icon: "handshake" },
        { id: "contracts", label: "Contracts", icon: "file" },
        { section: "Governance" },
        { id: "notifications", label: "Notifications", icon: "bell" },
        { id: "reports", label: "Reports", icon: "chart" },
        { id: "settings", label: "Settings", icon: "sliders" },
        { id: "audit-logs", label: "Audit Logs", icon: "shield" },
      ];

      // Property records are server-provided; listing writes use the backend routes.
      let propertiesData = @json($propertyRecords);
      const propertyStatistics = @json($statistics);
      const listingStoreUrlTemplate = @json(route('properties.listings.store', ['propertyId' => '__PROPERTY_ID__']));
      const listingUpdateUrlTemplate = @json($listingUpdateUrlTemplate);
      const listingFormOldInput = @json($listingFormOldInput);

      // Application State
      const state = {
        currentRole: "Super Admin", // 'Super Admin' | 'Admin' | 'Agent'
        search: "",
        approvalStatus: "ALL",
        listingStatus: "ALL",
        category: "ALL",
        purpose: "ALL",
        agent: "ALL",
        currentPage: 1,
        pageSize: 8,
        isLoading: false,
        activeDrawerPropertyId: null,
        pendingConfirm: null, // { type: 'approve' | 'reject' | 'delete', propertyId }
      };

      // Policy Authorization Helpers (Mirrors Backend Laravel PropertyPolicy)
      const Policy = {
        canApproveOrReject(role) {
          return role === "Super Admin" || role === "Admin";
        },
        canDelete(role) {
          return role === "Super Admin" || role === "Admin";
        },
        canAssignAgent(role) {
          return role === "Super Admin" || role === "Admin";
        },
        canEdit(role, property) {
          if (role === "Super Admin" || role === "Admin") return true;
          // Agent can edit properties assigned to them, provided listing is not closed (Sold/Rented)
          const authUser = AUTH_PROFILES[role];
          return (
            role === "Agent" &&
            property.assigned_agent === authUser.name &&
            property.listing_status !== "Sold" &&
            property.listing_status !== "Rented"
          );
        },
      };

      // Render Minimal Line Icons for Sidebar
      function getSidebarIcon(name) {
        const icons = {
          grid: '<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/>',
          users: '<path stroke-linecap="round" stroke-linejoin="round" d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path stroke-linecap="round" stroke-linejoin="round" d="M23 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/>',
          building: '<path stroke-linecap="round" stroke-linejoin="round" d="M3 21h18M5 21V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2v16M9 7h1m4 0h1M9 11h1m4 0h1M9 15h1m4 0h1"/>',
          tag: '<path stroke-linecap="round" stroke-linejoin="round" d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"/><line x1="7" y1="7" x2="7.01" y2="7" stroke-linecap="round"/>',
          briefcase: '<rect x="2" y="7" width="20" height="14" rx="2"/><path stroke-linecap="round" stroke-linejoin="round" d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"/>',
          message: '<path stroke-linecap="round" stroke-linejoin="round" d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>',
          calendar: '<rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/>',
          handshake: '<path stroke-linecap="round" stroke-linejoin="round" d="M16 11l2 2 4-4M2 12l5-5 4 4 5-5"/>',
          file: '<path stroke-linecap="round" stroke-linejoin="round" d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/>',
          receipt: '<path stroke-linecap="round" stroke-linejoin="round" d="M4 2v20l2-1 2 1 2-1 2 1 2-1 2 1 2-1 2 1V2l-2 1-2-1-2 1-2-1-2 1-2-1-2 1-2-1z"/><line x1="8" y1="8" x2="16" y2="8"/><line x1="8" y1="12" x2="16" y2="12"/>',
          credit: '<rect x="1" y="4" width="22" height="16" rx="2"/><line x1="1" y1="10" x2="23" y2="10"/>',
          percent: '<line x1="19" y1="5" x2="5" y2="19" stroke-linecap="round"/><circle cx="6.5" cy="6.5" r="2.5"/><circle cx="17.5" cy="17.5" r="2.5"/>',
          bell: '<path stroke-linecap="round" stroke-linejoin="round" d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path stroke-linecap="round" stroke-linejoin="round" d="M13.73 21a2 2 0 0 1-3.46 0"/>',
          chart: '<line x1="18" y1="20" x2="18" y2="10" stroke-linecap="round"/><line x1="12" y1="20" x2="12" y2="4" stroke-linecap="round"/><line x1="6" y1="20" x2="6" y2="14" stroke-linecap="round"/>',
          sliders: '<circle cx="12" cy="12" r="3"/><path stroke-linecap="round" stroke-linejoin="round" d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/>',
          shield: '<path stroke-linecap="round" stroke-linejoin="round" d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>',
        };
        return `<svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">${icons[name] || icons.grid}</svg>`;
      }

      // Build 16-Item Sidebar Navigation
      function renderSidebar() {
        const nav = document.getElementById("sidebarNav");
        nav.innerHTML = SIDEBAR_MODULES.map((item) => {
          if (item.section) {
            return `<div class="sidebar-section-title px-2.5 pt-3 pb-1 text-[10px] font-semibold uppercase tracking-[0.12em] text-slate-500">${item.section}</div>`;
          }
          if (item.active) {
            return `
              <a
                href="#${item.id}"
                aria-current="page"
                title="${item.label}"
                class="sidebar-nav-item relative flex items-center gap-2.5 px-2.5 py-2 rounded-[4px] text-xs font-semibold text-white bg-[#1E293B] border border-slate-700/80"
              >
                <span class="absolute left-0 top-1.5 bottom-1.5 w-[2.5px] rounded-r bg-[#B49155]"></span>
                <span class="text-[#B49155]">${getSidebarIcon(item.icon)}</span>
                <span class="sidebar-label truncate">${item.label}</span>
              </a>
            `;
          }
          return `
            <a
              href="#${item.id}"
              onclick="handleNavToast(event, '${item.label}')"
              title="${item.label}"
              class="sidebar-nav-item flex items-center gap-2.5 px-2.5 py-2 rounded-[4px] text-xs font-medium text-slate-400 hover:text-white hover:bg-[#1E293B]/60 transition-colors"
            >
              ${getSidebarIcon(item.icon)}
              <span class="sidebar-label truncate">${item.label}</span>
            </a>
          `;
        }).join("");
      }

      // Format Currency
      function formatCurrency(amount, currency, purpose) {
        if (amount === null || amount === undefined) {
          return "No listing";
        }

        const number = Number(amount);
        if (!Number.isFinite(number)) {
          return `${currency || "Unknown currency"} amount unavailable`;
        }

        const code = typeof currency === "string" ? currency.trim().toUpperCase() : "";
        let formatted;

        if (!code) {
          return new Intl.NumberFormat(undefined, {
            maximumFractionDigits: 2,
          }).format(number);
        }

        try {
          formatted = new Intl.NumberFormat(undefined, {
            style: "currency",
            currency: code,
            maximumFractionDigits: 2,
          }).format(number);
        } catch (error) {
          formatted = `${code || "Unknown currency"} ${new Intl.NumberFormat(undefined, {
            maximumFractionDigits: 2,
          }).format(number)}`;
        }

        return purpose && purpose.toLowerCase().includes("rent")
          ? `${formatted} / mo`
          : formatted;
      }

      function formatListingPurpose(purpose) {
        if (!purpose) return "";
        return purpose
          .replace(/_/g, " ")
          .replace(/\b\w/g, (letter) => letter.toUpperCase());
      }

      function formatListingStatus(status) {
        if (!status) return "";
        return status
          .replace(/_/g, " ")
          .replace(/\b\w/g, (letter) => letter.toUpperCase());
      }

      function getPropertyListings(property) {
        return Array.isArray(property.listings) ? property.listings : [];
      }

      // Status Badges (Exact Color Specification: Approved=Green, Pending=Amber, Rejected=Red, Available=Blue, Reserved=Purple, Sold/Rented=Neutral Dark)
      function renderApprovalBadge(status) {
        if (status === "Approved") {
          return `<span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-[4px] text-[11px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
            <span class="w-1.5 h-1.5 rounded-full bg-emerald-600"></span>Approved
          </span>`;
        }
        if (status === "Pending Approval") {
          return `<span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-[4px] text-[11px] font-semibold bg-amber-50 text-amber-700 border border-amber-200">
            <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>Pending Approval
          </span>`;
        }
        return `<span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-[4px] text-[11px] font-semibold bg-red-50 text-red-700 border border-red-200">
          <span class="w-1.5 h-1.5 rounded-full bg-red-600"></span>Rejected
        </span>`;
      }

      function renderListingStatusBadge(status) {
        if (!status) {
          return `<span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-[4px] text-[11px] font-semibold bg-slate-100 text-slate-600 border border-slate-200">
          <span class="w-1.5 h-1.5 rounded-full bg-slate-400"></span>No listing
        </span>`;
        }
        const normalizedStatus = formatListingStatus(status);
        if (normalizedStatus === "Available") {
          return `<span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-[4px] text-[11px] font-semibold bg-blue-50 text-blue-700 border border-blue-200">
            <span class="w-1.5 h-1.5 rounded-full bg-blue-600"></span>Available
          </span>`;
        }
        if (normalizedStatus === "Reserved") {
          return `<span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-[4px] text-[11px] font-semibold bg-purple-50 text-purple-700 border border-purple-200">
            <span class="w-1.5 h-1.5 rounded-full bg-purple-600"></span>Reserved
          </span>`;
        }
        return `<span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-[4px] text-[11px] font-semibold bg-slate-800 text-slate-100 border border-slate-700">
          <span class="w-1.5 h-1.5 rounded-full bg-slate-300"></span>${normalizedStatus}
        </span>`;
      }

      function updateMetrics() {
        document.getElementById("metricTotal").textContent = propertyStatistics.total_properties;
        document.getElementById("metricPortfolioValue").textContent =
          `${propertyStatistics.sale_listings} sale listing${propertyStatistics.sale_listings === 1 ? "" : "s"}`;
        document.getElementById("metricPending").textContent = propertyStatistics.pending_properties;
        document.getElementById("metricApproved").textContent = propertyStatistics.approved_properties;
        document.getElementById("metricAvailable").textContent = propertyStatistics.available_listings;
        document.getElementById("metricClosed").textContent = propertyStatistics.closed_listings;
      }

      // Filter Properties
      function getFilteredProperties() {
        return propertiesData;
      }

      // Render Property Table
      function renderTable() {
        const tbody = document.getElementById("propertyTableBody");
        const emptyState = document.getElementById("emptyState");
        const paginationBar = document.getElementById("paginationBar");

        if (state.isLoading) {
          emptyState.classList.add("hidden");
          paginationBar.classList.remove("hidden");
          tbody.innerHTML = Array.from({ length: 6 })
            .map(
              () => `
            <tr class="skeleton-pulse">
              <td class="py-3.5 pl-4 pr-3"><div class="flex items-center gap-3"><div class="w-12 h-9 rounded-[4px] bg-slate-200"></div><div class="space-y-1.5 flex-1"><div class="h-3.5 bg-slate-200 rounded w-44"></div><div class="h-3 bg-slate-100 rounded w-56"></div></div></div></td>
              <td class="py-3.5 px-3"><div class="h-3.5 bg-slate-200 rounded w-24"></div></td>
              <td class="py-3.5 px-3"><div class="h-3.5 bg-slate-200 rounded w-24"></div></td>
              <td class="py-3.5 px-3"><div class="h-5 bg-slate-200 rounded w-24"></div></td>
              <td class="py-3.5 px-3"><div class="h-5 bg-slate-200 rounded w-20"></div></td>
              <td class="py-3.5 px-3"><div class="h-3.5 bg-slate-200 rounded w-28"></div></td>
              <td class="py-3.5 pl-3 pr-4 text-right"><div class="h-7 bg-slate-200 rounded w-24 ml-auto"></div></td>
            </tr>`
            )
            .join("");
          return;
        }

        const rows = getFilteredProperties();
        const total = rows.length;

        if (total === 0) {
          tbody.innerHTML = "";
          emptyState.classList.remove("hidden");
          paginationBar.classList.add("hidden");
          return;
        }

        emptyState.classList.add("hidden");
        paginationBar.classList.remove("hidden");

        tbody.innerHTML = rows
          .map((p) => {
            const canApprove = Policy.canApproveOrReject(state.currentRole) && p.approval_status === "Pending Approval";
            const canEdit = Policy.canEdit(state.currentRole, p);
            const listings = getPropertyListings(p);
            const purposes = listings.map((listing) => formatListingPurpose(listing.purpose)).filter(Boolean);

            return `
            <tr class="hover:bg-[#F8F9FA] transition-colors group">
              <!-- Property & Code -->
              <td class="py-3 pl-4 pr-3 max-w-[330px]">
                <div class="flex items-center gap-3 min-w-0">
                  <div class="w-12 h-9 rounded-[4px] bg-slate-100 border border-[#E2E8F0] overflow-hidden shrink-0">
                    <img
                      src="${p.thumbnail || 'https://placehold.co/96x72/0F172A/B49155?text=EL'}"
                      alt="${p.title}"
                      onerror="this.src='https://placehold.co/96x72/0F172A/B49155?text=EL'"
                      class="w-full h-full object-cover"
                    />
                  </div>
                  <div class="min-w-0 flex-1">
                    <div class="flex items-center gap-1.5">
                      <span class="font-mono text-[11px] font-semibold text-[#64748B] tabular-nums">${p.code}</span>
                      <span class="text-slate-300">·</span>
                      <button
                        type="button"
                        onclick="openPropertyDrawer(${p.id})"
                        class="font-semibold text-[#0F172A] hover:text-[#9A7A42] truncate text-left transition-colors"
                        title="${p.title}"
                      >
                        ${p.title}
                      </button>
                    </div>
                    <p class="text-[11px] text-[#64748B] truncate mt-0.5" title="${p.address}">${p.address}</p>
                  </div>
                </div>
              </td>

              <!-- Category / Purpose -->
              <td class="py-3 px-3 whitespace-nowrap">
                <div class="font-medium text-[#0F172A]">${p.category}</div>
                <div class="text-[11px] text-[#64748B] mt-0.5">
                  ${purposes.length ? `For ${purposes.join(" / ")}` : "No listing"} · <span class="tabular-nums">${p.sqft === null ? "Area unavailable" : `${p.sqft.toLocaleString()} ${p.area_unit || "sq ft"}`}</span>
                </div>
              </td>

              <!-- Valuation / Rate -->
              <td class="py-3 px-3 whitespace-nowrap tabular-nums">
                ${listings.length
                  ? listings.map((listing) =>
                      `<div class="mb-1">
                        <div class="text-[11px] text-[#64748B]">${formatListingPurpose(listing.purpose)}</div>
                        <div class="font-semibold text-[#0F172A]">${formatCurrency(listing.price, listing.currency, listing.purpose)}</div>
                      </div>`
                    ).join("")
                  : `<div class="font-semibold text-[#0F172A]">No listing</div>`}
                <div class="text-[11px] text-[#64748B] mt-0.5">${p.beds} bd · ${p.baths} ba</div>
              </td>

              <!-- Approval Status -->
              <td class="py-3 px-3 whitespace-nowrap">
                ${renderApprovalBadge(p.approval_status)}
              </td>

              <!-- Listing Status -->
              <td class="py-3 px-3 whitespace-nowrap">
                ${listings.length
                  ? listings.map((listing) =>
                      `<div class="mb-1">${renderListingStatusBadge(listing.listing_status)}</div>`
                    ).join("")
                  : renderListingStatusBadge(null)}
              </td>

              <!-- Assigned Agent -->
              <td class="py-3 px-3 whitespace-nowrap">
                ${
                  p.assigned_agent
                    ? `<div class="font-medium text-[#0F172A]">${p.assigned_agent}</div>
                       <div class="text-[11px] text-[#64748B] mt-0.5 truncate max-w-[140px]">${p.owner}</div>`
                    : `<span class="italic text-[#64748B]">Unassigned</span>`
                }
              </td>

              <!-- Policy-Enforced Row Actions -->
              <td class="py-3 pl-3 pr-4 whitespace-nowrap text-right">
                <div class="inline-flex items-center justify-end gap-1.5">
                  ${
                    canApprove
                      ? `<button
                          type="button"
                          onclick="openConfirmDialog('approve', ${p.id})"
                          class="px-2 py-1 rounded-[4px] text-[11px] font-semibold bg-emerald-50 text-emerald-700 hover:bg-emerald-100 border border-emerald-200 transition-colors"
                          title="Approve pending property"
                        >
                          Approve
                        </button>`
                      : ""
                  }
                  ${
                    canEdit
                      ? `<button
                          type="button"
                          onclick="openEditPropertyModal(${p.id})"
                          class="px-2 py-1 rounded-[4px] text-[11px] font-medium bg-white text-slate-700 hover:bg-slate-100 border border-[#E2E8F0] transition-colors"
                        >
                          Edit
                        </button>`
                      : ""
                  }
                  ${
                    canEdit
                      ? `<button
                          type="button"
                          onclick="openCreateListingModal(${p.id})"
                          class="px-2 py-1 rounded-[4px] text-[11px] font-medium bg-white text-[#0F172A] hover:bg-slate-100 border border-[#E2E8F0] transition-colors"
                        >
                          Add Listing
                        </button>`
                      : ""
                  }
                  <button
                    type="button"
                    onclick="openPropertyDrawer(${p.id})"
                    class="px-2.5 py-1 rounded-[4px] text-[11px] font-medium bg-white text-[#0F172A] hover:bg-slate-100 border border-[#E2E8F0] transition-colors"
                  >
                    Inspect
                  </button>
                </div>
              </td>
            </tr>
          `;
          })
          .join("");
      }

      // Filter Handlers
      function applyFilters() {
        document.getElementById("propertyFiltersForm").submit();
      }

      function quickFilterMetric(approval, listing) {
        document.getElementById("approvalFilter").value = approval;
        document.getElementById("listingStatusFilter").value = listing;
        applyFilters();
      }

      function resetFilters() {
        window.location.href = "{{ route('role.property-management') }}";
      }

      function simulateSync() {
        if (state.isLoading) return;
        state.isLoading = true;
        document.getElementById("syncIcon").classList.add("animate-spin");
        renderTable();
        setTimeout(() => {
          state.isLoading = false;
          document.getElementById("syncIcon").classList.remove("animate-spin");
          renderTable();
          showToast("Property records synchronized with Laravel API.", "neutral");
        }, 420);
      }

      // Slide-Over Property Detail & Policy Governance Drawer
      function openPropertyDrawer(id) {
        const p = propertiesData.find((item) => item.id === id);
        if (!p) return;
        state.activeDrawerPropertyId = id;

        document.getElementById("drawerPropertyCode").textContent = p.code;
        document.getElementById("drawerHeading").textContent = p.title;

        const canAssign = Policy.canAssignAgent(state.currentRole);
        const canApprove = Policy.canApproveOrReject(state.currentRole);
        const canDelete = Policy.canDelete(state.currentRole);
        const canEdit = Policy.canEdit(state.currentRole, p);
        const listings = getPropertyListings(p);
        const purposes = listings.map((listing) => formatListingPurpose(listing.purpose)).filter(Boolean);

        const body = document.getElementById("propertyDrawerBody");
        body.innerHTML = `
          <!-- Top Visual + Badges -->
          <div class="rounded-[6px] border border-[#E2E8F0] overflow-hidden bg-[#F8F9FA]">
            <div class="h-44 w-full bg-slate-900 relative">
              <img
                src="${p.thumbnail || 'https://placehold.co/800x360/0F172A/B49155?text=ESTATE+LUXE'}"
                alt="${p.title}"
                onerror="this.src='https://placehold.co/800x360/0F172A/B49155?text=ESTATE+LUXE'"
                class="w-full h-full object-cover"
              />
              <div class="absolute top-3 left-3 flex items-center gap-2">
                ${renderApprovalBadge(p.approval_status)}
                ${listings.length
                  ? listings.map((listing) =>
                      renderListingStatusBadge(listing.listing_status)
                    ).join("")
                  : renderListingStatusBadge(null)}
              </div>
            </div>
            <div class="p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 bg-white border-t border-[#E2E8F0]">
              <div>
                <h3 class="font-heading text-base font-bold text-[#0F172A]">${p.title}</h3>
                <p class="text-xs text-[#64748B] mt-0.5">${p.address}</p>
              </div>
              <div class="sm:text-right shrink-0">
                ${listings.length
                  ? listings.map((listing) =>
                      `<div class="font-heading text-lg font-bold text-[#0F172A] tabular-nums">${formatCurrency(listing.price, listing.currency, listing.purpose)}</div>`
                    ).join("")
                  : `<div class="font-heading text-lg font-bold text-[#0F172A] tabular-nums">No listing</div>`}
                <div class="text-[11px] text-[#64748B]">${p.category}${purposes.length ? ` · For ${purposes.join(" / ")}` : ""}</div>
              </div>
            </div>
          </div>

          <!-- Property Listings -->
          <section class="rounded-[6px] border border-[#E2E8F0] bg-white p-4">
            <div class="flex items-center justify-between gap-3">
              <h3 class="text-xs font-semibold text-[#0F172A]">Property Listings</h3>
              ${canEdit
                ? `<button
                    type="button"
                    onclick="openCreateListingModal(${p.id})"
                    class="px-2.5 py-1.5 rounded-[4px] border border-[#E2E8F0] text-[11px] font-semibold text-[#0F172A] hover:bg-slate-50"
                  >Add Listing</button>`
                : ""}
            </div>
            <div class="mt-3 space-y-2">
              ${listings.length
                ? listings.map((listing) => `
                    <div class="flex flex-wrap items-center justify-between gap-3 rounded-[4px] border border-[#E2E8F0] bg-[#F8F9FA] px-3 py-2.5">
                      <div>
                        <div class="flex flex-wrap items-center gap-2">
                          <span class="text-xs font-semibold text-[#0F172A]">${formatListingPurpose(listing.purpose)}</span>
                          ${renderListingStatusBadge(listing.listing_status)}
                        </div>
                        <div class="mt-1 text-xs font-medium text-[#0F172A] tabular-nums">${formatCurrency(listing.price, listing.currency, listing.purpose)}</div>
                      </div>
                      ${canEdit
                        ? `<button
                            type="button"
                            onclick="openEditListingModal(${p.id}, ${listing.id})"
                            class="px-2.5 py-1.5 rounded-[4px] border border-[#E2E8F0] bg-white text-[11px] font-medium text-slate-700 hover:bg-slate-50"
                          >Edit Listing</button>`
                        : ""}
                    </div>
                  `).join("")
                : `<p class="text-xs text-[#64748B]">No listings have been added to this property.</p>`}
            </div>
          </section>

          <!-- Key Specifications -->
          <dl class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-xs">
            <div class="p-3 rounded-[4px] border border-[#E2E8F0] bg-white">
              <dt class="text-[#64748B]">Bedrooms</dt>
              <dd class="mt-1 font-semibold text-[#0F172A] tabular-nums">${p.beds}</dd>
            </div>
            <div class="p-3 rounded-[4px] border border-[#E2E8F0] bg-white">
              <dt class="text-[#64748B]">Bathrooms</dt>
              <dd class="mt-1 font-semibold text-[#0F172A] tabular-nums">${p.baths}</dd>
            </div>
            <div class="p-3 rounded-[4px] border border-[#E2E8F0] bg-white">
              <dt class="text-[#64748B]">Interior Area</dt>
              <dd class="mt-1 font-semibold text-[#0F172A] tabular-nums">${p.sqft === null ? "Unavailable" : `${p.sqft.toLocaleString()} ${p.area_unit || "sq ft"}`}</dd>
            </div>
            <div class="p-3 rounded-[4px] border border-[#E2E8F0] bg-white">
              <dt class="text-[#64748B]">Owner Entity</dt>
              <dd class="mt-1 font-semibold text-[#0F172A] truncate" title="${p.owner}">${p.owner}</dd>
            </div>
          </dl>

          <!-- Agent Assignment & Policy Governance Box -->
          <div class="p-4 rounded-[6px] border border-[#E2E8F0] bg-[#F8F9FA] space-y-3">
            <div class="flex items-center justify-between">
              <span class="text-xs font-semibold text-[#0F172A]">Agent Assignment &amp; Policy Authorization</span>
              <span class="text-[11px] font-medium text-[#64748B]">Session: ${state.currentRole}</span>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
              <div>
                <label for="drawerAgentSelect" class="block text-[11px] font-medium text-[#64748B] mb-1">Assigned Advisory Agent</label>
                <select
                  id="drawerAgentSelect"
                  onchange="reassignAgent(${p.id}, this.value)"
                  ${canAssign ? "" : "disabled"}
                  class="w-full px-2.5 py-2 rounded-[4px] border border-[#E2E8F0] bg-white text-[#0F172A] font-medium disabled:bg-slate-100 disabled:text-slate-500"
                >
                  ${["Julian Vance", "Camille Laurent", "Sophia Al-Mansoor", "Isabella Rossi", "Sebastian Castellanos", ""]
                    .map(
                      (ag) =>
                        `<option value="${ag}" ${p.assigned_agent === ag ? "selected" : ""}>${ag || "Unassigned"}</option>`
                    )
                    .join("")}
                </select>
              </div>

              <div>
                <label class="block text-[11px] font-medium text-[#64748B] mb-1">Submission &amp; Sign-Off</label>
                <div class="px-2.5 py-2 rounded-[4px] border border-[#E2E8F0] bg-white text-[#0F172A] truncate">
                  ${p.approved_by ? `Approved by ${p.approved_by}` : `Submitted by ${p.submitted_by}`}
                </div>
              </div>
            </div>

            ${
              !canApprove
                ? `<p class="text-[11px] text-[#64748B] border-t border-[#E2E8F0] pt-2.5">
                    <strong>Policy Notice:</strong> Agents cannot approve, reject, or delete properties. Submissions require Super Admin or Admin review.
                  </p>`
                : ""
            }
          </div>

          <!-- Immutable Audit Trail -->
          <div>
            <h4 class="text-[11px] font-semibold uppercase tracking-wider text-[#64748B] mb-2.5">Governance &amp; Audit History</h4>
            <div class="p-4 rounded-[6px] border border-[#E2E8F0] bg-white space-y-3">
              ${p.audit_trail
                .map(
                  (entry) => `
                <div class="border-l-2 border-slate-300 pl-3 py-0.5">
                  <div class="flex items-center justify-between text-xs">
                    <span class="font-semibold text-[#0F172A]">${entry.event}</span>
                    <span class="text-[11px] text-[#64748B] tabular-nums">${entry.time}</span>
                  </div>
                  <p class="text-xs text-[#64748B] mt-0.5">${entry.note}</p>
                  <p class="text-[11px] text-slate-400 mt-0.5">Actor: ${entry.actor}</p>
                </div>
              `
                )
                .join("")}
            </div>
          </div>
        `;

        // Drawer Footer Buttons (Enforced by Role Policy)
        const footer = document.getElementById("propertyDrawerFooter");
        let leftBtns = "";
        if (canDelete) {
          leftBtns += `
            <button
              type="button"
              onclick="openConfirmDialog('delete', ${p.id})"
              class="px-3 py-2 rounded-[4px] border border-red-200 bg-red-50 hover:bg-red-100 text-red-700 text-xs font-semibold transition-colors"
            >
              Delete Property
            </button>
          `;
        } else {
          leftBtns += `<span class="text-[11px] text-[#64748B]">Read-only governance permissions</span>`;
        }

        let rightBtns = `
          <button
            type="button"
            onclick="closePropertyDrawer()"
            class="px-3.5 py-2 rounded-[4px] border border-[#E2E8F0] bg-white text-xs font-medium text-slate-700 hover:bg-slate-50"
          >
            Close
          </button>
        `;

        if (canEdit) {
          rightBtns += `
            <button
              type="button"
              onclick="closePropertyDrawer(); openEditPropertyModal(${p.id});"
              class="px-3.5 py-2 rounded-[4px] border border-[#E2E8F0] bg-white text-xs font-semibold text-[#0F172A] hover:bg-slate-50"
            >
              Edit Record
            </button>
          `;
        }

        if (canApprove && p.approval_status === "Pending Approval") {
          rightBtns += `
            <button
              type="button"
              onclick="openConfirmDialog('reject', ${p.id})"
              class="px-3.5 py-2 rounded-[4px] bg-red-700 hover:bg-red-800 text-white text-xs font-semibold transition-colors"
            >
              Reject
            </button>
            <button
              type="button"
              onclick="openConfirmDialog('approve', ${p.id})"
              class="px-3.5 py-2 rounded-[4px] bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-semibold transition-colors"
            >
              Approve Property
            </button>
          `;
        }

        footer.innerHTML = `<div class="flex items-center gap-2">${leftBtns}</div><div class="flex items-center gap-2">${rightBtns}</div>`;
        document.getElementById("propertyDrawerOverlay").classList.remove("hidden");
      }

      function closePropertyDrawer() {
        state.activeDrawerPropertyId = null;
        document.getElementById("propertyDrawerOverlay").classList.add("hidden");
      }

      function reassignAgent(propertyId, newAgent) {
        if (!Policy.canAssignAgent(state.currentRole)) return;
        const p = propertiesData.find((item) => item.id === propertyId);
        if (!p) return;
        const actor = `${AUTH_PROFILES[state.currentRole].name} (${state.currentRole})`;
        p.assigned_agent = newAgent;
        p.audit_trail.unshift({
          event: "Agent Assignment Updated",
          actor,
          time: "Just now",
          note: newAgent ? `Assigned to ${newAgent}.` : "Unassigned from advisory agent.",
        });
        renderTable();
        openPropertyDrawer(propertyId);
        showToast(`Assigned agent updated for ${p.code}.`, "neutral");
      }

      // Create & Edit Property Modal
      function openCreatePropertyModal() {
        document.getElementById("editPropertyId").value = "";
        document.getElementById("formModalTitle").textContent = "Add Property";
        document.getElementById("formModalSubtitle").textContent =
          "Create a new luxury property record in ESTATE LUXE.";

        const nextNum = String(propertiesData.length + 1).padStart(3, "0");
        document.getElementById("propCode").value = `EL-2026-${nextNum}`;
        document.getElementById("propTitle").value = "";
        document.getElementById("propAddress").value = "";
        document.getElementById("propCategory").value = "Penthouse";
        document.getElementById("propBeds").value = "4";
        document.getElementById("propBaths").value = "4.5";
        document.getElementById("propSqft").value = "4500";
        document.getElementById("propOwner").value = "";

        const agentSelect = document.getElementById("propAgent");
        const notice = document.getElementById("formPolicyNotice");

        if (state.currentRole === "Agent") {
          agentSelect.value = AUTH_PROFILES.Agent.name;
          agentSelect.disabled = true;
          notice.innerHTML = `<strong>Agent Submission Policy:</strong> Properties created by an Agent are automatically assigned to you and enter <strong>Pending Approval</strong> status until reviewed by a Super Admin or Admin.`;
        } else {
          agentSelect.value = "Julian Vance";
          agentSelect.disabled = false;
          notice.innerHTML = `<strong>Executive Authorization (${state.currentRole}):</strong> Properties created by ${state.currentRole} are automatically <strong>Approved</strong> upon creation.`;
        }

        const modal = document.getElementById("propertyFormModal");
        modal.classList.remove("hidden");
        modal.classList.add("flex");
      }

      function openEditPropertyModal(id) {
        const p = propertiesData.find((item) => item.id === id);
        if (!p || !Policy.canEdit(state.currentRole, p)) {
          showToast("Policy denied: You do not have permission to edit this property.", "warning");
          return;
        }

        document.getElementById("editPropertyId").value = p.id;
        document.getElementById("formModalTitle").textContent = `Edit ${p.code}`;
        document.getElementById("formModalSubtitle").textContent = "Update property specifications.";
        document.getElementById("propCode").value = p.code;
        document.getElementById("propTitle").value = p.title;
        document.getElementById("propAddress").value = p.address;
        document.getElementById("propCategory").value = p.category;
        document.getElementById("propBeds").value = p.beds;
        document.getElementById("propBaths").value = p.baths;
        document.getElementById("propSqft").value = p.sqft;
        document.getElementById("propOwner").value = p.owner;
        document.getElementById("propAgent").value = p.assigned_agent;

        const agentSelect = document.getElementById("propAgent");
        const notice = document.getElementById("formPolicyNotice");
        if (state.currentRole === "Agent") {
          agentSelect.disabled = true;
          notice.innerHTML = `<strong>Agent Edit Rule:</strong> You may update specifications for your assigned listing. Reassignment and approval remain restricted to Admin / Super Admin.`;
        } else {
          agentSelect.disabled = false;
          notice.innerHTML = `<strong>${state.currentRole} Edit Authority:</strong> Changes are logged immediately to the property's audit trail.`;
        }

        const modal = document.getElementById("propertyFormModal");
        modal.classList.remove("hidden");
        modal.classList.add("flex");
      }

      function closePropertyFormModal() {
        const modal = document.getElementById("propertyFormModal");
        modal.classList.add("hidden");
        modal.classList.remove("flex");
      }

      function setListingPurposeOptions(property, currentPurpose) {
        const purposeSelect = document.getElementById("listingPurposeField");
        const existingPurposes = getPropertyListings(property)
          .filter((listing) => String(listing.purpose).toLowerCase() !== currentPurpose)
          .map((listing) => String(listing.purpose).toLowerCase());

        Array.from(purposeSelect.options).forEach((option) => {
          option.disabled = existingPurposes.includes(option.value);
        });
      }

      function openCreateListingModal(propertyId) {
        const property = propertiesData.find((item) => Number(item.id) === Number(propertyId));
        if (!property || !Policy.canEdit(state.currentRole, property)) {
          showToast("Policy denied: You do not have permission to manage listings for this property.", "warning");
          return;
        }

        const form = document.getElementById("listingForm");
        const methodField = document.getElementById("listingMethodField");
        const purposeSelect = document.getElementById("listingPurposeField");
        const submitButton = document.getElementById("listingSubmitButton");
        const purposeNote = document.getElementById("listingPurposeNote");
        const existingPurposes = getPropertyListings(property).map((listing) => String(listing.purpose).toLowerCase());

        form.reset();
        form.dataset.submitting = "false";
        form.action = listingStoreUrlTemplate.replace("__PROPERTY_ID__", encodeURIComponent(String(property.id)));
        methodField.disabled = true;
        methodField.value = "PUT";
        document.getElementById("listingPropertyIdField").value = property.id;
        document.getElementById("listingIdField").value = "";
        document.getElementById("listingFormTitle").textContent = "Add Property Listing";
        document.getElementById("listingFormSubtitle").textContent = `${property.code} · ${property.title}`;
        document.getElementById("listingSubmitButton").textContent = "Create Listing";
        setListingPurposeOptions(property, "");

        const nextPurpose = ["sale", "rent"].find((purpose) => !existingPurposes.includes(purpose));
        if (nextPurpose) {
          purposeSelect.value = nextPurpose;
          purposeNote.textContent = "";
        } else {
          purposeNote.textContent = "This property already has both sale and rent listings.";
        }
        submitButton.disabled = !nextPurpose;

        showListingFormModal();
      }

      function openEditListingModal(propertyId, listingId) {
        const property = propertiesData.find((item) => Number(item.id) === Number(propertyId));
        const listing = property
          ? getPropertyListings(property).find((item) => Number(item.id) === Number(listingId))
          : null;

        if (!property || !listing || !Policy.canEdit(state.currentRole, property)) {
          showToast("Policy denied: The selected listing could not be managed.", "warning");
          return;
        }

        const form = document.getElementById("listingForm");
        const methodField = document.getElementById("listingMethodField");
        const currentPurpose = String(listing.purpose).toLowerCase();

        form.reset();
        form.dataset.submitting = "false";
        form.action = listingUpdateUrlTemplate
          .replace("__PROPERTY_ID__", encodeURIComponent(String(property.id)))
          .replace("__LISTING_ID__", encodeURIComponent(String(listing.id)));
        methodField.disabled = false;
        methodField.value = "PUT";
        document.getElementById("listingPropertyIdField").value = property.id;
        document.getElementById("listingIdField").value = listing.id;
        document.getElementById("listingFormTitle").textContent = "Edit Property Listing";
        document.getElementById("listingFormSubtitle").textContent = `${property.code} · ${property.title}`;
        document.getElementById("listingPurposeField").value = currentPurpose;
        document.getElementById("listingPriceField").value = listing.price;
        document.getElementById("listingCurrencyField").value = listing.currency || "";
        document.getElementById("listingStatusField").value = String(listing.listing_status).toLowerCase();
        document.getElementById("listingPublishedAtField").value = listing.published_at
          ? String(listing.published_at).replace(" ", "T").slice(0, 16)
          : "";
        document.getElementById("listingPurposeNote").textContent = "";
        document.getElementById("listingSubmitButton").disabled = false;
        document.getElementById("listingSubmitButton").textContent = "Save Changes";
        setListingPurposeOptions(property, currentPurpose);

        showListingFormModal();
      }

      function showListingFormModal() {
        const modal = document.getElementById("listingFormModal");
        modal.classList.remove("hidden");
        modal.classList.add("flex");
      }

      function closeListingFormModal() {
        const modal = document.getElementById("listingFormModal");
        modal.classList.add("hidden");
        modal.classList.remove("flex");
      }

      function submitListingForm(event) {
        const form = event.currentTarget;
        if (form.dataset.submitting === "true") {
          event.preventDefault();
          return;
        }

        form.dataset.submitting = "true";
        const submitButton = document.getElementById("listingSubmitButton");
        submitButton.disabled = true;
        submitButton.textContent = "Saving...";
      }

      function restoreListingFormAfterValidation() {
        if (String(listingFormOldInput.form) !== "1") return;

        const propertyId = Number(listingFormOldInput.propertyId);
        if (!Number.isInteger(propertyId) || propertyId <= 0) return;

        const listingId = Number(listingFormOldInput.listingId);
        if (Number.isInteger(listingId) && listingId > 0) {
          openEditListingModal(propertyId, listingId);
        } else {
          openCreateListingModal(propertyId);
        }

        if (listingFormOldInput.purpose) {
          document.getElementById("listingPurposeField").value = listingFormOldInput.purpose;
        }
        if (listingFormOldInput.price !== null && listingFormOldInput.price !== undefined) {
          document.getElementById("listingPriceField").value = listingFormOldInput.price;
        }
        if (listingFormOldInput.currency) {
          document.getElementById("listingCurrencyField").value = listingFormOldInput.currency;
        }
        if (listingFormOldInput.listing_status) {
          document.getElementById("listingStatusField").value = listingFormOldInput.listing_status;
        }
        if (listingFormOldInput.published_at) {
          document.getElementById("listingPublishedAtField").value =
            String(listingFormOldInput.published_at).replace(" ", "T").slice(0, 16);
        }
      }

      function submitPropertyForm(e) {
        e.preventDefault();
        const editId = document.getElementById("editPropertyId").value;
        const actorProfile = AUTH_PROFILES[state.currentRole];
        const actorLabel = `${actorProfile.name} (${state.currentRole})`;

        const payload = {
          title: document.getElementById("propTitle").value.trim(),
          address: document.getElementById("propAddress").value.trim(),
          category: document.getElementById("propCategory").value,
          beds: Number(document.getElementById("propBeds").value),
          baths: Number(document.getElementById("propBaths").value),
          sqft: Number(document.getElementById("propSqft").value),
          owner: document.getElementById("propOwner").value.trim(),
          assigned_agent: document.getElementById("propAgent").value,
        };

        if (editId) {
          const idx = propertiesData.findIndex((p) => p.id === Number(editId));
          if (idx !== -1) {
            propertiesData[idx] = {
              ...propertiesData[idx],
              ...payload,
              updated_at: "Just now",
            };
            propertiesData[idx].audit_trail.unshift({
              event: "Property Record Updated",
              actor: actorLabel,
              time: "Just now",
              note: "Specifications updated via Property Management.",
            });
            showToast(`${propertiesData[idx].code} updated successfully.`, "success");
          }
        } else {
          const isAgent = state.currentRole === "Agent";
          const newProperty = {
            id: Date.now(),
            code: document.getElementById("propCode").value,
            ...payload,
            assigned_agent: isAgent ? actorProfile.name : payload.assigned_agent,
            approval_status: isAgent ? "Pending Approval" : "Approved",
            submitted_by: actorLabel,
            approved_by: isAgent ? null : actorLabel,
            updated_at: "Just now",
            thumbnail: "https://images.unsplash.com/photo-1600596542815-ffad4c1539a9?auto=format&fit=crop&w=200&q=80",
            audit_trail: [
              {
                event: isAgent ? "Submitted for Approval" : "Created & Approved",
                actor: actorLabel,
                time: "Just now",
                note: isAgent
                  ? "Queued for Super Admin / Admin approval."
                  : "Published directly under executive authority.",
              },
            ],
          };
          propertiesData.unshift(newProperty);
          showToast(
            isAgent
              ? `${newProperty.code} submitted for approval.`
              : `${newProperty.code} created and approved.`,
            "success"
          );
        }

        closePropertyFormModal();
        updateMetrics();
        renderTable();
      }

      // Confirmation Dialog for Approve / Reject / Delete
      function openConfirmDialog(type, propertyId) {
        const p = propertiesData.find((item) => item.id === propertyId);
        if (!p) return;

        if ((type === "approve" || type === "reject") && !Policy.canApproveOrReject(state.currentRole)) {
          showToast("Authorization Error: Only Super Admin or Admin can approve/reject.", "warning");
          return;
        }
        if (type === "delete" && !Policy.canDelete(state.currentRole)) {
          showToast("Authorization Error: Only Super Admin or Admin can delete properties.", "warning");
          return;
        }

        state.pendingConfirm = { type, propertyId };
        const title = document.getElementById("confirmTitle");
        const desc = document.getElementById("confirmDescription");
        const btn = document.getElementById("confirmProceedBtn");
        const reasonInput = document.getElementById("confirmReasonInput");
        reasonInput.value = "";

        if (type === "approve") {
          title.textContent = `Approve ${p.code}`;
          desc.textContent = `Approve "${p.title}" (${p.address}) for active portfolio publication?`;
          btn.className = "px-4 py-2 rounded-[4px] text-xs font-semibold text-white bg-emerald-700 hover:bg-emerald-800";
          btn.textContent = "Approve Property";
        } else if (type === "reject") {
          title.textContent = `Reject ${p.code}`;
          desc.textContent = `Reject "${p.title}" submission and return feedback to ${p.submitted_by}?`;
          btn.className = "px-4 py-2 rounded-[4px] text-xs font-semibold text-white bg-red-700 hover:bg-red-800";
          btn.textContent = "Reject Submission";
        } else {
          title.textContent = `Delete ${p.code}`;
          desc.textContent = `Permanently remove "${p.title}" from active property records? This action is recorded in Audit Logs.`;
          btn.className = "px-4 py-2 rounded-[4px] text-xs font-semibold text-white bg-red-700 hover:bg-red-800";
          btn.textContent = "Delete Property";
        }

        const modal = document.getElementById("confirmDialogModal");
        modal.classList.remove("hidden");
        modal.classList.add("flex");
      }

      function closeConfirmDialog() {
        state.pendingConfirm = null;
        const modal = document.getElementById("confirmDialogModal");
        modal.classList.add("hidden");
        modal.classList.remove("flex");
      }

      function executeConfirmedAction() {
        if (!state.pendingConfirm) return;
        const { type, propertyId } = state.pendingConfirm;
        const p = propertiesData.find((item) => item.id === propertyId);
        if (!p) return;

        const reason = document.getElementById("confirmReasonInput").value.trim();
        const actor = `${AUTH_PROFILES[state.currentRole].name} (${state.currentRole})`;

        if (type === "approve") {
          p.approval_status = "Approved";
          p.approved_by = actor;
          p.audit_trail.unshift({
            event: "Property Approved",
            actor,
            time: "Just now",
            note: reason || "Approved for listing publication.",
          });
          showToast(`${p.code} approved.`, "success");
        } else if (type === "reject") {
          p.approval_status = "Rejected";
          p.approved_by = actor;
          p.audit_trail.unshift({
            event: "Property Rejected",
            actor,
            time: "Just now",
            note: reason || "Returned for documentation revision.",
          });
          showToast(`${p.code} marked as Rejected.`, "warning");
        } else if (type === "delete") {
          propertiesData = propertiesData.filter((item) => item.id !== propertyId);
          if (state.activeDrawerPropertyId === propertyId) closePropertyDrawer();
          showToast(`${p.code} deleted from property inventory.`, "warning");
        }

        closeConfirmDialog();
        updateMetrics();
        renderTable();
        if (state.activeDrawerPropertyId === propertyId) {
          openPropertyDrawer(propertyId);
        }
      }

      // Role Switcher (Demonstrates Super Admin / Admin / Agent Authorization Enforcement)
      function switchAuthenticatedRole(role) {
        state.currentRole = role;
        const profile = AUTH_PROFILES[role];

        document.getElementById("headerAvatar").textContent = profile.initials;
        document.getElementById("headerUserName").textContent = profile.name;
        document.getElementById("headerUserRole").textContent = profile.role;
        document.getElementById("dropdownUserName").textContent = profile.name;
        document.getElementById("dropdownUserEmail").textContent = profile.email;
        document.getElementById("dropdownRoleBadge").textContent = profile.badgeText;
        document.getElementById("sidebarPolicyCaption").textContent = profile.policyCaption;

        const modePill = document.getElementById("policyModePill");
        modePill.textContent =
          role === "Super Admin"
            ? "Super Admin Authority"
            : role === "Admin"
            ? "Admin Operations"
            : "Agent Policy Scope";

        // Update active state in dropdown
        ["Super Admin", "Admin", "Agent"].forEach((r) => {
          const btnId =
            r === "Super Admin" ? "roleOptSuperAdmin" : r === "Admin" ? "roleOptAdmin" : "roleOptAgent";
          const el = document.getElementById(btnId);
          const tag = el.querySelector("span:last-child");
          if (r === role) {
            el.classList.add("text-[#0F172A]", "font-medium", "bg-slate-50");
            el.classList.remove("text-slate-600");
            tag.textContent = "Active";
            tag.className = "text-[10px] text-[#9A7A42] font-semibold";
          } else {
            el.classList.remove("text-[#0F172A]", "font-medium", "bg-slate-50");
            el.classList.add("text-slate-600");
            tag.textContent = "Switch";
            tag.className = "text-[10px] text-slate-400";
          }
        });

        document.getElementById("profilePopover").classList.add("hidden");
        renderTable();
        if (state.activeDrawerPropertyId) {
          openPropertyDrawer(state.activeDrawerPropertyId);
        }
        showToast(`Policy context switched to ${profile.name} (${role}).`, "neutral");
      }

      // Navigation, Popovers, Sidebar Collapse & Toast Utilities
      function toggleMobileSidebar(open) {
        const sidebar = document.getElementById("sidebar");
        const backdrop = document.getElementById("sidebar-backdrop");
        if (open) {
          sidebar.classList.remove("-translate-x-full");
          backdrop.classList.remove("hidden");
        } else {
          sidebar.classList.add("-translate-x-full");
          backdrop.classList.add("hidden");
        }
      }
      document.getElementById("close-sidebar").addEventListener("click", () => toggleMobileSidebar(false));
      document.getElementById("sidebar-backdrop").addEventListener("click", () => toggleMobileSidebar(false));

      function togglePopover(id) {
        const target = document.getElementById(id);
        const isHidden = target.classList.contains("hidden");
        document.getElementById("notificationPopover").classList.add("hidden");
        document.getElementById("profilePopover").classList.add("hidden");
        if (isHidden) target.classList.remove("hidden");
      }

      function markAllRead() {
        document.getElementById("notifIndicator").classList.add("hidden");
        document.getElementById("notificationPopover").classList.add("hidden");
        showToast("All notifications marked as read.", "neutral");
      }

      function handleLogout() {
        document.getElementById("profilePopover").classList.add("hidden");
        showToast("Session terminated. Redirecting to ESTATE LUXE SSO...", "neutral");
      }

      function showToast(message, type = "neutral") {
        const container = document.getElementById("toastContainer");
        const toast = document.createElement("div");
        const dotColor =
          type === "success" ? "bg-emerald-600" : type === "warning" ? "bg-red-600" : "bg-[#B49155]";
        toast.className =
          "pointer-events-auto flex items-center gap-2.5 px-3.5 py-2.5 rounded-[4px] border border-[#E2E8F0] bg-white text-xs font-medium text-[#0F172A] shadow-sm max-w-sm transition-opacity";
        toast.innerHTML = `<span class="w-1.5 h-1.5 rounded-full ${dotColor} shrink-0"></span><span>${message}</span>`;
        container.appendChild(toast);
        setTimeout(() => {
          toast.style.opacity = "0";
          setTimeout(() => toast.remove(), 200);
        }, 3200);
      }

      const propertySuccessMessage = document.getElementById("propertySuccessMessage");
      if (propertySuccessMessage) {
        window.setTimeout(() => propertySuccessMessage.remove(), 4500);
      }

      // Close popovers on outside click & Escape key
      document.addEventListener("click", (e) => {
        if (!document.getElementById("notificationWrapper").contains(e.target)) {
          document.getElementById("notificationPopover").classList.add("hidden");
        }
        if (!document.getElementById("profileMenuWrapper").contains(e.target)) {
          document.getElementById("profilePopover").classList.add("hidden");
        }
      });

      document.addEventListener("keydown", (e) => {
        if (e.key === "Escape") {
          closeConfirmDialog();
          closePropertyFormModal();
          closeListingFormModal();
          closePropertyDrawer();
        }
      });

      // Initialize Workspace
      window.addEventListener("DOMContentLoaded", () => {
        updateMetrics();
        renderTable();
        restoreListingFormAfterValidation();
      });
    </script>
    @endif
  </body>
</html>