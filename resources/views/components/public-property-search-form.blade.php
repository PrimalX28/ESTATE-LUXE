<form id="catalogFilters" method="GET" action="{{ $action }}" class="mx-auto w-full max-w-[900px] rounded-3xl border border-[#E2E8F0] border-t-[3px] border-t-[#C6A15B] bg-white p-4 shadow-[0_8px_24px_rgba(15,23,42,0.08)] sm:p-6">
    <div class="flex flex-col gap-3 sm:flex-row">
        <div class="flex h-[60px] min-w-0 flex-1 items-stretch rounded-xl border border-[#E2E8F0] bg-[#F8F9FA] px-4 transition-colors focus-within:border-[#C6A15B] focus-within:ring-2 focus-within:ring-[#C6A15B]/10">
            <div class="relative h-full w-[112px] shrink-0 border-r border-[#E2E8F0]">
                <label for="listingTypeSelect" class="sr-only">Listing type</label>
                <select id="listingTypeSelect" name="purpose" class="h-full w-full cursor-pointer appearance-none border-0 bg-transparent pr-6 text-[14px] font-medium text-[#0F172A] focus:outline-none focus:ring-0">
                    <option value="" @selected(empty($filters['purpose'] ?? ''))>All listings</option>
                    <option value="sale" @selected(($filters['purpose'] ?? '') === 'sale')>Sale</option>
                    <option value="rent" @selected(($filters['purpose'] ?? '') === 'rent')>Rent</option>
                </select>
                <svg class="pointer-events-none absolute right-3 top-1/2 h-4 w-4 -translate-y-1/2 text-[#C6A15B]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
            </div>
            <div class="relative flex min-w-0 flex-1 items-center pl-3">
                <svg class="pointer-events-none absolute left-3 h-5 w-5 text-[#64748B]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/>
                </svg>
                <label for="searchInput" class="sr-only">Location or property name</label>
                <input id="searchInput" name="search" type="search" value="{{ $search }}" placeholder="Search by location, property, address or keywords" class="h-full w-full min-w-0 border-0 bg-transparent pl-8 pr-2 text-[14px] text-[#0F172A] placeholder-[#64748B] focus:outline-none focus:ring-0">
            </div>
        </div>
        <button type="submit" class="inline-flex h-[60px] shrink-0 cursor-pointer items-center justify-center rounded-xl bg-[#0F172A] px-8 text-[15px] font-semibold text-white transition-colors hover:bg-[#1E293B] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#C6A15B] focus-visible:ring-offset-2 sm:min-w-[125px]">
            Search
        </button>
    </div>

    <div class="mt-4 flex flex-wrap items-center justify-center gap-3">
        <details class="group relative">
            <summary class="inline-flex h-11 cursor-pointer list-none items-center gap-2 rounded-xl border border-[#E2E8F0] bg-[#F8F9FA] px-5 text-[14px] font-medium text-[#0F172A] transition-colors hover:border-[#C6A15B] hover:bg-[#FDFBF7] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#C6A15B]">
                Property type
                <svg class="h-4 w-4 text-[#C6A15B] transition-transform group-open:rotate-180" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
            </summary>
            <div class="absolute left-1/2 top-full z-30 mt-3 w-[min(22rem,calc(100vw-2rem))] -translate-x-1/2 rounded-2xl border border-[#E2E8F0] bg-white p-5 shadow-[0_12px_32px_rgba(15,23,42,0.16)]">
                <label for="typeSelect" class="mb-2 block text-sm font-semibold text-[#0F172A]">Property type</label>
                <select id="typeSelect" name="category_id" class="luxury-select h-11 w-full cursor-pointer rounded-lg border border-[#E2E8F0] bg-white px-3.5 pr-9 text-sm text-[#0F172A] focus:border-[#C6A15B] focus:outline-none focus:ring-1 focus:ring-[#C6A15B]/20">
                    <option value="">All Property Types</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected((string) ($filters['category_id'] ?? '') === (string) $category->id)>{{ $category->name }}</option>
                    @endforeach
                </select>
            </div>
        </details>

        <details class="group relative">
            <summary class="inline-flex h-11 cursor-pointer list-none items-center gap-2 rounded-xl border border-[#E2E8F0] bg-[#F8F9FA] px-5 text-[14px] font-medium text-[#0F172A] transition-colors hover:border-[#C6A15B] hover:bg-[#FDFBF7] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#C6A15B]">
                Price range
                <svg class="h-4 w-4 text-[#C6A15B] transition-transform group-open:rotate-180" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
            </summary>
            <div class="absolute left-1/2 top-full z-30 mt-3 w-[min(22rem,calc(100vw-2rem))] -translate-x-1/2 rounded-2xl border border-[#E2E8F0] bg-white p-5 shadow-[0_12px_32px_rgba(15,23,42,0.16)]">
                <label for="currencySelect" class="mb-2 block text-sm font-semibold text-[#0F172A]">Currency</label>
                <select id="currencySelect" name="currency" class="luxury-select mb-4 h-11 w-full cursor-pointer rounded-lg border border-[#E2E8F0] bg-white px-3.5 pr-9 text-sm text-[#0F172A] focus:border-[#C6A15B] focus:outline-none focus:ring-1 focus:ring-[#C6A15B]/20">
                    <option value="">All Currencies</option>
                    @foreach ($currencies as $currency)
                        <option value="{{ $currency }}" @selected(($filters['currency'] ?? '') === $currency)>{{ $currency }}</option>
                    @endforeach
                </select>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="minPriceInput" class="mb-2 block text-sm font-semibold text-[#0F172A]">Minimum price</label>
                        <input id="minPriceInput" name="min_price" type="number" min="0" step="any" value="{{ $filters['min_price'] ?? '' }}" placeholder="No minimum" class="h-11 w-full rounded-lg border border-[#E2E8F0] bg-white px-3 text-sm tabular-nums placeholder-[#64748B] focus:border-[#C6A15B] focus:outline-none focus:ring-1 focus:ring-[#C6A15B]/20">
                    </div>
                    <div>
                        <label for="maxPriceInput" class="mb-2 block text-sm font-semibold text-[#0F172A]">Maximum price</label>
                        <input id="maxPriceInput" name="max_price" type="number" min="0" step="any" value="{{ $filters['max_price'] ?? '' }}" placeholder="No maximum" class="h-11 w-full rounded-lg border border-[#E2E8F0] bg-white px-3 text-sm tabular-nums placeholder-[#64748B] focus:border-[#C6A15B] focus:outline-none focus:ring-1 focus:ring-[#C6A15B]/20">
                    </div>
                </div>
            </div>
        </details>

        <details class="group relative">
            <summary class="inline-flex h-11 cursor-pointer list-none items-center gap-2 rounded-xl border border-[#E2E8F0] bg-[#F8F9FA] px-5 text-[14px] font-medium text-[#0F172A] transition-colors hover:border-[#C6A15B] hover:bg-[#FDFBF7] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#C6A15B]">
                Beds &amp; Baths
                <svg class="h-4 w-4 text-[#C6A15B] transition-transform group-open:rotate-180" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
            </summary>
            <div class="absolute left-1/2 top-full z-30 mt-3 w-[min(22rem,calc(100vw-2rem))] -translate-x-1/2 rounded-2xl border border-[#E2E8F0] bg-white p-5 shadow-[0_12px_32px_rgba(15,23,42,0.16)]">
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="bedroomsSelect" class="mb-2 block text-sm font-semibold text-[#0F172A]">Bedrooms</label>
                        <select id="bedroomsSelect" name="min_bedrooms" class="luxury-select h-11 w-full cursor-pointer rounded-lg border border-[#E2E8F0] bg-white px-3 pr-8 text-sm tabular-nums text-[#0F172A] focus:border-[#C6A15B] focus:outline-none focus:ring-1 focus:ring-[#C6A15B]/20">
                            <option value="">Any Beds</option>
                            @foreach (range(1, 6) as $bedrooms)
                                <option value="{{ $bedrooms }}" @selected((string) ($filters['min_bedrooms'] ?? '') === (string) $bedrooms)>{{ $bedrooms }}+ Bedrooms</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="bathroomsSelect" class="mb-2 block text-sm font-semibold text-[#0F172A]">Bathrooms</label>
                        <select id="bathroomsSelect" name="min_bathrooms" class="luxury-select h-11 w-full cursor-pointer rounded-lg border border-[#E2E8F0] bg-white px-3 pr-8 text-sm tabular-nums text-[#0F172A] focus:border-[#C6A15B] focus:outline-none focus:ring-1 focus:ring-[#C6A15B]/20">
                            <option value="">Any Baths</option>
                            @foreach (range(1, 5) as $bathrooms)
                                <option value="{{ $bathrooms }}" @selected((string) ($filters['min_bathrooms'] ?? '') === (string) $bathrooms)>{{ $bathrooms }}+ Bathrooms</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </div>
        </details>

        <a href="{{ $resetUrl }}" class="inline-flex h-11 items-center px-2 text-[13px] font-medium text-[#64748B] transition-colors hover:text-[#C6A15B]">Reset filters</a>
    </div>

    @if ($errors->any())
        <div role="alert" class="mt-4 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
            @foreach ($errors->all() as $error)
                <p>{{ $error }}</p>
            @endforeach
        </div>
    @endif
</form>
