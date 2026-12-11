<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $documentTitleBrand }} — My Profile</title>
    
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

    <div class="min-h-screen flex">
        <x-admin.sidebar />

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
                    <h1 class="font-heading font-semibold text-base sm:text-lg text-luxe-primary tracking-tight">My Profile</h1>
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
                                <p class="text-xs font-semibold text-luxe-primary leading-tight">{{ $user->name ?: '—' }}</p>
                                <p class="text-[11px] text-luxe-muted leading-tight">{{ \Illuminate\Support\Str::headline($activeRole->name) }}</p>
                            </div>
                            <svg class="w-4 h-4 text-luxe-muted hidden sm:block" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                            </svg>
                        </button>

                        <!-- Dropdown Menu -->
                        <div id="profile-menu" class="hidden absolute right-0 mt-2 w-48 bg-luxe-card rounded-lg shadow-sm border border-luxe-border py-1.5 z-30">
                            <div class="px-4 py-2 border-b border-luxe-border sm:hidden">
                                <p class="text-xs font-semibold text-luxe-primary">{{ $user->name ?: '—' }}</p>
                                <p class="text-[11px] text-luxe-muted">{{ \Illuminate\Support\Str::headline($activeRole->name) }}</p>
                            </div>
                            <a href="#" class="flex items-center gap-2.5 px-4 py-2 text-xs font-medium text-luxe-primary bg-luxe-bg">
                                <svg class="w-4 h-4 text-luxe-accent" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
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
            <!-- 4. ADMIN PROFILE MAIN CONTENT (Blade: @yield('content'))   -->
            <!-- ========================================================== -->
            <main class="flex-1 p-4 sm:p-6 lg:p-8 max-w-6xl w-full mx-auto space-y-6">

                <!-- 4A. Page Header & Breadcrumb -->
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                    <div>
                        <nav aria-label="Breadcrumb" class="flex items-center gap-2 text-xs text-luxe-muted mb-1.5">
                            <a href="#" class="hover:text-luxe-primary transition-colors">Dashboard</a>
                            <span>/</span>
                            <span class="text-luxe-primary font-medium">My Profile</span>
                        </nav>
                        <h2 class="font-heading font-bold text-xl sm:text-2xl text-luxe-primary tracking-tight">My Profile</h2>
                        <p class="text-sm text-luxe-muted mt-1">Manage your personal information and account settings.</p>
                    </div>
                </div>

                <!-- 4B. Profile Overview Card -->
                <section class="bg-luxe-card rounded-lg border border-luxe-border p-5 sm:p-6 shadow-sm">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-5">
                        <div class="flex flex-col sm:flex-row sm:items-center gap-4">
                            <!-- Admin Avatar -->
                            <div class="w-16 h-16 rounded-full bg-luxe-primary text-white flex items-center justify-center font-heading font-bold text-xl border-2 border-luxe-accent/60 shrink-0">
                                {{ $profileInitials }}
                            </div>
                            <div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <h3 id="overview-name" class="font-heading font-bold text-lg text-luxe-primary">{{ $user->name ?: '—' }}</h3>
                                    <!-- Role Badge -->
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-luxe-primary text-white">
                                        {{ \Illuminate\Support\Str::headline($activeRole->name) }}
                                    </span>
                                    <!-- Account Status Badge -->
                                    <span @class([
                                        'inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-medium border',
                                        'bg-emerald-50 text-emerald-700 border-emerald-200' => $user->is_active,
                                        'bg-slate-50 text-slate-700 border-slate-200' => ! $user->is_active,
                                    ])>
                                        <span @class([
                                            'w-1.5 h-1.5 rounded-full',
                                            'bg-emerald-600' => $user->is_active,
                                            'bg-slate-500' => ! $user->is_active,
                                        ])></span>
                                        {{ $user->is_active ? 'Active' : 'Inactive' }}
                                    </span>
                                </div>
                                <p id="overview-email" class="text-sm text-luxe-muted mt-1">{{ $user->email ?: '—' }}</p>
                            </div>
                        </div>

                        <!-- Edit Profile Action -->
                        <div class="shrink-0">
                            <button id="overview-edit-btn" type="button" class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-4 py-2 rounded-lg bg-luxe-primary text-white text-xs font-medium hover:bg-luxe-secondary transition-colors shadow-sm">
                                <svg class="w-4 h-4 text-luxe-accent" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                </svg>
                                <span>Edit Profile</span>
                            </button>
                        </div>
                    </div>
                </section>

                <!-- Two-Column Balanced Desktop Layout -->
                <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">

                    <!-- Left / Main Column (2/3 width on desktop): Personal Information & Change Password -->
                    <div class="lg:col-span-2 space-y-6">

                        <!-- 4C. Personal Information Card (View & Edit Toggle) -->
                        <section class="bg-luxe-card rounded-lg border border-luxe-border shadow-sm overflow-hidden">
                            <div class="px-5 sm:px-6 py-4 border-b border-luxe-border flex items-center justify-between">
                                <div>
                                    <h3 class="font-heading font-semibold text-base text-luxe-primary">Personal Information</h3>
                                    <p class="text-xs text-luxe-muted mt-0.5">Your primary contact details used across the agency portal.</p>
                                </div>
                                <button id="section-edit-btn" type="button" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-luxe-bg text-luxe-primary border border-luxe-border text-xs font-medium hover:bg-slate-100 transition-colors">
                                    <svg class="w-3.5 h-3.5 text-luxe-muted" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z" />
                                    </svg>
                                    <span>Edit Profile</span>
                                </button>
                            </div>

                            <!-- Read-Only Display Mode -->
                            <div id="profile-view-mode" class="p-5 sm:p-6">
                                <dl class="grid grid-cols-1 sm:grid-cols-2 gap-x-6 gap-y-5">
                                    <div>
                                        <dt class="text-xs font-medium text-luxe-muted uppercase tracking-wider">Full Name</dt>
                                        <dd id="display-name" class="mt-1.5 text-sm font-medium text-luxe-primary">{{ $user->name ?: '—' }}</dd>
                                    </div>
                                    <div>
                                        <dt class="text-xs font-medium text-luxe-muted uppercase tracking-wider">Email Address</dt>
                                        <dd id="display-email" class="mt-1.5 text-sm font-medium text-luxe-primary">{{ $user->email ?: '—' }}</dd>
                                    </div>
                                    <div class="sm:col-span-2">
                                        <dt class="text-xs font-medium text-luxe-muted uppercase tracking-wider">Phone Number</dt>
                                        <dd id="display-phone" class="mt-1.5 text-sm font-medium text-luxe-primary">{{ $user->phone ?: '—' }}</dd>
                                    </div>
                                </dl>
                            </div>

                            <!-- Edit Profile Form Mode (Laravel Blade: method="POST" action="{{ route('role.profile.update') }}" @csrf @method('PUT')) -->
                            <form id="profile-edit-form" method="POST" action="#update-profile" class="hidden p-5 sm:p-6 space-y-4" novalidate>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                    <!-- Full Name -->
                                    <div>
                                        <label for="input-name" class="block text-xs font-medium text-luxe-primary mb-1.5">
                                            Full Name <span class="text-red-500">*</span>
                                        </label>
                                        <input type="text" id="input-name" name="name" value="{{ old('name', $user->name) }}" required
                                            class="w-full px-3.5 py-2 rounded-lg border border-luxe-border text-sm text-luxe-primary bg-white focus:outline-none focus:ring-2 focus:ring-luxe-primary/20 focus:border-luxe-primary transition-colors">
                                        <p id="error-name" class="hidden text-xs text-red-600 mt-1">Please enter your full name.</p>
                                    </div>

                                    <!-- Email Address -->
                                    <div>
                                        <label for="input-email" class="block text-xs font-medium text-luxe-primary mb-1.5">
                                            Email Address <span class="text-red-500">*</span>
                                        </label>
                                        <input type="email" id="input-email" name="email" value="{{ old('email', $user->email) }}" required
                                            class="w-full px-3.5 py-2 rounded-lg border border-luxe-border text-sm text-luxe-primary bg-white focus:outline-none focus:ring-2 focus:ring-luxe-primary/20 focus:border-luxe-primary transition-colors">
                                        <p id="error-email" class="hidden text-xs text-red-600 mt-1">Please enter a valid email address.</p>
                                    </div>

                                    <!-- Phone Number -->
                                    <div class="sm:col-span-2">
                                        <label for="input-phone" class="block text-xs font-medium text-luxe-primary mb-1.5">
                                            Phone Number
                                        </label>
                                        <input type="tel" id="input-phone" name="phone" value="{{ old('phone', $user->phone) }}"
                                            class="w-full px-3.5 py-2 rounded-lg border border-luxe-border text-sm text-luxe-primary bg-white focus:outline-none focus:ring-2 focus:ring-luxe-primary/20 focus:border-luxe-primary transition-colors">
                                        <p id="error-phone" class="hidden text-xs text-red-600 mt-1">Please enter a valid phone number.</p>
                                    </div>
                                </div>

                                <!-- Form Action Buttons -->
                                <div class="pt-3 border-t border-luxe-border flex flex-col-reverse sm:flex-row sm:justify-end gap-2.5">
                                    <button id="cancel-edit-btn" type="button" class="w-full sm:w-auto px-4 py-2 rounded-lg bg-white text-luxe-primary border border-luxe-border text-xs font-medium hover:bg-luxe-bg transition-colors">
                                        Cancel
                                    </button>
                                    <button type="submit" class="w-full sm:w-auto px-4 py-2 rounded-lg bg-luxe-primary text-white text-xs font-medium hover:bg-luxe-secondary transition-colors shadow-sm">
                                        Save Changes
                                    </button>
                                </div>
                            </form>
                        </section>

                        <!-- 4D. Change Password Card -->
                        <section class="bg-luxe-card rounded-lg border border-luxe-border shadow-sm overflow-hidden">
                            <div class="px-5 sm:px-6 py-4 border-b border-luxe-border">
                                <h3 class="font-heading font-semibold text-base text-luxe-primary">Change Password</h3>
                                <p class="text-xs text-luxe-muted mt-0.5">Ensure your account uses a strong, unique password to stay secure.</p>
                            </div>

                            <!-- Laravel Blade: method="POST" action="{{ route('password.update') }}" @csrf @method('PUT') -->
                            <form id="password-form" method="POST" action="#update-password" class="p-5 sm:p-6 space-y-4" novalidate>
                                
                                <!-- Current Password -->
                                <div>
                                    <label for="current-password" class="block text-xs font-medium text-luxe-primary mb-1.5">
                                        Current Password <span class="text-red-500">*</span>
                                    </label>
                                    <div class="relative">
                                        <input type="password" id="current-password" name="current_password" required placeholder="Enter current password"
                                            class="w-full pl-3.5 pr-10 py-2 rounded-lg border border-luxe-border text-sm text-luxe-primary bg-white focus:outline-none focus:ring-2 focus:ring-luxe-primary/20 focus:border-luxe-primary transition-colors">
                                        <button type="button" data-toggle-password="current-password" aria-label="Toggle password visibility"
                                            class="absolute inset-y-0 right-0 px-3 flex items-center text-luxe-muted hover:text-luxe-primary">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                            </svg>
                                        </button>
                                    </div>
                                    <p id="error-current-password" class="hidden text-xs text-red-600 mt-1">Current password is required.</p>
                                </div>

                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                    <!-- New Password -->
                                    <div>
                                        <label for="new-password" class="block text-xs font-medium text-luxe-primary mb-1.5">
                                            New Password <span class="text-red-500">*</span>
                                        </label>
                                        <div class="relative">
                                            <input type="password" id="new-password" name="password" required placeholder="Minimum 8 characters"
                                                class="w-full pl-3.5 pr-10 py-2 rounded-lg border border-luxe-border text-sm text-luxe-primary bg-white focus:outline-none focus:ring-2 focus:ring-luxe-primary/20 focus:border-luxe-primary transition-colors">
                                            <button type="button" data-toggle-password="new-password" aria-label="Toggle password visibility"
                                                class="absolute inset-y-0 right-0 px-3 flex items-center text-luxe-muted hover:text-luxe-primary">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                                </svg>
                                            </button>
                                        </div>
                                        <p id="error-new-password" class="hidden text-xs text-red-600 mt-1">Password must be at least 8 characters.</p>
                                    </div>

                                    <!-- Confirm New Password -->
                                    <div>
                                        <label for="confirm-password" class="block text-xs font-medium text-luxe-primary mb-1.5">
                                            Confirm New Password <span class="text-red-500">*</span>
                                        </label>
                                        <div class="relative">
                                            <input type="password" id="confirm-password" name="password_confirmation" required placeholder="Re-enter new password"
                                                class="w-full pl-3.5 pr-10 py-2 rounded-lg border border-luxe-border text-sm text-luxe-primary bg-white focus:outline-none focus:ring-2 focus:ring-luxe-primary/20 focus:border-luxe-primary transition-colors">
                                            <button type="button" data-toggle-password="confirm-password" aria-label="Toggle password visibility"
                                                class="absolute inset-y-0 right-0 px-3 flex items-center text-luxe-muted hover:text-luxe-primary">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                                </svg>
                                            </button>
                                        </div>
                                        <p id="error-confirm-password" class="hidden text-xs text-red-600 mt-1">Password confirmation does not match.</p>
                                    </div>
                                </div>

                                <div class="pt-3 border-t border-luxe-border flex justify-end">
                                    <button type="submit" class="w-full sm:w-auto px-4 py-2 rounded-lg bg-luxe-primary text-white text-xs font-medium hover:bg-luxe-secondary transition-colors shadow-sm">
                                        Update Password
                                    </button>
                                </div>
                            </form>
                        </section>

                    </div>

                    <!-- Right Column (1/3 width on desktop): 4E. Account Information -->
                    <aside class="bg-luxe-card rounded-lg border border-luxe-border shadow-sm overflow-hidden">
                        <div class="px-5 py-4 border-b border-luxe-border">
                            <h3 class="font-heading font-semibold text-base text-luxe-primary">Account Information</h3>
                            <p class="text-xs text-luxe-muted mt-0.5">Read-only system account details.</p>
                        </div>

                        <dl class="divide-y divide-luxe-border text-sm">
                            <div class="px-5 py-3.5 flex items-center justify-between gap-4">
                                <dt class="text-xs font-medium text-luxe-muted">Account Role</dt>
                                <dd>
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-luxe-primary text-white">
                                        Admin
                                    </span>
                                </dd>
                            </div>

                            <div class="px-5 py-3.5 flex items-center justify-between gap-4">
                                <dt class="text-xs font-medium text-luxe-muted">Account Status</dt>
                                <dd>
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-medium bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-600"></span>
                                        Active
                                    </span>
                                </dd>
                            </div>

                            <div class="px-5 py-3.5 flex items-center justify-between gap-4">
                                <dt class="text-xs font-medium text-luxe-muted">Member Since</dt>
                                <dd class="text-xs font-medium text-luxe-primary">Jan 15, 2025</dd>
                            </div>

                            <div class="px-5 py-3.5 flex items-center justify-between gap-4">
                                <dt class="text-xs font-medium text-luxe-muted">Last Updated</dt>
                                <dd id="account-last-updated" class="text-xs font-medium text-luxe-primary">Dec 07, 2026</dd>
                            </div>
                        </dl>
                    </aside>

                </div>

            </main>

        </div>
    </div>

    <!-- Simple Toast Message Box (Replaces alert) -->
    <div id="toast-box" class="fixed bottom-4 right-4 bg-luxe-primary text-white text-xs font-medium px-4 py-3 rounded-lg shadow-md border border-luxe-secondary hidden z-50"></div>

    <!-- Lightweight Vanilla JS for Sidebar, Dropdowns, Profile Edit Toggle & Password Visibility -->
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

            // ----------------------------------------------------------
            // Profile View / Edit Toggle & Validation
            // ----------------------------------------------------------
            const viewMode = document.getElementById('profile-view-mode');
            const editForm = document.getElementById('profile-edit-form');
            const overviewEditBtn = document.getElementById('overview-edit-btn');
            const sectionEditBtn = document.getElementById('section-edit-btn');
            const cancelEditBtn = document.getElementById('cancel-edit-btn');

            const inputName = document.getElementById('input-name');
            const inputEmail = document.getElementById('input-email');
            const inputPhone = document.getElementById('input-phone');

            const displayName = document.getElementById('display-name');
            const displayEmail = document.getElementById('display-email');
            const displayPhone = document.getElementById('display-phone');
            const overviewName = document.getElementById('overview-name');
            const overviewEmail = document.getElementById('overview-email');

            function openEditMode() {
                viewMode.classList.add('hidden');
                editForm.classList.remove('hidden');
                sectionEditBtn.classList.add('hidden');
                inputName.focus();
            }

            function closeEditMode() {
                editForm.classList.add('hidden');
                viewMode.classList.remove('hidden');
                sectionEditBtn.classList.remove('hidden');
                // Reset values to currently saved display values
                inputName.value = displayName.textContent.trim();
                inputEmail.value = displayEmail.textContent.trim();
                inputPhone.value = displayPhone.textContent.trim();
                document.getElementById('error-name').classList.add('hidden');
                document.getElementById('error-email').classList.add('hidden');
            }

            overviewEditBtn.addEventListener('click', openEditMode);
            sectionEditBtn.addEventListener('click', openEditMode);
            cancelEditBtn.addEventListener('click', closeEditMode);

            editForm.addEventListener('submit', (e) => {
                e.preventDefault();
                let isValid = true;

                const nameVal = inputName.value.trim();
                const emailVal = inputEmail.value.trim();
                const phoneVal = inputPhone.value.trim();

                if (!nameVal) {
                    document.getElementById('error-name').classList.remove('hidden');
                    isValid = false;
                } else {
                    document.getElementById('error-name').classList.add('hidden');
                }

                if (!emailVal || !emailVal.includes('@')) {
                    document.getElementById('error-email').classList.remove('hidden');
                    isValid = false;
                } else {
                    document.getElementById('error-email').classList.add('hidden');
                }

                if (!isValid) return;

                // Update displayed values
                displayName.textContent = nameVal;
                displayEmail.textContent = emailVal;
                displayPhone.textContent = phoneVal || '—';
                overviewName.textContent = nameVal;
                overviewEmail.textContent = emailVal;
                document.getElementById('account-last-updated').textContent = 'Dec 07, 2026';

                closeEditMode();
                showToast('Profile information updated successfully.');
            });

            // ----------------------------------------------------------
            // Password Visibility Toggles & Validation
            // ----------------------------------------------------------
            document.querySelectorAll('[data-toggle-password]').forEach((btn) => {
                btn.addEventListener('click', () => {
                    const targetId = btn.getAttribute('data-toggle-password');
                    const input = document.getElementById(targetId);
                    if (!input) return;
                    input.type = input.type === 'password' ? 'text' : 'password';
                });
            });

            const passwordForm = document.getElementById('password-form');
            passwordForm.addEventListener('submit', (e) => {
                e.preventDefault();
                let isValid = true;

                const currentPass = document.getElementById('current-password');
                const newPass = document.getElementById('new-password');
                const confirmPass = document.getElementById('confirm-password');

                if (!currentPass.value.trim()) {
                    document.getElementById('error-current-password').classList.remove('hidden');
                    isValid = false;
                } else {
                    document.getElementById('error-current-password').classList.add('hidden');
                }

                if (newPass.value.length < 8) {
                    document.getElementById('error-new-password').classList.remove('hidden');
                    isValid = false;
                } else {
                    document.getElementById('error-new-password').classList.add('hidden');
                }

                if (confirmPass.value !== newPass.value || !confirmPass.value) {
                    document.getElementById('error-confirm-password').classList.remove('hidden');
                    isValid = false;
                } else {
                    document.getElementById('error-confirm-password').classList.add('hidden');
                }

                if (!isValid) return;

                passwordForm.reset();
                document.getElementById('account-last-updated').textContent = 'Dec 07, 2026';
                showToast('Password updated successfully.');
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