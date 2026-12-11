@extends('layouts.dashboard', ['title' => 'Incident Record | ResQLink'])

@php
    use App\Models\Incident;
@endphp

@section('content')
    <div class="header-row">
        <div>
            <h1>Incident INC-{{ str_pad($incident->id, 4, '0', STR_PAD_LEFT) }}</h1>
            <p>Read-only administrative incident record. Historical and completed records remain available here.</p>
        </div>
        <a class="button secondary" href="{{ route('admin.incidents.index') }}">Back to records</a>
    </div>

    <section class="card" aria-label="Incident details">
        <p><strong>Record state:</strong>
            <span class="badge status-{{ strtolower($incident->status ?? 'unknown') }}">
                {{ $incident->status === Incident::STATUS_COMPLETED ? 'Archived / Historical' : 'Active' }}
            </span>
        </p>
        <p><strong>Reporter:</strong> {{ $incident->reporter?->name ?? $incident->volunteer?->name ?? '—' }}</p>
        <p><strong>Category:</strong> {{ $incident->category ?? '—' }}</p>
        <p><strong>Barangay:</strong> {{ $incident->barangay ?? '—' }}</p>
        <p><strong>Nearest landmark:</strong> {{ $incident->nearest_landmark ?? $incident->landmark ?? '—' }}</p>
        <p><strong>Affected persons:</strong> {{ $incident->affected_population ?? $incident->persons_count ?? '—' }}</p>
        <p><strong>Location:</strong> {{ $incident->latitude ?? '—' }}, {{ $incident->longitude ?? '—' }}</p>
        <p><strong>Impact radius:</strong> {{ $incident->impact_radius ?? '—' }} metres</p>
        <p><strong>Preliminary severity:</strong>
            <span class="badge severity-{{ strtolower($incident->severity ?? 'unrated') }}">{{ $incident->severity ?? '—' }}</span>
        </p>
        <p><strong>Current status:</strong>
            <span class="badge status-{{ strtolower($incident->status ?? 'unknown') }}">{{ $incident->status ?? '—' }}</span>
        </p>
        <p><strong>Dispatched team:</strong> {{ $incident->dispatchedTeam?->name ?? '—' }}</p>
        <p><strong>Reported:</strong> {{ ($incident->reported_at ?? $incident->created_at)?->timezone(config('app.timezone'))->format('M d, Y H:i') ?? '—' }} {{ config('app.timezone') }}</p>
        @if ($incident->received_at)
            <p><strong>Received:</strong> {{ $incident->received_at->timezone(config('app.timezone'))->format('M d, Y H:i') }} {{ config('app.timezone') }}</p>
        @endif
        @if ($incident->dispatched_at)
            <p><strong>Dispatched:</strong> {{ $incident->dispatched_at->timezone(config('app.timezone'))->format('M d, Y H:i') }} {{ config('app.timezone') }}</p>
        @endif
        @if ($incident->completed_at)
            <p><strong>Completed:</strong> {{ $incident->completed_at->timezone(config('app.timezone'))->format('M d, Y H:i') }} {{ config('app.timezone') }}</p>
        @endif
        <p><strong>Notes:</strong> {{ $incident->notes ?: '—' }}</p>
    </section>

    <!-- =============================
         Incident Evidence and Attachments
    ============================= -->
    <section class="card mb-4">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h4 class="mb-0"><i class="fas fa-file-upload me-2"></i> Evidence and Attachments</h4>
            @if ($incident->photos->isNotEmpty())
                <a href="#" class="small text-muted text-uppercase">View all {{ $incident->photos->count() }} attachments</a>
            @endif
        </div>
        <div class="card-body p-0">
            @if ($incident->photos->isNotEmpty())
                <div class="row g-3">
                    @foreach ($incident->photos as $photo)
                        <div class="col-md-4 col-sm-6">
                            <div class="card card-photo h-100">
                                <img src="{{ Storage::disk('local')->url($photo->file_path) }}"
                                     alt="{{ $photo->original_name }}"
                                     class="card-img-top"
                                     data-lightbox="incident-{{ $incident->id }}-photos"
                                     data-title="{{ $photo->original_name }}"
                                     style="height: 180px; object-fit: cover;">
                                <div class="card-img-overlay">
                                    <p class="card-text text-center text-muted small">{{ substr($photo->original_name ?? 'photo', 0, 15) }}</p>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="text-center py-4">
                    <i class="fas fa-cloud-download-alt text-muted mb-3" style="font-size: 2rem;"></i>
                    <h5 class="text-muted">No attachments</h5>
                    <p class="text-muted small">No photos or videos were submitted for this incident.</p>
                </div>
            @endif
        </div>
    </section>

    <!-- =============================
         Incident Activity Timeline
    ============================= -->
    <section class="card" aria-label="Incident activity timeline">
        <div class="card-body">
            <h2 class="h5 mb-3"><i class="fas fa-clock me-2"></i>Activity Timeline</h2>
            @forelse ($incident->history as $history)
                <div class="timeline-item">
                    <div class="timeline-marker {{ $history->status?->name === 'Completed' ? 'timeline-completed' : ($history->status?->name === 'Dispatched' ? 'timeline-dispatched' : ($history->status?->name === 'Received' ? 'timeline-received' : 'timeline-update')) }}"></div>
                    <div class="timeline-content">
                        <div class="timeline-header d-flex justify-between align-items-center">
                            <strong>
                                @if ($history->status?->name)
                                    {{ $history->status->name }}
                                @else
                                    Status updated
                                @endif
                            </strong>
                            <small>
                                {{ $history->changed_at?->timezone(config('app.timezone'))->format('M d, Y H:i') }}
                            </small>
                        </div>
                        <p class="text-muted small">
                            {{ $history->dispatcher?->name ?? 'Unknown user' }}
                        </p>
                        @if ($history->responseTeam)
                            <p class="text-muted small">
                                <i class="fas fa-user-tie me-1"></i>
                                Team: {{ $history->responseTeam->name }}
                            </p>
                        @endif
                        @if ($history->notes)
                            <p class="text-muted small">{{ substr($history->notes, 0, 150) }}{{ strlen($history->notes) > 150 ? '...' : '' }}</p>
                        @endif
                    </div>
                </div>
            @empty
                <p class="text-muted">No status history recorded for this incident.</p>
            @endforelse
        </div>
    </section>
</div>
@endsection
        