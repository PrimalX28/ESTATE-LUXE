@once
    @push('head')
        <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
        <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    @endpush
@endonce

<style>
    .property-location-picker .leaflet-container { width: 100%; height: 320px; border-radius: 12px; }
</style>

@php
    $pickerId = $pickerId ?? 'property-location';
    $initialLatitude = old('latitude', $initialLatitude ?? null);
    $initialLongitude = old('longitude', $initialLongitude ?? null);
@endphp

<section class="property-location-picker sm:col-span-2" data-location-picker="{{ $pickerId }}" aria-labelledby="{{ $pickerId }}-heading">
    <div class="mb-3 flex flex-wrap items-end justify-between gap-3">
        <div>
            <h4 id="{{ $pickerId }}-heading" class="text-sm font-semibold text-semantic-text-primary">Exact Property Location</h4>
            <p class="mt-1 text-xs text-semantic-text-muted">Search for an address or click the map, then drag the marker to fine tune it.</p>
        </div>
        <div class="flex gap-2">
            <button type="button" data-location-geolocate class="rounded-lg border border-semantic-border px-3 py-2 text-xs font-semibold text-semantic-text-primary">Use my location</button>
            <button type="button" data-location-clear class="rounded-lg border border-semantic-border px-3 py-2 text-xs font-semibold text-semantic-text-primary">Clear location</button>
        </div>
    </div>
    <label for="{{ $pickerId }}-search" class="field-label">Search cities, townships, or addresses</label>
    <div class="relative mb-3">
        <input id="{{ $pickerId }}-search" type="search" autocomplete="off" class="input-control luxe-input w-full" placeholder="Search a place or address" data-location-search>
        <div class="absolute z-[1000] mt-1 hidden max-h-56 w-full overflow-auto rounded-lg border border-semantic-border bg-white shadow-lg" data-location-results role="listbox"></div>
    </div>
    <p class="mb-2 hidden text-xs text-rose-600" data-location-message role="status" aria-live="polite"></p>
    <div id="{{ $pickerId }}-map" class="border border-semantic-border" aria-label="Interactive property location map"></div>
    <div class="mt-3 grid gap-3 sm:grid-cols-2">
        <div><label for="{{ $pickerId }}-latitude" class="field-label">Latitude</label><input id="{{ $pickerId }}-latitude" name="latitude" type="number" step="any" min="-90" max="90" value="{{ $initialLatitude }}" class="input-control luxe-input"></div>
        <div><label for="{{ $pickerId }}-longitude" class="field-label">Longitude</label><input id="{{ $pickerId }}-longitude" name="longitude" type="number" step="any" min="-180" max="180" value="{{ $initialLongitude }}" class="input-control luxe-input"></div>
    </div>
    <input type="hidden" name="coordinates_cleared" value="0" data-location-cleared>
    @error('latitude') <p class="mt-2 text-xs font-medium text-red-600">{{ $message }}</p> @enderror
    @error('longitude') <p class="mt-2 text-xs font-medium text-red-600">{{ $message }}</p> @enderror
</section>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const root = document.querySelector('[data-location-picker="{{ $pickerId }}"]');
    if (!root || !window.L) return;
    const latitudeInput = root.querySelector('input[name="latitude"]');
    const longitudeInput = root.querySelector('input[name="longitude"]');
    const clearedInput = root.querySelector('[data-location-cleared]');
    const message = root.querySelector('[data-location-message]');
    const results = root.querySelector('[data-location-results]');
    const initialLat = Number(latitudeInput.value);
    const initialLng = Number(longitudeInput.value);
    const hasInitial = latitudeInput.value !== '' && longitudeInput.value !== '' && Number.isFinite(initialLat) && Number.isFinite(initialLng);
    const map = L.map('{{ $pickerId }}-map').setView(hasInitial ? [initialLat, initialLng] : [16.8409, 96.1735], hasInitial ? 15 : 11);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19, attribution: '&copy; OpenStreetMap contributors' }).addTo(map);
    let marker = null;
    let debounceTimer = null;
    let lastSearchAt = 0;
    const resultCache = new Map();
    const say = (text) => { message.textContent = text; message.classList.toggle('hidden', !text); };
    function updateMarker(lat, lng) {
        if (!marker) {
            marker = L.marker([lat, lng], { draggable: true }).addTo(map);
            marker.on('dragend', event => { const p = event.target.getLatLng(); setLocation(p.lat, p.lng); });
        } else marker.setLatLng([lat, lng]);
    }
    function setLocation(lat, lng) {
        clearedInput.value = '0';
        latitudeInput.value = Number(lat).toFixed(7);
        longitudeInput.value = Number(lng).toFixed(7);
        updateMarker(Number(lat), Number(lng));
    }
    function syncMarkerFromInputs() {
        if (latitudeInput.value.trim() === '' || longitudeInput.value.trim() === '') return;
        const lat = Number(latitudeInput.value);
        const lng = Number(longitudeInput.value);
        if (!Number.isFinite(lat) || !Number.isFinite(lng) || lat < -90 || lat > 90 || lng < -180 || lng > 180) return;
        clearedInput.value = '0';
        updateMarker(lat, lng);
    }
    latitudeInput.addEventListener('input', syncMarkerFromInputs);
    longitudeInput.addEventListener('input', syncMarkerFromInputs);
    if (hasInitial) setLocation(initialLat, initialLng);
    map.on('click', event => setLocation(event.latlng.lat, event.latlng.lng));
    root.querySelector('[data-location-clear]').addEventListener('click', () => {
        if (marker) { map.removeLayer(marker); marker = null; }
        latitudeInput.value = ''; longitudeInput.value = ''; clearedInput.value = '1'; say('');
    });
    root.querySelector('[data-location-geolocate]').addEventListener('click', () => {
        if (!navigator.geolocation) return say('Browser location is not available. You can still choose a point on the map.');
        say('Requesting your location…');
        navigator.geolocation.getCurrentPosition(position => {
            const { latitude, longitude } = position.coords;
            map.setView([latitude, longitude], 16); setLocation(latitude, longitude); say('');
        }, () => say('Could not access your location. Choose a point on the map instead.'), { enableHighAccuracy: true, timeout: 10000, maximumAge: 60000 });
    });
    const search = root.querySelector('[data-location-search]');
    let enterSearch = false;
    search.addEventListener('keydown', event => {
        if (event.key !== 'Enter') return;
        event.preventDefault();
        event.stopPropagation();
        clearTimeout(debounceTimer);
        enterSearch = true;
        search.dispatchEvent(new Event('input', { bubbles: true }));
    });
    search.addEventListener('input', () => {
        clearTimeout(debounceTimer);
        const query = search.value.trim();
        results.replaceChildren(); results.classList.add('hidden'); say('');
        const delay = enterSearch ? 0 : 700;
        enterSearch = false;
        if (query.length < 3) return;
        debounceTimer = setTimeout(async () => {
            const waitForPolicy = Math.max(0, 1100 - (Date.now() - lastSearchAt));
            if (waitForPolicy) await new Promise(resolve => setTimeout(resolve, waitForPolicy));
            try {
                const key = query.toLowerCase();
                let matches = resultCache.get(key);
                if (!matches) {
                    lastSearchAt = Date.now();
                    const response = await fetch('https://nominatim.openstreetmap.org/search?format=jsonv2&limit=5&q=' + encodeURIComponent(query), { headers: { 'Accept': 'application/json' } });
                    if (!response.ok) throw new Error('Search unavailable');
                    matches = await response.json(); resultCache.set(key, matches);
                }
                if (!matches.length) { say('No matching locations found. You can choose a point on the map.'); return; }
                results.replaceChildren();
                matches.forEach(place => {
                    const button = document.createElement('button');
                    button.type = 'button'; button.role = 'option';
                    button.className = 'block w-full px-3 py-2 text-left text-sm text-slate-800 hover:bg-slate-50';
                    button.textContent = place.display_name;
                    button.addEventListener('click', () => {
                        const lat = Number(place.lat), lng = Number(place.lon);
                        map.setView([lat, lng], 16); setLocation(lat, lng);
                        search.value = place.display_name; results.classList.add('hidden'); say('');
                    });
                    results.append(button);
                });
                results.classList.remove('hidden');
            } catch (error) { say('Location search is temporarily unavailable. You can choose a point on the map.'); }
        }, delay);
    });
    document.addEventListener('click', event => { if (!root.contains(event.target)) results.classList.add('hidden'); });
    setTimeout(() => map.invalidateSize(), 0);
});
</script>
