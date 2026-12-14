@extends('layouts.app')

@section('title', 'Dashboard')

@push('head')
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
@endpush

@section('content')
    <div class="space-y-6 font-sans selection:bg-luxe-accent/20 selection:text-luxe-primary">
                <!-- 5A. Welcome Section & 5F. Quick Actions -->
                <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
                    <div>
                        <h2 class="font-heading font-bold text-xl sm:text-2xl text-luxe-primary tracking-tight">Welcome back, {{ $dashboardUser->name ?? 'Admin' }}</h2>
                        <p class="text-sm text-luxe-muted mt-1">Here's an overview of your agency's activities.</p>
                    </div>

                    <!-- 5F. Quick Actions -->
                    <div class="flex flex-wrap items-center gap-2.5">
                        @if ($canViewAdminProperties)
                            <a href="{{ route('role.add-property', ['roleSlug' => $roleSlug]) }}" class="inline-flex items-center gap-2 px-3.5 py-2 rounded-lg bg-luxe-primary text-white text-xs font-medium hover:bg-luxe-secondary transition-colors shadow-sm">
                                <svg class="w-4 h-4 text-luxe-accent" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                                </svg>
                                <span>Add Property</span>
                            </a>
                        @endif
                        @if ($canManageUsers)
                            <a href="{{ route('role.users.create', ['roleSlug' => $roleSlug]) }}" class="inline-flex items-center gap-2 px-3.5 py-2 rounded-lg bg-luxe-card text-luxe-primary border border-luxe-border text-xs font-medium hover:bg-luxe-bg transition-colors shadow-sm">
                                <svg class="w-4 h-4 text-luxe-muted" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z" />
                                </svg>
                                <span>Add User</span>
                            </a>
                        @endif
                        @if ($canViewAdminProperties)
                            <a href="{{ route('role.property-management', ['roleSlug' => $roleSlug]) }}" class="inline-flex items-center gap-2 px-3.5 py-2 rounded-lg bg-luxe-card text-luxe-primary border border-luxe-border text-xs font-medium hover:bg-luxe-bg transition-colors shadow-sm">
                                <span>View Properties</span>
                            </a>
                        @endif
                        @if ($canViewInquiries)
                            <a href="{{ route('role.inquiries.index', ['roleSlug' => $roleSlug]) }}" class="inline-flex items-center gap-2 px-3.5 py-2 rounded-lg bg-luxe-card text-luxe-primary border border-luxe-border text-xs font-medium hover:bg-luxe-bg transition-colors shadow-sm">
                                <span>View Inquiries</span>
                            </a>
                        @endif
                    </div>
                </div>

                <!-- 5B. Agency Summary Metrics -->
                <section aria-label="Agency Summary Metrics" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-5">
                    @if ($propertyStatistics !== null)
                        <article class="bg-luxe-card rounded-lg border border-luxe-border p-5 shadow-sm flex items-start justify-between">
                            <div>
                                <p class="text-xs font-medium text-luxe-muted uppercase tracking-wider">Total Properties</p>
                                <p class="font-heading font-bold text-2xl sm:text-3xl text-luxe-primary mt-2">{{ number_format($propertyStatistics['total_properties']) }}</p>
                            </div>
                            <div class="w-10 h-10 rounded-lg bg-luxe-bg border border-luxe-border flex items-center justify-center text-luxe-primary shrink-0">
                                <x-icon name="house" class="w-5 h-5" />
                            </div>
                        </article>
                    @endif

                    @if ($userAdministrationSummary !== null)
                        <article class="bg-luxe-card rounded-lg border border-luxe-border p-5 shadow-sm flex items-start justify-between">
                            <div>
                                <p class="text-xs font-medium text-luxe-muted uppercase tracking-wider">Total Agents</p>
                                <p class="font-heading font-bold text-2xl sm:text-3xl text-luxe-primary mt-2">{{ number_format($userAdministrationSummary['agents'] ?? 0) }}</p>
                            </div>
                            <div class="w-10 h-10 rounded-lg bg-luxe-bg border border-luxe-border flex items-center justify-center text-luxe-primary shrink-0">
                                <x-icon name="users-round" class="w-5 h-5" />
                            </div>
                        </article>

                        <article class="bg-luxe-card rounded-lg border border-luxe-border p-5 shadow-sm flex items-start justify-between">
                            <div>
                                <p class="text-xs font-medium text-luxe-muted uppercase tracking-wider">Total Customers</p>
                                <p class="font-heading font-bold text-2xl sm:text-3xl text-luxe-primary mt-2">{{ number_format($userAdministrationSummary['customers'] ?? 0) }}</p>
                            </div>
                            <div class="w-10 h-10 rounded-lg bg-luxe-bg border border-luxe-border flex items-center justify-center text-luxe-primary shrink-0">
                                <x-icon name="users" class="w-5 h-5" />
                            </div>
                        </article>
                    @endif

                    @if ($inquiryStatistics !== null)
                        <article class="bg-luxe-card rounded-lg border border-luxe-border p-5 shadow-sm flex items-start justify-between">
                            <div>
                                <p class="text-xs font-medium text-luxe-muted uppercase tracking-wider">Total Inquiries</p>
                                <p class="font-heading font-bold text-2xl sm:text-3xl text-luxe-primary mt-2">{{ number_format($inquiryStatistics['total_inquiries']) }}</p>
                            </div>
                            <div class="w-10 h-10 rounded-lg bg-luxe-bg border border-luxe-border flex items-center justify-center text-luxe-primary shrink-0">
                                <x-icon name="message-square" class="w-5 h-5" />
                            </div>
                        </article>
                    @endif
                </section>

                @if ($propertyStatistics !== null)
                    <section aria-label="Property portfolio statistics" class="grid grid-cols-1 sm:grid-cols-3 gap-4 sm:gap-5">
                        <article class="bg-luxe-card rounded-lg border border-luxe-border p-5 shadow-sm flex items-start justify-between">
                            <div>
                                <p class="text-xs font-medium text-luxe-muted uppercase tracking-wider">Pending Properties</p>
                                <p class="font-heading font-bold text-2xl sm:text-3xl text-luxe-primary mt-2">{{ number_format($propertyStatistics['pending_properties']) }}</p>
                            </div>
                            <div class="w-10 h-10 rounded-lg bg-luxe-bg border border-luxe-border flex items-center justify-center text-luxe-primary shrink-0">
                                <x-icon name="clock-3" class="w-5 h-5" />
                            </div>
                        </article>

                        <article class="bg-luxe-card rounded-lg border border-luxe-border p-5 shadow-sm flex items-start justify-between">
                            <div>
                                <p class="text-xs font-medium text-luxe-muted uppercase tracking-wider">Approved Properties</p>
                                <p class="font-heading font-bold text-2xl sm:text-3xl text-luxe-primary mt-2">{{ number_format($propertyStatistics['approved_properties']) }}</p>
                            </div>
                            <div class="w-10 h-10 rounded-lg bg-luxe-bg border border-luxe-border flex items-center justify-center text-luxe-primary shrink-0">
                                <x-icon name="check-circle" class="w-5 h-5" />
                            </div>
                        </article>

                        <article class="bg-luxe-card rounded-lg border border-luxe-border p-5 shadow-sm flex items-start justify-between">
                            <div>
                                <p class="text-xs font-medium text-luxe-muted uppercase tracking-wider">Available Listings</p>
                                <p class="font-heading font-bold text-2xl sm:text-3xl text-luxe-primary mt-2">{{ number_format($propertyStatistics['available_listings']) }}</p>
                            </div>
                            <div class="w-10 h-10 rounded-lg bg-luxe-bg border border-luxe-border flex items-center justify-center text-luxe-primary shrink-0">
                                <x-icon name="layers" class="w-5 h-5" />
                            </div>
                        </article>
                    </section>
                @endif

                @if ($inquiryStatistics !== null || $appointmentStatistics !== null || $dealStatistics !== null || $contractStatistics !== null)
                    <section aria-label="Workflow statistics" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-5">
                        @if ($inquiryStatistics !== null)
                            <article class="bg-luxe-card rounded-lg border border-luxe-border p-5 shadow-sm flex items-start justify-between">
                                <div>
                                    <p class="text-xs font-medium text-luxe-muted uppercase tracking-wider">Open Inquiries</p>
                                    <p class="font-heading font-bold text-2xl sm:text-3xl text-luxe-primary mt-2">{{ number_format($inquiryStatistics['open_inquiries']) }}</p>
                                </div>
                                <div class="w-10 h-10 rounded-lg bg-luxe-bg border border-luxe-border flex items-center justify-center text-luxe-primary shrink-0">
                                    <x-icon name="message-square" class="w-5 h-5" />
                                </div>
                            </article>
                        @endif

                        @if ($appointmentStatistics !== null)
                            <article class="bg-luxe-card rounded-lg border border-luxe-border p-5 shadow-sm flex items-start justify-between">
                                <div>
                                    <p class="text-xs font-medium text-luxe-muted uppercase tracking-wider">Upcoming Appointments</p>
                                    <p class="font-heading font-bold text-2xl sm:text-3xl text-luxe-primary mt-2">{{ number_format($appointmentStatistics->upcoming_appointments ?? 0) }}</p>
                                </div>
                                <div class="w-10 h-10 rounded-lg bg-luxe-bg border border-luxe-border flex items-center justify-center text-luxe-primary shrink-0">
                                    <x-icon name="calendar-check" class="w-5 h-5" />
                                </div>
                            </article>
                        @endif

                        @if ($dealStatistics !== null)
                            <article class="bg-luxe-card rounded-lg border border-luxe-border p-5 shadow-sm flex items-start justify-between">
                                <div>
                                    <p class="text-xs font-medium text-luxe-muted uppercase tracking-wider">Deals</p>
                                    <p class="font-heading font-bold text-2xl sm:text-3xl text-luxe-primary mt-2">{{ number_format($dealStatistics->total_deals ?? 0) }}</p>
                                </div>
                                <div class="w-10 h-10 rounded-lg bg-luxe-bg border border-luxe-border flex items-center justify-center text-luxe-primary shrink-0">
                                    <x-icon name="handshake" class="w-5 h-5" />
                                </div>
                            </article>
                        @endif

                        @if ($contractStatistics !== null)
                            <article class="bg-luxe-card rounded-lg border border-luxe-border p-5 shadow-sm flex items-start justify-between">
                                <div>
                                    <p class="text-xs font-medium text-luxe-muted uppercase tracking-wider">Contracts</p>
                                    <p class="font-heading font-bold text-2xl sm:text-3xl text-luxe-primary mt-2">{{ number_format($contractStatistics->total_contracts ?? 0) }}</p>
                                </div>
                                <div class="w-10 h-10 rounded-lg bg-luxe-bg border border-luxe-border flex items-center justify-center text-luxe-primary shrink-0">
                                    <x-icon name="file-text" class="w-5 h-5" />
                                </div>
                            </article>
                        @endif
                    </section>
                @endif

                @if (count($stats))
                    <section aria-label="User administration statistics" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-5">
                        @foreach ($stats as $stat)
                            <article class="bg-luxe-card rounded-lg border border-luxe-border p-5 shadow-sm flex items-start justify-between">
                                <div>
                                    <p class="text-xs font-medium text-luxe-muted uppercase tracking-wider">{{ $stat['label'] }}</p>
                                    <p class="font-heading font-bold text-2xl sm:text-3xl text-luxe-primary mt-2">{{ number_format($stat['value']) }}</p>
                                </div>
                                <div class="w-10 h-10 rounded-lg bg-luxe-bg border border-luxe-border flex items-center justify-center text-luxe-primary shrink-0">
                                    <x-icon :name="$stat['icon']" class="w-5 h-5" />
                                </div>
                            </article>
                        @endforeach
                    </section>
                @endif

                <!-- 5C. Recent Property Submissions Table -->
                @if ($canViewAdminProperties)
                    <section class="bg-luxe-card rounded-lg border border-luxe-border shadow-sm overflow-hidden">
                        <div class="px-5 py-4 border-b border-luxe-border flex items-center justify-between">
                            <div>
                                <h3 class="font-heading font-semibold text-base text-luxe-primary">Recent Property Submissions</h3>
                                <p class="text-xs text-luxe-muted mt-0.5">Latest property listings submitted for administrative review.</p>
                            </div>
                            <a href="{{ route('role.property-management', ['roleSlug' => $roleSlug]) }}" class="text-xs font-medium text-luxe-primary hover:text-luxe-accent transition-colors">View All &rarr;</a>
                        </div>

                        @if ($recentProperties->isEmpty())
                            <div class="px-6 py-10 text-center text-sm text-luxe-muted">No property submissions yet.</div>
                        @else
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
                                                <a href="{{ route('properties.show', ['id' => $property->id]) }}" class="text-xs font-medium text-luxe-primary hover:text-luxe-accent underline underline-offset-4">{{ $property->approval_status === 'pending' ? 'Review' : 'View' }}</a>
                                            </td>
                                        </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    </section>
                @endif

                @if ($canManageUsers)
                    <section class="bg-luxe-card rounded-lg border border-luxe-border shadow-sm overflow-hidden">
                        <div class="px-5 py-4 border-b border-luxe-border">
                            <h3 class="font-heading font-semibold text-base text-luxe-primary">Administrative activity</h3>
                            <p class="text-xs text-luxe-muted mt-0.5">Recent registrations from your workspace.</p>
                        </div>
                        <div class="px-5 py-4">
                            <h4 class="font-medium text-sm text-luxe-primary">Recent Registrations</h4>
                            <p class="mt-1 text-xs text-luxe-muted">Recent registrations are listed newest first.</p>
                        </div>

                        @if ($recentUsers->isNotEmpty())
                            <div class="overflow-x-auto">
                                <table class="w-full text-left border-collapse">
                                    <thead>
                                        <tr class="bg-luxe-bg border-b border-luxe-border text-[11px] font-semibold uppercase tracking-wider text-luxe-muted">
                                            <th class="py-3 px-5">Name</th>
                                            <th class="py-3 px-5">Email</th>
                                            <th class="py-3 px-5 text-right">Registered</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-luxe-border text-sm">
                                        @foreach ($recentUsers as $registeredUser)
                                            <tr class="hover:bg-luxe-bg/60 transition-colors">
                                                <td class="py-3.5 px-5 font-medium text-luxe-primary">{{ $registeredUser->name ?: '—' }}</td>
                                                <td class="py-3.5 px-5 text-luxe-muted">{{ $registeredUser->email }}</td>
                                                <td class="py-3.5 px-5 text-right text-luxe-muted whitespace-nowrap">{{ $registeredUser->created_at?->format('M d, Y') ?? '—' }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @else
                            <div class="px-6 py-10 text-center text-sm text-luxe-muted">No registrations yet.</div>
                        @endif
                    </section>
                @endif

                <!-- Lower Two-Column Grid: 5D. Recent Inquiries & 5E. Upcoming Appointments -->
                @if ($canViewInquiries || $canViewAppointments)
                    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">

                        @if ($canViewInquiries)
                            <section class="bg-luxe-card rounded-lg border border-luxe-border shadow-sm overflow-hidden flex flex-col">
                                <div class="px-5 py-4 border-b border-luxe-border flex items-center justify-between">
                                    <div>
                                        <h3 class="font-heading font-semibold text-base text-luxe-primary">Recent Inquiries</h3>
                                        <p class="text-xs text-luxe-muted mt-0.5">Latest customer property inquiries.</p>
                                    </div>
                                    <a href="{{ route('role.inquiries.index', ['roleSlug' => $roleSlug]) }}" class="text-xs font-medium text-luxe-primary hover:text-luxe-accent transition-colors">View All &rarr;</a>
                                </div>

                                @if ($recentInquiries->isEmpty())
                                    <div class="px-6 py-10 text-center text-sm text-luxe-muted">No inquiries yet.</div>
                                @else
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
                                                @foreach ($recentInquiries as $inquiry)
                                                    @php($inquiryUrl = route('role.inquiries.show', ['roleSlug' => $roleSlug, 'id' => $inquiry->id]))
                                                    <tr class="hover:bg-luxe-bg/60 transition-colors">
                                                        <td class="py-3 px-4">
                                                            <p class="font-medium text-luxe-primary text-xs">{{ $inquiry->customer?->name ?? 'Unknown customer' }}</p>
                                                            <p class="text-[11px] text-luxe-muted truncate max-w-[160px]">{{ $inquiry->propertyListing?->property?->title ?? $inquiry->subject ?? 'Property inquiry' }}</p>
                                                        </td>
                                                        <td class="py-3 px-4 text-xs text-luxe-text whitespace-nowrap">{{ $inquiry->currentAssignment?->agent?->name ?? 'Unassigned' }}</td>
                                                        <td class="py-3 px-4 text-xs text-luxe-muted whitespace-nowrap">{{ $inquiry->created_at?->format('M d, Y') ?? '—' }}</td>
                                                        <td class="py-3 px-4 whitespace-nowrap">
                                                            <span @class([
                                                                'inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-medium border',
                                                                'bg-amber-50 text-amber-700 border-amber-200' => $inquiry->status === 'new',
                                                                'bg-blue-50 text-blue-700 border-blue-200' => $inquiry->status === 'in_progress',
                                                                'bg-violet-50 text-violet-700 border-violet-200' => $inquiry->status === 'waiting_for_customer',
                                                                'bg-emerald-50 text-emerald-700 border-emerald-200' => $inquiry->status === 'closed',
                                                                'bg-slate-50 text-slate-700 border-slate-200' => ! in_array($inquiry->status, ['new', 'in_progress', 'waiting_for_customer', 'closed'], true),
                                                            ])>
                                                                {{ $inquiry->status ? ucwords(str_replace('_', ' ', $inquiry->status)) : '—' }}
                                                            </span>
                                                        </td>
                                                        <td class="py-3 px-4 text-right whitespace-nowrap">
                                                            <a href="{{ $inquiryUrl }}" class="text-xs font-medium text-luxe-primary hover:text-luxe-accent">{{ $inquiry->currentAssignment ? 'View' : 'Assign' }}</a>
                                                        </td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                @endif
                            </section>
                        @endif

                        @if ($canViewAppointments)
                            <section class="bg-luxe-card rounded-lg border border-luxe-border shadow-sm overflow-hidden flex flex-col">
                                <div class="px-5 py-4 border-b border-luxe-border flex items-center justify-between">
                                    <div>
                                        <h3 class="font-heading font-semibold text-base text-luxe-primary">Upcoming Appointments</h3>
                                        <p class="text-xs text-luxe-muted mt-0.5">Scheduled property viewings and consultations.</p>
                                    </div>
                                    <a href="{{ route('role.appointments.index', ['roleSlug' => $roleSlug]) }}" class="text-xs font-medium text-luxe-primary hover:text-luxe-accent transition-colors">View All &rarr;</a>
                                </div>

                                @if ($upcomingAppointments->isEmpty())
                                    <div class="px-6 py-10 text-center text-sm text-luxe-muted">No upcoming appointments.</div>
                                @else
                                    <div class="divide-y divide-luxe-border flex-1">
                                        @foreach ($upcomingAppointments as $appointment)
                                            <a href="{{ route('role.appointments.show', ['roleSlug' => $roleSlug, 'appointment' => $appointment->id]) }}" class="p-4 hover:bg-luxe-bg/60 transition-colors flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                                <div class="space-y-1">
                                                    <div class="flex items-center gap-2">
                                                        <span class="text-xs font-semibold text-luxe-primary">{{ $appointment->inquiry?->customer?->name ?? 'Unknown customer' }}</span>
                                                        <span class="text-luxe-muted text-xs">&bull;</span>
                                                        <span class="text-xs text-luxe-muted">{{ $appointment->activeAssignment?->agent?->name ?? 'Unassigned' }}</span>
                                                    </div>
                                                    <p class="text-xs text-luxe-text font-medium">{{ $appointment->inquiry?->propertyListing?->property?->title ?? 'Property appointment' }}</p>
                                                    <div class="flex items-center gap-1.5 text-[11px] text-luxe-muted">
                                                        <svg class="w-3.5 h-3.5 text-luxe-muted" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                                        </svg>
                                                        <span>{{ $appointment->scheduled_at?->format('M d, Y \a\t g:i A') ?? 'Schedule pending' }}</span>
                                                    </div>
                                                </div>
                                                <div class="shrink-0">
                                                    <span @class([
                                                        'inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium border',
                                                        'bg-amber-50 text-amber-700 border-amber-200' => $appointment->status === 'pending',
                                                        'bg-emerald-50 text-emerald-700 border-emerald-200' => $appointment->status === 'confirmed',
                                                        'bg-blue-50 text-blue-700 border-blue-200' => $appointment->status === 'rescheduled',
                                                        'bg-slate-50 text-slate-700 border-slate-200' => $appointment->status === 'completed',
                                                        'bg-red-50 text-red-700 border-red-200' => $appointment->status === 'cancelled',
                                                    ])>
                                                        {{ $appointment->status ? ucfirst($appointment->status) : '—' }}
                                                    </span>
                                                </div>
                                            </a>
                                        @endforeach
                                    </div>
                                @endif
                            </section>
                        @endif

                    </div>
                @endif

        <!-- Simple Toast Message Box (Replaces alert) -->
    <div id="toast-box" class="fixed bottom-4 right-4 bg-luxe-primary text-white text-xs font-medium px-4 py-3 rounded-lg shadow-md border border-luxe-secondary hidden z-50"></div>
    </div>
@endsection

@section('scripts')
    <script>
        function showToast(message) {
            const toast = document.getElementById('toast-box');
            toast.textContent = message;
            toast.classList.remove('hidden');
            setTimeout(() => {
                toast.classList.add('hidden');
            }, 3000);
        }
    </script>
@endsection
