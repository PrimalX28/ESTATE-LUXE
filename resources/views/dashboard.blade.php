
@extends('layouts.app')

@section('title', 'Dashboard')
@section('description', 'A permission-scoped overview of your administration workspace.')

@section('content')
@if (\App\Support\AdminDashboardAccess::isAdminDashboardRole($activeRole ?? null))
    @push('head')
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Plus+Jakarta+Sans:wght@500;600;700&display=swap" rel="stylesheet">
    @endpush

    <section class="space-y-6 font-inter">
        <div class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
            <div>
                <p class="text-sm text-luxe-muted">{{ now()->format('l, F j, Y') }}</p>
                <h2 class="mt-1 font-heading text-xl font-bold tracking-tight text-luxe-primary sm:text-2xl">
                    Welcome back, {{ explode(' ', auth()->user()->name)[0] }}
                </h2>
                <p class="mt-1 text-sm text-luxe-muted">Here's an overview of your agency's activities.</p>
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                @can('manage system permissions')
                    <a href="{{ route('properties.create') }}" class="inline-flex items-center gap-2 rounded-lg bg-luxe-primary px-3.5 py-2 text-xs font-medium text-white shadow-sm transition-colors hover:bg-luxe-secondary">
                        <x-icon name="plus" class="h-4 w-4 text-luxe-accent" />
                        <span>Add Property</span>
                    </a>
                    <a href="{{ route('role.property-management') }}" class="inline-flex items-center gap-2 rounded-lg border border-luxe-border bg-luxe-card px-3.5 py-2 text-xs font-medium text-luxe-primary shadow-sm transition-colors hover:bg-luxe-bg">
                        <x-icon name="house" class="h-4 w-4 text-luxe-muted" />
                        <span>View Properties</span>
                    </a>
                @endcan

                @can('manage users')
                    <a href="{{ route('role.users.create') }}" class="inline-flex items-center gap-2 rounded-lg border border-luxe-border bg-luxe-card px-3.5 py-2 text-xs font-medium text-luxe-primary shadow-sm transition-colors hover:bg-luxe-bg">
                        <x-icon name="users" class="h-4 w-4 text-luxe-muted" />
                        <span>Add User</span>
                    </a>
                    <a href="{{ route('role.users.index') }}" class="inline-flex items-center gap-2 rounded-lg border border-luxe-border bg-luxe-card px-3.5 py-2 text-xs font-medium text-luxe-primary shadow-sm transition-colors hover:bg-luxe-bg">
                        <span>View Users</span>
                    </a>
                @endcan
            </div>
        </div>

        @if (count($stats))
            <section aria-label="Agency Summary Metrics" class="grid grid-cols-1 gap-4 sm:grid-cols-2 sm:gap-5 lg:grid-cols-4">
                @foreach ($stats as $stat)
                    <article class="flex items-start justify-between rounded-lg border border-luxe-border bg-luxe-card p-5 shadow-sm">
                        <div>
                            <p class="text-xs font-medium uppercase tracking-wider text-luxe-muted">{{ $stat['label'] }}</p>
                            <p class="mt-2 font-heading text-2xl font-bold text-luxe-primary sm:text-3xl">{{ number_format($stat['value']) }}</p>
                        </div>
                        <span @class([
                            'flex h-10 w-10 shrink-0 items-center justify-center rounded-lg border border-luxe-border bg-luxe-bg text-luxe-primary',
                            'border-amber-200/70 bg-amber-50 text-luxe-accent' => $stat['tone'] === 'amber',
                        ])>
                            <x-icon :name="$stat['icon']" class="h-5 w-5" />
                        </span>
                    </article>
                @endforeach
            </section>
        @endif

        @if ($showRecentProperties)
            <section class="overflow-hidden rounded-lg border border-luxe-border bg-luxe-card shadow-sm">
                <div class="flex items-center justify-between border-b border-luxe-border px-5 py-4">
                    <div>
                        <h3 class="font-heading text-base font-semibold text-luxe-primary">Recent Property Submissions</h3>
                        <p class="mt-0.5 text-xs text-luxe-muted">Latest property listings submitted for administrative review.</p>
                    </div>
                    @can('manage system permissions')
                        <a href="{{ route('role.property-management') }}" class="text-xs font-medium text-luxe-primary transition-colors hover:text-luxe-accent">View All &rarr;</a>
                    @endcan
                </div>

                @if ($recentProperties->isNotEmpty())
                    <div class="overflow-x-auto">
                        <table class="w-full border-collapse text-left">
                            <thead>
                                <tr class="border-b border-luxe-border bg-luxe-bg text-[11px] font-semibold uppercase tracking-wider text-luxe-muted">
                                    <th class="whitespace-nowrap px-5 py-3">Property Name</th>
                                    <th class="whitespace-nowrap px-5 py-3">Property Type</th>
                                    <th class="whitespace-nowrap px-5 py-3">Assigned Agent</th>
                                    <th class="whitespace-nowrap px-5 py-3">Submission Date</th>
                                    <th class="whitespace-nowrap px-5 py-3">Approval Status</th>
                                    <th class="whitespace-nowrap px-5 py-3 text-right">Action</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-luxe-border text-sm">
                                @foreach ($recentProperties as $property)
                                    <tr class="transition-colors hover:bg-luxe-bg/60">
                                        <td class="whitespace-nowrap px-5 py-3.5 font-medium text-luxe-primary">{{ $property->title }}</td>
                                        <td class="whitespace-nowrap px-5 py-3.5 text-luxe-muted">{{ $property->category?->name ?? 'No category' }}</td>
                                        <td class="whitespace-nowrap px-5 py-3.5 text-luxe-text">{{ $property->assignments->firstWhere('unassigned_at', null)?->agent?->name ?? 'Unassigned' }}</td>
                                        <td class="whitespace-nowrap px-5 py-3.5 text-luxe-muted">{{ $property->created_at?->format('M d, Y') ?? '—' }}</td>
                                        <td class="whitespace-nowrap px-5 py-3.5">
                                            <span @class([
                                                'inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-medium',
                                                'border-amber-200 bg-amber-50 text-amber-700' => $property->approval_status === 'pending',
                                                'border-emerald-200 bg-emerald-50 text-emerald-700' => $property->approval_status === 'approved',
                                                'border-rose-200 bg-rose-50 text-rose-700' => $property->approval_status === 'rejected',
                                                'border-luxe-border bg-luxe-bg text-luxe-muted' => ! in_array($property->approval_status, ['pending', 'approved', 'rejected'], true),
                                            ])>
                                                {{ ucfirst($property->approval_status) }}
                                            </span>
                                        </td>
                                        <td class="whitespace-nowrap px-5 py-3.5 text-right">
                                            <a href="{{ route('properties.show', ['id' => $property->id]) }}" class="text-xs font-medium text-luxe-primary underline underline-offset-4 transition-colors hover:text-luxe-accent">View</a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <div class="px-6 py-12 text-center text-sm text-luxe-muted">No properties found.</div>
                @endif
            </section>
        @endif

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
            <section class="flex flex-col overflow-hidden rounded-lg border border-luxe-border bg-luxe-card shadow-sm">
                <div class="border-b border-luxe-border px-5 py-4">
                    <h3 class="font-heading text-base font-semibold text-luxe-primary">Recent Inquiries</h3>
                    <p class="mt-0.5 text-xs text-luxe-muted">Latest customer property inquiries.</p>
                </div>
                <div class="flex flex-1 flex-col items-center justify-center px-6 py-10 text-center">
                    <x-icon name="message-square" class="h-5 w-5 text-luxe-muted" />
                    <h4 class="mt-3 text-sm font-medium text-luxe-primary">Inquiry data is unavailable</h4>
                    <p class="mt-1.5 max-w-xs text-sm leading-6 text-luxe-muted">This dashboard does not currently receive inquiry records.</p>
                </div>
            </section>

            <section class="flex flex-col overflow-hidden rounded-lg border border-luxe-border bg-luxe-card shadow-sm">
                <div class="border-b border-luxe-border px-5 py-4">
                    <h3 class="font-heading text-base font-semibold text-luxe-primary">Upcoming Appointments</h3>
                    <p class="mt-0.5 text-xs text-luxe-muted">Scheduled property viewings and consultations.</p>
                </div>
                <div class="flex flex-1 flex-col items-center justify-center px-6 py-10 text-center">
                    <x-icon name="calendar-check" class="h-5 w-5 text-luxe-muted" />
                    <h4 class="mt-3 text-sm font-medium text-luxe-primary">Appointment data is unavailable</h4>
                    <p class="mt-1.5 max-w-xs text-sm leading-6 text-luxe-muted">This dashboard does not currently receive appointment records.</p>
                </div>
            </section>

            @if ($canManageUsers)
                <section class="overflow-hidden rounded-lg border border-luxe-border bg-luxe-card shadow-sm">
                    <div class="flex items-center justify-between border-b border-luxe-border px-5 py-4">
                        <div>
                            <h3 class="font-heading text-base font-semibold text-luxe-primary">Recent Registrations</h3>
                            <p class="mt-0.5 text-xs text-luxe-muted">The latest accounts created in your workspace.</p>
                        </div>
                        <a href="{{ route('role.users.index') }}" class="text-xs font-medium text-luxe-primary transition-colors hover:text-luxe-accent">View All &rarr;</a>
                    </div>

                    @if ($recentUsers->isNotEmpty())
                        <div class="overflow-x-auto">
                            <table class="w-full text-left">
                                <thead>
                                    <tr class="border-b border-luxe-border bg-luxe-bg text-[11px] font-semibold uppercase tracking-wider text-luxe-muted">
                                        <th class="px-5 py-3">User</th>
                                        <th class="px-5 py-3">Email</th>
                                        <th class="whitespace-nowrap px-5 py-3 text-right">Registered</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-luxe-border text-sm">
                                    @foreach ($recentUsers as $user)
                                        <tr class="transition-colors hover:bg-luxe-bg/60">
                                            <td class="whitespace-nowrap px-5 py-3.5 font-medium text-luxe-primary">{{ $user->name }}</td>
                                            <td class="px-5 py-3.5 text-luxe-muted">{{ $user->email }}</td>
                                            <td class="whitespace-nowrap px-5 py-3.5 text-right text-luxe-muted">{{ $user->created_at?->diffForHumans() }}</td>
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
        </div>
    </section>
@else
@if ($isActiveAgent)
    @push('head')
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Plus+Jakarta+Sans:wght@500;600;700&display=swap" rel="stylesheet">
    @endpush

    @php
        $agentRoleSlug = $activeRole ? \App\Support\AdminDashboardAccess::slugFor($activeRole) : null;
        $propertyMetricLabels = ['My Properties', 'Pending Approval', 'Approved Properties', 'Rejected Properties'];
        $agentMetricTones = [
            'Pending Approval' => 'amber',
            'Approved Properties' => 'emerald',
            'Rejected Properties' => 'rose',
            'Pending' => 'amber',
            'Confirmed' => 'sky',
            'Completed' => 'emerald',
            'Upcoming' => 'indigo',
            'New' => 'sky',
            'In Progress' => 'sky',
            'Waiting for Customer' => 'violet',
            'Closed' => 'emerald',
            'Cancelled' => 'rose',
        ];
        $metricIconTones = [
            'indigo' => 'border-[#E2E8F0] bg-[#F8F9FA] text-[#475569]',
            'amber' => 'border-[#E6D9BC] bg-[#FBF8F1] text-[#8A6A32]',
            'emerald' => 'border-emerald-100 bg-emerald-50 text-emerald-700',
            'violet' => 'border-violet-100 bg-violet-50 text-violet-700',
            'sky' => 'border-sky-100 bg-sky-50 text-sky-700',
            'rose' => 'border-rose-100 bg-rose-50 text-rose-700',
        ];
        $propertyPerformanceStats = collect($stats)
            ->filter(fn (array $stat): bool => in_array($stat['label'], $propertyMetricLabels, true))
            ->values();
        $administrationStats = collect($stats)
            ->reject(fn (array $stat): bool => in_array($stat['label'], $propertyMetricLabels, true))
            ->values();
        $primaryPropertyStat = $propertyPerformanceStats->firstWhere('label', 'My Properties');
        $secondaryPropertyStats = $propertyPerformanceStats
            ->reject(fn (array $stat): bool => $stat['label'] === 'My Properties')
            ->values();
        $primaryAppointmentStat = collect($appointmentStats)->firstWhere('key', 'total');
        $secondaryAppointmentStats = collect($appointmentStats)
            ->reject(fn (array $stat): bool => $stat['key'] === 'total')
            ->values();
    @endphp

    <section class="space-y-5 font-[Inter,sans-serif] text-[#0F172A]" aria-labelledby="welcome-heading">
        {{-- Welcome and primary action --}}
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div class="min-w-0">
                <p class="text-[13px] font-medium text-[#64748B]">{{ now()->format('l, F j, Y') }}</p>
                <h2 id="welcome-heading" class="mt-1 font-[&quot;Plus_Jakarta_Sans&quot;,sans-serif] text-2xl font-bold tracking-tight text-[#0F172A] sm:text-[28px]">
                    Welcome back, {{ auth()->user()->name }}
                </h2>
                <p class="mt-1 text-sm leading-6 text-[#64748B]">Your property portfolio and appointment activity at a glance.</p>
            </div>
            <a href="{{ route('properties.create') }}" class="inline-flex min-h-10 shrink-0 items-center justify-center gap-2 self-start rounded-lg bg-[#0F172A] px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-[#1E293B] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#B49155] focus-visible:ring-offset-2 sm:self-auto">
                <x-icon name="plus" class="h-4 w-4 text-[#D2B77E]" />
                Add Property
            </a>
        </div>

        {{-- Property performance --}}
        @if ($propertyPerformanceStats->isNotEmpty())
            <section aria-label="Property performance" data-kpi-group="agent-property-performance" class="overflow-hidden rounded-2xl border border-[#E2E8F0] bg-white shadow-[0_2px_8px_rgba(15,23,42,0.04)]">
                <div class="border-b border-[#E2E8F0] px-4 py-4 sm:px-5">
                    <p class="text-[11px] font-semibold uppercase tracking-[0.16em] text-[#9A7A40]">Portfolio</p>
                    <h3 class="mt-1 font-[&quot;Plus_Jakarta_Sans&quot;,sans-serif] text-base font-semibold text-[#0F172A]">Property performance</h3>
                </div>
                <div class="grid gap-3 p-4 md:grid-cols-[minmax(12rem,0.78fr)_minmax(0,2fr)] sm:p-5">
                    @if ($primaryPropertyStat)
                        <article data-kpi-card="metric" class="relative flex min-h-[144px] flex-col justify-between overflow-hidden rounded-xl border border-[#E6D9BC] bg-[#FBF8F1] p-5 shadow-sm shadow-slate-900/[0.03]">
                            <span class="absolute inset-y-0 left-0 w-1 bg-[#B49155]" aria-hidden="true"></span>
                            <div class="flex items-start justify-between gap-4 pl-1">
                                <div>
                                    <p class="text-sm font-medium leading-5 text-[#64748B]">{{ $primaryPropertyStat['label'] }}</p>
                                    <p class="mt-3 font-[&quot;Plus_Jakarta_Sans&quot;,sans-serif] text-4xl font-bold leading-none tracking-tight text-[#0F172A]">{{ number_format($primaryPropertyStat['value']) }}</p>
                                </div>
                                <span @class([
                                    'inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-lg border',
                                    $metricIconTones['indigo'],
                                ])>
                                    <x-icon :name="$primaryPropertyStat['icon']" class="h-5 w-5" />
                                </span>
                            </div>
                        </article>
                    @endif
                    @if ($secondaryPropertyStats->isNotEmpty())
                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-3">
                            @foreach ($secondaryPropertyStats as $stat)
                                @php
                                    $tone = $agentMetricTones[$stat['label']] ?? $stat['tone'] ?? 'indigo';
                                @endphp
                                <article data-kpi-card="metric" class="flex min-h-[116px] items-start justify-between gap-3 rounded-xl border border-[#E2E8F0] bg-white p-4 shadow-sm shadow-slate-900/[0.025] transition-colors hover:border-[#D8C59A]">
                                    <div class="min-w-0">
                                        <p class="text-sm font-medium leading-5 text-[#64748B]">{{ $stat['label'] }}</p>
                                        <p class="mt-4 font-[&quot;Plus_Jakarta_Sans&quot;,sans-serif] text-2xl font-bold leading-none tabular-nums text-[#0F172A]">{{ number_format($stat['value']) }}</p>
                                    </div>
                                    <span @class([
                                        'inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg border',
                                        $metricIconTones[$tone] ?? $metricIconTones['indigo'],
                                    ])>
                                        <x-icon :name="$stat['icon']" class="h-[18px] w-[18px]" />
                                    </span>
                                </article>
                            @endforeach
                        </div>
                    @endif
                </div>
            </section>
        @endif

        {{-- Appointment overview --}}
        <section aria-labelledby="appointment-summary-heading" data-kpi-group="agent-appointments" class="overflow-hidden rounded-2xl border border-[#E2E8F0] bg-white shadow-[0_2px_8px_rgba(15,23,42,0.04)]">
            <div class="flex flex-col gap-3 border-b border-[#E2E8F0] px-4 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-5">
                <div>
                    <p class="text-[11px] font-semibold uppercase tracking-[0.16em] text-[#9A7A40]">Scheduling</p>
                    <h3 id="appointment-summary-heading" class="mt-1 font-[&quot;Plus_Jakarta_Sans&quot;,sans-serif] text-base font-semibold text-[#0F172A]">Appointment overview</h3>
                    <p class="mt-0.5 text-xs leading-5 text-[#64748B]">Your assigned appointments at a glance</p>
                </div>
                <a href="{{ $agentAppointmentsUrl }}" class="inline-flex min-h-9 items-center gap-1.5 self-start rounded-md px-2 text-xs font-semibold text-[#0F172A] transition-colors hover:bg-[#F8F9FA] hover:text-[#8A6A32] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#B49155] focus-visible:ring-offset-2 sm:self-auto">
                    View My Appointments
                    <x-icon name="arrow-right" class="h-4 w-4" />
                </a>
            </div>
            <div class="grid gap-3 p-4 md:grid-cols-[minmax(12rem,0.78fr)_minmax(0,2fr)] sm:p-5">
                @if ($primaryAppointmentStat)
                    <article data-kpi-card="metric" class="relative flex min-h-[144px] flex-col justify-between overflow-hidden rounded-xl border border-[#E6D9BC] bg-[#FBF8F1] p-5 shadow-sm shadow-slate-900/[0.03]">
                        <span class="absolute inset-y-0 left-0 w-1 bg-[#B49155]" aria-hidden="true"></span>
                        <div class="flex items-start justify-between gap-4 pl-1">
                            <div>
                                <p class="text-sm font-medium leading-5 text-[#64748B]">{{ $primaryAppointmentStat['label'] }}</p>
                                <p class="mt-3 font-[&quot;Plus_Jakarta_Sans&quot;,sans-serif] text-4xl font-bold leading-none tracking-tight text-[#0F172A]">{{ number_format($primaryAppointmentStat['value']) }}</p>
                            </div>
                            <span @class([
                                'inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-lg border',
                                $metricIconTones['indigo'],
                            ])>
                                <x-icon :name="$primaryAppointmentStat['icon']" class="h-5 w-5" />
                            </span>
                        </div>
                    </article>
                @endif
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    @foreach ($secondaryAppointmentStats as $stat)
                        @php
                            $tone = $agentMetricTones[$stat['label']] ?? $stat['tone'] ?? 'indigo';
                        @endphp
                        <article data-kpi-card="metric" class="flex min-h-[116px] items-start justify-between gap-3 rounded-xl border border-[#E2E8F0] bg-white p-4 shadow-sm shadow-slate-900/[0.025] transition-colors hover:border-[#D8C59A]">
                            <div class="min-w-0">
                                <p class="text-sm font-medium leading-5 text-[#64748B]">{{ $stat['label'] }}</p>
                                <p class="mt-4 font-[&quot;Plus_Jakarta_Sans&quot;,sans-serif] text-2xl font-bold leading-none tabular-nums text-[#0F172A]">{{ number_format($stat['value']) }}</p>
                            </div>
                            <span @class([
                                'inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg border',
                                $metricIconTones[$tone] ?? $metricIconTones['indigo'],
                            ])>
                                <x-icon :name="$stat['icon']" class="h-[18px] w-[18px]" />
                            </span>
                        </article>
                    @endforeach
                </div>
            </div>
        </section>

        @if ($agentInquiryStatistics !== null)
            @php
                $inquiryStats = [
                    ['label' => 'Assigned', 'value' => $agentInquiryStatistics['total_inquiries'], 'icon' => 'message-square', 'tone' => 'indigo'],
                    ['label' => 'New', 'value' => $agentInquiryStatistics['new_inquiries'], 'icon' => 'mail', 'tone' => 'amber'],
                    ['label' => 'In Progress', 'value' => $agentInquiryStatistics['in_progress_inquiries'], 'icon' => 'activity', 'tone' => 'sky'],
                    ['label' => 'Waiting for Customer', 'value' => $agentInquiryStatistics['waiting_for_customer_inquiries'], 'icon' => 'clock-3', 'tone' => 'violet'],
                    ['label' => 'Closed', 'value' => $agentInquiryStatistics['closed_inquiries'], 'icon' => 'check-circle', 'tone' => 'emerald'],
                ];
                $primaryInquiryStat = $inquiryStats[0];
                $secondaryInquiryStats = array_slice($inquiryStats, 1);
            @endphp
            <section aria-label="Assigned inquiry statistics" data-kpi-group="agent-inquiries" class="overflow-hidden rounded-2xl border border-[#E2E8F0] bg-white shadow-[0_2px_8px_rgba(15,23,42,0.04)]">
                <div class="border-b border-[#E2E8F0] px-4 py-4 sm:px-5">
                    <p class="text-xs font-semibold uppercase tracking-[0.16em] text-[#9A7A40]">Inquiry activity</p>
                    <h3 class="mt-1 font-[&quot;Plus_Jakarta_Sans&quot;,sans-serif] text-base font-semibold text-[#0F172A]">Your assigned inquiries</h3>
                </div>
                <div class="grid gap-3 p-4 md:grid-cols-[minmax(12rem,0.78fr)_minmax(0,2fr)] sm:p-5">
                    <article data-kpi-card="metric" class="relative flex min-h-[144px] flex-col justify-between overflow-hidden rounded-xl border border-[#E6D9BC] bg-[#FBF8F1] p-5 shadow-sm shadow-slate-900/[0.03]">
                        <span class="absolute inset-y-0 left-0 w-1 bg-[#B49155]" aria-hidden="true"></span>
                        <div class="flex items-start justify-between gap-4 pl-1">
                            <div>
                                <p class="text-sm font-medium leading-5 text-[#64748B]">{{ $primaryInquiryStat['label'] }}</p>
                                <p class="mt-3 font-[&quot;Plus_Jakarta_Sans&quot;,sans-serif] text-4xl font-bold leading-none tracking-tight text-[#0F172A]">{{ number_format($primaryInquiryStat['value']) }}</p>
                            </div>
                            <span @class([
                                'inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-lg border',
                                $metricIconTones[$primaryInquiryStat['tone']] ?? $metricIconTones['indigo'],
                            ])>
                                <x-icon :name="$primaryInquiryStat['icon']" class="h-5 w-5" />
                            </span>
                        </div>
                    </article>
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        @foreach ($secondaryInquiryStats as $stat)
                            @php
                                $tone = $agentMetricTones[$stat['label']] ?? $stat['tone'] ?? 'indigo';
                            @endphp
                            <article data-kpi-card="metric" class="flex min-h-[116px] items-start justify-between gap-3 rounded-xl border border-[#E2E8F0] bg-white p-4 shadow-sm shadow-slate-900/[0.025] transition-colors hover:border-[#D8C59A]">
                                <div class="min-w-0">
                                    <p class="text-sm font-medium leading-5 text-[#64748B]">{{ $stat['label'] }}</p>
                                    <p class="mt-4 font-[&quot;Plus_Jakarta_Sans&quot;,sans-serif] text-2xl font-bold leading-none tabular-nums text-[#0F172A]">{{ number_format($stat['value']) }}</p>
                                </div>
                                <span @class([
                                    'inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg border',
                                    $metricIconTones[$tone] ?? $metricIconTones['indigo'],
                                ])>
                                    <x-icon :name="$stat['icon']" class="h-[18px] w-[18px]" />
                                </span>
                            </article>
                        @endforeach
                    </div>
                </div>
            </section>
        @endif

        @if ($agentDealStatistics !== null)
            @php
                $dealStats = [
                    ['label' => 'Total Deals', 'value' => $agentDealStatistics['total_deals'], 'icon' => 'handshake', 'tone' => 'indigo'],
                    ['label' => 'Pending', 'value' => $agentDealStatistics['pending_deals'], 'icon' => 'clock-3', 'tone' => 'amber'],
                    ['label' => 'Completed', 'value' => $agentDealStatistics['completed_deals'], 'icon' => 'check', 'tone' => 'emerald'],
                    ['label' => 'Cancelled', 'value' => $agentDealStatistics['cancelled_deals'], 'icon' => 'x', 'tone' => 'rose'],
                ];
                $primaryDealStat = $dealStats[0];
                $secondaryDealStats = array_slice($dealStats, 1);
            @endphp
            <section aria-label="Assigned deal statistics" data-kpi-group="agent-deals" class="overflow-hidden rounded-2xl border border-[#E2E8F0] bg-white shadow-[0_2px_8px_rgba(15,23,42,0.04)]">
                <div class="border-b border-[#E2E8F0] px-4 py-4 sm:px-5">
                    <p class="text-xs font-semibold uppercase tracking-[0.16em] text-[#9A7A40]">Deal activity</p>
                    <h3 class="mt-1 font-[&quot;Plus_Jakarta_Sans&quot;,sans-serif] text-base font-semibold text-[#0F172A]">Your assigned deals</h3>
                </div>
                <div class="grid gap-3 p-4 md:grid-cols-[minmax(12rem,0.78fr)_minmax(0,2fr)] sm:p-5">
                    <article data-kpi-card="metric" class="relative flex min-h-[144px] flex-col justify-between overflow-hidden rounded-xl border border-[#E6D9BC] bg-[#FBF8F1] p-5 shadow-sm shadow-slate-900/[0.03]">
                        <span class="absolute inset-y-0 left-0 w-1 bg-[#B49155]" aria-hidden="true"></span>
                        <div class="flex items-start justify-between gap-4 pl-1">
                            <div>
                                <p class="text-sm font-medium leading-5 text-[#64748B]">{{ $primaryDealStat['label'] }}</p>
                                <p class="mt-3 font-[&quot;Plus_Jakarta_Sans&quot;,sans-serif] text-4xl font-bold leading-none tracking-tight text-[#0F172A]">{{ number_format($primaryDealStat['value']) }}</p>
                            </div>
                            <span @class([
                                'inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-lg border',
                                $metricIconTones[$primaryDealStat['tone']] ?? $metricIconTones['indigo'],
                            ])>
                                <x-icon :name="$primaryDealStat['icon']" class="h-5 w-5" />
                            </span>
                        </div>
                    </article>
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-3">
                        @foreach ($secondaryDealStats as $stat)
                            @php
                                $tone = $agentMetricTones[$stat['label']] ?? $stat['tone'] ?? 'indigo';
                            @endphp
                            <article data-kpi-card="metric" class="flex min-h-[116px] items-start justify-between gap-3 rounded-xl border border-[#E2E8F0] bg-white p-4 shadow-sm shadow-slate-900/[0.025] transition-colors hover:border-[#D8C59A]">
                                <div class="min-w-0">
                                    <p class="text-sm font-medium leading-5 text-[#64748B]">{{ $stat['label'] }}</p>
                                    <p class="mt-4 font-[&quot;Plus_Jakarta_Sans&quot;,sans-serif] text-2xl font-bold leading-none tabular-nums text-[#0F172A]">{{ number_format($stat['value']) }}</p>
                                </div>
                                <span @class([
                                    'inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg border',
                                    $metricIconTones[$tone] ?? $metricIconTones['indigo'],
                                ])>
                                    <x-icon :name="$stat['icon']" class="h-[18px] w-[18px]" />
                                </span>
                            </article>
                        @endforeach
                    </div>
                </div>
            </section>
        @endif

        @if ($administrationStats->isNotEmpty())
            <section aria-labelledby="agent-administration-heading" data-kpi-group="agent-administration" class="overflow-hidden rounded-2xl border border-[#E2E8F0] bg-white shadow-[0_2px_8px_rgba(15,23,42,0.04)]">
                <div class="border-b border-[#E2E8F0] px-4 py-4 sm:px-5">
                    <h3 id="agent-administration-heading" class="font-[&quot;Plus_Jakarta_Sans&quot;,sans-serif] text-base font-semibold text-[#0F172A]">Administration</h3>
                </div>
                <div class="grid grid-cols-1 gap-3 p-4 sm:grid-cols-2 sm:p-5 xl:grid-cols-4">
                    @foreach ($administrationStats as $stat)
                        <article data-kpi-card="metric" class="flex min-h-[116px] items-start justify-between gap-3 rounded-xl border border-[#E2E8F0] bg-white p-4 shadow-sm shadow-slate-900/[0.025] transition-colors hover:border-[#D8C59A]">
                            <div class="min-w-0">
                                <p class="text-sm font-medium leading-5 text-[#64748B]">{{ $stat['label'] }}</p>
                                <p class="mt-4 font-[&quot;Plus_Jakarta_Sans&quot;,sans-serif] text-2xl font-bold leading-none tabular-nums text-[#0F172A]">{{ number_format($stat['value']) }}</p>
                            </div>
                            <span @class([
                                'inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg border',
                                $metricIconTones[$stat['tone']] ?? $metricIconTones['indigo'],
                            ])>
                                <x-icon :name="$stat['icon']" class="h-[18px] w-[18px]" />
                            </span>
                        </article>
                    @endforeach
                </div>
            </section>
        @endif

        <div class="grid grid-cols-1 gap-5 lg:grid-cols-2">
            {{-- Recent assigned inquiries --}}
            <section class="min-w-0 overflow-hidden rounded-2xl border border-[#E2E8F0] bg-white shadow-[0_2px_8px_rgba(15,23,42,0.04)]" aria-labelledby="recent-inquiries-heading">
                <div class="flex items-center justify-between border-b border-[#E2E8F0] px-4 py-4 sm:px-5">
                    <div class="flex min-w-0 items-start gap-3">
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg border border-[#E2E8F0] bg-[#F8F9FA] text-[#475569]">
                            <x-icon name="message-square" class="h-[18px] w-[18px]" />
                        </span>
                        <div class="min-w-0">
                            <h3 id="recent-inquiries-heading" class="font-[&quot;Plus_Jakarta_Sans&quot;,sans-serif] text-[15px] font-semibold text-[#0F172A]">Recent Assigned Inquiries</h3>
                            <p class="mt-0.5 text-xs leading-5 text-[#64748B]">Latest inquiries currently assigned to you</p>
                        </div>
                    </div>
                    <a href="{{ route('role.inquiries.index', ['roleSlug' => $agentRoleSlug]) }}" class="inline-flex min-h-9 shrink-0 items-center rounded-md px-2 text-xs font-semibold text-[#0F172A] transition-colors hover:bg-[#F8F9FA] hover:text-[#8A6A32] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#B49155] focus-visible:ring-offset-2">View all</a>
                </div>

                @if ($recentAgentInquiries->isNotEmpty())
                    <div class="divide-y divide-[#E2E8F0]">
                        @foreach ($recentAgentInquiries as $inquiry)
                            <article class="flex items-center justify-between gap-3 px-4 py-3.5 sm:px-5">
                                <div class="min-w-0">
                                    <p class="truncate text-[13px] font-semibold text-[#0F172A]">{{ $inquiry->customer?->name ?? 'Unknown customer' }}</p>
                                    <p class="mt-0.5 truncate text-xs text-[#64748B]">{{ $inquiry->propertyListing?->property?->title ?? $inquiry->subject ?? 'Property inquiry' }}</p>
                                    <div class="mt-1.5 flex flex-wrap items-center gap-2">
                                        <time @if ($inquiry->created_at) datetime="{{ $inquiry->created_at->toAtomString() }}" @endif class="text-[11px] text-[#64748B]">{{ $inquiry->created_at?->format('M j, Y') ?? '—' }}</time>
                                        @php
                                            $inquiryStatus = strtolower((string) $inquiry->status);
                                        @endphp
                                        <span @class([
                                            'inline-flex items-center rounded-full border px-2 py-0.5 text-[10px] font-semibold',
                                            'border-sky-100 bg-sky-50 text-sky-700' => $inquiryStatus === 'new',
                                            'border-sky-100 bg-sky-50 text-sky-700' => $inquiryStatus === 'in_progress',
                                            'border-violet-100 bg-violet-50 text-violet-700' => $inquiryStatus === 'waiting_for_customer',
                                            'border-emerald-100 bg-emerald-50 text-emerald-700' => $inquiryStatus === 'closed',
                                            'border-[#E2E8F0] bg-[#F8F9FA] text-[#64748B]' => ! in_array($inquiryStatus, ['new', 'in_progress', 'waiting_for_customer', 'closed'], true),
                                        ])>{{ ucwords(str_replace('_', ' ', (string) $inquiry->status)) }}</span>
                                    </div>
                                </div>
                                <a href="{{ route('role.inquiries.show', ['roleSlug' => $agentRoleSlug, 'id' => $inquiry->id]) }}" class="inline-flex min-h-8 shrink-0 items-center rounded-md border border-[#E2E8F0] px-3 text-xs font-semibold text-[#0F172A] transition-colors hover:border-[#B49155] hover:text-[#8A6A32] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#B49155] focus-visible:ring-offset-2">View</a>
                            </article>
                        @endforeach
                    </div>
                @else
                    <div class="px-5 py-12 text-center">
                        <h4 class="text-sm font-semibold text-[#0F172A]">No assigned inquiries yet</h4>
                        <p class="mx-auto mt-1 max-w-xs text-xs leading-5 text-[#64748B]">New inquiries assigned to you will appear here.</p>
                    </div>
                @endif
            </section>

            {{-- Recent assigned deals --}}
            <section class="min-w-0 overflow-hidden rounded-2xl border border-[#E2E8F0] bg-white shadow-[0_2px_8px_rgba(15,23,42,0.04)]" aria-labelledby="recent-deals-heading">
                <div class="flex items-center justify-between border-b border-[#E2E8F0] px-4 py-4 sm:px-5">
                    <div class="flex min-w-0 items-start gap-3">
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg border border-[#E6D9BC] bg-[#FBF8F1] text-[#8A6A32]">
                            <x-icon name="handshake" class="h-[18px] w-[18px]" />
                        </span>
                        <div class="min-w-0">
                            <h3 id="recent-deals-heading" class="font-[&quot;Plus_Jakarta_Sans&quot;,sans-serif] text-[15px] font-semibold text-[#0F172A]">Recent Assigned Deals</h3>
                            <p class="mt-0.5 text-xs leading-5 text-[#64748B]">Latest deals linked to your active assignments</p>
                        </div>
                    </div>
                    <a href="{{ route('role.agent-deals.index', ['roleSlug' => $agentRoleSlug]) }}" class="inline-flex min-h-9 shrink-0 items-center rounded-md px-2 text-xs font-semibold text-[#0F172A] transition-colors hover:bg-[#F8F9FA] hover:text-[#8A6A32] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#B49155] focus-visible:ring-offset-2">View all</a>
                </div>

                @if ($recentAgentDeals->isNotEmpty())
                    <div class="divide-y divide-[#E2E8F0]">
                        @foreach ($recentAgentDeals as $deal)
                            <article class="flex items-center justify-between gap-3 px-4 py-3.5 sm:px-5">
                                <div class="min-w-0">
                                    <p class="truncate text-[13px] font-semibold text-[#0F172A]">{{ $deal->inquiry?->customer?->name ?? 'Unknown customer' }}</p>
                                    <p class="mt-0.5 truncate text-xs text-[#64748B]">{{ $deal->inquiry?->propertyListing?->property?->title ?? 'Property deal' }}</p>
                                    <div class="mt-1.5 flex flex-wrap items-center gap-2">
                                        <time @if ($deal->created_at) datetime="{{ $deal->created_at->copy()->setTimezone('Asia/Yangon')->toAtomString() }}" @endif class="text-[11px] text-[#64748B]">{{ $deal->created_at?->copy()->setTimezone('Asia/Yangon')->format('M j, Y') ?? '—' }}</time>
                                        <p class="text-xs font-semibold tabular-nums text-[#334155]">{{ number_format((float) $deal->agreed_amount, 2) }} {{ $deal->currency }}</p>
                                        @php
                                            $dealStatus = strtolower((string) $deal->status);
                                        @endphp
                                        <span @class([
                                            'inline-flex items-center rounded-full border px-2 py-0.5 text-[10px] font-semibold',
                                            'border-[#E6D9BC] bg-[#FBF8F1] text-[#8A6A32]' => $dealStatus === 'pending',
                                            'border-emerald-100 bg-emerald-50 text-emerald-700' => $dealStatus === 'completed',
                                            'border-rose-100 bg-rose-50 text-rose-700' => $dealStatus === 'cancelled',
                                            'border-[#E2E8F0] bg-[#F8F9FA] text-[#64748B]' => ! in_array($dealStatus, ['pending', 'completed', 'cancelled'], true),
                                        ])>{{ ucfirst((string) $deal->status) }}</span>
                                    </div>
                                </div>
                                <a href="{{ route('role.deals.show', ['roleSlug' => $agentRoleSlug, 'deal' => $deal->id]) }}" class="inline-flex min-h-8 shrink-0 items-center rounded-md border border-[#E2E8F0] px-3 text-xs font-semibold text-[#0F172A] transition-colors hover:border-[#B49155] hover:text-[#8A6A32] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#B49155] focus-visible:ring-offset-2">View</a>
                            </article>
                        @endforeach
                    </div>
                @else
                    <div class="px-5 py-12 text-center">
                        <h4 class="text-sm font-semibold text-[#0F172A]">No assigned deals yet</h4>
                        <p class="mx-auto mt-1 max-w-xs text-xs leading-5 text-[#64748B]">Deals for inquiries currently assigned to you will appear here.</p>
                    </div>
                @endif
            </section>
        </div>

        <div class="grid grid-cols-1 gap-5 xl:grid-cols-[minmax(0,1fr)_260px]">
            {{-- Recent Properties --}}
            <section class="min-w-0 overflow-hidden rounded-2xl border border-[#E2E8F0] bg-white shadow-[0_2px_8px_rgba(15,23,42,0.04)]" aria-labelledby="recent-properties-heading">
                <div class="flex items-center justify-between border-b border-[#E2E8F0] px-4 py-4 sm:px-5">
                    <div class="flex min-w-0 items-start gap-3">
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg border border-[#E2E8F0] bg-[#F8F9FA] text-[#475569]">
                            <x-icon name="house" class="h-[18px] w-[18px]" />
                        </span>
                        <div class="min-w-0">
                            <h3 id="recent-properties-heading" class="font-[&quot;Plus_Jakarta_Sans&quot;,sans-serif] text-[15px] font-semibold text-[#0F172A]">Recent Properties</h3>
                            <p class="mt-0.5 text-xs leading-5 text-[#64748B]">Your latest property listings</p>
                        </div>
                    </div>
                    <a href="{{ route('role.property-management') }}" class="inline-flex min-h-9 shrink-0 items-center rounded-md px-2 text-xs font-semibold text-[#0F172A] transition-colors hover:bg-[#F8F9FA] hover:text-[#8A6A32] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#B49155] focus-visible:ring-offset-2">View all</a>
                </div>

                @if ($recentProperties->isNotEmpty())
                    {{-- Desktop table --}}
                    <div class="hidden overflow-x-auto md:block">
                        <table class="w-full min-w-[760px] text-left">
                            <thead>
                                <tr class="border-b border-[#E2E8F0] bg-[#F8F9FA] text-[10px] font-semibold uppercase tracking-[0.12em] text-[#64748B]">
                                    <th class="px-5 py-3">Property</th>
                                    <th class="px-4 py-3">Code</th>
                                    <th class="px-4 py-3">Category</th>
                                    <th class="px-4 py-3">Address</th>
                                    <th class="px-4 py-3">Status</th>
                                    <th class="px-5 py-3 text-right"><span class="sr-only">Action</span></th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-[#E2E8F0]">
                                @foreach ($recentProperties as $property)
                                    <tr class="transition-colors hover:bg-[#F8F9FA]/80">
                                        <td class="px-5 py-3.5">
                                            <div class="flex items-center gap-3">
                                                @php($image = $property->media->first())
                                                @if ($image)
                                                    <img src="{{ route('properties.image', $property->id) }}" alt="{{ $image->alt_text ?: $property->title }}" class="h-12 w-16 shrink-0 rounded-md border border-[#E2E8F0] object-cover" loading="lazy">
                                                @else
                                                    <div class="flex h-12 w-16 shrink-0 items-center justify-center rounded-md border border-[#E2E8F0] bg-[#F8F9FA] text-[#94A3B8]">
                                                        <x-icon name="house" class="h-5 w-5" />
                                                    </div>
                                                @endif
                                                <p class="max-w-[190px] truncate text-[13px] font-semibold text-[#0F172A]">{{ $property->title }}</p>
                                            </div>
                                        </td>
                                        <td class="whitespace-nowrap px-4 py-3.5 text-xs font-medium text-[#64748B]">{{ $property->property_code ?: '—' }}</td>
                                        <td class="px-4 py-3.5 text-xs text-[#64748B]">{{ $property->category?->name ?? 'No category' }}</td>
                                        <td class="px-4 py-3.5">
                                            <p class="max-w-[150px] truncate text-xs text-[#64748B]">{{ $property->address?->address_line ?? 'No address' }}</p>
                                        </td>
                                        <td class="whitespace-nowrap px-4 py-3.5">
                                            <span @class([
                                                'inline-flex items-center rounded-full border px-2.5 py-1 text-[11px] font-semibold',
                                                'border-[#E6D9BC] bg-[#FBF8F1] text-[#8A6A32]' => $property->approval_status === 'pending',
                                                'border-emerald-200 bg-emerald-50 text-emerald-700' => $property->approval_status === 'approved',
                                                'border-rose-200 bg-rose-50 text-rose-700' => $property->approval_status === 'rejected',
                                                'border-[#E2E8F0] bg-[#F8F9FA] text-[#64748B]' => ! in_array($property->approval_status, ['pending', 'approved', 'rejected'], true),
                                            ])>
                                                {{ ucfirst($property->approval_status) }}
                                            </span>
                                        </td>
                                        <td class="whitespace-nowrap px-5 py-3.5 text-right">
                                            <a href="{{ route('properties.show', ['id' => $property->id]) }}" class="inline-flex min-h-8 items-center rounded-md border border-[#E2E8F0] px-3 text-xs font-semibold text-[#0F172A] transition-colors hover:border-[#B49155] hover:text-[#8A6A32] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#B49155] focus-visible:ring-offset-2">View</a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    {{-- Mobile property cards --}}
                    <div class="divide-y divide-[#E2E8F0] md:hidden">
                        @foreach ($recentProperties as $property)
                            <article class="p-4">
                                <div class="flex gap-3">
                                    @php($image = $property->media->first())
                                    @if ($image)
                                        <img src="{{ route('properties.image', $property->id) }}" alt="{{ $image->alt_text ?: $property->title }}" class="h-20 w-24 shrink-0 rounded-lg border border-[#E2E8F0] object-cover" loading="lazy">
                                    @else
                                        <div class="flex h-20 w-24 shrink-0 items-center justify-center rounded-lg border border-[#E2E8F0] bg-[#F8F9FA] text-[#94A3B8]">
                                            <x-icon name="house" class="h-6 w-6" />
                                        </div>
                                    @endif
                                    <div class="min-w-0 flex-1">
                                        <p class="truncate text-sm font-semibold text-[#0F172A]">{{ $property->title }}</p>
                                        <p class="mt-1 text-xs text-[#64748B]">{{ $property->property_code ?: 'No property code' }}</p>
                                        <span @class([
                                            'mt-2 inline-flex items-center rounded-full border px-2.5 py-1 text-[11px] font-semibold',
                                            'border-[#E6D9BC] bg-[#FBF8F1] text-[#8A6A32]' => $property->approval_status === 'pending',
                                            'border-emerald-200 bg-emerald-50 text-emerald-700' => $property->approval_status === 'approved',
                                            'border-rose-200 bg-rose-50 text-rose-700' => $property->approval_status === 'rejected',
                                            'border-[#E2E8F0] bg-[#F8F9FA] text-[#64748B]' => ! in_array($property->approval_status, ['pending', 'approved', 'rejected'], true),
                                        ])>
                                            {{ ucfirst($property->approval_status) }}
                                        </span>
                                    </div>
                                </div>
                                <dl class="mt-3 grid grid-cols-1 gap-2 rounded-lg bg-[#F8F9FA] px-3 py-2.5 text-xs">
                                    <div class="flex gap-2">
                                        <dt class="w-16 shrink-0 font-medium text-[#64748B]">Category</dt>
                                        <dd class="min-w-0 truncate text-[#0F172A]">{{ $property->category?->name ?? 'No category' }}</dd>
                                    </div>
                                    <div class="flex gap-2">
                                        <dt class="w-16 shrink-0 font-medium text-[#64748B]">Address</dt>
                                        <dd class="min-w-0 truncate text-[#0F172A]">{{ $property->address?->address_line ?? 'No address' }}</dd>
                                    </div>
                                </dl>
                                <a href="{{ route('properties.show', ['id' => $property->id]) }}" class="mt-3 inline-flex min-h-9 w-full items-center justify-center rounded-md border border-[#E2E8F0] text-xs font-semibold text-[#0F172A] transition-colors hover:border-[#B49155] hover:text-[#8A6A32] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#B49155] focus-visible:ring-offset-2">View property</a>
                            </article>
                        @endforeach
                    </div>
                @else
                    <div class="px-5 py-12 text-center">
                        <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-xl border border-[#E2E8F0] bg-[#F8F9FA] text-[#94A3B8]">
                            <x-icon name="house" class="h-6 w-6" />
                        </span>
                        <h4 class="mt-4 text-sm font-semibold text-[#0F172A]">No properties found</h4>
                        <p class="mx-auto mt-1 max-w-xs text-xs leading-5 text-[#64748B]">Add a property or wait for an assignment to appear in your portfolio.</p>
                        <a href="{{ route('properties.create') }}" class="mt-4 inline-flex min-h-9 items-center gap-2 rounded-lg bg-[#0F172A] px-3.5 text-xs font-semibold text-white transition-colors hover:bg-[#1E293B]">
                            <x-icon name="plus" class="h-4 w-4 text-[#D2B77E]" />
                            Add Property
                        </a>
                    </div>
                @endif
            </section>

            {{-- Quick Actions --}}
            <aside class="h-fit overflow-hidden rounded-2xl border border-[#E2E8F0] bg-white shadow-[0_2px_8px_rgba(15,23,42,0.04)]" aria-labelledby="quick-actions-heading">
                <div class="border-b border-[#E2E8F0] px-4 py-4 sm:px-5">
                    <p class="text-[11px] font-semibold uppercase tracking-[0.16em] text-[#9A7A40]">Workspace</p>
                    <h3 id="quick-actions-heading" class="mt-1 font-[&quot;Plus_Jakarta_Sans&quot;,sans-serif] text-base font-semibold text-[#0F172A]">Quick Actions</h3>
                    <p class="mt-0.5 text-xs leading-5 text-[#64748B]">Manage your workspace</p>
                </div>
                <nav class="grid grid-cols-1 gap-1 p-2 sm:grid-cols-2 xl:grid-cols-1" aria-label="Agent quick actions">
                    <a href="{{ route('role.property-management') }}" class="group flex min-h-12 items-center gap-3 rounded-lg border border-transparent px-3 py-2 text-[13px] font-semibold text-[#0F172A] transition-colors hover:border-[#E2E8F0] hover:bg-[#F8F9FA] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#B49155] focus-visible:ring-offset-2">
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg border border-[#E2E8F0] bg-white text-[#64748B] transition-colors group-hover:border-[#E6D9BC] group-hover:text-[#8A6A32]"><x-icon name="house" class="h-[17px] w-[17px]" /></span>
                        <span>My Properties</span>
                    </a>
                    <a href="{{ route('properties.create') }}" class="group flex min-h-12 items-center gap-3 rounded-lg border border-transparent px-3 py-2 text-[13px] font-semibold text-[#0F172A] transition-colors hover:border-[#E2E8F0] hover:bg-[#F8F9FA] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#B49155] focus-visible:ring-offset-2">
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg border border-[#E6D9BC] bg-[#FBF8F1] text-[#8A6A32]"><x-icon name="plus" class="h-[17px] w-[17px]" /></span>
                        <span>Add Property</span>
                    </a>
                    @if ($agentRoleSlug)
                        <a href="{{ route('role.inquiries.index', ['roleSlug' => $agentRoleSlug]) }}" class="group flex min-h-12 items-center gap-3 rounded-lg border border-transparent px-3 py-2 text-[13px] font-semibold text-[#0F172A] transition-colors hover:border-[#E2E8F0] hover:bg-[#F8F9FA] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#B49155] focus-visible:ring-offset-2">
                            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg border border-[#E2E8F0] bg-white text-[#64748B] transition-colors group-hover:border-[#E6D9BC] group-hover:text-[#8A6A32]"><x-icon name="message-square" class="h-[17px] w-[17px]" /></span>
                            <span>My Inquiries</span>
                        </a>
                    @endif
                    <a href="{{ route('role.agent-deals.index', ['roleSlug' => $agentRoleSlug]) }}" class="group flex min-h-12 items-center gap-3 rounded-lg border border-transparent px-3 py-2 text-[13px] font-semibold text-[#0F172A] transition-colors hover:border-[#E2E8F0] hover:bg-[#F8F9FA] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#B49155] focus-visible:ring-offset-2">
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg border border-[#E2E8F0] bg-white text-[#64748B] transition-colors group-hover:border-[#E6D9BC] group-hover:text-[#8A6A32]"><x-icon name="handshake" class="h-[17px] w-[17px]" /></span>
                        <span>My Deals</span>
                    </a>
                    <a href="{{ $agentAppointmentsUrl }}" class="group flex min-h-12 items-center gap-3 rounded-lg border border-transparent px-3 py-2 text-[13px] font-semibold text-[#0F172A] transition-colors hover:border-[#E2E8F0] hover:bg-[#F8F9FA] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#B49155] focus-visible:ring-offset-2">
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg border border-[#E2E8F0] bg-white text-[#64748B] transition-colors group-hover:border-[#E6D9BC] group-hover:text-[#8A6A32]"><x-icon name="calendar-check" class="h-[17px] w-[17px]" /></span>
                        <span>My Appointments</span>
                    </a>
                </nav>
            </aside>
        </div>
    </section>
@else
    <section aria-labelledby="welcome-heading">
        <div class="mb-7 flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="text-sm text-slate-500">{{ now()->format('l, F j, Y') }}</p>
                <h2 id="welcome-heading" class="mt-1 text-2xl font-semibold tracking-tight text-slate-900">
                    {{ explode(' ', auth()->user()->name)[0] }} Workspace
                </h2>
            </div>
        </div>
        <section class="surface-card" aria-labelledby="activity-heading">
            <div class="border-b border-slate-100 px-5 py-4 sm:px-6">
                <h2 id="activity-heading" class="text-sm font-semibold text-slate-900">Administrative activity</h2>
            </div>
            <div class="px-6 py-10 text-center">
                <x-icon name="activity" class="mx-auto h-5 w-5 text-slate-500" />
                <h3 class="mt-3 text-sm font-medium text-slate-800">Activity tracking is not enabled</h3>
            </div>
        </section>
    </section>
@endif
@endif
@endsection
