@extends('layouts.app')

@section('title', 'Appointment Management')
@section('description', 'Review appointments across all listings.')

@push('head')
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        [x-cloak] { display: none !important; }
        .appointment-management { font-family: "Plus Jakarta Sans", sans-serif; }
    </style>
@endpush

@section('content')
    <div
        x-data="{ detailsDrawerOpen: @js($selectedAppointment !== null) }"
        class="appointment-management space-y-6 text-[#0F172A]"
    >
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-2xl font-bold tracking-tight text-[#0F172A]">Appointment Management</h2>
                <p class="mt-1 text-sm text-slate-500">Review property viewings, private tours, and customer appointments across all listings.</p>
            </div>
            <div class="flex flex-wrap items-center gap-3">
                <a
                    href="{{ route('role.appointments.create', ['roleSlug' => $roleSlug]) }}"
                    class="inline-flex items-center gap-2 rounded-lg bg-[#0F172A] px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-slate-800 focus:outline-none focus:ring-2 focus:ring-[#B49155] focus:ring-offset-2"
                >
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14m-7-7h14" />
                    </svg>
                    Create Appointment
                </a>
                <span class="inline-flex w-fit items-center gap-2 rounded-full border border-[#E2E8F0] bg-white px-3 py-1.5 text-xs font-medium text-slate-500">
                    <span class="h-2 w-2 rounded-full bg-[#B49155]"></span>
                    Read-only records
                </span>
            </div>
        </div>

        @if (session('status'))
            <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800" role="status">
                {{ session('status') }}
            </div>
        @endif

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-5">
            @foreach ([
                ['label' => 'Total Appointments', 'value' => $statistics['total'], 'note' => 'All appointment records', 'tone' => 'slate', 'icon' => 'M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z'],
                ['label' => 'Pending', 'value' => $statistics['by_status']->get('pending', 0), 'note' => 'Current status', 'tone' => 'amber', 'icon' => 'M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z'],
                ['label' => 'Confirmed', 'value' => $statistics['by_status']->get('confirmed', 0), 'note' => 'Current status', 'tone' => 'blue', 'icon' => 'M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z'],
                ['label' => 'Completed', 'value' => $statistics['by_status']->get('completed', 0), 'note' => 'Current status', 'tone' => 'emerald', 'icon' => 'M5 13l4 4L19 7'],
                ['label' => 'Cancelled', 'value' => $statistics['by_status']->get('cancelled', 0), 'note' => 'Current status', 'tone' => 'rose', 'icon' => 'M6 18L18 6M6 6l12 12'],
            ] as $card)
                @php
                    $toneClasses = [
                        'slate' => 'bg-slate-100 text-[#0F172A]',
                        'amber' => 'bg-amber-50 text-amber-600',
                        'blue' => 'bg-blue-50 text-blue-600',
                        'emerald' => 'bg-emerald-50 text-emerald-600',
                        'rose' => 'bg-rose-50 text-rose-600',
                    ][$card['tone']];
                @endphp
                <div class="rounded-xl border border-[#E2E8F0] bg-white p-5 shadow-sm transition hover:border-slate-300">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ $card['label'] }}</span>
                        <span class="flex h-9 w-9 items-center justify-center rounded-lg {{ $toneClasses }}">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="{{ $card['icon'] }}" />
                            </svg>
                        </span>
                    </div>
                    <div class="mt-3 flex items-baseline justify-between">
                        <p class="text-2xl font-bold text-[#0F172A]">{{ number_format($card['value']) }}</p>
                        <span class="text-xs text-slate-500">{{ $card['note'] }}</span>
                    </div>
                </div>
            @endforeach
        </div>

        <form method="GET" action="{{ route('role.appointments.index', ['roleSlug' => $roleSlug]) }}" class="rounded-xl border border-[#E2E8F0] bg-white p-4 shadow-sm">
            <div class="grid grid-cols-1 items-center gap-3 md:grid-cols-2 lg:grid-cols-12">
                <div class="relative lg:col-span-4">
                    <svg class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                    </svg>
                    <input
                        type="search"
                        name="search"
                        value="{{ $filters['search'] }}"
                        placeholder="Search customer, agent, property, or ID..."
                        aria-label="Search appointments"
                        class="w-full rounded-lg border border-[#E2E8F0] bg-[#F8F9FA] py-2 pl-10 pr-3.5 text-sm text-[#0F172A] placeholder-slate-400 transition focus:border-[#B49155] focus:bg-white focus:outline-none focus:ring-1 focus:ring-[#B49155]"
                    >
                </div>
                <div class="lg:col-span-2">
                    <select name="status" aria-label="Filter by status" onchange="this.form.requestSubmit()" class="w-full rounded-lg border border-[#E2E8F0] bg-[#F8F9FA] px-3 py-2 text-sm text-[#0F172A] focus:border-[#B49155] focus:bg-white focus:outline-none focus:ring-1 focus:ring-[#B49155]">
                        <option value="">All Statuses</option>
                        @foreach ($statuses as $status)
                            <option value="{{ $status }}" @selected($filters['status'] === $status)>{{ \Illuminate\Support\Str::headline($status) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="lg:col-span-2">
                    <select name="agent_id" aria-label="Filter by agent" onchange="this.form.requestSubmit()" class="w-full rounded-lg border border-[#E2E8F0] bg-[#F8F9FA] px-3 py-2 text-sm text-[#0F172A] focus:border-[#B49155] focus:bg-white focus:outline-none focus:ring-1 focus:ring-[#B49155]">
                        <option value="">All Agents</option>
                        @foreach ($agents as $agent)
                            <option value="{{ $agent->id }}" @selected((string) $filters['agent_id'] === (string) $agent->id)>{{ $agent->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="lg:col-span-2">
                    <select name="type" aria-label="Filter by appointment type" onchange="this.form.requestSubmit()" class="w-full rounded-lg border border-[#E2E8F0] bg-[#F8F9FA] px-3 py-2 text-sm text-[#0F172A] focus:border-[#B49155] focus:bg-white focus:outline-none focus:ring-1 focus:ring-[#B49155]">
                        <option value="">All Types</option>
                        @foreach ($appointmentTypes as $type)
                            <option value="{{ $type }}" @selected($filters['type'] === $type)>{{ \Illuminate\Support\Str::headline($type) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="flex items-center gap-2 lg:col-span-2">
                    <input
                        type="date"
                        name="date"
                        value="{{ $filters['date'] }}"
                        aria-label="Filter by appointment date"
                        onchange="this.form.requestSubmit()"
                        class="min-w-0 w-full rounded-lg border border-[#E2E8F0] bg-[#F8F9FA] px-3 py-2 text-sm text-[#0F172A] focus:border-[#B49155] focus:bg-white focus:outline-none focus:ring-1 focus:ring-[#B49155]"
                    >
                    <a href="{{ route('role.appointments.index', ['roleSlug' => $roleSlug]) }}" title="Reset Filters" aria-label="Reset filters" class="shrink-0 rounded-lg border border-[#E2E8F0] p-2 text-slate-500 transition hover:bg-slate-50 hover:text-[#0F172A]">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                        </svg>
                    </a>
                </div>
            </div>
        </form>

        <div class="overflow-hidden rounded-xl border border-[#E2E8F0] bg-white shadow-sm">
            <div class="overflow-x-auto">
                <table class="w-full border-collapse text-left">
                    <thead>
                        <tr class="border-b border-[#E2E8F0] bg-[#F8F9FA] text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                            <th scope="col" class="px-4 py-3.5">Appointment ID</th>
                            <th scope="col" class="px-4 py-3.5">Customer</th>
                            <th scope="col" class="px-4 py-3.5">Property</th>
                            <th scope="col" class="px-4 py-3.5">Agent</th>
                            <th scope="col" class="px-4 py-3.5">Appointment Date</th>
                            <th scope="col" class="px-4 py-3.5">Time</th>
                            <th scope="col" class="px-4 py-3.5">Status</th>
                            <th scope="col" class="px-4 py-3.5">Created At</th>
                            <th scope="col" class="px-4 py-3.5 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#E2E8F0] text-sm">
                        @forelse ($appointments as $appointment)
                            @php
                                $statusClasses = match (strtolower($appointment->status)) {
                                    'pending' => 'border-amber-200 bg-amber-50 text-amber-700',
                                    'confirmed' => 'border-blue-200 bg-blue-50 text-blue-700',
                                    'completed' => 'border-emerald-200 bg-emerald-50 text-emerald-700',
                                    'cancelled' => 'border-rose-200 bg-rose-50 text-rose-700',
                                    'rescheduled' => 'border-purple-200 bg-purple-50 text-purple-700',
                                    default => 'border-slate-200 bg-slate-50 text-slate-700',
                                };
                            @endphp
                            <tr class="transition hover:bg-slate-50/80">
                                <td class="whitespace-nowrap px-4 py-3.5 font-mono text-xs font-semibold text-[#0F172A]">
                                    #{{ $appointment->id }}
                                    <span class="mt-1 block font-sans text-[11px] font-normal capitalize text-slate-400">{{ \Illuminate\Support\Str::headline($appointment->appointment_type) }}</span>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3.5">
                                    <div class="flex items-center gap-3">
                                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full border border-[#E2E8F0] bg-slate-100 text-xs font-semibold text-[#0F172A]">
                                            {{ $appointment->inquiry?->customer?->name ? strtoupper(substr($appointment->inquiry->customer->name, 0, 1)) : '?' }}
                                        </span>
                                        <div>
                                            <p class="font-medium text-[#0F172A]">{{ $appointment->inquiry?->customer?->name ?: 'Customer unavailable' }}</p>
                                            @if ($appointment->inquiry?->customer?->email)
                                                <p class="text-xs text-slate-500">{{ $appointment->inquiry->customer->email }}</p>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 py-3.5">
                                    <p class="max-w-[230px] truncate font-medium text-[#0F172A]">{{ $appointment->inquiry?->propertyListing?->property?->title ?: 'Property unavailable' }}</p>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3.5">
                                    @if ($appointment->activeAssignment?->agent)
                                        <div class="flex items-center gap-2">
                                            <span class="h-2 w-2 rounded-full bg-[#B49155]"></span>
                                            <span class="font-medium text-slate-700">{{ $appointment->activeAssignment->agent->name }}</span>
                                        </div>
                                    @else
                                        <span class="text-slate-400">Unassigned</span>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-4 py-3.5 font-medium text-[#0F172A]">{{ $appointment->scheduled_at?->format('M j, Y') ?? 'Not scheduled' }}</td>
                                <td class="whitespace-nowrap px-4 py-3.5 text-xs text-slate-600">
                                    @if ($appointment->scheduled_at)
                                        {{ $appointment->scheduled_at->format('g:i A') }}
                                        @if ($appointment->duration_minutes)
                                            <span class="block text-slate-400">{{ $appointment->duration_minutes }} min</span>
                                        @endif
                                    @else
                                        <span class="text-slate-400">Not set</span>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-4 py-3.5">
                                    <span class="inline-flex items-center gap-1.5 rounded-full border px-2.5 py-1 text-xs font-semibold capitalize {{ $statusClasses }}">
                                        <span class="h-1.5 w-1.5 rounded-full bg-current"></span>
                                        {{ \Illuminate\Support\Str::headline($appointment->status) }}
                                    </span>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3.5 text-xs text-slate-500">{{ $appointment->created_at?->format('M j, Y') ?? 'Not recorded' }}</td>
                                <td class="whitespace-nowrap px-4 py-3.5 text-right">
                                    <a
                                        href="{{ route('role.appointments.show', ['roleSlug' => $roleSlug, 'appointment' => $appointment->id]) }}"
                                        class="inline-flex rounded-lg border border-[#E2E8F0] px-2.5 py-1.5 text-xs font-medium text-[#0F172A] transition hover:bg-slate-100"
                                        aria-label="View appointment #{{ $appointment->id }} details"
                                    >View Details</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="px-4 py-16 text-center">
                                    <div class="mx-auto mb-3 flex h-12 w-12 items-center justify-center rounded-full bg-slate-100 text-slate-400">
                                        <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                        </svg>
                                    </div>
                                    <p class="text-sm font-semibold text-[#0F172A]">No appointments found</p>
                                    <p class="mx-auto mt-1 max-w-sm text-xs text-slate-500">No appointments match the current search or filters.</p>
                                    <a href="{{ route('role.appointments.index', ['roleSlug' => $roleSlug]) }}" class="mt-4 inline-flex rounded-lg border border-[#E2E8F0] px-3.5 py-1.5 text-xs font-semibold text-[#0F172A] hover:bg-slate-50">Clear all filters</a>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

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

        @if ($selectedAppointment)
            @php
                $selectedStatusClasses = match (strtolower($selectedAppointment->status)) {
                    'pending' => 'border-amber-200 bg-amber-50 text-amber-700',
                    'confirmed' => 'border-blue-200 bg-blue-50 text-blue-700',
                    'completed' => 'border-emerald-200 bg-emerald-50 text-emerald-700',
                    'cancelled' => 'border-rose-200 bg-rose-50 text-rose-700',
                    'rescheduled' => 'border-purple-200 bg-purple-50 text-purple-700',
                    default => 'border-slate-200 bg-slate-50 text-slate-700',
                };
            @endphp
            <div x-show="detailsDrawerOpen" x-cloak class="fixed inset-0 z-40 overflow-hidden" role="dialog" aria-modal="true" aria-labelledby="appointment-details-heading">
                <a href="{{ request()->fullUrlWithoutQuery('appointment') }}" class="absolute inset-0 bg-slate-900/40 backdrop-blur-sm" aria-label="Close appointment details"></a>
                <aside
                    class="fixed inset-y-0 right-0 z-50 flex w-full max-w-2xl flex-col border-l border-[#E2E8F0] bg-white shadow-2xl"
                    x-transition:enter="transform transition ease-in-out duration-300"
                    x-transition:enter-start="translate-x-full"
                    x-transition:enter-end="translate-x-0"
                    x-transition:leave="transform transition ease-in-out duration-200"
                    x-transition:leave-start="translate-x-0"
                    x-transition:leave-end="translate-x-full"
                >
                    <div class="flex items-center justify-between border-b border-[#E2E8F0] bg-[#F8F9FA] px-6 py-5">
                        <div>
                            <div class="flex items-center gap-2.5">
                                <h2 id="appointment-details-heading" class="font-mono text-sm font-bold text-[#0F172A]">Appointment #{{ $selectedAppointment->id }}</h2>
                                <span class="rounded-full border px-2.5 py-0.5 text-xs font-semibold capitalize {{ $selectedStatusClasses }}">{{ \Illuminate\Support\Str::headline($selectedAppointment->status) }}</span>
                            </div>
                            <p class="mt-1 text-xs text-slate-500">Created {{ $selectedAppointment->created_at?->format('M j, Y g:i A') ?? 'date unavailable' }}</p>
                        </div>
                        <a href="{{ request()->fullUrlWithoutQuery('appointment') }}" class="rounded-lg p-2 text-slate-400 hover:bg-slate-200/50 hover:text-slate-600" aria-label="Close details">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </a>
                    </div>

                    <div class="flex-1 space-y-6 overflow-y-auto p-6">
                        <section class="space-y-3 rounded-xl border border-[#E2E8F0] bg-white p-4">
                            <h3 class="text-xs font-bold uppercase tracking-wider text-slate-400">Appointment Information</h3>
                            <div class="grid grid-cols-2 gap-4 text-sm sm:grid-cols-3">
                                <div>
                                    <p class="text-xs text-slate-500">Scheduled Date</p>
                                    <p class="mt-0.5 font-semibold text-[#0F172A]">{{ $selectedAppointment->scheduled_at?->format('M j, Y') ?? 'Not scheduled' }}</p>
                                </div>
                                <div>
                                    <p class="text-xs text-slate-500">Time</p>
                                    <p class="mt-0.5 font-semibold text-[#0F172A]">{{ $selectedAppointment->scheduled_at?->format('g:i A') ?? 'Not set' }}</p>
                                </div>
                                <div>
                                    <p class="text-xs text-slate-500">Appointment Type</p>
                                    <p class="mt-0.5 font-semibold capitalize text-[#0F172A]">{{ \Illuminate\Support\Str::headline($selectedAppointment->appointment_type) }}</p>
                                </div>
                                <div>
                                    <p class="text-xs text-slate-500">Duration</p>
                                    <p class="mt-0.5 font-semibold text-[#0F172A]">{{ $selectedAppointment->duration_minutes ? $selectedAppointment->duration_minutes.' minutes' : 'Not specified' }}</p>
                                </div>
                                <div>
                                    <p class="text-xs text-slate-500">Location</p>
                                    <p class="mt-0.5 font-semibold text-[#0F172A]">{{ $selectedAppointment->location ?: 'Not specified' }}</p>
                                </div>
                            </div>
                            <div class="border-t border-[#E2E8F0] pt-3">
                                <p class="text-xs text-slate-500">Notes</p>
                                <p class="mt-1 whitespace-pre-line rounded-lg border border-[#E2E8F0] bg-[#F8F9FA] p-3 text-sm text-slate-700">{{ $selectedAppointment->notes ?: 'No notes recorded.' }}</p>
                            </div>
                        </section>

                        <section class="space-y-3 rounded-xl border border-[#E2E8F0] bg-white p-4">
                            <h3 class="text-xs font-bold uppercase tracking-wider text-slate-400">Property Information</h3>
                            <p class="font-bold text-[#0F172A]">{{ $selectedAppointment->inquiry?->propertyListing?->property?->title ?: 'Property unavailable' }}</p>
                            <p class="text-xs text-slate-600">{{ $selectedAppointment->inquiry?->subject ?: 'No inquiry subject recorded.' }}</p>
                        </section>

                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <section class="space-y-2 rounded-xl border border-[#E2E8F0] bg-white p-4">
                                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-400">Customer Information</h3>
                                <p class="text-sm font-semibold text-[#0F172A]">{{ $selectedAppointment->inquiry?->customer?->name ?: 'Customer unavailable' }}</p>
                                <p class="break-all text-xs text-slate-600">{{ $selectedAppointment->inquiry?->customer?->email ?: 'Email unavailable' }}</p>
                            </section>
                            <section class="space-y-2 rounded-xl border border-[#E2E8F0] bg-white p-4">
                                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-400">Assigned Agent</h3>
                                <p class="text-sm font-semibold text-[#0F172A]">{{ $selectedAppointment->activeAssignment?->agent?->name ?: 'Unassigned' }}</p>
                                @if ($selectedAppointment->activeAssignment?->agent?->email)
                                    <p class="break-all text-xs text-slate-600">{{ $selectedAppointment->activeAssignment->agent->email }}</p>
                                @endif
                            </section>
                        </div>

                        <section class="space-y-4 rounded-xl border border-[#E2E8F0] bg-white p-4">
                            <h3 class="text-xs font-bold uppercase tracking-wider text-slate-400">Appointment Status History</h3>
                            @forelse ($selectedAppointment->statusHistories as $history)
                                <div class="relative ml-2 border-l-2 border-[#E2E8F0] pb-1 pl-5">
                                    <span class="absolute -left-[7px] top-1 h-2.5 w-2.5 rounded-full bg-[#B49155] ring-4 ring-white"></span>
                                    <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
                                        <p class="font-semibold text-[#0F172A]">
                                            <span class="capitalize text-slate-500">{{ $history->previous_status ? \Illuminate\Support\Str::headline($history->previous_status) : 'Initial' }}</span>
                                            <span class="mx-1 text-slate-400">&rarr;</span>
                                            <span>{{ \Illuminate\Support\Str::headline($history->new_status) }}</span>
                                        </p>
                                        <span class="text-slate-400">{{ $history->created_at?->format('M j, Y g:i A') ?? 'Date unavailable' }}</span>
                                    </div>
                                    @if ($history->remarks)
                                        <p class="mt-1 text-xs text-slate-600">{{ $history->remarks }}</p>
                                    @endif
                                    <p class="mt-0.5 text-[11px] text-slate-400">By {{ $history->changedBy?->name ?: 'Actor unavailable' }}</p>
                                </div>
                            @empty
                                <p class="text-xs text-slate-500">No status history recorded.</p>
                            @endforelse
                        </section>
                    </div>

                    <div class="flex items-center justify-between border-t border-[#E2E8F0] bg-[#F8F9FA] px-6 py-4">
                        <span class="text-xs font-medium text-slate-500">Read-only appointment details</span>
                        <a href="{{ request()->fullUrlWithoutQuery('appointment') }}" class="rounded-lg border border-[#E2E8F0] bg-white px-3.5 py-2 text-xs font-semibold text-[#0F172A] transition hover:bg-slate-50">Close</a>
                    </div>
                </aside>
            </div>
        @endif
    </div>
@endsection
