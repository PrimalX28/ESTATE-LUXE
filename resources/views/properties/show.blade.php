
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

    <section class="mx-auto max-w-4xl space-y-5">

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
                        Owner
                    </dt>
                    <dd class="mt-1 text-sm text-slate-800">
                        {{ data_get($property, 'owner.name', '—') }}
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

        {{-- Property Actions --}}
        <div class="flex flex-wrap justify-end gap-2">

            @can('update', $property)
                <a href="{{ route('properties.edit', $property->id) }}"
                    class="btn-primary">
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
