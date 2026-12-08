@php
    $roleLabel = match ($user->role?->name) {
        'admin' => 'Admin',
        'dispatcher' => 'Dispatcher',
        'volunteer' => 'Barangay Responder',
        default => ucfirst((string) $user->role?->name),
    };
    $editUrl = route($routePrefix.'.account.edit', ['edit' => 1]);
@endphp

<div class="rq-avatar-banner">
    <div class="rq-avatar-banner-main">
        <div class="rq-avatar-stage">
            <x-user-avatar :user="$user" class="rq-avatar-ring" />
            <a
                href="{{ $editUrl }}"
                class="rq-avatar-camera-badge"
                aria-label="Edit profile picture"
                title="Edit profile picture"
            >
                <x-field-icon name="camera" />
            </a>
        </div>

        <div class="rq-profile-identity">
            <h2>{{ $user->name }}</h2>
            <span class="rq-profile-submeta">{{ '@'.$user->username }} &bull; {{ $user->email }}</span>
            <div class="rq-profile-badges">
                <span class="badge role-badge">{{ $roleLabel }}</span>
                <span class="badge {{ $user->is_active ? 'active' : 'inactive' }}">
                    {{ $user->is_active ? 'Active' : 'Inactive' }}
                </span>
            </div>
        </div>
    </div>

    <a class="button rq-btn-maroon" href="{{ $editUrl }}">
        <x-field-icon name="edit" />
        <span>Edit Profile</span>
    </a>
</div>

<div class="rq-fields-stack">
    <div class="rq-fields-two-col">
        <div class="rq-field">
            <span class="rq-field-label">First Name</span>
            <div class="rq-input-box is-readonly">
                <span class="rq-input-icon"><x-field-icon name="user" /></span>
                <span class="rq-readonly-value {{ $user->first_name ? '' : 'is-muted' }}">{{ $user->first_name ?: 'Not provided' }}</span>
            </div>
        </div>

        <div class="rq-field">
            <span class="rq-field-label">Last Name</span>
            <div class="rq-input-box is-readonly">
                <span class="rq-input-icon"><x-field-icon name="user" /></span>
                <span class="rq-readonly-value {{ $user->last_name ? '' : 'is-muted' }}">{{ $user->last_name ?: 'Not provided' }}</span>
            </div>
        </div>
    </div>

    <div class="rq-fields-two-col">
        <div class="rq-field">
            <span class="rq-field-label">Middle Name</span>
            <div class="rq-input-box is-readonly">
                <span class="rq-input-icon"><x-field-icon name="user" /></span>
                <span class="rq-readonly-value {{ $user->middle_name ? '' : 'is-muted' }}">{{ $user->middle_name ?: 'Not provided' }}</span>
            </div>
        </div>

        <div class="rq-field">
            <span class="rq-field-label">Suffix</span>
            <div class="rq-input-box is-readonly">
                <span class="rq-input-icon"><x-field-icon name="badge" /></span>
                <span class="rq-readonly-value {{ $user->suffix ? '' : 'is-muted' }}">{{ $user->suffix ?: 'Not provided' }}</span>
            </div>
        </div>
    </div>

    <div class="rq-field">
        <span class="rq-field-label">Username</span>
        <div class="rq-input-box is-readonly">
            <span class="rq-input-icon"><x-field-icon name="at" /></span>
            <span class="rq-readonly-value">{{ $user->username }}</span>
        </div>
    </div>

    <div class="rq-field">
        <span class="rq-field-label">Email</span>
        <div class="rq-input-box is-readonly">
            <span class="rq-input-icon"><x-field-icon name="mail" /></span>
            <span class="rq-readonly-value">{{ $user->email }}</span>
        </div>
    </div>

    <div class="rq-field">
        <span class="rq-field-label">Contact Number</span>
        <div class="rq-input-box is-readonly">
            <x-phone-prefix />
            <span class="rq-readonly-value {{ $user->contact_number ? '' : 'is-muted' }}">{{ $user->contact_number ?: 'Not provided' }}</span>
        </div>
    </div>

    <div class="rq-fields-two-col">
        <div class="rq-field">
            <span class="rq-field-label">Account Role</span>
            <div class="rq-input-box is-readonly">
                <span class="rq-input-icon"><x-field-icon name="users" /></span>
                <span class="rq-readonly-value">{{ $roleLabel }}</span>
            </div>
        </div>

        <div class="rq-field">
            <span class="rq-field-label">Account Status</span>
            <div class="rq-input-box is-readonly">
                <span class="rq-input-icon"><x-field-icon name="shield" /></span>
                <span class="badge {{ $user->is_active ? 'active' : 'inactive' }}">
                    {{ $user->is_active ? 'Active' : 'Inactive' }}
                </span>
            </div>
        </div>
    </div>

    @if ($user->volunteerProfile)
        <div class="rq-fields-two-col">
            <div class="rq-field">
                <span class="rq-field-label">Barangay</span>
                <div class="rq-input-box is-readonly">
                    <span class="rq-input-icon"><x-field-icon name="pin" /></span>
                    <span class="rq-readonly-value {{ $user->volunteerProfile->barangay ? '' : 'is-muted' }}">{{ $user->volunteerProfile->barangay ?: 'Not provided' }}</span>
                </div>
            </div>

            <div class="rq-field">
                <span class="rq-field-label">Verification Status</span>
                <div class="rq-input-box is-readonly">
                    <span class="rq-input-icon"><x-field-icon name="shield" /></span>
                    <span class="badge {{ $user->volunteerProfile->verification_status === 'verified' ? 'active' : 'role-badge' }}">
                        {{ ucfirst($user->volunteerProfile->verification_status) }}
                    </span>
                </div>
            </div>
        </div>
    @endif
</div>
