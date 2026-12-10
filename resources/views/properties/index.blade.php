@extends('layouts.app')

@section('title', 'Properties')
@section('description', 'Manage property records and approval status.')

@section('content')
@php
    $properties = $propertyservice?->getCollection() ?? collect();
@endphp

<section class="space-y-5">

    {{-- Page heading --}}
    <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
        <div>
            <h2 class="text-lg font-semibold tracking-tight text-slate-900">
                Property catalog
            </h2>
            <p class="mt-1 text-sm text-slate-500">
                Manage properties and review their approval status.
            </p>
        </div>

        @can('create', App\Models\Property::class)
            <a class="btn-primary" href="{{ route('properties.create') }}">
                <x-icon name="plus" class="h-4 w-4" />
                Add property
            </a>
        @endcan
    </div>

    {{-- Summary --}}
    <div class="grid gap-3 sm:grid-cols-3">
        <div class="surface-card p-4">
            <p class="text-xs font-medium uppercase tracking-wide text-slate-500">
                Total properties
            </p>
            <p class="mt-2 text-2xl font-semibold tabular-nums text-slate-900">
                {{ $properties->count() }}
            </p>
        </div>

        <div class="surface-card p-4">
            <p class="text-xs font-medium uppercase tracking-wide text-slate-500">
                Approved
            </p>
            <p class="mt-2 text-2xl font-semibold tabular-nums text-emerald-600">
                {{ $properties->where('approval_status', 'approved')->count() }}
            </p>
        </div>

        <div class="surface-card p-4">
            <p class="text-xs font-medium uppercase tracking-wide text-slate-500">
                Pending approval
            </p>
            <p class="mt-2 text-2xl font-semibold tabular-nums text-amber-600">
                {{ $properties->where('approval_status', 'pending')->count() }}
            </p>
        </div>
    </div>

    {{-- Property table --}}
    <div class="surface-card overflow-hidden">

        @if ($properties->isNotEmpty())
            <div class="overflow-x-auto">
                <table class="w-full min-w-[60rem] text-left">
                    <thead>
                        <tr class="table-heading border-b border-slate-100">
                            <th class="px-5 py-3.5 font-medium sm:px-6">Property</th>
                            <th class="px-5 py-3.5 font-medium">Code</th>
                            <th class="px-5 py-3.5 font-medium">Category</th>
                            <th class="px-5 py-3.5 font-medium">Owner</th>
                            <th class="px-5 py-3.5 font-medium">Agent</th>
                            <th class="px-5 py-3.5 font-medium">Approval</th>
                            <th class="px-5 py-3.5 text-right font-medium sm:px-6">Actions</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-slate-100">
                        @foreach ($properties as $property)
                            @php
                                $status = data_get($property, 'approval_status', 'pending');
                            @endphp

                            <tr class="transition-colors hover:bg-slate-50/70">

                                <td class="px-5 py-4 sm:px-6">
                                    <div>
                                        <p class="text-sm font-semibold text-slate-800">
                                            {{ data_get($property, 'title', '—') }}
                                        </p>
                                        <p class="mt-0.5 max-w-sm truncate text-xs text-slate-500">
                                            {{ data_get($property, 'address.address_line', 'No address') }}
                                        </p>
                                    </div>
                                </td>

                                <td class="px-5 py-4">
                                    <code class="rounded-md bg-slate-100 px-2 py-1 text-xs text-slate-700">
                                        {{ data_get($property, 'property_code', '—') }}
                                    </code>
                                </td>

                                <td class="px-5 py-4 text-sm text-slate-600">
                                    {{ data_get($property, 'category.name', '—') }}
                                </td>

                                <td class="px-5 py-4 text-sm text-slate-600">
                                    {{ data_get($property, 'owner.name', '—') }}
                                </td>

                                <td class="px-5 py-4 text-sm text-slate-600">
                                    {{ data_get($property, 'assignments.0.agent.name', 'Unassigned') }}
                                </td>

                                <td class="px-5 py-4">
                                    @if ($status === 'approved')
                                        <span class="rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-medium text-emerald-700">
                                            Approved
                                        </span>
                                    @elseif ($status === 'rejected')
                                        <span class="rounded-full bg-rose-50 px-2.5 py-1 text-xs font-medium text-rose-700">
                                            Rejected
                                        </span>
                                    @else
                                        <span class="rounded-full bg-amber-50 px-2.5 py-1 text-xs font-medium text-amber-700">
                                            Pending
                                        </span>
                                    @endif
                                </td>

                                <td class="px-5 py-4 sm:px-6">
                                    <div class="flex items-center justify-end gap-1.5">
                                        @if (($activeRole ?? null)?->name === 'Admin')
                                            <a
                                                href="{{ route('properties.assign', $property->id) }}"
                                                class="icon-button"
                                                aria-label="Assign agent"
                                                title="Assign agent"
                                            >
                                                <x-icon name="user-plus" class="h-4 w-4" />
                                            </a>
                                        @endif

                                        <a class="icon-button"
                                            href="{{ route('properties.show', $property->id) }}"
                                            aria-label="View property">
                                            <x-icon name="eye" class="h-4 w-4" />
                                        </a>

                                        @can('update', $property)
                                            <a class="icon-button"
                                                href="{{ route('properties.edit', $property->id) }}"
                                                aria-label="Edit property">
                                                <x-icon name="pencil" class="h-4 w-4" />
                                            </a>
                                        @endcan

                                        @can('delete', $property)
                                            <x-crud.delete-button
                                                :action="route('properties.destroy', $property->id)"
                                                title="Delete property?"
                                                :message="'Are you sure you want to delete ' . $property->title . '?'"
                                                :aria-label="'Delete ' . $property->title"
                                            />
                                        @endcan

                                    </div>
                                </td>

                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{-- Pagination --}}
            <div class="border-t border-slate-100 px-5 py-4 sm:px-6">
                {{ $propertyservice->links() }}
            </div>

        @else
            <div class="px-6 py-16 text-center">
                <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600">
                    <x-icon name="house-plus" class="h-6 w-6" />
                </span>

                <h3 class="mt-4 text-sm font-semibold text-slate-900">
                    No properties yet
                </h3>

                <p class="mt-1 text-sm text-slate-500">
                    Add your first property to start managing your property catalog.
                </p>

                @can('create', App\Models\Property::class)
                    <a class="btn-primary mt-5" href="{{ route('properties.create') }}">
                        <x-icon name="plus" class="h-4 w-4" />
                        Add property
                    </a>
                @endcan
            </div>
        @endif

    </div>
</section>
@endsection