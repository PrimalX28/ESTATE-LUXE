@extends('layouts.app')

@section('title', 'Owner Management')
@section('description', 'Manage the people and organizations associated with property records.')

@section('content')
<style>
    .owner-management {
        --owner-border: #e2e8f0;
        --owner-muted: #64748b;
        border-radius: 1.25rem;
        background: #fff;
        padding: 1.5rem;
        color: #0f172a;
    }
    .owner-management .owner-panel {
        overflow: hidden;
        border: 1px solid var(--owner-border);
        border-radius: 1rem;
        background: #fff;
        box-shadow: 0 12px 28px rgba(15, 23, 42, .06);
    }
    .owner-management .owner-panel thead { background: #f8fafc; color: #475569; }
    .owner-management .owner-panel tbody { color: #334155; }
    .owner-management .owner-panel tbody tr { border-color: var(--owner-border); }
    .owner-management .owner-panel tbody tr:hover { background: #f8fafc; }
    .owner-management .owner-panel .owner-primary { color: #0f172a; }
    .owner-management .owner-panel .owner-muted { color: var(--owner-muted); }
    .owner-management .owner-panel .owner-property-count { border: 1px solid #bfdbfe; background: #eff6ff; color: #1d4ed8; }
    @media(max-width:640px) { .owner-management { padding:1rem; } }
</style>

<section class="owner-management space-y-6">
    <div class="flex flex-wrap items-center justify-end gap-4">
        <a href="{{ route('role.owners.create') }}" class="btn-primary">
            <x-icon name="plus" class="h-4 w-4" />
            Add Owner
        </a>
    </div>

    @if ($errors->any())
        <div role="alert" class="rounded-xl border border-rose-300/30 bg-rose-950/40 px-4 py-3 text-sm text-rose-100">
            <ul class="list-inside list-disc space-y-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if (($activeRole ?? null)?->name === 'Agent')
        <p class="rounded-xl border border-amber-300/30 bg-amber-950/40 px-4 py-3 text-sm text-amber-100">
            Owners can be created and viewed by Agents. Editing is Admin-only because the current owner records do not identify their creator.
        </p>
    @endif

    <section aria-labelledby="owner-records-heading" class="owner-panel">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 px-5 py-4">
            <div>
                <h3 id="owner-records-heading" class="font-heading text-base font-semibold text-slate-900">Owner Records</h3>
                <p class="mt-1 text-sm text-slate-500">Contact details and property associations.</p>
            </div>
            <span class="rounded-full border border-slate-200 bg-slate-50 px-3 py-1 text-xs font-medium text-slate-600">{{ number_format($owners->total()) }} total</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[48rem] text-left text-sm">
                <thead class="border-b border-slate-200 text-xs uppercase tracking-wider">
                    <tr>
                        <th scope="col" class="px-5 py-3.5">Owner Details</th>
                        <th scope="col" class="px-5 py-3.5">Phone</th>
                        <th scope="col" class="px-5 py-3.5">Email</th>
                        <th scope="col" class="px-5 py-3.5">Owned Properties</th>
                        <th scope="col" class="px-5 py-3.5 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @forelse ($owners as $owner)
                        <tr class="transition-colors">
                            <th scope="row" class="owner-primary px-5 py-4 font-semibold">{{ $owner->name }}</th>
                            <td class="owner-muted px-5 py-4">{{ $owner->phone ?: '—' }}</td>
                            <td class="owner-muted px-5 py-4">{{ $owner->email ?: '—' }}</td>
                            <td class="px-5 py-4">
                                <span class="owner-property-count inline-flex min-w-10 items-center justify-center rounded-full px-2.5 py-1 text-xs font-semibold tabular-nums">{{ number_format($owner->properties_count) }}</span>
                            </td>
                            <td class="px-5 py-4">
                                <div class="flex items-center justify-end gap-2">
                                    @can('update', $owner)
                                        <a href="{{ route('role.owners.edit', ['owner' => $owner]) }}" title="Edit" aria-label="Edit {{ $owner->name }}" class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-amber-300/30 bg-amber-400/10 text-amber-200 transition-colors hover:bg-amber-400/20">
                                            <x-icon name="pencil" class="h-4 w-4" />
                                        </a>
                                    @endcan
                                    @can('delete', $owner)
                                        @if ($owner->properties_count === 0)
                                            <form method="POST" action="{{ route('role.owners.destroy', ['owner' => $owner]) }}" onsubmit="return confirm('Delete this owner record?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" title="Delete owner" aria-label="Delete {{ $owner->name }}" class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-rose-300/30 bg-rose-400/10 text-rose-200 transition-colors hover:bg-rose-400/20">
                                                    <x-icon name="trash-2" class="h-4 w-4" />
                                                </button>
                                            </form>
                                        @else
                                            <span class="text-xs text-slate-500" title="This owner is linked to a property">In use</span>
                                        @endif
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-12 text-center text-slate-500">No owners have been added yet.</td>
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
