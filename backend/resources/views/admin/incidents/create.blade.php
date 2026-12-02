@extends('layouts.dashboard', ['title' => 'Report Incident | ResQLink'])

@push('styles')
    @vite('resources/css/volunteer-report.css')
    <style>.volunteer-map { background: #fff !important; background-image: none !important; } .volunteer-hover-popup .maplibregl-popup-content { padding: 5px 7px; font-size: 10px; line-height: 1.25; } .volunteer-hover-popup .maplibregl-popup-tip { display: none; }</style>
    <script>window.RESQLINK_LOCAL_MAP_STYLE_URL = @json(config('local_map.style_url')); window.RESQLINK_LOCAL_MAP_ATTRIBUTION = @json(config('local_map.attribution'));</script>
@endpush

@push('scripts')
    @vite('resources/js/volunteer-report.js')
@endpush

@section('content')
    <div class="header-row">
        <div>
            <h1>Report Incident</h1>
            <p>Your admin account will be recorded as the reporter. Dispatchers will review the report.</p>
        </div>
        <a class="button secondary dispatcher-view-button" href="{{ route('admin.incidents.index') }}">Back to Records</a>
    </div>

    @include('incidents.partials.submission-form', [
        'actionUrl' => route('admin.incidents.store'),
        'submitLabel' => 'Save Incident Report',
    ])
@endsection
