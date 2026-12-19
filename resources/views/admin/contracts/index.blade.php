@extends('layouts.app')

@section('title', 'Contract Management')
@section('description', 'Review Contract versions and amendments linked to Deals.')

@section('content')
    <div class="space-y-6 text-[#0F172A]">
        <section class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="text-xs font-semibold uppercase tracking-[0.16em] text-[#9A7A40]">Transactions</p>
                <h1 class="mt-1 text-2xl font-bold tracking-tight text-[#0F172A] sm:text-3xl">Contract Management</h1>
                <p class="mt-2 max-w-2xl text-sm leading-6 text-slate-500">Review Contract versions and amendments linked to Deals.</p>
            </div>
            <a href="{{ route('role.contracts.create', ['roleSlug' => $roleSlug]) }}" class="inline-flex min-h-10 items-center justify-center rounded-lg bg-[#0F172A] px-4 text-sm font-semibold text-white transition hover:bg-slate-800 focus:outline-none focus:ring-2 focus:ring-[#B49155] focus:ring-offset-2">
                Create Contract
            </a>
        </section>

        @if (session('success'))
            <div role="status" class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">
                {{ session('success') }}
            </div>
        @endif

        <section class="overflow-hidden rounded-xl border border-[#E2E8F0] bg-white shadow-sm" aria-labelledby="contract-list-heading">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-[#E2E8F0] px-4 py-3.5 sm:px-5">
                <h2 id="contract-list-heading" class="text-sm font-semibold text-[#0F172A]">Contracts</h2>
                <span class="rounded-full bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-600">{{ $contracts->total() }} {{ $contracts->total() === 1 ? 'record' : 'records' }}</span>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full border-collapse text-left">
                    <thead>
                        <tr class="border-b border-[#E2E8F0] bg-[#F8F9FA] text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                            <th scope="col" class="px-4 py-3.5">Contract number</th>
                            <th scope="col" class="px-4 py-3.5">Deal</th>
                            <th scope="col" class="px-4 py-3.5">Property</th>
                            <th scope="col" class="px-4 py-3.5">Customer</th>
                            <th scope="col" class="px-4 py-3.5">Type</th>
                            <th scope="col" class="px-4 py-3.5">Version</th>
                            <th scope="col" class="px-4 py-3.5">Status</th>
                            <th scope="col" class="px-4 py-3.5"><span class="sr-only">Actions</span></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#E2E8F0] text-sm">
                        @forelse ($contracts as $contract)
                            <tr class="transition hover:bg-slate-50/80">
                                <td class="whitespace-nowrap px-4 py-3.5 font-mono text-xs font-semibold text-[#0F172A]">{{ $contract->contract_number }}</td>
                                <td class="whitespace-nowrap px-4 py-3.5 font-medium text-[#0F172A]">#{{ $contract->deal_id }}</td>
                                <td class="px-4 py-3.5">{{ $contract->deal?->inquiry?->propertyListing?->property?->title ?: 'Property unavailable' }}</td>
                                <td class="whitespace-nowrap px-4 py-3.5">{{ $contract->deal?->inquiry?->customer?->name ?: 'Customer unavailable' }}</td>
                                <td class="whitespace-nowrap px-4 py-3.5">{{ \Illuminate\Support\Str::headline($contract->contract_type) }}</td>
                                <td class="whitespace-nowrap px-4 py-3.5">{{ $contract->version_number }}</td>
                                <td class="whitespace-nowrap px-4 py-3.5">
                                    <span @class([
                                        'inline-flex rounded-full border px-2.5 py-1 text-xs font-semibold',
                                        'border-amber-200 bg-amber-50 text-amber-700' => $contract->status === 'draft',
                                        'border-emerald-200 bg-emerald-50 text-emerald-700' => $contract->status === 'signed',
                                        'border-slate-200 bg-slate-100 text-slate-700' => ! in_array($contract->status, ['draft', 'signed'], true),
                                    ])>{{ \Illuminate\Support\Str::headline($contract->status) }}</span>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3.5 text-right">
                                    <a
                                        href="{{ route('role.contracts.show', ['roleSlug' => $roleSlug, 'contract' => $contract->id]) }}"
                                        title="View contract"
                                        aria-label="View contract #{{ $contract->id }}"
                                        class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-600 transition-colors hover:bg-slate-50 hover:text-slate-900 focus:outline-none focus:ring-2 focus:ring-[#B49155] focus:ring-offset-2"
                                    >
                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12s3.5-6.75 9.75-6.75S21.75 12 21.75 12 18.25 18.75 12 18.75 2.25 12 2.25 12Z" />
                                            <circle cx="12" cy="12" r="3" />
                                        </svg>
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-4 py-16 text-center">
                                    <p class="text-sm font-semibold text-[#0F172A]">No Contracts found</p>
                                    <p class="mx-auto mt-1 max-w-sm text-xs text-slate-500">Create an initial draft Contract from a pending or completed Deal.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="flex flex-col gap-3 border-t border-[#E2E8F0] bg-[#F8F9FA] px-4 py-3.5 text-xs text-slate-600 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    Showing <span class="font-semibold text-[#0F172A]">{{ $contracts->firstItem() ?? 0 }}</span>
                    to <span class="font-semibold text-[#0F172A]">{{ $contracts->lastItem() ?? 0 }}</span>
                    of <span class="font-semibold text-[#0F172A]">{{ $contracts->total() }}</span> Contracts
                </div>
                <div>{{ $contracts->links() }}</div>
            </div>
        </section>
    </div>
@endsection
