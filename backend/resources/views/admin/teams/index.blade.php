@extends('layouts.dashboard', ['title' => 'Response Teams | ResQLink'])

@section('content')
    <div class="header-row">
        <div>
            <h1>Response Teams</h1>
            <p>Create dispatch teams, maintain their member lists, and control availability.</p>
        </div>
        <button type="button" class="button secondary dispatcher-view-button" data-team-modal-open>Add Team</button>
    </div>

    <section class="card">
        <h2>Manage Response Teams</h2>
        <p>Click a team row or its View button to see details and manage its roster.</p>
        <form class="admin-team-filter-row" method="GET" action="{{ route('admin.teams.index') }}" data-auto-submit-filters>
            <label class="sr-only" for="admin-team-search">Search teams or team leaders</label>
            <input
                id="admin-team-search"
                name="search"
                value="{{ $search }}"
                placeholder="Search team or team leader"
                data-filter-search
            >
            <div class="admin-team-filter-field">
                <label for="admin-team-status-dropdown-trigger">Status</label>
                <x-dropdown
                    id="admin-team-status-dropdown"
                    name="status"
                    :options="['all' => 'All', 'active' => 'Active', 'inactive' => 'Inactive']"
                    :value="$selectedStatus"
                    placeholder="All statuses"
                />
            </div>
        </form>
        <div class="table-scroll">
            <table>
                <thead>
                    <tr>
                        <th>Code</th>
                        <th>Team Name</th>
                        <th>Type</th>
                        <th>Contact</th>
                        <th>Dispatches</th>
                        <th>Status</th>
                        <th>View</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($teams as $team)
                        <tr
                            class="admin-team-row row-navigation"
                            data-row-navigation
                            data-row-url="{{ route('admin.teams.show', $team) }}"
                            tabindex="0"
                            aria-label="View {{ $team->name }} team details"
                        >
                            <td>{{ $team->code ?: '—' }}</td>
                            <td>
                                <a class="admin-team-name-link" href="{{ route('admin.teams.show', $team) }}">
                                    {{ $team->name }}
                                </a>
                            </td>
                            <td>{{ $team->type ?: 'General' }}</td>
                            <td>{{ $team->contact_number ?: '—' }}</td>
                            <td>{{ $team->incidents_count }}</td>
                            <td>
                                <span class="badge {{ $team->is_active ? 'active' : 'inactive' }}">
                                    {{ $team->is_active ? 'Active' : 'Inactive' }}
                                </span>
                            </td>
                            <td>
                                <a class="button secondary dispatcher-view-button" href="{{ route('admin.teams.show', $team) }}">View</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7">No response teams configured yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <x-resqlink-pagination :paginator="$teams" :per-page="$perPage" />
    </section>

    <dialog
        id="add-team-modal"
        class="admin-team-modal"
        aria-labelledby="add-team-modal-title"
        @if ($errors->hasAny(['name', 'code', 'type', 'contact_number', 'team_leader'])) data-open-on-load="true" @endif
    >
        <div class="admin-team-modal-content">
            <div class="admin-team-modal-header">
                <div>
                    <h2 id="add-team-modal-title">Add Response Team</h2>
                    <p>Enter the team's details. Open its details page to manage the roster after creating it.</p>
                </div>
                <button
                    type="button"
                    class="admin-team-modal-close"
                    aria-label="Close add response team dialog"
                    data-team-modal-close
                >
                    <svg viewBox="0 0 20 20" aria-hidden="true">
                        <path d="M5 5l10 10M15 5L5 15" />
                    </svg>
                </button>
            </div>

            <form method="POST" action="{{ route('admin.teams.store') }}" class="admin-team-modal-form">
                @csrf
                <div class="admin-team-modal-field-row">
                    <label class="admin-team-modal-field">
                        <span>Team Name <span class="required-asterisk" aria-hidden="true">*</span></span>
                        <input type="text" name="name" value="{{ old('name') }}" placeholder="e.g. Foxtrot Medical Unit" required autofocus>
                        @error('name')<small class="error-text" role="alert">{{ $message }}</small>@enderror
                    </label>
                    <label class="admin-team-modal-field">
                        <span>Team Code</span>
                        <input type="text" name="code" value="{{ old('code') }}" placeholder="e.g. TEAM-FOXTROT">
                        @error('code')<small class="error-text" role="alert">{{ $message }}</small>@enderror
                    </label>
                </div>
                <div class="admin-team-modal-field-row">
                    <label class="admin-team-modal-field">
                        <span>Unit Type <span class="required-asterisk" aria-hidden="true">*</span></span>
                        <input type="text" name="type" value="{{ old('type') }}" placeholder="e.g. Search &amp; Rescue, Medical / EMS" required>
                        @error('type')<small class="error-text" role="alert">{{ $message }}</small>@enderror
                    </label>
                    <label class="admin-team-modal-field">
                        <span>Contact Number</span>
                        <input type="text" name="contact_number" value="{{ old('contact_number') }}" placeholder="e.g. 0917-100-0006">
                        @error('contact_number')<small class="error-text" role="alert">{{ $message }}</small>@enderror
                    </label>
                </div>
                <label class="admin-team-modal-field admin-team-modal-field-full">
                    <span>Team Leader</span>
                    <input type="text" name="team_leader" value="{{ old('team_leader') }}" placeholder="e.g. Ben Dee">
                    @error('team_leader')<small class="error-text" role="alert">{{ $message }}</small>@enderror
                </label>
                <div class="admin-team-modal-actions">
                    <button type="button" class="button secondary" data-team-modal-close>Cancel</button>
                    <button type="submit" class="button secondary dispatcher-view-button">Create Team</button>
                </div>
            </form>
        </div>
    </dialog>
@endsection

@push('scripts')
    <script src="{{ asset('js/admin-team-modal.js') }}?v=20261202" defer></script>
@endpush
