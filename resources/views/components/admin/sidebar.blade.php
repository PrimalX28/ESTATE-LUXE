<!-- Left Sidebar Navigation -->
    <aside
      id="sidebar"
      class="fixed lg:sticky top-0 left-0 z-50 h-screen w-64 bg-[#0F172A] text-slate-300 flex flex-col border-r border-slate-800 transform -translate-x-full lg:translate-x-0 transition-transform duration-200 ease-out shrink-0"
    >
      <!-- Brand Header -->
      <div
        class="h-16 px-6 flex items-center justify-between border-b border-slate-800/90 shrink-0"
      >
        <div class="flex items-center gap-3">
          <!-- Architectural Geometric Emblem -->
          <div
            class="w-8 h-8 rounded border border-[#B49155]/60 bg-[#1E293B] flex items-center justify-center shrink-0"
          >
            <svg
              class="w-4 h-4 text-[#B49155]"
              viewBox="0 0 24 24"
              fill="none"
              stroke="currentColor"
              stroke-width="1.8"
            >
              <path
                d="M3 21h18M5 21V7l7-4 7 4v14M9 21v-6h6v6M9 10h.01M15 10h.01"
                stroke-linecap="round"
                stroke-linejoin="round"
              />
            </svg>
          </div>
          <div class="leading-none">
            <span class="block text-sm font-bold tracking-[0.18em] text-white"
              >ESTATE LUXE</span
            >
            <span
              class="block text-[10px] tracking-[0.14em] text-[#B49155] uppercase mt-1 font-medium"
              >Executive Suite</span
            >
          </div>
        </div>
        <button
          onclick="toggleMobileSidebar(false)"
          class="lg:hidden text-slate-400 hover:text-white p-1.5 rounded-md"
          aria-label="Close sidebar"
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

      <!-- Navigation Links -->
      <nav
        class="flex-1 overflow-y-auto py-5 px-3 space-y-1"
        aria-label="Admin Dashboard Navigation"
      >
        <div
          class="px-3 pb-2 text-[10px] font-semibold uppercase tracking-[0.12em] text-slate-500"
        >
          Administration
        </div>

        <!-- 1. Dashboard -->
        <a
          href="{{ route('role.dashboard') }}"
            @class([
                'flex items-center gap-3 px-3 py-2.5 rounded-md text-sm font-medium transition-colors',
                'text-white bg-[#1E293B] border border-slate-700/70' => request()->routeIs('role.dashboard'),
                'text-slate-400 hover:text-white hover:bg-slate-800/50' => !request()->routeIs('role.dashboard'),
            ])
        >
          <svg
            class="w-4 h-4 shrink-0 text-slate-400"
            fill="none"
            stroke="currentColor"
            stroke-width="1.8"
            viewBox="0 0 24 24"
          >
            <rect x="3" y="3" width="7" height="7" rx="1" />
            <rect x="14" y="3" width="7" height="7" rx="1" />
            <rect x="14" y="14" width="7" height="7" rx="1" />
            <rect x="3" y="14" width="7" height="7" rx="1" />
          </svg>
          <span>Dashboard</span>
        </a>

        <!-- 2. User Management (ACTIVE) -->
        <a
            href="{{ route('role.user-management') }}"
            @if (request()->routeIs('role.user-management', 'role.users.*'))
                aria-current="page"
            @endif
            @class([
                'relative flex items-center gap-3 px-3 py-2.5 rounded-md text-sm font-semibold transition-colors',
                'text-white bg-[#1E293B] border border-slate-700/70' => request()->routeIs('role.user-management', 'role.users.*'),
                'text-slate-400 hover:text-white hover:bg-slate-800/50' => !request()->routeIs('role.user-management', 'role.users.*'),
            ])
        >
          <span
            class="absolute left-0 top-1.5 bottom-1.5 w-[3px] rounded-r bg-[#B49155]"
          ></span>
          <svg
            class="w-4 h-4 shrink-0 text-[#B49155]"
            fill="none"
            stroke="currentColor"
            stroke-width="1.9"
            viewBox="0 0 24 24"
          >
            <path
              stroke-linecap="round"
              stroke-linejoin="round"
              d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"
            />
            <circle cx="9" cy="7" r="4" />
            <path
              stroke-linecap="round"
              stroke-linejoin="round"
              d="M23 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"
            />
          </svg>
          <span>User Management</span>
        </a>

        <div
          class="px-3 pt-4 pb-2 text-[10px] font-semibold uppercase tracking-[0.12em] text-slate-500"
        >
          Portfolio & Operations
        </div>

        <!-- 3. Property Management -->
        <span
          aria-disabled="true"
          class="flex items-center gap-3 px-3 py-2.5 rounded-md text-sm font-medium text-slate-400"
        >
          <svg
            class="w-4 h-4 shrink-0 text-slate-400"
            fill="none"
            stroke="currentColor"
            stroke-width="1.8"
            viewBox="0 0 24 24"
          >
            <path
              stroke-linecap="round"
              stroke-linejoin="round"
              d="M3 9.5L12 3l9 6.5V20a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1V9.5z"
            />
          </svg>
          <span>Property Management</span>
        </span>

        <!-- 4. Property Categories -->
        <span
          aria-disabled="true"
          class="flex items-center gap-3 px-3 py-2.5 rounded-md text-sm font-medium text-slate-400"
        >
          <svg
            class="w-4 h-4 shrink-0 text-slate-400"
            fill="none"
            stroke="currentColor"
            stroke-width="1.8"
            viewBox="0 0 24 24"
          >
            <path
              stroke-linecap="round"
              stroke-linejoin="round"
              d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"
            />
            <line x1="7" y1="7" x2="7.01" y2="7" stroke-linecap="round" />
          </svg>
          <span>Property Categories</span>
        </span>

        <!-- 5. Property Assignments -->
        <span
          aria-disabled="true"
          class="flex items-center gap-3 px-3 py-2.5 rounded-md text-sm font-medium text-slate-400"
        >
          <svg
            class="w-4 h-4 shrink-0 text-slate-400"
            fill="none"
            stroke="currentColor"
            stroke-width="1.8"
            viewBox="0 0 24 24"
          >
            <path
              stroke-linecap="round"
              stroke-linejoin="round"
              d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"
            />
            <circle cx="9" cy="7" r="4" />
            <polyline
              points="16 11 18 13 22 9"
              stroke-linecap="round"
              stroke-linejoin="round"
            />
          </svg>
          <span>Property Assignments</span>
        </span>

        <!-- 6. Customer Inquiries -->
        <span
          aria-disabled="true"
          class="flex items-center gap-3 px-3 py-2.5 rounded-md text-sm font-medium text-slate-400"
        >
          <svg
            class="w-4 h-4 shrink-0 text-slate-400"
            fill="none"
            stroke="currentColor"
            stroke-width="1.8"
            viewBox="0 0 24 24"
          >
            <path
              stroke-linecap="round"
              stroke-linejoin="round"
              d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"
            />
          </svg>
          <span>Customer Inquiries</span>
        </span>

        <!-- 7. Appointments -->
        <span
          aria-disabled="true"
          class="flex items-center gap-3 px-3 py-2.5 rounded-md text-sm font-medium text-slate-400"
        >
          <svg
            class="w-4 h-4 shrink-0 text-slate-400"
            fill="none"
            stroke="currentColor"
            stroke-width="1.8"
            viewBox="0 0 24 24"
          >
            <rect x="3" y="4" width="18" height="18" rx="2" />
            <line x1="16" y1="2" x2="16" y2="6" />
            <line x1="8" y1="2" x2="8" y2="6" />
            <line x1="3" y1="10" x2="21" y2="10" />
          </svg>
          <span>Appointments</span>
        </span>

        <div
          class="px-3 pt-4 pb-2 text-[10px] font-semibold uppercase tracking-[0.12em] text-slate-500"
        >
          Intelligence & System
        </div>

        <!-- 8. Reports / Analytics -->
        <span
          aria-disabled="true"
          class="flex items-center gap-3 px-3 py-2.5 rounded-md text-sm font-medium text-slate-400"
        >
          <svg
            class="w-4 h-4 shrink-0 text-slate-400"
            fill="none"
            stroke="currentColor"
            stroke-width="1.8"
            viewBox="0 0 24 24"
          >
            <line x1="18" y1="20" x2="18" y2="10" stroke-linecap="round" />
            <line x1="12" y1="20" x2="12" y2="4" stroke-linecap="round" />
            <line x1="6" y1="20" x2="6" y2="14" stroke-linecap="round" />
          </svg>
          <span>Reports / Analytics</span>
        </span>

        <!-- 9. Settings -->
        <a
          href="{{ route('role.profile') }}"
            @class([
                'flex items-center gap-3 px-3 py-2.5 rounded-md text-sm font-medium transition-colors',
                'text-white bg-[#1E293B] border border-slate-700/70' => request()->routeIs('role.profile'),
                'text-slate-400 hover:text-white hover:bg-slate-800/50' => !request()->routeIs('role.profile'),
            ])
        >
          <svg
            class="w-4 h-4 shrink-0 text-slate-400"
            fill="none"
            stroke="currentColor"
            stroke-width="1.8"
            viewBox="0 0 24 24"
          >
            <circle cx="12" cy="12" r="3" />
            <path
              stroke-linecap="round"
              stroke-linejoin="round"
              d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"
            />
          </svg>
          <span>Settings</span>
        </a>
      </nav>

      <!-- Sidebar Footer Security Note -->
      <div class="p-4 border-t border-slate-800/90 shrink-0">
        <div
          class="rounded-md bg-[#1E293B]/70 border border-slate-800 px-3 py-2.5 flex items-center gap-2.5"
        >
          <div class="w-2 h-2 rounded-full bg-emerald-400 shrink-0"></div>
          <div class="min-w-0">
            <p class="text-xs font-medium text-slate-200 truncate">
              RBAC Governance Active
            </p>
            <p class="text-[11px] text-slate-400 truncate">
              Status changes recorded
            </p>
          </div>
        </div>
      </div>
    </aside>