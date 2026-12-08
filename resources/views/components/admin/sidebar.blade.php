@props(['mode' => 'standalone'])

@php
    $isAppLayout = $mode === 'app';
    $isDashboardActive = request()->routeIs('dashboard', 'role.dashboard');
    $isPropertyManagementActive = request()->routeIs('role.property-management', 'role.add-property');
    $isUserManagementActive = request()->routeIs('role.user-management', 'role.users.*');
    $isInquiryManagementActive = request()->routeIs('role.inquiries.*');
    $eligibleRoles = collect($availableRoles ?? [])->filter(
        fn ($role): bool => in_array($role->name, ['Admin', 'Agent', \App\Support\CustomerRole::NAME], true)
    );
@endphp

<div
    id="sidebar-backdrop"
    x-show="sidebarOpen"
    x-transition.opacity
    @click="sidebarOpen = false"
    class="fixed inset-0 bg-[#0F172A]/50 z-30 hidden lg:hidden transition-opacity"
    aria-hidden="true"
></div>

<aside
    id="sidebar"
    @class([
        'fixed inset-y-0 left-0 z-40 w-64 bg-[#0F172A] text-white transform -translate-x-full lg:translate-x-0 flex flex-col transition-transform duration-200 ease-in-out border-r border-[#1E293B] shrink-0',
        'lg:static lg:inset-auto' => ! $isAppLayout,
    ])
    :class="{ 'translate-x-0': sidebarOpen, '-translate-x-full': !sidebarOpen, 'lg:w-[5.5rem]': sidebarCollapsed }"
    aria-label="Admin sidebar navigation"
>
    <div class="h-16 flex items-center justify-between px-6 border-b border-[#1E293B] shrink-0">
        <a href="{{ \App\Support\AdminDashboardAccess::dashboardUrlFor(auth()->user()) }}" class="flex items-center gap-3">
            <div class="w-8 h-8 rounded bg-[#1E293B] border border-[#B49155]/50 flex items-center justify-center text-[#B49155] font-heading font-bold text-sm">
                EL
            </div>
            <div :class="{ 'lg:hidden': sidebarCollapsed }">
                <span class="font-heading font-bold tracking-wider text-sm text-white block leading-none">ESTATE LUXE</span>
                <span class="text-[10px] tracking-widest uppercase text-[#B49155] font-medium mt-1 block">Executive Suite</span>
            </div>
        </a>

        <button
            id="close-sidebar"
            type="button"
            @click="sidebarOpen = false"
            class="lg:hidden text-slate-400 hover:text-white p-1 rounded focus:outline-none"
            aria-label="Close Sidebar"
        >
            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
            </svg>
        </button>
    </div>

    <nav class="flex-1 overflow-y-auto py-5 px-3 space-y-6" aria-label="Admin Sidebar Navigation">
        @if ($eligibleRoles->count() > 1)
            <div class="px-3">
                <label for="admin-active-role-switcher" class="mb-2 block text-[11px] font-semibold uppercase tracking-wider text-slate-400">Active role</label>
                <form method="POST" action="{{ route('active-role.update') }}">
                    @csrf
                    <select
                        id="admin-active-role-switcher"
                        name="role_id"
                        class="w-full rounded-lg border border-[#1E293B] bg-[#1E293B] px-3 py-2 text-sm text-slate-200 focus:border-[#B49155] focus:outline-none focus:ring-2 focus:ring-[#B49155]/40"
                        aria-label="Switch active role"
                        onchange="this.form.submit()"
                    >
                        @foreach ($eligibleRoles as $role)
                            <option value="{{ $role->id }}" @selected(($activeRole ?? null)?->id === $role->id)>
                                {{ \Illuminate\Support\Str::headline($role->name) }}
                            </option>
                        @endforeach
                    </select>
                </form>
            </div>
        @endif

        <div>
            <p class="px-3 text-[11px] font-semibold uppercase tracking-wider text-slate-400 mb-2" :class="{ 'lg:hidden': sidebarCollapsed }">Overview</p>
            <ul class="space-y-1">
                <li>
                    <a
                        href="{{ \App\Support\AdminDashboardAccess::dashboardUrlFor(auth()->user()) }}"
                        @click="sidebarOpen = false"
                        @class([
                            'nav-link flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm transition-colors',
                            'bg-[#1E293B] text-white font-medium border-l-2 border-[#B49155]' => $isDashboardActive,
                            'text-slate-300 hover:bg-[#1E293B]/70 hover:text-white' => ! $isDashboardActive,
                        ])
                        @if ($isDashboardActive) aria-current="page" @endif
                    >
                        <svg @class([
                            'w-4 h-4 shrink-0',
                            'text-[#B49155]' => $isDashboardActive,
                            'text-slate-400' => ! $isDashboardActive,
                        ]) fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
                        </svg>
                        <span :class="{ 'lg:hidden': sidebarCollapsed }">Dashboard</span>
                    </a>
                </li>
            </ul>
        </div>

        <div>
            <p class="px-3 text-[11px] font-semibold uppercase tracking-wider text-slate-400 mb-2" :class="{ 'lg:hidden': sidebarCollapsed }">Agency Management</p>
            <ul class="space-y-1">
                <li>
                    <a
                        href="{{ route('role.property-management') }}"
                        @click="sidebarOpen = false"
                        @class([
                            'nav-link flex items-center gap-3 px-3 py-2 rounded-lg text-sm transition-colors',
                            'bg-[#1E293B] text-white font-medium border-l-2 border-[#B49155]' => $isPropertyManagementActive,
                            'text-slate-300 hover:bg-[#1E293B]/70 hover:text-white' => ! $isPropertyManagementActive,
                        ])
                        @if ($isPropertyManagementActive) aria-current="page" @endif
                    >
                        <svg @class([
                            'w-4 h-4 shrink-0',
                            'text-[#B49155]' => $isPropertyManagementActive,
                            'text-slate-400' => ! $isPropertyManagementActive,
                        ]) fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                        </svg>
                        <span :class="{ 'lg:hidden': sidebarCollapsed }">Property Management</span>
                    </a>
                </li>

                @can('manage users')
                    <li>
                        <a
                            href="{{ route('role.user-management') }}"
                            @click="sidebarOpen = false"
                            @class([
                                'nav-link flex items-center gap-3 px-3 py-2 rounded-lg text-sm transition-colors',
                                'bg-[#1E293B] text-white font-medium border-l-2 border-[#B49155]' => $isUserManagementActive,
                                'text-slate-300 hover:bg-[#1E293B]/70 hover:text-white' => ! $isUserManagementActive,
                            ])
                            @if ($isUserManagementActive) aria-current="page" @endif
                        >
                            <svg @class([
                                'w-4 h-4 shrink-0',
                                'text-[#B49155]' => $isUserManagementActive,
                                'text-slate-400' => ! $isUserManagementActive,
                            ]) fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
                            </svg>
                            <span :class="{ 'lg:hidden': sidebarCollapsed }">User Management</span>
                        </a>
                    </li>
                @endcan

                <li>
                    <a
                        href="{{ route('role.inquiries.index') }}"
                        @click="sidebarOpen = false"
                        @class([
                            'nav-link flex items-center justify-between px-3 py-2 rounded-lg text-sm transition-colors',
                            'bg-[#1E293B] text-white font-medium border-l-2 border-[#B49155]' => $isInquiryManagementActive,
                            'text-slate-300 hover:bg-[#1E293B]/70 hover:text-white' => ! $isInquiryManagementActive,
                        ])
                        @if ($isInquiryManagementActive) aria-current="page" @endif
                    >
                        <span class="flex items-center gap-3">
                            <svg @class([
                                'w-4 h-4 shrink-0',
                                'text-[#B49155]' => $isInquiryManagementActive,
                                'text-slate-400' => ! $isInquiryManagementActive,
                            ]) fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z" />
                            </svg>
                            <span :class="{ 'lg:hidden': sidebarCollapsed }">Inquiries</span>
                        </span>
                        <span class="text-xs font-medium bg-[#1E293B] text-slate-200 px-2 py-0.5 rounded-full border border-slate-700" :class="{ 'lg:hidden': sidebarCollapsed }">14</span>
                    </a>
                </li>

                <li>
                    <span class="nav-link flex items-center gap-3 px-3 py-2 rounded-lg text-sm transition-colors text-slate-300 hover:bg-[#1E293B]/70 hover:text-white" aria-disabled="true">
                        <svg class="w-4 h-4 shrink-0 text-slate-400" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                        </svg>
                        <span :class="{ 'lg:hidden': sidebarCollapsed }">Appointments</span>
                    </span>
                </li>
            </ul>
        </div>

        <div>
            <p class="px-3 text-[11px] font-semibold uppercase tracking-wider text-slate-400 mb-2" :class="{ 'lg:hidden': sidebarCollapsed }">Transactions &amp; Finance</p>
            <ul class="space-y-1">
                <li>
                    <span class="nav-link flex items-center gap-3 px-3 py-2 rounded-lg text-sm transition-colors text-slate-300 hover:bg-[#1E293B]/70 hover:text-white" aria-disabled="true">
                        <svg class="w-4 h-4 shrink-0 text-slate-400" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <span :class="{ 'lg:hidden': sidebarCollapsed }">Deals</span>
                    </span>
                </li>

                <li>
                    <span class="nav-link flex items-center gap-3 px-3 py-2 rounded-lg text-sm transition-colors text-slate-300 hover:bg-[#1E293B]/70 hover:text-white" aria-disabled="true">
                        <svg class="w-4 h-4 shrink-0 text-slate-400" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                        </svg>
                        <span :class="{ 'lg:hidden': sidebarCollapsed }">Contracts</span>
                    </span>
                </li>

                <li>
                    <span class="nav-link flex items-center gap-3 px-3 py-2 rounded-lg text-sm transition-colors text-slate-300 hover:bg-[#1E293B]/70 hover:text-white" aria-disabled="true">
                        <svg class="w-4 h-4 shrink-0 text-slate-400" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 14l6-6m-5.5.5h.01m4.99 5h.01M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16l3.5-2 3.5 2 3.5-2 3.5 2z" />
                        </svg>
                        <span :class="{ 'lg:hidden': sidebarCollapsed }">Invoices</span>
                    </span>
                </li>

                <li>
                    <span class="nav-link flex items-center gap-3 px-3 py-2 rounded-lg text-sm transition-colors text-slate-300 hover:bg-[#1E293B]/70 hover:text-white" aria-disabled="true">
                        <svg class="w-4 h-4 shrink-0 text-slate-400" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z" />
                        </svg>
                        <span :class="{ 'lg:hidden': sidebarCollapsed }">Payments</span>
                    </span>
                </li>

                <li>
                    <span class="nav-link flex items-center gap-3 px-3 py-2 rounded-lg text-sm transition-colors text-slate-300 hover:bg-[#1E293B]/70 hover:text-white" aria-disabled="true">
                        <svg class="w-4 h-4 shrink-0 text-slate-400" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <span :class="{ 'lg:hidden': sidebarCollapsed }">Agent Commissions</span>
                    </span>
                </li>
            </ul>
        </div>

        <div>
            <p class="px-3 text-[11px] font-semibold uppercase tracking-wider text-slate-400 mb-2" :class="{ 'lg:hidden': sidebarCollapsed }">System</p>
            <ul class="space-y-1">
                <li>
                    <span class="nav-link flex items-center gap-3 px-3 py-2 rounded-lg text-sm transition-colors text-slate-300 hover:bg-[#1E293B]/70 hover:text-white" aria-disabled="true">
                        <svg class="w-4 h-4 shrink-0 text-slate-400" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                        </svg>
                        <span :class="{ 'lg:hidden': sidebarCollapsed }">Reports</span>
                    </span>
                </li>

                <li>
                    <span class="nav-link flex items-center gap-3 px-3 py-2 rounded-lg text-sm transition-colors text-slate-300 hover:bg-[#1E293B]/70 hover:text-white" aria-disabled="true">
                        <svg class="w-4 h-4 shrink-0 text-slate-400" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                        </svg>
                        <span :class="{ 'lg:hidden': sidebarCollapsed }">Settings</span>
                    </span>
                </li>
            </ul>
        </div>
    </nav>

    <div class="p-4 border-t border-[#1E293B] text-xs text-slate-400 shrink-0">
        <p class="font-medium text-slate-300">ESTATE LUXE</p>
        <p class="mt-0.5 text-slate-500">Agency Management Portal</p>
    </div>
</aside>
