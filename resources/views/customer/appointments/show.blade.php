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
        $property = $appointment->inquiry?->propertyListing?->property;
        $agent = $appointment->activeAssignment?->agent;
        $pendingProposal = $appointment->pendingProposal;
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
                <p class="font-semibold">We couldn't process your response.</p>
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

        @if ($appointment->proposals->isNotEmpty())
            <section class="cw-panel" aria-labelledby="appointment-proposals-heading">
                <div class="cw-panel-head">
                    <div>
                        <h2 id="appointment-proposals-heading" class="cw-panel-title">Alternative appointment times</h2>
                        <p class="cw-panel-note">Review proposals from your advisor and respond to the pending option.</p>
                    </div>
                </div>

                <div class="space-y-4 p-5">
                    @foreach ($appointment->proposals as $proposal)
                        <article class="rounded-xl border border-[#E2E8F0] bg-[#F8F9FA] p-4 sm:p-5">
                            <div class="flex flex-wrap items-start justify-between gap-3">
                                <div>
                                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Proposed date and time</p>
                                    <p class="mt-1 text-base font-semibold text-[#0F172A]">
                                        {{ $proposal->proposed_datetime->format('l, M j, Y \a\t g:i A') }}
                                    </p>
                                    <p class="mt-1 text-xs text-slate-500">
                                        Proposed by {{ $proposal->proposedBy?->name ?: 'Your advisor' }}
                                    </p>
                                </div>
                                <x-customer.status-badge :status="$proposal->status" />
                            </div>

                            @if ($proposal->message)
                                <p class="mt-3 whitespace-pre-line text-sm leading-6 text-slate-700">{{ $proposal->message }}</p>
                            @endif

                            @if (
                                $proposal->status === \App\Models\AppointmentProposal::STATUS_PENDING
                                && $appointment->status === \App\Models\Appointment::STATUS_PENDING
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
