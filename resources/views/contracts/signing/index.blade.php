@extends('layouts.app')

@section('title', 'My Contracts')
@section('description', 'Review Contracts connected to your account.')

@section('content')
    <div class="space-y-6 text-[#0F172A]">
        <section>
            <p class="text-xs font-semibold uppercase tracking-[0.16em] text-[#9A7A40]">Transactions</p>
            <h1 class="mt-1 text-2xl font-bold tracking-tight sm:text-3xl">My Contracts</h1>
            <p class="mt-2 text-sm leading-6 text-slate-500">Review each Contract and its electronic acknowledgement status.</p>
        </section>

        <section class="overflow-hidden rounded-xl border border-[#E2E8F0] bg-white shadow-sm">
            @if ($contracts->isNotEmpty())
                <div class="divide-y divide-[#E2E8F0]">
                    @foreach ($contracts as $contract)
                        @php
                            $inquiry = $contract->deal?->inquiry;
                            $property = $inquiry?->propertyListing?->property;
                        @endphp
                        <article class="flex flex-col gap-4 p-4 sm:flex-row sm:items-center sm:justify-between sm:px-5">
                            <div class="min-w-0">
                                <p class="font-mono text-sm font-semibold">{{ $contract->contract_number }}</p>
                                <p class="mt-1 truncate text-sm text-slate-600">{{ $property?->title ?: 'Property details unavailable' }}</p>
                                <p class="mt-1 text-xs text-slate-500">
                                    {{ \Illuminate\Support\Str::headline($contract->contract_type) }}
                                    <span class="mx-1.5">·</span>
                                    {{ \Illuminate\Support\Str::headline($contract->status) }}
                                </p>
                            </div>
                            <a href="{{ route('role.contract-signing.show', ['roleSlug' => $roleSlug, 'contract' => $contract->id]) }}" class="inline-flex min-h-10 shrink-0 items-center justify-center rounded-lg bg-[#0F172A] px-4 text-sm font-semibold text-white transition hover:bg-slate-800 focus:outline-none focus:ring-2 focus:ring-[#B49155] focus:ring-offset-2">
                                Review Contract
                            </a>
                        </article>
                    @endforeach
                </div>
                <div class="border-t border-[#E2E8F0] px-4 py-3 sm:px-5">
                    {{ $contracts->links() }}
                </div>
            @else
                <p class="px-5 py-8 text-center text-sm text-slate-500">There are no Contracts available for your account.</p>
            @endif
        </section>
    </div>
@endsection
