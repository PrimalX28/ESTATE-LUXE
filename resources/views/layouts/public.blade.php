<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Home') - {{ $documentTitleBrand }}</title>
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
    @stack('head')
    <link rel="icon" type="image/webp" href="{{ asset('images/estate_luxe_logo.webp') }}?v=2">
</head>
<body class="min-h-screen bg-white {{ request()->routeIs('agents.*') ? '' : 'pt-[76px]' }} font-sans text-slate-900 antialiased">
    <div class="flex min-h-screen flex-col">
        @include('components.public-navigation')
        @include('components.notification-detail-modal')

        <main class="flex-1">
            @yield('content')
        </main>

        @hasSection('public-footer')
            @yield('public-footer')
        @else
            <footer class="border-t border-slate-200 bg-slate-50">
                <div class="mx-auto flex max-w-7xl flex-col gap-2 px-4 py-6 text-xs text-slate-500 sm:flex-row sm:items-center sm:justify-between sm:px-6 lg:px-8">
                    <p class="font-medium text-slate-700">{{ $agencyName }}</p>
                    <p>User management and role-based access control.</p>
                    <p>&copy; {{ now()->year }} {{ $agencyName }}</p>
                </div>
            </footer>
        @endif
    </div>
@include('components.toast-notifications')
@include('components.property-card-gallery-script')
@stack('scripts')
</body>
</html>
