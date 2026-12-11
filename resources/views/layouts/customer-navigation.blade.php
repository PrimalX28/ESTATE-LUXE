@php
    $customerRoleSlug = ($activeRole ?? null)
        ? ($roleSlugs[$activeRole->id] ?? \App\Support\AdminDashboardAccess::slugFor($activeRole))
        : null;

    $publicNavigation = [
        [
            'label' => 'Discover',
            'url' => route('home').'#discover',
            'active' => request()->routeIs('home'),
        ],
        [
            'label' => 'Properties',
            'url' => route('role.properties.index', ['roleSlug' => $customerRoleSlug]),
            'active' => request()->routeIs('role.properties.*'),
        ],
        [
            'label' => 'About',
            'url' => route('home').'#about',
            'active' => false,
        ],
        [
            'label' => 'Contact',
            'url' => route('home').'#contact',
            'active' => false,
        ],
    ];

    $customerAccountNavigation = [
        [
            'label' => 'Overview',
            'url' => route('role.dashboard', ['roleSlug' => $customerRoleSlug]),
            'active' => request()->routeIs('role.dashboard'),
        ],
        [
            'label' => 'My Inquiries',
            'url' => route('role.inquiries.index', ['roleSlug' => $customerRoleSlug]),
            'active' => request()->routeIs('role.inquiries.*'),
        ],
        [
            'label' => 'My Appointments',
            'url' => route('role.customer-appointments.index', ['roleSlug' => $customerRoleSlug]),
            'active' => request()->routeIs('role.customer-appointments.*'),
        ],
        [
            'label' => 'My Contracts',
            'url' => route('role.contract-signing.index', ['roleSlug' => $customerRoleSlug]),
            'active' => request()->routeIs('role.contract-signing.*'),
        ],
        [
            'label' => 'My Favorites',
            'url' => route('role.favorites.index', ['roleSlug' => $customerRoleSlug]),
            'active' => request()->routeIs('role.favorites.*'),
        ],
        [
            'label' => 'Profile',
            'url' => route('role.profile', ['roleSlug' => $customerRoleSlug]),
            'active' => request()->routeIs('role.profile*'),
        ],
    ];
@endphp

<header class="sticky top-0 z-40 border-b border-[#B49155]/30 bg-[#0F172A]/[.98] text-white shadow-sm shadow-slate-950/10 backdrop-blur">
    <div class="mx-auto flex min-h-20 w-full max-w-[1440px] items-center justify-between gap-5 px-4 sm:px-6 lg:px-8">
        <a href="{{ route('home') }}" class="inline-flex shrink-0 items-center gap-3 rounded-md focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#B49155]" aria-label="ESTATE LUXE Home">
            <span class="flex h-9 w-9 items-center justify-center rounded-lg border border-[#B49155]/50 bg-white/5 text-[#B49155]">
                <x-icon name="layers" class="h-[18px] w-[18px]" />
            </span>
            <span class="text-sm font-semibold uppercase tracking-[0.22em] text-white">ESTATE LUXE</span>
        </a>

        <nav class="hidden items-center gap-5 xl:flex" aria-label="Public navigation">
            @foreach ($publicNavigation as $item)
                <a
                    href="{{ $item['url'] }}"
                    @if ($item['active']) aria-current="page" @endif
                    @class([
                        'rounded-md px-2 py-2 text-[11px] font-medium uppercase tracking-[0.12em] transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#B49155]',
                        'text-[#D2B77E]' => $item['active'],
                        'text-white/75 hover:text-[#D2B77E]' => ! $item['active'],
                    ])
                >
                    {{ $item['label'] }}
                </a>
            @endforeach
        </nav>

        <details class="relative hidden shrink-0 xl:block">
            <summary class="flex cursor-pointer list-none items-center gap-2 rounded-full border border-[#B49155]/60 px-4 py-2.5 text-[11px] font-semibold uppercase tracking-[0.12em] text-white transition-colors hover:border-[#B49155] hover:bg-white/10 focus:outline-none focus-visible:ring-2 focus-visible:ring-[#B49155]">
                My Account
                <x-icon name="chevron-down" class="h-4 w-4 text-[#B49155]" />
            </summary>
            <div class="absolute right-0 z-50 mt-3 w-64 rounded-xl border border-[#B49155]/30 bg-[#0F172A] p-2 text-white shadow-xl shadow-black/20">
                <div class="border-b border-white/10 px-3 py-2">
                    <p class="truncate text-sm font-medium">{{ auth()->user()->name }}</p>
                    <p class="truncate text-xs text-white/55">{{ auth()->user()->email }}</p>
                </div>
                @foreach ($customerAccountNavigation as $item)
                    <a
                        href="{{ $item['url'] }}"
                        @if ($item['active']) aria-current="page" @endif
                        @class([
                            'mt-1 block rounded-lg px-3 py-2.5 text-xs font-medium uppercase tracking-[0.1em] transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#B49155]',
                            'bg-white/10 text-[#D2B77E]' => $item['active'],
                            'text-white/85 hover:bg-white/10 hover:text-[#D2B77E]' => ! $item['active'],
                        ])
                    >
                        {{ $item['label'] }}
                    </a>
                @endforeach
                <form method="POST" action="{{ route('logout') }}" class="mt-1 border-t border-white/10 pt-1">
                    @csrf
                    <button type="submit" class="w-full rounded-lg px-3 py-2.5 text-left text-xs font-medium uppercase tracking-[0.1em] text-white/80 transition-colors hover:bg-white/10 hover:text-[#D2B77E] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#B49155]">
                        Logout
                    </button>
                </form>
            </div>
        </details>

        <button
            type="button"
            id="customerMobileMenuToggle"
            aria-label="Open customer navigation"
            aria-controls="customerMobileDrawer"
            aria-expanded="false"
            class="inline-flex h-10 w-10 items-center justify-center rounded-lg border border-white/20 text-white transition-colors hover:border-[#B49155] hover:text-[#D2B77E] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#B49155] xl:hidden"
        >
            <svg id="customerMobileMenuIconOpen" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="square" d="M4 7h16M4 12h16M4 17h16" />
            </svg>
            <svg id="customerMobileMenuIconClose" class="hidden h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="square" d="M6 6l12 12M18 6L6 18" />
            </svg>
        </button>
    </div>

    <div id="customerMobileDrawer" class="hidden border-t border-[#B49155]/20 bg-[#0F172A] px-4 py-5 sm:px-6 xl:hidden">
        <div class="mx-auto grid w-full max-w-[1440px] gap-6 sm:grid-cols-2 sm:gap-8">
            <section aria-labelledby="customer-mobile-public-heading">
                <h2 id="customer-mobile-public-heading" class="mb-2 text-[10px] font-semibold uppercase tracking-[0.2em] text-[#B49155]">Explore</h2>
                <nav aria-label="Public navigation" class="flex flex-col divide-y divide-white/10">
                    @foreach ($publicNavigation as $item)
                        <a
                            href="{{ $item['url'] }}"
                            @if ($item['active']) aria-current="page" @endif
                            class="customer-mobile-nav-link py-3 text-xs font-medium uppercase tracking-[0.12em] text-white/85 transition-colors hover:text-[#D2B77E] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#B49155]"
                        >
                            {{ $item['label'] }}
                        </a>
                    @endforeach
                </nav>
            </section>

            <section aria-labelledby="customer-mobile-account-heading" class="rounded-xl border border-[#B49155]/30 bg-white/[.04] p-4">
                <h2 id="customer-mobile-account-heading" class="mb-2 text-[10px] font-semibold uppercase tracking-[0.2em] text-[#B49155]">My Account</h2>
                <nav aria-label="Customer account navigation" class="flex flex-col divide-y divide-white/10">
                    @foreach ($customerAccountNavigation as $item)
                        <a
                            href="{{ $item['url'] }}"
                            @if ($item['active']) aria-current="page" @endif
                            class="customer-mobile-nav-link py-3 text-xs font-medium uppercase tracking-[0.12em] text-white/85 transition-colors hover:text-[#D2B77E] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#B49155]"
                        >
                            {{ $item['label'] }}
                        </a>
                    @endforeach
                </nav>
                <form method="POST" action="{{ route('logout') }}" class="mt-2 border-t border-white/10 pt-2">
                    @csrf
                    <button type="submit" class="customer-mobile-nav-link w-full py-2 text-left text-xs font-medium uppercase tracking-[0.12em] text-white/80 transition-colors hover:text-[#D2B77E] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#B49155]">
                        Logout
                    </button>
                </form>
            </section>
        </div>
    </div>
</header>

<script>
    (() => {
        const toggle = document.getElementById('customerMobileMenuToggle');
        const drawer = document.getElementById('customerMobileDrawer');
        const openIcon = document.getElementById('customerMobileMenuIconOpen');
        const closeIcon = document.getElementById('customerMobileMenuIconClose');

        if (!toggle || !drawer || !openIcon || !closeIcon) {
            return;
        }

        function setMenuOpen(open) {
            drawer.classList.toggle('hidden', !open);
            openIcon.classList.toggle('hidden', open);
            closeIcon.classList.toggle('hidden', !open);
            toggle.setAttribute('aria-expanded', String(open));
            toggle.setAttribute('aria-label', open ? 'Close customer navigation' : 'Open customer navigation');
        }

        toggle.addEventListener('click', () => {
            setMenuOpen(drawer.classList.contains('hidden'));
        });

        drawer.querySelectorAll('.customer-mobile-nav-link').forEach((link) => {
            link.addEventListener('click', () => setMenuOpen(false));
        });

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') {
                setMenuOpen(false);
            }
        });
    })();
</script>
