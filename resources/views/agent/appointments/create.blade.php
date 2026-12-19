@extends('layouts.app')

@section('title', 'Create Appointment')
@section('description', 'Schedule an appointment for an inquiry assigned to you.')

@section('content')
    @php
        $property = $inquiry->propertyListing?->property;
        $propertyAddress = $property?->address?->address_line;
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

            <form method="POST" action="{{ route('role.agent-appointments.inquiries.store', ['roleSlug' => $roleSlug, 'inquiry' => $inquiry->id]) }}">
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
                        <label for="appointment-scheduled-at" class="mb-1.5 block text-xs font-semibold text-slate-700">Date and time <span class="text-rose-500">*</span></label>
                        <input
                            id="appointment-scheduled-at"
                            name="scheduled_at"
                            type="datetime-local"
                            min="{{ now()->format('Y-m-d\TH:i') }}"
                            value="{{ old('scheduled_at') }}"
                            required
                            class="w-full rounded-lg border border-[#E2E8F0] bg-white px-3.5 py-2.5 text-sm text-[#0F172A] focus:border-[#C6A15B] focus:outline-none focus:ring-1 focus:ring-[#C6A15B]"
                        >
                        @error('scheduled_at')
                            <p class="mt-1.5 text-xs text-rose-700">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="appointment-duration" class="mb-1.5 block text-xs font-semibold text-slate-700">Duration (minutes) <span class="text-rose-500">*</span></label>
                            <input
                                id="appointment-duration"
                                name="duration_minutes"
                                type="number"
                                min="1"
                                value="{{ old('duration_minutes', 60) }}"
                                required
                                class="w-full rounded-lg border border-[#E2E8F0] bg-white px-3.5 py-2.5 text-sm text-[#0F172A] focus:border-[#C6A15B] focus:outline-none focus:ring-1 focus:ring-[#C6A15B]"
                            >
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
