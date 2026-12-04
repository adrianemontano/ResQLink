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

        <section class="card admin-user-create-card">
            <h2>Personal Information</h2>
            <div class="admin-user-create-fields">
                @include('admin.users.partials.form', ['managedUser' => null])

                <div class="field">
                    <label for="password">Temporary Password <span class="required-asterisk" aria-hidden="true">*</span></label>
                    <input id="password" name="password" type="password" autocomplete="new-password" required>
                    @error('password')
                        <div class="error-text">{{ $message }}</div>
                    @enderror
                </div>

                <div class="field">
                    <label for="password_confirmation">Confirm Temporary Password <span class="required-asterisk" aria-hidden="true">*</span></label>
                    <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required>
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

        <div class="actions admin-user-create-actions">
            <button type="submit" class="button">Create Account</button>
        </div>
    </form>
@endsection

@push('scripts')
    <script src="{{ asset('js/admin-create-user-documents.js') }}?v=20261202-user-document-upload" defer></script>
    <script src="{{ asset('js/admin-document-upload.js') }}?v=20261202-user-document-upload" defer></script>
@endpush
