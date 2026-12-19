@extends('layouts.app')

@section('title', 'Deal Management')
@section('description', 'Review confirmed property transactions across all customers and Agents.')

@section('content')
    <div class="space-y-6 text-[#0F172A]">
        <section class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="text-xs font-semibold uppercase tracking-[0.16em] text-[#9A7A40]">Transactions</p>
                <h1 class="mt-1 text-2xl font-bold tracking-tight text-[#0F172A] sm:text-3xl">Deal Management</h1>
                <p class="mt-2 max-w-2xl text-sm leading-6 text-slate-500">Review property transactions confirmed by both the Customer and assigned Agent.</p>
            </div>
        </section>

        @if (session('success'))
            <div role="status" class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">
                {{ session('success') }}
            </div>
        @endif

        <form method="GET" action="{{ route('role.deals.index', ['roleSlug' => $roleSlug]) }}" class="rounded-xl border border-[#E2E8F0] bg-white p-4 shadow-sm">
            <div class="grid grid-cols-1 items-end gap-3 sm:grid-cols-2 lg:grid-cols-12">
                <label class="lg:col-span-3">
                    <span class="mb-1.5 block text-xs font-medium text-[#0F172A]">Search</span>
                    <input
                        type="search"
                        name="search"
                        value="{{ $filters['search'] }}"
                        placeholder="Customer, property, Agent, or Deal ID"
                        class="w-full rounded-lg border border-[#E2E8F0] bg-[#F8F9FA] px-3 py-2 text-sm text-[#0F172A] placeholder:text-slate-400 focus:border-[#C6A15B] focus:bg-white focus:outline-none focus:ring-1 focus:ring-[#C6A15B]"
                    >
                </label>

                <label class="lg:col-span-2">
                    <span class="mb-1.5 block text-xs font-medium text-[#0F172A]">Status</span>
                    <select name="status" class="w-full rounded-lg border border-[#E2E8F0] bg-[#F8F9FA] px-3 py-2 text-sm focus:border-[#C6A15B] focus:bg-white focus:outline-none focus:ring-1 focus:ring-[#C6A15B]">
                        <option value="ALL" @selected($filters['status'] === 'ALL')>All statuses</option>
                        @foreach (['pending', 'completed', 'cancelled'] as $status)
                            <option value="{{ $status }}" @selected($filters['status'] === $status)>{{ \Illuminate\Support\Str::headline($status) }}</option>
                        @endforeach
                    </select>
                </label>

                <label class="lg:col-span-2">
                    <span class="mb-1.5 block text-xs font-medium text-[#0F172A]">Currency</span>
                    <select name="currency" class="w-full rounded-lg border border-[#E2E8F0] bg-[#F8F9FA] px-3 py-2 text-sm focus:border-[#C6A15B] focus:bg-white focus:outline-none focus:ring-1 focus:ring-[#C6A15B]">
                        <option value="ALL" @selected($filters['currency'] === 'ALL')>All currencies</option>
                        @foreach (['USD', 'MMK', 'SGD', 'THB'] as $currency)
                            <option value="{{ $currency }}" @selected($filters['currency'] === $currency)>{{ $currency }}</option>
                        @endforeach
                    </select>
                </label>

                <label class="lg:col-span-2">
                    <span class="mb-1.5 block text-xs font-medium text-[#0F172A]">Assigned Agent</span>
                    <select name="agent_id" class="w-full rounded-lg border border-[#E2E8F0] bg-[#F8F9FA] px-3 py-2 text-sm focus:border-[#C6A15B] focus:bg-white focus:outline-none focus:ring-1 focus:ring-[#C6A15B]">
                        <option value="">All Agents</option>
                        @foreach ($agents as $agent)
                            <option value="{{ $agent->id }}" @selected((string) $filters['agent_id'] === (string) $agent->id)>{{ $agent->name }}</option>
                        @endforeach
                    </select>
                </label>

                <div class="grid grid-cols-2 gap-2 lg:col-span-3">
                    <label>
                        <span class="mb-1.5 block text-xs font-medium text-[#0F172A]">From</span>
                        <input type="date" name="date_from" value="{{ $filters['date_from'] }}" class="w-full rounded-lg border border-[#E2E8F0] bg-[#F8F9FA] px-2 py-2 text-sm focus:border-[#C6A15B] focus:bg-white focus:outline-none focus:ring-1 focus:ring-[#C6A15B]">
                    </label>
                    <label>
                        <span class="mb-1.5 block text-xs font-medium text-[#0F172A]">To</span>
                        <input type="date" name="date_to" value="{{ $filters['date_to'] }}" class="w-full rounded-lg border border-[#E2E8F0] bg-[#F8F9FA] px-2 py-2 text-sm focus:border-[#C6A15B] focus:bg-white focus:outline-none focus:ring-1 focus:ring-[#C6A15B]">
                    </label>
                </div>

                <label class="sm:col-span-1 lg:col-span-2">
                    <span class="mb-1.5 block text-xs font-medium text-[#0F172A]">Rows per page</span>
                    <select name="per_page" class="w-full rounded-lg border border-[#E2E8F0] bg-[#F8F9FA] px-3 py-2 text-sm focus:border-[#C6A15B] focus:bg-white focus:outline-none focus:ring-1 focus:ring-[#C6A15B]">
                        @foreach ([10, 20, 50] as $pageSize)
                            <option value="{{ $pageSize }}" @selected($filters['per_page'] === $pageSize)>{{ $pageSize }}</option>
                        @endforeach
                    </select>
                </label>

                <div class="flex gap-2 sm:col-span-2 lg:col-span-3">
                    <button type="submit" class="inline-flex min-h-10 flex-1 items-center justify-center rounded-lg bg-[#0F172A] px-4 text-sm font-semibold text-white transition hover:bg-slate-800 focus:outline-none focus:ring-2 focus:ring-[#C6A15B] focus:ring-offset-2">Apply filters</button>
                    <a href="{{ route('role.deals.index', ['roleSlug' => $roleSlug]) }}" class="inline-flex min-h-10 items-center justify-center rounded-lg border border-[#E2E8F0] bg-white px-4 text-sm font-semibold text-slate-600 transition hover:bg-slate-50">Reset</a>
                </div>
            </div>
        </form>

        <section class="overflow-hidden rounded-xl border border-[#E2E8F0] bg-white shadow-sm" aria-labelledby="deal-list-heading">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-[#E2E8F0] px-4 py-3.5 sm:px-5">
                <div class="flex items-center gap-2">
                    <h2 id="deal-list-heading" class="text-sm font-semibold text-[#0F172A]">Deals</h2>
                    <span class="rounded-full bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-600">{{ $deals->total() }} {{ $deals->total() === 1 ? 'record' : 'records' }}</span>
                </div>
                <p class="text-xs text-slate-500">Only transactions with recorded agreement confirmations appear here.</p>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full border-collapse text-left">
                    <thead>
                        <tr class="border-b border-[#E2E8F0] bg-[#F8F9FA] text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                            <th scope="col" class="px-4 py-3.5">Deal ID</th>
                            <th scope="col" class="px-4 py-3.5">Property</th>
                            <th scope="col" class="px-4 py-3.5">Customer</th>
                            <th scope="col" class="px-4 py-3.5">Assigned Agent</th>
                            <th scope="col" class="px-4 py-3.5">Agreed Amount</th>
                            <th scope="col" class="px-4 py-3.5">Status</th>
                            <th scope="col" class="px-4 py-3.5">Created</th>
                            <th scope="col" class="px-4 py-3.5 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#E2E8F0] text-sm">
                        @forelse ($deals as $deal)
                            @php
                                $statusClasses = match ($deal->status) {
                                    'pending' => 'border-amber-200 bg-amber-50 text-amber-700',
                                    'completed' => 'border-emerald-200 bg-emerald-50 text-emerald-700',
                                    'cancelled' => 'border-rose-200 bg-rose-50 text-rose-700',
                                    default => 'border-slate-200 bg-slate-50 text-slate-700',
                                };
                            @endphp
                            <tr class="transition hover:bg-slate-50/80">
                                <td class="whitespace-nowrap px-4 py-3.5 font-mono text-xs font-semibold text-[#0F172A]">#{{ $deal->id }}</td>
                                <td class="max-w-[220px] px-4 py-3.5">
                                    <p class="truncate font-medium text-[#0F172A]">{{ $deal->inquiry?->propertyListing?->property?->title ?: 'Property unavailable' }}</p>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3.5">
                                    <p class="font-medium text-[#0F172A]">{{ $deal->inquiry?->customer?->name ?: 'Customer unavailable' }}</p>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3.5">{{ $deal->agent?->name ?: 'Agent unavailable' }}</td>
                                <td class="whitespace-nowrap px-4 py-3.5 font-medium tabular-nums text-[#0F172A]">{{ number_format((float) $deal->agreed_amount, 2) }} <span class="text-xs text-slate-500">{{ $deal->currency }}</span></td>
                                <td class="whitespace-nowrap px-4 py-3.5">
                                    <span class="inline-flex items-center gap-1.5 rounded-full border px-2.5 py-1 text-xs font-semibold {{ $statusClasses }}">
                                        <span class="h-1.5 w-1.5 rounded-full bg-current"></span>
                                        {{ \Illuminate\Support\Str::headline($deal->status) }}
                                    </span>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3.5 text-xs text-slate-500">{{ $deal->created_at?->copy()->setTimezone('Asia/Yangon')->format('M j, Y') ?? 'Not recorded' }}</td>
                                <td class="whitespace-nowrap px-4 py-3.5 text-right">
                                    <a
                                        href="{{ route('role.deals.show', ['roleSlug' => $roleSlug, 'deal' => $deal->id]) }}"
                                        title="View deal #{{ $deal->id }}"
                                        aria-label="View deal #{{ $deal->id }}"
                                        class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-600 transition-colors hover:bg-slate-50 hover:text-slate-900"
                                    >
                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12s3.5-6.75 9.75-6.75S21.75 12 21.75 12 18.25 18.75 12 18.75 2.25 12 2.25 12Z" />
                                            <circle cx="12" cy="12" r="3" />
                                        </svg>
                                    </a>
                                </td>
                            </tr>
                        @empty
                            @php
                                $isPageOutOfRange = $deals->total() > 0
                                    && $deals->currentPage() > $deals->lastPage();
                                $firstPageUrl = route('role.deals.index', array_merge(
                                    request()->except(['page', 'roleSlug']),
                                    ['roleSlug' => $roleSlug]
                                ));
                            @endphp
                            <tr>
                                <td colspan="8" class="px-4 py-16 text-center">
                                    <div class="mx-auto mb-3 flex h-12 w-12 items-center justify-center rounded-full bg-slate-100 text-slate-400">
                                        <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4" />
                                        </svg>
                                    </div>
                                    @if ($isPageOutOfRange)
                                        <p class="text-sm font-semibold text-[#0F172A]">This page is out of range</p>
                                        <p class="mx-auto mt-1 max-w-sm text-xs text-slate-500">Matching Deals exist, but page {{ $deals->currentPage() }} is beyond the last page ({{ $deals->lastPage() }}).</p>
                                        <a href="{{ $firstPageUrl }}" class="mt-4 inline-flex rounded-lg bg-[#0F172A] px-3.5 py-2 text-xs font-semibold text-white hover:bg-slate-800">Return to first page</a>
                                    @elseif ($deals->total() > 0)
                                        <p class="text-sm font-semibold text-[#0F172A]">No Deals match these filters</p>
                                        <p class="mx-auto mt-1 max-w-sm text-xs text-slate-500">Adjust or reset the filters to see other Deal records.</p>
                                    @else
                                        <p class="text-sm font-semibold text-[#0F172A]">No Deals found</p>
                                        <p class="mx-auto mt-1 max-w-sm text-xs text-slate-500">Deals will appear here after both parties confirm their agreement and a Deal is recorded.</p>
                                    @endif
                                    @if (! $isPageOutOfRange && request()->query())
                                        <a href="{{ route('role.deals.index', ['roleSlug' => $roleSlug]) }}" class="mt-4 inline-flex rounded-lg border border-[#E2E8F0] px-3.5 py-1.5 text-xs font-semibold text-[#0F172A] hover:bg-slate-50">Clear filters</a>
                                    @endif
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="flex flex-col gap-3 border-t border-[#E2E8F0] bg-[#F8F9FA] px-4 py-3.5 text-xs text-slate-600 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    Showing <span class="font-semibold text-[#0F172A]">{{ $deals->firstItem() ?? 0 }}</span>
                    to <span class="font-semibold text-[#0F172A]">{{ $deals->lastItem() ?? 0 }}</span>
                    of <span class="font-semibold text-[#0F172A]">{{ $deals->total() }}</span> Deals
                </div>
                <div>{{ $deals->links() }}</div>
            </div>
        </section>
    </div>
@endsection
