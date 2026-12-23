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
    $isAdminDashboardHome = $isAdminNavbar && request()->routeIs('role.dashboard', 'dashboard');
    $isAgentDashboardHome = $isAgentNavbar && request()->routeIs('role.dashboard');
    $dashboardNotificationsUrl = ($activeRole ?? null)
        ? route('role.notifications.index', ['roleSlug' => \App\Support\AdminDashboardAccess::slugFor($activeRole)])
        : null;
@endphp

@if ($isAdminNavbar || $isAgentNavbar)
    <header
        id="estate-luxe-dashboard-navbar"
        class="sticky top-0 z-30 h-[68px] w-full border-b border-luxe-border bg-white"
    >
        <div class="grid h-full grid-cols-[minmax(0,1fr)_auto] items-center gap-3 px-4 sm:px-6 lg:px-8">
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
                    @unless ($isAdminDashboardHome || $isAgentDashboardHome)
                        <nav aria-label="Breadcrumb" @class([
                            'hidden items-center gap-1.5 truncate text-luxe-muted sm:flex',
                            'text-sm' => $isAdminNavbar,
                            'text-xs' => ! $isAdminNavbar,
                        ])>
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
                    @endunless
                    @unless (request()->routeIs('role.property-management', 'role.property-categories.*', 'role.property-types.*') || ($isAdminNavbar && request()->routeIs('role.inquiries.index', 'role.owners.index', 'role.appointments.index', 'role.users.index', 'role.user-management', 'role.notifications.index', 'role.settings.edit')) || ($isAgentNavbar && request()->routeIs('role.inquiries.index')))
                        <div class="flex min-w-0 items-center gap-3">
                            <h1 class="truncate font-heading text-[15px] font-semibold tracking-tight text-luxe-primary sm:text-base">
                                {{ $dashboardPageTitle }}
                            </h1>
                            @if ($pageDescription)
                                <span class="hidden h-4 border-l border-luxe-border md:block"></span>
                                <p class="hidden truncate text-sm text-luxe-muted md:block">{{ $pageDescription }}</p>
                            @endif
                        </div>
                    @endunless
                </div>
            </div>

            <div class="flex items-center justify-end gap-2 sm:gap-3">
                @if ($isAdminNavbar || $isAgentNavbar)
                    <div class="relative">
                        <button
                            type="button"
                            @click="notificationsOpen = !notificationsOpen; userMenuOpen = false; if (notificationsOpen) loadNotifications()"
                            @click.outside="notificationsOpen = false"
                            :aria-expanded="notificationsOpen"
                            aria-label="Notifications"
                            class="relative inline-flex h-9 w-9 items-center justify-center rounded-lg text-luxe-muted transition-colors hover:border-luxe-border hover:bg-luxe-bg hover:text-luxe-primary focus:outline-none focus-visible:ring-2 focus-visible:ring-luxe-accent/40"
                        >
                            <x-icon name="bell" class="h-[18px] w-[18px]" />
                            <span
                                x-cloak
                                x-show="unreadNotificationCount > 0"
                                x-text="unreadNotificationCount > 99 ? '99+' : unreadNotificationCount"
                                class="absolute -right-1 -top-1 inline-flex min-h-4 min-w-4 items-center justify-center rounded-full bg-luxe-accent px-1 text-[9px] font-bold leading-none text-white ring-2 ring-white"
                                aria-label="Unread notifications"
                            ></span>
                        </button>

                        <div
                            x-cloak
                            x-show="notificationsOpen"
                            x-transition.origin.top.right
                            @click.outside="notificationsOpen = false"
                            class="absolute right-0 z-50 mt-2 w-72 max-w-[calc(100vw-2rem)] overflow-hidden rounded-xl border border-luxe-border bg-white shadow-lg shadow-slate-900/5 sm:w-80"
                        >
                            <div class="flex items-center justify-between gap-3 border-b border-luxe-border px-4 py-3">
                                <div class="min-w-0">
                                    <h2 class="text-sm font-semibold text-luxe-primary">Notifications</h2>
                                    <p class="mt-0.5 text-[11px] text-luxe-muted" x-text="`${unreadNotificationCount} unread`"></p>
                                </div>
                                <button
                                    type="button"
                                    x-show="unreadNotificationCount > 0"
                                    @click="markAllNotificationsAsRead()"
                                    :disabled="notificationActionInProgress !== null"
                                    class="shrink-0 rounded-md px-2 py-1 text-[11px] font-semibold text-luxe-primary transition-colors hover:bg-luxe-bg disabled:cursor-not-allowed disabled:opacity-50"
                                >
                                    <span x-text="notificationActionInProgress === 'all' ? 'Marking...' : 'Mark all as read'"></span>
                                </button>
                            </div>

                            <div class="max-h-96 overflow-y-auto">
                                <div
                                    x-show="notificationError"
                                    role="alert"
                                    class="mx-3 mt-3 rounded-lg border border-rose-200 bg-rose-50 px-3 py-2.5 text-xs text-rose-700"
                                >
                                    <p x-text="notificationError"></p>
                                    <button
                                        type="button"
                                        @click="loadNotifications()"
                                        :disabled="notificationsLoading"
                                        class="mt-2 font-semibold underline underline-offset-2 disabled:opacity-50"
                                    >
                                        Retry
                                    </button>
                                </div>

                                <div
                                    x-show="notificationsLoading"
                                    class="flex items-center justify-center gap-2 px-4 py-8 text-xs text-luxe-muted"
                                    role="status"
                                >
                                    <span class="h-4 w-4 animate-spin rounded-full border-2 border-luxe-border border-t-luxe-accent" aria-hidden="true"></span>
                                    <span>Loading notifications...</span>
                                </div>

                                <div
                                    x-show="!notificationsLoading && !notificationError && notificationItems.length === 0"
                                    class="px-4 py-8 text-center"
                                >
                                    <p class="text-sm font-medium text-luxe-primary">You're all caught up</p>
                                    <p class="mt-1 text-xs text-luxe-muted">No notifications to display.</p>
                                </div>

                                <ul x-show="!notificationsLoading && notificationItems.length > 0" class="divide-y divide-luxe-border">
                                    <template x-for="notification in notificationItems" :key="notification.id">
                                        <li
                                            class="px-4 py-3 transition-colors"
                                            :class="notification.read_at ? 'bg-white' : 'bg-luxe-bg/60'"
                                        >
                                            <div class="flex items-start justify-between gap-3">
                                                <button
                                                    type="button"
                                                    @click.stop="openNotificationDetails(notification)"
                                                    :disabled="notificationActionInProgress !== null"
                                                    class="min-w-0 flex-1 text-left focus:outline-none focus-visible:ring-2 focus-visible:ring-luxe-accent disabled:cursor-wait"
                                                >
                                                    <span class="flex items-center gap-2">
                                                        <span
                                                            class="h-1.5 w-1.5 shrink-0 rounded-full"
                                                            :class="notification.read_at ? 'bg-transparent' : 'bg-luxe-accent'"
                                                            aria-hidden="true"
                                                        ></span>
                                                        <span class="truncate text-xs font-semibold text-luxe-primary" x-text="notification.title"></span>
                                                        <span
                                                            class="shrink-0 rounded-full px-2 py-0.5 text-[9px] font-semibold uppercase tracking-[0.08em]"
                                                            :class="notification.read_at ? 'bg-slate-100 text-slate-500' : 'bg-[#F3E9D3] text-[#7A5E2E]'"
                                                            x-text="notification.read_at ? 'Read' : 'Unread'"
                                                        ></span>
                                                    </span>
                                                    <span class="mt-1 block pl-3.5 text-xs leading-5 text-luxe-muted" x-text="notification.message"></span>
                                                    <time
                                                        class="mt-1.5 block pl-3.5 text-[10px] text-slate-400"
                                                        :datetime="notification.created_at || ''"
                                                        x-text="formatNotificationDate(notification.created_at)"
                                                    ></time>
                                                </button>
                                                <button
                                                    type="button"
                                                    x-show="!notification.read_at"
                                                    @click="markNotificationAsRead(notification)"
                                                    :disabled="notificationActionInProgress !== null"
                                                    class="shrink-0 rounded-md px-1.5 py-1 text-[10px] font-semibold text-luxe-primary transition-colors hover:bg-white disabled:cursor-not-allowed disabled:opacity-50"
                                                    x-text="notificationActionInProgress === notification.id ? 'Saving...' : 'Mark read'"
                                                ></button>
                                            </div>
                                        </li>
                                    </template>
                                </ul>
                            </div>

                            @if ($dashboardNotificationsUrl)
                                <div class="border-t border-luxe-border p-2">
                                    <a
                                        href="{{ $dashboardNotificationsUrl }}"
                                        class="flex items-center justify-center gap-1.5 rounded-lg px-3 py-2 text-[11px] font-semibold uppercase tracking-[0.08em] text-luxe-primary transition-colors hover:bg-luxe-bg hover:text-luxe-accent"
                                    >
                                        View all notifications
                                    </a>
                                </div>
                            @endif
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
