@props(['user' => null, 'initial' => null])

@php
    $pictureUrl = $user?->profile_picture_path
        ? route('users.avatar', ['user' => $user->getRouteKey(), 'v' => sha1($user->profile_picture_path)])
        : null;
    $fallbackInitial = $initial
        ?: mb_strtoupper(mb_substr((string) old('first_name', $user?->first_name ?? $user?->name ?? ''), 0, 1));
@endphp

<div class="profile-picture-field" data-profile-picture data-profile-picture-dropzone data-has-picture="{{ $pictureUrl ? 'true' : 'false' }}">
    <div class="rq-avatar-banner-main">
        <div class="rq-avatar-stage">
            <div class="rq-avatar-ring" data-profile-picture-preview>
                @if ($pictureUrl)
                    <img src="{{ $pictureUrl }}" alt="" data-profile-picture-image>
                    <span data-profile-picture-fallback hidden>
                        @if ($fallbackInitial !== '')
                            {{ $fallbackInitial }}
                        @else
                            <x-field-icon name="avatar-placeholder" />
                        @endif
                    </span>
                @else
                    <img alt="" data-profile-picture-image hidden>
                    <span data-profile-picture-fallback>
                        @if ($fallbackInitial !== '')
                            {{ $fallbackInitial }}
                        @else
                            <x-field-icon name="avatar-placeholder" />
                        @endif
                    </span>
                @endif
            </div>
            <button
                type="button"
                class="rq-avatar-camera-badge"
                data-choose-profile-picture
                aria-label="Choose profile picture"
                title="Choose profile picture"
            >
                <x-field-icon name="camera" />
            </button>
        </div>

        <div class="rq-picture-meta">
            <p class="rq-picture-title" id="profile-picture-label">Profile Picture</p>
            <p class="rq-picture-sub">Upload a profile picture <span class="optional-label">(Optional)</span></p>
            <div class="rq-picture-buttons">
                <input
                    id="profile_picture"
                    class="profile-picture-input"
                    type="file"
                    name="profile_picture"
                    accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                    data-profile-picture-input
                    data-max-size="20971520"
                    aria-label="Choose a profile picture"
                    aria-labelledby="profile-picture-label"
                    hidden
                >
                <input type="hidden" name="remove_profile_picture" value="{{ old('remove_profile_picture', '0') }}" data-remove-profile-picture>
                <button class="button secondary rq-upload-btn" type="button" data-choose-profile-picture>
                    <x-field-icon name="upload" />
                    <span data-choose-profile-picture-label>{{ $pictureUrl ? 'Change Image' : 'Choose Image' }}</span>
                </button>
                <span class="rq-drop-hint">or drag and drop</span>
                <button class="button secondary rq-remove-btn" type="button" data-remove-profile-picture-button @disabled(! $pictureUrl)>Remove</button>
            </div>
            <small class="rq-picture-support" data-profile-picture-status>{{ $pictureUrl ? 'Current picture • Supports: JPG, JPEG, PNG, WebP • Max size: 20 MB' : 'Supports: JPG, JPEG, PNG, WebP • Max size: 20 MB' }}</small>
            <small class="error-text" data-profile-picture-error role="alert" hidden></small>
        </div>
    </div>
    @error('profile_picture')
        <div class="error-text">{{ $message }}</div>
    @enderror
</div>

