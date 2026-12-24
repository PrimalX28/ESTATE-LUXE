@extends('layouts.app')

@section('title', $showRescheduleRequests ? 'Reschedule Appointments' : 'My Appointments')
@section('description', 'Review the appointments assigned to you.')

@push('head')
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        .agent-appointments { font-family: Inter, system-ui, sans-serif; }
        .agent-appointments .agent-appointment-kpi {
            min-height: 112px;
            border: 1px solid #35465c;
            border-radius: .85rem;
            background: linear-gradient(145deg, #1b2a40, #142136);
            padding: 1rem;
            box-shadow: 0 8px 20px rgba(2, 6, 23, .12);
            transition: filter .18s ease;
        }
        .agent-appointments .agent-appointment-kpi:hover { filter: brightness(1.08); }
        .agent-appointments .agent-appointment-kpi[data-kpi-tone="gold"] { border-color: #8c7545; background: linear-gradient(145deg, #393323, #222638); }
        .agent-appointments .agent-appointment-kpi[data-kpi-tone="amber"] { border-color: #765f36; background: linear-gradient(145deg, #322d24, #222638); }
        .agent-appointments .agent-appointment-kpi[data-kpi-tone="emerald"] { border-color: #287363; background: linear-gradient(145deg, #16463f, #172c3a); }
        .agent-appointments .agent-appointment-kpi[data-kpi-tone="sky"] { border-color: #345d8d; background: linear-gradient(145deg, #1c385e, #17263f); }
        .agent-appointments .agent-appointment-kpi[data-kpi-tone="violet"] { border-color: #665092; background: linear-gradient(145deg, #392959, #24243e); }
        .agent-appointments .agent-appointment-kpi-label { color: #c3cfdd; }
        .agent-appointments .agent-appointment-kpi-value { color: #fff; }
        .agent-appointments .agent-appointment-kpi-detail { color: #c0ccdc; }
        .agent-appointments .agent-appointment-kpi-icon {
            display: grid;
            width: 2rem;
            height: 2rem;
            flex: 0 0 auto;
            place-items: center;
            border: 1px solid currentColor;
            border-radius: .65rem;
            background: rgba(255, 255, 255, .08);
            color: #f4c95d;
        }
        .agent-appointments .agent-appointment-kpi[data-kpi-tone="emerald"] .agent-appointment-kpi-icon { color: #55d6a6; }
        .agent-appointments .agent-appointment-kpi[data-kpi-tone="sky"] .agent-appointment-kpi-icon { color: #69aefb; }
        .agent-appointments .agent-appointment-kpi[data-kpi-tone="violet"] .agent-appointment-kpi-icon { color: #c49aff; }
        .agent-appointments .agent-appointment-kpi-icon svg { width: 1rem; height: 1rem; }
        @media (max-width: 640px) {
            .agent-appointments .agent-appointment-kpi { min-height: 104px; padding: .875rem; }
        }
    </style>
@endpush

@section('content')
    <div class="agent-appointments space-y-6 text-[#0F172A]">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-2xl font-bold tracking-tight text-[#0F172A]">{{ $showRescheduleRequests ? 'Reschedule Appointments' : 'My Appointments' }}</h2>
                <p class="mt-1 text-sm text-slate-500">
                    {{ $showRescheduleRequests
                        ? 'Customer-requested schedule changes waiting for your response.'
                        : 'Appointments currently assigned to you. Only your active assignments are shown.' }}
                </p>
            </div>
            <span class="inline-flex w-fit items-center gap-2 rounded-full border border-[#E2E8F0] bg-white px-3 py-1.5 text-xs font-medium text-slate-500">
                <span class="h-2 w-2 rounded-full bg-[#C6A15B]"></span>
                {{ number_format($appointments->total()) }}
                {{ $showRescheduleRequests
                    ? \Illuminate\Support\Str::plural('request', $appointments->total())
                    : 'assigned' }}
            </span>
        </div>

        @unless ($showRescheduleRequests)
            <section aria-label="Appointment statistics" class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3 2xl:grid-cols-5">
            @foreach ([
                ['label' => 'Total Assigned', 'value' => $appointmentSummary['total'], 'detail' => 'Active assignments', 'icon' => 'calendar-check', 'tone' => 'gold'],
                ['label' => 'Assigned', 'value' => $appointmentSummary['assigned'], 'detail' => 'Awaiting agent confirmation', 'icon' => 'clock-3', 'tone' => 'amber'],
                ['label' => 'Confirmed', 'value' => $appointmentSummary['confirmed'], 'detail' => 'Agreed appointments', 'icon' => 'check-circle', 'tone' => 'emerald'],
                ['label' => 'Completed', 'value' => $appointmentSummary['completed'], 'detail' => 'Appointments completed', 'icon' => 'check', 'tone' => 'sky'],
                ['label' => 'Upcoming', 'value' => $appointmentSummary['upcoming'], 'detail' => 'Future open appointments', 'icon' => 'arrow-up-right', 'tone' => 'violet'],
            ] as $metric)
                <article data-testid="agent-appointment-kpi" data-kpi-tone="{{ $metric['tone'] }}" class="agent-appointment-kpi">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="agent-appointment-kpi-label text-xs font-medium">{{ $metric['label'] }}</p>
                            <p class="agent-appointment-kpi-value mt-2 font-[&quot;Plus_Jakarta_Sans&quot;,sans-serif] text-2xl font-bold leading-none tabular-nums">{{ number_format($metric['value']) }}</p>
                            <p class="agent-appointment-kpi-detail mt-2 text-[11px] leading-4">{{ $metric['detail'] }}</p>
                        </div>
                        <span class="agent-appointment-kpi-icon" aria-hidden="true">
                            <x-icon :name="$metric['icon']" />
                        </span>
                    </div>
                </article>
            @endforeach
            </section>
        @endunless

        <form method="GET" action="{{ route('role.agent-appointments.index', ['roleSlug' => $roleSlug]) }}" class="rounded-xl border border-[#E2E8F0] bg-white p-4 shadow-sm">
            @if ($showRescheduleRequests)
                <input type="hidden" name="reschedule_requests" value="1">
            @endif
            <div class="grid grid-cols-1 items-end gap-3 md:grid-cols-2 lg:grid-cols-12">
                <div class="relative lg:col-span-4">
                    <label for="agent-appointment-search" class="mb-1.5 block text-xs font-semibold text-slate-700">Search</label>
                    <svg class="pointer-events-none absolute bottom-3 left-3.5 h-4 w-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                    </svg>
                    <input
                        id="agent-appointment-search"
                        type="search"
                        name="search"
                        value="{{ $filters['search'] }}"
                        placeholder="Search customer, property, location, or ID..."
                        class="w-full rounded-lg border border-[#E2E8F0] bg-[#F8F9FA] py-2 pl-10 pr-3.5 text-sm text-[#0F172A] placeholder-slate-400 transition focus:border-[#C6A15B] focus:bg-white focus:outline-none focus:ring-1 focus:ring-[#C6A15B]"
                    >
                </div>
                <div class="lg:col-span-2">
                    <label for="agent-appointment-status" class="mb-1.5 block text-xs font-semibold text-slate-700">Status</label>
                    <select id="agent-appointment-status" name="status" onchange="this.form.requestSubmit()" class="w-full rounded-lg border border-[#E2E8F0] bg-[#F8F9FA] px-3 py-2 text-sm text-[#0F172A] focus:border-[#C6A15B] focus:bg-white focus:outline-none focus:ring-1 focus:ring-[#C6A15B]">
                        <option value="">All Statuses</option>
                        @foreach ($statuses as $status)
                            <option value="{{ $status }}" @selected($filters['status'] === $status)>{{ \Illuminate\Support\Str::headline($status) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="lg:col-span-2">
                    <label for="agent-appointment-date" class="mb-1.5 block text-xs font-semibold text-slate-700">Scheduled date</label>
                    <input
                        id="agent-appointment-date"
                        type="date"
                        name="date"
                        value="{{ $filters['date'] }}"
                        onchange="this.form.requestSubmit()"
                        class="w-full rounded-lg border border-[#E2E8F0] bg-[#F8F9FA] px-3 py-2 text-sm text-[#0F172A] focus:border-[#C6A15B] focus:bg-white focus:outline-none focus:ring-1 focus:ring-[#C6A15B]"
                    >
                </div>
                <div class="flex items-center gap-2 lg:col-span-4">
                    <button type="submit" class="flex-1 rounded-lg bg-[#0F172A] px-3 py-2 text-sm font-semibold text-white transition hover:bg-slate-800 focus:outline-none focus:ring-2 focus:ring-[#C6A15B] focus:ring-offset-2">Filter</button>
                    <a href="{{ $showRescheduleRequests
                        ? route('role.agent-appointments.index', ['roleSlug' => $roleSlug, 'reschedule_requests' => 1])
                        : route('role.agent-appointments.index', ['roleSlug' => $roleSlug]) }}" title="Reset Filters" aria-label="Reset filters" class="shrink-0 rounded-lg border border-[#E2E8F0] p-2 text-slate-500 transition hover:bg-slate-50 hover:text-[#0F172A]">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                        </svg>
                    </a>
                </div>
            </div>
        </form>

        <div class="overflow-hidden rounded-xl border border-[#E2E8F0] bg-white shadow-sm">
            @if ($appointments->isEmpty())
                <div class="px-4 py-16 text-center" role="status">
                    <div class="mx-auto mb-3 flex h-12 w-12 items-center justify-center rounded-full bg-slate-100 text-slate-400">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5v12a2 2 0 002 2z" />
                        </svg>
                    </div>
                    @if ($showRescheduleRequests)
                        <p class="text-sm font-semibold text-[#0F172A]">No pending reschedule requests</p>
                        <p class="mx-auto mt-1 max-w-sm text-xs text-slate-500">Customer-requested appointment changes assigned to you will appear here.</p>
                        <a href="{{ route('role.agent-appointments.index', ['roleSlug' => $roleSlug]) }}" class="mt-4 inline-flex rounded-lg border border-[#E2E8F0] px-3.5 py-1.5 text-xs font-semibold text-[#0F172A] hover:bg-slate-50">View all appointments</a>
                    @elseif ($hasActiveFilters)
                        <p class="text-sm font-semibold text-[#0F172A]">No appointments match your filters</p>
                        <p class="mx-auto mt-1 max-w-sm text-xs text-slate-500">Try a different search or filter to find an assigned appointment.</p>
                        <a href="{{ route('role.agent-appointments.index', ['roleSlug' => $roleSlug]) }}" class="mt-4 inline-flex rounded-lg border border-[#E2E8F0] px-3.5 py-1.5 text-xs font-semibold text-[#0F172A] hover:bg-slate-50">Clear all filters</a>
                    @else
                        <p class="text-sm font-semibold text-[#0F172A]">No assigned appointments yet</p>
                        <p class="mx-auto mt-1 max-w-sm text-xs text-slate-500">Appointments assigned to you will appear here.</p>
                    @endif
                </div>
            @else
            <div class="hidden overflow-x-auto md:block" data-testid="agent-appointment-table">
                <table class="w-full border-collapse text-left">
                    <thead>
                        <tr class="border-b border-[#E2E8F0] bg-[#F8F9FA] text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                            <th scope="col" class="px-4 py-3.5">Customer</th>
                            <th scope="col" class="px-4 py-3.5">Property</th>
                            <th scope="col" class="px-4 py-3.5">Scheduled</th>
                            <th scope="col" class="px-4 py-3.5">Duration</th>
                            <th scope="col" class="px-4 py-3.5">Location</th>
                            <th scope="col" class="px-4 py-3.5">Status</th>
                            <th scope="col" class="px-4 py-3.5 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#E2E8F0] text-sm">
                        @forelse ($appointments as $appointment)
                            @php
                                $statusClasses = \App\Support\AppointmentStatus::classes((string) $appointment->status);
                                if ($appointment->hasPendingCustomerRescheduleRequest()) {
                                    $statusClasses = 'border-amber-200 bg-amber-50 text-amber-700';
                                }
                                $customer = $appointment->customerForDisplay();
                                $property = $appointment->propertyForDisplay();
                            @endphp
                            <tr class="transition hover:bg-slate-50/80">
                                <td class="whitespace-nowrap px-4 py-3.5">
                                    <div class="flex items-center gap-3">
                                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full border border-[#E2E8F0] bg-slate-100 text-xs font-semibold text-[#0F172A]">
                                            {{ $customer?->name ? strtoupper(substr($customer->name, 0, 1)) : '?' }}
                                        </span>
                                        <div>
                                            <p class="font-medium text-[#0F172A]">{{ $customer?->name ?: 'Customer unavailable' }}</p>
                                            @if ($customer?->email)
                                                <p class="text-xs text-slate-500">{{ $customer->email }}</p>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 py-3.5">
                                    <p class="max-w-[220px] truncate font-medium text-[#0F172A]">{{ $property?->title ?: 'Property unavailable' }}</p>
                                    @if ($property?->address?->address_line)
                                        <p class="max-w-[220px] truncate text-xs text-slate-500">{{ $property->address->address_line }}</p>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-4 py-3.5">
                                    @if ($appointment->scheduled_at)
                                        <p class="font-medium text-[#0F172A]">{{ $appointment->scheduled_at->format('M j, Y') }}</p>
                                        <p class="text-xs text-slate-500">{{ $appointment->scheduled_at->format('g:i A') }}</p>
                                    @else
                                        <span class="text-slate-400">Not scheduled</span>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-4 py-3.5 text-slate-700">
                                    {{ $appointment->duration_minutes ? $appointment->duration_minutes.' min' : 'â€”' }}
                                </td>
                                <td class="px-4 py-3.5">
                                    <p class="max-w-[200px] truncate text-slate-700">{{ $appointment->location ?: 'Not specified' }}</p>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3.5">
                                    <span class="inline-flex items-center gap-1.5 rounded-full border px-2.5 py-1 text-xs font-semibold capitalize {{ $statusClasses }}">
                                        <span class="h-1.5 w-1.5 rounded-full bg-current"></span>
                                        {{ $appointment->displayStatusLabel() }}
                                    </span>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3.5 text-right">
                                    <a
                                        href="{{ route('role.agent-appointments.show', ['roleSlug' => $roleSlug, 'appointment' => $appointment->id]) }}{{ $showRescheduleRequests ? '?reschedule_requests=1' : '' }}"
                                        title="View Details"
                                        aria-label="View appointment #{{ $appointment->id }} details"
                                        class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-600 transition-colors hover:bg-slate-50 hover:text-slate-900"
                                    >
                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12s3.5-6.75 9.75-6.75S21.75 12 21.75 12 18.25 18.75 12 18.75 2.25 12 2.25 12Z" />
                                            <circle cx="12" cy="12" r="3" />
                                        </svg>
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-4 py-16 text-center">
                                    <div class="mx-auto mb-3 flex h-12 w-12 items-center justify-center rounded-full bg-slate-100 text-slate-400">
                                        <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                        </svg>
                                    </div>
                                    @if ($showRescheduleRequests)
                                        <p class="text-sm font-semibold text-[#0F172A]">No pending reschedule requests</p>
                                    @elseif ($hasActiveFilters)
                                        <p class="text-sm font-semibold text-[#0F172A]">No appointments match your filters</p>
                                        <p class="mx-auto mt-1 max-w-sm text-xs text-slate-500">Try a different search or filter to find an assigned appointment.</p>
                                        <a href="{{ route('role.agent-appointments.index', ['roleSlug' => $roleSlug]) }}" class="mt-4 inline-flex rounded-lg border border-[#E2E8F0] px-3.5 py-1.5 text-xs font-semibold text-[#0F172A] hover:bg-slate-50">Clear all filters</a>
                                    @else
                                        <p class="text-sm font-semibold text-[#0F172A]">No assigned appointments yet</p>
                                        <p class="mx-auto mt-1 max-w-sm text-xs text-slate-500">Appointments assigned to you will appear here.</p>
                                    @endif
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="space-y-3 p-3 md:hidden" data-testid="agent-appointment-cards">
                @foreach ($appointments as $appointment)
                    @php
                        $statusClasses = \App\Support\AppointmentStatus::classes((string) $appointment->status);
                        if ($appointment->hasPendingCustomerRescheduleRequest()) {
                            $statusClasses = 'border-amber-200 bg-amber-50 text-amber-700';
                        }
                        $customer = $appointment->customerForDisplay();
                        $property = $appointment->propertyForDisplay();
                    @endphp
                    <article class="rounded-xl border border-[#E2E8F0] bg-white p-4 shadow-sm" data-testid="agent-appointment-card">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <h3 class="mt-1 text-sm font-bold text-[#0F172A]">
                                    {{ $customer?->name ?: 'Customer unavailable' }}
                                </h3>
                            </div>
                            <span class="inline-flex shrink-0 items-center gap-1.5 rounded-full border px-2.5 py-1 text-xs font-semibold capitalize {{ $statusClasses }}">
                                <span class="h-1.5 w-1.5 rounded-full bg-current"></span>
                                {{ $appointment->displayStatusLabel() }}
                            </span>
                        </div>

                        <div class="mt-3 border-t border-[#E2E8F0] pt-3">
                            <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-500">Property</p>
                            <p class="mt-1 text-sm font-semibold text-[#0F172A]">
                                {{ $property?->title ?: 'Property unavailable' }}
                            </p>
                        </div>

                        <dl class="mt-3 grid grid-cols-2 gap-x-4 gap-y-3">
                            <div>
                                <dt class="text-[11px] font-semibold uppercase tracking-wide text-slate-500">Scheduled</dt>
                                <dd class="mt-1 text-sm text-slate-700">
                                    @if ($appointment->scheduled_at)
                                        {{ $appointment->scheduled_at->format('M j, Y') }}
                                        <span class="block">{{ $appointment->scheduled_at->format('g:i A') }}</span>
                                    @else
                                        Not scheduled
                                    @endif
                                </dd>
                            </div>
                            <div>
                                <dt class="text-[11px] font-semibold uppercase tracking-wide text-slate-500">Duration</dt>
                                <dd class="mt-1 text-sm text-slate-700">{{ $appointment->duration_minutes ? $appointment->duration_minutes.' minutes' : 'Not specified' }}</dd>
                            </div>
                            <div class="col-span-2">
                                <dt class="text-[11px] font-semibold uppercase tracking-wide text-slate-500">Location</dt>
                                <dd class="mt-1 break-words text-sm text-slate-700">{{ $appointment->location ?: 'Not specified' }}</dd>
                            </div>
                        </dl>

                        <div class="mt-4 flex justify-end">
                            <a
                                href="{{ route('role.agent-appointments.show', ['roleSlug' => $roleSlug, 'appointment' => $appointment->id]) }}{{ $showRescheduleRequests ? '?reschedule_requests=1' : '' }}"
                                title="View Details"
                                aria-label="View appointment #{{ $appointment->id }} details"
                                class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-600 transition-colors hover:bg-slate-50 hover:text-slate-900 focus:outline-none focus:ring-2 focus:ring-[#C6A15B] focus:ring-offset-2"
                            >
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12s3.5-6.75 9.75-6.75S21.75 12 21.75 12 18.25 18.75 12 18.75 2.25 12 2.25 12Z" />
                                    <circle cx="12" cy="12" r="3" />
                                </svg>
                            </a>
                        </div>
                    </article>
                @endforeach
            </div>
            @endif

            <div class="flex flex-col gap-3 border-t border-[#E2E8F0] bg-[#F8F9FA] px-4 py-3.5 text-xs text-slate-600 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    Showing <span class="font-semibold text-[#0F172A]">{{ $appointments->firstItem() ?? 0 }}</span>
                    to <span class="font-semibold text-[#0F172A]">{{ $appointments->lastItem() ?? 0 }}</span>
                    of <span class="font-semibold text-[#0F172A]">{{ $appointments->total() }}</span> appointments
                </div>
                <div class="flex items-center gap-1.5">
                    @if ($appointments->previousPageUrl())
                        <a href="{{ $appointments->previousPageUrl() }}" rel="prev" class="rounded-lg border border-[#E2E8F0] bg-white px-3 py-1.5 font-medium hover:bg-slate-50">Previous</a>
                    @else
                        <span aria-disabled="true" class="cursor-not-allowed rounded-lg border border-[#E2E8F0] bg-white px-3 py-1.5 font-medium opacity-50">Previous</span>
                    @endif
                    <span class="px-3 py-1.5 font-semibold text-[#0F172A]">Page {{ $appointments->currentPage() }} of {{ $appointments->lastPage() }}</span>
                    @if ($appointments->nextPageUrl())
                        <a href="{{ $appointments->nextPageUrl() }}" rel="next" class="rounded-lg border border-[#E2E8F0] bg-white px-3 py-1.5 font-medium hover:bg-slate-50">Next</a>
                    @else
                        <span aria-disabled="true" class="cursor-not-allowed rounded-lg border border-[#E2E8F0] bg-white px-3 py-1.5 font-medium opacity-50">Next</span>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection

