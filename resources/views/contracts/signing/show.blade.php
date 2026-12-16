@extends('layouts.app')

@section('title', 'Review Contract')
@section('description', 'Review the Contract PDF and acknowledgement status.')

@section('content')
    @php
        $inquiry = $contract->deal?->inquiry;
        $customer = $inquiry?->customer;
        $propertyAssignment = $inquiry?->propertyListing?->property?->assignments?->first();
        $currentAgent = $propertyAssignment?->agent;
        $activeRole = \App\Support\AdminDashboardAccess::activeRole(auth()->user());
        $isCustomer = $activeRole?->name === \App\Support\CustomerRole::NAME;
        $currentSignerId = $isCustomer ? $customer?->id : $currentAgent?->id;
        $currentSignerRole = $isCustomer ? \App\Support\CustomerRole::NAME : 'Agent';
        $customerSigned = $contract->signatures->contains(fn ($signature) =>
            $signature->signer_role === \App\Support\CustomerRole::NAME
            && (int) $signature->signer_id === (int) $customer?->id
        );
        $agentSigned = $currentAgent && $contract->signatures->contains(fn ($signature) =>
            $signature->signer_role === 'Agent'
            && (int) $signature->signer_id === (int) $currentAgent->id
        );
        $currentSignerSigned = $currentSignerId && $contract->signatures->contains(fn ($signature) =>
            $signature->signer_role === $currentSignerRole
            && (int) $signature->signer_id === (int) $currentSignerId
        );
        $canSign = $contract->status === 'draft'
            && ! $contract->signed_at
            && filled($contract->document_path)
            && ! $currentSignerSigned;
    @endphp

    <div class="mx-auto max-w-5xl space-y-6 text-[#0F172A]">
        <section class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="text-xs font-semibold uppercase tracking-[0.16em] text-[#9A7A40]">Transactions</p>
                <h1 class="mt-1 text-2xl font-bold tracking-tight sm:text-3xl">Review Contract</h1>
                <p class="mt-2 text-sm leading-6 text-slate-500">{{ $contract->contract_number }}</p>
            </div>
            <a href="{{ route('role.contract-signing.index', ['roleSlug' => $roleSlug]) }}" class="inline-flex min-h-10 items-center justify-center rounded-lg border border-[#E2E8F0] bg-white px-4 text-sm font-semibold text-slate-700 transition hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-[#B49155] focus:ring-offset-2">
                Back to My Contracts
            </a>
        </section>

        @if (session('success'))
            <div role="status" class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">
                {{ session('success') }}
            </div>
        @endif

        @if ($errors->any())
            <div role="alert" class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                {{ $errors->first() }}
            </div>
        @endif

        <section class="overflow-hidden rounded-xl border border-[#E2E8F0] bg-white shadow-sm">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[#E2E8F0] px-4 py-3.5 sm:px-5">
                <div>
                    <h2 class="text-sm font-semibold">Contract summary</h2>
                    <p class="mt-1 text-xs text-slate-500">
                        {{ \Illuminate\Support\Str::headline($contract->contract_type) }}
                        <span class="mx-1.5">·</span>
                        Version {{ $contract->version_number }}
                    </p>
                </div>
                <span @class([
                    'inline-flex rounded-full border px-2.5 py-1 text-xs font-semibold',
                    'border-amber-200 bg-amber-50 text-amber-700' => $contract->status === 'draft',
                    'border-emerald-200 bg-emerald-50 text-emerald-700' => $contract->status === 'signed',
                    'border-slate-200 bg-slate-100 text-slate-700' => ! in_array($contract->status, ['draft', 'signed'], true),
                ])>{{ \Illuminate\Support\Str::headline($contract->status) }}</span>
            </div>
            <dl class="grid gap-5 p-4 sm:grid-cols-2 sm:p-5">
                <div>
                    <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Deal</dt>
                    <dd class="mt-1 text-sm">{{ $contract->deal ? '#'.$contract->deal->id : 'Unavailable' }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Agreed amount</dt>
                    <dd class="mt-1 text-sm">{{ $contract->deal ? number_format((float) $contract->deal->agreed_amount, 2).' '.($contract->deal->currency ?: '') : 'Unavailable' }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Customer acknowledgement</dt>
                    <dd class="mt-1 text-sm">{{ $customerSigned ? 'Signed' : 'Not signed' }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Currently assigned Agent acknowledgement</dt>
                    <dd class="mt-1 text-sm">{{ $currentAgent ? ($agentSigned ? 'Signed' : 'Not signed') : 'No Agent currently assigned' }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Customer</dt>
                    <dd class="mt-1 text-sm">{{ $customer?->name ?: 'Unavailable' }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Currently assigned Agent</dt>
                    <dd class="mt-1 text-sm">{{ $currentAgent?->name ?: 'No Agent currently assigned' }}</dd>
                </div>
            </dl>
        </section>

        <section class="overflow-hidden rounded-xl border border-[#E2E8F0] bg-white shadow-sm">
            <div class="border-b border-[#E2E8F0] px-4 py-3.5 sm:px-5">
                <h2 class="text-sm font-semibold">Contract PDF</h2>
            </div>
            <div class="flex flex-col gap-4 p-4 sm:flex-row sm:items-center sm:justify-between sm:p-5">
                @if (filled($contract->document_path))
                    <p class="text-sm text-slate-600">Review the uploaded PDF before recording your acknowledgement.</p>
                    <div class="flex flex-wrap gap-3">
                        <a href="{{ route('role.contract-signing.documents.view', ['roleSlug' => $roleSlug, 'contract' => $contract->id]) }}" class="inline-flex min-h-10 items-center justify-center rounded-lg border border-[#E2E8F0] bg-white px-4 text-sm font-semibold text-[#0F172A] transition hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-[#B49155] focus:ring-offset-2">View PDF</a>
                        <a href="{{ route('role.contract-signing.documents.download', ['roleSlug' => $roleSlug, 'contract' => $contract->id]) }}" class="inline-flex min-h-10 items-center justify-center rounded-lg bg-[#0F172A] px-4 text-sm font-semibold text-white transition hover:bg-slate-800 focus:outline-none focus:ring-2 focus:ring-[#B49155] focus:ring-offset-2">Download PDF</a>
                    </div>
                @else
                    <p class="text-sm text-slate-600">A PDF must be uploaded before this Contract can be acknowledged.</p>
                @endif
            </div>
        </section>

        <section class="rounded-xl border border-[#E2E8F0] bg-white p-4 shadow-sm sm:p-5">
            <h2 class="text-sm font-semibold">Electronic acknowledgement</h2>
            <p class="mt-2 text-sm leading-6 text-slate-600">By confirming below, you acknowledge that you have reviewed this Contract PDF. This records an electronic acknowledgement; it does not create a handwritten signature.</p>
            @if ($currentSignerSigned)
                <p class="mt-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">Your acknowledgement has been recorded.</p>
            @elseif ($contract->status === 'signed')
                <p class="mt-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">Both required parties have acknowledged this Contract.</p>
            @elseif ($canSign)
                <form method="POST" action="{{ route('role.contract-signing.sign', ['roleSlug' => $roleSlug, 'contract' => $contract->id]) }}" class="mt-4 space-y-4">
                    @csrf
                    <label class="flex items-start gap-3 text-sm leading-6 text-slate-700">
                        <input type="checkbox" name="acknowledgment" value="1" required class="mt-1 rounded border-slate-300 text-[#0F172A] focus:ring-[#B49155]">
                        <span>I have reviewed the uploaded Contract PDF and agree to record my electronic acknowledgement.</span>
                    </label>
                    @error('acknowledgment')
                        <p class="text-sm text-rose-700">{{ $message }}</p>
                    @enderror
                    <button type="submit" class="inline-flex min-h-10 items-center justify-center rounded-lg bg-[#0F172A] px-4 text-sm font-semibold text-white transition hover:bg-slate-800 focus:outline-none focus:ring-2 focus:ring-[#B49155] focus:ring-offset-2">
                        Agree &amp; Sign Contract
                    </button>
                </form>
            @elseif ($currentSignerSigned)
                <p class="mt-4 text-sm text-slate-600">Your acknowledgement has already been recorded.</p>
            @else
                <p class="mt-4 text-sm text-slate-600">This Contract is not currently available for signing.</p>
            @endif
        </section>
    </div>
@endsection
