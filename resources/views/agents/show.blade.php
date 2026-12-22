@extends('layouts.public')

@section('title', $agent->name.' - Agent Profile')

@section('content')
    @php
        $initials = collect(preg_split('/\s+/', trim($agent->name)))
            ->filter()
            ->take(2)
            ->map(fn (string $word): string => strtoupper(substr($word, 0, 1)))
            ->implode('');
        $profileImage = $agent->profileImage();
        $phoneDigits = preg_replace('/[^0-9]/', '', (string) ($agent->phone ?? ''));
        $hasValidWhatsAppNumber = strlen((string) $phoneDigits) >= 7;
        $activePropertyCount = (int) $properties->total();
    @endphp

    <style>
        .agent-profile-page {
            --ap-navy: #111827;
            --ap-slate: #1E293B;
            --ap-gold: #C6A15B;
            --ap-background: #F8FAFC;
            --ap-border: #E5E7EB;
            background: var(--ap-background);
            color: var(--ap-navy);
        }

        .agent-profile-page .ap-hero {
            position: relative;
            overflow: hidden;
            min-height: 320px;
            border-bottom: 1px solid rgba(226, 232, 240, 0.12);
            background:
                linear-gradient(112deg, rgba(17,24,39,0.98) 0%, rgba(17,24,39,0.94) 68%, rgba(30,41,59,0.88) 100%);
        }

        .agent-profile-page .ap-hero::after {
            content: "";
            position: absolute;
            right: -5%;
            bottom: -38%;
            width: 38%;
            height: 145%;
            opacity: 0.14;
            border: 1px solid #FFFFFF;
            transform: rotate(17deg);
            box-shadow: -32px 0 0 rgba(255,255,255,0.04);
        }

        .agent-profile-page .ap-hero-inner {
            position: relative;
            z-index: 1;
            max-width: 1280px;
            margin-inline: auto;
            padding: 64px 24px;
        }

        .agent-profile-page .ap-profile-row {
            display: grid;
            grid-template-columns: 120px minmax(0, 1fr);
            align-items: center;
            gap: 28px;
        }

        .agent-profile-page .ap-avatar {
            width: 120px;
            height: 120px;
            display: flex;
            align-items: center;
            justify-content: center;
            border: 3px solid rgba(198, 161, 91, 0.82);
            border-radius: 999px;
            background: #F8FAFC;
            color: #111827;
            font-family: "Plus Jakarta Sans", Inter, system-ui, sans-serif;
            font-size: 1.7rem;
            font-weight: 800;
            box-shadow: 0 18px 42px rgba(0, 0, 0, 0.22);
            object-fit: cover;
        }

        .agent-profile-page .ap-kicker {
            color: #C9A96A;
            font-size: 0.72rem;
            font-weight: 800;
            letter-spacing: 0.18em;
            text-transform: uppercase;
        }

        .agent-profile-page .ap-name {
            margin: 8px 0 0;
            color: #FFFFFF;
            font-family: "Plus Jakarta Sans", Inter, system-ui, sans-serif;
            font-size: clamp(2.2rem, 4.5vw, 3.5rem);
            font-weight: 700;
            letter-spacing: -0.04em;
            line-height: 1.05;
        }

        .agent-profile-page .ap-specialty {
            margin: 10px 0 0;
            color: #D1D5DB;
            font-size: 0.94rem;
            line-height: 1.6;
        }

        .agent-profile-page .ap-stats {
            display: flex;
            flex-wrap: wrap;
            gap: 0.55rem 1rem;
            margin-top: 14px;
            color: #E5E7EB;
            font-size: 0.82rem;
            font-weight: 700;
        }

        .agent-profile-page .ap-stat-star {
            color: #D1B58A;
        }

        .agent-profile-page .ap-contact-pills {
            display: flex;
            flex-wrap: wrap;
            gap: 0.55rem;
            margin-top: 16px;
        }

        .agent-profile-page .ap-pill {
            min-height: 40px;
            display: inline-flex;
            align-items: center;
            gap: 0.45rem;
            border: 1px solid rgba(255, 255, 255, 0.14);
            border-radius: 999px;
            background: rgba(255, 255, 255, 0.06);
            padding: 0.55rem 0.75rem;
            color: #F8FAFC;
            font-size: 0.76rem;
            font-weight: 700;
            text-decoration: none;
            backdrop-filter: blur(8px);
        }

        .agent-profile-page .ap-verified-pill {
            color: #DCFCE7;
        }

        .agent-profile-page .ap-listings {
            max-width: 1280px;
            margin-inline: auto;
            padding: 58px 24px 84px;
        }

        .agent-profile-page .ap-listing-toolbar {
            display: flex;
            align-items: flex-end;
            justify-content: space-between;
            gap: 1.25rem;
            margin-bottom: 20px;
        }

        .agent-profile-page .ap-kicker-small {
            color: #9A7A40;
            font-size: 0.68rem;
            font-weight: 800;
            letter-spacing: 0.16em;
            text-transform: uppercase;
        }

        .agent-profile-page .ap-listing-heading-row {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 0.75rem;
            margin-top: 7px;
        }

        .agent-profile-page .ap-listing-title {
            margin: 0;
            color: #111827;
            font-family: "Plus Jakarta Sans", Inter, system-ui, sans-serif;
            font-size: clamp(1.55rem, 3vw, 2.25rem);
            font-weight: 800;
            letter-spacing: -0.03em;
        }

        .agent-profile-page .ap-count-badge {
            border-radius: 999px;
            background: #E5E7EB;
            padding: 0.38rem 0.58rem;
            color: #4B5563;
            font-size: 0.68rem;
            font-weight: 800;
        }

        .agent-profile-page .ap-toolbar-actions {
            display: flex;
            align-items: center;
            gap: 0.65rem;
            flex-wrap: wrap;
        }

        .agent-profile-page .ap-all-agents {
            color: #64748B;
            font-size: 0.78rem;
            font-weight: 800;
            text-decoration: none;
        }

        .agent-profile-page .ap-filters {
            display: inline-flex;
            border: 1px solid #E5E7EB;
            border-radius: 999px;
            background: #FFFFFF;
            padding: 3px;
        }

        .agent-profile-page .ap-filter {
            min-height: 36px;
            display: inline-flex;
            align-items: center;
            border: 0;
            border-radius: 999px;
            background: transparent;
            color: #64748B;
            padding-inline: 12px;
            font-size: 0.72rem;
            font-weight: 800;
        }

        .agent-profile-page .ap-filter.is-active {
            background: #111827;
            color: #FFFFFF;
        }

        .agent-profile-page .ap-property-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 18px;
        }

        .agent-profile-page .ap-property-grid > article {
            height: 100%;
        }

        .agent-profile-page .ap-empty {
            border: 1px solid #E5E7EB;
            border-radius: 16px;
            background: #FFFFFF;
            padding: 56px 20px;
            text-align: center;
        }

        .agent-profile-page .ap-empty h2 {
            margin: 0;
            color: #111827;
            font-size: 1.15rem;
            font-weight: 800;
        }

        .agent-profile-page .ap-empty p {
            margin: 8px 0 0;
            color: #6B7280;
            font-size: 0.86rem;
        }

        @media (max-width: 980px) {
            .agent-profile-page .ap-property-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        @media (max-width: 640px) {
            .agent-profile-page .ap-hero-inner {
                padding: 44px 16px;
            }

            .agent-profile-page .ap-profile-row {
                grid-template-columns: 88px minmax(0, 1fr);
                gap: 16px;
            }

            .agent-profile-page .ap-avatar {
                width: 88px;
                height: 88px;
                font-size: 1.2rem;
            }

            .agent-profile-page .ap-name {
                font-size: 1.75rem;
            }

            .agent-profile-page .ap-listings {
                padding: 44px 16px 60px;
            }

            .agent-profile-page .ap-listing-toolbar {
                align-items: flex-start;
                flex-direction: column;
            }

            .agent-profile-page .ap-property-grid {
                grid-template-columns: 1fr;
            }

            .agent-profile-page .ap-toolbar-actions {
                width: 100%;
                justify-content: space-between;
            }
        }
    </style>

    <main class="agent-profile-page">
        <section class="ap-hero">
            <div class="ap-hero-inner">
                <div class="ap-profile-row">
                    @if ($profileImage)
                        <img
                            src="{{ route('public.agents.images.show', [
                                'agent' => $agent->id,
                                'media' => $profileImage->id,
                            ]) }}"
                            alt=""
                            aria-hidden="true"
                            class="ap-avatar"
                        >
                    @else
                        <div class="ap-avatar" aria-label="{{ $agent->name }}">
                            {{ $initials ?: 'A' }}
                        </div>
                    @endif
                    <div>
                        <p class="ap-kicker">ESTATE LUXE SENIOR AGENT</p>
                        <h1 class="ap-name">{{ $agent->name }}</h1>
                        <p class="ap-specialty">Specializing in Luxury Residential &amp; Commercial Properties</p>

                        <div class="ap-stats">
                            <span><span class="ap-stat-star">★</span> Verified Advisor</span>
                            <span>{{ $activePropertyCount }} Active {{ \Illuminate\Support\Str::plural('Listing', $activePropertyCount) }}</span>
                        </div>

                        @if ($isCustomer)
                            @php
                                $phoneDigits = preg_replace('/[^0-9]/', '', (string) ($agent->phone ?? ''));
                                $hasValidWhatsAppNumber = strlen((string) $phoneDigits) >= 7;
                                $maskedPhone = preg_replace(
                                    '/\d(?=(?:\D*\d){0,3}\D*$)/',
                                    '*',
                                    (string) $agent->phone
                                );
                            @endphp
                            <div class="ap-contact-pills">
                                @if ($agent->email)
                                    <a href="mailto:{{ $agent->email }}" class="ap-pill">
                                        {{ $agent->email }}
                                    </a>
                                @endif
                                @if ($agent->phone)
                                    <a href="tel:{{ preg_replace('/[\s().-]/', '', $agent->phone) }}" class="ap-pill">
                                        {{ $maskedPhone }}
                                    </a>
                                @endif
                                @if ($hasValidWhatsAppNumber)
                                    <a href="https://wa.me/{{ $phoneDigits }}" target="_blank" rel="noopener noreferrer" class="ap-pill">
                                        WhatsApp
                                    </a>
                                @endif
                                <span class="ap-pill ap-verified-pill">✓ Verified Advisor</span>
                            </div>
                        @elseif ($isGuest)
                            <div class="ap-contact-pills">
                                <a href="{{ route('login') }}" class="ap-pill">Log in for Agent contact details</a>
                                <span class="ap-pill ap-verified-pill">✓ Verified Advisor</span>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </section>

        <section class="ap-listings">
            <div class="ap-listing-toolbar">
                <div>
                    <p class="ap-kicker-small">ASSIGNED LISTINGS</p>
                    <div class="ap-listing-heading-row">
                        <h2 class="ap-listing-title">Properties by {{ $agent->name }}</h2>
                        <span class="ap-count-badge">{{ $activePropertyCount }} Active {{ \Illuminate\Support\Str::plural('Property', $activePropertyCount) }}</span>
                    </div>
                </div>

                <div class="ap-toolbar-actions">
                    <a href="{{ route('agents.index') }}" class="ap-all-agents">← All Agents</a>
                    <div class="ap-filters" aria-label="Listing type filter">
                        <button type="button" class="ap-filter is-active" data-purpose-filter="all">All</button>
                        <button type="button" class="ap-filter" data-purpose-filter="rent">For Rent</button>
                        <button type="button" class="ap-filter" data-purpose-filter="sale">For Sale</button>
                    </div>
                </div>
            </div>

            @if ($properties->isEmpty())
                <div class="ap-empty">
                    <h2>No active properties assigned</h2>
                    <p>This Agent has no currently approved, available properties.</p>
                </div>
            @else
                <div class="ap-property-grid" id="ap-property-grid">
                    @foreach ($properties as $property)
                        @php
                            $propertyPurposes = collect($property['listings'] ?? [])
                                ->pluck('purpose')
                                ->map(fn ($purpose): string => strtolower((string) $purpose))
                                ->unique()
                                ->implode(',');
                        @endphp
                        <div data-property-purpose="{{ $propertyPurposes }}">
                            <x-property-card
                                :title="$property['title']"
                                :location="$property['location']"
                                :category="$property['category']"
                                :image="$property['image']"
                                :images="$property['images']"
                                :bedrooms="$property['bedrooms']"
                                :bathrooms="$property['bathrooms']"
                                :garage-spaces="$property['garage_spaces']"
                                :land-area="$property['land_area']"
                                :land-area-unit="$property['land_area_unit']"
                                :floor-area="$property['floor_area']"
                                :floor-area-unit="$property['floor_area_unit']"
                                :listings="$property['listings']"
                                :favorite-url="$property['favorite_url']"
                                :unfavorite-url="$property['unfavorite_url']"
                                :is-favorite="$property['is_favorite']"
                                :favorite-login-url="$isGuest ? route('login') : null"
                                :view-url="route('role.properties.show', ['roleSlug' => 'customer', 'property' => $property['id']])"
                            />
                        </div>
                    @endforeach
                </div>

                <div class="mt-8">
                    {{ $properties->links() }}
                </div>
            @endif
        </section>
    </main>

    <script>
        (() => {
            const filterButtons = Array.from(document.querySelectorAll('[data-purpose-filter]'));
            const propertyItems = Array.from(document.querySelectorAll('[data-property-purpose]'));

            filterButtons.forEach((button) => {
                button.addEventListener('click', () => {
                    const purpose = button.dataset.purposeFilter;

                    filterButtons.forEach((candidate) => {
                        candidate.classList.toggle('is-active', candidate === button);
                    });

                    propertyItems.forEach((item) => {
                        const purposes = (item.dataset.propertyPurpose || '').split(',').filter(Boolean);
                        item.hidden = purpose !== 'all' && !purposes.includes(purpose);
                    });
                });
            });
        })();
    </script>
@endsection

@section('public-footer')
    <x-network-footer :agency-setting="$agencySetting" />
@endsection
