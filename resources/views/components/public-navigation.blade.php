  <!-- =====================================================================
       1. NAVIGATION HEADER
       Floating glass pill: ESTATE LUXE wordmark, public links,
       Guest actions, or Customer account navigation.
  ====================================================================== -->
  @php
    $navbarUser = auth()->user();
    $navbarProfileImage = $navbarUser?->profileImage();
    $navbarActiveRole = isset($activeRole) && $activeRole instanceof \App\Models\Role
        ? $activeRole
        : ($navbarUser
            ? \App\Support\AdminDashboardAccess::activeRole($navbarUser)
            : null);
    $isCustomerNavigation = $navbarActiveRole?->name === \App\Support\CustomerRole::NAME;
    $customerNotificationsUrl = $isCustomerNavigation && $navbarActiveRole
        ? route('role.notifications.index', ['roleSlug' => \App\Support\AdminDashboardAccess::slugFor($navbarActiveRole)])
        : null;
    $initialUnreadNotificationCount = $isCustomerNavigation
        ? app(\App\Services\AppNotificationService::class)->unreadCountForUser($navbarUser)
        : 0;
    $usesPublicNavigationTypography = ! $navbarUser || $isCustomerNavigation;
  @endphp
  @if (request()->routeIs('home') || $usesPublicNavigationTypography)
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
  @endif
  <style>
    #mainHeader {
      z-index: 40;
      transform: translateY(0);
      opacity: 1;
      transition: transform 300ms ease-in-out, opacity 300ms ease-in-out;
    }

    #mainHeader.is-hidden {
      transform: translateY(-100%);
      opacity: 0;
      pointer-events: none;
    }

    @media (prefers-reduced-motion: reduce) {
      #mainHeader {
        transition: none;
      }
    }

    #mainHeader[data-typography-context="public"] #brandLogoLink > span {
      font-family: "Plus Jakarta Sans", system-ui, -apple-system, sans-serif;
      font-size: 14px;
      font-weight: 700;
      line-height: 20px;
      letter-spacing: 3.36px;
      text-transform: uppercase;
    }

    #mainHeader[data-typography-context="public"] #navPill,
    #mainHeader[data-typography-context="public"] #mobileDrawer {
      font-family: Inter, system-ui, -apple-system, sans-serif;
    }

    #mainHeader[data-typography-context="public"] #navPill > nav[aria-label="Primary Navigation"] a,
    #mainHeader[data-typography-context="public"] #navPill > nav[aria-label="Public navigation"] a {
      font-family: Inter, system-ui, -apple-system, sans-serif;
      font-size: 11px;
      font-weight: 500;
      line-height: 16.5px;
      letter-spacing: 1.32px;
      text-transform: uppercase;
    }

    #mainHeader[data-typography-context="public"] #navPill > div > details > summary {
      font-family: Inter, system-ui, -apple-system, sans-serif;
      font-size: 11px;
      font-weight: 600;
      line-height: 16.5px;
      letter-spacing: 1.32px;
    }

    #mainHeader[data-typography-context="public"] #navPill > div > details > div a,
    #mainHeader[data-typography-context="public"] #navPill > div > details > div form button {
      font-family: Inter, system-ui, -apple-system, sans-serif;
      font-size: 12px;
      font-weight: 500;
      line-height: 16px;
      letter-spacing: 1.2px;
    }

    #mainHeader[data-typography-context="public"] #mobileDrawer .mobile-nav-link {
      font-family: Inter, system-ui, -apple-system, sans-serif;
    }

    #navPill {
      width: 100%;
      max-width: 1280px;
      height: 64px;
      margin-inline: auto;
      background: rgba(255, 255, 255, 0.80);
      border: 1px solid rgba(255, 255, 255, 0.70);
      box-shadow: 0 10px 35px rgba(15, 23, 42, 0.12);
      backdrop-filter: blur(20px);
      -webkit-backdrop-filter: blur(20px);
    }

    #navPill [aria-current="page"]:not(#openRegisterBtn) {
      color: #9A7A40;
      background: #FFFFFF;
      box-shadow: 0 1px 5px rgba(15, 23, 42, 0.14);
    }

    #mainHeader[data-homepage="true"] #navPill [aria-current="page"]:not(#openRegisterBtn),
    #mainHeader[data-homepage="true"] #navPill .nav-item:hover {
      color: #806332;
      background: rgba(255, 255, 255, 0.88);
    }

    @media (max-width: 639px) {
      #navPill {
        height: 56px;
      }
    }
  </style>
  <header
    id="mainHeader"
    data-homepage="{{ request()->routeIs('home') ? 'true' : 'false' }}"
    data-typography-context="{{ $usesPublicNavigationTypography ? 'public' : 'workspace' }}"
    @if ($isCustomerNavigation)
      x-data="customerNotificationMenu"
      @click.outside="notificationsOpen = false"
      @keydown.escape.window="notificationsOpen = false"
      data-notifications-url="{{ route('notifications.index') }}"
      data-notification-read-url-template="{{ route('notifications.read', ['notification' => '__notification__']) }}"
      data-notifications-read-all-url="{{ route('notifications.read-all') }}"
      data-unread-count-url="{{ route('notifications.unread-count') }}"
      data-initial-unread-count="{{ (int) $initialUnreadNotificationCount }}"
    @endif
    class="fixed {{ request()->routeIs('home') ? 'pt-4' : 'pt-3' }} top-0 left-0 right-0 z-40 px-3 sm:px-5 text-primary transition-all duration-300"
  >
    <div
      id="navPill"
      class="arch-container h-14 sm:h-16 flex items-center justify-between gap-4 rounded-full border border-white/70 bg-white/80 px-4 sm:px-5 text-primary shadow-[0_10px_35px_rgba(15,23,42,0.12)] backdrop-blur-xl transition-all duration-300"
    >
      <!-- ESTATE LUXE Architectural Wordmark -->
      <a
        href="{{ route('home') }}"
        id="brandLogoLink"
        class="group flex items-center gap-2.5 shrink-0 rounded-full focus:outline-none focus-visible:ring-2 focus-visible:ring-accent"
        aria-label="{{ $agencyName }} Home"
      >
        @if ($agencySetting?->profile_image_path)
          <img src="{{ route('agency.profile-image') }}" alt="" class="h-6 w-6 shrink-0 rounded-md object-cover" aria-hidden="true">
        @else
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
            <line x1="14" y1="10" x2="22" y2="10" stroke="#C6A15B" stroke-width="1.35" />
            <rect x="14" y="10" width="8" height="11" stroke="currentColor" stroke-width="1.35" />
          </svg>
        @endif
        <span class="font-display text-sm font-bold tracking-[0.24em] uppercase">
          {{ $agencyName }}
        </span>
      </a>

      @auth
        @if ($isCustomerNavigation)
          <nav aria-label="Public navigation" class="hidden xl:flex items-center gap-1 rounded-full p-1 text-[11px] font-medium tracking-[0.12em] uppercase">
            <a href="{{ route('home') }}" data-nav-filter="ALL" @if(request()->routeIs('home')) aria-current="page" @endif class="nav-item rounded-full px-3 py-2 hover:bg-white/80 hover:text-accent transition-colors">
              Home
            </a>
            <a href="{{ route('role.properties.index', ['roleSlug' => \App\Support\AdminDashboardAccess::slugFor($navbarActiveRole)]) }}" @if(request()->routeIs('role.properties.*')) aria-current="page" @endif class="nav-item rounded-full px-3 py-2 hover:bg-white/80 hover:text-accent transition-colors">
              Properties
            </a>
            <a href="{{ url('/properties/map') }}" @if(request()->is('properties/map')) aria-current="page" @endif class="nav-item rounded-full px-3 py-2 hover:bg-white/80 hover:text-accent transition-colors">
              Map Search
            </a>
            <a href="{{ route('agents.index') }}" @if(request()->routeIs('agents.*')) aria-current="page" @endif class="nav-item rounded-full px-3 py-2 hover:bg-white/80 hover:text-accent transition-colors">
              Find Agent
            </a>
            <a href="{{ route('home') }}#about" class="nav-item rounded-full px-3 py-2 hover:bg-white/80 hover:text-accent transition-colors">
              About
            </a>
            <a href="{{ route('home') }}#contact" class="nav-item rounded-full px-3 py-2 hover:bg-white/80 hover:text-accent transition-colors">
              Contact
            </a>
          </nav>

          <div class="hidden xl:flex items-center gap-2 shrink-0">
            <details class="relative shrink-0">
              <summary
                aria-label="Open account menu for {{ $navbarUser->name }}"
                title="Account menu"
                class="flex cursor-pointer list-none items-center gap-1 rounded-full p-1 text-primary transition-colors hover:bg-white/70 focus:outline-none focus-visible:ring-2 focus-visible:ring-accent"
              >
                <span class="flex h-10 w-10 items-center justify-center overflow-hidden rounded-full border border-primary/15 bg-primary/[0.04] text-primary">
                  @if ($navbarProfileImage)
                      <img src="{{ route('profile.image', ['user' => $navbarUser]) }}?v={{ sha1($navbarProfileImage->file_path) }}" alt="" class="h-full w-full object-cover" aria-hidden="true">
                  @else
                    <x-icon name="user-round" class="h-5 w-5" />
                  @endif
                </span>
                <x-icon name="chevron-down" class="h-4 w-4 text-accent" />
              </summary>
              <div class="absolute right-0 z-50 mt-3 w-72 rounded-2xl border border-primary/10 bg-white p-3 text-primary shadow-[0_16px_40px_rgba(15,23,42,0.16)]">
                <div class="border-b border-primary/10 px-2 pb-3">
                  <p class="truncate text-sm font-semibold">{{ $navbarUser->name }}</p>
                  <p class="truncate text-xs text-primary/55">{{ $navbarUser->email }}</p>
                </div>
                <nav aria-label="Account menu" class="py-2">
                  <a href="{{ route('role.dashboard', ['roleSlug' => \App\Support\AdminDashboardAccess::slugFor($navbarActiveRole)]) }}" @if(request()->routeIs('role.dashboard')) aria-current="page" @endif class="flex items-center gap-3 rounded-xl px-2 py-2 text-sm transition-colors hover:bg-primary/[0.04] hover:text-accent focus:outline-none focus-visible:ring-2 focus-visible:ring-accent">
                    <x-icon name="layout-dashboard" class="h-5 w-5 text-primary/70" />
                    <span>Overview</span>
                  </a>
                  <a href="{{ route('role.inquiries.index', ['roleSlug' => \App\Support\AdminDashboardAccess::slugFor($navbarActiveRole)]) }}" @if(request()->routeIs('role.inquiries.*')) aria-current="page" @endif class="flex items-center gap-3 rounded-xl px-2 py-2 text-sm transition-colors hover:bg-primary/[0.04] hover:text-accent focus:outline-none focus-visible:ring-2 focus-visible:ring-accent">
                    <x-icon name="message-square" class="h-5 w-5 text-primary/70" />
                    <span>My Inquiries</span>
                  </a>
                  <a href="{{ route('role.customer-appointments.index', ['roleSlug' => \App\Support\AdminDashboardAccess::slugFor($navbarActiveRole)]) }}" @if(request()->routeIs('role.customer-appointments.*')) aria-current="page" @endif class="flex items-center gap-3 rounded-xl px-2 py-2 text-sm transition-colors hover:bg-primary/[0.04] hover:text-accent focus:outline-none focus-visible:ring-2 focus-visible:ring-accent">
                    <x-icon name="calendar-check" class="h-5 w-5 text-primary/70" />
                    <span>My Appointments</span>
                  </a>
                  <a href="{{ $customerNotificationsUrl }}" @if(request()->routeIs('role.notifications.*')) aria-current="page" @endif class="flex items-center gap-3 rounded-xl px-2 py-2 text-sm transition-colors hover:bg-primary/[0.04] hover:text-accent focus:outline-none focus-visible:ring-2 focus-visible:ring-accent">
                    <x-icon name="bell" class="h-5 w-5 text-primary/70" />
                    <span>Notifications</span>
                    <span
                      @if ($initialUnreadNotificationCount === 0) hidden @endif
                      x-bind:hidden="unreadNotificationCount === 0"
                      x-text="unreadNotificationCount > 99 ? '99+' : unreadNotificationCount"
                      data-customer-unread-badge
                      class="ml-auto inline-flex min-h-5 min-w-5 items-center justify-center rounded-full bg-luxe-accent px-1 text-[10px] font-semibold leading-none text-white"
                      aria-label="Unread notifications"
                    >{{ $initialUnreadNotificationCount > 99 ? '99+' : $initialUnreadNotificationCount }}</span>
                  </a>
                  <a href="{{ route('role.favorites.index', ['roleSlug' => \App\Support\AdminDashboardAccess::slugFor($navbarActiveRole)]) }}" @if(request()->routeIs('role.favorites.*')) aria-current="page" @endif class="flex items-center gap-3 rounded-xl px-2 py-2 text-sm transition-colors hover:bg-primary/[0.04] hover:text-accent focus:outline-none focus-visible:ring-2 focus-visible:ring-accent">
                    <x-icon name="heart" class="h-5 w-5 text-primary/70" />
                    <span>Favourites</span>
                  </a>
                  <a href="{{ route('role.profile', ['roleSlug' => \App\Support\AdminDashboardAccess::slugFor($navbarActiveRole)]) }}" @if(request()->routeIs('role.profile*', 'role.twofactor.*')) aria-current="page" @endif class="flex items-center gap-3 rounded-xl px-2 py-2 text-sm transition-colors hover:bg-primary/[0.04] hover:text-accent focus:outline-none focus-visible:ring-2 focus-visible:ring-accent">
                    <x-icon name="user-round" class="h-5 w-5 text-primary/70" />
                    <span>Profile</span>
                  </a>
                </nav>
                <form method="POST" action="{{ route('logout') }}" class="border-t border-primary/10 pt-2">
                  @csrf
                  <button type="submit" class="flex w-full items-center gap-3 rounded-xl px-2 py-2 text-left text-sm text-primary/75 transition-colors hover:bg-primary/[0.04] hover:text-accent focus:outline-none focus-visible:ring-2 focus-visible:ring-accent">
                    <x-icon name="log-out" class="h-5 w-5" />
                    <span>Log Out</span>
                  </button>
                </form>
              </div>
            </details>

            <div class="relative" data-customer-notification-ui="desktop">
              <button
                type="button"
                @click.stop="toggleNotifications()"
                :aria-expanded="notificationsOpen"
                :aria-label="unreadNotificationCount > 0 ? 'Customer notifications, ' + unreadNotificationCount + ' unread' : 'Customer notifications'"
                aria-controls="customerNotificationsDesktop"
                class="relative inline-flex h-10 w-10 items-center justify-center rounded-full border border-primary/10 bg-white/70 text-primary transition-colors hover:border-accent/60 hover:text-accent focus:outline-none focus-visible:ring-2 focus-visible:ring-accent"
              >
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" aria-hidden="true">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.4-1.4A2 2 0 0 1 18 14.2V11a6 6 0 0 0-4.5-5.8V4a1.5 1.5 0 0 0-3 0v1.2A6 6 0 0 0 6 11v3.2a2 2 0 0 1-.6 1.4L4 17h5m6 0a3 3 0 0 1-6 0m6 0H9" />
                </svg>
                <span
                  @if ($initialUnreadNotificationCount === 0) hidden @endif
                  x-bind:hidden="unreadNotificationCount === 0"
                  x-text="unreadNotificationCount > 99 ? '99+' : unreadNotificationCount"
                  data-customer-unread-badge
                  class="absolute -right-1 -top-1 z-10 inline-flex min-h-5 min-w-5 items-center justify-center rounded-full bg-luxe-accent px-1 text-[10px] font-bold leading-none text-white ring-2 ring-white shadow-sm"
                  aria-label="Unread notifications"
                >{{ $initialUnreadNotificationCount > 99 ? '99+' : $initialUnreadNotificationCount }}</span>
              </button>
              <div
                id="customerNotificationsDesktop"
                x-cloak
                x-show="notificationsOpen"
                x-transition
                role="region"
                aria-label="Customer notifications"
                class="absolute right-0 z-50 mt-3 w-[min(22rem,calc(100vw-2rem))] overflow-hidden rounded-2xl border border-primary/10 bg-white text-primary shadow-[0_16px_40px_rgba(15,23,42,0.18)]"
              >
                @include('components.customer-notification-list', ['viewAllNotificationsUrl' => $customerNotificationsUrl])
              </div>
            </div>
          </div>
        @else
          <!-- Admin / Agent Desktop Navigation -->
          <nav aria-label="Primary Navigation" class="hidden xl:flex items-center gap-1 rounded-full bg-primary/[0.03] p-1 text-[11px] font-medium tracking-[0.12em] uppercase">
            <a href="#discover" data-nav-filter="ALL" class="nav-item rounded-full px-3 py-2 hover:bg-white/80 hover:text-accent transition-colors">
              Discover Properties
            </a>
            <a href="{{ route('agents.index') }}" @if(request()->routeIs('agents.*')) aria-current="page" @endif class="nav-item rounded-full px-3 py-2 hover:bg-white/80 hover:text-accent transition-colors">
              Find Agent
            </a>
            <a href="#about" class="nav-item rounded-full px-3 py-2 hover:bg-white/80 hover:text-accent transition-colors">
              About Us
            </a>
            <a href="#contact" class="nav-item rounded-full px-3 py-2 hover:bg-white/80 hover:text-accent transition-colors">
              Contact
            </a>
          </nav>

          <div class="hidden xl:flex items-center gap-3 shrink-0">
            <a
              href="{{ auth()->check() ? route('profile.edit') : route('login') }}"
              id="openSignInBtn"
              class="rounded-full px-3 py-2 text-[11px] font-medium tracking-[0.12em] uppercase hover:bg-white/70 hover:text-accent transition-colors"
            >
              {{ auth()->check() ? 'My Account' : 'Sign In' }}
            </a>
            <a
              href="#discover"
              id="headerExploreCta"
              class="text-[11px] font-semibold tracking-[0.12em] uppercase px-4 py-2.5 bg-primary text-white hover:bg-primary/90 rounded-full shadow-sm transition-colors"
            >
              Explore Properties
            </a>
          </div>
        @endif
      @else
        <!-- Guest Desktop Navigation -->
        <nav aria-label="Primary Navigation" class="hidden xl:flex items-center gap-1 rounded-full p-1 text-[11px] font-medium tracking-[0.12em] uppercase">
          <a href="{{ route('home') }}" class="nav-item rounded-full px-3 py-2 hover:bg-white/80 hover:text-accent transition-colors">
            Home
          </a>
          <a href="{{ route('home') }}#discover" data-nav-filter="ALL" class="nav-item rounded-full px-3 py-2 hover:bg-white/80 hover:text-accent transition-colors">
            Properties
          </a>
          <a href="{{ url('/properties/map') }}" @if(request()->is('properties/map')) aria-current="page" @endif class="nav-item rounded-full px-3 py-2 hover:bg-white/80 hover:text-accent transition-colors">
            Map Search
          </a>
          <a href="{{ route('agents.index') }}" @if(request()->routeIs('agents.*')) aria-current="page" @endif class="nav-item rounded-full px-3 py-2 hover:bg-white/80 hover:text-accent transition-colors">
            Find Agent
          </a>
          <a href="{{ route('home') }}#about" class="nav-item rounded-full px-3 py-2 hover:bg-white/80 hover:text-accent transition-colors">
            About
          </a>
          <a href="{{ route('home') }}#contact" class="nav-item rounded-full px-3 py-2 hover:bg-white/80 hover:text-accent transition-colors">
            Contact
          </a>
        </nav>

        <div class="hidden xl:flex items-center gap-2 shrink-0">
          <a
            href="{{ route('login') }}"
            id="openSignInBtn"
            @if(request()->routeIs('login')) aria-current="page" @endif
            class="rounded-full px-3 py-2.5 text-[11px] font-medium tracking-[0.12em] uppercase hover:bg-white/70 hover:text-accent transition-colors"
          >
            Login
          </a>
          <a
            href="{{ route('register') }}"
            id="openRegisterBtn"
            @if(request()->routeIs('register')) aria-current="page" @endif
            class="text-[11px] font-semibold tracking-[0.12em] uppercase px-4 py-2.5 bg-luxe-primary text-white hover:bg-luxe-secondary rounded-full shadow-sm transition-colors"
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
        aria-controls="mobileDrawer"
        class="xl:hidden inline-flex h-11 w-11 items-center justify-center shrink-0 rounded-full border border-primary/10 bg-white/60 text-primary hover:border-accent/60 hover:text-accent focus:outline-none focus-visible:ring-2 focus-visible:ring-accent transition-colors"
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
      class="hidden xl:hidden arch-container mt-2 max-h-[calc(100vh-5.25rem)] overflow-y-auto rounded-2xl border border-white/70 bg-white/95 px-5 py-5 text-primary shadow-[0_16px_40px_rgba(15,23,42,0.16)] backdrop-blur-xl space-y-5"
    >
      @auth
        @if ($isCustomerNavigation)
          <section aria-labelledby="mobile-public-heading">
            <h2 id="mobile-public-heading" class="mb-2 text-[10px] font-semibold uppercase tracking-[0.2em] text-accent">Explore</h2>
            <nav aria-label="Public navigation" class="flex flex-col divide-y divide-hairline/70 text-xs font-medium uppercase tracking-[0.12em]">
              <a href="{{ route('home') }}" data-nav-filter="ALL" @if(request()->routeIs('home')) aria-current="page" @endif class="mobile-nav-link py-3">
                Home
              </a>
              <a href="{{ route('role.properties.index', ['roleSlug' => \App\Support\AdminDashboardAccess::slugFor($navbarActiveRole)]) }}" @if(request()->routeIs('role.properties.*')) aria-current="page" @endif class="mobile-nav-link py-3">
                Properties
              </a>
              <a href="{{ url('/properties/map') }}" @if(request()->is('properties/map')) aria-current="page" @endif class="mobile-nav-link py-3">
                Map Search
              </a>
              <a href="{{ route('agents.index') }}" @if(request()->routeIs('agents.*')) aria-current="page" @endif class="mobile-nav-link py-3">
                Find Agent
              </a>
              <a href="{{ route('home') }}#about" class="mobile-nav-link py-3">
                About
              </a>
              <a href="{{ route('home') }}#contact" class="mobile-nav-link py-3">
                Contact
              </a>
            </nav>
          </section>
          <section aria-labelledby="mobile-account-heading" class="rounded-2xl border border-primary/10 bg-primary/[0.04] p-4 text-primary">
            <h2 id="mobile-account-heading" class="mb-2 text-[10px] font-semibold uppercase tracking-[0.2em] text-accent">My Account</h2>
            <div class="relative mb-3 xl:hidden" data-customer-notification-ui="mobile">
              <button
                type="button"
                @click.stop="toggleNotifications()"
                :aria-expanded="notificationsOpen"
                :aria-label="unreadNotificationCount > 0 ? 'Customer notifications, ' + unreadNotificationCount + ' unread' : 'Customer notifications'"
                aria-controls="customerNotificationsMobile"
                class="relative inline-flex min-h-11 w-full items-center justify-between rounded-xl border border-primary/10 bg-white px-3 py-2 text-left text-xs font-semibold uppercase tracking-[0.1em] text-primary transition-colors hover:border-accent/60 hover:text-accent focus:outline-none focus-visible:ring-2 focus-visible:ring-accent"
              >
                <span class="inline-flex items-center gap-2">
                  <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.4-1.4A2 2 0 0 1 18 14.2V11a6 6 0 0 0-4.5-5.8V4a1.5 1.5 0 0 0-3 0v1.2A6 6 0 0 0 6 11v3.2a2 2 0 0 1-.6 1.4L4 17h5m6 0a3 3 0 0 1-6 0m6 0H9" />
                  </svg>
                  Notifications
                </span>
                <span
                  @if ($initialUnreadNotificationCount === 0) hidden @endif
                  x-bind:hidden="unreadNotificationCount === 0"
                  x-text="unreadNotificationCount > 99 ? '99+' : unreadNotificationCount"
                  data-customer-unread-badge
                  class="inline-flex min-h-5 min-w-5 items-center justify-center rounded-full bg-luxe-accent px-1 text-[10px] font-semibold leading-none text-white"
                  aria-label="Unread notifications"
                >{{ $initialUnreadNotificationCount > 99 ? '99+' : $initialUnreadNotificationCount }}</span>
              </button>
              <div
                id="customerNotificationsMobile"
                x-cloak
                x-show="notificationsOpen"
                x-transition
                role="region"
                aria-label="Customer notifications"
                class="mt-2 w-full overflow-hidden rounded-xl border border-primary/10 bg-white text-primary shadow-sm"
              >
                @include('components.customer-notification-list', ['viewAllNotificationsUrl' => $customerNotificationsUrl])
              </div>
            </div>
            <nav aria-label="Customer account navigation" class="flex flex-col divide-y divide-primary/10 text-xs font-medium uppercase tracking-[0.12em]">
              <a href="{{ route('role.dashboard', ['roleSlug' => \App\Support\AdminDashboardAccess::slugFor($navbarActiveRole)]) }}" @if(request()->routeIs('role.dashboard')) aria-current="page" @endif class="mobile-nav-link py-3 transition-colors hover:text-accent">
                Overview
              </a>
              <a href="{{ route('role.inquiries.index', ['roleSlug' => \App\Support\AdminDashboardAccess::slugFor($navbarActiveRole)]) }}" @if(request()->routeIs('role.inquiries.*')) aria-current="page" @endif class="mobile-nav-link py-3 transition-colors hover:text-accent">
                My Inquiries
              </a>
              <a href="{{ route('role.customer-appointments.index', ['roleSlug' => \App\Support\AdminDashboardAccess::slugFor($navbarActiveRole)]) }}" @if(request()->routeIs('role.customer-appointments.*')) aria-current="page" @endif class="mobile-nav-link py-3 transition-colors hover:text-accent">
                My Appointments
              </a>
              <a href="{{ $customerNotificationsUrl }}" @if(request()->routeIs('role.notifications.*')) aria-current="page" @endif class="mobile-nav-link flex items-center justify-between py-3 transition-colors hover:text-accent">
                <span>Notifications</span>
                <span
                  @if ($initialUnreadNotificationCount === 0) hidden @endif
                  x-bind:hidden="unreadNotificationCount === 0"
                  x-text="unreadNotificationCount > 99 ? '99+' : unreadNotificationCount"
                  data-customer-unread-badge
                  class="inline-flex min-h-5 min-w-5 items-center justify-center rounded-full bg-luxe-accent px-1 text-[10px] font-semibold leading-none text-white"
                  aria-label="Unread notifications"
                >{{ $initialUnreadNotificationCount > 99 ? '99+' : $initialUnreadNotificationCount }}</span>
              </a>
              <a href="{{ route('role.favorites.index', ['roleSlug' => \App\Support\AdminDashboardAccess::slugFor($navbarActiveRole)]) }}" @if(request()->routeIs('role.favorites.*')) aria-current="page" @endif class="mobile-nav-link py-3 transition-colors hover:text-accent">
                My Favorites
              </a>
              <a href="{{ route('role.profile', ['roleSlug' => \App\Support\AdminDashboardAccess::slugFor($navbarActiveRole)]) }}" @if(request()->routeIs('role.profile*', 'role.twofactor.*')) aria-current="page" @endif class="mobile-nav-link py-3 transition-colors hover:text-accent">
                Profile
              </a>
            </nav>
            <form method="POST" action="{{ route('logout') }}" class="mt-2 border-t border-primary/10 pt-2">
              @csrf
              <button type="submit" class="mobile-nav-link w-full py-2 text-left text-xs font-medium uppercase tracking-[0.12em] text-primary/70 transition-colors hover:text-accent">
                Logout
              </button>
            </form>
          </section>
        @else
          <div class="flex flex-col space-y-3 text-xs font-medium uppercase tracking-[0.12em]">
            <a href="#discover" data-nav-filter="ALL" class="mobile-nav-link py-2 border-b border-hairline/70">
              Discover Properties
            </a>
            <a href="{{ route('agents.index') }}" @if(request()->routeIs('agents.*')) aria-current="page" @endif class="mobile-nav-link py-2 border-b border-hairline/70">
              Find Agent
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
              class="flex-1 text-center py-3 px-4 text-xs font-medium uppercase tracking-[0.12em] border border-primary/10 text-primary hover:border-accent/60 hover:text-accent rounded-full transition-colors"
            >
              {{ auth()->check() ? 'My Account' : 'Sign In' }}
            </a>
            <a
              href="#discover"
              class="mobile-nav-link flex-1 text-center py-3 px-4 text-xs font-semibold uppercase tracking-[0.12em] bg-primary text-white rounded-full"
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
          <a href="{{ url('/properties/map') }}" @if(request()->is('properties/map')) aria-current="page" @endif class="mobile-nav-link py-2 border-b border-hairline/70">
            Map Search
          </a>
          <a href="{{ route('agents.index') }}" @if(request()->routeIs('agents.*')) aria-current="page" @endif class="mobile-nav-link py-2 border-b border-hairline/70">
            Find Agent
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
            @if(request()->routeIs('login')) aria-current="page" @endif
            class="flex-1 text-center py-3 px-4 text-xs font-medium uppercase tracking-[0.12em] border border-primary/10 text-primary hover:border-accent/60 hover:text-accent rounded-full transition-colors"
          >
            Login
          </a>
          <a
            href="{{ route('register') }}"
            @if(request()->routeIs('register')) aria-current="page" @endif
            class="mobile-nav-link flex-1 text-center py-3 px-4 text-xs font-semibold uppercase tracking-[0.12em] bg-luxe-primary text-white rounded-full"
          >
            Register
          </a>
        </div>
      @endauth
    </div>
  </header>

  @if ($isCustomerNavigation)
    <script>
      document.addEventListener('alpine:init', () => {
        window.Alpine.data('customerNotificationMenu', () => ({
          notificationItems: [],
          unreadNotificationCount: 0,
          notificationsOpen: false,
          notificationsLoading: false,
          notificationActionInProgress: null,
          notificationError: '',
          notificationRetry: null,
          unreadCountPollingTimer: null,
          unreadCountPollingInProgress: false,
          unreadCountVisibilityHandler: null,

          init() {
            this.unreadNotificationCount = Number(this.$root.dataset.initialUnreadCount || 0);
            this.startUnreadCountPolling();
          },

          syncUnreadNotificationCount(count, notificationId = null, all = false) {
            const nextCount = Math.max(0, Number(count) || 0);
            this.unreadNotificationCount = nextCount;
            this.syncDashboardSummary(notificationId, all);
          },

          startUnreadCountPolling() {
            this.stopUnreadCountPolling();
            this.unreadCountVisibilityHandler = () => {
              if (document.visibilityState === 'visible') {
                this.startUnreadCountPollingInterval();
                this.refreshUnreadNotificationCount();
              } else {
                this.stopUnreadCountPollingInterval();
              }
            };

            document.addEventListener('visibilitychange', this.unreadCountVisibilityHandler);
            if (document.visibilityState === 'visible') {
              this.startUnreadCountPollingInterval();
            }
          },

          startUnreadCountPollingInterval() {
            if (this.unreadCountPollingTimer !== null) return;

            this.unreadCountPollingTimer = window.setInterval(() => {
              if (document.visibilityState === 'visible') {
                this.refreshUnreadNotificationCount();
              }
            }, 30000);
          },

          stopUnreadCountPollingInterval() {
            if (this.unreadCountPollingTimer !== null) {
              window.clearInterval(this.unreadCountPollingTimer);
              this.unreadCountPollingTimer = null;
            }
          },

          stopUnreadCountPolling() {
            this.stopUnreadCountPollingInterval();
            if (this.unreadCountVisibilityHandler !== null) {
              document.removeEventListener('visibilitychange', this.unreadCountVisibilityHandler);
              this.unreadCountVisibilityHandler = null;
            }
          },

          async refreshUnreadNotificationCount() {
            if (
              this.unreadCountPollingInProgress
              || document.visibilityState !== 'visible'
            ) return;

            this.unreadCountPollingInProgress = true;
            try {
              const response = await fetch(this.$root.dataset.unreadCountUrl, {
                credentials: 'same-origin',
                headers: { Accept: 'application/json' },
              });
              if (!response.ok) throw new Error(`Unread count request failed (${response.status}).`);

              const result = await response.json();
              if (!Number.isInteger(result.unread_count)) {
                throw new Error('Unread count response was invalid.');
              }

              this.syncUnreadNotificationCount(result.unread_count);
            } catch (error) {
              // Preserve the current valid badge count after a failed refresh.
            } finally {
              this.unreadCountPollingInProgress = false;
            }
          },

          destroy() {
            this.stopUnreadCountPolling();
          },

          toggleNotifications() {
            this.notificationsOpen = !this.notificationsOpen;
            if (this.notificationsOpen) {
              this.loadNotifications();
            }
          },

          openNotificationDetails(notification) {
            this.notificationsOpen = false;
            window.dispatchEvent(new CustomEvent('estate-luxe:notification-details-requested', {
              detail: { notification },
            }));
            if (!notification.read_at) {
              this.markNotificationRead(notification);
            }
          },

          async loadNotifications() {
            if (this.notificationsLoading) return;

            this.notificationsLoading = true;
            this.notificationError = '';
            this.notificationRetry = null;

            try {
              const response = await fetch(`${this.$root.dataset.notificationsUrl}?per_page=15`, {
                credentials: 'same-origin',
                headers: { Accept: 'application/json' },
              });
              if (!response.ok) throw new Error(`Notification request failed (${response.status}).`);

              const result = await response.json();
              if (!Array.isArray(result.data) || !Number.isFinite(Number(result.unread_count))) {
                throw new Error('Notification response was invalid.');
              }

              this.notificationItems = result.data;
              this.syncUnreadNotificationCount(result.unread_count);
            } catch (error) {
              this.notificationError = 'Could not load notifications. Please try again.';
              this.notificationRetry = () => this.loadNotifications();
            } finally {
              this.notificationsLoading = false;
            }
          },

          async markNotificationRead(notification) {
            if (notification.read_at || this.notificationActionInProgress !== null) return;

            this.notificationActionInProgress = notification.id;
            this.notificationError = '';
            this.notificationRetry = null;

            try {
              const response = await fetch(
                this.$root.dataset.notificationReadUrlTemplate.replace('__notification__', encodeURIComponent(notification.id)),
                this.postOptions()
              );
              if (!response.ok) throw new Error(`Notification update failed (${response.status}).`);

              const result = await response.json();
              if (!result.notification || !Number.isFinite(Number(result.unread_count))) {
                throw new Error('Notification update response was invalid.');
              }

              this.notificationItems = this.notificationItems.map((item) =>
                item.id === result.notification.id ? result.notification : item
              );
              this.syncUnreadNotificationCount(result.unread_count, result.notification.id, false);
            } catch (error) {
              this.notificationError = 'Could not update this notification. Please try again.';
              this.notificationRetry = () => this.markNotificationRead(notification);
              window.dispatchEvent(new CustomEvent('estate-luxe:notification-read-failed', {
                detail: { notificationId: notification.id },
              }));
            } finally {
              this.notificationActionInProgress = null;
            }
          },

          async markAllNotificationsRead() {
            if (this.unreadNotificationCount === 0 || this.notificationActionInProgress !== null) return;

            this.notificationActionInProgress = 'all';
            this.notificationError = '';
            this.notificationRetry = null;

            try {
              const response = await fetch(this.$root.dataset.notificationsReadAllUrl, this.postOptions());
              if (!response.ok) throw new Error(`Notification update failed (${response.status}).`);

              const result = await response.json();
              if (!Number.isFinite(Number(result.unread_count))) {
                throw new Error('Notification update response was invalid.');
              }

              const markedAt = new Date().toISOString();
              this.notificationItems = this.notificationItems.map((item) => ({
                ...item,
                read_at: item.read_at || markedAt,
              }));
              this.syncUnreadNotificationCount(result.unread_count, null, true);
            } catch (error) {
              this.notificationError = 'Could not update notifications. Please try again.';
              this.notificationRetry = () => this.markAllNotificationsRead();
            } finally {
              this.notificationActionInProgress = null;
            }
          },

          postOptions() {
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;

            return {
              method: 'POST',
              credentials: 'same-origin',
              headers: {
                Accept: 'application/json',
                'X-CSRF-TOKEN': csrfToken || '',
              },
            };
          },

          formatNotificationTime(value) {
            if (!value) return 'Time unavailable';

            const date = new Date(value);
            return Number.isNaN(date.getTime())
              ? 'Time unavailable'
              : date.toLocaleString(undefined, { dateStyle: 'medium', timeStyle: 'short' });
          },

          syncDashboardSummary(notificationId = null, all = false) {
            window.dispatchEvent(new CustomEvent('estate-luxe:notifications-updated', {
              detail: {
                unreadCount: this.unreadNotificationCount,
                notificationId,
                all,
              },
            }));
          },
        }));
      });
    </script>
  @endif

  <script>
    (() => {
      const mainHeader = document.getElementById('mainHeader');
      const navPill = document.getElementById('navPill');
      const mobileMenuToggle = document.getElementById('mobileMenuToggle');
      const mobileDrawer = document.getElementById('mobileDrawer');
      const mobileMenuIconOpen = document.getElementById('mobileMenuIconOpen');
      const mobileMenuIconClose = document.getElementById('mobileMenuIconClose');

      if (!mainHeader || !navPill || !mobileMenuToggle || !mobileDrawer) {
        return;
      }

      const hideThreshold = 100;
      let previousScrollY = window.scrollY;
      let previousScrolledState = null;
      let headerHidden = false;
      let scrollFramePending = false;

      function hasOpenNavigationInteraction() {
        const notificationPanels = [
          document.getElementById('customerNotificationsDesktop'),
          document.getElementById('customerNotificationsMobile'),
        ];
        const notificationOpen = notificationPanels.some((panel) =>
          panel && window.getComputedStyle(panel).display !== 'none'
        );

        return Boolean(
          mainHeader.querySelector('details[open]')
          || notificationOpen
          || !mobileDrawer.classList.contains('hidden')
          || mainHeader.contains(document.activeElement)
        );
      }

      function setHeaderHidden(hidden) {
        if (headerHidden === hidden) return;

        headerHidden = hidden;
        mainHeader.classList.toggle('is-hidden', hidden);
        mainHeader.inert = hidden;
        mainHeader.setAttribute('aria-hidden', String(hidden));
      }

      function updateHeaderOnScroll() {
        const currentScrollY = Math.max(0, window.scrollY);
        const keepVisible = currentScrollY <= hideThreshold || hasOpenNavigationInteraction();

        if (keepVisible) {
          setHeaderHidden(false);
        } else if (currentScrollY > previousScrollY) {
          setHeaderHidden(true);
        } else if (currentScrollY < previousScrollY) {
          setHeaderHidden(false);
        }

        previousScrollY = currentScrollY;

        const isScrolled = mainHeader.dataset.homepage !== 'true' || currentScrollY > 48;
        if (previousScrolledState !== isScrolled) {
          if (isScrolled) {
            navPill.style.background = 'rgba(255, 255, 255, 0.95)';
            navPill.style.borderColor = '#E2E8F0';
            navPill.style.boxShadow = '0 12px 38px rgba(15, 23, 42, 0.16)';
            navPill.classList.remove('bg-white/80', 'border-white/70', 'shadow-[0_10px_35px_rgba(15,23,42,0.12)]');
            navPill.classList.add('bg-white/95', 'border-hairline', 'shadow-[0_12px_38px_rgba(15,23,42,0.16)]');
          } else {
            navPill.style.background = 'rgba(255, 255, 255, 0.90)';
            navPill.style.borderColor = 'rgba(255, 255, 255, 0.84)';
            navPill.style.boxShadow = '0 10px 35px rgba(15, 23, 42, 0.12)';
            navPill.classList.remove('bg-white/95', 'border-hairline', 'shadow-[0_12px_38px_rgba(15,23,42,0.16)]');
            navPill.classList.add('bg-white/80', 'border-white/70', 'shadow-[0_10px_35px_rgba(15,23,42,0.12)]');
          }

          previousScrolledState = isScrolled;
        }
      }

      function scheduleHeaderUpdate() {
        if (scrollFramePending) return;

        scrollFramePending = true;
        window.requestAnimationFrame(() => {
          scrollFramePending = false;
          updateHeaderOnScroll();
        });
      }

      function setMobileMenuOpen(open) {
        mobileDrawer.classList.toggle('hidden', !open);
        mobileMenuIconOpen.classList.toggle('hidden', open);
        mobileMenuIconClose.classList.toggle('hidden', !open);
        mobileMenuToggle.setAttribute('aria-expanded', String(open));
        mobileMenuToggle.setAttribute('aria-label', open ? 'Close Navigation Menu' : 'Open Navigation Menu');
      }

      window.addEventListener('scroll', scheduleHeaderUpdate, { passive: true });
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

      document.addEventListener('click', (event) => {
        if (!mobileDrawer.classList.contains('hidden') && !mainHeader.contains(event.target)) {
          setMobileMenuOpen(false);
        }

        document.querySelectorAll('details[open]').forEach((details) => {
          if (!details.contains(event.target)) {
            details.removeAttribute('open');
          }
        });
      });

      document.addEventListener('keydown', (event) => {
        if (event.key !== 'Escape') {
          return;
        }

        setMobileMenuOpen(false);
        document.querySelectorAll('details[open]').forEach((details) => {
          details.removeAttribute('open');
        });
      });
    })();
  </script>
