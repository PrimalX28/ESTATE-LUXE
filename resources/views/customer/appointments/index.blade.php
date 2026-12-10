@extends('layouts.app')

@section('title', 'My Appointments')
@section('description', 'Scheduled viewings and meetings for your inquiries.')

@push('head')
    @include('customer.partials.workspace-styles')
    <style>
        .customer-workspace .cw-filters {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(11rem, 1fr));
            gap: 0.85rem;
            padding: 1rem 1.25rem;
            border: 1px solid var(--el-line);
            border-radius: 1rem;
            background: #FFFFFF;
            box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
        }

        .customer-workspace .cw-field {
            display: flex;
            flex-direction: column;
            gap: 0.35rem;
        }

        .customer-workspace .cw-field-label {
            color: var(--el-muted);
            font-size: 0.64rem;
            font-weight: 600;
            letter-spacing: 0.12em;
            text-transform: uppercase;
        }

        .customer-workspace .cw-input {
            width: 100%;
            padding: 0.6rem 0.7rem;
            border: 1px solid var(--el-line);
            border-radius: 0.55rem;
            background: #FFFFFF;
            color: var(--el-text);
            font-size: 0.82rem;
        }

        .customer-workspace .cw-input:focus {
            border-color: var(--el-accent);
            outline: 2px solid rgba(180, 145, 85, 0.35);
            outline-offset: 1px;
        }

        .customer-workspace .cw-filter-actions {
            display: flex;
            align-items: flex-end;
            gap: 0.5rem;
        }

        .customer-workspace .cw-filter-actions .cw-button {
            padding: 0.6rem 0.9rem;
            font-size: 0.72rem;
        }

        .customer-workspace .cw-button-outline {
            border-color: var(--el-line);
            background: #FFFFFF;
            color: var(--el-navy);
        }

        .customer-workspace .cw-button-outline:hover {
            border-color: var(--el-accent);
            background: #FBFCFE;
        }
    </style>
@endpush

@section('content')
    @php
        $roleSlug = $roleSlug ?? request()->route('roleSlug');
        $hasFilters = $hasFilters ?? false;
    @endphp

    <div class="customer-workspace">
        <section class="cw-hero" aria-labelledby="appointments-heading">
            <div>
                <p class="cw-eyebrow">
                    <span class="cw-eyebrow-line" aria-hidden="true"></span>
                    Private viewings
                </p>
                <h1 id="appointments-heading" class="cw-title">My Appointments</h1>
                <p class="cw-subtitle">
                    Review your scheduled viewings and meetings. Your advisor will confirm the
                    final details for each appointment.
                </p>
            </div>

            <div class="cw-hero-actions">
                <a href="{{ route('role.properties.index', ['roleSlug' => $roleSlug]) }}" class="cw-button">
                    Browse residences
                    <x-icon name="arrow-right" class="h-4 w-4" />
                </a>
            </div>
        </section>

        <form
            method="GET"
            action="{{ route('role.customer-appointments.index', ['roleSlug' => $roleSlug]) }}"
            class="cw-filters"
            role="search"
            aria-label="Filter appointments"
        >
            <div class="cw-field">
                <label class="cw-field-label" for="appointments-search">Search</label>
                <input
                    id="appointments-search"
                    type="search"
                    name="search"
                    value="{{ $filters['search'] ?? '' }}"
                    placeholder="Property or agent"
                    class="cw-input"
                >
            </div>

            <div class="cw-field">
                <label class="cw-field-label" for="appointments-status">Status</label>
                <select id="appointments-status" name="status" class="cw-input">
                    <option value="">All statuses</option>
                    @foreach ($statuses as $status)
                        <option value="{{ $status }}" @selected(($filters['status'] ?? '') === $status)>
                            {{ \Illuminate\Support\Str::headline($status) }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="cw-field">
                <label class="cw-field-label" for="appointments-type">Type</label>
                <select id="appointments-type" name="type" class="cw-input">
                    <option value="">All types</option>
                    @foreach ($appointmentTypes as $type)
                        <option value="{{ $type }}" @selected(($filters['type'] ?? '') === $type)>
                            {{ \Illuminate\Support\Str::headline($type) }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="cw-field">
                <label class="cw-field-label" for="appointments-date">Scheduled date</label>
                <input
                    id="appointments-date"
                    type="date"
                    name="date"
                    value="{{ $filters['date'] ?? '' }}"
                    class="cw-input"
                >
            </div>

            <div class="cw-filter-actions">
                <button type="submit" class="cw-button">Apply filters</button>
                @if ($hasFilters)
                    <a
                        href="{{ route('role.customer-appointments.index', ['roleSlug' => $roleSlug]) }}"
                        class="cw-button cw-button-outline"
                    >
                        Reset
                    </a>
                @endif
            </div>
        </form>

        @if ($appointments->isEmpty())
            <div class="cw-empty">
                <span class="cw-empty-icon">
                    <x-icon name="calendar-check" class="h-5 w-5" />
                </span>
                @if ($hasFilters)
                    <h2>No appointments match your filters</h2>
                    <p>Try a different search term, status, type, or scheduled date.</p>
                    <a href="{{ route('role.customer-appointments.index', ['roleSlug' => $roleSlug]) }}" class="cw-button">
                        Clear filters
                    </a>
                @else
                    <h2>No appointments yet</h2>
                    <p>
                        Viewing requests and meetings linked to your inquiries will appear here once
                        they have been scheduled.
                    </p>
                    <a href="{{ route('role.properties.index', ['roleSlug' => $roleSlug]) }}" class="cw-button">
                        Explore properties
                    </a>
                @endif
            </div>
        @else
            <div class="cw-meta">
                <p>
                    <strong>{{ number_format($appointments->total()) }}</strong>
                    {{ \Illuminate\Support\Str::plural('appointment', $appointments->total()) }}
                    @if ($hasFilters)
                        matching your filters
                    @endif
                </p>
            </div>

            <div class="cw-panel">
                <div class="cw-panel-head">
                    <div>
                        <h2 class="cw-panel-title">Appointment schedule</h2>
                        <p class="cw-panel-note">Read-only view of your viewings and meetings.</p>
                    </div>
                </div>

                <div class="cw-table-wrap">
                    <table class="cw-table">
                        <thead>
                            <tr>
                                <th scope="col">Appointment</th>
                                <th scope="col">Property</th>
                                <th scope="col">Schedule</th>
                                <th scope="col">Location</th>
                                <th scope="col">Agent</th>
                                <th scope="col">Status</th>
                                <th scope="col"><span class="sr-only">Details</span></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($appointments as $appointment)
                                @php
                                    $property = $appointment->inquiry?->propertyListing?->property;
                                    $agent = $appointment->activeAssignment?->agent;
                                @endphp
                                <tr>
                                    <td>
                                        <a
                                            href="{{ route('role.customer-appointments.show', [
                                                'roleSlug' => $roleSlug,
                                                'appointment' => $appointment->id,
                                            ]) }}"
                                            class="cw-table-title"
                                        >
                                            #{{ $appointment->id }} ·
                                            {{ \Illuminate\Support\Str::headline($appointment->appointment_type ?: 'Appointment') }}
                                        </a>
                                        @if ($appointment->inquiry?->subject)
                                            <span class="cw-table-subtitle">{{ $appointment->inquiry->subject }}</span>
                                        @endif
                                    </td>
                                    <td>
                                        <span class="cw-table-title">{{ $property?->title ?: 'Property unavailable' }}</span>
                                        @if ($property?->address?->address_line)
                                            <span class="cw-table-subtitle">{{ $property->address->address_line }}</span>
                                        @endif
                                    </td>
                                    <td class="cw-nowrap">
                                        @if ($appointment->scheduled_at)
                                            {{ $appointment->scheduled_at->format('M j, Y g:i A') }}
                                            <span class="cw-table-subtitle">
                                                {{ $appointment->duration_minutes
                                                    ? $appointment->duration_minutes.' minutes'
                                                    : 'Duration not set' }}
                                            </span>
                                        @else
                                            <span class="cw-table-subtitle">Not scheduled yet</span>
                                        @endif
                                    </td>
                                    <td>{{ $appointment->location ?: 'To be confirmed' }}</td>
                                    <td>{{ $agent?->name ?: 'Not yet assigned' }}</td>
                                    <td><x-customer.status-badge :status="$appointment->status" /></td>
                                    <td class="cw-nowrap">
                                        <a
                                            href="{{ route('role.customer-appointments.show', [
                                                'roleSlug' => $roleSlug,
                                                'appointment' => $appointment->id,
                                            ]) }}"
                                            class="cw-link"
                                        >
                                            View details
                                            <x-icon name="arrow-right" class="h-3.5 w-3.5" />
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            @if ($appointments->hasPages())
                <div class="cw-pagination">
                    {{ $appointments->links() }}
                </div>
            @endif
        @endif
    </div>
@endsection
