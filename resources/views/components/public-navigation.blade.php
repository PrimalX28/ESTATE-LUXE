  <!-- =====================================================================
       1. NAVIGATION HEADER
       Lightweight top bar: ESTATE LUXE wordmark, Discover Properties,
       About Us, Contact, Sign In, and single Explore Properties CTA.
  ====================================================================== -->
  <header
    id="mainHeader"
    data-homepage="{{ request()->routeIs('home') ? 'true' : 'false' }}"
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
        aria-label="{{ $agencyName }} Home"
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
          {{ $agencyName }}
        </span>
      </a>

      @auth
        @if ($isCustomerNavigation)
          <nav aria-label="Public navigation" class="hidden xl:flex items-center gap-6 text-[11px] font-medium tracking-[0.12em] uppercase">
            <a href="{{ route('home') }}#discover" data-nav-filter="ALL" class="nav-item hover:text-accent transition-colors py-2">
              Discover
            </a>
            <a href="{{ route('role.properties.index', ['roleSlug' => \App\Support\AdminDashboardAccess::slugFor($navbarActiveRole)]) }}" class="nav-item hover:text-accent transition-colors py-1">
              Properties
            </a>
            <a href="{{ route('home') }}#about" class="nav-item hover:text-accent transition-colors py-2">
              About
            </a>
            <a href="{{ route('home') }}#contact" class="nav-item hover:text-accent transition-colors py-2">
              Contact
            </a>
          </nav>

          <details class="relative hidden xl:block shrink-0">
            <summary class="flex cursor-pointer list-none items-center gap-2 rounded-full border border-accent/60 px-4 py-2.5 text-[11px] font-semibold uppercase tracking-[0.12em] text-current transition-colors hover:border-accent hover:bg-white/10 focus:outline-none focus-visible:ring-2 focus-visible:ring-accent">
              My Account
              <x-icon name="chevron-down" class="h-4 w-4 text-accent" />
            </summary>
            <div class="absolute right-0 z-50 mt-3 w-64 rounded-xl border border-accent/30 bg-primary p-2 text-white shadow-xl shadow-black/20">
              <a href="{{ route('role.dashboard', ['roleSlug' => \App\Support\AdminDashboardAccess::slugFor($navbarActiveRole)]) }}" class="block rounded-lg px-3 py-2.5 text-xs font-medium uppercase tracking-[0.1em] transition-colors hover:bg-white/10 hover:text-accent">
                Overview
              </a>
              <a href="{{ route('role.inquiries.index', ['roleSlug' => \App\Support\AdminDashboardAccess::slugFor($navbarActiveRole)]) }}" class="block rounded-lg px-3 py-2.5 text-xs font-medium uppercase tracking-[0.1em] transition-colors hover:bg-white/10 hover:text-accent">
                My Inquiries
              </a>
              <a href="{{ route('role.customer-appointments.index', ['roleSlug' => \App\Support\AdminDashboardAccess::slugFor($navbarActiveRole)]) }}" class="block rounded-lg px-3 py-2.5 text-xs font-medium uppercase tracking-[0.1em] transition-colors hover:bg-white/10 hover:text-accent">
                My Appointments
              </a>
              <a href="{{ route('role.favorites.index', ['roleSlug' => \App\Support\AdminDashboardAccess::slugFor($navbarActiveRole)]) }}" class="block rounded-lg px-3 py-2.5 text-xs font-medium uppercase tracking-[0.1em] transition-colors hover:bg-white/10 hover:text-accent">
                My Favorites
              </a>
              <a href="{{ route('role.profile', ['roleSlug' => \App\Support\AdminDashboardAccess::slugFor($navbarActiveRole)]) }}" class="block rounded-lg px-3 py-2.5 text-xs font-medium uppercase tracking-[0.1em] transition-colors hover:bg-white/10 hover:text-accent">
                Profile
              </a>
              <form method="POST" action="{{ route('logout') }}" class="mt-1 border-t border-white/10 pt-1">
                @csrf
                <button type="submit" class="w-full rounded-lg px-3 py-2.5 text-left text-xs font-medium uppercase tracking-[0.1em] text-white/80 transition-colors hover:bg-white/10 hover:text-accent">
                  Logout
                </button>
              </form>
            </div>
          </details>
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
          <section aria-labelledby="mobile-public-heading">
            <h2 id="mobile-public-heading" class="mb-2 text-[10px] font-semibold uppercase tracking-[0.2em] text-accent">Explore</h2>
            <nav aria-label="Public navigation" class="flex flex-col divide-y divide-hairline/70 text-xs font-medium uppercase tracking-[0.12em]">
              <a href="{{ route('home') }}#discover" data-nav-filter="ALL" class="mobile-nav-link py-3">
                Discover
              </a>
              <a href="{{ route('role.properties.index', ['roleSlug' => \App\Support\AdminDashboardAccess::slugFor($navbarActiveRole)]) }}" class="mobile-nav-link py-3">
                Properties
              </a>
              <a href="{{ route('home') }}#about" class="mobile-nav-link py-3">
                About
              </a>
              <a href="{{ route('home') }}#contact" class="mobile-nav-link py-3">
                Contact
              </a>
            </nav>
          </section>
          <section aria-labelledby="mobile-account-heading" class="rounded-xl border border-accent/30 bg-primary p-4 text-white">
            <h2 id="mobile-account-heading" class="mb-2 text-[10px] font-semibold uppercase tracking-[0.2em] text-accent">My Account</h2>
            <nav aria-label="Customer account navigation" class="flex flex-col divide-y divide-white/10 text-xs font-medium uppercase tracking-[0.12em]">
              <a href="{{ route('role.dashboard', ['roleSlug' => \App\Support\AdminDashboardAccess::slugFor($navbarActiveRole)]) }}" class="mobile-nav-link py-3 transition-colors hover:text-accent">
                Overview
              </a>
              <a href="{{ route('role.inquiries.index', ['roleSlug' => \App\Support\AdminDashboardAccess::slugFor($navbarActiveRole)]) }}" class="mobile-nav-link py-3 transition-colors hover:text-accent">
                My Inquiries
              </a>
              <a href="{{ route('role.customer-appointments.index', ['roleSlug' => \App\Support\AdminDashboardAccess::slugFor($navbarActiveRole)]) }}" class="mobile-nav-link py-3 transition-colors hover:text-accent">
                My Appointments
              </a>
              <a href="{{ route('role.favorites.index', ['roleSlug' => \App\Support\AdminDashboardAccess::slugFor($navbarActiveRole)]) }}" class="mobile-nav-link py-3 transition-colors hover:text-accent">
                My Favorites
              </a>
              <a href="{{ route('role.profile', ['roleSlug' => \App\Support\AdminDashboardAccess::slugFor($navbarActiveRole)]) }}" class="mobile-nav-link py-3 transition-colors hover:text-accent">
                Profile
              </a>
            </nav>
            <form method="POST" action="{{ route('logout') }}" class="mt-2 border-t border-white/10 pt-2">
              @csrf
              <button type="submit" class="mobile-nav-link w-full py-2 text-left text-xs font-medium uppercase tracking-[0.12em] text-white/80 transition-colors hover:text-accent">
                Logout
              </button>
            </form>
          </section>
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

  <script>
    (() => {
      const mainHeader = document.getElementById('mainHeader');
      const mobileMenuToggle = document.getElementById('mobileMenuToggle');
      const mobileDrawer = document.getElementById('mobileDrawer');
      const mobileMenuIconOpen = document.getElementById('mobileMenuIconOpen');
      const mobileMenuIconClose = document.getElementById('mobileMenuIconClose');

      if (!mainHeader || !mobileMenuToggle || !mobileDrawer) {
        return;
      }

      function updateHeaderOnScroll() {
        const isScrolled = mainHeader.dataset.homepage !== 'true' || window.scrollY > 48;
        if (isScrolled) {
          mainHeader.classList.remove('text-white', 'border-transparent');
          mainHeader.classList.add('bg-surface/95', 'text-primary', 'border-hairline', 'backdrop-blur-sm');
        } else {
          mainHeader.classList.remove('bg-surface/95', 'text-primary', 'border-hairline', 'backdrop-blur-sm');
          mainHeader.classList.add('text-white', 'border-transparent');
        }
      }

      function setMobileMenuOpen(open) {
        mobileDrawer.classList.toggle('hidden', !open);
        mobileMenuIconOpen.classList.toggle('hidden', open);
        mobileMenuIconClose.classList.toggle('hidden', !open);
        mobileMenuToggle.setAttribute('aria-expanded', String(open));
      }

      window.addEventListener('scroll', updateHeaderOnScroll, { passive: true });
      updateHeaderOnScroll();

      mobileMenuToggle.addEventListener('click', () => {
        setMobileMenuOpen(mobileDrawer.classList.contains('hidden'));
      });

      document.querySelectorAll('.mobile-nav-link').forEach((link) => {
        link.addEventListener('click', () => setMobileMenuOpen(false));
      });

      document.querySelectorAll('[data-nav-filter]').forEach((link) => {
        link.addEventListener('click', () => {
          window.dispatchEvent(new CustomEvent('estate-luxe:navigate-filter', {
            detail: { filter: link.getAttribute('data-nav-filter') }
          }));
        });
      });
    })();
  </script>
