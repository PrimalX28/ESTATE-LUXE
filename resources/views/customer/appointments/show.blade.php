@extends('layouts.app')

@section('title', 'Appointment #'.$appointment->id)
@section('description', 'Review your appointment, proposed times, and Agent updates.')

@push('head')
    @include('customer.partials.workspace-styles')
    <style>
        .customer-workspace {
            width: 100%;
            max-width: 1280px;
            margin-inline: auto;
        }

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

        .customer-appointment-workspace .cw-panel {
            border-color: #E8E2D8;
            border-radius: 1.1rem;
            box-shadow: 0 12px 32px rgba(15, 23, 42, 0.055), 0 2px 6px rgba(15, 23, 42, 0.025);
        }

        .customer-appointment-workspace .cw-panel-head {
            align-items: center;
            padding: 1.15rem 1.35rem;
            border-color: #EEE6D8;
            background: linear-gradient(180deg, #FFFDF9 0%, #FFFFFF 100%);
        }

        .customer-appointment-workspace .cw-detail-grid {
            gap: 1rem 1.25rem;
            padding: 1.2rem 1.35rem;
        }

        .customer-appointment-workspace .cw-detail-label {
            color: #8A7350;
            font-size: 0.62rem;
            letter-spacing: 0.14em;
        }

        .customer-appointment-workspace .cw-detail-value {
            font-size: 0.88rem;
        }

        .customer-appointment-workspace .appointment-detail-sections,
        .customer-appointment-workspace .appointment-detail-section + .appointment-detail-section,
        .customer-appointment-workspace .appointment-customer-message {
            border-color: #EEE6D8;
        }

        .customer-appointment-workspace .appointment-customer-message {
            background: #FFFDF9;
        }

        .customer-appointment-workspace .appointment-proposal-card {
            border-color: #E8E2D8;
            background: linear-gradient(180deg, #FFFDF9 0%, #FFFFFF 100%);
        }

        .customer-appointment-workspace .appointment-proposal-date {
            border-color: #E8E2D8;
            background: #FFFFFF;
        }

        .customer-appointment-workspace .appointment-proposal-date-requested {
            border-color: #D9C69F;
            background: #FAF8F4;
        }

        .customer-appointment-workspace .appointment-history-item {
            border-color: #D9C69F;
        }

        .customer-appointment-workspace .appointment-reschedule-button {
            border-color: #E8E2D8;
            background: #FAF8F4;
            color: #725722;
        }

        .customer-appointment-workspace .appointment-reschedule-button:hover {
            border-color: #D9C69F;
            background: #F3EBDD;
            color: #4F3E1F;
        }

        .customer-appointment-workspace .appointment-reschedule-button:focus-visible {
            outline: 2px solid rgba(198, 161, 91, 0.6);
            outline-offset: 2px;
        }

        .customer-appointment-workspace .appointment-form-control:focus {
            border-color: #C6A15B;
            outline: none;
            box-shadow: 0 0 0 3px rgba(198, 161, 91, 0.17);
        }

        .customer-appointment-workspace .appointment-time-slot {
            border: 1px solid #E2E8F0;
            background: #FFFFFF;
            color: #334155;
            transition: border-color 150ms ease, background-color 150ms ease, color 150ms ease;
        }

        .customer-appointment-workspace .appointment-time-slot:not(:disabled):hover,
        .customer-appointment-workspace .appointment-time-slot[aria-pressed="true"] {
            border-color: #C6A15B;
            background: #FAF6ED;
            color: #725722;
        }

        .customer-appointment-workspace .appointment-time-slot:disabled {
            border-color: #E2E8F0;
            background: #F1F5F9;
            color: #94A3B8;
            cursor: not-allowed;
        }

        .customer-workspace .cw-button-danger {
            border-color: #FECDD3;
            background: #FFF1F2;
            color: #BE123C;
        }

        .customer-workspace .cw-button-danger:hover {
            border-color: #FDA4AF;
            background: #FFE4E6;
        }

        .customer-workspace .cw-modal {
            width: min(42rem, calc(100vw - 2rem));
            max-width: calc(100vw - 2rem);
            max-height: calc(100dvh - 2rem);
            overflow-y: auto;
            margin: auto;
            padding: clamp(1.25rem, 3vw, 2rem);
            border: 1px solid var(--el-line);
            border-radius: 1.1rem;
            background: #FFFFFF;
            color: var(--el-text);
            box-shadow: 0 24px 70px rgba(15, 23, 42, 0.28);
        }

        .customer-workspace .cw-modal::backdrop {
            background: rgba(15, 23, 42, 0.58);
            backdrop-filter: blur(3px);
        }

        .customer-workspace .cw-modal-header {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 1rem;
        }

        .customer-workspace .cw-modal-title {
            margin: 0;
            color: var(--el-navy);
            font-size: 1.25rem;
            font-weight: 700;
        }

        .customer-workspace .cw-modal-description {
            margin: 0.4rem 0 0;
            color: var(--el-muted);
            font-size: 0.88rem;
            line-height: 1.6;
        }

        .customer-workspace .cw-modal-close {
            display: inline-flex;
            width: 40px;
            height: 40px;
            flex: 0 0 40px;
            align-items: center;
            justify-content: center;
            border: 1px solid var(--el-line);
            border-radius: 999px;
            background: #FFFFFF;
            color: var(--el-navy);
            font-size: 1.4rem;
            cursor: pointer;
        }

        .customer-workspace .cw-modal-close:focus-visible {
            outline: 3px solid rgba(198, 161, 91, 0.48);
            outline-offset: 2px;
        }

        .customer-appointment-workspace #appointment-reschedule-modal.cw-modal {
            width: min(48rem, calc(100vw - 2rem));
            padding: clamp(1.35rem, 4vw, 2.5rem);
            border-color: #E8E0D2;
            border-top: 3px solid var(--el-accent);
            border-radius: 1.4rem;
            background: linear-gradient(145deg, #FFFEFC 0%, #FFFFFF 72%);
            box-shadow: 0 32px 90px rgba(15, 23, 42, 0.26);
        }

        .customer-appointment-workspace #appointment-reschedule-modal::backdrop {
            background: rgba(15, 23, 42, 0.68);
            backdrop-filter: blur(6px);
        }

        .customer-appointment-workspace #appointment-reschedule-modal .cw-modal-title {
            font-family: Georgia, "Times New Roman", serif;
            font-size: clamp(1.45rem, 3vw, 1.8rem);
            font-weight: 600;
            line-height: 1.2;
        }

        .customer-appointment-workspace #appointment-reschedule-modal .cw-modal-close {
            border-color: #E8E0D2;
            background: #FAF8F4;
            transition: background-color 160ms ease, border-color 160ms ease, color 160ms ease;
        }

        .customer-appointment-workspace #appointment-reschedule-modal .cw-modal-close:hover {
            border-color: rgba(198, 161, 91, 0.55);
            background: #F3EBDD;
            color: #806332;
        }

        .customer-appointment-workspace #appointment-reschedule-modal label,
        .customer-appointment-workspace #appointment-reschedule-modal legend {
            color: #394354;
            font-size: 0.69rem;
            font-weight: 800;
            letter-spacing: 0.1em;
            text-transform: uppercase;
        }

        .customer-appointment-workspace #appointment-reschedule-modal .appointment-form-control {
            min-height: 48px;
            padding: 0.78rem 0.85rem;
            border-color: #E7E1D7;
            border-radius: 0.85rem;
            box-shadow: 0 2px 6px rgba(15, 23, 42, 0.025);
            transition: border-color 160ms ease, box-shadow 160ms ease;
        }

        .customer-appointment-workspace #appointment-reschedule-modal .appointment-form-control:focus {
            border-color: #B9965C;
            box-shadow: 0 0 0 4px rgba(198, 161, 91, 0.16);
        }

        .customer-appointment-workspace #appointment-reschedule-modal textarea.appointment-form-control {
            min-height: 7.5rem;
        }

        .customer-appointment-workspace #appointment-reschedule-modal .appointment-time-slot {
            min-height: 3.1rem;
            border-color: #E7E1D7;
            border-radius: 0.75rem;
            color: #172033;
            font-size: 0.76rem;
            line-height: 1.25;
            padding: 0.55rem 0.4rem;
            text-align: center;
        }

        .customer-appointment-workspace #appointment-reschedule-modal .appointment-time-slot:hover:not(:disabled) {
            transform: translateY(-1px);
            border-color: #B9965C;
            background: #FAF6EE;
            box-shadow: 0 4px 12px rgba(15, 23, 42, 0.07);
        }

        .customer-appointment-workspace #appointment-reschedule-modal .appointment-time-slot[aria-pressed="true"] {
            border-color: #172033;
            background: #172033;
            box-shadow: 0 0 0 3px rgba(198, 161, 91, 0.2);
            color: #FFFFFF;
        }

        .customer-appointment-workspace #appointment-reschedule-modal .appointment-time-slot:disabled {
            border-color: #E7E5E1;
            background: #F5F4F1;
            color: #98958E;
        }

        .customer-appointment-workspace #appointment-reschedule-modal .cw-button-ghost {
            border-color: #E8E0D2;
            background: #FAF8F4;
            color: #172033;
        }

        .customer-appointment-workspace #appointment-reschedule-modal .cw-button-ghost:hover {
            border-color: #D9C69F;
            background: #F3EBDD;
            color: #4F3E1F;
        }

        .customer-appointment-workspace #appointment-reschedule-modal .cw-button:not(.cw-button-ghost) {
            min-height: 3.4rem;
            border-color: #172033;
            border-radius: 0.85rem;
            background: #172033;
            box-shadow: 0 8px 18px rgba(23, 32, 51, 0.14);
            color: #FFFFFF;
            letter-spacing: 0.01em;
        }

        .customer-appointment-workspace #appointment-reschedule-modal .cw-button:not(.cw-button-ghost):hover {
            border-color: #263650;
            background: #263650;
        }

        .customer-appointment-workspace #appointment-reschedule-modal .appointment-reschedule-actions {
            margin-top: 0.2rem;
            padding-top: 1rem;
            border-top: 1px solid #EEE7DB;
        }
    </style>
@endpush

@section('content')
    @php
        $roleSlug = $roleSlug ?? request()->route('roleSlug');
        $property = $appointment->propertyForDisplay();
        $hasLinkedProperty = $appointment->property_id !== null
            || $appointment->inquiry?->propertyListing?->property_id !== null;
        $propertyUnavailable = $hasLinkedProperty && $property === null;
        $agent = $appointment->assignedAgent();
        $activeAgentId = (int) ($appointment->assignedAgentId() ?? 0);
        $pendingProposal = $appointment->pendingProposal;
        $hasPendingCustomerRescheduleRequest = $appointment->proposals->contains(
            fn ($proposal) => $proposal->direction === \App\Models\AppointmentProposal::DIRECTION_CUSTOMER
                && $proposal->status === \App\Models\AppointmentProposal::STATUS_PENDING
        );
        $showPendingRescheduleStatus = $hasPendingCustomerRescheduleRequest
            && in_array($appointment->status, [
                \App\Models\Appointment::STATUS_CONFIRMED,
                \App\Models\Appointment::STATUS_RESCHEDULED,
            ], true);
        $displayStatusLabel = $showPendingRescheduleStatus
            ? 'Request Reschedule'
            : \Illuminate\Support\Str::headline($appointment->status ?: 'Unknown');
        $hasPendingCurrentAgentCounterProposal = $agent !== null
            && (bool) $agent->is_active
            && $appointment->proposals->contains(
                fn ($proposal) => $proposal->direction === \App\Models\AppointmentProposal::DIRECTION_AGENT
                    && $proposal->status === \App\Models\AppointmentProposal::STATUS_PENDING
                    && (int) $proposal->proposed_by === $activeAgentId
            );
        $canRequestCancellation = ! $propertyUnavailable
            && in_array($appointment->status, [
                    \App\Models\Appointment::STATUS_CONFIRMED,
                    \App\Models\Appointment::STATUS_RESCHEDULED,
                ], true);
        $canRequestReschedule = ! $propertyUnavailable
            && in_array($appointment->status, [
                    \App\Models\Appointment::STATUS_CONFIRMED,
                    \App\Models\Appointment::STATUS_RESCHEDULED,
                ], true)
            && $appointment->scheduled_at?->isFuture()
            && $agent !== null
            && (bool) $agent->is_active
            && ! $hasPendingCurrentAgentCounterProposal
            && ! $hasPendingCustomerRescheduleRequest;
        $showRescheduleModal = $canRequestReschedule
            && old('appointment_request_form') === 'reschedule';
        $showCancellationModal = $canRequestCancellation
            && old('appointment_request_form') === 'cancellation';
        $hasAppointmentActions = $canRequestReschedule
            || $canRequestCancellation
            || $appointment->status === \App\Models\Appointment::STATUS_CANCELLATION_PENDING;
    @endphp

    <div class="customer-workspace customer-appointment-workspace">
        <section class="cw-hero" aria-labelledby="appointment-heading">
            <div>
                <p class="cw-eyebrow">
                    <span class="cw-eyebrow-line" aria-hidden="true"></span>
                    Appointment #{{ $appointment->id }}
                </p>
                <h1 id="appointment-heading" class="cw-title">
                    Appointment Details
                </h1>
                <p class="cw-subtitle">
                    Review your appointment details and respond to any alternative time proposed
                    by your advisor.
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

        @if ($errors->any())
            <div class="cw-panel border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800" role="alert">
                <p class="font-semibold">We couldn't process your request.</p>
                <ul class="mt-1 list-inside list-disc">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if ($propertyUnavailable)
            <div class="rounded-xl border border-amber-200 bg-amber-50 px-5 py-4 text-sm leading-6 text-amber-900">
                Appointment actions are unavailable because this property is no longer available. Contact
                {{ $agencyName }} if you need assistance.
            </div>
        @endif

        <div class="cw-panel">
            <div class="cw-panel-head">
                <div>
                    <h2 class="cw-panel-title">Current Appointment</h2>
                    <p class="cw-panel-note">Reference #{{ $appointment->id }}</p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <span class="text-xs font-semibold text-slate-600">Appointment Status</span>
                    <x-customer.status-badge
                        :status="$showPendingRescheduleStatus ? 'request_reschedule' : $appointment->status"
                        :appointment="true"
                    />
                </div>
            </div>

            <div class="cw-detail-grid">
                <div class="cw-detail-block">
                    <span class="cw-detail-label">Appointment Status</span>
                    <span class="cw-detail-value">{{ $displayStatusLabel }}</span>
                </div>

                <div class="cw-detail-block">
                    <span class="cw-detail-label">Current appointment date and time</span>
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
            </div>

            <div class="appointment-detail-sections grid border-t border-slate-100 md:grid-cols-2">
                <section class="appointment-detail-section min-w-0" aria-labelledby="appointment-property-heading">
                    <div class="cw-panel-head">
                        <div>
                            <h3 id="appointment-property-heading" class="cw-panel-title">Property</h3>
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
                            <span class="cw-detail-value">{{ $property?->address?->formattedLocation() ?: 'Location on request' }}</span>
                        </div>
                    </div>
                </section>

                <section
                    class="appointment-detail-section min-w-0 border-t border-slate-100 md:border-l md:border-t-0"
                    aria-labelledby="appointment-advisor-heading"
                >
                    <div class="cw-panel-head">
                        <div>
                            <h3 id="appointment-advisor-heading" class="cw-panel-title">Assigned advisor</h3>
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
                </section>
            </div>

            @if ($appointment->customer_message)
                <div class="appointment-customer-message border-t border-slate-100 px-5 py-4">
                    <p class="cw-detail-label">Additional message</p>
                    <p class="mt-2 whitespace-pre-line text-sm leading-6 text-slate-700">{{ $appointment->customer_message }}</p>
                </div>
            @endif
        </div>

        @if ($hasAppointmentActions)
            <div class="appointment-action-grid grid gap-4 lg:grid-cols-2">
        @endif

        @if ($canRequestReschedule)
            <section class="cw-panel" aria-labelledby="appointment-reschedule-heading">
                <div class="flex h-full flex-col items-start justify-between gap-4 p-5 sm:flex-row sm:items-center">
                    <div class="min-w-0">
                        <h2 id="appointment-reschedule-heading" class="cw-panel-title">Request a new appointment time</h2>
                        <p class="cw-panel-note">
                            Your current appointment remains unchanged until your assigned Agent reviews your request.
                        </p>
                    </div>
                    <button
                        type="button"
                        class="cw-button appointment-reschedule-button shrink-0 whitespace-nowrap"
                        data-appointment-modal-open="appointment-reschedule-modal"
                    >
                        Choose a new time
                    </button>
                </div>
            </section>

            <dialog
                id="appointment-reschedule-modal"
                class="cw-modal"
                aria-labelledby="appointment-reschedule-modal-heading"
            >
                <div class="cw-modal-header">
                    <div>
                        <h2 id="appointment-reschedule-modal-heading" class="cw-modal-title">Request a new appointment time</h2>
                        <p class="cw-modal-description">
                            Your current appointment remains unchanged until your assigned Agent reviews your request.
                        </p>
                    </div>
                    <button
                        type="button"
                        class="cw-modal-close"
                        data-appointment-modal-close
                        aria-label="Close reschedule request form"
                    >&times;</button>
                </div>

                <form
                    method="POST"
                    action="{{ route('role.customer-appointments.reschedule-requests.store', [
                        'roleSlug' => $roleSlug,
                        'appointment' => $appointment->id,
                    ]) }}"
                    data-reschedule-availability-url="{{ route('role.customer-appointments.reschedule-requests.availability', [
                        'roleSlug' => $roleSlug,
                        'appointment' => $appointment->id,
                    ]) }}"
                    data-restore-date="{{ old('appointment_request_form') === 'reschedule' ? substr((string) old('requested_datetime'), 0, 10) : '' }}"
                    data-restore-time="{{ old('appointment_request_form') === 'reschedule' ? substr((string) old('requested_datetime'), 11, 5) : '' }}"
                    class="mt-5 space-y-4"
                >
                    @csrf
                    <input type="hidden" name="appointment_request_form" value="reschedule">
                    <input id="requested-datetime" type="hidden" name="requested_datetime">

                    <div>
                        <label for="requested-date" class="mb-2 block text-sm font-semibold text-[#0F172A]">
                            Preferred date <span class="text-rose-600" aria-hidden="true">*</span>
                        </label>
                        <input
                            id="requested-date"
                            type="date"
                            value="{{ old('appointment_request_form') === 'reschedule' ? substr((string) old('requested_datetime'), 0, 10) : '' }}"
                            min="{{ now()->toDateString() }}"
                            required
                            class="appointment-form-control block w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm text-slate-800 focus:outline-none"
                        >
                        <x-input-error :messages="$errors->get('requested_datetime')" class="mt-2" />
                    </div>

                    <fieldset>
                        <legend class="mb-2 block text-sm font-semibold text-[#0F172A]">
                            Available appointment times ({{ max(1, (int) ($appointment->duration_minutes ?? 60)) }} minutes)
                            <span class="text-rose-600" aria-hidden="true">*</span>
                        </legend>
                        <div
                            id="reschedule-time-slots"
                            class="grid grid-cols-2 gap-2 sm:grid-cols-4"
                            aria-label="Available appointment times"
                        ></div>
                        <p
                            id="reschedule-availability-message"
                            class="mt-2 text-sm text-slate-500"
                            role="status"
                            aria-live="polite"
                        >Choose a date to view available time slots.</p>
                    </fieldset>

                    <div>
                        <label for="reschedule-reason" class="mb-2 block text-sm font-semibold text-[#0F172A]">
                            Reason for the request <span class="text-rose-600" aria-hidden="true">*</span>
                        </label>
                        <textarea
                            id="reschedule-reason"
                            name="reason"
                            rows="4"
                            maxlength="2000"
                            required
                            class="appointment-form-control block w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm text-slate-800 focus:outline-none"
                        >{{ old('appointment_request_form') === 'reschedule' ? old('reason') : '' }}</textarea>
                        @if (old('appointment_request_form') === 'reschedule')
                            <x-input-error :messages="$errors->get('reason')" class="mt-2" />
                        @endif
                        <p class="mt-2 text-xs text-slate-500">Maximum 2,000 characters.</p>
                    </div>

                    <div class="appointment-reschedule-actions flex flex-wrap justify-end gap-3 pt-1">
                        <button type="button" class="cw-button cw-button-ghost" data-appointment-modal-close>
                            Keep Appointment
                        </button>
                        <button type="submit" class="cw-button">
                            Send Reschedule Request
                        </button>
                    </div>
                </form>
            </dialog>
        @endif

        @if ($appointment->status === \App\Models\Appointment::STATUS_CANCELLATION_PENDING)
            <section class="cw-panel border border-amber-200 bg-amber-50" aria-labelledby="appointment-cancellation-pending-heading">
                <div class="flex h-full flex-col items-start justify-between gap-4 p-5">
                    <div>
                        <h2 id="appointment-cancellation-pending-heading" class="cw-panel-title">Cancellation request pending</h2>
                        <p class="mt-2 text-sm text-amber-900">
                            Your appointment remains active until
                            {{ $agent && $agent->is_active && $agent->hasRole('Agent') ? 'your assigned Agent' : 'an Admin' }}
                            reviews your request.
                        </p>
                        @if ($appointment->cancellation_reason)
                            <p class="mt-2 whitespace-pre-line text-sm text-amber-900">
                                <span class="font-semibold">Your reason:</span> {{ $appointment->cancellation_reason }}
                            </p>
                        @endif
                    </div>
                </div>
            </section>
        @elseif ($canRequestCancellation)
            <section class="cw-panel" aria-labelledby="appointment-cancellation-heading">
                <div class="flex h-full flex-col items-start justify-between gap-4 p-5 sm:flex-row sm:items-center">
                    <div class="min-w-0">
                        <h2 id="appointment-cancellation-heading" class="cw-panel-title">Request appointment cancellation</h2>
                        <p class="cw-panel-note">Your appointment will remain active until your Agent or an Admin reviews this request.</p>
                    </div>
                    <button
                        type="button"
                        class="inline-flex shrink-0 items-center justify-center whitespace-nowrap rounded-lg border border-rose-200 bg-rose-50 px-4 py-2 text-sm font-semibold text-rose-700 transition hover:bg-rose-100 focus:outline-none focus:ring-2 focus:ring-rose-300"
                        data-appointment-modal-open="appointment-cancellation-modal"
                    >
                        Request Cancellation
                    </button>
                </div>
            </section>

            <dialog
                id="appointment-cancellation-modal"
                class="cw-modal"
                aria-labelledby="appointment-cancellation-modal-heading"
            >
                <div class="cw-modal-header">
                    <div>
                        <h2 id="appointment-cancellation-modal-heading" class="cw-modal-title">Request appointment cancellation</h2>
                        <p class="cw-modal-description">
                            Your appointment will remain active until your Agent or an Admin reviews this request.
                        </p>
                    </div>
                    <button
                        type="button"
                        class="cw-modal-close"
                        data-appointment-modal-close
                        aria-label="Close cancellation request form"
                    >&times;</button>
                </div>

                <form
                    method="POST"
                    action="{{ route('role.customer-appointments.cancel', [
                        'roleSlug' => $roleSlug,
                        'appointment' => $appointment->id,
                    ]) }}"
                    class="mt-5 space-y-4"
                >
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="appointment_request_form" value="cancellation">

                    <div>
                        <label for="cancellation-reason" class="mb-2 block text-sm font-semibold text-[#0F172A]">
                            Cancellation reason <span class="text-rose-600" aria-hidden="true">*</span>
                        </label>
                        <textarea
                            id="cancellation-reason"
                            name="reason"
                            rows="4"
                            maxlength="2000"
                            required
                            class="appointment-form-control block w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm text-slate-800 focus:border-rose-400 focus:outline-none focus:ring-2 focus:ring-rose-100"
                        >{{ old('appointment_request_form') === 'cancellation' ? old('reason') : '' }}</textarea>
                        @if (old('appointment_request_form') === 'cancellation')
                            <x-input-error :messages="$errors->get('reason')" class="mt-2" />
                        @endif
                        <p class="mt-2 text-xs text-slate-500">Maximum 2,000 characters.</p>
                    </div>

                    <div class="flex flex-wrap justify-end gap-3 pt-1">
                        <button type="button" class="cw-button cw-button-ghost" data-appointment-modal-close>
                            Keep Appointment
                        </button>
                        <button
                            type="submit"
                            class="inline-flex items-center justify-center rounded-lg border border-rose-200 bg-rose-50 px-4 py-2 text-sm font-semibold text-rose-700 transition hover:bg-rose-100 focus:outline-none focus:ring-2 focus:ring-rose-300"
                        >
                            Send Cancellation Request
                        </button>
                    </div>
                </form>
            </dialog>
        @endif

        @if ($hasAppointmentActions)
            </div>
        @endif

        @if ($appointment->proposals->isNotEmpty())
            <section class="cw-panel" aria-labelledby="appointment-proposals-heading">
                <div class="cw-panel-head">
                    <div>
                        <h2 id="appointment-proposals-heading" class="cw-panel-title">Reschedule Requests</h2>
                        <p class="cw-panel-note">Review your reschedule requests and alternative times from your advisor.</p>
                    </div>
                </div>

                <div class="space-y-4 p-5">
                    @foreach ($appointment->proposals as $proposal)
                        @php
                            $isCustomerRescheduleRequest = $proposal->direction
                                === \App\Models\AppointmentProposal::DIRECTION_CUSTOMER;
                            $isAgentCounterProposal = $proposal->direction
                                === \App\Models\AppointmentProposal::DIRECTION_AGENT
                                && in_array($appointment->status, [
                                    \App\Models\Appointment::STATUS_REQUESTED,
                                    \App\Models\Appointment::STATUS_ASSIGNED,
                                    \App\Models\Appointment::STATUS_PENDING_CONFIRMATION,
                                    \App\Models\Appointment::STATUS_CONFIRMED,
                                    \App\Models\Appointment::STATUS_RESCHEDULED,
                                ], true);
                            $isInvalidatedAgentCounterProposal = $isAgentCounterProposal
                                && $proposal->status === \App\Models\AppointmentProposal::STATUS_DECLINED
                                && $appointment->statusHistories->contains(
                                    fn ($history) => \Illuminate\Support\Str::startsWith(
                                        (string) $history->counter_proposal_invalidation_reference,
                                        'Agent counter-proposal invalidated: proposal #'.$proposal->id.' '
                                    )
                                );
                            $isStaleAgentCounterProposal = $isAgentCounterProposal
                                && $proposal->status === \App\Models\AppointmentProposal::STATUS_PENDING
                                && (
                                    ! (bool) $agent?->is_active
                                    || $activeAgentId < 1
                                    || (int) $proposal->proposed_by !== $activeAgentId
                                );
                            $canRespondToCounterProposal = $isAgentCounterProposal
                                && ! $propertyUnavailable
                                && $proposal->status === \App\Models\AppointmentProposal::STATUS_PENDING
                                && $pendingProposal?->is($proposal)
                                && in_array($appointment->status, [
                                    \App\Models\Appointment::STATUS_CONFIRMED,
                                    \App\Models\Appointment::STATUS_RESCHEDULED,
                                ], true)
                                && $appointment->scheduled_at?->isFuture()
                                && $activeAgentId > 0
                                && (int) $proposal->proposed_by === $activeAgentId
                                && (bool) $agent?->is_active;
                            $customerRequestStatusLabel = match ($proposal->status) {
                                \App\Models\AppointmentProposal::STATUS_PENDING => 'Awaiting Agent Approval',
                                \App\Models\AppointmentProposal::STATUS_APPROVED,
                                \App\Models\AppointmentProposal::STATUS_ACCEPTED => 'Approved',
                                \App\Models\AppointmentProposal::STATUS_REJECTED,
                                \App\Models\AppointmentProposal::STATUS_DECLINED => 'Rejected',
                                default => \Illuminate\Support\Str::headline($proposal->status),
                            };
                            $customerRequestStatusClasses = match ($proposal->status) {
                                \App\Models\AppointmentProposal::STATUS_PENDING => 'border-amber-200 bg-amber-50 text-amber-700',
                                \App\Models\AppointmentProposal::STATUS_APPROVED,
                                \App\Models\AppointmentProposal::STATUS_ACCEPTED => 'border-emerald-200 bg-emerald-50 text-emerald-700',
                                \App\Models\AppointmentProposal::STATUS_REJECTED,
                                \App\Models\AppointmentProposal::STATUS_DECLINED => 'border-rose-200 bg-rose-50 text-rose-700',
                                default => 'border-slate-200 bg-slate-50 text-slate-700',
                            };
                        @endphp
                        <article class="appointment-proposal-card rounded-xl border border-[#E2E8F0] bg-[#F8F9FA] p-4 sm:p-5">
                            <div class="flex flex-wrap items-start justify-between gap-3">
                                <div>
                                    @unless ($isCustomerRescheduleRequest)
                                        <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">
                                            {{ $isAgentCounterProposal ? 'Counter-proposed date and time' : 'Proposed date and time' }}
                                        </p>
                                        <p class="mt-1 text-base font-semibold text-[#0F172A]">
                                            {{ $proposal->proposed_datetime->format('l, M j, Y \a\t g:i A') }}
                                        </p>
                                    @endunless
                                    <p class="mt-1 text-xs text-slate-500">
                                        {{ $isCustomerRescheduleRequest
                                            ? 'Requested by you'
                                            : (($isAgentCounterProposal ? 'Counter-proposed by ' : 'Proposed by ')
                                                .($proposal->proposedBy?->name ?: 'Your advisor')) }}
                                    </p>
                                </div>
                                @if ($isInvalidatedAgentCounterProposal)
                                    <span class="inline-flex items-center rounded-full bg-amber-100 px-3 py-1 text-xs font-semibold text-amber-800">
                                        Invalidated
                                    </span>
                                @elseif ($isStaleAgentCounterProposal)
                                    <span class="inline-flex items-center rounded-full bg-amber-100 px-3 py-1 text-xs font-semibold text-amber-800">
                                        No longer valid
                                    </span>
                                @elseif ($isCustomerRescheduleRequest)
                                    <span class="inline-flex items-center rounded-full border px-2.5 py-1 text-xs font-semibold {{ $customerRequestStatusClasses }}">
                                        {{ $customerRequestStatusLabel }}
                                    </span>
                                @else
                                    <x-customer.status-badge :status="$proposal->status" />
                                @endif
                            </div>

                            @if ($isCustomerRescheduleRequest)
                                <div class="mt-4 grid gap-3 sm:grid-cols-2">
                                    <div class="appointment-proposal-date rounded-lg border border-slate-200 bg-white p-3">
                                        <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">
                                            Current Appointment Date and Time
                                        </p>
                                        <p class="mt-1 text-sm font-semibold text-[#0F172A]">
                                            {{ $appointment->scheduled_at?->format('l, M j, Y \a\t g:i A') ?? 'Not scheduled yet' }}
                                        </p>
                                    </div>
                                    <div class="appointment-proposal-date appointment-proposal-date-requested rounded-lg border border-blue-200 bg-blue-50 p-3">
                                        <p class="text-xs font-semibold uppercase tracking-wider text-blue-700">
                                            Requested New Date and Time
                                        </p>
                                        <p class="mt-1 text-sm font-semibold text-[#0F172A]">
                                            {{ $proposal->proposed_datetime->format('l, M j, Y \a\t g:i A') }}
                                        </p>
                                    </div>
                                </div>
                            @endif

                            @if ($isInvalidatedAgentCounterProposal || $isStaleAgentCounterProposal)
                                <p class="mt-3 text-sm font-medium text-amber-800">
                                    This counter-proposal is no longer valid because it is not from your current active Agent.
                                    @if ($agent !== null && $agent->is_active)
                                        You can submit a new rescheduling request.
                                    @else
                                        Please wait until an active Agent is assigned before requesting a new time.
                                    @endif
                                </p>
                            @endif

                            @if ($isCustomerRescheduleRequest && $proposal->status === \App\Models\AppointmentProposal::STATUS_PENDING)
                                <p class="mt-3 text-sm font-medium text-blue-700">
                                    @if ($propertyUnavailable)
                                        This request cannot be reviewed because the property is no longer available.
                                    @else
                                        Waiting for your assigned Agent to review this request.
                                    @endif
                                </p>
                            @endif

                            @if ($proposal->message)
                                <p class="mt-3 whitespace-pre-line text-sm leading-6 text-slate-700">{{ $proposal->message }}</p>
                            @endif
                            @if (
                                $isCustomerRescheduleRequest
                                && in_array($proposal->status, [
                                    \App\Models\AppointmentProposal::STATUS_REJECTED,
                                    \App\Models\AppointmentProposal::STATUS_DECLINED,
                                ], true)
                                && $proposal->response_reason
                            )
                                <p class="mt-3 whitespace-pre-line text-sm text-rose-800">
                                    <span class="font-semibold">Agent response reason:</span>
                                    {{ $proposal->response_reason }}
                                </p>
                            @endif

                            @if (
                                $proposal->direction === \App\Models\AppointmentProposal::DIRECTION_AGENT
                                && ! $propertyUnavailable
                                &&
                                $proposal->status === \App\Models\AppointmentProposal::STATUS_PENDING
                                && $appointment->status === \App\Models\Appointment::STATUS_PENDING_CONFIRMATION
                                && $pendingProposal?->is($proposal)
                            )
                                <form
                                    method="POST"
                                    action="{{ route('role.customer-appointments.proposals.respond', [
                                        'roleSlug' => $roleSlug,
                                        'appointment' => $appointment->id,
                                        'proposal' => $proposal->id,
                                    ]) }}"
                                    class="mt-4 flex flex-col gap-2 sm:flex-row"
                                >
                                    @csrf
                                    <button
                                        type="submit"
                                        name="decision"
                                        value="accepted"
                                        class="cw-button w-full justify-center sm:w-auto"
                                    >
                                        Accept Proposal
                                    </button>
                                    <button
                                        type="submit"
                                        name="decision"
                                        value="declined"
                                        class="cw-button cw-button-ghost w-full justify-center sm:w-auto"
                                    >
                                        Decline Proposal
                                    </button>
                                </form>
                            @endif

                            @if ($canRespondToCounterProposal)
                                <div class="mt-4 border-t border-[#E2E8F0] pt-4">
                                    <p class="text-sm font-semibold text-[#0F172A]">
                                        Respond to your Agent's counter-proposal
                                    </p>
                                    <div class="mt-3 flex flex-col gap-3">
                                        @if ($proposal->proposed_datetime?->isFuture())
                                            <form
                                                method="POST"
                                                action="{{ route('role.customer-appointments.reschedule-counter-proposals.respond', [
                                                    'roleSlug' => $roleSlug,
                                                    'appointment' => $appointment->id,
                                                    'proposal' => $proposal->id,
                                                ]) }}"
                                                onsubmit="return confirm('Accept this counter-proposed appointment time?');"
                                            >
                                                @csrf
                                                <input type="hidden" name="decision" value="accepted">
                                                <button type="submit" class="cw-button">
                                                    Accept Counter-proposal
                                                </button>
                                            </form>
                                        @else
                                            <p class="text-xs font-medium text-amber-700">
                                                This proposed time has passed and cannot be accepted.
                                            </p>
                                        @endif

                                        <form
                                            method="POST"
                                            action="{{ route('role.customer-appointments.reschedule-counter-proposals.respond', [
                                                'roleSlug' => $roleSlug,
                                                'appointment' => $appointment->id,
                                                'proposal' => $proposal->id,
                                            ]) }}"
                                            class="rounded-xl border border-slate-200 bg-white p-4"
                                        >
                                            @csrf
                                            <input type="hidden" name="decision" value="declined">
                                            <label for="counter-decline-reason-{{ $proposal->id }}" class="mb-2 block text-sm font-semibold text-[#0F172A]">
                                                Reason for declining <span class="text-rose-600" aria-hidden="true">*</span>
                                            </label>
                                            <textarea
                                                id="counter-decline-reason-{{ $proposal->id }}"
                                                name="reason"
                                                rows="3"
                                                maxlength="2000"
                                                required
                                                class="block w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm text-slate-800 focus:border-rose-400 focus:outline-none focus:ring-2 focus:ring-rose-100"
                                            >{{ old('reason') }}</textarea>
                                            <x-input-error :messages="$errors->get('reason')" class="mt-2" />
                                            <p class="mt-2 text-xs text-slate-500">Maximum 2,000 characters.</p>
                                            <button type="submit" class="cw-button cw-button-danger mt-3">
                                                Decline Counter-proposal
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            @endif
                        </article>
                    @endforeach
                </div>
            </section>
        @endif

        <section class="cw-panel" aria-labelledby="appointment-history-heading">
            <div class="cw-panel-head">
                <div>
                    <h2 id="appointment-history-heading" class="cw-panel-title">Appointment history</h2>
                    <p class="cw-panel-note">Status and schedule decisions for this appointment.</p>
                </div>
            </div>
            <div class="space-y-4 p-5">
                @forelse ($appointment->statusHistories as $history)
                    <article class="appointment-history-item border-l-2 border-[#E2E8F0] pl-4">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <p class="text-sm font-semibold text-[#0F172A]">
                                {{ $history->previous_status ? \Illuminate\Support\Str::headline($history->previous_status) : 'Initial status' }}
                                <span class="mx-1 text-slate-400">&rarr;</span>
                                {{ \Illuminate\Support\Str::headline($history->new_status) }}
                            </p>
                            @if ($history->created_at)
                                <time class="text-xs text-slate-500" datetime="{{ $history->created_at->toIso8601String() }}">
                                    {{ $history->created_at->format('M j, Y g:i A') }}
                                </time>
                            @endif
                        </div>
                        @if ($history->previous_scheduled_at || $history->new_scheduled_at)
                            <p class="mt-2 text-xs text-slate-600">
                                Schedule:
                                {{ $history->previous_scheduled_at?->format('M j, Y g:i A') ?? 'Not scheduled' }}
                                <span class="mx-1 text-slate-400">&rarr;</span>
                                {{ $history->new_scheduled_at?->format('M j, Y g:i A') ?? 'Not scheduled' }}
                            </p>
                        @endif
                        @if ($history->customer_visible_reason)
                            <p class="mt-2 text-sm text-rose-800">
                                <span class="font-semibold">Reason:</span>
                                {{ $history->customer_visible_reason }}
                            </p>
                        @endif
                    </article>
                @empty
                    <p class="text-sm text-slate-500">No appointment history recorded.</p>
                @endforelse
            </div>
        </section>
    </div>
@endsection

@section('scripts')
    <script>
        (() => {
            const openModal = (id) => {
                const modal = document.getElementById(id);
                if (modal instanceof HTMLDialogElement && !modal.open) {
                    modal.showModal();
                }
            };

            document.querySelectorAll('[data-appointment-modal-open]').forEach((button) => {
                button.addEventListener('click', () => openModal(button.dataset.appointmentModalOpen));
            });

            document.querySelectorAll('.cw-modal').forEach((modal) => {
                modal.querySelectorAll('[data-appointment-modal-close]').forEach((button) => {
                    button.addEventListener('click', () => modal.close());
                });

                modal.addEventListener('click', (event) => {
                    if (event.target === modal) {
                        modal.close();
                    }
                });
            });

            @if ($showRescheduleModal)
                openModal('appointment-reschedule-modal');
            @endif

            @if ($showCancellationModal)
                openModal('appointment-cancellation-modal');
            @endif

            const rescheduleForm = document.querySelector('[data-reschedule-availability-url]');
            if (rescheduleForm instanceof HTMLFormElement) {
                const dateInput = rescheduleForm.querySelector('#requested-date');
                const requestedDateTime = rescheduleForm.querySelector('#requested-datetime');
                const slotsContainer = rescheduleForm.querySelector('#reschedule-time-slots');
                const availabilityMessage = rescheduleForm.querySelector('#reschedule-availability-message');
                let restoreDate = rescheduleForm.dataset.restoreDate || '';
                let restoreTime = rescheduleForm.dataset.restoreTime || '';
                let activeRequest;

                const clearSelection = () => {
                    requestedDateTime.value = '';
                    slotsContainer.querySelectorAll('button').forEach((button) => {
                        button.setAttribute('aria-pressed', 'false');
                    });
                };

                const loadSlots = async () => {
                    clearSelection();
                    slotsContainer.replaceChildren();
                    if (!dateInput.value) {
                        availabilityMessage.textContent = 'Choose a date to view available time slots.';
                        return;
                    }

                    if (activeRequest) {
                        activeRequest.abort();
                    }
                    activeRequest = new AbortController();
                    availabilityMessage.textContent = 'Loading available times…';

                    const url = new URL(rescheduleForm.dataset.rescheduleAvailabilityUrl, window.location.origin);
                    url.searchParams.set('date', dateInput.value);

                    try {
                        const response = await fetch(url, {
                            headers: { Accept: 'application/json' },
                            credentials: 'same-origin',
                            signal: activeRequest.signal,
                        });
                        if (!response.ok) {
                            throw new Error(`Availability request failed with status ${response.status}.`);
                        }

                        const availability = await response.json();
                        if (!Array.isArray(availability.slots)) {
                            throw new Error('Availability response did not contain a valid slot list.');
                        }

                        availability.slots.forEach((slot) => {
                            if (
                                typeof slot.time !== 'string'
                                || !/^\d{2}:\d{2}$/.test(slot.time)
                                || typeof slot.label !== 'string'
                                || typeof slot.available !== 'boolean'
                            ) {
                                throw new Error('Availability response contained an invalid time slot.');
                            }

                            const button = document.createElement('button');
                            button.type = 'button';
                            button.className = 'appointment-time-slot rounded-xl px-3 py-2 text-left text-sm font-semibold';
                            button.disabled = !slot.available;
                            button.setAttribute('aria-pressed', 'false');

                            const timeLabel = document.createElement('span');
                            timeLabel.className = 'block';
                            timeLabel.textContent = slot.label;
                            const statusLabel = document.createElement('span');
                            statusLabel.className = 'mt-1 block text-xs font-medium';
                            statusLabel.textContent = slot.available
                                ? 'Available'
                                : slot.reason === 'booked' ? 'Booked' : slot.reason === 'past' ? 'Past' : 'Unavailable';
                            button.append(timeLabel, statusLabel);

                            button.addEventListener('click', () => {
                                slotsContainer.querySelectorAll('button').forEach((item) => {
                                    item.setAttribute('aria-pressed', 'false');
                                });
                                button.setAttribute('aria-pressed', 'true');
                                requestedDateTime.value = `${dateInput.value}T${slot.time}`;
                                availabilityMessage.textContent = `Selected ${slot.label}.`;
                            });
                            slotsContainer.append(button);

                            if (restoreDate === dateInput.value && restoreTime === slot.time && slot.available) {
                                button.click();
                                restoreDate = '';
                                restoreTime = '';
                            }
                        });

                        if (!requestedDateTime.value) {
                            availabilityMessage.textContent = availability.message
                                || 'Select one of the available appointment times.';
                        }
                    } catch (error) {
                        if (error.name === 'AbortError') {
                            return;
                        }
                        console.error('Unable to load reschedule availability.', error);
                        availabilityMessage.textContent = 'Unable to load availability. Please try again.';
                    }
                };

                dateInput.addEventListener('change', () => {
                    restoreDate = '';
                    restoreTime = '';
                    loadSlots();
                });

                rescheduleForm.addEventListener('submit', (event) => {
                    if (!dateInput.value || !requestedDateTime.value) {
                        event.preventDefault();
                        availabilityMessage.textContent = 'Choose an available appointment time before sending your request.';
                        dateInput.focus();
                    }
                });

                if (dateInput.value) {
                    loadSlots();
                }
            }
        })();
    </script>
@endsection
