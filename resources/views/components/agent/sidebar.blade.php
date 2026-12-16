@props(['mode' => 'app'])

@php
    $agentRoleSlug = \App\Support\AdminDashboardAccess::slugFor($activeRole);
    $profileUrl = \App\Support\AdminDashboardAccess::profileUrlFor(auth()->user());
    $agentInitial = strtoupper(substr(auth()->user()->name ?: auth()->user()->email, 0, 1));
@endphp

<x-dashboard.sidebar-shell
    id="agent-sidebar"
    :mode="$mode"
    variant="agent"
    aside="Agent navigation"
    nav="Agent sidebar"
>
    <x-slot:header>
        <a href="{{ route('role.dashboard', ['roleSlug' => $agentRoleSlug]) }}" class="flex min-w-0 items-center gap-3" aria-label="{{ $agencyName }} Agent Dashboard">
            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg border border-[#B49155]/50 bg-[#1E293B] font-[&quot;Plus_Jakarta_Sans&quot;,sans-serif] text-sm font-bold text-[#D2B77E]">EL</span>
            <span class="min-w-0" :class="{ 'lg:hidden': sidebarCollapsed }">
                <span class="block truncate font-[&quot;Plus_Jakarta_Sans&quot;,sans-serif] text-sm font-bold leading-none tracking-[0.12em] text-white">{{ $agencyName }}</span>
                <span class="mt-1.5 block text-[9px] font-semibold uppercase tracking-[0.18em] text-[#B49155]">Agent Suite</span>
            </span>
        </a>
        <button
            type="button"
            @click="sidebarOpen = false"
            class="rounded-md p-1.5 text-slate-400 hover:bg-[#1E293B] hover:text-white lg:hidden"
            aria-label="Close Agent navigation"
        >
            <x-icon name="panel-left" class="h-5 w-5" />
        </button>
    </x-slot:header>

    @if (isset($availableRoles) && $availableRoles->count() > 1)
        <div class="mb-5 px-1">
            <label for="agent-active-role-switcher" class="mb-2 block text-[10px] font-semibold uppercase tracking-[0.14em] text-slate-400">Active role</label>
            <form method="POST" action="{{ route('active-role.update') }}">
                @csrf
                <select
                    id="agent-active-role-switcher"
                    name="role_id"
                    onchange="this.form.submit()"
                    class="w-full rounded-lg border border-[#334155] bg-[#1E293B] px-3 py-2 text-xs text-slate-200 outline-none focus:border-[#B49155] focus:ring-2 focus:ring-[#B49155]/30"
                    aria-label="Switch active role"
                >
                    @foreach ($availableRoles as $role)
                        <option value="{{ $role->id }}" @selected(($activeRole ?? null)?->id === $role->id)>
                            {{ \Illuminate\Support\Str::headline($role->name) }}
                        </option>
                    @endforeach
                </select>
            </form>
        </div>
    @endif

    <div>
        <p class="mb-2 px-3 text-[10px] font-semibold uppercase tracking-[0.14em] text-slate-500" :class="{ 'lg:hidden': sidebarCollapsed }">Workspace</p>
        <a
            href="{{ route('role.dashboard', ['roleSlug' => $agentRoleSlug]) }}"
            @click="sidebarOpen = false"
            @class([
                'group relative flex min-h-10 items-center gap-3 rounded-lg px-3 text-[13px] font-medium transition-colors',
                'border border-[#B49155]/30 bg-[#1E293B] text-white' => request()->routeIs('role.dashboard', 'dashboard'),
                'text-slate-300 hover:bg-[#1E293B]/70 hover:text-white' => ! request()->routeIs('role.dashboard', 'dashboard'),
            ])
            @if (request()->routeIs('role.dashboard', 'dashboard')) aria-current="page" @endif
            :title="sidebarCollapsed ? 'Dashboard' : null"
        >
            @if (request()->routeIs('role.dashboard', 'dashboard'))
                <span class="absolute inset-y-2 left-0 w-[3px] rounded-r-full bg-[#B49155]"></span>
            @endif
            <x-icon name="layout-dashboard" @class([
                'h-[18px] w-[18px] shrink-0',
                'text-[#D2B77E]' => request()->routeIs('role.dashboard', 'dashboard'),
                'text-slate-400 group-hover:text-slate-200' => ! request()->routeIs('role.dashboard', 'dashboard'),
            ]) />
            <span :class="{ 'lg:hidden': sidebarCollapsed }">Dashboard</span>
        </a>
    </div>

    <div class="mt-6">
        <p class="mb-2 px-3 text-[10px] font-semibold uppercase tracking-[0.14em] text-slate-500" :class="{ 'lg:hidden': sidebarCollapsed }">Property Management</p>
        <div class="space-y-1">
            <a
                href="{{ route('role.property-management') }}"
                @click="sidebarOpen = false"
                @class([
                    'group relative flex min-h-10 items-center gap-3 rounded-lg px-3 text-[13px] font-medium transition-colors',
                    'border border-[#B49155]/30 bg-[#1E293B] text-white' => request()->routeIs('role.property-management', 'properties.index', 'properties.show', 'properties.edit'),
                    'text-slate-300 hover:bg-[#1E293B]/70 hover:text-white' => ! request()->routeIs('role.property-management', 'properties.index', 'properties.show', 'properties.edit'),
                ])
                @if (request()->routeIs('role.property-management', 'properties.index', 'properties.show', 'properties.edit')) aria-current="page" @endif
                :title="sidebarCollapsed ? 'My Properties' : null"
            >
                @if (request()->routeIs('role.property-management', 'properties.index', 'properties.show', 'properties.edit'))
                    <span class="absolute inset-y-2 left-0 w-[3px] rounded-r-full bg-[#B49155]"></span>
                @endif
                <x-icon name="house" @class([
                    'h-[18px] w-[18px] shrink-0',
                    'text-[#D2B77E]' => request()->routeIs('role.property-management', 'properties.index', 'properties.show', 'properties.edit'),
                    'text-slate-400 group-hover:text-slate-200' => ! request()->routeIs('role.property-management', 'properties.index', 'properties.show', 'properties.edit'),
                ]) />
                <span :class="{ 'lg:hidden': sidebarCollapsed }">My Properties</span>
            </a>

            <a
                href="{{ route('properties.create') }}"
                @click="sidebarOpen = false"
                @class([
                    'group relative flex min-h-10 items-center gap-3 rounded-lg px-3 text-[13px] font-medium transition-colors',
                    'border border-[#B49155]/30 bg-[#1E293B] text-white' => request()->routeIs('properties.create', 'properties.store'),
                    'text-slate-300 hover:bg-[#1E293B]/70 hover:text-white' => ! request()->routeIs('properties.create', 'properties.store'),
                ])
                @if (request()->routeIs('properties.create', 'properties.store')) aria-current="page" @endif
                :title="sidebarCollapsed ? 'Add Property' : null"
            >
                @if (request()->routeIs('properties.create', 'properties.store'))
                    <span class="absolute inset-y-2 left-0 w-[3px] rounded-r-full bg-[#B49155]"></span>
                @endif
                <x-icon name="plus" @class([
                    'h-[18px] w-[18px] shrink-0',
                    'text-[#D2B77E]' => request()->routeIs('properties.create', 'properties.store'),
                    'text-slate-400 group-hover:text-slate-200' => ! request()->routeIs('properties.create', 'properties.store'),
                ]) />
                <span :class="{ 'lg:hidden': sidebarCollapsed }">Add Property</span>
            </a>

            <a
                href="{{ route('role.owners.index', ['roleSlug' => $agentRoleSlug]) }}"
                @click="sidebarOpen = false"
                @class([
                    'group relative flex min-h-10 items-center gap-3 rounded-lg px-3 text-[13px] font-medium transition-colors',
                    'border border-[#B49155]/30 bg-[#1E293B] text-white' => request()->routeIs('role.owners.*'),
                    'text-slate-300 hover:bg-[#1E293B]/70 hover:text-white' => ! request()->routeIs('role.owners.*'),
                ])
                @if (request()->routeIs('role.owners.*')) aria-current="page" @endif
                :title="sidebarCollapsed ? 'Owner Management' : null"
            >
                <x-icon name="users" @class([
                    'h-[18px] w-[18px] shrink-0',
                    'text-[#D2B77E]' => request()->routeIs('role.owners.*'),
                    'text-slate-400 group-hover:text-slate-200' => ! request()->routeIs('role.owners.*'),
                ]) />
                <span :class="{ 'lg:hidden': sidebarCollapsed }">Owner Management</span>
            </a>
        </div>
    </div>

    <div class="mt-6">
        <p class="mb-2 px-3 text-[10px] font-semibold uppercase tracking-[0.14em] text-slate-500" :class="{ 'lg:hidden': sidebarCollapsed }">Customer Management</p>
        <div class="space-y-1">
            <a
                href="{{ route('role.inquiries.index', ['roleSlug' => $agentRoleSlug]) }}"
                @click="sidebarOpen = false"
                @class([
                    'group relative flex min-h-10 items-center gap-3 rounded-lg px-3 text-[13px] font-medium transition-colors',
                    'border border-[#B49155]/30 bg-[#1E293B] text-white' => request()->routeIs('role.inquiries.*'),
                    'text-slate-300 hover:bg-[#1E293B]/70 hover:text-white' => ! request()->routeIs('role.inquiries.*'),
                ])
                @if (request()->routeIs('role.inquiries.*')) aria-current="page" @endif
                :title="sidebarCollapsed ? 'My Inquiries' : null"
            >
                @if (request()->routeIs('role.inquiries.*'))
                    <span class="absolute inset-y-2 left-0 w-[3px] rounded-r-full bg-[#B49155]"></span>
                @endif
                <x-icon name="message-square" @class([
                    'h-[18px] w-[18px] shrink-0',
                    'text-[#D2B77E]' => request()->routeIs('role.inquiries.*'),
                    'text-slate-400 group-hover:text-slate-200' => ! request()->routeIs('role.inquiries.*'),
                ]) />
                <span :class="{ 'lg:hidden': sidebarCollapsed }">My Inquiries</span>
            </a>

            <a
                href="{{ route('role.agent-appointments.index', ['roleSlug' => $agentRoleSlug]) }}"
                @click="sidebarOpen = false"
                @class([
                    'group relative flex min-h-10 items-center gap-3 rounded-lg px-3 text-[13px] font-medium transition-colors',
                    'border border-[#B49155]/30 bg-[#1E293B] text-white' => request()->routeIs('role.agent-appointments.*'),
                    'text-slate-300 hover:bg-[#1E293B]/70 hover:text-white' => ! request()->routeIs('role.agent-appointments.*'),
                ])
                @if (request()->routeIs('role.agent-appointments.*')) aria-current="page" @endif
                :title="sidebarCollapsed ? 'My Appointments' : null"
            >
                @if (request()->routeIs('role.agent-appointments.*'))
                    <span class="absolute inset-y-2 left-0 w-[3px] rounded-r-full bg-[#B49155]"></span>
                @endif
                <x-icon name="calendar-check" @class([
                    'h-[18px] w-[18px] shrink-0',
                    'text-[#D2B77E]' => request()->routeIs('role.agent-appointments.*'),
                    'text-slate-400 group-hover:text-slate-200' => ! request()->routeIs('role.agent-appointments.*'),
                ]) />
                <span :class="{ 'lg:hidden': sidebarCollapsed }">My Appointments</span>
            </a>

            <a
                href="{{ route('role.contract-signing.index', ['roleSlug' => $agentRoleSlug]) }}"
                @click="sidebarOpen = false"
                @class([
                    'group relative flex min-h-10 items-center gap-3 rounded-lg px-3 text-[13px] font-medium transition-colors',
                    'border border-[#B49155]/30 bg-[#1E293B] text-white' => request()->routeIs('role.contract-signing.*'),
                    'text-slate-300 hover:bg-[#1E293B]/70 hover:text-white' => ! request()->routeIs('role.contract-signing.*'),
                ])
                @if (request()->routeIs('role.contract-signing.*')) aria-current="page" @endif
                :title="sidebarCollapsed ? 'My Contracts' : null"
            >
                <x-icon name="file-text" class="h-[18px] w-[18px] shrink-0 text-slate-400 group-hover:text-slate-200" />
                <span :class="{ 'lg:hidden': sidebarCollapsed }">My Contracts</span>
            </a>
        </div>
    </div>

    <div class="mt-6">
        <p class="mb-2 px-3 text-[10px] font-semibold uppercase tracking-[0.14em] text-slate-500" :class="{ 'lg:hidden': sidebarCollapsed }">Transactions</p>
        <a
            href="{{ route('role.agent-deals.index', ['roleSlug' => $agentRoleSlug]) }}"
            @click="sidebarOpen = false"
            @class([
                'group relative flex min-h-10 items-center gap-3 rounded-lg px-3 text-[13px] font-medium transition-colors',
                'border border-[#B49155]/30 bg-[#1E293B] text-white' => request()->routeIs('role.agent-deals.*', 'role.deals.show'),
                'text-slate-300 hover:bg-[#1E293B]/70 hover:text-white' => ! request()->routeIs('role.agent-deals.*', 'role.deals.show'),
            ])
            @if (request()->routeIs('role.agent-deals.*', 'role.deals.show')) aria-current="page" @endif
            :title="sidebarCollapsed ? 'My Deals' : null"
        >
            @if (request()->routeIs('role.agent-deals.*', 'role.deals.show'))
                <span class="absolute inset-y-2 left-0 w-[3px] rounded-r-full bg-[#B49155]"></span>
            @endif
            <x-icon name="handshake" @class([
                'h-[18px] w-[18px] shrink-0',
                'text-[#D2B77E]' => request()->routeIs('role.agent-deals.*', 'role.deals.show'),
                'text-slate-400 group-hover:text-slate-200' => ! request()->routeIs('role.agent-deals.*', 'role.deals.show'),
            ]) />
            <span :class="{ 'lg:hidden': sidebarCollapsed }">My Deals</span>
        </a>
    </div>

    <div class="mt-6">
        <p class="mb-2 px-3 text-[10px] font-semibold uppercase tracking-[0.14em] text-slate-500" :class="{ 'lg:hidden': sidebarCollapsed }">Account</p>
        <div class="space-y-1">
            <a
                href="{{ route('role.notifications.index', ['roleSlug' => $agentRoleSlug]) }}"
                @click="sidebarOpen = false"
                @class([
                    'group flex min-h-10 items-center gap-3 rounded-lg px-3 text-[13px] font-medium transition-colors',
                    'border border-[#B49155]/30 bg-[#1E293B] text-white' => request()->routeIs('role.notifications.*'),
                    'text-slate-300 hover:bg-[#1E293B]/70 hover:text-white' => ! request()->routeIs('role.notifications.*'),
                ])
                @if (request()->routeIs('role.notifications.*')) aria-current="page" @endif
                :title="sidebarCollapsed ? 'Notifications' : null"
            >
                <x-icon name="bell" @class([
                    'h-[18px] w-[18px] shrink-0',
                    'text-[#D2B77E]' => request()->routeIs('role.notifications.*'),
                    'text-slate-400 group-hover:text-slate-200' => ! request()->routeIs('role.notifications.*'),
                ]) />
                <span :class="{ 'lg:hidden': sidebarCollapsed }">Notifications</span>
            </a>

            <a
                href="{{ $profileUrl }}"
                @click="sidebarOpen = false"
                @class([
                    'group flex min-h-10 items-center gap-3 rounded-lg px-3 text-[13px] font-medium transition-colors',
                    'border border-[#B49155]/30 bg-[#1E293B] text-white' => request()->routeIs('role.profile', 'role.profile.*', 'profile.*'),
                    'text-slate-300 hover:bg-[#1E293B]/70 hover:text-white' => ! request()->routeIs('role.profile', 'role.profile.*', 'profile.*'),
                ])
                :title="sidebarCollapsed ? 'My Profile' : null"
            >
                <x-icon name="user-round" class="h-[18px] w-[18px] shrink-0 text-slate-400 group-hover:text-slate-200" />
                <span :class="{ 'lg:hidden': sidebarCollapsed }">My Profile</span>
            </a>

            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="group flex min-h-10 w-full items-center gap-3 rounded-lg px-3 text-[13px] font-medium text-slate-300 transition-colors hover:bg-red-950/30 hover:text-red-300" :title="sidebarCollapsed ? 'Logout' : null">
                    <x-icon name="log-out" class="h-[18px] w-[18px] shrink-0 text-slate-400 group-hover:text-red-300" />
                    <span :class="{ 'lg:hidden': sidebarCollapsed }">Logout</span>
                </button>
            </form>
        </div>
    </div>

    <x-slot:footer>
        <div class="border-t border-[#1E293B] p-3">
            <div class="flex items-center gap-3 rounded-lg px-2 py-2">
                @if (auth()->user()->profileImage())
                    <img src="{{ route('profile.image', ['user' => auth()->user()]) }}" alt="{{ auth()->user()->name }}" class="h-9 w-9 shrink-0 rounded-full border border-[#334155] object-cover">
                @else
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full border border-[#B49155]/40 bg-[#1E293B] text-xs font-bold text-[#D2B77E]">
                        {{ $agentInitial }}
                    </span>
                @endif
                <div class="min-w-0 flex-1" :class="{ 'lg:hidden': sidebarCollapsed }">
                    <p class="truncate text-[13px] font-semibold text-slate-100">{{ auth()->user()->name }}</p>
                    <p class="mt-0.5 truncate text-[11px] text-slate-500">{{ auth()->user()->email }}</p>
                </div>
            </div>
        </div>
    </x-slot:footer>
</x-dashboard.sidebar-shell>
