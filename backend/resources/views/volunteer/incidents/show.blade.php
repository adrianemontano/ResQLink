@extends('layouts.dashboard', ['title' => 'Incident Report | ResQLink'])

{{--
    Read-only details of one of the volunteer's own reports. Opened from the
    My Reports list; the Edit button leads to the edit form. Times use the same
    format as the Dispatcher pages (Manila time, "M d, Y, h:i A").
--}}
@php
    $reference = 'INC-'.str_pad((string) $incident->id, 4, '0', STR_PAD_LEFT);
    $stamp = fn ($time) => $time?->timezone('Asia/Manila')->format('M d, Y, h:i A');
    $reportedAt = $incident->reported_at ?? $incident->created_at;
    $steps = [
        'Reported' => $reportedAt,
        'Received' => $incident->received_at,
        'Dispatched' => $incident->dispatched_at,
        'Completed' => $incident->completed_at,
    ];
    $currentStep = array_search($incident->status ?: 'Reported', array_keys($steps), true);
    $currentStep = $currentStep === false ? 0 : $currentStep;
@endphp

@push('styles')
    @vite('resources/css/volunteer-report.css')
@endpush

@push('scripts')
    @vite('resources/js/volunteer-media-viewer.js')
@endpush

@section('content')
    <div class="header-row">
        <div>
            <h1>{{ $reference }} · {{ $incident->category ?: 'Incident report' }}</h1>
            <p>Reported {{ $stamp($reportedAt) }}</p>
        </div>
        <div class="volunteer-report-actions">
            <a class="button secondary" href="{{ route('volunteer.incidents.index') }}">Back to reports</a>
            <a class="button" href="{{ route('volunteer.incidents.edit', $incident) }}">Edit report</a>
        </div>
    </div>

    <section class="detail-grid">
        <div class="detail-left">
            <section class="card" aria-labelledby="report-details-title">
                <h2 id="report-details-title" class="card-title">Report details</h2>
                <dl class="detail-list">
                    <dt>Status</dt>
                    <dd><span class="badge status-{{ strtolower($incident->status ?: 'reported') }}">{{ $incident->status ?: 'Reported' }}</span></dd>
                    <dt>Preliminary severity</dt>
                    <dd><span class="badge severity-{{ strtolower($incident->severity ?: 'unrated') }}">{{ $incident->severity ?: 'Unrated' }}</span></dd>
                    <dt>Category</dt><dd>{{ $incident->category ?: 'Not specified' }}</dd>
                    <dt>Barangay</dt><dd>{{ $incident->barangay ?: 'Not specified' }}</dd>
                    <dt>Nearest landmark</dt><dd>{{ $incident->nearest_landmark ?? $incident->landmark ?? 'Not provided' }}</dd>
                    <dt>Affected persons</dt><dd>{{ $incident->affected_population ?? $incident->persons_count ?? 'Not provided' }}</dd>
                    <dt>Coordinates</dt><dd>{{ $incident->latitude }}, {{ $incident->longitude }}</dd>
                    <dt>Impact radius</dt><dd>{{ $incident->impact_radius ? $incident->impact_radius.' metres' : 'Not provided' }}</dd>
                    <dt>Reported at</dt><dd>{{ $stamp($reportedAt) }}</dd>
                </dl>
            </section>

            <section class="card" aria-labelledby="report-notes-title">
                <h2 id="report-notes-title" class="card-title">Notes</h2>
                <p class="volunteer-report-notes">{{ $incident->notes ?: 'No notes were added to this report.' }}</p>
            </section>
        </div>

        <div class="detail-right">
            <section class="card" aria-labelledby="report-progress-title">
                <h2 id="report-progress-title" class="card-title">Progress</h2>
                <ol class="volunteer-report-progress">
                    @foreach ($steps as $label => $time)
                        <li @class(['is-done' => $loop->index <= $currentStep, 'is-current' => $loop->index === $currentStep])>
                            <strong>{{ $label }}</strong>
                            <span>{{ $loop->index <= $currentStep ? ($stamp($time) ?? 'Time not recorded') : 'Pending' }}</span>
                        </li>
                    @endforeach
                </ol>
            </section>

            <section class="card" aria-labelledby="report-media-title">
                <h2 id="report-media-title" class="card-title">Photos and videos</h2>
                @if ($incident->photos->isNotEmpty())
                    @include('volunteer.incidents.partials.photo-existing', ['photos' => $incident->photos, 'label' => '', 'hint' => ''])
                @else
                    <p class="volunteer-report-empty">No photos or videos were attached. You can add them from Edit report.</p>
                @endif
            </section>
        </div>
    </section>
@endsection
