<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inquiry Management — ESTATE LUXE Admin</title>

    <!-- Google Fonts: Plus Jakarta Sans & Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Plus+Jakarta+Sans:wght@500;600;700&display=swap" rel="stylesheet">

    <!-- Tailwind CSS (In production Laravel 11, replace this CDN setup with the Laravel Vite assets.) -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Inter', 'sans-serif'],
                        heading: ['Plus Jakarta Sans', 'sans-serif'],
                    },
                    colors: {
                        luxe: {
                            primary: '#0F172A',
                            secondary: '#1E293B',
                            bg: '#F8F9FA',
                            accent: '#B49155',
                            surface: '#FFFFFF',
                            text: '#0F172A',
                            muted: '#64748B',
                            border: '#E2E8F0',
                            success: '#16A34A',
                            warning: '#D97706',
                            danger: '#DC2626',
                        }
                    }
                }
            }
        }
    </script>
</head>
<body class="bg-[#F8F9FA] text-[#0F172A] font-sans antialiased selection:bg-[#B49155]/20 selection:text-[#0F172A]">

    <!-- ======================================================================
         Laravel Blade shell placeholder
         Existing Admin Sidebar & Top Navigation preserved untouched
         ====================================================================== -->
    <div class="min-h-screen flex bg-[#F8F9FA]">

        <!-- Mobile Sidebar Backdrop -->
        <div id="sidebar-backdrop" onclick="toggleMobileSidebar(false)" class="fixed inset-0 bg-[#0F172A]/50 z-40 hidden lg:hidden transition-opacity"></div>

        <!-- Existing Admin Sidebar (Preserved from layouts.app) -->
        <aside id="admin-sidebar" class="fixed inset-y-0 left-0 z-50 w-64 bg-[#0F172A] text-white flex flex-col transform -translate-x-full lg:translate-x-0 lg:static lg:inset-auto transition-transform duration-200 ease-in-out shrink-0">
            <!-- Brand Header -->
            <div class="h-16 px-6 flex items-center justify-between border-b border-white/10">
                <a href="#" class="flex items-center gap-3">
                    <div class="w-8 h-8 rounded bg-[#B49155]/15 border border-[#B49155]/50 flex items-center justify-center text-[#B49155] font-heading font-bold text-sm">
                        EL
                    </div>
                    <div>
                        <span class="font-heading font-bold tracking-wider text-sm block leading-none text-white">ESTATE LUXE</span>
                        <span class="text-[10px] tracking-[0.2em] uppercase text-slate-400 mt-1 block">Executive Suite</span>
                    </div>
                </a>
                <button type="button" onclick="toggleMobileSidebar(false)" class="lg:hidden p-1.5 rounded text-slate-400 hover:text-white hover:bg-white/10" aria-label="Close navigation">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>

            <!-- Navigation Links -->
            <nav class="flex-1 px-3 py-5 space-y-6 overflow-y-auto">
                <div>
                    <p class="px-3 text-[11px] font-semibold uppercase tracking-wider text-slate-400 mb-2">Overview</p>
                    <a href="#" class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium text-slate-300 hover:text-white hover:bg-[#1E293B] transition-colors">
                        <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/>
                        </svg>
                        Dashboard
                    </a>
                </div>

                <div>
                    <p class="px-3 text-[11px] font-semibold uppercase tracking-wider text-slate-400 mb-2">Portfolio</p>
                    <div class="space-y-1">
                        <a href="#" class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium text-slate-300 hover:text-white hover:bg-[#1E293B] transition-colors">
                            <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                            </svg>
                            Properties
                        </a>
                        <a href="#" class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium text-slate-300 hover:text-white hover:bg-[#1E293B] transition-colors">
                            <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
                            </svg>
                            Agents &amp; Staff
                        </a>
                    </div>
                </div>

                <div>
                    <p class="px-3 text-[11px] font-semibold uppercase tracking-wider text-slate-400 mb-2">Customer Operations</p>
                    <div class="space-y-1">
                        <!-- Active Route: route('admin.inquiries.index') -->
                        <a href="#" class="flex items-center justify-between px-3 py-2.5 rounded-lg text-sm font-medium bg-[#1E293B] text-white border-l-2 border-[#B49155]">
                            <span class="flex items-center gap-3">
                                <svg class="w-4 h-4 text-[#B49155]" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"/>
                                </svg>
                                Inquiries
                            </span>
                            <span id="sidebar-new-badge" class="px-1.5 py-0.5 text-[11px] font-semibold rounded bg-[#B49155]/20 text-[#B49155]">3</span>
                        </a>
                        <a href="#" class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium text-slate-300 hover:text-white hover:bg-[#1E293B] transition-colors">
                            <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                            </svg>
                            Appointments
                        </a>
                        <a href="#" class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium text-slate-300 hover:text-white hover:bg-[#1E293B] transition-colors">
                            <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/>
                            </svg>
                            Customers
                        </a>
                    </div>
                </div>
            </nav>

            <!-- Admin User Footer -->
            <div class="p-4 border-t border-white/10">
                <div class="flex items-center gap-3">
                    <div class="w-9 h-9 rounded-full bg-[#1E293B] border border-white/15 flex items-center justify-center text-xs font-semibold text-[#B49155]">
                        AD
                    </div>
                    <div class="min-w-0 flex-1">
                        <p class="text-sm font-medium text-white truncate">Admin Console</p>
                        <p class="text-xs text-slate-400 truncate">admin@estateluxe.com</p>
                    </div>
                </div>
            </div>
        </aside>

        <!-- Main Column -->
        <div class="flex-1 flex flex-col min-w-0">

            <!-- Existing Top Navigation Bar (Preserved from layouts.app) -->
            <header class="h-16 bg-white border-b border-[#E2E8F0] px-4 sm:px-6 lg:px-8 flex items-center justify-between sticky top-0 z-30">
                <div class="flex items-center gap-3">
                    <button type="button" onclick="toggleMobileSidebar(true)" class="lg:hidden p-2 -ml-2 rounded-lg text-[#64748B] hover:text-[#0F172A] hover:bg-[#F8F9FA]" aria-label="Open navigation">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/>
                        </svg>
                    </button>
                    <span class="text-xs font-medium text-[#64748B] hidden sm:inline">ESTATE LUXE Administration</span>
                </div>

                <!-- Right Utility Controls (Includes Demo State Switcher for UI Review) -->
                <div class="flex items-center gap-2 sm:gap-3">
                    <button type="button" id="toggle-empty-demo-btn" onclick="toggleEmptyStateDemo()" class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg border border-[#E2E8F0] bg-[#F8F9FA] hover:bg-slate-100 text-xs font-medium text-[#64748B] hover:text-[#0F172A] transition-colors" title="Preview zero-records empty state">
                        <svg class="w-3.5 h-3.5 text-[#B49155]" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4"/>
                        </svg>
                        <span id="empty-demo-label">Preview Empty State</span>
                    </button>

                    <div class="h-5 w-px bg-[#E2E8F0]"></div>

                    <div class="flex items-center gap-2.5">
                        <span class="text-xs font-medium text-[#0F172A] hidden md:inline">System Administrator</span>
                        <div class="w-8 h-8 rounded-full bg-[#0F172A] text-white text-xs font-semibold flex items-center justify-center">
                            SA
                        </div>
                    </div>
                </div>
            </header>

            <!-- ======================================================================
                 MAIN CONTENT AREA
                 resources/views/admin/inquiries/index.blade.php
                 ====================================================================== -->
            <main class="flex-1 px-4 sm:px-6 lg:px-8 py-6 max-w-[1440px] w-full mx-auto space-y-6">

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

                <!-- 4A. PAGE HEADER -->
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                    <div>
                        <!-- Breadcrumb: Dashboard / Customer Operations / Inquiries -->
                        <nav aria-label="Breadcrumb" class="flex items-center gap-1.5 text-xs text-[#64748B] mb-1.5">
                            <a href="#" class="hover:text-[#0F172A] transition-colors">Dashboard</a>
                            <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/>
                            </svg>
                            <span>Customer Operations</span>
                            <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/>
                            </svg>
                            <span class="font-medium text-[#0F172A]">Inquiries</span>
                        </nav>

                        <h1 class="font-heading text-xl sm:text-2xl font-bold text-[#0F172A] tracking-tight">
                            Inquiry Management
                        </h1>
                        <p class="text-sm text-[#64748B] mt-0.5">
                            Manage customer inquiries, review property interests, and assign agents.
                        </p>
                    </div>
                </div>

                <!-- 4B. SUMMARY CARDS (4 Compact KPI Cards) -->
                <section aria-label="Inquiry Summary" class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
                    <!-- Card 1: Total Inquiries -->
                    <button type="button" onclick="quickFilterSummary('all')" class="text-left bg-white border border-[#E2E8F0] hover:border-slate-300 rounded-xl p-4 shadow-xs transition-colors flex items-center justify-between group">
                        <div>
                            <p class="text-xs font-medium text-[#64748B]">Total Inquiries</p>
                            <p id="stat-total" class="font-heading text-2xl font-bold text-[#0F172A] mt-1 tabular-nums">8</p>
                            <div class="mt-2 flex items-center gap-1.5">
                                <span class="w-1.5 h-1.5 rounded-full bg-[#0F172A]"></span>
                                <span class="text-[11px] text-[#64748B]">All recorded requests</span>
                            </div>
                        </div>
                        <div class="w-10 h-10 rounded-lg bg-slate-100 text-[#0F172A] flex items-center justify-center shrink-0 group-hover:bg-[#0F172A] group-hover:text-white transition-colors">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4"/>
                            </svg>
                        </div>
                    </button>

                    <!-- Card 2: New Inquiries -->
                    <button type="button" onclick="quickFilterSummary('New')" class="text-left bg-white border border-[#E2E8F0] hover:border-slate-300 rounded-xl p-4 shadow-xs transition-colors flex items-center justify-between group">
                        <div>
                            <p class="text-xs font-medium text-[#64748B]">New Inquiries</p>
                            <p id="stat-new" class="font-heading text-2xl font-bold text-[#0F172A] mt-1 tabular-nums">3</p>
                            <div class="mt-2 flex items-center gap-1.5">
                                <span class="w-1.5 h-1.5 rounded-full bg-[#B49155]"></span>
                                <span class="text-[11px] text-[#64748B]">Awaiting initial triage</span>
                            </div>
                        </div>
                        <div class="w-10 h-10 rounded-lg bg-[#B49155]/10 text-[#B49155] flex items-center justify-center shrink-0">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                        </div>
                    </button>

                    <!-- Card 3: In Progress -->
                    <button type="button" onclick="quickFilterSummary('In Progress')" class="text-left bg-white border border-[#E2E8F0] hover:border-slate-300 rounded-xl p-4 shadow-xs transition-colors flex items-center justify-between group">
                        <div>
                            <p class="text-xs font-medium text-[#64748B]">In Progress</p>
                            <p id="stat-progress" class="font-heading text-2xl font-bold text-[#0F172A] mt-1 tabular-nums">2</p>
                            <div class="mt-2 flex items-center gap-1.5">
                                <span class="w-1.5 h-1.5 rounded-full bg-[#D97706]"></span>
                                <span class="text-[11px] text-[#64748B]">Active agent follow-up</span>
                            </div>
                        </div>
                        <div class="w-10 h-10 rounded-lg bg-amber-50 text-[#D97706] flex items-center justify-center shrink-0">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/>
                            </svg>
                        </div>
                    </button>

                    <!-- Card 4: Unassigned Inquiries -->
                    <button type="button" onclick="quickFilterSummary('unassigned')" class="text-left bg-white border border-[#E2E8F0] hover:border-slate-300 rounded-xl p-4 shadow-xs transition-colors flex items-center justify-between group">
                        <div>
                            <p class="text-xs font-medium text-[#64748B]">Unassigned Inquiries</p>
                            <p id="stat-unassigned" class="font-heading text-2xl font-bold text-[#0F172A] mt-1 tabular-nums">3</p>
                            <div class="mt-2 flex items-center gap-1.5">
                                <span class="w-1.5 h-1.5 rounded-full bg-[#DC2626]"></span>
                                <span class="text-[11px] text-[#64748B]">Requires agent allocation</span>
                            </div>
                        </div>
                        <div class="w-10 h-10 rounded-lg bg-red-50 text-[#DC2626] flex items-center justify-center shrink-0">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"/>
                            </svg>
                        </div>
                    </button>
                </section>

                <!-- 4C. SEARCH AND FILTER TOOLBAR -->
                <section aria-label="Search and Filter Inquiries" class="bg-white border border-[#E2E8F0] rounded-xl p-4 shadow-xs">
                    <!-- Blade form placeholder for the GET filter action -->
                    <form id="inquiry-filter-form" onsubmit="event.preventDefault(); applyFilters();" class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-12 gap-3 items-end">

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
                                    oninput="applyFilters()"
                                    placeholder="Customer, property, or ref (e.g. INQ-2026-014)..."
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
                                onchange="applyFilters()"
                                class="w-full h-10 px-3 rounded-lg border border-[#E2E8F0] bg-white text-sm text-[#0F172A] focus:outline-none focus:border-[#0F172A] focus:ring-1 focus:ring-[#0F172A] transition-colors"
                            >
                                <option value="">All Statuses</option>
                                <option value="New">New</option>
                                <option value="Assigned">Assigned</option>
                                <option value="In Progress">In Progress</option>
                                <option value="Closed">Closed</option>
                            </select>
                        </div>

                        <!-- Filter: Assigned Agent -->
                        <div class="xl:col-span-2">
                            <label for="filter-agent" class="block text-xs font-medium text-[#0F172A] mb-1.5">Assigned Agent</label>
                            <select
                                id="filter-agent"
                                name="agent_id"
                                onchange="applyFilters()"
                                class="w-full h-10 px-3 rounded-lg border border-[#E2E8F0] bg-white text-sm text-[#0F172A] focus:outline-none focus:border-[#0F172A] focus:ring-1 focus:ring-[#0F172A] transition-colors"
                            >
                                <option value="">All Agents</option>
                                <option value="unassigned">Unassigned Only</option>
                                <option value="1">Thura Aung</option>
                                <option value="2">May Thazin</option>
                                <option value="3">Kyaw Zin Latt</option>
                                <option value="4">Ei Mon Khine</option>
                            </select>
                        </div>

                        <!-- Filter: Date Range (From / To) -->
                        <div class="md:col-span-2 xl:col-span-2">
                            <label for="filter-date-from" class="block text-xs font-medium text-[#0F172A] mb-1.5">Date Range</label>
                            <div class="grid grid-cols-2 gap-1.5">
                                <input
                                    type="date"
                                    id="filter-date-from"
                                    name="date_from"
                                    onchange="applyFilters()"
                                    aria-label="From date"
                                    class="w-full h-10 px-2 rounded-lg border border-[#E2E8F0] bg-white text-xs text-[#0F172A] focus:outline-none focus:border-[#0F172A] focus:ring-1 focus:ring-[#0F172A]"
                                >
                                <input
                                    type="date"
                                    id="filter-date-to"
                                    name="date_to"
                                    onchange="applyFilters()"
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
                                onclick="resetFilters()"
                                class="h-10 px-3 rounded-lg border border-[#E2E8F0] bg-white hover:bg-[#F8F9FA] text-sm font-medium text-[#64748B] hover:text-[#0F172A] transition-colors"
                                title="Reset all filters"
                            >
                                Reset
                            </button>
                        </div>
                    </form>
                </section>

                <!-- 4D. INQUIRY MANAGEMENT TABLE & 4H. EMPTY STATES -->
                <section aria-label="Customer Inquiries List" class="bg-white border border-[#E2E8F0] rounded-xl shadow-xs overflow-hidden">

                    <!-- Table Sub-header -->
                    <div class="px-5 py-3.5 border-b border-[#E2E8F0] flex flex-wrap items-center justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <h2 class="font-heading text-sm font-semibold text-[#0F172A]">Customer Inquiries</h2>
                            <span id="results-count-badge" class="px-2 py-0.5 rounded-full text-xs font-medium bg-slate-100 text-[#64748B]">
                                8 records
                            </span>
                        </div>
                        <p class="text-xs text-[#64748B]">
                            Select an inquiry to inspect details or allocate an agent.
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
                                    <th scope="col" class="py-3 px-3">Assigned Agent</th>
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
                            Customer inquiries will appear here when customers submit requests about properties.
                        </p>
                        <div id="empty-state-actions" class="mt-5 hidden">
                            <button type="button" onclick="resetFilters()" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-[#0F172A] hover:bg-[#1E293B] text-white text-sm font-medium transition-colors">
                                Reset Filters
                            </button>
                        </div>
                    </div>

                    <!-- Pagination footer -->
                    <div id="pagination-footer" class="px-5 py-3.5 border-t border-[#E2E8F0] bg-[#F8F9FA]/50 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                        <p id="pagination-summary" class="text-xs text-[#64748B]">
                            Showing <span class="font-medium text-[#0F172A]">1</span> to <span class="font-medium text-[#0F172A]">5</span> of <span class="font-medium text-[#0F172A]">8</span> inquiries
                        </p>
                        <div id="pagination-controls" class="inline-flex items-center gap-1.5 self-start sm:self-auto">
                            <!-- Populated via JS -->
                        </div>
                    </div>
                </section>

            </main>
        </div>
    </div>

    <!-- ======================================================================
         4F. INQUIRY DETAILS VIEW (Slide-Over Panel)
         ====================================================================== -->
    <div id="details-drawer-overlay" class="fixed inset-0 z-50 hidden" aria-labelledby="drawer-title" role="dialog" aria-modal="true">
        <!-- Backdrop -->
        <div onclick="closeDetailsDrawer()" class="fixed inset-0 bg-[#0F172A]/45 transition-opacity"></div>

        <!-- Slide-Over Panel -->
        <div class="fixed inset-y-0 right-0 max-w-full flex pl-10 sm:pl-16">
            <div class="w-screen max-w-xl bg-white border-l border-[#E2E8F0] shadow-xl flex flex-col h-full">

                <!-- Drawer Header -->
                <div class="px-6 py-4 border-b border-[#E2E8F0] flex items-center justify-between gap-4 bg-white">
                    <div>
                        <div class="flex items-center gap-2.5">
                            <span id="drawer-ref" class="text-xs font-semibold tracking-wide uppercase text-[#64748B]">INQ-2026-014</span>
                            <span id="drawer-status-badge"></span>
                        </div>
                        <h2 id="drawer-title" class="font-heading text-lg font-bold text-[#0F172A] mt-0.5">
                            Inquiry Details
                        </h2>
                    </div>
                    <button type="button" onclick="closeDetailsDrawer()" class="p-2 rounded-lg text-[#64748B] hover:text-[#0F172A] hover:bg-[#F8F9FA] transition-colors" aria-label="Close panel">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>

                <!-- Drawer Scrollable Body -->
                <div class="flex-1 overflow-y-auto px-6 py-5 space-y-6">

                    <!-- Quick Action Bar -->
                    <div class="p-3.5 rounded-xl bg-[#F8F9FA] border border-[#E2E8F0] flex flex-wrap items-center justify-between gap-3">
                        <div class="flex items-center gap-2">
                            <button type="button" id="drawer-assign-btn" onclick="openAssignModalFromDrawer()" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-[#0F172A] hover:bg-[#1E293B] text-white text-xs font-medium transition-colors">
                                <svg class="w-3.5 h-3.5 text-[#B49155]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                                </svg>
                                <span id="drawer-assign-btn-label">Assign Agent</span>
                            </button>
                        </div>

                        <!-- Inline Status Update Form -->
                        <div class="flex items-center gap-2">
                            <label for="drawer-status-select" class="text-xs font-medium text-[#64748B]">Status:</label>
                            <select id="drawer-status-select" onchange="promptStatusChange(this.value)" class="h-8 px-2.5 rounded-lg border border-[#E2E8F0] bg-white text-xs font-medium text-[#0F172A] focus:outline-none focus:border-[#0F172A]">
                                <option value="New">New</option>
                                <option value="Assigned">Assigned</option>
                                <option value="In Progress">In Progress</option>
                                <option value="Closed">Closed</option>
                            </select>
                        </div>
                    </div>

                    <!-- Section 1: Customer Information -->
                    <div class="border border-[#E2E8F0] rounded-xl p-4">
                        <div class="flex items-center justify-between mb-3">
                            <h3 class="font-heading text-xs font-semibold uppercase tracking-wider text-[#64748B]">Customer Information</h3>
                            <a href="#" onclick="event.preventDefault(); showFlash('info', 'Navigating to customer profile record.')" class="text-xs font-medium text-[#0F172A] hover:text-[#B49155] inline-flex items-center gap-1 transition-colors">
                                View Customer Profile
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/>
                                </svg>
                            </a>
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
                    <div class="border border-[#E2E8F0] rounded-xl p-4">
                        <div class="flex items-center justify-between mb-3">
                            <h3 class="font-heading text-xs font-semibold uppercase tracking-wider text-[#64748B]">Property Information</h3>
                            <a href="#" onclick="event.preventDefault(); showFlash('info', 'Navigating to property listing details.')" class="text-xs font-medium text-[#0F172A] hover:text-[#B49155] inline-flex items-center gap-1 transition-colors">
                                View Property Details
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/>
                                </svg>
                            </a>
                        </div>
                        <div class="flex flex-col sm:flex-row gap-3.5 items-start">
                            <img
                                id="drawer-property-image"
                                src="https://placehold.co/160x110/0F172A/B49155?text=Property"
                                onerror="this.onerror=null;this.src='https://placehold.co/160x110/0F172A/B49155?text=ESTATE+LUXE';"
                                alt="Property preview"
                                class="w-full sm:w-32 h-24 object-cover rounded-lg border border-[#E2E8F0] shrink-0 bg-slate-100"
                            >
                            <div class="min-w-0 flex-1 space-y-1.5">
                                <span id="drawer-property-purpose" class="inline-block px-2 py-0.5 rounded text-[11px] font-medium bg-slate-100 text-[#0F172A]">For Sale</span>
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
                    <div class="border border-[#E2E8F0] rounded-xl p-4 space-y-3">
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
                            <div>
                                <dt class="text-xs text-[#64748B]">Assigned Agent</dt>
                                <dd id="drawer-inquiry-agent" class="font-medium text-[#0F172A] mt-0.5">—</dd>
                            </div>
                        </dl>
                        <div class="pt-2 border-t border-[#E2E8F0]">
                            <dt class="text-xs text-[#64748B] mb-1.5">Customer Message</dt>
                            <dd id="drawer-inquiry-message" class="text-sm text-[#0F172A] bg-[#F8F9FA] border border-[#E2E8F0] rounded-lg p-3 leading-relaxed">
                                —
                            </dd>
                        </div>
                    </div>

                    <!-- Section 4: Inquiry History -->
                    <div class="border border-[#E2E8F0] rounded-xl p-4">
                        <h3 class="font-heading text-xs font-semibold uppercase tracking-wider text-[#64748B] mb-3.5">Inquiry History</h3>
                        <ol id="drawer-history-list" class="relative border-l border-[#E2E8F0] ml-2 space-y-4">
                            <!-- Populated via JS -->
                        </ol>
                    </div>

                </div>

                <!-- Drawer Footer -->
                <div class="px-6 py-3.5 border-t border-[#E2E8F0] bg-[#F8F9FA] flex items-center justify-end">
                    <button type="button" onclick="closeDetailsDrawer()" class="px-4 py-2 rounded-lg border border-[#E2E8F0] bg-white hover:bg-slate-50 text-sm font-medium text-[#0F172A] transition-colors">
                        Close
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- ======================================================================
         4G. AGENT ASSIGNMENT MODAL
         ====================================================================== -->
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
                    <div id="selected-agent-preview" class="hidden p-3 rounded-lg border border-[#B49155]/40 bg-[#B49155]/5 flex items-center justify-between gap-3">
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
                        <button type="button" onclick="closeAssignModal()" class="px-4 py-2 rounded-lg border border-[#E2E8F0] bg-white hover:bg-[#F8F9FA] text-sm font-medium text-[#0F172A] transition-colors">
                            Cancel
                        </button>
                        <button type="submit" class="px-4 py-2 rounded-lg bg-[#0F172A] hover:bg-[#1E293B] text-white text-sm font-medium transition-colors">
                            Confirm Assignment
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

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
                    <button type="button" onclick="executeStatusChange()" class="px-3.5 py-2 rounded-lg bg-[#0F172A] hover:bg-[#1E293B] text-xs font-medium text-white">
                        Confirm Update
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- ======================================================================
         LIGHTWEIGHT JAVASCRIPT (Interactive State, Filtering, Pagination, Modals)
         ====================================================================== -->
    <script>
        // Sample Agents (Only active agents are eligible for assignment)
        const agents = [
            { id: 1, name: 'Thura Aung', email: 'thura.aung@estateluxe.com', role: 'Senior Luxury Advisor', activeInquiries: 4, active: true },
            { id: 2, name: 'May Thazin', email: 'may.thazin@estateluxe.com', role: 'Residential Specialist', activeInquiries: 3, active: true },
            { id: 3, name: 'Kyaw Zin Latt', email: 'kyaw.zin@estateluxe.com', role: 'Commercial & Penthouse Advisor', activeInquiries: 2, active: true },
            { id: 4, name: 'Ei Mon Khine', email: 'eimon.khine@estateluxe.com', role: 'Client Relations Advisor', activeInquiries: 5, active: true },
            { id: 5, name: 'Zayar Lin (Inactive)', email: 'zayar.lin@estateluxe.com', role: 'Former Advisor', activeInquiries: 0, active: false }
        ];

        // Sample Placeholder Inquiries demonstrating realistic agency workflow
        let inquiries = [
            {
                id: 14,
                reference: 'INQ-2026-014',
                customerName: 'Aung Kyaw Moe',
                customerEmail: 'akmoe.holdings@example.com',
                customerPhone: '+95 9 4210 88412',
                propertyTitle: 'Inya Lakefront Contemporary Villa',
                propertyLocation: 'Bahan Township, Yangon',
                propertyPurpose: 'For Sale',
                propertyImage: 'https://placehold.co/320x220/0F172A/B49155?text=Inya+Lakefront+Villa',
                agentId: null,
                inquiryDate: '2026-12-08',
                status: 'New',
                message: 'Good morning. I would like to arrange a private viewing of the Inya Lakefront Contemporary Villa this Thursday afternoon and review the title documentation.',
                history: [
                    { timestamp: '2026-12-08 09:42', title: 'Inquiry Submitted', detail: 'Customer submitted inquiry via property listing page.' }
                ]
            },
            {
                id: 13,
                reference: 'INQ-2026-013',
                customerName: 'Su Myat Noe',
                customerEmail: 'sumyat.noe@example.com',
                customerPhone: '+95 9 7954 33190',
                propertyTitle: 'Golden Valley Sky Penthouse',
                propertyLocation: 'Bahan Township, Yangon',
                propertyPurpose: 'For Sale',
                propertyImage: 'https://placehold.co/320x220/1E293B/B49155?text=Golden+Valley+Penthouse',
                agentId: 1,
                inquiryDate: '2026-12-07',
                status: 'In Progress',
                message: 'Interested in the floor plan dimensions and monthly maintenance fees for the duplex penthouse.',
                history: [
                    { timestamp: '2026-12-07 16:15', title: 'Status changed to In Progress', detail: 'Thura Aung shared floor plans and scheduled a call.' },
                    { timestamp: '2026-12-07 14:20', title: 'Agent Assigned', detail: 'Assigned to Thura Aung by Admin.' },
                    { timestamp: '2026-12-07 13:50', title: 'Inquiry Submitted', detail: 'Customer submitted request online.' }
                ]
            },
            {
                id: 12,
                reference: 'INQ-2026-012',
                customerName: 'David Chen',
                customerEmail: 'd.chen@pacificventures.example',
                customerPhone: '+65 9182 4401',
                propertyTitle: 'Kandawgyi Parkview Residence',
                propertyLocation: 'Mingalar Taung Nyunt, Yangon',
                propertyPurpose: 'For Rent',
                propertyImage: 'https://placehold.co/320x220/0F172A/FFFFFF?text=Kandawgyi+Residence',
                agentId: null,
                inquiryDate: '2026-12-07',
                status: 'New',
                message: 'Looking for a 24-month corporate lease starting January 2027. Are diplomatic lease terms supported?',
                history: [
                    { timestamp: '2026-12-07 11:05', title: 'Inquiry Submitted', detail: 'Customer submitted corporate rental inquiry.' }
                ]
            },
            {
                id: 11,
                reference: 'INQ-2026-011',
                customerName: 'Hnin Ei Shwe',
                customerEmail: 'hnineishwe@example.com',
                customerPhone: '+95 9 2501 77421',
                propertyTitle: 'Pun Hlaing Golf Estate Residence',
                propertyLocation: 'Hlaing Tharyar, Yangon',
                propertyPurpose: 'For Sale',
                propertyImage: 'https://placehold.co/320x220/1E293B/FFFFFF?text=Pun+Hlaing+Estate',
                agentId: 2,
                inquiryDate: '2026-12-06',
                status: 'Assigned',
                message: 'Please confirm if the property includes club membership transfer and covered parking for three vehicles.',
                history: [
                    { timestamp: '2026-12-06 17:30', title: 'Agent Assigned', detail: 'Assigned to May Thazin by Admin.' },
                    { timestamp: '2026-12-06 15:12', title: 'Inquiry Submitted', detail: 'Customer submitted request online.' }
                ]
            },
            {
                id: 10,
                reference: 'INQ-2026-010',
                customerName: 'Min Khant Zaw',
                customerEmail: 'minkhant.z@example.com',
                customerPhone: null,
                propertyTitle: 'StarCity Riverside Loft',
                propertyLocation: 'Thanlyin Township, Yangon',
                propertyPurpose: 'For Rent',
                propertyImage: 'https://placehold.co/320x220/0F172A/B49155?text=StarCity+Loft',
                agentId: 4,
                inquiryDate: '2026-12-05',
                status: 'In Progress',
                message: 'Requesting an evening viewing after 5:30 PM on weekdays.',
                history: [
                    { timestamp: '2026-12-06 10:10', title: 'Status changed to In Progress', detail: 'Ei Mon Khine confirmed viewing availability.' },
                    { timestamp: '2026-12-05 18:00', title: 'Agent Assigned', detail: 'Assigned to Ei Mon Khine by Admin.' },
                    { timestamp: '2026-12-05 16:40', title: 'Inquiry Submitted', detail: 'Customer submitted request online.' }
                ]
            },
            {
                id: 9,
                reference: 'INQ-2026-009',
                customerName: 'Claire Beaumont',
                customerEmail: 'c.beaumont@atelier.example',
                customerPhone: '+33 6 42 18 90 11',
                propertyTitle: 'Yankin Minimalist Courtyard House',
                propertyLocation: 'Yankin Township, Yangon',
                propertyPurpose: 'For Sale',
                propertyImage: 'https://placehold.co/320x220/1E293B/B49155?text=Yankin+Courtyard',
                agentId: null,
                inquiryDate: '2026-12-05',
                status: 'New',
                message: 'Could you share the architectural year built and total land plot square footage?',
                history: [
                    { timestamp: '2026-12-05 09:15', title: 'Inquiry Submitted', detail: 'Customer submitted request online.' }
                ]
            },
            {
                id: 8,
                reference: 'INQ-2026-008',
                customerName: 'Ye Yint Naing',
                customerEmail: 'yeyint.naing@example.com',
                customerPhone: '+95 9 4500 11298',
                propertyTitle: 'Parami Executive Duplex',
                propertyLocation: 'Mayangone Township, Yangon',
                propertyPurpose: 'For Sale',
                propertyImage: 'https://placehold.co/320x220/0F172A/FFFFFF?text=Parami+Duplex',
                agentId: 3,
                inquiryDate: '2026-12-03',
                status: 'Closed',
                message: 'Completed private tour and received full pricing schedule. Proceeding to formal offer stage.',
                history: [
                    { timestamp: '2026-12-04 16:45', title: 'Status changed to Closed', detail: 'Inquiry resolved and transitioned to deal pipeline.' },
                    { timestamp: '2026-12-03 14:00', title: 'Agent Assigned', detail: 'Assigned to Kyaw Zin Latt by Admin.' },
                    { timestamp: '2026-12-03 11:30', title: 'Inquiry Submitted', detail: 'Customer submitted request online.' }
                ]
            },
            {
                id: 7,
                reference: 'INQ-2026-007',
                customerName: 'Nandar Hlaing',
                customerEmail: 'nandar.hlaing@example.com',
                customerPhone: '+95 9 7781 20934',
                propertyTitle: '8 Mile Garden Townhouse',
                propertyLocation: 'Mayangone Township, Yangon',
                propertyPurpose: 'For Rent',
                propertyImage: 'https://placehold.co/320x220/1E293B/FFFFFF?text=8+Mile+Townhouse',
                agentId: 2,
                inquiryDate: '2026-12-01',
                status: 'Closed',
                message: 'Requested furnished inventory checklist for the townhouse.',
                history: [
                    { timestamp: '2026-12-02 15:20', title: 'Status changed to Closed', detail: 'Inventory list delivered to customer.' },
                    { timestamp: '2026-12-01 12:10', title: 'Agent Assigned', detail: 'Assigned to May Thazin by Admin.' },
                    { timestamp: '2026-12-01 10:05', title: 'Inquiry Submitted', detail: 'Customer submitted request online.' }
                ]
            }
        ];

        // UI State
        let currentPage = 1;
        const pageSize = 5;
        let activeInquiryId = null;
        let selectedAssignAgentId = null;
        let pendingStatusValue = null;
        let forceZeroRecordsDemo = false;

        // Status Badge Helper (Strictly: New, Assigned, In Progress, Closed)
        function renderStatusBadge(status) {
            const styles = {
                'New': 'bg-[#B49155]/12 text-[#8E6F38] border-[#B49155]/35',
                'Assigned': 'bg-slate-100 text-[#0F172A] border-slate-300',
                'In Progress': 'bg-amber-50 text-[#D97706] border-amber-200',
                'Closed': 'bg-emerald-50 text-[#16A34A] border-emerald-200'
            };
            const dots = {
                'New': 'bg-[#B49155]',
                'Assigned': 'bg-[#0F172A]',
                'In Progress': 'bg-[#D97706]',
                'Closed': 'bg-[#16A34A]'
            };
            const cls = styles[status] || 'bg-slate-100 text-[#64748B] border-slate-200';
            const dot = dots[status] || 'bg-slate-400';

            return `<span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-medium border ${cls}">
                        <span class="w-1.5 h-1.5 rounded-full ${dot}"></span>
                        ${status}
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
            const dataset = forceZeroRecordsDemo ? [] : inquiries;
            const total = dataset.length;
            const newCount = dataset.filter(i => i.status === 'New').length;
            const progressCount = dataset.filter(i => i.status === 'In Progress').length;
            const unassignedCount = dataset.filter(i => !i.agentId).length;

            document.getElementById('stat-total').textContent = total;
            document.getElementById('stat-new').textContent = newCount;
            document.getElementById('stat-progress').textContent = progressCount;
            document.getElementById('stat-unassigned').textContent = unassignedCount;
            document.getElementById('sidebar-new-badge').textContent = newCount;
        }

        // Get Filtered Dataset
        function getFilteredInquiries() {
            if (forceZeroRecordsDemo) return [];

            const query = document.getElementById('filter-search').value.trim().toLowerCase();
            const status = document.getElementById('filter-status').value;
            const agentVal = document.getElementById('filter-agent').value;
            const dateFrom = document.getElementById('filter-date-from').value;
            const dateTo = document.getElementById('filter-date-to').value;

            return inquiries.filter(item => {
                if (query) {
                    const hay = `${item.reference} ${item.customerName} ${item.customerEmail} ${item.propertyTitle}`.toLowerCase();
                    if (!hay.includes(query)) return false;
                }
                if (status && item.status !== status) return false;
                if (agentVal === 'unassigned' && item.agentId !== null) return false;
                if (agentVal && agentVal !== 'unassigned' && String(item.agentId) !== agentVal) return false;
                if (dateFrom && item.inquiryDate < dateFrom) return false;
                if (dateTo && item.inquiryDate > dateTo) return false;
                return true;
            });
        }

        function hasActiveFilters() {
            return Boolean(
                document.getElementById('filter-search').value.trim() ||
                document.getElementById('filter-status').value ||
                document.getElementById('filter-agent').value ||
                document.getElementById('filter-date-from').value ||
                document.getElementById('filter-date-to').value
            );
        }

        // Render Table, Mobile Cards, Empty State, and Pagination
        function renderInquiries() {
            updateSummaryCards();

            const filtered = getFilteredInquiries();
            const totalItems = filtered.length;
            const totalPages = Math.max(1, Math.ceil(totalItems / pageSize));
            if (currentPage > totalPages) currentPage = totalPages;

            const startIdx = (currentPage - 1) * pageSize;
            const pageItems = filtered.slice(startIdx, startIdx + pageSize);

            document.getElementById('results-count-badge').textContent = `${totalItems} ${totalItems === 1 ? 'record' : 'records'}`;

            const tableWrapper = document.getElementById('table-wrapper');
            const mobileWrapper = document.getElementById('mobile-cards-wrapper');
            const emptyState = document.getElementById('empty-state-container');
            const paginationFooter = document.getElementById('pagination-footer');

            if (totalItems === 0) {
                tableWrapper.classList.add('hidden');
                mobileWrapper.classList.add('hidden');
                paginationFooter.classList.add('hidden');
                emptyState.classList.remove('hidden');

                const isFiltered = !forceZeroRecordsDemo && hasActiveFilters();
                document.getElementById('empty-state-title').textContent = isFiltered
                    ? 'No matching inquiries found'
                    : 'No inquiries found';
                document.getElementById('empty-state-desc').textContent = isFiltered
                    ? 'No customer inquiries match your current search or filter criteria. Try adjusting or resetting your filters.'
                    : 'Customer inquiries will appear here when customers submit requests about properties.';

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
                const agentHtml = agent
                    ? `<div class="flex items-center gap-2">
                           <span class="w-6 h-6 rounded-full bg-[#0F172A] text-white text-[10px] font-semibold flex items-center justify-center shrink-0">
                               ${agent.name.split(' ').map(n => n[0]).slice(0, 2).join('')}
                           </span>
                           <span class="text-[#0F172A] font-medium truncate max-w-[140px]">${agent.name}</span>
                       </div>`
                    : `<span class="inline-flex items-center gap-1.5 text-xs font-medium text-[#DC2626] bg-red-50 border border-red-200/80 px-2 py-0.5 rounded">
                           Unassigned
                       </span>`;

                return `
                    <tr class="hover:bg-[#F8F9FA] transition-colors group">
                        <td class="py-3.5 pl-5 pr-3 whitespace-nowrap">
                            <button type="button" onclick="openDetailsDrawer(${item.id})" class="font-mono text-xs font-semibold text-[#0F172A] hover:text-[#B49155] transition-colors">
                                ${item.reference}
                            </button>
                        </td>
                        <td class="py-3.5 px-3">
                            <div class="font-medium text-[#0F172A]">${item.customerName}</div>
                            <div class="text-xs text-[#64748B]">${item.customerEmail}</div>
                        </td>
                        <td class="py-3.5 px-3">
                            <div class="font-medium text-[#0F172A] max-w-[230px] truncate" title="${item.propertyTitle}">${item.propertyTitle}</div>
                            <div class="text-xs text-[#64748B]">${item.propertyLocation}</div>
                        </td>
                        <td class="py-3.5 px-3 whitespace-nowrap">
                            ${agentHtml}
                        </td>
                        <td class="py-3.5 px-3 whitespace-nowrap text-xs text-[#64748B]">
                            ${formatDisplayDate(item.inquiryDate)}
                        </td>
                        <td class="py-3.5 px-3 whitespace-nowrap">
                            ${renderStatusBadge(item.status)}
                        </td>
                        <td class="py-3.5 pl-3 pr-5 whitespace-nowrap text-right">
                            <div class="inline-flex items-center justify-end gap-1.5">
                                <button type="button" onclick="openDetailsDrawer(${item.id})" class="px-2.5 py-1.5 rounded-lg border border-[#E2E8F0] bg-white hover:bg-slate-50 text-xs font-medium text-[#0F172A] transition-colors">
                                    View
                                </button>
                                <button type="button" onclick="openAssignModal(${item.id})" class="px-2.5 py-1.5 rounded-lg ${agent ? 'border border-[#E2E8F0] bg-white hover:bg-slate-50 text-[#0F172A]' : 'bg-[#0F172A] hover:bg-[#1E293B] text-white'} text-xs font-medium transition-colors">
                                    ${agent ? 'Reassign' : 'Assign'}
                                </button>
                            </div>
                        </td>
                    </tr>
                `;
            }).join('');

            // Render Mobile Cards
            mobileWrapper.innerHTML = pageItems.map(item => {
                const agent = getAgentById(item.agentId);
                return `
                    <div class="p-4 space-y-3">
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <span class="font-mono text-xs font-semibold text-[#64748B]">${item.reference}</span>
                                <h3 class="font-medium text-sm text-[#0F172A] mt-0.5">${item.customerName}</h3>
                                <p class="text-xs text-[#64748B]">${item.customerEmail}</p>
                            </div>
                            ${renderStatusBadge(item.status)}
                        </div>

                        <div class="p-2.5 rounded-lg bg-[#F8F9FA] border border-[#E2E8F0] text-xs space-y-1">
                            <p class="font-medium text-[#0F172A]">${item.propertyTitle}</p>
                            <div class="flex items-center justify-between text-[#64748B]">
                                <span>Agent: <strong class="font-medium ${agent ? 'text-[#0F172A]' : 'text-[#DC2626]'}">${agent ? agent.name : 'Unassigned'}</strong></span>
                                <span>${formatDisplayDate(item.inquiryDate)}</span>
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-2 pt-1">
                            <button type="button" onclick="openDetailsDrawer(${item.id})" class="h-9 px-3 rounded-lg border border-[#E2E8F0] bg-white text-xs font-medium text-[#0F172A]">
                                View Details
                            </button>
                            <button type="button" onclick="openAssignModal(${item.id})" class="h-9 px-3 rounded-lg bg-[#0F172A] text-white text-xs font-medium">
                                ${agent ? 'Reassign Agent' : 'Assign Agent'}
                            </button>
                        </div>
                    </div>
                `;
            }).join('');

            // Render Pagination
            const showingFrom = startIdx + 1;
            const showingTo = Math.min(startIdx + pageSize, totalItems);
            document.getElementById('pagination-summary').innerHTML =
                `Showing <span class="font-medium text-[#0F172A]">${showingFrom}</span> to <span class="font-medium text-[#0F172A]">${showingTo}</span> of <span class="font-medium text-[#0F172A]">${totalItems}</span> inquiries`;

            let pageButtons = `
                <button type="button" onclick="goToPage(${currentPage - 1})" ${currentPage === 1 ? 'disabled' : ''} class="px-2.5 py-1.5 rounded-lg border border-[#E2E8F0] bg-white text-xs font-medium text-[#0F172A] disabled:opacity-40 disabled:cursor-not-allowed hover:bg-slate-50">
                    Previous
                </button>
            `;
            for (let p = 1; p <= totalPages; p++) {
                const activeCls = p === currentPage
                    ? 'bg-[#0F172A] text-white border-[#0F172A]'
                    : 'bg-white text-[#0F172A] border-[#E2E8F0] hover:bg-slate-50';
                pageButtons += `
                    <button type="button" onclick="goToPage(${p})" class="w-8 h-8 rounded-lg border text-xs font-medium ${activeCls}">
                        ${p}
                    </button>
                `;
            }
            pageButtons += `
                <button type="button" onclick="goToPage(${currentPage + 1})" ${currentPage === totalPages ? 'disabled' : ''} class="px-2.5 py-1.5 rounded-lg border border-[#E2E8F0] bg-white text-xs font-medium text-[#0F172A] disabled:opacity-40 disabled:cursor-not-allowed hover:bg-slate-50">
                    Next
                </button>
            `;
            document.getElementById('pagination-controls').innerHTML = pageButtons;
        }

        function goToPage(page) {
            currentPage = page;
            renderInquiries();
        }

        function applyFilters() {
            currentPage = 1;
            renderInquiries();
        }

        function resetFilters() {
            document.getElementById('filter-search').value = '';
            document.getElementById('filter-status').value = '';
            document.getElementById('filter-agent').value = '';
            document.getElementById('filter-date-from').value = '';
            document.getElementById('filter-date-to').value = '';
            currentPage = 1;
            renderInquiries();
        }

        function quickFilterSummary(mode) {
            if (forceZeroRecordsDemo) return;
            resetFilters();
            if (mode === 'New' || mode === 'In Progress') {
                document.getElementById('filter-status').value = mode;
            } else if (mode === 'unassigned') {
                document.getElementById('filter-agent').value = 'unassigned';
            }
            applyFilters();
        }

        // ======================================================================
        // 4F. INQUIRY DETAILS DRAWER
        // ======================================================================
        function openDetailsDrawer(inquiryId) {
            const item = inquiries.find(i => i.id === inquiryId);
            if (!item) return;

            activeInquiryId = item.id;
            const agent = getAgentById(item.agentId);

            document.getElementById('drawer-ref').textContent = item.reference;
            document.getElementById('drawer-status-badge').innerHTML = renderStatusBadge(item.status);
            document.getElementById('drawer-status-select').value = item.status;
            document.getElementById('drawer-assign-btn-label').textContent = agent ? 'Reassign Agent' : 'Assign Agent';

            // Customer Info
            document.getElementById('drawer-customer-name').textContent = item.customerName;
            document.getElementById('drawer-customer-email').textContent = item.customerEmail;
            document.getElementById('drawer-customer-phone').textContent = item.customerPhone || 'Not provided';

            // Property Info
            document.getElementById('drawer-property-image').src = item.propertyImage;
            document.getElementById('drawer-property-purpose').textContent = item.propertyPurpose;
            document.getElementById('drawer-property-title').textContent = item.propertyTitle;
            document.getElementById('drawer-property-location').querySelector('span').textContent = item.propertyLocation;

            // Inquiry Info
            document.getElementById('drawer-inquiry-date').textContent = formatDisplayDate(item.inquiryDate);
            document.getElementById('drawer-inquiry-status-text').textContent = item.status;
            document.getElementById('drawer-inquiry-agent').textContent = agent ? agent.name : 'Unassigned';
            document.getElementById('drawer-inquiry-message').textContent = item.message;

            // History Timeline
            const historyList = document.getElementById('drawer-history-list');
            historyList.innerHTML = item.history.map((entry, idx) => `
                <li class="pl-5 relative">
                    <span class="w-2.5 h-2.5 rounded-full ${idx === 0 ? 'bg-[#B49155] ring-4 ring-[#B49155]/15' : 'bg-slate-300'} absolute -left-[5.5px] top-1.5"></span>
                    <div class="flex flex-wrap items-center justify-between gap-1">
                        <p class="text-xs font-semibold text-[#0F172A]">${entry.title}</p>
                        <time class="text-[11px] text-[#64748B]">${entry.timestamp}</time>
                    </div>
                    <p class="text-xs text-[#64748B] mt-0.5">${entry.detail}</p>
                </li>
            `).join('');

            document.getElementById('details-drawer-overlay').classList.remove('hidden');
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

        function confirmAgentAssignment() {
            if (!selectedAssignAgentId) {
                document.getElementById('assign-validation-error').classList.remove('hidden');
                document.getElementById('agent-search-input').classList.add('border-[#DC2626]');
                document.getElementById('agent-search-input').focus();
                return;
            }

            const inquiry = inquiries.find(i => i.id === activeInquiryId);
            const agent = getAgentById(selectedAssignAgentId);
            if (!inquiry || !agent) return;

            inquiry.agentId = agent.id;
            if (inquiry.status === 'New') {
                inquiry.status = 'Assigned';
            }

            const nowStamp = '2026-12-08 11:57';
            inquiry.history.unshift({
                timestamp: nowStamp,
                title: `Assigned to ${agent.name}`,
                detail: `Agent assigned by System Administrator. Status is ${inquiry.status}.`
            });

            closeAssignModal();
            renderInquiries();

            if (!document.getElementById('details-drawer-overlay').classList.contains('hidden')) {
                openDetailsDrawer(inquiry.id);
            }

            showFlash('success', `Inquiry ${inquiry.reference} has been assigned to ${agent.name}.`);
        }

        // ======================================================================
        // STATUS UPDATE WITH CONFIRMATION DIALOG
        // ======================================================================
        function promptStatusChange(newStatus) {
            const inquiry = inquiries.find(i => i.id === activeInquiryId);
            if (!inquiry || inquiry.status === newStatus) return;

            pendingStatusValue = newStatus;
            document.getElementById('confirm-dialog-message').textContent =
                `Change status of ${inquiry.reference} from "${inquiry.status}" to "${newStatus}"?`;
            document.getElementById('confirm-dialog-overlay').classList.remove('hidden');
        }

        function closeConfirmDialog() {
            document.getElementById('confirm-dialog-overlay').classList.add('hidden');
            const inquiry = inquiries.find(i => i.id === activeInquiryId);
            if (inquiry) {
                document.getElementById('drawer-status-select').value = inquiry.status;
            }
            pendingStatusValue = null;
        }

        function executeStatusChange() {
            const inquiry = inquiries.find(i => i.id === activeInquiryId);
            if (!inquiry || !pendingStatusValue) return;

            const oldStatus = inquiry.status;
            inquiry.status = pendingStatusValue;
            inquiry.history.unshift({
                timestamp: '2026-12-08 11:57',
                title: `Status changed to ${pendingStatusValue}`,
                detail: `Updated from ${oldStatus} by System Administrator.`
            });

            document.getElementById('confirm-dialog-overlay').classList.add('hidden');
            pendingStatusValue = null;

            renderInquiries();
            openDetailsDrawer(inquiry.id);
            showFlash('success', `Inquiry ${inquiry.reference} status updated to ${inquiry.status}.`);
        }

        // ======================================================================
        // FLASH MESSAGES, MOBILE SIDEBAR & EMPTY STATE DEMO TOGGLE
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
                icon.innerHTML = `<svg class="w-4 h-4 shrink-0 text-[#B49155]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>`;
            }

            msg.textContent = text;
            banner.classList.remove('hidden');
        }

        function hideFlash() {
            document.getElementById('flash-banner').classList.add('hidden');
        }

        function toggleMobileSidebar(open) {
            const sidebar = document.getElementById('admin-sidebar');
            const backdrop = document.getElementById('sidebar-backdrop');
            if (open) {
                sidebar.classList.remove('-translate-x-full');
                backdrop.classList.remove('hidden');
            } else {
                sidebar.classList.add('-translate-x-full');
                backdrop.classList.add('hidden');
            }
        }

        function toggleEmptyStateDemo() {
            forceZeroRecordsDemo = !forceZeroRecordsDemo;
            document.getElementById('empty-demo-label').textContent = forceZeroRecordsDemo
                ? 'Exit Empty State'
                : 'Preview Empty State';
            renderInquiries();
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
        document.addEventListener('DOMContentLoaded', renderInquiries);
    </script>
</body>
</html>