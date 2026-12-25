@extends('layouts.app')

@section('title', 'Create Appointment')
@section('description', 'Schedule an appointment for an inquiry assigned to you.')

@section('content')
    @php
        $property = $inquiry->propertyListing?->property;
        $propertyAddress = $property?->address?->address_line;
        $oldScheduledAt = (string) old('scheduled_at', '');
        $oldAppointmentDate = substr($oldScheduledAt, 0, 10);
    @endphp

    <div class="mx-auto max-w-4xl space-y-6 text-[#0F172A]">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Inquiry #{{ $inquiry->id }}</p>
                <h2 class="mt-1 text-2xl font-bold tracking-tight">Create Appointment</h2>
                <p class="mt-1 text-sm text-slate-500">Schedule an appointment with the customer for this inquiry.</p>
            </div>
            <a href="{{ route('role.inquiries.index', ['roleSlug' => $roleSlug]) }}" class="inline-flex w-fit items-center gap-2 rounded-lg border border-[#E2E8F0] bg-white px-3.5 py-2 text-sm font-semibold text-[#0F172A] transition hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-[#C6A15B] focus:ring-offset-2">
                Back to My Inquiries
            </a>
        </div>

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

        <section class="overflow-hidden rounded-xl border border-[#E2E8F0] bg-white shadow-sm">
            <div class="border-b border-[#E2E8F0] bg-[#F8F9FA] px-5 py-4 sm:px-6">
                <h3 class="text-sm font-bold">Inquiry Details</h3>
                <p class="mt-1 text-xs text-slate-500">The appointment will be assigned to you, and the customer will be notified.</p>
            </div>

            <form
                id="agent-appointment-form"
                method="POST"
                data-availability-url="{{ route('role.agent-appointments.inquiries.availability', ['roleSlug' => $roleSlug, 'inquiry' => $inquiry->id]) }}"
                action="{{ route('role.agent-appointments.inquiries.store', ['roleSlug' => $roleSlug, 'inquiry' => $inquiry->id]) }}"
            >
                @csrf
                <div class="space-y-5 p-5 sm:p-6">
                    <dl class="grid gap-4 rounded-lg border border-[#E2E8F0] bg-[#F8F9FA] p-4 sm:grid-cols-2">
                        <div>
                            <dt class="text-xs font-medium text-slate-500">Customer</dt>
                            <dd class="mt-1 text-sm font-semibold">{{ $inquiry->customer?->name ?: 'Customer unavailable' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-medium text-slate-500">Property</dt>
                            <dd class="mt-1 text-sm font-semibold">{{ $property?->title ?: 'Property unavailable' }}</dd>
                            @if ($propertyAddress)
                                <dd class="mt-1 text-xs text-slate-500">{{ $propertyAddress }}</dd>
                            @endif
                        </div>
                        <div class="sm:col-span-2">
                            <dt class="text-xs font-medium text-slate-500">Inquiry subject</dt>
                            <dd class="mt-1 text-sm">{{ $inquiry->subject ?: 'Property inquiry' }}</dd>
                        </div>
                    </dl>

                    <div>
                        <label for="appointment-date" class="mb-1.5 block text-xs font-semibold text-slate-700">Appointment date <span class="text-rose-500">*</span></label>
                        <input
                            id="appointment-date"
                            type="date"
                            min="{{ now()->toDateString() }}"
                            value="{{ $oldAppointmentDate }}"
                            required
                            class="w-full rounded-lg border border-[#E2E8F0] bg-white px-3.5 py-2.5 text-sm text-[#0F172A] focus:border-[#C6A15B] focus:outline-none focus:ring-1 focus:ring-[#C6A15B]"
                            @error('scheduled_at') aria-invalid="true" aria-describedby="appointment-slot-status" @enderror
                        >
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
                        <p class="mt-1.5 text-xs text-slate-500">Appointments run Monday–Saturday, 9:00 AM–5:00 PM. Slots update to fit the selected duration.</p>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="appointment-duration" class="mb-1.5 block text-xs font-semibold text-slate-700">Duration (minutes) <span class="text-rose-500">*</span></label>
                            <input
                                id="appointment-duration"
                                name="duration_minutes"
                                type="number"
                                min="1"
                                max="480"
                                value="{{ old('duration_minutes', 60) }}"
                                required
                                class="w-full rounded-lg border border-[#E2E8F0] bg-white px-3.5 py-2.5 text-sm text-[#0F172A] focus:border-[#C6A15B] focus:outline-none focus:ring-1 focus:ring-[#C6A15B]"
                            >
                            <p class="mt-1.5 text-xs text-slate-500">Choose a duration up to 480 minutes; available times update when it changes.</p>
                            @error('duration_minutes')
                                <p class="mt-1.5 text-xs text-rose-700">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label for="appointment-location" class="mb-1.5 block text-xs font-semibold text-slate-700">Location <span class="text-rose-500">*</span></label>
                            <select
                                id="appointment-location"
                                name="location"
                                required
                                class="w-full rounded-lg border border-[#E2E8F0] bg-white px-3.5 py-2.5 text-sm text-[#0F172A] focus:border-[#C6A15B] focus:outline-none focus:ring-1 focus:ring-[#C6A15B]"
                            >
                                <option value="At property location" @selected(old('location', 'At agency office') === 'At property location')>At property location</option>
                                <option value="At agency office" @selected(old('location', 'At agency office') === 'At agency office')>At agency office</option>
                            </select>
                            @error('location')
                                <p class="mt-1.5 text-xs text-rose-700">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div>
                        <div class="mb-1.5 flex items-center justify-between gap-3">
                            <label for="appointment-notes" class="block text-xs font-semibold text-slate-700">Notes</label>
                            <span class="text-[11px] text-slate-400">Maximum 2,000 characters</span>
                        </div>
                        <textarea
                            id="appointment-notes"
                            name="notes"
                            rows="3"
                            maxlength="2000"
                            placeholder="Add any relevant details for this appointment..."
                            class="w-full resize-y rounded-lg border border-[#E2E8F0] bg-white px-3.5 py-2.5 text-sm text-[#0F172A] placeholder-slate-400 focus:border-[#C6A15B] focus:outline-none focus:ring-1 focus:ring-[#C6A15B]"
                        >{{ old('notes') }}</textarea>
                        @error('notes')
                            <p class="mt-1.5 text-xs text-rose-700">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="flex flex-col-reverse gap-3 border-t border-[#E2E8F0] bg-[#F8F9FA] px-5 py-4 sm:flex-row sm:justify-end sm:px-6">
                    <button type="submit" class="rounded-lg bg-[#0F172A] px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-slate-800 focus:outline-none focus:ring-2 focus:ring-[#C6A15B] focus:ring-offset-2">
                        Create Appointment
                    </button>
                </div>
            </form>
        </section>
    </div>
@endsection

@section('scripts')
    <script>
        (() => {
            const form = document.getElementById('agent-appointment-form');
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
                                const isSelected = candidate === button;
                                candidate.setAttribute('aria-pressed', String(isSelected));
                                if (candidate.disabled) return;

                                candidate.classList.toggle('border-[#E2E8F0]', !isSelected);
                                candidate.classList.toggle('bg-white', !isSelected);
                                candidate.classList.toggle('hover:-translate-y-0.5', !isSelected);
                                candidate.classList.toggle('hover:border-[#C6A15B]', !isSelected);
                                candidate.classList.toggle('hover:bg-amber-50', !isSelected);
                                candidate.classList.toggle('hover:shadow-sm', !isSelected);
                                candidate.classList.toggle('border-[#A88748]', isSelected);
                                candidate.classList.toggle('bg-[#C6A15B]', isSelected);
                                candidate.classList.toggle('shadow-inner', isSelected);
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

                    console.error('Could not load agent appointment availability.', error);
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
