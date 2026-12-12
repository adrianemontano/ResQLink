@extends('layouts.dashboard', ['title' => 'Create User | ResQLink'])

@php
    $volunteerRoleId = $roles->firstWhere('name', 'volunteer')?->id;
    $showVolunteerDocuments = $volunteerRoleId !== null
        && (string) old('role_id', $roles->first()?->id) === (string) $volunteerRoleId;
@endphp

@section('content')
    <div class="header-row">
        <div>
            <h1>Create User</h1>
            <p>Create administrator, dispatcher, or Barangay Responder accounts. Public registration is disabled.</p>
        </div>
        <a class="button secondary dispatcher-view-button" href="{{ route('admin.users.index') }}">Back to Users</a>
    </div>

    <form class="admin-user-create-form" method="POST" action="{{ route('admin.users.store') }}" enctype="multipart/form-data" novalidate data-admin-user-create data-volunteer-role-id="{{ $volunteerRoleId }}">
        @csrf
        <div class="profile-shell-grid">
            <section class="profile-form-card">
                @include('admin.users.partials.form', ['managedUser' => null])

                <div class="profile-form-footer">
                    <a class="button rq-btn-cancel" href="{{ route('admin.users.index') }}">
                        <x-field-icon name="x" />
                        <span>Cancel</span>
                    </a>
                    <button class="button rq-btn-maroon" type="submit">
                        <x-field-icon name="save" />
                        <span>Create User</span>
                    </button>
                </div>
            </section>

            <aside class="profile-side-stack">
                <section class="profile-form-card">
                    <h2 class="profile-card-title">Initial Password</h2>
                    <div class="rq-fields-stack">
                        <x-password-field
                            id="password"
                            name="password"
                            label="Temporary Password"
                            placeholder="Enter temporary password"
                        />
                        <x-password-field
                            id="password_confirmation"
                            name="password_confirmation"
                            label="Confirm New Password"
                            placeholder="Confirm new password"
                        />
                        <div class="rq-info-notice">
                            <x-field-icon name="info" />
                            <span>The temporary password will be used for initial login and should be changed afterward.</span>
                        </div>
                    </div>
                </section>

                <section class="card admin-user-create-documents" data-volunteer-document-fields>
                    <h2>Upload Documents</h2>
                    <p data-volunteer-documents-hint @if ($showVolunteerDocuments) hidden @endif>Select the Barangay Responder role above to enable document uploads.</p>
                    <p data-volunteer-documents-description @if (!$showVolunteerDocuments) hidden @endif>Attach any available required volunteer documents here. Each upload will be marked pending review.</p>
                    @error('documents')
                        <div class="error-text" role="alert">{{ $message }}</div>
                    @enderror

                    <div class="admin-user-create-document-grid" data-volunteer-document-grid @if (!$showVolunteerDocuments) hidden @endif>
                        @foreach (\App\Models\VolunteerDocument::TYPES as $documentType => $documentLabel)
                            <div class="field">
                                <label class="admin-document-dropzone" for="document-{{ $documentType }}" data-document-dropzone>
                                    <input
                                        id="document-{{ $documentType }}"
                                        class="admin-document-file-input"
                                        type="file"
                                        name="documents[{{ $documentType }}]"
                                        accept=".pdf,.jpg,.jpeg,.png"
                                        aria-describedby="document-file-help-{{ $documentType }} document-file-name-{{ $documentType }}"
                                        data-document-file
                                        @disabled(!$showVolunteerDocuments)
                                    >
                                    <span class="admin-document-dropzone-title">{{ $documentLabel }}</span>
                                    <span>Drop this document here or browse your device</span>
                                    <span id="document-file-name-{{ $documentType }}" class="admin-document-file-name" aria-live="polite" data-document-file-name>No file selected</span>
                                </label>
                                <small id="document-file-help-{{ $documentType }}">PDF, JPG, or PNG · up to 5 MB</small>
                                @error('documents.'.$documentType)
                                    <div class="error-text">{{ $message }}</div>
                                @enderror
                            </div>
                        @endforeach
                    </div>
                </section>
            </aside>
        </div>
    </form>
@endsection

@push('scripts')
    <script src="{{ asset('js/admin-create-user-documents.js') }}?v=20261202-user-document-upload" defer></script>
    <script src="{{ asset('js/admin-document-upload.js') }}?v=20261202-user-document-upload" defer></script>
    <script src="{{ asset('js/user-profile-picture.js') }}" defer></script>
@endpush
