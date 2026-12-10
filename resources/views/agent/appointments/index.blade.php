@extends('layouts.app')

@section('title', 'My Appointments')
@section('description', 'Review the appointments assigned to you.')

@push('head')
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        .agent-appointments { font-family: "Plus Jakarta Sans", sans-serif; }
    </style>
@endpush

@section('content')
    <div class="agent-appointments space-y-6 text-[#0F172A]">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-2xl font-bold tracking-tight text-[#0F172A]">My Appointments</h2>
                <p class="mt-1 text-sm text-slate-500">Appointments currently assigned to you. Only your active assignments are shown.</p>
            </div>
            <span class="inline-flex w-fit items-center gap-2 rounded-full border border-[#E2E8F0] bg-white px-3 py-1.5 text-xs font-medium text-slate-500">
                <span class="h-2 w-2 rounded-full bg-[#B49155]"></span>
                {{ number_format($appointments->total()) }} assigned
            </span>
        </div>

        <form method="GET" action="{{ route('role.agent-appointments.index', ['roleSlug' => $roleSlug]) }}" class="rounded-xl border border-[#E2E8F0] bg-white p-4 shadow-sm">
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
                        class="w-full rounded-lg border border-[#E2E8F0] bg-[#F8F9FA] py-2 pl-10 pr-3.5 text-sm text-[#0F172A] placeholder-slate-400 transition focus:border-[#B49155] focus:bg-white focus:outline-none focus:ring-1 focus:ring-[#B49155]"
                    >
                </div>
                <div class="lg:col-span-2">
                    <label for="agent-appointment-status" class="mb-1.5 block text-xs font-semibold text-slate-700">Status</label>
                    <select id="agent-appointment-status" name="status" onchange="this.form.requestSubmit()" class="w-full rounded-lg border border-[#E2E8F0] bg-[#F8F9FA] px-3 py-2 text-sm text-[#0F172A] focus:border-[#B49155] focus:bg-white focus:outline-none focus:ring-1 focus:ring-[#B49155]">
                        <option value="">All Statuses</option>
                        @foreach ($statuses as $status)
                            <option value="{{ $status }}" @selected($filters['status'] === $status)>{{ \Illuminate\Support\Str::headline($status) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="lg:col-span-2">
                    <label for="agent-appointment-type" class="mb-1.5 block text-xs font-semibold text-slate-700">Type</label>
                    <select id="agent-appointment-type" name="type" onchange="this.form.requestSubmit()" class="w-full rounded-lg border border-[#E2E8F0] bg-[#F8F9FA] px-3 py-2 text-sm text-[#0F172A] focus:border-[#B49155] focus:bg-white focus:outline-none focus:ring-1 focus:ring-[#B49155]">
                        <option value="">All Types</option>
                        @foreach ($appointmentTypes as $type)
                            <option value="{{ $type }}" @selected($filters['type'] === $type)>{{ \Illuminate\Support\Str::headline($type) }}</option>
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
                        class="w-full rounded-lg border border-[#E2E8F0] bg-[#F8F9FA] px-3 py-2 text-sm text-[#0F172A] focus:border-[#B49155] focus:bg-white focus:outline-none focus:ring-1 focus:ring-[#B49155]"
                    >
                </div>
                <div class="flex items-center gap-2 lg:col-span-2">
                    <button type="submit" class="flex-1 rounded-lg bg-[#0F172A] px-3 py-2 text-sm font-semibold text-white transition hover:bg-slate-800 focus:outline-none focus:ring-2 focus:ring-[#B49155] focus:ring-offset-2">Filter</button>
                    <a href="{{ route('role.agent-appointments.index', ['roleSlug' => $roleSlug]) }}" title="Reset Filters" aria-label="Reset filters" class="shrink-0 rounded-lg border border-[#E2E8F0] p-2 text-slate-500 transition hover:bg-slate-50 hover:text-[#0F172A]">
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
                    @if ($hasActiveFilters)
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
                            <th scope="col" class="px-4 py-3.5">Appointment ID</th>
                            <th scope="col" class="px-4 py-3.5">Customer</th>
                            <th scope="col" class="px-4 py-3.5">Property</th>
                            <th scope="col" class="px-4 py-3.5">Type</th>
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
                                $statusClasses = match (strtolower((string) $appointment->status)) {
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
                                    <p class="max-w-[220px] truncate font-medium text-[#0F172A]">{{ $appointment->inquiry?->propertyListing?->property?->title ?: 'Property unavailable' }}</p>
                                    @if ($appointment->inquiry?->propertyListing?->property?->address?->address_line)
                                        <p class="max-w-[220px] truncate text-xs text-slate-500">{{ $appointment->inquiry->propertyListing->property->address->address_line }}</p>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-4 py-3.5 capitalize text-slate-700">{{ \Illuminate\Support\Str::headline($appointment->appointment_type) }}</td>
                                <td class="whitespace-nowrap px-4 py-3.5">
                                    @if ($appointment->scheduled_at)
                                        <p class="font-medium text-[#0F172A]">{{ $appointment->scheduled_at->format('M j, Y') }}</p>
                                        <p class="text-xs text-slate-500">{{ $appointment->scheduled_at->format('g:i A') }}</p>
                                    @else
                                        <span class="text-slate-400">Not scheduled</span>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-4 py-3.5 text-slate-700">
                                    {{ $appointment->duration_minutes ? $appointment->duration_minutes.' min' : '—' }}
                                </td>
                                <td class="px-4 py-3.5">
                                    <p class="max-w-[200px] truncate text-slate-700">{{ $appointment->location ?: 'Not specified' }}</p>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3.5">
                                    <span class="inline-flex items-center gap-1.5 rounded-full border px-2.5 py-1 text-xs font-semibold capitalize {{ $statusClasses }}">
                                        <span class="h-1.5 w-1.5 rounded-full bg-current"></span>
                                        {{ \Illuminate\Support\Str::headline($appointment->status) }}
                                    </span>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3.5 text-right">
                                    <a
                                        href="{{ route('role.agent-appointments.show', ['roleSlug' => $roleSlug, 'appointment' => $appointment->id]) }}"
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
                                    @if ($hasActiveFilters)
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
                        $statusClasses = match (strtolower((string) $appointment->status)) {
                            'pending' => 'border-amber-200 bg-amber-50 text-amber-700',
                            'confirmed' => 'border-blue-200 bg-blue-50 text-blue-700',
                            'completed' => 'border-emerald-200 bg-emerald-50 text-emerald-700',
                            'cancelled' => 'border-rose-200 bg-rose-50 text-rose-700',
                            'rescheduled' => 'border-purple-200 bg-purple-50 text-purple-700',
                            default => 'border-slate-200 bg-slate-50 text-slate-700',
                        };
                    @endphp
                    <article class="rounded-xl border border-[#E2E8F0] bg-white p-4 shadow-sm" data-testid="agent-appointment-card">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <p class="font-mono text-xs font-semibold text-slate-500">Appointment ID #{{ $appointment->id }}</p>
                                <h3 class="mt-1 text-sm font-bold text-[#0F172A]">
                                    {{ $appointment->inquiry?->customer?->name ?: 'Customer unavailable' }}
                                </h3>
                            </div>
                            <span class="inline-flex shrink-0 items-center gap-1.5 rounded-full border px-2.5 py-1 text-xs font-semibold capitalize {{ $statusClasses }}">
                                <span class="h-1.5 w-1.5 rounded-full bg-current"></span>
                                {{ \Illuminate\Support\Str::headline($appointment->status) }}
                            </span>
                        </div>

                        <div class="mt-3 border-t border-[#E2E8F0] pt-3">
                            <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-500">Property</p>
                            <p class="mt-1 text-sm font-semibold text-[#0F172A]">
                                {{ $appointment->inquiry?->propertyListing?->property?->title ?: 'Property unavailable' }}
                            </p>
                        </div>

                        <dl class="mt-3 grid grid-cols-2 gap-x-4 gap-y-3">
                            <div>
                                <dt class="text-[11px] font-semibold uppercase tracking-wide text-slate-500">Appointment type</dt>
                                <dd class="mt-1 text-sm text-slate-700">{{ \Illuminate\Support\Str::headline($appointment->appointment_type) }}</dd>
                            </div>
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
                            <div>
                                <dt class="text-[11px] font-semibold uppercase tracking-wide text-slate-500">Location</dt>
                                <dd class="mt-1 break-words text-sm text-slate-700">{{ $appointment->location ?: 'Not specified' }}</dd>
                            </div>
                        </dl>

                        <a
                            href="{{ route('role.agent-appointments.show', ['roleSlug' => $roleSlug, 'appointment' => $appointment->id]) }}"
                            class="mt-4 inline-flex w-full items-center justify-center rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm font-semibold text-[#0F172A] transition hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-[#B49155] focus:ring-offset-2"
                            aria-label="View appointment #{{ $appointment->id }} details"
                        >View Details</a>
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
