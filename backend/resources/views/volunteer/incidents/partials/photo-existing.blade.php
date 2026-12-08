{{--
    Read-only view of the photos and videos already attached to the incident,
    shown on Edit Incident in the same spot and style as the photo field on
    Submit Incident. They cannot be replaced or removed here. Clicking a tile
    opens it in a viewer modal (resources/js/volunteer-media-viewer.js): photos
    full size, videos with player controls. Also used on the report details
    page, which passes its own `label` and `hint` (an empty string hides either).
--}}
@php
    $reference = 'INC-'.str_pad((string) $incident->id, 4, '0', STR_PAD_LEFT);
    $label ??= ($photos->count() === 1 ? 'Attachment' : 'Attachments').' sent with this report';
    $hint ??= 'These were sent with your report and cannot be changed. You can add more below.';
@endphp
<div class="volunteer-field volunteer-photo-field">
    @if ($label)
        <span class="volunteer-photo-label">{{ $label }}</span>
    @endif
    <div class="volunteer-attachment-grid" data-media-viewer>
        @foreach ($photos as $photo)
            @php
                $photoUrl = route('volunteer.incidents.photo.show', [$incident, $photo]);
                $isVideo = ($photo->media_type ?? '') === 'video' || str_starts_with((string) $photo->mime_type, 'video/');
                $name = $photo->original_name ?? ($isVideo ? 'incident-video' : 'incident-photo.jpg');
            @endphp
            <figure class="volunteer-photo-preview">
                {{-- A link, not a <button>: the site-wide button styles (fixed height, padding, colour) would squash the tile. Without JavaScript it opens the file. --}}
                <a href="{{ $photoUrl }}" class="volunteer-attachment-open" data-media-viewer-item
                    data-src="{{ $photoUrl }}" data-type="{{ $isVideo ? 'video' : 'image' }}"
                    data-mime="{{ $photo->mime_type }}" data-name="{{ $name }}"
                    aria-label="{{ $isVideo ? 'Play' : 'View' }} {{ $name }}">
                    @if ($isVideo)
                        {{-- #t=0.1 makes browsers show the first frame as a thumbnail. --}}
                        <video src="{{ $photoUrl }}#t=0.1" preload="metadata" muted playsinline tabindex="-1" aria-hidden="true"></video>
                        <span class="volunteer-attachment-play" aria-hidden="true">&#9654;</span>
                    @else
                        <img src="{{ $photoUrl }}" alt="Photo of incident {{ $reference }}">
                    @endif
                </a>
                <figcaption>
                    <span>{{ $name }} · {{ round(($photo->size ?? 0) / 1024, 1) }} KB</span>
                </figcaption>
            </figure>
        @endforeach
    </div>
    @if ($hint)
        <small class="volunteer-photo-hint">{{ $hint }}</small>
    @endif
</div>
