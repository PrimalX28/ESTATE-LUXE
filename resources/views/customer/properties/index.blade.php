<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Discover Properties — {{ $documentTitleBrand }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        primary: '#0F172A',
                        secondary: '#1E293B',
                        canvas: '#F8F9FA',
                        accent: '#B49155',
                        surface: '#FFFFFF',
                        muted: '#64748B',
                        hairline: '#E2E8F0',
                        obsidian: '#09090B',
                        charcoal: '#111111',
                        graphite: '#27272A',
                        slateGray: '#52525B',
                        mutedGray: '#71717A',
                        alabaster: '#FAFAFA',
                    },
                    fontFamily: {
                        sans: ['Inter', 'system-ui', '-apple-system', 'sans-serif'],
                        display: ['Plus Jakarta Sans', 'Inter', 'sans-serif'],
                    },
                    boxShadow: {
                        subtle: '0 1px 2px 0 rgba(9, 9, 11, 0.03)',
                        card: '0 4px 20px -2px rgba(9, 9, 11, 0.05)',
                    },
                },
            },
        };
    </script>
    <style>
        * { box-sizing: border-box; }
        html { scroll-behavior: smooth; }
        body {
            font-family: 'Inter', system-ui, -apple-system, sans-serif;
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
        }
        h1, h2, h3, .font-display {
            font-family: 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif;
        }
        .arch-container {
            width: 100%;
            max-width: 1280px;
            margin-inline: auto;
            padding-inline: 24px;
        }
        .tabular-nums { font-variant-numeric: tabular-nums; }
        .property-photo { transition: transform 0.65s cubic-bezier(0.16, 1, 0.3, 1); }
        .property-card:hover .property-photo { transform: scale(1.035); }
        select.luxury-select {
            appearance: none;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='16' height='16' viewBox='0 0 24 24' fill='none' stroke='%2352525B' stroke-width='1.75' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='m6 9 6 6 6-6'/%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: right 0.85rem center;
            background-size: 15px 15px;
        }
    </style>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-white pt-[76px] text-[#09090B]">
    @include('components.public-navigation')

    @php
        $formatNumber = static function ($value): string {
            if ($value === null || $value === '') {
                return '—';
            }

            return rtrim(rtrim(number_format((float) $value, 2, '.', ','), '0'), '.');
        };
        $formatAreaUnit = static fn ($unit): string => match ($unit) {
            'sqft' => 'sq ft',
            'sqm' => 'sq m',
            'acre' => 'acre',
            'hectare' => 'hectare',
            default => '',
        };
    @endphp

    <section class="border-b border-[#E4E4E7] bg-[#FAFAFA]">
        <div class="mx-auto max-w-[1360px] px-4 py-12 sm:px-8 sm:py-16">
            <div class="flex flex-col justify-between gap-6 lg:flex-row lg:items-end">
                <div class="max-w-2xl">
                    <div class="mb-4 inline-flex items-center gap-2.5">
                        <span class="h-px w-6 bg-[#111111]"></span>
                        <span class="text-[11px] font-semibold uppercase tracking-[0.22em] text-[#52525B]">Explore our collection</span>
                    </div>
                    <h1 class="font-display text-3xl font-semibold leading-tight tracking-tight text-[#09090B] sm:text-4xl lg:text-[44px]">
                        Discover Exceptional Properties
                    </h1>
                    <p class="mt-4 text-[15px] leading-relaxed text-[#52525B] sm:text-base">
                        Explore available properties suited to your lifestyle and investment goals.
                    </p>
                </div>
                <div class="flex shrink-0 items-center gap-4 self-start rounded-xl border border-[#E4E4E7] bg-white px-5 py-4 shadow-subtle lg:self-end">
                    <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-[#111111] text-white" aria-hidden="true">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M3 21h18"/><path d="M5 21V7l8-4v18"/><path d="M19 21V11l-6-4"/><path d="M9 9v.01"/><path d="M9 12v.01"/><path d="M9 15v.01"/>
                        </svg>
                    </div>
                    <div>
                        <div class="flex items-baseline gap-2">
                            <span class="font-display text-2xl font-bold leading-none tabular-nums">{{ number_format($properties->total()) }}</span>
                            <span class="text-[12px] font-semibold uppercase tracking-wider">Available Properties</span>
                        </div>
                        <p class="mt-1 text-[12px] text-[#71717A]">Approved listings currently available</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section id="properties" aria-label="Property Search and Filters" class="relative z-20 mx-auto -mt-7 w-full max-w-[1360px] px-4 sm:px-8">
        <form id="catalogFilters" method="GET" action="{{ route('role.properties.index', ['roleSlug' => request()->route('roleSlug')]) }}" class="space-y-5 rounded-2xl border border-[#E4E4E7] bg-white p-5 shadow-card sm:p-7">
            <div class="grid grid-cols-1 gap-4 md:grid-cols-12">
                <div class="md:col-span-6">
                    <label for="searchInput" class="mb-2 block text-[11px] font-semibold uppercase tracking-[0.12em] text-[#52525B]">Location or Property Name</label>
                    <div class="relative">
                        <svg class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-[#71717A]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/>
                        </svg>
                        <input id="searchInput" name="search" type="search" value="{{ $search }}" placeholder="City, neighborhood, or property name" class="h-11 w-full rounded-xl border border-[#E4E4E7] bg-[#FAFAFA] pl-10 pr-4 text-[13.5px] text-[#09090B] placeholder-[#71717A] transition-colors focus:border-[#111111] focus:bg-white focus:outline-none">
                    </div>
                </div>

                <div class="md:col-span-3">
                    <label for="typeSelect" class="mb-2 block text-[11px] font-semibold uppercase tracking-[0.12em] text-[#52525B]">Property Type</label>
                    <select id="typeSelect" name="category_id" class="luxury-select h-11 w-full cursor-pointer rounded-xl border border-[#E4E4E7] bg-[#FAFAFA] px-3.5 pr-9 text-[13.5px] font-medium text-[#09090B] focus:border-[#111111] focus:bg-white focus:outline-none">
                        <option value="">All Property Types</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" @selected((string) ($filters['category_id'] ?? '') === (string) $category->id)>{{ $category->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="md:col-span-3">
                    <label for="listingTypeSelect" class="mb-2 block text-[11px] font-semibold uppercase tracking-[0.12em] text-[#52525B]">Listing Type</label>
                    <select id="listingTypeSelect" name="purpose" class="luxury-select h-11 w-full cursor-pointer rounded-xl border border-[#E4E4E7] bg-[#FAFAFA] px-3.5 pr-9 text-[13.5px] font-medium text-[#09090B] focus:border-[#111111] focus:bg-white focus:outline-none">
                        <option value="">All Available Listings</option>
                        <option value="sale" @selected(($filters['purpose'] ?? '') === 'sale')>For Sale</option>
                        <option value="rent" @selected(($filters['purpose'] ?? '') === 'rent')>For Rent</option>
                    </select>
                </div>
            </div>

            <div class="border-t border-[#E4E4E7]"></div>

            <div class="grid grid-cols-1 items-end gap-4 sm:grid-cols-2 lg:grid-cols-12">
                <div class="lg:col-span-2">
                    <label for="currencySelect" class="mb-2 block text-[11px] font-semibold uppercase tracking-[0.12em] text-[#52525B]">Currency</label>
                    <select id="currencySelect" name="currency" class="luxury-select h-11 w-full cursor-pointer rounded-xl border border-[#E4E4E7] bg-[#FAFAFA] px-3.5 pr-9 text-[13.5px] font-medium text-[#09090B] focus:border-[#111111] focus:bg-white focus:outline-none">
                        <option value="">All Currencies</option>
                        @foreach ($currencies as $currency)
                            <option value="{{ $currency }}" @selected(($filters['currency'] ?? '') === $currency)>{{ $currency }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="lg:col-span-2">
                    <label for="minPriceInput" class="mb-2 block text-[11px] font-semibold uppercase tracking-[0.12em] text-[#52525B]">Minimum Price</label>
                    <input id="minPriceInput" name="min_price" type="number" min="0" step="any" value="{{ $filters['min_price'] ?? '' }}" placeholder="No minimum" class="h-11 w-full rounded-xl border border-[#E4E4E7] bg-[#FAFAFA] px-3 text-[13.5px] tabular-nums placeholder-[#71717A] focus:border-[#111111] focus:bg-white focus:outline-none">
                </div>
                <div class="lg:col-span-2">
                    <label for="maxPriceInput" class="mb-2 block text-[11px] font-semibold uppercase tracking-[0.12em] text-[#52525B]">Maximum Price</label>
                    <input id="maxPriceInput" name="max_price" type="number" min="0" step="any" value="{{ $filters['max_price'] ?? '' }}" placeholder="No maximum" class="h-11 w-full rounded-xl border border-[#E4E4E7] bg-[#FAFAFA] px-3 text-[13.5px] tabular-nums placeholder-[#71717A] focus:border-[#111111] focus:bg-white focus:outline-none">
                </div>
                <div class="lg:col-span-2">
                    <label for="bedroomsSelect" class="mb-2 block text-[11px] font-semibold uppercase tracking-[0.12em] text-[#52525B]">Bedrooms</label>
                    <select id="bedroomsSelect" name="min_bedrooms" class="luxury-select h-11 w-full cursor-pointer rounded-xl border border-[#E4E4E7] bg-[#FAFAFA] px-3.5 pr-9 text-[13.5px] font-medium tabular-nums text-[#09090B] focus:border-[#111111] focus:bg-white focus:outline-none">
                        <option value="">Any Beds</option>
                        @foreach (range(1, 6) as $bedrooms)
                            <option value="{{ $bedrooms }}" @selected((string) ($filters['min_bedrooms'] ?? '') === (string) $bedrooms)>{{ $bedrooms }}+ Bedrooms</option>
                        @endforeach
                    </select>
                </div>
                <div class="lg:col-span-2">
                    <label for="bathroomsSelect" class="mb-2 block text-[11px] font-semibold uppercase tracking-[0.12em] text-[#52525B]">Bathrooms</label>
                    <select id="bathroomsSelect" name="min_bathrooms" class="luxury-select h-11 w-full cursor-pointer rounded-xl border border-[#E4E4E7] bg-[#FAFAFA] px-3.5 pr-9 text-[13.5px] font-medium tabular-nums text-[#09090B] focus:border-[#111111] focus:bg-white focus:outline-none">
                        <option value="">Any Baths</option>
                        @foreach (range(1, 5) as $bathrooms)
                            <option value="{{ $bathrooms }}" @selected((string) ($filters['min_bathrooms'] ?? '') === (string) $bathrooms)>{{ $bathrooms }}+ Bathrooms</option>
                        @endforeach
                    </select>
                </div>
                <div class="flex items-center gap-3 sm:col-span-2 lg:col-span-4">
                    <button type="submit" class="inline-flex h-11 flex-1 cursor-pointer items-center justify-center gap-2 rounded-xl bg-[#111111] px-5 text-[13.5px] font-medium text-white shadow-subtle transition-colors hover:bg-[#27272A]">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/>
                        </svg>
                        Search
                    </button>
                    <a href="{{ route('role.properties.index', ['roleSlug' => request()->route('roleSlug')]) }}" class="inline-flex h-11 items-center whitespace-nowrap rounded-xl border border-[#E4E4E7] bg-white px-4 text-[13px] font-medium text-[#52525B] transition-colors hover:border-[#111111] hover:bg-[#FAFAFA] hover:text-[#09090B]">Reset Filters</a>
                </div>
            </div>

            @if ($errors->any())
                <div role="alert" class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                    @foreach ($errors->all() as $error)
                        <p>{{ $error }}</p>
                    @endforeach
                </div>
            @endif
        </form>
    </section>

    <main id="listingsAnchor" class="mx-auto w-full max-w-[1360px] flex-1 px-4 pb-20 pt-10 sm:px-8">
        <div class="mb-8 flex flex-col justify-between gap-4 border-b border-[#E4E4E7] pb-6 sm:flex-row sm:items-center">
            <p class="text-sm text-[#52525B] tabular-nums">
                @if ($properties->total() > 0)
                    Showing <span class="font-semibold text-[#09090B]">{{ number_format($properties->firstItem()) }}–{{ number_format($properties->lastItem()) }}</span>
                    of <span class="font-semibold text-[#09090B]">{{ number_format($properties->total()) }}</span>
                    {{ \Illuminate\Support\Str::plural('property', $properties->total()) }}
                @else
                    No properties match the selected filters.
                @endif
            </p>

            <div class="flex items-center gap-2">
                <label for="sortSelect" class="whitespace-nowrap text-[12.5px] font-medium text-[#71717A]">Sort by:</label>
                <select id="sortSelect" name="sort" form="catalogFilters" onchange="this.form.submit()" class="luxury-select h-10 cursor-pointer rounded-lg border border-[#E4E4E7] bg-white pl-3.5 pr-9 text-[13px] font-medium text-[#09090B] focus:border-[#111111] focus:outline-none">
                    <option value="newest" @selected(($filters['sort'] ?? 'newest') === 'newest')>Newest</option>
                    @if (!empty($filters['currency']))
                        <option value="price-asc" @selected(($filters['sort'] ?? '') === 'price-asc')>Price: Low to High</option>
                        <option value="price-desc" @selected(($filters['sort'] ?? '') === 'price-desc')>Price: High to Low</option>
                    @endif
                </select>
            </div>
        </div>

        @if ($properties->isEmpty())
            <div class="rounded-2xl border border-[#E4E4E7] bg-[#FAFAFA] px-6 py-20 text-center">
                <div class="mx-auto mb-4 flex h-12 w-12 items-center justify-center rounded-xl border border-[#E4E4E7] bg-white text-[#09090B]" aria-hidden="true">
                    <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6">
                        <circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/>
                    </svg>
                </div>
                <h2 class="font-display text-lg font-semibold text-[#09090B]">No available properties found</h2>
                <p class="mx-auto mt-1.5 max-w-md text-sm text-[#71717A]">Try changing your search or clearing the filters to see available listings.</p>
                <a href="{{ route('role.properties.index', ['roleSlug' => request()->route('roleSlug')]) }}" class="mt-6 inline-flex h-10 items-center rounded-lg bg-[#111111] px-5 text-[13px] font-medium text-white transition-colors hover:bg-[#27272A]">Reset All Filters</a>
            </div>
        @else
            <div class="grid grid-cols-1 gap-7 md:grid-cols-2 lg:grid-cols-3">
                @foreach ($properties as $property)
                    <article class="property-card flex flex-col justify-between overflow-hidden rounded-2xl border border-[#E4E4E7] bg-white transition-all duration-300 hover:border-[#111111] hover:shadow-card">
                        <div>
                            <div class="relative flex aspect-[16/10] items-center justify-center overflow-hidden bg-gradient-to-br from-slate-100 via-stone-100 to-slate-200">
                                @if (! empty($property['image']))
                                    <img
                                        src="{{ $property['image']['url'] }}"
                                        alt="{{ $property['image']['alt'] }}"
                                        class="property-photo h-full w-full object-cover"
                                        loading="lazy"
                                    >
                                @else
                                    <svg class="property-photo h-20 w-20 text-slate-400" viewBox="0 0 64 64" fill="none" stroke="currentColor" stroke-width="1.2" aria-hidden="true">
                                        <path d="M8 54h48M13 54V24l19-14 19 14v30M24 54V39h16v15M20 29h.01M32 29h.01M44 29h.01"/>
                                    </svg>
                                @endif
                                <div class="absolute left-3.5 top-3.5 flex items-center gap-2">
                                    <span class="rounded-md bg-[#111111] px-2.5 py-1 text-[10.5px] font-semibold uppercase tracking-[0.12em] text-white">{{ $property['purpose_label'] ?? 'Available' }}</span>
                                    <span class="rounded-md bg-white/95 px-2.5 py-1 text-[10.5px] font-medium text-[#27272A]">{{ $property['category'] }}</span>
                                </div>
                            </div>

                            <div class="p-6">
                                <div class="flex items-baseline justify-between gap-2">
                                    <span class="font-display text-[22px] font-bold tracking-tight text-[#09090B] tabular-nums">
                                        @if ($property['price'] !== null)
                                            {{ $property['currency'] }} {{ $formatNumber($property['price']) }}
                                        @else
                                            Price on request
                                        @endif
                                    </span>
                                </div>
                                <h2 class="mt-1.5 line-clamp-2 font-display text-[17px] font-semibold text-[#09090B]">
                                    <a href="{{ $property['url'] }}" class="hover:underline hover:underline-offset-4">{{ $property['title'] }}</a>
                                </h2>
                                <div class="mt-2 flex items-center gap-1.5 text-[13px] text-[#52525B]">
                                    <svg class="h-3.5 w-3.5 shrink-0 text-[#71717A]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/>
                                    </svg>
                                    <span class="truncate">{{ $property['location'] }}</span>
                                </div>

                                <div class="mt-5 grid grid-cols-2 gap-3 border-t border-[#E4E4E7] pt-4 text-[12.5px] text-[#27272A] tabular-nums sm:grid-cols-4">
                                    <div class="flex items-center gap-1.5">
                                        <span class="font-semibold text-[#09090B]">{{ $property['bedrooms'] ?? '—' }}</span>
                                        <span>{{ (float) ($property['bedrooms'] ?? 0) === 1.0 ? 'Bed' : 'Beds' }}</span>
                                    </div>
                                    <div class="flex items-center gap-1.5">
                                        <span class="font-semibold text-[#09090B]">{{ $property['bathrooms'] ?? '—' }}</span>
                                        <span>{{ (float) ($property['bathrooms'] ?? 0) === 1.0 ? 'Bath' : 'Baths' }}</span>
                                    </div>
                                    <div class="flex items-center gap-1.5">
                                        <span class="font-semibold text-[#09090B]">{{ $property['garage_spaces'] ?? '—' }}</span>
                                        <span>Parking</span>
                                    </div>
                                    @if ($property['land_area'] !== null)
                                        <div class="flex items-center gap-1.5">
                                            <span class="font-semibold text-[#09090B]">Land Area: {{ $formatNumber($property['land_area']) }} {{ $formatAreaUnit($property['land_area_unit']) }}</span>
                                        </div>
                                    @endif
                                    @if ($property['floor_area'] !== null)
                                        <div class="flex items-center gap-1.5">
                                            <span class="font-semibold text-[#09090B]">Floor Area: {{ $formatNumber($property['floor_area']) }} {{ $formatAreaUnit($property['floor_area_unit']) }}</span>
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </div>

                        <div class="px-6 pb-6">
                            <a href="{{ $property['url'] }}" class="inline-flex h-11 w-full items-center justify-center gap-2 rounded-xl border border-[#111111] bg-white text-[13px] font-medium text-[#09090B] transition-colors hover:bg-[#111111] hover:text-white">
                                View Details
                                <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M5 12h14"/><path d="m12 5 7 7-7 7"/>
                                </svg>
                            </a>
                        </div>
                    </article>
                @endforeach
            </div>

            @if ($properties->hasPages())
                <nav aria-label="Property Listing Pagination" class="mt-14 border-t border-[#E4E4E7] pt-8">
                    {{ $properties->links() }}
                </nav>
            @endif
        @endif
    </main>

    <footer id="siteFooter" class="border-t border-[#27272A] bg-[#09090B] text-white">
        <div class="mx-auto max-w-[1360px] px-4 py-12 sm:px-8">
            <div class="flex flex-col justify-between gap-5 sm:flex-row sm:items-center">
                <div>
                    <p class="font-display text-sm font-bold uppercase tracking-[0.18em]">{{ $agencyName }}</p>
                    <p class="mt-2 text-sm text-[#A1A1AA]">Explore approved property listings currently available.</p>
                </div>
                <p class="text-xs text-[#71717A]">© {{ now()->year }} {{ $agencyName }}. All rights reserved.</p>
            </div>
        </div>
    </footer>
</body>
</html>
