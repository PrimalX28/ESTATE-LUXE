<section>
    <header>
        <h2 class="text-lg font-medium text-slate-900">
            {{ __('Profile Information') }}
        </h2>

        <p class="mt-1 text-sm text-slate-600">
            {{ __("Update your account's profile information and email address.") }}
        </p>
    </header>

    <form id="send-verification" method="post" action="{{ route('verification.send') }}">
        @csrf
    </form>

    <form method="post" action="{{ ($roleDashboard ?? false) ? route('role.profile.update', ['roleSlug' => $roleSlugs[$activeRole->id]]) : route('profile.update') }}" class="mt-6 space-y-6">
        @csrf
        @method('patch')

        <div>
            <x-input-label for="name" :value="__('Name')" />
            <x-text-input id="name" name="name" type="text" class="mt-1 block w-full" :value="old('name', $user->name)" required autofocus autocomplete="name" />
            <x-input-error class="mt-2" :messages="$errors->get('name')" />
        </div>

        <div>
            <x-input-label for="email" :value="__('Email')" />
            <x-text-input id="email" name="email" type="email" class="mt-1 block w-full" :value="old('email', $user->email)" required autocomplete="username" />
            <x-input-error class="mt-2" :messages="$errors->get('email')" />

            @if ($user instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && ! $user->hasVerifiedEmail())
                <div>
                    <p class="text-sm mt-2 text-slate-700">
                        {{ __('Your email address is unverified.') }}

                        <button form="send-verification" class="underline text-sm text-slate-600 hover:text-slate-900 rounded-md focus:outline-none focus:ring-2 focus:ring-semantic-focus focus:ring-offset-2 focus:ring-offset-semantic-surface">
                            {{ __('Click here to re-send the verification email.') }}
                        </button>
                    </p>

                </div>
            @endif
        </div>

        @if (($roleDashboard ?? false) && isset($activeRole) && $activeRole->name === 'Agent')
            <div>
                <x-input-label for="phone" :value="__('Phone number')" />
                <x-text-input
                    id="phone"
                    name="phone"
                    type="tel"
                    class="mt-1 block w-full"
                    :value="old('phone', $user->phone)"
                    autocomplete="tel"
                    maxlength="20"
                />
                <x-input-error class="mt-2" :messages="$errors->get('phone')" />
            </div>
        @endif

        <div class="flex items-center gap-4">
            <button
                type="submit"
                class="inline-flex min-h-[2.5rem] items-center justify-center gap-2 rounded-lg border border-[#D8C6A0] bg-[#FBF8F1] px-4 py-2 text-sm font-medium text-[#8A6A32] shadow-sm transition hover:bg-[#F4EBD8] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#C6A15B] focus-visible:ring-offset-2 focus-visible:ring-offset-semantic-surface disabled:pointer-events-none disabled:opacity-50"
            >
                {{ __('Save') }}
            </button>

        </div>
    </form>
</section>
