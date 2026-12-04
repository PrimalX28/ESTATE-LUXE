@extends('layouts.app')

@section('title', 'User details')
@section('description', 'Review this account and its effective access.')

@section('content')
<div class="mb-5 flex flex-wrap items-center justify-between gap-3">
    <a href="{{ route('role.users.index') }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-slate-500 hover:text-slate-800">
        <x-icon name="arrow-left" class="h-4 w-4" /> Back to users
    </a>

    <div class="flex flex-wrap gap-2">
        @can('update', $user)
            <a href="{{ route('role.users.edit', ['user' => $user]) }}" class="btn-secondary">
                <x-icon name="pencil" class="h-4 w-4" /> Edit user
            </a>
        @endcan
    </div>
</div>


<div class="grid gap-5 lg:grid-cols-[minmax(0,1.1fr)_minmax(18rem,0.9fr)]">
    <section class="surface-card p-5 sm:p-6" aria-labelledby="user-profile-heading">
        <div class="flex items-center gap-4 border-b border-slate-100 pb-5">
            <span class="flex h-14 w-14 items-center justify-center rounded-full bg-indigo-50 text-lg font-semibold text-indigo-700">{{ strtoupper(substr($user->name ?: $user->email, 0, 1)) }}</span>
            <div class="min-w-0">
                <h2 id="user-profile-heading" class="truncate text-lg font-semibold text-slate-900">{{ $user->name }}</h2>
                <p class="truncate text-sm text-slate-500">{{ $user->email }}</p>
            </div>
        </div>
        <dl class="grid gap-x-6 gap-y-5 pt-5 sm:grid-cols-2">
            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-400">Email status</dt>
                <dd class="mt-1.5 text-sm font-medium text-slate-700">
                    @if ($user->email_verified_at)
                        <span class="inline-flex items-center gap-1.5 text-emerald-700"><x-icon name="check-circle" class="h-4 w-4" /> Verified</span>
                    @else
                        <span class="inline-flex items-center gap-1.5 text-amber-700"><x-icon name="clock-3" class="h-4 w-4" /> Pending verification</span>
                    @endif
                </dd>
            </div>
            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-400">Member since</dt>
                <dd class="mt-1.5 text-sm text-slate-700">{{ $user->created_at?->format('F j, Y') }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-400">Last updated</dt>
                <dd class="mt-1.5 text-sm text-slate-700">{{ $user->updated_at?->diffForHumans() }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-400">Created by</dt>
                <dd class="mt-1.5 text-sm text-slate-700">
                    {{ $user->createdBy?->name ?? 'System / Self registration' }}
                </dd>
            </div>
        </dl>

        <div class="mt-5 border-t border-slate-100 pt-5">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h3 class="text-sm font-semibold text-slate-900">Account status</h3>
                    <p class="mt-1 text-sm text-slate-500">
                        {{ $user->is_active ? 'This account can access the workspace.' : 'This account is currently deactivated.' }}
                    </p>
                </div>

                @if ($user->is_active)
                    <span class="inline-flex items-center gap-1.5 text-xs font-medium text-emerald-700">
                        <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                        Active
                    </span>
                @else
                    <span class="inline-flex items-center gap-1.5 text-xs font-medium text-slate-500">
                        <span class="h-1.5 w-1.5 rounded-full bg-slate-400"></span>
                        Inactive
                    </span>
                @endif
            </div>

            @can($user->is_active ? 'deactivate' : 'activate', $user)
                <form
                    method="POST"
                    action="{{ route($user->is_active ? 'role.users.deactivate' : 'role.users.activate', ['user' => $user]) }}"
                    class="mt-4 space-y-3"
                    onsubmit="return confirm('Are you sure you want to {{ $user->is_active ? 'deactivate' : 'activate' }} this account?')"
                >
                    @csrf

                    <div>
                        <label for="status-reason" class="field-label">Reason (optional)</label>
                        <textarea
                            id="status-reason"
                            name="reason"
                            rows="2"
                            maxlength="1000"
                            class="input-control"
                            placeholder="Enter a reason for this status change..."
                        ></textarea>
                    </div>

                    <button type="submit" class="{{ $user->is_active ? 'btn-secondary' : 'btn-primary' }}">
                        <x-icon :name="$user->is_active ? 'user-x' : 'user-check'" class="h-4 w-4" />
                        {{ $user->is_active ? 'Deactivate account' : 'Activate account' }}
                    </button>
                </form>
            @endcan
        </div>

        <div class="mt-6 border-t border-slate-100 pt-5">
            <h3 class="text-sm font-semibold text-slate-900">Assigned roles</h3>
            @if ($user->roles->isNotEmpty())
                <div class="mt-3 flex flex-wrap gap-2">
                    @foreach ($user->roles as $role)
                        <span class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 px-3 py-1.5 text-sm text-slate-700"><x-icon name="shield" class="h-4 w-4 text-slate-400" /> {{ \Illuminate\Support\Str::headline($role->name) }}</span>
                    @endforeach
                </div>
            @else
                <p class="mt-2 text-sm text-slate-500">No roles assigned.</p>
            @endif
        </div>
    </section>

    <section class="surface-card p-5 sm:p-6" aria-labelledby="effective-permissions-heading">
        <div class="flex items-start justify-between gap-3">
            <div>
                <h2 id="effective-permissions-heading" class="text-sm font-semibold text-slate-900">Effective permissions</h2>
                <p class="mt-1 text-sm text-slate-500">Permissions inherited from assigned roles and direct grants.</p>
            </div>
            <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-600">{{ $user->getAllPermissions()->count() }}</span>
        </div>
        @php($permissions = $user->getAllPermissions()->sortBy('name'))
        @if ($permissions->isNotEmpty())
            <ul class="mt-4 max-h-[28rem] space-y-2 overflow-y-auto">
                @foreach ($permissions as $permission)
                    <li class="flex items-start gap-2.5 rounded-lg bg-slate-50 px-3 py-2.5">
                        <x-icon name="check" class="mt-0.5 h-4 w-4 shrink-0 text-emerald-600" />
                        <span class="min-w-0">
                            <span class="block break-words text-sm font-medium text-slate-700">{{ $permission->name }}</span>
                            @php($inheritedRoles = $user->roles->filter(fn ($role) => $role->permissions->contains('id', $permission->id))->pluck('name'))
                            @if ($inheritedRoles->isNotEmpty())
                                <span class="mt-0.5 block text-xs text-slate-500">Via {{ $inheritedRoles->map(fn ($role) => \Illuminate\Support\Str::headline($role))->join(', ') }}</span>
                            @else
                                <span class="mt-0.5 block text-xs text-slate-500">Direct assignment</span>
                            @endif
                        </span>
                    </li>
                @endforeach
            </ul>
        @else
            <div class="mt-5 rounded-lg border border-dashed border-slate-200 px-4 py-8 text-center">
                <p class="text-sm font-medium text-slate-700">No effective permissions</p>
                <p class="mt-1 text-xs text-slate-500">Assign a role to grant this user access.</p>
            </div>
        @endif
    </section>
</div>

<section class="surface-card mt-5 p-5 sm:p-6" aria-labelledby="status-history-heading">
    <div class="flex items-center justify-between gap-3">
        <div>
            <h2 id="status-history-heading" class="text-sm font-semibold text-slate-900">
                Account status history
            </h2>
            <p class="mt-1 text-sm text-slate-500">
                Recorded activation and deactivation changes.
            </p>
        </div>
        <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-600">
            {{ $user->statusHistory->count() }}
        </span>
    </div>

    @if ($user->statusHistory->isNotEmpty())
        <div class="mt-4 overflow-x-auto">
            <table class="w-full min-w-[36rem] text-left">
                <thead>
                    <tr class="border-b border-slate-100 text-xs text-slate-500">
                        <th class="py-3 pr-4 font-medium">Change</th>
                        <th class="py-3 pr-4 font-medium">Changed by</th>
                        <th class="py-3 pr-4 font-medium">Reason</th>
                        <th class="py-3 font-medium">Date</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($user->statusHistory as $history)
                        <tr>
                            <td class="py-3 pr-4 text-sm">
                                <span class="{{ $history->new_status ? 'text-emerald-700' : 'text-slate-600' }} font-medium">
                                    {{ $history->new_status ? 'Activated' : 'Deactivated' }}
                                </span>
                            </td>
                            <td class="py-3 pr-4 text-sm text-slate-600">
                                {{ $history->changedBy?->name ?? 'System' }}
                            </td>
                            <td class="py-3 pr-4 text-sm text-slate-500">
                                {{ $history->reason ?: '—' }}
                            </td>
                            <td class="whitespace-nowrap py-3 text-sm text-slate-500">
                                {{ $history->created_at?->format('M j, Y H:i') }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @else
        <p class="mt-4 rounded-lg border border-dashed border-slate-200 px-4 py-6 text-center text-sm text-slate-500">
            No account status changes recorded yet.
        </p>
    @endif
</section>

@endsection
