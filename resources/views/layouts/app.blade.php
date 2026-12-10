<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', config('app.name', 'Workspace')) - {{ config('app.name', 'Workspace') }}</title>
    <script>
        (function () {
            const dark = localStorage.getItem('theme') === 'dark';
            document.documentElement.dataset.theme = dark ? 'dark' : 'light';
            document.documentElement.classList.toggle('dark', dark);
        }());
    </script>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="icon" type="image/png" href="{{ asset('rbac-logo.png') }}?v=1">
    @stack('head')
</head>
@php
    $isEstateLuxeAdmin = \App\Support\AdminDashboardAccess::isAdminDashboardRole($activeRole ?? null);
    $isAgentWorkspace = ($activeRole ?? null)?->name === 'Agent';
@endphp
<body @class([
    'min-h-screen antialiased',
    'bg-luxe-bg font-inter text-luxe-text' => $isEstateLuxeAdmin,
    'bg-luxe-bg font-inter text-luxe-text' => $isAgentWorkspace,
    'bg-slate-50 font-sans text-slate-900' => ! $isEstateLuxeAdmin && ! $isAgentWorkspace,
])>
    <div
        x-data="{ sidebarOpen: false, sidebarCollapsed: false, userMenuOpen: false, notificationsOpen: false }"
        x-init="sidebarCollapsed = localStorage.getItem('sidebar-collapsed') === 'true'"
        @keydown.escape.window="sidebarOpen = false; userMenuOpen = false; notificationsOpen = false"
        class="min-h-screen"
    >
        @php
            $isCustomerWorkspace = ($activeRole ?? null)?->name === \App\Support\CustomerRole::NAME;
        @endphp

        <a href="#main-content" class="sr-only z-50 rounded-md bg-white px-3 py-2 text-sm font-medium text-indigo-700 focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:ring-2 focus:ring-indigo-500">
            Skip to content
        </a>

        @if ($isCustomerWorkspace)
            @include('layouts.customer-navigation')
        @else
            @include('layouts.navigation')
        @endif

        <div class="min-h-screen transition-[padding] duration-200 {{ $isCustomerWorkspace ? '' : 'lg:pl-64' }}"
            @if (! $isCustomerWorkspace) :class="{ 'lg:pl-[5.5rem]': sidebarCollapsed }" @endif>
            @if ($isEstateLuxeAdmin)
                <x-admin.navbar />
            @elseif (! $isCustomerWorkspace)
                {{-- Keep the existing Agent header here, unchanged. --}}
                <header @class([
                    'sticky top-0 z-30 border-b backdrop-blur',
                    'border-luxe-border bg-luxe-card/95' => $isEstateLuxeAdmin,
                    'border-slate-200/80 bg-white/90' => ! $isEstateLuxeAdmin,
                    'hidden' => $isCustomerWorkspace,
                ])>
                    <div @class([
                        'flex items-center gap-4 px-4 sm:px-6 lg:px-8',
                        'min-h-16' => $isEstateLuxeAdmin,
                        'min-h-[4.5rem]' => ! $isEstateLuxeAdmin,
                    ])>
                        <button
                            type="button"
                            @click="if (window.innerWidth < 1024) { sidebarOpen = !sidebarOpen } else { sidebarCollapsed = !sidebarCollapsed; localStorage.setItem('sidebar-collapsed', sidebarCollapsed) }"
                            @class([
                                'inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg transition-colors focus-visible:outline-none focus-visible:ring-2',
                                'text-luxe-muted hover:bg-luxe-bg hover:text-luxe-primary focus-visible:ring-luxe-border' => $isEstateLuxeAdmin,
                                'icon-button' => ! $isEstateLuxeAdmin,
                            ])
                            aria-label="Toggle navigation"
                            :aria-expanded="window.matchMedia('(min-width: 1024px)').matches ? !sidebarCollapsed : sidebarOpen"
                        >
                            <x-icon name="panel-left" class="h-5 w-5" />
                        </button>

                        <div class="min-w-0 flex-1">
                            @unless ($isEstateLuxeAdmin)
                                <nav aria-label="Breadcrumb" class="hidden text-xs font-medium text-slate-500 sm:block">
                                    @if ($activeRole ?? false)
                                        <a href="{{ route('role.dashboard', ['roleSlug' => $roleSlugs[$activeRole->id]]) }}" class="hover:text-slate-800">{{ \Illuminate\Support\Str::headline($activeRole->name) }}</a>
                                    @elseif (auth()->user()->can('access-admin-dashboard'))
                                        <a href="{{ route('dashboard') }}" class="hover:text-slate-800">Admin workspace</a>
                                    @else
                                        <a href="{{ route('home') }}" class="hover:text-slate-800">Home</a>
                                    @endcan
                                    <span class="mx-1.5 text-slate-300">/</span>
                                    <span class="text-slate-700">@yield('title', 'Dashboard')</span>
                                </nav>
                            @endunless
                            <div class="flex items-center gap-3">
                                @hasSection('title')
                                    <h1 @class([
                                        'truncate text-base font-semibold tracking-tight sm:text-lg',
                                        'text-luxe-primary' => $isEstateLuxeAdmin,
                                        'text-slate-900' => ! $isEstateLuxeAdmin,
                                    ])>@yield('title')</h1>
                                @elseif(isset($header))
                                    <div class="truncate text-base font-semibold tracking-tight text-slate-900 sm:text-lg">{{ $header }}</div>
                                @else
                                    <h1 class="truncate text-base font-semibold tracking-tight text-slate-900 sm:text-lg">Dashboard</h1>
                                @endif
                                @if (! $isEstateLuxeAdmin)
                                @hasSection('description')
                                    <span class="hidden h-4 border-l border-slate-200 sm:block"></span>
                                    <p class="hidden truncate text-sm text-slate-500 md:block">@yield('description')</p>
                                @endif
                                @endif
                            </div>
                        </div>

                        @if ($isEstateLuxeAdmin)
                            <div class="relative">
                                <button type="button" @click="notificationsOpen = !notificationsOpen; userMenuOpen = false" @click.outside="notificationsOpen = false"
                                    :aria-expanded="notificationsOpen" aria-label="Notifications"
                                    class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg text-luxe-muted transition-colors hover:bg-luxe-bg hover:text-luxe-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-luxe-border">
                                    <x-icon name="bell" class="h-5 w-5" />
                                </button>
                                <div x-cloak x-show="notificationsOpen" x-transition.origin.top.right
                                    class="absolute right-0 z-30 mt-2 w-72 rounded-lg border border-luxe-border bg-luxe-card py-2 shadow-lg shadow-slate-900/5">
                                    <div class="border-b border-luxe-border px-4 py-2">
                                        <span class="text-xs font-semibold text-luxe-primary">Notifications</span>
                                    </div>
                                    <p class="px-4 py-5 text-xs text-luxe-muted">Notifications are not available in this workspace.</p>
                                </div>
                            </div>
                        @endif

                        <button type="button" @class([
                            'inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg transition-colors focus-visible:outline-none focus-visible:ring-2',
                            'text-luxe-muted hover:bg-luxe-bg hover:text-luxe-primary focus-visible:ring-luxe-border' => $isEstateLuxeAdmin,
                            'icon-button' => ! $isEstateLuxeAdmin,
                        ]) x-data="{ dark: document.documentElement.dataset.theme === 'dark' }"
                            @click="dark = !dark; document.documentElement.dataset.theme = dark ? 'dark' : 'light'; document.documentElement.classList.toggle('dark', dark); localStorage.setItem('theme', dark ? 'dark' : 'light')"
                            :aria-label="dark ? 'Switch to light theme' : 'Switch to dark theme'">
                            <x-icon name="sun" class="h-5 w-5" x-show="dark" />
                            <x-icon name="moon" class="h-5 w-5" x-show="!dark" />
                        </button>

                        <div class="relative">
                            <button
                                type="button"
                                @click="userMenuOpen = !userMenuOpen; notificationsOpen = false"
                                @click.outside="userMenuOpen = false"
                                :aria-expanded="userMenuOpen"
                                aria-label="Open profile menu"
                                @class([
                                    'flex items-center gap-2 rounded-lg p-1.5 text-left focus-visible:outline-none focus-visible:ring-2',
                                    'hover:bg-luxe-bg focus-visible:ring-luxe-border' => $isEstateLuxeAdmin,
                                    'hover:bg-slate-100 focus-visible:ring-indigo-500' => ! $isEstateLuxeAdmin,
                                ])
                            >
                                @if (auth()->user()->profileImage())
                                    <img src="{{ route('profile.image', ['user' => auth()->user()]) }}" alt="" class="h-8 w-8 rounded-full object-cover ring-2 ring-white">
                                @else
                                    <span @class([
                                        'flex h-8 w-8 items-center justify-center rounded-full text-xs font-semibold',
                                        'border border-luxe-accent/40 bg-luxe-primary text-white' => $isEstateLuxeAdmin,
                                        'bg-indigo-100 text-indigo-700' => ! $isEstateLuxeAdmin,
                                    ])>
                                        {{ strtoupper(substr(auth()->user()->name ?: auth()->user()->email, 0, 1)) }}
                                    </span>
                                @endif
                                <span class="hidden max-w-36 truncate text-sm font-medium text-slate-700 sm:block">{{ auth()->user()->name }}</span>
                                <x-icon name="chevron-down" @class([
                                    'hidden h-4 w-4 sm:block',
                                    'text-luxe-muted' => $isEstateLuxeAdmin,
                                    'text-slate-400' => ! $isEstateLuxeAdmin,
                                ]) />
                            </button>
                            <div
                                x-cloak
                                x-show="userMenuOpen"
                                x-transition.origin.top.right
                                @class([
                                    'absolute right-0 mt-2 w-52 rounded-xl border p-1.5 shadow-lg shadow-slate-900/5',
                                    'border-luxe-border bg-luxe-card' => $isEstateLuxeAdmin,
                                    'border-slate-200 bg-white' => ! $isEstateLuxeAdmin,
                                ])
                            >
                                <div class="border-b border-slate-100 px-3 py-2">
                                    <p class="truncate text-sm font-medium text-slate-800">{{ auth()->user()->name }}</p>
                                    <p class="truncate text-xs text-slate-500">{{ auth()->user()->email }}</p>
                                </div>
                                <a href="{{ \App\Support\AdminDashboardAccess::profileUrlFor(auth()->user()) }}" class="menu-link">
                                    <x-icon name="user-round" class="h-4 w-4" /> My profile
                                </a>
                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf
                                    <button type="submit" class="menu-link w-full text-left">
                                        <x-icon name="log-out" class="h-4 w-4" /> Sign out
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </header>
            @endif
            

            <main id="main-content" @class([
                'mx-auto w-full px-4 sm:px-6 lg:px-8',
                'max-w-7xl py-4 sm:py-6 lg:py-8' => $isEstateLuxeAdmin,
                'max-w-[1440px] py-6 sm:py-8' => ! $isEstateLuxeAdmin,
            ])>
                @if (session('success'))
                    <div role="status" class="mb-6 flex items-start gap-3 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                        <x-icon name="check-circle" class="mt-0.5 h-5 w-5 shrink-0" />
                        <p>{{ session('success') }}</p>
                    </div>
                @endif

                @if (session('error'))
                    <div role="alert" class="mb-6 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                        {{ session('error') }}
                    </div>
                @endif

                @yield('content')
                @isset($slot)
                    {{ $slot }}
                @endisset
            </main>
        </div>
    </div>
    @yield('scripts')
</body>
</html>