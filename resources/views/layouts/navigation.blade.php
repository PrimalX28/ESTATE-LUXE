@php($isEstateLuxeAdmin = \App\Support\AdminDashboardAccess::isAdminDashboardRole($activeRole ?? null))

@if ($isEstateLuxeAdmin)
    <x-admin.sidebar mode="app" />
@elseif (($activeRole ?? null)?->name === 'Agent')
    <x-agent.sidebar mode="app" />
@else
<div
    x-cloak
    x-show="sidebarOpen"
    x-transition.opacity
    @click="sidebarOpen = false"
    @class([
        'fixed inset-0 z-40 lg:hidden',
        'bg-luxe-primary/50' => $isEstateLuxeAdmin,
        'bg-slate-950/40' => ! $isEstateLuxeAdmin,
    ])
    aria-hidden="true"
></div>

<aside
    @class([
        'fixed inset-y-0 left-0 z-50 flex w-64 -translate-x-full flex-col border-r text-slate-300 transition-[width,transform] duration-200 lg:translate-x-0',
        'admin-sidebar' => $isEstateLuxeAdmin,
        'border-luxe-secondary bg-luxe-primary' => $isEstateLuxeAdmin,
        'border-slate-800 bg-slate-950' => ! $isEstateLuxeAdmin,
    ])
    :class="{ 'translate-x-0': sidebarOpen, '-translate-x-full': !sidebarOpen, 'lg:w-[5.5rem]': sidebarCollapsed }"
    aria-label="Main navigation"
>
    <div @class([
        'flex h-16 items-center gap-3 border-b px-5',
        'border-luxe-secondary' => $isEstateLuxeAdmin,
        'h-[4.5rem] border-slate-800' => ! $isEstateLuxeAdmin,
    ])>
        @if ($isEstateLuxeAdmin)
            <a href="{{ route('role.dashboard', ['roleSlug' => $roleSlugs[$activeRole->id]]) }}" class="flex min-w-0 items-center gap-3">
                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded border border-luxe-accent/50 bg-luxe-secondary font-heading text-sm font-bold text-luxe-accent">EL</span>
                <span class="min-w-0" :class="{ 'lg:hidden': sidebarCollapsed }">
                    <span class="block truncate font-heading text-sm font-bold leading-none tracking-wider text-white">ESTATE LUXE</span>
                    <span class="mt-1 block text-[10px] font-medium uppercase tracking-widest text-luxe-accent">Executive Suite</span>
                </span>
            </a>
        @else
            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-indigo-500 text-white">
                <x-icon name="layers" class="h-[18px] w-[18px]" />
            </span>
            <span class="truncate text-sm font-semibold tracking-wide text-white" :class="{ 'lg:hidden': sidebarCollapsed }">
                {{ config('app.name', 'Workspace') }}
            </span>
        @endif
    </div>

    <div class="flex-1 overflow-y-auto px-3 py-5">
        @if (isset($availableRoles) && $availableRoles->count() > 1)
            <label for="active-role-switcher" class="sidebar-label">Active role</label>
            <form method="POST" action="{{ route('active-role.update') }}" class="mb-5">
                @csrf
                <select id="active-role-switcher" name="role_id" @class([
                    'w-full rounded-lg border px-3 py-2 text-sm focus:outline-none focus:ring-2',
                    'border-luxe-secondary bg-luxe-secondary text-slate-200 focus:border-luxe-accent focus:ring-luxe-accent/40' => $isEstateLuxeAdmin,
                    'border-slate-700 bg-slate-900 text-slate-200 focus:border-indigo-400 focus:ring-indigo-400/40' => ! $isEstateLuxeAdmin,
                ])
                    aria-label="Switch active role" onchange="this.form.submit()">
                    @foreach ($availableRoles as $role)
                        <option value="{{ $role->id }}" @selected(($activeRole ?? null)?->id === $role->id)>
                            {{ \Illuminate\Support\Str::headline($role->name) }}
                        </option>
                    @endforeach
                </select>
            </form>
        @endif
        <p class="sidebar-label" :class="{ 'lg:hidden': sidebarCollapsed }">{{ $isEstateLuxeAdmin ? 'Overview' : 'Workspace' }}</p>
        <nav class="space-y-1" aria-label="Workspace">
            @if ((($activeRole ?? null) || auth()->user()->can('access-admin-dashboard')) && ($activeRole ?? null)?->name !== \App\Support\CustomerRole::NAME)
                <a href="{{ ($activeRole ?? null) ? route('role.dashboard', ['roleSlug' => $roleSlugs[$activeRole->id]]) : route('dashboard') }}" @click="sidebarOpen = false" @class([
                    'relative flex min-h-[2.5rem] items-center gap-3 rounded-lg px-3 text-[13px] font-medium transition-colors focus-visible:outline-none focus-visible:ring-2',
                    'border border-luxe-accent/40 bg-luxe-secondary text-white focus-visible:ring-luxe-accent' => $isEstateLuxeAdmin && request()->routeIs('dashboard', 'role.dashboard'),
                    'text-slate-300 hover:bg-luxe-secondary/70 hover:text-white focus-visible:ring-luxe-accent' => $isEstateLuxeAdmin && ! request()->routeIs('dashboard', 'role.dashboard'),
                    'sidebar-link' => ! $isEstateLuxeAdmin,
                    'sidebar-link-active' => ! $isEstateLuxeAdmin && request()->routeIs('dashboard', 'role.dashboard'),
                ]) :title="sidebarCollapsed ? 'Dashboard' : null">
                    @if ($isEstateLuxeAdmin && request()->routeIs('dashboard', 'role.dashboard'))
                        <span class="absolute bottom-1.5 left-0 top-1.5 w-[3px] rounded-r bg-luxe-accent"></span>
                    @endif
                    <x-icon name="layout-dashboard" @class([
                        'h-[18px] w-[18px] shrink-0',
                        'text-luxe-accent' => $isEstateLuxeAdmin && request()->routeIs('dashboard', 'role.dashboard'),
                        'text-slate-400' => ! $isEstateLuxeAdmin || ! request()->routeIs('dashboard', 'role.dashboard'),
                    ]) />
                    <span :class="{ 'lg:hidden': sidebarCollapsed }">Dashboard</span>
                </a>
            @endif
            @if (($activeRole ?? null)?->name === 'Agent')
                <a href="{{ route('role.agent-appointments.index', ['roleSlug' => $roleSlugs[$activeRole->id]]) }}" @click="sidebarOpen = false" @class(['sidebar-link', 'sidebar-link-active' => request()->routeIs('role.agent-appointments.*')]) :title="sidebarCollapsed ? 'My Appointments' : null">
                    <x-icon name="calendar-check" class="h-[18px] w-[18px] shrink-0" />
                    <span :class="{ 'lg:hidden': sidebarCollapsed }">My Appointments</span>
                </a>
            @endif
            @if ($isEstateLuxeAdmin)
                <p class="sidebar-label mt-5" :class="{ 'lg:hidden': sidebarCollapsed }">Agency Management</p>
            @endif
            @if ($isEstateLuxeAdmin && auth()->user()->can('manage system permissions'))
                <a href="{{ route('role.property-management') }}" @click="sidebarOpen = false" @class([
                    'flex min-h-[2.5rem] items-center gap-3 rounded-lg px-3 text-[13px] font-medium transition-colors focus-visible:outline-none focus-visible:ring-2',
                    'border border-luxe-accent/40 bg-luxe-secondary text-white focus-visible:ring-luxe-accent' => request()->routeIs('role.property-management'),
                    'text-slate-300 hover:bg-luxe-secondary/70 hover:text-white focus-visible:ring-luxe-accent' => ! request()->routeIs('role.property-management'),
                ])>
                    <x-icon name="house" class="h-[18px] w-[18px] shrink-0 text-slate-400" />
                    <span :class="{ 'lg:hidden': sidebarCollapsed }">Property Management</span>
                </a>
            @endif
            @if (($activeRole ?? null)?->name === \App\Support\CustomerRole::NAME)
                <a href="{{ route('role.properties.index', ['roleSlug' => $roleSlugs[$activeRole->id]]) }}" @click="sidebarOpen = false" @class(['sidebar-link', 'sidebar-link-active' => request()->routeIs('role.properties.*')]) :title="sidebarCollapsed ? 'Browse Properties' : null">
                    <x-icon name="house" class="h-[18px] w-[18px] shrink-0" />
                    <span :class="{ 'lg:hidden': sidebarCollapsed }">Browse Properties</span>
                </a>
            @endif
            @can('viewAny', \App\Models\User::class)
                <a href="{{ route('role.users.index') }}" @click="sidebarOpen = false" @class(['sidebar-link', 'sidebar-link-active' => request()->routeIs('role.users.*')]) :title="sidebarCollapsed ? 'Users' : null">
                    <x-icon name="users" class="h-[18px] w-[18px] shrink-0" />
                    <span :class="{ 'lg:hidden': sidebarCollapsed }">Users</span>
                </a>
            @endcan
            @can('viewAny', \App\Models\Role::class)
                <a href="{{ route('role.roles.index') }}" @click="sidebarOpen = false" @class(['sidebar-link', 'sidebar-link-active' => request()->routeIs('role.roles.*')]) :title="sidebarCollapsed ? 'Roles' : null">
                    <x-icon name="shield" class="h-[18px] w-[18px] shrink-0" />
                    <span :class="{ 'lg:hidden': sidebarCollapsed }">Roles</span>
                </a>
            @endcan
            @can('viewAny', \App\Models\Permission::class)
                <a href="{{ route('role.permissions.index') }}" @click="sidebarOpen = false" @class(['sidebar-link', 'sidebar-link-active' => request()->routeIs('role.permissions.*')]) :title="sidebarCollapsed ? 'Permissions' : null">
                    <x-icon name="key-round" class="h-[18px] w-[18px] shrink-0" />
                    <span :class="{ 'lg:hidden': sidebarCollapsed }">Permissions</span>
                </a>
            @endcan
        </nav>

        @can('manage master data')
            <p class="sidebar-label mt-8" :class="{ 'lg:hidden': sidebarCollapsed }">{{ $isEstateLuxeAdmin ? 'System' : 'Master Data' }}</p>
            <nav class="space-y-1" aria-label="Master Data">
                <a href="{{ route('master-data-categories.index') }}" @click="sidebarOpen = false" @class(['sidebar-link', 'sidebar-link-active' => request()->routeIs('master-data-categories.*')]) :title="sidebarCollapsed ? 'Master Data Categories' : null">
                    <x-icon name="folder-tree" class="h-[18px] w-[18px] shrink-0" />
                    <span :class="{ 'lg:hidden': sidebarCollapsed }">Categories</span>
                </a>
                <a href="{{ route('master-data-items.index') }}" @click="sidebarOpen = false" @class(['sidebar-link', 'sidebar-link-active' => request()->routeIs('master-data-items.*')]) :title="sidebarCollapsed ? 'Master Data Items' : null">
                    <x-icon name="list" class="h-[18px] w-[18px] shrink-0" />
                    <span :class="{ 'lg:hidden': sidebarCollapsed }">Items</span>
                </a>
            </nav>
        @endcan

        <p class="sidebar-label mt-8" :class="{ 'lg:hidden': sidebarCollapsed }">Account</p>
        <nav class="space-y-1" aria-label="Account">
            <a href="{{ \App\Support\AdminDashboardAccess::profileUrlFor(auth()->user()) }}" @click="sidebarOpen = false" @class(['sidebar-link', 'sidebar-link-active' => request()->routeIs('profile.*', 'role.profile*')]) :title="sidebarCollapsed ? 'My profile' : null">
                <x-icon name="user-round" class="h-[18px] w-[18px] shrink-0" />
                <span :class="{ 'lg:hidden': sidebarCollapsed }">My profile</span>
            </a>
        </nav>
    </div>

    <div class="border-t border-slate-800 p-3">
        <div class="flex items-center gap-3 rounded-lg px-2 py-2">
            @if (auth()->user()->profileImage())
                <img src="{{ route('profile.image', ['user' => auth()->user()]) }}" alt="" class="h-8 w-8 shrink-0 rounded-full object-cover ring-2 ring-slate-800">
            @else
                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-slate-800 text-xs font-semibold text-slate-200">
                    {{ strtoupper(substr(auth()->user()->name ?: auth()->user()->email, 0, 1)) }}
                </span>
            @endif
            <div class="min-w-0 flex-1" :class="{ 'lg:hidden': sidebarCollapsed }">
                <p class="truncate text-sm font-medium text-slate-100">{{ auth()->user()->name }}</p>
                <p class="truncate text-xs text-slate-500">{{ auth()->user()->email }}</p>
            </div>
        </div>
    </div>
</aside>
@endif
