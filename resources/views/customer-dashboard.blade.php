@extends('layouts.app')

@section('title', 'My Workspace')
@section('description', 'Your private ESTATE LUXE workspace.')

@push('head')
    <style>
        .customer-dashboard {
            --el-navy: #0F172A;
            --el-ink: #1E293B;
            --el-canvas: #F8F9FA;
            --el-accent: #B49155;
            --el-accent-text: #7A5E2E;
            --el-text: #334155;
            --el-muted: #64748B;
            --el-line: #E2E8F0;
            font-family: "Inter", system-ui, -apple-system, "Segoe UI", sans-serif;
            color: var(--el-text);
        }

        .customer-dashboard h1,
        .customer-dashboard h2,
        .customer-dashboard h3,
        .customer-dashboard h4 {
            font-family: "Plus Jakarta Sans", system-ui, -apple-system, "Segoe UI", sans-serif;
        }

        .customer-dashboard .elx-hero {
            position: relative;
            overflow: hidden;
            display: flex;
            flex-wrap: wrap;
            align-items: flex-end;
            justify-content: space-between;
            gap: 1.5rem;
            padding: clamp(1.5rem, 4vw, 2.75rem);
            border-radius: 1.25rem;
            border: 1px solid rgba(180, 145, 85, 0.22);
            background: linear-gradient(135deg, #0F172A 0%, #1E293B 100%);
            color: #F8F9FA;
        }

        .customer-dashboard .elx-hero::after {
            content: "";
            position: absolute;
            top: -6rem;
            right: -4rem;
            width: 18rem;
            height: 18rem;
            border-radius: 999px;
            border: 1px solid rgba(180, 145, 85, 0.28);
            background: radial-gradient(circle at 30% 30%, rgba(180, 145, 85, 0.2), transparent 62%);
            pointer-events: none;
        }

        .customer-dashboard .elx-hero-copy {
            position: relative;
            z-index: 1;
            max-width: 44rem;
        }

        .customer-dashboard .elx-eyebrow {
            display: flex;
            align-items: center;
            gap: 0.6rem;
            font-size: 0.68rem;
            font-weight: 600;
            letter-spacing: 0.22em;
            text-transform: uppercase;
            color: var(--el-accent-text);
        }

        .customer-dashboard .elx-hero .elx-eyebrow {
            color: var(--el-accent);
        }

        .customer-dashboard .elx-eyebrow-line {
            display: inline-block;
            width: 2rem;
            height: 1px;
            background: var(--el-accent);
        }

        .customer-dashboard .elx-title {
            margin-top: 0.8rem;
            font-size: clamp(1.8rem, 3.2vw, 2.6rem);
            line-height: 1.08;
            font-weight: 600;
            letter-spacing: -0.025em;
            color: #FFFFFF;
        }

        .customer-dashboard .elx-subtitle {
            margin-top: 0.8rem;
            max-width: 38rem;
            font-size: 0.95rem;
            line-height: 1.65;
            color: #CBD5E1;
        }

        .customer-dashboard .elx-hero-actions {
            position: relative;
            z-index: 1;
            display: flex;
            flex-wrap: wrap;
            gap: 0.75rem;
        }

        .customer-dashboard .elx-button {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            padding: 0.72rem 1.15rem;
            border-radius: 0.6rem;
            border: 1px solid var(--el-accent);
            background: var(--el-accent);
            color: #0F172A;
            font-size: 0.84rem;
            font-weight: 600;
            text-decoration: none;
            transition: background-color 160ms ease, border-color 160ms ease, transform 160ms ease;
        }

        .customer-dashboard .elx-button:hover {
            background: #C6A465;
            border-color: #C6A465;
        }

        .customer-dashboard .elx-button:focus-visible {
            outline: 2px solid #F8F9FA;
            outline-offset: 2px;
        }

        .customer-dashboard .elx-button-ghost {
            background: transparent;
            color: #F8F9FA;
            border-color: rgba(248, 249, 250, 0.28);
        }

        .customer-dashboard .elx-button-ghost:hover {
            background: rgba(248, 249, 250, 0.08);
            border-color: rgba(248, 249, 250, 0.45);
        }

        .customer-dashboard .elx-stats {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 1rem;
            margin-top: 1.25rem;
        }

        .customer-dashboard .elx-stat {
            padding: 1.2rem;
            border-radius: 1rem;
            border: 1px solid var(--el-line);
            background: #FFFFFF;
            box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
            color: inherit;
            text-decoration: none;
            transition: border-color 160ms ease, box-shadow 160ms ease, transform 160ms ease;
        }

        .customer-dashboard .elx-stat:hover {
            border-color: #D6C5A5;
            box-shadow: 0 4px 12px rgba(15, 23, 42, 0.06);
            transform: translateY(-1px);
        }

        .customer-dashboard .elx-stat-icon {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 2.4rem;
            height: 2.4rem;
            border-radius: 0.7rem;
            border: 1px solid #EDE3D2;
            background: #FAF6EF;
            color: var(--el-accent);
        }

        .customer-dashboard .elx-stat-label {
            margin-top: 1rem;
            font-size: 0.78rem;
            font-weight: 600;
            letter-spacing: 0.04em;
            text-transform: uppercase;
            color: var(--el-muted);
        }

        .customer-dashboard .elx-stat-value {
            margin-top: 0.35rem;
            font-family: "Plus Jakarta Sans", system-ui, sans-serif;
            font-size: 1.9rem;
            line-height: 1;
            font-weight: 600;
            letter-spacing: -0.02em;
            color: var(--el-navy);
        }

        .customer-dashboard .elx-stat-hint {
            margin-top: 0.5rem;
            font-size: 0.78rem;
            line-height: 1.45;
            color: var(--el-muted);
        }

        .customer-dashboard .elx-panel {
            padding: 1.25rem;
            border-radius: 1.1rem;
            border: 1px solid var(--el-line);
            background: #FFFFFF;
            box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
        }

        .customer-dashboard .elx-explore {
            margin-top: 1.25rem;
        }

        .customer-dashboard .elx-panel-head {
            display: flex;
            flex-wrap: wrap;
            align-items: flex-end;
            justify-content: space-between;
            gap: 0.75rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid var(--el-line);
        }

        .customer-dashboard .elx-heading {
            margin-top: 0.3rem;
            font-size: 1.12rem;
            font-weight: 600;
            letter-spacing: -0.01em;
            color: var(--el-navy);
        }

        .customer-dashboard .elx-heading-note {
            margin-top: 0.3rem;
            font-size: 0.8rem;
            color: var(--el-muted);
        }

        .customer-dashboard .elx-link {
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            font-size: 0.8rem;
            font-weight: 600;
            color: var(--el-accent-text);
            text-decoration: none;
        }

        .customer-dashboard .elx-link:hover {
            color: #6D542A;
        }

        .customer-dashboard .elx-property-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 1rem;
            margin-top: 1rem;
        }

        .customer-dashboard .elx-property {
            overflow: hidden;
            border-radius: 0.9rem;
            border: 1px solid var(--el-line);
            background: #FFFFFF;
        }

        .customer-dashboard .elx-property-visual {
            position: relative;
            display: flex;
            align-items: center;
            justify-content: center;
            aspect-ratio: 16 / 10;
            border-bottom: 1px solid #EDE3D2;
            background: linear-gradient(135deg, #F8F9FA 0%, #F1ECE3 100%);
            color: var(--el-accent);
        }

        .customer-dashboard .elx-property-body {
            padding: 1rem;
        }

        .customer-dashboard .elx-property-top {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.5rem;
        }

        .customer-dashboard .elx-property-category {
            font-size: 0.68rem;
            font-weight: 600;
            letter-spacing: 0.14em;
            text-transform: uppercase;
            color: var(--el-muted);
        }

        .customer-dashboard .elx-badge {
            padding: 0.22rem 0.55rem;
            border-radius: 999px;
            border: 1px solid #EDE3D2;
            background: #FAF6EF;
            font-size: 0.66rem;
            font-weight: 600;
            color: var(--el-accent-text);
            white-space: nowrap;
        }

        .customer-dashboard .elx-property-title {
            margin-top: 0.45rem;
            font-size: 0.98rem;
            font-weight: 600;
            line-height: 1.35;
            color: var(--el-navy);
        }

        .customer-dashboard .elx-property-location {
            margin-top: 0.25rem;
            font-size: 0.78rem;
            color: var(--el-muted);
        }

        .customer-dashboard .elx-property-meta {
            display: flex;
            flex-wrap: wrap;
            gap: 0.65rem;
            margin-top: 0.7rem;
            font-size: 0.74rem;
            color: var(--el-text);
        }

        .customer-dashboard .elx-property-price {
            margin-top: 0.8rem;
            font-family: "Plus Jakarta Sans", system-ui, sans-serif;
            font-size: 0.95rem;
            font-weight: 600;
            color: var(--el-accent-text);
        }

        .customer-dashboard .elx-empty {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 2.6rem 1.25rem;
            text-align: center;
        }

        .customer-dashboard .elx-empty-icon {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 3rem;
            height: 3rem;
            border-radius: 999px;
            border: 1px solid #EDE3D2;
            background: #FAF6EF;
            color: var(--el-accent);
        }

        .customer-dashboard .elx-empty h3 {
            margin-top: 0.9rem;
            font-size: 1rem;
            font-weight: 600;
            color: var(--el-navy);
        }

        .customer-dashboard .elx-empty p {
            margin-top: 0.35rem;
            max-width: 28rem;
            font-size: 0.84rem;
            line-height: 1.6;
            color: var(--el-muted);
        }

        .customer-dashboard .elx-empty .elx-button {
            margin-top: 1rem;
        }

        .customer-dashboard .elx-columns {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 1.25rem;
            margin-top: 1.25rem;
        }

        .customer-dashboard .elx-columns--empty-notifications {
            align-items: start;
        }

        .customer-dashboard .elx-list {
            display: flex;
            flex-direction: column;
            gap: 0.85rem;
            margin-top: 1rem;
        }

        .customer-dashboard .elx-list-item {
            display: flex;
            gap: 0.75rem;
            align-items: flex-start;
        }

        .customer-dashboard .elx-list-icon {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            width: 2rem;
            height: 2rem;
            border-radius: 0.6rem;
            border: 1px solid #EDE3D2;
            background: #FAF6EF;
            color: var(--el-accent);
        }

        .customer-dashboard .elx-list-body {
            min-width: 0;
            flex: 1;
        }

        .customer-dashboard .elx-list-head {
            display: flex;
            align-items: baseline;
            justify-content: space-between;
            gap: 0.75rem;
        }

        .customer-dashboard .elx-list-title {
            font-size: 0.84rem;
            font-weight: 600;
            color: var(--el-navy);
        }

        .customer-dashboard .elx-list-time {
            flex-shrink: 0;
            font-size: 0.7rem;
            color: var(--el-muted);
        }

        .customer-dashboard .elx-list-text {
            margin-top: 0.18rem;
            font-size: 0.78rem;
            line-height: 1.5;
            color: var(--el-muted);
        }

        .customer-dashboard .elx-notification-unread {
            display: inline-block;
            width: 0.42rem;
            height: 0.42rem;
            margin-right: 0.35rem;
            border-radius: 999px;
            background: var(--el-accent);
            vertical-align: middle;
        }

        .customer-dashboard .elx-count-badge {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 1.4rem;
            padding: 0.15rem 0.4rem;
            border-radius: 999px;
            background: #FAF6EF;
            border: 1px solid #EDE3D2;
            font-size: 0.68rem;
            font-weight: 600;
            color: var(--el-accent-text);
        }

        @media (max-width: 1024px) {
            .customer-dashboard .elx-stats {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }

        }

        @media (max-width: 768px) {
            .customer-dashboard .elx-columns {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 560px) {
            .customer-dashboard .elx-stats,
            .customer-dashboard .elx-property-grid {
                grid-template-columns: 1fr;
            }

            .customer-dashboard .elx-button,
            .customer-dashboard .elx-link {
                min-height: 44px;
            }

            .customer-dashboard .elx-link {
                padding: 0.5rem 0.25rem;
            }

            .customer-dashboard .elx-hero-actions {
                width: 100%;
            }

            .customer-dashboard .elx-hero-actions .elx-button {
                flex: 1 1 auto;
            }
        }
    </style>
@endpush

@section('content')
    @php
        $formatAreaUnit = static fn ($unit): string => match ($unit) {
            'sqft' => 'sq ft',
            'sqm' => 'sq m',
            'acre' => 'acre',
            'hectare' => 'hectare',
            default => '',
        };
        $formatAreaNumber = static fn ($value): string => rtrim(rtrim(number_format((float) $value, 2, '.', ','), '0'), '.');
    @endphp

    <div class="customer-dashboard">
        <section class="elx-hero" aria-labelledby="customer-welcome">
            <div class="elx-hero-copy">
                <p class="elx-eyebrow">
                    <span class="elx-eyebrow-line" aria-hidden="true"></span>
                    Private client workspace
                </p>
                <h1 id="customer-welcome" class="elx-title">
                    Good {{ now()->hour < 12 ? 'morning' : (now()->hour < 18 ? 'afternoon' : 'evening') }},
                    {{ explode(' ', auth()->user()->name)[0] }}
                </h1>
                <p class="elx-subtitle">
                    {{ now()->format('l, F j, Y') }} — your private overview, current activity and next steps in one place.
                </p>
            </div>

            <div class="elx-hero-actions">
                <a href="{{ $browsePropertiesUrl }}" class="elx-button">
                    Explore properties
                    <x-icon name="arrow-right" class="h-4 w-4" />
                </a>
                <a href="{{ $profileUrl }}" class="elx-button elx-button-ghost">My profile</a>
            </div>
        </section>

        <div class="elx-stats" aria-label="Account summary">
            @foreach ($summary as $card)
                <a href="{{ $card['url'] }}" class="elx-stat" aria-label="{{ $card['label'] }}: {{ $card['value'] }}">
                    <span class="elx-stat-icon">
                        <x-icon :name="$card['icon']" class="h-5 w-5" />
                    </span>
                    <p class="elx-stat-label">{{ $card['label'] }}</p>
                    <p class="elx-stat-value">{{ number_format($card['value']) }}</p>
                    <p class="elx-stat-hint">
                        {{ $card['value'] > 0 ? $card['hint'] : $card['empty'] }}
                    </p>
                </a>
            @endforeach
        </div>

        <section class="elx-panel elx-explore" aria-labelledby="explore-heading">
            <div class="elx-panel-head">
                <div>
                    <p class="elx-eyebrow">Curated residences</p>
                    <h2 id="explore-heading" class="elx-heading">Explore properties</h2>
                    <p class="elx-heading-note">
                        {{ $availablePropertiesCount }} {{ \Illuminate\Support\Str::plural('residence', $availablePropertiesCount) }} currently available to view.
                    </p>
                </div>
                <a href="{{ $browsePropertiesUrl }}" class="elx-link">
                    View the collection
                    <x-icon name="arrow-right" class="h-4 w-4" />
                </a>
            </div>

            @if ($featuredProperties->isNotEmpty())
                <div class="elx-property-grid">
                    @foreach ($featuredProperties as $property)
                        <article class="elx-property">
                            <div class="elx-property-visual" @if (empty($property['image'])) aria-hidden="true" @endif>
                                @if (! empty($property['image']))
                                    <img
                                        src="{{ $property['image']['url'] }}"
                                        alt="{{ $property['image']['alt'] }}"
                                        loading="lazy"
                                        class="absolute inset-0 h-full w-full object-cover"
                                        onerror="this.onerror = null; this.hidden = true; this.nextElementSibling.hidden = false; this.parentElement.setAttribute('aria-hidden', 'true');"
                                    >
                                    <span class="absolute inset-0 flex h-full w-full items-center justify-center" data-property-image-fallback hidden aria-hidden="true">
                                        <x-icon name="house" class="h-7 w-7" />
                                    </span>
                                @else
                                    <x-icon name="house" class="h-7 w-7" />
                                @endif
                            </div>
                            <div class="elx-property-body">
                                <div class="elx-property-top">
                                    <p class="elx-property-category">{{ $property['category'] }}</p>
                                    @if ($property['purpose_label'])
                                        <span class="elx-badge">{{ $property['purpose_label'] }}</span>
                                    @endif
                                </div>
                                <h3 class="elx-property-title">{{ $property['title'] }}</h3>
                                <p class="elx-property-location">{{ $property['location'] }}</p>

                                <div class="elx-property-meta">
                                    @if ($property['bedrooms'] !== null)
                                        <span>{{ $property['bedrooms'] }} bd</span>
                                    @endif
                                    @if ($property['bathrooms'] !== null)
                                        <span>{{ rtrim(rtrim(number_format((float) $property['bathrooms'], 1), '0'), '.') }} ba</span>
                                    @endif
                                    @if ($property['land_area'] !== null)
                                        <span>Land Area: {{ $formatAreaNumber($property['land_area']) }} {{ $formatAreaUnit($property['land_area_unit']) }}</span>
                                    @endif
                                    @if ($property['floor_area'] !== null)
                                        <span>Floor Area: {{ $formatAreaNumber($property['floor_area']) }} {{ $formatAreaUnit($property['floor_area_unit']) }}</span>
                                    @endif
                                </div>

                                @if ($property['price'] !== null)
                                    <p class="elx-property-price">
                                        {{ $property['currency'] }} {{ number_format((float) $property['price']) }}
                                    </p>
                                @endif
                            </div>
                        </article>
                    @endforeach
                </div>
            @else
                <div class="elx-empty">
                    <span class="elx-empty-icon">
                        <x-icon name="house" class="h-6 w-6" />
                    </span>
                    <h3>No residences are available yet</h3>
                    <p>
                        Approved homes with an available listing will appear here. In the meantime, explore the public collection.
                    </p>
                    <a href="{{ $browsePropertiesUrl }}" class="elx-button elx-button-ghost">Explore the collection</a>
                </div>
            @endif
        </section>

        <div class="elx-columns @if ($notifications->isEmpty()) elx-columns--empty-notifications @endif">
            <section class="elx-panel" aria-labelledby="activity-heading">
                <div class="elx-panel-head">
                    <div>
                        <p class="elx-eyebrow">Your timeline</p>
                        <h2 id="activity-heading" class="elx-heading">Recent activity</h2>
                    </div>
                </div>

                @if ($activities->isNotEmpty())
                    <ul class="elx-list">
                        @foreach ($activities as $activity)
                            <li class="elx-list-item">
                                <span class="elx-list-icon">
                                    <x-icon :name="$activity['icon']" class="h-4 w-4" />
                                </span>
                                <div class="elx-list-body">
                                    <div class="elx-list-head">
                                        <p class="elx-list-title">{{ $activity['title'] }}</p>
                                        <time class="elx-list-time" datetime="{{ $activity['iso_at'] }}">
                                            {{ $activity['date'] }}
                                        </time>
                                    </div>
                                    <p class="elx-list-text">{{ $activity['description'] }}</p>
                                    <p class="elx-list-text">
                                        Status: <strong>{{ $activity['status'] }}</strong>
                                        <span aria-hidden="true"> · </span>
                                        {{ $activity['time'] }}
                                    </p>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @else
                    <div class="elx-empty">
                        <span class="elx-empty-icon">
                            <x-icon name="activity" class="h-6 w-6" />
                        </span>
                        <h3>No activity yet</h3>
                        <p>Your inquiries, viewings and agreements will appear here as they happen.</p>
                    </div>
                @endif
            </section>

            <section class="elx-panel" aria-labelledby="notifications-heading">
                <div class="elx-panel-head">
                    <div>
                        <p class="elx-eyebrow">Updates</p>
                        <h2 id="notifications-heading" class="elx-heading">Notifications</h2>
                    </div>
                    <div class="flex flex-wrap items-center gap-3">
                        <span
                            class="elx-count-badge"
                            data-customer-unread-count
                            @if ($unreadNotifications === 0) hidden @endif
                        >{{ $unreadNotifications }} unread</span>
                        <span
                            class="sr-only"
                            data-customer-unread-announcement
                            role="status"
                            aria-live="polite"
                            aria-atomic="true"
                        >{{ $unreadNotifications }} unread notifications</span>
                        <a
                            href="{{ route('role.notifications.index', ['roleSlug' => \App\Support\AdminDashboardAccess::slugFor($activeRole)]) }}"
                            class="elx-link"
                        >
                            View all
                        </a>
                    </div>
                </div>

                @if ($notifications->isNotEmpty())
                    <ul class="elx-list">
                        @foreach ($notifications as $notification)
                            <li class="elx-list-item" data-customer-notification-id="{{ $notification['id'] }}">
                                <span class="elx-list-icon">
                                    <x-icon name="bell" class="h-4 w-4" />
                                </span>
                                <div class="elx-list-body">
                                    <div class="elx-list-head">
                                        <p class="elx-list-title">
                                            @unless ($notification['read'])
                                                <span class="elx-notification-unread" data-customer-notification-unread aria-hidden="true"></span>
                                                <span class="sr-only" data-customer-notification-unread>Unread</span>
                                            @endunless
                                            {{ $notification['title'] }}
                                        </p>
                                        <span class="elx-list-time">{{ $notification['time'] }}</span>
                                    </div>
                                    <p class="elx-list-text">{{ $notification['message'] }}</p>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @else
                    <div class="elx-empty">
                        <span class="elx-empty-icon">
                            <x-icon name="bell" class="h-6 w-6" />
                        </span>
                        <h3>No notifications</h3>
                        <p>Updates about your inquiries and transactions will appear here.</p>
                    </div>
                @endif
            </section>
        </div>
    </div>

    <script>
        document.addEventListener('estate-luxe:notifications-updated', (event) => {
            const summary = document.querySelector('[aria-labelledby="notifications-heading"]');
            if (!summary) return;

            const badge = summary.querySelector('[data-customer-unread-count]');
            if (badge) {
                badge.textContent = `${event.detail.unreadCount} unread`;
                badge.hidden = event.detail.unreadCount === 0;
            }

            const announcement = summary.querySelector('[data-customer-unread-announcement]');
            if (announcement) {
                const unreadCount = event.detail.unreadCount;
                announcement.textContent = `${unreadCount} unread notification${unreadCount === 1 ? '' : 's'}.`;
            }

            if (event.detail.all) {
                summary.querySelectorAll('[data-customer-notification-unread]').forEach((marker) => marker.remove());
                return;
            }

            const notification = summary.querySelector(
                `[data-customer-notification-id="${event.detail.notificationId}"]`
            );
            notification?.querySelectorAll('[data-customer-notification-unread]').forEach((marker) => marker.remove());
        });
    </script>
@endsection
