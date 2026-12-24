@extends('layouts.app')

@section('title', 'Appointment Details')
@section('description', 'Review the viewing request, customer, property, assignment, and history.')

@push('head')
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        .appointment-details { font-family: Inter, system-ui, sans-serif; }
        .appointment-details #cancel-appointment > summary { list-style: none; }
        .appointment-details #cancel-appointment > summary::-webkit-details-marker { display: none; }
        .appointment-details #cancel-appointment[open] > summary svg { transform: rotate(180deg); }
    </style>
@endpush

@section('content')
    @php
        $inquiry = $appointment->inquiry;
        $assignment = $appointment->currentAgentAssignment();
        $hasActiveAssignedAgent = $assignment?->agent !== null
            && (bool) $assignment->agent->is_active
            && $assignment->agent->hasRole('Agent');
        $customer = $appointment->customerForDisplay();
        $property = $appointment->propertyForDisplay();
        $isPropertyRequest = $appointment->property_id !== null;
        $hasPendingCustomerRescheduleRequest = $appointment->proposals->contains(
            fn ($proposal) => $proposal->direction === \App\Models\AppointmentProposal::DIRECTION_CUSTOMER
                && $proposal->status === \App\Models\AppointmentProposal::STATUS_PENDING
        ) && in_array($appointment->status, [
            \App\Models\Appointment::STATUS_CONFIRMED,
            \App\Models\Appointment::STATUS_RESCHEDULED,
        ], true);
        $displayStatusLabel = $hasPendingCustomerRescheduleRequest
            ? 'Request Reschedule'
            : \Illuminate\Support\Str::headline($appointment->status);
        $statusClasses = $hasPendingCustomerRescheduleRequest
            ? 'border-amber-200 bg-amber-50 text-amber-700'
            : \App\Support\AppointmentStatus::classes((string) $appointment->status);
        $canEditSchedule = in_array(
            $appointment->status,
            \App\Models\Appointment::SCHEDULE_EDITABLE_STATUSES,
            true
        );
    @endphp

    <div class="appointment-details space-y-6 text-[#0F172A]">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Appointment #{{ $appointment->id }}</p>
                <h2 class="mt-1 text-2xl font-bold tracking-tight text-[#0F172A]">Appointment Details</h2>
            </div>
            <div class="flex flex-wrap items-center gap-3">
                @if ($canEditSchedule)
                    <a href="{{ route('role.appointments.edit', ['roleSlug' => $roleSlug, 'appointment' => $appointment->id]) }}" class="inline-flex w-fit items-center gap-2 rounded-lg border border-[#E2E8F0] bg-white px-3.5 py-2 text-sm font-semibold text-[#0F172A] transition hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-[#C6A15B] focus:ring-offset-2">
                        {{ in_array($appointment->status, [
                            \App\Models\Appointment::STATUS_CONFIRMED,
                            \App\Models\Appointment::STATUS_RESCHEDULED,
                        ], true) ? 'Reschedule' : 'Edit Schedule' }}
                    </a>
                @endif
                @if ($appointment->isCancellable() || $appointment->status === \App\Models\Appointment::STATUS_IN_PROGRESS)
                    <a href="#cancel-appointment" data-open-cancellation-form class="inline-flex w-fit items-center gap-2 rounded-lg border border-rose-200 bg-rose-50 px-3.5 py-2 text-sm font-semibold text-rose-700 transition hover:bg-rose-100 focus:outline-none focus:ring-2 focus:ring-rose-400 focus:ring-offset-2">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                        Cancel Appointment
                    </a>
                @endif
                <a href="{{ route('role.appointments.index', ['roleSlug' => $roleSlug]) }}" class="inline-flex w-fit items-center gap-2 rounded-lg border border-[#E2E8F0] bg-white px-3.5 py-2 text-sm font-semibold text-[#0F172A] transition hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-[#C6A15B] focus:ring-offset-2">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7 7-7M3 12h18" />
                    </svg>
                    Back to Appointments
                </a>
            </div>
        </div>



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

        <section class="overflow-hidden rounded-xl border border-[#E2E8F0] bg-white shadow-sm">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[#E2E8F0] bg-[#F8F9FA] px-5 py-4 sm:px-6">
                <h3 class="text-sm font-bold text-[#0F172A]">Appointment Information</h3>
                <span class="inline-flex items-center gap-1.5 rounded-full border px-2.5 py-1 text-xs font-semibold capitalize {{ $statusClasses }}">
                    {{ $displayStatusLabel }}
                </span>
            </div>
            <dl class="grid gap-x-6 gap-y-5 p-5 sm:grid-cols-2 sm:p-6 lg:grid-cols-3">
                <div>
                    <dt class="text-xs font-medium text-slate-500">Appointment ID</dt>
                    <dd class="mt-1 font-mono text-sm font-semibold">#{{ $appointment->id }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-slate-500">Current Status</dt>
                    <dd class="mt-1 text-sm font-semibold">{{ $displayStatusLabel }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-slate-500">Scheduled Date</dt>
                    <dd class="mt-1 text-sm font-semibold">{{ $appointment->scheduled_at?->format('M j, Y') ?? 'Not scheduled' }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-slate-500">Scheduled Time</dt>
                    <dd class="mt-1 text-sm font-semibold">{{ $appointment->scheduled_at?->format('g:i A') ?? 'Not scheduled' }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-slate-500">Duration</dt>
                    <dd class="mt-1 text-sm font-semibold">{{ $appointment->duration_minutes !== null ? $appointment->duration_minutes.' minutes' : 'Not specified' }}</dd>
                </div>
                @if ($appointment->location)
                    <div class="sm:col-span-2 lg:col-span-3">
                        <dt class="text-xs font-medium text-slate-500">Location</dt>
                        <dd class="mt-1 whitespace-pre-line text-sm font-semibold">{{ $appointment->location }}</dd>
                    </div>
                @endif
                @if ($appointment->notes)
                    <div class="sm:col-span-2 lg:col-span-3">
                        <dt class="text-xs font-medium text-slate-500">Notes</dt>
                        <dd class="mt-1 whitespace-pre-line rounded-lg border border-[#E2E8F0] bg-[#F8F9FA] p-3 text-sm text-slate-700">{{ $appointment->notes }}</dd>
                    </div>
                @endif
            </dl>
        </section>

        <section class="rounded-xl border border-[#E2E8F0] bg-white p-5 shadow-sm sm:p-6">
            <h3 class="text-sm font-bold text-[#0F172A]">Customer and Property</h3>
            <div class="mt-4 grid gap-6 lg:grid-cols-2">
                <div class="space-y-4">
                    @if ($customer)
                        <div>
                            <h4 class="text-xs font-semibold uppercase tracking-wider text-slate-500">Customer</h4>
                            <p class="mt-1 text-sm font-semibold">{{ $customer->name }}</p>
                            @if ($customer->email)
                                <p class="mt-1 break-all text-sm text-slate-600">{{ $customer->email }}</p>
                            @endif
                            @if ($customer->phone)
                                <p class="mt-1 text-sm text-slate-600">{{ $customer->phone }}</p>
                            @endif
                        </div>
                    @endif

                    @if ($property)
                        <div>
                            <h4 class="text-xs font-semibold uppercase tracking-wider text-slate-500">Property</h4>
                            <p class="mt-1 text-sm font-semibold">{{ $property->title }}</p>
                        </div>
                    @endif
                </div>

                @if ($appointment->customer_message)
                    <div class="rounded-lg border border-[#E2E8F0] bg-[#F8F9FA] p-3">
                        <h4 class="text-xs font-semibold uppercase tracking-wider text-slate-500">Customer message</h4>
                        <p class="mt-2 whitespace-pre-line text-sm text-slate-700">{{ $appointment->customer_message }}</p>
                    </div>
                @endif

                @if ($inquiry)
                    <div class="space-y-3">
                        <h4 class="text-xs font-semibold uppercase tracking-wider text-slate-500">Inquiry #{{ $inquiry->id }}</h4>
                        @if ($inquiry->subject)
                            <p class="text-sm font-semibold">{{ $inquiry->subject }}</p>
                        @endif

                        @forelse ($inquiry->messages as $message)
                            <article class="rounded-lg border border-[#E2E8F0] bg-[#F8F9FA] p-3">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    @if ($message->sender?->name)
                                        <p class="text-xs font-semibold text-slate-700">{{ $message->sender->name }}</p>
                                    @endif
                                    @if ($message->created_at)
                                        <time class="text-xs text-slate-500" datetime="{{ $message->created_at->toIso8601String() }}">{{ $message->created_at->format('M j, Y g:i A') }}</time>
                                    @endif
                                </div>
                                <p class="mt-2 whitespace-pre-line text-sm text-slate-700">{{ $message->message }}</p>
                            </article>
                        @empty
                            <p class="text-sm text-slate-500">No inquiry messages recorded.</p>
                        @endforelse
                    </div>
                @endif
            </div>
        </section>

        <section class="rounded-xl border border-[#E2E8F0] bg-white p-5 shadow-sm sm:p-6">
            <h3 class="text-sm font-bold text-[#0F172A]">{{ $isPropertyRequest ? 'Property Agent' : 'Agent Assignment' }}</h3>
            @if ($assignment)
                <div class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    <div>
                        <p class="text-xs font-medium text-slate-500">Currently Assigned Agent</p>
                        @if ($assignment->agent)
                            <p class="mt-1 text-sm font-semibold">{{ $assignment->agent->name }}</p>
                            @if ($assignment->agent->email)
                                <p class="mt-1 break-all text-sm text-slate-600">{{ $assignment->agent->email }}</p>
                            @endif
                        @endif
                    </div>
                    @if ($assignment->assigned_at)
                        <div>
                            <p class="text-xs font-medium text-slate-500">Assigned At</p>
                            <p class="mt-1 text-sm font-semibold">{{ $assignment->assigned_at->format('M j, Y g:i A') }}</p>
                        </div>
                    @endif
                    @if ($assignment->assigner?->name)
                        <div>
                            <p class="text-xs font-medium text-slate-500">Assigned By</p>
                            <p class="mt-1 text-sm font-semibold">{{ $assignment->assigner->name }}</p>
                        </div>
                    @endif
                </div>
            @else
                <p class="mt-3 text-sm text-slate-500">
                    {{ $isPropertyRequest ? 'No Agent is currently assigned to this property. Assign one below to route this viewing request.' : 'No active Agent assignment.' }}
                </p>
            @endif

            @if (in_array($appointment->status, [
                    \App\Models\Appointment::STATUS_REQUESTED,
                    \App\Models\Appointment::STATUS_ASSIGNED,
                    \App\Models\Appointment::STATUS_PENDING_CONFIRMATION,
                    \App\Models\Appointment::STATUS_CONFIRMED,
                    \App\Models\Appointment::STATUS_RESCHEDULED,
                    \App\Models\Appointment::STATUS_IN_PROGRESS,
                ], true))
                <form
                    method="POST"
                    action="{{ $isPropertyRequest
                        ? route('role.appointments.property-agent.assign', ['roleSlug' => $roleSlug, 'appointment' => $appointment->id])
                        : route('role.appointments.assign', ['roleSlug' => $roleSlug, 'appointment' => $appointment->id]) }}"
                    class="mt-6 grid gap-4 border-t border-[#E2E8F0] pt-5 sm:grid-cols-[minmax(0,1fr)_auto] sm:items-end"
                >
                    @csrf
                    <div>
                        <label for="agent-id" class="mb-1.5 block text-xs font-semibold text-slate-700">
                            {{ $assignment ? 'Reassign Agent' : 'Assign Agent' }}
                        </label>
                        <select
                            id="agent-id"
                            name="agent_id"
                            required
                            class="w-full rounded-lg border border-[#E2E8F0] bg-white px-3.5 py-2.5 text-sm text-[#0F172A] focus:border-[#C6A15B] focus:outline-none focus:ring-1 focus:ring-[#C6A15B]"
                        >
                            <option value="">Select an Agent</option>
                            @foreach ($agents as $agent)
                                <option value="{{ $agent->id }}" @selected($assignment && (int) $assignment->agent_id === (int) $agent->id)>
                                    {{ $agent->name }} ({{ $agent->email }})
                                </option>
                            @endforeach
                        </select>
                        @error('agent_id')
                            <p class="mt-1.5 text-xs text-rose-700">{{ $message }}</p>
                        @enderror
                    </div>
                    <button type="submit" class="rounded-lg bg-[#0F172A] px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-slate-800 focus:outline-none focus:ring-2 focus:ring-[#C6A15B] focus:ring-offset-2">
                        Save Assignment
                    </button>
                </form>
            @endif
        </section>

        @if ($appointment->status === \App\Models\Appointment::STATUS_CANCELLATION_PENDING)
            <section class="rounded-xl border border-amber-200 bg-amber-50 p-5 shadow-sm sm:p-6">
                <h3 class="text-sm font-bold text-amber-900">Customer Cancellation Request</h3>
                <p class="mt-1 text-sm text-amber-800">
                    Review the Customer's reason and approve to cancel, or reject to restore the previous appointment status.
                </p>
                @if ($appointment->cancellation_reason)
                    <p class="mt-3 whitespace-pre-line text-sm text-amber-900">
                        <span class="font-semibold">Customer reason:</span> {{ $appointment->cancellation_reason }}
                    </p>
                @endif
                @if (! $hasActiveAssignedAgent)
                    <p class="mt-2 text-sm font-semibold text-amber-900">No Agent is assigned; Admin review is required.</p>
                @else
                    <p class="mt-2 text-sm font-semibold text-amber-900">The assigned Agent must resolve this cancellation request.</p>
                @endif
                @if (! $hasActiveAssignedAgent)
                    <form
                        method="POST"
                        action="{{ route('role.appointments.cancellation-response', ['roleSlug' => $roleSlug, 'appointment' => $appointment->id]) }}"
                        class="mt-4"
                    >
                        @csrf
                        <label for="admin-cancellation-decision-reason" class="block text-xs font-semibold text-slate-700">
                            Decision reason <span class="text-rose-600" aria-hidden="true">*</span>
                        </label>
                        <textarea
                            id="admin-cancellation-decision-reason"
                            name="reason"
                            rows="3"
                            maxlength="2000"
                            required
                            class="mt-2 w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm focus:border-[#C6A15B] focus:outline-none focus:ring-1 focus:ring-[#C6A15B]"
                        >{{ old('reason') }}</textarea>
                        @error('reason')
                            <p class="mt-1 text-xs text-rose-700">{{ $message }}</p>
                        @enderror
                        <div class="mt-3 flex flex-wrap justify-end gap-3">
                            <button type="submit" name="decision" value="approved" class="rounded-lg bg-emerald-700 px-4 py-2 text-sm font-semibold text-white transition hover:bg-emerald-800 focus:outline-none focus:ring-2 focus:ring-emerald-400">
                                Approve Cancellation
                            </button>
                            <button type="submit" name="decision" value="rejected" class="rounded-lg border border-rose-200 px-4 py-2 text-sm font-semibold text-rose-700 transition hover:bg-rose-50 focus:outline-none focus:ring-2 focus:ring-rose-300">
                                Reject Cancellation
                            </button>
                        </div>
                    </form>
                @endif
            </section>
        @endif

        @if ($appointment->isCancellable() || $appointment->status === \App\Models\Appointment::STATUS_IN_PROGRESS)
            <details
                id="cancel-appointment"
                @if ($errors->has('reason')) open @endif
                class="rounded-xl border border-rose-200 bg-white shadow-sm"
            >
                <summary class="flex cursor-pointer items-start justify-between gap-4 rounded-xl p-5 focus:outline-none focus-visible:ring-2 focus-visible:ring-rose-400 sm:p-6">
                    <div>
                        <h3 class="text-sm font-bold text-rose-800">{{ $appointment->status === \App\Models\Appointment::STATUS_IN_PROGRESS ? 'Force-cancel in-progress viewing' : 'Cancel Appointment' }}</h3>
                        <p class="mt-1 text-sm text-slate-600">
                            {{ $appointment->status === \App\Models\Appointment::STATUS_IN_PROGRESS
                                ? 'Admin-only action. The start time and appointment history are preserved; the reason and initiating Admin are recorded.'
                                : 'Available only after confirmation. The reason and initiating Admin are recorded; assignments and appointment history are preserved.' }}
                        </p>
                    </div>
                    <svg class="mt-0.5 h-5 w-5 shrink-0 text-rose-700 transition-transform" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6" />
                    </svg>
                </summary>

                <div class="border-t border-rose-100 px-5 py-5 sm:px-6">
                    <form method="POST" action="{{ route('role.appointments.cancel', ['roleSlug' => $roleSlug, 'appointment' => $appointment->id]) }}" class="space-y-4">
                        @csrf
                        @method('PATCH')

                        <div>
                            <label for="cancellation-reason" class="mb-1.5 block text-xs font-semibold text-slate-700">Cancellation reason <span class="text-rose-500">*</span></label>
                            <textarea
                                id="cancellation-reason"
                                name="reason"
                                rows="3"
                                maxlength="2000"
                                required
                                placeholder="Explain why this appointment is being cancelled..."
                                class="w-full resize-y rounded-lg border border-[#E2E8F0] bg-white px-3.5 py-2.5 text-sm text-[#0F172A] placeholder-slate-400 focus:border-[#C6A15B] focus:outline-none focus:ring-1 focus:ring-[#C6A15B]"
                            >{{ old('reason') }}</textarea>
                            @error('reason')
                                <p class="mt-1.5 text-xs text-rose-700">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="flex justify-end">
                            <button type="submit" class="rounded-lg bg-rose-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-rose-700 focus:outline-none focus:ring-2 focus:ring-rose-400 focus:ring-offset-2">
                                {{ $appointment->status === \App\Models\Appointment::STATUS_IN_PROGRESS ? 'Force-cancel Viewing' : 'Cancel Appointment' }}
                            </button>
                        </div>
                    </form>
                </div>
            </details>
        @elseif ($appointment->status === \App\Models\Appointment::STATUS_CANCELLED)
            <section class="rounded-xl border border-rose-200 bg-rose-50 p-5 shadow-sm sm:p-6">
                <h3 class="text-sm font-bold text-rose-800">Appointment Cancelled</h3>
                <p class="mt-1 text-sm text-rose-700">This appointment has already been cancelled and cannot be cancelled again.</p>
            </section>
        @endif

        <section class="rounded-xl border border-[#E2E8F0] bg-white p-5 shadow-sm sm:p-6">
            <h3 class="text-sm font-bold text-[#0F172A]">Appointment History</h3>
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
                        @if ($history->remarks)
                            <p class="mt-2 whitespace-pre-line text-sm text-slate-600">{{ $history->remarks }}</p>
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
            const cancellationPanel = document.getElementById('cancel-appointment');
            if (!cancellationPanel) return;

            document.querySelectorAll('[data-open-cancellation-form]').forEach((link) => {
                link.addEventListener('click', () => {
                    cancellationPanel.open = true;
                });
            });
        })();
    </script>
@endsection
