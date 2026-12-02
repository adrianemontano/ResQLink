@php
    $profile = $managedUser->volunteerProfile;
    $documents = $profile->documents->keyBy('document_type');
    $availableDocumentType = collect(\App\Models\VolunteerDocument::TYPES)
        ->keys()
        ->first(fn ($type) => ! $documents->has($type));
    $selectedDocumentType = old('document_type', $availableDocumentType ?? '');
    if (
        ! array_key_exists((string) $selectedDocumentType, \App\Models\VolunteerDocument::TYPES)
        || $documents->has((string) $selectedDocumentType)
    ) {
        $selectedDocumentType = $availableDocumentType ?? '';
    }
@endphp

<h2>Upload Document</h2>
<p>Choose the document type, then drop a file below or browse your device.</p>

<form method="POST" action="{{ route('admin.users.documents.store', $managedUser) }}" enctype="multipart/form-data">
    @csrf
    <div class="admin-document-upload-fields">
        <div class="field">
            <label for="document_type-dropdown-trigger">Document type <span class="required-asterisk" aria-hidden="true">*</span></label>
            <x-dropdown
                id="document_type-dropdown"
                name="document_type"
                :options="\App\Models\VolunteerDocument::TYPES"
                :disabled-options="$documents->keys()->all()"
                :value="$selectedDocumentType"
                placeholder="Select a document type"
                required
            />
            @error('document_type')
                <div class="error-text">{{ $message }}</div>
            @enderror
        </div>

        <div class="field">
            <label class="admin-document-dropzone" for="document" data-document-dropzone>
                <input
                    id="document"
                    class="admin-document-file-input"
                    type="file"
                    name="document"
                    accept=".pdf,.jpg,.jpeg,.png"
                    aria-describedby="document-file-help document-file-name"
                    data-document-file
                    required
                >
                <span class="admin-document-dropzone-title">Drop a document here</span>
                <span>or click to browse files</span>
                <span id="document-file-name" class="admin-document-file-name" aria-live="polite" data-document-file-name>No file selected</span>
            </label>
            <small id="document-file-help">PDF, JPG, or PNG · up to 5 MB</small>
            @error('document')
                <div class="error-text">{{ $message }}</div>
            @enderror
        </div>
    </div>

    <div class="actions">
        <button type="submit" class="button secondary">Upload Document</button>
    </div>
</form>
