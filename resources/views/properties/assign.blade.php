
@extends('layouts.app')

@section('title', 'Assign Agent')
@section('description', 'Assign an agent to manage this property.')

@section('content')
<div class="mx-auto max-w-2xl space-y-5">

    <x-crud.page-heading
        title="Assign agent"
        description="Choose an agent to manage this property."
        :back-url="route('role.property-management', ['roleSlug' => 'admin'])"
        back-label="Back to properties"
    />

    <x-crud.panel>

        <div class="mb-5">
            <p class="text-xs font-medium uppercase tracking-wide text-slate-500">
                Property
            </p>
            <h3 class="mt-1 text-lg font-semibold text-slate-900">
                {{ $property->title }}
            </h3>
            <p class="mt-1 text-sm text-slate-500">
                {{ $property->property_code }}
            </p>
        </div>

        @if ($activeAssignment)
            <div class="mb-5 rounded-lg bg-indigo-50 p-4">
                <p class="text-sm font-medium text-indigo-900">
                    Currently assigned to
                </p>
                <p class="mt-1 text-sm text-indigo-700">
                    {{ $activeAssignment->agent->name }}
                </p>
            </div>
        @endif

        <form method="POST" action="{{ route('properties.assign.store', $property->id) }}">
            @csrf

            <div class="space-y-2">
                <label for="agent_id" class="field-label">
                    Select Agent <span class="text-rose-600">*</span>
                </label>

                <select
                    id="agent_id"
                    name="agent_id"
                    class="input-control"
                    required
                >
                    <option value="">Choose an agent</option>

                    @foreach ($agents as $agent)
                        <option
                            value="{{ $agent->id }}"
                            @selected(old('agent_id', $activeAssignment?->agent_id) == $agent->id)
                        >
                            {{ $agent->name }} ({{ $agent->email }})
                        </option>
                    @endforeach
                </select>

                <x-input-error :messages="$errors->get('agent_id')" />
            </div>

            <div class="mt-6 flex justify-end gap-3">
                <a href="{{ route('role.property-management', ['roleSlug' => 'admin']) }}" class="btn-secondary">
                    Cancel
                </a>

                <button type="submit" class="btn-primary">
                    Save Assignment
                </button>
            </div>
        </form>

        @if ($activeAssignment)
            <div class="mt-5 border-t border-slate-200 pt-5">
                <form
                    method="POST"
                    action="{{ route('properties.assign.destroy', $property->id) }}"
                    onsubmit="return confirm('Are you sure you want to unassign this agent?')"
                >
                    @csrf
                    @method('DELETE')

                    <button type="submit" class="text-sm font-medium text-rose-600 hover:text-rose-700">
                        Unassign current agent
                    </button>
                </form>
            </div>
        @endif

    </x-crud.panel>
</div>
@endsection
