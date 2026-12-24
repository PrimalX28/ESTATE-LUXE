@extends('layouts.app')

@section('title', 'Appointment Details')
@section('description', 'Review and respond to your assigned appointment.')

@push('head')
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        .agent-appointment-details {
            font-family: Inter, system-ui, sans-serif;
        }

        .agent-appointment-details .appointment-surface {
            border-color: #E2E8F0;
            border-radius: 1rem;
            background: #FFFFFF;
            box-shadow: 0 4px 18px rgba(15, 23, 42, 0.045);
        }

        .agent-appointment-details .appointment-detail-item {
            min-width: 0;
            border: 1px solid #E2E8F0;
            border-radius: 0.75rem;
            background: #F8FAFC;
            padding: 0.9rem 1rem;
        }

        .agent-appointment-details .appointment-detail-item dt {
            color: #64748B;
            font-size: 0.7rem;
            font-weight: 600;
            letter-spacing: 0.035em;
        }

        .agent-appointment-details .appointment-detail-item dd {
            margin-top: 0.35rem;
            color: #0F172A;
            font-size: 0.875rem;
            font-weight: 600;
            line-height: 1.5;
            overflow-wrap: anywhere;
        }

        .agent-appointment-details dialog.appointment-centered-modal[open] {
            position: fixed;
            inset: 50% auto auto 50%;
            margin: 0;
            transform: translate(-50%, -50%);
        }

        .agent-appointment-details .appointment-time-slot {
            border: 1px solid #E2E8F0;
            background: #FFFFFF;
            color: #334155;
            transition: border-color 150ms ease, background-color 150ms ease, color 150ms ease;
        }

        .agent-appointment-details .appointment-time-slot:not(:disabled):hover,
        .agent-appointment-details .appointment-time-slot[aria-pressed="true"] {
            border-color: #C6A15B;
            background: #FBF8EF;
            color: #725A2B;
        }

        .agent-appointment-details .appointment-time-slot:disabled {
            border-color: #E2E8F0;
            background: #F1F5F9;
            color: #94A3B8;
            cursor: not-allowed;
        }
    </style>
@endpush

@section('content')
    @php
        $inquiry = $appointment->inquiry;
        $customer = $appointment->customerForDisplay();
        $property = $appointment->propertyForDisplay();
        $address = $property?->address?->address_line;
        $statusClasses = \App\Support\AppointmentStatus::classes((string) $appointment->status);
        $pendingProposal = $appointment->pendingProposal;
        $pendingCustomerRescheduleRequest = $appointment->proposals->first(
            fn ($proposal) => $proposal->direction === \App\Models\AppointmentProposal::DIRECTION_CUSTOMER
                && $proposal->status === \App\Models\AppointmentProposal::STATUS_PENDING
        );
        $showPendingRescheduleStatus = $pendingCustomerRescheduleRequest
            && in_array($appointment->status, [
                \App\Models\Appointment::STATUS_CONFIRMED,
                \App\Models\Appointment::STATUS_RESCHEDULED,
            ], true);
        $displayStatusLabel = $showPendingRescheduleStatus
            ? 'Request Reschedule'
            : \Illuminate\Support\Str::headline($appointment->status);
        $statusClasses = $showPendingRescheduleStatus
            ? 'border-amber-200 bg-amber-50 text-amber-700'
            : $statusClasses;
        $currentAgentAssignment = $appointment->currentAgentAssignment();
        $isCurrentAssignedAgent = $currentAgentAssignment !== null
            && (int) $currentAgentAssignment->agent_id === (int) auth()->id()
            && (bool) auth()->user()?->is_active;
        $appointmentEligibleForRescheduleReview = in_array($appointment->status, [
            \App\Models\Appointment::STATUS_CONFIRMED,
            \App\Models\Appointment::STATUS_RESCHEDULED,
        ], true)
            && $appointment->scheduled_at?->isFuture()
            && $isCurrentAssignedAgent;
        $nextStatus = $pendingProposal ? null : $appointment->nextAgentStatus();
        $reviewableStatuses = [
            \App\Models\Appointment::STATUS_REQUESTED,
            \App\Models\Appointment::STATUS_ASSIGNED,
        ];
        $appointmentStartDeadline = $appointment->scheduled_at?->copy()->addMinutes(
            max(1, (int) ($appointment->duration_minutes ?? 60))
            + \App\Models\Appointment::AGENT_VIEWING_START_GRACE_MINUTES
        );
        $startWindowExpired = $appointmentStartDeadline !== null
            && now()->greaterThan($appointmentStartDeadline);
        $canMarkNoShow = in_array($appointment->status, [
            \App\Models\Appointment::STATUS_CONFIRMED,
            \App\Models\Appointment::STATUS_IN_PROGRESS,
        ], true) && $startWindowExpired;
        $canStartViewing = $appointment->scheduled_at !== null
            && ! $appointment->scheduled_at->isFuture()
            && ! $startWindowExpired;
        $nextStatusLabel = match ($nextStatus) {
            \App\Models\Appointment::STATUS_CONFIRMED => 'Confirm Appointment',
            \App\Models\Appointment::STATUS_IN_PROGRESS => $canStartViewing ? 'Start Viewing' : null,
            \App\Models\Appointment::STATUS_COMPLETED => 'Mark as Completed',
            default => null,
        };
    @endphp

    <div class="agent-appointment-details mx-auto max-w-7xl space-y-6 text-[#0F172A]">
        <div class="flex flex-col gap-5 rounded-2xl border border-[#E2E8F0] bg-white p-5 shadow-sm sm:flex-row sm:items-center sm:justify-between sm:p-6">
            <div>
                <p class="inline-flex items-center rounded-full bg-slate-100 px-2.5 py-1 text-[11px] font-bold uppercase tracking-[0.12em] text-slate-600">
                    Appointment #{{ $appointment->id }}
                </p>
                <h2 class="mt-3 text-2xl font-bold tracking-tight text-[#0F172A] sm:text-3xl">Appointment Details</h2>
                <p class="mt-1.5 max-w-2xl text-sm leading-6 text-slate-500">Review the appointment, confirm its schedule, or respond with an alternative time.</p>
            </div>
            <div class="flex w-fit flex-col gap-2 sm:items-end">
                <a href="{{ route('role.agent-appointments.index', ['roleSlug' => $roleSlug]) }}{{ ($showRescheduleRequests ?? false) ? '?reschedule_requests=1' : '' }}" class="inline-flex w-fit items-center gap-2 rounded-lg border border-[#E2E8F0] bg-white px-3.5 py-2 text-sm font-semibold text-[#0F172A] transition hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-[#C6A15B] focus:ring-offset-2">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7 7-7M3 12h18" />
                    </svg>
                    {{ ($showRescheduleRequests ?? false) ? 'Back to Reschedule Appointments' : 'Back to My Appointments' }}
                </a>
                @if ($appointment->isCancellable())
                    <button
                        type="button"
                        data-cancel-appointment-open
                        aria-haspopup="dialog"
                        aria-controls="agent-cancel-appointment-modal"
                        onclick="document.getElementById('agent-cancel-appointment-modal').showModal()"
                        class="inline-flex w-fit items-center justify-center rounded-lg border border-rose-200 bg-white px-3.5 py-2 text-sm font-semibold text-rose-700 transition hover:bg-rose-50 focus:outline-none focus:ring-2 focus:ring-rose-300 focus:ring-offset-2"
                    >
                        Cancel Appointment
                    </button>
                @endif
            </div>
        </div>

        @if ($appointment->isCancellable())
            <dialog
                id="agent-cancel-appointment-modal"
                aria-labelledby="agent-cancel-appointment-heading"
                aria-describedby="agent-cancel-appointment-description"
                class="appointment-centered-modal max-h-[calc(100vh-2rem)] w-[calc(100%-2rem)] max-w-lg overflow-y-auto rounded-xl border border-rose-200 bg-white p-0 shadow-xl backdrop:bg-slate-950/50"
            >
                <div class="flex items-start justify-between gap-4 border-b border-[#E2E8F0] px-5 py-4">
                    <div>
                        <h2 id="agent-cancel-appointment-heading" class="text-lg font-bold text-[#0F172A]">Cancel Appointment</h2>
                        <p id="agent-cancel-appointment-description" class="mt-1 text-sm text-slate-500">A cancellation reason will be recorded.</p>
                    </div>
                    <button
                        type="button"
                        onclick="document.getElementById('agent-cancel-appointment-modal').close()"
                        class="rounded-md px-2 py-1 text-2xl leading-none text-[#64748B] transition hover:bg-slate-100 hover:text-[#0F172A]"
                        aria-label="Close cancellation dialog"
                    >&times;</button>
                </div>
                <form method="POST" action="{{ route('role.agent-appointments.cancel', ['roleSlug' => $roleSlug, 'appointment' => $appointment->id]) }}" class="space-y-4 p-5">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="cancel_appointment_form" value="1">
                    <div>
                        <label for="agent-cancellation-reason" class="mb-1.5 block text-sm font-semibold text-[#0F172A]">Cancellation reason</label>
                        <input
                            id="agent-cancellation-reason"
                            name="reason"
                            type="text"
                            maxlength="2000"
                            required
                            value="{{ old('cancel_appointment_form') === '1' ? old('reason') : '' }}"
                            class="w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm focus:border-rose-300 focus:outline-none focus:ring-1 focus:ring-rose-300"
                        >
                        @if (old('cancel_appointment_form') === '1')
                            @error('reason')
                                <p class="mt-1 text-xs text-rose-700">{{ $message }}</p>
                            @enderror
                        @endif
                    </div>
                    <div class="flex flex-wrap justify-end gap-3">
                        <button
                            type="button"
                            onclick="document.getElementById('agent-cancel-appointment-modal').close()"
                            class="inline-flex items-center justify-center rounded-lg border border-[#E2E8F0] px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-slate-300"
                        >
                            Keep Appointment
                        </button>
                        <button type="submit" class="inline-flex items-center justify-center rounded-lg bg-rose-700 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-rose-800 focus:outline-none focus:ring-2 focus:ring-rose-400">
                            Cancel Appointment
                        </button>
                    </div>
                </form>
            </dialog>
            @if (old('cancel_appointment_form') === '1')
                <script>
                    document.getElementById('agent-cancel-appointment-modal').showModal();
                </script>
            @endif
        @endif


        @if ($errors->any())
            <div class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800" role="alert">
                <p class="font-semibold">Please correct the following errors:</p>
                <ul class="mt-1 list-inside list-disc">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <section class="appointment-surface overflow-hidden border">
            <div class="flex flex-wrap items-center justify-between gap-4 border-b border-[#E2E8F0] bg-slate-50/80 px-5 py-4 sm:px-6">
                <div>
                    <h3 class="text-base font-bold text-[#0F172A]">Appointment Information</h3>
                    <p class="mt-1 text-sm text-slate-500">Scheduled for {{ $appointment->scheduled_at?->format('l, F j, Y g:i A') ?? 'an unconfirmed time' }}.</p>
                </div>
                <span class="inline-flex items-center gap-2 rounded-full border px-3 py-1.5 text-xs font-semibold capitalize {{ $statusClasses }}">
                    <span class="h-1.5 w-1.5 rounded-full bg-current"></span>
                    {{ $displayStatusLabel }}
                </span>
            </div>

            <dl class="grid gap-3 p-4 sm:grid-cols-2 sm:p-6 lg:grid-cols-3">
                <div class="appointment-detail-item">
                    <dt>Scheduled Date &amp; Time</dt>
                    <dd>{{ $appointment->scheduled_at?->format('M j, Y g:i A') ?? 'Not scheduled' }}</dd>
                </div>
                <div class="appointment-detail-item">
                    <dt>Duration</dt>
                    <dd>{{ $appointment->duration_minutes ? $appointment->duration_minutes.' minutes' : 'Not specified' }}</dd>
                </div>
                <div class="appointment-detail-item">
                    <dt>Viewing Location</dt>
                    <dd>{{ $appointment->location ?: 'Not specified' }}</dd>
                </div>
                <div class="appointment-detail-item">
                    <dt>Status</dt>
                    <dd>{{ $displayStatusLabel }}</dd>
                </div>
                <div class="appointment-detail-item">
                    <dt>Created</dt>
                    <dd>{{ $appointment->created_at?->format('M j, Y g:i A') ?? 'Not recorded' }}</dd>
                </div>
            </dl>

            @if ($appointment->customer_message)
                <div class="border-t border-[#E2E8F0] bg-amber-50/40 px-5 py-4 sm:px-6">
                    <h4 class="text-xs font-bold uppercase tracking-wider text-slate-500">Customer message</h4>
                    <p class="mt-2 whitespace-pre-line text-sm leading-6 text-slate-700">{{ $appointment->customer_message }}</p>
                </div>
            @endif

            <div class="border-t border-[#E2E8F0] bg-slate-50/60 px-5 py-4 sm:px-6">
                <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                    @if (($nextStatus !== null && $nextStatusLabel !== null) || $canMarkNoShow)
                        <div class="flex flex-wrap gap-2">
                            @if ($nextStatus !== null && $nextStatusLabel !== null)
                                <form method="POST" action="{{ route('role.agent-appointments.status.update', ['roleSlug' => $roleSlug, 'appointment' => $appointment->id]) }}" class="w-full sm:w-auto">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="status" value="{{ $nextStatus }}">
                                    <button type="submit" class="inline-flex w-full items-center justify-center gap-2 rounded-lg bg-[#0F172A] px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-slate-800 focus:outline-none focus:ring-2 focus:ring-[#C6A15B] focus:ring-offset-2 sm:w-auto">
                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                        </svg>
                                        {{ $nextStatusLabel }}
                                    </button>
                                </form>
                            @endif
                            @if ($canMarkNoShow)
                                <form method="POST" action="{{ route('role.agent-appointments.status.update', ['roleSlug' => $roleSlug, 'appointment' => $appointment->id]) }}">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="status" value="{{ \App\Models\Appointment::STATUS_NO_SHOW }}">
                                    <button type="submit" class="inline-flex w-full items-center justify-center rounded-lg border border-amber-200 px-4 py-2.5 text-sm font-semibold text-amber-800 transition hover:bg-amber-50 focus:outline-none focus:ring-2 focus:ring-amber-300">
                                        Mark No Show
                                    </button>
                                </form>
                            @endif
                        </div>
                    @else
                        @if ($appointment->status === \App\Models\Appointment::STATUS_PENDING_CONFIRMATION && $pendingProposal)
                            <p class="inline-flex items-center gap-2 rounded-lg border border-blue-200 bg-blue-50 px-3.5 py-2 text-xs font-semibold text-blue-700">
                                Waiting for the Customer to respond to the proposed time.
                            </p>
                        @elseif ($nextStatus === \App\Models\Appointment::STATUS_IN_PROGRESS && ! $canStartViewing)
                            <p class="inline-flex items-center gap-2 rounded-lg border border-[#E2E8F0] bg-[#F8F9FA] px-3.5 py-2 text-xs font-semibold text-slate-500">
                                Start viewing is available at the confirmed appointment time.
                            </p>
                        @else
                            <p class="inline-flex items-center gap-2 rounded-lg border border-[#E2E8F0] bg-[#F8F9FA] px-3.5 py-2 text-xs font-semibold text-slate-500">
                                No status action is available for this appointment.
                            </p>
                        @endif
                    @endif
                </div>
            </div>
        </section>

        @if ($appointment->status === \App\Models\Appointment::STATUS_IN_PROGRESS)
            <p class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
                If this viewing must stop early, ask an Admin to intervene. Only an Admin can force-cancel a viewing in progress.
            </p>
        @endif

        @if ($appointment->status === \App\Models\Appointment::STATUS_CANCELLATION_PENDING)
            <section class="rounded-xl border border-amber-200 bg-amber-50 p-5 shadow-sm sm:p-6">
                <h3 class="text-sm font-bold text-amber-900">Customer Cancellation Request</h3>
                <p class="mt-1 text-sm text-amber-800">
                    The Customer asked to cancel this appointment. Approve to cancel it, or reject to restore its previous status.
                </p>
                @if ($appointment->cancellation_reason)
                    <p class="mt-3 whitespace-pre-line text-sm text-amber-900">
                        <span class="font-semibold">Customer reason:</span> {{ $appointment->cancellation_reason }}
                    </p>
                @endif
                <form
                    method="POST"
                    action="{{ route('role.agent-appointments.cancellation-response', ['roleSlug' => $roleSlug, 'appointment' => $appointment->id]) }}"
                    class="mt-4"
                >
                    @csrf
                    <label for="agent-cancellation-decision-reason" class="block text-xs font-semibold text-slate-700">
                        Decision reason <span class="text-rose-600" aria-hidden="true">*</span>
                    </label>
                    <textarea
                        id="agent-cancellation-decision-reason"
                        name="reason"
                        rows="3"
                        maxlength="2000"
                        required
                        class="mt-2 w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm focus:border-[#C6A15B] focus:outline-none focus:ring-1 focus:ring-[#C6A15B]"
                    >{{ old('reason') }}</textarea>
                    @error('reason')
                        <p class="mt-1 text-xs text-rose-700">{{ $message }}</p>
                    @enderror
                    <div class="mt-3 flex flex-wrap gap-3">
                        <button type="submit" name="decision" value="approved" class="inline-flex items-center justify-center rounded-lg bg-emerald-700 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-emerald-800 focus:outline-none focus:ring-2 focus:ring-emerald-400">
                            Approve Cancellation
                        </button>
                        <button type="submit" name="decision" value="rejected" class="inline-flex items-center justify-center rounded-lg border border-rose-200 px-4 py-2.5 text-sm font-semibold text-rose-700 transition hover:bg-rose-50 focus:outline-none focus:ring-2 focus:ring-rose-300">
                            Reject Cancellation
                        </button>
                    </div>
                </form>
            </section>
        @endif

        @if (in_array($appointment->status, $reviewableStatuses, true) && ! $pendingProposal)
            <section class="grid gap-6 lg:grid-cols-2">
                <form method="POST" action="{{ route('role.agent-appointments.reject', ['roleSlug' => $roleSlug, 'appointment' => $appointment->id]) }}" class="rounded-xl border border-[#E2E8F0] bg-white p-5 shadow-sm sm:p-6">
                    @csrf
                    <h3 class="text-sm font-bold text-[#0F172A]">Reject appointment request</h3>
                    <p class="mt-1 text-xs text-slate-500">Provide a reason that will be shared with the Customer.</p>
                    <label for="appointment-rejection-reason" class="sr-only">Rejection reason</label>
                    <textarea
                        id="appointment-rejection-reason"
                        name="reason"
                        rows="3"
                        maxlength="2000"
                        required
                        class="mt-4 w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm focus:border-[#C6A15B] focus:outline-none focus:ring-1 focus:ring-[#C6A15B]"
                    >{{ old('reason') }}</textarea>
                    @error('reason')
                        <p class="mt-1 text-xs text-rose-700">{{ $message }}</p>
                    @enderror
                    <button type="submit" class="mt-3 inline-flex w-full items-center justify-center rounded-lg border border-rose-200 px-4 py-2.5 text-sm font-semibold text-rose-700 transition hover:bg-rose-50 focus:outline-none focus:ring-2 focus:ring-rose-300 sm:w-auto">
                        Reject Appointment Request
                    </button>
                </form>

                <form
                    method="POST"
                    action="{{ route('role.agent-appointments.proposals.store', ['roleSlug' => $roleSlug, 'appointment' => $appointment->id]) }}"
                    data-agent-availability-url="{{ route('role.agent-appointments.availability', ['roleSlug' => $roleSlug, 'appointment' => $appointment->id]) }}"
                    data-restore-date="{{ substr((string) old('proposed_datetime'), 0, 10) }}"
                    data-restore-time="{{ substr((string) old('proposed_datetime'), 11, 5) }}"
                    class="agent-reschedule-form rounded-xl border border-[#E2E8F0] bg-white p-5 shadow-sm sm:p-6"
                >
                    @csrf
                    <h3 class="text-sm font-bold text-[#0F172A]">Propose an alternative time</h3>
                    <p class="mt-1 text-xs text-slate-500">The requested schedule remains unchanged until the Customer accepts.</p>
                    <label for="appointment-proposed-date" class="mt-4 block text-xs font-semibold text-slate-700">Alternative date</label>
                    <input
                        id="appointment-proposed-date"
                        type="date"
                        min="{{ now()->toDateString() }}"
                        value="{{ substr((string) old('proposed_datetime'), 0, 10) }}"
                        required
                        class="mt-1 w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm focus:border-[#C6A15B] focus:outline-none focus:ring-1 focus:ring-[#C6A15B]"
                    >
                    <input id="appointment-proposed-datetime" type="hidden" name="proposed_datetime">
                    <fieldset class="mt-4">
                        <legend class="mb-2 text-xs font-semibold text-slate-700">
                            Available times ({{ max(1, (int) ($appointment->duration_minutes ?? 60)) }} minutes)
                        </legend>
                        <div id="appointment-proposed-slots" data-agent-slot-container class="grid grid-cols-2 gap-2 sm:grid-cols-3"></div>
                        <p id="appointment-proposed-availability" data-agent-availability-message class="mt-2 text-xs text-slate-500" role="status" aria-live="polite">
                            Choose a date to view available time slots.
                        </p>
                    </fieldset>
                    @error('proposed_datetime')
                        <p class="mt-1 text-xs text-rose-700">{{ $message }}</p>
                    @enderror
                    <label for="appointment-proposal-message" class="mt-4 block text-xs font-semibold text-slate-700">Message (optional)</label>
                    <textarea
                        id="appointment-proposal-message"
                        name="message"
                        rows="3"
                        maxlength="2000"
                        class="mt-1 w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm focus:border-[#C6A15B] focus:outline-none focus:ring-1 focus:ring-[#C6A15B]"
                    >{{ old('message') }}</textarea>
                    @error('message')
                        <p class="mt-1 text-xs text-rose-700">{{ $message }}</p>
                    @enderror
                    <button type="submit" class="mt-3 inline-flex w-full items-center justify-center rounded-lg bg-[#0F172A] px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-slate-800 focus:outline-none focus:ring-2 focus:ring-[#C6A15B] focus:ring-offset-2 sm:w-auto">
                        Send Alternative
                    </button>
                </form>
            </section>
        @endif

        @if ($appointment->proposals->isNotEmpty())
            <section class="appointment-surface overflow-hidden border">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[#E2E8F0] bg-slate-50/80 px-5 py-4 sm:px-6">
                    <div>
                        <h3 class="text-base font-bold text-[#0F172A]">Reschedule Requests</h3>
                        <p class="mt-1 text-sm text-slate-500">Review requested times and respond to the Customer.</p>
                    </div>
                    <span class="inline-flex items-center gap-2 rounded-full border border-slate-200 bg-white px-3 py-1 text-xs font-medium text-slate-600">
                        {{ number_format($appointment->proposals->count()) }}
                        {{ \Illuminate\Support\Str::plural('request', $appointment->proposals->count()) }}
                    </span>
                </div>
                <div class="space-y-4 p-4 sm:p-5">
                    @foreach ($appointment->proposals as $proposal)
                        @php
                            $isCustomerRescheduleRequest = $proposal->direction
                                === \App\Models\AppointmentProposal::DIRECTION_CUSTOMER;
                            $isInvalidatedAgentCounterProposal = $proposal->direction
                                === \App\Models\AppointmentProposal::DIRECTION_AGENT
                                && $proposal->status === \App\Models\AppointmentProposal::STATUS_DECLINED
                                && $appointment->statusHistories->contains(
                                    fn ($history) => \Illuminate\Support\Str::startsWith(
                                        (string) $history->counter_proposal_invalidation_reference,
                                        'Agent counter-proposal invalidated: proposal #'.$proposal->id.' '
                                    )
                                );
                            $proposalStatusClasses = $isInvalidatedAgentCounterProposal
                                ? 'border-amber-200 bg-amber-50 text-amber-700'
                                : match ($proposal->status) {
                                    \App\Models\AppointmentProposal::STATUS_PENDING => 'border-amber-200 bg-amber-50 text-amber-700',
                                    \App\Models\AppointmentProposal::STATUS_ACCEPTED,
                                    \App\Models\AppointmentProposal::STATUS_APPROVED => 'border-emerald-200 bg-emerald-50 text-emerald-700',
                                    \App\Models\AppointmentProposal::STATUS_DECLINED,
                                    \App\Models\AppointmentProposal::STATUS_REJECTED => 'border-rose-200 bg-rose-50 text-rose-700',
                                    default => 'border-slate-200 bg-slate-50 text-slate-700',
                                };
                        @endphp
                        <article class="overflow-hidden rounded-xl border border-[#E2E8F0] bg-white shadow-sm">
                            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[#E2E8F0] bg-slate-50 px-4 py-3.5 sm:px-5">
                                <div class="flex min-w-0 items-center gap-3">
                                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border border-amber-200 bg-amber-50 text-amber-700" aria-hidden="true">
                                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                            <rect x="3" y="5" width="18" height="16" rx="2" />
                                            <path stroke-linecap="round" d="M16 3v4M8 3v4M3 10h18" />
                                        </svg>
                                    </span>
                                    <div class="min-w-0">
                                        <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">
                                            {{ $isCustomerRescheduleRequest ? 'Customer requested time' : 'Alternative proposed time' }}
                                        </p>
                                        <time datetime="{{ $proposal->proposed_datetime->toIso8601String() }}" class="mt-1 block text-sm font-semibold text-[#0F172A]">
                                            {{ $proposal->proposed_datetime->format('l, M j, Y · g:i A') }}
                                        </time>
                                    </div>
                                </div>
                                <span class="inline-flex items-center rounded-full border px-2.5 py-1 text-xs font-semibold {{ $proposalStatusClasses }}">
                                    {{ $isInvalidatedAgentCounterProposal
                                        ? 'Invalidated'
                                        : \Illuminate\Support\Str::headline($proposal->status) }}
                                </span>
                            </div>

                            <div class="space-y-4 p-4 sm:p-5">
                                @if ($proposal->message)
                                    <div>
                                        <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Message</p>
                                        <p class="mt-1.5 whitespace-pre-line text-sm leading-6 text-slate-700">{{ $proposal->message }}</p>
                                    </div>
                                @endif
                                <p class="inline-flex items-center gap-2 text-xs font-medium text-slate-500">
                                    <span class="h-1.5 w-1.5 rounded-full bg-slate-400" aria-hidden="true"></span>
                                    {{ $isCustomerRescheduleRequest
                                        ? 'Requested by the Customer'
                                        : 'Proposed by '.($proposal->proposedBy?->name ?: 'Agent') }}
                                </p>
                                @if ($isInvalidatedAgentCounterProposal)
                                    <p class="rounded-lg border border-amber-200 bg-amber-50 px-3.5 py-3 text-sm leading-6 text-amber-800">
                                        <span class="font-semibold">This proposal is no longer active.</span>
                                        The Agent assignment changed, so this counter-proposal is no longer valid.
                                    </p>
                                @endif

                                @php
                                    $canReviewCustomerRequest = $isCustomerRescheduleRequest
                                        && $proposal->status === \App\Models\AppointmentProposal::STATUS_PENDING
                                        && $pendingCustomerRescheduleRequest?->is($proposal)
                                        && $appointmentEligibleForRescheduleReview;
                                @endphp

                                @if ($canReviewCustomerRequest)
                                    <div class="space-y-4 border-t border-[#E2E8F0] pt-4">
                                        @if ($proposal->proposed_datetime?->isFuture())
                                            <form
                                                method="POST"
                                                action="{{ route('role.agent-appointments.customer-reschedule-requests.respond', [
                                                    'roleSlug' => $roleSlug,
                                                    'appointment' => $appointment->id,
                                                    'proposal' => $proposal->id,
                                                ]) }}"
                                                onsubmit="return confirm('Approve the Customer requested appointment time?');"
                                                class="flex flex-col gap-3 rounded-xl border border-emerald-200 bg-emerald-50/70 p-4 sm:flex-row sm:items-center sm:justify-between"
                                            >
                                                @csrf
                                                <div>
                                                    <h4 class="text-sm font-semibold text-emerald-950">Approve this requested time</h4>
                                                    <p class="mt-1 text-xs leading-5 text-emerald-800">The appointment will be updated to the date and time shown above.</p>
                                                </div>
                                                <input type="hidden" name="decision" value="accepted">
                                                @if ($showRescheduleRequests ?? false)
                                                    <input type="hidden" name="reschedule_requests" value="1">
                                                @endif
                                                <button type="submit" class="inline-flex min-h-10 w-full shrink-0 items-center justify-center rounded-lg bg-emerald-700 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-emerald-800 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-2 sm:w-auto">
                                                    Approve Requested Time
                                                </button>
                                            </form>
                                        @endif

                                        <div class="grid gap-3 sm:grid-cols-2">
                                            <button
                                                type="button"
                                                aria-haspopup="dialog"
                                                aria-controls="agent-decline-request-modal-{{ $proposal->id }}"
                                                onclick="document.getElementById('agent-decline-request-modal-{{ $proposal->id }}').showModal()"
                                                class="inline-flex min-h-11 items-center justify-center rounded-lg border border-rose-200 bg-white px-4 py-2.5 text-sm font-semibold text-rose-700 transition hover:bg-rose-50 focus:outline-none focus:ring-2 focus:ring-rose-300"
                                            >
                                                Reject Request
                                            </button>
                                            <button
                                                type="button"
                                                aria-haspopup="dialog"
                                                aria-controls="agent-counter-proposal-modal-{{ $proposal->id }}"
                                                onclick="document.getElementById('agent-counter-proposal-modal-{{ $proposal->id }}').showModal()"
                                                class="inline-flex min-h-11 items-center justify-center rounded-lg bg-[#0F172A] px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-slate-800 focus:outline-none focus:ring-2 focus:ring-[#C6A15B] focus:ring-offset-2"
                                            >
                                                Send Counter-proposal
                                            </button>
                                        </div>

                                        <dialog
                                            id="agent-decline-request-modal-{{ $proposal->id }}"
                                            aria-labelledby="agent-decline-request-heading-{{ $proposal->id }}"
                                            aria-describedby="agent-decline-request-description-{{ $proposal->id }}"
                                            class="appointment-centered-modal max-h-[calc(100dvh-2rem)] w-[calc(100%-2rem)] max-w-lg overflow-y-auto rounded-2xl border border-rose-200 bg-white p-0 shadow-2xl backdrop:bg-slate-950/55"
                                        >
                                            <div class="flex items-start justify-between gap-4 border-b border-slate-200 px-5 py-4 sm:px-6">
                                                <div>
                                                    <h4 id="agent-decline-request-heading-{{ $proposal->id }}" class="text-lg font-bold text-slate-900">Reject Reschedule Request</h4>
                                                    <p id="agent-decline-request-description-{{ $proposal->id }}" class="mt-1 text-sm leading-5 text-slate-500">Explain why the requested time cannot be accepted.</p>
                                                </div>
                                                <button
                                                    type="button"
                                                    onclick="document.getElementById('agent-decline-request-modal-{{ $proposal->id }}').close()"
                                                    aria-label="Close reject request dialog"
                                                    class="rounded-lg p-2 text-xl leading-none text-slate-500 transition hover:bg-slate-100 hover:text-slate-900 focus:outline-none focus:ring-2 focus:ring-slate-300"
                                                >&times;</button>
                                            </div>
                                            <form
                                                method="POST"
                                                action="{{ route('role.agent-appointments.customer-reschedule-requests.respond', [
                                                    'roleSlug' => $roleSlug,
                                                    'appointment' => $appointment->id,
                                                    'proposal' => $proposal->id,
                                                ]) }}"
                                                class="space-y-4 p-5 sm:p-6"
                                            >
                                                @csrf
                                                <input type="hidden" name="decision" value="declined">
                                                <input type="hidden" name="proposal_response_form" value="decline-{{ $proposal->id }}">
                                                @if ($showRescheduleRequests ?? false)
                                                    <input type="hidden" name="reschedule_requests" value="1">
                                                @endif
                                                <div>
                                                    <label for="decline-reason-{{ $proposal->id }}" class="block text-sm font-semibold text-slate-700">
                                                        Decline reason
                                                    </label>
                                                    <textarea
                                                        id="decline-reason-{{ $proposal->id }}"
                                                        name="reason"
                                                        rows="4"
                                                        maxlength="2000"
                                                        required
                                                        class="mt-2 w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm leading-6 focus:border-rose-400 focus:outline-none focus:ring-2 focus:ring-rose-100"
                                                    >{{ old('proposal_response_form') === ('decline-'.$proposal->id) ? old('reason') : '' }}</textarea>
                                                    @if (old('proposal_response_form') === ('decline-'.$proposal->id))
                                                        @error('reason')
                                                            <p class="mt-1 text-sm text-rose-700">{{ $message }}</p>
                                                        @enderror
                                                    @endif
                                                </div>
                                                <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                                                    <button
                                                        type="button"
                                                        onclick="document.getElementById('agent-decline-request-modal-{{ $proposal->id }}').close()"
                                                        class="inline-flex min-h-10 items-center justify-center rounded-lg border border-slate-200 px-4 py-2 text-sm font-semibold text-slate-700 transition hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-slate-300"
                                                    >Keep Request</button>
                                                    <button type="submit" class="inline-flex min-h-10 items-center justify-center rounded-lg bg-rose-700 px-4 py-2 text-sm font-semibold text-white transition hover:bg-rose-800 focus:outline-none focus:ring-2 focus:ring-rose-400">
                                                        Reject Request
                                                    </button>
                                                </div>
                                            </form>
                                        </dialog>

                                        <dialog
                                            id="agent-counter-proposal-modal-{{ $proposal->id }}"
                                            aria-labelledby="agent-counter-proposal-heading-{{ $proposal->id }}"
                                            aria-describedby="agent-counter-proposal-description-{{ $proposal->id }}"
                                            class="appointment-centered-modal max-h-[calc(100dvh-2rem)] w-[calc(100%-2rem)] max-w-lg overflow-y-auto rounded-2xl border border-[#E2E8F0] bg-white p-0 shadow-2xl backdrop:bg-slate-950/55"
                                        >
                                            <div class="flex items-start justify-between gap-4 border-b border-slate-200 px-5 py-4 sm:px-6">
                                                <div>
                                                    <h4 id="agent-counter-proposal-heading-{{ $proposal->id }}" class="text-lg font-bold text-slate-900">Send Counter-proposal</h4>
                                                    <p id="agent-counter-proposal-description-{{ $proposal->id }}" class="mt-1 text-sm leading-5 text-slate-500">Suggest a different time for the Customer to review.</p>
                                                </div>
                                                <button
                                                    type="button"
                                                    onclick="document.getElementById('agent-counter-proposal-modal-{{ $proposal->id }}').close()"
                                                    aria-label="Close counter-proposal dialog"
                                                    class="rounded-lg p-2 text-xl leading-none text-slate-500 transition hover:bg-slate-100 hover:text-slate-900 focus:outline-none focus:ring-2 focus:ring-slate-300"
                                                >&times;</button>
                                            </div>
                                            <form
                                                method="POST"
                                                action="{{ route('role.agent-appointments.customer-reschedule-requests.respond', [
                                                    'roleSlug' => $roleSlug,
                                                    'appointment' => $appointment->id,
                                                    'proposal' => $proposal->id,
                                                ]) }}"
                                                data-agent-availability-url="{{ route('role.agent-appointments.availability', ['roleSlug' => $roleSlug, 'appointment' => $appointment->id]) }}"
                                                data-proposal-id="{{ $proposal->id }}"
                                                data-restore-date="{{ old('proposal_response_form') === ('counter-'.$proposal->id) ? substr((string) old('counter_datetime'), 0, 10) : '' }}"
                                                data-restore-time="{{ old('proposal_response_form') === ('counter-'.$proposal->id) ? substr((string) old('counter_datetime'), 11, 5) : '' }}"
                                                class="agent-reschedule-form space-y-4 p-5 sm:p-6"
                                            >
                                                @csrf
                                                <input type="hidden" name="decision" value="countered">
                                                <input type="hidden" name="proposal_response_form" value="counter-{{ $proposal->id }}">
                                                @if ($showRescheduleRequests ?? false)
                                                    <input type="hidden" name="reschedule_requests" value="1">
                                                @endif
                                                <div>
                                                    <label for="counter-date-{{ $proposal->id }}" class="block text-sm font-semibold text-slate-700">
                                                        Alternative date
                                                    </label>
                                                    <input
                                                        id="counter-date-{{ $proposal->id }}"
                                                        type="date"
                                                        min="{{ now()->toDateString() }}"
                                                        value="{{ old('proposal_response_form') === ('counter-'.$proposal->id) ? substr((string) old('counter_datetime'), 0, 10) : '' }}"
                                                        required
                                                        class="mt-2 w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-[#C6A15B] focus:outline-none focus:ring-2 focus:ring-amber-100"
                                                    >
                                                    <input id="counter-datetime-{{ $proposal->id }}" type="hidden" name="counter_datetime">
                                                    <fieldset class="mt-4">
                                                        <legend class="mb-2 text-sm font-semibold text-slate-700">
                                                            Available times ({{ max(1, (int) ($appointment->duration_minutes ?? 60)) }} minutes)
                                                        </legend>
                                                        <div id="counter-slots-{{ $proposal->id }}" data-agent-slot-container class="grid grid-cols-2 gap-2 sm:grid-cols-3"></div>
                                                        <p id="counter-availability-{{ $proposal->id }}" data-agent-availability-message class="mt-2 text-xs text-slate-500" role="status" aria-live="polite">
                                                            Choose a date to view available time slots.
                                                        </p>
                                                    </fieldset>
                                                    @if (old('proposal_response_form') === ('counter-'.$proposal->id))
                                                        @error('counter_datetime')
                                                            <p class="mt-1 text-sm text-rose-700">{{ $message }}</p>
                                                        @enderror
                                                    @endif
                                                </div>
                                                <div>
                                                    <label for="counter-reason-{{ $proposal->id }}" class="block text-sm font-semibold text-slate-700">
                                                        Message to the Customer
                                                    </label>
                                                    <textarea
                                                        id="counter-reason-{{ $proposal->id }}"
                                                        name="reason"
                                                        rows="4"
                                                        maxlength="2000"
                                                        required
                                                        class="mt-2 w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm leading-6 focus:border-[#C6A15B] focus:outline-none focus:ring-2 focus:ring-amber-100"
                                                    >{{ old('proposal_response_form') === ('counter-'.$proposal->id) ? old('reason') : '' }}</textarea>
                                                    @if (old('proposal_response_form') === ('counter-'.$proposal->id))
                                                        @error('reason')
                                                            <p class="mt-1 text-sm text-rose-700">{{ $message }}</p>
                                                        @enderror
                                                    @endif
                                                </div>
                                                <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                                                    <button
                                                        type="button"
                                                        onclick="document.getElementById('agent-counter-proposal-modal-{{ $proposal->id }}').close()"
                                                        class="inline-flex min-h-10 items-center justify-center rounded-lg border border-slate-200 px-4 py-2 text-sm font-semibold text-slate-700 transition hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-slate-300"
                                                    >Cancel</button>
                                                    <button type="submit" class="inline-flex min-h-10 items-center justify-center rounded-lg bg-[#0F172A] px-4 py-2 text-sm font-semibold text-white transition hover:bg-slate-800 focus:outline-none focus:ring-2 focus:ring-[#C6A15B] focus:ring-offset-2">
                                                        Send Counter-proposal
                                                    </button>
                                                </div>
                                            </form>
                                        </dialog>

                                        @if (old('proposal_response_form') === ('decline-'.$proposal->id))
                                            <script>
                                                document.getElementById('agent-decline-request-modal-{{ $proposal->id }}').showModal();
                                            </script>
                                        @elseif (old('proposal_response_form') === ('counter-'.$proposal->id))
                                            <script>
                                                document.getElementById('agent-counter-proposal-modal-{{ $proposal->id }}').showModal();
                                            </script>
                                        @endif
                                    </div>
                                @elseif ($isCustomerRescheduleRequest && $proposal->status === \App\Models\AppointmentProposal::STATUS_PENDING)
                                    <p class="rounded-lg border border-slate-200 bg-slate-50 px-4 py-3 text-sm leading-6 text-slate-600">
                                        This request is no longer actionable because the appointment is no longer eligible or assigned to you.
                                    </p>
                                @endif
                            </div>
                        </article>
                    @endforeach
                </div>
            </section>
        @endif

        <div class="grid grid-cols-1 gap-5 lg:grid-cols-2">
            <section class="appointment-surface border p-5 sm:p-6">
                <h3 class="text-base font-bold text-[#0F172A]">Customer Information</h3>
                <dl class="mt-5 space-y-4">
                    <div>
                        <dt class="text-xs font-medium text-slate-500">Name</dt>
                        <dd class="mt-1 text-sm font-semibold">{{ $customer?->name ?: 'Customer unavailable' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium text-slate-500">Email</dt>
                        <dd class="mt-1 break-all text-sm text-slate-700">{{ $customer?->email ?: 'Email unavailable' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium text-slate-500">Phone</dt>
                        <dd class="mt-1 text-sm text-slate-700">{{ $customer?->phone ?: 'Phone unavailable' }}</dd>
                    </div>
                </dl>
            </section>

            <section class="appointment-surface border p-5 sm:p-6">
                <h3 class="text-base font-bold text-[#0F172A]">Property Information</h3>
                <dl class="mt-5 space-y-4">
                    <div>
                        <dt class="text-xs font-medium text-slate-500">Property</dt>
                        <dd class="mt-1 text-sm font-semibold">{{ $property?->title ?: 'Property unavailable' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium text-slate-500">Address</dt>
                        <dd class="mt-1 text-sm text-slate-700">{{ $address ?: 'Address unavailable' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium text-slate-500">Inquiry</dt>
                        <dd class="mt-1 text-sm text-slate-700">
                            #{{ $inquiry?->id ?? $appointment->inquiry_id }}
                            @if ($inquiry?->subject)
                                &middot; {{ $inquiry->subject }}
                            @endif
                        </dd>
                    </div>
                </dl>
            </section>
        </div>

        <section class="appointment-surface border p-5 sm:p-6">
            <h3 class="text-base font-bold text-[#0F172A]">Appointment History</h3>
            <div class="mt-5 space-y-5">
                @forelse ($appointment->statusHistories as $history)
                    <article class="relative ml-2 border-l-2 border-[#E2E8F0] pb-1 pl-5">
                        <span class="absolute -left-[7px] top-1 h-2.5 w-2.5 rounded-full bg-[#C6A15B] ring-4 ring-white"></span>
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <p class="text-sm font-semibold">
                                {{ $history->previous_status ? \Illuminate\Support\Str::headline($history->previous_status) : 'Initial status' }}
                                <span class="mx-1 text-slate-400">&rarr;</span>
                                {{ \Illuminate\Support\Str::headline($history->new_status) }}
                            </p>
                            @if ($history->created_at)
                                <time class="text-xs text-slate-500" datetime="{{ $history->created_at->toIso8601String() }}">{{ $history->created_at->format('M j, Y g:i A') }}</time>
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
                            @php
                                $isCounterProposalInvalidation = \Illuminate\Support\Str::startsWith(
                                    (string) $history->counter_proposal_invalidation_reference,
                                    'Agent counter-proposal invalidated:'
                                );
                            @endphp
                            <p class="mt-2 text-sm text-rose-800">
                                <span class="font-semibold">
                                    {{ $isCounterProposalInvalidation ? 'Invalidation explanation:' : 'Rejection reason:' }}
                                </span>
                                {{ $history->customer_visible_reason }}
                            </p>
                        @endif
                        @if ($history->changedBy?->name)
                            <p class="mt-1 text-xs text-slate-500">By {{ $history->changedBy->name }}</p>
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
            document.querySelectorAll('.agent-reschedule-form[data-agent-availability-url]').forEach((form) => {
                const dateInput = form.querySelector('input[type="date"]');
                const requestedDateTime = form.querySelector('input[name="proposed_datetime"], input[name="counter_datetime"]');
                const slotsContainer = form.querySelector('[data-agent-slot-container]');
                const availabilityMessage = form.querySelector('[data-agent-availability-message]');
                let restoreDate = form.dataset.restoreDate || '';
                let restoreTime = form.dataset.restoreTime || '';
                let activeRequest;

                const clearSelection = () => {
                    requestedDateTime.value = '';
                    slotsContainer.replaceChildren();
                };

                const loadSlots = async () => {
                    clearSelection();
                    if (!dateInput.value) {
                        availabilityMessage.textContent = 'Choose a date to view available time slots.';
                        return;
                    }

                    if (activeRequest) {
                        activeRequest.abort();
                    }
                    activeRequest = new AbortController();
                    availabilityMessage.textContent = 'Loading available times…';

                    const url = new URL(form.dataset.agentAvailabilityUrl, window.location.origin);
                    url.searchParams.set('date', dateInput.value);
                    if (form.dataset.proposalId) {
                        url.searchParams.set('proposal_id', form.dataset.proposalId);
                    }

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
                            button.className = 'appointment-time-slot rounded-lg px-3 py-2 text-left text-xs font-semibold';
                            button.disabled = !slot.available;
                            button.setAttribute('aria-pressed', 'false');

                            const label = document.createElement('span');
                            label.className = 'block';
                            label.textContent = slot.label;
                            const status = document.createElement('span');
                            status.className = 'mt-1 block text-[10px] font-medium';
                            status.textContent = slot.available
                                ? 'Available'
                                : slot.reason === 'booked' ? 'Booked' : slot.reason === 'past' ? 'Past' : 'Unavailable';
                            button.append(label, status);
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
                        console.error('Unable to load agent appointment availability.', error);
                        availabilityMessage.textContent = 'Unable to load availability. Please try again.';
                    }
                };

                dateInput.addEventListener('change', () => {
                    restoreDate = '';
                    restoreTime = '';
                    loadSlots();
                });

                form.addEventListener('submit', (event) => {
                    if (!dateInput.value || !requestedDateTime.value) {
                        event.preventDefault();
                        availabilityMessage.textContent = 'Choose an available appointment time before continuing.';
                        dateInput.focus();
                    }
                });

                if (dateInput.value) {
                    loadSlots();
                }
            });
        })();
    </script>
@endsection

