@php
    $roleLabel = match ($user->role?->name) {
        'admin' => 'Admin',
        'dispatcher' => 'Dispatcher',
        'volunteer' => 'Barangay Responder',
        default => ucfirst((string) $user->role?->name),
    };
@endphp

<form method="POST" action="{{ route($routePrefix.'.account.update', ['edit' => 1]) }}" enctype="multipart/form-data" novalidate>
    @csrf
    @method('PUT')

    <x-profile-picture-field :user="$user" />

    <div class="rq-fields-stack">
        <div class="rq-fields-two-col">
            <div class="rq-field">
                <label for="account_first_name">First Name <span class="required-asterisk" aria-hidden="true">*</span></label>
                <div class="rq-input-box">
                    <span class="rq-input-icon"><x-field-icon name="user" /></span>
                    <input id="account_first_name" name="first_name" value="{{ old('first_name', $user->first_name) }}" maxlength="75" placeholder="Enter first name" autocomplete="given-name" required @error('first_name') aria-invalid="true" @enderror>
                </div>
                @error('first_name')<div class="error-text">{{ $message }}</div>@enderror
            </div>

            <div class="rq-field">
                <label for="account_last_name">Last Name <span class="required-asterisk" aria-hidden="true">*</span></label>
                <div class="rq-input-box">
                    <span class="rq-input-icon"><x-field-icon name="user" /></span>
                    <input id="account_last_name" name="last_name" value="{{ old('last_name', $user->last_name) }}" maxlength="75" placeholder="Enter last name" autocomplete="family-name" required @error('last_name') aria-invalid="true" @enderror>
                </div>
                @error('last_name')<div class="error-text">{{ $message }}</div>@enderror
            </div>
        </div>

        <div class="rq-fields-two-col">
            <div class="rq-field">
                <label for="account_middle_name">Middle Name</label>
                <div class="rq-input-box">
                    <span class="rq-input-icon"><x-field-icon name="user" /></span>
                    <input id="account_middle_name" name="middle_name" value="{{ old('middle_name', $user->middle_name) }}" maxlength="75" placeholder="Enter middle name (optional)" autocomplete="additional-name" @error('middle_name') aria-invalid="true" @enderror>
                </div>
                @error('middle_name')<div class="error-text">{{ $message }}</div>@enderror
            </div>

            <div class="rq-field">
                <label for="account_suffix">Suffix</label>
                <div class="rq-input-box">
                    <span class="rq-input-icon"><x-field-icon name="badge" /></span>
                    <input id="account_suffix" name="suffix" value="{{ old('suffix', $user->suffix) }}" maxlength="20" placeholder="e.g. Jr., Sr., III (optional)" autocomplete="honorific-suffix" @error('suffix') aria-invalid="true" @enderror>
                </div>
                @error('suffix')<div class="error-text">{{ $message }}</div>@enderror
            </div>
        </div>

        <div class="rq-field">
            <label for="account_username">Username <span class="required-asterisk" aria-hidden="true">*</span></label>
            <div class="rq-input-box">
                <span class="rq-input-icon"><x-field-icon name="at" /></span>
                <input id="account_username" name="username" value="{{ old('username', $user->username) }}" placeholder="Enter username" autocomplete="username" required @error('username') aria-invalid="true" @enderror>
            </div>
            @error('username')<div class="error-text">{{ $message }}</div>@enderror
        </div>

        <div class="rq-field">
            <label for="account_email">Email <span class="required-asterisk" aria-hidden="true">*</span></label>
            <div class="rq-input-box">
                <span class="rq-input-icon"><x-field-icon name="mail" /></span>
                <input id="account_email" type="email" name="email" value="{{ old('email', $user->email) }}" placeholder="Enter email address" autocomplete="email" required @error('email') aria-invalid="true" @enderror>
            </div>
            @error('email')<div class="error-text">{{ $message }}</div>@enderror
        </div>

        <div class="rq-field">
            <label for="account_contact_number">Contact Number</label>
            <div class="rq-input-box">
                <x-phone-prefix />
                <input id="account_contact_number" name="contact_number" value="{{ old('contact_number', $user->contact_number) }}" maxlength="30" placeholder="Enter contact number" autocomplete="tel" @error('contact_number') aria-invalid="true" @enderror>
            </div>
            @error('contact_number')<div class="error-text">{{ $message }}</div>@enderror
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

    <div class="profile-form-footer">
        <a class="button rq-btn-cancel" href="{{ route($routePrefix.'.account.edit') }}">
            <x-field-icon name="x" />
            <span>Cancel</span>
        </a>
        <button class="button rq-btn-maroon" type="submit">
            <x-field-icon name="save" />
            <span>Save Profile</span>
        </button>
    </div>
</form>
