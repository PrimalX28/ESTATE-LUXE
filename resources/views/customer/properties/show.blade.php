@extends('layouts.app')

@section('title', $property['title'])
@section('description', $property['category'].' · '.$property['location'])

@push('head')
    <style>
        .customer-property {
            --el-navy: #0F172A;
            --el-ink: #1E293B;
            --el-accent: #B49155;
            --el-text: #334155;
            --el-muted: #64748B;
            --el-line: #E2E8F0;
            font-family: "Inter", system-ui, -apple-system, "Segoe UI", sans-serif;
            color: var(--el-text);
            display: grid;
            gap: 1.5rem;
        }

        .customer-property h2,
        .customer-property h3 {
            font-family: "Plus Jakarta Sans", system-ui, -apple-system, "Segoe UI", sans-serif;
        }

        .customer-property .cpd-back {
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            width: fit-content;
            font-size: 0.8rem;
            font-weight: 600;
            letter-spacing: 0.06em;
            text-transform: uppercase;
            color: var(--el-muted);
            text-decoration: none;
        }

        .customer-property .cpd-back:hover {
            color: var(--el-accent);
        }

        .customer-property .cpd-hero {
            display: grid;
            grid-template-columns: minmax(0, 0.9fr) minmax(0, 1.1fr);
            gap: 0;
            overflow: hidden;
            border-radius: 1.25rem;
            border: 1px solid var(--el-line);
            background: #FFFFFF;
            box-shadow: 0 24px 60px -46px rgba(15, 23, 42, 0.5);
        }

        .customer-property .cpd-visual {
            position: relative;
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 20rem;
            background:
                radial-gradient(circle at 28% 22%, rgba(180, 145, 85, 0.24), transparent 55%),
                linear-gradient(135deg, #0F172A 0%, #1E293B 100%);
            color: rgba(248, 249, 250, 0.72);
        }

        .customer-property .cpd-visual::before,
        .customer-property .cpd-visual::after {
            content: "";
            position: absolute;
            border: 1px solid rgba(180, 145, 85, 0.26);
            border-radius: 1rem;
            pointer-events: none;
        }

        .customer-property .cpd-visual::before {
            inset: 1.25rem;
        }

        .customer-property .cpd-visual::after {
            inset: 2.5rem;
            border-color: rgba(248, 249, 250, 0.08);
        }

        .customer-property .cpd-hero-image {
            position: absolute;
            inset: 0;
            display: block;
            width: 100%;
            height: 100%;
            min-height: 20rem;
            object-fit: cover;
        }

        .customer-property .cpd-gallery-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(min(100%, 16rem), 1fr));
            gap: 0.75rem;
        }

        .customer-property .cpd-gallery-item {
            aspect-ratio: 16 / 10;
            margin: 0;
            overflow: hidden;
            border-radius: 0.75rem;
            border: 1px solid var(--el-line);
            background: #F8F9FA;
        }

        .customer-property .cpd-gallery-image {
            display: block;
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .customer-property .cpd-summary {
            display: flex;
            flex-direction: column;
            justify-content: center;
            gap: 0.7rem;
            padding: clamp(1.6rem, 3.5vw, 2.6rem);
        }

        .customer-property .cpd-eyebrow {
            display: flex;
            align-items: center;
            gap: 0.6rem;
            margin: 0;
            font-size: 0.68rem;
            font-weight: 600;
            letter-spacing: 0.22em;
            text-transform: uppercase;
            color: var(--el-accent);
        }

        .customer-property .cpd-eyebrow-line {
            display: inline-block;
            width: 2rem;
            height: 1px;
            background: var(--el-accent);
        }

        .customer-property .cpd-title {
            margin: 0;
            font-size: clamp(1.7rem, 3vw, 2.35rem);
            line-height: 1.12;
            font-weight: 600;
            letter-spacing: -0.02em;
            color: var(--el-navy);
        }

        .customer-property .cpd-location {
            margin: 0;
            font-size: 0.92rem;
            color: var(--el-muted);
        }

        .customer-property .cpd-badges {
            display: flex;
            flex-wrap: wrap;
            gap: 0.45rem;
            margin-top: 0.2rem;
        }

        .customer-property .cpd-badge {
            display: inline-flex;
            align-items: center;
            padding: 0.32rem 0.7rem;
            border-radius: 999px;
            border: 1px solid var(--el-line);
            background: #F8F9FA;
            font-size: 0.66rem;
            font-weight: 600;
            letter-spacing: 0.12em;
            text-transform: uppercase;
            color: var(--el-muted);
        }

        .customer-property .cpd-badge-accent {
            border-color: rgba(180, 145, 85, 0.45);
            background: rgba(180, 145, 85, 0.12);
            color: #7A5E2E;
        }

        .customer-property .cpd-price {
            margin: 0.4rem 0 0;
            font-size: 1.35rem;
            font-weight: 700;
            color: var(--el-navy);
            font-variant-numeric: tabular-nums;
        }

        .customer-property .cpd-price span {
            font-size: 0.78rem;
            font-weight: 500;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            color: var(--el-muted);
        }

        .customer-property .cpd-listings {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(min(100%, 12rem), 1fr));
            gap: 0.65rem;
            margin-top: 0.2rem;
        }

        .customer-property .cpd-listing {
            padding: 0.75rem;
            border: 1px solid var(--el-line);
            border-radius: 0.75rem;
            background: #F8F9FA;
        }

        .customer-property .cpd-listing .cpd-badges {
            margin-top: 0;
        }

        .customer-property .cpd-listing .cpd-price {
            margin-top: 0.55rem;
            font-size: 1.15rem;
        }

        .customer-property .cpd-columns {
            display: grid;
            grid-template-columns: minmax(0, 1.7fr) minmax(0, 1fr);
            gap: 1.25rem;
            align-items: stretch;
        }

        .customer-property .cpd-panel {
            padding: clamp(1.25rem, 2.5vw, 1.75rem);
            border-radius: 1rem;
            border: 1px solid var(--el-line);
            background: #FFFFFF;
        }

        .customer-property .cpd-panel + .cpd-panel {
            margin-top: 0;
        }

        .customer-property .cpd-heading {
            margin: 0 0 0.85rem;
            font-size: 1.05rem;
            font-weight: 600;
            color: var(--el-navy);
        }

        .customer-property .cpd-copy {
            margin: 0;
            font-size: 0.92rem;
            line-height: 1.75;
            color: var(--el-text);
        }

        .customer-property .cpd-about-copy {
            min-height: 4.5rem;
            color: #475569;
        }

        .customer-property .cpd-facts {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(8.5rem, 1fr));
            gap: 0.75rem;
            margin: 0;
            padding: 0;
            list-style: none;
        }

        .customer-property .cpd-fact {
            padding: 0.85rem 0.95rem;
            border-radius: 0.75rem;
            border: 1px solid var(--el-line);
            background: #F8F9FA;
        }

        .customer-property .cpd-fact-label {
            display: block;
            font-size: 0.64rem;
            font-weight: 600;
            letter-spacing: 0.14em;
            text-transform: uppercase;
            color: var(--el-muted);
        }

        .customer-property .cpd-fact-value {
            display: block;
            margin-top: 0.25rem;
            font-size: 1rem;
            font-weight: 600;
            color: var(--el-navy);
        }

        .customer-property .cpd-divider {
            height: 1px;
            margin: 1.4rem 0;
            background: var(--el-line);
        }

        .customer-property .cpd-features {
            display: flex;
            flex-wrap: wrap;
            gap: 0.45rem;
            margin: 0;
            padding: 0;
            list-style: none;
        }

        .customer-property .cpd-feature {
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            padding: 0.4rem 0.7rem;
            border-radius: 999px;
            border: 1px solid var(--el-line);
            background: #FFFFFF;
            font-size: 0.78rem;
            color: var(--el-text);
        }

        .customer-property .cpd-aside {
            display: flex;
            flex-direction: column;
        }

        .customer-property .cpd-summary-list {
            display: grid;
            gap: 0.7rem;
            margin: 0;
        }

        .customer-property .cpd-summary-row {
            display: flex;
            align-items: baseline;
            justify-content: space-between;
            gap: 1rem;
            padding-bottom: 0.65rem;
            border-bottom: 1px solid var(--el-line);
            font-size: 0.85rem;
        }

        .customer-property .cpd-summary-row:last-child {
            border-bottom: 0;
            padding-bottom: 0;
        }

        .customer-property .cpd-summary-row dt {
            color: var(--el-muted);
        }

        .customer-property .cpd-summary-row dd {
            margin: 0;
            font-weight: 600;
            color: var(--el-navy);
            text-align: right;
        }

        .customer-property .cpd-summary-row-stacked {
            display: block;
        }

        .customer-property .cpd-summary-row-stacked dd {
            margin-top: 0.35rem;
            text-align: left;
            line-height: 1.6;
        }

        .customer-property .cpd-actions {
            display: grid;
            gap: 0.65rem;
            margin-top: auto;
            padding-top: 1.25rem;
        }

        .customer-property .cpd-button {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            width: 100%;
            margin-top: 0;
            padding: 0.75rem 1.1rem;
            border-radius: 0.6rem;
            border: 1px solid var(--el-accent);
            background: var(--el-accent);
            color: #0F172A;
            font-size: 0.84rem;
            font-weight: 600;
            text-decoration: none;
            transition: background-color 160ms ease, border-color 160ms ease;
        }

        .customer-property .cpd-button:hover {
            background: #C7A46A;
            border-color: #C7A46A;
        }

        .customer-property .cpd-secondary-action {
            display: inline-flex;
            min-height: 2.75rem;
            align-items: center;
            justify-content: center;
            color: var(--el-muted);
            font-size: 0.8rem;
            font-weight: 600;
            text-decoration: none;
            transition: color 160ms ease;
        }

        .customer-property .cpd-secondary-action:hover {
            color: var(--el-navy);
            text-decoration: underline;
            text-underline-offset: 0.2rem;
        }

        .customer-property .cpd-inquiry-form {
            display: grid;
            gap: 1rem;
            margin-top: 1.25rem;
        }

        .customer-property .cpd-inquiry-label {
            display: block;
            margin-bottom: 0.4rem;
            font-size: 0.78rem;
            font-weight: 600;
            color: var(--el-navy);
        }

        .customer-property .cpd-inquiry-control {
            display: block;
            width: 100%;
            padding: 0.7rem 0.8rem;
            border: 1px solid var(--el-line);
            border-radius: 0.6rem;
            background: #FFFFFF;
            color: var(--el-ink);
            font: inherit;
            font-size: 0.86rem;
        }

        .customer-property .cpd-inquiry-control:focus {
            outline: 2px solid rgba(180, 145, 85, 0.35);
            border-color: var(--el-accent);
        }

        .customer-property .cpd-inquiry-error {
            margin: 0.35rem 0 0;
            font-size: 0.75rem;
            color: #B91C1C;
        }

        .customer-property .cpd-inquiry-success {
            padding: 0.85rem 1rem;
            border: 1px solid #86EFAC;
            border-radius: 0.75rem;
            background: #F0FDF4;
            color: #166534;
            font-size: 0.85rem;
        }

        @media (max-width: 900px) {
            .customer-property .cpd-hero,
            .customer-property .cpd-columns {
                grid-template-columns: 1fr;
            }

            .customer-property .cpd-aside {
                position: static;
            }
        }
    </style>
@endpush

@section('content')
    @php
        $primaryImage = $property['image'] ?? null;
        $formatAreaUnit = static fn ($unit): string => match ($unit) {
            'sqft' => 'sq ft',
            'sqm' => 'sq m',
            'acre' => 'acre',
            'hectare' => 'hectare',
            default => '',
        };
        $formatAreaNumber = static fn ($value): string => rtrim(rtrim(number_format((float) $value, 2, '.', ','), '0'), '.');
        $galleryImages = collect($property['images'] ?? [])
            ->reject(function (array $image) use ($primaryImage): bool {
                if (! $primaryImage) {
                    return false;
                }

                return (isset($primaryImage['id'], $image['id'])
                        && (int) $image['id'] === (int) $primaryImage['id'])
                    || (! empty($primaryImage['url'])
                        && ($image['url'] ?? null) === $primaryImage['url']);
            })
            ->values();
    @endphp

    <div class="customer-property">
        <a href="{{ route('role.properties.index') }}" class="cpd-back">
            <x-icon name="arrow-left" class="h-4 w-4" />
            Back to the collection
        </a>

        <section class="cpd-hero" aria-labelledby="property-heading">
            <div class="cpd-visual" @if (empty($property['image'])) aria-hidden="true" @endif>
                @if (! empty($property['image']))
                    <img
                        src="{{ $property['image']['url'] }}"
                        alt="{{ $property['image']['alt'] }}"
                        class="cpd-hero-image"
                    >
                @else
                    <x-icon name="house" class="h-12 w-12" />
                @endif
            </div>

            <div class="cpd-summary">
                <p class="cpd-eyebrow">
                    <span class="cpd-eyebrow-line" aria-hidden="true"></span>
                    Available residence
                </p>
                <h2 id="property-heading" class="cpd-title">{{ $property['title'] }}</h2>
                <p class="cpd-location">{{ $property['location'] }}</p>

                <div class="cpd-badges">
                    <span class="cpd-badge">{{ $property['category'] }}</span>
                    <span class="cpd-badge cpd-badge-accent">Available</span>
                </div>

                <div class="cpd-listings" aria-label="Available listings">
                    @forelse ($property['listings'] as $listing)
                        <div class="cpd-listing">
                            <div class="cpd-badges">
                                <span class="cpd-badge cpd-badge-accent">{{ $listing['purpose_label'] }}</span>
                                <span class="cpd-badge">{{ ucfirst(strtolower($listing['listing_status'])) }}</span>
                            </div>
                            <p class="cpd-price">
                                {{ $listing['currency'] }} {{ number_format((float) $listing['price']) }}
                                <span>{{ $listing['purpose'] === 'rent' ? ' / per rental period' : '' }}</span>
                            </p>
                        </div>
                    @empty
                        <p class="cpd-price">Price on request</p>
                    @endforelse
                </div>
            </div>
        </section>

        @if ($galleryImages->isNotEmpty())
            <section class="cpd-panel cpd-gallery" aria-labelledby="gallery-heading">
                <h3 id="gallery-heading" class="cpd-heading">Property gallery</h3>

                <div class="cpd-gallery-grid">
                    @foreach ($galleryImages as $image)
                        <figure class="cpd-gallery-item">
                            <img
                                src="{{ $image['url'] }}"
                                alt="{{ $image['alt'] }}"
                                class="cpd-gallery-image"
                                loading="lazy"
                            >
                        </figure>
                    @endforeach
                </div>
            </section>
        @endif

        <div class="cpd-columns">
            <section class="cpd-panel" aria-labelledby="about-heading">
                <h3 id="about-heading" class="cpd-heading">About this residence</h3>
                <p class="cpd-copy cpd-about-copy">
                    @if (filled($property['description']))
                        {!! nl2br(e($property['description'])) !!}
                    @else
                        A private residence offered through the {{ $agencyName }} collection.
                        Full details are available on request.
                    @endif
                </p>

                <div class="cpd-divider" role="presentation"></div>

                <h3 class="cpd-heading">Key details</h3>
                <ul class="cpd-facts">
                    @if ($property['bedrooms'] !== null)
                        <li class="cpd-fact">
                            <span class="cpd-fact-label">Bedrooms</span>
                            <span class="cpd-fact-value">{{ $property['bedrooms'] }}</span>
                        </li>
                    @endif

                    @if ($property['bathrooms'] !== null)
                        <li class="cpd-fact">
                            <span class="cpd-fact-label">Bathrooms</span>
                            <span class="cpd-fact-value">
                                {{ rtrim(rtrim(number_format((float) $property['bathrooms'], 1), '0'), '.') }}
                            </span>
                        </li>
                    @endif

                    @if ($property['land_area'] !== null)
                        <li class="cpd-fact">
                            <span class="cpd-fact-label">Land Area</span>
                            <span class="cpd-fact-value">
                                {{ $formatAreaNumber($property['land_area']) }}
                                {{ $formatAreaUnit($property['land_area_unit']) }}
                            </span>
                        </li>
                    @endif
                    @if ($property['floor_area'] !== null)
                        <li class="cpd-fact">
                            <span class="cpd-fact-label">Floor Area</span>
                            <span class="cpd-fact-value">
                                {{ $formatAreaNumber($property['floor_area']) }}
                                {{ $formatAreaUnit($property['floor_area_unit']) }}
                            </span>
                        </li>
                    @endif

                    @if ($property['garage_spaces'] !== null)
                        <li class="cpd-fact">
                            <span class="cpd-fact-label">Garage</span>
                            <span class="cpd-fact-value">{{ $property['garage_spaces'] }}</span>
                        </li>
                    @endif
                </ul>

            </section>

            <aside class="cpd-panel cpd-aside" aria-labelledby="glance-heading">
                <h3 id="glance-heading" class="cpd-heading">At a glance</h3>

                <dl class="cpd-summary-list">
                    <div class="cpd-summary-row">
                        <dt>Collection</dt>
                        <dd>{{ $property['category'] }}</dd>
                    </div>
                    <div class="cpd-summary-row">
                        <dt>Availability</dt>
                        <dd>Available</dd>
                    </div>
                    <div class="cpd-summary-row">
                        <dt>Location</dt>
                        <dd>{{ $property['location'] }}</dd>
                    </div>
                    @if (! empty($property['features']))
                        <div class="cpd-summary-row cpd-summary-row-stacked">
                            <dt>Key amenities</dt>
                            <dd>{{ implode(', ', $property['features']) }}</dd>
                        </div>
                    @endif
                </dl>

                <div class="cpd-actions">
                    <a href="#inquiry-heading" class="cpd-button" data-inquiry-subject="Private viewing request">
                        Request a private viewing
                        <x-icon name="arrow-right" class="h-4 w-4" />
                    </a>
                    <a href="#inquiry-heading" class="cpd-secondary-action" data-inquiry-subject="Property inquiry">
                        Inquire / Contact Agent
                    </a>
                    <a href="{{ route('role.properties.index') }}" class="cpd-secondary-action">
                        Browse more residences
                    </a>
                </div>
            </aside>
        </div>

        @if (session('success'))
            <p class="cpd-inquiry-success" role="status">{{ session('success') }}</p>
        @endif

        <section class="cpd-panel" aria-labelledby="inquiry-heading">
            <h3 id="inquiry-heading" class="cpd-heading">Ask About This Residence</h3>
            <p class="cpd-copy">Send a message to our team about this property.</p>

            <form
                id="property-inquiry-form"
                method="POST"
                data-recaptcha-action="customer_inquiry"
                action="{{ route('role.properties.inquiries.store', [
                    'roleSlug' => request()->route('roleSlug'),
                    'property' => $property['id'],
                ]) }}"
                class="cpd-inquiry-form"
            >
                @csrf
                <input type="hidden" name="recaptcha_token" value="">

                <div>
                    <label for="inquiry-property-listing" class="cpd-inquiry-label">Interested listing</label>
                    <select
                        id="inquiry-property-listing"
                        name="property_listing_id"
                        required
                        class="cpd-inquiry-control"
                        @error('property_listing_id') aria-invalid="true" aria-describedby="inquiry-property-listing-error" @enderror
                    >
                        <option value="">Select Sale or Rental</option>
                        @foreach ($property['listings'] as $listing)
                            <option
                                value="{{ $listing['id'] }}"
                                @selected((string) old('property_listing_id') === (string) $listing['id'])
                            >
                                {{ $listing['purpose_label'] }} — {{ $listing['currency'] }}
                                {{ number_format((float) $listing['price']) }}
                                {{ $listing['purpose'] === 'rent' ? ' / per rental period' : '' }}
                            </option>
                        @endforeach
                    </select>
                    @error('property_listing_id')
                        <p id="inquiry-property-listing-error" class="cpd-inquiry-error">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="inquiry-subject" class="cpd-inquiry-label">Subject <span>(optional)</span></label>
                    <input
                        id="inquiry-subject"
                        name="subject"
                        type="text"
                        maxlength="255"
                        value="{{ old('subject') }}"
                        class="cpd-inquiry-control"
                        @error('subject') aria-invalid="true" aria-describedby="inquiry-subject-error" @enderror
                    >
                    @error('subject')
                        <p id="inquiry-subject-error" class="cpd-inquiry-error">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="inquiry-message" class="cpd-inquiry-label">Message</label>
                    <textarea
                        id="inquiry-message"
                        name="message"
                        rows="5"
                        maxlength="5000"
                        required
                        class="cpd-inquiry-control"
                        @error('message') aria-invalid="true" aria-describedby="inquiry-message-error" @enderror
                    >{{ old('message') }}</textarea>
                    @error('message')
                        <p id="inquiry-message-error" class="cpd-inquiry-error">{{ $message }}</p>
                    @enderror
                </div>

                @error('recaptcha_token')
                    <p class="cpd-inquiry-error" role="alert">{{ $message }}</p>
                @enderror

                <button type="submit" class="cpd-button">Send Inquiry</button>
            </form>
        </section>
    </div>
@endsection

@section('scripts')
    <script>
        document.querySelectorAll('[data-inquiry-subject]').forEach((link) => {
            link.addEventListener('click', () => {
                const subject = document.getElementById('inquiry-subject');

                if (subject && !subject.value) {
                    subject.value = link.dataset.inquirySubject || '';
                }
            });
        });
    </script>
@endsection
