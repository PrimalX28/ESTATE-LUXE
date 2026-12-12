@props([
    'roleName' => null,
    'pageTitle' => null,
    'pageDescription' => null,
])

@php
    $dashboardUser = auth()->user();
    $isAdminNavbar = $roleName === 'Admin'
        || \App\Support\AdminDashboardAccess::isAdminDashboardRole($activeRole ?? null);
    $isAgentNavbar = ! $isAdminNavbar && $roleName === 'Agent';
    $dashboardProfileUrl = \App\Support\AdminDashboardAccess::profileUrlFor($dashboardUser);
    $dashboardInitial = strtoupper(substr($dashboardUser->name ?: $dashboardUser->email, 0, 1));
    $dashboardPageTitle = trim($pageTitle ?: '') ?: 'Dashboard';
    $dashboardBreadcrumb = $isAdminNavbar ? 'Dashboard' : 'Agent Workspace';
@endphp

@if ($isAdminNavbar || $isAgentNavbar)
    <header
        id="estate-luxe-dashboard-navbar"
        class="sticky top-0 z-30 h-[68px] w-full border-b border-luxe-border bg-white"
    >
        <div class="grid h-full grid-cols-[minmax(0,1fr)_auto] items-center gap-3 px-4 sm:px-6 lg:px-8 xl:grid-cols-[minmax(0,1fr)_minmax(16rem,24rem)_minmax(0,1fr)]">
            <div class="flex min-w-0 items-center gap-3">
                <button
                    type="button"
                    @click="
                        if (window.innerWidth < 1024) {
                            sidebarOpen = !sidebarOpen;
                        } else {
                            sidebarCollapsed = !sidebarCollapsed;
                            localStorage.setItem('sidebar-collapsed', sidebarCollapsed);
                        }
                    "
                    :aria-expanded="window.matchMedia('(min-width: 1024px)').matches ? !sidebarCollapsed : sidebarOpen"
                    aria-label="Toggle navigation sidebar"
                    class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg border border-luxe-border bg-white text-luxe-primary transition-colors hover:bg-luxe-bg focus:outline-none focus-visible:ring-2 focus-visible:ring-luxe-accent/40"
                >
                    <x-icon name="panel-left" class="h-[18px] w-[18px]" />
                </button>

                <div class="min-w-0">
                    <nav aria-label="Breadcrumb" class="hidden items-center gap-1.5 truncate text-xs text-luxe-muted sm:flex">
                        @if ($activeRole ?? false)
                            <a
                                href="{{ route('role.dashboard', ['roleSlug' => $roleSlugs[$activeRole->id]]) }}"
                                class="transition-colors hover:text-luxe-primary"
                            >
                                {{ $dashboardBreadcrumb }}
                            </a>
                        @else
                            <a href="{{ route('home') }}" class="transition-colors hover:text-luxe-primary">{{ $dashboardBreadcrumb }}</a>
                        @endif
                        <span class="text-slate-300 select-none">/</span>
                        <span class="truncate font-medium text-luxe-primary">{{ $dashboardPageTitle }}</span>
                    </nav>
                    <div class="flex min-w-0 items-center gap-3">
                        <h1 class="truncate font-heading text-[15px] font-semibold tracking-tight text-luxe-primary sm:text-base">
                            {{ $dashboardPageTitle }}
                        </h1>
                        @if ($pageDescription)
                            <span class="hidden h-4 border-l border-luxe-border md:block"></span>
                            <p class="hidden truncate text-sm text-luxe-muted md:block">{{ $pageDescription }}</p>
                        @endif
                    </div>
                </div>
            </div>

            @if ($isAdminNavbar)
                <div
                    aria-hidden="true"
                    class="hidden h-10 max-w-96 items-center gap-2.5 rounded-lg border border-luxe-border bg-luxe-bg px-3.5 text-sm text-luxe-muted xl:flex"
                >
                    <x-icon name="search" class="h-4 w-4 shrink-0" />
                    <span>Search...</span>
                </div>
            @else
                <div class="hidden xl:block" aria-hidden="true"></div>
            @endif

            <div class="flex items-center justify-end gap-2 sm:gap-3 xl:col-start-3">
                @if ($isAdminNavbar || $isAgentNavbar)
                    <div class="relative">
                        <button
                            type="button"
                            @click="notificationsOpen = !notificationsOpen; userMenuOpen = false"
                            @click.outside="notificationsOpen = false"
                            :aria-expanded="notificationsOpen"
                            aria-label="Notifications"
                            class="relative inline-flex h-9 w-9 items-center justify-center rounded-lg text-luxe-muted transition-colors hover:border-luxe-border hover:bg-luxe-bg hover:text-luxe-primary focus:outline-none focus-visible:ring-2 focus-visible:ring-luxe-accent/40"
                        >
                            <x-icon name="bell" class="h-[18px] w-[18px]" />
                            <span class="absolute right-2 top-2 h-1.5 w-1.5 rounded-full bg-luxe-accent ring-2 ring-white" aria-hidden="true"></span>
                        </button>

                        <div
                            x-cloak
                            x-show="notificationsOpen"
                            x-transition.origin.top.right
                            @click.outside="notificationsOpen = false"
                            class="absolute right-0 z-50 mt-2 w-72 rounded-xl border border-luxe-border bg-white py-1.5 shadow-lg shadow-slate-900/5 sm:w-80"
                        >
                            <div class="border-b border-luxe-border px-4 py-3">
                                <h2 class="text-sm font-semibold text-luxe-primary">Notifications</h2>
                            </div>
                            <div class="px-4 py-6 text-center">
                                <p class="text-sm font-medium text-luxe-primary">No notifications available</p>
                                <p class="mt-1 text-xs text-luxe-muted">Notifications are not available in this workspace.</p>
                            </div>
                        </div>
                    </div>

                    <span class="h-5 w-px bg-luxe-border" aria-hidden="true"></span>
                @endif

                <div class="relative">
                    <button
                        type="button"
                        @click="userMenuOpen = !userMenuOpen; notificationsOpen = false"
                        @click.outside="userMenuOpen = false"
                        :aria-expanded="userMenuOpen"
                        aria-haspopup="true"
                        aria-label="Open profile menu"
                        class="flex items-center gap-2 rounded-lg border border-luxe-border bg-luxe-bg py-1 pl-1.5 pr-2 text-left transition-colors hover:bg-white focus:outline-none focus-visible:ring-2 focus-visible:ring-luxe-accent/40"
                    >
                        @if ($dashboardUser->profileImage())
                            <img
                                src="{{ route('profile.image', ['user' => $dashboardUser]) }}"
                                alt="{{ $dashboardUser->name }}"
                                class="h-8 w-8 shrink-0 rounded-full border border-luxe-border object-cover"
                            >
                        @else
                            <span class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-full border border-luxe-primary/10 bg-luxe-primary text-xs font-semibold text-white">
                                {{ $dashboardInitial }}
                            </span>
                        @endif

                        <span class="hidden min-w-0 text-left sm:block">
                            <span class="block max-w-36 truncate text-[13px] font-medium leading-tight text-luxe-primary">
                                {{ $dashboardUser->name }}
                            </span>
                            <span class="mt-0.5 block text-[11px] font-medium leading-tight text-luxe-accent">
                                {{ $isAdminNavbar ? 'Admin' : 'Agent' }}
                            </span>
                        </span>

                        <x-icon
                            name="chevron-down"
                            class="hidden h-3.5 w-3.5 shrink-0 text-luxe-muted transition-transform duration-150 sm:block"
                            ::class="{ 'rotate-180': userMenuOpen }"
                        />
                    </button>

                    <div
                        x-cloak
                        x-show="userMenuOpen"
                        x-transition.origin.top.right
                        @click.outside="userMenuOpen = false"
                        @keydown.escape.window="userMenuOpen = false"
                        role="menu"
                        class="absolute right-0 z-50 mt-2 w-60 rounded-xl border border-luxe-border bg-white py-1.5 shadow-lg shadow-slate-900/5"
                    >
                        <div class="border-b border-luxe-border px-4 py-2.5">
                            <p class="truncate text-xs font-semibold text-luxe-primary">{{ $dashboardUser->name }}</p>
                            <p class="mt-0.5 truncate text-[11px] text-luxe-muted">{{ $dashboardUser->email }}</p>
                            <span class="mt-1.5 inline-flex items-center rounded border border-luxe-border bg-luxe-bg px-2 py-0.5 text-[10px] font-medium text-luxe-primary">
                                <span class="mr-1.5 h-1.5 w-1.5 rounded-full bg-luxe-accent"></span>
                                {{ $isAdminNavbar ? 'Admin' : 'Agent' }}
                            </span>
                        </div>

                        <div class="py-1">
                            <a
                                href="{{ $dashboardProfileUrl }}"
                                role="menuitem"
                                class="flex items-center gap-2.5 px-4 py-2 text-[13px] text-luxe-primary transition-colors hover:bg-luxe-bg"
                            >
                                <x-icon name="user-round" class="h-4 w-4 text-luxe-muted" />
                                <span>My Profile</span>
                            </a>
                        </div>

                        <div class="border-t border-luxe-border pt-1">
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button
                                    type="submit"
                                    role="menuitem"
                                    class="flex w-full items-center gap-2.5 px-4 py-2 text-left text-[13px] font-medium text-red-600 transition-colors hover:bg-red-50"
                                >
                                    <x-icon name="log-out" class="h-4 w-4" />
                                    <span>Logout</span>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </header>
@endif
