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
                                        <a href="{{ route('role.owners.edit', ['owner' => $owner]) }}" class="font-medium text-indigo-700 hover:text-indigo-900">Edit</a>
                                    @endcan
                                    @can('delete', $owner)
                                        @if ($owner->properties_count === 0)
                                            <form method="POST" action="{{ route('role.owners.destroy', ['owner' => $owner]) }}" onsubmit="return confirm('Delete this owner record?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="font-medium text-rose-700 hover:text-rose-900">Delete</button>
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
