<!DOCTYPE html>
<html lang="en" class="scroll-smooth">
<head>
  <!-- Viewport configuration for responsive layout across mobile, tablet, and desktop -->
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <meta name="csrf-token" content="{{ csrf_token() }}" />
  <title>{{ $documentTitleBrand }} ΓÇö Contemporary Architectural Real Estate</title>

  <!-- Tailwind CSS CDN for responsive grid, spacing, and utility styling -->
  <script src="https://cdn.tailwindcss.com"></script>

  <!-- Tailwind Configuration extending brand tokens, typography, and architectural radii -->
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
          },
          fontFamily: {
            display: ['"Plus Jakarta Sans"', 'system-ui', '-apple-system', 'sans-serif'],
            sans: ['"Inter"', 'system-ui', '-apple-system', 'sans-serif'],
          },
          borderRadius: {
            none: '0px',
            arch: '2px',
            'arch-md': '4px',
          },
          spacing: {
            '18': '4.5rem',
            '22': '5.5rem',
          },
        },
      },
    };
  </script>

  <!-- Custom Editorial CSS: Swiss hairline rules, architectural image framing, tabular numerals, and subtle transitions -->
  <style>
    :root {
      --color-primary: #0F172A;
      --color-secondary: #1E293B;
      --color-bg: #F8F9FA;
      --color-accent: #B49155;
      --color-white: #FFFFFF;
      --color-muted: #64748B;
      --color-border: #E2E8F0;
    }

    body {
      font-family: 'Inter', system-ui, -apple-system, sans-serif;
      background-color: var(--color-bg);
      color: var(--color-primary);
      -webkit-font-smoothing: antialiased;
      -moz-osx-font-smoothing: grayscale;
      overflow-x: hidden;
    }

    h1, h2, h3, h4, .font-display {
      font-family: 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif;
    }

    .tabular-nums-strict {
      font-variant-numeric: tabular-nums;
    }

    /* Consistent container and vertical section rhythm */
    .arch-container {
      width: 100%;
      max-width: 1280px;
      margin-inline: auto;
      padding-inline: 24px;
    }

    .arch-section-pad {
      padding-block: 56px;
    }

    @media (min-width: 768px) {
      .arch-section-pad {
        padding-block: 72px;
      }
    }

    /* Uniform 16:10 architectural image container and full-bleed cover framing */
    .arch-photo-frame {
      aspect-ratio: 16 / 10;
      width: 100%;
      overflow: hidden;
      background-color: #1E293B;
      flex-shrink: 0;
    }

    .arch-photo-frame img {
      width: 100%;
      min-width: 100%;
      max-width: none;
      height: 100%;
      object-fit: cover;
      object-position: center center;
      display: block;
      transition: transform 0.85s cubic-bezier(0.22, 1, 0.36, 1), opacity 0.45s ease;
    }

    .arch-photo-frame [hidden] {
      display: none !important;
    }

    .arch-photo-frame .arch-fallback-art {
      width: 100%;
      height: 100%;
      background-color: #F4F4F5;
      color: #64748B;
      transition: transform 0.85s cubic-bezier(0.22, 1, 0.36, 1), opacity 0.45s ease;
    }

    .arch-card:hover .arch-photo-frame img,
    .arch-card:hover .arch-photo-frame .arch-fallback-art {
      transform: scale(1.02);
    }

    /* Equal-height flex-column architectural card */
    .arch-card {
      display: flex;
      flex-direction: column;
      height: 100%;
      min-width: 0;
      background-color: #FFFFFF;
      border: 1px solid #E2E8F0;
      border-radius: 0;
      overflow: hidden;
    }

    .arch-card-body {
      display: flex;
      flex-direction: column;
      flex: 1 1 auto;
      min-width: 0;
      padding: 20px;
    }

    .arch-card-footer {
      margin-top: auto;
      padding-top: 12px;
      border-top: 1px solid #E2E8F0;
      display: flex;
      flex-wrap: wrap;
      align-items: center;
      justify-content: space-between;
      gap: 10px;
    }

    /* Equal-height 2-column CSS Grid on desktop, 1fr on mobile */
    .arch-portfolio-grid {
      display: grid;
      grid-template-columns: minmax(0, 1fr);
      column-gap: 32px;
      row-gap: 40px;
      align-items: stretch;
    }

    @media (min-width: 768px) {
      .arch-portfolio-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
      }
    }

    @media (min-width: 1024px) {
      .arch-portfolio-grid {
        grid-template-columns: repeat(3, minmax(0, 1fr));
      }
    }

    .arch-portfolio-grid > * {
      min-width: 0;
    }

    /* Architectural coordinate / monograph rule */
    .mono-rule {
      height: 1px;
      background-color: #E2E8F0;
    }

    /* Hairline editorial underline animation */
    .editorial-link {
      position: relative;
      display: inline-flex;
      align-items: center;
      gap: 0.5rem;
    }

    .editorial-link::after {
      content: '';
      position: absolute;
      left: 0;
      bottom: -3px;
      width: 100%;
      height: 1px;
      background-color: currentColor;
      transform: scaleX(0.3);
      transform-origin: left;
      transition: transform 0.32s cubic-bezier(0.22, 1, 0.36, 1);
    }

    .editorial-link:hover::after {
      transform: scaleX(1);
    }

    /* Custom subtle scrollbar for modal/drawer */
    .arch-scroll::-webkit-scrollbar {
      width: 6px;
    }
    .arch-scroll::-webkit-scrollbar-track {
      background: #F8F9FA;
    }
    .arch-scroll::-webkit-scrollbar-thumb {
      background: #CBD5E1;
      border-radius: 0px;
    }
  </style>
  @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="bg-canvas text-primary selection:bg-accent/20 selection:text-primary">

  @include('components.public-navigation')

  @php
    $formatPropertyNumber = static function ($value): string {
      if ($value === null || $value === '') {
        return 'ΓÇö';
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
    $propertyLocation = static fn (array $property): string => collect([
      $property['township'] ?? null,
      $property['district'] ?? null,
    ])->filter()->implode(', ') ?: 'Location available on request';
    $purposeLabel = static fn (string $purpose): string => match (strtolower($purpose)) {
      'sale' => 'Buy',
      'rent' => 'Rent',
      default => ucfirst($purpose),
    };
    $catalogCards = collect($catalogProperties)
      ->groupBy('property_id')
      ->map(function ($listings): array {
        $property = $listings->first();
        $property['listings'] = $listings
          ->map(fn (array $listing): array => collect($listing)
            ->only(['purpose', 'price', 'currency'])
            ->all())
          ->values()
          ->all();
        $property['purposes'] = collect($property['listings'])
          ->pluck('purpose')
          ->map(fn ($purpose) => strtolower((string) $purpose))
          ->unique()
          ->sort()
          ->values()
          ->all();
        $property['is_featured'] = (bool) ($property['is_featured'] ?? false);

        return $property;
      })
      ->values();
    $typologies = $catalogCards
      ->pluck('category')
      ->filter()
      ->unique()
      ->sort()
      ->values();
    $hasActiveSearchFilters = collect($filters)->contains(fn ($value) => $value !== '' && $value !== null);
  @endphp

  <main id="top">
    <!-- =====================================================================
         2. FULL-BLEED ARCHITECTURAL HERO SECTION
         Restrained typography, architectural framing lines, and clear space.
    ====================================================================== -->
    <section class="relative min-h-[82vh] lg:min-h-[86vh] flex items-start bg-primary text-white overflow-hidden">
      <!-- Full-bleed architectural imagery with fallback graphic -->
      <div class="absolute inset-0 z-0">
        <img
          src="https://images.unsplash.com/photo-1600585154340-be6161a56a0c?auto=format&fit=crop&w=2000&q=85"
          alt="Minimalist architectural residence framed in glass, stone, and twilight"
          class="w-full h-full object-cover object-center opacity-75"
          onerror="this.style.display='none'; document.getElementById('heroFallbackGraphic').classList.remove('hidden');"
        />
        <div
          id="heroFallbackGraphic"
          class="hidden w-full h-full bg-gradient-to-br from-[#0F172A] via-[#1E293B] to-[#0B1120] flex items-center justify-center"
        >
          <svg class="w-full h-full opacity-35" viewBox="0 0 1440 900" preserveAspectRatio="xMidYMid slice" fill="none">
            <rect x="140" y="160" width="640" height="480" stroke="#E2E8F0" stroke-width="0.9" />
            <line x1="140" y1="400" x2="1300" y2="400" stroke="#B49155" stroke-width="0.75" stroke-dasharray="6 6" />
            <rect x="520" y="280" width="760" height="400" stroke="#E2E8F0" stroke-width="0.9" />
          </svg>
        </div>

        <!-- Subtle architectural scrim preserving depth and contrast -->
        <div
          class="absolute inset-0"
          style="background: linear-gradient(95deg, rgba(15,23,42,0.82) 0%, rgba(15,23,42,0.68) 58%, rgba(15,23,42,0.58) 100%);"
        ></div>
      </div>

      <!-- Quiet Architectural Content & Monograph Elevation Line -->
      <div class="relative z-10 arch-container pb-10 sm:pb-12 lg:pb-16 pt-28">
        <div class="grid grid-cols-1 items-end gap-8 lg:grid-cols-12 lg:gap-10">
        <div class="max-w-3xl space-y-5 lg:col-span-7">
          <div class="flex items-center gap-3 text-[11px] font-medium uppercase tracking-[0.2em] text-accent">
            <span class="w-7 h-[1px] bg-accent"></span>
            <span>Thoughtful real estate, made personal</span>
          </div>

          <h1 class="max-w-[16ch] font-display text-4xl font-semibold tracking-[-0.03em] leading-[1.08] text-white sm:text-5xl lg:text-[3.5rem]">
            Find a home that feels right for the life you want.
          </h1>

          <p class="max-w-xl text-base leading-relaxed text-white/95 sm:text-lg">
            Explore distinctive homes for sale and rent, compare the details that matter, and get considered guidance at every step.
          </p>

          <div class="flex flex-wrap items-center gap-6 pt-3">
            <a
              href="#properties"
              class="inline-flex min-h-12 items-center justify-center gap-3 px-6 py-3.5 bg-white text-primary text-xs font-semibold uppercase tracking-[0.12em] rounded-none hover:bg-canvas transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-accent focus-visible:ring-offset-2 focus-visible:ring-offset-primary"
            >
              <span>Search properties</span>
              <span aria-hidden="true">&rarr;</span>
            </a>

            <button
              type="button"
              id="heroConsultationBtn"
              class="editorial-link min-h-11 text-xs font-semibold uppercase tracking-[0.14em] text-white hover:text-accent transition-colors py-2 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-accent"
            >
              <span>Talk with our team</span>
            </button>
          </div>
        </div>

        <aside aria-label="How we help you find a property" class="border border-white/25 bg-primary/80 p-6 backdrop-blur-sm sm:p-7 lg:col-span-5">
          <p class="text-[10px] font-semibold uppercase tracking-[0.2em] text-accent">A clearer way to move</p>
          <h2 class="mt-3 font-display text-2xl font-semibold tracking-tight text-white sm:text-3xl">From first search to front door.</h2>
          <div class="mt-5 divide-y divide-white/15 border-y border-white/15">
            <div class="flex gap-4 py-4">
              <span class="text-xs font-semibold tabular-nums text-accent">01</span>
              <div>
                <h3 class="text-sm font-semibold text-white">Explore with purpose</h3>
                <p class="mt-1 text-sm leading-relaxed text-slate-100">Find available homes by location, price, and the features you need.</p>
              </div>
            </div>
            <div class="flex gap-4 py-4">
              <span class="text-xs font-semibold tabular-nums text-accent">02</span>
              <div>
                <h3 class="text-sm font-semibold text-white">Choose your next step</h3>
                <p class="mt-1 text-sm leading-relaxed text-slate-100">Browse options to buy or rent, then arrange a conversation when you are ready.</p>
              </div>
            </div>
          </div>
          <a href="#discover" class="editorial-link mt-4 min-h-11 text-xs font-semibold uppercase tracking-[0.12em] text-white transition-colors hover:text-accent">
            <span>See the collection</span>
            <span aria-hidden="true">&rarr;</span>
          </a>
        </aside>

        </div>
        <div class="mt-10 flex flex-wrap items-center gap-x-8 gap-y-3 border-t border-white/20 pt-4 text-[10px] font-medium uppercase tracking-[0.16em] text-slate-300 sm:mt-12 sm:text-[11px]">
          <span>Homes for sale</span>
          <span class="hidden h-1 w-1 rounded-full bg-accent sm:block"></span>
          <span>Homes for rent</span>
          <span class="hidden h-1 w-1 rounded-full bg-accent sm:block"></span>
          <span>Personal guidance</span>
        </div>

        <!-- Minimal Architectural Datum Line -->
        <div class="hidden mt-14 pt-5 border-t border-white/15 flex flex-wrap items-center justify-between gap-4 text-[11px] uppercase tracking-[0.16em] text-slate-300/80 tabular-nums-strict">
          <span>Selected Works ┬╖ Acquisition &amp; Lease</span>
          <span class="text-accent">EL.01 ΓÇö EL.06</span>
        </div>
      </div>
    </section>

    <section id="properties" aria-label="Property Search and Filters" class="relative z-20 mx-auto -mt-7 w-full max-w-[1360px] px-4 sm:px-8">
      <form id="catalogFilters" method="GET" action="{{ route('home') }}" class="space-y-4 rounded-2xl border border-[#E4E4E7] bg-white p-4 shadow-card sm:p-6">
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
            <a href="{{ route('home') }}#properties" class="inline-flex h-11 items-center whitespace-nowrap rounded-xl border border-[#E4E4E7] bg-white px-4 text-[13px] font-medium text-[#52525B] transition-colors hover:border-[#111111] hover:bg-[#FAFAFA] hover:text-[#09090B]">Reset Filters</a>
          </div>
        </div>
      </form>
    </section>

    <!-- =====================================================================
         3. MINIMALIST ASYMMETRIC ARCHITECTURAL PORTFOLIO ("DISCOVER PROPERTIES")
         Equal-height grid plates, uniform 16:10 framing, aligned footers, and
         interactive Buy/Rent + typology filtering.
    ====================================================================== -->
    <section id="discover" class="arch-container arch-section-pad">
      <!-- Section Header -->
      <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-6 pb-8 border-b border-hairline">
        <div class="space-y-3 max-w-2xl min-w-0">
          <div class="flex items-center gap-3 text-[11px] font-semibold uppercase tracking-[0.18em] text-accent">
            <span class="w-5 h-[1px] bg-accent"></span>
            <span>Discover Properties</span>
          </div>
          <h2 class="font-display text-3xl sm:text-4xl lg:text-[2.75rem] font-semibold tracking-[-0.025em] leading-[1.1] text-primary">
            Architectural Portfolio
          </h2>
        </div>
        <p class="text-sm sm:text-base text-muted max-w-md leading-[1.7] min-w-0">
          Individual residences examined by spatial clarity, material permanence, and site dialogue.
        </p>
      </div>

      <!-- Interactive Filter Bar & Equal-Height Catalog Grid -->
      <div class="mt-10 pt-6 border-t border-hairline">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-6">
          <!-- Mode Tabs: All / Buy / Rent -->
          <div class="inline-flex items-center bg-surface border border-hairline p-0.5 rounded-none self-start" role="tablist" aria-label="Listing Tenure Filter">
            <button
              type="button"
              role="tab"
              aria-selected="true"
              data-tenure-filter="ALL"
              class="tenure-btn inline-flex min-h-11 items-center px-4 py-2 text-[11px] font-semibold uppercase tracking-[0.12em] rounded-none bg-primary text-white transition-colors"
            >
              All
            </button>
            <button
              type="button"
              role="tab"
              aria-selected="false"
              data-tenure-filter="BUY"
              class="tenure-btn inline-flex min-h-11 items-center px-4 py-2 text-[11px] font-semibold uppercase tracking-[0.12em] rounded-none text-secondary hover:text-primary transition-colors"
            >
              Buy
            </button>
            <button
              type="button"
              role="tab"
              aria-selected="false"
              data-tenure-filter="RENT"
              class="tenure-btn inline-flex min-h-11 items-center px-4 py-2 text-[11px] font-semibold uppercase tracking-[0.12em] rounded-none text-secondary hover:text-primary transition-colors"
            >
              Rent
            </button>
          </div>

          <!-- Typology Filter & Active Count -->
          <div class="flex flex-wrap items-center gap-4">
            <label for="regionFilterSelect" class="text-[11px] uppercase tracking-[0.12em] text-muted">
              Typology
            </label>
            <select
              id="regionFilterSelect"
              class="min-h-11 bg-surface border border-hairline text-primary text-xs font-medium uppercase tracking-[0.08em] px-4 py-2.5 rounded-none focus:outline-none focus:border-primary"
            >
              <option value="ALL">All Typologies</option>
              @foreach ($typologies as $typology)
                <option value="{{ $typology }}">{{ $typology }}</option>
              @endforeach
            </select>

            <div class="flex items-center gap-3">
              <span id="catalogCountBadge" class="text-xs text-muted tabular-nums-strict">
                {{ $catalogCards->count() }} {{ $catalogCards->count() === 1 ? 'property' : 'properties' }}
              </span>
              <button
                type="button"
                id="resetFiltersBtn"
                class="inline-flex min-h-11 items-center text-[11px] font-semibold uppercase tracking-[0.12em] text-muted hover:text-primary transition-colors"
              >
                Reset filters
              </button>
            </div>
          </div>
        </div>

        <!-- Equal-Height 2-Column Editorial Catalog Grid -->
        <div id="propertiesCatalogGrid" class="arch-portfolio-grid">
          @foreach ($catalogCards as $catalogIndex => $property)
            @php
              $catalogImage = $property['image'] ?? $property['images'][0] ?? null;
            @endphp
            <article
              class="arch-card"
              data-catalog-card
              data-purposes="{{ implode(',', $property['purposes']) }}"
              data-typology="{{ $property['category'] ?? '' }}"
            >
              <div class="arch-photo-frame relative" data-image-frame>
                @if ($property['is_featured'])
                  <span class="absolute left-4 top-4 z-20 bg-accent px-3 py-1.5 text-[10px] font-semibold uppercase tracking-[0.14em] text-white">Featured</span>
                @endif
                <div data-image-loading hidden class="absolute inset-0 z-10 flex items-center justify-center bg-secondary text-xs uppercase tracking-widest text-slate-300" role="status">
                  Loading image
                </div>
                @if ($catalogImage)
                  <img
                    src="{{ $catalogImage['url'] }}"
                    alt="{{ $catalogImage['alt'] }}"
                    loading="lazy"
                    decoding="async"
                    data-property-image
                  />
                  <div data-image-fallback hidden class="arch-fallback-art flex flex-col items-center justify-center gap-3 px-4 text-center text-xs uppercase tracking-widest" role="status">
                    <svg aria-hidden="true" class="h-8 w-8" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.25">
                      <path d="M3 21h18M5 21V8l7-5 7 5v13M9 21v-6h6v6M8 10h.01M16 10h.01" stroke-linecap="round" stroke-linejoin="round" />
                    </svg>
                    <span>Property image unavailable</span>
                  </div>
                @else
                  <div data-image-fallback class="arch-fallback-art flex flex-col items-center justify-center gap-3 px-4 text-center text-xs uppercase tracking-widest" role="status">
                    <svg aria-hidden="true" class="h-8 w-8" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.25">
                      <path d="M3 21h18M5 21V8l7-5 7 5v13M9 21v-6h6v6M8 10h.01M16 10h.01" stroke-linecap="round" stroke-linejoin="round" />
                    </svg>
                    <span>No property image available</span>
                  </div>
                @endif
              </div>
              <div class="arch-card-body space-y-4">
                <div class="space-y-2">
                  <div class="flex items-center justify-between gap-4 text-[11px] font-medium uppercase tracking-[0.14em] text-muted">
                    <span class="min-w-0 max-w-[58%] truncate" title="{{ $propertyLocation($property) }}">{{ $propertyLocation($property) }}</span>
                    <span class="min-w-0 max-w-[42%] truncate text-right" title="{{ $property['category'] ?: 'Residence' }}">{{ $property['category'] ?: 'Residence' }}</span>
                  </div>
                  <h3 class="font-display text-xl font-semibold tracking-[-0.02em] text-primary sm:text-2xl">
                    {{ $property['title'] }}
                  </h3>
                </div>

                <div class="space-y-3">
                  <div class="flex flex-wrap items-baseline gap-x-6 gap-y-3">
                    @foreach ($property['listings'] as $listing)
                      <div
                        data-listing-purpose="{{ strtolower($listing['purpose']) }}"
                        class="flex min-w-0 flex-wrap items-baseline gap-x-2 gap-y-1"
                      >
                        <span class="rounded-sm border border-hairline px-1.5 py-0.5 text-[9px] font-semibold uppercase tracking-[0.12em] text-muted">{{ $purposeLabel($listing['purpose']) }}</span>
                        <span class="font-display text-lg font-semibold tabular-nums-strict text-primary">
                          {{ $listing['currency'] }} {{ $formatPropertyNumber($listing['price']) }}
                        </span>
                      </div>
                    @endforeach
                  </div>

                  @if ($property['land_area'] !== null || $property['floor_area'] !== null || $property['bedrooms'] !== null || $property['bathrooms'] !== null)
                    <div class="flex flex-wrap items-center gap-x-4 gap-y-2 border-t border-hairline/70 pt-3 text-xs text-muted tabular-nums-strict">
                      @if ($property['land_area'] !== null)
                        <span><strong class="font-semibold text-primary">Land Area</strong> {{ $formatPropertyNumber($property['land_area']) }} {{ $formatAreaUnit($property['land_area_unit']) }}</span>
                      @endif
                      @if ($property['floor_area'] !== null)
                        <span><strong class="font-semibold text-primary">Floor Area</strong> {{ $formatPropertyNumber($property['floor_area']) }} {{ $formatAreaUnit($property['floor_area_unit']) }}</span>
                      @endif
                      @if ($property['bedrooms'] !== null)
                        <span><strong class="font-semibold text-primary">{{ $property['bedrooms'] }}</strong> {{ (int) $property['bedrooms'] === 1 ? 'bedroom' : 'bedrooms' }}</span>
                      @endif
                      @if ($property['bathrooms'] !== null)
                        <span><strong class="font-semibold text-primary">{{ $formatPropertyNumber($property['bathrooms']) }}</strong> {{ (float) $property['bathrooms'] === 1.0 ? 'bathroom' : 'bathrooms' }}</span>
                      @endif
                    </div>
                  @endif
                </div>

                <div class="arch-card-footer">
                  <a
                    href="{{ route('role.properties.show', ['roleSlug' => 'customer', 'property' => $property['property_id']]) }}"
                    class="ml-auto inline-flex min-h-11 items-center gap-1.5 border-b border-primary pb-0.5 text-xs font-semibold uppercase tracking-[0.12em] text-primary transition-colors hover:border-accent hover:text-accent"
                  >
                    <span>View Details</span>
                    <span aria-hidden="true">&rarr;</span>
                  </a>
                </div>
              </div>
            </article>
          @endforeach

          <div id="catalogEmptyState" @if ($catalogCards->isNotEmpty()) hidden @endif class="col-span-1 md:col-span-2 bg-surface border border-hairline p-8 sm:p-10 text-center space-y-4" role="status" aria-live="polite">
            <p id="catalogEmptyMessage" class="font-display text-lg font-medium text-primary">
              @if ($hasActiveSearchFilters)
                No properties match your search criteria.
              @else
                No eligible properties are currently available.
              @endif
            </p>
          </div>
        </div>
      </div>
    </section>

    <!-- =====================================================================
         4. CONCISE ARCHITECTURAL CURATION SECTION ("ABOUT US")
         Quiet Swiss two-column essay and restrained structural benchmarks.
    ====================================================================== -->
    <section id="about" class="bg-surface border-y border-hairline arch-section-pad">
      <div class="arch-container">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-12 items-start">
          <!-- Left Column: Concise Architectural Philosophy (7 cols) -->
          <div class="lg:col-span-7 space-y-5 min-w-0">
            <div class="flex items-center gap-3 text-[11px] font-semibold uppercase tracking-[0.18em] text-accent">
              <span class="w-5 h-[1px] bg-accent"></span>
              <span>About Us ┬╖ Curation</span>
            </div>

            <h2 class="font-display text-3xl sm:text-4xl font-semibold tracking-[-0.025em] leading-[1.14] text-primary max-w-xl">
              Architecture judged by proportion, light, and restraint.
            </h2>

            <div class="space-y-3 text-sm sm:text-base text-secondary/90 leading-[1.78] max-w-2xl">
              <p>
                {{ $agencyName }} presents residences with the rigor of an architectural monograph. We focus on structural clarity, natural daylight, acoustic stillness, and authentic materials that age with dignity.
              </p>
              <p>
                Each property is vetted prior to inclusion, pairing private collectors, architects, and discerning tenants through discreet representation.
              </p>
            </div>

            <div class="pt-3 flex flex-wrap items-center gap-6">
              <button
                type="button"
                id="aboutListPropertyBtn"
                class="inline-flex items-center justify-center px-6 py-3 bg-primary text-white text-xs font-semibold uppercase tracking-[0.12em] rounded-none hover:bg-secondary transition-colors"
              >
                List Your Property
              </button>
              <a
                href="#contact"
                class="editorial-link text-xs font-semibold uppercase tracking-[0.12em] text-primary hover:text-accent transition-colors"
              >
                <span>Advisory Desk</span>
                <span aria-hidden="true">ΓåÆ</span>
              </a>
            </div>
          </div>

          <!-- Right Column: Clean Swiss Typographic Grid (5 cols) -->
          <div class="lg:col-span-5 min-w-0 border-t lg:border-t-0 lg:border-l border-hairline pt-8 lg:pt-0 lg:pl-10">
            <dl class="grid grid-cols-2 gap-x-6 gap-y-8 tabular-nums-strict">
              <div class="border-l border-accent pl-4">
                <dt class="text-[11px] uppercase tracking-[0.14em] text-muted">Advised Volume</dt>
                <dd class="font-display text-2xl sm:text-3xl font-semibold text-primary mt-1">$2.4B+</dd>
              </div>

              <div class="border-l border-hairline pl-4">
                <dt class="text-[11px] uppercase tracking-[0.14em] text-muted">Selected Share</dt>
                <dd class="font-display text-2xl sm:text-3xl font-semibold text-primary mt-1">14%</dd>
              </div>

              <div class="border-l border-hairline pl-4">
                <dt class="text-[11px] uppercase tracking-[0.14em] text-muted">Studios</dt>
                <dd class="font-display text-2xl sm:text-3xl font-semibold text-primary mt-1">06</dd>
              </div>

              <div class="border-l border-accent pl-4">
                <dt class="text-[11px] uppercase tracking-[0.14em] text-muted">Off-Market</dt>
                <dd class="font-display text-2xl sm:text-3xl font-semibold text-primary mt-1">38%</dd>
              </div>
            </dl>

            <p class="mt-8 pt-5 border-t border-hairline text-xs text-muted leading-relaxed">
              Stone, timber, lime, and daylightΓÇöevaluated without decorative excess.
            </p>
          </div>
        </div>
      </div>
    </section>

    <!-- =====================================================================
         5. STREAMLINED PRIVATE ADVISORY & CONTACT / FOOTER
    ====================================================================== -->
    <footer id="contact" class="bg-primary text-white arch-section-pad pb-12">
      <div class="arch-container">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 pb-12 border-b border-white/15">
          <!-- Left Column: Direct Private Inquiry (6 cols) -->
          <div class="lg:col-span-6 space-y-5 min-w-0">
            <div class="flex items-center gap-3">
              <span class="w-5 h-[1px] bg-accent"></span>
              <span class="text-[11px] font-semibold uppercase tracking-[0.18em] text-accent">
                Contact ┬╖ Private Advisory
              </span>
            </div>

            <h2 class="font-display text-2xl sm:text-3xl font-semibold tracking-[-0.02em] leading-snug max-w-lg">
              Private inquiries for acquisition, lease, or architectural representation.
            </h2>

            <form id="footerContactForm" class="space-y-4 max-w-lg pt-1">
              <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                  <label for="contactName" class="block text-[11px] uppercase tracking-[0.12em] text-slate-300 mb-1.5">
                    Name
                  </label>
                  <input
                    type="text"
                    id="contactName"
                    required
                    placeholder="Clara Lindholm"
                    class="w-full bg-secondary/70 border border-white/15 focus:border-accent text-white placeholder-slate-400 text-sm px-3.5 py-2.5 rounded-none focus:outline-none"
                  />
                </div>
                <div>
                  <label for="contactEmail" class="block text-[11px] uppercase tracking-[0.12em] text-slate-300 mb-1.5">
                    Email
                  </label>
                  <input
                    type="email"
                    id="contactEmail"
                    required
                    placeholder="clara@studio-nord.se"
                    class="w-full bg-secondary/70 border border-white/15 focus:border-accent text-white placeholder-slate-400 text-sm px-3.5 py-2.5 rounded-none focus:outline-none"
                  />
                </div>
              </div>

              <div>
                <label for="contactBrief" class="block text-[11px] uppercase tracking-[0.12em] text-slate-300 mb-1.5">
                  Brief
                </label>
                <textarea
                  id="contactBrief"
                  rows="3"
                  required
                  placeholder="Location, preferred tenure, or viewing notes..."
                  class="w-full bg-secondary/70 border border-white/15 focus:border-accent text-white placeholder-slate-400 text-sm px-3.5 py-2.5 rounded-none focus:outline-none"
                ></textarea>
              </div>

              <div class="flex flex-wrap items-center justify-between gap-4 pt-1">
                <button
                  type="submit"
                  class="px-6 py-3 bg-white text-primary hover:bg-canvas text-xs font-semibold uppercase tracking-[0.12em] rounded-none transition-colors"
                >
                  Send Inquiry
                </button>
                <span id="footerFormStatus" class="text-xs text-accent font-medium" role="status"></span>
              </div>
            </form>
          </div>

          @php
            $agencyEmail = $agencySetting?->email;
            $agencyPhone = $agencySetting?->phone;
            $agencyPhoneLink = filled($agencyPhone)
                ? preg_replace('/[\s().-]/', '', $agencyPhone)
                : null;
            $agencyAddress = $agencySetting?->address;
            $agencyAddressParts = array_filter([
                $agencyAddress?->address_line,
                $agencyAddress?->house_number ? 'No. '.$agencyAddress->house_number : null,
                $agencyAddress?->ward?->name,
                $agencyAddress?->ward?->township?->name,
                $agencyAddress?->ward?->township?->district?->name,
                $agencyAddress?->ward?->township?->district?->stateRegion?->name,
                $agencyAddress?->ward?->township?->district?->stateRegion?->country?->name,
            ]);
          @endphp

          @if (filled($agencyEmail) || filled($agencyPhone) || $agencyAddressParts !== [])
            <div class="mt-6 space-y-3 border-t border-white/15 pt-4 text-sm text-slate-300">
              @if (filled($agencyEmail))
                <div>
                  <span class="mr-2 text-[11px] font-semibold uppercase tracking-[0.12em] text-accent">Email</span>
                  <a href="mailto:{{ $agencyEmail }}" class="transition-colors hover:text-white">{{ $agencyEmail }}</a>
                </div>
              @endif

              @if (filled($agencyPhone))
                <div>
                  <span class="mr-2 text-[11px] font-semibold uppercase tracking-[0.12em] text-accent">Phone</span>
                  <a href="tel:{{ $agencyPhoneLink }}" class="transition-colors hover:text-white">{{ $agencyPhone }}</a>
                </div>
              @endif

              @if ($agencyAddressParts !== [])
                <address class="not-italic">
                  <span class="block text-[11px] font-semibold uppercase tracking-[0.12em] text-accent">Registered address</span>
                  <span>{{ implode(', ', $agencyAddressParts) }}</span>
                </address>
              @endif
            </div>
          @endif

          <!-- Right Column: Desks & Streamlined Workflows (6 cols) -->
          <div class="lg:col-span-6 grid grid-cols-1 sm:grid-cols-2 gap-8 lg:pl-10">
            <div class="space-y-3">
              <h3 class="text-[11px] font-semibold uppercase tracking-[0.16em] text-accent">
                Studios
              </h3>
              <ul class="space-y-3 text-sm text-slate-300">
                <li>
                  <div class="font-medium text-white">Zurich</div>
                  <div class="text-xs text-slate-400 mt-0.5">Talstrasse 82 ┬╖ +41 44 580 24 90</div>
                </li>
                <li>
                  <div class="font-medium text-white">New York</div>
                  <div class="text-xs text-slate-400 mt-0.5">458 Broome St ┬╖ +1 212 555 0194</div>
                </li>
                <li>
                  <div class="font-medium text-white">Kyoto</div>
                  <div class="text-xs text-slate-400 mt-0.5">Nakagyo Ward ┬╖ +81 75 555 0148</div>
                </li>
              </ul>
            </div>

            <div class="space-y-3">
              <h3 class="text-[11px] font-semibold uppercase tracking-[0.16em] text-accent">
                Portal &amp; Mandates
              </h3>
              <div class="flex flex-col space-y-3 pt-0.5">
                <a
                  href="{{ auth()->check() ? route('profile.edit') : route('login') }}"
                  id="footerSignInBtn"
                  class="block w-full text-left px-4 py-3 bg-secondary/70 border border-white/15 hover:border-accent text-xs font-medium uppercase tracking-[0.1em] rounded-none transition-colors"
                >
                  {{ auth()->check() ? 'My Account' : 'Sign In' }} ΓåÆ
                </a>
                <button
                  type="button"
                  id="footerListPropertyBtn"
                  class="w-full text-left px-4 py-3 bg-secondary/70 border border-white/15 hover:border-accent text-xs font-medium uppercase tracking-[0.1em] rounded-none transition-colors"
                >
                  List Your Property ΓåÆ
                </button>
              </div>
            </div>
          </div>
        </div>

        <!-- Bottom Legal & Copyright Strip -->
        <div class="pt-6 flex flex-col sm:flex-row items-center justify-between gap-4 text-xs text-slate-400">
          <div class="flex items-center gap-3">
            <span class="font-display font-semibold tracking-[0.2em] text-white uppercase">{{ $agencyName }}</span>
            <span>┬╖</span>
            <span>Architectural Real Estate</span>
          </div>
          <div>
            &copy; <span id="currentYear">2026</span> {{ $agencyName }}. All rights reserved.
          </div>
        </div>
      </div>
    </footer>
  </main>

  <!-- =====================================================================
       INTERACTIVE MODAL SYSTEM
       Property Dossier, Sign In, List Your Property, Private Consultation
  ====================================================================== -->
  <div
    id="modalBackdrop"
    class="fixed inset-0 z-50 hidden bg-primary/75 backdrop-blur-[2px] flex items-center justify-center p-4 sm:p-6"
    role="dialog"
    aria-modal="true"
    aria-labelledby="modalTitle"
  >
    <div
      id="modalPanel"
      class="bg-surface text-primary border border-hairline rounded-none w-full max-w-3xl max-h-[90vh] overflow-y-auto arch-scroll"
    >
      <!-- Modal Header -->
      <div class="sticky top-0 z-10 bg-surface border-b border-hairline px-6 py-4 flex items-center justify-between gap-4">
        <div>
          <span id="modalEyebrow" class="text-[11px] font-semibold uppercase tracking-[0.16em] text-accent block">
            Dossier
          </span>
          <h3 id="modalTitle" class="font-display text-xl font-semibold tracking-[-0.015em] text-primary">
            Property Details
          </h3>
        </div>
        <button
          type="button"
          id="closeModalBtn"
          aria-label="Close modal"
          class="min-h-11 min-w-11 p-2 text-muted hover:text-primary border border-hairline hover:border-primary rounded-none transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-accent"
        >
          <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24">
            <path stroke-linecap="square" d="M6 6l12 12M18 6L6 18" />
          </svg>
        </button>
      </div>

      <!-- Dynamic Modal Body -->
      <div id="modalBody" class="p-6 sm:p-8">
        <!-- Populated by JavaScript -->
      </div>
    </div>
  </div>

  <!-- =====================================================================
       APPLICATION JAVASCRIPT: Data, Filtering, Scroll Header, Dossiers & Forms
  ====================================================================== -->
  <script>
    (function () {
      'use strict';

      const CATALOG_PROPERTIES = {{ \Illuminate\Support\Js::from($catalogCards) }};
      const HAS_ACTIVE_SEARCH_FILTERS = {{ \Illuminate\Support\Js::from($hasActiveSearchFilters) }};
      const HOMEPAGE_RESET_URL = {{ \Illuminate\Support\Js::from(route('home').'#properties') }};

      // Application state
      const state = {
        tenure: 'ALL',
        typology: 'ALL',
      };

      // DOM References
      const regionFilterSelect = document.getElementById('regionFilterSelect');
      const catalogCountBadge = document.getElementById('catalogCountBadge');
      const tenureButtons = document.querySelectorAll('.tenure-btn');
      const catalogCards = Array.from(document.querySelectorAll('[data-catalog-card]'));
      const catalogEmptyState = document.getElementById('catalogEmptyState');
      const resetFiltersBtn = document.getElementById('resetFiltersBtn');

      // Modal DOM References
      const modalBackdrop = document.getElementById('modalBackdrop');
      const modalPanel = document.getElementById('modalPanel');
      const modalEyebrow = document.getElementById('modalEyebrow');
      const modalTitle = document.getElementById('modalTitle');
      const modalBody = document.getElementById('modalBody');
      const closeModalBtn = document.getElementById('closeModalBtn');
      let modalReturnFocus = null;

      // Set current copyright year safely
      const yearEl = document.getElementById('currentYear');
      if (yearEl) {
        yearEl.textContent = String(new Date().getFullYear());
      }

      window.addEventListener('estate-luxe:navigate-filter', (event) => {
        const filter = event.detail && event.detail.filter;
        if (filter) {
          applyTenureFilter(filter);
        }
      });

      // -----------------------------------------------------------------------
      // Portfolio filtering and image loading states
      // -----------------------------------------------------------------------
      function applyTenureFilter(newTenure) {
        if (!['ALL', 'BUY', 'RENT'].includes(newTenure)) {
          return;
        }

        state.tenure = newTenure;
        tenureButtons.forEach((btn) => {
          const active = btn.getAttribute('data-tenure-filter') === newTenure;
          btn.setAttribute('aria-selected', String(active));
          if (active) {
            btn.classList.add('bg-primary', 'text-white');
            btn.classList.remove('text-secondary', 'hover:text-primary');
          } else {
            btn.classList.remove('bg-primary', 'text-white');
            btn.classList.add('text-secondary', 'hover:text-primary');
          }
        });
        renderCatalog();
      }

      tenureButtons.forEach((btn) => {
        btn.addEventListener('click', () => {
          applyTenureFilter(btn.getAttribute('data-tenure-filter'));
        });
      });

      regionFilterSelect.addEventListener('change', (e) => {
        state.typology = e.target.value || 'ALL';
        renderCatalog();
      });

      function renderCatalog() {
        let visibleCount = 0;

        catalogCards.forEach((card) => {
          const purposes = (card.dataset.purposes || '').split(',').filter(Boolean);
          const purposeFilter = state.tenure === 'BUY' ? 'sale' : state.tenure === 'RENT' ? 'rent' : null;
          const typology = card.dataset.typology || '';
          const matchesTenure = purposeFilter === null || purposes.includes(purposeFilter);
          const matchesTypology = state.typology === 'ALL' || typology === state.typology;
          const visible = matchesTenure && matchesTypology;

          card.querySelectorAll('[data-listing-purpose]').forEach((listing) => {
            const listingVisible = purposeFilter === null
              || listing.dataset.listingPurpose === purposeFilter;

            listing.hidden = !listingVisible;
            listing.style.display = listingVisible ? '' : 'none';
          });

          card.hidden = !visible;
          card.style.display = visible ? '' : 'none';
          if (visible) {
            visibleCount += 1;
          }
        });

        catalogCountBadge.textContent = `${visibleCount} ${visibleCount === 1 ? 'property' : 'properties'}`;
        catalogEmptyState.hidden = visibleCount > 0;
        document.getElementById('catalogEmptyMessage').textContent = catalogCards.length === 0
          ? (HAS_ACTIVE_SEARCH_FILTERS
            ? 'No properties match your search criteria.'
            : 'No eligible properties are currently available.')
          : 'No properties match this filter.';
      }

      resetFiltersBtn.addEventListener('click', () => {
        window.location.assign(HOMEPAGE_RESET_URL);
      });

      function configurePropertyImage(image) {
        const frame = image.closest('[data-image-frame]');
        const loading = frame?.querySelector('[data-image-loading]');
        const fallback = frame?.querySelector('[data-image-fallback]');

        const showFallback = () => {
          image.hidden = true;
          image.classList.remove('invisible');
          if (loading) loading.hidden = true;
          if (fallback) fallback.hidden = false;
        };
        const showImage = () => {
          image.hidden = false;
          image.classList.remove('invisible');
          if (loading) loading.hidden = true;
        };

        if (image.complete) {
          if (image.naturalWidth === 0) {
            showFallback();
          } else {
            showImage();
          }
          return;
        }

        image.classList.add('invisible');
        if (loading) loading.hidden = false;
        image.addEventListener('load', showImage, { once: true });
        image.addEventListener('error', showFallback, { once: true });
      }

      function configurePropertyImages(container) {
        container.querySelectorAll('[data-property-image]').forEach(configurePropertyImage);
      }

      configurePropertyImages(document);

      // -----------------------------------------------------------------------
      // Modal Management (Dossier, Viewing Request, Sign In, List Property)
      // -----------------------------------------------------------------------
      function openModal({ eyebrow, title, htmlContent, content }) {
        modalReturnFocus = document.activeElement instanceof HTMLElement
          ? document.activeElement
          : null;
        modalEyebrow.textContent = eyebrow || @json($agencyName);
        modalTitle.textContent = title || '';
        modalBody.replaceChildren();
        if (content instanceof Node) {
          modalBody.append(content);
        } else if (htmlContent) {
          modalBody.innerHTML = htmlContent;
        }
        modalBackdrop.classList.remove('hidden');
        document.body.classList.add('overflow-hidden');
        closeModalBtn.focus();
      }

      function closeModal() {
        modalBackdrop.classList.add('hidden');
        document.body.classList.remove('overflow-hidden');
        modalBody.replaceChildren();

        if (modalReturnFocus?.isConnected) {
          modalReturnFocus.focus();
        }
        modalReturnFocus = null;
      }

      closeModalBtn.addEventListener('click', closeModal);

      modalBackdrop.addEventListener('click', (e) => {
        if (e.target === modalBackdrop) {
          closeModal();
        }
      });

      document.addEventListener('keydown', (e) => {
        if (modalBackdrop.classList.contains('hidden')) {
          return;
        }

        if (e.key === 'Escape') {
          closeModal();
          return;
        }

        if (e.key === 'Tab') {
          const focusableElements = Array.from(modalPanel.querySelectorAll(
            'a[href], button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])'
          )).filter((element) => element.getClientRects().length > 0);
          const firstElement = focusableElements[0];
          const lastElement = focusableElements[focusableElements.length - 1];

          if (!firstElement) {
            e.preventDefault();
            closeModalBtn.focus();
          } else if (
            e.shiftKey
            && (document.activeElement === firstElement || !modalPanel.contains(document.activeElement))
          ) {
            e.preventDefault();
            lastElement.focus();
          } else if (
            !e.shiftKey
            && (document.activeElement === lastElement || !modalPanel.contains(document.activeElement))
          ) {
            e.preventDefault();
            firstElement.focus();
          }
        }
      });

      function makeTextElement(tagName, className, text) {
        const element = document.createElement(tagName);
        element.className = className;
        element.textContent = text;
        return element;
      }

      function makePropertyImageFrame(image, fallbackText) {
        const frame = document.createElement('div');
        frame.className = 'arch-photo-frame relative';
        frame.setAttribute('data-image-frame', '');

        if (!image || !image.url) {
          const fallback = makeTextElement(
            'div',
            'arch-fallback-art bg-secondary flex items-center justify-center text-slate-300 text-xs uppercase tracking-widest',
            fallbackText
          );
          fallback.setAttribute('role', 'status');
          frame.append(fallback);
          return frame;
        }

        const loading = makeTextElement(
          'div',
          'absolute inset-0 z-10 flex items-center justify-center bg-secondary text-xs uppercase tracking-widest text-slate-300',
          'Loading image'
        );
        loading.hidden = true;
        loading.setAttribute('data-image-loading', '');
        loading.setAttribute('role', 'status');

        const img = document.createElement('img');
        img.src = image.url;
        img.alt = image.alt || fallbackText;
        img.loading = 'lazy';
        img.decoding = 'async';
        img.setAttribute('data-property-image', '');

        const fallback = makeTextElement(
          'div',
          'arch-fallback-art bg-secondary flex items-center justify-center text-slate-300 text-xs uppercase tracking-widest',
          'Property image unavailable'
        );
        fallback.hidden = true;
        fallback.setAttribute('data-image-fallback', '');
        fallback.setAttribute('role', 'status');

        frame.append(loading, img, fallback);
        configurePropertyImage(img);

        return frame;
      }

      function formatPropertyValue(value) {
        const numericValue = Number(value);
        return value !== null && value !== '' && Number.isFinite(numericValue)
          ? new Intl.NumberFormat(undefined, { maximumFractionDigits: 2 }).format(numericValue)
          : 'Not specified';
      }

      function formatPropertyArea(value, unit) {
        if (value === null || value === undefined || value === '') {
          return null;
        }

        const unitLabels = {
          sqft: 'sq ft',
          sqm: 'sq m',
          acre: 'acre',
          hectare: 'hectare',
        };

        return `${formatPropertyValue(value)} ${unitLabels[unit] || ''}`.trim();
      }

      function makeDetailCard(label, value) {
        const card = document.createElement('div');
        card.className = 'min-w-0';
        card.append(
          makeTextElement('div', 'text-[10px] uppercase tracking-[0.14em] text-muted', label),
          makeTextElement('div', 'mt-0.5 break-words text-sm font-semibold text-primary', value)
        );
        return card;
      }

      function openPropertyDossier(propertyIndex) {
        const property = CATALOG_PROPERTIES[propertyIndex];

        if (!property) {
          return;
        }

        const location = [property.township, property.district].filter(Boolean).join(', ')
          || 'Location available on request';
        const listings = Array.isArray(property.listings)
          ? property.listings
          : [{
            purpose: property.purpose,
            price: property.price,
            currency: property.currency,
          }];
        const content = document.createElement('div');
        content.className = 'space-y-6';

        const images = Array.isArray(property.images) ? property.images : [];
        const gallery = document.createElement('div');
        gallery.className = images.length > 1
          ? 'grid grid-cols-1 gap-3 sm:grid-cols-2'
          : 'grid grid-cols-1 gap-3';
        if (images.length === 0) {
          gallery.append(makePropertyImageFrame(null, 'No property image available'));
        } else {
          images.forEach((image) => {
            gallery.append(makePropertyImageFrame(image, property.title));
          });
        }
        content.append(gallery);

        const details = document.createElement('div');
        details.className = 'grid grid-cols-2 gap-4 border border-hairline bg-canvas p-4 sm:grid-cols-3';
        const detailCards = [
          makeDetailCard('Type', property.category || 'Residence'),
          makeDetailCard('Location', location),
        ];
        if (property.land_area !== null && property.land_area !== undefined) {
          detailCards.push(makeDetailCard('Land Area', formatPropertyArea(property.land_area, property.land_area_unit)));
        }
        if (property.floor_area !== null && property.floor_area !== undefined) {
          detailCards.push(makeDetailCard('Floor Area', formatPropertyArea(property.floor_area, property.floor_area_unit)));
        }
        detailCards.push(
          makeDetailCard('Bedrooms', formatPropertyValue(property.bedrooms)),
          makeDetailCard('Bathrooms', formatPropertyValue(property.bathrooms))
        );
        details.append(...detailCards);
        content.append(details);

        const listingSection = document.createElement('section');
        listingSection.className = 'space-y-3';
        listingSection.append(
          makeTextElement(
            'h4',
            'text-[11px] font-semibold uppercase tracking-[0.14em] text-primary',
            'Available listings'
          )
        );
        const listingGrid = document.createElement('div');
        listingGrid.className = 'grid grid-cols-1 gap-3 sm:grid-cols-2';
        listings.forEach((listing) => {
          const purpose = String(listing.purpose || '').toLowerCase();
          const label = purpose === 'sale' ? 'For sale' : purpose === 'rent' ? 'For rent' : purpose;
          const listingCard = document.createElement('div');
          listingCard.className = 'border border-hairline bg-surface p-4';
          listingCard.append(
            makeTextElement('div', 'text-[10px] uppercase tracking-[0.14em] text-muted', label),
            makeTextElement(
              'div',
              'mt-1 text-sm font-semibold text-primary tabular-nums-strict',
              `${listing.currency} ${formatPropertyValue(listing.price)}`
            )
          );
          listingGrid.append(listingCard);
        });
        listingSection.append(listingGrid);
        content.append(listingSection);

        const viewingForm = document.createElement('form');
        viewingForm.id = 'viewingRequestForm';
        viewingForm.className = 'space-y-4 border-t border-hairline pt-5';
        viewingForm.append(
          makeTextElement(
            'h4',
            'text-[11px] font-semibold uppercase tracking-[0.14em] text-accent',
            'Request Private Viewing'
          )
        );

        const fields = document.createElement('div');
        fields.className = 'grid grid-cols-1 gap-4 sm:grid-cols-2';
        [['viewerName', 'Name', 'text'], ['viewerEmail', 'Email', 'email']].forEach(([id, label, type]) => {
          const field = document.createElement('div');
          const fieldLabel = makeTextElement('label', 'mb-1 block text-xs text-muted', label);
          fieldLabel.htmlFor = id;
          const input = document.createElement('input');
          input.id = id;
          input.name = id;
          input.type = type;
          input.required = true;
          input.className = 'w-full border border-hairline bg-canvas px-3 py-2 text-sm focus:border-primary focus:outline-none';
          field.append(fieldLabel, input);
          fields.append(field);
        });
        viewingForm.append(fields);

        const formActions = document.createElement('div');
        formActions.className = 'flex flex-wrap items-center justify-between gap-3';
        const submitButton = makeTextElement(
          'button',
          'rounded-none bg-primary px-5 py-2.5 text-xs font-semibold uppercase tracking-[0.12em] text-white transition-colors hover:bg-secondary',
          'Request Viewing'
        );
        submitButton.type = 'submit';
        const viewingStatus = document.createElement('span');
        viewingStatus.id = 'viewingConfirmation';
        viewingStatus.className = 'text-xs font-medium text-accent';
        viewingStatus.setAttribute('role', 'status');
        formActions.append(submitButton, viewingStatus);
        viewingForm.append(formActions);

        viewingForm.addEventListener('submit', (event) => {
          event.preventDefault();
          viewingStatus.textContent = `Viewing request logged for ${property.title}.`;
          viewingForm.reset();
        });
        content.append(viewingForm);

        openModal({
          eyebrow: `Property Dossier ┬╖ ${property.category || 'Residence'}`,
          title: `${property.title} ΓÇö ${location}`,
          content,
        });
      }

      function bindPropertyDossierTriggers() {
        document.querySelectorAll('[data-open-dossier]').forEach((button) => {
          button.addEventListener('click', () => {
            openPropertyDossier(Number(button.getAttribute('data-property-index')));
          });
        });
      }

      // Open List Your Property Modal
      function openListPropertyModal() {
        openModal({
          eyebrow: 'Mandate Submission',
          title: 'List Your Property',
          htmlContent: `
            <form id="listPropertyForm" class="space-y-4">
              <p class="text-sm text-muted leading-relaxed">
                Submit an architectural residence for sale or lease review.
              </p>
              <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                  <label for="propCity" class="block text-xs font-medium uppercase tracking-[0.08em] text-secondary mb-1.5">
                    Location
                  </label>
                  <input
                    type="text"
                    id="propCity"
                    required
                    placeholder="Lugano, Switzerland"
                    class="w-full bg-canvas border border-hairline focus:border-primary px-3.5 py-2.5 text-sm rounded-none focus:outline-none"
                  />
                </div>
                <div>
                  <label for="propMandateType" class="block text-xs font-medium uppercase tracking-[0.08em] text-secondary mb-1.5">
                    Tenure
                  </label>
                  <select
                    id="propMandateType"
                    class="w-full bg-canvas border border-hairline focus:border-primary px-3.5 py-2.5 text-sm rounded-none focus:outline-none"
                  >
                    <option value="Sale">Buy / Sale</option>
                    <option value="Lease">Rent / Lease</option>
                    <option value="Off-Market">Off-Market</option>
                  </select>
                </div>
              </div>
              <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                  <label for="propArchitect" class="block text-xs font-medium uppercase tracking-[0.08em] text-secondary mb-1.5">
                    Architect
                  </label>
                  <input
                    type="text"
                    id="propArchitect"
                    placeholder="Studio Gigon / Guyer"
                    class="w-full bg-canvas border border-hairline focus:border-primary px-3.5 py-2.5 text-sm rounded-none focus:outline-none"
                  />
                </div>
                <div>
                  <label for="ownerContact" class="block text-xs font-medium uppercase tracking-[0.08em] text-secondary mb-1.5">
                    Contact Email
                  </label>
                  <input
                    type="email"
                    id="ownerContact"
                    required
                    placeholder="owner@residence.ch"
                    class="w-full bg-canvas border border-hairline focus:border-primary px-3.5 py-2.5 text-sm rounded-none focus:outline-none"
                  />
                </div>
              </div>
              <div>
                <label for="propNotes" class="block text-xs font-medium uppercase tracking-[0.08em] text-secondary mb-1.5">
                  Architectural Notes
                </label>
                <textarea
                  id="propNotes"
                  rows="3"
                  required
                  placeholder="Materials, floor area, completion year..."
                  class="w-full bg-canvas border border-hairline focus:border-primary px-3.5 py-2.5 text-sm rounded-none focus:outline-none"
                ></textarea>
              </div>
              <div class="pt-2 flex flex-wrap items-center justify-between gap-3">
                <button
                  type="submit"
                  class="px-6 py-2.5 bg-primary text-white hover:bg-secondary text-xs font-semibold uppercase tracking-[0.12em] rounded-none transition-colors"
                >
                  Submit Property
                </button>
                <span id="listPropertyStatus" class="text-xs font-medium text-accent" role="status"></span>
              </div>
            </form>
          `,
        });

        const listForm = document.getElementById('listPropertyForm');
        if (listForm) {
          listForm.addEventListener('submit', (e) => {
            e.preventDefault();
            document.getElementById('listPropertyStatus').textContent = 'Property submitted for editorial review.';
            listForm.reset();
          });
        }
      }

      // Bind modal trigger buttons
      ['aboutListPropertyBtn', 'footerListPropertyBtn'].forEach((id) => {
        const el = document.getElementById(id);
        if (el) el.addEventListener('click', openListPropertyModal);
      });

      const heroConsultationBtn = document.getElementById('heroConsultationBtn');
      if (heroConsultationBtn) {
        heroConsultationBtn.addEventListener('click', () => {
          openModal({
            eyebrow: 'Private Advisory',
            title: 'Private Consultation',
            htmlContent: `
              <form id="consultationForm" class="space-y-4">
                <p class="text-sm text-muted leading-relaxed">
                  Request a private conversation regarding residential acquisition, lease, or valuation.
                </p>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                  <div>
                    <label for="consultName" class="block text-xs font-medium uppercase tracking-[0.08em] text-secondary mb-1.5">
                      Name
                    </label>
                    <input
                      type="text"
                      id="consultName"
                      required
                      placeholder="Mateo Alverez"
                      class="w-full bg-canvas border border-hairline focus:border-primary px-3.5 py-2.5 text-sm rounded-none focus:outline-none"
                    />
                  </div>
                  <div>
                    <label for="consultEmail" class="block text-xs font-medium uppercase tracking-[0.08em] text-secondary mb-1.5">
                      Email
                    </label>
                    <input
                      type="email"
                      id="consultEmail"
                      required
                      placeholder="mateo@alverez.es"
                      class="w-full bg-canvas border border-hairline focus:border-primary px-3.5 py-2.5 text-sm rounded-none focus:outline-none"
                    />
                  </div>
                </div>
                <div>
                  <label for="consultTopic" class="block text-xs font-medium uppercase tracking-[0.08em] text-secondary mb-1.5">
                    Focus
                  </label>
                  <select
                    id="consultTopic"
                    class="w-full bg-canvas border border-hairline focus:border-primary px-3.5 py-2.5 text-sm rounded-none focus:outline-none"
                  >
                    <option value="Acquisition">Acquisition</option>
                    <option value="Lease">Lease</option>
                    <option value="Valuation">Valuation</option>
                  </select>
                </div>
                <div class="pt-2 flex flex-wrap items-center justify-between gap-3">
                  <button
                    type="submit"
                    class="px-6 py-2.5 bg-primary text-white hover:bg-secondary text-xs font-semibold uppercase tracking-[0.12em] rounded-none transition-colors"
                  >
                    Request Consultation
                  </button>
                  <span id="consultStatus" class="text-xs font-medium text-accent" role="status"></span>
                </div>
              </form>
            `,
          });

          const consultForm = document.getElementById('consultationForm');
          if (consultForm) {
            consultForm.addEventListener('submit', (e) => {
              e.preventDefault();
              document.getElementById('consultStatus').textContent = 'Consultation request received.';
              consultForm.reset();
            });
          }
        });
      }

      // Footer Contact Form handling
      const footerContactForm = document.getElementById('footerContactForm');
      if (footerContactForm) {
        footerContactForm.addEventListener('submit', (e) => {
          e.preventDefault();
          const statusEl = document.getElementById('footerFormStatus');
          statusEl.textContent = 'Inquiry sent to private advisory.';
          footerContactForm.reset();
        });
      }

      // Initial render
      renderCatalog();
      bindPropertyDossierTriggers();
    })();
  </script>
</body>
</html>
