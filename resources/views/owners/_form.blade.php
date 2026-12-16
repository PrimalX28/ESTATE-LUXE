<div class="surface-card space-y-5 p-5 sm:p-6">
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
