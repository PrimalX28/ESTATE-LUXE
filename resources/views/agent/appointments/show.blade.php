@extends('layouts.app')

@section('title', 'Appointment Details')
@section('description', 'Review your assigned appointment.')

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
        $customer = $inquiry?->customer;
        $property = $inquiry?->propertyListing?->property;
        $address = $property?->address?->address_line;
        $statusClasses = match (strtolower((string) $appointment->status)) {
            'pending' => 'border-amber-200 bg-amber-50 text-amber-700',
            'confirmed' => 'border-blue-200 bg-blue-50 text-blue-700',
            'completed' => 'border-emerald-200 bg-emerald-50 text-emerald-700',
            'cancelled' => 'border-rose-200 bg-rose-50 text-rose-700',
            'rescheduled' => 'border-purple-200 bg-purple-50 text-purple-700',
            default => 'border-slate-200 bg-slate-50 text-slate-700',
        };
        $nextStatus = $appointment->nextAgentStatus();
        $nextStatusLabel = match ($nextStatus) {
            \App\Models\Appointment::STATUS_CONFIRMED => 'Confirm Appointment',
            \App\Models\Appointment::STATUS_COMPLETED => 'Mark as Completed',
            default => null,
        };
    @endphp

    <div class="agent-appointment-details space-y-6 text-[#0F172A]">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Appointment #{{ $appointment->id }}</p>
                <h2 class="mt-1 text-2xl font-bold tracking-tight text-[#0F172A]">Appointment Details</h2>
                <p class="mt-1 text-sm text-slate-500">Review this appointment and move it through the allowed status steps.</p>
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
                @else
                    <p class="inline-flex items-center gap-2 rounded-lg border border-[#E2E8F0] bg-[#F8F9FA] px-3.5 py-2 text-xs font-semibold text-slate-500">
                        No status action is available for this appointment.
                    </p>
                @endif
            </div>
        </section>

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

            <div class="border-t border-[#E2E8F0] p-5 sm:p-6">
                <dt class="text-xs font-medium text-slate-500">Notes</dt>
                <dd class="mt-2 whitespace-pre-line rounded-lg border border-[#E2E8F0] bg-[#F8F9FA] p-3 text-sm text-slate-700">{{ $appointment->notes ?: 'No notes recorded.' }}</dd>
            </div>
        </section>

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
