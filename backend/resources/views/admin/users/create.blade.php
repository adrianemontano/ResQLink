@extends('layouts.dashboard', ['title' => 'Create User | ResQLink'])

@section('content')
    <div class="header-row">
        <div>
            <h1>Create User</h1>
            <p>Create administrator, dispatcher, or Barangay Responder accounts. Public registration is disabled.</p>
        </div>
        <a class="button secondary" href="{{ route('admin.users.index') }}">Back to Users</a>
    </div>

    <form method="POST" action="{{ route('admin.users.store') }}" enctype="multipart/form-data" novalidate>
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
            </aside>
        </div>
    </form>
@endsection

@push('scripts')
    <script src="{{ asset('js/user-profile-picture.js') }}" defer></script>
@endpush
