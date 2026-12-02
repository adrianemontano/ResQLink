@extends('layouts.dashboard', ['title' => 'Edit ' . $team->name . ' | Response Teams'])

@section('content')
    <div class="header-row">
        <div>
            <h1>Edit Response Team</h1>
            <p>Update team information and availability.</p>
        </div>
        <a class="button secondary" href="{{ route('admin.teams.show', $team) }}">View Team</a>
    </div>

    <section class="card" style="margin-top: var(--space-4);">
        <form method="POST" action="{{ route('admin.teams.update', $team) }}" class="form-grid">
            @csrf
            @method('PUT')

            <label>
                <span>Team Name <span class="required-asterisk" aria-hidden="true">*</span></span>
                <input type="text" name="name" value="{{ old('name', $team->name) }}" maxlength="120" required>
                @error('name')<small class="error-text" role="alert">{{ $message }}</small>@enderror
            </label>
            <label>
                <span>Team Code</span>
                <input type="text" name="code" value="{{ old('code', $team->code) }}" maxlength="32">
                @error('code')<small class="error-text" role="alert">{{ $message }}</small>@enderror
            </label>
            <label>
                <span>Unit Type <span class="required-asterisk" aria-hidden="true">*</span></span>
                <input type="text" name="type" value="{{ old('type', $team->type) }}" maxlength="80" required>
                @error('type')<small class="error-text" role="alert">{{ $message }}</small>@enderror
            </label>
            <label>
                <span>Contact Number</span>
                <input type="text" name="contact_number" value="{{ old('contact_number', $team->contact_number) }}" maxlength="30">
                @error('contact_number')<small class="error-text" role="alert">{{ $message }}</small>@enderror
            </label>
            <label>
                <span>Team Leader</span>
                <input type="text" name="team_leader" value="{{ old('team_leader', $team->team_leader) }}" maxlength="120">
                @error('team_leader')<small class="error-text" role="alert">{{ $message }}</small>@enderror
            </label>
            <label>
                <span>Barangay</span>
                <input type="text" name="barangay" value="{{ old('barangay', $team->barangay) }}" maxlength="100">
                @error('barangay')<small class="error-text" role="alert">{{ $message }}</small>@enderror
            </label>
            <label>
                <span>Latitude</span>
                <input type="number" name="latitude" value="{{ old('latitude', $team->latitude) }}" min="-90" max="90" step="any">
                @error('latitude')<small class="error-text" role="alert">{{ $message }}</small>@enderror
            </label>
            <label>
                <span>Longitude</span>
                <input type="number" name="longitude" value="{{ old('longitude', $team->longitude) }}" min="-180" max="180" step="any">
                @error('longitude')<small class="error-text" role="alert">{{ $message }}</small>@enderror
            </label>
            <label>
                <span>Availability</span>
                <select name="is_active" required>
                    <option value="1" @selected((string) old('is_active', $team->is_active ? '1' : '0') === '1')>Active</option>
                    <option value="0" @selected((string) old('is_active', $team->is_active ? '1' : '0') === '0')>Inactive</option>
                </select>
                @error('is_active')<small class="error-text" role="alert">{{ $message }}</small>@enderror
            </label>
            <div class="form-actions full-width admin-team-modal-actions">
                <a class="button secondary" href="{{ route('admin.teams.show', $team) }}">Cancel</a>
                <button type="submit" class="button">Save Changes</button>
            </div>
        </form>
    </section>
@endsection
