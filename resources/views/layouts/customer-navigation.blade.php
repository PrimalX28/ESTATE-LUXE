@php
    $customerRoleSlug = ($activeRole ?? null)
        ? ($roleSlugs[$activeRole->id] ?? \App\Support\AdminDashboardAccess::slugFor($activeRole))
        : null;

    $customerNavigation = [
        [
            'label' => 'Home',
            'url' => route('home'),
            'active' => request()->routeIs('home'),
        ],
        [
            'label' => 'Properties',
            'url' => route('role.properties.index', ['roleSlug' => $customerRoleSlug]),
            'active' => request()->routeIs('role.properties.*'),
        ],
        [
            'label' => 'My Favorites',
            'url' => route('role.favorites.index', ['roleSlug' => $customerRoleSlug]),
            'active' => request()->routeIs('role.favorites.*'),
        ],
        [
            'label' => 'My Inquiries',
            'url' => route('role.inquiries.index', ['roleSlug' => $customerRoleSlug]),
            'active' => request()->routeIs('role.inquiries.*'),
        ],
        [
            'label' => 'My Appointments',
            'url' => route('role.appointments.index', ['roleSlug' => $customerRoleSlug]),
            'active' => request()->routeIs('role.appointments.*'),
        ],
        [
            'label' => 'My Transactions',
            'url' => route('role.transactions.index', ['roleSlug' => $customerRoleSlug]),
            'active' => request()->routeIs('role.transactions.*'),
        ],
        [
            'label' => 'My Profile',
            'url' => route('role.profile', ['roleSlug' => $customerRoleSlug]),
            'active' => request()->routeIs('role.profile*'),
        ],
    ];
@endphp

<header class="sticky top-0 z-40 border-b border-slate-200 bg-white/95 backdrop-blur">
    <div class="mx-auto flex min-h-16 w-full max-w-[1440px] flex-wrap items-center justify-between gap-3 px-4 sm:px-6 lg:px-8">
        <a href="{{ route('home') }}" class="inline-flex shrink-0 items-center gap-2.5 rounded-md focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500">
            <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-slate-900 text-[#B49155]">
                <x-icon name="layers" class="h-[18px] w-[18px]" />
            </span>
            <span class="text-sm font-semibold uppercase tracking-[0.22em] text-slate-900">ESTATE LUXE</span>
        </a>

        <div class="flex items-center gap-3">
            <a href="{{ route('role.profile', ['roleSlug' => $customerRoleSlug]) }}" class="inline-flex items-center gap-2 rounded-lg p-1.5 text-left transition-colors hover:bg-slate-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500">
                @if (auth()->user()->profileImage())
                    <img src="{{ route('profile.image', ['user' => auth()->user()]) }}" alt="" class="h-8 w-8 rounded-full object-cover ring-2 ring-white">
                @else
                    <span class="flex h-8 w-8 items-center justify-center rounded-full bg-amber-50 text-xs font-semibold text-amber-800">
                        {{ strtoupper(substr(auth()->user()->name ?: auth()->user()->email, 0, 1)) }}
                    </span>
                @endif
                <span class="hidden max-w-36 truncate text-sm font-medium text-slate-700 sm:block">{{ auth()->user()->name }}</span>
            </a>

            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="inline-flex items-center gap-2 rounded-md px-2.5 py-2 text-xs font-semibold uppercase tracking-[0.1em] text-slate-500 transition-colors hover:text-slate-900 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500">
                    <x-icon name="log-out" class="h-4 w-4" />
                    <span class="hidden sm:inline">Sign out</span>
                </button>
            </form>
        </div>
    </div>

    <div class="border-t border-slate-100">
        <nav class="mx-auto flex w-full max-w-[1440px] items-center gap-1 overflow-x-auto px-4 sm:px-6 lg:px-8" aria-label="Customer navigation">
            @foreach ($customerNavigation as $item)
                <a
                    href="{{ $item['url'] }}"
                    @if ($item['active']) aria-current="page" @endif
                    @class([
                        'whitespace-nowrap border-b-2 px-2 py-3 text-[11px] font-semibold uppercase tracking-[0.1em] transition-colors',
                        'border-[#B49155] text-slate-900' => $item['active'],
                        'border-transparent text-slate-500 hover:border-slate-300 hover:text-slate-900' => ! $item['active'],
                    ])
                >
                    {{ $item['label'] }}
                </a>
            @endforeach
        </nav>
    </div>
</header>
