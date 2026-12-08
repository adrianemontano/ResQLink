@extends('layouts.dashboard', ['title' => 'Users | ResQLink'])

@section('content')

    <div class="header-row">
        <div>
            <h1>User Accounts</h1>
            <p>Admin-managed administrator, dispatcher, and Barangay Responder accounts.</p>
        </div>
        <a class="button secondary dispatcher-view-button" href="{{ route('admin.users.create') }}">Create User</a>
    </div>

    <form class="card filter-row admin-user-filter-row" method="GET" action="{{ route('admin.users.index') }}" data-auto-submit-filters>
        <div class="admin-user-filter-field">
            <label for="admin-user-search">Search users</label>
            <input
                id="admin-user-search"
                type="search"
                name="search"
                value="{{ $search }}"
                placeholder="Name, username, or email"
                data-filter-search
                data-reset-filters-on-clear
            >
        </div>
        <div class="admin-user-filter-field">
            <label for="admin-user-role-dropdown-trigger">Role</label>
            <x-dropdown
                id="admin-user-role-dropdown"
                name="role"
                :options="['all' => 'All', 'admin' => 'Admin', 'barangay-responder' => 'Barangay Responder', 'dispatcher' => 'Dispatcher']"
                :value="$roleFilter"
                placeholder="All roles"
            />
        </div>
        <div class="admin-user-filter-field">
            <label for="admin-user-status-dropdown-trigger">Status</label>
            <x-dropdown
                id="admin-user-status-dropdown"
                name="status"
                :options="['all' => 'All', 'active' => 'Active', 'inactive' => 'Inactive']"
                :value="$statusFilter"
                placeholder="All statuses"
            />
        </div>
        <div class="admin-user-filter-field">
            <label for="admin-user-verification-dropdown-trigger">Volunteer verification</label>
            <x-dropdown
                id="admin-user-verification-dropdown"
                name="verification"
                :options="['all' => 'All', 'pending' => 'Pending', 'verified' => 'Verified']"
                :value="$verificationFilter"
                placeholder="All verification"
            />
        </div>
    </form>

    <section class="card">
        <div class="table-scroll">
            <table>
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Username</th>
                        <th>Email</th>
                        <th>Role</th>
                        <th>Status</th>
                        <th>Verification</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($users as $managedUser)
                        @php
                            $roleName = $managedUser->role?->name;
                            $displayRole = match ($roleName) {
                                'admin' => 'Admin',
                                'dispatcher' => 'Dispatcher',
                                'volunteer' => 'Barangay Responder',
                                default => ucfirst((string) $roleName),
                            };
                        @endphp
                        <tr
                            class="row-navigation"
                            data-row-navigation
                            data-row-url="{{ route('admin.users.edit', $managedUser) }}"
                            tabindex="0"
                            aria-label="Review {{ $managedUser->name }} user account"
                        >
                            <td>
                                <div class="user-name-display">
                                <x-user-avatar :user="$managedUser" class="user-table-avatar" />
                                <span>{{ $managedUser->name }}</span>
                                </div>
                            </td>
                            <td>{{ $managedUser->username }}</td>
                            <td>{{ $managedUser->email }}</td>
                            <td><span class="badge role-badge">{{ $displayRole }}</span></td>
                            <td>
                                <span class="badge {{ $managedUser->is_active ? 'active' : 'inactive' }}">
                                    {{ $managedUser->is_active ? 'Active' : 'Inactive' }}
                                </span>
                            </td>
                            <td>
                                @if ($managedUser->hasRole('volunteer'))
                                    <span class="badge status-{{ $managedUser->volunteerProfile?->verification_status ?? 'pending' }}">
                                        {{ $managedUser->volunteerProfile?->verification_status ?? 'Pending' }}
                                    </span>
                                @else
                                    —
                                @endif
                            </td>
                            <td>
                                <a
                                    class="button secondary dispatcher-view-button"
                                    href="{{ route('admin.users.edit', $managedUser) }}"
                                    aria-label="Review account for {{ $managedUser->name }}"
                                >Review</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7">No managed user accounts have been created yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <x-resqlink-pagination :paginator="$users" :per-page="$perPage" />
    </section>

@endsection
