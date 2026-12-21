@extends('layouts.public')

@section('title', 'Find Agent')

@section('content')
    <style>
        .agent-directory {
            --ad-navy: #0F172A;
            --ad-slate: #1E293B;
            --ad-gold: #C6A15B;
            --ad-background: #F8F9FA;
            --ad-border: #E2E8F0;
            background: var(--ad-background);
            color: var(--ad-navy);
        }

        .agent-directory .ad-hero {
            position: relative;
            overflow: hidden;
            min-height: 445px;
            border-bottom: 1px solid rgba(226, 232, 240, 0.9);
            background-color: #0F172A;
            background-image:
                linear-gradient(90deg, rgba(15, 23, 42, 0.30), rgba(15, 23, 42, 0.08)),
                linear-gradient(0deg, rgba(15, 23, 42, 0.22), transparent 48%),
                url('{{ asset('images/consultation-agent.avif') }}');
            background-position: center, center, center 45%;
            background-size: cover;
        }

        .agent-directory .ad-hero-inner {
            max-width: 1280px;
            margin-inline: auto;
            padding: 0 24px;
        }

        .agent-directory .ad-kicker {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            color: #D1B58A;
            font-size: 0.7rem;
            font-weight: 800;
            letter-spacing: 0.2em;
            text-transform: uppercase;
        }

        .agent-directory .ad-kicker::before {
            content: "";
            width: 26px;
            height: 1px;
            background: #C6A15B;
        }

        .agent-directory .ad-title {
            max-width: 760px;
            margin: 12px 0 0;
            color: #FFFFFF;
            font-family: "Plus Jakarta Sans", Inter, system-ui, sans-serif;
            font-size: clamp(2.25rem, 4.5vw, 3.8rem);
            font-weight: 700;
            letter-spacing: -0.045em;
            line-height: 1.08;
        }

        .agent-directory .ad-subtitle {
            max-width: 620px;
            margin: 16px 0 0;
            color: #CBD5E1;
            font-size: 0.98rem;
            line-height: 1.8;
        }

        .agent-directory .ad-filter {
            position: relative;
            z-index: 3;
            max-width: 1280px;
            margin: -44px auto 0;
            padding-inline: 24px;
        }

        .agent-directory .ad-intro {
            max-width: 1280px;
            margin: 0 auto;
            padding: 8px 0 0;
        }

        .agent-directory .ad-intro .ad-kicker {
            color: #8C7041;
        }

        .agent-directory .ad-intro .ad-title {
            color: var(--ad-navy);
            font-size: clamp(2rem, 3.5vw, 3rem);
        }

        .agent-directory .ad-intro .ad-subtitle {
            color: #64748B;
        }

        .agent-directory .ad-filter-form {
            display: grid;
            grid-template-columns: minmax(220px, 1fr) auto;
            gap: 0.65rem;
            border: 1px solid var(--ad-border);
            border-radius: 16px;
            background: #FFFFFF;
            padding: 10px;
            box-shadow: 0 22px 54px -30px rgba(15, 23, 42, 0.42), 0 4px 12px rgba(15, 23, 42, 0.04);
        }

        .agent-directory .ad-search-wrap {
            position: relative;
        }

        .agent-directory .ad-search-wrap svg {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: #94A3B8;
        }

        .agent-directory .ad-input {
            width: 100%;
            height: 52px;
            border: 1px solid transparent;
            border-radius: 11px;
            background: #F8FAFC;
            color: var(--ad-navy);
            padding: 0 14px 0 44px;
            font-size: 0.9rem;
            outline: none;
            transition: border-color 160ms ease, background-color 160ms ease, box-shadow 160ms ease;
        }

        .agent-directory .ad-input:focus {
            border-color: rgba(198, 161, 91, 0.72);
            background: #FFFFFF;
            box-shadow: 0 0 0 3px rgba(198, 161, 91, 0.12);
        }

        .agent-directory .ad-search-button {
            min-height: 52px;
            border: 0;
            border-radius: 11px;
            background: var(--ad-navy);
            color: #FFFFFF;
            padding-inline: 20px;
            font-size: 0.8rem;
            font-weight: 800;
            white-space: nowrap;
            cursor: pointer;
            transition: background-color 160ms ease, transform 160ms ease;
        }

        .agent-directory .ad-search-button:hover {
            background: var(--ad-slate);
            transform: translateY(-1px);
        }

        .agent-directory .ad-content {
            max-width: 1280px;
            margin-inline: auto;
            padding: 24px 24px 88px;
        }

        .agent-directory .ad-toolbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
            margin-bottom: 22px;
        }

        .agent-directory .ad-results-kicker {
            margin: 0;
            color: var(--ad-gold);
            font-size: 0.65rem;
            font-weight: 800;
            letter-spacing: 0.16em;
            text-transform: uppercase;
        }

        .agent-directory .ad-results-title {
            margin: 5px 0 0;
            color: var(--ad-navy);
            font-family: "Plus Jakarta Sans", Inter, system-ui, sans-serif;
            font-size: 1.35rem;
            font-weight: 700;
            letter-spacing: -0.025em;
        }

        .agent-directory .ad-count {
            display: inline-flex;
            align-items: center;
            gap: 0.55rem;
            margin: 0;
            border: 1px solid var(--ad-border);
            border-radius: 999px;
            background: #FFFFFF;
            padding: 0.6rem 0.85rem;
            color: #475569;
            font-size: 0.76rem;
            font-weight: 700;
        }

        .agent-directory .ad-count-dot {
            width: 7px;
            height: 7px;
            border-radius: 50%;
            background: var(--ad-gold);
            box-shadow: 0 0 0 3px rgba(198, 161, 91, 0.13);
        }

        .agent-directory .ad-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            align-items: start;
            gap: 22px;
        }

        .agent-directory .ad-grid-two {
            max-width: 850px;
            margin-inline: auto;
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }

        .agent-directory .ad-grid-one {
            max-width: 420px;
            margin-inline: auto;
            grid-template-columns: minmax(0, 1fr);
        }

        .agent-directory .ad-card {
            position: relative;
            display: flex;
            flex-direction: column;
            overflow: hidden;
            border: 1px solid rgba(203, 213, 225, 0.85);
            border-radius: 20px;
            background: #FFFFFF;
            box-shadow: 0 12px 32px -26px rgba(15, 23, 42, 0.52), 0 2px 8px rgba(15, 23, 42, 0.025);
            cursor: pointer;
            transition: transform 200ms ease, border-color 200ms ease, box-shadow 200ms ease;
        }

        .agent-directory .ad-card::before {
            content: "";
            position: absolute;
            top: 0;
            left: 18px;
            right: 18px;
            height: 2px;
            border-radius: 0 0 2px 2px;
            background: linear-gradient(90deg, transparent, var(--ad-gold), transparent);
            opacity: 0;
            transition: opacity 180ms ease;
        }

        .agent-directory .ad-card:hover {
            transform: translateY(-4px);
            border-color: rgba(198, 161, 91, 0.58);
            box-shadow: 0 24px 48px -30px rgba(15, 23, 42, 0.38), 0 5px 14px rgba(15, 23, 42, 0.045);
        }

        .agent-directory .ad-card:hover::before {
            opacity: 1;
        }

        .agent-directory .ad-card-profile-overlay {
            position: absolute;
            inset: 0;
            z-index: 1;
            border-radius: inherit;
        }

        .agent-directory .ad-card-profile-overlay:focus-visible {
            outline: 3px solid rgba(198, 161, 91, 0.48);
            outline-offset: 3px;
        }

        .agent-directory .ad-card-header,
        .agent-directory .ad-metrics,
        .agent-directory .ad-actions {
            position: relative;
            z-index: 2;
        }

        .agent-directory .ad-card-header {
            display: grid;
            grid-template-columns: 56px minmax(0, 1fr) 36px;
            align-items: center;
            gap: 0.85rem;
            padding: 17px 18px 14px;
            background: linear-gradient(135deg, #FFFFFF 0%, #FBFAF7 100%);
        }

        .agent-directory .ad-avatar-wrap {
            position: relative;
        }

        .agent-directory .ad-avatar {
            width: 56px;
            height: 56px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 999px;
            border: 1px solid rgba(198, 161, 91, 0.38);
            background: linear-gradient(145deg, #FAF7F1, #F1F5F9);
            color: var(--ad-navy);
            box-shadow: 0 0 0 4px #FFFFFF, 0 0 0 5px rgba(198, 161, 91, 0.16);
            object-fit: cover;
            font-size: 0.86rem;
            font-weight: 800;
        }

        .agent-directory .ad-identity {
            min-width: 0;
        }

        .agent-directory .ad-name {
            margin: 0;
            color: var(--ad-navy);
            font-family: "Plus Jakarta Sans", Inter, system-ui, sans-serif;
            font-size: 1.05rem;
            font-weight: 800;
            line-height: 1.25;
            overflow-wrap: anywhere;
        }

        .agent-directory .ad-agency {
            display: block;
            margin-top: 6px;
            color: #64748B;
            font-size: 0.64rem;
            font-weight: 800;
            letter-spacing: 0.09em;
        }

        .agent-directory .ad-mark {
            width: 36px;
            height: 36px;
            display: flex;
            align-items: center;
            justify-content: center;
            border: 1px solid #E8E3D8;
            border-radius: 11px;
            background: #FAF8F3;
            color: #8C7041;
        }

        .agent-directory .ad-mark img {
            width: 25px;
            height: 25px;
            object-fit: contain;
        }

        .agent-directory .ad-metrics {
            display: grid;
            align-content: start;
            gap: 0.8rem;
            margin: 0 18px;
            padding: 12px 0 10px;
            border-top: 1px solid #F1F5F9;
            pointer-events: none;
        }

        .agent-directory .ad-metric {
            display: flex;
            align-items: center;
            gap: 0.6rem;
            color: #475569;
            font-size: 0.8rem;
            line-height: 1.45;
        }

        .agent-directory .ad-metric svg {
            flex: 0 0 auto;
            color: #94A3B8;
        }

        .agent-directory .ad-metric strong {
            color: var(--ad-navy);
            font-weight: 800;
        }

        .agent-directory .ad-metric:first-child strong {
            color: #8C7041;
            font-size: 0.95rem;
        }

        .agent-directory .ad-actions {
            display: grid;
            grid-template-columns: minmax(0, 1fr);
            gap: 8px;
            padding: 0 18px 16px;
        }

        .agent-directory .ad-action {
            min-height: 40px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.42rem;
            border: 1px solid #D8DEE8;
            border-radius: 11px;
            background: #FFFFFF;
            color: var(--ad-navy);
            font-size: 0.75rem;
            font-weight: 800;
            text-decoration: none;
            transition: border-color 160ms ease, background-color 160ms ease, color 160ms ease;
        }

        .agent-directory .ad-action:hover {
            border-color: #C6A15B;
            background: #F8FAFC;
            color: #806332;
        }

        .agent-directory .ad-action-disabled {
            color: #94A3B8;
            pointer-events: none;
        }

        .agent-directory .ad-contact-line {
            min-height: 40px;
            display: flex;
            align-items: center;
            gap: 0.45rem;
            min-width: 0;
            border: 1px solid #D8DEE8;
            border-radius: 11px;
            background: #FBFCFE;
            padding: 0.45rem 0.65rem;
        }

        .agent-directory .ad-contact-line svg {
            flex: 0 0 auto;
            color: #64748B;
        }

        .agent-directory .ad-contact-label {
            flex: 0 0 auto;
            color: #64748B;
            font-size: 0.72rem;
            font-weight: 800;
        }

        .agent-directory .ad-contact-value {
            min-width: 0;
            overflow-wrap: anywhere;
            color: var(--ad-navy);
            font-size: 0.72rem;
            font-weight: 700;
            text-decoration: none;
        }

        .agent-directory a.ad-contact-value:hover {
            color: #806332;
            text-decoration: underline;
        }

        .agent-directory-footer {
            border-top: 1px solid #E6E1D8;
            background: #FAF8F4;
            color: #475569;
        }

        .agent-directory-footer .ad-footer-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            align-items: center;
            gap: 1.5rem;
        }

        .agent-directory-footer .ad-footer-brand {
            display: inline-flex;
            align-items: center;
            gap: 0.6rem;
            color: #1E293B;
            text-decoration: none;
        }

        .agent-directory-footer .ad-footer-brand img {
            width: auto;
            max-width: 2.75rem;
            height: 1.75rem;
            object-fit: contain;
            color: #A98243;
        }

        .agent-directory-footer .ad-footer-wordmark {
            font-family: Georgia, "Times New Roman", serif;
            font-size: 0.92rem;
            letter-spacing: 0.18em;
        }

        .agent-directory-footer .ad-footer-subtitle,
        .agent-directory-footer .ad-footer-label {
            margin: 0.45rem 0 0;
            color: #817B70;
            font-size: 0.65rem;
            letter-spacing: 0.045em;
        }

        .agent-directory-footer .ad-footer-nav {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 0.55rem 1rem;
        }

        .agent-directory-footer .ad-footer-nav a {
            color: #5F5B54;
            font-size: 0.61rem;
            font-weight: 600;
            letter-spacing: 0.12em;
            text-decoration: none;
            transition: color 160ms ease;
        }

        .agent-directory-footer .ad-footer-nav a:hover,
        .agent-directory-footer .ad-footer-nav a:focus-visible,
        .agent-directory-footer .ad-footer-socials a:hover,
        .agent-directory-footer .ad-footer-socials a:focus-visible {
            color: #A98243;
        }

        .agent-directory-footer .ad-footer-center {
            text-align: center;
        }

        .agent-directory-footer .ad-footer-right {
            display: grid;
            justify-items: end;
            gap: 0.4rem;
        }

        .agent-directory-footer .ad-footer-copyright {
            margin: 0;
            color: #817B70;
            font-size: 0.59rem;
            letter-spacing: 0.09em;
            text-align: right;
        }

        .agent-directory-footer .ad-footer-back-to-top {
            border: 0;
            background: transparent;
            color: #6B6253;
            padding: 0;
            font: inherit;
            font-size: 0.7rem;
            cursor: pointer;
            transition: color 160ms ease;
        }

        .agent-directory-footer .ad-footer-back-to-top:hover,
        .agent-directory-footer .ad-footer-back-to-top:focus-visible {
            color: #A98243;
        }

        .agent-directory-footer .ad-footer-socials {
            display: flex;
            align-items: center;
            gap: 0.65rem;
        }

        .agent-directory-footer .ad-footer-socials a {
            display: inline-flex;
            color: #777166;
            transition: color 160ms ease;
        }

        @media (max-width: 980px) {
            .agent-directory .ad-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        @media (max-width: 640px) {
            .agent-directory .ad-hero {
                min-height: 320px;
            }

            .agent-directory .ad-filter {
                margin-top: -30px;
                padding-inline: 16px;
            }

            .agent-directory .ad-filter-form {
                grid-template-columns: 1fr;
            }

            .agent-directory .ad-content {
                padding: 20px 16px 60px;
            }

            .agent-directory .ad-intro {
                padding: 8px 0 0;
            }

            .agent-directory .ad-grid {
                grid-template-columns: 1fr;
            }

            .agent-directory .ad-toolbar {
                align-items: flex-start;
                flex-direction: column;
            }

            .agent-directory .ad-count {
                padding: 0.5rem 0.75rem;
            }

            .agent-directory .ad-card-header {
                padding: 19px 18px 16px;
            }

            .agent-directory .ad-avatar {
                width: 52px;
                height: 52px;
            }

            .agent-directory .ad-metrics {
                margin-inline: 18px;
            }

            .agent-directory .ad-actions {
                padding: 0 18px 18px;
            }

            .agent-directory-footer .ad-footer-grid {
                grid-template-columns: 1fr;
                justify-items: center;
                gap: 1.15rem;
                text-align: center;
            }

            .agent-directory-footer .ad-footer-right {
                justify-items: center;
            }

            .agent-directory-footer .ad-footer-copyright {
                text-align: center;
            }

            .agent-directory-footer .ad-footer-nav {
                gap: 0.7rem 1rem;
            }
        }
    </style>

    <main class="agent-directory">
        <section class="ad-hero">
            <div class="ad-hero-inner" aria-hidden="true"></div>
        </section>

        <div class="ad-filter">
            <form method="GET" action="{{ route('agents.index') }}" class="ad-filter-form">
                <label class="ad-search-wrap" for="agent-search">
                    <svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                        <circle cx="11" cy="11" r="7" />
                        <path d="M20 20l-4-4" />
                    </svg>
                    <span class="sr-only">Search agents</span>
                    <input
                        id="agent-search"
                        name="search"
                        type="search"
                        maxlength="100"
                        value="{{ $search }}"
                        placeholder="{{ $isCustomer ? 'Search by name or email' : 'Search by name' }}"
                        class="ad-input"
                    >
                </label>
                <button type="submit" class="ad-search-button">Search Agents</button>
            </form>
        </div>

        <section class="ad-content">
            <header class="ad-intro">
                <p class="ad-kicker">ESTATE LUXE ADVISORS</p>
                <h1 class="ad-title">Find Your Property Expert</h1>
                <p class="ad-subtitle">
                    Connect with active Estate Luxe property professionals for buying, renting, and selling guidance.
                </p>
            </header>

            @if ($guestEmailSearchAttempt)
                <div class="mb-6 max-w-xl rounded-xl border border-amber-300/50 bg-amber-50 px-4 py-3 text-sm text-amber-900" role="alert">
                    Email search is available after Customer login.
                    <a href="{{ route('login') }}" class="font-semibold underline underline-offset-2">Log in as a Customer</a>
                    to search by email.
                </div>
            @elseif ($isGuest)
                <div class="mb-6 max-w-xl rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm text-slate-700">
                    Email search and Agent contact details require Customer login.
                    <a href="{{ route('login') }}" class="font-semibold underline underline-offset-2">Log in as a Customer</a>
                </div>
            @endif

            @if (! $guestEmailSearchAttempt && $agents->isEmpty())
                <div class="rounded-2xl border border-slate-200 bg-white px-6 py-14 text-center">
                    <h2 class="text-xl font-semibold text-slate-900">No active agents found</h2>
                    <p class="mt-2 text-sm text-slate-500">
                        Try another {{ $isCustomer ? 'name or email address' : 'agent name' }}.
                    </p>
                    <a href="{{ route('agents.index') }}" class="mt-5 inline-flex rounded-xl border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-700 hover:border-slate-900">
                        Clear search
                    </a>
                </div>
            @elseif (! $guestEmailSearchAttempt)
                <div class="ad-toolbar">
                    <div>
                        <p class="ad-results-kicker">Estate Luxe network</p>
                        <h2 class="ad-results-title">Meet our agents</h2>
                    </div>
                    <p class="ad-count">
                        <span class="ad-count-dot" aria-hidden="true"></span>
                        Showing {{ $agents->total() }} active {{ \Illuminate\Support\Str::plural('Agent', $agents->total()) }}
                    </p>
                </div>

                <div @class([
                    'ad-grid',
                    'ad-grid-two' => $agents->count() === 2,
                    'ad-grid-one' => $agents->count() === 1,
                ])>
                    @foreach ($agents as $agent)
                        @php
                            $initials = collect(preg_split('/\s+/', trim($agent->name)))
                                ->filter()
                                ->take(2)
                                ->map(fn (string $word): string => strtoupper(substr($word, 0, 1)))
                                ->implode('');
                        @endphp
                        <article class="ad-card">
                            @php
                                $maskedPhone = preg_replace(
                                    '/\d(?=(?:\D*\d){0,3}\D*$)/',
                                    '*',
                                    (string) ($agent->phone ?? '')
                                );
                                $profileImage = $agent->profileImage();
                            @endphp
                            <a
                                href="{{ route('agents.show', ['agent' => $agent->id]) }}"
                                class="ad-card-profile-overlay"
                                aria-label="View {{ $agent->name }} agent profile"
                            ><span class="sr-only">View {{ $agent->name }} profile</span></a>

                            <div class="ad-card-header">
                                <div class="ad-avatar-wrap">
                                    @if ($profileImage)
                                        <img
                                            src="{{ route('public.agents.images.show', [
                                                'agent' => $agent->id,
                                                'media' => $profileImage->id,
                                            ]) }}"
                                            alt=""
                                            aria-hidden="true"
                                            class="ad-avatar"
                                            loading="lazy"
                                        >
                                    @else
                                        <span class="ad-avatar" aria-hidden="true">
                                            {{ $initials ?: 'A' }}
                                        </span>
                                    @endif
                                </div>

                                <div class="ad-identity">
                                    <h2 class="ad-name">{{ $agent->name }}</h2>
                                    <span class="ad-agency">ESTATE LUXE REALTY</span>
                                </div>

                                <span class="ad-mark" aria-label="Estate Luxe agency">
                                    @if ($agencySetting?->profile_image_path)
                                        <img src="{{ route('agency.profile-image') }}" alt="" aria-hidden="true">
                                    @else
                                        <svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7">
                                            <path d="M3 21h18M5 21V8l7-5 7 5v13M9 21v-6h6v6" />
                                        </svg>
                                    @endif
                                </span>
                            </div>

                            <div class="ad-metrics">
                                <div class="ad-metric">
                                    <svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7">
                                        <path d="M6 3h12v18H6zM9 7h6M9 11h6M9 15h3" />
                                    </svg>
                                    <span><strong>{{ $agent->property_assignments_count }}</strong> Active {{ \Illuminate\Support\Str::plural('Listing', $agent->property_assignments_count) }}</span>
                                </div>
                            </div>

                            <div class="ad-actions">
                                @if ($isCustomer)
                                    @if ($agent->email)
                                        <div class="ad-contact-line">
                                            <svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                                <path d="M4 4h16v16H4zM4 6l8 7 8-7" />
                                            </svg>
                                            <span class="ad-contact-label">Email</span>
                                            <a href="mailto:{{ $agent->email }}" class="ad-contact-value">
                                                {{ $agent->email }}
                                            </a>
                                        </div>
                                    @endif

                                    @if ($agent->phone)
                                        <div class="ad-contact-line">
                                            <svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                                <path d="M22 16.92v3a2 2 0 0 1-2.18 2A19.79 19.79 0 0 1 11.2 18.8a19.5 19.5 0 0 1-6-6A19.79 19.79 0 0 1 2.3 4.18 2 2 0 0 1 4.29 2h3a2 2 0 0 1 2 1.72c.12.96.36 1.9.7 2.8a2 2 0 0 1-.45 2.11L8.27 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.9.34 1.84.58 2.8.7a2 2 0 0 1 1.55 2.03z" />
                                            </svg>
                                            <span class="ad-contact-label">Phone</span>
                                            <span class="ad-contact-value">{{ $maskedPhone }}</span>
                                        </div>
                                    @endif

                                    @if (! $agent->email && ! $agent->phone)
                                        <span class="ad-action ad-action-disabled">Contact details unavailable</span>
                                    @endif
                                @else
                                    <span class="ad-action ad-action-disabled">
                                        <svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                            <path d="M4 4h16v16H4zM4 6l8 7 8-7" />
                                        </svg>
                                        Email
                                    </span>
                                @endif
                            </div>
                        </article>
                    @endforeach
                </div>

                <div class="mt-8">
                    {{ $agents->links() }}
                </div>
            @endif
        </section>
    </main>
@endsection

@section('public-footer')
    <footer class="agent-directory-footer">
        <div class="mx-auto max-w-6xl px-6 py-6">
            <div class="ad-footer-grid">
                <div>
                    <a href="{{ route('home') }}" class="ad-footer-brand" aria-label="Estate Luxe home">
                        @if ($agencySetting?->profile_image_path)
                            <img src="{{ route('agency.profile-image') }}" alt="" aria-hidden="true">
                        @endif
                        <span class="ad-footer-wordmark">ESTATE LUXE</span>
                    </a>
                    <p class="ad-footer-subtitle">ESTATE LUXE NETWORK • Premium Realty</p>
                </div>

                <div class="ad-footer-center">
                    <nav class="ad-footer-nav" aria-label="Footer navigation">
                        <a href="{{ route('agents.index') }}">AGENTS</a>
                        <a href="{{ route('home') }}#properties">PROPERTIES</a>
                        <a href="{{ route('home') }}#about">RESOURCES</a>
                        <a href="{{ route('home') }}#privacy-policy">PRIVACY POLICY</a>
                        <a href="{{ route('home') }}#terms-of-service">TERMS OF SERVICE</a>
                        <a href="{{ route('home') }}#contact">CONTACT</a>
                    </nav>
                    <p class="ad-footer-label">Authorized Member Network • Secure access</p>
                </div>

                <div class="ad-footer-right">
                    <p class="ad-footer-copyright">© 2026 ESTATE LUXE NETWORK. ALL RIGHTS RESERVED.</p>
                    <button
                        type="button"
                        class="ad-footer-back-to-top"
                        onclick="window.scrollTo({ top: 0, behavior: 'smooth' })"
                    >Back to Top ↑</button>
                    <div class="ad-footer-socials" aria-label="Social and contact links">
                        <a href="https://www.linkedin.com/" target="_blank" rel="noopener noreferrer" aria-label="LinkedIn">
                            <svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M4 9v11M4 4.5v.1M9 20v-6.2a4 4 0 0 1 8 0V20M9 10v10" />
                                <circle cx="4" cy="4.5" r="1" />
                            </svg>
                        </a>
                        <a href="https://www.instagram.com/" target="_blank" rel="noopener noreferrer" aria-label="Instagram">
                            <svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                                <rect x="3" y="3" width="18" height="18" rx="5" />
                                <circle cx="12" cy="12" r="4" />
                                <path d="M17.5 6.5h.01" />
                            </svg>
                        </a>
                        <a href="{{ route('home') }}#contact" aria-label="Contact Estate Luxe">
                            <svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                                <rect x="3" y="5" width="18" height="14" rx="2" />
                                <path d="m4 7 8 6 8-6" />
                            </svg>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </footer>
@endsection
