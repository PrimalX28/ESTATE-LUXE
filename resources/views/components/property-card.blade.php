@props([
    'title' => null,
    'location' => null,
    'category' => null,
    'image' => null,
    'images' => [],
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
    'favoriteUrl' => null,
    'unfavoriteUrl' => null,
    'isFavorite' => false,
    'favoriteLoginUrl' => null,
    'statusLabel' => null,
    'savedAt' => null,
])

@php
    /*
     * Normalized component contract:
     * - title, location, category, and viewUrl may be strings or null.
     * - image may be null, a URL string, or an array with url/alt keys.
     * - images is an array of URL strings or image arrays; image is kept first.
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

    $normalizeImage = static function ($candidate) use ($title): ?array {
        if (is_string($candidate) && trim($candidate) !== '') {
            return [
                'url' => trim($candidate),
                'alt' => $title ?: 'Property',
                'is_primary' => false,
            ];
        }

        if (! is_array($candidate) || ! is_string($candidate['url'] ?? null) || trim($candidate['url']) === '') {
            return null;
        }

        return [
            'url' => trim($candidate['url']),
            'alt' => is_string($candidate['alt'] ?? null) && trim($candidate['alt']) !== ''
                ? trim($candidate['alt'])
                : ($title ?: 'Property'),
            'is_primary' => (bool) ($candidate['is_primary'] ?? false),
        ];
    };

    $primaryImage = $normalizeImage($image);
    $normalizedImages = collect($images)
        ->map($normalizeImage)
        ->filter()
        ->unique('url')
        ->values();

    if ($primaryImage !== null) {
        $normalizedImages = $normalizedImages
            ->reject(fn (array $candidate): bool => $candidate['url'] === $primaryImage['url'])
            ->prepend($primaryImage)
            ->values();
    } elseif ($normalizedImages->isNotEmpty()) {
        $primaryImage = $normalizedImages->firstWhere('is_primary', true) ?? $normalizedImages->first();
        $normalizedImages = $normalizedImages
            ->reject(fn (array $candidate): bool => $candidate['url'] === $primaryImage['url'])
            ->prepend($primaryImage)
            ->values();
    }

@endphp

<article {{ $attributes->merge(['class' => 'estate-property-card group']) }}>
    <div class="estate-property-card__image relative overflow-hidden" data-image-frame data-property-gallery data-active-index="0">
        @if ($featured)
            <span class="estate-property-card__featured" aria-label="Featured property">
                Featured
            </span>
        @endif

        @forelse ($normalizedImages as $index => $propertyImage)
            <img
                src="{{ $propertyImage['url'] }}"
                alt="{{ $propertyImage['alt'] }}"
                loading="lazy"
                decoding="async"
                data-property-gallery-image
                data-gallery-index="{{ $index }}"
                class="estate-property-card__photo"
                @if ($index > 0) hidden @endif
            >
        @empty
            <div data-image-fallback class="estate-property-card__fallback" role="img" aria-label="{{ $title ? $title.' image unavailable' : 'Property image unavailable' }}">
                <svg class="h-10 w-10" viewBox="0 0 64 64" fill="none" stroke="currentColor" stroke-width="1.4" aria-hidden="true">
                    <path d="M8 54h48M13 54V24l19-14 19 14v30M24 54V39h16v15M20 29h.01M32 29h.01M44 29h.01"/>
                </svg>
                <span>Property image unavailable</span>
            </div>
        @endforelse

        @if ($normalizedImages->isNotEmpty())
            <div data-image-fallback hidden class="estate-property-card__fallback" role="img" aria-label="{{ $title ? $title.' image unavailable' : 'Property image unavailable' }}">
                <svg class="h-10 w-10" viewBox="0 0 64 64" fill="none" stroke="currentColor" stroke-width="1.4" aria-hidden="true">
                    <path d="M8 54h48M13 54V24l19-14 19 14v30M24 54V39h16v15M20 29h.01M32 29h.01M44 29h.01"/>
                </svg>
                <span>No image available</span>
            </div>
        @endif

        @if ($normalizedImages->count() > 1)
            <div class="estate-property-card__gallery-controls" role="group" aria-label="Browse {{ $title ?: 'property' }} photos">
                <button type="button" class="estate-property-card__gallery-arrow estate-property-card__gallery-arrow--previous" data-property-gallery-step="-1" aria-label="Previous image for {{ $title ?: 'property' }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="m15 18-6-6 6-6"/>
                    </svg>
                </button>
                <button type="button" class="estate-property-card__gallery-arrow estate-property-card__gallery-arrow--next" data-property-gallery-step="1" aria-label="Next image for {{ $title ?: 'property' }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="m9 18 6-6-6-6"/>
                    </svg>
                </button>
                <div class="estate-property-card__gallery-dots" role="group" aria-label="Choose a photo of {{ $title ?: 'property' }}">
                    @foreach ($normalizedImages as $index => $propertyImage)
                        <button
                            type="button"
                            class="estate-property-card__gallery-dot"
                            data-property-gallery-dot="{{ $index }}"
                            aria-label="Show image {{ $index + 1 }} of {{ $normalizedImages->count() }}"
                            aria-current="{{ $index === 0 ? 'true' : 'false' }}"
                        ></button>
                    @endforeach
                </div>
            </div>
        @endif

        @if ($normalizedListings->isNotEmpty() || $statusLabel)
            <div class="estate-property-card__badges" aria-label="Property status and listing types">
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
                @if (is_string($statusLabel) && trim($statusLabel) !== '')
                    <span class="estate-property-card__listing-badge">{{ $statusLabel }}</span>
                @endif
            </div>
        @endif
    </div>

    <div class="estate-property-card__body">
        <div class="estate-property-card__heading">
            @if ($category)
                <p class="estate-property-card__category">{{ $category }}</p>
            @endif

            @if ($title)
                <div class="estate-property-card__title-row">
                    <h2 class="estate-property-card__title">
                        {{ $title }}
                    </h2>

                    @if ($favoriteUrl && $unfavoriteUrl)
                        <form
                            method="POST"
                            action="{{ $isFavorite ? $unfavoriteUrl : $favoriteUrl }}"
                            class="estate-property-card__favorite-action"
                            data-favorite-form
                            data-store-url="{{ $favoriteUrl }}"
                            data-destroy-url="{{ $unfavoriteUrl }}"
                            data-property-title="{{ $title }}"
                        >
                            @csrf
                            @if ($isFavorite)
                                @method('DELETE')
                            @endif
                            <button
                                type="submit"
                                class="estate-property-card__favorite-button"
                                aria-label="{{ $isFavorite ? 'Remove '.$title.' from My Favorites' : 'Save '.$title.' to My Favorites' }}"
                                aria-pressed="{{ $isFavorite ? 'true' : 'false' }}"
                                title="{{ $isFavorite ? 'Remove from My Favorites' : 'Save to My Favorites' }}"
                            >
                                <svg viewBox="0 0 24 24" aria-hidden="true">
                                    <path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1.1-1.1a5.5 5.5 0 0 0-7.8 7.8l1.1 1.1L12 21l7.8-7.5 1.1-1.1a5.5 5.5 0 0 0-.1-7.8Z"/>
                                </svg>
                            </button>
                            <span class="sr-only" data-favorite-status aria-live="polite"></span>
                        </form>
                    @elseif ($favoriteLoginUrl)
                        <a
                            href="{{ $favoriteLoginUrl }}"
                            class="estate-property-card__favorite-action estate-property-card__favorite-button"
                            aria-label="Sign in to save {{ $title }} to My Favorites"
                            title="Sign in to save to My Favorites"
                        >
                            <svg viewBox="0 0 24 24" aria-hidden="true">
                                <path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1.1-1.1a5.5 5.5 0 0 0-7.8 7.8l1.1 1.1L12 21l7.8-7.5 1.1-1.1a5.5 5.5 0 0 0-.1-7.8Z"/>
                            </svg>
                        </a>
                    @endif
                </div>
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

        @if (is_string($savedAt) && trim($savedAt) !== '')
            <p class="estate-property-card__saved-at">Saved {{ $savedAt }}</p>
        @endif

    </div>

    @if ($viewUrl)
        <a href="{{ $viewUrl }}" class="estate-property-card__link" aria-label="View details for {{ $title ?: 'property' }}">
            <span class="sr-only">View details for {{ $title ?: 'property' }}</span>
        </a>
    @endif
</article>

<style>
    .estate-property-card {
        display: flex;
        position: relative;
        min-width: 0;
        height: 100%;
        flex-direction: column;
        overflow: hidden;
        border: 1px solid #E2E8F0;
        border-radius: 0.875rem;
        background: #FFFFFF;
        box-shadow: 0 12px 32px rgba(15, 23, 42, 0.055);
        transition: border-color 180ms ease, box-shadow 180ms ease, transform 180ms ease;
    }

    .estate-property-card:hover {
        border-color: rgba(198, 161, 91, 0.75);
        box-shadow: 0 18px 42px rgba(15, 23, 42, 0.10);
        transform: translateY(-2px);
    }

    .estate-property-card__link {
        position: absolute;
        z-index: 10;
        inset: 0;
        border-radius: inherit;
        color: inherit;
        text-decoration: none;
    }

    .estate-property-card__link:focus-visible {
        outline: 3px solid #C6A15B;
        outline-offset: -4px;
    }

    .estate-property-card:focus-within {
        border-color: #C6A15B;
        box-shadow: 0 0 0 3px rgba(198, 161, 91, 0.16), 0 18px 42px rgba(15, 23, 42, 0.10);
    }

    .estate-property-card__image {
        aspect-ratio: 16 / 10;
        width: 100%;
        flex-shrink: 0;
        background: #F1F5F9;
    }

    .estate-property-card [hidden] {
        display: none !important;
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
        background: #C6A15B;
        padding: 0.45rem 0.7rem;
        color: #FFFFFF;
        font-size: 0.65rem;
        font-weight: 700;
        letter-spacing: 0.12em;
        line-height: 1;
        text-transform: uppercase;
        box-shadow: 0 6px 18px rgba(15, 23, 42, 0.16);
        pointer-events: none;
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
        pointer-events: none;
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
        padding: 1rem;
    }

    .estate-property-card__heading {
        min-width: 0;
    }

    .estate-property-card__category {
        margin: 0 0 0.35rem;
        color: #C6A15B;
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
        font-size: clamp(0.8125rem, 1.15vw, 0.9375rem);
        font-weight: 700;
        line-height: 1.22;
    }

    .estate-property-card__title-row {
        display: flex;
        min-width: 0;
        align-items: flex-start;
        justify-content: space-between;
        gap: 0.6rem;
    }

    .estate-property-card__title-row .estate-property-card__title {
        flex: 1;
    }

    .estate-property-card__favorite-action {
        position: relative;
        z-index: 11;
        display: inline-flex;
        flex: 0 0 auto;
        align-items: center;
        justify-content: center;
    }

    .estate-property-card__favorite-button {
        display: grid;
        width: 2rem;
        height: 2rem;
        place-items: center;
        padding: 0;
        border: 1px solid #E2E8F0;
        border-radius: 9999px;
        background: #FFFFFF;
        color: #64748B;
        cursor: pointer;
        line-height: 1;
        transition: border-color 160ms ease, background-color 160ms ease, color 160ms ease, transform 160ms ease;
    }

    .estate-property-card__favorite-button:hover {
        transform: scale(1.05);
        border-color: #F0C8CE;
        background: #FFF7F8;
        color: #B4233B;
    }

    .estate-property-card__favorite-button[aria-pressed="true"] {
        border-color: #F2D5D9;
        background: #FFF7F8;
        color: #B4233B;
    }

    .estate-property-card__favorite-button[aria-pressed="true"] svg,
    form.estate-property-card__favorite-action button[aria-pressed="true"] svg {
        fill: currentColor;
    }

    .estate-property-card__favorite-button svg {
        display: block;
        width: 1rem;
        height: 1rem;
        fill: none;
        stroke: currentColor;
        stroke-linecap: round;
        stroke-linejoin: round;
        stroke-width: 1.7;
    }

    .estate-property-card__favorite-button:focus-visible {
        outline: 3px solid rgba(180, 35, 59, 0.35);
        outline-offset: 2px;
    }

    .estate-property-card:hover .estate-property-card__title {
        color: #7A5E27;
    }

    .estate-property-card__gallery-arrow {
        position: absolute;
        z-index: 30;
        top: 50%;
        display: grid;
        width: 2.4rem;
        height: 2.4rem;
        place-items: center;
        transform: translateY(-50%);
        border: 1px solid rgba(255, 255, 255, 0.75);
        border-radius: 9999px;
        background: rgba(15, 23, 42, 0.68);
        color: #FFFFFF;
        box-shadow: 0 4px 14px rgba(15, 23, 42, 0.2);
        cursor: pointer;
        opacity: 0;
        pointer-events: none;
        transform: translateY(-50%) scale(0.94);
        transition: background-color 160ms ease, opacity 160ms ease, transform 160ms ease;
    }

    .estate-property-card:hover .estate-property-card__gallery-arrow,
    .estate-property-card__gallery-arrow:focus-visible {
        opacity: 1;
        pointer-events: auto;
        transform: translateY(-50%) scale(1);
    }

    .estate-property-card__gallery-arrow:hover:not(:disabled) {
        transform: translateY(-50%) scale(1.05);
        background: #C6A15B;
    }

    .estate-property-card__gallery-arrow:focus-visible,
    .estate-property-card__gallery-dot:focus-visible {
        outline: 2px solid #FFFFFF;
        outline-offset: 2px;
    }

    .estate-property-card__gallery-arrow:disabled {
        cursor: not-allowed;
        opacity: 0.5;
    }

    .estate-property-card__gallery-arrow svg {
        width: 1.25rem;
        height: 1.25rem;
    }

    .estate-property-card__gallery-arrow--previous {
        left: 0.75rem;
    }

    .estate-property-card__gallery-arrow--next {
        right: 0.75rem;
    }

    .estate-property-card__gallery-dots {
        position: absolute;
        z-index: 30;
        bottom: 0.75rem;
        left: 50%;
        display: flex;
        align-items: center;
        gap: 0.35rem;
        transform: translateX(-50%);
        border-radius: 9999px;
        background: rgba(15, 23, 42, 0.55);
        padding: 0.4rem 0.55rem;
    }

    .estate-property-card__gallery-dot {
        width: 0.42rem;
        height: 0.42rem;
        border: 0;
        border-radius: 9999px;
        background: rgba(255, 255, 255, 0.65);
        cursor: pointer;
        transition: width 160ms ease, background-color 160ms ease;
    }

    .estate-property-card__gallery-dot[aria-current="true"] {
        width: 1rem;
        background: #FFFFFF;
    }

    .estate-property-card__location {
        display: flex;
        min-width: 0;
        align-items: center;
        gap: 0.4rem;
        margin: 0.4rem 0 0;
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
        gap: 0.35rem;
        margin-top: 0.8rem;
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
        font-size: clamp(1.05rem, 2vw, 1.25rem);
        font-weight: 700;
        letter-spacing: -0.02em;
        line-height: 1.2;
        font-variant-numeric: tabular-nums;
    }

    .estate-property-card__facts {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 0.6rem;
        margin: 0.85rem 0 0;
        padding-top: 0.75rem;
        border-top: 1px solid #E2E8F0;
    }

    .estate-property-card__facts > div {
        min-width: 0;
    }

    .estate-property-card__facts dt {
        margin: 0 0 0.2rem;
        color: #64748B;
        font-size: 0.58rem;
        font-weight: 700;
        letter-spacing: 0.08em;
        text-transform: uppercase;
    }

    .estate-property-card__facts dd {
        margin: 0;
        overflow-wrap: anywhere;
        color: #0F172A;
        font-size: 0.74rem;
        font-weight: 700;
        font-variant-numeric: tabular-nums;
    }

    .estate-property-card__saved-at {
        margin: auto 0 0;
        padding-top: 0.85rem;
        color: #64748B;
        font-size: 0.72rem;
    }

    .estate-property-card__fact-wide {
        grid-column: span 1;
    }

    @media (max-width: 640px) {
        .estate-property-card__facts {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }

        .estate-property-card__body {
            padding: 0.875rem;
        }

        .estate-property-card__gallery-arrow {
            width: 2.1rem;
            height: 2.1rem;
        }
    }

    @media (hover: none) {
        .estate-property-card__gallery-arrow {
            opacity: 1;
            pointer-events: auto;
            transform: translateY(-50%);
        }
    }

    @media (prefers-reduced-motion: reduce) {
        .estate-property-card,
        .estate-property-card__photo {
            transition: none;
        }
    }
</style>
