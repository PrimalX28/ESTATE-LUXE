@if ($collapsible ?? false)
    <details
        class="group"
        @if ($errors->updatePassword->any() || session('status') === 'password-updated') open @endif
    >
        <summary class="flex cursor-pointer list-none items-start justify-between gap-4">
            <span>
                <span class="block text-lg font-medium text-slate-900">{{ __('Update Password') }}</span>
                <span class="mt-1 block text-sm text-slate-600">
                    {{ __('Ensure your account is using a long, random password to stay secure.') }}
                </span>
            </span>
            <svg aria-hidden="true" class="mt-1 h-5 w-5 shrink-0 text-slate-500 transition-transform group-open:rotate-180" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                <path d="m6 9 6 6 6-6" />
            </svg>
        </summary>
@else
    <section>
        <header>
            <h2 class="text-lg font-medium text-slate-900">
                {{ __('Update Password') }}
            </h2>

            <p class="mt-1 text-sm text-slate-600">
                {{ __('Ensure your account is using a long, random password to stay secure.') }}
            </p>
        </header>
@endif

    <form method="post" action="{{ route('password.update') }}" class="mt-6 space-y-6">
        @csrf
        @method('put')

        <div>
            <x-input-label for="update_password_current_password" :value="__('Current Password')" />
            <x-text-input id="update_password_current_password" name="current_password" type="password" class="mt-1 block w-full" autocomplete="current-password" />
            <x-input-error :messages="$errors->updatePassword->get('current_password')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="update_password_password" :value="__('New Password')" />
            <x-text-input id="update_password_password" name="password" type="password" class="mt-1 block w-full" autocomplete="new-password" />
            <x-input-error :messages="$errors->updatePassword->get('password')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="update_password_password_confirmation" :value="__('Confirm Password')" />
            <x-text-input id="update_password_password_confirmation" name="password_confirmation" type="password" class="mt-1 block w-full" autocomplete="new-password" />
            <x-input-error :messages="$errors->updatePassword->get('password_confirmation')" class="mt-2" />
        </div>

        <div class="flex items-center gap-4">
            <x-primary-button>{{ __('Save') }}</x-primary-button>

            @if (session('status') === 'password-updated')
                <p
                    role="status"
                    x-data="{ show: true }"
                    x-show="show"
                    x-transition
                    x-init="setTimeout(() => show = false, 5000)"
                    class="rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-2 text-sm font-medium text-slate-700"
                >{{ __('Saved.') }}</p>
            @endif
        </div>
    </form>

@if ($collapsible ?? false)
    </details>
@else
    </section>
@endif
