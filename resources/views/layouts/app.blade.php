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
    <link rel="icon" type="image/webp" href="{{ asset('images/estate_luxe_logo.webp') }}?v=2">
    @stack('head')
</head>
@php
    $isEstateLuxeAdmin = \App\Support\AdminDashboardAccess::isAdminDashboardRole($activeRole ?? null);
    $isAgentWorkspace = ($activeRole ?? null)?->name === 'Agent';
    $initialUnreadNotificationCount = auth()->check()
        ? app(\App\Services\AppNotificationService::class)->unreadCountForUser(auth()->user())
        : 0;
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
            unreadNotificationCount: {{ (int) $initialUnreadNotificationCount }},
            notificationsLoading: false,
            notificationActionInProgress: null,
            notificationError: '',
            unreadCountPollingTimer: null,
            unreadCountPollingInProgress: false,
            unreadCountVisibilityHandler: null,
            syncUnreadNotificationCount(count, notificationId = null, all = false) {
                const nextCount = Math.max(0, Number(count) || 0);
                this.unreadNotificationCount = nextCount;
                window.dispatchEvent(new CustomEvent('estate-luxe:notifications-updated', {
                    detail: {
                        unreadCount: nextCount,
                        notificationId,
                        all,
                    },
                }));
            },
            startUnreadCountPolling() {
                this.stopUnreadCountPolling();
                this.unreadCountVisibilityHandler = () => {
                    if (document.visibilityState === 'visible') {
                        this.startUnreadCountPollingInterval();
                        this.refreshUnreadNotificationCount();
                    } else {
                        this.stopUnreadCountPollingInterval();
                    }
                };

                document.addEventListener('visibilitychange', this.unreadCountVisibilityHandler);
                if (document.visibilityState === 'visible') {
                    this.startUnreadCountPollingInterval();
                }
            },
            startUnreadCountPollingInterval() {
                if (this.unreadCountPollingTimer !== null) return;

                this.unreadCountPollingTimer = window.setInterval(() => {
                    if (document.visibilityState === 'visible') {
                        this.refreshUnreadNotificationCount();
                    }
                }, 30000);
            },
            stopUnreadCountPollingInterval() {
                if (this.unreadCountPollingTimer !== null) {
                    window.clearInterval(this.unreadCountPollingTimer);
                    this.unreadCountPollingTimer = null;
                }
            },
            stopUnreadCountPolling() {
                this.stopUnreadCountPollingInterval();
                if (this.unreadCountVisibilityHandler !== null) {
                    document.removeEventListener('visibilitychange', this.unreadCountVisibilityHandler);
                    this.unreadCountVisibilityHandler = null;
                }
            },
            async refreshUnreadNotificationCount() {
                if (
                    this.unreadCountPollingInProgress
                    || document.visibilityState !== 'visible'
                ) return;

                this.unreadCountPollingInProgress = true;
                try {
                    const response = await fetch('/notifications/unread-count', {
                        credentials: 'same-origin',
                        headers: { Accept: 'application/json' },
                    });
                    if (!response.ok) throw new Error('Unread count request failed.');

                    const result = await response.json();
                    if (!Number.isInteger(result.unread_count)) {
                        throw new Error('Invalid unread count response.');
                    }

                    this.syncUnreadNotificationCount(result.unread_count);
                } catch (error) {
                    // Preserve the current valid badge count after a failed refresh.
                } finally {
                    this.unreadCountPollingInProgress = false;
                }
            },
            destroy() {
                this.stopUnreadCountPolling();
            },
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
                    this.syncUnreadNotificationCount(result.unread_count);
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
                    this.syncUnreadNotificationCount(result.unread_count, notification.id, false);
                } catch (error) {
                    this.notificationError = 'Could not update this notification. Please try again.';
                    window.dispatchEvent(new CustomEvent('estate-luxe:notification-read-failed', {
                        detail: { notificationId: notification.id },
                    }));
                } finally {
                    this.notificationActionInProgress = null;
                }
            },
            openNotificationDetails(notification) {
                this.notificationsOpen = false;
                window.dispatchEvent(new CustomEvent('estate-luxe:notification-details-requested', {
                    detail: { notification },
                }));
                if (!notification.read_at) {
                    this.markNotificationAsRead(notification);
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
                    this.syncUnreadNotificationCount(result.unread_count, null, true);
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
        x-init="sidebarCollapsed = localStorage.getItem('sidebar-collapsed') === 'true'; {{ auth()->check() ? 'startUnreadCountPolling()' : '' }}"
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
        @include('components.notification-detail-modal')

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
                @yield('content')
                @isset($slot)
                    {{ $slot }}
                @endisset
            </main>
        </div>
    </div>
    @if ($isCustomerWorkspace)
        <x-customer-footer
            :agency-setting="$agencySetting ?? null"
            :agency-name="$agencyName ?? 'ESTATE LUXE'"
            :label="trim($__env->yieldContent('footer-label')) ?: 'Customer services'"
            :sub-label="trim($__env->yieldContent('footer-sub-label')) ?: 'Agency contact information'"
        />
    @else
        @yield('page-footer')
    @endif
    @yield('scripts')
    @include('components.toast-notifications')
    @include('components.recaptcha-script')
@include('components.property-card-gallery-script')
</body>
</html>