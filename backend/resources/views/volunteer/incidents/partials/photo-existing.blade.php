{{--
    Read-only view of the photos and videos already attached to the incident,
    shown on Edit Incident in the same spot and style as the photo field on
    Submit Incident. They cannot be replaced or removed here. Clicking a photo
    opens it full size; videos play inline. Also used on the report details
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
    <div class="volunteer-attachment-grid">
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
                </figcaption>
            </figure>
        @endforeach
    </div>
    @if ($hint)
        <small class="volunteer-photo-hint">{{ $hint }}</small>
    @endif
</div>
