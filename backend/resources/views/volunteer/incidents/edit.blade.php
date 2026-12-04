@extends('layouts.dashboard', ['title' => 'Edit Incident | ResQLink'])

@push('styles')
    @vite('resources/css/volunteer-report.css')
    <style>.volunteer-map { background: #fff !important; background-image: none !important; } .volunteer-hover-popup .maplibregl-popup-content { padding: 5px 7px; font-size: 10px; line-height: 1.25; } .volunteer-hover-popup .maplibregl-popup-tip { display: none; }</style>
    <script>window.RESQLINK_LOCAL_MAP_STYLE_URL = @json(config('local_map.style_url')); window.RESQLINK_LOCAL_MAP_ATTRIBUTION = @json(config('local_map.attribution'));</script>
@endpush

@push('scripts')
    @vite('resources/js/volunteer-report.js')
@endpush

@section('content')
    <div class="header-row"><div><h1>Edit Incident</h1><p>INC-{{ str_pad((string) $incident->id, 4, '0', STR_PAD_LEFT) }} · {{ $incident->category }} emergency reported {{ ($incident->reported_at ?? $incident->created_at)->timezone('Asia/Manila')->format('M d, Y, h:i A') }}</p></div><a class="button secondary" href="{{ route('volunteer.incidents.show', $incident) }}">Back to report</a></div>
    <div class="volunteer-report-grid">
        <form class="card volunteer-form-card" method="POST" action="{{ route('volunteer.incidents.update', $incident) }}" enctype="multipart/form-data" novalidate>
            @csrf
            @method('PATCH')
            <div class="volunteer-section-head">Incident details</div>
            <div class="volunteer-field-row">
                <x-volunteer-field label="Category" name="category" type="select" :options="['Flood', 'Earthquake', 'Landslide', 'Fire']" required disabled :value="$incident->category" />
                <div class="volunteer-field">
                    <label for="barangay-dropdown-trigger">Barangay</label>
                    <x-dropdown
                        id="barangay-dropdown"
                        name="barangay"
                        :options="[]"
                        :value="old('barangay', $incident->barangay)"
                        placeholder="Search a barangay"
                        searchable
                        required
                    />
                    @error('barangay')<small>{{ $message }}</small>@enderror
                </div>
            </div>
            <div class="volunteer-field-row">
                <div class="volunteer-field">
                    <label for="nearest_landmark">Nearest landmark</label>
                    <input id="nearest_landmark" name="nearest_landmark" list="landmark-options" value="{{ old('nearest_landmark', $incident->nearest_landmark) }}" placeholder="Enter a landmark or select one after pinning" autocomplete="off" required data-landmark-field data-sync>
                    <datalist id="landmark-options"></datalist>
                    @error('nearest_landmark')<small>{{ $message }}</small>@enderror
                </div>
                <div class="volunteer-field">
                    <label for="affected_population">Affected persons</label>
                    <input id="affected_population" name="affected_population" type="number" min="0" placeholder="Estimated count" required value="{{ old('affected_population', $incident->affected_population) }}">
                </div>
            </div>
            <div class="volunteer-section-head volunteer-section-head-spaced">Location & severity <span>Set on map or enter manually</span></div>
            <div class="volunteer-field-row"><div class="volunteer-field"><label for="latitude">Latitude</label><input id="latitude" name="latitude" type="number" step="any" min="-90" max="90" required readonly value="{{ old('latitude', $incident->latitude) }}" data-location></div><div class="volunteer-field"><label for="longitude">Longitude</label><input id="longitude" name="longitude" type="number" step="any" min="-180" max="180" required readonly value="{{ old('longitude', $incident->longitude) }}" data-location></div></div>
            <x-volunteer-field label="Impact radius (metres)" name="impact_radius" type="number" step="any" min="0.01" :value="max(300, old('impact_radius', $incident->impact_radius))" required placeholder="Enter radius or use map slider" />
            <p class="volunteer-synced-note">ⓘ Latitude, longitude, and nearest landmark auto-update when you place a pin on the map. You can also type a landmark manually.</p>
            {{-- Same spot as on Submit Incident. Existing attachments are read-only; the camera photo can be added only when the report has no attachments yet. --}}
            @if ($incident->photos->isNotEmpty())
                @include('volunteer.incidents.partials.photo-existing', ['photos' => $incident->photos])
            @else
                @include('volunteer.incidents.partials.photo-field')
            @endif
            {{-- With no attachments yet, shown once a photo is taken or chosen, as on Submit Incident. --}}
            <div class="volunteer-field" @if ($incident->photos->isEmpty()) data-additional-media @unless ($errors->has('media') || $errors->has('media.*')) hidden @endunless @endif>
                <label for="media">Additional photos or videos <span class="volunteer-photo-optional">(Optional)</span></label>
                <input id="media" type="file" name="media[]" accept="image/jpeg,image/png,image/webp,video/mp4,video/webm,video/quicktime" multiple>
                <small class="volunteer-photo-hint">Upload up to 5 additional photos (JPG, PNG, WEBP) or videos (MP4, MOV, WEBM), max 25 MB each. Existing attachments ({{ $incident->photos->count() }}) are kept.</small>
                @error('media')<small>{{ $message }}</small>@enderror
                @error('media.*')<small>{{ $message }}</small>@enderror
            </div>
            <x-volunteer-field label="Notes" name="notes" type="textarea" placeholder="Describe the situation and anything dispatchers should know before they respond" :value="old('notes', $incident->notes)" required />
            <div class="volunteer-form-footer"><button class="button" type="submit" data-submit-incident>Update Incident Report</button></div>
        </form>
        <section class="card volunteer-map-card"><div class="volunteer-map-head"><h2>Mark the incident</h2><span>Tap to place a pin, drag the slider to set radius</span></div><div class="volunteer-map-wrap" data-volunteer-map><div class="volunteer-map-search"><input type="search" placeholder="Search a barangay" data-barangay-search aria-label="Search a local barangay"></div><div class="volunteer-map" data-map-canvas aria-label="Offline Cebu City barangay map"></div><div class="volunteer-no-pin" data-no-pin>⌖<span>Tap anywhere on the map to place the incident location</span></div><div class="volunteer-map-controls"><div><strong>Impact radius</strong><span><b data-radius-value>300</b> m</span></div><input type="range" min="100" max="3000" step="50" value="300" data-radius-slider><small>Local map data • no external tiles required</small></div></div></section>
    </div>
@endsection