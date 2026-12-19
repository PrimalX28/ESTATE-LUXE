@php
    $adminUser = auth()->user();
    $adminProfileUrl = \App\Support\AdminDashboardAccess::profileUrlFor($adminUser);
    $adminInitial = strtoupper(substr($adminUser->name ?? 'A', 0, 1));
    $adminPageTitle = trim($__env->yieldContent('title')) ?: 'Admin Dashboard';
@endphp

<header
    id="estate-luxe-admin-navbar"
    class="sticky top-0 z-30 w-full bg-white border-b border-[#E2E8F0]"
>
    <div class="grid min-h-[68px] grid-cols-[minmax(0,1fr)_auto] items-center gap-x-3 gap-y-3 px-4 py-3 sm:px-6 xl:grid-cols-[minmax(0,1fr)_minmax(0,24rem)_minmax(0,1fr)] xl:gap-6 xl:py-0">

        {{-- LEFT: Sidebar Toggle + Page Title --}}
        <div class="col-start-1 row-start-1 flex min-w-0 items-center gap-3">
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
                aria-label="Toggle navigation sidebar"
                class="inline-flex items-center justify-center w-9 h-9 rounded-lg border border-[#E2E8F0] bg-white text-[#0F172A] hover:bg-[#F8F9FA] focus:outline-none focus:ring-2 focus:ring-[#C6A15B]/40 transition-colors shrink-0"
            >
                <svg
                    class="w-[18px] h-[18px]"
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="1.75"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    aria-hidden="true"
                >
                    <line x1="3" y1="6" x2="21" y2="6"></line>
                    <line x1="3" y1="12" x2="21" y2="12"></line>
                    <line x1="3" y1="18" x2="21" y2="18"></line>
                </svg>
            </button>

            <div class="min-w-0 flex flex-col justify-center">
                <nav
                    aria-label="Breadcrumb"
                    class="hidden sm:flex items-center gap-1.5 text-xs text-[#64748B] truncate"
                >
                    <span>Dashboard</span>
                    <span class="text-slate-300 select-none">/</span>
                    <span class="font-medium text-[#0F172A] truncate">
                        {{ $adminPageTitle }}
                    </span>
                </nav>

                <h1 class="font-heading text-[15px] sm:text-base font-semibold tracking-tight text-[#0F172A] truncate">
                    {{ $adminPageTitle }}
                </h1>
            </div>
        </div>

        <div
            aria-hidden="true"
            class="col-span-2 row-start-2 flex h-10 w-full items-center gap-2.5 rounded-lg border border-[#E2E8F2] bg-[#F8F9FA] px-3.5 text-sm text-[#64748B] shadow-sm xl:col-span-1 xl:col-start-2 xl:row-start-1 xl:mx-auto xl:max-w-[24rem]"
        >
            <x-icon name="search" class="h-4 w-4 shrink-0 text-[#64748B]" />
            <span class="truncate">Search...</span>
        </div>

        {{-- RIGHT: Notifications + Admin Profile --}}
        <div class="col-start-2 row-start-1 flex shrink-0 items-center gap-2 sm:gap-3 xl:col-start-3 xl:justify-self-end">

            {{-- Notifications --}}
            <div class="relative">
                <button
                    type="button"
                    @click="notificationsOpen = !notificationsOpen; userMenuOpen = false"
                    :aria-expanded="notificationsOpen.toString()"
                    aria-label="Notifications"
                    class="relative inline-flex items-center justify-center w-9 h-9 rounded-lg text-[#64748B] hover:text-[#0F172A] hover:bg-[#F8F9FA] border border-transparent hover:border-[#E2E8F0] focus:outline-none focus:ring-2 focus:ring-[#C6A15B]/40 transition-colors"
                >
                    <svg
                        class="w-[18px] h-[18px]"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="1.75"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        aria-hidden="true"
                    >
                        <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"></path>
                        <path d="M13.73 21a2 2 0 0 1-3.46 0"></path>
                    </svg>
                    <span class="absolute right-2 top-2 h-2 w-2 rounded-full bg-[#C6A15B] ring-2 ring-white" aria-hidden="true"></span>
                </button>

                <div
                    x-cloak
                    x-show="notificationsOpen"
                    x-transition.origin.top.right
                    @click.outside="notificationsOpen = false"
                    class="absolute right-0 mt-2 w-72 sm:w-80 rounded-xl bg-white border border-[#E2E8F0] shadow-lg shadow-slate-900/5 z-50"
                >
                    <div class="px-4 py-3 border-b border-[#E2E8F0]">
                        <h2 class="text-sm font-semibold text-[#0F172A]">
                            Notifications
                        </h2>
                    </div>

                    <div class="px-4 py-6 text-center">
                        <p class="text-sm font-medium text-[#0F172A]">
                            No notifications available
                        </p>
                        <p class="text-xs text-[#64748B] mt-1">
                            Notifications are not available in this workspace.
                        </p>
                    </div>
                </div>
            </div>

            <div class="h-5 w-px bg-[#E2E8F0]" aria-hidden="true"></div>

            {{-- Admin Profile Dropdown --}}
            <div class="relative">
                <button
                    type="button"
                    @click="userMenuOpen = !userMenuOpen; notificationsOpen = false"
                    :aria-expanded="userMenuOpen.toString()"
                    aria-haspopup="true"
                    class="flex items-center gap-2 sm:gap-2.5 pl-1.5 pr-2 py-1 rounded-lg bg-[#F8F9FA] border border-[#E2E8F0] hover:bg-white focus:outline-none focus:ring-2 focus:ring-[#C6A15B]/40 transition-colors"
                >
                    @if ($adminUser->profile_image ?? false)
                        <img
                            src="{{ route('profile.image', ['user' => $adminUser]) }}"
                            alt="{{ $adminUser->name }}"
                            class="w-8 h-8 rounded-full object-cover border border-[#E2E8F0] shrink-0"
                        >
                    @else
                        <span class="w-8 h-8 rounded-full bg-[#0F172A] text-white text-xs font-semibold inline-flex items-center justify-center border border-[#1E293B] shrink-0">
                            {{ $adminInitial }}
                        </span>
                    @endif

                    <span class="hidden sm:flex flex-col items-start text-left leading-tight">
                        <span class="text-[13px] font-medium text-[#0F172A] max-w-[140px] truncate">
                            {{ $adminUser->name }}
                        </span>
                        <span class="text-[11px] font-medium text-[#C6A15B]">
                            Admin
                        </span>
                    </span>

                    <svg
                        class="hidden sm:block w-3.5 h-3.5 text-[#64748B] transition-transform duration-150 shrink-0"
                        :class="{ 'rotate-180': userMenuOpen }"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="2"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        aria-hidden="true"
                    >
                        <polyline points="6 9 12 15 18 9"></polyline>
                    </svg>
                </button>

                <div
                    x-cloak
                    x-show="userMenuOpen"
                    x-transition.origin.top.right
                    @click.outside="userMenuOpen = false"
                    @keydown.escape.window="userMenuOpen = false"
                    role="menu"
                    class="absolute right-0 mt-2 w-60 rounded-xl bg-white border border-[#E2E8F0] shadow-lg shadow-slate-900/5 py-1.5 z-50"
                >
                    <div class="px-4 py-2.5 border-b border-[#E2E8F0]">
                        <p class="text-xs font-semibold text-[#0F172A] truncate">
                            {{ $adminUser->name }}
                        </p>
                        <p class="text-[11px] text-[#64748B] truncate mt-0.5">
                            {{ $adminUser->email }}
                        </p>
                        <span class="inline-flex items-center mt-1.5 px-2 py-0.5 rounded text-[10px] font-medium bg-[#F8F9FA] text-[#0F172A] border border-[#E2E8F0]">
                            <span class="w-1.5 h-1.5 rounded-full bg-[#C6A15B] mr-1.5"></span>
                            Admin
                        </span>
                    </div>

                    <div class="py-1">
                        <a
                            href="{{ $adminProfileUrl }}"
                            role="menuitem"
                            class="flex items-center gap-2.5 px-4 py-2 text-[13px] text-[#0F172A] hover:bg-[#F8F9FA] transition-colors"
                        >
                            <svg
                                class="w-4 h-4 text-[#64748B]"
                                viewBox="0 0 24 24"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="1.75"
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                aria-hidden="true"
                            >
                                <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                                <circle cx="12" cy="7" r="4"></circle>
                            </svg>
                            <span>My Profile</span>
                        </a>
                    </div>

                    <div class="pt-1 border-t border-[#E2E8F0]">
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf

                            <button
                                type="submit"
                                role="menuitem"
                                class="w-full flex items-center gap-2.5 px-4 py-2 text-[13px] font-medium text-red-600 hover:bg-red-50/70 transition-colors text-left"
                            >
                                <svg
                                    class="w-4 h-4"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="1.75"
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    aria-hidden="true"
                                >
                                    <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
                                    <polyline points="16 17 21 12 16 7"></polyline>
                                    <line x1="21" y1="12" x2="9" y2="12"></line>
                                </svg>
                                <span>Logout</span>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</header>
