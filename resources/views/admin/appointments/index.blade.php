@extends('layouts.app')

@section('title', 'Appointment Management')
@section('description', 'Review appointments across all listings.')

@push('head')
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        [x-cloak] { display: none !important; }
        .appointment-management { font-family: Inter, system-ui, sans-serif; }
        .appointment-management [data-appointment-kpi] {
            border-color: #35465c;
            background: linear-gradient(145deg, #1b2a40, #142136);
            box-shadow: 0 12px 30px rgba(2, 6, 23, 0.18);
        }
        .appointment-management [data-appointment-kpi][data-kpi-tone="slate"] {
            border-color: #8c7545;
            background: linear-gradient(145deg, #393323, #222638);
        }
        .appointment-management [data-appointment-kpi][data-kpi-tone="amber"] {
            border-color: #806632;
            background: linear-gradient(145deg, #332d23, #202638);
        }
        .appointment-management [data-appointment-kpi][data-kpi-tone="blue"] {
            border-color: #345d8d;
            background: linear-gradient(145deg, #1c385e, #17263f);
        }
        .appointment-management [data-appointment-kpi][data-kpi-tone="emerald"] {
            border-color: #287363;
            background: linear-gradient(145deg, #16463f, #172c3a);
        }
        .appointment-management [data-appointment-kpi][data-kpi-tone="rose"] {
            border-color: #7a4055;
            background: linear-gradient(145deg, #3b2436, #25243a);
        }
        .appointment-management [data-appointment-kpi] .appointment-kpi-label { color: #c3cfdd; }
        .appointment-management [data-appointment-kpi] .appointment-kpi-value { color: #fff; }
        .appointment-management [data-appointment-kpi] .appointment-kpi-note { color: #c0ccdc; }
        .appointment-management [data-appointment-kpi] .appointment-kpi-icon {
            border: 1px solid currentColor;
            background: rgba(255, 255, 255, 0.08);
            color: #f4c95d;
        }
        .appointment-management [data-appointment-kpi][data-kpi-tone="blue"] .appointment-kpi-icon { color: #69aefb; }
        .appointment-management [data-appointment-kpi][data-kpi-tone="emerald"] .appointment-kpi-icon { color: #55d6a6; }
        .appointment-management [data-appointment-kpi][data-kpi-tone="rose"] .appointment-kpi-icon { color: #ff8ea1; }
        .appointment-management [data-appointment-kpi]:hover { filter: brightness(1.1); }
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
                <p class="mt-1 text-sm text-slate-500">Review property viewing requests and assign an Agent to each customer.</p>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-5">
            @foreach ([
                ['label' => 'Total Appointments', 'value' => $statistics['total'], 'note' => 'All appointment records', 'tone' => 'slate', 'icon' => 'M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z'],
                ['label' => 'Awaiting Action', 'value' => collect(['requested', 'assigned', 'pending_confirmation', 'rescheduled'])->sum(fn ($status) => (int) $statistics['by_status']->get($status, 0)), 'note' => 'Current status', 'tone' => 'amber', 'icon' => 'M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z'],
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
                <div data-appointment-kpi data-kpi-tone="{{ $card['tone'] }}" class="rounded-xl border border-[#E2E8F0] bg-white p-5 shadow-sm transition hover:border-slate-300">
                    <div class="flex items-center justify-between">
                        <span class="appointment-kpi-label text-xs font-semibold uppercase tracking-wider text-slate-500">{{ $card['label'] }}</span>
                        <span class="appointment-kpi-icon flex h-9 w-9 items-center justify-center rounded-lg {{ $toneClasses }}">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="{{ $card['icon'] }}" />
                            </svg>
                        </span>
                    </div>
                    <div class="mt-3 flex items-baseline justify-between">
                        <p class="appointment-kpi-value text-2xl font-bold text-[#0F172A]">{{ number_format($card['value']) }}</p>
                        <span class="appointment-kpi-note text-xs text-slate-500">{{ $card['note'] }}</span>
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
                        class="w-full rounded-lg border border-[#E2E8F0] bg-[#F8F9FA] py-2 pl-10 pr-3.5 text-sm text-[#0F172A] placeholder-slate-400 transition focus:border-[#C6A15B] focus:bg-white focus:outline-none focus:ring-1 focus:ring-[#C6A15B]"
                    >
                </div>
                <div class="lg:col-span-2">
                    <select name="status" aria-label="Filter by status" onchange="this.form.requestSubmit()" class="w-full rounded-lg border border-[#E2E8F0] bg-[#F8F9FA] px-3 py-2 text-sm text-[#0F172A] focus:border-[#C6A15B] focus:bg-white focus:outline-none focus:ring-1 focus:ring-[#C6A15B]">
                        <option value="">All Statuses</option>
                        @foreach ($statuses as $status)
                            <option value="{{ $status }}" @selected($filters['status'] === $status)>{{ \Illuminate\Support\Str::headline($status) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="lg:col-span-2">
                    <select name="agent_id" aria-label="Filter by agent" onchange="this.form.requestSubmit()" class="w-full rounded-lg border border-[#E2E8F0] bg-[#F8F9FA] px-3 py-2 text-sm text-[#0F172A] focus:border-[#C6A15B] focus:bg-white focus:outline-none focus:ring-1 focus:ring-[#C6A15B]">
                        <option value="">All Agents</option>
                        @foreach ($agents as $agent)
                            <option value="{{ $agent->id }}" @selected((string) $filters['agent_id'] === (string) $agent->id)>{{ $agent->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="flex items-center gap-2 lg:col-span-4">
                    <input
                        type="date"
                        name="date"
                        value="{{ $filters['date'] }}"
                        aria-label="Filter by appointment date"
                        onchange="this.form.requestSubmit()"
                        class="min-w-0 w-full rounded-lg border border-[#E2E8F0] bg-[#F8F9FA] px-3 py-2 text-sm text-[#0F172A] focus:border-[#C6A15B] focus:bg-white focus:outline-none focus:ring-1 focus:ring-[#C6A15B]"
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
                                $statusClasses = \App\Support\AppointmentStatus::classes((string) $appointment->status);
                                $hasPendingCustomerRescheduleRequest = $appointment->hasPendingCustomerRescheduleRequest();
                                if ($hasPendingCustomerRescheduleRequest) {
                                    $statusClasses = 'border-amber-200 bg-amber-50 text-amber-700';
                                }
                                $customer = $appointment->customerForDisplay();
                                $property = $appointment->propertyForDisplay();
                            @endphp
                            <tr class="transition hover:bg-slate-50/80">
                                <td class="whitespace-nowrap px-4 py-3.5 font-mono text-xs font-semibold text-[#0F172A]">
                                    #{{ $appointment->id }}
                                </td>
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
                                    <p class="max-w-[230px] truncate font-medium text-[#0F172A]">{{ $property?->title ?: 'Property unavailable' }}</p>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3.5">
                                    @if ($appointment->assignedAgent())
                                        <div class="flex items-center gap-2">
                                            <span class="h-2 w-2 rounded-full bg-[#C6A15B]"></span>
                                            <span class="font-medium text-slate-700">{{ $appointment->assignedAgent()->name }}</span>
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
                                        {{ $appointment->displayStatusLabel() }}
                                    </span>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3.5 text-xs text-slate-500">{{ $appointment->created_at?->format('M j, Y') ?? 'Not recorded' }}</td>
                                <td class="whitespace-nowrap px-4 py-3.5 text-right">
                                    <a
                                        href="{{ route('role.appointments.show', ['roleSlug' => $roleSlug, 'appointment' => $appointment->id]) }}"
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
                $selectedStatusClasses = \App\Support\AppointmentStatus::classes((string) $selectedAppointment->status);
                if ($selectedAppointment->hasPendingCustomerRescheduleRequest()) {
                    $selectedStatusClasses = 'border-amber-200 bg-amber-50 text-amber-700';
                }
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
                                <span class="rounded-full border px-2.5 py-0.5 text-xs font-semibold capitalize {{ $selectedStatusClasses }}">{{ $selectedAppointment->displayStatusLabel() }}</span>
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
                            <p class="font-bold text-[#0F172A]">{{ $selectedAppointment->propertyForDisplay()?->title ?: 'Property unavailable' }}</p>
                            <p class="text-xs text-slate-600">{{ $selectedAppointment->inquiry?->subject ?: 'No inquiry subject recorded.' }}</p>
                        </section>

                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <section class="space-y-2 rounded-xl border border-[#E2E8F0] bg-white p-4">
                                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-400">Customer Information</h3>
                                <p class="text-sm font-semibold text-[#0F172A]">{{ $selectedAppointment->customerForDisplay()?->name ?: 'Customer unavailable' }}</p>
                                <p class="break-all text-xs text-slate-600">{{ $selectedAppointment->customerForDisplay()?->email ?: 'Email unavailable' }}</p>
                            </section>
                            <section class="space-y-2 rounded-xl border border-[#E2E8F0] bg-white p-4">
                                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-400">Assigned Agent</h3>
                                <p class="text-sm font-semibold text-[#0F172A]">{{ $selectedAppointment->assignedAgent()?->name ?: 'Unassigned' }}</p>
                                @if ($selectedAppointment->assignedAgent()?->email)
                                    <p class="break-all text-xs text-slate-600">{{ $selectedAppointment->assignedAgent()->email }}</p>
                                @endif
                            </section>
                        </div>

                        <section class="space-y-4 rounded-xl border border-[#E2E8F0] bg-white p-4">
                            <h3 class="text-xs font-bold uppercase tracking-wider text-slate-400">Appointment Status History</h3>
                            @forelse ($selectedAppointment->statusHistories as $history)
                                <div class="relative ml-2 border-l-2 border-[#E2E8F0] pb-1 pl-5">
                                    <span class="absolute -left-[7px] top-1 h-2.5 w-2.5 rounded-full bg-[#C6A15B] ring-4 ring-white"></span>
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

