@extends('layouts.dashboard', ['title' => 'Users | ResQLink'])

@section('content')

    <div class="header-row">
        <div>
            <h1>User Accounts</h1>
            <p>Admin-managed administrator, dispatcher, and Barangay Responder accounts.</p>
        </div>
        <a class="button" href="{{ route('admin.users.create') }}">Create User</a>
    </div>

    <form class="card filter-row admin-user-filter-row" method="GET" action="{{ route('admin.users.index') }}">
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
        <div class="filter-actions-group">
            <button class="button secondary dispatcher-view-button" type="submit">Filter</button>
            <a class="button secondary dispatcher-view-button" href="{{ route('admin.users.index') }}">Clear</a>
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
                        <th>Account</th>
                        <th>Actions</th>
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
                        <tr>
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
                                <div class="actions inline">
                                    <a class="button secondary dispatcher-view-button" href="{{ route('admin.users.edit', $managedUser) }}">Edit</a>
                                    <form method="POST" action="{{ route('admin.users.activation', $managedUser) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="button dispatcher-view-button {{ $managedUser->is_active ? 'danger' : 'secondary' }}">
                                            {{ $managedUser->is_active ? 'Deactivate' : 'Activate' }}
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6">No managed user accounts have been created yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <x-resqlink-pagination :paginator="$users" :per-page="$perPage" />
    </section>

@endsection
