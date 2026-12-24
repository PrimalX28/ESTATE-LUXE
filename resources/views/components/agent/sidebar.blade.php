@props(['mode' => 'app'])

@php
    $agentRoleSlug = \App\Support\AdminDashboardAccess::slugFor($activeRole);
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
            @if (($agencySetting ?? null)?->profile_image_path)
                <img src="{{ route('agency.profile-image') }}" alt="" class="h-9 w-9 shrink-0 rounded-lg border border-[#C6A15B]/50 bg-white p-0.5 object-contain" aria-hidden="true">
            @else
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg border border-[#C6A15B]/50 bg-[#1E293B] font-[&quot;Plus_Jakarta_Sans&quot;,sans-serif] text-sm font-bold text-[#D2B77E]">EL</span>
            @endif
            <span class="min-w-0" :class="{ 'lg:hidden': sidebarCollapsed }">
                <span class="block truncate font-[&quot;Plus_Jakarta_Sans&quot;,sans-serif] text-sm font-bold leading-none tracking-[0.12em] text-white">{{ $agencyName }}</span>
                <span class="mt-1.5 block text-[9px] font-semibold uppercase tracking-[0.18em] text-[#C6A15B]">Agent Suite</span>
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
                    class="w-full rounded-lg border border-[#334155] bg-[#1E293B] px-3 py-2 text-xs text-slate-200 outline-none focus:border-[#C6A15B] focus:ring-2 focus:ring-[#C6A15B]/30"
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
                'border border-[#C6A15B]/30 bg-[#1E293B] text-white' => request()->routeIs('role.dashboard', 'dashboard'),
                'text-slate-300 hover:bg-[#1E293B]/70 hover:text-white' => ! request()->routeIs('role.dashboard', 'dashboard'),
            ])
            @if (request()->routeIs('role.dashboard', 'dashboard')) aria-current="page" @endif
            :title="sidebarCollapsed ? 'Dashboard' : null"
        >
            @if (request()->routeIs('role.dashboard', 'dashboard'))
                <span class="absolute inset-y-2 left-0 w-[3px] rounded-r-full bg-[#C6A15B]"></span>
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
        <p class="mb-2 px-3 text-[10px] font-semibold uppercase tracking-[0.14em] text-slate-500" :class="{ 'lg:hidden': sidebarCollapsed }">Clients</p>
        <div class="space-y-1">
            <a
                href="{{ route('role.inquiries.index', ['roleSlug' => $agentRoleSlug]) }}"
                @click="sidebarOpen = false"
                @class([
                    'group relative flex min-h-10 items-center gap-3 rounded-lg px-3 text-[13px] font-medium transition-colors',
                    'border border-[#C6A15B]/30 bg-[#1E293B] text-white' => request()->routeIs('role.inquiries.*'),
                    'text-slate-300 hover:bg-[#1E293B]/70 hover:text-white' => ! request()->routeIs('role.inquiries.*'),
                ])
                @if (request()->routeIs('role.inquiries.*')) aria-current="page" @endif
                :title="sidebarCollapsed ? 'Inquiries' : null"
            >
                @if (request()->routeIs('role.inquiries.*'))
                    <span class="absolute inset-y-2 left-0 w-[3px] rounded-r-full bg-[#C6A15B]"></span>
                @endif
                <x-icon name="message-square" @class([
                    'h-[18px] w-[18px] shrink-0',
                    'text-[#D2B77E]' => request()->routeIs('role.inquiries.*'),
                    'text-slate-400 group-hover:text-slate-200' => ! request()->routeIs('role.inquiries.*'),
                ]) />
                <span :class="{ 'lg:hidden': sidebarCollapsed }">Inquiries</span>
            </a>

            <a
                href="{{ route('role.agent-appointments.index', ['roleSlug' => $agentRoleSlug]) }}"
                @click="sidebarOpen = false"
                @class([
                    'group relative flex min-h-10 items-center gap-3 rounded-lg px-3 text-[13px] font-medium transition-colors',
                    'border border-[#C6A15B]/30 bg-[#1E293B] text-white' => request()->routeIs('role.agent-appointments.*') && ! request()->boolean('reschedule_requests'),
                    'text-slate-300 hover:bg-[#1E293B]/70 hover:text-white' => ! request()->routeIs('role.agent-appointments.*') || request()->boolean('reschedule_requests'),
                ])
                @if (request()->routeIs('role.agent-appointments.*') && ! request()->boolean('reschedule_requests')) aria-current="page" @endif
                :title="sidebarCollapsed ? 'Appointments' : null"
            >
                @if (request()->routeIs('role.agent-appointments.*') && ! request()->boolean('reschedule_requests'))
                    <span class="absolute inset-y-2 left-0 w-[3px] rounded-r-full bg-[#C6A15B]"></span>
                @endif
                <x-icon name="calendar-check" @class([
                    'h-[18px] w-[18px] shrink-0',
                    'text-[#D2B77E]' => request()->routeIs('role.agent-appointments.*') && ! request()->boolean('reschedule_requests'),
                    'text-slate-400 group-hover:text-slate-200' => ! request()->routeIs('role.agent-appointments.*') || request()->boolean('reschedule_requests'),
                ]) />
                <span :class="{ 'lg:hidden': sidebarCollapsed }">Appointments</span>
            </a>

            <a
                href="{{ route('role.agent-schedule', ['roleSlug' => $agentRoleSlug]) }}"
                @click="sidebarOpen = false"
                @class([
                    'group relative flex min-h-10 items-center gap-3 rounded-lg px-3 text-[13px] font-medium transition-colors',
                    'border border-[#C6A15B]/30 bg-[#1E293B] text-white' => request()->routeIs('role.agent-schedule'),
                    'text-slate-300 hover:bg-[#1E293B]/70 hover:text-white' => ! request()->routeIs('role.agent-schedule'),
                ])
                @if (request()->routeIs('role.agent-schedule')) aria-current="page" @endif
                :title="sidebarCollapsed ? 'Schedule' : null"
            >
                @if (request()->routeIs('role.agent-schedule'))
                    <span class="absolute inset-y-2 left-0 w-[3px] rounded-r-full bg-[#C6A15B]"></span>
                @endif
                <x-icon name="calendar-days" @class([
                    'h-[18px] w-[18px] shrink-0',
                    'text-[#D2B77E]' => request()->routeIs('role.agent-schedule'),
                    'text-slate-400 group-hover:text-slate-200' => ! request()->routeIs('role.agent-schedule'),
                ]) />
                <span :class="{ 'lg:hidden': sidebarCollapsed }">Schedule</span>
            </a>

            <a
                href="{{ route('role.agent-appointments.index', ['roleSlug' => $agentRoleSlug, 'reschedule_requests' => 1]) }}"
                @click="sidebarOpen = false"
                @class([
                    'group relative flex min-h-10 items-center gap-3 rounded-lg px-3 text-[13px] font-medium transition-colors',
                    'border border-[#C6A15B]/30 bg-[#1E293B] text-white' => request()->boolean('reschedule_requests') && request()->routeIs('role.agent-appointments.index', 'role.agent-appointments.show'),
                    'text-slate-300 hover:bg-[#1E293B]/70 hover:text-white' => ! request()->boolean('reschedule_requests') || ! request()->routeIs('role.agent-appointments.index', 'role.agent-appointments.show'),
                ])
                @if (request()->boolean('reschedule_requests') && request()->routeIs('role.agent-appointments.index', 'role.agent-appointments.show')) aria-current="page" @endif
                :title="sidebarCollapsed ? 'Reschedule Requests' : null"
            >
                @if (request()->boolean('reschedule_requests') && request()->routeIs('role.agent-appointments.index', 'role.agent-appointments.show'))
                    <span class="absolute inset-y-2 left-0 w-[3px] rounded-r-full bg-[#C6A15B]"></span>
                @endif
                <x-icon name="clock-3" @class([
                    'h-[18px] w-[18px] shrink-0',
                    'text-[#D2B77E]' => request()->boolean('reschedule_requests') && request()->routeIs('role.agent-appointments.index', 'role.agent-appointments.show'),
                    'text-slate-400 group-hover:text-slate-200' => ! request()->boolean('reschedule_requests') || ! request()->routeIs('role.agent-appointments.index', 'role.agent-appointments.show'),
                ]) />
                <span class="flex min-w-0 items-center gap-2" :class="{ 'lg:hidden': sidebarCollapsed }">
                    <span>Reschedule Requests</span>
                    <span
                        class="inline-flex min-w-5 items-center justify-center rounded-full border border-[#C6A15B]/30 bg-[#C6A15B]/10 px-1.5 py-0.5 text-[10px] font-semibold leading-none text-[#D2B77E]"
                        aria-label="{{ $rescheduleRequestCount }} pending reschedule {{ \Illuminate\Support\Str::plural('request', $rescheduleRequestCount) }}"
                        data-testid="agent-reschedule-request-count"
                    >{{ $rescheduleRequestCount }}</span>
                </span>
            </a>
        </div>
    </div>

    <div class="mt-6">
        <p class="mb-2 px-3 text-[10px] font-semibold uppercase tracking-[0.14em] text-slate-500" :class="{ 'lg:hidden': sidebarCollapsed }">Properties</p>
        <div class="space-y-1">
            <a
                href="{{ route('role.property-management') }}"
                @click="sidebarOpen = false"
                @class([
                    'group relative flex min-h-10 items-center gap-3 rounded-lg px-3 text-[13px] font-medium transition-colors',
                    'border border-[#C6A15B]/30 bg-[#1E293B] text-white' => request()->routeIs('role.property-management', 'properties.index', 'properties.show', 'properties.edit'),
                    'text-slate-300 hover:bg-[#1E293B]/70 hover:text-white' => ! request()->routeIs('role.property-management', 'properties.index', 'properties.show', 'properties.edit'),
                ])
                @if (request()->routeIs('role.property-management', 'properties.index', 'properties.show', 'properties.edit')) aria-current="page" @endif
                :title="sidebarCollapsed ? 'Properties' : null"
            >
                @if (request()->routeIs('role.property-management', 'properties.index', 'properties.show', 'properties.edit'))
                    <span class="absolute inset-y-2 left-0 w-[3px] rounded-r-full bg-[#C6A15B]"></span>
                @endif
                <x-icon name="house" @class([
                    'h-[18px] w-[18px] shrink-0',
                    'text-[#D2B77E]' => request()->routeIs('role.property-management', 'properties.index', 'properties.show', 'properties.edit'),
                    'text-slate-400 group-hover:text-slate-200' => ! request()->routeIs('role.property-management', 'properties.index', 'properties.show', 'properties.edit'),
                ]) />
                <span :class="{ 'lg:hidden': sidebarCollapsed }">Properties</span>
            </a>

            <a
                href="{{ route('role.owners.index', ['roleSlug' => $agentRoleSlug]) }}"
                @click="sidebarOpen = false"
                @class([
                    'group relative flex min-h-10 items-center gap-3 rounded-lg px-3 text-[13px] font-medium transition-colors',
                    'border border-[#C6A15B]/30 bg-[#1E293B] text-white' => request()->routeIs('role.owners.*'),
                    'text-slate-300 hover:bg-[#1E293B]/70 hover:text-white' => ! request()->routeIs('role.owners.*'),
                ])
                @if (request()->routeIs('role.owners.*')) aria-current="page" @endif
                :title="sidebarCollapsed ? 'Owners' : null"
            >
                <x-icon name="users" @class([
                    'h-[18px] w-[18px] shrink-0',
                    'text-[#D2B77E]' => request()->routeIs('role.owners.*'),
                    'text-slate-400 group-hover:text-slate-200' => ! request()->routeIs('role.owners.*'),
                ]) />
                <span :class="{ 'lg:hidden': sidebarCollapsed }">Owners</span>
            </a>
        </div>
    </div>

    <div class="mt-6">
        <p class="mb-2 px-3 text-[10px] font-semibold uppercase tracking-[0.14em] text-slate-500" :class="{ 'lg:hidden': sidebarCollapsed }">Account</p>
        <div class="space-y-1">
            <a
                href="{{ route('role.notifications.index', ['roleSlug' => $agentRoleSlug]) }}"
                @click="sidebarOpen = false"
                @class([
                    'group flex min-h-10 items-center gap-3 rounded-lg px-3 text-[13px] font-medium transition-colors',
                    'border border-[#C6A15B]/30 bg-[#1E293B] text-white' => request()->routeIs('role.notifications.*'),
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
        </div>
    </div>

</x-dashboard.sidebar-shell>
