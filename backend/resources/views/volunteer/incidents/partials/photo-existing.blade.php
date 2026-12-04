{{--
    Read-only view of the photos and videos already attached to the incident,
    shown on Edit Incident in the same spot and style as the photo field on
    Submit Incident. They cannot be replaced or removed here. Clicking a photo
    opens it full size; videos play inline.
--}}
@php
    $reference = 'INC-'.str_pad((string) $incident->id, 4, '0', STR_PAD_LEFT);
@endphp
<div class="volunteer-field volunteer-photo-field">
    <span class="volunteer-photo-label">{{ $photos->count() === 1 ? 'Attachment' : 'Attachments' }} sent with this report</span>
    @foreach ($photos as $photo)
        @php
            $photoUrl = route('volunteer.incidents.photo.show', [$incident, $photo]);
            $isVideo = ($photo->media_type ?? '') === 'video' || str_starts_with((string) $photo->mime_type, 'video/');
        @endphp
        <figure class="volunteer-photo-preview">
            @if ($isVideo)
                <video controls preload="metadata">
                    <source src="{{ $photoUrl }}" type="{{ $photo->mime_type }}">
                </video>
            @else
                <a href="{{ $photoUrl }}" target="_blank" rel="noopener" aria-label="Open the incident photo full size">
                    <img src="{{ $photoUrl }}" alt="Photo of incident {{ $reference }}">
                </a>
            @endif
            <figcaption>
                <span>{{ $photo->original_name ?? ($isVideo ? 'incident-video' : 'incident-photo.jpg') }} · {{ round(($photo->size ?? 0) / 1024, 1) }} KB</span>
                <span class="volunteer-photo-preview-actions">
                    <a href="{{ route('volunteer.incidents.photo.download', [$incident, $photo]) }}" class="button secondary">Download</a>
                </span>
            </figcaption>
        </figure>
    @endforeach
    <small class="volunteer-photo-hint">These were sent with your report and cannot be changed. You can add more below.</small>
</div>
