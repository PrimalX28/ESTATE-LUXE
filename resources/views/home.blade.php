<!DOCTYPE html>
<html lang="en" class="scroll-smooth">
<head>
  <!-- Viewport configuration for responsive layout across mobile, tablet, and desktop -->
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <meta name="csrf-token" content="{{ csrf_token() }}" />
  <title>ESTATE LUXE — Contemporary Architectural Real Estate</title>

  <!-- Google Fonts: Plus Jakarta Sans (headings 400-700) & Inter (body 400-600) -->
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link
    href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap"
    rel="stylesheet"
  />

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
      padding-block: 88px;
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
      height: 100%;
      object-fit: cover;
      display: block;
      transition: transform 0.85s cubic-bezier(0.22, 1, 0.36, 1), opacity 0.45s ease;
    }

    .arch-photo-frame .arch-fallback-art {
      width: 100%;
      height: 100%;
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
      padding: 24px;
    }

    .arch-card-footer {
      margin-top: auto;
      padding-top: 16px;
      border-top: 1px solid #E2E8F0;
      display: flex;
      flex-wrap: wrap;
      align-items: center;
      justify-content: space-between;
      gap: 12px;
    }

    /* Equal-height 2-column CSS Grid on desktop, 1fr on mobile */
    .arch-portfolio-grid {
      display: grid;
      grid-template-columns: minmax(0, 1fr);
      gap: 32px;
      align-items: stretch;
    }

    @media (min-width: 768px) {
      .arch-portfolio-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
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
</head>

<body class="bg-canvas text-primary selection:bg-accent/20 selection:text-primary">

  <!-- =====================================================================
       1. NAVIGATION HEADER
       Lightweight top bar: ESTATE LUXE wordmark, Discover Properties,
       About Us, Contact, Sign In, and single Explore Properties CTA.
  ====================================================================== -->
  <header
    id="mainHeader"
    class="fixed top-0 left-0 right-0 z-40 transition-all duration-300 border-b border-transparent text-white"
  >
    <div class="arch-container h-20 flex items-center justify-between gap-6">
      @php
        $navbarUser = auth()->user();
        $navbarActiveRole = $navbarUser
            ? \App\Support\AdminDashboardAccess::activeRole($navbarUser)
            : null;
        $isCustomerNavigation = $navbarActiveRole?->name === \App\Support\CustomerRole::NAME;
      @endphp

      <!-- ESTATE LUXE Architectural Wordmark -->
      <a
        href="{{ route('home') }}"
        id="brandLogoLink"
        class="group flex items-center gap-3 shrink-0 focus:outline-none"
        aria-label="ESTATE LUXE Home"
      >
        <svg
          width="20"
          height="20"
          viewBox="0 0 24 24"
          fill="none"
          xmlns="http://www.w3.org/2000/svg"
          class="shrink-0"
          aria-hidden="true"
        >
          <rect x="2" y="3" width="12" height="18" stroke="currentColor" stroke-width="1.35" />
          <line x1="14" y1="10" x2="22" y2="10" stroke="#B49155" stroke-width="1.35" />
          <rect x="14" y="10" width="8" height="11" stroke="currentColor" stroke-width="1.35" />
        </svg>
        <span class="font-display text-sm font-bold tracking-[0.24em] uppercase">
          ESTATE LUXE
        </span>
      </a>

      @auth
        @if ($isCustomerNavigation)
          <!-- Customer Desktop Navigation -->
          <nav aria-label="Primary Navigation" class="hidden xl:flex items-center gap-5 text-[11px] font-medium tracking-[0.12em] uppercase">
            <a href="{{ route('home') }}" class="nav-item hover:text-accent transition-colors py-1">
              Home
            </a>
            <a href="{{ route('role.properties.index', ['roleSlug' => \App\Support\AdminDashboardAccess::slugFor($navbarActiveRole)]) }}" class="nav-item hover:text-accent transition-colors py-1">
              Properties
            </a>
            <a href="{{ route('role.favorites.index', ['roleSlug' => \App\Support\AdminDashboardAccess::slugFor($navbarActiveRole)]) }}" class="nav-item hover:text-accent transition-colors py-1">
              My Favorites
            </a>
            <a href="{{ route('role.inquiries.index', ['roleSlug' => \App\Support\AdminDashboardAccess::slugFor($navbarActiveRole)]) }}" class="nav-item hover:text-accent transition-colors py-1">
              My Inquiries
            </a>
            <a href="{{ route('role.appointments.index', ['roleSlug' => \App\Support\AdminDashboardAccess::slugFor($navbarActiveRole)]) }}" class="nav-item hover:text-accent transition-colors py-1">
              My Appointments
            </a>
            <a href="{{ route('role.transactions.index', ['roleSlug' => \App\Support\AdminDashboardAccess::slugFor($navbarActiveRole)]) }}" class="nav-item hover:text-accent transition-colors py-1">
              My Transactions
            </a>
            <a href="{{ \App\Support\AdminDashboardAccess::profileUrlFor($navbarUser) }}" class="nav-item hover:text-accent transition-colors py-1 flex items-center gap-3">
              <x-icon name="user-round" class="h-4 w-4" />
              My Profile
            </a>
          </nav>

          <div class="hidden xl:flex items-center gap-6 shrink-0">
            <form method="POST" action="{{ route('logout') }}">
              @csrf
              <button type="submit" class="nav-item hover:text-accent transition-colors py-1 uppercase">
                Logout
              </button>
            </form>
          </div>
        @else
          <!-- Admin / Agent Desktop Navigation -->
          <nav aria-label="Primary Navigation" class="hidden xl:flex items-center gap-7 text-[11px] font-medium tracking-[0.12em] uppercase">
            <a href="#discover" data-nav-filter="ALL" class="nav-item hover:text-accent transition-colors py-1">
              Discover Properties
            </a>
            <a href="#about" class="nav-item hover:text-accent transition-colors py-1">
              About Us
            </a>
            <a href="#contact" class="nav-item hover:text-accent transition-colors py-1">
              Contact
            </a>
          </nav>

          <div class="hidden xl:flex items-center gap-6 shrink-0">
            <a
              href="{{ auth()->check() ? route('profile.edit') : route('login') }}"
              id="openSignInBtn"
              class="text-[11px] font-medium tracking-[0.12em] uppercase hover:text-accent transition-colors py-1"
            >
              {{ auth()->check() ? 'My Account' : 'Sign In' }}
            </a>
            <a
              href="#discover"
              id="headerExploreCta"
              class="text-[11px] font-semibold tracking-[0.12em] uppercase px-5 py-2.5 bg-white text-primary hover:bg-canvas rounded-none transition-colors"
            >
              Explore Properties
            </a>
          </div>
        @endif
      @else
        <!-- Guest Desktop Navigation -->
        <nav aria-label="Primary Navigation" class="hidden xl:flex items-center gap-7 text-[11px] font-medium tracking-[0.12em] uppercase">
          <a href="{{ route('home') }}" class="nav-item hover:text-accent transition-colors py-1">
            Home
          </a>
          <a href="{{ route('home') }}#discover" data-nav-filter="ALL" class="nav-item hover:text-accent transition-colors py-1">
            Properties
          </a>
          <a href="{{ route('home') }}#about" class="nav-item hover:text-accent transition-colors py-1">
            About
          </a>
          <a href="{{ route('home') }}#contact" class="nav-item hover:text-accent transition-colors py-1">
            Contact
          </a>
        </nav>

        <div class="hidden xl:flex items-center gap-6 shrink-0">
          <a
            href="{{ route('login') }}"
            id="openSignInBtn"
            class="text-[11px] font-medium tracking-[0.12em] uppercase hover:text-accent transition-colors py-1"
          >
            Login
          </a>
          <a
            href="{{ route('register') }}"
            id="openRegisterBtn"
            class="text-[11px] font-semibold tracking-[0.12em] uppercase px-5 py-2.5 bg-white text-primary hover:bg-canvas rounded-none transition-colors"
          >
            Register
          </a>
        </div>
      @endauth

      <!-- Mobile / Tablet Menu Trigger -->
      <button
        type="button"
        id="mobileMenuToggle"
        aria-label="Open Navigation Menu"
        aria-expanded="false"
        class="xl:hidden p-2.5 rounded-none border border-current/25 hover:border-accent transition-colors"
      >
        <svg id="mobileMenuIconOpen" class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
          <path stroke-linecap="square" d="M4 7h16M4 12h16M4 17h16" />
        </svg>
        <svg id="mobileMenuIconClose" class="w-5 h-5 hidden" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
          <path stroke-linecap="square" d="M6 6l12 12M18 6L6 18" />
        </svg>
      </button>
    </div>

      <!-- Mobile / Tablet Navigation Drawer -->
    <div
      id="mobileDrawer"
      class="hidden xl:hidden bg-surface text-primary border-t border-hairline arch-container py-6 space-y-5"
    >
      @auth
        @if ($isCustomerNavigation)
          <div class="flex flex-col space-y-3 text-xs font-medium uppercase tracking-[0.12em]">
            <a href="{{ route('home') }}" class="mobile-nav-link py-2 border-b border-hairline/70">
              Home
            </a>
            <a href="{{ route('role.properties.index', ['roleSlug' => \App\Support\AdminDashboardAccess::slugFor($navbarActiveRole)]) }}" class="mobile-nav-link py-2 border-b border-hairline/70">
              Properties
            </a>
            <a href="{{ route('role.favorites.index', ['roleSlug' => \App\Support\AdminDashboardAccess::slugFor($navbarActiveRole)]) }}" class="mobile-nav-link py-2 border-b border-hairline/70">
              My Favorites
            </a>
            <a href="{{ route('role.inquiries.index', ['roleSlug' => \App\Support\AdminDashboardAccess::slugFor($navbarActiveRole)]) }}" class="mobile-nav-link py-2 border-b border-hairline/70">
              My Inquiries
            </a>
            <a href="{{ route('role.appointments.index', ['roleSlug' => \App\Support\AdminDashboardAccess::slugFor($navbarActiveRole)]) }}" class="mobile-nav-link py-2 border-b border-hairline/70">
              My Appointments
            </a>
            <a href="{{ route('role.transactions.index', ['roleSlug' => \App\Support\AdminDashboardAccess::slugFor($navbarActiveRole)]) }}" class="mobile-nav-link py-2 border-b border-hairline/70">
              My Transactions
            </a>
            <a href="{{ \App\Support\AdminDashboardAccess::profileUrlFor($navbarUser) }}" class="mobile-nav-link py-2 border-b border-hairline/70 flex items-center gap-3">
              <x-icon name="user-round" class="h-4 w-4" />
              My Profile
            </a>
          </div>
          <div class="pt-1">
            <form method="POST" action="{{ route('logout') }}">
              @csrf
              <button type="submit" class="mobile-nav-link w-full text-left py-2 text-xs font-medium uppercase tracking-[0.12em]">
                Logout
              </button>
            </form>
          </div>
        @else
          <div class="flex flex-col space-y-3 text-xs font-medium uppercase tracking-[0.12em]">
            <a href="#discover" data-nav-filter="ALL" class="mobile-nav-link py-2 border-b border-hairline/70">
              Discover Properties
            </a>
            <a href="#about" class="mobile-nav-link py-2 border-b border-hairline/70">
              About Us
            </a>
            <a href="#contact" class="mobile-nav-link py-2 border-b border-hairline/70">
              Contact
            </a>
          </div>
          <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3 pt-1">
            <a
              href="{{ auth()->check() ? route('profile.edit') : route('login') }}"
              id="mobileSignInBtn"
              class="flex-1 text-center py-3 px-4 text-xs font-medium uppercase tracking-[0.12em] border border-hairline text-primary hover:border-primary rounded-none transition-colors"
            >
              {{ auth()->check() ? 'My Account' : 'Sign In' }}
            </a>
            <a
              href="#discover"
              class="mobile-nav-link flex-1 text-center py-3 px-4 text-xs font-semibold uppercase tracking-[0.12em] bg-primary text-white rounded-none"
            >
              Explore Properties
            </a>
          </div>
        @endif
      @else
        <div class="flex flex-col space-y-3 text-xs font-medium uppercase tracking-[0.12em]">
          <a href="{{ route('home') }}" class="mobile-nav-link py-2 border-b border-hairline/70">
            Home
          </a>
          <a href="{{ route('home') }}#discover" data-nav-filter="ALL" class="mobile-nav-link py-2 border-b border-hairline/70">
            Properties
          </a>
          <a href="{{ route('home') }}#about" class="mobile-nav-link py-2 border-b border-hairline/70">
            About
          </a>
          <a href="{{ route('home') }}#contact" class="mobile-nav-link py-2 border-b border-hairline/70">
            Contact
          </a>
        </div>
        <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3 pt-1">
          <a
            href="{{ route('login') }}"
            id="mobileSignInBtn"
            class="flex-1 text-center py-3 px-4 text-xs font-medium uppercase tracking-[0.12em] border border-hairline text-primary hover:border-primary rounded-none transition-colors"
          >
            Login
          </a>
          <a
            href="{{ route('register') }}"
            class="mobile-nav-link flex-1 text-center py-3 px-4 text-xs font-semibold uppercase tracking-[0.12em] bg-primary text-white rounded-none"
          >
            Register
          </a>
        </div>
      @endauth
    </div>
  </header>

  <main id="top">
    <!-- =====================================================================
         2. FULL-BLEED ARCHITECTURAL HERO SECTION
         Restrained typography, architectural framing lines, and clear space.
    ====================================================================== -->
    <section class="relative min-h-[90vh] lg:min-h-[94vh] flex items-end bg-primary text-white overflow-hidden pt-20">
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
          style="background: linear-gradient(95deg, rgba(15,23,42,0.82) 0%, rgba(15,23,42,0.42) 52%, rgba(15,23,42,0.08) 100%);"
        ></div>
        <div
          class="absolute inset-0"
          style="background: linear-gradient(180deg, rgba(15,23,42,0.34) 0%, rgba(15,23,42,0.0) 38%, rgba(15,23,42,0.78) 100%);"
        ></div>
      </div>

      <!-- Quiet Architectural Content & Monograph Elevation Line -->
      <div class="relative z-10 arch-container pb-16 sm:pb-20 lg:pb-24 pt-28">
        <div class="max-w-2xl space-y-6">
          <div class="flex items-center gap-3 text-[11px] font-medium uppercase tracking-[0.2em] text-accent">
            <span class="w-7 h-[1px] bg-accent"></span>
            <span>Architectural Monograph</span>
          </div>

          <h1 class="font-display text-4xl sm:text-5xl lg:text-[4.35rem] font-semibold tracking-[-0.03em] leading-[1.05] text-white">
            Residences conceived as enduring architecture.
          </h1>

          <p class="text-base sm:text-lg text-slate-200/85 leading-[1.65] max-w-lg font-normal">
            Quiet proportions, honest materials, and light shaped over time.
          </p>

          <div class="flex flex-wrap items-center gap-7 pt-3">
            <a
              href="#discover"
              class="inline-flex items-center justify-center gap-3 px-6 py-3.5 bg-white text-primary text-xs font-semibold uppercase tracking-[0.12em] rounded-none hover:bg-canvas transition-colors"
            >
              <span>Explore Properties</span>
              <span aria-hidden="true">→</span>
            </a>

            <button
              type="button"
              id="heroConsultationBtn"
              class="editorial-link text-xs font-medium uppercase tracking-[0.14em] text-slate-200 hover:text-accent transition-colors py-2"
            >
              <span>Private Consultation</span>
            </button>
          </div>
        </div>

        <!-- Minimal Architectural Datum Line -->
        <div class="mt-14 pt-5 border-t border-white/15 flex flex-wrap items-center justify-between gap-4 text-[11px] uppercase tracking-[0.16em] text-slate-300/80 tabular-nums-strict">
          <span>Selected Works · Acquisition &amp; Lease</span>
          <span class="text-accent">EL.01 — EL.06</span>
        </div>
      </div>
    </section>

    <!-- =====================================================================
         3. MINIMALIST ASYMMETRIC ARCHITECTURAL PORTFOLIO ("DISCOVER PROPERTIES")
         Equal-height grid plates, uniform 16:10 framing, aligned footers, and
         interactive Buy/Rent + typology filtering.
    ====================================================================== -->
    <section id="discover" class="arch-container arch-section-pad">
      <!-- Section Header -->
      <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-8 pb-10 border-b border-hairline">
        <div class="space-y-4 max-w-2xl min-w-0">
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

      <!-- Equal-Height Two-Column Featured Pair -->
      <div class="arch-portfolio-grid mt-12">
        <!-- Featured Residence Plate 01 -->
        <article class="arch-card">
          <div class="arch-photo-frame relative">
            <img
              src="https://images.unsplash.com/photo-1600607687939-ce8a6c25118c?auto=format&fit=crop&w=1600&q=85"
              alt="Charred cedar and basalt architectural residence with courtyard reflection pool"
              onerror="this.style.display='none'; this.nextElementSibling.classList.remove('hidden');"
            />
            <div class="arch-fallback-art hidden bg-secondary flex items-center justify-center text-slate-300 text-xs uppercase tracking-widest">
              The Cedar &amp; Basalt Pavilion
            </div>
          </div>

          <div class="arch-card-body space-y-5">
            <div class="space-y-2.5">
              <div class="flex items-center justify-between gap-4 text-[11px] font-medium text-muted uppercase tracking-[0.14em] tabular-nums-strict">
                <span>Buy · Kyoto</span>
                <span>EL-402</span>
              </div>
              <h3 class="font-display text-2xl font-semibold tracking-[-0.02em] text-primary">
                The Cedar &amp; Basalt Pavilion
              </h3>
              <p class="text-sm text-secondary/85 leading-[1.7]">
                Stepped volcanic ridge, charred cedar screens, and honed basalt floors enclosing a quiet water court.
              </p>
            </div>

            <div class="arch-card-footer">
              <div class="flex flex-wrap items-center gap-4 text-xs text-muted tabular-nums-strict">
                <span class="text-primary font-semibold text-sm">$6,450,000</span>
                <span>615 m²</span>
                <span>4 Bed · 4.5 Bath</span>
              </div>
              <button
                type="button"
                data-open-property="prop-cedar-basalt"
                class="editorial-link text-xs font-semibold uppercase tracking-[0.12em] text-primary hover:text-accent transition-colors"
              >
                <span>Inspect Dossier</span>
                <span aria-hidden="true">→</span>
              </button>
            </div>
          </div>
        </article>

        <!-- Featured Residence Plate 02 -->
        <article class="arch-card">
          <div class="arch-photo-frame relative">
            <img
              src="https://images.unsplash.com/photo-1600566753376-12c8ab7fb75b?auto=format&fit=crop&w=1400&q=85"
              alt="Minimalist penthouse interior with tall glazing, oak cabinetry, and calm daylight"
              onerror="this.style.display='none'; this.nextElementSibling.classList.remove('hidden');"
            />
            <div class="arch-fallback-art hidden bg-secondary flex items-center justify-center text-slate-300 text-xs uppercase tracking-widest">
              Crosby Cast-Iron Penthouse
            </div>
          </div>

          <div class="arch-card-body space-y-5">
            <div class="space-y-2.5">
              <div class="flex items-center justify-between gap-4 text-[11px] font-medium text-muted uppercase tracking-[0.14em] tabular-nums-strict">
                <span>Rent · New York</span>
                <span>EL-518</span>
              </div>
              <h3 class="font-display text-2xl font-semibold tracking-[-0.02em] text-primary">
                Crosby Cast-Iron Penthouse
              </h3>
              <p class="text-sm text-secondary/85 leading-[1.7]">
                Full-floor loft with 3.8m ceilings, smoked oak millwork, and a planted roof terrace in Tribeca.
              </p>
            </div>

            <div class="arch-card-footer">
              <div class="flex flex-wrap items-center gap-4 text-xs text-muted tabular-nums-strict">
                <span class="text-primary font-semibold text-sm">$28,500 / mo</span>
                <span>390 m²</span>
                <span>3 Bed · 3.5 Bath</span>
              </div>
              <button
                type="button"
                data-open-property="prop-crosby-penthouse"
                class="editorial-link text-xs font-semibold uppercase tracking-[0.12em] text-primary hover:text-accent transition-colors"
              >
                <span>Inspect Dossier</span>
                <span aria-hidden="true">→</span>
              </button>
            </div>
          </div>
        </article>
      </div>

      <!-- Interactive Filter Bar & Equal-Height Catalog Grid -->
      <div class="mt-20 pt-10 border-t border-hairline">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-5 mb-8">
          <!-- Mode Tabs: All / Buy / Rent -->
          <div class="inline-flex items-center bg-surface border border-hairline p-0.5 rounded-none self-start" role="tablist" aria-label="Listing Tenure Filter">
            <button
              type="button"
              role="tab"
              aria-selected="true"
              data-tenure-filter="ALL"
              class="tenure-btn px-4 py-2 text-[11px] font-semibold uppercase tracking-[0.12em] rounded-none bg-primary text-white transition-colors"
            >
              All
            </button>
            <button
              type="button"
              role="tab"
              aria-selected="false"
              data-tenure-filter="BUY"
              class="tenure-btn px-4 py-2 text-[11px] font-semibold uppercase tracking-[0.12em] rounded-none text-secondary hover:text-primary transition-colors"
            >
              Buy
            </button>
            <button
              type="button"
              role="tab"
              aria-selected="false"
              data-tenure-filter="RENT"
              class="tenure-btn px-4 py-2 text-[11px] font-semibold uppercase tracking-[0.12em] rounded-none text-secondary hover:text-primary transition-colors"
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
              class="bg-surface border border-hairline text-primary text-xs font-medium uppercase tracking-[0.08em] px-4 py-2.5 rounded-none focus:outline-none focus:border-primary"
            >
              <option value="ALL">All Typologies</option>
              <option value="Coastal & Villa">Coastal &amp; Villa</option>
              <option value="Urban Penthouse">Urban Penthouse</option>
              <option value="Pavilion & Estate">Pavilion &amp; Estate</option>
            </select>

            <span id="catalogCountBadge" class="text-xs text-muted tabular-nums-strict">
              6 works
            </span>
          </div>
        </div>

        <!-- Equal-Height 2-Column Editorial Catalog Grid -->
        <div id="propertiesCatalogGrid" class="arch-portfolio-grid">
          <!-- Populated dynamically via JavaScript from curated portfolio dataset -->
        </div>
      </div>
    </section>

    <!-- =====================================================================
         4. CONCISE ARCHITECTURAL CURATION SECTION ("ABOUT US")
         Quiet Swiss two-column essay and restrained structural benchmarks.
    ====================================================================== -->
    <section id="about" class="bg-surface border-y border-hairline arch-section-pad">
      <div class="arch-container">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-12 lg:gap-16 items-start">
          <!-- Left Column: Concise Architectural Philosophy (7 cols) -->
          <div class="lg:col-span-7 space-y-6 min-w-0">
            <div class="flex items-center gap-3 text-[11px] font-semibold uppercase tracking-[0.18em] text-accent">
              <span class="w-5 h-[1px] bg-accent"></span>
              <span>About Us · Curation</span>
            </div>

            <h2 class="font-display text-3xl sm:text-4xl font-semibold tracking-[-0.025em] leading-[1.14] text-primary max-w-xl">
              Architecture judged by proportion, light, and restraint.
            </h2>

            <div class="space-y-4 text-sm sm:text-base text-secondary/90 leading-[1.78] max-w-2xl">
              <p>
                ESTATE LUXE presents residences with the rigor of an architectural monograph. We focus on structural clarity, natural daylight, acoustic stillness, and authentic materials that age with dignity.
              </p>
              <p>
                Each property is vetted prior to inclusion, pairing private collectors, architects, and discerning tenants through discreet representation.
              </p>
            </div>

            <div class="pt-4 flex flex-wrap items-center gap-7">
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
          <div class="lg:col-span-5 min-w-0 border-t lg:border-t-0 lg:border-l border-hairline pt-10 lg:pt-0 lg:pl-12">
            <dl class="grid grid-cols-2 gap-x-8 gap-y-10 tabular-nums-strict">
              <div class="border-l border-accent pl-4">
                <dt class="text-[11px] uppercase tracking-[0.14em] text-muted">Advised Volume</dt>
                <dd class="font-display text-2xl sm:text-3xl font-semibold text-primary mt-1.5">$2.4B+</dd>
              </div>

              <div class="border-l border-hairline pl-4">
                <dt class="text-[11px] uppercase tracking-[0.14em] text-muted">Selected Share</dt>
                <dd class="font-display text-2xl sm:text-3xl font-semibold text-primary mt-1.5">14%</dd>
              </div>

              <div class="border-l border-hairline pl-4">
                <dt class="text-[11px] uppercase tracking-[0.14em] text-muted">Studios</dt>
                <dd class="font-display text-2xl sm:text-3xl font-semibold text-primary mt-1.5">06</dd>
              </div>

              <div class="border-l border-accent pl-4">
                <dt class="text-[11px] uppercase tracking-[0.14em] text-muted">Off-Market</dt>
                <dd class="font-display text-2xl sm:text-3xl font-semibold text-primary mt-1.5">38%</dd>
              </div>
            </dl>

            <p class="mt-10 pt-6 border-t border-hairline text-xs text-muted leading-relaxed">
              Stone, timber, lime, and daylight—evaluated without decorative excess.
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
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-14 pb-16 border-b border-white/15">
          <!-- Left Column: Direct Private Inquiry (6 cols) -->
          <div class="lg:col-span-6 space-y-6 min-w-0">
            <div class="flex items-center gap-3">
              <span class="w-5 h-[1px] bg-accent"></span>
              <span class="text-[11px] font-semibold uppercase tracking-[0.18em] text-accent">
                Contact · Private Advisory
              </span>
            </div>

            <h2 class="font-display text-2xl sm:text-3xl font-semibold tracking-[-0.02em] leading-snug max-w-lg">
              Private inquiries for acquisition, lease, or architectural representation.
            </h2>

            <form id="footerContactForm" class="space-y-4 max-w-lg pt-2">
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

          <!-- Right Column: Desks & Streamlined Workflows (6 cols) -->
          <div class="lg:col-span-6 grid grid-cols-1 sm:grid-cols-2 gap-10 lg:pl-10">
            <div class="space-y-4">
              <h3 class="text-[11px] font-semibold uppercase tracking-[0.16em] text-accent">
                Studios
              </h3>
              <ul class="space-y-4 text-sm text-slate-300">
                <li>
                  <div class="font-medium text-white">Zurich</div>
                  <div class="text-xs text-slate-400 mt-0.5">Talstrasse 82 · +41 44 580 24 90</div>
                </li>
                <li>
                  <div class="font-medium text-white">New York</div>
                  <div class="text-xs text-slate-400 mt-0.5">458 Broome St · +1 212 555 0194</div>
                </li>
                <li>
                  <div class="font-medium text-white">Kyoto</div>
                  <div class="text-xs text-slate-400 mt-0.5">Nakagyo Ward · +81 75 555 0148</div>
                </li>
              </ul>
            </div>

            <div class="space-y-4">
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

        <!-- Bottom Legal & Copyright Strip -->
        <div class="pt-8 flex flex-col sm:flex-row items-center justify-between gap-4 text-xs text-slate-400">
          <div class="flex items-center gap-3">
            <span class="font-display font-semibold tracking-[0.2em] text-white uppercase">ESTATE LUXE</span>
            <span>·</span>
            <span>Architectural Real Estate</span>
          </div>
          <div>
            &copy; <span id="currentYear">2026</span> ESTATE LUXE. All rights reserved.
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
          class="p-2 text-muted hover:text-primary border border-hairline hover:border-primary rounded-none transition-colors"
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

      // Curated luxury real estate dataset
      const PROPERTIES = [
        {
          id: 'prop-villa-solis',
          ref: 'EL-104',
          plate: '03',
          title: 'Villa Solis',
          location: 'Cap d’Antibes',
          tenure: 'BUY',
          typology: 'Coastal & Villa',
          priceDisplay: '€14,800,000',
          area: '840 m²',
          plot: '2,950 m²',
          bedsBaths: '5 Bed · 6 Bath',
          architect: 'Atelier Moreau',
          year: '2025',
          image: 'https://images.unsplash.com/photo-1600585154340-be6161a56a0c?auto=format&fit=crop&w=1400&q=80',
          summary:
            'Cantilevered limestone planes and patinated bronze shading louvers above the Mediterranean.',
          highlights: [
            'Honed Midi limestone & brushed bronze facade',
            '22-meter heated saltwater lap terrace',
            'Subterranean wine vault & guest pavilion',
          ],
        },
        {
          id: 'prop-cedar-basalt',
          ref: 'EL-402',
          plate: '01',
          title: 'The Cedar & Basalt Pavilion',
          location: 'Kyoto / Lake Biwa',
          tenure: 'BUY',
          typology: 'Pavilion & Estate',
          priceDisplay: '$6,450,000',
          area: '615 m²',
          plot: '4,200 m²',
          bedsBaths: '4 Bed · 4.5 Bath',
          architect: 'Kuroda & Partners',
          year: '2024',
          image: 'https://images.unsplash.com/photo-1600607687939-ce8a6c25118c?auto=format&fit=crop&w=1400&q=80',
          summary:
            'Stepped volcanic ridge, charred cedar screens, and honed basalt floors enclosing a quiet water court.',
          highlights: [
            'Yakisugi charred cedar & volcanic basalt',
            'Geothermal climate system',
            'Tea room & private woodland path',
          ],
        },
        {
          id: 'prop-crosby-penthouse',
          ref: 'EL-518',
          plate: '02',
          title: 'Crosby Cast-Iron Penthouse',
          location: 'New York · Tribeca',
          tenure: 'RENT',
          typology: 'Urban Penthouse',
          priceDisplay: '$28,500 / mo',
          area: '390 m²',
          plot: '185 m² Terrace',
          bedsBaths: '3 Bed · 3.5 Bath',
          architect: 'Studio Halcyon NYC',
          year: '2024',
          image: 'https://images.unsplash.com/photo-1600566753376-12c8ab7fb75b?auto=format&fit=crop&w=1400&q=80',
          summary:
            'Full-floor loft with 3.8m ceilings, smoked oak millwork, and a planted roof terrace in Tribeca.',
          highlights: [
            'Direct keyed elevator entry',
            'Smoked-oak millwork & Pietra Grey stone',
            'Landscaped private roof terrace',
          ],
        },
        {
          id: 'prop-casal-marinho',
          ref: 'EL-612',
          plate: '04',
          title: 'Casa do Marinho',
          location: 'Comporta Coast',
          tenure: 'BUY',
          typology: 'Coastal & Villa',
          priceDisplay: '€5,200,000',
          area: '470 m²',
          plot: '1.8 Hectares',
          bedsBaths: '4 Bed · 4 Bath',
          architect: 'Costa & Ferreira Arquitectos',
          year: '2025',
          image: 'https://images.unsplash.com/photo-1512917774080-9991f1c4c750?auto=format&fit=crop&w=1400&q=80',
          summary:
            'Lime-plastered volumes and timber shutters set among umbrella pines and coastal dunes.',
          highlights: [
            'Lime plaster & reclaimed maritime pine',
            'Shaded courtyard & reflecting pool',
            'Autonomous solar microgrid',
          ],
        },
        {
          id: 'prop-brera-atelier',
          ref: 'EL-709',
          plate: '05',
          title: 'Palazzo Brera Residence',
          location: 'Milan · Brera',
          tenure: 'RENT',
          typology: 'Urban Penthouse',
          priceDisplay: '€16,200 / mo',
          area: '285 m²',
          plot: 'Inner Cloister',
          bedsBaths: '3 Bed · 3 Bath',
          architect: 'Bianchi Architettura',
          year: '2023',
          image: 'https://images.unsplash.com/photo-1600210492486-724fe5c67fb0?auto=format&fit=crop&w=1400&q=80',
          summary:
            'Restored noble-floor apartment pairing classical ceiling heights with matte steel and Ceppo di Gré.',
          highlights: [
            '4.2m coffered ceilings & historic plasterwork',
            'Brushed steel & Ceppo di Gré stone',
            'Quiet inner courtyard orientation',
          ],
        },
        {
          id: 'prop-engadin-monolith',
          ref: 'EL-821',
          plate: '06',
          title: 'Engadin Gneiss House',
          location: 'Zuoz · Engadin',
          tenure: 'BUY',
          typology: 'Pavilion & Estate',
          priceDisplay: 'CHF 9,900,000',
          area: '540 m²',
          plot: '1,620 m²',
          bedsBaths: '5 Bed · 5 Bath',
          architect: 'Bündner Bauwerk AG',
          year: '2025',
          image: 'https://images.unsplash.com/photo-1600596542815-ffad4c1539a9?auto=format&fit=crop&w=1400&q=80',
          summary:
            'Monolithic alpine gneiss walls and deep-set glazing framing high-altitude light and larch interiors.',
          highlights: [
            'Quarried Engadin gneiss & untreated larch',
            'Cedar sauna & alpine plunge sanctuary',
            'Triple-glazed low-iron panoramic apertures',
          ],
        },
      ];

      // Application state
      const state = {
        tenure: 'ALL',
        typology: 'ALL',
      };

      // DOM References
      const mainHeader = document.getElementById('mainHeader');
      const mobileMenuToggle = document.getElementById('mobileMenuToggle');
      const mobileDrawer = document.getElementById('mobileDrawer');
      const mobileMenuIconOpen = document.getElementById('mobileMenuIconOpen');
      const mobileMenuIconClose = document.getElementById('mobileMenuIconClose');
      const propertiesCatalogGrid = document.getElementById('propertiesCatalogGrid');
      const regionFilterSelect = document.getElementById('regionFilterSelect');
      const catalogCountBadge = document.getElementById('catalogCountBadge');
      const tenureButtons = document.querySelectorAll('.tenure-btn');

      // Modal DOM References
      const modalBackdrop = document.getElementById('modalBackdrop');
      const modalPanel = document.getElementById('modalPanel');
      const modalEyebrow = document.getElementById('modalEyebrow');
      const modalTitle = document.getElementById('modalTitle');
      const modalBody = document.getElementById('modalBody');
      const closeModalBtn = document.getElementById('closeModalBtn');

      // Set current copyright year safely
      const yearEl = document.getElementById('currentYear');
      if (yearEl) {
        yearEl.textContent = String(new Date().getFullYear());
      }

      // -----------------------------------------------------------------------
      // Header Scroll State Transition (Transparent over hero -> Solid surface)
      // -----------------------------------------------------------------------
      function updateHeaderOnScroll() {
        const isScrolled = window.scrollY > 48;
        if (isScrolled) {
          mainHeader.classList.remove('text-white', 'border-transparent');
          mainHeader.classList.add('bg-surface/95', 'text-primary', 'border-hairline', 'backdrop-blur-sm');
        } else {
          mainHeader.classList.remove('bg-surface/95', 'text-primary', 'border-hairline', 'backdrop-blur-sm');
          mainHeader.classList.add('text-white', 'border-transparent');
        }
      }

      window.addEventListener('scroll', updateHeaderOnScroll, { passive: true });
      updateHeaderOnScroll();

      // -----------------------------------------------------------------------
      // Mobile Drawer Toggle
      // -----------------------------------------------------------------------
      function setMobileMenuOpen(open) {
        mobileDrawer.classList.toggle('hidden', !open);
        mobileMenuIconOpen.classList.toggle('hidden', open);
        mobileMenuIconClose.classList.toggle('hidden', !open);
        mobileMenuToggle.setAttribute('aria-expanded', String(open));
      }

      mobileMenuToggle.addEventListener('click', () => {
        const isCurrentlyOpen = !mobileDrawer.classList.contains('hidden');
        setMobileMenuOpen(!isCurrentlyOpen);
      });

      document.querySelectorAll('.mobile-nav-link').forEach((link) => {
        link.addEventListener('click', () => {
          const filter = link.getAttribute('data-nav-filter');
          if (filter) {
            applyTenureFilter(filter);
          }
          setMobileMenuOpen(false);
        });
      });

      // Desktop nav filter links
      document.querySelectorAll('[data-nav-filter]').forEach((el) => {
        el.addEventListener('click', () => {
          const filter = el.getAttribute('data-nav-filter');
          if (filter) {
            applyTenureFilter(filter);
          }
        });
      });

      // -----------------------------------------------------------------------
      // Portfolio Filtering & Minimalist Monograph Plate Rendering
      // -----------------------------------------------------------------------
      function applyTenureFilter(newTenure) {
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
        state.typology = e.target.value;
        renderCatalog();
      });

      function renderCatalog() {
        const filtered = PROPERTIES.filter((item) => {
          const matchesTenure = state.tenure === 'ALL' || item.tenure === state.tenure;
          const matchesTypology = state.typology === 'ALL' || item.typology === state.typology;
          return matchesTenure && matchesTypology;
        });

        catalogCountBadge.textContent = `${filtered.length} ${filtered.length === 1 ? 'work' : 'works'}`;

        if (filtered.length === 0) {
          propertiesCatalogGrid.innerHTML = `
            <div class="col-span-1 md:col-span-2 bg-surface border border-hairline rounded-none p-12 text-center space-y-4">
              <p class="font-display text-lg font-medium text-primary">No works match this filter.</p>
              <button
                type="button"
                id="resetFiltersBtn"
                class="inline-flex items-center px-5 py-2.5 text-xs font-semibold uppercase tracking-[0.12em] border border-primary text-primary hover:bg-primary hover:text-white rounded-none transition-colors"
              >
                Reset Filter
              </button>
            </div>
          `;
          const resetBtn = document.getElementById('resetFiltersBtn');
          if (resetBtn) {
            resetBtn.addEventListener('click', () => {
              state.typology = 'ALL';
              regionFilterSelect.value = 'ALL';
              applyTenureFilter('ALL');
            });
          }
          return;
        }

        propertiesCatalogGrid.innerHTML = filtered
          .map((prop) => {
            const tenureLabel = prop.tenure === 'BUY' ? 'Buy' : 'Rent';
            return `
              <article class="arch-card">
                <div class="arch-photo-frame relative">
                  <img
                    src="${prop.image}"
                    alt="${prop.title} in ${prop.location}"
                    loading="lazy"
                    onerror="this.style.display='none'; this.nextElementSibling.classList.remove('hidden');"
                  />
                  <div class="arch-fallback-art hidden bg-secondary flex items-center justify-center text-slate-300 text-xs uppercase tracking-widest">
                    ${prop.title}
                  </div>
                </div>

                <div class="arch-card-body space-y-4">
                  <div class="space-y-2">
                    <div class="flex items-center justify-between gap-4 text-[11px] font-medium text-muted uppercase tracking-[0.14em] tabular-nums-strict">
                      <span>${tenureLabel} · ${prop.location}</span>
                      <span>${prop.ref}</span>
                    </div>
                    <h3 class="font-display text-xl sm:text-2xl font-semibold tracking-[-0.02em] text-primary">
                      ${prop.title}
                    </h3>
                    <p class="text-sm text-secondary/85 leading-[1.68]">
                      ${prop.summary}
                    </p>
                  </div>

                  <div class="arch-card-footer">
                    <div class="flex flex-wrap items-center gap-4 text-xs text-muted tabular-nums-strict">
                      <span class="text-sm font-semibold text-primary">${prop.priceDisplay}</span>
                      <span>${prop.area}</span>
                      <span>${prop.bedsBaths}</span>
                    </div>
                    <button
                      type="button"
                      data-open-property="${prop.id}"
                      class="editorial-link text-xs font-semibold uppercase tracking-[0.12em] text-primary hover:text-accent transition-colors"
                    >
                      <span>Dossier</span>
                      <span aria-hidden="true">→</span>
                    </button>
                  </div>
                </div>
              </article>
            `;
          })
          .join('');

        bindPropertyDossierTriggers();
      }

      // -----------------------------------------------------------------------
      // Modal Management (Dossier, Viewing Request, Sign In, List Property)
      // -----------------------------------------------------------------------
      function openModal({ eyebrow, title, htmlContent }) {
        modalEyebrow.textContent = eyebrow || 'ESTATE LUXE';
        modalTitle.textContent = title || '';
        modalBody.innerHTML = htmlContent;
        modalBackdrop.classList.remove('hidden');
        document.body.classList.add('overflow-hidden');
        closeModalBtn.focus();
      }

      function closeModal() {
        modalBackdrop.classList.add('hidden');
        document.body.classList.remove('overflow-hidden');
        modalBody.innerHTML = '';
      }

      closeModalBtn.addEventListener('click', closeModal);

      modalBackdrop.addEventListener('click', (e) => {
        if (e.target === modalBackdrop) {
          closeModal();
        }
      });

      document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && !modalBackdrop.classList.contains('hidden')) {
          closeModal();
        }
      });

      // Open Property Dossier Modal
      function openPropertyDossier(propertyId) {
        const prop = PROPERTIES.find((p) => p.id === propertyId) || PROPERTIES[0];
        const highlightsHtml = prop.highlights
          .map(
            (pt) => `
              <li class="flex items-start gap-3 text-sm text-secondary">
                <span class="w-1.5 h-1.5 bg-accent mt-2 shrink-0"></span>
                <span>${pt}</span>
              </li>
            `
          )
          .join('');

        openModal({
          eyebrow: `Monograph Dossier · ${prop.ref}`,
          title: `${prop.title} — ${prop.location}`,
          htmlContent: `
            <div class="space-y-6">
              <div class="aspect-[16/9] w-full overflow-hidden rounded-none bg-secondary">
                <img
                  src="${prop.image}"
                  alt="${prop.title}"
                  class="w-full h-full object-cover"
                  onerror="this.style.display='none';"
                />
              </div>

              <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 p-4 bg-canvas border border-hairline rounded-none tabular-nums-strict">
                <div>
                  <div class="text-[10px] uppercase tracking-[0.14em] text-muted">Valuation</div>
                  <div class="text-sm font-semibold text-primary mt-0.5">${prop.priceDisplay}</div>
                </div>
                <div>
                  <div class="text-[10px] uppercase tracking-[0.14em] text-muted">Interior</div>
                  <div class="text-sm font-semibold text-primary mt-0.5">${prop.area}</div>
                </div>
                <div>
                  <div class="text-[10px] uppercase tracking-[0.14em] text-muted">Architect</div>
                  <div class="text-sm font-semibold text-primary mt-0.5">${prop.architect}</div>
                </div>
                <div>
                  <div class="text-[10px] uppercase tracking-[0.14em] text-muted">Year</div>
                  <div class="text-sm font-semibold text-primary mt-0.5">${prop.year}</div>
                </div>
              </div>

              <p class="text-sm sm:text-base text-secondary leading-relaxed">
                ${prop.summary}
              </p>

              <div>
                <h4 class="text-[11px] font-semibold uppercase tracking-[0.14em] text-primary mb-3">
                  Material &amp; Spatial Notes
                </h4>
                <ul class="space-y-2">
                  ${highlightsHtml}
                </ul>
              </div>

              <!-- Private Viewing Request Form inside Dossier -->
              <form id="viewingRequestForm" class="pt-5 border-t border-hairline space-y-4">
                <h4 class="text-[11px] font-semibold uppercase tracking-[0.14em] text-accent">
                  Request Private Viewing
                </h4>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                  <div>
                    <label for="viewerName" class="block text-xs text-muted mb-1">Name</label>
                    <input
                      type="text"
                      id="viewerName"
                      required
                      placeholder="Henrik Lindqvist"
                      class="w-full bg-canvas border border-hairline focus:border-primary px-3 py-2 text-sm rounded-none focus:outline-none"
                    />
                  </div>
                  <div>
                    <label for="viewerEmail" class="block text-xs text-muted mb-1">Email</label>
                    <input
                      type="email"
                      id="viewerEmail"
                      required
                      placeholder="henrik@example.com"
                      class="w-full bg-canvas border border-hairline focus:border-primary px-3 py-2 text-sm rounded-none focus:outline-none"
                    />
                  </div>
                </div>
                <div class="flex flex-wrap items-center justify-between gap-3">
                  <button
                    type="submit"
                    class="px-5 py-2.5 bg-primary text-white hover:bg-secondary text-xs font-semibold uppercase tracking-[0.12em] rounded-none transition-colors"
                  >
                    Request Viewing
                  </button>
                  <span id="viewingConfirmation" class="text-xs font-medium text-accent" role="status"></span>
                </div>
              </form>
            </div>
          `,
        });

        const viewingForm = document.getElementById('viewingRequestForm');
        if (viewingForm) {
          viewingForm.addEventListener('submit', (e) => {
            e.preventDefault();
            const statusEl = document.getElementById('viewingConfirmation');
            statusEl.textContent = `Viewing request logged for ${prop.title}.`;
            viewingForm.reset();
          });
        }
      }

      function bindPropertyDossierTriggers() {
        document.querySelectorAll('[data-open-property]').forEach((btn) => {
          btn.addEventListener('click', () => {
            const propId = btn.getAttribute('data-open-property');
            openPropertyDossier(propId);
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