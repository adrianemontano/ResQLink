@extends('layouts.dashboard', ['title' => $managedUser->name . ' | User Details'])

@php
    $displayRole = match ($managedUser->role?->name) {
        'admin' => 'Admin',
        'dispatcher' => 'Dispatcher',
        'volunteer' => 'Barangay Responder',
        default => ucfirst((string) $managedUser->role?->name),
    };
    $roleOptions = $roles->mapWithKeys(fn ($role) => [
        $role->id => match ($role->name) {
            'admin' => 'Admin',
            'dispatcher' => 'Dispatcher',
            'volunteer' => 'Barangay Responder',
            default => ucfirst((string) $role->name),
        },
    ])->all();
    $isEditing = $errors->has('name')
        || $errors->has('username')
        || $errors->has('email')
        || $errors->has('role_id')
        || $errors->has('barangay')
        || $errors->has('is_active')
        || $errors->has('account');
@endphp

@section('content')
    <a class="incident-back-link" href="{{ route('admin.users.index') }}">← Back to User Management</a>

    <form id="admin-user-update" method="POST" action="{{ route('admin.users.update', $managedUser) }}" novalidate>
        @csrf
        @method('PUT')
    </form>

    <div class="admin-user-detail-sections" data-admin-user-page data-editing="{{ $isEditing ? 'true' : 'false' }}">
        <div class="header-row admin-user-page-header">
            <div>
                <h1>View/Review</h1>
            </div>
            <button type="button" class="button secondary dispatcher-view-button" data-user-edit-toggle>Edit</button>
        </div>

        <section class="card admin-user-review-card" aria-labelledby="admin-user-review-name">
            <div class="admin-user-review-header">
                <div>
                    <h2 id="admin-user-review-name">{{ $managedUser->name }}</h2>
                    <p>{{ $displayRole }} account details</p>
                </div>
                <span class="badge {{ $managedUser->is_active ? 'active' : 'inactive' }}">
                    {{ $managedUser->is_active ? 'Active' : 'Inactive' }}
                </span>
            </div>

            <h2 class="admin-user-section-title">Personal Information</h2>

            <div class="admin-user-edit-fields">
                <div class="field">
                    <label for="name">Name <span class="required-asterisk" aria-hidden="true">*</span></label>
                    <input id="name" name="name" form="admin-user-update" value="{{ old('name', $managedUser->name) }}" autocomplete="name" required data-user-editable @disabled(!$isEditing)>
                    @error('name')
                        <div class="error-text">{{ $message }}</div>
                    @enderror
                </div>

                <div class="field">
                    <label for="username">Username <span class="required-asterisk" aria-hidden="true">*</span></label>
                    <input id="username" name="username" form="admin-user-update" value="{{ old('username', $managedUser->username) }}" autocomplete="username" required data-user-editable @disabled(!$isEditing)>
                    @error('username')
                        <div class="error-text">{{ $message }}</div>
                    @enderror
                </div>

                <div class="field">
                    <label for="email">Email <span class="required-asterisk" aria-hidden="true">*</span></label>
                    <input id="email" name="email" type="email" form="admin-user-update" value="{{ old('email', $managedUser->email) }}" autocomplete="email" required data-user-editable @disabled(!$isEditing)>
                    @error('email')
                        <div class="error-text">{{ $message }}</div>
                    @enderror
                </div>

                <div class="field">
                    <label for="role_id-dropdown-trigger">Role <span class="required-asterisk" aria-hidden="true">*</span></label>
                    <x-dropdown
                        id="role_id-dropdown"
                        name="role_id"
                        :options="$roleOptions"
                        :value="old('role_id', $managedUser->role_id)"
                        placeholder="Select a role"
                        :disabled="!$isEditing"
                        required
                        form="admin-user-update"
                    />
                    @error('role_id')
                        <div class="error-text">{{ $message }}</div>
                    @enderror
                </div>

                <div class="field">
                    <label for="barangay">Barangay <span class="required-asterisk" aria-hidden="true">*</span></label>
                    <input id="barangay" name="barangay" form="admin-user-update" value="{{ old('barangay', $managedUser->volunteerProfile?->barangay) }}" maxlength="100" data-user-editable @disabled(!$isEditing)>
                    @error('barangay')
                        <div class="error-text">{{ $message }}</div>
                    @enderror
                </div>

                <div class="inline-field">
                    <input id="is_active" name="is_active" type="checkbox" value="1" form="admin-user-update" @checked(old('is_active', $managedUser->is_active)) data-user-editable @disabled(!$isEditing)>
                    <label for="is_active">Active account</label>
                </div>
            </div>
            @error('account')
                <div class="error-text" role="alert">{{ $message }}</div>
            @enderror

            <div class="actions admin-user-edit-actions" data-user-edit-actions @if (!$isEditing) hidden @endif>
                <button type="submit" class="button" form="admin-user-update">Save Changes</button>
                <button type="button" class="button secondary" data-user-edit-cancel>Cancel</button>
            </div>
        </section>

        <section class="card admin-user-account-card">
            <h2>Reset Password</h2>
            <p>Set a new temporary password for this account.</p>
            <form method="POST" action="{{ route('admin.users.password', $managedUser) }}" class="admin-user-password-form" novalidate>
                @csrf
                @method('PATCH')

                <div class="field">
                    <label for="password">Temporary Password <span class="required-asterisk" aria-hidden="true">*</span></label>
                    <input id="password" name="password" type="password" autocomplete="new-password" required>
                    @error('password')
                        <div class="error-text">{{ $message }}</div>
                    @enderror
                </div>

                <div class="field">
                    <label for="password_confirmation">Confirm New Password <span class="required-asterisk" aria-hidden="true">*</span></label>
                    <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required>
                </div>

                <div class="actions">
                    <button type="submit" class="button secondary">Reset Password</button>
                </div>
            </form>
        </section>

        @if ($managedUser->hasRole('volunteer') && $managedUser->volunteerProfile)
            <section class="card admin-user-volunteer-card">
                @include('admin.users.partials.volunteer-documents')
            </section>
            <section class="card admin-user-upload-card">
                @include('admin.users.partials.volunteer-document-upload')
            </section>
        @endif
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('js/admin-user-edit.js') }}?v=20261202-user-document-upload" defer></script>
    <script src="{{ asset('js/admin-document-upload.js') }}?v=20261202-user-document-upload" defer></script>
@endpush
