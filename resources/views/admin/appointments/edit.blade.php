@extends('layouts.app')

@section('title', 'Edit Appointment')
@section('description', 'Update or reschedule an existing appointment.')

@push('head')
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        .appointment-management { font-family: "Plus Jakarta Sans", sans-serif; }
    </style>
@endpush

@section('content')
    @php
        $inquiry = $appointment->inquiry;
        $customer = $inquiry?->customer;
        $property = $inquiry?->propertyListing?->property;
        $assignment = $appointment->activeAssignment;
        $statusClasses = match (strtolower($appointment->status)) {
            'pending' => 'border-amber-200 bg-amber-50 text-amber-700',
            'confirmed' => 'border-blue-200 bg-blue-50 text-blue-700',
            'completed' => 'border-emerald-200 bg-emerald-50 text-emerald-700',
            'cancelled' => 'border-rose-200 bg-rose-50 text-rose-700',
            'rescheduled' => 'border-purple-200 bg-purple-50 text-purple-700',
            default => 'border-slate-200 bg-slate-50 text-slate-700',
        };
    @endphp

    <div class="appointment-management space-y-6 text-[#0F172A]">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Appointment #{{ $appointment->id }}</p>
                <h2 class="mt-1 text-2xl font-bold tracking-tight text-[#0F172A]">Edit Appointment</h2>
                <p class="mt-1 text-sm text-slate-500">Update appointment details or reschedule the visit. Inquiry, customer, and property information cannot be changed.</p>
            </div>
            <div class="flex flex-wrap items-center gap-3">
                <a href="{{ route('role.appointments.show', ['roleSlug' => $roleSlug, 'appointment' => $appointment->id]) }}" class="inline-flex w-fit items-center gap-2 rounded-lg border border-[#E2E8F0] bg-white px-3.5 py-2 text-sm font-semibold text-[#0F172A] transition hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-[#B49155] focus:ring-offset-2">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7 7-7M3 12h18" />
                    </svg>
                    Back to Appointment Details
                </a>
            </div>
        </div>

        @if (session('status'))
            <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800" role="status">
                {{ session('status') }}
            </div>
        @endif

        <section class="overflow-hidden rounded-xl border border-[#E2E8F0] bg-white shadow-sm">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[#E2E8F0] bg-[#F8F9FA] px-5 py-4 sm:px-6">
                <div>
                    <h3 class="text-sm font-bold text-[#0F172A]">Appointment Information</h3>
                    <p class="mt-1 text-xs text-slate-500">The current status is preserved while editing. This page does not confirm, complete, or cancel the appointment.</p>
                </div>
                <span class="inline-flex items-center gap-1.5 rounded-full border px-2.5 py-1 text-xs font-semibold capitalize {{ $statusClasses }}">
                    {{ \Illuminate\Support\Str::headline($appointment->status) }}
                </span>
            </div>

            <dl class="grid gap-x-6 gap-y-5 border-b border-[#E2E8F0] p-5 sm:grid-cols-2 sm:p-6 lg:grid-cols-4">
                <div>
                    <dt class="text-xs font-medium text-slate-500">Inquiry</dt>
                    <dd class="mt-1 text-sm font-semibold">#{{ $inquiry?->id ?? $appointment->inquiry_id }}</dd>
                    @if ($inquiry?->subject)
                        <dd class="mt-1 text-xs text-slate-600">{{ $inquiry->subject }}</dd>
                    @endif
                    @if ($inquiry?->status)
                        <dd class="mt-1 text-xs capitalize text-slate-600">Status: {{ \Illuminate\Support\Str::headline($inquiry->status) }}</dd>
                    @endif
                </div>
                <div>
                    <dt class="text-xs font-medium text-slate-500">Customer</dt>
                    <dd class="mt-1 text-sm font-semibold">{{ $customer?->name ?? 'Customer unavailable' }}</dd>
                    @if ($customer?->email)
                        <dd class="mt-1 break-all text-xs text-slate-600">{{ $customer->email }}</dd>
                    @endif
                    @if ($customer?->phone)
                        <dd class="mt-1 text-xs text-slate-600">{{ $customer->phone }}</dd>
                    @endif
                </div>
                <div>
                    <dt class="text-xs font-medium text-slate-500">Property</dt>
                    <dd class="mt-1 text-sm font-semibold">{{ $property?->title ?? 'Property unavailable' }}</dd>
                    @if ($property?->address?->address_line)
                        <dd class="mt-1 text-xs text-slate-600">{{ $property->address->address_line }}</dd>
                    @endif
                </div>
                <div>
                    <dt class="text-xs font-medium text-slate-500">Currently Assigned Agent</dt>
                    <dd class="mt-1 text-sm font-semibold">{{ $assignment?->agent?->name ?? 'Unassigned' }}</dd>
                    @if ($assignment?->assigned_at)
                        <dd class="mt-1 text-xs text-slate-600">Assigned {{ $assignment->assigned_at->format('M j, Y g:i A') }}</dd>
                    @endif
                </div>
            </dl>

            <form method="POST" action="{{ route('role.appointments.update', ['roleSlug' => $roleSlug, 'appointment' => $appointment->id]) }}">
                @csrf
                @method('PUT')

                <div class="space-y-5 p-5 sm:p-6">
                    @if ($errors->any())
                        <div class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800" role="alert">
                            <p class="font-semibold">Please correct the following errors:</p>
                            <ul class="mt-1 list-inside list-disc">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="appointment-agent" class="mb-1.5 block text-xs font-semibold text-slate-700">Assigned Agent <span class="text-rose-500">*</span></label>
                            <select
                                id="appointment-agent"
                                name="agent_id"
                                required
                                class="w-full rounded-lg border border-[#E2E8F0] bg-white px-3.5 py-2.5 text-sm text-[#0F172A] focus:border-[#B49155] focus:outline-none focus:ring-1 focus:ring-[#B49155]"
                            >
                                <option value="">Select an active Agent</option>
                                @foreach ($selectableAgents as $agent)
                                    <option value="{{ $agent->id }}" @selected((string) old('agent_id', $assignment?->agent_id) === (string) $agent->id)>
                                        {{ $agent->name }}
                                    </option>
                                @endforeach
                            </select>
                            @if ($selectableAgents->isEmpty())
                                <p class="mt-2 rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-xs text-amber-800" role="status">No active Agents are available. An active Agent must be available before this appointment can be updated.</p>
                            @endif
                            @error('agent_id')
                                <p class="mt-1.5 text-xs text-rose-700">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="appointment-type" class="mb-1.5 block text-xs font-semibold text-slate-700">Appointment type <span class="text-rose-500">*</span></label>
                            <select id="appointment-type" name="appointment_type" required class="w-full rounded-lg border border-[#E2E8F0] bg-white px-3.5 py-2.5 text-sm text-[#0F172A] focus:border-[#B49155] focus:outline-none focus:ring-1 focus:ring-[#B49155]">
                                @foreach ($appointmentTypes as $type)
                                    <option value="{{ $type }}" @selected(old('appointment_type', $appointment->appointment_type) === $type)>
                                        {{ \Illuminate\Support\Str::headline($type) }}
                                    </option>
                                @endforeach
                            </select>
                            @error('appointment_type')
                                <p class="mt-1.5 text-xs text-rose-700">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="appointment-scheduled-at" class="mb-1.5 block text-xs font-semibold text-slate-700">Date and time <span class="text-rose-500">*</span></label>
                            <input
                                id="appointment-scheduled-at"
                                name="scheduled_at"
                                type="datetime-local"
                                value="{{ old('scheduled_at', $appointment->scheduled_at?->format('Y-m-d\TH:i')) }}"
                                required
                                class="w-full rounded-lg border border-[#E2E8F0] bg-white px-3.5 py-2.5 text-sm text-[#0F172A] focus:border-[#B49155] focus:outline-none focus:ring-1 focus:ring-[#B49155]"
                            >
                            @error('scheduled_at')
                                <p class="mt-1.5 text-xs text-rose-700">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="appointment-duration" class="mb-1.5 block text-xs font-semibold text-slate-700">Duration (minutes) <span class="text-rose-500">*</span></label>
                            <input
                                id="appointment-duration"
                                name="duration_minutes"
                                type="number"
                                min="1"
                                value="{{ old('duration_minutes', $appointment->duration_minutes ?? 60) }}"
                                required
                                class="w-full rounded-lg border border-[#E2E8F0] bg-white px-3.5 py-2.5 text-sm text-[#0F172A] focus:border-[#B49155] focus:outline-none focus:ring-1 focus:ring-[#B49155]"
                            >
                            @error('duration_minutes')
                                <p class="mt-1.5 text-xs text-rose-700">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div>
                        <label for="appointment-location" class="mb-1.5 block text-xs font-semibold text-slate-700">Location <span class="text-rose-500">*</span></label>
                        <input
                            id="appointment-location"
                            name="location"
                            type="text"
                            maxlength="255"
                            value="{{ old('location', $appointment->location) }}"
                            placeholder="Property address or meeting location"
                            required
                            class="w-full rounded-lg border border-[#E2E8F0] bg-white px-3.5 py-2.5 text-sm text-[#0F172A] placeholder-slate-400 focus:border-[#B49155] focus:outline-none focus:ring-1 focus:ring-[#B49155]"
                        >
                        @error('location')
                            <p class="mt-1.5 text-xs text-rose-700">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <div class="mb-1.5 flex items-center justify-between gap-3">
                            <label for="appointment-notes" class="block text-xs font-semibold text-slate-700">Notes</label>
                            <span class="text-[11px] text-slate-400">Maximum 2,000 characters</span>
                        </div>
                        <textarea
                            id="appointment-notes"
                            name="notes"
                            rows="4"
                            maxlength="2000"
                            placeholder="Add any relevant details for this appointment..."
                            class="w-full resize-y rounded-lg border border-[#E2E8F0] bg-white px-3.5 py-2.5 text-sm text-[#0F172A] placeholder-slate-400 focus:border-[#B49155] focus:outline-none focus:ring-1 focus:ring-[#B49155]"
                        >{{ old('notes', $appointment->notes) }}</textarea>
                        @error('notes')
                            <p class="mt-1.5 text-xs text-rose-700">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="flex flex-col-reverse gap-3 border-t border-[#E2E8F0] bg-[#F8F9FA] px-5 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                    <p class="text-xs text-slate-500">Saving changes records the previous and new values in appointment history.</p>
                    <div class="flex justify-end gap-2">
                        <a href="{{ route('role.appointments.show', ['roleSlug' => $roleSlug, 'appointment' => $appointment->id]) }}" class="rounded-lg border border-[#E2E8F0] bg-white px-4 py-2 text-sm font-semibold text-slate-600 transition hover:bg-slate-50">Cancel</a>
                        <button type="submit" @disabled($selectableAgents->isEmpty()) class="rounded-lg bg-[#0F172A] px-4 py-2 text-sm font-semibold text-white transition hover:bg-slate-800 focus:outline-none focus:ring-2 focus:ring-[#B49155] focus:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50">Save Changes</button>
                    </div>
                </div>
            </form>
        </section>
    </div>
@endsection
