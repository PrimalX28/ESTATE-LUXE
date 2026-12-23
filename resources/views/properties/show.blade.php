
@extends('layouts.app')

@section('title', 'View Property')
@section('description', 'Property details and approval management.')

@section('content')
    @php
        $property = $data;
        $status = data_get($property, 'approval_status', 'pending');
        $activeRole = $activeRole ?? null;
        $roleSlug = $activeRole
            ? ($roleSlugs[$activeRole->id] ?? \App\Support\AdminDashboardAccess::slugFor($activeRole))
            : 'admin';
        $propertiesUrl = route('role.property-management', ['roleSlug' => $roleSlug]);
        $propertyImages = $property->media;
        $primaryImage = $propertyImages->firstWhere('is_primary', true) ?? $propertyImages->first();
        $galleryImages = $primaryImage
            ? $propertyImages->reject(static fn ($image) => $image->is($primaryImage))->values()
            : collect();
        $activeAgent = $property->activeAssignment?->agent;
        $landArea = data_get($property, 'land_area');
        $floorArea = data_get($property, 'floor_area');
        $formatAreaUnit = static fn ($unit): string => match ($unit) {
            'sqft' => 'sq ft',
            'sqm' => 'sq m',
            'acre' => 'acre',
            'hectare' => 'hectare',
            default => '',
        };
        $formatAreaNumber = static fn ($value): string => rtrim(rtrim(number_format((float) $value, 2, '.', ','), '0'), '.');
    @endphp

    <section class="mx-auto max-w-5xl space-y-5">

        {{-- Page Heading --}}
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <a href="{{ $propertiesUrl }}"
                    onclick="if (window.history.length > 1) { window.history.back(); return false; }"
                    class="text-sm font-medium text-indigo-600 hover:text-indigo-700">
                    ← Back to properties
                </a>

                <h2 class="mt-3 text-xl font-semibold text-slate-900">
                    Property details
                </h2>

                <p class="mt-1 text-sm text-slate-500">
                    View property information and approval status.
                </p>
            </div>

            <span class="rounded-full px-3 py-1 text-xs font-semibold
                {{ $status === 'approved' ? 'bg-emerald-50 text-emerald-700' :
                    ($status === 'rejected' ? 'bg-rose-50 text-rose-700' : 'bg-amber-50 text-amber-700') }}">
                {{ ucfirst($status) }}
            </span>
        </div>

        {{-- Property Gallery --}}
        <div class="surface-card overflow-hidden">
            @if ($primaryImage)
                <div class="relative bg-[#FAF8F4]">
                    <img
                        src="{{ route('properties.image', ['id' => $property->id, 'media' => $primaryImage->id]) }}"
                        alt="{{ $primaryImage->alt_text ?: $property->title }}"
                        class="max-h-[30rem] min-h-64 w-full object-cover"
                    >
                    <span class="absolute bottom-3 right-3 rounded-full border border-white/50 bg-[#0F172A]/80 px-3 py-1.5 text-xs font-semibold text-white">
                        {{ $propertyImages->count() }} {{ \Illuminate\Support\Str::plural('photo', $propertyImages->count()) }}
                    </span>
                </div>
                @if ($galleryImages->isNotEmpty())
                    <div class="grid grid-cols-3 gap-3 p-4 sm:grid-cols-5">
                        @foreach ($galleryImages as $image)
                            <img
                                src="{{ route('properties.image', ['id' => $property->id, 'media' => $image->id]) }}"
                                alt="{{ $image->alt_text ?: $property->title.' photo '.($loop->iteration + 1) }}"
                                loading="lazy"
                                class="h-20 w-full rounded-lg border border-[#E8E2D8] object-cover sm:h-24"
                            >
                        @endforeach
                    </div>
                @endif
            @else
                <div class="flex min-h-64 flex-col items-center justify-center gap-2 bg-[#FAF8F4] px-6 text-center text-slate-500">
                    <x-icon name="house" class="h-8 w-8 text-[#A17A35]" />
                    <p class="text-sm font-medium">No property photos have been uploaded yet.</p>
                </div>
            @endif
        </div>

        {{-- Property Information --}}
        <div class="surface-card p-6">
            <dl class="grid gap-5 sm:grid-cols-2">

                <div>
                    <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">
                        Property Code
                    </dt>
                    <dd class="mt-1 font-mono text-sm text-slate-800">
                        {{ data_get($property, 'property_code', '—') }}
                    </dd>
                </div>

                <div>
                    <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">
                        Title
                    </dt>
                    <dd class="mt-1 text-sm font-semibold text-slate-900">
                        {{ data_get($property, 'title', '—') }}
                    </dd>
                </div>

                <div>
                    <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">
                        Category
                    </dt>
                    <dd class="mt-1 text-sm text-slate-800">
                        {{ data_get($property, 'category.name', '—') }}
                    </dd>
                </div>

                <div>
                    <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">
                        Property Type
                    </dt>
                    <dd class="mt-1 text-sm text-slate-800">
                        {{ data_get($property, 'propertyType.name', '—') }}
                    </dd>
                </div>

                <div>
                    <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">
                        Owner
                    </dt>
                    <dd class="mt-1 text-sm text-slate-800">
                        {{ data_get($property, 'owner.name', '—') }}
                    </dd>
                </div>

                <div>
                    <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">
                        Assigned Agent
                    </dt>
                    <dd class="mt-1 text-sm text-slate-800">
                        {{ $activeAgent?->name ?? 'Not assigned' }}
                    </dd>
                </div>

                <div>
                    <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">
                        Address
                    </dt>
                    <dd class="mt-1 text-sm text-slate-800">
                        {{ data_get($property, 'address.address_line', '—') }}
                    </dd>
                </div>

                @if ($landArea !== null)
                    <div>
                        <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">
                            Land Area
                        </dt>
                        <dd class="mt-1 text-sm text-slate-800">
                            {{ $formatAreaNumber($landArea) }} {{ $formatAreaUnit(data_get($property, 'land_area_unit')) }}
                        </dd>
                    </div>
                @endif

                @if ($floorArea !== null)
                    <div>
                        <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">
                            Floor Area
                        </dt>
                        <dd class="mt-1 text-sm text-slate-800">
                            {{ $formatAreaNumber($floorArea) }} {{ $formatAreaUnit(data_get($property, 'floor_area_unit')) }}
                        </dd>
                    </div>
                @endif

                <div>
                    <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">
                        Bedrooms
                    </dt>
                    <dd class="mt-1 text-sm text-slate-800">
                        {{ data_get($property, 'bedrooms', '—') }}
                    </dd>
                </div>

                <div>
                    <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">
                        Bathrooms
                    </dt>
                    <dd class="mt-1 text-sm text-slate-800">
                        {{ data_get($property, 'bathrooms', '—') }}
                    </dd>
                </div>

                <div>
                    <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">
                        Garage Spaces
                    </dt>
                    <dd class="mt-1 text-sm text-slate-800">
                        {{ data_get($property, 'garage_spaces', 0) }}
                    </dd>
                </div>

                <div>
                    <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">
                        Created
                    </dt>
                    <dd class="mt-1 text-sm text-slate-800">
                        {{ data_get($property, 'created_at')
                            ? \Illuminate\Support\Carbon::parse(data_get($property, 'created_at'))->format('M j, Y H:i')
                            : '—' }}
                    </dd>
                </div>

                <div class="sm:col-span-2">
                    <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">
                        Description
                    </dt>
                    <dd class="mt-1 whitespace-pre-line text-sm text-slate-700">
                        {{ data_get($property, 'description') ?: 'No description provided.' }}
                    </dd>
                </div>

                @if ($status === 'rejected')
                    <div class="sm:col-span-2">
                        <dt class="text-xs font-medium uppercase tracking-wide text-rose-600">
                            Rejection Reason
                        </dt>
                        <dd class="mt-1 whitespace-pre-line text-sm text-slate-700">
                            {{ data_get($property, 'rejection_reason', '—') }}
                        </dd>
                    </div>
                @endif

            </dl>
        </div>

        {{-- Listing Details --}}
        @if ($property->listings->isNotEmpty())
            <div class="surface-card space-y-4 p-6">
                <div>
                    <h3 class="text-base font-semibold text-slate-900">Listing Details</h3>
                    <p class="mt-1 text-sm text-slate-500">Price and availability for this property.</p>
                </div>
                <div class="grid gap-3 sm:grid-cols-2">
                    @foreach ($property->listings as $listing)
                        @php
                            $purposeLabel = match ($listing->purpose) {
                                'rent' => 'For Rent',
                                'sale' => 'For Sale',
                                default => \Illuminate\Support\Str::headline((string) $listing->purpose),
                            };
                            $listingStatusLabel = \Illuminate\Support\Str::headline((string) $listing->listing_status);
                            $listingPrice = rtrim(rtrim(number_format((float) $listing->price, 2, '.', ','), '0'), '.');
                        @endphp
                        <div class="rounded-lg border border-[#E8E2D8] bg-[#FFFDF9] p-4">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span class="rounded-full border border-[#EEE6D8] bg-[#FAF8F4] px-2.5 py-1 text-xs font-semibold text-[#725722]">
                                    {{ $purposeLabel }}
                                </span>
                                <span class="text-xs font-medium text-slate-500">{{ $listingStatusLabel }}</span>
                            </div>
                            <p class="mt-3 text-lg font-semibold text-slate-900">
                                {{ $listing->currency }} {{ $listingPrice }}
                                @if ($listing->purpose === 'rent')
                                    <span class="text-xs font-normal text-slate-500">per rental period</span>
                                @endif
                            </p>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        {{-- Amenities --}}
        @if ($property->features->isNotEmpty())
            <div class="surface-card space-y-4 p-6">
                <div>
                    <h3 class="text-base font-semibold text-slate-900">Amenities &amp; Features</h3>
                    <p class="mt-1 text-sm text-slate-500">Features included with this property.</p>
                </div>
                <ul class="flex flex-wrap gap-2">
                    @foreach ($property->features as $feature)
                        <li class="inline-flex items-center gap-2 rounded-full border border-[#EEE6D8] bg-[#FAF8F4] px-3 py-1.5 text-sm text-[#725722]">
                            <span class="h-1.5 w-1.5 rounded-full bg-[#C6A15B]" aria-hidden="true"></span>
                            {{ $feature->name }}
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- Property Actions --}}
        <div class="flex flex-wrap justify-end gap-2">

            @can('update', $property)
                <a href="{{ route('properties.edit', $property->id) }}"
                    class="inline-flex min-h-[2.5rem] items-center justify-center gap-2 rounded-lg border border-[#D8C6A0] bg-[#FBF8F1] px-4 py-2 text-sm font-medium text-[#8A6A32] shadow-sm transition hover:bg-[#F4EBD8] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#C6A15B] focus-visible:ring-offset-2 focus-visible:ring-offset-semantic-surface">
                    Edit Property
                </a>
            @endcan


        </div>

        {{-- Admin Approval Workflow --}}
        @can('approve', $property)

            @if ($status !== 'approved')
                <div class="surface-card p-6 space-y-4">
                    <h3 class="text-base font-semibold text-slate-900">
                        Property Approval
                    </h3>

                    <form method="POST"
                        action="{{ route('properties.approve', $property->id) }}">
                        @csrf

                        <button type="submit" class="btn-primary">
                            Approve Property
                        </button>
                    </form>

                    <form method="POST"
                        action="{{ route('properties.reject', $property->id) }}"
                        class="space-y-3">
                        @csrf

                        <div>
                            <label for="reason"
                                class="mb-1 block text-sm font-medium text-slate-700">
                                Rejection Reason
                            </label>

                            <textarea id="reason" name="reason" rows="3"
                                maxlength="5000" required
                                class="input-control"
                                placeholder="Explain why this property is rejected...">{{ old('reason') }}</textarea>

                            <x-input-error :messages="$errors->get('reason')" />
                        </div>

                        <button type="submit" class="btn-secondary text-rose-600 hover:bg-rose-50">
                            Reject Property
                        </button>
                    </form>
                </div>
            @endif

        @endcan

    </section>
@endsection
