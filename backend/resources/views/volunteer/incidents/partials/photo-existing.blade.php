{{--
    Read-only view of a photo already attached to the incident, shown on Edit
    Incident in the same spot and style as the photo field on Submit Incident.
    It cannot be replaced or removed here. Clicking the photo opens it full size.
--}}
@php
    $photoUrl = route('volunteer.incidents.photo.show', [$incident, $photo]);
    $photoName = $photo->original_name ?? 'incident-photo.jpg';
@endphp
<div class="volunteer-field volunteer-photo-field">
    <span class="volunteer-photo-label">Photo of the incident</span>
    <figure class="volunteer-photo-preview">
        <a href="{{ $photoUrl }}" target="_blank" rel="noopener" aria-label="Open the incident photo full size">
            <img src="{{ $photoUrl }}" alt="Photo of incident INC-{{ str_pad((string) $incident->id, 4, '0', STR_PAD_LEFT) }}">
        </a>
        <figcaption>
            <span>{{ $photoName }} · {{ round(($photo->size ?? 0) / 1024, 1) }} KB</span>
            <span class="volunteer-photo-preview-actions">
                <a href="{{ route('volunteer.incidents.photo.download', [$incident, $photo]) }}" class="button secondary dispatcher-view-button">Download</a>
            </span>
        </figcaption>
    </figure>
    <small class="volunteer-photo-hint">This photo was sent with your report and cannot be changed.</small>
</div>
