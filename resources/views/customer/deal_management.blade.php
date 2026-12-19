@extends('layouts.app')

@section('title', 'My Deals')
@section('description', 'Review agreements associated with your property inquiries.')

@push('head')
    @include('customer.partials.workspace-styles')
@endpush

@section('content')
    <div class="customer-workspace">
        <section class="cw-hero" aria-labelledby="deals-heading">
            <div>
                <p class="cw-eyebrow">
                    <span class="cw-eyebrow-line" aria-hidden="true"></span>
                    Transaction history
                </p>
                <h1 id="deals-heading" class="cw-title">My Deals</h1>
                <p class="cw-subtitle">
                    Review agreements recorded for the property inquiries associated with your account.
                </p>
            </div>
        </section>

        @php
            $hasActiveFilters = filled($filters['search'])
                || $filters['status'] !== 'ALL'
                || $filters['currency'] !== 'ALL'
                || filled($filters['date_from'])
                || filled($filters['date_to']);
        @endphp

        <form method="GET" action="{{ route('role.customer-deals.index', ['roleSlug' => $roleSlug]) }}" class="rounded-xl border border-[#E2E8F0] bg-white p-4 shadow-sm">
            <div class="grid grid-cols-1 items-end gap-3 md:grid-cols-2 lg:grid-cols-12">
                <label class="lg:col-span-4">
                    <span class="mb-1.5 block text-xs font-semibold text-slate-700">Search</span>
                    <input
                        type="search"
                        name="search"
                        value="{{ $filters['search'] }}"
                        placeholder="Search Agent, property, or Deal ID"
                        class="w-full rounded-lg border border-[#E2E8F0] bg-[#F8F9FA] px-3.5 py-2 text-sm text-[#0F172A] placeholder:text-slate-400 transition focus:border-[#B49155] focus:bg-white focus:outline-none focus:ring-1 focus:ring-[#B49155]"
                    >
                </label>

                <label class="lg:col-span-2">
                    <span class="mb-1.5 block text-xs font-semibold text-slate-700">Status</span>
                    <select name="status" class="w-full rounded-lg border border-[#E2E8F0] bg-[#F8F9FA] px-3 py-2 text-sm text-[#0F172A] focus:border-[#B49155] focus:bg-white focus:outline-none focus:ring-1 focus:ring-[#B49155]">
                        <option value="ALL" @selected($filters['status'] === 'ALL')>All Statuses</option>
                        @foreach (['pending', 'completed', 'cancelled'] as $status)
                            <option value="{{ $status }}" @selected($filters['status'] === $status)>{{ \Illuminate\Support\Str::headline($status) }}</option>
                        @endforeach
                    </select>
                </label>

                <label class="lg:col-span-2">
                    <span class="mb-1.5 block text-xs font-semibold text-slate-700">Currency</span>
                    <select name="currency" class="w-full rounded-lg border border-[#E2E8F0] bg-[#F8F9FA] px-3 py-2 text-sm text-[#0F172A] focus:border-[#B49155] focus:bg-white focus:outline-none focus:ring-1 focus:ring-[#B49155]">
                        <option value="ALL" @selected($filters['currency'] === 'ALL')>All Currencies</option>
                        @foreach (['USD', 'MMK', 'SGD', 'THB'] as $currency)
                            <option value="{{ $currency }}" @selected($filters['currency'] === $currency)>{{ $currency }}</option>
                        @endforeach
                    </select>
                </label>

                <div class="grid grid-cols-2 gap-2 lg:col-span-2">
                    <label>
                        <span class="mb-1.5 block text-xs font-semibold text-slate-700">From</span>
                        <input type="date" name="date_from" value="{{ $filters['date_from'] }}" class="w-full rounded-lg border border-[#E2E8F0] bg-[#F8F9FA] px-2 py-2 text-sm text-[#0F172A] focus:border-[#B49155] focus:bg-white focus:outline-none focus:ring-1 focus:ring-[#B49155]">
                    </label>
                    <label>
                        <span class="mb-1.5 block text-xs font-semibold text-slate-700">To</span>
                        <input type="date" name="date_to" value="{{ $filters['date_to'] }}" class="w-full rounded-lg border border-[#E2E8F0] bg-[#F8F9FA] px-2 py-2 text-sm text-[#0F172A] focus:border-[#B49155] focus:bg-white focus:outline-none focus:ring-1 focus:ring-[#B49155]">
                    </label>
                </div>

                <label class="lg:col-span-1">
                    <span class="mb-1.5 block text-xs font-semibold text-slate-700">Per page</span>
                    <select name="per_page" class="w-full rounded-lg border border-[#E2E8F0] bg-[#F8F9FA] px-2 py-2 text-sm text-[#0F172A] focus:border-[#B49155] focus:bg-white focus:outline-none focus:ring-1 focus:ring-[#B49155]">
                        @foreach ([10, 20, 50] as $pageSize)
                            <option value="{{ $pageSize }}" @selected($filters['per_page'] === $pageSize)>{{ $pageSize }}</option>
                        @endforeach
                    </select>
                </label>

                <div class="flex items-center gap-2 sm:col-span-2 lg:col-span-1">
                    <button type="submit" class="flex-1 rounded-lg bg-[#0F172A] px-3 py-2 text-sm font-semibold text-white transition hover:bg-[#1E293B] focus:outline-none focus:ring-2 focus:ring-[#B49155] focus:ring-offset-2">Filter</button>
                    <a href="{{ route('role.customer-deals.index', ['roleSlug' => $roleSlug]) }}" class="shrink-0 rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm font-medium text-slate-600 transition hover:bg-slate-50" aria-label="Reset filters">Reset</a>
                </div>
            </div>
        </form>

        @if ($deals->isEmpty())
            @php
                $isPageOutOfRange = $deals->total() > 0
                    && $deals->currentPage() > $deals->lastPage();
                $firstPageUrl = route('role.customer-deals.index', array_merge(
                    request()->except(['page', 'roleSlug']),
                    ['roleSlug' => $roleSlug]
                ));
            @endphp
            <div class="cw-empty" role="status">
                <span class="cw-empty-icon">
                    <x-icon name="receipt" class="h-5 w-5" />
                </span>
                @if ($isPageOutOfRange)
                    <h2>This page is out of range</h2>
                    <p>Matching Deals exist, but page {{ $deals->currentPage() }} is beyond the last page ({{ $deals->lastPage() }}).</p>
                    <a href="{{ $firstPageUrl }}" class="cw-button">Return to first page</a>
                @elseif ($hasActiveFilters)
                    <h2>No Deals match your filters</h2>
                    <p>Try a different search or filter to find agreements associated with your inquiries.</p>
                    <a href="{{ route('role.customer-deals.index', ['roleSlug' => $roleSlug]) }}" class="cw-button">Clear all filters</a>
                @else
                    <h2>No Deals yet</h2>
                    <p>Agreements recorded for your property inquiries will appear here.</p>
                @endif
            </div>
        @else
            <div class="cw-meta">
                <p><strong>{{ number_format($deals->total()) }}</strong> {{ \Illuminate\Support\Str::plural('Deal', $deals->total()) }}</p>
            </div>

            <section class="cw-panel" aria-labelledby="customer-deals-heading">
                <div class="cw-panel-head">
                    <div>
                        <h2 id="customer-deals-heading" class="cw-panel-title">Deal history</h2>
                        <p class="cw-panel-note">Agreements associated with your inquiries.</p>
                    </div>
                </div>

                <div class="cw-table-wrap">
                    <table class="cw-table">
                        <thead>
                            <tr>
                                <th scope="col">Deal</th>
                                <th scope="col">Property</th>
                                <th scope="col">Assigned Agent</th>
                                <th scope="col">Agreed Amount</th>
                                <th scope="col">Status</th>
                                <th scope="col">Created</th>
                                <th scope="col">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($deals as $deal)
                                @php
                                    $statusClasses = match ($deal->status) {
                                        'pending' => 'border-amber-200 bg-amber-50 text-amber-700',
                                        'completed' => 'border-emerald-200 bg-emerald-50 text-emerald-700',
                                        'cancelled' => 'border-rose-200 bg-rose-50 text-rose-700',
                                        default => 'border-slate-200 bg-slate-50 text-slate-700',
                                    };
                                @endphp
                                <tr>
                                    <td>
                                        <span class="cw-table-title">#{{ $deal->id }}</span>
                                    </td>
                                    <td>
                                        <span class="cw-table-title">{{ $deal->inquiry?->propertyListing?->property?->title ?: 'Property unavailable' }}</span>
                                    </td>
                                    <td>{{ $deal->agent?->name ?: 'Agent unavailable' }}</td>
                                    <td class="cw-nowrap">
                                        {{ number_format((float) $deal->agreed_amount, 2) }}
                                        <span class="text-xs text-slate-500">{{ $deal->currency }}</span>
                                    </td>
                                    <td>
                                        <span class="inline-flex items-center gap-1.5 rounded-full border px-2.5 py-1 text-xs font-semibold {{ $statusClasses }}">
                                            <span class="h-1.5 w-1.5 rounded-full bg-current"></span>
                                            {{ \Illuminate\Support\Str::headline($deal->status) }}
                                        </span>
                                    </td>
                                    <td class="cw-nowrap">{{ $deal->created_at?->copy()->setTimezone('Asia/Yangon')->format('M j, Y') ?? 'Not recorded' }}</td>
                                    <td class="cw-nowrap">
                                        <a
                                            href="{{ route('role.deals.show', ['roleSlug' => $roleSlug, 'deal' => $deal->id]) }}"
                                            title="View deal #{{ $deal->id }}"
                                            aria-label="View Deal #{{ $deal->id }}"
                                            class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-600 transition-colors hover:bg-slate-50 hover:text-slate-900"
                                        >
                                            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12s3.5-6.75 9.75-6.75S21.75 12 21.75 12 18.25 18.75 12 18.75 2.25 12 2.25 12Z" />
                                                <circle cx="12" cy="12" r="3" />
                                            </svg>
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if ($deals->hasPages())
                    <div class="cw-pagination border-t border-[#E2E8F0] px-4 py-4">
                        {{ $deals->links() }}
                    </div>
                @endif
            </section>
        @endif
    </div>
@endsection
