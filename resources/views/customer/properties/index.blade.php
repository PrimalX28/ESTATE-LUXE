<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>ESTATE LUXE — Discover Exceptional Properties</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet" />
  <script>
    tailwind.config = {
      theme: {
        extend: {
          fontFamily: {
            sans: ['Inter', '-apple-system', 'BlinkMacSystemFont', 'sans-serif'],
            display: ['Plus Jakarta Sans', 'Inter', 'sans-serif'],
          },
          colors: {
            obsidian: '#09090B',
            charcoal: '#111111',
            graphite: '#27272A',
            slateGray: '#52525B',
            mutedGray: '#71717A',
            hairline: '#E4E4E7',
            alabaster: '#FAFAFA',
          },
          boxShadow: {
            'subtle': '0 1px 2px 0 rgba(9, 9, 11, 0.03)',
            'card': '0 4px 20px -2px rgba(9, 9, 11, 0.05)',
            'modal': '0 24px 48px -12px rgba(9, 9, 11, 0.18)',
          }
        }
      }
    };
  </script>
  <style>
    * {
      box-sizing: border-box;
    }
    html {
      scroll-behavior: smooth;
    }
    body {
      font-family: 'Inter', sans-serif;
      background-color: #FFFFFF;
      color: #09090B;
      -webkit-font-smoothing: antialiased;
      -moz-osx-font-smoothing: grayscale;
    }
    .tabular-nums {
      font-variant-numeric: tabular-nums;
    }
    /* Crisp architectural photography hover treatment */
    .property-photo {
      transition: transform 0.65s cubic-bezier(0.16, 1, 0.3, 1), filter 0.4s ease;
    }
    .property-card:hover .property-photo {
      transform: scale(1.045);
    }
    /* Custom select chevron */
    select.luxury-select {
      appearance: none;
      background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='16' height='16' viewBox='0 0 24 24' fill='none' stroke='%2352525B' stroke-width='1.75' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='m6 9 6 6 6-6'/%3E%3C/svg%3E");
      background-repeat: no-repeat;
      background-position: right 0.85rem center;
      background-size: 15px 15px;
    }
    /* Minimalist scrollbar */
    ::-webkit-scrollbar {
      width: 6px;
      height: 6px;
    }
    ::-webkit-scrollbar-track {
      background: #FAFAFA;
    }
    ::-webkit-scrollbar-thumb {
      background: #D4D4D8;
      border-radius: 9999px;
    }
    ::-webkit-scrollbar-thumb:hover {
      background: #71717A;
    }
    @keyframes fadeIn {
      from { opacity: 0; transform: translateY(6px); }
      to { opacity: 1; transform: translateY(0); }
    }
    .animate-fade {
      animation: fadeIn 0.3s cubic-bezier(0.16, 1, 0.3, 1) forwards;
    }
  </style>
</head>
<body class="bg-white text-[#09090B] min-h-screen flex flex-col">

  <!-- ===================================================================== -->
  <!-- 1. STICKY TOP NAVIGATION BAR                                          -->
  <!-- ===================================================================== -->
  <header class="sticky top-0 z-40 bg-white/95 backdrop-blur-md border-b border-[#E4E4E7]">
    <div class="max-w-[1360px] mx-auto px-4 sm:px-8 h-20 flex items-center justify-between gap-4">
      
      <!-- Brand Logo (Left) -->
      <a href="#" onclick="resetAllFilters(event)" class="flex items-center gap-3.5 group shrink-0">
        <div class="w-9 h-9 rounded-lg bg-[#111111] flex items-center justify-center transition-transform duration-300 group-hover:scale-[1.03]">
          <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="#FFFFFF" stroke-width="1.75" stroke-linecap="square">
            <path d="M4 20V4h16v16" />
            <path d="M4 12h10" />
            <path d="M9 20v-8h11" />
          </svg>
        </div>
        <div class="flex flex-col">
          <span class="font-display font-bold text-[16px] tracking-[0.18em] text-[#09090B] leading-none">ESTATE LUXE</span>
          <span class="text-[9.5px] font-medium tracking-[0.24em] text-[#71717A] mt-1.5 uppercase">International Realty</span>
        </div>
      </a>

      <!-- Center Navigation Links (Desktop) -->
      <nav aria-label="Primary Navigation" class="hidden md:flex items-center gap-9">
        <a href="#home" onclick="showToast('Navigating to Estate Luxe Flagship Home'); return false;" class="text-[13.5px] font-medium text-[#52525B] hover:text-[#09090B] transition-colors py-1">Home</a>
        <a href="#properties" class="relative text-[13.5px] font-semibold text-[#09090B] py-1">
          Properties
          <span class="absolute left-0 right-0 -bottom-[26px] h-[2px] bg-[#111111]"></span>
        </a>
        <a href="#about" onclick="showToast('Estate Luxe Heritage & Advisory'); return false;" class="text-[13.5px] font-medium text-[#52525B] hover:text-[#09090B] transition-colors py-1">About Us</a>
        <a href="#contact" onclick="document.getElementById('siteFooter').scrollIntoView({behavior:'smooth'}); return false;" class="text-[13.5px] font-medium text-[#52525B] hover:text-[#09090B] transition-colors py-1">Contact</a>
      </nav>

      <!-- Right Actions: Saved Favorites + Login / Register -->
      <div class="hidden sm:flex items-center gap-3">
        <!-- Saved Favorites Toggle -->
        <button
          id="favFilterBtn"
          onclick="toggleFavoritesFilter()"
          title="View Saved Properties"
          class="inline-flex items-center gap-2 h-10 px-3.5 rounded-lg border border-[#E4E4E7] bg-white hover:bg-[#FAFAFA] text-[13px] font-medium text-[#09090B] transition-colors"
        >
          <svg id="navHeartIcon" class="w-4 h-4 transition-colors" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
            <path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"/>
          </svg>
          <span class="hidden lg:inline">Saved</span>
          <span id="savedCountBadge" class="px-1.5 py-0.5 text-[11px] font-semibold bg-[#F4F4F5] text-[#09090B] rounded tabular-nums">0</span>
        </button>

        <div class="h-5 w-[1px] bg-[#E4E4E7] mx-0.5"></div>

        <!-- Login Button -->
        <button onclick="openAuthModal('login')" class="h-10 px-4 rounded-lg border border-transparent hover:border-[#E4E4E7] hover:bg-[#FAFAFA] text-[13.5px] font-medium text-[#09090B] transition-all">
          Login
        </button>

        <!-- Register Button -->
        <button onclick="openAuthModal('register')" class="h-10 px-5 rounded-lg bg-[#111111] hover:bg-[#27272A] text-white text-[13.5px] font-medium transition-colors shadow-subtle">
          Register
        </button>
      </div>

      <!-- Mobile Hamburger Button -->
      <div class="flex items-center gap-2 sm:hidden">
        <button onclick="toggleFavoritesFilter()" class="relative p-2.5 rounded-lg border border-[#E4E4E7] text-[#09090B]" aria-label="Saved Properties">
          <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"/></svg>
          <span id="mobileSavedCount" class="absolute -top-1.5 -right-1.5 w-4 h-4 rounded-full bg-[#111111] text-white text-[10px] font-semibold flex items-center justify-center tabular-nums">0</span>
        </button>
        <button onclick="toggleMobileMenu()" class="p-2.5 rounded-lg border border-[#E4E4E7] text-[#09090B]" aria-label="Toggle Menu">
          <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round"><line x1="4" x2="20" y1="7" y2="7"/><line x1="4" x2="20" y1="12" y2="12"/><line x1="4" x2="20" y1="17" y2="17"/></svg>
        </button>
      </div>
    </div>

    <!-- Mobile Navigation Drawer -->
    <div id="mobileMenu" class="hidden sm:hidden border-t border-[#E4E4E7] bg-white px-4 py-5 space-y-4">
      <nav class="flex flex-col space-y-3">
        <a href="#home" onclick="toggleMobileMenu(); showToast('Navigating to Home'); return false;" class="text-[14px] font-medium text-[#52525B]">Home</a>
        <a href="#properties" onclick="toggleMobileMenu();" class="text-[14px] font-semibold text-[#09090B]">Properties</a>
        <a href="#about" onclick="toggleMobileMenu(); showToast('About Estate Luxe'); return false;" class="text-[14px] font-medium text-[#52525B]">About Us</a>
        <a href="#contact" onclick="toggleMobileMenu(); document.getElementById('siteFooter').scrollIntoView({behavior:'smooth'}); return false;" class="text-[14px] font-medium text-[#52525B]">Contact</a>
      </nav>
      <div class="pt-3 border-t border-[#E4E4E7] grid grid-cols-2 gap-3">
        <button onclick="toggleMobileMenu(); openAuthModal('login');" class="h-10 rounded-lg border border-[#E4E4E7] text-[13.5px] font-medium text-[#09090B]">Login</button>
        <button onclick="toggleMobileMenu(); openAuthModal('register');" class="h-10 rounded-lg bg-[#111111] text-white text-[13.5px] font-medium">Register</button>
      </div>
    </div>
  </header>

  <!-- ===================================================================== -->
  <!-- 2. EDITORIAL PAGE HEADER                                              -->
  <!-- ===================================================================== -->
  <section class="bg-[#FAFAFA] border-b border-[#E4E4E7]">
    <div class="max-w-[1360px] mx-auto px-4 sm:px-8 pt-12 pb-14 sm:pt-16 sm:pb-16">
      <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-6">
        <div class="max-w-2xl">
          <div class="inline-flex items-center gap-2.5 mb-4">
            <span class="w-6 h-[1px] bg-[#111111]"></span>
            <span class="text-[11px] font-semibold uppercase tracking-[0.22em] text-[#52525B]">EXPLORE OUR COLLECTION</span>
          </div>
          <h1 class="font-display text-3xl sm:text-4xl lg:text-[44px] font-semibold tracking-tight text-[#09090B] leading-[1.12]">
            Discover Exceptional Properties
          </h1>
          <p class="mt-4 text-[15px] sm:text-[16px] text-[#52525B] leading-relaxed font-normal">
            Explore carefully selected properties designed for your lifestyle and investment goals.
          </p>
        </div>

        <!-- Total Available Properties Metric Pill -->
        <div class="flex items-center gap-4 bg-white border border-[#E4E4E7] rounded-xl px-5 py-4 shadow-subtle self-start lg:self-end shrink-0">
          <div class="w-10 h-10 rounded-lg bg-[#111111] text-white flex items-center justify-center shrink-0">
            <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">
              <path d="M3 21h18"/><path d="M5 21V7l8-4v18"/><path d="M19 21V11l-6-4"/><path d="M9 9v.01"/><path d="M9 12v.01"/><path d="M9 15v.01"/>
            </svg>
          </div>
          <div>
            <div class="flex items-baseline gap-2">
              <span id="headerTotalCount" class="font-display text-2xl font-bold text-[#09090B] tabular-nums leading-none">15</span>
              <span class="text-[12px] font-semibold uppercase tracking-wider text-[#09090B]">Available Properties</span>
            </div>
            <p class="text-[12px] text-[#71717A] mt-1">Verified architectural &amp; global portfolio</p>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- ===================================================================== -->
  <!-- 3. PROPERTY SEARCH AND FILTER SECTION                                 -->
  <!-- ===================================================================== -->
  <section id="properties" aria-label="Property Search and Filters" class="max-w-[1360px] w-full mx-auto px-4 sm:px-8 -mt-7 relative z-20">
    <form onsubmit="applyFilters(event)" class="bg-white border border-[#E4E4E7] rounded-2xl p-5 sm:p-7 shadow-card space-y-5">
      
      <!-- Filter Row 1: Keyword/Location, Property Type, Listing Type -->
      <div class="grid grid-cols-1 md:grid-cols-12 gap-4">
        <!-- Search Input -->
        <div class="md:col-span-6">
          <label for="searchInput" class="block text-[11px] font-semibold uppercase tracking-[0.12em] text-[#52525B] mb-2">Location or Property Name</label>
          <div class="relative">
            <svg class="w-4 h-4 text-[#71717A] absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
              <circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/>
            </svg>
            <input
              id="searchInput"
              type="text"
              placeholder="City, neighborhood, residence name (e.g., Tribeca, Villa, London)..."
              oninput="applyFilters()"
              class="w-full h-11 pl-10 pr-4 rounded-xl bg-[#FAFAFA] border border-[#E4E4E7] text-[13.5px] text-[#09090B] placeholder-[#71717A] focus:outline-none focus:bg-white focus:border-[#111111] transition-colors"
            />
          </div>
        </div>

        <!-- Property Type Dropdown -->
        <div class="md:col-span-3">
          <label for="typeSelect" class="block text-[11px] font-semibold uppercase tracking-[0.12em] text-[#52525B] mb-2">Property Type</label>
          <select
            id="typeSelect"
            onchange="applyFilters()"
            class="luxury-select w-full h-11 px-3.5 pr-9 rounded-xl bg-[#FAFAFA] border border-[#E4E4E7] text-[13.5px] font-medium text-[#09090B] focus:outline-none focus:bg-white focus:border-[#111111] transition-colors cursor-pointer"
          >
            <option value="All">All Property Types</option>
            <option value="Apartment">Apartment</option>
            <option value="House">House</option>
            <option value="Villa">Villa</option>
            <option value="Commercial">Commercial</option>
          </select>
        </div>

        <!-- Listing Type Selector -->
        <div class="md:col-span-3">
          <label for="listingTypeSelect" class="block text-[11px] font-semibold uppercase tracking-[0.12em] text-[#52525B] mb-2">Listing Type</label>
          <select
            id="listingTypeSelect"
            onchange="handleListingTypeChange()"
            class="luxury-select w-full h-11 px-3.5 pr-9 rounded-xl bg-[#FAFAFA] border border-[#E4E4E7] text-[13.5px] font-medium text-[#09090B] focus:outline-none focus:bg-white focus:border-[#111111] transition-colors cursor-pointer"
          >
            <option value="All">All Listings (Sale &amp; Rent)</option>
            <option value="For Sale">For Sale</option>
            <option value="For Rent">For Rent</option>
          </select>
        </div>
      </div>

      <!-- Divider -->
      <div class="border-t border-[#E4E4E7]"></div>

      <!-- Filter Row 2: Min Price, Max Price, Bedrooms, Bathrooms, Search & Reset -->
      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-4 items-end">
        <!-- Min Price -->
        <div class="lg:col-span-2">
          <label for="minPriceInput" class="block text-[11px] font-semibold uppercase tracking-[0.12em] text-[#52525B] mb-2">Min Price (USD)</label>
          <div class="relative">
            <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-[13px] font-medium text-[#71717A]">$</span>
            <input
              id="minPriceInput"
              type="number"
              min="0"
              step="50000"
              placeholder="No Min"
              oninput="applyFilters()"
              class="w-full h-11 pl-7 pr-3 rounded-xl bg-[#FAFAFA] border border-[#E4E4E7] text-[13.5px] text-[#09090B] placeholder-[#71717A] tabular-nums focus:outline-none focus:bg-white focus:border-[#111111] transition-colors"
            />
          </div>
        </div>

        <!-- Max Price -->
        <div class="lg:col-span-2">
          <label for="maxPriceInput" class="block text-[11px] font-semibold uppercase tracking-[0.12em] text-[#52525B] mb-2">Max Price (USD)</label>
          <div class="relative">
            <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-[13px] font-medium text-[#71717A]">$</span>
            <input
              id="maxPriceInput"
              type="number"
              min="0"
              step="100000"
              placeholder="No Max"
              oninput="applyFilters()"
              class="w-full h-11 pl-7 pr-3 rounded-xl bg-[#FAFAFA] border border-[#E4E4E7] text-[13.5px] text-[#09090B] placeholder-[#71717A] tabular-nums focus:outline-none focus:bg-white focus:border-[#111111] transition-colors"
            />
          </div>
        </div>

        <!-- Bedrooms Selector -->
        <div class="lg:col-span-2">
          <label for="bedroomsSelect" class="block text-[11px] font-semibold uppercase tracking-[0.12em] text-[#52525B] mb-2">Bedrooms</label>
          <select
            id="bedroomsSelect"
            onchange="applyFilters()"
            class="luxury-select w-full h-11 px-3.5 pr-9 rounded-xl bg-[#FAFAFA] border border-[#E4E4E7] text-[13.5px] font-medium text-[#09090B] tabular-nums focus:outline-none focus:bg-white focus:border-[#111111] transition-colors cursor-pointer"
          >
            <option value="0">Any Beds</option>
            <option value="1">1+ Bedrooms</option>
            <option value="2">2+ Bedrooms</option>
            <option value="3">3+ Bedrooms</option>
            <option value="4">4+ Bedrooms</option>
            <option value="5">5+ Bedrooms</option>
            <option value="6">6+ Bedrooms</option>
          </select>
        </div>

        <!-- Bathrooms Selector -->
        <div class="lg:col-span-2">
          <label for="bathroomsSelect" class="block text-[11px] font-semibold uppercase tracking-[0.12em] text-[#52525B] mb-2">Bathrooms</label>
          <select
            id="bathroomsSelect"
            onchange="applyFilters()"
            class="luxury-select w-full h-11 px-3.5 pr-9 rounded-xl bg-[#FAFAFA] border border-[#E4E4E7] text-[13.5px] font-medium text-[#09090B] tabular-nums focus:outline-none focus:bg-white focus:border-[#111111] transition-colors cursor-pointer"
          >
            <option value="0">Any Baths</option>
            <option value="1">1+ Bathrooms</option>
            <option value="2">2+ Bathrooms</option>
            <option value="3">3+ Bathrooms</option>
            <option value="4">4+ Bathrooms</option>
            <option value="5">5+ Bathrooms</option>
          </select>
        </div>

        <!-- Action Buttons: Search & Reset -->
        <div class="sm:col-span-2 lg:col-span-4 flex items-center gap-3">
          <button
            type="submit"
            class="flex-1 h-11 px-5 rounded-xl bg-[#111111] hover:bg-[#27272A] text-white text-[13.5px] font-medium inline-flex items-center justify-center gap-2 transition-colors shadow-subtle cursor-pointer"
          >
            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/>
            </svg>
            <span>Search</span>
          </button>
          <button
            type="button"
            onclick="resetAllFilters()"
            class="h-11 px-4 rounded-xl border border-[#E4E4E7] bg-white hover:bg-[#FAFAFA] hover:border-[#111111] text-[13px] font-medium text-[#52525B] hover:text-[#09090B] transition-colors whitespace-nowrap cursor-pointer"
          >
            Reset Filters
          </button>
        </div>
      </div>
    </form>
  </section>

  <!-- ===================================================================== -->
  <!-- 4 & 5. SORTING, RESULTS BAR & PROPERTY LISTING GRID                   -->
  <!-- ===================================================================== -->
  <main id="listingsAnchor" class="flex-1 max-w-[1360px] w-full mx-auto px-4 sm:px-8 pt-10 pb-20">
    
    <!-- Sorting and Results Toolbar -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-6 mb-8 border-b border-[#E4E4E7]">
      <div class="flex items-center gap-3 flex-wrap">
        <p id="resultsSummaryText" class="text-[14px] text-[#52525B] tabular-nums">
          Showing <span class="font-semibold text-[#09090B]">1–9</span> of <span class="font-semibold text-[#09090B]">15</span> properties
        </p>
        <span id="savedFilterPill" class="hidden inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11.5px] font-semibold bg-[#111111] text-white">
          Saved Favorites Only
          <button onclick="toggleFavoritesFilter()" class="ml-1 hover:opacity-75" aria-label="Clear saved filter">×</button>
        </span>
      </div>

      <!-- Sort Dropdown & Grid/List View Toggle -->
      <div class="flex items-center gap-3 self-start sm:self-auto">
        <div class="flex items-center gap-2">
          <label for="sortSelect" class="text-[12.5px] font-medium text-[#71717A] whitespace-nowrap">Sort by:</label>
          <select
            id="sortSelect"
            onchange="applyFilters()"
            class="luxury-select h-10 pl-3.5 pr-9 rounded-lg border border-[#E4E4E7] bg-white text-[13px] font-medium text-[#09090B] focus:outline-none focus:border-[#111111] cursor-pointer"
          >
            <option value="newest">Newest</option>
            <option value="price-asc">Price: Low to High</option>
            <option value="price-desc">Price: High to Low</option>
          </select>
        </div>

        <!-- Grid / List View Switcher -->
        <div role="group" aria-label="Layout View Toggle" class="inline-flex p-1 rounded-lg border border-[#E4E4E7] bg-[#FAFAFA]">
          <button
            id="gridViewBtn"
            onclick="setViewMode('grid')"
            title="Grid View"
            aria-label="Grid View"
            class="w-8 h-8 rounded-md flex items-center justify-center bg-[#111111] text-white transition-all cursor-pointer"
          >
            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
              <rect width="7" height="7" x="3" y="3" rx="1"/><rect width="7" height="7" x="14" y="3" rx="1"/><rect width="7" height="7" x="14" y="14" rx="1"/><rect width="7" height="7" x="3" y="14" rx="1"/>
            </svg>
          </button>
          <button
            id="listViewBtn"
            onclick="setViewMode('list')"
            title="List View"
            aria-label="List View"
            class="w-8 h-8 rounded-md flex items-center justify-center text-[#52525B] hover:text-[#09090B] transition-all cursor-pointer"
          >
            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
              <line x1="8" x2="21" y1="6" y2="6"/><line x1="8" x2="21" y1="12" y2="12"/><line x1="8" x2="21" y1="18" y2="18"/><line x1="3" x2="3.01" y1="6" y2="6"/><line x1="3" x2="3.01" y1="12" y2="12"/><line x1="3" x2="3.01" y1="18" y2="18"/>
            </svg>
          </button>
        </div>
      </div>
    </div>

    <!-- Property Listing Container (Responsive 3-Col Grid or List) -->
    <div id="propertyGrid" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-7">
      <!-- Dynamically Rendered Property Cards -->
    </div>

    <!-- Empty State (Shown if 0 properties match filters) -->
    <div id="emptyState" class="hidden py-20 px-6 text-center border border-[#E4E4E7] rounded-2xl bg-[#FAFAFA]">
      <div class="w-12 h-12 rounded-xl bg-white border border-[#E4E4E7] flex items-center justify-center mx-auto mb-4 text-[#09090B]">
        <svg class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
      </div>
      <h3 class="font-display text-lg font-semibold text-[#09090B]">No matching residences found</h3>
      <p class="text-[14px] text-[#71717A] max-w-md mx-auto mt-1.5">
        Adjust your price parameters, property classification, or location keywords to explore additional listings in our global portfolio.
      </p>
      <button onclick="resetAllFilters()" class="mt-6 h-10 px-5 rounded-lg bg-[#111111] hover:bg-[#27272A] text-white text-[13px] font-medium transition-colors">
        Reset All Filters
      </button>
    </div>

    <!-- =================================================================== -->
    <!-- 6. PAGINATION                                                       -->
    <!-- =================================================================== -->
    <nav id="paginationBar" aria-label="Property Listing Pagination" class="mt-14 pt-8 border-t border-[#E4E4E7] flex flex-col sm:flex-row items-center justify-between gap-4">
      <p id="paginationPageInfo" class="text-[13px] text-[#71717A] tabular-nums">Page 1 of 2</p>
      <div id="paginationControls" class="flex items-center gap-2">
        <!-- Dynamically rendered Previous, Numbered Pages, Next -->
      </div>
    </nav>
  </main>

  <!-- ===================================================================== -->
  <!-- 7. FOOTER                                                             -->
  <!-- ===================================================================== -->
  <footer id="siteFooter" class="bg-[#09090B] text-white border-t border-[#27272A]">
    <div class="max-w-[1360px] mx-auto px-4 sm:px-8 py-16 sm:py-20">
      <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-12 gap-10 lg:gap-8">
        
        <!-- Brand & Description (5 cols) -->
        <div class="lg:col-span-5 space-y-5">
          <div class="flex items-center gap-3.5">
            <div class="w-9 h-9 rounded-lg bg-white flex items-center justify-center">
              <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="#09090B" stroke-width="1.8" stroke-linecap="square">
                <path d="M4 20V4h16v16" />
                <path d="M4 12h10" />
                <path d="M9 20v-8h11" />
              </svg>
            </div>
            <div class="flex flex-col">
              <span class="font-display font-bold text-[16px] tracking-[0.18em] text-white leading-none">ESTATE LUXE</span>
              <span class="text-[9.5px] font-medium tracking-[0.24em] text-[#A1A1AA] mt-1.5 uppercase">International Realty</span>
            </div>
          </div>
          <p class="text-[14px] text-[#A1A1AA] leading-relaxed max-w-md">
            Representing the world’s most distinguished architectural residences, penthouses, and private estates across New York, London, Beverly Hills, Monaco, and Tokyo.
          </p>
          <!-- Social Media Icons -->
          <div class="flex items-center gap-3 pt-1">
            <a href="#" onclick="showToast('ESTATE LUXE on Instagram'); return false;" aria-label="Instagram" class="w-9 h-9 rounded-lg border border-[#27272A] hover:border-white flex items-center justify-center text-[#A1A1AA] hover:text-white transition-colors">
              <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><rect width="20" height="20" x="2" y="2" rx="5" ry="5"/><path d="M16 11.37A4 4 0 1 1 12.63 8 4 4 0 0 1 16 11.37z"/><line x1="17.5" x2="17.51" y1="6.5" y2="6.5"/></svg>
            </a>
            <a href="#" onclick="showToast('ESTATE LUXE on LinkedIn'); return false;" aria-label="LinkedIn" class="w-9 h-9 rounded-lg border border-[#27272A] hover:border-white flex items-center justify-center text-[#A1A1AA] hover:text-white transition-colors">
              <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M16 8a6 6 0 0 1 6 6v7h-4v-7a2 2 0 0 0-2-2 2 2 0 0 0-2 2v7h-4v-7a6 6 0 0 1 6-6z"/><rect width="4" height="12" x="2" y="9"/><circle cx="4" cy="4" r="2"/></svg>
            </a>
            <a href="#" onclick="showToast('ESTATE LUXE on X'); return false;" aria-label="X" class="w-9 h-9 rounded-lg border border-[#27272A] hover:border-white flex items-center justify-center text-[#A1A1AA] hover:text-white transition-colors">
              <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M4 4l11.733 16h4.267l-11.733 -16z"/><path d="M4 20l6.768 -6.768m2.46 -2.46l6.772 -6.772"/></svg>
            </a>
            <a href="#" onclick="showToast('ESTATE LUXE Architectural Films'); return false;" aria-label="YouTube" class="w-9 h-9 rounded-lg border border-[#27272A] hover:border-white flex items-center justify-center text-[#A1A1AA] hover:text-white transition-colors">
              <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M2.5 17a24.12 24.12 0 0 1 0-10 2 2 0 0 1 1.4-1.4 49.56 49.56 0 0 1 16.2 0A2 2 0 0 1 21.5 7a24.12 24.12 0 0 1 0 10 2 2 0 0 1-1.4 1.4 49.55 49.55 0 0 1-16.2 0A2 2 0 0 1 2.5 17"/><path d="m10 15 5-3-5-3z"/></svg>
            </a>
          </div>
        </div>

        <!-- Quick Links (3 cols) -->
        <div class="lg:col-span-3 space-y-4">
          <h4 class="text-[11px] font-semibold uppercase tracking-[0.18em] text-white">Quick Links</h4>
          <ul class="space-y-2.5 text-[13.5px] text-[#A1A1AA]">
            <li><a href="#properties" class="hover:text-white transition-colors">Featured Portfolio</a></li>
            <li><a href="#" onclick="filterQuickType('Villa'); return false;" class="hover:text-white transition-colors">Architectural Villas</a></li>
            <li><a href="#" onclick="filterQuickType('Apartment'); return false;" class="hover:text-white transition-colors">Sky Penthouses</a></li>
            <li><a href="#" onclick="showToast('Private Client Advisory'); return false;" class="hover:text-white transition-colors">Private Client Advisory</a></li>
            <li><a href="#" onclick="showToast('Global Offices Directory'); return false;" class="hover:text-white transition-colors">Global Offices</a></li>
          </ul>
        </div>

        <!-- Contact Information (4 cols) -->
        <div class="lg:col-span-4 space-y-4">
          <h4 class="text-[11px] font-semibold uppercase tracking-[0.18em] text-white">Global Headquarters</h4>
          <ul class="space-y-3 text-[13.5px] text-[#A1A1AA]">
            <li class="flex items-start gap-3">
              <svg class="w-4 h-4 text-white shrink-0 mt-1" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/></svg>
              <span>767 Fifth Avenue, Suite 4400<br/>New York, NY 10153, United States</span>
            </li>
            <li class="flex items-center gap-3">
              <svg class="w-4 h-4 text-white shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/></svg>
              <span class="tabular-nums">+1 (212) 555-0190</span>
            </li>
            <li class="flex items-center gap-3">
              <svg class="w-4 h-4 text-white shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><rect width="20" height="16" x="2" y="4" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/></svg>
              <span>concierge@estateluxe.com</span>
            </li>
          </ul>
        </div>
      </div>

      <!-- Bottom Copyright Bar -->
      <div class="mt-14 pt-8 border-t border-[#27272A] flex flex-col sm:flex-row items-center justify-between gap-4 text-[12.5px] text-[#71717A]">
        <p>© 2026 ESTATE LUXE International Realty. All rights reserved.</p>
        <div class="flex items-center gap-6">
          <a href="#" onclick="showToast('Privacy Policy'); return false;" class="hover:text-white transition-colors">Privacy Policy</a>
          <a href="#" onclick="showToast('Terms of Service'); return false;" class="hover:text-white transition-colors">Terms of Service</a>
          <a href="#" onclick="showToast('Fair Housing Statement'); return false;" class="hover:text-white transition-colors">Fair Housing</a>
        </div>
      </div>
    </div>
  </footer>

  <!-- ===================================================================== -->
  <!-- PROPERTY DETAILS MODAL                                                -->
  <!-- ===================================================================== -->
  <div id="propertyModal" class="fixed inset-0 z-50 hidden items-center justify-center p-4 sm:p-6 bg-black/55 backdrop-blur-[2px]">
    <div class="bg-white border border-[#E4E4E7] rounded-2xl w-full max-w-4xl max-h-[90vh] overflow-hidden flex flex-col shadow-modal animate-fade">
      <!-- Modal Top Header -->
      <div class="px-6 py-4 border-b border-[#E4E4E7] flex items-center justify-between shrink-0">
        <div class="flex items-center gap-2.5">
          <span id="modalRefCode" class="text-[11px] font-semibold uppercase tracking-[0.16em] text-[#71717A]">REF • EL-901</span>
          <span class="text-[#E4E4E7]">|</span>
          <span id="modalBadge" class="px-2 py-0.5 rounded text-[10.5px] font-semibold uppercase tracking-wider bg-[#111111] text-white">FOR SALE</span>
        </div>
        <button onclick="closePropertyModal()" class="w-9 h-9 rounded-lg border border-[#E4E4E7] hover:bg-[#FAFAFA] flex items-center justify-center text-[#09090B] transition-colors cursor-pointer" aria-label="Close modal">
          <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
        </button>
      </div>

      <!-- Modal Scrollable Content -->
      <div id="propertyModalBody" class="flex-1 overflow-y-auto p-6 sm:p-8 space-y-7">
        <!-- Populated dynamically -->
      </div>
    </div>
  </div>

  <!-- ===================================================================== -->
  <!-- CLIENT LOGIN / REGISTER MODAL                                         -->
  <!-- ===================================================================== -->
  <div id="authModal" class="fixed inset-0 z-50 hidden items-center justify-center p-4 bg-black/55 backdrop-blur-[2px]">
    <div class="bg-white border border-[#E4E4E7] rounded-2xl w-full max-w-md overflow-hidden shadow-modal animate-fade">
      <div class="px-6 py-5 border-b border-[#E4E4E7] flex items-center justify-between">
        <div>
          <span class="text-[10px] font-semibold uppercase tracking-[0.18em] text-[#71717A]">PRIVATE CLIENT PORTAL</span>
          <h3 id="authModalTitle" class="font-display text-lg font-semibold text-[#09090B] mt-0.5">Sign In to ESTATE LUXE</h3>
        </div>
        <button onclick="closeAuthModal()" class="w-8 h-8 rounded-lg border border-[#E4E4E7] hover:bg-[#FAFAFA] flex items-center justify-center text-[#09090B] cursor-pointer">
          <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
        </button>
      </div>
      <form onsubmit="submitAuthForm(event)" class="p-6 space-y-4">
        <div id="authNameField" class="hidden">
          <label class="block text-[12px] font-medium text-[#09090B] mb-1.5">Full Name</label>
          <input type="text" placeholder="Victoria Kensington" class="w-full h-10 px-3.5 rounded-lg border border-[#E4E4E7] text-[13.5px] focus:outline-none focus:border-[#111111]" />
        </div>
        <div>
          <label class="block text-[12px] font-medium text-[#09090B] mb-1.5">Email Address</label>
          <input type="email" required placeholder="client@domain.com" class="w-full h-10 px-3.5 rounded-lg border border-[#E4E4E7] text-[13.5px] focus:outline-none focus:border-[#111111]" />
        </div>
        <div>
          <label class="block text-[12px] font-medium text-[#09090B] mb-1.5">Password</label>
          <input type="password" required placeholder="••••••••••••" class="w-full h-10 px-3.5 rounded-lg border border-[#E4E4E7] text-[13.5px] focus:outline-none focus:border-[#111111]" />
        </div>
        <button type="submit" id="authSubmitBtn" class="w-full h-11 rounded-lg bg-[#111111] hover:bg-[#27272A] text-white text-[13.5px] font-medium transition-colors cursor-pointer">
          Continue
        </button>
        <p class="text-center text-[12.5px] text-[#71717A] pt-1">
          <span id="authSwitchPrompt">New to ESTATE LUXE?</span>
          <button type="button" id="authSwitchBtn" onclick="toggleAuthMode()" class="font-semibold text-[#09090B] underline underline-offset-2 ml-1 cursor-pointer">Create an account</button>
        </p>
      </form>
    </div>
  </div>

  <!-- Minimalist Monochrome Toast Notification -->
  <div id="toastBanner" class="fixed bottom-6 right-6 z-50 hidden items-center gap-3 bg-[#111111] text-white px-4 py-3 rounded-xl shadow-modal text-[13px] font-medium">
    <span class="w-2 h-2 rounded-full bg-white"></span>
    <span id="toastMessage">Notification</span>
  </div>

  <script>
    // =========================================================================
    // 1. CURATED LUXURY PROPERTY PORTFOLIO DATA (15 Properties)
    // =========================================================================
    const PROPERTIES = [
      {
        id: 'EL-101',
        title: 'The Obsidian Glass Villa',
        location: 'Beverly Hills, California',
        type: 'Villa',
        listingType: 'For Sale',
        price: 18500000,
        beds: 6,
        baths: 8,
        area: 9420,
        featuredOrder: 15,
        image: 'https://images.unsplash.com/photo-1600596542815-ffad4c1539a9?auto=format&fit=crop&w=1000&q=85',
        description: 'Cantilevered limestone and architectural steel estate offering 270-degree canyon-to-ocean panoramas, zero-edge infinity pool, subterranean gallery garage, and private wellness pavilion.',
        amenities: ['Infinity Lap Pool', 'Subterranean 6-Car Gallery', 'Private Screening Room', 'Sommelier Wine Vault', 'Smart Home Automation', 'Guest Casita'],
        agent: { name: 'Elena Rostova', title: 'Senior Partner, Beverly Hills', phone: '+1 (310) 555-0142' }
      },
      {
        id: 'EL-102',
        title: 'One Crosby Sky Penthouse',
        location: 'Tribeca, New York',
        type: 'Apartment',
        listingType: 'For Sale',
        price: 24900000,
        beds: 5,
        baths: 6,
        area: 7850,
        featuredOrder: 14,
        image: 'https://images.unsplash.com/photo-1600607687939-ce8a6c25118c?auto=format&fit=crop&w=1000&q=85',
        description: 'Full-floor triplex penthouse featuring 14-foot floor-to-ceiling bronze-framed windows, 2,400 sq ft of landscaped wraparound terraces, and direct keyed elevator entry.',
        amenities: ['Private Keyed Elevator', '2,400 Sq Ft Wrap Terrace', 'Boffi Chef Kitchen', '24/7 White-Glove Concierge', 'Private Spa & Sauna', 'Hudson River Views'],
        agent: { name: 'Julian Mercer', title: 'Managing Broker, Manhattan', phone: '+1 (212) 555-0188' }
      },
      {
        id: 'EL-103',
        title: 'Villa Belvedere Lakefront',
        location: 'Lake Como, Italy',
        type: 'Villa',
        listingType: 'For Sale',
        price: 21400000,
        beds: 7,
        baths: 8,
        area: 10200,
        featuredOrder: 13,
        image: 'https://images.unsplash.com/photo-1613490493576-7fde63acd811?auto=format&fit=crop&w=1000&q=85',
        description: 'Restored neoclassical waterfront sanctuary paired with minimalist Italian marble interiors, private deep-water boat house, and terraced cypress botanical gardens.',
        amenities: ['Private Boat House & Pier', 'Heated Lakefront Pool', 'Botanical Cypress Gardens', 'Staff Quarters', 'Helipad Access Nearby', 'Carrara Marble Spa'],
        agent: { name: 'Lorenzo Conti', title: 'Director, European Estates', phone: '+39 02 5550 192' }
      },
      {
        id: 'EL-104',
        title: 'Mayfair Eaton Square Residence',
        location: 'Belgravia, London',
        type: 'Apartment',
        listingType: 'For Rent',
        price: 48000,
        beds: 4,
        baths: 5,
        area: 4650,
        featuredOrder: 12,
        image: 'https://images.unsplash.com/photo-1600585154340-be6161a56a0c?auto=format&fit=crop&w=1000&q=85',
        description: 'Lateral Grade-II listed residence overlooking private garden squares, combining soaring Georgian proportions with museum-grade acoustic glazing and bespoke joinery.',
        amenities: ['Garden Square Access', 'Dedicated House Manager', 'Underground Valet Parking', 'Climate-Controlled Cellar', 'Lutron Lighting System', 'Private Lift'],
        agent: { name: 'Claire Vance-Kerr', title: 'Partner, London Prime', phone: '+44 20 7946 0821' }
      },
      {
        id: 'EL-105',
        title: 'Red Mountain Monolith',
        location: 'Aspen, Colorado',
        type: 'House',
        listingType: 'For Sale',
        price: 15200000,
        beds: 6,
        baths: 7,
        area: 8900,
        featuredOrder: 11,
        image: 'https://images.unsplash.com/photo-1512917774080-9991f1c4c750?auto=format&fit=crop&w=1000&q=85',
        description: 'Board-formed concrete and charred cedar mountain retreat engineered for year-round alpine living with direct views of Aspen Mountain and heated stone terraces.',
        amenities: ['Heated Snow-Melt Terraces', 'Ski-In / Ski-Out Access', 'Indoor-Outdoor Glass Pool', 'Oxygen-Enriched Suites', '4-Car Heated Garage', 'Cedar Dry Sauna'],
        agent: { name: 'Marcus Sterling', title: 'Alpine Portfolio Lead', phone: '+1 (970) 555-0164' }
      },
      {
        id: 'EL-106',
        title: 'Mercer Cast-Iron Flagship Loft',
        location: 'SoHo, New York',
        type: 'Commercial',
        listingType: 'For Rent',
        price: 36000,
        beds: 1,
        baths: 3,
        area: 6400,
        featuredOrder: 10,
        image: 'https://images.unsplash.com/photo-1600566753190-17f0baa2a6c3?auto=format&fit=crop&w=1000&q=85',
        description: 'Column-free architectural showroom and private family-office headquarters featuring original Corinthian cast-iron columns, 16-foot ceilings, and gallery lighting.',
        amenities: ['16-Ft Ceiling Clearance', 'Freight & Passenger Elevators', 'Private Street Entrance', 'Museum-Grade Track Lighting', 'Executive Boardroom', 'Catering Pantry'],
        agent: { name: 'Julian Mercer', title: 'Managing Broker, Manhattan', phone: '+1 (212) 555-0188' }
      },
      {
        id: 'EL-107',
        title: 'Star Island Contemporary Estate',
        location: 'Miami Beach, Florida',
        type: 'Villa',
        listingType: 'For Sale',
        price: 31000000,
        beds: 8,
        baths: 10,
        area: 13600,
        featuredOrder: 9,
        image: 'https://images.unsplash.com/photo-1600047509807-ba8f99d2cdde?auto=format&fit=crop&w=1000&q=85',
        description: 'Ultra-private Biscayne Bay compound with 120 feet of deep-water yacht frontage, travertine courtyards, and sunset roof deck overlooking the Miami skyline.',
        amenities: ['120-Ft Deep-Water Dock', 'Guard-Gated Island Security', 'Rooftop Sunset Lounge', 'Summer Kitchen & Cabana', 'Full-House Generator', 'Detached Guest Villa'],
        agent: { name: 'Marcus Sterling', title: 'Waterfront Specialist', phone: '+1 (305) 555-0199' }
      },
      {
        id: 'EL-108',
        title: 'Carré d’Or Panoramic Duplex',
        location: 'Monte Carlo, Monaco',
        type: 'Apartment',
        listingType: 'For Rent',
        price: 65000,
        beds: 4,
        baths: 4,
        area: 4120,
        featuredOrder: 8,
        image: 'https://images.unsplash.com/photo-1600573472550-8090b5e0745e?auto=format&fit=crop&w=1000&q=85',
        description: 'Steps from Casino Square, this contemporary duplex commands uninterrupted Mediterranean and Port Hercule vistas with 24-hour diplomatic-grade security.',
        amenities: ['Port Hercule Marina Views', '24/7 Security & Valet', 'Private Rooftop Plunge Pool', '3 Underground Parking Bays', 'Custom Minimalist Furnishings', 'Resident Spa Club'],
        agent: { name: 'Lorenzo Conti', title: 'Director, European Estates', phone: '+377 98 06 5510' }
      },
      {
        id: 'EL-109',
        title: 'Pacific Heights Limestone House',
        location: 'San Francisco, California',
        type: 'House',
        listingType: 'For Sale',
        price: 12750000,
        beds: 5,
        baths: 6,
        area: 6450,
        featuredOrder: 7,
        image: 'https://images.unsplash.com/photo-1605276374104-dee2a0ed3cd6?auto=format&fit=crop&w=1000&q=85',
        description: 'Four-level Gold Coast residence capturing Golden Gate Bridge views from a cantilevered glass solarium, walnut library, and landscaped south-facing garden.',
        amenities: ['Golden Gate Views', '4-Stop Glass Elevator', 'South-Facing Courtyard', 'Penthouse Solarium Lounge', 'Radiant Limestone Floors', '2-Car Garage'],
        agent: { name: 'Elena Rostova', title: 'Senior Partner, California', phone: '+1 (415) 555-0117' }
      },
      {
        id: 'EL-110',
        title: 'Minami-Aoyama Concrete Atelier',
        location: 'Minato-ku, Tokyo',
        type: 'House',
        listingType: 'For Sale',
        price: 11800000,
        beds: 4,
        baths: 4,
        area: 4380,
        featuredOrder: 6,
        image: 'https://images.unsplash.com/photo-1600210492486-724fe5c67fb0?auto=format&fit=crop&w=1000&q=85',
        description: 'Tadao-inspired exposed concrete and hinoki cypress residence tucked within a serene Aoyama lane, centered around an internal moss and water courtyard.',
        amenities: ['Internal Zen Water Courtyard', 'Hinoki Cypress Bath Suite', 'Seismic Base-Isolation', 'Subterranean Private Garage', 'Acoustic Tea Pavilion', 'ROPPONGI Skyline Terrace'],
        agent: { name: 'Kenji Takahashi', title: 'Managing Director, Tokyo', phone: '+81 3-5555-0184' }
      },
      {
        id: 'EL-111',
        title: 'Bahnhofstrasse Private Office Suite',
        location: 'Zürich, Switzerland',
        type: 'Commercial',
        listingType: 'For Rent',
        price: 29500,
        beds: 1,
        baths: 2,
        area: 3890,
        featuredOrder: 5,
        image: 'https://images.unsplash.com/photo-1497366216548-37526070297c?auto=format&fit=crop&w=1000&q=85',
        description: 'Discreet top-floor wealth management and family office premises on Bahnhofstrasse featuring Swiss oak paneling, vaulted archive room, and private terrace.',
        amenities: ['Biometric Access Control', 'Reinforced Vault Room', 'Lake Zürich Glimpses', 'Private Client Reception', 'Fiber-Optic Redundancy', 'Underground Executive Parking'],
        agent: { name: 'Claire Vance-Kerr', title: 'Partner, DACH Region', phone: '+41 44 555 01 90' }
      },
      {
        id: 'EL-112',
        title: 'Cap d’Antibes Pinewood Villa',
        location: 'French Riviera, France',
        type: 'Villa',
        listingType: 'For Rent',
        price: 55000,
        beds: 6,
        baths: 7,
        area: 7600,
        featuredOrder: 4,
        image: 'https://images.unsplash.com/photo-1600566753086-00f18fb6b3ea?auto=format&fit=crop&w=1000&q=85',
        description: 'Minimalist white-stucco Riviera villa set within two acres of umbrella pines, featuring a 25-meter mirror pool, outdoor cinema, and private cove access.',
        amenities: ['25m Mirror Swimming Pool', '2-Acre Pine Parkland', 'Private Staff & Chef Quarters', 'Outdoor Cinema Terrace', 'Tennis Court', '5 Mins to Eden-Roc'],
        agent: { name: 'Lorenzo Conti', title: 'Director, European Estates', phone: '+33 4 93 55 01 44' }
      },
      {
        id: 'EL-113',
        title: 'Chelsea High Line Duplex',
        location: 'West Chelsea, New York',
        type: 'Apartment',
        listingType: 'For Sale',
        price: 9450000,
        beds: 3,
        baths: 4,
        area: 3720,
        featuredOrder: 3,
        image: 'https://images.unsplash.com/photo-1600607687644-c7171b42498f?auto=format&fit=crop&w=1000&q=85',
        description: 'Architectural duplex loft adjacent to the High Line with double-height 21-foot living room, blackened steel staircase, and private planted loggia.',
        amenities: ['21-Ft Double-Height Salon', 'Private Planted Loggia', 'Custom Bulthaup Kitchen', '24-Hour Attended Lobby', 'Private Storage Vault', 'Gallery District Location'],
        agent: { name: 'Julian Mercer', title: 'Managing Broker, Manhattan', phone: '+1 (212) 555-0188' }
      },
      {
        id: 'EL-114',
        title: 'Malibu Carbon Beach Glass House',
        location: 'Malibu, California',
        type: 'House',
        listingType: 'For Rent',
        price: 42000,
        beds: 4,
        baths: 5,
        area: 4950,
        featuredOrder: 2,
        image: 'https://images.unsplash.com/photo-1512915922686-57c11dde9b6b?auto=format&fit=crop&w=1000&q=85',
        description: 'Directly on the sand at Carbon Beach with 60 feet of ocean frontage, retractable structural glass walls, teak sun deck, and beachfront spa.',
        amenities: ['60-Ft Direct Beach Frontage', 'Retractable Glass Walls', 'Beachfront Teak Deck', 'Oceanfront Primary Suite', 'Gated Courtyard Parking', 'Private Beach Stairs'],
        agent: { name: 'Elena Rostova', title: 'Senior Partner, Beverly Hills', phone: '+1 (310) 555-0142' }
      },
      {
        id: 'EL-115',
        title: 'Ginza Architectural Gallery Space',
        location: 'Chuo-ku, Tokyo',
        type: 'Commercial',
        listingType: 'For Sale',
        price: 16900000,
        beds: 1,
        baths: 2,
        area: 5280,
        featuredOrder: 1,
        image: 'https://images.unsplash.com/photo-1486406146926-c627a92ad1ab?auto=format&fit=crop&w=1000&q=85',
        description: 'Freehold trophy commercial gallery and flagship retail townhouse in Ginza featuring a minimalist travertine facade and triple-height atrium.',
        amenities: ['Freehold Ginza Title', 'Triple-Height Atrium', 'Private VIP Salon Floor', 'Dedicated Service Lift', 'Architectural Facade Lighting', 'High-Footfall Corner'],
        agent: { name: 'Kenji Takahashi', title: 'Managing Director, Tokyo', phone: '+81 3-5555-0184' }
      }
    ];

    // =========================================================================
    // 2. APPLICATION STATE
    // =========================================================================
    let state = {
      filtered: [...PROPERTIES],
      favorites: new Set(['EL-101', 'EL-102']),
      onlyFavorites: false,
      viewMode: 'grid', // 'grid' | 'list'
      currentPage: 1,
      itemsPerPage: 9,
      authMode: 'login'
    };

    // =========================================================================
    // 3. FILTERING, SORTING & PAGINATION ENGINE
    // =========================================================================
    function formatPrice(item) {
      const formatted = new Intl.NumberFormat('en-US', {
        style: 'currency',
        currency: 'USD',
        maximumFractionDigits: 0
      }).format(item.price);
      return item.listingType === 'For Rent' ? `${formatted} / mo` : formatted;
    }

    function handleListingTypeChange() {
      const listingType = document.getElementById('listingTypeSelect').value;
      const minInput = document.getElementById('minPriceInput');
      const maxInput = document.getElementById('maxPriceInput');
      if (listingType === 'For Rent') {
        minInput.step = 2500;
        maxInput.step = 5000;
      } else {
        minInput.step = 100000;
        maxInput.step = 500000;
      }
      applyFilters();
    }

    function applyFilters(e) {
      if (e) e.preventDefault();

      const query = document.getElementById('searchInput').value.trim().toLowerCase();
      const type = document.getElementById('typeSelect').value;
      const listingType = document.getElementById('listingTypeSelect').value;
      const minPrice = Number(document.getElementById('minPriceInput').value) || 0;
      const maxPrice = Number(document.getElementById('maxPriceInput').value) || Infinity;
      const minBeds = Number(document.getElementById('bedroomsSelect').value) || 0;
      const minBaths = Number(document.getElementById('bathroomsSelect').value) || 0;
      const sortBy = document.getElementById('sortSelect').value;

      let results = PROPERTIES.filter(prop => {
        const matchesQuery = !query ||
          prop.title.toLowerCase().includes(query) ||
          prop.location.toLowerCase().includes(query) ||
          prop.type.toLowerCase().includes(query) ||
          prop.id.toLowerCase().includes(query);

        const matchesType = type === 'All' || prop.type === type;
        const matchesListing = listingType === 'All' || prop.listingType === listingType;
        const matchesPrice = prop.price >= minPrice && prop.price <= maxPrice;
        const matchesBeds = prop.beds >= minBeds;
        const matchesBaths = prop.baths >= minBaths;
        const matchesFav = !state.onlyFavorites || state.favorites.has(prop.id);

        return matchesQuery && matchesType && matchesListing && matchesPrice && matchesBeds && matchesBaths && matchesFav;
      });

      // Sorting
      if (sortBy === 'price-asc') {
        results.sort((a, b) => a.price - b.price);
      } else if (sortBy === 'price-desc') {
        results.sort((a, b) => b.price - a.price);
      } else {
        results.sort((a, b) => b.featuredOrder - a.featuredOrder);
      }

      state.filtered = results;
      state.currentPage = 1;
      renderAll();
    }

    function resetAllFilters(e) {
      if (e) e.preventDefault();
      document.getElementById('searchInput').value = '';
      document.getElementById('typeSelect').value = 'All';
      document.getElementById('listingTypeSelect').value = 'All';
      document.getElementById('minPriceInput').value = '';
      document.getElementById('maxPriceInput').value = '';
      document.getElementById('bedroomsSelect').value = '0';
      document.getElementById('bathroomsSelect').value = '0';
      document.getElementById('sortSelect').value = 'newest';
      state.onlyFavorites = false;
      updateFavoritesUI();
      applyFilters();
      showToast('All search filters cleared');
    }

    function filterQuickType(typeName) {
      resetAllFilters();
      document.getElementById('typeSelect').value = typeName;
      applyFilters();
      document.getElementById('listingsAnchor').scrollIntoView({ behavior: 'smooth' });
    }

    // =========================================================================
    // 4. FAVORITES MANAGEMENT
    // =========================================================================
    function toggleFavorite(id, event) {
      if (event) event.stopPropagation();
      if (state.favorites.has(id)) {
        state.favorites.delete(id);
        showToast('Removed from saved properties');
      } else {
        state.favorites.add(id);
        showToast('Saved to your private collection');
      }
      updateFavoritesUI();
      if (state.onlyFavorites) {
        applyFilters();
      } else {
        renderProperties();
      }
    }

    function toggleFavoritesFilter() {
      state.onlyFavorites = !state.onlyFavorites;
      updateFavoritesUI();
      applyFilters();
    }

    function updateFavoritesUI() {
      const count = state.favorites.size;
      document.getElementById('savedCountBadge').textContent = count;
      document.getElementById('mobileSavedCount').textContent = count;

      const btn = document.getElementById('favFilterBtn');
      const pill = document.getElementById('savedFilterPill');
      const heart = document.getElementById('navHeartIcon');

      if (state.onlyFavorites) {
        btn.classList.add('bg-[#111111]', 'text-white', 'border-[#111111]');
        btn.classList.remove('bg-white', 'text-[#09090B]');
        heart.setAttribute('fill', '#FFFFFF');
        pill.classList.remove('hidden');
      } else {
        btn.classList.remove('bg-[#111111]', 'text-white', 'border-[#111111]');
        btn.classList.add('bg-white', 'text-[#09090B]');
        heart.setAttribute('fill', count > 0 ? '#111111' : 'none');
        pill.classList.add('hidden');
      }
    }

    // =========================================================================
    // 5. VIEW MODE & RENDERING
    // =========================================================================
    function setViewMode(mode) {
      state.viewMode = mode;
      const gridBtn = document.getElementById('gridViewBtn');
      const listBtn = document.getElementById('listViewBtn');
      const container = document.getElementById('propertyGrid');

      if (mode === 'grid') {
        gridBtn.className = 'w-8 h-8 rounded-md flex items-center justify-center bg-[#111111] text-white transition-all cursor-pointer';
        listBtn.className = 'w-8 h-8 rounded-md flex items-center justify-center text-[#52525B] hover:text-[#09090B] transition-all cursor-pointer';
        container.className = 'grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-7';
      } else {
        listBtn.className = 'w-8 h-8 rounded-md flex items-center justify-center bg-[#111111] text-white transition-all cursor-pointer';
        gridBtn.className = 'w-8 h-8 rounded-md flex items-center justify-center text-[#52525B] hover:text-[#09090B] transition-all cursor-pointer';
        container.className = 'flex flex-col gap-6';
      }
      renderProperties();
    }

    function renderAll() {
      renderProperties();
      renderPagination();
    }

    function renderProperties() {
      const grid = document.getElementById('propertyGrid');
      const emptyState = document.getElementById('emptyState');
      const total = state.filtered.length;

      document.getElementById('headerTotalCount').textContent = total;

      if (total === 0) {
        grid.innerHTML = '';
        emptyState.classList.remove('hidden');
        document.getElementById('resultsSummaryText').innerHTML = `Showing <span class="font-semibold text-[#09090B]">0</span> properties`;
        return;
      }

      emptyState.classList.add('hidden');

      const startIdx = (state.currentPage - 1) * state.itemsPerPage;
      const endIdx = Math.min(startIdx + state.itemsPerPage, total);
      const pageItems = state.filtered.slice(startIdx, endIdx);

      document.getElementById('resultsSummaryText').innerHTML =
        `Showing <span class="font-semibold text-[#09090B]">${startIdx + 1}–${endIdx}</span> of <span class="font-semibold text-[#09090B]">${total}</span> ${total === 1 ? 'property' : 'properties'}`;

      if (state.viewMode === 'grid') {
        grid.innerHTML = pageItems.map(prop => createGridCard(prop)).join('');
      } else {
        grid.innerHTML = pageItems.map(prop => createListCard(prop)).join('');
      }
    }

    function createGridCard(prop) {
      const isFav = state.favorites.has(prop.id);
      const isSale = prop.listingType === 'For Sale';

      return `
        <article class="property-card group bg-white border border-[#E4E4E7] hover:border-[#111111] rounded-2xl overflow-hidden flex flex-col justify-between transition-all duration-300 hover:shadow-card animate-fade">
          <div>
            <!-- Image Wrapper (16:10) -->
            <div onclick="openPropertyModal('${prop.id}')" class="relative aspect-[16/10] bg-[#F4F4F5] overflow-hidden cursor-pointer">
              <img
                src="${prop.image}"
                alt="${prop.title}"
                loading="lazy"
                class="property-photo w-full h-full object-cover"
                onerror="this.src='https://placehold.co/800x500/111111/FFFFFF?text=ESTATE+LUXE'"
              />
              <!-- Subtle bottom gradient for clean contrast -->
              <div class="absolute inset-0 bg-gradient-to-t from-black/25 via-transparent to-transparent pointer-events-none"></div>

              <!-- Top-Left Listing Status Badge -->
              <div class="absolute top-3.5 left-3.5 flex items-center gap-2">
                <span class="px-2.5 py-1 rounded-md text-[10.5px] font-semibold uppercase tracking-[0.12em] ${
                  isSale
                    ? 'bg-[#111111] text-white'
                    : 'bg-white/95 text-[#09090B] border border-[#E4E4E7]'
                }">
                  ${prop.listingType}
                </span>
                <span class="px-2.5 py-1 rounded-md text-[10.5px] font-medium bg-white/90 text-[#27272A] backdrop-blur-sm">
                  ${prop.type}
                </span>
              </div>

              <!-- Top-Right Favorite Heart Button -->
              <button
                onclick="toggleFavorite('${prop.id}', event)"
                aria-label="Save ${prop.title} to favorites"
                class="absolute top-3.5 right-3.5 w-9 h-9 rounded-full bg-white/95 hover:bg-white border border-[#E4E4E7] flex items-center justify-center text-[#09090B] transition-transform active:scale-90 cursor-pointer"
              >
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="${isFav ? '#111111' : 'none'}" stroke="#111111" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                  <path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"/>
                </svg>
              </button>
            </div>

            <!-- Card Content Body -->
            <div class="p-6">
              <!-- Prominent Price -->
              <div class="flex items-baseline justify-between gap-2">
                <span class="font-display text-[22px] font-bold tracking-tight text-[#09090B] tabular-nums">
                  ${formatPrice(prop)}
                </span>
                <span class="text-[11px] font-medium text-[#71717A] tabular-nums">${prop.id}</span>
              </div>

              <!-- Property Title -->
              <h2 onclick="openPropertyModal('${prop.id}')" class="font-display text-[17px] font-semibold text-[#09090B] mt-1.5 group-hover:underline underline-offset-4 cursor-pointer line-clamp-1">
                ${prop.title}
              </h2>

              <!-- Location with Map-Pin Icon -->
              <div class="flex items-center gap-1.5 mt-2 text-[13px] text-[#52525B]">
                <svg class="w-3.5 h-3.5 text-[#71717A] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                  <path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/>
                </svg>
                <span class="truncate">${prop.location}</span>
              </div>

              <!-- Specifications Strip -->
              <div class="mt-5 pt-4 border-t border-[#E4E4E7] grid grid-cols-3 gap-2 text-[12.5px] text-[#27272A] tabular-nums">
                <div class="flex items-center gap-1.5">
                  <svg class="w-4 h-4 text-[#71717A] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M2 4v16"/><path d="M2 8h18a2 2 0 0 1 2 2v10"/><path d="M2 17h20"/><path d="M6 8v9"/>
                  </svg>
                  <span><strong class="font-semibold text-[#09090B]">${prop.beds}</strong> ${prop.beds === 1 ? 'Bed' : 'Beds'}</span>
                </div>
                <div class="flex items-center gap-1.5 justify-center border-x border-[#E4E4E7]">
                  <svg class="w-4 h-4 text-[#71717A] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M9 6 6.5 3.5a1.5 1.5 0 0 0-1-.5C4.683 3 4 3.683 4 4.5V17a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-5"/><line x1="10" x2="8" y1="5" y2="7"/><line x1="2" x2="22" y1="12" y2="12"/><line x1="7" x2="7" y1="19" y2="21"/><line x1="17" x2="17" y1="19" y2="21"/>
                  </svg>
                  <span><strong class="font-semibold text-[#09090B]">${prop.baths}</strong> ${prop.baths === 1 ? 'Bath' : 'Baths'}</span>
                </div>
                <div class="flex items-center gap-1.5 justify-end">
                  <svg class="w-4 h-4 text-[#71717A] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M15 3h6v6"/><path d="M9 21H3v-6"/><path d="M21 3l-7 7"/><path d="M3 21l7-7"/>
                  </svg>
                  <span><strong class="font-semibold text-[#09090B]">${prop.area.toLocaleString()}</strong> sq ft</span>
                </div>
              </div>
            </div>
          </div>

          <!-- Card Footer CTA -->
          <div class="px-6 pb-6">
            <button
              onclick="openPropertyModal('${prop.id}')"
              class="w-full h-11 rounded-xl border border-[#111111] bg-white group-hover:bg-[#111111] text-[#09090B] group-hover:text-white text-[13px] font-medium transition-colors duration-200 flex items-center justify-center gap-2 cursor-pointer"
            >
              <span>View Details</span>
              <svg class="w-3.5 h-3.5 transition-transform group-hover:translate-x-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M5 12h14"/><path d="m12 5 7 7-7 7"/>
              </svg>
            </button>
          </div>
        </article>
      `;
    }

    function createListCard(prop) {
      const isFav = state.favorites.has(prop.id);
      const isSale = prop.listingType === 'For Sale';

      return `
        <article class="property-card group bg-white border border-[#E4E4E7] hover:border-[#111111] rounded-2xl overflow-hidden flex flex-col md:flex-row transition-all duration-300 hover:shadow-card animate-fade">
          <!-- Left Photo (Desktop 360px width) -->
          <div onclick="openPropertyModal('${prop.id}')" class="relative md:w-[360px] lg:w-[400px] aspect-[16/10] md:aspect-auto bg-[#F4F4F5] overflow-hidden shrink-0 cursor-pointer">
            <img
              src="${prop.image}"
              alt="${prop.title}"
              loading="lazy"
              class="property-photo w-full h-full object-cover"
              onerror="this.src='https://placehold.co/800x500/111111/FFFFFF?text=ESTATE+LUXE'"
            />
            <div class="absolute top-3.5 left-3.5 flex items-center gap-2">
              <span class="px-2.5 py-1 rounded-md text-[10.5px] font-semibold uppercase tracking-[0.12em] ${
                isSale ? 'bg-[#111111] text-white' : 'bg-white/95 text-[#09090B] border border-[#E4E4E7]'
              }">
                ${prop.listingType}
              </span>
              <span class="px-2.5 py-1 rounded-md text-[10.5px] font-medium bg-white/90 text-[#27272A]">${prop.type}</span>
            </div>
            <button
              onclick="toggleFavorite('${prop.id}', event)"
              aria-label="Save property"
              class="absolute top-3.5 right-3.5 w-9 h-9 rounded-full bg-white/95 border border-[#E4E4E7] flex items-center justify-center text-[#09090B] cursor-pointer"
            >
              <svg class="w-4 h-4" viewBox="0 0 24 24" fill="${isFav ? '#111111' : 'none'}" stroke="#111111" stroke-width="1.8">
                <path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"/>
              </svg>
            </button>
          </div>

          <!-- Right Content -->
          <div class="flex-1 p-6 sm:p-7 flex flex-col justify-between">
            <div>
              <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <h2 onclick="openPropertyModal('${prop.id}')" class="font-display text-xl font-semibold text-[#09090B] hover:underline underline-offset-4 cursor-pointer">
                  ${prop.title}
                </h2>
                <span class="font-display text-2xl font-bold text-[#09090B] tabular-nums shrink-0">${formatPrice(prop)}</span>
              </div>

              <div class="flex items-center gap-1.5 mt-1.5 text-[13.5px] text-[#52525B]">
                <svg class="w-3.5 h-3.5 text-[#71717A]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/></svg>
                <span>${prop.location}</span>
                <span class="mx-1.5 text-[#E4E4E7]">•</span>
                <span class="text-[12px] text-[#71717A] tabular-nums">Ref: ${prop.id}</span>
              </div>

              <p class="mt-3.5 text-[13.5px] text-[#52525B] leading-relaxed line-clamp-2">
                ${prop.description}
              </p>
            </div>

            <div class="mt-6 pt-4 border-t border-[#E4E4E7] flex flex-col sm:flex-row sm:items-center justify-between gap-4">
              <div class="flex items-center gap-6 text-[13px] text-[#27272A] tabular-nums">
                <span class="flex items-center gap-1.5">
                  <svg class="w-4 h-4 text-[#71717A]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M2 4v16"/><path d="M2 8h18a2 2 0 0 1 2 2v10"/><path d="M2 17h20"/><path d="M6 8v9"/></svg>
                  <strong class="font-semibold text-[#09090B]">${prop.beds}</strong> Beds
                </span>
                <span class="flex items-center gap-1.5">
                  <svg class="w-4 h-4 text-[#71717A]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M9 6 6.5 3.5a1.5 1.5 0 0 0-1-.5C4.683 3 4 3.683 4 4.5V17a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-5"/><line x1="2" x2="22" y1="12" y2="12"/></svg>
                  <strong class="font-semibold text-[#09090B]">${prop.baths}</strong> Baths
                </span>
                <span class="flex items-center gap-1.5">
                  <svg class="w-4 h-4 text-[#71717A]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M15 3h6v6"/><path d="M9 21H3v-6"/><path d="M21 3l-7 7"/><path d="M3 21l7-7"/></svg>
                  <strong class="font-semibold text-[#09090B]">${prop.area.toLocaleString()}</strong> sq ft
                </span>
              </div>

              <button
                onclick="openPropertyModal('${prop.id}')"
                class="h-10 px-6 rounded-xl bg-[#111111] hover:bg-[#27272A] text-white text-[13px] font-medium transition-colors inline-flex items-center justify-center gap-2 shrink-0 cursor-pointer"
              >
                <span>View Details</span>
                <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
              </button>
            </div>
          </div>
        </article>
      `;
    }

    // =========================================================================
    // 6. NUMBERED PAGINATION
    // =========================================================================
    function renderPagination() {
      const total = state.filtered.length;
      const totalPages = Math.max(1, Math.ceil(total / state.itemsPerPage));
      const bar = document.getElementById('paginationBar');

      if (total === 0) {
        bar.classList.add('hidden');
        return;
      }
      bar.classList.remove('hidden');

      document.getElementById('paginationPageInfo').textContent = `Page ${state.currentPage} of ${totalPages}`;

      const controls = document.getElementById('paginationControls');
      const prevDisabled = state.currentPage === 1;
      const nextDisabled = state.currentPage === totalPages;

      let buttonsHtml = `
        <button
          onclick="goToPage(${state.currentPage - 1})"
          ${prevDisabled ? 'disabled' : ''}
          class="h-10 px-3.5 rounded-lg border border-[#E4E4E7] text-[13px] font-medium inline-flex items-center gap-1.5 transition-colors ${
            prevDisabled
              ? 'bg-[#FAFAFA] text-[#A1A1AA] cursor-not-allowed'
              : 'bg-white text-[#09090B] hover:border-[#111111] cursor-pointer'
          }"
        >
          <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="m15 18-6-6 6-6"/></svg>
          <span>Previous</span>
        </button>
      `;

      for (let p = 1; p <= totalPages; p++) {
        const isActive = p === state.currentPage;
        buttonsHtml += `
          <button
            onclick="goToPage(${p})"
            aria-current="${isActive ? 'page' : 'false'}"
            class="w-10 h-10 rounded-lg text-[13px] font-semibold tabular-nums transition-colors cursor-pointer ${
              isActive
                ? 'bg-[#111111] text-white border border-[#111111]'
                : 'bg-white text-[#09090B] border border-[#E4E4E7] hover:border-[#111111]'
            }"
          >
            ${p}
          </button>
        `;
      }

      buttonsHtml += `
        <button
          onclick="goToPage(${state.currentPage + 1})"
          ${nextDisabled ? 'disabled' : ''}
          class="h-10 px-3.5 rounded-lg border border-[#E4E4E7] text-[13px] font-medium inline-flex items-center gap-1.5 transition-colors ${
            nextDisabled
              ? 'bg-[#FAFAFA] text-[#A1A1AA] cursor-not-allowed'
              : 'bg-white text-[#09090B] hover:border-[#111111] cursor-pointer'
          }"
        >
          <span>Next</span>
          <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="m9 18 6-6-6-6"/></svg>
        </button>
      `;

      controls.innerHTML = buttonsHtml;
    }

    function goToPage(page) {
      const totalPages = Math.max(1, Math.ceil(state.filtered.length / state.itemsPerPage));
      if (page < 1 || page > totalPages) return;
      state.currentPage = page;
      renderAll();
      document.getElementById('listingsAnchor').scrollIntoView({ behavior: 'smooth' });
    }

    // =========================================================================
    // 7. PROPERTY DETAIL & AUTH MODALS
    // =========================================================================
    function openPropertyModal(id) {
      const prop = PROPERTIES.find(p => p.id === id);
      if (!prop) return;

      const isFav = state.favorites.has(prop.id);
      document.getElementById('modalRefCode').textContent = `REF • ${prop.id} • ${prop.type.toUpperCase()}`;
      const badge = document.getElementById('modalBadge');
      badge.textContent = prop.listingType.toUpperCase();
      badge.className = prop.listingType === 'For Sale'
        ? 'px-2.5 py-0.5 rounded text-[10.5px] font-semibold uppercase tracking-wider bg-[#111111] text-white'
        : 'px-2.5 py-0.5 rounded text-[10.5px] font-semibold uppercase tracking-wider bg-[#FAFAFA] text-[#09090B] border border-[#E4E4E7]';

      document.getElementById('propertyModalBody').innerHTML = `
        <div class="rounded-xl overflow-hidden border border-[#E4E4E7] aspect-[16/9] bg-[#F4F4F5]">
          <img src="${prop.image}" alt="${prop.title}" class="w-full h-full object-cover" />
        </div>

        <div class="flex flex-col md:flex-row md:items-start justify-between gap-4">
          <div>
            <h2 class="font-display text-2xl sm:text-3xl font-bold text-[#09090B]">${prop.title}</h2>
            <p class="flex items-center gap-1.5 text-[14px] text-[#52525B] mt-1.5">
              <svg class="w-4 h-4 text-[#71717A]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/></svg>
              ${prop.location}
            </p>
          </div>
          <div class="md:text-right">
            <span class="text-[11px] font-semibold uppercase tracking-wider text-[#71717A] block">Offering Price</span>
            <span class="font-display text-2xl sm:text-3xl font-bold text-[#09090B] tabular-nums">${formatPrice(prop)}</span>
          </div>
        </div>

        <!-- Key Specs Bar -->
        <div class="grid grid-cols-3 gap-4 p-4 rounded-xl bg-[#FAFAFA] border border-[#E4E4E7] text-center tabular-nums">
          <div>
            <span class="text-[11px] font-medium uppercase tracking-wider text-[#71717A] block">Bedrooms</span>
            <span class="font-display text-lg font-bold text-[#09090B] mt-0.5 block">${prop.beds}</span>
          </div>
          <div class="border-x border-[#E4E4E7]">
            <span class="text-[11px] font-medium uppercase tracking-wider text-[#71717A] block">Bathrooms</span>
            <span class="font-display text-lg font-bold text-[#09090B] mt-0.5 block">${prop.baths}</span>
          </div>
          <div>
            <span class="text-[11px] font-medium uppercase tracking-wider text-[#71717A] block">Interior Area</span>
            <span class="font-display text-lg font-bold text-[#09090B] mt-0.5 block">${prop.area.toLocaleString()} sq ft</span>
          </div>
        </div>

        <!-- Architectural Overview -->
        <div>
          <h3 class="text-[12px] font-semibold uppercase tracking-[0.14em] text-[#71717A] mb-2">Architectural Overview</h3>
          <p class="text-[14.5px] text-[#27272A] leading-relaxed">${prop.description}</p>
        </div>

        <!-- Amenities Grid -->
        <div>
          <h3 class="text-[12px] font-semibold uppercase tracking-[0.14em] text-[#71717A] mb-3">Distinguished Features &amp; Amenities</h3>
          <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-2.5">
            ${prop.amenities.map(item => `
              <div class="flex items-center gap-2 px-3 py-2 rounded-lg border border-[#E4E4E7] bg-white text-[13px] text-[#09090B]">
                <span class="w-1.5 h-1.5 rounded-full bg-[#111111] shrink-0"></span>
                <span>${item}</span>
              </div>
            `).join('')}
          </div>
        </div>

        <!-- Private Inquiry & Advisor Card -->
        <div class="p-5 rounded-xl border border-[#E4E4E7] bg-[#FAFAFA] flex flex-col sm:flex-row sm:items-center justify-between gap-4">
          <div>
            <span class="text-[10.5px] font-semibold uppercase tracking-[0.14em] text-[#71717A]">Exclusive Representation</span>
            <p class="font-display text-[16px] font-bold text-[#09090B] mt-0.5">${prop.agent.name}</p>
            <p class="text-[12.5px] text-[#52525B]">${prop.agent.title} • <span class="tabular-nums">${prop.agent.phone}</span></p>
          </div>
          <div class="flex items-center gap-2.5">
            <button onclick="toggleFavorite('${prop.id}'); openPropertyModal('${prop.id}');" class="h-10 px-4 rounded-lg border border-[#E4E4E7] bg-white hover:border-[#111111] text-[13px] font-medium text-[#09090B] cursor-pointer">
              ${isFav ? 'Saved ✓' : 'Save Residence'}
            </button>
            <button onclick="closePropertyModal(); showToast('Private viewing request sent to ${prop.agent.name}');" class="h-10 px-5 rounded-lg bg-[#111111] hover:bg-[#27272A] text-white text-[13px] font-medium cursor-pointer">
              Schedule Private Tour
            </button>
          </div>
        </div>
      `;

      const modal = document.getElementById('propertyModal');
      modal.classList.remove('hidden');
      modal.classList.add('flex');
    }

    function closePropertyModal() {
      const modal = document.getElementById('propertyModal');
      modal.classList.add('hidden');
      modal.classList.remove('flex');
    }

    function openAuthModal(mode) {
      state.authMode = mode;
      const isRegister = mode === 'register';
      document.getElementById('authModalTitle').textContent = isRegister ? 'Create Private Client Account' : 'Sign In to ESTATE LUXE';
      document.getElementById('authNameField').classList.toggle('hidden', !isRegister);
      document.getElementById('authSubmitBtn').textContent = isRegister ? 'Register Account' : 'Sign In';
      document.getElementById('authSwitchPrompt').textContent = isRegister ? 'Already registered?' : 'New to ESTATE LUXE?';
      document.getElementById('authSwitchBtn').textContent = isRegister ? 'Sign in' : 'Create an account';

      const modal = document.getElementById('authModal');
      modal.classList.remove('hidden');
      modal.classList.add('flex');
    }

    function closeAuthModal() {
      const modal = document.getElementById('authModal');
      modal.classList.add('hidden');
      modal.classList.remove('flex');
    }

    function toggleAuthMode() {
      openAuthModal(state.authMode === 'login' ? 'register' : 'login');
    }

    function submitAuthForm(e) {
      e.preventDefault();
      closeAuthModal();
      showToast(state.authMode === 'register' ? 'Welcome to ESTATE LUXE Private Client Portal' : 'Authenticated successfully');
    }

    function toggleMobileMenu() {
      document.getElementById('mobileMenu').classList.toggle('hidden');
    }

    let toastTimeout;
    function showToast(msg) {
      const banner = document.getElementById('toastBanner');
      document.getElementById('toastMessage').textContent = msg;
      banner.classList.remove('hidden');
      banner.classList.add('flex');
      clearTimeout(toastTimeout);
      toastTimeout = setTimeout(() => {
        banner.classList.add('hidden');
        banner.classList.remove('flex');
      }, 3000);
    }

    // Close modals on Escape key or backdrop click
    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape') {
        closePropertyModal();
        closeAuthModal();
      }
    });

    document.getElementById('propertyModal').addEventListener('click', (e) => {
      if (e.target.id === 'propertyModal') closePropertyModal();
    });

    document.getElementById('authModal').addEventListener('click', (e) => {
      if (e.target.id === 'authModal') closeAuthModal();
    });

    // Initialize Page
    window.addEventListener('DOMContentLoaded', () => {
      updateFavoritesUI();
      applyFilters();
    });
  </script>
</body>
</html>