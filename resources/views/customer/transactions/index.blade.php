@extends('layouts.app')

@section('title', 'My Transactions')
@section('description', 'Invoices and payments linked to your account.')

@push('head')
    @include('customer.partials.workspace-styles')
@endpush

@section('content')
    @php
        $roleSlug = request()->route('roleSlug');
    @endphp

    <div class="customer-workspace">
        <section class="cw-hero" aria-labelledby="transactions-heading">
            <div>
                <p class="cw-eyebrow">
                    <span class="cw-eyebrow-line" aria-hidden="true"></span>
                    Financial overview
                </p>
                <h1 id="transactions-heading" class="cw-title">My Transactions</h1>
                <p class="cw-subtitle">
                    A clear record of invoices and payments connected to your property journey.
                    All amounts are shown in the currency recorded on each document.
                </p>
            </div>

            <div class="cw-hero-actions">
                <a href="{{ route('role.properties.index', ['roleSlug' => $roleSlug]) }}" class="cw-button">
                    Browse residences
                    <x-icon name="arrow-right" class="h-4 w-4" />
                </a>
            </div>
        </section>

        @if ($invoices->isEmpty() && $payments->isEmpty())
            <div class="cw-empty">
                <span class="cw-empty-icon">
                    <x-icon name="receipt" class="h-5 w-5" />
                </span>
                <h2>No transactions yet</h2>
                <p>
                    Invoices and payments will appear here once an offer progresses to a
                    transaction.
                </p>
                <a href="{{ route('role.properties.index', ['roleSlug' => $roleSlug]) }}" class="cw-button">
                    Explore properties
                </a>
            </div>
        @else
            <div class="cw-meta">
                <p>
                    <strong>{{ number_format($invoices->total()) }}</strong>
                    {{ \Illuminate\Support\Str::plural('invoice', $invoices->total()) }}
                    · {{ number_format($payments->count()) }}
                    {{ \Illuminate\Support\Str::plural('payment', $payments->count()) }}
                </p>
            </div>

            <div class="cw-panel">
                <div class="cw-panel-head">
                    <div>
                        <h2 class="cw-panel-title">Invoices</h2>
                        <p class="cw-panel-note">Amounts due and payment progress for your transactions.</p>
                    </div>
                </div>

                @if ($invoices->isEmpty())
                    <div class="cw-empty" style="border: 0; border-radius: 0; box-shadow: none;">
                        <p>No invoices have been issued for your account yet.</p>
                    </div>
                @else
                    <div class="cw-table-wrap">
                        <table class="cw-table">
                            <thead>
                                <tr>
                                    <th scope="col">Invoice</th>
                                    <th scope="col">Property</th>
                                    <th scope="col">Issued</th>
                                    <th scope="col">Due</th>
                                    <th scope="col">Total</th>
                                    <th scope="col">Paid</th>
                                    <th scope="col">Balance</th>
                                    <th scope="col">Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($invoices as $invoice)
                                    <tr>
                                        <td>
                                            <span class="cw-table-title">{{ $invoice['invoice_number'] }}</span>
                                        </td>
                                        <td>
                                            @if ($invoice['property_url'])
                                                <a href="{{ $invoice['property_url'] }}" class="cw-table-title">
                                                    {{ $invoice['property_title'] }}
                                                </a>
                                            @else
                                                <span class="cw-table-title">{{ $invoice['property_title'] ?: 'Property unavailable' }}</span>
                                            @endif
                                        </td>
                                        <td class="cw-nowrap">{{ $invoice['issued_at'] ?: '—' }}</td>
                                        <td class="cw-nowrap">{{ $invoice['due_at'] ?: '—' }}</td>
                                        <td class="cw-nowrap">{{ $invoice['currency'] }} {{ number_format($invoice['total'], 2) }}</td>
                                        <td class="cw-nowrap">{{ $invoice['currency'] }} {{ number_format($invoice['paid'], 2) }}</td>
                                        <td class="cw-nowrap">{{ $invoice['currency'] }} {{ number_format($invoice['balance'], 2) }}</td>
                                        <td><x-customer.status-badge :status="$invoice['status']" /></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif

                @if ($invoices->hasPages())
                    <div class="cw-pagination" style="padding: 1rem;">
                        {{ $invoices->links() }}
                    </div>
                @endif
            </div>

            <div class="cw-panel">
                <div class="cw-panel-head">
                    <div>
                        <h2 class="cw-panel-title">Payments</h2>
                        <p class="cw-panel-note">Payments recorded against the invoices shown above.</p>
                    </div>
                </div>

                @if ($payments->isEmpty())
                    <div class="cw-empty" style="border: 0; border-radius: 0; box-shadow: none;">
                        <p>No payments have been recorded yet.</p>
                    </div>
                @else
                    <div class="cw-table-wrap">
                        <table class="cw-table">
                            <thead>
                                <tr>
                                    <th scope="col">Date</th>
                                    <th scope="col">Invoice</th>
                                    <th scope="col">Type</th>
                                    <th scope="col">Method</th>
                                    <th scope="col">Reference</th>
                                    <th scope="col">Amount</th>
                                    <th scope="col">Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($payments as $payment)
                                    <tr>
                                        <td class="cw-nowrap">{{ $payment['paid_at'] ?: '—' }}</td>
                                        <td>
                                            <span class="cw-table-title">{{ $payment['invoice_number'] }}</span>
                                        </td>
                                        <td>{{ \Illuminate\Support\Str::headline($payment['type']) }}</td>
                                        <td>{{ \Illuminate\Support\Str::headline($payment['method']) }}</td>
                                        <td>{{ $payment['reference'] ?: '—' }}</td>
                                        <td class="cw-nowrap">{{ $payment['currency'] }} {{ number_format($payment['amount'], 2) }}</td>
                                        <td><x-customer.status-badge :status="$payment['status']" /></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        @endif
    </div>
@endsection
