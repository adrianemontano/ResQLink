@extends('layouts.dashboard', ['title' => 'Edit User | ResQLink'])

@section('content')
    <div class="header-row">
        <div>
            <h1>Edit User</h1>
            <p>Update account details, status, role, or reset the password.</p>
        </div>
        <a class="button secondary" href="{{ route('admin.users.index') }}">Back to Users</a>
    </div>

    <div class="profile-shell-grid">
        <section class="profile-form-card">
            <form method="POST" action="{{ route('admin.users.update', $managedUser) }}" enctype="multipart/form-data" novalidate>
                @csrf
                @method('PUT')
                @include('admin.users.partials.form')

                <div class="profile-form-footer">
                    <a class="button rq-btn-cancel" href="{{ route('admin.users.index') }}">
                        <x-field-icon name="x" />
                        <span>Cancel</span>
                    </a>
                    <button class="button rq-btn-maroon" type="submit">
                        <x-field-icon name="save" />
                        <span>Save Changes</span>
                    </button>
                </div>
            </form>
        </section>

        <aside class="profile-side-stack">
            <section class="profile-form-card">
                <h2 class="profile-card-title">Reset Password</h2>
                <form method="POST" action="{{ route('admin.users.password', $managedUser) }}" novalidate>
                    @csrf
                    @method('PATCH')
                    <div class="rq-fields-stack">
                        <x-password-field
                            id="reset_password"
                            name="password"
                            label="Temporary Password"
                            placeholder="Enter temporary password"
                        />
                        <x-password-field
                            id="reset_password_confirmation"
                            name="password_confirmation"
                            label="Confirm New Password"
                            placeholder="Confirm new password"
                        />
                        <div class="rq-info-notice">
                            <x-field-icon name="info" />
                            <span>The temporary password will be used for initial login and should be changed afterward.</span>
                        </div>
                    </div>
                    <button class="button rq-btn-maroon rq-btn-full" type="submit">
                        <x-field-icon name="lock" />
                        <span>Reset Password</span>
                    </button>
                </form>
            </section>

            @if ($managedUser->hasRole('volunteer') && $managedUser->volunteerProfile)
                <section class="profile-form-card">
                    @include('admin.users.partials.volunteer-documents')
                </section>
                <section class="profile-form-card admin-user-upload-card">
                    @include('admin.users.partials.volunteer-document-upload')
                </section>
            @endif
        </aside>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('js/user-profile-picture.js') }}" defer></script>
    <script src="{{ asset('js/admin-document-upload.js') }}?v=20261202-user-document-upload" defer></script>
@endpush
