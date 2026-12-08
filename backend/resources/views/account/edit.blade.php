@extends('layouts.dashboard', ['title' => 'My Account | ResQLink'])

@section('content')
    <div class="header-row">
        <div>
            <h1>My Account</h1>
            <p>View and update your profile information, profile picture, and account security.</p>
        </div>
    </div>

    <div class="profile-shell-grid">
        <section class="profile-form-card">
            @if ($isEditing)
                @include('account.partials.profile-form')
            @else
                @include('account.partials.profile-details')
            @endif
        </section>

        <aside class="profile-side-stack">
            <section class="profile-form-card">
                <h2 class="profile-card-title">Change Password</h2>
                <form method="POST" action="{{ route($routePrefix.'.account.password') }}" novalidate>
                    @csrf
                    @method('PUT')
                    <div class="rq-fields-stack">
                        <x-password-field
                            id="account_password"
                            name="password"
                            label="New Password"
                            placeholder="Enter new password"
                        />
                        <x-password-field
                            id="account_password_confirmation"
                            name="password_confirmation"
                            label="Confirm New Password"
                            placeholder="Confirm new password"
                        />
                        <div class="rq-info-notice">
                            <x-field-icon name="info" />
                            <span>Use at least 8 characters and choose a password different from your current one.</span>
                        </div>
                    </div>
                    <button class="button rq-btn-maroon rq-btn-full" type="submit">
                        <x-field-icon name="lock" />
                        <span>Update Password</span>
                    </button>
                </form>
            </section>
        </aside>
    </div>
@endsection

@if ($isEditing)
    @push('scripts')
        <script src="{{ asset('js/user-profile-picture.js') }}" defer></script>
    @endpush
@endif
