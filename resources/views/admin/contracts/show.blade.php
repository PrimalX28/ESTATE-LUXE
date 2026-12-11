@extends('layouts.app')

@section('title', 'Contract Details')
@section('description', 'Review the complete details of this Contract.')

@section('content')
    @php
        $deal = $contract->deal;
        $inquiry = $deal?->inquiry;
        $customer = $inquiry?->customer;
        $listing = $inquiry?->propertyListing;
        $property = $listing?->property;
        $address = $property?->address;
        $addressParts = collect([
            $address?->address_line,
            $address?->unit,
            $address?->house_number,
            $address?->building_name,
            $address?->street_name,
            $address?->block,
            $address?->ward?->name,
            $address?->ward?->township?->name,
            $address?->ward?->township?->district?->name,
            $address?->ward?->township?->district?->stateRegion?->name,
            $address?->ward?->township?->district?->stateRegion?->country?->name,
            $address?->postal_code,
        ])->filter(fn ($part) => filled($part))->unique()->values();
    @endphp

    <div class="space-y-6 text-[#0F172A]">
        <section class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="text-xs font-semibold uppercase tracking-[0.16em] text-[#9A7A40]">Transactions</p>
                <h1 class="mt-1 text-2xl font-bold tracking-tight text-[#0F172A] sm:text-3xl">Contract Details</h1>
                <p class="mt-2 text-sm leading-6 text-slate-500">Complete information for {{ $contract->contract_number }}.</p>
            </div>
            <div class="flex flex-wrap gap-3">
                <form method="POST" action="{{ route('role.contracts.amendments.store', ['roleSlug' => $roleSlug, 'contract' => $contract->id]) }}">
                    @csrf
                    <button type="submit" class="inline-flex min-h-10 items-center justify-center rounded-lg bg-[#0F172A] px-4 text-sm font-semibold text-white transition hover:bg-slate-800 focus:outline-none focus:ring-2 focus:ring-[#B49155] focus:ring-offset-2">
                        Create Amendment
                    </button>
                </form>
                <a href="{{ route('role.contracts.index', ['roleSlug' => $roleSlug]) }}" class="inline-flex min-h-10 items-center justify-center rounded-lg border border-[#E2E8F0] bg-white px-4 text-sm font-semibold text-slate-700 transition hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-[#B49155] focus:ring-offset-2">
                    Back to Contracts
                </a>
            </div>
        </section>

        @if (session('success'))
            <div role="status" class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">
                {{ session('success') }}
            </div>
        @endif

        @if ($errors->has('document'))
            <div role="alert" class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                {{ $errors->first('document') }}
            </div>
        @endif
        @if ($errors->has('amendment'))
            <div role="alert" class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                {{ $errors->first('amendment') }}
            </div>
        @endif

        <section class="overflow-hidden rounded-xl border border-[#E2E8F0] bg-white shadow-sm" aria-labelledby="contract-document-heading">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[#E2E8F0] px-4 py-3.5 sm:px-5">
                <h2 id="contract-document-heading" class="text-sm font-semibold text-[#0F172A]">Contract document</h2>
                @if (filled($contract->document_path))
                    <span class="inline-flex rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-700">Uploaded</span>
                @else
                    <span class="inline-flex rounded-full border border-slate-200 bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-700">Not uploaded</span>
                @endif
            </div>
            <div class="flex flex-col gap-4 p-4 sm:flex-row sm:items-center sm:justify-between sm:p-5">
                @if (filled($contract->document_path))
                    <p class="text-sm text-slate-600">A PDF document is securely stored for this Contract.</p>
                    <div class="flex flex-wrap gap-3">
                        <a href="{{ route('role.contracts.documents.view', ['roleSlug' => $roleSlug, 'contract' => $contract->id]) }}" class="inline-flex min-h-10 items-center justify-center rounded-lg border border-[#E2E8F0] bg-white px-4 text-sm font-semibold text-[#0F172A] transition hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-[#B49155] focus:ring-offset-2">
                            View PDF
                        </a>
                        <a href="{{ route('role.contracts.documents.download', ['roleSlug' => $roleSlug, 'contract' => $contract->id]) }}" class="inline-flex min-h-10 items-center justify-center rounded-lg bg-[#0F172A] px-4 text-sm font-semibold text-white transition hover:bg-slate-800 focus:outline-none focus:ring-2 focus:ring-[#B49155] focus:ring-offset-2">
                            Download PDF
                        </a>
                    </div>
                @else
                    <form method="POST" action="{{ route('role.contracts.documents.store', ['roleSlug' => $roleSlug, 'contract' => $contract->id]) }}" enctype="multipart/form-data" class="flex w-full flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                        @csrf
                        <label for="document" class="block flex-1">
                            <span class="mb-1.5 block text-sm font-medium text-[#0F172A]">Upload PDF</span>
                            <input id="document" name="document" type="file" accept=".pdf,application/pdf" required class="block w-full rounded-lg border border-[#E2E8F0] bg-[#F8F9FA] text-sm text-slate-700 file:mr-3 file:border-0 file:bg-slate-100 file:px-3 file:py-2.5 file:text-sm file:font-semibold file:text-[#0F172A] focus:outline-none focus:ring-2 focus:ring-[#B49155]">
                            <span class="mt-1.5 block text-xs text-slate-500">PDF only. Maximum file size: 10 MB. Documents cannot be replaced.</span>
                            @error('document')
                                <span class="mt-1.5 block text-sm text-rose-700">{{ $message }}</span>
                            @enderror
                        </label>
                        <button type="submit" class="inline-flex min-h-10 items-center justify-center rounded-lg bg-[#0F172A] px-4 text-sm font-semibold text-white transition hover:bg-slate-800 focus:outline-none focus:ring-2 focus:ring-[#B49155] focus:ring-offset-2">
                            Upload Document
                        </button>
                    </form>
                @endif
            </div>
        </section>

        <section class="overflow-hidden rounded-xl border border-[#E2E8F0] bg-white shadow-sm" aria-labelledby="contract-version-heading">
            <div class="border-b border-[#E2E8F0] px-4 py-3.5 sm:px-5">
                <h2 id="contract-version-heading" class="text-sm font-semibold text-[#0F172A]">Contract version history</h2>
                <p class="mt-1 text-xs text-slate-500">Each amendment is a separate Contract version; previous versions and their signatures are preserved.</p>
            </div>
            <div class="space-y-4 p-4 sm:p-5">
                <div>
                    <h3 class="text-xs font-semibold uppercase tracking-wide text-slate-500">Amends</h3>
                    @if ($contract->amendsContract)
                        <a href="{{ route('role.contracts.show', ['roleSlug' => $roleSlug, 'contract' => $contract->amendsContract->id]) }}" class="mt-1 inline-flex text-sm font-semibold text-[#0F172A] underline decoration-[#B49155] underline-offset-4 hover:text-[#9A7A40]">
                            {{ $contract->amendsContract->contract_number }} · Version {{ $contract->amendsContract->version_number }}
                        </a>
                    @else
                        <p class="mt-1 text-sm text-slate-600">This is an original Contract version.</p>
                    @endif
                </div>
                <div>
                    <h3 class="text-xs font-semibold uppercase tracking-wide text-slate-500">Amendments</h3>
                    @if ($contract->amendments->isNotEmpty())
                        <ul class="mt-1 space-y-2">
                            @foreach ($contract->amendments as $amendment)
                                <li>
                                    <a href="{{ route('role.contracts.show', ['roleSlug' => $roleSlug, 'contract' => $amendment->id]) }}" class="text-sm font-semibold text-[#0F172A] underline decoration-[#B49155] underline-offset-4 hover:text-[#9A7A40]">
                                        {{ $amendment->contract_number }} · Version {{ $amendment->version_number }}
                                    </a>
                                    <span class="ml-2 text-xs text-slate-500">{{ \Illuminate\Support\Str::headline($amendment->status) }}</span>
                                </li>
                            @endforeach
                        </ul>
                    @else
                        <p class="mt-1 text-sm text-slate-600">No amendments have been created from this Contract.</p>
                    @endif
                </div>
                <p class="border-t border-[#E2E8F0] pt-4 text-xs leading-5 text-slate-500">Creating an amendment does not modify this Contract, its PDF, status, signed date, or acknowledgement history.</p>
            </div>
        </section>

        <section class="overflow-hidden rounded-xl border border-[#E2E8F0] bg-white shadow-sm" aria-labelledby="contract-signatures-heading">
            <div class="border-b border-[#E2E8F0] px-4 py-3.5 sm:px-5">
                <h2 id="contract-signatures-heading" class="text-sm font-semibold text-[#0F172A]">Electronic acknowledgement history</h2>
                <p class="mt-1 text-xs text-slate-500">Recorded acknowledgements are read-only and do not include handwritten signature images.</p>
            </div>
            @if ($contract->signatures->isNotEmpty())
                <div class="divide-y divide-[#E2E8F0]">
                    @foreach ($contract->signatures as $signature)
                        <div class="flex flex-col gap-1 px-4 py-3.5 sm:flex-row sm:items-center sm:justify-between sm:px-5">
                            <div>
                                <p class="text-sm font-semibold text-[#0F172A]">{{ $signature->signer?->name ?: 'Unavailable signer' }}</p>
                                <p class="mt-0.5 text-xs text-slate-500">{{ $signature->signer?->email ?: 'Email unavailable' }}</p>
                            </div>
                            <div class="text-sm text-slate-600 sm:text-right">
                                <p>{{ \Illuminate\Support\Str::headline($signature->signer_role) }}</p>
                                <p class="mt-0.5 text-xs text-slate-500">{{ $signature->signed_at?->format('M j, Y g:i A') ?? 'Timestamp unavailable' }}</p>
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <p class="px-4 py-5 text-sm text-slate-500 sm:px-5">No electronic acknowledgements have been recorded.</p>
            @endif
        </section>

        <section class="overflow-hidden rounded-xl border border-[#E2E8F0] bg-white shadow-sm" aria-labelledby="contract-information-heading">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[#E2E8F0] px-4 py-3.5 sm:px-5">
                <h2 id="contract-information-heading" class="text-sm font-semibold text-[#0F172A]">Contract information</h2>
                <span @class([
                    'inline-flex rounded-full border px-2.5 py-1 text-xs font-semibold',
                    'border-amber-200 bg-amber-50 text-amber-700' => $contract->status === 'draft',
                    'border-emerald-200 bg-emerald-50 text-emerald-700' => $contract->status === 'signed',
                    'border-slate-200 bg-slate-100 text-slate-700' => ! in_array($contract->status, ['draft', 'signed'], true),
                ])>{{ \Illuminate\Support\Str::headline($contract->status) }}</span>
            </div>
            <dl class="grid gap-x-6 gap-y-5 p-4 sm:grid-cols-2 sm:p-5 lg:grid-cols-3">
                <div>
                    <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Contract number</dt>
                    <dd class="mt-1 font-mono text-sm font-semibold">{{ $contract->contract_number }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Contract type</dt>
                    <dd class="mt-1 text-sm">{{ \Illuminate\Support\Str::headline($contract->contract_type) }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Version number</dt>
                    <dd class="mt-1 text-sm">{{ $contract->version_number }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Start date</dt>
                    <dd class="mt-1 text-sm">{{ $contract->start_date?->format('M j, Y') ?? 'Not set' }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">End date</dt>
                    <dd class="mt-1 text-sm">{{ $contract->end_date?->format('M j, Y') ?? 'Not set' }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Signed date</dt>
                    <dd class="mt-1 text-sm">{{ $contract->signed_at?->format('M j, Y') ?? 'Not signed' }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Created date</dt>
                    <dd class="mt-1 text-sm">{{ $contract->created_at?->format('M j, Y') ?? 'Unavailable' }}</dd>
                </div>
                <div class="sm:col-span-2 lg:col-span-3">
                    <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Notes</dt>
                    <dd class="mt-1 whitespace-pre-line text-sm leading-6">{{ $contract->notes ?: 'No notes provided.' }}</dd>
                </div>
            </dl>
        </section>

        <section class="grid gap-6 lg:grid-cols-2">
            <div class="overflow-hidden rounded-xl border border-[#E2E8F0] bg-white shadow-sm" aria-labelledby="deal-information-heading">
                <div class="border-b border-[#E2E8F0] px-4 py-3.5 sm:px-5">
                    <h2 id="deal-information-heading" class="text-sm font-semibold text-[#0F172A]">Deal information</h2>
                </div>
                <dl class="grid gap-x-6 gap-y-5 p-4 sm:grid-cols-2 sm:p-5">
                    <div>
                        <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Deal ID</dt>
                        <dd class="mt-1 text-sm">{{ $deal ? '#'.$deal->id : 'Unavailable' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Deal status</dt>
                        <dd class="mt-1 text-sm">{{ $deal?->status ? \Illuminate\Support\Str::headline($deal->status) : 'Unavailable' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Agreed amount</dt>
                        <dd class="mt-1 text-sm">{{ $deal ? number_format((float) $deal->agreed_amount, 2).' '.($deal->currency ?: '') : 'Unavailable' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Currency</dt>
                        <dd class="mt-1 text-sm">{{ $deal?->currency ?: 'Unavailable' }}</dd>
                    </div>
                </dl>
            </div>

            <div class="overflow-hidden rounded-xl border border-[#E2E8F0] bg-white shadow-sm" aria-labelledby="customer-information-heading">
                <div class="border-b border-[#E2E8F0] px-4 py-3.5 sm:px-5">
                    <h2 id="customer-information-heading" class="text-sm font-semibold text-[#0F172A]">Customer information</h2>
                </div>
                <dl class="grid gap-x-6 gap-y-5 p-4 sm:grid-cols-2 sm:p-5">
                    <div>
                        <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Customer name</dt>
                        <dd class="mt-1 text-sm">{{ $customer?->name ?: 'Unavailable' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Customer email</dt>
                        <dd class="mt-1 break-all text-sm">{{ $customer?->email ?: 'Unavailable' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Customer phone</dt>
                        <dd class="mt-1 text-sm">{{ $customer?->phone ?: 'Not provided' }}</dd>
                    </div>
                </dl>
            </div>

            <div class="overflow-hidden rounded-xl border border-[#E2E8F0] bg-white shadow-sm" aria-labelledby="agent-information-heading">
                <div class="border-b border-[#E2E8F0] px-4 py-3.5 sm:px-5">
                    <h2 id="agent-information-heading" class="text-sm font-semibold text-[#0F172A]">Agent information</h2>
                </div>
                <dl class="grid gap-x-6 gap-y-5 p-4 sm:grid-cols-2 sm:p-5">
                    <div>
                        <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Assigned Agent</dt>
                        <dd class="mt-1 text-sm">{{ $deal?->agent?->name ?: 'Unavailable' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Agent email</dt>
                        <dd class="mt-1 break-all text-sm">{{ $deal?->agent?->email ?: 'Unavailable' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Agent phone</dt>
                        <dd class="mt-1 text-sm">{{ $deal?->agent?->phone ?: 'Not provided' }}</dd>
                    </div>
                </dl>
            </div>

            <div class="overflow-hidden rounded-xl border border-[#E2E8F0] bg-white shadow-sm" aria-labelledby="property-information-heading">
                <div class="border-b border-[#E2E8F0] px-4 py-3.5 sm:px-5">
                    <h2 id="property-information-heading" class="text-sm font-semibold text-[#0F172A]">Property information</h2>
                </div>
                <dl class="grid gap-x-6 gap-y-5 p-4 sm:grid-cols-2 sm:p-5">
                    <div class="sm:col-span-2">
                        <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Property title</dt>
                        <dd class="mt-1 text-sm">{{ $property?->title ?: 'Unavailable' }}</dd>
                    </div>
                    <div class="sm:col-span-2">
                        <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Property address</dt>
                        <dd class="mt-1 text-sm">{{ $addressParts->isNotEmpty() ? $addressParts->implode(', ') : 'Not provided' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Listing purpose</dt>
                        <dd class="mt-1 text-sm">{{ $listing?->purpose ? \Illuminate\Support\Str::headline($listing->purpose) : 'Unavailable' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Listing price</dt>
                        <dd class="mt-1 text-sm">{{ $listing ? number_format((float) $listing->price, 2).' '.($listing->currency ?: '') : 'Unavailable' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Listing currency</dt>
                        <dd class="mt-1 text-sm">{{ $listing?->currency ?: 'Unavailable' }}</dd>
                    </div>
                </dl>
            </div>
        </section>
    </div>
@endsection
