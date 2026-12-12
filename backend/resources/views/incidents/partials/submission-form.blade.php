<div class="volunteer-report-grid">
    <form class="card volunteer-form-card" method="POST" action="{{ $actionUrl }}" enctype="multipart/form-data" novalidate>
        @csrf
        <div class="volunteer-section-head">Incident details</div>
        <div class="volunteer-field-row">
            <x-volunteer-field label="Category" name="category" type="select" :options="['Flood', 'Earthquake', 'Landslide', 'Fire']" required />
            <div class="volunteer-field">
                <label for="barangay-dropdown-trigger">Barangay <span class="required-asterisk" aria-hidden="true">*</span></label>
                <x-dropdown
                    id="barangay-dropdown"
                    name="barangay"
                    :options="[]"
                    :value="old('barangay', '')"
                    placeholder="Search a barangay"
                    searchable
                    required
                />
                @error('barangay')<small>{{ $message }}</small>@enderror
            </div>
        </div>
        <div class="volunteer-field-row">
            <div class="volunteer-field">
                <label for="nearest_landmark">Nearest landmark <span class="required-asterisk" aria-hidden="true">*</span></label>
                <input id="nearest_landmark" name="nearest_landmark" list="landmark-options" value="{{ old('nearest_landmark') }}" placeholder="Enter a landmark or select one after pinning" autocomplete="off" required data-landmark-field>
                <datalist id="landmark-options"></datalist>
                @error('nearest_landmark')<small>{{ $message }}</small>@enderror
            </div>
            <x-volunteer-field label="Affected persons" name="affected_population" type="number" min="0" placeholder="Estimated count" required />
        </div>
        <div class="volunteer-section-head volunteer-section-head-spaced">Location &amp; severity <span>Set on map or enter manually</span></div>
        <div class="volunteer-field-row">
            <x-volunteer-field label="Latitude" name="latitude" type="number" step="any" min="-90" max="90" required placeholder="e.g. 10.3157" />
            <x-volunteer-field label="Longitude" name="longitude" type="number" step="any" min="-180" max="180" required placeholder="e.g. 123.8854" />
        </div>
        <x-volunteer-field label="Impact radius (metres)" name="impact_radius" type="number" step="any" min="0.01" :value="300" required placeholder="Enter radius or use map slider" />
        <p class="volunteer-synced-note">ⓘ Place a pin and adjust the map slider to fill these fields, or enter the location and radius manually.</p>
        @include('volunteer.incidents.partials.photo-field')
        {{-- Hidden until the first photo or video is added above (volunteer-incident-photo.js); shown straight away when it has an error. --}}
        <div class="volunteer-field" data-additional-media @if ($errors->has('media') || $errors->has('media.*')) data-has-errors @else hidden @endif>
            @include('volunteer.incidents.partials.media-field', [
                'hint' => 'Upload up to 5 additional photos (JPG, PNG, WEBP) or videos (MP4, MOV, WEBM). Photos up to 25 MB; videos 3 seconds or longer, up to 15 MB; at most 2 videos per report.',
            ])
        </div>
        <x-volunteer-field label="Notes" name="notes" type="textarea" :placeholder="$notesPlaceholder ?? 'Anything dispatchers should know before they respond'" required />
        <div class="volunteer-form-footer">
            <button class="button" type="submit" data-submit-incident>{{ $submitLabel }}</button>
        </div>
    </form>
    <section class="card volunteer-map-card">
        <div class="volunteer-map-head">
            <h2>Mark the incident</h2>
            <span>Tap to place a pin, drag the slider to set radius</span>
        </div>
        <div class="volunteer-map-wrap" data-volunteer-map>
            <div class="volunteer-map-search">
                <input type="search" placeholder="Search a barangay" data-barangay-search aria-label="Search a local barangay">
            </div>
            <div class="volunteer-map" data-map-canvas aria-label="Offline Cebu City barangay map"></div>
            <div class="volunteer-no-pin" data-no-pin>⌖<span>Tap anywhere on the map to place the incident location</span></div>
            <div class="volunteer-map-controls">
                <div><strong>Impact radius</strong><span><b data-radius-value>300</b> m</span></div>
                <input type="range" min="100" max="3000" step="50" value="300" data-radius-slider>
                <small>Local map data • no external tiles required</small>
            </div>
        </div>
    </section>
</div>
