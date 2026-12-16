@extends('layouts.app')

@section('title', 'Deal Details')
@section('description', 'Review the details and agreement confirmations for this property transaction.')

@if ($role === \App\Support\CustomerRole::NAME)
    @push('head')
        @include('customer.partials.workspace-styles')
    @endpush
@endif

@section('content')
    @php
        $inquiry = $deal->inquiry;
        $customer = $inquiry?->customer;
        $property = $inquiry?->propertyListing?->property;
        $agent = $deal->agent;
        $isCustomer = $role === \App\Support\CustomerRole::NAME;
        $listingRoute = match ($role) {
            'Admin' => 'role.deals.index',
            'Agent' => 'role.agent-deals.index',
            \App\Support\CustomerRole::NAME => 'role.customer-deals.index',
        };
        $statusClasses = match ($deal->status) {
            'pending' => 'border-amber-200 bg-amber-50 text-amber-700',
            'completed' => 'border-emerald-200 bg-emerald-50 text-emerald-700',
            'cancelled' => 'border-rose-200 bg-rose-50 text-rose-700',
            default => 'border-slate-200 bg-slate-50 text-slate-700',
        };
    @endphp

    @if ($isCustomer)
        <div class="customer-workspace">
            <section class="cw-hero" aria-labelledby="deal-heading">
                <div>
                    <p class="cw-eyebrow">
                        <span class="cw-eyebrow-line" aria-hidden="true"></span>
                        Transaction details
                    </p>
                    <h1 id="deal-heading" class="cw-title">Deal #{{ $deal->id }}</h1>
                    <p class="cw-subtitle">Review the agreement and property information associated with your inquiry.</p>
                </div>
                <div class="cw-hero-actions">
                    <span class="inline-flex items-center gap-1.5 rounded-full border border-white/25 bg-white/10 px-3 py-2 text-xs font-semibold text-white">
                        <span class="h-1.5 w-1.5 rounded-full bg-[#D2B77E]"></span>
                        {{ \Illuminate\Support\Str::headline($deal->status) }}
                    </span>
                    <a href="{{ route($listingRoute, ['roleSlug' => $roleSlug]) }}" class="cw-button cw-button-ghost">Back to My Deals</a>
                </div>
            </section>
    @else
        <div class="space-y-6 text-[#0F172A]">
            <section class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-[0.16em] text-[#9A7A40]">Transaction details</p>
                    <h1 id="deal-heading" class="mt-1 text-2xl font-bold tracking-tight text-[#0F172A] sm:text-3xl">Deal #{{ $deal->id }}</h1>
                    <p class="mt-2 text-sm text-slate-500">Review the property transaction and agreement confirmation record.</p>
                </div>
                <div class="flex flex-wrap items-center gap-3">
                    <span class="inline-flex items-center gap-1.5 rounded-full border px-3 py-1.5 text-xs font-semibold {{ $statusClasses }}">
                        <span class="h-1.5 w-1.5 rounded-full bg-current"></span>
                        {{ \Illuminate\Support\Str::headline($deal->status) }}
                    </span>
                    <a href="{{ route($listingRoute, ['roleSlug' => $roleSlug]) }}" class="inline-flex items-center rounded-lg border border-[#E2E8F0] bg-white px-3.5 py-2 text-sm font-semibold text-[#0F172A] transition hover:bg-slate-50">
                        Back to {{ $role === 'Admin' ? 'Deal Management' : 'My Deals' }}
                    </a>
                </div>
            </section>
    @endif

        <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
            <section class="rounded-xl border border-[#E2E8F0] bg-white p-5 shadow-sm" aria-labelledby="deal-property-heading">
                <h2 id="deal-property-heading" class="text-base font-semibold text-[#0F172A]">Property</h2>
                <p class="mt-3 text-lg font-semibold text-[#0F172A]">{{ $property?->title ?: 'Property unavailable' }}</p>
                <dl class="mt-4 grid grid-cols-1 gap-3 text-sm sm:grid-cols-2">
                    <div>
                        <dt class="text-xs text-slate-500">Related Inquiry</dt>
                        <dd class="mt-1 font-medium text-[#0F172A]">{{ $inquiry ? '#'.$inquiry->id : 'Inquiry unavailable' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-slate-500">Inquiry status</dt>
                        <dd class="mt-1 font-medium text-[#0F172A]">{{ $inquiry?->status ? \Illuminate\Support\Str::headline($inquiry->status) : 'Unavailable' }}</dd>
                    </div>
                </dl>
                @if (filled($inquiry?->subject))
                    <div class="mt-4 border-t border-[#E2E8F0] pt-3">
                        <p class="text-xs text-slate-500">Inquiry subject</p>
                        <p class="mt-1 text-sm text-slate-700">{{ $inquiry->subject }}</p>
                    </div>
                @endif
            </section>

            <section class="rounded-xl border border-[#E2E8F0] bg-white p-5 shadow-sm" aria-labelledby="deal-summary-heading">
                <h2 id="deal-summary-heading" class="text-base font-semibold text-[#0F172A]">Deal summary</h2>
                <dl class="mt-4 grid grid-cols-1 gap-4 text-sm sm:grid-cols-2">
                    <div>
                        <dt class="text-xs text-slate-500">Deal ID</dt>
                        <dd class="mt-1 font-medium text-[#0F172A]">#{{ $deal->id }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-slate-500">Agreed amount</dt>
                        <dd class="mt-1 font-semibold tabular-nums text-[#0F172A]">{{ number_format((float) $deal->agreed_amount, 2) }} {{ $deal->currency }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-slate-500">Created</dt>
                        <dd class="mt-1 text-[#0F172A]">{{ $deal->created_at?->copy()->setTimezone('Asia/Yangon')->format('M j, Y g:i A') ?? 'Not recorded' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-slate-500">Completed</dt>
                        <dd class="mt-1 text-[#0F172A]">
                            {{ filled($deal->completed_at) ? \Illuminate\Support\Carbon::parse($deal->completed_at)->format('M j, Y g:i A') : 'Not completed' }}
                        </dd>
                    </div>
                </dl>
            </section>
        </div>

        <section class="rounded-xl border border-[#E2E8F0] bg-white p-5 shadow-sm" aria-labelledby="deal-participants-heading">
            <h2 id="deal-participants-heading" class="text-base font-semibold text-[#0F172A]">People</h2>
            <div class="mt-4 grid grid-cols-1 gap-5 sm:grid-cols-2">
                <div>
                    <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Customer</p>
                    <p class="mt-1 font-semibold text-[#0F172A]">{{ $customer?->name ?: 'Customer unavailable' }}</p>
                    @if ($role === 'Admin' && filled($customer?->email))
                        <p class="mt-1 text-sm text-slate-500">{{ $customer->email }}</p>
                    @endif
                </div>
                <div>
                    <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Assigned Agent</p>
                    <p class="mt-1 font-semibold text-[#0F172A]">{{ $agent?->name ?: 'Agent unavailable' }}</p>
                    @if ($role === 'Admin' && filled($agent?->email))
                        <p class="mt-1 text-sm text-slate-500">{{ $agent->email }}</p>
                    @endif
                </div>
            </div>
        </section>

        <section class="rounded-xl border border-[#E2E8F0] bg-white p-5 shadow-sm" aria-labelledby="deal-agreement-heading">
            <div>
                <h2 id="deal-agreement-heading" class="text-base font-semibold text-[#0F172A]">Agreement confirmation</h2>
                <p class="mt-1 text-sm text-slate-500">Confirmation status and recorded times for the Inquiry agreement.</p>
            </div>
            @if ($inquiry)
                <dl class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div class="rounded-lg border border-[#E2E8F0] bg-[#F8F9FA] p-4">
                        <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Customer confirmation</dt>
                        <dd class="mt-1 font-semibold text-[#0F172A]">{{ $inquiry->customer_agreed_at ? 'Confirmed' : 'Not recorded' }}</dd>
                        @if ($inquiry->customer_agreed_at)
                            <dd class="mt-1 text-sm text-slate-600">{{ $inquiry->customer_agreed_at->copy()->setTimezone('Asia/Yangon')->format('M j, Y g:i A') }}</dd>
                        @endif
                    </div>
                    <div class="rounded-lg border border-[#E2E8F0] bg-[#F8F9FA] p-4">
                        <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Agent confirmation</dt>
                        <dd class="mt-1 font-semibold text-[#0F172A]">{{ $inquiry->agent_agreed_at ? 'Confirmed' : 'Not recorded' }}</dd>
                        @if ($inquiry->agent_agreed_at)
                            <dd class="mt-1 text-sm text-slate-600">{{ $inquiry->agent_agreed_at->copy()->setTimezone('Asia/Yangon')->format('M j, Y g:i A') }}</dd>
                        @endif
                    </div>
                </dl>
            @else
                <p class="mt-4 rounded-lg border border-slate-200 bg-slate-50 p-4 text-sm text-slate-600">Inquiry agreement details are unavailable.</p>
            @endif
        </section>

        @if (filled($deal->notes))
            <section class="rounded-xl border border-[#E2E8F0] bg-white p-5 shadow-sm" aria-labelledby="deal-notes-heading">
                <h2 id="deal-notes-heading" class="text-base font-semibold text-[#0F172A]">Deal notes</h2>
                <p class="mt-3 whitespace-pre-line text-sm leading-6 text-slate-700">{{ $deal->notes }}</p>
            </section>
        @endif
    </div>
@endsection
