<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ESTATE LUXE — Admin Dashboard</title>
    
    <!-- Google Fonts: Plus Jakarta Sans & Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Plus+Jakarta+Sans:wght@500;600;700&display=swap" rel="stylesheet">
    
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        luxe: {
                            primary: '#0F172A',     // Deep Navy
                            secondary: '#1E293B',   // Slate Navy
                            bg: '#F8F9FA',          // Light Gray Background
                            accent: '#B49155',      // Muted Executive Gold
                            card: '#FFFFFF',        // Pure White Card
                            text: '#0F172A',        // Main Text
                            muted: '#64748B',       // Secondary Text
                            border: '#E2E8F0',      // Light Border
                        }
                    },
                    fontFamily: {
                        heading: ['"Plus Jakarta Sans"', 'sans-serif'],
                        sans: ['"Inter"', 'sans-serif'],
                    }
                }
            }
        }
    </script>
</head>
<body class="bg-luxe-bg text-luxe-text font-sans antialiased selection:bg-luxe-accent/20 selection:text-luxe-primary">

    <!-- Mobile Sidebar Backdrop -->
    <div id="sidebar-backdrop" class="fixed inset-0 bg-luxe-primary/50 z-30 hidden lg:hidden transition-opacity"></div>

    <div class="min-h-screen flex">
        
        <!-- ============================================================== -->
        <!-- A. SIDEBAR NAVIGATION (Blade: @@include('layouts.sidebar'))      -->
        <!-- ============================================================== -->
        <aside id="sidebar" class="fixed inset-y-0 left-0 z-40 w-64 bg-luxe-primary text-white transform -translate-x-full lg:translate-x-0 lg:static lg:inset-auto flex flex-col transition-transform duration-200 ease-in-out border-r border-luxe-secondary">
            
            <!-- Brand Logo -->
            <div class="h-16 flex items-center justify-between px-6 border-b border-luxe-secondary shrink-0">
                <a href="#" class="flex items-center gap-3">
                    <div class="w-8 h-8 rounded bg-luxe-secondary border border-luxe-accent/50 flex items-center justify-center text-luxe-accent font-heading font-bold text-sm">
                        EL
                    </div>
                    <div>
                        <span class="font-heading font-bold tracking-wider text-sm text-white block leading-none">ESTATE LUXE</span>
                        <span class="text-[10px] tracking-widest uppercase text-luxe-accent font-medium mt-1 block">Executive Suite</span>
                    </div>
                </a>
                <!-- Close Sidebar Button (Mobile) -->
                <button id="close-sidebar" type="button" class="lg:hidden text-slate-400 hover:text-white p-1 rounded">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <!-- Navigation Links -->
            <nav class="flex-1 overflow-y-auto py-5 px-3 space-y-6">
                
                <!-- Group: Overview -->
                <div>
                    <p class="px-3 text-[11px] font-semibold uppercase tracking-wider text-slate-400 mb-2">Overview</p>
                    <ul class="space-y-1">
                        <li>
                            <a href="#" class="flex items-center gap-3 px-3 py-2.5 rounded-lg bg-luxe-secondary text-white font-medium text-sm border-l-2 border-luxe-accent">
                                <svg class="w-4 h-4 text-luxe-accent shrink-0" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
                                </svg>
                                <span>Dashboard</span>
                            </a>
                        </li>
                    </ul>
                </div>

                <!-- Group: Core Management -->
                <div>
                    <p class="px-3 text-[11px] font-semibold uppercase tracking-wider text-slate-400 mb-2">Agency Management</p>
                    <ul class="space-y-1">
                        <li>
                            <a href="#" class="flex items-center gap-3 px-3 py-2 rounded-lg text-slate-300 hover:bg-luxe-secondary/70 hover:text-white text-sm transition-colors">
                                <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                                </svg>
                                <span>Property Management</span>
                            </a>
                        </li>
                        <li>
                            <a href="#" class="flex items-center gap-3 px-3 py-2 rounded-lg text-slate-300 hover:bg-luxe-secondary/70 hover:text-white text-sm transition-colors">
                                <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
                                </svg>
                                <span>User Management</span>
                            </a>
                        </li>
                        <li>
                            <a href="#" class="flex items-center justify-between px-3 py-2 rounded-lg text-slate-300 hover:bg-luxe-secondary/70 hover:text-white text-sm transition-colors">
                                <div class="flex items-center gap-3">
                                    <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z" />
                                    </svg>
                                    <span>Inquiries</span>
                                </div>
                                <span class="text-xs font-medium bg-luxe-secondary text-slate-200 px-2 py-0.5 rounded-full">14</span>
                            </a>
                        </li>
                        <li>
                            <a href="#" class="flex items-center gap-3 px-3 py-2 rounded-lg text-slate-300 hover:bg-luxe-secondary/70 hover:text-white text-sm transition-colors">
                                <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                </svg>
                                <span>Appointments</span>
                            </a>
                        </li>
                    </ul>
                </div>

                <!-- Group: Transactions & Finance -->
                <div>
                    <p class="px-3 text-[11px] font-semibold uppercase tracking-wider text-slate-400 mb-2">Transactions & Finance</p>
                    <ul class="space-y-1">
                        <li>
                            <a href="#" class="flex items-center gap-3 px-3 py-2 rounded-lg text-slate-300 hover:bg-luxe-secondary/70 hover:text-white text-sm transition-colors">
                                <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                                <span>Deals</span>
                            </a>
                        </li>
                        <li>
                            <a href="#" class="flex items-center gap-3 px-3 py-2 rounded-lg text-slate-300 hover:bg-luxe-secondary/70 hover:text-white text-sm transition-colors">
                                <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                </svg>
                                <span>Contracts</span>
                            </a>
                        </li>
                        <li>
                            <a href="#" class="flex items-center gap-3 px-3 py-2 rounded-lg text-slate-300 hover:bg-luxe-secondary/70 hover:text-white text-sm transition-colors">
                                <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 14l6-6m-5.5.5h.01m4.99 5h.01M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16l3.5-2 3.5 2 3.5-2 3.5 2z" />
                                </svg>
                                <span>Invoices</span>
                            </a>
                        </li>
                        <li>
                            <a href="#" class="flex items-center gap-3 px-3 py-2 rounded-lg text-slate-300 hover:bg-luxe-secondary/70 hover:text-white text-sm transition-colors">
                                <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z" />
                                </svg>
                                <span>Payments</span>
                            </a>
                        </li>
                        <li>
                            <a href="#" class="flex items-center gap-3 px-3 py-2 rounded-lg text-slate-300 hover:bg-luxe-secondary/70 hover:text-white text-sm transition-colors">
                                <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                                <span>Agent Commissions</span>
                            </a>
                        </li>
                    </ul>
                </div>

                <!-- Group: System -->
                <div>
                    <p class="px-3 text-[11px] font-semibold uppercase tracking-wider text-slate-400 mb-2">System</p>
                    <ul class="space-y-1">
                        <li>
                            <a href="#" class="flex items-center gap-3 px-3 py-2 rounded-lg text-slate-300 hover:bg-luxe-secondary/70 hover:text-white text-sm transition-colors">
                                <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                </svg>
                                <span>Reports</span>
                            </a>
                        </li>
                        <li>
                            <a href="#" class="flex items-center gap-3 px-3 py-2 rounded-lg text-slate-300 hover:bg-luxe-secondary/70 hover:text-white text-sm transition-colors">
                                <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                </svg>
                                <span>Settings</span>
                            </a>
                        </li>
                    </ul>
                </div>

            </nav>

            <!-- Sidebar Footer -->
            <div class="p-4 border-t border-luxe-secondary text-xs text-slate-400">
                <p>ESTATE LUXE v1.0</p>
                <p class="mt-0.5 text-slate-500">Agency Management Portal</p>
            </div>
        </aside>

        <!-- ============================================================== -->
        <!-- MAIN CONTENT WRAPPER                                           -->
        <!-- ============================================================== -->
        <div class="flex-1 flex flex-col min-w-0">

            <!-- ========================================================== -->
            <!-- B. TOP NAVIGATION BAR (Blade: @@include('layouts.topbar'))   -->
            <!-- ========================================================== -->
            <header class="h-16 bg-luxe-card border-b border-luxe-border px-4 sm:px-6 lg:px-8 flex items-center justify-between sticky top-0 z-20">
                
                <!-- Left: Sidebar Toggle & Current Page Title -->
                <div class="flex items-center gap-3">
                    <button id="sidebar-toggle" type="button" class="p-2 rounded-lg text-luxe-muted hover:text-luxe-primary hover:bg-luxe-bg focus:outline-none focus:ring-2 focus:ring-luxe-border" aria-label="Toggle Sidebar">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                    </button>
                    <h1 class="font-heading font-semibold text-base sm:text-lg text-luxe-primary tracking-tight">Dashboard</h1>
                </div>

                <!-- Right: Notifications & Admin Profile Dropdown -->
                <div class="flex items-center gap-3 sm:gap-4">
                    
                    <!-- Notification Bell -->
                    <div class="relative">
                        <button id="notif-btn" type="button" class="relative p-2 rounded-lg text-luxe-muted hover:text-luxe-primary hover:bg-luxe-bg focus:outline-none focus:ring-2 focus:ring-luxe-border" aria-label="Notifications">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                            </svg>
                            <span class="absolute top-1.5 right-1.5 w-2 h-2 rounded-full bg-luxe-accent"></span>
                        </button>
                        
                        <!-- Notification Dropdown -->
                        <div id="notif-menu" class="hidden absolute right-0 mt-2 w-72 bg-luxe-card rounded-lg shadow-sm border border-luxe-border py-2 z-30">
                            <div class="px-4 py-2 border-b border-luxe-border flex items-center justify-between">
                                <span class="text-xs font-semibold text-luxe-primary">Notifications</span>
                                <span class="text-[11px] text-luxe-accent font-medium">2 New</span>
                            </div>
                            <div class="divide-y divide-luxe-border max-h-60 overflow-y-auto">
                                <a href="#" class="block px-4 py-2.5 hover:bg-luxe-bg">
                                    <p class="text-xs font-medium text-luxe-primary">New Property Submission</p>
                                    <p class="text-[11px] text-luxe-muted mt-0.5">Awaiting approval from assigned agent.</p>
                                </a>
                                <a href="#" class="block px-4 py-2.5 hover:bg-luxe-bg">
                                    <p class="text-xs font-medium text-luxe-primary">Pending Customer Inquiry</p>
                                    <p class="text-[11px] text-luxe-muted mt-0.5">Requires agent assignment.</p>
                                </a>
                            </div>
                        </div>
                    </div>

                    <div class="h-5 w-px bg-luxe-border hidden sm:block"></div>

                    <!-- Admin Profile Dropdown -->
                    <div class="relative">
                        <button id="profile-btn" type="button" class="flex items-center gap-2.5 p-1.5 rounded-lg hover:bg-luxe-bg focus:outline-none focus:ring-2 focus:ring-luxe-border">
                            <!-- Avatar -->
                            <div class="w-8 h-8 rounded-full bg-luxe-primary text-white flex items-center justify-center text-xs font-heading font-semibold border border-luxe-accent/40">
                                {{ $profileInitials }}
                            </div>
                            <!-- Admin Name -->
                            <div class="hidden sm:block text-left">
                                <p class="text-xs font-semibold text-luxe-primary leading-tight">{{ $dashboardUser->name ?: '—' }}</p>
                                <p class="text-[11px] text-luxe-muted leading-tight">{{ $activeRole ? \Illuminate\Support\Str::headline($activeRole->name) : '—' }}</p>
                            </div>
                            <svg class="w-4 h-4 text-luxe-muted hidden sm:block" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                            </svg>
                        </button>

                        <!-- Dropdown Menu -->
                        <div id="profile-menu" class="hidden absolute right-0 mt-2 w-48 bg-luxe-card rounded-lg shadow-sm border border-luxe-border py-1.5 z-30">
                            <div class="px-4 py-2 border-b border-luxe-border sm:hidden">
                                <p class="text-xs font-semibold text-luxe-primary">{{ $dashboardUser->name ?: '—' }}</p>
                                <p class="text-[11px] text-luxe-muted">{{ $activeRole ? \Illuminate\Support\Str::headline($activeRole->name) : '—' }}</p>
                            </div>
                            <a href="#" class="flex items-center gap-2.5 px-4 py-2 text-xs text-luxe-text hover:bg-luxe-bg">
                                <svg class="w-4 h-4 text-luxe-muted" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                                </svg>
                                <span>My Profile</span>
                            </a>
                            <a href="#" class="flex items-center gap-2.5 px-4 py-2 text-xs text-luxe-text hover:bg-luxe-bg">
                                <svg class="w-4 h-4 text-luxe-muted" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                                </svg>
                                <span>Account Settings</span>
                            </a>
                            <div class="my-1 border-t border-luxe-border"></div>
                            <!-- Laravel POST Logout Form Pattern -->
                            <form method="POST" action="#logout" onsubmit="event.preventDefault(); showToast('Logged out successfully.');">
                                <button type="submit" class="w-full flex items-center gap-2.5 px-4 py-2 text-xs text-red-600 hover:bg-red-50 text-left">
                                    <svg class="w-4 h-4 text-red-500" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                                    </svg>
                                    <span>Logout</span>
                                </button>
                            </form>
                        </div>
                    </div>

                </div>
            </header>

            <!-- ========================================================== -->
            <!-- 5. DASHBOARD MAIN CONTENT (Blade: @yield('content'))       -->
            <!-- ========================================================== -->
            <main class="flex-1 p-4 sm:p-6 lg:p-8 max-w-7xl w-full mx-auto space-y-6">

                <!-- 5A. Welcome Section & 5F. Quick Actions -->
                <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
                    <div>
                        <h2 class="font-heading font-bold text-xl sm:text-2xl text-luxe-primary tracking-tight">Welcome back, Admin</h2>
                        <p class="text-sm text-luxe-muted mt-1">Here's an overview of your agency's activities.</p>
                    </div>

                    <!-- 5F. Quick Actions -->
                    <div class="flex flex-wrap items-center gap-2.5">
                        <a href="#" class="inline-flex items-center gap-2 px-3.5 py-2 rounded-lg bg-luxe-primary text-white text-xs font-medium hover:bg-luxe-secondary transition-colors shadow-sm">
                            <svg class="w-4 h-4 text-luxe-accent" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                            </svg>
                            <span>Add Property</span>
                        </a>
                        <a href="#" class="inline-flex items-center gap-2 px-3.5 py-2 rounded-lg bg-luxe-card text-luxe-primary border border-luxe-border text-xs font-medium hover:bg-luxe-bg transition-colors shadow-sm">
                            <svg class="w-4 h-4 text-luxe-muted" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z" />
                            </svg>
                            <span>Add User</span>
                        </a>
                        <a href="#" class="inline-flex items-center gap-2 px-3.5 py-2 rounded-lg bg-luxe-card text-luxe-primary border border-luxe-border text-xs font-medium hover:bg-luxe-bg transition-colors shadow-sm">
                            <span>View Properties</span>
                        </a>
                        <a href="#" class="inline-flex items-center gap-2 px-3.5 py-2 rounded-lg bg-luxe-card text-luxe-primary border border-luxe-border text-xs font-medium hover:bg-luxe-bg transition-colors shadow-sm">
                            <span>View Inquiries</span>
                        </a>
                    </div>
                </div>

                <!-- 5B. Four Summary Cards -->
                <section aria-label="Agency Summary Metrics" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-5">
                    
                    <!-- Card 1: Total Properties -->
                    <div class="bg-luxe-card rounded-lg border border-luxe-border p-5 shadow-sm flex items-start justify-between">
                        <div>
                            <p class="text-xs font-medium text-luxe-muted uppercase tracking-wider">Total Properties</p>
                            <p class="font-heading font-bold text-2xl sm:text-3xl text-luxe-primary mt-2">{{ $propertyStatistics['total_properties'] ?? '—' }}</p>
                        </div>
                        <div class="w-10 h-10 rounded-lg bg-luxe-bg border border-luxe-border flex items-center justify-center text-luxe-primary shrink-0">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                            </svg>
                        </div>
                    </div>

                    <!-- Card 2: Total Agents -->
                    <div class="bg-luxe-card rounded-lg border border-luxe-border p-5 shadow-sm flex items-start justify-between">
                        <div>
                            <p class="text-xs font-medium text-luxe-muted uppercase tracking-wider">Total Agents</p>
                            <p class="font-heading font-bold text-2xl sm:text-3xl text-luxe-primary mt-2">{{ $userAdministrationSummary['agents'] ?? '—' }}</p>
                        </div>
                        <div class="w-10 h-10 rounded-lg bg-luxe-bg border border-luxe-border flex items-center justify-center text-luxe-primary shrink-0">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                            </svg>
                        </div>
                    </div>

                    <!-- Card 3: Total Customers -->
                    <div class="bg-luxe-card rounded-lg border border-luxe-border p-5 shadow-sm flex items-start justify-between">
                        <div>
                            <p class="text-xs font-medium text-luxe-muted uppercase tracking-wider">Total Customers</p>
                            <p class="font-heading font-bold text-2xl sm:text-3xl text-luxe-primary mt-2">{{ $userAdministrationSummary['customers'] ?? '—' }}</p>
                        </div>
                        <div class="w-10 h-10 rounded-lg bg-luxe-bg border border-luxe-border flex items-center justify-center text-luxe-primary shrink-0">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" />
                            </svg>
                        </div>
                    </div>

                    <!-- Card 4: Pending Inquiries -->
                    <div class="bg-luxe-card rounded-lg border border-luxe-border p-5 shadow-sm flex items-start justify-between">
                        <div>
                            <p class="text-xs font-medium text-luxe-muted uppercase tracking-wider">Pending Inquiries</p>
                            <p class="font-heading font-bold text-2xl sm:text-3xl text-luxe-primary mt-2">14</p>
                        </div>
                        <div class="w-10 h-10 rounded-lg bg-amber-50 border border-amber-200/70 flex items-center justify-center text-luxe-accent shrink-0">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z" />
                            </svg>
                        </div>
                    </div>

                </section>

                <!-- 5C. Recent Property Submissions Table -->
                <section class="bg-luxe-card rounded-lg border border-luxe-border shadow-sm overflow-hidden">
                    <div class="px-5 py-4 border-b border-luxe-border flex items-center justify-between">
                        <div>
                            <h3 class="font-heading font-semibold text-base text-luxe-primary">Recent Property Submissions</h3>
                            <p class="text-xs text-luxe-muted mt-0.5">Latest property listings submitted for administrative review.</p>
                        </div>
                        <a href="#" class="text-xs font-medium text-luxe-primary hover:text-luxe-accent transition-colors">View All &rarr;</a>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse">
                            <thead>
                                <tr class="bg-luxe-bg border-b border-luxe-border text-[11px] font-semibold uppercase tracking-wider text-luxe-muted">
                                    <th class="py-3 px-5">Property Name</th>
                                    <th class="py-3 px-5">Property Type</th>
                                    <th class="py-3 px-5">Submitted By</th>
                                    <th class="py-3 px-5">Submission Date</th>
                                    <th class="py-3 px-5">Approval Status</th>
                                    <th class="py-3 px-5 text-right">Action</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-luxe-border text-sm">
                                @foreach ($recentProperties as $property)
                                <tr class="hover:bg-luxe-bg/60 transition-colors">
                                    <td class="py-3.5 px-5 font-medium text-luxe-primary whitespace-nowrap">{{ $property->title ?: '—' }}@if ($property->property_code) ({{ $property->property_code }})@endif</td>
                                    <td class="py-3.5 px-5 text-luxe-muted whitespace-nowrap">{{ $property->category?->name ?? '—' }}</td>
                                    <td class="py-3.5 px-5 text-luxe-text whitespace-nowrap">{{ $property->creator?->name ?? '—' }}</td>
                                    <td class="py-3.5 px-5 text-luxe-muted whitespace-nowrap">{{ $property->created_at?->format('M d, Y') ?? '—' }}</td>
                                    <td class="py-3.5 px-5 whitespace-nowrap">
                                        <span @class([
                                            'inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium',
                                            'bg-emerald-50 text-emerald-700 border border-emerald-200' => $property->approval_status === 'approved',
                                            'bg-red-50 text-red-700 border border-red-200' => $property->approval_status === 'rejected',
                                            'bg-amber-50 text-amber-700 border border-amber-200' => ! in_array($property->approval_status, ['approved', 'rejected'], true),
                                        ])>
                                            {{ $property->approval_status ? ucfirst($property->approval_status) : '—' }}
                                        </span>
                                    </td>
                                    <td class="py-3.5 px-5 text-right whitespace-nowrap">
                                        <a href="#" class="text-xs font-medium text-luxe-primary hover:text-luxe-accent underline underline-offset-4">{{ $property->approval_status === 'pending' ? 'Review' : 'View' }}</a>
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </section>

                <!-- Lower Two-Column Grid: 5D. Recent Inquiries & 5E. Upcoming Appointments -->
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                    
                    <!-- 5D. Recent Inquiries -->
                    <section class="bg-luxe-card rounded-lg border border-luxe-border shadow-sm overflow-hidden flex flex-col">
                        <div class="px-5 py-4 border-b border-luxe-border flex items-center justify-between">
                            <div>
                                <h3 class="font-heading font-semibold text-base text-luxe-primary">Recent Inquiries</h3>
                                <p class="text-xs text-luxe-muted mt-0.5">Latest customer property inquiries.</p>
                            </div>
                            <a href="#" class="text-xs font-medium text-luxe-primary hover:text-luxe-accent transition-colors">View All &rarr;</a>
                        </div>

                        <div class="overflow-x-auto flex-1">
                            <table class="w-full text-left border-collapse">
                                <thead>
                                    <tr class="bg-luxe-bg border-b border-luxe-border text-[11px] font-semibold uppercase tracking-wider text-luxe-muted">
                                        <th class="py-3 px-4">Customer / Property</th>
                                        <th class="py-3 px-4">Assigned Agent</th>
                                        <th class="py-3 px-4">Date</th>
                                        <th class="py-3 px-4">Status</th>
                                        <th class="py-3 px-4 text-right">Action</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-luxe-border text-sm">
                                    <tr class="hover:bg-luxe-bg/60 transition-colors">
                                        <td class="py-3 px-4">
                                            <p class="font-medium text-luxe-primary text-xs">Customer #412</p>
                                            <p class="text-[11px] text-luxe-muted truncate max-w-[160px]">Oakridge Manor Residence</p>
                                        </td>
                                        <td class="py-3 px-4 text-xs text-luxe-text whitespace-nowrap">Unassigned</td>
                                        <td class="py-3 px-4 text-xs text-luxe-muted whitespace-nowrap">Dec 07, 2026</td>
                                        <td class="py-3 px-4 whitespace-nowrap">
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-medium bg-amber-50 text-amber-700 border border-amber-200">
                                                Pending
                                            </span>
                                        </td>
                                        <td class="py-3 px-4 text-right whitespace-nowrap">
                                            <a href="#" class="text-xs font-medium text-luxe-primary hover:text-luxe-accent">Assign</a>
                                        </td>
                                    </tr>

                                    <tr class="hover:bg-luxe-bg/60 transition-colors">
                                        <td class="py-3 px-4">
                                            <p class="font-medium text-luxe-primary text-xs">Customer #398</p>
                                            <p class="text-[11px] text-luxe-muted truncate max-w-[160px]">Harborview Penthouse Suite</p>
                                        </td>
                                        <td class="py-3 px-4 text-xs text-luxe-text whitespace-nowrap">Agent #102</td>
                                        <td class="py-3 px-4 text-xs text-luxe-muted whitespace-nowrap">Dec 06, 2026</td>
                                        <td class="py-3 px-4 whitespace-nowrap">
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-medium bg-blue-50 text-blue-700 border border-blue-200">
                                                In Progress
                                            </span>
                                        </td>
                                        <td class="py-3 px-4 text-right whitespace-nowrap">
                                            <a href="#" class="text-xs font-medium text-luxe-primary hover:text-luxe-accent">View</a>
                                        </td>
                                    </tr>

                                    <tr class="hover:bg-luxe-bg/60 transition-colors">
                                        <td class="py-3 px-4">
                                            <p class="font-medium text-luxe-primary text-xs">Customer #385</p>
                                            <p class="text-[11px] text-luxe-muted truncate max-w-[160px]">Cedar Grove Townhouse</p>
                                        </td>
                                        <td class="py-3 px-4 text-xs text-luxe-text whitespace-nowrap">Agent #101</td>
                                        <td class="py-3 px-4 text-xs text-luxe-muted whitespace-nowrap">Dec 05, 2026</td>
                                        <td class="py-3 px-4 whitespace-nowrap">
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-medium bg-emerald-50 text-emerald-700 border border-emerald-200">
                                                Resolved
                                            </span>
                                        </td>
                                        <td class="py-3 px-4 text-right whitespace-nowrap">
                                            <a href="#" class="text-xs font-medium text-luxe-primary hover:text-luxe-accent">View</a>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </section>

                    <!-- 5E. Upcoming Appointments -->
                    <section class="bg-luxe-card rounded-lg border border-luxe-border shadow-sm overflow-hidden flex flex-col">
                        <div class="px-5 py-4 border-b border-luxe-border flex items-center justify-between">
                            <div>
                                <h3 class="font-heading font-semibold text-base text-luxe-primary">Upcoming Appointments</h3>
                                <p class="text-xs text-luxe-muted mt-0.5">Scheduled property viewings and consultations.</p>
                            </div>
                            <a href="#" class="text-xs font-medium text-luxe-primary hover:text-luxe-accent transition-colors">View All &rarr;</a>
                        </div>

                        <div class="divide-y divide-luxe-border flex-1">
                            <!-- Appointment Item 1 -->
                            <div class="p-4 hover:bg-luxe-bg/60 transition-colors flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                <div class="space-y-1">
                                    <div class="flex items-center gap-2">
                                        <span class="text-xs font-semibold text-luxe-primary">Customer #398</span>
                                        <span class="text-luxe-muted text-xs">&bull;</span>
                                        <span class="text-xs text-luxe-muted">Agent #102</span>
                                    </div>
                                    <p class="text-xs text-luxe-text font-medium">Harborview Penthouse Suite</p>
                                    <div class="flex items-center gap-1.5 text-[11px] text-luxe-muted">
                                        <svg class="w-3.5 h-3.5 text-luxe-muted" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                        </svg>
                                        <span>Dec 08, 2026 &mdash; 10:30 AM</span>
                                    </div>
                                </div>
                                <div class="shrink-0">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        Confirmed
                                    </span>
                                </div>
                            </div>

                            <!-- Appointment Item 2 -->
                            <div class="p-4 hover:bg-luxe-bg/60 transition-colors flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                <div class="space-y-1">
                                    <div class="flex items-center gap-2">
                                        <span class="text-xs font-semibold text-luxe-primary">Customer #410</span>
                                        <span class="text-luxe-muted text-xs">&bull;</span>
                                        <span class="text-xs text-luxe-muted">Agent #104</span>
                                    </div>
                                    <p class="text-xs text-luxe-text font-medium">Oakridge Manor Residence</p>
                                    <div class="flex items-center gap-1.5 text-[11px] text-luxe-muted">
                                        <svg class="w-3.5 h-3.5 text-luxe-muted" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                        </svg>
                                        <span>Dec 09, 2026 &mdash; 02:00 PM</span>
                                    </div>
                                </div>
                                <div class="shrink-0">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-amber-50 text-amber-700 border border-amber-200">
                                        Scheduled
                                    </span>
                                </div>
                            </div>

                            <!-- Appointment Item 3 -->
                            <div class="p-4 hover:bg-luxe-bg/60 transition-colors flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                <div class="space-y-1">
                                    <div class="flex items-center gap-2">
                                        <span class="text-xs font-semibold text-luxe-primary">Customer #374</span>
                                        <span class="text-luxe-muted text-xs">&bull;</span>
                                        <span class="text-xs text-luxe-muted">Agent #101</span>
                                    </div>
                                    <p class="text-xs text-luxe-text font-medium">Cedar Grove Townhouse</p>
                                    <div class="flex items-center gap-1.5 text-[11px] text-luxe-muted">
                                        <svg class="w-3.5 h-3.5 text-luxe-muted" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                        </svg>
                                        <span>Dec 10, 2026 &mdash; 11:00 AM</span>
                                    </div>
                                </div>
                                <div class="shrink-0">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        Confirmed
                                    </span>
                                </div>
                            </div>
                        </div>
                    </section>

                </div>

            </main>

        </div>
    </div>

    <!-- Simple Toast Message Box (Replaces alert) -->
    <div id="toast-box" class="fixed bottom-4 right-4 bg-luxe-primary text-white text-xs font-medium px-4 py-3 rounded-lg shadow-md border border-luxe-secondary hidden z-50"></div>

    <!-- Lightweight Vanilla JS for Sidebar Toggle & Dropdowns -->
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const sidebar = document.getElementById('sidebar');
            const backdrop = document.getElementById('sidebar-backdrop');
            const sidebarToggle = document.getElementById('sidebar-toggle');
            const closeSidebar = document.getElementById('close-sidebar');

            const profileBtn = document.getElementById('profile-btn');
            const profileMenu = document.getElementById('profile-menu');
            const notifBtn = document.getElementById('notif-btn');
            const notifMenu = document.getElementById('notif-menu');

            // Toggle Sidebar on Mobile/Tablet & Desktop Collapse
            function toggleSidebar() {
                const isMobile = window.innerWidth < 1024;
                if (isMobile) {
                    const isClosed = sidebar.classList.contains('-translate-x-full');
                    if (isClosed) {
                        sidebar.classList.remove('-translate-x-full');
                        backdrop.classList.remove('hidden');
                    } else {
                        sidebar.classList.add('-translate-x-full');
                        backdrop.classList.add('hidden');
                    }
                } else {
                    sidebar.classList.toggle('hidden');
                }
            }

            sidebarToggle.addEventListener('click', toggleSidebar);
            closeSidebar.addEventListener('click', toggleSidebar);
            backdrop.addEventListener('click', toggleSidebar);

            // Profile Dropdown Toggle
            profileBtn.addEventListener('click', (e) => {
                e.stopPropagation();
                notifMenu.classList.add('hidden');
                profileMenu.classList.toggle('hidden');
            });

            // Notification Dropdown Toggle
            notifBtn.addEventListener('click', (e) => {
                e.stopPropagation();
                profileMenu.classList.add('hidden');
                notifMenu.classList.toggle('hidden');
            });

            // Close dropdowns on outside click
            document.addEventListener('click', () => {
                profileMenu.classList.add('hidden');
                notifMenu.classList.add('hidden');
            });
        });

        // Toast Helper
        function showToast(message) {
            const toast = document.getElementById('toast-box');
            toast.textContent = message;
            toast.classList.remove('hidden');
            setTimeout(() => {
                toast.classList.add('hidden');
            }, 3000);
        }
    </script>
</body>
</html>