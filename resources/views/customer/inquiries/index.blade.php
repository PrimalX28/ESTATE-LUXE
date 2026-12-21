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
            <div class="cw-meta">
                <p>
                    <strong>{{ number_format($inquiries->total()) }}</strong>
                    {{ \Illuminate\Support\Str::plural('inquiry', $inquiries->total()) }}
                </p>
            </div>

            <div class="cw-panel">
                <div class="cw-panel-head">
                    <div>
                        <h2 class="cw-panel-title">Inquiry history</h2>
                        <p class="cw-panel-note">Review your inquiries and confirm transaction terms when you and your Agent agree.</p>
                    </div>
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
                    <table class="cw-table">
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
                                        <span class="cw-table-title">#INQ-{{ $inquiry['id'] }}</span>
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
                                    <td>{{ $inquiry['source'] ? \Illuminate\Support\Str::headline($inquiry['source']) : '—' }}</td>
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
