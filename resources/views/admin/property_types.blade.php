@extends('layouts.app')

@section('title', 'Property Types')

@section('content')
  <main class="mx-auto max-w-7xl space-y-5 px-4 py-5 sm:px-6 lg:px-8">
    @if ($errors->any())
      <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">
        <p class="font-semibold">Please review the property type details.</p>
        <ul class="mt-1 list-inside list-disc">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
      </div>
    @endif

    <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6" aria-labelledby="type-page-title">
      <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
          <p class="text-xs font-semibold uppercase tracking-[0.16em] text-amber-700">Property setup</p>
          <h1 id="type-page-title" class="mt-1 text-2xl font-bold text-slate-900">Manage Property Types</h1>
          <p class="mt-1 text-sm text-slate-600">Manage the property types available within each category.</p>
        </div>
        <a href="{{ route('role.property-management', ['roleSlug' => 'admin']) }}" class="inline-flex min-h-10 items-center rounded-lg border border-slate-300 px-4 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">Back to Properties</a>
      </div>
    </section>

    <details class="group rounded-2xl border border-slate-200 bg-white shadow-sm">
      <summary class="flex cursor-pointer list-none items-center justify-between gap-3 px-5 py-4 [&::-webkit-details-marker]:hidden sm:px-6">
        <span><span class="block text-sm font-semibold text-slate-900">Add a property type</span><span class="mt-0.5 block text-xs text-slate-500">Choose an active category for the new type.</span></span>
        <span class="inline-flex h-9 w-9 items-center justify-center rounded-lg bg-slate-900 text-xl leading-none text-white transition group-open:rotate-45" aria-hidden="true">+</span>
      </summary>
      <form method="POST" action="{{ route('property-types.store') }}" class="grid gap-3 border-t border-slate-200 p-5 sm:grid-cols-[minmax(180px,0.8fr)_minmax(180px,0.9fr)_minmax(220px,1.5fr)_auto] sm:items-end sm:px-6">
        @csrf
        <div>
          <label for="new-type-category" class="mb-1 block text-xs font-semibold text-slate-700">Category</label>
          <select id="new-type-category" name="property_type_category_id" required class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 outline-none focus:border-amber-500 focus:ring-2 focus:ring-amber-100">
            <option value="">Select category</option>
            @foreach ($activeCategories as $category)<option value="{{ $category->id }}" @selected((string) old('property_type_category_id') === (string) $category->id)>{{ $category->name }}</option>@endforeach
          </select>
        </div>
        <div><label for="new-type-name" class="mb-1 block text-xs font-semibold text-slate-700">Type name</label><input id="new-type-name" name="property_type_name" value="{{ old('property_type_name') }}" maxlength="100" required class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm text-slate-900 outline-none focus:border-amber-500 focus:ring-2 focus:ring-amber-100" placeholder="e.g. Apartment"></div>
        <div><label for="new-type-description" class="mb-1 block text-xs font-semibold text-slate-700">Description <span class="font-normal text-slate-500">(optional)</span></label><input id="new-type-description" name="property_type_description" value="{{ old('property_type_description') }}" maxlength="5000" class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm text-slate-900 outline-none focus:border-amber-500 focus:ring-2 focus:ring-amber-100" placeholder="Short description"></div>
        <button type="submit" class="min-h-10 rounded-lg bg-slate-900 px-4 text-sm font-semibold text-white transition hover:bg-slate-800">Create Type</button>
      </form>
    </details>

    @php
      $activeCount = $types->where('is_active', true)->count();
      $inactiveCount = $types->count() - $activeCount;
    @endphp
    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm" aria-labelledby="type-list-title">
      <div class="grid gap-4 border-b border-slate-200 px-5 py-4 sm:grid-cols-[minmax(220px,1fr)_minmax(280px,360px)] sm:items-center sm:px-6">
        <div class="min-w-0">
          <h2 id="type-list-title" class="flex items-center gap-2 text-lg font-semibold text-slate-900">Property Types <span id="typeVisibleCount" class="inline-flex min-w-7 items-center justify-center rounded-full bg-slate-100 px-2 py-0.5 text-xs font-semibold tabular-nums text-slate-600">{{ $types->count() }}</span></h2>
          <p class="mt-0.5 whitespace-nowrap text-xs text-slate-500">{{ $activeCount }} active · {{ $inactiveCount }} inactive</p>
        </div>
        <label class="relative block w-full">
          <span class="sr-only">Search property types</span>
          <svg class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path stroke-linecap="round" d="m16 16 4 4"/></svg>
          <input id="typeSearch" type="search" class="w-full rounded-lg border border-slate-300 py-2.5 pl-9 pr-3 text-sm text-slate-900 outline-none placeholder:text-slate-400 focus:border-amber-500 focus:ring-2 focus:ring-amber-100" placeholder="Search types or categories">
        </label>
      </div>

      <div class="flex flex-wrap gap-2 border-b border-slate-200 px-5 py-3 sm:px-6" role="group" aria-label="Filter property types by status">
        <button type="button" data-type-filter="all" aria-pressed="true" class="type-filter rounded-full bg-slate-900 px-3 py-1.5 text-xs font-semibold text-white hover:bg-slate-800">All <span>{{ $types->count() }}</span></button>
        <button type="button" data-type-filter="active" aria-pressed="false" class="type-filter rounded-full border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-600">Active <span>{{ $activeCount }}</span></button>
        <button type="button" data-type-filter="inactive" aria-pressed="false" class="type-filter rounded-full border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-600">Inactive <span>{{ $inactiveCount }}</span></button>
      </div>

      <div class="overflow-x-auto">
        <table class="w-full min-w-[760px] text-left">
          <thead class="bg-slate-50 text-[11px] font-semibold uppercase tracking-wider text-slate-500"><tr><th scope="col" class="px-5 py-3 sm:px-6">Type</th><th scope="col" class="px-4 py-3">Category</th><th scope="col" class="px-4 py-3">Description</th><th scope="col" class="px-4 py-3">Properties</th><th scope="col" class="px-4 py-3">Status</th><th scope="col" class="px-5 py-3 text-right sm:px-6">Action</th></tr></thead>
          <tbody class="divide-y divide-slate-100">
            @forelse ($types as $type)
              <tr class="type-row align-middle" data-name="{{ strtolower($type->name) }}" data-category="{{ strtolower($type->category?->name ?? '') }}" data-description="{{ strtolower($type->description ?? '') }}" data-status="{{ $type->is_active ? 'active' : 'inactive' }}">
                <td class="px-5 py-3.5 sm:px-6"><span class="font-semibold text-slate-900">{{ $type->name }}</span></td>
                <td class="px-4 py-3.5"><span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-700">{{ $type->category?->name ?? 'Unknown category' }}</span></td>
                <td class="max-w-xs px-4 py-3.5 text-sm text-slate-600">@if ($type->description)<span class="block truncate" title="{{ $type->description }}">{{ $type->description }}</span>@else<span class="text-slate-400">No description</span>@endif</td>
                <td class="px-4 py-3.5"><span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-600">{{ $type->properties_count }} {{ \Illuminate\Support\Str::plural('property', $type->properties_count) }}</span></td>
                <td class="px-4 py-3.5"><span @class(['inline-flex rounded-full px-2.5 py-1 text-xs font-semibold', 'bg-emerald-50 text-emerald-700' => $type->is_active, 'bg-slate-100 text-slate-600' => ! $type->is_active])>{{ $type->is_active ? 'Active' : 'Inactive' }}</span></td>
                <td class="px-5 py-3.5 sm:px-6">
                  <div class="flex items-center justify-end gap-2">
                    <button type="button" class="type-edit-toggle inline-flex h-9 w-9 items-center justify-center rounded-lg border border-slate-300 text-slate-600 transition hover:bg-slate-50 hover:text-slate-900" aria-label="Edit {{ $type->name }}" title="Edit type" aria-expanded="false" aria-controls="type-edit-{{ $type->id }}">
                      <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m15.5 5.5 3 3M4 20l4.2-.8L19 7.4a2.12 2.12 0 0 0-3-3L5.2 15.2 4 20Z"/></svg>
                    </button>
                    @if ($type->is_active)
                      <form method="POST" action="{{ route('role.property-types.toggle', ['roleSlug' => 'admin', 'typeId' => $type->id]) }}" data-confirm="Deactivate the {{ $type->name }} type? Existing properties will keep this type, but it will no longer be available for new records.">
                        @csrf
                        @method('PATCH')
                        <button type="submit" aria-label="Deactivate {{ $type->name }}" title="Deactivate type" class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-red-200 text-red-600 transition hover:bg-red-50 hover:text-red-700">
                          <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4 7h16M10 11v6m4-6v6M5.5 7l.7 13h11.6l.7-13M9 7V4h6v3"/></svg>
                        </button>
                      </form>
                    @else
                      <button type="button" disabled aria-label="{{ $type->name }} is inactive" title="Type is inactive" class="inline-flex h-9 w-9 cursor-not-allowed items-center justify-center rounded-lg border border-slate-200 text-slate-300">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4 7h16M10 11v6m4-6v6M5.5 7l.7 13h11.6l.7-13M9 7V4h6v3"/></svg>
                      </button>
                    @endif
                  </div>
                </td>
              </tr>
              <tr id="type-edit-{{ $type->id }}" class="type-edit-row hidden bg-slate-50/70" data-parent-name="{{ strtolower($type->name) }}" data-parent-category="{{ strtolower($type->category?->name ?? '') }}" data-parent-description="{{ strtolower($type->description ?? '') }}" data-parent-status="{{ $type->is_active ? 'active' : 'inactive' }}">
                <td colspan="6" class="px-5 py-4 sm:px-6">
                  <div class="flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
                    <form method="POST" action="{{ route('role.property-types.update', ['roleSlug' => 'admin', 'typeId' => $type->id]) }}" class="grid flex-1 gap-3 md:grid-cols-3">
                      @csrf
                      @method('PUT')
                      <div><label for="type-category-{{ $type->id }}" class="mb-1 block text-xs font-semibold text-slate-600">Category</label><select id="type-category-{{ $type->id }}" name="property_category_id" required class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 outline-none focus:border-amber-500 focus:ring-2 focus:ring-amber-100">@foreach ($categories as $category)<option value="{{ $category->id }}" @selected((int) $type->property_category_id === (int) $category->id)>{{ $category->name }}{{ $category->is_active ? '' : ' (Inactive)' }}</option>@endforeach</select></div>
                      <div><label for="type-name-{{ $type->id }}" class="mb-1 block text-xs font-semibold text-slate-600">Type name</label><input id="type-name-{{ $type->id }}" name="name" value="{{ $type->name }}" maxlength="100" required class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 outline-none focus:border-amber-500 focus:ring-2 focus:ring-amber-100"></div>
                      <div><label for="type-description-{{ $type->id }}" class="mb-1 block text-xs font-semibold text-slate-600">Description <span class="font-normal">(optional)</span></label><input id="type-description-{{ $type->id }}" name="description" value="{{ $type->description }}" maxlength="5000" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 outline-none focus:border-amber-500 focus:ring-2 focus:ring-amber-100" placeholder="No description"></div>
                      <div class="flex gap-2 md:col-span-3"><button type="submit" class="rounded-lg bg-slate-900 px-4 py-2 text-xs font-semibold text-white hover:bg-slate-800">Save Changes</button><button type="button" class="type-edit-toggle rounded-lg px-3 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-200" aria-expanded="true" aria-controls="type-edit-{{ $type->id }}">Cancel</button></div>
                    </form>
                    @unless ($type->is_active)
                      <form method="POST" action="{{ route('role.property-types.toggle', ['roleSlug' => 'admin', 'typeId' => $type->id]) }}" data-confirm="Activate the {{ $type->name }} type? It will become available for new property records.">
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="rounded-lg px-2 py-2 text-xs font-semibold text-emerald-700 hover:bg-emerald-50">Activate type</button>
                      </form>
                    @endunless
                  </div>
                </td>
              </tr>
            @empty
              <tr><td colspan="6" class="px-6 py-12 text-center"><p class="text-sm font-semibold text-slate-900">No property types yet</p><p class="mt-1 text-sm text-slate-600">Use “Add a property type” above to create the first one.</p></td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
      <p id="typeNoResults" class="hidden px-6 py-10 text-center text-sm text-slate-500">No property types match these filters.</p>
    </section>
  </main>

  <script>
    (() => {
      const search = document.getElementById('typeSearch');
      const filterButtons = Array.from(document.querySelectorAll('.type-filter'));
      const rows = Array.from(document.querySelectorAll('.type-row'));
      const empty = document.getElementById('typeNoResults');
      const visibleCount = document.getElementById('typeVisibleCount');
      let activeFilter = 'all';

      const updateRows = () => {
        const query = (search?.value || '').trim().toLowerCase();
        let count = 0;
        rows.forEach((row) => {
          const searchable = `${row.dataset.name || ''} ${row.dataset.category || ''} ${row.dataset.description || ''}`;
          const visible = searchable.includes(query) && (activeFilter === 'all' || row.dataset.status === activeFilter);
          row.classList.toggle('hidden', !visible);
          const editRow = document.getElementById(row.querySelector('.type-edit-toggle')?.getAttribute('aria-controls'));
          if (editRow && !visible) editRow.classList.add('hidden');
          if (visible) count += 1;
        });
        if (visibleCount) visibleCount.textContent = String(count);
        if (empty) empty.classList.toggle('hidden', count > 0 || rows.length === 0);
      };

      search?.addEventListener('input', updateRows);
      filterButtons.forEach((button) => button.addEventListener('click', () => {
        activeFilter = button.dataset.typeFilter || 'all';
        filterButtons.forEach((item) => {
          const selected = item === button;
          item.setAttribute('aria-pressed', selected ? 'true' : 'false');
          item.classList.toggle('bg-slate-900', selected);
          item.classList.toggle('text-white', selected);
          item.classList.toggle('border', !selected);
          item.classList.toggle('border-slate-200', !selected);
          item.classList.toggle('text-slate-600', !selected);
          item.classList.toggle('hover:bg-slate-800', selected);
          item.classList.toggle('hover:bg-slate-50', !selected);
        });
        updateRows();
      }));
      document.querySelectorAll('.type-edit-toggle').forEach((button) => button.addEventListener('click', () => {
        const editRow = document.getElementById(button.getAttribute('aria-controls'));
        if (!editRow) return;
        const willOpen = editRow.classList.contains('hidden');
        editRow.classList.toggle('hidden', !willOpen);
        document.querySelectorAll(`[aria-controls="${editRow.id}"]`).forEach((control) => control.setAttribute('aria-expanded', willOpen ? 'true' : 'false'));
      }));
      document.querySelectorAll('form[data-confirm]').forEach((form) => form.addEventListener('submit', (event) => {
        if (!window.confirm(form.dataset.confirm || 'Continue with this change?')) event.preventDefault();
      }));
    })();
  </script>
@endsection
