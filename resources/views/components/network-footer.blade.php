@props([
    'agencySetting' => null,
    'agencyName' => null,
])

@php
    $footerAgencyName = trim((string) ($agencyName ?? $agencySetting?->agency_name ?? ''));
    $footerAgencyName = $footerAgencyName !== '' ? $footerAgencyName : 'ESTATE LUXE';
@endphp

<footer class="estate-network-footer">
    <div class="mx-auto max-w-6xl px-6 py-6">
        <div class="network-footer-grid">
            <div>
                <a href="{{ route('home') }}" class="network-footer-brand" aria-label="{{ $footerAgencyName }} home">
                    @if ($agencySetting?->profile_image_path)
                        <img src="{{ route('agency.profile-image') }}" alt="" aria-hidden="true">
                    @endif
                    <span class="network-footer-wordmark">{{ strtoupper($footerAgencyName) }}</span>
                </a>
                <p class="network-footer-subtitle">{{ strtoupper($footerAgencyName) }} NETWORK • Premium Realty</p>
            </div>

            <div class="network-footer-center">
                <nav class="network-footer-nav" aria-label="Footer navigation">
                    <a href="{{ route('agents.index') }}">AGENTS</a>
                    <a href="{{ route('home') }}#properties">PROPERTIES</a>
                    <a href="{{ route('home') }}#about">RESOURCES</a>
                    <a href="{{ route('home') }}#privacy-policy">PRIVACY POLICY</a>
                    <a href="{{ route('home') }}#terms-of-service">TERMS OF SERVICE</a>
                    <a href="{{ route('home') }}#contact">CONTACT</a>
                </nav>
                <p class="network-footer-label">Authorized Member Network • Secure access</p>
            </div>

            <div class="network-footer-right">
                <p class="network-footer-copyright">© {{ now()->year }} {{ strtoupper($footerAgencyName) }} NETWORK. ALL RIGHTS RESERVED.</p>
                <button
                    type="button"
                    class="network-footer-back-to-top"
                    onclick="window.scrollTo({ top: 0, behavior: 'smooth' })"
                >Back to Top ↑</button>
                <div class="network-footer-socials" aria-label="Social and contact links">
                    <a href="https://www.linkedin.com/" target="_blank" rel="noopener noreferrer" aria-label="LinkedIn">
                        <svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M4 9v11M4 4.5v.1M9 20v-6.2a4 4 0 0 1 8 0V20M9 10v10" />
                            <circle cx="4" cy="4.5" r="1" />
                        </svg>
                    </a>
                    <a href="https://www.instagram.com/" target="_blank" rel="noopener noreferrer" aria-label="Instagram">
                        <svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="3" y="3" width="18" height="18" rx="5" />
                            <circle cx="12" cy="12" r="4" />
                            <path d="M17.5 6.5h.01" />
                        </svg>
                    </a>
                    <a href="{{ route('home') }}#contact" aria-label="Contact {{ $footerAgencyName }}">
                        <svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="3" y="5" width="18" height="14" rx="2" />
                            <path d="m4 7 8 6 8-6" />
                        </svg>
                    </a>
                </div>
            </div>
        </div>
    </div>
</footer>
