@php
    $profile = $managedUser->volunteerProfile;
    $documents = $profile->documents->keyBy('document_type');
    $canVerifyVolunteer = $profile->hasApprovedRequiredDocuments();
@endphp

<h2>Volunteer Information &amp; Verification</h2>
<div class="admin-volunteer-summary">
    <p>Barangay: <strong>{{ $profile->barangay ?: 'Not provided' }}</strong></p>
    <p>
        Verification:
        <span class="badge status-{{ $profile->verification_status }}">{{ $profile->verification_status }}</span>
    </p>
</div>
@error('verification')
    <div class="error-text" role="alert">{{ $message }}</div>
@enderror
@if ($profile->verification_status !== 'verified')
    <p>All three required documents must be approved before this volunteer can be verified.</p>
@endif

<div class="table-scroll">
    <table class="admin-user-document-table">
        <thead>
            <tr>
                <th>Document</th>
                <th>File</th>
                <th>Review</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
            @foreach (\App\Models\VolunteerDocument::TYPES as $type => $label)
                @php($document = $documents->get($type))
                <tr>
                    <td>{{ $label }}</td>
                    @if ($document)
                        <td>{{ $document->original_filename }} ({{ $document->mime_type }})</td>
                        <td>
                            <span class="badge status-{{ $document->review_status }}">{{ $document->review_status }}</span>
                            @if ($document->reviewed_at)
                                <small>{{ $document->reviewer?->name }}, {{ $document->reviewed_at->format('Y-m-d H:i') }}</small>
                            @endif
                        </td>
                        <td>
                            <a
                                class="button secondary dispatcher-view-button"
                                href="{{ route('admin.users.documents.review.show', [$managedUser, $document]) }}"
                                aria-label="View {{ $label }} for {{ $managedUser->name }}"
                            >View</a>
                        </td>
                    @else
                        <td colspan="3">Not uploaded</td>
                    @endif
                </tr>
            @endforeach
        </tbody>
    </table>
</div>

<form method="POST" action="{{ route('admin.users.verification', $managedUser) }}">
    @csrf
    @method('PATCH')
    <button
        type="submit"
        class="button secondary"
        @disabled($profile->verification_status !== 'verified' && ! $canVerifyVolunteer)
    >{{ $profile->verification_status === 'verified' ? 'Mark Pending' : 'Verify Volunteer' }}</button>
</form>
