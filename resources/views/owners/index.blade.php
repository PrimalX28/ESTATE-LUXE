@extends('layouts.app')

@section('title', 'Owner Management')
@section('description', 'Manage the people and organizations associated with property records.')

@section('content')
<section aria-labelledby="owners-heading" class="space-y-5">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h2 id="owners-heading" class="text-xl font-semibold tracking-tight text-slate-900">Owners</h2>
            <p class="mt-1 text-sm text-slate-500">{{ number_format($owners->total()) }} owner records</p>
        </div>
        <a href="{{ route('role.owners.create') }}" class="btn-primary">
            <x-icon name="plus" class="h-4 w-4" />
            Add owner
        </a>
    </div>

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
        <p class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
            Owners can be created and viewed by Agents. Editing is Admin-only because the current owner records do not identify their creator.
        </p>
    @endif

    <div class="surface-card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[42rem] text-left text-sm">
                <thead class="border-b border-slate-200 bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th scope="col" class="px-5 py-3">Owner</th>
                        <th scope="col" class="px-5 py-3">Phone</th>
                        <th scope="col" class="px-5 py-3">Email</th>
                        <th scope="col" class="px-5 py-3">Properties</th>
                        <th scope="col" class="px-5 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($owners as $owner)
                        <tr>
                            <th scope="row" class="px-5 py-4 font-medium text-slate-900">{{ $owner->name }}</th>
                            <td class="px-5 py-4 text-slate-600">{{ $owner->phone ?: '—' }}</td>
                            <td class="px-5 py-4 text-slate-600">{{ $owner->email ?: '—' }}</td>
                            <td class="px-5 py-4 text-slate-600">{{ $owner->properties_count }}</td>
                            <td class="px-5 py-4">
                                <div class="flex items-center justify-end gap-3">
                                    @can('update', $owner)
                                        <a
                                            href="{{ route('role.owners.edit', ['owner' => $owner]) }}"
                                            title="Edit"
                                            aria-label="Edit"
                                            class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-blue-200 bg-blue-50 text-blue-700 transition-colors hover:bg-blue-100"
                                        >
                                            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.651-1.651a2.121 2.121 0 1 1 3 3l-1.651 1.651m-3-3 3 3M3.75 21l3.75-.75 11.25-11.25-3-3L4.5 17.25 3.75 21Z" />
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 13.5v5.25A2.25 2.25 0 0 1 17.25 21H6.75A2.25 2.25 0 0 1 4.5 18.75V6.75A2.25 2.25 0 0 1 6.75 4.5H12" />
                                            </svg>
                                        </a>
                                    @endcan
                                    @can('delete', $owner)
                                        @if ($owner->properties_count === 0)
                                            <form method="POST" action="{{ route('role.owners.destroy', ['owner' => $owner]) }}" onsubmit="return confirm('Delete this owner record?')">
                                                @csrf
                                                @method('DELETE')
                                                <button
                                                    type="submit"
                                                    title="Delete owner"
                                                    aria-label="Delete {{ $owner->name }}"
                                                    class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-red-200 bg-red-50 text-red-600 transition-colors hover:bg-red-100"
                                                >
                                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5m-14.25 0 .75 13.5h10.5l.75-13.5m-8.25 0V4.5h4.5v2.25m-3 3.75v6m3-6v6" />
                                                    </svg>
                                                </button>
                                            </form>
                                        @else
                                            <span class="text-xs text-slate-400" title="This owner is linked to a property">In use</span>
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
            <div class="border-t border-slate-100 px-5 py-4">{{ $owners->links() }}</div>
        @endif
    </div>
</section>
@endsection
