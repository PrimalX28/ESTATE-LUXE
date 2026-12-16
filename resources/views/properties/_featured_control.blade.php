@php
    $featuredProperty = $featuredProperty ?? null;
    $currentUser = auth()->user();
    $canManageFeatured = $currentUser instanceof \App\Models\User
        && \App\Support\AdminDashboardAccess::hasActiveRole($currentUser, 'Admin');
    $featuredValue = $featuredProperty
        ? old('is_featured', $featuredProperty->is_featured)
        : old('is_featured', false);
@endphp

@if ($canManageFeatured)
    <div class="sm:col-span-2">
        <input type="hidden" name="is_featured" value="0">
        <label for="is_featured" class="flex cursor-pointer items-start justify-between gap-4 rounded-xl border border-[#E2E8F0] bg-white p-4 transition-colors hover:border-[#CBD5E1]">
            <span>
                <span class="block text-sm font-semibold text-[#0F172A]">Featured property</span>
                <span class="mt-1 block text-xs leading-relaxed text-[#64748B]">Show this property with a Featured badge on the public homepage.</span>
            </span>
            <input
                id="is_featured"
                name="is_featured"
                type="checkbox"
                value="1"
                class="mt-0.5 h-4 w-4 shrink-0 accent-[#0F172A] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#B49155] focus-visible:ring-offset-2"
                @checked(filter_var($featuredValue, FILTER_VALIDATE_BOOLEAN))
                aria-describedby="is_featured-error"
            >
        </label>
        <x-input-error id="is_featured-error" :messages="$errors->get('is_featured')" />
    </div>
@endif
