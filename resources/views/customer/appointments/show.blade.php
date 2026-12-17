@extends('layouts.app')

@section('title', 'Appointment #'.$appointment->id)
@section('description', 'Review your appointment, proposed times, and Agent updates.')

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
        $property = $appointment->propertyForDisplay();
        $agent = $appointment->assignedAgent();
        $activeAgentId = (int) ($appointment->assignedAgentId() ?? 0);
        $pendingProposal = $appointment->pendingProposal;
        $hasPendingCustomerRescheduleRequest = $appointment->proposals->contains(
            fn ($proposal) => $proposal->direction === \App\Models\AppointmentProposal::DIRECTION_CUSTOMER
                && $proposal->status === \App\Models\AppointmentProposal::STATUS_PENDING
        );
        $hasPendingCurrentAgentCounterProposal = $agent !== null
            && (bool) $agent->is_active
            && $appointment->proposals->contains(
                fn ($proposal) => $proposal->direction === \App\Models\AppointmentProposal::DIRECTION_AGENT
                    && $proposal->status === \App\Models\AppointmentProposal::STATUS_PENDING
                    && (int) $proposal->proposed_by === $activeAgentId
            );
        $canRequestCancellation = in_array($appointment->status, [
            \App\Models\Appointment::STATUS_CONFIRMED,
            \App\Models\Appointment::STATUS_RESCHEDULED,
        ], true);
        $canRequestReschedule = in_array($appointment->status, [
            \App\Models\Appointment::STATUS_CONFIRMED,
            \App\Models\Appointment::STATUS_RESCHEDULED,
        ], true)
            && $appointment->scheduled_at?->isFuture()
            && $agent !== null
            && (bool) $agent->is_active
            && ! $hasPendingCurrentAgentCounterProposal
            && ! $hasPendingCustomerRescheduleRequest;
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

        @if (session('status'))
            <div class="cw-panel border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800" role="status">
                {{ session('status') }}
            </div>
        @endif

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

        <div class="cw-panel">
            <div class="cw-panel-head">
                <div>
                    <h2 class="cw-panel-title">Current Appointment</h2>
                    <p class="cw-panel-note">Reference #{{ $appointment->id }}</p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <span class="text-xs font-semibold text-slate-600">Appointment Status</span>
                    <x-customer.status-badge :status="$appointment->status" />
                </div>
            </div>

            <div class="cw-detail-grid">
                <div class="cw-detail-block">
                    <span class="cw-detail-label">Appointment type</span>
                    <span class="cw-detail-value">
                        {{ \Illuminate\Support\Str::headline($appointment->appointment_type ?: 'Appointment') }}
                    </span>
                </div>

                <div class="cw-detail-block">
                    <span class="cw-detail-label">Appointment Status</span>
                    <span class="cw-detail-value">{{ \Illuminate\Support\Str::headline($appointment->status ?: 'Unknown') }}</span>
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

                @if ($appointment->inquiry?->subject)
                    <div class="cw-detail-block">
                        <span class="cw-detail-label">Inquiry</span>
                        <span class="cw-detail-value">{{ $appointment->inquiry->subject }}</span>
                    </div>
                @endif
            </div>

            @if ($appointment->customer_message)
                <div class="border-t border-slate-100 px-5 py-4">
                    <p class="cw-detail-label">Additional message</p>
                    <p class="mt-2 whitespace-pre-line text-sm leading-6 text-slate-700">{{ $appointment->customer_message }}</p>
                </div>
            @endif
        </div>

        @if ($canRequestReschedule)
            <section class="cw-panel" aria-labelledby="appointment-reschedule-heading">
                <div class="cw-panel-head">
                    <div>
                        <h2 id="appointment-reschedule-heading" class="cw-panel-title">Request a new appointment time</h2>
                        <p class="cw-panel-note">
                            Your current appointment remains unchanged until your assigned Agent reviews your request.
                        </p>
                    </div>
                </div>

                <form
                    method="POST"
                    action="{{ route('role.customer-appointments.reschedule-requests.store', [
                        'roleSlug' => $roleSlug,
                        'appointment' => $appointment->id,
                    ]) }}"
                    class="space-y-4 p-5"
                >
                    @csrf

                    <div>
                        <label for="requested-datetime" class="mb-2 block text-sm font-semibold text-[#0F172A]">
                            Preferred date and time <span class="text-rose-600" aria-hidden="true">*</span>
                        </label>
                        <input
                            id="requested-datetime"
                            type="datetime-local"
                            name="requested_datetime"
                            value="{{ old('requested_datetime') }}"
                            min="{{ now()->format('Y-m-d\TH:i') }}"
                            required
                            class="block w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm text-slate-800 focus:border-blue-400 focus:outline-none focus:ring-2 focus:ring-blue-100"
                        >
                        <x-input-error :messages="$errors->get('requested_datetime')" class="mt-2" />
                    </div>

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
                            class="block w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm text-slate-800 focus:border-blue-400 focus:outline-none focus:ring-2 focus:ring-blue-100"
                        >{{ old('reason') }}</textarea>
                        <x-input-error :messages="$errors->get('reason')" class="mt-2" />
                        <p class="mt-2 text-xs text-slate-500">Maximum 2,000 characters.</p>
                    </div>

                    <button type="submit" class="cw-button">
                        Send Reschedule Request
                    </button>
                </form>
            </section>
        @endif

        @if ($appointment->status === \App\Models\Appointment::STATUS_CANCELLATION_PENDING)
            <section class="cw-panel border border-amber-200 bg-amber-50" aria-labelledby="appointment-cancellation-pending-heading">
                <div class="p-5">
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
            </section>
        @elseif ($canRequestCancellation)
            <section class="cw-panel" aria-labelledby="appointment-cancellation-heading">
                <div class="cw-panel-head">
                    <div>
                        <h2 id="appointment-cancellation-heading" class="cw-panel-title">Request appointment cancellation</h2>
                        <p class="cw-panel-note">Your appointment will remain active until your Agent or an Admin reviews this request.</p>
                    </div>
                </div>

                <form
                    method="POST"
                    action="{{ route('role.customer-appointments.cancel', [
                        'roleSlug' => $roleSlug,
                        'appointment' => $appointment->id,
                    ]) }}"
                    class="space-y-4 p-5"
                >
                    @csrf
                    @method('PATCH')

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
                            class="block w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm text-slate-800 focus:border-rose-400 focus:outline-none focus:ring-2 focus:ring-rose-100"
                        >{{ old('reason') }}</textarea>
                        <x-input-error :messages="$errors->get('reason')" class="mt-2" />
                        <p class="mt-2 text-xs text-slate-500">Maximum 2,000 characters.</p>
                    </div>

                    <button
                        type="submit"
                        class="inline-flex items-center justify-center rounded-lg border border-rose-200 bg-rose-50 px-4 py-2 text-sm font-semibold text-rose-700 transition hover:bg-rose-100 focus:outline-none focus:ring-2 focus:ring-rose-300"
                    >
                        Request Cancellation
                    </button>
                </form>
            </section>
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
                        <article class="rounded-xl border border-[#E2E8F0] bg-[#F8F9FA] p-4 sm:p-5">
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
                                    <div class="rounded-lg border border-slate-200 bg-white p-3">
                                        <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">
                                            Current Appointment Date and Time
                                        </p>
                                        <p class="mt-1 text-sm font-semibold text-[#0F172A]">
                                            {{ $appointment->scheduled_at?->format('l, M j, Y \a\t g:i A') ?? 'Not scheduled yet' }}
                                        </p>
                                    </div>
                                    <div class="rounded-lg border border-blue-200 bg-blue-50 p-3">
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
                                    Waiting for your assigned Agent to review this request.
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
                                            <button type="submit" class="cw-button cw-button-ghost mt-3">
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
                    <article class="border-l-2 border-[#E2E8F0] pl-4">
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
