@props([
    'mapId' => 'incident-map',
    'focusLat' => null,
    'focusLng' => null,
    'focusIncidentId' => null,
    'incidentStatus' => null,
    'showSearch' => true,
    'showCategoryFilter' => true,
    'categories' => [],
    'showIncidentOverview' => true,
])

@php
    $categoryOptions = ['' => 'All categories'] + collect($categories)
        ->mapWithKeys(fn ($category) => [$category => $category])
        ->all();
@endphp

<div
    class="resqlink-map-wrap"
    data-resqlink-map
    data-incidents-url="{{ route('dispatcher.map.incidents') }}"
    @if($focusLat !== null) data-focus-lat="{{ $focusLat }}" @endif
    @if($focusLng !== null) data-focus-lng="{{ $focusLng }}" @endif
    @if($focusIncidentId !== null) data-focus-incident-id="{{ $focusIncidentId }}" @endif
>
    <div class="map-controls">
        @if ($showSearch)
            <div class="map-search-box" aria-label="Map search">
                <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="6"></circle><path d="M16 16l5 5"></path></svg>
                <input type="text" placeholder="Search places, roads, or barangays" aria-label="Search map" />
            </div>
        @endif

        <div class="map-status-legend" aria-label="Incident status legend">
            @if ($incidentStatus)
                <button type="button" id="map-status-pill" class="map-status-pill active" data-map-filter="{{ $incidentStatus }}" aria-pressed="true">
                    <span>{{ $incidentStatus }}</span>
                </button>
            @else
                <button type="button" class="map-status-pill active" data-map-filter="all" aria-pressed="true">
                    <span>All</span>
                </button>
                <button type="button" class="map-status-pill" data-map-filter="Reported" aria-pressed="false">
                    <span class="status-dot reported"></span>
                    <span>Reported</span>
                </button>
                <button type="button" class="map-status-pill" data-map-filter="Received" aria-pressed="false">
                    <span class="status-dot received"></span>
                    <span>Received</span>
                </button>
                <button type="button" class="map-status-pill" data-map-filter="Dispatched" aria-pressed="false">
                    <span class="status-dot dispatched"></span>
                    <span>Dispatched</span>
                </button>
                <button type="button" class="map-status-pill" data-map-filter="Completed" aria-pressed="false">
                    <span class="status-dot completed"></span>
                    <span>Completed</span>
                </button>
            @endif
        </div>
        @if ($showCategoryFilter)
            <label class="map-category-filter" for="map-category-filter-trigger">
                <span>Category</span>
                <x-dropdown
                    id="map-category-filter"
                    name="map_category"
                    :options="$categoryOptions"
                    placeholder="All categories"
                />
            </label>
        @endif
    </div>

    <div id="{{ $mapId }}" class="resqlink-map" aria-label="Interactive Cebu City incident map"></div>
    <p class="map-message" data-map-message role="status" hidden></p>
    @if ($showIncidentOverview)
        <dialog class="map-incident-overview" data-map-incident-overview aria-labelledby="map-incident-overview-title">
            <header class="map-overview-header">
                <div>
                    <p class="map-overview-eyebrow">Incident overview</p>
                    <h2 id="map-incident-overview-title" data-overview-field="reference">Incident</h2>
                </div>
                <button type="button" class="map-overview-close" data-overview-close>Close</button>
            </header>
            <dl class="map-overview-grid">
                <div><dt>Status</dt><dd data-overview-field="status">Not provided</dd></div>
                <div><dt>Category</dt><dd data-overview-field="category">Not provided</dd></div>
                <div><dt>Reported by</dt><dd data-overview-field="reporter">Not provided</dd></div>
                <div><dt>Reported at</dt><dd data-overview-field="reportedAt">Not provided</dd></div>
                <div><dt>Severity</dt><dd data-overview-field="severity">Not provided</dd></div>
                <div><dt>Affected persons</dt><dd data-overview-field="affectedPopulation">Not provided</dd></div>
                <div><dt>Barangay</dt><dd data-overview-field="barangay">Not provided</dd></div>
                <div><dt>Nearest landmark</dt><dd data-overview-field="nearestLandmark">Not provided</dd></div>
                <div><dt>Incident location</dt><dd data-overview-field="coordinates">Not provided</dd></div>
                <div><dt>Impact radius</dt><dd data-overview-field="impactRadius">Not provided</dd></div>
                <div class="map-overview-notes"><dt>Notes</dt><dd data-overview-field="notes">No notes provided</dd></div>
            </dl>
            <footer class="map-overview-actions">
                <a class="button secondary dispatcher-view-button" data-overview-detail href="#">View full incident</a>
            </footer>
        </dialog>
    @endif
</div>

@once
    @push('styles')
        <link rel="stylesheet" href="{{ asset('css/dispatcher-map-overview.css') }}?v=20261202">
        <script>
            window.RESQLINK_LOCAL_MAP_STYLE_URL = @json(config('local_map.style_url'));
            window.RESQLINK_LOCAL_MAP_ATTRIBUTION = @json(config('local_map.attribution'));
        </script>
    @endpush
    @push('scripts')
        @vite('resources/js/dispatcher-map.js')
    @endpush
@endonce
