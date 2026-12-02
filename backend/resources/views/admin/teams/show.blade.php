@extends('layouts.dashboard', ['title' => $team->name . ' | Response Team'])

@php
    $memberNameInputs = old('member_names', ['']);
    $memberNameInputs = is_array($memberNameInputs) ? array_values($memberNameInputs) : [''];
    $memberNameInputs = $memberNameInputs === [] ? [''] : $memberNameInputs;
@endphp

@section('content')
    <div class="header-row">
        <div>
            <a class="incident-back-link" href="{{ route('admin.teams.index') }}">← Back to Response Teams</a>
            <h1>{{ $team->name }}</h1>
            <p>Response team details, roster, and availability.</p>
        </div>
        <div class="admin-team-detail-actions">
            <a class="button secondary dispatcher-view-button" href="{{ route('admin.teams.edit', $team) }}">Edit Team</a>
            <form method="POST" action="{{ route('admin.teams.toggle', $team) }}">
                @csrf
                @method('PATCH')
                <button type="submit" class="button secondary dispatcher-view-button">
                    {{ $team->is_active ? 'Deactivate Team' : 'Activate Team' }}
                </button>
            </form>
        </div>
    </div>

    <section class="card" style="margin-top: var(--space-4);">
        <h2>Team Information</h2>
        <dl class="admin-team-details" style="margin-top: var(--space-3);">
            <div>
                <dt>Status</dt>
                <dd>
                    <span class="badge {{ $team->is_active ? 'active' : 'inactive' }}">
                        {{ $team->is_active ? 'Active' : 'Inactive' }}
                    </span>
                </dd>
            </div>
            <div><dt>Team Code</dt><dd>{{ $team->code ?: '—' }}</dd></div>
            <div><dt>Unit Type</dt><dd>{{ $team->type ?: '—' }}</dd></div>
            <div><dt>Team Leader</dt><dd>{{ $team->team_leader ?: '—' }}</dd></div>
            <div><dt>Contact Number</dt><dd>{{ $team->contact_number ?: '—' }}</dd></div>
            <div><dt>Barangay</dt><dd>{{ $team->barangay ?: '—' }}</dd></div>
            <div><dt>Latitude</dt><dd>{{ $team->latitude ?? '—' }}</dd></div>
            <div><dt>Longitude</dt><dd>{{ $team->longitude ?? '—' }}</dd></div>
            <div><dt>Recorded Dispatches</dt><dd>{{ $team->incidents_count }}</dd></div>
        </dl>
    </section>

    <section class="card" style="margin-top: var(--space-4);">
        <h2>Team Members</h2>
        @if ($team->memberNames() !== [])
            <ul class="admin-team-member-list" style="margin-top: var(--space-3);">
                @foreach ($team->memberNames() as $member)
                    <li class="admin-team-member-row">
                        <span>{{ $member }}</span>
                        <form method="POST" action="{{ route('admin.teams.members.destroy', $team) }}">
                            @csrf
                            @method('DELETE')
                            <input type="hidden" name="member_name" value="{{ $member }}">
                            <input type="hidden" name="return_to" value="show">
                            <button
                                type="submit"
                                class="button secondary dispatcher-view-button"
                                aria-label="Remove {{ $member }} from {{ $team->name }}"
                            >Remove</button>
                        </form>
                    </li>
                @endforeach
            </ul>
        @else
            <p>No members listed yet.</p>
        @endif
        @error('member_name')
            <p class="error-text" role="alert">{{ $message }}</p>
        @enderror

        <form
            method="POST"
            action="{{ route('admin.teams.members.batch', $team) }}"
            class="admin-team-member-bulk-form"
            data-team-member-form
            data-max-member-fields="20"
        >
            @csrf
            <div class="admin-team-member-fields" data-team-member-fields>
                @foreach ($memberNameInputs as $memberName)
                    <div class="admin-team-member-input-row" data-team-member-row>
                        <label class="sr-only" for="team-member-input-{{ $loop->index }}">Member name</label>
                        <input
                            id="team-member-input-{{ $loop->index }}"
                            type="text"
                            name="member_names[]"
                            value="{{ $memberName }}"
                            maxlength="120"
                            placeholder="Member name"
                            required
                        >
                        <button
                            type="button"
                            class="button secondary admin-team-icon-button"
                            data-remove-team-member-field
                            aria-label="Remove this member field"
                        >
                            <svg viewBox="0 0 20 20" aria-hidden="true"><path d="M5 10h10" /></svg>
                        </button>
                    </div>
                @endforeach
            </div>
            @error('member_names')
                <p class="error-text" role="alert">{{ $message }}</p>
            @enderror
            <div class="admin-team-member-form-actions">
                <button type="button" class="button secondary" data-add-team-member-field aria-disabled="false">
                    <svg viewBox="0 0 20 20" aria-hidden="true"><path d="M10 4v12M4 10h12" /></svg>
                    Add another
                </button>
                <button type="submit" class="button secondary dispatcher-view-button">Add Members</button>
            </div>
        </form>
    </section>
@endsection

@push('scripts')
    <script src="{{ asset('js/admin-team-members.js') }}?v=20261202-member-inputs" defer></script>
@endpush
