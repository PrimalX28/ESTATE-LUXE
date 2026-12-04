<!DOCTYPE html>
<html lang="en">
<head>
  <!-- Responsive viewport configuration for desktop, tablet, and mobile -->
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>ESTATE LUXE — Property Management (Super Admin)</title>

  <!-- Google Fonts: Plus Jakarta Sans (headings) & Inter (body & data) -->
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link
    href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@500;600;700&display=swap"
    rel="stylesheet"
  />

  <!-- Tailwind CSS CDN -->
  <script src="https://cdn.tailwindcss.com"></script>

  <!-- Brand Design Tokens & Typography Configuration -->
  <script>
    tailwind.config = {
      theme: {
        extend: {
          colors: {
            primary: '#0F172A',
            secondary: '#1E293B',
            canvas: '#F8F9FA',
            surface: '#FFFFFF',
            accent: '#B49155',
            muted: '#64748B',
            hairline: '#E2E8F0',
          },
          fontFamily: {
            display: ['"Plus Jakarta Sans"', 'system-ui', '-apple-system', 'sans-serif'],
            sans: ['"Inter"', 'system-ui', '-apple-system', 'sans-serif'],
          },
        },
      },
    };
  </script>

  <!-- Custom Enterprise SaaS Styles -->
  <style>
    :root {
      --bg-canvas: #F8F9FA;
      --bg-surface: #FFFFFF;
      --color-primary: #0F172A;
      --color-secondary: #1E293B;
      --color-accent: #B49155;
      --color-muted: #64748B;
      --color-border: #E2E8F0;
    }

    body {
      font-family: 'Inter', system-ui, -apple-system, sans-serif;
      background-color: var(--bg-canvas);
      color: var(--color-primary);
      font-variant-numeric: tabular-nums;
      -webkit-font-smoothing: antialiased;
      overflow-x: hidden;
    }

    h1, h2, h3, h4, .font-display {
      font-family: 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif;
    }

    button:focus-visible,
    a:focus-visible,
    input:focus-visible,
    select:focus-visible,
    textarea:focus-visible {
      outline: 2px solid #2563EB;
      outline-offset: 2px;
    }

    .ledger-row {
      transition: background-color 140ms ease;
    }

    .ledger-row:hover {
      background-color: #F1F5F9;
    }

    .row-actions {
      opacity: 0.88;
      transition: opacity 150ms ease;
    }

    .ledger-row:hover .row-actions,
    .ledger-row:focus-within .row-actions {
      opacity: 1;
    }

    .saas-scroll::-webkit-scrollbar {
      width: 6px;
      height: 6px;
    }

    .saas-scroll::-webkit-scrollbar-track {
      background: #F8F9FA;
    }

    .saas-scroll::-webkit-scrollbar-thumb {
      background: #CBD5E1;
      border-radius: 3px;
    }
  </style>
</head>

<body class="bg-canvas text-primary min-h-screen flex flex-col">

  <!-- =====================================================================
       1. TOP NAVIGATION BAR (NO LEFT SIDEBAR · SUPER ADMIN SCOPED)
       Workspace view tabs, live ⌘K/Ctrl+K search, Export CSV, + New Property.
  ====================================================================== -->
  <header class="sticky top-0 z-30 bg-surface border-b border-hairline">
    <div class="max-w-[1440px] w-full mx-auto px-4 sm:px-6 h-16 flex items-center justify-between gap-3">
      <!-- Left: Brand + Workspace View Tabs -->
      <div class="flex items-center gap-4 lg:gap-6 min-w-0">
        <a href="#top" id="brandHomeLink" class="flex items-center gap-2.5 shrink-0">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" aria-hidden="true">
            <rect x="2" y="3" width="11" height="18" stroke="#0F172A" stroke-width="1.6" />
            <line x1="13" y1="10" x2="22" y2="10" stroke="#B49155" stroke-width="1.6" />
            <rect x="13" y="10" width="9" height="11" stroke="#0F172A" stroke-width="1.6" />
          </svg>
          <span class="font-display text-xs sm:text-sm font-bold tracking-[0.2em] uppercase text-primary">
            ESTATE LUXE
          </span>
          <span class="hidden md:inline-flex items-center px-1.5 py-0.5 rounded bg-[#B49155]/15 text-[#8F6E34] text-[10px] font-semibold uppercase tracking-[0.06em]">
            Super Admin
          </span>
        </a>

        <!-- Desktop Workspace View Tabs -->
        <nav aria-label="Workspace Views" class="hidden md:flex items-center gap-1 bg-canvas border border-hairline p-0.5 rounded-[6px]">
          <button
            type="button"
            data-view-tab="PROPERTIES"
            class="view-tab-btn h-7 px-3 rounded-[4px] text-xs font-semibold bg-primary text-white inline-flex items-center gap-1.5 transition-colors whitespace-nowrap"
          >
            <span>Properties</span>
            <span id="tabCountProperties" class="text-[10px] opacity-80">0</span>
          </button>

          <button
            type="button"
            data-view-tab="SUBMISSIONS_QUEUE"
            class="view-tab-btn h-7 px-3 rounded-[4px] text-xs font-medium text-secondary hover:text-primary inline-flex items-center gap-1.5 transition-colors whitespace-nowrap"
          >
            <span>Submissions Queue</span>
            <span id="tabCountQueue" class="px-1.5 py-0.2 rounded bg-amber-100/80 text-amber-900 text-[10px] font-semibold">0</span>
          </button>

          <button
            type="button"
            data-view-tab="AGENT_ASSIGNMENTS"
            class="view-tab-btn h-7 px-3 rounded-[4px] text-xs font-medium text-secondary hover:text-primary inline-flex items-center gap-1.5 transition-colors whitespace-nowrap"
          >
            <span>Agent Assignments</span>
            <span id="tabCountUnassigned" class="text-[10px] text-muted">0</span>
          </button>
        </nav>
      </div>

      <!-- Right: Cmd/Ctrl+K Search, Export CSV, + New Property -->
      <div class="flex items-center gap-2 sm:gap-2.5 shrink-0">
        <div class="relative hidden sm:block w-52 md:w-60 lg:w-72">
          <input
            id="globalSearchInput"
            type="search"
            placeholder="Search ID, title, agent... (⌘K)"
            aria-label="Search properties"
            class="w-full h-9 pl-3 pr-8 bg-canvas border border-hairline focus:border-primary rounded-[6px] text-xs text-primary placeholder:text-muted focus:outline-none transition-colors"
          />
          <button
            type="button"
            id="clearSearchBtn"
            title="Clear search"
            aria-label="Clear search"
            class="hidden absolute right-2 top-1/2 -translate-y-1/2 px-1 py-0.5 text-[11px] font-medium text-muted hover:text-primary rounded"
          >
            ✕
          </button>
        </div>

        <button
          type="button"
          id="exportCsvBtn"
          class="h-9 px-3 rounded-[6px] border border-hairline bg-surface hover:border-primary text-xs font-medium text-primary inline-flex items-center gap-1.5 transition-colors whitespace-nowrap"
        >
          <span class="text-muted" aria-hidden="true">↓</span>
          <span class="hidden sm:inline">Export CSV</span>
          <span class="sm:hidden">CSV</span>
        </button>

        <button
          type="button"
          id="openNewPropertyBtn"
          class="h-9 px-3.5 rounded-[6px] bg-primary hover:bg-secondary text-white text-xs font-semibold inline-flex items-center gap-1.5 transition-colors whitespace-nowrap"
        >
          <span aria-hidden="true">+</span>
          <span>New Property</span>
        </button>
      </div>
    </div>

    <!-- Mobile View Tabs & Search Strip -->
    <div class="md:hidden px-4 py-2.5 bg-canvas border-t border-hairline space-y-2">
      <div class="grid grid-cols-3 gap-1 bg-surface border border-hairline p-0.5 rounded-[6px]" role="tablist" aria-label="Mobile Workspace Views">
        <button
          type="button"
          data-view-tab="PROPERTIES"
          class="view-tab-btn h-7 px-2 rounded-[4px] text-[11px] font-semibold bg-primary text-white truncate"
        >
          Properties
        </button>
        <button
          type="button"
          data-view-tab="SUBMISSIONS_QUEUE"
          class="view-tab-btn h-7 px-2 rounded-[4px] text-[11px] font-medium text-secondary truncate"
        >
          Queue (<span id="mobileTabQueueCount">0</span>)
        </button>
        <button
          type="button"
          data-view-tab="AGENT_ASSIGNMENTS"
          class="view-tab-btn h-7 px-2 rounded-[4px] text-[11px] font-medium text-secondary truncate"
        >
          Agents (<span id="mobileTabAgentCount">0</span>)
        </button>
      </div>

      <input
        id="mobileSearchInput"
        type="search"
        placeholder="Search ID, title, location, agent... (⌘K)"
        aria-label="Search properties on mobile"
        class="sm:hidden w-full h-8 px-3 bg-surface border border-hairline focus:border-primary rounded-[6px] text-xs text-primary placeholder:text-muted focus:outline-none"
      />
    </div>
  </header>

  <!-- =====================================================================
       2. MAIN WORKSPACE CONTAINER
  ====================================================================== -->
  <main id="top" class="flex-1 max-w-[1440px] w-full mx-auto px-4 sm:px-6 py-6 space-y-5">

    <!-- Page Title & Filter Reset Row -->
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-3">
      <div>
        <div class="flex items-center gap-2 text-[11px] font-semibold uppercase tracking-[0.12em] text-accent">
          <span class="w-4 h-[1.5px] bg-accent"></span>
          <span id="viewEyebrowTag">Super Admin · Property Ledger</span>
        </div>
        <h1 id="mainViewTitle" class="font-display text-2xl font-semibold tracking-[-0.02em] text-primary mt-1">
          Properties
        </h1>
      </div>

      <div class="flex items-center gap-3 text-xs text-muted">
        <span id="resultCountSummary">0 records</span>
        <span class="text-slate-300">·</span>
        <button
          type="button"
          id="resetFiltersBtn"
          class="font-medium text-primary hover:text-[#8F6E34] underline underline-offset-4"
        >
          Reset filters
        </button>
      </div>
    </div>

    <!-- =====================================================================
         3. INTERACTIVE KPI STRIP
         Total Portfolio, Pending Approval, Approved, Reserved, Unassigned
    ====================================================================== -->
    <section aria-label="Portfolio Key Performance Indicators" class="grid grid-cols-2 sm:grid-cols-3 xl:grid-cols-5 gap-3">
      <button
        type="button"
        data-kpi-filter="TOTAL"
        class="kpi-btn text-left bg-surface border border-hairline hover:border-slate-300 rounded-[6px] p-3.5 transition-colors"
      >
        <div class="flex items-center justify-between">
          <span class="text-[10px] font-semibold uppercase tracking-[0.08em] text-muted">Total Portfolio</span>
          <span class="w-2 h-2 rounded-full bg-primary"></span>
        </div>
        <div class="mt-1.5 flex items-baseline justify-between gap-2">
          <span id="kpiTotalPortfolio" class="font-display text-xl font-semibold text-primary">0</span>
          <span id="kpiTotalValue" class="text-[11px] text-muted truncate"></span>
        </div>
      </button>

      <button
        type="button"
        data-kpi-filter="PENDING_APPROVAL"
        class="kpi-btn text-left bg-surface border border-hairline hover:border-amber-300 rounded-[6px] p-3.5 transition-colors"
      >
        <div class="flex items-center justify-between">
          <span class="text-[10px] font-semibold uppercase tracking-[0.08em] text-muted">Pending Approval</span>
          <span class="w-2 h-2 rounded-full bg-amber-500"></span>
        </div>
        <div class="mt-1.5 flex items-baseline justify-between gap-2">
          <span id="kpiPendingApproval" class="font-display text-xl font-semibold text-primary">0</span>
          <span class="text-[11px] font-medium text-amber-700">Review</span>
        </div>
      </button>

      <button
        type="button"
        data-kpi-filter="APPROVED"
        class="kpi-btn text-left bg-surface border border-hairline hover:border-emerald-300 rounded-[6px] p-3.5 transition-colors"
      >
        <div class="flex items-center justify-between">
          <span class="text-[10px] font-semibold uppercase tracking-[0.08em] text-muted">Approved</span>
          <span class="w-2 h-2 rounded-full bg-emerald-600"></span>
        </div>
        <div class="mt-1.5 flex items-baseline justify-between gap-2">
          <span id="kpiApproved" class="font-display text-xl font-semibold text-primary">0</span>
          <span class="text-[11px] font-medium text-emerald-700">Live</span>
        </div>
      </button>

      <button
        type="button"
        data-kpi-filter="RESERVED"
        class="kpi-btn text-left bg-surface border border-hairline hover:border-purple-300 rounded-[6px] p-3.5 transition-colors"
      >
        <div class="flex items-center justify-between">
          <span class="text-[10px] font-semibold uppercase tracking-[0.08em] text-muted">Reserved</span>
          <span class="w-2 h-2 rounded-full bg-purple-600"></span>
        </div>
        <div class="mt-1.5 flex items-baseline justify-between gap-2">
          <span id="kpiReserved" class="font-display text-xl font-semibold text-primary">0</span>
          <span class="text-[11px] font-medium text-purple-700">Hold</span>
        </div>
      </button>

      <button
        type="button"
        data-kpi-filter="UNASSIGNED"
        class="kpi-btn col-span-2 sm:col-span-1 text-left bg-surface border border-hairline hover:border-sky-300 rounded-[6px] p-3.5 transition-colors"
      >
        <div class="flex items-center justify-between">
          <span class="text-[10px] font-semibold uppercase tracking-[0.08em] text-muted">Unassigned</span>
          <span class="w-2 h-2 rounded-full bg-sky-600"></span>
        </div>
        <div class="mt-1.5 flex items-baseline justify-between gap-2">
          <span id="kpiUnassigned" class="font-display text-xl font-semibold text-primary">0</span>
          <span class="text-[11px] font-medium text-sky-700">Needs Agent</span>
        </div>
      </button>
    </section>

    <!-- =====================================================================
         4. FILTER & SORT TOOLBAR + CONTEXTUAL BULK SELECTION BAR
    ====================================================================== -->
    <section aria-label="Filters and Bulk Actions" class="bg-surface border border-hairline rounded-[6px]">
      <div class="p-3 flex flex-col xl:flex-row xl:items-center justify-between gap-3">
        <!-- Buy / Rent Mode Pills -->
        <div class="inline-flex items-center bg-canvas border border-hairline p-0.5 rounded-[6px] self-start" role="group" aria-label="Listing Mode">
          <button
            type="button"
            data-mode-pill="ALL"
            class="mode-pill h-7 px-3 rounded-[4px] text-xs font-semibold bg-primary text-white transition-colors"
          >
            All Modes
          </button>
          <button
            type="button"
            data-mode-pill="BUY"
            class="mode-pill h-7 px-3 rounded-[4px] text-xs font-medium text-muted hover:text-primary transition-colors"
          >
            Buy
          </button>
          <button
            type="button"
            data-mode-pill="RENT"
            class="mode-pill h-7 px-3 rounded-[4px] text-xs font-medium text-muted hover:text-primary transition-colors"
          >
            Rent
          </button>
        </div>

        <!-- Status, Availability, Category, Advisor & Sort Filters -->
        <div class="flex flex-wrap items-center gap-2">
          <select
            id="approvalFilterSelect"
            aria-label="Filter by approval status"
            class="h-8 px-2.5 bg-canvas border border-hairline focus:border-primary rounded-[5px] text-xs font-medium text-primary focus:outline-none"
          >
            <option value="ALL">Status: All</option>
            <option value="PENDING_APPROVAL">Pending Approval</option>
            <option value="APPROVED">Approved</option>
            <option value="REJECTED">Rejected</option>
          </select>

          <select
            id="availabilityFilterSelect"
            aria-label="Filter by availability"
            class="h-8 px-2.5 bg-canvas border border-hairline focus:border-primary rounded-[5px] text-xs font-medium text-primary focus:outline-none"
          >
            <option value="ALL">Availability: All</option>
            <option value="AVAILABLE">Available</option>
            <option value="RESERVED">Reserved</option>
            <option value="SOLD">Sold</option>
          </select>

          <select
            id="categoryFilterSelect"
            aria-label="Filter by category"
            class="h-8 px-2.5 bg-canvas border border-hairline focus:border-primary rounded-[5px] text-xs font-medium text-primary focus:outline-none"
          >
            <option value="ALL">Category: All</option>
            <option value="Architectural Villa">Architectural Villa</option>
            <option value="Urban Penthouse">Urban Penthouse</option>
            <option value="Pavilion & Estate">Pavilion &amp; Estate</option>
            <option value="Waterfront">Waterfront</option>
            <option value="Coastal">Coastal</option>
            <option value="Alpine">Alpine</option>
          </select>

          <select
            id="advisorFilterSelect"
            aria-label="Filter by assigned advisor"
            class="h-8 px-2.5 bg-canvas border border-hairline focus:border-primary rounded-[5px] text-xs font-medium text-primary focus:outline-none"
          >
            <option value="ALL">Advisor: All</option>
            <option value="UNASSIGNED">Unassigned Only</option>
            <option value="Camille Laurent">Camille Laurent</option>
            <option value="Kenji Takahashi">Kenji Takahashi</option>
            <option value="Henrik Lindholm">Henrik Lindholm</option>
            <option value="Elena Rostova">Elena Rostova</option>
            <option value="Marcus Sterling">Marcus Sterling</option>
            <option value="Alexander von Hohenzollern-Sigmaringen">Alexander von Hohenzollern-Sigmaringen</option>
          </select>

          <select
            id="sortSelect"
            aria-label="Sort property ledger"
            class="h-8 px-2.5 bg-canvas border border-hairline focus:border-primary rounded-[5px] text-xs font-medium text-primary focus:outline-none"
          >
            <option value="UPDATED_DESC">Sort: Recent</option>
            <option value="PRICE_DESC">Price: High → Low</option>
            <option value="PRICE_ASC">Price: Low → High</option>
            <option value="AREA_DESC">Area: Largest</option>
            <option value="TITLE_ASC">Title: A → Z</option>
          </select>
        </div>
      </div>

      <!-- Contextual Bulk Selection Bar (Visible when >= 1 row selected) -->
      <div
        id="bulkSelectionBar"
        class="hidden px-4 py-2.5 bg-primary text-white rounded-b-[6px] flex flex-wrap items-center justify-between gap-3"
      >
        <div class="flex items-center gap-2.5 text-xs">
          <span id="bulkSelectedCount" class="font-semibold text-amber-300">0 selected</span>
          <span class="text-slate-600">|</span>
          <span class="text-slate-300 hidden sm:inline">Super Admin bulk actions:</span>
        </div>

        <div class="flex flex-wrap items-center gap-2 text-xs">
          <button
            type="button"
            id="bulkApproveBtn"
            class="h-8 px-3 rounded-[5px] bg-emerald-600 hover:bg-emerald-500 text-white font-semibold transition-colors"
          >
            Approve
          </button>

          <button
            type="button"
            id="bulkOpenAssignModalBtn"
            class="h-8 px-3 rounded-[5px] bg-[#B49155] hover:bg-[#9E7E46] text-white font-semibold transition-colors"
          >
            Assign Agent
          </button>

          <button
            type="button"
            id="bulkMarkReservedBtn"
            class="h-8 px-3 rounded-[5px] bg-purple-600 hover:bg-purple-500 text-white font-semibold transition-colors"
          >
            Mark Reserved
          </button>

          <button
            type="button"
            id="bulkExportCsvBtn"
            class="h-8 px-3 rounded-[5px] bg-secondary hover:bg-slate-700 border border-slate-600 text-white font-medium transition-colors"
          >
            Export CSV
          </button>

          <button
            type="button"
            id="bulkDeleteBtn"
            class="h-8 px-3 rounded-[5px] bg-rose-600 hover:bg-rose-500 text-white font-semibold transition-colors"
          >
            Delete
          </button>

          <button
            type="button"
            id="bulkClearSelectionBtn"
            class="h-8 px-2.5 rounded-[5px] text-slate-300 hover:text-white font-medium transition-colors"
          >
            Clear
          </button>
        </div>
      </div>
    </section>

    <!-- =====================================================================
         5. TABULAR PROPERTY LEDGER & PAGINATION FOOTER
    ====================================================================== -->
    <section aria-label="Property Ledger Table" class="bg-surface border border-hairline rounded-[6px] overflow-hidden">
      <div class="overflow-x-auto saas-scroll">
        <table class="w-full border-collapse text-left">
          <thead>
            <tr class="border-b border-hairline bg-canvas/80 text-[11px] font-semibold uppercase tracking-[0.06em] text-muted">
              <th class="py-2.5 pl-4 pr-2 w-10">
                <input
                  id="selectAllPageCheckbox"
                  type="checkbox"
                  aria-label="Select all properties on current page"
                  class="w-3.5 h-3.5 rounded-[3px] border-slate-300 text-primary focus:ring-0 cursor-pointer"
                />
              </th>
              <th class="py-2.5 px-3 min-w-[245px]">Property</th>
              <th class="py-2.5 px-3 min-w-[185px]">Location &amp; Architect</th>
              <th class="py-2.5 px-3 whitespace-nowrap">Categories</th>
              <th class="py-2.5 px-3 whitespace-nowrap">Approval</th>
              <th class="py-2.5 px-3 whitespace-nowrap">Availability</th>
              <th class="py-2.5 px-3 whitespace-nowrap">Agent</th>
              <th class="py-2.5 px-3 text-right whitespace-nowrap">Price</th>
              <th class="py-2.5 pl-3 pr-4 text-right whitespace-nowrap w-40">Actions</th>
            </tr>
          </thead>
          <tbody id="propertyTableBody" class="divide-y divide-hairline text-xs text-primary">
            <!-- Populated by JavaScript -->
          </tbody>
        </table>
      </div>

      <!-- Pagination Footer -->
      <div class="px-4 py-3 border-t border-hairline bg-canvas/50 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs text-muted">
        <div id="paginationRangeText">Showing 0–0 of 0</div>
        <div class="flex items-center gap-2">
          <button
            type="button"
            id="prevPageBtn"
            class="h-8 px-3 rounded-[5px] border border-hairline bg-surface hover:border-primary text-primary font-medium disabled:opacity-40 disabled:pointer-events-none transition-colors"
          >
            ← Prev
          </button>
          <span id="pageNumberText" class="px-2 font-medium text-primary">Page 1 of 1</span>
          <button
            type="button"
            id="nextPageBtn"
            class="h-8 px-3 rounded-[5px] border border-hairline bg-surface hover:border-primary text-primary font-medium disabled:opacity-40 disabled:pointer-events-none transition-colors"
          >
            Next →
          </button>
        </div>
      </div>
    </section>
  </main>

  <!-- =====================================================================
       6. SLIDE-OVER PROPERTY REVIEW & ASSIGNMENT DRAWER
  ====================================================================== -->
  <div
    id="drawerBackdrop"
    class="fixed inset-0 z-40 hidden bg-primary/40 backdrop-blur-[1px]"
    aria-hidden="true"
  ></div>

  <aside
    id="propertyDrawer"
    aria-label="Property Review and Assignment Drawer"
    class="fixed top-0 right-0 bottom-0 z-50 w-full max-w-xl bg-surface border-l border-hairline translate-x-full transition-transform duration-200 ease-out flex flex-col"
  >
    <div class="px-5 py-4 border-b border-hairline flex items-start justify-between gap-3 shrink-0">
      <div class="min-w-0">
        <div class="flex items-center gap-2">
          <span id="drawerCode" class="text-xs font-semibold text-accent">EL-000</span>
          <span id="drawerModeBadge" class="text-[10px] font-semibold uppercase px-1.5 py-0.5 rounded bg-canvas border border-hairline text-secondary">
            BUY
          </span>
        </div>
        <h2 id="drawerTitle" class="font-display text-lg font-semibold tracking-[-0.015em] text-primary truncate mt-0.5">
          Property Review
        </h2>
        <p id="drawerSubtitle" class="text-xs text-muted truncate"></p>
      </div>

      <div class="flex items-center gap-2 shrink-0">
        <button
          type="button"
          id="drawerEditDetailsBtn"
          class="h-8 px-3 rounded-[5px] border border-hairline hover:border-[#B49155] bg-canvas text-xs font-semibold text-primary hover:text-[#8F6E34] transition-colors"
        >
          Edit Details
        </button>
        <button
          type="button"
          id="closeDrawerBtn"
          aria-label="Close drawer"
          class="h-8 w-8 rounded-[5px] border border-hairline text-muted hover:text-primary hover:border-primary flex items-center justify-center transition-colors"
        >
          ✕
        </button>
      </div>
    </div>

    <div id="drawerBody" class="flex-1 overflow-y-auto saas-scroll p-5 space-y-5">
      <!-- Populated dynamically -->
    </div>
  </aside>

  <!-- =====================================================================
       7. CREATE / EDIT PROPERTY MODAL
  ====================================================================== -->
  <div
    id="propertyFormModalBackdrop"
    class="fixed inset-0 z-50 hidden bg-primary/50 backdrop-blur-[1px] flex items-center justify-center p-4"
    role="dialog"
    aria-modal="true"
    aria-labelledby="propertyFormModalTitle"
  >
    <div class="bg-surface border border-hairline rounded-[6px] w-full max-w-2xl max-h-[92vh] flex flex-col overflow-hidden">
      <div class="px-5 py-4 border-b border-hairline flex items-center justify-between gap-4 shrink-0">
        <div>
          <span id="propertyFormEyebrow" class="text-[10px] font-semibold uppercase tracking-[0.1em] text-accent block">
            Property Record
          </span>
          <h2 id="propertyFormModalTitle" class="font-display text-lg font-semibold tracking-[-0.015em] text-primary">
            New Property
          </h2>
        </div>
        <button
          type="button"
          id="closePropertyFormModalBtn"
          aria-label="Close property modal"
          class="h-8 w-8 rounded-[5px] border border-hairline text-muted hover:text-primary hover:border-primary flex items-center justify-center transition-colors"
        >
          ✕
        </button>
      </div>

      <form id="propertyForm" class="flex-1 overflow-y-auto saas-scroll p-5 space-y-4 text-xs">
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3.5">
          <div class="sm:col-span-2">
            <label for="pfTitle" class="block font-medium text-primary mb-1">Title *</label>
            <input id="pfTitle" name="title" type="text" required placeholder="Villa Aurelia" class="w-full h-9 px-3 bg-canvas border border-hairline focus:border-primary rounded-[5px] text-primary focus:outline-none" />
          </div>
          <div>
            <label for="pfCode" class="block font-medium text-primary mb-1">Property Code</label>
            <input id="pfCode" name="code" type="text" readonly class="w-full h-9 px-3 bg-slate-100 border border-hairline rounded-[5px] text-muted font-semibold cursor-not-allowed focus:outline-none" />
          </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
          <div>
            <label for="pfLocation" class="block font-medium text-primary mb-1">Location / Address *</label>
            <input id="pfLocation" name="location" type="text" required placeholder="Via Panoramica 18, Lake Como" class="w-full h-9 px-3 bg-canvas border border-hairline focus:border-primary rounded-[5px] text-primary focus:outline-none" />
          </div>
          <div>
            <label for="pfArchitect" class="block font-medium text-primary mb-1">Architect *</label>
            <input id="pfArchitect" name="architect" type="text" required placeholder="Studio Moreau" class="w-full h-9 px-3 bg-canvas border border-hairline focus:border-primary rounded-[5px] text-primary focus:outline-none" />
          </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3.5">
          <div>
            <label for="pfListingMode" class="block font-medium text-primary mb-1">Mode *</label>
            <select id="pfListingMode" name="listingMode" class="w-full h-9 px-2.5 bg-canvas border border-hairline focus:border-primary rounded-[5px] text-primary focus:outline-none">
              <option value="BUY">Buy</option>
              <option value="RENT">Rent</option>
            </select>
          </div>
          <div>
            <label id="pfPriceLabel" for="pfPriceUsd" class="block font-medium text-primary mb-1">Price (USD) *</label>
            <input id="pfPriceUsd" name="priceUsd" type="number" min="1000" step="500" required placeholder="8500000" class="w-full h-9 px-3 bg-canvas border border-hairline focus:border-primary rounded-[5px] text-primary focus:outline-none" />
          </div>
          <div>
            <label for="pfCategories" class="block font-medium text-primary mb-1">Categories (comma-separated)</label>
            <input id="pfCategories" name="categories" type="text" placeholder="Architectural Villa, Waterfront" class="w-full h-9 px-3 bg-canvas border border-hairline focus:border-primary rounded-[5px] text-primary focus:outline-none" />
          </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3.5">
          <div>
            <label for="pfAreaSqm" class="block font-medium text-primary mb-1">Area (m²) *</label>
            <input id="pfAreaSqm" name="areaSqm" type="number" min="20" required placeholder="640" class="w-full h-9 px-3 bg-canvas border border-hairline focus:border-primary rounded-[5px] text-primary focus:outline-none" />
          </div>
          <div>
            <label for="pfBeds" class="block font-medium text-primary mb-1">Bedrooms *</label>
            <input id="pfBeds" name="beds" type="number" min="1" max="30" required placeholder="5" class="w-full h-9 px-3 bg-canvas border border-hairline focus:border-primary rounded-[5px] text-primary focus:outline-none" />
          </div>
          <div>
            <label for="pfBaths" class="block font-medium text-primary mb-1">Bathrooms *</label>
            <input id="pfBaths" name="baths" type="number" min="1" max="30" step="0.5" required placeholder="5.5" class="w-full h-9 px-3 bg-canvas border border-hairline focus:border-primary rounded-[5px] text-primary focus:outline-none" />
          </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3.5">
          <div>
            <label for="pfApproval" class="block font-medium text-primary mb-1">Approval Status</label>
            <select id="pfApproval" name="approvalStatus" class="w-full h-9 px-2.5 bg-canvas border border-hairline focus:border-primary rounded-[5px] text-primary focus:outline-none">
              <option value="PENDING_APPROVAL">Pending Approval</option>
              <option value="APPROVED">Approved</option>
              <option value="REJECTED">Rejected</option>
            </select>
          </div>
          <div>
            <label for="pfAvailability" class="block font-medium text-primary mb-1">Availability</label>
            <select id="pfAvailability" name="availabilityStatus" class="w-full h-9 px-2.5 bg-canvas border border-hairline focus:border-primary rounded-[5px] text-primary focus:outline-none">
              <option value="AVAILABLE">Available</option>
              <option value="RESERVED">Reserved</option>
              <option value="SOLD">Sold</option>
            </select>
          </div>
          <div>
            <label for="pfSpecialist" class="block font-medium text-primary mb-1">Assigned Agent</label>
            <select id="pfSpecialist" name="specialist" class="w-full h-9 px-2.5 bg-canvas border border-hairline focus:border-primary rounded-[5px] text-primary focus:outline-none">
              <option value="">Unassigned</option>
              <option value="Camille Laurent">Camille Laurent</option>
              <option value="Kenji Takahashi">Kenji Takahashi</option>
              <option value="Henrik Lindholm">Henrik Lindholm</option>
              <option value="Elena Rostova">Elena Rostova</option>
              <option value="Marcus Sterling">Marcus Sterling</option>
              <option value="Alexander von Hohenzollern-Sigmaringen">Alexander von Hohenzollern-Sigmaringen</option>
            </select>
          </div>
        </div>

        <div>
          <label for="pfThumbnail" class="block font-medium text-primary mb-1">Thumbnail Image URL</label>
          <input id="pfThumbnail" name="thumbnail" type="url" placeholder="https://images.unsplash.com/..." class="w-full h-9 px-3 bg-canvas border border-hairline focus:border-primary rounded-[5px] text-primary focus:outline-none" />
        </div>

        <div>
          <label for="pfNotes" class="block font-medium text-primary mb-1">Architectural &amp; Review Notes</label>
          <textarea id="pfNotes" name="notes" rows="2" placeholder="Materials, spatial notes, or review observations..." class="w-full p-2.5 bg-canvas border border-hairline focus:border-primary rounded-[5px] text-primary focus:outline-none"></textarea>
        </div>

        <div class="pt-3 border-t border-hairline flex items-center justify-end gap-2.5">
          <button
            type="button"
            id="cancelPropertyFormBtn"
            class="h-9 px-3.5 rounded-[5px] border border-hairline hover:border-primary text-xs font-medium text-secondary hover:text-primary transition-colors"
          >
            Cancel
          </button>
          <button
            type="submit"
            id="submitPropertyFormBtn"
            class="h-9 px-4 rounded-[5px] bg-primary hover:bg-secondary text-white text-xs font-semibold transition-colors"
          >
            Save Property
          </button>
        </div>
      </form>
    </div>
  </div>

  <!-- =====================================================================
       8. BULK ASSIGN AGENT MODAL
  ====================================================================== -->
  <div
    id="bulkAssignModalBackdrop"
    class="fixed inset-0 z-50 hidden bg-primary/50 backdrop-blur-[1px] flex items-center justify-center p-4"
    role="dialog"
    aria-modal="true"
    aria-labelledby="bulkAssignModalTitle"
  >
    <div class="bg-surface border border-hairline rounded-[6px] w-full max-w-md overflow-hidden">
      <div class="px-5 py-4 border-b border-hairline flex items-center justify-between">
        <div>
          <span class="text-[10px] font-semibold uppercase tracking-[0.1em] text-accent block">Bulk Assignment</span>
          <h2 id="bulkAssignModalTitle" class="font-display text-base font-semibold text-primary">
            Assign Agent to Selected Properties
          </h2>
        </div>
        <button
          type="button"
          id="closeBulkAssignModalBtn"
          aria-label="Close bulk assign modal"
          class="h-8 w-8 rounded-[5px] border border-hairline text-muted hover:text-primary flex items-center justify-center"
        >
          ✕
        </button>
      </div>

      <form id="bulkAssignForm" class="p-5 space-y-4 text-xs">
        <p id="bulkAssignSummaryText" class="text-muted">
          Select an agent to assign to the chosen property records.
        </p>

        <div>
          <label for="bulkAssignModalSelect" class="block font-medium text-primary mb-1">Agent / Advisor</label>
          <select id="bulkAssignModalSelect" class="w-full h-9 px-2.5 bg-canvas border border-hairline focus:border-primary rounded-[5px] text-primary focus:outline-none">
            <option value="Camille Laurent">Camille Laurent</option>
            <option value="Kenji Takahashi">Kenji Takahashi</option>
            <option value="Henrik Lindholm">Henrik Lindholm</option>
            <option value="Elena Rostova">Elena Rostova</option>
            <option value="Marcus Sterling">Marcus Sterling</option>
            <option value="Alexander von Hohenzollern-Sigmaringen">Alexander von Hohenzollern-Sigmaringen</option>
            <option value="">Unassigned</option>
          </select>
        </div>

        <div class="pt-3 border-t border-hairline flex items-center justify-end gap-2">
          <button
            type="button"
            id="cancelBulkAssignBtn"
            class="h-9 px-3.5 rounded-[5px] border border-hairline hover:border-primary text-xs font-medium text-secondary"
          >
            Cancel
          </button>
          <button
            type="submit"
            class="h-9 px-4 rounded-[5px] bg-primary hover:bg-secondary text-white text-xs font-semibold"
          >
            Confirm Assignment
          </button>
        </div>
      </form>
    </div>
  </div>

  <!-- =====================================================================
       9. TOAST NOTIFICATION CONTAINER
  ====================================================================== -->
  <div
    id="toastContainer"
    aria-live="polite"
    class="fixed bottom-4 right-4 z-[60] flex flex-col gap-2 max-w-sm w-full pointer-events-none px-4 sm:px-0"
  ></div>

  <!-- =====================================================================
       10. APPLICATION JAVASCRIPT (SUPER ADMIN WORKSPACE)
  ====================================================================== -->
  <script>
    (function () {
      'use strict';

      const PAGE_SIZE = 6;
      const DEFAULT_THUMB =
        'https://images.unsplash.com/photo-1600585154340-be6161a56a0c?auto=format&fit=crop&w=400&q=75';

      const SEED_PROPERTIES = [
        {
          idCode: 'EL-104',
          title: 'Villa Solis',
          location: 'Cap d’Antibes, Côte d’Azur',
          architect: 'Atelier Moreau',
          listingMode: 'BUY',
          category: 'Architectural Villa',
          categories: ['Architectural Villa', 'Waterfront', 'Coastal'],
          priceUsd: 14800000,
          areaSqm: 840,
          beds: 5,
          baths: 6,
          approvalStatus: 'APPROVED',
          availabilityStatus: 'AVAILABLE',
          specialist: 'Camille Laurent',
          thumbnail: 'https://images.unsplash.com/photo-1600585154340-be6161a56a0c?auto=format&fit=crop&w=400&q=75',
          updatedAt: '2026-12-03T16:40:00Z',
          rejectionReason: '',
          notes: 'Cantilevered Midi limestone slabs, patinated bronze louvers, and 22m lap terrace.',
          activity: [
            { text: 'Approved for live publication after architectural review.', by: 'Super Admin', time: '2d ago' },
            { text: 'Assigned agent Camille Laurent.', by: 'Super Admin', time: '3d ago' },
          ],
        },
        {
          idCode: 'EL-402',
          title: 'The Cedar & Basalt Pavilion',
          location: 'Ogoto Ridge, Kyoto / Lake Biwa',
          architect: 'Kuroda & Partners',
          listingMode: 'BUY',
          category: 'Pavilion & Estate',
          categories: ['Pavilion & Estate', 'Waterfront', 'Minimalist'],
          priceUsd: 6450000,
          areaSqm: 615,
          beds: 4,
          baths: 4.5,
          approvalStatus: 'PENDING_APPROVAL',
          availabilityStatus: 'AVAILABLE',
          specialist: 'Kenji Takahashi',
          thumbnail: 'https://images.unsplash.com/photo-1600607687939-ce8a6c25118c?auto=format&fit=crop&w=400&q=75',
          updatedAt: '2026-12-04T08:15:00Z',
          rejectionReason: '',
          notes: 'Charred cedar screens, honed volcanic basalt floors, and central water court.',
          activity: [
            { text: 'Submitted for Super Admin approval review.', by: 'Super Admin', time: '5h ago' },
          ],
        },
        {
          idCode: 'EL-518',
          title: 'Crosby Cast-Iron Penthouse',
          location: '142 Crosby St, Tribeca, New York',
          architect: 'Studio Halcyon NYC',
          listingMode: 'RENT',
          category: 'Urban Penthouse',
          categories: ['Urban Penthouse', 'Loft', 'Terrace'],
          priceUsd: 28500,
          areaSqm: 390,
          beds: 3,
          baths: 3.5,
          approvalStatus: 'APPROVED',
          availabilityStatus: 'RESERVED',
          specialist: 'Marcus Sterling',
          thumbnail: 'https://images.unsplash.com/photo-1600566753376-12c8ab7fb75b?auto=format&fit=crop&w=400&q=75',
          updatedAt: '2026-12-04T06:50:00Z',
          rejectionReason: '',
          notes: 'Full-floor cast-iron loft with smoked oak millwork and planted roof deck.',
          activity: [
            { text: 'Availability set to Reserved pending lease execution.', by: 'Super Admin', time: '7h ago' },
          ],
        },
        {
          idCode: 'EL-612',
          title: 'Casa do Marinho',
          location: 'Herdade da Comporta Dunes, Portugal',
          architect: 'Costa & Ferreira Arquitectos',
          listingMode: 'BUY',
          category: 'Coastal',
          categories: ['Coastal', 'Architectural Villa', 'Solar'],
          priceUsd: 5200000,
          areaSqm: 470,
          beds: 4,
          baths: 4,
          approvalStatus: 'PENDING_APPROVAL',
          availabilityStatus: 'AVAILABLE',
          specialist: '',
          thumbnail: 'https://images.unsplash.com/photo-1512917774080-9991f1c4c750?auto=format&fit=crop&w=400&q=75',
          updatedAt: '2026-12-03T21:10:00Z',
          rejectionReason: '',
          notes: 'Lime plaster volumes and maritime pine shutters set in coastal pine forest.',
          activity: [
            { text: 'Queued for approval and agent assignment.', by: 'Super Admin', time: '18h ago' },
          ],
        },
        {
          idCode: 'EL-709',
          title: 'Palazzo Brera Residence',
          location: 'Via Solferino 24, Brera, Milan',
          architect: 'Bianchi Architettura',
          listingMode: 'RENT',
          category: 'Urban Penthouse',
          categories: ['Urban Penthouse', 'Heritage'],
          priceUsd: 16200,
          areaSqm: 285,
          beds: 3,
          baths: 3,
          approvalStatus: 'APPROVED',
          availabilityStatus: 'AVAILABLE',
          specialist: 'Elena Rostova',
          thumbnail: 'https://images.unsplash.com/photo-1600210492486-724fe5c67fb0?auto=format&fit=crop&w=400&q=75',
          updatedAt: '2026-12-02T14:20:00Z',
          rejectionReason: '',
          notes: 'Restored noble-floor residence with Ceppo di Gré stone and 4.2m ceilings.',
          activity: [
            { text: 'Approved for lease portfolio.', by: 'Super Admin', time: '2d ago' },
          ],
        },
        {
          idCode: 'EL-821',
          title: 'Engadin Gneiss House',
          location: 'Via Maistra 61, Zuoz, Engadin',
          architect: 'Alexander von Hohenzollern-Sigmaringen',
          listingMode: 'BUY',
          category: 'Alpine',
          categories: ['Alpine', 'Pavilion & Estate', 'Stone'],
          priceUsd: 11200000,
          areaSqm: 540,
          beds: 5,
          baths: 5,
          approvalStatus: 'APPROVED',
          availabilityStatus: 'AVAILABLE',
          specialist: 'Alexander von Hohenzollern-Sigmaringen',
          thumbnail: 'https://images.unsplash.com/photo-1600596542815-ffad4c1539a9?auto=format&fit=crop&w=400&q=75',
          updatedAt: '2026-12-01T11:05:00Z',
          rejectionReason: '',
          notes: 'Quarried alpine gneiss walls, untreated larch joinery, and thermal spa wing.',
          activity: [
            { text: 'Approved and verified.', by: 'Super Admin', time: '3d ago' },
          ],
        },
        {
          idCode: 'EL-904',
          title: 'Minato Timber Courtyard House',
          location: 'Minami-Aoyama 5-Chome, Minato, Tokyo',
          architect: 'Sato Spatial Practice',
          listingMode: 'RENT',
          category: 'Pavilion & Estate',
          categories: ['Pavilion & Estate', 'Courtyard'],
          priceUsd: 22400,
          areaSqm: 360,
          beds: 3,
          baths: 3.5,
          approvalStatus: 'REJECTED',
          availabilityStatus: 'AVAILABLE',
          specialist: '',
          thumbnail: 'https://images.unsplash.com/photo-1600585154526-990dced4db0d?auto=format&fit=crop&w=400&q=75',
          updatedAt: '2026-11-30T17:45:00Z',
          rejectionReason: 'Missing certified acoustic floor rating and updated floorplan elevation.',
          notes: 'Hinoki cypress louvers with moss courtyard and granite bath.',
          activity: [
            { text: 'Marked Rejected: missing acoustic certificate.', by: 'Super Admin', time: '4d ago' },
          ],
        },
        {
          idCode: 'EL-948',
          title: 'Serra de Tramuntana Villa',
          location: 'Camí de Son Galceran, Deià, Mallorca',
          architect: 'Estudi Balear d’Arquitectura',
          listingMode: 'BUY',
          category: 'Coastal',
          categories: ['Coastal', 'Waterfront', 'Architectural Villa', 'Estate'],
          priceUsd: 9450000,
          areaSqm: 690,
          beds: 5,
          baths: 5.5,
          approvalStatus: 'APPROVED',
          availabilityStatus: 'SOLD',
          specialist: 'Henrik Lindholm',
          thumbnail: 'https://images.unsplash.com/photo-1600047509807-ba8f99d2cdde?auto=format&fit=crop&w=400&q=75',
          updatedAt: '2026-11-28T09:30:00Z',
          rejectionReason: '',
          notes: 'Mares sandstone walls, olive terraces, and Mediterranean sea outlook.',
          activity: [
            { text: 'Availability set to Sold following closing.', by: 'Super Admin', time: '6d ago' },
          ],
        },
      ];

      function parseUrlState() {
        const params = new URLSearchParams(window.location.search);
        const validViews = ['PROPERTIES', 'SUBMISSIONS_QUEUE', 'AGENT_ASSIGNMENTS'];
        const rawView = (params.get('view') || 'PROPERTIES').toUpperCase();
        const view = validViews.includes(rawView) ? rawView : 'PROPERTIES';

        const validModes = ['ALL', 'BUY', 'RENT'];
        const rawMode = (params.get('mode') || 'ALL').toUpperCase();
        const mode = validModes.includes(rawMode) ? rawMode : 'ALL';

        const validApprovals = ['ALL', 'PENDING_APPROVAL', 'APPROVED', 'REJECTED'];
        const rawApproval = (params.get('approval') || 'ALL').toUpperCase();
        const approval = validApprovals.includes(rawApproval) ? rawApproval : 'ALL';

        const validAvailabilities = ['ALL', 'AVAILABLE', 'RESERVED', 'SOLD'];
        const rawAvail = (params.get('availability') || 'ALL').toUpperCase();
        const availability = validAvailabilities.includes(rawAvail) ? rawAvail : 'ALL';

        const category = params.get('category') || 'ALL';
        const advisor = params.get('advisor') || 'ALL';
        const q = params.get('q') || '';

        const validSorts = ['UPDATED_DESC', 'PRICE_DESC', 'PRICE_ASC', 'AREA_DESC', 'TITLE_ASC'];
        const rawSort = (params.get('sort') || 'UPDATED_DESC').toUpperCase();
        const sort = validSorts.includes(rawSort) ? rawSort : 'UPDATED_DESC';

        const parsedPage = parseInt(params.get('page') || '1', 10);
        const page = Number.isFinite(parsedPage) && parsedPage > 0 ? parsedPage : 1;

        return { view, mode, approval, availability, category, advisor, q, sort, page };
      }

      const initialUrl = parseUrlState();

      const state = {
        role: 'SUPER_ADMIN',
        properties: JSON.parse(JSON.stringify(SEED_PROPERTIES)),
        view: initialUrl.view,
        mode: initialUrl.mode,
        approval: initialUrl.approval,
        availability: initialUrl.availability,
        category: initialUrl.category,
        advisor: initialUrl.advisor,
        q: initialUrl.q,
        sort: initialUrl.sort,
        page: initialUrl.page,
        selectedIds: new Set(),
        activeDrawerId: null,
        formModalMode: 'CREATE',
        editingIdCode: null,
      };

      // DOM References
      const viewEyebrowTag = document.getElementById('viewEyebrowTag');
      const mainViewTitle = document.getElementById('mainViewTitle');
      const resultCountSummary = document.getElementById('resultCountSummary');
      const resetFiltersBtn = document.getElementById('resetFiltersBtn');

      const globalSearchInput = document.getElementById('globalSearchInput');
      const mobileSearchInput = document.getElementById('mobileSearchInput');
      const clearSearchBtn = document.getElementById('clearSearchBtn');
      const exportCsvBtn = document.getElementById('exportCsvBtn');
      const openNewPropertyBtn = document.getElementById('openNewPropertyBtn');

      const kpiTotalPortfolio = document.getElementById('kpiTotalPortfolio');
      const kpiTotalValue = document.getElementById('kpiTotalValue');
      const kpiPendingApproval = document.getElementById('kpiPendingApproval');
      const kpiApproved = document.getElementById('kpiApproved');
      const kpiReserved = document.getElementById('kpiReserved');
      const kpiUnassigned = document.getElementById('kpiUnassigned');

      const modePills = document.querySelectorAll('[data-mode-pill]');
      const approvalFilterSelect = document.getElementById('approvalFilterSelect');
      const availabilityFilterSelect = document.getElementById('availabilityFilterSelect');
      const categoryFilterSelect = document.getElementById('categoryFilterSelect');
      const advisorFilterSelect = document.getElementById('advisorFilterSelect');
      const sortSelect = document.getElementById('sortSelect');

      const bulkSelectionBar = document.getElementById('bulkSelectionBar');
      const bulkSelectedCount = document.getElementById('bulkSelectedCount');
      const bulkApproveBtn = document.getElementById('bulkApproveBtn');
      const bulkOpenAssignModalBtn = document.getElementById('bulkOpenAssignModalBtn');
      const bulkMarkReservedBtn = document.getElementById('bulkMarkReservedBtn');
      const bulkExportCsvBtn = document.getElementById('bulkExportCsvBtn');
      const bulkDeleteBtn = document.getElementById('bulkDeleteBtn');
      const bulkClearSelectionBtn = document.getElementById('bulkClearSelectionBtn');

      const selectAllPageCheckbox = document.getElementById('selectAllPageCheckbox');
      const propertyTableBody = document.getElementById('propertyTableBody');
      const paginationRangeText = document.getElementById('paginationRangeText');
      const pageNumberText = document.getElementById('pageNumberText');
      const prevPageBtn = document.getElementById('prevPageBtn');
      const nextPageBtn = document.getElementById('nextPageBtn');

      const drawerBackdrop = document.getElementById('drawerBackdrop');
      const propertyDrawer = document.getElementById('propertyDrawer');
      const closeDrawerBtn = document.getElementById('closeDrawerBtn');
      const drawerEditDetailsBtn = document.getElementById('drawerEditDetailsBtn');
      const drawerCode = document.getElementById('drawerCode');
      const drawerModeBadge = document.getElementById('drawerModeBadge');
      const drawerTitle = document.getElementById('drawerTitle');
      const drawerSubtitle = document.getElementById('drawerSubtitle');
      const drawerBody = document.getElementById('drawerBody');

      const propertyFormModalBackdrop = document.getElementById('propertyFormModalBackdrop');
      const propertyFormEyebrow = document.getElementById('propertyFormEyebrow');
      const propertyFormModalTitle = document.getElementById('propertyFormModalTitle');
      const closePropertyFormModalBtn = document.getElementById('closePropertyFormModalBtn');
      const cancelPropertyFormBtn = document.getElementById('cancelPropertyFormBtn');
      const propertyForm = document.getElementById('propertyForm');
      const submitPropertyFormBtn = document.getElementById('submitPropertyFormBtn');
      const pfListingMode = document.getElementById('pfListingMode');
      const pfPriceLabel = document.getElementById('pfPriceLabel');

      const bulkAssignModalBackdrop = document.getElementById('bulkAssignModalBackdrop');
      const closeBulkAssignModalBtn = document.getElementById('closeBulkAssignModalBtn');
      const cancelBulkAssignBtn = document.getElementById('cancelBulkAssignBtn');
      const bulkAssignForm = document.getElementById('bulkAssignForm');
      const bulkAssignSummaryText = document.getElementById('bulkAssignSummaryText');
      const bulkAssignModalSelect = document.getElementById('bulkAssignModalSelect');

      const toastContainer = document.getElementById('toastContainer');

      // -----------------------------------------------------------------------
      // Formatting & Utility Helpers
      // -----------------------------------------------------------------------
      function escapeHtml(val) {
        return String(val ?? '')
          .replace(/&/g, '&amp;')
          .replace(/</g, '&lt;')
          .replace(/>/g, '&gt;')
          .replace(/"/g, '&quot;')
          .replace(/'/g, '&#39;');
      }

      function formatUsd(num) {
        const n = Number(num) || 0;
        return '$' + n.toLocaleString('en-US', { maximumFractionDigits: 0 });
      }

      function formatCompact(num) {
        const n = Number(num) || 0;
        if (n >= 1000000) return '$' + (n / 1000000).toFixed(1).replace(/\.0$/, '') + 'M';
        if (n >= 1000) return '$' + Math.round(n / 1000) + 'K';
        return '$' + n;
      }

      function formatPrice(prop) {
        const base = formatUsd(prop.priceUsd);
        return prop.listingMode === 'RENT' ? `${base} / mo` : base;
      }

      function getInitials(name) {
        if (!name) return '--';
        const parts = String(name).trim().split(/\s+/);
        if (parts.length === 1) return parts[0].slice(0, 2).toUpperCase();
        return (parts[0][0] + parts[parts.length - 1][0]).toUpperCase();
      }

      function logAudit(prop, text) {
        if (!prop) return;
        prop.activity = prop.activity || [];
        prop.activity.unshift({
          text,
          by: 'Super Admin',
          time: 'Just now',
        });
        prop.updatedAt = new Date().toISOString();
      }

      function syncUrlState() {
        try {
          const url = new URL(window.location.href);
          const p = url.searchParams;
          if (state.view !== 'PROPERTIES') p.set('view', state.view);
          else p.delete('view');

          if (state.mode !== 'ALL') p.set('mode', state.mode);
          else p.delete('mode');

          if (state.approval !== 'ALL') p.set('approval', state.approval);
          else p.delete('approval');

          if (state.availability !== 'ALL') p.set('availability', state.availability);
          else p.delete('availability');

          if (state.category !== 'ALL') p.set('category', state.category);
          else p.delete('category');

          if (state.advisor !== 'ALL') p.set('advisor', state.advisor);
          else p.delete('advisor');

          if (state.q.trim()) p.set('q', state.q.trim());
          else p.delete('q');

          if (state.sort !== 'UPDATED_DESC') p.set('sort', state.sort);
          else p.delete('sort');

          if (state.page > 1) p.set('page', String(state.page));
          else p.delete('page');

          const queryStr = p.toString();
          window.history.replaceState({}, '', url.pathname + (queryStr ? `?${queryStr}` : '') + url.hash);
        } catch (err) {
          // Ignore restricted history API contexts
        }
      }

      function showToast(message, tone = 'info') {
        if (!toastContainer) return;
        const borderTone = {
          success: 'border-emerald-600/40',
          warn: 'border-amber-600/40',
          error: 'border-rose-600/40',
          info: 'border-hairline',
        };
        const dotTone = {
          success: 'bg-emerald-600',
          warn: 'bg-amber-500',
          error: 'bg-rose-600',
          info: 'bg-[#B49155]',
        };

        const el = document.createElement('div');
        el.className = `pointer-events-auto bg-surface text-primary border ${borderTone[tone] || borderTone.info} rounded-[6px] px-3.5 py-2.5 text-xs font-medium flex items-center gap-2.5 transition-opacity duration-200`;
        el.style.boxShadow = '0 8px 24px rgba(15, 23, 42, 0.12)';
        el.innerHTML = `
          <span class="w-2 h-2 rounded-full shrink-0 ${dotTone[tone] || dotTone.info}"></span>
          <span class="flex-1">${escapeHtml(message)}</span>
        `;
        toastContainer.appendChild(el);
        setTimeout(() => {
          el.style.opacity = '0';
          setTimeout(() => el.remove(), 220);
        }, 2800);
      }

      function downloadCsv(records, filenamePrefix) {
        if (!records || records.length === 0) {
          showToast('No records available to export.', 'warn');
          return;
        }
        const headers = [
          'ID',
          'Title',
          'Location',
          'Architect',
          'Mode',
          'Categories',
          'Approval',
          'Availability',
          'Agent',
          'Area (m2)',
          'Beds',
          'Baths',
          'Price (USD)',
        ];
        const rows = records.map((r) => [
          r.idCode,
          r.title,
          r.location,
          r.architect,
          r.listingMode,
          (r.categories || [r.category]).join('; '),
          r.approvalStatus,
          r.availabilityStatus,
          r.specialist || 'Unassigned',
          r.areaSqm,
          r.beds,
          r.baths,
          r.priceUsd,
        ]);

        const csv = [headers, ...rows]
          .map((row) => row.map((cell) => `"${String(cell ?? '').replace(/"/g, '""')}"`).join(','))
          .join('\n');

        const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
        const url = URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = `${filenamePrefix}-${Date.now()}.csv`;
        document.body.appendChild(a);
        a.click();
        document.body.removeChild(a);
        URL.revokeObjectURL(url);
        showToast(`Exported ${records.length} ${records.length === 1 ? 'record' : 'records'} to CSV.`, 'info');
      }

      // -----------------------------------------------------------------------
      // Filtering & Sorting
      // -----------------------------------------------------------------------
      function getFilteredProperties() {
        const query = state.q.trim().toLowerCase();

        const list = state.properties.filter((p) => {
          if (state.view === 'SUBMISSIONS_QUEUE') {
            if (p.approvalStatus !== 'PENDING_APPROVAL' && p.approvalStatus !== 'REJECTED') {
              return false;
            }
          } else if (state.view === 'AGENT_ASSIGNMENTS') {
            if (p.specialist && p.specialist.trim()) {
              return false;
            }
          }

          if (state.mode !== 'ALL' && p.listingMode !== state.mode) return false;
          if (state.approval !== 'ALL' && p.approvalStatus !== state.approval) return false;
          if (state.availability !== 'ALL' && p.availabilityStatus !== state.availability) return false;

          if (state.category !== 'ALL') {
            const cats = Array.isArray(p.categories) && p.categories.length > 0 ? p.categories : [p.category];
            if (!cats.includes(state.category)) return false;
          }

          if (state.advisor !== 'ALL') {
            if (state.advisor === 'UNASSIGNED') {
              if (p.specialist && p.specialist.trim()) return false;
            } else if (p.specialist !== state.advisor) {
              return false;
            }
          }

          if (query) {
            const haystack = [
              p.idCode,
              p.title,
              p.location,
              p.architect,
              p.specialist,
              p.category,
              ...(p.categories || []),
            ]
              .join(' ')
              .toLowerCase();
            if (!haystack.includes(query)) return false;
          }

          return true;
        });

        list.sort((a, b) => {
          switch (state.sort) {
            case 'PRICE_DESC':
              return (b.priceUsd || 0) - (a.priceUsd || 0);
            case 'PRICE_ASC':
              return (a.priceUsd || 0) - (b.priceUsd || 0);
            case 'AREA_DESC':
              return (b.areaSqm || 0) - (a.areaSqm || 0);
            case 'TITLE_ASC':
              return String(a.title).localeCompare(String(b.title));
            case 'UPDATED_DESC':
            default:
              return String(b.updatedAt || '').localeCompare(String(a.updatedAt || ''));
          }
        });

        return list;
      }

      // -----------------------------------------------------------------------
      // Rendering: Top Tabs, KPIs, Filters, Bulk Bar, Ledger Table, Drawer
      // -----------------------------------------------------------------------
      function renderTopTabsAndHeader() {
        const allCount = state.properties.length;
        const queueCount = state.properties.filter(
          (p) => p.approvalStatus === 'PENDING_APPROVAL' || p.approvalStatus === 'REJECTED'
        ).length;
        const unassignedCount = state.properties.filter((p) => !p.specialist || !p.specialist.trim()).length;

        const tabCountProp = document.getElementById('tabCountProperties');
        const tabCountQueue = document.getElementById('tabCountQueue');
        const tabCountUnassigned = document.getElementById('tabCountUnassigned');
        const mobileQueue = document.getElementById('mobileTabQueueCount');
        const mobileAgent = document.getElementById('mobileTabAgentCount');

        if (tabCountProp) tabCountProp.textContent = String(allCount);
        if (tabCountQueue) tabCountQueue.textContent = String(queueCount);
        if (tabCountUnassigned) tabCountUnassigned.textContent = String(unassignedCount);
        if (mobileQueue) mobileQueue.textContent = String(queueCount);
        if (mobileAgent) mobileAgent.textContent = String(unassignedCount);

        document.querySelectorAll('[data-view-tab]').forEach((btn) => {
          const isMobile = Boolean(btn.closest('[role="tablist"]'));
          const active = btn.getAttribute('data-view-tab') === state.view;
          if (isMobile) {
            btn.className = active
              ? 'view-tab-btn h-7 px-2 rounded-[4px] text-[11px] font-semibold bg-primary text-white truncate'
              : 'view-tab-btn h-7 px-2 rounded-[4px] text-[11px] font-medium text-secondary truncate';
          } else {
            btn.className = active
              ? 'view-tab-btn h-7 px-3 rounded-[4px] text-xs font-semibold bg-primary text-white inline-flex items-center gap-1.5 transition-colors whitespace-nowrap'
              : 'view-tab-btn h-7 px-3 rounded-[4px] text-xs font-medium text-secondary hover:text-primary inline-flex items-center gap-1.5 transition-colors whitespace-nowrap';
          }
        });

        const metaMap = {
          PROPERTIES: {
            eyebrow: 'Super Admin · Property Ledger',
            title: 'Properties',
          },
          SUBMISSIONS_QUEUE: {
            eyebrow: 'Super Admin · Submissions Queue',
            title: 'Submissions Queue',
          },
          AGENT_ASSIGNMENTS: {
            eyebrow: 'Super Admin · Agent Assignments',
            title: 'Agent Assignments',
          },
        };
        const meta = metaMap[state.view] || metaMap.PROPERTIES;
        viewEyebrowTag.textContent = meta.eyebrow;
        mainViewTitle.textContent = meta.title;
      }

      function renderKpis() {
        const total = state.properties.length;
        const totalVolume = state.properties.reduce((sum, p) => {
          return sum + (p.listingMode === 'RENT' ? (p.priceUsd || 0) * 12 : (p.priceUsd || 0));
        }, 0);
        const pending = state.properties.filter((p) => p.approvalStatus === 'PENDING_APPROVAL').length;
        const approved = state.properties.filter((p) => p.approvalStatus === 'APPROVED').length;
        const reserved = state.properties.filter((p) => p.availabilityStatus === 'RESERVED').length;
        const unassigned = state.properties.filter((p) => !p.specialist || !p.specialist.trim()).length;

        kpiTotalPortfolio.textContent = String(total);
        kpiTotalValue.textContent = formatCompact(totalVolume);
        kpiPendingApproval.textContent = String(pending);
        kpiApproved.textContent = String(approved);
        kpiReserved.textContent = String(reserved);
        kpiUnassigned.textContent = String(unassigned);
      }

      function renderFilterControls() {
        modePills.forEach((pill) => {
          const active = pill.getAttribute('data-mode-pill') === state.mode;
          pill.className = active
            ? 'mode-pill h-7 px-3 rounded-[4px] text-xs font-semibold bg-primary text-white transition-colors'
            : 'mode-pill h-7 px-3 rounded-[4px] text-xs font-medium text-muted hover:text-primary transition-colors';
        });

        approvalFilterSelect.value = state.approval;
        availabilityFilterSelect.value = state.availability;
        categoryFilterSelect.value = state.category;
        advisorFilterSelect.value = state.advisor;
        sortSelect.value = state.sort;

        if (globalSearchInput && globalSearchInput.value !== state.q) {
          globalSearchInput.value = state.q;
        }
        if (mobileSearchInput && mobileSearchInput.value !== state.q) {
          mobileSearchInput.value = state.q;
        }
        if (clearSearchBtn) {
          clearSearchBtn.classList.toggle('hidden', !state.q.trim());
        }
      }

      function renderApprovalBadge(status) {
        if (status === 'APPROVED') {
          return `<span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-[4px] text-[11px] font-medium bg-emerald-50 text-emerald-700 border border-emerald-200/80 whitespace-nowrap"><span class="w-1.5 h-1.5 rounded-full bg-emerald-600"></span>Approved</span>`;
        }
        if (status === 'REJECTED') {
          return `<span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-[4px] text-[11px] font-medium bg-rose-50 text-rose-700 border border-rose-200/80 whitespace-nowrap"><span class="w-1.5 h-1.5 rounded-full bg-rose-600"></span>Rejected</span>`;
        }
        return `<span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-[4px] text-[11px] font-medium bg-amber-50 text-amber-800 border border-amber-200/80 whitespace-nowrap"><span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>Pending Approval</span>`;
      }

      function renderAvailabilityBadge(status) {
        if (status === 'RESERVED') {
          return `<span class="inline-flex items-center px-2 py-0.5 rounded-[4px] text-[11px] font-medium bg-purple-50 text-purple-700 border border-purple-200/80 whitespace-nowrap">Reserved</span>`;
        }
        if (status === 'SOLD') {
          return `<span class="inline-flex items-center px-2 py-0.5 rounded-[4px] text-[11px] font-medium bg-slate-100 text-slate-700 border border-slate-200 whitespace-nowrap">Sold</span>`;
        }
        return `<span class="inline-flex items-center px-2 py-0.5 rounded-[4px] text-[11px] font-medium bg-sky-50 text-sky-700 border border-sky-200/80 whitespace-nowrap">Available</span>`;
      }

      function renderCategoryPills(prop) {
        const cats = Array.isArray(prop.categories) && prop.categories.length > 0 ? prop.categories : [prop.category || 'Residence'];
        const firstPill = `<span class="inline-flex items-center px-2 py-0.5 rounded-[4px] text-[11px] bg-canvas text-secondary border border-hairline whitespace-nowrap max-w-[130px] truncate">${escapeHtml(cats[0])}</span>`;
        const extra = cats.length - 1;
        const overflowBadge =
          extra > 0
            ? `<span title="${escapeHtml(cats.join(' · '))}" class="inline-flex items-center px-1.5 py-0.5 rounded-[4px] text-[11px] font-semibold bg-slate-100 text-primary border border-hairline cursor-help whitespace-nowrap">+${extra}</span>`
            : '';

        return `<div class="flex items-center gap-1" title="${escapeHtml(cats.join(', '))}">${firstPill}${overflowBadge}</div>`;
      }

      function renderAgentAvatar(specialist) {
        if (!specialist || !specialist.trim()) {
          return `<span class="text-[11px] text-muted italic">Unassigned</span>`;
        }
        return `
          <div class="flex items-center gap-2 max-w-[165px]" title="${escapeHtml(specialist)}">
            <span class="w-6 h-6 rounded-full bg-primary text-white text-[10px] font-semibold inline-flex items-center justify-center shrink-0">
              ${escapeHtml(getInitials(specialist))}
            </span>
            <span class="truncate text-xs text-primary">${escapeHtml(specialist)}</span>
          </div>
        `;
      }

      function closeAllRowMenus() {
        document.querySelectorAll('[data-row-menu]').forEach((m) => m.classList.add('hidden'));
        document.querySelectorAll('[data-row-menu-btn]').forEach((b) => b.setAttribute('aria-expanded', 'false'));
      }

      function renderTable() {
        const filtered = getFilteredProperties();
        const total = filtered.length;
        const totalPages = Math.max(1, Math.ceil(total / PAGE_SIZE));
        if (state.page > totalPages) state.page = totalPages;

        const startIdx = (state.page - 1) * PAGE_SIZE;
        const pageItems = filtered.slice(startIdx, startIdx + PAGE_SIZE);

        resultCountSummary.textContent = `${total} ${total === 1 ? 'record' : 'records'}`;

        if (pageItems.length === 0) {
          selectAllPageCheckbox.checked = false;
          selectAllPageCheckbox.indeterminate = false;

          propertyTableBody.innerHTML = `
            <tr>
              <td colspan="9" class="py-12 px-6 text-center">
                <div class="max-w-xs mx-auto space-y-2.5">
                  <p class="font-display text-sm font-semibold text-primary">No properties match current filters</p>
                  <p class="text-xs text-muted">Adjust your filters or clear the search query to view records.</p>
                  <button
                    type="button"
                    id="emptyTableResetBtn"
                    class="h-8 px-3 rounded-[5px] bg-primary text-white text-xs font-semibold hover:bg-secondary transition-colors"
                  >
                    Reset Filters
                  </button>
                </div>
              </td>
            </tr>
          `;
          const btn = document.getElementById('emptyTableResetBtn');
          if (btn) btn.addEventListener('click', resetAllFilters);
        } else {
          const allSelected = pageItems.every((p) => state.selectedIds.has(p.idCode));
          const someSelected = pageItems.some((p) => state.selectedIds.has(p.idCode));
          selectAllPageCheckbox.checked = allSelected;
          selectAllPageCheckbox.indeterminate = !allSelected && someSelected;

          propertyTableBody.innerHTML = pageItems
            .map((prop) => {
              const checked = state.selectedIds.has(prop.idCode);
              const modeLabel = prop.listingMode === 'RENT' ? 'Rent' : 'Buy';
              const approveActionBtn =
                prop.approvalStatus !== 'APPROVED'
                  ? `<button
                      type="button"
                      data-action-approve="${escapeHtml(prop.idCode)}"
                      title="Approve Property"
                      aria-label="Approve ${escapeHtml(prop.title)}"
                      class="h-7 px-2 rounded-[5px] border border-hairline bg-surface hover:border-emerald-600 hover:text-emerald-700 text-[11px] font-semibold text-muted transition-colors"
                    >✓</button>`
                  : '';

              return `
                <tr data-row-code="${escapeHtml(prop.idCode)}" class="ledger-row cursor-pointer ${checked ? 'bg-slate-50' : ''}">
                  <td class="py-2.5 pl-4 pr-2 align-middle" data-no-row-open="true">
                    <input
                      type="checkbox"
                      data-row-check="${escapeHtml(prop.idCode)}"
                      ${checked ? 'checked' : ''}
                      aria-label="Select ${escapeHtml(prop.title)}"
                      class="w-3.5 h-3.5 rounded-[3px] border-slate-300 text-primary focus:ring-0 cursor-pointer"
                    />
                  </td>

                  <td class="py-2.5 px-3 align-middle max-w-[275px]">
                    <div class="flex items-center gap-3 min-w-0">
                      <img
                        src="${escapeHtml(prop.thumbnail || DEFAULT_THUMB)}"
                        alt="${escapeHtml(prop.title)}"
                        loading="lazy"
                        onerror="this.src='${DEFAULT_THUMB}';"
                        class="w-11 h-9 rounded-[4px] object-cover border border-hairline shrink-0 bg-canvas"
                      />
                      <div class="min-w-0">
                        <div class="flex items-center gap-1.5">
                          <span class="font-semibold text-primary truncate" title="${escapeHtml(prop.title)}">${escapeHtml(prop.title)}</span>
                          <span class="text-[10px] font-semibold text-accent shrink-0">${escapeHtml(prop.idCode)}</span>
                        </div>
                        <div class="text-[11px] text-muted truncate">
                          ${escapeHtml(modeLabel)} · ${Number(prop.areaSqm || 0).toLocaleString('en-US')} m² · ${escapeHtml(String(prop.beds))} bd / ${escapeHtml(String(prop.baths))} ba
                        </div>
                      </div>
                    </div>
                  </td>

                  <td class="py-2.5 px-3 align-middle max-w-[215px]">
                    <div class="text-xs text-primary truncate" title="${escapeHtml(prop.location)}">${escapeHtml(prop.location)}</div>
                    <div class="text-[11px] text-muted truncate" title="${escapeHtml(prop.architect)}">${escapeHtml(prop.architect)}</div>
                  </td>

                  <td class="py-2.5 px-3 align-middle whitespace-nowrap">
                    ${renderCategoryPills(prop)}
                  </td>

                  <td class="py-2.5 px-3 align-middle whitespace-nowrap">
                    ${renderApprovalBadge(prop.approvalStatus)}
                  </td>

                  <td class="py-2.5 px-3 align-middle whitespace-nowrap">
                    ${renderAvailabilityBadge(prop.availabilityStatus)}
                  </td>

                  <td class="py-2.5 px-3 align-middle whitespace-nowrap">
                    ${renderAgentAvatar(prop.specialist)}
                  </td>

                  <td class="py-2.5 px-3 align-middle text-right font-semibold text-primary whitespace-nowrap">
                    ${escapeHtml(formatPrice(prop))}
                  </td>

                  <td class="py-2.5 pl-3 pr-4 align-middle text-right whitespace-nowrap" data-no-row-open="true">
                    <div class="row-actions inline-flex items-center justify-end gap-1">
                      ${approveActionBtn}
                      <button
                        type="button"
                        data-action-edit="${escapeHtml(prop.idCode)}"
                        title="Edit Property"
                        class="h-7 px-2 rounded-[5px] border border-hairline bg-surface hover:border-[#B49155] hover:text-[#8F6E34] text-[11px] font-medium text-primary transition-colors"
                      >
                        Edit
                      </button>
                      <div class="relative inline-block text-left">
                        <button
                          type="button"
                          data-row-menu-btn="${escapeHtml(prop.idCode)}"
                          aria-label="More actions for ${escapeHtml(prop.title)}"
                          aria-expanded="false"
                          class="h-7 w-7 rounded-[5px] border border-hairline bg-surface hover:border-primary text-xs font-semibold text-muted hover:text-primary inline-flex items-center justify-center transition-colors"
                        >
                          ⋮
                        </button>
                        <div
                          data-row-menu="${escapeHtml(prop.idCode)}"
                          class="hidden fixed z-50 w-44 rounded-[6px] bg-surface border border-hairline py-1 text-left text-xs text-primary"
                          style="box-shadow: 0 8px 24px rgba(15, 23, 42, 0.12);"
                        >
                          <button type="button" data-menu-inspect="${escapeHtml(prop.idCode)}" class="w-full px-3 py-1.5 text-left hover:bg-[#F1F5F9]">
                            Inspect &amp; Review
                          </button>
                          <button type="button" data-menu-edit="${escapeHtml(prop.idCode)}" class="w-full px-3 py-1.5 text-left hover:bg-[#F1F5F9] font-medium">
                            Edit Property
                          </button>
                          <button type="button" data-menu-assign="${escapeHtml(prop.idCode)}" class="w-full px-3 py-1.5 text-left hover:bg-[#F1F5F9]">
                            Assign Agent
                          </button>
                          <div class="my-1 border-t border-hairline"></div>
                          <button type="button" data-menu-delete="${escapeHtml(prop.idCode)}" class="w-full px-3 py-1.5 text-left hover:bg-rose-50 text-rose-700 font-medium">
                            Delete Record
                          </button>
                        </div>
                      </div>
                    </div>
                  </td>
                </tr>
              `;
            })
            .join('');

          // Row click opens Review & Assignment Drawer
          propertyTableBody.querySelectorAll('tr[data-row-code]').forEach((row) => {
            row.addEventListener('click', (e) => {
              if (e.target.closest('[data-no-row-open="true"]')) return;
              openDrawer(row.getAttribute('data-row-code'));
            });
          });

          // Row checkboxes
          propertyTableBody.querySelectorAll('[data-row-check]').forEach((cb) => {
            cb.addEventListener('change', (e) => {
              e.stopPropagation();
              const code = cb.getAttribute('data-row-check');
              if (cb.checked) state.selectedIds.add(code);
              else state.selectedIds.delete(code);
              renderBulkSelectionBar();
              renderTable();
            });
          });

          // Quick Approve
          propertyTableBody.querySelectorAll('[data-action-approve]').forEach((btn) => {
            btn.addEventListener('click', (e) => {
              e.stopPropagation();
              closeAllRowMenus();
              const code = btn.getAttribute('data-action-approve');
              const prop = state.properties.find((p) => p.idCode === code);
              if (!prop) return;
              prop.approvalStatus = 'APPROVED';
              prop.rejectionReason = '';
              logAudit(prop, 'Approved property record.');
              renderAll();
              showToast(`${prop.idCode} approved.`, 'success');
            });
          });

          // Edit Property
          propertyTableBody.querySelectorAll('[data-action-edit]').forEach((btn) => {
            btn.addEventListener('click', (e) => {
              e.stopPropagation();
              closeAllRowMenus();
              openEditModal(btn.getAttribute('data-action-edit'));
            });
          });

          // Context Menu Toggle
          propertyTableBody.querySelectorAll('[data-row-menu-btn]').forEach((btn) => {
            btn.addEventListener('click', (e) => {
              e.stopPropagation();
              const code = btn.getAttribute('data-row-menu-btn');
              const menu = propertyTableBody.querySelector(`[data-row-menu="${code}"]`);
              const wasOpen = menu && !menu.classList.contains('hidden');
              closeAllRowMenus();
              if (menu && !wasOpen) {
                const rect = btn.getBoundingClientRect();
                menu.style.top = `${Math.min(window.innerHeight - 160, rect.bottom + 4)}px`;
                menu.style.left = `${Math.max(12, rect.right - 176)}px`;
                menu.classList.remove('hidden');
                btn.setAttribute('aria-expanded', 'true');
              }
            });
          });

          propertyTableBody.querySelectorAll('[data-menu-inspect]').forEach((btn) => {
            btn.addEventListener('click', (e) => {
              e.stopPropagation();
              closeAllRowMenus();
              openDrawer(btn.getAttribute('data-menu-inspect'));
            });
          });

          propertyTableBody.querySelectorAll('[data-menu-edit]').forEach((btn) => {
            btn.addEventListener('click', (e) => {
              e.stopPropagation();
              closeAllRowMenus();
              openEditModal(btn.getAttribute('data-menu-edit'));
            });
          });

          propertyTableBody.querySelectorAll('[data-menu-assign]').forEach((btn) => {
            btn.addEventListener('click', (e) => {
              e.stopPropagation();
              closeAllRowMenus();
              const code = btn.getAttribute('data-menu-assign');
              state.selectedIds.clear();
              state.selectedIds.add(code);
              renderBulkSelectionBar();
              renderTable();
              openBulkAssignModal();
            });
          });

          propertyTableBody.querySelectorAll('[data-menu-delete]').forEach((btn) => {
            btn.addEventListener('click', (e) => {
              e.stopPropagation();
              closeAllRowMenus();
              const code = btn.getAttribute('data-menu-delete');
              const idx = state.properties.findIndex((p) => p.idCode === code);
              if (idx === -1) return;
              const removed = state.properties[idx];
              state.properties.splice(idx, 1);
              state.selectedIds.delete(code);
              if (state.activeDrawerId === code) closeDrawer();
              renderAll();
              showToast(`Deleted ${removed.idCode} (${removed.title}).`, 'error');
            });
          });
        }

        const startDisplay = total === 0 ? 0 : startIdx + 1;
        const endDisplay = Math.min(total, startIdx + pageItems.length);
        paginationRangeText.textContent = `Showing ${startDisplay}–${endDisplay} of ${total}`;
        pageNumberText.textContent = `Page ${state.page} of ${totalPages}`;
        prevPageBtn.disabled = state.page <= 1;
        nextPageBtn.disabled = state.page >= totalPages;
      }

      function renderBulkSelectionBar() {
        const count = state.selectedIds.size;
        if (count > 0) {
          bulkSelectionBar.classList.remove('hidden');
          bulkSelectedCount.textContent = `${count} selected`;
        } else {
          bulkSelectionBar.classList.add('hidden');
          bulkSelectedCount.textContent = '0 selected';
        }
      }

      // -----------------------------------------------------------------------
      // Slide-over Drawer: Review, Assignment, Notes & Audit History
      // -----------------------------------------------------------------------
      function openDrawer(idCode) {
        const prop = state.properties.find((p) => p.idCode === idCode);
        if (!prop) return;

        state.activeDrawerId = prop.idCode;
        drawerCode.textContent = prop.idCode;
        drawerModeBadge.textContent = prop.listingMode;
        drawerTitle.textContent = prop.title;
        drawerSubtitle.textContent = `${prop.location} · ${prop.architect}`;

        renderDrawerBody(prop.idCode);

        drawerBackdrop.classList.remove('hidden');
        requestAnimationFrame(() => {
          propertyDrawer.classList.remove('translate-x-full');
        });
      }

      function closeDrawer() {
        state.activeDrawerId = null;
        propertyDrawer.classList.add('translate-x-full');
        setTimeout(() => {
          drawerBackdrop.classList.add('hidden');
        }, 190);
      }

      function renderDrawerBody(idCode) {
        const prop = state.properties.find((p) => p.idCode === idCode);
        if (!prop) return;

        const agents = [
          '',
          'Camille Laurent',
          'Kenji Takahashi',
          'Henrik Lindholm',
          'Elena Rostova',
          'Marcus Sterling',
          'Alexander von Hohenzollern-Sigmaringen',
        ];

        const agentOptions = agents
          .map((name) => `<option value="${escapeHtml(name)}" ${(prop.specialist || '') === name ? 'selected' : ''}>${escapeHtml(name || 'Unassigned')}</option>`)
          .join('');

        const categoryBadges = (Array.isArray(prop.categories) && prop.categories.length > 0 ? prop.categories : [prop.category])
          .map((c) => `<span class="px-2 py-0.5 rounded-[4px] text-[11px] bg-canvas border border-hairline text-secondary">${escapeHtml(c)}</span>`)
          .join('');

        const auditItems = (prop.activity || [])
          .map(
            (entry) => `
              <li class="border-l-2 border-hairline pl-3 py-0.5">
                <div class="text-xs text-primary">${escapeHtml(entry.text)}</div>
                <div class="text-[11px] text-muted mt-0.5">${escapeHtml(entry.by)} · ${escapeHtml(entry.time)}</div>
              </li>
            `
          )
          .join('');

        drawerBody.innerHTML = `
          <div class="overflow-hidden rounded-[6px] border border-hairline aspect-[16/9] bg-canvas">
            <img
              src="${escapeHtml(prop.thumbnail || DEFAULT_THUMB)}"
              alt="${escapeHtml(prop.title)}"
              onerror="this.src='${DEFAULT_THUMB}';"
              class="w-full h-full object-cover"
            />
          </div>

          <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 p-3.5 bg-canvas border border-hairline rounded-[6px]">
            <div>
              <div class="text-[10px] font-semibold uppercase tracking-[0.08em] text-muted">Price</div>
              <div class="text-xs font-semibold text-primary mt-0.5">${escapeHtml(formatPrice(prop))}</div>
            </div>
            <div>
              <div class="text-[10px] font-semibold uppercase tracking-[0.08em] text-muted">Area</div>
              <div class="text-xs font-semibold text-primary mt-0.5">${Number(prop.areaSqm || 0).toLocaleString('en-US')} m²</div>
            </div>
            <div>
              <div class="text-[10px] font-semibold uppercase tracking-[0.08em] text-muted">Layout</div>
              <div class="text-xs font-semibold text-primary mt-0.5">${escapeHtml(String(prop.beds))} Bed · ${escapeHtml(String(prop.baths))} Bath</div>
            </div>
            <div>
              <div class="text-[10px] font-semibold uppercase tracking-[0.08em] text-muted">Architect</div>
              <div class="text-xs font-semibold text-primary mt-0.5 truncate" title="${escapeHtml(prop.architect)}">${escapeHtml(prop.architect)}</div>
            </div>
          </div>

          <div class="space-y-2">
            <div class="text-[10px] font-semibold uppercase tracking-[0.08em] text-muted">Categories</div>
            <div class="flex flex-wrap gap-1.5">${categoryBadges}</div>
            ${prop.notes ? `<p class="text-xs text-secondary leading-relaxed pt-1.5">${escapeHtml(prop.notes)}</p>` : ''}
          </div>

          <div class="p-4 bg-canvas border border-hairline rounded-[6px] space-y-3.5">
            <div class="flex items-center justify-between gap-2">
              <span class="text-[11px] font-semibold uppercase tracking-[0.08em] text-primary">Review &amp; Assignment</span>
              <div class="flex items-center gap-1.5">
                ${renderApprovalBadge(prop.approvalStatus)}
                ${renderAvailabilityBadge(prop.availabilityStatus)}
              </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
              <div>
                <label for="drawerApprovalSelect" class="block text-[11px] font-medium text-muted mb-1">Approval Status</label>
                <select id="drawerApprovalSelect" class="w-full h-9 px-2.5 bg-surface border border-hairline focus:border-primary rounded-[5px] text-xs text-primary focus:outline-none">
                  <option value="PENDING_APPROVAL" ${prop.approvalStatus === 'PENDING_APPROVAL' ? 'selected' : ''}>Pending Approval</option>
                  <option value="APPROVED" ${prop.approvalStatus === 'APPROVED' ? 'selected' : ''}>Approved</option>
                  <option value="REJECTED" ${prop.approvalStatus === 'REJECTED' ? 'selected' : ''}>Rejected</option>
                </select>
              </div>

              <div>
                <label for="drawerAvailabilitySelect" class="block text-[11px] font-medium text-muted mb-1">Availability Status</label>
                <select id="drawerAvailabilitySelect" class="w-full h-9 px-2.5 bg-surface border border-hairline focus:border-primary rounded-[5px] text-xs text-primary focus:outline-none">
                  <option value="AVAILABLE" ${prop.availabilityStatus === 'AVAILABLE' ? 'selected' : ''}>Available</option>
                  <option value="RESERVED" ${prop.availabilityStatus === 'RESERVED' ? 'selected' : ''}>Reserved</option>
                  <option value="SOLD" ${prop.availabilityStatus === 'SOLD' ? 'selected' : ''}>Sold</option>
                </select>
              </div>
            </div>

            <div id="drawerRejectionWrap" class="${prop.approvalStatus === 'REJECTED' ? '' : 'hidden'}">
              <label for="drawerRejectionInput" class="block text-[11px] font-medium text-rose-700 mb-1">
                Rejection Reason (Required when Rejected)
              </label>
              <input
                id="drawerRejectionInput"
                type="text"
                value="${escapeHtml(prop.rejectionReason || '')}"
                placeholder="Reason for rejection..."
                class="w-full h-9 px-3 bg-surface border border-rose-300 focus:border-rose-600 rounded-[5px] text-xs text-primary focus:outline-none"
              />
            </div>

            <div>
              <label for="drawerAgentSelect" class="block text-[11px] font-medium text-muted mb-1">Assigned Agent</label>
              <select id="drawerAgentSelect" class="w-full h-9 px-2.5 bg-surface border border-hairline focus:border-primary rounded-[5px] text-xs text-primary focus:outline-none">
                ${agentOptions}
              </select>
            </div>

            <div>
              <label for="drawerInternalNoteInput" class="block text-[11px] font-medium text-muted mb-1">Audit Note</label>
              <textarea
                id="drawerInternalNoteInput"
                rows="2"
                placeholder="Optional note recorded in audit trail..."
                class="w-full p-2.5 bg-surface border border-hairline focus:border-primary rounded-[5px] text-xs text-primary focus:outline-none"
              ></textarea>
            </div>

            <div class="flex items-center justify-end gap-2 pt-1">
              <button
                type="button"
                id="drawerSaveReviewBtn"
                class="h-9 px-4 rounded-[5px] bg-primary hover:bg-secondary text-white text-xs font-semibold transition-colors"
              >
                Save Review
              </button>
            </div>
          </div>

          <div class="space-y-2.5">
            <div class="text-[10px] font-semibold uppercase tracking-[0.08em] text-muted">Audit History</div>
            <ul class="space-y-3">${auditItems || '<li class="text-xs text-muted">No audit history yet.</li>'}</ul>
          </div>
        `;

        const approvalSel = document.getElementById('drawerApprovalSelect');
        const rejectionWrap = document.getElementById('drawerRejectionWrap');
        if (approvalSel && rejectionWrap) {
          approvalSel.addEventListener('change', () => {
            rejectionWrap.classList.toggle('hidden', approvalSel.value !== 'REJECTED');
          });
        }

        const saveBtn = document.getElementById('drawerSaveReviewBtn');
        if (saveBtn) {
          saveBtn.addEventListener('click', () => {
            const nextApproval = approvalSel ? approvalSel.value : prop.approvalStatus;
            const nextAvailability = document.getElementById('drawerAvailabilitySelect')?.value || prop.availabilityStatus;
            const nextAgent = document.getElementById('drawerAgentSelect')?.value || '';
            const rejInput = document.getElementById('drawerRejectionInput');
            const rejReason = rejInput ? rejInput.value.trim() : '';
            const auditNote = document.getElementById('drawerInternalNoteInput')?.value.trim() || '';

            if (nextApproval === 'REJECTED' && !rejReason) {
              showToast('Please provide a rejection reason before marking Rejected.', 'error');
              if (rejInput) rejInput.focus();
              return;
            }

            prop.approvalStatus = nextApproval;
            prop.availabilityStatus = nextAvailability;
            prop.specialist = nextAgent;
            prop.rejectionReason = nextApproval === 'REJECTED' ? rejReason : '';
            if (auditNote) prop.notes = auditNote;

            const logParts = [
              `Approval: ${nextApproval.replace('_', ' ')}`,
              `Availability: ${nextAvailability}`,
              `Agent: ${nextAgent || 'Unassigned'}`,
            ];
            if (nextApproval === 'REJECTED' && rejReason) logParts.push(`Reason: "${rejReason}"`);
            if (auditNote) logParts.push(`Note: "${auditNote}"`);

            logAudit(prop, logParts.join(' · '));
            renderAll();
            renderDrawerBody(prop.idCode);
            showToast(`Updated ${prop.idCode}.`, 'success');
          });
        }
      }

      // -----------------------------------------------------------------------
      // Create / Edit Property Modal
      // -----------------------------------------------------------------------
      function syncFormPriceLabel() {
        if (pfPriceLabel && pfListingMode) {
          pfPriceLabel.textContent = pfListingMode.value === 'RENT' ? 'Monthly Rent (USD) *' : 'Price (USD) *';
        }
      }

      if (pfListingMode) pfListingMode.addEventListener('change', syncFormPriceLabel);

      function nextPropertyCode() {
        const maxNum = state.properties.reduce((max, p) => {
          const m = String(p.idCode || '').match(/(\d+)/);
          return Math.max(max, m ? parseInt(m[1], 10) : 0);
        }, 100);
        return `EL-${maxNum + 1}`;
      }

      function openCreateModal() {
        state.formModalMode = 'CREATE';
        state.editingIdCode = null;
        propertyForm.reset();

        propertyFormEyebrow.textContent = 'Create Record';
        propertyFormModalTitle.textContent = 'New Property';
        submitPropertyFormBtn.textContent = 'Create Property';
        document.getElementById('pfCode').value = nextPropertyCode();
        document.getElementById('pfApproval').value = 'PENDING_APPROVAL';
        document.getElementById('pfAvailability').value = 'AVAILABLE';
        document.getElementById('pfThumbnail').value = DEFAULT_THUMB;

        syncFormPriceLabel();
        propertyFormModalBackdrop.classList.remove('hidden');
        document.getElementById('pfTitle')?.focus();
      }

      function openEditModal(idCode) {
        const prop = state.properties.find((p) => p.idCode === idCode);
        if (!prop) return;

        state.formModalMode = 'EDIT';
        state.editingIdCode = prop.idCode;

        propertyFormEyebrow.textContent = `Edit Property · ${prop.idCode}`;
        propertyFormModalTitle.textContent = `Edit Property — ${prop.title}`;
        submitPropertyFormBtn.textContent = 'Save Changes';

        document.getElementById('pfTitle').value = prop.title || '';
        document.getElementById('pfCode').value = prop.idCode || '';
        document.getElementById('pfLocation').value = prop.location || '';
        document.getElementById('pfArchitect').value = prop.architect || '';
        pfListingMode.value = prop.listingMode || 'BUY';
        document.getElementById('pfPriceUsd').value = prop.priceUsd || 0;

        const cats = Array.isArray(prop.categories) && prop.categories.length > 0 ? prop.categories : [prop.category || 'Architectural Villa'];
        document.getElementById('pfCategories').value = cats.join(', ');

        document.getElementById('pfAreaSqm').value = prop.areaSqm || 0;
        document.getElementById('pfBeds').value = prop.beds || 1;
        document.getElementById('pfBaths').value = prop.baths || 1;
        document.getElementById('pfApproval').value = prop.approvalStatus || 'PENDING_APPROVAL';
        document.getElementById('pfAvailability').value = prop.availabilityStatus || 'AVAILABLE';
        document.getElementById('pfSpecialist').value = prop.specialist || '';
        document.getElementById('pfThumbnail').value = prop.thumbnail || DEFAULT_THUMB;
        document.getElementById('pfNotes').value = prop.notes || '';

        syncFormPriceLabel();
        propertyFormModalBackdrop.classList.remove('hidden');
        document.getElementById('pfTitle')?.focus();
      }

      function closePropertyFormModal() {
        propertyFormModalBackdrop.classList.add('hidden');
        state.editingIdCode = null;
      }

      if (openNewPropertyBtn) openNewPropertyBtn.addEventListener('click', openCreateModal);
      if (closePropertyFormModalBtn) closePropertyFormModalBtn.addEventListener('click', closePropertyFormModal);
      if (cancelPropertyFormBtn) cancelPropertyFormBtn.addEventListener('click', closePropertyFormModal);
      if (propertyFormModalBackdrop) {
        propertyFormModalBackdrop.addEventListener('click', (e) => {
          if (e.target === propertyFormModalBackdrop) closePropertyFormModal();
        });
      }

      if (drawerEditDetailsBtn) {
        drawerEditDetailsBtn.addEventListener('click', () => {
          if (state.activeDrawerId) openEditModal(state.activeDrawerId);
        });
      }

      if (propertyForm) {
        propertyForm.addEventListener('submit', (e) => {
          e.preventDefault();
          const fd = new FormData(propertyForm);

          const title = String(fd.get('title') || '').trim();
          const location = String(fd.get('location') || '').trim();
          const architect = String(fd.get('architect') || '').trim();
          const listingMode = String(fd.get('listingMode') || 'BUY');
          const priceUsd = Number(fd.get('priceUsd')) || 0;
          const parsedCats = String(fd.get('categories') || '')
            .split(',')
            .map((c) => c.trim())
            .filter(Boolean);
          const categories = parsedCats.length > 0 ? parsedCats : ['Architectural Villa'];
          const areaSqm = Number(fd.get('areaSqm')) || 0;
          const beds = Number(fd.get('beds')) || 1;
          const baths = Number(fd.get('baths')) || 1;
          const approvalStatus = String(fd.get('approvalStatus') || 'PENDING_APPROVAL');
          const availabilityStatus = String(fd.get('availabilityStatus') || 'AVAILABLE');
          const specialist = String(fd.get('specialist') || '');
          const thumbnail = String(fd.get('thumbnail') || '').trim() || DEFAULT_THUMB;
          const notes = String(fd.get('notes') || '').trim();

          if (state.formModalMode === 'EDIT' && state.editingIdCode) {
            const prop = state.properties.find((p) => p.idCode === state.editingIdCode);
            if (!prop) return;

            prop.title = title;
            prop.location = location;
            prop.architect = architect;
            prop.listingMode = listingMode;
            prop.priceUsd = priceUsd;
            prop.category = categories[0];
            prop.categories = categories;
            prop.areaSqm = areaSqm;
            prop.beds = beds;
            prop.baths = baths;
            prop.approvalStatus = approvalStatus;
            if (approvalStatus === 'APPROVED') prop.rejectionReason = '';
            prop.availabilityStatus = availabilityStatus;
            prop.specialist = specialist;
            prop.thumbnail = thumbnail;
            prop.notes = notes;

            logAudit(prop, `Edited property record (${title}).`);
            const editedCode = prop.idCode;
            closePropertyFormModal();
            renderAll();
            if (state.activeDrawerId === editedCode) renderDrawerBody(editedCode);
            showToast(`Saved changes to ${editedCode}.`, 'success');
          } else {
            const code = nextPropertyCode();
            const created = {
              idCode: code,
              title,
              location,
              architect,
              listingMode,
              category: categories[0],
              categories,
              priceUsd,
              areaSqm,
              beds,
              baths,
              approvalStatus,
              availabilityStatus,
              specialist,
              thumbnail,
              updatedAt: new Date().toISOString(),
              rejectionReason: '',
              notes,
              activity: [
                {
                  text: `Created property record (${approvalStatus.replace('_', ' ')}).`,
                  by: 'Super Admin',
                  time: 'Just now',
                },
              ],
            };
            state.properties.unshift(created);
            closePropertyFormModal();
            renderAll();
            showToast(`Created ${code} (${title}).`, 'success');
          }
        });
      }

      // -----------------------------------------------------------------------
      // Bulk Actions & Bulk Assign Agent Modal
      // -----------------------------------------------------------------------
      function getSelectedRecords() {
        return state.properties.filter((p) => state.selectedIds.has(p.idCode));
      }

      if (bulkApproveBtn) {
        bulkApproveBtn.addEventListener('click', () => {
          const targets = getSelectedRecords();
          if (targets.length === 0) return;
          targets.forEach((p) => {
            p.approvalStatus = 'APPROVED';
            p.rejectionReason = '';
            logAudit(p, 'Bulk approved property record.');
          });
          renderAll();
          showToast(`Approved ${targets.length} ${targets.length === 1 ? 'property' : 'properties'}.`, 'success');
        });
      }

      if (bulkMarkReservedBtn) {
        bulkMarkReservedBtn.addEventListener('click', () => {
          const targets = getSelectedRecords();
          if (targets.length === 0) return;
          targets.forEach((p) => {
            p.availabilityStatus = 'RESERVED';
            logAudit(p, 'Bulk marked property Reserved.');
          });
          renderAll();
          showToast(`Marked ${targets.length} ${targets.length === 1 ? 'property' : 'properties'} Reserved.`, 'info');
        });
      }

      if (bulkExportCsvBtn) {
        bulkExportCsvBtn.addEventListener('click', () => {
          downloadCsv(getSelectedRecords(), 'estate-luxe-selected');
        });
      }

      if (exportCsvBtn) {
        exportCsvBtn.addEventListener('click', () => {
          downloadCsv(getFilteredProperties(), 'estate-luxe-properties');
        });
      }

      if (bulkDeleteBtn) {
        bulkDeleteBtn.addEventListener('click', () => {
          const targets = getSelectedRecords();
          if (targets.length === 0) return;
          const codes = new Set(targets.map((t) => t.idCode));
          state.properties = state.properties.filter((p) => !codes.has(p.idCode));
          state.selectedIds.clear();
          if (state.activeDrawerId && codes.has(state.activeDrawerId)) {
            closeDrawer();
          }
          renderAll();
          showToast(`Deleted ${targets.length} ${targets.length === 1 ? 'property' : 'properties'}.`, 'error');
        });
      }

      if (bulkClearSelectionBtn) {
        bulkClearSelectionBtn.addEventListener('click', () => {
          state.selectedIds.clear();
          renderBulkSelectionBar();
          renderTable();
        });
      }

      if (selectAllPageCheckbox) {
        selectAllPageCheckbox.addEventListener('change', () => {
          const filtered = getFilteredProperties();
          const startIdx = (state.page - 1) * PAGE_SIZE;
          const pageItems = filtered.slice(startIdx, startIdx + PAGE_SIZE);
          if (selectAllPageCheckbox.checked) {
            pageItems.forEach((p) => state.selectedIds.add(p.idCode));
          } else {
            pageItems.forEach((p) => state.selectedIds.delete(p.idCode));
          }
          renderBulkSelectionBar();
          renderTable();
        });
      }

      function openBulkAssignModal() {
        const count = state.selectedIds.size;
        if (count === 0) return;
        bulkAssignSummaryText.textContent = `Assign an agent to ${count} selected ${count === 1 ? 'property' : 'properties'}.`;
        bulkAssignModalBackdrop.classList.remove('hidden');
        bulkAssignModalSelect?.focus();
      }

      function closeBulkAssignModal() {
        bulkAssignModalBackdrop.classList.add('hidden');
      }

      if (bulkOpenAssignModalBtn) bulkOpenAssignModalBtn.addEventListener('click', openBulkAssignModal);
      if (closeBulkAssignModalBtn) closeBulkAssignModalBtn.addEventListener('click', closeBulkAssignModal);
      if (cancelBulkAssignBtn) cancelBulkAssignBtn.addEventListener('click', closeBulkAssignModal);
      if (bulkAssignModalBackdrop) {
        bulkAssignModalBackdrop.addEventListener('click', (e) => {
          if (e.target === bulkAssignModalBackdrop) closeBulkAssignModal();
        });
      }

      if (bulkAssignForm) {
        bulkAssignForm.addEventListener('submit', (e) => {
          e.preventDefault();
          const agent = bulkAssignModalSelect ? bulkAssignModalSelect.value : '';
          const targets = getSelectedRecords();
          if (targets.length === 0) return;

          targets.forEach((p) => {
            p.specialist = agent;
            logAudit(p, agent ? `Assigned agent ${agent}.` : 'Unassigned agent.');
          });

          closeBulkAssignModal();
          renderAll();
          showToast(
            agent
              ? `Assigned ${agent} to ${targets.length} ${targets.length === 1 ? 'record' : 'records'}.`
              : `Cleared agent assignment on ${targets.length} ${targets.length === 1 ? 'record' : 'records'}.`,
            'success'
          );
        });
      }

      // -----------------------------------------------------------------------
      // Navigation Tabs, KPIs, Filters, Search, Pagination & Keyboard Shortcuts
      // -----------------------------------------------------------------------
      document.querySelectorAll('[data-view-tab]').forEach((btn) => {
        btn.addEventListener('click', () => {
          state.view = btn.getAttribute('data-view-tab') || 'PROPERTIES';
          state.page = 1;
          syncUrlState();
          renderAll();
        });
      });

      document.querySelectorAll('[data-kpi-filter]').forEach((btn) => {
        btn.addEventListener('click', () => {
          const key = btn.getAttribute('data-kpi-filter');
          state.view = 'PROPERTIES';
          if (key === 'TOTAL') {
            state.approval = 'ALL';
            state.availability = 'ALL';
            state.advisor = 'ALL';
          } else if (key === 'PENDING_APPROVAL' || key === 'APPROVED') {
            state.approval = key;
            state.availability = 'ALL';
            state.advisor = 'ALL';
          } else if (key === 'RESERVED') {
            state.availability = 'RESERVED';
            state.approval = 'ALL';
            state.advisor = 'ALL';
          } else if (key === 'UNASSIGNED') {
            state.advisor = 'UNASSIGNED';
          }
          state.page = 1;
          syncUrlState();
          renderAll();
        });
      });

      modePills.forEach((pill) => {
        pill.addEventListener('click', () => {
          state.mode = pill.getAttribute('data-mode-pill') || 'ALL';
          state.page = 1;
          syncUrlState();
          renderAll();
        });
      });

      approvalFilterSelect.addEventListener('change', (e) => {
        state.approval = e.target.value;
        state.page = 1;
        syncUrlState();
        renderTable();
      });

      availabilityFilterSelect.addEventListener('change', (e) => {
        state.availability = e.target.value;
        state.page = 1;
        syncUrlState();
        renderTable();
      });

      categoryFilterSelect.addEventListener('change', (e) => {
        state.category = e.target.value;
        state.page = 1;
        syncUrlState();
        renderTable();
      });

      advisorFilterSelect.addEventListener('change', (e) => {
        state.advisor = e.target.value;
        state.page = 1;
        syncUrlState();
        renderTable();
      });

      sortSelect.addEventListener('change', (e) => {
        state.sort = e.target.value;
        state.page = 1;
        syncUrlState();
        renderTable();
      });

      function updateSearchQuery(val) {
        state.q = val;
        state.page = 1;
        syncUrlState();
        renderTable();
        if (clearSearchBtn) clearSearchBtn.classList.toggle('hidden', !state.q.trim());
      }

      if (globalSearchInput) {
        globalSearchInput.addEventListener('input', (e) => {
          if (mobileSearchInput) mobileSearchInput.value = e.target.value;
          updateSearchQuery(e.target.value);
        });
      }

      if (mobileSearchInput) {
        mobileSearchInput.addEventListener('input', (e) => {
          if (globalSearchInput) globalSearchInput.value = e.target.value;
          updateSearchQuery(e.target.value);
        });
      }

      if (clearSearchBtn) {
        clearSearchBtn.addEventListener('click', () => {
          if (globalSearchInput) {
            globalSearchInput.value = '';
            globalSearchInput.focus();
          }
          if (mobileSearchInput) mobileSearchInput.value = '';
          updateSearchQuery('');
        });
      }

      function resetAllFilters() {
        state.view = 'PROPERTIES';
        state.mode = 'ALL';
        state.approval = 'ALL';
        state.availability = 'ALL';
        state.category = 'ALL';
        state.advisor = 'ALL';
        state.q = '';
        state.sort = 'UPDATED_DESC';
        state.page = 1;
        if (globalSearchInput) globalSearchInput.value = '';
        if (mobileSearchInput) mobileSearchInput.value = '';
        syncUrlState();
        renderAll();
      }

      if (resetFiltersBtn) resetFiltersBtn.addEventListener('click', resetAllFilters);

      prevPageBtn.addEventListener('click', () => {
        if (state.page > 1) {
          state.page -= 1;
          syncUrlState();
          renderTable();
        }
      });

      nextPageBtn.addEventListener('click', () => {
        const totalPages = Math.max(1, Math.ceil(getFilteredProperties().length / PAGE_SIZE));
        if (state.page < totalPages) {
          state.page += 1;
          syncUrlState();
          renderTable();
        }
      });

      if (closeDrawerBtn) closeDrawerBtn.addEventListener('click', closeDrawer);
      if (drawerBackdrop) drawerBackdrop.addEventListener('click', closeDrawer);

      document.addEventListener('click', (e) => {
        if (!e.target.closest('[data-row-menu-btn]') && !e.target.closest('[data-row-menu]')) {
          closeAllRowMenus();
        }
      });

      window.addEventListener('scroll', closeAllRowMenus, { passive: true });

      document.addEventListener('keydown', (e) => {
        if ((e.metaKey || e.ctrlKey) && e.key.toLowerCase() === 'k') {
          e.preventDefault();
          const target = window.innerWidth >= 640 ? globalSearchInput : mobileSearchInput;
          if (target) {
            target.focus();
            target.select();
          }
        } else if (e.key === 'Escape') {
          if (bulkAssignModalBackdrop && !bulkAssignModalBackdrop.classList.contains('hidden')) {
            closeBulkAssignModal();
          } else if (propertyFormModalBackdrop && !propertyFormModalBackdrop.classList.contains('hidden')) {
            closePropertyFormModal();
          } else if (state.activeDrawerId) {
            closeDrawer();
          } else {
            closeAllRowMenus();
          }
        }
      });

      function renderAll() {
        renderTopTabsAndHeader();
        renderKpis();
        renderFilterControls();
        renderBulkSelectionBar();
        renderTable();
      }

      // Initial render
      renderAll();
    })();
  </script>
</body>
</html>