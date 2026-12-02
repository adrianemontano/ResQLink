@extends('layouts.dashboard', ['title' => 'Review Volunteer Document | ResQLink'])

@section('content')
    <a class="incident-back-link" href="{{ route('admin.users.edit', $managedUser) }}">← Back to user details</a>

    <div class="header-row admin-document-review-header">
        <div>
            <h1>{{ $document->typeLabel() }}</h1>
            <p>Uploaded for {{ $managedUser->name }}</p>
        </div>
        <span class="badge status-{{ $document->review_status }}">{{ ucfirst($document->review_status) }}</span>
    </div>

    <div class="admin-document-review-layout">
        <section class="card admin-document-preview-card">
            <h2>Uploaded Document</h2>
            @if ($document->mime_type === 'application/pdf')
                <iframe
                    src="{{ route('admin.users.documents.preview', [$managedUser, $document]) }}"
                    title="Preview of {{ $document->original_filename }}"
                ></iframe>
            @elseif (in_array($document->mime_type, ['image/jpeg', 'image/png'], true))
                <img
                    src="{{ route('admin.users.documents.preview', [$managedUser, $document]) }}"
                    alt="Preview of {{ $document->original_filename }}"
                >
            @else
                <p>Preview is unavailable for this file type. Download the file to review it.</p>
            @endif
        </section>

        <section class="card admin-document-review-card">
            <h2>Document Details</h2>
            <dl>
                <div><dt>Volunteer</dt><dd>{{ $managedUser->name }}</dd></div>
                <div><dt>Document</dt><dd>{{ $document->typeLabel() }}</dd></div>
                <div><dt>File name</dt><dd>{{ $document->original_filename }}</dd></div>
                <div><dt>File type</dt><dd>{{ $document->mime_type }}</dd></div>
                <div>
                    <dt>Last reviewed</dt>
                    <dd>
                        @if ($document->reviewed_at)
                            {{ $document->reviewer?->name ?? 'Unknown reviewer' }}
                            · {{ $document->reviewed_at->format('M d, Y H:i') }}
                        @else
                            Not reviewed
                        @endif
                    </dd>
                </div>
            </dl>

            <h2>Review Actions</h2>
            <div class="admin-document-review-actions">
                <a class="button secondary dispatcher-view-button" href="{{ route('admin.users.documents.show', [$managedUser, $document]) }}">Download</a>
                @foreach (['approved' => 'Approve', 'rejected' => 'Reject'] as $reviewStatus => $reviewLabel)
                    <form method="POST" action="{{ route('admin.users.documents.review', [$managedUser, $document]) }}">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="review_status" value="{{ $reviewStatus }}">
                        <button type="submit" class="button {{ $reviewStatus === 'rejected' ? 'danger' : 'secondary' }}">{{ $reviewLabel }}</button>
                    </form>
                @endforeach
            </div>
        </section>
    </div>
@endsection
