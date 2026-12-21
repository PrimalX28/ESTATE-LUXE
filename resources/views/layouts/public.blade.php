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
    <link rel="icon" type="image/png" href="{{ asset('rbac-logo.png') }}?v=1">
</head>
<body class="min-h-screen bg-white pt-[76px] font-sans text-slate-900 antialiased">
    <div class="flex min-h-screen flex-col">
        @include('components.public-navigation')

        <main class="flex-1">
            @if (session('success'))
                <div role="status" class="mx-auto mt-5 flex max-w-7xl items-start gap-3 px-4 sm:px-6 lg:px-8">
                    <p class="w-full rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('success') }}</p>
                </div>
            @endif
            @if (session('status') === 'profile-updated')
                <div role="status" class="mx-auto mt-5 max-w-7xl px-4 sm:px-6 lg:px-8">
                    <p class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">Your profile was updated.</p>
                </div>
            @endif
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
@include('components.property-card-gallery-script')
</body>
</html>
