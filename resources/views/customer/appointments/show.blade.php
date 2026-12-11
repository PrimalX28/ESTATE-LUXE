@extends('layouts.app')

@section('title', 'Appointment #'.$appointment->id)
@section('description', 'Read-only details for your scheduled viewing or meeting.')

@push('head')
    @include('customer.partials.workspace-styles')
    <style>
        .customer-workspace .cw-detail-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(15rem, 1fr));
            gap: 1.1rem 1.5rem;
            padding: 1.25rem;
        }

        .customer-workspace .cw-detail-block {
            display: flex;
            flex-direction: column;
            gap: 0.3rem;
        }

        .customer-workspace .cw-detail-label {
            color: var(--el-muted);
            font-size: 0.64rem;
            font-weight: 600;
            letter-spacing: 0.12em;
            text-transform: uppercase;
        }

        .customer-workspace .cw-detail-value {
            color: var(--el-navy);
            font-size: 0.92rem;
            font-weight: 600;
            line-height: 1.45;
        }

        .customer-workspace .cw-detail-sub {
            color: var(--el-muted);
            font-size: 0.8rem;
            line-height: 1.5;
        }

        .customer-workspace .cw-detail-value a {
            color: inherit;
            text-decoration: none;
        }

        .customer-workspace .cw-detail-value a:hover {
            color: var(--el-accent);
        }

        .customer-workspace .cw-detail-note {
            margin: 0;
            padding: 0 1.25rem 1.25rem;
            color: var(--el-muted);
            font-size: 0.8rem;
            line-height: 1.6;
        }
    </style>
@endpush

@section('content')
    @php
        $roleSlug = $roleSlug ?? request()->route('roleSlug');
        $property = $appointment->inquiry?->propertyListing?->property;
        $agent = $appointment->activeAssignment?->agent;
    @endphp

    <div class="customer-workspace">
        <section class="cw-hero" aria-labelledby="appointment-heading">
            <div>
                <p class="cw-eyebrow">
                    <span class="cw-eyebrow-line" aria-hidden="true"></span>
                    Appointment #{{ $appointment->id }}
                </p>
                <h1 id="appointment-heading" class="cw-title">
                    {{ \Illuminate\Support\Str::headline($appointment->appointment_type ?: 'Appointment') }}
                </h1>
                <p class="cw-subtitle">
                    A read-only summary of your scheduled appointment, its property, and the
                    advisor assigned to assist you.
                </p>
            </div>

            <div class="cw-hero-actions">
                <a
                    href="{{ route('role.customer-appointments.index', ['roleSlug' => $roleSlug]) }}"
                    class="cw-button cw-button-ghost"
                >
                    <x-icon name="arrow-left" class="h-4 w-4" />
                    Back to appointments
                </a>
            </div>
        </section>

        <div class="cw-panel">
            <div class="cw-panel-head">
                <div>
                    <h2 class="cw-panel-title">Appointment information</h2>
                    <p class="cw-panel-note">Reference #{{ $appointment->id }}</p>
                </div>
                <x-customer.status-badge :status="$appointment->status" />
            </div>

            <div class="cw-detail-grid">
                <div class="cw-detail-block">
                    <span class="cw-detail-label">Appointment type</span>
                    <span class="cw-detail-value">
                        {{ \Illuminate\Support\Str::headline($appointment->appointment_type ?: 'Appointment') }}
                    </span>
                </div>

                <div class="cw-detail-block">
                    <span class="cw-detail-label">Status</span>
                    <span class="cw-detail-value">{{ \Illuminate\Support\Str::headline($appointment->status ?: 'Unknown') }}</span>
                </div>

                <div class="cw-detail-block">
                    <span class="cw-detail-label">Scheduled date and time</span>
                    <span class="cw-detail-value">
                        {{ $appointment->scheduled_at
                            ? $appointment->scheduled_at->format('l, M j, Y \a\t g:i A')
                            : 'Not scheduled yet' }}
                    </span>
                </div>

                <div class="cw-detail-block">
                    <span class="cw-detail-label">Duration</span>
                    <span class="cw-detail-value">
                        {{ $appointment->duration_minutes
                            ? $appointment->duration_minutes.' minutes'
                            : 'Not specified' }}
                    </span>
                </div>

                <div class="cw-detail-block">
                    <span class="cw-detail-label">Location</span>
                    <span class="cw-detail-value">{{ $appointment->location ?: 'To be confirmed' }}</span>
                </div>

                @if ($appointment->inquiry?->subject)
                    <div class="cw-detail-block">
                        <span class="cw-detail-label">Inquiry</span>
                        <span class="cw-detail-value">{{ $appointment->inquiry->subject }}</span>
                    </div>
                @endif
            </div>
        </div>

        <div class="cw-panel">
            <div class="cw-panel-head">
                <div>
                    <h2 class="cw-panel-title">Property</h2>
                    <p class="cw-panel-note">The residence this appointment relates to.</p>
                </div>
            </div>

            <div class="cw-detail-grid">
                <div class="cw-detail-block">
                    <span class="cw-detail-label">Property</span>
                    <span class="cw-detail-value">{{ $property?->title ?: 'Property unavailable' }}</span>
                </div>

                <div class="cw-detail-block">
                    <span class="cw-detail-label">Location</span>
                    <span class="cw-detail-value">{{ $property?->address?->address_line ?: 'Location on request' }}</span>
                </div>
            </div>
        </div>

        <div class="cw-panel">
            <div class="cw-panel-head">
                <div>
                    <h2 class="cw-panel-title">Assigned advisor</h2>
                    <p class="cw-panel-note">Your point of contact for this appointment.</p>
                </div>
            </div>

            <div class="cw-detail-grid">
                <div class="cw-detail-block">
                    <span class="cw-detail-label">Advisor</span>
                    <span class="cw-detail-value">{{ $agent?->name ?: 'Not yet assigned' }}</span>
                    @if (! $agent)
                        <span class="cw-detail-sub">
                            An advisor will be assigned before your appointment is confirmed.
                        </span>
                    @endif
                </div>

                @if ($agent?->email)
                    <div class="cw-detail-block">
                        <span class="cw-detail-label">Email</span>
                        <span class="cw-detail-value">
                            <a href="mailto:{{ $agent->email }}">{{ $agent->email }}</a>
                        </span>
                    </div>
                @endif

                @if ($agent?->phone)
                    <div class="cw-detail-block">
                        <span class="cw-detail-label">Phone</span>
                        <span class="cw-detail-value">
                            <a href="tel:{{ $agent->phone }}">{{ $agent->phone }}</a>
                        </span>
                    </div>
                @endif
            </div>

            <p class="cw-detail-note">
                Appointment changes are managed by {{ $agencyName }}. Contact your advisor if you need
                to adjust the schedule or location.
            </p>
        </div>
    </div>
@endsection
