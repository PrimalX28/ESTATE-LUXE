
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
<section aria-labelledby="welcome-heading">

    {{-- Welcome --}}
    <div class="mb-7 flex flex-wrap items-end justify-between gap-4">
        <div>
            <p class="text-sm text-slate-500">{{ now()->format('l, F j, Y') }}</p>
            <h2 id="welcome-heading" class="mt-1 text-2xl font-semibold tracking-tight text-slate-900">
                Good {{ now()->hour < 12 ? 'morning' : (now()->hour < 18 ? 'afternoon' : 'evening') }},
                {{ explode(' ', auth()->user()->name)[0] }}
            </h2>
        </div>

        @can('viewAny', \App\Models\User::class)
            <a href="{{ route('role.users.index') }}" class="btn-primary">
                <x-icon name="users" class="h-4 w-4" /> Manage users
            </a>
        @endcan
    </div>

    {{-- Statistics --}}
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ($stats as $stat)
            <article class="surface-card p-5">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="text-sm font-medium text-slate-500">{{ $stat['label'] }}</p>
                        <p class="mt-3 text-3xl font-semibold tracking-tight text-slate-900">
                            {{ number_format($stat['value']) }}
                        </p>
                    </div>

                    <span @class([
                        'flex h-10 w-10 items-center justify-center rounded-lg',
                        'bg-indigo-50 text-indigo-600' => $stat['tone'] === 'indigo',
                        'bg-emerald-50 text-emerald-600' => $stat['tone'] === 'emerald',
                        'bg-amber-50 text-amber-600' => $stat['tone'] === 'amber',
                        'bg-violet-50 text-violet-600' => $stat['tone'] === 'violet',
                    ])>
                        <x-icon :name="$stat['icon']" class="h-5 w-5" />
                    </span>
                </div>
            </article>
        @endforeach
    </div>

    {{-- Agent: Appointment Summary --}}
    @if ($isActiveAgent)
        <section class="mt-6" aria-labelledby="appointment-summary-heading">
            <div class="mb-4 flex flex-wrap items-end justify-between gap-3">
                <div>
                    <h2 id="appointment-summary-heading" class="text-lg font-semibold tracking-tight text-slate-900">
                        Appointment Summary
                    </h2>
                    <p class="mt-1 text-sm text-slate-500">
                        Your assigned appointments at a glance
                    </p>
                </div>

                <a href="{{ $agentAppointmentsUrl }}"
                   class="inline-flex items-center gap-1 text-sm font-medium text-indigo-600 hover:text-indigo-700">
                    View My Appointments <x-icon name="arrow-right" class="h-4 w-4" />
                </a>
            </div>

            <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-5">
                @foreach ($appointmentStats as $stat)
                    <article class="surface-card p-5" aria-label="{{ $stat['label'] }} appointments">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <p class="text-sm font-medium text-slate-500">{{ $stat['label'] }}</p>
                                <p class="mt-3 text-3xl font-semibold tracking-tight text-slate-900">
                                    {{ number_format($stat['value']) }}
                                </p>
                            </div>

                            <span @class([
                                'flex h-10 w-10 items-center justify-center rounded-lg',
                                'bg-indigo-50 text-indigo-600' => $stat['tone'] === 'indigo',
                                'bg-emerald-50 text-emerald-600' => $stat['tone'] === 'emerald',
                                'bg-amber-50 text-amber-600' => $stat['tone'] === 'amber',
                                'bg-violet-50 text-violet-600' => $stat['tone'] === 'violet',
                            ])>
                                <x-icon :name="$stat['icon']" class="h-5 w-5" />
                            </span>
                        </div>
                    </article>
                @endforeach
            </div>
        </section>
    @endif

    {{-- Dashboard Content --}}
    <div @class([
        'mt-6 grid gap-6',
        'xl:grid-cols-[minmax(0,1.55fr)_minmax(18rem,0.8fr)]' => $canManageUsers,
    ])>

        {{-- Admin: Recent Registrations --}}
        @if ($canManageUsers)
            <section class="surface-card min-w-0" aria-labelledby="registrations-heading">
                <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4 sm:px-6">
                    <div>
                        <h2 id="registrations-heading" class="text-sm font-semibold text-slate-900">
                            Recent registrations
                        </h2>
                        <p class="mt-1 text-xs text-slate-500">
                            The latest accounts created in your workspace
                        </p>
                    </div>

                    <a href="{{ route('role.users.index') }}"
                       class="inline-flex items-center gap-1 text-sm font-medium text-indigo-600 hover:text-indigo-700">
                        View users <x-icon name="arrow-right" class="h-4 w-4" />
                    </a>
                </div>

                @if ($recentUsers->isNotEmpty())
                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[34rem] text-left">
                            <thead>
                                <tr class="table-heading border-b border-slate-100">
                                    <th class="px-5 py-3 font-medium sm:px-6">User</th>
                                    <th class="px-5 py-3 font-medium">Status</th>
                                    <th class="px-5 py-3 text-right font-medium sm:px-6">Registered</th>
                                </tr>
                            </thead>

                            <tbody class="divide-y divide-slate-100">
                                @foreach ($recentUsers as $user)
                                    <tr class="transition-colors hover:bg-slate-50/70">
                                        <td class="px-5 py-3.5 sm:px-6">
                                            <div class="flex items-center gap-3">
                                                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-slate-100 text-xs font-semibold text-slate-600">
                                                    {{ strtoupper(substr($user->name ?: $user->email, 0, 1)) }}
                                                </span>

                                                <div class="min-w-0">
                                                    <p class="truncate text-sm font-medium text-slate-800">
                                                        {{ $user->name }}
                                                    </p>
                                                    <p class="truncate text-xs text-slate-500">
                                                        {{ $user->email }}
                                                    </p>
                                                </div>
                                            </div>
                                        </td>

                                        <td class="px-5 py-3.5">
                                            @if ($user->email_verified_at)
                                                <span class="rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-medium text-emerald-700">
                                                    Verified
                                                </span>
                                            @else
                                                <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-600">
                                                    Pending
                                                </span>
                                            @endif
                                        </td>

                                        <td class="whitespace-nowrap px-5 py-3.5 text-right text-sm text-slate-500 sm:px-6">
                                            {{ $user->created_at?->diffForHumans() }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <div class="px-6 py-14 text-center">
                        <x-icon name="users" class="mx-auto h-5 w-5 text-slate-500" />
                        <h3 class="mt-3 text-sm font-semibold text-slate-900">No registrations yet</h3>
                        <p class="mt-1 text-sm text-slate-500">New accounts will appear here as they join.</p>
                    </div>
                @endif
            </section>
        @endif

        {{-- Agent: Recent Properties --}}
        @if ($showRecentProperties)
            <section class="surface-card min-w-0" aria-labelledby="recent-properties-heading">
                <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4 sm:px-6">
                    <div>
                        <h2 id="recent-properties-heading" class="text-sm font-semibold text-slate-900">
                            Recent Properties
                        </h2>
                        <p class="mt-1 text-xs text-slate-500">
                            Your latest property listings
                        </p>
                    </div>

                    <a href="{{ route('properties.index') }}"
                    class="text-sm font-medium text-indigo-600 hover:text-indigo-700">
                        View all
                    </a>
                </div>

                @if ($recentProperties->isNotEmpty())
                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[1050px] text-left">
                            {{-- Column Titles: Show Once --}}
                            <thead>
                                <tr class="table-heading border-b border-slate-100">
                                    <th class="px-5 py-3 font-medium sm:px-6">Image</th>
                                    <th class="px-5 py-3 font-medium">Property Title</th>
                                    <th class="px-5 py-3 font-medium">Property Code</th>
                                    <th class="px-5 py-3 font-medium">Category</th>
                                    <th class="px-5 py-3 font-medium">Address</th>
                                    <th class="px-5 py-3 font-medium">Agent</th>
                                    <th class="px-5 py-3 font-medium">Approval Status</th>
                                </tr>
                            </thead>

                            {{-- Property Data: One Row Per Property --}}
                            <tbody class="divide-y divide-slate-100">
                                @foreach ($recentProperties as $property)
                                    <tr class="transition-colors hover:bg-slate-50/70">

                                        {{-- Property Image --}}
                                        <td class="px-5 py-3.5 sm:px-6">
                                            @php($image = $property->media->first())

                                            @if ($image)
                                                <img
                                                    src="{{ route('properties.image', $property->id) }}"
                                                    alt="{{ $image->alt_text ?: $property->title }}"
                                                    class="h-16 w-20 rounded-lg object-cover"
                                                    loading="lazy"
                                                >
                                            @else
                                                <div class="flex h-16 w-20 items-center justify-center rounded-lg bg-slate-100 text-slate-400">
                                                    <span class="text-xs">No image</span>
                                                </div>
                                            @endif
                                        </td>

                                        {{-- Property Title --}}
                                        <td class="px-5 py-3.5">
                                            <p class="max-w-[180px] truncate text-sm font-semibold text-slate-900">
                                                {{ $property->title }}
                                            </p>
                                        </td>

                                        {{-- Property Code --}}
                                        <td class="whitespace-nowrap px-5 py-3.5 text-sm text-slate-700">
                                            {{ $property->property_code }}
                                        </td>

                                        {{-- Category --}}
                                        <td class="px-5 py-3.5 text-sm text-slate-700">
                                            {{ $property->category?->name ?? 'No category' }}
                                        </td>

                                        {{-- Address --}}
                                        <td class="px-5 py-3.5">
                                            <p class="max-w-[180px] truncate text-sm text-slate-700">
                                                {{ $property->address?->address_line ?? 'No address' }}
                                            </p>
                                        </td>

                                        {{-- Assigned Agent --}}
                                        <td class="px-5 py-3.5 text-sm text-slate-700">
                                            {{ $property->assignments->firstWhere('unassigned_at', null)?->agent?->name ?? 'Unassigned' }}
                                        </td>

                                        {{-- Approval Status --}}
                                        <td class="whitespace-nowrap px-5 py-3.5">
                                            <span @class([
                                                'rounded-full px-2.5 py-1 text-xs font-medium',
                                                'bg-amber-50 text-amber-700' => $property->approval_status === 'pending',
                                                'bg-emerald-50 text-emerald-700' => $property->approval_status === 'approved',
                                                'bg-rose-50 text-rose-700' => $property->approval_status === 'rejected',
                                            ])>
                                                {{ ucfirst($property->approval_status) }}
                                            </span>
                                        </td>

                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <div class="px-6 py-12 text-center text-sm text-slate-500">
                        No properties found.
                    </div>
                @endif
            </section>
        @endif


        {{-- Other roles: Existing Activity Placeholder --}}
        @if (! $isActiveAgent)
            <section class="surface-card" aria-labelledby="activity-heading">
                <div class="border-b border-slate-100 px-5 py-4 sm:px-6">
                    <h2 id="activity-heading" class="text-sm font-semibold text-slate-900">
                        Administrative activity
                    </h2>
                    <p class="mt-1 text-xs text-slate-500">
                        Recent changes across your workspace
                    </p>
                </div>

                <div class="px-6 py-10 text-center">
                    <x-icon name="activity" class="mx-auto h-5 w-5 text-slate-500" />
                    <h3 class="mt-3 text-sm font-medium text-slate-800">
                        Activity tracking is not enabled
                    </h3>
                    <p class="mx-auto mt-1.5 max-w-xs text-sm leading-6 text-slate-500">
                        This workspace does not currently record administrative activity.
                    </p>
                </div>
            </section>
        @endif

    </div>
</section>
@endif
@endsection
