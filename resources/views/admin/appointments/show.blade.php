@extends('layouts.app')

@section('title', 'Appointment Details')
@section('description', 'Review the appointment, related inquiry, assignment, and history.')

@push('head')
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        .appointment-details { font-family: "Plus Jakarta Sans", sans-serif; }
    </style>
@endpush

@section('content')
    @php
        $inquiry = $appointment->inquiry;
        $assignment = $appointment->activeAssignment;
        $statusClasses = \App\Support\AppointmentStatus::classes((string) $appointment->status);
    @endphp

    <div class="appointment-details space-y-6 text-[#0F172A]">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Appointment #{{ $appointment->id }}</p>
                <h2 class="mt-1 text-2xl font-bold tracking-tight text-[#0F172A]">Appointment Details</h2>
            </div>
            <div class="flex flex-wrap items-center gap-3">
                <a href="{{ route('role.appointments.edit', ['roleSlug' => $roleSlug, 'appointment' => $appointment->id]) }}" class="inline-flex w-fit items-center gap-2 rounded-lg bg-[#0F172A] px-3.5 py-2 text-sm font-semibold text-white transition hover:bg-slate-800 focus:outline-none focus:ring-2 focus:ring-[#B49155] focus:ring-offset-2">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                    </svg>
                    Edit Appointment
                </a>
                @if ($appointment->isCancellable())
                    <a href="#cancel-appointment" class="inline-flex w-fit items-center gap-2 rounded-lg border border-rose-200 bg-rose-50 px-3.5 py-2 text-sm font-semibold text-rose-700 transition hover:bg-rose-100 focus:outline-none focus:ring-2 focus:ring-rose-400 focus:ring-offset-2">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                        Cancel Appointment
                    </a>
                @endif
                <a href="{{ route('role.appointments.index', ['roleSlug' => $roleSlug]) }}" class="inline-flex w-fit items-center gap-2 rounded-lg border border-[#E2E8F0] bg-white px-3.5 py-2 text-sm font-semibold text-[#0F172A] transition hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-[#B49155] focus:ring-offset-2">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7 7-7M3 12h18" />
                    </svg>
                    Back to Appointments
                </a>
            </div>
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

        <section class="overflow-hidden rounded-xl border border-[#E2E8F0] bg-white shadow-sm">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[#E2E8F0] bg-[#F8F9FA] px-5 py-4 sm:px-6">
                <h3 class="text-sm font-bold text-[#0F172A]">Appointment Information</h3>
                <span class="inline-flex items-center gap-1.5 rounded-full border px-2.5 py-1 text-xs font-semibold capitalize {{ $statusClasses }}">
                    {{ \Illuminate\Support\Str::headline($appointment->status) }}
                </span>
            </div>
            <dl class="grid gap-x-6 gap-y-5 p-5 sm:grid-cols-2 sm:p-6 lg:grid-cols-3">
                <div>
                    <dt class="text-xs font-medium text-slate-500">Appointment ID</dt>
                    <dd class="mt-1 font-mono text-sm font-semibold">#{{ $appointment->id }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-slate-500">Appointment Type</dt>
                    <dd class="mt-1 text-sm font-semibold">{{ \Illuminate\Support\Str::headline($appointment->appointment_type) }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-slate-500">Current Status</dt>
                    <dd class="mt-1 text-sm font-semibold">{{ \Illuminate\Support\Str::headline($appointment->status) }}</dd>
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
                    @if ($inquiry?->customer)
                        <div>
                            <h4 class="text-xs font-semibold uppercase tracking-wider text-slate-500">Customer</h4>
                            <p class="mt-1 text-sm font-semibold">{{ $inquiry->customer->name }}</p>
                            @if ($inquiry->customer->email)
                                <p class="mt-1 break-all text-sm text-slate-600">{{ $inquiry->customer->email }}</p>
                            @endif
                            @if ($inquiry->customer->phone)
                                <p class="mt-1 text-sm text-slate-600">{{ $inquiry->customer->phone }}</p>
                            @endif
                        </div>
                    @endif

                    @if ($inquiry?->propertyListing?->property)
                        <div>
                            <h4 class="text-xs font-semibold uppercase tracking-wider text-slate-500">Property</h4>
                            <p class="mt-1 text-sm font-semibold">{{ $inquiry->propertyListing->property->title }}</p>
                        </div>
                    @endif
                </div>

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
            <h3 class="text-sm font-bold text-[#0F172A]">Agent Assignment</h3>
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
                <p class="mt-3 text-sm text-slate-500">No active Agent assignment.</p>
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
                    action="{{ route('role.appointments.assign', ['roleSlug' => $roleSlug, 'appointment' => $appointment->id]) }}"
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
                            class="w-full rounded-lg border border-[#E2E8F0] bg-white px-3.5 py-2.5 text-sm text-[#0F172A] focus:border-[#B49155] focus:outline-none focus:ring-1 focus:ring-[#B49155]"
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
                    <button type="submit" class="rounded-lg bg-[#0F172A] px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-slate-800 focus:outline-none focus:ring-2 focus:ring-[#B49155] focus:ring-offset-2">
                        Save Assignment
                    </button>
                </form>
            @endif
        </section>

        @if ($appointment->isCancellable())
            <section id="cancel-appointment" class="rounded-xl border border-rose-200 bg-white p-5 shadow-sm sm:p-6">
                <h3 class="text-sm font-bold text-rose-800">Cancel Appointment</h3>
                <p class="mt-1 text-sm text-slate-600">Cancelling this appointment records the reason in its history. Assignments and previous history are preserved, and the appointment is never deleted.</p>

                <form method="POST" action="{{ route('role.appointments.cancel', ['roleSlug' => $roleSlug, 'appointment' => $appointment->id]) }}" class="mt-4 space-y-4">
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
                            class="w-full resize-y rounded-lg border border-[#E2E8F0] bg-white px-3.5 py-2.5 text-sm text-[#0F172A] placeholder-slate-400 focus:border-[#B49155] focus:outline-none focus:ring-1 focus:ring-[#B49155]"
                        >{{ old('reason') }}</textarea>
                        @error('reason')
                            <p class="mt-1.5 text-xs text-rose-700">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="flex justify-end">
                        <button type="submit" class="rounded-lg bg-rose-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-rose-700 focus:outline-none focus:ring-2 focus:ring-rose-400 focus:ring-offset-2">
                            Confirm Cancellation
                        </button>
                    </div>
                </form>
            </section>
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
