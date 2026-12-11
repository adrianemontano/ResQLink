{{--
    "Additional photos or videos" (media[]) on Submit Incident, Edit Incident and
    the shared Admin form. The native file input is visually hidden and opened by
    a styled "Choose files" button, matching the photo field's buttons; the chosen
    file names and a Clear button are shown next to it
    (resources/js/volunteer-media-picker.js).

    Parameters: $hint (string) — help text under the button.
--}}
{{-- Plain heading, not a <label>: a label would make clicking the heading open the file picker. --}}
<span class="volunteer-photo-label" id="media-heading">Additional photos or videos <span class="volunteer-photo-optional">(Optional)</span></span>
<div class="volunteer-media-picker" data-media-picker>
    <input id="media" class="volunteer-photo-input" aria-labelledby="media-heading" type="file" name="media[]"
        accept="image/jpeg,image/png,image/webp,video/mp4,video/webm,video/quicktime" multiple data-media-input data-incident-media aria-describedby="media-hint media-validation"
        data-existing-videos="{{ $existingVideos ?? 0 }}" data-existing-bytes="{{ $existingBytes ?? 0 }}">
    <label for="media" class="button secondary volunteer-photo-camera-button">
        <svg viewBox="0 0 24 24" aria-hidden="true">
            <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
            <polyline points="17 8 12 3 7 8"/>
            <line x1="12" y1="3" x2="12" y2="15"/>
        </svg>
        Choose files
    </label>
    <span class="volunteer-media-names" data-media-names aria-live="polite">No files chosen</span>
    <button type="button" class="button secondary" data-media-clear hidden>Clear</button>
</div>
<small class="volunteer-photo-hint" id="media-hint">{{ $hint }}</small>
{{-- Count and size checks before upload (resources/js/volunteer-incident-attachments.js). --}}
<p class="volunteer-media-validation" id="media-validation" data-media-validation role="alert" hidden></p>
@error('media')<small role="alert">{{ $message }}</small>@enderror
@error('media.*')<small role="alert">{{ $message }}</small>@enderror
