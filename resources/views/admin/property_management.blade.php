@extends('layouts.app')

@section('title', ($activeRole?->name ?? null) === 'Agent' ? 'My Properties' : 'Property Management')
@section('description', ($activeRole?->name ?? null) === 'Agent' ? 'Your assigned property portfolio.' : 'Manage property records, review submissions, and monitor property listings.')

@push('head')
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link
      href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@500;600;700&display=swap"
      rel="stylesheet"
    />
    <style>
      .property-management-page {
        --color-primary: #0f172a;
        --color-secondary: #1e293b;
        --color-bg: #f8f9fa;
        --color-surface: #ffffff;
        --color-accent: #C6A15B;
        --color-text-primary: #0f172a;
        --color-text-secondary: #64748b;
        --color-border: #e2e8f0;
        font-family: "Inter", system-ui, sans-serif;
        background-color: var(--color-bg);
        color: var(--color-text-primary);
        -webkit-font-smoothing: antialiased;
        -moz-osx-font-smoothing: grayscale;
      }

      .property-management-page h1,
      .property-management-page h2,
      .property-management-page h3,
      .property-management-page h4,
      .property-management-page .font-heading {
        font-family: "Plus Jakarta Sans", "Inter", system-ui, sans-serif;
      }

      .property-management-page .tabular-nums {
        font-variant-numeric: tabular-nums;
      }

      .admin-property-workspace {
        --pm-bg: #ffffff;
        --pm-panel: #ffffff;
        --pm-border: #e2e8f0;
        --pm-muted: #64748b;
        border-radius: 1.25rem;
        border: 1px solid #e2e8f0;
        background: var(--pm-bg);
        color: #0f172a;
        padding: 1.5rem;
      }
      .admin-property-workspace h1,
      .admin-property-workspace h2,
      .admin-property-workspace h3 { color: #0f172a; }
      .admin-property-workspace .admin-property-kpi {
        position: relative;
        min-height: 118px;
        overflow: hidden;
        border: 1px solid var(--pm-border);
        border-radius: 1rem;
        background: linear-gradient(145deg,#1b2a40,#142136);
        padding: 1rem 1.1rem;
        box-shadow: 0 12px 28px rgba(2,6,23,.24);
      }
      .admin-property-workspace .admin-property-kpi:nth-child(5n+1) { border-color:#8c7545; background:linear-gradient(145deg,#393323,#222638); }
      .admin-property-workspace .admin-property-kpi:nth-child(5n+2) { border-color:#765f36; background:linear-gradient(145deg,#322d24,#222638); }
      .admin-property-workspace .admin-property-kpi:nth-child(5n+3) { border-color:#287363; background:linear-gradient(145deg,#16463f,#172c3a); }
      .admin-property-workspace .admin-property-kpi:nth-child(5n+4) { border-color:#345d8d; background:linear-gradient(145deg,#1c385e,#17263f); }
      .admin-property-workspace .admin-property-kpi:nth-child(5n) { border-color:#665092; background:linear-gradient(145deg,#392959,#24243e); }
      .admin-property-workspace .admin-property-kpi > div:first-child { padding-right:2.7rem; }
      .admin-property-workspace .admin-property-kpi .text-\[11px\] { font-size:.75rem; line-height:1.35rem; }
      .admin-property-workspace .admin-property-kpi .text-2xl { font-size:2rem; line-height:2.25rem; }
      .admin-property-workspace .admin-property-kpi .admin-property-kpi-icon {
        position:absolute; top:1rem; right:1rem; display:grid; width:2rem; height:2rem;
        place-items:center; border:1px solid currentColor; border-radius:.65rem;
        background:rgba(255,255,255,.08); color:#f4c95d;
      }
      .admin-property-workspace .admin-property-kpi:nth-child(5n+2) .admin-property-kpi-icon { color:#f4c95d; }
      .admin-property-workspace .admin-property-kpi:nth-child(5n+3) .admin-property-kpi-icon { color:#55d6a6; }
      .admin-property-workspace .admin-property-kpi:nth-child(5n+4) .admin-property-kpi-icon { color:#69aefb; }
      .admin-property-workspace .admin-property-kpi:nth-child(5n) .admin-property-kpi-icon { color:#c49aff; }
      .admin-property-workspace .admin-property-kpi .admin-property-kpi-icon svg { width:1rem; height:1rem; }
      .admin-property-workspace .admin-property-kpi .text-semantic-text-muted { color:#c3cfdd; }
      .admin-property-workspace .admin-property-kpi .text-luxe-primary,
      .admin-property-workspace .admin-property-kpi .text-amber-700,
      .admin-property-workspace .admin-property-kpi .text-emerald-700,
      .admin-property-workspace .admin-property-kpi .text-blue-700 { color:#fff; }
      .property-management-page .agent-property-kpi {
        min-height:118px;
        overflow:hidden;
        border:1px solid #35465c;
        border-radius:1rem;
        background:linear-gradient(145deg,#1b2a40,#142136);
        padding:1rem;
        box-shadow:0 12px 28px rgba(2,6,23,.18);
        transition:filter .18s ease;
      }
      .property-management-page .agent-property-kpi[data-kpi-tone="gold"] { border-color:#8c7545; background:linear-gradient(145deg,#393323,#222638); }
      .property-management-page .agent-property-kpi[data-kpi-tone="amber"] { border-color:#765f36; background:linear-gradient(145deg,#322d24,#222638); }
      .property-management-page .agent-property-kpi[data-kpi-tone="emerald"] { border-color:#287363; background:linear-gradient(145deg,#16463f,#172c3a); }
      .property-management-page .agent-property-kpi[data-kpi-tone="sky"] { border-color:#345d8d; background:linear-gradient(145deg,#1c385e,#17263f); }
      .property-management-page .agent-property-kpi[data-kpi-tone="violet"] { border-color:#665092; background:linear-gradient(145deg,#392959,#24243e); }
      .property-management-page .agent-property-kpi:hover { filter:brightness(1.08); }
      .property-management-page .agent-property-kpi-label { color:#c3cfdd; }
      .property-management-page .agent-property-kpi-value { color:#fff; }
      .property-management-page .agent-property-kpi-icon {
        border:1px solid currentColor;
        background:rgba(255,255,255,.08);
        color:#f4c95d;
      }
      .property-management-page .agent-property-kpi[data-kpi-tone="emerald"] .agent-property-kpi-icon { color:#55d6a6; }
      .property-management-page .agent-property-kpi[data-kpi-tone="sky"] .agent-property-kpi-icon { color:#69aefb; }
      .property-management-page .agent-property-kpi[data-kpi-tone="violet"] .agent-property-kpi-icon { color:#c49aff; }
      @media (max-width: 767px) { .property-management-page .agent-property-kpi { min-height:108px; } }
      .admin-property-workspace .admin-property-table { overflow:hidden; border:1px solid var(--pm-border); border-radius:1rem; background:var(--pm-panel); box-shadow:0 8px 24px rgba(15,23,42,.06); }
      .admin-property-workspace .admin-property-table { font-size:.875rem; }
      .admin-property-workspace .admin-property-table tbody .text-xs { font-size:.875rem; }
      .admin-property-workspace .admin-property-table th { font-size:.7rem; }
      .admin-property-workspace .admin-property-table [class~="text-[11px]"] { font-size:.75rem; line-height:1.25rem; }
      .admin-property-workspace .admin-property-table .bg-semantic-page { background:#f1f5f9; }
      .admin-property-workspace .admin-property-table .bg-semantic-page\/70 { background:#f8fafc; }
      .admin-property-workspace .admin-property-table .bg-semantic-surface { background:#ffffff; }
      .admin-property-workspace .admin-property-table .border-semantic-border,
      .admin-property-workspace .admin-property-table .divide-semantic-border > :not([hidden]) ~ :not([hidden]) { border-color:var(--pm-border); }
      .admin-property-workspace .admin-property-table .text-luxe-primary { color:#0f172a; }
      .admin-property-workspace .admin-property-table .text-semantic-text-muted { color:var(--pm-muted); }
      .admin-property-workspace .admin-property-table .text-slate-400 { color:#64748b; }
      .admin-property-workspace .admin-property-table .hover\:bg-semantic-page:hover { background:#f8fafc; }
      .admin-property-workspace .admin-property-table input,
      .admin-property-workspace .admin-property-table select { border-color:var(--pm-border); background:#ffffff; color:#0f172a; }
      .admin-property-workspace .admin-property-table input::placeholder { color:#94a3b8; }
      .admin-property-workspace .admin-property-table .input-control { border-color:var(--pm-border); background:#ffffff; color:#0f172a; }
      .admin-property-workspace .admin-property-table .input-control:focus { border-color:#c6a15b; }
      .admin-property-workspace .admin-property-table #paginationBar { color:var(--pm-muted); }
      .admin-property-workspace .admin-property-table #emptyState { background:#ffffff; }
      @media (max-width: 767px) { .admin-property-workspace { padding:1rem; } }

      /* Precision scrollbars */
      .property-management-page ::-webkit-scrollbar {
        width: 5px;
        height: 5px;
      }
      .property-management-page ::-webkit-scrollbar-track {
        background: transparent;
      }
      .property-management-page ::-webkit-scrollbar-thumb {
        background: #cbd5e1;
        border-radius: 3px;
      }
      .property-management-page ::-webkit-scrollbar-thumb:hover {
        background: #94a3b8;
      }

      #propertyDrawerOverlay {
        isolation: isolate;
      }

      #propertyDrawerOverlay > .property-drawer-backdrop {
        position: fixed;
        inset: 0;
        z-index: 0;
        background: rgba(11, 17, 32, 0.68);
        backdrop-filter: blur(3px);
      }

      #propertyDrawerOverlay > .property-drawer-shell {
        position: fixed;
        inset: 0 0 0 auto;
        z-index: 1;
        display: flex;
        width: min(42rem, 100vw);
        min-width: 0;
      }

      #propertyDrawerPanel {
        display: flex;
        width: 100%;
        min-width: 0;
        min-height: 0;
        height: 100%;
        flex-direction: column;
        overflow: hidden;
        border-left: 1px solid rgb(var(--color-brand) / 0.42);
        background: var(--theme-surface) !important;
        box-shadow: -1.5rem 0 4rem rgba(2, 6, 23, 0.2);
        isolation: isolate;
      }

      #propertyDrawerPanel > .property-drawer-header {
        position: relative;
        z-index: 1;
        flex: 0 0 auto;
        border-bottom: 2px solid rgb(var(--color-brand));
        background: linear-gradient(112deg, #0b1120, #1e293b);
        box-shadow: 0 8px 20px rgba(2, 6, 23, 0.12);
      }

      #propertyDrawerPanel > .property-drawer-header button:hover {
        color: rgb(var(--color-brand));
        background: rgba(255, 255, 255, 0.08);
      }

      #propertyDrawerBody {
        flex: 1 1 auto;
        min-width: 0;
        min-height: 0;
        overflow-x: hidden;
        overflow-y: auto;
        overscroll-behavior: contain;
        background: var(--theme-canvas) !important;
        padding: 1.25rem 1rem;
      }

      #propertyDrawerBody > * {
        min-width: 0;
      }

      #propertyDrawerBody .property-drawer-summary {
        display: block;
        overflow: hidden;
        border: 1px solid rgb(var(--color-brand) / 0.3);
        border-radius: 0.9rem;
        background: var(--theme-surface) !important;
        color: inherit;
        text-decoration: none;
        box-shadow: 0 12px 28px rgba(15, 23, 42, 0.08);
        transition: border-color 180ms ease, box-shadow 180ms ease, transform 180ms ease;
      }

      #propertyDrawerBody .property-drawer-summary:hover,
      #propertyDrawerBody .property-drawer-summary:focus-visible {
        border-color: rgb(var(--color-brand) / 0.75);
        box-shadow: 0 18px 42px rgba(15, 23, 42, 0.1);
        transform: translateY(-2px);
      }

      #propertyDrawerBody .property-drawer-summary:hover h3,
      #propertyDrawerBody .property-drawer-summary:focus-visible h3 {
        color: rgb(var(--color-brand-text));
      }

      #propertyDrawerBody .property-drawer-summary > div:first-child {
        position: relative;
      }

      #propertyDrawerBody .property-drawer-summary > div:first-child::after {
        position: absolute;
        inset: 45% 0 0;
        background: linear-gradient(180deg, transparent, rgba(11, 17, 32, 0.28));
        content: "";
        pointer-events: none;
      }

      #propertyDrawerBody .property-drawer-summary img {
        transition: transform 500ms cubic-bezier(0.22, 1, 0.36, 1);
      }

      #propertyDrawerBody .property-drawer-summary:hover img,
      #propertyDrawerBody .property-drawer-summary:focus-visible img {
        transform: scale(1.025);
      }

      #propertyDrawerBody .property-drawer-status-badges {
        position: absolute;
        inset: 0.75rem 0.75rem auto;
        z-index: 1;
        display: flex;
        flex-wrap: wrap;
        gap: 0.5rem;
      }

      #propertyDrawerBody .property-drawer-summary-info {
        display: grid;
        grid-template-columns: minmax(0, 1fr) minmax(0, 14rem);
        align-items: center;
        gap: 1rem;
        min-width: 0;
        border-top: 1px solid rgb(var(--color-brand) / 0.24);
        background: var(--theme-surface) !important;
        padding: 1rem;
      }

      #propertyDrawerBody .property-drawer-summary .text-luxe-primary,
      #propertyDrawerBody .property-drawer-listing .text-luxe-primary,
      #propertyDrawerBody .property-drawer-specification .text-luxe-primary,
      #propertyDrawerBody .property-drawer-governance .text-luxe-primary,
      #propertyDrawerBody .property-drawer-audit-entry .text-luxe-primary {
        color: var(--theme-text);
      }

      #propertyDrawerBody .property-drawer-summary-copy,
      #propertyDrawerBody .property-drawer-summary-price,
      #propertyDrawerBody .property-drawer-listing-info {
        min-width: 0;
        overflow-wrap: anywhere;
      }

      #propertyDrawerBody .property-drawer-summary-price {
        text-align: right;
      }

      #propertyDrawerBody .property-drawer-listings {
        min-width: 0;
        border: 1px solid var(--theme-border);
        border-radius: 0.9rem;
        background: var(--theme-surface) !important;
        padding: 1rem;
        box-shadow: 0 8px 20px rgba(15, 23, 42, 0.04);
      }

      #propertyDrawerBody .property-drawer-listings-heading,
      #propertyDrawerBody .property-drawer-listing-meta {
        display: flex;
        min-width: 0;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 0.75rem;
      }

      #propertyDrawerBody .property-drawer-listings-heading {
        border-bottom: 1px solid var(--theme-border);
        padding-bottom: 0.75rem;
      }

      #propertyDrawerBody .property-drawer-listings-heading h3 {
        color: var(--theme-text);
        font-size: 0.7rem;
        letter-spacing: 0.08em;
        text-transform: uppercase;
      }

      #propertyDrawerBody .property-drawer-listings-heading > button {
        border-color: rgb(var(--color-brand));
        background: rgb(var(--color-brand));
        color: #0f172a;
        transition: background-color 160ms ease, box-shadow 160ms ease, transform 160ms ease;
      }

      #propertyDrawerBody .property-drawer-listings-heading > button:hover {
        background: #d2b77e;
        box-shadow: 0 4px 12px rgb(var(--color-brand) / 0.28);
        transform: translateY(-1px);
      }

      #propertyDrawerBody .property-drawer-listing-meta > span {
        max-width: 100%;
        overflow-wrap: anywhere;
        white-space: normal;
      }

      #propertyDrawerBody .property-drawer-listing {
        display: grid;
        grid-template-columns: minmax(0, 1fr) auto;
        align-items: center;
        gap: 0.75rem;
        min-width: 0;
        border: 1px solid var(--theme-border);
        border-left: 2px solid rgb(var(--color-brand) / 0.72);
        border-radius: 0.65rem;
        background: var(--theme-surface-muted) !important;
        padding: 0.75rem;
      }

      #propertyDrawerBody .property-drawer-listing-action {
        border-color: var(--theme-border);
        background: var(--theme-surface) !important;
        color: var(--theme-text);
        transition: border-color 160ms ease, background-color 160ms ease;
      }

      #propertyDrawerBody .property-drawer-listing-action:hover {
        border-color: rgb(var(--color-brand) / 0.72);
        background: rgb(var(--color-brand) / 0.12) !important;
      }

      #propertyDrawerBody .property-drawer-listing-price {
        margin-top: 0.25rem;
        overflow-wrap: anywhere;
      }

      #propertyDrawerBody .property-drawer-specifications {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 0.75rem;
      }

      #propertyDrawerBody .property-drawer-specification {
        min-width: 0;
        overflow-wrap: anywhere;
        border: 1px solid var(--theme-border);
        border-top: 2px solid rgb(var(--color-brand) / 0.72);
        border-radius: 0.65rem;
        background: var(--theme-surface) !important;
        padding: 0.75rem;
        box-shadow: 0 4px 12px rgba(15, 23, 42, 0.035);
      }

      #propertyDrawerBody .property-drawer-specification dt {
        color: var(--theme-text-muted);
        font-size: 0.65rem;
        font-weight: 600;
        letter-spacing: 0.04em;
        text-transform: uppercase;
      }

      #propertyDrawerBody .property-drawer-specification dd {
        color: var(--theme-text);
      }

      #propertyDrawerBody .property-drawer-governance {
        min-width: 0;
        border: 1px solid var(--theme-border);
        border-radius: 0.9rem;
        background: var(--theme-surface) !important;
        padding: 1rem;
        box-shadow: 0 8px 20px rgba(15, 23, 42, 0.04);
      }

      #propertyDrawerBody .property-drawer-governance-heading {
        display: flex;
        min-width: 0;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 0.5rem;
        border-bottom: 1px solid rgb(var(--color-brand) / 0.3);
        padding-bottom: 0.75rem;
      }

      #propertyDrawerBody .property-drawer-governance-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 0.75rem;
      }

      #propertyDrawerBody .property-drawer-governance-field {
        min-width: 0;
        overflow-wrap: anywhere;
      }

      #propertyDrawerBody .property-drawer-audit-entry {
        border-color: rgb(var(--color-brand) / 0.72);
      }

      #propertyDrawerFooter {
        position: relative;
        z-index: 1;
        display: flex;
        flex: 0 0 auto;
        min-width: 0;
        flex-direction: column;
        gap: 0.625rem;
        border-top: 1px solid rgb(var(--color-brand) / 0.4);
        background: var(--theme-surface) !important;
        padding: 0.875rem 1rem;
        box-shadow: 0 -8px 20px rgba(15, 23, 42, 0.04);
      }

      #propertyDrawerFooter .property-drawer-footer-group {
        display: flex;
        min-width: 0;
        flex-wrap: wrap;
        align-items: center;
        gap: 0.5rem;
      }

      #propertyDrawerFooter .property-drawer-footer-secondary > button,
      #propertyDrawerFooter .property-drawer-footer-secondary > a {
        min-height: 2.5rem;
        border-radius: 0.65rem;
        transition: background-color 160ms ease, border-color 160ms ease, box-shadow 160ms ease;
      }

      #propertyDrawerFooter .property-drawer-footer-secondary > button {
        border-color: var(--theme-border);
        background: var(--theme-surface);
        color: var(--theme-text);
      }

      #propertyDrawerFooter .property-drawer-footer-secondary > button:hover {
        background: var(--theme-surface-muted);
      }

      #propertyDrawerFooter .property-drawer-footer-secondary > a {
        border-color: rgb(var(--color-brand));
        background: rgb(var(--color-brand));
        color: #0f172a;
      }

      #propertyDrawerFooter .property-drawer-footer-secondary > a:hover {
        background: #d2b77e;
        box-shadow: 0 4px 12px rgb(var(--color-brand) / 0.24);
      }

      #propertyDrawerPanel button:focus-visible,
      #propertyDrawerPanel a:focus-visible {
        outline: 2px solid rgb(var(--color-brand));
        outline-offset: 2px;
      }

      @media (max-width: 767px) {
        #propertyDrawerBody .property-drawer-summary-info,
        #propertyDrawerBody .property-drawer-listing,
        #propertyDrawerBody .property-drawer-governance-grid {
          grid-template-columns: minmax(0, 1fr);
        }

        #propertyDrawerBody .property-drawer-summary-price {
          text-align: left;
        }

        #propertyDrawerBody .property-drawer-specifications {
          grid-template-columns: repeat(2, minmax(0, 1fr));
        }

        #propertyDrawerBody .property-drawer-listing-action,
        #propertyDrawerFooter .property-drawer-footer-group > button,
        #propertyDrawerFooter .property-drawer-footer-group > a {
          width: 100%;
          justify-content: center;
        }
      }

      @media (max-width: 479px) {
        #propertyDrawerBody .property-drawer-specifications {
          grid-template-columns: minmax(0, 1fr);
        }
      }

      @media (prefers-reduced-motion: reduce) {
        #propertyDrawerBody .property-drawer-summary,
        #propertyDrawerBody .property-drawer-summary img {
          transition: none;
        }
      }

      @media (min-width: 768px) {
        #propertyDrawerBody {
          padding: 1.5rem;
        }

        #propertyDrawerFooter {
          flex-direction: row;
          align-items: center;
          justify-content: space-between;
          padding-right: 1.5rem;
          padding-left: 1.5rem;
        }

        #propertyDrawerFooter .property-drawer-footer-secondary {
          justify-content: flex-end;
        }
      }
    </style>
@endpush

@section('content')
  <div class="property-management-page w-full">
    @if (($activeRole?->name ?? null) === 'Agent')
          <div class="w-full space-y-6">
            @php
              $hasAgentPropertyFilters = filled($filters['search'])
                  || $filters['approval_status'] !== 'ALL'
                  || $filters['listing_status'] !== 'ALL'
                  || filled($filters['category_id'])
                  || $filters['purpose'] !== 'ALL';
            @endphp

            @if ($errors->any())
              <div role="alert" class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                <ul class="list-inside list-disc space-y-1">
                  @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                  @endforeach
                </ul>
              </div>
            @endif

            <section class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end" aria-label="Agent property actions">
              <div>
                <p class="text-xs font-semibold uppercase tracking-[0.16em] text-[#9A7A40]">Property portfolio</p>
                <p class="mt-2 max-w-2xl text-sm leading-6 text-[#64748B]">Review properties currently assigned to you.</p>
              </div>
              <a href="{{ route('role.add-property', ['roleSlug' => $roleSlugs[$activeRole->id]]) }}" class="inline-flex min-h-10 shrink-0 items-center justify-center gap-2 rounded-lg bg-[#0F172A] px-4 text-sm font-semibold text-white transition-colors hover:bg-[#1E293B]">
                <x-icon name="plus" class="h-4 w-4 text-[#D2B77E]" />
                Add Property
              </a>
            </section>

            <section class="grid grid-cols-2 gap-3 sm:grid-cols-3 xl:grid-cols-5" aria-label="Property portfolio statistics">
              @foreach ([
                ['label' => 'My Properties', 'value' => $statistics['total_properties'], 'icon' => 'house', 'kpiTone' => 'gold'],
                ['label' => 'Pending Approval', 'value' => $statistics['pending_properties'], 'icon' => 'clock-3', 'kpiTone' => 'amber'],
                ['label' => 'Approved', 'value' => $statistics['approved_properties'], 'icon' => 'check-circle', 'kpiTone' => 'emerald'],
                ['label' => 'Available Listings', 'value' => $statistics['available_listings'], 'icon' => 'key-round', 'kpiTone' => 'sky'],
                ['label' => 'Sold / Rented', 'value' => $statistics['closed_listings'], 'icon' => 'check', 'kpiTone' => 'violet'],
              ] as $metric)
                <article data-kpi-tone="{{ $metric['kpiTone'] }}" class="agent-property-kpi rounded-xl p-4 sm:p-5">
                  <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                      <p class="agent-property-kpi-label text-xs font-medium">{{ $metric['label'] }}</p>
                      <p class="agent-property-kpi-value mt-2 font-heading text-2xl font-bold tabular-nums">{{ number_format($metric['value']) }}</p>
                    </div>
                    <span class="agent-property-kpi-icon flex h-9 w-9 shrink-0 items-center justify-center rounded-lg">
                      <x-icon :name="$metric['icon']" class="h-[18px] w-[18px]" />
                    </span>
                  </div>
                </article>
              @endforeach
            </section>

            <section class="overflow-hidden rounded-xl border border-[#E2E8F0] bg-white shadow-[0_1px_2px_rgba(15,23,42,0.03)]" aria-labelledby="agent-property-list-heading">
              <div class="border-b border-[#E2E8F0] px-4 py-4 sm:px-5">
                <h2 id="agent-property-list-heading" class="font-heading text-base font-semibold text-[#0F172A]">Property portfolio</h2>
                <p class="mt-1 text-xs leading-5 text-[#64748B]">Search and filter your visible property records.</p>
              </div>

              <form method="GET" action="{{ route('role.property-management') }}" class="border-b border-[#E2E8F0] bg-[#F8F9FA]/70 p-4">
                <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-2 lg:grid-cols-5">
                  <label class="relative sm:col-span-2 lg:col-span-2">
                    <span class="sr-only">Search title or property code</span>
                    <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                    <input type="search" name="search" value="{{ $filters['search'] }}" placeholder="Search title or property code" class="w-full rounded-lg border border-[#E2E8F0] bg-white py-2.5 pl-9 pr-3 text-sm text-[#0F172A] placeholder:text-[#94A3B8] focus:border-[#C6A15B] focus:outline-none focus:ring-2 focus:ring-[#C6A15B]/20">
                  </label>
                  <label>
                    <span class="sr-only">Approval status</span>
                    <select name="approval_status" onchange="this.form.submit()" class="w-full rounded-lg border border-[#E2E8F0] bg-white px-3 py-2.5 text-sm text-[#0F172A] focus:border-[#C6A15B] focus:outline-none">
                      <option value="ALL" @selected($filters['approval_status'] === 'ALL')>All approval statuses</option>
                      <option value="Approved" @selected($filters['approval_status'] === 'Approved')>Approved</option>
                      <option value="Pending Approval" @selected($filters['approval_status'] === 'Pending Approval')>Pending approval</option>
                      <option value="Rejected" @selected($filters['approval_status'] === 'Rejected')>Rejected</option>
                    </select>
                  </label>
                  <label>
                    <span class="sr-only">Listing status</span>
                    <select name="listing_status" onchange="this.form.submit()" class="w-full rounded-lg border border-[#E2E8F0] bg-white px-3 py-2.5 text-sm text-[#0F172A] focus:border-[#C6A15B] focus:outline-none">
                      <option value="ALL" @selected($filters['listing_status'] === 'ALL')>All listing statuses</option>
                      <option value="Available" @selected($filters['listing_status'] === 'Available')>Available</option>
                      <option value="Reserved" @selected($filters['listing_status'] === 'Reserved')>Reserved</option>
                      <option value="Sold" @selected($filters['listing_status'] === 'Sold')>Sold</option>
                      <option value="Rented" @selected($filters['listing_status'] === 'Rented')>Rented</option>
                      <option value="SOLD_OR_RENTED" @selected($filters['listing_status'] === 'SOLD_OR_RENTED')>Sold / rented</option>
                    </select>
                  </label>
                  <label>
                    <span class="sr-only">Property category</span>
                    <select name="category_id" onchange="this.form.submit()" class="w-full rounded-lg border border-[#E2E8F0] bg-white px-3 py-2.5 text-sm text-[#0F172A] focus:border-[#C6A15B] focus:outline-none">
                      <option value="">All categories</option>
                      @foreach ($categoryDropdown as $category)
                        <option value="{{ $category->id }}" @selected((string) ($filters['category_id'] ?? '') === (string) $category->id)>{{ $category->name }}</option>
                      @endforeach
                    </select>
                  </label>
                  <label>
                    <span class="sr-only">Listing purpose</span>
                    <select name="purpose" onchange="this.form.submit()" class="w-full rounded-lg border border-[#E2E8F0] bg-white px-3 py-2.5 text-sm text-[#0F172A] focus:border-[#C6A15B] focus:outline-none">
                      <option value="ALL" @selected($filters['purpose'] === 'ALL')>All purposes</option>
                      <option value="sale" @selected($filters['purpose'] === 'sale')>Sale</option>
                      <option value="rent" @selected($filters['purpose'] === 'rent')>Rental</option>
                    </select>
                  </label>
                  <input type="hidden" name="per_page" value="{{ $filters['per_page'] }}">
                  <div class="flex items-center gap-2 sm:col-span-2 lg:col-span-5">
                    <button type="submit" class="inline-flex min-h-10 items-center justify-center gap-2 rounded-lg bg-[#0F172A] px-4 text-sm font-semibold text-white transition-colors hover:bg-[#1E293B]">
                      <x-icon name="search" class="h-4 w-4" />
                      Search
                    </button>
                    @if ($hasAgentPropertyFilters)
                      <a href="{{ route('role.property-management') }}" class="inline-flex min-h-10 items-center rounded-lg border border-[#E2E8F0] bg-white px-4 text-sm font-medium text-[#475569] transition-colors hover:bg-slate-50">Clear filters</a>
                    @endif
                  </div>
                </div>
              </form>

              @if ($properties->count() > 0)
                <div class="hidden overflow-x-auto lg:block">
                  <table class="w-full min-w-[980px] text-left">
                    <thead>
                      <tr class="border-b border-[#E2E8F0] bg-[#F8F9FA] text-[10px] font-semibold uppercase tracking-[0.12em] text-[#64748B]">
                        <th scope="col" class="px-5 py-3">Property</th>
                        <th scope="col" class="px-4 py-3">Category / Listing Purpose</th>
                        <th scope="col" class="px-4 py-3">Price</th>
                        <th scope="col" class="px-4 py-3">Approval</th>
                        <th scope="col" class="px-4 py-3">Listing</th>
                        <th scope="col" class="px-4 py-3">Assignment</th>
                        <th scope="col" class="px-5 py-3 text-right">Actions</th>
                      </tr>
                    </thead>
                    <tbody class="divide-y divide-[#E2E8F0]">
                      @foreach ($properties as $property)
                        @php
                          $listings = $property->listings->sortBy('id');
                          if ($listings->isEmpty()) {
                            $listings = collect([null]);
                          }
                          $activeAssignment = $property->assignments->first();
                          $approvalStatus = $property->approval_status;
                          $thumbnailImage = $property->media->firstWhere('is_primary', true) ?? $property->media->first();
                        @endphp
                        @foreach ($listings as $listing)
                        <tr data-listing-id="{{ $listing?->id ?? 'none' }}" class="transition-colors hover:bg-[#F8F9FA]/70">
                          <td class="px-5 py-4">
                            <div class="flex min-w-0 items-center gap-3">
                              @if ($thumbnailImage)
                                <img src="{{ route('properties.image', ['id' => $property->id, 'media' => $thumbnailImage->id]) }}" alt="{{ $property->title }}" class="h-14 w-[76px] shrink-0 rounded-lg border border-[#E2E8F0] object-cover" loading="lazy">
                              @else
                                <span class="flex h-14 w-[76px] shrink-0 items-center justify-center rounded-lg border border-[#E2E8F0] bg-[#F8F9FA] text-[#94A3B8]"><x-icon name="house" class="h-6 w-6" /></span>
                              @endif
                              <div class="min-w-0">
                                <p class="max-w-[240px] truncate text-sm font-semibold text-[#0F172A]">{{ $property->title }}</p>
                                <p class="mt-1 truncate text-xs text-[#64748B]">{{ $property->property_code ?: 'No property code' }}</p>
                                <p class="mt-1 max-w-[250px] truncate text-xs text-[#64748B]">{{ $property->address?->address_line ?? 'Address not provided' }}</p>
                                @if (blank($property->address?->latitude) || blank($property->address?->longitude))
                                  <span class="mt-1 inline-flex rounded-full border border-amber-200 bg-amber-50 px-2 py-0.5 text-[10px] font-semibold text-amber-800">Map location needed</span>
                                  @can('update', $property)
                                    <a href="{{ route('properties.edit', ['id' => $property->id]) }}#existing-address-location-heading" class="ml-1 text-[10px] font-semibold text-blue-700 underline">Set location</a>
                                  @endcan
                                @else
                                  <span class="mt-1 inline-flex rounded-full border border-emerald-200 bg-emerald-50 px-2 py-0.5 text-[10px] font-semibold text-emerald-700">Map location set</span>
                                @endif
                              </div>
                            </div>
                          </td>
                          <td class="px-4 py-4">
                            <p class="text-sm font-medium text-[#0F172A]">{{ $property->category?->name ?? 'Uncategorised' }}</p>
                            <p class="mt-1 text-xs text-[#64748B]">{{ $listing?->purpose ? ucfirst($listing->purpose) : 'No listing' }}</p>
                          </td>
                          <td class="whitespace-nowrap px-4 py-4 text-sm font-semibold text-[#0F172A]">
                            @if ($listing)
                              {{ $listing->currency }} {{ number_format((float) $listing->price, 2) }}
                            @else
                              <span class="font-normal text-[#94A3B8]">Not listed</span>
                            @endif
                          </td>
                          <td class="whitespace-nowrap px-4 py-4">
                            <span @class([
                              'inline-flex rounded-full border px-2.5 py-1 text-[11px] font-semibold',
                              'border-[#E6D9BC] bg-[#FBF8F1] text-[#8A6A32]' => $approvalStatus === 'pending',
                              'border-emerald-200 bg-emerald-50 text-emerald-700' => $approvalStatus === 'approved',
                              'border-rose-200 bg-rose-50 text-rose-700' => $approvalStatus === 'rejected',
                              'border-[#E2E8F0] bg-[#F8F9FA] text-[#64748B]' => ! in_array($approvalStatus, ['pending', 'approved', 'rejected'], true),
                            ])>{{ ucfirst($approvalStatus) }}</span>
                          </td>
                          <td class="whitespace-nowrap px-4 py-4 text-xs text-[#475569]">
                              {{ $listing?->listing_status ? ucfirst($listing->listing_status) : 'Not listed' }}
                          </td>
                          <td class="px-4 py-4 text-xs text-[#475569]">{{ $activeAssignment?->agent?->name ?? 'Not currently assigned' }}</td>
                          <td class="whitespace-nowrap px-5 py-4 text-right">
                            <div class="inline-flex items-center gap-2">
                              @can('approve', $property)
                                <a
                                  href="{{ route('properties.assign', ['id' => $property->id]) }}"
                                  title="{{ $activeAssignment ? 'Reassign agent' : 'Assign agent' }}"
                                  aria-label="{{ $activeAssignment ? 'Reassign agent' : 'Assign agent' }}"
                                  class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-amber-200 bg-amber-50 text-amber-700 transition-colors hover:bg-amber-100"
                                >
                                  <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128c0-1.111-.284-2.157-.786-3.066M9.75 10.5a3.375 3.375 0 1 1 0-6.75 3.375 3.375 0 0 1 0 6.75ZM9.75 10.5a6.75 6.75 0 0 0-6.75 6.75v.263c1.956.67 3.999 1.12 6.064 1.336M18.75 7.5v6m-3-3h6" />
                                  </svg>
                                </a>
                              @endcan
                              @can('view', $property)
                                <a
                                  href="{{ route('properties.show', ['id' => $property->id]) }}"
                                  title="View property"
                                  aria-label="View property"
                                  class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-600 transition-colors hover:bg-slate-50 hover:text-slate-900"
                                >
                                  <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12s3.5-6.75 9.75-6.75S21.75 12 21.75 12 18.25 18.75 12 18.75 2.25 12 2.25 12Z" />
                                    <circle cx="12" cy="12" r="3" />
                                  </svg>
                                </a>
                              @endcan
                              @can('update', $property)
                                <a
                                  href="{{ route('properties.edit', $listing ? ['id' => $property->id, 'listing_id' => $listing->id] : ['id' => $property->id]) }}"
                                  title="Edit"
                                  aria-label="Edit"
                                  class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-blue-200 bg-blue-50 text-blue-700 transition-colors hover:bg-blue-100"
                                >
                                  <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.651-1.651a2.121 2.121 0 1 1 3 3l-1.651 1.651m-3-3 3 3M3.75 21l3.75-.75 11.25-11.25-3-3L4.5 17.25 3.75 21Z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 13.5v5.25A2.25 2.25 0 0 1 17.25 21H6.75A2.25 2.25 0 0 1 4.5 18.75V6.75A2.25 2.25 0 0 1 6.75 4.5H12" />
                                  </svg>
                                </a>
                              @endcan
                            </div>
                          </td>
                        </tr>
                        @endforeach
                      @endforeach
                    </tbody>
                  </table>
                </div>

                <div class="divide-y divide-[#E2E8F0] lg:hidden">
                  @foreach ($properties as $property)
                    @php
                      $listings = $property->listings->sortBy('id');
                      if ($listings->isEmpty()) {
                        $listings = collect([null]);
                      }
                      $activeAssignment = $property->assignments->first();
                      $approvalStatus = $property->approval_status;
                      $thumbnailImage = $property->media->firstWhere('is_primary', true) ?? $property->media->first();
                    @endphp
                    @foreach ($listings as $listing)
                    <article data-listing-id="{{ $listing?->id ?? 'none' }}" class="p-4 sm:p-5">
                      <div class="flex min-w-0 gap-3 sm:gap-4">
                        @if ($thumbnailImage)
                          <img src="{{ route('properties.image', ['id' => $property->id, 'media' => $thumbnailImage->id]) }}" alt="{{ $property->title }}" class="h-24 w-28 shrink-0 rounded-lg border border-[#E2E8F0] object-cover sm:h-28 sm:w-36" loading="lazy">
                        @else
                          <span class="flex h-24 w-28 shrink-0 items-center justify-center rounded-lg border border-[#E2E8F0] bg-[#F8F9FA] text-[#94A3B8] sm:h-28 sm:w-36"><x-icon name="house" class="h-7 w-7" /></span>
                        @endif
                        <div class="min-w-0 flex-1">
                          <h3 class="truncate text-sm font-semibold text-[#0F172A] sm:text-base">{{ $property->title }}</h3>
                          <p class="mt-1 truncate text-xs text-[#64748B]">{{ $property->property_code ?: 'No property code' }}</p>
                          <span @class([
                            'mt-2 inline-flex rounded-full border px-2.5 py-1 text-[11px] font-semibold',
                            'border-[#E6D9BC] bg-[#FBF8F1] text-[#8A6A32]' => $approvalStatus === 'pending',
                            'border-emerald-200 bg-emerald-50 text-emerald-700' => $approvalStatus === 'approved',
                            'border-rose-200 bg-rose-50 text-rose-700' => $approvalStatus === 'rejected',
                            'border-[#E2E8F0] bg-[#F8F9FA] text-[#64748B]' => ! in_array($approvalStatus, ['pending', 'approved', 'rejected'], true),
                          ])>{{ ucfirst($approvalStatus) }}</span>
                        </div>
                      </div>
                      <dl class="mt-4 grid grid-cols-2 gap-x-4 gap-y-3 rounded-lg bg-[#F8F9FA] p-3 text-xs">
                        <div class="min-w-0">
                          <dt class="text-[#64748B]">Category</dt>
                          <dd class="mt-1 truncate font-medium text-[#0F172A]">{{ $property->category?->name ?? 'Uncategorised' }}</dd>
                        </div>
                        <div class="min-w-0">
                          <dt class="text-[#64748B]">Address</dt>
                          <dd class="mt-1 truncate font-medium text-[#0F172A]">{{ $property->address?->address_line ?? 'Address not provided' }}</dd>
                          @if (blank($property->address?->latitude) || blank($property->address?->longitude))
                            <dd class="mt-1 text-xs font-semibold text-amber-800">Map location needed
                              @can('update', $property)
                                <a href="{{ route('properties.edit', ['id' => $property->id]) }}#existing-address-location-heading" class="ml-1 text-blue-700 underline">Set location</a>
                              @endcan
                            </dd>
                          @else
                            <dd class="mt-1 text-xs font-semibold text-emerald-700">Map location set</dd>
                          @endif
                        </div>
                        <div class="min-w-0">
                          <dt class="text-[#64748B]">Listing Purpose / Availability</dt>
                          <dd class="mt-1 truncate font-medium text-[#0F172A]">{{ $listing?->purpose ? ucfirst($listing->purpose).' · '.ucfirst($listing->listing_status) : 'Not listed' }}</dd>
                        </div>
                        <div class="min-w-0">
                          <dt class="text-[#64748B]">Price</dt>
                          <dd class="mt-1 truncate font-medium text-[#0F172A]">{{ $listing ? $listing->currency.' '.number_format((float) $listing->price, 2) : 'Not listed' }}</dd>
                        </div>
                        <div class="col-span-2 min-w-0">
                          <dt class="text-[#64748B]">Assigned Agent</dt>
                          <dd class="mt-1 truncate font-medium text-[#0F172A]">{{ $activeAssignment?->agent?->name ?? 'Not currently assigned' }}</dd>
                        </div>
                      </dl>
                      <div class="mt-3 flex justify-end gap-2">
                        @can('approve', $property)
                          <a
                            href="{{ route('properties.assign', ['id' => $property->id]) }}"
                            title="{{ $activeAssignment ? 'Reassign agent' : 'Assign agent' }}"
                            aria-label="{{ $activeAssignment ? 'Reassign agent' : 'Assign agent' }}"
                            class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-amber-200 bg-amber-50 text-amber-700 transition-colors hover:bg-amber-100"
                          >
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                              <path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128c0-1.111-.284-2.157-.786-3.066M9.75 10.5a3.375 3.375 0 1 1 0-6.75 3.375 3.375 0 0 1 0 6.75ZM9.75 10.5a6.75 6.75 0 0 0-6.75 6.75v.263c1.956.67 3.999 1.12 6.064 1.336M18.75 7.5v6m-3-3h6" />
                            </svg>
                          </a>
                        @endcan
                        @can('view', $property)
                          <a
                            href="{{ route('properties.show', ['id' => $property->id]) }}"
                            title="View property"
                            aria-label="View property"
                            class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-600 transition-colors hover:bg-slate-50 hover:text-slate-900"
                          >
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                              <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12s3.5-6.75 9.75-6.75S21.75 12 21.75 12 18.25 18.75 12 18.75 2.25 12 2.25 12Z" />
                              <circle cx="12" cy="12" r="3" />
                            </svg>
                          </a>
                        @endcan
                        @can('update', $property)
                          <a
                            href="{{ route('properties.edit', $listing ? ['id' => $property->id, 'listing_id' => $listing->id] : ['id' => $property->id]) }}"
                            title="Edit"
                            aria-label="Edit"
                            class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-blue-200 bg-blue-50 text-blue-700 transition-colors hover:bg-blue-100"
                          >
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                              <path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.651-1.651a2.121 2.121 0 1 1 3 3l-1.651 1.651m-3-3 3 3M3.75 21l3.75-.75 11.25-11.25-3-3L4.5 17.25 3.75 21Z" />
                              <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 13.5v5.25A2.25 2.25 0 0 1 17.25 21H6.75A2.25 2.25 0 0 1 4.5 18.75V6.75A2.25 2.25 0 0 1 6.75 4.5H12" />
                            </svg>
                          </a>
                        @endcan
                      </div>
                    </article>
                    @endforeach
                  @endforeach
                </div>
              @else
                <div class="px-5 py-14 text-center">
                  <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-xl border border-[#E2E8F0] bg-[#F8F9FA] text-[#94A3B8]"><x-icon name="house" class="h-6 w-6" /></span>
                  <h3 class="mt-4 font-heading text-base font-semibold text-[#0F172A]">{{ $hasAgentPropertyFilters ? 'No properties match these filters' : 'Your portfolio is ready to grow' }}</h3>
                  <p class="mx-auto mt-1 max-w-md text-sm leading-6 text-[#64748B]">{{ $hasAgentPropertyFilters ? 'Adjust your search or filters to see more properties.' : 'Properties currently assigned to you will appear here.' }}</p>
                  <div class="mt-4 flex flex-wrap justify-center gap-2">
                    @if ($hasAgentPropertyFilters)
                      <a href="{{ route('role.property-management') }}" class="inline-flex min-h-10 items-center rounded-lg border border-[#E2E8F0] px-4 text-sm font-semibold text-[#0F172A] hover:bg-[#F8F9FA]">Clear filters</a>
                    @endif
                    <a href="{{ route('properties.create') }}" class="inline-flex min-h-10 items-center gap-2 rounded-lg bg-[#0F172A] px-4 text-sm font-semibold text-white transition-colors hover:bg-[#1E293B]"><x-icon name="plus" class="h-4 w-4 text-[#D2B77E]" />Add Property</a>
                  </div>
                </div>
              @endif

              @if ($properties->total() > 0)
                <footer class="flex flex-col items-center justify-between gap-3 border-t border-[#E2E8F0] bg-[#F8F9FA]/70 px-4 py-3 text-xs text-[#64748B] sm:flex-row sm:px-5">
                  <p class="tabular-nums">Showing {{ $properties->firstItem() }}–{{ $properties->lastItem() }} of {{ $properties->total() }} properties</p>
                  @if ($properties->hasPages())
                    <nav class="flex items-center gap-1.5" aria-label="Property pagination">
                      @if ($properties->onFirstPage())
                        <span aria-disabled="true" class="rounded-lg border border-[#E2E8F0] bg-white px-3 py-2 opacity-40">Previous</span>
                      @else
                        <a href="{{ $properties->previousPageUrl() }}" class="rounded-lg border border-[#E2E8F0] bg-white px-3 py-2 text-[#0F172A] hover:bg-slate-50">Previous</a>
                      @endif
                      @php
                        $pageStart = max(1, $properties->currentPage() - 2);
                        $pageEnd = min($properties->lastPage(), $properties->currentPage() + 2);
                      @endphp
                      @foreach ($properties->getUrlRange($pageStart, $pageEnd) as $page => $url)
                        <a href="{{ $url }}" @if ($page === $properties->currentPage()) aria-current="page" @endif @class(['rounded-lg border px-3 py-2', 'border-[#0F172A] bg-[#0F172A] font-semibold text-white' => $page === $properties->currentPage(), 'border-[#E2E8F0] bg-white text-[#0F172A] hover:bg-slate-50' => $page !== $properties->currentPage()])>{{ $page }}</a>
                      @endforeach
                      @if ($properties->hasMorePages())
                        <a href="{{ $properties->nextPageUrl() }}" class="rounded-lg border border-[#E2E8F0] bg-white px-3 py-2 text-[#0F172A] hover:bg-slate-50">Next</a>
                      @else
                        <span aria-disabled="true" class="rounded-lg border border-[#E2E8F0] bg-white px-3 py-2 opacity-40">Next</span>
                      @endif
                    </nav>
                  @endif
                </footer>
              @endif
            </section>
          </div>
    @else
    @php
      $listingUpdateUrlTemplate = route('properties.listings.update', [
        'propertyId' => '__PROPERTY_ID__',
        'listingId' => '__LISTING_ID__',
      ]);
      $listingFormOldInput = [
        'form' => old('_listingForm'),
        'propertyId' => old('_listingPropertyId'),
        'listingId' => old('_listingId'),
        'purpose' => old('purpose'),
        'price' => old('price'),
        'currency' => old('currency'),
        'listing_status' => old('listing_status'),
        'published_at' => old('published_at'),
      ];
    @endphp

    <!-- Main Operational Content -->
    <div class="admin-property-workspace w-full space-y-6">
        @if ($errors->any())
          <div role="alert" class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
            <ul class="list-inside list-disc space-y-1">
              @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
              @endforeach
            </ul>
          </div>
        @endif
        <!-- 5. Page Header -->
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-end">
          <div class="flex items-center gap-2.5 shrink-0">
            <button
              type="button"
              onclick="refreshPropertyManagement()"
              class="btn-secondary min-h-10 px-3.5 text-xs"
              title="Refresh property inventory"
            >
              <svg id="syncIcon" class="w-3.5 h-3.5 text-slate-500" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M23 4v6h-6M1 20v-6h6" />
                <path stroke-linecap="round" stroke-linejoin="round" d="M3.51 9a9 9 0 0 1 14.85-3.36L23 10M1 14l4.64 4.36A9 9 0 0 0 20.49 15" />
              </svg>
              <span>Refresh</span>
            </button>

            @if (\App\Support\AdminDashboardAccess::hasActiveRole(auth()->user(), 'Admin'))
              <a
                href="{{ route('role.property-features.index', ['roleSlug' => 'admin']) }}"
                class="btn-secondary min-h-10 px-3.5 text-xs"
              >
                <svg class="w-3.5 h-3.5 text-luxe-accent" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M12 3.5 14.6 9l5.9.8-4.3 4.2 1 5.9-5.2-2.8-5.2 2.8 1-5.9-4.3-4.2L9.4 9 12 3.5Z" />
                </svg>
                <span>Manage Property Features</span>
              </a>
              <a
                href="{{ route('role.property-categories.index', ['roleSlug' => 'admin']) }}"
                class="btn-secondary min-h-10 px-3.5 text-xs"
              >
                <svg class="w-3.5 h-3.5 text-luxe-accent" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M4 5.5A1.5 1.5 0 0 1 5.5 4h13A1.5 1.5 0 0 1 20 5.5v13a1.5 1.5 0 0 1-1.5 1.5h-13A1.5 1.5 0 0 1 4 18.5v-13Z" />
                  <path stroke-linecap="round" stroke-linejoin="round" d="M8 8h8M8 12h8M8 16h5" />
                </svg>
                <span>Manage Property Categories</span>
              </a>
              <a
                href="{{ route('role.property-types.index', ['roleSlug' => 'admin']) }}"
                class="btn-secondary min-h-10 px-3.5 text-xs"
              >
                <svg class="w-3.5 h-3.5 text-luxe-accent" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M4 5.5A1.5 1.5 0 0 1 5.5 4h13A1.5 1.5 0 0 1 20 5.5v13a1.5 1.5 0 0 1-1.5 1.5h-13A1.5 1.5 0 0 1 4 18.5v-13Z" />
                  <path stroke-linecap="round" stroke-linejoin="round" d="M8 8h8M8 12h8M8 16h5" />
                </svg>
                <span>Manage Property Types</span>
              </a>
            @endif

            <a
              href="{{ route('role.add-property') }}"
              class="btn-primary min-h-10 px-4 text-xs"
            >
              <svg class="w-3.5 h-3.5 text-luxe-accent" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24">
                <line x1="12" y1="5" x2="12" y2="19" stroke-linecap="round" />
                <line x1="5" y1="12" x2="19" y2="12" stroke-linecap="round" />
              </svg>
              <span>+ Add Property</span>
            </a>
          </div>
        </div>

        <!-- Compact Statistics Overview (5 Informative KPI Strip Cards) -->
        <section aria-label="Property Portfolio Metrics" class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-5">
          <!-- 1. Total Properties -->
          <button
            type="button"
            onclick="quickFilterMetric('ALL', 'ALL')"
            class="admin-property-kpi text-left transition-colors hover:brightness-110 focus:outline-none focus-visible:ring-2 focus-visible:ring-amber-300"
          >
            <div class="flex items-center justify-between">
              <span class="text-[11px] font-semibold uppercase tracking-wider text-semantic-text-muted">Total Properties</span>
              <span class="admin-property-kpi-icon" aria-hidden="true"><x-icon name="house" /></span>
            </div>
            <div class="mt-2.5 flex items-baseline justify-between">
              <span id="metricTotal" class="font-heading text-2xl font-bold text-luxe-primary tabular-nums">{{ $statistics['total_properties'] }}</span>
              <span id="metricPortfolioValue" class="text-[11px] text-semantic-text-muted tabular-nums">{{ $statistics['sale_listings'] }} sale listing{{ $statistics['sale_listings'] === 1 ? '' : 's' }}</span>
            </div>
          </button>

          <!-- 2. Pending Approval -->
          <button
            type="button"
            onclick="quickFilterMetric('Pending Approval', 'ALL')"
            class="admin-property-kpi text-left transition-colors hover:brightness-110 focus:outline-none focus-visible:ring-2 focus-visible:ring-amber-300"
          >
            <div class="flex items-center justify-between">
              <span class="text-[11px] font-semibold uppercase tracking-wider text-semantic-text-muted">Pending Approval</span>
              <span class="admin-property-kpi-icon" aria-hidden="true"><x-icon name="clock-3" /></span>
            </div>
            <div class="mt-2.5 flex items-baseline justify-between">
              <span id="metricPending" class="font-heading text-2xl font-bold text-amber-700 tabular-nums">{{ $statistics['pending_properties'] }}</span>
              <span class="text-[11px] text-amber-700 font-medium">Review queue</span>
            </div>
          </button>

          <!-- 3. Approved Properties -->
          <button
            type="button"
            onclick="quickFilterMetric('Approved', 'ALL')"
            class="admin-property-kpi text-left transition-colors hover:brightness-110 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-300"
          >
            <div class="flex items-center justify-between">
              <span class="text-[11px] font-semibold uppercase tracking-wider text-semantic-text-muted">Approved Properties</span>
              <span class="admin-property-kpi-icon" aria-hidden="true"><x-icon name="check-circle" /></span>
            </div>
            <div class="mt-2.5 flex items-baseline justify-between">
              <span id="metricApproved" class="font-heading text-2xl font-bold text-emerald-700 tabular-nums">{{ $statistics['approved_properties'] }}</span>
              <span class="text-[11px] text-semantic-text-muted">Verified</span>
            </div>
          </button>

          <!-- 4. Available Listings -->
          <button
            type="button"
            onclick="quickFilterMetric('ALL', 'Available')"
            class="admin-property-kpi text-left transition-colors hover:brightness-110 focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-300"
          >
            <div class="flex items-center justify-between">
              <span class="text-[11px] font-semibold uppercase tracking-wider text-semantic-text-muted">Available Listings</span>
              <span class="admin-property-kpi-icon" aria-hidden="true"><x-icon name="layers" /></span>
            </div>
            <div class="mt-2.5 flex items-baseline justify-between">
              <span id="metricAvailable" class="font-heading text-2xl font-bold text-blue-700 tabular-nums">{{ $statistics['available_listings'] }}</span>
              <span class="text-[11px] text-semantic-text-muted">Active market</span>
            </div>
          </button>

          <!-- 5. Sold / Rented -->
          <button
            type="button"
            onclick="quickFilterMetric('ALL', 'SOLD_OR_RENTED')"
            class="admin-property-kpi col-span-2 text-left transition-colors hover:brightness-110 focus:outline-none focus-visible:ring-2 focus-visible:ring-purple-300 sm:col-span-1"
          >
            <div class="flex items-center justify-between">
              <span class="text-[11px] font-semibold uppercase tracking-wider text-semantic-text-muted">Sold / Rented</span>
              <span class="admin-property-kpi-icon" aria-hidden="true"><x-icon name="handshake" /></span>
            </div>
            <div class="mt-2.5 flex items-baseline justify-between">
              <span id="metricClosed" class="font-heading text-2xl font-bold text-luxe-primary tabular-nums">{{ $statistics['closed_listings'] }}</span>
              <span class="text-[11px] text-semantic-text-muted">Closed listings</span>
            </div>
          </button>
        </section>

        <!-- Primary Operational Surface: Filtering Toolbar + Property Table -->
        <section class="admin-property-table surface-card overflow-hidden">
          <!-- Search and 6-Dimension Filtering Toolbar -->
          <form id="propertyFiltersForm" method="GET" action="{{ route('role.property-management') }}">
          <div class="p-4 border-b border-semantic-border bg-semantic-page/70 space-y-3">
            <div class="grid grid-cols-1 md:grid-cols-12 gap-2.5">
              <!-- 1. Search by property title or property code -->
              <div class="md:col-span-4 relative">
                <div class="pointer-events-none absolute inset-y-0 left-0 pl-3 flex items-center text-slate-400">
                  <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                    <circle cx="11" cy="11" r="8" />
                    <line x1="21" y1="21" x2="16.65" y2="16.65" stroke-linecap="round" />
                  </svg>
                </div>
                <input
                  id="searchInput"
                  name="search"
                  type="text"
                  value="{{ $filters['search'] }}"
                  placeholder="Search title or property code..."
                  aria-label="Search by property title or property code"
                  class="input-control py-2 pl-9 pr-3 text-xs"
                />
              </div>

              <!-- 2. Review Status -->
              <div class="md:col-span-2">
                <select
                  id="approvalFilter"
                  name="approval_status"
                  onchange="this.form.submit()"
                  aria-label="Review Status"
                  class="input-control px-2.5 py-2 text-xs font-medium"
                >
                  <option value="ALL" @selected($filters['approval_status'] === 'ALL')>Review: All</option>
                  <option value="Approved" @selected($filters['approval_status'] === 'Approved')>Approved</option>
                  <option value="Pending Approval" @selected($filters['approval_status'] === 'Pending Approval')>Pending Approval</option>
                  <option value="Rejected" @selected($filters['approval_status'] === 'Rejected')>Rejected</option>
                </select>
              </div>

              <!-- 3. Availability -->
              <div class="md:col-span-2">
                <select
                  id="listingStatusFilter"
                  name="listing_status"
                  onchange="this.form.submit()"
                  aria-label="Availability"
                  class="input-control px-2.5 py-2 text-xs font-medium"
                >
                  <option value="ALL" @selected($filters['listing_status'] === 'ALL')>Availability: All</option>
                  <option value="Available" @selected($filters['listing_status'] === 'Available')>Available</option>
                  <option value="Reserved" @selected($filters['listing_status'] === 'Reserved')>Reserved</option>
                  <option value="Sold" @selected($filters['listing_status'] === 'Sold')>Sold</option>
                  <option value="Rented" @selected($filters['listing_status'] === 'Rented')>Rented</option>
                  <option value="SOLD_OR_RENTED" @selected($filters['listing_status'] === 'SOLD_OR_RENTED')>Sold / Rented</option>
                </select>
              </div>

              <!-- 4. Property Category -->
              <div class="md:col-span-2">
                <select
                  id="categoryFilter"
                  name="category_id"
                  onchange="this.form.submit()"
                  aria-label="Property Category"
                  class="input-control px-2.5 py-2 text-xs font-medium"
                >
                  <option value="">Category: All</option>
                  @foreach ($categoryDropdown as $category)
                    <option value="{{ $category->id }}" @selected((string) ($filters['category_id'] ?? '') === (string) $category->id)>
                      {{ $category->name }}
                    </option>
                  @endforeach
                </select>
              </div>

              <!-- 5. Listing Purpose: Sale / Rental -->
              <div class="md:col-span-2">
                <select
                  id="purposeFilter"
                  name="purpose"
                  onchange="this.form.submit()"
                  aria-label="Listing Purpose"
                  class="input-control px-2.5 py-2 text-xs font-medium"
                >
                  <option value="ALL" @selected($filters['purpose'] === 'ALL')>Listing purpose: All</option>
                  <option value="sale" @selected($filters['purpose'] === 'sale')>Sale</option>
                  <option value="rent" @selected($filters['purpose'] === 'rent')>Rental</option>
                </select>
              </div>
            </div>
            <input type="hidden" name="per_page" value="{{ $filters['per_page'] }}" />

            <!-- Second Row of Toolbar: Assigned Agent + Active Filter Summary + Reset -->
            <div class="flex flex-wrap items-center justify-between gap-2.5 pt-1">
              <div class="flex flex-wrap items-center gap-2.5">
                <!-- 6. Assigned Agent -->
                <div class="flex items-center gap-2">
                  <label for="agentFilter" class="text-[11px] font-medium text-semantic-text-muted">Assigned Agent:</label>
                  <select
                    id="agentFilter"
                    name="agent_id"
                    onchange="this.form.submit()"
                    class="px-2.5 py-1.5 text-xs bg-semantic-surface border border-semantic-border rounded-lg text-luxe-primary font-medium focus:outline-none focus:border-luxe-primary"
                  >
                    <option value="ALL" @selected($filters['agent_id'] === 'ALL')>All Agents</option>
                    @foreach ($agentDropdown as $agent)
                      <option value="{{ $agent->id }}" @selected((string) $filters['agent_id'] === (string) $agent->id)>
                        {{ $agent->name }}
                      </option>
                    @endforeach
                    <option value="UNASSIGNED" @selected($filters['agent_id'] === 'UNASSIGNED')>Unassigned</option>
                  </select>
                </div>

                <span id="filterSummaryBadge" class="hidden text-[11px] text-semantic-text-muted pl-2 border-l border-semantic-border"></span>
              </div>

              <button
                id="resetFiltersBtn"
                type="button"
                onclick="window.location.href='{{ route('role.property-management') }}'"
                @disabled(!request()->query())
                class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg text-xs font-medium border border-semantic-border bg-semantic-surface text-slate-400 disabled:opacity-50 disabled:cursor-not-allowed enabled:text-luxe-primary enabled:hover:bg-slate-50 transition-colors"
              >
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                </svg>
                <span>Clear filters</span>
              </button>
            </div>
          </div>
          </form>

          <!-- Precision Data Table -->
          <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse min-w-[1120px]">
              <thead>
                <tr class="border-b border-semantic-border bg-semantic-page text-[11px] font-semibold uppercase tracking-wider text-semantic-text-muted">
                  <th scope="col" class="py-3 pl-4 pr-3 w-[28%]">Property &amp; Code</th>
                  <th scope="col" class="py-3 px-3 w-[13%]">Category / Listing Purpose</th>
                  <th scope="col" class="py-3 px-3 w-[12%]">Valuation / Rate</th>
                  <th scope="col" class="py-3 px-3 w-[12%]">Review Status</th>
                  <th scope="col" class="py-3 px-3 w-[11%]">Availability</th>
                  <th scope="col" class="py-3 px-3 w-[13%]">Assigned Agent</th>
                  <th scope="col" class="py-3 pl-3 pr-4 text-right w-[11%]">Actions</th>
                </tr>
              </thead>
              <tbody id="propertyTableBody" class="divide-y divide-semantic-border text-xs bg-semantic-surface">
                <!-- Populated dynamically -->
              </tbody>
            </table>
          </div>

          <!-- Empty Filter State -->
          <div id="emptyState" class="hidden py-14 px-6 text-center bg-semantic-surface">
            <div class="mx-auto w-10 h-10 rounded-lg bg-slate-100 border border-semantic-border flex items-center justify-center text-slate-500 mb-3">
              <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                <circle cx="11" cy="11" r="8" />
                <line x1="21" y1="21" x2="16.65" y2="16.65" stroke-linecap="round" />
              </svg>
            </div>
            <h3 class="font-heading text-sm font-semibold text-luxe-primary">No properties match the active criteria</h3>
            <p class="text-xs text-semantic-text-muted max-w-md mx-auto mt-1">
              Adjust your search query, approval status, listing status, category, or assigned agent filter.
            </p>
            <button
              type="button"
              onclick="resetFilters()"
              class="mt-4 px-3.5 py-2 rounded-lg bg-luxe-primary text-white text-xs font-medium hover:bg-luxe-secondary transition-colors"
            >
              Reset all filters
            </button>
          </div>

          <!-- Pagination Footer -->
          <div id="paginationBar" class="px-4 py-3 border-t border-semantic-border bg-semantic-page flex flex-col sm:flex-row items-center justify-between gap-3 text-xs text-semantic-text-muted">
            <div class="flex items-center gap-3">
              <span id="paginationInfo" class="tabular-nums font-medium text-luxe-primary">
                @if ($properties->total() > 0)
                  Showing {{ $properties->firstItem() }}–{{ $properties->lastItem() }} of {{ $properties->total() }} properties
                @else
                  Showing 0 properties
                @endif
              </span>
              <form method="GET" action="{{ route('role.property-management') }}" class="flex items-center gap-1.5 border-l border-semantic-border pl-3">
                @foreach (['search', 'approval_status', 'listing_status', 'category_id', 'purpose', 'agent_id'] as $queryKey)
                  @if (filled(request()->input($queryKey)))
                    <input type="hidden" name="{{ $queryKey }}" value="{{ request()->input($queryKey) }}" />
                  @endif
                @endforeach
                <label for="pageSizeSelect">Rows:</label>
                <select
                  id="pageSizeSelect"
                  name="per_page"
                  onchange="this.form.submit()"
                  class="bg-semantic-surface border border-semantic-border rounded-lg px-2 py-1 text-xs font-medium text-luxe-primary focus:outline-none focus:border-luxe-primary"
                >
                  <option value="8" @selected($filters['per_page'] === 8)>8</option>
                  <option value="12" @selected($filters['per_page'] === 12)>12</option>
                  <option value="20" @selected($filters['per_page'] === 20)>20</option>
                </select>
              </form>
            </div>
            <div id="paginationButtons" class="flex items-center gap-1.5">
              @if ($properties->hasPages())
                @if ($properties->onFirstPage())
                  <span aria-disabled="true" class="px-2.5 py-1 rounded-lg border border-semantic-border bg-semantic-surface text-luxe-primary opacity-40 cursor-not-allowed">Prev</span>
                @else
                  <a href="{{ $properties->previousPageUrl() }}" class="px-2.5 py-1 rounded-lg border border-semantic-border bg-semantic-surface text-luxe-primary hover:bg-slate-50">Prev</a>
                @endif

                @php($pageStart = max(1, $properties->currentPage() - 2))
                @php($pageEnd = min($properties->lastPage(), $properties->currentPage() + 2))
                @foreach ($properties->getUrlRange($pageStart, $pageEnd) as $page => $url)
                  <a
                    href="{{ $url }}"
                    @if ($page === $properties->currentPage()) aria-current="page" @endif
                    class="w-7 py-1 rounded-lg border text-center font-semibold tabular-nums {{ $page === $properties->currentPage() ? 'bg-luxe-primary text-white border-luxe-primary' : 'bg-semantic-surface text-luxe-primary border-semantic-border hover:bg-slate-50' }}"
                  >{{ $page }}</a>
                @endforeach

                @if ($properties->hasMorePages())
                  <a href="{{ $properties->nextPageUrl() }}" class="px-2.5 py-1 rounded-lg border border-semantic-border bg-semantic-surface text-luxe-primary hover:bg-slate-50">Next</a>
                @else
                  <span aria-disabled="true" class="px-2.5 py-1 rounded-lg border border-semantic-border bg-semantic-surface text-luxe-primary opacity-40 cursor-not-allowed">Next</span>
                @endif
              @endif
            </div>
          </div>
        </section>
    </div>

    <!-- Slide-Over Drawer: Property Record Details, Policy Actions & Approval Review -->
    <div id="propertyDrawerOverlay" class="fixed inset-0 z-50 hidden" role="dialog" aria-modal="true" aria-labelledby="drawerHeading">
      <div onclick="closePropertyDrawer()" class="property-drawer-backdrop"></div>
      <div class="property-drawer-shell">
        <div id="propertyDrawerPanel" class="max-w-2xl">
          <!-- Drawer Header -->
          <div class="property-drawer-header px-6 py-4 text-white flex items-center justify-between">
            <div class="flex items-center gap-2.5 min-w-0">
              <span id="drawerPropertyCode" class="font-mono text-xs font-semibold px-2 py-0.5 rounded-lg bg-luxe-secondary text-luxe-accent border border-slate-700 tabular-nums">
                EL-2026-001
              </span>
              <h2 id="drawerHeading" class="font-heading text-sm font-semibold truncate">Property Record Specification</h2>
            </div>
            <button
              type="button"
              onclick="closePropertyDrawer()"
              class="p-1.5 rounded-lg text-slate-400 hover:text-white hover:bg-slate-800 transition-colors"
              aria-label="Close drawer"
            >
              <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
              </svg>
            </button>
          </div>

          <!-- Drawer Body -->
          <div id="propertyDrawerBody" class="space-y-6">
            <!-- Populated dynamically -->
          </div>

          <!-- Drawer Policy-Enforced Footer -->
          <div id="propertyDrawerFooter">
            <!-- Populated dynamically -->
          </div>
        </div>
      </div>
    </div>

    @if (\App\Support\AdminDashboardAccess::hasActiveRole(auth()->user(), 'Admin'))
      <div
        id="propertyCategoryModal"
        class="fixed inset-0 z-[70] {{ $errors->has('name') || $errors->has('description') ? 'flex' : 'hidden' }} items-center justify-center p-4"
        role="dialog"
        aria-modal="true"
        aria-labelledby="propertyCategoryModalTitle"
      >
        <button type="button" onclick="closePropertyCategoryModal()" class="fixed inset-0 bg-slate-950/60" aria-label="Close dialog"></button>
        <div class="relative surface-card z-10 w-full max-w-lg overflow-hidden bg-white">
          <div class="flex items-center justify-between border-b border-semantic-border bg-white px-6 py-4">
            <div>
              <h2 id="propertyCategoryModalTitle" class="font-heading text-base font-bold text-luxe-primary">Add Property Category</h2>
              <p class="mt-0.5 text-xs text-semantic-text-muted">Create a category for property records.</p>
            </div>
            <button type="button" onclick="closePropertyCategoryModal()" class="rounded-lg p-1.5 text-slate-400 hover:text-luxe-primary" aria-label="Close dialog">
              <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
              </svg>
            </button>
          </div>

          <form method="POST" action="{{ route('property-categories.store') }}" class="space-y-4 bg-white p-6">
            @csrf
            <div>
              <label for="propertyCategoryName" class="mb-1 block text-xs font-semibold text-luxe-primary">Category name</label>
              <input
                id="propertyCategoryName"
                name="name"
                type="text"
                maxlength="100"
                value="{{ old('name') }}"
                required
                class="input-control w-full py-2 text-sm"
                @if ($errors->has('name')) aria-invalid="true" aria-describedby="propertyCategoryNameError" @endif
              />
              @error('name')
                <p id="propertyCategoryNameError" class="mt-1 text-xs text-red-600" role="alert">{{ $message }}</p>
              @enderror
            </div>
            <div>
              <label for="propertyCategoryDescription" class="mb-1 block text-xs font-semibold text-luxe-primary">Description <span class="font-normal text-semantic-text-muted">(optional)</span></label>
              <textarea
                id="propertyCategoryDescription"
                name="description"
                rows="3"
                maxlength="5000"
                class="input-control w-full py-2 text-sm"
                @if ($errors->has('description')) aria-invalid="true" aria-describedby="propertyCategoryDescriptionError" @endif
              >{{ old('description') }}</textarea>
              @error('description')
                <p id="propertyCategoryDescriptionError" class="mt-1 text-xs text-red-600" role="alert">{{ $message }}</p>
              @enderror
            </div>
            <div class="flex justify-end gap-2 border-t border-semantic-border pt-4">
              <button type="button" onclick="closePropertyCategoryModal()" class="btn-secondary min-h-9 px-3.5 text-xs">Cancel</button>
              <button type="submit" class="btn-primary min-h-9 px-3.5 text-xs">Create Category</button>
            </div>
          </form>
        </div>
      </div>

      <div
        id="propertyTypeModal"
        class="fixed inset-0 z-[70] {{ $errors->has('property_type_category_id') || $errors->has('property_type_name') || $errors->has('property_type_description') ? 'flex' : 'hidden' }} items-center justify-center p-4"
        role="dialog"
        aria-modal="true"
        aria-labelledby="propertyTypeModalTitle"
      >
        <button type="button" onclick="closePropertyTypeModal()" class="fixed inset-0 bg-slate-950/60" aria-label="Close dialog"></button>
        <div class="relative surface-card z-10 w-full max-w-lg overflow-hidden bg-white">
          <div class="flex items-center justify-between border-b border-semantic-border bg-white px-6 py-4">
            <div>
              <h2 id="propertyTypeModalTitle" class="font-heading text-base font-bold text-luxe-primary">Add Property Type</h2>
              <p class="mt-0.5 text-xs text-semantic-text-muted">Choose the category this type belongs to.</p>
            </div>
            <button type="button" onclick="closePropertyTypeModal()" class="rounded-lg p-1.5 text-slate-400 hover:text-luxe-primary" aria-label="Close dialog">
              <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
              </svg>
            </button>
          </div>

          <form method="POST" action="{{ route('property-types.store') }}" class="space-y-4 bg-white p-6">
            @csrf
            <div>
              <label for="propertyTypeCategory" class="mb-1 block text-xs font-semibold text-luxe-primary">Property category</label>
              <select
                id="propertyTypeCategory"
                name="property_type_category_id"
                required
                class="input-control w-full py-2 text-sm"
                @if ($errors->has('property_type_category_id')) aria-invalid="true" aria-describedby="propertyTypeCategoryError" @endif
              >
                <option value="">Select category</option>
                @foreach ($categoryDropdown as $category)
                  <option value="{{ $category->id }}" @selected((string) old('property_type_category_id') === (string) $category->id)>
                    {{ $category->name }}
                  </option>
                @endforeach
              </select>
              @error('property_type_category_id')
                <p id="propertyTypeCategoryError" class="mt-1 text-xs text-red-600" role="alert">{{ $message }}</p>
              @enderror
            </div>
            <div>
              <label for="propertyTypeName" class="mb-1 block text-xs font-semibold text-luxe-primary">Type name</label>
              <input
                id="propertyTypeName"
                name="property_type_name"
                type="text"
                maxlength="100"
                value="{{ old('property_type_name') }}"
                required
                class="input-control w-full py-2 text-sm"
                @if ($errors->has('property_type_name')) aria-invalid="true" aria-describedby="propertyTypeNameError" @endif
              />
              @error('property_type_name')
                <p id="propertyTypeNameError" class="mt-1 text-xs text-red-600" role="alert">{{ $message }}</p>
              @enderror
            </div>
            <div>
              <label for="propertyTypeDescription" class="mb-1 block text-xs font-semibold text-luxe-primary">Description <span class="font-normal text-semantic-text-muted">(optional)</span></label>
              <textarea
                id="propertyTypeDescription"
                name="property_type_description"
                rows="3"
                maxlength="5000"
                class="input-control w-full py-2 text-sm"
                @if ($errors->has('property_type_description')) aria-invalid="true" aria-describedby="propertyTypeDescriptionError" @endif
              >{{ old('property_type_description') }}</textarea>
              @error('property_type_description')
                <p id="propertyTypeDescriptionError" class="mt-1 text-xs text-red-600" role="alert">{{ $message }}</p>
              @enderror
            </div>
            <div class="flex justify-end gap-2 border-t border-semantic-border pt-4">
              <button type="button" onclick="closePropertyTypeModal()" class="btn-secondary min-h-9 px-3.5 text-xs">Cancel</button>
              <button type="submit" class="btn-primary min-h-9 px-3.5 text-xs">Create Type</button>
            </div>
          </form>
        </div>
      </div>
    @endif

    <!-- Modal: Create / Edit Property Listing -->
    <div id="listingFormModal" class="fixed inset-0 z-[60] hidden items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="listingFormTitle">
      <div onclick="closeListingFormModal()" class="fixed inset-0 bg-slate-950/60 transition-opacity"></div>
      <div class="relative surface-card max-w-lg w-full overflow-hidden z-10 bg-white" style="background-color: #fff !important;">
        <div class="px-6 py-4 border-b border-semantic-border bg-semantic-page flex items-center justify-between">
          <div>
            <h3 id="listingFormTitle" class="font-heading text-base font-bold text-luxe-primary">Add Property Listing</h3>
            <p id="listingFormSubtitle" class="text-xs text-semantic-text-muted mt-0.5"></p>
          </div>
          <button type="button" onclick="closeListingFormModal()" class="p-1.5 rounded-lg text-slate-400 hover:text-luxe-primary" aria-label="Close listing form">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
            </svg>
          </button>
        </div>

        <form id="listingForm" method="POST" action="" onsubmit="submitListingForm(event)" class="p-6 space-y-4 text-xs">
          @csrf
          <input id="listingMethodField" type="hidden" name="_method" value="PUT" disabled />
          <input type="hidden" name="_listingForm" value="1" />
          <input id="listingPropertyIdField" type="hidden" name="_listingPropertyId" value="" />
          <input id="listingIdField" type="hidden" name="_listingId" value="" />

          <div>
            <label for="listingPurposeField" class="block font-semibold text-luxe-primary mb-1">Listing Purpose *</label>
            <select id="listingPurposeField" name="purpose" required class="input-control py-2">
              <option value="sale">Sale</option>
              <option value="rent">Rent</option>
            </select>
            <p id="listingPurposeNote" class="mt-1 text-[11px] text-semantic-text-muted"></p>
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
              <label for="listingPriceField" class="block font-semibold text-luxe-primary mb-1">Price *</label>
              <input id="listingPriceField" name="price" type="number" min="0.01" max="9999999999999.99" step="0.01" required value="{{ old('price') }}" class="input-control py-2 tabular-nums" />
            </div>
            <div>
              <label for="listingCurrencyField" class="block font-semibold text-luxe-primary mb-1">Currency *</label>
              <input id="listingCurrencyField" name="currency" type="text" maxlength="10" required value="{{ old('currency', 'MMK') }}" class="input-control py-2" />
            </div>
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
              <label for="listingStatusField" class="block font-semibold text-luxe-primary mb-1">Availability *</label>
              <select id="listingStatusField" name="listing_status" required class="input-control py-2">
                <option value="available">Available</option>
                <option value="reserved">Reserved</option>
                <option value="sold">Sold</option>
                <option value="rented">Rented</option>
              </select>
            </div>
            <div>
              <label for="listingPublishedAtField" class="block font-semibold text-luxe-primary mb-1">Published At</label>
              <input id="listingPublishedAtField" name="published_at" type="datetime-local" value="{{ old('published_at') }}" class="input-control py-2" />
            </div>
          </div>

          <div class="pt-4 border-t border-semantic-border flex items-center justify-end gap-2.5">
            <button type="button" onclick="closeListingFormModal()" class="px-4 py-2 rounded-lg border border-semantic-border bg-semantic-surface font-medium text-slate-700 hover:bg-slate-50 transition-colors">
              Cancel
            </button>
            <button id="listingSubmitButton" type="submit" class="px-4 py-2 rounded-lg bg-luxe-primary hover:bg-luxe-secondary text-white font-semibold transition-colors">
              Save Listing
            </button>
          </div>
        </form>
      </div>
    </div>

    <!-- Confirmation Dialog: Approve, Reject, or Delete Property -->
    <div id="confirmDialogModal" class="fixed inset-0 z-50 hidden items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="confirmTitle">
      <div onclick="closeConfirmDialog()" class="fixed inset-0 bg-slate-950/60 transition-opacity"></div>
      <div class="relative z-10 max-w-md w-full overflow-hidden rounded-xl border border-slate-200 bg-white p-6 shadow-xl" style="background-color: #fff !important; border-color: #e2e8f0 !important;">
        <h3 id="confirmTitle" class="font-heading text-base font-bold text-luxe-primary">Confirm Action</h3>
        <p id="confirmDescription" class="mt-1.5 text-xs leading-relaxed text-slate-600" style="color: #475569 !important;"></p>

        <div id="confirmReasonWrap" class="mt-4">
          <label for="confirmReasonInput" class="block text-xs font-semibold text-luxe-primary mb-1">
            Audit / Review Note
          </label>
          <input
            id="confirmReasonInput"
            type="text"
            placeholder="Record reason for audit trail..."
            class="input-control py-2 text-xs !bg-white !text-slate-900 !border-slate-300 placeholder:!text-slate-500"
            style="background-color: #fff !important; border-color: #cbd5e1 !important; color: #0f172a !important;"
          />
        </div>

        <div class="mt-5 pt-4 border-t border-semantic-border flex items-center justify-end gap-2.5">
          <button
            type="button"
            onclick="closeConfirmDialog()"
            class="px-3.5 py-2 rounded-lg border !border-slate-300 !bg-white text-xs font-medium !text-slate-700 hover:!bg-slate-50"
            style="background-color: #fff !important; border-color: #cbd5e1 !important; color: #334155 !important;"
          >
            Cancel
          </button>
          <button
            id="confirmProceedBtn"
            type="button"
            onclick="executeConfirmedAction()"
            class="px-4 py-2 rounded-lg text-xs font-semibold text-white transition-colors"
          >
            Confirm
          </button>
        </div>
      </div>
    </div>

    <form id="propertyApprovalActionForm" method="POST" class="hidden">
      @csrf
      <input type="hidden" name="reason" value="" />
    </form>

    <form id="propertyDeleteActionForm" method="POST" class="hidden">
      @csrf
      @method('DELETE')
    </form>

    <!-- Non-Intrusive Toast Container -->
    <div id="toastContainer" class="fixed bottom-5 right-5 z-50 flex flex-col gap-2 pointer-events-none"></div>

    <script>
      /**
       * ESTATE LUXE — Property Management Module
       * Authorization Architecture:
       * - Super Admin: Exactly ONE account in system. Full view, create, edit, approve, assign, delete authority.
       * - Admin: Daily operations. View, create, edit, approve, assign, delete properties. Cannot alter Super Admin privileges.
       * - Agent: Can create properties (enters 'Pending Approval'). Can edit only properties assigned to them (subject to business rules).
       *          Cannot approve or delete properties.
       */
      // Property records are server-provided; listing writes use the backend routes.
      let propertiesData = @json($propertyRecords);
      const propertyStatistics = @json($statistics);
      const listingStoreUrlTemplate = @json(route('properties.listings.store', ['propertyId' => '__PROPERTY_ID__']));
      const listingUpdateUrlTemplate = @json($listingUpdateUrlTemplate);
      const propertyDetailUrlTemplate = @json(route('properties.show', ['id' => '__PROPERTY_ID__']));
      const propertyEditUrlTemplate = @json(route('properties.edit', ['id' => '__PROPERTY_ID__']));
      const propertyAssignmentUrlTemplate = @json(route('properties.assign', ['id' => '__PROPERTY_ID__']));
      const propertyApproveUrlTemplate = @json(route('properties.approve', ['id' => '__PROPERTY_ID__']));
      const propertyRejectUrlTemplate = @json(route('properties.reject', ['id' => '__PROPERTY_ID__']));
      const propertyDeleteUrlTemplate = @json(route('properties.destroy', ['id' => '__PROPERTY_ID__']));
      const listingFormOldInput = @json($listingFormOldInput);

      // Application State
      const state = {
        currentRole: @json($activeRole?->name ?? 'Admin'),
        search: "",
        approvalStatus: "ALL",
        listingStatus: "ALL",
        category: "ALL",
        purpose: "ALL",
        agent: "ALL",
        currentPage: 1,
        pageSize: 8,
        isLoading: false,
        activeDrawerPropertyId: null,
        pendingConfirm: null, // { type: 'approve' | 'reject' | 'delete', propertyId }
      };

      // Policy Authorization Helpers (Mirrors Backend Laravel PropertyPolicy)
      const Policy = {
        canApproveOrReject(role) {
          return role === "Super Admin" || role === "Admin";
        },
        canDelete(role) {
          return role === "Super Admin" || role === "Admin";
        },
        canAssignAgent(role) {
          return role === "Super Admin" || role === "Admin";
        },
        canEdit(role) {
          return role === "Super Admin" || role === "Admin";
        },
      };

      // Format Currency
      function formatCurrency(amount, currency, purpose) {
        if (amount === null || amount === undefined) {
          return "No listing";
        }

        const number = Number(amount);
        if (!Number.isFinite(number)) {
          return `${currency || "Unknown currency"} amount unavailable`;
        }

        const code = typeof currency === "string" ? currency.trim().toUpperCase() : "";
        let formatted;

        if (!code) {
          return new Intl.NumberFormat(undefined, {
            maximumFractionDigits: 2,
          }).format(number);
        }

        try {
          formatted = new Intl.NumberFormat(undefined, {
            style: "currency",
            currency: code,
            maximumFractionDigits: 2,
          }).format(number);
        } catch (error) {
          formatted = `${code || "Unknown currency"} ${new Intl.NumberFormat(undefined, {
            maximumFractionDigits: 2,
          }).format(number)}`;
        }

        return purpose && purpose.toLowerCase().includes("rent")
          ? `${formatted} / mo`
          : formatted;
      }

      function formatListingPurpose(purpose) {
        if (!purpose) return "";
        return purpose
          .replace(/_/g, " ")
          .replace(/\b\w/g, (letter) => letter.toUpperCase());
      }

      function formatListingStatus(status) {
        if (!status) return "";
        return status
          .replace(/_/g, " ")
          .replace(/\b\w/g, (letter) => letter.toUpperCase());
      }

      function getPropertyListings(property) {
        return Array.isArray(property.listings) ? property.listings : [];
      }

      const AREA_UNIT_LABELS = {
        sqft: "sq ft",
        sqm: "sq m",
        acre: "acre",
        hectare: "hectare",
      };

      function formatPropertyArea(value, unit) {
        if (value === null || value === undefined || value === "") {
          return null;
        }

        const unitLabel = AREA_UNIT_LABELS[unit] || "";
        return [Number(value).toLocaleString(), unitLabel].filter(Boolean).join(" ");
      }

      function formatPropertyAreaSummary(property) {
        return [
          property.land_area === null || property.land_area === undefined
            ? null
            : `Land Area ${formatPropertyArea(property.land_area, property.land_area_unit)}`,
          property.floor_area === null || property.floor_area === undefined
            ? null
            : `Floor Area ${formatPropertyArea(property.floor_area, property.floor_area_unit)}`,
        ].filter(Boolean).join(" · ");
      }

      // Status Badges (Exact Color Specification: Approved=Green, Pending=Amber, Rejected=Red, Available=Blue, Reserved=Purple, Sold/Rented=Neutral Dark)
      function renderApprovalBadge(status) {
        if (status === "Approved") {
          return `<span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-lg text-[11px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
            <span class="w-1.5 h-1.5 rounded-full bg-emerald-600"></span>Approved
          </span>`;
        }
        if (status === "Pending Approval") {
          return `<span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-lg text-[11px] font-semibold bg-amber-50 text-amber-700 border border-amber-200">
            <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>Pending Approval
          </span>`;
        }
        return `<span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-lg text-[11px] font-semibold bg-red-50 text-red-700 border border-red-200">
          <span class="w-1.5 h-1.5 rounded-full bg-red-600"></span>Rejected
        </span>`;
      }

      function renderListingStatusBadge(status) {
        if (!status) {
          return `<span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-lg text-[11px] font-semibold bg-slate-100 text-slate-600 border border-slate-200">
          <span class="w-1.5 h-1.5 rounded-full bg-slate-400"></span>No listing
        </span>`;
        }
        const normalizedStatus = formatListingStatus(status);
        if (normalizedStatus === "Available") {
          return `<span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-lg text-[11px] font-semibold bg-blue-50 text-blue-700 border border-blue-200">
            <span class="w-1.5 h-1.5 rounded-full bg-blue-600"></span>Available
          </span>`;
        }
        if (normalizedStatus === "Reserved") {
          return `<span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-lg text-[11px] font-semibold bg-purple-50 text-purple-700 border border-purple-200">
            <span class="w-1.5 h-1.5 rounded-full bg-purple-600"></span>Reserved
          </span>`;
        }
        return `<span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-lg text-[11px] font-semibold bg-slate-800 text-slate-100 border border-slate-700">
          <span class="w-1.5 h-1.5 rounded-full bg-slate-300"></span>${normalizedStatus}
        </span>`;
      }

      function updateMetrics() {
        document.getElementById("metricTotal").textContent = propertyStatistics.total_properties;
        document.getElementById("metricPortfolioValue").textContent =
          `${propertyStatistics.sale_listings} sale listing${propertyStatistics.sale_listings === 1 ? "" : "s"}`;
        document.getElementById("metricPending").textContent = propertyStatistics.pending_properties;
        document.getElementById("metricApproved").textContent = propertyStatistics.approved_properties;
        document.getElementById("metricAvailable").textContent = propertyStatistics.available_listings;
        document.getElementById("metricClosed").textContent = propertyStatistics.closed_listings;
      }

      // Filter Properties
      function getFilteredProperties() {
        return propertiesData;
      }

      // Render Property Table
      function renderTable() {
        const tbody = document.getElementById("propertyTableBody");
        const emptyState = document.getElementById("emptyState");
        const paginationBar = document.getElementById("paginationBar");

        if (state.isLoading) {
          emptyState.classList.add("hidden");
          paginationBar.classList.remove("hidden");
          tbody.innerHTML = Array.from({ length: 6 })
            .map(
              () => `
            <tr class="skeleton-pulse">
              <td class="py-3.5 pl-4 pr-3"><div class="flex items-center gap-3"><div class="w-12 h-9 rounded-lg bg-slate-200"></div><div class="space-y-1.5 flex-1"><div class="h-3.5 bg-slate-200 rounded w-44"></div><div class="h-3 bg-slate-100 rounded w-56"></div></div></div></td>
              <td class="py-3.5 px-3"><div class="h-3.5 bg-slate-200 rounded w-24"></div></td>
              <td class="py-3.5 px-3"><div class="h-3.5 bg-slate-200 rounded w-24"></div></td>
              <td class="py-3.5 px-3"><div class="h-5 bg-slate-200 rounded w-24"></div></td>
              <td class="py-3.5 px-3"><div class="h-5 bg-slate-200 rounded w-20"></div></td>
              <td class="py-3.5 px-3"><div class="h-3.5 bg-slate-200 rounded w-28"></div></td>
              <td class="py-3.5 pl-3 pr-4 text-right"><div class="h-7 bg-slate-200 rounded w-24 ml-auto"></div></td>
            </tr>`
            )
            .join("");
          return;
        }

        const rows = getFilteredProperties();
        const total = rows.length;

        if (total === 0) {
          tbody.innerHTML = "";
          emptyState.classList.remove("hidden");
          paginationBar.classList.add("hidden");
          return;
        }

        emptyState.classList.add("hidden");
        paginationBar.classList.remove("hidden");

        tbody.innerHTML = rows
          .map((p) => {
            const canApprove = Policy.canApproveOrReject(state.currentRole) && p.approval_status === "Pending Approval";
            const canEdit = Policy.canEdit(state.currentRole, p);
            const listings = getPropertyListings(p);
            const purposes = listings.map((listing) => formatListingPurpose(listing.purpose)).filter(Boolean);
            const areaSummary = formatPropertyAreaSummary(p);

            return `
            <tr class="hover:bg-semantic-page transition-colors group">
              <!-- Property & Code -->
              <td class="py-3 pl-4 pr-3 max-w-[330px]">
                <div class="flex items-center gap-3 min-w-0">
                  <div class="w-12 h-9 rounded-lg bg-slate-100 border border-semantic-border overflow-hidden shrink-0">
                    <img
                      src="${p.thumbnail || 'https://placehold.co/96x72/0F172A/B49155?text=EL'}"
                      alt="${p.title}"
                      onerror="this.src='https://placehold.co/96x72/0F172A/B49155?text=EL'"
                      class="w-full h-full object-cover"
                    />
                  </div>
                  <div class="min-w-0 flex-1">
                    <div class="flex items-center gap-1.5">
                      <span class="font-mono text-[11px] font-semibold text-semantic-text-muted tabular-nums">${p.code}</span>
                      <span class="text-slate-300">·</span>
                      <button
                        type="button"
                        onclick="openPropertyDrawer(${p.id})"
                        class="font-semibold text-luxe-primary hover:text-semantic-brand-text truncate text-left transition-colors"
                        title="${p.title}"
                      >
                        ${p.title}
                      </button>
                    </div>
                    <p class="text-[11px] text-semantic-text-muted truncate mt-0.5" title="${p.address}">${p.address}</p>
                    ${p.has_coordinates
                      ? `<span class="mt-1 inline-flex rounded-full border border-emerald-200 bg-emerald-50 px-2 py-0.5 text-[10px] font-semibold text-emerald-700">Map location set</span>`
                      : `<span class="mt-1 inline-flex rounded-full border border-amber-200 bg-amber-50 px-2 py-0.5 text-[10px] font-semibold text-amber-800">Map location needed</span>
                         ${canEdit ? `<a href="${propertyEditUrlTemplate.replace("__PROPERTY_ID__", encodeURIComponent(String(p.id)))}#existing-address-location-heading" class="ml-1 text-[10px] font-semibold text-blue-700 underline">Set location</a>` : ""}`}
                  </div>
                </div>
              </td>

              <!-- Category / Listing Purpose -->
              <td class="py-3 px-3 whitespace-nowrap">
                <div class="font-medium text-luxe-primary">${p.category}${p.type ? ` · ${p.type}` : ""}</div>
                <div class="text-[11px] text-semantic-text-muted mt-0.5">
                  ${purposes.length ? `For ${purposes.join(" / ")}` : "No listing"}${areaSummary ? ` · <span class="tabular-nums">${areaSummary}</span>` : ""}
                </div>
              </td>

              <!-- Valuation / Rate -->
              <td class="py-3 px-3 whitespace-nowrap tabular-nums">
                ${listings.length
                  ? listings.map((listing) =>
                      `<div class="mb-1">
                        <div class="text-[11px] text-semantic-text-muted">${formatListingPurpose(listing.purpose)}</div>
                        <div class="font-semibold text-luxe-primary">${formatCurrency(listing.price, listing.currency, listing.purpose)}</div>
                      </div>`
                    ).join("")
                  : `<div class="font-semibold text-luxe-primary">No listing</div>`}
                <div class="text-[11px] text-semantic-text-muted mt-0.5">${p.beds} bd · ${p.baths} ba</div>
              </td>

              <!-- Review Status -->
              <td class="py-3 px-3 whitespace-nowrap">
                ${renderApprovalBadge(p.approval_status)}
              </td>

              <!-- Availability -->
              <td class="py-3 px-3 whitespace-nowrap">
                ${listings.length
                  ? listings.map((listing) =>
                      `<div class="mb-1">${renderListingStatusBadge(listing.listing_status)}</div>`
                    ).join("")
                  : renderListingStatusBadge(null)}
              </td>

              <!-- Assigned Agent -->
              <td class="py-3 px-3 whitespace-nowrap">
                ${
                  p.assigned_agent
                    ? `<div class="font-medium text-luxe-primary">${p.assigned_agent}</div>
                       <div class="text-[11px] text-semantic-text-muted mt-0.5 truncate max-w-[140px]">${p.owner}</div>`
                    : `<span class="italic text-semantic-text-muted">Unassigned</span>`
                }
              </td>

              <!-- Policy-Enforced Row Actions -->
              <td class="py-3 pl-3 pr-4 whitespace-nowrap text-right">
                <div class="inline-flex items-center justify-end gap-1.5">
                  ${
                    canApprove
                      ? `<button
                          type="button"
                          onclick="openConfirmDialog('approve', ${p.id})"
                          title="Approve pending property"
                          aria-label="Approve property"
                          class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-emerald-200 bg-emerald-50 text-emerald-700 transition-colors hover:bg-emerald-100"
                        >
                          <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m5 12.75 4.5 4.5L19 7.5" />
                          </svg>
                        </button>`
                      : ""
                  }
                  ${
                    canEdit
                      ? `<a
                          href="${propertyEditUrlTemplate.replace("__PROPERTY_ID__", encodeURIComponent(String(p.id)))}"
                          title="Edit"
                          aria-label="Edit"
                          class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-blue-200 bg-blue-50 text-blue-700 transition-colors hover:bg-blue-100"
                        >
                          <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.651-1.651a2.121 2.121 0 1 1 3 3l-1.651 1.651m-3-3 3 3M3.75 21l3.75-.75 11.25-11.25-3-3L4.5 17.25 3.75 21Z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 13.5v5.25A2.25 2.25 0 0 1 17.25 21H6.75A2.25 2.25 0 0 1 4.5 18.75V6.75A2.25 2.25 0 0 1 6.75 4.5H12" />
                          </svg>
                        </a>`
                      : ""
                  }
                  ${
                    canEdit
                      ? `<button
                          type="button"
                          onclick="openCreateListingModal(${p.id})"
                          title="Add listing"
                          aria-label="Add listing"
                          class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-600 transition-colors hover:bg-slate-50 hover:text-slate-900"
                        >
                          <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 5.25v13.5m6.75-6.75H5.25" />
                          </svg>
                        </button>`
                      : ""
                  }
                  ${
                    Policy.canAssignAgent(state.currentRole)
                      ? `<a
                          href="${propertyAssignmentUrlTemplate.replace("__PROPERTY_ID__", encodeURIComponent(String(p.id)))}"
                          title="${p.assigned_agent ? "Reassign agent" : "Assign agent"}"
                          aria-label="${p.assigned_agent ? "Reassign agent" : "Assign agent"}"
                          class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-amber-200 bg-amber-50 text-amber-700 transition-colors hover:bg-amber-100"
                        >
                          <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128c0-1.111-.284-2.157-.786-3.066M9.75 10.5a3.375 3.375 0 1 1 0-6.75 3.375 3.375 0 0 1 0 6.75ZM9.75 10.5a6.75 6.75 0 0 0-6.75 6.75v.263c1.956.67 3.999 1.12 6.064 1.336M18.75 7.5v6m-3-3h6" />
                          </svg>
                        </a>`
                      : ""
                  }
                  <button
                    type="button"
                    onclick="openPropertyDrawer(${p.id})"
                    title="Inspect property"
                    aria-label="Inspect property"
                    class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-600 transition-colors hover:bg-slate-50 hover:text-slate-900"
                  >
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                      <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12s3.5-6.75 9.75-6.75S21.75 12 21.75 12 18.25 18.75 12 18.75 2.25 12 2.25 12Z" />
                      <circle cx="12" cy="12" r="3" />
                    </svg>
                  </button>
                </div>
              </td>
            </tr>
          `;
          })
          .join("");
      }

      // Filter Handlers
      function applyFilters() {
        document.getElementById("propertyFiltersForm").submit();
      }

      function quickFilterMetric(approval, listing) {
        document.getElementById("approvalFilter").value = approval;
        document.getElementById("listingStatusFilter").value = listing;
        applyFilters();
      }

      function resetFilters() {
        window.location.href = "{{ route('role.property-management') }}";
      }

      function refreshPropertyManagement() {
        document.getElementById("syncIcon").classList.add("animate-spin");
        window.location.reload();
      }

      // Slide-Over Property Detail & Policy Governance Drawer
      function openPropertyDrawer(id) {
        const p = propertiesData.find((item) => item.id === id);
        if (!p) return;
        state.activeDrawerPropertyId = id;

        document.getElementById("drawerPropertyCode").textContent = p.code;
        document.getElementById("drawerHeading").textContent = p.title;

        const canAssign = Policy.canAssignAgent(state.currentRole);
        const canApprove = Policy.canApproveOrReject(state.currentRole);
        const canDelete = Policy.canDelete(state.currentRole);
        const canEdit = Policy.canEdit(state.currentRole, p);
        const listings = getPropertyListings(p);
        const purposes = listings.map((listing) => formatListingPurpose(listing.purpose)).filter(Boolean);

        const body = document.getElementById("propertyDrawerBody");
        body.innerHTML = `
          <!-- Top Visual + Badges -->
          <a
            href="${propertyDetailUrlTemplate.replace("__PROPERTY_ID__", encodeURIComponent(String(p.id)))}"
            class="property-drawer-summary"
          >
            <div class="h-44 w-full bg-slate-900 relative">
              <img
                src="${p.thumbnail || 'https://placehold.co/800x360/0F172A/B49155?text=ESTATE+LUXE'}"
                alt="${p.title}"
                onerror="this.src='https://placehold.co/800x360/0F172A/B49155?text=ESTATE+LUXE'"
                class="w-full h-full object-cover"
              />
              <div class="property-drawer-status-badges">
                ${renderApprovalBadge(p.approval_status)}
                ${listings.length
                  ? listings.map((listing) =>
                      renderListingStatusBadge(listing.listing_status)
                    ).join("")
                  : renderListingStatusBadge(null)}
              </div>
            </div>
            <div class="property-drawer-summary-info">
              <div class="property-drawer-summary-copy">
                <h3 class="break-words font-heading text-base font-bold text-luxe-primary">${p.title}</h3>
                <p class="mt-0.5 break-words text-xs text-semantic-text-muted">${p.address}</p>
              </div>
              <div class="property-drawer-summary-price space-y-1">
                ${listings.length
                  ? listings.map((listing) =>
                      `<div class="font-heading text-lg font-bold text-luxe-primary tabular-nums">${formatCurrency(listing.price, listing.currency, listing.purpose)}</div>`
                    ).join("")
                  : `<div class="font-heading text-lg font-bold text-luxe-primary tabular-nums">No listing</div>`}
                <div class="break-words text-[11px] text-semantic-text-muted">${p.category}${p.type ? ` · ${p.type}` : ""}${purposes.length ? ` · For ${purposes.join(" / ")}` : ""}</div>
              </div>
            </div>
          </a>

          <!-- Property Listings -->
          <section class="property-drawer-listings">
            <div class="property-drawer-listings-heading">
              <h3 class="text-xs font-semibold text-luxe-primary">Property Listings</h3>
              ${canEdit
                ? `<button
                    type="button"
                    onclick="openCreateListingModal(${p.id})"
                    class="inline-flex min-h-9 shrink-0 items-center justify-center rounded-lg border border-semantic-border px-3 py-1.5 text-[11px] font-semibold text-luxe-primary hover:bg-slate-50"
                  >Add Listing</button>`
                : ""}
            </div>
            <div class="mt-3 space-y-2">
              ${listings.length
                ? listings.map((listing) => `
                    <div class="property-drawer-listing">
                      <div class="property-drawer-listing-info">
                        <div class="property-drawer-listing-meta">
                          <span class="break-words text-xs font-semibold text-luxe-primary">${formatListingPurpose(listing.purpose)}</span>
                          ${renderListingStatusBadge(listing.listing_status)}
                        </div>
                        <div class="property-drawer-listing-price text-xs font-medium text-luxe-primary tabular-nums">${formatCurrency(listing.price, listing.currency, listing.purpose)}</div>
                      </div>
                      ${canEdit
                        ? `<button
                            type="button"
                            onclick="openEditListingModal(${p.id}, ${listing.id})"
                            class="property-drawer-listing-action inline-flex min-h-9 items-center justify-center rounded-lg border border-semantic-border bg-white px-3 py-1.5 text-[11px] font-medium text-slate-700 hover:bg-slate-50"
                          >Edit Listing</button>`
                        : ""}
                    </div>
                  `).join("")
                : `<p class="text-xs text-semantic-text-muted">No listings have been added to this property.</p>`}
            </div>
          </section>

          <!-- Key Specifications -->
          <dl class="property-drawer-specifications text-xs">
            <div class="property-drawer-specification">
              <dt class="text-semantic-text-muted">Bedrooms</dt>
              <dd class="mt-1 font-semibold text-luxe-primary tabular-nums">${p.beds}</dd>
            </div>
            <div class="property-drawer-specification">
              <dt class="text-semantic-text-muted">Bathrooms</dt>
              <dd class="mt-1 font-semibold text-luxe-primary tabular-nums">${p.baths}</dd>
            </div>
            ${p.land_area === null || p.land_area === undefined ? "" : `
              <div class="property-drawer-specification">
                <dt class="text-semantic-text-muted">Land Area</dt>
                <dd class="mt-1 font-semibold text-luxe-primary tabular-nums">${formatPropertyArea(p.land_area, p.land_area_unit)}</dd>
              </div>`}
            ${p.floor_area === null || p.floor_area === undefined ? "" : `
              <div class="property-drawer-specification">
                <dt class="text-semantic-text-muted">Floor Area</dt>
                <dd class="mt-1 font-semibold text-luxe-primary tabular-nums">${formatPropertyArea(p.floor_area, p.floor_area_unit)}</dd>
              </div>`}
            <div class="property-drawer-specification">
              <dt class="text-semantic-text-muted">Owner Entity</dt>
              <dd class="mt-1 break-words font-semibold text-luxe-primary" title="${p.owner}">${p.owner}</dd>
            </div>
          </dl>

          <!-- Agent Assignment & Policy Governance Box -->
          <div class="property-drawer-governance space-y-3">
            <div class="property-drawer-governance-heading">
              <span class="text-xs font-semibold text-luxe-primary">Agent Assignment &amp; Policy Authorization</span>
              <span class="text-[11px] font-medium text-semantic-text-muted">Session: ${state.currentRole}</span>
            </div>

            <div class="property-drawer-governance-grid text-xs">
              <div class="property-drawer-governance-field">
                <label class="block text-[11px] font-medium text-semantic-text-muted mb-1">Assigned Advisory Agent</label>
                <div class="flex flex-wrap items-center gap-2">
                  <span class="px-2.5 py-2 rounded-lg border border-semantic-border bg-semantic-surface text-luxe-primary font-medium">
                    ${p.assigned_agent || "Not currently assigned"}
                  </span>
                  ${
                    canAssign
                      ? `<a
                          href="${propertyAssignmentUrlTemplate.replace("__PROPERTY_ID__", encodeURIComponent(String(p.id)))}"
                          class="inline-flex items-center rounded-lg border border-semantic-border bg-semantic-surface px-2.5 py-2 font-semibold text-luxe-primary hover:bg-slate-50"
                        >${p.assigned_agent ? "Reassign Agent" : "Assign Agent"}</a>`
                      : ""
                  }
                </div>
              </div>

              <div class="property-drawer-governance-field">
                <label class="block text-[11px] font-medium text-semantic-text-muted mb-1">Submission &amp; Sign-Off</label>
                <div class="px-2.5 py-2 rounded-lg border border-semantic-border bg-semantic-surface text-luxe-primary truncate">
                  ${p.approved_by ? `Approved by ${p.approved_by}` : `Submitted by ${p.submitted_by}`}
                </div>
              </div>
            </div>

            ${
              !canApprove
                ? `<p class="text-[11px] text-semantic-text-muted border-t border-semantic-border pt-2.5">
                    <strong>Policy Notice:</strong> Agents cannot approve, reject, or delete properties. Submissions require Super Admin or Admin review.
                  </p>`
                : ""
            }
          </div>

          <!-- Immutable Audit Trail -->
          <div>
            <h4 class="text-[11px] font-semibold uppercase tracking-wider text-semantic-text-muted mb-2.5">Governance &amp; Audit History</h4>
            <div class="p-4 rounded-xl border border-semantic-border bg-semantic-surface space-y-3">
              ${p.audit_trail
                .map(
                  (entry) => `
                <div class="property-drawer-audit-entry border-l-2 border-slate-300 pl-3 py-0.5">
                  <div class="flex items-center justify-between text-xs">
                    <span class="font-semibold text-luxe-primary">${entry.event}</span>
                    <span class="text-[11px] text-semantic-text-muted tabular-nums">${entry.time}</span>
                  </div>
                  <p class="text-xs text-semantic-text-muted mt-0.5">${entry.note}</p>
                  <p class="text-[11px] text-slate-400 mt-0.5">Actor: ${entry.actor}</p>
                </div>
              `
                )
                .join("")}
            </div>
          </div>
        `;

        // Drawer Footer Buttons (Enforced by Role Policy)
        const footer = document.getElementById("propertyDrawerFooter");
        let leftBtns = "";
        if (canDelete) {
          leftBtns += `
            <button
              type="button"
              onclick="openConfirmDialog('delete', ${p.id})"
              class="px-3 py-2 rounded-lg border border-red-200 bg-red-50 hover:bg-red-100 text-red-700 text-xs font-semibold transition-colors"
            >
              Delete Property
            </button>
          `;
        } else {
          leftBtns += `<span class="text-[11px] text-semantic-text-muted">Read-only governance permissions</span>`;
        }

        let rightBtns = `
          <button
            type="button"
            onclick="closePropertyDrawer()"
            class="px-3.5 py-2 rounded-lg border border-semantic-border bg-semantic-surface text-xs font-medium text-slate-700 hover:bg-slate-50"
          >
            Close
          </button>
        `;

        if (canEdit) {
          rightBtns += `
            <a
              href="${propertyEditUrlTemplate.replace("__PROPERTY_ID__", encodeURIComponent(String(p.id)))}"
              class="px-3.5 py-2 rounded-lg border border-semantic-border bg-semantic-surface text-xs font-semibold text-luxe-primary hover:bg-slate-50"
            >
              Edit Record
            </a>
          `;
        }

        if (canApprove && p.approval_status === "Pending Approval") {
          rightBtns += `
            <button
              type="button"
              onclick="openConfirmDialog('reject', ${p.id})"
              class="px-3.5 py-2 rounded-lg bg-red-700 hover:bg-red-800 text-white text-xs font-semibold transition-colors"
            >
              Reject
            </button>
            <button
              type="button"
              onclick="openConfirmDialog('approve', ${p.id})"
              class="px-3.5 py-2 rounded-lg bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-semibold transition-colors"
            >
              Approve Property
            </button>
          `;
        }

        footer.innerHTML = `<div class="property-drawer-footer-group property-drawer-footer-primary">${leftBtns}</div><div class="property-drawer-footer-group property-drawer-footer-secondary">${rightBtns}</div>`;
        document.getElementById("propertyDrawerOverlay").classList.remove("hidden");
      }

      function closePropertyDrawer() {
        state.activeDrawerPropertyId = null;
        document.getElementById("propertyDrawerOverlay").classList.add("hidden");
      }

      // Create Property Modal
      function openPropertyCategoryModal() {
        const modal = document.getElementById("propertyCategoryModal");
        if (!modal) return;
        modal.classList.remove("hidden");
        modal.classList.add("flex");
        const nameInput = document.getElementById("propertyCategoryName");
        if (nameInput) nameInput.focus();
      }

      function closePropertyCategoryModal() {
        const modal = document.getElementById("propertyCategoryModal");
        if (!modal) return;
        modal.classList.add("hidden");
        modal.classList.remove("flex");
      }

      function openPropertyTypeModal() {
        const modal = document.getElementById("propertyTypeModal");
        if (!modal) return;
        modal.classList.remove("hidden");
        modal.classList.add("flex");
        const nameInput = document.getElementById("propertyTypeName");
        if (nameInput) nameInput.focus();
      }

      function closePropertyTypeModal() {
        const modal = document.getElementById("propertyTypeModal");
        if (!modal) return;
        modal.classList.add("hidden");
        modal.classList.remove("flex");
      }

      function setListingPurposeOptions(property, currentPurpose) {
        const purposeSelect = document.getElementById("listingPurposeField");
        const existingPurposes = getPropertyListings(property)
          .filter((listing) => String(listing.purpose).toLowerCase() !== currentPurpose)
          .map((listing) => String(listing.purpose).toLowerCase());

        Array.from(purposeSelect.options).forEach((option) => {
          option.disabled = existingPurposes.includes(option.value);
        });
      }

      function openCreateListingModal(propertyId) {
        const property = propertiesData.find((item) => Number(item.id) === Number(propertyId));
        if (!property || !Policy.canEdit(state.currentRole, property)) {
          showToast("Policy denied: You do not have permission to manage listings for this property.", "warning");
          return;
        }

        const form = document.getElementById("listingForm");
        const methodField = document.getElementById("listingMethodField");
        const purposeSelect = document.getElementById("listingPurposeField");
        const submitButton = document.getElementById("listingSubmitButton");
        const purposeNote = document.getElementById("listingPurposeNote");
        const existingPurposes = getPropertyListings(property).map((listing) => String(listing.purpose).toLowerCase());

        form.reset();
        form.dataset.submitting = "false";
        form.action = listingStoreUrlTemplate.replace("__PROPERTY_ID__", encodeURIComponent(String(property.id)));
        methodField.disabled = true;
        methodField.value = "PUT";
        document.getElementById("listingPropertyIdField").value = property.id;
        document.getElementById("listingIdField").value = "";
        document.getElementById("listingFormTitle").textContent = "Add Property Listing";
        document.getElementById("listingFormSubtitle").textContent = `${property.code} · ${property.title}`;
        document.getElementById("listingSubmitButton").textContent = "Create Listing";
        setListingPurposeOptions(property, "");

        const nextPurpose = ["sale", "rent"].find((purpose) => !existingPurposes.includes(purpose));
        if (nextPurpose) {
          purposeSelect.value = nextPurpose;
          purposeNote.textContent = "";
        } else {
          purposeNote.textContent = "This property already has both sale and rent listings.";
        }
        submitButton.disabled = !nextPurpose;

        showListingFormModal();
      }

      function openEditListingModal(propertyId, listingId) {
        const property = propertiesData.find((item) => Number(item.id) === Number(propertyId));
        const listing = property
          ? getPropertyListings(property).find((item) => Number(item.id) === Number(listingId))
          : null;

        if (!property || !listing || !Policy.canEdit(state.currentRole, property)) {
          showToast("Policy denied: The selected listing could not be managed.", "warning");
          return;
        }

        const form = document.getElementById("listingForm");
        const methodField = document.getElementById("listingMethodField");
        const currentPurpose = String(listing.purpose).toLowerCase();

        form.reset();
        form.dataset.submitting = "false";
        form.action = listingUpdateUrlTemplate
          .replace("__PROPERTY_ID__", encodeURIComponent(String(property.id)))
          .replace("__LISTING_ID__", encodeURIComponent(String(listing.id)));
        methodField.disabled = false;
        methodField.value = "PUT";
        document.getElementById("listingPropertyIdField").value = property.id;
        document.getElementById("listingIdField").value = listing.id;
        document.getElementById("listingFormTitle").textContent = "Edit Property Listing";
        document.getElementById("listingFormSubtitle").textContent = `${property.code} · ${property.title}`;
        document.getElementById("listingPurposeField").value = currentPurpose;
        document.getElementById("listingPriceField").value = listing.price;
        document.getElementById("listingCurrencyField").value = listing.currency || "";
        document.getElementById("listingStatusField").value = String(listing.listing_status).toLowerCase();
        document.getElementById("listingPublishedAtField").value = listing.published_at
          ? String(listing.published_at).replace(" ", "T").slice(0, 16)
          : "";
        document.getElementById("listingPurposeNote").textContent = "";
        document.getElementById("listingSubmitButton").disabled = false;
        document.getElementById("listingSubmitButton").textContent = "Save Changes";
        setListingPurposeOptions(property, currentPurpose);

        showListingFormModal();
      }

      function showListingFormModal() {
        const modal = document.getElementById("listingFormModal");
        modal.classList.remove("hidden");
        modal.classList.add("flex");
      }

      function closeListingFormModal() {
        const modal = document.getElementById("listingFormModal");
        modal.classList.add("hidden");
        modal.classList.remove("flex");
      }

      function submitListingForm(event) {
        const form = event.currentTarget;
        if (form.dataset.submitting === "true") {
          event.preventDefault();
          return;
        }

        form.dataset.submitting = "true";
        const submitButton = document.getElementById("listingSubmitButton");
        submitButton.disabled = true;
        submitButton.textContent = "Saving...";
      }

      function restoreListingFormAfterValidation() {
        if (String(listingFormOldInput.form) !== "1") return;

        const propertyId = Number(listingFormOldInput.propertyId);
        if (!Number.isInteger(propertyId) || propertyId <= 0) return;

        const listingId = Number(listingFormOldInput.listingId);
        if (Number.isInteger(listingId) && listingId > 0) {
          openEditListingModal(propertyId, listingId);
        } else {
          openCreateListingModal(propertyId);
        }

        if (listingFormOldInput.purpose) {
          document.getElementById("listingPurposeField").value = listingFormOldInput.purpose;
        }
        if (listingFormOldInput.price !== null && listingFormOldInput.price !== undefined) {
          document.getElementById("listingPriceField").value = listingFormOldInput.price;
        }
        if (listingFormOldInput.currency) {
          document.getElementById("listingCurrencyField").value = listingFormOldInput.currency;
        }
        if (listingFormOldInput.listing_status) {
          document.getElementById("listingStatusField").value = listingFormOldInput.listing_status;
        }
        if (listingFormOldInput.published_at) {
          document.getElementById("listingPublishedAtField").value =
            String(listingFormOldInput.published_at).replace(" ", "T").slice(0, 16);
        }
      }

      // Confirmation Dialog for Approve / Reject / Delete
      function openConfirmDialog(type, propertyId) {
        const p = propertiesData.find((item) => item.id === propertyId);
        if (!p) return;

        if ((type === "approve" || type === "reject") && !Policy.canApproveOrReject(state.currentRole)) {
          showToast("Authorization Error: Only Super Admin or Admin can approve/reject.", "warning");
          return;
        }
        if (type === "delete" && !Policy.canDelete(state.currentRole)) {
          showToast("Authorization Error: Only Super Admin or Admin can delete properties.", "warning");
          return;
        }

        state.pendingConfirm = { type, propertyId };
        const title = document.getElementById("confirmTitle");
        const desc = document.getElementById("confirmDescription");
        const btn = document.getElementById("confirmProceedBtn");
        const reasonInput = document.getElementById("confirmReasonInput");
        reasonInput.value = "";

        if (type === "approve") {
          title.textContent = `Approve ${p.code}`;
          desc.textContent = `Approve "${p.title}" (${p.address}) for active portfolio publication?`;
          btn.className = "px-4 py-2 rounded-lg text-xs font-semibold text-white bg-emerald-700 hover:bg-emerald-800";
          btn.textContent = "Approve Property";
        } else if (type === "reject") {
          title.textContent = `Reject ${p.code}`;
          desc.textContent = `Reject "${p.title}" submission and return feedback to ${p.submitted_by}?`;
          btn.className = "px-4 py-2 rounded-lg text-xs font-semibold text-white bg-red-700 hover:bg-red-800";
          btn.textContent = "Reject Submission";
        } else {
          title.textContent = `Delete ${p.code}`;
          desc.textContent = `Permanently remove "${p.title}" from active property records? This action cannot be undone.`;
          btn.className = "px-4 py-2 rounded-lg text-xs font-semibold text-white bg-red-700 hover:bg-red-800";
          btn.textContent = "Delete Property";
        }

        const modal = document.getElementById("confirmDialogModal");
        modal.classList.remove("hidden");
        modal.classList.add("flex");
      }

      function closeConfirmDialog() {
        state.pendingConfirm = null;
        const modal = document.getElementById("confirmDialogModal");
        modal.classList.add("hidden");
        modal.classList.remove("flex");
      }

      function executeConfirmedAction() {
        if (!state.pendingConfirm) return;
        const { type, propertyId } = state.pendingConfirm;
        const p = propertiesData.find((item) => item.id === propertyId);
        if (!p) return;

        const reason = document.getElementById("confirmReasonInput").value.trim();

        if (type === "approve" || type === "reject") {
          const form = document.getElementById("propertyApprovalActionForm");
          const urlTemplate = type === "approve"
            ? propertyApproveUrlTemplate
            : propertyRejectUrlTemplate;

          form.action = urlTemplate.replace("__PROPERTY_ID__", encodeURIComponent(String(propertyId)));
          form.elements.namedItem("reason").value = reason;
          form.submit();
          return;
        }

        if (type === "delete") {
          const form = document.getElementById("propertyDeleteActionForm");
          form.action = propertyDeleteUrlTemplate.replace("__PROPERTY_ID__", encodeURIComponent(String(propertyId)));
          form.submit();
          return;
        }

        closeConfirmDialog();
        updateMetrics();
        renderTable();
        if (state.activeDrawerPropertyId === propertyId) {
          openPropertyDrawer(propertyId);
        }
      }

      function showToast(message, type = "neutral") {
        const container = document.getElementById("toastContainer");
        const toast = document.createElement("div");
        const dotColor =
          type === "success" ? "bg-emerald-600" : type === "warning" ? "bg-red-600" : "bg-luxe-accent";
        toast.className =
          "pointer-events-auto flex items-center gap-2.5 px-3.5 py-2.5 rounded-lg border border-semantic-border bg-semantic-surface text-xs font-medium text-luxe-primary shadow-sm max-w-sm transition-opacity";
        toast.innerHTML = `<span class="w-1.5 h-1.5 rounded-full ${dotColor} shrink-0"></span><span>${message}</span>`;
        container.appendChild(toast);
        setTimeout(() => {
          toast.style.opacity = "0";
          setTimeout(() => toast.remove(), 200);
        }, 3200);
      }

      document.addEventListener("keydown", (e) => {
        if (e.key === "Escape") {
          closeConfirmDialog();
          closePropertyCategoryModal();
          closeListingFormModal();
          closePropertyDrawer();
        }
      });

      // Initialize Workspace
      window.addEventListener("DOMContentLoaded", () => {
        updateMetrics();
        renderTable();
        restoreListingFormAfterValidation();
      });
    </script>
    @endif
  </div>
@endsection
