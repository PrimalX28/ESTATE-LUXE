@extends('layouts.public')

@section('title', 'Find Agent')

@section('content')
    <style>
        .agent-directory {
            --ad-navy: #0F172A;
            --ad-slate: #1E293B;
            --ad-gold: #B49155;
            --ad-background: #F8F9FA;
            --ad-border: #E2E8F0;
            background: var(--ad-background);
            color: var(--ad-navy);
        }

        .agent-directory .ad-hero {
            position: relative;
            overflow: hidden;
            border-bottom: 1px solid rgba(226, 232, 240, 0.9);
            background:
                radial-gradient(ellipse at 82% 12%, rgba(180, 145, 85, 0.17), transparent 28%),
                linear-gradient(112deg, #0F172A 0%, #111D32 66%, #1E293B 100%);
        }

        .agent-directory .ad-hero::before {
            content: "";
            position: absolute;
            top: -46%;
            right: 9%;
            width: 430px;
            height: 430px;
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 50%;
            background:
                linear-gradient(90deg, transparent 49.8%, rgba(255, 255, 255, 0.06) 50%, transparent 50.2%),
                linear-gradient(transparent 49.8%, rgba(255, 255, 255, 0.06) 50%, transparent 50.2%);
            pointer-events: none;
        }

        .agent-directory .ad-hero::after {
            content: "";
            position: absolute;
            right: 6%;
            bottom: -62%;
            width: 300px;
            height: 150%;
            border: 1px solid rgba(255, 255, 255, 0.07);
            transform: rotate(24deg);
            box-shadow: -22px 0 0 rgba(255, 255, 255, 0.018), 22px 0 0 rgba(255, 255, 255, 0.018);
            pointer-events: none;
        }

        .agent-directory .ad-hero-inner {
            position: relative;
            z-index: 1;
            max-width: 1280px;
            margin-inline: auto;
            padding: 76px 24px 112px;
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
            background: #B49155;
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
            border-color: rgba(180, 145, 85, 0.72);
            background: #FFFFFF;
            box-shadow: 0 0 0 3px rgba(180, 145, 85, 0.12);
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
            padding: 52px 24px 88px;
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
            box-shadow: 0 0 0 3px rgba(180, 145, 85, 0.13);
        }

        .agent-directory .ad-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            align-items: stretch;
            gap: 20px;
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
            min-height: 100%;
            flex-direction: column;
            overflow: hidden;
            border: 1px solid var(--ad-border);
            border-radius: 18px;
            background: #FFFFFF;
            box-shadow: 0 8px 26px -22px rgba(15, 23, 42, 0.42);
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
            transform: translateY(-3px);
            border-color: rgba(180, 145, 85, 0.45);
            box-shadow: 0 20px 44px -28px rgba(15, 23, 42, 0.48);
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
            outline: 3px solid rgba(180, 145, 85, 0.48);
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
            grid-template-columns: 60px minmax(0, 1fr) 40px;
            align-items: center;
            gap: 0.85rem;
            padding: 22px 22px 18px;
        }

        .agent-directory .ad-avatar-wrap {
            position: relative;
        }

        .agent-directory .ad-avatar {
            width: 60px;
            height: 60px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 999px;
            border: 1px solid rgba(180, 145, 85, 0.3);
            background: linear-gradient(145deg, #FAF7F1, #F1F5F9);
            color: var(--ad-navy);
            box-shadow: inset 0 0 0 4px rgba(255, 255, 255, 0.75);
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
            width: 40px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
            border: 1px solid #E8E3D8;
            border-radius: 12px;
            background: #FAF8F3;
            color: #8C7041;
        }

        .agent-directory .ad-metrics {
            display: grid;
            flex: 1;
            align-content: start;
            gap: 0.65rem;
            margin: 0 22px;
            padding: 16px 0;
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

        .agent-directory .ad-metric:last-child {
            margin-top: 0.15rem;
            border: 1px solid #E8EDF3;
            border-radius: 11px;
            background: #F8FAFC;
            padding: 0.72rem 0.75rem;
        }

        .agent-directory .ad-metric:last-child > span {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.5rem;
            width: 100%;
        }

        .agent-directory .ad-representative-name {
            display: flex;
            min-width: 0;
            flex-direction: column;
            gap: 2px;
        }

        .agent-directory .ad-representative-name > span {
            color: #64748B;
            font-size: 0.7rem;
        }

        .agent-directory .ad-view-profile {
            color: var(--ad-navy);
            font-weight: 800;
            white-space: nowrap;
            transition: color 160ms ease;
        }

        .agent-directory .ad-card:hover .ad-view-profile {
            color: #8C7041;
        }

        .agent-directory .ad-actions {
            display: grid;
            grid-template-columns: minmax(0, 1fr);
            gap: 8px;
            padding: 0 22px 22px;
        }

        .agent-directory .ad-action {
            min-height: 44px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.42rem;
            border: 1px solid #D8DEE8;
            border-radius: 10px;
            background: #FFFFFF;
            color: var(--ad-navy);
            font-size: 0.75rem;
            font-weight: 800;
            text-decoration: none;
            transition: border-color 160ms ease, background-color 160ms ease, color 160ms ease;
        }

        .agent-directory .ad-action:hover {
            border-color: #B49155;
            background: #F8FAFC;
            color: #806332;
        }

        .agent-directory .ad-action-disabled {
            color: #94A3B8;
            pointer-events: none;
        }

        .agent-directory .ad-contact-line {
            min-height: 44px;
            display: flex;
            align-items: center;
            gap: 0.45rem;
            min-width: 0;
            border: 1px solid #D8DEE8;
            border-radius: 10px;
            background: #FFFFFF;
            padding: 0.55rem 0.75rem;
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

        @media (max-width: 980px) {
            .agent-directory .ad-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        @media (max-width: 640px) {
            .agent-directory .ad-hero-inner {
                padding: 52px 16px 82px;
            }

            .agent-directory .ad-filter {
                margin-top: -30px;
                padding-inline: 16px;
            }

            .agent-directory .ad-filter-form {
                grid-template-columns: 1fr;
            }

            .agent-directory .ad-content {
                padding: 40px 16px 60px;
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

            .agent-directory .ad-metrics {
                margin-inline: 18px;
            }

            .agent-directory .ad-actions {
                padding: 0 18px 18px;
            }
        }
    </style>

    <main class="agent-directory">
        <section class="ad-hero">
            <div class="ad-hero-inner">
                <p class="ad-kicker">ESTATE LUXE ADVISORS</p>
                <h1 class="ad-title">Find Your Property Expert</h1>
                <p class="ad-subtitle">
                    Connect with active Estate Luxe property professionals for buying, renting, and selling guidance.
                </p>
            </div>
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
                                    <svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7">
                                        <path d="M3 21h18M5 21V8l7-5 7 5v13M9 21v-6h6v6" />
                                    </svg>
                                </span>
                            </div>

                            <div class="ad-metrics">
                                <div class="ad-metric">
                                    <svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7">
                                        <path d="M6 3h12v18H6zM9 7h6M9 11h6M9 15h3" />
                                    </svg>
                                    <span><strong>{{ $agent->property_assignments_count }}</strong> Active {{ \Illuminate\Support\Str::plural('Listing', $agent->property_assignments_count) }}</span>
                                </div>
                                <div class="ad-metric">
                                    <svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7">
                                        <path d="M20 12l-8 8-8-8 8-8 8 8zM8 12h8" />
                                    </svg>
                                    <span>
                                        <span class="ad-representative-name">
                                            <strong>Estate Luxe</strong>
                                            <span>Representative</span>
                                        </span>
                                        <span class="ad-view-profile">View Profile →</span>
                                    </span>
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
