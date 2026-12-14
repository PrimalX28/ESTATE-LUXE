@extends('layouts.app')

@section('title', 'Dashboard')

@push('head')
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Plus+Jakarta+Sans:wght@500;600;700&display=swap" rel="stylesheet">
@endpush

@section('content')
    <div class="space-y-8 font-sans selection:bg-luxe-accent/20 selection:text-luxe-primary">
        <section aria-labelledby="dashboard-welcome-heading" class="flex flex-col gap-5 rounded-2xl border border-white/80 bg-white/75 p-5 shadow-sm shadow-slate-900/[0.03] backdrop-blur-sm sm:p-6 md:flex-row md:items-center md:justify-between">
            <div class="min-w-0">
                <h2 id="dashboard-welcome-heading" class="font-heading text-2xl font-bold tracking-tight text-luxe-primary sm:text-3xl">
                    Welcome back, {{ $dashboardUser->name ?? 'Admin' }}
                </h2>
                <p class="mt-2 text-sm leading-6 text-luxe-muted">Here's an overview of your agency's activities.</p>
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                @if ($canViewAdminProperties)
                    <a href="{{ route('role.add-property', ['roleSlug' => $roleSlug]) }}" class="inline-flex min-h-11 items-center justify-center gap-2 rounded-lg bg-luxe-primary px-4 py-2 text-sm font-medium text-white shadow-sm transition-colors hover:bg-luxe-secondary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-luxe-accent focus-visible:ring-offset-2 sm:min-h-10">
                        <svg class="h-4 w-4 text-luxe-accent" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                        </svg>
                        <span>Add Property</span>
                    </a>
                @endif
                @if ($canManageUsers)
                    <a href="{{ route('role.users.create', ['roleSlug' => $roleSlug]) }}" class="inline-flex min-h-11 items-center justify-center gap-2 rounded-lg border border-luxe-border bg-luxe-card px-4 py-2 text-sm font-medium text-luxe-primary shadow-sm transition-colors hover:bg-luxe-bg focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-luxe-accent focus-visible:ring-offset-2 sm:min-h-10">
                        <svg class="h-4 w-4 text-luxe-muted" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z" />
                        </svg>
                        <span>Add User</span>
                    </a>
                @endif
                @if ($canViewAdminProperties)
                    <a href="{{ route('role.property-management', ['roleSlug' => $roleSlug]) }}" class="inline-flex min-h-11 items-center justify-center rounded-lg border border-luxe-border bg-luxe-card px-4 py-2 text-sm font-medium text-luxe-primary transition-colors hover:bg-luxe-bg focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-luxe-accent focus-visible:ring-offset-2 sm:min-h-10">
                        View Properties
                    </a>
                @endif
                @if ($canViewInquiries)
                    <a href="{{ route('role.inquiries.index', ['roleSlug' => $roleSlug]) }}" class="inline-flex min-h-11 items-center justify-center rounded-lg border border-luxe-border bg-luxe-card px-4 py-2 text-sm font-medium text-luxe-primary transition-colors hover:bg-luxe-bg focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-luxe-accent focus-visible:ring-offset-2 sm:min-h-10">
                        View Inquiries
                    </a>
                @endif
            </div>
        </section>

        @if ($propertyStatistics !== null || $userAdministrationSummary !== null || $inquiryStatistics !== null)
            <section aria-labelledby="agency-overview-heading" class="space-y-4">
                <h3 id="agency-overview-heading" class="font-heading text-base font-semibold text-luxe-primary">Agency overview</h3>
                <dl data-kpi-group="admin-primary" class="grid grid-cols-1 gap-x-8 min-[375px]:grid-cols-2 xl:grid-cols-4">
                    @if ($propertyStatistics !== null)
                        <div class="py-4">
                            <dt class="border-l-2 border-luxe-accent pl-3 text-sm font-medium leading-5 text-luxe-muted">Total Properties</dt>
                            <dd class="mt-2 pl-4 font-heading text-3xl font-bold leading-none tracking-tight text-luxe-primary">{{ number_format($propertyStatistics['total_properties']) }}</dd>
                        </div>
                    @endif

                    @if ($userAdministrationSummary !== null)
                        <div class="py-4">
                            <dt class="border-l-2 border-luxe-accent pl-3 text-sm font-medium leading-5 text-luxe-muted">Total Agents</dt>
                            <dd class="mt-2 pl-4 font-heading text-3xl font-bold leading-none tracking-tight text-luxe-primary">{{ number_format($userAdministrationSummary['agents'] ?? 0) }}</dd>
                        </div>
                        <div class="py-4">
                            <dt class="border-l-2 border-luxe-accent pl-3 text-sm font-medium leading-5 text-luxe-muted">Total Customers</dt>
                            <dd class="mt-2 pl-4 font-heading text-3xl font-bold leading-none tracking-tight text-luxe-primary">{{ number_format($userAdministrationSummary['customers'] ?? 0) }}</dd>
                        </div>
                    @endif

                    @if ($inquiryStatistics !== null)
                        <div class="py-4">
                            <dt class="border-l-2 border-luxe-accent pl-3 text-sm font-medium leading-5 text-luxe-muted">Total Inquiries</dt>
                            <dd class="mt-2 pl-4 font-heading text-3xl font-bold leading-none tracking-tight text-luxe-primary">{{ number_format($inquiryStatistics['total_inquiries']) }}</dd>
                        </div>
                    @endif
                </dl>
            </section>
        @endif

        <div class="grid gap-8 xl:grid-cols-2">
            @if ($propertyStatistics !== null)
                <section aria-labelledby="property-statistics-heading" class="space-y-3 border-t border-luxe-border pt-5">
                    <h3 id="property-statistics-heading" class="font-heading text-base font-semibold text-luxe-primary">Property Status</h3>
                    <dl data-kpi-group="admin-property-status" class="grid grid-cols-1 gap-x-8 sm:grid-cols-3">
                        <div class="flex items-baseline justify-between gap-4 border-t border-luxe-border py-3 sm:border-t-0">
                            <dt class="text-sm leading-5 text-luxe-muted">Pending Properties</dt>
                            <dd class="font-heading text-xl font-semibold tabular-nums text-luxe-primary">{{ number_format($propertyStatistics['pending_properties']) }}</dd>
                        </div>
                        <div class="flex items-baseline justify-between gap-4 border-t border-luxe-border py-3 sm:border-t-0">
                            <dt class="text-sm leading-5 text-luxe-muted">Approved Properties</dt>
                            <dd class="font-heading text-xl font-semibold tabular-nums text-luxe-primary">{{ number_format($propertyStatistics['approved_properties']) }}</dd>
                        </div>
                        <div class="flex items-baseline justify-between gap-4 border-t border-luxe-border py-3 sm:border-t-0">
                            <dt class="text-sm leading-5 text-luxe-muted">Available Listings</dt>
                            <dd class="font-heading text-xl font-semibold tabular-nums text-luxe-primary">{{ number_format($propertyStatistics['available_listings']) }}</dd>
                        </div>
                    </dl>
                </section>
            @endif

            @if ($inquiryStatistics !== null || $appointmentStatistics !== null || $dealStatistics !== null || $contractStatistics !== null)
                <section aria-labelledby="workflow-statistics-heading" class="space-y-3 border-t border-luxe-border pt-5">
                    <h3 id="workflow-statistics-heading" class="font-heading text-base font-semibold text-luxe-primary">Workflow</h3>
                    <dl data-kpi-group="admin-workflow" class="grid grid-cols-1 gap-x-8 sm:grid-cols-2">
                        @if ($inquiryStatistics !== null)
                            <div class="flex items-baseline justify-between gap-4 border-t border-luxe-border py-3">
                                <dt class="text-sm leading-5 text-luxe-muted">Open Inquiries</dt>
                                <dd class="font-heading text-xl font-semibold tabular-nums text-luxe-primary">{{ number_format($inquiryStatistics['open_inquiries']) }}</dd>
                            </div>
                        @endif

                        @if ($appointmentStatistics !== null)
                            <div class="flex items-baseline justify-between gap-4 border-t border-luxe-border py-3">
                                <dt class="text-sm leading-5 text-luxe-muted">Upcoming Appointments</dt>
                                <dd class="font-heading text-xl font-semibold tabular-nums text-luxe-primary">{{ number_format($appointmentStatistics->upcoming_appointments ?? 0) }}</dd>
                            </div>
                        @endif

                        @if ($dealStatistics !== null)
                            <div class="flex items-baseline justify-between gap-4 border-t border-luxe-border py-3">
                                <dt class="text-sm leading-5 text-luxe-muted">Deals</dt>
                                <dd class="font-heading text-xl font-semibold tabular-nums text-luxe-primary">{{ number_format($dealStatistics->total_deals ?? 0) }}</dd>
                            </div>
                        @endif

                        @if ($contractStatistics !== null)
                            <div class="flex items-baseline justify-between gap-4 border-t border-luxe-border py-3">
                                <dt class="text-sm leading-5 text-luxe-muted">Contracts</dt>
                                <dd class="font-heading text-xl font-semibold tabular-nums text-luxe-primary">{{ number_format($contractStatistics->total_contracts ?? 0) }}</dd>
                            </div>
                        @endif
                    </dl>
                </section>
            @endif

            @if (count($stats))
                <section aria-labelledby="administration-statistics-heading" class="space-y-3 border-t border-luxe-border pt-5 xl:col-span-2">
                    <h3 id="administration-statistics-heading" class="font-heading text-base font-semibold text-luxe-primary">Administration</h3>
                    <dl data-kpi-group="admin-administration" class="grid grid-cols-1 gap-x-8 sm:grid-cols-2 xl:grid-cols-4">
                        @foreach ($stats as $stat)
                            <div class="flex items-baseline justify-between gap-4 border-t border-luxe-border py-3">
                                <dt class="text-sm leading-5 text-luxe-muted">{{ $stat['label'] }}</dt>
                                <dd class="font-heading text-xl font-semibold tabular-nums text-luxe-primary">{{ number_format($stat['value']) }}</dd>
                            </div>
                        @endforeach
                    </dl>
                </section>
            @endif
        </div>

                <!-- 5C. Recent Property Submissions Table -->
                @if ($canViewAdminProperties)
                    <section aria-labelledby="recent-properties-heading" class="min-w-0 overflow-hidden rounded-xl border border-luxe-border bg-luxe-card shadow-sm shadow-slate-900/[0.03]">
                        <div class="flex flex-col gap-3 border-b border-luxe-border px-5 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                            <div>
                                <h3 id="recent-properties-heading" class="font-heading text-base font-semibold text-luxe-primary sm:text-lg">Recent Property Submissions</h3>
                                <p class="mt-1 text-sm leading-5 text-luxe-muted">Latest property listings submitted for administrative review.</p>
                            </div>
                            <a href="{{ route('role.property-management', ['roleSlug' => $roleSlug]) }}" class="inline-flex min-h-10 shrink-0 items-center rounded-lg px-3 text-sm font-medium text-luxe-primary transition-colors hover:bg-luxe-bg hover:text-luxe-accent focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-luxe-accent focus-visible:ring-offset-2">View All &rarr;</a>
                        </div>

                        @if ($recentProperties->isEmpty())
                            <div class="px-6 py-12 text-center text-sm text-luxe-muted">No property submissions yet.</div>
                        @else
                            <p class="px-5 py-2 text-right text-xs text-luxe-muted min-[1800px]:hidden">Scroll horizontally to view all columns <span aria-hidden="true">&harr;</span></p>
                            <div class="min-w-0 max-w-full overflow-x-auto">
                                <table class="w-full min-w-[880px] border-collapse text-left">
                                    <caption class="sr-only">Recent property submissions</caption>
                                    <thead>
                                        <tr class="border-b border-luxe-border bg-luxe-bg text-left text-[11px] font-semibold uppercase tracking-wider text-luxe-muted">
                                            <th scope="col" class="whitespace-nowrap px-5 py-3.5">Property Name</th>
                                            <th scope="col" class="whitespace-nowrap px-5 py-3.5">Property Type</th>
                                            <th scope="col" class="whitespace-nowrap px-5 py-3.5">Submitted By</th>
                                            <th scope="col" class="whitespace-nowrap px-5 py-3.5">Submission Date</th>
                                            <th scope="col" class="whitespace-nowrap px-5 py-3.5">Approval Status</th>
                                            <th scope="col" class="whitespace-nowrap px-5 py-3.5 text-right">Action</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-luxe-border text-sm">
                                        @foreach ($recentProperties as $property)
                                        <tr class="hover:bg-luxe-bg/60 transition-colors">
                                            <td class="whitespace-nowrap px-5 py-4 font-medium text-luxe-primary">{{ $property->title ?: '—' }}@if ($property->property_code) ({{ $property->property_code }})@endif</td>
                                            <td class="whitespace-nowrap px-5 py-4 text-luxe-muted">{{ $property->category?->name ?? '—' }}</td>
                                            <td class="whitespace-nowrap px-5 py-4 text-luxe-text">{{ $property->creator?->name ?? '—' }}</td>
                                            <td class="whitespace-nowrap px-5 py-4 text-luxe-muted">{{ $property->created_at?->format('M d, Y') ?? '—' }}</td>
                                            <td class="whitespace-nowrap px-5 py-4">
                                                <span @class([
                                                    'inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium',
                                                    'bg-emerald-50 text-emerald-700 border border-emerald-200' => $property->approval_status === 'approved',
                                                    'bg-red-50 text-red-700 border border-red-200' => $property->approval_status === 'rejected',
                                                    'bg-amber-50 text-amber-700 border border-amber-200' => ! in_array($property->approval_status, ['approved', 'rejected'], true),
                                                ])>
                                                    {{ $property->approval_status ? ucfirst($property->approval_status) : '—' }}
                                                </span>
                                            </td>
                                            <td class="whitespace-nowrap px-5 py-4 text-right">
                                                <a href="{{ route('properties.show', ['id' => $property->id]) }}" class="rounded-sm text-sm font-medium text-luxe-primary underline underline-offset-4 transition-colors hover:text-luxe-accent focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-luxe-accent focus-visible:ring-offset-2">{{ $property->approval_status === 'pending' ? 'Review' : 'View' }}</a>
                                            </td>
                                        </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    </section>
                @endif

                @if ($canManageUsers)
                    <section aria-labelledby="recent-registrations-heading" class="min-w-0 overflow-hidden rounded-xl border border-luxe-border bg-luxe-card shadow-sm shadow-slate-900/[0.03]">
                        <div class="border-b border-luxe-border px-5 py-4 sm:px-6">
                            <h3 id="recent-registrations-heading" class="font-heading text-base font-semibold text-luxe-primary sm:text-lg">Administrative activity</h3>
                            <p class="mt-1 text-sm leading-5 text-luxe-muted">Recent registrations from your workspace, listed newest first.</p>
                        </div>

                        @if ($recentUsers->isNotEmpty())
                            <p class="px-5 py-2 text-right text-xs text-luxe-muted min-[640px]:hidden">Scroll horizontally to view all columns <span aria-hidden="true">&harr;</span></p>
                            <div class="min-w-0 max-w-full overflow-x-auto">
                                <table class="w-full min-w-[560px] border-collapse text-left">
                                    <caption class="sr-only">Recent registrations</caption>
                                    <thead>
                                        <tr class="border-b border-luxe-border bg-luxe-bg text-left text-[11px] font-semibold uppercase tracking-wider text-luxe-muted">
                                            <th scope="col" class="px-5 py-3.5">Name</th>
                                            <th scope="col" class="px-5 py-3.5">Email</th>
                                            <th scope="col" class="whitespace-nowrap px-5 py-3.5 text-right">Registered</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-luxe-border text-sm">
                                        @foreach ($recentUsers as $registeredUser)
                                            <tr class="hover:bg-luxe-bg/60 transition-colors">
                                                <td class="px-5 py-4 font-medium text-luxe-primary">{{ $registeredUser->name ?: '—' }}</td>
                                                <td class="break-words px-5 py-4 text-luxe-muted">{{ $registeredUser->email }}</td>
                                                <td class="whitespace-nowrap px-5 py-4 text-right text-luxe-muted">{{ $registeredUser->created_at?->format('M d, Y') ?? '—' }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @else
                            <div class="px-6 py-12 text-center text-sm text-luxe-muted">No registrations yet.</div>
                        @endif
                    </section>
                @endif

                <!-- Lower Two-Column Grid: 5D. Recent Inquiries & 5E. Upcoming Appointments -->
                @if ($canViewInquiries || $canViewAppointments)
                    <div class="grid min-w-0 grid-cols-1 gap-6 min-[1400px]:grid-cols-2">

                        @if ($canViewInquiries)
                            <section aria-labelledby="recent-inquiries-heading" class="min-w-0 overflow-hidden rounded-xl border border-luxe-border bg-luxe-card shadow-sm shadow-slate-900/[0.03]">
                                <div class="flex flex-col gap-3 border-b border-luxe-border px-5 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                                    <div>
                                        <h3 id="recent-inquiries-heading" class="font-heading text-base font-semibold text-luxe-primary sm:text-lg">Recent Inquiries</h3>
                                        <p class="mt-1 text-sm leading-5 text-luxe-muted">Latest customer property inquiries.</p>
                                    </div>
                                    <a href="{{ route('role.inquiries.index', ['roleSlug' => $roleSlug]) }}" class="inline-flex min-h-10 shrink-0 items-center rounded-lg px-3 text-sm font-medium text-luxe-primary transition-colors hover:bg-luxe-bg hover:text-luxe-accent focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-luxe-accent focus-visible:ring-offset-2">View All &rarr;</a>
                                </div>

                                @if ($recentInquiries->isEmpty())
                                    <div class="px-6 py-12 text-center text-sm text-luxe-muted">No inquiries yet.</div>
                                @else
                                    <p class="px-4 py-2 text-right text-xs text-luxe-muted min-[1024px]:hidden min-[1400px]:block min-[1800px]:hidden">Scroll horizontally to view all columns <span aria-hidden="true">&harr;</span></p>
                                    <div class="min-w-0 max-w-full overflow-x-auto">
                                        <table class="w-full min-w-[760px] border-collapse text-left">
                                            <caption class="sr-only">Recent inquiries</caption>
                                            <thead>
                                                <tr class="border-b border-luxe-border bg-luxe-bg text-left text-[11px] font-semibold uppercase tracking-wider text-luxe-muted">
                                                    <th scope="col" class="px-4 py-3.5">Customer / Property</th>
                                                    <th scope="col" class="whitespace-nowrap px-4 py-3.5">Assigned Agent</th>
                                                    <th scope="col" class="whitespace-nowrap px-4 py-3.5">Date</th>
                                                    <th scope="col" class="whitespace-nowrap px-4 py-3.5">Status</th>
                                                    <th scope="col" class="whitespace-nowrap px-4 py-3.5 text-right">Action</th>
                                                </tr>
                                            </thead>
                                            <tbody class="divide-y divide-luxe-border text-sm">
                                                @foreach ($recentInquiries as $inquiry)
                                                    @php($inquiryUrl = route('role.inquiries.show', ['roleSlug' => $roleSlug, 'id' => $inquiry->id]))
                                                    <tr class="transition-colors hover:bg-luxe-bg/60">
                                                        <td class="px-4 py-3.5">
                                                            <p class="font-medium text-luxe-primary text-xs">{{ $inquiry->customer?->name ?? 'Unknown customer' }}</p>
                                                            <p class="text-[11px] text-luxe-muted truncate max-w-[160px]">{{ $inquiry->propertyListing?->property?->title ?? $inquiry->subject ?? 'Property inquiry' }}</p>
                                                        </td>
                                                        <td class="whitespace-nowrap px-4 py-3.5 text-xs text-luxe-text">{{ $inquiry->currentAssignment?->agent?->name ?? 'Unassigned' }}</td>
                                                        <td class="whitespace-nowrap px-4 py-3.5 text-xs text-luxe-muted">{{ $inquiry->created_at?->format('M d, Y') ?? '—' }}</td>
                                                        <td class="whitespace-nowrap px-4 py-3.5">
                                                            <span @class([
                                                                'inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-medium border',
                                                                'bg-amber-50 text-amber-700 border-amber-200' => $inquiry->status === 'new',
                                                                'bg-blue-50 text-blue-700 border-blue-200' => $inquiry->status === 'in_progress',
                                                                'bg-violet-50 text-violet-700 border-violet-200' => $inquiry->status === 'waiting_for_customer',
                                                                'bg-emerald-50 text-emerald-700 border-emerald-200' => $inquiry->status === 'closed',
                                                                'bg-slate-50 text-slate-700 border-slate-200' => ! in_array($inquiry->status, ['new', 'in_progress', 'waiting_for_customer', 'closed'], true),
                                                            ])>
                                                                {{ $inquiry->status ? ucwords(str_replace('_', ' ', $inquiry->status)) : '—' }}
                                                            </span>
                                                        </td>
                                                        <td class="whitespace-nowrap px-4 py-3.5 text-right">
                                                            <a href="{{ $inquiryUrl }}" class="rounded-sm text-sm font-medium text-luxe-primary transition-colors hover:text-luxe-accent focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-luxe-accent focus-visible:ring-offset-2">{{ $inquiry->currentAssignment ? 'View' : 'Assign' }}</a>
                                                        </td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                @endif
                            </section>
                        @endif

                        @if ($canViewAppointments)
                            <section aria-labelledby="upcoming-appointments-heading" class="min-w-0 overflow-hidden rounded-xl border border-luxe-border bg-luxe-card shadow-sm shadow-slate-900/[0.03]">
                                <div class="flex flex-col gap-3 border-b border-luxe-border px-5 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                                    <div>
                                        <h3 id="upcoming-appointments-heading" class="font-heading text-base font-semibold text-luxe-primary sm:text-lg">Upcoming Appointments</h3>
                                        <p class="mt-1 text-sm leading-5 text-luxe-muted">Scheduled property viewings and consultations.</p>
                                    </div>
                                    <a href="{{ route('role.appointments.index', ['roleSlug' => $roleSlug]) }}" class="inline-flex min-h-10 shrink-0 items-center rounded-lg px-3 text-sm font-medium text-luxe-primary transition-colors hover:bg-luxe-bg hover:text-luxe-accent focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-luxe-accent focus-visible:ring-offset-2">View All &rarr;</a>
                                </div>

                                @if ($upcomingAppointments->isEmpty())
                                    <div class="px-6 py-12 text-center text-sm text-luxe-muted">No upcoming appointments.</div>
                                @else
                                    <div class="divide-y divide-luxe-border">
                                        @foreach ($upcomingAppointments as $appointment)
                                            <a href="{{ route('role.appointments.show', ['roleSlug' => $roleSlug, 'appointment' => $appointment->id]) }}" class="flex min-w-0 flex-col gap-3 p-4 transition-colors hover:bg-luxe-bg/60 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-luxe-accent sm:flex-row sm:items-center sm:justify-between sm:gap-4">
                                                <div class="min-w-0 space-y-1">
                                                    <div class="flex min-w-0 flex-wrap items-center gap-x-2 gap-y-1">
                                                        <span class="text-xs font-semibold text-luxe-primary">{{ $appointment->inquiry?->customer?->name ?? 'Unknown customer' }}</span>
                                                        <span class="text-luxe-muted text-xs">&bull;</span>
                                                        <span class="text-xs text-luxe-muted">{{ $appointment->activeAssignment?->agent?->name ?? 'Unassigned' }}</span>
                                                    </div>
                                                    <p class="break-words text-sm font-medium text-luxe-text">{{ $appointment->inquiry?->propertyListing?->property?->title ?? 'Property appointment' }}</p>
                                                    <div class="flex items-center gap-1.5 text-[11px] text-luxe-muted">
                                                        <svg class="h-3.5 w-3.5 shrink-0 text-luxe-muted" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                                        </svg>
                                                        <span>{{ $appointment->scheduled_at?->format('M d, Y \a\t g:i A') ?? 'Schedule pending' }}</span>
                                                    </div>
                                                </div>
                                                <div class="shrink-0 sm:pl-3">
                                                    <span @class([
                                                        'inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium border',
                                                        'bg-amber-50 text-amber-700 border-amber-200' => $appointment->status === 'pending',
                                                        'bg-emerald-50 text-emerald-700 border-emerald-200' => $appointment->status === 'confirmed',
                                                        'bg-blue-50 text-blue-700 border-blue-200' => $appointment->status === 'rescheduled',
                                                        'bg-slate-50 text-slate-700 border-slate-200' => $appointment->status === 'completed',
                                                        'bg-red-50 text-red-700 border-red-200' => $appointment->status === 'cancelled',
                                                    ])>
                                                        {{ $appointment->status ? ucfirst($appointment->status) : '—' }}
                                                    </span>
                                                </div>
                                            </a>
                                        @endforeach
                                    </div>
                                @endif
                            </section>
                        @endif

                    </div>
                @endif

        <!-- Simple Toast Message Box (Replaces alert) -->
    <div id="toast-box" class="fixed bottom-4 right-4 bg-luxe-primary text-white text-xs font-medium px-4 py-3 rounded-lg shadow-md border border-luxe-secondary hidden z-50"></div>
    </div>
@endsection

@section('scripts')
    <script>
        function showToast(message) {
            const toast = document.getElementById('toast-box');
            toast.textContent = message;
            toast.classList.remove('hidden');
            setTimeout(() => {
                toast.classList.add('hidden');
            }, 3000);
        }
    </script>
@endsection
