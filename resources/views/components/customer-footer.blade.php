@props([
    'agencySetting' => null,
    'agencyName' => 'ESTATE LUXE',
    'label' => 'Customer services',
    'subLabel' => 'Agency contact information',
])

@php
    $footerAddress = $agencySetting?->address;
    $footerAddressParts = array_filter([
        $footerAddress?->address_line,
        $footerAddress?->house_number ? 'No. '.$footerAddress->house_number : null,
        $footerAddress?->building_name,
        $footerAddress?->unit ? 'Unit '.$footerAddress->unit : null,
        $footerAddress?->postal_code,
        $footerAddress?->ward?->name,
        $footerAddress?->ward?->township?->name,
        $footerAddress?->ward?->township?->district?->name,
        $footerAddress?->ward?->township?->district?->stateRegion?->name,
        $footerAddress?->ward?->township?->district?->stateRegion?->country?->name,
    ]);
    $footerPhone = $agencySetting?->phone;
    $footerPhoneLink = $footerPhone ? preg_replace('/[\s().-]/', '', $footerPhone) : null;
    $footerRoleSlug = (string) request()->route('roleSlug', 'customer');
@endphp

<footer class="customer-footer">
    <div class="mx-auto max-w-6xl px-6 py-6">
        <div class="customer-footer__grid">
            <div>
                <div class="customer-footer__brand">
                    @if ($agencySetting?->profile_image_path)
                        <img
                            src="{{ route('agency.profile-image') }}"
                            alt="{{ $agencyName }} logo"
                            class="customer-footer__logo"
                        >
                    @endif
                    <span>{{ $agencyName }}</span>
                </div>
                <p class="customer-footer__label">{{ $label }}</p>
            </div>

            <div>
                <nav class="customer-footer__nav" aria-label="Footer navigation">
                    <a href="{{ route('home') }}">HOME</a>
                    <a href="{{ route('role.properties.index', ['roleSlug' => $footerRoleSlug]) }}">PROPERTIES</a>
                    <a href="{{ route('agents.index') }}">AGENTS</a>
                    <a href="#customer-footer-contact">CONTACT</a>
                </nav>
                <p class="customer-footer__sub-label">{{ $subLabel }}</p>
            </div>

            <div class="customer-footer__contact" id="customer-footer-contact">
                <h2 class="customer-footer__contact-title">Contact</h2>
                @if (filled($agencySetting?->email))
                    <a href="mailto:{{ $agencySetting->email }}">{{ $agencySetting->email }}</a>
                @endif
                @if ($footerPhone && $footerPhoneLink)
                    <a href="tel:{{ $footerPhoneLink }}">{{ $footerPhone }}</a>
                @endif
                @if ($footerAddressParts !== [])
                    <p>{{ implode(', ', $footerAddressParts) }}</p>
                @endif
                @unless (filled($agencySetting?->email) || $footerPhone || $footerAddressParts !== [])
                    <p>Agency contact details are not configured.</p>
                @endunless
            </div>
        </div>

        <div class="customer-footer__bottom">
            <span>© {{ now()->year }} {{ strtoupper($agencyName) }}. ALL RIGHTS RESERVED.</span>
            <button
                type="button"
                class="customer-footer__top"
                onclick="window.scrollTo({ top: 0, behavior: 'smooth' })"
            >Back to Top ↑</button>
        </div>
    </div>
</footer>
