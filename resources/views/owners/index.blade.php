@extends('layouts.app')

@section('title', 'Owner Management')
@section('description', 'Manage the people and organizations associated with property records.')

@section('content')
<style>
    .owner-management {
        --owner-border: #e2e8f0;
        --owner-muted: #64748b;
        border: 1px solid var(--owner-border);
        border-radius: 1.25rem;
        background: #fff;
        padding: 1.5rem;
        color: #0f172a;
        box-shadow: 0 16px 40px rgba(15, 23, 42, .05);
    }
    .owner-management .owner-panel {
        overflow: hidden;
        border: 1px solid var(--owner-border);
        border-radius: 1rem;
        background: #fff;
        box-shadow: 0 8px 20px rgba(15, 23, 42, .04);
    }
    .owner-management .owner-panel thead { background: #f8fafc; color: #64748b; }
    .owner-management .owner-panel tbody { color: #334155; }
    .owner-management .owner-panel tbody tr { border-color: var(--owner-border); }
    .owner-management .owner-panel tbody tr:hover { background: #fcfaf6; }
    .owner-management .owner-panel .owner-primary { color: #0f172a; }
    .owner-management .owner-panel .owner-muted { color: var(--owner-muted); }
    .owner-management .owner-panel .owner-property-count { border: 1px solid #e8d5aa; background: #fbf6eb; color: #876527; }
    @media(max-width:640px) { .owner-management { padding:1rem; } }
</style>

<section class="owner-management mx-auto max-w-7xl space-y-6">
    <header class="flex flex-col justify-between gap-5 sm:flex-row sm:items-center">
        <div class="flex min-w-0 items-center gap-4">
            <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl border border-amber-200 bg-amber-50 text-amber-700">
                <x-icon name="users-round" class="h-6 w-6" />
            </span>
            <div class="min-w-0">
                <p class="text-xs font-semibold uppercase tracking-[0.16em] text-amber-700">Owner Directory</p>
                <h2 class="mt-1 font-heading text-xl font-semibold tracking-tight text-slate-900">Property Owners</h2>
                <p class="mt-1 text-sm text-slate-500">Manage owner contact details and property associations.</p>
            </div>
        </div>
        <a href="{{ route('role.owners.create') }}" class="btn-primary btn-owner-primary inline-flex shrink-0 items-center justify-center gap-2 self-start shadow-sm sm:self-auto">
            <x-icon name="plus" class="h-4 w-4" />
            Add Owner
        </a>
    </header>

    @if ($errors->any())
        <div role="alert" class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
            <ul class="list-inside list-disc space-y-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if (($activeRole ?? null)?->name === 'Agent')
        <div role="note" class="flex items-start gap-3 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3.5 text-sm leading-6 text-amber-900">
            <x-icon name="shield" class="mt-1 h-4 w-4 shrink-0 text-amber-700" />
            <p>Agents can create and view owner records. Editing is Admin-only because the current owner records do not identify their creator.</p>
        </div>
    @endif

    <section aria-labelledby="owner-records-heading" class="owner-panel">
        <div class="flex flex-wrap items-center justify-between gap-4 border-b border-slate-200 px-5 py-4 sm:px-6">
            <div class="flex items-center gap-3">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-slate-600">
                    <x-icon name="users" class="h-5 w-5" />
                </span>
                <div>
                    <h3 id="owner-records-heading" class="font-heading text-base font-semibold text-slate-900">Owner Records</h3>
                    <p class="mt-1 text-sm text-slate-500">Contact details and property associations.</p>
                </div>
            </div>
            <span class="inline-flex items-center gap-2 rounded-full border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs font-medium text-slate-600">
                <span class="h-1.5 w-1.5 rounded-full bg-emerald-500" aria-hidden="true"></span>
                {{ number_format($owners->total()) }} {{ \Illuminate\Support\Str::plural('owner', $owners->total()) }}
            </span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[48rem] text-left text-sm">
                <thead class="border-b border-slate-200 text-xs uppercase tracking-wider">
                    <tr>
                        <th scope="col" class="px-5 py-3.5 sm:px-6">Owner Details</th>
                        <th scope="col" class="px-5 py-3.5">Phone</th>
                        <th scope="col" class="px-5 py-3.5">Email</th>
                        <th scope="col" class="px-5 py-3.5">Owned Properties</th>
                        <th scope="col" class="px-5 py-3.5 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @forelse ($owners as $owner)
                        <tr class="transition-colors">
                            <th scope="row" class="owner-primary px-5 py-3.5 font-semibold sm:px-6">
                                <div class="flex items-center gap-3">
                                    @if ($owner->profileImage())
                                        <img
                                            src="{{ route('role.owners.image', ['roleSlug' => request()->route('roleSlug'), 'owner' => $owner]) }}"
                                            alt="{{ $owner->name }} profile"
                                            class="h-9 w-9 shrink-0 rounded-xl object-cover"
                                        >
                                    @else
                                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-slate-500">
                                            <x-icon name="user-round" class="h-4 w-4" />
                                        </span>
                                    @endif
                                    <span>{{ $owner->name }}</span>
                                </div>
                            </th>
                            <td class="owner-muted px-5 py-3.5">{{ $owner->phone ?: '—' }}</td>
                            <td class="owner-muted px-5 py-3.5">{{ $owner->email ?: '—' }}</td>
                            <td class="px-5 py-4">
                                <span title="{{ number_format($owner->properties_count) }} owned properties" class="owner-property-count inline-flex min-w-10 items-center justify-center rounded-full px-2.5 py-1 text-xs font-semibold tabular-nums">{{ number_format($owner->properties_count) }}</span>
                            </td>
                            <td class="px-5 py-4">
                                <div class="flex items-center justify-end gap-2">
                                    @can('update', $owner)
                                        <a href="{{ route('role.owners.edit', ['owner' => $owner]) }}" title="Edit owner" aria-label="Edit {{ $owner->name }}" class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-amber-200 bg-amber-50 text-amber-700 transition-colors hover:border-amber-300 hover:bg-amber-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-amber-500 focus-visible:ring-offset-2">
                                            <x-icon name="pencil" class="h-4 w-4" />
                                        </a>
                                    @endcan
                                    @can('delete', $owner)
                                        @if ($owner->properties_count === 0)
                                            <form method="POST" action="{{ route('role.owners.destroy', ['owner' => $owner]) }}" onsubmit="return confirm('Delete this owner record?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" title="Delete owner" aria-label="Delete {{ $owner->name }}" class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-rose-200 bg-rose-50 text-rose-700 transition-colors hover:border-rose-300 hover:bg-rose-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-rose-500 focus-visible:ring-offset-2">
                                                    <x-icon name="trash-2" class="h-4 w-4" />
                                                </button>
                                            </form>
                                        @else
                                            <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-600" title="This owner is linked to a property">In use</span>
                                        @endif
                                    @endcan
                                    @if (($activeRole ?? null)?->name === 'Agent')
                                        <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-600">View only</span>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-14 text-center">
                                <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-slate-100 text-slate-500">
                                    <x-icon name="users-round" class="h-6 w-6" />
                                </span>
                                <p class="mt-4 font-medium text-slate-800">No owners have been added yet.</p>
                                <p class="mt-1 text-sm text-slate-500">Create an owner record to associate it with a property.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($owners->hasPages())
            <div class="border-t border-slate-200 px-5 py-4">{{ $owners->links() }}</div>
        @endif
    </section>
</section>
@endsection
