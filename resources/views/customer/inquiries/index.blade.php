@extends('layouts.app')

@section('title', 'My Inquiries')
@section('description', 'Every property inquiry linked to your account.')

@push('head')
    @include('customer.partials.workspace-styles')
    <style>
        .customer-inquiry-workspace {
            width: 100%;
            max-width: 1280px;
            margin-inline: auto;
        }

        .customer-inquiry-workspace .cw-hero {
            background-color: #0F172A;
            background-image:
                linear-gradient(90deg, rgba(15, 23, 42, 0.78) 0%, rgba(15, 23, 42, 0.56) 58%, rgba(15, 23, 42, 0.3) 100%),
                url("{{ asset('images/inquiry-bg.jpg') }}");
            background-position: center, center 54%;
            background-size: cover, cover;
            background-repeat: no-repeat, no-repeat;
        }

        .customer-inquiry-workspace .cw-panel {
            border-color: #E8E2D8;
            border-radius: 1.1rem;
            box-shadow: 0 12px 32px rgba(15, 23, 42, 0.055), 0 2px 6px rgba(15, 23, 42, 0.025);
        }

        .customer-inquiry-workspace .inquiry-panel-head {
            align-items: center;
            padding: 1.35rem 1.5rem;
            background: linear-gradient(180deg, #FFFDF9 0%, #FFFFFF 100%);
        }

        .customer-inquiry-workspace .inquiry-panel-kicker {
            margin: 0 0 0.35rem;
            color: #A17A35;
            font-size: 0.64rem;
            font-weight: 700;
            letter-spacing: 0.16em;
            text-transform: uppercase;
        }

        .customer-inquiry-workspace .cw-panel-title {
            font-size: 1.12rem;
            letter-spacing: -0.02em;
        }

        .customer-inquiry-workspace .cw-panel-note {
            max-width: 38rem;
            margin-top: 0.35rem;
            line-height: 1.55;
        }

        .customer-inquiry-workspace .inquiry-total {
            display: inline-flex;
            flex: 0 0 auto;
            align-items: baseline;
            gap: 0.35rem;
            padding: 0.55rem 0.8rem;
            border: 1px solid #E8E2D8;
            border-radius: 0.7rem;
            background: #FFFFFF;
            color: #64748B;
            font-size: 0.75rem;
        }

        .customer-inquiry-workspace .inquiry-total strong {
            color: #0F172A;
            font-size: 0.95rem;
            font-weight: 700;
        }

        .customer-inquiry-workspace .inquiry-table {
            table-layout: fixed;
        }

        .customer-inquiry-workspace .inquiry-table th {
            padding-top: 0.8rem;
            padding-bottom: 0.8rem;
            border-bottom: 1px solid #E8E2D8;
            background: #FAF8F4;
            color: #64748B;
            font-size: 0.62rem;
            letter-spacing: 0.13em;
        }

        .customer-inquiry-workspace .inquiry-table th:nth-child(1) { width: 23%; }
        .customer-inquiry-workspace .inquiry-table th:nth-child(2) { width: 31%; }
        .customer-inquiry-workspace .inquiry-table th:nth-child(3) { width: 12%; }
        .customer-inquiry-workspace .inquiry-table th:nth-child(4) { width: 17%; }
        .customer-inquiry-workspace .inquiry-table th:nth-child(5) { width: 17%; }

        .customer-inquiry-workspace .inquiry-table td {
            padding-top: 1rem;
            padding-bottom: 1rem;
            border-top-color: #F1EEE8;
            vertical-align: middle;
        }

        .customer-inquiry-workspace .inquiry-table tbody tr {
            transition: background-color 150ms ease;
        }

        .customer-inquiry-workspace .inquiry-table tbody tr:hover {
            background: #FCFAF6;
        }

        .customer-inquiry-workspace .inquiry-table .cw-inquiry-reference {
            display: inline-flex;
            align-items: center;
            padding: 0.28rem 0.48rem;
            border: 1px solid #EEE6D8;
            border-radius: 0.42rem;
            background: #FAF8F4;
            color: #725722;
            font-size: 0.72rem;
            letter-spacing: 0.015em;
        }

        .customer-inquiry-workspace .inquiry-table .cw-table-subtitle {
            margin-top: 0.32rem;
            line-height: 1.45;
        }

        .customer-inquiry-workspace .cw-inquiry-source {
            color: #94A3B8;
            font-size: 0.8rem;
        }

        .customer-inquiry-workspace .inquiry-table .cw-badge {
            padding: 0.32rem 0.62rem;
            font-size: 0.62rem;
        }

        @media (max-width: 640px) {
            .customer-inquiry-workspace .inquiry-panel-head {
                align-items: flex-start;
                padding: 1.1rem;
            }

            .customer-inquiry-workspace .inquiry-total {
                padding: 0.45rem 0.65rem;
            }
        }
    </style>
@endpush

@section('content')
    @php
        $roleSlug = request()->route('roleSlug');
    @endphp

    <div class="customer-workspace customer-inquiry-workspace">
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
            <div class="cw-panel">
                <div class="cw-panel-head inquiry-panel-head">
                    <div>
                        <p class="inquiry-panel-kicker">Your activity</p>
                        <h2 class="cw-panel-title">Inquiry history</h2>
                        <p class="cw-panel-note">Track each property conversation and review next steps with your advisor.</p>
                    </div>
                    <span class="inquiry-total">
                        <strong>{{ number_format($inquiries->total()) }}</strong>
                        {{ \Illuminate\Support\Str::plural('inquiry', $inquiries->total()) }}
                    </span>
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
                    <table class="cw-table inquiry-table" aria-label="Inquiry history">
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
                                        <span class="cw-table-title cw-inquiry-reference">#INQ-{{ $inquiry['id'] }}</span>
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
                                    <td class="cw-inquiry-source">{{ $inquiry['source'] ? \Illuminate\Support\Str::headline($inquiry['source']) : '—' }}</td>
                                    <td class="cw-nowrap">{{ $inquiry['submitted_at'] ?: '—' }}</td>
                                    <td><x-customer.status-badge :status="$inquiry['status']" /></td>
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
