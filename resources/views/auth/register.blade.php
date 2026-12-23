<x-guest-layout>
    <div class="mb-7">
        <p class="text-xs font-semibold uppercase tracking-[0.18em] text-semantic-brand-text">Join Estate Luxe</p>
        <h1 class="mt-2 text-3xl font-semibold tracking-tight text-semantic-text-primary">Create your account</h1>
        <p class="mt-2 text-sm leading-6 text-semantic-text-secondary">Save properties, manage inquiries, and stay connected.</p>
    </div>

    <div class="mb-6 flex items-start gap-3 rounded-xl border border-semantic-brand/20 bg-semantic-brand/5 px-4 py-3">
        <svg class="mt-0.5 h-5 w-5 shrink-0 text-semantic-brand-text" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 3a9 9 0 1 0 9 9 9 9 0 0 0-9-9Z"/>
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 11v5m0-8h.01"/>
        </svg>
        <div>
            <p class="text-sm font-semibold text-semantic-text-primary">Your privacy matters</p>
            <p class="mt-0.5 text-xs leading-5 text-semantic-text-secondary">Your details help us manage your account and property inquiries securely.</p>
        </div>
    </div>

    <form method="POST" action="{{ route('register') }}" data-recaptcha-action="register" class="space-y-4">
        @csrf
        <input type="hidden" name="recaptcha_token" value="">

        <div>
            <x-input-label for="name" :value="__('Name')" :required="true" />
            <x-text-input id="name" class="mt-2 h-12 w-full rounded-xl" type="text" name="name" :value="old('name')" autofocus autocomplete="name" placeholder="Your name" />
            <x-input-error :messages="$errors->get('name')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="email" :value="__('Email')" :required="true" />
            <x-text-input id="email" class="mt-2 h-12 w-full rounded-xl" type="email" name="email" :value="old('email')" autocomplete="username" placeholder="you@company.com" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="password" :value="__('Password')" :required="true" />
            <div x-data="{ showPassword: false }" class="relative mt-2">
                <x-text-input id="password" class="h-12 w-full rounded-xl pr-12" x-bind:type="showPassword ? 'text' : 'password'" name="password" autocomplete="new-password" placeholder="At least 8 characters" />
                <button
                    type="button"
                    @click="showPassword = !showPassword"
                    aria-label="Toggle password visibility"
                    title="Show or hide password"
                    class="absolute right-3 top-1/2 -translate-y-1/2 rounded p-1 text-semantic-text-muted transition hover:text-semantic-text-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-semantic-focus"
                >
                    <svg x-show="!showPassword" xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/>
                        <circle cx="12" cy="12" r="3"/>
                    </svg>
                    <svg x-show="showPassword" xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="m3 3 18 18"/>
                        <path d="M10.6 10.6a2 2 0 0 0 2.8 2.8"/>
                        <path d="M9.9 5.2A10.8 10.8 0 0 1 12 5c6.4 0 10 7 10 7a16 16 0 0 1-3.1 3.9"/>
                        <path d="M6.2 6.2C3.5 8 2 12 2 12s3.6 7 10 7c1.2 0 2.3-.2 3.3-.6"/>
                    </svg>
                </button>
            </div>
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="password_confirmation" :value="__('Confirm Password')" :required="true" />
            <div x-data="{ showPassword: false }" class="relative mt-2">
                <x-text-input id="password_confirmation" class="h-12 w-full rounded-xl pr-12" x-bind:type="showPassword ? 'text' : 'password'" name="password_confirmation" autocomplete="new-password" placeholder="Re-enter your password" />
                <button
                    type="button"
                    @click="showPassword = !showPassword"
                    aria-label="Toggle password visibility"
                    title="Show or hide password"
                    class="absolute right-3 top-1/2 -translate-y-1/2 rounded p-1 text-semantic-text-muted transition hover:text-semantic-text-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-semantic-focus"
                >
                    <svg x-show="!showPassword" xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/>
                        <circle cx="12" cy="12" r="3"/>
                    </svg>
                    <svg x-show="showPassword" xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="m3 3 18 18"/>
                        <path d="M10.6 10.6a2 2 0 0 0 2.8 2.8"/>
                        <path d="M9.9 5.2A10.8 10.8 0 0 1 12 5c6.4 0 10 7 10 7a16 16 0 0 1-3.1 3.9"/>
                        <path d="M6.2 6.2C3.5 8 2 12 2 12s3.6 7 10 7c1.2 0 2.3-.2 3.3-.6"/>
                    </svg>
                </button>
            </div>
            <x-input-error :messages="$errors->get('password_confirmation')" class="mt-2" />
        </div>

        <div class="pt-1">
            <label for="terms" class="flex cursor-pointer items-start gap-2 text-sm text-semantic-text-secondary">
                <input
                    id="terms"
                    type="checkbox"
                    name="terms"
                    value="1"
                    @checked(old('terms'))
                    class="mt-0.5 h-4 w-4 shrink-0 rounded border-semantic-border text-semantic-brand focus:ring-semantic-focus"
                >
                <span>
                    I agree to the
                    <span class="font-semibold text-semantic-brand-text">Terms and Conditions</span>.
                    <span class="text-rose-600" aria-hidden="true">*</span>
                    <span class="sr-only">Required</span>
                </span>
            </label>
            <x-input-error :messages="$errors->get('terms')" class="mt-2" />
        </div>

        @if (config('services.recaptcha.site_key'))
            <div role="note" class="flex items-start gap-3 rounded-xl border border-semantic-border bg-semantic-surface-muted/60 px-3.5 py-3">
                <svg class="mt-0.5 h-5 w-5 shrink-0 text-semantic-brand-text" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 3 5 6v5c0 4.5 2.9 8.2 7 10 4.1-1.8 7-5.5 7-10V6l-7-3Z"/>
                    <path stroke-linecap="round" stroke-linejoin="round" d="m9 12 2 2 4-4"/>
                </svg>
                <span class="text-xs leading-5 text-semantic-text-secondary">Protected by Google reCAPTCHA to help keep your account secure.</span>
            </div>
        @endif

        <x-primary-button class="btn-warm-primary min-h-12 w-full rounded-xl text-sm font-semibold">
            {{ __('Create account') }}
        </x-primary-button>
        <x-input-error :messages="$errors->get('recaptcha_token')" class="mt-3" />
    </form>

    <x-auth-social-links verb="sign up" />

    <p class="mt-6 border-t border-semantic-border pt-5 text-center text-sm text-semantic-text-secondary">
        Already have an account?
        <a href="{{ route('login') }}" class="font-semibold text-semantic-brand-text transition hover:text-semantic-text-primary">{{ __('Sign in') }}</a>
    </p>
</x-guest-layout>
