@props([
    'title' => null,
    'location' => null,
    'category' => null,
    'image' => null,
    'featured' => false,
    'bedrooms' => null,
    'bathrooms' => null,
    'garageSpaces' => null,
    'landArea' => null,
    'landAreaUnit' => null,
    'floorArea' => null,
    'floorAreaUnit' => null,
    'price' => null,
    'currency' => null,
    'purpose' => null,
    'purposeLabel' => null,
    'listings' => [],
    'viewUrl' => null,
])

@php
    /*
     * Normalized component contract:
     * - title, location, category, and viewUrl may be strings or null.
     * - image may be null, a URL string, or an array with url/alt keys.
     * - bedrooms, bathrooms, garageSpaces, landArea, and floorArea may be numbers or null.
     * - landAreaUnit/floorAreaUnit are separate units and are never inferred.
     * - listings is an array of { purpose, purpose_label?, price?, currency? } entries.
     *   It supports Homepage properties with multiple Sale/Rent listings.
     * - For Customer Catalog, pass one listing through listings or the convenience
     *   purpose/purposeLabel/price/currency props.
     *
     * The component intentionally performs no database or route work.
     */

    $normalizedListings = collect($listings)
        ->filter(fn ($listing): bool => is_array($listing))
        ->map(function (array $listing): array {
            $listingPurpose = isset($listing['purpose']) ? strtolower((string) $listing['purpose']) : '';

            return [
                'purpose' => $listingPurpose !== '' ? $listingPurpose : null,
                'purpose_label' => isset($listing['purpose_label']) && $listing['purpose_label'] !== ''
                    ? (string) $listing['purpose_label']
                    : (isset($listing['purpose_label']) ? null : null),
                'price' => array_key_exists('price', $listing) ? $listing['price'] : null,
                'currency' => isset($listing['currency']) && $listing['currency'] !== ''
                    ? (string) $listing['currency']
                    : null,
            ];
        })
        ->filter(fn (array $listing): bool =>
            $listing['purpose'] !== null
            || $listing['price'] !== null
            || $listing['currency'] !== null
        )
        ->values();

    if ($normalizedListings->isEmpty() && ($price !== null || $currency !== null || $purpose !== null)) {
        $normalizedListings = collect([[
            'purpose' => is_string($purpose) && trim($purpose) !== '' ? strtolower(trim($purpose)) : null,
            'purpose_label' => is_string($purposeLabel) && trim($purposeLabel) !== ''
                ? trim($purposeLabel)
                : null,
            'price' => $price,
            'currency' => is_string($currency) && trim($currency) !== '' ? trim($currency) : null,
        ]])->filter(fn (array $listing): bool =>
            $listing['purpose'] !== null
            || $listing['price'] !== null
            || $listing['currency'] !== null
        );
    }

    $formatNumber = static function ($value, int $maximumDecimals = 2): ?string {
        if ($value === null || $value === '') {
            return null;
        }

        $formatted = number_format((float) $value, $maximumDecimals, '.', ',');

        return rtrim(rtrim($formatted, '0'), '.') ?: '0';
    };

    $formatAreaUnit = static fn ($unit): string => match ($unit) {
        'sqft' => 'sq ft',
        'sqm' => 'sq m',
        'acre' => 'acre',
        'hectare' => 'hectare',
        default => is_string($unit) && trim($unit) !== '' ? trim($unit) : '',
    };

    $imageUrl = is_array($image)
        ? ($image['url'] ?? null)
        : (is_string($image) && trim($image) !== '' ? $image : null);
    $imageAlt = is_array($image)
        ? ($image['alt'] ?? $title ?? 'Property')
        : ($title ?? 'Property');
@endphp

<article {{ $attributes->merge(['class' => 'estate-property-card group']) }}>
    <div class="estate-property-card__image relative overflow-hidden" data-image-frame>
        @if ($featured)
            <span class="estate-property-card__featured" aria-label="Featured property">
                Featured
            </span>
        @endif

        @if ($imageUrl)
            <img
                src="{{ $imageUrl }}"
                alt="{{ $imageAlt }}"
                loading="lazy"
                decoding="async"
                data-property-image
                class="estate-property-card__photo"
                onerror="this.hidden=true; this.nextElementSibling.hidden=false;"
            >
            <div data-image-fallback hidden class="estate-property-card__fallback" role="status" aria-label="{{ $title ? $title.' image unavailable' : 'Property image unavailable' }}">
                <svg class="h-10 w-10" viewBox="0 0 64 64" fill="none" stroke="currentColor" stroke-width="1.4" aria-hidden="true">
                    <path d="M8 54h48M13 54V24l19-14 19 14v30M24 54V39h16v15M20 29h.01M32 29h.01M44 29h.01"/>
                </svg>
                <span>Property image unavailable</span>
            </div>
        @else
            <div data-image-fallback class="estate-property-card__fallback" role="img" aria-label="{{ $title ? $title.' image unavailable' : 'Property image unavailable' }}">
                <svg class="h-10 w-10" viewBox="0 0 64 64" fill="none" stroke="currentColor" stroke-width="1.4" aria-hidden="true">
                    <path d="M8 54h48M13 54V24l19-14 19 14v30M24 54V39h16v15M20 29h.01M32 29h.01M44 29h.01"/>
                </svg>
                <span>No image available</span>
            </div>
        @endif

        @if ($normalizedListings->isNotEmpty())
            <div class="estate-property-card__badges" aria-label="Listing types">
                @foreach ($normalizedListings as $listing)
                    @php
                        $listingPurpose = $listing['purpose'];
                        $listingLabel = $listing['purpose_label'];

                        if ($listingLabel === null && $listingPurpose === 'sale') {
                            $listingLabel = 'Sale';
                        } elseif ($listingLabel === null && $listingPurpose === 'rent') {
                            $listingLabel = 'Rent';
                        }
                    @endphp

                    @if ($listingLabel)
                        <span class="estate-property-card__listing-badge">
                            {{ $listingLabel }}
                        </span>
                    @endif
                @endforeach
            </div>
        @endif
    </div>

    <div class="estate-property-card__body">
        <div class="estate-property-card__heading">
            @if ($category)
                <p class="estate-property-card__category">{{ $category }}</p>
            @endif

            @if ($title)
                <h2 class="estate-property-card__title">
                    @if ($viewUrl)
                        <a href="{{ $viewUrl }}">{{ $title }}</a>
                    @else
                        {{ $title }}
                    @endif
                </h2>
            @endif

            @if ($location)
                <p class="estate-property-card__location">
                    <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M20 10c0 5.5-8 11-8 11S4 15.5 4 10a8 8 0 1 1 16 0Z"/>
                        <circle cx="12" cy="10" r="2.5"/>
                    </svg>
                    <span>{{ $location }}</span>
                </p>
            @endif
        </div>

        @if ($normalizedListings->isNotEmpty())
            <div class="estate-property-card__prices">
                @foreach ($normalizedListings as $listing)
                    @php
                        $listingPrice = $formatNumber($listing['price'], 2);
                        $listingPurpose = $listing['purpose'];
                        $listingPurposeLabel = $listing['purpose_label'];

                        if ($listingPurposeLabel === null && $listingPurpose === 'sale') {
                            $listingPurposeLabel = 'For sale';
                        } elseif ($listingPurposeLabel === null && $listingPurpose === 'rent') {
                            $listingPurposeLabel = 'For rent';
                        }
                    @endphp

                    <div class="estate-property-card__price-row" data-listing-purpose="{{ $listingPurpose }}">
                        @if ($listingPurposeLabel)
                            <span class="estate-property-card__price-purpose">{{ $listingPurposeLabel }}</span>
                        @endif
                        <p class="estate-property-card__price">
                            @if ($listingPrice !== null)
                                @if ($listing['currency'])
                                    {{ $listing['currency'] }}
                                @endif
                                {{ $listingPrice }}
                            @else
                                Price on request
                            @endif
                        </p>
                    </div>
                @endforeach
            </div>
        @elseif ($price !== null)
            <div class="estate-property-card__prices">
                <p class="estate-property-card__price">
                    @if ($currency){{ $currency }} @endif
                    {{ $formatNumber($price, 2) }}
                </p>
            </div>
        @endif

        @php
            $bedroomValue = $formatNumber($bedrooms, 0);
            $bathroomValue = $formatNumber($bathrooms, 1);
            $garageValue = $formatNumber($garageSpaces, 0);
            $landAreaValue = $formatNumber($landArea, 2);
            $floorAreaValue = $formatNumber($floorArea, 2);
        @endphp

        @if ($bedroomValue !== null || $bathroomValue !== null || $garageValue !== null || $landAreaValue !== null || $floorAreaValue !== null)
            <dl class="estate-property-card__facts">
                @if ($bedroomValue !== null)
                    <div>
                        <dt>Bedrooms</dt>
                        <dd>{{ $bedroomValue }}</dd>
                    </div>
                @endif
                @if ($bathroomValue !== null)
                    <div>
                        <dt>Bathrooms</dt>
                        <dd>{{ $bathroomValue }}</dd>
                    </div>
                @endif
                @if ($garageValue !== null)
                    <div>
                        <dt>Parking</dt>
                        <dd>{{ $garageValue }}</dd>
                    </div>
                @endif
                @if ($landAreaValue !== null)
                    <div class="estate-property-card__fact-wide">
                        <dt>Land Area</dt>
                        <dd>
                            {{ $landAreaValue }}
                            @if ($formatAreaUnit($landAreaUnit)) {{ $formatAreaUnit($landAreaUnit) }} @endif
                        </dd>
                    </div>
                @endif
                @if ($floorAreaValue !== null)
                    <div class="estate-property-card__fact-wide">
                        <dt>Floor Area</dt>
                        <dd>
                            {{ $floorAreaValue }}
                            @if ($formatAreaUnit($floorAreaUnit)) {{ $formatAreaUnit($floorAreaUnit) }} @endif
                        </dd>
                    </div>
                @endif
            </dl>
        @endif

        @if ($viewUrl)
            <div class="estate-property-card__footer">
                <a href="{{ $viewUrl }}" class="estate-property-card__action">
                    <span>View Details</span>
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M5 12h14M12 5l7 7-7 7"/>
                    </svg>
                </a>
            </div>
        @endif
    </div>
</article>

<style>
    .estate-property-card {
        display: flex;
        min-width: 0;
        height: 100%;
        flex-direction: column;
        overflow: hidden;
        border: 1px solid #E2E8F0;
        border-radius: 1rem;
        background: #FFFFFF;
        box-shadow: 0 12px 32px rgba(15, 23, 42, 0.055);
        transition: border-color 180ms ease, box-shadow 180ms ease, transform 180ms ease;
    }

    .estate-property-card:hover {
        border-color: rgba(180, 145, 85, 0.75);
        box-shadow: 0 18px 42px rgba(15, 23, 42, 0.10);
        transform: translateY(-2px);
    }

    .estate-property-card:focus-within {
        border-color: #B49155;
        box-shadow: 0 0 0 3px rgba(180, 145, 85, 0.16), 0 18px 42px rgba(15, 23, 42, 0.10);
    }

    .estate-property-card__image {
        aspect-ratio: 16 / 10;
        width: 100%;
        flex-shrink: 0;
        background: #F1F5F9;
    }

    .estate-property-card__photo {
        width: 100%;
        height: 100%;
        display: block;
        object-fit: cover;
        transition: transform 500ms cubic-bezier(0.22, 1, 0.36, 1);
    }

    .estate-property-card:hover .estate-property-card__photo {
        transform: scale(1.025);
    }

    .estate-property-card__fallback {
        width: 100%;
        height: 100%;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: 0.65rem;
        background: linear-gradient(135deg, #F8F9FA 0%, #E8EDF3 100%);
        color: #64748B;
        font-size: 0.68rem;
        font-weight: 700;
        letter-spacing: 0.12em;
        text-transform: uppercase;
    }

    .estate-property-card__featured {
        position: absolute;
        z-index: 20;
        left: 0.75rem;
        top: 0.75rem;
        border-radius: 9999px;
        background: #B49155;
        padding: 0.45rem 0.7rem;
        color: #FFFFFF;
        font-size: 0.65rem;
        font-weight: 700;
        letter-spacing: 0.12em;
        line-height: 1;
        text-transform: uppercase;
        box-shadow: 0 6px 18px rgba(15, 23, 42, 0.16);
    }

    .estate-property-card__badges {
        position: absolute;
        z-index: 10;
        right: 0.75rem;
        bottom: 0.75rem;
        display: flex;
        max-width: calc(100% - 1.5rem);
        flex-wrap: wrap;
        justify-content: flex-end;
        gap: 0.4rem;
    }

    .estate-property-card__listing-badge {
        border: 1px solid rgba(255, 255, 255, 0.7);
        border-radius: 9999px;
        background: #0F172A;
        padding: 0.38rem 0.62rem;
        color: #FFFFFF;
        font-size: 0.62rem;
        font-weight: 700;
        letter-spacing: 0.11em;
        line-height: 1;
        text-transform: uppercase;
        box-shadow: 0 5px 16px rgba(15, 23, 42, 0.18);
    }

    .estate-property-card__body {
        display: flex;
        min-width: 0;
        flex: 1;
        flex-direction: column;
        padding: 1.25rem;
    }

    .estate-property-card__heading {
        min-width: 0;
    }

    .estate-property-card__category {
        margin: 0 0 0.45rem;
        color: #B49155;
        font-size: 0.66rem;
        font-weight: 700;
        letter-spacing: 0.14em;
        text-transform: uppercase;
    }

    .estate-property-card__title {
        margin: 0;
        overflow-wrap: anywhere;
        color: #0F172A;
        font-family: "Plus Jakarta Sans", Inter, system-ui, sans-serif;
        font-size: clamp(1.05rem, 2vw, 1.25rem);
        font-weight: 700;
        line-height: 1.35;
    }

    .estate-property-card__title a {
        color: inherit;
        text-decoration: none;
    }

    .estate-property-card__title a:hover {
        color: #7A5E27;
    }

    .estate-property-card__title a:focus-visible,
    .estate-property-card__action:focus-visible {
        border-radius: 0.25rem;
        outline: 3px solid rgba(180, 145, 85, 0.28);
        outline-offset: 3px;
    }

    .estate-property-card__location {
        display: flex;
        min-width: 0;
        align-items: center;
        gap: 0.4rem;
        margin: 0.55rem 0 0;
        color: #64748B;
        font-size: 0.78rem;
        line-height: 1.5;
    }

    .estate-property-card__location span {
        min-width: 0;
        overflow-wrap: anywhere;
    }

    .estate-property-card__prices {
        display: grid;
        gap: 0.45rem;
        margin-top: 1rem;
    }

    .estate-property-card__price-row {
        display: flex;
        min-width: 0;
        flex-wrap: wrap;
        align-items: baseline;
        gap: 0.5rem;
    }

    .estate-property-card__price-purpose {
        color: #64748B;
        font-size: 0.65rem;
        font-weight: 700;
        letter-spacing: 0.09em;
        text-transform: uppercase;
    }

    .estate-property-card__price {
        margin: 0;
        overflow-wrap: anywhere;
        color: #7A5E27;
        font-family: "Plus Jakarta Sans", Inter, system-ui, sans-serif;
        font-size: clamp(1.15rem, 2.5vw, 1.4rem);
        font-weight: 700;
        letter-spacing: -0.02em;
        line-height: 1.2;
        font-variant-numeric: tabular-nums;
    }

    .estate-property-card__facts {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 0.75rem;
        margin: 1.1rem 0 0;
        padding-top: 1rem;
        border-top: 1px solid #E2E8F0;
    }

    .estate-property-card__facts > div {
        min-width: 0;
    }

    .estate-property-card__facts dt {
        margin: 0 0 0.25rem;
        color: #64748B;
        font-size: 0.62rem;
        font-weight: 700;
        letter-spacing: 0.08em;
        text-transform: uppercase;
    }

    .estate-property-card__facts dd {
        margin: 0;
        overflow-wrap: anywhere;
        color: #0F172A;
        font-size: 0.78rem;
        font-weight: 700;
        font-variant-numeric: tabular-nums;
    }

    .estate-property-card__fact-wide {
        grid-column: span 1;
    }

    .estate-property-card__footer {
        display: flex;
        margin-top: auto;
        padding-top: 1.1rem;
    }

    .estate-property-card__action {
        display: inline-flex;
        width: 100%;
        min-height: 44px;
        align-items: center;
        justify-content: center;
        gap: 0.55rem;
        border: 1px solid #0F172A;
        border-radius: 0.65rem;
        background: #0F172A;
        color: #FFFFFF;
        font-size: 0.72rem;
        font-weight: 700;
        letter-spacing: 0.1em;
        text-decoration: none;
        text-transform: uppercase;
        transition: border-color 180ms ease, background-color 180ms ease, color 180ms ease;
    }

    .estate-property-card__action:hover {
        border-color: #B49155;
        background: #FFFFFF;
        color: #7A5E27;
    }

    @media (max-width: 640px) {
        .estate-property-card__facts {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }

        .estate-property-card__body {
            padding: 1rem;
        }
    }

    @media (prefers-reduced-motion: reduce) {
        .estate-property-card,
        .estate-property-card__photo {
            transition: none;
        }
    }
</style>
