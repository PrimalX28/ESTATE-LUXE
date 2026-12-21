@extends(($roleDashboard ?? false) ? 'layouts.app' : 'layouts.public')

@section('title', 'My profile')

@section('content')
@php
    $collapseRoleSecurityFields = ($roleDashboard ?? false)
        && isset($activeRole)
        && in_array($activeRole->name, ['Agent', \App\Support\CustomerRole::NAME], true);
@endphp

<section class="mx-auto max-w-5xl px-4 py-10 sm:px-6 lg:px-8">
    <div class="mb-7">
        <p class="text-sm font-medium text-semantic-brand-text">Account settings</p>
        <h1 class="mt-1 text-2xl font-semibold tracking-tight text-slate-900">My profile</h1>
        <p class="mt-2 text-sm text-slate-500">View and update your personal information and security settings.</p>
    </div>

    @if (session('status') === 'profile-image-updated')
        <div role="status" class="mb-6 flex items-start gap-3 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
            <x-icon name="check-circle" class="mt-0.5 h-5 w-5 shrink-0" />
            <p>Profile image updated successfully.</p>
        </div>
    @elseif (session('status') === 'profile-image-removed')
        <div role="status" class="mb-6 flex items-start gap-3 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
            <x-icon name="check-circle" class="mt-0.5 h-5 w-5 shrink-0" />
            <p>Profile image removed successfully.</p>
        </div>
    @endif

    <div class="mb-6 surface-card p-5 sm:p-6">
        <div class="flex flex-wrap items-center gap-4" x-data="{ preview: null }">
            @php
                $profileMedia = $user->profileImage();
                $imageVersion = $profileMedia ? sha1($profileMedia->file_path) : null;
            @endphp

            @if ($profileMedia)
                <img
                    src="{{ route('profile.image', ['user' => $user]) }}?v={{ $imageVersion }}"
                    alt="{{ $user->name }}"
                    class="h-16 w-16 rounded-full object-cover ring-4 ring-slate-100"
                >
            @else
                <span class="flex h-16 w-16 items-center justify-center rounded-full bg-slate-100 text-xl font-semibold text-slate-800">
                    {{ strtoupper(substr($user->name ?: $user->email, 0, 1)) }}
                </span>
            @endif
            <div class="min-w-0 flex-1">
                <h2 class="truncate text-base font-semibold text-slate-900">{{ $user->name }}</h2>
                <p class="truncate text-sm text-slate-500">{{ $user->email }}</p>
                <form method="POST" action="{{ ($roleDashboard ?? false) ? route('role.profile.image.update', ['roleSlug' => $roleSlugs[$activeRole->id]]) : route('profile.image.update') }}" enctype="multipart/form-data" class="mt-3 flex flex-wrap items-center gap-2">
                    @csrf
                    <label class="btn-secondary cursor-pointer px-3">
                        <input type="file" name="image" accept="image/jpeg,image/png,image/webp" class="sr-only" @change="preview = URL.createObjectURL($event.target.files[0]); $el.closest('form').submit()">
                        Change photo
                    </label>
                    @if ($user->profileImage())
                        <button type="submit" form="delete-profile-image" class="text-sm font-medium text-rose-600 hover:text-rose-700">Remove</button>
                    @endif
                </form>
                <form id="delete-profile-image" method="POST" action="{{ ($roleDashboard ?? false) ? route('role.profile.image.delete', ['roleSlug' => $roleSlugs[$activeRole->id]]) : route('profile.image.delete') }}" class="hidden">
                    @csrf
                    @method('DELETE')
                </form>
                <x-input-error :messages="$errors->get('image')" class="mt-2" />
            </div>
            <span @class([
                'rounded-full px-2.5 py-1 text-xs font-medium',
                'bg-emerald-50 text-emerald-700' => $user->hasVerifiedEmail(),
                'bg-amber-50 text-amber-700' => !$user->hasVerifiedEmail(),
            ])>
                {{ $user->hasVerifiedEmail() ? 'Verified email' : 'Email not verified' }}
            </span>
        </div>
        @if ($user->roles->isNotEmpty())
            <div class="mt-4 flex flex-wrap gap-2 border-t border-slate-100 pt-4">
                @foreach ($user->roles as $role)
                    <span class="rounded-md bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-600">{{ \Illuminate\Support\Str::headline($role->name) }}</span>
                @endforeach
            </div>
        @endif
    </div>
    <div class="space-y-5">
        <section class="surface-card p-5 sm:p-6">
            @include('profile.partials.update-profile-information-form', ['user' => $user])
        </section>
        <section class="surface-card p-5 sm:p-6">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div>
                    <p class="text-sm font-semibold text-slate-900">Two-factor authentication</p>
                    <p class="mt-1 text-sm leading-6 text-slate-500">
                        {{ $user->two_factor_enabled ? 'Two-factor authentication is active on this account.' : 'Add an authenticator app for an extra sign-in step.' }}
                    </p>
                </div>
                <a href="{{ route(($roleDashboard ?? false) ? 'role.twofactor.setup' : 'twofactor.setup') }}" class="btn-secondary">
                    {{ $user->two_factor_enabled ? 'Manage 2FA' : 'Set up 2FA' }}
                </a>
            </div>
        </section>
        <section class="surface-card p-5 sm:p-6">
            @include('profile.partials.update-password-form', [
                'collapsible' => $collapseRoleSecurityFields,
            ])
        </section>
        @if (
            ($roleDashboard ?? false)
            && isset($activeRole)
            && in_array($activeRole->name, ['Agent', \App\Support\CustomerRole::NAME], true)
        )
            @if ($collapseRoleSecurityFields)
                <details
                    class="group surface-card overflow-hidden border border-amber-200"
                    @if ($errors->has('current_password') || $errors->has('confirmation')) open @endif
                >
                    <summary class="flex cursor-pointer list-none items-start justify-between gap-4 border-l-4 border-amber-400 bg-amber-50/60 p-5 sm:p-6">
                        <span>
                            <span class="block text-xs font-semibold uppercase tracking-wide text-amber-800">Account access</span>
                            <span class="mt-1 block text-lg font-semibold text-slate-900">Deactivate account</span>
                        </span>
                        <svg aria-hidden="true" class="mt-1 h-5 w-5 shrink-0 text-slate-500 transition-transform group-open:rotate-180" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                            <path d="m6 9 6 6 6-6" />
                        </svg>
                    </summary>
                    <div class="border-l-4 border-amber-400 bg-amber-50/60 p-5 pt-0 sm:p-6 sm:pt-0">
            @else
                <section class="surface-card overflow-hidden border border-amber-200">
                    <div class="border-l-4 border-amber-400 bg-amber-50/60 p-5 sm:p-6">
                        <p class="text-xs font-semibold uppercase tracking-wide text-amber-800">Account access</p>
                        <h2 class="mt-1 text-lg font-semibold text-slate-900">Deactivate account</h2>
            @endif
                    <p class="mt-2 text-sm leading-6 text-slate-700">
                        Deactivation disables access to your account but does not permanently delete it.
                        An Admin can reactivate your account.
                    </p>
                    @if ($activeRole->name === 'Agent')
                        <p class="mt-2 text-sm leading-6 text-slate-700">
                            All active property assignments will be released, and their records will be preserved as history.
                        </p>
                    @endif

                    <form
                        method="POST"
                        action="{{ route('role.profile.deactivation', ['roleSlug' => $roleSlugs[$activeRole->id]]) }}"
                        class="mt-5 space-y-4"
                    >
                        @csrf
                        @method('DELETE')

                        <div>
                            <x-input-label for="deactivation_current_password" :value="__('Current password')" required />
                            <x-text-input
                                id="deactivation_current_password"
                                name="current_password"
                                type="password"
                                class="mt-1 block w-full"
                                autocomplete="current-password"
                                required
                            />
                            <x-input-error :messages="$errors->get('current_password')" class="mt-2" />
                        </div>

                        <div>
                            <x-input-label for="deactivation_confirmation" value="Type DEACTIVATE to confirm" required />
                            <x-text-input
                                id="deactivation_confirmation"
                                name="confirmation"
                                type="text"
                                class="mt-1 block w-full sm:max-w-sm"
                                pattern="DEACTIVATE"
                                placeholder="DEACTIVATE"
                                autocomplete="off"
                                spellcheck="false"
                                required
                            />
                            <x-input-error :messages="$errors->get('confirmation')" class="mt-2" />
                        </div>

                        <x-danger-button>{{ __('Deactivate my account') }}</x-danger-button>
                    </form>
            @if ($collapseRoleSecurityFields)
                    </div>
                </details>
            @else
                    </div>
                </section>
            @endif
        @endif
    </div>
</section>
@endsection
