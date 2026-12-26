@extends('layouts.app')

@section('title', 'System Settings')

@section('content')
<div class="mx-auto w-full max-w-7xl space-y-6 px-1 sm:px-0">
    <div class="relative overflow-hidden rounded-2xl border border-luxe-border bg-luxe-card px-5 py-6 shadow-sm sm:px-7">
        <div class="absolute inset-y-0 right-0 w-2/5 bg-gradient-to-l from-luxe-accent/10 to-transparent" aria-hidden="true"></div>
        <div class="relative flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <nav aria-label="Breadcrumb" class="mb-3 flex items-center gap-2 text-xs font-semibold text-luxe-muted">
                <a href="{{ route('role.dashboard') }}" class="transition-colors hover:text-luxe-primary">Dashboard</a>
                <span class="text-luxe-border">/</span>
                <span class="text-luxe-primary">System Settings</span>
            </nav>
            <h1 class="font-heading text-2xl font-bold tracking-tight text-luxe-primary sm:text-[30px]">System Settings</h1>
            <p class="mt-2 max-w-2xl text-sm leading-6 text-luxe-muted">
                Manage the agency identity and the regional defaults used across ESTATE LUXE.
            </p>
        </div>
            <div class="flex w-fit items-center gap-2 rounded-full border border-luxe-accent/30 bg-luxe-card/90 px-3.5 py-2 text-xs font-semibold text-luxe-primary shadow-sm">
                <span class="relative flex h-2 w-2">
                    <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-emerald-400 opacity-40"></span>
                    <span class="relative inline-flex h-2 w-2 rounded-full bg-emerald-500"></span>
                </span>
                Configuration active
            </div>
        </div>
    </div>

    @if ($errors->any())
        <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3.5 text-sm text-red-900 shadow-sm" role="alert">
            <p class="font-semibold">Please review the highlighted fields</p>
            <p class="mt-1 text-red-700">One or more settings could not be saved. No changes were applied.</p>
        </div>
    @endif

    <form action="{{ route('role.settings.update') }}" method="POST" enctype="multipart/form-data" class="grid items-start gap-5 lg:grid-cols-[220px_minmax(0,1fr)]" x-data="{ submitting: false, activeSettingsSection: 'agency-profile' }" @submit="submitting = true">
        @csrf
        @method('PUT')

        <aside class="lg:sticky lg:top-24">
            <nav class="overflow-hidden rounded-xl border border-luxe-border bg-luxe-card p-2 shadow-sm" aria-label="Settings sections">
                <a href="#agency-profile" @click="activeSettingsSection = 'agency-profile'" :aria-current="activeSettingsSection === 'agency-profile' ? 'location' : null" :class="activeSettingsSection === 'agency-profile' ? 'font-semibold text-luxe-primary' : 'font-medium text-luxe-muted'" class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm transition-colors hover:bg-luxe-bg hover:text-luxe-primary">
                    <span class="h-2 w-2 rounded-full" :class="activeSettingsSection === 'agency-profile' ? 'bg-luxe-accent' : 'border border-luxe-border'"></span>
                    Agency
                </a>
                <a href="#contact-information" @click="activeSettingsSection = 'contact-information'" :aria-current="activeSettingsSection === 'contact-information' ? 'location' : null" :class="activeSettingsSection === 'contact-information' ? 'font-semibold text-luxe-primary' : 'font-medium text-luxe-muted'" class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm transition-colors hover:bg-luxe-bg hover:text-luxe-primary">
                    <span class="h-2 w-2 rounded-full" :class="activeSettingsSection === 'contact-information' ? 'bg-luxe-accent' : 'border border-luxe-border'"></span>
                    Contact
                </a>
                <a href="#agency-address" @click="activeSettingsSection = 'agency-address'" :aria-current="activeSettingsSection === 'agency-address' ? 'location' : null" :class="activeSettingsSection === 'agency-address' ? 'font-semibold text-luxe-primary' : 'font-medium text-luxe-muted'" class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm transition-colors hover:bg-luxe-bg hover:text-luxe-primary">
                    <span class="h-2 w-2 rounded-full" :class="activeSettingsSection === 'agency-address' ? 'bg-luxe-accent' : 'border border-luxe-border'"></span>
                    Address
                </a>
                <a href="#regional-preferences" @click="activeSettingsSection = 'regional-preferences'" :aria-current="activeSettingsSection === 'regional-preferences' ? 'location' : null" :class="activeSettingsSection === 'regional-preferences' ? 'font-semibold text-luxe-primary' : 'font-medium text-luxe-muted'" class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm transition-colors hover:bg-luxe-bg hover:text-luxe-primary">
                    <span class="h-2 w-2 rounded-full" :class="activeSettingsSection === 'regional-preferences' ? 'bg-luxe-accent' : 'border border-luxe-border'"></span>
                    Regional
                </a>
            </nav>
            <div class="mt-3 hidden rounded-xl border border-luxe-border/70 bg-luxe-card/60 p-4 lg:block">
                <p class="text-xs font-semibold uppercase tracking-wider text-luxe-muted">Access</p>
                <p class="mt-1.5 text-xs leading-5 text-luxe-muted">Settings permission is required to make changes.</p>
            </div>
        </aside>

        <div class="min-w-0 space-y-5">
        <section id="agency-profile" class="scroll-mt-28 overflow-hidden rounded-xl border border-luxe-border bg-luxe-card shadow-sm">
            <div class="border-b border-luxe-border px-5 py-4 sm:px-6">
                <div class="flex items-center gap-3">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center text-luxe-accent">
                        @if ($setting->profile_image_path)
                            <img
                                data-agency-information-logo
                                src="{{ route('agency.profile-image') }}"
                                alt=""
                                aria-hidden="true"
                                class="h-10 w-10 object-contain"
                            >
                        @else
                            <svg class="h-4.5 w-4.5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 21h18M5 21V7l7-4 7 4v14M9 9h1m4 0h1M9 13h1m4 0h1M9 17h1m4 0h1" />
                            </svg>
                        @endif
                    </span>
                    <div>
                        <h2 class="font-heading text-base font-semibold text-luxe-primary">Agency Information</h2>
                        <p class="mt-0.5 text-xs text-luxe-muted">The official identity of the agency.</p>
                    </div>
                </div>
            </div>

            <div class="grid gap-6 px-5 py-5 sm:px-6 sm:py-6">
                <x-crud.field
                    name="agency_name"
                    label="Agency Name"
                    :value="$setting->agency_name"
                    maxlength="255"
                    is-required
                    autofocus
                />

                <div class="rounded-xl border border-dashed border-luxe-border bg-luxe-bg/50 p-4">
                <div class="flex flex-col gap-4 sm:flex-row sm:items-center">
                    @if ($setting->profile_image_path)
                        <img
                            src="{{ route('agency.profile-image') }}"
                            alt="Current agency profile"
                            class="h-24 w-24 shrink-0 rounded-2xl border-4 border-luxe-card bg-luxe-card object-cover shadow-md"
                        >
                    @else
                        <div class="flex h-24 w-24 shrink-0 items-center justify-center rounded-2xl border-4 border-luxe-card bg-luxe-primary font-heading text-xl font-bold text-luxe-accent shadow-md" aria-hidden="true">
                            EL
                        </div>
                    @endif

                    <div class="min-w-0 flex-1">
                        <label for="profile_image" class="field-label">Agency Logo / Profile Photo</label>
                        <input
                            id="profile_image"
                            name="profile_image"
                            type="file"
                            accept="image/jpeg,image/png,image/webp"
                            class="input-control file:mr-4 file:rounded-md file:border-0 file:bg-luxe-primary file:px-3 file:py-2 file:text-xs file:font-semibold file:text-white"
                        >
                        <p class="mt-1.5 text-xs leading-5 text-luxe-muted">Upload a JPG, PNG, or WebP image up to 5 MB. Your current image stays in place if you do not choose a new one.</p>
                        <x-input-error :messages="$errors->get('profile_image')" />
                    </div>
                </div>
                </div>

                <div class="rounded-xl border border-dashed border-luxe-border bg-luxe-bg/50 p-4">
                    <div class="flex flex-col items-start gap-4 sm:flex-row">
                        <div id="homeBackgroundPreviewContainer" class="h-32 w-full max-w-56 shrink-0 overflow-hidden rounded-lg border border-luxe-border bg-luxe-card sm:w-56">
                            @if ($setting->home_background_image_path)
                                <img
                                    id="homeBackgroundPreview"
                                    src="{{ route('agency.home-background-image') }}"
                                    alt="Current home page background"
                                    class="h-full w-full object-cover"
                                >
                            @else
                                <div id="homeBackgroundPreviewPlaceholder" class="flex h-full w-full items-center justify-center px-3 text-center text-xs text-luxe-muted">
                                    No background image selected
                                </div>
                            @endif
                        </div>
                        <div class="min-w-0 flex-1">
                            <label for="home_background_image" class="field-label">Home Page Background Image</label>
                            <input
                                id="home_background_image"
                                name="home_background_image"
                                type="file"
                                accept="image/jpeg,image/png,image/webp"
                                class="input-control file:mr-4 file:rounded-md file:border-0 file:bg-luxe-primary file:px-3 file:py-2 file:text-xs file:font-semibold file:text-white"
                            >
                            <p class="mt-1.5 text-xs leading-5 text-luxe-muted">Upload a JPG, PNG, or WebP image up to 5 MB. This replaces only the home page hero background.</p>
                            <x-input-error :messages="$errors->get('home_background_image')" />
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section id="contact-information" class="scroll-mt-28 overflow-hidden rounded-xl border border-luxe-border bg-luxe-card shadow-sm">
            <div class="border-b border-luxe-border px-5 py-4 sm:px-6">
                <div class="flex items-center gap-3">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg border border-luxe-border bg-luxe-bg text-luxe-primary">
                        <svg class="h-4.5 w-4.5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 8l9-5 9 5-9 5-9-5zm0 0v8l9 5 9-5V8M12 13v8" />
                        </svg>
                    </span>
                    <div>
                        <h2 class="font-heading text-sm font-semibold text-luxe-primary">Contact Information</h2>
                        <p class="mt-0.5 text-xs text-luxe-muted">Email and telephone details for agency enquiries.</p>
                    </div>
                </div>
            </div>

            <div class="grid gap-5 px-5 py-5 sm:grid-cols-2 sm:px-6 sm:py-6">
                <x-crud.field
                    name="email"
                    label="Agency Email"
                    type="email"
                    :value="$setting->email"
                    maxlength="255"
                    placeholder="agency@example.com"
                />

                <x-crud.field
                    name="phone"
                    label="Agency Phone"
                    type="tel"
                    :value="$setting->phone"
                    maxlength="30"
                    placeholder="+95..."
                />
            </div>
        </section>

        <section id="agency-address" class="scroll-mt-28 overflow-hidden rounded-xl border border-luxe-border bg-luxe-card shadow-sm" x-data="agencyAddressForm()">
            <div class="border-b border-luxe-border px-5 py-4 sm:px-6">
                <div class="flex items-center gap-3">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg border border-luxe-border bg-luxe-bg text-luxe-primary">
                        <svg class="h-4.5 w-4.5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 21s7-5.2 7-12a7 7 0 10-14 0c0 6.8 7 12 7 12z" />
                            <circle cx="12" cy="9" r="2.5" />
                        </svg>
                    </span>
                    <div>
                        <h2 class="font-heading text-sm font-semibold text-luxe-primary">Agency Address</h2>
                        <p class="mt-0.5 text-xs text-luxe-muted">Enter the registered address and select its location hierarchy.</p>
                    </div>
                </div>
            </div>

            <div class="grid gap-5 px-5 py-5 sm:grid-cols-2 sm:px-6 sm:py-6">
                <div>
                    <label for="house_number" class="field-label">House / Building Number</label>
                    <input id="house_number" name="house_number" type="text" maxlength="50" value="{{ old('house_number', $address->house_number) }}" class="input-control min-h-11 @error('house_number') border-red-400 focus:border-red-500 focus:ring-red-100 @enderror">
                    <x-input-error :messages="$errors->get('house_number')" />
                </div>
                <div>
                    <label for="building_name" class="field-label">Building Name</label>
                    <input id="building_name" name="building_name" type="text" maxlength="150" value="{{ old('building_name', $address->building_name) }}" class="input-control min-h-11 @error('building_name') border-red-400 focus:border-red-500 focus:ring-red-100 @enderror">
                    <x-input-error :messages="$errors->get('building_name')" />
                </div>
                <div class="sm:col-span-2">
                    <label for="address_line" class="field-label">
                        Street / Address Line <span class="ml-1 text-rose-600" aria-hidden="true">*</span>
                    </label>
                    <input id="address_line" name="address_line" type="text" maxlength="255" value="{{ old('address_line', $address->address_line) }}" class="input-control min-h-11 @error('address_line') border-red-400 focus:border-red-500 focus:ring-red-100 @enderror" required aria-describedby="address-line-help address-line-error">
                    <p id="address-line-help" class="mt-1 text-xs text-luxe-muted">Enter the street or address details. Do not include the location hierarchy below.</p>
                    <div id="address-line-error">
                        <x-input-error :messages="$errors->get('address_line')" />
                    </div>
                </div>
                <div>
                    <label for="unit" class="field-label">Unit / Apartment</label>
                    <input id="unit" name="unit" type="text" maxlength="50" value="{{ old('unit', $address->unit) }}" class="input-control min-h-11 @error('unit') border-red-400 focus:border-red-500 focus:ring-red-100 @enderror">
                    <x-input-error :messages="$errors->get('unit')" />
                </div>
                <div>
                    <label for="postal_code" class="field-label">Postal Code</label>
                    <input id="postal_code" name="postal_code" type="text" maxlength="20" value="{{ old('postal_code', $address->postal_code) }}" class="input-control min-h-11 @error('postal_code') border-red-400 focus:border-red-500 focus:ring-red-100 @enderror">
                    <x-input-error :messages="$errors->get('postal_code')" />
                </div>
                <div>
                    <label for="latitude" class="field-label">Latitude</label>
                    <input id="latitude" name="latitude" type="number" step="any" min="-90" max="90" value="{{ old('latitude', $address->latitude) }}" class="input-control min-h-11 @error('latitude') border-red-400 focus:border-red-500 focus:ring-red-100 @enderror">
                    <x-input-error :messages="$errors->get('latitude')" />
                </div>
                <div>
                    <label for="longitude" class="field-label">Longitude</label>
                    <input id="longitude" name="longitude" type="number" step="any" min="-180" max="180" value="{{ old('longitude', $address->longitude) }}" class="input-control min-h-11 @error('longitude') border-red-400 focus:border-red-500 focus:ring-red-100 @enderror">
                    <x-input-error :messages="$errors->get('longitude')" />
                </div>
                <div class="sm:col-span-2 flex flex-wrap items-center gap-3">
                    <a
                        href="https://www.google.com/maps"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="inline-flex min-h-11 items-center justify-center rounded-lg border border-luxe-border bg-luxe-card px-4 text-sm font-semibold text-luxe-primary hover:bg-luxe-bg"
                    >
                        Set location in Google Maps
                    </a>
                    <p class="text-xs leading-5 text-luxe-muted">In Google Maps, right-click your agency location and copy its coordinates into Latitude and Longitude.</p>
                </div>

                <div>
                    <label for="country_id" class="field-label">
                        Country <span class="ml-1 text-rose-600" aria-hidden="true">*</span>
                    </label>
                    <select id="country_id" name="country_id" class="input-control min-h-11 @error('country_id') border-red-400 focus:border-red-500 focus:ring-red-100 @enderror" required @change="loadLocation('states', $event.target.value, 'state_id')">
                        <option value="">Select a country</option>
                        @foreach ($countries as $country)
                            <option value="{{ $country->id }}" @selected((string) $locationIds['country_id'] === (string) $country->id)>{{ $country->name }}</option>
                        @endforeach
                    </select>
                    <x-input-error :messages="$errors->get('country_id')" />
                </div>
                @foreach ([
                    'state_id' => ['State / Region', 'states', 'country_id', 'districts', 'district_id'],
                    'district_id' => ['District', 'districts', 'state_id', 'townships', 'township_id'],
                    'township_id' => ['Township', 'townships', 'district_id', 'wards', 'ward_id'],
                    'ward_id' => ['Ward', 'wards', 'township_id', null, null],
                ] as $field => [$label, $endpoint, $parentField, $changeEndpoint, $childField])
                    <div>
                        <label for="{{ $field }}" class="field-label">
                            {{ $label }} <span class="ml-1 text-rose-600" aria-hidden="true">*</span>
                        </label>
                        <select
                            id="{{ $field }}"
                            name="{{ $field }}"
                            class="input-control min-h-11 @error($field) border-red-400 focus:border-red-500 focus:ring-red-100 @enderror"
                            required
                            @disabled(! $locationIds[$parentField])
                            @if ($childField)
                                @change="loadLocation('{{ $changeEndpoint }}', $event.target.value, '{{ $childField }}')"
                            @endif
                        >
                            <option value="">Select {{ strtolower($label) }}</option>
                            @foreach ($locationOptions[$field] as $option)
                                <option value="{{ $option->id }}" @selected((string) $locationIds[$field] === (string) $option->id)>{{ $option->name }}</option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get($field)" />
                    </div>
                @endforeach
                <p x-show="locationError" x-text="locationError" role="alert" class="sm:col-span-2 text-sm text-red-700"></p>
            </div>
            <div class="border-t border-luxe-border bg-luxe-bg/60 px-5 py-3 sm:px-6">
                <p class="text-xs leading-5 text-luxe-muted">The selected ward retains the existing township, district, state / region, and country relationships.</p>
            </div>
            <script>
                function agencyAddressForm() {
                    const dependentFields = {
                        state_id: ['district_id', 'township_id', 'ward_id'],
                        district_id: ['township_id', 'ward_id'],
                        township_id: ['ward_id'],
                        ward_id: [],
                    };
                    const labels = {
                        state_id: 'Select state / region',
                        district_id: 'Select district',
                        township_id: 'Select township',
                        ward_id: 'Select ward',
                    };

                    return {
                        locationError: '',
                        clearFields(field) {
                            (dependentFields[field] || []).forEach((id) => {
                                const select = document.getElementById(id);
                                select.replaceChildren(new Option(labels[id], ''));
                                select.disabled = true;
                            });
                        },
                        async loadLocation(endpoint, parentId, field) {
                            this.locationError = '';
                            this.clearFields(field);

                            const select = document.getElementById(field);
                            select.replaceChildren(new Option(parentId ? 'Loading...' : labels[field], ''));
                            select.disabled = true;

                            if (!parentId) {
                                return;
                            }

                            const routes = {
                                states: `/address-locations/countries/${encodeURIComponent(parentId)}/states`,
                                districts: `/address-locations/states/${encodeURIComponent(parentId)}/districts`,
                                townships: `/address-locations/districts/${encodeURIComponent(parentId)}/townships`,
                                wards: `/address-locations/townships/${encodeURIComponent(parentId)}/wards`,
                            };

                            try {
                                const response = await fetch(routes[endpoint], {
                                    headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                                });
                                if (!response.ok) {
                                    throw new Error('Location lookup failed.');
                                }

                                const options = await response.json();
                                select.replaceChildren(new Option(labels[field], ''));
                                options.forEach((option) => select.add(new Option(option.name, option.id)));
                                select.disabled = false;
                            } catch (error) {
                                select.replaceChildren(new Option('Unable to load options', ''));
                                this.locationError = 'Location options could not be loaded. Please try again.';
                            }
                        },
                    };
                }
            </script>
        </section>

        <section id="regional-preferences" class="scroll-mt-28 overflow-hidden rounded-xl border border-luxe-border bg-luxe-card shadow-sm">
            <div class="border-b border-luxe-border px-5 py-4 sm:px-6">
                <div class="flex items-center gap-3">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg border border-luxe-border bg-luxe-bg text-luxe-primary">
                        <svg class="h-4.5 w-4.5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true">
                            <circle cx="12" cy="12" r="9" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 12h18M12 3c3 3.2 3 14.8 0 18M12 3c-3 3.2-3 14.8 0 18" />
                        </svg>
                    </span>
                    <div>
                        <h2 class="font-heading text-sm font-semibold text-luxe-primary">Regional Preferences</h2>
                        <p class="mt-0.5 text-xs text-luxe-muted">Defaults for currency and timezone across agency workflows.</p>
                    </div>
                </div>
            </div>

            <div class="grid gap-5 px-5 py-5 sm:grid-cols-2 sm:px-6 sm:py-6">
                <div>
                    <label for="currency" class="field-label">
                        Default currency <span class="ml-1 text-rose-600" aria-hidden="true">*</span>
                    </label>
                    <select id="currency" name="currency" class="input-control min-h-11 @error('currency') border-red-400 focus:border-red-500 focus:ring-red-100 @enderror" required>
                        @foreach ($currencies as $currency)
                            <option value="{{ $currency }}" @selected(old('currency', $setting->currency) === $currency)>
                                {{ $currency }}
                            </option>
                        @endforeach
                    </select>
                    <x-input-error :messages="$errors->get('currency')" />
                </div>

                <div>
                    <label for="timezone" class="field-label">
                        Timezone <span class="ml-1 text-rose-600" aria-hidden="true">*</span>
                    </label>
                    <select id="timezone" name="timezone" class="input-control min-h-11 @error('timezone') border-red-400 focus:border-red-500 focus:ring-red-100 @enderror" required>
                        @foreach ($timezones as $timezone)
                            <option value="{{ $timezone }}" @selected(old('timezone', $setting->timezone) === $timezone)>
                                {{ $timezone }}
                            </option>
                        @endforeach
                    </select>
                    <x-input-error :messages="$errors->get('timezone')" />
                </div>
            </div>

            <div class="border-t border-luxe-border bg-luxe-bg/60 px-5 py-3 sm:px-6">
                <p class="flex items-start gap-2 text-xs leading-5 text-luxe-muted">
                    <svg class="mt-0.5 h-4 w-4 shrink-0 text-luxe-accent" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    These preferences apply to agency defaults only. Existing property, listing, deal, and timestamp records remain unchanged.
                </p>
            </div>
        </section>

        <div class="sticky bottom-3 z-10 rounded-xl border border-luxe-border bg-luxe-card/95 p-3 shadow-lg shadow-slate-900/5 backdrop-blur sm:static sm:flex sm:items-center sm:justify-between sm:bg-transparent sm:p-0 sm:shadow-none sm:backdrop-blur-none">
            <p class="hidden text-xs text-luxe-muted sm:block">Changes are protected by the Settings permission.</p>
            <div class="flex flex-col-reverse gap-3 sm:flex-row sm:items-center">
                <a
                    href="{{ route('role.dashboard') }}"
                    class="inline-flex min-h-11 items-center justify-center rounded-lg border border-luxe-border bg-luxe-card px-5 text-sm font-semibold text-luxe-primary transition-colors hover:border-luxe-primary/30 hover:bg-luxe-bg focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-luxe-accent/40"
                >
                    Cancel
                </a>
                <button
                    type="submit"
                    :disabled="submitting"
                    class="inline-flex min-h-11 items-center justify-center gap-2 rounded-lg bg-luxe-primary px-5 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-luxe-secondary disabled:cursor-not-allowed disabled:opacity-70 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-luxe-accent/50 focus-visible:ring-offset-2"
                >
                    <svg x-show="submitting" class="h-4 w-4 animate-spin" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                    </svg>
                    <span x-text="submitting ? 'Saving...' : 'Save Changes'">Save Changes</span>
                </button>
            </div>
        </div>
        </div>
    </form>
</div>
@endsection

@section('scripts')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const input = document.getElementById('home_background_image');
        const container = document.getElementById('homeBackgroundPreviewContainer');

        if (! input || ! container) {
            return;
        }

        let previewUrl = null;

        input.addEventListener('change', () => {
            const file = input.files && input.files[0];
            if (! file) {
                return;
            }

            if (previewUrl) {
                URL.revokeObjectURL(previewUrl);
            }

            previewUrl = URL.createObjectURL(file);
            container.querySelectorAll(':scope > *').forEach((element) => element.remove());

            const preview = document.createElement('img');
            preview.id = 'homeBackgroundPreview';
            preview.src = previewUrl;
            preview.alt = 'Selected home page background preview';
            preview.className = 'h-full w-full object-cover';
            container.appendChild(preview);
        });

        window.addEventListener('beforeunload', () => {
            if (previewUrl) {
                URL.revokeObjectURL(previewUrl);
            }
        });
    });
</script>
@endsection
