<x-guest-layout>
    <div class="mb-7">
        <p class="text-xs font-semibold uppercase tracking-[0.16em] text-indigo-600">Workspace access</p>
        <h1 class="mt-2 text-2xl font-semibold tracking-tight text-slate-900">Choose your role</h1>
        <p class="mt-2 text-sm leading-6 text-slate-500">
            Your previous workspace selection is no longer available. Choose a role assigned to your account to continue.
        </p>
    </div>

    @if ($availableRoles->isEmpty())
        <div role="status" class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
            No application roles are assigned to your account. Contact an administrator for access.
        </div>
        <a href="{{ route('home') }}" class="mt-6 inline-flex text-sm font-medium text-indigo-600 hover:text-indigo-700">
            Return to the home page
        </a>
    @else
        <form method="POST" action="{{ route('active-role.update') }}">
            @csrf

            <div class="mb-6">
                <x-input-label for="role_id" :value="__('Assigned role')" :required="true" />
                <select
                    id="role_id"
                    name="role_id"
                    required
                    class="mt-1 block w-full rounded-md border-slate-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                >
                    <option value="" disabled @selected(! session()->has('active_role_id'))>
                        Select an assigned role
                    </option>
                    @foreach ($availableRoles as $role)
                        <option
                            value="{{ $role->id }}"
                            @selected((int) session('active_role_id') === (int) $role->id)
                        >
                            {{ \Illuminate\Support\Str::headline($role->name) }}
                        </option>
                    @endforeach
                </select>
                <x-input-error :messages="$errors->get('role_id')" class="mt-2" />
            </div>

            <button
                type="submit"
                class="inline-flex w-full items-center justify-center rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2"
            >
                Continue to workspace
            </button>
        </form>
    @endif
</x-guest-layout>
