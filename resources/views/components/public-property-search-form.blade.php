@php
    $selectedCategory = $categories->first(
        fn ($category) => (string) $category->id === (string) ($filters['category_id'] ?? '')
    );
    $selectedCurrency = (string) ($filters['currency'] ?? '');
    $minPriceFilter = (string) ($filters['min_price'] ?? '');
    $maxPriceFilter = (string) ($filters['max_price'] ?? '');
    $formatFilterPrice = static fn ($value): string => is_numeric($value)
        ? rtrim(rtrim(number_format((float) $value, 2, '.', ','), '0'), '.')
        : '';
    $currencyPrefix = $selectedCurrency !== '' ? $selectedCurrency.' ' : '';
    $priceSummary = 'Price range';

    if ($minPriceFilter !== '' && $maxPriceFilter !== '') {
        $priceSummary = $currencyPrefix.$formatFilterPrice($minPriceFilter).' - '.$formatFilterPrice($maxPriceFilter);
    } elseif ($minPriceFilter !== '') {
        $priceSummary = 'From '.$currencyPrefix.$formatFilterPrice($minPriceFilter);
    } elseif ($maxPriceFilter !== '') {
        $priceSummary = 'Up to '.$currencyPrefix.$formatFilterPrice($maxPriceFilter);
    } elseif ($selectedCurrency !== '') {
        $priceSummary = $selectedCurrency;
    }

    $bedBathSummaryParts = [];
    if (filled($filters['min_bedrooms'] ?? null)) {
        $bedBathSummaryParts[] = (string) $filters['min_bedrooms'].'+ Beds';
    }
    if (filled($filters['min_bathrooms'] ?? null)) {
        $bedBathSummaryParts[] = (string) $filters['min_bathrooms'].'+ Baths';
    }
    $bedBathSummary = $bedBathSummaryParts !== [] ? implode(', ', $bedBathSummaryParts) : 'Beds & Baths';
@endphp

<form id="catalogFilters" method="GET" action="{{ $action }}" class="mx-auto w-full max-w-[840px] rounded-2xl border border-[#E2E8F0] border-t-[3px] border-t-[#C6A15B] bg-white p-3 shadow-[0_8px_24px_rgba(15,23,42,0.08)] sm:p-4">
    <div class="flex flex-col gap-2.5 sm:flex-row">
        <div class="flex h-12 min-w-0 flex-1 items-stretch rounded-xl border border-[#E2E8F0] bg-[#F8F9FA] px-3 transition-colors focus-within:border-[#C6A15B] focus-within:ring-2 focus-within:ring-[#C6A15B]/10">
            <div class="relative h-full w-[100px] shrink-0 border-r border-[#E2E8F0]">
                <label for="listingTypeSelect" class="sr-only">Listing type</label>
                <select id="listingTypeSelect" name="purpose" class="h-full w-full cursor-pointer appearance-none border-0 bg-transparent pr-6 text-[13px] font-medium text-[#0F172A] focus:outline-none focus:ring-0">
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
                <input id="searchInput" name="search" type="search" value="{{ $search }}" placeholder="Search by location, property, address or keywords" class="h-full w-full min-w-0 border-0 bg-transparent pl-8 pr-2 text-[13px] text-[#0F172A] placeholder-[#64748B] focus:outline-none focus:ring-0">
            </div>
        </div>
        <button type="submit" class="inline-flex h-12 shrink-0 cursor-pointer items-center justify-center rounded-xl bg-[#0F172A] px-6 text-[14px] font-semibold text-white transition-colors hover:bg-[#1E293B] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#C6A15B] focus-visible:ring-offset-2 sm:min-w-[112px]">
            Search
        </button>
    </div>

    <div class="mt-3 flex flex-wrap items-center justify-center gap-2.5">
        <details class="group relative">
            <summary class="inline-flex h-10 cursor-pointer list-none items-center gap-2 rounded-xl border border-[#E2E8F0] bg-[#F8F9FA] px-4 text-[13px] font-medium text-[#0F172A] transition-colors hover:border-[#C6A15B] hover:bg-[#FDFBF7] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#C6A15B]">
                <span data-filter-summary="category">{{ $selectedCategory?->name ?? 'Property type' }}</span>
                <svg class="h-4 w-4 text-[#C6A15B] transition-transform group-open:rotate-180" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
            </summary>
            <div class="absolute left-1/2 top-full z-30 mt-3 w-[min(22rem,calc(100vw-2rem))] -translate-x-1/2 rounded-2xl border border-[#E2E8F0] bg-white p-5 shadow-[0_12px_32px_rgba(15,23,42,0.16)]">
                <fieldset>
                    <legend class="mb-2 block text-sm font-semibold text-[#0F172A]">Property type</legend>
                    <div class="grid max-h-48 grid-cols-2 gap-2 overflow-y-auto">
                        <label class="flex cursor-pointer items-center gap-2 rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm text-[#0F172A] hover:border-[#C6A15B]">
                            <input type="radio" name="category_id" value="" @checked((string) ($filters['category_id'] ?? '') === '') class="accent-[#C6A15B]">
                            <span>All Property Types</span>
                        </label>
                    @foreach ($categories as $category)
                        <label class="flex cursor-pointer items-center gap-2 rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm text-[#0F172A] hover:border-[#C6A15B]">
                            <input type="radio" name="category_id" value="{{ $category->id }}" data-filter-category-label="{{ $category->name }}" @checked((string) ($filters['category_id'] ?? '') === (string) $category->id) class="accent-[#C6A15B]">
                            <span>{{ $category->name }}</span>
                        </label>
                    @endforeach
                    </div>
                </fieldset>
            </div>
        </details>

        <details class="group relative">
            <summary class="inline-flex h-10 cursor-pointer list-none items-center gap-2 rounded-xl border border-[#E2E8F0] bg-[#F8F9FA] px-4 text-[13px] font-medium text-[#0F172A] transition-colors hover:border-[#C6A15B] hover:bg-[#FDFBF7] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#C6A15B]">
                <span data-filter-summary="price">{{ $priceSummary }}</span>
                <svg class="h-4 w-4 text-[#C6A15B] transition-transform group-open:rotate-180" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
            </summary>
            <div class="absolute left-1/2 top-full z-30 mt-3 w-[min(22rem,calc(100vw-2rem))] -translate-x-1/2 rounded-2xl border border-[#E2E8F0] bg-white p-5 shadow-[0_12px_32px_rgba(15,23,42,0.16)]">
                <fieldset class="mb-4">
                    <legend class="mb-2 block text-sm font-semibold text-[#0F172A]">Currency</legend>
                    <div class="flex max-h-24 flex-wrap gap-2 overflow-y-auto">
                        <label class="flex cursor-pointer items-center gap-2 rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm text-[#0F172A] hover:border-[#C6A15B]">
                            <input type="radio" name="currency" value="" data-filter-currency-label="" @checked((string) ($filters['currency'] ?? '') === '') class="accent-[#C6A15B]">
                            <span>All Currencies</span>
                        </label>
                    @foreach ($currencies as $currency)
                        <label class="flex cursor-pointer items-center gap-2 rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm text-[#0F172A] hover:border-[#C6A15B]">
                            <input type="radio" name="currency" value="{{ $currency }}" data-filter-currency-label="{{ $currency }}" @checked(($filters['currency'] ?? '') === $currency) class="accent-[#C6A15B]">
                            <span>{{ $currency }}</span>
                        </label>
                    @endforeach
                    </div>
                </fieldset>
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
            <summary class="inline-flex h-10 cursor-pointer list-none items-center gap-2 rounded-xl border border-[#E2E8F0] bg-[#F8F9FA] px-4 text-[13px] font-medium text-[#0F172A] transition-colors hover:border-[#C6A15B] hover:bg-[#FDFBF7] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#C6A15B]">
                <span data-filter-summary="beds-baths">{{ $bedBathSummary }}</span>
                <svg class="h-4 w-4 text-[#C6A15B] transition-transform group-open:rotate-180" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
            </summary>
            <div class="absolute left-1/2 top-full z-30 mt-3 w-[min(22rem,calc(100vw-2rem))] -translate-x-1/2 rounded-2xl border border-[#E2E8F0] bg-white p-5 shadow-[0_12px_32px_rgba(15,23,42,0.16)]">
                <div class="grid grid-cols-1 gap-3">
                    <div>
                        <fieldset>
                            <legend class="mb-2 block text-sm font-semibold text-[#0F172A]">Bedrooms</legend>
                            <div class="grid grid-cols-3 gap-2">
                                <label class="flex min-w-0 cursor-pointer items-center gap-1.5 rounded-lg border border-[#E2E8F0] px-2 py-2 text-xs leading-tight text-[#0F172A] hover:border-[#C6A15B]">
                                    <input type="radio" name="min_bedrooms" value="" @checked((string) ($filters['min_bedrooms'] ?? '') === '') class="accent-[#C6A15B]">
                                    <span class="min-w-0">Any Beds</span>
                                </label>
                            @foreach (range(1, 6) as $bedrooms)
                                <label class="flex min-w-0 cursor-pointer items-center gap-1.5 rounded-lg border border-[#E2E8F0] px-2 py-2 text-xs leading-tight text-[#0F172A] hover:border-[#C6A15B]">
                                    <input type="radio" name="min_bedrooms" value="{{ $bedrooms }}" @checked((string) ($filters['min_bedrooms'] ?? '') === (string) $bedrooms) class="accent-[#C6A15B]">
                                    <span class="min-w-0">{{ $bedrooms }}+ Bedrooms</span>
                                </label>
                            @endforeach
                            </div>
                        </fieldset>
                    </div>
                    <div>
                        <fieldset>
                            <legend class="mb-2 block text-sm font-semibold text-[#0F172A]">Bathrooms</legend>
                            <div class="grid grid-cols-3 gap-2">
                                <label class="flex min-w-0 cursor-pointer items-center gap-1.5 rounded-lg border border-[#E2E8F0] px-2 py-2 text-xs leading-tight text-[#0F172A] hover:border-[#C6A15B]">
                                    <input type="radio" name="min_bathrooms" value="" @checked((string) ($filters['min_bathrooms'] ?? '') === '') class="accent-[#C6A15B]">
                                    <span class="min-w-0">Any Baths</span>
                                </label>
                            @foreach (range(1, 5) as $bathrooms)
                                <label class="flex min-w-0 cursor-pointer items-center gap-1.5 rounded-lg border border-[#E2E8F0] px-2 py-2 text-xs leading-tight text-[#0F172A] hover:border-[#C6A15B]">
                                    <input type="radio" name="min_bathrooms" value="{{ $bathrooms }}" @checked((string) ($filters['min_bathrooms'] ?? '') === (string) $bathrooms) class="accent-[#C6A15B]">
                                    <span class="min-w-0">{{ $bathrooms }}+ Bathrooms</span>
                                </label>
                            @endforeach
                            </div>
                        </fieldset>
                    </div>
                </div>
            </div>
        </details>

        <a href="{{ $resetUrl }}" class="inline-flex h-10 items-center px-2 text-[12px] font-medium text-[#64748B] transition-colors hover:text-[#C6A15B]">Reset filters</a>
    </div>

    @if ($errors->any())
        <div role="alert" class="mt-4 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
            @foreach ($errors->all() as $error)
                <p>{{ $error }}</p>
            @endforeach
        </div>
    @endif
</form>

<script>
    document.querySelectorAll('#catalogFilters').forEach((form) => {
        const summary = (name) => form.querySelector(`[data-filter-summary="${name}"]`);
        const selectedRadio = (name) => form.querySelector(`input[name="${name}"]:checked`);
        const priceFormatter = new Intl.NumberFormat(undefined, { maximumFractionDigits: 2 });

        const updateFilterSummaries = () => {
            const category = selectedRadio('category_id');
            const categorySummary = summary('category');
            if (categorySummary) {
                categorySummary.textContent = category && category.dataset.filterCategoryLabel
                    ? category.dataset.filterCategoryLabel
                    : 'Property type';
            }

            const currency = selectedRadio('currency');
            const currencyLabel = currency ? currency.dataset.filterCurrencyLabel : '';
            const minimum = form.querySelector('[name="min_price"]').value;
            const maximum = form.querySelector('[name="max_price"]').value;
            const formatPrice = (value) => {
                const numericValue = Number(value);
                return value !== '' && Number.isFinite(numericValue)
                    ? priceFormatter.format(numericValue)
                    : '';
            };
            const pricePrefix = currencyLabel ? `${currencyLabel} ` : '';
            let priceLabel = 'Price range';

            if (minimum !== '' && maximum !== '') {
                priceLabel = `${pricePrefix}${formatPrice(minimum)} - ${formatPrice(maximum)}`;
            } else if (minimum !== '') {
                priceLabel = `From ${pricePrefix}${formatPrice(minimum)}`;
            } else if (maximum !== '') {
                priceLabel = `Up to ${pricePrefix}${formatPrice(maximum)}`;
            } else if (currencyLabel) {
                priceLabel = currencyLabel;
            }

            const priceSummary = summary('price');
            if (priceSummary) {
                priceSummary.textContent = priceLabel;
            }

            const bedParts = [];
            const bedrooms = selectedRadio('min_bedrooms');
            const bathrooms = selectedRadio('min_bathrooms');
            if (bedrooms && bedrooms.value !== '') {
                bedParts.push(`${bedrooms.value}+ Beds`);
            }
            if (bathrooms && bathrooms.value !== '') {
                bedParts.push(`${bathrooms.value}+ Baths`);
            }
            const bedBathSummary = summary('beds-baths');
            if (bedBathSummary) {
                bedBathSummary.textContent = bedParts.length ? bedParts.join(', ') : 'Beds & Baths';
            }
        };

        form.addEventListener('change', updateFilterSummaries);
        form.addEventListener('input', updateFilterSummaries);
        updateFilterSummaries();
    });
</script>
