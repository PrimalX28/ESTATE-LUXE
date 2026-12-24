@extends('layouts.app')

@section('title', 'User Management')
@section('description', 'Manage administrator, agent, and customer accounts.')

@push('head')
    <style>
      .user-management-page {
        font-family: Inter, ui-sans-serif, system-ui, sans-serif;
        color: var(--theme-text);
        -webkit-font-smoothing: antialiased;
      }
      .user-management-page .tabular-nums {
        font-variant-numeric: tabular-nums;
      }
      .user-management-page .user-kpi[data-user-kpi-tone] {
        min-height: 118px;
        overflow: hidden;
        border: 1px solid #35465c;
        border-radius: 1rem;
        background: linear-gradient(145deg, #1b2a40, #142136);
        padding: 1rem;
        box-shadow: 0 12px 28px rgba(2, 6, 23, .2);
      }
      .user-management-page .user-kpi[data-user-kpi-tone="gold"] {
        border-color: #8c7545;
        background: linear-gradient(145deg, #393323, #222638);
      }
      .user-management-page .user-kpi[data-user-kpi-tone="amber"] {
        border-color: #765f36;
        background: linear-gradient(145deg, #332d24, #222638);
      }
      .user-management-page .user-kpi[data-user-kpi-tone="emerald"] {
        border-color: #287363;
        background: linear-gradient(145deg, #16463f, #172c3a);
      }
      .user-management-page .user-kpi[data-user-kpi-tone="sky"] {
        border-color: #345d8d;
        background: linear-gradient(145deg, #1c385e, #17263f);
      }
      .user-management-page .user-kpi[data-user-kpi-tone="violet"] {
        border-color: #665092;
        background: linear-gradient(145deg, #392959, #24243e);
      }
      .user-management-page .user-kpi[data-user-kpi-tone="rose"] {
        border-color: #7a4055;
        background: linear-gradient(145deg, #3b2436, #25243a);
      }
      .user-management-page .user-kpi-label { color: #c3cfdd; }
      .user-management-page .user-kpi-value { color: #fff; }
      .user-management-page .user-kpi-note { color: #c0ccdc; }
      .user-management-page .user-kpi-icon {
        display: grid;
        width: 2.75rem;
        height: 2.75rem;
        flex: none;
        place-items: center;
        border: 1px solid currentColor;
        border-radius: .65rem;
        background: rgba(255, 255, 255, .08);
        color: #f4c95d;
      }
      .user-management-page .user-kpi-icon svg { width: 1.1rem; height: 1.1rem; }
      .user-management-page [data-user-kpi-tone="emerald"] .user-kpi-icon { color: #55d6a6; }
      .user-management-page [data-user-kpi-tone="sky"] .user-kpi-icon { color: #69aefb; }
      .user-management-page [data-user-kpi-tone="violet"] .user-kpi-icon { color: #c49aff; }
      .user-management-page [data-user-kpi-tone="rose"] .user-kpi-icon { color: #ff8ea1; }
      .user-management-page [data-user-kpi-tone="emerald"] .user-kpi-status {
        border-color: #27856d;
        background: #174b41;
        color: #8af0c8;
      }
      .user-management-page [data-user-kpi-tone="rose"] .user-kpi-status {
        border-color: #a54f5e;
        background: #542c39;
        color: #ffb1bd;
      }
      /* Custom subtle scrollbars for tables and drawers */
      .user-management-page ::-webkit-scrollbar {
        width: 6px;
        height: 6px;
      }
      .user-management-page ::-webkit-scrollbar-track {
        background: transparent;
      }
      .user-management-page ::-webkit-scrollbar-thumb {
        background: #cbd5e1;
        border-radius: 9999px;
      }
      .user-management-page ::-webkit-scrollbar-thumb:hover {
        background: #94a3b8;
      }
      /* Shimmer loading skeleton */
      @keyframes pulseSubtle {
        0%,
        100% {
          opacity: 1;
        }
        50% {
          opacity: 0.45;
        }
      }
      .user-management-page .skeleton-pulse {
        animation: pulseSubtle 1.5s cubic-bezier(0.4, 0, 0.6, 1) infinite;
      }
    </style>
@endpush

@section('content')
    <div class="user-management-page space-y-6">
        <!-- 3. Dynamic Summary Statistics Row (6 Cards) -->
        <section
          aria-label="Account Summary Statistics"
          class="grid grid-cols-2 sm:grid-cols-3 xl:grid-cols-6 gap-3.5"
        >
          <!-- Total Users -->
          <div
            class="surface-card user-kpi flex flex-col justify-between"
            data-user-kpi-tone="gold"
          >
            <div class="flex items-center justify-between">
              <span class="user-kpi-label text-xs font-medium uppercase tracking-wider"
                >Total Users</span
              >
              <span class="user-kpi-icon" aria-hidden="true">
                <svg fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2" />
                  <circle cx="9" cy="7" r="4" />
                  <path stroke-linecap="round" stroke-linejoin="round" d="M23 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75" />
                </svg>
              </span>
            </div>
            <div class="mt-3 flex items-baseline justify-between">
              <span
                id="statTotal"
                class="user-kpi-value text-2xl font-bold tabular-nums"
                >{{ number_format($summary['total']) }}</span
              >
              <span class="user-kpi-note text-[11px]">All roles</span>
            </div>
          </div>

          <!-- Administrators -->
          <div
            class="surface-card user-kpi flex flex-col justify-between"
            data-user-kpi-tone="amber"
          >
            <div class="flex items-center justify-between">
              <span class="user-kpi-label text-xs font-medium uppercase tracking-wider"
                >Administrators</span
              >
              <span class="user-kpi-icon" aria-hidden="true">
                <svg fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M12 15l2 2 4-4" />
                  <path stroke-linecap="round" stroke-linejoin="round" d="M12 22s8-4 8-11V5l-8-3-8 3v6c0 7 8 11 8 11z" />
                </svg>
              </span>
            </div>
            <div class="mt-3 flex items-baseline justify-between">
              <span
                id="statAdmins"
                class="user-kpi-value text-2xl font-bold tabular-nums"
                >{{ number_format($summary['administrators']) }}</span
              >
              <span class="user-kpi-note text-[11px] font-medium">System</span>
            </div>
          </div>

          <!-- Agents -->
          <div
            class="surface-card user-kpi flex flex-col justify-between"
            data-user-kpi-tone="sky"
          >
            <div class="flex items-center justify-between">
              <span class="user-kpi-label text-xs font-medium uppercase tracking-wider"
                >Agents</span
              >
              <span class="user-kpi-icon" aria-hidden="true">
                <svg fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                  <rect x="3" y="7" width="18" height="13" rx="2" />
                  <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V5a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2M3 12h18m-11 0v2h4v-2" />
                </svg>
              </span>
            </div>
            <div class="mt-3 flex items-baseline justify-between">
              <span
                id="statAgents"
                class="user-kpi-value text-2xl font-bold tabular-nums"
                >{{ number_format($summary['agents']) }}</span
              >
              <span class="user-kpi-note text-[11px]">Advisory</span>
            </div>
          </div>

          <!-- Customers -->
          <div
            class="surface-card user-kpi flex flex-col justify-between"
            data-user-kpi-tone="violet"
          >
            <div class="flex items-center justify-between">
              <span class="user-kpi-label text-xs font-medium uppercase tracking-wider"
                >Customers</span
              >
              <span class="user-kpi-icon" aria-hidden="true">
                <svg fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M16 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2" />
                  <circle cx="10" cy="7" r="4" />
                  <path stroke-linecap="round" stroke-linejoin="round" d="M20 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75" />
                </svg>
              </span>
            </div>
            <div class="mt-3 flex items-baseline justify-between">
              <span
                id="statCustomers"
                class="user-kpi-value text-2xl font-bold tabular-nums"
                >{{ number_format($summary['customers']) }}</span
              >
              <span class="user-kpi-note text-[11px]">Clients</span>
            </div>
          </div>

          <!-- Active Users -->
          <div
            class="surface-card user-kpi flex flex-col justify-between"
            data-user-kpi-tone="emerald"
          >
            <div class="flex items-center justify-between">
              <span class="user-kpi-label text-xs font-medium uppercase tracking-wider"
                >Active Users</span
              >
              <span class="user-kpi-icon" aria-hidden="true">
                <svg fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                  <circle cx="12" cy="12" r="9" />
                  <path stroke-linecap="round" stroke-linejoin="round" d="m8 12 2.5 2.5L16 9" />
                </svg>
              </span>
            </div>
            <div class="mt-3 flex items-baseline justify-between">
              <span
                id="statActive"
                class="user-kpi-value text-2xl font-bold tabular-nums"
                >{{ number_format($summary['active']) }}</span
              >
              <span
                class="user-kpi-status rounded border px-1.5 py-0.5 text-[11px] font-medium"
                >Enabled</span
              >
            </div>
          </div>

          <!-- Inactive Users -->
          <div
            class="surface-card user-kpi flex flex-col justify-between"
            data-user-kpi-tone="rose"
          >
            <div class="flex items-center justify-between">
              <span class="user-kpi-label text-xs font-medium uppercase tracking-wider"
                >Inactive Users</span
              >
              <span class="user-kpi-icon" aria-hidden="true">
                <svg fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                  <circle cx="12" cy="12" r="9" />
                  <path stroke-linecap="round" stroke-linejoin="round" d="m9 9 6 6m0-6-6 6" />
                </svg>
              </span>
            </div>
            <div class="mt-3 flex items-baseline justify-between">
              <span
                id="statInactive"
                class="user-kpi-value text-2xl font-bold tabular-nums"
                >{{ number_format($summary['inactive']) }}</span
              >
              <span
                class="user-kpi-status rounded border px-1.5 py-0.5 text-[11px] font-medium"
                >Suspended</span
              >
            </div>
          </div>
        </section>

        <!-- Main User Directory Card (Search/Filters + Table + Pagination) -->
        <section
          class="surface-card overflow-hidden"
        >
            @php($hasActiveFilters = filled($filters['search'] ?? null) || filled($filters['role'] ?? null) || filled($filters['status'] ?? null) || filled($filters['verified'] ?? null))
          <!-- 4. Search & Filtering Controls -->
          <form
            method="GET"
            action="{{ route('role.user-management') }}"
            id="userFiltersForm"
            class="p-4 sm:p-5 border-b border-semantic-border bg-luxe-bg/70"
          >
            <div
              class="flex flex-col lg:flex-row lg:items-center justify-between gap-3.5"
            >
              <!-- Search Input -->
              <div class="relative flex-1 max-w-md">
                <div
                  class="pointer-events-none absolute inset-y-0 left-0 pl-3.5 flex items-center text-slate-400"
                >
                  <svg
                    class="w-4 h-4"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="2"
                    viewBox="0 0 24 24"
                  >
                    <circle cx="11" cy="11" r="8" />
                    <line
                      x1="21"
                      y1="21"
                      x2="16.65"
                      y2="16.65"
                      stroke-linecap="round"
                    />
                  </svg>
                </div>
                <input
                  id="searchInput"
                  type="text"
                  name="search"
                  value="{{ $filters['search'] ?? '' }}"
                  autocomplete="off"
                  placeholder="Search by name, email, or phone number..."
                  aria-label="Search users by name, email, or phone number"
                  class="input-control py-2 pl-10 pr-4"
                />
              </div>

              <!-- Role Filter, Status Filter, Clear Action & Refresh/Loading Preview -->
              <div class="flex flex-wrap items-center gap-2.5">
                <!-- Role Filter -->
                <div class="flex items-center gap-1.5">
                  <label for="roleFilter" class="sr-only">Filter by Role</label>
                  <select
                    id="roleFilter"
                    name="role"
                    onchange="this.form.submit()"
                    class="input-control w-auto py-2 pl-3 pr-8 font-medium"
                  >
                    <option value="">All Roles</option>
                    @foreach ($roles as $role)
                      <option
                        value="{{ $role->id }}"
                        @selected((string) ($filters['role'] ?? '') === (string) $role->id)
                      >{{ \Illuminate\Support\Str::headline($role->name) }}</option>
                    @endforeach
                  </select>
                </div>

                <!-- Account Status Filter -->
                <div class="flex items-center gap-1.5">
                  <label for="statusFilter" class="sr-only"
                    >Filter by Account Status</label
                  >
                  <select
                    id="statusFilter"
                    name="status"
                    onchange="this.form.submit()"
                    class="input-control w-auto py-2 pl-3 pr-8 font-medium"
                  >
                    <option value="">All Statuses</option>
                    <option value="active" @selected(($filters['status'] ?? '') === 'active')>Active</option>
                    <option value="inactive" @selected(($filters['status'] ?? '') === 'inactive')>Inactive</option>
                  </select>
                </div>

                <div class="flex items-center gap-1.5">
                  <label for="verifiedFilter" class="sr-only">Filter by email verification</label>
                  <select
                    id="verifiedFilter"
                    name="verified"
                    onchange="this.form.submit()"
                    class="input-control w-auto py-2 pl-3 pr-8 font-medium"
                  >
                    <option value="">Any Email Status</option>
                    <option value="verified" @selected(($filters['verified'] ?? '') === 'verified')>Verified</option>
                    <option value="unverified" @selected(($filters['verified'] ?? '') === 'unverified')>Unverified</option>
                  </select>
                </div>

                <input type="hidden" name="sort" value="{{ $filters['sort'] ?? 'created_at' }}" />
                <input type="hidden" name="direction" value="{{ $filters['direction'] ?? 'desc' }}" />
                <input type="hidden" name="per_page" value="{{ $filters['per_page'] ?? 8 }}" />

                <!-- Clear Filters Button -->
                <button
                  id="clearFiltersBtn"
                  type="button"
                  onclick="window.location.href='{{ route('role.user-management') }}'"
                  @disabled(!$hasActiveFilters)
                  class="btn-secondary px-3 text-xs disabled:pointer-events-none disabled:opacity-50"
                >
                  <svg
                    class="w-3.5 h-3.5"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="2"
                    viewBox="0 0 24 24"
                  >
                    <path
                      stroke-linecap="round"
                      stroke-linejoin="round"
                      d="M6 18L18 6M6 6l12 12"
                    />
                  </svg>
                  <span>Clear filters</span>
                </button>

                <a
                  href="{{ request()->fullUrl() }}"
                  title="Refresh user records"
                  class="btn-secondary px-3 text-xs"
                >
                  <svg
                    class="w-3.5 h-3.5"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="2"
                    viewBox="0 0 24 24"
                  >
                    <path
                      stroke-linecap="round"
                      stroke-linejoin="round"
                      d="M23 4v6h-6M1 20v-6h6"
                    />
                    <path
                      stroke-linecap="round"
                      stroke-linejoin="round"
                      d="M3.51 9a9 9 0 0 1 14.85-3.36L23 10M1 14l4.64 4.36A9 9 0 0 0 20.49 15"
                    />
                  </svg>
                  <span class="hidden sm:inline">Refresh</span>
                </a>
              </div>
            </div>

            <!-- Active Filter Summary Strip -->
            <div
              id="activeFilterStrip"
              @class(['mt-3 pt-3 border-t border-slate-200/80 flex items-center justify-between text-xs text-slate-600' => $hasActiveFilters, 'hidden' => !$hasActiveFilters])
            >
              <span id="filterSummaryText">Showing {{ number_format($users->total()) }} matching users</span>
              <a href="{{ route('role.user-management') }}" class="font-medium text-semantic-brand-text hover:underline">
                Reset all
              </a>
            </div>
          </form>

          <!-- 5. Main User Data Table -->
          <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse min-w-[980px]">
              <thead>
                <tr
                  class="border-b border-semantic-border bg-luxe-bg text-[11px] font-semibold uppercase tracking-wider text-slate-500"
                >
                  <th scope="col" class="py-3.5 pl-5 pr-3 w-[27%]">User</th>
                  <th scope="col" class="py-3.5 px-3 w-[14%]">Phone</th>
                  <th scope="col" class="py-3.5 px-3 w-[11%]">Role</th>
                  <th scope="col" class="py-3.5 px-3 w-[11%] whitespace-nowrap">
                    Account Status
                  </th>
                  <th scope="col" class="py-3.5 px-3 w-[15%] whitespace-nowrap">
                    Property Count
                  </th>
                  <th scope="col" class="py-3.5 px-3 w-[11%] whitespace-nowrap">
                    Registered Date
                  </th>
                  <th scope="col" class="py-3.5 pl-3 pr-5 text-right w-[11%]">
                    Actions
                  </th>
                </tr>
              </thead>
              <tbody
                id="userTableBody"
                class="divide-y divide-slate-200/80 text-sm bg-white"
              >
                @foreach ($users as $user)
                  <tr class="hover:bg-luxe-bg transition-colors group">
                    <td class="py-3.5 pl-5 pr-3 max-w-[280px]">
                      <div class="flex items-center gap-3 min-w-0">
                        @if ($user->profileImage())
                          <img
                            src="{{ route('profile.image', ['user' => $user]) }}"
                            alt="{{ $user->name }}"
                            class="w-9 h-9 rounded-full object-cover border border-slate-200 shrink-0"
                          />
                        @else
                          <span class="w-9 h-9 rounded-full bg-[#0F172A] text-[#C6A15B] border border-[#C6A15B]/40 font-semibold flex items-center justify-center shrink-0">
                            {{ strtoupper(substr($user->name ?: $user->email, 0, 1)) }}
                          </span>
                        @endif
                        <div class="min-w-0 flex-1">
                          <div class="font-semibold text-[#0F172A] truncate" title="{{ $user->name }}">{{ $user->name ?: '—' }}</div>
                          <div class="text-xs text-slate-500 truncate" title="{{ $user->email }}">{{ $user->email }}</div>
                        </div>
                      </div>
                    </td>
                    <td class="py-3.5 px-3 whitespace-nowrap text-sm">
                      @if ($user->phone)
                        <span class="tabular-nums text-slate-700 font-medium">{{ $user->phone }}</span>
                      @else
                        <span class="italic text-slate-400 text-xs">Not provided</span>
                      @endif
                    </td>
                    <td class="py-3.5 px-3">
                      <div class="flex flex-wrap gap-1">
                        @forelse ($user->roles as $role)
                          <span class="inline-flex items-center gap-1.5 whitespace-nowrap rounded-full border border-semantic-brand/40 bg-semantic-brand/10 px-2.5 py-0.5 text-xs font-semibold text-semantic-brand-text">
                            {{ \Illuminate\Support\Str::headline($role->name) }}
                          </span>
                        @empty
                          <span class="italic text-slate-400 text-xs">No role</span>
                        @endforelse
                      </div>
                    </td>
                    <td class="py-3.5 px-3 whitespace-nowrap">
                      <x-crud.status-badge :active="$user->is_active" />
                    </td>
                    <td class="py-3.5 px-3 whitespace-nowrap text-xs text-slate-600">
                      @if ($user->roles->contains('name', 'Agent'))
                        <span class="inline-flex min-w-8 items-center justify-center rounded-full border border-[#E8D9B6] bg-[#FBF8EF] px-2 py-1 font-semibold tabular-nums text-[#8A6B2F]">
                          {{ number_format((int) $user->assigned_properties_count) }}
                        </span>
                      @else
                        <span class="text-slate-400">—</span>
                      @endif
                    </td>
                    <td class="py-3.5 px-3 whitespace-nowrap text-xs text-slate-600 tabular-nums font-medium">
                      {{ $user->created_at?->format('M j, Y') ?? '—' }}
                    </td>
                    <td class="py-3.5 pl-3 pr-5 whitespace-nowrap text-right">
                      <div class="flex items-center justify-end gap-2">
                        @if ($canAssignAgentRole
                          && $user->roles->contains('name', \App\Support\CustomerRole::NAME)
                          && ! $user->roles->contains('name', 'Agent'))
                          @can('update', $user)
                            <form
                              method="POST"
                              action="{{ route('role.users.assign-agent', ['roleSlug' => request()->route('roleSlug'), 'user' => $user]) }}"
                              onsubmit="return confirm('Change this customer role to Agent?')"
                            >
                              @csrf
                              <button
                                type="submit"
                                title="Assign as Agent"
                                aria-label="Assign as Agent"
                                class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-amber-200 bg-amber-50 text-amber-700 transition-colors hover:bg-amber-100"
                              >
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                  <path stroke-linecap="round" stroke-linejoin="round" d="M15 19.125a7.5 7.5 0 0 0-13.5 0M8.25 11.25a4.125 4.125 0 1 0 0-8.25 4.125 4.125 0 0 0 0 8.25ZM19.5 8.25v6m3-3h-6" />
                                </svg>
                              </button>
                            </form>
                          @endcan
                        @endif
                        <button
                          type="button"
                          data-user-id="{{ $user->id }}"
                          onclick="openUserDetailDrawer(this.dataset.userId)"
                          title="View Details"
                          aria-label="View Details"
                          class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-600 transition-colors hover:bg-slate-50 hover:text-slate-900"
                        >
                          <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12s3.5-6.75 9.75-6.75S21.75 12 21.75 12 18.25 18.75 12 18.75 2.25 12 2.25 12Z" />
                            <circle cx="12" cy="12" r="3" />
                          </svg>
                        </button>
                        @can($user->is_active ? 'deactivate' : 'activate', $user)
                          <button
                            type="button"
                            data-status-action="{{ route($user->is_active ? 'role.users.deactivate' : 'role.users.activate', ['user' => $user]) }}"
                            data-user-name="{{ $user->name }}"
                            data-user-email="{{ $user->email }}"
                            data-user-roles="{{ $user->roles->pluck('name')->map(fn ($name) => \Illuminate\Support\Str::headline($name))->implode(', ') }}"
                            data-is-active="{{ $user->is_active ? '1' : '0' }}"
                            onclick="openConfirmModal(this)"
                            title="{{ $user->is_active ? 'Deactivate' : 'Activate' }}"
                            aria-label="{{ $user->is_active ? 'Deactivate' : 'Activate' }}"
                            class="{{ $user->is_active ? 'inline-flex h-8 w-8 items-center justify-center rounded-lg border border-red-200 bg-red-50 text-red-600 transition-colors hover:bg-red-100' : 'inline-flex h-8 w-8 items-center justify-center rounded-lg border border-emerald-200 bg-emerald-50 text-emerald-700 transition-colors hover:bg-emerald-100' }}"
                          >
                            @if ($user->is_active)
                              <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                <circle cx="12" cy="12" r="9.75" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="m5.1 5.1 13.8 13.8" />
                              </svg>
                            @else
                              <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m5 12.75 4.5 4.5L19 7.5" />
                              </svg>
                            @endif
                          </button>
                        @endcan
                      </div>
                    </td>
                  </tr>
                @endforeach
              </tbody>
            </table>
          </div>

          @if ($users->isEmpty())
            <div id="emptyStateContainer" class="py-16 px-6 text-center bg-white">
              <div class="mx-auto w-12 h-12 rounded-full bg-slate-100 border border-slate-200 flex items-center justify-center text-slate-500 mb-3">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                  <circle cx="11" cy="11" r="8" />
                  <line x1="21" y1="21" x2="16.65" y2="16.65" stroke-linecap="round" />
                </svg>
              </div>
              <h3 class="text-base font-semibold text-[#0F172A]">No matching user accounts found</h3>
              <p class="text-sm text-slate-500 max-w-md mx-auto mt-1">
                No user accounts matched the current search or filter criteria.
              </p>
              @if ($hasActiveFilters)
                <a href="{{ route('role.user-management') }}" class="btn-primary mt-4">
                  Reset all filters
                </a>
              @endif
            </div>
          @endif

          <!-- Pagination Bar -->
          <div
            id="paginationBar"
            @class(['px-4 sm:px-5 py-3.5 border-t border-semantic-border bg-luxe-bg flex flex-col sm:flex-row items-center justify-between gap-3 text-xs text-slate-600', 'hidden' => $users->isEmpty()])
          >
            <div class="flex items-center gap-3">
              <span
                id="paginationInfo"
                class="tabular-nums font-medium text-slate-700"
                >Showing {{ $users->firstItem() ?? 0 }}–{{ $users->lastItem() ?? 0 }} of {{ number_format($users->total()) }} users</span
              >
              <form method="GET" action="{{ route('role.user-management') }}" class="flex items-center gap-1.5 border-l border-slate-300 pl-3">
                @foreach (['search', 'role', 'status', 'verified', 'sort', 'direction'] as $queryKey)
                  @if (filled($filters[$queryKey] ?? null))
                    <input type="hidden" name="{{ $queryKey }}" value="{{ $filters[$queryKey] }}" />
                  @endif
                @endforeach
                <label for="pageSizeSelect" class="text-slate-500">Rows:</label>
                <select
                  id="pageSizeSelect"
                  name="per_page"
                  onchange="this.form.submit()"
                  class="bg-white border border-slate-300 rounded px-2 py-1 text-xs font-medium text-slate-700 focus:outline-none focus:border-[#0F172A]"
                >
                  <option value="8" @selected((int) ($filters['per_page'] ?? 8) === 8)>8</option>
                  <option value="10" @selected((int) ($filters['per_page'] ?? 8) === 10)>10</option>
                  <option value="15" @selected((int) ($filters['per_page'] ?? 8) === 15)>15</option>
                </select>
              </form>
            </div>

            <div id="paginationControls" class="flex items-center gap-1.5">
              @if ($users->hasPages())
                @if ($users->onFirstPage())
                  <span aria-disabled="true" class="px-2.5 py-1.5 rounded border border-slate-300 bg-white text-slate-400 font-medium cursor-not-allowed">Previous</span>
                @else
                  <a href="{{ $users->previousPageUrl() }}" class="px-2.5 py-1.5 rounded border border-slate-300 bg-white text-slate-700 font-medium hover:bg-slate-50">Previous</a>
                @endif
                @php($pageStart = max(1, $users->currentPage() - 2))
                @php($pageEnd = min($users->lastPage(), $users->currentPage() + 2))
                @foreach ($users->getUrlRange($pageStart, $pageEnd) as $page => $url)
                  <a
                    href="{{ $url }}"
                    @if ($page === $users->currentPage()) aria-current="page" @endif
                    class="w-8 py-1.5 rounded border text-center font-semibold tabular-nums transition-colors {{ $page === $users->currentPage() ? 'bg-[#0F172A] text-white border-[#0F172A]' : 'bg-white text-slate-700 border-slate-300 hover:bg-slate-50' }}"
                  >{{ $page }}</a>
                @endforeach
                @if ($users->hasMorePages())
                  <a href="{{ $users->nextPageUrl() }}" class="px-2.5 py-1.5 rounded border border-slate-300 bg-white text-slate-700 font-medium hover:bg-slate-50">Next</a>
                @else
                  <span aria-disabled="true" class="px-2.5 py-1.5 rounded border border-slate-300 bg-white text-slate-400 font-medium cursor-not-allowed">Next</span>
                @endif
              @endif
            </div>
          </div>
        </section>
    <!-- 6A. User Details Slide-Over Drawer -->
    <div
      id="userDetailOverlay"
      class="fixed inset-0 z-50 hidden"
      aria-labelledby="drawerTitle"
      role="dialog"
      aria-modal="true"
    >
      <!-- Backdrop -->
      <div
        onclick="closeUserDetailDrawer()"
        class="fixed inset-0 bg-slate-950/50 transition-opacity"
      ></div>

      <!-- Drawer Panel -->
      <div class="fixed inset-y-0 right-0 max-w-full flex pl-10">
        <div
          class="w-screen max-w-xl bg-white border-l border-slate-200 flex flex-col h-full overflow-hidden"
        >
          <!-- Drawer Header -->
          <div
            class="px-6 py-4 bg-luxe-primary text-white flex items-center justify-between shrink-0"
          >
            <div class="flex items-center gap-2.5">
              <span class="w-2 h-2 rounded-full bg-luxe-accent"></span>
              <h2
                id="drawerTitle"
                class="text-base font-semibold tracking-tight"
              >
                Account Record Details
              </h2>
            </div>
            <button
              onclick="closeUserDetailDrawer()"
              class="p-1.5 rounded-md text-slate-400 hover:text-white hover:bg-slate-800 transition-colors"
              aria-label="Close details"
            >
              <svg
                class="w-5 h-5"
                fill="none"
                stroke="currentColor"
                stroke-width="2"
                viewBox="0 0 24 24"
              >
                <path
                  stroke-linecap="round"
                  stroke-linejoin="round"
                  d="M6 18L18 6M6 6l12 12"
                />
              </svg>
            </button>
          </div>

          <!-- Drawer Scrollable Body -->
          <div
            id="userDetailContent"
            class="flex-1 overflow-y-auto p-6 space-y-6"
          >
            <!-- Dynamically populated -->
          </div>

          <!-- Drawer Footer Actions -->
          <div
            id="userDetailFooter"
            class="px-6 py-4 bg-luxe-bg border-t border-semantic-border flex items-center justify-between gap-3 shrink-0"
          >
            <!-- Dynamically populated -->
          </div>
        </div>
      </div>
    </div>

    @foreach ($users as $user)
      <template id="userDetails{{ $user->id }}" data-user-name="{{ $user->name }}">
        <div class="space-y-6" data-drawer-content>
          <section class="surface-card p-4 flex items-center gap-4">
            @if ($user->profileImage())
              <img src="{{ route('profile.image', ['user' => $user]) }}" alt="{{ $user->name }}" class="w-14 h-14 rounded-full object-cover border border-slate-200" />
            @else
              <span class="w-14 h-14 rounded-full bg-[#0F172A] text-[#C6A15B] border border-[#C6A15B]/40 font-semibold text-base flex items-center justify-center">
                {{ strtoupper(substr($user->name ?: $user->email, 0, 1)) }}
              </span>
            @endif
            <div class="min-w-0 flex-1">
              <div class="flex flex-wrap items-center gap-2">
                <span class="text-xs font-mono font-semibold text-semantic-brand-text bg-semantic-brand/10 border border-semantic-brand/40 px-2 py-0.5 rounded-full tabular-nums">ID {{ $user->id }}</span>
                @if ($user->is_active)
                  <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-xs font-medium bg-emerald-50 text-emerald-700 border border-emerald-200">Active</span>
                @else
                  <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-xs font-medium bg-red-50 text-red-700 border border-red-200">Inactive</span>
                @endif
              </div>
              <h3 class="text-lg font-bold text-[#0F172A] mt-1.5 break-words">{{ $user->name ?: '—' }}</h3>
              <p class="text-sm text-slate-500 break-all">{{ $user->email }}</p>
            </div>
          </section>

          <section>
            <h4 class="text-xs font-semibold uppercase tracking-wider text-slate-500 mb-3">Account &amp; Identity Details</h4>
            <dl class="grid grid-cols-1 sm:grid-cols-2 gap-3.5 text-sm">
              <div class="p-3 rounded-md border border-slate-200 bg-white">
                <dt class="text-xs text-slate-500">Phone Number</dt>
                <dd class="mt-1 font-medium text-[#0F172A]">{{ $user->phone ?: 'Not provided' }}</dd>
              </div>
              <div class="p-3 rounded-md border border-slate-200 bg-white">
                <dt class="text-xs text-slate-500">Email Verification</dt>
                <dd class="mt-1 font-medium {{ $user->email_verified_at ? 'text-emerald-700' : 'text-amber-700' }}">
                  {{ $user->email_verified_at ? 'Verified' : 'Unverified' }}
                  @if ($user->email_verified_at)
                    <span class="block text-xs text-slate-500">{{ $user->email_verified_at->format('M j, Y H:i') }}</span>
                  @endif
                </dd>
              </div>
              <div class="p-3 rounded-md border border-slate-200 bg-white">
                <dt class="text-xs text-slate-500">Account Source</dt>
                <dd class="mt-1 font-medium text-[#0F172A]">{{ $user->account_source ? \Illuminate\Support\Str::headline($user->account_source) : '—' }}</dd>
              </div>
              <div class="p-3 rounded-md border border-slate-200 bg-white">
                <dt class="text-xs text-slate-500">Created By</dt>
                <dd class="mt-1 font-medium text-[#0F172A]">{{ $user->createdBy?->name ?? '—' }}</dd>
              </div>
              <div class="p-3 rounded-md border border-slate-200 bg-white">
                <dt class="text-xs text-slate-500">Registered Date</dt>
                <dd class="mt-1 font-medium text-[#0F172A] tabular-nums">{{ $user->created_at?->format('M j, Y H:i') ?? '—' }}</dd>
              </div>
              <div class="p-3 rounded-md border border-slate-200 bg-white">
                <dt class="text-xs text-slate-500">Last Updated</dt>
                <dd class="mt-1 font-medium text-[#0F172A] tabular-nums">{{ $user->updated_at?->format('M j, Y H:i') ?? '—' }}</dd>
              </div>
            </dl>
          </section>

          <section>
            <h4 class="text-xs font-semibold uppercase tracking-wider text-slate-500 mb-3">Assigned Roles</h4>
            <div class="flex flex-wrap gap-2">
              @forelse ($user->roles as $role)
                <span class="inline-flex rounded-md bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-700">{{ \Illuminate\Support\Str::headline($role->name) }}</span>
              @empty
                <span class="text-sm text-slate-500">No roles assigned.</span>
              @endforelse
            </div>
          </section>

          @php($effectivePermissions = $user->getAllPermissions()->where('guard_name', 'web')->unique('id')->sortBy('name'))
          <section>
            <div class="flex items-center justify-between mb-3">
              <h4 class="text-xs font-semibold uppercase tracking-wider text-slate-500">Effective Permissions</h4>
              <span class="text-xs text-slate-400">{{ $effectivePermissions->count() }}</span>
            </div>
            @if ($effectivePermissions->isNotEmpty())
              <ul class="space-y-2">
                @foreach ($effectivePermissions as $permission)
                  @php($inheritedRoles = $user->roles->filter(fn ($role) => $role->permissions->contains('id', $permission->id))->pluck('name'))
                  <li class="rounded-md border border-slate-200 bg-white px-3 py-2">
                    <span class="block break-words text-sm font-medium text-slate-700">{{ $permission->name }}</span>
                    <span class="mt-0.5 block text-xs text-slate-500">
                      {{ $inheritedRoles->isNotEmpty() ? 'Via '. $inheritedRoles->map(fn ($role) => \Illuminate\Support\Str::headline($role))->join(', ') : 'Direct assignment' }}
                    </span>
                  </li>
                @endforeach
              </ul>
            @else
              <p class="rounded-md border border-dashed border-slate-200 px-4 py-6 text-center text-sm text-slate-500">No effective web permissions.</p>
            @endif
          </section>

          <section>
            <div class="flex items-center justify-between mb-3">
              <h4 class="text-xs font-semibold uppercase tracking-wider text-slate-500">Status History</h4>
              <span class="text-[11px] text-slate-400">{{ $user->statusHistory->count() }} records</span>
            </div>
            @if ($user->statusHistory->isNotEmpty())
              <div class="rounded-lg border border-slate-200 bg-white divide-y divide-slate-100">
                @foreach ($user->statusHistory as $history)
                  <div class="p-3">
                    <div class="flex flex-wrap items-center justify-between gap-1">
                      <span class="text-xs font-semibold {{ $history->new_status ? 'text-emerald-700' : 'text-red-700' }}">
                        {{ $history->new_status ? 'Activated' : 'Deactivated' }}
                      </span>
                      <span class="text-[11px] text-slate-400 tabular-nums">{{ $history->created_at?->format('M j, Y H:i') ?? '—' }}</span>
                    </div>
                    <p class="mt-1 text-xs text-slate-600">Actor: {{ $history->changedBy?->name ?? 'System' }}</p>
                    <p class="mt-1 text-xs text-slate-500">Reason: {{ $history->reason ?: '—' }}</p>
                  </div>
                @endforeach
              </div>
            @else
              <p class="rounded-md border border-dashed border-slate-200 px-4 py-6 text-center text-sm text-slate-500">No status changes recorded.</p>
            @endif
          </section>
        </div>
        <div class="flex items-center justify-between gap-3" data-drawer-footer>
          <button type="button" onclick="closeUserDetailDrawer()" class="btn-secondary px-3 text-xs">Close</button>
          @can($user->is_active ? 'deactivate' : 'activate', $user)
            <button
              type="button"
              data-status-action="{{ route($user->is_active ? 'role.users.deactivate' : 'role.users.activate', ['user' => $user]) }}"
              data-user-name="{{ $user->name }}"
              data-user-email="{{ $user->email }}"
              data-user-roles="{{ $user->roles->pluck('name')->map(fn ($name) => \Illuminate\Support\Str::headline($name))->implode(', ') }}"
              data-is-active="{{ $user->is_active ? '1' : '0' }}"
              onclick="openConfirmModal(this)"
              class="px-4 py-2 rounded-md text-xs font-semibold text-white {{ $user->is_active ? 'bg-red-700 hover:bg-red-800' : 'bg-emerald-700 hover:bg-emerald-800' }} transition-colors"
            >{{ $user->is_active ? 'Deactivate Account' : 'Activate Account' }}</button>
          @endcan
        </div>
      </template>
    @endforeach

    <!-- 6B. Account Activation / Deactivation Confirmation Dialog -->
    <div
      id="statusConfirmModal"
      class="fixed inset-0 z-50 hidden items-center justify-center p-4"
      role="dialog"
      aria-modal="true"
      aria-labelledby="confirmModalTitle"
    >
      <!-- Backdrop -->
      <div
        onclick="closeConfirmModal()"
        class="fixed inset-0 bg-slate-950/60 transition-opacity"
      ></div>

      <!-- Modal Card -->
      <form id="statusChangeForm" method="POST" action="">
        @csrf
        <div
          class="relative bg-white rounded-lg border border-slate-200 max-w-md w-full overflow-hidden z-10"
        >
        <div class="p-6">
          <div class="flex items-start gap-3.5">
            <div
              id="confirmModalIconWrap"
              class="w-10 h-10 rounded-full flex items-center justify-center shrink-0 border"
            >
              <!-- Icon injected dynamically -->
            </div>
            <div class="min-w-0 flex-1">
              <h3
                id="confirmModalTitle"
                class="text-base font-bold text-[#0F172A]"
              >
                Confirm Account Status Change
              </h3>
              <p
                id="confirmModalSubtitle"
                class="text-xs text-slate-500 mt-0.5"
              >
                Administrative Governance Action
              </p>
            </div>
          </div>

          <!-- Target User Summary Box -->
          <div
            id="confirmTargetCard"
            class="mt-4 p-3.5 rounded-lg bg-luxe-bg border border-semantic-border flex items-center justify-between gap-3"
          >
            <div class="min-w-0">
              <div id="confirmUserName" class="text-sm font-semibold text-[#0F172A] truncate"></div>
              <div id="confirmUserEmail" class="text-xs text-slate-500 truncate"></div>
            </div>
            <div class="flex flex-col items-end gap-1 shrink-0 text-right">
              <span id="confirmUserRoles" class="text-xs font-medium text-slate-700"></span>
              <span id="confirmUserStatus" class="text-xs text-slate-500"></span>
            </div>
          </div>

          <!-- Impact & Preservation Explanation -->
          <div
            id="confirmExplanationBox"
            class="mt-4 text-sm text-slate-600 space-y-2 leading-relaxed"
          >
            <p id="confirmExplanation" class="text-slate-700 font-medium"></p>
            <p id="confirmPreservation" class="p-3 rounded bg-slate-50 border border-slate-200 text-xs text-slate-600"></p>
          </div>

          <!-- Optional Audit Reason Note -->
          <div class="mt-4">
            <label
              for="auditReasonInput"
              class="block text-xs font-semibold text-slate-700 mb-1"
            >
              Administrative Audit Note
              <span class="font-normal text-slate-400">(Optional)</span>
            </label>
            <input
              id="auditReasonInput"
              name="reason"
              type="text"
              maxlength="1000"
              placeholder="e.g., Seasonal leave, role reassignment, or verification completed..."
              class="input-control py-2"
            />
          </div>
        </div>

        <!-- Modal Footer -->
        <div
          class="px-6 py-3.5 bg-luxe-bg border-t border-semantic-border flex items-center justify-end gap-2.5"
        >
          <button
            type="button"
            onclick="closeConfirmModal()"
            class="btn-secondary"
          >
            Cancel
          </button>
          <button
            id="confirmActionBtn"
            type="submit"
            class="px-4 py-2 rounded-md text-sm font-semibold text-white transition-colors"
          >
            Confirm
          </button>
        </div>
        </div>
      </form>
    </div>

    <!-- Non-Intrusive Toast Notification -->
    <div
      id="toastContainer"
      class="fixed bottom-5 right-5 z-50 flex flex-col gap-2 pointer-events-none"
    ></div>
    @if ($errors->any())
      <span id="serverFeedback" hidden data-type="warning">{{ $errors->first() }}</span>
    @endif
    </div>
@endsection

@section('scripts')
    <script>
      function openUserDetailDrawer(userId) {
        const template = document.getElementById("userDetails" + userId);
        if (!template) return;

        const content = template.content.querySelector("[data-drawer-content]");
        const footer = template.content.querySelector("[data-drawer-footer]");
        document.getElementById("userDetailContent").replaceChildren(
          content.cloneNode(true),
        );
        document.getElementById("userDetailFooter").replaceChildren(
          footer.cloneNode(true),
        );
        document.getElementById("drawerTitle").textContent =
          "Account Record Details - " + template.dataset.userName;
        document.getElementById("userDetailOverlay").classList.remove("hidden");
      }

      function closeUserDetailDrawer() {
        document.getElementById("userDetailOverlay").classList.add("hidden");
      }

      function openConfirmModal(button) {
        const form = document.getElementById("statusChangeForm");
        const isDeactivating = button.dataset.isActive === "1";
        const name = button.dataset.userName;

        form.action = button.dataset.statusAction;
        document.getElementById("auditReasonInput").value = "";
        document.getElementById("confirmUserName").textContent = name;
        document.getElementById("confirmUserEmail").textContent = button.dataset.userEmail;
        document.getElementById("confirmUserRoles").textContent =
          button.dataset.userRoles || "No roles assigned";
        document.getElementById("confirmUserStatus").textContent =
          isDeactivating ? "Currently active" : "Currently inactive";
        document.getElementById("confirmModalTitle").textContent =
          isDeactivating ? "Deactivate User Account" : "Activate User Account";
        document.getElementById("confirmModalSubtitle").textContent =
          isDeactivating ? "Suspend system authentication access" : "Restore account access";
        document.getElementById("confirmExplanation").textContent = isDeactivating
          ? "Deactivating " + name + " will prevent this account from signing in."
          : "Activating " + name + " will restore access according to the account's assigned roles.";
        document.getElementById("confirmPreservation").textContent = isDeactivating
          ? "Deactivation preserves the account and historical business records. The status change will be recorded in account history."
          : "The reactivation will be recorded in account status history.";

        const iconWrap = document.getElementById("confirmModalIconWrap");
        iconWrap.className = isDeactivating
          ? "w-10 h-10 rounded-full flex items-center justify-center shrink-0 border bg-red-50 border-red-200 text-red-700"
          : "w-10 h-10 rounded-full flex items-center justify-center shrink-0 border bg-emerald-50 border-emerald-200 text-emerald-700";
        iconWrap.innerHTML = isDeactivating
          ? '<svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>'
          : '<svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>';

        const confirmButton = document.getElementById("confirmActionBtn");
        confirmButton.className = isDeactivating
          ? "px-4 py-2 rounded-md text-sm font-semibold text-white bg-red-700 hover:bg-red-800 transition-colors"
          : "px-4 py-2 rounded-md text-sm font-semibold text-white bg-emerald-700 hover:bg-emerald-800 transition-colors";
        confirmButton.textContent = isDeactivating ? "Deactivate Account" : "Activate Account";

        const modal = document.getElementById("statusConfirmModal");
        modal.classList.remove("hidden");
        modal.classList.add("flex");
      }

      function closeConfirmModal() {
        const modal = document.getElementById("statusConfirmModal");
        modal.classList.add("hidden");
        modal.classList.remove("flex");
        document.getElementById("statusChangeForm").action = "";
      }

      function showToast(message, type) {
        const toast = document.createElement("div");
        const dot = document.createElement("span");
        const text = document.createElement("span");
        const tone = type === "warning"
          ? "border-red-300 bg-white text-slate-900"
          : "border-emerald-300 bg-white text-slate-900";

        toast.className = "pointer-events-auto flex items-center gap-3 px-4 py-3 rounded-lg border " + tone + " text-xs font-medium max-w-sm transition-all";
        dot.className = "w-2 h-2 rounded-full " + (type === "warning" ? "bg-red-600" : "bg-emerald-600") + " shrink-0";
        text.className = "flex-1";
        text.textContent = message;
        toast.append(dot, text);
        document.getElementById("toastContainer").appendChild(toast);
        window.setTimeout(() => toast.remove(), 5000);
      }

      document.addEventListener("keydown", (event) => {
        if (event.key !== "Escape") return;
        if (!document.getElementById("statusConfirmModal").classList.contains("hidden")) {
          closeConfirmModal();
        } else if (!document.getElementById("userDetailOverlay").classList.contains("hidden")) {
          closeUserDetailDrawer();
        }
      });

      window.addEventListener("DOMContentLoaded", () => {
        const search = document.getElementById("searchInput");
        let searchTimer;
        search.addEventListener("input", () => {
          window.clearTimeout(searchTimer);
          searchTimer = window.setTimeout(() => {
            document.getElementById("userFiltersForm").requestSubmit();
          }, 300);
        });

        const feedback = document.getElementById("serverFeedback");
        if (feedback) showToast(feedback.textContent.trim(), feedback.dataset.type);
      });
    </script>
@endsection
