@props([
    'id' => 'sidebar',
    'mode' => 'standalone',
    'variant' => 'admin',
    'aside' => 'Sidebar navigation',
    'nav' => 'Sidebar navigation',
    'escape' => false,
])

@php
    $isAgent = $variant === 'agent';
    $isAppLayout = $mode === 'app';
@endphp

<div
    @if (! $isAgent) id="sidebar-backdrop" @endif
    @if ($isAgent) x-cloak @endif
    x-show="sidebarOpen"
    x-transition.opacity
    @click="sidebarOpen = false"
    @class([
        'fixed inset-0 bg-[#0F172A]/50 lg:hidden',
        'z-30 hidden transition-opacity' => ! $isAgent,
        'z-40' => $isAgent,
    ])
    aria-hidden="true"
></div>

<aside
    id="{{ $id }}"
    @class([
        'fixed inset-y-0 left-0 w-64 -translate-x-full flex flex-col border-r border-[#1E293B] bg-[#0F172A] lg:translate-x-0',
        'z-40 text-white transform transition-transform duration-200 ease-in-out shrink-0' => ! $isAgent,
        'z-50 text-slate-300 transition-[width,transform] duration-200' => $isAgent,
        'lg:static lg:inset-auto' => ! $isAppLayout,
    ])
    :class="{ 'translate-x-0': sidebarOpen, '-translate-x-full': !sidebarOpen, 'lg:w-[5.5rem]': sidebarCollapsed }"
    aria-label="{{ $aside }}"
>
    <div @class([
        'flex items-center justify-between border-b border-[#1E293B]',
        'h-16 px-6 shrink-0' => ! $isAgent,
        'h-[68px] px-5' => $isAgent,
    ])>
        {{ $header }}
    </div>

    <nav @class([
        'flex-1 overflow-y-auto px-3 py-5',
        'space-y-6' => ! $isAgent,
    ]) aria-label="{{ $nav }}">
        {{ $slot }}
    </nav>

    @isset($footer)
        {{ $footer }}
    @endisset
</aside>

@if ($escape)
    <script>
        document.addEventListener('keydown', (event) => {
            if (event.key !== 'Escape' || window.innerWidth >= 1024) {
                return;
            }

            const sidebar = document.getElementById(@js($id));
            if (!sidebar) {
                return;
            }

            const alpineRoot = sidebar.closest('[x-data]');
            const sidebarState = window.Alpine && alpineRoot
                ? window.Alpine.$data(sidebar)
                : null;

            if (sidebarState && typeof sidebarState.sidebarOpen === 'boolean') {
                if (sidebarState.sidebarOpen) {
                    sidebarState.sidebarOpen = false;
                }

                return;
            }

            if (!sidebar.classList.contains('-translate-x-full')) {
                sidebar.classList.add('-translate-x-full');
                document.getElementById('sidebar-backdrop')?.classList.add('hidden');
            }
        });
    </script>
@endif
