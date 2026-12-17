@extends('layouts.app')

@section('title', 'My Inquiries')
@section('description', 'Every property inquiry linked to your account.')

@push('head')
    @include('customer.partials.workspace-styles')
@endpush

@section('content')
    @php
        $roleSlug = request()->route('roleSlug');
    @endphp

    <div class="customer-workspace">
        <section class="cw-hero" aria-labelledby="inquiries-heading">
            <div>
                <p class="cw-eyebrow">
                    <span class="cw-eyebrow-line" aria-hidden="true"></span>
                    Conversation history
                </p>
                <h1 id="inquiries-heading" class="cw-title">My Inquiries</h1>
                <p class="cw-subtitle">
                    Follow the status of every residence you have asked about. Your dedicated
                    advisor will keep the conversation moving from here.
                </p>
            </div>

            <div class="cw-hero-actions">
                <a href="{{ route('role.properties.index', ['roleSlug' => $roleSlug]) }}" class="cw-button">
                    Browse residences
                    <x-icon name="arrow-right" class="h-4 w-4" />
                </a>
            </div>
        </section>

        @if ($inquiries->isEmpty())
            <div class="cw-empty">
                <span class="cw-empty-icon">
                    <x-icon name="message-square" class="h-5 w-5" />
                </span>
                <h2>No inquiries yet</h2>
                <p>
                    When you ask about a residence, the conversation and its status will appear
                    here for easy reference.
                </p>
                <a href="{{ route('role.properties.index', ['roleSlug' => $roleSlug]) }}" class="cw-button">
                    Explore properties
                </a>
            </div>
        @else
            <div class="cw-meta">
                <p>
                    <strong>{{ number_format($inquiries->total()) }}</strong>
                    {{ \Illuminate\Support\Str::plural('inquiry', $inquiries->total()) }}
                </p>
            </div>

            <div class="cw-panel">
                <div class="cw-panel-head">
                    <div>
                        <h2 class="cw-panel-title">Inquiry history</h2>
                        <p class="cw-panel-note">Review your inquiries and confirm transaction terms when you and your Agent agree.</p>
                    </div>
                </div>

                @if ($errors->any())
                    <div class="mx-4 mt-4 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800" role="alert">
                        <p class="font-semibold">There was a problem with your request.</p>
                        <ul class="mt-1 list-disc space-y-1 pl-5">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div class="cw-table-wrap">
                    <table class="cw-table">
                        <thead>
                            <tr>
                                <th scope="col">Inquiry</th>
                                <th scope="col">Property</th>
                                <th scope="col">Source</th>
                                <th scope="col">Submitted</th>
                                <th scope="col">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($inquiries as $inquiry)
                                <tr>
                                    <td>
                                        <span class="cw-table-title">#INQ-{{ $inquiry['id'] }}</span>
                                        <span class="cw-table-subtitle">{{ $inquiry['subject'] }}</span>
                                    </td>
                                    <td>
                                        @if ($inquiry['property_url'])
                                            <a href="{{ $inquiry['property_url'] }}" class="cw-table-title">
                                                {{ $inquiry['property_title'] }}
                                            </a>
                                        @else
                                            <span class="cw-table-title">{{ $inquiry['property_title'] ?: 'Property unavailable' }}</span>
                                        @endif
                                        <span class="cw-table-subtitle">
                                            {{ $inquiry['purpose_label'] ?: 'Residence inquiry' }}
                                            @if ($inquiry['price'] !== null)
                                                · {{ $inquiry['currency'] }} {{ number_format((float) $inquiry['price']) }}
                                            @endif
                                        </span>
                                    </td>
                                    <td>{{ $inquiry['source'] ? \Illuminate\Support\Str::headline($inquiry['source']) : '—' }}</td>
                                    <td class="cw-nowrap">{{ $inquiry['submitted_at'] ?: '—' }}</td>
                                    <td><x-customer.status-badge :status="$inquiry['status']" /></td>
                                </tr>
                                <tr>
                                    <td colspan="5" class="px-4 pb-4">
                                        <section class="rounded-xl border border-[#E2E8F0] bg-[#F8F9FA] p-4" aria-label="Deal agreement confirmation for inquiry {{ $inquiry['id'] }}">
                                            <div class="flex flex-col gap-1 sm:flex-row sm:items-start sm:justify-between">
                                                <div>
                                                    <h3 class="text-sm font-semibold text-[#0F172A]">Transaction agreement</h3>
                                                    <p class="mt-1 text-xs text-[#64748B]">
                                                        A Deal can be created only after you and the currently assigned Agent confirm the same amount and currency.
                                                    </p>
                                                </div>
                                                <p class="mt-1 text-sm font-semibold text-[#0F172A] sm:mt-0">
                                                    @if ($inquiry['agreed_amount'] !== null && $inquiry['agreed_currency'])
                                                        {{ $inquiry['agreed_currency'] }} {{ $inquiry['agreed_amount'] }}
                                                    @else
                                                        Terms not set
                                                    @endif
                                                </p>
                                            </div>

                                            <dl class="mt-3 grid grid-cols-1 gap-2 text-xs sm:grid-cols-2">
                                                <div>
                                                    <dt class="text-[#64748B]">Your confirmation</dt>
                                                    <dd class="mt-0.5 font-medium text-[#0F172A]">
                                                        {{ $inquiry['customer_confirmation_recorded'] ? 'Confirmed' : 'Awaiting your confirmation' }}
                                                    </dd>
                                                </div>
                                                <div>
                                                    <dt class="text-[#64748B]">Agent confirmation</dt>
                                                    <dd class="mt-0.5 font-medium text-[#0F172A]">
                                                        @if ($inquiry['agent_confirmation_valid'])
                                                            Confirmed for the current assignment
                                                        @elseif ($inquiry['agent_confirmation_recorded'])
                                                            Previous confirmation is not valid for the current assignment
                                                        @elseif (! $inquiry['has_active_agent'])
                                                            No Agent is currently assigned
                                                        @else
                                                            Awaiting the currently assigned Agent
                                                        @endif
                                                    </dd>
                                                </div>
                                            </dl>

                                            @if ($inquiry['can_confirm_agreement'])
                                                <form
                                                    method="POST"
                                                    action="{{ route('role.inquiries.agreement.customer.confirm', ['roleSlug' => $roleSlug, 'id' => $inquiry['id']]) }}"
                                                    class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-[minmax(0,1fr)_12rem_auto] sm:items-end"
                                                >
                                                    @csrf
                                                    <div>
                                                        <label for="customer-agreed-amount-{{ $inquiry['id'] }}" class="mb-1 block text-xs font-medium text-[#334155]">
                                                            Agreed transaction amount
                                                        </label>
                                                        <input
                                                            id="customer-agreed-amount-{{ $inquiry['id'] }}"
                                                            name="agreed_amount"
                                                            type="number"
                                                            inputmode="decimal"
                                                            min="0.01"
                                                            max="9999999999999.99"
                                                            step="0.01"
                                                            required
                                                            value="{{ $inquiry['agreed_amount'] ?? '' }}"
                                                            class="h-10 w-full rounded-lg border border-[#CBD5E1] bg-white px-3 text-sm text-[#0F172A] focus:border-[#0F172A] focus:outline-none focus:ring-1 focus:ring-[#0F172A]"
                                                        >
                                                    </div>
                                                    <div>
                                                        <label for="customer-agreed-currency-{{ $inquiry['id'] }}" class="mb-1 block text-xs font-medium text-[#334155]">
                                                            Currency
                                                        </label>
                                                        <select
                                                            id="customer-agreed-currency-{{ $inquiry['id'] }}"
                                                            name="agreed_currency"
                                                            required
                                                            class="h-10 w-full rounded-lg border border-[#CBD5E1] bg-white px-3 text-sm text-[#0F172A] focus:border-[#0F172A] focus:outline-none focus:ring-1 focus:ring-[#0F172A]"
                                                        >
                                                            @foreach (['USD', 'MMK', 'SGD', 'THB'] as $currency)
                                                                <option value="{{ $currency }}" @selected(($inquiry['agreed_currency'] ?? $inquiry['currency']) === $currency)>
                                                                    {{ $currency }}
                                                                </option>
                                                            @endforeach
                                                        </select>
                                                    </div>
                                                    <button type="submit" class="inline-flex h-10 items-center justify-center rounded-lg bg-[#0F172A] px-4 text-sm font-medium text-white transition-colors hover:bg-[#1E293B] focus:outline-none focus:ring-2 focus:ring-[#B49155]/50">
                                                        Confirm my agreement
                                                    </button>
                                                </form>
                                            @endif
                                        </section>

                                        @if ($inquiry['can_request_appointment'])
                                            <section class="mt-4 rounded-xl border border-[#E2E8F0] bg-white p-4" aria-label="Request an appointment for inquiry {{ $inquiry['id'] }}">
                                                <h3 class="text-sm font-semibold text-[#0F172A]">Request an appointment</h3>
                                                <p class="mt-1 text-xs text-[#64748B]">
                                                    Choose your preferred date and time. This is a request only; your Agent will confirm the final appointment time.
                                                </p>

                                                <form
                                                    method="POST"
                                                    data-recaptcha-action="customer_appointment"
                                                    action="{{ route('role.inquiries.appointments.store', ['roleSlug' => $roleSlug, 'inquiry' => $inquiry['id']]) }}"
                                                    class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-[minmax(0,1fr)_minmax(0,1fr)_auto] sm:items-end"
                                                >
                                                    @csrf
                                                    <input type="hidden" name="recaptcha_token" value="">
                                                    <div>
                                                        <label for="appointment-scheduled-at-{{ $inquiry['id'] }}" class="mb-1 block text-xs font-medium text-[#334155]">
                                                            Preferred date and time
                                                        </label>
                                                        <input
                                                            id="appointment-scheduled-at-{{ $inquiry['id'] }}"
                                                            name="scheduled_at"
                                                            type="datetime-local"
                                                            step="60"
                                                            required
                                                            value="{{ old('scheduled_at') }}"
                                                            class="h-10 w-full rounded-lg border border-[#CBD5E1] bg-white px-3 text-sm text-[#0F172A] focus:border-[#0F172A] focus:outline-none focus:ring-1 focus:ring-[#0F172A]"
                                                        >
                                                    </div>
                                                    <div>
                                                        <label for="appointment-customer-message-{{ $inquiry['id'] }}" class="mb-1 block text-xs font-medium text-[#334155]">
                                                            Message to the Agent <span class="font-normal text-[#64748B]">(optional)</span>
                                                        </label>
                                                        <textarea
                                                            id="appointment-customer-message-{{ $inquiry['id'] }}"
                                                            name="customer_message"
                                                            rows="2"
                                                            maxlength="2000"
                                                            class="w-full rounded-lg border border-[#CBD5E1] bg-white px-3 py-2 text-sm text-[#0F172A] focus:border-[#0F172A] focus:outline-none focus:ring-1 focus:ring-[#0F172A]"
                                                        >{{ old('customer_message') }}</textarea>
                                                    </div>
                                                    @error('recaptcha_token')
                                                        <p class="sm:col-span-3 text-sm text-red-600" role="alert">{{ $message }}</p>
                                                    @enderror
                                                    <button type="submit" class="inline-flex h-10 items-center justify-center rounded-lg bg-[#0F172A] px-4 text-sm font-medium text-white transition-colors hover:bg-[#1E293B] focus:outline-none focus:ring-2 focus:ring-[#B49155]/50">
                                                        Request appointment
                                                    </button>
                                                </form>
                                            </section>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            @if ($inquiries->hasPages())
                <div class="cw-pagination">
                    {{ $inquiries->links() }}
                </div>
            @endif
        @endif
    </div>
@endsection
