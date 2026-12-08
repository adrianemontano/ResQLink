@extends('layouts.dashboard', ['title' => 'Submit Incident | ResQLink'])

@push('styles')
    @vite('resources/css/volunteer-report.css')
    <style>.volunteer-map { background: #fff !important; background-image: none !important; } .volunteer-hover-popup .maplibregl-popup-content { padding: 5px 7px; font-size: 10px; line-height: 1.25; } .volunteer-hover-popup .maplibregl-popup-tip { display: none; }</style>
    <script>window.RESQLINK_LOCAL_MAP_STYLE_URL = @json(config('local_map.style_url')); window.RESQLINK_LOCAL_MAP_ATTRIBUTION = @json(config('local_map.attribution'));</script>
@endpush

@push('scripts')
    @vite('resources/js/volunteer-report.js')
@endpush

@section('content')
    <div class="header-row"><div><h1>Submit Incident</h1><p>Provide accurate details. Dispatchers will review the preliminary assessment.</p></div></div>
    @include('incidents.partials.submission-form', [
        'actionUrl' => route('volunteer.incidents.store'),
        'submitLabel' => 'Submit Incident Report',
        'notesPlaceholder' => 'Describe the situation and anything dispatchers should know before they respond',
    ])
@endsection
