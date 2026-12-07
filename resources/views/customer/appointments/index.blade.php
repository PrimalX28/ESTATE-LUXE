@extends('layouts.app')

@section('title', 'My Appointments')
@section('description', 'Scheduled viewings and meetings for your inquiries.')

@push('head')
    @include('customer.partials.workspace-styles')
@endpush

@section('content')
    @php
        $roleSlug = request()->route('roleSlug');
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

        @if ($appointments->isEmpty())
            <div class="cw-empty">
                <span class="cw-empty-icon">
                    <x-icon name="calendar-check" class="h-5 w-5" />
                </span>
                <h2>No appointments yet</h2>
                <p>
                    Viewing requests and meetings linked to your inquiries will appear here once
                    they have been scheduled.
                </p>
                <a href="{{ route('role.properties.index', ['roleSlug' => $roleSlug]) }}" class="cw-button">
                    Explore properties
                </a>
            </div>
        @else
            <div class="cw-meta">
                <p>
                    <strong>{{ number_format($appointments->total()) }}</strong>
                    {{ \Illuminate\Support\Str::plural('appointment', $appointments->total()) }}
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
                                <th scope="col">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($appointments as $appointment)
                                <tr>
                                    <td>
                                        <span class="cw-table-title">{{ \Illuminate\Support\Str::headline($appointment['type']) }}</span>
                                        <span class="cw-table-subtitle">{{ $appointment['inquiry_subject'] }}</span>
                                        @if ($appointment['notes'])
                                            <span class="cw-table-subtitle">{{ $appointment['notes'] }}</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if ($appointment['property_url'])
                                            <a href="{{ $appointment['property_url'] }}" class="cw-table-title">
                                                {{ $appointment['property_title'] }}
                                            </a>
                                        @else
                                            <span class="cw-table-title">{{ $appointment['property_title'] ?: 'Property unavailable' }}</span>
                                        @endif
                                    </td>
                                    <td class="cw-nowrap">
                                        @if ($appointment['scheduled_at'])
                                            {{ $appointment['scheduled_at'] }}
                                            @if ($appointment['duration_minutes'])
                                                <span class="cw-table-subtitle">{{ $appointment['duration_minutes'] }} minutes</span>
                                            @endif
                                        @else
                                            <span class="cw-table-subtitle">Not scheduled yet</span>
                                        @endif
                                    </td>
                                    <td>{{ $appointment['location'] ?: 'To be confirmed' }}</td>
                                    <td><x-customer.status-badge :status="$appointment['status']" /></td>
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
