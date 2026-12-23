<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Discover Properties — {{ $documentTitleBrand }}</title>
    <link rel="icon" type="image/webp" href="{{ asset('images/estate_luxe_logo.webp') }}?v=2">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        primary: '#0F172A',
                        secondary: '#1E293B',
                        canvas: '#F8F9FA',
                        accent: '#C6A15B',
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
    @include('components.notification-detail-modal')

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

    <section aria-label="Collection banner" class="relative isolate h-[220px] overflow-hidden bg-[#0F172A] sm:h-[270px]">
        <div class="pointer-events-none absolute inset-0 z-0" aria-hidden="true">
            <img
                src="{{ asset('images/sg_skyview.avif') }}"
                alt=""
                class="h-full w-full object-cover object-center opacity-95"
                loading="eager"
                onerror="this.style.display='none';"
            >
            <div class="absolute inset-0 bg-gradient-to-t from-[#0F172A]/30 via-[#0F172A]/5 to-transparent"></div>
        </div>
    </section>

    <section id="properties" aria-label="Property Search and Filters" class="relative z-20 mx-auto -mt-7 w-full max-w-[1280px] px-4 sm:px-8">
        @include('components.public-property-search-form', [
            'action' => route('role.properties.index', ['roleSlug' => request()->route('roleSlug')]).'#propertiesCatalogGrid',
            'resetUrl' => route('role.properties.index', ['roleSlug' => request()->route('roleSlug')]),
        ])
    </section>

    <section class="border-b border-[#E4E4E7] bg-[#FAFAFA]">
        <div class="mx-auto max-w-[1280px] px-4 py-8 sm:px-8 sm:py-10">
            <div class="flex flex-col justify-between gap-6 lg:flex-row lg:items-end">
                <div class="max-w-2xl">
                    <div class="mb-4 inline-flex items-center gap-2.5">
                        <span class="h-px w-6 bg-[#C6A15B]"></span>
                        <span class="text-[11px] font-semibold uppercase tracking-[0.22em] text-[#8A6D3B]">Explore our collection</span>
                    </div>
                    <h1 class="font-display text-3xl font-semibold leading-tight tracking-tight text-[#09090B] sm:text-4xl lg:text-[44px]">
                        Discover Exceptional Properties
                    </h1>
                    <p class="mt-3 text-[15px] leading-relaxed text-[#52525B] sm:text-base">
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

    <main id="listingsAnchor" class="mx-auto w-full max-w-[1280px] flex-1 px-4 pb-20 pt-10 sm:px-8">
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
                    <option value="oldest" @selected(($filters['sort'] ?? '') === 'oldest')>Oldest</option>
                    @if (!empty($filters['currency']))
                        <option value="price-asc" @selected(($filters['sort'] ?? '') === 'price-asc')>Price: Low to High</option>
                        <option value="price-desc" @selected(($filters['sort'] ?? '') === 'price-desc')>Price: High to Low</option>
                    @else
                        <option value="price-asc" disabled>Price: Low to High (select currency)</option>
                        <option value="price-desc" disabled>Price: High to Low (select currency)</option>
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
            <div id="propertiesCatalogGrid" class="grid scroll-mt-28 grid-cols-1 gap-7 md:grid-cols-2 lg:grid-cols-3">
                @foreach ($properties as $property)
                    <x-property-card
                        :title="$property['title']"
                        :location="$property['location']"
                        :category="$property['category']"
                        :image="$property['image']"
                        :images="$property['images']"
                        :bedrooms="$property['bedrooms']"
                        :bathrooms="$property['bathrooms']"
                        :garage-spaces="$property['garage_spaces']"
                        :land-area="$property['land_area']"
                        :land-area-unit="$property['land_area_unit']"
                        :floor-area="$property['floor_area']"
                        :floor-area-unit="$property['floor_area_unit']"
                        :price="$property['price']"
                        :currency="$property['currency']"
                        :purpose="$property['purpose']"
                        :purpose-label="$property['purpose_label']"
                        :favorite-url="$property['favorite_url']"
                        :unfavorite-url="$property['unfavorite_url']"
                        :is-favorite="$property['is_favorite']"
                        :view-url="$property['url']"
                    />
                @endforeach
            </div>

            @if ($properties->hasPages())
                <nav aria-label="Property Listing Pagination" class="mt-14 border-t border-[#E4E4E7] pt-8">
                    {{ $properties->links() }}
                </nav>
            @endif
        @endif
    </main>

    <x-customer-footer
        :agency-setting="$agencySetting"
        :agency-name="$agencyName"
        label="Property collection"
        sub-label="Property details and agency contact information"
    />
@include('components.property-card-gallery-script')
</body>
</html>
