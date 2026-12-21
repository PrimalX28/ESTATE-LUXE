@extends('layouts.app')

@section('title', 'My Profile')
@section('description', 'Manage your personal information and account settings.')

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
                            accent: '#C6A15B',      // Muted Executive Gold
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
    <div class="mx-auto w-full max-w-6xl space-y-6 font-sans selection:bg-luxe-accent/20 selection:text-luxe-primary">
        @if (session('status') === 'profile-updated')
            <div role="status" class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">
                Profile information updated successfully.
            </div>
        @endif

        @if ($errors->has('name') || $errors->has('email') || $errors->has('phone'))
            <div role="alert" class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                Please correct the highlighted profile information and try again.
            </div>
        @endif
        @if (session('status') === 'password-updated')
            <div role="status" class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">
                Password updated successfully.
            </div>
        @endif
        @if ($errors->updatePassword->isNotEmpty())
            <div role="alert" class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                Please correct the password fields and try again.
            </div>
        @endif
        @if (session('status') === 'profile-image-updated')
            <div role="status" class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">
                Profile photo uploaded successfully.
            </div>
        @elseif (session('status') === 'profile-image-removed')
            <div role="status" class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">
                Profile photo removed successfully.
            </div>
        @endif
        @php
            $profileMedia = $user->profileImage();
        @endphp
                <!-- 4B. Profile Overview Card -->
                <section class="bg-luxe-card rounded-lg border border-luxe-border p-5 sm:p-6 shadow-sm">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-5">
                        <div class="flex flex-col sm:flex-row sm:items-center gap-4">
                            <!-- Admin Avatar -->
                            @if ($profileMedia)
                                <img
                                    src="{{ route('profile.image', ['user' => $user]) }}?v={{ sha1($profileMedia->file_path) }}"
                                    alt="{{ $user->name }}"
                                    class="w-16 h-16 rounded-full object-cover border-2 border-luxe-accent/60 shrink-0"
                                >
                            @else
                                <div class="w-16 h-16 rounded-full bg-luxe-primary text-white flex items-center justify-center font-heading font-bold text-xl border-2 border-luxe-accent/60 shrink-0">
                                    {{ $profileInitials }}
                                </div>
                            @endif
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

                <section id="admin-profile-photo-section" class="overflow-hidden rounded-lg border border-luxe-border bg-luxe-card shadow-sm">
                    <div class="border-b border-luxe-border px-5 py-4 sm:px-6">
                        <h3 class="font-heading font-semibold text-base text-luxe-primary">Profile Photo</h3>
                        <p class="mt-0.5 text-xs text-luxe-muted">Upload a JPG, PNG, or WebP image up to 2 MB.</p>
                    </div>

                    <div class="flex flex-col gap-5 p-5 sm:flex-row sm:items-center sm:p-6">
                        @if ($profileMedia)
                            <img
                                src="{{ route('profile.image', ['user' => $user]) }}?v={{ sha1($profileMedia->file_path) }}"
                                alt="{{ $user->name }}"
                                class="h-20 w-20 shrink-0 rounded-full border-2 border-luxe-accent/60 object-cover"
                            >
                        @else
                            <div
                                id="admin-profile-photo-fallback"
                                role="img"
                                aria-label="Profile photo initials"
                                class="flex h-20 w-20 shrink-0 items-center justify-center rounded-full border-2 border-luxe-accent/60 bg-luxe-primary font-heading text-xl font-bold text-white"
                            >
                                {{ $profileInitials }}
                            </div>
                        @endif

                        <div class="min-w-0 flex-1">
                            <form
                                id="admin-profile-photo-upload-form"
                                method="POST"
                                action="{{ route('role.profile.image.update', ['roleSlug' => \App\Support\AdminDashboardAccess::slugFor($activeRole)]) }}"
                                enctype="multipart/form-data"
                                class="flex flex-col items-stretch gap-3 sm:flex-row sm:items-end"
                            >
                                @csrf
                                <div class="w-full min-w-0 sm:flex-1">
                                    <label for="admin-profile-photo-input" class="block text-xs font-medium text-luxe-primary mb-1.5">
                                        {{ $profileMedia ? 'Choose a replacement photo' : 'Choose a profile photo' }}
                                    </label>
                                    <input
                                        id="admin-profile-photo-input"
                                        type="file"
                                        name="image"
                                        accept="image/jpeg,image/png,image/webp"
                                        required
                                        class="block w-full text-sm text-luxe-primary file:mr-3 file:rounded-lg file:border-0 file:bg-luxe-bg file:px-3 file:py-2 file:text-xs file:font-medium file:text-luxe-primary hover:file:bg-slate-100"
                                    >
                                </div>
                                <button type="submit" class="inline-flex w-full shrink-0 items-center justify-center rounded-lg bg-luxe-primary px-4 py-2 text-xs font-medium text-white shadow-sm transition-colors hover:bg-luxe-secondary sm:w-auto">
                                    {{ $profileMedia ? 'Replace Photo' : 'Upload Photo' }}
                                </button>
                            </form>
                            <x-input-error :messages="$errors->get('image')" class="mt-2" />

                            @if ($profileMedia)
                                <form
                                    id="admin-profile-photo-removal-form"
                                    method="POST"
                                    action="{{ route('role.profile.image.delete', ['roleSlug' => \App\Support\AdminDashboardAccess::slugFor($activeRole)]) }}"
                                    class="mt-3"
                                >
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-xs font-medium text-rose-700 hover:text-rose-800">
                                        Remove current photo
                                    </button>
                                </form>
                            @endif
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

                            <!-- Edit Profile Form Mode -->
                            <form id="profile-edit-form" method="POST" action="{{ route('role.profile.update', ['roleSlug' => \App\Support\AdminDashboardAccess::slugFor($activeRole)]) }}" class="{{ $errors->has('name') || $errors->has('email') || $errors->has('phone') ? '' : 'hidden' }} p-5 sm:p-6 space-y-4">
                                @csrf
                                @method('PATCH')
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                    <!-- Full Name -->
                                    <div>
                                        <label for="input-name" class="block text-xs font-medium text-luxe-primary mb-1.5">
                                            Full Name <span class="text-red-500">*</span>
                                        </label>
                                        <input type="text" id="input-name" name="name" value="{{ old('name', $user->name) }}" required
                                            class="w-full px-3.5 py-2 rounded-lg border border-luxe-border text-sm text-luxe-primary bg-white focus:outline-none focus:ring-2 focus:ring-luxe-primary/20 focus:border-luxe-primary transition-colors">
                                        <p id="error-name" class="{{ $errors->has('name') ? '' : 'hidden' }} text-xs text-red-600 mt-1">{{ $errors->first('name') ?: 'Please enter your full name.' }}</p>
                                    </div>

                                    <!-- Email Address -->
                                    <div>
                                        <label for="input-email" class="block text-xs font-medium text-luxe-primary mb-1.5">
                                            Email Address <span class="text-red-500">*</span>
                                        </label>
                                        <input type="email" id="input-email" name="email" value="{{ old('email', $user->email) }}" required
                                            class="w-full px-3.5 py-2 rounded-lg border border-luxe-border text-sm text-luxe-primary bg-white focus:outline-none focus:ring-2 focus:ring-luxe-primary/20 focus:border-luxe-primary transition-colors">
                                        <p id="error-email" class="{{ $errors->has('email') ? '' : 'hidden' }} text-xs text-red-600 mt-1">{{ $errors->first('email') ?: 'Please enter a valid email address.' }}</p>
                                    </div>

                                    <!-- Phone Number -->
                                    <div class="sm:col-span-2">
                                        <label for="input-phone" class="block text-xs font-medium text-luxe-primary mb-1.5">
                                            Phone Number
                                        </label>
                                        <input type="tel" id="input-phone" name="phone" value="{{ old('phone', $user->phone) }}" data-saved-value="{{ $user->phone ?? '' }}"
                                            class="w-full px-3.5 py-2 rounded-lg border border-luxe-border text-sm text-luxe-primary bg-white focus:outline-none focus:ring-2 focus:ring-luxe-primary/20 focus:border-luxe-primary transition-colors">
                                        <p id="error-phone" class="{{ $errors->has('phone') ? '' : 'hidden' }} text-xs text-red-600 mt-1">{{ $errors->first('phone') ?: 'Please enter a valid phone number.' }}</p>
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

                            <form id="password-form" method="POST" action="{{ route('password.update') }}" class="p-5 sm:p-6 space-y-4">
                                @csrf
                                @method('PUT')
                                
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
                                    <p id="error-current-password" class="{{ $errors->updatePassword->has('current_password') ? '' : 'hidden' }} text-xs text-red-600 mt-1">{{ $errors->updatePassword->first('current_password') ?: 'Current password is required.' }}</p>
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
                                        <p id="error-new-password" class="{{ $errors->updatePassword->has('password') ? '' : 'hidden' }} text-xs text-red-600 mt-1">{{ $errors->updatePassword->first('password') ?: 'Password must meet the required strength rules.' }}</p>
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
                                        <p id="error-confirm-password" class="{{ $errors->updatePassword->has('password_confirmation') ? '' : 'hidden' }} text-xs text-red-600 mt-1">{{ $errors->updatePassword->first('password_confirmation') ?: 'Password confirmation does not match.' }}</p>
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
                                        {{ isset($activeRole) && filled($activeRole->name) ? \Illuminate\Support\Str::headline($activeRole->name) : '—' }}
                                    </span>
                                </dd>
                            </div>

                            <div class="px-5 py-3.5 flex items-center justify-between gap-4">
                                <dt class="text-xs font-medium text-luxe-muted">Account Status</dt>
                                <dd>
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
                                </dd>
                            </div>

                            <div class="px-5 py-3.5 flex items-center justify-between gap-4">
                                <dt class="text-xs font-medium text-luxe-muted">Member Since</dt>
                                <dd class="text-xs font-medium text-luxe-primary">{{ $user->created_at?->format('M d, Y') ?? '—' }}</dd>
                            </div>

                            <div class="px-5 py-3.5 flex items-center justify-between gap-4">
                                <dt class="text-xs font-medium text-luxe-muted">Last Updated</dt>
                                <dd id="account-last-updated" class="text-xs font-medium text-luxe-primary">{{ $user->updated_at?->format('M d, Y') ?? '—' }}</dd>
                            </div>
                        </dl>
                    </aside>

                </div>

                <section id="account-deactivation" class="mt-6 overflow-hidden rounded-lg border border-amber-200 bg-luxe-card shadow-sm">
                    <div class="border-l-4 border-amber-400 bg-amber-50/70 p-5 sm:p-6">
                        <p class="text-xs font-semibold uppercase tracking-wider text-amber-800">Account access</p>
                        <h3 class="mt-1 font-heading font-semibold text-base text-luxe-primary">Deactivate account</h3>
                        <p class="mt-2 text-sm leading-6 text-luxe-muted">
                            Deactivation disables access to your account but does not permanently delete it.
                            Another authorized Admin can reactivate your account through account management.
                        </p>
                        <p class="mt-2 text-sm leading-6 text-amber-900">
                            Another active Admin must remain in the system. You cannot deactivate your own account if you are the last active Admin.
                        </p>

                        <form
                            id="admin-account-deactivation-form"
                            method="POST"
                            action="{{ route('role.profile.deactivation', ['roleSlug' => \App\Support\AdminDashboardAccess::slugFor($activeRole)]) }}"
                            class="mt-5 space-y-4"
                        >
                            @csrf
                            @method('DELETE')

                            <div>
                                <label for="admin-deactivation-current-password" class="block text-xs font-medium text-luxe-primary mb-1.5">
                                    Current Password <span class="text-red-500">*</span>
                                </label>
                                <input
                                    type="password"
                                    id="admin-deactivation-current-password"
                                    name="current_password"
                                    required
                                    autocomplete="current-password"
                                    class="w-full px-3.5 py-2 rounded-lg border border-luxe-border text-sm text-luxe-primary bg-white focus:outline-none focus:ring-2 focus:ring-luxe-primary/20 focus:border-luxe-primary transition-colors"
                                >
                                <x-input-error :messages="$errors->get('current_password')" class="mt-2" />
                            </div>

                            <div>
                                <label for="admin-deactivation-confirmation" class="block text-xs font-medium text-luxe-primary mb-1.5">
                                    Type DEACTIVATE to confirm <span class="text-red-500">*</span>
                                </label>
                                <input
                                    type="text"
                                    id="admin-deactivation-confirmation"
                                    name="confirmation"
                                    pattern="DEACTIVATE"
                                    placeholder="DEACTIVATE"
                                    autocomplete="off"
                                    spellcheck="false"
                                    required
                                    class="w-full sm:max-w-sm px-3.5 py-2 rounded-lg border border-luxe-border text-sm text-luxe-primary bg-white focus:outline-none focus:ring-2 focus:ring-luxe-primary/20 focus:border-luxe-primary transition-colors"
                                >
                                <x-input-error :messages="$errors->get('confirmation')" class="mt-2" />
                            </div>

                            <button type="submit" class="inline-flex items-center justify-center rounded-lg bg-rose-700 px-4 py-2 text-xs font-medium text-white shadow-sm transition-colors hover:bg-rose-800">
                                Deactivate My Account
                            </button>
                        </form>
                    </div>
                </section>

        <!-- Simple Toast Message Box (Replaces alert) -->
    <div id="toast-box" class="fixed bottom-4 right-4 bg-luxe-primary text-white text-xs font-medium px-4 py-3 rounded-lg shadow-md border border-luxe-secondary hidden z-50"></div>
    </div>
@endsection

@section('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', () => {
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
                inputPhone.value = inputPhone.dataset.savedValue;
                document.getElementById('error-name').classList.add('hidden');
                document.getElementById('error-email').classList.add('hidden');
                document.getElementById('error-phone').classList.add('hidden');
            }

            overviewEditBtn.addEventListener('click', openEditMode);
            sectionEditBtn.addEventListener('click', openEditMode);
            cancelEditBtn.addEventListener('click', closeEditMode);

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
@endsection
