@extends('layouts.app')

@section('title', 'Create Appointment')
@section('description', 'Schedule an appointment from an eligible inquiry.')

@push('head')
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        [x-cloak] { display: none !important; }
        .appointment-management { font-family: "Plus Jakarta Sans", sans-serif; }
    </style>
@endpush

@section('content')
    @php
        $appointmentProperties = \App\Models\Property::query()
            ->with('address:id,address_line')
            ->whereIn(
                'id',
                $eligibleInquiries
                    ->map(fn ($inquiry) => $inquiry->propertyListing?->property?->id)
                    ->filter()
                    ->unique()
            )
            ->get(['id', 'address_id'])
            ->keyBy('id');

        $appointmentInquiryOptions = $eligibleInquiries->map(function ($inquiry) use ($appointmentProperties): array {
            $propertyId = $inquiry->propertyListing?->property?->id;
            $currentAgent = $inquiry->currentAssignment?->agent;

            return [
                'id' => $inquiry->id,
                'customerName' => $inquiry->customer?->name ?: 'Customer unavailable',
                'propertyTitle' => $inquiry->propertyListing?->property?->title ?: 'Property unavailable',
                'propertyAddress' => $appointmentProperties->get($propertyId)?->address?->address_line ?: '',
                'currentAgentId' => $currentAgent?->id,
                'currentAgentName' => $currentAgent?->name,
                'currentAgentInactive' => (bool) $inquiry->getAttribute('current_agent_is_inactive'),
            ];
        })->values();

        $appointmentAgentOptions = $selectableAgents->map(fn ($agent): array => [
            'id' => $agent->id,
            'name' => $agent->name,
        ])->values();
    @endphp
    <div
        x-data="{
            eligibleInquiries: @js($appointmentInquiryOptions),
            activeAgents: @js($appointmentAgentOptions),
            selectedInquiryId: @js((string) old('inquiry_id', '')),
            selectedAgentId: @js((string) old('agent_id', '')),
            appointmentType: @js(old('appointment_type', 'property_viewing')),
            location: @js(old('location', '')),
            locationWasSubmitted: @js(old('location') !== null),
            get selectedInquiry() {
                return this.eligibleInquiries.find(inquiry => String(inquiry.id) === String(this.selectedInquiryId)) || null;
            },
            get hasActiveInquiryAgent() {
                return this.selectedInquiry
                    && !this.selectedInquiry.currentAgentInactive
                    && this.activeAgents.some(agent => String(agent.id) === String(this.selectedInquiry.currentAgentId));
            },
            selectInquiry(inquiryId) {
                this.selectedInquiryId = inquiryId;
                const inquiry = this.selectedInquiry;
                this.selectedAgentId = this.hasActiveInquiryAgent ? String(inquiry.currentAgentId) : '';
                if (this.appointmentType === 'property_viewing') {
                    this.location = inquiry ? inquiry.propertyAddress : '';
                }
            },
            updateAppointmentType(type) {
                this.appointmentType = type;
                if (type === 'property_viewing') {
                    this.location = this.selectedInquiry ? this.selectedInquiry.propertyAddress : '';
                }
            }
        }"
        x-init="
            if (selectedInquiryId) {
                const submittedAgentId = selectedAgentId;
                const submittedLocation = location;
                selectInquiry(selectedInquiryId);
                if (activeAgents.some(agent => String(agent.id) === String(submittedAgentId))) {
                    selectedAgentId = String(submittedAgentId);
                }
                if (locationWasSubmitted) {
                    location = submittedLocation;
                }
            }
        "
        class="appointment-management space-y-6 text-[#0F172A]"
    >
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-2xl font-bold tracking-tight text-[#0F172A]">Create Appointment</h2>
                <p class="mt-1 text-sm text-slate-500">Schedule an appointment from an eligible inquiry.</p>
            </div>
            <a href="{{ route('role.appointments.index', ['roleSlug' => $roleSlug]) }}" class="inline-flex w-fit items-center gap-2 rounded-lg border border-[#E2E8F0] bg-white px-3.5 py-2 text-sm font-semibold text-[#0F172A] transition hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-[#B49155] focus:ring-offset-2">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7 7-7M3 12h18" />
                </svg>
                Back to Appointments
            </a>
        </div>

        <section class="overflow-hidden rounded-xl border border-[#E2E8F0] bg-white shadow-sm">
            <div class="border-b border-[#E2E8F0] bg-[#F8F9FA] px-5 py-4 sm:px-6">
                <h3 class="text-sm font-bold text-[#0F172A]">Appointment Details</h3>
                <p class="mt-1 text-xs text-slate-500">Choose an eligible inquiry and complete the appointment details.</p>
            </div>

            <form method="POST" action="{{ route('role.appointments.store', ['roleSlug' => $roleSlug]) }}">
                @csrf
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
                    <div>
                        <label for="appointment-inquiry" class="mb-1.5 block text-xs font-semibold text-slate-700">Inquiry <span class="text-rose-500">*</span></label>
                        <select
                            id="appointment-inquiry"
                            name="inquiry_id"
                            required
                            :value="selectedInquiryId"
                            @change="selectInquiry($event.target.value)"
                            class="w-full rounded-lg border border-[#E2E8F0] bg-white px-3.5 py-2.5 text-sm text-[#0F172A] focus:border-[#B49155] focus:outline-none focus:ring-1 focus:ring-[#B49155]"
                        >
                            <option value="">Select an eligible inquiry</option>
                            @foreach ($eligibleInquiries as $inquiry)
                                <option value="{{ $inquiry->id }}">{{ $inquiry->subject ?: 'Inquiry #'.$inquiry->id }} — {{ $inquiry->customer?->name ?: 'Customer unavailable' }}</option>
                            @endforeach
                        </select>
                        @if ($eligibleInquiries->isEmpty())
                            <p class="mt-1.5 text-xs text-amber-700">There are no eligible inquiries available for scheduling.</p>
                        @endif
                        @error('inquiry_id')
                            <p class="mt-1.5 text-xs text-rose-700">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="appointment-customer" class="mb-1.5 block text-xs font-semibold text-slate-700">Customer</label>
                            <input id="appointment-customer" type="text" readonly :value="selectedInquiry ? selectedInquiry.customerName : ''" placeholder="Automatically populated from inquiry" class="w-full rounded-lg border border-[#E2E8F0] bg-[#F8F9FA] px-3.5 py-2.5 text-sm text-slate-600 placeholder-slate-400">
                        </div>
                        <div>
                            <label for="appointment-property" class="mb-1.5 block text-xs font-semibold text-slate-700">Property</label>
                            <input id="appointment-property" type="text" readonly :value="selectedInquiry ? selectedInquiry.propertyTitle : ''" placeholder="Automatically populated from inquiry" class="w-full rounded-lg border border-[#E2E8F0] bg-[#F8F9FA] px-3.5 py-2.5 text-sm text-slate-600 placeholder-slate-400">
                        </div>
                    </div>

                    <div>
                        <label for="appointment-agent" class="mb-1.5 block text-xs font-semibold text-slate-700">Agent <span class="text-rose-500">*</span></label>
                        <select
                            id="appointment-agent"
                            name="agent_id"
                            :required="!hasActiveInquiryAgent"
                            :disabled="activeAgents.length === 0"
                            :value="selectedAgentId"
                            @change="selectedAgentId = $event.target.value"
                            class="w-full rounded-lg border border-[#E2E8F0] bg-white px-3.5 py-2.5 text-sm text-[#0F172A] focus:border-[#B49155] focus:outline-none focus:ring-1 focus:ring-[#B49155] disabled:cursor-not-allowed disabled:bg-slate-100 disabled:text-slate-400"
                        >
                            <option value="">Select an active Agent</option>
                            @foreach ($selectableAgents as $agent)
                                <option value="{{ $agent->id }}">{{ $agent->name }}</option>
                            @endforeach
                        </select>
                        <p x-cloak x-show="selectedInquiry && selectedInquiry.currentAgentInactive" class="mt-2 rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-xs text-amber-800" role="status">
                            The inquiry's current Agent <span class="font-semibold" x-text="selectedInquiry ? selectedInquiry.currentAgentName : ''"></span> is inactive. Select another active Agent to continue.
                        </p>
                        @if ($selectableAgents->isEmpty())
                            <p class="mt-2 rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-xs text-amber-800" role="status">No active Agents are available. An active Agent must be available before an appointment can be created.</p>
                        @endif
                        @error('agent_id')
                            <p class="mt-1.5 text-xs text-rose-700">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="appointment-type" class="mb-1.5 block text-xs font-semibold text-slate-700">Appointment type <span class="text-rose-500">*</span></label>
                            <select id="appointment-type" name="appointment_type" required :value="appointmentType" @change="updateAppointmentType($event.target.value)" class="w-full rounded-lg border border-[#E2E8F0] bg-white px-3.5 py-2.5 text-sm text-[#0F172A] focus:border-[#B49155] focus:outline-none focus:ring-1 focus:ring-[#B49155]">
                                <option value="property_viewing">Property Viewing</option>
                                <option value="consultation">Consultation</option>
                                <option value="follow_up">Follow-up</option>
                                <option value="other">Other</option>
                            </select>
                            @error('appointment_type')
                                <p class="mt-1.5 text-xs text-rose-700">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label for="appointment-scheduled-at" class="mb-1.5 block text-xs font-semibold text-slate-700">Date and time <span class="text-rose-500">*</span></label>
                            <input id="appointment-scheduled-at" name="scheduled_at" type="datetime-local" value="{{ old('scheduled_at') }}" required class="w-full rounded-lg border border-[#E2E8F0] bg-white px-3.5 py-2.5 text-sm text-[#0F172A] focus:border-[#B49155] focus:outline-none focus:ring-1 focus:ring-[#B49155]">
                            @error('scheduled_at')
                                <p class="mt-1.5 text-xs text-rose-700">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="appointment-duration" class="mb-1.5 block text-xs font-semibold text-slate-700">Duration (minutes) <span class="text-rose-500">*</span></label>
                            <input id="appointment-duration" name="duration_minutes" type="number" min="1" value="{{ old('duration_minutes', 60) }}" required class="w-full rounded-lg border border-[#E2E8F0] bg-white px-3.5 py-2.5 text-sm text-[#0F172A] focus:border-[#B49155] focus:outline-none focus:ring-1 focus:ring-[#B49155]">
                            @error('duration_minutes')
                                <p class="mt-1.5 text-xs text-rose-700">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label for="appointment-location" class="mb-1.5 block text-xs font-semibold text-slate-700">Location</label>
                            <input id="appointment-location" name="location" type="text" maxlength="255" :value="location" @input="location = $event.target.value" placeholder="Property address or meeting location" class="w-full rounded-lg border border-[#E2E8F0] bg-white px-3.5 py-2.5 text-sm text-[#0F172A] placeholder-slate-400 focus:border-[#B49155] focus:outline-none focus:ring-1 focus:ring-[#B49155]">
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
                        <textarea id="appointment-notes" name="notes" rows="3" maxlength="2000" placeholder="Add any relevant details for this appointment..." class="w-full resize-y rounded-lg border border-[#E2E8F0] bg-white px-3.5 py-2.5 text-sm text-[#0F172A] placeholder-slate-400 focus:border-[#B49155] focus:outline-none focus:ring-1 focus:ring-[#B49155]">{{ old('notes') }}</textarea>
                        @error('notes')
                            <p class="mt-1.5 text-xs text-rose-700">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="flex flex-col-reverse gap-3 border-t border-[#E2E8F0] bg-[#F8F9FA] px-5 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                    <div class="flex justify-end gap-2">
                        <a href="{{ route('role.appointments.index', ['roleSlug' => $roleSlug]) }}" class="rounded-lg border border-[#E2E8F0] bg-white px-4 py-2 text-sm font-semibold text-slate-600 transition hover:bg-slate-50">Cancel</a>
                        <button type="submit" :disabled="activeAgents.length === 0" class="rounded-lg bg-[#0F172A] px-4 py-2 text-sm font-semibold text-white transition hover:bg-slate-800 focus:outline-none focus:ring-2 focus:ring-[#B49155] focus:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50">Create Appointment</button>
                    </div>
                </div>
            </form>
        </section>
    </div>
@endsection