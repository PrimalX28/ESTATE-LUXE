@php
    $ownerProfileImage = $owner?->profileImage();
@endphp

<div class="surface-card space-y-5 p-5 sm:p-6">
    <div>
        <p class="field-label">Owner profile image</p>
        <div class="flex flex-col gap-4 rounded-xl border border-dashed border-slate-300 bg-slate-50/70 p-4 sm:flex-row sm:items-center">
            <div class="flex h-24 w-24 shrink-0 items-center justify-center overflow-hidden rounded-xl border border-slate-200 bg-white text-slate-400">
                @if ($ownerProfileImage)
                    <img
                        id="owner-profile-image-preview"
                        src="{{ route('role.owners.image', ['roleSlug' => request()->route('roleSlug'), 'owner' => $owner]) }}"
                        alt="{{ $owner->name }} profile"
                        class="h-full w-full object-cover"
                    >
                @else
                    <img id="owner-profile-image-preview" alt="Owner profile preview" class="hidden h-full w-full object-cover">
                    <span id="owner-profile-image-placeholder" aria-hidden="true">
                        <x-icon name="user-round" class="h-8 w-8" />
                    </span>
                @endif
                @if ($ownerProfileImage)
                    <span id="owner-profile-image-placeholder" class="hidden" aria-hidden="true">
                        <x-icon name="user-round" class="h-8 w-8" />
                    </span>
                @endif
            </div>
            <div class="min-w-0">
                <label for="image" class="btn-secondary cursor-pointer">Choose image</label>
                <input
                    id="image"
                    name="image"
                    type="file"
                    accept="image/jpeg,image/png,image/webp"
                    class="sr-only"
                    aria-describedby="owner-profile-image-help"
                >
                <p id="owner-profile-image-help" class="mt-2 text-sm text-slate-500">
                    JPG, PNG, or WebP. Maximum file size: 5 MB.
                </p>
                <x-input-error :messages="$errors->get('image')" class="mt-2" />
            </div>
        </div>
    </div>

    <div>
        <label for="name" class="field-label">Owner name <span class="text-rose-600">*</span></label>
        <input id="name" name="name" type="text" value="{{ old('name', $owner?->name) }}" maxlength="255" required class="input-control" autocomplete="name">
        <x-input-error :messages="$errors->get('name')" />
    </div>

    <div>
        <label for="phone" class="field-label">Phone</label>
        <input id="phone" name="phone" type="tel" value="{{ old('phone', $owner?->phone) }}" maxlength="20" class="input-control" autocomplete="tel">
        <x-input-error :messages="$errors->get('phone')" />
    </div>

    <div>
        <label for="email" class="field-label">Email</label>
        <input id="email" name="email" type="email" value="{{ old('email', $owner?->email) }}" maxlength="255" class="input-control" autocomplete="email">
        <x-input-error :messages="$errors->get('email')" />
    </div>
</div>

@section('scripts')
    <script>
        (() => {
            const input = document.getElementById('image');
            const preview = document.getElementById('owner-profile-image-preview');
            const placeholder = document.getElementById('owner-profile-image-placeholder');

            if (!(input instanceof HTMLInputElement) || !(preview instanceof HTMLImageElement)) {
                return;
            }

            let previewUrl = null;
            input.addEventListener('change', () => {
                const file = input.files?.[0];

                if (!file || !file.type.startsWith('image/')) {
                    return;
                }

                if (previewUrl) {
                    URL.revokeObjectURL(previewUrl);
                }

                previewUrl = URL.createObjectURL(file);
                preview.src = previewUrl;
                preview.classList.remove('hidden');
                placeholder?.classList.add('hidden');
            });
        })();
    </script>
@endsection
