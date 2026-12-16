@extends('layouts.app')

@section('title', 'My Favorites')
@section('description', 'Residences you have saved for later.')

@push('head')
    @include('customer.partials.workspace-styles')
@endpush

@section('content')
    @php
        $roleSlug = request()->route('roleSlug');
        $formatAreaUnit = static fn ($unit): string => match ($unit) {
            'sqft' => 'sq ft',
            'sqm' => 'sq m',
            'acre' => 'acre',
            'hectare' => 'hectare',
            default => '',
        };
        $formatAreaNumber = static fn ($value): string => rtrim(rtrim(number_format((float) $value, 2, '.', ','), '0'), '.');
    @endphp

    <div class="customer-workspace">
        <section class="cw-hero" aria-labelledby="favorites-heading">
            <div>
                <p class="cw-eyebrow">
                    <span class="cw-eyebrow-line" aria-hidden="true"></span>
                    Saved collection
                </p>
                <h1 id="favorites-heading" class="cw-title">My Favorites</h1>
                <p class="cw-subtitle">
                    Keep the residences you love in one place. Availability is updated as the
                    ESTATE LUXE collection changes.
                </p>
            </div>

            <div class="cw-hero-actions">
                <a href="{{ route('role.properties.index', ['roleSlug' => $roleSlug]) }}" class="cw-button">
                    Browse residences
                    <x-icon name="arrow-right" class="h-4 w-4" />
                </a>
            </div>
        </section>

        @if ($favorites->isEmpty())
            <div class="cw-empty">
                <span class="cw-empty-icon">
                    <x-icon name="house" class="h-5 w-5" />
                </span>
                <h2>No favorites yet</h2>
                <p>
                    When you find a residence worth remembering, save it from the property
                    collection and it will appear here.
                </p>
                <a href="{{ route('role.properties.index', ['roleSlug' => $roleSlug]) }}" class="cw-button">
                    Explore properties
                </a>
            </div>
        @else
            <div class="cw-meta">
                <p>
                    <strong>{{ number_format($favorites->total()) }}</strong>
                    {{ \Illuminate\Support\Str::plural('saved residence', $favorites->total()) }}
                </p>
            </div>

            <div class="cw-grid">
                @foreach ($favorites as $favorite)
                    <article class="cw-card">
                        <div class="cw-card-visual" aria-hidden="true">
                            <x-icon name="house" class="h-9 w-9" />
                            @if ($favorite['purpose_label'])
                                <span class="cw-card-badge">{{ $favorite['purpose_label'] }}</span>
                            @endif
                        </div>

                        <div class="cw-card-body">
                            <p class="cw-card-kicker">{{ $favorite['category'] }}</p>
                            <h2 class="cw-card-title">
                                @if ($favorite['url'])
                                    <a href="{{ $favorite['url'] }}">{{ $favorite['title'] }}</a>
                                @else
                                    {{ $favorite['title'] }}
                                @endif
                            </h2>
                            <p class="cw-muted">{{ $favorite['location'] }}</p>

                            <ul class="cw-facts">
                                @if ($favorite['bedrooms'] !== null)
                                    <li>{{ $favorite['bedrooms'] }} bedrooms</li>
                                @endif
                                @if ($favorite['bathrooms'] !== null)
                                    <li>{{ rtrim(rtrim(number_format((float) $favorite['bathrooms'], 1), '0'), '.') }} bathrooms</li>
                                @endif
                                @if ($favorite['land_area'] !== null)
                                    <li>Land Area: {{ $formatAreaNumber($favorite['land_area']) }} {{ $formatAreaUnit($favorite['land_area_unit']) }}</li>
                                @endif
                                @if ($favorite['floor_area'] !== null)
                                    <li>Floor Area: {{ $formatAreaNumber($favorite['floor_area']) }} {{ $formatAreaUnit($favorite['floor_area_unit']) }}</li>
                                @endif
                            </ul>

                            <div class="cw-card-foot">
                                <div>
                                    @if ($favorite['price'] !== null)
                                        <p class="cw-price">
                                            {{ $favorite['currency'] }} {{ number_format((float) $favorite['price']) }}
                                        </p>
                                    @else
                                        <p class="cw-price">Price on request</p>
                                    @endif
                                    <p class="cw-muted" style="margin-top: 0.25rem;">
                                        Saved {{ $favorite['saved_at'] }}
                                    </p>
                                </div>

                                @if ($favorite['url'])
                                    <a href="{{ $favorite['url'] }}" class="cw-link">
                                        View residence
                                        <x-icon name="arrow-right" class="h-3.5 w-3.5" />
                                    </a>
                                @else
                                    <x-customer.status-badge status="unavailable" />
                                @endif
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>

            @if ($favorites->hasPages())
                <div class="cw-pagination">
                    {{ $favorites->links() }}
                </div>
            @endif
        @endif
    </div>
@endsection
