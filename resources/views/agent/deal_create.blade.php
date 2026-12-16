@extends('layouts.app')

@section('title', 'Create Deal')
@section('description', 'Create a Deal from an Inquiry assigned to you with a completed Appointment and current agreement confirmations.')

@push('head')
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        .agent-deal-create { font-family: "Plus Jakarta Sans", sans-serif; }
    </style>
@endpush

@section('content')
    <div class="agent-deal-create space-y-6 text-[#0F172A]">
        <section class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <p class="text-xs font-semibold uppercase tracking-[0.14em] text-[#9A7A40]">Transactions</p>
                <h2 class="mt-1 text-2xl font-bold tracking-tight text-[#0F172A]">Create Deal</h2>
                <p class="mt-1 max-w-2xl text-sm leading-6 text-slate-500">Select one of your Inquiries after both parties have confirmed the same terms for your current assignment.</p>
            </div>
            <a href="{{ route('role.agent-deals.index', ['roleSlug' => $roleSlug]) }}" class="inline-flex min-h-10 w-fit items-center justify-center rounded-lg border border-[#E2E8F0] bg-white px-4 text-sm font-semibold text-[#0F172A] transition hover:bg-slate-50">
                Back to My Deals
            </a>
        </section>

        @if (session('success'))
            <div role="status" class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                {{ session('success') }}
            </div>
        @endif

        @if ($errors->any())
            <div role="alert" class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                <p class="font-semibold">The Deal could not be created.</p>
                <ul class="mt-1 list-disc space-y-1 pl-5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if ($eligibleInquiries->isEmpty())
            <section class="rounded-xl border border-[#E2E8F0] bg-white px-5 py-14 text-center shadow-sm">
                <div class="mx-auto mb-3 flex h-12 w-12 items-center justify-center rounded-full bg-slate-100 text-slate-400" aria-hidden="true">
                    <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>
                <h3 class="text-base font-semibold text-[#0F172A]">No eligible Inquiries assigned to you</h3>
                <p class="mx-auto mt-1 max-w-lg text-sm leading-6 text-slate-500">All of these must be true for an Inquiry to appear here: its Property is currently assigned to you, it has a linked completed Appointment, you and the Customer have confirmed the same agreed amount and currency, and no Deal already exists.</p>
                <div class="mt-5 flex flex-wrap justify-center gap-3">
                    <a href="{{ route('role.agent-deals.index', ['roleSlug' => $roleSlug]) }}" class="inline-flex min-h-10 items-center justify-center rounded-lg border border-[#E2E8F0] bg-white px-4 text-sm font-semibold text-[#0F172A] transition hover:bg-slate-50">
                        My Deals
                    </a>
                    <a href="{{ route('role.inquiries.index', ['roleSlug' => $roleSlug]) }}" class="inline-flex min-h-10 items-center justify-center rounded-lg bg-[#0F172A] px-4 text-sm font-semibold text-white transition hover:bg-slate-800">
                        My Inquiries
                    </a>
                </div>
            </section>
        @else
            <form method="POST" action="{{ route('role.deals.store', ['roleSlug' => $roleSlug]) }}" class="space-y-6">
                @csrf

                <fieldset class="space-y-3">
                    <legend class="text-sm font-semibold text-[#0F172A]">Eligible Inquiry</legend>
                    <p class="text-xs text-slate-500">Only eligible Inquiries currently assigned to your Agent account are listed.</p>

                    @error('inquiry_id')
                        <p class="text-sm text-rose-700">{{ $message }}</p>
                    @enderror

                    <div class="space-y-3">
                        @foreach ($eligibleInquiries as $inquiry)
                            <label class="flex cursor-pointer gap-3 rounded-xl border border-[#E2E8F0] bg-white p-4 shadow-sm transition hover:border-[#B49155] has-[:checked]:border-[#B49155] has-[:checked]:ring-1 has-[:checked]:ring-[#B49155]">
                                <input
                                    type="radio"
                                    name="inquiry_id"
                                    value="{{ $inquiry->id }}"
                                    required
                                    @checked((string) old('inquiry_id') === (string) $inquiry->id)
                                    class="mt-1 h-4 w-4 shrink-0 accent-[#0F172A]"
                                >
                                <span class="min-w-0 flex-1">
                                    <span class="flex flex-wrap items-center justify-between gap-2">
                                        <span class="font-semibold text-[#0F172A]">Inquiry #{{ $inquiry->id }}</span>
                                        <span class="font-semibold tabular-nums text-[#0F172A]">{{ number_format((float) $inquiry->agreed_amount, 2) }} {{ $inquiry->agreed_currency }}</span>
                                    </span>
                                    <span class="mt-1 block text-sm text-slate-600">{{ $inquiry->propertyListing?->property?->title ?: 'Property unavailable' }}</span>
                                    <span class="mt-3 grid grid-cols-1 gap-3 text-xs sm:grid-cols-3">
                                        <span>
                                            <span class="block font-medium text-slate-500">Customer</span>
                                            <span class="mt-0.5 block text-[#0F172A]">{{ $inquiry->customer?->name ?: 'Customer unavailable' }}</span>
                                        </span>
                                        <span>
                                            <span class="block font-medium text-slate-500">Customer agreement</span>
                                            <span class="mt-0.5 block font-semibold text-emerald-700">Confirmed</span>
                                        </span>
                                        <span>
                                            <span class="block font-medium text-slate-500">Agent agreement</span>
                                            <span class="mt-0.5 block font-semibold text-emerald-700">Confirmed for your current assignment</span>
                                        </span>
                                    </span>
                                </span>
                            </label>
                        @endforeach
                    </div>
                </fieldset>

                <section class="rounded-xl border border-[#E2E8F0] bg-white p-5 shadow-sm">
                    <label for="notes" class="block text-sm font-semibold text-[#0F172A]">Deal notes <span class="font-normal text-slate-500">(optional)</span></label>
                    <textarea
                        id="notes"
                        name="notes"
                        rows="4"
                        class="mt-2 w-full rounded-lg border border-[#E2E8F0] bg-[#F8F9FA] px-3 py-2 text-sm text-[#0F172A] placeholder:text-slate-400 focus:border-[#B49155] focus:bg-white focus:outline-none focus:ring-1 focus:ring-[#B49155]"
                        placeholder="Add any relevant notes"
                    >{{ old('notes') }}</textarea>
                    @error('notes')
                        <p class="mt-1 text-sm text-rose-700">{{ $message }}</p>
                    @enderror
                    <p class="mt-2 text-xs text-slate-500">New Deals are created with Pending status. The Agent, amount, and currency are derived from the Inquiry.</p>
                </section>

                <div class="flex flex-wrap justify-end gap-3">
                    <a href="{{ route('role.agent-deals.index', ['roleSlug' => $roleSlug]) }}" class="inline-flex min-h-10 items-center justify-center rounded-lg border border-[#E2E8F0] bg-white px-4 text-sm font-semibold text-[#0F172A] transition hover:bg-slate-50">
                        Cancel
                    </a>
                    <button type="submit" class="inline-flex min-h-10 items-center justify-center rounded-lg bg-[#0F172A] px-5 text-sm font-semibold text-white transition hover:bg-slate-800 focus:outline-none focus:ring-2 focus:ring-[#B49155] focus:ring-offset-2">
                        Create Deal
                    </button>
                </div>
            </form>
        @endif
    </div>
@endsection
