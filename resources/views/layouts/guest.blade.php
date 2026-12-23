<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
@php
    $showPublicAuthNavigation = request()->routeIs('login', 'register');
    $showCompactAccountForm = request()->routeIs('register.otp', 'password.request', 'password.reset');
@endphp
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $documentTitleBrand }} - Account</title>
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
</head>
<body class="min-h-screen font-sans text-semantic-text-primary antialiased {{ $showPublicAuthNavigation ? 'bg-semantic-page pt-[76px]' : 'bg-slate-50' }}">
    @if ($showPublicAuthNavigation)
        <div class="flex min-h-screen flex-col">
            @include('components.public-navigation')
            @include('components.notification-detail-modal')

            <main class="relative flex flex-1 items-center justify-center overflow-hidden px-4 py-8 sm:px-6 lg:py-12">
                <div aria-hidden="true" class="pointer-events-none absolute inset-0 overflow-hidden">
                    <span class="absolute -left-24 top-16 h-72 w-72 rounded-full bg-semantic-brand/10 blur-3xl"></span>
                    <span class="absolute -right-24 bottom-8 h-80 w-80 rounded-full bg-slate-300/30 blur-3xl"></span>
                    <span class="absolute inset-x-0 top-0 h-px bg-gradient-to-r from-transparent via-semantic-brand/40 to-transparent"></span>
                </div>

                <section class="relative w-full {{ request()->routeIs('register') ? 'max-w-lg' : 'max-w-md' }} overflow-hidden rounded-2xl border border-semantic-border bg-semantic-surface shadow-[0_24px_70px_rgba(15,23,42,0.12)]">
                    <div aria-hidden="true" class="h-1 w-full bg-semantic-brand"></div>
                    <div class="px-6 py-8 sm:px-9 sm:py-9">
                        {{ $slot }}
                    </div>
                </section>
            </main>

            <footer class="px-4 pb-6 text-center text-xs text-semantic-text-muted">
                <p>&copy; {{ date('Y') }} {{ $agencyName }}. A more considered move begins here.</p>
            </footer>
        </div>
    @elseif ($showCompactAccountForm)
        <main class="flex min-h-screen flex-col items-center justify-center bg-slate-50 px-5 py-10 sm:px-8">
            <div class="mx-auto w-full max-w-md rounded-2xl border border-slate-200 bg-white p-6 shadow-[0_24px_70px_rgba(15,23,42,0.10)] sm:p-8">
                {{ $slot }}
            </div>
            <p class="mt-8 text-center text-xs text-slate-500">Protected access - {{ $agencyName }}</p>
        </main>
    @else
        <main class="grid min-h-screen lg:grid-cols-[minmax(0,1fr)_minmax(24rem,0.82fr)]">
            <section class="relative hidden overflow-hidden bg-slate-950 p-10 text-white lg:flex lg:flex-col lg:justify-between xl:p-14">
                <div class="absolute -right-36 -top-32 h-[28rem] w-[28rem] rounded-full border border-white/[0.06]"></div>
                <div class="absolute -right-20 -top-16 h-[22rem] w-[22rem] rounded-full border border-white/[0.08]"></div>
                <a href="{{ route('home') }}" class="relative z-10 inline-flex w-fit items-center gap-3">
                    @if ($agencySetting?->profile_image_path)
                        <img
                            src="{{ route('agency.profile-image') }}"
                            alt=""
                            aria-hidden="true"
                            class="h-9 w-9 shrink-0 rounded-lg bg-white p-1 object-contain"
                        >
                    @else
                        <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-indigo-500">
                            <x-icon name="layers" class="h-5 w-5" />
                        </span>
                    @endif
                    <span class="text-sm font-semibold tracking-wide">{{ $agencyName }}</span>
                </a>
                <div class="relative z-10 max-w-xl">
                    <p class="mb-4 text-xs font-semibold uppercase tracking-[0.2em] text-indigo-300">Administration</p>
                    <h1 class="text-4xl font-semibold leading-tight tracking-tight xl:text-5xl">Everything in order.<br>Room to move faster.</h1>
                    <p class="mt-5 max-w-md text-base leading-7 text-slate-400">A clear, focused workspace for managing access and keeping your team moving.</p>
                </div>
                <p class="relative z-10 text-xs text-slate-500">Secure access to your workspace</p>
            </section>

            <section class="flex min-h-screen flex-col items-center justify-center px-5 py-10 sm:px-8">
                <a href="{{ route('home') }}" class="mb-8 inline-flex items-center gap-2.5 lg:hidden">
                    @if ($agencySetting?->profile_image_path)
                        <img
                            src="{{ route('agency.profile-image') }}"
                            alt=""
                            aria-hidden="true"
                            class="h-8 w-8 shrink-0 rounded-lg bg-white p-1 object-contain"
                        >
                    @else
                        <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-indigo-600 text-white">
                            <x-icon name="layers" class="h-[18px] w-[18px]" />
                        </span>
                    @endif
                    <span class="text-sm font-semibold">{{ $agencyName }}</span>
                </a>
                <div class="w-full max-w-[25rem]">
                    {{ $slot }}
                </div>
                <p class="mt-8 text-center text-xs text-slate-400">Protected access - {{ $agencyName }}</p>
            </section>
        </main>
    @endif
    @include('components.toast-notifications')
    @include('components.recaptcha-script')
</body>
</html>
