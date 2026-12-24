@extends('layouts.app')

@section('title', 'Edit Appointment')
@section('description', 'Update or reschedule an existing appointment.')

@push('head')
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        .appointment-management { font-family: Inter, system-ui, sans-serif; }
        .appointment-management #appointment-time-slots button[aria-pressed="true"] {
            border-color: #9A7B3D;
            background-color: #C6A15B;
            color: #0F172A;
            box-shadow: 0 0 0 2px #E8D9B6;
        }
        .appointment-management #appointment-time-slots button[aria-pressed="true"]:hover {
            background-color: #D5B975;
        }
    </style>
@endpush

@section('content')
    @php
        $inquiry = $appointment->inquiry;
        $customer = $appointment->customerForDisplay();
        $property = $appointment->propertyForDisplay();
        $assignment = $appointment->currentAgentAssignment();
        $statusClasses = \App\Support\AppointmentStatus::classes((string) $appointment->status);
        $oldScheduledAt = (string) old('scheduled_at', $appointment->scheduled_at?->format('Y-m-d\TH:i'));
        $oldAppointmentDate = substr($oldScheduledAt, 0, 10);
    @endphp

    <div class="appointment-management space-y-6 text-[#0F172A]">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Appointment #{{ $appointment->id }}</p>
                <h2 class="mt-1 text-2xl font-bold tracking-tight text-[#0F172A]">Edit Appointment</h2>
                <p class="mt-1 text-sm text-slate-500">Update appointment details or reschedule the visit. Inquiry, customer, and property information cannot be changed.</p>
            </div>
            <div class="flex flex-wrap items-center gap-3">
                <a href="{{ route('role.appointments.show', ['roleSlug' => $roleSlug, 'appointment' => $appointment->id]) }}" class="inline-flex w-fit items-center gap-2 rounded-lg border border-[#E2E8F0] bg-white px-3.5 py-2 text-sm font-semibold text-[#0F172A] transition hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-[#C6A15B] focus:ring-offset-2">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7 7-7M3 12h18" />
                    </svg>
                    Back to Appointment Details
                </a>
            </div>
        </div>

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

            <form
                id="admin-appointment-form"
                method="POST"
                data-availability-url="{{ route('role.appointments.availability', ['roleSlug' => $roleSlug, 'appointment' => $appointment->id]) }}"
                action="{{ route('role.appointments.update', ['roleSlug' => $roleSlug, 'appointment' => $appointment->id]) }}"
            >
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

                    <div class="rounded-lg border border-blue-200 bg-blue-50 px-4 py-3 text-sm text-blue-800" role="status">
                        Agent assignment is determined by the Property and cannot be changed here.
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="appointment-date" class="mb-1.5 block text-xs font-semibold text-slate-700">Appointment date <span class="text-rose-500">*</span></label>
                            <input
                                id="appointment-date"
                                type="date"
                                min="{{ now()->toDateString() }}"
                                value="{{ $oldAppointmentDate }}"
                                required
                                class="w-full rounded-lg border border-[#E2E8F0] bg-white px-3.5 py-2.5 text-sm text-[#0F172A] focus:border-[#C6A15B] focus:outline-none focus:ring-1 focus:ring-[#C6A15B]"
                            >
                        </div>

                        <div>
                            <label for="appointment-duration" class="mb-1.5 block text-xs font-semibold text-slate-700">Duration (minutes) <span class="text-rose-500">*</span></label>
                            <input
                                id="appointment-duration"
                                name="duration_minutes"
                                type="number"
                                min="1"
                                max="480"
                                value="{{ old('duration_minutes', $appointment->duration_minutes ?? 60) }}"
                                required
                                class="w-full rounded-lg border border-[#E2E8F0] bg-white px-3.5 py-2.5 text-sm text-[#0F172A] focus:border-[#C6A15B] focus:outline-none focus:ring-1 focus:ring-[#C6A15B]"
                            >
                            @error('duration_minutes')
                                <p class="mt-1.5 text-xs text-rose-700">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div>
                        <p id="appointment-times-label" class="mb-1.5 block text-xs font-semibold text-slate-700">Available appointment times <span class="text-rose-500">*</span></p>
                        <input
                            id="appointment-scheduled-at"
                            name="scheduled_at"
                            type="hidden"
                            value="{{ $oldScheduledAt }}"
                        >
                        <div
                            id="appointment-time-slots"
                            class="grid grid-cols-2 gap-2 sm:grid-cols-4"
                            role="group"
                            aria-labelledby="appointment-times-label"
                            aria-describedby="appointment-slot-status"
                        ></div>
                        <p id="appointment-slot-status" class="mt-2 text-xs text-slate-500" role="status" aria-live="polite">Choose a date to see available appointment times.</p>
                        @error('scheduled_at')
                            <p class="mt-1.5 text-xs text-rose-700">{{ $message }}</p>
                        @enderror
                        <p class="mt-1.5 text-xs text-slate-500">Appointments run Monday–Saturday, 9:00 AM–5:00 PM. Available times update to fit the selected duration.</p>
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
                            class="w-full rounded-lg border border-[#E2E8F0] bg-white px-3.5 py-2.5 text-sm text-[#0F172A] placeholder-slate-400 focus:border-[#C6A15B] focus:outline-none focus:ring-1 focus:ring-[#C6A15B]"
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
                            class="w-full resize-y rounded-lg border border-[#E2E8F0] bg-white px-3.5 py-2.5 text-sm text-[#0F172A] placeholder-slate-400 focus:border-[#C6A15B] focus:outline-none focus:ring-1 focus:ring-[#C6A15B]"
                        >{{ old('notes', $appointment->notes) }}</textarea>
                        @error('notes')
                            <p class="mt-1.5 text-xs text-rose-700">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="appointment-reason" class="mb-1.5 block text-xs font-semibold text-slate-700">
                            Reason for schedule change
                            <span class="font-normal text-slate-500">(required when changing the date or time)</span>
                        </label>
                        <textarea
                            id="appointment-reason"
                            name="reason"
                            rows="3"
                            maxlength="2000"
                            placeholder="Explain why the appointment schedule is changing..."
                            class="w-full resize-y rounded-lg border border-[#E2E8F0] bg-white px-3.5 py-2.5 text-sm text-[#0F172A] placeholder-slate-400 focus:border-[#C6A15B] focus:outline-none focus:ring-1 focus:ring-[#C6A15B]"
                        >{{ old('reason') }}</textarea>
                        @error('reason')
                            <p class="mt-1.5 text-xs text-rose-700">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="flex flex-col-reverse gap-3 border-t border-[#E2E8F0] bg-[#F8F9FA] px-5 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                    <p class="text-xs text-slate-500">Schedule changes require a reason and are recorded in appointment history. The current status is preserved.</p>
                    <div class="flex justify-end gap-2">
                        <a href="{{ route('role.appointments.show', ['roleSlug' => $roleSlug, 'appointment' => $appointment->id]) }}" class="rounded-lg border border-[#E2E8F0] bg-white px-4 py-2 text-sm font-semibold text-slate-600 transition hover:bg-slate-50">Cancel</a>
                        <button type="submit" class="rounded-lg bg-[#0F172A] px-4 py-2 text-sm font-semibold text-white transition hover:bg-slate-800 focus:outline-none focus:ring-2 focus:ring-[#C6A15B] focus:ring-offset-2">Save Changes</button>
                    </div>
                </div>
            </form>
        </section>
    </div>
@endsection

@section('scripts')
    <script>
        (() => {
            const form = document.getElementById('admin-appointment-form');
            const dateInput = document.getElementById('appointment-date');
            const scheduledAtInput = document.getElementById('appointment-scheduled-at');
            const durationInput = document.getElementById('appointment-duration');
            const slotsElement = document.getElementById('appointment-time-slots');
            const statusElement = document.getElementById('appointment-slot-status');

            if (!form || !dateInput || !scheduledAtInput || !durationInput || !slotsElement || !statusElement) {
                return;
            }

            let requestId = 0;
            let scheduledAtToRestore = @json($oldScheduledAt);

            const setStatus = (message, isError = false) => {
                statusElement.textContent = message;
                statusElement.classList.toggle('text-rose-700', isError);
                statusElement.classList.toggle('text-slate-500', !isError);
                statusElement.setAttribute('role', isError ? 'alert' : 'status');
            };

            const loadSlots = async () => {
                const currentRequestId = ++requestId;
                const date = dateInput.value;
                const duration = Number(durationInput.value);
                scheduledAtInput.value = '';
                slotsElement.replaceChildren();
                slotsElement.setAttribute('aria-busy', 'false');

                if (!date) {
                    setStatus('Choose a date to see available appointment times.');
                    return;
                }

                if (!Number.isInteger(duration) || duration < 1 || duration > 480) {
                    setStatus('Enter a duration between 1 and 480 minutes.', true);
                    return;
                }

                slotsElement.setAttribute('aria-busy', 'true');
                setStatus('Checking appointment availability...');

                try {
                    const url = new URL(form.dataset.availabilityUrl, window.location.origin);
                    url.searchParams.set('date', date);
                    url.searchParams.set('duration_minutes', String(duration));

                    const response = await fetch(url, {
                        credentials: 'same-origin',
                        headers: { Accept: 'application/json' },
                    });
                    if (!response.ok) {
                        throw new Error(`Availability request failed with status ${response.status}.`);
                    }

                    const result = await response.json();
                    if (!result || !Array.isArray(result.slots)) {
                        throw new Error('Availability response did not contain time slots.');
                    }
                    if (currentRequestId !== requestId) return;

                    const restoreTime = scheduledAtToRestore.startsWith(`${date}T`)
                        ? scheduledAtToRestore.slice(11, 16)
                        : '';
                    scheduledAtToRestore = '';

                    result.slots.forEach((slot) => {
                        if (
                            !slot
                            || typeof slot.time !== 'string'
                            || typeof slot.label !== 'string'
                            || typeof slot.available !== 'boolean'
                        ) {
                            throw new Error('Availability response contained an invalid time slot.');
                        }

                        const button = document.createElement('button');
                        button.type = 'button';
                        const stateClassName = slot.available
                            ? 'cursor-pointer border-[#E2E8F0] bg-white text-[#0F172A] hover:-translate-y-0.5 hover:border-[#C6A15B] hover:bg-amber-50 hover:shadow-sm'
                            : 'cursor-not-allowed border-slate-200 bg-slate-100 text-slate-400 opacity-60';
                        button.className = `min-h-12 rounded-lg border px-2 py-2 text-xs font-semibold transition focus:outline-none focus:ring-2 focus:ring-[#C6A15B] ${stateClassName}`;
                        button.textContent = slot.label;
                        button.disabled = !slot.available;
                        button.setAttribute('aria-pressed', 'false');

                        if (!slot.available) {
                            const unavailableReason = slot.reason === 'past'
                                ? 'This time has already passed.'
                                : 'This time conflicts with another appointment.';
                            button.setAttribute('aria-label', `${slot.label}. ${unavailableReason}`);
                            button.title = unavailableReason;
                        }

                        button.addEventListener('click', () => {
                            scheduledAtInput.value = `${date}T${slot.time}`;
                            slotsElement.querySelectorAll('button').forEach((candidate) => {
                                candidate.setAttribute('aria-pressed', String(candidate === button));
                            });
                            setStatus(`${slot.label} selected. Duration: ${duration} minutes.`);
                        });

                        slotsElement.append(button);
                        if (slot.available && slot.time === restoreTime) {
                            button.click();
                        }
                    });

                    if (!scheduledAtInput.value) {
                        setStatus(result.message || 'Select an available appointment time.');
                    }
                } catch (error) {
                    if (currentRequestId !== requestId) return;

                    console.error('Could not load appointment availability.', error);
                    scheduledAtToRestore = '';
                    scheduledAtInput.value = '';
                    slotsElement.replaceChildren();
                    setStatus('Could not load available times. Please try again.', true);
                } finally {
                    if (currentRequestId === requestId) {
                        slotsElement.setAttribute('aria-busy', 'false');
                    }
                }
            };

            dateInput.addEventListener('change', () => {
                scheduledAtToRestore = '';
                loadSlots();
            });
            durationInput.addEventListener('change', () => {
                scheduledAtToRestore = '';
                loadSlots();
            });

            form.addEventListener('submit', (event) => {
                if (scheduledAtInput.value) return;

                event.preventDefault();
                setStatus('Select an available appointment time before submitting.', true);
                (slotsElement.querySelector('button:not(:disabled)') || dateInput).focus();
            });

            if (dateInput.value) {
                loadSlots();
            }
        })();
    </script>
@endsection

