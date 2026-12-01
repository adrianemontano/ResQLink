<div class="volunteer-field">
    <label for="media">{{ $label }} <span style="font-weight: 400; color: var(--text-muted);">(Optional)</span></label>
    <input
        id="media"
        type="file"
        name="media[]"
        accept="image/jpeg,image/png,image/webp,video/mp4,video/webm,video/quicktime"
        multiple
        data-incident-media
        aria-describedby="media-hint media-validation"
    >
    <small id="media-hint" style="color: var(--text-muted);">{{ $hint }}</small>
    <p class="volunteer-media-validation" data-media-validation role="alert" hidden></p>
    <button class="button secondary dispatcher-view-button volunteer-media-clear" type="button" data-clear-media hidden>
        Clear selected attachments
    </button>
    @error('media')<small role="alert">{{ $message }}</small>@enderror
    @error('media.*')<small role="alert">{{ $message }}</small>@enderror
</div>
