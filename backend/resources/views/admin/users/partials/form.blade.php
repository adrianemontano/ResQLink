@php
    $roleOptions = $roles->mapWithKeys(fn ($role) => [
        $role->id => match ($role->name) {
            'admin' => 'Admin',
            'dispatcher' => 'Dispatcher',
            'volunteer' => 'Barangay Responder',
            default => ucfirst((string) $role->name),
        },
    ])->all();
    $selectedRoleId = old('role_id', $managedUser?->role_id ?? '');
    $pictureInitial = mb_strtoupper(mb_substr((string) old('first_name', $managedUser?->first_name ?? ''), 0, 1));
@endphp

<x-profile-picture-field :user="$managedUser" :initial="$pictureInitial" />

<div class="rq-fields-stack">
    <div class="rq-fields-two-col">
        <div class="rq-field">
            <label for="first_name">First Name <span class="required-asterisk" aria-hidden="true">*</span></label>
            <div class="rq-input-box">
                <span class="rq-input-icon"><x-field-icon name="user" /></span>
                <input id="first_name" name="first_name" value="{{ old('first_name', $managedUser?->first_name) }}" maxlength="75" placeholder="Enter first name" autocomplete="given-name" required @error('first_name') aria-invalid="true" @enderror>
            </div>
            @error('first_name')<div class="error-text">{{ $message }}</div>@enderror
        </div>

        <div class="rq-field">
            <label for="last_name">Last Name <span class="required-asterisk" aria-hidden="true">*</span></label>
            <div class="rq-input-box">
                <span class="rq-input-icon"><x-field-icon name="user" /></span>
                <input id="last_name" name="last_name" value="{{ old('last_name', $managedUser?->last_name) }}" maxlength="75" placeholder="Enter last name" autocomplete="family-name" required @error('last_name') aria-invalid="true" @enderror>
            </div>
            @error('last_name')<div class="error-text">{{ $message }}</div>@enderror
        </div>
    </div>

    <div class="rq-fields-two-col">
        <div class="rq-field">
            <label for="middle_name">Middle Name</label>
            <div class="rq-input-box">
                <span class="rq-input-icon"><x-field-icon name="user" /></span>
                <input id="middle_name" name="middle_name" value="{{ old('middle_name', $managedUser?->middle_name) }}" maxlength="75" placeholder="Enter middle name (optional)" autocomplete="additional-name" @error('middle_name') aria-invalid="true" @enderror>
            </div>
            @error('middle_name')<div class="error-text">{{ $message }}</div>@enderror
        </div>

        <div class="rq-field">
            <label for="suffix">Suffix</label>
            <div class="rq-input-box">
                <span class="rq-input-icon"><x-field-icon name="badge" /></span>
                <input id="suffix" name="suffix" value="{{ old('suffix', $managedUser?->suffix) }}" maxlength="20" placeholder="e.g. Jr., Sr., III (optional)" autocomplete="honorific-suffix" @error('suffix') aria-invalid="true" @enderror>
            </div>
            @error('suffix')<div class="error-text">{{ $message }}</div>@enderror
        </div>
    </div>

    <div class="rq-field">
        <label for="username">Username <span class="required-asterisk" aria-hidden="true">*</span></label>
        <div class="rq-input-box">
            <span class="rq-input-icon"><x-field-icon name="at" /></span>
            <input id="username" name="username" value="{{ old('username', $managedUser?->username) }}" placeholder="Enter username" autocomplete="username" required @error('username') aria-invalid="true" @enderror>
        </div>
        @error('username')<div class="error-text">{{ $message }}</div>@enderror
    </div>

    <div class="rq-field">
        <label for="email">Email <span class="required-asterisk" aria-hidden="true">*</span></label>
        <div class="rq-input-box">
            <span class="rq-input-icon"><x-field-icon name="mail" /></span>
            <input id="email" name="email" type="email" value="{{ old('email', $managedUser?->email) }}" placeholder="Enter email address" autocomplete="email" required @error('email') aria-invalid="true" @enderror>
        </div>
        @error('email')<div class="error-text">{{ $message }}</div>@enderror
    </div>

    <div class="rq-field">
        <label for="contact_number">Contact Number</label>
        <div class="rq-input-box">
            <x-phone-prefix />
            <input id="contact_number" name="contact_number" value="{{ old('contact_number', $managedUser?->contact_number) }}" maxlength="30" placeholder="Enter contact number" autocomplete="tel" @error('contact_number') aria-invalid="true" @enderror>
        </div>
        @error('contact_number')<div class="error-text">{{ $message }}</div>@enderror
    </div>

    <div class="rq-field">
        <label for="role_id-dropdown-trigger">Role <span class="required-asterisk" aria-hidden="true">*</span></label>
        <div class="rq-dropdown-with-icon">
            <span class="rq-dropdown-leading-icon"><x-field-icon name="users" /></span>
            <x-dropdown
                id="role_id-dropdown"
                name="role_id"
                :options="$roleOptions"
                :value="$selectedRoleId"
                placeholder="Select role"
                required
            />
        </div>
        @error('role_id')<div class="error-text">{{ $message }}</div>@enderror
    </div>

    <div class="rq-field">
        <label for="barangay">Barangay <span class="optional-label">(required for Barangay Responders)</span></label>
        <div class="rq-input-box">
            <span class="rq-input-icon"><x-field-icon name="pin" /></span>
            <input id="barangay" name="barangay" value="{{ old('barangay', $managedUser?->volunteerProfile?->barangay) }}" maxlength="100" placeholder="Enter barangay" @error('barangay') aria-invalid="true" @enderror>
        </div>
        @error('barangay')<div class="error-text">{{ $message }}</div>@enderror
    </div>

    <div class="rq-field">
        <span class="rq-field-label">Status</span>
        <div class="rq-switch-row">
            <label class="rq-switch-control" for="is_active">
                <input id="is_active" class="rq-switch-input" name="is_active" type="checkbox" value="1" @checked(old('is_active', $managedUser?->is_active ?? true))>
                <span class="rq-switch-track" aria-hidden="true"><span class="rq-switch-thumb"></span></span>
                <span class="rq-switch-text">Active Account</span>
            </label>
        </div>
    </div>
</div>
