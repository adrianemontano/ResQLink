@extends('layouts.dashboard', ['title' => 'Incident Record | ResQLink'])

@php
    use App\Models\Incident;

    $isArchived = $incident->status === Incident::STATUS_COMPLETED;
    $reporterName = $incident->reporter?->name ?? $incident->volunteer?->name ?? '—';
    $severityLabel = $incident->severity ?? 'Unrated';
    $statusLabel = $incident->status ?? '—';
    $statusClass = 'status-' . strtolower($statusLabel);
    $dispatchedTeam = $incident->dispatchedTeam?->name ?? '—';
    $timezone = config('app.timezone');
    $reportedFormatted = ($incident->reported_at ?? $incident->created_at)?->timezone($timezone)?->format('M d, Y \@ H:i') ?? '—';
    $receivedFormatted = $incident->received_at?->timezone($timezone)?->format('M d, Y \@ H:i') ?? null;
    $dispatchedFormatted = $incident->dispatched_at?->timezone($timezone)?->format('M d, Y \@ H:i') ?? null;
    $completedFormatted = $incident->completed_at?->timezone($timezone)?->format('M d, Y \@ H:i') ?? null;
    $notes = $incident->notes ?? '—';
    $latitude = $incident->latitude ?? '—';
    $longitude = $incident->longitude ?? '—';
    $impactRadius = $incident->impact_radius ?? '—';
    $affectedPopulation = $incident->affected_population ?? $incident->persons_count ?? '—';
@endphp

@push('styles')
    <style>
        .attachments-empty {
            text-align: center;
            padding: 3rem 1rem;
            color: #64748b;
        }
        .attachments-empty i {
            font-size: 3rem;
            margin-bottom: 1rem;
            display: block;
            color: #94a3b8;
        }
        .attachments-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(180px, 1fr));
            gap: 1rem;
            padding: 1rem;
        }
        .attachment-card {
            border: 1px solid #e2e8f0;
            border-radius: 0.5rem;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            background: #ffffff;
        }
        .attachment-preview {
            position: relative;
            height: 200px;
            overflow: hidden;
            background: #f1f5f9;
        }
        .attachment-preview img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }
        .attachment-preview video {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
            background: #000;
        }
        .attachment-file-icon {
            font-size: 3rem;
            text-align: center;
            color: #94a3b8;
            padding: 1.5rem 1rem;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .attachment-body {
            padding: 0.75rem;
            display: flex;
            flex-direction: column;
            gap: 0.25rem;
        }
        .attachment-name {
            font-size: 0.8125rem;
            font-weight: 600;
            color: #1e293b;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .attachment-size {
            font-size: 0.75rem;
            color: #64748b;
        }
        .attachment-actions {
            margin-top: auto;
            padding-top: 0.5rem;
        }
        .attachment-download-btn {
            display: inline-flex;
            align-items: center;
            gap: 0.375rem;
            font-size: 0.75rem;
            color: #2563eb;
            text-decoration: none;
            padding: 0.375rem 0.75rem;
            border: 1px solid #2563eb;
            border-radius: 0.375rem;
            width: fit-content;
        }
        .attachment-download-btn:hover {
            background: #eff6ff;
        }
        /* Lightbox overlay */
        .lightbox {
            position: fixed;
            inset: 0;
            background: rgba(15, 23, 42, 0.92);
            z-index: 10000;
            display: none;
            align-items: center;
            justify-content: center;
            padding: 1rem;
            opacity: 0;
            transition: opacity 0.2s ease;
        }
        .lightbox.open {
            display: flex;
            opacity: 1;
        }
        .lightbox-content {
            position: relative;
            z-index: 2;
            max-width: 92vw;
            max-height: 88vh;
            display: flex;
            flex-direction: column;
            align-items: center;
        }
        .lightbox-content img,
        .lightbox-content video {
            max-width: 100%;
            max-height: 75vh;
            border-radius: 0.5rem;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.4);
        }
        .lightbox-close {
            position: absolute;
            top: 0.75rem;
            right: 0.75rem;
            z-index: 3;
            background: none;
            border: none;
            color: #ffffff;
            font-size: 1.75rem;
            cursor: pointer;
            line-height: 1;
            padding: 0.25rem;
        }
        .lightbox-close:hover {
            opacity: 0.8;
        }
        .lightbox-title {
            position: absolute;
            bottom: 0.75rem;
            left: 50%;
            transform: translateX(-50%);
            z-index: 3;
            color: #ffffff;
            font-size: 0.9375rem;
            background: rgba(15, 23, 42, 0.6);
            padding: 0.5rem 1rem;
            border-radius: 0.375rem;
            backdrop-filter: blur(4px);
            max-width: 80vw;
            text-align: center;
        }
        @media (max-width: 640px) {
            .attachments-grid {
                grid-template-columns: repeat(auto-fill, minmax(140px, 1fr));
            }
        }
    </style>
@endpush

@push('styles')
    <style>
        .incident-header {
            display: flex;
            flex-direction: column;
            gap: var(--space-3);
            margin-bottom: var(--space-6);
        }
        @media (min-width: 761px) {
            .incident-header {
                flex-direction: row;
                align-items: center;
                justify-content: space-between;
            }
        }
        .incident-number {
            color: var(--rosewood);
            font-size: 28px;
            font-weight: 700;
            letter-spacing: -.02em;
            line-height: 1.2;
            margin: 0;
        }
        .incident-subtitle {
            color: var(--text-muted);
            font-size: 14px;
            line-height: 1.5;
            margin: 0;
        }
        .incident-meta {
            display: flex;
            align-items: center;
            gap: var(--space-3);
            flex-wrap: wrap;
        }
        .incident-archived {
            background: var(--surface-alt);
            border: 1px solid var(--border);
            color: var(--rosewood);
            font-size: 11px;
            font-weight: 700;
            padding: 6px 12px;
            border-radius: var(--radius-sm);
            text-transform: uppercase;
            letter-spacing: .04em;
        }
        .incident-active {
            background: var(--green-light);
            border: 1px solid var(--success);
            color: #345333;
            font-size: 11px;
            font-weight: 700;
            padding: 6px 12px;
            border-radius: var(--radius-sm);
            text-transform: uppercase;
            letter-spacing: .04em;
        }
    </style>
@endpush

@push('styles')
    <style>
        .overview-grid {
            display: grid;
            gap: var(--space-4);
            grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
            margin-bottom: var(--space-6);
        }
        .overview-card {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow-sm);
            padding: var(--space-5);
            display: flex;
            flex-direction: column;
        }
        .overview-card h3 {
            color: var(--rosewood);
            font-size: 13px;
            font-weight: 700;
            letter-spacing: .05em;
            margin: 0 0 var(--space-3) 0;
            text-transform: uppercase;
            border-bottom: 1px solid var(--gray-200);
            padding-bottom: var(--space-2);
        }
        .overview-item {
            display: flex;
            align-items: flex-start;
            gap: var(--space-3);
            margin-bottom: var(--space-3);
        }
        .overview-item:last-child { margin-bottom: 0; }
        .overview-icon {
            color: var(--sangria);
            flex: 0 0 20px;
            font-size: 16px;
            line-height: 1;
            margin-top: 2px;
        }
        .overview-text { flex: 1; }
        .overview-label {
            color: var(--text-muted);
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: .03em;
            margin: 0 0 2px 0;
        }
        .overview-value {
            color: var(--text-primary);
            font-size: 14px;
            line-height: 1.4;
            margin: 0;
            word-break: break-word;
        }
        .overview-value.mono {
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
        }
        .overview-value.coord {
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
            font-size: 13px;
        }
        .tag {
            display: inline-block;
            font-size: 11px;
            font-weight: 700;
            padding: 3px 8px;
            border-radius: var(--radius-sm);
            text-transform: uppercase;
            letter-spacing: .04em;
        }
        .tag-severity { background: var(--gray-50); color: var(--rosewood); border: 1px solid var(--border); }
    </style>
@endpush

@push('styles')
    <style>
        .evidence-section { margin-bottom: var(--space-6); }
        .evidence-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: var(--space-4);
        }
        .evidence-title {
            display: flex;
            align-items: center;
            gap: var(--space-2);
            color: var(--rosewood);
            font-size: 16px;
            font-weight: 700;
            letter-spacing: -.01em;
            margin: 0;
        }
        .evidence-title i { color: var(--sangria); }
        .timeline-title {
            color: var(--rosewood);
            font-size: 16px;
            font-weight: 700;
            letter-spacing: -.01em;
            margin: 0 0 var(--space-4) 0;
            display: flex;
            align-items: center;
            gap: var(--space-2);
        }
        .timeline-title i { color: var(--sangria); }
        .timeline-list {
            position: relative;
            padding-left: var(--space-5);
            margin: 0;
            list-style: none;
        }
        .timeline-list::before {
            content: "";
            position: absolute;
            left: 12px;
            top: 0;
            bottom: 0;
            width: 2px;
            background: var(--border);
            border-radius: 1px;
        }
        .timeline-item {
            position: relative;
            margin-bottom: var(--space-5);
            padding-bottom: var(--space-3);
        }
        .timeline-item:last-child { margin-bottom: 0; padding-bottom: 0; }
        .timeline-marker {
            position: absolute;
            left: -27px;
            top: 4px;
            width: 20px;
            height: 20px;
            border-radius: 50%;
            border: 2px solid var(--surface);
            box-shadow: 0 0 0 1px var(--border);
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .timeline-marker::before {
            content: "";
            width: 10px;
            height: 10px;
            border-radius: 50%;
        }
        .timeline-marker.status-reported::before { background: var(--status-reported); }
        .timeline-marker.status-received::before { background: var(--status-received); }
        .timeline-marker.status-dispatched::before { background: var(--status-dispatched); }
        .timeline-marker.status-completed::before { background: var(--status-completed); }
        .timeline-marker.timeline-update::before { background: var(--control-border); }
        .timeline-header {
            display: flex;
            align-items: baseline;
            justify-content: space-between;
            margin-bottom: var(--space-1);
        }
        .timeline-status {
            color: var(--rosewood);
            font-size: 14px;
            font-weight: 700;
        }
        .timeline-status.status-reported { color: var(--status-reported); }
        .timeline-status.status-received { color: var(--status-received); }
        .timeline-status.status-dispatched { color: var(--status-dispatched); }
        .timeline-status.status-completed { color: var(--status-completed); }
        .timeline-time {
            color: var(--text-muted);
            font-size: 12px;
            white-space: nowrap;
        }
        .timeline-actor {
            color: var(--text-muted);
            font-size: 12px;
            margin: 0 0 var(--space-2) 0;
        }
        .timeline-actor strong { color: var(--text-label); font-weight: 600; }
        .timeline-team {
            color: var(--text-muted);
            font-size: 12px;
            margin: 0 0 var(--space-2) 0;
            display: flex;
            align-items: center;
            gap: var(--space-1);
        }
        .timeline-team i { color: var(--sangria); font-size: 13px; }
        .timeline-notes {
            color: var(--text-primary);
            font-size: 13px;
            line-height: 1.5;
            margin: 0;
        }
        .timeline-notes.truncated {
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
        .timeline-toggle {
            color: var(--sangria);
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            margin-top: var(--space-1);
        }
        .timeline-toggle:hover { color: var(--rosewood); text-decoration: underline; }
        .timeline-toggle.hidden { display: none; }
        .timeline-empty {
            text-align: center;
            padding: 2rem 1rem;
            color: var(--text-muted);
        }
        .timeline-empty i {
            font-size: 2.5rem;
            margin-bottom: 1rem;
            display: block;
            color: var(--gray-300);
        }
        @media (max-width: 640px) {
            .incident-number { font-size: 24px; }
        }
    </style>
@endpush

@section('content')
    <div class="incident-header">
        <div>
            <h1 class="incident-number">INC-{{ str_pad($incident->id, 4, '0', STR_PAD_LEFT) }}</h1>
            <p class="incident-subtitle">Read-only administrative incident record. Historical and completed records remain available here.</p>
        </div>
        <div class="incident-meta">
            <span class="badge {{ $statusClass }}">{{ $statusLabel }}</span>
            @if ($isArchived)
                <span class="incident-archived">Archived / Historical</span>
            @else
                <span class="incident-active">Active</span>
            @endif
            <a class="button secondary" href="{{ route('admin.incidents.index') }}">Back to records</a>
        </div>
    </div>

    <section class="card" aria-label="Incident overview">
        <div class="overview-grid">
            <div class="overview-card">
                <h3><i class="fas fa-user me-1"></i> Reported By</h3>
                <div class="overview-item">
                    <i class="fas fa-user overview-icon"></i>
                    <div class="overview-text">
                        <div class="overview-label">Reporter</div>
                        <div class="overview-value">{{ $reporterName }}</div>
                    </div>
                </div>
                <div class="overview-item">
                    <i class="fas fa-tag overview-icon"></i>
                    <div class="overview-text">
                        <div class="overview-label">Category</div>
                        <div class="overview-value">{{ $incident->category ?? '—' }}</div>
                    </div>
                </div>
                <div class="overview-item">
                    <i class="fas fa-exclamation-triangle overview-icon"></i>
                    <div class="overview-text">
                        <div class="overview-label">Severity</div>
                        <span class="tag tag-severity">{{ $severityLabel }}</span>
                    </div>
                </div>
            </div>
            <div class="overview-card">
                <h3><i class="fas fa-map-marker-alt me-1"></i> Location</h3>
                <div class="overview-item">
                    <i class="fas fa-city overview-icon"></i>
                    <div class="overview-text">
                        <div class="overview-label">Barangay</div>
                        <div class="overview-value">{{ $incident->barangay ?? '—' }}</div>
                    </div>
                </div>
                <div class="overview-item">
                    <i class="fas fa-map-marker-alt overview-icon"></i>
                    <div class="overview-text">
                        <div class="overview-label">Landmark</div>
                        <div class="overview-value">{{ $incident->nearest_landmark ?? $incident->landmark ?? '—' }}</div>
                    </div>
                </div>
                <div class="overview-item">
                    <i class="fas fa-globe overview-icon"></i>
                    <div class="overview-text">
                        <div class="overview-label">Coordinates</div>
                        <div class="overview-value coord mono">{{ $latitude }}, {{ $longitude }}</div>
                    </div>
                </div>
            </div>
            <div class="overview-card">
                <h3><i class="fas fa-users me-1"></i> Impact</h3>
                <div class="overview-item">
                    <i class="fas fa-user-group overview-icon"></i>
                    <div class="overview-text">
                        <div class="overview-label">Affected Population</div>
                        <div class="overview-value mono">{{ $affectedPopulation }}</div>
                    </div>
                </div>
                <div class="overview-item">
                    <i class="fas fa-expand-alt overview-icon"></i>
                    <div class="overview-text">
                        <div class="overview-label">Impact Radius</div>
                        <div class="overview-value mono">{{ $impactRadius }} metres</div>
                    </div>
                </div>
            </div>
            <div class="overview-card">
                <h3><i class="fas fa-clock me-1"></i> Timeline Dates</h3>
                <div class="overview-item">
                    <i class="fas fa-hourglass-start overview-icon"></i>
                    <div class="overview-text">
                        <div class="overview-label">Reported</div>
                        <div class="overview-value mono">{{ $reportedFormatted }} {{ $timezone }}</div>
                    </div>
                </div>
                @if ($receivedFormatted)
                <div class="overview-item">
                    <i class="fas fa-hourglass-half overview-icon"></i>
                    <div class="overview-text">
                        <div class="overview-label">Received</div>
                        <div class="overview-value mono">{{ $receivedFormatted }} {{ $timezone }}</div>
                    </div>
                </div>
                @endif
                @if ($dispatchedFormatted)
                <div class="overview-item">
                    <i class="fas fa-hourglass-end overview-icon"></i>
                    <div class="overview-text">
                        <div class="overview-label">Dispatched</div>
                        <div class="overview-value mono">{{ $dispatchedFormatted }} {{ $timezone }}</div>
                    </div>
                </div>
                @endif
                @if ($completedFormatted)
                <div class="overview-item">
                    <i class="fas fa-calendar-check overview-icon"></i>
                    <div class="overview-text">
                        <div class="overview-label">Completed</div>
                        <div class="overview-value mono">{{ $completedFormatted }} {{ $timezone }}</div>
                    </div>
                </div>
                @endif
            </div>
            <div class="overview-card">
                <h3><i class="fas fa-clipboard me-1"></i> Response</h3>
                <div class="overview-item">
                    <i class="fas fa-user-tie overview-icon"></i>
                    <div class="overview-text">
                        <div class="overview-label">Response Team</div>
                        <div class="overview-value">{{ $dispatchedTeam }}</div>
                    </div>
                </div>
                <div class="overview-item">
                    <i class="fas fa-sticky-note overview-icon"></i>
                    <div class="overview-text">
                        <div class="overview-label">Incident Notes</div>
                        <div class="overview-value">{{ $notes }}</div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- =============================
         Incident Evidence and Attachments
    ============================= -->
    <section class="card evidence-section" aria-label="Evidence and attachments">
        <div class="evidence-header">
            <h2 class="evidence-title">
                <i class="fas fa-file-upload"></i> Evidence and Attachments
            </h2>
        </div>
        <div class="card-body p-0">
            @if ($incident->photos->isNotEmpty())
                <div class="attachments-grid">
                    @foreach ($incident->photos as $photo)
                        @php
                            $isImage = str_starts_with($photo->mime_type ?? '', 'image/') || ($photo->media_type ?? 'image') === 'image';
                            $isVideo = str_starts_with($photo->mime_type ?? '', 'video/') || ($photo->media_type ?? '') === 'video';
                            $previewUrl = route('admin.incidents.photo.show', ['incident' => $incident->id, 'photo' => $photo->id]);
                            $downloadUrl = route('admin.incidents.photo.download', ['incident' => $incident->id, 'photo' => $photo->id]);
                            $sizeInBytes = (int) ($photo->size ?? 0);
                            $sizeFormatted = $sizeInBytes >= 1048576
                                ? number_format($sizeInBytes / 1048576, 2) . ' MB'
                                : ($sizeInBytes >= 1024 ? number_format($sizeInBytes / 1024, 2) . ' KB' : $sizeInBytes . ' B');
                            $displayName = $photo->original_name ?? 'Untitled';
                        @endphp
                        <div class="attachment-card">
                            <div class="attachment-preview">
                                @if ($isImage)
                                    <img src="{{ $previewUrl }}"
                                         alt="{{ e($displayName) }}"
                                         data-lightbox-target
                                         data-lightbox-type="image"
                                         data-lightbox-src="{{ $previewUrl }}"
                                         data-lightbox-title="{{ e($displayName) }}"
                                         loading="lazy">
                                @elseif ($isVideo)
                                    <video src="{{ $previewUrl }}"
                                           controls
                                           playsinline
                                           poster=""
                                           style="width: 100%; height: 100%; object-fit: cover; background: #000;">
                                    </video>
                                @else
                                    <i class="fas fa-file attachment-file-icon"></i>
                                @endif
                            </div>
                            <div class="attachment-body">
                                <div class="attachment-name" title="{{ e($displayName) }}">{{ e($displayName) }}</div>
                                <div class="attachment-size">{{ $sizeFormatted }}</div>
                                @if (!$isImage && !$isVideo)
                                    <div class="attachment-actions">
                                        <a href="{{ $downloadUrl }}" class="attachment-download-btn">
                                            <i class="fas fa-download"></i> Download
                                        </a>
                                    </div>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="attachments-empty">
                    <i class="fas fa-inbox"></i>
                    <p>No attachments submitted for this incident.</p>
                </div>
            @endif
        </div>
    </section>

    <!-- =============================
         Incident Activity Timeline
    ============================= -->
    <section class="card timeline-section" aria-label="Incident activity timeline">
        <div class="card-body">
            <h2 class="timeline-title">
                <i class="fas fa-clock"></i> Activity Timeline
            </h2>
            @if ($incident->history->isNotEmpty())
                <ul class="timeline-list">
                    @foreach ($incident->history as $history)
                        @php
                            $historyStatus = $history->status?->name ?? 'Updated';
                            $historyStatusClass = 'status-' . strtolower($historyStatus);
                            $historyMarkerClass = 'timeline-marker ' . $historyStatusClass;
                            if (!in_array($historyStatus, ['Reported', 'Received', 'Dispatched', 'Completed'])) {
                                $historyMarkerClass = 'timeline-marker timeline-update';
                            }
                            $historyTime = $history->changed_at?->timezone($timezone)?->format('M d, Y \@ H:i') ?? '—';
                            $historyDispatcher = $history->dispatcher?->name ?? 'Unknown user';
                            $historyTeam = $history->responseTeam?->name ?? null;
                            $historyNotes = $history->notes ?? null;
                            $notesLong = $historyNotes && strlen($historyNotes) > 150;
                        @endphp
                        <li class="timeline-item">
                            <div class="timeline-marker {{ $historyMarkerClass }}"></div>
                            <div class="timeline-content">
                                <div class="timeline-header">
                                    <span class="timeline-status {{ $historyStatusClass }}">{{ $historyStatus }}</span>
                                    <span class="timeline-time">{{ $historyTime }}</span>
                                </div>
                                <p class="timeline-actor"><strong>{{ $historyDispatcher }}</strong></p>
                                @if ($historyTeam)
                                    <p class="timeline-team"><i class="fas fa-user-tie"></i> Team: {{ $historyTeam }}</p>
                                @endif
                                @if ($historyNotes)
                                    <p class="timeline-notes{{ $notesLong ? ' truncated' : '' }}">{{ $historyNotes }}</p>
                                    @if ($notesLong)
                                        <button class="timeline-toggle" type="button" data-toggle-notes>See more</button>
                                        <button class="timeline-toggle hidden" type="button" data-toggle-notes>See less</button>
                                    @endif
                                @endif
                            </div>
                        </li>
                    @endforeach
                </ul>
            @else
                <div class="timeline-empty">
                    <i class="fas fa-clock"></i>
                    <p>No status history recorded for this incident.</p>
                </div>
            @endif
        </div>
    </section>
    <!-- Lightbox Overlay -->
    <div id="lightbox" class="lightbox" role="dialog" aria-modal="true" aria-label="Media preview">
        <button type="button" id="lightbox-close" class="lightbox-close" aria-label="Close preview">&times;</button>
        <div id="lightbox-content" class="lightbox-content"></div>
        <div id="lightbox-title" class="lightbox-title"></div>
    </div>
</div>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            var lightbox = document.getElementById('lightbox');
            var lightboxContent = document.getElementById('lightbox-content');
            var lightboxClose = document.getElementById('lightbox-close');
            var lightboxTitle = document.getElementById('lightbox-title');

            function openLightbox(src, type, title) {
                lightboxContent.innerHTML = '';
                if (type === 'video') {
                    var video = document.createElement('video');
                    video.controls = true;
                    video.autoplay = true;
                    video.playsInline = true;
                    video.style.maxWidth = '90vw';
                    video.style.maxHeight = '75vh';
                    video.src = src;
                    lightboxContent.appendChild(video);
                } else {
                    var img = document.createElement('img');
                    img.src = src;
                    img.alt = title;
                    img.style.maxWidth = '90vw';
                    img.style.maxHeight = '75vh';
                    lightboxContent.appendChild(img);
                }
                lightboxTitle.textContent = title;
                lightbox.classList.add('open');
                document.body.style.overflow = 'hidden';
            }

            function closeLightbox() {
                lightbox.classList.remove('open');
                lightboxContent.innerHTML = '';
                document.body.style.overflow = '';
            }

            document.querySelectorAll('[data-lightbox-target]').forEach(function (el) {
                el.addEventListener('click', function (e) {
                    e.preventDefault();
                    var src = el.getAttribute('data-lightbox-src');
                    var type = el.getAttribute('data-lightbox-type');
                    var title = el.getAttribute('data-lightbox-title');
                    openLightbox(src, type, title);
                });
            });

            lightboxClose.addEventListener('click', closeLightbox);
            lightbox.addEventListener('click', function (e) {
                if (e.target === lightbox) {
                    closeLightbox();
                }
            });
            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape' && lightbox.classList.contains('open')) {
                    closeLightbox();
                }
            });

            /* ---------- Timeline See more / See less ---------- */
            document.querySelectorAll('[data-toggle-notes]').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    var item = btn.closest('.timeline-item');
                    var notes = item.querySelector('.timeline-notes');
                    var seeMore = item.querySelector('[data-toggle-notes]:not(.hidden)');
                    var seeLess = item.querySelector('.timeline-toggle.hidden');
                    if (!notes) return;
                    notes.classList.toggle('truncated');
                    if (seeMore) seeMore.classList.add('hidden');
                    if (seeLess) seeLess.classList.remove('hidden');
                });
            });
        });
    </script>
@endpush
        