
@extends('layouts.app')

@section('title', 'Dashboard')
@section('description', 'A permission-scoped overview of your administration workspace.')

@section('content')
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
@endsection
