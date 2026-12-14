<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', $documentTitleBrand) - {{ $documentTitleBrand }}</title>
    <script>
        (function () {
            const dark = localStorage.getItem('theme') === 'dark';
            document.documentElement.dataset.theme = dark ? 'dark' : 'light';
            document.documentElement.classList.toggle('dark', dark);
        }());
    </script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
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
        x-data="{
            sidebarOpen: false,
            sidebarCollapsed: false,
            userMenuOpen: false,
            notificationsOpen: false,
            notificationItems: [],
            unreadNotificationCount: 0,
            notificationsLoading: false,
            notificationActionInProgress: null,
            notificationError: '',
            async loadNotifications() {
                if (this.notificationsLoading) return;

                this.notificationsLoading = true;
                this.notificationError = '';

                try {
                    const response = await fetch('/notifications?per_page=15', {
                        credentials: 'same-origin',
                        headers: { Accept: 'application/json' },
                    });
                    if (!response.ok) throw new Error('Notification request failed.');

                    const result = await response.json();
                    if (!Array.isArray(result.data) || !Number.isInteger(result.unread_count)) {
                        throw new Error('Invalid notification response.');
                    }

                    this.notificationItems = result.data;
                    this.unreadNotificationCount = result.unread_count;
                } catch (error) {
                    this.notificationError = 'Could not load notifications. Please try again.';
                } finally {
                    this.notificationsLoading = false;
                }
            },
            async markNotificationAsRead(notification) {
                if (this.notificationActionInProgress !== null || notification.read_at) return;

                this.notificationActionInProgress = notification.id;
                this.notificationError = '';

                try {
                    const csrfToken = document.querySelector('meta[name=csrf-token]')?.content;
                    if (!csrfToken) throw new Error('CSRF token is unavailable.');

                    const response = await fetch(`/notifications/${encodeURIComponent(notification.id)}/read`, {
                        method: 'POST',
                        credentials: 'same-origin',
                        headers: {
                            Accept: 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                        },
                    });
                    if (!response.ok) throw new Error('Mark-as-read request failed.');

                    const result = await response.json();
                    if (!result.notification?.read_at || !Number.isInteger(result.unread_count)) {
                        throw new Error('Invalid mark-as-read response.');
                    }

                    this.notificationItems = this.notificationItems.map((item) =>
                        item.id === notification.id
                            ? { ...item, read_at: result.notification.read_at }
                            : item
                    );
                    this.unreadNotificationCount = result.unread_count;
                } catch (error) {
                    this.notificationError = 'Could not update this notification. Please try again.';
                } finally {
                    this.notificationActionInProgress = null;
                }
            },
            async markAllNotificationsAsRead() {
                if (this.notificationActionInProgress !== null || this.unreadNotificationCount === 0) return;

                this.notificationActionInProgress = 'all';
                this.notificationError = '';

                try {
                    const csrfToken = document.querySelector('meta[name=csrf-token]')?.content;
                    if (!csrfToken) throw new Error('CSRF token is unavailable.');

                    const response = await fetch('/notifications/read-all', {
                        method: 'POST',
                        credentials: 'same-origin',
                        headers: {
                            Accept: 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                        },
                    });
                    if (!response.ok) throw new Error('Mark-all-as-read request failed.');

                    const result = await response.json();
                    if (!Number.isInteger(result.unread_count)) {
                        throw new Error('Invalid mark-all-as-read response.');
                    }

                    const readAt = new Date().toISOString();
                    this.notificationItems = this.notificationItems.map((item) => ({
                        ...item,
                        read_at: item.read_at || readAt,
                    }));
                    this.unreadNotificationCount = result.unread_count;
                } catch (error) {
                    this.notificationError = 'Could not update notifications. Please try again.';
                } finally {
                    this.notificationActionInProgress = null;
                }
            },
            formatNotificationDate(value) {
                if (!value) return '';

                const date = new Date(value);
                return Number.isNaN(date.getTime()) ? '' : date.toLocaleString();
            },
        }"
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
            @include('components.public-navigation')
        @else
            @include('layouts.navigation')
        @endif

        <div class="min-h-screen transition-[padding] duration-200 {{ $isCustomerWorkspace ? 'pt-[76px]' : 'lg:pl-64' }}"
            @if (! $isCustomerWorkspace) :class="{ 'lg:pl-[5.5rem]': sidebarCollapsed }" @endif>
            @if ($isEstateLuxeAdmin || ($activeRole ?? null)?->name === 'Agent')
                <x-dashboard.navbar
                    role-name="{{ ($activeRole ?? null)?->name }}"
                    page-title="{{ trim($__env->yieldContent('title')) ?: 'Dashboard' }}"
                    page-description="{{ trim($__env->yieldContent('description')) ?: '' }}"
                />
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