@php
    $isAdminInquiryView = ($activeRole?->name ?? null) === 'Admin';
    $isAgentInquiryView = ($activeRole?->name ?? null) === 'Agent';
    $showCustomerReplyModal = $isAgentInquiryView
        && old('email_reply_form') === '1';
@endphp

@extends('layouts.app')

@section('title', $isAgentInquiryView ? 'My Inquiries' : 'Inquiry Management')
@section('description', $isAgentInquiryView
    ? 'Follow up with customers who have inquiries about your assigned properties.'
    : 'Manage customer inquiries, review property interests, and assign agents.')

@push('head')
    <!-- Google Fonts: Plus Jakarta Sans & Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Plus+Jakarta+Sans:wght@500;600;700&display=swap" rel="stylesheet">
    <style>
        #inquiry-customer-reply-modal {
            width: min(48rem, calc(100vw - 2rem));
            max-width: calc(100vw - 2rem);
            max-height: calc(100dvh - 2rem);
            margin: auto;
            overflow-y: auto;
            padding: 0;
            border: 1px solid #E8E0D2;
            border-top: 3px solid #C6A15B;
            border-radius: 1.4rem;
            background: linear-gradient(145deg, #FFFEFC 0%, #FFFFFF 72%);
            color: #172033;
            box-shadow: 0 32px 90px rgba(15, 23, 42, 0.26);
        }

        #inquiry-customer-reply-modal::backdrop {
            background: rgba(15, 23, 42, 0.68);
            backdrop-filter: blur(6px);
        }

        #inquiry-customer-reply-modal .reply-modal-header {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 1rem;
            padding: clamp(1.35rem, 4vw, 2.5rem) clamp(1.35rem, 4vw, 2.5rem) 0;
            border: 0;
            background: transparent;
        }

        #inquiry-customer-reply-modal .reply-modal-eyebrow {
            margin: 0 0 0.45rem;
            color: #94723D;
            font-size: 0.65rem;
            font-weight: 700;
            letter-spacing: 0.19em;
            line-height: 1.4;
            text-transform: uppercase;
        }

        #inquiry-customer-reply-modal .reply-modal-title {
            margin: 0;
            color: #172033;
            font-family: Georgia, "Times New Roman", serif;
            font-size: clamp(1.45rem, 3vw, 1.8rem);
            font-weight: 600;
            letter-spacing: -0.025em;
            line-height: 1.2;
        }

        #inquiry-customer-reply-modal .reply-modal-description {
            margin: 0.4rem 0 0;
            color: #6B788B;
            font-size: 0.88rem;
            line-height: 1.6;
        }

        #inquiry-customer-reply-modal .reply-modal-close {
            display: inline-flex;
            width: 40px;
            height: 40px;
            min-width: 40px;
            min-height: 40px;
            flex: 0 0 40px;
            align-items: center;
            justify-content: center;
            padding: 0;
            border: 1px solid #E8E0D2;
            border-radius: 999px;
            background: #FAF8F4;
            color: #172033;
            font-size: 1.4rem;
            line-height: 1;
            transition: background-color 160ms ease, border-color 160ms ease, color 160ms ease;
        }

        #inquiry-customer-reply-modal .reply-modal-close:hover {
            border-color: rgba(198, 161, 91, 0.55);
            background: #F3EBDD;
            color: #806332;
        }

        #inquiry-customer-reply-modal .reply-modal-close:focus-visible,
        #inquiry-customer-reply-modal .reply-modal-action:focus-visible {
            outline: 3px solid rgba(198, 161, 91, 0.48);
            outline-offset: 2px;
        }

        #inquiry-customer-reply-modal .reply-modal-form {
            display: grid;
            gap: 1rem;
            margin: 0;
            padding: 1rem clamp(1.35rem, 4vw, 2.5rem) clamp(1.35rem, 4vw, 2.5rem);
        }

        #inquiry-customer-reply-modal .reply-modal-label {
            display: block;
            margin-bottom: 0.55rem;
            color: #394354;
            font-size: 0.69rem;
            font-weight: 800;
            letter-spacing: 0.1em;
            text-transform: uppercase;
        }

        #inquiry-customer-reply-modal .reply-modal-control {
            display: block;
            width: 100%;
            min-height: 3.25rem;
            padding: 0.85rem 0.95rem;
            border: 1px solid #E7E1D7;
            border-radius: 0.85rem;
            background: #FFFFFF;
            color: #172033;
            font: inherit;
            font-size: 0.92rem;
            box-shadow: 0 2px 6px rgba(15, 23, 42, 0.025);
            transition: border-color 160ms ease, box-shadow 160ms ease;
        }

        #inquiry-customer-reply-modal .reply-modal-control[readonly] {
            background: #F8F6F1;
            color: #6B788B;
        }

        #inquiry-customer-reply-modal .reply-modal-control:focus {
            outline: none;
            border-color: #B9965C;
            box-shadow: 0 0 0 4px rgba(198, 161, 91, 0.16);
        }

        #inquiry-customer-reply-modal textarea.reply-modal-control {
            min-height: 14rem;
            resize: vertical;
            line-height: 1.6;
        }

        #inquiry-customer-reply-modal .reply-modal-actions {
            display: flex;
            flex-wrap: wrap;
            justify-content: flex-end;
            gap: 0.75rem;
            margin-top: 0.2rem;
            padding-top: 1rem;
            border-top: 1px solid #EEE7DB;
        }

        #inquiry-customer-reply-modal .reply-modal-action {
            display: inline-flex;
            min-height: 2.85rem;
            align-items: center;
            justify-content: center;
            padding: 0.65rem 1rem;
            border: 1px solid #E7E1D7;
            border-radius: 0.8rem;
            background: #FFFFFF;
            color: #172033;
            font-size: 0.82rem;
            font-weight: 700;
            line-height: 1.35;
            transition: background-color 160ms ease, border-color 160ms ease, color 160ms ease;
        }

        #inquiry-customer-reply-modal .reply-modal-action:hover {
            border-color: #C6A15B;
            background: #FAF8F4;
        }

        #inquiry-customer-reply-modal .reply-modal-submit {
            border-color: #172033;
            background: #172033;
            color: #FFFFFF;
            box-shadow: 0 6px 14px rgba(23, 32, 51, 0.12);
        }

        #inquiry-customer-reply-modal .reply-modal-submit:hover {
            border-color: #263650;
            background: #263650;
            color: #FFFFFF;
        }

        .inquiry-management-page .inquiry-kpi-summary > [data-kpi-tone] {
            border-color: #35465c;
            background: linear-gradient(145deg, #1b2a40, #142136);
            box-shadow: 0 12px 30px rgba(2, 6, 23, 0.18);
        }

        .inquiry-management-page .inquiry-kpi-summary > [data-kpi-tone="gold"] {
            border-color: #8c7545;
            background: linear-gradient(145deg, #393323, #222638);
        }

        .inquiry-management-page .inquiry-kpi-summary > [data-kpi-tone="sky"] {
            border-color: #345d8d;
            background: linear-gradient(145deg, #1c385e, #17263f);
        }

        .inquiry-management-page .inquiry-kpi-summary > [data-kpi-tone="emerald"] {
            border-color: #287363;
            background: linear-gradient(145deg, #16463f, #172c3a);
        }

        .inquiry-management-page .inquiry-kpi-summary > [data-kpi-tone="rose"] {
            border-color: #7a4055;
            background: linear-gradient(145deg, #3b2436, #25243a);
        }

        .inquiry-management-page .inquiry-kpi-summary > [data-kpi-tone]:hover {
            filter: brightness(1.1);
        }

        .inquiry-management-page .inquiry-kpi-summary > [data-kpi-tone] .admin-inquiry-kpi-label {
            color: #c3cfdd;
        }

        .inquiry-management-page .inquiry-kpi-summary > [data-kpi-tone] .admin-inquiry-kpi-value {
            color: #fff;
        }

        .inquiry-management-page .inquiry-kpi-summary > [data-kpi-tone] .admin-inquiry-kpi-note {
            color: #c0ccdc;
        }

        .inquiry-management-page .inquiry-kpi-summary > [data-kpi-tone] .admin-inquiry-kpi-icon {
            border: 1px solid currentColor;
            background: rgba(255, 255, 255, 0.08);
            color: #f4c95d;
        }

        .inquiry-management-page .inquiry-kpi-summary > [data-kpi-tone="sky"] .admin-inquiry-kpi-icon,
        .inquiry-management-page .inquiry-kpi-summary > [data-kpi-tone="sky"] .admin-inquiry-kpi-dot {
            color: #69aefb;
        }

        .inquiry-management-page .inquiry-kpi-summary > [data-kpi-tone="emerald"] .admin-inquiry-kpi-icon,
        .inquiry-management-page .inquiry-kpi-summary > [data-kpi-tone="emerald"] .admin-inquiry-kpi-dot {
            color: #55d6a6;
        }

        .inquiry-management-page .inquiry-kpi-summary > [data-kpi-tone="rose"] .admin-inquiry-kpi-icon,
        .inquiry-management-page .inquiry-kpi-summary > [data-kpi-tone="rose"] .admin-inquiry-kpi-dot {
            color: #ff8ea1;
        }

        .inquiry-management-page .inquiry-kpi-summary > [data-kpi-tone="gold"] .admin-inquiry-kpi-dot {
            color: #f4c95d;
        }

        .inquiry-management-page .inquiry-kpi-summary > [data-kpi-tone] .admin-inquiry-kpi-dot {
            background: currentColor;
        }
    </style>
@endpush

@section('content')
    <div @class([
        'inquiry-management-page space-y-6 bg-[#F8F9FA] text-[#0F172A] antialiased selection:bg-[#C6A15B]/20 selection:text-[#0F172A]',
        '-mt-2 sm:-mt-4 lg:-mt-6' => $isAdminInquiryView,
    ])>

                <!-- Flash Alert Banner (Session Success / Validation Feedback) -->
                <div id="flash-banner" class="hidden rounded-lg border px-4 py-3 flex items-center justify-between gap-3 transition-all" role="status">
                    <div class="flex items-center gap-2.5 text-sm">
                        <span id="flash-icon"></span>
                        <span id="flash-message" class="font-medium"></span>
                    </div>
                    <button type="button" onclick="hideFlash()" class="p-1 rounded hover:bg-black/5 text-current opacity-70 hover:opacity-100" aria-label="Dismiss notification">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>

                @if ($errors->any())
                    <div class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800" role="alert">
                        <p class="font-semibold">Please correct the following errors:</p>
                        <ul class="mt-1 list-disc space-y-1 pl-5">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @if ($isAgentInquiryView)
                    <div class="flex items-center justify-end gap-3">
                        <span class="hidden text-xs text-[#64748B] sm:block">{{ now()->format('l, F j, Y') }}</span>
                    </div>
                @endif

                @if ($isAgentInquiryView)
                    <section aria-label="My Inquiry Summary" class="inquiry-kpi-summary grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-3">
                        @foreach ([
                            ['label' => 'Assigned Inquiries', 'value' => $statistics['total_inquiries'] ?? 0, 'status' => null, 'icon' => 'layers', 'kpiTone' => 'gold'],
                            ['label' => 'New', 'value' => $statistics['new_inquiries'] ?? 0, 'status' => 'new', 'icon' => 'clock-3', 'kpiTone' => 'sky'],
                            ['label' => 'Contacted', 'value' => $statistics['contacted_inquiries'] ?? 0, 'status' => 'contacted', 'icon' => 'message-square', 'kpiTone' => 'emerald'],
                        ] as $metric)
                            <a href="{{ $metric['status'] ? route('role.inquiries.index', ['roleSlug' => request()->route('roleSlug'), 'status' => $metric['status']]) : route('role.inquiries.index', ['roleSlug' => request()->route('roleSlug')]) }}" data-kpi-tone="{{ $metric['kpiTone'] }}" class="group rounded-xl border border-[#E2E8F0] bg-white p-4 shadow-[0_1px_2px_rgba(15,23,42,0.03)] transition-colors hover:border-[#C6A15B]/50 hover:shadow-sm focus:outline-none focus:ring-2 focus:ring-[#C6A15B]/30">
                                <div class="flex items-start justify-between gap-3">
                                    <div class="min-w-0">
                                        <p class="admin-inquiry-kpi-label text-xs font-medium text-[#64748B]">{{ $metric['label'] }}</p>
                                        <p class="admin-inquiry-kpi-value mt-2 font-heading text-2xl font-bold tabular-nums">{{ number_format((int) $metric['value']) }}</p>
                                    </div>
                                    <span class="admin-inquiry-kpi-icon flex h-9 w-9 shrink-0 items-center justify-center rounded-lg">
                                        <x-icon :name="$metric['icon']" class="h-[18px] w-[18px]" />
                                    </span>
                                </div>
                            </a>
                        @endforeach
                    </section>
                @else
                <!-- 4B. SUMMARY CARDS (Admin KPI Cards) -->
                <section aria-label="Inquiry Summary" @class([
                    'grid grid-cols-1 sm:grid-cols-2 gap-4',
                    'xl:grid-cols-3' => $isAdminInquiryView,
                    'xl:grid-cols-4' => ! $isAdminInquiryView,
                    'inquiry-kpi-summary' => $isAdminInquiryView,
                ])>
                    <!-- Card 1: Total Inquiries -->
                    <button type="button" data-kpi-tone="gold" onclick="quickFilterSummary('all')" class="text-left bg-white border border-[#E2E8F0] hover:border-slate-300 rounded-xl p-4 shadow-xs transition-colors flex items-center justify-between group">
                        <div>
                            <p class="admin-inquiry-kpi-label text-xs font-medium text-[#64748B]">Total Inquiries</p>
                            <p id="stat-total" class="admin-inquiry-kpi-value font-heading text-2xl font-bold text-[#0F172A] mt-1 tabular-nums">{{ (int) ($statistics['total_inquiries'] ?? 0) }}</p>
                            <div class="mt-2 flex items-center gap-1.5">
                                <span class="admin-inquiry-kpi-dot w-1.5 h-1.5 rounded-full"></span>
                                <span class="admin-inquiry-kpi-note text-[11px] text-[#64748B]">All recorded requests</span>
                            </div>
                        </div>
                        <div class="admin-inquiry-kpi-icon w-10 h-10 rounded-lg bg-slate-100 text-[#0F172A] flex items-center justify-center shrink-0 transition-colors">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4"/>
                            </svg>
                        </div>
                    </button>

                    <!-- Card 2: New Inquiries -->
                    <button type="button" data-kpi-tone="sky" onclick="quickFilterSummary('New')" class="text-left bg-white border border-[#E2E8F0] hover:border-slate-300 rounded-xl p-4 shadow-xs transition-colors flex items-center justify-between group">
                        <div>
                            <p class="admin-inquiry-kpi-label text-xs font-medium text-[#64748B]">New Inquiries</p>
                            <p id="stat-new" class="admin-inquiry-kpi-value font-heading text-2xl font-bold text-[#0F172A] mt-1 tabular-nums">{{ (int) ($statistics['new_inquiries'] ?? 0) }}</p>
                            <div class="mt-2 flex items-center gap-1.5">
                                <span class="admin-inquiry-kpi-dot w-1.5 h-1.5 rounded-full"></span>
                                <span class="admin-inquiry-kpi-note text-[11px] text-[#64748B]">Awaiting initial triage</span>
                            </div>
                        </div>
                        <div class="admin-inquiry-kpi-icon w-10 h-10 rounded-lg bg-[#C6A15B]/10 text-[#C6A15B] flex items-center justify-center shrink-0">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                        </div>
                    </button>

                    @unless ($isAdminInquiryView)
                    <!-- Card 3: In Progress -->
                    <button type="button" data-kpi-tone="emerald" onclick="quickFilterSummary('In Progress')" class="text-left bg-white border border-[#E2E8F0] hover:border-slate-300 rounded-xl p-4 shadow-xs transition-colors flex items-center justify-between group">
                        <div>
                            <p class="admin-inquiry-kpi-label text-xs font-medium text-[#64748B]">In Progress</p>
                            <p id="stat-progress" class="admin-inquiry-kpi-value font-heading text-2xl font-bold text-[#0F172A] mt-1 tabular-nums">{{ (int) ($statistics['in_progress_inquiries'] ?? 0) }}</p>
                            <div class="mt-2 flex items-center gap-1.5">
                                <span class="admin-inquiry-kpi-dot w-1.5 h-1.5 rounded-full"></span>
                                <span class="admin-inquiry-kpi-note text-[11px] text-[#64748B]">Active agent follow-up</span>
                            </div>
                        </div>
                        <div class="admin-inquiry-kpi-icon w-10 h-10 rounded-lg bg-amber-50 text-[#D97706] flex items-center justify-center shrink-0">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/>
                            </svg>
                        </div>
                    </button>
                    @endunless

                    <!-- Card 4: Unassigned Inquiries -->
                    <button type="button" data-kpi-tone="rose" onclick="quickFilterSummary('unassigned')" class="text-left bg-white border border-[#E2E8F0] hover:border-slate-300 rounded-xl p-4 shadow-xs transition-colors flex items-center justify-between group">
                        <div>
                            <p class="admin-inquiry-kpi-label text-xs font-medium text-[#64748B]">Unassigned Inquiries</p>
                            <p id="stat-unassigned" class="admin-inquiry-kpi-value font-heading text-2xl font-bold text-[#0F172A] mt-1 tabular-nums">{{ (int) ($statistics['unassigned_inquiries'] ?? 0) }}</p>
                            <div class="mt-2 flex items-center gap-1.5">
                                <span class="admin-inquiry-kpi-dot w-1.5 h-1.5 rounded-full"></span>
                                <span class="admin-inquiry-kpi-note text-[11px] text-[#64748B]">Requires agent allocation</span>
                            </div>
                        </div>
                        <div class="admin-inquiry-kpi-icon w-10 h-10 rounded-lg bg-red-50 text-[#DC2626] flex items-center justify-center shrink-0">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"/>
                            </svg>
                        </div>
                    </button>
                </section>
                @endif

                <!-- 4C. SEARCH AND FILTER TOOLBAR -->
                <section aria-label="Search and Filter Inquiries" class="bg-white border border-[#E2E8F0] rounded-xl p-4 shadow-xs">
                    @php
                        $filterRoleSlug = request()->route('roleSlug');
                        $inquiryIndexUrl = $filterRoleSlug
                            ? route('role.inquiries.index', ['roleSlug' => $filterRoleSlug])
                            : url()->current();
                    @endphp
                    <!-- GET form: search is handled by the Laravel inquiry index route -->
                    <form id="inquiry-filter-form" method="GET" action="{{ $inquiryIndexUrl }}" onsubmit="event.preventDefault(); submitInquiryFilters();" @class([
                        'grid grid-cols-1 md:grid-cols-2 gap-3 items-end',
                        'xl:grid-cols-12' => ! $isAgentInquiryView,
                        'xl:grid-cols-10' => $isAgentInquiryView,
                    ])>

                        <!-- Search Input (Customer Name, Property Name, Inquiry Reference) -->
                        <div class="md:col-span-2 xl:col-span-4">
                            <label for="filter-search" class="block text-xs font-medium text-[#0F172A] mb-1.5">Search Inquiries</label>
                            <div class="relative">
                                <svg class="w-4 h-4 text-[#64748B] absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                                </svg>
                                <input
                                    type="text"
                                    id="filter-search"
                                    name="search"
                                    value="{{ $filters['search'] ?? '' }}"
                                    placeholder="Customer, property, subject, or reference (e.g. INQ-2026-014)..."
                                    class="w-full h-10 pl-9 pr-3 rounded-lg border border-[#E2E8F0] bg-white text-sm text-[#0F172A] placeholder:text-[#64748B]/75 focus:outline-none focus:border-[#0F172A] focus:ring-1 focus:ring-[#0F172A] transition-colors"
                                >
                            </div>
                        </div>

                        <!-- Filter: Inquiry Status -->
                        <div class="xl:col-span-2">
                            <label for="filter-status" class="block text-xs font-medium text-[#0F172A] mb-1.5">Status</label>
                            <select
                                id="filter-status"
                                name="status"
                                onchange="submitInquiryFilters()"
                                class="w-full h-10 px-3 rounded-lg border border-[#E2E8F0] bg-white text-sm text-[#0F172A] focus:outline-none focus:border-[#0F172A] focus:ring-1 focus:ring-[#0F172A] transition-colors"
                            >
                                <option value="" @selected(in_array(($filters['status'] ?? 'ALL'), ['ALL', ''], true))>All Statuses</option>
                                <option value="new" @selected(($filters['status'] ?? '') === 'new')>New</option>
                                <option value="contacted" @selected(($filters['status'] ?? '') === 'contacted')>Contacted</option>
                                @unless ($isAgentInquiryView)
                                    <option value="in_progress" @selected(($filters['status'] ?? '') === 'in_progress')>In Progress</option>
                                @endunless
                                @unless ($isAgentInquiryView)
                                    <option value="waiting_for_customer" @selected(($filters['status'] ?? '') === 'waiting_for_customer')>Waiting for Customer</option>
                                    <option value="closed" @selected(($filters['status'] ?? '') === 'closed')>Closed</option>
                                @endunless
                            </select>
                        </div>

                        @if ($isAdminInquiryView || ! $isAgentInquiryView)
                        <!-- Filter: Assigned Agent -->
                        <div class="xl:col-span-2">
                            <label for="filter-agent" class="block text-xs font-medium text-[#0F172A] mb-1.5">Assigned Agent</label>
                            <select
                                id="filter-agent"
                                name="agent_id"
                                onchange="submitInquiryFilters()"
                                class="w-full h-10 px-3 rounded-lg border border-[#E2E8F0] bg-white text-sm text-[#0F172A] focus:outline-none focus:border-[#0F172A] focus:ring-1 focus:ring-[#0F172A] transition-colors"
                            >
                                <option value="" @selected(in_array(($filters['agent_id'] ?? 'ALL'), ['ALL', ''], true))>All Agents</option>
                                <option value="UNASSIGNED" @selected(($filters['agent_id'] ?? '') === 'UNASSIGNED')>Unassigned Only</option>
                                @foreach (($agents ?? collect()) as $agent)
                                    <option value="{{ $agent->id }}" @selected((string) ($filters['agent_id'] ?? '') === (string) $agent->id)>{{ $agent->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        @endif

                        <!-- Filter: Date Range (From / To) -->
                        <div class="md:col-span-2 xl:col-span-2">
                            <label for="filter-date-from" class="block text-xs font-medium text-[#0F172A] mb-1.5">Date Range</label>
                            <div class="grid grid-cols-2 gap-1.5">
                                <input
                                    type="date"
                                    id="filter-date-from"
                                    name="date_from"
                                    value="{{ $filters['date_from'] ?? '' }}"
                                    onchange="submitInquiryFilters()"
                                    aria-label="From date"
                                    class="w-full h-10 px-2 rounded-lg border border-[#E2E8F0] bg-white text-xs text-[#0F172A] focus:outline-none focus:border-[#0F172A] focus:ring-1 focus:ring-[#0F172A]"
                                >
                                <input
                                    type="date"
                                    id="filter-date-to"
                                    name="date_to"
                                    value="{{ $filters['date_to'] ?? '' }}"
                                    onchange="submitInquiryFilters()"
                                    aria-label="To date"
                                    class="w-full h-10 px-2 rounded-lg border border-[#E2E8F0] bg-white text-xs text-[#0F172A] focus:outline-none focus:border-[#0F172A] focus:ring-1 focus:ring-[#0F172A]"
                                >
                            </div>
                        </div>

                        <!-- Toolbar Actions: Search & Reset -->
                        <div class="md:col-span-2 xl:col-span-2 flex items-center gap-2">
                            <button
                                type="submit"
                                class="flex-1 h-10 px-3.5 rounded-lg bg-[#0F172A] hover:bg-[#1E293B] text-white text-sm font-medium inline-flex items-center justify-center gap-1.5 transition-colors"
                            >
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"/>
                                </svg>
                                Filter
                            </button>
                            <button
                                type="button"
                                onclick="resetInquiryFilters()"
                                class="h-10 px-3 rounded-lg border border-[#E2E8F0] bg-white hover:bg-[#F8F9FA] text-sm font-medium text-[#64748B] hover:text-[#0F172A] transition-colors"
                                title="Reset all filters"
                            >
                                Reset
                            </button>
                        </div>
                    </form>
                </section>

                <!-- 4D. INQUIRY MANAGEMENT TABLE & 4H. EMPTY STATES -->
                @php
                    // Server-side pagination metadata supplied by InquiryController::management().
                    $inquiryPaginatorSource = $inquiries ?? null;
                    $inquiryPagination = $inquiryPaginatorSource instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator
                        ? [
                            'current_page' => $inquiryPaginatorSource->currentPage(),
                            'last_page' => $inquiryPaginatorSource->lastPage(),
                            'per_page' => $inquiryPaginatorSource->perPage(),
                            'total' => $inquiryPaginatorSource->total(),
                            'from' => $inquiryPaginatorSource->firstItem() ?? 0,
                            'to' => $inquiryPaginatorSource->lastItem() ?? 0,
                        ]
                        : [
                            'current_page' => 1,
                            'last_page' => 1,
                            'per_page' => 0,
                            'total' => 0,
                            'from' => 0,
                            'to' => 0,
                        ];
                @endphp
                <section aria-label="{{ $isAgentInquiryView ? 'My Assigned Inquiries' : 'Customer Inquiries List' }}" class="bg-white border border-[#E2E8F0] rounded-xl shadow-xs overflow-hidden">

                    <!-- Table Sub-header -->
                    <div class="px-5 py-3.5 border-b border-[#E2E8F0] flex flex-wrap items-center justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <h2 class="font-heading text-sm font-semibold text-[#0F172A]">{{ $isAgentInquiryView ? 'My Assigned Inquiries' : 'Customer Inquiries' }}</h2>
                            <span id="results-count-badge" class="px-2 py-0.5 rounded-full text-xs font-medium bg-slate-100 text-[#64748B]">
                                {{ (int) $inquiryPagination['total'] }} {{ (int) $inquiryPagination['total'] === 1 ? 'record' : 'records' }}
                            </span>
                        </div>
                        <p class="text-xs text-[#64748B]">
                            {{ $isAgentInquiryView ? 'Select an inquiry to review its details and continue the conversation.' : 'Select an inquiry to inspect details or allocate an agent.' }}
                        </p>
                    </div>

                    <!-- Desktop & Tablet Table View -->
                    <div id="table-wrapper" class="hidden md:block overflow-x-auto">
                        <table class="w-full text-left border-collapse">
                            <thead>
                                <tr class="border-b border-[#E2E8F0] bg-[#F8F9FA]/80 text-[11px] font-semibold uppercase tracking-wider text-[#64748B]">
                                    <th scope="col" class="py-3 pl-5 pr-3">Reference</th>
                                    <th scope="col" class="py-3 px-3">Customer</th>
                                    <th scope="col" class="py-3 px-3">Property</th>
                                    @unless ($isAgentInquiryView)
                                        <th scope="col" class="py-3 px-3">Assigned Agent</th>
                                    @endunless
                                    <th scope="col" class="py-3 px-3">Inquiry Date</th>
                                    <th scope="col" class="py-3 px-3">Status</th>
                                    <th scope="col" class="py-3 pl-3 pr-5 text-right">Actions</th>
                                </tr>
                            </thead>
                            <tbody id="inquiry-table-body" class="divide-y divide-[#E2E8F0] text-sm">
                                <!-- Populated via JavaScript -->
                            </tbody>
                        </table>
                    </div>

                    <!-- Mobile Stacked Cards View (No horizontal page overflow) -->
                    <div id="mobile-cards-wrapper" class="md:hidden divide-y divide-[#E2E8F0]">
                        <!-- Populated via JS for screens < md -->
                    </div>

                    <!-- 4H. EMPTY STATE (No inquiries at all OR No filter matches) -->
                    <div id="empty-state-container" class="hidden py-14 px-6 text-center">
                        <div class="w-12 h-12 rounded-xl bg-slate-100 border border-[#E2E8F0] text-[#64748B] flex items-center justify-center mx-auto mb-3.5">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4"/>
                            </svg>
                        </div>
                        <h3 id="empty-state-title" class="font-heading text-base font-semibold text-[#0F172A]">
                            No inquiries found
                        </h3>
                        <p id="empty-state-desc" class="text-sm text-[#64748B] max-w-md mx-auto mt-1">
                            {{ $isAgentInquiryView ? 'Inquiries assigned to you will appear here when customers request information about properties.' : 'Customer inquiries will appear here when customers submit requests about properties.' }}
                        </p>
                        <div id="empty-state-actions" class="mt-5 hidden">
                            <button type="button" onclick="resetInquiryFilters()" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-[#0F172A] hover:bg-[#1E293B] text-white text-sm font-medium transition-colors">
                                Reset Filters
                            </button>
                        </div>
                    </div>

                    <!-- Pagination footer -->
                    <div id="pagination-footer" class="px-5 py-3.5 border-t border-[#E2E8F0] bg-[#F8F9FA]/50 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                        <p id="pagination-summary" class="text-xs text-[#64748B]">
                            Showing <span class="font-medium text-[#0F172A]">{{ (int) $inquiryPagination['from'] }}</span> to <span class="font-medium text-[#0F172A]">{{ (int) $inquiryPagination['to'] }}</span> of <span class="font-medium text-[#0F172A]">{{ (int) $inquiryPagination['total'] }}</span> inquiries
                        </p>
                        <div id="pagination-controls" class="inline-flex items-center gap-1.5 self-start sm:self-auto">
                            <!-- Populated via JS -->
                        </div>
                    </div>
                </section>

    <!-- ======================================================================
         4F. INQUIRY DETAILS VIEW (Slide-Over Panel)
         ====================================================================== -->
    <div id="details-drawer-overlay" class="fixed inset-0 z-50 hidden" aria-labelledby="drawer-title" role="dialog" aria-modal="true">
        <!-- Backdrop -->
        <div onclick="closeDetailsDrawer()" class="fixed inset-0 bg-[#0F172A]/45 transition-opacity"></div>

        <!-- Slide-Over Panel -->
        <div class="fixed inset-y-0 right-0 max-w-full flex pl-10 sm:pl-16">
            <div class="w-screen max-w-xl bg-white border-l border-[#E8E2D8] shadow-xl flex flex-col h-full">

                <!-- Drawer Header -->
                <div class="px-6 py-4 border-b border-[#E8E2D8] flex items-center justify-between gap-4 bg-gradient-to-b from-[#FFFDF9] to-white">
                    <div>
                        <div class="flex items-center gap-2.5">
                            <span id="drawer-ref" class="text-xs font-semibold tracking-wide uppercase text-[#64748B]">—</span>
                            <span id="drawer-status-badge"></span>
                        </div>
                        <h2 id="drawer-title" class="font-heading text-lg font-bold text-[#0F172A] mt-0.5">
                            Inquiry Details
                        </h2>
                    </div>
                    <button type="button" onclick="closeDetailsDrawer()" class="p-2 rounded-lg text-[#64748B] hover:text-[#8A6A32] hover:bg-[#FAF8F4] transition-colors" aria-label="Close panel">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>

                <!-- Drawer Scrollable Body -->
                <div class="flex-1 overflow-y-auto px-6 py-5 space-y-6">

                    @unless ($isAgentInquiryView)
                    <!-- Quick Action Bar -->
                    <div class="p-3.5 rounded-xl bg-[#FAF8F4] border border-[#E8E2D8] flex flex-wrap items-center justify-between gap-3">
                        <div class="flex items-center gap-2">
                            @if ($isAdminInquiryView)
                            <button type="button" id="drawer-assign-btn" onclick="openAssignModalFromDrawer()" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-[#0F172A] hover:bg-[#1E293B] text-white text-xs font-medium transition-colors">
                                <svg class="w-3.5 h-3.5 text-[#C6A15B]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                                </svg>
                                <span id="drawer-assign-btn-label">Assign Agent</span>
                            </button>
                            @endif
                        </div>

                        <!-- Inline Status Update Form -->
                        <div class="flex items-center gap-2">
                            <label for="drawer-status-select" class="text-xs font-medium text-[#64748B]">Status:</label>
                            <select id="drawer-status-select" onchange="promptStatusChange(this.value)" class="h-8 px-2.5 rounded-lg border border-[#E2DDD4] bg-white text-xs font-medium text-[#0F172A] focus:outline-none focus:border-[#C6A15B] focus:ring-1 focus:ring-[#C6A15B]/20">
                                <option value="new">New</option>
                                <option value="contacted">Contacted</option>
                                <option value="in_progress">In Progress</option>
                                @unless ($isAgentInquiryView)
                                    <option value="waiting_for_customer">Waiting for Customer</option>
                                @endunless
                                <option value="closed">Closed</option>
                            </select>
                        </div>
                    </div>
                    @endunless

                    <!-- Section 1: Customer Information -->
                    <div class="border border-[#E8E2D8] rounded-xl p-4">
                        <div class="flex items-center justify-between mb-3">
                            <h3 class="font-heading text-xs font-semibold uppercase tracking-wider text-[#64748B]">Customer Information</h3>
                            @if ($isAdminInquiryView && auth()->user()?->can('manage users'))
                            <a id="drawer-customer-profile-link" class="hidden text-xs font-medium text-[#725722] hover:text-[#4F3E1F] inline-flex items-center gap-1 transition-colors">
                                View Customer Profile
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/>
                                </svg>
                            </a>
                            @endif
                        </div>
                        <dl class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-sm">
                            <div>
                                <dt class="text-xs text-[#64748B]">Customer Name</dt>
                                <dd id="drawer-customer-name" class="font-medium text-[#0F172A] mt-0.5">—</dd>
                            </div>
                            <div>
                                <dt class="text-xs text-[#64748B]">Email Address</dt>
                                <dd id="drawer-customer-email" class="font-medium text-[#0F172A] mt-0.5 break-all">—</dd>
                            </div>
                            <div class="sm:col-span-2">
                                <dt class="text-xs text-[#64748B]">Phone Number</dt>
                                <dd id="drawer-customer-phone" class="font-medium text-[#0F172A] mt-0.5">—</dd>
                            </div>
                        </dl>
                    </div>

                    <!-- Section 2: Property Information -->
                    <div class="border border-[#E8E2D8] rounded-xl p-4">
                        <div class="flex items-center justify-between mb-3">
                            <h3 class="font-heading text-xs font-semibold uppercase tracking-wider text-[#64748B]">Property Information</h3>
                            <a id="drawer-property-details-link" href="#" class="hidden text-xs font-medium text-[#725722] hover:text-[#4F3E1F] inline-flex items-center gap-1 transition-colors">
                                View Property Details
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/>
                                </svg>
                            </a>
                        </div>
                        <div class="flex flex-col sm:flex-row gap-3.5 items-start">
                            <img
                                id="drawer-property-image"
                                alt="Property preview"
                                class="hidden w-full sm:w-32 h-24 object-cover rounded-lg border border-[#E8E2D8] shrink-0 bg-[#FAF8F4]"
                            >
                            <div id="drawer-property-image-fallback" class="w-full sm:w-32 h-24 flex items-center justify-center rounded-lg border border-[#E8E2D8] shrink-0 bg-[#FAF8F4] text-xs text-[#64748B]">
                                No image available
                            </div>
                            <div class="min-w-0 flex-1 space-y-1.5">
                                <span id="drawer-property-purpose" class="inline-block px-2 py-0.5 rounded border border-[#EEE6D8] bg-[#FAF8F4] text-[11px] font-medium text-[#725722]">—</span>
                                <h4 id="drawer-property-title" class="font-heading text-sm font-semibold text-[#0F172A] leading-snug">—</h4>
                                <p id="drawer-property-location" class="text-xs text-[#64748B] flex items-center gap-1">
                                    <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                                    </svg>
                                    <span>—</span>
                                </p>
                            </div>
                        </div>
                    </div>

                    <!-- Section 3: Inquiry Information -->
                    <div class="border border-[#E8E2D8] rounded-xl p-4 space-y-3">
                        <h3 class="font-heading text-xs font-semibold uppercase tracking-wider text-[#64748B]">Inquiry Information</h3>
                        <dl class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-sm">
                            <div>
                                <dt class="text-xs text-[#64748B]">Inquiry Date</dt>
                                <dd id="drawer-inquiry-date" class="font-medium text-[#0F172A] mt-0.5">—</dd>
                            </div>
                            <div>
                                <dt class="text-xs text-[#64748B]">Current Status</dt>
                                <dd id="drawer-inquiry-status-text" class="font-medium text-[#0F172A] mt-0.5">—</dd>
                            </div>
                            @if ($isAdminInquiryView)
                            <div>
                                <dt class="text-xs text-[#64748B]">Assigned Agent</dt>
                                <dd id="drawer-inquiry-agent" class="font-medium text-[#0F172A] mt-0.5">—</dd>
                            </div>
                            @endif
                        </dl>
                        <div class="pt-2 border-t border-[#E8E2D8]">
                            <div id="drawer-inquiry-subject-wrap" class="hidden mb-3">
                                <dt class="text-xs text-[#64748B] mb-1">Subject</dt>
                                <dd id="drawer-inquiry-subject" class="text-sm font-medium text-[#0F172A]"></dd>
                            </div>
                            <dt class="text-xs text-[#64748B] mb-1.5">Initial Customer Message</dt>
                            <dd id="drawer-inquiry-message" class="text-sm text-[#0F172A] bg-[#FAF8F4] border border-[#E8E2D8] rounded-lg p-3 leading-relaxed">
                                —
                            </dd>
                            <div class="pt-3 space-y-3">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    @if ($isAdminInquiryView)
                                        <h4 class="text-xs font-semibold uppercase tracking-wider text-[#64748B]">Conversation</h4>
                                    @endif
                                    @if ($isAgentInquiryView)
                                        <div class="flex items-center gap-2">
                                            <a
                                                href="#"
                                                id="drawer-make-appointment-btn"
                                                class="hidden inline-flex items-center rounded-lg border border-[#D8C6A0] bg-[#FBF8F1] px-3 py-2 text-xs font-semibold text-[#8A6A32] transition-colors hover:bg-[#F4EBD8] focus:outline-none focus:ring-2 focus:ring-[#C6A15B] focus:ring-offset-2"
                                            >
                                                Make Appointment
                                            </a>
                                            <button
                                                type="button"
                                                id="drawer-reply-to-customer-btn"
                                                aria-haspopup="dialog"
                                                aria-controls="inquiry-customer-reply-modal"
                                                class="inline-flex items-center gap-2 rounded-lg bg-[#0F172A] px-3 py-2 text-xs font-semibold text-white transition-colors hover:bg-[#1E293B]"
                                            >
                                                <x-icon name="mail" class="h-4 w-4 shrink-0" />
                                                <span>Reply</span>
                                            </button>
                                        </div>
                                        <p
                                            id="drawer-appointment-notice"
                                            role="status"
                                            class="hidden basis-full rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-xs leading-5 text-amber-800"
                                        ></p>
                                    @endif
                                </div>
                                @if ($isAdminInquiryView)
                                    <div id="drawer-message-history" role="log" aria-live="polite" class="max-h-56 overflow-y-auto space-y-2 pr-1"></div>
                                @endif
                                @if ($isAdminInquiryView)
                                    <form id="drawer-message-form" onsubmit="event.preventDefault(); sendInquiryMessage();" class="space-y-2">
                                        <label for="drawer-message-input" class="sr-only">Write a reply</label>
                                        <textarea
                                            id="drawer-message-input"
                                            rows="3"
                                            maxlength="5000"
                                            oninput="clearInquiryMessageError()"
                                            placeholder="Write a reply..."
                                            class="w-full px-3 py-2 rounded-lg border border-[#E2DDD4] bg-white text-sm text-[#0F172A] focus:outline-none focus:border-[#C6A15B] focus:ring-1 focus:ring-[#C6A15B]/20 resize-y"
                                        ></textarea>
                                        <div class="flex items-center justify-between gap-3">
                                            <p id="drawer-message-error" role="alert" class="hidden text-xs text-[#DC2626]"></p>
                                            <button type="submit" id="drawer-message-send-btn" class="shrink-0 px-3.5 py-2 rounded-lg bg-[#0F172A] hover:bg-[#1E293B] text-white text-xs font-medium disabled:opacity-60 disabled:cursor-not-allowed">
                                                Send
                                            </button>
                                        </div>
                                    </form>
                                @endif
                            </div>
                        </div>
                    </div>

                    <!-- Section 4: Inquiry History -->
                    <div class="border border-[#E8E2D8] rounded-xl p-4">
                        <h3 class="font-heading text-xs font-semibold uppercase tracking-wider text-[#64748B] mb-3.5">Inquiry History</h3>
                        <ol id="drawer-history-list" class="relative border-l border-[#E8E2D8] ml-2 space-y-4">
                            <!-- Populated via JS -->
                        </ol>
                    </div>

                </div>

                <!-- Drawer Footer -->
                <div class="px-6 py-3.5 border-t border-[#E8E2D8] bg-[#FAF8F4] flex items-center justify-end">
                    <button type="button" onclick="closeDetailsDrawer()" class="px-4 py-2 rounded-lg border border-[#E8E2D8] bg-white hover:bg-[#FCFAF6] text-sm font-medium text-[#0F172A] transition-colors">
                        Close
                    </button>
                </div>
            </div>
        </div>
    </div>

    @if ($isAgentInquiryView)
        <dialog
            id="inquiry-customer-reply-modal"
            class="overflow-y-auto"
            aria-labelledby="inquiry-customer-reply-heading"
            aria-describedby="inquiry-customer-reply-description"
        >
            <div class="reply-modal-header">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <p class="reply-modal-eyebrow">Estate Luxe · Customer Correspondence</p>
                        <h2 id="inquiry-customer-reply-heading" class="reply-modal-title">Reply to customer</h2>
                        <p id="inquiry-customer-reply-description" class="reply-modal-description">Send an email directly to the customer.</p>
                    </div>
                    <button
                        type="button"
                        data-customer-reply-close
                        class="reply-modal-close"
                        aria-label="Close email form"
                    >&times;</button>
                </div>
            </div>

            <form
                id="inquiry-customer-reply-form"
                method="POST"
                action="{{ route('role.inquiries.email-reply.store', [
                    'roleSlug' => request()->route('roleSlug'),
                    'id' => '__INQUIRY_ID__',
                ]) }}"
                class="reply-modal-form"
            >
                @csrf
                <input type="hidden" name="email_reply_form" value="1">
                <input type="hidden" name="reply_inquiry_id" id="customer-reply-inquiry-id">

                <div>
                    <label for="customer-reply-to" class="reply-modal-label">To</label>
                    <input
                        id="customer-reply-to"
                        type="email"
                        readonly
                        class="reply-modal-control"
                    >
                    @if (old('email_reply_form') === '1')
                        <x-input-error :messages="$errors->get('email')" class="mt-1.5" />
                    @endif
                </div>

                <div>
                    <label for="customer-reply-subject" class="reply-modal-label">Subject</label>
                    <input
                        id="customer-reply-subject"
                        name="subject"
                        type="text"
                        maxlength="255"
                        required
                        class="reply-modal-control"
                    >
                    @if (old('email_reply_form') === '1')
                        <x-input-error :messages="$errors->get('subject')" class="mt-1.5" />
                    @endif
                </div>

                <div>
                    <label for="customer-reply-message" class="reply-modal-label">Message</label>
                    <textarea
                        id="customer-reply-message"
                        name="message"
                        rows="17"
                        maxlength="5000"
                        required
                        class="reply-modal-control"
                    ></textarea>
                    @if (old('email_reply_form') === '1')
                        <x-input-error :messages="$errors->get('message')" class="mt-1.5" />
                    @endif
                </div>

                <div class="reply-modal-actions">
                    <button
                        type="button"
                        data-customer-reply-close
                        class="reply-modal-action"
                    >
                        Cancel
                    </button>
                    <button
                        type="submit"
                        class="reply-modal-action reply-modal-submit"
                    >
                        Send email
                    </button>
                </div>
            </form>
        </dialog>
    @endif

    <!-- ======================================================================
         4G. AGENT ASSIGNMENT MODAL
         ====================================================================== -->
    @if ($isAdminInquiryView)
    <div id="assign-modal-overlay" class="fixed inset-0 z-50 hidden overflow-y-auto" aria-labelledby="assign-modal-title" role="dialog" aria-modal="true">
        <div class="min-h-screen px-4 flex items-center justify-center">
            <!-- Backdrop -->
            <div onclick="closeAssignModal()" class="fixed inset-0 bg-[#0F172A]/50 transition-opacity"></div>

            <!-- Modal Card -->
            <div class="relative bg-white border border-[#E2E8F0] rounded-xl shadow-xl max-w-md w-full p-6 z-10">
                <div class="flex items-start justify-between gap-3 pb-4 border-b border-[#E2E8F0]">
                    <div>
                        <h3 id="assign-modal-title" class="font-heading text-base font-bold text-[#0F172A]">
                            Assign Agent to Inquiry
                        </h3>
                        <p class="text-xs text-[#64748B] mt-0.5">
                            Select an active agency specialist to manage this request.
                        </p>
                    </div>
                    <button type="button" onclick="closeAssignModal()" class="p-1.5 rounded-lg text-[#64748B] hover:text-[#0F172A] hover:bg-[#F8F9FA]" aria-label="Close modal">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>

                <!-- Blade form placeholder for assignment -->
                <form id="assign-agent-form" onsubmit="event.preventDefault(); confirmAgentAssignment();" class="mt-4 space-y-4">

                    <!-- Inquiry Summary Context -->
                    <div class="p-3 rounded-lg bg-[#F8F9FA] border border-[#E2E8F0] text-xs space-y-1">
                        <div class="flex items-center justify-between">
                            <span id="modal-inquiry-ref" class="font-semibold text-[#0F172A]">INQ-2026-014</span>
                            <span id="modal-inquiry-customer" class="text-[#64748B]">Customer Name</span>
                        </div>
                        <p id="modal-inquiry-property" class="text-[#0F172A] font-medium truncate">Property Title</p>
                    </div>

                    <!-- Searchable Active Agent Dropdown -->
                    <div>
                        <label for="agent-search-input" class="block text-xs font-medium text-[#0F172A] mb-1.5">
                            Select Active Agent <span class="text-[#DC2626]">*</span>
                        </label>
                        <div class="relative">
                            <input
                                type="text"
                                id="agent-search-input"
                                oninput="filterAgentOptions(this.value)"
                                onfocus="showAgentDropdown(true)"
                                placeholder="Search active agent by name or specialty..."
                                autocomplete="off"
                                class="w-full h-10 px-3 pr-9 rounded-lg border border-[#E2E8F0] bg-white text-sm text-[#0F172A] focus:outline-none focus:border-[#0F172A] focus:ring-1 focus:ring-[#0F172A]"
                            >
                            <svg class="w-4 h-4 text-[#64748B] absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                            </svg>

                            <!-- Searchable Dropdown List (Active Agents Only) -->
                            <div id="agent-dropdown-list" class="hidden absolute left-0 right-0 mt-1 max-h-48 overflow-y-auto bg-white border border-[#E2E8F0] rounded-lg shadow-lg z-20 divide-y divide-[#E2E8F0]">
                                <!-- Populated via JS (only active agents) -->
                            </div>
                        </div>

                        <!-- Validation Error Message -->
                        <p id="assign-validation-error" class="hidden text-xs text-[#DC2626] mt-1.5">
                            Please select an active agent before confirming assignment.
                        </p>
                    </div>

                    <!-- Selected Agent Preview Card -->
                    <div id="selected-agent-preview" class="hidden p-3 rounded-lg border border-[#C6A15B]/40 bg-[#C6A15B]/5 flex items-center justify-between gap-3">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <div id="selected-agent-initials" class="w-8 h-8 rounded-full bg-[#0F172A] text-white text-xs font-semibold flex items-center justify-center shrink-0">
                                TA
                            </div>
                            <div class="min-w-0">
                                <p id="selected-agent-name" class="text-sm font-semibold text-[#0F172A] truncate">Thura Aung</p>
                                <p id="selected-agent-meta" class="text-xs text-[#64748B] truncate">Senior Residential Advisor · 4 active inquiries</p>
                            </div>
                        </div>
                        <span class="px-2 py-0.5 rounded text-[11px] font-medium bg-emerald-50 text-[#16A34A] border border-emerald-200 shrink-0">
                            Active
                        </span>
                    </div>

                    <!-- Modal Actions -->
                    <div class="pt-3 border-t border-[#E2E8F0] flex items-center justify-end gap-2.5">
                        @if (($activeRole?->name ?? null) === 'Admin')
                            <button type="button" id="unassign-agent-btn" onclick="unassignInquiryAgent()" class="hidden px-4 py-2 rounded-lg border border-red-200 bg-red-50 hover:bg-red-100 text-sm font-medium text-[#DC2626] transition-colors disabled:opacity-60 disabled:cursor-not-allowed">
                                Unassign Agent
                            </button>
                        @endif
                        <button type="button" onclick="closeAssignModal()" class="px-4 py-2 rounded-lg border border-[#E2E8F0] bg-white hover:bg-[#F8F9FA] text-sm font-medium text-[#0F172A] transition-colors">
                            Cancel
                        </button>
                        <button type="submit" id="confirm-assignment-btn" class="px-4 py-2 rounded-lg bg-[#0F172A] hover:bg-[#1E293B] text-white text-sm font-medium transition-colors">
                            Confirm Assignment
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    @endif

    <!-- ======================================================================
         CONFIRMATION DIALOG (For Status Transitions)
         ====================================================================== -->
    <div id="confirm-dialog-overlay" class="fixed inset-0 z-50 hidden overflow-y-auto" role="dialog" aria-modal="true">
        <div class="min-h-screen px-4 flex items-center justify-center">
            <div onclick="closeConfirmDialog()" class="fixed inset-0 bg-[#0F172A]/50"></div>
            <div class="relative bg-white border border-[#E2E8F0] rounded-xl shadow-xl max-w-sm w-full p-5 z-10 space-y-4">
                <div>
                    <h3 class="font-heading text-base font-bold text-[#0F172A]">Confirm Status Update</h3>
                    <p id="confirm-dialog-message" class="text-sm text-[#64748B] mt-1">
                        Are you sure you want to update this inquiry status?
                    </p>
                </div>
                <div class="flex items-center justify-end gap-2 pt-2">
                    <button type="button" onclick="closeConfirmDialog()" class="px-3.5 py-2 rounded-lg border border-[#E2E8F0] bg-white hover:bg-[#F8F9FA] text-xs font-medium text-[#0F172A]">
                        Cancel
                    </button>
                    <button type="button" id="confirm-status-btn" onclick="executeStatusChange()" class="px-3.5 py-2 rounded-lg bg-[#0F172A] hover:bg-[#1E293B] text-xs font-medium text-white disabled:opacity-60 disabled:cursor-not-allowed">
                        Confirm Update
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- ======================================================================
         LIGHTWEIGHT JAVASCRIPT (Interactive State, Filtering, Pagination, Modals)
         ====================================================================== -->
    @php
        $statusLabels = [
            'new' => 'New',
            'assigned' => 'Assigned',
            'contacted' => 'Contacted',
            'in_progress' => 'In Progress',
            'waiting_for_customer' => 'Waiting for Customer',
            'closed' => 'Closed',
        ];

        $formatStatusHistory = static function ($history) use ($statusLabels) {
            return collect($history)->map(function ($entry) use ($statusLabels) {
                $previousStatus = $entry->previous_status
                    ? ($statusLabels[$entry->previous_status] ?? \Illuminate\Support\Str::headline((string) $entry->previous_status))
                    : 'Initial';
                $newStatus = $statusLabels[$entry->new_status]
                    ?? \Illuminate\Support\Str::headline((string) $entry->new_status);

                return [
                    'previousStatus' => $previousStatus,
                    'newStatus' => $newStatus,
                    'actor' => $entry->changedBy?->name ?? 'Unknown user',
                    'timestamp' => $entry->created_at?->format('M j, Y g:i A') ?? 'Time unavailable',
                    'reason' => $entry->reason,
                ];
            })->values();
        };

        $inquiryMessageRows = collect($messages ?? [])->map(function ($message) {
            return [
                'id' => (int) $message->id,
                'senderId' => (int) $message->sender_id,
                'senderName' => $message->sender?->name ?? 'Unknown sender',
                'content' => $message->message,
                'timestamp' => $message->created_at?->format('M j, Y g:i A'),
            ];
        })->values();

        $detailInquiry = isset($inquiry) && $inquiry instanceof \App\Models\Inquiry
            ? $inquiry
            : null;
        $inquiryStatusHistoryRows = $formatStatusHistory($detailInquiry?->statusHistory ?? []);
    @endphp
    <script type="application/json" id="inquiry-message-data">@json($inquiryMessageRows)</script>
    <script type="application/json" id="inquiry-status-history-data">@json($inquiryStatusHistoryRows)</script>
    </div>
@endsection

@section('scripts')
    <script>
        // Real agents passed from InquiryController::management()
        @php
            $agentRows = collect($agents ?? [])->map(function ($agent) {
                return [
                    'id' => (int) $agent->id,
                    'name' => $agent->name,
                    'email' => $agent->email,
                    'role' => 'Agent',
                    'activeInquiries' => 0,
                    'active' => true,
                ];
            })->values();
        @endphp
        const agents = @json($agentRows);
        const isAdminInquiryView = @json($isAdminInquiryView);
        const isAgentInquiryView = @json($isAgentInquiryView);

        // Real inquiry records passed from InquiryController::management()
        @php
            $inquirySource = $inquiries ?? collect();
            $inquiryRecords = $inquirySource instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator
                ? $inquirySource->getCollection()
                : collect($inquirySource);

            $activeAgentAppointments = $activeAgentAppointments ?? collect();
            $inquiryRows = $inquiryRecords->map(function ($inquiry) use (
                $statusLabels,
                $formatStatusHistory,
                $isAdminInquiryView,
                $activeAgentAppointments
            ) {
                $listing = $inquiry->propertyListing;
                $property = $listing?->property;
                $activeAppointment = $activeAgentAppointments->get((int) $inquiry->id);
                $createdAt = $inquiry->created_at;
                $year = $createdAt?->format('Y') ?? now()->format('Y');
                $purpose = strtolower((string) ($listing?->purpose ?? ''));
                $propertyLocation = $property?->address?->formattedLocation() ?? '';
                $propertyArea = $property?->floor_area !== null
                    ? trim((string) $property->floor_area . ' ' . (string) $property->floor_area_unit)
                    : ($property?->land_area !== null
                        ? trim((string) $property->land_area . ' ' . (string) $property->land_area_unit)
                        : 'Not specified');
                $canViewProperty = $property && auth()->user()?->can('view', $property);
                $hasPropertyImage = $canViewProperty && ($property?->media?->isNotEmpty() ?? false);
                return [
                    'id' => (int) $inquiry->id,
                    'reference' => 'INQ-'.$year.'-'.str_pad((string) $inquiry->id, 3, '0', STR_PAD_LEFT),
                    'customerName' => $inquiry->customer?->name ?? 'Unknown customer',
                    'customerEmail' => $inquiry->customer?->email ?? '',
                    'customerPhone' => $inquiry->customer?->phone ?? '',
                    'customerProfileUrl' => $isAdminInquiryView
                        && auth()->user()?->can('manage users')
                        && $inquiry->customer
                            ? route('role.users.show', [
                                'roleSlug' => request()->route('roleSlug'),
                                'user' => $inquiry->customer,
                            ])
                            : null,
                    'propertyTitle' => $property?->title ?? 'Property unavailable',
                    'propertyType' => $property?->propertyType?->name ?? $property?->category?->name ?? 'Not specified',
                    'propertyDetailsUrl' => $canViewProperty
                        ? route('properties.show', ['id' => $property->id])
                        : null,
                    'propertyLocation' => $propertyLocation !== ''
                        ? $propertyLocation
                        : ($isAdminInquiryView ? 'Location unavailable' : ''),
                    'propertyPurpose' => $purpose === 'rent' ? 'For Rent' : ($purpose === 'sale' ? 'For Sale' : ''),
                    'propertyPrice' => $listing && $listing->price !== null
                        ? trim(($listing->currency ?: '') . ' ' . number_format((float) $listing->price, 2))
                        : 'Not specified',
                    'propertyBedrooms' => $property?->bedrooms !== null ? (string) $property->bedrooms : 'Not specified',
                    'propertyBathrooms' => $property?->bathrooms !== null ? (string) $property->bathrooms : 'Not specified',
                    'propertyArea' => $propertyArea,
                    'propertyImage' => $hasPropertyImage ? route('properties.image', $property->id) : null,
                    'listingCurrency' => $listing?->currency ?? 'MMK',
                    'agentId' => $inquiry->currentAssignment?->agent_id,
                    'agentName' => $inquiry->currentAssignment?->agent?->name,
                    'agentEmail' => $inquiry->currentAssignment?->agent?->email,
                    'agentPhone' => $inquiry->currentAssignment?->agent?->phone,
                    'inquiryDate' => $createdAt?->format('Y-m-d') ?? '',
                    'status' => $statusLabels[$inquiry->status] ?? \Illuminate\Support\Str::headline((string) $inquiry->status),
                    'activeAppointmentId' => $activeAppointment?->id,
                    'subject' => $inquiry->subject ?: '',
                    'message' => $inquiry->messages->first()?->message ?? '',
                    'messages' => [],
                    'history' => $formatStatusHistory($inquiry->statusHistory ?? []),
                ];
            })->values();
        @endphp
        let inquiries = @json($inquiryRows);

        // Real summary statistics passed from InquiryController::management()
        @php
            $inquiryStatistics = [
                'total_inquiries' => (int) ($statistics['total_inquiries'] ?? 0),
                'new_inquiries' => (int) ($statistics['new_inquiries'] ?? 0),
                'in_progress_inquiries' => (int) ($statistics['in_progress_inquiries'] ?? 0),
                'unassigned_inquiries' => (int) ($statistics['unassigned_inquiries'] ?? 0),
            ];
        @endphp
        const inquiryStatistics = @json($inquiryStatistics);

        // Server-side pagination metadata for the current backend page.
        const inquiryPagination = @json($inquiryPagination);

        // Existing PATCH status-update route for the active role dashboard.
        const inquiryStatusUpdateUrl = @json(route('role.inquiries.status.update', ['roleSlug' => request()->route('roleSlug'), 'id' => '__INQUIRY_ID__']));
        const inquiryAssignmentUrl = @json(route('role.inquiries.assign', ['roleSlug' => request()->route('roleSlug'), 'id' => '__INQUIRY_ID__']));
        const inquiryUnassignUrl = @json(route('role.inquiries.assign.destroy', ['roleSlug' => request()->route('roleSlug'), 'id' => '__INQUIRY_ID__']));
        const inquiryMessageHistoryUrl = @json(route('role.inquiries.show', ['roleSlug' => request()->route('roleSlug'), 'id' => '__INQUIRY_ID__']));
        const inquiryMessageSendUrl = @json(route('role.inquiries.messages.store', ['roleSlug' => request()->route('roleSlug'), 'id' => '__INQUIRY_ID__']));
        const inquiryCustomerReplyUrl = @json(route('role.inquiries.email-reply.store', ['roleSlug' => request()->route('roleSlug'), 'id' => '__INQUIRY_ID__']));
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';
        const currentUserId = @json(auth()->id());
        const currentUserName = @json(auth()->user()?->name ?? 'You');

        // Map the backend status values to the status labels used by the UI.
        const inquiryStatusLabels = {
            new: 'New',
            contacted: 'Contacted',
            in_progress: 'In Progress',
            waiting_for_customer: 'Waiting for Customer',
            closed: 'Closed',
        };
        const inquiryStatusValues = {
            'New': 'new',
            'Contacted': 'contacted',
            'In Progress': 'in_progress',
            'Waiting for Customer': 'waiting_for_customer',
            'Closed': 'closed',
        };
        @php
            $agentAppointmentCreateUrl = $isAgentInquiryView
                ? route('role.agent-appointments.inquiries.create', [
                    'roleSlug' => request()->route('roleSlug'),
                    'inquiry' => '__INQUIRY_ID__',
                ])
                : '';
        @endphp
        const agentAppointmentCreateUrl = @json($agentAppointmentCreateUrl);

        // UI State
        let activeInquiryId = null;
        let selectedAssignAgentId = null;
        let assignmentUpdateInFlight = false;
        let messageSendInFlight = false;
        let messageHistoryRequestSequence = 0;
        let messageComposerInquiryId = null;
        let pendingStatusValue = null;
        let statusUpdateInFlight = false;

        // Status Badge Helper
        function renderStatusBadge(status) {
            const styles = {
                'New': 'bg-[#C6A15B]/12 text-[#8E6F38] border-[#C6A15B]/35',
                'Assigned': 'bg-slate-100 text-[#0F172A] border-slate-300',
                'Contacted': 'bg-teal-50 text-teal-700 border-teal-200',
                'In Progress': 'bg-amber-50 text-[#D97706] border-amber-200',
                'Waiting for Customer': 'bg-blue-50 text-blue-700 border-blue-200',
                'Closed': 'bg-emerald-50 text-[#16A34A] border-emerald-200'
            };
            const dots = {
                'New': 'bg-[#C6A15B]',
                'Assigned': 'bg-[#0F172A]',
                'Contacted': 'bg-teal-600',
                'In Progress': 'bg-[#D97706]',
                'Waiting for Customer': 'bg-blue-600',
                'Closed': 'bg-[#16A34A]'
            };
            const cls = styles[status] || 'bg-slate-100 text-[#64748B] border-slate-200';
            const dot = dots[status] || 'bg-slate-400';

            return `<span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-medium border ${cls}">
                        <span class="w-1.5 h-1.5 rounded-full ${dot}"></span>
                        ${escapeHtml(status)}
                    </span>`;
        }

        function getAgentById(id) {
            if (!id) return null;
            return agents.find(a => a.id === Number(id)) || null;
        }

        function formatDisplayDate(isoDate) {
            const dateObj = new Date(isoDate + 'T00:00:00');
            return dateObj.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' });
        }

        // Update Summary Cards
        function updateSummaryCards() {
            if (isAdminInquiryView) {
                document.getElementById('stat-total').textContent = Number(inquiryStatistics.total_inquiries ?? 0);
                document.getElementById('stat-new').textContent = Number(inquiryStatistics.new_inquiries ?? 0);
                document.getElementById('stat-unassigned').textContent = Number(inquiryStatistics.unassigned_inquiries ?? 0);
            }
        }

        // Get Filtered Dataset
        function getFilteredInquiries() {
            return inquiries;
        }

        function hasActiveFilters() {
            return Boolean(
                document.getElementById('filter-search').value.trim() ||
                document.getElementById('filter-status').value ||
                document.getElementById('filter-agent')?.value ||
                document.getElementById('filter-date-from').value ||
                document.getElementById('filter-date-to').value
            );
        }

        function escapeHtml(value) {
            const entities = {
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#39;',
            };

            return String(value ?? '').replace(/[&<>"']/g, character => entities[character]);
        }

        function renderPropertyImage(item, sizeClasses) {
            if (!item.propertyImage) {
                return `<div class="${sizeClasses} shrink-0 flex items-center justify-center rounded-lg border border-[#E2E8F0] bg-slate-100 px-1 text-center text-[10px] text-[#64748B]">No image available</div>`;
            }

            return `
                <div class="relative ${sizeClasses} shrink-0 overflow-hidden rounded-lg border border-[#E2E8F0] bg-slate-100">
                    <img
                        data-inquiry-property-image
                        src="${escapeHtml(item.propertyImage)}"
                        alt="${escapeHtml(item.propertyTitle || 'Property image')}"
                        loading="lazy"
                        class="h-full w-full object-cover"
                    >
                    <div class="hidden absolute inset-0 flex items-center justify-center px-1 text-center text-[10px] text-[#64748B]">
                        Image unavailable
                    </div>
                </div>
            `;
        }

        function bindInquiryPropertyImageFallbacks(root) {
            root.querySelectorAll('[data-inquiry-property-image]').forEach(image => {
                const fallback = image.nextElementSibling;
                const showFallback = () => {
                    image.classList.add('hidden');
                    fallback?.classList.remove('hidden');
                };

                image.addEventListener('error', showFallback, { once: true });
                if (image.complete && image.naturalWidth === 0) {
                    showFallback();
                }
            });
        }

        // Render Table, Mobile Cards, Empty State, and Pagination
        function renderInquiries() {
            updateSummaryCards();

            // The backend already applies the filters and paginates the result set,
            // so `inquiries` contains exactly the current server-side page.
            const pageItems = getFilteredInquiries();
            const totalItems = Number(inquiryPagination.total ?? pageItems.length);
            const totalPages = Math.max(1, Number(inquiryPagination.last_page ?? 1));
            const activePage = Math.max(1, Number(inquiryPagination.current_page ?? 1));

            document.getElementById('results-count-badge').textContent = `${totalItems} ${totalItems === 1 ? 'record' : 'records'}`;

            const tableWrapper = document.getElementById('table-wrapper');
            const mobileWrapper = document.getElementById('mobile-cards-wrapper');
            const emptyState = document.getElementById('empty-state-container');
            const paginationFooter = document.getElementById('pagination-footer');

            if (pageItems.length === 0) {
                tableWrapper.classList.add('hidden');
                mobileWrapper.classList.add('hidden');
                paginationFooter.classList.add('hidden');
                emptyState.classList.remove('hidden');

                const isFiltered = hasActiveFilters();
                document.getElementById('empty-state-title').textContent = isFiltered
                    ? 'No matching inquiries found'
                    : 'No inquiries found';
                document.getElementById('empty-state-desc').textContent = isFiltered
                    ? 'No customer inquiries match your current search or filter criteria. Try adjusting or resetting your filters.'
                    : (isAgentInquiryView
                        ? 'Inquiries assigned to you will appear here when customers request information about properties.'
                        : 'Customer inquiries will appear here when customers submit requests about properties.');

                const emptyActions = document.getElementById('empty-state-actions');
                if (isFiltered) {
                    emptyActions.classList.remove('hidden');
                } else {
                    emptyActions.classList.add('hidden');
                }
                return;
            }

            // Restore visible wrappers
            tableWrapper.classList.remove('hidden');
            mobileWrapper.classList.remove('hidden');
            paginationFooter.classList.remove('hidden');
            emptyState.classList.add('hidden');

            // Render Desktop Rows
            const tbody = document.getElementById('inquiry-table-body');
            tbody.innerHTML = pageItems.map(item => {
                const agent = getAgentById(item.agentId);
                const assignedAgentName = item.agentName || (agent ? agent.name : null);
                const propertyTitle = escapeHtml(item.propertyTitle || 'Property unavailable');
                const propertyLocation = escapeHtml(item.propertyLocation || 'Location unavailable');
                const propertyInformation = `<div class="flex items-center gap-3">
                           ${renderPropertyImage(item, 'h-12 w-16')}
                           <div class="min-w-0">
                               <div class="font-medium text-[#0F172A] max-w-[230px] truncate" title="${propertyTitle}">${propertyTitle}</div>
                               <div class="text-xs text-[#64748B] max-w-[230px] truncate">${propertyLocation}</div>
                           </div>
                       </div>`;
                const safeAssignedAgentName = escapeHtml(assignedAgentName || '');
                const agentHtml = assignedAgentName
                    ? `<div class="flex items-center gap-2">
                           <span class="w-6 h-6 rounded-full bg-[#0F172A] text-white text-[10px] font-semibold flex items-center justify-center shrink-0">
                               ${escapeHtml(assignedAgentName.split(' ').map(n => n[0]).slice(0, 2).join(''))}
                           </span>
                           <span class="text-[#0F172A] font-medium truncate max-w-[140px]">${safeAssignedAgentName}</span>
                       </div>`
                    : `<span class="inline-flex items-center gap-1.5 text-xs font-medium text-[#DC2626] bg-red-50 border border-red-200/80 px-2 py-0.5 rounded">
                           Unassigned
                       </span>`;

                return `
                    <tr class="hover:bg-[#F8F9FA] transition-colors group">
                        <td class="py-3.5 pl-5 pr-3 whitespace-nowrap">
                            <button type="button" onclick="openDetailsDrawer(${item.id})" class="font-mono text-xs font-semibold text-[#0F172A] hover:text-[#C6A15B] transition-colors">
                                ${escapeHtml(item.reference)}
                            </button>
                        </td>
                        <td class="py-3.5 px-3">
                            <div class="font-medium text-[#0F172A]">${escapeHtml(item.customerName)}</div>
                            <div class="text-xs text-[#64748B]">${escapeHtml(item.customerEmail)}</div>
                            ${item.customerPhone ? `<div class="text-xs text-[#64748B]">${escapeHtml(item.customerPhone)}</div>` : ''}
                        </td>
                        <td class="py-3.5 px-3">
                            ${propertyInformation}
                        </td>
                        ${isAdminInquiryView ? `<td class="py-3.5 px-3 whitespace-nowrap">${agentHtml}</td>` : ''}
                        <td class="py-3.5 px-3 whitespace-nowrap text-xs text-[#64748B]">
                            ${formatDisplayDate(item.inquiryDate)}
                        </td>
                        <td class="py-3.5 px-3 whitespace-nowrap">
                            ${renderStatusBadge(item.status)}
                        </td>
                        <td class="py-3.5 pl-3 pr-5 whitespace-nowrap text-right">
                            <div class="inline-flex items-center justify-end gap-1.5">
                                <button type="button" onclick="openDetailsDrawer(${item.id})" title="View inquiry" aria-label="View inquiry ${escapeHtml(item.reference)}" class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-600 transition-colors hover:bg-slate-50 hover:text-slate-900">
                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12s3.5-6.75 9.75-6.75S21.75 12 21.75 12 18.25 18.75 12 18.75 2.25 12 2.25 12Z" />
                                        <circle cx="12" cy="12" r="3" />
                                    </svg>
                                </button>
                                ${isAdminInquiryView ? (agent
                                    ? `<button type="button" onclick="openAssignModal(${item.id})" title="Reassign" aria-label="Reassign" class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-indigo-200 bg-indigo-50 text-indigo-700 transition-colors hover:bg-indigo-100">
                                           <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                               <path stroke-linecap="round" stroke-linejoin="round" d="M7.5 7.5h11.25m0 0L15 3.75m3.75 3.75L15 11.25M16.5 16.5H5.25m0 0L9 12.75m-3.75 3.75L9 20.25" />
                                           </svg>
                                       </button>`
                                    : `<button type="button" onclick="openAssignModal(${item.id})" title="Assign agent" aria-label="Assign agent to inquiry ${escapeHtml(item.reference)}" class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-amber-200 bg-amber-50 text-amber-700 transition-colors hover:bg-amber-100">
                                           <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                               <path stroke-linecap="round" stroke-linejoin="round" d="M15 19.125a7.5 7.5 0 0 0-13.5 0M8.25 11.25a4.125 4.125 0 1 0 0-8.25 4.125 4.125 0 0 0 0 8.25ZM19.5 8.25v6m3-3h-6" />
                                           </svg>
                                       </button>`
                                ) : ''}
                            </div>
                        </td>
                    </tr>
                `;
            }).join('');
            bindInquiryPropertyImageFallbacks(tbody);

            // Render Mobile Cards
            mobileWrapper.innerHTML = pageItems.map(item => {
                const agent = getAgentById(item.agentId);
                const assignedAgentName = item.agentName || (agent ? agent.name : null);
                const propertyTitle = escapeHtml(item.propertyTitle || 'Property unavailable');
                const propertyLocation = escapeHtml(item.propertyLocation || 'Location unavailable');
                const propertyInformation = `<div class="flex items-center gap-3">
                           ${renderPropertyImage(item, 'h-14 w-20')}
                           <div class="min-w-0">
                               <p class="font-medium text-[#0F172A]">${propertyTitle}</p>
                               <p class="text-[#64748B]">${propertyLocation}</p>
                           </div>
                       </div>`;
                return `
                    <div class="p-4 space-y-3">
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <span class="font-mono text-xs font-semibold text-[#64748B]">${escapeHtml(item.reference)}</span>
                                <h3 class="font-medium text-sm text-[#0F172A] mt-0.5">${escapeHtml(item.customerName)}</h3>
                                <p class="text-xs text-[#64748B]">${escapeHtml(item.customerEmail)}</p>
                            </div>
                            ${renderStatusBadge(item.status)}
                        </div>

                        <div class="p-2.5 rounded-lg bg-[#F8F9FA] border border-[#E2E8F0] text-xs space-y-1">
                            ${propertyInformation}
                            <div class="flex items-center justify-between text-[#64748B]">
                                ${isAdminInquiryView ? `<span>Agent: <strong class="font-medium ${assignedAgentName ? 'text-[#0F172A]' : 'text-[#DC2626]'}">${escapeHtml(assignedAgentName || 'Unassigned')}</strong></span>` : '<span></span>'}
                                <span>${formatDisplayDate(item.inquiryDate)}</span>
                            </div>
                        </div>

                        <div class="${isAdminInquiryView ? 'grid grid-cols-2' : 'flex justify-end'} gap-2 pt-1">
                            <button type="button" onclick="openDetailsDrawer(${item.id})" title="View inquiry" aria-label="View inquiry ${escapeHtml(item.reference)}" class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-600 transition-colors hover:bg-slate-50 hover:text-slate-900">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12s3.5-6.75 9.75-6.75S21.75 12 21.75 12 18.25 18.75 12 18.75 2.25 12 2.25 12Z" />
                                    <circle cx="12" cy="12" r="3" />
                                </svg>
                            </button>
                            ${isAdminInquiryView ? (agent
                                ? `<button type="button" onclick="openAssignModal(${item.id})" title="Reassign" aria-label="Reassign" class="inline-flex h-8 w-8 items-center justify-center justify-self-end rounded-lg border border-indigo-200 bg-indigo-50 text-indigo-700 transition-colors hover:bg-indigo-100">
                                       <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                           <path stroke-linecap="round" stroke-linejoin="round" d="M7.5 7.5h11.25m0 0L15 3.75m3.75 3.75L15 11.25M16.5 16.5H5.25m0 0L9 12.75m-3.75 3.75L9 20.25" />
                                       </svg>
                                   </button>`
                                : `<button type="button" onclick="openAssignModal(${item.id})" title="Assign agent" aria-label="Assign agent to inquiry ${escapeHtml(item.reference)}" class="inline-flex h-8 w-8 items-center justify-center justify-self-end rounded-lg border border-amber-200 bg-amber-50 text-amber-700 transition-colors hover:bg-amber-100">
                                       <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                           <path stroke-linecap="round" stroke-linejoin="round" d="M15 19.125a7.5 7.5 0 0 0-13.5 0M8.25 11.25a4.125 4.125 0 1 0 0-8.25 4.125 4.125 0 0 0 0 8.25ZM19.5 8.25v6m3-3h-6" />
                                       </svg>
                                   </button>`
                            ) : ''}
                        </div>
                    </div>
                `;
            }).join('');
            bindInquiryPropertyImageFallbacks(mobileWrapper);

            // Render Pagination from Laravel's server-side paginator
            const showingFrom = Number(inquiryPagination.from ?? 0);
            const showingTo = Number(inquiryPagination.to ?? 0);
            document.getElementById('pagination-summary').innerHTML =
                `Showing <span class="font-medium text-[#0F172A]">${showingFrom}</span> to <span class="font-medium text-[#0F172A]">${showingTo}</span> of <span class="font-medium text-[#0F172A]">${totalItems}</span> inquiries`;

            let pageButtons = `
                <button type="button" onclick="goToPage(${activePage - 1})" ${activePage === 1 ? 'disabled' : ''} class="px-2.5 py-1.5 rounded-lg border border-[#E2E8F0] bg-white text-xs font-medium text-[#0F172A] disabled:opacity-40 disabled:cursor-not-allowed hover:bg-slate-50">
                    Previous
                </button>
            `;
            for (let p = 1; p <= totalPages; p++) {
                const activeCls = p === activePage
                    ? 'bg-[#0F172A] text-white border-[#0F172A]'
                    : 'bg-white text-[#0F172A] border-[#E2E8F0] hover:bg-slate-50';
                pageButtons += `
                    <button type="button" onclick="goToPage(${p})" class="w-8 h-8 rounded-lg border text-xs font-medium ${activeCls}">
                        ${p}
                    </button>
                `;
            }
            pageButtons += `
                <button type="button" onclick="goToPage(${activePage + 1})" ${activePage === totalPages ? 'disabled' : ''} class="px-2.5 py-1.5 rounded-lg border border-[#E2E8F0] bg-white text-xs font-medium text-[#0F172A] disabled:opacity-40 disabled:cursor-not-allowed hover:bg-slate-50">
                    Next
                </button>
            `;
            document.getElementById('pagination-controls').innerHTML = pageButtons;
        }

        // Navigate to a server-side page while preserving every active filter parameter.
        function goToPage(page) {
            const form = document.getElementById('inquiry-filter-form');
            const url = new URL(form.action, window.location.origin);
            const params = new URLSearchParams(window.location.search);

            params.set('page', String(page));
            url.search = params.toString();

            window.location.assign(url.toString());
        }

        // Send the search, status, agent and date filters to the Laravel inquiry index route.
        function submitInquiryFilters() {
            const form = document.getElementById('inquiry-filter-form');
            const searchField = document.getElementById('filter-search');
            const statusField = document.getElementById('filter-status');
            const agentField = document.getElementById('filter-agent');
            const dateFromField = document.getElementById('filter-date-from');
            const dateToField = document.getElementById('filter-date-to');
            const url = new URL(form.action, window.location.origin);
            const search = searchField.value.trim();
            const status = statusField.value;
            const agentId = agentField?.value || '';
            const dateFrom = dateFromField.value;
            const dateTo = dateToField.value;

            url.search = '';

            if (search !== '') {
                url.searchParams.set('search', search);
            }

            if (status !== '') {
                url.searchParams.set('status', status);
            }

            if (agentId !== '') {
                url.searchParams.set('agent_id', agentId);
            }

            if (dateFrom !== '') {
                url.searchParams.set('date_from', dateFrom);
            }

            if (dateTo !== '') {
                url.searchParams.set('date_to', dateTo);
            }

            window.location.assign(url.toString());
        }

        function resetFilters() {
            document.getElementById('filter-search').value = '';
            document.getElementById('filter-status').value = '';
            const agentField = document.getElementById('filter-agent');
            if (agentField) agentField.value = '';
            document.getElementById('filter-date-from').value = '';
            document.getElementById('filter-date-to').value = '';
            renderInquiries();
        }

        // Clear every filter field and reload the index route without query parameters.
        function resetInquiryFilters() {
            resetFilters();

            const form = document.getElementById('inquiry-filter-form');
            const url = new URL(form.action, window.location.origin);

            url.search = '';

            window.location.assign(url.toString());
        }

        function quickFilterSummary(mode) {
            const form = document.getElementById('inquiry-filter-form');
            const url = new URL(form.action, window.location.origin);
            if (mode === 'New') {
                url.searchParams.set('status', 'new');
            } else if (mode === 'In Progress') {
                url.searchParams.set('status', 'in_progress');
            } else if (mode === 'unassigned') {
                url.searchParams.set('agent_id', 'UNASSIGNED');
            }
            window.location.assign(url.toString());
        }

        // ======================================================================
        // 4F. INQUIRY DETAILS DRAWER
        // ======================================================================
        function clearInquiryMessageError() {
            const error = document.getElementById('drawer-message-error');
            if (!error) return;

            error.textContent = '';
            error.classList.add('hidden');
        }

        function renderInquiryMessages(inquiry, state = 'loaded') {
            const history = document.getElementById('drawer-message-history');
            if (!history) return;

            const messages = Array.isArray(inquiry.messages) ? inquiry.messages : [];
            history.replaceChildren();

            if (state === 'loading' && messages.length === 0) {
                const loading = document.createElement('p');
                loading.className = 'text-xs text-[#64748B] py-2';
                loading.textContent = 'Loading messages...';
                history.append(loading);
                return;
            }

            if (state === 'error' && messages.length === 0) {
                const error = document.createElement('p');
                error.className = 'text-xs text-[#DC2626] py-2';
                error.textContent = 'Message history could not be loaded. Close and reopen the inquiry to try again.';
                history.append(error);
                return;
            }

            if (messages.length === 0) {
                const empty = document.createElement('p');
                empty.className = 'text-xs text-[#64748B] py-2';
                empty.textContent = 'No messages yet.';
                history.append(empty);
                return;
            }

            messages.forEach(message => {
                const isCurrentUser = currentUserId !== null
                    && Number(message.senderId) === Number(currentUserId);
                const row = document.createElement('div');
                row.className = `flex ${isCurrentUser ? 'justify-end' : 'justify-start'}`;

                const bubble = document.createElement('div');
                bubble.className = isCurrentUser
                    ? 'max-w-[90%] rounded-lg bg-[#0F172A] text-white px-3 py-2 space-y-1'
                    : 'max-w-[90%] rounded-lg bg-[#FAF8F4] border border-[#E8E2D8] text-[#0F172A] px-3 py-2 space-y-1';

                const metadata = document.createElement('div');
                metadata.className = 'flex items-center justify-between gap-3 text-[11px]';
                const sender = document.createElement('span');
                sender.className = 'font-semibold';
                sender.textContent = isCurrentUser
                    ? `${message.senderName || currentUserName} (You)`
                    : message.senderName || 'Unknown sender';
                metadata.append(sender);

                if (message.timestamp) {
                    const timestamp = document.createElement('time');
                    timestamp.className = isCurrentUser ? 'text-white/70' : 'text-[#64748B]';
                    timestamp.textContent = message.timestamp;
                    metadata.append(timestamp);
                }

                const content = document.createElement('p');
                content.className = 'text-sm whitespace-pre-wrap break-words';
                content.textContent = message.content || '';
                bubble.append(metadata, content);
                row.append(bubble);
                history.append(row);
            });

            history.scrollTop = history.scrollHeight;
        }

        async function loadInquiryMessages(inquiry, showLoading = true) {
            const requestSequence = ++messageHistoryRequestSequence;
            const detailUrl = inquiryMessageHistoryUrl.replace('__INQUIRY_ID__', inquiry.id);
            if (showLoading) {
                renderInquiryMessages(inquiry, 'loading');
                renderInquiryHistory(inquiry, 'loading');
            }

            try {
                const response = await fetch(detailUrl, {
                    method: 'GET',
                    headers: {
                        'Accept': 'text/html',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                });
                if (!response.ok) {
                    throw new Error('Message history could not be loaded. Please try again.');
                }

                const expectedUrl = new URL(detailUrl, window.location.origin);
                const responseUrl = new URL(response.url, window.location.origin);
                if (
                    responseUrl.origin !== expectedUrl.origin
                    || responseUrl.pathname !== expectedUrl.pathname
                ) {
                    throw new Error('Message history could not be loaded. Please try again.');
                }

                const page = new DOMParser().parseFromString(await response.text(), 'text/html');
                const messageData = page.getElementById('inquiry-message-data');
                const statusHistoryData = page.getElementById('inquiry-status-history-data');
                if (!messageData || !statusHistoryData) {
                    throw new Error('Inquiry details could not be loaded. Please try again.');
                }

                const messages = JSON.parse(messageData.textContent || '[]');
                const statusHistory = JSON.parse(statusHistoryData.textContent || '[]');
                if (!Array.isArray(messages) || !Array.isArray(statusHistory)) {
                    throw new Error('Inquiry details could not be loaded. Please try again.');
                }

                if (requestSequence !== messageHistoryRequestSequence) return;
                inquiry.messages = messages;
                inquiry.history = statusHistory;
                if (activeInquiryId === inquiry.id) {
                    renderInquiryHistory(inquiry);
                    renderInquiryMessages(inquiry);
                }
            } catch (error) {
                if (requestSequence !== messageHistoryRequestSequence) return;
                if (activeInquiryId === inquiry.id) {
                    renderInquiryMessages(inquiry, 'error');
                    renderInquiryHistory(inquiry, 'error');
                }
            }
        }

        async function sendInquiryMessage() {
            if (messageSendInFlight) return;

            const inquiry = inquiries.find(i => i.id === activeInquiryId);
            const messageInput = document.getElementById('drawer-message-input');
            const message = messageInput.value.trim();
            const messageError = document.getElementById('drawer-message-error');

            if (!message) {
                messageError.textContent = 'Enter a message before sending.';
                messageError.classList.remove('hidden');
                messageInput.focus();
                return;
            }
            if (!inquiry) {
                showFlash('error', 'Select an inquiry before sending a message.');
                return;
            }

            const sendButton = document.getElementById('drawer-message-send-btn');
            const sendButtonLabel = sendButton.textContent;
            const sendUrl = inquiryMessageSendUrl.replace('__INQUIRY_ID__', inquiry.id);

            messageSendInFlight = true;
            sendButton.disabled = true;
            sendButton.textContent = 'Sending...';
            messageInput.disabled = true;

            try {
                const response = await fetch(sendUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: JSON.stringify({ message }),
                });

                if (!response.ok) {
                    let errorMessage = 'The message could not be sent. Please try again.';
                    if (response.headers.get('Content-Type')?.includes('application/json')) {
                        const payload = await response.json();
                        errorMessage = payload?.errors?.message?.[0] || payload?.message || errorMessage;
                    }
                    throw new Error(errorMessage);
                }

                const responseUrl = new URL(response.url);
                const currentPageUrl = new URL(window.location.href);
                if (
                    !response.redirected
                    || responseUrl.origin !== currentPageUrl.origin
                    || responseUrl.pathname !== currentPageUrl.pathname
                    || responseUrl.search !== currentPageUrl.search
                ) {
                    throw new Error('The message could not be confirmed as saved. Please refresh before retrying.');
                }

                if (messageComposerInquiryId === inquiry.id && activeInquiryId === inquiry.id) {
                    messageInput.value = '';
                    clearInquiryMessageError();
                }

                showFlash('success', 'Message sent successfully.');
                loadInquiryMessages(inquiry);
            } catch (error) {
                const errorText = error.message || 'The message could not be sent. Please try again.';
                if (activeInquiryId === inquiry.id) {
                    messageError.textContent = errorText;
                    messageError.classList.remove('hidden');
                }
                showFlash('error', errorText);
            } finally {
                messageSendInFlight = false;
                sendButton.disabled = false;
                sendButton.textContent = sendButtonLabel;
                messageInput.disabled = false;
            }
        }

        function renderInquiryHistory(inquiry, state = 'loaded') {
            const historyList = document.getElementById('drawer-history-list');
            const entries = Array.isArray(inquiry.history) ? inquiry.history : [];

            historyList.replaceChildren();

            if (state === 'loading') {
                const loading = document.createElement('li');
                loading.className = 'pl-4 text-xs text-[#64748B]';
                loading.textContent = 'Loading status history...';
                historyList.append(loading);
                return;
            }

            if (state === 'error') {
                const error = document.createElement('li');
                error.className = 'pl-4 text-xs text-[#DC2626]';
                error.textContent = 'Status history could not be refreshed. Close and reopen the inquiry to try again.';
                historyList.append(error);
                return;
            }

            if (entries.length === 0) {
                const emptyState = document.createElement('li');
                emptyState.className = 'pl-4 text-xs text-[#64748B]';
                emptyState.textContent = 'No status changes recorded.';
                historyList.append(emptyState);
                return;
            }

            entries.forEach((entry, index) => {
                const item = document.createElement('li');
                item.className = 'pl-5 relative';

                const marker = document.createElement('span');
                marker.className = `w-2.5 h-2.5 rounded-full ${index === 0 ? 'bg-[#C6A15B] ring-4 ring-[#C6A15B]/15' : 'bg-[#E8E2D8]'} absolute -left-[5.5px] top-1.5`;

                const header = document.createElement('div');
                header.className = 'flex flex-wrap items-center justify-between gap-1';

                const title = document.createElement('p');
                title.className = 'text-xs font-semibold text-[#0F172A]';
                title.textContent = `Status changed from ${entry.previousStatus || 'Unknown'} to ${entry.newStatus || 'Unknown'}`;

                const timestamp = document.createElement('time');
                timestamp.className = 'text-[11px] text-[#64748B]';
                timestamp.textContent = entry.timestamp || 'Time unavailable';

                const detail = document.createElement('p');
                detail.className = 'text-xs text-[#64748B] mt-0.5';
                detail.textContent = `Changed by ${entry.actor || 'Unknown user'}${entry.reason ? ` · ${entry.reason}` : ''}`;

                header.append(title, timestamp);
                item.append(marker, header, detail);
                historyList.append(item);
            });
        }

        function openDetailsDrawer(inquiryId) {
            const item = inquiries.find(i => i.id === inquiryId);
            if (!item) return;

            const propertyDetailsLink = document.getElementById('drawer-property-details-link');
            if (item.propertyDetailsUrl) {
                propertyDetailsLink.href = item.propertyDetailsUrl;
                propertyDetailsLink.classList.remove('hidden');
            } else {
                propertyDetailsLink.removeAttribute('href');
                propertyDetailsLink.classList.add('hidden');
            }

            activeInquiryId = item.id;
            const messageInput = document.getElementById('drawer-message-input');
            if (messageComposerInquiryId !== item.id) {
                if (messageInput) {
                    messageInput.value = '';
                }
                messageComposerInquiryId = item.id;
            }
            clearInquiryMessageError();
            const agent = getAgentById(item.agentId);
            const assignedAgentName = item.agentName || (agent ? agent.name : null);

            document.getElementById('drawer-ref').textContent = item.reference || '—';
            document.getElementById('drawer-status-badge').innerHTML = renderStatusBadge(item.status);
            const makeAppointmentButton = document.getElementById('drawer-make-appointment-btn');
            if (makeAppointmentButton) {
                const hasActiveAppointment = Boolean(item.activeAppointmentId);
                const statusAllowsAppointment = ['New', 'Assigned', 'Contacted'].includes(item.status);
                const canMakeAppointment = !hasActiveAppointment && statusAllowsAppointment;
                makeAppointmentButton.classList.toggle('hidden', !canMakeAppointment);

                if (canMakeAppointment) {
                    makeAppointmentButton.href = agentAppointmentCreateUrl.replace(
                        '__INQUIRY_ID__',
                        encodeURIComponent(String(item.id))
                    );
                } else {
                    makeAppointmentButton.removeAttribute('href');
                }

                const appointmentNotice = document.getElementById('drawer-appointment-notice');
                if (appointmentNotice) {
                    appointmentNotice.textContent = hasActiveAppointment
                        ? 'An active appointment already exists for this inquiry, so another cannot be created.'
                        : `An appointment cannot be created while this inquiry is ${item.status}. Appointments can be created for New, Assigned, or Contacted inquiries.`;
                    appointmentNotice.classList.toggle('hidden', canMakeAppointment);
                }
            }
            const statusSelect = document.getElementById('drawer-status-select');
            if (statusSelect) {
                statusSelect.value = inquiryStatusValues[item.status] || item.status;
            }
            const assignmentButtonLabel = document.getElementById('drawer-assign-btn-label');
            if (assignmentButtonLabel) {
                assignmentButtonLabel.textContent = assignedAgentName ? 'Reassign Agent' : 'Assign Agent';
            }

            // Customer Info
            document.getElementById('drawer-customer-name').textContent = item.customerName || 'Unknown customer';
            document.getElementById('drawer-customer-email').textContent = item.customerEmail || 'Not provided';
            document.getElementById('drawer-customer-phone').textContent = item.customerPhone || 'Not provided';
            const customerProfileLink = document.getElementById('drawer-customer-profile-link');
            if (customerProfileLink) {
                if (item.customerProfileUrl) {
                    customerProfileLink.href = item.customerProfileUrl;
                    customerProfileLink.classList.remove('hidden');
                } else {
                    customerProfileLink.removeAttribute('href');
                    customerProfileLink.classList.add('hidden');
                }
            }

            // Property Info
            const propertyImage = document.getElementById('drawer-property-image');
            const propertyImageFallback = document.getElementById('drawer-property-image-fallback');
            propertyImage.alt = `${item.propertyTitle || 'Property'} image`;
            propertyImage.classList.add('hidden');
            propertyImageFallback.classList.remove('hidden');
            propertyImage.onload = () => {
                propertyImage.classList.remove('hidden');
                propertyImageFallback.classList.add('hidden');
            };
            propertyImage.onerror = () => {
                propertyImage.classList.add('hidden');
                propertyImageFallback.classList.remove('hidden');
            };
            propertyImage.removeAttribute('src');
            if (item.propertyImage) {
                propertyImage.src = item.propertyImage;
            }
            document.getElementById('drawer-property-purpose').textContent = item.propertyPurpose || '—';
            document.getElementById('drawer-property-title').textContent = item.propertyTitle || 'Property unavailable';
            document.getElementById('drawer-property-location').querySelector('span').textContent = item.propertyLocation || 'Location not available';

            // Inquiry Info
            document.getElementById('drawer-inquiry-date').textContent = item.inquiryDate
                ? formatDisplayDate(item.inquiryDate)
                : '—';
            document.getElementById('drawer-inquiry-status-text').textContent = item.status || '—';
            const assignedAgentDetails = document.getElementById('drawer-inquiry-agent');
            if (assignedAgentDetails) {
                assignedAgentDetails.textContent = assignedAgentName || 'Unassigned';
            }
            const subjectWrap = document.getElementById('drawer-inquiry-subject-wrap');
            const subject = document.getElementById('drawer-inquiry-subject');
            subject.textContent = item.subject || '';
            subjectWrap.classList.toggle('hidden', !item.subject);
            document.getElementById('drawer-inquiry-message').textContent = item.message || 'No message provided';

            renderInquiryHistory(item);

            document.getElementById('details-drawer-overlay').classList.remove('hidden');
            loadInquiryMessages(item);
        }

        function openCustomerReplyModal(preserveDraft = false) {
            if (!isAgentInquiryView) return;

            const inquiry = inquiries.find(i => i.id === activeInquiryId);
            if (!inquiry) {
                showFlash('error', 'Select an inquiry before replying to the customer.');
                return;
            }
            if (!inquiry.customerEmail) {
                showFlash('error', 'The customer does not have an email address.');
                return;
            }

            const modal = document.getElementById('inquiry-customer-reply-modal');
            const form = document.getElementById('inquiry-customer-reply-form');
            const subjectInput = document.getElementById('customer-reply-subject');
            const messageInput = document.getElementById('customer-reply-message');
            const inquiryIdInput = document.getElementById('customer-reply-inquiry-id');

            document.getElementById('customer-reply-to').value = inquiry.customerEmail;
            const defaultSubject = `Re: ${inquiry.subject || 'Property inquiry'}`;
            subjectInput.value = preserveDraft
                ? @json(old('subject', ''))
                : defaultSubject.slice(0, 255);
            messageInput.value = preserveDraft
                ? @json(old('message', ''))
                : `Dear ${inquiry.customerName || 'Customer'},\n\nThank you for your interest in our property!\n\nWe are pleased to provide you with the property information below:\n\n**Property Details**\n- Property Name: ${inquiry.propertyTitle || 'Property unavailable'}\n- Property Type: ${inquiry.propertyType || 'Not specified'}\n- Location: ${inquiry.propertyLocation || 'Not specified'}\n- Price: ${inquiry.propertyPrice || 'Not specified'}\n- Bedrooms: ${inquiry.propertyBedrooms || 'Not specified'}\n- Bathrooms: ${inquiry.propertyBathrooms || 'Not specified'}\n- Area: ${inquiry.propertyArea || 'Not specified'}\n- Property Status: ${inquiry.propertyPurpose || 'Not specified'}\n\nIf you would like to know more about this property, arrange a viewing, or have any questions, please feel free to contact our property agent directly.\n\n**Your Property Agent's Contact Information**\n- Agent Name: ${inquiry.agentName || 'Not assigned'}\n- Email: ${inquiry.agentEmail || 'Not available'}\n- Phone: ${inquiry.agentPhone || 'Not available'}\n\nOur agent will be happy to assist you and provide any additional information you need.\n\nThank you for choosing Estate Luxe. We look forward to assisting you!\n\nBest regards,\n**Estate Luxe Team**`;
            inquiryIdInput.value = String(inquiry.id);
            form.action = inquiryCustomerReplyUrl.replace('__INQUIRY_ID__', inquiry.id);

            if (!modal.open) {
                modal.showModal();
            }
        }

        function closeDetailsDrawer() {
            document.getElementById('details-drawer-overlay').classList.add('hidden');
        }

        function openAssignModalFromDrawer() {
            if (activeInquiryId) {
                openAssignModal(activeInquiryId);
            }
        }

        // ======================================================================
        // 4G. AGENT ASSIGNMENT MODAL (Active Agents Only)
        // ======================================================================
        function openAssignModal(inquiryId) {
            if (!isAdminInquiryView) return;
            if (assignmentUpdateInFlight) return;

            const item = inquiries.find(i => i.id === inquiryId);
            if (!item) return;

            activeInquiryId = item.id;
            selectedAssignAgentId = item.agentId || null;

            document.getElementById('modal-inquiry-ref').textContent = item.reference;
            document.getElementById('modal-inquiry-customer').textContent = item.customerName;
            document.getElementById('modal-inquiry-property').textContent = item.propertyTitle;

            document.getElementById('assign-validation-error').classList.add('hidden');
            document.getElementById('agent-search-input').classList.remove('border-[#DC2626]');

            const currentAgent = getAgentById(selectedAssignAgentId);
            document.getElementById('agent-search-input').value = currentAgent ? currentAgent.name : '';
            updateSelectedAgentPreview(currentAgent);
            renderAgentDropdownOptions('');

            const unassignButton = document.getElementById('unassign-agent-btn');
            if (unassignButton) {
                unassignButton.classList.toggle('hidden', !item.agentId);
            }

            document.getElementById('assign-modal-overlay').classList.remove('hidden');
        }

        function closeAssignModal() {
            document.getElementById('assign-modal-overlay').classList.add('hidden');
            showAgentDropdown(false);
        }

        function showAgentDropdown(visible) {
            const list = document.getElementById('agent-dropdown-list');
            if (visible) {
                list.classList.remove('hidden');
            } else {
                list.classList.add('hidden');
            }
        }

        function filterAgentOptions(searchText) {
            if (assignmentUpdateInFlight) return;

            selectedAssignAgentId = null;
            updateSelectedAgentPreview(null);
            renderAgentDropdownOptions(searchText);
            showAgentDropdown(true);
        }

        function renderAgentDropdownOptions(searchText) {
            const q = searchText.trim().toLowerCase();
            // Strictly exclude inactive agents
            const activeAgents = agents.filter(a => a.active && (!q || a.name.toLowerCase().includes(q) || a.role.toLowerCase().includes(q)));
            const list = document.getElementById('agent-dropdown-list');

            if (activeAgents.length === 0) {
                list.innerHTML = `<div class="px-3.5 py-3 text-xs text-[#64748B]">No active agents match "${searchText}".</div>`;
                return;
            }

            list.innerHTML = activeAgents.map(agent => `
                <button type="button" onclick="selectAgentOption(${agent.id})" class="w-full text-left px-3.5 py-2.5 hover:bg-[#F8F9FA] flex items-center justify-between gap-2 transition-colors">
                    <div>
                        <p class="text-sm font-medium text-[#0F172A]">${agent.name}</p>
                        <p class="text-xs text-[#64748B]">${agent.role}</p>
                    </div>
                    <span class="text-[11px] text-[#64748B] bg-slate-100 px-2 py-0.5 rounded">
                        ${agent.activeInquiries} active
                    </span>
                </button>
            `).join('');
        }

        function selectAgentOption(agentId) {
            if (assignmentUpdateInFlight) return;

            const agent = getAgentById(agentId);
            if (!agent || !agent.active) return;

            selectedAssignAgentId = agent.id;
            document.getElementById('agent-search-input').value = agent.name;
            document.getElementById('agent-search-input').classList.remove('border-[#DC2626]');
            document.getElementById('assign-validation-error').classList.add('hidden');

            updateSelectedAgentPreview(agent);
            showAgentDropdown(false);
        }

        function updateSelectedAgentPreview(agent) {
            const preview = document.getElementById('selected-agent-preview');
            if (!agent) {
                preview.classList.add('hidden');
                return;
            }
            document.getElementById('selected-agent-initials').textContent = agent.name.split(' ').map(n => n[0]).slice(0, 2).join('');
            document.getElementById('selected-agent-name').textContent = agent.name;
            document.getElementById('selected-agent-meta').textContent = `${agent.role} · ${agent.activeInquiries} active inquiries`;
            preview.classList.remove('hidden');
        }

        async function confirmAgentAssignment() {
            if (assignmentUpdateInFlight) return;

            if (!selectedAssignAgentId) {
                document.getElementById('assign-validation-error').classList.remove('hidden');
                document.getElementById('agent-search-input').classList.add('border-[#DC2626]');
                document.getElementById('agent-search-input').focus();
                return;
            }

            const inquiry = inquiries.find(i => i.id === activeInquiryId);
            const agent = getAgentById(selectedAssignAgentId);
            if (!inquiry) {
                showFlash('error', 'The selected inquiry could not be found. Please close and reopen the assignment form.');
                return;
            }
            if (!agent) {
                showFlash('error', 'The selected Agent is no longer available. Please choose another Agent.');
                return;
            }

            const confirmButton = document.getElementById('confirm-assignment-btn');
            const confirmButtonLabel = confirmButton.textContent;
            const searchInput = document.getElementById('agent-search-input');
            const assignmentUrl = inquiryAssignmentUrl.replace('__INQUIRY_ID__', inquiry.id);

            assignmentUpdateInFlight = true;
            confirmButton.disabled = true;
            confirmButton.textContent = 'Assigning...';
            searchInput.disabled = true;

            try {
                const response = await fetch(assignmentUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: JSON.stringify({ agent_id: agent.id }),
                });

                if (!response.ok) {
                    let message = 'The Agent assignment could not be saved. Please try again.';
                    if (response.headers.get('Content-Type')?.includes('application/json')) {
                        const payload = await response.json();
                        message = payload?.errors?.agent_id?.[0] || payload?.message || message;
                    }
                    throw new Error(message);
                }

                const responseUrl = new URL(response.url);
                const currentPageUrl = new URL(window.location.href);
                if (
                    !response.redirected
                    || responseUrl.origin !== currentPageUrl.origin
                    || responseUrl.pathname !== currentPageUrl.pathname
                    || responseUrl.search !== currentPageUrl.search
                ) {
                    throw new Error('The assignment could not be confirmed. Refresh the page before trying again.');
                }

                inquiry.agentId = agent.id;
                inquiry.agentName = agent.name;

                closeAssignModal();
                renderInquiries();
                if (
                    activeInquiryId === inquiry.id
                    && !document.getElementById('details-drawer-overlay').classList.contains('hidden')
                ) {
                    openDetailsDrawer(inquiry.id);
                }

                showFlash('success', `Inquiry ${inquiry.reference} has been assigned to ${agent.name}.`);
            } catch (error) {
                showFlash('error', error.message || 'The Agent assignment could not be saved. Please try again.');
            } finally {
                assignmentUpdateInFlight = false;
                confirmButton.disabled = false;
                confirmButton.textContent = confirmButtonLabel;
                searchInput.disabled = false;
            }
        }

        async function unassignInquiryAgent() {
            if (assignmentUpdateInFlight) return;

            const unassignButton = document.getElementById('unassign-agent-btn');
            if (!unassignButton) return;

            const inquiry = inquiries.find(i => i.id === activeInquiryId);
            if (!inquiry || !inquiry.agentId) {
                showFlash('error', 'This inquiry no longer has an assigned Agent. Refresh and try again.');
                return;
            }

            const currentAgent = getAgentById(inquiry.agentId);
            const agentName = inquiry.agentName || currentAgent?.name || 'the assigned Agent';
            if (!window.confirm(`Unassign ${agentName} from inquiry ${inquiry.reference}?`)) return;

            const assignButton = document.getElementById('confirm-assignment-btn');
            const assignButtonLabel = assignButton.textContent;
            const unassignButtonLabel = unassignButton.textContent;
            const searchInput = document.getElementById('agent-search-input');
            const unassignUrl = inquiryUnassignUrl.replace('__INQUIRY_ID__', inquiry.id);

            assignmentUpdateInFlight = true;
            assignButton.disabled = true;
            unassignButton.disabled = true;
            unassignButton.textContent = 'Unassigning...';
            searchInput.disabled = true;

            try {
                const response = await fetch(unassignUrl, {
                    method: 'DELETE',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                });

                if (!response.ok) {
                    let message = 'The Agent could not be unassigned. Please try again.';
                    if (response.headers.get('Content-Type')?.includes('application/json')) {
                        const payload = await response.json();
                        message = payload?.message || message;
                    }
                    throw new Error(message);
                }

                const responseUrl = new URL(response.url);
                const currentPageUrl = new URL(window.location.href);
                if (
                    !response.redirected
                    || responseUrl.origin !== currentPageUrl.origin
                    || responseUrl.pathname !== currentPageUrl.pathname
                    || responseUrl.search !== currentPageUrl.search
                ) {
                    throw new Error('The unassignment could not be confirmed. Refresh the page before trying again.');
                }

                inquiry.agentId = null;
                inquiry.agentName = null;
                closeAssignModal();
                renderInquiries();
                if (
                    activeInquiryId === inquiry.id
                    && !document.getElementById('details-drawer-overlay').classList.contains('hidden')
                ) {
                    openDetailsDrawer(inquiry.id);
                }

                showFlash('success', `${agentName} has been unassigned from inquiry ${inquiry.reference}.`);
            } catch (error) {
                showFlash('error', error.message || 'The Agent could not be unassigned. Please try again.');
            } finally {
                assignmentUpdateInFlight = false;
                assignButton.disabled = false;
                unassignButton.disabled = false;
                unassignButton.textContent = unassignButtonLabel;
                searchInput.disabled = false;
                assignButton.textContent = assignButtonLabel;
            }
        }

        // ======================================================================
        // STATUS UPDATE WITH CONFIRMATION DIALOG
        // ======================================================================
        function promptStatusChange(newStatus) {
            const inquiry = inquiries.find(i => i.id === activeInquiryId);
            if (!inquiry) return;

            const currentStatus = inquiryStatusValues[inquiry.status] || inquiry.status;
            if (!newStatus || currentStatus === newStatus) {
                document.getElementById('drawer-status-select').value = currentStatus;
                return;
            }

            pendingStatusValue = newStatus;
            const currentLabel = inquiryStatusLabels[currentStatus] || inquiry.status;
            const newLabel = inquiryStatusLabels[newStatus] || newStatus;
            document.getElementById('confirm-dialog-message').textContent =
                `Change status of ${inquiry.reference} from "${currentLabel}" to "${newLabel}"?`;
            document.getElementById('confirm-dialog-overlay').classList.remove('hidden');
        }

        function closeConfirmDialog() {
            document.getElementById('confirm-dialog-overlay').classList.add('hidden');
            const inquiry = inquiries.find(i => i.id === activeInquiryId);
            if (inquiry) {
                document.getElementById('drawer-status-select').value = inquiryStatusValues[inquiry.status] || inquiry.status;
            }
            pendingStatusValue = null;
        }

        async function executeStatusChange() {
            const inquiry = inquiries.find(i => i.id === activeInquiryId);
            if (!inquiry || !pendingStatusValue || statusUpdateInFlight) return;

            const newStatus = pendingStatusValue;
            const newStatusLabel = inquiryStatusLabels[newStatus] || newStatus;
            const confirmButton = document.getElementById('confirm-status-btn');
            const confirmButtonLabel = confirmButton.textContent;
            const statusSelect = document.getElementById('drawer-status-select');

            statusUpdateInFlight = true;
            confirmButton.disabled = true;
            confirmButton.textContent = 'Updating...';
            statusSelect.disabled = true;

            try {
                const response = await fetch(inquiryStatusUpdateUrl.replace('__INQUIRY_ID__', inquiry.id), {
                    method: 'PATCH',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: JSON.stringify({ status: newStatus }),
                });

                if (!response.ok) {
                    let message = 'The status could not be updated. Please try again.';
                    if (response.headers.get('Content-Type')?.includes('application/json')) {
                        const payload = await response.json();
                        message = payload?.errors?.status?.[0] || payload?.message || message;
                    }
                    throw new Error(message);
                }

                // updateStatus returns back() on success; reject redirects elsewhere.
                const responseUrl = new URL(response.url);
                const currentPageUrl = new URL(window.location.href);
                if (
                    !response.redirected
                    || responseUrl.origin !== currentPageUrl.origin
                    || responseUrl.pathname !== currentPageUrl.pathname
                    || responseUrl.search !== currentPageUrl.search
                ) {
                    throw new Error('The status could not be updated. Please try again.');
                }

                inquiry.status = newStatusLabel;

                document.getElementById('confirm-dialog-overlay').classList.add('hidden');
                pendingStatusValue = null;

                renderInquiries();
                openDetailsDrawer(inquiry.id);
                showFlash('success', `Inquiry ${inquiry.reference} status updated to ${newStatusLabel}.`);
            } catch (error) {
                document.getElementById('confirm-dialog-overlay').classList.add('hidden');
                pendingStatusValue = null;
                document.getElementById('drawer-status-select').value = inquiryStatusValues[inquiry.status] || inquiry.status;
                showFlash('error', error.message || 'The status could not be updated. Please try again.');
            } finally {
                statusUpdateInFlight = false;
                confirmButton.disabled = false;
                confirmButton.textContent = confirmButtonLabel;
                statusSelect.disabled = false;
            }
        }

        // ======================================================================
        // FLASH MESSAGES
        // ======================================================================
        function showFlash(type, text) {
            const banner = document.getElementById('flash-banner');
            const msg = document.getElementById('flash-message');
            const icon = document.getElementById('flash-icon');

            banner.className = 'rounded-lg border px-4 py-3 flex items-center justify-between gap-3 transition-all';
            if (type === 'success') {
                banner.classList.add('bg-emerald-50', 'border-emerald-200', 'text-[#16A34A]');
                icon.innerHTML = `<svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>`;
            } else {
                banner.classList.add('bg-slate-100', 'border-slate-300', 'text-[#0F172A]');
                icon.innerHTML = `<svg class="w-4 h-4 shrink-0 text-[#C6A15B]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>`;
            }

            msg.textContent = text;
            banner.classList.remove('hidden');
        }

        function hideFlash() {
            document.getElementById('flash-banner').classList.add('hidden');
        }

        // Close agent dropdown when clicking outside
        document.addEventListener('click', function (e) {
            const input = document.getElementById('agent-search-input');
            const list = document.getElementById('agent-dropdown-list');
            if (input && list && !input.contains(e.target) && !list.contains(e.target)) {
                showAgentDropdown(false);
            }
        });

        // Initial Render
        @if ($isAgentInquiryView)
            const customerReplyButton = document.getElementById('drawer-reply-to-customer-btn');
            const customerReplyModal = document.getElementById('inquiry-customer-reply-modal');
            customerReplyButton?.addEventListener('click', () => openCustomerReplyModal());
            customerReplyModal?.querySelectorAll('[data-customer-reply-close]').forEach((button) => {
                button.addEventListener('click', () => customerReplyModal.close());
            });
            customerReplyModal?.addEventListener('click', (event) => {
                if (event.target === customerReplyModal) {
                    customerReplyModal.close();
                }
            });

            @if ($showCustomerReplyModal)
                const replyInquiryId = Number(@json(old('reply_inquiry_id')));
                if (Number.isSafeInteger(replyInquiryId) && replyInquiryId > 0) {
                    openDetailsDrawer(replyInquiryId);
                    openCustomerReplyModal(true);
                }
            @endif
        @endif

        @if (session('email_reply_sent'))
            showFlash('success', 'Email sent to the customer.');
        @endif

        document.addEventListener('DOMContentLoaded', renderInquiries);
    </script>
@endsection
