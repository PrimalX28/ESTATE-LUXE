@extends('layouts.app')

@section('title', 'Appointment Details')
@section('description', 'Review and respond to your assigned appointment.')

@push('head')
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        .agent-appointment-details { font-family: "Plus Jakarta Sans", sans-serif; }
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
        $canMarkNoShow = in_array($appointment->status, [
            \App\Models\Appointment::STATUS_CONFIRMED,
            \App\Models\Appointment::STATUS_IN_PROGRESS,
        ], true) && $appointment->scheduled_at?->isPast();
        $canStartViewing = $appointment->scheduled_at !== null
            && ! $appointment->scheduled_at->isFuture();
        $nextStatusLabel = match ($nextStatus) {
            \App\Models\Appointment::STATUS_CONFIRMED => 'Confirm Appointment',
            \App\Models\Appointment::STATUS_IN_PROGRESS => $canStartViewing ? 'Start Viewing' : null,
            \App\Models\Appointment::STATUS_COMPLETED => 'Mark as Completed',
            default => null,
        };
    @endphp

    <div class="agent-appointment-details space-y-6 text-[#0F172A]">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Appointment #{{ $appointment->id }}</p>
                <h2 class="mt-1 text-2xl font-bold tracking-tight text-[#0F172A]">Appointment Details</h2>
                <p class="mt-1 text-sm text-slate-500">Review the request, confirm its schedule, or respond with an alternative.</p>
            </div>
            <a href="{{ route('role.agent-appointments.index', ['roleSlug' => $roleSlug]) }}" class="inline-flex w-fit items-center gap-2 rounded-lg border border-[#E2E8F0] bg-white px-3.5 py-2 text-sm font-semibold text-[#0F172A] transition hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-[#B49155] focus:ring-offset-2">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7 7-7M3 12h18" />
                </svg>
                Back to My Appointments
            </a>
        </div>

        @if (session('status'))
            <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800" role="status">
                {{ session('status') }}
            </div>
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

        <section class="rounded-xl border border-[#E2E8F0] bg-white p-5 shadow-sm sm:p-6">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h3 class="text-sm font-bold text-[#0F172A]">Status</h3>
                    <p class="mt-1 text-xs text-slate-500">
                        Current status:
                        <span class="font-semibold capitalize text-[#0F172A]">{{ \Illuminate\Support\Str::headline($appointment->status) }}</span>
                    </p>
                </div>
                @if ($nextStatus !== null && $nextStatusLabel !== null)
                    <div class="flex flex-wrap gap-2">
                        <form method="POST" action="{{ route('role.agent-appointments.status.update', ['roleSlug' => $roleSlug, 'appointment' => $appointment->id]) }}" class="w-full sm:w-auto">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="status" value="{{ $nextStatus }}">
                            <button type="submit" class="inline-flex w-full items-center justify-center gap-2 rounded-lg bg-[#0F172A] px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-slate-800 focus:outline-none focus:ring-2 focus:ring-[#B49155] focus:ring-offset-2 sm:w-auto">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                </svg>
                                {{ $nextStatusLabel }}
                            </button>
                        </form>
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
                        class="mt-2 w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm focus:border-[#B49155] focus:outline-none focus:ring-1 focus:ring-[#B49155]"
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

        @if ($appointment->isCancellable())
            <form method="POST" action="{{ route('role.agent-appointments.cancel', ['roleSlug' => $roleSlug, 'appointment' => $appointment->id]) }}" class="rounded-xl border border-rose-200 bg-white p-5 shadow-sm sm:p-6">
                @csrf
                @method('PATCH')
                <label for="agent-cancellation-reason" class="block text-sm font-semibold text-[#0F172A]">Cancel this appointment</label>
                <p class="mt-1 text-xs text-slate-500">A cancellation reason will be recorded.</p>
                <input
                    id="agent-cancellation-reason"
                    name="reason"
                    type="text"
                    maxlength="2000"
                    required
                    value="{{ old('reason') }}"
                    class="mt-3 w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm focus:border-rose-300 focus:outline-none focus:ring-1 focus:ring-rose-300"
                >
                @error('reason')
                    <p class="mt-1 text-xs text-rose-700">{{ $message }}</p>
                @enderror
                <button type="submit" class="mt-3 inline-flex items-center justify-center rounded-lg border border-rose-200 px-4 py-2.5 text-sm font-semibold text-rose-700 transition hover:bg-rose-50 focus:outline-none focus:ring-2 focus:ring-rose-300">
                    Cancel Appointment
                </button>
            </form>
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
                        class="mt-4 w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm focus:border-[#B49155] focus:outline-none focus:ring-1 focus:ring-[#B49155]"
                    >{{ old('reason') }}</textarea>
                    @error('reason')
                        <p class="mt-1 text-xs text-rose-700">{{ $message }}</p>
                    @enderror
                    <button type="submit" class="mt-3 inline-flex w-full items-center justify-center rounded-lg border border-rose-200 px-4 py-2.5 text-sm font-semibold text-rose-700 transition hover:bg-rose-50 focus:outline-none focus:ring-2 focus:ring-rose-300 sm:w-auto">
                        Reject Appointment Request
                    </button>
                </form>

                <form method="POST" action="{{ route('role.agent-appointments.proposals.store', ['roleSlug' => $roleSlug, 'appointment' => $appointment->id]) }}" class="rounded-xl border border-[#E2E8F0] bg-white p-5 shadow-sm sm:p-6">
                    @csrf
                    <h3 class="text-sm font-bold text-[#0F172A]">Propose an alternative time</h3>
                    <p class="mt-1 text-xs text-slate-500">The requested schedule remains unchanged until the Customer accepts.</p>
                    <label for="appointment-proposed-datetime" class="mt-4 block text-xs font-semibold text-slate-700">Alternative date and time</label>
                    <input
                        id="appointment-proposed-datetime"
                        name="proposed_datetime"
                        type="datetime-local"
                        min="{{ now()->format('Y-m-d\TH:i') }}"
                        value="{{ old('proposed_datetime') }}"
                        required
                        class="mt-1 w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm focus:border-[#B49155] focus:outline-none focus:ring-1 focus:ring-[#B49155]"
                    >
                    @error('proposed_datetime')
                        <p class="mt-1 text-xs text-rose-700">{{ $message }}</p>
                    @enderror
                    <label for="appointment-proposal-message" class="mt-4 block text-xs font-semibold text-slate-700">Message (optional)</label>
                    <textarea
                        id="appointment-proposal-message"
                        name="message"
                        rows="3"
                        maxlength="2000"
                        class="mt-1 w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm focus:border-[#B49155] focus:outline-none focus:ring-1 focus:ring-[#B49155]"
                    >{{ old('message') }}</textarea>
                    @error('message')
                        <p class="mt-1 text-xs text-rose-700">{{ $message }}</p>
                    @enderror
                    <button type="submit" class="mt-3 inline-flex w-full items-center justify-center rounded-lg bg-[#0F172A] px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-slate-800 focus:outline-none focus:ring-2 focus:ring-[#B49155] focus:ring-offset-2 sm:w-auto">
                        Send Alternative
                    </button>
                </form>
            </section>
        @endif

        <section class="overflow-hidden rounded-xl border border-[#E2E8F0] bg-white shadow-sm">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[#E2E8F0] bg-[#F8F9FA] px-5 py-4 sm:px-6">
                <div>
                    <h3 class="text-sm font-bold text-[#0F172A]">Appointment Information</h3>
                    <p class="mt-1 text-xs text-slate-500">Scheduled for {{ $appointment->scheduled_at?->format('l, F j, Y g:i A') ?? 'an unconfirmed time' }}.</p>
                </div>
                <span class="inline-flex items-center gap-1.5 rounded-full border px-2.5 py-1 text-xs font-semibold capitalize {{ $statusClasses }}">
                    <span class="h-1.5 w-1.5 rounded-full bg-current"></span>
                    {{ \Illuminate\Support\Str::headline($appointment->status) }}
                </span>
            </div>

            <dl class="grid gap-x-6 gap-y-5 p-5 sm:grid-cols-2 sm:p-6 lg:grid-cols-3">
                <div>
                    <dt class="text-xs font-medium text-slate-500">Appointment Type</dt>
                    <dd class="mt-1 text-sm font-semibold">{{ \Illuminate\Support\Str::headline($appointment->appointment_type) }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-slate-500">Scheduled Date &amp; Time</dt>
                    <dd class="mt-1 text-sm font-semibold">{{ $appointment->scheduled_at?->format('M j, Y g:i A') ?? 'Not scheduled' }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-slate-500">Duration</dt>
                    <dd class="mt-1 text-sm font-semibold">{{ $appointment->duration_minutes ? $appointment->duration_minutes.' minutes' : 'Not specified' }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-slate-500">Location</dt>
                    <dd class="mt-1 text-sm font-semibold">{{ $appointment->location ?: 'Not specified' }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-slate-500">Status</dt>
                    <dd class="mt-1 text-sm font-semibold capitalize">{{ \Illuminate\Support\Str::headline($appointment->status) }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-slate-500">Created</dt>
                    <dd class="mt-1 text-sm font-semibold">{{ $appointment->created_at?->format('M j, Y g:i A') ?? 'Not recorded' }}</dd>
                </div>
            </dl>

            @if ($appointment->customer_message)
                <div class="border-t border-[#E2E8F0] px-5 py-4 sm:px-6">
                    <h4 class="text-xs font-bold uppercase tracking-wider text-slate-500">Customer message</h4>
                    <p class="mt-2 whitespace-pre-line text-sm text-slate-700">{{ $appointment->customer_message }}</p>
                </div>
            @endif
        </section>

        @if ($appointment->proposals->isNotEmpty())
            <section class="rounded-xl border border-[#E2E8F0] bg-white p-5 shadow-sm sm:p-6">
                <h3 class="text-sm font-bold text-[#0F172A]">Reschedule Requests</h3>
                <div class="mt-4 space-y-3">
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
                        <article class="rounded-lg border border-[#E2E8F0] bg-[#F8F9FA] p-4">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <p class="text-sm font-semibold text-[#0F172A]">
                                    {{ $proposal->proposed_datetime->format('M j, Y g:i A') }}
                                </p>
                                <span class="inline-flex items-center rounded-full border px-2.5 py-1 text-xs font-semibold capitalize {{ $proposalStatusClasses }}">
                                    {{ $isInvalidatedAgentCounterProposal
                                        ? 'Invalidated'
                                        : \Illuminate\Support\Str::headline($proposal->status) }}
                                </span>
                            </div>
                            @if ($isInvalidatedAgentCounterProposal)
                                <p class="mt-2 text-sm text-amber-800">
                                    <span class="font-semibold">Invalidation explanation:</span>
                                    The Agent assignment changed, so this counter-proposal is no longer valid.
                                </p>
                            @endif
                            @if ($proposal->message)
                                <p class="mt-2 whitespace-pre-line text-sm text-slate-700">{{ $proposal->message }}</p>
                            @endif
                            <p class="mt-2 text-xs text-slate-500">
                                {{ $isCustomerRescheduleRequest
                                    ? 'Requested by the Customer'
                                    : 'Proposed by '.($proposal->proposedBy?->name ?: 'Agent') }}
                            </p>

                            @php
                                $canReviewCustomerRequest = $isCustomerRescheduleRequest
                                    && $proposal->status === \App\Models\AppointmentProposal::STATUS_PENDING
                                    && $pendingCustomerRescheduleRequest?->is($proposal)
                                    && $appointmentEligibleForRescheduleReview;
                            @endphp

                            @if ($canReviewCustomerRequest)
                                <div class="mt-4 grid gap-4 border-t border-[#E2E8F0] pt-4 lg:grid-cols-3">
                                    @if ($proposal->proposed_datetime?->isFuture())
                                        <form
                                            method="POST"
                                            action="{{ route('role.agent-appointments.customer-reschedule-requests.respond', [
                                                'roleSlug' => $roleSlug,
                                                'appointment' => $appointment->id,
                                                'proposal' => $proposal->id,
                                            ]) }}"
                                            onsubmit="return confirm('Approve the Customer requested appointment time?');"
                                        >
                                            @csrf
                                            <input type="hidden" name="decision" value="accepted">
                                            <button type="submit" class="inline-flex w-full items-center justify-center rounded-lg bg-[#0F172A] px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-slate-800 focus:outline-none focus:ring-2 focus:ring-[#B49155] focus:ring-offset-2">
                                                Approve Requested Time
                                            </button>
                                        </form>
                                    @endif

                                    <form
                                        method="POST"
                                        action="{{ route('role.agent-appointments.customer-reschedule-requests.respond', [
                                            'roleSlug' => $roleSlug,
                                            'appointment' => $appointment->id,
                                            'proposal' => $proposal->id,
                                        ]) }}"
                                        class="rounded-lg border border-rose-100 bg-white p-3"
                                    >
                                        @csrf
                                        <input type="hidden" name="decision" value="declined">
                                        <label for="decline-reason-{{ $proposal->id }}" class="block text-xs font-semibold text-slate-700">
                                            Decline reason
                                        </label>
                                        <textarea
                                            id="decline-reason-{{ $proposal->id }}"
                                            name="reason"
                                            rows="3"
                                            maxlength="2000"
                                            required
                                            class="mt-2 w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm focus:border-[#B49155] focus:outline-none focus:ring-1 focus:ring-[#B49155]"
                                        >{{ old('reason') }}</textarea>
                                        @error('reason')
                                            <p class="mt-1 text-xs text-rose-700">{{ $message }}</p>
                                        @enderror
                                        <button type="submit" class="mt-2 inline-flex w-full items-center justify-center rounded-lg border border-rose-200 px-4 py-2 text-sm font-semibold text-rose-700 transition hover:bg-rose-50 focus:outline-none focus:ring-2 focus:ring-rose-300">
                                            Reject Request
                                        </button>
                                    </form>

                                    <form
                                        method="POST"
                                        action="{{ route('role.agent-appointments.customer-reschedule-requests.respond', [
                                            'roleSlug' => $roleSlug,
                                            'appointment' => $appointment->id,
                                            'proposal' => $proposal->id,
                                        ]) }}"
                                        class="rounded-lg border border-slate-200 bg-white p-3"
                                    >
                                        @csrf
                                        <input type="hidden" name="decision" value="countered">
                                        <label for="counter-datetime-{{ $proposal->id }}" class="block text-xs font-semibold text-slate-700">
                                            Counter-proposed date and time
                                        </label>
                                        <input
                                            id="counter-datetime-{{ $proposal->id }}"
                                            name="counter_datetime"
                                            type="datetime-local"
                                            min="{{ now()->format('Y-m-d\TH:i') }}"
                                            value="{{ old('counter_datetime') }}"
                                            required
                                            class="mt-2 w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm focus:border-[#B49155] focus:outline-none focus:ring-1 focus:ring-[#B49155]"
                                        >
                                        @error('counter_datetime')
                                            <p class="mt-1 text-xs text-rose-700">{{ $message }}</p>
                                        @enderror
                                        <label for="counter-reason-{{ $proposal->id }}" class="mt-3 block text-xs font-semibold text-slate-700">
                                            Message to the Customer
                                        </label>
                                        <textarea
                                            id="counter-reason-{{ $proposal->id }}"
                                            name="reason"
                                            rows="3"
                                            maxlength="2000"
                                            required
                                            class="mt-2 w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm focus:border-[#B49155] focus:outline-none focus:ring-1 focus:ring-[#B49155]"
                                        >{{ old('reason') }}</textarea>
                                        @error('reason')
                                            <p class="mt-1 text-xs text-rose-700">{{ $message }}</p>
                                        @enderror
                                        <button type="submit" class="mt-2 inline-flex w-full items-center justify-center rounded-lg bg-[#0F172A] px-4 py-2 text-sm font-semibold text-white transition hover:bg-slate-800 focus:outline-none focus:ring-2 focus:ring-[#B49155] focus:ring-offset-2">
                                            Send Counter-proposal
                                        </button>
                                    </form>
                                </div>
                            @elseif ($isCustomerRescheduleRequest && $proposal->status === \App\Models\AppointmentProposal::STATUS_PENDING)
                                <p class="mt-3 text-xs font-medium text-slate-500">
                                    This request is no longer actionable because the appointment is no longer eligible or assigned to you.
                                </p>
                            @endif
                        </article>
                    @endforeach
                </div>
            </section>
        @endif

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
            <section class="rounded-xl border border-[#E2E8F0] bg-white p-5 shadow-sm sm:p-6">
                <h3 class="text-sm font-bold text-[#0F172A]">Customer Information</h3>
                <dl class="mt-4 space-y-3">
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

            <section class="rounded-xl border border-[#E2E8F0] bg-white p-5 shadow-sm sm:p-6">
                <h3 class="text-sm font-bold text-[#0F172A]">Property Information</h3>
                <dl class="mt-4 space-y-3">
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

        <section class="rounded-xl border border-[#E2E8F0] bg-white p-5 shadow-sm sm:p-6">
            <h3 class="text-sm font-bold text-[#0F172A]">Appointment History</h3>
            <div class="mt-5 space-y-5">
                @forelse ($appointment->statusHistories as $history)
                    <article class="relative ml-2 border-l-2 border-[#E2E8F0] pb-1 pl-5">
                        <span class="absolute -left-[7px] top-1 h-2.5 w-2.5 rounded-full bg-[#B49155] ring-4 ring-white"></span>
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

