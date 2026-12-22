@extends('layouts.app')

@section('title', 'My Appointments')
@section('description', 'Follow the status of your property viewing requests.')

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
            outline: 2px solid rgba(198, 161, 91, 0.35);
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

        .customer-appointment-workspace {
            width: 100%;
            max-width: 1280px;
            margin-inline: auto;
        }

        .customer-appointment-workspace .cw-filters {
            grid-template-columns: minmax(0, 1.15fr) minmax(0, 1.15fr) minmax(0, 1.15fr) auto;
            align-items: end;
            gap: 0.9rem;
            padding: 1.15rem 1.25rem;
            border-color: #E8E2D8;
            border-radius: 1.05rem;
            background: linear-gradient(180deg, #FFFDF9 0%, #FFFFFF 100%);
            box-shadow: 0 8px 24px rgba(15, 23, 42, 0.045);
        }

        .customer-appointment-workspace .cw-field-label {
            color: #64748B;
            font-size: 0.62rem;
            letter-spacing: 0.14em;
        }

        .customer-appointment-workspace .cw-input {
            min-height: 2.7rem;
            padding: 0.65rem 0.8rem;
            border-color: #E2DDD4;
            border-radius: 0.65rem;
            color: #1E293B;
            transition: border-color 150ms ease, box-shadow 150ms ease;
        }

        .customer-appointment-workspace .cw-input:focus {
            border-color: #C6A15B;
            outline: none;
            box-shadow: 0 0 0 3px rgba(198, 161, 91, 0.17);
        }

        .customer-appointment-workspace .cw-filter-actions {
            gap: 0.55rem;
        }

        .customer-appointment-workspace .cw-filter-actions .cw-button {
            min-height: 2.7rem;
            padding: 0.65rem 0.95rem;
            border-color: #172033;
            border-radius: 0.65rem;
            background: #172033;
            color: #FFFFFF;
            font-size: 0.73rem;
            letter-spacing: 0.01em;
            white-space: nowrap;
            transition: background-color 150ms ease, border-color 150ms ease, transform 150ms ease;
        }

        .customer-appointment-workspace .cw-filter-actions .cw-button:hover {
            border-color: #2C3A50;
            background: #2C3A50;
            transform: translateY(-1px);
        }

        .customer-appointment-workspace .cw-filter-actions .cw-button-outline {
            border-color: #E2DDD4;
            background: #FFFFFF;
            color: #334155;
        }

        .customer-appointment-workspace .cw-filter-actions .cw-button-outline:hover {
            border-color: #C6A15B;
            background: #FAF8F4;
            color: #172033;
        }

        .customer-appointment-workspace .cw-panel {
            border-color: #E8E2D8;
            border-radius: 1.1rem;
            box-shadow: 0 12px 32px rgba(15, 23, 42, 0.055), 0 2px 6px rgba(15, 23, 42, 0.025);
        }

        .customer-appointment-workspace .appointment-panel-head {
            align-items: center;
            padding: 1.3rem 1.5rem;
            background: linear-gradient(180deg, #FFFDF9 0%, #FFFFFF 100%);
        }

        .customer-appointment-workspace .appointment-panel-kicker {
            margin: 0 0 0.35rem;
            color: #A17A35;
            font-size: 0.64rem;
            font-weight: 700;
            letter-spacing: 0.16em;
            text-transform: uppercase;
        }

        .customer-appointment-workspace .cw-panel-title {
            font-size: 1.12rem;
            letter-spacing: -0.02em;
        }

        .customer-appointment-workspace .cw-panel-note {
            max-width: 38rem;
            margin-top: 0.35rem;
            line-height: 1.55;
        }

        .customer-appointment-workspace .appointment-result {
            display: flex;
            flex: 0 0 auto;
            flex-direction: column;
            align-items: flex-end;
            gap: 0.15rem;
        }

        .customer-appointment-workspace .appointment-result-count {
            display: inline-flex;
            align-items: baseline;
            gap: 0.35rem;
            padding: 0.5rem 0.75rem;
            border: 1px solid #E8E2D8;
            border-radius: 0.7rem;
            background: #FFFFFF;
            color: #64748B;
            font-size: 0.74rem;
        }

        .customer-appointment-workspace .appointment-result-count strong {
            color: #0F172A;
            font-size: 0.95rem;
            font-weight: 700;
        }

        .customer-appointment-workspace .appointment-result-context {
            color: #8A7350;
            font-size: 0.68rem;
        }

        .customer-appointment-workspace .appointment-table {
            min-width: 64rem;
            table-layout: fixed;
        }

        .customer-appointment-workspace .appointment-table th {
            padding-top: 0.8rem;
            padding-bottom: 0.8rem;
            border-bottom: 1px solid #E8E2D8;
            background: #FAF8F4;
            color: #64748B;
            font-size: 0.62rem;
            letter-spacing: 0.13em;
        }

        .customer-appointment-workspace .appointment-table th:nth-child(1) { width: 15%; }
        .customer-appointment-workspace .appointment-table th:nth-child(2) { width: 18%; }
        .customer-appointment-workspace .appointment-table th:nth-child(3) { width: 19%; }
        .customer-appointment-workspace .appointment-table th:nth-child(4) { width: 13%; }
        .customer-appointment-workspace .appointment-table th:nth-child(5) { width: 15%; }
        .customer-appointment-workspace .appointment-table th:nth-child(6) { width: 14%; }
        .customer-appointment-workspace .appointment-table th:nth-child(7) { width: 6%; }

        .customer-appointment-workspace .appointment-table td {
            padding-top: 0.95rem;
            padding-bottom: 0.95rem;
            border-top-color: #F1EEE8;
            vertical-align: middle;
        }

        .customer-appointment-workspace .appointment-table tbody tr {
            transition: background-color 150ms ease;
        }

        .customer-appointment-workspace .appointment-table tbody tr:hover {
            background: #FCFAF6;
        }

        .customer-appointment-workspace .appointment-table .cw-appointment-reference {
            display: inline-flex;
            align-items: center;
            padding: 0.3rem 0.48rem;
            border: 1px solid #EEE6D8;
            border-radius: 0.42rem;
            background: #FAF8F4;
            color: #725722;
            font-size: 0.72rem;
            line-height: 1.3;
        }

        .customer-appointment-workspace .appointment-table .cw-appointment-reference:hover {
            border-color: #D9C69F;
            color: #4F3E1F;
        }

        .customer-appointment-workspace .appointment-table .cw-table-subtitle {
            margin-top: 0.32rem;
            line-height: 1.45;
        }

        .customer-appointment-workspace .cw-appointment-date {
            color: #1E293B;
            font-weight: 600;
        }

        .customer-appointment-workspace .cw-appointment-muted {
            color: #94A3B8;
        }

        .customer-appointment-workspace .appointment-table .cw-badge {
            padding: 0.32rem 0.62rem;
            font-size: 0.62rem;
        }

        .customer-appointment-workspace .cw-appointment-action {
            display: inline-flex;
            width: 2.1rem;
            height: 2.1rem;
            align-items: center;
            justify-content: center;
            border: 1px solid #E8E2D8;
            border-radius: 0.65rem;
            background: #FFFFFF;
            color: #64748B;
            transition: border-color 150ms ease, background-color 150ms ease, color 150ms ease;
        }

        .customer-appointment-workspace .cw-appointment-action:hover {
            border-color: #D9C69F;
            background: #FAF8F4;
            color: #725722;
        }

        .customer-appointment-workspace .cw-appointment-action:focus-visible {
            outline: 2px solid rgba(198, 161, 91, 0.6);
            outline-offset: 2px;
        }

        @media (max-width: 900px) {
            .customer-appointment-workspace .cw-filters {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        @media (max-width: 640px) {
            .customer-appointment-workspace .cw-filters {
                grid-template-columns: 1fr;
                padding: 1rem;
            }

            .customer-appointment-workspace .cw-filter-actions {
                width: 100%;
            }

            .customer-appointment-workspace .cw-filter-actions .cw-button {
                flex: 1 1 0;
            }

            .customer-appointment-workspace .appointment-panel-head {
                align-items: flex-start;
                padding: 1.1rem;
            }

            .customer-appointment-workspace .appointment-result {
                align-items: flex-start;
            }
        }
    </style>
@endpush

@section('content')
    @php
        $roleSlug = $roleSlug ?? request()->route('roleSlug');
        $hasFilters = $hasFilters ?? false;
    @endphp

    <div class="customer-workspace customer-appointment-workspace">
        <section class="cw-hero" aria-labelledby="appointments-heading">
            <div>
                <p class="cw-eyebrow">
                    <span class="cw-eyebrow-line" aria-hidden="true"></span>
                    Private viewings
                </p>
                <h1 id="appointments-heading" class="cw-title">My Appointments</h1>
                <p class="cw-subtitle">
                    Track each viewing request as it moves from assignment to confirmation and completion.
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
                    <p>Try a different search term, status, or scheduled date.</p>
                    <a href="{{ route('role.customer-appointments.index', ['roleSlug' => $roleSlug]) }}" class="cw-button">
                        Clear filters
                    </a>
                @else
                    <h2>No appointments yet</h2>
                    <p>
                        Property viewing requests and meetings linked to your inquiries will appear
                        here once you have requested an appointment.
                    </p>
                    <a href="{{ route('role.properties.index', ['roleSlug' => $roleSlug]) }}" class="cw-button">
                        Explore properties
                    </a>
                @endif
            </div>
        @else
            <div class="cw-panel">
                <div class="cw-panel-head appointment-panel-head">
                    <div>
                        <p class="appointment-panel-kicker">Viewing planner</p>
                        <h2 class="cw-panel-title">Appointment schedule</h2>
                        <p class="cw-panel-note">Review the time, location, advisor and status for each viewing.</p>
                    </div>
                    <div class="appointment-result">
                        <span class="appointment-result-count">
                            <strong>{{ number_format($appointments->total()) }}</strong>
                            {{ \Illuminate\Support\Str::plural('appointment', $appointments->total()) }}
                        </span>
                        @if ($hasFilters)
                            <span class="appointment-result-context">Matching your filters</span>
                        @endif
                    </div>
                </div>

                <div class="cw-table-wrap">
                    <table class="cw-table appointment-table" aria-label="Appointment schedule">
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
                                    $property = $appointment->propertyForDisplay();
                                    $agent = $appointment->assignedAgent();
                                @endphp
                                <tr>
                                    <td>
                                        <a
                                            href="{{ route('role.customer-appointments.show', [
                                                'roleSlug' => $roleSlug,
                                                'appointment' => $appointment->id,
                                            ]) }}"
                                            class="cw-table-title cw-appointment-reference"
                                        >
                                            Appointment #{{ $appointment->id }}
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
                                            <span class="cw-appointment-date">{{ $appointment->scheduled_at->format('M j, Y g:i A') }}</span>
                                            <span class="cw-table-subtitle">
                                                {{ $appointment->duration_minutes
                                                    ? $appointment->duration_minutes.' minutes'
                                                    : 'Duration not set' }}
                                            </span>
                                        @else
                                            <span class="cw-table-subtitle">Not scheduled yet</span>
                                        @endif
                                    </td>
                                    <td class="{{ $appointment->location ? '' : 'cw-appointment-muted' }}">
                                        {{ $appointment->location ?: 'To be confirmed' }}
                                    </td>
                                    <td class="{{ $agent?->name ? '' : 'cw-appointment-muted' }}">
                                        {{ $agent?->name ?: 'Not yet assigned' }}
                                    </td>
                                    <td>
                                        <x-customer.status-badge
                                            :status="$appointment->hasPendingCustomerRescheduleRequest() ? 'request_reschedule' : $appointment->status"
                                            :appointment="true"
                                        />
                                    </td>
                                    <td class="cw-nowrap text-right">
                                        <a
                                            href="{{ route('role.customer-appointments.show', [
                                                'roleSlug' => $roleSlug,
                                                'appointment' => $appointment->id,
                                            ]) }}"
                                            title="View details"
                                            aria-label="View appointment #{{ $appointment->id }} details"
                                            class="cw-appointment-action"
                                        >
                                            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12s3.5-6.75 9.75-6.75S21.75 12 21.75 12 18.25 18.75 12 18.75 2.25 12 2.25 12Z" />
                                                <circle cx="12" cy="12" r="3" />
                                            </svg>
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
