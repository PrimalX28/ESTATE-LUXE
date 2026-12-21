@extends('layouts.app')

@section('title', 'My Favorites')
@section('description', 'Residences you have saved for later.')

@push('head')
    @include('customer.partials.workspace-styles')
    <style>
        .customer-favorites-workspace {
            width: 100%;
            max-width: 1280px;
            margin-inline: auto;
        }
    </style>
@endpush

@section('content')
    @php
        $roleSlug = request()->route('roleSlug');
    @endphp

    <div class="customer-workspace customer-favorites-workspace">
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
            <div class="mx-auto w-full max-w-[1280px]">
                <div class="cw-meta">
                    <p>
                        <strong>{{ number_format($favorites->total()) }}</strong>
                        {{ \Illuminate\Support\Str::plural('saved residence', $favorites->total()) }}
                    </p>
                </div>

                <div class="grid grid-cols-1 gap-7 md:grid-cols-2 lg:grid-cols-3">
                    @foreach ($favorites as $favorite)
                        <x-property-card
                            :title="$favorite['title']"
                            :location="$favorite['location']"
                            :category="$favorite['category']"
                            :image="$favorite['image']"
                            :images="$favorite['images']"
                            :featured="$favorite['is_featured']"
                            :bedrooms="$favorite['bedrooms']"
                            :bathrooms="$favorite['bathrooms']"
                            :garage-spaces="$favorite['garage_spaces']"
                            :land-area="$favorite['land_area']"
                            :land-area-unit="$favorite['land_area_unit']"
                            :floor-area="$favorite['floor_area']"
                            :floor-area-unit="$favorite['floor_area_unit']"
                            :listings="$favorite['listings']"
                            :is-favorite="true"
                            :favorite-url="$favorite['favorite_url']"
                            :unfavorite-url="$favorite['unfavorite_url']"
                            :status-label="$favorite['is_available'] ? null : 'Unavailable'"
                            :saved-at="$favorite['saved_at']"
                            :view-url="$favorite['url']"
                        />
                    @endforeach
                </div>

                @if ($favorites->hasPages())
                    <div class="cw-pagination">
                        {{ $favorites->links() }}
                    </div>
                @endif
            </div>
        @endif
    </div>
@endsection
