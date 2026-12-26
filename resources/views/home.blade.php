<!DOCTYPE html>
<html lang="en" class="scroll-smooth">
<head>
  <!-- Viewport configuration for responsive layout across mobile, tablet, and desktop -->
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <meta name="csrf-token" content="{{ csrf_token() }}" />
  <title>{{ $documentTitleBrand }} — Contemporary Architectural Real Estate</title>
  <link rel="icon" type="image/webp" href="{{ asset('images/estate_luxe_logo.webp') }}?v=2">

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
            accent: '#C6A15B',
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
      --color-accent: #C6A15B;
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
      padding-block: 40px;
    }

    @media (min-width: 768px) {
      .arch-section-pad {
        padding-block: 56px;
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

    .future-project-card {
      border: 1px solid #E2E8F0;
      transition: border-color 180ms ease, box-shadow 180ms ease, transform 180ms ease;
    }

    .future-project-card:hover {
      border-color: rgba(198, 161, 91, 0.75);
      box-shadow: 0 18px 42px rgba(15, 23, 42, 0.10);
      transform: translateY(-2px);
    }

    .future-project-card__image {
      transition: transform 500ms cubic-bezier(0.22, 1, 0.36, 1);
    }

    .future-project-card:hover .future-project-card__image {
      transform: scale(1.025);
    }

    @media (prefers-reduced-motion: reduce) {
      .future-project-card,
      .future-project-card__image {
        transition: none;
      }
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
      row-gap: 32px;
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

    .arch-portfolio-grid .estate-property-card {
      width: 100%;
      max-width: 360px;
      justify-self: center;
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

    #modalBackdrop.mandate-modal-backdrop {
      background: rgba(15, 23, 42, 0.68);
      backdrop-filter: blur(6px);
    }

    #modalPanel.mandate-modal-panel {
      width: min(48rem, calc(100vw - 2rem));
      max-width: calc(100vw - 2rem);
      max-height: calc(100dvh - 2rem);
      padding: 0;
      border: 1px solid #E8E0D2;
      border-top: 3px solid #C6A15B;
      border-radius: 1.4rem;
      background: linear-gradient(145deg, #FFFEFC 0%, #FFFFFF 72%);
      color: #172033;
      box-shadow: 0 32px 90px rgba(15, 23, 42, 0.26);
    }

    #modalPanel.mandate-modal-panel > .mandate-modal-header {
      position: static;
      z-index: auto;
      align-items: flex-start;
      padding: clamp(1.35rem, 4vw, 2.5rem) clamp(1.35rem, 4vw, 2.5rem) 0;
      border: 0;
      background: transparent;
    }

    #modalPanel.mandate-modal-panel #modalEyebrow {
      margin-bottom: 0.45rem;
      color: #94723D;
      font-size: 0.65rem;
      letter-spacing: 0.19em;
      line-height: 1.4;
    }

    #modalPanel.mandate-modal-panel #modalTitle {
      color: #172033;
      font-family: Georgia, "Times New Roman", serif;
      font-size: clamp(1.45rem, 3vw, 1.8rem);
      font-weight: 600;
      letter-spacing: -0.025em;
      line-height: 1.2;
    }

    #modalPanel.mandate-modal-panel #closeModalBtn {
      display: inline-flex;
      width: 40px;
      height: 40px;
      min-width: 40px;
      min-height: 40px;
      flex: 0 0 40px;
      align-items: center;
      justify-content: center;
      padding: 0;
      border: 1px solid #E8E0D2;
      border-radius: 999px;
      background: #FAF8F4;
      color: #172033;
      transition: background-color 160ms ease, border-color 160ms ease, color 160ms ease;
    }

    #modalPanel.mandate-modal-panel #closeModalBtn:hover {
      border-color: rgba(198, 161, 91, 0.55);
      background: #F3EBDD;
      color: #806332;
    }

    #modalPanel.mandate-modal-panel #closeModalBtn:focus-visible {
      outline: 3px solid rgba(198, 161, 91, 0.48);
      outline-offset: 2px;
    }

    #modalPanel.mandate-modal-panel #modalBody {
      padding: 1rem clamp(1.35rem, 4vw, 2.5rem) clamp(1.35rem, 4vw, 2.5rem);
      color: #394354;
    }

    #modalPanel.mandate-modal-panel .mandate-form {
      display: grid;
      gap: 1rem;
      margin: 0;
    }

    #modalPanel.mandate-modal-panel .mandate-form-description {
      margin: 0;
      color: #6B788B;
      font-size: 0.88rem;
      line-height: 1.6;
    }

    #modalPanel.mandate-modal-panel .mandate-form-grid {
      display: grid;
      grid-template-columns: repeat(2, minmax(0, 1fr));
      gap: 1rem;
    }

    #modalPanel.mandate-modal-panel .mandate-form-field {
      min-width: 0;
    }

    #modalPanel.mandate-modal-panel .mandate-form-label {
      display: block;
      margin-bottom: 0.55rem;
      color: #394354;
      font-size: 0.69rem;
      font-weight: 800;
      letter-spacing: 0.1em;
      text-transform: uppercase;
    }

    #modalPanel.mandate-modal-panel .mandate-form-control {
      display: block;
      width: 100%;
      min-height: 3.25rem;
      padding: 0.85rem 0.95rem;
      border: 1px solid #E7E1D7;
      border-radius: 0.85rem;
      background: #FFFFFF;
      color: #172033;
      font: inherit;
      font-size: 0.92rem;
      box-shadow: 0 2px 6px rgba(15, 23, 42, 0.025);
      transition: border-color 160ms ease, box-shadow 160ms ease;
    }

    #modalPanel.mandate-modal-panel .mandate-form-control::placeholder {
      color: #8190A4;
    }

    #modalPanel.mandate-modal-panel .mandate-form-control:focus {
      outline: none;
      border-color: #B9965C;
      box-shadow: 0 0 0 4px rgba(198, 161, 91, 0.16);
    }

    #modalPanel.mandate-modal-panel textarea.mandate-form-control {
      min-height: 7.5rem;
      resize: vertical;
    }

    #modalPanel.mandate-modal-panel .mandate-form-submit {
      display: flex;
      flex-wrap: wrap;
      align-items: center;
      gap: 1rem;
      margin-top: 0.2rem;
      padding-top: 1rem;
      border-top: 1px solid #EEE7DB;
    }

    #modalPanel.mandate-modal-panel .mandate-submit-button {
      display: inline-flex;
      min-height: 2.85rem;
      flex: 0 0 auto;
      align-items: center;
      justify-content: center;
      padding: 0.65rem 1rem;
      border: 1px solid #172033;
      border-radius: 0.8rem;
      background: #172033;
      color: #FFFFFF;
      font-size: 0.82rem;
      font-weight: 700;
      line-height: 1.35;
      cursor: pointer;
      box-shadow: 0 6px 14px rgba(23, 32, 51, 0.12);
      transition: background-color 160ms ease, border-color 160ms ease, box-shadow 160ms ease;
    }

    #modalPanel.mandate-modal-panel .mandate-submit-button:hover {
      border-color: #263650;
      background: #263650;
    }

    #modalPanel.mandate-modal-panel .mandate-submit-button:focus-visible {
      outline: 3px solid rgba(198, 161, 91, 0.48);
      outline-offset: 2px;
    }

    #modalPanel.mandate-modal-panel .mandate-submit-button:disabled {
      cursor: wait;
      opacity: 0.7;
    }

    #modalPanel.mandate-modal-panel .mandate-form-note,
    #modalPanel.mandate-modal-panel .mandate-form-status {
      margin: 0;
      color: #79756E;
      font-size: 0.74rem;
      line-height: 1.5;
    }

    #modalPanel.mandate-modal-panel .mandate-form-status.is-success {
      color: #166534;
    }

    #modalPanel.mandate-modal-panel .mandate-form-status.is-error {
      color: #B42318;
    }

    @media (max-width: 640px) {
      #modalPanel.mandate-modal-panel .mandate-form-grid {
        grid-template-columns: minmax(0, 1fr);
      }
    }
  </style>
  @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="bg-canvas text-primary selection:bg-accent/20 selection:text-primary">

  @include('components.public-navigation')
  @include('components.notification-detail-modal')

  @php
    $formatPropertyNumber = static function ($value): string {
      if ($value === null || $value === '') {
        return '—';
      }

      return rtrim(rtrim(number_format((float) $value, 2, '.', ','), '0'), '.');
    };
    $formatMetricAmount = static function ($value): string {
      $parts = explode('.', (string) $value, 2);
      $whole = preg_replace('/\B(?=(\d{3})+(?!\d))/', ',', $parts[0]) ?? $parts[0];
      $fraction = rtrim($parts[1] ?? '', '0');

      return $whole.($fraction !== '' ? '.'.$fraction : '');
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
    $hasActiveSearchFilters = collect($filters)->contains(fn ($value) => $value !== '' && $value !== null);
    $initialTenure = match (strtolower((string) ($filters['purpose'] ?? ''))) {
      'sale' => 'BUY',
      'rent' => 'RENT',
      default => 'ALL',
    };
  @endphp

  <main id="top">
    <!-- =====================================================================
         2. FULL-BLEED ARCHITECTURAL HERO SECTION
         Restrained typography, architectural framing lines, and clear space.
    ====================================================================== -->
    <section class="relative min-h-[72vh] lg:min-h-[78vh] flex items-start bg-primary text-white overflow-hidden">
      <!-- Full-bleed architectural imagery with fallback graphic -->
      <div class="absolute inset-0 z-0">
        <img
          src="{{ $agencySetting?->home_background_image_path ? route('agency.home-background-image') : asset('images/home-hero-main.avif') }}"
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
            <line x1="140" y1="400" x2="1300" y2="400" stroke="#C6A15B" stroke-width="0.75" stroke-dasharray="6 6" />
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
      <div class="relative z-10 arch-container pb-8 sm:pb-10 lg:pb-12 pt-24">
        <div class="grid grid-cols-1 items-end gap-6 lg:grid-cols-12 lg:gap-8">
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

        <aside aria-label="How we help you find a property" class="mx-auto w-full max-w-[560px] border border-white/25 bg-primary/80 p-5 backdrop-blur-sm sm:p-6 lg:col-span-5 lg:mx-0 lg:justify-self-end">
          <p class="text-[10px] font-semibold uppercase tracking-[0.2em] text-accent">A clearer way to move</p>
          <h2 class="mt-2.5 font-display text-2xl font-semibold tracking-tight text-white">From first search to front door.</h2>
          <div class="mt-4 divide-y divide-white/15 border-y border-white/15">
            <div class="flex gap-4 py-3">
              <span class="text-xs font-semibold tabular-nums text-accent">01</span>
              <div>
                <h3 class="text-sm font-semibold text-white">Explore with purpose</h3>
                <p class="mt-1 text-sm leading-relaxed text-slate-100">Find available homes by location, price, and the features you need.</p>
              </div>
            </div>
            <div class="flex gap-4 py-3">
              <span class="text-xs font-semibold tabular-nums text-accent">02</span>
              <div>
                <h3 class="text-sm font-semibold text-white">Choose your next step</h3>
                <p class="mt-1 text-sm leading-relaxed text-slate-100">Browse options to buy or rent, then arrange a conversation when you are ready.</p>
              </div>
            </div>
          </div>
          <a href="#discover" class="editorial-link mt-3 min-h-10 text-xs font-semibold uppercase tracking-[0.12em] text-white transition-colors hover:text-accent">
            <span>See the collection</span>
            <span aria-hidden="true">&rarr;</span>
          </a>
        </aside>

        </div>
        <div class="mt-8 flex flex-wrap items-center gap-x-8 gap-y-3 border-t border-white/35 pt-4 text-xs font-semibold uppercase tracking-[0.12em] text-white/95 sm:mt-10 sm:text-sm">
          <span>Homes for sale</span>
          <span class="hidden h-1.5 w-1.5 rounded-full bg-accent sm:block"></span>
          <span>Homes for rent</span>
          <span class="hidden h-1.5 w-1.5 rounded-full bg-accent sm:block"></span>
          <span>Personal guidance</span>
        </div>

        <!-- Minimal Architectural Datum Line -->
        <div class="hidden mt-14 pt-5 border-t border-white/15 flex flex-wrap items-center justify-between gap-4 text-[11px] uppercase tracking-[0.16em] text-slate-300/80 tabular-nums-strict">
          <span>Selected Works · Acquisition &amp; Lease</span>
          <span class="text-accent">EL.01 — EL.06</span>
        </div>
      </div>
    </section>

    <section id="properties" aria-label="Property Search and Filters" class="relative z-20 mx-auto -mt-7 w-full max-w-[1240px] px-4 sm:px-8">
      @include('components.public-property-search-form', [
        'action' => route('home') . '#propertiesCatalogGrid',
        'resetUrl' => route('home'),
      ])
    </section>

    @if ($hasActiveSearchFilters)
    <section id="filteredProperties" class="bg-canvas py-12 sm:py-16" aria-labelledby="filteredPropertiesHeading">
      <div class="arch-container">
        <div class="max-w-2xl">
          <h2 id="filteredPropertiesHeading" class="font-display text-3xl font-semibold tracking-[-0.025em] text-primary sm:text-4xl">
            Matching properties
          </h2>
          <p class="mt-2 text-sm leading-relaxed text-slate-600 sm:text-base">
            Properties that match the filters selected above.
          </p>
        </div>

        <div id="propertiesCatalogGrid" class="arch-portfolio-grid scroll-mt-28 mt-7">
          @foreach ($catalogCards as $catalogIndex => $property)
            <x-property-card
              class="arch-card"
              data-catalog-card
              data-purposes="{{ implode(',', $property['purposes']) }}"
              :title="$property['title']"
              :location="$propertyLocation($property)"
              :category="$property['category'] ?? null"
              :image="$property['image'] ?? ($property['images'][0] ?? null)"
              :images="$property['images'] ?? []"
              :featured="(bool) ($property['is_featured'] ?? false)"
              :bedrooms="$property['bedrooms'] ?? null"
              :bathrooms="$property['bathrooms'] ?? null"
              :land-area="$property['land_area'] ?? null"
              :land-area-unit="$property['land_area_unit'] ?? null"
              :floor-area="$property['floor_area'] ?? null"
              :floor-area-unit="$property['floor_area_unit'] ?? null"
              :listings="$property['listings']"
              :favorite-url="$property['favorite_url'] ?? null"
              :unfavorite-url="$property['unfavorite_url'] ?? null"
              :is-favorite="$property['is_favorite'] ?? false"
              :favorite-login-url="$isCustomer ? null : route('login')"
              :view-url="route('role.properties.show', ['roleSlug' => 'customer', 'property' => $property['property_id']])"
            />
          @endforeach

          @if ($catalogCards->isEmpty())
            <div class="col-span-1 md:col-span-2 bg-surface border border-hairline p-8 sm:p-10 text-center">
              <p class="font-display text-lg font-medium text-primary">No properties match your search criteria.</p>
            </div>
          @endif
        </div>
      </div>
    </section>
    @else
    @php
      $futureProjects = [
        [
          'image' => asset('images/467846db10da78efa0a23a68a5c1270d.jpg'),
          'image_alt' => 'Modern nature villa set among mature trees and landscaped gardens',
          'title' => 'The Canopy Estate - Modern Nature Villa',
          'location' => 'Bahan, Yangon (Upcoming)',
          'category' => 'Luxury Eco-Residential · Upcoming Launch',
          'plan' => 'Planned: 5 bedrooms · 6 bathrooms · 8,500 sq ft',
          'features' => 'Signature features: Cantilevered concrete terraces, floor-to-ceiling glass, private landscaped grounds, sustainable luxury design.',
        ],
        [
          'image' => asset('images/f4c7041790926d5510b9cb7524fc2c9a.jpg'),
          'image_alt' => 'Future mixed-use residential community with apartments, shops, and landscaped public spaces',
          'title' => 'Oak Garden Residences & Community Hub',
          'location' => 'Mayangone, Yangon (Upcoming)',
          'category' => 'Mixed-Use Community · Upcoming Masterplan',
          'plan' => 'Planned: 1 to 3 bedroom premium apartments, retail promenade, pedestrian plaza, parklands.',
          'features' => 'Signature features: Walkable community spaces, ground-floor cafes and dining, modern urban apartments, green courtyards.',
        ],
      ];
    @endphp

    <section id="futureProjects" class="bg-canvas py-12 sm:py-16" aria-labelledby="futureProjectsHeading">
      <div class="arch-container">
        <div class="max-w-2xl">
          <h2 id="futureProjectsHeading" class="font-display text-3xl font-semibold tracking-[-0.025em] text-primary sm:text-4xl">
            Future projects
          </h2>
          <p class="mt-2 text-sm leading-relaxed text-slate-600 sm:text-base">
            Upcoming developments coming soon to Myanmar. Explore our vision for premium living and community spaces.
          </p>
        </div>

        <div class="mt-7 grid grid-cols-1 gap-6 md:grid-cols-2 lg:mx-auto lg:max-w-[1210px] lg:gap-7">
          @foreach ($futureProjects as $project)
            <article class="future-project-card overflow-hidden rounded-2xl bg-white shadow-[0_10px_28px_rgba(15,23,42,0.12)]">
              <div class="aspect-[1.98/1] overflow-hidden bg-slate-100">
                <img
                  src="{{ $project['image'] }}"
                  alt="{{ $project['image_alt'] }}"
                  class="future-project-card__image h-full w-full object-cover"
                  loading="lazy"
                  decoding="async"
                >
              </div>

              <div class="p-5 sm:p-6">
                <p class="inline-flex rounded-full bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-700">
                  Future Project · Coming Soon
                </p>
                <h3 class="mt-2.5 font-display text-xl font-semibold leading-snug text-primary sm:text-2xl">
                  {{ $project['title'] }}
                </h3>
                <p class="mt-1 text-sm text-slate-500">{{ $project['location'] }}</p>
                <p class="mt-2 text-sm leading-relaxed text-primary">{{ $project['category'] }}</p>
                <p class="mt-1 text-sm leading-relaxed text-primary">{{ $project['plan'] }}</p>
                <p class="mt-1 text-sm leading-relaxed text-primary">{{ $project['features'] }}</p>
                <p class="mt-3 text-sm leading-relaxed text-slate-500">
                  Register early interest · Preview details coming soon.
                </p>
              </div>
            </article>
          @endforeach
        </div>
      </div>
    </section>
    @endif

    @if (! $hasActiveSearchFilters)
    <!-- =====================================================================
         3. MINIMALIST ASYMMETRIC ARCHITECTURAL PORTFOLIO ("DISCOVER PROPERTIES")
         Equal-height grid plates, uniform 16:10 framing, aligned footers, and
         interactive Buy/Rent filtering.
    ====================================================================== -->
    <section id="discover" class="arch-container arch-section-pad">
      <!-- Section Header -->
      <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-4 pb-6 border-b border-hairline">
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
      <div class="mt-8 pt-5">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-4">
          <!-- Mode Tabs: All / Buy / Rent -->
          <div class="inline-flex items-center bg-surface border border-hairline p-0.5 rounded-none self-start" role="tablist" aria-label="Listing Tenure Filter">
            <button
              type="button"
              role="tab"
              aria-selected="{{ $initialTenure === 'ALL' ? 'true' : 'false' }}"
              data-tenure-filter="ALL"
              class="tenure-btn inline-flex min-h-11 items-center px-4 py-2 text-[11px] font-semibold uppercase tracking-[0.12em] rounded-none {{ $initialTenure === 'ALL' ? 'bg-primary text-white' : 'text-secondary hover:text-primary' }} transition-colors"
            >
              All
            </button>
            <button
              type="button"
              role="tab"
              aria-selected="{{ $initialTenure === 'BUY' ? 'true' : 'false' }}"
              data-tenure-filter="BUY"
              class="tenure-btn inline-flex min-h-11 items-center px-4 py-2 text-[11px] font-semibold uppercase tracking-[0.12em] rounded-none {{ $initialTenure === 'BUY' ? 'bg-primary text-white' : 'text-secondary hover:text-primary' }} transition-colors"
            >
              Buy
            </button>
            <button
              type="button"
              role="tab"
              aria-selected="{{ $initialTenure === 'RENT' ? 'true' : 'false' }}"
              data-tenure-filter="RENT"
              class="tenure-btn inline-flex min-h-11 items-center px-4 py-2 text-[11px] font-semibold uppercase tracking-[0.12em] rounded-none {{ $initialTenure === 'RENT' ? 'bg-primary text-white' : 'text-secondary hover:text-primary' }} transition-colors"
            >
              Rent
            </button>
          </div>

          <div class="flex items-center">
            <a
              href="{{ route('role.properties.index', ['roleSlug' => 'customer']) }}"
              class="editorial-link min-h-11 text-[11px] font-semibold uppercase tracking-[0.12em] text-muted transition-colors hover:text-primary"
            >
              Browse all properties
              <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M5 12h14M13 6l6 6-6 6"/>
              </svg>
            </a>
          </div>
        </div>

        <!-- Equal-Height 2-Column Editorial Catalog Grid -->
        <div id="propertiesCatalogGrid" class="arch-portfolio-grid scroll-mt-28">
          @foreach ($catalogCards as $catalogIndex => $property)
            <x-property-card
              class="arch-card"
              data-catalog-card
              data-purposes="{{ implode(',', $property['purposes']) }}"
              :title="$property['title']"
              :location="$propertyLocation($property)"
              :category="$property['category'] ?? null"
              :image="$property['image'] ?? ($property['images'][0] ?? null)"
              :images="$property['images'] ?? []"
              :featured="(bool) ($property['is_featured'] ?? false)"
              :bedrooms="$property['bedrooms'] ?? null"
              :bathrooms="$property['bathrooms'] ?? null"
              :land-area="$property['land_area'] ?? null"
              :land-area-unit="$property['land_area_unit'] ?? null"
              :floor-area="$property['floor_area'] ?? null"
              :floor-area-unit="$property['floor_area_unit'] ?? null"
              :listings="$property['listings']"
              :favorite-url="$property['favorite_url'] ?? null"
              :unfavorite-url="$property['unfavorite_url'] ?? null"
              :is-favorite="$property['is_favorite'] ?? false"
              :favorite-login-url="$isCustomer ? null : route('login')"
              :view-url="route('role.properties.show', ['roleSlug' => 'customer', 'property' => $property['property_id']])"
            />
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
    @endif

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
              <span>About Us · Curation</span>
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
                <span aria-hidden="true">→</span>
              </a>
            </div>
          </div>

          <!-- Right Column: Clean Swiss Typographic Grid (5 cols) -->
          <div class="lg:col-span-5 min-w-0 border-t lg:border-t-0 lg:border-l border-hairline pt-8 lg:pt-0 lg:pl-10">
            <dl class="grid grid-cols-2 gap-x-6 gap-y-8 tabular-nums-strict">
              <div class="border-l border-accent pl-4">
                <dt class="text-[11px] uppercase tracking-[0.14em] text-muted">Available Listing Value</dt>
                <dd data-about-metric="listing-value" class="mt-1 font-display text-lg font-semibold leading-snug text-primary sm:text-xl">
                  @forelse ($aboutMetrics['listing_value_by_currency'] as $listingValue)
                    <span class="block">{{ $listingValue['currency'] }} {{ $formatMetricAmount($listingValue['total']) }}</span>
                  @empty
                    <span>0</span>
                  @endforelse
                </dd>
              </div>

              <div class="border-l border-hairline pl-4">
                <dt class="text-[11px] uppercase tracking-[0.14em] text-muted">Featured Listings</dt>
                <dd data-about-metric="featured-listings" class="font-display text-2xl font-semibold text-primary mt-1 sm:text-3xl">{{ number_format($aboutMetrics['featured_listings']) }}</dd>
              </div>

              <div class="border-l border-hairline pl-4">
                <dt class="text-[11px] uppercase tracking-[0.14em] text-muted">Property Types</dt>
                <dd data-about-metric="property-types" class="font-display text-2xl font-semibold text-primary mt-1 sm:text-3xl">{{ number_format($aboutMetrics['property_types']) }}</dd>
              </div>

              <div class="border-l border-accent pl-4">
                <dt class="text-[11px] uppercase tracking-[0.14em] text-muted">Available Listings</dt>
                <dd data-about-metric="available-listings" class="font-display text-2xl font-semibold text-primary mt-1 sm:text-3xl">{{ number_format($aboutMetrics['available_listings']) }}</dd>
              </div>
            </dl>

            <p class="mt-8 pt-5 border-t border-hairline text-xs text-muted leading-relaxed">
              Stone, timber, lime, and daylight—evaluated without decorative excess.
            </p>

            @php
              $agencyCoordinates = $agencySetting?->address?->latitude !== null
                  && $agencySetting?->address?->longitude !== null
                  ? trim((string) $agencySetting->address->latitude).','.trim((string) $agencySetting->address->longitude)
                  : null;
            @endphp
            @if ($agencyCoordinates)
              <div class="mt-6 overflow-hidden rounded-sm border border-hairline bg-canvas">
                <iframe
                  title="Estate Luxe agency location"
                  src="https://www.google.com/maps?q={{ urlencode($agencyCoordinates) }}&z=15&output=embed"
                  class="h-64 w-full border-0"
                  loading="lazy"
                  referrerpolicy="no-referrer-when-downgrade"
                  allowfullscreen
                ></iframe>
                <a
                  href="https://www.google.com/maps/search/?api=1&query={{ urlencode($agencyCoordinates) }}"
                  target="_blank"
                  rel="noopener noreferrer"
                  class="block border-t border-hairline px-4 py-3 text-xs font-semibold uppercase tracking-[0.12em] text-primary hover:text-accent"
                >
                  Open agency location in Google Maps
                </a>
              </div>
            @endif
          </div>
        </div>
      </div>
    </section>

    <!-- =====================================================================
         5. STREAMLINED PRIVATE ADVISORY & CONTACT / FOOTER
    ====================================================================== -->
    <section id="contact" class="bg-primary text-white arch-section-pad pb-12">
      <div class="arch-container">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 pb-12 border-b border-white/15">
          <!-- Left Column: Direct Private Inquiry (6 cols) -->
          <div class="lg:col-span-6 space-y-5 min-w-0">
            <div class="flex items-center gap-3">
              <span class="w-5 h-[1px] bg-accent"></span>
              <span class="text-[11px] font-semibold uppercase tracking-[0.18em] text-accent">
                Contact · Private Advisory
              </span>
            </div>

            <h2 class="font-display text-2xl sm:text-3xl font-semibold tracking-[-0.02em] leading-snug max-w-lg">
              Questions about buying, renting, or listing a property?
            </h2>
            <p class="max-w-lg text-sm leading-relaxed text-slate-300">Send a message and include the best way to reach you.</p>

            <form id="footerContactForm" method="POST" action="{{ route('consultation-requests.store') }}" class="space-y-4 max-w-lg pt-1">
              @csrf
              @if (session('consultation_request_success'))
                <p class="border border-emerald-400/30 bg-emerald-400/10 px-4 py-3 text-sm text-emerald-100" role="status" aria-live="polite">
                  {{ session('consultation_request_success') }}
                </p>
              @endif
              @if ($errors->any())
                <div class="border border-rose-300/30 bg-rose-400/10 px-4 py-3 text-sm text-rose-100" role="alert">
                  <p class="font-semibold">Please check your inquiry details:</p>
                  <ul class="mt-1 list-inside list-disc">
                    @foreach ($errors->all() as $error)
                      <li>{{ $error }}</li>
                    @endforeach
                  </ul>
                </div>
              @endif
              <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                  <label for="contactName" class="block text-[11px] uppercase tracking-[0.12em] text-slate-300 mb-1.5">
                    Name
                  </label>
                  <input
                    type="text"
                    id="contactName"
                    name="name"
                    required
                    maxlength="120"
                    autocomplete="name"
                    value="{{ old('name') }}"
                    placeholder="Your full name"
                    class="w-full bg-secondary/70 border border-white/15 focus:border-accent text-white placeholder-slate-400 text-sm px-3.5 py-2.5 rounded-none focus:outline-none"
                  />
                </div>
                <div>
                  <label for="contactEmail" class="block text-[11px] uppercase tracking-[0.12em] text-slate-300 mb-1.5">
                    Email or phone
                  </label>
                  <input
                    type="text"
                    id="contactEmail"
                    name="contact"
                    required
                    maxlength="120"
                    autocomplete="email"
                    value="{{ old('contact') }}"
                    placeholder="Your email address or phone"
                    class="w-full bg-secondary/70 border border-white/15 focus:border-accent text-white placeholder-slate-400 text-sm px-3.5 py-2.5 rounded-none focus:outline-none"
                  />
                </div>
              </div>

              <div>
                <label for="contactBrief" class="block text-[11px] uppercase tracking-[0.12em] text-slate-300 mb-1.5">Message</label>
                <textarea
                  id="contactBrief"
                  name="message"
                  rows="3"
                  required
                  maxlength="2000"
                  placeholder="Tell us what you are looking for."
                  class="w-full bg-secondary/70 border border-white/15 focus:border-accent text-white placeholder-slate-400 text-sm px-3.5 py-2.5 rounded-none focus:outline-none"
                >{{ old('message') }}</textarea>
              </div>

              <div class="flex flex-wrap items-center justify-between gap-4 pt-1">
                <button
                  type="submit"
                  class="btn-warm-primary px-6 py-3 text-xs font-semibold uppercase tracking-[0.12em] rounded-none"
                >
                  Send Inquiry
                </button>
              </div>
            </form>
          </div>

          <div class="lg:col-span-6 min-w-0 space-y-8 lg:pl-10">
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

            <div class="space-y-3 border-t border-white/15 pt-4 text-sm text-slate-300">
              <h3 class="text-[11px] font-semibold uppercase tracking-[0.16em] text-accent">Contact details</h3>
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
                  <span class="block max-w-md leading-relaxed">{{ implode(', ', $agencyAddressParts) }}</span>
                </address>
              @endif
              @unless (filled($agencyEmail) || filled($agencyPhone) || $agencyAddressParts !== [])
                <p>Contact details have not been configured yet. Please use the inquiry form.</p>
              @endunless
              <p class="text-xs text-slate-400">Administrators can update this information in Dashboard → System Settings.</p>
            </div>

          <!-- Explore and account links -->
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-8">
            <div class="space-y-3">
              <h3 class="text-[11px] font-semibold uppercase tracking-[0.16em] text-accent">
                Explore
              </h3>
              <ul class="space-y-3 text-sm text-slate-300">
                <li><a href="#properties" class="transition-colors hover:text-white">Property search</a></li>
                <li><a href="{{ route('agents.index') }}" class="transition-colors hover:text-white">Find an agent</a></li>
                <li><a href="#about" class="transition-colors hover:text-white">About Estate Luxe</a></li>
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
                  {{ auth()->check() ? 'My Account' : 'Sign In' }} →
                </a>
                <button
                  type="button"
                  id="footerListPropertyBtn"
                  class="w-full text-left px-4 py-3 bg-secondary/70 border border-white/15 hover:border-accent text-xs font-medium uppercase tracking-[0.1em] rounded-none transition-colors"
                >
                  List Your Property →
                </button>
              </div>
            </div>
          </div>
          </div>
        </div>

      </div>
    </section>
    <x-network-footer
      :agency-setting="$agencySetting"
      :agency-name="$agencyName"
    />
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
      <div class="sticky top-0 z-10 bg-surface border-b border-hairline px-6 py-4 flex items-center justify-between gap-4 mandate-modal-header">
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

      // DOM References
      const tenureButtons = document.querySelectorAll('.tenure-btn');
      const catalogCards = Array.from(document.querySelectorAll('[data-catalog-card]'));
      const catalogEmptyState = document.getElementById('catalogEmptyState');

      // Application state
      const state = {
        tenure: {{ \Illuminate\Support\Js::from($initialTenure) }},
      };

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

      function renderCatalog() {
        let visibleCount = 0;

        catalogCards.forEach((card) => {
          const purposes = (card.dataset.purposes || '').split(',').filter(Boolean);
          const purposeFilter = state.tenure === 'BUY' ? 'sale' : state.tenure === 'RENT' ? 'rent' : null;
          const matchesTenure = purposeFilter === null || purposes.includes(purposeFilter);
          const visible = matchesTenure;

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

        catalogEmptyState.hidden = visibleCount > 0;
        document.getElementById('catalogEmptyMessage').textContent = catalogCards.length === 0
          ? (HAS_ACTIVE_SEARCH_FILTERS
            ? 'No properties match your search criteria.'
            : 'No eligible properties are currently available.')
          : 'No properties match this filter.';
      }

      function configurePropertyImage(image) {
        const frame = image.closest('[data-image-frame]');
        const fallback = frame?.querySelector('[data-image-fallback]');

        const showFallback = () => {
          image.hidden = true;
          image.classList.remove('invisible');
          if (fallback) fallback.hidden = false;
        };
        const showImage = () => {
          image.hidden = false;
          image.classList.remove('invisible');
          if (fallback) fallback.hidden = true;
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
      function openModal({ eyebrow, title, htmlContent, content, variant }) {
        modalReturnFocus = document.activeElement instanceof HTMLElement
          ? document.activeElement
          : null;
        const isMandateModal = variant === 'mandate';
        modalPanel.classList.toggle('mandate-modal-panel', isMandateModal);
        modalBackdrop.classList.toggle('mandate-modal-backdrop', isMandateModal);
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
        modalPanel.classList.remove('mandate-modal-panel');
        modalBackdrop.classList.remove('mandate-modal-backdrop');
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

        frame.append(img, fallback);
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
          eyebrow: `Property Dossier \u00B7 ${property.category || 'Residence'}`,
          title: `${property.title} \u2014 ${location}`,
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
          eyebrow: 'Estate Luxe · Property Mandate',
          title: 'List Your Property',
          variant: 'mandate',
          htmlContent: `
            <form
              id="listPropertyForm"
              method="POST"
              action="{{ route('property-mandate-submissions.store') }}"
              class="mandate-form"
            >
              @csrf
              <p class="mandate-form-description">
                Submit an architectural residence for sale or lease review.
              </p>
              <div class="mandate-form-grid">
                <div class="mandate-form-field">
                  <label for="propCity" class="mandate-form-label">
                    Location
                  </label>
                  <input
                    type="text"
                    id="propCity"
                    name="location"
                    required
                    maxlength="160"
                    placeholder="Yangon, Myanmar"
                    class="mandate-form-control"
                  />
                </div>
                <div class="mandate-form-field">
                  <label for="propMandateType" class="mandate-form-label">
                    Tenure
                  </label>
                  <select
                    id="propMandateType"
                    name="tenure"
                    required
                    class="mandate-form-control"
                  >
                    <option value="sale">Buy / Sale</option>
                    <option value="lease">Rent / Lease</option>
                    <option value="off_market">Off-Market</option>
                  </select>
                </div>
              </div>
              <div class="mandate-form-grid">
                <div class="mandate-form-field">
                  <label for="propArchitect" class="mandate-form-label">
                    Architect
                  </label>
                  <input
                    type="text"
                    id="propArchitect"
                    name="architect"
                    maxlength="160"
                    placeholder="Yangon-based architecture firm"
                    class="mandate-form-control"
                  />
                </div>
                <div class="mandate-form-field">
                  <label for="ownerContact" class="mandate-form-label">
                    Contact Email
                  </label>
                  <input
                    type="email"
                    id="ownerContact"
                    name="contact_email"
                    required
                    maxlength="255"
                    placeholder="owner@example.com"
                    class="mandate-form-control"
                  />
                </div>
              </div>
              <div class="mandate-form-field">
                <label for="propNotes" class="mandate-form-label">
                  Architectural Notes
                </label>
                <textarea
                  id="propNotes"
                  name="notes"
                  rows="3"
                  required
                  maxlength="2000"
                  placeholder="Materials, floor area, completion year..."
                  class="mandate-form-control"
                ></textarea>
              </div>
              <div class="mandate-form-submit">
                <button
                  type="submit"
                  class="mandate-submit-button"
                >
                  Submit Property
                </button>
                <p class="mandate-form-note">Our team will review your property details and contact you.</p>
                <span id="listPropertyStatus" class="mandate-form-status" role="status" aria-live="polite"></span>
              </div>
            </form>
          `,
        });

        const listForm = document.getElementById('listPropertyForm');
        if (listForm) {
          listForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            const status = document.getElementById('listPropertyStatus');
            const submitButton = listForm.querySelector('button[type="submit"]');
            status.classList.remove('is-error', 'is-success');
            status.textContent = 'Sending your property submission...';
            submitButton.disabled = true;

            try {
              const response = await fetch(listForm.action, {
                method: 'POST',
                headers: { Accept: 'application/json' },
                body: new FormData(listForm),
              });

              let result;
              try {
                result = await response.json();
              } catch {
                throw new Error('Unable to send your submission right now. Please try again.');
              }

              if (!response.ok) {
                const validationErrors = Object.values(result.errors || {}).flat();
                throw new Error(
                  validationErrors[0] || result.message || 'Unable to send your submission right now.'
                );
              }

              status.textContent = result.message;
              status.classList.add('is-success');
              listForm.reset();
            } catch (error) {
              status.classList.add('is-error');
              status.textContent = error instanceof Error
                ? error.message
                : 'Unable to send your submission right now. Please try again.';
            } finally {
              submitButton.disabled = false;
            }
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
          document.getElementById('contact')?.scrollIntoView({ behavior: 'smooth' });
          window.setTimeout(() => document.getElementById('contactName')?.focus({ preventScroll: true }), 350);
        });
      }

      // Initial render
      renderCatalog();
      bindPropertyDossierTriggers();
    })();
  </script>
@include('components.property-card-gallery-script')
</body>
</html>
